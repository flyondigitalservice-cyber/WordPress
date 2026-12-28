<?php
/**
 * India checkout: a shorter form, ten-digit mobile numbers, sensible field order.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'woocommerce_checkout_fields',
	static function ( $fields ) {
		unset( $fields['billing']['billing_company'], $fields['shipping']['shipping_company'] );
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['label']             = __( 'Mobile number', 'tarkey-store' );
			$fields['billing']['billing_phone']['required']          = true;
			$fields['billing']['billing_phone']['priority']          = 25;
			$fields['billing']['billing_phone']['custom_attributes'] = array( 'inputmode' => 'tel' );
		}
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['priority'] = 26;
		}
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = __( 'Note for delivery', 'tarkey-store' );
			$fields['order']['order_comments']['placeholder'] = '';
		}
		return $fields;
	}
);

add_filter(
	'woocommerce_default_address_fields',
	static function ( $fields ) {
		if ( isset( $fields['phone'] ) ) {
			$fields['phone']['label']    = __( 'Mobile number', 'tarkey-store' );
			$fields['phone']['required'] = true;
			$fields['phone']['priority'] = 25;
		}
		if ( isset( $fields['address_1'] ) ) {
			$fields['address_1']['label']       = __( 'Flat, building, street', 'tarkey-store' );
			$fields['address_1']['placeholder'] = '';
		}
		if ( isset( $fields['address_2'] ) ) {
			$fields['address_2']['label']       = __( 'Area or landmark', 'tarkey-store' );
			$fields['address_2']['label_class'] = array();
			$fields['address_2']['placeholder'] = '';
		}
		return $fields;
	}
);

/**
 * Ten-digit Indian mobile number, or an empty string when it is not one.
 */
function tarkey_indian_mobile( $phone ) {
	$digits = preg_replace( '/\D/', '', (string) $phone );
	$digits = preg_replace( '/^(?:0|91)(?=\d{10}$)/', '', $digits );
	return preg_match( '/^[6-9]\d{9}$/', $digits ) ? $digits : '';
}

add_action(
	'woocommerce_after_checkout_validation',
	static function ( $data, $errors ) {
		if ( 'IN' === ( $data['billing_country'] ?? '' ) && ! empty( $data['billing_phone'] ) && ! tarkey_indian_mobile( $data['billing_phone'] ) ) {
			$errors->add( 'billing_phone', __( 'Enter a 10-digit Indian mobile number so the courier can reach you.', 'tarkey-store' ), array( 'id' => 'billing_phone' ) );
		}
	},
	10,
	2
);

/**
 * Free delivery threshold set in the India shipping zone, or 0 when there is none.
 */
function tarkey_free_delivery_minimum() {
	static $minimum = null;
	if ( null !== $minimum ) {
		return $minimum;
	}
	$minimum = 0.0;
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		foreach ( $zone['shipping_methods'] as $method ) {
			if ( 'free_shipping' === $method->id && 'yes' === $method->enabled && in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
				$minimum = (float) $method->min_amount;
				return $minimum;
			}
		}
	}
	return $minimum;
}

/* Order emails open with the Tarkey logo until another one is chosen in the WooCommerce email settings. */
foreach ( array( 'option', 'default_option' ) as $tarkey_hook ) {
	add_filter(
		$tarkey_hook . '_woocommerce_email_header_image',
		static function ( $image ) {
			$logo = 'assets/images/tarkey-logo.png';
			return ! $image && is_readable( get_theme_file_path( $logo ) ) ? get_theme_file_uri( $logo ) : $image;
		}
	);
}
unset( $tarkey_hook );

/* Once delivery is free, do not also offer the paid rate. */
add_filter(
	'woocommerce_package_rates',
	static function ( $rates ) {
		$free = array_filter( $rates, static fn( $rate ) => 'free_shipping' === $rate->get_method_id() );
		return $free ? $free : $rates;
	},
	20
);
