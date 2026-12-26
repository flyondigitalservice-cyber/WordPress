<?php
/**
 * Marina Time 7 — clean multi-brand retail style (white, geometric sans,
 * red promotions, boxed layout).
 */
if (!defined('ABSPATH')) {
	exit;
}

function mt_fonts_v7() {
	wp_dequeue_style('mt-fonts');
	wp_enqueue_style('mt-fonts-v7', 'https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Cormorant+Garamond:wght@400;500&display=swap', array(), null);
}
add_action('wp_enqueue_scripts', 'mt_fonts_v7', 30);

/* -------------------------------------------------------------------------
 * Prices: "AED 1,199  AED 1,399  14% OFF"
 * ---------------------------------------------------------------------- */
function mt_price_block($product) {
	if ($product->is_on_sale() && $product->is_type('simple')) {
		$pct = mt_discount_percent($product);
		return '<span class="mt-price-now">' . wc_price($product->get_sale_price()) . '</span>'
			. '<span class="mt-price-was"><del>' . wc_price($product->get_regular_price()) . '</del>'
			. ($pct ? ' <b>' . esc_html(sprintf(__('%d%% OFF', 'marina-time'), $pct)) . '</b>' : '') . '</span>';
	}
	return '<span class="mt-price-now">' . $product->get_price_html() . '</span>';
}

/* -------------------------------------------------------------------------
 * Discount tiers (real data) and ?min_discount filter
 * ---------------------------------------------------------------------- */
function mt_discount_tiers() {
	$tiers = array();
	if (!function_exists('wc_get_product_ids_on_sale')) {
		return $tiers;
	}
	foreach (array_slice(wc_get_product_ids_on_sale(), 0, 400) as $id) {
		$p = wc_get_product($id);
		if (!$p || 'publish' !== $p->get_status()) {
			continue;
		}
		$pct = mt_discount_percent($p);
		if ($pct >= 5) {
			$t          = (int) (floor($pct / 5) * 5);
			$tiers[$t]  = isset($tiers[$t]) ? $tiers[$t] + 1 : 1;
		}
	}
	krsort($tiers);
	return $tiers;
}

function mt_discount_query($q) {
	if (empty($_GET['min_discount'])) {
		return;
	}
	$min = absint($_GET['min_discount']);
	$ids = array(0);
	foreach (wc_get_product_ids_on_sale() as $id) {
		$p = wc_get_product($id);
		if ($p && mt_discount_percent($p) >= $min) {
			$ids[] = $id;
		}
	}
	$q->set('post__in', $ids);
}
add_action('woocommerce_product_query', 'mt_discount_query', 20);

/* -------------------------------------------------------------------------
 * Collections (keyword families from the catalogue)
 * ---------------------------------------------------------------------- */
function mt_collections() {
	$defs = array(
		'Vintage Digital' => __('Vintage digital', 'marina-time'),
		'Octagon'         => __('Octagon', 'marina-time'),
		'Multi-Dial'      => __('Multi-dial', 'marina-time'),
		'Heritage'        => __('Heritage', 'marina-time'),
		'Day-Date'        => __('Day-date', 'marina-time'),
		'Petite'          => __('Petite', 'marina-time'),
		'Tank'            => __('Tank', 'marina-time'),
		'Square Roman'    => __('Square Roman', 'marina-time'),
		'World Time'      => __('World time', 'marina-time'),
		'Dress'           => __('Dress', 'marina-time'),
	);
	$out = array();
	foreach ($defs as $kw => $label) {
		$posts = get_posts(array('post_type' => 'product', 'post_status' => 'publish', 's' => $kw, 'posts_per_page' => 40, 'fields' => 'ids'));
		if (!$posts) {
			continue;
		}
		$img = '';
		foreach ($posts as $pid) {
			$tid = get_post_thumbnail_id($pid);
			if ($tid) {
				$img = wp_get_attachment_image_url($tid, 'woocommerce_thumbnail');
				break;
			}
		}
		$out[] = array('label' => $label, 'count' => count($posts), 'img' => $img, 'url' => add_query_arg(array('s' => $kw, 'post_type' => 'product'), home_url('/')));
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Navigation (retail): Brands mega, Watches dropdown, Finder, Boutique, Offers
 * ---------------------------------------------------------------------- */
function mt_nav_v7() {
	$shop   = mt_shop();
	$brands = mt_brands();
	$watch  = array(
		array(__('All watches', 'marina-time'), $shop),
		array(__('New arrivals', 'marina-time'), add_query_arg('orderby', 'date', $shop)),
		array(__('Digital', 'marina-time'), add_query_arg('filter_display-type', 'digital', $shop)),
		array(__('Analogue', 'marina-time'), add_query_arg('filter_display-type', 'analogue', $shop)),
		array(__('Steel bracelet', 'marina-time'), add_query_arg('filter_strap', 'steel', $shop)),
		array(__('Leather strap', 'marina-time'), add_query_arg('filter_strap', 'leather', $shop)),
		array(__('Under AED 250', 'marina-time'), add_query_arg(array('min_price' => 0, 'max_price' => 250), $shop)),
	);
	?>
	<ul class="mt-nav__list">
		<li class="mt-nav__has-menu">
			<button type="button" class="mt-nav__trigger" aria-expanded="false"><?php esc_html_e('Brands', 'marina-time'); ?><span aria-hidden="true">▾</span></button>
			<div class="mt-mega"><div class="mt-mega__inner">
				<div class="mt-mega__intro">
					<span class="mt-eyebrow"><?php esc_html_e('Our houses', 'marina-time'); ?></span>
					<p><?php esc_html_e('Every watchmaker represented in our boutique.', 'marina-time'); ?></p>
					<a class="mt-link" href="<?php echo esc_url($shop); ?>"><?php esc_html_e('View all brands', 'marina-time'); ?></a>
				</div>
				<ul class="mt-mega__brands">
					<?php foreach ($brands as $brand) : ?>
						<li><a href="<?php echo esc_url(get_term_link($brand)); ?>"><span><?php echo esc_html($brand->name); ?></span><small><?php echo esc_html($brand->count); ?></small></a></li>
					<?php endforeach; ?>
				</ul>
			</div></div>
		</li>
		<li class="mt-nav__has-menu">
			<button type="button" class="mt-nav__trigger" aria-expanded="false"><?php esc_html_e('Watches', 'marina-time'); ?><span aria-hidden="true">▾</span></button>
			<div class="mt-mega"><div class="mt-mega__inner">
				<div class="mt-mega__intro">
					<span class="mt-eyebrow"><?php esc_html_e('Shop watches', 'marina-time'); ?></span>
					<p><?php esc_html_e('Browse by style, strap or budget.', 'marina-time'); ?></p>
					<a class="mt-link" href="<?php echo esc_url(home_url('/#finder')); ?>"><?php esc_html_e('Try the watch finder', 'marina-time'); ?></a>
				</div>
				<ul class="mt-mega__brands mt-mega__links">
					<?php foreach ($watch as $w) : ?>
						<li><a href="<?php echo esc_url($w[1]); ?>"><span><?php echo esc_html($w[0]); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			</div></div>
		</li>
		<li><a href="<?php echo esc_url(add_query_arg('orderby', 'date', $shop)); ?>"><?php esc_html_e('New arrivals', 'marina-time'); ?></a></li>
		<li><a href="<?php echo esc_url(home_url('/#finder')); ?>"><?php esc_html_e('Watch finder', 'marina-time'); ?></a></li>
		<li><a href="<?php echo esc_url(home_url('/#boutique')); ?>"><?php esc_html_e('Boutique', 'marina-time'); ?></a></li>
		<li class="mt-nav__offers"><a href="<?php echo esc_url(mt_offer_url()); ?>"><?php esc_html_e('Offers', 'marina-time'); ?></a></li>
	</ul>
	<?php
}

/** Messages for the red promotions ticker. */
function mt_ticker_messages() {
	$msgs = array();
	$max  = mt_cached('maxdisc', 'mt_max_discount');
	if ($max) {
		/* translators: %d percent */
		$msgs[] = array(sprintf(__('Offers: up to %d%% off selected watches', 'marina-time'), $max), mt_offer_url());
	}
	$msgs[] = array(mt_mod('announcement', 'Independent multi-brand watch boutique · Dubai Marina'), home_url('/#boutique'));
	$msgs[] = array(__('Not sure where to start? Try our 3-tap watch finder', 'marina-time'), home_url('/#finder'));
	if (mt_mod('usp1_title', 'Delivery across the UAE')) {
		$msgs[] = array(mt_mod('usp1_title', 'Delivery across the UAE'), mt_shop());
	}
	return $msgs;
}

/* Homepage cards never show wider than about 300px: 600px files cover 2x screens. */
function mt_home_srcset_width($max) {
	return is_front_page() ? 800 : $max;
}
add_filter('max_srcset_image_width', 'mt_home_srcset_width');

/* The theme prints no emoji, so skip WordPress's emoji script and styles. */
function mt_no_emoji() {
	remove_action('wp_head', 'print_emoji_detection_script', 7);
	remove_action('wp_print_styles', 'print_emoji_styles');
	remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
}
add_action('init', 'mt_no_emoji');

/** Live-search endpoint data source = WooCommerce Store API (no extra code needed). */
function mt_search_config() {
	echo '<script>window.MT_SEARCH=' . wp_json_encode(array('api' => esc_url_raw(rest_url('wc/store/v1/products')), 'shop' => mt_shop())) . ';</script>' . "\n";
}
add_action('wp_head', 'mt_search_config', 5);

/* -------------------------------------------------------------------------
 * Performance: cache the heavier homepage data; refresh when products change
 * ---------------------------------------------------------------------- */
function mt_cached($key, $callback, $ttl = HOUR_IN_SECONDS) {
	$k   = 'mt_cache_' . $key;
	$val = get_transient($k);
	if (false === $val) {
		$val = call_user_func($callback);
		set_transient($k, $val, $ttl);
	}
	return $val;
}
function mt_flush_cache() {
	foreach (array('tiers', 'collections', 'finder_all', 'maxdisc', 'stories') as $k) {
		delete_transient('mt_cache_' . $k);
	}
}
add_action('woocommerce_update_product', 'mt_flush_cache');
add_action('woocommerce_new_product', 'mt_flush_cache');
add_action('before_delete_post', 'mt_flush_cache');
add_action('woocommerce_scheduled_sales', 'mt_flush_cache');
