/**
 * Tool 6: Server Config Generator (Nginx Reverse Proxy + SSL, WSL2/Docker) & 6-Language Crontab Builder
 */
(function () {
	'use strict';

	function init() {
		var root = document.getElementById('gwt-tool-server-cfg');
		if (!root) return;
		var WT = window.GawaoWT;
		var lang = (WT.cfg && WT.cfg.lang) ? WT.cfg.lang : 'en';

		// =====================================================================
		// 1. Nginx Reverse Proxy + Let's Encrypt SSL Generator
		// =====================================================================
		var ngDomain = document.getElementById('gwt-ng-domain');
		var ngPort = document.getElementById('gwt-ng-port');
		var ngUpload = document.getElementById('gwt-ng-upload');
		var ngWs = document.getElementById('gwt-ng-ws');
		var ngSec = document.getElementById('gwt-ng-sec');
		var ngOut = document.getElementById('gwt-ng-out');

		function updateNginx() {
			var dom = (ngDomain.value || 'app.example.com').trim().replace(/[^a-zA-Z0-9.-]/g, '') || 'app.example.com';
			var port = Math.min(65535, Math.max(1, parseInt(ngPort.value || '3000', 10)));
			var up = Math.max(1, parseInt(ngUpload.value || '50', 10));

			var wsLines = ngWs.checked
				? '\n        proxy_http_version 1.1;\n        proxy_set_header Upgrade $http_upgrade;\n        proxy_set_header Connection "upgrade";\n        proxy_read_timeout 3600s;'
				: '\n        proxy_http_version 1.1;';

			var secLines = ngSec.checked
				? '\n    # Hardened Security Headers\n' +
				  '    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;\n' +
				  '    add_header X-Content-Type-Options "nosniff" always;\n' +
				  '    add_header X-Frame-Options "SAMEORIGIN" always;\n' +
				  '    add_header Referrer-Policy "strict-origin-when-cross-origin" always;\n'
				: '';

			ngOut.textContent =
				'# /etc/nginx/sites-available/' + dom + '\n' +
				'server {\n' +
				'    listen 80;\n' +
				'    listen [::]:80;\n' +
				'    server_name ' + dom + ';\n\n' +
				'    server_tokens off;\n' +
				'    client_max_body_size ' + up + 'M;\n' +
				secLines + '\n' +
				'    location / {\n' +
				'        proxy_pass http://127.0.0.1:' + port + ';' + wsLines + '\n' +
				'        proxy_set_header Host $host;\n' +
				'        proxy_set_header X-Real-IP $remote_addr;\n' +
				'        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;\n' +
				'        proxy_set_header X-Forwarded-Proto $scheme;\n' +
				'    }\n' +
				'}\n\n' +
				'# Enable & issue free Let\'s Encrypt TLS 1.3 certificate on Ubuntu:\n' +
				'# sudo ln -s /etc/nginx/sites-available/' + dom + ' /etc/nginx/sites-enabled/\n' +
				'# sudo nginx -t && sudo systemctl reload nginx\n' +
				'# sudo certbot --nginx -d ' + dom;
		}

		[ngDomain, ngPort, ngUpload, ngWs, ngSec].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', updateNginx);
			el.addEventListener('change', updateNginx);
		});
		updateNginx();

		// =====================================================================
		// 2. WSL2 .wslconfig & Hardened Docker Compose Builder
		// =====================================================================
		var wslRam = document.getElementById('gwt-wsl-ram');
		var wslRamLbl = document.getElementById('gwt-wsl-ram-lbl');
		var wslCpu = document.getElementById('gwt-wsl-cpu');
		var wslOut = document.getElementById('gwt-wsl-out');
		var dcOut = document.getElementById('gwt-dc-out');

		function updateWsl() {
			var hostGb = parseInt(wslRam.value || '16', 10);
			wslRamLbl.textContent = hostGb + ' GB';
			var capMap = { 8: 4, 16: 6, 32: 12, 64: 24 };
			var capGb = capMap[hostGb] || Math.max(2, Math.floor(hostGb * 0.4));
			var cpus = Math.max(1, parseInt(wslCpu.value || '4', 10));
			var containerGb = Math.max(1, Math.floor(capGb * 0.65));

			wslOut.textContent =
				'[wsl2]\n' +
				'memory=' + capGb + 'GB\n' +
				'processors=' + cpus + '\n' +
				'swap=2GB\n' +
				'localhostForwarding=true\n\n' +
				'[experimental]\n' +
				'autoMemoryReclaim=gradual\n' +
				'sparseVhd=true';

			dcOut.textContent =
				'services:\n' +
				'  app:\n' +
				'    image: ghcr.io/open-webui/open-webui:main\n' +
				'    container_name: app-prod\n' +
				'    restart: unless-stopped\n' +
				'    ports:\n' +
				'      - "127.0.0.1:3000:8080"  # Safe: never bypasses UFW firewall\n' +
				'    mem_limit: ' + containerGb + 'g\n' +
				'    cpus: ' + cpus + '.0\n' +
				'    logging:\n' +
				'      driver: json-file\n' +
				'      options:\n' +
				'        max-size: "10m"\n' +
				'        max-file: "3"';
		}

		wslRam.addEventListener('change', updateWsl);
		wslCpu.addEventListener('input', updateWsl);
		updateWsl();

		// =====================================================================
		// 3. Crontab 6-Language Human Translator & Next 5 Execution Calculator
		// =====================================================================
		var cronExpr = document.getElementById('gwt-cron-expr');
		var cronCmd = document.getElementById('gwt-cron-cmd');
		var cronFlock = document.getElementById('gwt-cron-flock');
		var cronHuman = document.getElementById('gwt-cron-human');
		var cronLine = document.getElementById('gwt-cron-line');
		var cronNext = document.getElementById('gwt-cron-next');

		function parseField(str, min, max) {
			var allowed = {};
			var parts = str.split(',');
			for (var p = 0; p < parts.length; p++) {
				var seg = parts[p].trim();
				if (!seg) return null;
				var stepParts = seg.split('/');
				var step = stepParts.length === 2 ? parseInt(stepParts[1], 10) : 1;
				if (isNaN(step) || step <= 0 || stepParts.length > 2) return null;

				var rangeStr = stepParts[0];
				var rStart = min;
				var rEnd = max;
				if (rangeStr !== '*') {
					if (rangeStr.indexOf('-') !== -1) {
						var ab = rangeStr.split('-');
						if (ab.length !== 2) return null;
						rStart = parseInt(ab[0], 10);
						rEnd = parseInt(ab[1], 10);
					} else {
						rStart = parseInt(rangeStr, 10);
						rEnd = stepParts.length === 2 ? max : rStart;
					}
				}
				if (isNaN(rStart) || isNaN(rEnd) || rStart < min || rEnd > max || rStart > rEnd) return null;
				for (var v = rStart; v <= rEnd; v += step) {
					allowed[v === 7 && max === 7 ? 0 : v] = true;
				}
			}
			return allowed;
		}

		var dowNames = {
			th: ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'],
			en: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
			vi: ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'],
			de: ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'],
			fr: ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
			zh: ['週日', '週一', '週二', '週三', '週四', '週五', '週六']
		};

		function pad2(n) { return n < 10 ? ('0' + n) : String(n); }

		function describeCron(fields) {
			var m = fields[0], h = fields[1], dom = fields[2], mon = fields[3], dow = fields[4];
			var dNames = dowNames[lang] || dowNames.en;

			if (m === '*' && h === '*' && dom === '*' && mon === '*' && dow === '*') {
				return WT.str('cron_every_min');
			}

			var stepM = m.match(/^\*\/(\d+)$/);
			if (stepM && h === '*' && dom === '*' && mon === '*' && dow === '*') {
				var n = stepM[1];
				var mapEveryM = {
					th: 'ทำงานทุกๆ ' + n + ' นาที ตลอดทั้งวัน',
					en: 'Runs every ' + n + ' minutes, every day',
					vi: 'Chạy mỗi ' + n + ' phút một lần suốt cả ngày',
					de: 'Wird alle ' + n + ' Minuten täglich ausgeführt',
					fr: 'S’exécute toutes les ' + n + ' minutes, tous les jours',
					zh: '全天每 ' + n + ' 分鐘執行一次'
				};
				return mapEveryM[lang] || mapEveryM.en;
			}

			if (/^\d+$/.test(m) && h === '*' && dom === '*' && mon === '*' && dow === '*') {
				var mm = pad2(parseInt(m, 10));
				var mapHr = {
					th: 'ทำงานทุกชั่วโมง ที่นาทีที่ :' + mm,
					en: 'Runs every hour at minute :' + mm,
					vi: 'Chạy mỗi giờ vào phút thứ :' + mm,
					de: 'Stündlich jeweils zur Minute :' + mm,
					fr: 'Chaque heure à la minute :' + mm,
					zh: '每小時的第 ' + mm + ' 分鐘執行一次'
				};
				return mapHr[lang] || mapHr.en;
			}

			if (/^\d+$/.test(m) && /^\d+$/.test(h)) {
				var timeStr = pad2(parseInt(h, 10)) + ':' + pad2(parseInt(m, 10));
				if (dom === '*' && mon === '*' && dow === '*') {
					var mapDaily = {
						th: 'ทำงานทุกวัน เวลา ' + timeStr + ' น.',
						en: 'Runs every day at ' + timeStr,
						vi: 'Chạy hàng ngày vào lúc ' + timeStr,
						de: 'Täglich um ' + timeStr + ' Uhr',
						fr: 'Tous les jours à ' + timeStr,
						zh: '每天 ' + timeStr + ' 準時執行'
					};
					return mapDaily[lang] || mapDaily.en;
				}
				if (dom === '*' && mon === '*' && /^\d$/.test(dow)) {
					var wd = dNames[parseInt(dow, 10) % 7];
					var mapWk = {
						th: 'ทำงานทุก' + wd + ' เวลา ' + timeStr + ' น.',
						en: 'Runs every ' + wd + ' at ' + timeStr,
						vi: 'Chạy vào ' + wd + ' hàng tuần lúc ' + timeStr,
						de: 'Jeden ' + wd + ' um ' + timeStr + ' Uhr',
						fr: 'Chaque ' + wd + ' à ' + timeStr,
						zh: '每逢' + wd + ' ' + timeStr + ' 執行'
					};
					return mapWk[lang] || mapWk.en;
				}
				if (/^\d+$/.test(dom) && mon === '*' && dow === '*') {
					var mapMo = {
						th: 'ทำงานทุกวันที่ ' + dom + ' ของเดือน เวลา ' + timeStr + ' น.',
						en: 'Runs on day ' + dom + ' of every month at ' + timeStr,
						vi: 'Chạy vào ngày ' + dom + ' hàng tháng lúc ' + timeStr,
						de: 'Am ' + dom + '. jedes Monats um ' + timeStr + ' Uhr',
						fr: 'Le ' + dom + ' de chaque mois à ' + timeStr,
						zh: '每月 ' + dom + ' 日 ' + timeStr + ' 執行'
					};
					return mapMo[lang] || mapMo.en;
				}
			}

			return 'Cron: [min=' + m + ', hour=' + h + ', day=' + dom + ', month=' + mon + ', weekday=' + dow + ']';
		}

		function updateCron() {
			var raw = (cronExpr.value || '').trim().replace(/\s+/g, ' ');
			var parts = raw.split(' ');
			cronNext.innerHTML = '';

			if (parts.length !== 5) {
				cronHuman.className = 'gwt-verdict gwt-verdict-err';
				cronHuman.textContent = WT.str('cron_invalid');
				return;
			}

			var sMin = parseField(parts[0], 0, 59);
			var sHr = parseField(parts[1], 0, 23);
			var sDom = parseField(parts[2], 1, 31);
			var sMon = parseField(parts[3], 1, 12);
			var sDow = parseField(parts[4], 0, 7);

			if (!sMin || !sHr || !sDom || !sMon || !sDow) {
				cronHuman.className = 'gwt-verdict gwt-verdict-err';
				cronHuman.textContent = WT.str('cron_invalid');
				return;
			}

			cronHuman.className = 'gwt-verdict gwt-verdict-ok';
			cronHuman.textContent = '⏰ ' + describeCron(parts);

			var cmd = (cronCmd.value || '/path/to/script.sh').trim();
			var finalCmd = cronFlock.checked ? ('/usr/bin/flock -n /tmp/gawao-job.lock ' + cmd) : cmd;
			cronLine.textContent = raw + ' ' + finalCmd;

			// Compute next 5 execution timestamps
			var cur = new Date();
			cur.setSeconds(0, 0);
			cur.setMinutes(cur.getMinutes() + 1);
			var found = 0;
			var guard = 0;
			while (found < 5 && guard < 525600) {
				guard++;
				if (sMon[cur.getMonth() + 1] && sDom[cur.getDate()] && sDow[cur.getDay()] && sHr[cur.getHours()] && sMin[cur.getMinutes()]) {
					var li = document.createElement('li');
					li.textContent = cur.toLocaleString((WT.cfg && WT.cfg.locale) || 'en-US', {
						weekday: 'short', year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit'
					});
					cronNext.appendChild(li);
					found++;
				}
				cur.setMinutes(cur.getMinutes() + 1);
			}
		}

		root.querySelectorAll('[data-gwt-cron-preset]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				root.querySelectorAll('[data-gwt-cron-preset]').forEach(function (b) { b.classList.remove('is-active'); });
				btn.classList.add('is-active');
				cronExpr.value = btn.getAttribute('data-gwt-cron-preset') || '30 2 * * *';
				updateCron();
			});
		});

		[cronExpr, cronCmd, cronFlock].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', updateCron);
			el.addEventListener('change', updateCron);
		});
		updateCron();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
