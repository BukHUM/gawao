/**
 * Gawao Instant Search (Ctrl+K) — Admin Interactive Controls (Zero jQuery)
 */
(function () {
	'use strict';

	var cfg = window.GawaoSearchAdmin || {};
	var i18n = cfg.i18n || {};

	// 1. Tab switching
	var tabs = document.querySelectorAll('.gis-tab');
	var panels = document.querySelectorAll('.gis-panel');
	var tabInput = document.getElementById('gis-active-tab-input');

	tabs.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var target = btn.getAttribute('data-tab');
			tabs.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
			panels.forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-panel') === target); });
			if (tabInput) tabInput.value = target;
		});
	});

	// 2. Accent color live hex preview
	var colorInp = document.getElementById('gis-accent');
	var colorHex = document.getElementById('gis-accent-hex');
	if (colorInp && colorHex) {
		colorInp.addEventListener('input', function () {
			colorHex.textContent = colorInp.value;
		});
	}

	// 3. 1-Click Live Command Palette Test buttons
	function openLivePreview() {
		if (window.GawaoInstantSearch && typeof window.GawaoInstantSearch.open === 'function') {
			window.GawaoInstantSearch.open();
		}
	}
	['gis-btn-test-top', 'gis-btn-test-tab'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el) el.addEventListener('click', openLivePreview);
	});

	// 4. Shortcode 1-Click Copy buttons
	document.querySelectorAll('.gis-copy-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var targetEl = document.getElementById(btn.getAttribute('data-copy-target'));
			if (!targetEl) return;
			var text = targetEl.textContent.trim();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text);
			}
			var orig = btn.textContent;
			btn.textContent = i18n.copied || 'Copied!';
			setTimeout(function () { btn.textContent = i18n.copy || orig; }, 1600);
		});
	});

	// 5. 1-Click AJAX Static JSON Index Rebuild
	var rebuildBtns = [
		document.getElementById('gis-btn-rebuild-top'),
		document.getElementById('gis-btn-rebuild-table')
	].filter(Boolean);

	function escHtml(s) {
		return String(s || '').replace(/[&<>"]/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
		});
	}

	function triggerRebuild() {
		if (!cfg.ajaxUrl) return;
		var statusEl = document.getElementById('gis-rebuild-status');

		rebuildBtns.forEach(function (b) {
			b.disabled = true;
			var ico = b.querySelector('.dashicons');
			var lbl = b.querySelector('.gis-rebuild-lbl');
			if (ico) ico.classList.add('gis-spin');
			if (lbl) lbl.textContent = i18n.rebuilding || 'Rebuilding...';
		});

		var body = new URLSearchParams();
		body.append('action', 'gawao_instant_search_rebuild');
		body.append('nonce', cfg.nonce || '');

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success || !res.data) return;
				var d = res.data;
				var kpiItems = document.getElementById('gis-kpi-items');
				var kpiFiles = document.getElementById('gis-kpi-files');
				var tbody = document.getElementById('gis-shards-tbody');

				if (kpiItems && d.totalItems !== undefined) kpiItems.textContent = d.totalItems;
				if (kpiFiles && d.filesLabel) kpiFiles.textContent = d.filesLabel;

				if (tbody && Array.isArray(d.rows)) {
					tbody.innerHTML = d.rows.map(function (r) {
						return '<tr>' +
							'<td><span class="gis-pill">' + escHtml(r.shard) + '</span></td>' +
							'<td><a href="' + escHtml(r.url) + '" target="_blank" rel="noopener" class="gis-code-link"><code>uploads/gawao-search/' + escHtml(r.file) + '</code></a></td>' +
							'<td><strong>' + escHtml(r.count) + '</strong></td>' +
							'<td>' + escHtml(r.size) + '</td>' +
							'<td>' + escHtml(r.updated) + '</td>' +
							'</tr>';
					}).join('');
				}

				if (statusEl) {
					statusEl.textContent = (i18n.rebuildDone || 'Rebuilt!') + ' (' + d.elapsedMs + ' ms)';
				}
			})
			.finally(function () {
				rebuildBtns.forEach(function (b) {
					b.disabled = false;
					var ico = b.querySelector('.dashicons');
					var lbl = b.querySelector('.gis-rebuild-lbl');
					if (ico) ico.classList.remove('gis-spin');
					if (lbl) lbl.textContent = i18n.rebuildBtn || 'Rebuild Static Index Now';
				});
			});
	}

	rebuildBtns.forEach(function (b) {
		b.addEventListener('click', triggerRebuild);
	});

	// 6. Pinned Quick Links visual repeater <-> textarea two-way sync
	var pinArea = document.getElementById('gis-pinned-textarea');
	var pinWrap = document.getElementById('gis-pin-repeater');
	var addPinBtn = document.getElementById('gis-add-pin-row');

	function syncRowsToTextarea() {
		if (!pinWrap || !pinArea) return;
		var lines = [];
		pinWrap.querySelectorAll('.gis-pin-row').forEach(function (row) {
			var inputs = row.querySelectorAll('input');
			var lbl = inputs[0].value.trim();
			var url = inputs[1].value.trim();
			var bdg = inputs[2].value.trim();
			var lng = inputs[3].value.trim();
			if (lbl || url) {
				var parts = [lbl, url, bdg || 'Quick Link'];
				if (lng) parts.push(lng);
				lines.push(parts.join(' | '));
			}
		});
		pinArea.value = lines.join('\n');
	}

	function addPinRow(lbl, url, bdg, lng) {
		if (!pinWrap) return;
		var row = document.createElement('div');
		row.className = 'gis-pin-row';
		row.innerHTML =
			'<input type="text" placeholder="Label (e.g. All Guides)" value="' + escHtml(lbl || '') + '">' +
			'<input type="text" placeholder="URL (e.g. /guides/)" value="' + escHtml(url || '') + '">' +
			'<input type="text" placeholder="Badge (e.g. Guide)" value="' + escHtml(bdg || '') + '">' +
			'<input type="text" placeholder="Lang" maxlength="5" value="' + escHtml(lng || '') + '">' +
			'<button type="button" class="gis-pin-del" title="Remove">&times;</button>';
		row.querySelectorAll('input').forEach(function (inp) {
			inp.addEventListener('input', syncRowsToTextarea);
		});
		row.querySelector('.gis-pin-del').addEventListener('click', function () {
			row.remove();
			syncRowsToTextarea();
		});
		pinWrap.appendChild(row);
	}

	function renderRowsFromTextarea() {
		if (!pinWrap || !pinArea) return;
		pinWrap.innerHTML = '';
		var lines = pinArea.value.split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
		if (!lines.length) {
			addPinRow('', '', '', '');
			return;
		}
		lines.forEach(function (line) {
			if (line.charAt(0) === '#') return;
			var p = line.split('|').map(function (s) { return s.trim(); });
			addPinRow(p[0] || '', p[1] || '', p[2] || '', p[3] || '');
		});
	}

	if (pinArea && pinWrap) {
		renderRowsFromTextarea();
		pinArea.addEventListener('change', renderRowsFromTextarea);
		if (addPinBtn) {
			addPinBtn.addEventListener('click', function () {
				addPinRow('', '', 'Quick Link', '');
			});
		}
	}
})();
