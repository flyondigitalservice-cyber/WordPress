<?php
/**
 * WooCommerce integration. Loaded only when WooCommerce is active.
 *
 * Uses WooCommerce's own form handler, cart, fragments, query vars (filter_*,
 * min_price/max_price, orderby) and templates. Nothing here replaces checkout
 * or payment processing.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/*
--------------------------------------------------------------------------
 * Layout wrappers & defaults
 * --------------------------------------------------------------------------
 */

remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );

add_action(
	'woocommerce_before_main_content',
	static function () {
		echo '<main id="primary" class="site-main ma-shop">';
	},
	10
);
add_action(
	'woocommerce_after_main_content',
	static function () {
		echo '</main>';
	},
	10
);

/**
 * Product grid defaults.
 */
add_filter( 'loop_shop_per_page', static fn() => 12, 20 );
add_filter( 'loop_shop_columns', static fn() => 4 );

/**
 * Related products: four, in four columns.
 *
 * @param array $args Args.
 */
add_filter(
	'woocommerce_output_related_products_args',
	static function ( array $args ): array {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);

/**
 * Breadcrumb markup.
 *
 * @param array $defaults Defaults.
 */
add_filter(
	'woocommerce_breadcrumb_defaults',
	static function ( array $defaults ): array {
		$defaults['delimiter']   = '<span class="ma-breadcrumbs__sep" aria-hidden="true">/</span>';
		$defaults['wrap_before'] = '<nav class="ma-breadcrumbs woocommerce-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'maison-aurelle' ) . '">';
		$defaults['wrap_after']  = '</nav>';
		$defaults['home']        = _x( 'Home', 'breadcrumb', 'maison-aurelle' );
		return $defaults;
	}
);

/**
 * Sale badge text.
 */
add_filter(
	'woocommerce_sale_flash',
	static fn() => '<span class="ma-badge ma-badge--sale">' . esc_html__( 'Sale', 'maison-aurelle' ) . '</span>'
);

/**
 * "Add to cart" → "Add to bag".
 *
 * @param string     $text    Text.
 * @param WC_Product $product Product.
 */
function maison_aurelle_add_to_cart_text( string $text, $product = null ): string {
	if ( $product instanceof WC_Product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		return __( 'Add to bag', 'maison-aurelle' );
	}
	return $text;
}
add_filter( 'woocommerce_product_add_to_cart_text', 'maison_aurelle_add_to_cart_text', 10, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', static fn() => __( 'Add to bag', 'maison-aurelle' ) );

/**
 * WooCommerce gives each loop button an aria-describedby span whose id is built from the
 * product ID alone, so a product shown in two rails on one page (best sellers and new
 * arrivals) produces duplicate ids. Fold that description into the button's accessible
 * name instead, which keeps the information for screen readers and keeps ids unique.
 *
 * @param array $args Loop add-to-cart arguments.
 */
function maison_aurelle_loop_add_to_cart_args( array $args ): array {
	if ( ! empty( $args['aria-describedby_text'] ) ) {
		$label = $args['attributes']['aria-label'] ?? '';
		$args['attributes']['aria-label'] = trim( $label . '. ' . $args['aria-describedby_text'], '. ' );
	}
	// The template tests isset(), so an empty string would still print an empty span.
	unset( $args['aria-describedby_text'] );
	return $args;
}
add_filter( 'woocommerce_loop_add_to_cart_args', 'maison_aurelle_loop_add_to_cart_args', 20 );

/**
 * Enable WooCommerce's AJAX add to cart on archives and cart fragments (cache-friendly header count).
 */
add_filter( 'pre_option_woocommerce_enable_ajax_add_to_cart', static fn() => 'yes' );
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_script( 'wc-cart-fragments' );
	},
	20
);

/*
--------------------------------------------------------------------------
 * Product helpers
 * --------------------------------------------------------------------------
 */

/**
 * The first term of the "Collection" attribute, or the primary category.
 *
 * @param WC_Product $product Product.
 */
function maison_aurelle_product_eyebrow( WC_Product $product ): string {
	$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	if ( taxonomy_exists( 'pa_collection' ) ) {
		$terms = wc_get_product_terms( $id, 'pa_collection', array( 'fields' => 'names' ) );
		if ( $terms ) {
			return (string) $terms[0];
		}
	}
	$cats = wc_get_product_terms(
		$id,
		'product_cat',
		array(
			'orderby' => 'parent',
			'order'   => 'DESC',
			'fields'  => 'names',
		)
	);
	return $cats ? (string) $cats[0] : '';
}

/**
 * Metal options for swatch dots on product cards.
 *
 * @param WC_Product $product Product.
 * @return WP_Term[]
 */
function maison_aurelle_product_metals( WC_Product $product ): array {
	if ( ! taxonomy_exists( 'pa_metal' ) ) {
		return array();
	}
	$terms = wc_get_product_terms( $product->get_id(), 'pa_metal' );
	return is_array( $terms ) ? $terms : array();
}

/**
 * Whether the product was published within the last N days (for the "New" badge).
 *
 * @param WC_Product $product Product.
 */
function maison_aurelle_is_new( WC_Product $product ): bool {
	$created = $product->get_date_created();
	$days    = (int) apply_filters( 'maison_aurelle_new_badge_days', 45 );
	return $created && ( time() - $created->getTimestamp() ) < $days * DAY_IN_SECONDS;
}

/**
 * Card badge.
 *
 * @param WC_Product $product Product.
 */
function maison_aurelle_product_badge( WC_Product $product ): string {
	if ( ! $product->is_in_stock() ) {
		return '<span class="ma-badge ma-badge--muted">' . esc_html__( 'Made to order', 'maison-aurelle' ) . '</span>';
	}
	if ( $product->is_on_sale() ) {
		return '<span class="ma-badge ma-badge--sale">' . esc_html__( 'Sale', 'maison-aurelle' ) . '</span>';
	}
	if ( $product->is_featured() ) {
		return '<span class="ma-badge">' . esc_html__( 'Signature', 'maison-aurelle' ) . '</span>';
	}
	if ( maison_aurelle_is_new( $product ) ) {
		return '<span class="ma-badge">' . esc_html__( 'New', 'maison-aurelle' ) . '</span>';
	}
	return '';
}

/**
 * Render a product grid for a WP_Query-like args array using the standard loop.
 *
 * @param array  $args    WC_Product_Query / wc_get_products args.
 * @param string $class   Extra wrapper class.
 * @param int    $columns Columns.
 */
function maison_aurelle_product_loop( array $args, string $class = '', int $columns = 4 ): bool {
	$args = wp_parse_args(
		$args,
		array(
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => 4,
			'return'     => 'ids',
		)
	);
	$ids = wc_get_products( $args );
	if ( ! $ids ) {
		return false;
	}

	wc_set_loop_prop( 'columns', $columns );
	wc_set_loop_prop( 'name', 'maison-aurelle' );
	echo '<div class="woocommerce ' . esc_attr( $class ) . '">';
	woocommerce_product_loop_start();
	foreach ( $ids as $id ) {
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $GLOBALS['post'] );
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	echo '</div>';
	wp_reset_postdata();
	wc_reset_loop();
	return true;
}

/*
--------------------------------------------------------------------------
 * Shop archive: header, toolbar and filters
 * --------------------------------------------------------------------------
 */

/**
 * Filterable attribute taxonomies (only those that exist).
 *
 * @return array<string,string> taxonomy => label
 */
function maison_aurelle_filter_attributes(): array {
	$wanted = apply_filters(
		'maison_aurelle_filter_attributes',
		array(
			'pa_metal'      => __( 'Metal', 'maison-aurelle' ),
			'pa_gemstone'   => __( 'Stone', 'maison-aurelle' ),
			'pa_collection' => __( 'Collection', 'maison-aurelle' ),
		)
	);
	return array_filter( $wanted, static fn( $label, $tax ) => taxonomy_exists( $tax ), ARRAY_FILTER_USE_BOTH );
}

/**
 * Price bands for the filter drawer.
 *
 * @return array<int,array{0:int,1:int}>
 */
function maison_aurelle_price_bands(): array {
	return apply_filters(
		'maison_aurelle_price_bands',
		array(
			array( 0, 1000 ),
			array( 1000, 2500 ),
			array( 2500, 5000 ),
			array( 5000, 10000 ),
			array( 10000, 0 ),
		)
	);
}

/**
 * Current archive base URL (without filters or pagination).
 */
function maison_aurelle_archive_base_url(): string {
	if ( is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? wc_get_page_permalink( 'shop' ) : $link;
	}
	return wc_get_page_permalink( 'shop' );
}

/**
 * Currently active filters as removable chips.
 *
 * @return array<int,array{label:string,url:string}>
 */
function maison_aurelle_active_filters(): array {
	$chips   = array();
	$current = remove_query_arg( 'paged' );

	foreach ( WC_Query::get_layered_nav_chosen_attributes() as $taxonomy => $data ) {
		$key = 'filter_' . wc_attribute_taxonomy_slug( $taxonomy );
		foreach ( $data['terms'] as $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $term ) {
				continue;
			}
			$remaining = array_diff( $data['terms'], array( $slug ) );
			$chips[]   = array(
				'label' => $term->name,
				'url'   => $remaining ? add_query_arg( $key, implode( ',', $remaining ), $current ) : remove_query_arg( array( $key, 'query_type_' . wc_attribute_taxonomy_slug( $taxonomy ) ), $current ),
			);
		}
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only query vars.
	$min = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : 0;
	$max = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : 0;
	// phpcs:enable
	if ( $min || $max ) {
		$chips[] = array(
			'label' => maison_aurelle_price_band_label( $min, $max ),
			'url'   => remove_query_arg( array( 'min_price', 'max_price' ), $current ),
		);
	}
	return $chips;
}

/**
 * Human label for a price band.
 *
 * @param int $min Min.
 * @param int $max Max (0 = no ceiling).
 */
function maison_aurelle_price_band_label( int $min, int $max ): string {
	$fmt = static fn( int $v ) => wp_strip_all_tags( wc_price( $v, array( 'decimals' => 0 ) ) );
	if ( ! $min && $max ) {
		/* translators: %s: price. */
		return sprintf( __( 'Under %s', 'maison-aurelle' ), $fmt( $max ) );
	}
	if ( $min && ! $max ) {
		/* translators: %s: price. */
		return sprintf( __( '%s and above', 'maison-aurelle' ), $fmt( $min ) );
	}
	return $fmt( $min ) . ' – ' . $fmt( $max );
}

/**
 * Terms of an attribute that have products in the current context (cached).
 *
 * @param string $taxonomy Attribute taxonomy.
 * @return WP_Term[]
 */
function maison_aurelle_filter_terms( string $taxonomy ): array {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/*
--------------------------------------------------------------------------
 * Single product
 * --------------------------------------------------------------------------
 */

// Summary: eyebrow before the title, wishlist and service notes after the form.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );

add_action( 'woocommerce_single_product_summary', 'maison_aurelle_single_eyebrow', 4 );
add_action( 'woocommerce_single_product_summary', 'maison_aurelle_single_assurances', 35 );
add_action( 'woocommerce_single_product_summary', 'maison_aurelle_single_accordions', 45 );
add_action( 'woocommerce_after_single_product_summary', 'maison_aurelle_single_story', 10 );
add_action( 'woocommerce_after_single_product_summary', 'maison_aurelle_recently_viewed_section', 25 );
add_action( 'woocommerce_after_single_product', 'maison_aurelle_sticky_add_to_cart', 5 );

/**
 * Eyebrow: collection name.
 */
function maison_aurelle_single_eyebrow(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$eyebrow = maison_aurelle_product_eyebrow( $product );
	if ( $eyebrow ) {
		echo '<p class="ma-eyebrow product-eyebrow">' . esc_html( $eyebrow ) . '</p>';
	}
}

/**
 * Buy now button inside the add-to-cart form (submits natively, then goes to checkout).
 */
function maison_aurelle_buy_now_button(): void {
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() || $product->is_type( 'external' ) || $product->is_type( 'grouped' ) ) {
		return;
	}
	echo '<button type="submit" name="ma_buy_now" value="1" class="ma-btn ma-btn--outline ma-buy-now">' . esc_html__( 'Buy now', 'maison-aurelle' ) . '</button>';
}
add_action( 'woocommerce_after_add_to_cart_button', 'maison_aurelle_buy_now_button', 5 );

/**
 * Wishlist button beside the add-to-cart buttons.
 */
add_action(
	'woocommerce_after_add_to_cart_button',
	static function () {
		global $product;
		if ( $product instanceof WC_Product && function_exists( 'maison_aurelle_wishlist_button' ) ) {
			maison_aurelle_wishlist_button( $product->get_id(), true );
		}
	},
	10
);

/**
 * Wishlist button for products that cannot be bought online (out of stock, external, …).
 */
add_action(
	'woocommerce_single_product_summary',
	static function () {
		global $product;
		if ( $product instanceof WC_Product && ! $product->is_purchasable() && function_exists( 'maison_aurelle_wishlist_button' ) ) {
			maison_aurelle_wishlist_button( $product->get_id(), true );
		}
	},
	31
);

/**
 * Redirect to checkout when "Buy now" was used.
 *
 * @param string|false $url Redirect URL.
 * @return string|false
 */
function maison_aurelle_buy_now_redirect( $url ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries no nonce; this only changes the redirect target.
	if ( ! empty( $_REQUEST['ma_buy_now'] ) ) {
		return wc_get_checkout_url();
	}
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'maison_aurelle_buy_now_redirect', 99 );

/**
 * Short service assurances under the buttons.
 */
function maison_aurelle_single_assurances(): void {
	$items = array(
		'truck'  => __( 'Complimentary insured delivery', 'maison-aurelle' ),
		'return' => __( '30-day returns & exchanges', 'maison-aurelle' ),
		'gift'   => __( 'Gift-wrapped in the Aurelle coffret', 'maison-aurelle' ),
	);
	echo '<ul class="ma-assurances">';
	foreach ( $items as $icon => $text ) {
		echo '<li>' . maison_aurelle_icon( $icon ) . '<span>' . esc_html( $text ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</ul>';

	$appointment = maison_aurelle_url( 'header_cta_url', maison_aurelle_page_url( 'contact' ) );
	echo '<a class="ma-appointment-link" href="' . esc_url( $appointment ) . '">' . maison_aurelle_icon( 'calendar' ) . '<span>' . esc_html__( 'Try it on at the atelier or by video — book an appointment', 'maison-aurelle' ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Accordions: details & specifications, delivery, returns, care.
 */
function maison_aurelle_single_accordions(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	ob_start();
	wc_display_product_attributes( $product );
	$specs = trim( (string) ob_get_clean() );

	$meta = array();
	if ( wc_product_sku_enabled() && $product->get_sku() ) {
		$meta[] = '<span>' . esc_html__( 'Reference', 'maison-aurelle' ) . ': ' . esc_html( $product->get_sku() ) . '</span>';
	}
	$cats = wc_get_product_category_list( $product->get_id(), ', ' );
	if ( $cats ) {
		$meta[] = '<span>' . esc_html__( 'Category', 'maison-aurelle' ) . ': ' . wp_kses_post( $cats ) . '</span>';
	}

	$panels = array(
		'specs'    => array(
			__( 'Details & specifications', 'maison-aurelle' ),
			$specs . ( $meta ? '<p class="ma-product-meta">' . implode( '', $meta ) . '</p>' : '' ),
		),
		'delivery' => array( __( 'Delivery', 'maison-aurelle' ), wpautop( esc_html( (string) maison_aurelle_mod( 'product_delivery' ) ) ) ),
		'returns'  => array( __( 'Returns & exchanges', 'maison-aurelle' ), wpautop( esc_html( (string) maison_aurelle_mod( 'product_returns' ) ) ) ),
		'care'     => array( __( 'Care & guarantee', 'maison-aurelle' ), wpautop( esc_html( (string) maison_aurelle_mod( 'product_care' ) ) ) ),
	);

	echo '<div class="ma-accordions">';
	foreach ( $panels as $key => $panel ) {
		if ( '' === trim( wp_strip_all_tags( $panel[1] ) ) ) {
			continue;
		}
		echo '<details class="ma-accordion"' . ( 'specs' === $key ? ' open' : '' ) . '><summary>' . esc_html( $panel[0] ) . maison_aurelle_icon( 'plus' ) . '</summary><div class="ma-accordion__body">' . wp_kses_post( $panel[1] ) . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div>';
}

/**
 * Editorial story (long description) and reviews, replacing the default tabs.
 */
function maison_aurelle_single_story(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$description = $product->get_description();
	if ( $description ) {
		echo '<section class="ma-product-story ma-container" aria-labelledby="ma-story-title">';
		echo '<div class="ma-product-story__head"><p class="ma-eyebrow">' . esc_html__( 'The piece', 'maison-aurelle' ) . '</p><h2 id="ma-story-title" class="ma-section-title">' . esc_html__( 'About this jewel', 'maison-aurelle' ) . '</h2></div>';
		echo '<div class="ma-product-story__body ma-prose">';
		echo apply_filters( 'the_content', $description ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core content filter.
		echo '</div></section>';
	}

	if ( comments_open() || $product->get_review_count() ) {
		echo '<section class="ma-product-reviews ma-container" id="reviews-section">';
		comments_template();
		echo '</section>';
	}
}

/**
 * Sticky add-to-bag bar for phones.
 */
function maison_aurelle_sticky_add_to_cart(): void {
	global $product;
	if ( ! maison_aurelle_mod( 'sticky_atc' ) || ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	?>
	<div class="ma-sticky-atc" hidden>
		<div class="ma-sticky-atc__info">
			<span class="ma-sticky-atc__title"><?php echo esc_html( $product->get_name() ); ?></span>
			<span class="ma-sticky-atc__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
		</div>
		<button type="button" class="ma-btn ma-btn--dark ma-sticky-atc__btn"><?php echo esc_html( $product->is_type( 'variable' ) ? __( 'Select options', 'maison-aurelle' ) : __( 'Add to bag', 'maison-aurelle' ) ); ?></button>
	</div>
	<?php
}

/*
--------------------------------------------------------------------------
 * AJAX add to cart (single product, all product types) & cart drawer
 * --------------------------------------------------------------------------
 */

/**
 * On our AJAX endpoint, the native form handler (which runs on wp_loaded) must
 * not redirect, so the response stays JSON.
 */
function maison_aurelle_prepare_ajax_add_to_cart(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Routing check only.
	if ( isset( $_GET['wc-ajax'] ) && 'ma_add_to_cart' === sanitize_key( wp_unslash( $_GET['wc-ajax'] ) ) ) {
		add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', 1000 );
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', static fn() => 'no' );
	}
}
add_action( 'wp_loaded', 'maison_aurelle_prepare_ajax_add_to_cart', 1 );

/**
 * Respond after WC_Form_Handler::add_to_cart_action() has processed the posted form.
 */
function maison_aurelle_ajax_add_to_cart(): void {
	$errors = wc_get_notices( 'error' );
	wc_clear_notices();

	if ( $errors ) {
		wp_send_json(
			array(
				'error'    => true,
				'messages' => array_map( static fn( $n ) => wp_strip_all_tags( is_array( $n ) ? $n['notice'] : $n ), $errors ),
			)
		);
	}

	WC_AJAX::get_refreshed_fragments();
}
add_action( 'wc_ajax_ma_add_to_cart', 'maison_aurelle_ajax_add_to_cart' );

/**
 * Update a cart line quantity from the drawer (0 removes it).
 */
function maison_aurelle_ajax_update_qty(): void {
	check_ajax_referer( 'maison_aurelle_cart', 'nonce' );

	$key = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : '';
	$qty = isset( $_POST['qty'] ) ? wc_stock_amount( wp_unslash( $_POST['qty'] ) ) : 0;

	if ( $key && WC()->cart->get_cart_item( $key ) ) {
		if ( $qty > 0 ) {
			WC()->cart->set_quantity( $key, $qty, true );
		} else {
			WC()->cart->remove_cart_item( $key );
		}
	}
	wc_clear_notices();
	WC_AJAX::get_refreshed_fragments();
}
add_action( 'wc_ajax_ma_update_qty', 'maison_aurelle_ajax_update_qty' );

/**
 * Cart fragments: drawer contents and every bag counter.
 *
 * @param array $fragments Fragments.
 */
function maison_aurelle_cart_fragments( array $fragments ): array {
	ob_start();
	maison_aurelle_cart_drawer_body();
	$fragments['div.ma-drawer-cart'] = ob_get_clean();

	$count                          = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['span.ma-cart-count'] = '<span class="ma-cart-count" data-count="' . esc_attr( (string) $count ) . '">' . esc_html( (string) $count ) . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'maison_aurelle_cart_fragments' );

/**
 * Cart drawer body (uses the theme's cart/mini-cart.php override).
 */
function maison_aurelle_cart_drawer_body(): void {
	echo '<div class="ma-drawer-cart" data-nonce="' . esc_attr( wp_create_nonce( 'maison_aurelle_cart' ) ) . '">';
	woocommerce_mini_cart();
	echo '</div>';
}

/*
--------------------------------------------------------------------------
 * Account, cart & misc
 * --------------------------------------------------------------------------
 */

/**
 * Wrap the cross-sells heading in the theme's style.
 */
add_filter( 'woocommerce_product_cross_sells_products_heading', static fn() => __( 'Complete the look', 'maison-aurelle' ) );
add_filter( 'woocommerce_product_related_products_heading', static fn() => __( 'You may also admire', 'maison-aurelle' ) );
add_filter( 'woocommerce_product_upsells_products_heading', static fn() => __( 'Also in this collection', 'maison-aurelle' ) );

/**
 * Placeholder image matching the brand.
 */
add_filter(
	'woocommerce_placeholder_img_src',
	static fn() => MAISON_AURELLE_URI . '/assets/images/brand/placeholder.webp'
);

/**
 * Wrap single variation select fields with a label we can turn into swatches.
 *
 * @param string $html Select markup.
 * @param array  $args Args.
 */
function maison_aurelle_variation_swatches_hint( string $html, array $args ): string {
	$attribute = (string) ( $args['attribute'] ?? '' );
	$type      = str_contains( $attribute, 'metal' ) ? 'metal' : ( str_contains( $attribute, 'size' ) ? 'size' : 'text' );
	return '<div class="ma-swatches" data-swatch-type="' . esc_attr( $type ) . '">' . $html . '</div>';
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'maison_aurelle_variation_swatches_hint', 10, 2 );

/**
 * Shorter, quieter "clear options" link for variable products.
 *
 * @param string $html Reset link HTML.
 */
add_filter(
	'woocommerce_reset_variations_link',
	static fn( $html ) => '<a class="reset_variations" href="#" aria-label="' . esc_attr__( 'Clear options', 'maison-aurelle' ) . '">' . esc_html__( 'Clear', 'maison-aurelle' ) . '</a>'
);

/**
 * Normalise the filter drawer's GET form into WooCommerce's native query vars,
 * before WooCommerce reads them:
 *  - filter_metal[]=a&filter_metal[]=b → filter_metal=a,b
 *  - price_band=1000-2500             → min_price=1000&max_price=2500
 * This keeps the drawer working without JavaScript.
 */
function maison_aurelle_normalize_filter_query(): void {
	if ( is_admin() || empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only catalogue query vars.
	foreach ( array_keys( $_GET ) as $key ) {
		if ( ! is_string( $key ) || ! str_starts_with( $key, 'filter_' ) ) {
			continue;
		}
		if ( is_array( $_GET[ $key ] ) ) {
			$values = array_filter( array_map( 'sanitize_title', wp_unslash( $_GET[ $key ] ) ) );
			if ( $values ) {
				$_GET[ $key ] = implode( ',', $values );
			} else {
				unset( $_GET[ $key ] );
			}
		}
	}
	if ( isset( $_GET['price_band'] ) ) {
		$band = sanitize_text_field( wp_unslash( $_GET['price_band'] ) );
		unset( $_GET['price_band'] );
		if ( preg_match( '/^(\d+)-(\d+)$/', $band, $m ) ) {
			if ( (int) $m[1] > 0 ) {
				$_GET['min_price'] = (string) (int) $m[1];
			}
			if ( (int) $m[2] > 0 ) {
				$_GET['max_price'] = (string) (int) $m[2];
			}
		}
	}
	// phpcs:enable
}
add_action( 'init', 'maison_aurelle_normalize_filter_query', 0 );
