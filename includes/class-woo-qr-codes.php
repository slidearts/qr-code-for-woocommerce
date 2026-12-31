<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Frontend + REST surface for QR codes (legacy core, rewritten).
 *
 * Behavior identical to the pre-rewrite version: same hooks, handles,
 * shortcode output, filters and DOM classes. Only the internals are cleaned:
 *  - enqueue no longer reads the undefined $WooCommerceQrCodes (PHP 8 fatal)
 *  - shortcode output is escaped and built safely (no raw permalink inline JS)
 *  - no extract(), no bitwise &, guarded options, proper REST schema
 */
class WooQRCode {

	/**
	 * admin
	 *
	 * @var mixed
	 */
	public $admin;

	/**
	 * frontend
	 *
	 * @var mixed
	 */
	public $frontend;

	/**
	 * Hook everything (same as before the rewrite).
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'bootstrap_woocommerce_qr_codes' ) );
		add_shortcode( 'wooqr', array( $this, 'wooqr' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_script' ), 10 );
		add_action( 'rest_api_init', array( $this, 'wooqr_add_restapi' ) );
	}

	/**
	 * Expose the stored QR image filename for products via the REST API.
	 *
	 * Kept for backward compatibility with the legacy server-generated PNG
	 * pipeline (JS still reads p.wooqr_code as a fallback). To-Do (not now):
	 * expose the rendered QR / label image data in the payload instead.
	 *
	 * @return void
	 */
	public function wooqr_add_restapi() {
		register_rest_field(
			'product',
			'wooqr_code',
			array(
				'get_callback'    => array( $this, 'get_wooqr_code' ),
				'update_callback' => null,
				'schema'          => array(
					'type'        => 'string',
					'description' => __( 'Stored QR image filename from the legacy generator.', 'woocommerce-qrc' ),
				),
			)
		);
	}

	/**
	 * REST field callback: the product's stored QR image filename.
	 *
	 * @param array           $object  Product array.
	 * @param string          $field_name Field name.
	 * @param WP_REST_Request $request Request.
	 * @return string
	 */
	public function get_wooqr_code( $object, $field_name, $request ) {
		return (string) get_post_meta( $object['id'], '_product_qr_code', true );
	}

	/**
	 * Enqueue assets for the storefront QR shortcode.
	 *
	 * @return void
	 */
	public function enqueue_frontend_script() {
		if ( ! $this->should_enqueue_frontend() ) {
			return;
		}

		$wooqr_options = array(
			'qr_options' => get_option( 'wooqr_option_name' ),
		);

		$plugin_url = trailingslashit( plugin_dir_url( WCQRC_PLUGIN_FILE ) );
		$version    = defined( 'WCQRC_VERSION' ) ? WCQRC_VERSION : '1.0.1';
		$render_js  = dirname( WCQRC_PLUGIN_FILE ) . '/assets/common/js/wooqr-qr-render.js';
		$render_ver = file_exists( $render_js ) ? (string) filemtime( $render_js ) : $version;

		wp_enqueue_script( 'wooqr-qr-code-styling', $plugin_url . 'assets/common/js/qr-code-styling.js', array(), '1.9.2', true );
		wp_enqueue_script( 'wooqr-qr-render', $plugin_url . 'assets/common/js/wooqr-qr-render.js', array( 'wooqr-qr-code-styling' ), $render_ver, true );
		wp_enqueue_script( 'qrcode-qrcode', $plugin_url . 'assets/common/js/kjua.js', array( 'jquery' ), $version, true );
		wp_enqueue_script( 'qrcode-createqr', $plugin_url . 'assets/common/js/createqr.js', array( 'jquery', 'qrcode-qrcode', 'wooqr-qr-render' ), $version, true );
		wp_localize_script( 'qrcode-createqr', 'wooqr_options', $wooqr_options );
		wp_localize_script(
			'wooqr-qr-render',
			'wooqr',
			array(
				'qr_options' => isset( $wooqr_options['qr_options'] ) ? $wooqr_options['qr_options'] : array(),
				'qr_designs' => class_exists( 'WooQR_QR_Designs' ) ? WooQR_QR_Designs::get_store() : array(),
			)
		);
	}

	/**
	 * Load storefront QR assets only where a code can appear.
	 *
	 * @return bool
	 */
	private function should_enqueue_frontend() {
		$needed = false;

		if ( class_exists( 'WooQR_Product_Display' ) && function_exists( 'is_product' ) && is_product() ) {
			$settings = WooQR_Product_Display::get_settings();
			if ( '1' === $settings['enabled'] ) {
				$needed = true;
			}
		}

		if ( ! $needed && is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'wooqr' ) ) {
				$needed = true;
			}
		}

		/**
		 * Filter whether storefront QR scripts should load on this request.
		 *
		 * @param bool $needed Whether a QR is expected on this page.
		 */
		return (bool) apply_filters( 'wooqr_enqueue_frontend', $needed );
	}

	/**
	 * Load the admin class when running inside wp-admin.
	 *
	 * @return void
	 */
	public function bootstrap_woocommerce_qr_codes() {
		if ( is_admin() ) {
			require_once 'class-woo-qr-codes-admin.php';
			$this->admin = new WCQRCodesAdmin();
		}
	}

	/**
	 * [wooqr] shortcode: QR box for a product / variation / coupon.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function wooqr( $atts ) {
		global $post;

		$default_id = 0;
		if ( is_product() && $post ) {
			$default_id = get_the_ID();
		}

		$atts = shortcode_atts(
			array(
				'id'          => $default_id,
				'title'       => '',
				'price'       => '',
				'description' => '',
				'type'        => 'product',
			),
			$atts,
			'wooqr'
		);

		$id = absint( $atts['id'] );
		if ( ! $id ) {
			return '';
		}

		$output  = apply_filters( 'before_wooqrc_box', '', $id );
		$output .= $this->wooqr_render_box( $id, $atts );
		$output .= apply_filters( 'after_wooqrc_box', '', $id );

		return $output;
	}

	/**
	 * Build the QR box markup for a product / variation / coupon.
	 *
	 * @param int   $id   Post id.
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	private function wooqr_render_box( $id, $atts ) {
		$post_type     = get_post_type( $id );
		$permalink     = $this->wooqr_permalink_for( $id );
		$title_enabled = '1' === (string) $atts['title'];

		$show_details = $title_enabled
			|| ( '1' === (string) $atts['price'] && 'shop_coupon' !== $post_type )
			|| ( '1' === (string) $atts['description'] && 'shop_coupon' === $post_type );

		$output  = apply_filters( 'before_wooqrc_content', '', $id );
		$output .= '<div id="product_qrcode_' . absint( $id ) . '" class="product_qrcode" data-wooqr-text="' . esc_attr( (string) $permalink ) . '"></div>';

		if ( $show_details ) {
			$output .= '<div class="wooqr_product_details">';

			if ( $title_enabled ) {
				$output .= '<h3 class="wooqr_product_title">' . esc_html( get_the_title( $id ) ) . '</h3>';
			}

			if ( '1' === (string) $atts['price'] && 'shop_coupon' !== $post_type ) {
				$output .= '<span class="wooqr_product_price">' . $this->wooqr_price_html_for( $id ) . '</span>';
			}

			if ( '1' === (string) $atts['description'] && 'shop_coupon' === $post_type ) {
				$output .= '<span class="wooqr_product_description">' . esc_html( get_the_excerpt( $id ) ) . '</span>';
			}

			$output .= '</div>';
		}

		$output .= apply_filters( 'after_wooqrc_content', '', $id );

		return $output;
	}

	/**
	 * Resolve the QR target URL for a product / variation / coupon.
	 *
	 * @param int $id Post id.
	 * @return string
	 */
	private function wooqr_permalink_for( $id ) {
		$post_type = get_post_type( $id );

		if ( 'shop_coupon' === $post_type ) {
			return function_exists( 'wooqr_coupon_qr_url' )
				? wooqr_coupon_qr_url( get_the_title( $id ) )
				: site_url( '/cart/?coupon_code=' . rawurlencode( get_the_title( $id ) ) );
		}

		if ( 'product_variation' === $post_type ) {
			return get_permalink( $id );
		}

		$product = wc_get_product( $id );
		if ( $product ) {
			return get_permalink( $id );
		}

		// Non-product/non-coupon id: fall back to the post permalink when present.
		return get_permalink( $id );
	}

	/**
	 * Price HTML for the QR box.
	 *
	 * @param int $id Post id.
	 * @return string
	 */
	private function wooqr_price_html_for( $id ) {
		$product = wc_get_product( $id );
		if ( $product ) {
			return $product->get_price_html();
		}
		return wc_price( (float) get_post_meta( $id, '_price', true ) );
	}

}