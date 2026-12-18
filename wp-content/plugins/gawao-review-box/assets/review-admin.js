/**
 * Gawao Review Box & Specs Table — Admin Dashboard, Meta Box Repeaters,
 * Live Overall Score Calculator, Media Picker & Native Gawao Link Page Quick-Pick.
 */
(function () {
	'use strict';

	function copyToClipboard(text, triggerEl) {
		if (!text) {
			return;
		}
		var done = function () {
			if (!triggerEl) {
				return;
			}
			var orig = triggerEl.getAttribute('data-orig-text') || triggerEl.textContent;
			triggerEl.setAttribute('data-orig-text', orig);
			triggerEl.textContent = (window.GawaoReviewAdmin && window.GawaoReviewAdmin.copiedText) || 'Copied!';
			setTimeout(function () {
				triggerEl.textContent = orig;
			}, 1400);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done);
		} else {
			var ta = document.createElement('textarea');
			ta.value = text;
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild(ta);
			ta.select();
			try {
				document.execCommand('copy');
				done();
			} catch (e) {}
			document.body.removeChild(ta);
		}
	}

	// Click-to-copy shortcode pills across List Table, Dashboard & Meta Box.
	document.addEventListener('click', function (e) {
		var pill = e.target.closest('.grb-copy-pill');
		if (pill) {
			e.preventDefault();
			copyToClipboard(pill.getAttribute('data-copy') || pill.textContent.trim(), pill);
		}
	});

	/* ------------------------------------------------------------------
	 * 1. Meta Box Interactive Logic (Repeaters, Live Score, Gawao Link Picker)
	 * ------------------------------------------------------------------ */
	var metabox = document.querySelector('.grb-metabox');
	if (metabox) {
		var enableToggle = document.getElementById('grb-enable-toggle');
		var fieldsBody = document.getElementById('grb-mb-fields-body');
		if (enableToggle && fieldsBody) {
			enableToggle.addEventListener('change', function () {
				fieldsBody.classList.toggle('is-collapsed', !enableToggle.checked);
			});
		}

		// Toggle SoftwareApplication fields
		var catSelect = document.getElementById('grb_category_type');
		var softExtra = document.getElementById('grb-software-extra');
		if (catSelect && softExtra) {
			catSelect.addEventListener('change', function () {
				softExtra.classList.toggle('is-hidden', catSelect.value !== 'SoftwareApplication');
			});
		}

		// Toggle Custom Badge text input
		var badgePreset = document.getElementById('grb_badge_preset');
		var badgeCustom = document.getElementById('grb_badge_custom');
		if (badgePreset && badgeCustom) {
			badgePreset.addEventListener('change', function () {
				badgeCustom.classList.toggle('is-hidden', badgePreset.value !== 'custom');
			});
		}

		// Toggle Custom Disclosure text input
		var discSelect = document.getElementById('grb_disclosure_mode');
		var discCustomWrap = document.getElementById('grb-custom-disclosure-wrap');
		if (discSelect && discCustomWrap) {
			discSelect.addEventListener('change', function () {
				discCustomWrap.classList.toggle('is-hidden', discSelect.value !== 'custom');
			});
		}

		// WordPress Media Library Image Picker
		var pickImgBtn = document.getElementById('grb-pick-image-btn');
		var imgInput = document.getElementById('grb_image_url');
		var mediaFrame = null;
		if (pickImgBtn && imgInput && window.wp && window.wp.media) {
			pickImgBtn.addEventListener('click', function (e) {
				e.preventDefault();
				if (mediaFrame) {
					mediaFrame.open();
					return;
				}
				mediaFrame = window.wp.media({
					title: (window.GawaoReviewAdmin && window.GawaoReviewAdmin.mediaTitle) || 'Select Product Image',
					button: {
						text: (window.GawaoReviewAdmin && window.GawaoReviewAdmin.mediaButton) || 'Use This Image'
					},
					multiple: false
				});
				mediaFrame.on('select', function () {
					var attachment = mediaFrame.state().get('selection').first().toJSON();
					if (attachment && attachment.url) {
						imgInput.value = attachment.url;
					}
				});
				mediaFrame.open();
			});
		}

		// Live Overall Score Calculation
		var liveOverallEl = document.getElementById('grb-live-overall');
		var manualInput = document.getElementById('grb_manual_score');
		var recalcScore = function () {
			if (!liveOverallEl) {
				return;
			}
			if (manualInput && manualInput.value.trim() !== '' && !isNaN(parseFloat(manualInput.value))) {
				var m = Math.max(0, Math.min(10, parseFloat(manualInput.value)));
				liveOverallEl.textContent = m.toFixed(1);
				return;
			}
			var rows = metabox.querySelectorAll('.grb-criteria-row');
			var sum = 0;
			var count = 0;
			rows.forEach(function (row) {
				var lbl = row.querySelector('input[type="text"]');
				var sc = row.querySelector('.grb-crit-score-input');
				if (lbl && lbl.value.trim() !== '' && sc && !isNaN(parseFloat(sc.value))) {
					sum += Math.max(0, Math.min(10, parseFloat(sc.value)));
					count++;
				}
			});
			liveOverallEl.textContent = count > 0 ? (sum / count).toFixed(1) : '0.0';
		};

		metabox.addEventListener('input', function (e) {
			if (
				e.target.classList.contains('grb-crit-score-input') ||
				e.target.id === 'grb_manual_score' ||
				e.target.closest('.grb-criteria-row')
			) {
				recalcScore();
			}
		});

		// Repeater Add Helpers
		var bindRepeaterAdd = function (btnId, listId, tplId) {
			var btn = document.getElementById(btnId);
			var list = document.getElementById(listId);
			var tpl = document.getElementById(tplId);
			if (!btn || !list || !tpl) {
				return;
			}
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				var clone = tpl.content.cloneNode(true);
				list.appendChild(clone);
				recalcScore();
			});
		};

		bindRepeaterAdd('grb-add-criterion', 'grb-criteria-rows', 'grb-tpl-criterion');
		bindRepeaterAdd('grb-add-spec', 'grb-specs-rows', 'grb-tpl-spec');
		bindRepeaterAdd('grb-add-cta', 'grb-cta-rows', 'grb-tpl-cta');

		// Repeater Remove Row + Native Gawao Link Page Quick-Pick Handler
		metabox.addEventListener('click', function (e) {
			var rem = e.target.closest('.grb-remove-row');
			if (rem) {
				e.preventDefault();
				var row = rem.closest('.grb-repeater-row');
				var list = row ? row.parentElement : null;
				if (row && list) {
					if (list.children.length > 1) {
						row.remove();
					} else {
						row.querySelectorAll('input[type="text"], input[type="url"]').forEach(function (inp) {
							inp.value = '';
						});
					}
					recalcScore();
				}
			}
		});

		metabox.addEventListener('change', function (e) {
			if (!e.target.classList.contains('grb-quickpick-gawao-link')) {
				return;
			}
			var select = e.target;
			var opt = select.options[select.selectedIndex];
			if (!opt || !opt.value) {
				return;
			}
			var cardRow = select.closest('.grb-cta-card-row');
			if (!cardRow) {
				return;
			}
			var urlInput = cardRow.querySelector('.grb-cta-url');
			var lblInput = cardRow.querySelector('.grb-cta-label');
			var relSelect = cardRow.querySelector('.grb-cta-rel');

			if (urlInput) {
				urlInput.value = opt.value;
			}
			if (lblInput && lblInput.value.trim() === '') {
				lblInput.value = opt.getAttribute('data-title') || '';
			}
			if (relSelect && opt.getAttribute('data-rel')) {
				relSelect.value = opt.getAttribute('data-rel');
			}
			select.selectedIndex = 0;
		});
	}

	/* ------------------------------------------------------------------
	 * 2. Dashboard Interactive Shortcode & Comparison Matrix Builder
	 * ------------------------------------------------------------------ */
	var bMode = document.getElementById('grb-b-mode');
	var bResult = document.getElementById('grb-b-result');
	if (bMode && bResult) {
		var bLang = document.getElementById('grb-b-lang');
		var bId = document.getElementById('grb-b-id');
		var bSchema = document.getElementById('grb-b-schema');
		var bAccent = document.getElementById('grb-b-accent');
		var singleWrap = document.getElementById('grb-b-single-wrap');
		var cmpWrap = document.getElementById('grb-b-cmp-wrap');
		var schemaWrap = document.getElementById('grb-b-schema-wrap');
		var copyBtn = document.getElementById('grb-b-copy-btn');

		var updateShortcode = function () {
			var mode = bMode.value;
			singleWrap.classList.toggle('is-hidden', mode !== 'single');
			cmpWrap.classList.toggle('is-hidden', mode !== 'comparison');
			if (schemaWrap) {
				schemaWrap.classList.toggle('is-hidden', mode !== 'single');
			}

			var parts = [];
			if (mode === 'comparison') {
				parts.push('[gawao_comparison');
				var checked = [];
				document.querySelectorAll('.grb-b-cmp-cb:checked').forEach(function (cb) {
					checked.push(cb.value);
				});
				parts.push('ids="' + (checked.length ? checked.join(',') : '101,102') + '"');
			} else {
				parts.push('[gawao_review');
				if (bId && bId.value !== '') {
					parts.push('id="' + bId.value + '"');
				}
				if (bSchema && bSchema.value !== '') {
					parts.push('schema="' + bSchema.value + '"');
				}
			}

			if (bLang && bLang.value !== '') {
				parts.push('lang="' + bLang.value + '"');
			}
			if (bAccent && bAccent.value.trim() !== '') {
				parts.push('accent="' + bAccent.value.trim() + '"');
			}

			bResult.textContent = parts.join(' ') + ']';
		};

		[bMode, bLang, bId, bSchema].forEach(function (el) {
			if (el) {
				el.addEventListener('change', updateShortcode);
			}
		});
		if (bAccent) {
			bAccent.addEventListener('input', updateShortcode);
		}
		document.querySelectorAll('.grb-b-cmp-cb').forEach(function (cb) {
			cb.addEventListener('change', updateShortcode);
		});
		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				copyToClipboard(bResult.textContent, copyBtn.querySelector('span:last-child'));
			});
		}

		updateShortcode();
	}
})();
