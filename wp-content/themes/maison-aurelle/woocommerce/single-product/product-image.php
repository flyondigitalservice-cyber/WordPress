<?php
/**
 * Product gallery: thumbnails + main stage (swipe on touch, hover zoom, lightbox).
 *
 * Keeps WooCommerce's gallery markup (.woocommerce-product-gallery, .images,
 * .woocommerce-product-gallery__image, .wp-post-image) so variation image
 * switching continues to work natively.
 *
 * Override of woocommerce/templates/single-product/product-image.php.
 *
 * @package Maison_Aurelle
 * @version 11.1.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

$main_id = (int) $product->get_image_id();
$ids     = array_values( array_unique( array_filter( array_merge( array( $main_id ), $product->get_gallery_image_ids() ) ) ) );
$name    = $product->get_name();
?>
<div class="woocommerce-product-gallery images ma-gallery-product<?php echo count( $ids ) > 1 ? ' has-thumbs' : ''; ?>" data-gallery>
	<?php echo maison_aurelle_product_badge( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<div class="ma-gallery-product__stage woocommerce-product-gallery__wrapper" data-gallery-stage tabindex="0" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( '%s images', 'maison-aurelle' ), $name ) ); ?>">
		<?php if ( $ids ) : ?>
			<?php foreach ( $ids as $index => $id ) : ?>
				<?php
				$full  = wp_get_attachment_image_src( $id, 'full' );
				$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
				$image = wp_get_attachment_image(
					$id,
					'woocommerce_single',
					false,
					array(
						'class'                   => 0 === $index ? 'wp-post-image' : '',
						'alt'                     => $alt ? $alt : $name,
						'loading'                 => 0 === $index ? 'eager' : 'lazy',
						'fetchpriority'           => 0 === $index ? 'high' : 'auto',
						'sizes'                   => '(min-width: 1024px) 50vw, 100vw',
						'data-large_image'        => $full ? $full[0] : '',
						'data-large_image_width'  => $full ? $full[1] : '',
						'data-large_image_height' => $full ? $full[2] : '',
					)
				);
				?>
				<figure class="ma-gallery-product__slide<?php echo 0 === $index ? ' woocommerce-product-gallery__image' : ''; ?>" data-slide="<?php echo (int) $index; ?>" data-thumb="<?php echo esc_url( (string) wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' ) ); ?>">
					<a href="<?php echo esc_url( $full ? $full[0] : '' ); ?>" class="ma-gallery-product__zoom" data-zoom aria-label="<?php echo esc_attr( sprintf( /* translators: 1: image number, 2: product name. */ __( 'Enlarge image %1$d of %2$s', 'maison-aurelle' ), $index + 1, $name ) ); ?>">
						<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</figure>
			<?php endforeach; ?>
		<?php else : ?>
			<figure class="ma-gallery-product__slide woocommerce-product-gallery__image--placeholder">
				<?php echo wc_placeholder_img( 'woocommerce_single', array( 'class' => 'wp-post-image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</figure>
		<?php endif; ?>
	</div>

	<?php if ( count( $ids ) > 1 ) : ?>
		<div class="ma-gallery-product__thumbs" role="tablist" aria-label="<?php esc_attr_e( 'Product images', 'maison-aurelle' ); ?>">
			<?php foreach ( $ids as $index => $id ) : ?>
				<button type="button" class="ma-gallery-product__thumb<?php echo 0 === $index ? ' is-active' : ''; ?>" role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-goto="<?php echo (int) $index; ?>">
					<?php echo wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %d: image number. */ __( 'Show image %d', 'maison-aurelle' ), $index + 1 ) ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<div class="ma-gallery-product__dots" aria-hidden="true">
			<?php foreach ( $ids as $index => $id ) : ?>
				<span class="<?php echo 0 === $index ? 'is-active' : ''; ?>"></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<button type="button" class="ma-gallery-product__expand ma-icon-btn" data-lightbox-open aria-label="<?php esc_attr_e( 'View images full screen', 'maison-aurelle' ); ?>"><?php maison_aurelle_the_icon( 'zoom' ); ?></button>
</div>

<dialog class="ma-lightbox" data-lightbox aria-label="<?php echo esc_attr( $name ); ?>">
	<button type="button" class="ma-icon-btn ma-lightbox__close" data-close><?php maison_aurelle_the_icon( 'close' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Close', 'maison-aurelle' ); ?></span></button>
	<button type="button" class="ma-icon-btn ma-lightbox__prev" data-lightbox-prev><?php maison_aurelle_the_icon( 'arrow-left' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous image', 'maison-aurelle' ); ?></span></button>
	<img class="ma-lightbox__img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="">
	<button type="button" class="ma-icon-btn ma-lightbox__next" data-lightbox-next><?php maison_aurelle_the_icon( 'arrow' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next image', 'maison-aurelle' ); ?></span></button>
</dialog>
