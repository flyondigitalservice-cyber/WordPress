/* Homepage colour picker: one tap recolours the hero and swaps the watches. */
(function () {
	'use strict';
	var root = document.querySelector('[data-colour-root]');
	var dataEl = document.getElementById('ct-data');
	if (!root || !dataEl) { return; }
	var data = JSON.parse(dataEl.textContent);
	var railBox = root.querySelector('[data-colour-rail]');
	var buttons = root.querySelectorAll('[data-colour]');
	var hero = root.querySelector('[data-colour-hero]');
	var dials = root.querySelector('.ct-dials');
	var rails = {};
	var latest = '';
	var shelf = '';

	function each(box, name, fn) { box.querySelectorAll('[data-c="' + name + '"]').forEach(fn); }

	var phone = window.matchMedia('(max-width: 760px)');
	function src(img) { return phone.matches && img.small ? img.small : img.url; }

	function loadImage(img) {
		return new Promise(function (resolve) {
			var i = new Image();
			i.onload = i.onerror = resolve;
			i.src = src(img);
		});
	}

	function loadRail(key) {
		if (!rails[key]) {
			var url = new URL(data.api);
			url.searchParams.set('dial', key);
			rails[key] = fetch(url.toString(), { credentials: 'same-origin' }).then(function (r) {
				if (!r.ok) { throw new Error(r.status); }
				return r.json();
			}).catch(function (e) { delete rails[key]; throw e; });
		}
		return rails[key];
	}

	/* Recolour one part of the page: the hero alone, or the hero and the shelf. */
	function paint(box, key) {
		var c = data.colours[key];
		box.style.setProperty('--c', c.bg);
		box.style.setProperty('--i', c.ink);
		['name', 'price', 'shop', 'heading', 'count'].forEach(function (k) { each(box, k, function (el) { el.textContent = c[k]; }); });
		each(box, 'link', function (a) { a.href = c.link; });
		each(box, 'url', function (a) { a.href = c.url; });
		box.classList.add('is-changing');
		// The old watch fades out first, so the swap itself is never seen.
		var faded = new Promise(function (resolve) { setTimeout(resolve, 200); });
		return Promise.all([loadImage(c.img), faded]).then(function () {
			if (latest !== key) { return; }
			each(box, 'stage', function (stage) {
				var img = stage.querySelector('img');
				var source = stage.querySelector('source');
				if (source) { source.srcset = c.img.small || c.img.url; }
				img.src = c.img.url;
				img.width = c.img.w;
				img.height = c.img.h;
				img.classList.toggle('is-photo', !c.img.cut);
			});
			box.classList.remove('is-changing');
		});
	}

	function mark(key) {
		latest = key;
		buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.colour === key ? 'true' : 'false'); });
	}

	function pick(key) {
		var c = data.colours[key];
		if (!c || (key === latest && key === shelf)) { return; }
		mark(key);
		shelf = key;
		hero.style.setProperty('--c', c.bg);
		hero.style.setProperty('--i', c.ink);
		hero.classList.remove('is-changing');
		paint(root, key);
		var list = railBox.querySelector('ul.products');
		if (list) { list.setAttribute('aria-busy', 'true'); }
		loadRail(key).then(function (r) {
			if (latest !== key || !list) { return; }
			var next = document.createElement('div');
			next.innerHTML = r.html;
			var ul = next.querySelector('ul.products');
			if (ul) { list.innerHTML = ul.innerHTML; list.scrollLeft = 0; list.dispatchEvent(new Event('scroll')); }
			list.removeAttribute('aria-busy');
		}).catch(function () {
			/* The matching watches could not load: go to the colour's own page. */
			if (latest === key && list) { list.innerHTML = '<li class="ct-fail"><a class="ct-pill" href="' + c.url + '">' + c.shop + '</a></li>'; list.removeAttribute('aria-busy'); }
		});
	}

	buttons.forEach(function (b) {
		if (b.getAttribute('aria-pressed') === 'true') { latest = shelf = b.dataset.colour; }
		b.addEventListener('click', function () { play(false); pick(b.dataset.colour); });
		b.addEventListener('pointerenter', function () { var c = data.colours[b.dataset.colour]; if (c) { loadImage(c.img); } });
	});

	/* The hero moves through the colours by itself. It waits while someone is
	   reading or pointing at it, off screen and in a hidden tab, and stops for
	   good once a colour is chosen or pause is pressed. */
	var auto = root.querySelector('[data-colour-auto]');
	var keys = Array.prototype.map.call(buttons, function (b) { return b.dataset.colour; });
	var timer = 0;
	var playing = false;
	var seen = false;
	var held = false;

	function next() {
		var key = keys[(keys.indexOf(latest) + 1) % keys.length];
		loadImage(data.colours[key].img).then(function () {
			if (!timer) { return; }
			mark(key);
			paint(hero, key);
			var b = buttons[keys.indexOf(key)];
			dials.scrollTo({ left: b.offsetLeft - dials.offsetLeft - (dials.clientWidth - b.offsetWidth) / 2, behavior: 'smooth' });
		});
	}

	function run() {
		var go = playing && seen && !held && !document.hidden;
		if (go && !timer) { timer = setInterval(next, 4500); }
		if (!go && timer) { clearInterval(timer); timer = 0; }
	}

	function play(on) {
		playing = on;
		auto.classList.toggle('is-playing', on);
		auto.setAttribute('aria-label', on ? auto.dataset.pause : auto.dataset.play);
		run();
	}

	if (keys.length > 1 && 'IntersectionObserver' in window) {
		auto.hidden = false;
		auto.addEventListener('click', function () { play(!playing); });
		hero.querySelectorAll('a, .ct-dials').forEach(function (el) {
			el.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') { held = true; run(); } });
			el.addEventListener('pointerleave', function () { held = false; run(); });
			el.addEventListener('focusin', function () { held = el.matches(':focus-visible') || !!el.querySelector(':focus-visible'); run(); });
			el.addEventListener('focusout', function () { held = false; run(); });
		});
		document.addEventListener('visibilitychange', run);
		new IntersectionObserver(function (entries) { seen = entries[entries.length - 1].intersectionRatio >= .4; run(); }, { threshold: [0, .4] }).observe(hero);
		play(!window.matchMedia('(prefers-reduced-motion: reduce)').matches && !(navigator.connection && navigator.connection.saveData));
	}
})();
