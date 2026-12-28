<?php
/**
 * Every category with a picture, two taps away from any page on a phone.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
if ( ! tarkey_has_tabs() ) {
	return;
}
$tarkey_tiles = tarkey_shop_tiles();
if ( array_filter( $tarkey_tiles ) ) {
	_prime_post_caches( array_filter( array_values( $tarkey_tiles ) ), false );
}
$tarkey_help = array_filter(
	array(
		__( 'Track your order', 'tarkey' ) => tarkey_page_url( 'track-order' ),
		__( 'Exchange a size', 'tarkey' )  => tarkey_page_url( 'exchange' ),
		__( 'Size guide', 'tarkey' )       => tarkey_page_url( 'size-guide' ),
		__( 'Your account', 'tarkey' )     => wc_get_page_permalink( 'myaccount' ),
	)
);
?>
<dialog class="rise" id="drawer-shop" aria-label="<?php esc_attr_e( 'Shop by category', 'tarkey' ); ?>">
	<div class="drawer-head">
		<h2><?php esc_html_e( 'Shop', 'tarkey' ); ?></h2>
		<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<ul class="aisle">
		<?php foreach ( $tarkey_tiles as $tarkey_term_id => $tarkey_photo_id ) : ?>
			<?php
			$tarkey_term = get_term( $tarkey_term_id, 'product_cat' );
			if ( ! $tarkey_term || is_wp_error( $tarkey_term ) ) {
				continue;
			}
			?>
			<li><a href="<?php echo esc_url( get_term_link( $tarkey_term ) ); ?>"><?php echo wp_get_attachment_image( $tarkey_photo_id, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?><span><?php echo esc_html( get_term_meta( $tarkey_term->term_id, 'tarkey_short', true ) ?: $tarkey_term->name ); ?></span></a></li>
		<?php endforeach; ?>
	</ul>
	<div class="aisle-all">
		<a class="btn" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'All shirts', 'tarkey' ); ?></a>
		<a class="btn btn-line" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Everything', 'tarkey' ); ?></a>
	</div>
	<ul class="aisle-help">
		<?php foreach ( $tarkey_help as $tarkey_label => $tarkey_link ) : ?>
			<li><a class="link" href="<?php echo esc_url( $tarkey_link ); ?>"><?php echo esc_html( $tarkey_label ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</dialog>
