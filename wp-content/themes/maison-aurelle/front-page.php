<?php
/**
 * Front page: editorial homepage built from Customizer-driven sections.
 *
 * Content added to the static front page in the block editor appears after the
 * brand statement, so the homepage can also be extended with blocks.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();

$maison_aurelle_sections = apply_filters(
	'maison_aurelle_homepage_sections',
	array( 'hero', 'statement', 'page-content', 'collections', 'bestsellers', 'categories', 'new-arrivals', 'editorial', 'craftsmanship', 'signature', 'gifting', 'testimonials', 'gallery', 'newsletter' )
);
?>
<main id="primary" class="site-main ma-home">
	<?php
	foreach ( $maison_aurelle_sections as $maison_aurelle_section ) {
		get_template_part( 'template-parts/homepage/' . sanitize_key( $maison_aurelle_section ) );
	}
	?>
</main>
<?php
get_footer();
