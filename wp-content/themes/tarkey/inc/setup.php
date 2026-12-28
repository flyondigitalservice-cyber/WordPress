<?php
/**
 * Theme supports and menus.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1100,
				'product_grid'          => array(
					'default_columns' => 4,
					'default_rows'    => 6,
				),
			)
		);
		register_nav_menus(
			array(
				'primary'     => __( 'Main menu', 'tarkey' ),
				'footer_shop' => __( 'Footer: shop', 'tarkey' ),
				'footer_help' => __( 'Footer: help', 'tarkey' ),
			)
		);
		add_image_size( 'tarkey_wide', 1800, 1200, false );
	}
);

/* Thumbnails in the bag, the gallery strip and the colour swatches keep the 4:5 shape. */
add_filter( 'woocommerce_get_image_size_gallery_thumbnail', static fn() => array( 'width' => 160, 'height' => 200, 'crop' => 1 ) );

/* Emoji scripts are not used anywhere on this site. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
