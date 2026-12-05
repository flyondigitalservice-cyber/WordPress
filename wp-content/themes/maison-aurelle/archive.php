<?php
/**
 * Archive template (categories, tags, authors, dates).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main">
	<header class="ma-page-header ma-container">
		<?php maison_aurelle_breadcrumbs(); ?>
		<p class="ma-eyebrow"><?php esc_html_e( 'Journal', 'maison-aurelle' ); ?></p>
		<h1 class="ma-page-title"><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>
		<?php the_archive_description( '<div class="ma-page-intro">', '</div>' ); ?>
	</header>

	<div class="ma-container">
		<?php if ( have_posts() ) : ?>
			<div class="ma-post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					maison_aurelle_post_card();
				endwhile;
				?>
			</div>
			<?php maison_aurelle_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content/none' ); ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
