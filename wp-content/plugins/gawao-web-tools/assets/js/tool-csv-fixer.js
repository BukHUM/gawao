/**
 * Tool 4: Excel CSV Mojibake & UTF-8 with BOM Fixer (100% Client-Side)
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-csv-fixer');
		if (!root) return;
		var WT = window.GawaoWT;
		var lang = (WT.cfg && WT.cfg.lang) ? WT.cfg.lang : 'en';

		var drop = document.getElementById('gwt-csv-drop');
		var fileIn = document.getElementById('gwt-csv-file');
		var sampleBtn = document.getElementById('gwt-csv-sample');
		var encSel = document.getElementById('gwt-csv-enc');
		var delimSel = document.getElementById('gwt-csv-delim');
		var resBox = document.getElementById('gwt-csv-result');
		var metaEl = document.getElementById('gwt-csv-meta');
		var tblEl = document.getElementById('gwt-csv-table');
		var dlBtn = document.getElementById('gwt-csv-download');

		var rawBytes = null;
		var currentFilename = 'fixed-excel.csv';
		var parsedRows = [];
		var activeCharset = 'UTF-8';

		function regionalFallbackEncoding() {
			if (lang === 'th') return 'windows-874';
			if (lang === 'zh') return 'big5';
			if (lang === 'vi') return 'windows-1258';
			return 'windows-1252';
		}

		function decodeBuffer(bytes, mode) {
			// Strip existing UTF-8 BOM if present
			var view = bytes;
			if (view.length >= 3 && view[0] === 0xEF && view[1] === 0xBB && view[2] === 0xBF) {
				view = view.subarray(3);
			}
			if (mode === 'auto') {
				try {
					var strictUtf8 = new TextDecoder('utf-8', { fatal: true });
					var txt = strictUtf8.decode(view);
					activeCharset = 'UTF-8';
					return txt;
				} catch (e) {
					var fb = regionalFallbackEncoding();
					try {
						var decFb = new TextDecoder(fb);
						activeCharset = fb.toUpperCase();
						return decFb.decode(view);
					} catch (e2) {
						activeCharset = 'WINDOWS-1252';
						return new TextDecoder('windows-1252').decode(view);
					}
				}
			} else {
				try {
					activeCharset = mode.toUpperCase();
					return new TextDecoder(mode).decode(view);
				} catch (err) {
					activeCharset = 'UTF-8';
					return new TextDecoder('utf-8').decode(view);
				}
			}
		}

		function detectInputDelimiter(text) {
			var firstLine = (text.split(/\r?\n/)[0] || '');
			var cComma = (firstLine.match(/,/g) || []).length;
			var cSemi = (firstLine.match(/;/g) || []).length;
			var cTab = (firstLine.match(/\t/g) || []).length;
			if (cTab > cComma && cTab > cSemi) return '\t';
			if (cSemi > cComma) return ';';
			return ',';
		}

		// RFC-4180 CSV parser handling quoted fields and embedded newlines
		function parseCSV(text, delim) {
			var rows = [];
			var row = [];
			var field = '';
			var inQuotes = false;
			for (var i = 0; i < text.length; i++) {
				var ch = text[i];
				var next = text[i + 1];
				if (inQuotes) {
					if (ch === '"' && next === '"') {
						field += '"';
						i++;
					} else if (ch === '"') {
						inQuotes = false;
					} else {
						field += ch;
					}
				} else {
					if (ch === '"') {
						inQuotes = true;
					} else if (ch === delim) {
						row.push(field);
						field = '';
					} else if (ch === '\r' && next === '\n') {
						row.push(field);
						rows.push(row);
						row = [];
						field = '';
						i++;
					} else if (ch === '\n' || ch === '\r') {
						row.push(field);
						rows.push(row);
						row = [];
						field = '';
					} else {
						field += ch;
					}
				}
			}
			if (field.length > 0 || row.length > 0) {
				row.push(field);
				rows.push(row);
			}
			return rows;
		}

		function serializeCSV(rows, outDelim) {
			var d = outDelim === 'tab' ? '\t' : outDelim;
			return rows.map(function (r) {
				return r.map(function (cell) {
					var s = String(cell === null || cell === undefined ? '' : cell);
					if (s.indexOf('"') !== -1 || s.indexOf(d) !== -1 || s.indexOf('\n') !== -1 || s.indexOf('\r') !== -1) {
						return '"' + s.replace(/"/g, '""') + '"';
					}
					return s;
				}).join(d);
			}).join('\r\n');
		}

		function processCurrent() {
			if (!rawBytes) return;
			var decoded = decodeBuffer(rawBytes, encSel.value || 'auto');
			var inDelim = detectInputDelimiter(decoded);
			parsedRows = parseCSV(decoded, inDelim);

			resBox.removeAttribute('hidden');
			metaEl.textContent = currentFilename + ' · ' + parsedRows.length.toLocaleString() + ' rows · Source: ' + activeCharset + ' → Output: UTF-8 with BOM';

			tblEl.innerHTML = '';
			var maxPreview = Math.min(12, parsedRows.length);
			for (var r = 0; r < maxPreview; r++) {
				var tr = document.createElement('tr');
				var cells = parsedRows[r];
				for (var c = 0; c < cells.length; c++) {
					var cellEl = document.createElement(r === 0 ? 'th' : 'td');
					cellEl.textContent = cells[c];
					tr.appendChild(cellEl);
				}
				tblEl.appendChild(tr);
			}
		}

		function loadFile(file) {
			if (!file) return;
			currentFilename = file.name.replace(/\.(csv|tsv|txt)$/i, '') + '-utf8-bom.csv';
			var reader = new FileReader();
			reader.onload = function (ev) {
				rawBytes = new Uint8Array(ev.target.result);
				processCurrent();
			};
			reader.readAsArrayBuffer(file);
		}

		drop.addEventListener('click', function (e) {
			if (e.target === sampleBtn || sampleBtn.contains(e.target)) return;
			fileIn.click();
		});

		fileIn.addEventListener('change', function () {
			if (fileIn.files && fileIn.files[0]) loadFile(fileIn.files[0]);
		});

		drop.addEventListener('dragover', function (e) {
			e.preventDefault();
			drop.classList.add('is-dragover');
		});
		drop.addEventListener('dragleave', function () {
			drop.classList.remove('is-dragover');
		});
		drop.addEventListener('drop', function (e) {
			e.preventDefault();
			drop.classList.remove('is-dragover');
			if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
				loadFile(e.dataTransfer.files[0]);
			}
		});

		sampleBtn.addEventListener('click', function (e) {
			e.stopPropagation();
			var samples = {
				th: 'รหัสพนักงาน,ชื่อ-นามสกุล,แผนก,ยอดขายสุทธิ\nEMP-001,สมชาย ใจดี,วิศวกรรมซอฟต์แวร์,145000\nEMP-002,กัญญาภัค ศรีสวัสดิ์,การตลาดดิจิทัล,238500\nEMP-003,ณัฐพงศ์ วงศ์สุวรรณ,ดูแลระบบคลาวด์,192000',
				zh: '員工編號,姓名,部門名稱,本月業績 (NT$)\nTW-101,陳冠宇,資安研發部,285000\nTW-102,林雅婷,雲端架構組,342000\nTW-103,張哲維,人工智慧實驗室,410500',
				vi: 'Mã NV,Họ và tên,Phòng ban,Doanh số (VNĐ)\nVN-01,Nguyễn Văn Minh,Kỹ thuật Hệ thống,45000000\nVN-02,Trần Thị Hương,An toàn Thông tin,58200000\nVN-03,Lê Hoàng Nam,Phát triển AI,63000000',
				de: 'Personal-Nr.;Mitarbeitername;Abteilung;Monatsbudget (€)\nDE-101;Müller, Jörg;IT-Sicherheit & Netzwerke;14.800\nDE-102;Schröder, Käthe;Cloud-Architektur München;19.250\nDE-103;Weiß, Björn;Geschäftsführung;24.000',
				fr: 'Matricule;Nom complet;Département;Budget mensuel (€)\nFR-01;Élodie Châtelet;Ingénierie Réseau & Sécurité;15 400\nFR-02;François-Xavier;Données & Intelligence Artificielle;21 800\nFR-03;Maëlle Lefèvre;Direction Financière;18 900',
				en: 'Order_ID,Customer_Name,City_Region,Amount_USD\nORD-901,Jörg Müller,München (DE),1420.50\nORD-902,สมชาย ใจดี,Bangkok (TH),890.00\nORD-903,陳冠宇,Taipei (TW),2150.00'
			};
			var s = samples[lang] || samples.en;
			rawBytes = new TextEncoder().encode(s);
			currentFilename = 'sample-fixed-utf8-bom.csv';
			encSel.value = 'utf-8';
			processCurrent();
		});

		encSel.addEventListener('change', processCurrent);
		delimSel.addEventListener('change', processCurrent);

		dlBtn.addEventListener('click', function () {
			if (!parsedRows.length) return;
			var csvBody = serializeCSV(parsedRows, delimSel.value || ',');
			// Prepend \uFEFF UTF-8 Byte Order Mark so Microsoft Excel recognizes UTF-8 immediately
			var blob = new Blob(['\uFEFF' + csvBody], { type: 'text/csv;charset=utf-8;' });
			WT.downloadBlob(blob, currentFilename);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
