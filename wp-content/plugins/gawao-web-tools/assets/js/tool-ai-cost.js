/**
 * Tool 8 (Phase 1B): AI Subscription vs API Pay-As-You-Go Cost & 12-Month TCO Calculator
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-ai-cost');
		if (!root) return;
		var WT = window.GawaoWT;

		var elMsgs = document.getElementById('gwt-aic-msgs');
		var elMsgsLbl = document.getElementById('gwt-aic-msgs-lbl');
		var elDays = document.getElementById('gwt-aic-days');
		var elDaysLbl = document.getElementById('gwt-aic-days-lbl');
		var elProfile = document.getElementById('gwt-aic-profile');
		var elCurr = document.getElementById('gwt-aic-curr');

		var elVerdict = document.getElementById('gwt-aic-verdict');
		var elTokMo = document.getElementById('gwt-aic-tokens');
		var elSubCost = document.getElementById('gwt-aic-sub');
		var elApiFlag = document.getElementById('gwt-aic-api-flag');
		var elApiFast = document.getElementById('gwt-aic-api-fast');
		var elBody = document.getElementById('gwt-aic-table');

		// Exchange rates relative to 1 USD (approximate localized display)
		var fxMap = {
			USD: { sym: '$', rate: 1, dec: 2 },
			THB: { sym: '฿', rate: 34.5, dec: 0 },
			EUR: { sym: '€', rate: 0.92, dec: 2 },
			TWD: { sym: 'NT$', rate: 32.0, dec: 0 },
			VND: { sym: '₫', rate: 25400, dec: 0 }
		};

		function money(usd, fx) {
			var val = usd * fx.rate;
			return fx.sym + WT.fmtNum(val, fx.dec);
		}

		function recalc() {
			var msgsDay = parseInt(elMsgs.value || '35', 10);
			var daysMo = parseInt(elDays.value || '22', 10);
			elMsgsLbl.textContent = String(msgsDay);
			elDaysLbl.textContent = String(daysMo);

			var prof = (elProfile.value || '5000|800').split('|');
			var inTokPerMsg = parseInt(prof[0], 10) || 5000;
			var outTokPerMsg = parseInt(prof[1], 10) || 800;

			var totalPrompts = msgsDay * daysMo;
			var totalInM = (totalPrompts * inTokPerMsg) / 1000000.0;
			var totalOutM = (totalPrompts * outTokPerMsg) / 1000000.0;

			var fx = fxMap[elCurr.value] || fxMap.USD;

			// Pricing tiers (USD per 1M input / 1M output tokens)
			var tiers = [
				{ name: 'ChatGPT Plus / Claude Pro / Perplexity Pro ($20 Flat)', type: 'sub', usdMo: 20.0, note: 'Fixed monthly quota' },
				{ name: 'Frontier API (Claude Sonnet / GPT Flagship · $3 / $15 per 1M)', type: 'api_flag', usdMo: (totalInM * 3.0) + (totalOutM * 15.0), note: 'Pay-as-you-go (0 idle fee)' },
				{ name: 'Reasoning / Mid API (DeepSeek / Gemini Pro · $0.80 / $3.50 per 1M)', type: 'api_mid', usdMo: (totalInM * 0.80) + (totalOutM * 3.50), note: 'High value API' },
				{ name: 'Fast Flash/Mini API (Gemini Flash / GPT Mini · $0.15 / $0.60 per 1M)', type: 'api_fast', usdMo: (totalInM * 0.15) + (totalOutM * 0.60), note: 'Ultra-low API cost' },
				{ name: 'Power Subscription (ChatGPT Pro / Claude Max · $100+ Flat)', type: 'sub_max', usdMo: 100.0, note: 'Heavy agentic usage' },
				{ name: 'Local Offline AI (Ollama on Own GPU · Power Only)', type: 'local', usdMo: daysMo * 0.06, note: '100% Private · ~0.35 kWh/day' }
			];

			var flagUsd = tiers[1].usdMo;
			var fastUsd = tiers[3].usdMo;

			elTokMo.textContent = (totalInM + totalOutM).toFixed(1) + 'M';
			elSubCost.textContent = money(20, fx) + ' / mo';
			elApiFlag.textContent = money(flagUsd, fx) + ' / mo';
			elApiFast.textContent = money(fastUsd, fx) + ' / mo';

			if (flagUsd < 18.0) {
				var saveYr = (20.0 - flagUsd) * 12;
				elVerdict.className = 'gwt-verdict gwt-verdict-ok';
				elVerdict.textContent = '✓ ' + WT.str('aic_api_wins', 'API Pay-As-You-Go saves money at your volume! Estimated 12-month savings vs $20 subscription:') + ' ' + money(saveYr, fx);
			} else if (flagUsd <= 95.0) {
				var saveSubYr = (flagUsd - 20.0) * 12;
				elVerdict.className = 'gwt-verdict gwt-verdict-ok';
				elVerdict.textContent = '✓ ' + WT.str('aic_sub_wins', '$20/mo Subscription is better value! Equivalent Frontier API usage would cost more by:') + ' ' + money(saveSubYr, fx) + '/yr';
			} else {
				elVerdict.className = 'gwt-verdict gwt-verdict-warn';
				elVerdict.textContent = '⚡ ' + WT.str('aic_heavy', 'Heavy Power-User Volume: Combine a $20–$100 flat subscription (or prompt caching / Local Ollama) to cap API bills.');
			}

			elBody.innerHTML = '';
			tiers.forEach(function (t) {
				var tr = document.createElement('tr');
				tr.innerHTML =
					'<td><strong>' + t.name + '</strong></td>' +
					'<td>' + money(t.usdMo, fx) + '</td>' +
					'<td>' + money(t.usdMo * 12, fx) + '</td>' +
					'<td style="color:var(--gwt-muted);">' + t.note + '</td>';
				elBody.appendChild(tr);
			});
		}

		[elMsgs, elDays, elProfile, elCurr].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', recalc);
			el.addEventListener('change', recalc);
		});

		recalc();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
