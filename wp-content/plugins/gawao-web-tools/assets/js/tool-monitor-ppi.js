/**
 * Tool 7 (Phase 1B): Monitor PPI, Viewing Distance & macOS / Windows 11 HiDPI Scaling Calculator
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-ppi');
		if (!root) return;
		var WT = window.GawaoWT;

		var elPreset = document.getElementById('gwt-ppi-preset');
		var elDiag = document.getElementById('gwt-ppi-diag');
		var elW = document.getElementById('gwt-ppi-w');
		var elH = document.getElementById('gwt-ppi-h');

		var elPpi = document.getElementById('gwt-ppi-val');
		var elPitch = document.getElementById('gwt-ppi-pitch');
		var elDist = document.getElementById('gwt-ppi-dist');
		var elWinScale = document.getElementById('gwt-ppi-win');
		var elLogical = document.getElementById('gwt-ppi-logical');
		var elMacVerdict = document.getElementById('gwt-ppi-mac-verdict');

		function applyPreset() {
			var v = elPreset.value;
			if (v !== 'custom') {
				var p = v.split('|');
				elDiag.value = p[0];
				elW.value = p[1];
				elH.value = p[2];
			}
			recalc();
		}

		function recalc() {
			var diag = Math.max(4, parseFloat(elDiag.value) || 27);
			var w = Math.max(320, parseInt(elW.value || '3840', 10));
			var h = Math.max(240, parseInt(elH.value || '2160', 10));

			var diagPx = Math.sqrt(w * w + h * h);
			var ppi = diagPx / diag;
			var pitchMm = 25.4 / ppi;

			// Retina distance (inches) where 1 arcminute (1/60 deg) matches 1 pixel: d = 1 / (ppi * tan(1/60 deg)) ≈ 3438 / ppi
			var retinaIn = 3438 / ppi;
			var retinaCm = retinaIn * 2.54;

			// Recommended Windows 11 Scaling
			var winPct = 100;
			if (ppi >= 240) winPct = 225;
			else if (ppi >= 195) winPct = 200;
			else if (ppi >= 150) winPct = 150;
			else if (ppi >= 122) winPct = 125;

			var factor = winPct / 100.0;
			var logW = Math.round(w / factor);
			var logH = Math.round(h / factor);

			elPpi.textContent = ppi.toFixed(1) + ' PPI';
			elPitch.textContent = 'Dot Pitch: ' + pitchMm.toFixed(3) + ' mm';
			elDist.textContent = Math.round(retinaCm) + ' cm (' + Math.round(retinaIn) + '")';
			elWinScale.textContent = winPct + '%';
			elLogical.textContent = logW + ' × ' + logH + ' px';

			// macOS HiDPI Zone classification
			if (ppi >= 205 && ppi <= 235) {
				elMacVerdict.className = 'gwt-verdict gwt-verdict-ok';
				elMacVerdict.textContent = '✓ ' + WT.str('ppi_mac_2x', 'macOS Ideal 2x Retina Zone (~218 PPI): Crisp integer scaling with zero GPU penalty.');
			} else if (ppi >= 98 && ppi <= 116) {
				elMacVerdict.className = 'gwt-verdict gwt-verdict-ok';
				elMacVerdict.textContent = '✓ ' + WT.str('ppi_mac_1x', 'macOS Native 1x Non-Retina Zone (~109 PPI): Correct UI size at native 1:1 resolution.');
			} else if (ppi >= 135 && ppi < 205) {
				elMacVerdict.className = 'gwt-verdict gwt-verdict-warn';
				elMacVerdict.textContent = '⚠ ' + WT.str('ppi_mac_frac', 'macOS Fractional HiDPI Zone (135–204 PPI): Use HiDPI "Looks like ' + logW + '×' + logH + '" (renders 5K buffer downscaled; sharp on Apple Silicon M1–M4, 100% native vector on Windows 11).');
			} else {
				elMacVerdict.className = 'gwt-verdict gwt-verdict-warn';
				elMacVerdict.textContent = 'ℹ ' + WT.str('ppi_mac_other', 'Low/Ultra-High Density (' + ppi.toFixed(0) + ' PPI): Adjust OS UI scaling to ' + winPct + '% for comfortable text size.');
			}
		}

		elPreset.addEventListener('change', applyPreset);
		[elDiag, elW, elH].forEach(function (el) {
			el.addEventListener('input', function () {
				elPreset.value = 'custom';
				recalc();
			});
		});

		applyPreset();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
