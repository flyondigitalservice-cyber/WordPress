<?php
/**
 * Site header.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f7f3ec">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'maison-aurelle' ); ?></a>

<?php get_template_part( 'template-parts/header/announcement' ); ?>

<header id="masthead" class="site-header" data-header>
	<div class="site-header__bar ma-container">
		<div class="site-header__start">
			<button class="ma-icon-btn site-header__menu-toggle" type="button" aria-controls="ma-mobile-menu" aria-expanded="false" data-open="mobile-menu">
				<?php maison_aurelle_the_icon( 'menu' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Open menu', 'maison-aurelle' ); ?></span>
			</button>
			<?php
			$appointment_label = (string) maison_aurelle_mod( 'header_cta_label' );
			if ( $appointment_label ) :
				?>
				<a class="site-header__appointment" href="<?php echo esc_url( maison_aurelle_url( 'header_cta_url', maison_aurelle_page_url( 'contact' ) ) ); ?>">
					<?php maison_aurelle_the_icon( 'calendar' ); ?><span><?php echo esc_html( $appointment_label ); ?></span>
				</a>
			<?php endif; ?>
		</div>

		<div class="site-branding">
			<?php get_template_part( 'template-parts/header/logo' ); ?>
		</div>

		<div class="site-header__end">
			<button class="ma-icon-btn" type="button" aria-controls="ma-search" aria-expanded="false" data-open="search">
				<?php maison_aurelle_the_icon( 'search' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Search', 'maison-aurelle' ); ?></span>
			</button>
			<?php if ( maison_aurelle_has_woocommerce() ) : ?>
				<a class="ma-icon-btn site-header__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<?php maison_aurelle_the_icon( 'user' ); ?>
					<span class="screen-reader-text"><?php echo esc_html( is_user_logged_in() ? __( 'My account', 'maison-aurelle' ) : __( 'Sign in', 'maison-aurelle' ) ); ?></span>
				</a>
				<a class="ma-icon-btn site-header__wishlist" href="<?php echo esc_url( maison_aurelle_page_url( 'wishlist' ) ); ?>">
					<?php maison_aurelle_the_icon( 'heart' ); ?>
					<span class="ma-wish-count" data-wish-count hidden></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Wishlist', 'maison-aurelle' ); ?></span>
				</a>
				<a class="ma-icon-btn site-header__bag" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-controls="ma-cart-drawer" data-open="cart">
					<?php maison_aurelle_the_icon( 'bag' ); ?>
					<?php $maison_aurelle_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
					<span class="ma-cart-count" data-count="<?php echo esc_attr( (string) $maison_aurelle_count ); ?>"><?php echo esc_html( (string) $maison_aurelle_count ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Shopping bag', 'maison-aurelle' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<nav class="site-nav" aria-label="<?php esc_attr_e( 'Primary', 'maison-aurelle' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location'  => 'primary',
				'container'       => false,
				'menu_class'      => 'site-nav__menu',
				'menu_id'         => 'primary-menu',
				'depth'           => 3,
				'walker'          => new Maison_Aurelle_Walker_Nav(),
				'fallback_cb'     => 'maison_aurelle_menu_fallback',
			)
		);
		?>
	</nav>
</header>

<?php
get_template_part( 'template-parts/header/search' );
get_template_part( 'template-parts/header/mobile-menu' );
if ( maison_aurelle_has_woocommerce() ) {
	get_template_part( 'template-parts/components/cart-drawer' );
}
?>
<div class="ma-overlay" data-overlay hidden></div>
