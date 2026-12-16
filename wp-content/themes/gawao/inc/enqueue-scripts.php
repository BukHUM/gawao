<?php
/**
 * Enqueue scripts and styles
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue theme scripts and styles
 */
function chrysoberyl_enqueue_assets()
{
    $version = chrysoberyl_get_theme_version();

    // Google Fonts: Google Sans (400,500,700) + Noto Sans Thai (400–700)
    wp_enqueue_style(
        'chrysoberyl-google-fonts',
        'https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap',
        array(),
        null
    );

    // Font Awesome
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
        array(),
        '6.4.0'
    );

    // Tailwind CSS (local build – no CDN)
    $tailwind_css = get_template_directory() . '/assets/css/tailwind.css';
    $custom_deps = array();
    if (file_exists($tailwind_css)) {
        wp_enqueue_style(
            'chrysoberyl-tailwind',
            get_template_directory_uri() . '/assets/css/tailwind.css',
            array(),
            filemtime($tailwind_css)
        );
        $custom_deps[] = 'chrysoberyl-tailwind';
    }

    // Custom CSS (use minified build only when it is at least as new as custom.css)
    $custom_css_min  = get_template_directory() . '/assets/css/custom.min.css';
    $custom_css_src  = get_template_directory() . '/assets/css/custom.css';
    $use_min_css     = ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG )
        && file_exists( $custom_css_min )
        && ( ! file_exists( $custom_css_src ) || filemtime( $custom_css_min ) >= filemtime( $custom_css_src ) );
    $custom_css_file = $use_min_css ? $custom_css_min : $custom_css_src;
    $custom_css_uri  = $use_min_css
        ? get_template_directory_uri() . '/assets/css/custom.min.css'
        : get_template_directory_uri() . '/assets/css/custom.css';

    if (file_exists($custom_css_file)) {
        wp_enqueue_style(
            'chrysoberyl-custom',
            $custom_css_uri,
            $custom_deps,
            filemtime($custom_css_file)
        );
    }

    // Prism.js – load ONLY on singular posts/pages that actually contain code blocks
    $has_code_blocks = false;
    if (is_singular()) {
        $current_post = get_post();
        if ($current_post && !empty($current_post->post_content)) {
            $has_code_blocks = (
                strpos($current_post->post_content, '<pre') !== false ||
                strpos($current_post->post_content, 'language-') !== false ||
                has_block('core/code', $current_post)
            );
        }
    }

    if ($has_code_blocks) {
        wp_enqueue_style(
            'prism-tomorrow',
            'https://cdn.jsdelivr.net/npm/prismjs@1.29.0/themes/prism-tomorrow.min.css',
            array(),
            '1.29.0'
        );
        wp_enqueue_script(
            'prism-core',
            'https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-core.min.js',
            array(),
            '1.29.0',
            true
        );
        wp_enqueue_script(
            'prism-autoloader',
            'https://cdn.jsdelivr.net/npm/prismjs@1.29.0/plugins/autoloader/prism-autoloader.min.js',
            array('prism-core'),
            '1.29.0',
            true
        );
        wp_add_inline_script(
            'prism-autoloader',
            "document.addEventListener('DOMContentLoaded',function(){if(window.Prism&&Prism.plugins&&Prism.plugins.autoloader){Prism.plugins.autoloader.languages_path='https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/';}var c=document.querySelector('.chrysoberyl-article-content,.prose');if(window.Prism&&c){Prism.highlightAllUnder(c);}else if(window.Prism){Prism.highlightAll();}var pres=document.querySelectorAll('.chrysoberyl-article-content pre, .prose pre');pres.forEach(function(pre){var code=pre.querySelector('code');var cls=(pre.className||'')+' '+(code?code.className:'');var m=cls.match(/language-([a-z0-9+#-]+)/i);if(m&&!pre.getAttribute('data-lang')){pre.setAttribute('data-lang',m[1].toLowerCase());}});});",
            'after'
        );
    }

    // Print styles
    $print_css_file = get_template_directory() . '/assets/css/print.css';
    if (file_exists($print_css_file)) {
        wp_enqueue_style(
            'chrysoberyl-print',
            get_template_directory_uri() . '/assets/css/print.css',
            array(),
            filemtime($print_css_file),
            'print'
        );
    }

    // Main & Custom JavaScript (prefer minified builds when available)
    $use_min_js   = ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG );
    $main_js_min  = get_template_directory() . '/assets/js/main.min.js';
    $main_js_src  = get_template_directory() . '/assets/js/main.js';
    $main_js_file = ( $use_min_js && file_exists( $main_js_min ) ) ? $main_js_min : $main_js_src;
    $main_js_uri  = ( $use_min_js && file_exists( $main_js_min ) )
        ? get_template_directory_uri() . '/assets/js/main.min.js'
        : get_template_directory_uri() . '/assets/js/main.js';

    if (file_exists($main_js_file)) {
        wp_enqueue_script(
            'chrysoberyl-main',
            $main_js_uri,
            array('jquery'),
            filemtime($main_js_file),
            true
        );

        $custom_js_min  = get_template_directory() . '/assets/js/custom.min.js';
        $custom_js_src  = get_template_directory() . '/assets/js/custom.js';
        $custom_js_file = ( $use_min_js && file_exists( $custom_js_min ) ) ? $custom_js_min : $custom_js_src;
        $custom_js_uri  = ( $use_min_js && file_exists( $custom_js_min ) )
            ? get_template_directory_uri() . '/assets/js/custom.min.js'
            : get_template_directory_uri() . '/assets/js/custom.js';

        if (file_exists($custom_js_file)) {
            wp_enqueue_script(
                'chrysoberyl-custom',
                $custom_js_uri,
                array('chrysoberyl-main'),
                filemtime($custom_js_file),
                true
            );
        }
    }

    // Add defer attribute for non-critical scripts
    add_filter('script_loader_tag', 'chrysoberyl_add_defer_to_scripts', 10, 2);

    // Localize script for AJAX
    $search_enabled = get_option('chrysoberyl_search_enabled', '1');
    $search_suggestions_enabled = get_option('chrysoberyl_search_suggestions_enabled', '1');
    $search_live_enabled = get_option('chrysoberyl_search_live_enabled', '1');
    $search_debounce = get_option('chrysoberyl_search_debounce', 300);
    $search_min_length = get_option('chrysoberyl_search_min_length', 2);
    $search_suggestions_style = get_option('chrysoberyl_search_suggestions_style', 'dropdown');
    $search_placeholder = function_exists('chrysoberyl_get_option_ml')
        ? chrysoberyl_get_option_ml('search_placeholder', __('พิมพ์คำค้นหา...', 'gawao'))
        : get_option('chrysoberyl_search_placeholder', __('พิมพ์คำค้นหา...', 'gawao'));

    $active_search_home = function_exists('pll_home_url') ? trailingslashit(pll_home_url()) : home_url('/');
    $active_lang_slug   = function_exists('pll_current_language') ? (string) pll_current_language('slug') : '';

    wp_localize_script('chrysoberyl-main', 'chrysoberylAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('chrysoberyl-nonce'),
        'lang' => $active_lang_slug,
        'searchUrl' => $active_search_home . '?s=',
        'load_more_label' => __( 'โหลดข่าวเพิ่มเติม', 'gawao' ),
        'load_more_loading' => __( 'กำลังโหลด...', 'gawao' ),
        'i18n' => array(
            'searching'    => __( 'กำลังค้นหา...', 'gawao' ),
            'no_results'   => __( 'ไม่พบผลการค้นหา', 'gawao' ),
            'search_error' => __( 'Too many requests. Please try again later.', 'gawao' ),
            'no_headings'  => __( 'ไม่พบข่าว', 'gawao' ),
            'copy'         => ( function_exists( 'gawao_get_active_lang_slug' ) && gawao_get_active_lang_slug() === 'vi' ) ? 'Sao chép' : ( ( function_exists( 'gawao_get_active_lang_slug' ) && gawao_get_active_lang_slug() === 'th' ) ? 'คัดลอก' : 'Copy' ),
            'copied'       => ( function_exists( 'gawao_get_active_lang_slug' ) && gawao_get_active_lang_slug() === 'vi' ) ? 'Đã sao chép!' : ( ( function_exists( 'gawao_get_active_lang_slug' ) && gawao_get_active_lang_slug() === 'th' ) ? 'คัดลอกแล้ว!' : 'Copied!' ),
        ),
        'search' => array(
            'enabled' => $search_enabled === '1',
            'suggestions_enabled' => $search_suggestions_enabled === '1',
            'live_enabled' => $search_live_enabled === '1',
            'debounce' => absint($search_debounce),
            'min_length' => absint($search_min_length),
            'style' => $search_suggestions_style,
            'placeholder' => $search_placeholder,
        ),
    ));

    // Comment reply script (only on single posts with comments)
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
}
add_action('wp_enqueue_scripts', 'chrysoberyl_enqueue_assets');

/**
 * Output early resource hints (preconnect/dns-prefetch) so the browser can connect to third-party origins before CSS/JS requests.
 * Reduces latency for Google Fonts and Font Awesome CDN – improves PageSpeed "Reduce initial server response time" and LCP.
 */
function chrysoberyl_early_resource_hints()
{
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>' . "\n";
}
add_action('wp_head', 'chrysoberyl_early_resource_hints', 0);

/**
 * Remove unnecessary WordPress core head clutter & frontend bloat (emojis, dashicons for guests, RSD/WLW/shortlink).
 */
function gawao_cleanup_wp_frontend_bloat()
{
    if (is_admin()) {
        return;
    }

    // Remove WP Emoji script & styles (modern devices render native emojis)
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter('emoji_svg_url', '__return_false');

    // Remove legacy head links
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'wp_shortlink_wp_head', 10);
}
add_action('init', 'gawao_cleanup_wp_frontend_bloat');

/**
 * Remove jquery-migrate on public frontend to save a blocking request & JS parse time.
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function gawao_dequeue_jquery_migrate($scripts)
{
    if (!is_admin() && isset($scripts->registered['jquery'])) {
        $script = $scripts->registered['jquery'];
        if (!empty($script->deps)) {
            $script->deps = array_diff($script->deps, array('jquery-migrate'));
        }
    }
}
add_action('wp_default_scripts', 'gawao_dequeue_jquery_migrate');

/**
 * Dequeue unnecessary frontend plugin/core assets for logged-out visitors:
 * - Dashicons (unused on public frontend)
 * - AIOS remove-weak-pw.js (loaded on blog posts even with no password form)
 */
function gawao_dequeue_unused_frontend_assets()
{
    if (is_admin() || is_user_logged_in()) {
        return;
    }

    wp_deregister_style('dashicons');

    global $wp_scripts;
    if ($wp_scripts instanceof WP_Scripts && !empty($wp_scripts->registered)) {
        foreach ($wp_scripts->registered as $handle => $dep) {
            if (!empty($dep->src) && strpos((string) $dep->src, 'remove-weak-pw') !== false) {
                wp_dequeue_script($handle);
                wp_deregister_script($handle);
            }
        }
    }
}
add_action('wp_enqueue_scripts', 'gawao_dequeue_unused_frontend_assets', 999);

/**
 * Preload LCP image (hero image) with responsive imagesrcset/imagesizes so mobile
 * doesn't double-download the desktop 1920px file alongside the srcset variant.
 */
function chrysoberyl_preload_lcp_image()
{
    $thumb_id = 0;
    $sizes    = '(max-width: 1024px) 100vw, 1200px';

    if (is_singular('post') && has_post_thumbnail()) {
        $thumb_id = (int) get_post_thumbnail_id(get_queried_object_id());
    } elseif (is_front_page() || is_home() || is_archive()) {
        if (is_home() && get_option('chrysoberyl_hero_style', 'single') === 'single' && function_exists('chrysoberyl_get_hero_single_post_id')) {
            $hero_id = chrysoberyl_get_hero_single_post_id();
            if ($hero_id) {
                $thumb_id = (int) get_post_thumbnail_id($hero_id);
                $sizes    = '(max-width: 1024px) 100vw, 50vw';
            }
        }
        if (!$thumb_id && function_exists('chrysoberyl_get_first_hero_image_url')) {
            $url = chrysoberyl_get_first_hero_image_url();
            if (!empty($url)) {
                echo '<link rel="preload" as="image" href="' . esc_url($url) . '" fetchpriority="high">' . "\n";
            }
            return;
        }
    }

    if (!$thumb_id) {
        return;
    }

    $url = wp_get_attachment_image_url($thumb_id, 'chrysoberyl-hero');
    if (empty($url)) {
        return;
    }

    $srcset = wp_get_attachment_image_srcset($thumb_id, 'chrysoberyl-hero');
    $attrs  = 'rel="preload" as="image" href="' . esc_url($url) . '" fetchpriority="high"';
    if (!empty($srcset)) {
        $attrs .= ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="' . esc_attr($sizes) . '"';
    }
    echo '<link ' . $attrs . '>' . "\n";
}
add_action('wp_head', 'chrysoberyl_preload_lcp_image', 1);

/**
 * Add defer attribute to non-critical scripts (and jquery-core for logged-out frontend visitors,
 * preserving execution order before DOMContentLoaded without blocking initial HTML render).
 *
 * @param string $tag Script tag.
 * @param string $handle Script handle.
 * @return string Modified script tag.
 */
function chrysoberyl_add_defer_to_scripts($tag, $handle)
{
    if (is_admin()) {
        return $tag;
    }

    $defer_scripts = array('chrysoberyl-main', 'chrysoberyl-custom', 'prism-core', 'prism-autoloader');
    if (!is_user_logged_in()) {
        $defer_scripts[] = 'jquery-core';
        $defer_scripts[] = 'jquery';
    }

    if (in_array($handle, $defer_scripts, true)) {
        if (strpos($tag, ' defer') === false && strpos($tag, ' async') === false) {
            $tag = str_replace(' src=', ' defer src=', $tag);
        }
    }

    return $tag;
}

/**
 * Load Google Fonts CSS asynchronously to reduce render-blocking.
 * Preconnect links are already emitted by chrysoberyl_early_resource_hints().
 */
function chrysoberyl_google_fonts_async($tag, $handle, $href, $media)
{
    if ('chrysoberyl-google-fonts' !== $handle) {
        return $tag;
    }
    $async_tag = '<link rel="preload" as="style" href="' . esc_url($href) . '" onload="this.onload=null;this.rel=\'stylesheet\'">' . "\n";
    $async_tag .= '<noscript><link rel="stylesheet" href="' . esc_url($href) . '" media="' . esc_attr($media ?: 'all') . '"></noscript>';
    return $async_tag;
}
add_filter('style_loader_tag', 'chrysoberyl_google_fonts_async', 5, 4);

/**
 * Load Font Awesome asynchronously so it doesn't block FCP (improves mobile PageSpeed).
 *
 * @param string $tag   Link tag.
 * @param string $handle Style handle.
 * @param string $href  Style URL.
 * @param string $media Media attribute.
 * @return string Modified link tag.
 */
function chrysoberyl_font_awesome_async($tag, $handle, $href, $media)
{
    if ('font-awesome' !== $handle) {
        return $tag;
    }
    $tag = '<link rel="preload" as="style" href="' . esc_url($href) . '" onload="this.onload=null;this.rel=\'stylesheet\'">' . "\n";
    $tag .= '<noscript><link rel="stylesheet" href="' . esc_url($href) . '" media="' . esc_attr($media ?: 'all') . '"></noscript>';
    return $tag;
}
add_filter('style_loader_tag', 'chrysoberyl_font_awesome_async', 10, 4);

/**
 * Enqueue admin styles and scripts
 */
function chrysoberyl_enqueue_admin_styles($hook)
{
    // Load on post list and edit screens
    if (in_array($hook, array('post.php', 'post-new.php', 'edit.php'))) {
        wp_enqueue_style(
            'chrysoberyl-admin',
            get_template_directory_uri() . '/assets/css/admin.css',
            array(),
            filemtime(get_template_directory() . '/assets/css/admin.css')
        );

        // Add inline CSS for post list table column widths
        if ('edit.php' === $hook) {
            $custom_css = '
            #posts-filter .wp-list-table,
            #posts-filter .widefat {
                table-layout: auto !important;
            }
            #posts-filter .wp-list-table th.column-title,
            #posts-filter .wp-list-table td.column-title {
                width: 50% !important;
                min-width: 400px !important;
                max-width: none !important;
            }
            .wp-list-table th.column-title,
            .wp-list-table td.column-title {
                width: 50% !important;
                min-width: 400px !important;
                max-width: none !important;
            }
            ';
            wp_add_inline_style('chrysoberyl-admin', $custom_css);

            // Hover large thumbnail preview popover on Posts/Pages list
            wp_add_inline_script('jquery', '
                jQuery(function($) {
                    var $pop = $("<div class=\"gawao-admin-thumb-popover\" aria-hidden=\"true\"><img alt=\"\" /><div class=\"gawao-admin-thumb-popover-caption\"></div></div>").appendTo("body");
                    var $img = $pop.find("img");
                    var $cap = $pop.find(".gawao-admin-thumb-popover-caption");
                    function positionPop(rect) {
                        var gap = 14;
                        var popW = 380;
                        var popH = 268;
                        var left = rect.right + gap;
                        if (left + popW > window.innerWidth - 16) {
                            left = Math.max(16, rect.left - popW - gap);
                        }
                        var top = rect.top - 16;
                        if (top + popH > window.innerHeight - 16) {
                            top = Math.max(40, window.innerHeight - popH - 16);
                        }
                        if (top < 40) top = 40;
                        $pop.css({ left: left + "px", top: top + "px" });
                    }
                    $(document).on("mouseenter focusin", ".gawao-admin-thumb-link", function() {
                        var url = $(this).data("preview-url");
                        if (!url) return;
                        $img.attr("src", url);
                        $cap.text($(this).data("preview-title") || "");
                        positionPop(this.getBoundingClientRect());
                        $pop.addClass("is-visible");
                    }).on("mouseleave focusout", ".gawao-admin-thumb-link", function() {
                        $pop.removeClass("is-visible");
                    });
                    $(window).on("scroll", function() {
                        $pop.removeClass("is-visible");
                    });
                });
            ');
        }
    }

    // Load Google Sans + Noto Sans Thai on all Gawao admin pages
    if (strpos($hook, 'chrysoberyl') !== false) {
        wp_enqueue_style(
            'gawao-admin-fonts',
            'https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap',
            array(),
            null
        );
    }

    // Load on theme settings page
    if (strpos($hook, 'chrysoberyl-settings') !== false) {
        wp_enqueue_style(
            'chrysoberyl-admin',
            get_template_directory_uri() . '/assets/css/admin.css',
            array('gawao-admin-fonts'),
            filemtime(get_template_directory() . '/assets/css/admin.css')
        );

        // Enqueue WordPress media uploader with proper dependencies
        wp_enqueue_media();

        // Enqueue jQuery and jQuery UI Sortable for widget order
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');

        // Localize script for AJAX (must be array)
        wp_localize_script('jquery', 'chrysoberylAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('chrysoberyl_settings_nonce'),
        ));
    }
}
add_action('admin_enqueue_scripts', 'chrysoberyl_enqueue_admin_styles');

