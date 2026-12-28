<?php
/**
 * Plugin Name:       Tarkey Store
 * Description:       Store features for Tarkey Life Co.: colour families, cart drawer, live search, wishlist, wholesale order sheet, WhatsApp order confirmation, size exchanges, India checkout rules and a one-command catalogue setup.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * Author:            Flyon Digital Service
 * License:           GPL-2.0-or-later
 * Text Domain:       tarkey-store
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

define( 'TARKEY_STORE_VERSION', '1.1.0' );
define( 'TARKEY_STORE_DIR', plugin_dir_path( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

require_once TARKEY_STORE_DIR . 'includes/settings.php';
require_once TARKEY_STORE_DIR . 'includes/enquiries.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once TARKEY_STORE_DIR . 'includes/catalog.php';
		require_once TARKEY_STORE_DIR . 'includes/ajax.php';
		require_once TARKEY_STORE_DIR . 'includes/checkout.php';
		require_once TARKEY_STORE_DIR . 'includes/wholesale.php';
		require_once TARKEY_STORE_DIR . 'includes/order-confirm.php';
		require_once TARKEY_STORE_DIR . 'includes/exchange.php';
		require_once TARKEY_STORE_DIR . 'includes/seo.php';
		require_once TARKEY_STORE_DIR . 'includes/setup-page.php';
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once TARKEY_STORE_DIR . 'includes/class-tarkey-setup.php';
			require_once TARKEY_STORE_DIR . 'includes/class-tarkey-cli.php';
			WP_CLI::add_command( 'tarkey', 'Tarkey_CLI' );
		}
	}
);
