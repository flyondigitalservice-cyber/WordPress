<?php
/**
 * Homepage newsletter.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'newsletter_enable' ) ) {
	return;
}
?>
<section class="ma-newsletter" aria-labelledby="ma-newsletter-title">
	<div class="ma-container ma-container--narrow" data-reveal>
		<p class="ma-eyebrow"><?php esc_html_e( 'The Aurelle letters', 'maison-aurelle' ); ?></p>
		<h2 id="ma-newsletter-title" class="ma-display"><?php echo esc_html( (string) maison_aurelle_mod( 'newsletter_title' ) ); ?></h2>
		<p><?php echo esc_html( (string) maison_aurelle_mod( 'newsletter_text' ) ); ?></p>
		<?php maison_aurelle_newsletter_form( 'footer' ); ?>
	</div>
</section>
