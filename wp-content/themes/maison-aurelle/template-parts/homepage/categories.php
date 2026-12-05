<?php
/**
 * Shop by category — arched portraits of the top-level categories.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_has_woocommerce() || ! maison_aurelle_mod( 'categories_enable' ) ) {
	return;
}

$terms = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'parent'     => 0,
		'hide_empty' => true,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'number'     => 8,
		'orderby'    => 'term_order',
	)
);
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
?>
<section class="ma-section ma-categories" aria-label="<?php echo esc_attr( (string) maison_aurelle_mod( 'categories_title' ) ); ?>">
	<div class="ma-container">
		<?php maison_aurelle_section_heading( (string) maison_aurelle_mod( 'categories_title' ), __( 'The boutique', 'maison-aurelle' ), maison_aurelle_shop_url(), __( 'Shop all', 'maison-aurelle' ) ); ?>
		<ul class="ma-categories__list" role="list">
			<?php foreach ( $terms as $i => $term ) : ?>
				<?php $thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true ); ?>
				<li data-reveal style="--delay: <?php echo (int) ( $i * 80 ); ?>ms">
					<a class="ma-category-card" href="<?php echo esc_url( get_term_link( $term ) ); ?>">
						<span class="ma-category-card__media">
							<?php
							if ( $thumb ) {
								echo wp_get_attachment_image( $thumb, 'woocommerce_thumbnail', false, array( 'sizes' => '(min-width: 1024px) 16vw, 40vw', 'alt' => '' ) );
							} else {
								echo wc_placeholder_img( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</span>
						<span class="ma-category-card__name"><?php echo esc_html( $term->name ); ?></span>
						<span class="ma-category-card__count">
							<?php
							/* translators: %d: number of pieces. */
							echo esc_html( sprintf( _n( '%d piece', '%d pieces', (int) $term->count, 'maison-aurelle' ), (int) $term->count ) );
							?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
