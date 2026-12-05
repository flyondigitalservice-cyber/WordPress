<?php
/**
 * Signature collection showcase — dark section with campaign image and products.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'signature_enable' ) ) {
	return;
}

$slug = sanitize_title( (string) maison_aurelle_mod( 'signature_term' ) );
$url  = maison_aurelle_term_url( $slug, array( 'pa_collection', 'product_cat', 'product_tag' ) );
?>
<section class="ma-signature" aria-labelledby="ma-signature-title">
	<div class="ma-signature__hero">
		<div class="ma-signature__media">
			<?php maison_aurelle_image( 'signature_image', 'signature.webp', 'maison-aurelle-hero', array( 'sizes' => '100vw' ) ); ?>
		</div>
		<div class="ma-signature__text ma-container" data-reveal>
			<p class="ma-eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'signature_eyebrow' ) ); ?></p>
			<h2 id="ma-signature-title" class="ma-display"><?php echo esc_html( (string) maison_aurelle_mod( 'signature_title' ) ); ?></h2>
			<p><?php echo esc_html( (string) maison_aurelle_mod( 'signature_text' ) ); ?></p>
			<?php if ( maison_aurelle_mod( 'signature_cta_label' ) ) : ?>
				<a class="ma-btn ma-btn--light" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'signature_cta_label' ) ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php
	if ( maison_aurelle_has_woocommerce() && $slug ) {
		$query = array( 'limit' => 4 );
		foreach ( array( 'pa_collection', 'product_cat', 'product_tag' ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) && term_exists( $slug, $taxonomy ) ) {
				$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => $taxonomy,
						'field'    => 'slug',
						'terms'    => $slug,
					),
				);
				break;
			}
		}
		if ( isset( $query['tax_query'] ) ) {
			echo '<div class="ma-container ma-signature__products">';
			maison_aurelle_product_loop( $query, 'ma-signature__loop' );
			echo '</div>';
		}
	}
	?>
</section>
