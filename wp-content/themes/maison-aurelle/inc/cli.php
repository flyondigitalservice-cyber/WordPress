<?php
/**
 * WP-CLI commands.
 *
 *   wp maison-aurelle import [--set-homepage] [--refresh-images]
 *   wp maison-aurelle refresh-images
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

WP_CLI::add_command(
	'maison-aurelle import',
	/**
	 * Import the Maison Aurelle demo content without touching existing content.
	 *
	 * ## OPTIONS
	 *
	 * [--set-homepage]
	 * : Also set the demo homepage and journal as the static front/posts pages (only if none is set).
	 *
	 * [--assign-menus]
	 * : Assign demo menus to empty menu locations.
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Flags.
	 */
	static function ( $args, $assoc_args ) {
		$importer = new Maison_Aurelle_Demo_Importer();
		$log      = $importer->run(
			array(
				'set_homepage' => isset( $assoc_args['set-homepage'] ),
				'assign_menus' => isset( $assoc_args['assign-menus'] ),
			)
		);
		foreach ( $log as $line ) {
			WP_CLI::log( $line );
		}
		WP_CLI::success( 'Demo import finished.' );
	}
);

WP_CLI::add_command(
	'maison-aurelle refresh-images',
	/**
	 * Replace demo images in the Media Library with changed files from the theme's demo/images folder.
	 */
	static function () {
		$importer = new Maison_Aurelle_Demo_Importer();
		foreach ( $importer->refresh_images() as $line ) {
			WP_CLI::log( $line );
		}
		WP_CLI::success( 'Images refreshed.' );
	}
);
