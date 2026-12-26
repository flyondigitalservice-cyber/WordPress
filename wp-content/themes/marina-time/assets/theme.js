/* Marina Time 4 — boutique interactions */
(function () {
	'use strict';
	var doc = document.documentElement;
	var body = document.body;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* Header: overlay → solid on scroll */
	var header = document.querySelector('[data-header]');
	var announce = document.querySelector('.mt-announce');
	function setAnnounce() {
		if (announce) { doc.style.setProperty('--announce-h', announce.offsetHeight + 'px'); }
	}
	function onScroll() {
		if (!header) { return; }
		var limit = announce ? announce.offsetHeight : 0;
		header.classList.toggle('is-solid', window.scrollY > limit + 4);
	}
	setAnnounce();
	onScroll();
	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', function () { setAnnounce(); onScroll(); });

	/* Mobile navigation */
	var toggle = document.querySelector('.mt-menu-toggle');
	var nav = document.getElementById('mt-nav');
	function setNav(open) {
		if (!toggle || !nav) { return; }
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
		nav.classList.toggle('is-open', open);
		body.classList.toggle('mt-nav-open', open);
	}
	if (toggle) {
		toggle.addEventListener('click', function () { setNav(toggle.getAttribute('aria-expanded') !== 'true'); });
	}

	/* Brands mega menu (click / keyboard; hover handled in CSS on desktop) */
	document.querySelectorAll('.mt-nav__has-menu').forEach(function (item) {
		var trigger = item.querySelector('.mt-nav__trigger');
		if (!trigger) { return; }
		trigger.addEventListener('click', function () {
			var open = !item.classList.contains('is-open');
			item.classList.toggle('is-open', open);
			trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		document.addEventListener('click', function (e) {
			if (!item.contains(e.target) && item.classList.contains('is-open')) {
				item.classList.remove('is-open');
				trigger.setAttribute('aria-expanded', 'false');
			}
		});
	});

	/* Search dialog */
	var search = document.getElementById('mt-search');
	document.querySelectorAll('[data-open-search]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (!search) { return; }
			if (typeof search.showModal === 'function') { search.showModal(); } else { search.setAttribute('open', ''); }
			var input = search.querySelector('input[type=search]');
			if (input) { setTimeout(function () { input.focus(); }, 50); }
		});
	});
	document.querySelectorAll('[data-close-search]').forEach(function (btn) {
		btn.addEventListener('click', function () { if (search) { search.close ? search.close() : search.removeAttribute('open'); } });
	});

	/* Shop filter drawer (mobile) */
	var filters = document.getElementById('mt-filters');
	var scrim = document.querySelector('.mt-filters__scrim');
	function setFilters(open) {
		if (!filters) { return; }
		filters.classList.toggle('is-open', open);
		if (scrim) { scrim.hidden = !open; }
		body.classList.toggle('mt-nav-open', open);
	}
	document.querySelectorAll('[data-open-filters]').forEach(function (b) { b.addEventListener('click', function () { setFilters(true); }); });
	document.querySelectorAll('[data-close-filters]').forEach(function (b) { b.addEventListener('click', function () { setFilters(false); }); });

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			setNav(false);
			setFilters(false);
			document.querySelectorAll('.mt-nav__has-menu.is-open').forEach(function (i) { i.classList.remove('is-open'); });
		}
	});

	/* Hero showcase */
	var hero = document.querySelector('[data-hero]');
	if (hero) {
		var slides = hero.querySelectorAll('.mt-hero__slide');
		var current = hero.querySelector('[data-hero-current]');
		var index = 0;
		var go = function (n) {
			index = (n + slides.length) % slides.length;
			slides.forEach(function (s, i) {
				var on = i === index;
				s.classList.toggle('is-active', on);
				s.setAttribute('aria-hidden', on ? 'false' : 'true');
				s.querySelectorAll('a').forEach(function (a) { a.tabIndex = on ? 0 : -1; });
			});
			if (current) { current.textContent = String(index + 1).padStart(2, '0'); }
		};
		var prev = hero.querySelector('[data-hero-prev]');
		var next = hero.querySelector('[data-hero-next]');
		if (prev) { prev.addEventListener('click', function () { go(index - 1); }); }
		if (next) { next.addEventListener('click', function () { go(index + 1); }); }
		hero.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { go(index - 1); }
			if (e.key === 'ArrowRight') { go(index + 1); }
		});
	}

	/* New-arrival tabs filter by house */
	document.querySelectorAll('[data-tabs]').forEach(function (group) {
		var panel = group.closest('section').querySelector('[data-tab-panel]');
		if (!panel) { return; }
		var empty = panel.querySelector('.mt-empty');
		group.querySelectorAll('button').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var tab = btn.getAttribute('data-tab');
				group.querySelectorAll('button').forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				var shown = 0;
				panel.querySelectorAll('.mt-card').forEach(function (card) {
					var match = tab === 'all' || card.getAttribute('data-brand') === tab;
					card.classList.toggle('is-hidden', !match);
					if (match) { shown++; }
				});
				if (empty) { empty.hidden = shown > 0; }
			});
		});
	});

	/* Reveal on scroll */
	var items = document.querySelectorAll('.reveal');
	if (reduce || !('IntersectionObserver' in window)) {
		items.forEach(function (el) { el.classList.add('is-in'); });
	} else {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-in');
					io.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		items.forEach(function (el) { io.observe(el); });
	}
})();

/* Marina Time 5 — slider, rails, product page helpers */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------- Campaign slider (v6: one slide per view, aligned to the grid) ---------- */
	document.querySelectorAll('[data-slider]').forEach(function (root) {
		var track = root.querySelector('[data-slider-track]');
		var slides = Array.prototype.slice.call(root.querySelectorAll('[data-slide]'));
		var dots = Array.prototype.slice.call(root.querySelectorAll('[data-slider-dot]'));
		var current = root.querySelector('[data-slider-current]');
		var pauseBtn = root.querySelector('[data-slider-pause]');
		if (!track || slides.length < 2) { return; }
		var index = 0, timer = null, delay = 6000, userPaused = false, hoverPaused = false, visible = true;
		var autoplay = root.getAttribute('data-autoplay') === '1' && !reduce;
		root.style.setProperty('--mt-slide-ms', delay + 'ms');

		function playing() { return autoplay && !userPaused && !hoverPaused && visible && !document.hidden; }
		function setActive(i) {
			index = i;
			slides.forEach(function (s, n) {
				var on = n === i;
				s.classList.toggle('is-active', on);
				s.setAttribute('aria-hidden', on ? 'false' : 'true');
				s.querySelectorAll('a').forEach(function (a) { a.tabIndex = on ? 0 : -1; });
			});
			dots.forEach(function (d, n) { if (n === i) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); } });
			if (current) { current.textContent = String(i + 1).padStart(2, '0'); }
		}
		function progress() {
			root.classList.remove('is-playing'); void root.offsetWidth;
			if (playing()) { root.classList.add('is-playing'); }
		}
		function schedule() {
			clearTimeout(timer);
			if (playing()) { timer = setTimeout(function () { go(index + 1); }, delay); }
			progress();
		}
		function go(i) {
			i = (i + slides.length) % slides.length;
			track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft, behavior: reduce ? 'auto' : 'smooth' });
			setActive(i); schedule();
		}
		var prev = root.querySelector('[data-slider-prev]'), next = root.querySelector('[data-slider-next]');
		if (prev) { prev.addEventListener('click', function () { go(index - 1); }); }
		if (next) { next.addEventListener('click', function () { go(index + 1); }); }
		dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); }); });
		if (pauseBtn) {
			pauseBtn.addEventListener('click', function () {
				userPaused = !userPaused;
				pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
				pauseBtn.setAttribute('aria-label', userPaused ? 'Play slideshow' : 'Pause slideshow');
				schedule();
			});
		}
		var frame = root.querySelector('.mt-slider__frame') || root;
		frame.addEventListener('mouseenter', function () { hoverPaused = true; schedule(); });
		frame.addEventListener('mouseleave', function () { hoverPaused = false; schedule(); });
		root.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { go(index - 1); }
			if (e.key === 'ArrowRight') { go(index + 1); }
		});
		var raf = null;
		track.addEventListener('scroll', function () {
			if (raf) { cancelAnimationFrame(raf); }
			raf = requestAnimationFrame(function () {
				var i = Math.round(track.scrollLeft / track.clientWidth);
				if (i !== index && slides[i]) { setActive(i); schedule(); }
			});
		}, { passive: true });
		track.addEventListener('touchstart', function () { hoverPaused = true; schedule(); }, { passive: true });
		track.addEventListener('touchend', function () { setTimeout(function () { hoverPaused = false; schedule(); }, 3500); }, { passive: true });
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (en) { visible = en[0].isIntersecting; schedule(); }, { threshold: 0.3 }).observe(root);
		}
		document.addEventListener('visibilitychange', schedule);
		setActive(0);
		schedule();
	});

	/* ---------- Product rails ---------- */
	document.querySelectorAll('[data-rail]').forEach(function (rail) {
		var list = rail.querySelector('ul.products');
		var scope = rail.closest('section') || rail.parentElement;
		var prev = scope.querySelector('[data-rail-prev]');
		var next = scope.querySelector('[data-rail-next]');
		if (!list) { return; }
		function update() {
			var max = list.scrollWidth - list.clientWidth - 2;
			if (prev) { prev.disabled = list.scrollLeft <= 2; }
			if (next) { next.disabled = list.scrollLeft >= max; }
			var hide = max <= 0;
			[prev, next].forEach(function (b) { if (b) { b.style.visibility = hide ? 'hidden' : ''; } });
		}
		function step(dir) { list.scrollBy({ left: dir * list.clientWidth * 0.9, behavior: reduce ? 'auto' : 'smooth' }); }
		if (prev) { prev.addEventListener('click', function () { step(-1); }); }
		if (next) { next.addEventListener('click', function () { step(1); }); }
		list.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		rail.addEventListener('mt:filtered', function () { list.scrollLeft = 0; update(); });
		update();
	});
	/* Tabs inside rails reset the scroll */
	document.querySelectorAll('[data-tabs] button').forEach(function (b) {
		b.addEventListener('click', function () {
			var sec = b.closest('section');
			var rail = sec && sec.querySelector('[data-rail]');
			if (rail) { rail.dispatchEvent(new Event('mt:filtered')); }
		});
	});

	/* ---------- Quantity stepper ---------- */
	document.querySelectorAll('form.cart .quantity').forEach(function (q) {
		var input = q.querySelector('input.qty');
		if (!input || input.type === 'hidden' || q.querySelector('.mt-qty')) { return; }
		var wrap = document.createElement('div');
		wrap.className = 'mt-qty';
		var minus = document.createElement('button');
		minus.type = 'button'; minus.textContent = '−'; minus.setAttribute('aria-label', 'Decrease quantity');
		var plus = document.createElement('button');
		plus.type = 'button'; plus.textContent = '+'; plus.setAttribute('aria-label', 'Increase quantity');
		input.parentNode.insertBefore(wrap, input);
		wrap.appendChild(minus); wrap.appendChild(input); wrap.appendChild(plus);
		function bump(d) {
			var min = parseFloat(input.min) || 1;
			var max = parseFloat(input.max) || Infinity;
			var stepv = parseFloat(input.step) || 1;
			var v = (parseFloat(input.value) || min) + d * stepv;
			input.value = Math.min(max, Math.max(min, v));
			input.dispatchEvent(new Event('change', { bubbles: true }));
		}
		minus.addEventListener('click', function () { bump(-1); });
		plus.addEventListener('click', function () { bump(1); });
	});

	/* ---------- Sticky add-to-bag ---------- */
	var sticky = document.querySelector('[data-sticky-buy]');
	var form = document.querySelector('.single-product form.cart');
	if (sticky && form && 'IntersectionObserver' in window) {
		var btn = sticky.querySelector('[data-sticky-add]');
		new IntersectionObserver(function (entries) {
			var e = entries[0];
			var show = !e.isIntersecting && e.boundingClientRect.top < 0;
			sticky.classList.toggle('is-visible', show);
			sticky.setAttribute('aria-hidden', show ? 'false' : 'true');
			if (btn) { btn.tabIndex = show ? 0 : -1; }
			document.body.classList.toggle('has-sticky-buy', show);
		}).observe(form);
		if (btn) {
			btn.addEventListener('click', function () {
				var add = form.querySelector('.single_add_to_cart_button');
				if (add) { add.click(); }
			});
		}
	}

	/* ---------- Copy link ---------- */
	document.querySelectorAll('[data-copy-link]').forEach(function (b) {
		b.addEventListener('click', function () {
			var url = b.getAttribute('data-copy-link');
			var done = function () { var t = b.textContent; b.textContent = 'Link copied'; setTimeout(function () { b.textContent = t; }, 1800); };
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(done, function () { window.prompt('Copy this link', url); });
			} else { window.prompt('Copy this link', url); }
		});
	});

	/* ---------- Recently viewed (stored only in this browser) ---------- */
	var KEY = 'mt_recently_viewed';
	var list = [];
	try { list = JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { list = []; }
	var currentId = null;
	var dataEl = document.getElementById('mt-viewed-data');
	if (dataEl) {
		try {
			var item = JSON.parse(dataEl.textContent);
			currentId = item.id;
			list = list.filter(function (x) { return x && x.id !== item.id; });
			list.unshift(item);
			list = list.slice(0, 12);
			try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {}
		} catch (e) {}
	}
	document.querySelectorAll('[data-recent]').forEach(function (sec) {
		var ul = sec.querySelector('[data-recent-list]');
		var items = list.filter(function (x) { return x && x.id !== currentId && x.url; }).slice(0, 6);
		if (!ul || !items.length) { return; }
		items.forEach(function (x) {
			var li = document.createElement('li');
			var a = document.createElement('a'); a.href = x.url;
			var im = document.createElement('span'); im.className = 'mt-recent__img';
			if (x.img) { var img = document.createElement('img'); img.src = x.img; img.alt = ''; img.loading = 'lazy'; im.appendChild(img); }
			var br = document.createElement('span'); br.className = 'mt-recent__brand'; br.textContent = x.brand || '';
			var ti = document.createElement('span'); ti.className = 'mt-recent__title'; ti.textContent = x.title || '';
			var pr = document.createElement('span'); pr.className = 'mt-recent__price'; pr.textContent = x.price || '';
			a.appendChild(im); a.appendChild(br); a.appendChild(ti); a.appendChild(pr);
			li.appendChild(a); ul.appendChild(li);
		});
		sec.hidden = false;
	});
})();


/* Marina Time 6 — stories, watch finder, wishlist */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function store(key, val) {
		try {
			if (val === undefined) { return JSON.parse(localStorage.getItem(key) || 'null'); }
			localStorage.setItem(key, JSON.stringify(val));
		} catch (e) { return null; }
	}
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text) { e.textContent = text; } return e; }

	/* ---------- Stories ---------- */
	var dataEl = document.getElementById('mt-stories-data');
	var viewer = document.getElementById('mt-story');
	if (dataEl && viewer) {
		var stories = [];
		try { stories = JSON.parse(dataEl.textContent) || []; } catch (e) {}
		var seen = store('mt_seen_stories') || [];
		var bars = viewer.querySelector('[data-story-bars]');
		var img = viewer.querySelector('[data-story-img]');
		var text = viewer.querySelector('[data-story-text]');
		var label = viewer.querySelector('[data-story-label]');
		var cta = viewer.querySelector('[data-story-cta]');
		var s = 0, f = 0, timer = null, ms = 5000, lastFocus = null, paused = false;

		function markSeen(id) {
			if (seen.indexOf(id) === -1) { seen.push(id); store('mt_seen_stories', seen); }
			document.querySelectorAll('.mt-story-dot[data-story-id="' + id + '"]').forEach(function (d) { d.classList.add('is-seen'); });
		}
		seen.forEach(function (id) { document.querySelectorAll('.mt-story-dot[data-story-id="' + id + '"]').forEach(function (d) { d.classList.add('is-seen'); }); });

		function render() {
			var st = stories[s]; if (!st) { return close(); }
			var fr = st.frames[f];
			bars.innerHTML = '';
			st.frames.forEach(function (_, n) {
				var b = el('span', n < f ? 'is-done' : (n === f ? 'is-now' : '')); b.appendChild(el('i')); bars.appendChild(b);
			});
			viewer.style.setProperty('--story-ms', ms + 'ms');
			img.src = fr.img; text.textContent = fr.text || '';
			viewer.classList.toggle('is-product', !!fr.url);
			label.textContent = st.label;
			cta.textContent = fr.url ? 'View this watch' : st.cta; cta.href = fr.url || st.url;
			markSeen(st.id);
			clearTimeout(timer);
			if (!reduce && !paused) { timer = setTimeout(nextFrame, ms); }
			for (var k = 1; k <= 2; k++) { var nf = st.frames[f + k] || (stories[s + 1] && stories[s + 1].frames[0]); if (nf) { (new Image()).src = nf.img; } }
		}
		function nextFrame() {
			if (f < stories[s].frames.length - 1) { f++; } else if (s < stories.length - 1) { s++; f = 0; } else { return close(); }
			render();
		}
		function prevFrame() {
			if (f > 0) { f--; } else if (s > 0) { s--; f = stories[s].frames.length - 1; } else { f = 0; }
			render();
		}
		function open(i) {
			lastFocus = document.activeElement;
			s = Math.max(0, Math.min(stories.length - 1, i)); f = 0; paused = false;
			viewer.hidden = false; document.body.classList.add('mt-story-open');
			render();
			viewer.querySelector('[data-story-close]').focus();
		}
		function close() {
			clearTimeout(timer); viewer.hidden = true; document.body.classList.remove('mt-story-open');
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		}
		document.querySelectorAll('[data-story-open]').forEach(function (b) {
			b.addEventListener('click', function () { open(parseInt(b.getAttribute('data-story-open'), 10) || 0); });
		});
		viewer.querySelector('[data-story-close]').addEventListener('click', close);
		viewer.querySelector('[data-story-next]').addEventListener('click', nextFrame);
		viewer.querySelector('[data-story-prev]').addEventListener('click', prevFrame);
		var stage = viewer.querySelector('.mt-story-viewer__stage');
		function hold(on) { paused = on; viewer.classList.toggle('is-paused', on); clearTimeout(timer); if (!on && !reduce) { timer = setTimeout(nextFrame, ms / 2); } }
		stage.addEventListener('pointerdown', function () { hold(true); });
		stage.addEventListener('pointerup', function () { hold(false); });
		var sy = null;
		stage.addEventListener('touchstart', function (e) { sy = e.touches[0].clientY; }, { passive: true });
		stage.addEventListener('touchend', function (e) { if (sy !== null && e.changedTouches[0].clientY - sy > 90) { close(); } sy = null; }, { passive: true });
		document.addEventListener('keydown', function (e) {
			if (viewer.hidden) { return; }
			if (e.key === 'Escape') { close(); }
			if (e.key === 'ArrowRight') { nextFrame(); }
			if (e.key === 'ArrowLeft') { prevFrame(); }
		});
	}

	/* ---------- Watch finder ---------- */
	var finder = document.querySelector('[data-finder]');
	var fdata = document.getElementById('mt-finder-data');
	if (finder && fdata) {
		var cfg = {}; try { cfg = JSON.parse(fdata.textContent) || {}; } catch (e) {}
		var items = [], request = null;
		/* The product list is large, so fetch it only when the finder is close or used */
		var load = function () {
			if (!request) {
				request = fetch(cfg.api, { credentials: 'same-origin' })
					.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
					.then(function (list) { items = list; })
					.catch(function (e) { request = null; throw e; });
			}
			return request;
		};
		if ('IntersectionObserver' in window) {
			var near = new IntersectionObserver(function (en) {
				if (en[0].isIntersecting) { near.disconnect(); load().catch(function () {}); }
			}, { rootMargin: '300px 0px' });
			near.observe(finder);
		}
		var qs = Array.prototype.slice.call(finder.querySelectorAll('[data-q]'));
		var steps = finder.querySelectorAll('.mt-finder__steps li');
		var result = finder.querySelector('[data-finder-result]');
		var back = finder.querySelector('[data-finder-back]');
		var answers = {}, step = 0;
		function show(n) {
			step = n;
			qs.forEach(function (q, i) { q.classList.toggle('is-on', i === n); });
			steps.forEach(function (li, i) { li.classList.toggle('is-on', i === n || (n >= qs.length && i === qs.length - 1)); li.classList.toggle('is-done', i < n); });
			result.hidden = n < qs.length;
			back.hidden = n === 0;
			if (n >= qs.length) {
				var count = finder.querySelector('[data-finder-count]');
				count.textContent = 'Finding your matches…';
				finder.querySelector('[data-finder-list]').innerHTML = '';
				link(false);
				load().then(function () { if (step >= qs.length) { results(); } })
					.catch(function () { count.textContent = 'See every watch that fits your answers.'; });
			}
		}
		function match(it) {
			if (answers.type && it.type.indexOf(answers.type) === -1) { return false; }
			if (answers.strap) { var ok = answers.strap.split(',').some(function (v) { return it.strap.indexOf(v) !== -1; }); if (!ok) { return false; } }
			if (answers.budget) { var r = answers.budget.split('-'); var lo = +r[0] || 0, hi = r[1] ? +r[1] : Infinity; if (it.p < lo || it.p > hi) { return false; } }
			return true;
		}
		function results() {
			var hits = items.filter(match);
			var relaxed = false;
			if (!hits.length) { relaxed = true; hits = items.filter(function (it) { return !answers.type || it.type.indexOf(answers.type) !== -1; }); }
			finder.querySelector('[data-finder-count]').textContent = relaxed
				? 'No exact match yet — here are the closest pieces.'
				: (hits.length === 1 ? 'We found 1 match for you.' : 'We found ' + hits.length + ' matches for you.');
			var list = finder.querySelector('[data-finder-list]'); list.innerHTML = '';
			hits.slice(0, 4).forEach(function (it) {
				var li = el('li'), a = el('a'); a.href = it.url;
				if (it.img) { var im = el('img'); im.src = it.img; im.alt = ''; im.loading = 'lazy'; a.appendChild(im); }
				a.appendChild(el('span', 'b', it.brand)); a.appendChild(el('span', 't', it.title)); a.appendChild(el('span', 'p', it.price));
				li.appendChild(a); list.appendChild(li);
			});
			link(relaxed);
		}
		function link(relaxed) {
			var u = new URL(cfg.shop, location.href);
			if (answers.type) { u.searchParams.set('filter_display-type', answers.type); }
			if (answers.strap && !relaxed) { u.searchParams.set('filter_strap', answers.strap); }
			if (answers.budget && !relaxed) { var r = answers.budget.split('-'); u.searchParams.set('min_price', r[0] || 0); if (r[1]) { u.searchParams.set('max_price', r[1]); } }
			finder.querySelector('[data-finder-link]').href = u.toString();
		}
		qs.forEach(function (q, i) {
			q.querySelectorAll('button').forEach(function (b) {
				b.addEventListener('click', function () {
					q.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-picked', x === b); });
					answers[q.getAttribute('data-q')] = b.getAttribute('data-v');
					setTimeout(function () { show(i + 1); }, reduce ? 0 : 160);
				});
			});
		});
		back.addEventListener('click', function () { show(Math.max(0, step - 1)); });
		finder.querySelector('[data-finder-reset]').addEventListener('click', function () {
			answers = {}; finder.querySelectorAll('.is-picked').forEach(function (b) { b.classList.remove('is-picked'); }); show(0);
		});
		show(0);
	}

	/* ---------- Wishlist (stored on this device) ---------- */
	var KEY = 'mt_wishlist';
	var wish = store(KEY) || [];
	var drawer = document.getElementById('mt-wishlist');
	function has(id) { return wish.some(function (w) { return w.id === id; }); }
	function sync() {
		document.querySelectorAll('[data-wish]').forEach(function (b) {
			var d; try { d = JSON.parse(b.getAttribute('data-wish')); } catch (e) { return; }
			b.setAttribute('aria-pressed', has(d.id) ? 'true' : 'false');
		});
		document.querySelectorAll('.mt-wish-count').forEach(function (c) { c.textContent = wish.length; c.hidden = !wish.length; });
		if (!drawer) { return; }
		var list = drawer.querySelector('[data-wish-list]'); list.innerHTML = '';
		drawer.querySelector('[data-wish-empty]').hidden = wish.length > 0;
		wish.forEach(function (w) {
			var li = el('li'), a = el('a'); a.href = w.url;
			var im = el('img'); im.src = w.img || ''; im.alt = ''; a.appendChild(im);
			var info = el('a'); info.href = w.url;
			info.appendChild(el('span', 'b', w.brand)); info.appendChild(el('span', 't', w.title)); info.appendChild(el('span', 'p', w.price));
			var rm = el('button', '', '×'); rm.type = 'button'; rm.setAttribute('aria-label', 'Remove ' + w.title);
			rm.addEventListener('click', function () { wish = wish.filter(function (x) { return x.id !== w.id; }); store(KEY, wish); sync(); });
			li.appendChild(a); li.appendChild(info); li.appendChild(rm); list.appendChild(li);
		});
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-wish]');
		if (!b) { return; }
		e.preventDefault();
		var d; try { d = JSON.parse(b.getAttribute('data-wish')); } catch (err) { return; }
		if (has(d.id)) { wish = wish.filter(function (w) { return w.id !== d.id; }); }
		else { wish.unshift(d); b.classList.remove('is-pop'); void b.offsetWidth; b.classList.add('is-pop'); }
		store(KEY, wish); sync();
	});
	var lastF = null;
	function openDrawer(on) {
		if (!drawer) { return; }
		if (on) { lastF = document.activeElement; }
		drawer.classList.toggle('is-open', on);
		drawer.setAttribute('aria-hidden', on ? 'false' : 'true');
		document.body.classList.toggle('mt-nav-open', on);
		if (on) { var c = drawer.querySelector('[data-close-wishlist]'); if (c) { c.focus(); } } else if (lastF && lastF.focus) { lastF.focus(); }
	}
	document.querySelectorAll('[data-open-wishlist]').forEach(function (b) { b.addEventListener('click', function () { openDrawer(true); }); });
	document.querySelectorAll('[data-close-wishlist]').forEach(function (b) { b.addEventListener('click', function () { openDrawer(false); }); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) { openDrawer(false); } });
	document.body.addEventListener('added_to_cart', sync);
	sync();
	/* WooCommerce AJAX re-renders cards (e.g. after add to cart): keep hearts in sync */
	if (window.jQuery) { window.jQuery(document.body).on('added_to_cart wc_fragments_refreshed', sync); }
})();

/* Marina Time 7 — carousel dots, live search */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* Carousel page dots */
	document.querySelectorAll('[data-carousel]').forEach(function (c) {
		var list = c.querySelector('[data-rail] ul');
		var dots = c.querySelector('[data-rail-dots]');
		var prev = c.querySelector('[data-rail-prev]');
		var next = c.querySelector('[data-rail-next]');
		if (!list || !dots) { return; }
		function pages() { return Math.max(1, Math.round(list.scrollWidth / list.clientWidth)); }
		function build() {
			dots.innerHTML = '';
			var n = pages();
			if (n < 2) { return; }
			for (var i = 0; i < n; i++) {
				var b = document.createElement('button');
				b.type = 'button'; b.tabIndex = -1;
				(function (k) { b.addEventListener('click', function () { list.scrollTo({ left: k * list.clientWidth, behavior: reduce ? 'auto' : 'smooth' }); }); })(i);
				dots.appendChild(b);
			}
			mark();
		}
		function mark() {
			var i = Math.round(list.scrollLeft / list.clientWidth);
			Array.prototype.forEach.call(dots.children, function (d, k) { d.classList.toggle('is-on', k === i); });
			var max = list.scrollWidth - list.clientWidth - 2;
			if (prev) { prev.disabled = list.scrollLeft <= 2; }
			if (next) { next.disabled = list.scrollLeft >= max; }
		}
		list.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, { passive: true });
		window.addEventListener('resize', build);
		c.addEventListener('mt:filtered', build);
		var tabs = c.querySelectorAll('[data-tabs] button');
		tabs.forEach(function (t) { t.addEventListener('click', function () { setTimeout(function () { list.scrollLeft = 0; build(); }, 30); }); });
		build();
	});

	/* Live search (WooCommerce Store API) */
	var cfg = window.MT_SEARCH || {};
	document.querySelectorAll('[data-live-search]').forEach(function (form) {
		var input = form.querySelector('input[type=search]');
		var box = form.querySelector('.mt-hsearch__results');
		if (!input || !box || !cfg.api) { return; }
		var timer = null, ctrl = null, focus = -1;
		function esc(s) { var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }
		function clean(name) { return (name || '').replace(/^\[DEMO\]\s*/, ''); }
		function money(p) {
			if (!p) { return ''; }
			var minor = p.currency_minor_unit || 0, v = parseInt(p.price, 10) / Math.pow(10, minor);
			return (p.currency_prefix || '') + v.toLocaleString('en-US', { minimumFractionDigits: minor, maximumFractionDigits: minor }) + (p.currency_suffix || '');
		}
		function close() { box.hidden = true; box.innerHTML = ''; focus = -1; input.setAttribute('aria-expanded', 'false'); }
		function render(items, q) {
			var html = '';
			if (!items.length) {
				html = '<div class="none">No watches found for “' + esc(q) + '”.</div>';
			} else {
				items.forEach(function (it) {
					var img = it.images && it.images[0] ? (it.images[0].thumbnail || it.images[0].src) : '';
					var brand = it.categories && it.categories[0] ? it.categories[0].name : '';
					var name = clean(it.name).replace(new RegExp('^' + brand.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s+', 'i'), '');
					html += '<a role="option" href="' + esc(it.permalink) + '">' + (img ? '<img src="' + esc(img) + '" alt="">' : '<span></span>') + '<span><span class="b">' + esc(brand) + '</span><span class="t">' + esc(name) + '</span></span><span class="p">' + esc(money(it.prices)) + '</span></a>';
				});
			}
			var url = new URL(location.origin + '/');
			url.searchParams.set('s', q); url.searchParams.set('post_type', 'product');
			html += '<a class="all" href="' + esc(url.toString()) + '">See all results for “' + esc(q) + '”</a>';
			box.innerHTML = html; box.hidden = false; input.setAttribute('aria-expanded', 'true'); focus = -1;
		}
		input.addEventListener('input', function () {
			var q = input.value.trim();
			clearTimeout(timer);
			if (q.length < 2) { close(); return; }
			timer = setTimeout(function () {
				if (ctrl && ctrl.abort) { ctrl.abort(); }
				ctrl = window.AbortController ? new AbortController() : null;
				var u = new URL(cfg.api);
				u.searchParams.set('search', q); u.searchParams.set('per_page', '6');
				fetch(u.toString(), { signal: ctrl ? ctrl.signal : undefined, credentials: 'same-origin' })
					.then(function (r) { return r.ok ? r.json() : []; })
					.then(function (items) { if (input.value.trim() === q) { render(Array.isArray(items) ? items : [], q); } })
					.catch(function () {});
			}, 220);
		});
		input.addEventListener('keydown', function (e) {
			var links = box.querySelectorAll('a');
			if (box.hidden || !links.length) { return; }
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				focus = (focus + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
				links.forEach(function (l, i) { l.classList.toggle('is-focus', i === focus); });
			} else if (e.key === 'Enter' && focus > -1) {
				e.preventDefault(); location.href = links[focus].href;
			} else if (e.key === 'Escape') { close(); }
		});
		document.addEventListener('click', function (e) { if (!form.contains(e.target)) { close(); } });
	});

	/* The cart page updates itself without a reload: keep the bag counters in step. */
	window.addEventListener('load', function () {
		var data = window.wp && window.wp.data;
		if (!data || !data.select('wc/store/cart')) { return; }
		var shown = null;
		data.subscribe(function () {
			var store = data.select('wc/store/cart');
			if (!store.hasFinishedResolution('getCartData')) { return; }
			var n = store.getCartData().itemsCount;
			if (n === shown) { return; }
			shown = n;
			document.querySelectorAll('.mt-bag-count').forEach(function (c) { c.textContent = n; });
		});
	});
})();
