<?php
/**
 * Brand facts used by the SEO tags, the JSON-LD, llms.txt and the MCP tools.
 *
 * Everything here mirrors what oneloveenergy.com already says on its pages,
 * so structured data never claims more than visitors can see. Override any of
 * it with the `olsa_config` filter.
 *
 * @package OneLove_SEO_Agent
 */

defined( 'ABSPATH' ) || exit;

class OLSA_Config {

	/**
	 * Cached config.
	 *
	 * @var array|null
	 */
	private static $config = null;

	/**
	 * Full config.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null !== self::$config ) {
			return self::$config;
		}

		$config = array(
			'brand'       => 'One Love',
			'name'        => 'One Love Energy',
			'legal_name'  => 'JSV Food & Beverages (OPC) Pvt. Ltd.',
			'tagline'     => 'Sip of Unity',
			'founded'     => '2025',
			'summary'     => 'One Love is an Indian energy drink brand from Mumbai. Two flavours, Coffee Buzz (roasted coffee) and Blue Mint (cool mint), come in 250 ml slim cans with caffeine, taurine and L-theanine, at Rs 89 a can or Rs 450 for a 6-can pack. Sold on oneloveenergy.com and stocked on quick-commerce apps and marketplaces in India.',
			'logo'        => get_template_directory_uri() . '/assets/img/logo.png',
			'image'       => get_template_directory_uri() . '/assets/img/hero-can.png',
			'currency'    => 'INR',
			'contact'     => array(
				'telephone'   => '+91 90823 36907',
				'whatsapp'    => 'https://wa.me/919082336907',
				'email'       => 'hello@oneloveenergy.in',
				'street'      => 'Andheri',
				'locality'    => 'Mumbai',
				'region'      => 'Maharashtra',
				'postal_code' => '400058',
				'country'     => 'IN',
				'contact_url' => home_url( '/contact/' ),
			),
			'shipping'    => 'Pan-India delivery; free shipping on orders above Rs 499. Orders dispatch within 24 hours.',
			'safety'      => 'Not recommended for children, pregnant or breastfeeding women, or persons sensitive to caffeine. Consume responsibly.',
			// Social profiles for Organization.sameAs. Add real profile URLs only.
			'same_as'     => array(),

			// Where else the cans are sold (links used on the homepage).
			'retailers'   => array(
				array( 'Blinkit', 'https://blinkit.com/s/?q=one+love+energy', '10-minute delivery in Mumbai, Pune and NCR' ),
				array( 'Zepto', 'https://www.zeptonow.com/search?q=one+love+energy', '10-minute delivery from metro dark stores' ),
				array( 'Swiggy Instamart', 'https://www.swiggy.com/instamart', 'Quick commerce' ),
				array( 'Amazon', 'https://www.amazon.in/s?k=one+love+energy+drink', 'Pan-India shipping' ),
				array( 'Flipkart', 'https://www.flipkart.com/search?q=one+love+energy', 'National shipping' ),
				array( 'BigBasket', 'https://www.bigbasket.com/ps/?q=one%20love%20energy', 'BB Now grocery delivery' ),
			),

			// Homepage FAQ, word for word as shown on the page (FAQPage schema must match visible text).
			'faq'         => array(
				array( 'How much caffeine is in one can?', '75 mg per 150 ml in a standard 250 ml can — a balanced lift, closer to a premium cup of freshly brewed coffee than a harsh triple espresso shot.' ),
				array( 'What is the difference between Coffee Buzz and Blue Mint?', 'Both share the exact same functional core (75 mg caffeine, 400 mg taurine, L-theanine). Coffee Buzz is dark, rich, and roasted; Blue Mint is crisp, sparkling, and icy cool.' ),
				array( 'Can I get it delivered in 10 minutes?', 'Yes — in Mumbai, Pune, Bengaluru, Delhi-NCR and Hyderabad we are stocked on Blinkit, Zepto, and Swiggy Instamart. Amazon Prime covers the rest of India in 24–48 hours.' ),
				array( 'Who should avoid high caffeine beverages?', 'Not recommended for children, pregnant or nursing women, or individuals sensitive to caffeine. Please consume responsibly as part of a balanced diet.' ),
				array( 'Can I stock One Love in my gym or café?', 'Yes. Contact our trade desk via WhatsApp at +91 90823 36907 with your business name and expected monthly volume, and our distribution manager will share the commercial rate card.' ),
			),

			/*
			 * Titles (50-60 characters) and meta descriptions (up to 160) for key URLs.
			 * Keys: "front", "shop", a page slug, or "product:<slug>". %price% becomes the live price.
			 */
			'meta'        => array(
				'front'                                     => array(
					'title' => 'One Love Energy Drink – Coffee Buzz & Blue Mint | India',
					'desc'  => 'One Love is an Indian energy drink with caffeine, taurine and L-theanine. Coffee Buzz and Blue Mint in 250 ml cans, ₹89 each. Order online or on Blinkit.',
				),
				'shop'                                      => array(
					'title' => 'Buy Energy Drinks Online – Cans & 6-Packs | One Love',
					'desc'  => 'Shop One Love energy drinks: Coffee Buzz and Blue Mint 250 ml cans at ₹89, or 6-can packs at ₹450 (₹75 a can). Pan-India delivery, free above ₹499.',
				),
				'about'                                     => array(
					'title' => 'About One Love – An Indian Energy Drink from Mumbai',
					'desc'  => 'The story behind One Love: a Mumbai-made energy drink with a balanced lift and no sugar crash. Meet the brand, the principles and the two flavours.',
				),
				'contact'                                   => array(
					'title' => 'Contact One Love – Orders, Wholesale & Distribution',
					'desc'  => 'Questions about an order, or want to stock One Love in your shop, gym or café? Call or WhatsApp +91 90823 36907, or send us a message.',
				),
				'product:coffee-buzz'                       => array(
					'title' => 'Coffee Buzz – Coffee Energy Drink 250 ml, %price% | One Love',
					'desc'  => 'Coffee Buzz is a roasted coffee energy drink with caffeine, taurine and L-theanine for a smooth lift without the jitters. 250 ml can, %price%. Delivered pan-India.',
				),
				'product:blue-mint-cool-mint-energy-drink'  => array(
					'title' => 'Blue Mint – Cool Mint Energy Drink 250 ml, %price% | One Love',
					'desc'  => 'Blue Mint is an icy cool mint energy drink with caffeine, taurine and L-theanine. Crisp, sparkling and refreshing. 250 ml can, %price%. Delivered pan-India.',
				),
				'product:coffee-buzz-6-unit-party-pack'     => array(
					'title' => 'Coffee Buzz Energy Drink 6-Pack (6 × 250 ml) | One Love',
					'desc'  => 'Six 250 ml cans of Coffee Buzz coffee energy drink for %price% (₹75 a can). Stock the fridge for work weeks, game nights and road trips. Free shipping over ₹499.',
				),
				'product:blue-mint-cool-mint-energy-drink-6-unit-pack' => array(
					'title' => 'Blue Mint Energy Drink 6-Pack (6 × 250 ml) | One Love',
					'desc'  => 'Six 250 ml cans of Blue Mint cool mint energy drink for %price% (₹75 a can). Ice-cold refreshment for the gym, studio or road trip. Free shipping over ₹499.',
				),
			),
		);

		/**
		 * Filter the brand facts.
		 *
		 * @param array $config Config.
		 */
		self::$config = apply_filters( 'olsa_config', $config );
		return self::$config;
	}

	/**
	 * Postal address as a single line.
	 *
	 * @return string
	 */
	public static function address_line() {
		$c = self::get()['contact'];
		return $c['street'] . ', ' . $c['locality'] . ', ' . $c['region'] . ' ' . $c['postal_code'] . ', India';
	}

	/**
	 * Plain-text price for a product ("Rs 89"), or ''.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function price_text( $product ) {
		if ( ! $product || '' === $product->get_price() ) {
			return '';
		}
		$price = (float) wc_get_price_to_display( $product );
		$dec   = ( floor( $price ) == $price ) ? 0 : 2; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
		return '₹' . number_format( $price, $dec );
	}

	/**
	 * Published products, menu order.
	 *
	 * @return WC_Product[]
	 */
	public static function products() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}
		return wc_get_products(
			array(
				'status'     => 'publish',
				'limit'      => 50,
				'orderby'    => 'menu_order',
				'order'      => 'ASC',
				'visibility' => 'visible',
			)
		);
	}
}
