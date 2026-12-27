<?php
/**
 * Facts about the store and its catalogue.
 *
 * Everything comes from what the site already shows: the theme's boutique
 * details, the product categories and the product pages. Nothing is hard-coded
 * about stock, prices, reviews or brand relationships.
 *
 * @package Craft_Time_SEO
 */

defined( 'ABSPATH' ) || exit;

class CTSEO_Catalog {

	const STATS_OPTION = 'ctseo_stats';

	/**
	 * Plain text from HTML or an entity-encoded string.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function plain( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/[\s\x{00a0}]+/u', ' ', $text ) );
	}

	/**
	 * Cut text at a word boundary.
	 *
	 * @param string $text Plain text.
	 * @param int    $max  Maximum characters.
	 * @return string
	 */
	public static function trim( $text, $max = 160 ) {
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, $max - 1 );
		$space = mb_strrpos( $cut, ' ' );
		return rtrim( false === $space ? $cut : mb_substr( $cut, 0, $space ), ' ,.;:-' ) . '…';
	}

	/**
	 * "A, B and C".
	 *
	 * @param string[] $items Items.
	 * @return string
	 */
	public static function sentence_list( $items ) {
		$items = array_values( $items );
		$last  = array_pop( $items );
		return $items ? implode( ', ', $items ) . ' and ' . $last : (string) $last;
	}

	/**
	 * Store name.
	 *
	 * @return string
	 */
	public static function name() {
		return self::plain( get_bloginfo( 'name' ) );
	}

	/**
	 * Boutique location as shown in the theme's footer.
	 *
	 * @return string
	 */
	public static function location() {
		return self::plain( get_theme_mod( 'mt_location', 'Dubai Marina, United Arab Emirates' ) );
	}

	/**
	 * First part of the location ("Dubai Marina").
	 *
	 * @return string
	 */
	public static function area() {
		return trim( explode( ',', self::location() )[0] );
	}

	/**
	 * The theme's delivery promise, or '' if the owner cleared it.
	 *
	 * @return string
	 */
	public static function delivery() {
		return self::plain( get_theme_mod( 'mt_usp1_title', 'Delivery across the UAE' ) );
	}

	/**
	 * Delivery promise as the end of a sentence: ", with delivery across the UAE".
	 *
	 * @return string
	 */
	public static function delivery_clause() {
		$delivery = self::delivery();
		return '' === $delivery ? '' : ', with ' . lcfirst( $delivery );
	}

	/**
	 * One-sentence description of the store.
	 *
	 * @return string
	 */
	public static function summary() {
		$brands = wp_list_pluck( self::brands(), 'name' );
		return sprintf(
			'%s is an independent multi-brand watch boutique in %s.%s',
			self::name(),
			self::area(),
			$brands ? sprintf( ' Shop %s watches online%s.', self::sentence_list( array_map( array( __CLASS__, 'plain' ), $brands ) ), self::delivery_clause() ) : ''
		);
	}

	/**
	 * Brands: top-level product categories that hold products.
	 *
	 * @return WP_Term[]
	 */
	public static function brands() {
		return self::categories( 0 );
	}

	/**
	 * Non-empty product categories under a parent.
	 *
	 * @param int $parent_id Parent term id.
	 * @return WP_Term[]
	 */
	public static function categories( $parent_id ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => $parent_id,
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				'orderby'    => 'name',
			)
		);
		return is_wp_error( $terms ) ? array() : array_values( $terms );
	}

	/**
	 * Top-level ancestor of a category.
	 *
	 * @param WP_Term $term Term.
	 * @return WP_Term
	 */
	public static function root( $term ) {
		while ( $term->parent ) {
			$parent = get_term( $term->parent, 'product_cat' );
			if ( ! $parent instanceof WP_Term ) {
				break;
			}
			$term = $parent;
		}
		return $term;
	}

	/**
	 * Category label that makes sense alone: "Men's Analog" becomes "Casio Men's Analog Watches".
	 *
	 * @param WP_Term $term Category.
	 * @return string
	 */
	public static function category_label( $term ) {
		$label = self::plain( $term->name );
		$brand = self::plain( self::root( $term )->name );
		if ( false === stripos( $label, $brand ) ) {
			$label = $brand . ' ' . $label;
		}
		return false === stripos( $label, 'watch' ) ? $label . ' Watches' : $label;
	}

	/**
	 * A product's brand name: its Brand attribute, else its top-level category.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function brand_name( $product ) {
		$specs = self::specs( $product );
		if ( ! empty( $specs['Brand'] ) ) {
			return $specs['Brand'];
		}
		$default = (int) get_option( 'default_product_cat' );
		foreach ( $product->get_category_ids() as $id ) {
			$term = get_term( $id, 'product_cat' );
			if ( $term instanceof WP_Term && $default !== $term->term_id ) {
				return self::plain( self::root( $term )->name );
			}
		}
		return '';
	}

	/**
	 * Specifications shown on the product page: "Label: value" list items in the
	 * description, then visible attributes.
	 *
	 * @param WC_Product $product Product.
	 * @return array<string,string>
	 */
	public static function specs( $product ) {
		static $cache = array();
		$id           = $product->get_id();
		if ( isset( $cache[ $id ] ) ) {
			return $cache[ $id ];
		}
		$specs = array();
		if ( preg_match_all( '#<li[^>]*>(.*?)</li>#is', (string) $product->get_description(), $items ) ) {
			foreach ( $items[1] as $item ) {
				$parts = explode( ':', self::plain( $item ), 2 );
				if ( 2 === count( $parts ) && '' !== trim( $parts[1] ) && mb_strlen( $parts[0] ) <= 40 ) {
					$specs[ trim( $parts[0] ) ] = trim( $parts[1] );
				}
			}
		}
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
				continue;
			}
			$label = self::plain( wc_attribute_label( $attribute->get_name() ) );
			if ( isset( $specs[ $label ] ) ) {
				continue;
			}
			$values = $attribute->is_taxonomy()
				? wc_get_product_terms( $id, $attribute->get_name(), array( 'fields' => 'names' ) )
				: $attribute->get_options();
			$value  = self::plain( implode( ', ', $values ) );
			if ( '' !== $value ) {
				$specs[ $label ] = $value;
			}
		}
		$cache[ $id ] = $specs;
		return $specs;
	}

	/**
	 * Price as the storefront shows it: "AED 2,049".
	 *
	 * @param float|string $amount Amount.
	 * @return string
	 */
	public static function money( $amount ) {
		return get_woocommerce_currency() . ' ' . number_format( (float) $amount, wc_get_price_decimals(), wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
	}

	/**
	 * Published, catalogue-visible products in a category, by name.
	 *
	 * @param WP_Term $term Category.
	 * @return WC_Product[]
	 */
	public static function products( $term ) {
		return wc_get_products(
			array(
				'limit'      => -1,
				'status'     => 'publish',
				'visibility' => 'catalog',
				'category'   => array( $term->slug ),
				'orderby'    => 'title',
				'order'      => 'ASC',
			)
		);
	}

	/**
	 * Figures for a category, from the last refresh.
	 *
	 * @param WP_Term $term Category.
	 * @return array{count:int,in_stock:int,min:float,max:float,on_sale:int,collections:array<string,int>,supply:string}|null
	 */
	public static function stats( $term ) {
		$all = get_option( self::STATS_OPTION, array() );
		return isset( $all[ $term->term_id ] ) ? $all[ $term->term_id ] : null;
	}

	/**
	 * Recount every category and store the figures.
	 */
	public static function refresh_stats() {
		$all = array();
		foreach ( self::brands() as $brand ) {
			foreach ( array_merge( array( $brand ), self::categories( $brand->term_id ) ) as $term ) {
				$all[ $term->term_id ] = self::count_products( self::products( $term ) );
			}
		}
		update_option( self::STATS_OPTION, $all, false );
	}

	/**
	 * Count, price range, offers and collections of a set of products.
	 *
	 * @param WC_Product[] $products Products.
	 * @return array
	 */
	private static function count_products( $products ) {
		$prices      = array();
		$collections = array();
		$supply      = array();
		$in_stock    = 0;
		$on_sale     = 0;
		foreach ( $products as $product ) {
			if ( '' !== $product->get_price() ) {
				$prices[] = (float) wc_get_price_to_display( $product );
			}
			$in_stock += $product->is_in_stock() ? 1 : 0;
			$on_sale  += $product->is_on_sale() ? 1 : 0;
			$supply[]  = preg_match( '/\bsupplied through [^.]*official distribution[^.]*/i', self::plain( $product->get_description() ), $match ) ? $match[0] : '';
			$specs     = self::specs( $product );
			if ( ! empty( $specs['Collection'] ) ) {
				$name                 = $specs['Collection'];
				$collections[ $name ] = isset( $collections[ $name ] ) ? $collections[ $name ] + 1 : 1;
			}
		}
		arsort( $collections );
		$supply = array_unique( $supply );
		return array(
			'count'       => count( $products ),
			'in_stock'    => $in_stock,
			'min'         => $prices ? min( $prices ) : 0,
			'max'         => $prices ? max( $prices ) : 0,
			'on_sale'     => $on_sale,
			'collections' => $collections,
			// Said of the category only when every product page in it says the same.
			'supply'      => 1 === count( $supply ) ? (string) reset( $supply ) : '',
		);
	}

	/**
	 * Names that describe what a category holds: its collections, else its subcategories.
	 *
	 * @param WP_Term $term Category.
	 * @param int     $max  How many.
	 * @return string[]
	 */
	public static function highlights( $term, $max = 5 ) {
		$stats = self::stats( $term );
		$names = $stats ? array_keys( $stats['collections'] ) : array();
		if ( ! $names ) {
			$names = array_map( array( __CLASS__, 'plain' ), wp_list_pluck( self::categories( $term->term_id ), 'name' ) );
		}
		return array_slice( array_map( 'strval', $names ), 0, $max );
	}
}
