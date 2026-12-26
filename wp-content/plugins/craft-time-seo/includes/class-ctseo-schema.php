<?php
/**
 * JSON-LD structured data.
 *
 * WooCommerce already prints Product and BreadcrumbList. This class adds facts
 * to those through WooCommerce's own filters, and prints only the types it
 * doesn't cover: the store and website on the homepage, and the item list on
 * the shop and category pages.
 *
 * No rating is ever added here: WooCommerce prints one itself once a product
 * has real reviews.
 *
 * @package Craft_Time_SEO
 */

defined( 'ABSPATH' ) || exit;

class CTSEO_Schema {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 30 );
		add_filter( 'woocommerce_structured_data_product', array( __CLASS__, 'product' ), 20, 2 );
		add_filter( 'woocommerce_structured_data_breadcrumblist', array( __CLASS__, 'breadcrumbs' ), 20 );
	}

	/**
	 * Node id of the store.
	 *
	 * @return string
	 */
	private static function store_id() {
		return home_url( '/#store' );
	}

	/**
	 * Add brand, model, audience and specifications to WooCommerce's Product data.
	 *
	 * @param array      $markup  Product data.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function product( $markup, $product ) {
		if ( ! is_array( $markup ) || ! $product instanceof WC_Product ) {
			return $markup;
		}
		$specs = CTSEO_Catalog::specs( $product );
		$brand = CTSEO_Catalog::brand_name( $product );
		if ( empty( $markup['brand'] ) && '' !== $brand ) {
			$markup['brand'] = array(
				'@type' => 'Brand',
				'name'  => $brand,
			);
		}
		if ( ! empty( $specs['Model'] ) ) {
			$markup['model'] = $specs['Model'];
			if ( empty( $markup['mpn'] ) ) {
				$markup['mpn'] = $specs['Model'];
			}
		}
		$gender = array(
			'Men'    => 'male',
			'Women'  => 'female',
			'Unisex' => 'unisex',
		);
		if ( ! empty( $specs['Gender'] ) && isset( $gender[ $specs['Gender'] ] ) ) {
			$markup['audience'] = array(
				'@type'           => 'PeopleAudience',
				'suggestedGender' => $gender[ $specs['Gender'] ],
			);
		}
		$properties = array();
		foreach ( array_diff_key( $specs, array_flip( array( 'Brand', 'Model', 'Gender', 'Stock code' ) ) ) as $name => $value ) {
			$properties[] = array(
				'@type' => 'PropertyValue',
				'name'  => $name,
				'value' => $value,
			);
		}
		if ( $properties ) {
			$markup['additionalProperty'] = $properties;
		}
		// Only pages that say the watch is new get the condition.
		if ( false !== stripos( $product->get_description(), 'new and unworn' ) && ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
			foreach ( $markup['offers'] as $i => $offer ) {
				if ( is_array( $offer ) ) {
					$markup['offers'][ $i ]['itemCondition'] = 'https://schema.org/NewCondition';
				}
			}
		}
		return $markup;
	}

	/**
	 * Names in WooCommerce's breadcrumbs carry HTML entities ("Men&#8217;s"); JSON-LD needs plain text.
	 *
	 * @param array $markup BreadcrumbList data.
	 * @return array
	 */
	public static function breadcrumbs( $markup ) {
		if ( ! empty( $markup['itemListElement'] ) && is_array( $markup['itemListElement'] ) ) {
			foreach ( $markup['itemListElement'] as $i => $item ) {
				if ( isset( $item['item']['name'] ) ) {
					$markup['itemListElement'][ $i ]['item']['name'] = CTSEO_Catalog::plain( $item['item']['name'] );
				}
			}
		}
		return $markup;
	}

	/**
	 * The store. Contact details appear only once the owner adds them in the Customizer.
	 *
	 * @return array
	 */
	public static function store() {
		$store = array(
			'@type'              => 'OnlineStore',
			'@id'                => self::store_id(),
			'name'               => CTSEO_Catalog::name(),
			'url'                => home_url( '/' ),
			'description'        => CTSEO_Catalog::summary(),
			'address'            => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => CTSEO_Catalog::area(),
				'addressCountry'  => WC()->countries->get_base_country(),
			),
			'areaServed'         => array(
				'@type' => 'Country',
				'name'  => 'United Arab Emirates',
			),
		);
		if ( '' === CTSEO_Catalog::delivery() ) {
			unset( $store['areaServed'] );
		}
		$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		if ( $logo ) {
			$store['logo'] = $logo;
		}
		$email = sanitize_email( get_theme_mod( 'mt_email', '' ) );
		if ( $email ) {
			$store['email'] = $email;
		}
		$phone = CTSEO_Catalog::plain( get_theme_mod( 'mt_phone', '' ) );
		if ( $phone ) {
			$store['telephone'] = $phone;
		}
		$catalog = array();
		foreach ( CTSEO_Catalog::brands() as $brand ) {
			$catalog[] = array(
				'@type' => 'OfferCatalog',
				'name'  => CTSEO_Catalog::category_label( $brand ),
				'url'   => get_term_link( $brand ),
			);
		}
		if ( $catalog ) {
			$store['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => 'Watches',
				'url'             => wc_get_page_permalink( 'shop' ),
				'itemListElement' => $catalog,
			);
		}
		return $store;
	}

	/**
	 * The website and its product search.
	 *
	 * @return array
	 */
	private static function website() {
		return array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'url'             => home_url( '/' ),
			'name'            => CTSEO_Catalog::name(),
			'inLanguage'      => get_bloginfo( 'language' ),
			'publisher'       => array( '@id' => self::store_id() ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}&post_type=product' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	/**
	 * The shop or category page and the watches it lists.
	 *
	 * @return array
	 */
	private static function collection() {
		global $wp_query;
		$url    = CTSEO_Meta::canonical();
		$offset = ( max( 1, (int) get_query_var( 'paged' ) ) - 1 ) * (int) $wp_query->get( 'posts_per_page' );
		$items  = array();
		foreach ( $wp_query->posts as $i => $post ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $offset + $i + 1,
				'name'     => CTSEO_Catalog::plain( get_post_field( 'post_title', $post ) ),
				'url'      => get_permalink( $post ),
			);
		}
		return array(
			'@type'       => 'CollectionPage',
			'@id'         => $url . '#collection',
			'url'         => $url,
			'name'        => CTSEO_Meta::title(),
			'description' => CTSEO_Meta::description(),
			'inLanguage'  => get_bloginfo( 'language' ),
			'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
			'mainEntity'  => array(
				'@type'           => 'ItemList',
				'numberOfItems'   => (int) $wp_query->found_posts,
				'itemListElement' => $items,
			),
		);
	}

	/**
	 * Print the graph.
	 */
	public static function output() {
		$view = CTSEO_Meta::view();
		if ( 'home' === $view ) {
			$graph = array( self::store(), self::website() );
		} elseif ( in_array( $view, array( 'shop', 'category' ), true ) && have_posts() && ! CTSEO_Meta::is_filtered() ) {
			$graph = array( self::collection() );
		} else {
			return;
		}
		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & encoded.
	}
}
