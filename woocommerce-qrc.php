<?php
/**
 * Plugin Name:       QR Code Woocommerce
 * Plugin URI:        https://wooqr.com/
 * Description:       Generate and print QR codes for WooCommerce products and coupons. Includes one black-and-white product label.
 * Author:            Gangesh Matta
 * Author URI:        https://profiles.wordpress.org/gangesh/
 * Version:           3.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Text Domain:       woocommerce-qrc
 * Domain Path:       /languages/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package WooCommerceQrCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WOOQR_FREE' ) ) {
	define( 'WOOQR_FREE', true );
}

/**
 * Declare WooCommerce feature compatibility early.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Other Woo QR plugin basenames that must not run beside this free plugin.
 *
 * @return string[]
 */
if ( ! function_exists( 'wooqr_free_competing_plugins' ) ) {
function wooqr_free_competing_plugins() {
	return array(
		'woocommerce-qr-code-pro/woocommerce-qrc.php',
		'qr-code-woocommerce-pro/woocommerce-qrc.php',
	);
}
}

/**
 * If Pro is already active, keep this free plugin off.
 *
 * @return void
 */
if ( ! function_exists( 'wooqr_free_deactivate_if_pro_active' ) ) {
function wooqr_free_deactivate_if_pro_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	foreach ( wooqr_free_competing_plugins() as $pro_plugin ) {
		if ( is_plugin_active( $pro_plugin ) ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
			return;
		}
	}
}
}
add_action( 'admin_init', 'wooqr_free_deactivate_if_pro_active' );

register_activation_hook(
	__FILE__,
	static function () {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( wooqr_free_competing_plugins() as $pro_plugin ) {
			if ( is_plugin_active( $pro_plugin ) ) {
				deactivate_plugins( plugin_basename( __FILE__ ) );
				wp_die(
					esc_html__( 'QR Code Woocommerce Pro is active. Deactivate Pro before activating the free plugin.', 'woocommerce-qrc' ),
					esc_html__( 'Plugin not activated', 'woocommerce-qrc' ),
					array( 'back_link' => true )
				);
			}
		}
	}
);

if ( ! class_exists( 'WooQR' ) ) :

	/**
	 * Main WooCommerce QR codes class.
	 */
	final class WooQR {

		/**
		 * Plugin version.
		 *
		 * @var string
		 */
		public $version = '3.1.0';

		/**
		 * Singleton instance.
		 *
		 * @var WooQR|null
		 */
		protected static $_instance = null;

		/**
		 * QR code handler.
		 *
		 * @var WooQRCode|null
		 */
		public $WooQRCode;

		/**
		 * Reserved.
		 *
		 * @var object|null
		 */
		public $QRcode;

		/**
		 * Text domain.
		 *
		 * @var string
		 */
		public $text_domain;

		/**
		 * Plugin URL with trailing slash.
		 *
		 * @var string
		 */
		public $plugin_url;

		/**
		 * @return string
		 */
		public static function qr_item_param() {
			return 'is-from-qr';
		}

		/**
		 * @return WooQR
		 */
		public static function instance() {
			if ( is_null( self::$_instance ) ) {
				self::$_instance = new self();
			}
			return self::$_instance;
		}

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->define_vars();
			$this->text_domain = WCQRC_TEXT_DOMAIN;
			$this->plugin_url  = trailingslashit( plugins_url( '', __FILE__ ) );
			$this->includes();
			$this->init();
		}

		/**
		 * Define plugin constants.
		 *
		 * @return void
		 */
		private function define_vars() {
			$upload_dir = wp_upload_dir();
			$this->define( 'WCQRC_PLUGIN_FILE', __FILE__ );
			$this->define( 'WCQRC_TEXT_DOMAIN', 'woocommerce-qrc' );
			$this->define( 'WCQRC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
			$this->define( 'WCQRC_VERSION', $this->version );
			$this->define( 'WCQRC_QR_IMAGE_DIR', $upload_dir['basedir'] . '/wcqrc-images/' );
			$this->define( 'WCQRC_QR_IMAGE_URL', $upload_dir['baseurl'] . '/wcqrc-images/' );
		}

		/**
		 * Define a constant if it is not already set.
		 *
		 * @param string      $name  Constant name.
		 * @param string|bool $value Value.
		 * @return void
		 */
		private function define( $name, $value ) {
			if ( ! defined( $name ) ) {
				define( $name, $value );
			}
		}

		/**
		 * Load includes.
		 *
		 * @return void
		 */
		public function includes() {
			include_once 'includes/class-woo-qr-codes.php';
			include_once 'includes/class-woo-coupon-public-url.php';
			include_once 'includes/class-woo-bulk-qr-codes.php';
			include_once 'includes/class-woo-label-templates.php';
			include_once 'includes/class-woo-label-sheets.php';
			include_once 'includes/class-woo-qr-designs.php';
			include_once 'includes/class-woo-admin-panel.php';
			include_once 'includes/class-woo-product-display.php';
			include_once 'includes/class-wooqr-product-feed.php';
			include_once 'includes/class-woo-free-label.php';
		}

		/**
		 * Boot runtime objects.
		 *
		 * @return void
		 */
		private function init() {
			$this->load_text_domain();
			$this->WooQRCode = new WooQRCode();
			if ( class_exists( 'WooQR_Product_Feed' ) ) {
				WooQR_Product_Feed::init();
			}
		}

		/**
		 * Load translations.
		 *
		 * @return void
		 */
		public function load_text_domain() {
			load_plugin_textdomain(
				'woocommerce-qrc',
				false,
				dirname( plugin_basename( __FILE__ ) ) . '/languages'
			);
		}
	}

endif;

if ( ! class_exists( 'WooQRDependencies' ) ) :

	/**
	 * Dependency checks.
	 */
	final class WooQRDependencies {

		/**
		 * Active plugins.
		 *
		 * @var array|null
		 */
		private static $active_plugins;

		/**
		 * Load active plugin lists.
		 *
		 * @return void
		 */
		public static function init() {
			self::$active_plugins = (array) get_option( 'active_plugins', array() );
			if ( is_multisite() ) {
				self::$active_plugins = array_merge( self::$active_plugins, get_site_option( 'active_sitewide_plugins', array() ) );
			}
		}

		/**
		 * @return bool
		 */
		public static function is_woocommerce_active() {
			if ( ! self::$active_plugins ) {
				self::init();
			}
			return in_array( 'woocommerce/woocommerce.php', self::$active_plugins, true ) || array_key_exists( 'woocommerce/woocommerce.php', self::$active_plugins );
		}

		/**
		 * Admin notice when WooCommerce is missing.
		 *
		 * @return void
		 */
		public static function woocommerce_not_install_notice() {
			echo '<div class="error"><p>';
			echo wp_kses(
				sprintf(
					/* translators: %s: WooCommerce plugin URL */
					__( 'QR Code Woocommerce requires <a href="%s">WooCommerce</a> to be active.', 'woocommerce-qrc' ),
					esc_url( 'https://wordpress.org/plugins/woocommerce/' )
				),
				array(
					'a' => array(
						'href' => true,
					),
				)
			);
			echo '</p></div>';
		}
	}

endif;

if ( ! function_exists( 'WooQRInst' ) ) {
	/**
	 * @return WooQR
	 */
	function WooQRInst() {
		return WooQR::instance();
	}
}

if ( ! WooQRDependencies::is_woocommerce_active() ) {
	add_action( 'admin_notices', array( 'WooQRDependencies', 'woocommerce_not_install_notice' ) );
}

if ( WooQRDependencies::is_woocommerce_active() ) {
	$GLOBALS['WooQR'] = WooQRInst();
}
