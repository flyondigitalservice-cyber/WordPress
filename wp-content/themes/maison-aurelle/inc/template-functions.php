<?php
/**
 * Helper functions used across templates.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG icon set. Icons are decorative (aria-hidden) unless a label is passed.
 *
 * @param string $name  Icon name.
 * @param string $label Optional accessible label.
 */
function maison_aurelle_icon( string $name, string $label = '' ): string {
	$paths = array(
		'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
		'bag'       => '<path d="M5.5 8.5h13l-1 12h-11z"/><path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/>',
		'heart'     => '<path d="M12 20s-7.5-4.6-7.5-10A4.2 4.2 0 0 1 12 7.3 4.2 4.2 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z"/>',
		'user'      => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20.5c1.2-3.6 4-5.2 7.5-5.2s6.3 1.6 7.5 5.2"/>',
		'menu'      => '<path d="M3.5 8h17M3.5 16h17"/>',
		'close'     => '<path d="m6 6 12 12M18 6 6 18"/>',
		'arrow'     => '<path d="M4 12h15m-5-5 5 5-5 5"/>',
		'arrow-left' => '<path d="M20 12H5m5-5-5 5 5 5"/>',
		'chevron'   => '<path d="m7 10 5 5 5-5"/>',
		'plus'      => '<path d="M12 5v14M5 12h14"/>',
		'minus'     => '<path d="M5 12h14"/>',
		'filter'    => '<path d="M4 7h10m4 0h2M4 17h4m4 0h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
		'zoom'      => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5M11 8v6M8 11h6"/>',
		'truck'     => '<path d="M3 6.5h11v9H3zM14 10h4l3 3v2.5h-7z"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="17.5" cy="17.5" r="1.7"/>',
		'return'    => '<path d="M9 7 5 11l4 4"/><path d="M5 11h9a5 5 0 0 1 0 10h-3"/>',
		'gift'      => '<path d="M4 10h16v10H4zM3 7h18v3H3zM12 7v13"/><path d="M12 7c-1.5-3-5-3-5-1s3 1 5 1c2 0 5 1 5-1s-3.5-2-5 1"/>',
		'diamond'   => '<path d="M6 4h12l3 5-9 11L3 9z"/><path d="M3 9h18M9.5 4 8 9l4 11 4-11-1.5-5"/>',
		'calendar'  => '<rect x="4" y="5.5" width="16" height="15" rx="1"/><path d="M4 10h16M8 3.5v4M16 3.5v4"/>',
		'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="17" cy="7" r=".6" fill="currentColor"/>',
		'pinterest' => '<circle cx="12" cy="12" r="8.5"/><path d="M11 9.5c.6-1.6 4.5-1.6 4.5 1.4 0 2.6-2.4 3.6-3.6 2.4M11.8 10.5 9.5 20"/>',
		'facebook'  => '<path d="M14.5 8.5H13a1.5 1.5 0 0 0-1.5 1.5v10M9.5 13h5"/><circle cx="12" cy="12" r="8.5"/>',
		'youtube'   => '<rect x="3.5" y="6" width="17" height="12" rx="3"/><path d="m10.5 9.5 4 2.5-4 2.5z"/>',
		'check'     => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'lock'      => '<rect x="5" y="10.5" width="14" height="10" rx="1"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	$aria = $label
		? 'role="img" aria-label="' . esc_attr( $label ) . '"'
		: 'aria-hidden="true" focusable="false"';

	return '<svg class="ma-icon ma-icon--' . esc_attr( $name ) . '" ' . $aria . ' width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>';
}

/**
 * Echo an icon (already escaped markup).
 *
 * @param string $name  Icon name.
 * @param string $label Optional label.
 */
function maison_aurelle_the_icon( string $name, string $label = '' ): void {
	echo maison_aurelle_icon( $name, $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup, label escaped above.
}

/**
 * Get an image either from a Customizer attachment or from the theme's bundled editorial artwork.
 *
 * @param string $mod      Theme mod holding an attachment ID.
 * @param string $fallback File name inside assets/images/editorial/.
 * @param string $size     Registered image size.
 * @param array  $attr     Extra attributes (alt, class, loading, fetchpriority, sizes).
 */
function maison_aurelle_get_image( string $mod, string $fallback, string $size = 'large', array $attr = array() ): string {
	$attr = wp_parse_args(
		$attr,
		array(
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);

	$id = $mod ? absint( maison_aurelle_mod( $mod ) ) : 0;
	if ( $id && wp_attachment_is_image( $id ) ) {
		if ( '' === $attr['alt'] ) {
			unset( $attr['alt'] ); // Let WordPress use the attachment's own alt text.
		}
		return wp_get_attachment_image( $id, $size, false, $attr );
	}

	// A demo-imported attachment registered for this slot takes precedence over the bundled file.
	$demo_id = maison_aurelle_demo_attachment( $fallback );
	if ( $demo_id ) {
		if ( '' === $attr['alt'] ) {
			unset( $attr['alt'] );
		}
		return wp_get_attachment_image( $demo_id, $size, false, $attr );
	}

	$path = MAISON_AURELLE_DIR . '/assets/images/editorial/' . $fallback;
	if ( ! $fallback || ! file_exists( $path ) ) {
		return '';
	}

	$dims = maison_aurelle_image_dimensions( $path );
	$html = '<img src="' . esc_url( MAISON_AURELLE_URI . '/assets/images/editorial/' . $fallback ) . '"';
	if ( $dims ) {
		$html .= ' width="' . (int) $dims[0] . '" height="' . (int) $dims[1] . '"';
	}
	foreach ( $attr as $key => $value ) {
		if ( 'sizes' === $key ) {
			continue;
		}
		$html .= ' ' . esc_attr( $key ) . '="' . esc_attr( (string) $value ) . '"';
	}
	return $html . '>';
}

/**
 * Echo an image from {@see maison_aurelle_get_image()}.
 *
 * @param string $mod      Theme mod.
 * @param string $fallback Bundled file.
 * @param string $size     Size.
 * @param array  $attr     Attributes.
 */
function maison_aurelle_image( string $mod, string $fallback, string $size = 'large', array $attr = array() ): void {
	echo maison_aurelle_get_image( $mod, $fallback, $size, $attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts / core functions.
}

/**
 * Cached width/height of a bundled image, to prevent layout shift.
 *
 * @param string $path Absolute path.
 * @return array{0:int,1:int}|null
 */
function maison_aurelle_image_dimensions( string $path ): ?array {
	static $cache = array();
	if ( ! array_key_exists( $path, $cache ) ) {
		$size           = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( $path ) : getimagesize( $path );
		$cache[ $path ] = $size ? array( (int) $size[0], (int) $size[1] ) : null;
	}
	return $cache[ $path ];
}

/**
 * Attachment ID created by the demo importer for a bundled editorial file, if any.
 *
 * @param string $file File name.
 */
function maison_aurelle_demo_attachment( string $file ): int {
	if ( ! $file ) {
		return 0;
	}
	$map = get_option( 'maison_aurelle_demo_editorial', array() );
	$id  = is_array( $map ) && isset( $map[ $file ] ) ? absint( $map[ $file ] ) : 0;
	return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
}

/**
 * URL from a theme mod, falling back to an automatic URL.
 *
 * @param string $mod      Theme mod key.
 * @param string $fallback Fallback URL.
 */
function maison_aurelle_url( string $mod, string $fallback = '' ): string {
	$url = (string) maison_aurelle_mod( $mod );
	return $url ? $url : ( $fallback ? $fallback : home_url( '/' ) );
}

/**
 * Shop URL, or the home URL without WooCommerce.
 */
function maison_aurelle_shop_url(): string {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'shop' );
	}
	return home_url( '/' );
}

/**
 * Archive URL for a term slug in one of several taxonomies (first match wins).
 *
 * @param string   $slug       Term slug.
 * @param string[] $taxonomies Taxonomies to search.
 */
function maison_aurelle_term_url( string $slug, array $taxonomies = array( 'product_cat' ) ): string {
	foreach ( $taxonomies as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}
	return maison_aurelle_shop_url();
}

/**
 * Permalink of a page created by the demo importer (or matched by slug).
 *
 * @param string $key Demo key, also used as the fallback slug.
 */
function maison_aurelle_page_url( string $key ): string {
	$cache_key = 'page_url_' . $key;
	$url       = wp_cache_get( $cache_key, 'maison_aurelle' );
	if ( false !== $url ) {
		return $url;
	}

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_maison_aurelle_demo_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	$page = $pages ? (int) $pages[0] : 0;
	if ( ! $page ) {
		$by_path = get_page_by_path( $key );
		$page    = $by_path ? (int) $by_path->ID : 0;
	}

	$url = $page ? get_permalink( $page ) : home_url( '/' );
	wp_cache_set( $cache_key, $url, 'maison_aurelle' );
	return $url;
}

/**
 * Split a "value|label" theme mod into its two parts.
 *
 * @param string $mod Theme mod key.
 * @return array{0:string,1:string}
 */
function maison_aurelle_pair( string $mod ): array {
	$parts = array_map( 'trim', explode( '|', (string) maison_aurelle_mod( $mod ), 2 ) );
	return array( $parts[0] ?? '', $parts[1] ?? '' );
}

/**
 * Body classes.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function maison_aurelle_body_classes( array $classes ): array {
	if ( is_front_page() && maison_aurelle_mod( 'header_transparent' ) ) {
		$classes[] = 'has-transparent-header';
	}
	if ( maison_aurelle_mod( 'announcement_enable' ) ) {
		$classes[] = 'has-announcement';
	}
	if ( ! maison_aurelle_has_woocommerce() ) {
		$classes[] = 'no-woocommerce';
	}
	if ( is_singular() && ! is_front_page() && ! has_post_thumbnail() ) {
		$classes[] = 'no-featured-image';
	}
	return $classes;
}
add_filter( 'body_class', 'maison_aurelle_body_classes' );

/**
 * Pingback header on single posts.
 */
function maison_aurelle_pingback_header(): void {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">' . "\n", esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'maison_aurelle_pingback_header' );

/**
 * Shorter, cleaner excerpts.
 */
add_filter( 'excerpt_length', static fn() => 28 );
add_filter( 'excerpt_more', static fn() => '…' );

/**
 * Breadcrumb trail for non-WooCommerce views. Defers to Yoast SEO / Rank Math when active.
 */
function maison_aurelle_breadcrumbs(): void {
	if ( is_front_page() ) {
		return;
	}

	if ( function_exists( 'yoast_breadcrumb' ) && class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'breadcrumbs-enable', false ) ) {
		yoast_breadcrumb( '<nav class="ma-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'maison-aurelle' ) . '">', '</nav>' );
		return;
	}
	if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
		echo '<nav class="ma-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'maison-aurelle' ) . '">';
		rank_math_the_breadcrumbs();
		echo '</nav>';
		return;
	}

	$items = array( array( __( 'Home', 'maison-aurelle' ), home_url( '/' ) ) );

	if ( is_home() ) {
		$items[] = array( get_the_title( (int) get_option( 'page_for_posts' ) ) ?: __( 'Journal', 'maison-aurelle' ), '' );
	} elseif ( is_singular( 'post' ) ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog ) {
			$items[] = array( get_the_title( $blog ), get_permalink( $blog ) );
		}
		$items[] = array( get_the_title(), '' );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ancestor ) {
			$items[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
		}
		$items[] = array( get_the_title(), '' );
	} elseif ( is_search() ) {
		/* translators: %s: search query. */
		$items[] = array( sprintf( __( 'Search: %s', 'maison-aurelle' ), get_search_query() ), '' );
	} elseif ( is_archive() ) {
		$items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
	} elseif ( is_404() ) {
		$items[] = array( __( 'Page not found', 'maison-aurelle' ), '' );
	}

	echo '<nav class="ma-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'maison-aurelle' ) . '"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		echo '<li>';
		if ( $item[1] && $i !== $last ) {
			echo '<a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a>';
		} else {
			echo '<span aria-current="page">' . esc_html( $item[0] ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Social links from the Customizer.
 */
function maison_aurelle_social_links(): void {
	$links = array();
	foreach ( array( 'instagram', 'pinterest', 'facebook', 'youtube' ) as $network ) {
		$url = (string) maison_aurelle_mod( 'social_' . $network );
		if ( $url ) {
			$links[ $network ] = $url;
		}
	}
	if ( ! $links ) {
		return;
	}
	echo '<ul class="ma-social">';
	foreach ( $links as $network => $url ) {
		echo '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . maison_aurelle_icon( $network, ucfirst( $network ) ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</ul>';
}

/**
 * Fallback for menu locations without an assigned menu: list top-level pages.
 *
 * @param array $args wp_nav_menu args.
 */
function maison_aurelle_menu_fallback( array $args ): void {
	if ( empty( $args['menu_class'] ) ) {
		$args['menu_class'] = 'menu';
	}
	echo '<ul class="' . esc_attr( $args['menu_class'] ) . '">';
	if ( maison_aurelle_has_woocommerce() ) {
		echo '<li class="menu-item"><a href="' . esc_url( maison_aurelle_shop_url() ) . '">' . esc_html__( 'Shop', 'maison-aurelle' ) . '</a></li>';
	}
	wp_list_pages(
		array(
			'title_li' => '',
			'depth'    => 1,
			'number'   => 5,
			'exclude'  => implode( ',', array_filter( array( (int) get_option( 'page_on_front' ) ) ) ),
		)
	);
	echo '</ul>';
}
