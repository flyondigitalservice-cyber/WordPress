<?php
/**
 * SEO for search engines and AI agents: titles, descriptions, social previews, canonical and robots rules,
 * structured data, a lean sitemap, robots.txt rules and /llms.txt. Part of the theme, so it moves with the site
 * to any domain. The head tags step aside for a full SEO plugin.
 *
 * @package Tarkey
 */

defined( 'ABSPATH' ) || exit;

/* The Tarkey store plugin's lighter SEO steps aside when the theme carries this. */
define( 'TARKEY_THEME_SEO', true );

/**
 * Whether a full SEO plugin is handling titles, descriptions and schema.
 */
function tarkey_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Whether this is the home page itself, not a shop listing shown there.
 */
function tarkey_seo_is_home() {
	return is_front_page() && ! ( function_exists( 'is_shop' ) && is_shop() );
}

/**
 * Pages that hold a shopper's own data or steps: kept out of search results and the sitemap.
 */
function tarkey_seo_private_page_ids() {
	$ids = array();
	foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $page ) : 0;
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}
	foreach ( array( 'wishlist', 'track-order', 'order-confirmed' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$ids[] = (int) $page->ID;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Whether the address only sorts or filters a listing: such pages point back to the plain listing.
 */
function tarkey_seo_is_filtered() {
	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $key, array( 'orderby', 'min_price', 'max_price', 'rating_filter', 'colour', 'size', 'fit', 'view' ), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Lowest price of a product, as a number.
 */
function tarkey_seo_price( $product ) {
	return (float) ( $product->is_type( 'variable' ) ? $product->get_variation_price( 'min' ) : $product->get_price() );
}

/**
 * Price as shoppers read it, such as ₹1,399.
 */
function tarkey_seo_money( $amount ) {
	$whole = abs( $amount - round( $amount ) ) < 0.001;
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount, $whole ? array( 'decimals' => 0 ) : array() ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Sizes a product comes in, from its size attribute.
 */
function tarkey_seo_sizes( $product ) {
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! is_object( $attribute ) || false === stripos( $attribute->get_name(), 'size' ) ) {
			continue;
		}
		return $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
	}
	return array();
}

/**
 * Description for the page being shown, at most 160 characters.
 */
function tarkey_seo_description() {
	$name = get_bloginfo( 'name' );
	$cash = function_exists( 'tarkey_takes_cash' ) && tarkey_takes_cash();
	$text = '';
	if ( tarkey_seo_is_home() ) {
		/* translators: %s: shop name */
		$text = sprintf( __( 'Shop cotton shirts and jeans from %s, Mumbai: dobby solids, checks, stripes, prints and double-pocket shirts.', 'tarkey' ), $name );
		if ( $cash ) {
			$text .= ' ' . __( 'Cash on delivery across India.', 'tarkey' );
		}
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$text = trim( wp_strip_all_tags( $product->get_short_description() ) );
			/* translators: 1: product, 2: shop */
			$text  = $text ? rtrim( $text, '. ' ) . '.' : sprintf( __( '%1$s from %2$s, Mumbai.', 'tarkey' ), $product->get_name(), $name );
			$price = tarkey_seo_price( $product );
			if ( $price ) {
				$text .= ' ' . tarkey_seo_money( $price ) . '.';
			}
			$sizes = tarkey_seo_sizes( $product );
			if ( $sizes ) {
				/* translators: %s: list of sizes */
				$text .= ' ' . sprintf( __( 'Sizes %s.', 'tarkey' ), implode( ', ', $sizes ) );
			}
			if ( $cash ) {
				$text .= ' ' . __( 'Cash on delivery.', 'tarkey' );
			}
		}
	} elseif ( is_tax( array( 'product_cat', 'product_tag' ) ) ) {
		$term = get_queried_object();
		$text = wp_strip_all_tags( term_description() );
		if ( ! $text && $term ) {
			/* translators: 1: number of styles, 2: category, 3: shop */
			$text = sprintf( _n( 'Shop %1$d style of %2$s from %3$s, Mumbai.', 'Shop %1$d styles of %2$s from %3$s, Mumbai.', $term->count, 'tarkey' ), $term->count, strtolower( $term->name ), $name );
			if ( $cash ) {
				$text .= ' ' . __( 'Cash on delivery across India.', 'tarkey' );
			}
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		/* translators: %s: shop name */
		$text = sprintf( __( 'Every shirt and pair of jeans from %s, Mumbai, in one place: solids, checks, stripes, prints and denim.', 'tarkey' ), $name );
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		$text = wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( $post->post_content ) );
	}
	if ( ! $text ) {
		$text = get_bloginfo( 'description' );
	}
	$text = trim( preg_replace( '/\s+/', ' ', $text ) );
	return mb_strlen( $text ) > 160 ? rtrim( mb_substr( $text, 0, 157 ) ) . '…' : $text;
}

/**
 * Canonical address of a shop listing: no sorting or filters, page number kept.
 */
function tarkey_seo_listing_url() {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$url = wc_get_page_permalink( 'shop' );
	} elseif ( is_tax( array( 'product_cat', 'product_tag' ) ) ) {
		$url = get_term_link( get_queried_object() );
	} else {
		return '';
	}
	if ( is_wp_error( $url ) || ! $url ) {
		return '';
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	return $paged > 1 ? user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged ) : $url;
}

/* Titles: a fuller home title. */
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( ! tarkey_seo_plugin_active() && tarkey_seo_is_home() ) {
			$parts['tagline'] = __( 'Cotton Shirts and Jeans from Mumbai', 'tarkey' );
		}
		return $parts;
	}
);

/* Robots: private pages, internal search and filtered listings stay out of results; their links still count. */
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( ! get_option( 'blog_public' ) ) {
			return $robots;
		}
		$private = is_singular() && in_array( get_queried_object_id(), tarkey_seo_private_page_ids(), true );
		if ( $private || is_search() || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() ) || ( tarkey_seo_listing_url() && tarkey_seo_is_filtered() ) ) {
			unset( $robots['max-image-preview'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} else {
			$robots['max-snippet']       = '-1';
			$robots['max-video-preview'] = '-1';
		}
		return $robots;
	},
	20
);

/* Head tags: description, canonical for listings, social previews and structured data. */
add_action(
	'wp_head',
	static function () {
		if ( tarkey_seo_plugin_active() ) {
			return;
		}
		$description = tarkey_seo_description();
		$image       = '';
		$image_alt   = '';
		$listing     = tarkey_seo_listing_url();
		$url         = $listing ? $listing : ( is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' ) );
		$product     = function_exists( 'is_product' ) && is_product() ? wc_get_product( get_queried_object_id() ) : null;
		if ( is_singular() ) {
			$image     = (string) get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
			$image_alt = get_the_title( get_queried_object_id() );
		} elseif ( is_tax( 'product_cat' ) ) {
			$thumb     = (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true );
			$image     = $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '';
			$image_alt = single_term_title( '', false );
		}
		if ( ! $image && is_readable( get_theme_file_path( 'assets/images/share.jpg' ) ) ) {
			$image     = get_theme_file_uri( 'assets/images/share.jpg' );
			$image_alt = get_bloginfo( 'name' );
		}
		if ( $description ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
		}
		if ( $listing ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $listing ) );
		}
		printf( "<meta property=\"og:locale\" content=\"%s\">\n", esc_attr( str_replace( '-', '_', get_bloginfo( 'language' ) ) ) );
		printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( wp_get_document_title() ) );
		printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $description ) );
		printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $url ) );
		printf( "<meta property=\"og:type\" content=\"%s\">\n", $product ? 'product' : 'website' );
		if ( $image ) {
			printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $image ) );
			if ( $image_alt ) {
				printf( "<meta property=\"og:image:alt\" content=\"%s\">\n", esc_attr( $image_alt ) );
			}
		}
		if ( $product && tarkey_seo_price( $product ) ) {
			printf( "<meta property=\"product:price:amount\" content=\"%s\">\n", esc_attr( wc_format_decimal( tarkey_seo_price( $product ), wc_get_price_decimals() ) ) );
			printf( "<meta property=\"product:price:currency\" content=\"%s\">\n", esc_attr( get_woocommerce_currency() ) );
			printf( "<meta property=\"product:availability\" content=\"%s\">\n", $product->is_in_stock() ? 'in stock' : 'out of stock' );
			printf( "<meta property=\"product:brand\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
		}
		echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
		foreach ( tarkey_seo_schema() as $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
	},
	5
);

/**
 * Structured data for the home page and shop listings. Product pages get WooCommerce's own Product and breadcrumb data, filled out below.
 */
function tarkey_seo_schema() {
	$home   = home_url( '/' );
	$org_id = $home . '#store';
	$graphs = array();
	if ( tarkey_seo_is_home() ) {
		$store   = array(
			'@type'              => 'ClothingStore',
			'@id'                => $org_id,
			'name'               => get_bloginfo( 'name' ),
			'description'        => tarkey_seo_plain_description(),
			'url'                => $home,
			'logo'               => get_theme_file_uri( 'assets/images/tarkey-logo.png' ),
			'image'              => get_theme_file_uri( 'assets/images/share.jpg' ),
			'address'            => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Mumbai',
				'addressRegion'   => 'Maharashtra',
				'addressCountry'  => 'IN',
			),
			'areaServed'         => array( '@type' => 'Country', 'name' => 'India' ),
			'currenciesAccepted' => get_woocommerce_currency(),
		);
		$sameas  = array_values( array_filter( array( tarkey_setting( 'instagram' ) ) ) );
		$contact = function_exists( 'tarkey_page_url' ) ? tarkey_page_url( 'contact' ) : '';
		if ( $sameas ) {
			$store['sameAs'] = $sameas;
		}
		if ( tarkey_setting( 'phone' ) ) {
			$store['telephone'] = tarkey_setting( 'phone' );
		}
		if ( function_exists( 'tarkey_takes_cash' ) && tarkey_takes_cash() ) {
			$store['paymentAccepted'] = __( 'Cash on delivery', 'tarkey' );
		}
		if ( tarkey_setting( 'phone' ) || $contact ) {
			$store['contactPoint'] = array_filter(
				array(
					'@type'       => 'ContactPoint',
					'contactType' => 'customer service',
					'telephone'   => tarkey_setting( 'phone' ),
					'url'         => $contact,
				)
			);
		}
		$graphs[] = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				$store,
				array(
					'@type'           => 'WebSite',
					'@id'             => $home . '#website',
					'url'             => $home,
					'name'            => get_bloginfo( 'name' ),
					'inLanguage'      => get_bloginfo( 'language' ),
					'publisher'       => array( '@id' => $org_id ),
					'potentialAction' => array(
						'@type'       => 'SearchAction',
						'target'      => array(
							'@type'       => 'EntryPoint',
							'urlTemplate' => add_query_arg( 'post_type', 'product', $home ) . '&s={search_term_string}',
						),
						'query-input' => 'required name=search_term_string',
					),
				),
			),
		);
	}
	$listing = tarkey_seo_listing_url();
	if ( $listing ) {
		$shop_id = wc_get_page_id( 'shop' );
		$crumbs  = array( array( get_bloginfo( 'name' ), $home ), array( get_the_title( $shop_id ), wc_get_page_permalink( 'shop' ) ) );
		$title   = get_the_title( $shop_id );
		if ( is_tax() ) {
			$term = get_queried_object();
			foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy ) ) as $parent ) {
				$crumbs[] = array( get_term( $parent )->name, get_term_link( $parent ) );
			}
			$crumbs[] = array( $term->name, get_term_link( $term ) );
			$title    = $term->name;
		}
		global $wp_query;
		$items = array();
		foreach ( (array) $wp_query->posts as $index => $post ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'url'      => get_permalink( $post ),
				'name'     => get_the_title( $post ),
			);
		}
		$page = array(
			'@type'       => 'CollectionPage',
			'@id'         => $listing . '#page',
			'url'         => $listing,
			'name'        => $title,
			'description' => tarkey_seo_description(),
			'isPartOf'    => array( '@id' => $home . '#website' ),
			'breadcrumb'  => array( '@id' => $listing . '#breadcrumb' ),
		);
		if ( $items ) {
			$page['mainEntity'] = array(
				'@type'           => 'ItemList',
				'numberOfItems'   => count( $items ),
				'itemListElement' => $items,
			);
		}
		$graphs[] = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				$page,
				array(
					'@type'           => 'BreadcrumbList',
					'@id'             => $listing . '#breadcrumb',
					'itemListElement' => array_map(
						static fn( $crumb, $i ) => array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1] ),
						$crumbs,
						array_keys( $crumbs )
					),
				),
			),
		);
	}
	return $graphs;
}

/* WooCommerce's Product data, filled out with brand, colour, sizes, every photo and the condition of each offer. */
add_filter(
	'woocommerce_structured_data_product',
	static function ( $markup, $product ) {
		if ( ! is_array( $markup ) || ! $product ) {
			return $markup;
		}
		$markup['brand'] = array( '@type' => 'Brand', 'name' => get_bloginfo( 'name' ) );
		if ( function_exists( 'tarkey_colour_of' ) ) {
			$colour = tarkey_colour_of( $product->get_id() );
			if ( ! empty( $colour['name'] ) ) {
				$markup['color'] = $colour['name'];
			}
		}
		$sizes = tarkey_seo_sizes( $product );
		if ( $sizes ) {
			$markup['size'] = implode( ', ', $sizes );
		}
		$photos = array_filter( array_map( static fn( $id ) => wp_get_attachment_image_url( $id, 'large' ), array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
		if ( $photos ) {
			$markup['image'] = array_values( array_unique( $photos ) );
		}
		if ( ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
			foreach ( $markup['offers'] as $key => $offer ) {
				if ( is_array( $offer ) ) {
					$markup['offers'][ $key ]['itemCondition'] = 'https://schema.org/NewCondition';
				}
			}
		}
		return $markup;
	},
	10,
	2
);

/* Sitemap: no author pages or tags, and no cart, checkout, account or other personal pages. */
add_filter( 'wp_sitemaps_add_provider', static fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $post_type ) {
		if ( 'page' === $post_type ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), tarkey_seo_private_page_ids() );
		}
		return $args;
	},
	10,
	2
);
add_filter( 'wp_sitemaps_taxonomies', static fn( $taxonomies ) => array_intersect_key( $taxonomies, array_flip( array( 'product_cat', 'category' ) ) ) );

/* robots.txt: keep crawlers on pages worth reading, and point them at the summary for AI agents. */
add_filter(
	'robots_txt',
	static function ( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$rules = array();
		foreach ( array( '/cart/', '/checkout/', '/my-account/', '/wishlist/', '/*?s=', '/*&s=', '/*?orderby=', '/*&orderby=', '/*?filter_', '/*&filter_', '/*add-to-cart=' ) as $path ) {
			$rules[] = 'Disallow: ' . $path;
		}
		$rules[] = 'Allow: /wp-content/uploads/';
		$rules[] = 'Content-Signal: search=yes, ai-input=yes';
		$rules   = implode( "\n", $rules );
		/* The rules join the existing group for every crawler, or start one. */
		if ( preg_match( '/^User-agent: \*\s*$/mi', $output ) ) {
			$output = preg_replace( '/^(User-agent: \*\s*\n(?:(?!\s*$).*\n?)*)/mi', "$1" . str_replace( '$', '\\$', $rules ) . "\n", $output, 1 );
		} else {
			$output = "User-agent: *\n" . $rules . "\n\n" . $output;
		}
		return rtrim( $output ) . "\n\n# A plain summary of the shop for AI agents: " . home_url( '/llms.txt' ) . "\n";
	},
	20,
	2
);

/* /llms.txt: what the shop sells, with links and prices, written for AI agents and assistants. */
add_action(
	'parse_request',
	static function () {
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( untrailingslashit( $base ) . '/llms.txt' !== $path ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo tarkey_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	},
	0
);

/**
 * One-paragraph description of the shop.
 */
function tarkey_seo_plain_description() {
	/* translators: %s: shop name */
	return sprintf( __( '%s is a clothing shop from Mumbai, India. It sells cotton shirts (dobby solids, checks, stripes, prints and double-pocket styles) and jeans online across India, and wholesale to shops.', 'tarkey' ), get_bloginfo( 'name' ) );
}

/**
 * The /llms.txt text, kept for an hour and cleared when a product or category changes.
 */
function tarkey_llms_txt() {
	$cached = get_transient( 'tarkey_llms_txt' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$out = array( '# ' . get_bloginfo( 'name' ), '', '> ' . tarkey_seo_plain_description(), '' );
	if ( function_exists( 'tarkey_takes_cash' ) && tarkey_takes_cash() ) {
		$out[] = '- Cash on delivery across India.';
	}
	if ( function_exists( 'tarkey_free_delivery_minimum' ) && tarkey_free_delivery_minimum() ) {
		$out[] = '- Free delivery on orders over ' . tarkey_seo_money( tarkey_free_delivery_minimum() ) . '.';
	}
	$out[] = '- Prices are in ' . get_woocommerce_currency() . '.';
	if ( tarkey_setting( 'phone' ) ) {
		$out[] = '- Phone: ' . tarkey_setting( 'phone' );
	}
	if ( tarkey_setting( 'whatsapp' ) ) {
		$out[] = '- WhatsApp: https://wa.me/' . preg_replace( '/\D/', '', tarkey_setting( 'whatsapp' ) );
	}
	if ( tarkey_setting( 'instagram' ) ) {
		$out[] = '- Instagram: ' . tarkey_setting( 'instagram' );
	}
	$out[] = '';
	$out[] = '## Shop by category';
	$out[] = '';
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) && $term->count > 0 ) {
			$out[] = sprintf( '- [%s](%s): %d %s', $term->name, $link, $term->count, 1 === (int) $term->count ? 'style' : 'styles' );
		}
	}
	$out[]    = '';
	$out[]    = '## Products';
	$out[]    = '';
	$products = wc_get_products(
		array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'limit'      => 200,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
		)
	);
	foreach ( $products as $product ) {
		$bits  = array();
		$price = tarkey_seo_price( $product );
		if ( $price ) {
			$bits[] = tarkey_seo_money( $price );
		}
		$sizes = tarkey_seo_sizes( $product );
		if ( $sizes ) {
			$bits[] = 'sizes ' . implode( ', ', $sizes );
		}
		$bits[] = $product->is_in_stock() ? 'in stock' : 'sold out';
		$about  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $product->get_short_description() ) ) );
		$out[]  = sprintf( '- [%s](%s): %s%s', $product->get_name(), $product->get_permalink(), implode( ', ', $bits ), $about ? '. ' . rtrim( $about, '.' ) . '.' : '' );
	}
	$out[] = '';
	$out[] = '## Help';
	$out[] = '';
	foreach ( array( 'size-guide' => 'Size guide', 'shipping-returns' => 'Delivery and returns', 'exchange' => 'Exchange a size', 'track-order' => 'Track your order', 'contact' => 'Contact', 'about' => 'About', 'wholesale' => 'Wholesale orders', 'terms' => 'Terms', 'privacy-policy' => 'Privacy' ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$out[] = sprintf( '- [%s](%s)', $label, get_permalink( $page ) );
		}
	}
	$out[] = '';
	$out[] = '## For agents';
	$out[] = '';
	$out[] = '- Live prices and stock as JSON: ' . rest_url( 'wc/store/v1/products?per_page=100' );
	$out[] = '- Categories as JSON: ' . rest_url( 'wc/store/v1/products/categories' );
	$out[] = '- Search: ' . add_query_arg( 'post_type', 'product', home_url( '/' ) ) . '&s=QUERY';
	$out[] = '- Shoppers place orders themselves at checkout on this site.';
	$text  = implode( "\n", $out ) . "\n";
	set_transient( 'tarkey_llms_txt', $text, HOUR_IN_SECONDS );
	return $text;
}

foreach ( array( 'save_post_product', 'edited_product_cat', 'created_product_cat', 'delete_product_cat', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status' ) as $tarkey_hook ) {
	add_action( $tarkey_hook, static fn() => delete_transient( 'tarkey_llms_txt' ) );
}
unset( $tarkey_hook );
