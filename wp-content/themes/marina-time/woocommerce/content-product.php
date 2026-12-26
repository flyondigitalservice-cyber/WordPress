<?php
/**
 * Product card (retail style): image, BRAND + bag icon, model, price / was / % OFF.
 *
 * @package Marina Time
 */
defined('ABSPATH') || exit;

global $product;
if (empty($product) || !$product->is_visible()) {
	return;
}
$t       = mt_product_title($product);
$gallery = $product->get_gallery_image_ids();
$alt     = trim(($t['brand'] ? $t['brand']->name . ' ' : '') . $t['title']);
$can_add = $product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock();
?>
<li <?php wc_product_class('mt-card', $product); ?> data-brand="<?php echo esc_attr($t['brand'] ? $t['brand']->slug : ''); ?>">
	<a class="mt-card__media<?php echo $gallery ? ' has-alt' : ''; ?>" href="<?php echo esc_url($product->get_permalink()); ?>" tabindex="-1" aria-hidden="true">
		<?php if ($product->is_on_sale()) : ?><span class="mt-badge mt-badge--sale"><?php echo esc_html(mt_card_discount_label($product)); ?></span><?php endif; ?>
		<?php echo $product->get_image('woocommerce_thumbnail', array('class' => 'mt-card__img', 'alt' => $alt)); // phpcs:ignore ?>
		<?php if ($gallery) : ?>
			<?php echo wp_get_attachment_image($gallery[0], 'woocommerce_single', false, array('class' => 'mt-card__img mt-card__img--alt', 'loading' => 'lazy', 'alt' => '')); ?>
		<?php endif; ?>
	</a>
	<?php mt_wish_button($product); ?>
	<div class="mt-card__body">
		<div class="mt-card__row">
			<span class="mt-card__brand"><?php echo esc_html($t['brand'] ? $t['brand']->name : ''); ?></span>
			<?php if ($can_add) : ?>
				<a href="<?php echo esc_url($product->add_to_cart_url()); ?>" data-quantity="1" data-product_id="<?php echo esc_attr($product->get_id()); ?>" data-product_sku="<?php echo esc_attr($product->get_sku()); ?>" class="button add_to_cart_button ajax_add_to_cart mt-cart-icon" rel="nofollow" aria-label="<?php echo esc_attr(sprintf(__('Add %s to bag', 'marina-time'), $alt)); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 5h2.2l2 10.5h10.6l1.9-7.5H7"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/></svg></a>
			<?php endif; ?>
		</div>
		<h3 class="mt-card__title"><a href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo esc_html($t['title']); ?></a></h3>
		<div class="mt-card__price"><?php echo wp_kses_post(mt_price_block($product)); ?></div>
	</div>
</li>
