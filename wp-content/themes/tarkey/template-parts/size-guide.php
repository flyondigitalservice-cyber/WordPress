<?php
/**
 * Size guide dialog on product pages. The table itself is the editable Size guide page.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
$tarkey_page = get_page_by_path( 'size-guide' );
if ( ! $tarkey_page || 'publish' !== $tarkey_page->post_status ) {
	return;
}
?>
<dialog class="drawer drawer-wide" id="drawer-size" aria-label="<?php esc_attr_e( 'Size guide', 'tarkey' ); ?>">
	<div class="drawer-head">
		<h2><?php echo esc_html( get_the_title( $tarkey_page ) ); ?></h2>
		<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close size guide', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<div class="prose drawer-prose"><?php echo wp_kses_post( do_blocks( $tarkey_page->post_content ) ); ?></div>
</dialog>
