/**
 * Gawao Timeline v1.0.0 — Lightweight Vanilla JS (< 4 KB, Zero jQuery)
 */
(function () {
	'use strict';

	function initTimeline(root) {
		if (!root || root.dataset.gtlReady === '1') {
			return;
		}
		root.dataset.gtlReady = '1';

		var items = Array.prototype.slice.call(root.querySelectorAll('.gtl-item'));
		var track = root.querySelector('.gtl-track');
		var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		// 1. IntersectionObserver Scroll-Reveal
		if (!prefersReduced && 'IntersectionObserver' in window) {
			root.classList.add('gtl-js');
			var io = new IntersectionObserver(
				function (entries) {
					entries.forEach(function (entry) {
						if (entry.isIntersecting) {
							entry.target.classList.add('is-visible');
							io.unobserve(entry.target);
						}
					});
				},
				{ rootMargin: '0px 0px -40px 0px', threshold: 0.08 }
			);
			items.forEach(function (el) {
				io.observe(el);
			});
		}

		// 2. Live Filter Pills (by Roadmap Status or Timeline Group)
		var filterBtns = Array.prototype.slice.call(root.querySelectorAll('.gtl-filter-pill'));
		if (filterBtns.length) {
			filterBtns.forEach(function (btn) {
				btn.addEventListener('click', function () {
					var type = btn.getAttribute('data-gtl-filter-type') || 'status';
					var val = btn.getAttribute('data-gtl-filter') || 'all';

					filterBtns.forEach(function (b) {
						b.classList.toggle('is-active', b === btn);
					});

					items.forEach(function (item) {
						var match = true;
						if (val !== 'all') {
							if (type === 'status') {
								match = item.getAttribute('data-gtl-status') === val;
							} else {
								var groups = (item.getAttribute('data-gtl-groups') || '').split(/\s+/);
								match = groups.indexOf(val) !== -1;
							}
						}
						item.classList.toggle('is-hidden', !match);
						if (match) {
							item.classList.add('is-visible');
						}
					});
				});
			});
		}

		// 3. Sticky Quick-Jump Bar Smooth Scroll
		var jumpLinks = Array.prototype.slice.call(root.querySelectorAll('.gtl-jump-pill'));
		if (jumpLinks.length) {
			jumpLinks.forEach(function (link) {
				link.addEventListener('click', function (e) {
					var targetId = link.getAttribute('data-gtl-jump');
					var targetEl = targetId ? document.getElementById(targetId) : null;
					if (!targetEl) {
						return;
					}
					e.preventDefault();
					jumpLinks.forEach(function (l) {
						l.classList.toggle('is-active', l === link);
					});
					if (root.getAttribute('data-gtl-layout') === 'horizontal' && track) {
						track.scrollTo({
							left: targetEl.offsetLeft - track.offsetLeft,
							behavior: prefersReduced ? 'auto' : 'smooth'
						});
					} else {
						targetEl.scrollIntoView({
							behavior: prefersReduced ? 'auto' : 'smooth',
							block: 'start'
						});
					}
				});
			});
		}

		// 4. Horizontal Scroll-Snap Prev / Next Controls
		var prevBtn = root.querySelector('.gtl-h-prev');
		var nextBtn = root.querySelector('.gtl-h-next');
		if (track && prevBtn && nextBtn) {
			var step = function () {
				var first = track.querySelector('.gtl-item:not(.is-hidden)');
				return first ? first.getBoundingClientRect().width + 20 : 320;
			};
			prevBtn.addEventListener('click', function () {
				track.scrollBy({ left: -step(), behavior: prefersReduced ? 'auto' : 'smooth' });
			});
			nextBtn.addEventListener('click', function () {
				track.scrollBy({ left: step(), behavior: prefersReduced ? 'auto' : 'smooth' });
			});
		}

		// 5. Zero-Bloat Lite YouTube Click-to-Play
		var ytCards = Array.prototype.slice.call(root.querySelectorAll('.gtl-lite-yt'));
		ytCards.forEach(function (card) {
			var activate = function () {
				var vid = card.getAttribute('data-gtl-yt');
				if (!vid || card.dataset.loaded === '1') {
					return;
				}
				card.dataset.loaded = '1';
				var iframe = document.createElement('iframe');
				iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(vid) + '?autoplay=1&rel=0';
				iframe.title = card.getAttribute('aria-label') || 'YouTube video';
				iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
				iframe.allowFullscreen = true;
				card.innerHTML = '';
				card.appendChild(iframe);
			};
			card.addEventListener('click', activate);
			card.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					activate();
				}
			});
		});
	}

	function boot() {
		var roots = document.querySelectorAll('.gtl-wrap');
		for (var i = 0; i < roots.length; i++) {
			initTimeline(roots[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
