<?php
/**
 * Exchange form: order number and mobile number, then the item and the size wanted instead.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		add_shortcode( 'tarkey_exchange', 'tarkey_exchange_form' );
	}
);

/**
 * Reasons a customer can pick.
 */
function tarkey_exchange_reasons() {
	return array(
		'small'   => __( 'Too small', 'tarkey-store' ),
		'big'     => __( 'Too big', 'tarkey-store' ),
		'wrong'   => __( 'You sent the wrong item', 'tarkey-store' ),
		'damaged' => __( 'It is damaged', 'tarkey-store' ),
		'other'   => __( 'Something else', 'tarkey-store' ),
	);
}

/**
 * The posted order, once the mobile number on it matches. Otherwise null, with the reason kept for the page.
 */
function tarkey_exchange_order() {
	static $order = false;
	if ( false !== $order ) {
		return $order;
	}
	$order = null;
	// phpcs:disable WordPress.Security.NonceVerification -- The order number and mobile number together are the check.
	if ( ! isset( $_POST['tk_exchange'] ) ) {
		return $order;
	}
	$number = isset( $_POST['tk_order'] ) && is_string( $_POST['tk_order'] ) ? absint( preg_replace( '/\D/', '', wp_unslash( $_POST['tk_order'] ) ) ) : 0;
	$phone  = isset( $_POST['tk_mobile'] ) && is_string( $_POST['tk_mobile'] ) ? tarkey_indian_mobile( wp_unslash( $_POST['tk_mobile'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// phpcs:enable
	if ( tarkey_hourly_count( 'lookup' ) >= 10 ) {
		tarkey_form_problem( 'exchange', __( 'Too many tries in one hour. Please try again later or message us on WhatsApp.', 'tarkey-store' ) );
		return $order;
	}
	$found = $number ? wc_get_order( $number ) : null;
	if ( ! $phone || ! $found instanceof WC_Order || tarkey_indian_mobile( $found->get_billing_phone() ) !== $phone ) {
		tarkey_hourly_count( 'lookup', true );
		tarkey_form_problem( 'exchange', __( 'No order matches that number and mobile. Check the order number in your confirmation email, and use the mobile number you gave at checkout.', 'tarkey-store' ) );
		return $order;
	}
	if ( ! $found->has_status( array( 'processing', 'completed' ) ) ) {
		tarkey_form_problem( 'exchange', __( 'This order cannot be exchanged here. Message us on WhatsApp and we will help.', 'tarkey-store' ) );
		return $order;
	}
	$order = $found;
	return $order;
}

/**
 * Items of an order that come in more than one size: name, pieces, size bought, other sizes.
 */
function tarkey_exchange_items( $order ) {
	$items = array();
	foreach ( $order->get_items() as $id => $item ) {
		$product  = wc_get_product( $item->get_product_id() );
		$quantity = $item->get_quantity() + $order->get_qty_refunded_for_item( $id );
		if ( ! $product || ! $product->is_type( 'variable' ) || $quantity < 1 ) {
			continue;
		}
		$sizes = array_column( tarkey_sizes_of( $product ), null, 'id' );
		$had   = $item->get_variation_id();
		$other = array_diff_key( $sizes, array( $had => 1 ) );
		if ( $other ) {
			$items[ $id ] = array( 'product' => $product, 'name' => $product->get_name(), 'quantity' => $quantity, 'size' => $sizes[ $had ]['name'] ?? '', 'other' => $other );
		}
	}
	return $items;
}

add_action(
	'template_redirect',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification -- The order number and mobile number together are the check.
		if ( ! isset( $_POST['tk_exchange'] ) || ! is_page() ) {
			return;
		}
		nocache_headers();
		if ( 'send' !== $_POST['tk_exchange'] || ! tarkey_exchange_order() ) {
			return;
		}
		$order   = tarkey_exchange_order();
		$reasons = tarkey_exchange_reasons();
		$why     = isset( $_POST['tk_why'] ) && is_string( $_POST['tk_why'] ) ? sanitize_key( $_POST['tk_why'] ) : '';
		$to      = isset( $_POST['tk_to'] ) && is_array( $_POST['tk_to'] ) ? array_map( 'absint', $_POST['tk_to'] ) : array();
		$count   = isset( $_POST['tk_count'] ) && is_array( $_POST['tk_count'] ) ? array_map( 'absint', $_POST['tk_count'] ) : array();
		$more    = isset( $_POST['tk_more'] ) && is_string( $_POST['tk_more'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['tk_more'] ) ), 0, 1000 ) : '';
		// phpcs:enable
		$lines = array();
		foreach ( tarkey_exchange_items( $order ) as $id => $item ) {
			$size = $item['other'][ $to[ $id ] ?? 0 ] ?? null;
			if ( $size && $size['stock'] ) {
				/* translators: 1: pieces, 2: product, 3: size sent, 4: size wanted */
				$lines[] = sprintf( __( '%1$d x %2$s: %3$s to %4$s', 'tarkey-store' ), min( $item['quantity'], max( 1, $count[ $id ] ?? 1 ) ), $item['name'], $item['size'], $size['name'] );
			}
		}
		if ( ! $lines || ! isset( $reasons[ $why ] ) ) {
			tarkey_form_problem( 'exchange', $lines ? __( 'Not sent. Tell us what is wrong with it.', 'tarkey-store' ) : __( 'Not sent. Pick the size you want for at least one item.', 'tarkey-store' ) );
			return;
		}
		if ( tarkey_hourly_count( 'enq' ) >= 6 ) {
			tarkey_form_problem( 'exchange', tarkey_wait_message() );
			return;
		}
		tarkey_hourly_count( 'enq', true );
		$done = $order->get_date_completed();
		$name = $order->get_formatted_billing_full_name();
		$id   = tarkey_save_enquiry(
			/* translators: 1: order number, 2: customer */
			sprintf( __( 'Exchange: order %1$s, %2$s', 'tarkey-store' ), $order->get_order_number(), $name ),
			array_merge(
				$lines,
				array( __( 'Reason', 'tarkey-store' ) . ': ' . $reasons[ $why ] ),
				$more ? array( __( 'Message', 'tarkey-store' ) . ': ' . $more ) : array(),
				array(
					'',
					__( 'Name', 'tarkey-store' ) . ': ' . $name,
					__( 'Mobile number', 'tarkey-store' ) . ': ' . $order->get_billing_phone(),
					__( 'Ordered', 'tarkey-store' ) . ': ' . wc_format_datetime( $order->get_date_created() ),
					__( 'Marked completed', 'tarkey-store' ) . ': ' . ( $done ? wc_format_datetime( $done ) : __( 'not yet', 'tarkey-store' ) ),
					__( 'Order', 'tarkey-store' ) . ': ' . $order->get_edit_order_url(),
				)
			),
			$order->get_billing_email(),
			array( '_tarkey_exchange' => array( 'order' => $order->get_order_number(), 'lines' => $lines ) )
		);
		if ( ! $id ) {
			tarkey_form_problem( 'exchange', __( 'Your request could not be saved. Please send it again.', 'tarkey-store' ) );
			return;
		}
		$order->add_order_note( __( 'Exchange asked for', 'tarkey-store' ) . ': ' . implode( '; ', $lines ) . '. ' . $reasons[ $why ] . '.' );
		wp_safe_redirect( tarkey_receipt_url( get_queried_object_id(), $id ) . '#exchange' );
		exit;
	}
);

/**
 * [tarkey_exchange]
 */
function tarkey_exchange_form() {
	$sent = tarkey_receipt( 'exchange' );
	ob_start();
	echo '<div class="exchange" id="exchange">';
	if ( $sent ) {
		/* translators: %s: order number */
		$url = tarkey_whatsapp_url( sprintf( __( 'Exchange for order %s', 'tarkey-store' ), $sent['order'] ) . "\n" . implode( "\n", $sent['lines'] ) );
		?>
		<div class="receipt">
			<h2><?php esc_html_e( 'We have your exchange request', 'tarkey-store' ); ?></h2>
			<ul class="receipt-lines">
				<?php foreach ( $sent['lines'] as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><?php /* translators: %s: order number */ echo esc_html( sprintf( __( 'It is saved with order %s. We will message you on the mobile number from your order and tell you how to send the item back.', 'tarkey-store' ), $sent['order'] ) ); ?></p>
			<?php if ( $url ) : ?>
				<p><a class="tk-btn" href="<?php echo esc_attr( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Message us about it', 'tarkey-store' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
		echo '</div>';
		return ob_get_clean();
	}
	$order = tarkey_exchange_order();
	$items = $order ? tarkey_exchange_items( $order ) : array();
	if ( $order && ! $items ) {
		tarkey_form_problem( 'exchange', __( 'Nothing in this order comes in another size. Message us on WhatsApp and we will help.', 'tarkey-store' ) );
	}
	tarkey_form_note( tarkey_form_problem( 'exchange' ) );
	// phpcs:disable WordPress.Security.NonceVerification
	$number = isset( $_REQUEST['tk_order'] ) && is_string( $_REQUEST['tk_order'] ) ? preg_replace( '/\D/', '', wp_unslash( $_REQUEST['tk_order'] ) ) : '';
	$mobile = isset( $_POST['tk_mobile'] ) && is_string( $_POST['tk_mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['tk_mobile'] ) ) : '';
	$more   = isset( $_POST['tk_more'] ) && is_string( $_POST['tk_more'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tk_more'] ) ) : '';
	$why    = isset( $_POST['tk_why'] ) && is_string( $_POST['tk_why'] ) ? sanitize_key( $_POST['tk_why'] ) : '';
	$to     = isset( $_POST['tk_to'] ) && is_array( $_POST['tk_to'] ) ? array_map( 'absint', $_POST['tk_to'] ) : array();
	$count  = isset( $_POST['tk_count'] ) && is_array( $_POST['tk_count'] ) ? array_map( 'absint', $_POST['tk_count'] ) : array();
	// phpcs:enable
	$action = get_permalink() . '#exchange';
	if ( ! $items ) :
		?>
		<form class="tk-form" method="post" action="<?php echo esc_url( $action ); ?>">
			<input type="hidden" name="tk_exchange" value="find">
			<?php
			tarkey_form_field( 'tk_order', array( __( 'Order number', 'tarkey-store' ), 'text', true, 'off' ), $number );
			tarkey_form_field( 'tk_mobile', array( __( 'Mobile number on the order', 'tarkey-store' ), 'tel', true, 'tel' ), $mobile );
			?>
			<button class="tk-btn" type="submit"><?php esc_html_e( 'Find my order', 'tarkey-store' ); ?></button>
		</form>
		<?php
	else :
		?>
		<form class="exchange-form" method="post" action="<?php echo esc_url( $action ); ?>">
			<input type="hidden" name="tk_exchange" value="send">
			<input type="hidden" name="tk_order" value="<?php echo esc_attr( $number ); ?>">
			<input type="hidden" name="tk_mobile" value="<?php echo esc_attr( $mobile ); ?>">
			<h2><?php /* translators: %s: order number */ echo esc_html( sprintf( __( 'Order %s', 'tarkey-store' ), $order->get_order_number() ) ); ?></h2>
			<ul class="exchange-items">
				<?php foreach ( $items as $id => $item ) : ?>
					<li>
						<?php echo $item['product']->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div>
							<strong><?php echo esc_html( $item['name'] ); ?></strong>
							<span><?php /* translators: %s: size */ echo esc_html( sprintf( __( 'You have size %s', 'tarkey-store' ), $item['size'] ) ); ?></span>
						</div>
						<?php if ( $item['quantity'] > 1 ) : ?>
							<p class="tk-field">
								<label for="tk-count-<?php echo esc_attr( (string) $id ); ?>"><?php esc_html_e( 'How many', 'tarkey-store' ); ?></label>
								<input id="tk-count-<?php echo esc_attr( (string) $id ); ?>" type="number" name="tk_count[<?php echo esc_attr( (string) $id ); ?>]" min="1" max="<?php echo esc_attr( (string) $item['quantity'] ); ?>" value="<?php echo esc_attr( (string) ( $count[ $id ] ?? 1 ) ); ?>">
							</p>
						<?php endif; ?>
						<p class="tk-field">
							<label for="tk-to-<?php echo esc_attr( (string) $id ); ?>"><?php esc_html_e( 'Size you want', 'tarkey-store' ); ?></label>
							<select id="tk-to-<?php echo esc_attr( (string) $id ); ?>" name="tk_to[<?php echo esc_attr( (string) $id ); ?>]">
								<option value=""><?php esc_html_e( 'Keep this one', 'tarkey-store' ); ?></option>
								<?php foreach ( $item['other'] as $size ) : ?>
									<option value="<?php echo esc_attr( (string) $size['id'] ); ?>" <?php selected( $size['id'], $to[ $id ] ?? 0 ); ?> <?php disabled( ! $size['stock'] ); ?>><?php echo esc_html( $size['name'] . ( $size['stock'] ? '' : ', ' . __( 'sold out', 'tarkey-store' ) ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="tk-form">
				<p class="tk-field tk-field-message">
					<label for="tk-why"><?php esc_html_e( 'What is wrong with it?', 'tarkey-store' ); ?></label>
					<select id="tk-why" name="tk_why" required>
						<option value=""><?php esc_html_e( 'Choose a reason', 'tarkey-store' ); ?></option>
						<?php foreach ( tarkey_exchange_reasons() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $why ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php tarkey_form_field( 'tk_more', array( __( 'Anything else, such as another colour?', 'tarkey-store' ), 'textarea', false, 'off' ), $more ); ?>
				<button class="tk-btn" type="submit"><?php esc_html_e( 'Ask for the exchange', 'tarkey-store' ); ?></button>
			</div>
		</form>
		<?php
	endif;
	echo '</div>';
	return ob_get_clean();
}
