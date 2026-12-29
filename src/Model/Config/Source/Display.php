<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscount\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * What the discount shows.
 */
class Display implements OptionSourceInterface
{
    /** The amount, for example "You save €6.00". */
    public const AMOUNT = 'amount';

    /** The percentage, for example "You save 15%". */
    public const PERCENTAGE = 'percentage';

    /** The amount and the percentage, for example "You save €6.00 (15%)". */
    public const BOTH = 'both';

    /**
     * Returns the options of the setting.
     *
     * @return array
     * @phpstan-return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::BOTH, 'label' => __('Amount and Percentage')],
            ['value' => self::AMOUNT, 'label' => __('Amount')],
            ['value' => self::PERCENTAGE, 'label' => __('Percentage')]
        ];
    }
}
