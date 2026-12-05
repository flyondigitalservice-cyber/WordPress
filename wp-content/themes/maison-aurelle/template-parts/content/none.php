<?php
/**
 * No results.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ma-empty-state">
	<h2><?php esc_html_e( 'Nothing found', 'maison-aurelle' ); ?></h2>
	<p><?php esc_html_e( 'Try a different search, or explore the collections.', 'maison-aurelle' ); ?></p>
	<?php get_search_form(); ?>
</div>
