<?php
/**
 * Site header.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
$tarkey_shop = class_exists( 'WooCommerce' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.classList.add('js')</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'tarkey' ); ?></a>
<?php $tarkey_line = tarkey_announcement(); ?>
<?php if ( $tarkey_line ) : ?>
	<p class="announce"><?php echo esc_html( $tarkey_line ); ?></p>
<?php endif; ?>
<header class="top">
	<div class="wrap top-row">
		<div class="top-left">
			<button class="icon-btn top-menu" type="button" data-open="menu" aria-label="<?php esc_attr_e( 'Open menu', 'tarkey' ); ?>"><?php echo tarkey_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<?php if ( $tarkey_shop ) : ?>
				<button class="icon-btn" type="button" data-open="search" aria-label="<?php esc_attr_e( 'Search', 'tarkey' ); ?>"><?php echo tarkey_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<?php endif; ?>
		</div>
		<a class="top-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo tarkey_logo( get_bloginfo( 'name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<nav class="top-nav" aria-label="<?php esc_attr_e( 'Main', 'tarkey' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>
		<div class="top-tools">
			<?php if ( $tarkey_shop ) : ?>
				<button class="icon-btn top-search" type="button" data-open="search" aria-label="<?php esc_attr_e( 'Search', 'tarkey' ); ?>"><?php echo tarkey_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<a class="icon-btn top-account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'Your account', 'tarkey' ); ?>"><?php echo tarkey_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php if ( tarkey_page_url( 'wishlist' ) ) : ?>
					<a class="icon-btn top-saved" href="<?php echo esc_url( tarkey_page_url( 'wishlist' ) ); ?>" aria-label="<?php esc_attr_e( 'Wishlist', 'tarkey' ); ?>"><?php echo tarkey_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="count" data-love-count hidden></span></a>
				<?php endif; ?>
				<a class="icon-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open="cart" aria-label="<?php esc_attr_e( 'Your cart', 'tarkey' ); ?>"><?php echo tarkey_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="count" data-cart-count hidden></span></a>
			<?php endif; ?>
		</div>
	</div>
</header>
<main id="main" tabindex="-1">
