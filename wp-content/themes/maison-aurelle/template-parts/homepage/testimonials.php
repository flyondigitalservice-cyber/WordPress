<?php
/**
 * Client testimonials.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'testimonials_enable' ) ) {
	return;
}

$quotes = array();
for ( $i = 1; $i <= 3; $i++ ) {
	[ $quote, $name ] = maison_aurelle_pair( "testimonial_{$i}" );
	if ( $quote ) {
		$quotes[] = array( $quote, $name );
	}
}
if ( ! $quotes ) {
	return;
}
?>
<section class="ma-section ma-testimonials" aria-labelledby="ma-testimonials-title">
	<div class="ma-container">
		<header class="ma-section-head ma-section-head--center">
			<div>
				<p class="ma-eyebrow"><?php esc_html_e( 'Client stories', 'maison-aurelle' ); ?></p>
				<h2 id="ma-testimonials-title" class="ma-section-title"><?php echo esc_html( (string) maison_aurelle_mod( 'testimonials_title' ) ); ?></h2>
			</div>
		</header>
		<div class="ma-testimonials__grid">
			<?php foreach ( $quotes as $i => [ $quote, $name ] ) : ?>
				<figure class="ma-testimonial" data-reveal style="--delay: <?php echo (int) ( $i * 120 ); ?>ms">
					<div class="ma-testimonial__stars" role="img" aria-label="<?php esc_attr_e( 'Rated 5 out of 5', 'maison-aurelle' ); ?>">★★★★★</div>
					<blockquote><p><?php echo esc_html( $quote ); ?></p></blockquote>
					<?php if ( $name ) : ?>
						<figcaption><?php echo esc_html( $name ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
