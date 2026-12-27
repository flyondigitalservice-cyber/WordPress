<?php
/**
 * Marina Time 5 — homepage slider, conversion features and the enhanced product page.
 */
if (!defined('ABSPATH')) {
	exit;
}

/* -------------------------------------------------------------------------
 * Customizer: slides, trust strip, WhatsApp, policies, spotlight
 * ---------------------------------------------------------------------- */
function mt_slide_defaults() {
	return array(
		1 => array('image' => 'hero.jpg', 'brand' => 'citizen', 'eyebrow' => 'Citizen', 'title' => 'Quiet precision.', 'text' => 'Refined dials and sculpted steel for every day.', 'button' => 'Shop Citizen'),
		2 => array('image' => 'casio.jpg', 'brand' => 'casio', 'eyebrow' => 'Casio', 'title' => 'World time, every day.', 'text' => 'Icons of digital design, built to keep up with you.', 'button' => 'Shop Casio'),
		3 => array('image' => 'seiko.jpg', 'brand' => 'seiko', 'eyebrow' => 'Seiko', 'title' => 'Mechanical character.', 'text' => 'Automatic movements with a sense of adventure.', 'button' => 'Shop Seiko'),
		4 => array('image' => 'srpe53-side.jpg', 'brand' => '_offers', 'eyebrow' => 'The Offer Edit', 'title' => 'Selected pieces, special prices.', 'text' => 'A limited selection across our houses.', 'button' => 'Shop offers'),
	);
}

function mt_customize_v5($c) {
	$text = 'sanitize_text_field';

	$c->add_section('mt_slider', array('title' => __('Homepage slider', 'marina-time'), 'priority' => 29, 'description' => __('Leave an image empty to use the bundled campaign photo. Leave a link empty to use the brand or offers page.', 'marina-time')));
	foreach (mt_slide_defaults() as $i => $d) {
		$c->add_setting("mt_slide{$i}_image", array('sanitize_callback' => 'esc_url_raw'));
		$c->add_control(new WP_Customize_Image_Control($c, "mt_slide{$i}_image", array('label' => sprintf(__('Slide %d image', 'marina-time'), $i), 'section' => 'mt_slider')));
		foreach (array('eyebrow' => 'Eyebrow', 'title' => 'Headline', 'text' => 'Text', 'button' => 'Button label') as $k => $label) {
			$c->add_setting("mt_slide{$i}_{$k}", array('default' => $d[$k], 'sanitize_callback' => $text));
			$c->add_control("mt_slide{$i}_{$k}", array('label' => sprintf('%s %d — %s', __('Slide', 'marina-time'), $i, $label), 'section' => 'mt_slider'));
		}
		$c->add_setting("mt_slide{$i}_url", array('sanitize_callback' => 'esc_url_raw'));
		$c->add_control("mt_slide{$i}_url", array('label' => sprintf(__('Slide %d link', 'marina-time'), $i), 'section' => 'mt_slider', 'type' => 'url'));
	}
	$c->add_setting('mt_slider_autoplay', array('default' => true, 'sanitize_callback' => 'wp_validate_boolean'));
	$c->add_control('mt_slider_autoplay', array('label' => __('Autoplay slides (pauses on hover, with a pause button)', 'marina-time'), 'section' => 'mt_slider', 'type' => 'checkbox'));

	$c->add_section('mt_trust', array('title' => __('Trust strip & customer service', 'marina-time'), 'priority' => 33, 'description' => __('Only state services you actually provide.', 'marina-time')));
	$usp = array(
		1 => array('Delivery across the UAE', 'Shipped from Dubai Marina'),
		2 => array('Secure checkout', 'Encrypted payment'),
		3 => array('Expert advice', 'Talk to our watch team'),
		4 => array('Visit the boutique', 'Try before you buy'),
	);
	foreach ($usp as $i => $d) {
		$c->add_setting("mt_usp{$i}_title", array('default' => $d[0], 'sanitize_callback' => $text));
		$c->add_control("mt_usp{$i}_title", array('label' => sprintf(__('Trust item %d title', 'marina-time'), $i), 'section' => 'mt_trust'));
		$c->add_setting("mt_usp{$i}_text", array('default' => $d[1], 'sanitize_callback' => $text));
		$c->add_control("mt_usp{$i}_text", array('label' => sprintf(__('Trust item %d text', 'marina-time'), $i), 'section' => 'mt_trust'));
	}
	$c->add_setting('mt_whatsapp', array('default' => '', 'sanitize_callback' => $text));
	$c->add_control('mt_whatsapp', array('label' => __('WhatsApp number (international format, e.g. 971501234567)', 'marina-time'), 'section' => 'mt_trust'));
	$c->add_setting('mt_delivery_text', array('default' => '', 'sanitize_callback' => 'wp_kses_post'));
	$c->add_control('mt_delivery_text', array('label' => __('Product page: Delivery & returns text', 'marina-time'), 'section' => 'mt_trust', 'type' => 'textarea'));
	$c->add_setting('mt_warranty_text', array('default' => '', 'sanitize_callback' => 'wp_kses_post'));
	$c->add_control('mt_warranty_text', array('label' => __('Product page: Warranty text', 'marina-time'), 'section' => 'mt_trust', 'type' => 'textarea'));

	$c->add_section('mt_spotlight', array('title' => __('Homepage brand spotlight', 'marina-time'), 'priority' => 34));
	$c->add_setting('mt_spotlight_brand', array('default' => 'citizen', 'sanitize_callback' => 'sanitize_title'));
	$c->add_control('mt_spotlight_brand', array('label' => __('Brand category slug to feature', 'marina-time'), 'section' => 'mt_spotlight'));
	$c->add_setting('mt_spotlight_title', array('default' => 'Crafted to be worn for a lifetime.', 'sanitize_callback' => $text));
	$c->add_control('mt_spotlight_title', array('label' => __('Spotlight headline', 'marina-time'), 'section' => 'mt_spotlight'));
	$c->add_setting('mt_spotlight_text', array('default' => 'Discover pieces that balance quiet design with precise, dependable movements.', 'sanitize_callback' => $text));
	$c->add_control('mt_spotlight_text', array('label' => __('Spotlight text', 'marina-time'), 'section' => 'mt_spotlight', 'type' => 'textarea'));
}
add_action('customize_register', 'mt_customize_v5', 20);

/* -------------------------------------------------------------------------
 * Data helpers
 * ---------------------------------------------------------------------- */
function mt_whatsapp_url($message = '') {
	$num = preg_replace('/\D/', '', (string) mt_mod('whatsapp'));
	if (!$num) {
		return '';
	}
	return 'https://wa.me/' . $num . ($message ? '?text=' . rawurlencode($message) : '');
}

/** Largest real sale discount in percent across published products. */
function mt_max_discount() {
	if (!function_exists('wc_get_product_ids_on_sale')) {
		return 0;
	}
	$max = 0;
	foreach (array_slice(wc_get_product_ids_on_sale(), 0, 100) as $id) {
		$p = wc_get_product($id);
		if (!$p || 'publish' !== $p->get_status()) {
			continue;
		}
		$max = max($max, mt_discount_percent($p));
	}
	return $max;
}

function mt_discount_percent($product) {
	if (!$product || !$product->is_on_sale() || !$product->is_type('simple')) {
		return 0;
	}
	$reg  = (float) $product->get_regular_price();
	$sale = (float) $product->get_sale_price();
	return ($reg > 0 && $sale > 0 && $sale < $reg) ? (int) round(100 * ($reg - $sale) / $reg) : 0;
}

function mt_hero_slides() {
	$slides = array();
	$brands = wp_list_pluck(mt_brands(), 'slug');
	foreach (mt_slide_defaults() as $i => $d) {
		$title = mt_mod("slide{$i}_title", $d['title']);
		if ('_offers' === $d['brand']) {
			if (!function_exists('wc_get_product_ids_on_sale') || !wc_get_product_ids_on_sale()) {
				continue;
			}
			$url = mt_offer_url();
			$max = mt_max_discount();
			if ($max && $title === $d['title']) {
				/* translators: %d: percentage */
				$title = sprintf(__('Up to %d%% off selected pieces.', 'marina-time'), $max);
			}
		} else {
			if (!in_array($d['brand'], $brands, true) && !mt_mod("slide{$i}_url")) {
				continue;
			}
			$url = mt_brand_url($d['brand']);
		}
		$slides[] = array(
			'image'   => mt_mod("slide{$i}_image") ? mt_mod("slide{$i}_image") : mt_img($d['image']),
			'eyebrow' => mt_mod("slide{$i}_eyebrow", $d['eyebrow']),
			'title'   => $title,
			'text'    => mt_mod("slide{$i}_text", $d['text']),
			'button'  => mt_mod("slide{$i}_button", $d['button']),
			'url'     => mt_mod("slide{$i}_url") ? mt_mod("slide{$i}_url") : $url,
		);
	}
	return $slides;
}

/**
 * Specifications parsed from "Label: value" list items in the description,
 * merged with product attributes.
 */
function mt_product_specs($product) {
	$specs = array();
	$html  = $product->get_description();
	if ($html && preg_match_all('#<li[^>]*>\s*(?:<(?:strong|b)>)?\s*([^<:]{2,40}?)\s*(?:</(?:strong|b)>)?\s*:\s*(?:</(?:strong|b)>)?\s*(.+?)</li>#is', $html, $m, PREG_SET_ORDER)) {
		foreach ($m as $row) {
			$specs[trim(wp_strip_all_tags($row[1]))] = trim(wp_strip_all_tags($row[2]));
		}
	}
	foreach ($product->get_attributes() as $attr) {
		if (!$attr->get_visible()) {
			continue;
		}
		$label = wc_attribute_label($attr->get_name());
		$value = $attr->is_taxonomy() ? implode(', ', wc_get_product_terms($product->get_id(), $attr->get_name(), array('fields' => 'names'))) : implode(', ', $attr->get_options());
		if (!$value || isset($specs[$label]) || ('Display type' === $label && isset($specs['Display']))) {
			continue;
		}
		$dupe = false;
		foreach ($specs as $existing) {
			if (false !== stripos($existing, $value) || false !== stripos($value, $existing)) {
				$dupe = true;
				break;
			}
		}
		if (!$dupe) {
			$specs[$label] = $value;
		}
	}
	return $specs;
}

/* -------------------------------------------------------------------------
 * Product cards: real discount badge
 * ---------------------------------------------------------------------- */
function mt_card_discount_label($product) {
	$pct = mt_discount_percent($product);
	return $pct ? '−' . $pct . '%' : __('Offer', 'marina-time');
}

/* -------------------------------------------------------------------------
 * Single product page
 * ---------------------------------------------------------------------- */
function mt_single_hooks_v5() {
	if (!is_product()) {
		return;
	}
	remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
	remove_action('woocommerce_single_product_summary', 'mt_single_assurance', 35);
	remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
	add_action('woocommerce_single_product_summary', 'mt_single_savings', 11);
	add_action('woocommerce_single_product_summary', 'mt_single_highlights', 21);
	add_action('woocommerce_single_product_summary', 'mt_single_stock_line', 25);
	add_action('woocommerce_after_add_to_cart_button', 'mt_buy_now_button', 5);
	add_action('woocommerce_single_product_summary', 'mt_single_enquire', 32);
	add_action('woocommerce_single_product_summary', 'mt_single_assurance_v5', 35);
	add_action('woocommerce_single_product_summary', 'mt_single_accordions', 45);
	add_action('woocommerce_single_product_summary', 'mt_single_share', 50);
	add_action('woocommerce_after_single_product_summary', 'mt_other_houses', 25);
	add_action('woocommerce_after_single_product', 'mt_sticky_bar', 5);
	add_action('woocommerce_after_single_product', 'mt_recently_viewed_section', 10);
}
add_action('wp', 'mt_single_hooks_v5', 20);

function mt_single_savings() {
	global $product;
	$pct = mt_discount_percent($product);
	if (!$pct) {
		return;
	}
	$save = (float) $product->get_regular_price() - (float) $product->get_sale_price();
	/* translators: 1: amount, 2: percent */
	echo '<p class="mt-savings">' . wp_kses_post(sprintf(__('You save %1$s (%2$d%%)', 'marina-time'), wc_price($save), $pct)) . '</p>';
}

function mt_single_highlights() {
	global $product;
	$specs = mt_product_specs($product);
	if (!$specs) {
		return;
	}
	$pick = array();
	foreach (array('Movement', 'Display', 'Case diameter', 'Case size', 'Water resistance', 'Battery life', 'Power reserve', 'Bracelet', 'Strap', 'Crystal', 'Functions') as $key) {
		foreach ($specs as $label => $value) {
			if (0 === stripos($label, $key) && !isset($pick[$label])) {
				$pick[$label] = $value;
			}
		}
		if (count($pick) >= 4) {
			break;
		}
	}
	if (!$pick) {
		$pick = array_slice($specs, 0, 4, true);
	}
	echo '<dl class="mt-highlights">';
	foreach ($pick as $label => $value) {
		$short = strlen($value) > 34 ? rtrim(mb_substr($value, 0, 32)) . '…' : $value;
		echo '<div><dt>' . esc_html($label) . '</dt><dd title="' . esc_attr($value) . '">' . esc_html($short) . '</dd></div>';
	}
	echo '</dl>';
}

function mt_single_stock_line() {
	global $product;
	if (!$product->is_in_stock()) {
		return;
	}
	$qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
	echo '<p class="mt-stock"><span class="mt-stock__dot" aria-hidden="true"></span>';
	if ($qty > 0 && $qty <= 3) {
		/* translators: %d: stock quantity */
		echo esc_html(sprintf(_n('Only %d left in stock', 'Only %d left in stock', $qty, 'marina-time'), $qty));
	} else {
		esc_html_e('In stock', 'marina-time');
	}
	echo '</p>';
}

function mt_buy_now_button() {
	global $product;
	if (!$product || !$product->is_type('simple') || !$product->is_purchasable() || !$product->is_in_stock()) {
		return;
	}
	echo '<button type="submit" name="mt_buy_now" value="' . esc_attr($product->get_id()) . '" class="button alt mt-buy-now">' . esc_html__('Buy now', 'marina-time') . '</button>';
}

/* "Buy now" adds the product, then goes straight to checkout. */
function mt_buy_now_prepare() {
	if (!empty($_REQUEST['mt_buy_now']) && empty($_REQUEST['add-to-cart'])) {
		$_REQUEST['add-to-cart'] = absint($_REQUEST['mt_buy_now']);
	}
}
add_action('wp_loaded', 'mt_buy_now_prepare', 15);

function mt_buy_now_redirect($url) {
	if (!empty($_REQUEST['mt_buy_now']) && function_exists('wc_get_checkout_url')) {
		return wc_get_checkout_url();
	}
	return $url;
}
add_filter('woocommerce_add_to_cart_redirect', 'mt_buy_now_redirect', 99);

function mt_single_enquire() {
	global $product;
	$t   = mt_product_title($product);
	$msg = sprintf(__('Hello, I am interested in %1$s %2$s: %3$s', 'marina-time'), $t['brand'] ? $t['brand']->name : '', $t['title'], $product->get_permalink());
	$wa  = mt_whatsapp_url($msg);
	$email = mt_mod('email');
	if (!$wa && !$email) {
		return;
	}
	echo '<div class="mt-enquire">';
	if ($wa) {
		echo '<a class="mt-btn mt-btn--ghost mt-btn--wa" href="' . esc_url($wa) . '" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3Z"/></svg>' . esc_html__('Ask on WhatsApp', 'marina-time') . '</a>';
	} elseif ($email) {
		echo '<a class="mt-btn mt-btn--ghost" href="' . esc_url('mailto:' . $email . '?subject=' . rawurlencode($t['title'])) . '">' . esc_html__('Ask about this watch', 'marina-time') . '</a>';
	}
	echo '</div>';
}

function mt_single_assurance_v5() {
	$items = array();
	for ($i = 1; $i <= 3; $i++) {
		$title = mt_mod("usp{$i}_title", array(1 => 'Delivery across the UAE', 2 => 'Secure checkout', 3 => 'Expert advice')[$i]);
		$text  = mt_mod("usp{$i}_text", array(1 => 'Shipped from Dubai Marina', 2 => 'Encrypted payment', 3 => 'Talk to our watch team')[$i]);
		if ($title) {
			$items[] = array($title, $text);
		}
	}
	if (!$items) {
		return;
	}
	$icons = array('M3 7h11v9H3zM14 10h4l3 3v3h-7zM6.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3ZM17.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z', 'M6 10V8a6 6 0 0 1 12 0v2M5 10h14v11H5zM12 14v3', 'M4 5h16v11H8l-4 4z');
	echo '<ul class="mt-assure">';
	foreach ($items as $k => $it) {
		echo '<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="' . esc_attr($icons[$k % 3]) . '"/></svg><div><strong>' . esc_html($it[0]) . '</strong><span>' . esc_html($it[1]) . '</span></div></li>';
	}
	echo '</ul>';
}

function mt_single_accordions() {
	global $product;
	$sections = array();

	if ($product->get_description()) {
		$desc = preg_replace('#<h3>\s*Specifications\s*</h3>\s*<ul>.*?</ul>#is', '', $product->get_description());
		$sections['overview'] = array(__('Overview', 'marina-time'), wpautop(wp_kses_post($desc)), true);
	}
	$specs = mt_product_specs($product);
	$t     = mt_product_title($product);
	if ($t['brand']) {
		$specs = array(__('Brand', 'marina-time') => $t['brand']->name) + $specs;
	}
	if ($product->get_sku()) {
		$specs[__('Reference', 'marina-time')] = preg_replace('/^DEMO-/', '', $product->get_sku());
	}
	if ($specs) {
		$rows = '';
		foreach ($specs as $label => $value) {
			$rows .= '<tr><th scope="row">' . esc_html($label) . '</th><td>' . esc_html($value) . '</td></tr>';
		}
		$sections['specs'] = array(__('Specifications', 'marina-time'), '<table class="mt-spec-table">' . $rows . '</table>', false);
	}
	if (mt_mod('delivery_text')) {
		$sections['delivery'] = array(__('Delivery & returns', 'marina-time'), wpautop(wp_kses_post(mt_mod('delivery_text'))), false);
	}
	if (mt_mod('warranty_text')) {
		$sections['warranty'] = array(__('Warranty', 'marina-time'), wpautop(wp_kses_post(mt_mod('warranty_text'))), false);
	}
	if (comments_open($product->get_id()) && 'yes' === get_option('woocommerce_enable_reviews', 'yes')) {
		ob_start();
		comments_template();
		/* translators: %d: review count */
		$sections['reviews'] = array(sprintf(__('Reviews (%d)', 'marina-time'), $product->get_review_count()), ob_get_clean(), false);
	}

	if (!$sections) {
		return;
	}
	echo '<div class="mt-accordions">';
	foreach ($sections as $key => $s) {
		echo '<details class="mt-acc mt-acc--' . esc_attr($key) . '"' . ($s[2] ? ' open' : '') . '><summary>' . esc_html($s[0]) . '</summary><div class="mt-acc__body">' . $s[1] . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts / WooCommerce templates.
	}
	echo '</div>';
}

function mt_single_share() {
	global $product;
	$url   = $product->get_permalink();
	$title = wp_strip_all_tags($product->get_name());
	echo '<div class="mt-share">';
	echo '<a href="' . esc_url('https://wa.me/?text=' . rawurlencode($title . ' ' . $url)) . '" target="_blank" rel="noopener" class="mt-share__wa"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3Z"/></svg>' . esc_html__('Share on WhatsApp', 'marina-time') . '</a>';
	echo '<a href="' . esc_url('mailto:?subject=' . rawurlencode($title) . '&body=' . rawurlencode($url)) . '">' . esc_html__('Email', 'marina-time') . '</a>';
	echo '<button type="button" data-copy-link="' . esc_attr($url) . '">' . esc_html__('Copy link', 'marina-time') . '</button>';
	echo '</div>';
}

function mt_other_houses() {
	global $product;
	$brand  = mt_product_brand($product);
	$others = array();
	foreach (mt_brands() as $b) {
		if (!$brand || $b->term_id !== $brand->term_id) {
			$others[] = $b->slug;
		}
	}
	if (!$others) {
		return;
	}
	echo '<section class="mt-other-houses"><header class="mt-rail-head"><h2>' . esc_html__('Explore other houses', 'marina-time') . '</h2><div class="mt-rail-nav"><button type="button" data-rail-prev aria-label="' . esc_attr__('Previous', 'marina-time') . '">←</button><button type="button" data-rail-next aria-label="' . esc_attr__('Next', 'marina-time') . '">→</button></div></header><div class="mt-rail" data-rail>';
	echo do_shortcode('[products limit="10" columns="4" orderby="rand" category="' . esc_attr(implode(',', $others)) . '"]');
	echo '</div></section>';
}

function mt_sticky_bar() {
	global $product;
	if (!$product || !$product->is_purchasable() || !$product->is_in_stock()) {
		return;
	}
	$t = mt_product_title($product);
	echo '<div class="mt-sticky-buy" data-sticky-buy aria-hidden="true">';
	echo '<div class="mt-wrap mt-sticky-buy__inner">';
	echo wp_get_attachment_image($product->get_image_id(), 'thumbnail', false, array('class' => 'mt-sticky-buy__img', 'alt' => ''));
	echo '<div class="mt-sticky-buy__info"><span class="mt-eyebrow mt-eyebrow--gold">' . esc_html($t['brand'] ? $t['brand']->name : '') . '</span><strong>' . esc_html($t['title']) . '</strong></div>';
	echo '<span class="mt-sticky-buy__price">' . wp_kses_post($product->get_price_html()) . '</span>';
	echo '<button type="button" class="mt-btn" data-sticky-add tabindex="-1">' . esc_html__('Add to bag', 'marina-time') . '</button>';
	echo '</div></div>';

	// Data for the browser-local "Recently viewed" list.
	$data = array(
		'id'    => $product->get_id(),
		'brand' => $t['brand'] ? $t['brand']->name : '',
		'title' => $t['title'],
		'url'   => $product->get_permalink(),
		'img'   => wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail'),
		'price' => wp_strip_all_tags(html_entity_decode(wc_price($product->get_price()))),
	);
	echo '<script type="application/json" id="mt-viewed-data">' . wp_json_encode($data) . '</script>';
}

function mt_recently_viewed_section() {
	echo '<section class="mt-recent" data-recent hidden><div class="mt-wrap"><header class="mt-rail-head"><h2>' . esc_html__('Recently viewed', 'marina-time') . '</h2></header><ul class="mt-recent__list" data-recent-list></ul></div></section>';
}

/* Floating WhatsApp button */
function mt_floating_whatsapp() {
	/* translators: %s site name */
	$wa = mt_whatsapp_url(sprintf(__('Hello %s, I have a question about a watch.', 'marina-time'), get_bloginfo('name')));
	if (!$wa || is_checkout()) {
		return;
	}
	echo '<a class="mt-wa-float" href="' . esc_url($wa) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__('Chat with us on WhatsApp', 'marina-time') . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3Z"/></svg></a>';
}
add_action('wp_footer', 'mt_floating_whatsapp', 5);
