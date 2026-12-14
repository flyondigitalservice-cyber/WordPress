<?php
/**
 * On-page and technical SEO for oneloveenergy.com.
 *
 * The site runs without an SEO plugin, so this class supplies what one would:
 * titles, meta descriptions, Open Graph / Twitter tags, canonicals for archives,
 * noindex for thin archives, a cleaner wp-sitemap.xml, image alt fallbacks,
 * search engine verification tags and IndexNow pings.
 *
 * It stands down when Yoast, Rank Math, SEOPress or AIOSEO is active.
 *
 * @package OneLove_SEO_Agent
 */

defined( 'ABSPATH' ) || exit;

class OLSA_SEO {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'redirect_author_archives' ), 1 );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'sitemap_taxonomies' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_exclude_pages' ), 10, 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( __CLASS__, 'sitemap_lastmod' ), 10, 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'image_alt' ), 20, 2 );
		add_action( 'wp_head', array( __CLASS__, 'verification_tags' ), 1 );
		add_action( 'parse_request', array( __CLASS__, 'serve_indexnow_key' ), 0 );
		add_action( 'transition_post_status', array( __CLASS__, 'indexnow_on_publish' ), 10, 3 );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'indexnow_on_product_update' ) );

		if ( self::seo_plugin_active() ) {
			return;
		}

		add_filter( 'pre_get_document_title', array( __CLASS__, 'document_title' ), 20 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'meta_tags' ), 3 );
	}

	/**
	 * Whether a full SEO plugin already handles titles and meta.
	 *
	 * @return bool
	 */
	public static function seo_plugin_active() {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
	}

	/* ---------------------------------------------------------------------
	 * Titles and descriptions
	 * ------------------------------------------------------------------- */

	/**
	 * Config key for the current request, or ''.
	 *
	 * @return string
	 */
	private static function meta_key() {
		if ( is_front_page() ) {
			return 'front';
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return 'shop';
		}
		if ( is_singular( 'product' ) ) {
			return 'product:' . get_post_field( 'post_name', get_queried_object_id() );
		}
		if ( is_page() ) {
			return (string) get_post_field( 'post_name', get_queried_object_id() );
		}
		return '';
	}

	/**
	 * Replace %price% with the live price of the current product.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function fill( $text ) {
		if ( false !== strpos( $text, '%price%' ) ) {
			$product = is_singular( 'product' ) && function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
			$text    = str_replace( '%price%', OLSA_Config::price_text( $product ), $text );
		}
		return $text;
	}

	/**
	 * Title from config, or a keyword-rich default for products and categories.
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public static function document_title( $title ) {
		$meta = OLSA_Config::get()['meta'];
		$key  = self::meta_key();
		if ( $key && ! empty( $meta[ $key ]['title'] ) ) {
			return self::fill( $meta[ $key ]['title'] );
		}
		if ( is_singular( 'product' ) ) {
			return single_post_title( '', false ) . ' | One Love Energy Drink';
		}
		if ( is_tax( 'product_cat' ) ) {
			return single_term_title( '', false ) . ' – Buy Online in India | One Love';
		}
		return $title;
	}

	/**
	 * Meta description for the current request.
	 *
	 * @return string
	 */
	public static function description() {
		$meta = OLSA_Config::get()['meta'];
		$key  = self::meta_key();
		if ( $key && ! empty( $meta[ $key ]['desc'] ) ) {
			return self::fill( $meta[ $key ]['desc'] );
		}

		$text = '';
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
				$product = wc_get_product( $post->ID );
				$text    = $product ? ( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ) : '';
			} else {
				$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$text = term_description();
		}

		if ( '' === trim( wp_strip_all_tags( (string) $text ) ) ) {
			$text = OLSA_Config::get()['summary'];
		}

		return self::trim( $text, 158 );
	}

	/**
	 * Plain text cut at a word boundary.
	 *
	 * @param string $text Text or HTML.
	 * @param int    $max  Max characters.
	 * @return string
	 */
	public static function trim( $text, $max ) {
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $text ) ), ENT_QUOTES, 'UTF-8' );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = mb_substr( $text, 0, $max - 1 );
		$sp  = mb_strrpos( $cut, ' ' );
		return rtrim( ( false !== $sp ? mb_substr( $cut, 0, $sp ) : $cut ), ' ,.;:–-' ) . '…';
	}

	/**
	 * Canonical URL for the current request (archives included), or ''.
	 *
	 * @return string
	 */
	public static function canonical() {
		if ( is_singular() ) {
			return (string) wp_get_canonical_url();
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$url = get_permalink( wc_get_page_id( 'shop' ) );
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$url = get_term_link( get_queried_object() );
		} else {
			return '';
		}
		if ( is_wp_error( $url ) || ! $url ) {
			return '';
		}
		$paged = (int) get_query_var( 'paged' );
		return $paged > 1 ? trailingslashit( $url ) . 'page/' . $paged . '/' : $url;
	}

	/**
	 * Best share image for the current request.
	 *
	 * @return string
	 */
	private static function share_image() {
		if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
			$src = wp_get_attachment_image_url( get_post_thumbnail_id( get_queried_object_id() ), 'large' );
			if ( $src ) {
				return $src;
			}
		}
		return OLSA_Config::get()['image'];
	}

	/**
	 * Description, canonical (archives), Open Graph and Twitter tags.
	 */
	public static function meta_tags() {
		if ( is_404() ) {
			return;
		}
		$c     = OLSA_Config::get();
		$desc  = self::description();
		$title = wp_get_document_title();
		$url   = self::canonical();
		$image = self::share_image();

		echo "\n<!-- One Love SEO Agent -->\n";
		if ( $desc ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $desc ) );
		}
		// WordPress prints rel=canonical for singular views only.
		if ( $url && ! is_singular() ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $url ) );
		}

		$type = is_singular( 'product' ) ? 'product' : ( is_front_page() ? 'website' : 'article' );
		$tags = array(
			'og:locale'      => 'en_IN',
			'og:type'        => $type,
			'og:site_name'   => $c['name'],
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url ? $url : home_url( add_query_arg( array() ) ),
			'og:image'       => $image,
		);
		foreach ( $tags as $prop => $value ) {
			if ( $value ) {
				printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $prop ), esc_attr( $value ) );
			}
		}

		if ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && '' !== $product->get_price() ) {
				printf( '<meta property="product:price:amount" content="%s" />' . "\n", esc_attr( wc_format_decimal( wc_get_price_to_display( $product ), 2 ) ) );
				printf( '<meta property="product:price:currency" content="%s" />' . "\n", esc_attr( get_woocommerce_currency() ) );
				printf( '<meta property="product:availability" content="%s" />' . "\n", $product->is_in_stock() ? 'in stock' : 'out of stock' );
			}
		}

		echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
		printf( '<meta name="twitter:title" content="%s" />' . "\n", esc_attr( $title ) );
		if ( $desc ) {
			printf( '<meta name="twitter:description" content="%s" />' . "\n", esc_attr( $desc ) );
		}
		printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $image ) );
		echo "<!-- / One Love SEO Agent -->\n";
	}

	/* ---------------------------------------------------------------------
	 * Indexing rules
	 * ------------------------------------------------------------------- */

	/**
	 * Keep thin or private views out of the index.
	 *
	 * Product tag archives repeat the shop grid word for word, search results
	 * and add-to-cart URLs are not landing pages.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function robots( $robots ) {
		$thin = is_tax( 'product_tag' ) || is_search() || is_author() || is_date() || is_attachment()
			|| isset( $_GET['add-to-cart'] ) || isset( $_GET['orderby'] ) || isset( $_GET['filter'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $thin ) {
			unset( $robots['index'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} elseif ( empty( $robots['noindex'] ) ) {
			$robots['max-snippet']       = '-1';
			$robots['max-video-preview'] = '-1';
		}
		return $robots;
	}

	/**
	 * Author archives expose the admin login (an email address) in the URL.
	 * The site has one author and no blog, so send them home, including ?author=N probes.
	 */
	public static function redirect_author_archives() {
		if ( is_author() || ( isset( $_GET['author'] ) && ! is_admin() ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Drop the users sitemap (it lists the admin's email-based slug).
	 *
	 * @param WP_Sitemaps_Provider|false $provider Provider.
	 * @param string                     $name     Name.
	 * @return WP_Sitemaps_Provider|false
	 */
	public static function sitemap_providers( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * Drop product tag archives from the sitemap (they duplicate the shop).
	 *
	 * @param array $taxonomies Taxonomies.
	 * @return array
	 */
	public static function sitemap_taxonomies( $taxonomies ) {
		unset( $taxonomies['product_tag'], $taxonomies['post_tag'], $taxonomies['post_format'] );
		return $taxonomies;
	}

	/**
	 * Keep cart, checkout and account pages out of the page sitemap.
	 *
	 * @param array  $args      Query args.
	 * @param string $post_type Post type.
	 * @return array
	 */
	public static function sitemap_exclude_pages( $args, $post_type ) {
		if ( 'page' === $post_type && function_exists( 'wc_get_page_id' ) ) {
			$ids = array_filter( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ), function ( $id ) {
				return $id > 0;
			} );
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $ids );
		}
		return $args;
	}

	/**
	 * Add <lastmod> so Google recrawls changed pages first.
	 *
	 * @param array   $entry Entry.
	 * @param WP_Post $post  Post.
	 * @return array
	 */
	public static function sitemap_lastmod( $entry, $post ) {
		$entry['lastmod'] = get_post_modified_time( 'c', true, $post );
		return $entry;
	}

	/**
	 * Fill empty alt text (the product gallery thumbnails pass alt="").
	 *
	 * @param array   $attr       Attributes.
	 * @param WP_Post $attachment Attachment.
	 * @return array
	 */
	public static function image_alt( $attr, $attachment ) {
		if ( isset( $attr['alt'] ) && '' !== trim( $attr['alt'] ) ) {
			return $attr;
		}
		$alt = trim( (string) get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ) );
		if ( '' === $alt && is_singular( 'product' ) ) {
			$alt = get_the_title( get_queried_object_id() ) . ' – One Love energy drink';
		}
		if ( '' === $alt ) {
			$alt = ucwords( trim( preg_replace( '/[-_]+|\d{6,}/', ' ', (string) $attachment->post_title ) ) );
		}
		if ( '' !== $alt ) {
			$attr['alt'] = $alt;
		}
		return $attr;
	}

	/* ---------------------------------------------------------------------
	 * Search engine verification and IndexNow
	 * ------------------------------------------------------------------- */

	/**
	 * Verification meta tags. Set with:
	 *   wp option update olsa_google_verification <token>
	 *   wp option update olsa_bing_verification <token>
	 */
	public static function verification_tags() {
		$tags = array(
			'google-site-verification' => get_option( 'olsa_google_verification' ),
			'msvalidate.01'            => get_option( 'olsa_bing_verification' ),
		);
		foreach ( $tags as $name => $token ) {
			if ( $token ) {
				printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $name ), esc_attr( $token ) );
			}
		}
	}

	/**
	 * IndexNow key, created on first use.
	 *
	 * @return string
	 */
	public static function indexnow_key() {
		$key = (string) get_option( 'olsa_indexnow_key' );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) ) {
			$key = md5( wp_generate_password( 32, true, true ) );
			update_option( 'olsa_indexnow_key', $key, false );
		}
		return $key;
	}

	/**
	 * Serve /<key>.txt so IndexNow engines can confirm site ownership.
	 */
	public static function serve_indexnow_key() {
		$key  = self::indexnow_key();
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( $key . '.txt' === $path ) {
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo $key; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}
	}

	/**
	 * Tell IndexNow engines (Bing, Yandex, Seznam, Naver) about changed URLs.
	 * Bing's index also feeds ChatGPT search and Copilot.
	 *
	 * @param string[] $urls URLs.
	 */
	public static function indexnow_ping( $urls ) {
		static $sent = array();
		$urls = array_values( array_diff( array_unique( array_filter( $urls ) ), $sent ) );
		$sent = array_merge( $sent, $urls );
		if ( ! $urls ||'production' !== wp_get_environment_type() || ! get_option( 'blog_public' ) ) {
			return;
		}
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		wp_remote_post(
			'https://api.indexnow.org/indexnow',
			array(
				'blocking' => false,
				'timeout'  => 3,
				'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'     => wp_json_encode(
					array(
						'host'        => $host,
						'key'         => self::indexnow_key(),
						'keyLocation' => home_url( '/' . self::indexnow_key() . '.txt' ),
						'urlList'     => $urls,
					)
				),
			)
		);
	}

	/**
	 * Ping on publish.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public static function indexnow_on_publish( $new, $old, $post ) {
		if ( 'publish' === $new && in_array( $post->post_type, array( 'page', 'post', 'product' ), true ) && ! wp_is_post_revision( $post ) ) {
			self::indexnow_ping( array( get_permalink( $post ) ) );
		}
	}

	/**
	 * Ping when a product's price or stock changes.
	 *
	 * @param int $product_id Product id.
	 */
	public static function indexnow_on_product_update( $product_id ) {
		if ( 'publish' === get_post_status( $product_id ) ) {
			self::indexnow_ping( array( get_permalink( $product_id ) ) );
		}
	}
}
