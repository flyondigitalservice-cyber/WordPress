<?php
/**
 * Maison Aurelle functions and definitions.
 *
 * This file only bootstraps the theme. Every feature lives in its own file in /inc.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

define( 'MAISON_AURELLE_VERSION', '1.0.0' );
define( 'MAISON_AURELLE_DIR', get_template_directory() );
define( 'MAISON_AURELLE_URI', get_template_directory_uri() );

/**
 * Whether WooCommerce is active. The theme must work without it.
 */
function maison_aurelle_has_woocommerce(): bool {
	return class_exists( 'WooCommerce' );
}

$maison_aurelle_includes = array(
	'inc/setup.php',
	'inc/template-functions.php',
	'inc/template-tags.php',
	'inc/class-maison-aurelle-walker-nav.php',
	'inc/enqueue.php',
	'inc/customizer.php',
	'inc/performance.php',
	'inc/security.php',
	'inc/seo.php',
	'inc/forms.php',
	'inc/demo-importer.php',
);

foreach ( $maison_aurelle_includes as $maison_aurelle_file ) {
	require_once MAISON_AURELLE_DIR . '/' . $maison_aurelle_file;
}

// WooCommerce integration is only loaded when WooCommerce is active.
add_action(
	'after_setup_theme',
	static function () {
		if ( maison_aurelle_has_woocommerce() ) {
			require_once MAISON_AURELLE_DIR . '/inc/woocommerce.php';
			require_once MAISON_AURELLE_DIR . '/inc/wishlist.php';
			require_once MAISON_AURELLE_DIR . '/inc/recently-viewed.php';
		}
	},
	1
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once MAISON_AURELLE_DIR . '/inc/cli.php';
}
