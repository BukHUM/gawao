/**
 * Gawao Smart TOC & Reading Progress — Admin UI Tabs, Live Interactive Preview & 1-Click Migration
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var cfg = window.GawaoTocAdmin || {};

		// 1. Tab switching.
		var tabs = document.querySelectorAll('.gawao-stoc-tab');
		var panels = document.querySelectorAll('.gawao-stoc-panel');
		var activeInput = document.getElementById('gawao-stoc-active-tab');

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				var target = tab.getAttribute('data-tab');
				tabs.forEach(function (t) {
					var on = t.getAttribute('data-tab') === target;
					t.classList.toggle('is-active', on);
					t.setAttribute('aria-selected', on ? 'true' : 'false');
				});
				panels.forEach(function (p) {
					p.classList.toggle('is-active', p.getAttribute('data-panel') === target);
				});
				if (activeInput) activeInput.value = target;
			});
		});

		// 2. Chip visual selection sync.
		document.querySelectorAll('.gawao-stoc-chip input[type="checkbox"]').forEach(function (cb) {
			cb.addEventListener('change', function () {
				var chip = cb.closest('.gawao-stoc-chip');
				if (chip) chip.classList.toggle('is-checked', cb.checked);
				syncPreview();
			});
		});

		document.querySelectorAll('.gawao-stoc-radio-box input[type="radio"]').forEach(function (rb) {
			rb.addEventListener('change', function () {
				document.querySelectorAll('.gawao-stoc-radio-box').forEach(function (box) {
					var input = box.querySelector('input[type="radio"]');
					box.classList.toggle('is-selected', !!(input && input.checked));
				});
				syncPreview();
			});
		});

		document.querySelectorAll('.gtoc-preset-radio').forEach(function (rb) {
			rb.addEventListener('change', function () {
				document.querySelectorAll('.gawao-stoc-preset-item').forEach(function (item) {
					var input = item.querySelector('input[type="radio"]');
					item.classList.toggle('is-selected', !!(input && input.checked));
				});
				syncPreview();
			});
		});

		// 3. Color Picker & Swatches.
		var picker = document.getElementById('gtoc-accent-picker');
		var hexInput = document.getElementById('gtoc-accent-color');

		if (picker && hexInput) {
			picker.addEventListener('input', function () {
				hexInput.value = picker.value;
				syncPreview();
			});
			hexInput.addEventListener('input', function () {
				if (/^#[0-9a-fA-F]{6}$/.test(hexInput.value.trim())) {
					picker.value = hexInput.value.trim();
				}
				syncPreview();
			});
		}

		document.querySelectorAll('.gawao-stoc-swatch').forEach(function (sw) {
			sw.addEventListener('click', function () {
				var c = sw.getAttribute('data-color');
				if (c && hexInput && picker) {
					hexInput.value = c;
					picker.value = c;
					syncPreview();
				}
			});
		});

		// 4. Live Interactive Preview Card bindings.
		var viewport = document.getElementById('gtoc-pv-viewport');
		var pvCard = document.getElementById('gtoc-pv-card');
		var pvToggle = document.getElementById('gtoc-pv-toggle');
		var pvTitleTxt = document.getElementById('gtoc-pv-title-txt');
		var pvDrawerTitle = document.getElementById('gtoc-pv-drawer-title');
		var pvRt = document.getElementById('gtoc-pv-rt');
		var pvChev = document.getElementById('gtoc-pv-chev');
		var pvProg = document.getElementById('gtoc-pv-prog');
		var pvFloat = document.getElementById('gtoc-pv-float');
		var pvPill = document.getElementById('gtoc-pv-pill');
		var pvPillLbl = document.getElementById('gtoc-pv-pill-lbl');
		var pvDrawer = document.getElementById('gtoc-pv-drawer');
		var pvDrawerClose = document.getElementById('gtoc-pv-drawer-close');
		var pvDark = document.getElementById('gtoc-preview-dark');

		if (pvDark && viewport) {
			pvDark.addEventListener('change', function () {
				viewport.classList.toggle('is-dark', pvDark.checked);
			});
		}

		if (pvToggle && pvCard) {
			pvToggle.addEventListener('click', function (e) {
				e.preventDefault();
				var colEl = document.getElementById('gtoc-collapsible');
				if (colEl && !colEl.checked) return;
				pvCard.classList.toggle('is-collapsed');
			});
		}

		if (pvPill && pvDrawer) {
			pvPill.addEventListener('click', function (e) {
				e.preventDefault();
				pvDrawer.hidden = !pvDrawer.hidden;
			});
		}
		if (pvDrawerClose && pvDrawer) {
			pvDrawerClose.addEventListener('click', function () {
				pvDrawer.hidden = true;
			});
		}

		document.querySelectorAll('#gtoc-pv-list a').forEach(function (a) {
			a.addEventListener('click', function (e) {
				e.preventDefault();
				document.querySelectorAll('#gtoc-pv-list li').forEach(function (li) {
					li.classList.remove('is-active');
				});
				if (a.parentElement) a.parentElement.classList.add('is-active');
			});
		});

		function setPreviewLang(lang) {
			if (!viewport) return;
			viewport.setAttribute('data-lang', lang);
			document.querySelectorAll('.gtoc-lang-btn').forEach(function (b) {
				b.classList.toggle('is-active', b.getAttribute('data-lang') === lang);
			});
			syncPreview();
		}

		document.querySelectorAll('.gtoc-lang-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				setPreviewLang(btn.getAttribute('data-lang') || 'en');
			});
		});

		document.querySelectorAll('[data-preview-lang]').forEach(function (badge) {
			badge.addEventListener('click', function () {
				setPreviewLang(badge.getAttribute('data-preview-lang') || 'en');
			});
		});

		function syncPreview() {
			if (!viewport || !pvCard) return;

			var lang = viewport.getAttribute('data-lang') || 'en';
			var inlineOn = document.getElementById('gtoc-inline-enabled');
			var hierOn = document.getElementById('gtoc-hierarchical');
			var colOn = document.getElementById('gtoc-collapsible');
			var defCol = document.getElementById('gtoc-default-collapsed');
			var rtOn = document.getElementById('gtoc-reading-time');
			var customTitle = document.getElementById('gtoc-custom-title');
			var titleModeEl = document.querySelector('input[name="title_mode"]:checked');
			var presetEl = document.querySelector('input[name="theme_preset"]:checked');
			var radiusEl = document.getElementById('gtoc-radius');
			var floatOn = document.getElementById('gtoc-floating-enabled');
			var floatPos = document.getElementById('gtoc-floating-pos');
			var progPos = document.getElementById('gtoc-progress-pos');
			var progHeight = document.getElementById('gtoc-progress-height');
			var progColor = document.getElementById('gtoc-progress-color');

			var accent = (hexInput && /^#[0-9a-fA-F]{3,6}$/.test(hexInput.value.trim())) ? hexInput.value.trim() : '#1a73e8';
			var pCol = (progColor && /^#[0-9a-fA-F]{3,6}$/.test(progColor.value.trim())) ? progColor.value.trim() : accent;
			var rad = radiusEl ? Math.max(0, Math.min(28, parseInt(radiusEl.value || '14', 10))) : 14;
			var pH = progHeight ? Math.max(2, Math.min(8, parseInt(progHeight.value || '3', 10))) : 3;

			viewport.style.setProperty('--pv-accent', accent);
			viewport.style.setProperty('--pv-prog', pCol);
			viewport.style.setProperty('--pv-radius', rad + 'px');
			viewport.style.setProperty('--pv-ph', pH + 'px');

			pvCard.style.display = (inlineOn && !inlineOn.checked) ? 'none' : '';

			var preset = presetEl ? presetEl.value : 'clean';
			pvCard.classList.remove('is-clean', 'is-tinted', 'is-minimal', 'is-bordered');
			pvCard.classList.add('is-' + preset);

			var titleMode = titleModeEl ? titleModeEl.value : 'auto';
			var resolvedTitle = (titleMode === 'custom' && customTitle && customTitle.value.trim() !== '')
				? customTitle.value.trim()
				: ((cfg.autoTitles && cfg.autoTitles[lang]) ? cfg.autoTitles[lang] : 'Table of Contents');

			if (pvTitleTxt) pvTitleTxt.textContent = resolvedTitle;
			if (pvDrawerTitle) pvDrawerTitle.textContent = resolvedTitle;
			if (pvRt) {
				pvRt.style.display = (rtOn && !rtOn.checked) ? 'none' : '';
				if (cfg.rtLabels && cfg.rtLabels[lang]) pvRt.textContent = cfg.rtLabels[lang];
			}
			if (pvPillLbl && cfg.pillLabels && cfg.pillLabels[lang]) {
				pvPillLbl.textContent = cfg.pillLabels[lang];
			}
			if (pvChev) {
				pvChev.style.display = (colOn && !colOn.checked) ? 'none' : '';
			}
			if (defCol && colOn && colOn.checked) {
				pvCard.classList.toggle('is-collapsed', defCol.checked);
			} else if (colOn && !colOn.checked) {
				pvCard.classList.remove('is-collapsed');
			}

			document.querySelectorAll('.gtoc-pv-num').forEach(function (n) {
				n.style.display = (hierOn && !hierOn.checked) ? 'none' : '';
			});

			var activeLvls = {};
			document.querySelectorAll('.gtoc-live-level').forEach(function (cb) {
				if (cb.checked) activeLvls[cb.value] = true;
			});
			['h2', 'h3', 'h4'].forEach(function (lv) {
				document.querySelectorAll('#gtoc-pv-list li.is-' + lv).forEach(function (li) {
					li.style.display = activeLvls[lv] ? '' : 'none';
				});
			});

			if (pvFloat) {
				pvFloat.style.display = (floatOn && !floatOn.checked) ? 'none' : '';
				var fp = floatPos ? floatPos.value : 'bottom_right';
				pvFloat.classList.toggle('is-left', fp === 'bottom_left');
				pvFloat.classList.toggle('is-right', fp !== 'bottom_left');
			}

			if (pvProg) {
				var pp = progPos ? progPos.value : 'top';
				pvProg.classList.remove('is-top', 'is-bottom', 'is-off');
				pvProg.classList.add('is-' + pp);
			}
		}

		[
			'gtoc-inline-enabled', 'gtoc-hierarchical', 'gtoc-collapsible',
			'gtoc-default-collapsed', 'gtoc-reading-time', 'gtoc-custom-title',
			'gtoc-radius', 'gtoc-floating-enabled', 'gtoc-floating-pos',
			'gtoc-progress-pos', 'gtoc-progress-height', 'gtoc-progress-color'
		].forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				el.addEventListener('input', syncPreview);
				el.addEventListener('change', syncPreview);
			}
		});

		syncPreview();

		// 5. Copy shortcode buttons.
		document.querySelectorAll('.gtoc-copy-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var text = btn.getAttribute('data-copy') || '';
				var span = btn.querySelector('span:last-child');
				if (!text) return;
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text);
				}
				if (span && cfg.i18n) {
					var orig = span.textContent;
					span.textContent = cfg.i18n.copied || 'Copied!';
					setTimeout(function () { span.textContent = orig; }, 1600);
				}
			});
		});

		// 6. 1-Click Migration AJAX handler.
		var migBtn = document.getElementById('gtoc-run-migration');
		var migRes = document.getElementById('gtoc-mig-result');
		if (migBtn && cfg.ajaxUrl) {
			migBtn.addEventListener('click', function () {
				migBtn.disabled = true;
				var labelSpan = migBtn.querySelector('span:last-child');
				var origTxt = labelSpan ? labelSpan.textContent : '';
				if (labelSpan && cfg.i18n) labelSpan.textContent = cfg.i18n.migrating || 'Migrating...';

				var body = new URLSearchParams();
				body.append('action', 'gawao_toc_migrate');
				body.append('nonce', cfg.nonce || '');
				body.append('source', 'auto');
				body.append('convert_shortcodes', '1');

				fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				})
					.then(function (r) { return r.json(); })
					.then(function (res) {
						migBtn.disabled = false;
						if (labelSpan) labelSpan.textContent = origTxt;
						if (migRes) {
							migRes.hidden = false;
							migRes.textContent = (res && res.success && res.data && res.data.summary)
								? res.data.summary
								: 'Migration failed.';
						}
						if (res && res.success && res.data && res.data.status) {
							var st = res.data.status;
							var ezEl = document.getElementById('gtoc-mig-ez-count');
							var lwEl = document.getElementById('gtoc-mig-lw-count');
							if (ezEl) ezEl.textContent = String(st.eztoc_posts || 0);
							if (lwEl) lwEl.textContent = String(st.lwptoc_posts || 0);
						}
					})
					.catch(function () {
						migBtn.disabled = false;
						if (labelSpan) labelSpan.textContent = origTxt;
					});
			});
		}
	});
})();
