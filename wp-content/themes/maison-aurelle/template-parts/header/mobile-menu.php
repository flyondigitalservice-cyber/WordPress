<?php
/**
 * Off-canvas mobile navigation.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;
?>
<dialog class="ma-drawer ma-drawer--left ma-mobile-menu" id="ma-mobile-menu" aria-label="<?php esc_attr_e( 'Menu', 'maison-aurelle' ); ?>">
	<div class="ma-drawer__head">
		<span class="ma-drawer__title"><?php esc_html_e( 'Menu', 'maison-aurelle' ); ?></span>
		<button type="button" class="ma-icon-btn" data-close>
			<?php maison_aurelle_the_icon( 'close' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close menu', 'maison-aurelle' ); ?></span>
		</button>
	</div>
	<nav class="ma-drawer__body" aria-label="<?php esc_attr_e( 'Mobile', 'maison-aurelle' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'ma-mobile-nav',
				'menu_id'        => 'mobile-menu',
				'depth'          => 3,
				'fallback_cb'    => 'maison_aurelle_menu_fallback',
			)
		);
		?>
		<ul class="ma-mobile-utility">
			<?php if ( maison_aurelle_has_woocommerce() ) : ?>
				<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php maison_aurelle_the_icon( 'user' ); ?><?php echo esc_html( is_user_logged_in() ? __( 'My account', 'maison-aurelle' ) : __( 'Sign in / Register', 'maison-aurelle' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( maison_aurelle_page_url( 'wishlist' ) ); ?>"><?php maison_aurelle_the_icon( 'heart' ); ?><?php esc_html_e( 'Wishlist', 'maison-aurelle' ); ?></a></li>
			<?php endif; ?>
			<li><a href="<?php echo esc_url( maison_aurelle_url( 'header_cta_url', maison_aurelle_page_url( 'contact' ) ) ); ?>"><?php maison_aurelle_the_icon( 'calendar' ); ?><?php echo esc_html( (string) maison_aurelle_mod( 'header_cta_label' ) ); ?></a></li>
		</ul>
	</nav>
</dialog>
