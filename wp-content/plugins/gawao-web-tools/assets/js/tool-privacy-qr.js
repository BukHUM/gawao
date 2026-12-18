/**
 * Tool 5: Photo EXIF/GPS Metadata Stripper + WebP Converter & Pure-JS Offline QR Studio
 */
(function () {
	'use strict';

	// =========================================================================
	// Pure-JS ISO/IEC 18004 QR Code Matrix Encoder (Versions 1..10, ECC Level L/M, UTF-8 Byte Mode)
	// Zero external dependencies, 100% offline.
	// =========================================================================
	var QR = (function () {
		// GF(256) log/exp tables (primitive polynomial 0x11D = 285)
		var EXP = new Uint8Array(512);
		var LOG = new Uint8Array(256);
		(function () {
			var x = 1;
			for (var i = 0; i < 255; i++) {
				EXP[i] = x;
				LOG[x] = i;
				x <<= 1;
				if (x & 0x100) x ^= 0x11D;
			}
			for (var j = 255; j < 512; j++) {
				EXP[j] = EXP[j - 255];
			}
		})();

		function gfMul(a, b) {
			if (a === 0 || b === 0) return 0;
			return EXP[LOG[a] + LOG[b]];
		}

		function rsGeneratorPoly(degree) {
			var poly = [1];
			for (var i = 0; i < degree; i++) {
				var next = new Array(poly.length + 1).fill(0);
				var root = EXP[i];
				for (var j = 0; j < poly.length; j++) {
					next[j] ^= poly[j];
					next[j + 1] ^= gfMul(poly[j], root);
				}
				poly = next;
			}
			return poly;
		}

		function rsRemainder(data, degree) {
			var gen = rsGeneratorPoly(degree);
			var res = new Array(degree).fill(0);
			for (var i = 0; i < data.length; i++) {
				var factor = data[i] ^ res.shift();
				res.push(0);
				for (var j = 0; j < degree; j++) {
					res[j] ^= gfMul(gen[j + 1], factor);
				}
			}
			return res;
		}

		// ECC Level M specification for Versions 1..10: [totalCodewords, ecPerBlock, g1Blocks, g1DataCw, g2Blocks, g2DataCw]
		var V_SPEC_M = [
			null,
			[26, 10, 1, 16, 0, 0],
			[44, 16, 1, 28, 0, 0],
			[70, 26, 1, 44, 0, 0],
			[100, 18, 2, 32, 0, 0],
			[134, 24, 2, 43, 0, 0],
			[172, 16, 4, 27, 0, 0],
			[196, 18, 4, 31, 0, 0],
			[242, 22, 2, 38, 2, 39],
			[292, 22, 3, 36, 2, 37],
			[346, 26, 4, 43, 1, 44]
		];

		var ALIGN_POS = [
			[],
			[],
			[6, 18],
			[6, 22],
			[6, 26],
			[6, 30],
			[6, 34],
			[6, 22, 38],
			[6, 24, 42],
			[6, 26, 46],
			[6, 28, 50]
		];

		function encode(text) {
			var utf8 = Array.from(new TextEncoder().encode(text || 'https://gawao.com'));
			var ver = 1;
			for (; ver <= 10; ver++) {
				var sp = V_SPEC_M[ver];
				var capCw = sp[2] * sp[3] + sp[4] * sp[5];
				var headerBits = 4 + (ver <= 9 ? 8 : 16);
				var maxBytes = Math.floor((capCw * 8 - headerBits) / 8);
				if (utf8.length <= maxBytes) break;
			}
			if (ver > 10) {
				utf8 = utf8.slice(0, 210);
				ver = 10;
			}

			var spec = V_SPEC_M[ver];
			var totalDataCw = spec[2] * spec[3] + spec[4] * spec[5];
			var bits = [];

			function pushBits(val, len) {
				for (var i = len - 1; i >= 0; i--) {
					bits.push((val >>> i) & 1);
				}
			}

			// Byte mode (0100) + char count
			pushBits(0x4, 4);
			pushBits(utf8.length, ver <= 9 ? 8 : 16);
			for (var i = 0; i < utf8.length; i++) pushBits(utf8[i], 8);

			var maxDataBits = totalDataCw * 8;
			pushBits(0, Math.min(4, maxDataBits - bits.length));
			while (bits.length % 8 !== 0) bits.push(0);

			var dataBytes = [];
			for (var b = 0; b < bits.length; b += 8) {
				var byteVal = 0;
				for (var k = 0; k < 8; k++) byteVal = (byteVal << 1) | bits[b + k];
				dataBytes.push(byteVal);
			}
			var padToggle = 0;
			while (dataBytes.length < totalDataCw) {
				dataBytes.push(padToggle % 2 === 0 ? 0xEC : 0x11);
				padToggle++;
			}

			// Split into blocks & compute RS ECC
			var dataBlocks = [];
			var ecBlocks = [];
			var offset = 0;
			for (var g1 = 0; g1 < spec[2]; g1++) {
				var blk1 = dataBytes.slice(offset, offset + spec[3]);
				offset += spec[3];
				dataBlocks.push(blk1);
				ecBlocks.push(rsRemainder(blk1, spec[1]));
			}
			for (var g2 = 0; g2 < spec[4]; g2++) {
				var blk2 = dataBytes.slice(offset, offset + spec[5]);
				offset += spec[5];
				dataBlocks.push(blk2);
				ecBlocks.push(rsRemainder(blk2, spec[1]));
			}

			// Interleave data and EC blocks
			var interleaved = [];
			var maxBlkLen = Math.max(spec[3], spec[5]);
			for (var c = 0; c < maxBlkLen; c++) {
				for (var db = 0; db < dataBlocks.length; db++) {
					if (c < dataBlocks[db].length) interleaved.push(dataBlocks[db][c]);
				}
			}
			for (var ec = 0; ec < spec[1]; ec++) {
				for (var eb = 0; eb < ecBlocks.length; eb++) {
					interleaved.push(ecBlocks[eb][ec]);
				}
			}

			var size = ver * 4 + 17;
			var modules = [];
			var isFunc = [];
			for (var r = 0; r < size; r++) {
				modules.push(new Uint8Array(size));
				isFunc.push(new Uint8Array(size));
			}

			function setFunc(x, y, dark) {
				if (x < 0 || y < 0 || x >= size || y >= size) return;
				modules[y][x] = dark ? 1 : 0;
				isFunc[y][x] = 1;
			}

			function drawFinder(cx, cy) {
				for (var dy = -4; dy <= 4; dy++) {
					for (var dx = -4; dx <= 4; dx++) {
						var dist = Math.max(Math.abs(dx), Math.abs(dy));
						setFunc(cx + dx, cy + dy, dist !== 2 && dist !== 4);
					}
				}
			}

			drawFinder(3, 3);
			drawFinder(size - 4, 3);
			drawFinder(3, size - 4);

			// Timing patterns
			for (var t = 0; t < size; t++) {
				if (!isFunc[6][t]) setFunc(t, 6, t % 2 === 0);
				if (!isFunc[t][6]) setFunc(6, t, t % 2 === 0);
			}

			// Alignment patterns
			var apos = ALIGN_POS[ver];
			for (var ay = 0; ay < apos.length; ay++) {
				for (var ax = 0; ax < apos.length; ax++) {
					if ((ax === 0 && ay === 0) || (ax === 0 && ay === apos.length - 1) || (ax === apos.length - 1 && ay === 0)) {
						continue;
					}
					for (var dy2 = -2; dy2 <= 2; dy2++) {
						for (var dx2 = -2; dx2 <= 2; dx2++) {
							setFunc(apos[ax] + dx2, apos[ay] + dy2, Math.max(Math.abs(dx2), Math.abs(dy2)) !== 1);
						}
					}
				}
			}

			// Reserve format info & dark module
			for (var f = 0; f <= 8; f++) {
				if (f !== 6) {
					if (!isFunc[8][f]) setFunc(f, 8, false);
					if (!isFunc[f][8]) setFunc(8, f, false);
				}
			}
			for (var f2 = 0; f2 < 8; f2++) {
				setFunc(size - 1 - f2, 8, false);
				setFunc(8, size - 1 - f2, false);
			}
			setFunc(8, size - 8, true);

			// Reserve version info for v >= 7
			if (ver >= 7) {
				var remV = ver;
				for (var vi = 0; vi < 12; vi++) remV = (remV << 1) ^ ((remV >>> 11) * 0x1F25);
				var vBits = (ver << 12) | remV;
				for (var vb = 0; vb < 18; vb++) {
					var bit = ((vBits >>> vb) & 1) !== 0;
					var va = size - 11 + (vb % 3);
					var vb2 = Math.floor(vb / 3);
					setFunc(vb2, va, bit);
					setFunc(va, vb2, bit);
				}
			}

			// Place interleaved data bits in zig-zag
			var allBits = [];
			for (var ib = 0; ib < interleaved.length; ib++) {
				for (var shift = 7; shift >= 0; shift--) {
					allBits.push((interleaved[ib] >>> shift) & 1);
				}
			}

			var bitIdx = 0;
			for (var right = size - 1; right >= 1; right -= 2) {
				if (right === 6) right = 5;
				for (var vert = 0; vert < size; vert++) {
					for (var j2 = 0; j2 < 2; j2++) {
						var xPos = right - j2;
						var upward = ((right + 1) & 2) === 0;
						var yPos = upward ? (size - 1 - vert) : vert;
						if (!isFunc[yPos][xPos] && bitIdx < allBits.length) {
							modules[yPos][xPos] = allBits[bitIdx++];
						}
					}
				}
			}

			// Apply Mask 0 ((x + y) % 2 === 0) and write ECC Level M (format 00) + Mask 000 -> data = 0b00000
			var maskId = 0;
			for (var my = 0; my < size; my++) {
				for (var mx = 0; mx < size; mx++) {
					if (!isFunc[my][mx] && ((mx + my) % 2 === 0)) {
						modules[my][mx] ^= 1;
					}
				}
			}

			// ECC Level M = 0 (binary 00), Mask = 0 (binary 000) => 5-bit = 0
			var fmtData = (0 << 3) | maskId;
			var fmtRem = fmtData;
			for (var fi = 0; fi < 10; fi++) fmtRem = (fmtRem << 1) ^ ((fmtRem >>> 9) * 0x537);
			var fmtBits = ((fmtData << 10) | fmtRem) ^ 0x5412;

			function fBit(idx) { return ((fmtBits >>> idx) & 1) !== 0; }

			for (var i1 = 0; i1 <= 5; i1++) setFunc(8, i1, fBit(i1));
			setFunc(8, 7, fBit(6));
			setFunc(8, 8, fBit(7));
			setFunc(7, 8, fBit(8));
			for (var i2 = 9; i2 < 15; i2++) setFunc(14 - i2, 8, fBit(i2));

			for (var i3 = 0; i3 < 8; i3++) setFunc(size - 1 - i3, 8, fBit(i3));
			for (var i4 = 8; i4 < 15; i4++) setFunc(8, size - 15 + i4, fBit(i4));

			return { size: size, modules: modules };
		}

		function toSVG(matrix, fgColor) {
			var q = 4; // Quiet zone modules
			var total = matrix.size + q * 2;
			var path = '';
			for (var y = 0; y < matrix.size; y++) {
				for (var x = 0; x < matrix.size; x++) {
					if (matrix.modules[y][x]) {
						path += 'M' + (x + q) + ',' + (y + q) + 'h1v1h-1z';
					}
				}
			}
			return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + total + ' ' + total + '" shape-rendering="crispEdges" width="100%" height="100%">' +
				'<rect width="100%" height="100%" fill="#ffffff"/>' +
				'<path d="' + path + '" fill="' + (fgColor || '#0f172a') + '"/>' +
				'</svg>';
		}

		return { encode: encode, toSVG: toSVG };
	})();

	// =========================================================================
	// Binary JPEG EXIF & GPS Tag Scanner (Read-Only DataView)
	// =========================================================================
	function scanJpegExif(arrayBuffer) {
		var dv = new DataView(arrayBuffer);
		var info = { hasExif: false, hasGps: false, make: '', model: '', date: '' };
		if (dv.byteLength < 12 || dv.getUint16(0, false) !== 0xFFD8) return info;

		var offset = 2;
		while (offset + 4 < dv.byteLength) {
			var marker = dv.getUint16(offset, false);
			offset += 2;
			if (marker === 0xFFDA || marker === 0xFFD9) break;
			var segLen = dv.getUint16(offset, false);
			if (marker === 0xFFE1 && offset + 10 < dv.byteLength) {
				// Check "Exif\0\0"
				if (dv.getUint32(offset + 2, false) === 0x45786966 && dv.getUint16(offset + 6, false) === 0x0000) {
					info.hasExif = true;
					var tiffStart = offset + 8;
					var little = dv.getUint16(tiffStart, false) === 0x4949;
					var firstIfd = tiffStart + dv.getUint32(tiffStart + 4, little);
					if (firstIfd + 2 < dv.byteLength) {
						var entries = dv.getUint16(firstIfd, little);
						for (var i = 0; i < entries; i++) {
							var ePos = firstIfd + 2 + i * 12;
							if (ePos + 12 > dv.byteLength) break;
							var tag = dv.getUint16(ePos, little);
							var count = dv.getUint32(ePos + 4, little);
							var valOff = tiffStart + dv.getUint32(ePos + 8, little);

							if (tag === 0x8825) {
								info.hasGps = true;
							} else if ((tag === 0x010F || tag === 0x0110 || tag === 0x0132) && count > 1 && count < 64 && valOff + count <= dv.byteLength) {
								var s = '';
								for (var c = 0; c < count - 1; c++) {
									var ch = dv.getUint8(valOff + c);
									if (ch >= 32 && ch <= 126) s += String.fromCharCode(ch);
								}
								if (tag === 0x010F) info.make = s.trim();
								if (tag === 0x0110) info.model = s.trim();
								if (tag === 0x0132) info.date = s.trim();
							}
						}
					}
				}
			}
			offset += segLen;
		}
		return info;
	}

	function init() {
		var root = document.getElementById('gwt-tool-privacy-qr');
		if (!root) return;
		var WT = window.GawaoWT;

		// =====================================================================
		// Tab 1: Photo EXIF/GPS Stripper & WebP Converter
		// =====================================================================
		var imgDrop = document.getElementById('gwt-img-drop');
		var imgIn = document.getElementById('gwt-img-file');
		var fmtSel = document.getElementById('gwt-img-fmt');
		var qualIn = document.getElementById('gwt-img-qual');
		var qualLbl = document.getElementById('gwt-img-qual-lbl');
		var resBox = document.getElementById('gwt-img-result');
		var alertEl = document.getElementById('gwt-img-exif-alert');
		var detEl = document.getElementById('gwt-img-exif-details');
		var thumbEl = document.getElementById('gwt-img-thumb');
		var nameEl = document.getElementById('gwt-img-name');
		var sizesEl = document.getElementById('gwt-img-sizes');
		var dlImgBtn = document.getElementById('gwt-img-dl');

		var loadedImg = null;
		var origSize = 0;
		var origBaseName = 'clean-photo';
		var cleanBlob = null;
		var outExt = 'webp';

		function reencodeImage() {
			if (!loadedImg) return;
			var canvas = document.createElement('canvas');
			canvas.width = loadedImg.naturalWidth;
			canvas.height = loadedImg.naturalHeight;
			var ctx = canvas.getContext('2d');
			var mime = fmtSel.value || 'image/webp';
			if (mime === 'image/jpeg') {
				ctx.fillStyle = '#ffffff';
				ctx.fillRect(0, 0, canvas.width, canvas.height);
			}
			ctx.drawImage(loadedImg, 0, 0);

			outExt = mime === 'image/png' ? 'png' : (mime === 'image/jpeg' ? 'jpg' : 'webp');
			var q = (parseInt(qualIn.value || '84', 10)) / 100.0;
			qualLbl.textContent = qualIn.value + '%';

			canvas.toBlob(function (blob) {
				if (!blob) return;
				cleanBlob = blob;
				var kbBefore = (origSize / 1024).toFixed(1) + ' KB';
				var kbAfter = (blob.size / 1024).toFixed(1) + ' KB';
				var diffPct = Math.round((1 - (blob.size / Math.max(1, origSize))) * 100);
				var diffTxt = diffPct >= 0
					? (' (' + WT.str('saved_pct') + ' ' + diffPct + '%)')
					: (' (' + WT.str('increased_pct') + Math.abs(diffPct) + '%)');
				nameEl.textContent = origBaseName + '-clean.' + outExt + ' (' + canvas.width + '×' + canvas.height + ' px)';
				sizesEl.textContent = kbBefore + ' → ' + kbAfter + diffTxt;
			}, mime, q);
		}

		function handleImageFile(file) {
			if (!file) return;
			origSize = file.size;
			origBaseName = file.name.replace(/\.[a-z0-9]+$/i, '');

			var bufReader = new FileReader();
			bufReader.onload = function (ev) {
				var exif = scanJpegExif(ev.target.result);
				resBox.removeAttribute('hidden');
				if (exif.hasGps) {
					alertEl.className = 'gwt-verdict gwt-verdict-err';
					alertEl.textContent = '⚠ ' + WT.str('gps_found');
				} else if (exif.hasExif) {
					alertEl.className = 'gwt-verdict gwt-verdict-warn';
					alertEl.textContent = 'ℹ ' + WT.str('exif_found');
				} else {
					alertEl.className = 'gwt-verdict gwt-verdict-ok';
					alertEl.textContent = '✓ ' + WT.str('exif_clean');
				}
				var parts = [];
				if (exif.make || exif.model) parts.push('Camera: ' + [exif.make, exif.model].filter(Boolean).join(' '));
				if (exif.date) parts.push('Timestamp: ' + exif.date);
				detEl.textContent = parts.join(' · ');
			};
			bufReader.readAsArrayBuffer(file);

			var url = URL.createObjectURL(file);
			var img = new Image();
			img.onload = function () {
				loadedImg = img;
				thumbEl.src = url;
				reencodeImage();
			};
			img.src = url;
		}

		imgDrop.addEventListener('click', function () { imgIn.click(); });
		imgIn.addEventListener('change', function () {
			if (imgIn.files && imgIn.files[0]) handleImageFile(imgIn.files[0]);
		});
		imgDrop.addEventListener('dragover', function (e) { e.preventDefault(); imgDrop.classList.add('is-dragover'); });
		imgDrop.addEventListener('dragleave', function () { imgDrop.classList.remove('is-dragover'); });
		imgDrop.addEventListener('drop', function (e) {
			e.preventDefault();
			imgDrop.classList.remove('is-dragover');
			if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
				handleImageFile(e.dataTransfer.files[0]);
			}
		});

		fmtSel.addEventListener('change', reencodeImage);
		qualIn.addEventListener('input', reencodeImage);
		dlImgBtn.addEventListener('click', function () {
			if (cleanBlob) WT.downloadBlob(cleanBlob, origBaseName + '-clean.' + outExt);
		});

		// =====================================================================
		// Tab 2: Pure-JS Offline QR Generator
		// =====================================================================
		var qrMode = document.getElementById('gwt-qr-mode');
		var paneUrl = document.getElementById('gwt-qr-pane-url');
		var paneWifi = document.getElementById('gwt-qr-pane-wifi');
		var qrText = document.getElementById('gwt-qr-text');
		var qrSsid = document.getElementById('gwt-qr-ssid');
		var qrPass = document.getElementById('gwt-qr-pass');
		var qrEnc = document.getElementById('gwt-qr-enc');
		var qrColor = document.getElementById('gwt-qr-color');
		var qrPreview = document.getElementById('gwt-qr-preview');
		var btnDlSvg = document.getElementById('gwt-qr-dl-svg');
		var btnDlPng = document.getElementById('gwt-qr-dl-png');

		var currentMatrix = null;
		var currentSvg = '';

		function escapeWifi(s) {
			return (s || '').replace(/([\\;,:"])/g, '\\$1');
		}

		function buildPayload() {
			if (qrMode.value === 'wifi') {
				var ssid = escapeWifi(qrSsid.value || 'Gawao_WiFi');
				var pass = escapeWifi(qrPass.value || '');
				var enc = qrEnc.value || 'WPA';
				return 'WIFI:T:' + enc + ';S:' + ssid + ';P:' + pass + ';;';
			}
			return qrText.value.trim() || 'https://gawao.com';
		}

		function renderQR() {
			if (qrMode.value === 'wifi') {
				paneUrl.setAttribute('hidden', '');
				paneWifi.removeAttribute('hidden');
			} else {
				paneWifi.setAttribute('hidden', '');
				paneUrl.removeAttribute('hidden');
			}
			currentMatrix = QR.encode(buildPayload());
			currentSvg = QR.toSVG(currentMatrix, qrColor.value || '#0f172a');
			qrPreview.innerHTML = currentSvg;
		}

		[qrMode, qrText, qrSsid, qrPass, qrEnc, qrColor].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', renderQR);
			el.addEventListener('change', renderQR);
		});

		btnDlSvg.addEventListener('click', function () {
			if (!currentSvg) return;
			WT.downloadBlob(new Blob([currentSvg], { type: 'image/svg+xml;charset=utf-8' }), 'gawao-qrcode.svg');
		});

		btnDlPng.addEventListener('click', function () {
			if (!currentMatrix) return;
			var px = 1024;
			var q = 4;
			var total = currentMatrix.size + q * 2;
			var cell = px / total;
			var c = document.createElement('canvas');
			c.width = px;
			c.height = px;
			var cx = c.getContext('2d');
			cx.fillStyle = '#ffffff';
			cx.fillRect(0, 0, px, px);
			cx.fillStyle = qrColor.value || '#0f172a';
			for (var y = 0; y < currentMatrix.size; y++) {
				for (var x = 0; x < currentMatrix.size; x++) {
					if (currentMatrix.modules[y][x]) {
						cx.fillRect(Math.floor((x + q) * cell), Math.floor((y + q) * cell), Math.ceil(cell), Math.ceil(cell));
					}
				}
			}
			c.toBlob(function (b) {
				if (b) WT.downloadBlob(b, 'gawao-qrcode-1024.png');
			}, 'image/png');
		});

		renderQR();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
