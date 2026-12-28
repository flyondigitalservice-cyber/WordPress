<?php
/**
 * Bag drawer contents. Also rendered by the plugin's cart endpoints.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
$tarkey_cart = WC()->cart;
$tarkey_free = function_exists( 'tarkey_free_delivery_minimum' ) ? tarkey_free_delivery_minimum() : 0;
$tarkey_sum  = (float) $tarkey_cart->get_displayed_subtotal() - (float) $tarkey_cart->get_discount_total();
$tarkey_left = max( 0, $tarkey_free - $tarkey_sum );
?>
<div class="drawer-head">
	<h2><?php esc_html_e( 'Your cart', 'tarkey' ); ?></h2>
	<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close cart', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
</div>
<?php if ( $tarkey_cart->is_empty() ) : ?>
	<div class="bag-empty">
		<p><?php esc_html_e( 'Nothing in here yet.', 'tarkey' ); ?></p>
		<a class="btn" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'Shop shirts', 'tarkey' ); ?></a>
		<a class="link" href="<?php echo esc_url( tarkey_category_url( 'jeans' ) ); ?>"><?php esc_html_e( 'Shop jeans', 'tarkey' ); ?></a>
	</div>
	<?php
	return;
endif;
?>
<?php if ( $tarkey_free > 0 ) : ?>
	<div class="bag-free">
		<p>
			<?php
			echo $tarkey_left > 0
				/* translators: %s: amount */
				? esc_html( sprintf( __( 'Add %s more for free delivery', 'tarkey' ), wp_strip_all_tags( wc_price( $tarkey_left ) ) ) )
				: esc_html__( 'Delivery is free on this order', 'tarkey' );
			?>
		</p>
		<span class="bag-bar" style="--p:<?php echo esc_attr( round( min( 1, $tarkey_sum / $tarkey_free ), 3 ) ); ?>"></span>
	</div>
<?php endif; ?>
<ul class="bag-lines">
	<?php foreach ( $tarkey_cart->get_cart() as $tarkey_key => $tarkey_item ) : ?>
		<?php
		$tarkey_product = $tarkey_item['data'];
		if ( ! $tarkey_product || ! $tarkey_product->exists() || $tarkey_item['quantity'] < 1 ) {
			continue;
		}
		$tarkey_parent = $tarkey_item['product_id'];
		$tarkey_name   = get_the_title( $tarkey_parent );
		$tarkey_size   = $tarkey_product->get_attribute( 'pa_size' );
		?>
		<li class="bag-line">
			<a href="<?php echo esc_url( get_permalink( $tarkey_parent ) ); ?>" tabindex="-1" aria-hidden="true"><?php echo wp_get_attachment_image( get_post_thumbnail_id( $tarkey_parent ), 'woocommerce_thumbnail', false, array( 'alt' => '' ) ); ?></a>
			<div class="bag-what">
				<a href="<?php echo esc_url( get_permalink( $tarkey_parent ) ); ?>"><?php echo esc_html( $tarkey_name ); ?></a>
				<?php if ( $tarkey_size ) : ?>
					<p><?php /* translators: %s: size */ echo esc_html( sprintf( __( 'Size %s', 'tarkey' ), $tarkey_size ) ); ?></p>
				<?php endif; ?>
				<div class="stepper">
					<button type="button" data-qty="<?php echo esc_attr( $tarkey_key ); ?>" data-to="<?php echo esc_attr( $tarkey_item['quantity'] - 1 ); ?>" aria-label="<?php esc_attr_e( 'One less', 'tarkey' ); ?>"><?php echo tarkey_icon( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<span><?php echo esc_html( $tarkey_item['quantity'] ); ?></span>
					<button type="button" data-qty="<?php echo esc_attr( $tarkey_key ); ?>" data-to="<?php echo esc_attr( $tarkey_item['quantity'] + 1 ); ?>" aria-label="<?php esc_attr_e( 'One more', 'tarkey' ); ?>"><?php echo tarkey_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
			</div>
			<div class="bag-cost">
				<span><?php echo $tarkey_cart->get_product_subtotal( $tarkey_product, $tarkey_item['quantity'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<button class="link" type="button" data-qty="<?php echo esc_attr( $tarkey_key ); ?>" data-to="0"><?php esc_html_e( 'Remove', 'tarkey' ); ?></button>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
<?php
$tarkey_more = array_slice( array_diff( $tarkey_cart->get_cross_sells(), array_column( $tarkey_cart->get_cart(), 'product_id' ) ), 0, 2 );
tarkey_prime_cards( $tarkey_more );
$tarkey_more = array_filter( array_map( 'wc_get_product', $tarkey_more ), static fn( $item ) => $item && $item->is_visible() && $item->is_in_stock() );
?>
<?php if ( $tarkey_more ) : ?>
	<section class="bag-more">
		<h3><?php esc_html_e( 'Wear it with', 'tarkey' ); ?></h3>
		<ul>
			<?php foreach ( $tarkey_more as $tarkey_item ) : ?>
				<li>
					<a href="<?php echo esc_url( $tarkey_item->get_permalink() ); ?>"><?php echo $tarkey_item->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><strong><?php echo esc_html( $tarkey_item->get_name() ); ?></strong><?php echo $tarkey_item->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></a>
					<?php $tarkey_fits = tarkey_size_options( $tarkey_item ); ?>
					<?php if ( $tarkey_fits ) : ?>
						<button class="link" type="button" data-sizes aria-expanded="false"><?php esc_html_e( 'Add', 'tarkey' ); ?><span class="sr"> <?php echo esc_html( $tarkey_item->get_name() ); ?></span></button>
						<div class="card-sizes" role="group" aria-label="<?php esc_attr_e( 'Add a size to your cart', 'tarkey' ); ?>">
							<?php foreach ( $tarkey_fits as $tarkey_fit ) : ?>
								<button type="button" data-add="<?php echo esc_attr( $tarkey_item->get_id() ); ?>" data-variation="<?php echo esc_attr( $tarkey_fit['id'] ); ?>" <?php disabled( ! $tarkey_fit['stock'] ); ?>><?php echo esc_html( $tarkey_fit['name'] ); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>
<div class="bag-end">
	<p class="bag-total"><span><?php esc_html_e( 'Subtotal', 'tarkey' ); ?></span><strong><?php echo $tarkey_cart->get_cart_subtotal(); // phpcs:ignore WordPress.Security.EscapeOutput ?></strong></p>
	<a class="btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Go to checkout', 'tarkey' ); ?></a>
	<a class="link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart and add a coupon', 'tarkey' ); ?></a>
</div>
