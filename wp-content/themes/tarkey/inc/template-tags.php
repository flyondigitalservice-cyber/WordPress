<?php
/**
 * Small template helpers.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Tarkey mark, inline so it takes the surrounding text colour.
 */
function tarkey_logo( $label = '' ) {
	static $printed = false;
	$attributes = $label ? 'role="img" aria-label="' . esc_attr( $label ) . '"' : 'aria-hidden="true" focusable="false"';
	if ( $printed ) {
		return '<svg class="logo" viewBox="0 0 1000 543" fill="currentColor" fill-rule="evenodd" ' . $attributes . '><use href="#tarkey-mark"/></svg>';
	}
	$printed = true;
	$svg     = (string) file_get_contents( get_template_directory() . '/assets/images/tarkey-logo.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return str_replace( array( '<svg ', '<path ' ), array( '<svg class="logo" ' . $attributes . ' ', '<path id="tarkey-mark" ' ), $svg );
}

/**
 * Stroke icons, one weight.
 */
function tarkey_icon( $name ) {
	$paths = array(
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/>',
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.6-4.4 3.8-6.5 8-6.5s7.4 2.1 8 6.5"/>',
		'heart'  => '<path d="M12 20.3S3.5 15.4 3.5 9.3A4.7 4.7 0 0 1 12 6.7a4.7 4.7 0 0 1 8.5 2.6c0 6.1-8.5 11-8.5 11Z"/>',
		'bag'    => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M8.5 10.5V7a3.5 3.5 0 0 1 7 0v3.5"/>',
		'menu'   => '<path d="M3 7h18M3 12h18M3 17h18"/>',
		'close'  => '<path d="m5 5 14 14M19 5 5 19"/>',
		'filter' => '<path d="M4 7h16M7 12h10M10 17h4"/>',
		'ruler'  => '<path d="M2.5 15.5 15.5 2.5l6 6-13 13-6-6Z"/><path d="m6 12 2 2m1-5 3 3m0-6 2 2"/>',
		'chat'   => '<path d="M4 20l1.4-4.1A8 8 0 1 1 8.3 18.8L4 20Z"/>',
		'minus'  => '<path d="M5 12h14"/>',
		'plus'   => '<path d="M5 12h14M12 5v14"/>',
		'home'   => '<path d="M4 10.5 12 4l8 6.5V20h-5.5v-5.5h-5V20H4v-9.5Z"/>',
		'rail'   => '<path d="M3 5h18M12 5v3.5"/><path d="M12 8.5 4 14.5V17h16v-2.5L12 8.5Z"/>',
		'cash'   => '<rect x="3" y="6.5" width="18" height="11" rx="1"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
		'truck'  => '<path d="M2.5 6.5h11v10h-11zM13.5 10h4l3.5 3.5v3h-7.5z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'swap'   => '<path d="M4 9h15l-4-4M20 15H5l4 4"/>',
	);
	return isset( $paths[ $name ] ) ? '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>' : '';
}

/**
 * Plugin setting, safe when the Tarkey Store plugin is off.
 */
function tarkey_setting( $key ) {
	return function_exists( 'tarkey_option' ) ? tarkey_option( $key ) : '';
}

/**
 * URL of a page by slug, or an empty string when it does not exist.
 */
function tarkey_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : '';
}

/**
 * URL of a product category by slug, falling back to the shop.
 */
function tarkey_category_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term ? get_term_link( $term ) : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );
}

/**
 * Announcement line: the shop's own text, or the real delivery and payment terms from WooCommerce.
 */
function tarkey_announcement() {
	$text = tarkey_setting( 'announcement' );
	if ( $text ) {
		return $text;
	}
	$parts = array();
	if ( function_exists( 'tarkey_free_delivery_minimum' ) && tarkey_free_delivery_minimum() > 0 ) {
		/* translators: %s: order value */
		$parts[] = sprintf( __( 'Free delivery over %s.', 'tarkey' ), wp_strip_all_tags( wc_price( tarkey_free_delivery_minimum() ) ) );
	}
	if ( function_exists( 'WC' ) && tarkey_takes_cash() ) {
		$parts[] = __( 'Cash on delivery across India.', 'tarkey' );
	}
	return implode( ' ', $parts );
}

/**
 * Whether this page carries the phone navigation bar. Pages with their own bar at the bottom, or an order in progress, do not.
 */
function tarkey_has_tabs() {
	if ( ! class_exists( 'WooCommerce' ) || is_product() || is_cart() || is_page( 'wholesale' ) ) {
		return false;
	}
	return ! is_checkout() || is_order_received_page();
}
add_filter( 'body_class', static fn( $classes ) => tarkey_has_tabs() ? array_merge( $classes, array( 'has-tabs' ) ) : $classes );

/**
 * Theme photo with real dimensions, lazy unless told otherwise.
 */
function tarkey_photo( $file, $alt, $args = array() ) {
	$path = '/assets/images/' . $file;
	$full = get_template_directory() . $path;
	if ( ! is_readable( $full ) ) {
		return '';
	}
	$size  = getimagesize( $full );
	$small = preg_replace( '/\.webp$/', '-sm.webp', $path );
	$set   = '';
	if ( is_readable( get_template_directory() . $small ) ) {
		$small_size = getimagesize( get_template_directory() . $small );
		$set        = sprintf( ' srcset="%s %dw, %s %dw" sizes="%s"', esc_url( get_template_directory_uri() . $small ), $small_size[0], esc_url( get_template_directory_uri() . $path ), $size[0], esc_attr( $args['sizes'] ?? '100vw' ) );
	}
	return sprintf(
		'<img src="%s"%s width="%d" height="%d" alt="%s" %s decoding="async"%s>',
		esc_url( get_template_directory_uri() . $path ),
		$set,
		$size[0],
		$size[1],
		esc_attr( $alt ),
		empty( $args['eager'] ) ? 'loading="lazy"' : 'fetchpriority="high"',
		isset( $args['class'] ) ? ' class="' . esc_attr( $args['class'] ) . '"' : ''
	);
}
