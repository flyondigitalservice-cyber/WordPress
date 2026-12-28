<?php
/**
 * Builds the shop: settings, terms, pages, products and menus.
 *
 * Runs from the dashboard (Tarkey, Set up shop) or with wp tarkey setup. Safe to run again:
 * whatever already exists is left alone unless an update is asked for.
 *
 * @package Tarkey_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sets up the Tarkey shop.
 */
class Tarkey_Setup {

	const PARTS = array( 'settings', 'terms', 'pages', 'products', 'photos', 'menus' );

	/** Photos that could not be found while running. */
	public $missing = array();

	/**
	 * Run one part.
	 *
	 * @param string $part   One of PARTS, or "finish".
	 * @param bool   $update Overwrite pages and products that already exist.
	 * @param int    $from   First product or photo to handle.
	 * @param int    $count  How many of them to handle, 0 for all.
	 * @return int Products or photos left after this run.
	 * @throws RuntimeException When WordPress refuses to save something.
	 */
	public function run( $part, $update = false, $from = 0, $count = 0 ) {
		if ( 'finish' === $part ) {
			flush_rewrite_rules( false );
			wc_delete_product_transients();
			return 0;
		}
		if ( 'products' === $part ) {
			return $this->products( $update, $from, $count );
		}
		if ( 'photos' === $part ) {
			return $this->photos( $from, $count );
		}
		$this->{$part}( $update );
		return 0;
	}

	/** How many products or photos there are to go through. */
	public function size( $part ) {
		return 'photos' === $part ? count( $this->photo_ids() ) : count( $this->data()['products'] );
	}

	/** WooCommerce settings, delivery zone and payment. */
	private function settings( $update ) {
		$zones = wp_list_pluck( WC_Shipping_Zones::get_zones(), 'zone_name' );
		$ready = in_array( 'India', $zones, true );
		if ( $ready && ! $update ) {
			return; // Set up before: the client's own settings stay.
		}
		$options = array(
			'woocommerce_default_country'                    => 'IN:MH',
			'woocommerce_store_city'                         => 'Mumbai',
			'woocommerce_currency'                           => 'INR',
			'woocommerce_price_num_decimals'                 => '0',
			'woocommerce_currency_pos'                       => 'left',
			'woocommerce_price_thousand_sep'                 => ',',
			'woocommerce_allowed_countries'                  => 'specific',
			'woocommerce_specific_allowed_countries'         => array( 'IN' ),
			'woocommerce_ship_to_countries'                  => '',
			'woocommerce_checkout_phone_field'               => 'required',
			'woocommerce_calc_taxes'                         => 'no',
			'woocommerce_enable_guest_checkout'              => 'yes',
			'woocommerce_enable_checkout_login_reminder'     => 'yes',
			'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
			'woocommerce_enable_myaccount_registration'      => 'yes',
			'woocommerce_enable_reviews'                     => 'yes',
			'woocommerce_review_rating_required'             => 'yes',
			'woocommerce_weight_unit'                        => 'g',
			'woocommerce_dimension_unit'                     => 'in',
			'woocommerce_thumbnail_cropping'                 => 'custom',
			'woocommerce_thumbnail_cropping_custom_width'    => '4',
			'woocommerce_thumbnail_cropping_custom_height'   => '5',
			'woocommerce_email_from_name'                    => 'Tarkey Life Co.',
			'woocommerce_email_base_color'                   => '#7a2a33',
			'woocommerce_email_header_image_width'           => '180',
			'woocommerce_coming_soon'                        => 'no',
			'woocommerce_task_list_hidden'                   => 'yes',
			'woocommerce_show_marketplace_suggestions'       => 'no',
			'woocommerce_allow_tracking'                     => 'no',
			'woocommerce_attribute_lookup_direct_updates'    => 'yes',
			'timezone_string'                                => 'Asia/Kolkata',
			'date_format'                                    => 'j F Y',
			'blogdescription'                                => 'Shirts and jeans from Mumbai',
			'default_comment_status'                         => 'closed',
		);
		foreach ( $options as $key => $value ) {
			update_option( $key, $value );
		}
		update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true, 'completed' => true ) );
		update_option( 'woocommerce_cod_settings', array_merge( (array) get_option( 'woocommerce_cod_settings', array() ), array( 'enabled' => 'yes', 'title' => 'Cash on delivery', 'description' => 'Pay the courier when your parcel arrives.', 'instructions' => 'Please keep the exact amount ready for the courier.' ) ) );
		if ( 'permalink' !== get_option( 'permalink_structure' ) && ! get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}
		update_option( 'woocommerce_permalinks', array( 'product_base' => '/product', 'category_base' => 'shop', 'tag_base' => 'product-tag', 'attribute_base' => '', 'use_verbose_page_rules' => false ) );

		if ( $ready ) {
			return;
		}
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'India' );
		$zone->add_location( 'IN', 'country' );
		$zone->save();
		$flat = $zone->add_shipping_method( 'flat_rate' );
		update_option( "woocommerce_flat_rate_{$flat}_settings", array( 'title' => 'Standard delivery', 'tax_status' => 'none', 'cost' => '80' ) );
		$free = $zone->add_shipping_method( 'free_shipping' );
		update_option( "woocommerce_free_shipping_{$free}_settings", array( 'title' => 'Free delivery', 'requires' => 'min_amount', 'min_amount' => '1999', 'ignore_discounts' => 'no' ) );
		WC_Cache_Helper::get_transient_version( 'shipping', true );
	}

	/** Attributes, their terms and the product categories. */
	private function terms() {
		$data = $this->data();
		foreach ( array( 'color' => 'Colour', 'size' => 'Size', 'fit' => 'Fit' ) as $slug => $label ) {
			if ( ! wc_attribute_taxonomy_id_by_name( 'pa_' . $slug ) ) {
				wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ) );
			}
			if ( ! taxonomy_exists( 'pa_' . $slug ) ) {
				register_taxonomy( 'pa_' . $slug, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
			}
		}
		$rank = 0;
		foreach ( $data['colours'] as $name => $hex ) {
			$id = $this->term( $name, 'pa_color' );
			update_term_meta( $id, 'tarkey_hex', $hex );
			update_term_meta( $id, 'order', ++$rank );
		}
		foreach ( array( 'pa_size' => $data['sizes'], 'pa_fit' => $data['fits'] ) as $taxonomy => $names ) {
			foreach ( $names as $index => $name ) {
				update_term_meta( $this->term( $name, $taxonomy ), 'order', $index + 1 );
			}
		}
		$rank = 0;
		foreach ( $data['categories'] as $slug => $row ) {
			$parent = $row[1] ? get_term_by( 'slug', $row[1], 'product_cat' ) : null;
			$term   = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $term ) {
				$made = wp_insert_term( $row[0], 'product_cat', array( 'slug' => $slug, 'parent' => $parent ? $parent->term_id : 0, 'description' => $row[3] ) );
				if ( is_wp_error( $made ) ) {
					throw new RuntimeException( esc_html( $made->get_error_message() ) );
				}
				$term = get_term( $made['term_id'], 'product_cat' );
			}
			update_term_meta( $term->term_id, 'tarkey_short', $row[2] );
			update_term_meta( $term->term_id, 'order', ++$rank );
			if ( ! get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
				update_term_meta( $term->term_id, 'thumbnail_id', $this->image( $row[4], $row[0] ) );
			}
		}
	}

	/** Pages, and where WooCommerce looks for them. */
	private function pages( $update ) {
		$ids = array();
		foreach ( require TARKEY_STORE_DIR . 'data/pages.php' as $slug => $row ) {
			$page = get_page_by_path( $slug );
			$post = array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_name'      => $slug,
				'post_title'     => $row[0],
				'post_content'   => $row[1],
				'comment_status' => 'closed',
			);
			if ( $page && ( $update || in_array( $slug, array( 'cart', 'checkout', 'my-account', 'privacy-policy' ), true ) && ! get_post_meta( $page->ID, '_tarkey_page', true ) ) ) {
				$post['ID'] = $page->ID;
				wp_update_post( wp_slash( $post ) );
				$ids[ $slug ] = $page->ID;
			} else {
				$ids[ $slug ] = $page ? $page->ID : wp_insert_post( wp_slash( $post ) );
			}
			update_post_meta( $ids[ $slug ], '_tarkey_page', '1' );
			if ( isset( $row[2] ) && ( $update || ! has_post_thumbnail( $ids[ $slug ] ) ) ) {
				set_post_thumbnail( $ids[ $slug ], $this->image( $row[2], $row[3] ) );
			}
		}
		if ( ! get_option( 'site_icon' ) ) {
			update_option( 'site_icon', $this->image( 'icon', 'Tarkey icon' ) );
		}
		if ( $update || ! get_option( 'page_on_front' ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $ids['home'] );
		}
		foreach ( array( 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'myaccount' => 'my-account', 'terms' => 'terms' ) as $key => $slug ) {
			if ( $update || ! get_post( (int) get_option( "woocommerce_{$key}_page_id" ) ) ) {
				update_option( "woocommerce_{$key}_page_id", $ids[ $slug ] );
			}
		}
		update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] );
	}

	/** Products with one variation per size. One cut off halfway is finished on the next run. Cross-sells are linked once the last one is in. */
	private function products( $update, $from, $count ) {
		$data = $this->data();
		$rows = array_values( $data['products'] );
		$ids  = array();
		foreach ( array_slice( $rows, $from, $count ? $count : null ) as $row ) {
			$id = wc_get_product_id_by_sku( $row['sku'] );
			if ( $id && ! $update && ! get_post_meta( $id, '_tarkey_unfinished', true ) ) {
				continue;
			}
			$product = $id ? wc_get_product( $id ) : new WC_Product_Variable();
			$product->set_name( $row['name'] );
			$product->set_slug( sanitize_title( $row['name'] ) );
			$product->set_status( 'publish' );
			$product->set_sku( $row['sku'] );
			$product->set_menu_order( (int) array_search( $row['sku'], $data['order'], true ) + 1 );
			$product->set_short_description( $row['short'] );
			$product->set_description( $row['desc'] );
			$product->set_reviews_allowed( true );
			$product->set_category_ids( array_map( static fn( $slug ) => get_term_by( 'slug', $slug, 'product_cat' )->term_id, $row['cats'] ) );
			$product->set_attributes( $this->attributes( $row ) );
			$product->update_meta_data( '_tarkey_style', $row['style'] );
			$product->update_meta_data( '_tarkey_colour', $row['colour'] );
			$product->update_meta_data( '_tarkey_hex', $row['hex'] );
			$product->update_meta_data( '_tarkey_sample', 'yes' );
			$product->update_meta_data( '_tarkey_unfinished', '1' );
			$product->set_image_id( $this->image( $row['image'], $row['name'] . ', front' ) );
			$gallery = array( $this->image( 'detail/' . $row['image'], $row['name'] . ', close up' ) );
			if ( ! empty( $row['real'] ) ) {
				$gallery[] = $this->image( 'real/' . $row['real'], $row['name'] . ' on the rail' );
			}
			if ( ! empty( $row['back'] ) ) {
				$gallery[] = $this->image( $row['back'], $row['name'] . ', back' );
			}
			$product->set_gallery_image_ids( array_filter( $gallery ) );
			$ids[ $row['sku'] ] = $product->save();
			foreach ( $row['sizes'] as $rank => $size ) {
				$sku       = $row['sku'] . '-' . $size;
				$existing  = wc_get_product_id_by_sku( $sku );
				$variation = $existing ? wc_get_product( $existing ) : new WC_Product_Variation();
				$variation->set_parent_id( $ids[ $row['sku'] ] );
				$variation->set_attributes( array( 'pa_size' => sanitize_title( $size ) ) );
				$variation->set_sku( $sku );
				$variation->set_regular_price( $row['price'] );
				$variation->set_stock_status( 'instock' );
				$variation->set_menu_order( $rank + 1 );
				$variation->save();
			}
			WC_Product_Variable::sync( $ids[ $row['sku'] ] );
			delete_post_meta( $ids[ $row['sku'] ], '_tarkey_unfinished' );
		}
		$left = $count ? max( 0, count( $rows ) - $from - $count ) : 0;
		if ( $left ) {
			return $left;
		}
		foreach ( $rows as $row ) {
			$pairs   = array_filter( array_map( 'wc_get_product_id_by_sku', $data['pairs'][ 'jeans' === $row['style'] ? 'jeans' : 'shirts' ] ) );
			$product = wc_get_product( wc_get_product_id_by_sku( $row['sku'] ) );
			if ( $update || ! $product->get_cross_sell_ids() ) {
				$product->set_cross_sell_ids( $pairs );
				$product->save();
			}
		}
		return 0;
	}

	/** Every photo in the media library that came with this plugin. */
	private function photo_ids() {
		return get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_tarkey_file' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/** Swap starter photos for the newer ones in this plugin. Photos the client added or edited are not touched. */
	private function photos( $from, $count ) {
		$ids = $this->photo_ids();
		foreach ( array_slice( $ids, $from, $count ? $count : null ) as $id ) {
			$source = TARKEY_STORE_DIR . 'data/images/' . get_post_meta( $id, '_tarkey_file', true ) . '.webp';
			$old    = get_attached_file( $id );
			$edited = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
			if ( $edited || ! $old || ! is_readable( $source ) || ( is_readable( $old ) && md5_file( $old ) === md5_file( $source ) ) ) {
				continue;
			}
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_get_attachment_metadata( $id );
			$name = preg_replace( '/-v\d+$/', '', pathinfo( $old, PATHINFO_FILENAME ) ) . '-v' . filemtime( $source ) . '.webp';
			$new  = trailingslashit( dirname( $old ) ) . wp_unique_filename( dirname( $old ), $name ); // A new name, so browsers do not keep showing the old photo.
			if ( ! copy( $source, $new ) ) {
				throw new RuntimeException( esc_html( "Could not save the photo {$name}" ) );
			}
			update_attached_file( $id, $new );
			$fresh = wp_generate_attachment_metadata( $id, $new );
			if ( ! $fresh ) {
				update_attached_file( $id, $old );
				wp_delete_file( $new );
				throw new RuntimeException( esc_html( "Could not resize the photo {$name}" ) );
			}
			wp_update_attachment_metadata( $id, $fresh );
			wp_delete_attachment_files( $id, $meta, array(), $old );
		}
		return $count ? max( 0, count( $ids ) - $from - $count ) : 0;
	}

	/** Navigation menus. */
	private function menus() {
		$page  = static fn( $slug, $label ) => array( 'menu-item-title' => $label, 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => get_page_by_path( $slug )->ID, 'menu-item-status' => 'publish' );
		$cat   = static fn( $slug, $label ) => array( 'menu-item-title' => $label, 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => get_term_by( 'slug', $slug, 'product_cat' )->term_id, 'menu-item-status' => 'publish' );
		$menus = array(
			'primary'     => array( 'Main menu', array( $cat( 'shirts', 'Shirts' ), $cat( 'check-shirts', 'Checks' ), $cat( 'printed-shirts', 'Prints' ), $cat( 'jeans', 'Jeans' ), $page( 'wholesale', 'Wholesale' ) ) ),
			'footer_shop' => array( 'Footer shop', array( $page( 'shop', 'Everything' ), $cat( 'solid-shirts', 'Solids' ), $cat( 'check-shirts', 'Checks' ), $cat( 'stripe-shirts', 'Stripes' ), $cat( 'double-pocket-shirts', 'Double pocket' ), $cat( 'printed-shirts', 'Prints' ), $cat( 'jeans', 'Jeans' ) ) ),
			'footer_help' => array( 'Footer help', array( $page( 'size-guide', 'Size guide' ), $page( 'track-order', 'Track your order' ), $page( 'shipping-returns', 'Delivery and returns' ), $page( 'exchange', 'Exchange a size' ), $page( 'contact', 'Contact' ), $page( 'about', 'About Tarkey' ), $page( 'privacy-policy', 'Privacy' ), $page( 'terms', 'Terms' ) ) ),
		);
		$places = (array) get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $menus as $place => $menu ) {
			if ( wp_get_nav_menu_object( $menu[0] ) ) {
				$places[ $place ] = wp_get_nav_menu_object( $menu[0] )->term_id;
				continue;
			}
			$menu_id = wp_create_nav_menu( $menu[0] );
			foreach ( $menu[1] as $item ) {
				wp_update_nav_menu_item( $menu_id, 0, $item );
			}
			$places[ $place ] = $menu_id;
		}
		set_theme_mod( 'nav_menu_locations', $places );
	}

	/** Catalogue file, read once. */
	private function data() {
		static $data = null;
		$data = $data ?? require TARKEY_STORE_DIR . 'data/catalogue.php';
		return $data;
	}

	/** Term id by name, created when missing. */
	private function term( $name, $taxonomy ) {
		$found = term_exists( (string) $name, $taxonomy );
		$found = $found ? $found : wp_insert_term( (string) $name, $taxonomy );
		if ( is_wp_error( $found ) ) {
			throw new RuntimeException( esc_html( $found->get_error_message() ) );
		}
		return (int) $found['term_id'];
	}

	/** Product attributes: sizes drive the variations, the rest are facts and filters. */
	private function attributes( $row ) {
		$list = array();
		foreach ( array( 'pa_size' => $row['sizes'], 'pa_color' => array( $row['family'] ), 'pa_fit' => array( $row['fit'] ) ) as $taxonomy => $names ) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
			$attribute->set_name( $taxonomy );
			$attribute->set_options( array_map( fn( $name ) => $this->term( $name, $taxonomy ), $names ) );
			$attribute->set_visible( true );
			$attribute->set_variation( 'pa_size' === $taxonomy );
			$list[] = $attribute;
		}
		foreach ( array( 'fabric' => 'Fabric', 'collar' => 'Collar', 'pocket' => 'Pocket', 'wash' => 'Wash' ) as $key => $label ) {
			if ( empty( $row[ $key ] ) ) {
				continue;
			}
			$attribute = new WC_Product_Attribute();
			$attribute->set_name( $label );
			$attribute->set_options( array( $row[ $key ] ) );
			$attribute->set_visible( true );
			$list[] = $attribute;
		}
		return $list;
	}

	/** Attachment id for a bundled photo, uploaded the first time it is needed. */
	private function image( $file, $title ) {
		$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_tarkey_file', 'meta_value' => $file ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $found ) {
			return $found[0];
		}
		$source = TARKEY_STORE_DIR . 'data/images/' . $file . '.webp';
		if ( ! is_readable( $source ) ) {
			$this->missing[] = $file;
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$temp = wp_tempnam( basename( $source ) );
		copy( $source, $temp );
		$id = media_handle_sideload( array( 'name' => 'tarkey-' . sanitize_title( $title ) . '.webp', 'tmp_name' => $temp ), 0, $title );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( esc_html( $id->get_error_message() ) );
		}
		update_post_meta( $id, '_tarkey_file', $file );
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
		return $id;
	}
}
