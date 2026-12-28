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
	foreach ( $tarkey_first && function_exists( 'tarkey_siblings' ) ? tarkey_siblings( $tarkey_first[0] ) : array() as $tarkey_id ) {
		$tarkey_shade = tarkey_colour_of( $tarkey_id );
		$tarkey_file  = '/assets/images/rail/' . sanitize_title( $tarkey_shade['name'] ) . '.webp';
		if ( is_readable( get_template_directory() . $tarkey_file ) ) {
			$tarkey_rail[] = array( 'id' => $tarkey_id, 'name' => $tarkey_shade['name'], 'src' => add_query_arg( 'ver', filemtime( get_template_directory() . $tarkey_file ), get_template_directory_uri() . $tarkey_file ) );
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
					$tarkey_price = wc_get_product( $tarkey_rail[0]['id'] )->get_price();
					/* translators: 1: number of colours, 2: price */
					echo esc_html( sprintf( __( 'Dobby cotton shirts in %1$s colours, %2$s each.', 'tarkey' ), 11 === count( $tarkey_rail ) ? __( 'eleven', 'tarkey' ) : count( $tarkey_rail ), wp_strip_all_tags( wc_price( $tarkey_price ) ) ) );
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
							<li class="hang<?php echo $tarkey_index === $tarkey_start ? ' is-out' : ''; ?>" style="--i:<?php echo esc_attr( $tarkey_index ); ?>">
								<button class="hang-pull" type="button" aria-pressed="<?php echo $tarkey_index === $tarkey_start ? 'true' : 'false'; ?>">
									<svg class="hook" viewBox="0 0 40 60" aria-hidden="true" focusable="false"><path d="M20 58V30c0-5 9-7 9-15a9 9 0 0 0-18-1"/></svg>
									<img src="<?php echo esc_url( $tarkey_shirt['src'] ); ?>" width="460" height="558" alt="<?php /* translators: %s: colour */ echo esc_attr( sprintf( __( 'Dobby cotton shirt in %s', 'tarkey' ), strtolower( $tarkey_shirt['name'] ) ) ); ?>" <?php echo $tarkey_index === $tarkey_start ? 'fetchpriority="high"' : ''; ?> decoding="async">
								</button>
								<div class="tag">
									<?php echo tarkey_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<strong><?php echo esc_html( $tarkey_shirt['name'] ); ?></strong>
									<a href="<?php echo esc_url( get_permalink( $tarkey_shirt['id'] ) ); ?>"><?php esc_html_e( 'View shirt', 'tarkey' ); ?></a>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	<?php endif; ?>
</section>

<?php if ( $tarkey_shop ) : ?>
	<?php
	$tarkey_tiles = array(
		array( 'check-shirts', __( 'Checks', 'tarkey' ), tarkey_photo( 'seawall.webp', __( 'Man in a red check shirt and blue jeans on a sea wall in Mumbai', 'tarkey' ), array( 'sizes' => '(max-width: 800px) 100vw, 50vw' ) ) ),
		array( 'stripe-shirts', __( 'Stripes', 'tarkey' ), tarkey_photo( 'cafe.webp', __( 'Man in a grey striped shirt in a cafe', 'tarkey' ), array( 'sizes' => '(max-width: 800px) 50vw, 25vw' ) ) ),
		array( 'double-pocket-shirts', __( 'Double pocket', 'tarkey' ), '' ),
		array( 'printed-shirts', __( 'Prints', 'tarkey' ), '' ),
		array( 'jeans', __( 'Jeans', 'tarkey' ), tarkey_photo( 'stairs.webp', __( 'Dark indigo jeans with white canvas shoes on concrete steps', 'tarkey' ), array( 'sizes' => '(max-width: 800px) 50vw, 25vw' ) ) ),
	);
	?>
	<section class="wrap range">
		<h2><?php esc_html_e( 'The rest of the rail', 'tarkey' ); ?></h2>
		<ul class="tiles">
			<?php foreach ( $tarkey_tiles as $tarkey_tile ) : ?>
				<?php
				$tarkey_term = get_term_by( 'slug', $tarkey_tile[0], 'product_cat' );
				if ( ! $tarkey_term ) {
					continue;
				}
				$tarkey_pic = $tarkey_tile[2];
				if ( ! $tarkey_pic ) {
					$tarkey_ids = tarkey_ids_in( $tarkey_tile[0], 1 );
					$tarkey_pic = $tarkey_ids ? get_the_post_thumbnail( $tarkey_ids[0], 'woocommerce_single', array( 'alt' => '', 'sizes' => '(max-width: 800px) 50vw, 25vw', 'loading' => 'lazy' ) ) : '';
				}
				?>
				<li><a href="<?php echo esc_url( get_term_link( $tarkey_term ) ); ?>"><span class="tile-pic"><?php echo $tarkey_pic; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="tile-name"><?php echo esc_html( $tarkey_tile[1] ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="wrap picks">
		<div class="head-row">
			<h2><?php esc_html_e( 'Woven, not printed', 'tarkey' ); ?></h2>
			<a class="link" href="<?php echo esc_url( tarkey_category_url( 'check-shirts' ) ); ?>"><?php esc_html_e( 'See all checks', 'tarkey' ); ?></a>
		</div>
		<?php tarkey_product_row( array_merge( tarkey_ids_in( 'check-shirts', 4 ), tarkey_ids_in( 'stripe-shirts', 2 ), tarkey_ids_in( 'double-pocket-shirts', 2 ) ), 'grid grid-4' ); ?>
	</section>
<?php endif; ?>

<section class="make">
	<div class="wrap make-grid">
		<figure class="make-tag"><?php echo tarkey_photo( 'tag.webp', __( 'White Tarkey shirt with its kraft paper tag tied to the button', 'tarkey' ), array( 'sizes' => '(max-width: 800px) 100vw, 40vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
		<div class="make-text">
			<h2><?php esc_html_e( 'Look for the brown tag', 'tarkey' ); ?></h2>
			<dl class="make-list">
				<div><dt><?php esc_html_e( '100% cotton', 'tarkey' ); ?></dt><dd><?php esc_html_e( 'Solid colours come in dobby, a weave with its own small texture.', 'tarkey' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Yarn-dyed', 'tarkey' ); ?></dt><dd><?php esc_html_e( 'Checks and stripes are woven from coloured thread.', 'tarkey' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Double shoulders', 'tarkey' ); ?></dt><dd><?php esc_html_e( 'Two layers of cloth where a shirt takes the strain.', 'tarkey' ); ?></dd></div>
			</dl>
			<?php if ( tarkey_page_url( 'size-guide' ) ) : ?>
				<a class="btn btn-line" href="<?php echo esc_url( tarkey_page_url( 'size-guide' ) ); ?>"><?php esc_html_e( 'Find your size', 'tarkey' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php if ( $tarkey_shop ) : ?>
	<section class="denim">
		<div class="wrap">
			<div class="head-row">
				<h2><?php esc_html_e( 'Jeans for the other half', 'tarkey' ); ?></h2>
				<a class="link" href="<?php echo esc_url( tarkey_category_url( 'jeans' ) ); ?>"><?php esc_html_e( 'See all jeans', 'tarkey' ); ?></a>
			</div>
			<?php tarkey_product_row( tarkey_ids_in( 'jeans', 5 ), 'grid grid-5' ); ?>
		</div>
	</section>
<?php endif; ?>

<section class="wrap floor">
	<h2><?php esc_html_e( 'Straight from the shop floor', 'tarkey' ); ?></h2>
	<ul class="floor-row">
		<?php
		foreach ( array(
			'floor-white.webp'  => __( 'White dobby shirt at the front of a full rail', 'tarkey' ),
			'floor-checks.webp' => __( 'Black and sage check shirts hanging side by side', 'tarkey' ),
			'floor-blue.webp'   => __( 'Powder blue dobby shirt on the rail', 'tarkey' ),
			'floor-stripe.webp' => __( 'Grey stripe shirt on the rail', 'tarkey' ),
		) as $tarkey_file => $tarkey_alt ) :
			?>
			<li><?php echo tarkey_photo( $tarkey_file, $tarkey_alt, array( 'sizes' => '(max-width: 800px) 70vw, 25vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( tarkey_setting( 'instagram' ) ) : ?>
		<a class="link" href="<?php echo esc_url( tarkey_setting( 'instagram' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'More on Instagram', 'tarkey' ); ?></a>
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
