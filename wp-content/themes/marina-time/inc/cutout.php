<?php
/**
 * Watch cut-outs for the coloured stages.
 */

if (!defined('ABSPATH')) {
	exit;
}

/* -------------------------------------------------------------------------
 * Cut-outs: the watch from a white product photo, saved once as a
 * transparent WebP in uploads/mt-cutouts. Only white that a brush of
 * MT_CUT_BRUSH pixels can reach from the photo's edge is removed, so polished
 * steel, white dials and thin highlights stay solid.
 * ---------------------------------------------------------------------- */
const MT_CUT_BRUSH = 6;

/** Steps from every pixel to the nearest marked one, capped at 255. */
function mt_cutout_distance($marks, $w, $h) {
	$n = $w * $h;
	$d = str_repeat("\xff", $n);
	for ($y = 0, $k = 0; $y < $h; $y++) {
		for ($x = 0; $x < $w; $x++, $k++) {
			if ("\0" !== $marks[$k]) { $d[$k] = "\0"; continue; }
			$v = "\xfe";
			if ($x && $d[$k - 1] < $v) { $v = $d[$k - 1]; }
			if ($y) {
				if ($d[$k - $w] < $v) { $v = $d[$k - $w]; }
				if ($x && $d[$k - $w - 1] < $v) { $v = $d[$k - $w - 1]; }
				if ($x < $w - 1 && $d[$k - $w + 1] < $v) { $v = $d[$k - $w + 1]; }
			}
			$d[$k] = chr(ord($v) + 1);
		}
	}
	for ($y = $h - 1, $k = $n - 1; $y >= 0; $y--) {
		for ($x = $w - 1; $x >= 0; $x--, $k--) {
			if ("\0" === $d[$k]) { continue; }
			$v = "\xfe";
			if ($x < $w - 1 && $d[$k + 1] < $v) { $v = $d[$k + 1]; }
			if ($y < $h - 1) {
				if ($d[$k + $w] < $v) { $v = $d[$k + $w]; }
				if ($x && $d[$k + $w - 1] < $v) { $v = $d[$k + $w - 1]; }
				if ($x < $w - 1 && $d[$k + $w + 1] < $v) { $v = $d[$k + $w + 1]; }
			}
			$v = chr(ord($v) + 1);
			if ($v < $d[$k]) { $d[$k] = $v; }
		}
	}
	return $d;
}

/**
 * @param float $bottom Share of the photo's height to keep (cuts a reflection).
 * @param array $gaps   White gaps closed in by the strap: left, top, right, bottom as shares of the photo.
 */
function mt_cutout_make($src, $dest, $bottom = 1, $gaps = array()) {
	$im = @imagecreatefromstring((string) file_get_contents($src));
	if (!$im) {
		return false;
	}
	$h     = min(1800, imagesy($im));
	$w     = (int) round(imagesx($im) * $h / imagesy($im));
	$photo = imagecreatetruecolor($w, $h);
	imagefill($photo, 0, 0, 0xffffff);
	imagecopyresampled($photo, $im, 0, 0, 0, 0, $w, $h, imagesx($im), imagesy($im));
	imagedestroy($im);

	$n     = $w * $h;
	$light = str_repeat("\0", $n); // Darkest channel of each pixel: 255 is pure white.
	$solid = str_repeat("\0", $n);
	for ($y = 0, $k = 0; $y < $h; $y++) {
		for ($x = 0; $x < $w; $x++, $k++) {
			$c = imagecolorat($photo, $x, $y);
			$l = min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255);
			$light[$k] = chr($l);
			if ($l <= 246) { $solid[$k] = "\1"; }
		}
	}

	// Flood the open background from the edge with the brush.
	$near  = mt_cutout_distance($solid, $w, $h);
	$brush = chr(MT_CUT_BRUSH);
	$out   = str_repeat("\0", $n);
	$stack = array();
	for ($x = 0; $x < $w; $x++) {
		$stack[] = $x;
		$stack[] = $n - 1 - $x;
	}
	for ($y = 0; $y < $h; $y++) {
		$stack[] = $y * $w;
		$stack[] = $y * $w + $w - 1;
	}
	foreach ($stack as $i => $k) {
		if ("\0" === $solid[$k] && "\0" === $out[$k]) { $out[$k] = "\1"; } else { unset($stack[$i]); }
	}
	while ($stack) {
		$k = array_pop($stack);
		$x = $k % $w;
		foreach (array($x ? $k - 1 : -1, $x < $w - 1 ? $k + 1 : -1, $k - $w, $k + $w) as $q) {
			if ($q >= 0 && $q < $n && "\0" === $out[$q] && $near[$q] > $brush) {
				$out[$q] = "\1";
				$stack[] = $q;
			}
		}
	}
	// Give back the margin the brush could not reach.
	$near  = mt_cutout_distance($out, $w, $h);
	$reach = chr(MT_CUT_BRUSH + 1);
	for ($k = 0; $k < $n; $k++) {
		if ("\0" === $out[$k] && "\0" === $solid[$k] && $near[$k] <= $reach) { $out[$k] = "\1"; }
	}
	for ($round = 0; $round < 4; $round++) {
		// Creep into the last white corners along slanted edges.
		$was = $out;
		for ($k = $w + 1; $k < $n - $w - 1; $k++) {
			if ("\0" === $solid[$k] && "\0" === $was[$k] && ("\1" === $was[$k - 1] || "\1" === $was[$k + 1] || "\1" === $was[$k - $w] || "\1" === $was[$k + $w]
				|| "\1" === $was[$k - $w - 1] || "\1" === $was[$k - $w + 1] || "\1" === $was[$k + $w - 1] || "\1" === $was[$k + $w + 1])) { $out[$k] = "\1"; }
		}
	}
	foreach ($gaps as $g) {
		for ($y = (int) ($g[1] * $h); $y <= $g[3] * $h; $y++) {
			for ($x = (int) ($g[0] * $w); $x <= $g[2] * $w; $x++) {
				if ("\0" === $solid[$y * $w + $x]) { $out[$y * $w + $x] = "\1"; }
			}
		}
	}

	// Clear the background and take the white out of the edge pixels.
	$near = mt_cutout_distance($out, $w, $h);
	imagealphablending($photo, false);
	imagesavealpha($photo, true);
	$x0 = $w; $x1 = 0; $y0 = $h; $y1 = 0;
	$last = (int) round($h * $bottom);
	for ($y = 0, $k = 0; $y < $last; $y++) {
		for ($x = 0; $x < $w; $x++, $k++) {
			if ("\1" === $out[$k]) {
				imagesetpixel($photo, $x, $y, 0x7fffffff);
				continue;
			}
			$x0 = min($x0, $x); $x1 = max($x1, $x); $y0 = min($y0, $y); $y1 = $y;
			if ($near[$k] <= "\4") {
				$a = min(1, (255 - ord($light[$k])) / ("\1" === $near[$k] ? 90 : ("\2" === $near[$k] ? 45 : 20)));
				if ($a <= .02) {
					imagesetpixel($photo, $x, $y, 0x7fffffff);
					continue;
				}
				$c = imagecolorat($photo, $x, $y);
				$v = 0;
				foreach (array(16, 8, 0) as $s) {
					$v |= max(0, (int) round(((($c >> $s) & 255) - 255 * (1 - $a)) / $a)) << $s;
				}
				imagesetpixel($photo, $x, $y, ((int) round(127 * (1 - $a)) << 24) | $v);
			}
		}
	}
	if ($x1 <= $x0 || $y1 <= $y0) {
		return false;
	}
	$cut = imagecrop($photo, array('x' => $x0, 'y' => $y0, 'width' => $x1 - $x0 + 1, 'height' => $y1 - $y0 + 1));
	imagedestroy($photo);
	if (!$cut) {
		return false;
	}
	imagealphablending($cut, false);
	imagesavealpha($cut, true);
	$ok = imagewebp($cut, $dest, 90);
	imagedestroy($cut);
	return $ok;
}

/**
 * Cut-out for a product: array(url, width, height, cut). Makes at most two
 * files per page load; until a file exists the normal photo is used.
 */
function mt_cutout($product_id) {
	static $made = 0;
	$img = (int) get_post_thumbnail_id($product_id);
	if (!$img) {
		return null;
	}
	$dir  = wp_upload_dir();
	$name = $img . '-c3.webp';
	$file = $dir['basedir'] . '/mt-cutouts/' . $name;
	if (!file_exists($file) && $made < 2 && function_exists('imagewebp') && !get_transient('mt_cut_' . $name)) {
		$made++;
		set_transient('mt_cut_' . $name, 1, 10 * MINUTE_IN_SECONDS);
		wp_mkdir_p(dirname($file));
		$src    = get_attached_file($img);
		$bottom = array(1937 => .9335, 1461 => .9125); // These photos include a reflection under the strap.
		$gaps   = array(
			1704 => array(array(.355, .195, .43, .235), array(.355, .75, .44, .785)),
			1872 => array(array(.36, .238, .42, .2625), array(.36, .662, .42, .69)),
		);
		if ($src && file_exists($src)) {
			mt_cutout_make($src, $file, isset($bottom[$img]) ? $bottom[$img] : 1, isset($gaps[$img]) ? $gaps[$img] : array());
		}
	}
	if (file_exists($file)) {
		$size  = getimagesize($file);
		$stamp = '?v=' . filemtime($file);
		$small = $img . '-c3-s.webp';
		$path  = $dir['basedir'] . '/mt-cutouts/' . $small;
		if ($size[1] > 1000 && !file_exists($path) && function_exists('imagecreatefromwebp') && ($im = @imagecreatefromwebp($file))) {
			// Lighter copy for phones, still sharp on a 3x screen.
			imagealphablending($im, false);
			imagesavealpha($im, true);
			$to = imagescale($im, (int) round($size[0] * 940 / $size[1]), 940, IMG_BICUBIC);
			if ($to) {
				imagealphablending($to, false);
				imagesavealpha($to, true);
				imagewebp($to, $path, 84);
				imagedestroy($to);
			}
			imagedestroy($im);
		}
		return array(
			'url'   => $dir['baseurl'] . '/mt-cutouts/' . $name . $stamp,
			'small' => $size[1] > 1000 && file_exists($path) ? $dir['baseurl'] . '/mt-cutouts/' . $small . $stamp : '',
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
	if ($c['cut'] && $c['small'] && !in_array($class, array('ct-hero__img', 'ct-top__img', 'ct-seam__img'), true)) {
		$c['url']   = $c['small']; // Shown small on every screen.
		$c['small'] = '';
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
