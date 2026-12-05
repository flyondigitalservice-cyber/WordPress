<?php
/**
 * Front-end performance tweaks. Nothing here removes functionality that
 * content or plugins depend on.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remove the emoji detection script and styles (modern browsers render emoji natively).
 */
function maison_aurelle_disable_emojis(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'maison_aurelle_disable_emojis' );

/**
 * The theme ships complete WooCommerce styling, so WooCommerce's own
 * general/layout/smallscreen stylesheets are not loaded (saves ~70 KB of CSS).
 * Block-based Cart & Checkout styles are untouched.
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/**
 * Give the first content image on singular views high fetch priority (helps LCP)
 * and leave the rest lazy-loaded by core.
 *
 * @param array        $attr       Attributes.
 * @param WP_Post      $attachment Attachment.
 * @param string|int[] $size       Size.
 * @return array
 */
function maison_aurelle_thumbnail_priority( array $attr, $attachment, $size ): array {
	if ( is_singular( 'post' ) && in_the_loop() && is_main_query() && get_post_thumbnail_id() === $attachment->ID && 'maison-aurelle-hero' === $size ) {
		$attr['fetchpriority'] = 'high';
		$attr['loading']       = 'eager';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'maison_aurelle_thumbnail_priority', 10, 3 );

/**
 * Allow WebP and AVIF uploads where the server supports them (core does by default
 * since 6.5; kept for older installs).
 *
 * @param array $mimes Mime types.
 * @return array
 */
function maison_aurelle_mime_types( array $mimes ): array {
	$mimes['webp'] = 'image/webp';
	$mimes['avif'] = 'image/avif';
	return $mimes;
}
add_filter( 'upload_mimes', 'maison_aurelle_mime_types' );
