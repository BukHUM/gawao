/**
 * Gawao User Avatar — Pure Vanilla JS Interactive Drag & Zoom Square Cropper
 *
 * Features:
 * - Zero external dependencies (0 KB library bloat)
 * - Mouse + Touch pointer drag-to-pan & slider / scroll-wheel zoom around center
 * - Edge-clamped math guarantees full 1:1 square fill without blank borders
 * - Live circular & rounded-square preview thumbnails
 * - Exports high-DPI 512x512 WebP/PNG dataURL & saves via AJAX (`gawao_avatar_save` / `gawao_avatar_remove`)
 */
(function () {
	'use strict';

	var CFG = window.GawaoAvatarConfig || {
		ajaxUrl: '/wp-admin/admin-ajax.php',
		nonce: '',
		maxSizeKb: 2048,
		i18n: {}
	};

	function t(key, fallback) {
		return (CFG.i18n && CFG.i18n[key]) ? CFG.i18n[key] : (fallback || key);
	}

	function showNotice(widget, message, isOk) {
		var box = widget.querySelector('[data-av-notice]');
		if (!box) {
			return;
		}
		box.textContent = message;
		box.className = 'gawao-av-notice ' + (isOk ? 'is-ok' : 'is-err');
	}

	function clearNotice(widget) {
		var box = widget.querySelector('[data-av-notice]');
		if (box) {
			box.textContent = '';
			box.className = 'gawao-av-notice';
		}
	}

	/**
	 * Update live WP Admin Bar & core profile picture previews when user updates their own avatar in wp-admin.
	 */
	function syncLivePageAvatars(widget, newUrl) {
		var context = widget.getAttribute('data-context');
		if (context !== 'admin') {
			return;
		}
		// Only update top admin bar if on profile.php (editing own profile).
		if (window.location.pathname.indexOf('profile.php') !== -1) {
			var barImgs = document.querySelectorAll('#wp-admin-bar-my-account img.avatar, .user-profile-picture img.avatar');
			for (var i = 0; i < barImgs.length; i++) {
				barImgs[i].src = newUrl;
				barImgs[i].removeAttribute('srcset');
			}
		} else {
			var editImgs = document.querySelectorAll('.user-profile-picture img.avatar');
			for (var j = 0; j < editImgs.length; j++) {
				editImgs[j].src = newUrl;
				editImgs[j].removeAttribute('srcset');
			}
		}
	}

	/**
	 * Singleton Cropper Modal Controller.
	 */
	var ModalCropper = (function () {
		var backdrop = null;
		var stageWrap = null;
		var stageCanvas = null;
		var stageCtx = null;
		var miniCircle = null;
		var miniSquare = null;
		var guideEl = null;
		var zoomSlider = null;
		var saveBtn = null;
		var cancelBtn = null;
		var closeBtn = null;
		var btnCircle = null;
		var btnSquare = null;

		var activeWidget = null;
		var sourceImg = null;
		var STAGE_SIZE = 512; // Internal crisp resolution of interactive stage canvas
		var minScale = 1;
		var maxScale = 4;
		var scale = 1;
		var offsetX = 0;
		var offsetY = 0;

		var isDragging = false;
		var dragStartX = 0;
		var dragStartY = 0;
		var startOffsetX = 0;
		var startOffsetY = 0;
		var rafPending = false;

		function buildModal() {
			if (backdrop) {
				return;
			}

			backdrop = document.createElement('div');
			backdrop.className = 'gawao-av-modal-backdrop';
			backdrop.style.display = 'none';
			backdrop.setAttribute('role', 'dialog');
			backdrop.setAttribute('aria-modal', 'true');

			backdrop.innerHTML =
				'<div class="gawao-av-modal">' +
					'<div class="gawao-av-modal-head">' +
						'<h3>' + escapeHtml(t('modal_title', 'Crop & Adjust Profile Avatar')) + '</h3>' +
						'<button type="button" class="gawao-av-modal-close" aria-label="Close">&times;</button>' +
					'</div>' +
					'<div class="gawao-av-modal-body">' +
						'<div class="gawao-av-stage-wrap">' +
							'<canvas class="gawao-av-canvas" width="512" height="512"></canvas>' +
							'<div class="gawao-av-guide is-circle"></div>' +
						'</div>' +
						'<p class="gawao-av-hint-text">' + escapeHtml(t('drag_hint', 'Drag image to reposition • Use slider to zoom')) + '</p>' +
						'<div class="gawao-av-controls-row">' +
							'<div class="gawao-av-zoom-box">' +
								'<label>' + escapeHtml(t('zoom_label', 'Zoom')) + '</label>' +
								'<input type="range" class="gawao-av-zoom-slider" min="0" max="1000" step="1" value="0" />' +
							'</div>' +
						'</div>' +
						'<div class="gawao-av-mini-previews">' +
							'<div class="gawao-av-mini-thumbs">' +
								'<canvas class="gawao-av-mini-canvas is-circle" width="96" height="96"></canvas>' +
								'<canvas class="gawao-av-mini-canvas is-square" width="96" height="96"></canvas>' +
							'</div>' +
							'<div class="gawao-av-shape-toggle">' +
								'<button type="button" class="gawao-av-shape-btn is-active" data-shape="circle">' + escapeHtml(t('shape_circle', 'Circle')) + '</button>' +
								'<button type="button" class="gawao-av-shape-btn" data-shape="square">' + escapeHtml(t('shape_square', 'Square')) + '</button>' +
							'</div>' +
						'</div>' +
					'</div>' +
					'<div class="gawao-av-modal-foot">' +
						'<button type="button" class="gawao-av-btn gawao-av-btn-ghost" data-modal-cancel>' + escapeHtml(t('btn_cancel', 'Cancel')) + '</button>' +
						'<button type="button" class="gawao-av-btn gawao-av-btn-primary" data-modal-save>' + escapeHtml(t('btn_apply_save', 'Crop & Save Avatar')) + '</button>' +
					'</div>' +
				'</div>';

			document.body.appendChild(backdrop);

			stageWrap = backdrop.querySelector('.gawao-av-stage-wrap');
			stageCanvas = backdrop.querySelector('.gawao-av-canvas');
			stageCtx = stageCanvas.getContext('2d');
			var minis = backdrop.querySelectorAll('.gawao-av-mini-canvas');
			miniCircle = minis[0];
			miniSquare = minis[1];
			guideEl = backdrop.querySelector('.gawao-av-guide');
			zoomSlider = backdrop.querySelector('.gawao-av-zoom-slider');
			saveBtn = backdrop.querySelector('[data-modal-save]');
			cancelBtn = backdrop.querySelector('[data-modal-cancel]');
			closeBtn = backdrop.querySelector('.gawao-av-modal-close');
			btnCircle = backdrop.querySelector('[data-shape="circle"]');
			btnSquare = backdrop.querySelector('[data-shape="square"]');

			bindModalEvents();
		}

		function escapeHtml(str) {
			return String(str)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		}

		function clampOffsets() {
			if (!sourceImg) {
				return;
			}
			var drawW = sourceImg.naturalWidth * scale;
			var drawH = sourceImg.naturalHeight * scale;
			var minX = STAGE_SIZE - drawW;
			var minY = STAGE_SIZE - drawH;

			if (offsetX > 0) {
				offsetX = 0;
			} else if (offsetX < minX) {
				offsetX = minX;
			}

			if (offsetY > 0) {
				offsetY = 0;
			} else if (offsetY < minY) {
				offsetY = minY;
			}
		}

		function setZoomFromRatio(ratio) {
			if (!sourceImg) {
				return;
			}
			var clampedRatio = Math.max(0, Math.min(1, ratio));
			var newScale = minScale + (maxScale - minScale) * clampedRatio;

			// Zoom smoothly around the center of the crop viewport.
			var centerX = STAGE_SIZE / 2;
			var centerY = STAGE_SIZE / 2;
			var imgCenterX = (centerX - offsetX) / scale;
			var imgCenterY = (centerY - offsetY) / scale;

			scale = newScale;
			offsetX = centerX - imgCenterX * scale;
			offsetY = centerY - imgCenterY * scale;
			clampOffsets();
			scheduleDraw();
		}

		function syncSliderFromScale() {
			if (!zoomSlider || maxScale <= minScale) {
				return;
			}
			var ratio = (scale - minScale) / (maxScale - minScale);
			zoomSlider.value = String(Math.round(Math.max(0, Math.min(1, ratio)) * 1000));
		}

		function scheduleDraw() {
			if (rafPending) {
				return;
			}
			rafPending = true;
			window.requestAnimationFrame(drawFrame);
		}

		function drawFrame() {
			rafPending = false;
			if (!sourceImg || !stageCtx) {
				return;
			}

			stageCtx.clearRect(0, 0, STAGE_SIZE, STAGE_SIZE);
			stageCtx.imageSmoothingEnabled = true;
			if ('imageSmoothingQuality' in stageCtx) {
				stageCtx.imageSmoothingQuality = 'high';
			}

			var drawW = sourceImg.naturalWidth * scale;
			var drawH = sourceImg.naturalHeight * scale;
			stageCtx.drawImage(sourceImg, offsetX, offsetY, drawW, drawH);

			// Update live 96x96 mini previews
			if (miniCircle && miniSquare) {
				var cCtx = miniCircle.getContext('2d');
				var sCtx = miniSquare.getContext('2d');
				cCtx.clearRect(0, 0, 96, 96);
				sCtx.clearRect(0, 0, 96, 96);
				cCtx.drawImage(stageCanvas, 0, 0, STAGE_SIZE, STAGE_SIZE, 0, 0, 96, 96);
				sCtx.drawImage(stageCanvas, 0, 0, STAGE_SIZE, STAGE_SIZE, 0, 0, 96, 96);
			}
		}

		function getPointerRatio() {
			var rect = stageWrap.getBoundingClientRect();
			return rect.width > 0 ? (STAGE_SIZE / rect.width) : 1;
		}

		function onDragStart(clientX, clientY) {
			isDragging = true;
			dragStartX = clientX;
			dragStartY = clientY;
			startOffsetX = offsetX;
			startOffsetY = offsetY;
			stageWrap.classList.add('is-dragging');
		}

		function onDragMove(clientX, clientY) {
			if (!isDragging) {
				return;
			}
			var factor = getPointerRatio();
			offsetX = startOffsetX + (clientX - dragStartX) * factor;
			offsetY = startOffsetY + (clientY - dragStartY) * factor;
			clampOffsets();
			scheduleDraw();
		}

		function onDragEnd() {
			if (!isDragging) {
				return;
			}
			isDragging = false;
			if (stageWrap) {
				stageWrap.classList.remove('is-dragging');
			}
		}

		function bindModalEvents() {
			// Mouse dragging
			stageWrap.addEventListener('mousedown', function (e) {
				e.preventDefault();
				onDragStart(e.clientX, e.clientY);
			});
			window.addEventListener('mousemove', function (e) {
				if (isDragging) {
					e.preventDefault();
					onDragMove(e.clientX, e.clientY);
				}
			});
			window.addEventListener('mouseup', onDragEnd);

			// Touch dragging
			stageWrap.addEventListener('touchstart', function (e) {
				if (e.touches.length === 1) {
					onDragStart(e.touches[0].clientX, e.touches[0].clientY);
				}
			}, { passive: true });

			stageWrap.addEventListener('touchmove', function (e) {
				if (isDragging && e.touches.length === 1) {
					e.preventDefault();
					onDragMove(e.touches[0].clientX, e.touches[0].clientY);
				}
			}, { passive: false });

			window.addEventListener('touchend', onDragEnd);

			// Wheel zoom
			stageWrap.addEventListener('wheel', function (e) {
				e.preventDefault();
				var cur = parseInt(zoomSlider.value, 10) || 0;
				var step = e.deltaY < 0 ? 60 : -60;
				var next = Math.max(0, Math.min(1000, cur + step));
				zoomSlider.value = String(next);
				setZoomFromRatio(next / 1000);
			}, { passive: false });

			// Slider zoom
			zoomSlider.addEventListener('input', function () {
				var val = parseInt(zoomSlider.value, 10) || 0;
				setZoomFromRatio(val / 1000);
			});

			// Shape guide toggle
			btnCircle.addEventListener('click', function () {
				btnCircle.classList.add('is-active');
				btnSquare.classList.remove('is-active');
				guideEl.classList.add('is-circle');
			});
			btnSquare.addEventListener('click', function () {
				btnSquare.classList.add('is-active');
				btnCircle.classList.remove('is-active');
				guideEl.classList.remove('is-circle');
			});

			// Close / Cancel
			cancelBtn.addEventListener('click', closeModal);
			closeBtn.addEventListener('click', closeModal);
			backdrop.addEventListener('click', function (e) {
				if (e.target === backdrop && !saveBtn.disabled) {
					closeModal();
				}
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && backdrop && backdrop.style.display !== 'none' && !saveBtn.disabled) {
					closeModal();
				}
			});

			// Crop & Save
			saveBtn.addEventListener('click', exportAndSave);
		}

		function exportAndSave() {
			if (!sourceImg || !activeWidget) {
				return;
			}

			var outCanvas = document.createElement('canvas');
			outCanvas.width = 512;
			outCanvas.height = 512;
			var outCtx = outCanvas.getContext('2d');
			outCtx.imageSmoothingEnabled = true;
			if ('imageSmoothingQuality' in outCtx) {
				outCtx.imageSmoothingQuality = 'high';
			}
			outCtx.drawImage(
				sourceImg,
				offsetX,
				offsetY,
				sourceImg.naturalWidth * scale,
				sourceImg.naturalHeight * scale
			);

			var dataUrl = '';
			try {
				dataUrl = outCanvas.toDataURL('image/webp', 0.92);
			} catch (err) {
				dataUrl = '';
			}
			if (!dataUrl || dataUrl.indexOf('data:image/') !== 0) {
				dataUrl = outCanvas.toDataURL('image/png');
			}

			// Store in hidden input immediately as a profile-submit fallback.
			var hiddenInput = activeWidget.querySelector('[data-av-hidden-input]');
			var removeFlag = activeWidget.querySelector('[data-av-remove-flag]');
			if (hiddenInput) {
				hiddenInput.value = dataUrl;
			}
			if (removeFlag) {
				removeFlag.value = '0';
			}

			var origLabel = saveBtn.textContent;
			saveBtn.disabled = true;
			cancelBtn.disabled = true;
			saveBtn.textContent = t('saving', 'Optimizing WebP & saving...');

			var userId = activeWidget.getAttribute('data-user-id') || '0';
			var body = new URLSearchParams();
			body.append('action', 'gawao_avatar_save');
			body.append('nonce', CFG.nonce);
			body.append('user_id', userId);
			body.append('avatar_data', dataUrl);

			var targetWidget = activeWidget;

			window.fetch(CFG.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (resp) { return resp.json(); })
				.then(function (res) {
					saveBtn.disabled = false;
					cancelBtn.disabled = false;
					saveBtn.textContent = origLabel;

					if (!res || !res.success || !res.data) {
						var msg = (res && res.data && res.data.message) ? res.data.message : t('err_save_failed', 'Failed to save avatar.');
						closeModal();
						showNotice(targetWidget, msg, false);
						return;
					}

					// AJAX succeeded: clear hidden input so form submit doesn't duplicate work.
					if (hiddenInput) {
						hiddenInput.value = '';
					}

					var previewImg = targetWidget.querySelector('[data-av-preview]');
					if (previewImg && res.data.avatar_url) {
						previewImg.src = res.data.avatar_url;
					}

					var badge = targetWidget.querySelector('[data-av-badge]');
					if (badge) {
						badge.className = 'gawao-av-status-pill is-custom';
						badge.textContent = res.data.badge_text || t('badge_custom_webp', 'Custom WebP Avatar Active');
					}

					var removeBtn = targetWidget.querySelector('[data-av-remove]');
					if (removeBtn) {
						removeBtn.style.display = '';
					}

					if (res.data.thumb_url || res.data.avatar_url) {
						syncLivePageAvatars(targetWidget, res.data.thumb_url || res.data.avatar_url);
					}

					closeModal();
					showNotice(targetWidget, res.data.message || t('saved_ok', 'Avatar saved!'), true);
				})
				.catch(function () {
					saveBtn.disabled = false;
					cancelBtn.disabled = false;
					saveBtn.textContent = origLabel;

					// If inside wp-admin profile form, keep dataUrl in hidden input and update preview.
					if (hiddenInput && hiddenInput.value) {
						var previewImg = targetWidget.querySelector('[data-av-preview]');
						if (previewImg) {
							previewImg.src = dataUrl;
						}
						closeModal();
						return;
					}

					closeModal();
					showNotice(targetWidget, t('err_save_failed', 'Failed to save avatar.'), false);
				});
		}

		function openModal(widget, img) {
			buildModal();
			activeWidget = widget;
			sourceImg = img;

			var iw = img.naturalWidth || img.width;
			var ih = img.naturalHeight || img.height;

			minScale = Math.max(STAGE_SIZE / iw, STAGE_SIZE / ih);
			maxScale = minScale * 3.5;
			scale = minScale;

			offsetX = (STAGE_SIZE - iw * scale) / 2;
			offsetY = (STAGE_SIZE - ih * scale) / 2;
			clampOffsets();
			syncSliderFromScale();

			backdrop.style.display = 'flex';
			drawFrame();
		}

		function closeModal() {
			if (backdrop) {
				backdrop.style.display = 'none';
			}
			sourceImg = null;
			activeWidget = null;
		}

		return {
			open: openModal
		};
	})();

	/**
	 * Bind file selection and avatar removal to each `[data-gawao-avatar-uploader]` widget on the page.
	 */
	function initWidget(widget) {
		if (widget.getAttribute('data-av-bound') === '1') {
			return;
		}
		widget.setAttribute('data-av-bound', '1');

		var fileInput = widget.querySelector('[data-av-file]');
		var removeBtn = widget.querySelector('[data-av-remove]');

		if (fileInput) {
			fileInput.addEventListener('change', function () {
				clearNotice(widget);
				var file = fileInput.files && fileInput.files[0];
				fileInput.value = '';
				if (!file) {
					return;
				}

				if (!file.type || file.type.indexOf('image/') !== 0) {
					showNotice(widget, t('err_not_image', 'Please select a valid image file.'), false);
					return;
				}

				var maxBytes = (parseInt(CFG.maxSizeKb, 10) || 2048) * 1024;
				if (file.size > maxBytes) {
					var msg = t('err_too_large', 'Selected file exceeds maximum size (%s KB).').replace('%s', String(CFG.maxSizeKb));
					showNotice(widget, msg, false);
					return;
				}

				var objUrl = window.URL.createObjectURL(file);
				var img = new window.Image();
				img.onload = function () {
					window.URL.revokeObjectURL(objUrl);
					if (!img.naturalWidth || !img.naturalHeight) {
						showNotice(widget, t('err_load_failed', 'Could not decode image.'), false);
						return;
					}
					ModalCropper.open(widget, img);
				};
				img.onerror = function () {
					window.URL.revokeObjectURL(objUrl);
					showNotice(widget, t('err_load_failed', 'Could not decode image.'), false);
				};
				img.src = objUrl;
			});
		}

		if (removeBtn) {
			removeBtn.addEventListener('click', function () {
				clearNotice(widget);
				if (!window.confirm(t('confirm_remove', 'Remove custom avatar?'))) {
					return;
				}

				removeBtn.disabled = true;
				var userId = widget.getAttribute('data-user-id') || '0';
				var hiddenInput = widget.querySelector('[data-av-hidden-input]');
				var removeFlag = widget.querySelector('[data-av-remove-flag]');
				if (hiddenInput) {
					hiddenInput.value = '';
				}
				if (removeFlag) {
					removeFlag.value = '1';
				}

				var body = new URLSearchParams();
				body.append('action', 'gawao_avatar_remove');
				body.append('nonce', CFG.nonce);
				body.append('user_id', userId);

				window.fetch(CFG.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				})
					.then(function (resp) { return resp.json(); })
					.then(function (res) {
						removeBtn.disabled = false;
						if (!res || !res.success || !res.data) {
							var msg = (res && res.data && res.data.message) ? res.data.message : t('err_save_failed', 'Action failed.');
							showNotice(widget, msg, false);
							return;
						}

						if (removeFlag) {
							removeFlag.value = '0';
						}

						var previewImg = widget.querySelector('[data-av-preview]');
						if (previewImg && res.data.avatar_url) {
							previewImg.src = res.data.avatar_url;
						}

						var badge = widget.querySelector('[data-av-badge]');
						if (badge) {
							badge.className = 'gawao-av-status-pill ' + (res.data.has_custom ? 'is-custom' : 'is-fallback');
							badge.textContent = res.data.badge_text || t('badge_fallback_svg', 'Using Automatic Fallback Avatar');
						}

						if (!res.data.has_custom) {
							removeBtn.style.display = 'none';
						}

						if (res.data.avatar_url) {
							syncLivePageAvatars(widget, res.data.avatar_url);
						}

						showNotice(widget, res.data.message || t('removed_ok', 'Custom avatar removed.'), true);
					})
					.catch(function () {
						removeBtn.disabled = false;
						showNotice(widget, t('err_save_failed', 'Failed to remove avatar.'), false);
					});
			});
		}
	}

	function bootAll() {
		var widgets = document.querySelectorAll('[data-gawao-avatar-uploader]');
		for (var i = 0; i < widgets.length; i++) {
			initWidget(widgets[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bootAll);
	} else {
		bootAll();
	}
})();
