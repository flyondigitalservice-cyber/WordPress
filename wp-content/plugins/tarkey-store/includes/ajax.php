<?php
/**
 * Storefront endpoints (?wc-ajax=…): cart drawer, quick add, live search and product cards by id.
 *
 * Like WooCommerce's own cart endpoints these carry no nonce, so they keep working on cached pages.
 * They only touch the visitor's own cart or read published products.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart drawer markup plus the piece count for the header.
 */
function tarkey_cart_payload() {
	WC()->cart->calculate_totals();
	ob_start();
	get_template_part( 'template-parts/cart-drawer' );
	return array(
		'html'  => ob_get_clean(),
		'count' => WC()->cart->get_cart_contents_count(),
	);
}

/**
 * Send the first WooCommerce error as JSON.
 */
function tarkey_cart_error( $fallback ) {
	$errors = wc_get_notices( 'error' );
	wc_clear_notices();
	$message = $errors ? wp_strip_all_tags( $errors[0]['notice'] ) : $fallback;
	wp_send_json_error( array( 'message' => html_entity_decode( $message, ENT_QUOTES, 'UTF-8' ) ) );
}

add_action(
	'wc_ajax_tarkey_cart',
	static function () {
		wp_send_json_success( tarkey_cart_payload() );
	}
);

add_action(
	'wc_ajax_tarkey_add',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification
		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? max( 1, min( 99, absint( $_POST['quantity'] ) ) ) : 1;
		// phpcs:enable
		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			tarkey_cart_error( __( 'This product is no longer available.', 'tarkey-store' ) );
		}
		$attributes = array();
		if ( $product->is_type( 'variable' ) ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || $variation->get_parent_id() !== $product_id ) {
				tarkey_cart_error( __( 'Choose a size first.', 'tarkey-store' ) );
			}
			$attributes = $variation->get_variation_attributes();
		}
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $attributes );
		if ( ! $passed || ! WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $attributes ) ) {
			tarkey_cart_error( __( 'Could not add this to your cart. Please try again.', 'tarkey-store' ) );
		}
		do_action( 'woocommerce_ajax_added_to_cart', $product_id );
		wc_clear_notices();
		wp_send_json_success( tarkey_cart_payload() );
	}
);

add_action(
	'wc_ajax_tarkey_qty',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification
		$key      = isset( $_POST['key'] ) ? sanitize_key( $_POST['key'] ) : '';
		$quantity = isset( $_POST['quantity'] ) ? min( 99, absint( $_POST['quantity'] ) ) : 0;
		// phpcs:enable
		$item = WC()->cart->get_cart_item( $key );
		if ( ! $item ) {
			wp_send_json_success( tarkey_cart_payload() );
		}
		if ( $quantity > 0 && ! $item['data']->has_enough_stock( $quantity ) ) {
			tarkey_cart_error( __( 'That is all we have in this size.', 'tarkey-store' ) );
		}
		WC()->cart->set_quantity( $key, $quantity );
		wp_send_json_success( tarkey_cart_payload() );
	}
);

add_action(
	'wc_ajax_tarkey_search',
	static function () {
		$term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( mb_strlen( $term ) < 2 ) {
			wp_send_json_success( array() );
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => $term,
				'posts_per_page' => 6,
				'no_found_rows'  => true,
				'tax_query'      => WC()->query->get_tax_query(), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$items = array();
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post );
			$items[] = array(
				'name'  => $product->get_name(),
				'url'   => $product->get_permalink(),
				'price' => html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' ),
				'image' => (string) wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_gallery_thumbnail' ),
			);
		}
		wp_send_json_success( $items );
	}
);

add_action(
	'wc_ajax_tarkey_cards',
	static function () {
		$raw = isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ids = array_slice( array_filter( array_unique( array_map( 'absint', explode( ',', $raw ) ) ) ), 0, 40 );
		if ( ! $ids ) {
			wp_send_json_success( array( 'html' => '' ) );
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
				'no_found_rows'  => true,
			)
		);
		ob_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			wc_get_template_part( 'content', 'product' );
		}
		wp_reset_postdata();
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}
);
