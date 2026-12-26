<?php
/**
 * Marina Time 6 — mobile-first experience: art-directed slider, stories,
 * watch finder, wishlist, lookbook and the app-style tab bar.
 */
if (!defined('ABSPATH')) {
	exit;
}

/* -------------------------------------------------------------------------
 * Slides (each with dedicated desktop + mobile artwork)
 * ---------------------------------------------------------------------- */
function mt_slides_config() {
	return array(
		1 => array('key' => 'moments', 'link' => 'brand:casio', 'eyebrow' => 'Casio', 'title' => 'Making moments that matter', 'button' => 'Shop Casio', 'alt' => 'Casio two-tone multi-dial watch on a wooden table'),
		2 => array('key' => 'citizen', 'link' => 'brand:citizen', 'eyebrow' => 'Citizen', 'title' => 'Quiet precision', 'button' => 'Shop Citizen', 'alt' => 'Citizen watch with a black textured dial against clouds'),
		3 => array('key' => 'ae1200', 'link' => 'sku:DEMO-ae-1200whd-1av', 'eyebrow' => 'Casio World Time', 'title' => 'AE-1200WHD — the world on your wrist', 'button' => 'View the watch', 'alt' => 'Casio AE-1200WHD world time digital watch'),
		4 => array('key' => 'seiko', 'link' => 'brand:seiko', 'eyebrow' => 'Seiko', 'title' => 'Mechanical character', 'button' => 'Shop Seiko', 'alt' => 'Seiko automatic watch against a sunset sky'),
		5 => array('key' => 'timeless', 'link' => 'brand:casio', 'eyebrow' => 'Casio', 'title' => 'Timeless love, made for two', 'button' => 'Explore Casio', 'alt' => 'Two matching Casio watches with blue dials and wedding rings'),
		6 => array('key' => 'offers', 'link' => 'offers', 'eyebrow' => 'The Offer Edit', 'title' => 'Selected pieces, special prices', 'button' => 'Shop offers', 'alt' => 'Seiko 5 Sports automatic watch with a blue dial', 'desktop' => 'srpe53-side.jpg', 'contain' => true),
	);
}

function mt_resolve_link($link) {
	if (0 === strpos($link, 'brand:')) {
		return mt_brand_url(substr($link, 6));
	}
	if (0 === strpos($link, 'sku:') && function_exists('wc_get_product_id_by_sku')) {
		$id = wc_get_product_id_by_sku(substr($link, 4));
		if ($id && 'publish' === get_post_status($id)) {
			return get_permalink($id);
		}
		return mt_shop();
	}
	if ('offers' === $link) {
		return mt_offer_url();
	}
	return $link;
}

/** True when a slide's target has something to buy. */
function mt_slide_has_stock($link) {
	if (0 === strpos($link, 'brand:')) {
		return mt_brand_live_count(substr($link, 6)) > 0;
	}
	if (0 === strpos($link, 'sku:')) {
		if (!function_exists('wc_get_product_id_by_sku')) {
			return false;
		}
		$id = wc_get_product_id_by_sku(substr($link, 4));
		return $id && 'publish' === get_post_status($id);
	}
	return true;
}

/** Number of published products in a product category (by slug). */
function mt_brand_live_count($slug) {
	static $cache = array();
	if (isset($cache[$slug])) {
		return $cache[$slug];
	}
	$term = get_term_by('slug', $slug, 'product_cat');
	if (!$term || is_wp_error($term)) {
		return $cache[$slug] = 0;
	}
	$ids = get_posts(array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
		'tax_query'      => array(array('taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term->term_id, 'include_children' => true)),
	));
	return $cache[$slug] = count($ids);
}

function mt_slides_v6() {
	$out = array();
	$max = function_exists('mt_max_discount') ? mt_max_discount() : 0;
	foreach (mt_slides_config() as $i => $c) {
		if ('offers' === $c['link'] && (!function_exists('wc_get_product_ids_on_sale') || !wc_get_product_ids_on_sale())) {
			continue;
		}
		/* Hide slides whose brand has no live products, or whose featured watch is not on sale (unless a custom link is set). */
		if (!get_theme_mod("mt_s{$i}_url") && !mt_slide_has_stock($c['link'])) {
			continue;
		}
		$title = get_theme_mod("mt_s{$i}_title", $c['title']);
		if ('offers' === $c['link'] && $max && $title === $c['title']) {
			/* translators: %d: percent */
			$title = sprintf(__('Up to %d%% off selected pieces', 'marina-time'), $max);
		}
		$out[] = array(
			'desktop' => get_theme_mod("mt_s{$i}_desktop") ? get_theme_mod("mt_s{$i}_desktop") : mt_img(isset($c['desktop']) ? $c['desktop'] : 'campaign/' . $c['key'] . '-d.jpg'),
			'mobile'  => get_theme_mod("mt_s{$i}_mobile") ? get_theme_mod("mt_s{$i}_mobile") : mt_img('campaign/' . $c['key'] . '-m.jpg'),
			'eyebrow' => get_theme_mod("mt_s{$i}_eyebrow", $c['eyebrow']),
			'title'   => $title,
			'button'  => get_theme_mod("mt_s{$i}_button", $c['button']),
			'url'     => get_theme_mod("mt_s{$i}_url") ? get_theme_mod("mt_s{$i}_url") : mt_resolve_link($c['link']),
			'alt'     => $c['alt'],
			'contain' => !empty($c['contain']) && !get_theme_mod("mt_s{$i}_desktop"),
		);
	}
	return $out;
}

function mt_customize_v6($c) {
	$c->remove_section('mt_slider');
	$c->add_section('mt_slider6', array('title' => __('Homepage slider', 'marina-time'), 'priority' => 29, 'description' => __('Each slide has a wide desktop image (1920×816) and a tall mobile image (750×1126). Leave fields empty to keep the defaults.', 'marina-time')));
	foreach (mt_slides_config() as $i => $d) {
		$c->add_setting("mt_s{$i}_desktop", array('sanitize_callback' => 'esc_url_raw'));
		$c->add_control(new WP_Customize_Image_Control($c, "mt_s{$i}_desktop", array('label' => sprintf(__('Slide %d desktop image', 'marina-time'), $i), 'section' => 'mt_slider6')));
		$c->add_setting("mt_s{$i}_mobile", array('sanitize_callback' => 'esc_url_raw'));
		$c->add_control(new WP_Customize_Image_Control($c, "mt_s{$i}_mobile", array('label' => sprintf(__('Slide %d mobile image', 'marina-time'), $i), 'section' => 'mt_slider6')));
		foreach (array('eyebrow' => 'Label', 'title' => 'Headline', 'button' => 'Button') as $k => $label) {
			$c->add_setting("mt_s{$i}_{$k}", array('default' => $d[$k], 'sanitize_callback' => 'sanitize_text_field'));
			$c->add_control("mt_s{$i}_{$k}", array('label' => sprintf('%s %d — %s', __('Slide', 'marina-time'), $i, $label), 'section' => 'mt_slider6'));
		}
		$c->add_setting("mt_s{$i}_url", array('sanitize_callback' => 'esc_url_raw'));
		$c->add_control("mt_s{$i}_url", array('label' => sprintf(__('Slide %d link', 'marina-time'), $i), 'section' => 'mt_slider6', 'type' => 'url'));
	}
	$c->add_setting('mt_slider_autoplay', array('default' => true, 'sanitize_callback' => 'wp_validate_boolean'));
	$c->add_control('mt_slider_autoplay', array('label' => __('Autoplay slides', 'marina-time'), 'section' => 'mt_slider6', 'type' => 'checkbox'));
}
add_action('customize_register', 'mt_customize_v6', 30);

/* -------------------------------------------------------------------------
 * Stories & lookbook
 * ---------------------------------------------------------------------- */
/** Story frames built from live products, so full-screen stories always use large product photos. */
function mt_story_frame_data() {
	$sets = array(
		'new'      => array('count' => 3),
		'digital'  => array('count' => 3, 'type' => 'digital'),
		'elegance' => array('count' => 1, 'type' => 'analogue'),
		'travel'   => array('count' => 2, 'type' => 'digital', 'offset' => 3),
	);
	$out = array();
	foreach ($sets as $key => $set) {
		$out[$key] = array();
		$args      = array('post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => $set['count'], 'offset' => isset($set['offset']) ? $set['offset'] : 0, 'no_found_rows' => true, 'meta_key' => '_thumbnail_id');
		if (isset($set['type'])) {
			$args['tax_query'] = array(array('taxonomy' => 'pa_display-type', 'field' => 'slug', 'terms' => $set['type']));
		}
		foreach (get_posts($args) as $id) {
			$p   = function_exists('wc_get_product') ? wc_get_product($id) : null;
			$img = $p ? wp_get_attachment_image_url($p->get_image_id(), 'large') : '';
			if ($img) {
				$t           = mt_product_title($p);
				$out[$key][] = array($img, trim(($t['brand'] ? $t['brand']->name . ' ' : '') . $t['title']), $p->get_permalink());
			}
		}
	}
	return $out;
}

/**
 * Each story: 'thumb' is the small circle, 'frames' are shown full screen.
 * The life/ photos are only 396px wide, so they are used for circles, never for frames.
 */
function mt_stories() {
	$shop   = mt_shop();
	$live   = mt_cached('stories', 'mt_story_frame_data');
	$s      = array();
	$s[]    = array('id' => 'new', 'thumb' => 'life/digital-5.jpg', 'label' => __('New in', 'marina-time'), 'cta' => __('Shop new arrivals', 'marina-time'), 'url' => add_query_arg('orderby', 'date', $shop), 'frames' => $live['new']);
	foreach (mt_brands() as $b) {
		$frames = array();
		if ('casio' === $b->slug) {
			$frames = array(array('campaign/moments-m.jpg', ''), array('campaign/ae1200-m.jpg', ''), array('campaign/timeless-m.jpg', ''));
		} elseif ('citizen' === $b->slug) {
			$frames = array(array('campaign/citizen-m.jpg', __('Quiet precision.', 'marina-time')), array('citizen-detail.jpg', __('Dials you can lose yourself in.', 'marina-time')), array('citizen.jpg', __('Sculpted in steel.', 'marina-time')));
		} elseif ('seiko' === $b->slug) {
			$frames = array(array('campaign/seiko-m.jpg', __('Mechanical character.', 'marina-time')), array('campaign/offers-m.jpg', __('Automatic, day-date, ready for anything.', 'marina-time')));
		} else {
			$img = mt_brand_image($b);
			$frames = array(array($img['url'], $b->name));
		}
		$s[] = array('id' => $b->slug, 'label' => $b->name, 'cta' => sprintf(__('Shop %s', 'marina-time'), $b->name), 'url' => get_term_link($b), 'frames' => $frames);
	}
	$s[] = array('id' => 'digital', 'thumb' => 'life/digital-1.jpg', 'label' => __('Digital', 'marina-time'), 'cta' => __('Shop digital', 'marina-time'), 'url' => add_query_arg('filter_display-type', 'digital', $shop), 'frames' => $live['digital']);
	$s[] = array('id' => 'elegance', 'thumb' => 'life/elegance-1.jpg', 'label' => __('Elegance', 'marina-time'), 'cta' => __('Shop analogue', 'marina-time'), 'url' => add_query_arg('filter_display-type', 'analogue', $shop), 'frames' => array_merge(array(
		array('campaign/admirably-m.jpg', ''),
		array('campaign/crafted-m.jpg', ''),
	), $live['elegance']));
	$s[] = array('id' => 'gifts', 'thumb' => 'life/pair-1.jpg', 'label' => __('For two', 'marina-time'), 'cta' => __('Find a gift', 'marina-time'), 'url' => home_url('/#finder'), 'frames' => array(
		array('campaign/timeless-m.jpg', ''),
		array('campaign/admirably-m.jpg', ''),
	));
	$s[] = array('id' => 'travel', 'thumb' => 'life/travel-3.jpg', 'label' => __('Travel', 'marina-time'), 'cta' => __('Shop digital', 'marina-time'), 'url' => add_query_arg('filter_display-type', 'digital', $shop), 'frames' => array_merge(array(
		array('campaign/ae1200-m.jpg', ''),
	), $live['travel']));
	if (function_exists('wc_get_product_ids_on_sale') && wc_get_product_ids_on_sale()) {
		$s[] = array('id' => 'offers', 'label' => __('Offers', 'marina-time'), 'cta' => __('Shop offers', 'marina-time'), 'url' => mt_offer_url(), 'frames' => array(
			array('campaign/offers-m.jpg', function_exists('mt_max_discount') && mt_max_discount() ? sprintf(__('Up to %d%% off selected pieces.', 'marina-time'), mt_max_discount()) : __('Special prices on selected pieces.', 'marina-time')),
		));
	}
	$s = array_values(array_filter($s, function ($story) {
		return !empty($story['frames']);
	}));
	foreach ($s as &$story) {
		$first          = isset($story['thumb']) ? $story['thumb'] : $story['frames'][0][0];
		$story['thumb'] = 0 === strpos($first, 'http') ? $first : mt_img_size($first, 'medium');
		foreach ($story['frames'] as &$f) {
			$frame = array('img' => 0 === strpos($f[0], 'http') ? $f[0] : mt_img($f[0]), 'text' => $f[1]);
			if (isset($f[2])) {
				$frame['url'] = $f[2];
			}
			$f = $frame;
		}
		unset($f);
	}
	unset($story);
	return $s;
}

function mt_lookbook() {
	return array(
		array('life/elegance-2.jpg', __('Spring white', 'marina-time'), 'elegance'),
		array('life/digital-3.jpg', __('Night shift', 'marina-time'), 'digital'),
		array('life/pair-6.jpg', __('Steel & gold', 'marina-time'), 'gifts'),
		array('life/travel-4.jpg', __('Leather & craft', 'marina-time'), 'travel'),
		array('life/moment-3.jpg', __('Quiet hours', 'marina-time'), 'elegance'),
		array('life/elegance-6.jpg', __('Sculpture', 'marina-time'), 'elegance'),
		array('life/moment-2.jpg', __('Desk notes', 'marina-time'), 'digital'),
		array('life/pair-5.jpg', __('Game night', 'marina-time'), 'gifts'),
		array('life/moment-5.jpg', __('City light', 'marina-time'), 'new'),
		array('life/moment-1.jpg', __('Clean slate', 'marina-time'), 'digital'),
	);
}

/* -------------------------------------------------------------------------
 * Product data for the watch finder and wishlist (client side)
 * ---------------------------------------------------------------------- */
function mt_product_card_data($product) {
	$t = mt_product_title($product);
	return array(
		'id'    => $product->get_id(),
		'brand' => $t['brand'] ? $t['brand']->name : '',
		'title' => $t['title'],
		'url'   => $product->get_permalink(),
		'img'   => $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail') : '',
		'price' => wp_strip_all_tags(html_entity_decode(wc_price($product->get_price()))),
	);
}

function mt_finder_data() {
	if (!function_exists('wc_get_products')) {
		return array();
	}
	$data = array();
	foreach (wc_get_products(array('limit' => -1, 'status' => 'publish', 'visibility' => 'catalog')) as $p) {
		$d          = mt_product_card_data($p);
		$d['type']  = strtolower((string) $p->get_attribute('pa_display-type'));
		$d['strap'] = strtolower((string) $p->get_attribute('pa_strap'));
		$d['p']     = (float) $p->get_price();
		$d['sale']  = $p->is_on_sale();
		$data[]     = $d;
	}
	return $data;
}

/** The finder list is about 100 KB, so the page fetches it only when the finder is near. */
function mt_finder_route() {
	register_rest_route('marina-time/v1', '/finder', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$response = rest_ensure_response(mt_cached('finder_all', 'mt_finder_data'));
			$response->header('Cache-Control', 'public, max-age=600');
			return $response;
		},
	));
}
add_action('rest_api_init', 'mt_finder_route');

/* Heart button + data used by every product card */
function mt_wish_button($product, $extra_class = '') {
	$d = mt_product_card_data($product);
	echo '<button type="button" class="mt-wish ' . esc_attr($extra_class) . '" data-wish=\'' . esc_attr(wp_json_encode($d)) . '\' aria-pressed="false" aria-label="' . esc_attr(sprintf(__('Save %s', 'marina-time'), $d['title'])) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2Z"/></svg></button>';
}

function mt_single_wish() {
	global $product;
	echo '<div class="mt-single-wish">';
	mt_wish_button($product, 'mt-wish--inline');
	echo '<span>' . esc_html__('Save to wishlist', 'marina-time') . '</span></div>';
}
add_action('woocommerce_single_product_summary', 'mt_single_wish', 33);

/* -------------------------------------------------------------------------
 * Global UI: tab bar, wishlist drawer, story viewer
 * ---------------------------------------------------------------------- */
function mt_global_ui() {
	$shop = mt_shop();
	?>
	<nav class="mt-tabbar" aria-label="<?php esc_attr_e('Quick navigation', 'marina-time'); ?>">
		<a href="<?php echo esc_url(home_url('/')); ?>" class="<?php echo is_front_page() ? 'is-active' : ''; ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/></svg><span><?php esc_html_e('Home', 'marina-time'); ?></span></a>
		<a href="<?php echo esc_url($shop); ?>" class="<?php echo function_exists('is_shop') && (is_shop() || is_product_category()) ? 'is-active' : ''; ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="6.5"/><path d="M12 8.5V12l2.5 1.5M9.5 3h5M9.5 21h5"/></svg><span><?php esc_html_e('Watches', 'marina-time'); ?></span></a>
		<a href="<?php echo esc_url(home_url('/#finder')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.2 5.3L20 9l-4.4 3.8L17 18.5 12 15.6 7 18.5l1.4-5.7L4 9l5.8-.7z"/></svg><span><?php esc_html_e('Finder', 'marina-time'); ?></span></a>
		<button type="button" data-open-wishlist><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2Z"/></svg><span><?php esc_html_e('Saved', 'marina-time'); ?></span><b class="mt-wish-count" hidden>0</b></button>
		<a href="<?php echo esc_url(mt_cart_url()); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 12.5H6L5 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg><span><?php esc_html_e('Bag', 'marina-time'); ?></span><b class="mt-bag-count"><?php echo esc_html(mt_cart_count()); ?></b></a>
	</nav>

	<aside class="mt-drawer" id="mt-wishlist" aria-label="<?php esc_attr_e('Saved watches', 'marina-time'); ?>" aria-hidden="true">
		<div class="mt-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="mt-wishlist-title">
			<header class="mt-drawer__head">
				<h2 id="mt-wishlist-title"><?php esc_html_e('Saved watches', 'marina-time'); ?></h2>
				<button type="button" data-close-wishlist aria-label="<?php esc_attr_e('Close', 'marina-time'); ?>">×</button>
			</header>
			<ul class="mt-drawer__list" data-wish-list></ul>
			<div class="mt-drawer__empty" data-wish-empty>
				<p><?php esc_html_e('Tap the heart on any watch to save it here. Your list stays on this device.', 'marina-time'); ?></p>
				<a class="mt-btn" href="<?php echo esc_url($shop); ?>"><?php esc_html_e('Explore watches', 'marina-time'); ?></a>
			</div>
		</div>
		<div class="mt-drawer__scrim" data-close-wishlist></div>
	</aside>

	<div class="mt-story-viewer" id="mt-story" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Stories', 'marina-time'); ?>">
		<div class="mt-story-viewer__bars" data-story-bars></div>
		<header class="mt-story-viewer__head"><strong data-story-label></strong><button type="button" data-story-close aria-label="<?php esc_attr_e('Close stories', 'marina-time'); ?>">×</button></header>
		<div class="mt-story-viewer__stage">
			<img data-story-img alt="">
			<p class="mt-story-viewer__text" data-story-text></p>
			<button type="button" class="mt-story-viewer__prev" data-story-prev aria-label="<?php esc_attr_e('Previous', 'marina-time'); ?>"></button>
			<button type="button" class="mt-story-viewer__next" data-story-next aria-label="<?php esc_attr_e('Next', 'marina-time'); ?>"></button>
		</div>
		<a class="mt-btn mt-btn--light mt-story-viewer__cta" data-story-cta href="#"></a>
	</div>
	<?php
}
add_action('wp_footer', 'mt_global_ui', 4);

function mt_body_class_v6($classes) {
	$classes[] = 'mt-has-tabbar';
	return $classes;
}
add_filter('body_class', 'mt_body_class_v6');
