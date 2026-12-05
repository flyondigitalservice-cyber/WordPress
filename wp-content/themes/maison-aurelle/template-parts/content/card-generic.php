<?php
/**
 * Generic search result card (pages and other post types).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;
?>
<article <?php post_class( 'ma-post-card ma-post-card--generic' ); ?>>
	<div class="ma-post-card__body">
		<p class="ma-eyebrow"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ?? '' ); ?></p>
		<h3 class="ma-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="ma-post-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
	</div>
</article>
