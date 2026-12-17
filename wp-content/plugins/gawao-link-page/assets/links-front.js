/**
 * Gawao Link Page v1.0.0 — Zero-jQuery Frontend Search, Category Filter & Privacy-First Click Beacon
 */
(function () {
	'use strict';

	function initContainers() {
		var containers = document.querySelectorAll('[data-gawao-links]');
		for (var i = 0; i < containers.length; i++) {
			bindContainer(containers[i]);
		}
	}

	function bindContainer(root) {
		if (!root || root.dataset.glpReady === '1') {
			return;
		}
		root.dataset.glpReady = '1';

		var searchInput = root.querySelector('[data-glp-search]');
		var pills = root.querySelectorAll('[data-glp-cat]');
		var items = root.querySelectorAll('[data-glp-item]');
		var emptyBox = root.querySelector('[data-glp-empty]');
		var activeCat = 'all';

		function applyFilters() {
			var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
			var visibleCount = 0;

			for (var j = 0; j < items.length; j++) {
				var el = items[j];
				var cats = (el.getAttribute('data-cats') || '').split(',');
				var hay = (el.getAttribute('data-search') || '').toLowerCase();

				var catOk = activeCat === 'all' || cats.indexOf(activeCat) !== -1;
				var searchOk = query === '' || hay.indexOf(query) !== -1;

				if (catOk && searchOk) {
					el.hidden = false;
					visibleCount++;
				} else {
					el.hidden = true;
				}
			}

			// Hide empty category sections in Link-in-Bio view when filtering/searching.
			var bioSections = root.querySelectorAll('.glp-bio-section');
			for (var s = 0; s < bioSections.length; s++) {
				var secItems = bioSections[s].querySelectorAll('[data-glp-item]:not([hidden])');
				bioSections[s].hidden = secItems.length === 0;
			}

			if (emptyBox) {
				emptyBox.hidden = visibleCount > 0;
			}
		}

		if (searchInput) {
			searchInput.addEventListener('input', applyFilters);
		}

		for (var p = 0; p < pills.length; p++) {
			pills[p].addEventListener('click', function (evt) {
				var btn = evt.currentTarget;
				activeCat = btn.getAttribute('data-glp-cat') || 'all';
				for (var k = 0; k < pills.length; k++) {
					pills[k].classList.toggle('is-active', pills[k] === btn);
				}
				applyFilters();
			});
		}

		// Cookie-free click tracking beacon for direct external links.
		root.addEventListener('click', function (evt) {
			var anchor = evt.target && evt.target.closest ? evt.target.closest('[data-glp-track]') : null;
			if (!anchor) {
				return;
			}
			var postId = anchor.getAttribute('data-glp-track');
			var sig = anchor.getAttribute('data-glp-sig') || '';
			sendClickBeacon(postId, sig);
		});
	}

	function sendClickBeacon(postId, sig) {
		if (!postId || typeof window.GawaoLinksFront === 'undefined' || !window.GawaoLinksFront.ajaxUrl) {
			return;
		}

		var ajaxUrl = window.GawaoLinksFront.ajaxUrl;
		var nonce = window.GawaoLinksFront.nonce || '';

		try {
			if (typeof FormData !== 'undefined') {
				var fd = new FormData();
				fd.append('action', 'gawao_link_click');
				fd.append('post_id', postId);
				fd.append('sig', sig);
				fd.append('nonce', nonce);

				if (navigator.sendBeacon && navigator.sendBeacon(ajaxUrl, fd)) {
					return;
				}

				if (window.fetch) {
					window.fetch(ajaxUrl, {
						method: 'POST',
						body: fd,
						credentials: 'same-origin',
						keepalive: true
					}).catch(function () {});
				}
			}
		} catch (e) {
			// Never block navigation on tracking failure.
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initContainers);
	} else {
		initContainers();
	}
})();
