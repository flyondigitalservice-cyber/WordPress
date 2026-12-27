<?php
/**
 * Plugin Name:       Craft Time SEO
 * Description:       Search and AI-assistant layer for crafttimewatch.com: titles, meta descriptions, canonicals, social tags, store and collection structured data, richer WooCommerce product data, a cleaner sitemap and an accurate llms.txt.
 * Version:           1.0.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Flyon Digital Service
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       craft-time-seo
 *
 * @package Craft_Time_SEO
 */

defined( 'ABSPATH' ) || exit;

define( 'CTSEO_VERSION', '1.0.1' );
define( 'CTSEO_DIR', plugin_dir_path( __FILE__ ) );

require_once CTSEO_DIR . 'includes/class-ctseo-catalog.php';
require_once CTSEO_DIR . 'includes/class-ctseo-meta.php';
require_once CTSEO_DIR . 'includes/class-ctseo-schema.php';
require_once CTSEO_DIR . 'includes/class-ctseo-sitemap.php';
require_once CTSEO_DIR . 'includes/class-ctseo-llms.php';

register_activation_hook( __FILE__, array( 'CTSEO_LLMS', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CTSEO_LLMS', 'deactivate' ) );

/**
 * Start once WooCommerce and any SEO plugin have loaded.
 */
function ctseo_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	CTSEO_LLMS::init();

	// A full SEO plugin prints its own titles, tags, schema and sitemap. Never duplicate them.
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
		return;
	}
	CTSEO_Meta::init();
	CTSEO_Schema::init();
	CTSEO_Sitemap::init();
}
add_action( 'plugins_loaded', 'ctseo_init', 20 );
