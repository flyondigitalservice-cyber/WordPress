<?php
/**
 * 404 template.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main ma-404">
	<div class="ma-container ma-404__inner">
		<p class="ma-eyebrow"><?php esc_html_e( 'Error 404', 'maison-aurelle' ); ?></p>
		<h1 class="ma-page-title"><?php esc_html_e( 'This page has slipped away', 'maison-aurelle' ); ?></h1>
		<p class="ma-page-intro"><?php esc_html_e( 'The page you were looking for may have moved or no longer exists. Try a search, or return to the collections.', 'maison-aurelle' ); ?></p>
		<div class="ma-page-search"><?php get_search_form(); ?></div>
		<p class="ma-404__actions">
			<a class="ma-btn ma-btn--dark" href="<?php echo esc_url( maison_aurelle_shop_url() ); ?>"><?php esc_html_e( 'Discover the collections', 'maison-aurelle' ); ?></a>
			<a class="ma-btn ma-btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the homepage', 'maison-aurelle' ); ?></a>
		</p>
	</div>
</main>
<?php
get_footer();
