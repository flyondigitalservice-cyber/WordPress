<?php
/**
 * Template Name: FAQ
 * Template Post Type: page
 *
 * Accordion content (core Details blocks) with a help card.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="site-main ma-tpl-faq">
		<header class="ma-page-header ma-container">
			<?php maison_aurelle_breadcrumbs(); ?>
			<p class="ma-eyebrow"><?php esc_html_e( 'Client care', 'maison-aurelle' ); ?></p>
			<?php the_title( '<h1 class="ma-page-title">', '</h1>' ); ?>
			<?php if ( has_excerpt() ) : ?>
				<p class="ma-page-intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</header>
		<div class="ma-container ma-faq-layout">
			<article <?php post_class( 'entry-content ma-prose ma-faq-content' ); ?>>
				<?php the_content(); ?>
			</article>
			<aside class="ma-help-card">
				<?php maison_aurelle_the_icon( 'diamond' ); ?>
				<h2><?php esc_html_e( 'Still have a question?', 'maison-aurelle' ); ?></h2>
				<p><?php esc_html_e( 'Our client care team replies within one working day, and our jewellers are available by appointment.', 'maison-aurelle' ); ?></p>
				<a class="ma-btn ma-btn--dark" href="<?php echo esc_url( maison_aurelle_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact us', 'maison-aurelle' ); ?></a>
			</aside>
		</div>
	</main>
	<?php
endwhile;
get_footer();
