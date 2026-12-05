<?php
/**
 * Template Name: Contact
 * Template Post Type: page
 *
 * Page content (with the [maison_aurelle_contact] form) beside a details card.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="site-main ma-tpl-contact">
		<header class="ma-page-header ma-container">
			<?php maison_aurelle_breadcrumbs(); ?>
			<p class="ma-eyebrow"><?php esc_html_e( 'Client care', 'maison-aurelle' ); ?></p>
			<?php the_title( '<h1 class="ma-page-title">', '</h1>' ); ?>
			<?php if ( has_excerpt() ) : ?>
				<p class="ma-page-intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</header>
		<div class="ma-container ma-contact">
			<article <?php post_class( 'entry-content ma-prose ma-contact__main' ); ?>>
				<?php
				the_content();
				if ( ! has_shortcode( get_the_content(), 'maison_aurelle_contact' ) ) {
					echo do_shortcode( '[maison_aurelle_contact]' );
				}
				?>
			</article>
			<aside class="ma-contact__aside" aria-label="<?php esc_attr_e( 'Contact details', 'maison-aurelle' ); ?>">
				<div class="ma-contact__media">
					<?php
					if ( has_post_thumbnail() ) {
						the_post_thumbnail( 'maison-aurelle-portrait', array( 'sizes' => '(min-width: 900px) 35vw, 100vw' ) );
					} else {
						maison_aurelle_image( '', 'contact.webp', 'maison-aurelle-portrait' );
					}
					?>
				</div>
				<div class="ma-contact__card">
					<h2><?php esc_html_e( 'The Paris salon', 'maison-aurelle' ); ?></h2>
					<p><?php echo esc_html( (string) maison_aurelle_mod( 'footer_address' ) ); ?></p>
					<p><?php esc_html_e( 'Tuesday to Saturday, 10:00 – 19:00, by appointment.', 'maison-aurelle' ); ?></p>
					<ul>
						<?php if ( maison_aurelle_mod( 'footer_phone' ) ) : ?>
							<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) maison_aurelle_mod( 'footer_phone' ) ) ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'footer_phone' ) ); ?></a></li>
						<?php endif; ?>
						<?php if ( maison_aurelle_mod( 'footer_email' ) ) : ?>
							<li><a href="mailto:<?php echo esc_attr( antispambot( (string) maison_aurelle_mod( 'footer_email' ) ) ); ?>"><?php echo esc_html( antispambot( (string) maison_aurelle_mod( 'footer_email' ) ) ); ?></a></li>
						<?php endif; ?>
					</ul>
					<p class="ma-contact__note"><?php esc_html_e( 'Virtual appointments are available worldwide — our jewellers will present pieces to you by video.', 'maison-aurelle' ); ?></p>
				</div>
			</aside>
		</div>
	</main>
	<?php
endwhile;
get_footer();
