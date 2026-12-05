<?php
/**
 * Shop / category archive header: breadcrumb, title, description, sub-category chips.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$term        = is_product_taxonomy() ? get_queried_object() : null;
$thumb_id    = ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) ? (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) : 0;
$description = '';

if ( $term instanceof WP_Term ) {
	$description = term_description( $term );
} elseif ( is_shop() && ! is_search() ) {
	$shop_page = get_post( wc_get_page_id( 'shop' ) );
	if ( $shop_page && $shop_page->post_excerpt ) {
		$description = wpautop( esc_html( $shop_page->post_excerpt ) );
	}
}

// Sub-categories (or top-level categories on the shop page) as quick filters.
$chips_parent = ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) ? (int) $term->term_id : 0;
$chips        = array();
if ( is_shop() || $chips_parent ) {
	$chips = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $chips_parent,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $chips ) ) {
		$chips = array();
	}
	// On a child category with no children, show its siblings instead.
	if ( ! $chips && $term instanceof WP_Term && $term->parent ) {
		$siblings = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => (int) $term->parent,
				'hide_empty' => true,
			)
		);
		$chips    = is_wp_error( $siblings ) ? array() : $siblings;
	}
}
?>
<header class="ma-archive-hero<?php echo $thumb_id ? ' has-thumb' : ''; ?>">
	<div class="ma-container ma-archive-hero__inner">
		<div class="ma-archive-hero__text">
			<?php woocommerce_breadcrumb(); ?>
			<?php if ( $term instanceof WP_Term && 'pa_collection' === $term->taxonomy ) : ?>
				<p class="ma-eyebrow"><?php esc_html_e( 'The collection', 'maison-aurelle' ); ?></p>
			<?php endif; ?>
			<h1 class="ma-page-title woocommerce-products-header__title"><?php woocommerce_page_title(); ?></h1>
			<?php if ( $description ) : ?>
				<div class="ma-page-intro term-description"><?php echo wp_kses_post( wc_format_content( $description ) ); ?></div>
			<?php endif; ?>
		</div>
		<?php if ( $thumb_id ) : ?>
			<div class="ma-archive-hero__thumb">
				<?php echo wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'eager', 'sizes' => '240px' ) ); ?>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( $chips ) : ?>
		<nav class="ma-container ma-chips" aria-label="<?php esc_attr_e( 'Categories', 'maison-aurelle' ); ?>">
			<ul>
				<?php foreach ( $chips as $chip ) : ?>
					<li><a class="ma-chip<?php echo ( $term instanceof WP_Term && $term->term_id === $chip->term_id ) ? ' is-current' : ''; ?>" href="<?php echo esc_url( get_term_link( $chip ) ); ?>"<?php echo ( $term instanceof WP_Term && $term->term_id === $chip->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $chip->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
</header>
