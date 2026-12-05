<?php
/**
 * New arrivals — editorial image beside a 2×2 product grid.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_has_woocommerce() || ! maison_aurelle_mod( 'new_enable' ) ) {
	return;
}
$link = maison_aurelle_page_url( 'new-arrivals' );
?>
<section class="ma-section ma-new" aria-labelledby="ma-new-title">
	<div class="ma-container ma-new__grid">
		<div class="ma-new__intro" data-reveal>
			<div class="ma-new__media">
				<?php maison_aurelle_image( 'new_image', 'new-arrivals.webp', 'maison-aurelle-portrait', array( 'sizes' => '(min-width: 1024px) 40vw, 100vw' ) ); ?>
			</div>
			<div class="ma-new__text">
				<p class="ma-eyebrow"><?php esc_html_e( 'Just arrived', 'maison-aurelle' ); ?></p>
				<h2 id="ma-new-title" class="ma-section-title"><?php echo esc_html( (string) maison_aurelle_mod( 'new_title' ) ); ?></h2>
				<p><?php echo esc_html( (string) maison_aurelle_mod( 'new_text' ) ); ?></p>
				<a class="ma-btn ma-btn--outline" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Shop new arrivals', 'maison-aurelle' ); ?></a>
			</div>
		</div>
		<div class="ma-new__products">
			<?php
			maison_aurelle_product_loop(
				array(
					'limit'   => 4,
					'orderby' => 'date',
					'order'   => 'DESC',
				),
				'ma-new__loop',
				2
			);
			?>
		</div>
	</div>
</section>
