/**
 * Gawao Web Tools — Shared Core Runtime (0-ms Hub Filter, Category Badges, URL Hash Sync, Sub-Tabs, Clipboard & Toast)
 */
(function () {
	'use strict';

	var cfg = window.GawaoWTConfig || { lang: 'en', locale: 'en-US', strings: {} };

	function str(key, fallback) {
		return (cfg.strings && cfg.strings[key]) ? cfg.strings[key] : (fallback || key);
	}

	var toastTimer = null;
	function toast(msg) {
		var el = document.getElementById('gwt-toast');
		if (!el) {
			el = document.createElement('div');
			el.id = 'gwt-toast';
			el.className = 'gwt-toast';
			el.setAttribute('role', 'status');
			document.body.appendChild(el);
		}
		el.textContent = msg;
		el.removeAttribute('hidden');
		el.hidden = false;
		if (toastTimer) clearTimeout(toastTimer);
		toastTimer = setTimeout(function () {
			el.setAttribute('hidden', '');
			el.hidden = true;
		}, 2400);
	}

	function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(function () {
				toast(str('copied', 'Copied!'));
			}).catch(function () {
				fallbackCopy(text);
			});
		} else {
			fallbackCopy(text);
		}
	}

	function fallbackCopy(text) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.select();
		try {
			document.execCommand('copy');
			toast(str('copied', 'Copied!'));
		} catch (e) {
			toast(str('copy_fail', 'Copy failed'));
		}
		document.body.removeChild(ta);
	}

	function downloadBlob(blob, filename) {
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = filename;
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		setTimeout(function () {
			URL.revokeObjectURL(url);
		}, 1500);
		toast(str('downloaded', 'Downloaded!'));
	}

	function fmtNum(num, digits) {
		var d = typeof digits === 'number' ? digits : 1;
		return Number(num).toLocaleString(cfg.locale || 'en-US', {
			minimumFractionDigits: 0,
			maximumFractionDigits: d
		});
	}

	// Initialize [gawao_tools_hub] 0-ms search, category tabs, top-right category pills & URL hash filter
	function initHub() {
		document.querySelectorAll('[data-gwt-hub]').forEach(function (hub) {
			if (hub.getAttribute('data-gwt-hub-bound') === '1') return;
			hub.setAttribute('data-gwt-hub-bound', '1');

			var tabs = hub.querySelectorAll('[data-gwt-hub-cat]');
			var search = hub.querySelector('[data-gwt-hub-search]');
			var cards = hub.querySelectorAll('[data-gwt-card-cat]');
			var empty = hub.querySelector('[data-gwt-hub-empty]');
			var resetBtn = hub.querySelector('[data-gwt-hub-reset]');
			var countEls = hub.querySelectorAll('[data-gwt-cat-count]');
			var validCats = { all: true, hardware: true, ai: true, office: true, linux: true };
			var activeCat = 'all';

			function setActiveCat(cat, updateHash) {
				if (!validCats[cat]) cat = 'all';
				activeCat = cat;
				tabs.forEach(function (b) {
					var on = (b.getAttribute('data-gwt-hub-cat') === activeCat);
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-selected', on ? 'true' : 'false');
				});
				if (updateHash && window.history && window.history.replaceState) {
					var newHash = (activeCat === 'all') ? window.location.pathname + window.location.search : '#cat-' + activeCat;
					window.history.replaceState(null, '', newHash);
				}
				applyFilter(true);
			}

			function applyFilter(animate) {
				var q = search ? search.value.trim().toLowerCase() : '';
				var visible = 0;
				var catTotals = { all: 0, hardware: 0, ai: 0, office: 0, linux: 0 };

				cards.forEach(function (card) {
					var cat = card.getAttribute('data-gwt-card-cat') || '';
					var kw = card.getAttribute('data-gwt-card-kw') || '';
					var kwOk = (!q || kw.indexOf(q) !== -1);
					if (kwOk) {
						catTotals.all++;
						if (catTotals[cat] !== undefined) {
							catTotals[cat]++;
						}
					}
					var catOk = (activeCat === 'all' || cat === activeCat);
					var show = (catOk && kwOk);

					if (show) {
						card.removeAttribute('hidden');
						card.hidden = false;
						card.classList.remove('is-hidden');
						if (animate) {
							card.classList.remove('is-revealing');
							void card.offsetWidth;
							card.classList.add('is-revealing');
						}
						visible++;
					} else {
						card.setAttribute('hidden', '');
						card.hidden = true;
						card.classList.add('is-hidden');
						card.classList.remove('is-revealing');
					}
				});

				countEls.forEach(function (el) {
					var ck = el.getAttribute('data-gwt-cat-count');
					if (ck && catTotals[ck] !== undefined) {
						el.textContent = String(catTotals[ck]);
					}
				});

				if (empty) {
					if (visible === 0) {
						empty.removeAttribute('hidden');
						empty.hidden = false;
					} else {
						empty.setAttribute('hidden', '');
						empty.hidden = true;
					}
				}
			}

			tabs.forEach(function (btn) {
				btn.addEventListener('click', function () {
					var nextCat = btn.getAttribute('data-gwt-hub-cat') || 'all';
					setActiveCat(nextCat, true);
				});
			});

			// Top-right category badge on each card acts as an instant filter toggle
			hub.addEventListener('click', function (e) {
				var jump = e.target.closest('[data-gwt-cat-jump]');
				if (!jump) return;
				e.preventDefault();
				e.stopPropagation();
				var targetCat = jump.getAttribute('data-gwt-cat-jump') || 'all';
				// Toggle back to 'all' if already filtered to this category
				setActiveCat(activeCat === targetCat ? 'all' : targetCat, true);
			});

			if (resetBtn) {
				resetBtn.addEventListener('click', function () {
					if (search) search.value = '';
					setActiveCat('all', true);
				});
			}

			if (search) {
				search.addEventListener('input', function () {
					applyFilter(false);
				});
				document.addEventListener('keydown', function (e) {
					if (e.key === '/' && document.activeElement !== search) {
						var tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
						if (tag !== 'input' && tag !== 'textarea' && tag !== 'select' && !(document.activeElement && document.activeElement.isContentEditable)) {
							e.preventDefault();
							search.focus();
						}
					} else if (e.key === 'Escape' && document.activeElement === search) {
						if (search.value) {
							search.value = '';
							applyFilter(false);
						} else {
							search.blur();
						}
					}
				});
			}

			// Sync initial URL hash (#cat-hardware, #cat-ai, #cat-office, #cat-linux)
			function checkHash() {
				var h = (window.location.hash || '').replace(/^#cat-/, '').trim();
				if (h && validCats[h]) {
					setActiveCat(h, false);
				}
			}
			checkHash();
			window.addEventListener('hashchange', checkHash);
		});
	}

	// Initialize multi-tab tool workspaces [data-gwt-tabs]
	function initSubTabs() {
		document.querySelectorAll('[data-gwt-tabs]').forEach(function (wrap) {
			if (wrap.getAttribute('data-gwt-tabs-bound') === '1') return;
			wrap.setAttribute('data-gwt-tabs-bound', '1');

			var btns = wrap.querySelectorAll('[data-gwt-tab-target]');
			var panes = wrap.querySelectorAll('[data-gwt-tab-pane]');
			btns.forEach(function (btn) {
				btn.addEventListener('click', function () {
					var target = btn.getAttribute('data-gwt-tab-target');
					btns.forEach(function (b) {
						var on = (b === btn);
						b.classList.toggle('is-active', on);
						b.setAttribute('aria-selected', on ? 'true' : 'false');
					});
					panes.forEach(function (p) {
						var match = (p.getAttribute('data-gwt-tab-pane') === target);
						if (match) {
							p.removeAttribute('hidden');
							p.hidden = false;
						} else {
							p.setAttribute('hidden', '');
							p.hidden = true;
						}
					});
				});
			});
		});

		// Bind generic copy buttons [data-gwt-copy-target]
		if (!document.documentElement.hasAttribute('data-gwt-copy-bound')) {
			document.documentElement.setAttribute('data-gwt-copy-bound', '1');
			document.addEventListener('click', function (e) {
				var btn = e.target.closest('[data-gwt-copy-target]');
				if (!btn) return;
				var id = btn.getAttribute('data-gwt-copy-target');
				var target = document.getElementById(id);
				if (target) {
					copyText(target.value !== undefined ? target.value : target.textContent);
				}
			});
		}
	}

	// Phase 4 + v1.9.0: Instant 0-ms filter, interactive KPI stat cards, search & pagination for [data-gwt-matrix]
	function initMatrices() {
		document.querySelectorAll('[data-gwt-matrix]').forEach(function (wrap) {
			if (wrap.getAttribute('data-gwt-bound') === '1') return;
			wrap.setAttribute('data-gwt-bound', '1');

			var btns = wrap.querySelectorAll('[data-mx-cat]');
			var jumpCards = wrap.querySelectorAll('[data-mx-jump]');
			var search = wrap.querySelector('[data-mx-search]');
			var rows = Array.prototype.slice.call(wrap.querySelectorAll('tbody tr[data-mx-row]'));
			var emptyRow = wrap.querySelector('[data-mx-empty]');
			var resetBtn = wrap.querySelector('[data-mx-reset]');

			var hasPaging = wrap.hasAttribute('data-mx-per-page');
			var perPage = parseInt(wrap.getAttribute('data-mx-per-page') || '0', 10) || 0;
			var pgWrap = wrap.querySelector('[data-mx-pagination]');
			var pgInfo = wrap.querySelector('[data-mx-pg-info]');
			var pgSizeSel = wrap.querySelector('[data-mx-pg-size]');
			var pgNav = wrap.querySelector('[data-mx-pg-nav]');
			var toolbar = wrap.querySelector('.gwt-toolbar');

			var i18n = {};
			try {
				i18n = JSON.parse(wrap.getAttribute('data-mx-i18n') || '{}');
			} catch (e) {}

			var curCat = 'all';
			var curPage = 1;

			function syncActiveControls() {
				btns.forEach(function (x) {
					x.classList.toggle('is-active', (x.getAttribute('data-mx-cat') || 'all') === curCat);
				});
				jumpCards.forEach(function (c) {
					var target = c.getAttribute('data-mx-jump') || 'all';
					c.classList.toggle('is-active', target !== 'all' && target === curCat);
				});
			}

			function buildPageList(total, current) {
				if (total <= 7) {
					var all = [];
					for (var i = 1; i <= total; i++) all.push(i);
					return all;
				}
				var list = [1];
				if (current > 3) list.push('...');
				var start = Math.max(2, current - 1);
				var end = Math.min(total - 1, current + 1);
				if (current <= 3) end = 4;
				if (current >= total - 2) start = total - 3;
				for (var p = start; p <= end; p++) list.push(p);
				if (current < total - 2) list.push('...');
				list.push(total);
				return list;
			}

			function renderPagination(totalMatched) {
				if (!hasPaging || !pgWrap) return;

				if (totalMatched === 0) {
					pgWrap.setAttribute('hidden', '');
					pgWrap.hidden = true;
					return;
				}

				pgWrap.removeAttribute('hidden');
				pgWrap.hidden = false;

				var totalPages = perPage > 0 ? Math.max(1, Math.ceil(totalMatched / perPage)) : 1;
				if (curPage > totalPages) curPage = totalPages;
				if (curPage < 1) curPage = 1;

				var fromIdx = perPage > 0 ? ((curPage - 1) * perPage + 1) : 1;
				var toIdx = perPage > 0 ? Math.min(totalMatched, curPage * perPage) : totalMatched;

				if (pgInfo) {
					var tpl = i18n.showing || 'Showing {from}-{to} of {total}';
					pgInfo.textContent = tpl
						.replace('{from}', fmtNum(fromIdx, 0))
						.replace('{to}', fmtNum(toIdx, 0))
						.replace('{total}', fmtNum(totalMatched, 0));
				}

				if (!pgNav) return;
				if (totalPages <= 1) {
					pgNav.innerHTML = '';
					return;
				}

				var prevLbl = i18n.prev || 'Prev';
				var nextLbl = i18n.next || 'Next';
				var html = '';

				html += '<button type="button" class="gwt-pg-btn is-word" data-pg-go="' + (curPage - 1) + '"' + (curPage <= 1 ? ' disabled' : '') + '>&larr; ' + prevLbl + '</button>';

				buildPageList(totalPages, curPage).forEach(function (item) {
					if (item === '...') {
						html += '<span class="gwt-pg-ellipsis" aria-hidden="true">&hellip;</span>';
					} else {
						html += '<button type="button" class="gwt-pg-btn' + (item === curPage ? ' is-active' : '') + '" data-pg-go="' + item + '">' + item + '</button>';
					}
				});

				html += '<button type="button" class="gwt-pg-btn is-word" data-pg-go="' + (curPage + 1) + '"' + (curPage >= totalPages ? ' disabled' : '') + '>' + nextLbl + ' &rarr;</button>';

				pgNav.innerHTML = html;

				pgNav.querySelectorAll('[data-pg-go]').forEach(function (btn) {
					btn.addEventListener('click', function () {
						if (btn.disabled) return;
						var nextP = parseInt(btn.getAttribute('data-pg-go'), 10);
						if (!nextP || nextP === curPage) return;
						curPage = nextP;
						apply(false);
						if (toolbar) {
							var rect = toolbar.getBoundingClientRect();
							if (rect.top < 60) {
								toolbar.scrollIntoView({ behavior: 'smooth', block: 'start' });
							}
						}
					});
				});
			}

			function apply(resetPage) {
				if (resetPage) curPage = 1;
				var q = search ? search.value.trim().toLowerCase() : '';
				var matched = [];

				rows.forEach(function (tr) {
					var rc = ' ' + (tr.getAttribute('data-mx-row') || 'all') + ' ';
					var txt = (tr.textContent || '').toLowerCase();
					var okCat = (curCat === 'all' || rc.indexOf(' ' + curCat + ' ') !== -1);
					var okQ = (!q || txt.indexOf(q) !== -1);
					if (okCat && okQ) {
						matched.push(tr);
					} else {
						tr.setAttribute('hidden', '');
						tr.hidden = true;
					}
				});

				if (emptyRow) {
					if (matched.length === 0) {
						emptyRow.removeAttribute('hidden');
						emptyRow.hidden = false;
					} else {
						emptyRow.setAttribute('hidden', '');
						emptyRow.hidden = true;
					}
				}

				if (hasPaging && perPage > 0) {
					var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
					if (curPage > totalPages) curPage = totalPages;
					var start = (curPage - 1) * perPage;
					var end = start + perPage;

					matched.forEach(function (tr, idx) {
						if (idx >= start && idx < end) {
							tr.removeAttribute('hidden');
							tr.hidden = false;
						} else {
							tr.setAttribute('hidden', '');
							tr.hidden = true;
						}
					});
					renderPagination(matched.length);
				} else {
					matched.forEach(function (tr) {
						tr.removeAttribute('hidden');
						tr.hidden = false;
					});
				}

				syncActiveControls();
			}

			btns.forEach(function (b) {
				b.addEventListener('click', function () {
					curCat = b.getAttribute('data-mx-cat') || 'all';
					apply(true);
				});
			});

			jumpCards.forEach(function (card) {
				card.addEventListener('click', function () {
					var target = card.getAttribute('data-mx-jump') || 'all';
					curCat = (target !== 'all' && curCat === target) ? 'all' : target;
					apply(true);
				});
			});

			if (search) {
				search.addEventListener('input', function () {
					apply(true);
				});
			}

			if (pgSizeSel) {
				pgSizeSel.addEventListener('change', function () {
					perPage = parseInt(pgSizeSel.value, 10) || 15;
					apply(true);
				});
			}

			if (resetBtn) {
				resetBtn.addEventListener('click', function () {
					curCat = 'all';
					if (search) search.value = '';
					apply(true);
				});
			}

			apply(true);
		});
	}

	window.GawaoWT = {
		cfg: cfg,
		str: str,
		toast: toast,
		copyText: copyText,
		downloadBlob: downloadBlob,
		fmtNum: fmtNum
	};

	// Interactive Expand All / Collapse All toggle for [data-gwt-faq-group]
	function initFaqGroups() {
		document.querySelectorAll('[data-gwt-faq-group]').forEach(function (grp) {
			if (grp.getAttribute('data-gwt-faq-bound') === '1') return;
			grp.setAttribute('data-gwt-faq-bound', '1');

			var btn = grp.querySelector('[data-gwt-faq-toggle-all]');
			var items = grp.querySelectorAll('details.gwt-faq-item');
			if (!btn || !items.length) return;

			function syncLabel() {
				var allOpen = true;
				items.forEach(function (d) {
					if (!d.open) allOpen = false;
				});
				btn.textContent = allOpen
					? (btn.getAttribute('data-label-collapse') || 'Collapse all')
					: (btn.getAttribute('data-label-expand') || 'Expand all');
				btn.setAttribute('data-all-open', allOpen ? '1' : '0');
			}

			btn.addEventListener('click', function () {
				var shouldOpen = btn.getAttribute('data-all-open') !== '1';
				items.forEach(function (d) {
					d.open = shouldOpen;
				});
				syncLabel();
			});

			items.forEach(function (d) {
				d.addEventListener('toggle', syncLabel);
			});
			syncLabel();
		});
	}

	function bootAll() {
		initHub();
		initSubTabs();
		initMatrices();
		initFaqGroups();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bootAll);
	} else {
		bootAll();
	}
})();
