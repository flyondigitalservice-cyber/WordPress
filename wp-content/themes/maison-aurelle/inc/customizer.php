<?php
/**
 * Customizer: brand colours, announcement bar, homepage sections, footer and socials.
 *
 * All settings are theme mods, so they belong to the site, not the theme files:
 * updating the theme never overwrites them.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values for every theme mod used by the theme.
 *
 * @return array<string,mixed>
 */
function maison_aurelle_defaults(): array {
	static $defaults = null;
	if ( null !== $defaults ) {
		return $defaults;
	}

	$defaults = array(
		// Brand colours.
		'color_background'    => '#f7f3ec',
		'color_surface'       => '#efe8dc',
		'color_text'          => '#1f1d1b',
		'color_accent'        => '#a8895a',
		'color_dark'          => '#191817',

		// Announcement bar.
		'announcement_enable' => true,
		'announcement_text'   => __( 'Complimentary insured delivery and returns | Every piece arrives in the Aurelle coffret | Book a private appointment at the Paris atelier', 'maison-aurelle' ),
		'announcement_url'    => '',

		// Header.
		'header_transparent'  => true,
		'header_cta_label'    => __( 'Book an appointment', 'maison-aurelle' ),
		'header_cta_url'      => '',
		'mega_image'          => 0,
		'mega_title'          => __( 'The Lumière Collection', 'maison-aurelle' ),
		'mega_url'            => '',

		// Hero.
		'hero_eyebrow'        => __( 'Autumn — Winter 2026', 'maison-aurelle' ),
		'hero_title'          => __( 'Jewels that hold the light', 'maison-aurelle' ),
		'hero_text'           => __( 'Lumière: diamonds set in the Paris atelier so finely that the metal all but disappears.', 'maison-aurelle' ),
		'hero_cta_label'      => __( 'Discover Lumière', 'maison-aurelle' ),
		'hero_cta_url'        => '',
		'hero_cta2_label'     => __( 'Shop engagement', 'maison-aurelle' ),
		'hero_cta2_url'       => '',
		'hero_image'          => 0,
		'hero_image_mobile'   => 0,

		// Brand statement.
		'statement_enable'    => true,
		'statement_eyebrow'   => __( 'Maison Aurelle, Paris — since 1994', 'maison-aurelle' ),
		'statement_text'      => __( 'We make fewer jewels, more slowly. Each one is drawn by hand, set by a single artisan and finished until the light does the rest.', 'maison-aurelle' ),
		'statement_link'      => __( 'Our story', 'maison-aurelle' ),
		'statement_url'       => '',

		// Featured collections (three cards).
		'collections_enable'  => true,
		'collections_title'   => __( 'The collections', 'maison-aurelle' ),
		'collection_1_title'  => __( 'Lumière', 'maison-aurelle' ),
		'collection_1_text'   => __( 'Diamonds, weightless', 'maison-aurelle' ),
		'collection_1_url'    => '',
		'collection_1_image'  => 0,
		'collection_2_title'  => __( 'Sillage', 'maison-aurelle' ),
		'collection_2_text'   => __( 'Gold that moves like silk', 'maison-aurelle' ),
		'collection_2_url'    => '',
		'collection_2_image'  => 0,
		'collection_3_title'  => __( 'Aube', 'maison-aurelle' ),
		'collection_3_text'   => __( 'For the bride, and after', 'maison-aurelle' ),
		'collection_3_url'    => '',
		'collection_3_image'  => 0,

		// Product rows.
		'bestsellers_enable'  => true,
		'bestsellers_title'   => __( 'Most desired', 'maison-aurelle' ),
		'bestsellers_count'   => 8,
		'new_enable'          => true,
		'new_title'           => __( 'New arrivals', 'maison-aurelle' ),
		'new_text'            => __( 'The latest pieces from the atelier bench, released in small numbers.', 'maison-aurelle' ),
		'new_image'           => 0,
		'categories_enable'   => true,
		'categories_title'    => __( 'Shop by category', 'maison-aurelle' ),

		// Editorial lifestyle.
		'editorial_enable'    => true,
		'editorial_eyebrow'   => __( 'The edit', 'maison-aurelle' ),
		'editorial_title'     => __( 'Worn close, worn often', 'maison-aurelle' ),
		'editorial_text'      => __( 'Fine jewellery was never meant for the safe. Layer Sillage chains with a single Lumière drop and wear them from morning to midnight.', 'maison-aurelle' ),
		'editorial_cta_label' => __( 'Shop necklaces', 'maison-aurelle' ),
		'editorial_cta_url'   => '',
		'editorial_image_1'   => 0,
		'editorial_image_2'   => 0,

		// Craftsmanship.
		'craft_enable'        => true,
		'craft_eyebrow'       => __( 'Savoir-faire', 'maison-aurelle' ),
		'craft_title'         => __( 'One jewel, one pair of hands', 'maison-aurelle' ),
		'craft_text'          => __( 'Every Maison Aurelle piece is drawn, carved, cast and set in our atelier by a single master jeweller, who signs the inside of the shank when the work is done.', 'maison-aurelle' ),
		'craft_stat_1'        => __( '120|hours to set a rivière', 'maison-aurelle' ),
		'craft_stat_2'        => __( '100%|recycled gold and platinum', 'maison-aurelle' ),
		'craft_stat_3'        => __( '32|years at the bench', 'maison-aurelle' ),
		'craft_cta_label'     => __( 'Inside the atelier', 'maison-aurelle' ),
		'craft_cta_url'       => '',
		'craft_image'         => 0,

		// Signature collection.
		'signature_enable'    => true,
		'signature_eyebrow'   => __( 'Signature collection', 'maison-aurelle' ),
		'signature_title'     => __( 'Lumière', 'maison-aurelle' ),
		'signature_text'      => __( 'A claw drawn to a single point, a gallery cut away beneath the stone: Lumière lets the diamond float, and lets the light in from every side.', 'maison-aurelle' ),
		'signature_term'      => 'lumiere',
		'signature_cta_label' => __( 'Explore the collection', 'maison-aurelle' ),
		'signature_image'     => 0,

		// Gifting.
		'gifting_enable'      => true,
		'gifting_eyebrow'     => __( 'The art of gifting', 'maison-aurelle' ),
		'gifting_title'       => __( 'Given once, kept forever', 'maison-aurelle' ),
		'gifting_text'        => __( 'Every order is wrapped by hand in our ivory coffret with a handwritten card, and can be exchanged for 60 days.', 'maison-aurelle' ),
		'gifting_tiers'       => '1000,2500,5000',
		'gifting_image'       => 0,

		// Testimonials.
		'testimonials_enable' => true,
		'testimonials_title'  => __( 'In their words', 'maison-aurelle' ),
		'testimonial_1'       => __( 'The ring is even finer in person. The fitting at the atelier felt like being let in on a secret.|Camille R., Paris', 'maison-aurelle' ),
		'testimonial_2'       => __( 'I wear my Sillage chain every single day. It has the weight of something that will outlive me.|Amara O., London', 'maison-aurelle' ),
		'testimonial_3'       => __( 'From the first sketch to the coffret, the whole team made our engagement feel personal.|Julien & Théo, Lyon', 'maison-aurelle' ),

		// Gallery.
		'gallery_enable'      => true,
		'gallery_title'       => __( 'Aurelle, worn', 'maison-aurelle' ),
		'gallery_handle'      => '@maisonaurelle',
		'gallery_url'         => '',

		// Newsletter.
		'newsletter_enable'   => true,
		'newsletter_title'    => __( 'Letters from the atelier', 'maison-aurelle' ),
		'newsletter_text'     => __( 'New collections, private previews and stories from the bench — a few times a season, never more.', 'maison-aurelle' ),
		'newsletter_shortcode' => '',

		// Footer & social.
		'footer_about'        => __( 'Maison Aurelle is a Paris jewellery house creating fine jewellery in recycled gold, platinum and responsibly sourced diamonds since 1994.', 'maison-aurelle' ),
		'footer_address'      => __( 'Atelier & Salon — 14 rue des Orfèvres, 75001 Paris', 'maison-aurelle' ),
		'footer_phone'        => '+33 1 00 00 00 00',
		'footer_email'        => 'concierge@example.com',
		'footer_copyright'    => '',
		'social_instagram'    => '',
		'social_pinterest'    => '',
		'social_facebook'     => '',
		'social_youtube'      => '',

		// Product page.
		'product_delivery'    => __( 'Complimentary insured delivery in 2–4 working days. Made-to-order and resized pieces ship within 3–4 weeks.', 'maison-aurelle' ),
		'product_returns'     => __( 'Return or exchange unworn pieces within 30 days. Engraved and made-to-order pieces are final sale.', 'maison-aurelle' ),
		'product_care'        => __( 'Every piece comes with a certificate of authenticity, a lifetime complimentary clean and a two-year guarantee.', 'maison-aurelle' ),
		'sticky_atc'          => true,
	);

	return $defaults;
}

/**
 * Read a theme mod with the theme default as fallback.
 *
 * @param string $key Mod key.
 * @return mixed
 */
function maison_aurelle_mod( string $key ) {
	$defaults = maison_aurelle_defaults();
	return get_theme_mod( $key, $defaults[ $key ] ?? '' );
}

/**
 * Sanitize a checkbox.
 *
 * @param mixed $value Raw value.
 */
function maison_aurelle_sanitize_checkbox( $value ): bool {
	return (bool) $value;
}

/**
 * Register Customizer panels, sections and settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function maison_aurelle_customize_register( WP_Customize_Manager $wp_customize ): void {
	$defaults = maison_aurelle_defaults();

	$add = static function ( string $id, string $section, string $label, string $type = 'text', array $extra = array() ) use ( $wp_customize, $defaults ): void {
		$sanitize = match ( $type ) {
			'checkbox' => 'maison_aurelle_sanitize_checkbox',
			'textarea' => 'sanitize_textarea_field',
			'url'      => 'esc_url_raw',
			'email'    => 'sanitize_email',
			'number'   => 'absint',
			'color'    => 'sanitize_hex_color',
			'image'    => 'absint',
			default    => 'sanitize_text_field',
		};

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ] ?? '',
				'sanitize_callback' => $extra['sanitize'] ?? $sanitize,
				'transport'         => 'refresh',
			)
		);

		$args = array(
			'label'       => $label,
			'section'     => $section,
			'description' => $extra['description'] ?? '',
		);

		if ( 'color' === $type ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, $args ) );
		} elseif ( 'image' === $type ) {
			$args['mime_type'] = 'image';
			$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, $args ) );
		} else {
			$args['type'] = $type;
			if ( isset( $extra['choices'] ) ) {
				$args['choices'] = $extra['choices'];
			}
			$wp_customize->add_control( $id, $args );
		}
	};

	// Brand colours live in the core Colours section.
	$add( 'color_background', 'colors', __( 'Background (ivory)', 'maison-aurelle' ), 'color' );
	$add( 'color_surface', 'colors', __( 'Surface (parchment)', 'maison-aurelle' ), 'color' );
	$add( 'color_text', 'colors', __( 'Text (charcoal)', 'maison-aurelle' ), 'color' );
	$add( 'color_accent', 'colors', __( 'Accent (champagne gold)', 'maison-aurelle' ), 'color' );
	$add( 'color_dark', 'colors', __( 'Dark sections', 'maison-aurelle' ), 'color' );

	$wp_customize->add_panel(
		'maison_aurelle',
		array(
			'title'    => __( 'Maison Aurelle', 'maison-aurelle' ),
			'priority' => 30,
		)
	);

	$sections = array(
		'ma_header'       => __( 'Header & announcement', 'maison-aurelle' ),
		'ma_hero'         => __( 'Homepage: Hero', 'maison-aurelle' ),
		'ma_statement'    => __( 'Homepage: Brand statement', 'maison-aurelle' ),
		'ma_collections'  => __( 'Homepage: Collections', 'maison-aurelle' ),
		'ma_products'     => __( 'Homepage: Product rows', 'maison-aurelle' ),
		'ma_editorial'    => __( 'Homepage: Editorial', 'maison-aurelle' ),
		'ma_craft'        => __( 'Homepage: Craftsmanship', 'maison-aurelle' ),
		'ma_signature'    => __( 'Homepage: Signature collection', 'maison-aurelle' ),
		'ma_gifting'      => __( 'Homepage: Gifting', 'maison-aurelle' ),
		'ma_testimonials' => __( 'Homepage: Testimonials', 'maison-aurelle' ),
		'ma_gallery'      => __( 'Homepage: Gallery & newsletter', 'maison-aurelle' ),
		'ma_product'      => __( 'Product pages', 'maison-aurelle' ),
		'ma_footer'       => __( 'Footer & social', 'maison-aurelle' ),
	);
	$priority = 10;
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			$id,
			array(
				'title'    => $title,
				'panel'    => 'maison_aurelle',
				'priority' => $priority,
			)
		);
		$priority += 5;
	}

	$url_hint = array( 'description' => __( 'Leave empty to use the automatic link.', 'maison-aurelle' ) );

	// Header.
	$add( 'announcement_enable', 'ma_header', __( 'Show announcement bar', 'maison-aurelle' ), 'checkbox' );
	$add( 'announcement_text', 'ma_header', __( 'Announcement messages', 'maison-aurelle' ), 'textarea', array( 'description' => __( 'Separate rotating messages with a | character.', 'maison-aurelle' ) ) );
	$add( 'announcement_url', 'ma_header', __( 'Announcement link', 'maison-aurelle' ), 'url' );
	$add( 'header_transparent', 'ma_header', __( 'Transparent header over the homepage hero', 'maison-aurelle' ), 'checkbox' );
	$add( 'header_cta_label', 'ma_header', __( 'Appointment link label', 'maison-aurelle' ) );
	$add( 'header_cta_url', 'ma_header', __( 'Appointment link URL', 'maison-aurelle' ), 'url', $url_hint );
	$add( 'mega_image', 'ma_header', __( 'Mega menu feature image', 'maison-aurelle' ), 'image' );
	$add( 'mega_title', 'ma_header', __( 'Mega menu feature title', 'maison-aurelle' ) );
	$add( 'mega_url', 'ma_header', __( 'Mega menu feature link', 'maison-aurelle' ), 'url', $url_hint );

	// Hero.
	$add( 'hero_eyebrow', 'ma_hero', __( 'Eyebrow', 'maison-aurelle' ) );
	$add( 'hero_title', 'ma_hero', __( 'Heading', 'maison-aurelle' ) );
	$add( 'hero_text', 'ma_hero', __( 'Text', 'maison-aurelle' ), 'textarea' );
	$add( 'hero_cta_label', 'ma_hero', __( 'Primary button label', 'maison-aurelle' ) );
	$add( 'hero_cta_url', 'ma_hero', __( 'Primary button URL', 'maison-aurelle' ), 'url', $url_hint );
	$add( 'hero_cta2_label', 'ma_hero', __( 'Secondary link label', 'maison-aurelle' ) );
	$add( 'hero_cta2_url', 'ma_hero', __( 'Secondary link URL', 'maison-aurelle' ), 'url', $url_hint );
	$add( 'hero_image', 'ma_hero', __( 'Hero image (landscape, 2400×1350)', 'maison-aurelle' ), 'image' );
	$add( 'hero_image_mobile', 'ma_hero', __( 'Hero image for phones (portrait, 1080×1440)', 'maison-aurelle' ), 'image' );

	// Statement.
	$add( 'statement_enable', 'ma_statement', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'statement_eyebrow', 'ma_statement', __( 'Eyebrow', 'maison-aurelle' ) );
	$add( 'statement_text', 'ma_statement', __( 'Statement', 'maison-aurelle' ), 'textarea' );
	$add( 'statement_link', 'ma_statement', __( 'Link label', 'maison-aurelle' ) );
	$add( 'statement_url', 'ma_statement', __( 'Link URL', 'maison-aurelle' ), 'url', $url_hint );

	// Collections.
	$add( 'collections_enable', 'ma_collections', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'collections_title', 'ma_collections', __( 'Section heading', 'maison-aurelle' ) );
	for ( $i = 1; $i <= 3; $i++ ) {
		/* translators: %d: card number. */
		$n = sprintf( __( 'Card %d', 'maison-aurelle' ), $i );
		$add( "collection_{$i}_title", 'ma_collections', $n . ' — ' . __( 'title', 'maison-aurelle' ) );
		$add( "collection_{$i}_text", 'ma_collections', $n . ' — ' . __( 'caption', 'maison-aurelle' ) );
		$add( "collection_{$i}_url", 'ma_collections', $n . ' — ' . __( 'link', 'maison-aurelle' ), 'url', $url_hint );
		$add( "collection_{$i}_image", 'ma_collections', $n . ' — ' . __( 'image (1200×1500)', 'maison-aurelle' ), 'image' );
	}

	// Product rows.
	$add( 'bestsellers_enable', 'ma_products', __( 'Show best sellers', 'maison-aurelle' ), 'checkbox' );
	$add( 'bestsellers_title', 'ma_products', __( 'Best sellers heading', 'maison-aurelle' ) );
	$add( 'bestsellers_count', 'ma_products', __( 'Number of best sellers', 'maison-aurelle' ), 'number' );
	$add( 'new_enable', 'ma_products', __( 'Show new arrivals', 'maison-aurelle' ), 'checkbox' );
	$add( 'new_title', 'ma_products', __( 'New arrivals heading', 'maison-aurelle' ) );
	$add( 'new_text', 'ma_products', __( 'New arrivals text', 'maison-aurelle' ), 'textarea' );
	$add( 'new_image', 'ma_products', __( 'New arrivals image (1200×1500)', 'maison-aurelle' ), 'image' );
	$add( 'categories_enable', 'ma_products', __( 'Show shop by category', 'maison-aurelle' ), 'checkbox' );
	$add( 'categories_title', 'ma_products', __( 'Shop by category heading', 'maison-aurelle' ) );

	// Editorial.
	$add( 'editorial_enable', 'ma_editorial', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'editorial_eyebrow', 'ma_editorial', __( 'Eyebrow', 'maison-aurelle' ) );
	$add( 'editorial_title', 'ma_editorial', __( 'Heading', 'maison-aurelle' ) );
	$add( 'editorial_text', 'ma_editorial', __( 'Text', 'maison-aurelle' ), 'textarea' );
	$add( 'editorial_cta_label', 'ma_editorial', __( 'Link label', 'maison-aurelle' ) );
	$add( 'editorial_cta_url', 'ma_editorial', __( 'Link URL', 'maison-aurelle' ), 'url', $url_hint );
	$add( 'editorial_image_1', 'ma_editorial', __( 'Large image (1200×1500)', 'maison-aurelle' ), 'image' );
	$add( 'editorial_image_2', 'ma_editorial', __( 'Small image (800×1000)', 'maison-aurelle' ), 'image' );

	// Craft.
	$add( 'craft_enable', 'ma_craft', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'craft_eyebrow', 'ma_craft', __( 'Eyebrow', 'maison-aurelle' ) );
	$add( 'craft_title', 'ma_craft', __( 'Heading', 'maison-aurelle' ) );
	$add( 'craft_text', 'ma_craft', __( 'Text', 'maison-aurelle' ), 'textarea' );
	for ( $i = 1; $i <= 3; $i++ ) {
		/* translators: %d: figure number. */
		$add( "craft_stat_{$i}", 'ma_craft', sprintf( __( 'Key figure %d (number|label)', 'maison-aurelle' ), $i ) );
	}
	$add( 'craft_cta_label', 'ma_craft', __( 'Link label', 'maison-aurelle' ) );
	$add( 'craft_cta_url', 'ma_craft', __( 'Link URL', 'maison-aurelle' ), 'url', $url_hint );
	$add( 'craft_image', 'ma_craft', __( 'Image (1200×1500)', 'maison-aurelle' ), 'image' );

	// Signature.
	$add( 'signature_enable', 'ma_signature', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'signature_eyebrow', 'ma_signature', __( 'Eyebrow', 'maison-aurelle' ) );
	$add( 'signature_title', 'ma_signature', __( 'Heading', 'maison-aurelle' ) );
	$add( 'signature_text', 'ma_signature', __( 'Text', 'maison-aurelle' ), 'textarea' );
	$add( 'signature_term', 'ma_signature', __( 'Collection slug', 'maison-aurelle' ), 'text', array( 'sanitize' => 'sanitize_title', 'description' => __( 'Slug of a "Collection" attribute term, product category or product tag.', 'maison-aurelle' ) ) );
	$add( 'signature_cta_label', 'ma_signature', __( 'Link label', 'maison-aurelle' ) );
	$add( 'signature_image', 'ma_signature', __( 'Image (1600×1067)', 'maison-aurelle' ), 'image' );

	// Gifting.
	$add( 'gifting_enable', 'ma_gifting', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'gifting_eyebrow', 'ma_gifting', __( 'Eyebrow', 'maison-aurelle' ) );
	$add( 'gifting_title', 'ma_gifting', __( 'Heading', 'maison-aurelle' ) );
	$add( 'gifting_text', 'ma_gifting', __( 'Text', 'maison-aurelle' ), 'textarea' );
	$add( 'gifting_tiers', 'ma_gifting', __( 'Gift price ceilings', 'maison-aurelle' ), 'text', array( 'description' => __( 'Comma separated, e.g. 1000,2500,5000', 'maison-aurelle' ) ) );
	$add( 'gifting_image', 'ma_gifting', __( 'Image (1600×1067)', 'maison-aurelle' ), 'image' );

	// Testimonials.
	$add( 'testimonials_enable', 'ma_testimonials', __( 'Show section', 'maison-aurelle' ), 'checkbox' );
	$add( 'testimonials_title', 'ma_testimonials', __( 'Heading', 'maison-aurelle' ) );
	for ( $i = 1; $i <= 3; $i++ ) {
		/* translators: %d: testimonial number. */
		$add( "testimonial_{$i}", 'ma_testimonials', sprintf( __( 'Testimonial %d (quote|name)', 'maison-aurelle' ), $i ), 'textarea' );
	}

	// Gallery & newsletter.
	$add( 'gallery_enable', 'ma_gallery', __( 'Show gallery', 'maison-aurelle' ), 'checkbox' );
	$add( 'gallery_title', 'ma_gallery', __( 'Gallery heading', 'maison-aurelle' ) );
	$add( 'gallery_handle', 'ma_gallery', __( 'Social handle', 'maison-aurelle' ) );
	$add( 'gallery_url', 'ma_gallery', __( 'Social profile URL', 'maison-aurelle' ), 'url' );
	for ( $i = 1; $i <= 6; $i++ ) {
		/* translators: %d: image number. */
		$add( "gallery_image_{$i}", 'ma_gallery', sprintf( __( 'Gallery image %d (800×800)', 'maison-aurelle' ), $i ), 'image' );
	}
	$add( 'newsletter_enable', 'ma_gallery', __( 'Show newsletter', 'maison-aurelle' ), 'checkbox' );
	$add( 'newsletter_title', 'ma_gallery', __( 'Newsletter heading', 'maison-aurelle' ) );
	$add( 'newsletter_text', 'ma_gallery', __( 'Newsletter text', 'maison-aurelle' ), 'textarea' );
	$add( 'newsletter_shortcode', 'ma_gallery', __( 'Newsletter form shortcode (optional)', 'maison-aurelle' ), 'text', array( 'sanitize' => 'wp_kses_post', 'description' => __( 'Paste a Mailchimp, Klaviyo or MailPoet shortcode to replace the built-in form, which saves subscribers under Subscribers in the dashboard.', 'maison-aurelle' ) ) );

	// Product page.
	$add( 'product_delivery', 'ma_product', __( 'Delivery information', 'maison-aurelle' ), 'textarea' );
	$add( 'product_returns', 'ma_product', __( 'Returns information', 'maison-aurelle' ), 'textarea' );
	$add( 'product_care', 'ma_product', __( 'Care & guarantee', 'maison-aurelle' ), 'textarea' );
	$add( 'sticky_atc', 'ma_product', __( 'Sticky add-to-bag bar on phones', 'maison-aurelle' ), 'checkbox' );

	// Footer.
	$add( 'footer_about', 'ma_footer', __( 'About text', 'maison-aurelle' ), 'textarea' );
	$add( 'footer_address', 'ma_footer', __( 'Address', 'maison-aurelle' ) );
	$add( 'footer_phone', 'ma_footer', __( 'Phone', 'maison-aurelle' ) );
	$add( 'footer_email', 'ma_footer', __( 'Email', 'maison-aurelle' ), 'email' );
	$add( 'footer_copyright', 'ma_footer', __( 'Copyright line', 'maison-aurelle' ), 'text', array( 'description' => __( 'Leave empty for the automatic line.', 'maison-aurelle' ) ) );
	foreach ( array( 'instagram', 'pinterest', 'facebook', 'youtube' ) as $network ) {
		$add( "social_{$network}", 'ma_footer', ucfirst( $network ) . ' URL', 'url' );
	}
}
add_action( 'customize_register', 'maison_aurelle_customize_register' );

/**
 * Print brand colour overrides as CSS custom properties.
 */
function maison_aurelle_color_css(): string {
	$map = array(
		'color_background' => '--ma-ivory',
		'color_surface'    => '--ma-parchment',
		'color_text'       => '--ma-ink',
		'color_accent'     => '--ma-gold',
		'color_dark'       => '--ma-night',
	);
	$defaults = maison_aurelle_defaults();
	$rules    = array();
	foreach ( $map as $mod => $var ) {
		$value = sanitize_hex_color( (string) get_theme_mod( $mod, $defaults[ $mod ] ) );
		if ( $value && strtolower( $value ) !== strtolower( $defaults[ $mod ] ) ) {
			$rules[] = $var . ':' . $value;
		}
	}
	return $rules ? ':root{' . implode( ';', $rules ) . '}' : '';
}
