# Maison Aurelle: WordPress & WooCommerce theme

*Contemporary luxury jewellery eCommerce theme.*

Maison Aurelle is an editorial, mobile-first classic theme for WooCommerce. It is built for a fine-jewellery house: a fictional Paris maison designed for this project.
It uses native WooCommerce templates, cart, checkout, coupons, accounts and payment gateways throughout. The theme adds design and
conveniences on top: an AJAX mini-cart drawer, a wishlist, recently viewed products, a zoomable gallery, metal swatches and layered filters. It never
replaces WooCommerce's commerce logic.

- **Requirements:** WordPress 6.5+ (tested on 7.2), PHP 8.1+ (tested on 8.3), and WooCommerce 8.0+ (tested on 11.3), which is optional.
- **Plugins:** none required. There is no page builder and no paid plugin.
- **Licence:** GPL-2.0-or-later. The bundled fonts are SIL OFL 1.1 (see `assets/fonts/`).

---

## 1. Installation

1. Go to **Appearance › Themes › Add New › Upload Theme**, choose `maison-aurelle-theme.zip` and click **Activate**.
2. *(Recommended)* Install and activate **WooCommerce**. The theme also works without it: shop sections are hidden and
   every page still renders.
3. Go to **Settings › Permalinks** and choose *Post name*. The collection and category URLs in the demo menus rely on it.

## 2. Demo content (optional, non-destructive)

Go to **Appearance › Maison Aurelle Setup**, or use WP-CLI:

```bash
wp maison-aurelle import --set-homepage --assign-menus
```

The import creates the following, each item tagged with `_maison_aurelle_demo` meta:

| Content | Count |
|---|---|
| Products (simple and variable: metal × ring size, with prices, sale prices, SKUs, stock, specifications and reviews) | 22 |
| Product categories (Rings › Engagement, Wedding…; Necklaces, Earrings, Bracelets, Bridal, Fine Jewellery…) | 16 |
| Global attributes: Metal (with swatch colours), Ring size, Gemstone and Collection (Lumière, Sillage, Aube, Héritage) | 4 |
| Pages: Home, New Arrivals, Best Sellers, About, Craftsmanship, Contact, FAQ, Shipping, Returns, Privacy, Terms, Wishlist, Journal | 13 |
| Journal articles | 5 |
| Menus: primary mega menu and four footer menus | 5 |
| Coupon `AURELLE10` (10% off) | 1 |
| Product and editorial images (placeholders) | 123 |

**Safety rules the importer follows**

- It never deletes, trashes or edits content it did not create.
- Running it again creates nothing new. Each item is looked up by its demo key, SKU or slug before it is inserted.
- If a slug is already taken by your own content, the demo item is created alongside it, for example as `privacy-policy-2`. Your page is left as it is.
- It sets the homepage, posts page and menu locations **only when they are empty**. If WooCommerce's Shop, Cart, Checkout or My Account page is missing, it asks WooCommerce to create the missing ones.
- It doesn't write Customizer settings. The homepage copy comes from the theme's built-in defaults, and anything you change in the Customizer wins.

Cart, Checkout and My Account are WooCommerce's own pages. The theme styles both the block versions and the
classic shortcode versions of those pages.

## 3. Replacing the placeholder images

All shipped imagery is text-free placeholder artwork. `IMAGE-BRIEF.md` lists every file name, size and shot direction. To swap in
real photography without code:

1. Export your photos using the exact file names, for example `lumiere-oval-solitaire-1.webp`.
2. Upload them to `wp-content/uploads/maison-aurelle-images/`. This folder sits outside the theme, so theme updates never overwrite it.
3. Click **Appearance › Maison Aurelle Setup › Refresh images**, or run `wp maison-aurelle refresh-images`.

The refresh replaces each demo attachment's file in place and regenerates its image sizes, so products, galleries and category thumbnails
pick up the new image. It compares MD5 hashes, so files that haven't changed are skipped. It never touches images you uploaded yourself.

You can also set product images in WooCommerce as usual, or set homepage images in the Customizer. Both always take priority over demo images.

## 4. Customizer

Go to **Appearance › Customize**:

- **Site Identity:** upload a logo to replace the built-in SVG wordmark, and set a site icon.
- **Colors:** background (ivory), surface (parchment), text (charcoal), accent (champagne gold) and dark sections. These feed CSS custom properties.
- **Maison Aurelle panel:**
  - Header & announcement: rotating messages separated by `|`, transparent header over the hero, appointment link, mega-menu feature card.
  - Homepage sections: hero (separate desktop and mobile images), brand statement, collections, product rows (counts and titles),
    editorial, craftsmanship, signature collection, gifting price tiers, testimonials, gallery and newsletter. Each section can be turned off.
  - Product pages: delivery, returns and care text, and the sticky add-to-bag bar on phones.
  - Footer & social: about text, contact details and social profile URLs.

Leave any link field empty to use the automatic link, for example the shop or a category archive. No product or page IDs are hard-coded.

## 5. Menus

There are six locations: **Primary navigation**, **Header utility links**, **Footer: Shop / The Maison / Client Care** and
**Footer: Legal**.

In the primary menu, a top-level item that has children opens a **mega menu**. Second-level items become column headings and
third-level items become links. The mega menu opens on hover with intent delays on desktop, and by button or keyboard everywhere: Enter, Space and Escape work, and focus is
managed. On phones the same menu becomes a drawer with disclosure buttons.

## 6. Page templates

| Template | Used for | Layout |
|---|---|---|
| Default | Any page | Editorial prose column with breadcrumbs |
| Collection | New Arrivals, Best Sellers | Wide banner (featured image, title, excerpt) above the page content. The demo pages hold WooCommerce `[products]` shortcodes sorted by date or best-selling |
| About | About the Maison | Split portrait hero, story sections and a values grid |
| Craftsmanship | Our Craftsmanship | Full-bleed cover hero and numbered process steps |
| Contact | Contact | Image panel, salon details and a working enquiry form |
| FAQ | FAQ | Grouped accordions using `<details>` |
| Legal | Shipping, Returns, Privacy, Terms | Sticky table of contents with scroll-spy |

The Shop and category archives (Engagement Rings, Wedding Jewellery, Necklaces, Earrings, Bracelets, Fine Jewellery and Bridal) use
`woocommerce/archive-product.php`. It provides a category hero, sub-category chips, a sticky toolbar with filters and sorting, and a product count.

**Shortcodes:** `[maison_aurelle_wishlist]` (wishlist grid) and `[maison_aurelle_contact]` (enquiry form).

## 7. Commerce features

| Feature | How it works |
|---|---|
| AJAX add to cart | Archive buttons use WooCommerce's own AJAX. Single-product forms post to `?wc-ajax=ma_add_to_cart`, which runs WooCommerce's own form handler, so validation, variations and notices behave as in core. Without JavaScript the form submits normally. |
| Mini-cart drawer | WooCommerce cart fragments, with quantity steppers and remove links (`?wc-ajax=ma_update_qty`, nonce-checked). It opens after an item is added, and focus is trapped while it is open. |
| Buy now | Adds the item to the cart and redirects to the real checkout. |
| Filters | Category chips, plus Metal, Stone and Collection (attribute filters) and price bands in a filter drawer. They use WooCommerce layered-nav query arguments (`filter_metal`, `min_price`…), work without JavaScript, and show the active filters as removable chips. Add or remove attributes with the `maison_aurelle_filter_attributes` filter. |
| Sorting | WooCommerce catalogue ordering. |
| Search | A live suggestions panel (WooCommerce Store API) plus a full product search results page. |
| Wishlist | Guests use a cookie. Logged-in users have a list saved to their account, merged with the guest list on login. It has a header count, and a page via the shortcode. |
| Recently viewed | A cookie stores the last 12 products viewed. Product pages show up to 4 of them, excluding the current product. |
| Gallery | Thumbnails, swipe and scroll-snap on touch, hover zoom on desktop, a full-screen lightbox with keyboard arrows, and the image switches with the selected variation. |
| Variations | Metal swatches and ring-size buttons are built from WooCommerce's own selects, so they stay compatible with any variation logic. |
| Coupons, accounts, checkout | Native WooCommerce (blocks or shortcodes). Any standard payment gateway works. |
| Breadcrumbs | WooCommerce breadcrumbs on shop views, and the theme's own breadcrumbs elsewhere. These defer to Yoast or Rank Math when those plugins are active. |

**Product data.** The *Details & specifications* accordion lists the product's WooCommerce attributes (metal, gemstone, carat, dimensions…), weight and size, SKU and categories.
The *About this jewel* band shows the long description. Delivery, returns and care text comes from the Customizer. There is no custom meta to learn: everything is standard WooCommerce product data.

## 8. SEO

- Semantic landmarks, one `h1` per view and a logical heading order.
- JSON-LD: JewelryStore (Organization) and WebSite (with a SearchAction) on the homepage, and Article on journal posts. Product
  and breadcrumb structured data on shop views come from WooCommerce itself.
- Open Graph and Twitter Card tags (title, description, URL, image and type).
- **Yoast SEO, Rank Math, SEOPress and AIOSEO:** when any of them is active, the theme turns off its own schema and OG output, so
  nothing is printed twice. Use the `maison_aurelle_seo_plugin_active` filter to force this either way.
- Canonical URLs, sitemaps and the robots meta tag are left to WordPress core and your SEO plugin.

## 9. Performance

- Self-hosted WOFF2 fonts: Cormorant Garamond (4 files) and Jost (variable). The two fonts used above the fold are preloaded, with `font-display: swap`.
- CSS and JavaScript are minified (`*.min.*`). Set `SCRIPT_DEBUG` to `true` to load the readable sources.
- The shop CSS and JS load only when WooCommerce is active. JavaScript is deferred, and there is no jQuery dependency except where WooCommerce
  already loads it (the theme listens for its events).
- The hero image is loaded with `fetchpriority="high"` and not lazy-loaded. Every other image is lazy-loaded through core `wp_get_attachment_image` with
  `srcset` and `sizes`. Images have fixed aspect ratios, which prevents layout shift.
- Demo images are WebP. AVIF uploads are allowed.
- Emoji scripts are removed. The cart count, wishlist and recently viewed lists update client-side (cart fragments and cookies), so the markup works with full-page caching.

No PageSpeed or Lighthouse score is claimed: performance has not been measured on a production host.

## 10. Accessibility

- A skip link, visible `:focus-visible` rings, and native `<dialog>` elements for the menu, search, cart, filters and lightbox. These provide focus trapping,
  Escape to close and an inert background.
- Every icon button has a label. The cart and wishlist counts are announced through a polite live region.
- Colour contrast: body text 15:1, secondary taupe 5.3:1, and the gold used for small type 5.0:1 on ivory.
- `prefers-reduced-motion: reduce` turns off scroll reveals, gallery hover zoom and drawer slides (dialogs fade instead), and slows the announcement rotation.

## 11. Developer reference

**Filters and actions**

| Hook | Purpose |
|---|---|
| `maison_aurelle_filter_attributes` | Attribute taxonomies shown in the shop filter drawer (default: metal, gemstone, collection). |
| `maison_aurelle_homepage_sections` | Array of homepage section slugs, so sections can be reordered, removed or added (`template-parts/homepage/{slug}.php`). |
| `maison_aurelle_contact_recipient` | Email address enquiries are sent to (default: admin email). |
| `maison_aurelle_new_badge_days` | Age in days for the *New* badge (default 45). |
| `maison_aurelle_seo_plugin_active` | Force the theme's SEO output off or on. |
| `maison_aurelle_content_width` | Content width (default 760). |
| `maison_aurelle_newsletter_subscribed` *(action)* | Fires with the email address. Hook your ESP (Klaviyo, Mailchimp…) here. |

**Forms.** Contact enquiries are saved under **Enquiries** (a private post type) *and* emailed, so a mail failure loses
nothing. Newsletter sign-ups are saved under **Users › Newsletter subscribers**, with a CSV export. Both forms check a nonce and have a
honeypot field. They are rate-limited to 3 contact and 5 newsletter submissions per IP every 10 minutes.

**Child theme.** Override any file in `template-parts/` or `woocommerce/` from a child theme. Assets are loaded through
`maison_aurelle_asset()`, which picks `.min` files unless `SCRIPT_DEBUG` is on.

**Rebuilding assets** (optional; esbuild and Lightning CSS):

```bash
npx esbuild assets/js/main.js --minify --target=es2020 --outfile=assets/js/main.min.js
```

```bash
npx lightningcss --minify --targets '>= 0.5%' assets/css/main.css -o assets/css/main.min.css
```

Run the same commands for `shop.js`, `woocommerce.css` and `editor.css`.

**File structure**

```
maison-aurelle/
├── style.css, theme.json, functions.php (bootstrap only), screenshot.png
├── header.php, footer.php, front-page.php, index.php, page.php, single.php,
│   archive.php, search.php, 404.php, comments.php, searchform.php
├── page-templates/    about, collection, contact, craftsmanship, faq, legal
├── template-parts/    header/, homepage/ (one file per section), product/, content/, components/
├── woocommerce/       archive-product, content-product, single-product, content-single-product,
│                      cart/mini-cart.php, single-product/product-image.php
├── inc/               setup, enqueue, customizer, template-functions, template-tags, nav walker,
│                      performance, security, seo, forms, woocommerce, wishlist,
│                      recently-viewed, demo-importer, cli
├── assets/            css/, js/ (+ .min), fonts/ (+ OFL), images/brand, images/editorial
├── demo/              data/ (products, pages, posts, taxonomies) and images/
└── languages/         maison-aurelle.pot
```

**Security.** All input is sanitised and all output is escaped. Every state-changing request checks a nonce and the user's capabilities. The theme sends
`X-Content-Type-Options`, `Referrer-Policy` and `X-Frame-Options` headers and blocks `?author=` user enumeration.

## 12. Translation

All strings use the `maison-aurelle` text domain. Translate `languages/maison-aurelle.pot` with Loco Translate or Poedit.
