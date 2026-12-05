<?php
/**
 * Mini-cart (drawer contents).
 *
 * Override of woocommerce/templates/cart/mini-cart.php.
 *
 * @package Maison_Aurelle
 * @version 10.0.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_mini_cart' );
?>

<?php if ( WC()->cart && ! WC()->cart->is_empty() ) : ?>

	<ul class="ma-mini-cart woocommerce-mini-cart cart_list product_list_widget">
		<?php
		do_action( 'woocommerce_before_mini_cart_contents' );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

			if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}

			$product_name      = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
			$thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
			$product_price     = apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key );
			$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
			$max_qty           = $_product->get_max_purchase_quantity();
			?>
			<li class="ma-mini-cart__item woocommerce-mini-cart-item <?php echo esc_attr( apply_filters( 'woocommerce_mini_cart_item_class', 'mini_cart_item', $cart_item, $cart_item_key ) ); ?>" data-key="<?php echo esc_attr( $cart_item_key ); ?>">
				<div class="ma-mini-cart__media">
					<?php if ( $product_permalink ) : ?>
						<a href="<?php echo esc_url( $product_permalink ); ?>" tabindex="-1" aria-hidden="true"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php else : ?>
						<?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
				</div>
				<div class="ma-mini-cart__info">
					<p class="ma-mini-cart__name">
						<?php if ( $product_permalink ) : ?>
							<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo wp_kses_post( $product_name ); ?></a>
						<?php else : ?>
							<?php echo wp_kses_post( $product_name ); ?>
						<?php endif; ?>
					</p>
					<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="ma-mini-cart__row">
						<?php if ( $_product->is_sold_individually() ) : ?>
							<span class="ma-mini-cart__qty-label"><?php esc_html_e( 'Qty 1', 'maison-aurelle' ); ?></span>
						<?php else : ?>
							<div class="ma-qty" data-qty>
								<button type="button" class="ma-qty__btn" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'maison-aurelle' ); ?>"><?php maison_aurelle_the_icon( 'minus' ); ?></button>
								<span class="ma-qty__value" aria-live="polite"><?php echo esc_html( (string) $cart_item['quantity'] ); ?></span>
								<button type="button" class="ma-qty__btn" data-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'maison-aurelle' ); ?>"<?php echo ( $max_qty > 0 && $cart_item['quantity'] >= $max_qty ) ? ' disabled' : ''; ?>><?php maison_aurelle_the_icon( 'plus' ); ?></button>
							</div>
						<?php endif; ?>
						<span class="ma-mini-cart__price"><?php echo wp_kses_post( $product_price ); ?></span>
					</div>
					<button type="button" class="ma-mini-cart__remove" data-remove aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Remove %s from your bag', 'maison-aurelle' ), wp_strip_all_tags( $product_name ) ) ); ?>"><?php esc_html_e( 'Remove', 'maison-aurelle' ); ?></button>
				</div>
			</li>
			<?php
		}

		do_action( 'woocommerce_mini_cart_contents' );
		?>
	</ul>

	<div class="ma-mini-cart__footer">
		<p class="woocommerce-mini-cart__total total">
			<?php do_action( 'woocommerce_widget_shopping_cart_total' ); ?>
		</p>
		<p class="ma-mini-cart__note"><?php maison_aurelle_the_icon( 'gift' ); ?><?php esc_html_e( 'Complimentary insured delivery and gift wrapping on every order.', 'maison-aurelle' ); ?></p>

		<?php do_action( 'woocommerce_widget_shopping_cart_before_buttons' ); ?>

		<p class="ma-mini-cart__buttons">
			<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="ma-btn ma-btn--dark ma-btn--block"><?php maison_aurelle_the_icon( 'lock' ); ?><?php esc_html_e( 'Secure checkout', 'maison-aurelle' ); ?></a>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="ma-btn ma-btn--outline ma-btn--block"><?php esc_html_e( 'View bag', 'maison-aurelle' ); ?></a>
		</p>

		<?php do_action( 'woocommerce_widget_shopping_cart_after_buttons' ); ?>
	</div>

<?php else : ?>

	<div class="ma-empty-state ma-empty-state--compact">
		<?php maison_aurelle_the_icon( 'bag' ); ?>
		<p class="woocommerce-mini-cart__empty-message"><?php esc_html_e( 'Your bag is empty.', 'maison-aurelle' ); ?></p>
		<a class="ma-btn ma-btn--dark" href="<?php echo esc_url( maison_aurelle_shop_url() ); ?>"><?php esc_html_e( 'Discover the collections', 'maison-aurelle' ); ?></a>
	</div>

<?php endif; ?>

<?php do_action( 'woocommerce_after_mini_cart' ); ?>
