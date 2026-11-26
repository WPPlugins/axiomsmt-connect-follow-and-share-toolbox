/* AxiomSMT Connect, Follow, and Share Toolbox 1.1.0 */
(function () {
	'use strict';

	var cfg = window.AXCFS_CONFIG || {};
	var i18n = cfg.i18n || {};
	var icons = cfg.icons || {};
	var doc = document;

	/* ---------------- helpers ---------------- */

	function qsa(sel, root) {
		try { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); } catch (e) { return []; }
	}
	function make(tag, cls, html) {
		var n = doc.createElement(tag);
		if (cls) { n.className = cls; }
		if (html) { n.innerHTML = html; } // Only trusted, plugin-supplied icon markup.
		return n;
	}
	function store(key, val) {
		try {
			if (val === undefined) { return window.localStorage.getItem(key); }
			if (val === null) { window.localStorage.removeItem(key); } else { window.localStorage.setItem(key, val); }
		} catch (e) { /* storage blocked */ }
		return null;
	}
	function mq(q) { return window.matchMedia ? window.matchMedia(q).matches : false; }
	function isNarrow() { return mq('(max-width: ' + ((cfg.breakpoint || 1100) - 1) + 'px)'); }
	function noHover() { return mq('(hover: none)'); }
	function track(name, params) {
		params.post_id = cfg.postId || 0;
		try { doc.dispatchEvent(new CustomEvent('axcfs:' + name, { detail: params })); } catch (e) { /* old browser */ }
		if (!+cfg.ga) { return; } // Google Analytics events are off unless the site owner turned them on.
		if (typeof window.gtag === 'function') {
			window.gtag('event', name, params);
		} else if (Array.isArray(window.dataLayer)) {
			var o = { event: 'axcfs_' + name };
			for (var k in params) { if (Object.prototype.hasOwnProperty.call(params, k)) { o[k] = params[k]; } }
			window.dataLayer.push(o);
		}
	}

	/** Add tracking tags so Analytics shows where visitors came from. */
	function tagUrl(url, source, content) {
		if (!+cfg.utm) { return url; }
		try {
			var u = new URL(url, window.location.href);
			if (u.searchParams.has('utm_source')) { return url; }
			u.searchParams.set('utm_source', source);
			u.searchParams.set('utm_medium', source === 'email' ? 'email' : (source === 'copy_link' ? 'share' : 'social'));
			u.searchParams.set('utm_campaign', 'social_connection');
			if (content) { u.searchParams.set('utm_content', content); }
			return u.toString();
		} catch (e) { return url; }
	}

	function metaContent(sel) {
		var m = doc.querySelector(sel);
		return m ? (m.getAttribute('content') || m.getAttribute('href') || '') : '';
	}

	function pageData() {
		var url = metaContent('link[rel="canonical"]') || window.location.href.split('#')[0];
		var title = cfg.pageTitle || metaContent('meta[property="og:title"]') || doc.title;
		return { url: url, title: title, content: 'page', kind: 'page', id: url };
	}

	/* ---------------- share menu ---------------- */

	var menu = null;
	var menuTrigger = null;
	var menuPlacement = 'below';

	var targetsByKey = {};
	(cfg.targets || []).forEach(function (t) { targetsByKey[t.key] = t; });

	/** Build a share link from the platform's template, with tracking tags. */
	function intentUrl(key, d) {
		var t = targetsByKey[key];
		if (!t || !t.template) { return d.url; }
		var url = tagUrl(d.url, key, d.content);
		var e = encodeURIComponent;
		var media = d.media || metaContent('meta[property="og:image"]');
		var text = key === 'email' ? d.title + '\n\n' + url : d.title + ' ' + url;
		var tpl = t.template;
		if (tpl.indexOf('{instance}') > -1) {
			// Platforms like Mastodon live on many servers: ask once, remember it.
			var inst = store('axcfs_instance_' + key) || '';
			if (!inst) {
				inst = (window.prompt(t.prompt || 'Your server (for example mastodon.social)', '') || '').trim();
				inst = inst.replace(/^https?:\/\//, '').replace(/\/.*$/, '');
				if (!/^[a-z0-9.-]+\.[a-z]{2,}$/i.test(inst)) { return ''; }
				store('axcfs_instance_' + key, inst);
			}
			tpl = tpl.replace('{instance}', inst);
		}
		return tpl
			.replace('{url}', e(url))
			.replace('{title}', e(d.title))
			.replace('{text}', e(text))
			.replace('{media}', e(media))
			.replace('{via}', cfg.via ? '&via=' + e(cfg.via) : '');
	}

	function openPopup(href) {
		var w = 620, h = 640;
		var left = window.screenX + Math.max(0, (window.outerWidth - w) / 2);
		var top = window.screenY + Math.max(0, (window.outerHeight - h) / 2);
		var win = window.open(href, 'axcfs_share', 'width=' + w + ',height=' + h + ',left=' + left + ',top=' + top);
		if (!win) { window.open(href, '_blank'); }
	}

	function canPopup(key) { return key !== 'email' && mq('(pointer: fine)') && !isNarrow(); }
	function hasNativeShare() { return typeof navigator.share === 'function'; }

	/** data-axcfs-* with a fallback to the older data-socn-* names. */
	function dattr(el, name) {
		return el.getAttribute('data-axcfs-' + name) || el.getAttribute('data-socn-' + name);
	}

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		return new Promise(function (resolve, reject) {
			var ta = make('textarea');
			ta.value = text;
			ta.setAttribute('readonly', '');
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			doc.body.appendChild(ta);
			ta.select();
			try { doc.execCommand('copy') ? resolve() : reject(); } catch (err) { reject(err); }
			doc.body.removeChild(ta);
		});
	}

	function closeMenu(returnFocus) {
		if (!menu || menu.hidden) { return; }
		menu.hidden = true;
		if (menuTrigger) {
			menuTrigger.setAttribute('aria-expanded', 'false');
			if (returnFocus) { menuTrigger.focus(); }
		}
		menuTrigger = null;
	}

	function positionMenu() {
		if (!menu || menu.hidden || !menuTrigger) { return; }
		var r = menuTrigger.getBoundingClientRect();
		if (r.bottom < 0 || r.top > window.innerHeight) { closeMenu(false); return; } // Button scrolled away.
		var w = menu.offsetWidth;
		var h = menu.offsetHeight;
		var vw = doc.documentElement.clientWidth;
		var vh = window.innerHeight;
		var left, top;
		if (menuPlacement === 'right' && r.right + 10 + w <= vw - 8) {
			left = r.right + 10;
			top = r.top;
		} else {
			left = r.right - w;
			top = r.bottom + 6;
			if (top + h > vh - 8 && r.top - 6 - h > 8) { top = r.top - 6 - h; }
		}
		left = Math.max(8, Math.min(left, vw - w - 8));
		top = Math.max(8, Math.min(top, vh - h - 8));
		menu.style.left = Math.round(left) + 'px';
		menu.style.top = Math.round(top) + 'px';
	}

	function openMenu(trigger, data, opts) {
		if (menu && !menu.hidden && menuTrigger === trigger) { closeMenu(true); return; }
		closeMenu(false);
		if (!menu) {
			menu = make('div', 'axcfs-menu ' + (cfg.themeClass || ''));
			menu.setAttribute('role', 'menu');
			menu.hidden = true;
			doc.body.appendChild(menu);
		}
		menu.innerHTML = '';
		menu.setAttribute('aria-label', opts.title);

		var head = make('div', 'axcfs-menu__head');
		var t = make('span', 'axcfs-menu__title');
		t.textContent = opts.title;
		var x = make('button', 'axcfs-menu__close', icons.close);
		x.type = 'button';
		x.setAttribute('aria-label', i18n.close || 'Close');
		x.addEventListener('click', function () { closeMenu(true); });
		head.appendChild(t);
		head.appendChild(x);
		menu.appendChild(head);

		(cfg.targets || []).forEach(function (t) {
			var key = t.key;
			if (key === 'native' && !hasNativeShare()) { return; }
			var item;
			var ico = '<span class="axcfs-menu__ico axcfs-p-' + key + '">' + (t.icon || '') + '</span>';
			if (key === 'copy') {
				item = make('button', 'axcfs-menu__item', ico);
				item.type = 'button';
				var label = make('span');
				label.textContent = opts.copyLabel || (data.kind === 'table' || data.kind === 'chart' ? (i18n.copyTable || t.label) : t.label);
				item.appendChild(label);
				item.addEventListener('click', function () {
					copyText(tagUrl(data.url, 'copy_link', data.content)).then(function () {
						label.textContent = i18n.copied;
						item.classList.add('is-done');
						track('share', { method: 'copy_link', content_type: data.kind, item_id: data.id });
						setTimeout(function () { closeMenu(true); }, 1200);
					}, function () {
						window.prompt(t.label, data.url); // eslint-disable-line no-alert
					});
				});
			} else if (key === 'native') {
				item = make('button', 'axcfs-menu__item', ico);
				item.type = 'button';
				item.appendChild(doc.createTextNode(t.label));
				item.addEventListener('click', function () {
					navigator.share({ title: data.title, url: tagUrl(data.url, 'native', data.content) }).then(function () {
						track('share', { method: 'native', content_type: data.kind, item_id: data.id });
					}, function () {});
					closeMenu(false);
				});
			} else {
				item = make('a', 'axcfs-menu__item', ico);
				item.href = t.template.indexOf('{instance}') > -1 ? '#' : intentUrl(key, data);
				if (key !== 'email') {
					item.target = '_blank';
					item.rel = 'noopener nofollow';
				}
				item.appendChild(doc.createTextNode(t.label));
				item.addEventListener('click', function (ev) {
					var h = item.getAttribute('href') === '#' ? intentUrl(key, data) : item.href;
					if (!h) { ev.preventDefault(); closeMenu(false); return; }
					item.href = h;
					track('share', { method: key, content_type: data.kind, item_id: data.id });
					if (canPopup(key)) {
						ev.preventDefault();
						openPopup(h);
					}
					closeMenu(false);
				});
			}
			item.setAttribute('role', 'menuitem');
			item.setAttribute('data-axcfs-target', key);
			menu.appendChild(item);
		});

		menuTrigger = trigger;
		menuPlacement = opts.placement || 'below';
		trigger.setAttribute('aria-expanded', 'true');
		menu.hidden = false;
		positionMenu();
		if (opts.keyboard) {
			var first = menu.querySelector('.axcfs-menu__item');
			if (first) { first.focus({ preventScroll: true }); }
		}
	}

	doc.addEventListener('click', function (e) {
		if (menu && !menu.hidden && !menu.contains(e.target) && menuTrigger && !menuTrigger.contains(e.target)) {
			closeMenu(false);
		}
	});
	doc.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			closeMenu(true);
			closeDrawer(true);
			closeChips();
		}
		if (menu && !menu.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
			var items = qsa('.axcfs-menu__item', menu);
			var i = items.indexOf(doc.activeElement);
			if (items.length) {
				e.preventDefault();
				i = e.key === 'ArrowDown' ? (i + 1) % items.length : (i - 1 + items.length) % items.length;
				items[i].focus();
			}
		}
	});
	window.addEventListener('scroll', function () { if (menu && !menu.hidden) { positionMenu(); } }, { passive: true });
	window.addEventListener('resize', function () { closeMenu(false); });

	/* ---------------- left rail, edge tab, drawer ---------------- */

	var root = doc.getElementById('axcfs-root');
	var drawer = doc.getElementById('axcfs-drawer');
	var tab = doc.getElementById('axcfs-tab');

	function closeChips(except) {
		qsa('.axcfs-rail__item.is-open').forEach(function (li) {
			if (li !== except) { li.classList.remove('is-open'); }
		});
	}
	function openDrawer(kb) {
		if (!drawer) { return; }
		drawer.hidden = false;
		tab.setAttribute('aria-expanded', 'true');
		var f = drawer.querySelector('a, button');
		if (f && kb) { f.focus({ preventScroll: true }); }
	}
	function closeDrawer(returnFocus) {
		if (!drawer || drawer.hidden) { return; }
		drawer.hidden = true;
		tab.setAttribute('aria-expanded', 'false');
		if (returnFocus) { tab.focus(); }
	}
	function setCollapsed(on) {
		if (!root) { return; }
		root.classList.toggle('is-collapsed', on);
		store('axcfs_collapsed', on ? '1' : null);
	}

	if (root) {
		if (store('axcfs_collapsed') === '1') { root.classList.add('is-collapsed'); }

		qsa('[data-axcfs-collapse]', root).forEach(function (b) {
			b.addEventListener('click', function (e) {
				closeMenu(false);
				setCollapsed(true);
				if (e.detail === 0) { tab.focus(); }
			});
		});

		if (tab) {
			tab.addEventListener('click', function (e) {
				var kb = e.detail === 0;
				if (isNarrow()) {
					if (drawer.hidden) { openDrawer(kb); } else { closeDrawer(false); }
				} else {
					setCollapsed(false);
					var first = root.querySelector('.axcfs-rail__icon, .axcfs-rail__share');
					if (first && kb) { first.focus(); }
				}
			});
		}
		qsa('[data-axcfs-drawer-close]', root).forEach(function (b) {
			b.addEventListener('click', function () { closeDrawer(true); });
		});
		doc.addEventListener('click', function (e) {
			if (drawer && !drawer.hidden && !drawer.contains(e.target) && !tab.contains(e.target) && !(menu && menu.contains(e.target))) {
				closeDrawer(false);
			}
			if (!e.target.closest || !e.target.closest('.axcfs-rail__item')) { closeChips(); }
		});

		// Touch screens: first tap shows the Follow chip, the chip opens the profile.
		qsa('.axcfs-rail__icon', root).forEach(function (a) {
			a.addEventListener('click', function (e) {
				var li = a.closest('.axcfs-rail__item');
				if (noHover() && li && !li.classList.contains('is-open')) {
					e.preventDefault();
					closeChips(li);
					li.classList.add('is-open');
				}
			});
		});
	}

	qsa('[data-axcfs-share-page]').forEach(function (b) {
		b.addEventListener('click', function (e) {
			e.stopPropagation();
			openMenu(b, pageData(), {
				keyboard: e.detail === 0,
				title: i18n.sharePage,
				placement: b.closest('.axcfs-rail') || b.closest('.axcfs-drawer') ? 'right' : 'below'
			});
		});
	});

	doc.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('[data-axcfs-follow]') : null;
		if (a && !(noHover() && a.classList.contains('axcfs-rail__icon'))) {
			track('follow', { platform: a.getAttribute('data-axcfs-follow') });
		}
	});

	/* ---------------- table and chart share buttons ---------------- */

	var exclude = cfg.skipClasses || [];
	var chartSel = (cfg.chartClasses || []).filter(Boolean).map(function (c) { return '.' + c; });
	var counter = 0;

	function isExcluded(el) {
		if (el.getAttribute('role') === 'presentation') { return true; }
		var flag = (dattr(el, 'share') || '').toLowerCase();
		if (['false', 'off', 'no', '0'].indexOf(flag) > -1) { return true; }
		for (var i = 0; i < exclude.length; i++) {
			if (exclude[i] && el.closest('.' + exclude[i])) { return true; }
		}
		return !!el.closest('.axcfs-root, .axcfs-menu, #wpadminbar');
	}

	function findTargets() {
		var sel = ['[data-axcfs-key]', '[data-axcfs-share]', '[data-socn-share]', '.entry-content table', 'main table', '#primary table', '.axcfs-scan table'].concat(chartSel).join(',');
		var list = qsa(sel).filter(function (el) {
			return !el.hasAttribute('data-axcfs-done') && !isExcluded(el);
		});
		// Skip anything inside another target (e.g. tables inside a franchise-manager block).
		return list.filter(function (el) {
			var p = el.parentElement;
			while (p && p !== doc.body) {
				if (list.indexOf(p) > -1 || p.hasAttribute('data-axcfs-done')) { return false; }
				p = p.parentElement;
			}
			return true;
		});
	}

	/** The visible box around a table: its scroll wrapper or figure, if it has one. */
	function outerBox(el) {
		var node = el;
		var p = node.parentElement;
		while (p && p !== doc.body) {
			var kids = Array.prototype.filter.call(p.children, function (c) {
				return c.tagName !== 'FIGCAPTION' && c.tagName !== 'SCRIPT' && c.tagName !== 'STYLE' && !c.classList.contains('axcfs-tshare');
			});
			if (kids.length !== 1) { break; }
			var ox = window.getComputedStyle(p).overflowX;
			if (p.tagName === 'FIGURE' || ox === 'auto' || ox === 'scroll' || ox === 'hidden') {
				node = p;
				p = node.parentElement;
			} else {
				break;
			}
		}
		return node;
	}

	function nearestHeading(el) {
		var node = el;
		while (node && node !== doc.body) {
			var prev = node.previousElementSibling;
			while (prev) {
				if (/^H[1-4]$/.test(prev.tagName)) { return prev.textContent.trim(); }
				var inner = prev.querySelectorAll ? prev.querySelectorAll('h2, h3, h4') : [];
				if (inner.length) { return inner[inner.length - 1].textContent.trim(); }
				prev = prev.previousElementSibling;
			}
			node = node.parentElement;
		}
		return '';
	}

	function tableData(el) {
		if (!el.id) { el.id = 'axcfs-t-' + (++counter); }
		var key = el.getAttribute('data-axcfs-key') || el.id;
		var kind = el.getAttribute('data-axcfs-kind') || (el.tagName === 'TABLE' ? 'table' : 'chart');
		var custom = dattr(el, 'url'); // Set by other plugins (e.g. a link that rebuilds a user's custom team).
		var shareUrl = el.getAttribute('data-axcfs-share-url');
		var page = pageData();
		var url = custom || shareUrl || (page.url + '#' + encodeURIComponent(el.id));
		var title = dattr(el, 'title') || nearestHeading(el) || page.title;
		if (!shareUrl && !custom && cfg.siteName && title.indexOf(cfg.siteName) === -1) {
			title = title + ' | ' + cfg.siteName;
		}
		return { url: url, title: title, content: kind + '-' + key, kind: kind, id: key };
	}

	/*
	 * The share button is a small round icon pinned to the top-right corner of
	 * the table. It is absolutely positioned, so it takes up no space and can
	 * never change the size of the table, its header or anything around it.
	 * It sits in the page right before the table, so keyboard order still makes sense.
	 */
	var placed = [];
	var OFFSET = cfg.tableOffset || [12, 12]; // How far the button hangs outside the corner (x, y).
	var LEFT = cfg.tableCorner === 'left';

	function place(el) {
		var btn = el.axcfsBtn;
		var box = el.axcfsAt;
		if (!btn || !box || !box.isConnected) { return; }
		var r = box.getBoundingClientRect();
		if (!r.width || !r.height) { btn.style.visibility = 'hidden'; return; }
		btn.style.visibility = '';
		var b = btn.getBoundingClientRect();
		var size = b.width || 30;
		var vw = doc.documentElement.clientWidth;
		var wantX = LEFT ? Math.max(r.left - OFFSET[0], 2) : Math.min(r.right - size + OFFSET[0], vw - size - 2);
		var wantY = r.top - OFFSET[1];
		var ml = parseFloat(btn.style.marginLeft) || 0;
		var mt = parseFloat(btn.style.marginTop) || 0;
		btn.style.marginLeft = Math.round(ml + wantX - b.left) + 'px';
		btn.style.marginTop = Math.round(mt + wantY - b.top) + 'px';
	}

	var placeQueued = false;
	function placeAll() {
		if (placeQueued) { return; }
		placeQueued = true;
		window.requestAnimationFrame(function () {
			placeQueued = false;
			placed = placed.filter(function (el) { return el.isConnected; });
			placed.forEach(place);
		});
	}

	var resizeObs = 'ResizeObserver' in window ? new ResizeObserver(placeAll) : null;
	if (resizeObs && doc.body) { resizeObs.observe(doc.body); }

	function addButton(el) {
		el.setAttribute('data-axcfs-done', '');
		var kind = el.getAttribute('data-axcfs-kind') || (el.tagName === 'TABLE' ? 'table' : 'chart');
		var label = kind === 'table' ? i18n.shareTable : i18n.shareChart;
		var btn = make('button', 'axcfs-tshare', icons.share);
		btn.type = 'button';
		btn.title = label;
		btn.setAttribute('aria-haspopup', 'menu');
		btn.setAttribute('aria-expanded', 'false');
		btn.setAttribute('aria-label', label);
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			closeDrawer(false);
			closeChips();
			openMenu(btn, tableData(el), { keyboard: e.detail === 0, title: label, placement: 'below' });
		});
		var at = outerBox(el);
		at.parentNode.insertBefore(btn, at);
		el.axcfsBtn = btn;
		el.axcfsAt = at;
		placed.push(el);
		if (resizeObs) { resizeObs.observe(at); }
		place(el);
	}

	function scan() {
		if (!+cfg.tables) { return; }
		findTargets().forEach(addButton);
		placeAll();
		arrive();
	}

	var arrived = false;
	function arrive() {
		// Wait for the page to finish loading so the browser's own jump to #anchor doesn't undo ours.
		if (arrived || !window.location.hash || doc.readyState !== 'complete') { return; }
		var id;
		try { id = decodeURIComponent(window.location.hash.slice(1)); } catch (e) { return; }
		var el = id ? doc.getElementById(id) : null;
		if (!el || !el.hasAttribute('data-axcfs-done')) { return; }
		arrived = true;
		var box = el.axcfsAt || el;
		var top = box.getBoundingClientRect().top + window.pageYOffset - 40;
		window.scrollTo(0, Math.max(0, top));
		placeAll();
		box.classList.add('axcfs-arrived');
		setTimeout(function () { box.classList.add('axcfs-arrived--fade'); }, 50);
		setTimeout(function () { box.classList.remove('axcfs-arrived', 'axcfs-arrived--fade'); }, 3200);
	}

	function start() {
		scan();
		window.addEventListener('load', function () { placeAll(); setTimeout(arrive, 60); });
		window.addEventListener('resize', placeAll);
		if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(placeAll); }
		// Catch tables and charts that other scripts draw later.
		if (+cfg.tables && 'MutationObserver' in window) {
			var t = null;
			new MutationObserver(function (records) {
				var relevant = records.some(function (r) {
					return Array.prototype.some.call(r.addedNodes, function (n) {
						return n.nodeType === 1 && !(n.classList && (n.classList.contains('axcfs-tshare') || n.classList.contains('axcfs-menu')));
					});
				});
				if (relevant) {
					clearTimeout(t);
					t = setTimeout(scan, 250);
				}
			}).observe(doc.body, { childList: true, subtree: true });
		}
	}

	/* ---------------- share rows (inline, footer, shortcode, block) ---------------- */

	if (hasNativeShare()) {
		qsa('.axcfs-share .axcfs-native').forEach(function (li) { li.hidden = false; });
	}

	doc.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.axcfs-share [data-axcfs-target]') : null;
		if (!btn) { return; }
		var row = btn.closest('.axcfs-share');
		var key = btn.getAttribute('data-axcfs-target');
		var rowUrl = row.getAttribute('data-axcfs-url');
		var page = pageData();
		var data = {
			url: rowUrl || page.url,
			title: row.getAttribute('data-axcfs-title') || page.title,
			content: row.classList.contains('axcfs-share--footer') ? 'footer' : 'inline',
			kind: 'page',
			id: rowUrl || page.url
		};
		if (key === 'copy') {
			e.preventDefault();
			copyText(tagUrl(data.url, 'copy_link', data.content)).then(function () {
				btn.classList.add('is-done');
				btn.setAttribute('title', i18n.copied);
				track('share', { method: 'copy_link', content_type: 'page', item_id: data.id });
				setTimeout(function () { btn.classList.remove('is-done'); }, 1600);
			}, function () { window.prompt('', data.url); }); // eslint-disable-line no-alert
			return;
		}
		if (key === 'native') {
			e.preventDefault();
			navigator.share({ title: data.title, url: tagUrl(data.url, 'native', data.content) }).then(function () {
				track('share', { method: 'native', content_type: 'page', item_id: data.id });
			}, function () {});
			return;
		}
		var href = intentUrl(key, data);
		if (!href) { e.preventDefault(); return; }
		btn.setAttribute('href', href);
		track('share', { method: key, content_type: 'page', item_id: data.id });
		if (canPopup(key)) {
			e.preventDefault();
			openPopup(href);
		}
	});

	window.AxiomSoftwareConnect = {
		open: function (trigger, data, opts) {
			var page = pageData();
			data = data || {};
			openMenu(trigger, {
				url: data.url || page.url,
				title: data.title || page.title,
				content: data.content || 'custom',
				kind: data.kind || 'page',
				id: data.id || data.url || page.url,
				media: data.media || ''
			}, { title: (opts && opts.title) || i18n.sharePage, placement: (opts && opts.placement) || 'below' });
		},
		place: placeAll,
		intentUrl: intentUrl,
		track: track,
		scan: scan,
		sharePage: function (trigger) { openMenu(trigger, pageData(), { title: i18n.sharePage, placement: 'below' }); },
		share: function (el, trigger) { openMenu(trigger || el, tableData(el), { title: i18n.shareTable, placement: 'below' }); }
	};
	window.AxiomSMTConnect = window.AxiomSoftwareConnect;
	window.SocialConnection = window.AxiomSoftwareConnect; // Older names.

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
}());
