/**
 * Gawao Timeline — Admin Visual Shortcode Builder & Story Meta Box Interactions (Zero jQuery)
 */
(function () {
	'use strict';

	function initShortcodeBuilder() {
		var box = document.getElementById('gtl-shortcode-builder');
		var output = document.getElementById('gtl-shortcode-output');
		if (!box || !output) {
			return;
		}

		var elLayout = document.getElementById('gtl-b-layout');
		var elSource = document.getElementById('gtl-b-source');
		var elGroup = document.getElementById('gtl-b-group');
		var elCategory = document.getElementById('gtl-b-category');
		var elGroupWrap = document.getElementById('gtl-b-group-wrap');
		var elCatWrap = document.getElementById('gtl-b-cat-wrap');
		var elOrder = document.getElementById('gtl-b-order');
		var elContent = document.getElementById('gtl-b-content');
		var elLimit = document.getElementById('gtl-b-limit');
		var elAccent = document.getElementById('gtl-b-accent');
		var elAccentPicker = document.getElementById('gtl-b-accent-picker');
		var elJump = document.getElementById('gtl-b-jumpbar');
		var elFilter = document.getElementById('gtl-b-filter');
		var elSchema = document.getElementById('gtl-b-schema');
		var copyBtn = document.getElementById('gtl-copy-btn');

		function rebuild() {
			var parts = ['[gawao_timeline'];
			var source = elSource.value;

			if (elGroupWrap && elCatWrap) {
				elGroupWrap.style.display = source === 'stories' ? '' : 'none';
				elCatWrap.style.display = source === 'posts' ? '' : 'none';
			}

			if (elLayout.value !== 'vertical') {
				parts.push('layout="' + elLayout.value + '"');
			}
			if (source !== 'stories') {
				parts.push('source="posts"');
			}
			if (source === 'stories' && elGroup && elGroup.value) {
				parts.push('group="' + elGroup.value + '"');
			}
			if (source === 'posts' && elCategory && elCategory.value) {
				parts.push('category="' + elCategory.value + '"');
			}
			if (elOrder.value !== 'ASC') {
				parts.push('order="' + elOrder.value + '"');
			}
			var lim = parseInt(elLimit.value, 10);
			if (lim && lim !== 30) {
				parts.push('limit="' + lim + '"');
			}
			if (elContent.value !== 'excerpt') {
				parts.push('content="' + elContent.value + '"');
			}
			if (!elFilter.checked) {
				parts.push('filter="no"');
			}
			if (!elJump.checked) {
				parts.push('jump_bar="no"');
			}
			if (!elSchema.checked) {
				parts.push('schema="no"');
			}
			var acc = (elAccent.value || '').trim();
			if (acc && acc.toLowerCase() !== '#1a73e8') {
				parts.push('accent="' + acc + '"');
			}

			output.textContent = parts.join(' ') + ']';
		}

		if (elAccentPicker && elAccent) {
			elAccentPicker.addEventListener('input', function () {
				elAccent.value = elAccentPicker.value;
				rebuild();
			});
			elAccent.addEventListener('input', function () {
				if (/^#[0-9a-fA-F]{6}$/.test(elAccent.value.trim())) {
					elAccentPicker.value = elAccent.value.trim();
				}
				rebuild();
			});
		}

		var controls = box.querySelectorAll('select, input');
		for (var i = 0; i < controls.length; i++) {
			controls[i].addEventListener('change', rebuild);
			controls[i].addEventListener('input', rebuild);
		}

		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				var text = output.textContent;
				var labelSpan = copyBtn.querySelector('.gtl-copy-label');
				var i18n = window.GawaoTimelineAdmin || {};
				var showDone = function () {
					if (!labelSpan) {
						return;
					}
					labelSpan.textContent = i18n.copiedText || 'Copied!';
					setTimeout(function () {
						labelSpan.textContent = i18n.copyText || 'Copy Shortcode';
					}, 1800);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(showDone);
				} else {
					var ta = document.createElement('textarea');
					ta.value = text;
					document.body.appendChild(ta);
					ta.select();
					document.execCommand('copy');
					document.body.removeChild(ta);
					showDone();
				}
			});
		}

		rebuild();
	}

	function initMetaBox() {
		var picker = document.getElementById('gtl-icon-picker');
		if (picker) {
			var options = picker.querySelectorAll('.gtl-icon-option');
			options.forEach(function (opt) {
				var radio = opt.querySelector('input[type="radio"]');
				if (!radio) {
					return;
				}
				radio.addEventListener('change', function () {
					options.forEach(function (o) {
						o.classList.remove('is-selected');
					});
					if (radio.checked) {
						opt.classList.add('is-selected');
					}
				});
			});
		}

		var colorInput = document.getElementById('gawao_tl_color');
		var colorPicker = document.getElementById('gawao_tl_color_picker');
		if (colorInput && colorPicker) {
			colorPicker.addEventListener('input', function () {
				colorInput.value = colorPicker.value;
			});
			colorInput.addEventListener('input', function () {
				if (/^#[0-9a-fA-F]{6}$/.test(colorInput.value.trim())) {
					colorPicker.value = colorInput.value.trim();
				}
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initShortcodeBuilder();
			initMetaBox();
		});
	} else {
		initShortcodeBuilder();
		initMetaBox();
	}
})();
