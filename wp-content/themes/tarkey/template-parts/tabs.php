<?php
/**
 * Phone navigation at the bottom of the screen, where a thumb reaches it.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
$tarkey_chat  = function_exists( 'tarkey_whatsapp_url' ) ? tarkey_whatsapp_url( __( 'Hi Tarkey, I have a question.', 'tarkey' ) ) : '';
$tarkey_saved = tarkey_page_url( 'wishlist' );
?>
<nav class="tabs" aria-label="<?php esc_attr_e( 'Quick links', 'tarkey' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php echo is_front_page() ? 'aria-current="page"' : ''; ?>><?php echo tarkey_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Home', 'tarkey' ); ?></a>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" data-open="shop" <?php echo is_shop() || is_product_taxonomy() ? 'aria-current="true"' : ''; ?>><?php echo tarkey_icon( 'rail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Shop', 'tarkey' ); ?></a>
	<button type="button" data-open="search"><?php echo tarkey_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Search', 'tarkey' ); ?></button>
	<?php if ( $tarkey_saved ) : ?>
		<a href="<?php echo esc_url( $tarkey_saved ); ?>" <?php echo is_page( 'wishlist' ) ? 'aria-current="page"' : ''; ?>><?php echo tarkey_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Saved', 'tarkey' ); ?><span class="count" data-love-count hidden></span></a>
	<?php endif; ?>
	<?php if ( $tarkey_chat ) : ?>
		<a href="<?php echo esc_url( $tarkey_chat ); ?>" target="_blank" rel="noopener"><?php echo tarkey_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Chat', 'tarkey' ); ?><span class="sr"> <?php esc_html_e( 'on WhatsApp', 'tarkey' ); ?></span></a>
	<?php endif; ?>
</nav>
