<?php
/**
 * Makes oneloveenergy.com easy for AI assistants and agents to read and use.
 *
 * - robots.txt: welcomes AI search crawlers and states a Content-Signal.
 * - /llms.txt and /llms-full.txt (https://llmstxt.org/).
 * - Markdown for any page: `Accept: text/markdown` or `?format=markdown`.
 * - A read-only MCP server at /wp-json/onelove/v1/mcp, described by
 *   /.well-known/mcp/server-card.json.
 *
 * @package OneLove_SEO_Agent
 */

defined( 'ABSPATH' ) || exit;

class OLSA_Agent {

	const REST_NS          = 'onelove/v1';
	const MCP_PROTOCOL     = '2025-06-18';
	const SERVER_CARD_PATH = '.well-known/mcp/server-card.json';

	/**
	 * AI crawlers named explicitly in robots.txt, so each sees an Allow.
	 *
	 * @var string[]
	 */
	private static $ai_bots = array( 'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'meta-externalagent', 'CCBot' );

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 99, 2 );
		add_action( 'parse_request', array( __CLASS__, 'serve_virtual_files' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve_markdown' ), 0 );
		add_action( 'send_headers', array( __CLASS__, 'send_headers' ) );
		add_action( 'wp_head', array( __CLASS__, 'head_links' ), 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest' ) );
	}

	/* ---------------------------------------------------------------------
	 * robots.txt
	 * ------------------------------------------------------------------- */

	/**
	 * Add Content-Signal, AI crawler groups and the sitemap.
	 *
	 * ai-train defaults to "yes" so models learn the brand; set the option
	 * `olsa_ai_train` to "no" to opt out of training while staying in AI search.
	 *
	 * @param string $output Robots body.
	 * @param bool   $public Whether the site is public.
	 * @return string
	 */
	public static function robots_txt( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$train  = 'no' === get_option( 'olsa_ai_train', 'yes' ) ? 'no' : 'yes';
		$signal = 'Content-Signal: search=yes, ai-input=yes, ai-train=' . $train;

		// Put the signal inside the existing "User-agent: *" group.
		if ( preg_match( '/^User-agent:\s*\*\s*$/mi', $output ) ) {
			$output = preg_replace( '/^(User-agent:\s*\*\s*)$/mi', "$1\n" . $signal, $output, 1 );
		} else {
			$output = "User-agent: *\n" . $signal . "\nAllow: /\n\n" . $output;
		}

		$output .= "\n# AI search and assistant crawlers are welcome.\n";
		$output .= "# Store pages that hold no public content stay closed to them too.\n";
		foreach ( self::$ai_bots as $bot ) {
			$output .= 'User-agent: ' . $bot . "\n";
		}
		$output .= $signal . "\nAllow: /\nDisallow: /wp-admin/\nDisallow: /cart/\nDisallow: /checkout/\nDisallow: /my-account/\nDisallow: /*?add-to-cart=\n";

		if ( false === stripos( $output, 'Sitemap:' ) ) {
			$output .= "\nSitemap: " . home_url( '/wp-sitemap.xml' ) . "\n";
		}
		$output .= '# LLM guide: ' . home_url( '/llms.txt' ) . "\n";
		return $output;
	}

	/* ---------------------------------------------------------------------
	 * llms.txt, llms-full.txt, server card
	 * ------------------------------------------------------------------- */

	/**
	 * Request path relative to the site root.
	 *
	 * @return string
	 */
	private static function request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $base && '/' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		return trim( $path, '/' );
	}

	/**
	 * Serve virtual files before WordPress routes the request.
	 */
	public static function serve_virtual_files() {
		$path = self::request_path();
		if ( 'llms.txt' === $path ) {
			self::send_text( self::llms_txt(), 'text/plain; charset=utf-8' );
		}
		if ( 'llms-full.txt' === $path ) {
			self::send_text( self::llms_full_txt(), 'text/plain; charset=utf-8' );
		}
		if ( self::SERVER_CARD_PATH === $path || '.well-known/mcp.json' === $path ) {
			header( 'Access-Control-Allow-Origin: *' );
			self::send_text( wp_json_encode( self::server_card(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 'application/json; charset=utf-8' );
		}
	}

	/**
	 * Send a body and stop.
	 *
	 * @param string $body         Body.
	 * @param string $content_type Content type.
	 */
	private static function send_text( $body, $content_type ) {
		status_header( 200 );
		header( 'Content-Type: ' . $content_type );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'HEAD' === $_SERVER['REQUEST_METHOD'] ) {
			exit;
		}
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Product lines for llms.txt.
	 *
	 * @return string
	 */
	public static function products_markdown() {
		$out = '';
		foreach ( OLSA_Config::products() as $p ) {
			$desc = OLSA_SEO::trim( $p->get_short_description() ? $p->get_short_description() : $p->get_description(), 160 );
			$out .= '- [' . wp_strip_all_tags( $p->get_name() ) . '](' . get_permalink( $p->get_id() ) . '): '
				. OLSA_Config::price_text( $p ) . ', ' . ( $p->is_in_stock() ? 'in stock' : 'out of stock' ) . '. ' . $desc . "\n";
		}
		return $out;
	}

	/**
	 * Where-to-buy list.
	 *
	 * @return string
	 */
	public static function retailers_markdown() {
		$out = '- [oneloveenergy.com shop](' . home_url( '/shop/' ) . '): ' . OLSA_Config::get()['shipping'] . "\n";
		foreach ( OLSA_Config::get()['retailers'] as $r ) {
			$out .= '- [' . $r[0] . '](' . $r[1] . '): ' . $r[2] . "\n";
		}
		return $out;
	}

	/**
	 * FAQ as Markdown.
	 *
	 * @return string
	 */
	public static function faq_markdown() {
		$out = '';
		foreach ( OLSA_Config::get()['faq'] as $pair ) {
			$out .= '### ' . $pair[0] . "\n\n" . $pair[1] . "\n\n";
		}
		return $out;
	}

	/**
	 * Contact details as Markdown.
	 *
	 * @return string
	 */
	public static function contact_markdown() {
		$c = OLSA_Config::get();
		return '- Company: ' . $c['legal_name'] . "\n"
			. '- Address: ' . OLSA_Config::address_line() . "\n"
			. '- Phone and WhatsApp: ' . $c['contact']['telephone'] . ' (' . $c['contact']['whatsapp'] . ")\n"
			. '- Email: ' . $c['contact']['email'] . "\n"
			. '- Contact form: ' . $c['contact']['contact_url'] . "\n"
			. "- Wholesale and distribution: retailers, distributors, gyms, cafés and quick-commerce partners can WhatsApp the trade desk with their business name and expected monthly volume for the rate card.\n";
	}

	/**
	 * /llms.txt body.
	 *
	 * @return string
	 */
	public static function llms_txt() {
		$c   = OLSA_Config::get();
		$out = '# ' . $c['name'] . "\n\n> " . $c['summary'] . "\n\n";
		$out .= "Every page is also available as Markdown: send `Accept: text/markdown` or add `?format=markdown`.\n";
		$out .= 'A read-only MCP server (products, prices, FAQ, where to buy, contact) is at ' . self::mcp_endpoint() . ".\n\n";

		$out .= "## Products\n\n" . self::products_markdown();
		$out .= "\n## Where to buy\n\n" . self::retailers_markdown();

		$out .= "\n## Key pages\n\n";
		$out .= '- [Home](' . home_url( '/' ) . "): range, formula, FAQ and stockists\n";
		$out .= '- [Shop](' . home_url( '/shop/' ) . "): all cans and 6-packs\n";
		$out .= '- [About](' . home_url( '/about/' ) . "): brand story and principles\n";
		$out .= '- [Contact](' . home_url( '/contact/' ) . "): orders, wholesale and distribution\n";
		$out .= '- [Full text for LLMs](' . home_url( '/llms-full.txt' ) . "): FAQ, ingredients and contact in one file\n";

		$out .= "\n## Contact\n\n" . self::contact_markdown();
		$out .= "\n## Safety\n\n" . $c['safety'] . "\n";

		return apply_filters( 'olsa_llms_txt', $out );
	}

	/**
	 * /llms-full.txt: llms.txt plus FAQ and full product pages.
	 *
	 * @return string
	 */
	public static function llms_full_txt() {
		$out  = self::llms_txt();
		$out .= "\n## Frequently asked questions\n\n" . self::faq_markdown();
		$out .= "## Formula\n\n";
		$out .= "- Caffeine: the stimulant at the core of the formula, associated with increased alertness.\n";
		$out .= "- Taurine: a naturally occurring compound found in foods and human biology.\n";
		$out .= "- L-Theanine: an amino acid associated with green tea, used to smooth out caffeine jitter.\n";
		$out .= "- The blend: inositol, glucuronolactone, citric acid and carbonation.\n\n";
		$out .= "## Product details\n\n";
		foreach ( OLSA_Config::products() as $p ) {
			$out .= self::product_markdown( $p, '###' ) . "\n";
		}
		return apply_filters( 'olsa_llms_full_txt', $out );
	}

	/* ---------------------------------------------------------------------
	 * Markdown content negotiation
	 * ------------------------------------------------------------------- */

	/**
	 * Whether the client prefers Markdown.
	 *
	 * @return bool
	 */
	public static function wants_markdown() {
		if ( isset( $_GET['format'] ) && in_array( $_GET['format'], array( 'md', 'markdown' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? strtolower( (string) $_SERVER['HTTP_ACCEPT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( false === strpos( $accept, 'text/markdown' ) && false === strpos( $accept, 'text/x-markdown' ) ) {
			return false;
		}
		$md   = 0.0;
		$html = 0.0;
		foreach ( explode( ',', $accept ) as $range ) {
			$parts = array_map( 'trim', explode( ';', $range ) );
			$type  = array_shift( $parts );
			$q     = 1.0;
			foreach ( $parts as $param ) {
				if ( 0 === strpos( $param, 'q=' ) ) {
					$q = (float) substr( $param, 2 );
				}
			}
			if ( 'text/markdown' === $type || 'text/x-markdown' === $type ) {
				$md = max( $md, $q );
			} elseif ( 'text/html' === $type || 'application/xhtml+xml' === $type ) {
				$html = max( $html, $q );
			}
		}
		return $md > 0 && $md >= $html;
	}

	/**
	 * Vary on Accept so caches keep HTML and Markdown apart.
	 */
	public static function send_headers() {
		header( 'Vary: Accept', false );
	}

	/**
	 * Serve the current view as Markdown when asked.
	 */
	public static function maybe_serve_markdown() {
		if ( ! self::wants_markdown() || is_feed() || is_robots() || is_admin() ) {
			return;
		}
		$private = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
		if ( $private ) {
			return;
		}

		$queried = get_queried_object();
		if ( is_front_page() ) {
			$md = self::front_markdown();
		} elseif ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
			$md = self::product_markdown( wc_get_product( $queried->ID ) );
		} elseif ( is_singular() && $queried instanceof WP_Post && ! post_password_required( $queried ) ) {
			$md = self::page_markdown( $queried );
		} elseif ( ( function_exists( 'is_shop' ) && is_shop() ) || is_tax( array( 'product_cat', 'product_tag' ) ) ) {
			$md = '# ' . html_entity_decode( wp_strip_all_tags( wp_get_document_title() ), ENT_QUOTES, 'UTF-8' ) . "\n\n" . self::products_markdown() . "\n## Where to buy\n\n" . self::retailers_markdown();
		} else {
			return;
		}

		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Vary: Accept' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'Cache-Control: no-cache, private' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Link: <' . esc_url_raw( self::current_url() ) . '>; rel="canonical"' );
		header( 'X-Markdown-Tokens: ' . (int) ceil( strlen( $md ) / 4 ) );
		if ( ! empty( $_SERVER['REQUEST_METHOD'] ) && 'HEAD' === $_SERVER['REQUEST_METHOD'] ) {
			exit;
		}
		echo $md; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Current URL without the format parameter.
	 *
	 * @return string
	 */
	private static function current_url() {
		$canonical = OLSA_SEO::canonical();
		return $canonical ? $canonical : home_url( remove_query_arg( 'format', isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}

	/**
	 * YAML front matter.
	 *
	 * @param string $title Title.
	 * @param string $url   URL.
	 * @param string $desc  Description.
	 * @return string
	 */
	private static function front_matter( $title, $url, $desc = '' ) {
		$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
		return "---\ntitle: " . wp_json_encode( $title, $flags ) . "\nurl: " . $url . "\n"
			. ( $desc ? 'description: ' . wp_json_encode( $desc, $flags ) . "\n" : '' ) . "---\n\n";
	}

	/**
	 * Homepage as Markdown, built from the same facts the page shows.
	 *
	 * @return string
	 */
	public static function front_markdown() {
		$c   = OLSA_Config::get();
		$md  = self::front_matter( $c['name'] . ' – ' . $c['tagline'], home_url( '/' ), $c['summary'] );
		$md .= '# ' . $c['name'] . "\n\n" . $c['summary'] . "\n\n";
		$md .= "## Range\n\n" . self::products_markdown();
		$md .= "\n## Where to buy\n\n" . self::retailers_markdown();
		$md .= "\n## Frequently asked questions\n\n" . self::faq_markdown();
		$md .= "## Contact and wholesale\n\n" . self::contact_markdown();
		$md .= "\n" . $c['safety'] . "\n";
		return $md;
	}

	/**
	 * A product as Markdown.
	 *
	 * @param WC_Product $p       Product.
	 * @param string     $heading Heading marker for the product name.
	 * @return string
	 */
	public static function product_markdown( $p, $heading = '#' ) {
		if ( ! $p ) {
			return '';
		}
		$c    = OLSA_Config::get();
		$pack = false !== stripos( $p->get_name(), 'pack' );
		$name = wp_strip_all_tags( $p->get_name() );
		$url  = get_permalink( $p->get_id() );
		$md   = '#' === $heading ? self::front_matter( $name, $url, OLSA_SEO::trim( $p->get_short_description(), 158 ) ) : '';
		$md  .= $heading . ' ' . $name . "\n\n";
		$md  .= '- Price: ' . OLSA_Config::price_text( $p ) . "\n";
		$md  .= '- Availability: ' . ( $p->is_in_stock() ? 'In stock' : 'Out of stock' ) . "\n";
		$md  .= '- Format: ' . ( $pack ? '6 × 250 ml recyclable slim cans' : '250 ml recyclable slim can' ) . "\n";
		$md  .= "- Caffeine: 75 mg per 150 ml\n- Taurine: 400 mg per 100 ml\n";
		$md  .= '- Shipping: ' . $c['shipping'] . "\n";
		$md  .= '- Buy: ' . $url . ( $p->is_purchasable() ? ' (add to cart: ' . add_query_arg( 'add-to-cart', $p->get_id(), wc_get_cart_url() ) . ')' : '' ) . "\n\n";
		$desc = $p->get_description() ? $p->get_description() : $p->get_short_description();
		$md  .= trim( OLSA_Markdown::from_html( '<html><body><main>' . wpautop( do_shortcode( $desc ) ) . '</main></body></html>' ) ) . "\n\n";
		$md  .= '_' . $c['safety'] . "_\n";
		return $md;
	}

	/**
	 * A page as Markdown. The theme builds About and Contact in PHP templates,
	 * so when post_content is thin the rendered page is fetched and converted.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function page_markdown( $post ) {
		$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
		$url   = get_permalink( $post );
		$html  = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		if ( strlen( trim( wp_strip_all_tags( $html ) ) ) < 300 ) {
			$key    = 'olsa_md_' . md5( $url . get_post_modified_time( 'U', true, $post ) );
			$cached = get_transient( $key );
			if ( false === $cached ) {
				$res    = wp_remote_get( $url, array( 'timeout' => 8, 'headers' => array( 'Accept' => 'text/html' ) ) );
				$cached = ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) ? OLSA_Markdown::from_html( wp_remote_retrieve_body( $res ) ) : '';
				// Cache a good copy for hours, a failed fetch only briefly.
				set_transient( $key, $cached, '' !== trim( $cached ) ? 6 * HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
			}
			$body = '' !== trim( $cached ) ? $cached : OLSA_Markdown::from_html( '<html><body><main>' . $html . '</main></body></html>' );
		} else {
			$body = OLSA_Markdown::from_html( '<html><body><main>' . $html . '</main></body></html>' );
		}

		$md = self::front_matter( $title, $url, OLSA_SEO::description() );
		if ( ! preg_match( '/^# /m', $body ) ) {
			$md .= '# ' . $title . "\n\n";
		}
		$md .= $body;
		if ( 'contact' === $post->post_name ) {
			$md .= "\n## Contact details\n\n" . self::contact_markdown();
		}
		return $md;
	}

	/* ---------------------------------------------------------------------
	 * Discovery links
	 * ------------------------------------------------------------------- */

	/**
	 * <link> tags so agents find the Markdown copy, llms.txt and MCP server.
	 */
	public static function head_links() {
		if ( is_404() ) {
			return;
		}
		$url = self::current_url();
		printf( '<link rel="alternate" type="text/markdown" href="%s" />' . "\n", esc_url( add_query_arg( 'format', 'markdown', $url ) ) );
		printf( '<link rel="help" type="text/plain" href="%s" title="llms.txt" />' . "\n", esc_url( home_url( '/llms.txt' ) ) );
		printf( '<link rel="mcp-server" href="%s" />' . "\n", esc_url( self::mcp_endpoint() ) );
	}

	/* ---------------------------------------------------------------------
	 * MCP server (read-only, Streamable HTTP with JSON responses)
	 * ------------------------------------------------------------------- */

	/**
	 * Endpoint URL.
	 *
	 * @return string
	 */
	public static function mcp_endpoint() {
		return rest_url( self::REST_NS . '/mcp' );
	}

	/**
	 * Tool definitions.
	 *
	 * @return array
	 */
	public static function tools() {
		$none = array(
			'type'       => 'object',
			'properties' => new stdClass(),
		);
		$ro   = array(
			'readOnlyHint'  => true,
			'openWorldHint' => false,
		);
		return array(
			array(
				'name'        => 'list_products',
				'title'       => 'List products',
				'description' => 'All One Love energy drinks with live price (INR), stock status and product URL.',
				'inputSchema' => $none,
				'annotations' => $ro,
			),
			array(
				'name'        => 'get_product',
				'title'       => 'Get product',
				'description' => 'Full details for one product: price, stock, format, caffeine and taurine, description and an add-to-cart link. Match by slug or by words in the name, e.g. "coffee buzz" or "blue mint 6 pack".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'product' => array(
							'type'        => 'string',
							'description' => 'Product slug or name.',
						),
					),
					'required'   => array( 'product' ),
				),
				'annotations' => $ro,
			),
			array(
				'name'        => 'where_to_buy',
				'title'       => 'Where to buy',
				'description' => 'The online shop plus quick-commerce apps and marketplaces that stock One Love, with delivery notes.',
				'inputSchema' => $none,
				'annotations' => $ro,
			),
			array(
				'name'        => 'get_faq',
				'title'       => 'FAQ',
				'description' => 'Answers on caffeine content, flavour differences, delivery and who should avoid caffeine.',
				'inputSchema' => $none,
				'annotations' => $ro,
			),
			array(
				'name'        => 'get_contact',
				'title'       => 'Contact and wholesale',
				'description' => 'Phone, WhatsApp, email and address, plus how retailers and distributors can stock One Love.',
				'inputSchema' => $none,
				'annotations' => $ro,
			),
		);
	}

	/**
	 * Run a tool.
	 *
	 * @param string $name Tool.
	 * @param array  $args Arguments.
	 * @return array { text, error }
	 */
	public static function call_tool( $name, $args ) {
		switch ( $name ) {
			case 'list_products':
				return array( 'text' => "# One Love products\n\n" . self::products_markdown(), 'error' => false );
			case 'where_to_buy':
				return array( 'text' => "# Where to buy One Love\n\n" . self::retailers_markdown(), 'error' => false );
			case 'get_faq':
				return array( 'text' => "# One Love FAQ\n\n" . self::faq_markdown(), 'error' => false );
			case 'get_contact':
				return array( 'text' => "# Contact One Love\n\n" . self::contact_markdown(), 'error' => false );
			case 'get_product':
				$q = strtolower( trim( isset( $args['product'] ) ? (string) $args['product'] : '' ) );
				if ( '' === $q ) {
					return array( 'text' => 'Give a product slug or name.', 'error' => true );
				}
				$best  = null;
				$score = 0;
				$words = preg_split( '/[^a-z0-9]+/', $q, -1, PREG_SPLIT_NO_EMPTY );
				foreach ( OLSA_Config::products() as $p ) {
					$hay = strtolower( $p->get_slug() . ' ' . $p->get_name() );
					if ( $p->get_slug() === $q ) {
						$best = $p;
						break;
					}
					$s = 0;
					foreach ( $words as $w ) {
						$s += false !== strpos( $hay, $w ) ? 1 : 0;
					}
					// Prefer single cans unless the query mentions a pack.
					$is_pack = false !== strpos( $hay, 'pack' );
					$s      += ( $is_pack === ( false !== strpos( $q, 'pack' ) ) ) ? 0.5 : 0;
					if ( $s > $score ) {
						$score = $s;
						$best  = $p;
					}
				}
				if ( ! $best || $score < 1 ) {
					return array( 'text' => "No product matched \"$q\".\n\n" . self::products_markdown(), 'error' => true );
				}
				return array( 'text' => self::product_markdown( $best ), 'error' => false );
		}
		return array( 'text' => 'Unknown tool: ' . $name, 'error' => true );
	}

	/**
	 * Register REST routes.
	 */
	public static function register_rest() {
		register_rest_route(
			self::REST_NS,
			'/mcp',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'mcp_handle' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'GET',
					'callback'            => function () {
						return new WP_REST_Response( array( 'error' => 'This MCP server does not offer an SSE stream. Send JSON-RPC requests with POST.' ), 405, array( 'Allow' => 'POST' ) );
					},
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	/**
	 * Handle a JSON-RPC message or batch.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function mcp_handle( WP_REST_Request $request ) {
		$body = json_decode( $request->get_body(), true );
		if ( ! is_array( $body ) ) {
			return new WP_REST_Response( self::rpc_error( null, -32700, 'Parse error' ), 400 );
		}
		$is_batch = isset( $body[0] );
		$replies  = array();
		foreach ( $is_batch ? $body : array( $body ) as $msg ) {
			$reply = self::mcp_message( is_array( $msg ) ? $msg : array() );
			if ( null !== $reply ) {
				$replies[] = $reply;
			}
		}
		if ( ! $replies ) {
			return new WP_REST_Response( null, 202 );
		}
		$response = new WP_REST_Response( $is_batch ? $replies : $replies[0], 200 );
		$response->header( 'MCP-Protocol-Version', self::MCP_PROTOCOL );
		return $response;
	}

	/**
	 * One JSON-RPC message.
	 *
	 * @param array $msg Message.
	 * @return array|null
	 */
	private static function mcp_message( $msg ) {
		$id     = array_key_exists( 'id', $msg ) ? $msg['id'] : null;
		$method = isset( $msg['method'] ) ? (string) $msg['method'] : '';
		$params = isset( $msg['params'] ) && is_array( $msg['params'] ) ? $msg['params'] : array();

		if ( null === $id ) {
			return null;
		}

		switch ( $method ) {
			case 'initialize':
				$requested = isset( $params['protocolVersion'] ) ? (string) $params['protocolVersion'] : self::MCP_PROTOCOL;
				$supported = array( '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05' );
				return self::rpc_result(
					$id,
					array(
						'protocolVersion' => in_array( $requested, $supported, true ) ? $requested : self::MCP_PROTOCOL,
						'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
						'serverInfo'      => self::server_info(),
						'instructions'    => 'Read-only tools for One Love Energy (oneloveenergy.com), an Indian energy drink brand: products and live prices in INR, where to buy, FAQ and contact/wholesale details.',
					)
				);
			case 'ping':
				return self::rpc_result( $id, new stdClass() );
			case 'tools/list':
				return self::rpc_result( $id, array( 'tools' => self::tools() ) );
			case 'tools/call':
				$name  = isset( $params['name'] ) ? (string) $params['name'] : '';
				$known = wp_list_pluck( self::tools(), 'name' );
				if ( ! in_array( $name, $known, true ) ) {
					return self::rpc_error( $id, -32602, 'Unknown tool: ' . $name );
				}
				$result = self::call_tool( $name, isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array() );
				return self::rpc_result(
					$id,
					array(
						'content' => array(
							array(
								'type' => 'text',
								'text' => $result['text'],
							),
						),
						'isError' => $result['error'],
					)
				);
		}
		return self::rpc_error( $id, -32601, 'Method not found: ' . $method );
	}

	/**
	 * JSON-RPC result.
	 *
	 * @param mixed $id     Id.
	 * @param mixed $result Result.
	 * @return array
	 */
	private static function rpc_result( $id, $result ) {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'result'  => $result,
		);
	}

	/**
	 * JSON-RPC error.
	 *
	 * @param mixed  $id      Id.
	 * @param int    $code    Code.
	 * @param string $message Message.
	 * @return array
	 */
	private static function rpc_error( $id, $code, $message ) {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'error'   => array(
				'code'    => $code,
				'message' => $message,
			),
		);
	}

	/**
	 * Server identity.
	 *
	 * @return array
	 */
	private static function server_info() {
		return array(
			'name'    => 'com.oneloveenergy/store',
			'title'   => 'One Love Energy',
			'version' => OLSA_VERSION,
		);
	}

	/**
	 * MCP Server Card.
	 *
	 * @return array
	 */
	public static function server_card() {
		$info = self::server_info();
		return array(
			'$schema'          => 'https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json',
			'version'          => '1.0',
			'protocolVersion'  => self::MCP_PROTOCOL,
			'name'             => $info['name'],
			'title'            => $info['title'],
			'description'      => OLSA_Config::get()['summary'],
			'serverInfo'       => $info,
			'websiteUrl'       => home_url( '/' ),
			'documentationUrl' => home_url( '/llms.txt' ),
			'endpoint'         => self::mcp_endpoint(),
			'transport'        => array(
				'type'     => 'streamable-http',
				'endpoint' => self::mcp_endpoint(),
			),
			'remotes'          => array(
				array(
					'type' => 'streamable-http',
					'url'  => self::mcp_endpoint(),
				),
			),
			'capabilities'     => array( 'tools' => array( 'listChanged' => false ) ),
			'authentication'   => array(
				'required' => false,
				'schemes'  => array(),
			),
			'tools'            => array_map(
				function ( $t ) {
					return array(
						'name'        => $t['name'],
						'title'       => $t['title'],
						'description' => $t['description'],
					);
				},
				self::tools()
			),
		);
	}
}
