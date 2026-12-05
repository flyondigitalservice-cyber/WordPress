# Maison Aurelle: development report

**Theme:** Maison Aurelle 1.0.0, *Contemporary luxury jewellery eCommerce theme*
**Status:** complete and tested. The photography is placeholder artwork until real images are supplied (see section 6).

This report states what was built and what was tested, and is explicit about what was not. Nothing below is described as
working unless it was exercised in a running WordPress and WooCommerce install.

---

## 1. Deliverables

| File | Contents |
|---|---|
| `maison-aurelle-theme.zip` | The installable theme, including `demo/` (used by the built-in importer) and the README. Development tooling (`tools/`) is excluded. |
| `maison-aurelle-demo-content.zip` | Demo data (PHP data files), the 88 product images, the 35 editorial images, `IMAGE-BRIEF.md` and a short README. These are the same files the theme ships with, packaged separately for review or replacement. |
| `brand-assets.zip` | Wordmark SVG, monogram SVG and PNG, the WooCommerce placeholder, a brand sheet PNG, brand guidelines, fonts with OFL licences and the image brief. |
| `README.md` | Installation, demo import, image replacement, Customizer, menus, templates, features, SEO, performance, accessibility and developer hooks. |
| `product-catalog.csv` | 22 fictional products: SKU, name, collection, categories, type, metals, sizes, prices, stone, description and image files. |
| `theme-preview.png` | Desktop homepage, shop, product page, phone homepage and phone bag drawer, captured from the running site. |
| `development-report.md` | This file. |

## 2. What was built

**Brand.** Maison Aurelle is a fictional Paris maison founded in 1994, with four collections: Lumière, Sillage, Aube and Héritage. The brand work covers:
- an outlined Cormorant Garamond wordmark and an "A" monogram with a diamond point;
- a nine-colour palette with measured contrast;
- Cormorant Garamond and Jost (both OFL, self-hosted);
- voice rules, packaging direction and photography direction.

All names and copy are original.

**Theme.** A classic PHP theme with `theme.json` (v3) for the editor, made of 64 PHP files (about 6,600 lines):
- `functions.php` only bootstraps the theme;
- each feature lives in `inc/`;
- each homepage section has its own file in `template-parts/homepage/`;
- the WooCommerce overrides are limited to five templates, and everything else is done through hooks.

**Homepage.** All 16 requested sections are present:
- the announcement bar, the header with its mega menu, and the multi-column footer;
- 13 content sections: hero, statement, collections, best sellers, new arrivals, shop by category, editorial, craftsmanship, signature, gifting, testimonials, gallery and newsletter.

Every section is editable in the Customizer, can be switched off, and can be reordered with the `maison_aurelle_homepage_sections` filter.

**Pages.** All 25 requested pages exist, built on seven distinct layouts:
- the editorial default;
- collection banner;
- About (split hero);
- Craftsmanship (cover hero and numbered steps);
- Contact (image panel and form);
- FAQ (accordions);
- Legal (sticky table of contents with scroll-spy).

The category archives (Engagement Rings, Wedding Jewellery, Necklaces, Earrings, Bracelets, Fine Jewellery and Bridal), the WooCommerce
cart, checkout and account pages, the journal and the 404 page each have their own treatment.

**Commerce.** Everything uses native WooCommerce: cart, checkout (blocks and shortcode), coupons, accounts, variations, layered-nav filtering,
sorting, product search and breadcrumbs. The theme adds:
- AJAX add to cart from product pages, routed through WooCommerce's own form handler;
- a mini-cart drawer with quantity editing;
- Buy now (adds the item and goes to the real checkout);
- a wishlist (cookie for guests, user meta for customers, merged at login);
- recently viewed products;
- a gallery with hover zoom, swipe and a lightbox;
- metal and size swatches built from the native selects;
- a sticky add-to-bag bar on phones;
- live search suggestions through the Store API.

There is no simulated payment step anywhere.

**Demo importer.** It is available from Appearance › Maison Aurelle Setup or with `wp maison-aurelle import`, and creates:
- 22 products and 16 categories;
- 4 attributes (Metal, Ring size, Gemstone, Collection);
- 13 pages, 5 articles and 5 menus;
- the coupon `AURELLE10`;
- 123 images.

It never deletes or edits content it did not create, and a second run creates nothing.

**Image replacement.** You put files in `wp-content/uploads/maison-aurelle-images/` and click *Refresh images*. Each demo attachment is replaced in place and its image sizes are regenerated.

## 3. Test environment

- WordPress 7.2-alpha with WooCommerce 11.3.1 on PHP 8.3, using the SQLite drop-in and the PHP built-in server, with `WP_DEBUG` and `WP_DEBUG_LOG` on.
- Pretty permalinks.
- Browser tests ran in Chromium through Playwright at desktop size (1440×900), at tablet size, and on an emulated iPhone 13.
- The scripts are in the repository under `tools/tests/` (`e2e.js`, `crawl.js`) and read `SITE_URL` from the environment.

## 4. Test results against the brief's checklist

| # | Item | Result | How it was tested |
|---|---|---|---|
| 1 | Theme activation | Pass | Activated with WP-CLI and from the admin. No notices in `debug.log`. |
| 2 | Homepage rendering | Pass | All 16 sections rendered. Full-page screenshots at desktop and phone sizes were reviewed visually. |
| 3 | Header and footer | Pass | Sticky and transparent header states, announcement rotator, footer menus and newsletter form. |
| 4 | Navigation | Pass | Mega menu by hover, click and keyboard (Escape and focus-out close it). Mobile drawer and its submenu disclosure (E2E). |
| 5 | Mobile responsiveness | Pass | Phone homepage has no horizontal overflow (E2E). Layouts reviewed at 390, 768, 1024 and 1440 px. |
| 6 | WooCommerce shop | Pass | Archive, category hero, toolbar, sorting by price (E2E). |
| 7 | Product detail pages | Pass | Gallery thumbnails, lightbox, lightbox next, accordions, reviews, related and recently viewed products (E2E). |
| 8 | Product variations | Pass | Swatches built from the native selects, variation price resolved, variation image switch (E2E). |
| 9 | Add to cart | Pass | Single-product AJAX add with no page reload, loop AJAX add, drawer opens, fragments update the count (E2E). |
| 10 | Cart functionality | Pass | Drawer quantity +/−, remove, cart page renders, coupon `AURELLE10` applies (E2E). |
| 11 | Checkout compatibility | Pass* | Buy now goes to the WooCommerce checkout and checkout renders (E2E). *No order was placed (see section 7). |
| 12 | Account pages | Pass | Login and register forms render (E2E). Wishlist merge on login is code-reviewed only. |
| 13 | Search | Pass | Live Store API suggestions and the product search results page (E2E). |
| 14 | Filters | Pass | Layered-nav URL format, results narrowed, active chips, and a no-JavaScript submission normalised server-side (E2E). |
| 15 | Wishlist | Pass | Toggle, header count, wishlist page, persistence across page loads (E2E). |
| 16 | Broken images | Pass | A crawl of 72 internal pages found 276 distinct image URLs and none were broken (`crawl.js`). |
| 17 | Broken links | Pass | Every internal link reached from the homepage returned 200 (72 pages). An unknown URL correctly returns 404. |
| 18 | PHP errors | Pass | `php -l` on every PHP file. `debug.log` is empty after crawling, the E2E run, the import and re-import, and running with WooCommerce off.† |
| 19 | JavaScript errors | Pass | No console errors or uncaught exceptions on any crawled page or during the E2E run. |
| 20 | Accessibility basics | Pass (automated basics) | On every crawled page: `lang` is set, every image has `alt`, there are no duplicate ids, each page has exactly one `h1`, every link and button has an accessible name and every form field has a label. Keyboard use of the menus and dialogs was checked. A full WCAG audit with a screen reader was **not** performed. |

† The only log line ever recorded comes from WooCommerce's Action Scheduler in this sandbox (`every_minute` cron schedule). It is not from the theme.

**Other checks**

- **Importer idempotency.** The first run created 22 products, 16 categories, 13 pages, 5 posts and 5 menus. The second run created 0, and the
  product, page, attachment and menu counts were unchanged.
- **Image refresh.** The first run replaced 1 image and the second replaced 0 (MD5 compare). The override folder worked and the number of attachments did not grow.
- **WooCommerce deactivated.** Every page returned 200 (or a normal redirect), shop sections were hidden, and nothing was logged. WooCommerce was then reactivated.
- **Markup.** Tag balance checked on the home, shop, product, About, Contact, Journal and FAQ pages, with no unclosed or stray elements.

**Automated E2E (37 of 37 pass, run against the minified assets)**

- **Variations and cart:** swatches from native selects; variation resolved with price; AJAX add opens the drawer; drawer lists the variation;
  the header count updates from fragments; no page reload; drawer quantity increase; the count follows the quantity; remove empties the bag;
  Escape closes the drawer; loop AJAX add opens the drawer.
- **Filters and sorting:** filter URL uses the layered-nav format; filtered results are narrower; active chip shown; no-JS arrays and price band normalised;
  sort by price ascending.
- **Wishlist and search:** wishlist toggle and count; wishlist page; wishlist persistence; live search; search page.
- **Product page:** recently viewed; gallery thumbnails; lightbox; lightbox next.
- **Checkout and account:** Buy now goes to checkout; checkout renders; cart renders; coupon applies; account forms.
- **Forms:** contact form `sent`; newsletter `ok`.
- **Mobile:** menu opens; submenu disclosure; menu closes; no overflow on phones; sticky add-to-bag.

## 5. Bugs found during testing and fixed

| Bug | Fix |
|---|---|
| Clicking the already-selected metal swatch deselected it and reset the variation. | Clicking a selected swatch now does nothing. A separate *Clear* link resets the selection. |
| On touch devices the mobile menu sometimes didn't open: an emulated hover made the fixed header jump, so the tap landed on the hero. | The header keeps the same position in its solid state. Hover only counts on devices with a real pointer, and the offset below the announcement and admin bar is measured live. |
| *Refresh images* fatal error ("Cannot access offset of type string on string"). | The backup-sizes meta is now passed as an array to `wp_delete_attachment_files()`. |
| The contact form reported an error when the server could not send mail. | Every enquiry is now saved to a private **Enquiries** post type before mailing, so nothing is lost if mail fails. |
| A rate-limited contact or newsletter submission showed the misleading "could not be sent" message. | Added a separate *limited* status with a clear "please try again in a few minutes" message. |
| Duplicate HTML ids (WooCommerce's `…describedby_{product ID}`) when one product appears in two rails, plus empty description spans on simple products. | The description is folded into the button's `aria-label`. The ids are gone and no information is lost. |
| Prices were invisible on the dark Signature band. The collection overlay was murky. Category names wrapped badly. Gifting tiers ran together. The wishlist heart sat on its own row. The phone hero jewel collided with the headline. The Signature text overlapped its image on phones. The block cart button was underlined. | Fixed in CSS, or by re-composing the placeholder art. Each fix was verified with a screenshot. |

## 6. Imagery: placeholders, by request

Per your instructions, **no AI image credits (Higgsfield) were used**, and you will supply the photography. All 123 images are
text-free vector still-life placeholders, rendered to WebP by `tools/placeholders/generate.js`. They show the layout, crops and loading behaviour; they are not
product photography. `IMAGE-BRIEF.md` lists every file name, size and shot direction, and README §3 explains the no-code swap.

## 7. Known limitations (not hidden)

- **Payments were not exercised.** The test store has no payment gateway enabled, so checkout shows WooCommerce's own "no payment methods available"
  notice and no order was placed. The theme does not alter gateways or order processing, so any standard WooCommerce gateway (Stripe,
  PayPal, bank transfer…) should work, but this was not tested here.
- **Email delivery** could not be tested because the sandbox has no mail server. Enquiries are stored in the database regardless, and the saving was verified.
- **No PageSpeed or Lighthouse score is claimed.** Nothing was measured on production hosting. The minified and gzipped CSS totals about 17 KB
  (main.css 10.2 KB and woocommerce.css 7.1 KB). The minified and gzipped JS totals about 7.8 KB (main.js 2.7 KB and shop.js 5.1 KB).
- **Product comparison** (optional in the brief) was **not** implemented.
- **Accessibility** was checked with automated basic checks and by keyboard, not with a screen-reader audit or a full WCAG conformance review.
- **Browsers:** automated runs used Chromium only. Firefox and Safari were not run. The dialogs and transitions use
  Baseline features and degrade to instant open and close where `@starting-style` or `transition-behavior` aren't supported. Scroll reveals use
  scroll-driven animations where available, with an IntersectionObserver fallback.
- **SEO plugins:** compatibility with Yoast, Rank Math, SEOPress and AIOSEO is implemented by detecting them and turning off the theme's schema and OG output,
  and the breadcrumbs defer to them. Those plugins were not installed in the test site.
- **Demo-import side effects on an existing site:** the default "Hello world!" post is left alone, because the importer never deletes anything. The demo privacy
  page imported as `privacy-policy-2` because WordPress already had a privacy page with that slug.
- The theme declares `Requires PHP: 8.1` and was tested on PHP 8.3. It is compatible with PHP 8.2 and later, as the brief requires.

## 8. Security summary

- Every form and AJAX endpoint checks a nonce. The admin actions also check `manage_options`.
- Input is sanitised with `sanitize_*` and `absint`, and output is escaped with `esc_*` and `wp_kses_post`.
- Wishlist IDs are validated as published products.
- The contact and newsletter forms have a honeypot field and per-IP rate limits.
- The CSV export is nonce-protected and capability-checked.
- The theme sends `nosniff`, `Referrer-Policy` and `X-Frame-Options` headers, and blocks `?author=` enumeration.
- There are no third-party requests: fonts and icons are self-hosted or inline.
