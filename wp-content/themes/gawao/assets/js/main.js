/**
 * Main JavaScript for Chrysoberyl Theme
 * 
 * @package chrysoberyl
 * @since 1.0.0
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Polylang: fix image URLs on non-default language (works even when HTML is cached)
        initPllMediaImageUrls();
        // Initialize theme features
        initLazyLoading();
        initSmoothScroll();
        initAccessibility();
        initPerformanceOptimizations();
    });

    /**
     * Rewrite img src/srcset from current language base to default (media) base so uploads don't 404.
     * Runs when window.chrysoberylPllMedia is set (non-default language).
     */
    function initPllMediaImageUrls() {
        if (typeof window.chrysoberylPllMedia === 'undefined' || !window.chrysoberylPllMedia.mediaBase || !window.chrysoberylPllMedia.currentBase) {
            return;
        }
        var mediaBase = window.chrysoberylPllMedia.mediaBase;
        var currentBase = window.chrysoberylPllMedia.currentBase;
        if (mediaBase === currentBase) {
            return;
        }
        var fix = function(url) {
            if (!url || url.indexOf('/wp-content/') === -1) {
                return url;
            }
            if (url.indexOf(currentBase) === 0) {
                return mediaBase + url.slice(currentBase.length);
            }
            return url;
        };
        document.querySelectorAll('img').forEach(function(img) {
            var src = img.getAttribute('src');
            if (src) {
                var newSrc = fix(src.trim());
                if (newSrc !== src) {
                    img.src = newSrc;
                }
            }
            var srcset = img.getAttribute('srcset');
            if (srcset) {
                var parts = srcset.split(',').map(function(part) {
                    var trimmed = part.trim();
                    var space = trimmed.indexOf(' ');
                    var url = space > 0 ? trimmed.slice(0, space).trim() : trimmed;
                    var rest = space > 0 ? trimmed.slice(space) : '';
                    var newUrl = fix(url);
                    return newUrl + (rest ? ' ' + rest : '');
                });
                var newSrcset = parts.join(', ');
                if (newSrcset !== srcset) {
                    img.setAttribute('srcset', newSrcset);
                }
            }
        });
    }

    /**
     * Initialize lazy loading for images
     */
    function initLazyLoading() {
        const images = document.querySelectorAll('img[loading="lazy"][data-src]');
        images.forEach(img => {
            img.src = img.dataset.src;
        });
    }

    /**
     * Initialize smooth scroll
     */
    function initSmoothScroll() {
        // Smooth scroll for anchor links
        $('a[href^="#"]').on('click', function(e) {
            const target = $(this.getAttribute('href'));
            if (target.length) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: target.offset().top - 80
                }, 600);
            }
        });
    }

    /**
     * Initialize accessibility features
     */
    function initAccessibility() {
        // Keyboard navigation for mobile menu
        $('#mobile-menu-button').on('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleMobileMenu();
            }
        });

        // Focus trap for mobile menu drawer
        $(document).on('keydown', '#mobile-menu-drawer', function(e) {
            if (e.key === 'Escape') {
                const drawer = document.getElementById('mobile-menu-drawer');
                const button = document.getElementById('mobile-menu-button');
                if (drawer && !drawer.classList.contains('hidden')) {
                    toggleMobileMenu();
                    if (button) button.focus();
                }
            }
        });
    }

    /**
     * Initialize performance optimizations
     */
    function initPerformanceOptimizations() {
        // Reserved for future runtime hooks (LCP preloading handled server-side in wp_head)
    }

    // Expose global functions
    window.chrysoberylInit = {
        lazyLoading: initLazyLoading,
        smoothScroll: initSmoothScroll,
        accessibility: initAccessibility
    };

})(jQuery);
