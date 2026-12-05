<?php
/**
 * SEO foundations: Organization/WebSite/Article JSON-LD and Open Graph tags.
 *
 * Everything here steps aside automatically when Yoast SEO, Rank Math, SEOPress or
 * All in One SEO is active, so there is never duplicated markup. Product structured
 * data and product breadcrumbs are produced by WooCommerce itself.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a dedicated SEO plugin is handling metadata.
 */
function maison_aurelle_seo_plugin_active(): bool {
	$active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
	return (bool) apply_filters( 'maison_aurelle_seo_plugin_active', $active );
}

/**
 * Print a JSON-LD block.
 *
 * @param array $data Schema data.
 */
function maison_aurelle_print_jsonld( array $data ): void {
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}

/**
 * Organization + WebSite schema on the front page, Article schema on posts.
 */
function maison_aurelle_schema(): void {
	if ( maison_aurelle_seo_plugin_active() ) {
		return;
	}

	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : MAISON_AURELLE_URI . '/assets/images/brand/logo-mark.png';

	if ( is_front_page() ) {
		$same_as = array_values(
			array_filter(
				array_map(
					static fn( $n ) => (string) maison_aurelle_mod( 'social_' . $n ),
					array( 'instagram', 'pinterest', 'facebook', 'youtube' )
				)
			)
		);

		$org = array(
			'@context' => 'https://schema.org',
			'@type'    => 'JewelryStore',
			'@id'      => home_url( '/#organization' ),
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
			'logo'     => $logo,
			'image'    => $logo,
		);
		if ( maison_aurelle_mod( 'footer_phone' ) ) {
			$org['telephone'] = (string) maison_aurelle_mod( 'footer_phone' );
		}
		if ( maison_aurelle_mod( 'footer_email' ) ) {
			$org['email'] = (string) maison_aurelle_mod( 'footer_email' );
		}
		if ( maison_aurelle_mod( 'footer_address' ) ) {
			$org['address'] = (string) maison_aurelle_mod( 'footer_address' );
		}
		if ( $same_as ) {
			$org['sameAs'] = $same_as;
		}
		maison_aurelle_print_jsonld( $org );

		$site = array(
			'@context'  => 'https://schema.org',
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'name'      => get_bloginfo( 'name' ),
			'url'       => home_url( '/' ),
			'publisher' => array( '@id' => home_url( '/#organization' ) ),
		);
		$site['potentialAction'] = array(
			'@type'       => 'SearchAction',
			'target'      => home_url( '/?s={search_term_string}' . ( maison_aurelle_has_woocommerce() ? '&post_type=product' : '' ) ),
			'query-input' => 'required name=search_term_string',
		);
		maison_aurelle_print_jsonld( $site );
	}

	if ( is_singular( 'post' ) ) {
		$post    = get_queried_object();
		$article = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'datePublished'    => get_the_date( DATE_W3C, $post ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
			'mainEntityOfPage' => get_permalink( $post ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', (int) $post->post_author ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'logo'  => array(
					'@type' => 'ImageObject',
					'url'   => $logo,
				),
			),
			'description'      => wp_strip_all_tags( get_the_excerpt( $post ) ),
		);
		if ( has_post_thumbnail( $post ) ) {
			$article['image'] = get_the_post_thumbnail_url( $post, 'full' );
		}
		maison_aurelle_print_jsonld( $article );
	}
}
add_action( 'wp_head', 'maison_aurelle_schema', 20 );

/**
 * Basic Open Graph and Twitter card tags.
 */
function maison_aurelle_open_graph(): void {
	if ( maison_aurelle_seo_plugin_active() || is_404() ) {
		return;
	}

	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$desc  = get_bloginfo( 'description' );
	$image = '';
	$type  = 'website';

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( has_excerpt( $post ) || ! empty( $post->post_content ) ) {
			$desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content ) ), 30, '…' );
		}
		if ( has_post_thumbnail( $post ) ) {
			$image = (string) get_the_post_thumbnail_url( $post, 'large' );
		}
		$type = is_singular( 'product' ) ? 'product' : ( is_singular( 'post' ) ? 'article' : 'website' );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && $term->description ) {
			$desc = wp_trim_words( wp_strip_all_tags( $term->description ), 30, '…' );
		}
	}

	$tags = array(
		'og:type'        => $type,
		'og:title'       => $title,
		'og:description' => $desc,
		'og:url'         => $url,
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:image'       => $image,
		'twitter:card'   => $image ? 'summary_large_image' : 'summary',
	);

	foreach ( $tags as $property => $content ) {
		if ( '' === (string) $content ) {
			continue;
		}
		$attr = str_starts_with( $property, 'twitter:' ) ? 'name' : 'property';
		printf( '<meta %1$s="%2$s" content="%3$s">' . "\n", esc_attr( $attr ), esc_attr( $property ), esc_attr( (string) $content ) );
	}
	if ( $desc && ! is_front_page() ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	} elseif ( is_front_page() && get_bloginfo( 'description' ) ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( get_bloginfo( 'description' ) ) );
	}
}
add_action( 'wp_head', 'maison_aurelle_open_graph', 5 );

/**
 * Title separator.
 */
add_filter( 'document_title_separator', static fn() => '—' );
