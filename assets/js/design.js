/* AxioStyle Design page: color boxes (hex, RGB, picker), layout choices and the live preview. */
jQuery(function ($) {
	'use strict';

	var D = window.AXCFS_DESIGN || {};
	var L = D.i18n || {};
	var $form = $('[data-axcfs-design]');
	var preview = document.getElementById('axcfs-preview');
	var root = document.getElementById('axcfs-preview-root');
	var share = document.getElementById('axcfs-preview-share');
	var footer = document.getElementById('axcfs-preview-footer');

	/* ---------- Color math (same as AXCFS_Themes in PHP) ---------- */

	function hex(h) {
		h = String(h || '').replace('#', '').trim();
		if (/^[0-9a-f]{3}$/i.test(h)) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
		return /^[0-9a-f]{6}$/i.test(h) ? '#' + h.toLowerCase() : null;
	}
	function rgb(h) { h = hex(h) || '#000000'; return [parseInt(h.substr(1, 2), 16), parseInt(h.substr(3, 2), 16), parseInt(h.substr(5, 2), 16)]; }
	function mix(a, b, t) {
		var x = rgb(a), y = rgb(b);
		return '#' + [0, 1, 2].map(function (i) { return ('0' + Math.round(x[i] + (y[i] - x[i]) * t).toString(16)).slice(-2); }).join('');
	}
	function lum(h) {
		return rgb(h).map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); })
			.reduce(function (s, v, i) { return s + v * [0.2126, 0.7152, 0.0722][i]; }, 0);
	}
	function contrast(a, b) { var l1 = lum(a), l2 = lum(b); return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); }
	function bestOn(h) { return contrast(h, '#ffffff') >= contrast(h, '#111827') ? '#ffffff' : '#111827'; }
	function fromColors(primary, accent) {
		primary = hex(primary) || '#03002e';
		accent = hex(accent) || '#1fb6ff';
		var on = bestOn(primary);
		var border = contrast(primary, '#ffffff') < 1.3 ? '#d5dceb' : 'transparent';
		return {
			bar: primary, bar_border: border, text: on, icon: on,
			raise: mix(primary, on, 0.14), line: mix(primary, on, 0.24), muted: mix(primary, on, 0.62),
			accent: accent, on_accent: bestOn(accent), btn: primary, btn_fg: on, btn_border: border,
			chip: primary, chip_fg: on, tshare: primary, tshare_fg: contrast(accent, primary) >= 3 ? accent : on
		};
	}

	/**
	 * Read a typed color: #hex, hex, rgb(r, g, b) or "r, g, b".
	 * Returns '#rrggbb', 'transparent', '' (follow the theme) or null (can't read it).
	 */
	function parseColor(text, allowNone) {
		var v = String(text || '').trim().toLowerCase();
		if (!v) { return ''; }
		if (v === 'transparent' || v === 'none') { return allowNone ? 'transparent' : null; }
		var m = v.match(/^(?:rgba?\s*\()?\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*(?:[,/]\s*[\d.]+%?\s*)?\)?$/);
		if (m) {
			return '#' + [m[1], m[2], m[3]].map(function (n) { return ('0' + Math.min(255, parseInt(n, 10)).toString(16)).slice(-2); }).join('');
		}
		return hex(v);
	}
	window.AXCFS_COLOR = { parse: parseColor, bestOn: bestOn, mix: mix, hex: hex };

	/* ---------- Color boxes ---------- */

	var $openPop = null;
	function closePop() {
		if ($openPop) {
			$openPop.prop('hidden', true).closest('.axcfs-cc').find('.axcfs-cc__swatch').attr('aria-expanded', 'false');
			$openPop = null;
		}
	}

	$('.axcfs-cc').each(function () {
		var $cc = $(this);
		var none = $cc.data('none') === 1 || $cc.data('none') === '1';
		var $hex = $cc.find('.axcfs-cc__hex');
		var $rgb = $cc.find('.axcfs-cc__rgb');
		var $sw = $cc.find('.axcfs-cc__swatch');
		var $pop = $cc.find('.axcfs-cc__pop');
		var $iris = $cc.find('.axcfs-cc__iris');
		var $err = $cc.find('.axcfs-cc__error');
		var irisReady = false;
		var quiet = false;

		function paint(v) {
			$sw.toggleClass('is-empty', v === '').toggleClass('is-none', v === 'transparent');
			$sw.css('background-color', v && v !== 'transparent' ? v : '');
		}
		function setValue(v, from) {
			$err.prop('hidden', true).text('');
			$cc.removeClass('is-bad');
			if (from !== 'hex') { $hex.val(v === 'transparent' ? 'none' : v); }
			if (from !== 'rgb') { $rgb.val(v && v !== 'transparent' ? rgb(v).join(', ') : ''); }
			if (from !== 'iris' && irisReady && v && v !== 'transparent') { quiet = true; $iris.iris('color', v); quiet = false; }
			paint(v);
			$cc.data('value', v);
			$cc.trigger('axcfs:change');
		}
		function bad() {
			$cc.addClass('is-bad');
			$err.text(L.bad || '').prop('hidden', false);
		}

		$cc.data('value', parseColor($hex.val(), none) || '');
		paint($cc.data('value'));

		$hex.on('input', function () {
			var v = parseColor($hex.val(), none);
			if (v === null) { bad(); return; }
			setValue(v, 'hex');
		}).on('blur', function () {
			var v = parseColor($hex.val(), none);
			if (v !== null) { $hex.val(v === 'transparent' ? 'none' : v); }
		});
		$rgb.on('input', function () {
			if (!$rgb.val().trim()) { setValue('', 'rgb'); return; }
			var v = parseColor($rgb.val(), false);
			if (!v) { bad(); return; }
			setValue(v, 'rgb');
		});
		$cc.find('.axcfs-cc__clear').on('click', function () { setValue(''); });
		$cc.find('.axcfs-cc__none').on('click', function () { setValue('transparent'); });

		$sw.filter('button').on('click', function (e) {
			e.stopPropagation();
			if ($openPop && $openPop[0] === $pop[0]) { closePop(); return; }
			closePop();
			if (!irisReady && $.fn.iris) {
				$iris.iris({
					hide: false,
					width: 230,
					palettes: ['#03002e', '#1f51ff', '#1fb6ff', '#ffffff', '#f1f4f9', '#1f2a44', '#15171c', '#e11d48'],
					change: function (event, ui) {
						if (quiet) { return; }
						setValue(ui.color.toString(), 'iris');
					}
				});
				irisReady = true;
				var v = $cc.data('value');
				if (v && v !== 'transparent') { quiet = true; $iris.iris('color', v); quiet = false; }
			}
			$pop.prop('hidden', false);
			$sw.attr('aria-expanded', 'true');
			$openPop = $pop;
		});
		$pop.on('click', function (e) { e.stopPropagation(); });
	});
	$(document).on('click', closePop).on('keydown', function (e) { if (e.key === 'Escape') { closePop(); } });

	/* ---------- Reading the form (or the saved values) ---------- */

	function choice(key) {
		var $c = $form.find('.axcfs-seg[data-key="' + key + '"] input:checked');
		if ($c.length) { return $c.val(); }
		var $r = $form.find('input[name="axcfs_style[' + key + ']"]:checked');
		if ($r.length) { return $r.val(); }
		if (D.style && key in D.style) { return D.style[key]; }
		return D.settings ? D.settings[key] : '';
	}
	function color(key) {
		var $cc = $form.find('.axcfs-cc[data-key="' + key + '"]');
		if ($cc.length) { return $cc.data('value') || ''; }
		if (D.style && key in D.style) { return D.style[key] || ''; }
		return D.settings ? D.settings[key] || '' : '';
	}

	/* Same as AXCFS_Style::vars() in PHP. */
	function styleVars() {
		var v = {};
		var bar = color('bar_bg');
		if (bar) {
			var on = bestOn(bar);
			v['--axcfs-bar'] = bar; v['--axcfs-chip'] = bar; v['--axcfs-text'] = on; v['--axcfs-icon'] = on; v['--axcfs-chip-fg'] = on;
			v['--axcfs-raise'] = mix(bar, on, 0.14); v['--axcfs-line'] = mix(bar, on, 0.24); v['--axcfs-muted'] = mix(bar, on, 0.62);
		}
		if (color('bar_border')) { v['--axcfs-bar-border'] = color('bar_border'); }
		if (color('bar_accent')) { v['--axcfs-accent'] = color('bar_accent'); v['--axcfs-on-accent'] = bestOn(color('bar_accent')); }

		var fbg = color('follow_bg'), ffg = color('follow_fg');
		if (fbg) { v['--axcfs-fl-bg'] = fbg; if (!ffg && fbg !== 'transparent') { v['--axcfs-fl-fg'] = bestOn(fbg); } }
		if (ffg) { v['--axcfs-fl-fg'] = ffg; }
		if (color('follow_border')) { v['--axcfs-fl-border'] = color('follow_border'); v['--axcfs-fl-bw'] = '2px'; }

		var sbg = color('share_bg'), sfg = color('share_fg');
		if (sbg) { v['--axcfs-sh-bg'] = sbg; if (!sfg) { v['--axcfs-sh-fg'] = sbg === 'transparent' ? 'var(--axcfs-btn)' : bestOn(sbg); } }
		if (sfg) { v['--axcfs-sh-fg'] = sfg; }
		if (color('share_border')) { v['--axcfs-sh-border'] = color('share_border'); v['--axcfs-sh-bw'] = '2px'; }
		if (color('share_hover')) { v['--axcfs-sh-hover'] = color('share_hover'); v['--axcfs-sh-hover-fg'] = bestOn(color('share_hover')); }

		if (color('footer_bg')) { v['--axcfs-fr-bg'] = color('footer_bg'); }

		var tbg = color('table_bg'), tfg = color('table_fg');
		if (tbg) { v['--axcfs-tshare'] = tbg; if (!tfg) { v['--axcfs-tshare-fg'] = bestOn(tbg); } }
		if (tfg) { v['--axcfs-tshare-fg'] = tfg; }
		if (color('table_ring')) { v['--axcfs-ts-ring'] = color('table_ring'); }
		return v;
	}

	/* ---------- Fine-tune inputs (Pro) describe themselves with data attributes ---------- */

	function num(el) {
		var x = String(el.value).trim();
		return x === '' || isNaN(parseFloat(x)) ? null : parseFloat(x);
	}
	function fineVars(v, classes) {
		$form.find('input[data-var]').each(function () {
			var n = num(this);
			if (n === null) { return; }
			var scale = parseFloat(this.getAttribute('data-scale') || '1');
			v[this.getAttribute('data-var')] = (Math.round(n * scale * 1000) / 1000) + (this.getAttribute('data-unit') || '');
		});
		$form.find('[data-box]').each(function () {
			var $b = $(this);
			var def = String($b.attr('data-default') || '0,0,0,0').split(',');
			var any = false;
			var out = $b.find('input').map(function (i) {
				var n = num(this);
				if (n !== null) { any = true; return n + 'px'; }
				return def[i] || '0';
			}).get();
			if (any) { v[$b.attr('data-box')] = out.join(' '); }
		});
		$form.find('.axcfs-cc[data-var]').each(function () {
			var c = $(this).data('value');
			if (!c) { return; }
			v[this.getAttribute('data-var')] = c;
			var on = this.getAttribute('data-on');
			if (on && c !== 'transparent') {
				var key = on.indexOf('|') === -1 && this.getAttribute('data-var').indexOf('|') !== -1 ? this.getAttribute('data-var').split('|')[0] + '|' + on : on;
				if (!v[key]) { v[key] = bestOn(c); }
			}
		});
		$form.find('input[type="radio"][data-vars]:checked').each(function () {
			$.extend(v, JSON.parse(this.getAttribute('data-vars')));
		});
		$form.find('[data-pclass]').each(function () {
			var el = this, pre = el.getAttribute('data-pclass');
			if (el.type === 'checkbox') {
				if (el.checked) { classes.push(pre); }
			} else if (el.type === 'radio') {
				if (el.checked) { classes.push(pre + el.value); }
			}
		});
		$form.find('[data-rclass]').each(function () {
			var n = num(this);
			if (n !== null && (n !== 0 || this.getAttribute('data-rclass-zero'))) { classes.push('root:' + this.getAttribute('data-rclass')); }
		});
	}

	/* ---------- Preview ---------- */

	var baseRoot = root ? root.className.replace(/\baxcfs-(side|layout|edge|halign|valign|theme|floating|pos)-?[a-z0-9_-]*\b/g, '').replace(/\s+/g, ' ').trim() : '';
	var baseShare = share ? share.className.replace(/\baxcfs-(share--(stack|align-[a-z]+|label-[a-z]+)|theme-[a-z0-9_-]+)\b/g, '').replace(/\s+/g, ' ').trim() : '';
	var basePreview = preview ? preview.className.replace(/\b(is-[a-z0-9-]+|axcfs-theme-[a-z0-9_-]+|axcfsp-[a-z0-9_-]+)\b/g, '').replace(/\s+/g, ' ').trim() : '';

	var scoped = [];
	function render() {
		if (!preview) { return; }
		var props = [];
		for (var i = 0; i < preview.style.length; i++) { if (preview.style[i].indexOf('--') === 0) { props.push(preview.style[i]); } }
		props.forEach(function (p) { preview.style.removeProperty(p); });

		var theme = choice('theme') || 'navy';
		var tokens = D.tokens || {};
		var t = theme === 'custom' ? fromColors(color('color_primary'), color('color_accent')) : (tokens[theme] || tokens.navy || {});
		var vars = {};
		Object.keys(t).forEach(function (k) { vars['--axcfs-' + k.replace(/_/g, '-')] = t[k]; });
		var sz = (D.sizes || {})[choice('size')] || [44, 40];
		vars['--axcfs-rail-size'] = sz[0] + 'px';
		vars['--axcfs-btn-size'] = sz[1] + 'px';
		$.extend(vars, styleVars(), D.extra || {});
		var classes = [];
		if ($form.find('[data-var], [data-box], [data-pclass], [data-rclass], [data-vars]').length) {
			// On the Fine-tune tab its own fields replace the saved Pro values.
			Object.keys(D.extra || {}).forEach(function (k) { delete vars[k]; });
			fineVars(vars, classes);
		} else if (D.extraClasses) {
			classes = D.extraClasses.slice();
		}
		scoped.forEach(function (el) {
			var ps = [];
			for (var j = 0; j < el.style.length; j++) { if (el.style[j].indexOf('--') === 0) { ps.push(el.style[j]); } }
			ps.forEach(function (p) { el.style.removeProperty(p); });
		});
		scoped = [];
		Object.keys(vars).forEach(function (k) {
			var at = k.indexOf('|');
			if (at === -1) { preview.style.setProperty(k, vars[k]); return; }
			$(preview).find(k.slice(0, at)).each(function () { this.style.setProperty(k.slice(at + 1), vars[k]); scoped.push(this); });
		});

		// Layout classes.
		var layout = choice('bar_layout') === 'horizontal' ? 'horizontal' : 'vertical';
		var edge = choice('bar_edge');
		var align = choice('bar_align') || 'start';
		var side, rc = [];
		if (layout === 'vertical') {
			edge = edge === 'right' ? 'right' : 'left';
			side = edge;
			rc.push('axcfs-layout-v', 'axcfs-valign-' + ({ start: 'top', center: 'middle', end: 'bottom' })[align]);
		} else {
			edge = edge === 'top' ? 'top' : 'bottom';
			side = align === 'end' ? 'right' : 'left';
			rc.push('axcfs-layout-h', 'axcfs-edge-' + edge, 'axcfs-halign-' + align);
		}
		classes.filter(function (c) { return c.indexOf('root:') === 0; }).forEach(function (c) { rc.push(c.slice(5)); });
		var themeClass = 'axcfs-theme-' + theme;
		if (root) { root.className = [baseRoot, 'axcfs-side-' + side, rc.join(' '), themeClass].join(' '); }
		preview.className = [basePreview, themeClass, 'is-' + (layout === 'vertical' ? edge : 'h-' + edge), classes.filter(function (c) { return c.indexOf('root:') !== 0; }).join(' ')].join(' ');

		if (share) {
			var sc = [baseShare, themeClass];
			if (choice('share_layout') === 'stack') { sc.push('axcfs-share--stack'); }
			if (choice('share_align') && choice('share_align') !== 'left') { sc.push('axcfs-share--align-' + choice('share_align')); }
			if (choice('share_label') && choice('share_label') !== 'beside') { sc.push('axcfs-share--label-' + choice('share_label')); }
			share.className = sc.join(' ');
		}
		if (footer) {
			var fa = choice('footer_align');
			footer.className = 'axcfs-footer-row' + (fa && fa !== 'center' ? ' axcfs-footer-row--' + fa : '');
			$(footer).find('.axcfs-share').attr('class', 'axcfs-share axcfs-share--footer ' + themeClass);
		}
		$(preview).toggleClass('is-tleft', choice('table_corner') === 'left');

		// Hide arrow points the right way.
		var closer = side === 'right' ? 'right' : 'left';
		$(root).find('.axcfs-rail__hide').attr('data-dir', closer);

		$('.axcfs-custom-colors').prop('hidden', theme !== 'custom');
		$('.axcfs-match-note').prop('hidden', theme !== 'match');
	}

	/* Layout choices that depend on each other. */
	function syncLayout() {
		var $edge = $form.find('.axcfs-seg[data-key="bar_edge"]');
		var $align = $form.find('.axcfs-seg[data-key="bar_align"]');
		if (!$edge.length) { return; }
		var vertical = choice('bar_layout') !== 'horizontal';
		var ok = vertical ? ['left', 'right'] : ['top', 'bottom'];
		$edge.find('.axcfs-seg__opt').each(function () {
			$(this).prop('hidden', ok.indexOf($(this).data('value')) === -1);
		});
		var $cur = $edge.find('input:checked');
		if (!$cur.length || ok.indexOf($cur.val()) === -1) {
			$edge.find('input[value="' + (vertical ? 'left' : 'bottom') + '"]').prop('checked', true);
		}
		var names = vertical ? { start: L.top, center: L.middle, end: L.bottom } : { start: L.left, center: L.center, end: L.right };
		$align.find('.axcfs-seg__opt').each(function () { $(this).find('b').text(names[$(this).data('value')] || ''); });
		$('.axcfs-only-v').prop('hidden', !vertical);
	}

	/* ---------- Unsaved changes ---------- */

	var dirty = false, submitting = false;
	function markDirty() {
		if (dirty) { return; }
		dirty = true;
		$('.axcfs-design-state').text(L.unsaved || '').addClass('is-warn');
	}

	$form.on('change input', 'input, select, textarea', function () {
		if ($(this).attr('name') === 'axcfs_style[bar_layout]') { syncLayout(); }
		markDirty();
		render();
	});
	$form.on('axcfs:change', '.axcfs-cc', function () { markDirty(); render(); });
	$form.on('submit', function () { submitting = true; });
	window.addEventListener('beforeunload', function (e) {
		if (dirty && !submitting) {
			e.preventDefault();
			e.returnValue = L.leave || '';
			return L.leave;
		}
	});

	syncLayout();
	render();
});
