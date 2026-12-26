<?php
/**
 * WooCommerce wrapper: catalogue archives get the boutique layout,
 * single products use WooCommerce's own templates and hooks.
 */
get_header();

if (is_product()) : ?>
<main id="main" class="mt-product-main" style="<?php echo esc_attr(mt_product_style(get_queried_object_id())); ?>">
	<div class="mt-wrap"><?php woocommerce_content(); ?></div>
</main>
<?php
get_footer();
return;
endif;

$term      = is_product_category() ? get_queried_object() : null;
$is_offers = isset($_GET['on_sale']);
$is_search = is_search();
if ($is_search) {
	/* translators: %s: search query */
	$title = sprintf(__('Results for “%s”', 'marina-time'), get_search_query());
} elseif (mt_colour_title()) {
	$title = mt_colour_title();
} elseif ($is_offers) {
	$title = __('Offers', 'marina-time');
} elseif ($term) {
	$title = $term->name;
} else {
	$title = __('All watches', 'marina-time');
}
$stage  = mt_catalogue_stage($term);
$brands = mt_brands();
global $wp_query;
$total = (int) $wp_query->found_posts;
?>
<main id="main" class="mt-shop">
	<header class="ct-top" style="--c:<?php echo esc_attr($stage['bg']); ?>;--i:<?php echo esc_attr($stage['ink']); ?>">
		<div class="mt-wrap ct-top__in">
			<div class="ct-top__copy">
				<?php woocommerce_breadcrumb(); ?>
				<h1><?php echo esc_html($title); ?></h1>
				<?php echo mt_ar($stage['ar']); // phpcs:ignore ?>
				<?php if ($term && $term->description) : ?><p><?php echo esc_html(wp_strip_all_tags($term->description)); ?></p><?php endif; ?>
			</div>
			<?php if ($stage['lead']) : ?><div class="ct-top__stage" aria-hidden="true"><?php echo mt_cutout_img($stage['lead'], 'ct-top__img', false); // phpcs:ignore ?></div><?php endif; ?>
		</div>
	</header>

	<?php if ($brands) : ?>
	<nav class="mt-pills" aria-label="<?php esc_attr_e('Watch houses', 'marina-time'); ?>">
		<div class="mt-wrap mt-pills__inner">
			<a href="<?php echo esc_url(mt_shop()); ?>" class="<?php echo !$term && !$is_offers && !$is_search && !mt_colour_title() ? 'is-active' : ''; ?>"><?php esc_html_e('All brands', 'marina-time'); ?></a>
			<?php foreach ($brands as $brand) : ?>
				<a href="<?php echo esc_url(get_term_link($brand)); ?>" class="<?php echo $term && $term->term_id === $brand->term_id ? 'is-active' : ''; ?>"><?php echo esc_html($brand->name); ?></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url(add_query_arg('on_sale', '1', mt_shop())); ?>" class="<?php echo $is_offers ? 'is-active' : ''; ?>"><?php esc_html_e('Offers', 'marina-time'); ?></a>
		</div>
	</nav>
	<?php endif; ?>

	<?php mt_colour_dots(mt_current_dial()); ?>

	<div class="mt-wrap mt-shop__layout">
		<aside class="mt-filters" id="mt-filters" aria-label="<?php esc_attr_e('Filters', 'marina-time'); ?>">
			<div class="mt-filters__head">
				<strong><?php esc_html_e('Refine', 'marina-time'); ?></strong>
				<button type="button" class="mt-filters__close" data-close-filters aria-label="<?php esc_attr_e('Close filters', 'marina-time'); ?>">×</button>
			</div>

			<?php if ($brands) : ?>
			<details open>
				<summary><?php esc_html_e('Brand', 'marina-time'); ?></summary>
				<ul>
					<?php foreach ($brands as $brand) : ?>
						<li><a class="mt-check<?php echo $term && $term->term_id === $brand->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url($term && $term->term_id === $brand->term_id ? mt_shop() : get_term_link($brand)); ?>"><?php echo esc_html($brand->name); ?><small><?php echo esc_html($brand->count); ?></small></a></li>
					<?php endforeach; ?>
				</ul>
			</details>
			<?php endif; ?>

			<?php foreach (array('display-type' => __('Display', 'marina-time'), 'strap' => __('Strap & bracelet', 'marina-time')) as $attr => $label) :
				if (!taxonomy_exists('pa_' . $attr)) { continue; }
				$terms = get_terms(array('taxonomy' => 'pa_' . $attr, 'hide_empty' => true));
				if (is_wp_error($terms) || !$terms) { continue; } ?>
			<details open>
				<summary><?php echo esc_html($label); ?></summary>
				<ul>
					<?php foreach ($terms as $at) : $link = mt_attr_filter_link($attr, $at->slug); ?>
						<li><a rel="nofollow" class="mt-check<?php echo $link['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url($link['url']); ?>"><?php echo esc_html($at->name); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</details>
			<?php endforeach; ?>

			<details open>
				<summary><?php esc_html_e('Price', 'marina-time'); ?></summary>
				<ul>
					<?php
					$cur_min = isset($_GET['min_price']) ? (int) $_GET['min_price'] : null;
					$cur_max = isset($_GET['max_price']) ? (int) $_GET['max_price'] : null;
					foreach (mt_price_ranges() as $range) :
						$active = $cur_min === $range[0] && ($range[1] ? $cur_max === $range[1] : null === $cur_max);
						$url    = remove_query_arg(array('min_price', 'max_price'), mt_filter_base_url());
						if (!$active) {
							$url = add_query_arg('min_price', $range[0], $url);
							if ($range[1]) {
								$url = add_query_arg('max_price', $range[1], $url);
							}
						} ?>
						<li><a rel="nofollow" class="mt-check<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($range[2]); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</details>

			<div class="mt-filters__help">
				<strong><?php esc_html_e('Need advice?', 'marina-time'); ?></strong>
				<p><?php esc_html_e('Our team can help you compare sizes, movements and straps.', 'marina-time'); ?></p>
				<a class="mt-link" href="<?php echo esc_url(home_url('/#boutique')); ?>"><?php esc_html_e('Contact the boutique', 'marina-time'); ?></a>
			</div>
		</aside>

		<section class="mt-shop__results" aria-label="<?php esc_attr_e('Watches', 'marina-time'); ?>">
			<div class="mt-toolbar">
				<button type="button" class="mt-btn mt-btn--ghost mt-filters__open" data-open-filters aria-controls="mt-filters"><?php esc_html_e('Filters', 'marina-time'); ?></button>
				<span class="mt-toolbar__count"><?php echo esc_html(sprintf(_n('%d watch', '%d watches', $total, 'marina-time'), $total)); ?></span>
				<?php woocommerce_catalog_ordering(); ?>
			</div>

			<?php $chips = mt_active_filters(); if ($chips) : ?>
				<div class="mt-chips">
					<?php foreach ($chips as $chip) : ?>
						<a href="<?php echo esc_url($chip['url']); ?>" rel="nofollow"><?php echo esc_html($chip['label']); ?> <span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e('Remove filter', 'marina-time'); ?></span></a>
					<?php endforeach; ?>
					<a class="mt-chips__clear" href="<?php echo esc_url($term ? get_term_link($term) : mt_shop()); ?>"><?php esc_html_e('Clear all', 'marina-time'); ?></a>
				</div>
			<?php endif; ?>

			<?php woocommerce_output_all_notices(); ?>

			<?php if (woocommerce_product_loop()) : ?>
				<?php woocommerce_product_loop_start(); ?>
				<?php while (have_posts()) : the_post(); wc_get_template_part('content', 'product'); endwhile; ?>
				<?php woocommerce_product_loop_end(); ?>
				<?php woocommerce_pagination(); ?>
			<?php else : ?>
				<div class="mt-empty-state">
					<h2 class="mt-display"><?php esc_html_e('No watches match these filters', 'marina-time'); ?></h2>
					<p><?php esc_html_e('Try removing a filter, or explore the full collection.', 'marina-time'); ?></p>
					<a class="mt-btn" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('View all watches', 'marina-time'); ?></a>
				</div>
			<?php endif; ?>
		</section>
	</div>
	<div class="mt-filters__scrim" data-close-filters hidden></div>
</main>
<?php get_footer(); ?>
