<?php
/**
 * Wholesale order sheet: pieces by colour and size, a running count against the minimum, saved and ready to send on WhatsApp.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sizes a product is sold in, in shelf order: id, name, stock. A product without sizes gives one entry.
 */
function tarkey_sizes_of( $product ) {
	if ( ! $product->is_type( 'variable' ) ) {
		return array( array( 'id' => $product->get_id(), 'name' => __( 'Pieces', 'tarkey-store' ), 'rank' => 0, 'stock' => $product->is_in_stock() ) );
	}
	$sizes = array();
	foreach ( $product->get_children() as $id ) {
		$variation = wc_get_product( $id );
		if ( $variation && 'publish' === $variation->get_status() ) {
			$sizes[] = array( 'id' => $id, 'name' => wc_get_formatted_variation( $variation, true, false ), 'rank' => $variation->get_menu_order(), 'stock' => $variation->is_in_stock() );
		}
	}
	usort( $sizes, static fn( $a, $b ) => $a['rank'] <=> $b['rank'] );
	return $sizes;
}

/**
 * The whole catalogue as order sheet blocks, one per category: name, size columns, rows.
 */
function tarkey_sheet_groups() {
	static $groups = null;
	if ( null !== $groups ) {
		return $groups;
	}
	$groups = array();
	$all    = array( 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true );
	$ids    = get_posts( array( 'post_type' => 'product', 'orderby' => 'ID', 'order' => 'ASC' ) + $all );
	if ( ! $ids ) {
		return $groups;
	}
	/* Load everything in a few queries instead of a few per size. */
	_prime_post_caches( array_merge( $ids, get_posts( array( 'post_type' => 'product_variation', 'post_parent__in' => $ids ) + $all ) ), true, true );
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		$terms   = get_the_terms( $id, 'product_cat' );
		if ( ! $product || ! $terms || is_wp_error( $terms ) || ! in_array( $product->get_type(), array( 'simple', 'variable' ), true ) ) {
			continue;
		}
		$inner = array_values( array_filter( $terms, static fn( $term ) => $term->parent ) );
		$term  = $inner ? $inner[0] : $terms[0];
		$sizes = tarkey_sizes_of( $product );
		if ( ! $sizes ) {
			continue;
		}
		if ( ! isset( $groups[ $term->term_id ] ) ) {
			$groups[ $term->term_id ] = array( 'name' => $term->name, 'rank' => (int) get_term_meta( $term->term_id, 'order', true ), 'sizes' => array(), 'rows' => array() );
		}
		foreach ( $sizes as $size ) {
			$groups[ $term->term_id ]['sizes'][ $size['name'] ] = $size['rank'];
		}
		$groups[ $term->term_id ]['rows'][] = array( 'product' => $product, 'sizes' => array_column( $sizes, null, 'name' ) );
	}
	uasort( $groups, static fn( $a, $b ) => $a['rank'] <=> $b['rank'] );
	foreach ( $groups as &$group ) {
		asort( $group['sizes'] );
		$group['sizes'] = array_map( 'strval', array_keys( $group['sizes'] ) );
	}
	return $groups;
}

/**
 * Who is ordering.
 */
function tarkey_sheet_fields() {
	return array(
		'shop'    => array( __( 'Shop name', 'tarkey-store' ), 'text', true, 'organization' ),
		'city'    => array( __( 'City', 'tarkey-store' ), 'text', true, 'address-level2' ),
		'name'    => array( __( 'Your name', 'tarkey-store' ), 'text', true, 'name' ),
		'phone'   => array( __( 'Mobile number', 'tarkey-store' ), 'tel', true, 'tel' ),
		'message' => array( __( 'Anything else?', 'tarkey-store' ), 'textarea', false, 'off' ),
	);
}

/**
 * Posted pieces by size id, for sizes that are on the sheet and in stock.
 */
function tarkey_sheet_pieces() {
	$posted = isset( $_POST['tk_pieces'] ) && is_array( $_POST['tk_pieces'] ) ? array_map( 'absint', $_POST['tk_pieces'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
	$pieces = array();
	foreach ( $posted ? tarkey_sheet_groups() : array() as $group ) {
		foreach ( $group['rows'] as $row ) {
			foreach ( $row['sizes'] as $size ) {
				if ( $size['stock'] && ! empty( $posted[ $size['id'] ] ) ) {
					$pieces[ $size['id'] ] = min( 999, $posted[ $size['id'] ] );
				}
			}
		}
	}
	return $pieces;
}

/**
 * How far an order is from the minimum, in words.
 */
function tarkey_sheet_left( $total ) {
	$least = (int) tarkey_option( 'moq' );
	$left  = $least - $total;
	if ( $left <= 0 ) {
		/* translators: %d: minimum pieces */
		return sprintf( __( 'You have reached the minimum of %d.', 'tarkey-store' ), $least );
	}
	/* translators: 1: pieces still missing, 2: minimum pieces */
	return sprintf( _n( 'Add %1$d more piece to reach the minimum of %2$d.', 'Add %1$d more pieces to reach the minimum of %2$d.', $left, 'tarkey-store' ), $left, $least );
}

add_action(
	'template_redirect',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification -- Public form on a cacheable page: a trap field and an hourly limit guard it.
		if ( ! isset( $_POST['tk_sheet'] ) || ! is_page() ) {
			return;
		}
		$fields = tarkey_sheet_fields();
		$values = tarkey_form_values( $fields, 'tk_' );
		$pieces = tarkey_sheet_pieces();
		$total  = array_sum( $pieces );
		if ( ! empty( $_POST['website'] ) ) {
			wp_safe_redirect( get_permalink() );
			exit;
		}
		// phpcs:enable
		if ( ! $total || $total < (int) tarkey_option( 'moq' ) ) {
			tarkey_form_problem( 'sheet', __( 'Not sent.', 'tarkey-store' ) . ' ' . ( $total || tarkey_option( 'moq' ) ? tarkey_sheet_left( $total ) : __( 'Fill in at least one size.', 'tarkey-store' ) ) );
			return;
		}
		if ( ! tarkey_form_complete( $fields, $values ) ) {
			tarkey_form_problem( 'sheet', __( 'Not sent. Fill in your shop, city, name and a 10-digit mobile number, and send again.', 'tarkey-store' ) );
			return;
		}
		if ( tarkey_hourly_count( 'enq' ) >= 6 ) {
			tarkey_form_problem( 'sheet', tarkey_wait_message() );
			return;
		}
		$lines = array();
		foreach ( tarkey_sheet_groups() as $group ) {
			foreach ( $group['rows'] as $row ) {
				$parts = array();
				$sum   = 0;
				foreach ( $row['sizes'] as $size ) {
					if ( isset( $pieces[ $size['id'] ] ) ) {
						$parts[] = $size['name'] . ' x ' . $pieces[ $size['id'] ];
						$sum    += $pieces[ $size['id'] ];
					}
				}
				if ( $parts ) {
					$lines[] = $row['product']->get_name() . ': ' . implode( ', ', $parts ) . ( count( $parts ) > 1 ? " = {$sum}" : '' );
				}
			}
		}
		tarkey_hourly_count( 'enq', true );
		/* translators: 1: shop name, 2: pieces */
		$title = sprintf( __( 'Wholesale: %1$s, %2$d pieces', 'tarkey-store' ), $values['shop'], $total );
		$id    = tarkey_save_enquiry(
			$title,
			array_merge( tarkey_form_lines( $fields, $values ), array( '' ), $lines ),
			'',
			array( '_tarkey_sheet' => array( 'shop' => $values['shop'], 'city' => $values['city'], 'total' => $total, 'lines' => $lines ) )
		);
		if ( ! $id ) {
			tarkey_form_problem( 'sheet', __( 'Your order sheet could not be saved. Please send it again.', 'tarkey-store' ) );
			return;
		}
		wp_safe_redirect( tarkey_receipt_url( get_queried_object_id(), $id ) . '#sheet' );
		exit;
	}
);

/**
 * The saved sheet, with a button that opens WhatsApp with the order typed out.
 */
function tarkey_sheet_receipt( $sheet ) {
	/* translators: 1: number, 2: shop, 3: city, 4: pieces */
	$head = sprintf( __( "Wholesale order sheet %1\$d\n%2\$s, %3\$s\n%4\$d pieces", 'tarkey-store' ), $sheet['id'], $sheet['shop'], $sheet['city'], $sheet['total'] );
	$url  = tarkey_whatsapp_url( $head . "\n\n" . implode( "\n", $sheet['lines'] ) . "\n\n" . __( 'Please send me your prices and dates.', 'tarkey-store' ) );
	?>
	<div class="receipt" id="sheet" data-sheet-sent>
		<h2><?php /* translators: %d: pieces */ echo esc_html( sprintf( __( 'We have your order sheet: %d pieces', 'tarkey-store' ), $sheet['total'] ) ); ?></h2>
		<p>
			<?php
			/* translators: %d: order sheet number */
			echo esc_html( sprintf( __( 'It is saved as number %d.', 'tarkey-store' ), $sheet['id'] ) . ' ' . ( $url ? __( 'Send it on WhatsApp too, and we will reply there with prices and dates.', 'tarkey-store' ) : __( 'We will call you with prices and dates.', 'tarkey-store' ) ) );
			?>
		</p>
		<?php if ( $url ) : ?>
			<p><a class="tk-btn" href="<?php echo esc_attr( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Send it on WhatsApp', 'tarkey-store' ); ?></a></p>
		<?php endif; ?>
		<ul class="receipt-lines">
			<?php foreach ( $sheet['lines'] as $line ) : ?>
				<li><?php echo esc_html( $line ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p><a href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Start another order sheet', 'tarkey-store' ); ?></a></p>
	</div>
	<?php
}

/**
 * The order sheet.
 */
function tarkey_order_sheet() {
	$sent = tarkey_receipt( 'sheet' );
	ob_start();
	if ( $sent ) {
		tarkey_sheet_receipt( $sent );
		return ob_get_clean();
	}
	$pieces = tarkey_sheet_pieces();
	$total  = array_sum( $pieces );
	$least  = (int) tarkey_option( 'moq' );
	$fields = tarkey_sheet_fields();
	$values = tarkey_form_values( $fields, 'tk_' );
	?>
	<form class="sheet" id="sheet" method="post" action="<?php echo esc_url( get_permalink() . '#sheet' ); ?>" data-sheet="<?php echo esc_attr( (string) $least ); ?>">
		<input type="hidden" name="tk_sheet" value="1">
		<?php tarkey_form_trap(); ?>
		<div class="sheet-rows">
			<?php tarkey_form_note( tarkey_form_problem( 'sheet' ) ); ?>
			<?php foreach ( tarkey_sheet_groups() as $group ) : ?>
				<table class="sheet-table">
					<caption><?php echo esc_html( $group['name'] ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Style', 'tarkey-store' ); ?></span></th>
							<?php foreach ( $group['sizes'] as $size ) : ?>
								<th scope="col"><?php echo esc_html( $size ); ?></th>
							<?php endforeach; ?>
							<th scope="col" class="sheet-sum"><?php esc_html_e( 'Total', 'tarkey-store' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $group['rows'] as $row ) :
							$sum = 0;
							?>
							<tr>
								<th scope="row"><a href="<?php echo esc_url( $row['product']->get_permalink() ); ?>"><?php echo $row['product']->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $row['product']->get_name() ); ?></span></a></th>
								<?php
								foreach ( $group['sizes'] as $name ) :
									$size  = $row['sizes'][ $name ] ?? null;
									$value = $size ? ( $pieces[ $size['id'] ] ?? 0 ) : 0;
									$sum  += $value;
									?>
									<td>
										<?php if ( $size ) : ?>
											<input type="number" inputmode="numeric" min="0" max="999" name="tk_pieces[<?php echo esc_attr( (string) $size['id'] ); ?>]" value="<?php echo $value ? esc_attr( (string) $value ) : ''; ?>" aria-label="<?php echo esc_attr( $row['product']->get_name() . ', ' . $name . ( $size['stock'] ? '' : ', ' . __( 'sold out', 'tarkey-store' ) ) ); ?>" <?php disabled( ! $size['stock'] ); ?>>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
								<td class="sheet-sum" data-sum><?php echo $sum ? esc_html( (string) $sum ) : ''; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>
			<p class="sheet-strip"><span><strong data-sheet-total><?php echo esc_html( (string) $total ); ?></strong> <?php /* translators: %d: minimum pieces */ echo esc_html( $least ? sprintf( __( 'pieces, minimum %d', 'tarkey-store' ), $least ) : __( 'pieces', 'tarkey-store' ) ); ?></span> <a class="tk-btn" href="#sheet-send"><?php esc_html_e( 'Next', 'tarkey-store' ); ?></a></p>
		</div>
		<div class="sheet-tag" id="sheet-send">
			<p class="sheet-count"><strong data-sheet-total><?php echo esc_html( (string) $total ); ?></strong> <?php esc_html_e( 'pieces', 'tarkey-store' ); ?></p>
			<?php if ( $least ) : ?>
				<p class="sheet-left" data-sheet-left aria-live="polite"><?php echo esc_html( tarkey_sheet_left( $total ) ); ?></p>
			<?php endif; ?>
			<div class="tk-form">
				<?php
				foreach ( $fields as $key => $field ) {
					tarkey_form_field( 'tk_' . $key, $field, $values[ $key ] );
				}
				?>
				<button class="tk-btn" type="submit"><?php esc_html_e( 'Send order sheet', 'tarkey-store' ); ?></button>
			</div>
		</div>
	</form>
	<?php
	return ob_get_clean();
}
