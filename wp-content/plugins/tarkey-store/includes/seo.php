<?php
/**
 * Light SEO: description, social preview and organisation schema. Steps aside for the Tarkey theme's own SEO or a full SEO plugin.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	static function () {
		if ( defined( 'TARKEY_THEME_SEO' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
			return;
		}
		$description = get_bloginfo( 'description' );
		$image       = '';
		$url         = home_url( add_query_arg( array(), $GLOBALS['wp']->request ? user_trailingslashit( $GLOBALS['wp']->request ) : '/' ) );
		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$excerpt = wp_strip_all_tags( get_post_field( 'post_excerpt', $post_id ) );
			$url     = get_permalink( $post_id );
			$image   = (string) get_the_post_thumbnail_url( $post_id, 'large' );
			if ( $excerpt ) {
				$description = $excerpt;
			}
		} elseif ( is_tax() ) {
			$term_description = wp_strip_all_tags( term_description() );
			if ( $term_description ) {
				$description = $term_description;
			}
		}
		if ( ! $image ) {
			$fallback = get_theme_file_path( 'assets/images/share.jpg' );
			$image    = is_readable( $fallback ) ? get_theme_file_uri( 'assets/images/share.jpg' ) : '';
		}
		$description = wp_html_excerpt( $description, 155 );
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
		printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( wp_get_document_title() ) );
		printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $description ) );
		printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $url ) );
		printf( "<meta property=\"og:type\" content=\"%s\">\n", is_singular( 'product' ) ? 'product' : 'website' );
		if ( $image ) {
			printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $image ) );
		}
		if ( is_front_page() ) {
			$schema = array(
				'@context' => 'https://schema.org',
				'@type'    => 'ClothingStore',
				'name'     => get_bloginfo( 'name' ),
				'url'      => home_url( '/' ),
				'logo'     => get_theme_file_uri( 'assets/images/tarkey-logo.png' ),
				'address'  => array(
					'@type'           => 'PostalAddress',
					'addressLocality' => 'Mumbai',
					'addressRegion'   => 'Maharashtra',
					'addressCountry'  => 'IN',
				),
				'sameAs'   => array_values( array_filter( array( tarkey_option( 'instagram' ) ) ) ),
			);
			if ( tarkey_option( 'phone' ) ) {
				$schema['telephone'] = tarkey_option( 'phone' );
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		}
	},
	5
);
