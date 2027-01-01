<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscount\Plugin\Catalog\Pricing\Render;

use Infrangible\CatalogProductPriceDiscount\Helper\Data;
use Infrangible\CatalogProductPriceDiscount\Model\Renderer;
use Magento\Bundle\Pricing\Price\RegularPriceInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Catalog\Pricing\Price\FinalPriceInterface;
use Magento\Catalog\Pricing\Price\RegularPrice;
use Magento\Catalog\Pricing\Price\TierPrice;
use Magento\Catalog\Pricing\Render\FinalPriceBox as Subject;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\Pricing\Render;
use Magento\Msrp\Pricing\Price\MsrpPrice;

/**
 * Adds the discount after the price of products, calculated from the old and the final price of the price box.
 *
 * Grouped products have no price of their own; their products show theirs.
 */
class FinalPriceBox
{
    /**
     * @param Data $helper
     * @param Renderer $renderer
     */
    public function __construct(protected Data $helper, protected Renderer $renderer)
    {
    }

    /**
     * Adds the discount to the price box.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     */
    public function afterToHtml(Subject $subject, string $result): string
    {
        $product = $subject->getSaleableItem();

        if (trim($result) === '' || ! $product instanceof Product || $product->getTypeId() === 'grouped' ||
            // the tier prices of the variants of a configurable product are shown in a price box of their own
            $subject->getPrice()->getPriceCode() === TierPrice::PRICE_CODE) {
            return $result;
        }

        $place = match ($subject->getData('zone')) {
            Render::ZONE_ITEM_VIEW => Data::PLACE_PRODUCT_PAGE,
            Render::ZONE_ITEM_LIST => Data::PLACE_PRODUCT_LISTS,
            default => null
        };

        $storeId = $product->getStoreId();

        if ($place === null || ! $this->helper->isShownAt($place, $storeId) ||
            $this->isPriceHidden($subject, $product)) {
            return $result;
        }

        $text = $this->getText($subject, $storeId);

        // variants can also be selected in product lists, and can have a discount if the first price has none; the
        // price box of bundle products stays the same, the configured price is shown elsewhere
        $isUpdated = $product->getTypeId() === Configurable::TYPE_CODE ||
            ($place === Data::PLACE_PRODUCT_PAGE && $text !== '' && $product->getTypeId() !== 'bundle');

        return $result .
            ($isUpdated ? $this->renderer->renderUpdated($text, $storeId) : $this->renderer->render($text));
    }

    /**
     * Returns the text of the discount of the prices that the price box shows.
     *
     * @param Subject $subject
     * @param int $storeId
     *
     * @return string
     */
    private function getText(Subject $subject, int $storeId): string
    {
        $oldPrice = $subject->getPriceType(RegularPrice::PRICE_CODE);
        $finalPrice = $subject->getPriceType(FinalPrice::PRICE_CODE);

        if ($oldPrice instanceof RegularPriceInterface && $finalPrice instanceof FinalPriceInterface) {
            $minPrice = $finalPrice->getMinimalPrice()->getValue();
            $maxPrice = $finalPrice->getMaximalPrice()->getValue();

            if ($minPrice !== $maxPrice) {
                return $this->renderer->getRangeText(
                    $oldPrice->getMinimalPrice()->getValue(),
                    $minPrice,
                    $oldPrice->getMaximalPrice()->getValue(),
                    $maxPrice,
                    $storeId
                );
            }
        }

        return $this->renderer->getText(
            $oldPrice->getAmount()->getValue(),
            $finalPrice->getAmount()->getValue(),
            $storeId
        );
    }

    /**
     * Checks whether the shop hides the price behind the manufacturer's price (minimum advertised price).
     *
     * The discount would reveal it.
     *
     * @param Subject $subject
     * @param Product $product
     *
     * @return bool
     */
    private function isPriceHidden(Subject $subject, Product $product): bool
    {
        $msrpPrice = $subject->getPriceType(MsrpPrice::PRICE_CODE);

        return $msrpPrice instanceof MsrpPrice && $msrpPrice->canApplyMsrp($product) &&
            $msrpPrice->isMinimalPriceLessMsrp($product);
    }
}
