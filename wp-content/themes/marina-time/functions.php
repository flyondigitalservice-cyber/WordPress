<?php
/**
 * Marina Time — luxury multi-brand watch boutique theme.
 */
if (!defined('ABSPATH')) {
	exit;
}

define('MT_VERSION', '4.0.0');

/* -------------------------------------------------------------------------
 * Setup & assets
 * ---------------------------------------------------------------------- */
function mt_setup() {
	load_theme_textdomain('marina-time', get_template_directory() . '/languages');
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo', array('height' => 80, 'width' => 320, 'flex-width' => true, 'flex-height' => true));
	add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
	add_theme_support('woocommerce', array(
		'thumbnail_image_width' => 600,
		'single_image_width'    => 1000,
		'product_grid'          => array('default_columns' => 3, 'default_rows' => 4),
	));
	add_theme_support('wc-product-gallery-zoom');
	add_theme_support('wc-product-gallery-lightbox');
	add_theme_support('wc-product-gallery-slider');
	register_nav_menus(array(
		'primary' => __('Primary navigation', 'marina-time'),
		'footer'  => __('Footer client services', 'marina-time'),
	));
}
add_action('after_setup_theme', 'mt_setup');

function mt_asset_ver($file) {
	$path = get_template_directory() . '/assets/' . $file;
	return file_exists($path) ? MT_VERSION . '.' . filemtime($path) : MT_VERSION;
}

function mt_assets() {
	wp_enqueue_style('mt-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Manrope:wght@300;400;500;600;700&display=swap', array(), null);
	wp_enqueue_style('marina-time', get_stylesheet_uri(), array(), MT_VERSION);
	wp_enqueue_style('mt-theme', get_template_directory_uri() . '/assets/theme.css', array('marina-time'), mt_asset_ver('theme.css'));
	wp_enqueue_script('mt-theme', get_template_directory_uri() . '/assets/theme.js', array(), mt_asset_ver('theme.js'), true);
}
add_action('wp_enqueue_scripts', 'mt_assets', 20);

function mt_preconnect($urls, $type) {
	if ('preconnect' === $type) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array('href' => 'https://fonts.gstatic.com', 'crossorigin');
	}
	return $urls;
}
add_filter('wp_resource_hints', 'mt_preconnect', 10, 2);

/* Mark JS as available early so reveal animations never hide content without JS. */
function mt_js_flag() {
	echo "<script>document.documentElement.classList.add('js');</script>\n";
}
add_action('wp_head', 'mt_js_flag', 1);

function mt_body_classes($classes) {
	if (is_front_page()) {
		$classes[] = 'mt-home-page';
	}
	return $classes;
}
add_filter('body_class', 'mt_body_classes');

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */
function mt_img($file) {
	static $map = null;
	if (null === $map) {
		$path = get_template_directory() . '/assets-map.json';
		$map  = file_exists($path) ? (json_decode((string) file_get_contents($path), true) ?: array()) : array();
	}
	if (isset($map[$file])) {
		return home_url($map[$file]);
	}
	return get_template_directory_uri() . '/assets/' . $file;
}

/** Campaign image at a registered size; falls back to the full file. */
function mt_img_size($file, $size) {
	$url = mt_img($file);
	$ids = get_transient('mt_cache_imgids');
	$ids = is_array($ids) ? $ids : array();
	if (!isset($ids[$url])) {
		$ids[$url] = attachment_url_to_postid($url);
		set_transient('mt_cache_imgids', $ids, DAY_IN_SECONDS);
	}
	$sized = $ids[$url] ? wp_get_attachment_image_url($ids[$url], $size) : '';
	return $sized ? $sized : $url;
}

function mt_shop() {
	return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/?s=&post_type=product');
}

function mt_account_url() {
	return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : wp_login_url();
}

function mt_cart_url() {
	return function_exists('wc_get_cart_url') ? wc_get_cart_url() : mt_shop();
}

function mt_cart_count() {
	return function_exists('WC') && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/** Brand houses = top-level product categories that contain products. */
function mt_brands() {
	static $brands = null;
	if (null !== $brands) {
		return $brands;
	}
	$brands = array();
	if (!taxonomy_exists('product_cat')) {
		return $brands;
	}
	$default = (int) get_option('default_product_cat');
	$terms   = get_terms(array(
		'taxonomy'   => 'product_cat',
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'name',
	));
	if (is_wp_error($terms)) {
		return $brands;
	}
	foreach ($terms as $term) {
		if ($term->term_id === $default || 'uncategorized' === $term->slug) {
			continue;
		}
		$brands[] = $term;
	}
	return $brands;
}

function mt_brand_url($slug) {
	$term = get_term_by('slug', $slug, 'product_cat');
	return $term && !is_wp_error($term) ? get_term_link($term) : add_query_arg(array('s' => $slug, 'post_type' => 'product'), home_url('/'));
}

/** Image for a brand house: category thumbnail → bundled campaign photo → newest product image. */
function mt_brand_image($term, $size = 'large') {
	$thumb = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
	if ($thumb) {
		return array('url' => wp_get_attachment_image_url($thumb, $size), 'type' => 'photo');
	}
	$bundled = array('casio' => 'casio.jpg', 'citizen' => 'citizen.jpg', 'seiko' => 'seiko.jpg');
	if (isset($bundled[$term->slug])) {
		return array('url' => mt_img($bundled[$term->slug]), 'type' => 'photo');
	}
	if (function_exists('wc_get_products')) {
		$products = wc_get_products(array('limit' => 1, 'status' => 'publish', 'category' => array($term->slug), 'orderby' => 'date'));
		if ($products && $products[0]->get_image_id()) {
			return array('url' => wp_get_attachment_image_url($products[0]->get_image_id(), $size), 'type' => 'cutout');
		}
	}
	return array('url' => mt_img('hero.jpg'), 'type' => 'photo');
}

/** First top-level category of a product (its brand house). */
function mt_product_brand($product) {
	if (!$product) {
		return null;
	}
	$ids = $product->get_category_ids();
	foreach ($ids as $id) {
		$term = get_term($id, 'product_cat');
		if ($term && !is_wp_error($term)) {
			while ($term->parent) {
				$parent = get_term($term->parent, 'product_cat');
				if (!$parent || is_wp_error($parent)) {
					break;
				}
				$term = $parent;
			}
			if ('uncategorized' !== $term->slug) {
				return $term;
			}
		}
	}
	return null;
}

/**
 * Display name without the brand prefix (shown separately) and with the
 * "[DEMO]" marker turned into a visible sample badge instead.
 */
function mt_product_title($product) {
	$title = $product->get_name();
	$demo  = false;
	if (0 === strpos($title, '[DEMO]')) {
		$demo  = true;
		$title = trim(substr($title, 6));
	}
	$brand = mt_product_brand($product);
	if ($brand && 0 === stripos($title, $brand->name . ' ')) {
		$title = trim(substr($title, strlen($brand->name) + 1));
	}
	return array('title' => $title, 'demo' => $demo, 'brand' => $brand);
}

function mt_offer_url() {
	$pages = get_pages(array('meta_key' => '_wp_page_template', 'meta_value' => 'page-offers.php', 'number' => 1));
	return $pages ? get_permalink($pages[0]->ID) : add_query_arg('on_sale', '1', mt_shop());
}

function mt_mod($key, $default = '') {
	return get_theme_mod('mt_' . $key, $default);
}

/* -------------------------------------------------------------------------
 * Customizer
 * ---------------------------------------------------------------------- */
function mt_customize($c) {
	$text = 'sanitize_text_field';

	$c->add_section('mt_store', array('title' => __('Boutique details', 'marina-time'), 'priority' => 30));
	$store = array(
		'announcement' => array(__('Announcement bar', 'marina-time'), 'Independent multi-brand watch boutique · Dubai Marina'),
		'location'     => array(__('Boutique location', 'marina-time'), 'Dubai Marina, United Arab Emirates'),
		'email'        => array(__('Contact email', 'marina-time'), ''),
		'phone'        => array(__('Contact phone', 'marina-time'), ''),
		'hours'        => array(__('Opening hours', 'marina-time'), ''),
	);
	foreach ($store as $key => $cfg) {
		$c->add_setting('mt_' . $key, array('default' => $cfg[1], 'sanitize_callback' => 'email' === $key ? 'sanitize_email' : $text));
		$c->add_control('mt_' . $key, array('label' => $cfg[0], 'section' => 'mt_store', 'type' => 'email' === $key ? 'email' : 'text'));
	}

	$c->add_section('mt_hero', array('title' => __('Homepage hero', 'marina-time'), 'priority' => 31));
	$hero = array(
		'hero_eyebrow' => array(__('Eyebrow', 'marina-time'), 'The multi-brand watch boutique'),
		'hero_line1'   => array(__('Headline line 1', 'marina-time'), 'The art of'),
		'hero_line2'   => array(__('Headline line 2 (italic)', 'marina-time'), 'keeping time.'),
		'hero_text'    => array(__('Introduction', 'marina-time'), 'Exceptional timepieces from celebrated watchmakers, chosen with care and presented in Dubai Marina.'),
	);
	foreach ($hero as $key => $cfg) {
		$c->add_setting('mt_' . $key, array('default' => $cfg[1], 'sanitize_callback' => $text));
		$c->add_control('mt_' . $key, array('label' => $cfg[0], 'section' => 'mt_hero', 'type' => 'hero_text' === $key ? 'textarea' : 'text'));
	}

	$c->add_section('mt_promises', array('title' => __('Boutique promises & offer band', 'marina-time'), 'priority' => 32));
	$promises = array(
		1 => array('Curated selection', 'Every piece is chosen for its design, craft and character.'),
		2 => array('Expert guidance', 'Questions about sizing, movements or straps? Our team is here to help.'),
		3 => array('Secure checkout', 'Shop with confidence through an encrypted checkout.'),
	);
	foreach ($promises as $i => $cfg) {
		$c->add_setting('mt_promise_' . $i . '_title', array('default' => $cfg[0], 'sanitize_callback' => $text));
		$c->add_control('mt_promise_' . $i . '_title', array('label' => sprintf(__('Promise %d title', 'marina-time'), $i), 'section' => 'mt_promises'));
		$c->add_setting('mt_promise_' . $i . '_text', array('default' => $cfg[1], 'sanitize_callback' => $text));
		$c->add_control('mt_promise_' . $i . '_text', array('label' => sprintf(__('Promise %d text', 'marina-time'), $i), 'section' => 'mt_promises', 'type' => 'textarea'));
	}
	foreach (array('offer_title' => 'The Offer Edit', 'offer_text' => 'A considered selection of pieces at special prices, for a limited time.', 'offer_url' => '') as $key => $default) {
		$c->add_setting('mt_' . $key, array('default' => $default, 'sanitize_callback' => 'offer_url' === $key ? 'esc_url_raw' : $text));
		$c->add_control('mt_' . $key, array('label' => ucwords(str_replace('_', ' ', $key)), 'section' => 'mt_promises', 'type' => 'offer_url' === $key ? 'url' : 'text'));
	}
}
add_action('customize_register', 'mt_customize');

/* -------------------------------------------------------------------------
 * WooCommerce
 * ---------------------------------------------------------------------- */
/* Show "AED" rather than the Arabic dirham glyph on an English storefront. */
function mt_currency_symbol($symbol, $currency) {
	return 'AED' === $currency ? 'AED' : $symbol;
}
add_filter('woocommerce_currency_symbol', 'mt_currency_symbol', 10, 2);

function mt_wc_hooks() {
	if (!class_exists('WooCommerce')) {
		return;
	}
	remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
	remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
	remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
	remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);

	// Single product summary.
	remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
	add_action('woocommerce_single_product_summary', 'mt_single_title', 5);
	add_action('woocommerce_single_product_summary', 'mt_single_assurance', 35);
	add_action('woocommerce_before_single_product', 'mt_single_breadcrumb', 5);
}
add_action('wp', 'mt_wc_hooks');

function mt_breadcrumb_defaults($args) {
	$args['delimiter']   = '<span class="sep" aria-hidden="true">/</span>';
	$args['wrap_before'] = '<nav class="mt-breadcrumb" aria-label="' . esc_attr__('Breadcrumb', 'marina-time') . '">';
	$args['wrap_after']  = '</nav>';
	$args['home']        = __('Boutique', 'marina-time');
	return $args;
}
add_filter('woocommerce_breadcrumb_defaults', 'mt_breadcrumb_defaults');

function mt_single_breadcrumb() {
	woocommerce_breadcrumb();
}

function mt_single_title() {
	global $product;
	$t = mt_product_title($product);
	echo '<div class="mt-single-head">';
	if ($t['brand']) {
		echo '<a class="mt-eyebrow mt-single-brand" href="' . esc_url(get_term_link($t['brand'])) . '">' . esc_html($t['brand']->name) . '</a>';
	}
	echo '<h1 class="product_title entry-title">' . esc_html($t['title']) . '</h1>';
	if ($product->get_sku()) {
		echo '<span class="mt-ref">' . esc_html__('Ref.', 'marina-time') . ' ' . esc_html(preg_replace('/^DEMO-/', '', $product->get_sku())) . '</span>';
	}
	if ($t['demo']) {
		echo '<span class="mt-sample-note">' . esc_html__('Sample listing: illustrative price and details', 'marina-time') . '</span>';
	}
	echo '</div>';
}

function mt_single_assurance() {
	$email = mt_mod('email');
	echo '<ul class="mt-assurance">';
	echo '<li><span class="mt-assurance__icon" aria-hidden="true">◇</span><div><strong>' . esc_html__('Secure checkout', 'marina-time') . '</strong><span>' . esc_html__('Encrypted payment and order handling.', 'marina-time') . '</span></div></li>';
	echo '<li><span class="mt-assurance__icon" aria-hidden="true">◎</span><div><strong>' . esc_html__('Personal advice', 'marina-time') . '</strong><span>';
	if ($email) {
		echo '<a href="' . esc_url('mailto:' . $email) . '">' . esc_html__('Ask our team about fit, specifications and warranty.', 'marina-time') . '</a>';
	} else {
		echo '<a href="' . esc_url(home_url('/#boutique')) . '">' . esc_html__('Ask our team about fit, specifications and warranty.', 'marina-time') . '</a>';
	}
	echo '</span></div></li>';
	echo '<li><span class="mt-assurance__icon" aria-hidden="true">⌖</span><div><strong>' . esc_html__('The boutique', 'marina-time') . '</strong><span>' . esc_html(mt_mod('location', 'Dubai Marina, United Arab Emirates')) . '</span></div></li>';
	echo '</ul>';
}

function mt_sale_flash() {
	return '<span class="onsale">' . esc_html__('Offer', 'marina-time') . '</span>';
}
add_filter('woocommerce_sale_flash', 'mt_sale_flash');

function mt_related_args($args) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
add_filter('woocommerce_output_related_products_args', 'mt_related_args');

add_filter('woocommerce_product_related_products_heading', function () {
	global $product;
	$brand = $product ? mt_product_brand($product) : null;
	/* translators: %s: brand name */
	return $brand ? sprintf(__('More from %s', 'marina-time'), $brand->name) : __('You may also like', 'marina-time');
});

add_filter('loop_shop_columns', function () {
	return 3;
});
add_filter('loop_shop_per_page', function () {
	return 12;
});

function mt_add_to_cart_text($text, $product) {
	if ($product && $product->is_purchasable() && $product->is_in_stock() && $product->is_type('simple')) {
		return __('Add to bag', 'marina-time');
	}
	return $text;
}
add_filter('woocommerce_product_add_to_cart_text', 'mt_add_to_cart_text', 10, 2);
add_filter('woocommerce_product_single_add_to_cart_text', function () {
	return __('Add to bag', 'marina-time');
});

/* ?on_sale=1 limits the catalogue to genuine WooCommerce sale products. */
function mt_sale_query($q) {
	if (isset($_GET['on_sale']) && '1' === sanitize_text_field(wp_unslash($_GET['on_sale']))) {
		$q->set('post__in', array_merge(array(0), wc_get_product_ids_on_sale()));
	}
}
add_action('woocommerce_product_query', 'mt_sale_query');

function mt_cart_fragment($fragments) {
	$fragments['span.mt-bag-count'] = '<span class="mt-bag-count">' . esc_html(mt_cart_count()) . '</span>';
	$fragments['b.mt-bag-count']    = '<b class="mt-bag-count">' . esc_html(mt_cart_count()) . '</b>';
	return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'mt_cart_fragment');

/* -------------------------------------------------------------------------
 * Catalogue filters (native WooCommerce query vars)
 * ---------------------------------------------------------------------- */
function mt_filter_base_url() {
	$url = remove_query_arg(array('paged', 'product-page'));
	return preg_replace('#/page/\d+/?#', '/', $url);
}

/** Toggle one attribute term in a filter_{attr} query var. */
function mt_attr_filter_link($attr, $slug) {
	$key     = 'filter_' . $attr;
	$current = isset($_GET[$key]) ? array_filter(explode(',', sanitize_text_field(wp_unslash($_GET[$key])))) : array();
	$active  = in_array($slug, $current, true);
	$next    = $active ? array_diff($current, array($slug)) : array_merge($current, array($slug));
	$url     = mt_filter_base_url();
	$url     = $next ? add_query_arg($key, implode(',', $next), $url) : remove_query_arg($key, $url);
	return array('url' => $url, 'active' => $active);
}

function mt_price_ranges() {
	return array(
		array(0, 250, __('Under AED 250', 'marina-time')),
		array(250, 1000, __('AED 250 to 1,000', 'marina-time')),
		array(1000, 2500, __('AED 1,000 to 2,500', 'marina-time')),
		array(2500, 0, __('AED 2,500 and above', 'marina-time')),
	);
}

function mt_active_filters() {
	$chips = array();
	foreach (array('display-type', 'strap') as $attr) {
		$key = 'filter_' . $attr;
		if (empty($_GET[$key])) {
			continue;
		}
		foreach (array_filter(explode(',', sanitize_text_field(wp_unslash($_GET[$key])))) as $slug) {
			$term    = get_term_by('slug', $slug, 'pa_' . $attr);
			$link    = mt_attr_filter_link($attr, $slug);
			$chips[] = array('label' => $term ? $term->name : $slug, 'url' => $link['url']);
		}
	}
	if (isset($_GET['min_price']) || isset($_GET['max_price'])) {
		$chips[] = array('label' => __('Price range', 'marina-time'), 'url' => remove_query_arg(array('min_price', 'max_price'), mt_filter_base_url()));
	}
	if (isset($_GET['on_sale'])) {
		$chips[] = array('label' => __('Offers', 'marina-time'), 'url' => remove_query_arg('on_sale', mt_filter_base_url()));
	}
	return $chips;
}

/* -------------------------------------------------------------------------
 * Navigation fallback (used until a Primary menu is assigned)
 * ---------------------------------------------------------------------- */
function mt_default_nav() {
	$brands = mt_brands();
	?>
	<ul class="mt-nav__list">
		<li><a href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('Watches', 'marina-time'); ?></a></li>
		<li class="mt-nav__has-menu">
			<button type="button" class="mt-nav__trigger" aria-expanded="false"><?php esc_html_e('Brands', 'marina-time'); ?><span aria-hidden="true">+</span></button>
			<div class="mt-mega">
				<div class="mt-mega__inner">
					<div class="mt-mega__intro">
						<span class="mt-eyebrow"><?php esc_html_e('The houses', 'marina-time'); ?></span>
						<p><?php esc_html_e('Explore every watchmaker represented in our boutique.', 'marina-time'); ?></p>
						<a class="mt-link" href="<?php echo esc_url(mt_shop()); ?>"><?php esc_html_e('View all watches', 'marina-time'); ?></a>
					</div>
					<ul class="mt-mega__brands">
						<?php foreach ($brands as $brand) : ?>
							<li><a href="<?php echo esc_url(get_term_link($brand)); ?>"><span><?php echo esc_html($brand->name); ?></span><small><?php echo esc_html(sprintf(_n('%d piece', '%d pieces', $brand->count, 'marina-time'), $brand->count)); ?></small></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</li>
		<li><a href="<?php echo esc_url(add_query_arg('orderby', 'date', mt_shop())); ?>"><?php esc_html_e('New arrivals', 'marina-time'); ?></a></li>
		<li><a href="<?php echo esc_url(mt_offer_url()); ?>"><?php esc_html_e('Offers', 'marina-time'); ?></a></li>
		<li><a href="<?php echo esc_url(home_url('/#boutique')); ?>"><?php esc_html_e('Boutique', 'marina-time'); ?></a></li>
	</ul>
	<?php
}

/* Breadcrumbs: show the clean product name (no "[DEMO]" prefix). */
function mt_breadcrumb_clean($crumbs) {
	foreach ($crumbs as $i => $crumb) {
		if (isset($crumb[0]) && 0 === strpos($crumb[0], '[DEMO]')) {
			$crumbs[$i][0] = trim(substr($crumb[0], 6));
		}
	}
	return $crumbs;
}
add_filter('woocommerce_get_breadcrumb', 'mt_breadcrumb_clean');

require_once get_template_directory() . '/inc/boutique.php';
require_once get_template_directory() . '/inc/mobile.php';
require_once get_template_directory() . '/inc/retail.php';
require_once get_template_directory() . '/inc/cutout.php';
require_once get_template_directory() . '/inc/colour.php';
require_once get_template_directory() . '/inc/pages.php';
