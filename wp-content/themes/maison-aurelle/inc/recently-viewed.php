<?php
/**
 * Recently viewed products, tracked in a cookie of product IDs.
 *
 * WooCommerce only tracks views when its legacy widget is active, so the theme
 * keeps its own short list (max 12, IDs only).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

const MAISON_AURELLE_VIEWED_COOKIE = 'ma_recently_viewed';

/**
 * Viewed IDs (most recent first).
 *
 * @return int[]
 */
function maison_aurelle_recently_viewed_ids(): array {
	if ( empty( $_COOKIE[ MAISON_AURELLE_VIEWED_COOKIE ] ) ) {
		return array();
	}
	$raw = sanitize_text_field( wp_unslash( $_COOKIE[ MAISON_AURELLE_VIEWED_COOKIE ] ) );
	return array_values( array_unique( array_filter( array_map( 'absint', explode( '|', $raw ) ) ) ) );
}

/**
 * Record a product view.
 */
function maison_aurelle_track_product_view(): void {
	if ( ! is_singular( 'product' ) || headers_sent() ) {
		return;
	}
	$id     = (int) get_queried_object_id();
	$viewed = array_diff( maison_aurelle_recently_viewed_ids(), array( $id ) );
	array_unshift( $viewed, $id );
	$viewed = array_slice( $viewed, 0, 12 );

	wc_setcookie( MAISON_AURELLE_VIEWED_COOKIE, implode( '|', $viewed ), time() + 30 * DAY_IN_SECONDS, false, false );
	$_COOKIE[ MAISON_AURELLE_VIEWED_COOKIE ] = implode( '|', $viewed );
}
add_action( 'template_redirect', 'maison_aurelle_track_product_view', 20 );

/**
 * Section on single product pages: recently viewed, excluding the current product.
 */
function maison_aurelle_recently_viewed_section(): void {
	$current = is_singular( 'product' ) ? (int) get_queried_object_id() : 0;
	$ids     = array_slice( array_values( array_diff( maison_aurelle_recently_viewed_ids(), array( $current ) ) ), 0, 4 );
	if ( ! $ids ) {
		return;
	}

	echo '<section class="ma-recently-viewed ma-container" aria-labelledby="ma-rv-title">';
	echo '<header class="ma-section-head"><div><h2 id="ma-rv-title" class="ma-section-title">' . esc_html__( 'Recently viewed', 'maison-aurelle' ) . '</h2></div></header>';
	maison_aurelle_product_loop(
		array(
			'include' => $ids,
			'limit'   => 4,
			'orderby' => 'post__in',
		),
		'ma-recently-viewed__grid'
	);
	echo '</section>';
}
