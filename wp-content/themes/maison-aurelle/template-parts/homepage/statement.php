<?php
/**
 * Brand statement.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( ! maison_aurelle_mod( 'statement_enable' ) ) {
	echo '<span id="ma-statement"></span>';
	return;
}
?>
<section class="ma-statement" id="ma-statement" aria-label="<?php esc_attr_e( 'About Maison Aurelle', 'maison-aurelle' ); ?>">
	<div class="ma-container ma-container--narrow" data-reveal>
		<svg class="ma-statement__mark" aria-hidden="true" width="44" height="44" viewBox="0 0 44 44" fill="none" stroke="currentColor" stroke-width="1"><path d="M22 3 39 22 22 41 5 22z"/><path d="M5 22h34M22 3v38"/></svg>
		<p class="ma-eyebrow"><?php echo esc_html( (string) maison_aurelle_mod( 'statement_eyebrow' ) ); ?></p>
		<p class="ma-statement__text"><?php echo esc_html( (string) maison_aurelle_mod( 'statement_text' ) ); ?></p>
		<?php if ( maison_aurelle_mod( 'statement_link' ) ) : ?>
			<a class="ma-link-arrow" href="<?php echo esc_url( maison_aurelle_url( 'statement_url', maison_aurelle_page_url( 'about' ) ) ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'statement_link' ) ); ?><?php maison_aurelle_the_icon( 'arrow' ); ?></a>
		<?php endif; ?>
	</div>
</section>
