<?php
/**
 * Trims WordPress's own sitemap to pages worth indexing.
 *
 * WordPress already adds <lastmod>, and robots.txt already lists the sitemap
 * and lets every crawler read the shop, so neither needs changing.
 *
 * @package Craft_Time_SEO
 */

defined( 'ABSPATH' ) || exit;

class CTSEO_Sitemap {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'taxonomies' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'posts' ), 10, 2 );
	}

	/**
	 * Drop the users sitemap: it publishes the administrator's login name.
	 *
	 * @param WP_Sitemaps_Provider $provider Provider.
	 * @param string               $name     Name.
	 * @return WP_Sitemaps_Provider|false
	 */
	public static function providers( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * Keep product categories only; blog archives are empty of content here.
	 *
	 * @param WP_Taxonomy[] $taxonomies Taxonomies.
	 * @return WP_Taxonomy[]
	 */
	public static function taxonomies( $taxonomies ) {
		unset( $taxonomies['category'], $taxonomies['post_tag'], $taxonomies['post_format'], $taxonomies['product_tag'] );
		return $taxonomies;
	}

	/**
	 * Leave out cart, checkout, account and WordPress's sample post.
	 *
	 * @param array  $args      Query arguments.
	 * @param string $post_type Post type.
	 * @return array
	 */
	public static function posts( $args, $post_type ) {
		$skip = array();
		if ( 'page' === $post_type ) {
			$skip = array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) );
		} elseif ( 'post' === $post_type ) {
			$sample = get_page_by_path( 'hello-world', OBJECT, 'post' );
			$skip   = $sample ? array( $sample->ID ) : array();
		}
		$skip = array_filter(
			$skip,
			static function ( $id ) {
				return $id > 0;
			}
		);
		if ( $skip ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $skip ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}
		return $args;
	}
}
