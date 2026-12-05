<?php
/**
 * Homepage hero — full-bleed editorial campaign.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$cta_url  = maison_aurelle_url( 'hero_cta_url', maison_aurelle_term_url( 'lumiere', array( 'pa_collection', 'product_cat' ) ) );
$cta2_url = maison_aurelle_url( 'hero_cta2_url', maison_aurelle_term_url( 'engagement-rings' ) );
?>
<section class="ma-hero" aria-labelledby="ma-hero-title">
	<div class="ma-hero__media">
		<picture>
			<?php
			$mobile_id = absint( maison_aurelle_mod( 'hero_image_mobile' ) );
			$mobile    = $mobile_id ? wp_get_attachment_image_url( $mobile_id, 'large' ) : '';
			if ( ! $mobile ) {
				$demo   = maison_aurelle_demo_attachment( 'hero-mobile.webp' );
				$mobile = $demo ? wp_get_attachment_image_url( $demo, 'large' ) : MAISON_AURELLE_URI . '/assets/images/editorial/hero-mobile.webp';
			}
			?>
			<source media="(max-width: 767px)" srcset="<?php echo esc_url( (string) $mobile ); ?>">
			<?php
			maison_aurelle_image(
				'hero_image',
				'hero.webp',
				'maison-aurelle-hero',
				array(
					'alt'           => '',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'sizes'         => '100vw',
					'class'         => 'ma-hero__img',
				)
			);
			?>
		</picture>
	</div>
	<div class="ma-hero__content ma-container">
		<div class="ma-hero__text">
			<?php if ( maison_aurelle_mod( 'hero_eyebrow' ) ) : ?>
				<p class="ma-eyebrow ma-hero__eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'hero_eyebrow' ) ); ?></p>
			<?php endif; ?>
			<h1 id="ma-hero-title" class="ma-hero__title"><?php echo esc_html( (string) maison_aurelle_mod( 'hero_title' ) ); ?></h1>
			<?php if ( maison_aurelle_mod( 'hero_text' ) ) : ?>
				<p class="ma-hero__lead"><?php echo esc_html( (string) maison_aurelle_mod( 'hero_text' ) ); ?></p>
			<?php endif; ?>
			<div class="ma-hero__actions">
				<?php if ( maison_aurelle_mod( 'hero_cta_label' ) ) : ?>
					<a class="ma-btn ma-btn--light" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'hero_cta_label' ) ); ?></a>
				<?php endif; ?>
				<?php if ( maison_aurelle_mod( 'hero_cta2_label' ) ) : ?>
					<a class="ma-link-arrow ma-link-arrow--light" href="<?php echo esc_url( $cta2_url ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'hero_cta2_label' ) ); ?><?php maison_aurelle_the_icon( 'arrow' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<a class="ma-hero__scroll" href="#ma-statement" aria-label="<?php esc_attr_e( 'Scroll to content', 'maison-aurelle' ); ?>"><span></span></a>
</section>
