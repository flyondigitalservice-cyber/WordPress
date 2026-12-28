<?php
/**
 * Cash on delivery orders: the customer confirms with one tap, which opens WhatsApp with the message ready.
 *
 * The site cannot read WhatsApp. It records the tap; the message itself arrives on the shop's phone.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether an order is paid in cash and still open, so a confirmation is worth asking for.
 */
function tarkey_wants_confirmation( $order ) {
	return $order instanceof WC_Order && 'cod' === $order->get_payment_method() && $order->has_status( array( 'pending', 'on-hold', 'processing' ) );
}

/**
 * Order total as plain text.
 */
function tarkey_order_total( $order ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Record the customer's tap, or the shop's own confirmation once the message has arrived. Each counts once.
 */
function tarkey_mark_confirmed( $order, $by_shop = false ) {
	if ( $order->get_meta( '_tarkey_confirmed_by' ) || ( ! $by_shop && $order->get_meta( '_tarkey_confirmed' ) ) ) {
		return;
	}
	$order->update_meta_data( '_tarkey_confirmed', time() );
	if ( $by_shop ) {
		$order->update_meta_data( '_tarkey_confirmed_by', 'shop' );
	}
	$order->save();
	$order->add_order_note( $by_shop ? __( 'Marked as confirmed on WhatsApp.', 'tarkey-store' ) : __( 'The customer tapped Confirm on WhatsApp. Check that the message has arrived.', 'tarkey-store' ), 0, $by_shop );
}

/**
 * The confirm panel on the order received page.
 */
function tarkey_confirm_panel( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! tarkey_wants_confirmation( $order ) || ! tarkey_whatsapp_url() ) {
		return;
	}
	$done = (bool) $order->get_meta( '_tarkey_confirmed' );
	?>
	<div class="confirm<?php echo $done ? ' is-done' : ''; ?>" data-confirm>
		<div class="confirm-ask">
			<h2><?php esc_html_e( 'One last step: confirm on WhatsApp', 'tarkey-store' ); ?></h2>
			<p><?php esc_html_e( 'Send us the ready message, so we know the order is real and can pack it.', 'tarkey-store' ); ?></p>
		</div>
		<div class="confirm-done" role="status">
			<h2><?php esc_html_e( 'Thank you for confirming', 'tarkey-store' ); ?></h2>
			<p><?php esc_html_e( 'Make sure the message was sent in WhatsApp. If not, open it again.', 'tarkey-store' ); ?></p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank">
			<input type="hidden" name="action" value="tarkey_confirm">
			<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
			<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
			<button class="tk-btn" type="submit"><span class="confirm-ask"><?php esc_html_e( 'Confirm on WhatsApp', 'tarkey-store' ); ?></span><span class="confirm-done"><?php esc_html_e( 'Open WhatsApp again', 'tarkey-store' ); ?></span></button>
		</form>
	</div>
	<?php
}
add_action( 'woocommerce_thankyou_cod', 'tarkey_confirm_panel', 5 );

/**
 * Record the tap and go to WhatsApp. The order key, known only to the customer, stands in for a nonce.
 */
function tarkey_handle_confirm() {
	// phpcs:disable WordPress.Security.NonceVerification
	$order = wc_get_order( isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0 );
	$key   = isset( $_POST['order_key'] ) ? wc_clean( wp_unslash( $_POST['order_key'] ) ) : '';
	// phpcs:enable
	if ( ! $order instanceof WC_Order || ! is_string( $key ) || ! hash_equals( $order->get_order_key(), $key ) || ! tarkey_wants_confirmation( $order ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	tarkey_mark_confirmed( $order );
	$items = array();
	foreach ( $order->get_items() as $item ) {
		$items[] = $item->get_quantity() . ' x ' . $item->get_name();
	}
	/* translators: 1: order number, 2: items, 3: total, 4: name, 5: PIN code */
	$text = sprintf( __( "Yes, please send my cash on delivery order %1\$s.\n\n%2\$s\nTotal: %3\$s\nName: %4\$s\nPIN code: %5\$s", 'tarkey-store' ), $order->get_order_number(), implode( "\n", $items ), tarkey_order_total( $order ), $order->get_formatted_billing_full_name(), $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode() );
	/* Not wp_redirect(), which drops the line breaks. The address is wa.me, the shop's own number and an encoded message. */
	header( 'Location: ' . tarkey_whatsapp_url( $text ), true, 303 );
	exit;
}
add_action( 'admin_post_tarkey_confirm', 'tarkey_handle_confirm' );
add_action( 'admin_post_nopriv_tarkey_confirm', 'tarkey_handle_confirm' );

/* Order emails: ask for the confirmation, and once the order is complete say where to exchange a size. */
add_action(
	'woocommerce_email_before_order_table',
	static function ( $order, $to_shop, $plain, $email = null ) {
		$kind     = $email ? $email->id : '';
		$exchange = get_page_by_path( 'exchange' );
		if ( in_array( $kind, array( 'customer_processing_order', 'customer_on_hold_order' ), true ) && tarkey_wants_confirmation( $order ) && tarkey_whatsapp_url() && ! $order->get_meta( '_tarkey_confirmed' ) ) {
			$text = __( 'If you have not done it yet, please confirm this order on WhatsApp so we can pack it.', 'tarkey-store' );
			$link = array( $order->get_checkout_order_received_url(), __( 'Confirm my order', 'tarkey-store' ) );
		} elseif ( 'customer_completed_order' === $kind && $exchange && 'publish' === $exchange->post_status ) {
			$text = __( 'Wrong size? Ask for an exchange on our website.', 'tarkey-store' );
			$link = array( add_query_arg( 'tk_order', $order->get_order_number(), get_permalink( $exchange ) ), __( 'Exchange a size', 'tarkey-store' ) );
		} else {
			return;
		}
		if ( $plain ) {
			echo esc_html( $text ) . "\n" . esc_html( $link[1] ) . ': ' . esc_url_raw( $link[0] ) . "\n\n";
		} else {
			printf( '<p>%s<br><a href="%s">%s</a></p>', esc_html( $text ), esc_url( $link[0] ), esc_html( $link[1] ) );
		}
	},
	10,
	4
);

/* ---------- Orders in the dashboard ---------- */

/**
 * Where one order stands, with a link to ask the customer when nothing has come back.
 */
function tarkey_confirm_state( $order ) {
	$time = (int) $order->get_meta( '_tarkey_confirmed' );
	if ( $time ) {
		return '<strong>' . ( $order->get_meta( '_tarkey_confirmed_by' ) ? esc_html__( 'Confirmed', 'tarkey-store' ) : esc_html__( 'Customer tapped confirm', 'tarkey-store' ) ) . '</strong><br>' . esc_html( wp_date( 'j M, g:i a', $time ) );
	}
	if ( ! tarkey_wants_confirmation( $order ) ) {
		return '&ndash;';
	}
	$mobile = tarkey_indian_mobile( $order->get_billing_phone() );
	$out    = esc_html__( 'Not confirmed', 'tarkey-store' );
	if ( $mobile ) {
		/* translators: 1: first name, 2: shop, 3: order number, 4: total */
		$text = sprintf( __( 'Hello %1$s, %2$s here about your cash on delivery order %3$s for %4$s. Please reply YES and we will send it.', 'tarkey-store' ), $order->get_billing_first_name(), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $order->get_order_number(), tarkey_order_total( $order ) );
		$out .= '<br><a href="' . esc_url( 'https://wa.me/91' . $mobile . '?text=' . rawurlencode( $text ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Ask on WhatsApp', 'tarkey-store' ) . '</a>';
	}
	return $out;
}

/* The orders list exists twice in WooCommerce: its own order tables, and the older posts list. */
foreach ( array( 'woocommerce_page_wc-orders', 'edit-shop_order' ) as $tarkey_screen ) {
	add_filter(
		"manage_{$tarkey_screen}_columns",
		static function ( $columns ) {
			$out = array();
			foreach ( $columns as $key => $label ) {
				$out[ $key ] = $label;
				if ( 'order_status' === $key ) {
					$out['tarkey_confirm'] = __( 'WhatsApp', 'tarkey-store' );
				}
			}
			return $out;
		},
		20
	);
}
unset( $tarkey_screen );
foreach ( array( 'manage_woocommerce_page_wc-orders_custom_column', 'manage_shop_order_posts_custom_column' ) as $tarkey_hook ) {
	add_action(
		$tarkey_hook,
		static function ( $column, $order ) {
			$order = 'tarkey_confirm' === $column ? wc_get_order( $order ) : null;
			if ( $order ) {
				echo tarkey_confirm_state( $order ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is built.
			}
		},
		10,
		2
	);
}
unset( $tarkey_hook );

add_action(
	'woocommerce_admin_order_data_after_billing_address',
	static function ( $order ) {
		if ( tarkey_wants_confirmation( $order ) || $order->get_meta( '_tarkey_confirmed' ) ) {
			echo '<p><strong>' . esc_html__( 'WhatsApp confirmation', 'tarkey-store' ) . ':</strong> ' . tarkey_confirm_state( $order ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is built.
		}
	}
);

add_filter(
	'woocommerce_order_actions',
	static function ( $actions, $order = null ) {
		if ( tarkey_wants_confirmation( $order ) && ! $order->get_meta( '_tarkey_confirmed_by' ) ) {
			$actions['tarkey_confirm'] = __( 'Mark as confirmed on WhatsApp', 'tarkey-store' );
		}
		return $actions;
	},
	10,
	2
);
add_action(
	'woocommerce_order_action_tarkey_confirm',
	static fn( $order ) => tarkey_mark_confirmed( $order, true )
);
