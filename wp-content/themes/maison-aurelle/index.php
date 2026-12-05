<?php
/**
 * Main fallback template — also the Journal (posts page).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();

$maison_aurelle_title = is_home() && get_option( 'page_for_posts' ) ? get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'Journal', 'maison-aurelle' );
?>
<main id="primary" class="site-main">
	<header class="ma-page-header ma-container">
		<?php maison_aurelle_breadcrumbs(); ?>
		<p class="ma-eyebrow"><?php esc_html_e( 'Stories from the atelier', 'maison-aurelle' ); ?></p>
		<h1 class="ma-page-title"><?php echo esc_html( $maison_aurelle_title ); ?></h1>
	</header>

	<div class="ma-container">
		<?php if ( have_posts() ) : ?>
			<div class="ma-post-grid ma-post-grid--journal">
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
