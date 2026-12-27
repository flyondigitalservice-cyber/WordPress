<?php
/**
 * Marina Time: Arabic headings, page colours, gifts by budget and the
 * colour-led product page.
 */
if (!defined('ABSPATH')) {
	exit;
}

/* -------------------------------------------------------------------------
 * Arabic beside the English headings
 * ---------------------------------------------------------------------- */
function mt_ar($text, $class = '') {
	return $text ? '<span class="ct-ar ' . esc_attr($class) . '" lang="ar" dir="rtl">' . esc_html($text) . '</span>' : '';
}

function mt_brand_ar($slug) {
	$names = array('casio' => 'كاسيو', 'citizen' => 'سيتيزن', 'seiko' => 'سيكو', 'fossil' => 'فوسيل', 'edifice' => 'إديفيس');
	return isset($names[$slug]) ? $names[$slug] : '';
}

/** Section title with optional Arabic, link and intro. */
function mt_title($title, $link = '', $intro = '', $ar = '') {
	echo '<header class="ct-title"><h2>' . ($link ? '<a href="' . esc_url($link) . '">' . esc_html($title) . '</a>' : esc_html($title)) . '</h2>';
	echo mt_ar($ar); // phpcs:ignore
	if ($intro) {
		echo '<p>' . esc_html($intro) . '</p>';
	}
	echo '</header>';
}

/** Product carousel with arrows. */
function mt_carousel($html, $tabs = '') {
	echo '<div class="mt-carousel" data-carousel>' . $tabs; // phpcs:ignore
	echo '<div class="mt-rail" data-rail data-tab-panel>' . $html . '<p class="mt-empty" hidden>' . esc_html__('New pieces from this house are arriving soon.', 'marina-time') . '</p></div>'; // phpcs:ignore
	echo '<button type="button" class="mt-carousel__arrow mt-carousel__arrow--prev" data-rail-prev aria-label="' . esc_attr__('Previous', 'marina-time') . '">←</button>';
	echo '<button type="button" class="mt-carousel__arrow mt-carousel__arrow--next" data-rail-next aria-label="' . esc_attr__('Next', 'marina-time') . '">→</button></div>';
}

/* -------------------------------------------------------------------------
 * Page colour: every catalogue and product page has its own
 * ---------------------------------------------------------------------- */
function mt_house_stage($slug) {
	$houses = array(
		'casio'   => array('bg' => '#4fc9b8', 'soft' => '#cdeeea', 'lead' => 614),
		'citizen' => array('bg' => '#0f7a47', 'ink' => '#ffffff', 'soft' => '#d2ecd9', 'lead' => 1252),
		'seiko'   => array('bg' => '#f2d300', 'soft' => '#f7e9a6', 'lead' => 1464),
		'fossil'  => array('bg' => '#b3201c', 'ink' => '#ffffff', 'soft' => '#f4d9d6', 'lead' => 1988),
		'edifice' => array('bg' => '#1b3f8f', 'ink' => '#ffffff', 'soft' => '#d9e3f2', 'lead' => 2005),
	);
	return (isset($houses[$slug]) ? $houses[$slug] : array('bg' => '#d3ae5c', 'soft' => '#f3e7c9', 'lead' => 1898)) + array('ink' => '#111111');
}

/** Colour, watch and Arabic title for the open catalogue page. Only dial-colour pages are filled with colour. */
function mt_catalogue_stage($term) {
	$calm = array('bg' => '#f3f5f8', 'ink' => '#111111');
	if (is_search()) {
		return $calm + array('lead' => 0, 'ar' => 'نتائج البحث');
	}
	if (mt_current_dial()) {
		return mt_colours()[mt_current_dial()];
	}
	if (mt_current_for()) {
		return $calm + mt_edits()[mt_current_for()];
	}
	if (isset($_GET['on_sale'])) {
		return $calm + array('lead' => 1116, 'ar' => 'عروض');
	}
	return $calm + mt_house_stage($term ? $term->slug : '') + array('ar' => $term ? mt_brand_ar($term->slug) : 'كل الساعات');
}

/** Dial colour of a product, or an empty string. */
function mt_product_dial($id) {
	foreach (mt_dial_map() as $key => $ids) {
		if (in_array((int) $id, array_map('intval', $ids), true)) {
			return $key;
		}
	}
	return '';
}

/** Inline colours for a product page. Black and white dials use their brand's colour. */
function mt_product_style($id) {
	$dial = mt_product_dial($id);
	if ($dial && !in_array($dial, array('black', 'white'), true)) {
		$c = mt_colours()[$dial];
		return '--c:' . $c['bg'] . ';--i:' . $c['ink'] . ';--stage:color-mix(in srgb, ' . $c['bg'] . ' 16%, #fff)';
	}
	$p     = wc_get_product($id);
	$brand = $p ? mt_product_brand($p) : null;
	$h     = mt_house_stage($brand ? $brand->slug : '');
	return '--c:' . $h['soft'] . ';--i:#111;--stage:#f3f5f8';
}

/** More watches with the same dial colour, on the product page. */
function mt_more_in_colour() {
	global $product;
	$id   = $product->get_id();
	$dial = mt_product_dial($id);
	$ids  = $dial ? array_map('intval', mt_dial_map()[$dial]) : array();
	$at   = array_search($id, $ids, true);
	$ids  = array_slice(array_merge(array_slice($ids, $at + 1), array_slice($ids, 0, $at)), 0, 8);
	if (!$ids) {
		return;
	}
	$c = mt_colours()[$dial];
	echo '<section class="ct-more">';
	/* translators: %s: colour name */
	mt_title(sprintf(__('More %s dials', 'marina-time'), mb_strtolower($c['label'])), mt_colour_url($dial), '', $c['ar']);
	mt_carousel(do_shortcode('[products limit="8" columns="4" orderby="post__in" ids="' . implode(',', $ids) . '"]'));
	echo '</section>';
}
add_action('wp', function () {
	if (function_exists('is_product') && is_product()) {
		// The slide-to-zoom layer repaints on every touch move; tapping the photo still opens it large.
		remove_theme_support('wc-product-gallery-zoom');
		// Overview and details sit below the photo and buy buttons, so the photo never has to follow the page.
		remove_action('woocommerce_single_product_summary', 'mt_single_accordions', 45);
		add_action('woocommerce_after_single_product_summary', 'mt_single_accordions', 5);
		remove_action('woocommerce_after_single_product_summary', 'mt_other_houses', 25);
		add_action('woocommerce_after_single_product_summary', 'mt_more_in_colour', 15);
	}
}, 30);

/* -------------------------------------------------------------------------
 * Gifts by budget
 * ---------------------------------------------------------------------- */
function mt_budgets() {
	$counts = get_transient('mt_cache_budgets');
	if (!is_array($counts)) {
		global $wpdb;
		$counts = array();
		foreach (mt_price_ranges() as $r) {
			$counts[] = (int) $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} p ON p.ID = l.product_id WHERE p.post_type = 'product' AND p.post_status = 'publish' AND l.min_price >= %f AND l.min_price <= %f",
				$r[0],
				$r[1] ? $r[1] : 9999999
			));
		}
		set_transient('mt_cache_budgets', $counts, HOUR_IN_SECONDS);
	}
	$out = array();
	foreach (mt_price_ranges() as $i => $r) {
		if (empty($counts[$i])) {
			continue;
		}
		$args  = array('min_price' => $r[0]) + ($r[1] ? array('max_price' => $r[1]) : array());
		$out[] = array('label' => $r[2], 'count' => $counts[$i], 'url' => add_query_arg($args, mt_shop()));
	}
	return $out;
}

/** Four small product links for a style panel. */
function mt_style_picks($ids) {
	echo '<ul class="ct-picks">';
	foreach ($ids as $id) {
		$p = wc_get_product($id);
		if (!$p || 'publish' !== $p->get_status()) {
			continue;
		}
		echo '<li><a href="' . esc_url(get_permalink($id)) . '"><span>' . $p->get_image('woocommerce_thumbnail', array('loading' => 'lazy', 'alt' => $p->get_name())) . '</span><b>' . wp_kses_post(wc_price($p->get_price())) . '</b></a></li>'; // phpcs:ignore
	}
	echo '</ul>';
}
