const { chromium, devices } = require('playwright');
const base = process.env.SITE_URL || 'http://localhost:8080/site';
const results = [];
const ok = (name, pass, info = '') => { results.push(`${pass ? 'PASS' : 'FAIL'}  ${name}${info ? ' — ' + info : ''}`); };

(async () => {
  const b = await chromium.launch();
  try {
  const ctx = await b.newContext({ viewport: { width: 1440, height: 900 } });
  const p = await ctx.newPage();
  const errors = []; globalThis.errsRef = errors;
  p.on('pageerror', e => errors.push('pageerror ' + p.url() + ': ' + e.message));
  p.on('console', m => { if (m.type() === 'error') errors.push('console ' + p.url() + ': ' + m.text()); });

  // 1. Variable product: swatches, add to bag via AJAX, drawer.
  await p.goto(base + '/product/lumiere-oval-solitaire/', { waitUntil: 'networkidle' });
  const swatches = await p.locator('.ma-swatch').count();
  ok('Swatches rendered from native selects', swatches >= 9, swatches + ' buttons');
  await p.locator('.ma-swatches[data-swatch-type="metal"] .ma-swatch', { hasText: 'Yellow' }).click();
  await p.locator('.ma-swatches[data-swatch-type="size"] .ma-swatch', { hasText: '52' }).click();
  await p.waitForFunction(() => Number(document.querySelector('input[name="variation_id"]').value) > 0);
  const price = await p.locator('.woocommerce-variation-price').innerText();
  ok('Variation resolved with price', /8,400/.test(price), price.trim());
  await p.locator('.ma-product .single_add_to_cart_button').click();
  await p.waitForSelector('#ma-cart-drawer[open]', { timeout: 10000 }).catch(() => {});
  const drawerOpen = await p.locator('#ma-cart-drawer[open]').count();
  ok('AJAX add to bag opens drawer', drawerOpen === 1);
  const drawerText = await p.locator('#ma-cart-drawer').innerText();
  ok('Drawer lists the variation', /Lumière Oval Solitaire/.test(drawerText) && /52/.test(drawerText), drawerText.split('\n').slice(0, 8).join(' | '));
  const count = await p.locator('.site-header .ma-cart-count').innerText();
  ok('Header bag count updated by fragments', count.trim() === '1', 'count=' + count);
  ok('Page did not reload (URL unchanged)', p.url().includes('/product/lumiere-oval-solitaire/'));

  // 2. Drawer quantity +, then remove.
  await p.locator('.ma-drawer-cart [data-step="1"]').first().click();
  await p.waitForFunction(() => document.querySelector('.ma-drawer-cart .ma-qty__value')?.textContent.trim() === '2', null, { timeout: 10000 }).catch(() => {});
  ok('Drawer quantity increase', (await p.locator('.ma-drawer-cart .ma-qty__value').first().innerText()).trim() === '2');
  ok('Count follows quantity', (await p.locator('.site-header .ma-cart-count').innerText()).trim() === '2');
  await p.locator('.ma-drawer-cart [data-remove]').first().click();
  await p.waitForSelector('.ma-drawer-cart .ma-empty-state', { timeout: 10000 }).catch(() => {});
  ok('Drawer remove empties bag', await p.locator('.ma-drawer-cart .ma-empty-state').count() === 1);
  await p.keyboard.press('Escape');
  await p.waitForTimeout(800);
  ok('Escape closes drawer', await p.locator('#ma-cart-drawer[open]').count() === 0);

  // 3. Simple product from the shop grid (native WooCommerce AJAX button).
  await p.goto(base + '/shop/', { waitUntil: 'networkidle' });
  const simple = p.locator('.ma-card .ajax_add_to_cart').first();
  const hasSimple = await simple.count();
  if (hasSimple) {
    await simple.scrollIntoViewIfNeeded();
    await simple.locator('xpath=ancestor::li[1]').hover();
    await simple.click();
    await p.waitForSelector('#ma-cart-drawer[open]', { timeout: 10000 }).catch(() => {});
    ok('Loop AJAX add to cart opens drawer', await p.locator('#ma-cart-drawer[open]').count() === 1);
    await p.keyboard.press('Escape');
  } else ok('Loop AJAX add to cart', false, 'no simple product button');

  // 4. Filters (no reload of JS state needed): yellow gold + price band.
  await p.goto(base + '/shop/', { waitUntil: 'networkidle' });
  const total = await p.locator('ul.products > li').count();
  await p.locator('[data-open="filters"]').click();
  await p.waitForSelector('#ma-filters[open]');
  await p.locator('#ma-filters input[name="filter_metal[]"][value="platinum"]').check();
  await Promise.all([p.waitForNavigation(), p.locator('#ma-filters button[type="submit"]').click()]);
  const url = p.url();
  const filtered = await p.locator('ul.products > li').count();
  ok('Filter URL uses WooCommerce layered-nav format', /filter_metal=platinum/.test(url) && /query_type_metal=or/.test(url), url.replace(base, ''));
  ok('Filtered results narrower', filtered > 0 && filtered < total, `${filtered} of ${total}`);
  ok('Active filter chip shown', await p.locator('.ma-toolbar__active .ma-chip').count() >= 1);
  // Server-side normalisation without JS (checkbox array syntax).
  await p.goto(base + '/shop/?filter_metal%5B%5D=rose-gold&query_type_metal=or&price_band=0-2000', { waitUntil: 'networkidle' });
  const noJs = await p.locator('ul.products > li').count();
  const prices = await p.locator('ul.products .price').allInnerTexts();
  ok('No-JS filter array + price band normalised', noJs > 0 && noJs < total, `${noJs} results`);

  // 5. Sorting.
  await p.goto(base + '/shop/?orderby=price', { waitUntil: 'networkidle' });
  const first = await p.locator('ul.products .price').first().innerText();
  ok('Sorting by price ascending', /\$?(9|1,)/.test(first), first);

  // 6. Wishlist.
  await p.goto(base + '/shop/', { waitUntil: 'networkidle' });
  const heart = p.locator('.ma-card [data-wishlist]').first();
  const pid = await heart.getAttribute('data-wishlist');
  await heart.click();
  await p.waitForFunction(id => document.querySelector(`[data-wishlist="${id}"]`).getAttribute('aria-pressed') === 'true', pid);
  await p.waitForTimeout(600);
  const wcount = await p.locator('[data-wish-count]').innerText();
  ok('Wishlist toggle + header count', wcount.trim() === '1', 'count=' + wcount);
  await p.goto(base + '/wishlist/', { waitUntil: 'networkidle' });
  ok('Wishlist page lists saved piece', await p.locator('.ma-wishlist .ma-card').count() === 1);
  await p.reload({ waitUntil: 'networkidle' });
  ok('Wishlist persists (cookie)', await p.locator(`.ma-wishlist [data-wishlist="${pid}"][aria-pressed="true"]`).count() === 1);

  // 7. Live search via Store API.
  await p.locator('[data-open="search"]').click();
  await p.waitForSelector('#ma-search[open]');
  await p.keyboard.type('solitaire');
  await p.waitForSelector('.ma-search__item', { timeout: 10000 }).catch(() => {});
  const hits = await p.locator('.ma-search__item').count();
  ok('Live search returns products', hits >= 2, hits + ' results');
  await p.keyboard.press('Escape');

  // 8. Native search results page.
  await p.goto(base + '/?s=pearl&post_type=product', { waitUntil: 'networkidle' });
  ok('Product search results page', await p.locator('ul.products > li').count() >= 1);

  // 9. Recently viewed.
  await p.goto(base + '/product/sillage-dome-ring/', { waitUntil: 'networkidle' });
  await p.goto(base + '/product/lumiere-tennis-bracelet/', { waitUntil: 'networkidle' });
  const rv = await p.locator('.ma-recently-viewed .ma-card').count();
  ok('Recently viewed section', rv >= 1, rv + ' items');

  // 10. Gallery: thumbs + lightbox.
  await p.goto(base + '/product/lumiere-oval-solitaire/', { waitUntil: 'networkidle' });
  await p.locator('[data-goto="2"]').click();
  await p.waitForTimeout(700);
  ok('Gallery thumbnail navigation', await p.locator('[data-goto="2"].is-active').count() === 1);
  await p.locator('[data-lightbox-open]').click();
  await p.waitForSelector('[data-lightbox][open]');
  const lbSrc = await p.locator('.ma-lightbox__img').getAttribute('src');
  ok('Lightbox opens with large image', /lumiere-oval-solitaire-3/.test(lbSrc), lbSrc.split('/').pop());
  await p.keyboard.press('ArrowRight');
  ok('Lightbox next', /-4/.test(await p.locator('.ma-lightbox__img').getAttribute('src')));
  await p.keyboard.press('Escape');

  // 11. Buy now goes to checkout; coupon; checkout renders.
  await p.locator('.ma-swatches[data-swatch-type="metal"] .ma-swatch', { hasText: 'Platinum' }).click();
  await p.locator('.ma-swatches[data-swatch-type="size"] .ma-swatch', { hasText: '54' }).click();
  await p.waitForFunction(() => Number(document.querySelector('input[name="variation_id"]').value) > 0);
  await Promise.all([p.waitForNavigation({ timeout: 20000 }), p.locator('.ma-buy-now').click()]);
  ok('Buy now redirects to checkout', /checkout/.test(p.url()), p.url().replace(base, ''));
  await p.waitForSelector('.wc-block-checkout, form.checkout', { timeout: 20000 }).catch(() => {});
  ok('Checkout renders (native WooCommerce)', await p.locator('.wc-block-checkout, form.checkout').count() >= 1);
  await p.goto(base + '/cart/', { waitUntil: 'networkidle' });
  await p.waitForSelector('.wc-block-cart, .woocommerce-cart-form', { timeout: 20000 }).catch(() => {});
  ok('Cart renders', await p.locator('.wc-block-cart, .woocommerce-cart-form').count() >= 1);
  // Apply coupon in block cart.
  const couponToggle = p.locator('.wc-block-components-totals-coupon-link, .wc-block-components-panel__button:has-text("coupon")').first();
  if (await couponToggle.count()) {
    await couponToggle.click();
    await p.locator('.wc-block-components-totals-coupon input').fill('AURELLE10');
    await p.locator('.wc-block-components-totals-coupon button').click();
    await p.waitForSelector('.wc-block-components-totals-discount, .wc-block-components-chip', { timeout: 15000 }).catch(() => {});
    ok('Coupon AURELLE10 applies', await p.locator('.wc-block-components-totals-discount').count() >= 1);
  } else ok('Coupon field present', false);
  await p.screenshot({ path: 'cart.png', fullPage: true });
  await p.goto(base + '/checkout/', { waitUntil: 'networkidle' });
  await p.waitForSelector('.wc-block-checkout', { timeout: 20000 }).catch(() => {});
  await p.waitForTimeout(1500);
  await p.screenshot({ path: 'checkout.png', fullPage: true });

  // 12. Account & contact form & newsletter.
  await p.goto(base + '/my-account/', { waitUntil: 'networkidle' });
  ok('My account login/register forms', await p.locator('form.woocommerce-form-login').count() === 1);
  await p.screenshot({ path: 'account.png', fullPage: true });
  await p.goto(base + '/contact/', { waitUntil: 'networkidle' });
  const form = p.locator('form.ma-contact-form');
  if (await form.count()) {
    await form.locator('[name="name"]').fill('Test Client');
    await form.locator('input[type="email"]').fill('client@example.com');
    await form.locator('textarea').fill('I would like to book a fitting for an engagement ring.');
    await Promise.all([p.waitForNavigation(), form.locator('button[type="submit"]').click()]);
    ok('Contact form submits', /ma_contact=sent/.test(p.url()), p.url().replace(base, ''));
  } else ok('Contact form present', false);
  await p.goto(base + '/about/', { waitUntil: 'networkidle' });
  const nl = p.locator('#ma-nl-footer, .ma-footer-newsletter form').first();
  await nl.locator('input[type="email"]').fill('letters@example.com');
  await Promise.all([p.waitForNavigation(), nl.locator('button[type="submit"]').click()]);
  ok('Newsletter subscribes', /ma_newsletter=ok/.test(p.url()), p.url().replace(base, ''));

  // 13. Mobile menu.
  const m = await b.newContext({ ...devices['iPhone 13'] });
  const mp = await m.newPage();
  mp.on('pageerror', e => errors.push('mobile pageerror: ' + e.message));
  await mp.goto(base + '/', { waitUntil: 'networkidle' });
  await mp.locator('.site-header__menu-toggle').click();
  await mp.waitForSelector('#ma-mobile-menu[open]');
  ok('Mobile menu opens', true);
  const toggle = mp.locator('.ma-mobile-nav .ma-submenu-toggle').first();
  await toggle.click();
  ok('Mobile submenu disclosure', (await toggle.getAttribute('aria-expanded')) === 'true');
  await mp.screenshot({ path: 'm_menu.png' });
  await mp.locator('#ma-mobile-menu [data-close]').click();
  await mp.waitForTimeout(800);
  ok('Mobile menu closes', await mp.locator('#ma-mobile-menu[open]').count() === 0);
  const overflow = await mp.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  ok('No horizontal overflow on phone homepage', !overflow);
  await mp.goto(base + '/product/aube-pave-halo-ring/', { waitUntil: 'networkidle' }).catch(() => {});
  for (let i = 0; i < 8; i++) { await mp.mouse.wheel(0, 300); await mp.waitForTimeout(120); }
  await mp.waitForTimeout(800);
  ok('Sticky add-to-bag appears on phone', await mp.locator('.ma-sticky-atc.is-visible').count() === 1);

  } catch (e) { results.push('CRASH ' + e.message.split('\n')[0]); }
  console.log(results.join('\n'));
  console.log('\nErrors:\n' + (globalThis.errsRef.join('\n') || 'none'));
  await b.close();
})();
