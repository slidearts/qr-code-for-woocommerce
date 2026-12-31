<?php
/**
 * Free Label Design screen: one fixed store label with per-element styling.
 *
 * @package WooCommerceQrCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free label preview and style editor.
 */
class WooQR_Free_Label {

	const NONCE = 'wooqr_free_label';

	/**
	 * Hook the free style save.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_wooqr_save_free_label', array( __CLASS__, 'ajax_save' ) );
	}

	/**
	 * Render the free Label Design screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( class_exists( 'WooQR_Label_Templates' ) ) {
			WooQR_Label_Templates::maybe_seed();
		}

		$payload = class_exists( 'WooQR_Label_Templates' )
			? WooQR_Label_Templates::fetch_label_payload( 1 )
			: array(
				'html' => '',
				'meta' => array(),
			);
		$html    = class_exists( 'WooQR_Label_Templates' ) ? WooQR_Label_Templates::default_free_store_html() : '';
		$meta    = self::normalize_meta( isset( $payload['meta'] ) && is_array( $payload['meta'] ) ? $payload['meta'] : array() );
		$sample  = self::sample_product();
		$filled  = self::fill_html( $html, $sample, $meta );
		$vars    = $meta['vars'];
		$zones   = $meta['zones'];
		$fonts   = class_exists( 'WooQRAdminPanel' ) ? WooQRAdminPanel::label_font_groups() : array(
			'system' => array( 'inherit' => 'Default' ),
			'google' => array(),
		);
		$designs = class_exists( 'WooQR_QR_Designs' ) ? WooQR_QR_Designs::list_for_select() : array();

		$features = array(
			__( 'Twelve label presets, plus your own saved templates', 'woocommerce-qrc' ),
			__( 'Drag-and-drop layout, extra fields, header and footer rows', 'woocommerce-qrc' ),
			__( 'Custom text, attributes, and hand-edited HTML', 'woocommerce-qrc' ),
			__( 'Import and export label designs', 'woocommerce-qrc' ),
			__( 'Print the saved Label Design on Avery, thermal, and custom sheets', 'woocommerce-qrc' ),
		);
		?>
		<div class="wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Label Design', 'woocommerce-qrc' ); ?></h1>
			<div class="wqr-label-design wqr-label-design--free" id="wqr-label-design-app">
				<header class="wqr-prop-header">
					<div>
						<p class="wqr-kicker"><?php esc_html_e( 'WooCommerce QR', 'woocommerce-qrc' ); ?></p>
						<h1><?php esc_html_e( 'Label Design', 'woocommerce-qrc' ); ?></h1>
						<p class="wqr-sub"><?php esc_html_e( 'Free includes one store label. Turn each part on or off, then set its font, size, and color. Extra layouts and the layout designer are in Pro.', 'woocommerce-qrc' ); ?></p>
					</div>
				</header>

				<div class="wqr-view" id="wqr-label-view-browse">
					<div class="wqr-free-label-layout">
						<section class="wqr-free-label-stage">
							<p class="wqr-library-group"><?php esc_html_e( 'Included label', 'woocommerce-qrc' ); ?></p>
							<div class="wqr-free-label-preview" id="wqr-browse-preview-host">
								<?php echo $filled; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped sample text. ?>
							</div>
							<p class="wqr-free-label-caption">
								<?php esc_html_e( 'The layout stays fixed: QR on the left, and the fields you enable on the right.', 'woocommerce-qrc' ); ?>
							</p>
							<p class="wqr-free-label-sample">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: sample product name */
										__( 'Preview uses %s.', 'woocommerce-qrc' ),
										$sample['name']
									)
								);
								?>
							</p>
						</section>

						<form class="wqr-free-label-controls" id="wqr-free-label-form" method="post" action="">
							<h2 id="wqr-free-label-controls-title"><?php esc_html_e( 'Label style', 'woocommerce-qrc' ); ?></h2>
							<p class="wqr-free-label-help"><?php esc_html_e( 'These changes apply to this one label and to Bulk print.', 'woocommerce-qrc' ); ?></p>

							<div class="wqr-free-acc-stack">
								<details class="wooqr-field-acc" open>
									<summary><?php esc_html_e( 'Container', 'woocommerce-qrc' ); ?></summary>
									<div class="wooqr-field-acc__body">
										<?php self::render_range( 'wqr-free-label-width', 'label_width', __( 'Width', 'woocommerce-qrc' ), (int) $vars['label_width'], 240, 560, true ); ?>
										<p class="wqr-free-label-help"><?php esc_html_e( 'Centimeters and inches use 96 px per inch.', 'woocommerce-qrc' ); ?></p>
										<?php self::render_range( 'wqr-free-label-pad', 'label_pad', __( 'Padding', 'woocommerce-qrc' ), (int) $vars['label_pad'], 0, 40 ); ?>
										<p class="wqr-free-label-help"><?php esc_html_e( 'Padding is the space inside the container edge.', 'woocommerce-qrc' ); ?></p>
										<div class="wqr-free-field wqr-free-field--check">
											<label for="wqr-free-border-on"><?php esc_html_e( 'Show border', 'woocommerce-qrc' ); ?></label>
											<input type="checkbox" id="wqr-free-border-on" name="border_on" value="1" <?php checked( ! empty( $vars['border_on'] ) ); ?> />
										</div>
										<?php self::render_color( 'wqr-free-border-color', 'border_color', __( 'Border color', 'woocommerce-qrc' ), $vars['border_color'] ); ?>
										<?php self::render_color( 'wqr-free-label-bg', 'label_bg', __( 'Background', 'woocommerce-qrc' ), $vars['label_bg'] ); ?>
									</div>
								</details>

								<details class="wooqr-field-acc wooqr-field-acc--zone" open data-zone-acc="qr">
									<summary>
										<?php self::render_zone_summary( 'qr', __( 'QR code', 'woocommerce-qrc' ), ! empty( $zones['qr'] ) ); ?>
									</summary>
									<div class="wooqr-field-acc__body">
										<div class="wqr-free-field">
											<label for="wqr-free-qr-design"><?php esc_html_e( 'QR template', 'woocommerce-qrc' ); ?></label>
											<select id="wqr-free-qr-design" name="qr_design_id">
												<option value=""><?php esc_html_e( 'Site default', 'woocommerce-qrc' ); ?></option>
												<?php foreach ( $designs as $design ) : ?>
													<option value="<?php echo esc_attr( $design['id'] ); ?>" <?php selected( $meta['qr_design_id'], $design['id'] ); ?>>
														<?php echo esc_html( $design['name'] ); ?>
													</option>
												<?php endforeach; ?>
											</select>
										</div>
										<?php self::render_range( 'wqr-free-qr-size', 'qr_size', __( 'Size', 'woocommerce-qrc' ), (int) $vars['qr_size'], 48, 180, true ); ?>
										<?php self::render_color( 'wqr-free-qr-bg', 'qr_bg', __( 'QR background', 'woocommerce-qrc' ), $vars['qr_bg'] ); ?>
									</div>
								</details>

								<?php
								self::render_text_accordion( 'brand', __( 'Brand / site name', 'woocommerce-qrc' ), $zones, $vars, $fonts, 8, 28, false );
								self::render_text_accordion( 'title', __( 'Product name', 'woocommerce-qrc' ), $zones, $vars, $fonts, 10, 36, true );
								self::render_text_accordion( 'price', __( 'Price', 'woocommerce-qrc' ), $zones, $vars, $fonts, 12, 48, false );
								self::render_text_accordion( 'attr', __( 'Variation', 'woocommerce-qrc' ), $zones, $vars, $fonts, 8, 28, false, 'variation' );
								self::render_text_accordion( 'sku', __( 'SKU', 'woocommerce-qrc' ), $zones, $vars, $fonts, 7, 18, false );
								?>

								<details class="wooqr-field-acc wooqr-field-acc--zone" data-zone-acc="stock">
									<summary>
										<?php self::render_zone_summary( 'stock', __( 'Stock status', 'woocommerce-qrc' ), ! empty( $zones['stock'] ) ); ?>
									</summary>
									<div class="wooqr-field-acc__body">
										<?php self::render_range( 'wqr-free-stock-size', 'stock_size', __( 'Size', 'woocommerce-qrc' ), (int) $vars['stock_size'], 8, 24 ); ?>
										<?php self::render_font_select( 'stock', $vars['stock_font'], $fonts ); ?>
										<?php self::render_weight_select( 'stock', (int) $vars['stock_weight'] ); ?>
										<?php self::render_color( 'wqr-free-stock-color', 'stock_color', __( 'Font color', 'woocommerce-qrc' ), $vars['stock_color'] ); ?>
										<?php self::render_color( 'wqr-free-stock-in-bg', 'stock_in_bg', __( 'In stock', 'woocommerce-qrc' ), $vars['stock_in_bg'] ); ?>
										<?php self::render_color( 'wqr-free-stock-out-bg', 'stock_out_bg', __( 'Out of stock', 'woocommerce-qrc' ), $vars['stock_out_bg'] ); ?>
									</div>
								</details>
							</div>

							<p class="wqr-free-label-actions">
								<button type="submit" class="wqr-btn wqr-btn-primary" id="wqr-free-label-save"><?php esc_html_e( 'Save label style', 'woocommerce-qrc' ); ?></button>
								<span class="wqr-free-label-status" id="wqr-free-label-status" role="status" aria-live="polite"></span>
							</p>
						</form>

						<aside class="wqr-free-pro-card">
							<p class="wqr-kicker"><?php esc_html_e( 'Pro', 'woocommerce-qrc' ); ?></p>
							<h2><?php esc_html_e( 'Unlock Pro for custom labels', 'woocommerce-qrc' ); ?></h2>
							<p><?php esc_html_e( 'Free keeps this one layout and lets you style each part. Pro adds more label designs and the layout designer, so you can change the structure as well as the style.', 'woocommerce-qrc' ); ?></p>
							<ul>
								<?php foreach ( $features as $feature ) : ?>
									<li><?php echo esc_html( $feature ); ?></li>
								<?php endforeach; ?>
							</ul>
							<p>
								<a class="wqr-btn wqr-btn-primary" href="https://wooqr.com/" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'View Pro features', 'woocommerce-qrc' ); ?>
								</a>
							</p>
						</aside>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the free label style. Layout HTML stays fixed.
	 *
	 * @return void
	 */
	public static function ajax_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'woocommerce-qrc' ) ), 403 );
		}
		check_ajax_referer( self::NONCE, 'nonce' );

		$posted_vars = array();
		foreach ( self::posted_var_keys() as $key ) {
			if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
				$posted_vars[ $key ] = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- normalize_meta sanitizes.
			}
		}
		$posted_vars['border_on'] = ! empty( $_POST['border_on'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$zones = array();
		foreach ( array( 'qr', 'brand', 'title', 'price', 'variation', 'sku', 'stock' ) as $zone ) {
			$zones[ $zone ] = ! empty( $_POST[ 'zone_' . $zone ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$raw = array(
			'qr_design_id' => isset( $_POST['qr_design_id'] ) ? sanitize_key( wp_unslash( (string) $_POST['qr_design_id'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'vars'         => $posted_vars,
			'zones'        => $zones,
		);

		$meta = self::normalize_meta( $raw );
		$html = WooQR_Label_Templates::default_free_store_html();
		update_option( 'wooqr_label_1', $html, false );
		update_option( 'wooqr_label_1_meta', $meta, false );
		update_option( 'wooqr_default_label_ref', array( 'type' => 'preset', 'slot' => 1 ), false );

		wp_send_json_success(
			array(
				'message' => __( 'Label style saved.', 'woocommerce-qrc' ),
				'meta'    => $meta,
			)
		);
	}

	/**
	 * Keep only the free style fields, with safe ranges.
	 *
	 * @param array $meta Raw meta.
	 * @return array
	 */
	public static function normalize_meta( $meta ) {
		$defaults = WooQR_Label_Templates::default_meta_for_slot( 1 );
		$vars_in  = isset( $meta['vars'] ) && is_array( $meta['vars'] ) ? $meta['vars'] : array();
		$legacy   = isset( $vars_in['font'] ) ? (string) $vars_in['font'] : ( isset( $vars_in['title_font'] ) ? (string) $vars_in['title_font'] : 'inherit' );
		$legacy   = self::sanitize_font( $legacy );

		$vars = $defaults['vars'];
		$vars['qr_size']      = self::clamp_int( isset( $vars_in['qr_size'] ) ? $vars_in['qr_size'] : $vars['qr_size'], 48, 180, 88 );
		$vars['label_width']  = self::clamp_int( isset( $vars_in['label_width'] ) ? $vars_in['label_width'] : $vars['label_width'], 240, 560, 360 );
		$pad_fallback         = isset( $vars['label_pad'] ) ? $vars['label_pad'] : 10;
		$vars['label_pad']    = self::clamp_range( isset( $vars_in['label_pad'] ) ? $vars_in['label_pad'] : ( isset( $vars_in['label_pad_t'] ) ? $vars_in['label_pad_t'] : $pad_fallback ), 0, 40, 10 );
		$vars['label_pad_t']  = $vars['label_pad'];
		$vars['label_pad_r']  = $vars['label_pad'];
		$vars['label_pad_b']  = $vars['label_pad'];
		$vars['label_pad_l']  = $vars['label_pad'];
		$vars['title_size']   = self::clamp_int( isset( $vars_in['title_size'] ) ? $vars_in['title_size'] : $vars['title_size'], 10, 36, 15 );
		$vars['price_size']   = self::clamp_int( isset( $vars_in['price_size'] ) ? $vars_in['price_size'] : $vars['price_size'], 12, 48, 22 );
		$vars['attr_size']    = self::clamp_int( isset( $vars_in['attr_size'] ) ? $vars_in['attr_size'] : ( isset( $vars['attr_size'] ) ? $vars['attr_size'] : 12 ), 8, 28, 12 );
		$vars['brand_size']   = self::clamp_int( isset( $vars_in['brand_size'] ) ? $vars_in['brand_size'] : ( isset( $vars['brand_size'] ) ? $vars['brand_size'] : 11 ), 8, 28, 11 );
		$vars['sku_size']     = self::clamp_int( isset( $vars_in['sku_size'] ) ? $vars_in['sku_size'] : ( isset( $vars['sku_size'] ) ? $vars['sku_size'] : 10 ), 7, 18, 10 );
		$vars['stock_size']   = self::clamp_int( isset( $vars_in['stock_size'] ) ? $vars_in['stock_size'] : ( isset( $vars['stock_size'] ) ? $vars['stock_size'] : 10 ), 8, 24, 10 );
		$vars['label_bg']     = self::sanitize_color( isset( $vars_in['label_bg'] ) ? $vars_in['label_bg'] : $vars['label_bg'], '#ffffff' );
		$vars['qr_bg']        = self::sanitize_color( isset( $vars_in['qr_bg'] ) ? $vars_in['qr_bg'] : ( isset( $vars['qr_bg'] ) ? $vars['qr_bg'] : '#ffffff' ), '#ffffff' );
		$vars['border_color'] = self::sanitize_color( isset( $vars_in['border_color'] ) ? $vars_in['border_color'] : ( isset( $vars['border_color'] ) ? $vars['border_color'] : '#111111' ), '#111111' );
		$vars['title_color']  = self::sanitize_color( isset( $vars_in['title_color'] ) ? $vars_in['title_color'] : ( isset( $vars['title_color'] ) ? $vars['title_color'] : '#111111' ), '#111111' );
		$vars['price_color']  = self::sanitize_color( isset( $vars_in['price_color'] ) ? $vars_in['price_color'] : $vars['price_color'], '#111111' );
		$vars['attr_color']   = self::sanitize_color( isset( $vars_in['attr_color'] ) ? $vars_in['attr_color'] : ( isset( $vars['attr_color'] ) ? $vars['attr_color'] : '#111111' ), '#111111' );
		$vars['brand_color']  = self::sanitize_color( isset( $vars_in['brand_color'] ) ? $vars_in['brand_color'] : ( isset( $vars['brand_color'] ) ? $vars['brand_color'] : '#111111' ), '#111111' );
		$vars['sku_color']    = self::sanitize_color( isset( $vars_in['sku_color'] ) ? $vars_in['sku_color'] : ( isset( $vars['sku_color'] ) ? $vars['sku_color'] : '#333333' ), '#333333' );
		$vars['stock_color']  = self::sanitize_color( isset( $vars_in['stock_color'] ) ? $vars_in['stock_color'] : ( isset( $vars['stock_color'] ) ? $vars['stock_color'] : '#ffffff' ), '#ffffff' );
		$vars['stock_in_bg']  = self::sanitize_color( isset( $vars_in['stock_in_bg'] ) ? $vars_in['stock_in_bg'] : ( isset( $vars['stock_in_bg'] ) ? $vars['stock_in_bg'] : '#2e7d32' ), '#2e7d32' );
		$vars['stock_out_bg'] = self::sanitize_color( isset( $vars_in['stock_out_bg'] ) ? $vars_in['stock_out_bg'] : ( isset( $vars['stock_out_bg'] ) ? $vars['stock_out_bg'] : '#c62828' ), '#c62828' );
		$vars['stock_bg']     = $vars['stock_in_bg'];

		$font_fields = array( 'title', 'price', 'attr', 'brand', 'sku', 'stock' );
		foreach ( $font_fields as $field ) {
			$font_key           = $field . '_font';
			$vars[ $font_key ]  = self::sanitize_font( isset( $vars_in[ $font_key ] ) ? (string) $vars_in[ $font_key ] : $legacy );
			$weight_key         = $field . '_weight';
			$weight_fallback    = isset( $vars[ $weight_key ] ) ? (int) $vars[ $weight_key ] : 400;
			$vars[ $weight_key ] = self::sanitize_weight( isset( $vars_in[ $weight_key ] ) ? $vars_in[ $weight_key ] : $weight_fallback, $weight_fallback );
		}

		$vars['border_on']    = ! empty( $vars_in['border_on'] ) ? 1 : 0;
		$vars['border_width'] = $vars['border_on'] ? 1 : 0;

		$zones_in = isset( $meta['zones'] ) && is_array( $meta['zones'] ) ? $meta['zones'] : array();
		$zones    = array();
		$zone_defaults = array(
			'qr'        => true,
			'brand'     => false,
			'title'     => true,
			'price'     => true,
			'variation' => true,
			'sku'       => false,
			'stock'     => false,
		);
		foreach ( $zone_defaults as $zone => $default ) {
			$zones[ $zone ] = array_key_exists( $zone, $zones_in ) ? ! empty( $zones_in[ $zone ] ) : $default;
		}

		$design = isset( $meta['qr_design_id'] ) ? sanitize_key( (string) $meta['qr_design_id'] ) : '';
		if ( '' !== $design && class_exists( 'WooQR_QR_Designs' ) ) {
			$store = WooQR_QR_Designs::get_store();
			if ( empty( $store['designs'][ $design ] ) ) {
				$design = '';
			}
		}

		return array(
			'name'           => 'Store Label',
			'slug'           => 'free-store',
			'vars'           => $vars,
			'zones'          => $zones,
			'layout_version' => 4,
			'qr_design_id'   => $design,
		);
	}

	/**
	 * Sample product for the free preview.
	 *
	 * @return array{id:int,name:string,price:string,variation:string,url:string,brand:string,sku:string,stock:string,stock_status:string}
	 */
	public static function sample_product() {
		$fallback = array(
			'id'           => 0,
			'name'         => __( 'Sample product', 'woocommerce-qrc' ),
			'price'        => '19.00',
			'variation'    => __( 'Size: Large', 'woocommerce-qrc' ),
			'url'          => home_url( '/' ),
			'brand'        => get_bloginfo( 'name' ),
			'sku'          => 'SKU-100',
			'stock'        => __( 'In stock', 'woocommerce-qrc' ),
			'stock_status' => 'instock',
		);

		if ( ! function_exists( 'wc_get_products' ) ) {
			return $fallback;
		}

		$products = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 8,
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'objects',
			)
		);
		if ( empty( $products ) ) {
			return $fallback;
		}

		$product = $products[0];
		foreach ( $products as $candidate ) {
			if ( $candidate && $candidate->is_type( 'variable' ) ) {
				$product = $candidate;
				break;
			}
		}

		$variation_text = '';
		$url            = $product->get_permalink();
		$price          = wp_strip_all_tags( $product->get_price_html() );
		$sku            = $product->get_sku();
		$status         = $product->get_stock_status();
		if ( $product->is_type( 'variable' ) ) {
			$children = $product->get_children();
			if ( ! empty( $children ) ) {
				$variation = wc_get_product( $children[0] );
				if ( $variation ) {
					$url    = $variation->get_permalink();
					$price  = wp_strip_all_tags( $variation->get_price_html() );
					$sku    = $variation->get_sku() ? $variation->get_sku() : $sku;
					$status = $variation->get_stock_status();
					$bits   = array();
					foreach ( $variation->get_attributes() as $key => $value ) {
						if ( '' === (string) $value ) {
							continue;
						}
						$label  = wc_attribute_label( str_replace( 'attribute_', '', $key ), $product );
						$bits[] = $label . ': ' . $value;
					}
					$variation_text = implode( ' · ', $bits );
				}
			}
		}

		return array(
			'id'           => (int) $product->get_id(),
			'name'         => $product->get_name(),
			'price'        => $price ? $price : $fallback['price'],
			'variation'    => $variation_text,
			'url'          => $url ? $url : $fallback['url'],
			'brand'        => get_bloginfo( 'name' ),
			'sku'          => $sku ? $sku : $fallback['sku'],
			'stock'        => self::stock_label( $status ),
			'stock_status' => $status ? $status : 'instock',
		);
	}

	/**
	 * Replace label tokens with sample text and apply saved style.
	 *
	 * @param string $html   Label HTML.
	 * @param array  $sample Sample product.
	 * @param array  $meta   Label meta.
	 * @return string
	 */
	public static function fill_html( $html, $sample, $meta = array() ) {
		$meta = self::normalize_meta( is_array( $meta ) ? $meta : array() );
		$map  = array(
			'[post_title]' => esc_html( $sample['name'] ),
			'[price]'      => esc_html( $sample['price'] ),
			'[variation]'  => esc_html( $sample['variation'] ),
			'[brand]'      => esc_html( isset( $sample['brand'] ) ? $sample['brand'] : '' ),
			'[sku]'        => esc_html( isset( $sample['sku'] ) ? $sample['sku'] : '' ),
			'[stock]'      => esc_html( isset( $sample['stock'] ) ? $sample['stock'] : '' ),
		);
		$out  = strtr( (string) $html, $map );
		$size = (int) $meta['vars']['qr_size'];
		$out  = preg_replace(
			'/<div class="iqr-image"><\/div>/',
			'<div class="iqr-image product_qrcode" data-wooqr-text="' . esc_attr( $sample['url'] ) . '" data-wooqr-size="' . esc_attr( (string) $size ) . '" data-wooqr-design="' . esc_attr( $meta['qr_design_id'] ) . '"></div>',
			$out,
			1
		);
		$style = self::style_attr( $meta );
		$out   = preg_replace(
			'/<div class="wooqr-label wooqr-label--free-store">/',
			'<div class="wooqr-label wooqr-label--free-store" style="' . esc_attr( $style ) . '">',
			$out,
			1
		);
		$status = isset( $sample['stock_status'] ) ? $sample['stock_status'] : 'instock';
		$out    = preg_replace(
			'/<div class="stock" data-zone="stock">/',
			'<div class="stock" data-zone="stock" data-stock="' . esc_attr( $status ) . '">',
			$out,
			1
		);
		foreach ( $meta['zones'] as $zone => $on ) {
			if ( $on ) {
				continue;
			}
			$out = preg_replace(
				'/(<[^>]*data-zone="' . preg_quote( $zone, '/' ) . '"[^>]*)(>)/',
				'$1 style="display:none"$2',
				$out
			);
		}
		return is_string( $out ) ? $out : (string) $html;
	}

	/**
	 * Inline CSS variables for the free label.
	 *
	 * @param array $meta Normalized meta.
	 * @return string
	 */
	public static function style_attr( $meta ) {
		$vars  = $meta['vars'];
		$parts = array(
			'--wooqr-qr-size:' . (int) $vars['qr_size'] . 'px',
			'--wooqr-label-width:' . (int) $vars['label_width'] . 'px',
			'--wooqr-title-size:' . (int) $vars['title_size'] . 'px',
			'--wooqr-price-size:' . (int) $vars['price_size'] . 'px',
			'--wooqr-attr-size:' . (int) $vars['attr_size'] . 'px',
			'--wooqr-brand-size:' . (int) $vars['brand_size'] . 'px',
			'--wooqr-sku-size:' . (int) $vars['sku_size'] . 'px',
			'--wooqr-stock-size:' . (int) $vars['stock_size'] . 'px',
			'--wooqr-label-bg:' . $vars['label_bg'],
			'--wooqr-qr-bg:' . $vars['qr_bg'],
			'--wooqr-title-color:' . $vars['title_color'],
			'--wooqr-price-color:' . $vars['price_color'],
			'--wooqr-attr-color:' . $vars['attr_color'],
			'--wooqr-brand-color:' . $vars['brand_color'],
			'--wooqr-sku-color:' . $vars['sku_color'],
			'--wooqr-stock-color:' . $vars['stock_color'],
			'--wooqr-stock-in-bg:' . $vars['stock_in_bg'],
			'--wooqr-stock-out-bg:' . $vars['stock_out_bg'],
			'--wooqr-stock-bg:' . $vars['stock_in_bg'],
			'--wooqr-title-font:' . self::font_family_css( $vars['title_font'] ),
			'--wooqr-price-font:' . self::font_family_css( $vars['price_font'] ),
			'--wooqr-attr-font:' . self::font_family_css( $vars['attr_font'] ),
			'--wooqr-brand-font:' . self::font_family_css( $vars['brand_font'] ),
			'--wooqr-sku-font:' . self::font_family_css( $vars['sku_font'] ),
			'--wooqr-stock-font:' . self::font_family_css( $vars['stock_font'] ),
			'--wooqr-title-weight:' . (int) $vars['title_weight'],
			'--wooqr-price-weight:' . (int) $vars['price_weight'],
			'--wooqr-attr-weight:' . (int) $vars['attr_weight'],
			'--wooqr-brand-weight:' . (int) $vars['brand_weight'],
			'--wooqr-sku-weight:' . (int) $vars['sku_weight'],
			'--wooqr-stock-weight:' . (int) $vars['stock_weight'],
			'--wooqr-label-pad:' . (int) $vars['label_pad'] . 'px',
			'--wooqr-label-pad-t:' . (int) $vars['label_pad'] . 'px',
			'--wooqr-label-pad-r:' . (int) $vars['label_pad'] . 'px',
			'--wooqr-label-pad-b:' . (int) $vars['label_pad'] . 'px',
			'--wooqr-label-pad-l:' . (int) $vars['label_pad'] . 'px',
			'--wooqr-border-width:' . (int) $vars['border_width'] . 'px',
			'--wooqr-border-color:' . $vars['border_color'],
		);
		return implode( ';', $parts ) . ';';
	}

	/**
	 * Enqueue free Label Design assets.
	 *
	 * @return void
	 */
	public static function enqueue() {
		global $WooQR;
		$css = dirname( __DIR__ ) . '/assets/admin/css/wooqr-label-design.css';
		$ver = file_exists( $css ) ? (string) filemtime( $css ) : $WooQR->version;
		wp_enqueue_style( 'wcqrc-product', $WooQR->plugin_url . 'assets/admin/css/wooqr-product.css', array(), $WooQR->version );
		wp_enqueue_style( 'wooqr-label-design', $WooQR->plugin_url . 'assets/admin/css/wooqr-label-design.css', array( 'wcqrc-product' ), $ver );
		$free_css = dirname( __DIR__ ) . '/assets/admin/css/wooqr-free-label.css';
		$free_ver = file_exists( $free_css ) ? (string) filemtime( $free_css ) : $WooQR->version;
		wp_enqueue_style( 'wooqr-free-label', $WooQR->plugin_url . 'assets/admin/css/wooqr-free-label.css', array( 'wooqr-label-design' ), $free_ver );

		wp_enqueue_script( 'qr-code-styling', $WooQR->plugin_url . 'assets/common/js/qr-code-styling.js', array(), '1.9.2', true );
		wp_enqueue_script( 'wooqr-styling-core', $WooQR->plugin_url . 'assets/common/js/wooqr-styling-core.js', array( 'qr-code-styling' ), $WooQR->version, true );
		wp_enqueue_script( 'wooqr-render', $WooQR->plugin_url . 'assets/common/js/wooqr-qr-render.js', array( 'wooqr-styling-core' ), $WooQR->version, true );
		wp_localize_script(
			'wooqr-render',
			'wooqr',
			array(
				'qr_designs' => class_exists( 'WooQR_QR_Designs' ) ? WooQR_QR_Designs::get_store() : array(),
			)
		);
		$free_js = dirname( __DIR__ ) . '/assets/admin/js/wooqr-free-label.js';
		$js_ver  = file_exists( $free_js ) ? (string) filemtime( $free_js ) : $WooQR->version;
		wp_enqueue_script( 'wooqr-free-label', $WooQR->plugin_url . 'assets/admin/js/wooqr-free-label.js', array( 'jquery', 'wooqr-render' ), $js_ver, true );

		$payload = WooQR_Label_Templates::fetch_label_payload( 1 );
		$meta    = self::normalize_meta( isset( $payload['meta'] ) ? $payload['meta'] : array() );
		wp_localize_script(
			'wooqr-free-label',
			'wooqrFreeLabel',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( self::NONCE ),
				'meta'  => $meta,
				'fonts' => self::font_css_map(),
				'saved' => __( 'Label style saved.', 'woocommerce-qrc' ),
				'error' => __( 'Could not save the label style.', 'woocommerce-qrc' ),
			)
		);
	}

	/**
	 * Accordion summary with an enable toggle.
	 *
	 * @param string $zone    Zone key.
	 * @param string $title   Visible name.
	 * @param bool   $checked Whether the zone is on.
	 * @return void
	 */
	private static function render_zone_summary( $zone, $title, $checked ) {
		?>
		<span class="wooqr-field-zone-acc__title"><?php echo esc_html( $title ); ?></span>
		<label class="wooqr-field-zone-acc__enable" onclick="event.stopPropagation();">
			<span class="wooqr-field-zone-acc__enable-text"><?php esc_html_e( 'Enable', 'woocommerce-qrc' ); ?></span>
			<input type="checkbox" name="zone_<?php echo esc_attr( $zone ); ?>" value="1" <?php checked( $checked ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label */ __( 'Enable %s', 'woocommerce-qrc' ), $title ) ); ?>" />
		</label>
		<?php
	}

	/**
	 * Text-field accordion.
	 *
	 * @param string $field   Var prefix.
	 * @param string $title   Visible name.
	 * @param array  $zones   Zone map.
	 * @param array  $vars    Style vars.
	 * @param array  $fonts   Font groups.
	 * @param int    $min     Minimum size.
	 * @param int    $max     Maximum size.
	 * @param bool   $open    Whether the accordion starts open.
	 * @param string $zone    Zone key when it differs from the field key.
	 * @return void
	 */
	private static function render_text_accordion( $field, $title, $zones, $vars, $fonts, $min, $max, $open, $zone = '' ) {
		$zone = $zone ? $zone : $field;
		?>
		<details class="wooqr-field-acc wooqr-field-acc--zone" <?php echo $open ? 'open' : ''; ?> data-zone-acc="<?php echo esc_attr( $zone ); ?>">
			<summary>
				<?php self::render_zone_summary( $zone, $title, ! empty( $zones[ $zone ] ) ); ?>
			</summary>
			<div class="wooqr-field-acc__body">
				<?php self::render_range( 'wqr-free-' . $field . '-size', $field . '_size', __( 'Size', 'woocommerce-qrc' ), (int) $vars[ $field . '_size' ], $min, $max ); ?>
				<?php self::render_font_select( $field, $vars[ $field . '_font' ], $fonts ); ?>
				<?php self::render_weight_select( $field, (int) $vars[ $field . '_weight' ] ); ?>
				<?php self::render_color( 'wqr-free-' . $field . '-color', $field . '_color', __( 'Font color', 'woocommerce-qrc' ), $vars[ $field . '_color' ] ); ?>
			</div>
		</details>
		<?php
	}

	/**
	 * Font select for one field.
	 *
	 * @param string $field Field key.
	 * @param string $value Current font.
	 * @param array  $fonts Font groups.
	 * @return void
	 */
	private static function render_font_select( $field, $value, $fonts ) {
		?>
		<div class="wqr-free-field">
			<label for="wqr-free-<?php echo esc_attr( $field ); ?>-font"><?php esc_html_e( 'Font', 'woocommerce-qrc' ); ?></label>
			<select id="wqr-free-<?php echo esc_attr( $field ); ?>-font" name="<?php echo esc_attr( $field ); ?>_font">
				<?php foreach ( $fonts as $group ) : ?>
					<?php foreach ( $group as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	/**
	 * Font weight select for one field.
	 *
	 * @param string $field Field key.
	 * @param int    $value Current weight.
	 * @return void
	 */
	private static function render_weight_select( $field, $value ) {
		$weights = array(
			300 => __( 'Light', 'woocommerce-qrc' ),
			400 => __( 'Regular', 'woocommerce-qrc' ),
			500 => __( 'Medium', 'woocommerce-qrc' ),
			600 => __( 'Semi-bold', 'woocommerce-qrc' ),
			700 => __( 'Bold', 'woocommerce-qrc' ),
			800 => __( 'Extra-bold', 'woocommerce-qrc' ),
		);
		?>
		<div class="wqr-free-field">
			<label for="wqr-free-<?php echo esc_attr( $field ); ?>-weight"><?php esc_html_e( 'Font weight', 'woocommerce-qrc' ); ?></label>
			<select id="wqr-free-<?php echo esc_attr( $field ); ?>-weight" name="<?php echo esc_attr( $field ); ?>_weight">
				<?php foreach ( $weights as $weight => $label ) : ?>
					<option value="<?php echo esc_attr( (string) $weight ); ?>" <?php selected( $value, $weight ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	/**
	 * Range control.
	 *
	 * @param string $id    Input id.
	 * @param string $name  Input name.
	 * @param string $label Label text.
	 * @param int    $value Current value.
	 * @param int    $min   Minimum.
	 * @param int    $max   Maximum.
	 * @param bool   $physical Whether to also show centimeters and inches.
	 * @return void
	 */
	private static function render_range( $id, $name, $label, $value, $min, $max, $physical = false ) {
		?>
		<div class="wqr-free-field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wqr-free-range<?php echo $physical ? ' wqr-free-range--physical' : ''; ?>">
				<input type="range" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" <?php echo $physical ? 'data-physical="1"' : ''; ?> />
				<output for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( self::format_size_label( $value, $physical ) ); ?></output>
			</div>
		</div>
		<?php
	}

	/**
	 * Format a pixel size, optionally with centimeters and inches.
	 *
	 * @param int  $px       Pixel size.
	 * @param bool $physical Include cm and inches.
	 * @return string
	 */
	public static function format_size_label( $px, $physical = false ) {
		$px = absint( $px );
		if ( ! $physical ) {
			return $px . 'px';
		}
		$inches = $px / 96;
		$cm     = $inches * 2.54;
		return sprintf( '%dpx · %scm · %sin', $px, number_format( $cm, 1 ), number_format( $inches, 2 ) );
	}

	/**
	 * Color control.
	 *
	 * @param string $id    Input id.
	 * @param string $name  Input name.
	 * @param string $label Label text.
	 * @param string $value Hex color.
	 * @return void
	 */
	private static function render_color( $id, $name, $label, $value ) {
		?>
		<div class="wqr-free-field wqr-free-field--color">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="color" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
		</div>
		<?php
	}

	/**
	 * Posted style keys accepted by the free save.
	 *
	 * @return string[]
	 */
	private static function posted_var_keys() {
		return array(
			'qr_size',
			'label_width',
			'label_pad',
			'label_bg',
			'qr_bg',
			'border_color',
			'title_size',
			'title_color',
			'title_font',
			'title_weight',
			'price_size',
			'price_color',
			'price_font',
			'price_weight',
			'attr_size',
			'attr_color',
			'attr_font',
			'attr_weight',
			'brand_size',
			'brand_color',
			'brand_font',
			'brand_weight',
			'sku_size',
			'sku_color',
			'sku_font',
			'sku_weight',
			'stock_size',
			'stock_color',
			'stock_font',
			'stock_weight',
			'stock_in_bg',
			'stock_out_bg',
		);
	}

	/**
	 * @param mixed  $value Raw number.
	 * @param int    $min   Minimum.
	 * @param int    $max   Maximum.
	 * @param int    $fallback Fallback.
	 * @return int
	 */
	private static function clamp_int( $value, $min, $max, $fallback ) {
		$number = absint( $value );
		if ( $number < 1 ) {
			$number = (int) $fallback;
		}
		return max( (int) $min, min( (int) $max, $number ) );
	}

	/**
	 * Clamp a number that may be zero.
	 *
	 * @param mixed $value    Raw number.
	 * @param int   $min      Minimum.
	 * @param int   $max      Maximum.
	 * @param int   $fallback Fallback.
	 * @return int
	 */
	private static function clamp_range( $value, $min, $max, $fallback ) {
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			$number = (int) $fallback;
		} else {
			$number = (int) $value;
		}
		return max( (int) $min, min( (int) $max, $number ) );
	}

	/**
	 * @param mixed  $value Raw color.
	 * @param string $fallback Fallback hex.
	 * @return string
	 */
	private static function sanitize_color( $value, $fallback ) {
		$color = sanitize_hex_color( (string) $value );
		return $color ? $color : $fallback;
	}

	/**
	 * @param string $font Font key.
	 * @return string
	 */
	private static function sanitize_font( $font ) {
		$font    = sanitize_text_field( (string) $font );
		$choices = array();
		if ( class_exists( 'WooQRAdminPanel' ) ) {
			$groups  = WooQRAdminPanel::label_font_groups();
			$choices = array_merge( $groups['system'], $groups['google'] );
		}
		return isset( $choices[ $font ] ) ? $font : 'inherit';
	}

	/**
	 * @param mixed $value    Raw weight.
	 * @param int   $fallback Fallback weight.
	 * @return int
	 */
	private static function sanitize_weight( $value, $fallback ) {
		$weight  = absint( $value );
		$allowed = array( 300, 400, 500, 600, 700, 800 );
		return in_array( $weight, $allowed, true ) ? $weight : (int) $fallback;
	}

	/**
	 * @param string $status WooCommerce stock status.
	 * @return string
	 */
	private static function stock_label( $status ) {
		if ( 'outofstock' === $status ) {
			return __( 'Out of stock', 'woocommerce-qrc' );
		}
		if ( 'onbackorder' === $status ) {
			return __( 'On backorder', 'woocommerce-qrc' );
		}
		return __( 'In stock', 'woocommerce-qrc' );
	}

	/**
	 * @return array<string,string>
	 */
	private static function font_css_map() {
		$map = array();
		if ( ! class_exists( 'WooQRAdminPanel' ) ) {
			return array( 'inherit' => 'inherit' );
		}
		$groups = WooQRAdminPanel::label_font_groups();
		foreach ( array_merge( $groups['system'], $groups['google'] ) as $key => $label ) {
			$map[ $key ] = self::font_family_css( $key );
		}
		unset( $label );
		return $map;
	}

	/**
	 * @param string $key Font key.
	 * @return string
	 */
	public static function font_family_css( $key ) {
		switch ( $key ) {
			case 'helvetica':
				return 'Helvetica, Arial, sans-serif';
			case 'georgia':
				return 'Georgia, "Times New Roman", serif';
			case 'system':
				return 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
			case 'mono':
				return '"Courier New", Courier, monospace';
			case 'inherit':
			case '':
				return 'inherit';
			default:
				return '"' . $key . '", sans-serif';
		}
	}
}

if ( is_admin() ) {
	WooQR_Free_Label::init();
}
