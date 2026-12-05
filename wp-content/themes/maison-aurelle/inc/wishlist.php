<?php
/**
 * Lightweight wishlist.
 *
 * - Guests: product IDs in the `ma_wishlist` cookie (IDs only, validated on read).
 * - Customers: user meta `_maison_aurelle_wishlist`, merged with the cookie at login.
 * - The cookie mirrors the list for both, so button states can be set in the
 *   browser and full-page caching keeps working.
 * - Toggle via admin-ajax with a nonce. Display with [maison_aurelle_wishlist].
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

const MAISON_AURELLE_WISHLIST_COOKIE = 'ma_wishlist';
const MAISON_AURELLE_WISHLIST_META   = '_maison_aurelle_wishlist';
const MAISON_AURELLE_WISHLIST_MAX    = 60;

/**
 * Normalise a list of IDs to published products.
 *
 * @param array $ids Raw IDs.
 * @return int[]
 */
function maison_aurelle_wishlist_clean( array $ids ): array {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
	$ids = array_values( array_filter( $ids, static fn( $id ) => 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) );
	return array_slice( $ids, 0, MAISON_AURELLE_WISHLIST_MAX );
}

/**
 * IDs from the cookie.
 *
 * @return int[]
 */
function maison_aurelle_wishlist_from_cookie(): array {
	if ( empty( $_COOKIE[ MAISON_AURELLE_WISHLIST_COOKIE ] ) ) {
		return array();
	}
	$raw = sanitize_text_field( wp_unslash( $_COOKIE[ MAISON_AURELLE_WISHLIST_COOKIE ] ) );
	return maison_aurelle_wishlist_clean( explode( ',', $raw ) );
}

/**
 * Current visitor's wishlist.
 *
 * @return int[]
 */
function maison_aurelle_wishlist_get(): array {
	if ( is_user_logged_in() ) {
		$saved = get_user_meta( get_current_user_id(), MAISON_AURELLE_WISHLIST_META, true );
		return maison_aurelle_wishlist_clean( is_array( $saved ) ? $saved : array() );
	}
	return maison_aurelle_wishlist_from_cookie();
}

/**
 * Persist the wishlist.
 *
 * @param int[] $ids IDs.
 */
function maison_aurelle_wishlist_save( array $ids ): void {
	$ids = maison_aurelle_wishlist_clean( $ids );
	if ( is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), MAISON_AURELLE_WISHLIST_META, $ids );
	}
	if ( ! headers_sent() ) {
		setcookie(
			MAISON_AURELLE_WISHLIST_COOKIE,
			implode( ',', $ids ),
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => false, // Read by the theme script to mark saved pieces.
				'samesite' => 'Lax',
			)
		);
	}
}

/**
 * AJAX toggle.
 */
function maison_aurelle_wishlist_toggle(): void {
	check_ajax_referer( 'maison_aurelle_wishlist', 'nonce' );

	$id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	if ( ! $id || 'product' !== get_post_type( $id ) ) {
		wp_send_json_error( array( 'message' => __( 'Unknown product.', 'maison-aurelle' ) ), 400 );
	}

	$list = maison_aurelle_wishlist_get();
	if ( in_array( $id, $list, true ) ) {
		$list  = array_values( array_diff( $list, array( $id ) ) );
		$added = false;
	} else {
		array_unshift( $list, $id );
		$added = true;
	}
	maison_aurelle_wishlist_save( $list );

	wp_send_json_success(
		array(
			'added' => $added,
			'ids'   => maison_aurelle_wishlist_clean( $list ),
		)
	);
}
add_action( 'wp_ajax_maison_aurelle_wishlist', 'maison_aurelle_wishlist_toggle' );
add_action( 'wp_ajax_nopriv_maison_aurelle_wishlist', 'maison_aurelle_wishlist_toggle' );

/**
 * Merge the guest list into the account on login.
 *
 * @param string  $login User login.
 * @param WP_User $user  User.
 */
function maison_aurelle_wishlist_merge( string $login, WP_User $user ): void {
	$guest = maison_aurelle_wishlist_from_cookie();
	$saved = get_user_meta( $user->ID, MAISON_AURELLE_WISHLIST_META, true );
	$saved = is_array( $saved ) ? $saved : array();
	$merged = maison_aurelle_wishlist_clean( array_merge( $guest, $saved ) );
	update_user_meta( $user->ID, MAISON_AURELLE_WISHLIST_META, $merged );
	if ( ! headers_sent() ) {
		setcookie( MAISON_AURELLE_WISHLIST_COOKIE, implode( ',', $merged ), time() + YEAR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
	}
}
add_action( 'wp_login', 'maison_aurelle_wishlist_merge', 10, 2 );

/**
 * Keep the cookie in sync for logged-in customers on page views (e.g. after login on another device).
 */
function maison_aurelle_wishlist_sync_cookie(): void {
	if ( ! is_user_logged_in() || is_admin() || wp_doing_ajax() ) {
		return;
	}
	$ids    = maison_aurelle_wishlist_get();
	$cookie = isset( $_COOKIE[ MAISON_AURELLE_WISHLIST_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ MAISON_AURELLE_WISHLIST_COOKIE ] ) ) : '';
	if ( implode( ',', $ids ) !== $cookie && ! headers_sent() ) {
		setcookie( MAISON_AURELLE_WISHLIST_COOKIE, implode( ',', $ids ), time() + YEAR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
	}
}
add_action( 'template_redirect', 'maison_aurelle_wishlist_sync_cookie' );

/**
 * Heart toggle button.
 *
 * @param int  $product_id Product ID.
 * @param bool $with_label Show a text label.
 */
function maison_aurelle_wishlist_button( int $product_id, bool $with_label = false ): void {
	$title = get_the_title( $product_id );
	printf(
		'<button type="button" class="ma-wish%1$s" data-wishlist="%2$d" aria-pressed="false" aria-label="%3$s">%4$s%5$s</button>',
		$with_label ? ' ma-wish--labelled' : '',
		(int) $product_id,
		/* translators: %s: product name. */
		esc_attr( sprintf( __( 'Save %s to wishlist', 'maison-aurelle' ), $title ) ),
		maison_aurelle_icon( 'heart' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$with_label ? '<span class="ma-wish__label">' . esc_html__( 'Wishlist', 'maison-aurelle' ) . '</span>' : ''
	);
}

/**
 * [maison_aurelle_wishlist] shortcode: the saved pieces as a product grid.
 */
function maison_aurelle_wishlist_shortcode(): string {
	$ids = maison_aurelle_wishlist_get();
	ob_start();
	echo '<div class="ma-wishlist" data-wishlist-page>';
	if ( ! $ids ) {
		echo '<div class="ma-empty-state">' . maison_aurelle_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<h2>' . esc_html__( 'Your wishlist is empty', 'maison-aurelle' ) . '</h2>';
		echo '<p>' . esc_html__( 'Tap the heart on any piece to keep it here for later.', 'maison-aurelle' ) . '</p>';
		echo '<a class="ma-btn ma-btn--dark" href="' . esc_url( maison_aurelle_shop_url() ) . '">' . esc_html__( 'Explore the collections', 'maison-aurelle' ) . '</a></div>';
	} else {
		/* translators: %d: number of pieces. */
		echo '<p class="ma-wishlist__count">' . esc_html( sprintf( _n( '%d piece saved', '%d pieces saved', count( $ids ), 'maison-aurelle' ), count( $ids ) ) ) . '</p>';
		maison_aurelle_product_loop(
			array(
				'include' => $ids,
				'limit'   => count( $ids ),
				'orderby' => 'post__in',
			),
			'ma-wishlist__grid'
		);
		if ( ! is_user_logged_in() ) {
			echo '<p class="ma-wishlist__note">' . wp_kses_post(
				sprintf(
					/* translators: %s: account link. */
					__( 'Your wishlist is saved in this browser. <a href="%s">Sign in</a> to keep it on every device.', 'maison-aurelle' ),
					esc_url( wc_get_page_permalink( 'myaccount' ) )
				)
			) . '</p>';
		}
	}
	echo '</div>';
	return (string) ob_get_clean();
}
add_shortcode( 'maison_aurelle_wishlist', 'maison_aurelle_wishlist_shortcode' );

/**
 * Do not cache the wishlist page in page caches that honour DONOTCACHEPAGE.
 */
add_action(
	'template_redirect',
	static function () {
		if ( is_page() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'maison_aurelle_wishlist' ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}
);
