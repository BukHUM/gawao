/**
 * Gawao Web Tools — Local PDF & ID Card Watermark ("สำเนาถูกต้อง") + E-Signature Studio
 *
 * Uses the browser's native HarfBuzz `<canvas>` text shaper so Thai combining vowels,
 * Vietnamese diacritics, and Traditional Chinese glyphs render with 100% typographic accuracy
 * (zero floating vowels!), then embeds high-DPI transparent PNG overlays into PDF pages via `pdf-lib`.
 * Zero server uploads — 100% safe for ID cards, passports, contracts, and bank statements.
 *
 * @package Gawao_Web_Tools
 * @since 1.8.0
 */
(function () {
	'use strict';

	function configurePdfJs() {
		if (window.pdfjsLib && window.pdfjsLib.GlobalWorkerOptions) {
			var cfg = window.GawaoWTConfig || {};
			if (cfg.vendorUrl && !window.pdfjsLib.GlobalWorkerOptions.workerSrc) {
				window.pdfjsLib.GlobalWorkerOptions.workerSrc = cfg.vendorUrl + 'pdf.worker.min.js';
			}
		}
	}

	function downloadBlob(blob, filename) {
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = filename;
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
	}

	function readFileArrayBuffer(file) {
		return new Promise(function (resolve, reject) {
			var r = new FileReader();
			r.onload = function () { resolve(r.result); };
			r.onerror = function () { reject(r.error); };
			r.readAsArrayBuffer(file);
		});
	}

	function dataUrlToUint8Array(dataUrl) {
		var base64 = dataUrl.split(',')[1] || '';
		var bin = atob(base64);
		var out = new Uint8Array(bin.length);
		for (var i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
		return out;
	}

	function hexToRgba(hex, alpha) {
		var h = String(hex || '#1d4ed8').replace('#', '');
		if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		var r = parseInt(h.substring(0, 2), 16) || 29;
		var g = parseInt(h.substring(2, 4), 16) || 78;
		var b = parseInt(h.substring(4, 6), 16) || 216;
		return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
	}

	/**
	 * Draw a crisp sample document / ID card placeholder on preview canvas before user drops their own file.
	 */
	function createSampleBaseCanvas(i18n) {
		var c = document.createElement('canvas');
		c.width = 960;
		c.height = 620;
		var ctx = c.getContext('2d');

		ctx.fillStyle = '#f8fafc';
		ctx.fillRect(0, 0, c.width, c.height);

		// Simulated ID Card / Official Document Sheet inside A4 frame
		var cx = 130, cy = 85, cw = 700, ch = 450;
		ctx.fillStyle = '#ffffff';
		ctx.strokeStyle = '#cbd5e1';
		ctx.lineWidth = 2;
		ctx.beginPath();
		if (ctx.roundRect) {
			ctx.roundRect(cx, cy, cw, ch, 18);
		} else {
			ctx.rect(cx, cy, cw, ch);
		}
		ctx.fill();
		ctx.stroke();

		// Header stripe
		ctx.fillStyle = '#eff6ff';
		ctx.fillRect(cx + 2, cy + 2, cw - 4, 68);
		ctx.fillStyle = '#1e293b';
		ctx.font = '700 20px "Sarabun", "Inter", system-ui, sans-serif';
		ctx.fillText(i18n.sample_title || 'SAMPLE DOCUMENT / ID CARD PREVIEW (100% LOCAL)', cx + 28, cy + 43);

		// Photo placeholder box on right/left
		ctx.fillStyle = '#f1f5f9';
		ctx.strokeStyle = '#cbd5e1';
		ctx.lineWidth = 1.5;
		ctx.fillRect(cx + cw - 190, cy + 108, 150, 190);
		ctx.strokeRect(cx + cw - 190, cy + 108, 150, 190);

		// Simulated skeleton lines
		var lines = [
			[cx + 32, cy + 120, 310, 16, '#94a3b8'],
			[cx + 32, cy + 158, 420, 13, '#cbd5e1'],
			[cx + 32, cy + 190, 380, 13, '#cbd5e1'],
			[cx + 32, cy + 222, 290, 13, '#cbd5e1'],
			[cx + 32, cy + 268, 440, 13, '#e2e8f0'],
			[cx + 32, cy + 300, 360, 13, '#e2e8f0'],
			[cx + 32, cy + 382, 220, 12, '#cbd5e1']
		];
		lines.forEach(function (l) {
			ctx.fillStyle = l[4];
			ctx.fillRect(l[0], l[1], l[2], l[3]);
		});

		ctx.fillStyle = '#64748b';
		ctx.font = '500 14px "Sarabun", "Inter", system-ui, sans-serif';
		ctx.fillText(i18n.sample_hint || 'Drop your real PDF or ID card image above to replace this preview', cx + 32, cy + 422);

		return c;
	}

	/**
	 * Paint watermark overlay (crossed parallel lines / single diagonal / tiled grid) + signature onto any canvas size.
	 */
	function drawOverlayOnContext(ctx, width, height, opts, sigSource) {
		ctx.save();
		var text = String(opts.text || '').trim();
		var dateStr = opts.includeDate ? String(opts.dateText || '').trim() : '';
		var color = opts.color || '#1d4ed8';
		var alpha = Math.max(0.08, Math.min(0.95, (opts.opacity || 55) / 100));
		var angleRad = ((opts.angle || -28) * Math.PI) / 180;
		var baseScale = Math.min(width, height) / 700;
		var fontPx = Math.max(13, Math.round((opts.fontSize || 26) * baseScale));

		if (text) {
			ctx.strokeStyle = hexToRgba(color, alpha);
			ctx.fillStyle = hexToRgba(color, alpha);
			ctx.textAlign = 'center';
			ctx.textBaseline = 'middle';
			ctx.font = '700 ' + fontPx + 'px "Sarabun", "Kanit", "Noto Sans TC", "Inter", system-ui, sans-serif';

			if (opts.style === 'tiled') {
				ctx.translate(width / 2, height / 2);
				ctx.rotate(angleRad);
				var stepX = Math.max(260 * baseScale, ctx.measureText(text).width + 90 * baseScale);
				var stepY = Math.max(130 * baseScale, fontPx * 3.8);
				var diag = Math.sqrt(width * width + height * height);
				for (var ty = -diag; ty <= diag; ty += stepY) {
					for (var tx = -diag; tx <= diag; tx += stepX) {
						ctx.fillText(text, tx, ty);
						if (dateStr) {
							ctx.font = '600 ' + Math.round(fontPx * 0.72) + 'px "Sarabun", "Inter", system-ui, sans-serif';
							ctx.fillText(dateStr, tx, ty + fontPx * 1.05);
							ctx.font = '700 ' + fontPx + 'px "Sarabun", "Kanit", "Noto Sans TC", "Inter", system-ui, sans-serif';
						}
					}
				}
			} else {
				// Center diagonal or Dual Parallel Cross-Lines ("ขีดคร่อมสำเนาถูกต้อง")
				ctx.translate(width / 2, height / 2);
				ctx.rotate(angleRad);

				var fullLabel = text;
				var textW = ctx.measureText(fullLabel).width;
				var lineLen = Math.max(textW + 90 * baseScale, Math.min(width, height) * 0.78);
				var gapHalf = dateStr ? (fontPx * 1.38) : (fontPx * 0.88);

				if (opts.style === 'crosslines') {
					ctx.lineWidth = Math.max(1.8, 2.6 * baseScale);
					ctx.beginPath();
					ctx.moveTo(-lineLen / 2, -gapHalf);
					ctx.lineTo(lineLen / 2, -gapHalf);
					ctx.moveTo(-lineLen / 2, gapHalf);
					ctx.lineTo(lineLen / 2, gapHalf);
					ctx.stroke();
				}

				if (dateStr) {
					ctx.fillText(fullLabel, 0, -fontPx * 0.36);
					ctx.font = '600 ' + Math.round(fontPx * 0.74) + 'px "Sarabun", "Inter", system-ui, sans-serif';
					ctx.fillText(dateStr, 0, fontPx * 0.62);
				} else {
					ctx.fillText(fullLabel, 0, 0);
				}
			}
		}
		ctx.restore();

		// Draw E-Signature if present and applicable to this page
		if (sigSource && opts.drawSignature) {
			var sigW = width * ((opts.sigScale || 24) / 100);
			var aspect = (sigSource.width && sigSource.height) ? (sigSource.height / sigSource.width) : 0.42;
			var sigH = sigW * aspect;
			var sx = (width - sigW) * ((opts.sigX || 72) / 100);
			var sy = (height - sigH) * ((opts.sigY || 78) / 100);

			ctx.save();
			ctx.drawImage(sigSource, sx, sy, sigW, sigH);
			ctx.restore();
		}
	}

	function initWatermarkSign(root) {
		configurePdfJs();
		var PDFLib = window.PDFLib;
		var pdfjsLib = window.pdfjsLib;

		var i18n = {};
		try {
			i18n = JSON.parse(root.getAttribute('data-wm-i18n') || '{}');
		} catch (e) {}

		var dropZone = root.querySelector('[data-wm-drop]');
		var fileInput = root.querySelector('[data-wm-file]');
		var fileLabel = root.querySelector('[data-wm-fileinfo]');
		var presetBtns = root.querySelectorAll('[data-wm-preset]');
		var textInput = root.querySelector('[data-wm-text]');
		var dateChk = root.querySelector('[data-wm-date]');
		var styleSel = root.querySelector('[data-wm-style]');
		var colorBtns = root.querySelectorAll('[data-wm-color]');
		var opacityRange = root.querySelector('[data-wm-opacity]');
		var sizeRange = root.querySelector('[data-wm-size]');
		var angleRange = root.querySelector('[data-wm-angle]');

		var sigPad = root.querySelector('[data-wm-sigpad]');
		var sigClearBtn = root.querySelector('[data-wm-sigclear]');
		var sigUploadInput = root.querySelector('[data-wm-sigupload]');
		var sigScaleRange = root.querySelector('[data-wm-sigscale]');
		var sigXRange = root.querySelector('[data-wm-sigx]');
		var sigYRange = root.querySelector('[data-wm-sigy]');
		var sigTargetSel = root.querySelector('[data-wm-sigtarget]');

		var previewCanvas = root.querySelector('[data-wm-preview]');
		var dlPdfBtn = root.querySelector('[data-wm-dl-pdf]');
		var dlPngBtn = root.querySelector('[data-wm-dl-png]');
		var statusEl = root.querySelector('[data-wm-status]');

		var activeColor = '#1d4ed8';
		var sigHasInk = false;
		var uploadedSigImg = null;

		var docState = {
			kind: 'sample', // 'sample' | 'image' | 'pdf'
			name: 'gawao-watermarked',
			baseCanvas: createSampleBaseCanvas(i18n),
			pdfBytes: null,
			pageCount: 1
		};

		var todayFormatted = (function () {
			try {
				var locale = (window.GawaoWTConfig && window.GawaoWTConfig.locale) || 'th-TH';
				return new Intl.DateTimeFormat(locale, { year: 'numeric', month: 'short', day: 'numeric' }).format(new Date());
			} catch (e) {
				return new Date().toISOString().slice(0, 10);
			}
		})();

		function getOptions(forPageIdx, totalPages) {
			var target = sigTargetSel ? sigTargetSel.value : 'all';
			var showSig = sigHasInk || !!uploadedSigImg;
			if (showSig && typeof forPageIdx === 'number' && totalPages > 1) {
				if (target === 'last' && forPageIdx !== totalPages - 1) showSig = false;
				if (target === 'first' && forPageIdx !== 0) showSig = false;
			}
			return {
				text: textInput ? textInput.value : '',
				includeDate: dateChk ? dateChk.checked : true,
				dateText: (i18n.date_prefix || 'Date: ') + todayFormatted,
				style: styleSel ? styleSel.value : 'crosslines',
				color: activeColor,
				opacity: opacityRange ? parseInt(opacityRange.value, 10) : 58,
				fontSize: sizeRange ? parseInt(sizeRange.value, 10) : 26,
				angle: angleRange ? parseInt(angleRange.value, 10) : -26,
				drawSignature: showSig,
				sigScale: sigScaleRange ? parseInt(sigScaleRange.value, 10) : 24,
				sigX: sigXRange ? parseInt(sigXRange.value, 10) : 74,
				sigY: sigYRange ? parseInt(sigYRange.value, 10) : 80
			};
		}

		function getActiveSignatureSource() {
			if (uploadedSigImg) return uploadedSigImg;
			if (sigHasInk && sigPad) return sigPad;
			return null;
		}

		function renderPreview() {
			if (!previewCanvas || !docState.baseCanvas) return;
			var src = docState.baseCanvas;
			previewCanvas.width = src.width;
			previewCanvas.height = src.height;
			var ctx = previewCanvas.getContext('2d');
			ctx.clearRect(0, 0, src.width, src.height);
			ctx.drawImage(src, 0, 0);
			drawOverlayOnContext(ctx, src.width, src.height, getOptions(0, 1), getActiveSignatureSource());
		}

		// File Upload (PDF or Image)
		function handleSelectedFile(file) {
			if (!file) return;
			var cleanName = file.name.replace(/\.[a-z0-9]+$/i, '');
			var isPdf = /\.pdf$/i.test(file.name) || file.type === 'application/pdf';

			if (isPdf) {
				readFileArrayBuffer(file).then(function (buf) {
					var copy = new Uint8Array(buf.slice(0));
					return PDFLib.PDFDocument.load(copy, { ignoreEncryption: true }).then(function (doc) {
						docState.kind = 'pdf';
						docState.name = cleanName;
						docState.pdfBytes = copy;
						docState.pageCount = doc.getPageCount();
						if (fileLabel) fileLabel.textContent = file.name + ' (PDF · ' + docState.pageCount + 'p)';

						if (pdfjsLib) {
							return pdfjsLib.getDocument({ data: copy.slice(0) }).promise.then(function (pDoc) {
								return pDoc.getPage(1);
							}).then(function (page) {
								var vp0 = page.getViewport({ scale: 1 });
								var scale = Math.min(1100 / vp0.width, 1100 / vp0.height);
								var vp = page.getViewport({ scale: scale });
								var c = document.createElement('canvas');
								c.width = Math.round(vp.width);
								c.height = Math.round(vp.height);
								var cx = c.getContext('2d');
								cx.fillStyle = '#ffffff';
								cx.fillRect(0, 0, c.width, c.height);
								return page.render({ canvasContext: cx, viewport: vp }).promise.then(function () {
									docState.baseCanvas = c;
									renderPreview();
								});
							});
						}
					});
				});
				return;
			}

			// Image file (ID card / passport / slip)
			var imgUrl = URL.createObjectURL(file);
			var img = new Image();
			img.onload = function () {
				URL.revokeObjectURL(imgUrl);
				var maxDim = 1600;
				var w = img.naturalWidth || img.width;
				var h = img.naturalHeight || img.height;
				if (w > maxDim || h > maxDim) {
					var sc = Math.min(maxDim / w, maxDim / h);
					w = Math.round(w * sc);
					h = Math.round(h * sc);
				}
				var c = document.createElement('canvas');
				c.width = w;
				c.height = h;
				c.getContext('2d').drawImage(img, 0, 0, w, h);
				docState.kind = 'image';
				docState.name = cleanName;
				docState.baseCanvas = c;
				docState.pdfBytes = null;
				docState.pageCount = 1;
				if (fileLabel) fileLabel.textContent = file.name + ' (' + w + '×' + h + ')';
				renderPreview();
			};
			img.src = imgUrl;
		}

		if (dropZone && fileInput) {
			dropZone.addEventListener('click', function (e) {
				if (e.target.tagName !== 'INPUT') fileInput.click();
			});
			dropZone.addEventListener('dragover', function (e) {
				e.preventDefault();
				dropZone.classList.add('is-dragover');
			});
			dropZone.addEventListener('dragleave', function () {
				dropZone.classList.remove('is-dragover');
			});
			dropZone.addEventListener('drop', function (e) {
				e.preventDefault();
				dropZone.classList.remove('is-dragover');
				if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
					handleSelectedFile(e.dataTransfer.files[0]);
				}
			});
			fileInput.addEventListener('change', function () {
				if (fileInput.files && fileInput.files[0]) {
					handleSelectedFile(fileInput.files[0]);
					fileInput.value = '';
				}
			});
		}

		presetBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (textInput) {
					textInput.value = btn.getAttribute('data-wm-preset') || '';
					renderPreview();
				}
			});
		});

		colorBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				activeColor = btn.getAttribute('data-wm-color') || '#1d4ed8';
				colorBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
				renderPreview();
			});
		});

		[textInput, dateChk, styleSel, opacityRange, sizeRange, angleRange, sigScaleRange, sigXRange, sigYRange, sigTargetSel].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', renderPreview);
			el.addEventListener('change', renderPreview);
		});

		// Smooth Signature Drawing Pad
		if (sigPad) {
			var sCtx = sigPad.getContext('2d');
			var drawing = false;
			var lastPt = null;

			function getPadPos(evt) {
				var rect = sigPad.getBoundingClientRect();
				var clientX = evt.touches && evt.touches[0] ? evt.touches[0].clientX : evt.clientX;
				var clientY = evt.touches && evt.touches[0] ? evt.touches[0].clientY : evt.clientY;
				return {
					x: ((clientX - rect.left) / rect.width) * sigPad.width,
					y: ((clientY - rect.top) / rect.height) * sigPad.height
				};
			}

			function startDraw(e) {
				e.preventDefault();
				uploadedSigImg = null;
				drawing = true;
				lastPt = getPadPos(e);
				sCtx.strokeStyle = activeColor;
				sCtx.lineWidth = 3.2;
				sCtx.lineCap = 'round';
				sCtx.lineJoin = 'round';
			}

			function moveDraw(e) {
				if (!drawing) return;
				e.preventDefault();
				var pt = getPadPos(e);
				sCtx.beginPath();
				sCtx.moveTo(lastPt.x, lastPt.y);
				sCtx.lineTo(pt.x, pt.y);
				sCtx.stroke();
				lastPt = pt;
				sigHasInk = true;
			}

			function endDraw() {
				if (!drawing) return;
				drawing = false;
				renderPreview();
			}

			sigPad.addEventListener('mousedown', startDraw);
			sigPad.addEventListener('mousemove', moveDraw);
			window.addEventListener('mouseup', endDraw);
			sigPad.addEventListener('touchstart', startDraw, { passive: false });
			sigPad.addEventListener('touchmove', moveDraw, { passive: false });
			sigPad.addEventListener('touchend', endDraw);

			if (sigClearBtn) {
				sigClearBtn.addEventListener('click', function () {
					sCtx.clearRect(0, 0, sigPad.width, sigPad.height);
					sigHasInk = false;
					uploadedSigImg = null;
					renderPreview();
				});
			}
		}

		if (sigUploadInput) {
			sigUploadInput.addEventListener('change', function () {
				var f = sigUploadInput.files && sigUploadInput.files[0];
				if (!f) return;
				var u = URL.createObjectURL(f);
				var im = new Image();
				im.onload = function () {
					URL.revokeObjectURL(u);
					uploadedSigImg = im;
					renderPreview();
				};
				im.src = u;
				sigUploadInput.value = '';
			});
		}

		// Click/Drag directly on Preview Canvas to position signature intuitively!
		if (previewCanvas && sigXRange && sigYRange) {
			var draggingSig = false;
			function jumpSigToPointer(e) {
				if (!getActiveSignatureSource()) return;
				var rect = previewCanvas.getBoundingClientRect();
				var cx = e.touches && e.touches[0] ? e.touches[0].clientX : e.clientX;
				var cy = e.touches && e.touches[0] ? e.touches[0].clientY : e.clientY;
				var pctX = Math.max(0, Math.min(100, Math.round(((cx - rect.left) / rect.width) * 100)));
				var pctY = Math.max(0, Math.min(100, Math.round(((cy - rect.top) / rect.height) * 100)));
				sigXRange.value = String(pctX);
				sigYRange.value = String(pctY);
				renderPreview();
			}
			previewCanvas.addEventListener('mousedown', function (e) {
				if (!getActiveSignatureSource()) return;
				draggingSig = true;
				jumpSigToPointer(e);
			});
			previewCanvas.addEventListener('mousemove', function (e) {
				if (draggingSig) jumpSigToPointer(e);
			});
			window.addEventListener('mouseup', function () { draggingSig = false; });
		}

		// Export PNG
		if (dlPngBtn) {
			dlPngBtn.addEventListener('click', function () {
				renderPreview();
				previewCanvas.toBlob(function (blob) {
					if (blob) downloadBlob(blob, docState.name + '-watermarked.png');
				}, 'image/png');
			});
		}

		// Export PDF (Multi-page transparent overlay on real PDF or A4-wrapped Image)
		if (dlPdfBtn && PDFLib) {
			dlPdfBtn.addEventListener('click', function () {
				dlPdfBtn.disabled = true;
				if (statusEl) statusEl.textContent = i18n.processing || 'Generating PDF locally...';

				if (docState.kind === 'pdf' && docState.pdfBytes) {
					PDFLib.PDFDocument.load(docState.pdfBytes.slice(0), { ignoreEncryption: true }).then(function (pdfDoc) {
						var pages = pdfDoc.getPages();
						var total = pages.length;
						var sigSrc = getActiveSignatureSource();
						var chain = Promise.resolve();

						pages.forEach(function (page, idx) {
							chain = chain.then(function () {
								var sz = page.getSize();
								// Render 2x retina transparent overlay matching exact PDF page aspect ratio
								var ov = document.createElement('canvas');
								ov.width = Math.round(sz.width * 2);
								ov.height = Math.round(sz.height * 2);
								var oCtx = ov.getContext('2d');
								drawOverlayOnContext(oCtx, ov.width, ov.height, getOptions(idx, total), sigSrc);

								var pngBytes = dataUrlToUint8Array(ov.toDataURL('image/png'));
								return pdfDoc.embedPng(pngBytes).then(function (emb) {
									page.drawImage(emb, {
										x: 0,
										y: 0,
										width: sz.width,
										height: sz.height
									});
								});
							});
						});

						return chain.then(function () { return pdfDoc.save(); });
					}).then(function (outBytes) {
						downloadBlob(new Blob([outBytes], { type: 'application/pdf' }), docState.name + '-signed.pdf');
						if (statusEl) statusEl.textContent = i18n.done || 'PDF downloaded!';
					}).finally(function () {
						dlPdfBtn.disabled = false;
					});
					return;
				}

				// Image or Sample Canvas -> Wrap onto crisp A4 PDF
				renderPreview();
				PDFLib.PDFDocument.create().then(function (pdfDoc) {
					var pngBytes = dataUrlToUint8Array(previewCanvas.toDataURL('image/png'));
					return pdfDoc.embedPng(pngBytes).then(function (emb) {
						var isLand = previewCanvas.width > previewCanvas.height * 1.15;
						var pw = isLand ? 841.89 : 595.28;
						var ph = isLand ? 595.28 : 841.89;
						var page = pdfDoc.addPage([pw, ph]);
						var pad = 28;
						var sc = Math.min((pw - pad * 2) / previewCanvas.width, (ph - pad * 2) / previewCanvas.height);
						var dw = previewCanvas.width * sc;
						var dh = previewCanvas.height * sc;
						page.drawImage(emb, {
							x: (pw - dw) / 2,
							y: (ph - dh) / 2,
							width: dw,
							height: dh
						});
						return pdfDoc.save();
					});
				}).then(function (outBytes) {
					downloadBlob(new Blob([outBytes], { type: 'application/pdf' }), docState.name + '-watermarked.pdf');
					if (statusEl) statusEl.textContent = i18n.done || 'PDF downloaded!';
				}).finally(function () {
					dlPdfBtn.disabled = false;
				});
			});
		}

		renderPreview();
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-gwt-tool="pdf-watermark-sign"]').forEach(initWatermarkSign);
	});
})();
