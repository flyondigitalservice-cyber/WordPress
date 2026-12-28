<?php
/**
 * Look cards on the home page: a photo of an outfit and the pieces in it, each with its sizes.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;

/* Each piece lists slugs in order of preference: the first published one is shown. */
$tarkey_looks = array(
	array( 'seawall.webp', __( 'Sea wall, Sunday', 'tarkey' ), __( 'Red check shirt open over a white t-shirt, with blue jeans', 'tarkey' ), array( array( 'red-madras-check-shirt', 'red-check-shirt' ), array( 'straight-mid-blue-jeans', 'relaxed-light-blue-jeans', 'slim-indigo-jeans' ) ) ),
	array( 'banner-jeans.webp', __( 'White and indigo', 'tarkey' ), __( 'White shirt with dark indigo jeans and white canvas shoes', 'tarkey' ), array( array( 'white-dobby-shirt', 'white-double-pocket-shirt' ), array( 'slim-indigo-jeans' ) ) ),
	array( 'banner-pocket.webp', __( 'Rooftop layers', 'tarkey' ), __( 'Sage double-pocket shirt worn open with grey jeans', 'tarkey' ), array( array( 'sage-double-pocket-shirt', 'olive-dobby-shirt' ), array( 'tapered-grey-jeans', 'slim-black-jeans' ) ) ),
	array( 'cafe.webp', __( 'Chai break', 'tarkey' ), __( 'Grey stripe shirt with black jeans', 'tarkey' ), array( array( 'grey-stripe-shirt' ), array( 'slim-black-jeans', 'slim-indigo-jeans' ) ) ),
);

$tarkey_cards = array();
foreach ( $tarkey_looks as $tarkey_look ) {
	$tarkey_pieces = array();
	foreach ( $tarkey_look[3] as $tarkey_choices ) {
		foreach ( $tarkey_choices as $tarkey_slug ) {
			$tarkey_post = get_page_by_path( $tarkey_slug, OBJECT, 'product' );
			$tarkey_item = $tarkey_post && 'publish' === $tarkey_post->post_status ? wc_get_product( $tarkey_post ) : false;
			if ( $tarkey_item && $tarkey_item->is_visible() && $tarkey_item->is_in_stock() ) {
				$tarkey_pieces[] = $tarkey_item;
				break;
			}
		}
	}
	$tarkey_pic = tarkey_photo( $tarkey_look[0], $tarkey_look[2], array( 'sizes' => '(max-width: 800px) 80vw, 25vw' ) );
	if ( count( $tarkey_pieces ) === count( $tarkey_look[3] ) && $tarkey_pic ) {
		$tarkey_cards[] = array( $tarkey_pic, $tarkey_look[1], $tarkey_pieces );
	}
}
if ( count( $tarkey_cards ) < 2 ) {
	return;
}
tarkey_prime_cards( array_map( static fn( $item ) => $item->get_id(), array_merge( ...array_column( $tarkey_cards, 2 ) ) ) );
?>
<section class="wrap looks">
	<div class="head-row">
		<h2><?php esc_html_e( 'Wear it together', 'tarkey' ); ?></h2>
	</div>
	<ul class="look-row">
		<?php foreach ( $tarkey_cards as $tarkey_card ) : ?>
			<?php $tarkey_total = array_sum( array_map( static fn( $item ) => (float) $item->get_price(), $tarkey_card[2] ) ); ?>
			<li class="look">
				<div class="look-pic">
					<?php echo $tarkey_card[0]; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="look-name"><?php echo esc_html( $tarkey_card[1] ); ?></p>
				</div>
				<ul class="look-items">
					<?php foreach ( $tarkey_card[2] as $tarkey_item ) : ?>
						<?php $tarkey_fits = tarkey_size_options( $tarkey_item ); ?>
						<li>
							<a href="<?php echo esc_url( $tarkey_item->get_permalink() ); ?>">
								<?php echo $tarkey_item->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '64px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span><strong><?php echo esc_html( $tarkey_item->get_name() ); ?></strong> <span class="look-price"><?php echo $tarkey_item->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></span>
							</a>
							<?php if ( $tarkey_fits ) : ?>
								<div class="card-fit" role="group" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Add %s to your cart in a size', 'tarkey' ), $tarkey_item->get_name() ) ); ?>">
									<?php foreach ( $tarkey_fits as $tarkey_fit ) : ?>
										<button type="button" data-add="<?php echo esc_attr( $tarkey_item->get_id() ); ?>" data-variation="<?php echo esc_attr( $tarkey_fit['id'] ); ?>" <?php disabled( ! $tarkey_fit['stock'] ); ?>><?php echo esc_html( $tarkey_fit['name'] ); ?></button>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="look-total"><?php /* translators: %s: price of the whole look */ echo wp_kses_post( sprintf( __( 'The look: %s', 'tarkey' ), wc_price( $tarkey_total ) ) ); ?></p>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
