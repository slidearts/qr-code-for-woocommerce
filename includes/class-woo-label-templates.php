<?php
/**
 * Label template defaults and persistence helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WooQR_Label_Templates {

	const MAX_SLOTS = 1;

	/**
	 * Catalog of built-in designs. Free ships one black-and-white store label.
	 *
	 * @return array<int, array{name:string,slug:string}>
	 */
	public static function catalog() {
		return array(
			1 => array( 'name' => 'Store Label', 'slug' => 'free-store' ),
		);
	}

	/**
	 * Free store label: QR on the left, name, price, variation under the price.
	 *
	 * @return string
	 */
	public static function default_free_store_html() {
		return '<div class="wooqr-label wooqr-label--free-store">' . "\n"
			. '  <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '  <div class="info">' . "\n"
			. '    <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '    <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '    <div class="price" data-zone="price">[price]</div>' . "\n"
			. '    <div class="variation" data-zone="variation">[variation]</div>' . "\n"
			. '    <div class="sku" data-zone="sku">[sku]</div>' . "\n"
			. '    <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Shared default CSS vars.
	 *
	 * @return array
	 */
	public static function default_vars() {
		return array(
			'qr_size'      => 70,
			'price_size'   => 28,
			'brand_size'   => 11,
			'title_size'   => 15,
			'label_width'  => 420,
			'label_pad_t'  => 10,
			'label_pad_r'  => 10,
			'label_pad_b'  => 10,
			'label_pad_l'  => 10,
			'border_width' => 5,
			'border_color' => '#555555',
			'label_bg'     => '#ececec',
			'qr_bg'        => '#ffffff',
			'price_color'  => '#9b1c1c',
			'stock_bg'     => '#2e7d32',
			'stock_in_bg'  => '#2e7d32',
			'stock_out_bg' => '#c62828',
		);
	}

	/**
	 * Design 1 — Brand Card (F).
	 *
	 * @return string
	 */
	public static function default_brand_card_html() {
		return '<div class="wooqr-label wooqr-label--brand-f">' . "\n"
			. '  <div class="top">' . "\n"
			. '    <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '    <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="bottom">' . "\n"
			. '    <div class="qr-wrap" data-zone="qr">' . "\n"
			. '      <div class="iqr-image"></div>' . "\n"
			. '      <div class="sku" data-zone="sku">[sku]</div>' . "\n"
			. '    </div>' . "\n"
			. '    <div class="price-block" data-zone="price">' . "\n"
			. '      <div class="price">[price]</div>' . "\n"
			. '      <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '    </div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 2 — Brand + title above price (right-aligned), QR left.
	 *
	 * @return string
	 */
	public static function default_title_price_right_html() {
		return '<div class="wooqr-label wooqr-label--brand-f wooqr-label--title-price-right">' . "\n"
			. '  <div class="bottom">' . "\n"
			. '    <div class="qr-wrap" data-zone="qr">' . "\n"
			. '      <div class="iqr-image"></div>' . "\n"
			. '      <div class="sku" data-zone="sku">[sku]</div>' . "\n"
			. '    </div>' . "\n"
			. '    <div class="price-block" data-zone="price">' . "\n"
			. '      <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '      <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '      <div class="price">[price]</div>' . "\n"
			. '      <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '    </div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 3 — Grocery: title bar, big price left, QR right (Speck-style).
	 *
	 * @return string
	 */
	public static function html_price_left_qr() {
		return '<div class="wooqr-label wooqr-label--price-left-qr">' . "\n"
			. '  <div class="title-bar" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="mid">' . "\n"
			. '    <div class="price-block" data-zone="price">' . "\n"
			. '      <div class="price">[price]</div>' . "\n"
			. '      <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '    </div>' . "\n"
			. '    <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="foot">' . "\n"
			. '    <span class="sku" data-zone="sku">[sku]</span>' . "\n"
			. '    <span class="stock" data-zone="stock">[stock]</span>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 4 — Sale banner (black SALE header, QR + view more).
	 *
	 * @return string
	 */
	public static function html_sale_banner() {
		return '<div class="wooqr-label wooqr-label--sale-banner">' . "\n"
			. '  <div class="sale-head"><span class="sale-word">SALE!</span><span class="sale-sub">1 DAY ONLY</span></div>' . "\n"
			. '  <div class="body">' . "\n"
			. '    <div class="info">' . "\n"
			. '      <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '      <div class="price" data-zone="price">[price]</div>' . "\n"
			. '      <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '    </div>' . "\n"
			. '    <div class="qr-wrap" data-zone="qr">' . "\n"
			. '      <div class="iqr-image"></div>' . "\n"
			. '      <div class="cta">view more</div>' . "\n"
			. '    </div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 5 — Info left + black QR CTA panel.
	 *
	 * @return string
	 */
	public static function html_qr_cta_panel() {
		return '<div class="wooqr-label wooqr-label--qr-cta-panel">' . "\n"
			. '  <div class="info">' . "\n"
			. '    <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '    <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '    <div class="price" data-zone="price">[price]</div>' . "\n"
			. '    <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="cta-panel" data-zone="qr">' . "\n"
			. '    <div class="cta-text">Scan QR for specs &amp; reviews</div>' . "\n"
			. '    <div class="iqr-image"></div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 6 — Accent header title bar + specs + QR.
	 *
	 * @return string
	 */
	public static function html_accent_header() {
		return '<div class="wooqr-label wooqr-label--accent-header">' . "\n"
			. '  <div class="head" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="body">' . "\n"
			. '    <div class="info">' . "\n"
			. '      <div class="price" data-zone="price">[price]</div>' . "\n"
			. '      <div class="meta"><span data-zone="brand">[brand]</span> · <span data-zone="sku">[sku]</span></div>' . "\n"
			. '      <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '    </div>' . "\n"
			. '    <div class="qr-wrap" data-zone="qr">' . "\n"
			. '      <div class="iqr-image"></div>' . "\n"
			. '      <div class="cta">view more</div>' . "\n"
			. '    </div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 7 — Orange header sale with compare feel.
	 *
	 * @return string
	 */
	public static function html_orange_sale() {
		return '<div class="wooqr-label wooqr-label--orange-sale">' . "\n"
			. '  <div class="head" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="attrs">' . "\n"
			. '    <span data-zone="brand">[brand]</span>' . "\n"
			. '    <span data-zone="sku">SKU [sku]</span>' . "\n"
			. '    <span data-zone="stock">[stock]</span>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="body">' . "\n"
			. '    <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '    <div class="price-block" data-zone="price">' . "\n"
			. '      <div class="price">[price]</div>' . "\n"
			. '      <div class="unit">/ pcs</div>' . "\n"
			. '    </div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 8 — QR only compact.
	 *
	 * @return string
	 */
	public static function html_qr_only() {
		return '<div class="wooqr-label wooqr-label--qr-only">' . "\n"
			. '  <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '  <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="sku" data-zone="sku">[sku]</div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 9 — Price hero (huge price).
	 *
	 * @return string
	 */
	public static function html_price_hero() {
		return '<div class="wooqr-label wooqr-label--price-hero">' . "\n"
			. '  <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="row">' . "\n"
			. '    <div class="price" data-zone="price">[price]</div>' . "\n"
			. '    <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="foot">' . "\n"
			. '    <span class="brand" data-zone="brand">[brand]</span>' . "\n"
			. '    <span class="stock" data-zone="stock">[stock]</span>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 10 — Vertical hang tag.
	 *
	 * @return string
	 */
	public static function html_hang_tag() {
		return '<div class="wooqr-label wooqr-label--hang-tag">' . "\n"
			. '  <div class="hole" aria-hidden="true"></div>' . "\n"
			. '  <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '  <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '  <div class="price" data-zone="price">[price]</div>' . "\n"
			. '  <div class="sku" data-zone="sku">[sku]</div>' . "\n"
			. '  <div class="stock" data-zone="stock">[stock]</div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 11 — Minimal white shelf strip.
	 *
	 * @return string
	 */
	public static function html_minimal_white() {
		return '<div class="wooqr-label wooqr-label--minimal-white">' . "\n"
			. '  <div class="left">' . "\n"
			. '    <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '    <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '    <div class="price" data-zone="price">[price]</div>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="qr-wrap" data-zone="qr">' . "\n"
			. '    <div class="iqr-image"></div>' . "\n"
			. '    <div class="sku" data-zone="sku">[sku]</div>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Design 12 — Grocery dual: title, big price, QR, struck compare feel via stock zone.
	 *
	 * @return string
	 */
	public static function html_grocery_dual() {
		return '<div class="wooqr-label wooqr-label--grocery-dual">' . "\n"
			. '  <div class="title" data-zone="title">[post_title]</div>' . "\n"
			. '  <div class="rule"></div>' . "\n"
			. '  <div class="mid">' . "\n"
			. '    <div class="price-block" data-zone="price">' . "\n"
			. '      <div class="price">[price]</div>' . "\n"
			. '      <div class="brand" data-zone="brand">[brand]</div>' . "\n"
			. '    </div>' . "\n"
			. '    <div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>' . "\n"
			. '  </div>' . "\n"
			. '  <div class="foot">' . "\n"
			. '    <span class="sku" data-zone="sku">[sku]</span>' . "\n"
			. '    <span class="was" data-zone="stock">[stock]</span>' . "\n"
			. '  </div>' . "\n"
			. '</div>';
	}

	/**
	 * Default HTML for a template slot.
	 *
	 * @param int $slot Slot 1–12.
	 * @return string
	 */
	public static function default_html_for_slot( $slot ) {
		$slot = absint( $slot );
		switch ( $slot ) {
			case 2:
				return self::default_title_price_right_html();
			case 3:
				return self::html_price_left_qr();
			case 4:
				return self::html_sale_banner();
			case 5:
				return self::html_qr_cta_panel();
			case 6:
				return self::html_accent_header();
			case 7:
				return self::html_orange_sale();
			case 8:
				return self::html_qr_only();
			case 9:
				return self::html_price_hero();
			case 10:
				return self::html_hang_tag();
			case 11:
				return self::html_minimal_white();
			case 12:
				return self::html_grocery_dual();
			case 1:
			default:
				return self::default_free_store_html();
		}
	}

	/**
	 * Default meta for a slot.
	 *
	 * @param int $slot Slot 1–12.
	 * @return array
	 */
	public static function default_meta_for_slot( $slot ) {
		$slot    = absint( $slot );
		$catalog = self::catalog();
		$info    = isset( $catalog[ $slot ] ) ? $catalog[ $slot ] : $catalog[1];
		$vars    = self::default_vars();

		$base = array(
			'name'           => $info['name'],
			'slug'           => $info['slug'],
			'vars'           => $vars,
			'zones'          => array(
				'brand' => true,
				'title' => true,
				'sku'   => true,
				'stock' => true,
			),
			'layout_version' => 4,
			'qr_design_id'   => '',
		);

		switch ( $slot ) {
			case 2:
				$base['vars']['qr_size']    = 96;
				$base['vars']['brand_size'] = 11;
				$base['vars']['title_size'] = 16;
				break;
			case 3:
				$base['vars']['qr_size']      = 88;
				$base['vars']['price_size']   = 42;
				$base['vars']['title_size']   = 14;
				$base['vars']['label_width']  = 440;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#cccccc';
				$base['vars']['label_bg']     = '#ffffff';
				$base['vars']['price_color']  = '#111111';
				break;
			case 4:
				$base['vars']['qr_size']      = 72;
				$base['vars']['price_size']   = 26;
				$base['vars']['title_size']   = 14;
				$base['vars']['label_width']  = 440;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#dddddd';
				$base['vars']['label_bg']     = '#e8e8e8';
				$base['vars']['price_color']  = '#111111';
				break;
			case 5:
				$base['vars']['qr_size']      = 80;
				$base['vars']['price_size']   = 28;
				$base['vars']['title_size']   = 15;
				$base['vars']['brand_size']   = 12;
				$base['vars']['label_width']  = 460;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#dddddd';
				$base['vars']['label_bg']     = '#e6e6e6';
				$base['vars']['qr_bg']        = '#000000';
				$base['vars']['price_color']  = '#e11d2e';
				break;
			case 6:
				$base['vars']['qr_size']      = 78;
				$base['vars']['price_size']   = 36;
				$base['vars']['title_size']   = 13;
				$base['vars']['label_width']  = 440;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#dddddd';
				$base['vars']['label_bg']     = '#e8e8e8';
				$base['vars']['price_color']  = '#111111';
				break;
			case 7:
				$base['vars']['qr_size']      = 84;
				$base['vars']['price_size']   = 32;
				$base['vars']['title_size']   = 14;
				$base['vars']['label_width']  = 440;
				$base['vars']['border_width'] = 3;
				$base['vars']['border_color'] = '#cccccc';
				$base['vars']['label_bg']     = '#ffffff';
				$base['vars']['price_color']  = '#f07a1a';
				$base['vars']['stock_bg']     = '#f07a1a';
				$base['vars']['stock_in_bg']  = '#f07a1a';
				$base['vars']['stock_out_bg'] = '#c62828';
				break;
			case 8:
				$base['vars']['qr_size']      = 120;
				$base['vars']['title_size']   = 11;
				$base['vars']['label_width']  = 180;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#cccccc';
				$base['vars']['label_bg']     = '#ffffff';
				$base['zones']['brand']       = false;
				$base['zones']['stock']       = false;
				break;
			case 9:
				$base['vars']['qr_size']      = 64;
				$base['vars']['price_size']   = 48;
				$base['vars']['title_size']   = 13;
				$base['vars']['label_width']  = 400;
				$base['vars']['border_width'] = 3;
				$base['vars']['border_color'] = '#333333';
				$base['vars']['label_bg']     = '#f5f5f5';
				$base['vars']['price_color']  = '#9b1c1c';
				break;
			case 10:
				$base['vars']['qr_size']      = 100;
				$base['vars']['price_size']   = 22;
				$base['vars']['brand_size']   = 14;
				$base['vars']['title_size']   = 13;
				$base['vars']['label_width']  = 280;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#222222';
				$base['vars']['label_bg']     = '#ffffff';
				$base['vars']['price_color']  = '#111111';
				$base['layout']               = array(
					'enabled'   => 1,
					'vertical'  => 1,
					'punchHole' => 1,
					'header'    => array(),
					'left'      => array(
						array( 'field' => 'brand', 'dir' => 'stack', 'full' => 0 ),
						array( 'field' => 'title', 'dir' => 'stack', 'full' => 0 ),
						array( 'field' => 'qr', 'dir' => 'stack', 'full' => 0 ),
						array( 'field' => 'price', 'dir' => 'stack', 'full' => 0 ),
						array( 'field' => 'sku', 'dir' => 'stack', 'full' => 0 ),
						array( 'field' => 'stock', 'dir' => 'stack', 'full' => 0 ),
					),
					'right'     => array(),
					'footer'    => array(),
					'hdrH'      => 28,
					'ftrH'      => 28,
					'leftPct'   => 100,
					'headerBg'  => '',
					'footerBg'  => '',
					'align'     => array(
						'header' => array( 'h' => 'center' ),
						'left'   => array( 'v' => 'top', 'h' => 'center' ),
						'right'  => array( 'v' => 'top', 'h' => 'center' ),
						'footer' => array( 'h' => 'center' ),
					),
				);
				break;
			case 11:
				$base['vars']['qr_size']      = 72;
				$base['vars']['price_size']   = 24;
				$base['vars']['brand_size']   = 10;
				$base['vars']['title_size']   = 14;
				$base['vars']['label_width']  = 400;
				$base['vars']['border_width'] = 1;
				$base['vars']['border_color'] = '#dddddd';
				$base['vars']['label_bg']     = '#ffffff';
				$base['vars']['price_color']  = '#111111';
				break;
			case 12:
				$base['vars']['qr_size']      = 90;
				$base['vars']['price_size']   = 40;
				$base['vars']['title_size']   = 14;
				$base['vars']['label_width']  = 440;
				$base['vars']['border_width'] = 2;
				$base['vars']['border_color'] = '#bbbbbb';
				$base['vars']['label_bg']     = '#ffffff';
				$base['vars']['price_color']  = '#111111';
				break;
			case 1:
			default:
				$base['vars']['qr_size']      = 88;
				$base['vars']['title_size']   = 15;
				$base['vars']['price_size']   = 22;
				$base['vars']['label_width']  = 360;
				$base['vars']['label_pad']    = 10;
				$base['vars']['label_pad_t']  = 10;
				$base['vars']['label_pad_r']  = 10;
				$base['vars']['label_pad_b']  = 10;
				$base['vars']['label_pad_l']  = 10;
				$base['vars']['border_on']    = 0;
				$base['vars']['border_width'] = 0;
				$base['vars']['border_color'] = '#111111';
				$base['vars']['label_bg']     = '#ffffff';
				$base['vars']['qr_bg']        = '#ffffff';
				$base['vars']['price_color']  = '#111111';
				$base['vars']['title_color']  = '#111111';
				$base['vars']['attr_color']   = '#111111';
				$base['vars']['attr_size']    = 12;
				$base['vars']['title_font']   = 'inherit';
				$base['vars']['price_font']   = 'inherit';
				$base['vars']['attr_font']    = 'inherit';
				$base['vars']['brand_size']   = 11;
				$base['vars']['sku_size']     = 10;
				$base['vars']['stock_size']   = 10;
				$base['vars']['brand_color']  = '#111111';
				$base['vars']['sku_color']    = '#333333';
				$base['vars']['stock_color']  = '#ffffff';
				$base['vars']['title_weight'] = 700;
				$base['vars']['price_weight'] = 800;
				$base['vars']['brand_weight'] = 700;
				$base['vars']['sku_weight']   = 400;
				$base['vars']['attr_weight']  = 400;
				$base['vars']['stock_weight'] = 600;
				$base['zones']                = array(
					'qr'        => true,
					'brand'     => false,
					'title'     => true,
					'price'     => true,
					'sku'       => false,
					'stock'     => false,
					'variation' => true,
				);
				break;
		}

		return $base;
	}

	/**
	 * Seed all catalog slots if empty (never overwrites non-empty).
	 */
	public static function maybe_seed() {
		$html = get_option( 'wooqr_label_1', null );
		if ( null === $html || false === $html || '' === $html || false === strpos( (string) $html, 'wooqr-label--free-store' ) ) {
			update_option( 'wooqr_label_1', self::default_free_store_html(), false );
			update_option( 'wooqr_label_1_meta', self::default_meta_for_slot( 1 ), false );
		} else {
			if ( false === strpos( (string) $html, 'data-zone="brand"' ) ) {
				update_option( 'wooqr_label_1', self::default_free_store_html(), false );
			}
			if ( false === get_option( 'wooqr_label_1_meta', false ) ) {
				update_option( 'wooqr_label_1_meta', self::default_meta_for_slot( 1 ), false );
			}
		}
		update_option( self::DEFAULT_REF_OPTION, array( 'type' => 'preset', 'slot' => 1 ), false );
	}

	/**
	 * One-time Design 2 migration (never re-runs; never clobbers user edits).
	 */
	public static function ensure_design_2() {
		return;
		if ( get_option( 'wooqr_label_design2_migrated_v3' ) ) {
			return;
		}
		$html = get_option( 'wooqr_label_2', null );
		// Only install when missing/empty, or still the pre-v3 layout (brand inside qr-wrap).
		$needs_install = ( null === $html || false === $html || '' === $html );
		$needs_migrate = is_string( $html )
			&& false !== strpos( $html, 'wooqr-label--title-price-right' )
			&& (bool) preg_match( '/qr-wrap[^>]*>\s*<div class="brand"/', $html );
		if ( $needs_install || $needs_migrate ) {
			update_option( 'wooqr_label_2', self::default_title_price_right_html(), false );
			update_option( 'wooqr_label_2_meta', self::default_meta_for_slot( 2 ), false );
		}
		update_option( 'wooqr_label_design2_migrated_v3', 1, false );
	}

	/**
	 * Install slots 3–12 once (catalog v4 rollout).
	 */
	public static function ensure_extra_designs() {
		return;
		if ( get_option( 'wooqr_labels_catalog_v4' ) ) {
			return;
		}
		for ( $slot = 3; $slot <= self::MAX_SLOTS; $slot++ ) {
			$existing = get_option( 'wooqr_label_' . $slot, null );
			if ( null === $existing || false === $existing || '' === $existing ) {
				update_option( 'wooqr_label_' . $slot, self::default_html_for_slot( $slot ), false );
				update_option( 'wooqr_label_' . $slot . '_meta', self::default_meta_for_slot( $slot ), false );
			}
		}
		update_option( 'wooqr_labels_catalog_v4', 1, false );
	}

	/**
	 * Stored default label reference option key.
	 */
	const DEFAULT_REF_OPTION = 'wooqr_default_label_ref';

	/**
	 * Legacy preset-only default slot option.
	 */
	const LEGACY_DEFAULT_SLOT_OPTION = 'wooqr_default_label_slot';

	/**
	 * Resolve the store default label (preset slot or custom template).
	 *
	 * @return array{type:string,slot?:int,id?:string}
	 */
	public static function get_default_ref() {
		$ref = get_option( self::DEFAULT_REF_OPTION, array() );
		if ( is_array( $ref ) && ! empty( $ref['type'] ) ) {
			if ( 'custom' === $ref['type'] && ! empty( $ref['id'] ) && class_exists( 'WooQR_Custom_Labels' ) && WooQR_Custom_Labels::get( $ref['id'] ) ) {
				return array(
					'type' => 'custom',
					'id'   => sanitize_key( (string) $ref['id'] ),
					'slot' => isset( $ref['slot'] ) ? max( 1, min( self::MAX_SLOTS, absint( $ref['slot'] ) ) ) : 1,
				);
			}
			if ( 'preset' === $ref['type'] ) {
				$slot = isset( $ref['slot'] ) ? absint( $ref['slot'] ) : 1;
				return array(
					'type' => 'preset',
					'slot' => max( 1, min( self::MAX_SLOTS, $slot ) ),
				);
			}
		}

		$slot = max( 1, min( self::MAX_SLOTS, absint( get_option( self::LEGACY_DEFAULT_SLOT_OPTION, 1 ) ) ) );
		return array(
			'type' => 'preset',
			'slot' => $slot,
		);
	}

	/**
	 * Persist store default label for Bulk + Label Design.
	 *
	 * @param string $type      preset|custom.
	 * @param int    $slot      Preset slot (also stored for custom source).
	 * @param string $custom_id Custom label id when type is custom.
	 * @return array
	 */
	public static function set_default_ref( $type, $slot = 1, $custom_id = '' ) {
		$slot = max( 1, min( self::MAX_SLOTS, absint( $slot ) ) );
		$custom_id = sanitize_key( (string) $custom_id );

		if ( 'custom' === $type && $custom_id && class_exists( 'WooQR_Custom_Labels' ) && WooQR_Custom_Labels::get( $custom_id ) ) {
			$ref = array(
				'type' => 'custom',
				'id'   => $custom_id,
				'slot' => $slot,
			);
		} else {
			$ref = array(
				'type' => 'preset',
				'slot' => $slot,
			);
		}

		update_option( self::DEFAULT_REF_OPTION, $ref, false );
		update_option( self::LEGACY_DEFAULT_SLOT_OPTION, $slot, false );

		return $ref;
	}

	/**
	 * Whether a preset slot or custom id is the store default.
	 *
	 * @param int    $slot      Preset slot.
	 * @param string $custom_id Custom id (empty for presets).
	 * @return bool
	 */
	public static function is_default( $slot, $custom_id = '' ) {
		$ref       = self::get_default_ref();
		$custom_id = sanitize_key( (string) $custom_id );

		if ( 'custom' === $ref['type'] ) {
			return '' !== $custom_id && $custom_id === $ref['id'];
		}

		return '' === $custom_id && (int) $slot === (int) $ref['slot'];
	}

	/**
	 * Value for &lt;select&gt; options (slot number or custom-{id}).
	 *
	 * @return string
	 */
	public static function default_select_value() {
		$ref = self::get_default_ref();
		if ( 'custom' === $ref['type'] && ! empty( $ref['id'] ) ) {
			return 'custom-' . $ref['id'];
		}
		return (string) (int) $ref['slot'];
	}

	/**
	 * Load label HTML + meta for a preset slot or custom template.
	 *
	 * @param int    $slot      Preset slot (1–MAX_SLOTS).
	 * @param string $custom_id Custom label id.
	 * @return array{slot:int,custom_id:string,html:string,meta:array}
	 */
	public static function fetch_label_payload( $slot = 1, $custom_id = '' ) {
		self::maybe_seed();
		self::ensure_extra_designs();

		$custom_id = '';
		if ( $custom_id && class_exists( 'WooQR_Custom_Labels' ) ) {
			$row = WooQR_Custom_Labels::get( $custom_id );
			if ( $row ) {
				$meta = isset( $row['meta'] ) && is_array( $row['meta'] ) ? $row['meta'] : array();
				if ( empty( $meta['vars'] ) || ! is_array( $meta['vars'] ) ) {
					$meta['vars'] = self::default_vars();
				} else {
					$meta['vars'] = wp_parse_args( $meta['vars'], self::default_vars() );
				}
				return array(
					'slot'      => isset( $row['source_slot'] ) ? absint( $row['source_slot'] ) : 1,
					'custom_id' => $custom_id,
					'html'      => isset( $row['html'] ) ? (string) $row['html'] : '',
					'meta'      => $meta,
				);
			}
		}

		$slot = 1;
		$html = get_option( 'wooqr_label_' . $slot, '' );
		if ( '' === $html || false === $html ) {
			$html = self::default_html_for_slot( $slot );
		}

		$meta = get_option( 'wooqr_label_' . $slot . '_meta', array() );
		if ( ( ! is_array( $meta ) || empty( $meta ) ) ) {
			$meta = self::default_meta_for_slot( $slot );
		}
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		if ( empty( $meta['vars'] ) || ! is_array( $meta['vars'] ) ) {
			$meta['vars'] = self::default_meta_for_slot( $slot )['vars'];
		} else {
			$meta['vars'] = wp_parse_args( $meta['vars'], self::default_vars() );
		}

		if ( defined( 'WOOQR_FREE' ) && WOOQR_FREE && class_exists( 'WooQR_Free_Label' ) ) {
			$html = self::default_free_store_html();
			$meta = WooQR_Free_Label::normalize_meta( $meta );
		}

		return array(
			'slot'      => $slot,
			'custom_id' => '',
			'html'      => (string) $html,
			'meta'      => $meta,
		);
	}

	/**
	 * Fetch payload for the store default label.
	 *
	 * @return array
	 */
	public static function fetch_default_label_payload() {
		$ref = self::get_default_ref();
		if ( 'custom' === $ref['type'] && ! empty( $ref['id'] ) ) {
			return self::fetch_label_payload( isset( $ref['slot'] ) ? (int) $ref['slot'] : 1, $ref['id'] );
		}
		return self::fetch_label_payload( isset( $ref['slot'] ) ? (int) $ref['slot'] : 1, '' );
	}
}
