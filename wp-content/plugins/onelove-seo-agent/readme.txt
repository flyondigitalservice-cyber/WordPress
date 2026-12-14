=== One Love SEO & Agent Ready ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later

SEO and AI-agent layer for oneloveenergy.com (One Love energy drinks, WooCommerce).

== What it adds ==

SEO (switches itself off if Yoast, Rank Math, SEOPress or AIOSEO is active):

1. Keyword-led <title> tags and meta descriptions for the home, shop, about, contact and every product page (prices filled in live).
2. Open Graph and Twitter Card tags, with product price and stock.
3. JSON-LD: Organization, WebSite, Product + Offer (price, stock, shipping), BreadcrumbList, FAQPage (homepage) and ItemList (home and shop). WooCommerce's own markup is turned off so nothing is duplicated. No ratings markup until real reviews exist.
4. rel=canonical on the shop and category archives (WordPress only does singular pages).
5. noindex,follow on product tag archives, search, and ?add-to-cart / ?orderby URLs.
6. wp-sitemap.xml: drops the users sitemap, product tags and cart/checkout/account pages; adds <lastmod>.
7. Author archives (whose URL contained the admin's email address) and ?author=N probes 301 to the homepage.
8. Empty image alt text is filled from the media library or the product name.
9. Search engine verification: `wp option update olsa_google_verification <token>` and `wp option update olsa_bing_verification <token>`.
10. IndexNow: serves /<key>.txt and pings Bing, Yandex and others whenever a page or product is published or updated.

AI agents:

11. robots.txt: `Content-Signal: search=yes, ai-input=yes, ai-train=yes` and an explicit Allow group for AI search crawlers (OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended, ...). Set `olsa_ai_train` to `no` to opt out of model training only.
12. /llms.txt and /llms-full.txt: brand summary, products with live prices, where to buy, FAQ, contact.
13. Markdown: any page requested with `Accept: text/markdown` or `?format=markdown` returns clean Markdown (noindex, never cached as HTML).
14. MCP server (read-only, Streamable HTTP, JSON) at /wp-json/onelove/v1/mcp with tools list_products, get_product, where_to_buy, get_faq, get_contact. Server Card at /.well-known/mcp/server-card.json.

All brand facts live in includes/class-olsa-config.php and can be overridden with the `olsa_config` filter.

== Deployment ==

* Upload the zip in wp-admin > Plugins > Add New > Upload, activate, then purge LiteSpeed Cache.
* On activation the plugin adds a small block to the top of .htaccess so LiteSpeed never serves cached HTML to Markdown requests; deactivation removes it.
* After activation, resubmit https://oneloveenergy.com/wp-sitemap.xml in Google Search Console and Bing Webmaster Tools.
