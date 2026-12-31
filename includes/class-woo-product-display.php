<?php
/**
 * Storefront product-page QR placement and Woo QR settings screen.
 *
 * There was no automatic product-page slot before this. Shortcode [wooqr]
 * still works. Filters `wooqr_product_page_html` can change the markup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product-page QR + settings.
 */
class WooQR_Product_Display {

	const OPTION      = 'wooqr_product_display';
	const PAGE        = 'wooqr-settings';
	const SUPPORT_URL = 'https://wordpress.org/support/plugin/qr-code-woocommerce/';

	/**
	 * Hook settings and the settings submenu.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'maybe_hook_product_page' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 20 );
		add_action( 'admin_footer', array( __CLASS__, 'open_support_menu_in_new_tab' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_settings_assets' ) );
	}

	/**
	 * Saved display settings with defaults.
	 *
	 * @return array{enabled:string,placement:string,size:int}
	 */
	public static function get_settings() {
		$defaults = array(
			'enabled'   => '0',
			'placement' => 'after_add_to_cart',
			'size'      => 180,
		);
		$saved    = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$out            = array_merge( $defaults, $saved );
		$out['enabled'] = ( '1' === (string) $out['enabled'] ) ? '1' : '0';
		$out['size']    = max( 80, min( 400, absint( $out['size'] ) ) );
		if ( ! isset( self::placements()[ $out['placement'] ] ) ) {
			$out['placement'] = $defaults['placement'];
		}
		return $out;
	}

	/**
	 * Named WooCommerce product-page slots.
	 *
	 * @return array<string, array{label:string,hook:string,priority:int}>
	 */
	public static function placements() {
		return array(
			'after_title'           => array(
				'label'    => __( 'After the product title', 'woocommerce-qrc' ),
				'hook'     => 'woocommerce_single_product_summary',
				'priority' => 6,
			),
			'after_price'           => array(
				'label'    => __( 'After the price', 'woocommerce-qrc' ),
				'hook'     => 'woocommerce_single_product_summary',
				'priority' => 11,
			),
			'after_excerpt'         => array(
				'label'    => __( 'After the short description', 'woocommerce-qrc' ),
				'hook'     => 'woocommerce_single_product_summary',
				'priority' => 21,
			),
			'after_add_to_cart'     => array(
				'label'    => __( 'After the Add to cart button', 'woocommerce-qrc' ),
				'hook'     => 'woocommerce_after_add_to_cart_form',
				'priority' => 10,
			),
			'after_meta'            => array(
				'label'    => __( 'After SKU, categories, and tags', 'woocommerce-qrc' ),
				'hook'     => 'woocommerce_product_meta_end',
				'priority' => 10,
			),
			'after_summary'         => array(
				'label'    => __( 'Below the product summary', 'woocommerce-qrc' ),
				'hook'     => 'woocommerce_after_single_product_summary',
				'priority' => 5,
			),
			'product_tab'           => array(
				'label'    => __( 'In a QR Code tab', 'woocommerce-qrc' ),
				'hook'     => '',
				'priority' => 25,
			),
		);
	}

	/**
	 * Attach the product-page QR to the chosen WooCommerce hook.
	 *
	 * @return void
	 */
	public static function maybe_hook_product_page() {
		if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$settings = self::get_settings();
		if ( '1' !== $settings['enabled'] ) {
			return;
		}
		if ( 'product_tab' === $settings['placement'] ) {
			add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'add_product_tab' ) );
			return;
		}
		$slot = self::placements()[ $settings['placement'] ];
		add_action( $slot['hook'], array( __CLASS__, 'render_product_page_qr' ), (int) $slot['priority'] );
	}

	/**
	 * Add a QR Code tab after Additional information.
	 *
	 * @param array $tabs Product tabs.
	 * @return array
	 */
	public static function add_product_tab( $tabs ) {
		if ( ! is_array( $tabs ) ) {
			$tabs = array();
		}
		$tabs['wooqr_qr'] = array(
			'title'    => __( 'QR Code', 'woocommerce-qrc' ),
			'priority' => 25,
			'callback' => array( __CLASS__, 'render_product_page_qr' ),
		);
		return $tabs;
	}

	/**
	 * Print the product QR with no title. Themes can change this with
	 * `wooqr_product_page_html`.
	 *
	 * @return void
	 */
	public static function render_product_page_qr() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return;
		}
		$settings = self::get_settings();
		$size     = (int) $settings['size'];
		$product  = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
		$text     = ( $product && is_a( $product, 'WC_Product' ) ) ? $product->get_permalink() : get_permalink( $product_id );
		$html     = '<div class="wooqr-product-page-qr" style="--wooqr-page-qr-size:' . absint( $size ) . 'px">';
		$html    .= '<div id="wooqr_page_qr_' . absint( $product_id ) . '" class="product_qrcode" data-wooqr-text="' . esc_attr( (string) $text ) . '" data-wooqr-size="' . absint( $size ) . '"></div>';
		$html    .= '</div>';
		$html     = apply_filters( 'wooqr_product_page_html', $html, $product_id, $settings );

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped; filter is trusted admin/theme code.
	}

	/**
	 * Settings submenu.
	 *
	 * @return void
	 */
	public static function add_menu() {
		add_submenu_page(
			'wooqr',
			__( 'Settings', 'woocommerce-qrc' ),
			__( 'Settings', 'woocommerce-qrc' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
		add_submenu_page(
			'wooqr',
			__( 'Support', 'woocommerce-qrc' ),
			__( 'Support', 'woocommerce-qrc' ),
			'manage_woocommerce',
			self::SUPPORT_URL
		);
	}

	/**
	 * Open the Support submenu on the WordPress.org forum in a new tab.
	 *
	 * @return void
	 */
	public static function open_support_menu_in_new_tab() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		echo '<script>(function(){var want="' . esc_js( untrailingslashit( self::SUPPORT_URL ) ) . '";var links=document.querySelectorAll("#adminmenu a");for(var i=0;i<links.length;i++){if(links[i].href.replace(/\\/$/,"")===want){links[i].target="_blank";links[i].rel="noopener noreferrer";}}})();</script>';
	}

	/**
	 * Register the display option.
	 *
	 * @return void
	 */
	public static function register_setting() {
		register_setting(
			'wooqr_product_display_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(
					'enabled'   => '0',
					'placement' => 'after_add_to_cart',
					'size'      => 180,
				),
			)
		);
	}

	/**
	 * Sanitize display settings.
	 *
	 * @param mixed $input Raw POST.
	 * @return array{enabled:string,placement:string,size:int}
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$place = isset( $input['placement'] ) ? sanitize_key( (string) $input['placement'] ) : 'after_add_to_cart';
		if ( ! isset( self::placements()[ $place ] ) ) {
			$place = 'after_add_to_cart';
		}
		return array(
			'enabled'   => ! empty( $input['enabled'] ) ? '1' : '0',
			'placement' => $place,
			'size'      => max( 80, min( 400, isset( $input['size'] ) ? absint( $input['size'] ) : 180 ) ),
		);
	}

	/**
	 * Settings screen styles.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public static function enqueue_settings_assets( $hook ) {
		if ( 'woo-qr_page_' . self::PAGE !== $hook ) {
			return;
		}
		global $WooQR;
		$css = dirname( __DIR__ ) . '/assets/admin/css/wooqr-settings.css';
		wp_enqueue_style(
			'wqr-plus-jakarta',
			'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
			array(),
			null
		);
		wp_enqueue_style(
			'wooqr-settings',
			$WooQR->plugin_url . 'assets/admin/css/wooqr-settings.css',
			array( 'wqr-plus-jakarta' ),
			file_exists( $css ) ? (string) filemtime( $css ) : $WooQR->version
		);
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings   = self::get_settings();
		$placements = self::placements();
		?>
		<div class="wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Settings', 'woocommerce-qrc' ); ?></h1>
			<div class="wqr-settings">
			<header class="wqr-prop-header">
				<div>
					<p class="wqr-kicker"><?php esc_html_e( 'WooCommerce QR', 'woocommerce-qrc' ); ?></p>
					<h1><?php esc_html_e( 'Settings', 'woocommerce-qrc' ); ?></h1>
					<p class="wqr-sub"><?php esc_html_e( 'Choose where the QR appears on product pages. Coupons and other pages still use the shortcode.', 'woocommerce-qrc' ); ?></p>
				</div>
			</header>

			<div class="wqr-settings-body">
			<form method="post" action="options.php">
				<?php settings_fields( 'wooqr_product_display_group' ); ?>
				<div class="wqr-settings-card">
					<h2><?php esc_html_e( 'Product page', 'woocommerce-qrc' ); ?></h2>
					<label class="wqr-settings-toggle">
						<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $settings['enabled'], '1' ); ?> />
						<?php esc_html_e( 'Show the QR on single product pages', 'woocommerce-qrc' ); ?>
					</label>
					<p class="wqr-settings-field">
						<label for="wooqr-placement"><?php esc_html_e( 'Placement', 'woocommerce-qrc' ); ?></label>
						<select id="wooqr-placement" name="<?php echo esc_attr( self::OPTION ); ?>[placement]">
							<?php foreach ( $placements as $id => $slot ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['placement'], $id ); ?>><?php echo esc_html( $slot['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="wqr-settings-field">
						<label for="wooqr-page-size"><?php esc_html_e( 'Size (px)', 'woocommerce-qrc' ); ?></label>
						<input type="number" id="wooqr-page-size" min="80" max="400" step="10" name="<?php echo esc_attr( self::OPTION ); ?>[size]" value="<?php echo esc_attr( (string) $settings['size'] ); ?>" />
					</p>
					<p class="description"><?php esc_html_e( 'Choose In a QR Code tab to add a QR Code tab next to Description and Additional information. The product page shows only the QR. To add a heading or extra text, place [wooqr] on the page and write the text yourself.', 'woocommerce-qrc' ); ?></p>
				</div>

				<div class="wqr-settings-card">
					<h2><?php esc_html_e( 'Shortcode', 'woocommerce-qrc' ); ?></h2>
					<p><code>[wooqr]</code> <?php esc_html_e( 'on a product page, or', 'woocommerce-qrc' ); ?> <code>[wooqr id="123"]</code></p>
					<p><code>[wooqr id="123" title="1"]</code> <?php esc_html_e( 'adds the product or coupon name under the code.', 'woocommerce-qrc' ); ?></p>
					<p class="description"><?php esc_html_e( 'Themes can filter wooqr_product_page_html or before_wooqrc_box. The settings above are the global placement; no extra shortcode is required on the product page.', 'woocommerce-qrc' ); ?></p>
				</div>

				<?php submit_button( __( 'Save settings', 'woocommerce-qrc' ) ); ?>
			</form>

			<div class="wqr-settings-card">
				<h2><?php esc_html_e( 'Support', 'woocommerce-qrc' ); ?></h2>
				<p><?php esc_html_e( 'Ask a question about the free plugin on the WordPress.org support forum.', 'woocommerce-qrc' ); ?></p>
				<p><a class="wqr-settings-support" href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'woocommerce-qrc' ); ?></a></p>
			</div>
			</div>
			</div>
		</div>
		<?php
	}
}

WooQR_Product_Display::init();
