<?php
/**
 * Site footer.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

$maison_aurelle_menus = array(
	'footer-shop'    => __( 'Shop', 'maison-aurelle' ),
	'footer-maison'  => __( 'The Maison', 'maison-aurelle' ),
	'footer-service' => __( 'Client care', 'maison-aurelle' ),
);
?>

<?php
// The homepage has its own large newsletter section; elsewhere a slim band sits above the footer.
if ( ! ( is_front_page() && maison_aurelle_mod( 'newsletter_enable' ) ) && maison_aurelle_mod( 'newsletter_enable' ) ) :
	?>
	<section class="ma-footer-newsletter" aria-labelledby="ma-footer-nl-title">
		<div class="ma-container ma-footer-newsletter__inner">
			<div>
				<h2 id="ma-footer-nl-title" class="ma-footer-newsletter__title"><?php echo esc_html( (string) maison_aurelle_mod( 'newsletter_title' ) ); ?></h2>
				<p><?php echo esc_html( (string) maison_aurelle_mod( 'newsletter_text' ) ); ?></p>
			</div>
			<?php maison_aurelle_newsletter_form( 'footer' ); ?>
		</div>
	</section>
<?php endif; ?>

<footer class="site-footer">
	<div class="ma-container site-footer__grid">
		<div class="site-footer__brand">
			<?php get_template_part( 'template-parts/header/logo' ); ?>
			<p><?php echo esc_html( (string) maison_aurelle_mod( 'footer_about' ) ); ?></p>
			<address>
				<?php if ( maison_aurelle_mod( 'footer_address' ) ) : ?>
					<span><?php echo esc_html( (string) maison_aurelle_mod( 'footer_address' ) ); ?></span>
				<?php endif; ?>
				<?php if ( maison_aurelle_mod( 'footer_phone' ) ) : ?>
					<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) maison_aurelle_mod( 'footer_phone' ) ) ); ?>"><?php echo esc_html( (string) maison_aurelle_mod( 'footer_phone' ) ); ?></a>
				<?php endif; ?>
				<?php if ( maison_aurelle_mod( 'footer_email' ) ) : ?>
					<a href="mailto:<?php echo esc_attr( antispambot( (string) maison_aurelle_mod( 'footer_email' ) ) ); ?>"><?php echo esc_html( antispambot( (string) maison_aurelle_mod( 'footer_email' ) ) ); ?></a>
				<?php endif; ?>
			</address>
			<?php maison_aurelle_social_links(); ?>
		</div>

		<?php foreach ( $maison_aurelle_menus as $location => $title ) : ?>
			<?php if ( has_nav_menu( $location ) ) : ?>
				<nav class="site-footer__col" aria-label="<?php echo esc_attr( $title ); ?>">
					<h2 class="site-footer__title"><?php echo esc_html( $title ); ?></h2>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => $location,
							'container'      => false,
							'depth'          => 1,
							'menu_class'     => 'site-footer__menu',
						)
					);
					?>
				</nav>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>

	<div class="site-footer__bottom">
		<div class="ma-container site-footer__bottom-inner">
			<p class="site-footer__copy">
				<?php
				$maison_aurelle_copy = (string) maison_aurelle_mod( 'footer_copyright' );
				echo esc_html( $maison_aurelle_copy ? $maison_aurelle_copy : '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) . '. ' . __( 'All rights reserved.', 'maison-aurelle' ) );
				?>
			</p>
			<?php
			if ( has_nav_menu( 'legal' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'legal',
						'container'      => 'nav',
						'container_aria_label' => __( 'Legal', 'maison-aurelle' ),
						'depth'          => 1,
						'menu_class'     => 'site-footer__legal',
					)
				);
			} elseif ( get_privacy_policy_url() ) {
				the_privacy_policy_link( '<p class="site-footer__legal">', '</p>' );
			}
			?>
			<p class="site-footer__secure"><?php maison_aurelle_the_icon( 'lock' ); ?><?php esc_html_e( 'Secure payments · Insured delivery', 'maison-aurelle' ); ?></p>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
