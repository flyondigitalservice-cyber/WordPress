<?php
/**
 * Product page.
 *
 * @package Tarkey
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;
global $product;
if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}
$tarkey_id     = $product->get_id();
$tarkey_images = array_values( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
$tarkey_colour = tarkey_colour_of( $tarkey_id );
$tarkey_family = function_exists( 'tarkey_siblings' ) ? tarkey_siblings( $tarkey_id ) : array();
$tarkey_sizes  = tarkey_size_options( $product );
$tarkey_jeans  = tarkey_is_jeans( $tarkey_id );
$tarkey_buy    = $product->is_purchasable() && $product->is_in_stock();
$tarkey_wa     = function_exists( 'tarkey_whatsapp_url' ) ? tarkey_whatsapp_url( sprintf( /* translators: 1: product, 2: link */ __( 'Hi Tarkey, I want to order %1$s. %2$s', 'tarkey' ), $product->get_name(), get_permalink() ) ) : '';
$tarkey_pairs  = $product->get_cross_sell_ids();
if ( ! $tarkey_pairs ) {
	$tarkey_pairs = wc_get_related_products( $tarkey_id, 4 );
}
tarkey_prime_cards( array_merge( $tarkey_family, array_slice( $tarkey_pairs, 0, 4 ) ) );
$tarkey_facts = array_filter(
	array(
		__( 'Fabric', 'tarkey' ) => $product->get_attribute( 'fabric' ),
		__( 'Fit', 'tarkey' )    => $product->get_attribute( 'pa_fit' ),
		__( 'Collar', 'tarkey' ) => $product->get_attribute( 'collar' ),
		__( 'Pocket', 'tarkey' ) => $product->get_attribute( 'pocket' ),
		__( 'Wash', 'tarkey' )   => $product->get_attribute( 'wash' ),
	)
);
do_action( 'woocommerce_before_single_product' );
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'wrap pdp', $product ); ?> data-product="<?php echo esc_attr( $tarkey_id ); ?>">
	<?php woocommerce_breadcrumb(); ?>
	<div class="pdp-top">
		<div class="gallery" data-gallery>
			<?php if ( count( $tarkey_images ) > 1 ) : ?>
				<div class="gallery-thumbs">
					<?php foreach ( $tarkey_images as $tarkey_index => $tarkey_image ) : ?>
						<button type="button" data-thumb="<?php echo esc_attr( $tarkey_index ); ?>" aria-label="<?php /* translators: %d: photo number */ echo esc_attr( sprintf( __( 'Photo %d', 'tarkey' ), $tarkey_index + 1 ) ); ?>" <?php echo 0 === $tarkey_index ? 'aria-current="true"' : ''; ?>><?php echo wp_get_attachment_image( $tarkey_image, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="gallery-track" data-track tabindex="0" role="group" aria-label="<?php esc_attr_e( 'Product photos', 'tarkey' ); ?>">
				<?php foreach ( $tarkey_images as $tarkey_index => $tarkey_image ) : ?>
					<a class="gallery-item" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $tarkey_image, 'full' ) ); ?>" data-zoom>
						<?php
						echo wp_get_attachment_image(
							$tarkey_image,
							'woocommerce_single',
							false,
							0 === $tarkey_index ? array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 900px) 100vw, 620px' ) : array( 'loading' => 'lazy', 'sizes' => '(max-width: 900px) 100vw, 620px' )
						);
						?>
					</a>
				<?php endforeach; ?>
				<?php echo $tarkey_images ? '' : wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<button class="love gallery-love" type="button" data-love="<?php echo esc_attr( $tarkey_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Save to wishlist', 'tarkey' ); ?>"><?php echo tarkey_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>

		<div class="buy">
			<h1><?php the_title(); ?></h1>
			<?php if ( wc_review_ratings_enabled() && $product->get_rating_count() ) : ?>
				<a class="link buy-rating" href="#reviews"><?php /* translators: 1: average rating, 2: number of reviews */ echo esc_html( sprintf( _n( '%1$s out of 5 from %2$d review', '%1$s out of 5 from %2$d reviews', $product->get_review_count(), 'tarkey' ), $product->get_average_rating(), $product->get_review_count() ) ); ?></a>
			<?php endif; ?>
			<p class="buy-price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?> <small><?php esc_html_e( 'MRP, all taxes included', 'tarkey' ); ?></small></p>
			<?php if ( $product->get_short_description() ) : ?>
				<div class="buy-lede"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
			<?php endif; ?>

			<?php if ( count( $tarkey_family ) > 1 ) : ?>
				<div class="pick">
					<p class="pick-label"><?php esc_html_e( 'Colour', 'tarkey' ); ?> <strong><?php echo esc_html( $tarkey_colour['name'] ); ?></strong></p>
					<ul class="shades">
						<?php foreach ( $tarkey_family as $tarkey_sibling ) : ?>
							<?php $tarkey_shade = tarkey_colour_of( $tarkey_sibling ); ?>
							<li><a href="<?php echo esc_url( get_permalink( $tarkey_sibling ) ); ?>" title="<?php echo esc_attr( $tarkey_shade['name'] ); ?>" <?php echo $tarkey_sibling === $tarkey_id ? 'aria-current="page"' : ''; ?>><?php echo wp_get_attachment_image( get_post_thumbnail_id( $tarkey_sibling ), 'woocommerce_gallery_thumbnail', false, array( 'alt' => $tarkey_shade['name'] ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>
			<?php if ( $tarkey_sizes || $product->is_type( 'simple' ) ) : ?>
				<form class="cart buy-form" method="post" action="<?php echo esc_url( get_permalink() ); ?>" data-buy>
					<?php if ( $tarkey_sizes ) : ?>
						<fieldset class="pick sizes">
							<legend class="pick-label"><?php echo $tarkey_jeans ? esc_html__( 'Waist in inches', 'tarkey' ) : esc_html__( 'Size', 'tarkey' ); ?></legend>
							<button class="link size-link" type="button" data-open="size"><?php echo tarkey_icon( 'ruler' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Size guide', 'tarkey' ); ?></button>
							<div class="size-row">
								<?php foreach ( $tarkey_sizes as $tarkey_size ) : ?>
									<label class="size"><input type="radio" name="attribute_pa_size" value="<?php echo esc_attr( $tarkey_size['slug'] ); ?>" data-variation="<?php echo esc_attr( $tarkey_size['id'] ); ?>" data-left="<?php echo esc_attr( (string) $tarkey_size['left'] ); ?>" required <?php disabled( ! $tarkey_size['stock'] ); ?>><span><?php echo esc_html( $tarkey_size['name'] ); ?></span></label>
								<?php endforeach; ?>
							</div>
							<p class="size-note" data-size-note role="status"></p>
						</fieldset>
						<input type="hidden" name="product_id" value="<?php echo esc_attr( $tarkey_id ); ?>">
					<?php endif; ?>
					<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $tarkey_id ); ?>">
					<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
					<?php if ( $tarkey_buy ) : ?>
						<div class="buy-row">
							<div class="stepper stepper-big">
								<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'One less', 'tarkey' ); ?>"><?php echo tarkey_icon( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
								<input type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric" aria-label="<?php esc_attr_e( 'Quantity', 'tarkey' ); ?>">
								<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'One more', 'tarkey' ); ?>"><?php echo tarkey_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							</div>
							<button class="btn" type="submit"><?php esc_html_e( 'Add to cart', 'tarkey' ); ?></button>
							<button class="love love-big" type="button" data-love="<?php echo esc_attr( $tarkey_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Save to wishlist', 'tarkey' ); ?>"><?php echo tarkey_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						</div>
						<button class="btn btn-line buy-now" type="submit" name="tarkey_buy_now" value="1"><?php esc_html_e( 'Buy it now', 'tarkey' ); ?></button>
					<?php else : ?>
						<p class="tk-note"><?php esc_html_e( 'Sold out right now. Message us and we will tell you when it is back.', 'tarkey' ); ?></p>
					<?php endif; ?>
					<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
				</form>
			<?php else : ?>
				<?php woocommerce_template_single_add_to_cart(); ?>
			<?php endif; ?>
			<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>

			<ul class="assure">
				<?php if ( tarkey_takes_cash() ) : ?>
					<li><?php echo tarkey_icon( 'cash' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Pay cash when it arrives', 'tarkey' ); ?></li>
				<?php endif; ?>
				<?php if ( tarkey_delivery_line() ) : ?>
					<li><?php echo tarkey_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( tarkey_delivery_line() ); ?></li>
				<?php endif; ?>
				<?php if ( tarkey_page_url( 'exchange' ) ) : ?>
					<li><?php echo tarkey_icon( 'swap' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="<?php echo esc_url( tarkey_page_url( 'exchange' ) ); ?>"><?php esc_html_e( 'Wrong size? Exchange it', 'tarkey' ); ?></a></li>
				<?php endif; ?>
			</ul>

			<?php if ( $tarkey_wa ) : ?>
				<a class="link buy-wa" href="<?php echo esc_url( $tarkey_wa ); ?>" target="_blank" rel="noopener"><?php echo tarkey_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Order or ask on WhatsApp', 'tarkey' ); ?></a>
			<?php endif; ?>

			<div class="folds">
				<details open>
					<summary><?php esc_html_e( 'Fabric and make', 'tarkey' ); ?></summary>
					<div class="prose"><?php the_content(); ?></div>
					<?php if ( $tarkey_facts ) : ?>
						<dl class="facts">
							<?php foreach ( $tarkey_facts as $tarkey_label => $tarkey_value ) : ?>
								<div><dt><?php echo esc_html( $tarkey_label ); ?></dt><dd><?php echo esc_html( $tarkey_value ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
				</details>
				<details>
					<summary><?php esc_html_e( 'Wash and care', 'tarkey' ); ?></summary>
					<div class="prose"><p><?php echo $tarkey_jeans ? esc_html__( 'Wash inside out in cold water with dark clothes. Hang to dry in the shade. The colour softens with every wash.', 'tarkey' ) : esc_html__( 'Machine wash cold with similar colours. Hang to dry in the shade and iron while slightly damp.', 'tarkey' ); ?></p></div>
				</details>
				<details>
					<summary><?php esc_html_e( 'Delivery and returns', 'tarkey' ); ?></summary>
					<div class="prose">
						<?php $tarkey_delivery = tarkey_delivery_line(); ?>
						<?php if ( $tarkey_delivery ) : ?>
							<p><?php echo esc_html( $tarkey_delivery ); ?>.</p>
						<?php endif; ?>
						<?php if ( tarkey_page_url( 'shipping-returns' ) ) : ?>
							<p><a href="<?php echo esc_url( tarkey_page_url( 'shipping-returns' ) ); ?>"><?php esc_html_e( 'Read the full delivery and returns terms', 'tarkey' ); ?></a></p>
						<?php endif; ?>
						<?php if ( tarkey_page_url( 'exchange' ) ) : ?>
							<p><a href="<?php echo esc_url( tarkey_page_url( 'exchange' ) ); ?>"><?php esc_html_e( 'Exchange a size', 'tarkey' ); ?></a></p>
						<?php endif; ?>
					</div>
				</details>
			</div>
			<?php do_action( 'woocommerce_single_product_summary' ); ?>
		</div>
	</div>

	<?php if ( $tarkey_pairs ) : ?>
		<section class="band">
			<h2><?php echo $tarkey_jeans ? esc_html__( 'Shirts to wear with them', 'tarkey' ) : esc_html__( 'Wear it with', 'tarkey' ); ?></h2>
			<?php tarkey_product_row( array_slice( $tarkey_pairs, 0, 4 ), 'grid grid-4' ); ?>
		</section>
	<?php endif; ?>

	<?php if ( comments_open() || get_comments_number() ) : ?>
		<section class="band reviews"><?php comments_template(); ?></section>
	<?php endif; ?>

	<section class="band recent" data-recent hidden>
		<h2><?php esc_html_e( 'You looked at', 'tarkey' ); ?></h2>
		<ul class="grid grid-4" data-recent-list></ul>
	</section>
</div>

<?php if ( $tarkey_buy ) : ?>
	<div class="stick" data-stick>
		<div class="wrap stick-row">
			<?php echo wp_get_attachment_image( $product->get_image_id(), 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ); ?>
			<p><strong><?php the_title(); ?></strong><span class="stick-price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php if ( $tarkey_sizes ) : ?><span class="stick-size" data-stick-size><?php esc_html_e( 'Pick a size', 'tarkey' ); ?></span><?php endif; ?></p>
			<button class="btn btn-line stick-now" type="button" data-stick-now><?php esc_html_e( 'Buy now', 'tarkey' ); ?></button>
			<button class="btn" type="button" data-stick-add><?php esc_html_e( 'Add to cart', 'tarkey' ); ?></button>
		</div>
	</div>
	<?php if ( $tarkey_sizes ) : ?>
		<dialog class="rise" id="drawer-pick" aria-label="<?php esc_attr_e( 'Pick your size', 'tarkey' ); ?>">
			<div class="drawer-head">
				<h2><?php echo $tarkey_jeans ? esc_html__( 'Which waist size?', 'tarkey' ) : esc_html__( 'Which size?', 'tarkey' ); ?></h2>
				<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
			<ul class="pick-list">
				<?php foreach ( $tarkey_sizes as $tarkey_size ) : ?>
					<li><button type="button" data-pick="<?php echo esc_attr( $tarkey_size['slug'] ); ?>" <?php disabled( ! $tarkey_size['stock'] ); ?>><strong><?php echo esc_html( $tarkey_size['name'] ); ?></strong><span data-fit="<?php echo esc_attr( $tarkey_size['name'] ); ?>"><?php echo $tarkey_size['stock'] ? '' : esc_html__( 'Sold out', 'tarkey' ); ?></span></button></li>
				<?php endforeach; ?>
			</ul>
			<p class="pick-help"><button class="link" type="button" data-open="size"><?php echo tarkey_icon( 'ruler' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Size guide', 'tarkey' ); ?></button></p>
		</dialog>
	<?php endif; ?>
<?php endif; ?>
<dialog class="zoom" id="drawer-zoom" aria-label="<?php esc_attr_e( 'Larger photo', 'tarkey' ); ?>">
	<button class="icon-btn" type="button" data-close aria-label="<?php esc_attr_e( 'Close photo', 'tarkey' ); ?>"><?php echo tarkey_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<img alt="" data-zoom-img>
</dialog>
<?php
get_template_part( 'template-parts/size-guide' );
do_action( 'woocommerce_after_single_product' );
