<?php
/**
 * WP-CLI access to the shop setup.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sets up the Tarkey shop.
 */
class Tarkey_CLI {

	/**
	 * Create settings, attributes, categories, pages, menus and the starter catalogue.
	 *
	 * ## OPTIONS
	 *
	 * [--update]
	 * : Also overwrite products and pages that already exist with the starter content.
	 *
	 * [--only=<part>]
	 * : Run one part: settings, terms, pages, products, photos, menus.
	 *
	 * ## EXAMPLES
	 *
	 *     wp tarkey setup
	 */
	public function setup( $args, $assoc ) {
		$only  = $assoc['only'] ?? '';
		$setup = new Tarkey_Setup();
		if ( $only && ! in_array( $only, Tarkey_Setup::PARTS, true ) ) {
			WP_CLI::error( 'Unknown part. Use one of: ' . implode( ', ', Tarkey_Setup::PARTS ) );
		}
		try {
			foreach ( $only ? array( $only ) : Tarkey_Setup::PARTS as $part ) {
				$setup->run( $part, isset( $assoc['update'] ) );
				WP_CLI::log( "Done: {$part}" );
			}
			$setup->run( 'finish' );
		} catch ( RuntimeException $problem ) {
			WP_CLI::error( $problem->getMessage() );
		}
		foreach ( $setup->missing as $file ) {
			WP_CLI::warning( "Missing photo: {$file}" );
		}
		WP_CLI::success( 'The Tarkey shop is set up.' );
	}
}
