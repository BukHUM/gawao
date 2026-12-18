/**
 * Gawao Local WebP & Media Cleaner — Admin UI & Media Library AJAX Controller
 *
 * Vanilla ES6 (zero external libraries). Handles:
 * - Instant client-side tab switching + URL query sync
 * - Quality slider live badge
 * - Chunked Bulk WebP/AVIF conversion with live terminal log & KPI updates
 * - Media Library (`upload.php`) 1-Click row conversion
 * - Chunked Smart Unused Media Deep Scanner + dynamic table rendering
 * - 1-Click Quarantine, 1-Click Restore, Permanent Delete & Empty Quarantine
 * - 1-Click Settings Migration from Converter for Media / EWWW
 */
(function () {
	'use strict';

	if (typeof window.GawaoMediaOpt === 'undefined') {
		return;
	}

	var cfg = window.GawaoMediaOpt;
	var t = cfg.i18n || {};

	function qs(sel, root) {
		return (root || document).querySelector(sel);
	}

	function qsa(sel, root) {
		return Array.prototype.slice.call((root || document).querySelectorAll(sel));
	}

	function escHtml(str) {
		var div = document.createElement('div');
		div.textContent = str == null ? '' : String(str);
		return div.innerHTML;
	}

	function formatBytes(bytes) {
		var b = Number(bytes) || 0;
		if (b <= 0) {
			return '0 B';
		}
		var units = ['B', 'KB', 'MB', 'GB'];
		var i = 0;
		while (b >= 1024 && i < units.length - 1) {
			b /= 1024;
			i++;
		}
		return (i === 0 ? b : b.toFixed(i >= 2 ? 2 : 1)) + ' ' + units[i];
	}

	function postAjax(action, data) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		if (data) {
			Object.keys(data).forEach(function (k) {
				var val = data[k];
				if (Array.isArray(val)) {
					val.forEach(function (item) {
						body.append(k + '[]', item);
					});
				} else if (val !== undefined && val !== null) {
					body.append(k, String(val));
				}
			});
		}
		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) {
			return r.json();
		});
	}

	function updateKpis(stats, qSummary) {
		if (stats) {
			var elSaved = qs('#gawao-kpi-saved');
			var elUnopt = qs('#gawao-kpi-unopt');
			var elBulkPending = qs('#gawao-bulk-pending');
			if (elSaved && stats.saved_formatted) {
				elSaved.textContent = stats.saved_formatted;
			}
			if (elUnopt && typeof stats.unoptimized_count !== 'undefined') {
				elUnopt.textContent = stats.unoptimized_count;
				elUnopt.classList.toggle('is-amber', stats.unoptimized_count > 0);
				elUnopt.classList.toggle('is-green', stats.unoptimized_count === 0);
			}
			if (elBulkPending && typeof stats.unoptimized_count !== 'undefined') {
				elBulkPending.textContent = stats.unoptimized_count;
			}
		}
		if (qSummary) {
			var elQ = qs('#gawao-kpi-quarantine');
			if (elQ) {
				elQ.innerHTML = Number(qSummary.count || 0) + ' <small>(' + escHtml(qSummary.size_formatted || '0 B') + ')</small>';
			}
			var elEmptyBtn = qs('#gawao-btn-empty-quarantine');
			if (elEmptyBtn) {
				elEmptyBtn.disabled = Number(qSummary.count || 0) === 0;
			}
		}
	}

	/* -------------------------------------------------------------------------
	 * 1. Tabs & Quality Range Badge
	 * ---------------------------------------------------------------------- */
	qsa('.gawao-mo-tab').forEach(function (tabLink) {
		tabLink.addEventListener('click', function (e) {
			var target = tabLink.getAttribute('data-tab');
			if (!target) {
				return;
			}
			e.preventDefault();
			qsa('.gawao-mo-tab').forEach(function (el) {
				el.classList.toggle('is-active', el.getAttribute('data-tab') === target);
			});
			qsa('.gawao-mo-panel').forEach(function (panel) {
				panel.classList.toggle('is-active', panel.getAttribute('data-panel') === target);
			});
			if (window.history && window.history.replaceState) {
				var url = new URL(window.location.href);
				url.searchParams.set('tab', target);
				window.history.replaceState({}, '', url.toString());
			}
		});
	});

	var qualityInput = qs('#gawao_quality');
	var qualityBadge = qs('#gawao-quality-badge');
	if (qualityInput && qualityBadge) {
		qualityInput.addEventListener('input', function () {
			qualityBadge.textContent = qualityInput.value;
		});
	}

	/* -------------------------------------------------------------------------
	 * 2. Media Library (`upload.php`) 1-Click Row Converter
	 * ---------------------------------------------------------------------- */
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.gawao-mo-row-convert');
		if (!btn) {
			return;
		}
		e.preventDefault();
		var id = btn.getAttribute('data-id');
		if (!id || btn.disabled) {
			return;
		}

		var origLabel = btn.textContent;
		btn.disabled = true;
		btn.textContent = t.converting || 'Converting…';

		postAjax('gawao_media_convert_single', { attachment_id: id })
			.then(function (json) {
				if (json && json.success && json.data && json.data.column_html) {
					var wrap = btn.closest('.gawao-mo-col-wrap');
					if (wrap) {
						wrap.outerHTML = json.data.column_html;
					}
				} else {
					btn.disabled = false;
					btn.textContent = origLabel;
					window.alert((json && json.data && json.data.message) || t.err_network || 'Error');
				}
			})
			.catch(function () {
				btn.disabled = false;
				btn.textContent = origLabel;
				window.alert(t.err_network || 'Network error');
			});
	});

	/* -------------------------------------------------------------------------
	 * 3. Bulk WebP / AVIF Existing Media Converter
	 * ---------------------------------------------------------------------- */
	var bulkStartBtn = qs('#gawao-btn-bulk-start');
	var bulkStopBtn = qs('#gawao-btn-bulk-stop');
	var bulkRunning = false;
	var bulkStopRequested = false;

	function appendLog(type, text) {
		var box = qs('#gawao-bulk-log');
		if (!box) {
			return;
		}
		var muted = qs('.gawao-mo-log-line.is-muted', box);
		if (muted && box.children.length === 1) {
			box.innerHTML = '';
		}
		var line = document.createElement('div');
		line.className = 'gawao-mo-log-line is-' + (type || 'ok');
		line.textContent = text;
		box.appendChild(line);
		box.scrollTop = box.scrollHeight;
	}

	if (bulkStartBtn) {
		bulkStartBtn.addEventListener('click', function () {
			if (bulkRunning) {
				return;
			}
			var pendingCount = Number((qs('#gawao-bulk-pending') || {}).textContent) || 0;
			if (pendingCount <= 0) {
				qs('#gawao-bulk-status-text').textContent = t.bulk_none_left || 'All optimized!';
				qs('#gawao-bulk-progress-fill').style.width = '100%';
				qs('#gawao-bulk-pct').textContent = '100%';
				appendLog('ok', t.bulk_none_left || 'All JPEG & PNG attachments are already optimized!');
				return;
			}

			bulkRunning = true;
			bulkStopRequested = false;
			bulkStartBtn.style.display = 'none';
			if (bulkStopBtn) {
				bulkStopBtn.style.display = 'inline-flex';
			}

			var initialTotal = pendingCount;
			var processed = 0;
			var convertedTotal = 0;
			var savedRunBytes = 0;

			qs('#gawao-bulk-done').textContent = '0';
			qs('#gawao-bulk-saved').textContent = '0 B';
			qs('#gawao-bulk-progress-fill').style.width = '0%';
			qs('#gawao-bulk-pct').textContent = '0%';
			qs('#gawao-bulk-status-text').textContent = t.bulk_starting || 'Starting…';

			function finishBulk(msg) {
				bulkRunning = false;
				bulkStartBtn.style.display = 'inline-flex';
				if (bulkStopBtn) {
					bulkStopBtn.style.display = 'none';
				}
				qs('#gawao-bulk-status-text').textContent = msg;
			}

			function stepBulk(afterId) {
				if (bulkStopRequested) {
					appendLog('skip', t.bulk_stopped || 'Paused.');
					finishBulk(t.bulk_stopped || 'Paused.');
					return;
				}

				postAjax('gawao_media_bulk_convert', { after_id: afterId })
					.then(function (json) {
						if (!json || !json.success || !json.data) {
							appendLog('error', (json && json.data && json.data.message) || t.err_network || 'Error');
							finishBulk(t.err_network || 'Error');
							return;
						}

						var d = json.data;
						(d.logs || []).forEach(function (entry) {
							appendLog(entry.type, entry.text);
						});

						convertedTotal += Number(d.converted || 0);
						processed += Number(d.converted || 0) + Number(d.skipped || 0);
						savedRunBytes += Number(d.saved_bytes || 0);

						qs('#gawao-bulk-done').textContent = String(convertedTotal);
						qs('#gawao-bulk-saved').textContent = formatBytes(savedRunBytes);
						updateKpis(d.stats, null);

						var pct = initialTotal > 0 ? Math.min(100, Math.round((processed / initialTotal) * 100)) : 100;
						if (d.done) {
							pct = 100;
						}
						qs('#gawao-bulk-progress-fill').style.width = pct + '%';
						qs('#gawao-bulk-pct').textContent = pct + '%';

						if (d.done) {
							appendLog('ok', t.bulk_complete || 'Bulk conversion complete!');
							finishBulk(t.bulk_complete || 'Complete!');
						} else {
							qs('#gawao-bulk-status-text').textContent = t.bulk_running || 'Converting…';
							stepBulk(d.next_after_id || 0);
						}
					})
					.catch(function () {
						appendLog('error', t.err_network || 'Network error');
						finishBulk(t.err_network || 'Network error');
					});
			}

			stepBulk(0);
		});
	}

	if (bulkStopBtn) {
		bulkStopBtn.addEventListener('click', function () {
			bulkStopRequested = true;
		});
	}

	/* -------------------------------------------------------------------------
	 * 4. Smart Unused Media Scanner & Quarantine Table Builders
	 * ---------------------------------------------------------------------- */
	function buildUnusedRowHtml(u) {
		var thumb = u.thumb_url
			? '<img src="' + escHtml(u.thumb_url) + '" alt="" class="gawao-mo-thumb" loading="lazy" />'
			: '<div class="gawao-mo-thumb-fallback"><span class="dashicons dashicons-media-default"></span></div>';
		var parentInfo = u.parent_title
			? ' <span>&middot; ' + escHtml((t.parent_label || 'Uploaded to:') + ' ' + u.parent_title) + '</span>'
			: '';
		return (
			'<tr data-id="' + Number(u.id) + '">' +
			'<td class="col-cb"><input type="checkbox" class="gawao-unused-cb" value="' + Number(u.id) + '" /></td>' +
			'<td class="col-thumb">' + thumb + '</td>' +
			'<td><div class="gawao-mo-file-title"><strong>' + escHtml(u.title) + '</strong><span class="gawao-mo-id-tag">#' + Number(u.id) + '</span></div>' +
			'<div class="gawao-mo-file-sub"><code>' + escHtml(u.filename) + '</code>' + parentInfo + '</div></td>' +
			'<td><span class="gawao-mo-dim">' + escHtml(u.dimensions) + '</span><small class="gawao-mo-mime">' + escHtml(u.mime) + '</small></td>' +
			'<td><strong>' + escHtml(u.size_formatted) + '</strong><small class="gawao-mo-mime">' + Number(u.file_count || 1) + ' ' + escHtml(t.files_label || 'files') + '</small></td>' +
			'<td>' + escHtml(u.date || '') + '</td>' +
			'<td class="col-act"><button type="button" class="button button-small gawao-mo-btn-amber gawao-act-quarantine" data-id="' + Number(u.id) + '">' + escHtml(t.quarantine_btn || 'Quarantine') + '</button></td>' +
			'</tr>'
		);
	}

	function renderQuarantineTable(items) {
		var tbody = qs('#gawao-quarantine-tbody');
		if (!tbody) {
			return;
		}
		var checkAll = qs('#gawao-quarantine-check-all');
		if (checkAll) {
			checkAll.checked = false;
		}
		if (!items || !items.length) {
			tbody.innerHTML = '<tr class="gawao-mo-empty-row"><td colspan="6">' + escHtml(t.quarantine_empty || 'Quarantine vault is clean.') + '</td></tr>';
			return;
		}
		var html = '';
		items.forEach(function (q) {
			var thumb = q.preview_data_uri
				? '<img src="' + escHtml(q.preview_data_uri) + '" alt="" class="gawao-mo-thumb" />'
				: '<div class="gawao-mo-thumb-fallback"><span class="dashicons dashicons-lock"></span></div>';
			html +=
				'<tr data-id="' + Number(q.id) + '">' +
				'<td class="col-cb"><input type="checkbox" class="gawao-quarantine-cb" value="' + Number(q.id) + '" /></td>' +
				'<td class="col-thumb">' + thumb + '</td>' +
				'<td><div class="gawao-mo-file-title"><strong>' + escHtml(q.title) + '</strong><span class="gawao-mo-id-tag">#' + Number(q.id) + '</span></div>' +
				'<div class="gawao-mo-file-sub"><code>' + escHtml(q.filename) + '</code> <span>&middot; ' + escHtml(q.mime) + '</span></div></td>' +
				'<td><strong>' + escHtml(q.size_formatted) + '</strong><small class="gawao-mo-mime">' + Number(q.file_count || 1) + ' ' + escHtml(t.files_label || 'files') + '</small></td>' +
				'<td>' + escHtml(q.quarantined_at || '') + '</td>' +
				'<td class="col-act"><div class="gawao-mo-row-btns">' +
				'<button type="button" class="button button-small gawao-mo-btn gawao-act-restore" data-id="' + Number(q.id) + '">' + escHtml(t.restore_btn || '1-Click Restore') + '</button>' +
				'<button type="button" class="button button-small gawao-mo-btn-danger gawao-act-delete-perm" data-id="' + Number(q.id) + '">' + escHtml(t.delete_perm_btn || 'Delete Permanently') + '</button>' +
				'</div></td></tr>';
		});
		tbody.innerHTML = html;
	}

	var scanStartBtn = qs('#gawao-btn-scan-start');
	var scanStopBtn = qs('#gawao-btn-scan-stop');
	var scanRunning = false;
	var scanStopRequested = false;

	if (scanStartBtn) {
		scanStartBtn.addEventListener('click', function () {
			if (scanRunning) {
				return;
			}
			scanRunning = true;
			scanStopRequested = false;
			scanStartBtn.style.display = 'none';
			if (scanStopBtn) {
				scanStopBtn.style.display = 'inline-flex';
			}

			var tbody = qs('#gawao-unused-tbody');
			var checkAll = qs('#gawao-unused-check-all');
			if (checkAll) {
				checkAll.checked = false;
			}
			if (tbody) {
				tbody.innerHTML = '';
			}

			qs('#gawao-scan-progress-fill').style.width = '0%';
			qs('#gawao-scan-pct').textContent = '0%';
			qs('#gawao-scan-status-text').textContent = t.scan_starting || 'Scanning…';

			function finishScan(msg, totalFound) {
				scanRunning = false;
				scanStartBtn.style.display = 'inline-flex';
				if (scanStopBtn) {
					scanStopBtn.style.display = 'none';
				}
				qs('#gawao-scan-status-text').textContent = msg;
				if (tbody && totalFound === 0 && tbody.children.length === 0) {
					tbody.innerHTML = '<tr class="gawao-mo-empty-row"><td colspan="7">' + escHtml(t.scan_empty || 'No unused media found.') + '</td></tr>';
				}
			}

			function stepScan(offset) {
				if (scanStopRequested) {
					finishScan(t.scan_stopped || 'Scan paused.', -1);
					return;
				}
				postAjax('gawao_media_scan_batch', { offset: offset })
					.then(function (json) {
						if (!json || !json.success || !json.data) {
							finishScan(t.err_network || 'Error', -1);
							return;
						}
						var d = json.data;
						if (tbody && Array.isArray(d.batch_unused) && d.batch_unused.length > 0) {
							var fragHtml = '';
							d.batch_unused.forEach(function (u) {
								fragHtml += buildUnusedRowHtml(u);
							});
							tbody.insertAdjacentHTML('beforeend', fragHtml);
						}

						var pct = d.total > 0 ? Math.min(100, Math.round((d.processed / d.total) * 100)) : 100;
						if (d.done) {
							pct = 100;
						}
						qs('#gawao-scan-progress-fill').style.width = pct + '%';
						qs('#gawao-scan-pct').textContent = pct + '%';

						if (d.done) {
							var doneMsg = (t.scan_complete || 'Scan complete — %1$d inspected, %2$d unused.')
								.replace('%1$d', String(d.total))
								.replace('%2$d', String(d.total_unused));
							finishScan(doneMsg, Number(d.total_unused || 0));
						} else {
							var runMsg = (t.scan_running || 'Scanned %1$d of %2$d (%3$d unused)…')
								.replace('%1$d', String(d.processed))
								.replace('%2$d', String(d.total))
								.replace('%3$d', String(d.total_unused));
							qs('#gawao-scan-status-text').textContent = runMsg;
							stepScan(d.next_offset);
						}
					})
					.catch(function () {
						finishScan(t.err_network || 'Network error', -1);
					});
			}

			stepScan(0);
		});
	}

	if (scanStopBtn) {
		scanStopBtn.addEventListener('click', function () {
			scanStopRequested = true;
		});
	}

	// Select-all checkboxes.
	var unusedCheckAll = qs('#gawao-unused-check-all');
	if (unusedCheckAll) {
		unusedCheckAll.addEventListener('change', function () {
			qsa('.gawao-unused-cb').forEach(function (cb) {
				cb.checked = unusedCheckAll.checked;
			});
		});
	}

	var quarantineCheckAll = qs('#gawao-quarantine-check-all');
	if (quarantineCheckAll) {
		quarantineCheckAll.addEventListener('change', function () {
			qsa('.gawao-quarantine-cb').forEach(function (cb) {
				cb.checked = quarantineCheckAll.checked;
			});
		});
	}

	/* -------------------------------------------------------------------------
	 * 5. Quarantine, Restore & Permanent Delete Actions
	 * ---------------------------------------------------------------------- */
	function removeUnusedRows(ids) {
		var tbody = qs('#gawao-unused-tbody');
		if (!tbody) {
			return;
		}
		(ids || []).forEach(function (id) {
			var row = qs('tr[data-id="' + Number(id) + '"]', tbody);
			if (row) {
				row.remove();
			}
		});
		if (tbody.children.length === 0) {
			tbody.innerHTML = '<tr class="gawao-mo-empty-row"><td colspan="7">' + escHtml(t.scan_empty || 'No unused media left.') + '</td></tr>';
		}
	}

	function runQuarantineIds(ids, triggerBtn) {
		if (!ids.length) {
			window.alert(t.select_items_first || 'Select items first.');
			return;
		}
		var origText = triggerBtn ? triggerBtn.textContent : '';
		if (triggerBtn) {
			triggerBtn.disabled = true;
			triggerBtn.textContent = t.quarantining || 'Moving…';
		}

		postAjax('gawao_media_quarantine', { ids: ids })
			.then(function (json) {
				if (triggerBtn) {
					triggerBtn.disabled = false;
					triggerBtn.textContent = origText;
				}
				if (json && json.success && json.data) {
					removeUnusedRows(json.data.moved_ids || []);
					renderQuarantineTable(json.data.quarantined_items || []);
					updateKpis(json.data.stats, json.data.quarantine_summary);
				} else {
					window.alert((json && json.data && json.data.message) || t.err_network || 'Error');
				}
			})
			.catch(function () {
				if (triggerBtn) {
					triggerBtn.disabled = false;
					triggerBtn.textContent = origText;
				}
				window.alert(t.err_network || 'Network error');
			});
	}

	function runRestoreIds(ids, triggerBtn) {
		if (!ids.length) {
			window.alert(t.select_items_first || 'Select items first.');
			return;
		}
		var origText = triggerBtn ? triggerBtn.textContent : '';
		if (triggerBtn) {
			triggerBtn.disabled = true;
			triggerBtn.textContent = t.restoring || 'Restoring…';
		}

		postAjax('gawao_media_restore', { ids: ids })
			.then(function (json) {
				if (triggerBtn) {
					triggerBtn.disabled = false;
					triggerBtn.textContent = origText;
				}
				if (json && json.success && json.data) {
					renderQuarantineTable(json.data.quarantined_items || []);
					updateKpis(json.data.stats, json.data.quarantine_summary);
				} else {
					window.alert((json && json.data && json.data.message) || t.err_network || 'Error');
				}
			})
			.catch(function () {
				if (triggerBtn) {
					triggerBtn.disabled = false;
					triggerBtn.textContent = origText;
				}
				window.alert(t.err_network || 'Network error');
			});
	}

	function runDeletePermanent(payload, triggerBtn) {
		var origText = triggerBtn ? triggerBtn.textContent : '';
		if (triggerBtn) {
			triggerBtn.disabled = true;
			triggerBtn.textContent = t.deleting || 'Deleting…';
		}

		postAjax('gawao_media_delete_permanent', payload)
			.then(function (json) {
				if (triggerBtn) {
					triggerBtn.disabled = false;
					triggerBtn.textContent = origText;
				}
				if (json && json.success && json.data) {
					renderQuarantineTable(json.data.quarantined_items || []);
					updateKpis(json.data.stats, json.data.quarantine_summary);
				} else {
					window.alert((json && json.data && json.data.message) || t.err_network || 'Error');
				}
			})
			.catch(function () {
				if (triggerBtn) {
					triggerBtn.disabled = false;
					triggerBtn.textContent = origText;
				}
				window.alert(t.err_network || 'Network error');
			});
	}

	// Bulk Quarantine Selected button.
	var btnQuarantineSel = qs('#gawao-btn-quarantine-selected');
	if (btnQuarantineSel) {
		btnQuarantineSel.addEventListener('click', function () {
			var ids = qsa('.gawao-unused-cb:checked').map(function (cb) {
				return cb.value;
			});
			if (!ids.length) {
				window.alert(t.select_items_first || 'Select items first.');
				return;
			}
			if (!window.confirm(t.confirm_quarantine_selected || 'Move selected items to Quarantine?')) {
				return;
			}
			runQuarantineIds(ids, btnQuarantineSel);
		});
	}

	// Bulk Restore Selected button.
	var btnRestoreSel = qs('#gawao-btn-restore-selected');
	if (btnRestoreSel) {
		btnRestoreSel.addEventListener('click', function () {
			var ids = qsa('.gawao-quarantine-cb:checked').map(function (cb) {
				return cb.value;
			});
			runRestoreIds(ids, btnRestoreSel);
		});
	}

	// Bulk Delete Selected Permanently button.
	var btnDeleteSel = qs('#gawao-btn-delete-selected');
	if (btnDeleteSel) {
		btnDeleteSel.addEventListener('click', function () {
			var ids = qsa('.gawao-quarantine-cb:checked').map(function (cb) {
				return cb.value;
			});
			if (!ids.length) {
				window.alert(t.select_items_first || 'Select items first.');
				return;
			}
			if (!window.confirm(t.confirm_delete_permanent || 'Permanently delete selected files?')) {
				return;
			}
			runDeletePermanent({ ids: ids }, btnDeleteSel);
		});
	}

	// Empty Quarantine button.
	var btnEmptyQ = qs('#gawao-btn-empty-quarantine');
	if (btnEmptyQ) {
		btnEmptyQ.addEventListener('click', function () {
			if (!window.confirm(t.confirm_empty_quarantine || 'Permanently delete ALL quarantined files?')) {
				return;
			}
			runDeletePermanent({ empty_all: 1 }, btnEmptyQ);
		});
	}

	// Delegated single-row buttons inside Cleaner & Quarantine tables + Legacy Migration.
	document.addEventListener('click', function (e) {
		var qBtn = e.target.closest('.gawao-act-quarantine');
		if (qBtn) {
			e.preventDefault();
			runQuarantineIds([qBtn.getAttribute('data-id')], qBtn);
			return;
		}

		var rBtn = e.target.closest('.gawao-act-restore');
		if (rBtn) {
			e.preventDefault();
			runRestoreIds([rBtn.getAttribute('data-id')], rBtn);
			return;
		}

		var dBtn = e.target.closest('.gawao-act-delete-perm');
		if (dBtn) {
			e.preventDefault();
			if (!window.confirm(t.confirm_delete_permanent || 'Permanently delete this file?')) {
				return;
			}
			runDeletePermanent({ ids: [dBtn.getAttribute('data-id')] }, dBtn);
			return;
		}

		var migBtn = e.target.closest('.gawao-btn-import-legacy');
		if (migBtn) {
			e.preventDefault();
			var src = migBtn.getAttribute('data-source');
			if (!src || migBtn.disabled) {
				return;
			}
			var orig = migBtn.textContent;
			migBtn.disabled = true;
			migBtn.textContent = t.importing || 'Importing…';

			postAjax('gawao_media_import_legacy', { source: src })
				.then(function (json) {
					migBtn.disabled = false;
					if (json && json.success && json.data) {
						migBtn.textContent = t.import_done || 'Imported!';
						var fb = qs('#gawao-mig-result');
						if (fb) {
							fb.style.display = 'block';
							fb.textContent = (t.import_done || 'Imported!') + ' (' + json.data.imported_summary + ')';
						}
					} else {
						migBtn.textContent = orig;
						window.alert((json && json.data && json.data.message) || t.err_network || 'Error');
					}
				})
				.catch(function () {
					migBtn.disabled = false;
					migBtn.textContent = orig;
					window.alert(t.err_network || 'Network error');
				});
		}
	});
})();
