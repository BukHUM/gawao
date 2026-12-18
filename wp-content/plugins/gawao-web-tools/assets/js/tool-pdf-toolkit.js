/**
 * Gawao Web Tools — 100% Client-Side PDF Toolkit
 * (Merge PDFs/Images, Visual Split/Extract/Rotate, PDF <-> High-DPI Images, Compress & Metadata Scrubber)
 *
 * Zero server upload: every byte stays inside browser memory via local bundled `pdf-lib` & `PDF.js`.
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

	function formatBytes(bytes) {
		if (!bytes || bytes <= 0) return '0 KB';
		if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
		return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
	}

	function escapeHtml(s) {
		return String(s || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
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
			var reader = new FileReader();
			reader.onload = function () { resolve(reader.result); };
			reader.onerror = function () { reject(reader.error || new Error('Read failed')); };
			reader.readAsArrayBuffer(file);
		});
	}

	/**
	 * Convert any browser-supported image File (JPG/PNG/WebP) into PNG or JPG bytes + dimensions for pdf-lib.
	 */
	function imageFileToEmbeddable(file) {
		return new Promise(function (resolve, reject) {
			var url = URL.createObjectURL(file);
			var img = new Image();
			img.onload = function () {
				var w = img.naturalWidth || img.width;
				var h = img.naturalHeight || img.height;
				URL.revokeObjectURL(url);

				var isJpg = /jpe?g$/i.test(file.name) || file.type === 'image/jpeg';
				var isPng = /png$/i.test(file.name) || file.type === 'image/png';
				if (isJpg || isPng) {
					readFileArrayBuffer(file).then(function (buf) {
						resolve({ bytes: buf, format: isJpg ? 'jpg' : 'png', width: w, height: h });
					}).catch(reject);
					return;
				}

				// WebP or other format -> convert via canvas to PNG/JPG
				var canvas = document.createElement('canvas');
				canvas.width = w;
				canvas.height = h;
				var ctx = canvas.getContext('2d');
				ctx.drawImage(img, 0, 0);
				canvas.toBlob(function (blob) {
					if (!blob) {
						reject(new Error('Canvas conversion failed'));
						return;
					}
					readFileArrayBuffer(blob).then(function (buf) {
						resolve({ bytes: buf, format: 'jpg', width: w, height: h });
					}).catch(reject);
				}, 'image/jpeg', 0.92);
			};
			img.onerror = function () {
				URL.revokeObjectURL(url);
				reject(new Error('Invalid image file'));
			};
			img.src = url;
		});
	}

	function setupDropzone(zoneEl, inputEl, onFiles) {
		if (!zoneEl || !inputEl) return;
		zoneEl.addEventListener('click', function (e) {
			if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'INPUT') {
				inputEl.click();
			}
		});
		zoneEl.addEventListener('dragover', function (e) {
			e.preventDefault();
			zoneEl.classList.add('is-dragover');
		});
		zoneEl.addEventListener('dragleave', function () {
			zoneEl.classList.remove('is-dragover');
		});
		zoneEl.addEventListener('drop', function (e) {
			e.preventDefault();
			zoneEl.classList.remove('is-dragover');
			if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
				onFiles(Array.prototype.slice.call(e.dataTransfer.files));
			}
		});
		inputEl.addEventListener('change', function () {
			if (inputEl.files && inputEl.files.length) {
				onFiles(Array.prototype.slice.call(inputEl.files));
				inputEl.value = '';
			}
		});
	}

	function initPdfToolkit(root) {
		configurePdfJs();
		var PDFLib = window.PDFLib;
		var pdfjsLib = window.pdfjsLib;
		if (!PDFLib) return;

		var i18n = {};
		try {
			i18n = JSON.parse(root.getAttribute('data-pdf-i18n') || '{}');
		} catch (e) {}

		/* =====================================================================
		 * TAB 1: MERGE PDFs & IMAGES
		 * ===================================================================== */
		var mergeQueue = [];
		var mergeZone = root.querySelector('[data-merge-drop]');
		var mergeInput = root.querySelector('[data-merge-input]');
		var mergeListEl = root.querySelector('[data-merge-list]');
		var mergePageNumChk = root.querySelector('[data-merge-pagenums]');
		var mergeRunBtn = root.querySelector('[data-merge-run]');
		var mergeClearBtn = root.querySelector('[data-merge-clear]');
		var mergeStatusEl = root.querySelector('[data-merge-status]');

		function renderMergeQueue() {
			if (!mergeListEl) return;
			if (!mergeQueue.length) {
				mergeListEl.innerHTML = '<div class="gwt-pdf-empty">' + escapeHtml(i18n.merge_empty || 'No files queued yet. Drop 2 or more PDFs or images above.') + '</div>';
				if (mergeRunBtn) mergeRunBtn.disabled = true;
				return;
			}
			if (mergeRunBtn) mergeRunBtn.disabled = false;

			var totalPages = 0;
			var totalBytes = 0;
			mergeQueue.forEach(function (item) {
				totalPages += (item.pages || 1);
				totalBytes += (item.file.size || 0);
			});

			mergeListEl.innerHTML = mergeQueue.map(function (item, idx) {
				var badge = item.isPdf ? ('PDF · ' + item.pages + ' ' + (i18n.pages || 'pages')) : 'IMAGE · 1 ' + (i18n.page || 'page');
				return (
					'<div class="gwt-pdf-item" data-m-idx="' + idx + '">' +
					'<span class="gwt-pdf-idx">' + (idx + 1) + '</span>' +
					'<div class="gwt-pdf-meta">' +
					'<strong>' + escapeHtml(item.file.name) + '</strong>' +
					'<small>' + escapeHtml(badge + ' · ' + formatBytes(item.file.size)) + '</small>' +
					'</div>' +
					'<div class="gwt-pdf-acts">' +
					'<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-m-up="' + idx + '" ' + (idx === 0 ? 'disabled' : '') + '>&uarr;</button>' +
					'<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-m-down="' + idx + '" ' + (idx === mergeQueue.length - 1 ? 'disabled' : '') + '>&darr;</button>' +
					'<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-m-del="' + idx + '">&#10005;</button>' +
					'</div>' +
					'</div>'
				);
			}).join('') +
			'<div class="gwt-pdf-summary">' +
			escapeHtml((i18n.total || 'Total') + ': ' + mergeQueue.length + ' ' + (i18n.files || 'files') + ' · ' + totalPages + ' ' + (i18n.pages || 'pages') + ' · ' + formatBytes(totalBytes)) +
			'</div>';

			mergeListEl.querySelectorAll('[data-m-up]').forEach(function (b) {
				b.addEventListener('click', function () {
					var i = parseInt(b.getAttribute('data-m-up'), 10);
					if (i > 0) {
						var tmp = mergeQueue[i - 1];
						mergeQueue[i - 1] = mergeQueue[i];
						mergeQueue[i] = tmp;
						renderMergeQueue();
					}
				});
			});
			mergeListEl.querySelectorAll('[data-m-down]').forEach(function (b) {
				b.addEventListener('click', function () {
					var i = parseInt(b.getAttribute('data-m-down'), 10);
					if (i < mergeQueue.length - 1) {
						var tmp = mergeQueue[i + 1];
						mergeQueue[i + 1] = mergeQueue[i];
						mergeQueue[i] = tmp;
						renderMergeQueue();
					}
				});
			});
			mergeListEl.querySelectorAll('[data-m-del]').forEach(function (b) {
				b.addEventListener('click', function () {
					var i = parseInt(b.getAttribute('data-m-del'), 10);
					mergeQueue.splice(i, 1);
					renderMergeQueue();
				});
			});
		}

		setupDropzone(mergeZone, mergeInput, function (files) {
			Promise.all(files.map(function (file) {
				var isPdf = /\.pdf$/i.test(file.name) || file.type === 'application/pdf';
				if (isPdf) {
					return readFileArrayBuffer(file).then(function (buf) {
						return PDFLib.PDFDocument.load(buf, { ignoreEncryption: true }).then(function (doc) {
							return { file: file, buffer: buf, isPdf: true, pages: doc.getPageCount() };
						});
					}).catch(function () {
						return null;
					});
				}
				if (/^image\//i.test(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name)) {
					return Promise.resolve({ file: file, isPdf: false, pages: 1 });
				}
				return Promise.resolve(null);
			})).then(function (items) {
				items.forEach(function (it) {
					if (it) mergeQueue.push(it);
				});
				renderMergeQueue();
			});
		});

		if (mergeClearBtn) {
			mergeClearBtn.addEventListener('click', function () {
				mergeQueue = [];
				if (mergeStatusEl) mergeStatusEl.textContent = '';
				renderMergeQueue();
			});
		}

		if (mergeRunBtn) {
			mergeRunBtn.addEventListener('click', function () {
				if (!mergeQueue.length) return;
				mergeRunBtn.disabled = true;
				if (mergeStatusEl) mergeStatusEl.textContent = i18n.processing || 'Processing locally...';

				PDFLib.PDFDocument.create().then(function (outDoc) {
					var chain = Promise.resolve();
					mergeQueue.forEach(function (item) {
						chain = chain.then(function () {
							if (item.isPdf) {
								return PDFLib.PDFDocument.load(item.buffer, { ignoreEncryption: true }).then(function (srcDoc) {
									return outDoc.copyPages(srcDoc, srcDoc.getPageIndices()).then(function (copied) {
										copied.forEach(function (p) { outDoc.addPage(p); });
									});
								});
							}
							return imageFileToEmbeddable(item.file).then(function (im) {
								var embPromise = im.format === 'jpg' ? outDoc.embedJpg(im.bytes) : outDoc.embedPng(im.bytes);
								return embPromise.then(function (emb) {
									// Fit nicely onto A4 (595.28 x 841.89 pt) with 24pt margin
									var isLand = im.width > im.height * 1.15;
									var pw = isLand ? 841.89 : 595.28;
									var ph = isLand ? 595.28 : 841.89;
									var page = outDoc.addPage([pw, ph]);
									var pad = 24;
									var scale = Math.min((pw - pad * 2) / im.width, (ph - pad * 2) / im.height);
									var dw = im.width * scale;
									var dh = im.height * scale;
									page.drawImage(emb, {
										x: (pw - dw) / 2,
										y: (ph - dh) / 2,
										width: dw,
										height: dh
									});
								});
							});
						});
					});

					return chain.then(function () {
						if (mergePageNumChk && mergePageNumChk.checked) {
							return outDoc.embedFont(PDFLib.StandardFonts.Helvetica).then(function (font) {
								var pages = outDoc.getPages();
								var total = pages.length;
								pages.forEach(function (p, i) {
									var label = (i + 1) + ' / ' + total;
									var sz = p.getSize();
									var tw = font.widthOfTextAtSize(label, 9.5);
									p.drawText(label, {
										x: (sz.width - tw) / 2,
										y: 16,
										size: 9.5,
										font: font,
										color: PDFLib.rgb(0.32, 0.36, 0.42)
									});
								});
							});
						}
					}).then(function () {
						return outDoc.save();
					});
				}).then(function (bytes) {
					var blob = new Blob([bytes], { type: 'application/pdf' });
					downloadBlob(blob, 'gawao-merged-' + Date.now() + '.pdf');
					if (mergeStatusEl) mergeStatusEl.textContent = (i18n.done || 'Ready! Downloaded') + ' (' + formatBytes(blob.size) + ')';
				}).catch(function (err) {
					if (mergeStatusEl) mergeStatusEl.textContent = 'Error: ' + (err && err.message ? err.message : 'PDF protected or invalid');
				}).finally(function () {
					mergeRunBtn.disabled = false;
				});
			});
		}

		renderMergeQueue();

		/* =====================================================================
		 * TAB 2: VISUAL SPLIT, EXTRACT, DELETE & ROTATE PAGES
		 * ===================================================================== */
		var splitState = { buffer: null, name: '', pageCount: 0, selected: {}, rotations: {} };
		var splitZone = root.querySelector('[data-split-drop]');
		var splitInput = root.querySelector('[data-split-input]');
		var splitWorkspace = root.querySelector('[data-split-workspace]');
		var splitGrid = root.querySelector('[data-split-grid]');
		var splitRangeInput = root.querySelector('[data-split-range]');
		var splitSelAllBtn = root.querySelector('[data-split-sel-all]');
		var splitSelNoneBtn = root.querySelector('[data-split-sel-none]');
		var splitRotSelBtn = root.querySelector('[data-split-rot-sel]');
		var splitExtractBtn = root.querySelector('[data-split-extract]');
		var splitDeleteBtn = root.querySelector('[data-split-delete]');
		var splitInfoEl = root.querySelector('[data-split-info]');

		function updateSplitButtons() {
			var selCount = Object.keys(splitState.selected).filter(function (k) { return splitState.selected[k]; }).length;
			if (splitInfoEl && splitState.pageCount) {
				splitInfoEl.textContent = splitState.name + ' · ' + splitState.pageCount + ' ' + (i18n.pages || 'pages') + ' (' + (i18n.selected || 'Selected') + ': ' + selCount + ')';
			}
			if (splitExtractBtn) splitExtractBtn.disabled = selCount === 0;
			if (splitDeleteBtn) splitDeleteBtn.disabled = selCount === 0 || selCount >= splitState.pageCount;
		}

		function syncCardsFromState() {
			if (!splitGrid) return;
			splitGrid.querySelectorAll('[data-sp-page]').forEach(function (card) {
				var pNum = parseInt(card.getAttribute('data-sp-page'), 10);
				var isSel = !!splitState.selected[pNum];
				var rot = splitState.rotations[pNum] || 0;
				card.classList.toggle('is-selected', isSel);
				var cvs = card.querySelector('canvas');
				if (cvs) {
					cvs.style.transform = rot ? ('rotate(' + rot + 'deg)') : '';
				}
				var rotTag = card.querySelector('[data-sp-rottag]');
				if (rotTag) {
					rotTag.textContent = rot ? (rot + '°') : '';
					rotTag.hidden = !rot;
				}
			});
			updateSplitButtons();
		}

		setupDropzone(splitZone, splitInput, function (files) {
			var pdfFile = files.find(function (f) { return /\.pdf$/i.test(f.name) || f.type === 'application/pdf'; });
			if (!pdfFile) return;

			readFileArrayBuffer(pdfFile).then(function (buf) {
				// Keep independent Uint8Array copy because pdf.js worker transfers ArrayBuffers!
				var safeCopy = new Uint8Array(buf.slice(0));
				return PDFLib.PDFDocument.load(safeCopy, { ignoreEncryption: true }).then(function (doc) {
					var cnt = doc.getPageCount();
					splitState = {
						buffer: safeCopy,
						name: pdfFile.name.replace(/\.pdf$/i, ''),
						pageCount: cnt,
						selected: {},
						rotations: {}
					};
					for (var i = 1; i <= cnt; i++) {
						splitState.selected[i] = true;
						splitState.rotations[i] = 0;
					}
					if (splitWorkspace) splitWorkspace.hidden = false;
					renderSplitThumbnails();
				});
			});
		});

		function renderSplitThumbnails() {
			if (!splitGrid) return;
			var cardsHtml = '';
			for (var p = 1; p <= splitState.pageCount; p++) {
				cardsHtml +=
					'<div class="gwt-pdf-thumb is-selected" data-sp-page="' + p + '">' +
					'<div class="gwt-pdf-thumb-head">' +
					'<span class="gwt-pdf-pnum">#' + p + '</span>' +
					'<span class="gwt-pdf-rottag" data-sp-rottag hidden></span>' +
					'<button type="button" class="gwt-pdf-rotbtn" data-sp-rot="' + p + '" title="Rotate 90°">&#8635;</button>' +
					'</div>' +
					'<div class="gwt-pdf-canvas-box"><canvas data-sp-cvs="' + p + '"></canvas></div>' +
					'</div>';
			}
			splitGrid.innerHTML = cardsHtml;
			updateSplitButtons();

			splitGrid.querySelectorAll('[data-sp-page]').forEach(function (card) {
				card.addEventListener('click', function (e) {
					if (e.target.closest('[data-sp-rot]')) return;
					var pNum = parseInt(card.getAttribute('data-sp-page'), 10);
					splitState.selected[pNum] = !splitState.selected[pNum];
					syncCardsFromState();
				});
			});

			splitGrid.querySelectorAll('[data-sp-rot]').forEach(function (btn) {
				btn.addEventListener('click', function (e) {
					e.stopPropagation();
					var pNum = parseInt(btn.getAttribute('data-sp-rot'), 10);
					splitState.rotations[pNum] = ((splitState.rotations[pNum] || 0) + 90) % 360;
					syncCardsFromState();
				});
			});

			if (pdfjsLib) {
				var workerBytes = splitState.buffer.slice(0);
				pdfjsLib.getDocument({ data: workerBytes }).promise.then(function (pdfDoc) {
					var maxRender = Math.min(splitState.pageCount, 60);
					var chain = Promise.resolve();
					var _loop = function (pageNo) {
						chain = chain.then(function () {
							return pdfDoc.getPage(pageNo).then(function (page) {
								var cvs = splitGrid.querySelector('[data-sp-cvs="' + pageNo + '"]');
								if (!cvs) return;
								var vp0 = page.getViewport({ scale: 1 });
								var scale = Math.min(180 / vp0.width, 230 / vp0.height);
								var vp = page.getViewport({ scale: scale });
								cvs.width = Math.round(vp.width);
								cvs.height = Math.round(vp.height);
								return page.render({ canvasContext: cvs.getContext('2d'), viewport: vp }).promise;
							});
						});
					};
					for (var i = 1; i <= maxRender; i++) {
						_loop(i);
					}
				});
			}
		}

		if (splitRangeInput) {
			splitRangeInput.addEventListener('input', function () {
				if (!splitState.pageCount) return;
				var raw = splitRangeInput.value.trim();
				if (!raw) return;
				var nextSel = {};
				raw.split(',').forEach(function (part) {
					var m = part.trim().match(/^(\d+)(?:\s*-\s*(\d+))?$/);
					if (!m) return;
					var a = parseInt(m[1], 10);
					var b = m[2] ? parseInt(m[2], 10) : a;
					var lo = Math.max(1, Math.min(a, b));
					var hi = Math.min(splitState.pageCount, Math.max(a, b));
					for (var k = lo; k <= hi; k++) nextSel[k] = true;
				});
				splitState.selected = nextSel;
				syncCardsFromState();
			});
		}

		if (splitSelAllBtn) {
			splitSelAllBtn.addEventListener('click', function () {
				for (var i = 1; i <= splitState.pageCount; i++) splitState.selected[i] = true;
				syncCardsFromState();
			});
		}
		if (splitSelNoneBtn) {
			splitSelNoneBtn.addEventListener('click', function () {
				splitState.selected = {};
				syncCardsFromState();
			});
		}
		if (splitRotSelBtn) {
			splitRotSelBtn.addEventListener('click', function () {
				for (var i = 1; i <= splitState.pageCount; i++) {
					if (splitState.selected[i]) {
						splitState.rotations[i] = ((splitState.rotations[i] || 0) + 90) % 360;
					}
				}
				syncCardsFromState();
			});
		}

		function exportSplitPdf(keepSelected) {
			if (!splitState.buffer) return;
			var indices = [];
			for (var i = 1; i <= splitState.pageCount; i++) {
				var isSel = !!splitState.selected[i];
				if ((keepSelected && isSel) || (!keepSelected && !isSel)) {
					indices.push(i - 1);
				}
			}
			if (!indices.length) return;

			Promise.all([
				PDFLib.PDFDocument.load(splitState.buffer.slice(0), { ignoreEncryption: true }),
				PDFLib.PDFDocument.create()
			]).then(function (docs) {
				var srcDoc = docs[0], outDoc = docs[1];
				return outDoc.copyPages(srcDoc, indices).then(function (copied) {
					copied.forEach(function (page, idx) {
						var origPageNum = indices[idx] + 1;
						var extraRot = splitState.rotations[origPageNum] || 0;
						if (extraRot) {
							var curAngle = page.getRotation().angle || 0;
							page.setRotation(PDFLib.degrees((curAngle + extraRot) % 360));
						}
						outDoc.addPage(page);
					});
					return outDoc.save();
				});
			}).then(function (bytes) {
				var suffix = keepSelected ? '-extracted.pdf' : '-trimmed.pdf';
				downloadBlob(new Blob([bytes], { type: 'application/pdf' }), splitState.name + suffix);
			});
		}

		if (splitExtractBtn) {
			splitExtractBtn.addEventListener('click', function () { exportSplitPdf(true); });
		}
		if (splitDeleteBtn) {
			splitDeleteBtn.addEventListener('click', function () { exportSplitPdf(false); });
		}

		/* =====================================================================
		 * TAB 3: PDF -> HIGH-DPI IMAGES & IMAGES -> A4 PDF
		 * ===================================================================== */
		var p2iZone = root.querySelector('[data-p2i-drop]');
		var p2iInput = root.querySelector('[data-p2i-input]');
		var p2iScaleSel = root.querySelector('[data-p2i-scale]');
		var p2iFmtSel = root.querySelector('[data-p2i-fmt]');
		var p2iGrid = root.querySelector('[data-p2i-grid]');
		var p2iDlAllBtn = root.querySelector('[data-p2i-dlall]');
		var p2iBlobs = [];

		setupDropzone(p2iZone, p2iInput, function (files) {
			if (!pdfjsLib) return;
			var pdfFile = files.find(function (f) { return /\.pdf$/i.test(f.name) || f.type === 'application/pdf'; });
			if (!pdfFile) return;

			var scale = parseFloat(p2iScaleSel ? p2iScaleSel.value : '2') || 2;
			var fmt = (p2iFmtSel ? p2iFmtSel.value : 'png') === 'jpg' ? 'jpg' : 'png';
			var mime = fmt === 'jpg' ? 'image/jpeg' : 'image/png';
			var baseName = pdfFile.name.replace(/\.pdf$/i, '');

			p2iBlobs = [];
			if (p2iDlAllBtn) p2iDlAllBtn.hidden = true;
			if (p2iGrid) p2iGrid.innerHTML = '<div class="gwt-pdf-empty">' + escapeHtml(i18n.processing || 'Rendering pages...') + '</div>';

			readFileArrayBuffer(pdfFile).then(function (buf) {
				return pdfjsLib.getDocument({ data: new Uint8Array(buf) }).promise;
			}).then(function (pdfDoc) {
				var total = Math.min(pdfDoc.numPages, 40);
				if (p2iGrid) p2iGrid.innerHTML = '';
				var chain = Promise.resolve();

				var _renderPage = function (pNo) {
					chain = chain.then(function () {
						return pdfDoc.getPage(pNo).then(function (page) {
							var vp = page.getViewport({ scale: scale });
							var cvs = document.createElement('canvas');
							cvs.width = Math.round(vp.width);
							cvs.height = Math.round(vp.height);
							var ctx = cvs.getContext('2d');
							ctx.fillStyle = '#ffffff';
							ctx.fillRect(0, 0, cvs.width, cvs.height);
							return page.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
								return new Promise(function (resBlob) {
									cvs.toBlob(function (blob) {
										var fname = baseName + '-page-' + pNo + '.' + fmt;
										p2iBlobs.push({ blob: blob, name: fname });
										var card = document.createElement('div');
										card.className = 'gwt-pdf-imgcard';
										var previewUrl = URL.createObjectURL(blob);
										card.innerHTML =
											'<img src="' + previewUrl + '" alt="Page ' + pNo + '" />' +
											'<div class="gwt-pdf-imgfoot">' +
											'<span>#' + pNo + ' · ' + cvs.width + '×' + cvs.height + '</span>' +
											'<button type="button" class="gwt-btn gwt-btn-primary gwt-btn-sm">' + escapeHtml(i18n.download || 'Save') + '</button>' +
											'</div>';
										card.querySelector('button').addEventListener('click', function () {
											downloadBlob(blob, fname);
										});
										if (p2iGrid) p2iGrid.appendChild(card);
										resBlob();
									}, mime, 0.90);
								});
							});
						});
					});
				};

				for (var i = 1; i <= total; i++) {
					_renderPage(i);
				}

				return chain.then(function () {
					if (p2iDlAllBtn && p2iBlobs.length > 1) {
						p2iDlAllBtn.hidden = false;
					}
				});
			});
		});

		if (p2iDlAllBtn) {
			p2iDlAllBtn.addEventListener('click', function () {
				p2iBlobs.forEach(function (item, idx) {
					setTimeout(function () {
						downloadBlob(item.blob, item.name);
					}, idx * 240);
				});
			});
		}

		/* =====================================================================
		 * TAB 4: COMPRESS SCANNED PDF & SCRUB METADATA
		 * ===================================================================== */
		var compState = { buffer: null, name: '', origSize: 0, pageCount: 0 };
		var compZone = root.querySelector('[data-comp-drop]');
		var compInput = root.querySelector('[data-comp-input]');
		var compBox = root.querySelector('[data-comp-box]');
		var compMetaEl = root.querySelector('[data-comp-meta]');
		var compModeSel = root.querySelector('[data-comp-mode]');
		var compRunBtn = root.querySelector('[data-comp-run]');
		var compResultEl = root.querySelector('[data-comp-result]');

		setupDropzone(compZone, compInput, function (files) {
			var pdfFile = files.find(function (f) { return /\.pdf$/i.test(f.name) || f.type === 'application/pdf'; });
			if (!pdfFile) return;

			readFileArrayBuffer(pdfFile).then(function (buf) {
				var copy = new Uint8Array(buf.slice(0));
				return PDFLib.PDFDocument.load(copy, { ignoreEncryption: true }).then(function (doc) {
					compState = {
						buffer: copy,
						name: pdfFile.name.replace(/\.pdf$/i, ''),
						origSize: pdfFile.size,
						pageCount: doc.getPageCount()
					};
					var metaParts = [
						pdfFile.name,
						formatBytes(pdfFile.size),
						compState.pageCount + ' ' + (i18n.pages || 'pages')
					];
					var author = doc.getAuthor() || '';
					var creator = doc.getCreator() || '';
					if (author || creator) {
						metaParts.push('Metadata: ' + [author, creator].filter(Boolean).join(' / '));
					}
					if (compMetaEl) compMetaEl.textContent = metaParts.join(' · ');
					if (compResultEl) compResultEl.innerHTML = '';
					if (compBox) compBox.hidden = false;
				});
			});
		});

		if (compRunBtn) {
			compRunBtn.addEventListener('click', function () {
				if (!compState.buffer) return;
				var mode = compModeSel ? compModeSel.value : 'lossless';
				compRunBtn.disabled = true;
				if (compResultEl) compResultEl.textContent = i18n.processing || 'Optimizing PDF...';

				if (mode === 'lossless' || !pdfjsLib) {
					PDFLib.PDFDocument.load(compState.buffer.slice(0), { ignoreEncryption: true }).then(function (doc) {
						doc.setTitle('');
						doc.setAuthor('');
						doc.setSubject('');
						doc.setKeywords([]);
						doc.setProducer('');
						doc.setCreator('');
						return doc.save({ useObjectStreams: true });
					}).then(function (bytes) {
						finishCompression(bytes, '-clean.pdf');
					}).finally(function () {
						compRunBtn.disabled = false;
					});
					return;
				}

				// Rasterize Flatten Compression for heavy scanned PDFs
				var scale = mode === 'strong' ? 1.25 : 1.65;
				var jpgQual = mode === 'strong' ? 0.58 : 0.72;

				Promise.all([
					pdfjsLib.getDocument({ data: compState.buffer.slice(0) }).promise,
					PDFLib.PDFDocument.create()
				]).then(function (res) {
					var pdfDoc = res[0], outDoc = res[1];
					var total = pdfDoc.numPages;
					var chain = Promise.resolve();

					var _step = function (pNo) {
						chain = chain.then(function () {
							if (compResultEl) compResultEl.textContent = (i18n.processing || 'Compressing') + ' (' + pNo + '/' + total + ')...';
							return pdfDoc.getPage(pNo).then(function (page) {
								var vpOrig = page.getViewport({ scale: 1 });
								var vp = page.getViewport({ scale: scale });
								var cvs = document.createElement('canvas');
								cvs.width = Math.round(vp.width);
								cvs.height = Math.round(vp.height);
								var ctx = cvs.getContext('2d');
								ctx.fillStyle = '#ffffff';
								ctx.fillRect(0, 0, cvs.width, cvs.height);
								return page.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
									return new Promise(function (resolveJpg) {
										cvs.toBlob(function (blob) {
											readFileArrayBuffer(blob).then(function (jpgBuf) {
												return outDoc.embedJpg(jpgBuf);
											}).then(function (emb) {
												var newPage = outDoc.addPage([vpOrig.width, vpOrig.height]);
												newPage.drawImage(emb, {
													x: 0,
													y: 0,
													width: vpOrig.width,
													height: vpOrig.height
												});
												resolveJpg();
											});
										}, 'image/jpeg', jpgQual);
									});
								});
							});
						});
					};

					for (var i = 1; i <= total; i++) {
						_step(i);
					}

					return chain.then(function () {
						outDoc.setTitle('');
						outDoc.setAuthor('');
						outDoc.setProducer('');
						outDoc.setCreator('');
						return outDoc.save({ useObjectStreams: true });
					});
				}).then(function (bytes) {
					finishCompression(bytes, '-compressed.pdf');
				}).finally(function () {
					compRunBtn.disabled = false;
				});
			});
		}

		function finishCompression(bytes, suffix) {
			var blob = new Blob([bytes], { type: 'application/pdf' });
			var diffPct = compState.origSize > 0 ? Math.round((1 - (blob.size / compState.origSize)) * 100) : 0;
			var summary = formatBytes(compState.origSize) + ' -> ' + formatBytes(blob.size) +
				(diffPct > 0 ? (' (-' + diffPct + '%)') : ' (Metadata Stripped)');
			if (compResultEl) {
				compResultEl.innerHTML = '<strong>' + escapeHtml(summary) + '</strong>';
			}
			downloadBlob(blob, compState.name + suffix);
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-gwt-tool="pdf-toolkit"]').forEach(initPdfToolkit);
	});
})();
