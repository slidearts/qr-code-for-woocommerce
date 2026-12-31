<?php
/**
 * Uninstall QR Code WooCommerce.
 *
 * @package WooCommerceQrCodes
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wooqr_option_name' );
delete_option( 'wooqr_product_display' );
delete_option( 'wooqr_label_1' );
delete_option( 'wooqr_label_1_meta' );
delete_option( 'wooqr_default_label_ref' );
delete_option( 'wooqr_default_label_slot' );
delete_option( 'wooqr_qr_designs' );
