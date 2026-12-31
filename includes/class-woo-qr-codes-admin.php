<?php
/**
 * Admin QR meta boxes + enqueues (legacy core, rewritten — Chunk 3).
 *
 * Behavior identical to the pre-rewrite version: same hooks, meta boxes,
 * screens, handles and output classes. Cleaned: metabox uses $post->ID,
 * no rand() asset versions, inline QR script is escaped, font option guarded.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin QR codes screens.
 */
class WCQRCodesAdmin {

	/**
	 * Hook everything.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_product_meta_box' ), 30 );
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'qr_vproduct_metabox_callback' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_script' ), 10 );
	}

	/**
	 * QR Code meta box on products and shop coupons.
	 *
	 * @return void
	 */
	public function add_product_meta_box() {
		global $WooQR;
		add_meta_box(
			'qrcode_product_metabox',
			__( 'QR Code', 'woocommerce-qrc' ),
			array( $this, 'qrcode_content_meta_box' ),
			array( 'product', 'shop_coupon' ),
			'side',
			'default'
		);
	}

	/**
	 * Meta box body: live QR, download, and shortcode copy.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function qrcode_content_meta_box( $post ) {
		$post_id = $post->ID;

		if ( 'shop_coupon' === get_post_type( $post_id ) ) {
			$permalink = function_exists( 'wooqr_coupon_qr_url' )
				? wooqr_coupon_qr_url( get_the_title( $post_id ) )
				: site_url( '/cart/?coupon_code=' . rawurlencode( get_the_title( $post_id ) ) );
		} else {
			$permalink = get_permalink( $post_id );
		}

		$this->generateqr_common( $permalink, $post_id );
	}

	/**
	 * QR box inside the variable-product variations panel.
	 *
	 * @param int      $loop           Variation loop index.
	 * @param array    $variation_data Variation data.
	 * @param WP_Post  $variation      Variation post.
	 * @return void
	 */
	public function qr_vproduct_metabox_callback( $loop, $variation_data, $variation ) {
		$this->generateqr_common( get_permalink( $variation->ID ), $variation->ID );
	}

	/**
	 * QR preview markup (used by the product + variation meta boxes).
	 *
	 * @param string $permalink Target URL.
	 * @param int    $id        Post id.
	 * @return void
	 */
	public function generateqr_common( $permalink, $id ) {
		$id = absint( $id );

		$filename = sanitize_file_name( (string) get_the_title( $id ) );
		if ( '' === $filename ) {
			$filename = 'qr-' . $id;
		}

		$shortcode = '[wooqr id="' . $id . '"]';

		$output  = '<div class="product_qrcode_meta">';
		$output .= '<div class="product_qrcode_content" id="output_' . $id . '">';
		$output .= '<div id="product_qrcode_' . $id . '" class="product_qrcode" data-wooqr-text="' . esc_attr( (string) $permalink ) . '" data-wooqr-filename="' . esc_attr( $filename ) . '"></div>';
		$output .= '<p>';
		$output .= '<label class="screen-reader-text" for="wooqr-download-fmt-' . $id . '">' . esc_html__( 'Download format', 'woocommerce-qrc' ) . '</label>';
		$output .= '<select id="wooqr-download-fmt-' . $id . '">';
		$output .= '<option value="png">' . esc_html__( 'PNG', 'woocommerce-qrc' ) . '</option>';
		$output .= '<option value="jpg">' . esc_html__( 'JPG', 'woocommerce-qrc' ) . '</option>';
		$output .= '<option value="svg">' . esc_html__( 'SVG', 'woocommerce-qrc' ) . '</option>';
		$output .= '</select> ';
		$output .= '<button type="button" class="button button-primary" data-wooqr-download="' . $id . '">' . esc_html__( 'Download', 'woocommerce-qrc' ) . '</button>';
		$output .= '</p>';
		$output .= '<p>';
		$output .= '<label for="qrshortcode_' . $id . '">' . esc_html__( 'Shortcode', 'woocommerce-qrc' ) . '</label><br>';
		$output .= '<input type="text" class="widefat" value="' . esc_attr( $shortcode ) . '" id="qrshortcode_' . $id . '" readonly> ';
		$output .= '<button type="button" class="button" data-wooqr-copy="' . $id . '">' . esc_html__( 'Copy', 'woocommerce-qrc' ) . '</button>';
		$output .= '</p>';
		$output .= '<p class="description">' . esc_html__( 'The QR has no title. Add your own text next to the shortcode if you want one.', 'woocommerce-qrc' ) . '</p>';
		$output .= '</div>';
		$output .= '</div>';

		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- builder escapes each part.
	}

	/**
	 * Assets for plugin admin screens.
	 *
	 * @return void
	 */
	public function enqueue_admin_script() {
		global $WooQR;

		$wooqr_options = array(
			'qr_options' => get_option( 'wooqr_option_name' ),
		);

		$rest_data = array(
			'site_url'     => get_site_url(),
			'site_name'    => get_bloginfo( 'name' ),
			'wp_rest_url'  => get_rest_url(),
			'wp_rest'      => wp_create_nonce( 'wp_rest' ),
			'wooqr_folder' => WCQRC_QR_IMAGE_URL,
			'wooqr_plugin' => $WooQR->plugin_url,
			'feed_action'  => WooQR_Product_Feed::AJAX_ACTION,
			'feed_nonce'   => wp_create_nonce( WooQR_Product_Feed::AJAX_ACTION ),
			'woo_currency' => get_woocommerce_currency_symbol(),
			'qr_options'   => get_option( 'wooqr_option_name' ),
			'ajax'         => admin_url( 'admin-ajax.php' ),
			'qr_designs'    => class_exists( 'WooQR_QR_Designs' ) ? WooQR_QR_Designs::get_store() : array(),
			'designs_nonce' => wp_create_nonce( 'wooqr_fetch_designs' ),
		);

		$screen    = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$plugin_url = $WooQR->plugin_url;

		if ( $screen->id === 'toplevel_page_wooqr' ) {
			wp_enqueue_media();
		}

		$on_edit_screens = in_array( $screen->id, array( 'product', 'shop_coupon' ), true );
		if ( $on_edit_screens ) {
			$product_js = dirname( __DIR__ ) . '/assets/admin/js/wooqr-product.js';
			$render_js  = dirname( __DIR__ ) . '/assets/common/js/wooqr-qr-render.js';

			wp_enqueue_script( 'wcqrc-product', $plugin_url . 'assets/admin/js/wooqr-product.js', array( 'jquery' ), file_exists( $product_js ) ? (string) filemtime( $product_js ) : $WooQR->version, true );
			wp_localize_script( 'wcqrc-product', 'wooqr', $rest_data );
			wp_enqueue_script( 'wooqr-qr-code-styling', $plugin_url . 'assets/common/js/qr-code-styling.js', array(), '1.9.2', true );
			wp_enqueue_script( 'wooqr-qr-render', $plugin_url . 'assets/common/js/wooqr-qr-render.js', array( 'wooqr-qr-code-styling' ), file_exists( $render_js ) ? (string) filemtime( $render_js ) : $WooQR->version, true );
			wp_enqueue_script( 'qrcode-qrcode', $plugin_url . 'assets/common/js/kjua.js', array( 'jquery' ), $WooQR->version, true );
			wp_enqueue_script( 'qrcode-createqr', $plugin_url . 'assets/common/js/createqr.js', array( 'jquery', 'qrcode-qrcode', 'wooqr-qr-render' ), $WooQR->version, true );
			wp_localize_script( 'qrcode-createqr', 'wooqr_options', $wooqr_options );
			wp_localize_script(
				'wooqr-qr-render',
				'wooqr',
				array(
					'qr_options' => isset( $wooqr_options['qr_options'] ) ? $wooqr_options['qr_options'] : array(),
					'qr_designs' => class_exists( 'WooQR_QR_Designs' ) ? WooQR_QR_Designs::get_store() : array(),
				)
			);
			return;
		}

		$on_plugin_screens = in_array(
			$screen->id,
			array(
				'woo-qr_page_woo_bulk_qr_codes',
				'woo-qr_page_wooqr-label-design',
				'toplevel_page_wooqr',
			),
			true
		);

		if ( $on_plugin_screens ) {
			wp_enqueue_style( 'wqr-plus-jakarta', 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap', array(), null );

			$product_css = dirname( __DIR__ ) . '/assets/admin/css/wooqr-product.css';
			$product_js  = dirname( __DIR__ ) . '/assets/admin/js/wooqr-product.js';
			wp_enqueue_style( 'wcqrc-product', $plugin_url . 'assets/admin/css/wooqr-product.css', array( 'wqr-plus-jakarta' ), file_exists( $product_css ) ? (string) filemtime( $product_css ) : $WooQR->version );
			wp_enqueue_script( 'wcqrc-product', $plugin_url . 'assets/admin/js/wooqr-product.js', array( 'jquery' ), file_exists( $product_js ) ? (string) filemtime( $product_js ) : $WooQR->version, true );
			wp_enqueue_script( 'agaf-product', $plugin_url . 'assets/admin/js/jspdf.js', array( 'jquery' ), $WooQR->version );
			wp_enqueue_script( 'wooqr-qr-code-styling', $plugin_url . 'assets/common/js/qr-code-styling.js', array(), '1.9.2', true );

			$render_js = dirname( __DIR__ ) . '/assets/common/js/wooqr-qr-render.js';
			wp_enqueue_script( 'wooqr-qr-render', $plugin_url . 'assets/common/js/wooqr-qr-render.js', array( 'wooqr-qr-code-styling' ), file_exists( $render_js ) ? (string) filemtime( $render_js ) : $WooQR->version, true );

			wp_localize_script( 'wcqrc-product', 'wooqr', $rest_data );

			$cm_readonly = ( $screen->id === 'woo-qr_page_wooqr-label-design' ) ? false : true;
			$cm_settings = array(
				'codeEditor' => wp_enqueue_code_editor( array( 'type' => 'text/html', 'codemirror' => array( 'readOnly' => $cm_readonly ) ) ),
			);
			wp_localize_script( 'jquery', 'cm_settings', $cm_settings );
			wp_enqueue_script( 'wp-theme-plugin-editor' );
			wp_enqueue_style( 'wp-codemirror' );

			wp_enqueue_script( 'qrcode-qrcode', $plugin_url . 'assets/common/js/kjua.js', array( 'jquery' ), $WooQR->version, true );

			if ( $screen->id === 'woo-qr_page_wooqr-label-design' && ! ( defined( 'WOOQR_FREE' ) && WOOQR_FREE ) ) {
				$label_editor_js = dirname( __DIR__ ) . '/assets/admin/js/wooqr-label-editor.js';
				wp_enqueue_script(
					'wooqr-label-editor',
					$plugin_url . 'assets/admin/js/wooqr-label-editor.js',
					array( 'jquery', 'qrcode-qrcode', 'wooqr-qr-render', 'wp-theme-plugin-editor' ),
					file_exists( $label_editor_js ) ? (string) filemtime( $label_editor_js ) : $WooQR->version,
					true
				);
				wp_localize_script(
					'wooqr-label-editor',
					'wooqrLabelFonts',
					class_exists( 'WooQRAdminPanel' )
						? WooQRAdminPanel::label_font_groups()
						: array( 'system' => array(), 'google' => array() )
				);
			}

			// Admin QR-screen Google Font for the legacy QR label style.
			$wcqrc_family = isset( get_option( 'wooqr_option_name' )['fontname'] ) ? (string) get_option( 'wooqr_option_name' )['fontname'] : '';
			if ( '' !== $wcqrc_family && '0' !== $wcqrc_family ) {
				wp_register_style( 'wcqrc-googleFonts', '//fonts.googleapis.com/css?family=' . rawurlencode( $wcqrc_family ) );
				wp_enqueue_style( 'wcqrc-googleFonts' );
			}

		}

		if ( $screen->id === 'woo-qr_page_woo_bulk_qr_codes' ) {
			// Load AFTER jspdf.js so we replace the ancient html2canvas it bundles.
			wp_enqueue_script( 'html2canvas', $plugin_url . 'assets/admin/js/html2canvas.min.js', array( 'agaf-product' ), '1.4.1', true );

			$bulk_js = dirname( __DIR__ ) . '/assets/admin/js/wooqr-bulk.js';
			wp_enqueue_script(
				'wooqr-bulk',
				$plugin_url . 'assets/admin/js/wooqr-bulk.js',
				array( 'jquery', 'agaf-product', 'html2canvas', 'qrcode-qrcode', 'wooqr-qr-render' ),
				file_exists( $bulk_js ) ? (string) filemtime( $bulk_js ) : $WooQR->version,
				true
			);

			$rest_data['sheets'] = class_exists( 'WooQR_Label_Sheets' )
				? array(
					'default' => WooQR_Label_Sheets::default_id(),
					'presets' => WooQR_Label_Sheets::flat(),
					'groups'  => WooQR_Label_Sheets::presets(),
				)
				: array( 'default' => 'avery-5160', 'presets' => array(), 'groups' => array() );
			wp_localize_script( 'wooqr-bulk', 'wooqr', $rest_data );

			wp_enqueue_style( 'wcqrc-print-mode', $plugin_url . 'assets/admin/css/print-mode.css', array(), $WooQR->version );
		}
	}
}