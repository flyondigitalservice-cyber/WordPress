<?php
/**
 * Home page.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;
get_header();
$tarkey_shop = class_exists( 'WooCommerce' );
$tarkey_rail = array();
if ( $tarkey_shop ) {
	$tarkey_first = tarkey_ids_in( 'solid-shirts', 1 );
	$tarkey_group = $tarkey_first && function_exists( 'tarkey_siblings' ) ? tarkey_siblings( $tarkey_first[0] ) : array();
	tarkey_prime_cards( $tarkey_group );
	foreach ( $tarkey_group as $tarkey_id ) {
		$tarkey_shade = tarkey_colour_of( $tarkey_id );
		$tarkey_file  = '/assets/images/rail/' . sanitize_title( $tarkey_shade['name'] ) . '.webp';
		if ( is_readable( get_template_directory() . $tarkey_file ) ) {
			$tarkey_fits   = tarkey_size_rows( array( $tarkey_id ) )[ $tarkey_id ];
			$tarkey_rail[] = array(
				'id'    => $tarkey_id,
				'name'  => $tarkey_shade['name'],
				'title' => get_the_title( $tarkey_id ),
				'url'   => get_permalink( $tarkey_id ),
				'price' => $tarkey_fits ? html_entity_decode( wp_strip_all_tags( wc_price( min( array_column( $tarkey_fits, 'price' ) ) ) ), ENT_QUOTES, 'UTF-8' ) : '',
				'sizes' => array_map( static fn( $fit ) => array_intersect_key( $fit, array( 'id' => 1, 'name' => 1, 'stock' => 1 ) ), $tarkey_fits ),
				'src'   => add_query_arg( 'ver', filemtime( get_template_directory() . $tarkey_file ), get_template_directory_uri() . $tarkey_file ),
			);
		}
	}
}
$tarkey_start = (int) floor( count( $tarkey_rail ) / 2 );
?>
<section class="hero">
	<div class="wrap hero-head">
		<h1><?php esc_html_e( 'Pick one off the rail.', 'tarkey' ); ?></h1>
		<div class="hero-side">
			<p>
				<?php
				if ( $tarkey_rail ) {
					/* translators: 1: number of colours, 2: price */
					echo esc_html( sprintf( __( 'Dobby cotton shirts in %1$s colours, %2$s each.', 'tarkey' ), 11 === count( $tarkey_rail ) ? __( 'eleven', 'tarkey' ) : count( $tarkey_rail ), $tarkey_rail[0]['price'] ) );
				} else {
					esc_html_e( 'Cotton shirts and jeans from Mumbai.', 'tarkey' );
				}
				?>
			</p>
			<p class="hero-go">
				<a class="btn" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'Shop shirts', 'tarkey' ); ?></a>
				<a class="btn btn-line" href="<?php echo esc_url( tarkey_category_url( 'jeans' ) ); ?>"><?php esc_html_e( 'Shop jeans', 'tarkey' ); ?></a>
			</p>
		</div>
	</div>
	<?php if ( $tarkey_rail ) : ?>
		<div class="rail" data-rail>
			<div class="rail-scroll" data-rail-scroll>
				<div class="rail-frame">
					<ul class="rail-row" style="--n:<?php echo esc_attr( count( $tarkey_rail ) ); ?>">
						<?php foreach ( $tarkey_rail as $tarkey_index => $tarkey_shirt ) : ?>
							<li class="hang<?php echo $tarkey_index === $tarkey_start ? ' is-out' : ''; ?>" style="--i:<?php echo esc_attr( $tarkey_index ); ?>" data-shirt="<?php echo esc_attr( wp_json_encode( array_diff_key( $tarkey_shirt, array( 'src' => 1, 'name' => 1 ) ) ) ); ?>">
								<button class="hang-pull" type="button" aria-pressed="<?php echo $tarkey_index === $tarkey_start ? 'true' : 'false'; ?>">
									<svg class="hook" viewBox="0 0 40 60" aria-hidden="true" focusable="false"><path d="M20 58V30c0-5 9-7 9-15a9 9 0 0 0-18-1"/></svg>
									<img src="<?php echo esc_url( $tarkey_shirt['src'] ); ?>" width="460" height="558" alt="<?php /* translators: %s: colour */ echo esc_attr( sprintf( __( 'Dobby cotton shirt in %s', 'tarkey' ), strtolower( $tarkey_shirt['name'] ) ) ); ?>" <?php echo $tarkey_index === $tarkey_start ? 'fetchpriority="high"' : ''; ?> decoding="async">
								</button>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
			<p class="rail-hint" aria-hidden="true"><?php esc_html_e( 'Slide the rail', 'tarkey' ); ?></p>
			<?php $tarkey_now = $tarkey_rail[ $tarkey_start ]; ?>
			<div class="counter">
				<div class="wrap counter-row" data-counter>
					<p class="counter-what" aria-live="polite">
						<a href="<?php echo esc_url( $tarkey_now['url'] ); ?>" data-counter-name><?php echo esc_html( $tarkey_now['title'] ); ?></a>
						<span data-counter-price><?php echo esc_html( $tarkey_now['price'] ); ?></span>
					</p>
					<?php if ( $tarkey_now['sizes'] ) : ?>
						<div class="counter-buy">
							<p id="counter-help"><?php esc_html_e( 'Tap a size to add it', 'tarkey' ); ?></p>
							<div class="counter-sizes" role="group" aria-labelledby="counter-help" data-counter-sizes>
								<?php foreach ( $tarkey_now['sizes'] as $tarkey_fit ) : ?>
									<button type="button" data-add="<?php echo esc_attr( $tarkey_now['id'] ); ?>" data-variation="<?php echo esc_attr( $tarkey_fit['id'] ); ?>" <?php disabled( ! $tarkey_fit['stock'] ); ?>><?php echo esc_html( $tarkey_fit['name'] ); ?></button>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>
</section>

<?php
$tarkey_ticker = array(
	array( __( 'Cotton shirts', 'tarkey' ), 'shirts' ),
	array( __( 'Trendy shirts', 'tarkey' ), 'shirts' ),
	array( __( 'Check shirts', 'tarkey' ), 'check-shirts' ),
	array( __( 'Stripe shirts', 'tarkey' ), 'stripe-shirts' ),
	array( __( 'Colour shirts', 'tarkey' ), 'solid-shirts' ),
	array( __( 'Printed shirts', 'tarkey' ), 'printed-shirts' ),
	array( __( 'Double-pocket shirts', 'tarkey' ), 'double-pocket-shirts' ),
	array( __( 'Denim jeans', 'tarkey' ), 'jeans' ),
	array( __( 'New season 2027', 'tarkey' ), 'shirts' ),
	array( __( 'Latest fashion', 'tarkey' ), 'shirts' ),
	array( __( 'Made in Mumbai', 'tarkey' ), 'shirts' ),
);
?>
<section class="ticker" aria-label="<?php esc_attr_e( 'Shirt styles', 'tarkey' ); ?>">
	<div class="ticker-track">
		<?php foreach ( array( false, true ) as $tarkey_copy ) : ?>
			<ul class="ticker-list"<?php echo $tarkey_copy ? ' aria-hidden="true"' : ''; ?>>
				<?php foreach ( $tarkey_ticker as $tarkey_word ) : ?>
					<li><a href="<?php echo esc_url( tarkey_category_url( $tarkey_word[1] ) ); ?>"<?php echo $tarkey_copy ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $tarkey_word[0] ); ?></a><span class="ticker-star" aria-hidden="true">&#10022;</span></li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
	</div>
</section>

<?php
$tarkey_perks = array();
if ( $tarkey_shop && function_exists( 'tarkey_takes_cash' ) && tarkey_takes_cash() ) {
	$tarkey_perks[] = array( 'cash', __( 'Cash on delivery', 'tarkey' ), __( 'Pay when it reaches you', 'tarkey' ) );
}
if ( $tarkey_shop && function_exists( 'tarkey_free_delivery_minimum' ) && tarkey_free_delivery_minimum() ) {
	/* translators: %s: order amount */
	$tarkey_perks[] = array( 'truck', __( 'Free delivery', 'tarkey' ), sprintf( __( 'On orders over %s', 'tarkey' ), wp_strip_all_tags( wc_price( tarkey_free_delivery_minimum() ) ) ) );
}
if ( tarkey_page_url( 'exchange' ) ) {
	$tarkey_perks[] = array( 'swap', __( 'Easy exchange', 'tarkey' ), __( 'Swap for another size', 'tarkey' ) );
}
$tarkey_perks[] = array( 'rail', __( 'Made in Mumbai', 'tarkey' ), __( 'Cotton shirts and jeans', 'tarkey' ) );
?>
<section class="perks" aria-label="<?php esc_attr_e( 'Why shop with us', 'tarkey' ); ?>">
	<ul class="wrap perks-row">
		<?php foreach ( $tarkey_perks as $tarkey_perk ) : ?>
			<li><?php echo tarkey_icon( $tarkey_perk[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><strong><?php echo esc_html( $tarkey_perk[1] ); ?></strong> <?php echo esc_html( $tarkey_perk[2] ); ?></span></li>
		<?php endforeach; ?>
	</ul>
</section>

<?php if ( $tarkey_shop ) : ?>
	<?php
	$tarkey_banners = array(
		array( 'check-shirts', __( 'Checks', 'tarkey' ), 'seawall.webp', __( 'Man in a red check shirt and blue jeans on a sea wall in Mumbai', 'tarkey' ) ),
		array( 'stripe-shirts', __( 'Stripes', 'tarkey' ), 'banner-stripes.webp', __( 'Man in a blue stripe shirt with a glass of chai in an old Mumbai cafe', 'tarkey' ) ),
		array( 'printed-shirts', __( 'Prints', 'tarkey' ), 'banner-prints.webp', __( 'Man in a navy shirt with a marigold print walking by the sea', 'tarkey' ) ),
		array( 'double-pocket-shirts', __( 'Double pocket', 'tarkey' ), 'banner-pocket.webp', __( 'Man in a sage double-pocket shirt over a white t-shirt on a Mumbai rooftop', 'tarkey' ) ),
		array( 'jeans', __( 'Jeans', 'tarkey' ), 'banner-jeans.webp', __( 'Man in dark indigo jeans and a white shirt sitting on old stone steps', 'tarkey' ) ),
	);
	?>
	<section class="wrap range">
		<div class="head-row">
			<h2><?php esc_html_e( 'Shop by style', 'tarkey' ); ?></h2>
			<a class="link" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'View all', 'tarkey' ); ?></a>
		</div>
		<ul class="banners">
			<?php foreach ( $tarkey_banners as $tarkey_banner ) : ?>
				<?php
				$tarkey_term = get_term_by( 'slug', $tarkey_banner[0], 'product_cat' );
				$tarkey_pic  = tarkey_photo( $tarkey_banner[2], $tarkey_banner[3], array( 'sizes' => '(max-width: 800px) 72vw, 20vw' ) );
				if ( ! $tarkey_term || ! $tarkey_pic ) {
					continue;
				}
				?>
				<li>
					<a href="<?php echo esc_url( get_term_link( $tarkey_term ) ); ?>">
						<?php echo $tarkey_pic; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span class="banner-text">
							<strong><?php echo esc_html( $tarkey_banner[1] ); ?></strong>
							<span><?php /* translators: %d: number of products */ echo esc_html( sprintf( _n( '%d style', '%d styles', $tarkey_term->count, 'tarkey' ), $tarkey_term->count ) ); ?> <span aria-hidden="true">&rarr;</span></span>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php
	$tarkey_sets = array_filter(
		array(
			'woven'  => array( __( 'Checks and stripes', 'tarkey' ), array_merge( tarkey_ids_in( 'check-shirts', 4 ), tarkey_ids_in( 'stripe-shirts', 4 ) ), 'check-shirts' ),
			'solid'  => array( __( 'Solids', 'tarkey' ), tarkey_ids_in( 'solid-shirts', 8 ), 'solid-shirts' ),
			'prints' => array( __( 'Prints and pockets', 'tarkey' ), array_merge( tarkey_ids_in( 'printed-shirts', 4 ), tarkey_ids_in( 'double-pocket-shirts', 4 ) ), 'printed-shirts' ),
		),
		static fn( $set ) => count( $set[1] ) > 1
	);
	?>
	<?php if ( $tarkey_sets ) : ?>
		<section class="wrap picks" data-sets>
			<div class="head-row">
				<h2><?php esc_html_e( 'Shirts on the rail', 'tarkey' ); ?></h2>
				<a class="link" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'View all', 'tarkey' ); ?></a>
			</div>
			<?php if ( count( $tarkey_sets ) > 1 ) : ?>
				<div class="set-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Shirt styles', 'tarkey' ); ?>">
					<?php $tarkey_on = true; foreach ( $tarkey_sets as $tarkey_key => $tarkey_set ) : ?>
						<button type="button" role="tab" id="set-tab-<?php echo esc_attr( $tarkey_key ); ?>" aria-controls="set-<?php echo esc_attr( $tarkey_key ); ?>" aria-selected="<?php echo $tarkey_on ? 'true' : 'false'; ?>" <?php echo $tarkey_on ? '' : 'tabindex="-1"'; ?>><?php echo esc_html( $tarkey_set[0] ); ?></button>
					<?php $tarkey_on = false; endforeach; ?>
				</div>
			<?php endif; ?>
			<?php $tarkey_on = true; foreach ( $tarkey_sets as $tarkey_key => $tarkey_set ) : ?>
				<div class="set" id="set-<?php echo esc_attr( $tarkey_key ); ?>" role="tabpanel" aria-labelledby="set-tab-<?php echo esc_attr( $tarkey_key ); ?>" <?php echo $tarkey_on ? '' : 'hidden'; ?>>
					<?php tarkey_product_row( $tarkey_set[1], 'grid grid-4 swipe' ); ?>
					<a class="btn btn-line row-end" href="<?php echo esc_url( tarkey_category_url( $tarkey_set[2] ) ); ?>"><?php /* translators: %s: style name */ echo esc_html( sprintf( __( 'See all %s', 'tarkey' ), strtolower( $tarkey_set[0] ) ) ); ?></a>
				</div>
			<?php $tarkey_on = false; endforeach; ?>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/looks' ); ?>

	<section class="story">
		<?php echo tarkey_photo( 'stairs.webp', __( 'Man in a white shirt and dark indigo jeans on old stone steps', 'tarkey' ), array( 'sizes' => '(max-width: 800px) 100vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="story-text">
			<p class="story-kicker"><?php esc_html_e( 'Tarkey Life Co.', 'tarkey' ); ?></p>
			<h2><?php esc_html_e( 'Made in Mumbai. Worn everywhere.', 'tarkey' ); ?></h2>
			<p><?php esc_html_e( 'Cotton shirts and jeans for the week, the weekend and everything in between.', 'tarkey' ); ?></p>
			<a class="btn btn-light" href="<?php echo esc_url( tarkey_category_url( 'shirts' ) ); ?>"><?php esc_html_e( 'Shop the collection', 'tarkey' ); ?></a>
		</div>
	</section>
<?php endif; ?>

<?php if ( $tarkey_shop ) : ?>
	<section class="denim">
		<div class="wrap">
			<div class="head-row">
				<h2><?php esc_html_e( 'Jeans for the other half', 'tarkey' ); ?></h2>
				<a class="link" href="<?php echo esc_url( tarkey_category_url( 'jeans' ) ); ?>"><?php esc_html_e( 'View all', 'tarkey' ); ?></a>
			</div>
			<?php tarkey_product_row( tarkey_ids_in( 'jeans', 5 ), 'grid grid-5' ); ?>
		</div>
	</section>
<?php endif; ?>

<section class="make">
	<div class="wrap make-grid">
		<figure class="make-tag">
			<?php echo tarkey_photo( 'tag.webp', __( 'White Tarkey shirt with its kraft paper tag tied to the button', 'tarkey' ), array( 'sizes' => '(max-width: 800px) 100vw, 40vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<figcaption><?php esc_html_e( 'The kraft paper tag on the button', 'tarkey' ); ?></figcaption>
		</figure>
		<div class="make-text">
			<p class="make-kicker"><?php esc_html_e( 'What the tag stands for', 'tarkey' ); ?></p>
			<h2><?php esc_html_e( 'Look for the brown tag', 'tarkey' ); ?></h2>
			<p class="make-lead"><?php esc_html_e( 'It is how you know a shirt is ours. Here is what goes into every one.', 'tarkey' ); ?></p>
			<ol class="make-list">
				<li><span class="make-num" aria-hidden="true">01</span><h3><?php esc_html_e( '100% cotton', 'tarkey' ); ?></h3><p><?php esc_html_e( 'Solid colours come in dobby, a weave with its own small texture.', 'tarkey' ); ?></p></li>
				<li><span class="make-num" aria-hidden="true">02</span><h3><?php esc_html_e( 'Yarn-dyed', 'tarkey' ); ?></h3><p><?php esc_html_e( 'Checks and stripes are woven from coloured thread.', 'tarkey' ); ?></p></li>
				<li><span class="make-num" aria-hidden="true">03</span><h3><?php esc_html_e( 'Double shoulders', 'tarkey' ); ?></h3><p><?php esc_html_e( 'Two layers of cloth where a shirt takes the strain.', 'tarkey' ); ?></p></li>
			</ol>
			<?php if ( tarkey_page_url( 'size-guide' ) ) : ?>
				<a class="btn btn-ink" href="<?php echo esc_url( tarkey_page_url( 'size-guide' ) ); ?>"><?php esc_html_e( 'Find your size', 'tarkey' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<section class="wrap floor">
	<?php
	$tarkey_insta  = tarkey_setting( 'instagram' );
	$tarkey_handle = $tarkey_insta ? trim( (string) wp_parse_url( $tarkey_insta, PHP_URL_PATH ), '/' ) : '';
	?>
	<div class="head-row">
		<h2><?php esc_html_e( 'Straight from the shop floor', 'tarkey' ); ?></h2>
		<?php if ( $tarkey_insta ) : ?>
			<a class="link" href="<?php echo esc_url( $tarkey_insta ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $tarkey_handle ? '@' . $tarkey_handle : __( 'Instagram', 'tarkey' ) ); ?></a>
		<?php endif; ?>
	</div>
	<ul class="floor-row">
		<?php
		foreach ( array(
			'floor-white.webp'  => __( 'White dobby shirt at the front of a full rail', 'tarkey' ),
			'floor-checks.webp' => __( 'Black and sage check shirts hanging side by side', 'tarkey' ),
			'floor-blue.webp'   => __( 'Powder blue dobby shirt on the rail', 'tarkey' ),
			'floor-stripe.webp' => __( 'Grey stripe shirt on the rail', 'tarkey' ),
		) as $tarkey_file => $tarkey_alt ) :
			$tarkey_pic = tarkey_photo( $tarkey_file, $tarkey_alt, array( 'sizes' => '(max-width: 700px) 50vw, 25vw' ) );
			?>
			<li>
				<?php if ( $tarkey_insta ) : ?>
					<a href="<?php echo esc_url( $tarkey_insta ); ?>" target="_blank" rel="noopener"><?php echo $tarkey_pic; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="floor-go" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6" fill="currentColor"/></svg></span></a>
				<?php else : ?>
					<?php echo $tarkey_pic; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $tarkey_insta ) : ?>
		<p class="floor-end"><a class="btn btn-line" href="<?php echo esc_url( $tarkey_insta ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Follow us on Instagram', 'tarkey' ); ?></a></p>
	<?php endif; ?>
</section>

<?php if ( tarkey_page_url( 'wholesale' ) ) : ?>
	<section class="trade">
		<div class="wrap trade-row">
			<h2><?php esc_html_e( 'Stocking a shop?', 'tarkey' ); ?></h2>
			<div>
				<p><?php /* translators: %s: minimum pieces */ echo esc_html( sprintf( __( 'Wholesale starts at %s pieces. Fill in the colours and sizes you want, and send it to us on WhatsApp.', 'tarkey' ), tarkey_setting( 'moq' ) ? tarkey_setting( 'moq' ) : '60' ) ); ?></p>
				<a class="btn btn-ink" href="<?php echo esc_url( tarkey_page_url( 'wholesale' ) ); ?>"><?php esc_html_e( 'Fill in the order sheet', 'tarkey' ); ?></a>
			</div>
		</div>
	</section>
<?php endif; ?>
<?php
get_footer();
