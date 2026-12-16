/**
 * Gawao Theme Frontend Interactions (Zero jQuery dependency, accessible keyboard support)
 *
 * @package Gawao
 * @since 1.0.0
 */
(function () {
	'use strict';

	var cfg = window.gawaoTheme || {};

	/* 1. Dark Mode Toggle */
	var darkBtn = document.getElementById('gawao-dark-toggle');
	function syncDarkAria() {
		if (!darkBtn) return;
		var isDark = document.documentElement.classList.contains('dark');
		darkBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
		darkBtn.setAttribute('aria-label', isDark ? (cfg.lightModeLabel || 'Switch to light mode') : (cfg.darkModeLabel || 'Switch to dark mode'));
	}
	if (darkBtn) {
		syncDarkAria();
		darkBtn.addEventListener('click', function () {
			var nextDark = !document.documentElement.classList.contains('dark');
			document.documentElement.classList.toggle('dark', nextDark);
			try {
				localStorage.setItem('gawao-color-scheme', nextDark ? 'dark' : 'light');
			} catch (e) {}
			syncDarkAria();
		});
	}

	/* 2. Accessible Modal / Drawer Focus Helper */
	function setupOverlay(opts) {
		var openBtn = document.getElementById(opts.openId);
		var overlay = document.getElementById(opts.overlayId);
		if (!openBtn || !overlay) return null;

		var lastFocus = null;
		var closeEls = overlay.querySelectorAll(opts.closeSelector);

		function open() {
			lastFocus = document.activeElement;
			overlay.classList.add('is-open');
			overlay.setAttribute('aria-hidden', 'false');
			openBtn.setAttribute('aria-expanded', 'true');
			document.body.classList.add('gawao-no-scroll');
			var target = opts.focusSelector ? overlay.querySelector(opts.focusSelector) : null;
			if (target) {
				setTimeout(function () { target.focus(); }, 60);
			}
		}

		function close() {
			if (!overlay.classList.contains('is-open')) return;
			overlay.classList.remove('is-open');
			overlay.setAttribute('aria-hidden', 'true');
			openBtn.setAttribute('aria-expanded', 'false');
			document.body.classList.remove('gawao-no-scroll');
			if (lastFocus && typeof lastFocus.focus === 'function') {
				lastFocus.focus();
			}
		}

		openBtn.addEventListener('click', open);
		closeEls.forEach(function (el) {
			el.addEventListener('click', close);
		});

		overlay.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				e.preventDefault();
				close();
				return;
			}
			if (e.key === 'Tab' && overlay.classList.contains('is-open')) {
				var focusables = overlay.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])');
				if (!focusables.length) return;
				var first = focusables[0];
				var last = focusables[focusables.length - 1];
				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});

		return { open: open, close: close };
	}

	setupOverlay({
		openId: 'gawao-drawer-open',
		overlayId: 'gawao-mobile-drawer',
		closeSelector: '[data-drawer-close]',
		focusSelector: '#gawao-drawer-close'
	});

	setupOverlay({
		openId: 'gawao-search-open',
		overlayId: 'gawao-search-modal',
		closeSelector: '[data-search-close]',
		focusSelector: '.gawao-search-input'
	});

	/* 3. Keyboard Submenu Accessibility on Desktop Nav */
	var navItems = document.querySelectorAll('.gawao-primary-nav .menu-item-has-children');
	navItems.forEach(function (item) {
		item.addEventListener('focusin', function () {
			item.classList.add('is-focused');
		});
		item.addEventListener('focusout', function (e) {
			if (!item.contains(e.relatedTarget)) {
				item.classList.remove('is-focused');
			}
		});
		item.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				item.classList.remove('is-focused');
				var topLink = item.querySelector(':scope > a');
				if (topLink) topLink.focus();
			}
		});
	});

	/* 4. Reading Progress Bar & Back-to-Top Button */
	var progressBar = document.getElementById('gawao-reading-progress');
	var backBtn = document.getElementById('gawao-back-to-top');
	var ticking = false;

	function onScroll() {
		if (ticking) return;
		ticking = true;
		window.requestAnimationFrame(function () {
			var y = window.scrollY || window.pageYOffset || 0;
			if (progressBar) {
				var docH = document.documentElement.scrollHeight - window.innerHeight;
				var pct = docH > 0 ? Math.min(1, Math.max(0, y / docH)) : 0;
				progressBar.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
			}
			if (backBtn) {
				backBtn.classList.toggle('is-visible', y > 360);
			}
			ticking = false;
		});
	}

	if (progressBar || backBtn) {
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	if (backBtn) {
		backBtn.addEventListener('click', function () {
			window.scrollTo({ top: 0, behavior: 'smooth' });
		});
	}

	/* 5. Automatic Table of Contents (Single Posts with >= 2 Headings) */
	var tocBox = document.getElementById('gawao-toc-container');
	var article = document.getElementById('gawao-article-content');
	if (tocBox && article) {
		var headings = article.querySelectorAll('h2, h3');
		if (headings.length >= 2) {
			var list = document.createElement('ol');
			list.className = 'gawao-toc-list';

			headings.forEach(function (h, i) {
				var text = (h.textContent || '').trim();
				if (!text) return;
				if (!h.id) {
					h.id = 'section-' + (i + 1);
				}
				var li = document.createElement('li');
				li.className = h.tagName === 'H3' ? 'gawao-toc-sub' : 'gawao-toc-item';
				var a = document.createElement('a');
				a.href = '#' + h.id;
				a.textContent = text;
				li.appendChild(a);
				list.appendChild(li);
			});

			if (list.children.length >= 2) {
				var header = document.createElement('div');
				header.className = 'gawao-toc-head';

				var title = document.createElement('span');
				title.className = 'gawao-toc-title';
				title.textContent = cfg.tocTitle || 'Table of Contents';

				var toggle = document.createElement('button');
				toggle.type = 'button';
				toggle.className = 'gawao-toc-toggle';
				toggle.setAttribute('aria-expanded', 'true');
				toggle.setAttribute('aria-label', cfg.tocToggleHide || 'Hide table of contents');
				toggle.textContent = '−';

				toggle.addEventListener('click', function () {
					var expanded = toggle.getAttribute('aria-expanded') === 'true';
					toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
					toggle.setAttribute('aria-label', expanded ? (cfg.tocToggleShow || 'Show table of contents') : (cfg.tocToggleHide || 'Hide table of contents'));
					toggle.textContent = expanded ? '+' : '−';
					list.hidden = expanded;
				});

				header.appendChild(title);
				header.appendChild(toggle);
				tocBox.appendChild(header);
				tocBox.appendChild(list);
				tocBox.hidden = false;
			}
		}
	}

	/* 6. Copy Button on Code Blocks */
	if (article && navigator.clipboard) {
		article.querySelectorAll('pre').forEach(function (pre) {
			var code = pre.querySelector('code');
			if (!code) return;
			pre.classList.add('gawao-code-wrap');
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'gawao-copy-btn';
			btn.textContent = cfg.copyCode || 'Copy';
			btn.addEventListener('click', function () {
				navigator.clipboard.writeText(code.textContent || '').then(function () {
					btn.textContent = cfg.copiedCode || 'Copied!';
					setTimeout(function () {
						btn.textContent = cfg.copyCode || 'Copy';
					}, 1800);
				});
			});
			pre.appendChild(btn);
		});
	}
})();
