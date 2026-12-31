<?php
/**
 * Coupon QR URL handler.
 *
 * Lets a QR code point at the shop's cart URL with ?coupon_code=XXXX and
 * apply that coupon on classic cart, empty cart, checkout, and the Cart block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart URL that applies a coupon when opened.
 *
 * @param string $coupon_code Coupon code (shop_coupon post title).
 * @return string
 */
function wooqr_coupon_qr_url( $coupon_code ) {
	$code = (string) $coupon_code;
	$base = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	return add_query_arg( 'coupon_code', $code, $base );
}

add_action( 'init', 'wooqr_coupon_code_to_session', 20 );

/**
 * Pick up ?coupon_code= from a QR landing link and stash it in the session.
 * A later scan replaces the earlier code.
 *
 * @return void
 */
function wooqr_coupon_code_to_session() {
	if ( empty( $_GET['coupon_code'] ) || ! function_exists( 'WC' ) || ! WC()->session ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public scan landing.
		return;
	}

	$coupon_code = sanitize_text_field( wp_unslash( (string) $_GET['coupon_code'] ) );
	if ( '' === $coupon_code ) {
		return;
	}

	if ( ! WC()->session->has_session() ) {
		WC()->session->set_customer_session_cookie( true );
	}

	WC()->session->set( 'coupon_code', $coupon_code );
}

add_action( 'woocommerce_cart_loaded_from_session', 'wooqr_apply_coupon_from_qr', 20 );
add_action( 'woocommerce_before_cart', 'wooqr_apply_coupon_from_qr', 5 );
add_action( 'woocommerce_cart_is_empty', 'wooqr_apply_coupon_from_qr', 1 );
add_action( 'woocommerce_before_checkout_form', 'wooqr_apply_coupon_from_qr', 5 );
add_action( 'woocommerce_checkout_init', 'wooqr_apply_coupon_from_qr', 5 );
add_action( 'woocommerce_add_to_cart', 'wooqr_apply_coupon_from_qr', 20 );

/**
 * Apply the QR coupon code to the cart, then clear it when it sticks.
 *
 * @return void
 */
function wooqr_apply_coupon_from_qr() {
	static $running = false;
	if ( $running ) {
		return;
	}
	if ( is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) {
		return;
	}

	$coupon_code = WC()->session->get( 'coupon_code' );
	if ( empty( $coupon_code ) ) {
		return;
	}

	$coupon_code = (string) $coupon_code;
	if ( WC()->cart->has_discount( $coupon_code ) ) {
		WC()->session->__unset( 'coupon_code' );
		return;
	}

	$coupon = new WC_Coupon( $coupon_code );
	if ( ! $coupon->get_id() ) {
		WC()->session->__unset( 'coupon_code' );
		return;
	}

	$expires = $coupon->get_date_expires();
	$expired = $expires && time() > $expires->getTimestamp();
	$usage_limit = (int) $coupon->get_usage_limit();
	$used_up     = $usage_limit > 0 && (int) $coupon->get_usage_count() >= $usage_limit;

	$running = true;
	$applied = WC()->cart->apply_coupon( $coupon_code );
	$running = false;

	if ( $applied || WC()->cart->has_discount( $coupon_code ) || $expired || $used_up ) {
		WC()->session->__unset( 'coupon_code' );
	}
}
