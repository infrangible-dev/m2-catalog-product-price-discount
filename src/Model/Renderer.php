<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscount\Model;

use Infrangible\CatalogProductPriceDiscount\Helper\Data;
use Infrangible\CatalogProductPriceDiscount\Model\Config\Source\Display;
use Magento\Framework\Escaper;
use Magento\Framework\Locale\FormatInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Renders the discount, for example "You save €6.00 (15%)".
 *
 * The amounts are the ones of the price box: in the currency of the store view, with or without tax like the display.
 */
class Renderer
{
    /**
     * @param Data $helper
     * @param Escaper $escaper
     * @param PriceCurrencyInterface $priceCurrency
     * @param FormatInterface $localeFormat
     * @param Json $json
     */
    public function __construct(
        protected Data $helper,
        protected Escaper $escaper,
        protected PriceCurrencyInterface $priceCurrency,
        protected FormatInterface $localeFormat,
        protected Json $json
    ) {
    }

    /**
     * Returns the text of the discount, empty if there is none or if it is below the minimum of the settings.
     *
     * @param float $oldPrice
     * @param float $finalPrice
     * @param int $storeId
     *
     * @return string
     */
    public function getText(float $oldPrice, float $finalPrice, int $storeId): string
    {
        $amount = round($oldPrice - $finalPrice, 2);

        if ($oldPrice <= 0 || $amount <= 0 || $amount < $this->helper->getMinimumAmount($storeId)) {
            return '';
        }

        $percentage = $this->getPercentage($oldPrice, $finalPrice);

        if ($percentage < $this->helper->getMinimumPercentage($storeId)) {
            return '';
        }

        $texts = $this->getTexts($this->helper->getDisplay($storeId));

        return str_replace(
            ['%amount', '%percentage'],
            [$this->priceCurrency->format($amount, false), (string)$percentage],
            $percentage > 0 ? $texts[ 'text' ] : $texts[ 'textWithoutPercentage' ]
        );
    }

    /**
     * Returns the text with the percentage of products with a price range, whose amount depends on the selection.
     *
     * The text is empty if the lowest and the highest price have another discount.
     *
     * @param float $oldMinPrice
     * @param float $minPrice
     * @param float $oldMaxPrice
     * @param float $maxPrice
     * @param int $storeId
     *
     * @return string
     */
    public function getRangeText(
        float $oldMinPrice,
        float $minPrice,
        float $oldMaxPrice,
        float $maxPrice,
        int $storeId
    ): string {
        $percentage = $this->getPercentage($oldMinPrice, $minPrice);

        if ($percentage <= 0 || $percentage !== $this->getPercentage($oldMaxPrice, $maxPrice) ||
            $percentage < $this->helper->getMinimumPercentage($storeId) ||
            $this->helper->getDisplay($storeId) === Display::AMOUNT) {
            return '';
        }

        return str_replace('%percentage', (string)$percentage, $this->getTexts(Display::PERCENTAGE)[ 'text' ]);
    }

    /**
     * Returns the element with the text of a discount, nothing for an empty text.
     *
     * @param string $text
     *
     * @return string
     */
    public function render(string $text): string
    {
        return $text === '' ? '' : sprintf('<div class="price-discount">%s</div>', $this->escaper->escapeHtml($text));
    }

    /**
     * Returns the element that follows the price box: the selected variant and, on the product page, the options.
     *
     * @param string $text the text of the prices that are shown first, may be empty
     * @param int $storeId
     *
     * @return string
     */
    public function renderUpdated(string $text, int $storeId): string
    {
        $config = [
            'Infrangible_CatalogProductPriceDiscount/js/price-discount' => [
                'minimumAmount'     => $this->helper->getMinimumAmount($storeId),
                'minimumPercentage' => $this->helper->getMinimumPercentage($storeId),
                'priceFormat'       => $this->localeFormat->getPriceFormat()
            ] + $this->getTexts($this->helper->getDisplay($storeId))
        ];

        return sprintf(
            '<div class="price-discount" data-role="price-discount" data-mage-init="%s">%s</div>',
            $this->escaper->escapeHtmlAttr((string)$this->json->serialize($config)),
            $this->escaper->escapeHtml($text)
        );
    }

    /**
     * Returns the discount in whole percent.
     *
     * @param float $oldPrice
     * @param float $finalPrice
     *
     * @return int
     */
    private function getPercentage(float $oldPrice, float $finalPrice): int
    {
        return $oldPrice > 0 ? (int)round((1 - $finalPrice / $oldPrice) * 100) : 0;
    }

    /**
     * Returns the texts with the placeholders %amount and %percentage; without percentage for less than 0.5 percent.
     *
     * @param string $display
     *
     * @return array
     * @phpstan-return array{text: string, textWithoutPercentage: string}
     */
    private function getTexts(string $display): array
    {
        $amountText = (string)__('You save %1', '%amount');

        return match ($display) {
            Display::AMOUNT => ['text' => $amountText, 'textWithoutPercentage' => $amountText],
            Display::PERCENTAGE => [
                'text'                  => (string)__('You save %1%', '%percentage'),
                'textWithoutPercentage' => ''
            ],
            default => [
                'text'                  => (string)__('You save %1 (%2%)', '%amount', '%percentage'),
                'textWithoutPercentage' => $amountText
            ]
        };
    }
}
