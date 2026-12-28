<?php
/**
 * Shop, category, tag and product search pages.
 *
 * @package Tarkey
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;
get_header( 'shop' );
$tarkey_state  = tarkey_filter_state();
$tarkey_active = $tarkey_state['color'] || $tarkey_state['size'] || $tarkey_state['fit'] || '' !== $tarkey_state['min'] || '' !== $tarkey_state['max'];
$tarkey_total  = (int) wc_get_loop_prop( 'total' );
$tarkey_here   = is_product_category() ? get_queried_object() : null;
$tarkey_title  = is_search() ? sprintf( /* translators: %s: search words */ __( 'Results for %s', 'tarkey' ), get_search_query( false ) ) : ( is_shop() ? __( 'Shop', 'tarkey' ) : woocommerce_page_title( false ) );
$tarkey_cats   = array_filter( array_map( static fn( $slug ) => get_term_by( 'slug', $slug, 'product_cat' ), array( 'shirts', 'solid-shirts', 'check-shirts', 'stripe-shirts', 'double-pocket-shirts', 'printed-shirts', 'jeans' ) ) );
do_action( 'woocommerce_before_main_content' );
?>
<div class="wrap shop" data-shop>
	<header class="shop-head">
		<h1><?php echo esc_html( $tarkey_title ); ?> <span class="shop-n" aria-hidden="true"><?php echo esc_html( $tarkey_total ); ?></span></h1>
		<?php
		if ( $tarkey_here && $tarkey_here->description ) {
			echo '<div class="shop-lede">' . wp_kses_post( wpautop( $tarkey_here->description ) ) . '</div>';
		}
		?>
	</header>
	<nav class="shop-cats" aria-label="<?php esc_attr_e( 'Categories', 'tarkey' ); ?>">
		<ul>
			<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" <?php echo is_shop() && ! is_search() ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Everything', 'tarkey' ); ?></a></li>
			<?php foreach ( $tarkey_cats as $tarkey_cat ) : ?>
				<li><a href="<?php echo esc_url( get_term_link( $tarkey_cat ) ); ?>" <?php echo $tarkey_here && $tarkey_here->term_id === $tarkey_cat->term_id ? 'aria-current="page"' : ''; ?>><?php echo esc_html( get_term_meta( $tarkey_cat->term_id, 'tarkey_short', true ) ?: $tarkey_cat->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div class="shop-tools">
		<button class="btn btn-line shop-toggle" type="button" data-filters-toggle aria-haspopup="dialog"><?php echo tarkey_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php $tarkey_on = tarkey_filter_count(); /* translators: %d: number of filters switched on */ echo esc_html( $tarkey_on ? sprintf( __( 'Filter (%d)', 'tarkey' ), $tarkey_on ) : __( 'Filter', 'tarkey' ) ); ?></button>
		<p class="shop-count" role="status"><?php /* translators: %d: number of products */ echo esc_html( sprintf( _n( '%d product', '%d products', $tarkey_total, 'tarkey' ), $tarkey_total ) ); ?></p>
		<?php if ( $tarkey_active ) : ?>
			<a class="link" data-filter data-filter-clear rel="nofollow" href="<?php echo esc_url( tarkey_filter_link( array( 'color' => array(), 'size' => array(), 'fit' => array(), 'min' => '', 'max' => '', 'orderby' => $tarkey_state['orderby'], 's' => $tarkey_state['s'] ) ) ); ?>"><?php esc_html_e( 'Clear filters', 'tarkey' ); ?></a>
		<?php endif; ?>
		<form class="sort" data-sort action="<?php echo esc_url( tarkey_shop_base_url() ); ?>">
			<?php wc_query_string_form_fields( null, array( 'orderby', 'submit', 'paged', 'product-page' ) ); ?>
			<label for="sort"><?php esc_html_e( 'Sort', 'tarkey' ); ?></label>
			<select id="sort" name="orderby">
				<?php foreach ( apply_filters( 'woocommerce_catalog_orderby', array() ) as $tarkey_value => $tarkey_label ) : ?>
					<option value="<?php echo esc_attr( $tarkey_value ); ?>" <?php selected( $tarkey_state['orderby'] ? $tarkey_state['orderby'] : 'menu_order', $tarkey_value ); ?>><?php echo esc_html( $tarkey_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<noscript><button class="btn btn-line" type="submit"><?php esc_html_e( 'Sort', 'tarkey' ); ?></button></noscript>
		</form>
	</div>
	<div class="shop-body">
		<?php get_template_part( 'template-parts/filters' ); ?>
		<div class="shop-list">
			<?php if ( woocommerce_product_loop() ) : ?>
				<?php do_action( 'woocommerce_before_shop_loop' ); ?>
				<h2 class="sr"><?php esc_html_e( 'Products', 'tarkey' ); ?></h2>
				<ul class="grid grid-3">
					<?php
					while ( have_posts() ) {
						the_post();
						do_action( 'woocommerce_shop_loop' );
						wc_get_template_part( 'content', 'product' );
					}
					?>
				</ul>
				<?php do_action( 'woocommerce_after_shop_loop' ); ?>
			<?php else : ?>
				<div class="shop-none">
					<p><?php esc_html_e( 'Nothing on the rail matches that. Take a filter off, or start again from every product.', 'tarkey' ); ?></p>
					<a class="btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'See everything', 'tarkey' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
<dialog class="rise" id="drawer-filters" aria-label="<?php esc_attr_e( 'Filter products', 'tarkey' ); ?>">
	<div class="drawer-head">
		<h2><?php esc_html_e( 'Filter', 'tarkey' ); ?></h2>
		<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close filters', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<div class="rise-body" data-filters-slot></div>
	<div class="rise-foot"><button class="btn" type="button" data-close data-filters-show></button></div>
</dialog>
<?php
do_action( 'woocommerce_after_main_content' );
get_footer( 'shop' );
