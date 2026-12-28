<?php
/**
 * Styles and scripts.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;

/**
 * File version from its modification time.
 */
function tarkey_asset_version( $path ) {
	return (string) filemtime( get_template_directory() . $path );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'tarkey', $uri . '/assets/css/main.css', array(), tarkey_asset_version( '/assets/css/main.css' ) );
		wp_enqueue_script( 'tarkey', $uri . '/assets/js/main.js', array(), tarkey_asset_version( '/assets/js/main.js' ), array( 'strategy' => 'defer' ) );
		if ( class_exists( 'WC_AJAX' ) ) {
			wp_localize_script(
				'tarkey',
				'tarkeyData',
				array(
					'ajax' => WC_AJAX::get_endpoint( '%%endpoint%%' ),
					'text' => array(
						'size'       => __( 'Size {size}', 'tarkey' ),
						'again'      => __( 'Size {size}, the same as last time', 'tarkey' ),
						'show'       => __( 'Show {count}', 'tarkey' ),
						'pickSize'   => __( 'Choose a size first', 'tarkey' ),
						'added'      => __( 'Added to your cart', 'tarkey' ),
						'failed'     => __( 'That did not work. Check your connection and try again.', 'tarkey' ),
						'saved'      => __( 'Saved to your wishlist', 'tarkey' ),
						'removed'    => __( 'Removed from your wishlist', 'tarkey' ),
						'noResults'  => __( 'Nothing matches that. Try a colour, or a word like check or jeans.', 'tarkey' ),
						'sheetLeft'  => __( 'Add {left} more pieces to reach the minimum of {least}.', 'tarkey' ),
						'sheetOne'   => __( 'Add 1 more piece to reach the minimum of {least}.', 'tarkey' ),
						'sheetFull'  => __( 'You have reached the minimum of {least}.', 'tarkey' ),
						'sheetEmpty' => __( 'Fill in at least one size.', 'tarkey' ),
						'emptyLoves' => __( 'Nothing saved yet. Tap the heart on any product to keep it here.', 'tarkey' ),
					),
				)
			);
		}
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

add_action(
	'wp_head',
	static function () {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/assets/fonts/archivo.woff2' ) );
		echo '<meta name="theme-color" content="#f1f2f0">' . "\n";
	},
	2
);

add_action(
	'after_setup_theme',
	static function () {
		add_editor_style( 'assets/css/main.css' );
	}
);

/* WooCommerce: the theme styles everything itself, and shop pages need none of the block styles or cart polling. */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		wp_dequeue_style( 'wc-blocks-style' );
		wp_dequeue_style( 'brands-styles' );
		wp_dequeue_script( 'wc-cart-fragments' );
		/* Country and state stay native selects: quicker, and the phone shows its own picker. */
		wp_dequeue_style( 'select2' );
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_script( 'select2' );
		if ( ! is_cart() && ! is_checkout() && ! is_account_page() ) {
			foreach ( array( 'woocommerce', 'wc-add-to-cart', 'wc-add-to-cart-variation', 'wc-single-product', 'jquery-blockui', 'js-cookie', 'wc-jquery-blockui', 'wc-js-cookie', 'sourcebuster-js', 'wc-order-attribution' ) as $handle ) {
				if ( in_array( $handle, array( 'sourcebuster-js', 'wc-order-attribution' ), true ) ) {
					continue;
				}
				wp_dequeue_script( $handle );
			}
		}
	},
	100
);
