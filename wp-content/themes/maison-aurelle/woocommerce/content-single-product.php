<?php
/**
 * Single product content.
 *
 * Override of woocommerce/templates/content-single-product.php.
 *
 * @package Maison_Aurelle
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'ma-product', $product ); ?>>
	<div class="ma-product__top ma-container">
		<?php woocommerce_breadcrumb(); ?>
		<div class="ma-product__grid">
			<div class="ma-product__gallery">
				<?php do_action( 'woocommerce_before_single_product_summary' ); ?>
			</div>
			<div class="summary entry-summary ma-product__summary">
				<div class="ma-product__summary-inner">
					<?php do_action( 'woocommerce_single_product_summary' ); ?>
				</div>
			</div>
		</div>
	</div>

	<?php do_action( 'woocommerce_after_single_product_summary' ); ?>
</div>

<?php do_action( 'woocommerce_after_single_product' ); ?>
