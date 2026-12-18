/**
 * Gawao Web Tools — 30-Second Interactive Finder Quiz Client Runtime
 */
(function () {
	'use strict';

	function initQuizzes() {
		document.querySelectorAll('[data-gwt-quiz]').forEach(function (box) {
			var stage = box.querySelector('[data-gwt-quiz-stage]');
			if (!stage) return;
			var data = null;
			try {
				data = JSON.parse(box.getAttribute('data-gwt-quiz') || '{}');
			} catch (e) {
				return;
			}
			if (!data.questions || !data.questions.length) return;

			var step = 0;
			var scores = {};

			function renderStep() {
				stage.innerHTML = '';
				if (step < data.questions.length) {
					var qObj = data.questions[step];
					var prog = document.createElement('div');
					prog.style.cssText = 'font-size:0.8rem;font-weight:600;color:var(--gwt-muted);margin-bottom:0.45rem;';
					prog.textContent = (data.ui.step_of || 'Question %1$s of %2$s')
						.replace('%1$s', String(step + 1))
						.replace('%2$s', String(data.questions.length));
					stage.appendChild(prog);

					var qTitle = document.createElement('div');
					qTitle.style.cssText = 'font-size:1.05rem;font-weight:700;color:var(--gwt-text);margin-bottom:0.9rem;';
					qTitle.textContent = qObj.q;
					stage.appendChild(qTitle);

					var list = document.createElement('div');
					list.className = 'gwt-quiz-opts';
					qObj.opts.forEach(function (opt) {
						var btn = document.createElement('button');
						btn.type = 'button';
						btn.className = 'gwt-quiz-opt';
						btn.textContent = opt[0];
						btn.addEventListener('click', function () {
							var bucket = opt[1];
							scores[bucket] = (scores[bucket] || 0) + (step === 0 ? 2 : 1);
							step++;
							renderStep();
						});
						list.appendChild(btn);
					});
					stage.appendChild(list);
				} else {
					// Find winning bucket
					var bestKey = Object.keys(data.results)[0];
					var bestScore = -1;
					Object.keys(scores).forEach(function (k) {
						if (scores[k] > bestScore && data.results[k]) {
							bestScore = scores[k];
							bestKey = k;
						}
					});
					var win = data.results[bestKey];

					var card = document.createElement('div');
					card.className = 'gwt-panel';

					var badge = document.createElement('div');
					badge.style.cssText = 'font-size:0.78rem;font-weight:700;color:var(--gwt-green);margin-bottom:0.35rem;';
					badge.textContent = '✓ ' + (data.ui.res_tag || 'Recommended Match');
					card.appendChild(badge);

					var h4 = document.createElement('h4');
					h4.style.cssText = 'margin:0 0 0.5rem 0;font-size:1.18rem;font-weight:700;color:var(--gwt-text);';
					h4.textContent = win.title;
					card.appendChild(h4);

					var desc = document.createElement('p');
					desc.style.cssText = 'margin:0 0 1rem 0;font-size:0.94rem;line-height:1.65;color:var(--gwt-text-2);';
					desc.textContent = win.desc;
					card.appendChild(desc);

					if (data.nfa && data.ui.nfa) {
						var nfa = document.createElement('div');
						nfa.className = 'gwt-verdict gwt-verdict-warn';
						nfa.style.fontSize = '0.82rem';
						nfa.textContent = '⚠ ' + data.ui.nfa;
						card.appendChild(nfa);
					}

					var actions = document.createElement('div');
					actions.style.cssText = 'display:flex;flex-wrap:wrap;gap:0.65rem;align-items:center;';
					if (win.url) {
						var a = document.createElement('a');
						a.href = win.url;
						a.className = 'gwt-btn gwt-btn-primary';
						a.textContent = (data.ui.read_rev || 'Read Full Guide') + ' →';
						actions.appendChild(a);
					}
					var retry = document.createElement('button');
					retry.type = 'button';
					retry.className = 'gwt-btn gwt-btn-secondary';
					retry.textContent = data.ui.restart || 'Retake Quiz';
					retry.addEventListener('click', function () {
						step = 0;
						scores = {};
						renderStep();
					});
					actions.appendChild(retry);
					card.appendChild(actions);
					stage.appendChild(card);
				}
			}

			renderStep();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initQuizzes);
	} else {
		initQuizzes();
	}
})();
