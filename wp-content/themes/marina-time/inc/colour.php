<?php
/**
 * Marina Time — Colour: shop by dial colour, cut-out watch images and the
 * colour-led homepage.
 */
if (!defined('ABSPATH')) {
	exit;
}

/* -------------------------------------------------------------------------
 * Palette. "lead" is the product shown for each colour; "ink" is the text
 * colour that stays readable on the background.
 * ---------------------------------------------------------------------- */
function mt_colours() {
	return array(
		'red'       => array('label' => __('Red', 'marina-time'), 'ar' => 'أحمر', 'bg' => '#b3201c', 'ink' => '#ffffff', 'lead' => 1116),
		'orange'    => array('label' => __('Orange', 'marina-time'), 'ar' => 'برتقالي', 'bg' => '#f0571a', 'ink' => '#111111', 'lead' => 1728),
		'yellow'    => array('label' => __('Yellow', 'marina-time'), 'ar' => 'أصفر', 'bg' => '#f2d300', 'ink' => '#111111', 'lead' => 1464),
		'gold'      => array('label' => __('Gold', 'marina-time'), 'ar' => 'ذهبي', 'bg' => '#d3ae5c', 'ink' => '#111111', 'lead' => 1898),
		'green'     => array('label' => __('Green', 'marina-time'), 'ar' => 'أخضر', 'bg' => '#0f7a47', 'ink' => '#ffffff', 'lead' => 1252),
		'turquoise' => array('label' => __('Turquoise', 'marina-time'), 'ar' => 'فيروزي', 'bg' => '#4fc9b8', 'ink' => '#111111', 'lead' => 1077),
		'blue'      => array('label' => __('Blue', 'marina-time'), 'ar' => 'أزرق', 'bg' => '#1b3f8f', 'ink' => '#ffffff', 'lead' => 1522),
		'purple'    => array('label' => __('Purple', 'marina-time'), 'ar' => 'بنفسجي', 'bg' => '#5a2aa0', 'ink' => '#ffffff', 'lead' => 1941),
		'pink'      => array('label' => __('Pink', 'marina-time'), 'ar' => 'وردي', 'bg' => '#efb4b4', 'ink' => '#111111', 'lead' => 755),
		'brown'     => array('label' => __('Brown', 'marina-time'), 'ar' => 'بني', 'bg' => '#6b3a1e', 'ink' => '#ffffff', 'lead' => 1705),
		'black'     => array('label' => __('Black', 'marina-time'), 'ar' => 'أسود', 'bg' => '#1b1d20', 'ink' => '#ffffff', 'lead' => 1508),
		'white'     => array('label' => __('White', 'marina-time'), 'ar' => 'أبيض', 'bg' => '#dfe5ea', 'ink' => '#111111', 'lead' => 1602),
	);
}

/** Product ids per dial colour, measured from the product photos. */
function mt_dial_map() {
	static $map = null;
	if (null === $map) {
		$path = get_template_directory() . '/dial-colours.json';
		$map  = file_exists($path) ? (json_decode((string) file_get_contents($path), true) ?: array()) : array();
	}
	return $map;
}

function mt_colour_url($key) {
	return add_query_arg('dial', $key, mt_shop());
}

/** Dial colour asked for in the address, or an empty string. */
function mt_current_dial() {
	$dial = isset($_GET['dial']) ? sanitize_key(wp_unslash($_GET['dial'])) : '';
	return isset(mt_colours()[$dial]) ? $dial : '';
}

/** Edits by wearer and style, asked for with ?for=. */
function mt_edits() {
	return array(
		'men'     => array('label' => __('Watches for him', 'marina-time'), 'ar' => 'ساعات رجالية', 'bg' => '#2456c9', 'ink' => '#ffffff', 'lead' => 1522),
		'women'   => array('label' => __('Watches for her', 'marina-time'), 'ar' => 'ساعات نسائية', 'bg' => '#efb4b4', 'ink' => '#111111', 'lead' => 1873),
		'retro'   => array('label' => __('Retro and digital', 'marina-time'), 'ar' => 'ريترو', 'bg' => '#f2d300', 'ink' => '#111111', 'lead' => 334),
		'classic' => array('label' => __('Automatic and dress', 'marina-time'), 'ar' => 'كلاسيك', 'bg' => '#0d3b2e', 'ink' => '#ffffff', 'lead' => 1705),
	);
}

/** Edit asked for in the address, or an empty string. */
function mt_current_for() {
	$for = isset($_GET['for']) ? sanitize_key(wp_unslash($_GET['for'])) : '';
	return isset(mt_edits()[$for]) ? $for : '';
}

/* -------------------------------------------------------------------------
 * Catalogue filters: ?dial=orange and ?for=women
 * ---------------------------------------------------------------------- */
function mt_colour_query($q) {
	$dial = mt_current_dial();
	if ($dial) {
		$map  = mt_dial_map();
		$ids  = isset($map[$dial]) ? array_map('intval', $map[$dial]) : array();
		$have = array_filter((array) $q->get('post__in'));
		$ids  = $have ? array_intersect($have, $ids) : $ids;
		$q->set('post__in', $ids ? array_values($ids) : array(0));
	}
	if (mt_current_for()) {
		$q->set('mt_for', mt_current_for());
	}
}
add_action('woocommerce_product_query', 'mt_colour_query', 30);

function mt_for_where($where, $q) {
	global $wpdb;
	$for = $q->get('mt_for');
	if ('women' === $for) {
		$where .= " AND {$wpdb->posts}.post_title REGEXP 'women|ladies|lady'";
	} elseif ('men' === $for) {
		$where .= " AND {$wpdb->posts}.post_title REGEXP '(^|[^o])men|gent' AND {$wpdb->posts}.post_title NOT REGEXP 'women|ladies|lady'";
	} elseif ('retro' === $for) {
		$where .= " AND {$wpdb->posts}.post_title REGEXP 'casio' AND {$wpdb->posts}.post_title REGEXP 'digital|vintage|retro'";
	} elseif ('classic' === $for) {
		$where .= " AND {$wpdb->posts}.post_title REGEXP 'automatic|mechanical|presage|dress|classic'";
	}
	return $where;
}
add_filter('posts_where', 'mt_for_where', 10, 2);

/** Catalogue heading for the active colour / gender filter. */
function mt_colour_title() {
	$dial = mt_current_dial();
	if ($dial) {
		/* translators: %s: colour name */
		return sprintf(__('%s dials', 'marina-time'), mt_colours()[$dial]['label']);
	}
	if (mt_current_for()) {
		return mt_edits()[mt_current_for()]['label'];
	}
	return '';
}

/* -------------------------------------------------------------------------
 * Cut-outs: the watch from a white product photo, saved once as a
 * transparent WebP in uploads/mt-cutouts. White joined to the photo's edge is
 * removed, so white dials stay intact.
 * ---------------------------------------------------------------------- */
function mt_cutout_make($src, $dest, $trim, $holes) {
	$im = @imagecreatefromstring((string) file_get_contents($src));
	if (!$im) {
		return false;
	}
	$h     = min(1200, imagesy($im));
	$w     = (int) round(imagesx($im) * $h / imagesy($im));
	$small = imagecreatetruecolor($w, $h);
	imagefill($small, 0, 0, 0xffffff);
	imagecopyresampled($small, $im, 0, 0, 0, 0, $w, $h, imagesx($im), imagesy($im));
	imagedestroy($im);

	$n     = $w * $h;
	$light = str_repeat("\0", $n);
	for ($y = 0, $k = 0; $y < $h; $y++) {
		for ($x = 0; $x < $w; $x++, $k++) {
			$c         = imagecolorat($small, $x, $y);
			$light[$k] = chr(min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255));
		}
	}
	$out   = str_repeat("\0", $n);
	$limit = chr(232);
	$stack = array();
	for ($x = 0; $x < $w; $x++) {
		$stack[] = $x;
		$stack[] = $n - 1 - $x;
	}
	for ($y = 0; $y < $h; $y++) {
		$stack[] = $y * $w;
		$stack[] = $y * $w + $w - 1;
	}
	if ($holes) {
		// Closed white gaps between a strap and the case.
		for ($k = 0; $k < $n; $k++) {
			$y = $k / $w / $h;
			if (($y < .3 || $y > .7) && ord($light[$k]) > 246) {
				$stack[] = $k;
			}
		}
	}
	while ($stack) {
		$k = array_pop($stack);
		if ("\0" !== $out[$k] || $light[$k] <= $limit) {
			continue;
		}
		$out[$k] = "\1";
		$x       = $k % $w;
		if ($x) { $stack[] = $k - 1; }
		if ($x < $w - 1) { $stack[] = $k + 1; }
		if ($k >= $w) { $stack[] = $k - $w; }
		if ($k < $n - $w) { $stack[] = $k + $w; }
	}

	imagealphablending($small, false);
	imagesavealpha($small, true);
	$x0 = $w; $x1 = 0; $y0 = $h; $y1 = 0;
	for ($k = 0; $k < $n; $k++) {
		$x = $k % $w;
		$y = intdiv($k, $w);
		if ("\1" === $out[$k]) {
			imagesetpixel($small, $x, $y, 0x7fffffff);
			continue;
		}
		$x0 = min($x0, $x); $x1 = max($x1, $x); $y0 = min($y0, $y); $y1 = max($y1, $y);
		$edge = ($x && "\1" === $out[$k - 1]) || ($x < $w - 1 && "\1" === $out[$k + 1]) || ($y && "\1" === $out[$k - $w]) || ($y < $h - 1 && "\1" === $out[$k + $w]);
		if ($edge) {
			$c = imagecolorat($small, $x, $y) & 0xffffff;
			imagesetpixel($small, $x, $y, ((ord($light[$k]) > 170 ? 82 : 27) << 24) | $c);
		}
	}
	if ($x1 <= $x0 || $y1 <= $y0) {
		return false;
	}
	$ch  = (int) round(($y1 - $y0 + 1) * $trim);
	$cut = imagecrop($small, array('x' => $x0, 'y' => $y0, 'width' => $x1 - $x0 + 1, 'height' => $ch));
	imagedestroy($small);
	if (!$cut) {
		return false;
	}
	imagealphablending($cut, false);
	imagesavealpha($cut, true);
	$ok = imagewebp($cut, $dest, 86);
	imagedestroy($cut);
	return $ok;
}

/**
 * Cut-out for a product: array(url, width, height, cut). Makes at most three
 * files per page load; until a file exists the normal photo is used.
 */
function mt_cutout($product_id) {
	static $made = 0;
	$img = (int) get_post_thumbnail_id($product_id);
	if (!$img) {
		return null;
	}
	$dir  = wp_upload_dir();
	$holes = in_array((int) $product_id, array(1705, 1873), true); // White gaps closed in by the strap.
	$name  = $img . ($holes ? '-open' : '') . '.webp';
	$file  = $dir['basedir'] . '/mt-cutouts/' . $name;
	if (!file_exists($file) && $made < 3 && function_exists('imagewebp') && !get_transient('mt_cut_' . $name)) {
		$made++;
		set_transient('mt_cut_' . $name, 1, 10 * MINUTE_IN_SECONDS);
		wp_mkdir_p(dirname($file));
		$src   = get_attached_file($img);
		$trim  = array(1941 => .935, 1464 => .94); // These photos include a reflection under the strap.
		if ($src && file_exists($src)) {
			mt_cutout_make($src, $file, isset($trim[$product_id]) ? $trim[$product_id] : 1, $holes);
		}
	}
	if (file_exists($file)) {
		$size  = getimagesize($file);
		$stamp = '?v=' . filemtime($file);
		$small = substr($name, 0, -5) . '-s.webp';
		$path  = $dir['basedir'] . '/mt-cutouts/' . $small;
		if ($size[1] > 760 && !file_exists($path) && function_exists('imagecreatefromwebp') && ($im = @imagecreatefromwebp($file))) {
			// Lighter copy for phones.
			imagealphablending($im, false);
			imagesavealpha($im, true);
			$to = imagescale($im, (int) round($size[0] * 680 / $size[1]), 680, IMG_BICUBIC);
			if ($to) {
				imagealphablending($to, false);
				imagesavealpha($to, true);
				imagewebp($to, $path, 82);
				imagedestroy($to);
			}
			imagedestroy($im);
		}
		return array(
			'url'   => $dir['baseurl'] . '/mt-cutouts/' . $name . $stamp,
			'small' => $size[1] > 760 && file_exists($path) ? $dir['baseurl'] . '/mt-cutouts/' . $small . $stamp : '',
			'w'     => $size[0],
			'h'     => $size[1],
			'cut'   => true,
		);
	}
	$s = wp_get_attachment_image_src($img, 'large');
	return $s ? array('url' => $s[0], 'w' => $s[1], 'h' => $s[2], 'cut' => false) : null;
}

/** Cut-out <img>. Phones get the lighter copy. */
function mt_cutout_img($product_id, $class, $lazy = true) {
	$c = mt_cutout($product_id);
	if (!$c) {
		return '';
	}
	$source = empty($c['small']) ? '' : '<source media="(max-width: 760px)" srcset="' . esc_url($c['small']) . '">';
	return ($source ? '<picture>' . $source : '') . sprintf(
		'<img class="%s%s" src="%s" width="%d" height="%d" alt="" decoding="async" %s>',
		esc_attr($class),
		$c['cut'] ? '' : ' is-photo',
		esc_url($c['url']),
		$c['w'],
		$c['h'],
		$lazy ? 'loading="lazy"' : 'fetchpriority="high"'
	) . ($source ? '</picture>' : '');
}

/** Short product name: brand and range without the long catalogue wording. */
function mt_short_name($product) {
	$name = html_entity_decode($product->get_name(), ENT_QUOTES);
	$name = preg_replace("/\b(Men|Women|Ladies|Lady|Gent)[’']?s?\b/iu", '', $name);
	$name = preg_replace('/\b(Watch|Automatic|Analog|Solar|Quartz|Mechanical|Eco-Drive|New(?=\s*5)|in Ki-iro Yellow|145th Anniversary|Limited Edition|[\d.]+mm)\b/iu', '', $name);
	$name = str_ireplace($product->get_sku(), '', $name);
	$name = trim(preg_replace('/\s+/', ' ', str_replace('New5Sports', '5 Sports', $name)));
	if (false === strpos($name, ' ')) {
		$name = trim(str_ireplace($product->get_sku(), '', html_entity_decode($product->get_name(), ENT_QUOTES)));
	}
	return wp_trim_words($name, 5, '');
}

/** Everything the homepage needs for each colour. */
function mt_colour_leads() {
	$out = array();
	$map = mt_dial_map();
	foreach (mt_colours() as $key => $c) {
		$ids = isset($map[$key]) ? $map[$key] : array();
		$p   = function_exists('wc_get_product') ? wc_get_product($c['lead']) : null;
		if (!$ids || !$p || 'publish' !== $p->get_status()) {
			continue;
		}
		$out[$key] = $c + array(
			'key'   => $key,
			'id'    => $p->get_id(),
			'name'  => mt_short_name($p),
			'price' => html_entity_decode(wp_strip_all_tags(wc_price($p->get_price())), ENT_QUOTES, 'UTF-8'),
			'link'  => get_permalink($p->get_id()),
			'url'   => mt_colour_url($key),
			'count' => count($ids),
			'ids'   => array_slice($ids, 0, 12),
			'cut'   => mt_cutout($p->get_id()),
			'dial'  => get_the_post_thumbnail_url($p->get_id(), 'medium'),
		);
	}
	return $out;
}

/** Row of round colour links. */
function mt_colour_dots($active = '') {
	echo '<nav class="ct-swatches" aria-label="' . esc_attr__('Shop by dial colour', 'marina-time') . '"><div class="mt-wrap">';
	foreach (mt_colours() as $key => $c) {
		printf(
			'<a href="%s" class="%s"%s><i style="background:%s"></i>%s</a>',
			esc_url(mt_colour_url($key)),
			$key === $active ? 'is-active' : '',
			$key === $active ? ' aria-current="true"' : '',
			esc_attr($c['bg']),
			esc_html($c['label'])
		);
	}
	echo '</div></nav>';
}

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */
function mt_colour_assets() {
	wp_dequeue_style('mt-fonts-v7');
	wp_enqueue_style('ct-font', 'https://fonts.googleapis.com/css2?family=Alexandria:wght@500..700&family=Figtree:wght@400..800&display=swap', array(), null);
	wp_enqueue_style('ct-colour', get_template_directory_uri() . '/assets/colour.css', array('mt-theme'), mt_asset_ver('colour.css'));
	wp_enqueue_style('ct-pages', get_template_directory_uri() . '/assets/pages.css', array('ct-colour'), mt_asset_ver('pages.css'));
	if (is_front_page()) {
		wp_enqueue_script('ct-colour', get_template_directory_uri() . '/assets/colour.js', array(), mt_asset_ver('colour.js'), true);
		wp_enqueue_script('wc-add-to-cart');
	}
}
add_action('wp_enqueue_scripts', 'mt_colour_assets', 40);

/** Product rail for one dial colour, as the homepage swaps colours. */
function mt_colour_rail($key) {
	$map = mt_dial_map();
	if (empty($map[$key]) || !isset(mt_colours()[$key])) {
		return '';
	}
	return do_shortcode('[products limit="12" columns="4" orderby="post__in" ids="' . implode(',', array_map('intval', array_slice($map[$key], 0, 12))) . '"]');
}

function mt_colour_route() {
	register_rest_route('marina-time/v1', '/rail', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array('dial' => array('required' => true, 'sanitize_callback' => 'sanitize_key')),
		'callback'            => function ($request) {
			$html = mt_colour_rail($request['dial']);
			$res  = rest_ensure_response(array('html' => $html));
			$res->header('Cache-Control', 'public, max-age=600');
			return $res;
		},
	));
}
add_action('rest_api_init', 'mt_colour_route');

/* Private preview only: the theme's own data addresses carry the preview key,
 * and the page leaves room for the preview bar. Visitors never have the key. */
if (!empty($_GET['wpvibe_preview'])) {
	add_filter('rest_url', function ($url) {
		return false !== strpos($url, 'marina-time/v1') ? add_query_arg('wpvibe_preview', rawurlencode(sanitize_text_field(wp_unslash($_GET['wpvibe_preview']))), $url) : $url;
	});
	add_action('wp_head', function () {
		echo '<style>@media (min-width:761px){.ct-hero__in{height:clamp(460px,calc(100svh - 170px),720px)}}@media (max-width:760px){#wpvibe-preview-banner{position:static!important;padding:4px 16px!important}#wpvibe-preview-banner .wpvibe-badge,#wpvibe-preview-banner .wpvibe-info,#wpvibe-preview-banner .wpvibe-btn-live{display:none!important}#wpvibe-preview-banner .wpvibe-btn{border-radius:99px!important;white-space:nowrap}}</style>';
	}, 99);
	add_action('wp_footer', function () {
		echo "<script>(function(){var k=new URLSearchParams(location.search).get('wpvibe_preview');addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(!a||a.origin!==location.origin||a.getAttribute('href').charAt(0)==='#'){return;}var u=new URL(a.href);u.searchParams.set('wpvibe_preview',k);a.href=u.href;},true);document.querySelectorAll('form[method=get]').forEach(function(f){if(f.elements.wpvibe_preview){return;}var i=document.createElement('input');i.type='hidden';i.name='wpvibe_preview';i.value=k;f.appendChild(i);});})();</script>";
	}, 99);
}
