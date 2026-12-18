/**
 * Gawao Interactive FAQ, Checklist & Quiz — Admin Interactive Builder & Quiz Studio JS
 * Pure Vanilla JS (zero external dependencies).
 */
(function () {
	'use strict';

	var cfg = window.GawaoIBAdmin || {};
	var i18n = cfg.i18n || {};

	function escHtml(str) {
		var d = document.createElement('div');
		d.textContent = str == null ? '' : String(str);
		return d.innerHTML;
	}

	function escAttr(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/"/g, '&quot;')
			.replace(/\]/g, '&#93;');
	}

	function copyText(text, btn) {
		if (!text) return;
		var orig = btn ? btn.textContent : '';
		var done = function () {
			if (!btn) return;
			btn.textContent = i18n.copied || 'Copied!';
			setTimeout(function () { btn.textContent = orig; }, 1600);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done);
		} else {
			var ta = document.createElement('textarea');
			ta.value = text;
			document.body.appendChild(ta);
			ta.select();
			try { document.execCommand('copy'); } catch (e) {}
			document.body.removeChild(ta);
			done();
		}
	}

	// 1. Copy buttons across all tabs
	document.addEventListener('click', function (e) {
		var copyBtn = e.target.closest('[data-gib-copy]');
		if (copyBtn) {
			e.preventDefault();
			var targetSel = copyBtn.getAttribute('data-gib-copy');
			if (targetSel && targetSel.charAt(0) === '#') {
				var node = document.querySelector(targetSel);
				if (node) copyText(node.textContent || node.value, copyBtn);
			} else {
				copyText(targetSel, copyBtn);
			}
		}
	});

	// 2. Tab 1: Visual FAQ & Checklist Builder + Live Preview
	function initVisualBuilder() {
		var wrap = document.getElementById('gib-builder-root');
		if (!wrap) return;

		// Sub-mode switcher (FAQ Builder vs Checklist Builder)
		var subBtns = wrap.querySelectorAll('[data-builder-mode]');
		var panels = wrap.querySelectorAll('[data-builder-panel]');
		subBtns.forEach(function (b) {
			b.addEventListener('click', function () {
				var m = b.getAttribute('data-builder-mode');
				subBtns.forEach(function (x) { x.classList.toggle('is-active', x === b); });
				panels.forEach(function (p) { p.hidden = p.getAttribute('data-builder-panel') !== m; });
			});
		});

		// --- FAQ Builder ---
		var faqItemsBox = document.getElementById('gib-b-faq-items');
		var faqCode = document.getElementById('gib-b-faq-code');
		var faqPreview = document.getElementById('gib-b-faq-preview');

		function addFaqRow(qVal, aVal) {
			var div = document.createElement('div');
			div.className = 'gawao-ib-rep-item gib-b-faq-row';
			div.innerHTML =
				'<div class="gawao-ib-rep-head"><span>FAQ Item</span><button type="button" class="button button-small gib-b-del-row">&times;</button></div>' +
				'<div class="gawao-ib-field"><input type="text" class="gib-b-fq" placeholder="Question..." value="' + escAttr(qVal || '') + '" /></div>' +
				'<div class="gawao-ib-field" style="margin-bottom:0"><textarea rows="2" class="gib-b-fa" placeholder="Answer...">' + escHtml(aVal || '') + '</textarea></div>';
			faqItemsBox.appendChild(div);
			updateFaqOutput();
		}

		function updateFaqOutput() {
			if (!faqItemsBox || !faqCode || !faqPreview) return;
			var tag = (document.getElementById('gib-b-faq-tag') || {}).value || 'gawao_faq';
			var itemTag = tag === 'gawao_ib_faq' ? 'gawao_ib_faq_item' : 'gawao_faq_item';
			var title = (document.getElementById('gib-b-faq-title') || {}).value || '';
			var layout = (document.getElementById('gib-b-faq-layout') || {}).value || 'stack';
			var search = (document.getElementById('gib-b-faq-search') || {}).value || 'auto';
			var schema = (document.getElementById('gib-b-faq-schema') || {}).value || 'auto';
			var openFirst = (document.getElementById('gib-b-faq-open1') || {}).checked;

			var rows = [];
			faqItemsBox.querySelectorAll('.gib-b-faq-row').forEach(function (r) {
				var q = (r.querySelector('.gib-b-fq') || {}).value || '';
				var a = (r.querySelector('.gib-b-fa') || {}).value || '';
				if (q.trim() && a.trim()) {
					rows.push({ q: q.trim(), a: a.trim() });
				}
			});

			var attrs = ' layout="' + layout + '" search="' + search + '" schema="' + schema + '"';
			if (title.trim()) attrs = ' title="' + escAttr(title.trim()) + '"' + attrs;
			if (openFirst) attrs += ' open_first="yes"';

			var lines = ['[' + tag + attrs + ']'];
			rows.forEach(function (it) {
				lines.push('  [' + itemTag + ' q="' + escAttr(it.q) + '"]' + it.a + '[/' + itemTag + ']');
			});
			lines.push('[/' + tag + ']');
			faqCode.textContent = lines.join('\n');

			// Live Preview DOM
			var showSearch = search === 'yes' || (search === 'auto' && rows.length >= 6);
			var dispTitle = title.trim().toLowerCase() === 'auto' ? 'Frequently Asked Questions' : title.trim();
			var headHtml = '';
			if (dispTitle || showSearch) {
				headHtml = '<div class="gib-faq-head">' +
					(dispTitle ? '<h3 class="gib-title">' + escHtml(dispTitle) + '</h3>' : '') +
					(showSearch ? '<div class="gib-faq-search"><input type="search" class="gib-faq-input" placeholder="Search questions..." /></div>' : '') +
					'</div>';
			}
			var itemsHtml = rows.map(function (it, idx) {
				var open = idx === 0 && openFirst;
				return '<div class="gib-faq-item' + (open ? ' is-open' : '') + '">' +
					'<button type="button" class="gib-faq-q" aria-expanded="' + (open ? 'true' : 'false') + '"><span>' + escHtml(it.q) + '</span><span class="gib-faq-ic"></span></button>' +
					'<div class="gib-faq-a"' + (open ? '' : ' hidden') + '><div class="gib-faq-ab"><p>' + escHtml(it.a) + '</p></div></div>' +
					'</div>';
			}).join('');

			faqPreview.innerHTML = '<section class="gib-box gib-faq gib-faq--' + escAttr(layout) + '">' +
				headHtml + '<div class="gib-faq-list">' + itemsHtml + '</div>' +
				(showSearch ? '<p class="gib-faq-empty" hidden>No matching questions found.</p>' : '') +
				'</section>';

			if (window.GawaoIBInit) window.GawaoIBInit(faqPreview);
		}

		if (faqItemsBox) {
			addFaqRow('Does Gawao Interactive Blocks set any visitor cookies?', 'Zero cookies. Checklist progress uses browser localStorage so Cloudflare serves 100% CF-Cache-Status: HIT.');
			addFaqRow('How does FAQPage JSON-LD Schema avoid duplicates?', 'Auto mode checks Rank Math and Yoast SEO graphs first and skips duplicate FAQPage output automatically.');

			var addFaqBtn = document.getElementById('gib-b-add-faq');
			if (addFaqBtn) addFaqBtn.addEventListener('click', function () { addFaqRow('', ''); });

			faqItemsBox.addEventListener('click', function (e) {
				var del = e.target.closest('.gib-b-del-row');
				if (del && faqItemsBox.querySelectorAll('.gib-b-faq-row').length > 1) {
					del.closest('.gib-b-faq-row').remove();
					updateFaqOutput();
				}
			});
			wrap.addEventListener('input', function (e) {
				if (e.target.closest('[data-builder-panel="faq"]')) updateFaqOutput();
			});
			wrap.addEventListener('change', function (e) {
				if (e.target.closest('[data-builder-panel="faq"]')) updateFaqOutput();
			});
		}

		// --- Checklist Builder ---
		var clCode = document.getElementById('gib-b-cl-code');
		var clPreview = document.getElementById('gib-b-cl-preview');

		function updateChecklistOutput() {
			if (!clCode || !clPreview) return;
			var tag = (document.getElementById('gib-b-cl-tag') || {}).value || 'gawao_ib_checklist';
			var cid = (document.getElementById('gib-b-cl-id') || {}).value || 'ubuntu-hardening';
			var title = (document.getElementById('gib-b-cl-title') || {}).value || '';
			var reset = (document.getElementById('gib-b-cl-reset') || {}).checked;
			var rawItems = (document.getElementById('gib-b-cl-items') || {}).value || '';

			var items = rawItems.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
			var attrs = ' id="' + escAttr(cid.trim() || 'checklist-1') + '"';
			if (title.trim()) attrs += ' title="' + escAttr(title.trim()) + '"';
			if (!reset) attrs += ' reset="no"';

			clCode.textContent = '[' + tag + attrs + ']\n' + items.join('\n') + '\n[/' + tag + ']';

			var listHtml = items.map(function (it, idx) {
				return '<li class="gib-cl-li"><label class="gib-cl-row"><input type="checkbox" class="gib-cl-cb" data-idx="' + idx + '" /><span class="gib-cl-txt">' + escHtml(it) + '</span></label></li>';
			}).join('');

			clPreview.innerHTML =
				'<section class="gib-box gib-cl" data-key="gib_preview_' + escAttr(cid.trim() || 'demo') + '">' +
				'<div class="gib-cl-head"><div>' +
				(title.trim() ? '<h3 class="gib-title">' + escHtml(title.trim()) + '</h3>' : '') +
				'<div class="gib-cl-stat"><span class="gib-cl-count">0 / ' + items.length + ' (0%)</span><span>Completed</span></div>' +
				'</div>' +
				(reset ? '<button type="button" class="gib-btn-ghost gib-cl-reset">Reset Progress</button>' : '') +
				'</div>' +
				'<div class="gib-prog" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="gib-prog-bar" style="width:0%"></div></div>' +
				'<ul class="gib-cl-list">' + listHtml + '</ul></section>';

			if (window.GawaoIBInit) window.GawaoIBInit(clPreview);
		}

		if (clCode) {
			updateChecklistOutput();
			wrap.addEventListener('input', function (e) {
				if (e.target.closest('[data-builder-panel="checklist"]')) updateChecklistOutput();
			});
			wrap.addEventListener('change', function (e) {
				if (e.target.closest('[data-builder-panel="checklist"]')) updateChecklistOutput();
			});
		}
	}

	// 3. Tab 2: Finder Quiz Studio Dynamic Editor (2–4 Outcomes, 2–6 Weighted Questions)
	function initQuizStudio() {
		var form = document.getElementById('gib-quiz-studio-form');
		if (!form) return;

		var seedField = document.getElementById('gib-quiz-json-input');
		var outContainer = document.getElementById('gib-qs-outcomes');
		var qContainer = document.getElementById('gib-qs-questions');
		var state = null;

		try {
			state = JSON.parse(seedField.value || '{}');
		} catch (e) {
			state = {};
		}

		if (!Array.isArray(state.outcomes) || state.outcomes.length < 2) {
			state.outcomes = [
				{ id: 'outcome_1', title: 'Top Pick Option A', badge: 'Best Overall', desc: 'Ideal all-round recommendation.', cta_label: 'Learn More', cta_url: '#option-a' },
				{ id: 'outcome_2', title: 'Budget Option B', badge: 'Best Value', desc: 'Great cost-effective choice.', cta_label: 'See Pricing', cta_url: '#option-b' }
			];
		}
		if (!Array.isArray(state.questions) || state.questions.length < 2) {
			state.questions = [
				{
					q: 'What is your primary goal?',
					options: [
						{ label: 'Maximum speed & scalability', weights: { outcome_1: 3, outcome_2: 1 } },
						{ label: 'Lowest monthly cost', weights: { outcome_1: 1, outcome_2: 3 } }
					]
				},
				{
					q: 'What is your experience level?',
					options: [
						{ label: 'Advanced / technical workflow', weights: { outcome_1: 3, outcome_2: 1 } },
						{ label: 'Beginner / turnkey setup', weights: { outcome_1: 1, outcome_2: 3 } }
					]
				}
			];
		}

		function syncStateFromDom() {
			state.outcomes.forEach(function (o, oi) {
				var card = outContainer.querySelector('[data-oi="' + oi + '"]');
				if (!card) return;
				o.title = card.querySelector('.qs-o-title').value;
				o.badge = card.querySelector('.qs-o-badge').value;
				o.desc = card.querySelector('.qs-o-desc').value;
				o.cta_label = card.querySelector('.qs-o-ctalbl').value;
				o.cta_url = card.querySelector('.qs-o-ctaurl').value;
			});
			state.questions.forEach(function (q, qi) {
				var qCard = qContainer.querySelector('[data-qi="' + qi + '"]');
				if (!qCard) return;
				q.q = qCard.querySelector('.qs-q-text').value;
				q.options.forEach(function (opt, opi) {
					var oRow = qCard.querySelector('[data-opi="' + opi + '"]');
					if (!oRow) return;
					opt.label = oRow.querySelector('.qs-opt-lbl').value;
					opt.weights = opt.weights || {};
					state.outcomes.forEach(function (out) {
						var wInp = oRow.querySelector('[data-wid="' + out.id + '"]');
						opt.weights[out.id] = wInp ? Math.max(0, Math.min(10, parseInt(wInp.value || '0', 10) || 0)) : 0;
					});
				});
			});
		}

		function renderEditor() {
			outContainer.innerHTML = state.outcomes.map(function (o, oi) {
				return '<div class="gawao-ib-rep-item" data-oi="' + oi + '">' +
					'<div class="gawao-ib-rep-head"><span>Outcome #' + (oi + 1) + ' (<code>' + escHtml(o.id) + '</code>)</span>' +
					(state.outcomes.length > 2 ? '<button type="button" class="button button-small qs-del-out" data-oi="' + oi + '">Remove</button>' : '') +
					'</div>' +
					'<div class="gawao-ib-row-2">' +
					'<div class="gawao-ib-field"><label>Outcome Title *</label><input type="text" class="qs-o-title" value="' + escAttr(o.title) + '" required /></div>' +
					'<div class="gawao-ib-field"><label>Highlight Badge</label><input type="text" class="qs-o-badge" value="' + escAttr(o.badge || '') + '" placeholder="e.g. Best Performance" /></div>' +
					'</div>' +
					'<div class="gawao-ib-field"><label>Recommendation Summary</label><textarea rows="2" class="qs-o-desc">' + escHtml(o.desc || '') + '</textarea></div>' +
					'<div class="gawao-ib-row-2">' +
					'<div class="gawao-ib-field" style="margin-bottom:0"><label>CTA Button Label</label><input type="text" class="qs-o-ctalbl" value="' + escAttr(o.cta_label || '') + '" placeholder="View Guide" /></div>' +
					'<div class="gawao-ib-field" style="margin-bottom:0"><label>CTA Button URL</label><input type="text" class="qs-o-ctaurl" value="' + escAttr(o.cta_url || '') + '" placeholder="https://... or #anchor" /></div>' +
					'</div></div>';
			}).join('');

			qContainer.innerHTML = state.questions.map(function (q, qi) {
				var optsHtml = q.options.map(function (op, opi) {
					var weightsHtml = state.outcomes.map(function (out, oi) {
						var pts = (op.weights && op.weights[out.id] != null) ? op.weights[out.id] : 0;
						var shortLbl = (out.title || ('Outcome ' + (oi + 1))).slice(0, 22);
						return '<span class="gawao-ib-wcell"><span>' + escHtml(shortLbl) + ':</span><input type="number" min="0" max="10" data-wid="' + escAttr(out.id) + '" value="' + escAttr(pts) + '" /></span>';
					}).join('');
					return '<div class="gawao-ib-rep-item" style="background:#fff" data-opi="' + opi + '">' +
						'<div style="display:flex;gap:8px;align-items:center">' +
						'<input type="text" class="qs-opt-lbl" value="' + escAttr(op.label) + '" placeholder="Choice #' + (opi + 1) + ' label..." required style="flex:1" />' +
						(q.options.length > 2 ? '<button type="button" class="button button-small qs-del-opt" data-qi="' + qi + '" data-opi="' + opi + '">&times;</button>' : '') +
						'</div>' +
						'<div class="gawao-ib-weights">' + weightsHtml + '</div></div>';
				}).join('');

				return '<div class="gawao-ib-rep-item" data-qi="' + qi + '">' +
					'<div class="gawao-ib-rep-head"><span>Question #' + (qi + 1) + '</span>' +
					(state.questions.length > 2 ? '<button type="button" class="button button-small qs-del-q" data-qi="' + qi + '">Remove Question</button>' : '') +
					'</div>' +
					'<div class="gawao-ib-field"><input type="text" class="qs-q-text" value="' + escAttr(q.q) + '" placeholder="Question prompt..." required /></div>' +
					optsHtml +
					(q.options.length < 5 ? '<button type="button" class="button button-small qs-add-opt" data-qi="' + qi + '">+ Add Choice</button>' : '') +
					'</div>';
			}).join('');
		}

		renderEditor();

		document.getElementById('gib-qs-add-outcome').addEventListener('click', function () {
			syncStateFromDom();
			if (state.outcomes.length >= 4) return;
			var nextNum = state.outcomes.length + 1;
			var uid = 'outcome_' + Date.now().toString(36).slice(-4);
			state.outcomes.push({ id: uid, title: 'Outcome ' + nextNum, badge: '', desc: '', cta_label: '', cta_url: '' });
			renderEditor();
		});

		document.getElementById('gib-qs-add-question').addEventListener('click', function () {
			syncStateFromDom();
			if (state.questions.length >= 6) return;
			state.questions.push({
				q: '',
				options: [
					{ label: '', weights: {} },
					{ label: '', weights: {} }
				]
			});
			renderEditor();
		});

		form.addEventListener('click', function (e) {
			var delOut = e.target.closest('.qs-del-out');
			if (delOut && state.outcomes.length > 2) {
				syncStateFromDom();
				state.outcomes.splice(parseInt(delOut.getAttribute('data-oi'), 10), 1);
				renderEditor();
				return;
			}
			var delQ = e.target.closest('.qs-del-q');
			if (delQ && state.questions.length > 2) {
				syncStateFromDom();
				state.questions.splice(parseInt(delQ.getAttribute('data-qi'), 10), 1);
				renderEditor();
				return;
			}
			var addOpt = e.target.closest('.qs-add-opt');
			if (addOpt) {
				syncStateFromDom();
				var qi = parseInt(addOpt.getAttribute('data-qi'), 10);
				if (state.questions[qi] && state.questions[qi].options.length < 5) {
					state.questions[qi].options.push({ label: '', weights: {} });
					renderEditor();
				}
				return;
			}
			var delOpt = e.target.closest('.qs-del-opt');
			if (delOpt) {
				syncStateFromDom();
				var qIdx = parseInt(delOpt.getAttribute('data-qi'), 10);
				var oIdx = parseInt(delOpt.getAttribute('data-opi'), 10);
				if (state.questions[qIdx] && state.questions[qIdx].options.length > 2) {
					state.questions[qIdx].options.splice(oIdx, 1);
					renderEditor();
				}
			}
		});

		form.addEventListener('input', function (e) {
			if (e.target.classList.contains('qs-o-title')) {
				syncStateFromDom();
				// Update weight cell labels live without losing focus
			}
		});

		form.addEventListener('submit', function () {
			syncStateFromDom();
			seedField.value = JSON.stringify({
				outcomes: state.outcomes,
				questions: state.questions
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initVisualBuilder();
			initQuizStudio();
		});
	} else {
		initVisualBuilder();
		initQuizStudio();
	}
})();
