/* Gawao Lite Video & Embed Facade v1.0.0 — Zero-jQuery, Zero-Cookie */
(function () {
	'use strict';

	function activate(el, seek) {
		var base = el && el.getAttribute('data-gle-embed');
		if (!base) return;
		var prov = el.getAttribute('data-provider') || 'youtube';
		var sec = typeof seek === 'number' ? seek : (+el.getAttribute('data-start') || 0);
		var src = base + (base.indexOf('?') < 0 ? '?' : '&') + 'autoplay=1';
		if (sec > 0) src += prov === 'vimeo' ? '#t=' + sec + 's' : '&start=' + sec;

		var ifr = el.querySelector('iframe');
		if (ifr) {
			ifr.src = src;
			return;
		}
		ifr = document.createElement('iframe');
		ifr.src = src;
		ifr.title = el.getAttribute('data-title') || 'Video player';
		ifr.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		ifr.allowFullscreen = true;
		el.classList.add('is-playing');
		el.appendChild(ifr);
	}

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t || !t.closest) return;
		var chap = t.closest('.gle-chap');
		if (chap) {
			var nav = chap.closest('.gle-chapters');
			var box = nav && document.getElementById(nav.getAttribute('data-for'));
			if (box) {
				e.preventDefault();
				var all = nav.querySelectorAll('.gle-chap');
				for (var i = 0; i < all.length; i++) all[i].classList.remove('is-active');
				chap.classList.add('is-active');
				activate(box, +chap.getAttribute('data-seek') || 0);
			}
			return;
		}
		var card = t.closest('.gawao-lite-video');
		if (card && !card.classList.contains('is-playing')) {
			e.preventDefault();
			activate(card);
		}
	});
})();
