/**
 * Gawao Login Shield & 2FA — Admin Dashboard & User Profile 2FA Controller (Vanilla JS, Zero Dependencies)
 */
(function () {
	'use strict';

	var cfg = window.GawaoLoginShield || {};
	var i18n = cfg.i18n || {};

	function postAjax(action, data, callback) {
		var body = new URLSearchParams();
		body.append('action', action);
		for (var key in data) {
			if (Object.prototype.hasOwnProperty.call(data, key)) {
				body.append(key, data[key]);
			}
		}

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (json) {
				callback(null, json);
			})
			.catch(function (err) {
				callback(err || new Error(i18n.err_generic || 'Request failed'));
			});
	}

	function copyText(text, btnEl) {
		var done = function () {
			if (!btnEl) {
				return;
			}
			var labelSpan = btnEl.querySelector('span:last-child') || btnEl;
			var orig = labelSpan.textContent;
			labelSpan.textContent = i18n.copied || 'Copied!';
			setTimeout(function () {
				labelSpan.textContent = orig;
			}, 1600);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(function () {
				fallbackCopy(text, done);
			});
		} else {
			fallbackCopy(text, done);
		}
	}

	function fallbackCopy(text, onSuccess) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.select();
		try {
			document.execCommand('copy');
			if (onSuccess) {
				onSuccess();
			}
		} catch (e) {
			window.alert(i18n.copy_failed || 'Copy failed');
		}
		document.body.removeChild(ta);
	}

	function showInlineNotice(el, isOk, message) {
		if (!el) {
			return;
		}
		el.className = 'gls-inline-notice ' + (isOk ? 'is-ok' : 'is-err');
		el.textContent = message;
		el.style.display = 'block';
	}

	/* ========================================================================
	   1. Gawao Login Shield Settings Dashboard
	   ======================================================================== */
	var wrap = document.querySelector('.gls-wrap');
	if (wrap) {
		// Tab Switching.
		var tabs = wrap.querySelectorAll('.gls-tab');
		var panels = wrap.querySelectorAll('.gls-panel');
		var activeTabInput = document.getElementById('gls-active-tab-input');

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				var target = tab.getAttribute('data-tab');
				tabs.forEach(function (t) {
					var active = t.getAttribute('data-tab') === target;
					t.classList.toggle('is-active', active);
					t.setAttribute('aria-selected', active ? 'true' : 'false');
				});
				panels.forEach(function (p) {
					p.classList.toggle('is-active', p.getAttribute('data-panel') === target);
				});
				if (activeTabInput) {
					activeTabInput.value = target;
				}
				if (window.history && window.history.replaceState) {
					var url = new URL(window.location.href);
					url.searchParams.set('tab', target);
					window.history.replaceState({}, '', url.toString());
				}
			});
		});

		// Role chip active highlight.
		wrap.querySelectorAll('.gls-role-chip input[type="checkbox"]').forEach(function (cb) {
			cb.addEventListener('change', function () {
				if (cb.parentElement) {
					cb.parentElement.classList.toggle('is-checked', cb.checked);
				}
			});
		});

		// Live Custom Login Slug Preview.
		var slugInput = document.getElementById('gls-custom-slug');
		var urlPreview = document.getElementById('gls-login-url-preview');
		if (slugInput && urlPreview) {
			slugInput.addEventListener('input', function () {
				var clean = slugInput.value
					.toLowerCase()
					.replace(/[^a-z0-9-]+/g, '-')
					.replace(/-+/g, '-')
					.replace(/^-|-$/g, '');
				var displaySlug = clean || 'secret-portal';
				urlPreview.textContent = cfg.usePretty
					? cfg.homeBase + displaySlug + '/'
					: cfg.homeBase + '?' + displaySlug;
			});
		}

		// Generic Copy Buttons.
		wrap.querySelectorAll('.gls-copy-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var selector = btn.getAttribute('data-copy-target');
				var targetEl = selector ? document.querySelector(selector) : null;
				if (targetEl) {
					copyText(targetEl.textContent.trim(), btn);
				}
			});
		});

		// 1-Click "Add My Current IP" Button.
		var addIpBtn = document.getElementById('gls-add-my-ip-btn');
		var allowlistTa = document.getElementById('gls-ip-allowlist');
		var allowlistMsg = document.getElementById('gls-allowlist-msg');
		if (addIpBtn && allowlistTa) {
			addIpBtn.addEventListener('click', function () {
				var ip = addIpBtn.getAttribute('data-ip') || cfg.currentIp || '';
				if (!ip) {
					return;
				}
				var lines = allowlistTa.value.split(/\r?\n/).map(function (l) {
					return l.split('#')[0].trim();
				});
				if (lines.indexOf(ip) !== -1) {
					if (allowlistMsg) {
						allowlistMsg.textContent = i18n.ip_already_listed || 'IP already in allowlist.';
						allowlistMsg.style.display = 'block';
					}
					return;
				}
				var cur = allowlistTa.value.trim();
				allowlistTa.value = (cur ? cur + '\n' : '') + ip + ' # Admin IP';
				if (allowlistMsg) {
					allowlistMsg.textContent = i18n.ip_added || 'Added IP to allowlist.';
					allowlistMsg.style.display = 'block';
				}
			});
		}

		// 1-Click Unlock IP in Live Activity Log.
		var logFeedback = document.getElementById('gls-log-feedback');
		var kpiLockouts = document.getElementById('gls-kpi-lockouts');
		var tabLockBadge = document.getElementById('gls-tab-lock-badge');

		wrap.querySelectorAll('.gls-unlock-ip-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var ip = btn.getAttribute('data-ip');
				if (!ip) {
					return;
				}
				btn.disabled = true;
				btn.textContent = i18n.unlocking || 'Unlocking...';

				postAjax('gls_unlock_ip', { nonce: cfg.nonce, ip: ip }, function (err, res) {
					if (err || !res || !res.success) {
						btn.disabled = false;
						btn.textContent = 'Unlock IP';
						showInlineNotice(logFeedback, false, (res && res.data && res.data.message) || i18n.err_generic);
						return;
					}

					// Update all rows matching this IP.
					wrap.querySelectorAll('.gls-unlock-ip-btn[data-ip="' + ip + '"]').forEach(function (b) {
						var span = document.createElement('span');
						span.style.color = '#16a34a';
						span.style.fontWeight = '700';
						span.textContent = '✓ ' + (i18n.unlocked_ok || 'Unlocked');
						b.replaceWith(span);
					});

					if (kpiLockouts && typeof res.data.active_lockouts !== 'undefined') {
						kpiLockouts.textContent = res.data.active_lockouts;
						if (res.data.active_lockouts === 0) {
							kpiLockouts.classList.remove('is-amber');
							kpiLockouts.classList.add('is-green');
							if (tabLockBadge) {
								tabLockBadge.remove();
							}
						}
					}
					showInlineNotice(logFeedback, true, res.data.message + ' (' + ip + ')');
				});
			});
		});

		// 1-Click Clear Logs.
		var clearLogsBtn = document.getElementById('gls-clear-logs-btn');
		if (clearLogsBtn) {
			clearLogsBtn.addEventListener('click', function () {
				if (!window.confirm(i18n.confirm_clear_logs || 'Clear all security logs?')) {
					return;
				}
				clearLogsBtn.disabled = true;
				postAjax('gls_clear_logs', { nonce: cfg.nonce }, function (err, res) {
					if (err || !res || !res.success) {
						clearLogsBtn.disabled = false;
						showInlineNotice(logFeedback, false, (res && res.data && res.data.message) || i18n.err_generic);
						return;
					}
					var tbody = document.getElementById('gls-logs-tbody');
					if (tbody) {
						tbody.innerHTML = '<tr class="gls-empty-row"><td colspan="6">' + res.data.message + '</td></tr>';
					}
					var kpiBlocked = document.getElementById('gls-kpi-blocked');
					if (kpiBlocked) {
						kpiBlocked.textContent = '0';
					}
					if (kpiLockouts) {
						kpiLockouts.textContent = '0';
						kpiLockouts.classList.remove('is-amber');
						kpiLockouts.classList.add('is-green');
					}
					if (tabLockBadge) {
						tabLockBadge.remove();
					}
					showInlineNotice(logFeedback, true, res.data.message);
				});
			});
		}

		// 1-Click Send Test Telegram Alert.
		var testTgBtn = document.getElementById('gls-test-telegram-btn');
		var tgFeedback = document.getElementById('gls-tg-test-feedback');
		if (testTgBtn) {
			testTgBtn.addEventListener('click', function () {
				var tokenEl = document.getElementById('gls-tg-token');
				var chatEl = document.getElementById('gls-tg-chat');
				var origHtml = testTgBtn.innerHTML;
				testTgBtn.disabled = true;
				testTgBtn.textContent = i18n.sending_test || 'Sending...';

				postAjax(
					'gls_test_telegram',
					{
						nonce: cfg.nonce,
						bot_token: tokenEl ? tokenEl.value : '',
						chat_id: chatEl ? chatEl.value : ''
					},
					function (err, res) {
						testTgBtn.disabled = false;
						testTgBtn.innerHTML = origHtml;
						if (err || !res || !res.success) {
							showInlineNotice(tgFeedback, false, (res && res.data && res.data.message) || i18n.err_generic);
							return;
						}
						showInlineNotice(tgFeedback, true, res.data.message);
					}
				);
			});
		}

		// 1-Click Legacy Migration (WPS Hide Login + Limit Login Attempts Reloaded).
		var migrateBtn = document.getElementById('gls-migrate-btn');
		var migrateFeedback = document.getElementById('gls-migrate-feedback');
		if (migrateBtn) {
			migrateBtn.addEventListener('click', function () {
				var origHtml = migrateBtn.innerHTML;
				migrateBtn.disabled = true;
				migrateBtn.textContent = i18n.migrating || 'Importing...';

				postAjax('gls_migrate_legacy', { nonce: cfg.nonce }, function (err, res) {
					migrateBtn.innerHTML = origHtml;
					if (err || !res || !res.success) {
						migrateBtn.disabled = false;
						showInlineNotice(migrateFeedback, false, (res && res.data && res.data.message) || i18n.err_generic);
						return;
					}
					showInlineNotice(migrateFeedback, true, res.data.message);
					setTimeout(function () {
						window.location.reload();
					}, 1400);
				});
			});
		}
	}

	/* ========================================================================
	   2. Users -> Profile (`profile.php` & `user-edit.php`) 2FA Setup Card
	   ======================================================================== */
	var profCard = document.querySelector('.gls-prof-card');
	if (profCard) {
		var uid = profCard.getAttribute('data-user-id');
		var pNonce = profCard.getAttribute('data-nonce');
		var accountName = profCard.getAttribute('data-account') || 'wordpress';
		var profFeedback = document.getElementById('gls-prof-feedback');
		var backupsBox = document.getElementById('gls-prof-backups-box');
		var backupsList = document.getElementById('gls-prof-backups-list');
		var latestBackupText = '';
		var latestSiteHost = window.location.hostname || 'wordpress';

		function showProfFeedback(isOk, msg) {
			if (!profFeedback) {
				return;
			}
			profFeedback.className = 'gls-prof-feedback ' + (isOk ? 'is-ok' : 'is-err');
			profFeedback.textContent = msg;
			profFeedback.style.display = 'block';
		}

		function presentBackupCodes(codes, siteHost) {
			if (!backupsBox || !backupsList || !Array.isArray(codes)) {
				return;
			}
			latestSiteHost = siteHost || latestSiteHost;
			var formatted = [];
			for (var i = 0; i < codes.length; i += 2) {
				var left = codes[i];
				var right = codes[i + 1] ? '    ' + codes[i + 1] : '';
				formatted.push(left + right);
			}
			backupsList.textContent = formatted.join('\n');
			latestBackupText =
				'Gawao Login Shield & 2FA — Backup Recovery Codes\n' +
				'Site: ' + latestSiteHost + '\n' +
				'Account: ' + accountName + '\n' +
				'Generated: ' + new Date().toISOString() + '\n' +
				'Each 8-character code can only be used ONCE:\n\n' +
				codes.join('\n') +
				'\n';
			backupsBox.style.display = 'block';
		}

		var copySecretBtn = document.getElementById('gls-prof-copy-secret');
		if (copySecretBtn) {
			copySecretBtn.addEventListener('click', function () {
				copyText(copySecretBtn.getAttribute('data-secret') || '', copySecretBtn);
			});
		}

		var enableBtn = document.getElementById('gls-prof-enable-btn');
		var verifyInput = document.getElementById('gls-prof-verify-input');
		if (enableBtn && verifyInput) {
			enableBtn.addEventListener('click', function () {
				var code = verifyInput.value.replace(/\s+/g, '');
				if (code.length < 6) {
					verifyInput.focus();
					return;
				}
				var origText = enableBtn.textContent;
				enableBtn.disabled = true;
				enableBtn.textContent = i18n.verifying_2fa || 'Verifying...';

				postAjax('gls_2fa_enable', { user_id: uid, nonce: pNonce, code: code }, function (err, res) {
					enableBtn.disabled = false;
					enableBtn.textContent = origText;
					if (err || !res || !res.success) {
						showProfFeedback(false, (res && res.data && res.data.message) || i18n.err_generic);
						return;
					}
					var setupGrid = profCard.querySelector('.gls-prof-setup-grid');
					if (setupGrid) {
						setupGrid.style.display = 'none';
					}
					showProfFeedback(true, res.data.message);
					presentBackupCodes(res.data.backup_codes, res.data.site_host);
				});
			});

			verifyInput.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					enableBtn.click();
				}
			});
		}

		var regenBtn = document.getElementById('gls-prof-regen-btn');
		if (regenBtn) {
			regenBtn.addEventListener('click', function () {
				if (!window.confirm(i18n.confirm_regen_codes || 'Generate 10 new backup codes?')) {
					return;
				}
				var origText = regenBtn.textContent;
				regenBtn.disabled = true;
				regenBtn.textContent = i18n.regenerating_codes || 'Generating...';

				postAjax('gls_2fa_regen_backups', { user_id: uid, nonce: pNonce }, function (err, res) {
					regenBtn.disabled = false;
					regenBtn.textContent = origText;
					if (err || !res || !res.success) {
						showProfFeedback(false, (res && res.data && res.data.message) || i18n.err_generic);
						return;
					}
					showProfFeedback(true, res.data.message);
					presentBackupCodes(res.data.backup_codes, res.data.site_host);
				});
			});
		}

		var disableBtn = document.getElementById('gls-prof-disable-btn');
		if (disableBtn) {
			disableBtn.addEventListener('click', function () {
				if (!window.confirm(i18n.confirm_disable_2fa || 'Disable 2FA for this account?')) {
					return;
				}
				disableBtn.disabled = true;
				disableBtn.textContent = i18n.disabling_2fa || 'Disabling...';

				postAjax('gls_2fa_disable', { user_id: uid, nonce: pNonce }, function (err, res) {
					if (err || !res || !res.success) {
						disableBtn.disabled = false;
						showProfFeedback(false, (res && res.data && res.data.message) || i18n.err_generic);
						return;
					}
					showProfFeedback(true, res.data.message);
					setTimeout(function () {
						window.location.reload();
					}, 900);
				});
			});
		}

		var copyBackupsBtn = document.getElementById('gls-prof-copy-backups');
		if (copyBackupsBtn) {
			copyBackupsBtn.addEventListener('click', function () {
				if (latestBackupText) {
					copyText(latestBackupText, copyBackupsBtn);
				}
			});
		}

		var downloadBackupsBtn = document.getElementById('gls-prof-download-backups');
		if (downloadBackupsBtn) {
			downloadBackupsBtn.addEventListener('click', function () {
				if (!latestBackupText) {
					return;
				}
				var blob = new Blob([latestBackupText], { type: 'text/plain;charset=utf-8' });
				var url = URL.createObjectURL(blob);
				var a = document.createElement('a');
				a.href = url;
				a.download = 'gawao-2fa-backup-codes-' + latestSiteHost + '-' + accountName + '.txt';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				URL.revokeObjectURL(url);
			});
		}
	}
})();
