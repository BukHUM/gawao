(function ($) {
	'use strict';

	function t(key) {
		if (window.gawaoAudit && gawaoAudit.i18n && gawaoAudit.i18n[key]) {
			return gawaoAudit.i18n[key];
		}
		return key;
	}

	function escHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function showToast(message, isError) {
		var $t = $('#gawao-audit-toast');
		$t.removeClass('is-ok is-err').addClass('is-show ' + (isError ? 'is-err' : 'is-ok')).text(message);
		clearTimeout($t.data('timer'));
		$t.data('timer', setTimeout(function () {
			$t.removeClass('is-show');
		}, isError ? 15000 : 6000));
	}

	var currentModalPostId = 0;
	var currentModalMeta = null;
	var currentModalData = null;

	var SVG_COPY = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
	var SVG_CHECK = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';

	function copyToClipboard(text, $btn, origLabel) {
		var done = function () {
			if (!$btn || !$btn.length) return;
			var prevHtml = $btn.data('orig-html');
			if (!prevHtml) {
				prevHtml = $btn.html();
				$btn.data('orig-html', prevHtml);
			}
			$btn.addClass('is-copied').html(SVG_CHECK + '<span>' + escHtml(t('Copied!')) + '</span>');
			clearTimeout($btn.data('copy-timer'));
			$btn.data('copy-timer', setTimeout(function () {
				$btn.removeClass('is-copied').html(origLabel ? (SVG_COPY + '<span>' + escHtml(origLabel) + '</span>') : prevHtml);
			}, 1600));
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done, function () {
				fallbackCopy(text, done);
			});
		} else {
			fallbackCopy(text, done);
		}
	}

	function fallbackCopy(text, cb) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.focus();
		ta.select();
		try {
			document.execCommand('copy');
			if (cb) cb();
		} catch (e) {}
		document.body.removeChild(ta);
	}

	function getRowPostMeta(postId) {
		var $row = $('tr[data-post-id="' + postId + '"]');
		if ($row.length) {
			var raw = $row.attr('data-post-meta');
			if (raw) {
				try {
					return JSON.parse(raw);
				} catch (e) {}
			}
		}
		return null;
	}

	function buildPostInfoText(meta, fallbackId, fallbackTitle) {
		var id = (meta && meta.id) || fallbackId;
		var title = (meta && meta.title) || fallbackTitle || ('Post #' + id);
		var lang = meta && meta.lang_name ? (meta.lang_name + (meta.lang_slug ? ' (' + String(meta.lang_slug).toUpperCase() + ')' : '')) : '—';
		var cats = (meta && Array.isArray(meta.categories) && meta.categories.length) ? meta.categories.join(', ') : t('Uncategorized');
		var lines = [
			'Post ID: ' + id,
			'Title: ' + title,
			'Language: ' + lang,
			'Category: ' + cats
		];
		if (meta && meta.url) {
			lines.push('URL: ' + meta.url);
		}
		return lines.join('\n');
	}

	function buildFullReportText(postId, title, meta, data) {
		var parts = [buildPostInfoText(meta, postId, title), ''];
		if (data.action || data.priority) {
			parts.push('Verdict: ' + (data.action || '') + (data.priority ? ' (Priority: ' + String(data.priority).toUpperCase() + ')' : ''));
		}
		if (data.summary) {
			parts.push('\n## ' + t('Diagnosis & Next Step') + '\n' + data.summary);
		}
		if (Array.isArray(data.reasons) && data.reasons.length) {
			parts.push('\n## ' + t('Key Issues Found') + '\n' + data.reasons.map(function (r) { return '- ' + r; }).join('\n'));
		}
		if (Array.isArray(data.suggested_titles) && data.suggested_titles.length) {
			parts.push('\n## ' + t('Suggested High-CTR Titles') + '\n' + data.suggested_titles.map(function (x, i) { return (i + 1) + '. ' + x; }).join('\n'));
		}
		if (Array.isArray(data.content_improvements) && data.content_improvements.length) {
			parts.push('\n## ' + t('Content Improvements') + '\n' + data.content_improvements.map(function (x, i) { return (i + 1) + '. ' + x; }).join('\n'));
		}
		if (Array.isArray(data.internal_link_tips) && data.internal_link_tips.length) {
			parts.push('\n## ' + t('Internal Linking Tips') + '\n' + data.internal_link_tips.map(function (x) { return '- ' + x; }).join('\n'));
		}
		return parts.join('\n');
	}

	function renderAiModal(postId, title, data, postMeta) {
		currentModalPostId = postId;
		currentModalData = data || {};
		var pMeta = postMeta || (data && data.post_meta) || getRowPostMeta(postId) || { id: postId, title: title };
		currentModalMeta = pMeta;

		var displayTitle = (pMeta && pMeta.title) || title || ('Post #' + postId);
		$('#gawao-ai-modal-title').text(displayTitle);

		if (data && data.analyzed_at) {
			$('#gawao-ai-modal-analyzed').text('· ' + t('Analyzed:') + ' ' + data.analyzed_at);
		} else {
			$('#gawao-ai-modal-analyzed').text('');
		}

		// Render Article Metadata Strip (ID, Language, Category, Quick Copy)
		var langCode = pMeta && pMeta.lang_slug ? String(pMeta.lang_slug).toUpperCase() : '';
		var langLabel = pMeta && pMeta.lang_name ? pMeta.lang_name + (langCode ? ' (' + langCode + ')' : '') : (langCode || '—');
		var catLabel = (pMeta && Array.isArray(pMeta.categories) && pMeta.categories.length) ? pMeta.categories.join(', ') : t('Uncategorized');
		var infoText = buildPostInfoText(pMeta, postId, displayTitle);

		var metaHtml = '<div class="gawao-ai-meta-chips">';
		metaHtml += '<button type="button" class="gawao-ai-meta-chip gawao-ai-meta-chip-btn gawao-copy-trigger" data-copy="' + escHtml(String(postId)) + '" title="' + escHtml(t('Copy')) + ' ID">'
			+ '<span class="gawao-ai-meta-label">ID</span> #' + escHtml(String(postId)) + ' ' + SVG_COPY
			+ '</button>';
		metaHtml += '<span class="gawao-ai-meta-chip">'
			+ (pMeta && pMeta.flag_svg ? pMeta.flag_svg : '')
			+ '<span class="gawao-ai-meta-label">' + escHtml(t('Language')) + ':</span> ' + escHtml(langLabel)
			+ '</span>';
		metaHtml += '<span class="gawao-ai-meta-chip">'
			+ '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>'
			+ '<span class="gawao-ai-meta-label">' + escHtml(t('Category')) + ':</span> ' + escHtml(catLabel)
			+ '</span>';
		metaHtml += '</div>';

		metaHtml += '<div class="gawao-ai-meta-actions">';
		metaHtml += '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(infoText) + '" data-orig-label="' + escHtml(t('Copy Info')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy Info')) + '</span></button>';
		if (pMeta && pMeta.url) {
			metaHtml += '<a href="' + escHtml(pMeta.url) + '" target="_blank" rel="noopener" class="button button-small gawao-copy-btn">' + escHtml(t('View')) + ' &nearr;</a>';
		}
		metaHtml += '</div>';
		$('#gawao-ai-modal-meta').html(metaHtml);

		if (pMeta && pMeta.edit_url) {
			$('#gawao-ai-edit-post-btn').attr('href', pMeta.edit_url).show();
		} else {
			$('#gawao-ai-edit-post-btn').hide();
		}

		// Verdict & Diagnosis Card
		var actionLabels = {
			keep_refresh: [t('Keep & Refresh'), 'blue'],
			fix_ctr: [t('Fix Title / CTR'), 'purple'],
			boost_index: [t('Boost Index'), 'amber'],
			merge: [t('Merge Post'), 'amber'],
			noindex_or_prune: [t('Noindex / Prune'), 'red']
		};
		var verdictMeta = actionLabels[data.action] || [data.action || 'Review', 'blue'];

		var html = '<div class="gawao-ai-verdict-card tone-' + escHtml(verdictMeta[1]) + '">';
		html += '<div class="gawao-ai-verdict-top"><div class="gawao-ai-verdict-badges">';
		html += '<span class="gawao-badge gawao-badge-' + escHtml(verdictMeta[1]) + '">' + escHtml(verdictMeta[0]) + '</span>';
		if (data.priority) {
			html += '<span class="gawao-badge gawao-badge-muted">' + escHtml(t('Priority:')) + ' ' + escHtml(String(data.priority).toUpperCase()) + '</span>';
		}
		html += '</div>';
		if (data.summary) {
			html += '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(data.summary) + '" data-orig-label="' + escHtml(t('Copy')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy')) + '</span></button>';
		}
		html += '</div>';
		if (data.summary) {
			html += '<p class="gawao-ai-verdict-summary">' + escHtml(data.summary) + '</p>';
		}
		html += '</div>';

		// Key Issues Found (with Copy All)
		if (Array.isArray(data.reasons) && data.reasons.length) {
			var allIssues = data.reasons.map(function (r) { return '- ' + r; }).join('\n');
			html += '<div class="gawao-ai-section">';
			html += '<div class="gawao-ai-section-head"><h4>' + escHtml(t('Key Issues Found')) + ' <span class="gawao-ai-count-pill">' + data.reasons.length + '</span></h4>';
			html += '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(allIssues) + '" data-orig-label="' + escHtml(t('Copy All')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy All')) + '</span></button></div>';
			html += '<div class="gawao-ai-card-list">';
			data.reasons.forEach(function (r) {
				html += '<div class="gawao-ai-copy-row">'
					+ '<div class="gawao-ai-copy-row-main"><span class="gawao-ai-row-dot" aria-hidden="true"></span><span class="gawao-ai-copy-text">' + escHtml(r) + '</span></div>'
					+ '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(r) + '" data-orig-label="' + escHtml(t('Copy')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy')) + '</span></button>'
					+ '</div>';
			});
			html += '</div></div>';
		}

		// Suggested High-CTR Titles (per-item Copy)
		if (Array.isArray(data.suggested_titles) && data.suggested_titles.length) {
			var allTitles = data.suggested_titles.map(function (x, idx) { return (idx + 1) + '. ' + x; }).join('\n');
			html += '<div class="gawao-ai-section">';
			html += '<div class="gawao-ai-section-head"><h4>' + escHtml(t('Suggested High-CTR Titles')) + ' <span class="gawao-ai-count-pill">' + data.suggested_titles.length + '</span></h4>';
			html += '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(allTitles) + '" data-orig-label="' + escHtml(t('Copy All')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy All')) + '</span></button></div>';
			html += '<div class="gawao-ai-card-list">';
			data.suggested_titles.forEach(function (ttl, idx) {
				html += '<div class="gawao-ai-copy-row">'
					+ '<div class="gawao-ai-copy-row-main"><span class="gawao-ai-row-num">' + (idx + 1) + '</span><span class="gawao-ai-copy-text">' + escHtml(ttl) + '</span></div>'
					+ '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(ttl) + '" data-orig-label="' + escHtml(t('Copy')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy')) + '</span></button>'
					+ '</div>';
			});
			html += '</div></div>';
		}

		// Content Improvements (numbered cards + per-item Copy + Copy All)
		if (Array.isArray(data.content_improvements) && data.content_improvements.length) {
			var allImp = data.content_improvements.map(function (x, idx) { return (idx + 1) + '. ' + x; }).join('\n');
			html += '<div class="gawao-ai-section">';
			html += '<div class="gawao-ai-section-head"><h4>' + escHtml(t('Content Improvements')) + ' <span class="gawao-ai-count-pill">' + data.content_improvements.length + '</span></h4>';
			html += '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(allImp) + '" data-orig-label="' + escHtml(t('Copy All')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy All')) + '</span></button></div>';
			html += '<div class="gawao-ai-card-list">';
			data.content_improvements.forEach(function (c, idx) {
				html += '<div class="gawao-ai-copy-row">'
					+ '<div class="gawao-ai-copy-row-main"><span class="gawao-ai-row-num">' + (idx + 1) + '</span><span class="gawao-ai-copy-text">' + escHtml(c) + '</span></div>'
					+ '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(c) + '" data-orig-label="' + escHtml(t('Copy')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy')) + '</span></button>'
					+ '</div>';
			});
			html += '</div></div>';
		}

		// Internal Linking Tips (per-item Copy + Copy All)
		if (Array.isArray(data.internal_link_tips) && data.internal_link_tips.length) {
			var allLinks = data.internal_link_tips.map(function (x) { return '- ' + x; }).join('\n');
			html += '<div class="gawao-ai-section">';
			html += '<div class="gawao-ai-section-head"><h4>' + escHtml(t('Internal Linking Tips')) + ' <span class="gawao-ai-count-pill">' + data.internal_link_tips.length + '</span></h4>';
			html += '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(allLinks) + '" data-orig-label="' + escHtml(t('Copy All')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy All')) + '</span></button></div>';
			html += '<div class="gawao-ai-card-list">';
			data.internal_link_tips.forEach(function (l, idx) {
				html += '<div class="gawao-ai-copy-row">'
					+ '<div class="gawao-ai-copy-row-main"><span class="gawao-ai-row-num">' + (idx + 1) + '</span><span class="gawao-ai-copy-text">' + escHtml(l) + '</span></div>'
					+ '<button type="button" class="button button-small gawao-copy-btn gawao-copy-trigger" data-copy="' + escHtml(l) + '" data-orig-label="' + escHtml(t('Copy')) + '">' + SVG_COPY + '<span>' + escHtml(t('Copy')) + '</span></button>'
					+ '</div>';
			});
			html += '</div></div>';
		}

		$('#gawao-ai-modal-body').html(html).scrollTop(0);
		$('#gawao-ai-modal').removeAttr('hidden');
	}

	function closeAiModal() {
		$('#gawao-ai-modal').attr('hidden', 'hidden');
	}

	$(document).on('click', '.gawao-ai-modal-close, .gawao-ai-modal-backdrop', closeAiModal);
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape') closeAiModal();
	});

	// Unified Copy button handler (ID, Info, Diagnosis, Issues, Titles, Improvements, Internal Links)
	$(document).on('click', '.gawao-copy-trigger, .gawao-copy-title', function () {
		var $btn = $(this);
		var txt = $btn.attr('data-copy') || '';
		var origLabel = $btn.attr('data-orig-label') || '';
		copyToClipboard(txt, $btn, origLabel);
	});

	// Copy Full Markdown Report button in footer
	$('#gawao-ai-copy-full-btn').on('click', function () {
		if (!currentModalData) return;
		var txt = buildFullReportText(currentModalPostId, $('#gawao-ai-modal-title').text(), currentModalMeta, currentModalData);
		copyToClipboard(txt, $(this), t('Copy Full Report'));
	});

	// Copy server cron command
	$('#gawao-copy-cron-cmd').on('click', function () {
		var $btn = $(this);
		var txt = $('#gawao-cron-cmd-text').text() || '';
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(txt).then(function () {
				$btn.text(t('Copied!'));
				setTimeout(function () { $btn.text(t('Copy')); }, 1500);
			});
		}
	});

	// Open cached AI advice
	$(document).on('click', '.gawao-ai-view-btn', function () {
		var postId = $(this).data('post-id');
		var title = $(this).data('post-title');
		var raw = $(this).attr('data-ai');
		try {
			var parsed = JSON.parse(raw);
			renderAiModal(postId, title, parsed);
		} catch (e) {}
	});

	// Test GSC connection (works both before and after Save Settings)
	$('#gawao-btn-test-gsc').on('click', function () {
		var $btn = $(this);
		var $out = $('#gawao-test-gsc-result');
		$btn.prop('disabled', true);
		$out.removeClass('is-ok is-err').text(t('Testing...'));
		$.post(gawaoAudit.ajaxurl, {
			action: 'gawao_audit_test_gsc',
			nonce: gawaoAudit.nonce,
			property: $.trim($('#gawao_audit_gsc_property').val() || ''),
			sa_json: $.trim($('#gawao_audit_gsc_sa_json').val() || '')
		})
			.done(function (res) {
				$out.addClass(res.success ? 'is-ok' : 'is-err').text(res.data && res.data.message ? res.data.message : 'Done');
				if (res.success && res.data && res.data.detected_property) {
					$('#gawao_audit_gsc_property').val(res.data.detected_property);
				}
			})
			.fail(function () {
				$out.addClass('is-err').text(t('Request failed.'));
			})
			.always(function () { $btn.prop('disabled', false); });
	});

	// Test Gemini API & dynamically populate Model dropdown after connecting
	$('#gawao-btn-test-gemini').on('click', function () {
		var $btn = $(this);
		var $out = $('#gawao-test-gemini-result');
		var $sel = $('#gawao_audit_gemini_model');
		var $help = $('#gawao-gemini-model-help');
		$btn.prop('disabled', true);
		$out.removeClass('is-ok is-err').text(t('Testing & loading models...'));
		$.post(gawaoAudit.ajaxurl, {
			action: 'gawao_audit_test_gemini',
			nonce: gawaoAudit.nonce,
			api_key: $.trim($('#gawao_audit_gemini_api_key').val() || ''),
			model: $sel.prop('disabled') ? '' : ($sel.val() || '')
		})
			.done(function (res) {
				$out.addClass(res.success ? 'is-ok' : 'is-err').text(res.data && res.data.message ? res.data.message : 'Done');
				if (res.success && res.data && Array.isArray(res.data.models) && res.data.models.length) {
					var selected = res.data.selected_model || res.data.models[0].id;
					$sel.empty();
					res.data.models.forEach(function (m) {
						$('<option></option>').val(m.id).text(m.label || m.id).appendTo($sel);
					});
					$sel.val(selected).prop('disabled', false);
					$help.text(t('Loaded %d models from API. Select a model and click Save Settings.').replace('%d', res.data.models.length));
				}
			})
			.fail(function () {
				$out.addClass('is-err').text(t('Request failed.'));
			})
			.always(function () { $btn.prop('disabled', false); });
	});

	// Check wp-cron.php reachability
	$('#gawao-btn-test-cron').on('click', function () {
		var $btn = $(this);
		var $out = $('#gawao-test-cron-result');
		$btn.prop('disabled', true);
		$out.removeClass('is-ok is-err').text(t('Checking wp-cron.php...'));
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_test_cron', nonce: gawaoAudit.nonce })
			.done(function (res) {
				$out.addClass(res.success ? 'is-ok' : 'is-err').text(res.data && res.data.message ? res.data.message : 'Done');
			})
			.fail(function () {
				$out.addClass('is-err').text(t('Request failed.'));
			})
			.always(function () { $btn.prop('disabled', false); });
	});

	// Run Auto-Batch Now (Settings diagnostic)
	$('#gawao-btn-run-auto-now').on('click', function () {
		var $btn = $(this);
		var $out = $('#gawao-test-cron-result');
		$btn.prop('disabled', true);
		$out.removeClass('is-ok is-err').text(t('Running auto-batch...'));
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_run_auto_now', nonce: gawaoAudit.nonce })
			.done(function (res) {
				$out.addClass(res.success ? 'is-ok' : 'is-err').text(res.data && res.data.message ? res.data.message : 'Done');
			})
			.fail(function () {
				$out.addClass('is-err').text(t('Request failed.'));
			})
			.always(function () { $btn.prop('disabled', false); });
	});

	// Sync 28d Traffic (GSC Analytics)
	$('#gawao-btn-sync-analytics').on('click', function () {
		var $btn = $(this);
		var origHtml = $btn.html();
		$btn.prop('disabled', true).text(t('Syncing 28d Traffic...'));
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_sync_analytics', nonce: gawaoAudit.nonce })
			.done(function (res) {
				if (res.success) {
					showToast('Synced ' + res.data.total_posts + ' (' + res.data.matched_posts + ' with traffic). ' + t('Reloading...'), false);
					setTimeout(function () { window.location.reload(); }, 900);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Request failed.'), true);
					$btn.prop('disabled', false).html(origHtml);
				}
			})
			.fail(function () {
				showToast(t('Network error while syncing GSC Analytics.'), true);
				$btn.prop('disabled', false).html(origHtml);
			});
	});

	// Inspect Batch (15 URLs)
	$('#gawao-btn-inspect-batch').on('click', function () {
		var $btn = $(this);
		var origHtml = $btn.html();
		$btn.prop('disabled', true).text(t('Inspecting 15 URLs...'));
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_inspect_batch', nonce: gawaoAudit.nonce })
			.done(function (res) {
				if (res.success) {
					$('#gawao-quota-used').text(res.data.quota_used);
					var hasErr = res.data.errors && res.data.errors.length > 0;
					var msg = 'Inspected ' + res.data.inspected + ' URLs.';
					if (hasErr) {
						msg += ' Errors: ' + res.data.errors.slice(0, 2).join('; ');
					}
					if (res.data.inspected > 0) {
						showToast(msg + ' ' + t('Reloading...'), false);
						setTimeout(function () { window.location.reload(); }, 1000);
					} else {
						showToast(msg, true);
						$btn.prop('disabled', false).html(origHtml);
					}
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Batch inspection failed.'), true);
					$btn.prop('disabled', false).html(origHtml);
				}
			})
			.fail(function () {
				showToast(t('Request timed out or failed.'), true);
				$btn.prop('disabled', false).html(origHtml);
			});
	});

	// Inspect Single Post (icon button)
	$(document).on('click', '.gawao-act-inspect', function () {
		var $btn = $(this);
		var postId = $btn.data('post-id');
		var $row = $btn.closest('tr');
		$btn.prop('disabled', true).addClass('is-busy');
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_inspect_one', nonce: gawaoAudit.nonce, post_id: postId })
			.done(function (res) {
				if (res.success) {
					$('#gawao-quota-used').text(res.data.quota_used);
					var $idxCol = $row.find('.gawao-col-index');
					var prevSubmittedHtml = $idxCol.find('.gawao-submitted-tag').prop('outerHTML') || '';
					var colHtml = res.data.badge_html;
					if (res.data.coverage_state) {
						colHtml += '<div class="gawao-coverage-text">' + escHtml(res.data.coverage_state) + '</div>';
					}
					if (res.data.checked_display) {
						colHtml += '<div class="gawao-small-time">' + escHtml(t('Checked:')) + ' ' + escHtml(res.data.checked_display) + '</div>';
					}
					if (res.data.submitted_display) {
						colHtml += '<div class="gawao-submitted-tag">' + escHtml(t('Submitted:')) + ' ' + escHtml(res.data.submitted_display) + '</div>';
					} else if (prevSubmittedHtml) {
						colHtml += prevSubmittedHtml;
					}
					$idxCol.html(colHtml);
					if (res.data.index_verdict === 'PASS') {
						$row.find('.gawao-act-submit').remove();
					}
					showToast('#' + postId + ': ' + res.data.index_verdict + (res.data.coverage_state ? ' (' + res.data.coverage_state + ')' : ''), false);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Inspect failed.'), true);
				}
			})
			.fail(function () { showToast(t('Inspect request failed.'), true); })
			.always(function () { $btn.prop('disabled', false).removeClass('is-busy'); });
	});

	// Submit Single Post to Google Indexing API (icon button)
	$(document).on('click', '.gawao-act-submit', function () {
		var $btn = $(this);
		var postId = $btn.data('post-id');
		var $row = $btn.closest('tr');
		$btn.prop('disabled', true).addClass('is-busy');
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_submit_index', nonce: gawaoAudit.nonce, post_id: postId })
			.done(function (res) {
				if (res.success) {
					if (res.data.submit_quota_used != null) {
						$('#gawao-submit-quota-used').text(res.data.submit_quota_used);
					}
					var $col = $row.find('.gawao-col-index');
					$col.find('.gawao-submitted-tag').remove();
					$col.append('<div class="gawao-submitted-tag">' + escHtml(t('Submitted:')) + ' ' + escHtml(res.data.submitted_display || 'now') + '</div>');
					showToast('#' + postId + ' — ' + t('Submitted to Google Indexing API!'), false);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Submit failed.'), true);
				}
			})
			.fail(function () { showToast(t('Submit request failed.'), true); })
			.always(function () { $btn.prop('disabled', false).removeClass('is-busy'); });
	});

	// Submit Eligible Unindexed Batch to Google Indexing API
	$('#gawao-btn-submit-batch').on('click', function () {
		var $btn = $(this);
		var orig = $btn.text();
		$btn.prop('disabled', true).text(t('Submitting...'));
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_submit_batch', nonce: gawaoAudit.nonce })
			.done(function (res) {
				if (res.success) {
					if (res.data.submit_quota_used != null) {
						$('#gawao-submit-quota-used').text(res.data.submit_quota_used);
					}
					var hasErr = res.data.errors && res.data.errors.length > 0;
					var msg = 'Submitted ' + res.data.submitted + ' URLs.';
					if (hasErr) {
						msg += ' Errors: ' + res.data.errors.slice(0, 2).join('; ');
					}
					if (res.data.submitted > 0) {
						showToast(msg + ' ' + t('Reloading...'), false);
						setTimeout(function () { window.location.reload(); }, 1000);
					} else {
						showToast(hasErr ? msg : t('No eligible unindexed posts to submit (check cooldown / noindex / daily cap).'), hasErr);
						$btn.prop('disabled', false).text(orig);
					}
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Batch submit failed.'), true);
					$btn.prop('disabled', false).text(orig);
				}
			})
			.fail(function () {
				showToast(t('Batch submit request failed.'), true);
				$btn.prop('disabled', false).text(orig);
			});
	});

	// Run Gemini AI Analysis (supports both icon button and modal text button)
	function runAiAnalysis(postId, title, $btn) {
		var isIcon = $btn.hasClass('gawao-icon-btn');
		var orig = $btn.text();
		$btn.prop('disabled', true).addClass('is-busy');
		if (!isIcon) {
			$btn.text(t('Testing...'));
		}
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_ai_analyze', nonce: gawaoAudit.nonce, post_id: postId })
			.done(function (res) {
				if (res.success) {
					var $row = $('tr[data-post-id="' + postId + '"]');
					if ($row.length) {
						var jsonStr = JSON.stringify(res.data);
						$row.find('.gawao-col-ai').html(
							'<button type="button" class="gawao-ai-view-btn" data-post-id="' + escHtml(postId) + '" data-post-title="' + escHtml(title) + '" data-ai="' + escHtml(jsonStr) + '">' + res.data.action_badge_html + '</button>'
						);
					}
					renderAiModal(postId, title, res.data, res.data.post_meta);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('AI analysis failed.'), true);
				}
			})
			.fail(function () { showToast(t('AI request failed.'), true); })
			.always(function () {
				$btn.prop('disabled', false).removeClass('is-busy');
				if (!isIcon) {
					$btn.text(orig);
				}
			});
	}

	$(document).on('click', '.gawao-act-ai', function () {
		runAiAnalysis($(this).data('post-id'), $(this).data('post-title'), $(this));
	});

	$('#gawao-ai-reanalyze-btn').on('click', function () {
		if (currentModalPostId) {
			runAiAnalysis(currentModalPostId, $('#gawao-ai-modal-title').text(), $(this));
		}
	});

	// Toggle Noindex / Index (icon button)
	$(document).on('click', '.gawao-act-noindex', function () {
		var $btn = $(this);
		var postId = $btn.data('post-id');
		var mode = $btn.attr('data-mode');
		$btn.prop('disabled', true).addClass('is-busy');
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_post_action', nonce: gawaoAudit.nonce, post_id: postId, post_action: mode })
			.done(function (res) {
				if (res.success) {
					var isNoindex = !!res.data.noindex;
					var tip = isNoindex ? t('Restore to index (Rank Math)') : t('Set to noindex (Rank Math)');
					$btn.attr('data-mode', isNoindex ? 'index' : 'noindex')
						.attr('title', tip)
						.attr('data-tip', tip)
						.attr('aria-label', tip)
						.toggleClass('is-active', isNoindex);
					if (res.data.icon) {
						$btn.html(res.data.icon);
					}
					var $row = $btn.closest('tr');
					var $meta = $row.find('.gawao-post-meta');
					$meta.find('.gawao-noindex-pill').remove();
					if (isNoindex) {
						$meta.append(' <span class="gawao-badge gawao-badge-muted gawao-noindex-pill">noindex</span>');
					}
					$row.find('.gawao-act-submit').prop('disabled', isNoindex);
					showToast(res.data.message, false);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Action failed.'), true);
				}
			})
			.always(function () { $btn.prop('disabled', false).removeClass('is-busy'); });
	});

	// Move to Draft (icon button)
	$(document).on('click', '.gawao-act-draft', function () {
		if (!window.confirm(t('Move this post to Draft? It will no longer be publicly accessible.'))) {
			return;
		}
		var $btn = $(this);
		var postId = $btn.data('post-id');
		$btn.prop('disabled', true).addClass('is-busy');
		$.post(gawaoAudit.ajaxurl, { action: 'gawao_audit_post_action', nonce: gawaoAudit.nonce, post_id: postId, post_action: 'draft' })
			.done(function (res) {
				if (res.success) {
					$btn.closest('tr').fadeOut(250, function () { $(this).remove(); syncBulkBar(); });
					showToast(res.data.message, false);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Action failed.'), true);
					$btn.prop('disabled', false).removeClass('is-busy');
				}
			})
			.fail(function () { $btn.prop('disabled', false).removeClass('is-busy'); });
	});

	// Bulk Selection & Bulk Actions (Draft / Trash / Permanent Delete)
	var lastCheckedBox = null;

	function getSelectedPostIds() {
		var ids = [];
		$('.gawao-row-check:checked').each(function () {
			var v = parseInt($(this).val(), 10);
			if (v > 0) ids.push(v);
		});
		return ids;
	}

	function syncBulkBar() {
		var $allBoxes = $('.gawao-row-check');
		var $checked = $('.gawao-row-check:checked');
		var count = $checked.length;
		var total = $allBoxes.length;

		$allBoxes.each(function () {
			$(this).closest('tr').toggleClass('is-selected', this.checked);
		});

		var $selectAll = $('#gawao-select-all');
		if ($selectAll.length) {
			$selectAll.prop('checked', total > 0 && count === total);
			$selectAll.prop('indeterminate', count > 0 && count < total);
		}

		var $bar = $('#gawao-bulk-bar');
		if (count > 0) {
			$('#gawao-bulk-count').text(count);
			$bar.removeAttr('hidden');
		} else {
			$bar.attr('hidden', 'hidden');
			$('#gawao-bulk-action').val('');
		}
		syncBulkApplyBtn();
	}

	function syncBulkApplyBtn() {
		var act = $('#gawao-bulk-action').val() || '';
		var count = $('.gawao-row-check:checked').length;
		var $apply = $('#gawao-bulk-apply');
		$apply.prop('disabled', count === 0 || !act);
		$apply.toggleClass('is-danger', act === 'trash' || act === 'delete');
	}

	$('#gawao-select-all').on('change', function () {
		var checked = this.checked;
		$('.gawao-row-check').prop('checked', checked);
		lastCheckedBox = null;
		syncBulkBar();
	});

	$(document).on('click', '.gawao-row-check', function (e) {
		var $boxes = $('.gawao-row-check');
		if (e.shiftKey && lastCheckedBox && lastCheckedBox !== this) {
			var start = $boxes.index(this);
			var end = $boxes.index(lastCheckedBox);
			if (start > -1 && end > -1) {
				$boxes.slice(Math.min(start, end), Math.max(start, end) + 1).prop('checked', this.checked);
			}
		}
		lastCheckedBox = this;
		syncBulkBar();
	});

	$('#gawao-bulk-clear').on('click', function () {
		$('.gawao-row-check, #gawao-select-all').prop('checked', false);
		lastCheckedBox = null;
		syncBulkBar();
	});

	$('#gawao-bulk-action').on('change', syncBulkApplyBtn);

	$('#gawao-bulk-apply').on('click', function () {
		var ids = getSelectedPostIds();
		var act = $('#gawao-bulk-action').val() || '';
		if (!ids.length || !act) return;

		var confirmTpl = '';
		if (act === 'submit') {
			confirmTpl = t('Submit %d selected post(s) to Google Indexing API? (Already indexed or noindex posts will be skipped.)');
		} else if (act === 'draft') {
			confirmTpl = t('Move %d selected post(s) to Draft? They will no longer be publicly accessible.');
		} else if (act === 'trash') {
			confirmTpl = t('Move %d selected post(s) to Trash? You can still restore them from WordPress Trash.');
		} else if (act === 'delete') {
			confirmTpl = t('PERMANENTLY DELETE %d selected post(s)? This cannot be undone!');
		}

		if (confirmTpl && !window.confirm(confirmTpl.replace('%d', ids.length))) {
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true).text(act === 'submit' ? t('Submitting...') : t('Applying...'));
		$('#gawao-bulk-action, .gawao-row-check, #gawao-select-all').prop('disabled', true);

		$.post(gawaoAudit.ajaxurl, {
			action: 'gawao_audit_bulk_action',
			nonce: gawaoAudit.nonce,
			bulk_action: act,
			post_ids: ids
		})
			.done(function (res) {
				if (res.data && res.data.submit_quota_used != null) {
					$('#gawao-submit-quota-used').text(res.data.submit_quota_used);
				}
				if (res.success) {
					if (res.data && res.data.keep_rows) {
						var subMap = res.data.submitted_map || {};
						Object.keys(subMap).forEach(function (pid) {
							var $r = $('tr[data-post-id="' + pid + '"]');
							if ($r.length) {
								var $col = $r.find('.gawao-col-index');
								$col.find('.gawao-submitted-tag').remove();
								$col.append('<div class="gawao-submitted-tag">' + escHtml(t('Submitted:')) + ' ' + escHtml(subMap[pid]) + '</div>');
							}
						});
						$('.gawao-row-check, #gawao-select-all').prop('checked', false);
						lastCheckedBox = null;
					} else {
						var doneIds = (res.data && Array.isArray(res.data.post_ids)) ? res.data.post_ids : ids;
						doneIds.forEach(function (pid) {
							$('tr[data-post-id="' + pid + '"]').fadeOut(220, function () {
								$(this).remove();
								syncBulkBar();
							});
						});
					}
					showToast(res.data && res.data.message ? res.data.message : 'Done.', false);
				} else {
					showToast(res.data && res.data.message ? res.data.message : t('Action failed.'), true);
				}
			})
			.fail(function () {
				showToast(t('Request failed.'), true);
			})
			.always(function () {
				$btn.text(t('Apply'));
				$('#gawao-bulk-action, .gawao-row-check, #gawao-select-all').prop('disabled', false);
				syncBulkBar();
			});
	});
})(jQuery);
