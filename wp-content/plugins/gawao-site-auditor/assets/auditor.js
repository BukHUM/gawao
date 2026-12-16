(function ($) {
	'use strict';

	function showToast(msg, isErr) {
		var $t = $('#gawao-sa-toast');
		$t.removeClass('is-ok is-err').addClass('is-show ' + (isErr ? 'is-err' : 'is-ok')).text(msg);
		clearTimeout($t.data('tm'));
		$t.data('tm', setTimeout(function () { $t.removeClass('is-show'); }, isErr ? 12000 : 6000));
	}

	function setProgress(pct, text) {
		$('#gawao-sa-progress').addClass('is-show');
		$('#gawao-sa-progress-fill').css('width', pct + '%');
		$('#gawao-sa-progress-text').text(text);
	}

	// Step-by-step AJAX Full Scan (avoids PHP timeouts on shared hosting!)
	$('#gawao-sa-run-scan').on('click', function () {
		var $btn = $(this);
		$btn.prop('disabled', true);
		var steps = [
			{ step: 'performance', pct: 25, label: gawaoAuditor.i18n.step_perf },
			{ step: 'security',    pct: 50, label: gawaoAuditor.i18n.step_sec },
			{ step: 'code',        pct: 75, label: gawaoAuditor.i18n.step_code },
			{ step: 'seo',         pct: 90, label: gawaoAuditor.i18n.step_seo },
			{ step: 'finalize',    pct: 100, label: gawaoAuditor.i18n.step_save }
		];

		function nextStep(idx) {
			if (idx >= steps.length) {
				showToast(gawaoAuditor.i18n.scan_done, false);
				setTimeout(function () { window.location.reload(); }, 700);
				return;
			}
			var s = steps[idx];
			setProgress(s.pct, s.label);
			$.post(gawaoAuditor.ajaxurl, {
				action: 'gawao_auditor_scan_step',
				nonce: gawaoAuditor.nonce,
				step: s.step
			})
				.done(function (res) {
					if (res && res.success) {
						nextStep(idx + 1);
					} else {
						showToast((res && res.data && res.data.message) ? res.data.message : gawaoAuditor.i18n.err, true);
						$btn.prop('disabled', false);
					}
				})
				.fail(function () {
					showToast(gawaoAuditor.i18n.err, true);
					$btn.prop('disabled', false);
				});
		}

		nextStep(0);
	});

	// Run Google PageSpeed Insights API on demand
	$('#gawao-sa-run-psi').on('click', function () {
		var $btn = $(this);
		var orig = $btn.text();
		$btn.prop('disabled', true).text(gawaoAuditor.i18n.psi_running);
		$.post(gawaoAuditor.ajaxurl, {
			action: 'gawao_auditor_run_psi',
			nonce: gawaoAuditor.nonce
		})
			.done(function (res) {
				if (res && res.success) {
					showToast(gawaoAuditor.i18n.psi_done, false);
					setTimeout(function () { window.location.reload(); }, 800);
				} else {
					showToast((res && res.data && res.data.message) ? res.data.message : gawaoAuditor.i18n.err, true);
					$btn.prop('disabled', false).text(orig);
				}
			})
			.fail(function () {
				showToast(gawaoAuditor.i18n.err, true);
				$btn.prop('disabled', false).text(orig);
			});
	});

	// 1-Click Safe Quick Fixes (DB cleanup + Disable Autoload)
	$(document).on('click', '.gawao-sa-quick-fix', function () {
		var $btn = $(this);
		var fix = $btn.attr('data-fix') || '';
		var extra = $btn.attr('data-extra') || '';
		var confirmMsg = $btn.attr('data-confirm') || '';
		if (confirmMsg && !window.confirm(confirmMsg)) {
			return;
		}
		var orig = $btn.text();
		$btn.prop('disabled', true).text('...');
		$.post(gawaoAuditor.ajaxurl, {
			action: 'gawao_auditor_quick_fix',
			nonce: gawaoAuditor.nonce,
			fix: fix,
			extra: extra
		})
			.done(function (res) {
				if (res && res.success) {
					showToast(res.data.message, false);
					if (fix === 'disable_autoload') {
						$btn.closest('tr').fadeOut(200, function () { $(this).remove(); });
					} else {
						setTimeout(function () { window.location.reload(); }, 900);
					}
				} else {
					showToast((res && res.data && res.data.message) ? res.data.message : gawaoAuditor.i18n.err, true);
					$btn.prop('disabled', false).text(orig);
				}
			})
			.fail(function () {
				showToast(gawaoAuditor.i18n.err, true);
				$btn.prop('disabled', false).text(orig);
			});
	});

	// Copy AI-Ready Markdown Report
	$('#gawao-sa-copy-md').on('click', function () {
		var $btn = $(this);
		var md = $('#gawao-sa-md-source').val() || '';
		if (!md) return;
		var done = function () {
			var orig = $btn.text();
			$btn.text(gawaoAuditor.i18n.copied);
			setTimeout(function () { $btn.text(orig); }, 1600);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(md).then(done);
		} else {
			var ta = document.getElementById('gawao-sa-md-source');
			ta.style.display = 'block';
			ta.select();
			document.execCommand('copy');
			ta.style.display = 'none';
			done();
		}
	});

	// Download Markdown Report
	$('#gawao-sa-download-md').on('click', function () {
		var md = $('#gawao-sa-md-source').val() || '';
		if (!md) return;
		var blob = new Blob([md], { type: 'text/markdown;charset=utf-8' });
		var a = document.createElement('a');
		a.href = URL.createObjectURL(blob);
		a.download = 'gawao-site-audit-' + new Date().toISOString().slice(0, 10) + '.md';
		a.click();
	});

	// Test Telegram Alert
	$('#gawao-sa-test-tg').on('click', function () {
		var $btn = $(this);
		var $out = $('#gawao-sa-test-tg-out');
		$btn.prop('disabled', true);
		$out.text('...');
		$.post(gawaoAuditor.ajaxurl, {
			action: 'gawao_auditor_test_alert',
			nonce: gawaoAuditor.nonce,
			channel: 'telegram',
			tg_token: $.trim($('#gawao_auditor_tg_token').val() || ''),
			tg_chat: $.trim($('#gawao_auditor_tg_chat_id').val() || '')
		})
			.done(function (res) {
				$out.css('color', res.success ? '#16a34a' : '#dc2626').text(res.data && res.data.message ? res.data.message : 'Done');
			})
			.always(function () { $btn.prop('disabled', false); });
	});

	// Test Email Alert
	$('#gawao-sa-test-email').on('click', function () {
		var $btn = $(this);
		var $out = $('#gawao-sa-test-email-out');
		$btn.prop('disabled', true);
		$out.text('...');
		$.post(gawaoAuditor.ajaxurl, {
			action: 'gawao_auditor_test_alert',
			nonce: gawaoAuditor.nonce,
			channel: 'email',
			email_to: $.trim($('#gawao_auditor_email_to').val() || '')
		})
			.done(function (res) {
				$out.css('color', res.success ? '#16a34a' : '#dc2626').text(res.data && res.data.message ? res.data.message : 'Done');
			})
			.always(function () { $btn.prop('disabled', false); });
	});
})(jQuery);
