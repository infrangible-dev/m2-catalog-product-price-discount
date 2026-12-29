/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * Updates the discount when the price box shows other prices: after selecting a variant of a configurable product (also
 * in product lists), custom options or a quantity with a tier price.
 */
/**
 * A price of the price box.
 *
 * @typedef {Object} DiscountPrice
 * @property {Number} amount
 */
/**
 * The prices of the price box.
 *
 * @typedef {Object} DiscountPrices
 * @property {DiscountPrice} oldPrice
 * @property {DiscountPrice} finalPrice
 */
define([
    'jquery',
    'Magento_Catalog/js/price-utils',
    'jquery-ui-modules/widget'
], function ($, priceUtils) {
    'use strict';

    return $.widget('infrangible.priceDiscount', {
        options: {
            minimumAmount: 0,
            minimumPercentage: 0,
            priceFormat: {},
            // the texts with the placeholders %amount and %percentage
            text: '',
            textWithoutPercentage: '',
            priceBoxSelector: '[data-role=priceBox]'
        },

        /**
         * Listens to the price box in front of the element.
         */
        _create: function () {
            this.element.prevAll(this.options.priceBoxSelector).first()
                .on('priceUpdated', this._onPriceUpdated.bind(this));
        },

        /**
         * Shows the discount of the prices.
         *
         * @param {jQuery.Event} event
         * @param {DiscountPrices} prices the prices that the price box shows
         */
        _onPriceUpdated: function (event, prices) {
            if (prices && prices.oldPrice && prices.finalPrice) {
                this.element.text(this._getText(prices.oldPrice.amount, prices.finalPrice.amount));
            }
        },

        /**
         * Returns the text of the discount, like the server for the first prices.
         *
         * @param {Number} oldPrice
         * @param {Number} finalPrice
         * @return {String}
         */
        _getText: function (oldPrice, finalPrice) {
            const amount = Math.round((oldPrice - finalPrice) * 100) / 100,
                percentage = oldPrice > 0 ? Math.round((1 - finalPrice / oldPrice) * 100) : 0;

            if (oldPrice <= 0 || amount <= 0 || amount < this.options.minimumAmount ||
                percentage < this.options.minimumPercentage) {
                return '';
            }

            return (percentage > 0 ? this.options.text : this.options.textWithoutPercentage)
                .replace('%amount', function () {
                    return priceUtils.formatPriceLocale(amount, this.options.priceFormat, false);
                }.bind(this))
                .replace('%percentage', String(percentage));
        }
    });
});
