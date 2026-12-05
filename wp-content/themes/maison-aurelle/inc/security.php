<?php
/**
 * Light, theme-appropriate hardening. Server-level security remains the host's job.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

// Do not advertise the WordPress version.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/**
 * Conservative security headers for front-end responses.
 */
function maison_aurelle_security_headers(): void {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'X-Frame-Options: SAMEORIGIN' );
}
add_action( 'send_headers', 'maison_aurelle_security_headers' );

/**
 * Do not reveal whether a username or the password was wrong.
 */
add_filter(
	'login_errors',
	static fn() => esc_html__( 'The login details you entered are incorrect.', 'maison-aurelle' )
);

/**
 * Prevent user enumeration through ?author=N on the front end.
 */
function maison_aurelle_block_author_scan(): void {
	if ( is_admin() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
	if ( isset( $_GET['author'] ) && is_numeric( wp_unslash( $_GET['author'] ) ) && ! is_user_logged_in() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'maison_aurelle_block_author_scan', 1 );
