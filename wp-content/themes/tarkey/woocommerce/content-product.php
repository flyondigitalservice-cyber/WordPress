<?php
/**
 * Product card.
 *
 * @package Tarkey
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;
global $product;
if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}
$tarkey_id      = $product->get_id();
$tarkey_colour  = tarkey_colour_of( $tarkey_id );
$tarkey_family  = function_exists( 'tarkey_siblings' ) ? tarkey_siblings( $tarkey_id ) : array();
$tarkey_sizes   = tarkey_size_options( $product );
$tarkey_gallery = $product->get_gallery_image_ids();
$tarkey_image   = array( 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 48vw, (max-width: 1100px) 31vw, 330px' );
$tarkey_shown   = array_slice( $tarkey_family, 0, 6 );
if ( $tarkey_shown && ! in_array( $tarkey_id, $tarkey_shown, true ) ) {
	$tarkey_shown[5] = $tarkey_id;
}
?>
<li <?php wc_product_class( 'card', $product ); ?>>
	<div class="card-pic">
		<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php
			echo $product->get_image( 'woocommerce_single', $tarkey_image ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $tarkey_gallery ) {
				echo wp_get_attachment_image( $tarkey_gallery[0], 'woocommerce_thumbnail', false, array( 'class' => 'card-alt', 'loading' => 'lazy', 'alt' => '', 'sizes' => '330px' ) );
			}
			?>
		</a>
		<?php if ( $product->is_on_sale() ) : ?>
			<span class="badge"><?php esc_html_e( 'Sale', 'tarkey' ); ?></span>
		<?php elseif ( ! $product->is_in_stock() ) : ?>
			<span class="badge"><?php esc_html_e( 'Sold out', 'tarkey' ); ?></span>
		<?php endif; ?>
		<button class="love" type="button" data-love="<?php echo esc_attr( $tarkey_id ); ?>" aria-pressed="false" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Save %s', 'tarkey' ), $product->get_name() ) ); ?>"><?php echo tarkey_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<?php if ( $tarkey_sizes && $product->is_in_stock() ) : ?>
			<button class="card-plus" type="button" data-sizes aria-expanded="false" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Add %s to cart', 'tarkey' ), $product->get_name() ) ); ?>"><?php echo tarkey_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<div class="card-sizes" role="group" aria-label="<?php esc_attr_e( 'Add a size to your cart', 'tarkey' ); ?>">
				<?php foreach ( $tarkey_sizes as $tarkey_size ) : ?>
					<button type="button" data-add="<?php echo esc_attr( $tarkey_id ); ?>" data-variation="<?php echo esc_attr( $tarkey_size['id'] ); ?>" <?php disabled( ! $tarkey_size['stock'] ); ?>><?php echo esc_html( $tarkey_size['name'] ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="card-text">
		<h3 class="card-name"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="card-price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		<?php if ( count( $tarkey_family ) > 1 ) : ?>
			<ul class="dots" aria-label="<?php esc_attr_e( 'Other colours', 'tarkey' ); ?>">
				<?php foreach ( $tarkey_shown as $tarkey_sibling ) : ?>
					<?php $tarkey_shade = tarkey_colour_of( $tarkey_sibling ); ?>
					<li><a href="<?php echo esc_url( get_permalink( $tarkey_sibling ) ); ?>" style="--c:<?php echo esc_attr( $tarkey_shade['hex'] ); ?>" <?php echo $tarkey_sibling === $tarkey_id ? 'aria-current="true"' : ''; ?>><span class="sr"><?php echo esc_html( $tarkey_shade['name'] ); ?></span></a></li>
				<?php endforeach; ?>
				<?php if ( count( $tarkey_family ) > 6 ) : ?>
					<li class="dots-more"><?php /* translators: %d: number of colours */ echo esc_html( sprintf( __( '%d colours', 'tarkey' ), count( $tarkey_family ) ) ); ?></li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
	</div>
</li>
