<?php
/**
 * Titles, meta descriptions, canonicals, robots rules and social tags.
 *
 * WooCommerce 11.4+ adds Open Graph tags to shop, category and product pages
 * and skips any tag the page already has, so the tags printed here replace its
 * versions and it fills in the rest (price, stock, product images). It prints
 * nothing on the homepage.
 *
 * @package Craft_Time_SEO
 */

defined( 'ABSPATH' ) || exit;

class CTSEO_Meta {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'pre_get_document_title', array( __CLASS__, 'document_title' ), 20 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'output' ), 3 );
	}

	/**
	 * Which kind of page this is: home, shop, category, product or ''.
	 *
	 * @return string
	 */
	public static function view() {
		if ( is_search() || is_404() || is_feed() ) {
			return '';
		}
		if ( is_front_page() ) {
			return 'home';
		}
		if ( is_product() ) {
			return 'product';
		}
		if ( is_product_category() ) {
			return 'category';
		}
		return is_shop() ? 'shop' : '';
	}

	/**
	 * Whether the catalogue is narrowed by a filter, so the page is a slice of another one.
	 *
	 * @return bool
	 */
	public static function is_filtered() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		foreach ( array_keys( $_GET ) as $key ) {
			if ( in_array( $key, array( 'on_sale', 'min_discount', 'min_price', 'max_price', 'rating_filter', 'add-to-cart' ), true ) || 0 === strpos( (string) $key, 'filter_' ) ) {
				return true;
			}
		}
		// phpcs:enable
		return false;
	}

	/**
	 * Plain-text title, or '' to keep WordPress's own.
	 *
	 * @return string
	 */
	public static function title() {
		$name = CTSEO_Catalog::name();
		switch ( self::view() ) {
			case 'home':
				$brands = array_map( array( 'CTSEO_Catalog', 'plain' ), wp_list_pluck( CTSEO_Catalog::brands(), 'name' ) );
				$title  = $brands
					? sprintf( '%s | %s Watches in Dubai', $name, CTSEO_Catalog::sentence_list( $brands ) )
					: sprintf( '%s | Watch Boutique in Dubai', $name );
				return $title;
			case 'shop':
				$title = 'All Watches in Dubai, UAE';
				break;
			case 'category':
				$title = CTSEO_Catalog::category_label( get_queried_object() ) . ' in Dubai, UAE';
				break;
			case 'product':
				$title = CTSEO_Catalog::plain( get_post_field( 'post_title', get_queried_object_id() ) );
				if ( false === stripos( $title, 'watch' ) ) {
					$title .= ' Watch';
				}
				// Long names already end in the model number; adding more would push it out of view.
				return mb_strlen( $title ) > 60 ? $title : $title . ' | ' . $name;
			default:
				return '';
		}
		$page = (int) get_query_var( 'paged' );
		return $title . ( $page > 1 ? ' - Page ' . $page : '' ) . ' | ' . $name;
	}

	/**
	 * Document title. WordPress prints this filter's result as is, so it is escaped here.
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public static function document_title( $title ) {
		$own = self::title();
		return '' === $own ? $title : esc_html( $own );
	}

	/**
	 * Plain-text meta description, or ''.
	 *
	 * @return string
	 */
	public static function description() {
		$place = CTSEO_Catalog::name() . ', ' . CTSEO_Catalog::area();
		switch ( self::view() ) {
			case 'home':
				$text = CTSEO_Catalog::summary();
				break;
			case 'shop':
				$brands = array_map( array( 'CTSEO_Catalog', 'plain' ), wp_list_pluck( CTSEO_Catalog::brands(), 'name' ) );
				$text   = sprintf( 'Browse every watch at %s: %s. Filter by display, strap and price in AED%s.', $place, CTSEO_Catalog::sentence_list( $brands ), CTSEO_Catalog::delivery_clause() );
				break;
			case 'category':
				$term = get_queried_object();
				$text = CTSEO_Catalog::plain( $term->description );
				if ( '' === $text ) {
					// Name as many collections as fit without cutting the sentence short.
					for ( $max = 5; $max >= 0; $max-- ) {
						$names = $max ? CTSEO_Catalog::highlights( $term, $max ) : array();
						$text  = sprintf( 'Shop %s at %s', self::label_in_sentence( $term ), $place )
							. ( $names ? ', including ' . CTSEO_Catalog::sentence_list( $names ) : '' )
							. '. Prices in AED' . CTSEO_Catalog::delivery_clause() . '.';
						if ( mb_strlen( $text ) <= 150 ) {
							break;
						}
					}
				}
				break;
			case 'product':
				$product = wc_get_product( get_queried_object_id() );
				if ( ! $product ) {
					return '';
				}
				$text  = CTSEO_Catalog::plain( $product->get_short_description() ? $product->get_short_description() : $product->get_name() );
				$text  = rtrim( $text, '.' ) . '. ';
				$specs = CTSEO_Catalog::specs( $product );
				$end   = 'Buy online from ' . $place . CTSEO_Catalog::delivery_clause() . '.';
				foreach ( array( 'Collection', 'Case size' ) as $label ) {
					$extra = empty( $specs[ $label ] ) ? '' : $label . ': ' . $specs[ $label ] . '. ';
					if ( mb_strlen( $text . $extra . $end ) <= 160 ) {
						$text .= $extra;
					}
				}
				$text .= $end;
				break;
			default:
				return '';
		}
		$page = (int) get_query_var( 'paged' );
		return ( $page > 1 ? 'Page ' . $page . '. ' : '' ) . CTSEO_Catalog::trim( $text );
	}

	/**
	 * "Citizen watches", "Casio Men's Analog watches".
	 *
	 * @param WP_Term $term Category.
	 * @return string
	 */
	private static function label_in_sentence( $term ) {
		return preg_replace( '/ Watches$/', ' watches', CTSEO_Catalog::category_label( $term ) );
	}

	/**
	 * Canonical URL without sorting or tracking parameters, or ''.
	 *
	 * @return string
	 */
	public static function canonical() {
		switch ( self::view() ) {
			case 'home':
				return home_url( '/' );
			case 'product':
				return (string) wp_get_canonical_url( get_queried_object_id() );
			case 'shop':
				$url = wc_get_page_permalink( 'shop' );
				break;
			case 'category':
				$url = get_term_link( get_queried_object() );
				break;
			default:
				return '';
		}
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		$page = (int) get_query_var( 'paged' );
		return $page > 1 ? user_trailingslashit( trailingslashit( $url ) . 'page/' . $page ) : $url;
	}

	/**
	 * Keep filtered slices, empty categories and WordPress's sample post out of the index.
	 *
	 * @param array $robots Directives.
	 * @return array
	 */
	public static function robots( $robots ) {
		$term = is_product_category() ? get_queried_object() : null;
		$thin = ( $term && 0 === (int) $term->count )
			|| ( ( is_shop() || is_product_taxonomy() ) && self::is_filtered() )
			|| is_author() || is_date() || is_attachment() || is_single( 'hello-world' );
		if ( $thin ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	/**
	 * Image for social cards: array( url, alt ), or null.
	 *
	 * @return array{0:string,1:string}|null
	 */
	private static function image() {
		$ids = array();
		if ( is_product_category() ) {
			$ids[] = (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true );
		}
		if ( is_front_page() && function_exists( 'mt_img' ) ) {
			// The homepage's first campaign banner, when the theme has it in the media library.
			$url = mt_img( 'campaign/moments-d.jpg' );
			if ( false !== strpos( $url, '/uploads/' ) ) {
				return array( $url, CTSEO_Catalog::name() );
			}
		}
		if ( ! is_front_page() && ! is_singular() ) {
			global $wp_query;
			$ids[] = $wp_query->posts ? (int) get_post_thumbnail_id( $wp_query->posts[0] ) : 0;
		}
		if ( is_front_page() ) {
			$latest = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'date' ) );
			$ids[]  = $latest ? (int) $latest[0]->get_image_id() : 0;
		}
		foreach ( array_filter( $ids ) as $id ) {
			$url = wp_get_attachment_image_url( $id, 'full' );
			if ( $url ) {
				$alt = CTSEO_Catalog::plain( get_post_meta( $id, '_wp_attachment_image_alt', true ) );
				return array( $url, '' !== $alt ? $alt : self::title() );
			}
		}
		return null;
	}

	/**
	 * Print the tags.
	 */
	public static function output() {
		$view = self::view();
		if ( '' === $view ) {
			return;
		}
		$description = self::description();
		$canonical   = self::canonical();

		if ( $description ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
		}
		// WordPress prints the canonical on products. A filtered slice is noindexed, so it names none.
		if ( $canonical && ! is_singular() && ! self::is_filtered() ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
		}

		$tags = array(
			'og:type'        => 'product' === $view ? 'product' : 'website',
			'og:site_name'   => CTSEO_Catalog::name(),
			'og:locale'      => get_locale(),
			'og:title'       => self::title(),
			'og:description' => $description,
			'og:url'         => $canonical,
		);
		// WooCommerce 11.4+ adds every product photo with its size; older versions add none.
		if ( 'product' !== $view ) {
			$image = self::image();
		} elseif ( version_compare( WC_VERSION, '11.4', '<' ) && has_post_thumbnail() ) {
			$image = array( get_the_post_thumbnail_url( null, 'full' ), self::title() );
		} else {
			$image = null;
		}
		if ( $image ) {
			$tags['og:image']     = $image[0];
			$tags['og:image:alt'] = $image[1];
		}
		foreach ( array_filter( $tags ) as $property => $content ) {
			printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
		}
		if ( $image || 'product' === $view ) {
			echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
		}
	}
}
