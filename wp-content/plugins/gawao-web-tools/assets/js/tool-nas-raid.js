/**
 * Tool 3: NAS RAID / Synology SHR Capacity & 3-Year Power TCO Calculator
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-nas-raid');
		if (!root) return;
		var WT = window.GawaoWT;

		var curr = root.getAttribute('data-curr') || '$';
		var unitDrv = root.getAttribute('data-unit-drv') || 'drives';

		var baysEl = document.getElementById('gwt-nas-bays');
		var modeEl = document.getElementById('gwt-nas-mode');
		var rateEl = document.getElementById('gwt-nas-rate');
		var resetBtn = document.getElementById('gwt-nas-reset');

		var elUsable = document.getElementById('gwt-nas-usable');
		var elTib = document.getElementById('gwt-nas-tib');
		var elFault = document.getElementById('gwt-nas-fault');
		var elWatts = document.getElementById('gwt-nas-watts');
		var elCost1 = document.getElementById('gwt-nas-cost1');
		var elCost3 = document.getElementById('gwt-nas-cost3');

		var elLegU = document.getElementById('gwt-nas-leg-u');
		var elLegP = document.getElementById('gwt-nas-leg-p');
		var elLegW = document.getElementById('gwt-nas-leg-w');
		var elBarU = document.getElementById('gwt-nas-bar-u');
		var elBarP = document.getElementById('gwt-nas-bar-p');
		var elBarW = document.getElementById('gwt-nas-bar-w');
		var elBody = document.getElementById('gwt-nas-compare-body');

		// Default mixed drive example (4TB + 4TB + 8TB + 8TB) immediately showcases SHR advantage!
		var drives = [4, 4, 8, 8];
		var MAX_BAYS = 8;

		function calcMode(list, mode) {
			var n = list.length;
			var total = list.reduce(function (a, b) { return a + b; }, 0);
			if (n === 0) {
				return { valid: false, usable: 0, parity: 0, unused: 0, fault: 0 };
			}
			var sorted = list.slice().sort(function (a, b) { return a - b; });
			var minD = sorted[0];
			var usable = 0;
			var parity = 0;
			var fault = 0;

			if (mode === 'raid0') {
				usable = total;
				parity = 0;
				fault = 0;
			} else if (mode === 'raid1') {
				if (n < 2) return { valid: false };
				usable = minD;
				parity = minD * (n - 1);
				fault = n - 1;
			} else if (mode === 'raid5') {
				if (n < 3) return { valid: false };
				usable = minD * (n - 1);
				parity = minD;
				fault = 1;
			} else if (mode === 'raid6') {
				if (n < 4) return { valid: false };
				usable = minD * (n - 2);
				parity = minD * 2;
				fault = 2;
			} else if (mode === 'raid10') {
				if (n < 4 || n % 2 !== 0) return { valid: false };
				usable = minD * (n / 2);
				parity = minD * (n / 2);
				fault = 1;
			} else if (mode === 'shr') {
				if (n === 1) {
					usable = total;
					parity = 0;
					fault = 0;
				} else {
					// Synology SHR slices horizontal RAID-5/RAID-1 stripes across >=2 drives containing each slice
					var prev = 0;
					for (var i = 0; i < sorted.length; i++) {
						var slice = sorted[i] - prev;
						var rem = sorted.length - i;
						if (slice > 0 && rem >= 2) {
							usable += slice * (rem - 1);
							parity += slice;
						}
						prev = sorted[i];
					}
					fault = 1;
				}
			} else if (mode === 'shr2') {
				if (n < 4) return { valid: false };
				var prev2 = 0;
				for (var j = 0; j < sorted.length; j++) {
					var sl2 = sorted[j] - prev2;
					var rem2 = sorted.length - j;
					if (sl2 > 0 && rem2 >= 4) {
						usable += sl2 * (rem2 - 2);
						parity += sl2 * 2;
					}
					prev2 = sorted[j];
				}
				fault = 2;
			}

			var unused = Math.max(0, total - usable - parity);
			return {
				valid: true,
				usable: usable,
				parity: parity,
				unused: unused,
				fault: fault
			};
		}

		function renderBays() {
			baysEl.innerHTML = '';
			for (var i = 0; i < MAX_BAYS; i++) {
				var slot = document.createElement('div');
				if (i < drives.length) {
					slot.className = 'gwt-bay';
					var rm = document.createElement('button');
					rm.type = 'button';
					rm.className = 'gwt-bay-rm';
					rm.textContent = '×';
					rm.setAttribute('data-idx', String(i));
					rm.setAttribute('aria-label', 'Remove drive');
					slot.appendChild(rm);

					var num = document.createElement('strong');
					num.style.fontSize = '1.05rem';
					num.textContent = drives[i] + ' TB';
					slot.appendChild(num);

					var lbl = document.createElement('span');
					lbl.style.fontSize = '0.72rem';
					lbl.style.color = 'var(--gwt-muted)';
					lbl.textContent = 'Bay ' + (i + 1);
					slot.appendChild(lbl);
				} else {
					slot.className = 'gwt-bay is-empty';
					var emptyLbl = document.createElement('span');
					emptyLbl.style.fontSize = '0.78rem';
					emptyLbl.textContent = 'Bay ' + (i + 1);
					slot.appendChild(emptyLbl);
				}
				baysEl.appendChild(slot);
			}
		}

		function recalc() {
			renderBays();
			var total = drives.reduce(function (a, b) { return a + b; }, 0);
			var mode = modeEl.value || 'shr';
			var res = calcMode(drives, mode);

			if (!res.valid) {
				elUsable.textContent = 'N/A';
				elTib.textContent = 'Need more drives';
				elFault.textContent = '--';
				elBarU.style.width = '0%';
				elBarP.style.width = '0%';
				elBarW.style.width = '100%';
			} else {
				// 1 Decimal TB = 0.909495 Binary TiB shown in OS / DSM
				var tib = res.usable * 0.909495;
				elUsable.textContent = WT.fmtNum(res.usable, 1) + ' TB';
				elTib.textContent = '≈ ' + WT.fmtNum(tib, 2) + ' TiB (DSM / OS)';
				elFault.textContent = res.fault + ' ' + unitDrv;

				elLegU.textContent = WT.fmtNum(res.usable, 1) + ' TB';
				elLegP.textContent = WT.fmtNum(res.parity, 1) + ' TB';
				elLegW.textContent = WT.fmtNum(res.unused, 1) + ' TB';

				var denom = Math.max(1, total);
				elBarU.style.width = ((res.usable / denom) * 100).toFixed(1) + '%';
				elBarP.style.width = ((res.parity / denom) * 100).toFixed(1) + '%';
				elBarW.style.width = ((res.unused / denom) * 100).toFixed(1) + '%';
			}

			// 24/7 Power TCO: Base NAS chassis ~11W + ~5.2W average per 3.5" NAS HDD
			var avgWatts = drives.length > 0 ? (11 + drives.length * 5.2) : 0;
			var kwhYear = (avgWatts * 24 * 365) / 1000.0;
			var rate = Math.max(0, parseFloat(rateEl.value) || 0);
			var costYr = kwhYear * rate;

			elWatts.textContent = '~' + avgWatts.toFixed(0) + ' W (' + Math.round(kwhYear) + ' kWh/yr)';
			elCost1.textContent = curr + WT.fmtNum(costYr, curr === '₫' ? 0 : 0) + ' / yr';
			elCost3.textContent = '3 yrs: ' + curr + WT.fmtNum(costYr * 3, curr === '₫' ? 0 : 0);

			// Render comparison matrix across all modes
			var modes = [
				['shr', 'Synology SHR'],
				['shr2', 'Synology SHR-2'],
				['raid5', 'RAID 5'],
				['raid6', 'RAID 6'],
				['raid10', 'RAID 10'],
				['raid1', 'RAID 1'],
				['raid0', 'RAID 0']
			];
			elBody.innerHTML = '';
			modes.forEach(function (m) {
				var r = calcMode(drives, m[0]);
				var tr = document.createElement('tr');
				if (m[0] === mode) {
					tr.style.background = 'var(--gwt-primary-soft)';
					tr.style.fontWeight = '700';
				}
				if (!r.valid) {
					tr.innerHTML = '<td>' + m[1] + '</td><td colspan="4" style="color:var(--gwt-muted);">--</td>';
				} else {
					tr.innerHTML =
						'<td>' + m[1] + '</td>' +
						'<td>' + WT.fmtNum(r.usable, 1) + ' TB (' + WT.fmtNum(r.usable * 0.9095, 1) + ' TiB)</td>' +
						'<td>' + WT.fmtNum(r.parity, 1) + ' TB</td>' +
						'<td>' + WT.fmtNum(r.unused, 1) + ' TB</td>' +
						'<td>' + r.fault + ' ' + unitDrv + '</td>';
				}
				elBody.appendChild(tr);
			});
		}

		root.querySelectorAll('[data-gwt-add-hdd]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (drives.length >= MAX_BAYS) return;
				drives.push(parseInt(btn.getAttribute('data-gwt-add-hdd') || '4', 10));
				recalc();
			});
		});

		baysEl.addEventListener('click', function (e) {
			var rm = e.target.closest('.gwt-bay-rm');
			if (!rm) return;
			var idx = parseInt(rm.getAttribute('data-idx') || '-1', 10);
			if (idx >= 0 && idx < drives.length) {
				drives.splice(idx, 1);
				recalc();
			}
		});

		resetBtn.addEventListener('click', function () {
			drives = [];
			recalc();
		});

		modeEl.addEventListener('change', recalc);
		rateEl.addEventListener('input', recalc);

		recalc();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
