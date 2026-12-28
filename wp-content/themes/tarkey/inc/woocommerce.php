<?php
/**
 * WooCommerce: layout hooks, product helpers and shop filters.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;

/* The theme's own templates print these parts, so the default hooks would double them. */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
foreach ( array(
	'woocommerce_template_single_title'       => 5,
	'woocommerce_template_single_rating'      => 10,
	'woocommerce_template_single_price'       => 10,
	'woocommerce_template_single_excerpt'     => 20,
	'woocommerce_template_single_add_to_cart' => 30,
	'woocommerce_template_single_meta'        => 40,
	'woocommerce_template_single_sharing'     => 50,
) as $tarkey_hook => $tarkey_priority ) {
	remove_action( 'woocommerce_single_product_summary', $tarkey_hook, $tarkey_priority );
}

add_filter( 'loop_shop_per_page', static fn() => 24, 20 );
add_filter( 'woocommerce_show_page_title', '__return_false' );
add_filter(
	'woocommerce_breadcrumb_defaults',
	static function ( $defaults ) {
		$defaults['delimiter']   = '';
		$defaults['wrap_before'] = '<nav class="crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'tarkey' ) . '"><ol><li>';
		$defaults['before']      = '';
		$defaults['after']       = '';
		$defaults['delimiter']   = '</li><li>';
		$defaults['wrap_after']  = '</li></ol></nav>';
		$defaults['home']        = __( 'Home', 'tarkey' );
		return $defaults;
	}
);

/* Woo hides the ordering of its default list behind long labels. */
add_filter(
	'woocommerce_catalog_orderby',
	static fn() => array(
		'menu_order' => __( 'Our order', 'tarkey' ),
		'popularity' => __( 'Best selling', 'tarkey' ),
		'date'       => __( 'Newest', 'tarkey' ),
		'price'      => __( 'Price, low to high', 'tarkey' ),
		'price-desc' => __( 'Price, high to low', 'tarkey' ),
	)
);

/**
 * Colour name and swatch of a product: its own exact shade first, its colour family second.
 */
function tarkey_colour_of( $product_id ) {
	$name = (string) get_post_meta( $product_id, '_tarkey_colour', true );
	$hex  = sanitize_hex_color( (string) get_post_meta( $product_id, '_tarkey_hex', true ) );
	$term = ( ! $name || ! $hex ) && function_exists( 'tarkey_product_colour' ) ? tarkey_product_colour( $product_id ) : null;
	return array(
		'name' => $name ? $name : ( $term ? $term->name : '' ),
		'hex'  => $hex ? $hex : ( $term ? tarkey_term_hex( $term ) : '' ),
	);
}

/**
 * Sizes, stock and price of many products in one query, from WooCommerce's own product lookup table.
 */
function tarkey_size_rows( $ids ) {
	static $rows = array(), $terms = null;
	$ids     = array_unique( array_filter( array_map( 'absint', $ids ) ) );
	$missing = array_diff( $ids, array_keys( $rows ) );
	if ( ! $missing ) {
		return $rows;
	}
	if ( null === $terms ) {
		$terms = array();
		$found = get_terms( array( 'taxonomy' => 'pa_size', 'hide_empty' => false ) );
		foreach ( is_wp_error( $found ) ? array() : $found as $term ) {
			$terms[ $term->slug ] = array( $term->name, (int) get_term_meta( $term->term_id, 'order', true ) );
		}
	}
	global $wpdb;
	$rows += array_fill_keys( $missing, array() );
	$marks = implode( ',', array_fill( 0, count( $missing ), '%d' ) );
	// phpcs:disable WordPress.DB
	$found = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, p.post_parent, m.meta_value AS size, l.stock_status, l.stock_quantity, l.min_price
			FROM {$wpdb->posts} p
			JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'attribute_pa_size'
			JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID
			WHERE p.post_type = 'product_variation' AND p.post_status = 'publish' AND p.post_parent IN ($marks)",
			array_values( $missing )
		)
	);
	// phpcs:enable
	foreach ( $found as $row ) {
		$rows[ (int) $row->post_parent ][] = array(
			'id'    => (int) $row->ID,
			'slug'  => $row->size,
			'name'  => $terms[ $row->size ][0] ?? $row->size,
			'rank'  => $terms[ $row->size ][1] ?? 0,
			'stock' => 'outofstock' !== $row->stock_status && (float) $row->min_price > 0,
			'left'  => null === $row->stock_quantity ? null : (int) $row->stock_quantity,
			'price' => (float) $row->min_price,
		);
	}
	foreach ( $missing as $id ) {
		usort( $rows[ $id ], static fn( $a, $b ) => $a['rank'] <=> $b['rank'] ?: strnatcmp( $a['name'], $b['name'] ) );
	}
	return $rows;
}

/**
 * Sizes of a variable product, in the order set for the size attribute.
 */
function tarkey_size_options( $product ) {
	$id = $product->get_id();
	return $product->is_type( 'variable' ) ? tarkey_size_rows( array( $id ) )[ $id ] : array();
}

/**
 * How much cheaper a product on sale is, as a whole percent of its regular price. 0 when it is not on sale.
 */
function tarkey_percent_off( $product ) {
	if ( ! $product->is_on_sale() ) {
		return 0;
	}
	if ( $product->is_type( 'variable' ) ) {
		$regular = (float) $product->get_variation_regular_price( 'min' );
		$sale    = (float) $product->get_variation_sale_price( 'min' );
	} else {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
	}
	return $regular > 0 && $sale > 0 && $sale < $regular ? (int) round( ( $regular - $sale ) / $regular * 100 ) : 0;
}

/**
 * Load everything a set of product cards needs in a few queries instead of a few per card.
 */
function tarkey_prime_cards( $ids ) {
	$ids = array_filter( array_map( 'absint', $ids ) );
	if ( ! $ids ) {
		return;
	}
	_prime_post_caches( $ids );
	$photos = array();
	foreach ( $ids as $id ) {
		$photos[] = get_post_meta( $id, '_thumbnail_id', true );
		$photos   = array_merge( $photos, explode( ',', (string) get_post_meta( $id, '_product_image_gallery', true ) ) );
	}
	$photos = array_unique( array_filter( array_map( 'absint', $photos ) ) );
	if ( $photos ) {
		_prime_post_caches( $photos, false );
	}
	tarkey_size_rows( $ids );
}

/**
 * Whether a product sits in the jeans category.
 */
function tarkey_is_jeans( $product_id ) {
	return has_term( 'jeans', 'product_cat', $product_id );
}

/* ---------- Shop filters: plain links on WooCommerce's own query parameters ---------- */

/**
 * Current shop address without paging.
 */
function tarkey_shop_base_url() {
	global $wp;
	$path = preg_replace( '#/?page/\d+/?$#', '', $wp->request );
	return home_url( user_trailingslashit( $path ) );
}

/**
 * Filter values in the address, cleaned.
 */
function tarkey_filter_state() {
	// phpcs:disable WordPress.Security.NonceVerification
	$state = array();
	foreach ( array( 'color', 'size', 'fit' ) as $key ) {
		$raw           = isset( $_GET[ 'filter_' . $key ] ) && is_string( $_GET[ 'filter_' . $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ 'filter_' . $key ] ) ) : '';
		$state[ $key ] = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) ) );
	}
	$state['min']     = isset( $_GET['min_price'] ) ? (string) absint( $_GET['min_price'] ) : '';
	$state['max']     = isset( $_GET['max_price'] ) ? (string) absint( $_GET['max_price'] ) : '';
	$state['orderby'] = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : '';
	$state['s']       = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	// phpcs:enable
	return $state;
}

/**
 * How many filter values are switched on.
 */
function tarkey_filter_count() {
	$state = tarkey_filter_state();
	return count( $state['color'] ) + count( $state['size'] ) + count( $state['fit'] ) + (int) ( '' !== $state['min'] || '' !== $state['max'] );
}

/**
 * Address for a set of filter values.
 */
function tarkey_filter_link( $state ) {
	$args = array();
	if ( $state['s'] ) {
		$args['s']         = rawurlencode( $state['s'] );
		$args['post_type'] = 'product';
	}
	foreach ( array( 'color', 'size', 'fit' ) as $key ) {
		if ( $state[ $key ] ) {
			$args[ 'filter_' . $key ]     = implode( ',', $state[ $key ] );
			$args[ 'query_type_' . $key ] = 'or';
		}
	}
	if ( '' !== $state['min'] ) {
		$args['min_price'] = $state['min'];
	}
	if ( '' !== $state['max'] ) {
		$args['max_price'] = $state['max'];
	}
	if ( $state['orderby'] ) {
		$args['orderby'] = $state['orderby'];
	}
	return add_query_arg( $args, tarkey_shop_base_url() );
}

/**
 * Address with one filter value switched on or off.
 */
function tarkey_filter_toggle( $key, $slug ) {
	$state = tarkey_filter_state();
	$state[ $key ] = in_array( $slug, $state[ $key ], true ) ? array_values( array_diff( $state[ $key ], array( $slug ) ) ) : array_merge( $state[ $key ], array( $slug ) );
	return tarkey_filter_link( $state );
}

/**
 * Terms of one attribute that are in use in the current category.
 */
function tarkey_filter_terms( $key ) {
	static $ids = null;
	if ( null === $ids ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( is_product_category() ) {
			$args['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'terms' => get_queried_object_id() ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$ids = get_posts( $args );
	}
	$taxonomy = 'pa_' . $key;
	if ( ! $ids || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = wp_get_object_terms( $ids, $taxonomy );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort( $terms, static fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'order', true ) <=> (int) get_term_meta( $b->term_id, 'order', true ) );
	return $terms;
}

/**
 * Delivery sentence built from the live shipping settings.
 */
function tarkey_delivery_line() {
	$free = function_exists( 'tarkey_free_delivery_minimum' ) ? tarkey_free_delivery_minimum() : 0;
	/* translators: %s: order value */
	return $free ? sprintf( __( 'Free delivery over %s', 'tarkey' ), wp_strip_all_tags( wc_price( $free ) ) ) : '';
}

/**
 * Whether cash on delivery is switched on in WooCommerce.
 */
function tarkey_takes_cash() {
	$cash = get_option( 'woocommerce_cod_settings', array() );
	return 'yes' === ( $cash['enabled'] ?? 'no' );
}

/**
 * Categories with the photo of their first product, for the shop sheet. Only ids are kept between visits.
 */
function tarkey_shop_tiles() {
	$tiles = get_transient( 'tarkey_shop_tiles' );
	if ( ! is_array( $tiles ) ) {
		$tiles = array();
		foreach ( array( 'solid-shirts', 'check-shirts', 'stripe-shirts', 'double-pocket-shirts', 'printed-shirts', 'jeans' ) as $slug ) {
			$term  = get_term_by( 'slug', $slug, 'product_cat' );
			$first = $term ? tarkey_ids_in( $slug, 1 ) : array();
			if ( $first ) {
				$tiles[ $term->term_id ] = (int) get_post_thumbnail_id( $first[0] );
			}
		}
		set_transient( 'tarkey_shop_tiles', $tiles );
	}
	return $tiles;
}
foreach ( array( 'save_post_product', 'deleted_post', 'edited_product_cat', 'delete_product_cat', 'created_product_cat' ) as $tarkey_hook ) {
	add_action( $tarkey_hook, static fn() => delete_transient( 'tarkey_shop_tiles' ) );
}
foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $tarkey_hook ) {
	add_action( $tarkey_hook, static fn( $meta_id, $post_id, $key ) => '_thumbnail_id' === $key ? delete_transient( 'tarkey_shop_tiles' ) : null, 10, 3 );
}
unset( $tarkey_hook );

/**
 * Print a row of product cards for a list of ids.
 */
function tarkey_product_row( $ids, $class = 'grid' ) {
	if ( ! $ids ) {
		return;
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
	tarkey_prime_cards( $ids );
	echo '<ul class="' . esc_attr( $class ) . '">';
	while ( $query->have_posts() ) {
		$query->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	echo '</ul>';
	wp_reset_postdata();
}

/**
 * Published product ids in the given categories, in catalogue order.
 */
function tarkey_ids_in( $slugs, $limit = 8 ) {
	return get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => (array) $slugs ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

add_filter(
	'woocommerce_pagination_args',
	static fn( $args ) => array_merge( $args, array( 'prev_text' => __( 'Back', 'tarkey' ), 'next_text' => __( 'Next', 'tarkey' ) ) )
);

/* Buy now: the product form can ask to land on the checkout. */
add_filter(
	'woocommerce_add_to_cart_redirect',
	static fn( $url ) => isset( $_REQUEST['tarkey_buy_now'] ) ? wc_get_checkout_url() : $url // phpcs:ignore WordPress.Security.NonceVerification
);

add_filter(
	'wc_add_to_cart_message_html',
	static fn( $message ) => isset( $_REQUEST['tarkey_buy_now'] ) ? '' : $message // phpcs:ignore WordPress.Security.NonceVerification
);

/* The size buttons post only the size. Without JavaScript, look up the matching variation before WooCommerce adds it. */
add_action(
	'wp_loaded',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( empty( $_POST['add-to-cart'] ) || empty( $_POST['attribute_pa_size'] ) || ! empty( $_POST['variation_id'] ) ) {
			return;
		}
		$product = wc_get_product( absint( $_POST['add-to-cart'] ) );
		$size    = sanitize_title( wp_unslash( $_POST['attribute_pa_size'] ) );
		// phpcs:enable
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return;
		}
		foreach ( tarkey_size_options( $product ) as $option ) {
			if ( $option['slug'] === $size ) {
				$_POST['variation_id']    = $option['id'];
				$_REQUEST['variation_id'] = $option['id'];
			}
		}
	},
	15
);

/* Bag page and checkout: no cross-sell block between the lines and the total. */
remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
add_action(
	'woocommerce_before_shop_loop',
	static function () {
		global $wp_query;
		tarkey_prime_cards( wp_list_pluck( $wp_query->posts, 'ID' ) );
	}
);
add_filter( 'woocommerce_order_button_text', static fn() => __( 'Place order', 'tarkey' ) );
add_filter( 'woocommerce_return_to_shop_text', static fn() => __( 'Back to the shop', 'tarkey' ) );
