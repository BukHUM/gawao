/**
 * Tool 9 (Phase 1B): Multilingual Excel Formula Translator (EN <-> DE <-> FR) & Visual XLOOKUP/SUMIFS Builder
 */
(function () {
	'use strict';

	// 60 high-frequency business Excel functions [EN, DE, FR]
	var FN_TABLE = [
		['XLOOKUP', 'XVERWEIS', 'RECHERCHEX'],
		['VLOOKUP', 'SVERWEIS', 'RECHERCHEV'],
		['HLOOKUP', 'WVERWEIS', 'RECHERCHEH'],
		['XMATCH', 'XVERGLEICH', 'EQUIVX'],
		['MATCH', 'VERGLEICH', 'EQUIV'],
		['INDEX', 'INDEX', 'INDEX'],
		['IFERROR', 'WENNFEHLER', 'SIERREUR'],
		['IFNA', 'WENNNV', 'SI.NON.DISP'],
		['IFS', 'WENNS', 'SI.CONDITIONS'],
		['IF', 'WENN', 'SI'],
		['SUMIFS', 'SUMMEWENNS', 'SOMME.SI.ENS'],
		['SUMIF', 'SUMMEWENN', 'SOMME.SI'],
		['SUMPRODUCT', 'SUMMENPRODUKT', 'SOMMEPROD'],
		['SUM', 'SUMME', 'SOMME'],
		['AVERAGEIFS', 'MITTELWERTWENNS', 'MOYENNE.SI.ENS'],
		['AVERAGEIF', 'MITTELWERTWENN', 'MOYENNE.SI'],
		['AVERAGE', 'MITTELWERT', 'MOYENNE'],
		['COUNTIFS', 'ZÄHLENWENNS', 'NB.SI.ENS'],
		['COUNTIF', 'ZÄHLENWENN', 'NB.SI'],
		['COUNTBLANK', 'ANZAHLLEEREZELLEN', 'NB.VIDE'],
		['COUNTA', 'ANZAHL2', 'NBVAL'],
		['COUNT', 'ANZAHL', 'NB'],
		['MAXIFS', 'MAXWENNS', 'MAX.SI.ENS'],
		['MINIFS', 'MINWENNS', 'MIN.SI.ENS'],
		['MAX', 'MAX', 'MAX'],
		['MIN', 'MIN', 'MIN'],
		['AND', 'UND', 'ET'],
		['OR', 'ODER', 'OU'],
		['NOT', 'NICHT', 'NON'],
		['ROUNDUP', 'AUFRUNDEN', 'ARRONDI.SUP'],
		['ROUNDDOWN', 'ABRUNDEN', 'ARRONDI.INF'],
		['ROUND', 'RUNDEN', 'ARRONDI'],
		['INT', 'GANZZAHL', 'ENT'],
		['ABS', 'ABS', 'ABS'],
		['TODAY', 'HEUTE', 'AUJOURDHUI'],
		['NOW', 'JETZT', 'MAINTENANT'],
		['DATE', 'DATUM', 'DATE'],
		['YEAR', 'JAHR', 'ANNEE'],
		['MONTH', 'MONAT', 'MOIS'],
		['DAY', 'TAG', 'JOUR'],
		['EDATE', 'EDATUM', 'MOIS.DECALER'],
		['EOMONTH', 'MONATSENDE', 'FIN.MOIS'],
		['NETWORKDAYS', 'NETTOARBEITSTAGE', 'NB.JOURS.OUVRES'],
		['WEEKDAY', 'WOCHENTAG', 'JOURSEM'],
		['LEFT', 'LINKS', 'GAUCHE'],
		['RIGHT', 'RECHTS', 'DROITE'],
		['MID', 'TEIL', 'STXT'],
		['LEN', 'LÄNGE', 'NBCAR'],
		['TRIM', 'GLÄTTEN', 'SUPPRESPACE'],
		['UPPER', 'GROSS', 'MAJUSCULE'],
		['LOWER', 'KLEIN', 'MINUSCULE'],
		['PROPER', 'GROSS2', 'NOMPROPRE'],
		['SUBSTITUTE', 'WECHSELN', 'SUBSTITUE'],
		['FIND', 'FINDEN', 'TROUVE'],
		['SEARCH', 'SUCHEN', 'CHERCHE'],
		['TEXTJOIN', 'TEXTVERKETTEN', 'JOINDRE.TEXTE'],
		['CONCAT', 'TEXTKETTE', 'CONCAT'],
		['TEXT', 'TEXT', 'TEXTE'],
		['VALUE', 'WERT', 'CNUM'],
		['UNIQUE', 'EINDEUTIG', 'UNIQUE'],
		['FILTER', 'FILTER', 'FILTRE'],
		['SORT', 'SORTIEREN', 'TRIER'],
		['TRANSPOSE', 'MTRANS', 'TRANSPOSE'],
		['SUBTOTAL', 'TEILERGEBNIS', 'SOUS.TOTAL'],
		['PMT', 'RMZ', 'VPM']
	];

	var LANG_IDX = { en: 0, de: 1, fr: 2 };

	function translateFormula(formula, srcLang, dstLang) {
		var sIdx = LANG_IDX[srcLang] || 0;
		var dIdx = LANG_IDX[dstLang] || 0;
		var dstSep = dstLang === 'en' ? ',' : ';';

		// Build lookup map sorted longest-first so SUMIFS matches before SUMIF/SUM
		var map = {};
		FN_TABLE.forEach(function (row) {
			map[row[sIdx].toUpperCase()] = row[dIdx];
		});

		// Tokenize preserving quoted string literals "..." untouched
		var out = '';
		var i = 0;
		while (i < formula.length) {
			var ch = formula[i];
			if (ch === '"') {
				var strLit = '"';
				i++;
				while (i < formula.length) {
					if (formula[i] === '"' && formula[i + 1] === '"') {
						strLit += '""';
						i += 2;
					} else if (formula[i] === '"') {
						strLit += '"';
						i++;
						break;
					} else {
						strLit += formula[i++];
					}
				}
				out += strLit;
				continue;
			}

			if (ch === ',' || ch === ';') {
				out += dstSep;
				i++;
				continue;
			}

			// Match identifier followed by '('
			var rest = formula.slice(i);
			var m = rest.match(/^([A-Za-zÀ-ÖØ-öø-ÿ0-9_.]+)(?=\s*\()/);
			if (m) {
				var tok = m[1];
				var upper = tok.toUpperCase();
				out += map[upper] ? map[upper] : tok;
				i += tok.length;
				continue;
			}

			out += ch;
			i++;
		}
		return out;
	}

	function init() {
		var root = document.getElementById('gwt-tool-excel');
		if (!root) return;

		// Tab 1: Formula Translator
		var elSrcLang = document.getElementById('gwt-xl-src');
		var elDstLang = document.getElementById('gwt-xl-dst');
		var elIn = document.getElementById('gwt-xl-in');
		var elOut = document.getElementById('gwt-xl-out');
		var elSwap = document.getElementById('gwt-xl-swap');
		var elDictSearch = document.getElementById('gwt-xl-search');
		var elDictBody = document.getElementById('gwt-xl-dict');

		function runTranslate() {
			elOut.textContent = translateFormula(elIn.value || '', elSrcLang.value, elDstLang.value);
		}

		function renderDict() {
			var q = (elDictSearch.value || '').trim().toLowerCase();
			elDictBody.innerHTML = '';
			FN_TABLE.forEach(function (r) {
				if (q && r.join(' ').toLowerCase().indexOf(q) === -1) return;
				var tr = document.createElement('tr');
				tr.innerHTML = '<td><code>' + r[0] + '</code></td><td><code>' + r[1] + '</code></td><td><code>' + r[2] + '</code></td>';
				elDictBody.appendChild(tr);
			});
		}

		[elSrcLang, elDstLang, elIn].forEach(function (el) {
			el.addEventListener('input', runTranslate);
			el.addEventListener('change', runTranslate);
		});

		elSwap.addEventListener('click', function () {
			var tmp = elSrcLang.value;
			elSrcLang.value = elDstLang.value;
			elDstLang.value = tmp;
			elIn.value = elOut.textContent;
			runTranslate();
		});

		elDictSearch.addEventListener('input', renderDict);

		// Tab 2: Visual XLOOKUP / SUMIFS Builder
		var bType = document.getElementById('gwt-xlb-type');
		var bLoc = document.getElementById('gwt-xlb-loc');
		var bKey = document.getElementById('gwt-xlb-key');
		var bLookup = document.getElementById('gwt-xlb-lookup');
		var bReturn = document.getElementById('gwt-xlb-return');
		var bFallback = document.getElementById('gwt-xlb-fb');
		var bOut = document.getElementById('gwt-xlb-out');

		function runBuilder() {
			var loc = bLoc.value || 'en';
			var key = (bKey.value || 'A2').trim();
			var look = (bLookup.value || 'Data!A:A').trim();
			var ret = (bReturn.value || 'Data!C:C').trim();
			var fb = (bFallback.value || 'Not Found').trim();
			var rawEn = '';

			if (bType.value === 'xlookup') {
				rawEn = '=XLOOKUP(' + key + ', ' + look + ', ' + ret + ', "' + fb.replace(/"/g, '""') + '")';
			} else if (bType.value === 'indexmatch') {
				rawEn = '=IFERROR(INDEX(' + ret + ', MATCH(' + key + ', ' + look + ', 0)), "' + fb.replace(/"/g, '""') + '")';
			} else {
				rawEn = '=SUMIFS(' + ret + ', ' + look + ', ' + key + ')';
			}
			bOut.textContent = loc === 'en' ? rawEn : translateFormula(rawEn, 'en', loc);
		}

		[bType, bLoc, bKey, bLookup, bReturn, bFallback].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', runBuilder);
			el.addEventListener('change', runBuilder);
		});

		runTranslate();
		renderDict();
		runBuilder();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
