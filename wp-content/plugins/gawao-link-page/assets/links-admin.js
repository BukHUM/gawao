/**
 * Gawao Link Page v1.0.0 — Admin Dashboard, Auto-Fetcher, Media Picker & Shortcode Builder (Vanilla JS)
 */
(function () {
	'use strict';

	function cfg() {
		return window.GawaoLinksAdmin || { ajaxUrl: '', nonce: '', i18n: {} };
	}

	function showToast(msg, isError) {
		var box = document.getElementById('glp-global-notice');
		if (!box) {
			return;
		}
		box.textContent = msg;
		box.classList.toggle('is-error', !!isError);
		box.hidden = false;
		clearTimeout(box._hideTimer);
		box._hideTimer = setTimeout(function () {
			box.hidden = true;
		}, 4500);
	}

	function postAjax(action, fields) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', cfg().nonce || '');
		if (fields) {
			Object.keys(fields).forEach(function (k) {
				fd.append(k, fields[k]);
			});
		}
		return window.fetch(cfg().ajaxUrl, {
			method: 'POST',
			body: fd,
			credentials: 'same-origin'
		}).then(function (res) {
			return res.json();
		});
	}

	function initTabs() {
		var tabBtns = document.querySelectorAll('[data-glp-tab]');
		var panels = document.querySelectorAll('[data-glp-panel]');
		if (!tabBtns.length) {
			return;
		}

		for (var i = 0; i < tabBtns.length; i++) {
			tabBtns[i].addEventListener('click', function (evt) {
				var target = evt.currentTarget.getAttribute('data-glp-tab');
				for (var b = 0; b < tabBtns.length; b++) {
					tabBtns[b].classList.toggle('is-active', tabBtns[b].getAttribute('data-glp-tab') === target);
				}
				for (var p = 0; p < panels.length; p++) {
					panels[p].classList.toggle('is-active', panels[p].getAttribute('data-glp-panel') === target);
				}
				if (window.history && window.history.replaceState) {
					var url = new URL(window.location.href);
					url.searchParams.set('tab', target);
					window.history.replaceState({}, '', url.toString());
				}
			});
		}
	}

	function copyText(text, btn) {
		if (!text) {
			return;
		}
		var done = function () {
			if (!btn) {
				return;
			}
			var orig = btn.innerHTML;
			btn.textContent = (cfg().i18n && cfg().i18n.copied) || 'Copied!';
			setTimeout(function () {
				btn.innerHTML = orig;
			}, 1400);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(function () {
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
		ta.select();
		try {
			document.execCommand('copy');
		} catch (e) {}
		document.body.removeChild(ta);
		if (cb) {
			cb();
		}
	}

	function initCopyButtons() {
		document.addEventListener('click', function (evt) {
			var btn = evt.target && evt.target.closest ? evt.target.closest('.glp-copy-btn') : null;
			if (!btn) {
				return;
			}
			evt.preventDefault();
			copyText(btn.getAttribute('data-copy') || '', btn);
		});
	}

	function initMediaPickers() {
		var btns = document.querySelectorAll('.glp-media-pick-btn');
		for (var i = 0; i < btns.length; i++) {
			btns[i].addEventListener('click', function (evt) {
				evt.preventDefault();
				if (typeof window.wp === 'undefined' || !window.wp.media) {
					return;
				}
				var trigger = evt.currentTarget;
				var inputSel = trigger.getAttribute('data-target');
				var prevSel = trigger.getAttribute('data-preview');
				var frame = window.wp.media({
					title: 'Select Image',
					button: { text: 'Use Image' },
					multiple: false
				});
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (!attachment || !attachment.url) {
						return;
					}
					var input = inputSel ? document.querySelector(inputSel) : null;
					if (input) {
						input.value = attachment.url;
					}
					var prev = prevSel ? document.querySelector(prevSel) : null;
					if (prev) {
						prev.src = attachment.url;
						prev.style.display = 'block';
						var empty = document.getElementById('glp-preview-empty');
						if (empty) {
							empty.style.display = 'none';
						}
					}
				});
				frame.open();
			});
		}
	}

	function initMetaAutoFetcher() {
		var btn = document.getElementById('glp-fetch-meta-btn');
		if (!btn) {
			return;
		}

		btn.addEventListener('click', function () {
			var urlInput = document.getElementById('gawao_link_url');
			var shotInput = document.getElementById('gawao_link_screenshot_target');
			var statusBox = document.getElementById('glp-fetch-status');
			var rawUrl = urlInput ? urlInput.value.trim() : '';

			if (!rawUrl) {
				if (statusBox) {
					statusBox.textContent = (cfg().i18n && cfg().i18n.enterUrl) || 'Please enter a URL first.';
					statusBox.classList.add('is-error');
				}
				return;
			}

			var origHtml = btn.innerHTML;
			btn.disabled = true;
			btn.textContent = (cfg().i18n && cfg().i18n.working) || 'Working...';
			if (statusBox) {
				statusBox.textContent = (cfg().i18n && cfg().i18n.working) || 'Working...';
				statusBox.classList.remove('is-error');
			}

			postAjax('gawao_link_fetch_meta', {
				url: rawUrl,
				screenshot_target: shotInput ? shotInput.value.trim() : '',
				post_id: btn.getAttribute('data-post-id') || '0'
			})
				.then(function (json) {
					btn.disabled = false;
					btn.innerHTML = origHtml;

					if (!json || !json.success || !json.data) {
						var err = (json && json.data && json.data.message) || 'Failed to fetch URL.';
						if (statusBox) {
							statusBox.textContent = err;
							statusBox.classList.add('is-error');
						}
						return;
					}

					var d = json.data;
					if (urlInput && d.url) {
						urlInput.value = d.url;
					}

					var wpTitle = document.getElementById('title');
					if (wpTitle && !wpTitle.value.trim() && d.title) {
						wpTitle.value = d.title;
						var promptEl = document.getElementById('title-prompt-text');
						if (promptEl) {
							promptEl.classList.add('screen-reader-text');
						}
					}

					var descEl = document.getElementById('gawao_link_desc');
					if (descEl && !descEl.value.trim() && d.description) {
						descEl.value = d.description;
					}

					var slugEl = document.getElementById('gawao_link_slug');
					if (slugEl && !slugEl.value.trim() && d.suggested_slug) {
						slugEl.value = d.suggested_slug;
					}

					if (d.image) {
						var imgInput = document.getElementById('gawao_link_image');
						if (imgInput) {
							imgInput.value = d.image;
						}
						var prevImg = document.getElementById('glp-preview-img');
						if (prevImg) {
							prevImg.src = d.image;
							prevImg.style.display = 'block';
						}
						var empty = document.getElementById('glp-preview-empty');
						if (empty) {
							empty.style.display = 'none';
						}
					}

					if (d.favicon) {
						var favInput = document.getElementById('gawao_link_favicon');
						if (favInput) {
							favInput.value = d.favicon;
						}
						var favPrev = document.getElementById('glp-favicon-preview');
						if (favPrev) {
							favPrev.src = d.favicon;
							favPrev.style.display = 'inline-block';
						}
					}

					if (statusBox) {
						statusBox.classList.remove('is-error');
						statusBox.textContent = ((cfg().i18n && cfg().i18n.fetchSuccess) || 'Fetched!') +
							(d.http_code ? ' (HTTP ' + d.http_code + ')' : '');
					}
				})
				.catch(function (err) {
					btn.disabled = false;
					btn.innerHTML = origHtml;
					if (statusBox) {
						statusBox.textContent = err && err.message ? err.message : 'Request error.';
						statusBox.classList.add('is-error');
					}
				});
		});
	}

	function initHealthCheckButton() {
		var btn = document.getElementById('glp-run-health-btn');
		if (!btn) {
			return;
		}

		btn.addEventListener('click', function () {
			var orig = btn.innerHTML;
			btn.disabled = true;
			btn.textContent = (cfg().i18n && cfg().i18n.working) || 'Checking...';

			postAjax('gawao_link_check_health', {})
				.then(function (json) {
					btn.disabled = false;
					btn.innerHTML = orig;

					if (!json || !json.success || !json.data) {
						showToast((json && json.data && json.data.message) || 'Health check failed.', true);
						return;
					}

					var d = json.data;
					showToast('Checked ' + d.checked + ' link(s) — ' + d.broken_found + ' broken in this batch.', d.broken_found > 0);

					var lastEl = document.getElementById('glp-last-health');
					if (lastEl && d.checked_at) {
						lastEl.textContent = 'Checked just now (' + d.checked_at + ')';
					}

					if (Array.isArray(d.items)) {
						d.items.forEach(function (item) {
							var row = document.querySelector('[data-link-row="' + item.id + '"] .glp-health-cell');
							if (!row) {
								return;
							}
							if (!item.broken && item.code >= 200 && item.code < 400) {
								row.innerHTML = '<span class="glp-health-pill is-ok">' + item.code + ' OK</span>';
							} else {
								row.innerHTML = '<span class="glp-health-pill is-broken">' + (item.code > 0 ? item.code : 'Error') + '</span>';
							}
						});
					}
				})
				.catch(function () {
					btn.disabled = false;
					btn.innerHTML = orig;
					showToast('Network error while checking links.', true);
				});
		});
	}

	function initBioSettingsForm() {
		var form = document.getElementById('glp-bio-settings-form');
		if (!form) {
			return;
		}

		form.addEventListener('submit', function (evt) {
			evt.preventDefault();
			var btn = document.getElementById('glp-save-settings-btn');
			var orig = btn ? btn.innerHTML : '';
			if (btn) {
				btn.disabled = true;
				btn.textContent = (cfg().i18n && cfg().i18n.working) || 'Saving...';
			}

			var fd = new FormData(form);
			fd.append('action', 'gawao_link_save_settings');
			fd.append('nonce', cfg().nonce || '');

			window.fetch(cfg().ajaxUrl, {
				method: 'POST',
				body: fd,
				credentials: 'same-origin'
			})
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (btn) {
						btn.disabled = false;
						btn.innerHTML = orig;
					}
					if (json && json.success) {
						showToast((json.data && json.data.message) || 'Saved!', false);
					} else {
						showToast((json && json.data && json.data.message) || 'Save failed.', true);
					}
				})
				.catch(function () {
					if (btn) {
						btn.disabled = false;
						btn.innerHTML = orig;
					}
					showToast('Failed to save settings.', true);
				});
		});
	}

	function initShortcodeBuilder() {
		var out = document.getElementById('glp-sb-output');
		var copyBtn = document.getElementById('glp-sb-copy');
		if (!out) {
			return;
		}

		var ids = ['glp-sb-layout', 'glp-sb-columns', 'glp-sb-category', 'glp-sb-orderby', 'glp-sb-search', 'glp-sb-filter', 'glp-sb-limit'];

		function rebuild() {
			var layout = document.getElementById('glp-sb-layout').value;
			var cols = document.getElementById('glp-sb-columns').value;
			var cat = document.getElementById('glp-sb-category').value;
			var orderby = document.getElementById('glp-sb-orderby').value;
			var search = document.getElementById('glp-sb-search').value;
			var filter = document.getElementById('glp-sb-filter').value;
			var limit = document.getElementById('glp-sb-limit').value || '50';

			var parts = ['[gawao_links', 'layout="' + layout + '"'];
			if (layout !== 'list') {
				parts.push('columns="' + cols + '"');
			}
			if (cat) {
				parts.push('category="' + cat + '"');
			}
			parts.push('search="' + search + '"');
			parts.push('filter="' + filter + '"');
			parts.push('limit="' + limit + '"');
			parts.push('orderby="' + orderby + '"');

			out.textContent = parts.join(' ') + ']';
		}

		ids.forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				el.addEventListener('change', rebuild);
				el.addEventListener('input', rebuild);
			}
		});

		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				copyText(out.textContent, copyBtn);
			});
		}

		rebuild();
	}

	function initMigrationButton() {
		var btn = document.getElementById('glp-migrate-btn');
		if (!btn) {
			return;
		}

		btn.addEventListener('click', function () {
			var resBox = document.getElementById('glp-migrate-result');
			var orig = btn.innerHTML;
			btn.disabled = true;
			btn.textContent = (cfg().i18n && cfg().i18n.working) || 'Importing...';

			postAjax('gawao_link_migrate_wplp', {})
				.then(function (json) {
					btn.innerHTML = orig;
					if (!json || !json.success || !json.data) {
						btn.disabled = false;
						if (resBox) {
							resBox.textContent = (json && json.data && json.data.message) || 'Migration failed.';
							resBox.classList.add('is-error');
						}
						return;
					}

					var d = json.data;
					if (d.stats) {
						var tEl = document.getElementById('glp-mig-total');
						var dEl = document.getElementById('glp-mig-done');
						var pEl = document.getElementById('glp-mig-pending');
						if (tEl) { tEl.textContent = d.stats.total; }
						if (dEl) { dEl.textContent = d.stats.migrated; }
						if (pEl) { pEl.textContent = d.stats.pending; }
						btn.disabled = d.stats.pending === 0;
					}

					if (resBox) {
						resBox.classList.remove('is-error');
						resBox.textContent = d.message || 'Migration completed!';
					}
					showToast(d.message || 'Migration completed!', false);
				})
				.catch(function () {
					btn.disabled = false;
					btn.innerHTML = orig;
					if (resBox) {
						resBox.textContent = 'Network error during migration.';
						resBox.classList.add('is-error');
					}
				});
		});
	}

	function boot() {
		initTabs();
		initCopyButtons();
		initMediaPickers();
		initMetaAutoFetcher();
		initHealthCheckButton();
		initBioSettingsForm();
		initShortcodeBuilder();
		initMigrationButton();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
