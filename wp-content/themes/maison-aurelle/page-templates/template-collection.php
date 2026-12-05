<?php
/**
 * Template Name: Product collection
 * Template Post Type: page
 *
 * A banner (featured image, title, intro) above full-width content — use it with
 * WooCommerce product blocks or the [products] shortcode (New Arrivals, Best Sellers…).
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="site-main ma-tpl-collection">
		<header class="ma-archive-hero<?php echo has_post_thumbnail() ? ' has-image' : ''; ?>">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ma-archive-hero__media"><?php the_post_thumbnail( 'maison-aurelle-hero', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) ); ?></div>
			<?php endif; ?>
			<div class="ma-archive-hero__text ma-container">
				<?php maison_aurelle_breadcrumbs(); ?>
				<?php the_title( '<h1 class="ma-page-title">', '</h1>' ); ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="ma-page-intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</header>
		<div class="entry-content ma-container ma-collection-content">
			<?php the_content(); ?>
		</div>
	</main>
	<?php
endwhile;
get_footer();
