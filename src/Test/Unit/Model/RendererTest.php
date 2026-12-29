<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscount\Test\Unit\Model;

use Infrangible\CatalogProductPriceDiscount\Helper\Data;
use Infrangible\CatalogProductPriceDiscount\Model\Config\Source\Display;
use Infrangible\CatalogProductPriceDiscount\Model\Renderer;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Locale\FormatInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the texts of the discount.
 */
class RendererTest extends TestCase
{
    /**
     * Creates the renderer with the settings.
     *
     * @param array<string, string> $settings
     *
     * @return Renderer
     */
    private function createRenderer(array $settings = []): Renderer
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn(string $path): ?string => $settings[ basename($path) ] ?? null
        );

        $priceCurrency = $this->createStub(PriceCurrencyInterface::class);
        $priceCurrency->method('format')->willReturnCallback(
            static fn(float $amount): string => '$' . number_format($amount, 2)
        );

        $localeFormat = $this->createStub(FormatInterface::class);
        $localeFormat->method('getPriceFormat')->willReturn([]);

        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnArgument(0);
        $escaper->method('escapeHtmlAttr')->willReturnArgument(0);

        return new Renderer(new Data($scopeConfig), $escaper, $priceCurrency, $localeFormat, new Json());
    }

    /**
     * Returns the settings, old and final price with the expected text.
     *
     * @return array<string, array{array<string, string>, float, float, string}>
     */
    public static function getTexts(): array
    {
        return [
            'both'                 => [[], 40.0, 34.0, 'You save $6.00 (15%)'],
            'amount'               => [['display' => Display::AMOUNT], 40.0, 34.0, 'You save $6.00'],
            'percentage'           => [['display' => Display::PERCENTAGE], 40.0, 34.0, 'You save 15%'],
            'unknown display'      => [['display' => 'other'], 40.0, 34.0, 'You save $6.00 (15%)'],
            'rounded percentage'   => [[], 29.99, 19.99, 'You save $10.00 (33%)'],
            'free'                 => [[], 40.0, 0.0, 'You save $40.00 (100%)'],
            'no discount'          => [[], 40.0, 40.0, ''],
            'higher price'         => [[], 40.0, 45.0, ''],
            'no old price'         => [[], 0.0, 0.0, ''],
            'less than a cent'     => [[], 40.0, 39.996, ''],
            'below 0.5 percent'    => [[], 1000.0, 999.0, 'You save $1.00'],
            'no percentage'        => [['display' => Display::PERCENTAGE], 1000.0, 999.0, ''],
            'below the amount'     => [['minimum_amount' => '6.01'], 40.0, 34.0, ''],
            'at the amount'        => [['minimum_amount' => '6'], 40.0, 34.0, 'You save $6.00 (15%)'],
            'below the percentage' => [['minimum_percentage' => '16'], 40.0, 34.0, ''],
            'at the percentage'    => [['minimum_percentage' => '15'], 40.0, 34.0, 'You save $6.00 (15%)'],
            'invalid minimum'      => [['minimum_amount' => 'x', 'minimum_percentage' => '-5'], 40.0, 34.0,
                'You save $6.00 (15%)']
        ];
    }

    /**
     * The text depends on the prices and the settings.
     *
     * @param array<string, string> $settings
     * @param float $oldPrice
     * @param float $finalPrice
     * @param string $expected
     *
     * @dataProvider getTexts
     */
    #[DataProvider('getTexts')]
    public function testReturnsTheText(array $settings, float $oldPrice, float $finalPrice, string $expected): void
    {
        $this->assertSame($expected, $this->createRenderer($settings)->getText($oldPrice, $finalPrice, 1));
    }

    /**
     * Products with a price range only show a percentage, and only if it applies to all prices.
     */
    public function testReturnsThePercentageOfAPriceRange(): void
    {
        $renderer = $this->createRenderer(['minimum_percentage' => '5']);

        $this->assertSame('You save 20%', $renderer->getRangeText(50.0, 40.0, 100.0, 80.0, 1));
        $this->assertSame('', $renderer->getRangeText(50.0, 40.0, 100.0, 90.0, 1));
        $this->assertSame('', $renderer->getRangeText(50.0, 50.0, 100.0, 100.0, 1));
        $this->assertSame('', $renderer->getRangeText(50.0, 48.0, 100.0, 96.0, 1));

        $renderer = $this->createRenderer(['display' => Display::AMOUNT]);

        $this->assertSame('', $renderer->getRangeText(50.0, 40.0, 100.0, 80.0, 1));
    }

    /**
     * The element that follows the price box is also there without discount, for the variants.
     */
    public function testRendersTheElements(): void
    {
        $renderer = $this->createRenderer(['minimum_amount' => '2']);

        $this->assertSame('', $renderer->render(''));
        $this->assertSame('<div class="price-discount">You save 5%</div>', $renderer->render('You save 5%'));

        $html = $renderer->renderUpdated('', 1);

        $this->assertStringContainsString('"minimumAmount":2', $html);
        $this->assertStringContainsString('"text":"You save %amount (%percentage%)"', $html);
        $this->assertStringContainsString('"textWithoutPercentage":"You save %amount"', $html);
        $this->assertStringEndsWith('></div>', $html);
    }
}
