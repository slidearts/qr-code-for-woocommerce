# QR Code Woocommerce

Generate and print QR codes for WooCommerce products, variations and coupons.

[![WordPress.org](https://img.shields.io/badge/WordPress.org-QR%20Code%20Woocommerce-21759b?logo=wordpress&logoColor=white)](https://wordpress.org/plugins/qr-code-woocommerce/)
[![License: GPL v2 or later](https://img.shields.io/badge/License-GPLv2%20or%20later-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Requires PHP](https://img.shields.io/badge/PHP-7.4%20or%20newer-777bb4?logo=php&logoColor=white)](https://www.php.net/)

This is the source repository for the free **QR Code Woocommerce** plugin, published on [WordPress.org](https://wordpress.org/plugins/qr-code-woocommerce/). Read the docs and see the Pro version at [wooqr.com](https://wooqr.com/).

## Features

- QR codes for simple and variable products, including one code per variation
- Coupon QR codes that open the cart with the discount already applied
- QR Design studio: square and circle shapes, dots styles, colours, gradients, corner styles, centre logo and saved designs
- Circle QR codes can show text on a ring at the top and bottom (ring band, borders, text size and spacing)
- Product-page QR placement, including a QR Code tab
- Bulk QR codes with print and PDF export
- One store label with per-field controls for size, font, weight, colour and visibility
- Shortcode for placing a product or coupon QR code on any page

## Installation

1. Install the plugin from [WordPress.org](https://wordpress.org/plugins/qr-code-woocommerce/), or upload the plugin folder to `wp-content/plugins/`.
2. Activate it on the Plugins screen.
3. Make sure WooCommerce is active.
4. Open **Woo QR** in wp-admin.

Requires WordPress 6.0 or newer, WooCommerce, and PHP 7.4 or newer.

## Shortcode

Product:

```text
[wooqr id="product_id" title="1" price="1"]
```

Coupon:

```text
[wooqr id="coupon_id" title="1" description="1"]
```

## Documentation

- [WooQR documentation](https://wooqr.com/docs/)
- [QR Design guide](https://wooqr.com/docs/qr-design/styling-a-qr-code/)
- [QR codes: products, variations, coupons and bulk](https://wooqr.com/docs/qr-codes/)
- [WordPress.org plugin page](https://wordpress.org/plugins/qr-code-woocommerce/)

## Pro version

[QR Code Woocommerce Pro](https://wooqr.com/pro/) adds the label designer, six starter layouts, 26 sheet and roll presets, a larger field library, QR design presets, border frames and JSON import and export.

## License

GPLv2 or later. See [LICENSE](LICENSE).
