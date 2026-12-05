<?php
/**
 * Template Name: Editorial — Craftsmanship
 * Template Post Type: page
 *
 * Dark cinematic hero with numbered process steps below.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="site-main ma-tpl-craft">
		<section class="ma-cover-hero">
			<div class="ma-cover-hero__media">
				<?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail( 'maison-aurelle-hero', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) );
				} else {
					maison_aurelle_image( '', 'craft-hero.webp', 'maison-aurelle-hero', array( 'loading' => 'eager' ) );
				}
				?>
			</div>
			<div class="ma-cover-hero__text ma-container">
				<p class="ma-eyebrow"><?php esc_html_e( 'Savoir-faire', 'maison-aurelle' ); ?></p>
				<?php the_title( '<h1 class="ma-page-title">', '</h1>' ); ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="ma-page-intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</section>
		<div class="ma-container"><?php maison_aurelle_breadcrumbs(); ?></div>
		<article <?php post_class( 'entry-content ma-prose ma-prose--editorial ma-container ma-container--narrow' ); ?>>
			<?php the_content(); ?>
		</article>
	</main>
	<?php
endwhile;
get_footer();
