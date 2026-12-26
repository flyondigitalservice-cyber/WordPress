/* Homepage colour picker: one tap recolours the hero and swaps the watches. */
(function () {
	'use strict';
	var root = document.querySelector('[data-colour-root]');
	var dataEl = document.getElementById('ct-data');
	if (!root || !dataEl) { return; }
	var data = JSON.parse(dataEl.textContent);
	var railBox = root.querySelector('[data-colour-rail]');
	var buttons = root.querySelectorAll('[data-colour]');
	var rails = {};
	var latest = '';

	function each(name, fn) { root.querySelectorAll('[data-c="' + name + '"]').forEach(fn); }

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

	function pick(key) {
		var c = data.colours[key];
		if (!c || key === latest) { return; }
		latest = key;
		buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.colour === key ? 'true' : 'false'); });
		root.style.setProperty('--c', c.bg);
		root.style.setProperty('--i', c.ink);
		['name', 'price', 'shop', 'heading', 'count'].forEach(function (k) { each(k, function (el) { el.textContent = c[k]; }); });
		each('link', function (a) { a.href = c.link; });
		each('url', function (a) { a.href = c.url; });
		root.classList.add('is-changing');
		loadImage(c.img).then(function () {
			if (latest !== key) { return; }
			each('stage', function (stage) {
				var img = stage.querySelector('img');
				var source = stage.querySelector('source');
				if (source) { source.srcset = c.img.small || c.img.url; }
				img.src = c.img.url;
				img.width = c.img.w;
				img.height = c.img.h;
				img.classList.toggle('is-photo', !c.img.cut);
			});
			root.classList.remove('is-changing');
		});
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
		if (b.getAttribute('aria-pressed') === 'true') { latest = b.dataset.colour; }
		b.addEventListener('click', function () { pick(b.dataset.colour); });
		b.addEventListener('pointerenter', function () { var c = data.colours[b.dataset.colour]; if (c) { loadImage(c.img); } });
	});
})();
