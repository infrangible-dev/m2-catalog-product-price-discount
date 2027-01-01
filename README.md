# Infrangible Price Discount

Shows how much customers save next to reduced prices, for example "You save €6.00 (15%)": on the product page and in
product lists (categories, search results, related products and product widgets).

## The discount

- **The prices of the price box:** the discount is the difference between the old price and the price that the shop
  shows, so it includes or excludes tax like them and is shown in the currency of the store view. It covers special
  prices, catalog price rules and customer group prices.
- **Variants:** configurable products show the discount of their lowest price, then the one of the selected variant, on
  the product page and in product lists with swatches.
- **Options and quantities:** on the product page, the discount follows custom options and tier prices of reduced
  products.
- **Bundle products** with a price range (From, To) only show the percentage, and only if it is the same for the lowest
  and the highest price; the amount depends on the selection.
- **Grouped products** have no price of their own; their products show their discount.
- **Hidden prices:** products whose price is only shown on request (Minimum Advertised Price) show no discount, since it
  would reveal the price.

## Legal background

In the European Union, a shop that announces a price reduction has to state the lowest price of the last 30 days
(Directive 98/6/EC, Article 6a; in Germany PAngV § 11). According to the European Court of Justice (C-330/23, September
26, 2024), a percentage has to refer to this lowest price, too.

Magento keeps no history of prices, so the module cannot check this: it compares with the old price that the shop shows.
The rule applies to every announced reduction, no matter whether as amount or in percent. Shops in the EU should only
use the module if the old price is the lowest price of the last 30 days. The module shows the information, the
responsibility for correct prices stays with the shop.

## Configuration

Stores > Configuration > Infrangible Solutions > Price Discount > Discount, per store view:

| Setting               | Default               | Effect                                                              |
|-----------------------|-----------------------|---------------------------------------------------------------------|
| Enable                | Yes                   | shows the discount                                                  |
| Show on Product Page  | Yes                   | below the price of the product page                                 |
| Show in Product Lists | Yes                   | below the prices of categories, search results and widgets          |
| Display               | Amount and Percentage | the amount, the percentage or both                                  |
| Minimum Amount        | 0                     | smaller discounts are not shown; in the currency of the store view  |
| Minimum Percentage    | 1                     | smaller discounts are not shown                                     |

The percentage is rounded to whole percent.

## Look

The discount is shown below the price in a smaller, red font. Themes can change the look with CSS (class
`price-discount`).

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer
- The Luma theme or a theme based on it

For the Hyvä theme:
[Infrangible Price Discount Hyvä](https://www.infrangible.dev/modules/catalog-product-price-discount-hyva).

## Installation

```bash
composer require infrangible/m2-catalog-product-price-discount
bin/magento module:enable Infrangible_CatalogProductPriceDiscount
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Price Discount is licensed under the MIT License - see the LICENSE file for details.
