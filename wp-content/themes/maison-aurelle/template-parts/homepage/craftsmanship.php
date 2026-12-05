<?php
/**
 * Craftsmanship & heritage story.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'craft_enable' ) ) {
	return;
}
?>
<section class="ma-section ma-craft" aria-labelledby="ma-craft-title">
	<div class="ma-craft__inner">
		<div class="ma-craft__media" data-reveal>
			<?php maison_aurelle_image( 'craft_image', 'craftsmanship.webp', 'maison-aurelle-portrait', array( 'sizes' => '(min-width: 1024px) 50vw, 100vw' ) ); ?>
		</div>
		<div class="ma-craft__text" data-reveal style="--delay:120ms">
			<p class="ma-eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'craft_eyebrow' ) ); ?></p>
			<h2 id="ma-craft-title" class="ma-display"><?php echo esc_html( (string) maison_aurelle_mod( 'craft_title' ) ); ?></h2>
			<p><?php echo esc_html( (string) maison_aurelle_mod( 'craft_text' ) ); ?></p>
			<dl class="ma-stats">
				<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
					<?php [ $value, $label ] = maison_aurelle_pair( "craft_stat_{$i}" ); ?>
					<?php if ( $value ) : ?>
						<div class="ma-stats__item">
							<dt><?php echo esc_html( $value ); ?></dt>
							<dd><?php echo esc_html( $label ); ?></dd>
						</div>
					<?php endif; ?>
				<?php endfor; ?>
			</dl>
			<?php if ( maison_aurelle_mod( 'craft_cta_label' ) ) : ?>
				<a class="ma-btn ma-btn--outline" href="<?php echo esc_url( maison_aurelle_url( 'craft_cta_url', maison_aurelle_page_url( 'craftsmanship' ) ) ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'craft_cta_label' ) ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
