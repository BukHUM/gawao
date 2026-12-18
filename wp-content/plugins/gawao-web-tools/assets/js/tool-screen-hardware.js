/**
 * Tool 1: Monitor Dead Pixel, Live Refresh Rate (Hz) & Keyboard Chatter Tester
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-screen-hw');
		if (!root) return;
		var WT = window.GawaoWT;

		// =====================================================================
		// 1. Dead Pixel & Banding Fullscreen Stage
		// =====================================================================
		var stage = document.getElementById('gwt-fs-stage');
		var hud = document.getElementById('gwt-fs-hud');
		var startBtn = document.getElementById('gwt-px-start-btn');
		var patterns = [
			'#000000',
			'#ffffff',
			'#ff0000',
			'#00ff00',
			'#0000ff',
			'#808080',
			'linear-gradient(90deg, #000000 0%, #ffffff 100%)',
			'#00ffff',
			'#ff00ff',
			'#ffff00'
		];
		var patIdx = 0;
		var hudTimer = null;

		function applyPattern(idx) {
			patIdx = ((idx % patterns.length) + patterns.length) % patterns.length;
			stage.style.background = patterns[patIdx];
			if (hud) {
				hud.textContent = WT.str('exit_fs_hint', 'Click / Space = Next · ESC = Exit');
				hud.style.opacity = '1';
				if (hudTimer) clearTimeout(hudTimer);
				hudTimer = setTimeout(function () {
					hud.style.opacity = '0';
				}, 2200);
			}
		}

		function openStage(idx) {
			stage.removeAttribute('hidden');
			applyPattern(idx);
			if (stage.requestFullscreen) {
				stage.requestFullscreen().catch(function () {});
			}
		}

		function closeStage() {
			stage.setAttribute('hidden', '');
			if (document.fullscreenElement && document.exitFullscreen) {
				document.exitFullscreen().catch(function () {});
			}
		}

		if (startBtn) {
			startBtn.addEventListener('click', function () {
				openStage(0);
			});
		}

		root.querySelectorAll('[data-gwt-swatch]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				openStage(parseInt(btn.getAttribute('data-gwt-swatch') || '0', 10));
			});
		});

		if (stage) {
			stage.addEventListener('click', function () {
				applyPattern(patIdx + 1);
			});
		}

		document.addEventListener('fullscreenchange', function () {
			if (!document.fullscreenElement && stage && !stage.hasAttribute('hidden')) {
				stage.setAttribute('hidden', '');
			}
		});

		// =====================================================================
		// 2. Live Refresh Rate (Hz) & Frame Pacing Canvas
		// =====================================================================
		var hzVal = document.getElementById('gwt-hz-val');
		var hzTier = document.getElementById('gwt-hz-tier');
		var hzJitter = document.getElementById('gwt-hz-jitter');
		var canvas = document.getElementById('gwt-hz-canvas');
		var ctx = canvas ? canvas.getContext('2d') : null;
		var deltas = [];
		var lastTs = 0;
		var frameCount = 0;

		var stdTiers = [30, 60, 75, 90, 100, 120, 144, 165, 180, 240, 360, 480];
		function snapTier(fps) {
			var best = stdTiers[0];
			var diff = Math.abs(fps - best);
			for (var i = 1; i < stdTiers.length; i++) {
				var d = Math.abs(fps - stdTiers[i]);
				if (d < diff) {
					diff = d;
					best = stdTiers[i];
				}
			}
			return diff <= 7 ? (best + ' Hz') : (Math.round(fps) + ' Hz');
		}

		function tickHz(ts) {
			if (lastTs > 0) {
				var dt = ts - lastTs;
				if (dt > 0.5 && dt < 120) {
					deltas.push(dt);
					if (deltas.length > 140) deltas.shift();
				}
			}
			lastTs = ts;
			frameCount++;

			var hzPane = root.querySelector('[data-gwt-tab-pane="hz"]');
			if (hzPane && !hzPane.hasAttribute('hidden') && deltas.length >= 20) {
				if (frameCount % 8 === 0) {
					var sum = 0;
					for (var i = 0; i < deltas.length; i++) sum += deltas[i];
					var avg = sum / deltas.length;
					var fps = 1000 / avg;
					var variance = 0;
					for (var j = 0; j < deltas.length; j++) {
						variance += Math.pow(deltas[j] - avg, 2);
					}
					var sd = Math.sqrt(variance / deltas.length);
					if (hzVal) hzVal.textContent = fps.toFixed(1) + ' Hz';
					if (hzTier) hzTier.textContent = snapTier(fps);
					if (hzJitter) hzJitter.textContent = '±' + sd.toFixed(2) + ' ms';
				}

				if (ctx && canvas) {
					var w = canvas.width;
					var h = canvas.height;
					var isDark = document.documentElement.classList.contains('dark');
					ctx.fillStyle = isDark ? '#0f172a' : '#ffffff';
					ctx.fillRect(0, 0, w, h);

					// Target midline
					ctx.strokeStyle = isDark ? '#1e293b' : '#e2e8f0';
					ctx.lineWidth = 1;
					ctx.beginPath();
					ctx.moveTo(0, h / 2);
					ctx.lineTo(w, h / 2);
					ctx.stroke();

					ctx.strokeStyle = '#3b82f6';
					ctx.lineWidth = 2.2;
					ctx.beginPath();
					for (var k = 0; k < deltas.length; k++) {
						var x = (k / 140) * w;
						var norm = Math.min(35, Math.max(2, deltas[k]));
						var y = h - ((norm / 35) * (h - 24)) - 12;
						if (k === 0) ctx.moveTo(x, y);
						else ctx.lineTo(x, y);
					}
					ctx.stroke();
				}
			}
			requestAnimationFrame(tickHz);
		}
		requestAnimationFrame(tickHz);

		// =====================================================================
		// 3. Interactive Keyboard Matrix & Chatter (<35ms Bounce) Detector
		// =====================================================================
		var board = document.getElementById('gwt-kb-board');
		var kbLast = document.getElementById('gwt-kb-last');
		var kbCount = document.getElementById('gwt-kb-count');
		var kbNkro = document.getElementById('gwt-kb-nkro');
		var chatterBox = document.getElementById('gwt-kb-chatter-box');
		var chatterMsg = document.getElementById('gwt-kb-chatter-msg');
		var kbReset = document.getElementById('gwt-kb-reset');

		var layout = [
			[['Escape', 'Esc', 1.1], ['F1', 'F1', 1], ['F2', 'F2', 1], ['F3', 'F3', 1], ['F4', 'F4', 1], ['F5', 'F5', 1], ['F6', 'F6', 1], ['F7', 'F7', 1], ['F8', 'F8', 1], ['F9', 'F9', 1], ['F10', 'F10', 1], ['F11', 'F11', 1], ['F12', 'F12', 1], ['Delete', 'Del', 1.1]],
			[['Backquote', '`', 1], ['Digit1', '1', 1], ['Digit2', '2', 1], ['Digit3', '3', 1], ['Digit4', '4', 1], ['Digit5', '5', 1], ['Digit6', '6', 1], ['Digit7', '7', 1], ['Digit8', '8', 1], ['Digit9', '9', 1], ['Digit0', '0', 1], ['Minus', '-', 1], ['Equal', '=', 1], ['Backspace', 'Backspace', 2]],
			[['Tab', 'Tab', 1.5], ['KeyQ', 'Q', 1], ['KeyW', 'W', 1], ['KeyE', 'E', 1], ['KeyR', 'R', 1], ['KeyT', 'T', 1], ['KeyY', 'Y', 1], ['KeyU', 'U', 1], ['KeyI', 'I', 1], ['KeyO', 'O', 1], ['KeyP', 'P', 1], ['BracketLeft', '[', 1], ['BracketRight', ']', 1], ['Backslash', '\\', 1.5]],
			[['CapsLock', 'Caps', 1.8], ['KeyA', 'A', 1], ['KeyS', 'S', 1], ['KeyD', 'D', 1], ['KeyF', 'F', 1], ['KeyG', 'G', 1], ['KeyH', 'H', 1], ['KeyJ', 'J', 1], ['KeyK', 'K', 1], ['KeyL', 'L', 1], ['Semicolon', ';', 1], ['Quote', '\'', 1], ['Enter', 'Enter', 2.2]],
			[['ShiftLeft', 'Shift', 2.3], ['KeyZ', 'Z', 1], ['KeyX', 'X', 1], ['KeyC', 'C', 1], ['KeyV', 'V', 1], ['KeyB', 'B', 1], ['KeyN', 'N', 1], ['KeyM', 'M', 1], ['Comma', ',', 1], ['Period', '.', 1], ['Slash', '/', 1], ['ShiftRight', 'Shift', 1.7], ['ArrowUp', '↑', 1]],
			[['ControlLeft', 'Ctrl', 1.3], ['MetaLeft', 'Win/Cmd', 1.3], ['AltLeft', 'Alt', 1.3], ['Space', 'Space', 5.6], ['AltRight', 'Alt', 1.2], ['ControlRight', 'Ctrl', 1.2], ['ArrowLeft', '←', 1], ['ArrowDown', '↓', 1], ['ArrowRight', '→', 1]]
		];

		var keyEls = {};
		var testedSet = {};
		var downSet = {};
		var maxNkro = 0;
		var lastUpTime = {};
		var chatteredKeys = {};

		if (board) {
			layout.forEach(function (row) {
				var rEl = document.createElement('div');
				rEl.className = 'gwt-kb-row';
				row.forEach(function (k) {
					var el = document.createElement('div');
					el.className = 'gwt-key';
					el.style.flex = String(k[2]) + ' 1 0%';
					el.textContent = k[1];
					el.setAttribute('data-code', k[0]);
					rEl.appendChild(el);
					keyEls[k[0]] = el;
				});
				board.appendChild(rEl);
			});
		}

		function updateChatterUI() {
			var list = Object.keys(chatteredKeys);
			if (!chatterMsg || !chatterBox) return;
			if (list.length === 0) {
				chatterBox.className = 'gwt-verdict gwt-verdict-ok';
				chatterMsg.textContent = WT.str('chatter_ok', 'Healthy (0 chatter events)');
			} else {
				chatterBox.className = 'gwt-verdict gwt-verdict-err';
				chatterMsg.textContent = WT.str('chatter_warn', 'Chatter detected:') + ' ' + list.join(', ');
			}
		}
		updateChatterUI();

		document.addEventListener('keydown', function (e) {
			// Fullscreen pixel stage shortcuts
			if (stage && !stage.hasAttribute('hidden')) {
				if (e.code === 'Escape') {
					closeStage();
					return;
				}
				if (e.code === 'Space' || e.code === 'ArrowRight') {
					e.preventDefault();
					applyPattern(patIdx + 1);
					return;
				}
				if (e.code === 'ArrowLeft') {
					e.preventDefault();
					applyPattern(patIdx - 1);
					return;
				}
			}

			var kbPane = root.querySelector('[data-gwt-tab-pane="kb"]');
			if (!kbPane || kbPane.hasAttribute('hidden')) return;

			e.preventDefault();
			var code = e.code || e.key;
			if (!e.repeat && lastUpTime[code]) {
				var gap = performance.now() - lastUpTime[code];
				if (gap > 1 && gap < 35) {
					chatteredKeys[code] = true;
					if (keyEls[code]) keyEls[code].classList.add('is-chatter');
					updateChatterUI();
				}
			}

			downSet[code] = true;
			testedSet[code] = true;

			var curDown = Object.keys(downSet).length;
			if (curDown > maxNkro) maxNkro = curDown;

			if (keyEls[code]) {
				keyEls[code].classList.add('is-down', 'is-tested');
			}
			if (kbLast) kbLast.textContent = code;
			if (kbCount) kbCount.textContent = String(Object.keys(testedSet).length);
			if (kbNkro) kbNkro.textContent = maxNkro + ' KRO';
		});

		document.addEventListener('keyup', function (e) {
			var kbPane = root.querySelector('[data-gwt-tab-pane="kb"]');
			if (!kbPane || kbPane.hasAttribute('hidden')) return;
			var code = e.code || e.key;
			delete downSet[code];
			lastUpTime[code] = performance.now();
			if (keyEls[code]) {
				keyEls[code].classList.remove('is-down');
			}
		});

		if (kbReset) {
			kbReset.addEventListener('click', function () {
				testedSet = {};
				downSet = {};
				maxNkro = 0;
				lastUpTime = {};
				chatteredKeys = {};
				Object.keys(keyEls).forEach(function (k) {
					keyEls[k].classList.remove('is-down', 'is-tested', 'is-chatter');
				});
				if (kbLast) kbLast.textContent = '--';
				if (kbCount) kbCount.textContent = '0';
				if (kbNkro) kbNkro.textContent = '0 KRO';
				updateChatterUI();
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
