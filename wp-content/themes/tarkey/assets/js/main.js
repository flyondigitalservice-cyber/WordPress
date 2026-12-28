/* Tarkey storefront. No dependencies. */
(() => {
	'use strict';
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const cfg = window.tarkeyData || { ajax: '', text: {} };
	const say = cfg.text;
	const url = (endpoint) => cfg.ajax.replace('%%endpoint%%', endpoint);
	const store = {
		get(key) { try { return JSON.parse(localStorage.getItem(key)) || []; } catch (e) { return []; } },
		set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* private mode */ } },
	};

	let toastTimer;
	const toast = (message) => {
		const box = $('[data-toast]');
		if (!box) return;
		box.textContent = message;
		box.classList.add('is-on');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(() => box.classList.remove('is-on'), 2600);
	};

	const request = async (endpoint, data) => {
		const options = data ? { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' } : { credentials: 'same-origin' };
		const response = await fetch(url(endpoint), options);
		const json = await response.json();
		if (!json.success) throw new Error((json.data && json.data.message) || say.failed);
		return json.data;
	};
	const complain = (error) => toast(error instanceof SyntaxError || error instanceof TypeError ? say.failed : error.message);

	/* Dialogs */
	const open = (name) => {
		const dialog = document.getElementById(`drawer-${name}`);
		if (!dialog || dialog.open) return false;
		dialog.showModal();
		document.documentElement.style.overflow = 'hidden';
		return true;
	};
	$$('dialog').forEach((dialog) => {
		dialog.addEventListener('close', () => { document.documentElement.style.overflow = ''; });
		dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
	});

	/* Bag */
	const setCount = (count) => $$('[data-cart-count]').forEach((el) => { el.textContent = count; el.hidden = !count; });
	const drawBag = (payload) => {
		const body = $('[data-cart-body]');
		if (body) { body.innerHTML = payload.html; body.removeAttribute('aria-busy'); }
		setCount(payload.count);
	};
	let bagLoaded = false;
	const loadBag = () => request('tarkey_cart').then((payload) => { bagLoaded = true; drawBag(payload); }).catch(() => {});
	const addToBag = async (data, button) => {
		if (button) button.setAttribute('aria-busy', 'true');
		try {
			drawBag(await request('tarkey_add', data));
			bagLoaded = true;
			if (document.body.classList.contains('woocommerce-cart')) { location.reload(); return; }
			if (!open('cart')) toast(say.added);
		} catch (error) { complain(error); }
		if (button) button.removeAttribute('aria-busy');
	};
	/* WooCommerce sets this cookie only when the bag has something in it, so empty visits cost no request. */
	if (document.cookie.includes('woocommerce_items_in_cart')) loadBag();

	/* Wishlist */
	const loves = () => store.get('tarkey_loves');
	const paintLoves = () => {
		const list = loves();
		$$('[data-love]').forEach((el) => el.setAttribute('aria-pressed', String(list.includes(Number(el.dataset.love)))));
		$$('[data-love-count]').forEach((el) => { el.textContent = list.length; el.hidden = !list.length; });
	};
	const cards = async (ids) => {
		const response = await fetch(`${url('tarkey_cards')}${url('tarkey_cards').includes('?') ? '&' : '?'}ids=${ids.join(',')}`, { credentials: 'same-origin' });
		const json = await response.json();
		return json.data.html;
	};
	const drawWishlist = async () => {
		const box = $('[data-wishlist]');
		if (!box) return;
		const ids = loves();
		if (!ids.length) { box.innerHTML = ''; const p = document.createElement('p'); p.textContent = say.emptyLoves; box.append(p); return; }
		try { box.innerHTML = `<ul class="grid grid-4">${await cards(ids)}</ul>`; paintLoves(); } catch (e) { box.textContent = say.failed; }
	};

	/* Recently viewed */
	const drawRecent = async () => {
		const section = $('[data-recent]');
		if (!section) return;
		const current = Number($('[data-product]').dataset.product);
		const seen = store.get('tarkey_seen').filter((id) => id !== current);
		store.set('tarkey_seen', [current, ...seen].slice(0, 8));
		if (seen.length < 2) return;
		try {
			const html = await cards(seen.slice(0, 4));
			if (html.trim()) { $('[data-recent-list]').innerHTML = html; section.hidden = false; paintLoves(); }
		} catch (e) { /* the section stays hidden */ }
	};

	/* Shop: filters, sorting and paging without a full page load */
	const loadShop = async (address, push = true) => {
		const shop = $('[data-shop]');
		if (!shop) { location.href = address; return; }
		const panelOpen = $('.filters') && $('.filters').classList.contains('is-open');
		$('.shop-body', shop).setAttribute('aria-busy', 'true');
		try {
			const response = await fetch(address, { credentials: 'same-origin' });
			if (!response.ok) throw new Error();
			const page = new DOMParser().parseFromString(await response.text(), 'text/html');
			const next = $('[data-shop]', page);
			if (!next) throw new Error();
			shop.innerHTML = next.innerHTML;
			document.title = page.title;
			if (push) history.pushState({ shop: true }, '', address);
			if (panelOpen) { $('.filters').classList.add('is-open'); $('[data-filters-toggle]').setAttribute('aria-expanded', 'true'); }
			paintLoves();
			if (shop.getBoundingClientRect().top < -200) shop.scrollIntoView();
		} catch (e) { location.href = address; }
	};
	if ($('[data-shop]')) {
		history.replaceState({ shop: true }, '');
		addEventListener('popstate', (event) => { if (event.state && event.state.shop) loadShop(location.href, false); });
	}
	const formAddress = (form) => {
		const target = new URL(form.action);
		new FormData(form).forEach((value, key) => { if (value !== '') target.searchParams.set(key, value); });
		return target.href;
	};

	/* Clicks */
	document.addEventListener('click', (event) => {
		const hit = (selector) => event.target.closest(selector);
		let el;
		if ((el = hit('[data-close]'))) { el.closest('dialog').close(); return; }
		if ((el = hit('[data-open]'))) {
			const name = el.dataset.open;
			if (name === 'cart' && document.body.classList.contains('woocommerce-cart')) return;
			if (event.ctrlKey || event.metaKey) return;
			event.preventDefault();
			open(name);
			if (name === 'cart' && !bagLoaded) loadBag();
			if (name === 'search') $('#site-search').focus();
			return;
		}
		if ((el = hit('[data-love]'))) {
			const id = Number(el.dataset.love);
			const list = loves();
			const has = list.includes(id);
			store.set('tarkey_loves', has ? list.filter((x) => x !== id) : [id, ...list]);
			paintLoves();
			toast(has ? say.removed : say.saved);
			if (has) drawWishlist();
			return;
		}
		if ((el = hit('[data-sizes]'))) {
			const panel = el.parentElement.querySelector('.card-sizes');
			const on = panel.classList.toggle('is-open');
			el.setAttribute('aria-expanded', String(on));
			el.hidden = on;
			return;
		}
		if ((el = hit('[data-add]'))) { addToBag({ product_id: el.dataset.add, variation_id: el.dataset.variation, quantity: 1 }, el); return; }
		if ((el = hit('[data-qty]'))) {
			$('[data-cart-body]').setAttribute('aria-busy', 'true');
			request('tarkey_qty', { key: el.dataset.qty, quantity: el.dataset.to }).then(drawBag).catch((error) => { $('[data-cart-body]').removeAttribute('aria-busy'); complain(error); });
			return;
		}
		if ((el = hit('[data-step]'))) {
			const input = el.parentElement.querySelector('input');
			input.value = Math.min(99, Math.max(1, (Number(input.value) || 1) + Number(el.dataset.step)));
			return;
		}
		if ((el = hit('[data-filters-toggle]'))) {
			const on = $('.filters').classList.toggle('is-open');
			el.setAttribute('aria-expanded', String(on));
			return;
		}
		if ((el = hit('[data-shop] a[data-filter], [data-shop] .woocommerce-pagination a')) && !event.ctrlKey && !event.metaKey) { event.preventDefault(); loadShop(el.href); return; }
		if ((el = hit('[data-thumb]'))) {
			const track = $('[data-track]');
			track.scrollTo({ left: track.clientWidth * Number(el.dataset.thumb), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
			return;
		}
		if ((el = hit('[data-zoom]')) && !event.ctrlKey && !event.metaKey) {
			event.preventDefault();
			const image = $('[data-zoom-img]');
			image.src = el.href;
			image.alt = $('img', el).alt;
			open('zoom');
			return;
		}
		if ((el = hit('[data-zoom-img]'))) { el.closest('dialog').close(); return; }
		if (hit('[data-stick-add]')) {
			const form = $('[data-buy]');
			form.requestSubmit($('.buy-row .btn', form));
		}
	});
	document.addEventListener('change', (event) => {
		if (event.target.closest('[data-sort]')) loadShop(formAddress(event.target.form));
	});
	document.addEventListener('submit', (event) => {
		const price = event.target.closest('[data-price]');
		if (price) { event.preventDefault(); loadShop(formAddress(price)); }
	});

	/* Live search */
	const search = $('#site-search');
	if (search) {
		let timer, last = 0;
		search.addEventListener('input', () => {
			clearTimeout(timer);
			timer = setTimeout(async () => {
				const box = $('[data-search-results]');
				const q = search.value.trim();
				if (q.length < 2) { box.replaceChildren(); return; }
				const turn = ++last;
				try {
					const base = url('tarkey_search');
					const json = await (await fetch(`${base}${base.includes('?') ? '&' : '?'}q=${encodeURIComponent(q)}`, { credentials: 'same-origin' })).json();
					if (turn !== last) return;
					if (!json.data.length) { const p = document.createElement('p'); p.textContent = say.noResults; box.replaceChildren(p); return; }
					box.replaceChildren(...json.data.map((item) => {
						const a = document.createElement('a');
						a.className = 'search-hit';
						a.href = item.url;
						const img = new Image();
						img.src = item.image; img.alt = ''; img.width = 64; img.height = 80;
						const text = document.createElement('div');
						const name = document.createElement('strong');
						name.textContent = item.name;
						const cost = document.createElement('span');
						cost.textContent = item.price;
						text.append(name, cost);
						a.append(img, text);
						return a;
					}));
				} catch (e) { /* the form still submits to the results page */ }
			}, 220);
		});
	}

	/* The rail */
	const rail = $('[data-rail]');
	if (rail) {
		const shirts = $$('.hang', rail);
		const pull = (shirt) => shirts.forEach((item) => {
			const on = item === shirt;
			item.classList.toggle('is-out', on);
			$('.hang-pull', item).setAttribute('aria-pressed', String(on));
		});
		shirts.forEach((shirt) => {
			const button = $('.hang-pull', shirt);
			button.addEventListener('pointerenter', (event) => { if (event.pointerType === 'mouse') pull(shirt); });
			button.addEventListener('click', () => pull(shirt));
			button.addEventListener('focus', () => { if (button.matches(':focus-visible')) pull(shirt); });
			button.addEventListener('keydown', (event) => {
				const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
				const next = step && shirts[shirts.indexOf(shirt) + step];
				if (next) { event.preventDefault(); $('.hang-pull', next).focus(); }
			});
		});
		const scroller = $('[data-rail-scroll]');
		const start = $('.hang.is-out', rail);
		const centre = () => { if (start && scroller.scrollWidth > scroller.clientWidth) scroller.scrollLeft = start.offsetLeft + start.offsetWidth / 2 - scroller.clientWidth / 2 + 24; };
		centre();
		addEventListener('load', centre, { once: true });
	}

	/* Product page */
	const form = $('[data-buy]');
	if (form) {
		const note = $('[data-size-note]', form);
		form.addEventListener('change', (event) => {
			if (event.target.name !== 'attribute_pa_size') return;
			const left = Number(event.target.dataset.left);
			note.className = 'size-note';
			note.textContent = event.target.dataset.left && left > 0 && left <= 3 ? `Only ${left} left in this size` : '';
		});
		form.addEventListener('invalid', (event) => {
			if (event.target.name !== 'attribute_pa_size') return;
			event.preventDefault();
			note.className = 'size-note is-bad';
			note.textContent = say.pickSize;
			$('.sizes', form).scrollIntoView({ block: 'center' });
		}, true);
		form.addEventListener('submit', (event) => {
			const button = event.submitter;
			if (button && button.name === 'tarkey_buy_now') {
				const size = $('[name="attribute_pa_size"]:checked', form);
				if (size) {
					const hidden = document.createElement('input');
					hidden.type = 'hidden'; hidden.name = 'variation_id'; hidden.value = size.dataset.variation;
					form.append(hidden);
				}
				return;
			}
			event.preventDefault();
			const size = $('[name="attribute_pa_size"]:checked', form);
			addToBag({ product_id: $('[name="add-to-cart"]', form).value, variation_id: size ? size.dataset.variation : 0, quantity: $('[name="quantity"]', form).value }, button);
		});
		const stick = $('[data-stick]');
		const row = $('.buy-row', form);
		if (stick && row && 'IntersectionObserver' in window) {
			new IntersectionObserver(([entry]) => { stick.hidden = entry.isIntersecting || entry.boundingClientRect.top > 0; }).observe(row);
		}
	}
	const track = $('[data-track]');
	if (track) {
		track.addEventListener('scroll', () => {
			const index = Math.round(track.scrollLeft / track.clientWidth);
			$$('[data-thumb]').forEach((thumb, i) => (i === index ? thumb.setAttribute('aria-current', 'true') : thumb.removeAttribute('aria-current')));
		}, { passive: true });
	}

	/* Wholesale order sheet: running totals, and a copy kept in this browser until it is sent */
	const sheet = $('form[data-sheet]');
	if ($('[data-sheet-sent]')) store.set('tarkey_sheet', []);
	if (sheet) {
		const least = Number(sheet.dataset.sheet);
		const boxes = $$('.sheet-table input', sheet);
		const pieces = (list) => list.reduce((sum, box) => sum + Math.max(0, Math.trunc(Number(box.value)) || 0), 0);
		const total = () => {
			const all = pieces(boxes);
			$$('.sheet-table tbody tr', sheet).forEach((row) => { $('[data-sum]', row).textContent = pieces($$('input', row)) || ''; });
			$$('[data-sheet-total]', sheet).forEach((el) => { el.textContent = all; });
			const left = $('[data-sheet-left]', sheet);
			const short = least - all;
			const text = (short <= 0 ? say.sheetFull : (short === 1 ? say.sheetOne : say.sheetLeft)).replace('{left}', short).replace('{least}', least);
			if (left && left.textContent !== text) left.textContent = text;
			return all;
		};
		if (!pieces(boxes)) {
			store.get('tarkey_sheet').forEach(([name, value]) => {
				const box = boxes.find((item) => item.name === name);
				if (box && !box.disabled) box.value = value;
			});
		}
		sheet.addEventListener('input', (event) => {
			if (!boxes.includes(event.target)) return;
			total();
			store.set('tarkey_sheet', boxes.filter((box) => Number(box.value) > 0).map((box) => [box.name, box.value]));
		});
		sheet.addEventListener('submit', (event) => {
			const all = total();
			if (all && all >= least) return;
			event.preventDefault();
			toast(least ? $('[data-sheet-left]', sheet).textContent : say.sheetEmpty);
			(boxes.find((box) => !box.disabled && !box.value) || boxes[0]).focus();
		});
		total();
	}

	/* Order received: the panel says "confirmed" once WhatsApp has been opened */
	const confirmPanel = $('[data-confirm]');
	if (confirmPanel) $('form', confirmPanel).addEventListener('submit', () => setTimeout(() => confirmPanel.classList.add('is-done'), 400));

	paintLoves();
	drawWishlist();
	drawRecent();
})();
