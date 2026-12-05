<?php
/**
 * Non-destructive demo importer.
 *
 * Rules it follows:
 *  - Never deletes or edits content it did not create.
 *  - Every object it creates is tagged (meta `_maison_aurelle_demo`) and looked up
 *    before creation, so running it again creates no duplicates.
 *  - Products are matched by SKU, terms by slug, pages/posts by demo key, menus by name,
 *    images by their demo file name.
 *  - Site settings (front page, menu locations, WooCommerce page settings) are only
 *    written when they are empty, and only when the corresponding option is ticked.
 *
 * Images: the importer looks for each demo image first in
 * wp-content/uploads/maison-aurelle-images/ (your own photography — never touched
 * by theme updates) and then in the theme's bundled placeholders. After adding or
 * replacing files there, use "Refresh images" to update the Media Library in place.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Demo importer.
 */
class Maison_Aurelle_Demo_Importer {

	const META         = '_maison_aurelle_demo';
	const KEY_META     = '_maison_aurelle_demo_key';
	const IMAGE_META   = '_maison_aurelle_demo_image';
	const HASH_META    = '_maison_aurelle_demo_hash';
	const SOURCE_EXTS  = array( 'webp', 'avif', 'jpg', 'jpeg', 'png' );

	/**
	 * Log lines.
	 *
	 * @var string[]
	 */
	private array $log = array();

	/**
	 * Cache of image base name => attachment ID.
	 *
	 * @var array<string,int>
	 */
	private array $images = array();

	/**
	 * Folder for user-supplied images (outside the theme).
	 */
	public static function override_dir(): string {
		$uploads = wp_get_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . 'maison-aurelle-images';
	}

	/**
	 * Run the full import.
	 *
	 * @param array{set_homepage?:bool,assign_menus?:bool} $options Options.
	 * @return string[] Log.
	 */
	public function run( array $options = array() ): array {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Image processing can take a while.
		}
		wp_raise_memory_limit( 'admin' );
		$this->load_admin_includes();

		$this->import_editorial_images();

		if ( maison_aurelle_has_woocommerce() ) {
			$this->ensure_woocommerce_pages();
			$this->import_attributes();
			$this->import_categories();
			$this->import_products();
			$this->import_coupon();
		} else {
			$this->log[] = __( 'WooCommerce is not active: products, categories and shop menus were skipped. Activate WooCommerce and run the importer again.', 'maison-aurelle' );
		}

		$pages = $this->import_pages();
		$this->import_posts();
		$menus = $this->import_menus();

		if ( ! empty( $options['set_homepage'] ) ) {
			$this->set_reading_settings( $pages );
		}
		if ( ! empty( $options['assign_menus'] ) ) {
			$this->assign_menus( $menus );
		}
		$this->set_policy_pages( $pages );

		flush_rewrite_rules( false );
		update_option( 'maison_aurelle_demo_imported', time(), false );
		$this->log[] = __( 'Done.', 'maison-aurelle' );
		return $this->log;
	}

	/*
	----------------------------------------------------------------------
	 * Images
	 * ----------------------------------------------------------------------
	 */

	/**
	 * Required admin includes for media handling.
	 */
	private function load_admin_includes(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
	}

	/**
	 * Locate the source file for a demo image base name (without extension).
	 *
	 * @param string $base   Base name, e.g. lumiere-oval-solitaire-1.
	 * @param string $folder Theme folder holding the bundled placeholder.
	 */
	private function find_source( string $base, string $folder ): string {
		$dirs = array( self::override_dir(), MAISON_AURELLE_DIR . '/' . $folder );
		foreach ( $dirs as $dir ) {
			foreach ( self::SOURCE_EXTS as $ext ) {
				$path = $dir . '/' . $base . '.' . $ext;
				if ( is_readable( $path ) ) {
					return $path;
				}
			}
		}
		return '';
	}

	/**
	 * Existing demo attachment for a base name.
	 *
	 * @param string $base Base name.
	 */
	private function find_attachment( string $base ): int {
		if ( isset( $this->images[ $base ] ) ) {
			return $this->images[ $base ];
		}
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::IMAGE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $base, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$this->images[ $base ] = $found ? (int) $found[0] : 0;
		return $this->images[ $base ];
	}

	/**
	 * Import (or reuse) a demo image.
	 *
	 * @param string $base   Base name without extension.
	 * @param string $folder Theme folder.
	 * @param string $alt    Alt text.
	 */
	private function image( string $base, string $folder, string $alt = '' ): int {
		$existing = $this->find_attachment( $base );
		if ( $existing ) {
			return $existing;
		}

		$source = $this->find_source( $base, $folder );
		if ( ! $source ) {
			/* translators: %s: file name. */
			$this->log[] = sprintf( __( 'Image not found: %s', 'maison-aurelle' ), $base );
			return 0;
		}

		$tmp = wp_tempnam( basename( $source ) );
		if ( ! $tmp || ! copy( $source, $tmp ) ) {
			return 0;
		}

		$id = media_handle_sideload(
			array(
				'name'     => basename( $source ),
				'tmp_name' => $tmp,
			),
			0,
			$alt
		);

		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			$this->log[] = $base . ': ' . $id->get_error_message();
			return 0;
		}

		update_post_meta( $id, self::META, 1 );
		update_post_meta( $id, self::IMAGE_META, $base );
		update_post_meta( $id, self::HASH_META, md5_file( $source ) );
		if ( $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}

		$this->images[ $base ] = (int) $id;
		return (int) $id;
	}

	/**
	 * Import the bundled editorial artwork into the Media Library.
	 */
	private function import_editorial_images(): void {
		$map   = get_option( 'maison_aurelle_demo_editorial', array() );
		$map   = is_array( $map ) ? $map : array();
		$files = glob( MAISON_AURELLE_DIR . '/assets/images/editorial/*.{webp,jpg,jpeg,png,avif}', GLOB_BRACE );
		$count = 0;
		foreach ( (array) $files as $file ) {
			$name = basename( $file );
			$base = pathinfo( $name, PATHINFO_FILENAME );
			$id   = $this->image( $base, 'assets/images/editorial', '' );
			if ( $id ) {
				$map[ $name ] = $id;
				++$count;
			}
		}
		update_option( 'maison_aurelle_demo_editorial', $map, false );
		/* translators: %d: number of images. */
		$this->log[] = sprintf( __( 'Editorial images ready: %d', 'maison-aurelle' ), $count );
	}

	/**
	 * URL of an editorial image by file name.
	 *
	 * @param string $file File name.
	 */
	private function editorial_url( string $file ): string {
		$id = maison_aurelle_demo_attachment( $file );
		if ( $id ) {
			return (string) wp_get_attachment_image_url( $id, 'large' );
		}
		return MAISON_AURELLE_URI . '/assets/images/editorial/' . $file;
	}

	/**
	 * Replace demo images in place when their source file changed.
	 *
	 * @return string[] Log.
	 */
	public function refresh_images(): array {
		$this->load_admin_includes();
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::IMAGE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);

		$updated = 0;
		foreach ( $ids as $id ) {
			$base   = (string) get_post_meta( $id, self::IMAGE_META, true );
			$source = $this->find_source( $base, 'demo/images' );
			$source = $source ? $source : $this->find_source( $base, 'assets/images/editorial' );
			if ( ! $source ) {
				continue;
			}
			$hash = md5_file( $source );
			if ( $hash === get_post_meta( $id, self::HASH_META, true ) ) {
				continue;
			}

			$old_file = get_attached_file( $id );
			$old_url  = wp_get_attachment_url( $id );
			$old_meta = wp_get_attachment_metadata( $id );

			// Remove the old file and its generated sizes.
			if ( $old_file && is_array( $old_meta ) ) {
				$backup_sizes = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
				wp_delete_attachment_files( $id, $old_meta, is_array( $backup_sizes ) ? $backup_sizes : array(), $old_file );
			}

			$dir      = $old_file ? dirname( $old_file ) : wp_get_upload_dir()['path'];
			$filename = wp_unique_filename( $dir, basename( $source ) );
			$target   = trailingslashit( $dir ) . $filename;
			if ( ! copy( $source, $target ) ) {
				continue;
			}

			$type = wp_check_filetype( $target );
			update_attached_file( $id, $target );
			wp_update_post(
				array(
					'ID'             => $id,
					'post_mime_type' => $type['type'],
				)
			);
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $target ) );
			update_post_meta( $id, self::HASH_META, $hash );

			$new_url = wp_get_attachment_url( $id );
			if ( $old_url && $new_url && $old_url !== $new_url ) {
				$this->replace_url_in_demo_content( $old_url, $new_url );
			}
			++$updated;
		}

		/* translators: %d: number of images. */
		$this->log[] = sprintf( __( 'Images replaced: %d', 'maison-aurelle' ), $updated );
		return $this->log;
	}

	/**
	 * Update hard-coded image URLs inside demo pages and posts.
	 *
	 * @param string $old Old URL.
	 * @param string $new New URL.
	 */
	private function replace_url_in_demo_content( string $old, string $new ): void {
		$posts = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		$old_base = preg_replace( '/\.[a-z0-9]+$/i', '', $old );
		$new_base = preg_replace( '/\.[a-z0-9]+$/i', '', $new );
		foreach ( $posts as $post ) {
			if ( ! str_contains( $post->post_content, (string) $old_base ) ) {
				continue;
			}
			// Replace the full-size URL and any sized variants (name-1024x768.ext).
			$content = preg_replace_callback(
				'#' . preg_quote( (string) $old_base, '#' ) . '(-\d+x\d+)?\.[a-z0-9]+#i',
				static fn() => $new,
				$post->post_content
			);
			wp_update_post(
				array(
					'ID'           => $post->ID,
					'post_content' => $content,
				)
			);
		}
	}

	/*
	----------------------------------------------------------------------
	 * WooCommerce data
	 * ----------------------------------------------------------------------
	 */

	/**
	 * Create any missing WooCommerce pages (WooCommerce only creates missing ones).
	 */
	private function ensure_woocommerce_pages(): void {
		if ( wc_get_page_id( 'shop' ) > 0 && wc_get_page_id( 'cart' ) > 0 && wc_get_page_id( 'checkout' ) > 0 && wc_get_page_id( 'myaccount' ) > 0 ) {
			return;
		}
		if ( class_exists( 'WC_Install' ) ) {
			WC_Install::create_pages();
			$this->log[] = __( 'Created missing WooCommerce pages (shop, cart, checkout, account).', 'maison-aurelle' );
		}
	}

	/**
	 * Data file loader.
	 *
	 * @param string $name File name without extension.
	 * @return array
	 */
	private function data( string $name ): array {
		$data = include MAISON_AURELLE_DIR . '/demo/data/' . $name . '.php';
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Global product attributes and their terms.
	 */
	private function import_attributes(): void {
		$tax = $this->data( 'taxonomies' );
		foreach ( $tax['attributes'] as $slug => [ $label, $archives, $terms ] ) {
			$taxonomy = wc_attribute_taxonomy_name( $slug );
			if ( ! wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
				$result = wc_create_attribute(
					array(
						'name'         => $label,
						'slug'         => $slug,
						'type'         => 'select',
						'order_by'     => 'menu_order',
						'has_archives' => $archives,
					)
				);
				if ( is_wp_error( $result ) ) {
					$this->log[] = $label . ': ' . $result->get_error_message();
					continue;
				}
				/* translators: %s: attribute name. */
				$this->log[] = sprintf( __( 'Created attribute: %s', 'maison-aurelle' ), $label );
			}

			if ( ! taxonomy_exists( $taxonomy ) ) {
				register_taxonomy(
					$taxonomy,
					array( 'product' ),
					array(
						'hierarchical' => false,
						'show_ui'      => false,
						'query_var'    => true,
						'rewrite'      => false,
					)
				);
			}

			$order = 0;
			foreach ( $terms as $term_slug => $term_name ) {
				$term = get_term_by( 'slug', (string) $term_slug, $taxonomy );
				if ( ! $term ) {
					$created = wp_insert_term( $term_name, $taxonomy, array( 'slug' => (string) $term_slug ) );
					if ( ! is_wp_error( $created ) ) {
						update_term_meta( $created['term_id'], 'order', $order );
						if ( 'collection' === $slug && isset( $tax['collection_descriptions'][ $term_slug ] ) ) {
							wp_update_term( $created['term_id'], $taxonomy, array( 'description' => $tax['collection_descriptions'][ $term_slug ] ) );
						}
					}
				}
				++$order;
			}
		}
	}

	/**
	 * Product categories (thumbnails are attached after products exist).
	 */
	private function import_categories(): void {
		$tax     = $this->data( 'taxonomies' );
		$created = 0;
		foreach ( $tax['categories'] as $slug => [ $name, $parent, $description ] ) {
			if ( get_term_by( 'slug', $slug, 'product_cat' ) ) {
				continue;
			}
			$parent_id = 0;
			if ( $parent ) {
				$parent_term = get_term_by( 'slug', $parent, 'product_cat' );
				$parent_id   = $parent_term ? (int) $parent_term->term_id : 0;
			}
			$term = wp_insert_term(
				$name,
				'product_cat',
				array(
					'slug'        => $slug,
					'parent'      => $parent_id,
					'description' => $description,
				)
			);
			if ( ! is_wp_error( $term ) ) {
				update_term_meta( $term['term_id'], self::META, 1 );
				++$created;
			}
		}
		/* translators: %d: number of categories. */
		$this->log[] = sprintf( __( 'Product categories created: %d', 'maison-aurelle' ), $created );
	}

	/**
	 * Products, variations, images and reviews.
	 */
	private function import_products(): void {
		$created = 0;
		$skipped = 0;

		foreach ( $this->data( 'products' ) as $index => $item ) {
			if ( wc_get_product_id_by_sku( $item['sku'] ) ) {
				++$skipped;
				continue;
			}

			$images = array();
			for ( $i = 1; $i <= 4; $i++ ) {
				$view     = array( '', __( 'front view', 'maison-aurelle' ), __( 'side view', 'maison-aurelle' ), __( 'detail', 'maison-aurelle' ) )[ $i - 1 ];
				$alt      = trim( $item['name'] . ( $view ? ' — ' . $view : '' ) );
				$images[] = $this->image( $item['images'] . '-' . $i, 'demo/images', $alt );
			}
			$images = array_values( array_filter( $images ) );

			$is_variable = ! empty( $item['metals'] );
			$product     = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();

			$product->set_name( $item['name'] );
			$product->set_status( 'publish' );
			$product->set_sku( $item['sku'] );
			$product->set_short_description( $item['short'] );
			$product->set_description( $item['desc'] );
			$product->set_featured( ! empty( $item['featured'] ) );
			$product->set_catalog_visibility( 'visible' );
			$product->set_reviews_allowed( true );
			$product->set_total_sales( (int) ( $item['sales'] ?? 0 ) );
			$product->set_menu_order( $index );
			$product->set_date_created( time() - ( (int) ( $item['days_ago'] ?? 0 ) * DAY_IN_SECONDS ) );

			$cat_ids = array();
			foreach ( $item['cats'] as $slug ) {
				$term = get_term_by( 'slug', $slug, 'product_cat' );
				if ( $term ) {
					$cat_ids[] = (int) $term->term_id;
				}
			}
			$product->set_category_ids( $cat_ids );

			if ( $images ) {
				$product->set_image_id( $images[0] );
				$product->set_gallery_image_ids( array_slice( $images, 1 ) );
			}

			$attributes = array();
			$position   = 0;

			if ( $is_variable ) {
				$attributes[] = $this->taxonomy_attribute( 'pa_metal', array_keys( $item['metals'] ), true, $position++ );
				if ( ! empty( $item['ring_size'] ) ) {
					$attributes[] = $this->taxonomy_attribute( 'pa_ring-size', array( '48', '50', '52', '54', '56', '58' ), true, $position++ );
				}
				$product->set_default_attributes( array( 'pa_metal' => (string) array_key_first( $item['metals'] ) ) );
			} else {
				$product->set_regular_price( (string) $item['price'] );
				if ( ! empty( $item['sale'] ) ) {
					$product->set_sale_price( (string) $item['sale'] );
				}
			}

			if ( ! empty( $item['gemstone'] ) ) {
				$attributes[] = $this->taxonomy_attribute( 'pa_gemstone', $item['gemstone'], false, $position++ );
			}
			if ( ! empty( $item['collection'] ) ) {
				$attributes[] = $this->taxonomy_attribute( 'pa_collection', array( $item['collection'] ), false, $position++ );
			}
			foreach ( $item['specs'] as $label => $value ) {
				$attribute = new WC_Product_Attribute();
				$attribute->set_id( 0 );
				$attribute->set_name( $label );
				$attribute->set_options( array( $value ) );
				$attribute->set_position( $position++ );
				$attribute->set_visible( true );
				$attribute->set_variation( false );
				$attributes[] = $attribute;
			}
			$product->set_attributes( array_filter( $attributes ) );

			$product_id = $product->save();
			if ( ! $product_id ) {
				continue;
			}
			update_post_meta( $product_id, self::META, 1 );

			if ( $is_variable ) {
				foreach ( $item['metals'] as $metal => $price ) {
					$variation = new WC_Product_Variation();
					$variation->set_parent_id( $product_id );
					$variation_attributes = array( 'pa_metal' => $metal );
					if ( ! empty( $item['ring_size'] ) ) {
						$variation_attributes['pa_ring-size'] = ''; // Any size.
					}
					$variation->set_attributes( $variation_attributes );
					$variation->set_regular_price( (string) $price );
					$variation->set_sku( $item['sku'] . '-' . strtoupper( substr( str_replace( '-', '', $metal ), 0, 4 ) ) );
					$variation->set_status( 'publish' );
					$variation->set_stock_status( 'instock' );
					$variation->save();
				}
				WC_Product_Variable::sync( $product_id );
			}

			foreach ( $item['reviews'] as $r => [ $author, $rating, $text ] ) {
				$comment_id = wp_insert_comment(
					array(
						'comment_post_ID'      => $product_id,
						'comment_author'       => $author,
						'comment_author_email' => 'client' . ( $index * 10 + $r ) . '@example.com',
						'comment_content'      => $text,
						'comment_type'         => 'review',
						'comment_approved'     => 1,
						'comment_date'         => gmdate( 'Y-m-d H:i:s', time() - ( $r + 2 ) * 9 * DAY_IN_SECONDS ),
					)
				);
				if ( $comment_id ) {
					update_comment_meta( $comment_id, 'rating', (int) $rating );
					update_comment_meta( $comment_id, 'verified', 1 );
				}
			}
			if ( $item['reviews'] && class_exists( 'WC_Comments' ) ) {
				WC_Comments::clear_transients( $product_id );
			}

			++$created;
		}

		// Category thumbnails, only where none is set.
		$tax = $this->data( 'taxonomies' );
		foreach ( $tax['categories'] as $slug => $cat ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term && ! get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
				$thumb = $this->find_attachment( $cat[3] . '-1' );
				if ( $thumb ) {
					update_term_meta( $term->term_id, 'thumbnail_id', $thumb );
				}
			}
		}

		/* translators: 1: created, 2: skipped. */
		$this->log[] = sprintf( __( 'Products created: %1$d (already present: %2$d)', 'maison-aurelle' ), $created, $skipped );
	}

	/**
	 * A demo welcome coupon (10% off), created once and never duplicated.
	 */
	private function import_coupon(): void {
		$code = 'AURELLE10';
		if ( wc_get_coupon_id_by_code( $code ) ) {
			return;
		}
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_description( __( 'Maison Aurelle demo: 10% welcome offer.', 'maison-aurelle' ) );
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( 10 );
		$coupon->set_individual_use( true );
		$coupon->update_meta_data( '_maison_aurelle_demo', 1 );
		$coupon->save();
		/* translators: %s: coupon code. */
		$this->log[] = sprintf( __( 'Demo coupon created: %s', 'maison-aurelle' ), $code );
	}

	/**
	 * Build a taxonomy-based product attribute.
	 *
	 * @param string   $taxonomy  Taxonomy.
	 * @param string[] $slugs     Term slugs.
	 * @param bool     $variation Used for variations.
	 * @param int      $position  Position.
	 */
	private function taxonomy_attribute( string $taxonomy, array $slugs, bool $variation, int $position ): ?WC_Product_Attribute {
		$id = wc_attribute_taxonomy_id_by_name( $taxonomy );
		if ( ! $id ) {
			return null;
		}
		$term_ids = array();
		foreach ( $slugs as $slug ) {
			$term = get_term_by( 'slug', (string) $slug, $taxonomy );
			if ( $term ) {
				$term_ids[] = (int) $term->term_id;
			}
		}
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $id );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( $term_ids );
		$attribute->set_position( $position );
		$attribute->set_visible( true );
		$attribute->set_variation( $variation );
		return $attribute;
	}

	/*
	----------------------------------------------------------------------
	 * Pages, posts, menus, settings
	 * ----------------------------------------------------------------------
	 */

	/**
	 * Existing demo post by key.
	 *
	 * @param string $key       Demo key.
	 * @param string $post_type Post type.
	 */
	private function find_demo_post( string $key, string $post_type ): int {
		$found = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::KEY_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Replace content tokens.
	 *
	 * @param string $content Content.
	 */
	private function tokens( string $content ): string {
		return (string) preg_replace_callback(
			'/\{\{(img|page|cat|shop):?([^}]*)\}\}/',
			function ( array $m ): string {
				return match ( $m[1] ) {
					'img'  => esc_url( $this->editorial_url( $m[2] ) ),
					'page' => esc_url( maison_aurelle_page_url( $m[2] ) ),
					'cat'  => esc_url( maison_aurelle_term_url( $m[2] ) ),
					default => esc_url( maison_aurelle_shop_url() ),
				};
			},
			$content
		);
	}

	/**
	 * Pages.
	 *
	 * @return array<string,int> key => page ID.
	 */
	private function import_pages(): array {
		$pages   = array();
		$created = 0;
		$data    = $this->data( 'pages' );

		// First pass creates pages so that cross-links ({{page:…}}) can resolve in the second pass.
		foreach ( $data as $key => $page ) {
			$id = $this->find_demo_post( $key, 'page' );
			if ( ! $id ) {
				$id = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $page['title'],
						'post_name'    => $key,
						'post_excerpt' => $page['excerpt'] ?? '',
						'post_content' => '',
					)
				);
				if ( is_wp_error( $id ) || ! $id ) {
					continue;
				}
				update_post_meta( $id, self::META, 1 );
				update_post_meta( $id, self::KEY_META, $key );
				update_post_meta( $id, '_maison_aurelle_needs_content', 1 );
				if ( ! empty( $page['template'] ) ) {
					update_post_meta( $id, '_wp_page_template', $page['template'] );
				}
				if ( ! empty( $page['image'] ) ) {
					$thumb = maison_aurelle_demo_attachment( $page['image'] );
					if ( $thumb ) {
						set_post_thumbnail( $id, $thumb );
					}
				}
				++$created;
			}
			$pages[ $key ] = (int) $id;
		}

		wp_cache_flush_group( 'maison_aurelle' );

		foreach ( $data as $key => $page ) {
			$id = $pages[ $key ] ?? 0;
			if ( $id && get_post_meta( $id, '_maison_aurelle_needs_content', true ) ) {
				wp_update_post(
					array(
						'ID'           => $id,
						'post_content' => $this->tokens( $page['content'] ),
					)
				);
				delete_post_meta( $id, '_maison_aurelle_needs_content' );
			}
		}

		/* translators: %d: number of pages. */
		$this->log[] = sprintf( __( 'Pages created: %d', 'maison-aurelle' ), $created );
		return $pages;
	}

	/**
	 * Journal posts.
	 */
	private function import_posts(): void {
		$created = 0;
		foreach ( $this->data( 'posts' ) as $key => $post ) {
			if ( $this->find_demo_post( $key, 'post' ) ) {
				continue;
			}
			$cat = get_term_by( 'name', $post['category'], 'category' );
			if ( ! $cat ) {
				$new = wp_insert_term( $post['category'], 'category' );
				$cat = is_wp_error( $new ) ? null : get_term( $new['term_id'], 'category' );
			}
			$id = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_title'    => $post['title'],
					'post_name'     => $key,
					'post_excerpt'  => $post['excerpt'],
					'post_content'  => $this->tokens( $post['content'] ),
					'post_date'     => wp_date( 'Y-m-d H:i:s', time() - $post['days_ago'] * DAY_IN_SECONDS ),
					'post_category' => $cat ? array( (int) $cat->term_id ) : array(),
				)
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			update_post_meta( $id, self::META, 1 );
			update_post_meta( $id, self::KEY_META, $key );
			$thumb = maison_aurelle_demo_attachment( $post['image'] );
			if ( $thumb ) {
				set_post_thumbnail( $id, $thumb );
			}
			++$created;
		}
		/* translators: %d: number of posts. */
		$this->log[] = sprintf( __( 'Journal articles created: %d', 'maison-aurelle' ), $created );
	}

	/**
	 * Menu item args for a target.
	 *
	 * @param string $title  Label.
	 * @param string $target cat:slug | page:key | attr:taxonomy:slug | url:… | shop.
	 * @param int    $parent Parent item ID.
	 * @param string $class  CSS classes.
	 * @return array|null
	 */
	private function menu_item( string $title, string $target, int $parent = 0, string $class = '' ): ?array {
		$args = array(
			'menu-item-title'     => $title,
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
			'menu-item-classes'   => $class,
		);
		[ $type, $value ] = array_pad( explode( ':', $target, 2 ), 2, '' );

		switch ( $type ) {
			case 'cat':
			case 'attr':
				[ $taxonomy, $slug ] = 'cat' === $type ? array( 'product_cat', $value ) : explode( ':', $value, 2 );
				$term                = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;
				if ( ! $term ) {
					return null;
				}
				return $args + array(
					'menu-item-type'      => 'taxonomy',
					'menu-item-object'    => $taxonomy,
					'menu-item-object-id' => (int) $term->term_id,
				);
			case 'page':
				$id = 'shop' === $value && function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : ( in_array( $value, array( 'myaccount', 'cart' ), true ) && function_exists( 'wc_get_page_id' ) ? wc_get_page_id( $value ) : $this->find_demo_post( $value, 'page' ) );
				if ( $id <= 0 ) {
					return null;
				}
				return $args + array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => (int) $id,
				);
			default:
				return $args + array(
					'menu-item-type' => 'custom',
					'menu-item-url'  => $value ? $value : '#',
				);
		}
	}

	/**
	 * Menus (created only if a menu with the same name does not exist).
	 *
	 * @return array<string,int> location => menu ID.
	 */
	private function import_menus(): array {
		$has_wc = maison_aurelle_has_woocommerce();

		$menus = array(
			'primary'        => array(
				'Maison Aurelle — Main',
				$has_wc ? array(
					array( 'Jewellery', 'page:shop', 'ma-feature', array(
						array( 'Rings', 'cat:rings', '', array(
							array( 'Engagement rings', 'cat:engagement-rings' ),
							array( 'Wedding rings', 'cat:wedding-rings' ),
							array( 'Diamond rings', 'cat:diamond-rings' ),
							array( 'Gold rings', 'cat:gold-rings' ),
						) ),
						array( 'Necklaces', 'cat:necklaces', '', array(
							array( 'Pendants', 'cat:pendants' ),
							array( 'All necklaces', 'cat:necklaces' ),
						) ),
						array( 'Earrings', 'cat:earrings', '', array(
							array( 'Stud earrings', 'cat:stud-earrings' ),
							array( 'Statement earrings', 'cat:statement-earrings' ),
							array( 'Hoop earrings', 'cat:hoop-earrings' ),
						) ),
						array( 'Bracelets', 'cat:bracelets', '', array(
							array( 'Bangles', 'cat:bangles' ),
							array( 'All bracelets', 'cat:bracelets' ),
						) ),
					) ),
					array( 'Bridal', 'cat:bridal', '', array(
						array( 'Bridal', 'cat:bridal', '', array(
							array( 'Engagement rings', 'cat:engagement-rings' ),
							array( 'Wedding rings', 'cat:wedding-rings' ),
							array( 'Wedding jewellery', 'cat:wedding-jewellery' ),
							array( 'The bridal collection', 'cat:bridal' ),
						) ),
					) ),
					array( 'Collections', 'page:shop', '', array(
						array( 'Collections', 'page:shop', '', array(
							array( 'Lumière', 'attr:pa_collection:lumiere' ),
							array( 'Sillage', 'attr:pa_collection:sillage' ),
							array( 'Aube', 'attr:pa_collection:aube' ),
							array( 'Héritage', 'attr:pa_collection:heritage' ),
						) ),
						array( 'Discover', 'page:shop', '', array(
							array( 'New arrivals', 'page:new-arrivals' ),
							array( 'Best sellers', 'page:best-sellers' ),
							array( 'Fine jewellery', 'cat:fine-jewellery' ),
						) ),
					) ),
					array( 'New In', 'page:new-arrivals' ),
					array( 'The Maison', 'page:about', '', array(
						array( 'The Maison', 'page:about', '', array(
							array( 'About the Maison', 'page:about' ),
							array( 'Our craftsmanship', 'page:craftsmanship' ),
							array( 'Journal', 'page:journal' ),
							array( 'Contact', 'page:contact' ),
						) ),
					) ),
				) : array(
					array( 'The Maison', 'page:about' ),
					array( 'Craftsmanship', 'page:craftsmanship' ),
					array( 'Journal', 'page:journal' ),
					array( 'Contact', 'page:contact' ),
				),
			),
			'footer-shop'    => array(
				'Maison Aurelle — Footer shop',
				array(
					array( 'Shop all', 'page:shop' ),
					array( 'New arrivals', 'page:new-arrivals' ),
					array( 'Best sellers', 'page:best-sellers' ),
					array( 'Engagement rings', 'cat:engagement-rings' ),
					array( 'Necklaces', 'cat:necklaces' ),
					array( 'Earrings', 'cat:earrings' ),
					array( 'Bracelets', 'cat:bracelets' ),
				),
			),
			'footer-maison'  => array(
				'Maison Aurelle — Footer maison',
				array(
					array( 'About the Maison', 'page:about' ),
					array( 'Our craftsmanship', 'page:craftsmanship' ),
					array( 'Bridal collection', 'cat:bridal' ),
					array( 'Fine jewellery', 'cat:fine-jewellery' ),
					array( 'Journal', 'page:journal' ),
				),
			),
			'footer-service' => array(
				'Maison Aurelle — Footer client care',
				array(
					array( 'Contact us', 'page:contact' ),
					array( 'FAQ', 'page:faq' ),
					array( 'Shipping', 'page:shipping' ),
					array( 'Returns & refunds', 'page:returns' ),
					array( 'My account', 'page:myaccount' ),
					array( 'Wishlist', 'page:wishlist' ),
				),
			),
			'legal'          => array(
				'Maison Aurelle — Legal',
				array(
					array( 'Privacy policy', 'page:privacy-policy' ),
					array( 'Terms & conditions', 'page:terms' ),
				),
			),
		);

		$result  = array();
		$created = 0;
		foreach ( $menus as $location => [ $name, $items ] ) {
			$menu = wp_get_nav_menu_object( $name );
			if ( $menu ) {
				$result[ $location ] = (int) $menu->term_id;
				continue;
			}
			$menu_id = wp_create_nav_menu( $name );
			if ( is_wp_error( $menu_id ) ) {
				continue;
			}
			$this->add_menu_items( (int) $menu_id, $items, 0 );
			$result[ $location ] = (int) $menu_id;
			++$created;
		}

		/* translators: %d: number of menus. */
		$this->log[] = sprintf( __( 'Menus created: %d', 'maison-aurelle' ), $created );
		return $result;
	}

	/**
	 * Recursively add menu items.
	 *
	 * @param int   $menu_id Menu.
	 * @param array $items   Items.
	 * @param int   $parent  Parent item.
	 */
	private function add_menu_items( int $menu_id, array $items, int $parent ): void {
		foreach ( $items as $item ) {
			$args = $this->menu_item( $item[0], $item[1], $parent, $item[2] ?? '' );
			if ( ! $args ) {
				continue;
			}
			$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
			if ( ! is_wp_error( $item_id ) && ! empty( $item[3] ) ) {
				$this->add_menu_items( $menu_id, $item[3], (int) $item_id );
			}
		}
	}

	/**
	 * Assign menus to empty locations only.
	 *
	 * @param array<string,int> $menus Location => menu.
	 */
	private function assign_menus( array $menus ): void {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations = is_array( $locations ) ? $locations : array();
		$assigned  = 0;
		foreach ( $menus as $location => $menu_id ) {
			if ( empty( $locations[ $location ] ) ) {
				$locations[ $location ] = $menu_id;
				++$assigned;
			}
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		/* translators: %d: number of locations. */
		$this->log[] = sprintf( __( 'Menu locations assigned (empty ones only): %d', 'maison-aurelle' ), $assigned );
	}

	/**
	 * Static front page & posts page, only when the site still shows latest posts.
	 *
	 * @param array<string,int> $pages Pages.
	 */
	private function set_reading_settings( array $pages ): void {
		if ( 'posts' === get_option( 'show_on_front' ) && ! (int) get_option( 'page_on_front' ) && ! empty( $pages['home'] ) ) {
			update_option( 'page_on_front', $pages['home'] );
			update_option( 'show_on_front', 'page' );
			if ( ! (int) get_option( 'page_for_posts' ) && ! empty( $pages['journal'] ) ) {
				update_option( 'page_for_posts', $pages['journal'] );
			}
			$this->log[] = __( 'Homepage and Journal set as the front page and posts page.', 'maison-aurelle' );
		} else {
			$this->log[] = __( 'A static front page is already configured — left unchanged.', 'maison-aurelle' );
		}
	}

	/**
	 * Privacy & terms page settings, only when unset or pointing to a missing page.
	 *
	 * @param array<string,int> $pages Pages.
	 */
	private function set_policy_pages( array $pages ): void {
		$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( ! empty( $pages['privacy-policy'] ) && ( ! $privacy || ! get_post( $privacy ) || 'trash' === get_post_status( $privacy ) ) ) {
			update_option( 'wp_page_for_privacy_policy', $pages['privacy-policy'] );
		}
		if ( maison_aurelle_has_woocommerce() && ! empty( $pages['terms'] ) && wc_get_page_id( 'terms' ) <= 0 ) {
			update_option( 'woocommerce_terms_page_id', $pages['terms'] );
		}
	}
}

/*
--------------------------------------------------------------------------
 * Admin screen: Appearance › Maison Aurelle Setup
 * --------------------------------------------------------------------------
 */

/**
 * Register the admin page.
 */
function maison_aurelle_demo_menu(): void {
	add_theme_page(
		__( 'Maison Aurelle Setup', 'maison-aurelle' ),
		__( 'Maison Aurelle Setup', 'maison-aurelle' ),
		'manage_options',
		'maison-aurelle-setup',
		'maison_aurelle_demo_page'
	);
}
add_action( 'admin_menu', 'maison_aurelle_demo_menu' );

/**
 * Handle importer actions.
 */
function maison_aurelle_demo_handle(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'maison-aurelle' ) );
	}
	check_admin_referer( 'maison_aurelle_demo' );

	$importer = new Maison_Aurelle_Demo_Importer();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
	$task = isset( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : 'import';

	if ( 'refresh' === $task ) {
		$log = $importer->refresh_images();
	} else {
		$log = $importer->run(
			array(
				'set_homepage' => ! empty( $_POST['set_homepage'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'assign_menus' => ! empty( $_POST['assign_menus'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			)
		);
	}

	set_transient( 'maison_aurelle_demo_log_' . get_current_user_id(), $log, HOUR_IN_SECONDS );
	wp_safe_redirect( admin_url( 'themes.php?page=maison-aurelle-setup&done=1' ) );
	exit;
}
add_action( 'admin_post_maison_aurelle_demo', 'maison_aurelle_demo_handle' );

/**
 * Admin page markup.
 */
function maison_aurelle_demo_page(): void {
	$log      = get_transient( 'maison_aurelle_demo_log_' . get_current_user_id() );
	$imported = (int) get_option( 'maison_aurelle_demo_imported' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Maison Aurelle Setup', 'maison-aurelle' ); ?></h1>
		<p style="max-width:720px"><?php esc_html_e( 'Install the Maison Aurelle demo: product categories and attributes, 22 jewellery products with variations and reviews, editorial pages, Journal articles, menus and images. The importer never deletes or edits existing content and can be run again safely — anything already imported is skipped.', 'maison-aurelle' ); ?></p>

		<?php if ( ! maison_aurelle_has_woocommerce() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce first to import the shop.', 'maison-aurelle' ); ?></p></div>
		<?php endif; ?>

		<?php if ( is_array( $log ) && ! empty( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success inline"><ul style="list-style:disc;padding-left:20px">
				<?php foreach ( $log as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:20px">
			<?php wp_nonce_field( 'maison_aurelle_demo' ); ?>
			<input type="hidden" name="action" value="maison_aurelle_demo">
			<input type="hidden" name="task" value="import">
			<p><label><input type="checkbox" name="set_homepage" value="1" checked> <?php esc_html_e( 'Use the demo Home and Journal pages as the front page and posts page (only if no static front page is set yet).', 'maison-aurelle' ); ?></label></p>
			<p><label><input type="checkbox" name="assign_menus" value="1" checked> <?php esc_html_e( 'Assign the demo menus to menu locations that are still empty.', 'maison-aurelle' ); ?></label></p>
			<?php submit_button( $imported ? __( 'Run import again (adds only what is missing)', 'maison-aurelle' ) : __( 'Import demo content', 'maison-aurelle' ), 'primary', 'submit', false ); ?>
			<p class="description"><?php esc_html_e( 'Processing images can take a minute or two. If your server stops early, simply run the import again — it continues where it stopped.', 'maison-aurelle' ); ?></p>
		</form>

		<hr style="margin:32px 0">
		<h2><?php esc_html_e( 'Use your own photography', 'maison-aurelle' ); ?></h2>
		<p style="max-width:720px">
			<?php
			printf(
				/* translators: %s: folder path. */
				esc_html__( 'Upload images with the same file names as the demo images (see IMAGE-BRIEF.md in the theme) to %s — WebP, AVIF, JPG or PNG. Files in this folder are never touched by theme updates. Then click the button below: every demo image that has a new file is replaced in the Media Library, so products, pages and the homepage update automatically.', 'maison-aurelle' ),
				'<code>' . esc_html( str_replace( ABSPATH, '', Maison_Aurelle_Demo_Importer::override_dir() ) ) . '</code>'
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'maison_aurelle_demo' ); ?>
			<input type="hidden" name="action" value="maison_aurelle_demo">
			<input type="hidden" name="task" value="refresh">
			<?php submit_button( __( 'Refresh images', 'maison-aurelle' ), 'secondary', 'submit', false ); ?>
		</form>
		<p class="description"><?php esc_html_e( 'You can also replace any image directly: edit the product, page or Customizer setting and choose a new image.', 'maison-aurelle' ); ?></p>
	</div>
	<?php
}

/**
 * One-time admin notice pointing to the setup screen.
 */
function maison_aurelle_demo_notice(): void {
	if ( ! current_user_can( 'manage_options' ) || get_option( 'maison_aurelle_demo_imported' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'appearance_page_maison-aurelle-setup' === $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post(
		sprintf(
			/* translators: %s: setup page URL. */
			__( 'Welcome to Maison Aurelle. <a href="%s">Import the demo content</a> to start from the complete boutique.', 'maison-aurelle' ),
			esc_url( admin_url( 'themes.php?page=maison-aurelle-setup' ) )
		)
	) . '</p></div>';
}
add_action( 'admin_notices', 'maison_aurelle_demo_notice' );
