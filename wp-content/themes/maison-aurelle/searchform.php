<?php
/**
 * Search form.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$maison_aurelle_id = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search-form ma-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $maison_aurelle_id ); ?>" class="screen-reader-text"><?php esc_html_e( 'Search for:', 'maison-aurelle' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $maison_aurelle_id ); ?>" class="search-field" placeholder="<?php esc_attr_e( 'Search…', 'maison-aurelle' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s">
	<button type="submit" class="search-submit ma-icon-btn"><?php maison_aurelle_the_icon( 'search' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Search', 'maison-aurelle' ); ?></span></button>
</form>
