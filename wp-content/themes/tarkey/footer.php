<?php
/**
 * Site footer, drawers and dialogs.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
$tarkey_wa = function_exists( 'tarkey_whatsapp_url' ) ? tarkey_whatsapp_url( __( 'Hi Tarkey, I have a question.', 'tarkey' ) ) : '';
?>
</main>
<footer class="foot">
	<?php /* The checkout keeps only the ways to reach the shop: nothing there leads away from the order. */ ?>
	<?php $tarkey_paying = function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page(); ?>
	<div class="wrap foot-grid">
		<div class="foot-brand">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo tarkey_logo( get_bloginfo( 'name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<p><?php esc_html_e( 'Shirts and jeans from Mumbai.', 'tarkey' ); ?></p>
		</div>
		<?php if ( ! $tarkey_paying ) : ?>
		<details class="foot-fold" open>
			<summary><h2><?php esc_html_e( 'Shop', 'tarkey' ); ?></h2></summary>
			<nav aria-label="<?php esc_attr_e( 'Shop', 'tarkey' ); ?>">
				<?php wp_nav_menu( array( 'theme_location' => 'footer_shop', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
			</nav>
		</details>
		<details class="foot-fold" open>
			<summary><h2><?php esc_html_e( 'Help', 'tarkey' ); ?></h2></summary>
			<nav aria-label="<?php esc_attr_e( 'Help', 'tarkey' ); ?>">
				<?php wp_nav_menu( array( 'theme_location' => 'footer_help', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
			</nav>
		</details>
		<?php endif; ?>
		<div>
			<h2><?php esc_html_e( 'Talk to us', 'tarkey' ); ?></h2>
			<ul class="foot-contact">
				<?php if ( tarkey_setting( 'phone' ) ) : ?>
					<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', tarkey_setting( 'phone' ) ) ); ?>"><?php echo esc_html( tarkey_setting( 'phone' ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( $tarkey_wa ) : ?>
					<li><a href="<?php echo esc_url( $tarkey_wa ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'tarkey' ); ?></a></li>
				<?php endif; ?>
				<?php if ( tarkey_setting( 'instagram' ) ) : ?>
					<li><a href="<?php echo esc_url( tarkey_setting( 'instagram' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Instagram', 'tarkey' ); ?></a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
	<div class="wrap foot-end">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
		<p><?php esc_html_e( 'Tarkey is a registered trademark.', 'tarkey' ); ?></p>
	</div>
</footer>

<dialog class="drawer drawer-left" id="drawer-menu" aria-label="<?php esc_attr_e( 'Menu', 'tarkey' ); ?>">
	<div class="drawer-head">
		<?php echo tarkey_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close menu', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<nav class="menu-big" aria-label="<?php esc_attr_e( 'Menu', 'tarkey' ); ?>">
		<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
	</nav>
	<nav class="menu-small" aria-label="<?php esc_attr_e( 'Help', 'tarkey' ); ?>">
		<?php wp_nav_menu( array( 'theme_location' => 'footer_help', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
	</nav>
</dialog>

<?php if ( class_exists( 'WooCommerce' ) ) : ?>
	<dialog class="drawer" id="drawer-cart" aria-label="<?php esc_attr_e( 'Your cart', 'tarkey' ); ?>">
		<div data-cart-body aria-live="polite"><p class="drawer-wait"><?php esc_html_e( 'Opening your cart', 'tarkey' ); ?></p></div>
	</dialog>
	<dialog class="search-panel" id="drawer-search" aria-label="<?php esc_attr_e( 'Search', 'tarkey' ); ?>">
		<form class="wrap search-form" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="sr" for="site-search"><?php esc_html_e( 'Search shirts and jeans', 'tarkey' ); ?></label>
			<input id="site-search" type="search" name="s" autocomplete="off" placeholder="<?php esc_attr_e( 'Try olive, check or jeans', 'tarkey' ); ?>">
			<input type="hidden" name="post_type" value="product">
			<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close search', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</form>
		<div class="wrap search-results" data-search-results aria-live="polite"></div>
	</dialog>
	<?php get_template_part( 'template-parts/shop-sheet' ); ?>
	<?php if ( tarkey_has_tabs() ) : ?>
		<?php get_template_part( 'template-parts/tabs' ); ?>
	<?php endif; ?>
	<div class="toast" data-toast role="status" aria-live="polite"></div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
