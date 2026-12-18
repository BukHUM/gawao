/**
 * Gawao Cookie Consent (GDPR & PDPA) — Admin Interactive UI, Scanner, DSAR & Migration
 */
(function () {
	'use strict';

	var cfg = window.gawaoCookieAdmin || {};
	var dicts = cfg.dictionaries || {};

	// 1. Tab Switching
	document.querySelectorAll('.gawao-cc-tab').forEach(function (tabBtn) {
		tabBtn.addEventListener('click', function () {
			var tab = tabBtn.getAttribute('data-tab');
			document.querySelectorAll('.gawao-cc-tab').forEach(function (b) {
				b.classList.toggle('is-active', b === tabBtn);
			});
			document.querySelectorAll('.gawao-cc-pane').forEach(function (p) {
				p.classList.toggle('is-active', p.getAttribute('data-pane') === tab);
			});
			var hiddenTab = document.getElementById('gawao-cc-active-tab');
			if (hiddenTab) hiddenTab.value = tab;
		});
	});

	// 2. Live Preview Controls (9 Languages, Theme, Color, Equal Reject, Category Pills)
	document.querySelectorAll('.gawao-cc-lang-chip').forEach(function (chip) {
		chip.addEventListener('click', function () {
			var code = chip.getAttribute('data-preview-lang');
			var d = dicts[code];
			if (!d) return;
			document.querySelectorAll('.gawao-cc-lang-chip').forEach(function (c) {
				c.classList.toggle('is-active', c === chip);
			});
			var badge = document.getElementById('gcc-pv-lang-badge');
			var tEl = document.getElementById('gcc-pv-title');
			var dEl = document.getElementById('gcc-pv-desc');
			var cBtn = document.getElementById('gcc-pv-btn-cust');
			var rBtn = document.getElementById('gcc-pv-btn-rej');
			var aBtn = document.getElementById('gcc-pv-btn-acc');
			if (badge) badge.textContent = code.toUpperCase();
			if (tEl) tEl.textContent = d.banner_title;
			if (dEl) dEl.textContent = d.banner_desc;
			if (cBtn) cBtn.textContent = d.btn_customize;
			if (rBtn) rBtn.textContent = d.btn_reject_all;
			if (aBtn) aBtn.textContent = d.btn_accept_all;
		});
	});

	var colorInput = document.getElementById('gcc-primary-color');
	if (colorInput) {
		colorInput.addEventListener('input', function () {
			var pv = document.getElementById('gcc-pv-banner');
			if (pv) pv.style.setProperty('--pv-primary', colorInput.value);
		});
	}

	var themeSelect = document.getElementById('gcc-theme-mode');
	if (themeSelect) {
		var applyPvTheme = function () {
			var stage = document.getElementById('gcc-pv-stage');
			if (stage) stage.classList.toggle('is-dark', themeSelect.value === 'dark');
		};
		themeSelect.addEventListener('change', applyPvTheme);
		applyPvTheme();
	}

	var eqToggle = document.getElementById('gcc-equal-reject');
	if (eqToggle) {
		eqToggle.addEventListener('change', function () {
			var rBtn = document.getElementById('gcc-pv-btn-rej');
			if (rBtn) rBtn.classList.toggle('is-equal', eqToggle.checked);
		});
	}

	var pillsToggle = document.getElementById('gcc-show-pills');
	if (pillsToggle) {
		pillsToggle.addEventListener('change', function () {
			var chips = document.getElementById('gcc-pv-chips');
			if (chips) chips.hidden = !pillsToggle.checked;
		});
	}

	var langModeSel = document.getElementById('gcc-lang-mode');
	if (langModeSel) {
		langModeSel.addEventListener('change', function () {
			var box = document.getElementById('gcc-custom-copy-box');
			if (box) box.style.display = langModeSel.value === 'custom' ? '' : 'none';
		});
	}

	// 3. Add / Remove Cookie Inventory Rows
	var addRowBtn = document.getElementById('gcc-add-cookie-row');
	if (addRowBtn) {
		addRowBtn.addEventListener('click', function () {
			var tbody = document.querySelector('#gcc-inventory-table tbody');
			if (!tbody) return;
			var tr = document.createElement('tr');
			tr.innerHTML =
				'<td><input type="text" name="inv_name[]" class="gawao-cc-input" placeholder="_cookie_name" /></td>' +
				'<td><input type="text" name="inv_provider[]" class="gawao-cc-input" placeholder="Provider" /></td>' +
				'<td><select name="inv_category[]" class="gawao-cc-select">' +
					'<option value="necessary">Necessary</option>' +
					'<option value="functional" selected>Functional</option>' +
					'<option value="analytics">Analytics</option>' +
					'<option value="marketing">Marketing</option>' +
				'</select></td>' +
				'<td><input type="text" name="inv_type[]" class="gawao-cc-input" value="HTTP Cookie" /></td>' +
				'<td><input type="text" name="inv_duration[]" class="gawao-cc-input" placeholder="1 year" /></td>' +
				'<td>' +
					'<input type="text" name="inv_purpose_en[]" class="gawao-cc-input" placeholder="Purpose (EN)" style="margin-bottom:4px;" />' +
					'<input type="text" name="inv_purpose_th[]" class="gawao-cc-input" placeholder="วัตถุประสงค์ (TH)" />' +
				'</td>' +
				'<td><button type="button" class="button-link-delete gcc-remove-row">&times;</button></td>';
			tbody.appendChild(tr);
		});
	}

	document.addEventListener('click', function (e) {
		var rm = e.target && e.target.closest ? e.target.closest('.gcc-remove-row') : null;
		if (rm) {
			var tr = rm.closest('tr');
			if (tr && tr.parentNode) tr.parentNode.removeChild(tr);
		}
	});

	// 4. 1-Click Live Cookie & Script Scanner
	var scanBtn = document.getElementById('gcc-run-scan-btn');
	if (scanBtn) {
		scanBtn.addEventListener('click', function () {
			if (!cfg.ajaxUrl) return;
			scanBtn.disabled = true;
			var box = document.getElementById('gcc-scan-report');
			if (box) {
				box.hidden = false;
				box.textContent = cfg.adminLang === 'th' ? 'กำลังสแกนหน้าแรกและบทความตัวอย่างแบบผู้ชมทั่วไป...' : 'Scanning homepage & sample post as anonymous guest...';
			}

			var fd = new FormData();
			fd.append('action', 'gawao_cookie_run_scan');
			fd.append('nonce', cfg.nonce || '');

			window.fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					scanBtn.disabled = false;
					if (!box) return;
					if (!res || !res.success || !res.data) {
						box.textContent = 'Scan failed.';
						return;
					}
					var rep = res.data.report;
					var svcs = (rep.detected_services || []).map(function (s) { return s.label; });
					var lines = [];
					lines.push((cfg.adminLang === 'th' ? 'สแกนสำเร็จ (' : 'Scanned ') + rep.pages_scanned + (cfg.adminLang === 'th' ? ' หน้า) — ' : ' page(s) — ') + rep.scanned_at);
					if (rep.edge_cache_safe) {
						lines.push(cfg.adminLang === 'th' ? '✓ 0 HTTP Guest Set-Cookie (Cloudflare CF=HIT ปลอดภัย 100%)' : '✓ 0 HTTP Guest Set-Cookie headers (100% Cloudflare CF=HIT safe)');
					} else {
						lines.push('⚠ Server Set-Cookie detected: ' + (rep.guest_set_cookies || []).join(', '));
					}
					lines.push((cfg.adminLang === 'th' ? 'บริการภายนอกที่พบ: ' : 'Detected Services: ') + (svcs.length ? svcs.join(', ') : '0 external trackers'));
					if (rep.inventory_added > 0) {
						lines.push((cfg.adminLang === 'th' ? '+ เพิ่มคุกกี้ใหม่ลงตารางแล้ว ' : '+ Added ') + rep.inventory_added + (cfg.adminLang === 'th' ? ' รายการ (รีเฟรชหน้าเพื่อดูตารางล่าสุด)' : ' new item(s) to Cookie Inventory (refresh to edit)'));
					}
					box.textContent = lines.join(' · ');
				})
				.catch(function () {
					scanBtn.disabled = false;
					if (box) box.textContent = 'Network error while scanning.';
				});
		});
	}

	// 5. Consent Receipt Search Redirect
	var searchBtn = document.getElementById('gcc-receipt-search-btn');
	if (searchBtn) {
		searchBtn.addEventListener('click', function () {
			var inp = document.getElementById('gcc-receipt-search');
			var val = inp ? inp.value.trim() : '';
			var url = new URL(window.location.href);
			url.searchParams.set('tab', 'logs');
			if (val) {
				url.searchParams.set('receipt_q', val);
			} else {
				url.searchParams.delete('receipt_q');
			}
			window.location.href = url.toString();
		});
	}

	// 6. DSAR Status Updater
	document.querySelectorAll('.gcc-save-dsar-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var id = btn.getAttribute('data-id');
			var row = btn.closest('tr');
			var sel = row ? row.querySelector('.gcc-dsar-status') : null;
			if (!id || !sel || !cfg.ajaxUrl) return;

			btn.disabled = true;
			var fd = new FormData();
			fd.append('action', 'gawao_cookie_update_dsar');
			fd.append('nonce', cfg.nonce || '');
			fd.append('dsar_id', id);
			fd.append('status', sel.value);

			window.fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					btn.disabled = false;
					if (res && res.success) {
						btn.textContent = '✓ Saved';
						setTimeout(function () { btn.textContent = cfg.adminLang === 'th' ? 'อัปเดต' : 'Update'; }, 1800);
					}
				})
				.catch(function () { btn.disabled = false; });
		});
	});

	// 7. 1-Click Migration Runner
	var migBtn = document.getElementById('gcc-run-migration-btn');
	if (migBtn) {
		migBtn.addEventListener('click', function () {
			if (!cfg.ajaxUrl) return;
			migBtn.disabled = true;
			var box = document.getElementById('gcc-mig-feedback');
			var fd = new FormData();
			fd.append('action', 'gawao_cookie_migrate');
			fd.append('nonce', cfg.nonce || '');

			window.fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					migBtn.disabled = false;
					if (box) {
						box.hidden = false;
						box.textContent = (res && res.data && res.data.message) ? res.data.message : 'Migration finished.';
					}
				})
				.catch(function () { migBtn.disabled = false; });
		});
	}
})();
