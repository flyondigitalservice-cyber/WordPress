=== Craft Time SEO ===
Requires at least: 6.5
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.1
License: GPL-2.0-or-later

Search and AI-assistant layer for crafttimewatch.com. No settings: it reads the live catalogue and the theme's boutique details.

== What it does ==

* Titles, meta descriptions, canonicals and social tags for the homepage, shop, category and product pages. A category's own description wins when one is filled in.
* OnlineStore and WebSite structured data on the homepage; the list of watches on shop and category pages.
* Adds brand, model number, audience and specifications to the Product data WooCommerce prints. WooCommerce stays the only source of Product, price, stock, review and breadcrumb data.
* Keeps filtered lists, empty categories, author pages and the "Hello world!" post out of search results, and cart, checkout, account and the users list out of the sitemap.
* Writes /llms.txt and /llms-full.txt with categories, collections, models, prices and stock. They refresh about five minutes after a product changes, and daily.

It claims only what the pages show. It adds no ratings and no authorised-dealer wording. llms.txt repeats a supply statement ("supplied through ... official distribution") only when every product page of that brand makes it. It cannot make a search engine or AI assistant mention the store.

== Good to know ==

* The Hostinger plugin writes its own llms.txt. This plugin replaces that file; Hostinger writes its own again after deactivation. A file written by hand is never touched.
* The plugin steps aside for titles, tags, structured data and sitemap when Yoast, Rank Math, SEOPress or AIOSEO is active.
* Phone, email and opening hours appear once they are set in Appearance > Customize > Boutique details.

== Check a site ==

php tests/check-pages.php https://crafttimewatch.com
