<?php
/**
 * Fallback: posts, archives and search.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page-pad">
	<h1 class="page-title"><?php echo esc_html( is_search() ? __( 'Search results', 'tarkey' ) : ( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : get_bloginfo( 'name' ) ) ); ?></h1>
	<?php if ( have_posts() ) : ?>
		<ul class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php the_excerpt(); ?></li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing here yet.', 'tarkey' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
