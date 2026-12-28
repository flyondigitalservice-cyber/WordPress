<?php
/**
 * Shop filters. Every option is a real link; main.js loads the result without a page change.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
$tarkey_state  = tarkey_filter_state();
$tarkey_groups = array(
	'color' => __( 'Colour', 'tarkey' ),
	'size'  => __( 'Size', 'tarkey' ),
	'fit'   => __( 'Fit', 'tarkey' ),
);
?>
<aside class="filters" id="filters" aria-label="<?php esc_attr_e( 'Filter products', 'tarkey' ); ?>">
	<?php foreach ( $tarkey_groups as $tarkey_key => $tarkey_label ) : ?>
		<?php
		$tarkey_terms = tarkey_filter_terms( $tarkey_key );
		if ( count( $tarkey_terms ) < 2 ) {
			continue;
		}
		?>
		<section class="filter">
			<h2><?php echo esc_html( $tarkey_label ); ?></h2>
			<ul class="<?php echo 'color' === $tarkey_key ? 'filter-colours' : 'filter-chips'; ?>">
				<?php foreach ( $tarkey_terms as $tarkey_term ) : ?>
					<?php $tarkey_on = in_array( $tarkey_term->slug, $tarkey_state[ $tarkey_key ], true ); ?>
					<li>
						<a rel="nofollow" data-filter href="<?php echo esc_url( tarkey_filter_toggle( $tarkey_key, $tarkey_term->slug ) ); ?>" <?php echo $tarkey_on ? 'aria-current="true"' : ''; ?>>
							<?php if ( 'color' === $tarkey_key ) : ?>
								<span class="swatch" style="--c:<?php echo esc_attr( function_exists( 'tarkey_term_hex' ) ? tarkey_term_hex( $tarkey_term ) : '#ccc' ); ?>"></span>
							<?php endif; ?>
							<?php echo esc_html( $tarkey_term->name ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
	<form class="filter filter-price" data-price action="<?php echo esc_url( tarkey_shop_base_url() ); ?>">
		<h2><?php esc_html_e( 'Price', 'tarkey' ); ?></h2>
		<?php foreach ( array( 'color', 'size', 'fit' ) as $tarkey_key ) : ?>
			<?php if ( $tarkey_state[ $tarkey_key ] ) : ?>
				<input type="hidden" name="filter_<?php echo esc_attr( $tarkey_key ); ?>" value="<?php echo esc_attr( implode( ',', $tarkey_state[ $tarkey_key ] ) ); ?>">
				<input type="hidden" name="query_type_<?php echo esc_attr( $tarkey_key ); ?>" value="or">
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( $tarkey_state['s'] ) : ?>
			<input type="hidden" name="s" value="<?php echo esc_attr( $tarkey_state['s'] ); ?>"><input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<?php if ( $tarkey_state['orderby'] ) : ?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( $tarkey_state['orderby'] ); ?>">
		<?php endif; ?>
		<div class="price-row">
			<label><?php esc_html_e( 'From', 'tarkey' ); ?> <input type="number" name="min_price" min="0" step="1" inputmode="numeric" value="<?php echo esc_attr( $tarkey_state['min'] ); ?>"></label>
			<label><?php esc_html_e( 'To', 'tarkey' ); ?> <input type="number" name="max_price" min="0" step="1" inputmode="numeric" value="<?php echo esc_attr( $tarkey_state['max'] ); ?>"></label>
			<button class="btn btn-line" type="submit"><?php esc_html_e( 'Apply', 'tarkey' ); ?></button>
		</div>
	</form>
</aside>
