<?php
/**
 * JSON-LD structured data: Organization, WebSite, Product + Offer,
 * BreadcrumbList, FAQPage and ItemList for the shop.
 *
 * The theme's custom WooCommerce templates skip the hooks WooCommerce uses to
 * collect its own Product markup, so the site currently has none. This class
 * prints one @graph per page and turns WooCommerce's (empty) output off so the
 * two can never duplicate each other.
 *
 * No AggregateRating is printed: the store has no product reviews yet, and
 * rating markup without real reviews breaks Google's guidelines.
 *
 * @package OneLove_SEO_Agent
 */

defined( 'ABSPATH' ) || exit;

class OLSA_Schema {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 30 );
		add_action( 'init', array( __CLASS__, 'disable_wc_markup' ), 20 );
	}

	/**
	 * Turn off WooCommerce's own JSON-LD (we print a complete graph instead).
	 */
	public static function disable_wc_markup() {
		if ( OLSA_SEO::seo_plugin_active() ) {
			return;
		}
		if ( function_exists( 'WC' ) && isset( WC()->structured_data ) ) {
			remove_action( 'wp_footer', array( WC()->structured_data, 'output_structured_data' ), 10 );
		}
	}

	/**
	 * Stable node ids.
	 *
	 * @param string $name Fragment.
	 * @return string
	 */
	private static function id( $name ) {
		return home_url( '/#' . $name );
	}

	/**
	 * Organization node.
	 *
	 * @return array
	 */
	public static function organization() {
		$c   = OLSA_Config::get();
		$org = array(
			'@type'         => 'Organization',
			'@id'           => self::id( 'organization' ),
			'name'          => $c['name'],
			'alternateName' => $c['brand'],
			'legalName'     => $c['legal_name'],
			'slogan'        => $c['tagline'],
			'url'           => home_url( '/' ),
			'logo'          => array(
				'@type' => 'ImageObject',
				'url'   => $c['logo'],
			),
			'image'         => $c['image'],
			'description'   => $c['summary'],
			'foundingDate'  => $c['founded'],
			'email'         => $c['contact']['email'],
			'telephone'     => $c['contact']['telephone'],
			'address'       => self::address(),
			'contactPoint'  => array(
				array(
					'@type'             => 'ContactPoint',
					'contactType'       => 'customer service',
					'telephone'         => $c['contact']['telephone'],
					'email'             => $c['contact']['email'],
					'areaServed'        => 'IN',
					'availableLanguage' => array( 'English', 'Hindi' ),
				),
				array(
					'@type'       => 'ContactPoint',
					'contactType' => 'sales',
					'telephone'   => $c['contact']['telephone'],
					'url'         => $c['contact']['whatsapp'],
					'areaServed'  => 'IN',
				),
			),
		);
		if ( $c['same_as'] ) {
			$org['sameAs'] = array_values( $c['same_as'] );
		}
		return $org;
	}

	/**
	 * PostalAddress.
	 *
	 * @return array
	 */
	private static function address() {
		$c = OLSA_Config::get()['contact'];
		return array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $c['street'],
			'addressLocality' => $c['locality'],
			'addressRegion'   => $c['region'],
			'postalCode'      => $c['postal_code'],
			'addressCountry'  => $c['country'],
		);
	}

	/**
	 * WebSite node.
	 *
	 * @return array
	 */
	private static function website() {
		$c = OLSA_Config::get();
		return array(
			'@type'       => 'WebSite',
			'@id'         => self::id( 'website' ),
			'url'         => home_url( '/' ),
			'name'        => $c['name'],
			'description' => $c['summary'],
			'inLanguage'  => 'en-IN',
			'publisher'   => array( '@id' => self::id( 'organization' ) ),
		);
	}

	/**
	 * Product node with Offer.
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function product( $product ) {
		$c      = OLSA_Config::get();
		$url    = get_permalink( $product->get_id() );
		$images = array();
		foreach ( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) as $img ) {
			$src = $img ? wp_get_attachment_image_url( $img, 'woocommerce_single' ) : '';
			if ( $src ) {
				$images[] = $src;
			}
		}
		$images = array_values( array_unique( $images ) );
		$desc   = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
		$pack   = false !== stripos( $product->get_name(), 'pack' );

		$node = array(
			'@type'       => 'Product',
			'@id'         => $url . '#product',
			'name'        => wp_strip_all_tags( $product->get_name() ),
			'url'         => $url,
			'description' => OLSA_SEO::trim( $desc, 500 ),
			'image'       => $images ? $images : array( $c['image'] ),
			'brand'       => array(
				'@type' => 'Brand',
				'name'  => $c['brand'],
			),
			'manufacturer' => array( '@id' => self::id( 'organization' ) ),
			'category'    => 'Food, Beverages & Tobacco > Beverages > Energy Drinks',
			'countryOfOrigin' => 'IN',
			'size'        => $pack ? '6 × 250 ml' : '250 ml',
		);
		if ( $product->get_sku() ) {
			$node['sku'] = $product->get_sku();
		}
		$gtin = method_exists( $product, 'get_global_unique_id' ) ? $product->get_global_unique_id() : '';
		if ( $gtin ) {
			$node['gtin'] = $gtin;
		}

		if ( '' !== $product->get_price() ) {
			$node['offers'] = array(
				'@type'           => 'Offer',
				'url'             => $url,
				'price'           => wc_format_decimal( wc_get_price_to_display( $product ), 2 ),
				'priceCurrency'   => get_woocommerce_currency(),
				'availability'    => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'itemCondition'   => 'https://schema.org/NewCondition',
				'priceValidUntil' => gmdate( 'Y-12-31', strtotime( '+1 year' ) ),
				'seller'          => array( '@id' => self::id( 'organization' ) ),
			);
		}
		return $node;
	}

	/**
	 * BreadcrumbList for the current view.
	 *
	 * @return array|null
	 */
	private static function breadcrumbs() {
		if ( is_front_page() ) {
			return null;
		}
		$items = array( array( 'Home', home_url( '/' ) ) );
		$shop  = function_exists( 'wc_get_page_id' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : '';

		if ( is_singular( 'product' ) ) {
			if ( $shop ) {
				$items[] = array( 'Shop', $shop );
			}
			$items[] = array( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ), get_permalink( get_queried_object_id() ) );
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$items[] = array( 'Shop', $shop );
		} elseif ( is_tax( 'product_cat' ) ) {
			if ( $shop ) {
				$items[] = array( 'Shop', $shop );
			}
			$items[] = array( single_term_title( '', false ), get_term_link( get_queried_object() ) );
		} elseif ( is_page() ) {
			$items[] = array( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ), get_permalink( get_queried_object_id() ) );
		} else {
			return null;
		}

		$list = array();
		foreach ( $items as $i => $item ) {
			$list[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $item[0],
				'item'     => $item[1],
			);
		}
		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => ( is_singular() ? get_permalink( get_queried_object_id() ) : home_url( add_query_arg( array() ) ) ) . '#breadcrumb',
			'itemListElement' => $list,
		);
	}

	/**
	 * FAQPage node (homepage, where the FAQ is shown).
	 *
	 * @return array
	 */
	private static function faq() {
		$q = array();
		foreach ( OLSA_Config::get()['faq'] as $pair ) {
			$q[] = array(
				'@type'          => 'Question',
				'name'           => $pair[0],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $pair[1],
				),
			);
		}
		return array(
			'@type'      => 'FAQPage',
			'@id'        => home_url( '/#faq' ),
			'mainEntity' => $q,
		);
	}

	/**
	 * ItemList of product URLs.
	 *
	 * @param int[] $ids Post ids.
	 * @return array
	 */
	private static function item_list( $ids ) {
		$list = array();
		foreach ( array_values( $ids ) as $i => $id ) {
			$list[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'url'      => get_permalink( $id ),
				'name'     => wp_strip_all_tags( get_the_title( $id ) ),
			);
		}
		return array(
			'@type'           => 'ItemList',
			'name'            => 'One Love energy drinks',
			'itemListElement' => $list,
		);
	}

	/**
	 * Print the graph.
	 */
	public static function output() {
		if ( OLSA_SEO::seo_plugin_active() || is_404() || is_search() ) {
			return;
		}

		$graph = array( self::organization(), self::website() );

		if ( is_front_page() ) {
			$graph[] = self::faq();
			$ids = array();
			foreach ( OLSA_Config::products() as $p ) {
				$ids[] = $p->get_id();
			}
			$graph[] = self::item_list( $ids );
		} elseif ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				$graph[] = self::product( $product );
			}
		} elseif ( ( function_exists( 'is_shop' ) && is_shop() ) || is_tax( 'product_cat' ) ) {
			global $wp_query;
			$graph[] = self::item_list( wp_list_pluck( $wp_query->posts, 'ID' ) );
		}

		$crumbs = self::breadcrumbs();
		if ( $crumbs ) {
			$graph[] = $crumbs;
		}

		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => apply_filters( 'olsa_schema_graph', $graph ),
		);
		echo "\n" . '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
	}
}
