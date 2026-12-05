<?php
/**
 * Theme setup: supports, menus, image sizes, widget areas and block patterns.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports and navigation menus.
 */
function maison_aurelle_setup(): void {
	load_theme_textdomain( 'maison-aurelle', MAISON_AURELLE_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 360,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// WooCommerce: the theme ships its own gallery (zoom, lightbox, swipe) so the
	// wc-product-gallery-* supports are deliberately not declared.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 720,
			'single_image_width'    => 1200,
			'product_grid'          => array(
				'default_rows'    => 4,
				'min_rows'        => 1,
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 4,
			),
		)
	);

	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary'        => __( 'Primary navigation', 'maison-aurelle' ),
			'secondary'      => __( 'Header utility links', 'maison-aurelle' ),
			'footer-shop'    => __( 'Footer: Shop', 'maison-aurelle' ),
			'footer-maison'  => __( 'Footer: The Maison', 'maison-aurelle' ),
			'footer-service' => __( 'Footer: Client Care', 'maison-aurelle' ),
			'legal'          => __( 'Footer: Legal', 'maison-aurelle' ),
		)
	);

	// Image sizes used by editorial sections. Product sizes are managed by WooCommerce.
	add_image_size( 'maison-aurelle-hero', 2400, 1350, true );
	add_image_size( 'maison-aurelle-portrait', 1200, 1500, true );
	add_image_size( 'maison-aurelle-landscape', 1600, 1067, true );
	add_image_size( 'maison-aurelle-square', 800, 800, true );
}
add_action( 'after_setup_theme', 'maison_aurelle_setup' );

/**
 * Content width for embeds.
 */
function maison_aurelle_content_width(): void {
	$GLOBALS['content_width'] = apply_filters( 'maison_aurelle_content_width', 760 );
}
add_action( 'after_setup_theme', 'maison_aurelle_content_width', 0 );

/**
 * Widget areas.
 */
function maison_aurelle_widgets_init(): void {
	$common = array(
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);

	register_sidebar(
		array_merge(
			$common,
			array(
				'name'        => __( 'Shop filters (extra)', 'maison-aurelle' ),
				'id'          => 'shop-filters',
				'description' => __( 'Optional widgets shown under the built-in filters in the shop filter drawer.', 'maison-aurelle' ),
			)
		)
	);
	register_sidebar(
		array_merge(
			$common,
			array(
				'name'        => __( 'Journal sidebar', 'maison-aurelle' ),
				'id'          => 'journal',
				'description' => __( 'Shown beside single Journal articles.', 'maison-aurelle' ),
			)
		)
	);
}
add_action( 'widgets_init', 'maison_aurelle_widgets_init' );

/**
 * Block pattern category and editorial patterns for the block editor.
 */
function maison_aurelle_register_patterns(): void {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern_category( 'maison-aurelle', array( 'label' => __( 'Maison Aurelle', 'maison-aurelle' ) ) );

	register_block_pattern(
		'maison-aurelle/editorial-split',
		array(
			'title'      => __( 'Editorial split: image and story', 'maison-aurelle' ),
			'categories' => array( 'maison-aurelle' ),
			'content'    => '<!-- wp:media-text {"align":"wide","mediaPosition":"right","className":"is-style-ma-editorial"} --><div class="wp-block-media-text alignwide has-media-on-the-right is-stacked-on-mobile is-style-ma-editorial"><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"ma-eyebrow"} --><p class="ma-eyebrow">' . esc_html__( 'From the atelier', 'maison-aurelle' ) . '</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'A story told in light', 'maison-aurelle' ) . '</h2><!-- /wp:heading --><!-- wp:paragraph --><p>' . esc_html__( 'Write the story behind the piece here.', 'maison-aurelle' ) . '</p><!-- /wp:paragraph --></div><figure class="wp-block-media-text__media"></figure></div><!-- /wp:media-text -->',
		)
	);

	register_block_pattern(
		'maison-aurelle/pull-quote',
		array(
			'title'      => __( 'Editorial pull quote', 'maison-aurelle' ),
			'categories' => array( 'maison-aurelle' ),
			'content'    => '<!-- wp:quote {"className":"is-style-ma-pull"} --><blockquote class="wp-block-quote is-style-ma-pull"><!-- wp:paragraph --><p>' . esc_html__( 'A jewel is finished only when it disappears into the person who wears it.', 'maison-aurelle' ) . '</p><!-- /wp:paragraph --><cite>' . esc_html__( 'Head of Atelier', 'maison-aurelle' ) . '</cite></blockquote><!-- /wp:quote -->',
		)
	);

	register_block_style( 'core/quote', array( 'name' => 'ma-pull', 'label' => __( 'Editorial pull quote', 'maison-aurelle' ) ) );
	register_block_style( 'core/button', array( 'name' => 'ma-underline', 'label' => __( 'Underlined link', 'maison-aurelle' ) ) );
	register_block_style( 'core/media-text', array( 'name' => 'ma-editorial', 'label' => __( 'Editorial spacing', 'maison-aurelle' ) ) );
}
add_action( 'init', 'maison_aurelle_register_patterns' );
