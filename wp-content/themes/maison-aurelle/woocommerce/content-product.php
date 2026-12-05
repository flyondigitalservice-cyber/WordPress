<?php
/**
 * Product card used in every product loop.
 *
 * Override of woocommerce/templates/content-product.php.
 *
 * @package Maison_Aurelle
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}

$link        = apply_filters( 'woocommerce_loop_product_link', get_the_permalink(), $product );
$gallery     = $product->get_gallery_image_ids();
$secondary   = $gallery ? (int) $gallery[0] : 0;
$sizes       = '(min-width: 1200px) 22vw, (min-width: 768px) 30vw, 46vw';
$heading_tag = ( is_shop() || is_product_taxonomy() || is_search() ) ? 'h2' : 'h3';
$metals      = maison_aurelle_product_metals( $product );
$eyebrow     = maison_aurelle_product_eyebrow( $product );
?>
<li <?php wc_product_class( 'ma-card', $product ); ?>>
	<div class="ma-card__media<?php echo $secondary ? ' has-hover-image' : ''; ?>">
		<a href="<?php echo esc_url( $link ); ?>" class="ma-card__image-link woocommerce-LoopProduct-link" tabindex="-1" aria-hidden="true">
			<?php
			echo $product->get_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'woocommerce_thumbnail',
				array(
					'class' => 'ma-card__img',
					'sizes' => $sizes,
					'alt'   => '',
				)
			);
			if ( $secondary ) {
				echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					$secondary,
					'woocommerce_thumbnail',
					false,
					array(
						'class'   => 'ma-card__img ma-card__img--hover',
						'sizes'   => $sizes,
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
			}
			?>
		</a>
		<?php echo maison_aurelle_product_badge( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php maison_aurelle_wishlist_button( $product->get_id() ); ?>
		<div class="ma-card__actions">
			<?php
			woocommerce_template_loop_add_to_cart(
				array(
					'class' => implode(
						' ',
						array_filter(
							array(
								'ma-card__cta',
								'button',
								'product_type_' . $product->get_type(),
								$product->is_purchasable() && $product->is_in_stock() ? 'add_to_cart_button' : '',
								$product->supports( 'ajax_add_to_cart' ) && $product->is_purchasable() && $product->is_in_stock() ? 'ajax_add_to_cart' : '',
							)
						)
					),
				)
			);
			?>
		</div>
	</div>
	<div class="ma-card__body">
		<?php if ( $eyebrow ) : ?>
			<p class="ma-card__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
		<?php endif; ?>
		<<?php echo esc_html( $heading_tag ); ?> class="ma-card__title woocommerce-loop-product__title">
			<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
		</<?php echo esc_html( $heading_tag ); ?>>
		<div class="ma-card__meta">
			<span class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
			<?php if ( count( $metals ) > 1 ) : ?>
				<ul class="ma-card__metals" aria-label="<?php esc_attr_e( 'Available metals', 'maison-aurelle' ); ?>">
					<?php foreach ( $metals as $metal ) : ?>
						<li class="ma-metal-dot ma-metal-dot--<?php echo esc_attr( $metal->slug ); ?>" title="<?php echo esc_attr( $metal->name ); ?>"><span class="screen-reader-text"><?php echo esc_html( $metal->name ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</li>
