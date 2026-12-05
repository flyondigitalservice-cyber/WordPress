<?php
/**
 * Instagram-style gallery (curated images from the Customizer).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'gallery_enable' ) ) {
	return;
}
$profile = (string) maison_aurelle_mod( 'gallery_url' );
if ( ! $profile ) {
	$profile = (string) maison_aurelle_mod( 'social_instagram' );
}
?>
<section class="ma-section ma-gallery" aria-labelledby="ma-gallery-title">
	<div class="ma-container">
		<header class="ma-section-head ma-section-head--center">
			<div>
				<p class="ma-eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'gallery_handle' ) ); ?></p>
				<h2 id="ma-gallery-title" class="ma-section-title"><?php echo esc_html( (string) maison_aurelle_mod( 'gallery_title' ) ); ?></h2>
			</div>
		</header>
	</div>
	<ul class="ma-gallery__grid" role="list">
		<?php for ( $i = 1; $i <= 6; $i++ ) : ?>
			<li class="ma-gallery__item" data-reveal style="--delay: <?php echo (int) ( $i * 60 ); ?>ms">
				<?php if ( $profile ) : ?>
					<a href="<?php echo esc_url( $profile ); ?>" target="_blank" rel="noopener">
						<?php maison_aurelle_image( "gallery_image_{$i}", "gallery-{$i}.webp", 'maison-aurelle-square', array( 'sizes' => '(min-width: 900px) 17vw, 50vw' ) ); ?>
						<span class="ma-gallery__icon"><?php maison_aurelle_the_icon( 'instagram', __( 'View on Instagram', 'maison-aurelle' ) ); ?></span>
					</a>
				<?php else : ?>
					<?php maison_aurelle_image( "gallery_image_{$i}", "gallery-{$i}.webp", 'maison-aurelle-square', array( 'sizes' => '(min-width: 900px) 17vw, 50vw' ) ); ?>
				<?php endif; ?>
			</li>
		<?php endfor; ?>
	</ul>
</section>
