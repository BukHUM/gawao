/**
 * Gawao Lite Video & Embed Facade — Pure Vanilla JS Admin Controller (Zero jQuery)
 */
(function () {
	'use strict';

	var cfg = window.GawaoLiteEmbedAdmin || {};

	function qs(sel, ctx) {
		return (ctx || document).querySelector(sel);
	}

	function qsa(sel, ctx) {
		return Array.prototype.slice.call((ctx || document).querySelectorAll(sel));
	}

	function parseVideoInput(raw) {
		var url = (raw || '').trim();
		if (!url) return { provider: 'youtube', id: 'M7lc1UVf-VE', isShort: false };

		var yt = url.match(/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:(?:embed|shorts|live|v)\/|watch\?(?:[^#\s]*&)?v=))([a-zA-Z0-9_-]{11})/i);
		if (yt) {
			return {
				provider: 'youtube',
				id: yt[1],
				isShort: /youtube(?:-nocookie)?\.com\/shorts\//i.test(url)
			};
		}

		var vm = url.match(/(?:player\.vimeo\.com\/video\/|vimeo\.com\/(?:channels\/[^/?#\s]+\/|groups\/[^/?#\s]+\/videos\/|video\/)?)(\d{5,12})/i);
		if (vm) {
			return { provider: 'vimeo', id: vm[1], isShort: false };
		}

		if (/^[a-zA-Z0-9_-]{11}$/.test(url)) {
			return { provider: 'youtube', id: url, isShort: false };
		}

		return { provider: 'youtube', id: 'M7lc1UVf-VE', isShort: false };
	}

	function parseChaptersInput(raw) {
		var lines = (raw || '').split(/[|\r\n]+/);
		var out = [];
		for (var i = 0; i < lines.length; i++) {
			var line = lines[i].trim();
			if (!line) continue;
			var m = line.match(/^((?:\d{1,2}:)?\d{1,2}:\d{2})\s+(.+)$/);
			if (m) {
				var parts = m[1].split(':').map(function (n) { return parseInt(n, 10) || 0; });
				var sec = parts.length === 3 ? (parts[0] * 3600 + parts[1] * 60 + parts[2]) : (parts[0] * 60 + parts[1]);
				out.push({ time: m[1], label: m[2].trim(), seconds: sec });
			}
		}
		return out;
	}

	function initTabs() {
		var tabs = qsa('.gawao-le-tab');
		var panels = qsa('.gawao-le-panel');
		if (!tabs.length) return;

		tabs.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = btn.getAttribute('data-tab');
				tabs.forEach(function (t) { t.classList.toggle('is-active', t === btn); });
				panels.forEach(function (p) {
					p.classList.toggle('is-active', p.getAttribute('data-panel') === target);
				});
			});
		});
	}

	function postAjax(action, extra, onDone) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', cfg.nonce || '');
		if (extra) {
			Object.keys(extra).forEach(function (k) { fd.append(k, extra[k]); });
		}
		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		})
			.then(function (r) { return r.json(); })
			.then(function (res) { onDone(null, res); })
			.catch(function (err) { onDone(err, null); });
	}

	function initCacheButton() {
		var btns = qsa('.js-gle-clear-cache');
		btns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var orig = btn.innerHTML;
				btn.disabled = true;
				btn.textContent = (cfg.i18n && cfg.i18n.clearing) || 'Clearing...';

				postAjax('gawao_lite_embed_clear_cache', null, function (err, res) {
					btn.disabled = false;
					btn.innerHTML = orig;
					if (!err && res && res.success && res.data) {
						var kpi = qs('#gle-kpi-cache-count');
						var meta = qs('#gle-kpi-cache-size');
						if (kpi) kpi.textContent = res.data.count + ' files';
						if (meta) meta.textContent = res.data.formatted_size;
						var msg = qs('#gle-cache-msg');
						if (msg) {
							msg.textContent = res.data.message || 'Cache cleared.';
							msg.style.display = 'inline-block';
						}
					}
				});
			});
		});
	}

	function initMigrationButton() {
		var btn = qs('#gle-btn-migrate');
		if (!btn) return;
		btn.addEventListener('click', function () {
			var orig = btn.innerHTML;
			btn.disabled = true;
			btn.textContent = (cfg.i18n && cfg.i18n.migrating) || 'Importing...';

			postAjax('gawao_lite_embed_migrate', null, function (err, res) {
				btn.disabled = false;
				btn.innerHTML = orig;
				var out = qs('#gle-migrate-result');
				if (!err && res && res.success && res.data && out) {
					out.textContent = res.data.message;
					out.style.display = 'block';
					var chk = qs('input[name="enable_legacy_lyte"]');
					if (chk) chk.checked = true;
				}
			});
		});
	}

	function initShortcodeBuilder() {
		var urlIn = qs('#gle-b-url');
		var titleIn = qs('#gle-b-title');
		var aspectIn = qs('#gle-b-aspect');
		var schemaIn = qs('#gle-b-schema');
		var chapsIn = qs('#gle-b-chapters');
		var codeOut = qs('#gle-b-code');
		var copyBtn = qs('#gle-b-copy');
		var prevWrap = qs('#gle-b-preview-wrap');
		var prevBox = qs('#gle-b-preview-box');
		var prevImg = qs('#gle-b-preview-img');
		var prevTitle = qs('#gle-b-preview-title');
		var prevChaps = qs('#gle-b-preview-chaps');

		if (!urlIn || !codeOut || !prevBox) return;

		function escAttr(s) {
			return (s || '').replace(/"/g, '&quot;');
		}

		function updateBuilder() {
			var rawUrl = urlIn.value.trim() || 'https://www.youtube.com/watch?v=M7lc1UVf-VE';
			var parsed = parseVideoInput(rawUrl);
			var title = titleIn.value.trim();
			var aspect = aspectIn.value;
			var schema = schemaIn.value;
			var chapters = parseChaptersInput(chapsIn.value);

			var effAspect = aspect === 'auto' ? (parsed.isShort ? '9:16' : '16:9') : aspect;

			// Build shortcode string.
			var parts = ['[gawao_video url="' + escAttr(rawUrl) + '"'];
			if (title) parts.push('title="' + escAttr(title) + '"');
			if (aspect !== 'auto') parts.push('aspect="' + aspect + '"');
			if (chapters.length) {
				var chapStr = chapters.map(function (c) { return c.time + ' ' + c.label; }).join(' | ');
				parts.push('chapters="' + escAttr(chapStr) + '"');
			}
			if (schema !== 'auto') parts.push('schema="' + schema + '"');
			var sc = parts.join(' ') + ']';
			codeOut.textContent = sc;

			// Update Live Interactive Preview.
			var existingIframe = prevBox.querySelector('iframe');
			if (existingIframe) existingIframe.remove();
			prevBox.classList.remove('is-playing');

			var arMap = { '16:9': 'gle-ar-16-9', '9:16': 'gle-ar-9-16', '4:3': 'gle-ar-4-3', '1:1': 'gle-ar-1-1' };
			prevBox.className = 'gawao-lite-video ' + (arMap[effAspect] || 'gle-ar-16-9') + ' gle-btn-' + (cfg.playStyle || 'youtube');
			if (prevWrap) prevWrap.classList.toggle('is-vertical', effAspect === '9:16');

			var embedUrl = parsed.provider === 'vimeo'
				? 'https://player.vimeo.com/video/' + parsed.id + '?dnt=1'
				: 'https://www.youtube-nocookie.com/embed/' + parsed.id + '?rel=0&playsinline=1';
			prevBox.setAttribute('data-gle-embed', embedUrl);
			prevBox.setAttribute('data-provider', parsed.provider);
			prevBox.setAttribute('data-title', title || 'Video preview');

			if (prevImg && cfg.fallbackSvg) {
				prevImg.src = cfg.fallbackSvg;
			}

			if (prevTitle) {
				if (title) {
					prevTitle.textContent = title;
					prevTitle.style.display = 'block';
				} else {
					prevTitle.style.display = 'none';
				}
			}

			if (prevChaps) {
				prevChaps.innerHTML = '';
				if (chapters.length) {
					prevChaps.style.display = 'flex';
					chapters.forEach(function (ch) {
						var b = document.createElement('button');
						b.type = 'button';
						b.className = 'gle-chap';
						b.setAttribute('data-seek', String(ch.seconds));
						var st = document.createElement('span');
						st.className = 'gle-chap-t';
						st.textContent = ch.time;
						var sl = document.createElement('span');
						sl.className = 'gle-chap-l';
						sl.textContent = ch.label;
						b.appendChild(st);
						b.appendChild(sl);
						prevChaps.appendChild(b);
					});
				} else {
					prevChaps.style.display = 'none';
				}
			}
		}

		[urlIn, titleIn, aspectIn, schemaIn, chapsIn].forEach(function (el) {
			el.addEventListener('input', updateBuilder);
			el.addEventListener('change', updateBuilder);
		});

		var styleSel = qs('select[name="play_button_style"]');
		if (styleSel) {
			styleSel.addEventListener('change', function () {
				cfg.playStyle = styleSel.value;
				updateBuilder();
			});
		}

		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				var txt = codeOut.textContent || '';
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(txt);
				}
				var orig = copyBtn.innerHTML;
				copyBtn.textContent = (cfg.i18n && cfg.i18n.copied) || 'Copied!';
				setTimeout(function () { copyBtn.innerHTML = orig; }, 1600);
			});
		}

		updateBuilder();
	}

	document.addEventListener('DOMContentLoaded', function () {
		initTabs();
		initCacheButton();
		initMigrationButton();
		initShortcodeBuilder();
	});
})();
