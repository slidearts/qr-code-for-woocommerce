=== QR Code Woocommerce ===
Contributors: gangesh, slidearts
Tags: qr-code, qrcode, woocommerce, barcode, print
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate and print QR codes for WooCommerce products and coupons. Includes one black-and-white product label.

== Description ==

<a href="https://wooqr.com">Demo</a>

Create QR codes for simple and variable products, plus coupon QR codes. Print a bulk sheet, show a QR on the product page, and style one store label. Turn the QR code, brand, product name, price, variation, SKU, and stock on or off, and set each field's size, font, and color.

Extra label layouts, custom templates, and the full designer are in [QR Code Woocommerce Pro](https://wooqr.com). Activating Pro turns this free plugin off and keeps the same saved QR settings.

Shortcode:

For product:
`[wooqr id="product_id" title="1" price="1"]`

For coupon:
`[wooqr id="coupon_id" title="1" description="1"]`

Features:

1. QR codes for simple and variable products
2. Coupon QR codes
3. QR Design, including square, round, and circle codes with optional ring text
4. Product-page QR placement, including a QR Code tab
5. Bulk QR print
6. One store label with per-field enable, size, font, and color controls

== Installation ==

1. Upload the plugin to the `wp-content/plugins` directory
2. Activate the plugin through the Plugins screen in WordPress
3. Ensure WooCommerce is installed and active
4. Open **Woo QR** in wp-admin

== Screenshots ==

1. QR Design: choose a preset, preview it, and set the store default.
2. Label Design: style the container and each label field, then preview the store label.
3. Bulk QR Codes: print the store label for each product on an Avery sheet.

== Changelog ==

= 3.1.0 =
* QR Design: circle shapes can show text on a ring at the top and bottom
* Controls for top text, bottom text, text color, strip color, outer and inner border colors, strip width, text size, text position, letter spacing and border widths
* The ring text appears in the QR Design preview, product-page QR, shortcode, bulk QR codes, labels and PDF export
* Small label sizes keep the plain circle so the QR code stays scannable

= 3.0.1 =
* Label Design now starts with the container: width, padding, border, and background
* Each label field has its own section with an Enable switch, size, font, weight, and color
* Brand, SKU, and stock can be turned on. Existing labels keep product name, price, and variation until you change them
* Bulk print uses the same field visibility and styling
* Support opens the WordPress.org forum from the Woo QR menu and Settings

= 3.0.0 =
* Free plugin rebuilt from the current QR and label engine
* Product-page QR placement, including a QR Code tab
* One black-and-white store label: QR on the left, name, price, and variation
* Label Design shows that label and the Pro unlock panel
* Square and round QR Design
* Saved QR colors, corner styles, and logos are carried into QR Design
* Activating Pro deactivates this free plugin

== Upgrade Notice ==

= 3.1.0 =
Circle QR designs can now carry text on a ring. Existing circle designs use the default text until you edit the design.

= 3.0.1 =
Label Design now lets you enable each field and set its size, font, and color. Saved label styles keep the same look.

= 3.0.0 =
Back up your site before you click Update. This release changes QR Design and printed labels. Saved QR colors and logos are carried forward.
