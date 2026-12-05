<?php
/**
 * Template Name: Editorial — About
 * Template Post Type: page
 *
 * Full-bleed portrait hero followed by wide editorial content.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="site-main ma-tpl-about">
		<section class="ma-split-hero">
			<div class="ma-split-hero__text">
				<?php maison_aurelle_breadcrumbs(); ?>
				<p class="ma-eyebrow"><?php esc_html_e( 'The Maison', 'maison-aurelle' ); ?></p>
				<?php the_title( '<h1 class="ma-page-title">', '</h1>' ); ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="ma-page-intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
			<div class="ma-split-hero__media">
				<?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail( 'maison-aurelle-portrait', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 900px) 50vw, 100vw' ) );
				} else {
					maison_aurelle_image( '', 'about-hero.webp', 'maison-aurelle-portrait', array( 'loading' => 'eager' ) );
				}
				?>
			</div>
		</section>
		<article <?php post_class( 'entry-content ma-prose ma-prose--editorial ma-container ma-container--narrow' ); ?>>
			<?php the_content(); ?>
		</article>
	</main>
	<?php
endwhile;
get_footer();
