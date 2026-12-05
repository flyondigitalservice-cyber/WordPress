<?php
/**
 * Search results (non-product searches; product searches use the shop archive).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main">
	<header class="ma-page-header ma-container">
		<?php maison_aurelle_breadcrumbs(); ?>
		<p class="ma-eyebrow"><?php esc_html_e( 'Search', 'maison-aurelle' ); ?></p>
		<h1 class="ma-page-title">
			<?php
			/* translators: %s: search query. */
			printf( esc_html__( 'Results for “%s”', 'maison-aurelle' ), esc_html( get_search_query() ) );
			?>
		</h1>
		<div class="ma-page-search"><?php get_search_form(); ?></div>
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
