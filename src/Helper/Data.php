<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscount\Helper;

use Infrangible\CatalogProductPriceDiscount\Model\Config\Source\Display;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings of the discount.
 */
class Data
{
    /** Discount on the product page. */
    public const PLACE_PRODUCT_PAGE = 'product_page';

    /** Discount in product lists: categories, search results, related products and product widgets. */
    public const PLACE_PRODUCT_LISTS = 'product_lists';

    /** The group of the settings. */
    private const GROUP = 'infrangible_catalogproductpricediscount/discount/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(protected ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * Checks whether the discount is shown at the place.
     *
     * @param string $place one of the PLACE constants
     * @param int $storeId
     *
     * @return bool
     */
    public function isShownAt(string $place, int $storeId): bool
    {
        return $this->isSetFlag('enabled', $storeId) && $this->isSetFlag($place, $storeId);
    }

    /**
     * Returns what is shown: the amount, the percentage or both.
     *
     * @param int $storeId
     *
     * @return string one of the constants of the source model
     */
    public function getDisplay(int $storeId): string
    {
        $display = $this->getValue('display', $storeId);

        return in_array($display, [Display::AMOUNT, Display::PERCENTAGE], true) ? $display : Display::BOTH;
    }

    /**
     * Returns the amount in the currency of the store view below which no discount is shown.
     *
     * @param int $storeId
     *
     * @return float
     */
    public function getMinimumAmount(int $storeId): float
    {
        return $this->getNumber('minimum_amount', $storeId);
    }

    /**
     * Returns the percentage below which no discount is shown.
     *
     * @param int $storeId
     *
     * @return float
     */
    public function getMinimumPercentage(int $storeId): float
    {
        return $this->getNumber('minimum_percentage', $storeId);
    }

    /**
     * Returns a number of the settings, 0 if it is empty or negative.
     *
     * @param string $field
     * @param int $storeId
     *
     * @return float
     */
    private function getNumber(string $field, int $storeId): float
    {
        $value = $this->getValue($field, $storeId);

        return is_numeric($value) ? max(0.0, (float)$value) : 0.0;
    }

    /**
     * Returns a value of the settings.
     *
     * @param string $field
     * @param int $storeId
     *
     * @return mixed
     */
    private function getValue(string $field, int $storeId): mixed
    {
        return $this->scopeConfig->getValue(self::GROUP . $field, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Checks a flag of the settings.
     *
     * @param string $field
     * @param int $storeId
     *
     * @return bool
     */
    private function isSetFlag(string $field, int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::GROUP . $field, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
