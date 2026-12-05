<?php
/**
 * Mini-cart drawer. The body is refreshed through WooCommerce cart fragments.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

if ( is_cart() || is_checkout() ) {
	return; // The full cart/checkout is already on screen.
}
?>
<dialog class="ma-drawer ma-drawer--right ma-cart-drawer" id="ma-cart-drawer" aria-label="<?php esc_attr_e( 'Shopping bag', 'maison-aurelle' ); ?>">
	<div class="ma-drawer__head">
		<span class="ma-drawer__title"><?php esc_html_e( 'Your bag', 'maison-aurelle' ); ?> <span class="ma-cart-count" data-count="<?php echo esc_attr( (string) WC()->cart->get_cart_contents_count() ); ?>"><?php echo esc_html( (string) WC()->cart->get_cart_contents_count() ); ?></span></span>
		<button type="button" class="ma-icon-btn" data-close>
			<?php maison_aurelle_the_icon( 'close' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close bag', 'maison-aurelle' ); ?></span>
		</button>
	</div>
	<div class="ma-drawer__notice" data-cart-notice role="status" aria-live="polite"></div>
	<?php maison_aurelle_cart_drawer_body(); ?>
</dialog>
