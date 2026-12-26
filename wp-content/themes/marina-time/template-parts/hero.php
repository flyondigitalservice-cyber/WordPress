<?php
if (!defined('ABSPATH')) {
	exit;
}
$featured = array();
if (function_exists('wc_get_products')) {
	$featured = wc_get_products(array('limit' => 4, 'status' => 'publish', 'featured' => true));
	if (count($featured) < 2) {
		$pool = wc_get_products(array('limit' => 24, 'status' => 'publish', 'orderby' => 'date'));
		$pool = array_filter($pool, function ($p) {
			return $p->get_image_id();
		});
		usort($pool, function ($a, $b) {
			return (float) $b->get_price() <=> (float) $a->get_price();
		});
		$featured = array_slice($pool, 0, 4);
	}
}
$count = count($featured);
?>
<section class="mt-hero" aria-label="<?php esc_attr_e('Featured timepieces', 'marina-time'); ?>">
	<div class="mt-hero__glow" aria-hidden="true"></div>
	<div class="mt-wrap mt-hero__grid">
		<div class="mt-hero__copy">
			<span class="mt-eyebrow mt-eyebrow--gold"><?php echo esc_html(mt_mod('hero_eyebrow', 'The multi-brand watch boutique')); ?></span>
			<h1 class="mt-hero__title">
				<span><?php echo esc_html(mt_mod('hero_line1', 'The art of')); ?></span>
				<em><?php echo esc_html(mt_mod('hero_line2', 'keeping time.')); ?></em>
			</h1>
			<p class="mt-hero__text"><?php echo esc_html(mt_mod('hero_text', 'Exceptional timepieces from celebrated watchmakers, chosen with care and presented in Dubai Marina.')); ?></p>
			<div class="mt-hero__cta">
				<a class="mt-btn mt-btn--light" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('Explore the collection', 'marina-time'); ?></a>
				<a class="mt-link mt-link--light" href="#houses"><?php esc_html_e('Discover the houses', 'marina-time'); ?></a>
			</div>
			<?php $brands = mt_brands(); if ($brands) : ?>
				<p class="mt-hero__houses"><?php echo esc_html(implode('  ·  ', wp_list_pluck($brands, 'name'))); ?></p>
			<?php endif; ?>
		</div>

		<?php if ($count) : ?>
		<div class="mt-hero__stage" data-hero>
			<div class="mt-hero__ring" aria-hidden="true"></div>
			<?php foreach (array_values($featured) as $i => $product) :
				$t = mt_product_title($product); ?>
				<figure class="mt-hero__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" <?php echo 0 === $i ? '' : 'aria-hidden="true"'; ?>>
					<a href="<?php echo esc_url($product->get_permalink()); ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>">
						<?php echo wp_get_attachment_image($product->get_image_id(), 'woocommerce_single', false, array('class' => 'mt-hero__watch', 'loading' => 0 === $i ? 'eager' : 'lazy', 'alt' => trim(($t['brand'] ? $t['brand']->name . ' ' : '') . $t['title']))); ?>
					</a>
					<figcaption>
						<span class="mt-eyebrow"><?php echo esc_html($t['brand'] ? $t['brand']->name : ''); ?></span>
						<a href="<?php echo esc_url($product->get_permalink()); ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>"><?php echo esc_html($t['title']); ?></a>
						<span class="mt-hero__price"><?php echo wp_kses_post($product->get_price_html()); ?></span>
					</figcaption>
				</figure>
			<?php endforeach; ?>
			<?php if ($count > 1) : ?>
				<div class="mt-hero__controls">
					<button type="button" data-hero-prev aria-label="<?php esc_attr_e('Previous timepiece', 'marina-time'); ?>">←</button>
					<span class="mt-hero__count" aria-live="polite"><b data-hero-current>01</b> / <?php echo esc_html(str_pad((string) $count, 2, '0', STR_PAD_LEFT)); ?></span>
					<button type="button" data-hero-next aria-label="<?php esc_attr_e('Next timepiece', 'marina-time'); ?>">→</button>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</section>
