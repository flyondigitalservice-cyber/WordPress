<?php
/**
 * Single post.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'wrap page-pad' ); ?>>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<?php the_post_thumbnail( 'large' ); ?>
		<div class="prose"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
