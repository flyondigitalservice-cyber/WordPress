<?php
/**
 * Plugin Name:       One Love SEO & Agent Ready
 * Description:       SEO and AI-agent layer for oneloveenergy.com: titles, meta descriptions, Open Graph, JSON-LD (Organization, Product, FAQ, Breadcrumbs), cleaner sitemap, noindex for thin archives, Google/Bing verification, IndexNow, /llms.txt, Markdown pages for AI agents and a read-only MCP server.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Flyon Digital Service
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       onelove-seo-agent
 *
 * @package OneLove_SEO_Agent
 */

defined( 'ABSPATH' ) || exit;

define( 'OLSA_VERSION', '1.0.0' );
define( 'OLSA_DIR', plugin_dir_path( __FILE__ ) );

require_once OLSA_DIR . 'includes/class-olsa-config.php';
require_once OLSA_DIR . 'includes/class-olsa-markdown.php';
require_once OLSA_DIR . 'includes/class-olsa-seo.php';
require_once OLSA_DIR . 'includes/class-olsa-schema.php';
require_once OLSA_DIR . 'includes/class-olsa-agent.php';
require_once OLSA_DIR . 'includes/class-olsa-htaccess.php';

OLSA_SEO::init();
OLSA_Schema::init();
OLSA_Agent::init();
OLSA_Htaccess::init( __FILE__ );
