/**
 * Tool 2: Local AI & LLM GPU VRAM / Unified Memory & Speed Calculator
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-llm-vram');
		if (!root) return;
		var WT = window.GawaoWT;

		var elPreset = document.getElementById('gwt-llm-preset');
		var elParams = document.getElementById('gwt-llm-params');
		var elParamsLbl = document.getElementById('gwt-llm-params-lbl');
		var elQuant = document.getElementById('gwt-llm-quant');
		var elCtx = document.getElementById('gwt-llm-ctx');
		var elCtxLbl = document.getElementById('gwt-llm-ctx-lbl');
		var elHw = document.getElementById('gwt-llm-hw');

		var elVerdict = document.getElementById('gwt-llm-verdict');
		var elTotal = document.getElementById('gwt-llm-total');
		var elAvail = document.getElementById('gwt-llm-avail');
		var elSpeed = document.getElementById('gwt-llm-speed');
		var elBw = document.getElementById('gwt-llm-bw');
		var elWVal = document.getElementById('gwt-llm-w-val');
		var elKvVal = document.getElementById('gwt-llm-kv-val');
		var elBarW = document.getElementById('gwt-llm-bar-w');
		var elBarKv = document.getElementById('gwt-llm-bar-kv');
		var elCli = document.getElementById('gwt-llm-cli');

		var ctxSteps = [2048, 4096, 8192, 16384, 32768, 65536, 131072];
		var activeParamsB = 14.8;
		var modelTag = 'qwen2.5:14b';

		function syncPreset() {
			var parts = (elPreset.value || '').split('|');
			if (parts[0] !== 'custom') {
				var tot = parseFloat(parts[0]) || 8;
				activeParamsB = parseFloat(parts[1]) || tot;
				modelTag = parts[2] || 'llama3.1:8b';
				elParams.value = String(tot);
			} else {
				activeParamsB = parseFloat(elParams.value) || 8;
				modelTag = 'your-custom-model';
			}
			recalc();
		}

		function recalc() {
			var totalB = Math.max(0.5, parseFloat(elParams.value) || 8);
			var presetParts = (elPreset.value || '').split('|');
			if (presetParts[0] === 'custom') {
				activeParamsB = totalB;
			}
			elParamsLbl.textContent = totalB + ' B';

			var bpw = parseFloat(elQuant.value) || 4.85;
			var ctxTokens = ctxSteps[parseInt(elCtx.value || '2', 10)] || 8192;
			elCtxLbl.textContent = ctxTokens.toLocaleString();

			var hwParts = (elHw.value || '16|672|gpu').split('|');
			var rawHwMem = parseFloat(hwParts[0]) || 16;
			var bwGbs = parseFloat(hwParts[1]) || 500;
			var hwType = hwParts[2] || 'gpu';
			// macOS reserves ~25% of Unified Memory for OS unless overridden via sysctl iogpu.wired_limit_mb
			var usableVram = hwType === 'mac' ? (rawHwMem * 0.75) : rawHwMem;

			// Model weights in GB + GQA KV Cache scaling + CUDA/Metal compute buffer overhead
			var weightsGb = (totalB * bpw) / 8.0;
			var kvPer1k = 0.045 * Math.sqrt(totalB / 8.0) * (bpw >= 15 ? 1.5 : 1.0);
			var kvGb = (ctxTokens / 1024.0) * kvPer1k;
			var overheadGb = 0.55 + (weightsGb * 0.03);
			var reqTotal = weightsGb + kvGb + overheadGb;

			// Bandwidth-bound token generation estimate
			var activeWeightsGb = (activeParamsB * bpw) / 8.0;
			var estTokSec = 0;

			if (reqTotal <= usableVram) {
				elVerdict.className = 'gwt-verdict gwt-verdict-ok';
				elVerdict.textContent = '✓ ' + WT.str('fit_fast');
				estTokSec = (bwGbs * 0.66) / Math.max(0.4, activeWeightsGb + 0.25);
			} else if (reqTotal <= usableVram * 1.45) {
				elVerdict.className = 'gwt-verdict gwt-verdict-warn';
				elVerdict.textContent = '⚠ ' + WT.str('fit_partial');
				// Hybrid CPU DDR5 (~65 GB/s) bottleneck
				estTokSec = (55 * 0.6) / Math.max(0.5, activeWeightsGb);
			} else {
				elVerdict.className = 'gwt-verdict gwt-verdict-err';
				elVerdict.textContent = '✕ ' + WT.str('fit_no');
				estTokSec = Math.max(1.2, (38 * 0.5) / Math.max(1, activeWeightsGb));
			}

			elTotal.textContent = reqTotal.toFixed(1) + ' GB';
			elAvail.textContent = (hwType === 'mac'
				? (usableVram.toFixed(1) + ' GB GPU Alloc / ' + rawHwMem + ' GB Unified')
				: (usableVram.toFixed(0) + ' GB Dedicated VRAM'));

			elSpeed.textContent = '~' + Math.round(estTokSec) + ' tok/s';
			elBw.textContent = bwGbs + ' GB/s Memory Bandwidth';

			elWVal.textContent = weightsGb.toFixed(1) + ' GB';
			elKvVal.textContent = (kvGb + overheadGb).toFixed(1) + ' GB';

			var denom = Math.max(reqTotal, usableVram);
			elBarW.style.width = Math.min(100, (weightsGb / denom) * 100).toFixed(1) + '%';
			elBarKv.style.width = Math.min(100 - (weightsGb / denom) * 100, ((kvGb + overheadGb) / denom) * 100).toFixed(1) + '%';

			var cli = '# 1. Pull & run on local localhost (127.0.0.1:11434)\n' +
				'ollama run ' + modelTag + '\n\n' +
				'# 2. Set optimal context window (' + ctxTokens + ' tokens) inside Ollama REPL:\n' +
				'/set parameter num_ctx ' + ctxTokens;
			elCli.textContent = cli;
		}

		elPreset.addEventListener('change', syncPreset);
		elParams.addEventListener('input', function () {
			elPreset.value = 'custom|custom|custom-model';
			recalc();
		});
		elQuant.addEventListener('change', recalc);
		elCtx.addEventListener('input', recalc);
		elHw.addEventListener('change', recalc);

		syncPreset();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
