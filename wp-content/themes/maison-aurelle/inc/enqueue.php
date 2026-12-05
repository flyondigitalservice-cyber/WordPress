<?php
/**
 * Styles, scripts and font preloading.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Asset path helper: uses the .min version when it exists and SCRIPT_DEBUG is off.
 *
 * @param string $relative Path relative to the theme, e.g. assets/css/main.css.
 * @return array{0:string,1:string} URL and version.
 */
function maison_aurelle_asset( string $relative ): array {
	$use_min = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );
	if ( $use_min ) {
		$min = preg_replace( '/\.(css|js)$/', '.min.$1', $relative );
		if ( $min && file_exists( MAISON_AURELLE_DIR . '/' . $min ) ) {
			$relative = $min;
		}
	}
	$file    = MAISON_AURELLE_DIR . '/' . $relative;
	$version = file_exists( $file ) ? (string) filemtime( $file ) : MAISON_AURELLE_VERSION;
	return array( MAISON_AURELLE_URI . '/' . $relative, $version );
}

/**
 * Front-end assets.
 */
function maison_aurelle_enqueue_assets(): void {
	[ $css, $css_ver ] = maison_aurelle_asset( 'assets/css/main.css' );
	wp_enqueue_style( 'maison-aurelle', $css, array(), $css_ver );
	wp_add_inline_style( 'maison-aurelle', maison_aurelle_color_css() );

	if ( maison_aurelle_has_woocommerce() ) {
		[ $wc_css, $wc_ver ] = maison_aurelle_asset( 'assets/css/woocommerce.css' );
		wp_enqueue_style( 'maison-aurelle-woocommerce', $wc_css, array( 'maison-aurelle' ), $wc_ver );
	}

	[ $js, $js_ver ] = maison_aurelle_asset( 'assets/js/main.js' );
	wp_enqueue_script(
		'maison-aurelle',
		$js,
		array(),
		$js_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'maison-aurelle',
		'maisonAurelle',
		array(
			'i18n' => array(
				'openMenu'  => __( 'Open menu', 'maison-aurelle' ),
				'closeMenu' => __( 'Close menu', 'maison-aurelle' ),
				'submenu'   => __( 'Show submenu', 'maison-aurelle' ),
			),
		)
	);

	if ( maison_aurelle_has_woocommerce() ) {
		[ $shop_js, $shop_ver ] = maison_aurelle_asset( 'assets/js/shop.js' );
		wp_enqueue_script(
			'maison-aurelle-shop',
			$shop_js,
			array( 'maison-aurelle' ),
			$shop_ver,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'maison-aurelle-shop',
			'maisonAurelleShop',
			array(
				'ajaxUrl'     => WC_AJAX::get_endpoint( '%%endpoint%%' ),
				'adminAjax'   => admin_url( 'admin-ajax.php' ),
				'storeApi'    => esc_url_raw( rest_url( 'wc/store/v1/products' ) ),
				'cartNonce'   => wp_create_nonce( 'maison_aurelle_cart' ),
				'wishNonce'   => wp_create_nonce( 'maison_aurelle_wishlist' ),
				'wishlistUrl' => maison_aurelle_page_url( 'wishlist' ),
				'checkoutUrl' => wc_get_checkout_url(),
				'currency'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'i18n'        => array(
					'added'       => __( 'Added to your bag', 'maison-aurelle' ),
					'error'       => __( 'Something went wrong. Please try again.', 'maison-aurelle' ),
					'wishAdded'   => __( 'Saved to your wishlist', 'maison-aurelle' ),
					'wishRemoved' => __( 'Removed from your wishlist', 'maison-aurelle' ),
					'noResults'   => __( 'No pieces match your search.', 'maison-aurelle' ),
					'viewAll'     => __( 'View all results', 'maison-aurelle' ),
					'chooseOpt'   => __( 'Please choose your options first.', 'maison-aurelle' ),
				),
			)
		);
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) && ! is_singular( 'product' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'maison_aurelle_enqueue_assets' );

/**
 * Preload the two critical font files and expose the font-face declarations early.
 */
function maison_aurelle_preload_fonts(): void {
	$fonts = array(
		'assets/fonts/cormorant-garamond-latin-400-normal.woff2',
		'assets/fonts/jost-latin-wght-normal.woff2',
	);
	foreach ( $fonts as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( MAISON_AURELLE_URI . '/' . $font )
		);
	}
}
add_action( 'wp_head', 'maison_aurelle_preload_fonts', 1 );

/**
 * Block editor assets: brand fonts and typography in the editor canvas.
 */
function maison_aurelle_editor_assets(): void {
	[ $css, $ver ] = maison_aurelle_asset( 'assets/css/editor.css' );
	wp_enqueue_style( 'maison-aurelle-editor-fonts', $css, array(), $ver );
}
add_action( 'enqueue_block_editor_assets', 'maison_aurelle_editor_assets' );
