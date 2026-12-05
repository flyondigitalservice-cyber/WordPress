<?php
/**
 * Editorial lifestyle — two overlapping images and a short story.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'editorial_enable' ) ) {
	return;
}
?>
<section class="ma-section ma-editorial" aria-labelledby="ma-editorial-title">
	<div class="ma-container ma-editorial__grid">
		<figure class="ma-editorial__img ma-editorial__img--large" data-reveal>
			<?php maison_aurelle_image( 'editorial_image_1', 'editorial-1.webp', 'maison-aurelle-portrait', array( 'sizes' => '(min-width: 1024px) 45vw, 100vw' ) ); ?>
		</figure>
		<figure class="ma-editorial__img ma-editorial__img--small" data-reveal style="--delay:160ms">
			<?php maison_aurelle_image( 'editorial_image_2', 'editorial-2.webp', 'maison-aurelle-portrait', array( 'sizes' => '(min-width: 1024px) 25vw, 60vw' ) ); ?>
		</figure>
		<div class="ma-editorial__text" data-reveal style="--delay:240ms">
			<p class="ma-eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'editorial_eyebrow' ) ); ?></p>
			<h2 id="ma-editorial-title" class="ma-display"><?php echo esc_html( (string) maison_aurelle_mod( 'editorial_title' ) ); ?></h2>
			<p><?php echo esc_html( (string) maison_aurelle_mod( 'editorial_text' ) ); ?></p>
			<?php if ( maison_aurelle_mod( 'editorial_cta_label' ) ) : ?>
				<a class="ma-link-arrow" href="<?php echo esc_url( maison_aurelle_url( 'editorial_cta_url', maison_aurelle_term_url( 'necklaces' ) ) ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'editorial_cta_label' ) ); ?><?php maison_aurelle_the_icon( 'arrow' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
