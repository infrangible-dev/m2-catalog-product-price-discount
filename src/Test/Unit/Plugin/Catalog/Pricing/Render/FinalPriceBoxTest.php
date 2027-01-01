<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscount\Test\Unit\Plugin\Catalog\Pricing\Render;

use Infrangible\CatalogProductPriceDiscount\Helper\Data;
use Infrangible\CatalogProductPriceDiscount\Model\Renderer;
use Infrangible\CatalogProductPriceDiscount\Plugin\Catalog\Pricing\Render\FinalPriceBox;
use Magento\Bundle\Pricing\Price\FinalPrice as BundleFinalPrice;
use Magento\Bundle\Pricing\Price\BundleRegularPrice;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Render\FinalPriceBox as Subject;
use Magento\Framework\Pricing\Amount\AmountInterface;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Msrp\Pricing\Price\MsrpPrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests where the discount is added to the price box.
 */
class FinalPriceBoxTest extends TestCase
{
    /**
     * Creates an amount.
     *
     * @param float $value
     *
     * @return AmountInterface
     */
    private function createAmount(float $value): AmountInterface
    {
        $amount = $this->createStub(AmountInterface::class);
        $amount->method('getValue')->willReturn($value);

        return $amount;
    }

    /**
     * Creates a price with the lowest amount and, for bundle products, the highest amount.
     *
     * @param class-string<PriceInterface> $class
     * @param float $value
     * @param float|null $maxValue
     *
     * @return PriceInterface
     */
    private function createPrice(string $class, float $value, ?float $maxValue = null): PriceInterface
    {
        $price = $this->createStub($class);
        $price->method('getAmount')->willReturn($this->createAmount($value));

        if ($maxValue !== null) {
            $price->method('getMinimalPrice')->willReturn($this->createAmount($value));
            $price->method('getMaximalPrice')->willReturn($this->createAmount($maxValue));
        }

        return $price;
    }

    /**
     * Returns the HTML that the plugin returns for the price box.
     *
     * @param string $typeId
     * @param string|null $zone
     * @param array<string, PriceInterface> $prices
     * @param bool $isShown
     * @param string $priceCode
     *
     * @return string
     */
    private function render(
        string $typeId,
        ?string $zone,
        array $prices,
        bool $isShown = true,
        string $priceCode = 'final_price'
    ): string {
        $price = $this->createStub(PriceInterface::class);
        $price->method('getPriceCode')->willReturn($priceCode);

        $product = $this->createStub(Product::class);
        $product->method('getTypeId')->willReturn($typeId);
        $product->method('getStoreId')->willReturn(1);

        $subject = $this->createStub(Subject::class);
        $subject->method('getSaleableItem')->willReturn($product);
        $subject->method('getData')->willReturn($zone);
        $subject->method('getPrice')->willReturn($price);
        $subject->method('getPriceType')->willReturnCallback(
            static fn(string $code): PriceInterface => $prices[ $code ] ?? $prices[ 'final_price' ]
        );

        $helper = $this->createStub(Data::class);
        $helper->method('isShownAt')->willReturn($isShown);

        $renderer = $this->createStub(Renderer::class);
        $renderer->method('getText')->willReturnCallback(
            static fn(float $old, float $final): string => $final < $old ? sprintf('%s-%s', $old, $final) : ''
        );
        $renderer->method('getRangeText')->willReturnCallback(
            static fn(float ...$amounts): string => implode('-', array_slice($amounts, 0, 4))
        );
        $renderer->method('render')->willReturnCallback(static fn(string $text): string => "[$text]");
        $renderer->method('renderUpdated')->willReturnCallback(
            static fn(string $text): string => sprintf('{%s}', $text)
        );

        return (new FinalPriceBox($helper, $renderer))->afterToHtml($subject, 'box');
    }

    /**
     * Returns the type of the product, the zone and the final price, with the expected HTML.
     *
     * @return array<string, array{string, string|null, float, string}>
     */
    public static function getCases(): array
    {
        return [
            'list'                                  => ['simple', 'item_list', 34.0, 'box[40-34]'],
            'product page'                          => ['simple', 'item_view', 34.0, 'box{40-34}'],
            'product page without discount'         => ['simple', 'item_view', 40.0, 'box[]'],
            'configurable product without discount' => ['configurable', 'item_view', 40.0, 'box{}'],
            'configurable product in a list'        => ['configurable', 'item_list', 34.0, 'box{40-34}'],
            'grouped product'                       => ['grouped', 'item_view', 34.0, 'box'],
            'other zone'                            => ['simple', 'item_option', 34.0, 'box'],
            'no zone'                               => ['simple', null, 34.0, 'box']
        ];
    }

    /**
     * The discount is added in product lists and on the product page, following the price box if that can change.
     *
     * @param string $typeId
     * @param string|null $zone
     * @param float $finalPrice
     * @param string $expected
     *
     * @dataProvider getCases
     */
    #[DataProvider('getCases')]
    public function testAddsTheDiscount(string $typeId, ?string $zone, float $finalPrice, string $expected): void
    {
        $prices = [
            'regular_price' => $this->createPrice(PriceInterface::class, 40.0),
            'final_price'   => $this->createPrice(PriceInterface::class, $finalPrice)
        ];

        $this->assertSame($expected, $this->render($typeId, $zone, $prices));
        $this->assertSame('box', $this->render($typeId, $zone, $prices, false));
    }

    /**
     * The box with the tier prices of the variants stays the same, the discount is shown at the final price.
     */
    public function testKeepsTheBoxWithTierPrices(): void
    {
        $prices = [
            'regular_price' => $this->createPrice(PriceInterface::class, 40.0),
            'final_price'   => $this->createPrice(PriceInterface::class, 34.0)
        ];

        $this->assertSame('box', $this->render('configurable', 'item_view', $prices, true, 'tier_price'));
    }

    /**
     * Bundle products with a price range show the percentage, with one price the amount.
     */
    public function testAddsTheDiscountOfBundleProducts(): void
    {
        $range = [
            'regular_price' => $this->createPrice(BundleRegularPrice::class, 50.0, 100.0),
            'final_price'   => $this->createPrice(BundleFinalPrice::class, 40.0, 80.0)
        ];
        $single = [
            'regular_price' => $this->createPrice(BundleRegularPrice::class, 50.0, 50.0),
            'final_price'   => $this->createPrice(BundleFinalPrice::class, 40.0, 40.0)
        ];

        $this->assertSame('box[50-40-100-80]', $this->render('bundle', 'item_view', $range));
        $this->assertSame('box[50-40]', $this->render('bundle', 'item_view', $single));
    }

    /**
     * The discount must not reveal a price that the shop only shows on request.
     */
    public function testKeepsHiddenPrices(): void
    {
        $msrpPrice = $this->createStub(MsrpPrice::class);
        $msrpPrice->method('canApplyMsrp')->willReturn(true);
        $msrpPrice->method('isMinimalPriceLessMsrp')->willReturn(true);

        $prices = [
            'regular_price' => $this->createPrice(PriceInterface::class, 40.0),
            'final_price'   => $this->createPrice(PriceInterface::class, 34.0),
            'msrp_price'    => $msrpPrice
        ];

        $this->assertSame('box', $this->render('simple', 'item_list', $prices));
        $this->assertSame('box', $this->render('simple', 'item_view', $prices));
    }
}
