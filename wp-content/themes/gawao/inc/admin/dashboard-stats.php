<?php
/**
 * Gawao Editorial Dashboard for WordPress Admin (/wp-admin/index.php)
 *
 * Displays essential multilingual, scheduling, content health, and system stats
 * immediately when the Gawao theme is active.
 *
 * @package Gawao
 * @since 1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Simple bilingual helper for dashboard UI (English default, Thai when admin locale is Thai).
 *
 * @param string $en English label.
 * @param string $th Thai label.
 * @return string
 */
function gawao_dash_t($en, $th)
{
    static $is_th = null;
    if (null === $is_th) {
        $locale = function_exists('determine_locale') ? determine_locale() : get_user_locale();
        $is_th  = (strpos((string) $locale, 'th') === 0);
    }
    return $is_th ? $th : $en;
}

/**
 * Check if Gawao Editorial Dashboard is enabled.
 */
function gawao_is_editorial_dashboard_enabled()
{
    return get_option('chrysoberyl_dashboard_stats_enabled', '1') === '1';
}

/**
 * Clear cached dashboard stats when posts or statuses change.
 */
function gawao_clear_dashboard_stats_cache()
{
    delete_transient('gawao_dashboard_stats_v1');
}
add_action('save_post', 'gawao_clear_dashboard_stats_cache');
add_action('delete_post', 'gawao_clear_dashboard_stats_cache');
add_action('transition_post_status', 'gawao_clear_dashboard_stats_cache');

/**
 * Handle manual refresh button on the dashboard.
 */
function gawao_handle_dashboard_refresh()
{
    if (
        isset($_GET['gawao_refresh_dash']) &&
        $_GET['gawao_refresh_dash'] === '1' &&
        isset($_GET['_wpnonce']) &&
        wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'gawao_refresh_dash') &&
        current_user_can('edit_posts')
    ) {
        gawao_clear_dashboard_stats_cache();
        wp_safe_redirect(admin_url('index.php'));
        exit;
    }
}
add_action('admin_init', 'gawao_handle_dashboard_refresh');

/**
 * Add body class on /wp-admin/index.php when Gawao Dashboard is active.
 */
function gawao_dashboard_admin_body_class($classes)
{
    if (!gawao_is_editorial_dashboard_enabled() || !current_user_can('edit_posts')) {
        return $classes;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->id === 'dashboard') {
        $classes .= ' gawao-has-dashboard';
        if (get_option('chrysoberyl_dashboard_hide_default_widgets', '1') === '1') {
            $classes .= ' gawao-clean-screen-meta';
        }
    }
    return $classes;
}
add_filter('admin_body_class', 'gawao_dashboard_admin_body_class');

/**
 * Hide the WordPress "Screen Options" tab on Dashboard when using Gawao's clean Editorial Dashboard.
 * (Other admin pages like Posts/Pages/Menus remain completely unaffected.)
 */
function gawao_hide_dashboard_screen_options($show_screen, $screen)
{
    if (
        $screen &&
        $screen->id === 'dashboard' &&
        gawao_is_editorial_dashboard_enabled() &&
        get_option('chrysoberyl_dashboard_hide_default_widgets', '1') === '1'
    ) {
        return false;
    }
    return $show_screen;
}
add_filter('screen_options_show_screen', 'gawao_hide_dashboard_screen_options', 10, 2);

/**
 * Enqueue Google Sans + dashboard.css only on /wp-admin/index.php.
 */
function gawao_enqueue_dashboard_assets($hook)
{
    if ($hook !== 'index.php' || !gawao_is_editorial_dashboard_enabled() || !current_user_can('edit_posts')) {
        return;
    }

    wp_enqueue_style(
        'gawao-admin-fonts',
        'https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap',
        array(),
        null
    );

    $css_file = get_template_directory() . '/assets/css/dashboard.css';
    if (file_exists($css_file)) {
        wp_enqueue_style(
            'gawao-dashboard-stats',
            get_template_directory_uri() . '/assets/css/dashboard.css',
            array('gawao-admin-fonts'),
            filemtime($css_file)
        );
    }
}
add_action('admin_enqueue_scripts', 'gawao_enqueue_dashboard_assets');

/**
 * Hide noisy default WordPress dashboard widgets when enabled.
 */
function gawao_setup_clean_wp_dashboard()
{
    if (!gawao_is_editorial_dashboard_enabled()) {
        return;
    }

    // Remove default WordPress Welcome panel
    remove_action('welcome_panel', 'wp_welcome_panel');

    if (get_option('chrysoberyl_dashboard_hide_default_widgets', '1') === '1') {
        remove_meta_box('dashboard_primary', 'dashboard', 'side');       // WP Events & News
        remove_meta_box('dashboard_quick_press', 'dashboard', 'side');   // Quick Draft
        remove_meta_box('dashboard_right_now', 'dashboard', 'normal');   // At a Glance
        remove_meta_box('dashboard_activity', 'dashboard', 'normal');    // Activity
        remove_meta_box('dashboard_site_health', 'dashboard', 'normal'); // Site Health Status
    }
}
add_action('wp_dashboard_setup', 'gawao_setup_clean_wp_dashboard', 99);

/**
 * Collect all dashboard stats (direct SQL so Polylang admin bar filter doesn't skew site-wide totals).
 * Cached in transient for 5 minutes.
 *
 * @return array
 */
function gawao_get_dashboard_stats()
{
    $cache_key = 'gawao_dashboard_stats_v1';
    $cached    = get_transient($cache_key);
    if (is_array($cached)) {
        return $cached;
    }

    global $wpdb;
    $now_gmt   = gmdate('Y-m-d H:i:s');
    $now_local = current_time('mysql');

    // 1. Post status counts
    $status_rows = $wpdb->get_results(
        "SELECT post_status, COUNT(ID) AS cnt
         FROM {$wpdb->posts}
         WHERE post_type = 'post'
           AND post_status IN ('publish', 'future', 'draft', 'pending')
         GROUP BY post_status"
    );
    $counts = array(
        'publish' => 0,
        'future'  => 0,
        'draft'   => 0,
        'pending' => 0,
    );
    foreach ((array) $status_rows as $row) {
        $counts[$row->post_status] = (int) $row->cnt;
    }

    // Pages & Categories totals (useful fallback when single-language)
    $pages_published = (int) $wpdb->get_var(
        "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish'"
    );
    $categories_count = (int) wp_count_terms(array('taxonomy' => 'category', 'hide_empty' => true));

    // 2. Publishing momentum (last 7 & 30 days)
    $since_7d  = gmdate('Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS);
    $since_30d = gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS);
    $pub_7d    = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_date_gmt >= %s",
            $since_7d
        )
    );
    $pub_30d = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_date_gmt >= %s",
            $since_30d
        )
    );

    // 3. Scheduled Queue summary (next date, farthest date, missed schedule count)
    $sched_agg = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT
                MIN(CASE WHEN post_date_gmt >= %s THEN post_date END) AS next_date,
                MAX(post_date) AS last_date,
                SUM(CASE WHEN post_date_gmt < %s THEN 1 ELSE 0 END) AS missed_count
             FROM {$wpdb->posts}
             WHERE post_type = 'post' AND post_status = 'future'",
            $now_gmt,
            $now_gmt
        )
    );

    $next_sched_date = ($sched_agg && !empty($sched_agg->next_date)) ? $sched_agg->next_date : '';
    $last_sched_date = ($sched_agg && !empty($sched_agg->last_date)) ? $sched_agg->last_date : '';
    $missed_count    = ($sched_agg && !empty($sched_agg->missed_count)) ? (int) $sched_agg->missed_count : 0;

    // Upcoming 8 scheduled posts (missed ones first so admin spots them immediately)
    $upcoming_rows = $wpdb->get_results(
        "SELECT ID, post_title, post_date, post_date_gmt
         FROM {$wpdb->posts}
         WHERE post_type = 'post' AND post_status = 'future'
         ORDER BY post_date_gmt ASC
         LIMIT 8"
    );

    // 4. Polylang per-language stats (if active)
    $has_polylang = function_exists('pll_languages_list') && taxonomy_exists('language');
    $languages    = array();
    $post_lang_map = array();

    if ($has_polylang) {
        $pll_objs = pll_languages_list(array('fields' => ''));
        // Aggregate post counts & farthest future date per language term_id
        $lang_sql = $wpdb->get_results(
            "SELECT t.slug,
                    SUM(CASE WHEN p.post_status = 'publish' THEN 1 ELSE 0 END) AS pub_cnt,
                    SUM(CASE WHEN p.post_status = 'future' THEN 1 ELSE 0 END) AS fut_cnt,
                    SUM(CASE WHEN p.post_status IN ('draft', 'pending') THEN 1 ELSE 0 END) AS draft_cnt,
                    MAX(CASE WHEN p.post_status = 'future' THEN p.post_date ELSE NULL END) AS max_fut_date
             FROM {$wpdb->terms} t
             INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id AND tt.taxonomy = 'language'
             LEFT JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
             LEFT JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'post' AND p.post_status IN ('publish','future','draft','pending')
             GROUP BY t.slug"
        );
        $lang_stats_by_slug = array();
        foreach ((array) $lang_sql as $ls) {
            $lang_stats_by_slug[$ls->slug] = $ls;
        }

        foreach ((array) $pll_objs as $lo) {
            if (!is_object($lo) || empty($lo->slug)) {
                continue;
            }
            $s = $lo->slug;
            $st = isset($lang_stats_by_slug[$s]) ? $lang_stats_by_slug[$s] : null;
            $languages[] = array(
                'slug'         => $s,
                'name'         => !empty($lo->name) ? $lo->name : strtoupper($s),
                'published'    => $st ? (int) $st->pub_cnt : 0,
                'scheduled'    => $st ? (int) $st->fut_cnt : 0,
                'drafts'       => $st ? (int) $st->draft_cnt : 0,
                'max_fut_date' => ($st && !empty($st->max_fut_date)) ? $st->max_fut_date : '',
            );
        }

        // Map languages for upcoming scheduled posts
        if (!empty($upcoming_rows)) {
            $u_ids = array_map('intval', wp_list_pluck($upcoming_rows, 'ID'));
            $in_sql = implode(',', $u_ids);
            $u_langs = $wpdb->get_results(
                "SELECT tr.object_id, t.slug
                 FROM {$wpdb->term_relationships} tr
                 INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id AND tt.taxonomy = 'language'
                 INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
                 WHERE tr.object_id IN ({$in_sql})"
            );
            foreach ((array) $u_langs as $ul) {
                $post_lang_map[(int) $ul->object_id] = $ul->slug;
            }
        }
    }

    // Top categories fallback (when Polylang is not active)
    $top_categories = array();
    if (!$has_polylang) {
        $cats = get_terms(array(
            'taxonomy'   => 'category',
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => 6,
            'hide_empty' => true,
        ));
        if (!is_wp_error($cats)) {
            foreach ($cats as $c) {
                $top_categories[] = array(
                    'id'    => (int) $c->term_id,
                    'name'  => $c->name,
                    'count' => (int) $c->count,
                );
            }
        }
    }

    // Format upcoming schedule items
    $upcoming = array();
    foreach ((array) $upcoming_rows as $ur) {
        $pid       = (int) $ur->ID;
        $cats      = get_the_category($pid);
        $cat_name  = !empty($cats) ? $cats[0]->name : '';
        $is_missed = ($ur->post_date_gmt < $now_gmt);
        $upcoming[] = array(
            'id'        => $pid,
            'title'     => $ur->post_title ?: gawao_dash_t('(No title)', '(ไม่มีชื่อเรื่อง)'),
            'date'      => $ur->post_date,
            'date_gmt'  => $ur->post_date_gmt,
            'lang'      => isset($post_lang_map[$pid]) ? $post_lang_map[$pid] : '',
            'category'  => $cat_name,
            'is_missed' => $is_missed,
        );
    }

    // 5. Content Health (missing thumbnail, missing excerpt)
    $missing_thumb = (int) $wpdb->get_var(
        "SELECT COUNT(p.ID)
         FROM {$wpdb->posts} p
         LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_thumbnail_id'
         WHERE p.post_type = 'post' AND p.post_status = 'publish'
           AND (pm.meta_value IS NULL OR pm.meta_value = '' OR pm.meta_value = '0')"
    );
    $missing_excerpt = (int) $wpdb->get_var(
        "SELECT COUNT(ID)
         FROM {$wpdb->posts}
         WHERE post_type = 'post' AND post_status = 'publish'
           AND (post_excerpt IS NULL OR TRIM(post_excerpt) = '')"
    );

    // Total views & Top 5 posts
    $total_views = (int) $wpdb->get_var(
        "SELECT COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)), 0)
         FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'post_views' AND p.post_type = 'post' AND p.post_status = 'publish'"
    );

    $top_rows = $wpdb->get_results(
        "SELECT p.ID, p.post_title, p.post_date, CAST(pm.meta_value AS UNSIGNED) AS views
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'post_views'
         WHERE p.post_type = 'post' AND p.post_status = 'publish' AND CAST(pm.meta_value AS UNSIGNED) > 0
         ORDER BY views DESC
         LIMIT 5"
    );
    $top_mode = 'views';
    if (empty($top_rows)) {
        $top_mode = 'recent';
        $top_rows = $wpdb->get_results(
            "SELECT ID, post_title, post_date, 0 AS views
             FROM {$wpdb->posts}
             WHERE post_type = 'post' AND post_status = 'publish'
             ORDER BY post_date DESC
             LIMIT 5"
        );
    }
    $top_posts = array();
    foreach ((array) $top_rows as $tr) {
        $top_posts[] = array(
            'id'    => (int) $tr->ID,
            'title' => $tr->post_title ?: gawao_dash_t('(No title)', '(ไม่มีชื่อเรื่อง)'),
            'date'  => $tr->post_date,
            'views' => (int) $tr->views,
        );
    }

    // Comments pending moderation
    $comment_counts   = wp_count_comments();
    $pending_comments = isset($comment_counts->moderated) ? (int) $comment_counts->moderated : 0;

    // Optional integration: Gawao Content Audit plugin stats
    $audit_stats = null;
    $audit_table = $wpdb->prefix . 'gawao_content_audit';
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $audit_table)) === $audit_table) {
        $a_row = $wpdb->get_row(
            "SELECT
                SUM(CASE WHEN index_verdict = 'PASS' THEN 1 ELSE 0 END) AS indexed_cnt,
                SUM(CASE WHEN index_verdict IN ('NEUTRAL', 'FAIL') THEN 1 ELSE 0 END) AS not_indexed_cnt,
                SUM(CASE WHEN index_verdict IN ('NEUTRAL', 'FAIL') AND COALESCE(clicks_28d, 0) = 0 AND COALESCE(impressions_28d, 0) = 0 THEN 1 ELSE 0 END) AS zombie_cnt
             FROM {$audit_table}"
        );
        if ($a_row) {
            $audit_stats = array(
                'indexed'     => (int) $a_row->indexed_cnt,
                'not_indexed' => (int) $a_row->not_indexed_cnt,
                'zombie'      => (int) $a_row->zombie_cnt,
            );
        }
    }

    // 6. System Pulse (Autoload KB, WP-Cron, SEO plugin, Dark mode)
    $autoload_kb = (float) $wpdb->get_var(
        "SELECT ROUND(SUM(LENGTH(option_value)) / 1024, 1)
         FROM {$wpdb->options}
         WHERE autoload IN ('yes', 'on', 'auto', 'auto-on')"
    );
    $wp_cron_disabled = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;

    $seo_plugin = gawao_dash_t('Built-in Schema', 'Schema ในตัวธีม');
    if (defined('RANK_MATH_VERSION')) {
        $seo_plugin = 'Rank Math SEO';
    } elseif (defined('WPSEO_VERSION')) {
        $seo_plugin = 'Yoast SEO';
    }

    $stats = array(
        'counts'           => $counts,
        'pages_published'  => $pages_published,
        'categories_count' => $categories_count,
        'pub_7d'           => $pub_7d,
        'pub_30d'          => $pub_30d,
        'next_sched_date'  => $next_sched_date,
        'last_sched_date'  => $last_sched_date,
        'missed_count'     => $missed_count,
        'upcoming'         => $upcoming,
        'has_polylang'     => $has_polylang,
        'languages'        => $languages,
        'top_categories'   => $top_categories,
        'missing_thumb'    => $missing_thumb,
        'missing_excerpt'  => $missing_excerpt,
        'total_views'      => $total_views,
        'top_mode'         => $top_mode,
        'top_posts'        => $top_posts,
        'pending_comments' => $pending_comments,
        'audit_stats'      => $audit_stats,
        'autoload_kb'      => $autoload_kb,
        'wp_cron_disabled' => $wp_cron_disabled,
        'seo_plugin'       => $seo_plugin,
        'generated_at'     => $now_local,
    );

    set_transient($cache_key, $stats, 5 * MINUTE_IN_SECONDS);
    return $stats;
}

/**
 * Format remaining days until a scheduled date string.
 *
 * @param string $mysql_date Local MySQL datetime string.
 * @return int|null Number of days (>= 0), or null if empty/past.
 */
function gawao_dash_days_until($mysql_date)
{
    if (empty($mysql_date)) {
        return null;
    }
    $target_ts = strtotime($mysql_date);
    $now_ts    = current_time('timestamp');
    if (!$target_ts || $target_ts <= $now_ts) {
        return 0;
    }
    return (int) ceil(($target_ts - $now_ts) / DAY_IN_SECONDS);
}

/**
 * Format localized short date (e.g. 25 Dec 2026).
 */
function gawao_dash_short_date($mysql_date, $with_time = false)
{
    if (empty($mysql_date)) {
        return '—';
    }
    $ts = strtotime($mysql_date);
    if (!$ts) {
        return $mysql_date;
    }
    $fmt = $with_time ? 'j M Y, H:i' : 'j M Y';
    return date_i18n($fmt, $ts);
}

/**
 * Render flag SVG using theme's Polylang helper (with clean fallback).
 */
function gawao_dash_flag($slug)
{
    if (empty($slug)) {
        return '';
    }
    if (function_exists('chrysoberyl_render_lang_flag_svg')) {
        return chrysoberyl_render_lang_flag_svg($slug, 'gawao-dash-flag-svg');
    }
    return '<span class="gawao-pill gawao-pill-slate">' . esc_html(strtoupper($slug)) . '</span>';
}

/**
 * Render the Gawao Editorial Dashboard on /wp-admin/index.php.
 */
function gawao_render_editorial_dashboard()
{
    if (!gawao_is_editorial_dashboard_enabled() || !current_user_can('edit_posts')) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'dashboard') {
        return;
    }

    $s          = gawao_get_dashboard_stats();
    $theme      = wp_get_theme(get_template());
    $theme_ver  = $theme->get('Version') ?: '1.1.0';
    $site_name  = get_bloginfo('name');
    $now_ts     = current_time('timestamp');
    $refresh_url = wp_nonce_url(admin_url('index.php?gawao_refresh_dash=1'), 'gawao_refresh_dash');

    // Queue runway badge color & label
    $days_left    = gawao_dash_days_until($s['last_sched_date']);
    $sched_count  = $s['counts']['future'];
    $sched_tone   = 'is-red';
    $sched_pill   = 'gawao-pill-red';
    if ($sched_count > 0 && $days_left !== null) {
        if ($days_left >= 7) {
            $sched_tone = 'is-green';
            $sched_pill = 'gawao-pill-green';
        } elseif ($days_left >= 2) {
            $sched_tone = 'is-amber';
            $sched_pill = 'gawao-pill-amber';
        }
    }

    // Autoload health badge
    $al_kb   = $s['autoload_kb'];
    $al_pill = 'gawao-pill-green';
    $al_note = gawao_dash_t('Healthy', 'ปกติ');
    if ($al_kb >= 800) {
        $al_pill = 'gawao-pill-red';
        $al_note = gawao_dash_t('High — Cleanup advised', 'สูง ควรล้าง');
    } elseif ($al_kb >= 600) {
        $al_pill = 'gawao-pill-amber';
        $al_note = gawao_dash_t('Moderate', 'ปานกลาง');
    }
    ?>
    <?php if (get_option('chrysoberyl_dashboard_hide_default_widgets', '1') === '1') : ?>
    <style>
        #screen-meta-links { display: none !important; float: none !important; }
        #screen-meta { margin: 0 20px 14px 0; border-radius: 12px; border: 1px solid #e5e7eb; }
    </style>
    <?php endif; ?>
    <section id="gawao-editorial-dashboard" class="gawao-dash" aria-label="<?php echo esc_attr(gawao_dash_t('Gawao Editorial Dashboard', 'แดชบอร์ดสรุปภาพรวม Gawao')); ?>">

        <!-- Header -->
        <header class="gawao-dash-header">
            <div class="gawao-dash-brand">
                <span class="gawao-dash-brand-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                </span>
                <div>
                    <h1><?php echo esc_html($site_name); ?> — <?php echo esc_html(gawao_dash_t('Editorial Overview', 'ภาพรวมเว็บไซต์')); ?></h1>
                    <p class="gawao-dash-subtitle">
                        <?php
                        printf(
                            esc_html(gawao_dash_t('Gawao Theme v%1$s · Updated %2$s', 'Gawao Theme v%1$s · อัปเดตเมื่อ %2$s')),
                            esc_html($theme_ver),
                            esc_html(gawao_dash_short_date($s['generated_at'], true))
                        );
                        ?>
                    </p>
                </div>
            </div>
            <div class="gawao-dash-actions">
                <a href="<?php echo esc_url(admin_url('post-new.php')); ?>" class="gawao-dash-btn gawao-dash-btn-primary">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <?php echo esc_html(gawao_dash_t('New Post', 'เขียนบทความใหม่')); ?>
                </a>
                <?php if (current_user_can('manage_options')) : ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=chrysoberyl-settings')); ?>" class="gawao-dash-btn">
                        <?php echo esc_html(gawao_dash_t('Theme Settings', 'ตั้งค่าธีม')); ?>
                    </a>
                <?php endif; ?>
                <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener" class="gawao-dash-btn">
                    <?php echo esc_html(gawao_dash_t('Visit Site ↗', 'ดูหน้าเว็บ ↗')); ?>
                </a>
                <a href="<?php echo esc_url($refresh_url); ?>" class="gawao-dash-btn" title="<?php echo esc_attr(gawao_dash_t('Refresh stats now', 'รีเฟรชข้อมูลทันที')); ?>" aria-label="<?php echo esc_attr(gawao_dash_t('Refresh stats now', 'รีเฟรชข้อมูลทันที')); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                </a>
                <?php if (get_option('chrysoberyl_dashboard_hide_default_widgets', '1') === '1') : ?>
                    <button type="button" id="gawao-dash-help-btn" class="gawao-dash-btn" title="<?php echo esc_attr(gawao_dash_t('WordPress Help', 'ความช่วยเหลือ')); ?>" aria-expanded="false">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <span><?php echo esc_html(gawao_dash_t('Help', 'ช่วยเหลือ')); ?></span>
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($s['missed_count'] > 0) : ?>
            <div class="gawao-dash-alert" role="alert">
                <div>
                    <strong>⚠ <?php echo esc_html(gawao_dash_t('Missed Schedule Alert:', 'แจ้งเตือนบทความเลยเวลาเผยแพร่ (Missed Schedule):')); ?></strong>
                    <?php
                    printf(
                        esc_html(gawao_dash_t('%d scheduled post(s) are past their publish time. Please check WP-Cron or publish them manually.', 'มีบทความที่ตั้งเวลาไว้ %d เรื่องเลยกำหนดเวลาแล้วยังไม่เผยแพร่ กรุณาตรวจสอบ WP-Cron หรือกดเผยแพร่ด้วยตนเอง')),
                        (int) $s['missed_count']
                    );
                    ?>
                </div>
                <a href="<?php echo esc_url(admin_url('edit.php?post_status=future&post_type=post')); ?>" class="gawao-dash-btn">
                    <?php echo esc_html(gawao_dash_t('Review Queue →', 'ตรวจสอบคิว →')); ?>
                </a>
            </div>
        <?php endif; ?>

        <!-- Zone 1: 5 KPI Summary Cards -->
        <div class="gawao-dash-kpi-grid">
            <!-- 1. Published Posts -->
            <a href="<?php echo esc_url(admin_url('edit.php?post_status=publish&post_type=post')); ?>" class="gawao-kpi-card">
                <div class="gawao-kpi-top">
                    <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Published Posts', 'บทความที่เผยแพร่แล้ว')); ?></span>
                    <span class="gawao-kpi-icon is-blue" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </span>
                </div>
                <div class="gawao-kpi-value"><?php echo esc_html(number_format_i18n($s['counts']['publish'])); ?></div>
                <div class="gawao-kpi-meta">
                    <span class="gawao-pill gawao-pill-blue">+<?php echo esc_html(number_format_i18n($s['pub_7d'])); ?> <?php echo esc_html(gawao_dash_t('this week', 'สัปดาห์นี้')); ?></span>
                    <span>· <?php echo esc_html(number_format_i18n($s['pub_30d'])); ?> / 30d</span>
                </div>
            </a>

            <!-- 2. Scheduled Queue + Runway -->
            <a href="<?php echo esc_url(admin_url('edit.php?post_status=future&post_type=post')); ?>" class="gawao-kpi-card">
                <div class="gawao-kpi-top">
                    <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Scheduled Queue', 'คิวรอเผยแพร่')); ?></span>
                    <span class="gawao-kpi-icon <?php echo esc_attr($sched_tone); ?>" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                </div>
                <div class="gawao-kpi-value"><?php echo esc_html(number_format_i18n($sched_count)); ?></div>
                <div class="gawao-kpi-meta">
                    <?php if ($sched_count > 0 && !empty($s['last_sched_date'])) : ?>
                        <span class="gawao-pill <?php echo esc_attr($sched_pill); ?>">
                            <?php echo esc_html(gawao_dash_t('Until', 'ถึง')); ?> <?php echo esc_html(gawao_dash_short_date($s['last_sched_date'])); ?>
                        </span>
                        <?php if ($days_left !== null) : ?>
                            <span>(<?php echo esc_html($days_left); ?> <?php echo esc_html(gawao_dash_t('days', 'วัน')); ?>)</span>
                        <?php endif; ?>
                    <?php else : ?>
                        <span class="gawao-pill gawao-pill-red"><?php echo esc_html(gawao_dash_t('No posts queued', 'ไม่มีคิวรอโพสต์')); ?></span>
                    <?php endif; ?>
                </div>
            </a>

            <!-- 3. Drafts & Pending -->
            <a href="<?php echo esc_url(admin_url('edit.php?post_status=draft&post_type=post')); ?>" class="gawao-kpi-card">
                <div class="gawao-kpi-top">
                    <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Drafts & Pending', 'ฉบับร่าง / รอตรวจ')); ?></span>
                    <span class="gawao-kpi-icon is-amber" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </span>
                </div>
                <div class="gawao-kpi-value"><?php echo esc_html(number_format_i18n($s['counts']['draft'] + $s['counts']['pending'])); ?></div>
                <div class="gawao-kpi-meta">
                    <span><?php echo esc_html(number_format_i18n($s['counts']['draft'])); ?> <?php echo esc_html(gawao_dash_t('drafts', 'ร่าง')); ?></span>
                    <span>· <?php echo esc_html(number_format_i18n($s['counts']['pending'])); ?> <?php echo esc_html(gawao_dash_t('pending', 'รอตรวจ')); ?></span>
                </div>
            </a>

            <!-- 4. Languages (Polylang) or Pages & Categories -->
            <?php if ($s['has_polylang']) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=mlang')); ?>" class="gawao-kpi-card">
                    <div class="gawao-kpi-top">
                        <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Active Languages', 'ภาษาที่เปิดใช้งาน')); ?></span>
                        <span class="gawao-kpi-icon is-purple" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        </span>
                    </div>
                    <div class="gawao-kpi-value"><?php echo esc_html(count($s['languages'])); ?></div>
                    <div class="gawao-flag-strip">
                        <?php foreach (array_slice($s['languages'], 0, 5) as $lg) : ?>
                            <span class="gawao-flag-chip">
                                <?php echo gawao_dash_flag($lg['slug']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php echo esc_html($lg['slug']); ?>
                            </span>
                        <?php endforeach; ?>
                        <?php if (count($s['languages']) > 5) : ?>
                            <span class="gawao-flag-chip">+<?php echo esc_html(count($s['languages']) - 5); ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php else : ?>
                <a href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=category')); ?>" class="gawao-kpi-card">
                    <div class="gawao-kpi-top">
                        <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Pages & Categories', 'หน้าเพจ & หมวดหมู่')); ?></span>
                        <span class="gawao-kpi-icon is-purple" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                        </span>
                    </div>
                    <div class="gawao-kpi-value"><?php echo esc_html(number_format_i18n($s['categories_count'])); ?></div>
                    <div class="gawao-kpi-meta">
                        <span><?php echo esc_html(gawao_dash_t('Categories', 'หมวดหมู่')); ?> · <?php echo esc_html(number_format_i18n($s['pages_published'])); ?> <?php echo esc_html(gawao_dash_t('pages', 'หน้า')); ?></span>
                    </div>
                </a>
            <?php endif; ?>

            <!-- 5. SEO Audit (if plugin active) OR Engagement & Views -->
            <?php if (is_array($s['audit_stats']) && ($s['audit_stats']['indexed'] + $s['audit_stats']['not_indexed']) > 0) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=gawao-content-audit')); ?>" class="gawao-kpi-card">
                    <div class="gawao-kpi-top">
                        <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Google Indexed', 'ติด Index Google')); ?></span>
                        <span class="gawao-kpi-icon is-green" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        </span>
                    </div>
                    <div class="gawao-kpi-value"><?php echo esc_html(number_format_i18n($s['audit_stats']['indexed'])); ?></div>
                    <div class="gawao-kpi-meta">
                        <span class="gawao-pill gawao-pill-amber"><?php echo esc_html(number_format_i18n($s['audit_stats']['not_indexed'])); ?> <?php echo esc_html(gawao_dash_t('not indexed', 'ยังไม่ติด')); ?></span>
                        <?php if ($s['audit_stats']['zombie'] > 0) : ?>
                            <span class="gawao-pill gawao-pill-red"><?php echo esc_html($s['audit_stats']['zombie']); ?> Zombie</span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php else : ?>
                <a href="<?php echo esc_url(admin_url('edit-comments.php?comment_status=moderated')); ?>" class="gawao-kpi-card">
                    <div class="gawao-kpi-top">
                        <span class="gawao-kpi-label"><?php echo esc_html(gawao_dash_t('Total Views & Comments', 'ยอดอ่าน & คอมเมนต์')); ?></span>
                        <span class="gawao-kpi-icon is-slate" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                    </div>
                    <div class="gawao-kpi-value"><?php echo esc_html(number_format_i18n($s['total_views'])); ?></div>
                    <div class="gawao-kpi-meta">
                        <?php if ($s['pending_comments'] > 0) : ?>
                            <span class="gawao-pill gawao-pill-red"><?php echo esc_html($s['pending_comments']); ?> <?php echo esc_html(gawao_dash_t('pending comments', 'คอมเมนต์รอตรวจ')); ?></span>
                        <?php else : ?>
                            <span class="gawao-pill gawao-pill-green"><?php echo esc_html(gawao_dash_t('0 pending comments', 'ไม่มีคอมเมนต์ค้าง')); ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endif; ?>
        </div>

        <!-- Zone 2: Per-Language (or Category) Breakdown + Upcoming Schedule Queue -->
        <div class="gawao-dash-grid-2">
            <!-- Left: Language Breakdown / Category Breakdown -->
            <div class="gawao-dash-card">
                <div class="gawao-dash-card-head">
                    <h2 class="gawao-dash-card-title">
                        <?php if ($s['has_polylang']) : ?>
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1a73e8" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            <?php echo esc_html(gawao_dash_t('Content & Queue by Language', 'สรุปบทความและคิวแยกตามภาษา')); ?>
                        <?php else : ?>
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1a73e8" stroke-width="2.2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                            <?php echo esc_html(gawao_dash_t('Top Categories', 'หมวดหมู่หลัก')); ?>
                        <?php endif; ?>
                    </h2>
                    <a href="<?php echo esc_url($s['has_polylang'] ? admin_url('admin.php?page=mlang') : admin_url('edit-tags.php?taxonomy=category')); ?>" class="gawao-dash-card-link">
                        <?php echo esc_html(gawao_dash_t('Manage →', 'จัดการ →')); ?>
                    </a>
                </div>

                <?php if ($s['has_polylang'] && !empty($s['languages'])) : ?>
                    <?php
                    $total_pub = max(1, (int) $s['counts']['publish']);
                    ?>
                    <table class="gawao-lang-table">
                        <thead>
                            <tr>
                                <th><?php echo esc_html(gawao_dash_t('Language', 'ภาษา')); ?></th>
                                <th><?php echo esc_html(gawao_dash_t('Published', 'เผยแพร่')); ?></th>
                                <th><?php echo esc_html(gawao_dash_t('Scheduled / Until', 'รอเผยแพร่ / ถึงวันที่')); ?></th>
                                <th><?php echo esc_html(gawao_dash_t('Drafts', 'ร่าง')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($s['languages'] as $lg) : ?>
                                <?php
                                $pct       = round(($lg['published'] / $total_pub) * 100);
                                $lg_days   = gawao_dash_days_until($lg['max_fut_date']);
                                $lg_pill   = 'gawao-pill-slate';
                                if ($lg['scheduled'] > 0) {
                                    $lg_pill = ($lg_days !== null && $lg_days >= 7) ? 'gawao-pill-green' : (($lg_days !== null && $lg_days >= 2) ? 'gawao-pill-amber' : 'gawao-pill-red');
                                }
                                ?>
                                <tr>
                                    <td style="min-width: 135px;">
                                        <div class="gawao-lang-name-cell">
                                            <?php echo gawao_dash_flag($lg['slug']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            <span><?php echo esc_html($lg['name']); ?></span>
                                        </div>
                                        <div class="gawao-lang-bar" title="<?php echo esc_attr($pct . '%'); ?>">
                                            <span style="width: <?php echo esc_attr(min(100, max(2, $pct))); ?>%;"></span>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=post&post_status=publish&lang=' . rawurlencode($lg['slug']))); ?>" class="gawao-num-link">
                                            <?php echo esc_html(number_format_i18n($lg['published'])); ?>
                                        </a>
                                        <span class="gawao-queue-date"><?php echo esc_html($pct); ?>%</span>
                                    </td>
                                    <td>
                                        <?php if ($lg['scheduled'] > 0) : ?>
                                            <a href="<?php echo esc_url(admin_url('edit.php?post_type=post&post_status=future&lang=' . rawurlencode($lg['slug']))); ?>" class="gawao-pill <?php echo esc_attr($lg_pill); ?>" style="text-decoration:none;">
                                                <?php echo esc_html($lg['scheduled']); ?> <?php echo esc_html(gawao_dash_t('queued', 'คิว')); ?>
                                            </a>
                                            <?php if (!empty($lg['max_fut_date'])) : ?>
                                                <span class="gawao-queue-date">
                                                    <?php echo esc_html(gawao_dash_t('Until', 'ถึง')); ?> <?php echo esc_html(gawao_dash_short_date($lg['max_fut_date'])); ?>
                                                    <?php if ($lg_days !== null) : ?>
                                                        (<?php echo esc_html($lg_days); ?><?php echo esc_html(gawao_dash_t('d', 'ว.')); ?>)
                                                    <?php endif; ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <span class="gawao-pill gawao-pill-slate">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=post&post_status=draft&lang=' . rawurlencode($lg['slug']))); ?>" class="gawao-num-link">
                                            <?php echo esc_html(number_format_i18n($lg['drafts'])); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif (!empty($s['top_categories'])) : ?>
                    <?php $max_cat = max(1, (int) $s['top_categories'][0]['count']); ?>
                    <table class="gawao-lang-table">
                        <thead>
                            <tr>
                                <th><?php echo esc_html(gawao_dash_t('Category', 'หมวดหมู่')); ?></th>
                                <th style="text-align:right;"><?php echo esc_html(gawao_dash_t('Posts', 'บทความ')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($s['top_categories'] as $cat) : ?>
                                <?php $pct = round(($cat['count'] / $max_cat) * 100); ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo esc_url(admin_url('edit.php?cat=' . $cat['id'])); ?>" class="gawao-num-link"><?php echo esc_html($cat['name']); ?></a>
                                        <div class="gawao-lang-bar"><span style="width: <?php echo esc_attr($pct); ?>%;"></span></div>
                                    </td>
                                    <td style="text-align:right;font-weight:700;"><?php echo esc_html(number_format_i18n($cat['count'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <div class="gawao-empty-state"><?php echo esc_html(gawao_dash_t('No published content yet.', 'ยังไม่มีข้อมูลบทความ')); ?></div>
                <?php endif; ?>
            </div>

            <!-- Right: Upcoming Scheduled Posts -->
            <div class="gawao-dash-card">
                <div class="gawao-dash-card-head">
                    <h2 class="gawao-dash-card-title">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1a73e8" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <?php echo esc_html(gawao_dash_t('Upcoming Publishing Queue', 'คิวบทความที่กำลังจะเผยแพร่')); ?>
                    </h2>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_status=future&post_type=post')); ?>" class="gawao-dash-card-link">
                        <?php echo esc_html(gawao_dash_t('View All →', 'ดูทั้งหมด →')); ?>
                    </a>
                </div>

                <?php if (!empty($s['upcoming'])) : ?>
                    <ul class="gawao-list">
                        <?php foreach ($s['upcoming'] as $item) : ?>
                            <?php
                            $item_ts = strtotime($item['date']);
                            $diff_txt = $item['is_missed']
                                ? gawao_dash_t('Missed Schedule', 'เลยกำหนดเวลา')
                                : sprintf(gawao_dash_t('in %s', 'อีก %s'), human_time_diff($now_ts, $item_ts));
                            ?>
                            <li class="gawao-list-item<?php echo $item['is_missed'] ? ' is-missed' : ''; ?>">
                                <div class="gawao-list-main">
                                    <a href="<?php echo esc_url(get_edit_post_link($item['id'])); ?>" class="gawao-list-title">
                                        <?php echo gawao_dash_flag($item['lang']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        <span><?php echo esc_html($item['title']); ?></span>
                                    </a>
                                    <div class="gawao-list-sub">
                                        <span><?php echo esc_html(gawao_dash_short_date($item['date'], true)); ?></span>
                                        <?php if (!empty($item['category'])) : ?>
                                            <span>· <?php echo esc_html($item['category']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="gawao-list-right">
                                    <span class="gawao-pill <?php echo $item['is_missed'] ? 'gawao-pill-red' : 'gawao-pill-blue'; ?>">
                                        <?php echo esc_html($diff_txt); ?>
                                    </span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <div class="gawao-empty-state">
                        <p style="margin:0 0 10px;"><?php echo esc_html(gawao_dash_t('No posts scheduled right now. Schedule upcoming articles to keep publishing consistently.', 'ยังไม่มีบทความในคิวรอเผยแพร่ ตั้งเวลาโพสต์ล่วงหน้าเพื่อให้เว็บอัปเดตสม่ำเสมอ')); ?></p>
                        <a href="<?php echo esc_url(admin_url('post-new.php')); ?>" class="gawao-dash-btn gawao-dash-btn-primary">
                            + <?php echo esc_html(gawao_dash_t('Schedule a Post', 'สร้างบทความตั้งเวลา')); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Zone 3: Content Health & Top Posts + System Pulse & Quick Links -->
        <div class="gawao-dash-grid-2">
            <!-- Left: Content Quality + Top / Recent Posts -->
            <div class="gawao-dash-card">
                <div class="gawao-dash-card-head">
                    <h2 class="gawao-dash-card-title">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1a73e8" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <?php echo esc_html(gawao_dash_t('Content Health & Highlights', 'คุณภาพคอนเทนต์ & บทความเด่น')); ?>
                    </h2>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=post')); ?>" class="gawao-dash-card-link">
                        <?php echo esc_html(gawao_dash_t('All Posts →', 'บทความทั้งหมด →')); ?>
                    </a>
                </div>

                <div class="gawao-health-grid">
                    <div class="gawao-health-box">
                        <span><?php echo esc_html(gawao_dash_t('Missing Cover Image', 'บทความไม่มีภาพปก')); ?></span>
                        <span class="gawao-pill <?php echo $s['missing_thumb'] > 0 ? 'gawao-pill-amber' : 'gawao-pill-green'; ?>">
                            <?php echo esc_html(number_format_i18n($s['missing_thumb'])); ?>
                        </span>
                    </div>
                    <div class="gawao-health-box">
                        <span><?php echo esc_html(gawao_dash_t('Missing Excerpt', 'บทความไม่มีคำโปรย')); ?></span>
                        <span class="gawao-pill <?php echo $s['missing_excerpt'] > 0 ? 'gawao-pill-amber' : 'gawao-pill-green'; ?>">
                            <?php echo esc_html(number_format_i18n($s['missing_excerpt'])); ?>
                        </span>
                    </div>
                </div>

                <p style="margin:0 0 10px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:#64748b;">
                    <?php echo esc_html($s['top_mode'] === 'views' ? gawao_dash_t('Top 5 Most Viewed', '5 บทความยอดนิยม') : gawao_dash_t('5 Latest Published', '5 บทความล่าสุด')); ?>
                </p>

                <?php if (!empty($s['top_posts'])) : ?>
                    <ul class="gawao-list">
                        <?php foreach ($s['top_posts'] as $tp) : ?>
                            <li class="gawao-list-item">
                                <div class="gawao-list-main">
                                    <a href="<?php echo esc_url(get_edit_post_link($tp['id'])); ?>" class="gawao-list-title">
                                        <span><?php echo esc_html($tp['title']); ?></span>
                                    </a>
                                    <div class="gawao-list-sub">
                                        <span><?php echo esc_html(gawao_dash_short_date($tp['date'])); ?></span>
                                        <a href="<?php echo esc_url(get_permalink($tp['id'])); ?>" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><?php echo esc_html(gawao_dash_t('View ↗', 'เปิดดู ↗')); ?></a>
                                    </div>
                                </div>
                                <div class="gawao-list-right">
                                    <?php if ($s['top_mode'] === 'views') : ?>
                                        <span class="gawao-pill gawao-pill-slate"><?php echo esc_html(number_format_i18n($tp['views'])); ?> <?php echo esc_html(gawao_dash_t('views', 'ครั้ง')); ?></span>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Right: System Pulse & Quick Shortcuts -->
            <div class="gawao-dash-card">
                <div class="gawao-dash-card-head">
                    <h2 class="gawao-dash-card-title">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1a73e8" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        <?php echo esc_html(gawao_dash_t('System Health & Quick Actions', 'สุขภาพระบบ & ทางลัด')); ?>
                    </h2>
                    <?php if (current_user_can('manage_options')) : ?>
                        <a href="<?php echo esc_url(admin_url('site-health.php')); ?>" class="gawao-dash-card-link">
                            <?php echo esc_html(gawao_dash_t('Site Health →', 'ตรวจสุขภาพเว็บ →')); ?>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="gawao-pulse-list">
                    <div class="gawao-pulse-row">
                        <span class="gawao-pulse-key"><?php echo esc_html(gawao_dash_t('WP-Cron (Auto-Publishing)', 'ระบบตั้งเวลา WP-Cron')); ?></span>
                        <span class="gawao-pulse-val">
                            <?php if ($s['wp_cron_disabled']) : ?>
                                <span class="gawao-pill gawao-pill-amber"><?php echo esc_html(gawao_dash_t('External Cron Mode', 'ปิด WP-Cron (ใช้ Server Cron)')); ?></span>
                            <?php else : ?>
                                <span class="gawao-pill gawao-pill-green"><?php echo esc_html(gawao_dash_t('Active', 'พร้อมทำงาน')); ?></span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="gawao-pulse-row">
                        <span class="gawao-pulse-key"><?php echo esc_html(gawao_dash_t('Database Autoload Size', 'ขนาด Database Autoload')); ?></span>
                        <span class="gawao-pulse-val">
                            <span><?php echo esc_html(number_format($al_kb, 1)); ?> KB</span>
                            <span class="gawao-pill <?php echo esc_attr($al_pill); ?>"><?php echo esc_html($al_note); ?></span>
                        </span>
                    </div>

                    <div class="gawao-pulse-row">
                        <span class="gawao-pulse-key"><?php echo esc_html(gawao_dash_t('SEO Integration', 'ระบบ SEO')); ?></span>
                        <span class="gawao-pulse-val">
                            <span class="gawao-pill gawao-pill-blue"><?php echo esc_html($s['seo_plugin']); ?></span>
                        </span>
                    </div>

                    <div class="gawao-pulse-row">
                        <span class="gawao-pulse-key"><?php echo esc_html(gawao_dash_t('Dark Mode Toggle', 'โหมดมืด (Dark Mode)')); ?></span>
                        <span class="gawao-pulse-val">
                            <?php if (get_option('chrysoberyl_dark_mode_enabled', '1') === '1') : ?>
                                <span class="gawao-pill gawao-pill-green"><?php echo esc_html(gawao_dash_t('Enabled', 'เปิดใช้งาน')); ?></span>
                            <?php else : ?>
                                <span class="gawao-pill gawao-pill-slate"><?php echo esc_html(gawao_dash_t('Disabled', 'ปิดใช้งาน')); ?></span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="gawao-pulse-row">
                        <span class="gawao-pulse-key"><?php echo esc_html(gawao_dash_t('Environment', 'สภาพแวดล้อมระบบ')); ?></span>
                        <span class="gawao-pulse-val">
                            WP <?php echo esc_html(get_bloginfo('version')); ?> · PHP <?php echo esc_html(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION); ?>
                        </span>
                    </div>

                    <?php if ($s['pending_comments'] > 0) : ?>
                        <div class="gawao-pulse-row">
                            <span class="gawao-pulse-key"><?php echo esc_html(gawao_dash_t('Comments Pending', 'คอมเมนต์รอตรวจสอบ')); ?></span>
                            <span class="gawao-pulse-val">
                                <a href="<?php echo esc_url(admin_url('edit-comments.php?comment_status=moderated')); ?>" class="gawao-pill gawao-pill-red" style="text-decoration:none;">
                                    <?php echo esc_html($s['pending_comments']); ?> <?php echo esc_html(gawao_dash_t('Review', 'ตรวจสอบ')); ?>
                                </a>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="gawao-quick-links">
                    <a href="<?php echo esc_url(admin_url('nav-menus.php')); ?>" class="gawao-dash-btn">
                        <?php echo esc_html(gawao_dash_t('Menus', 'จัดการเมนู')); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=chrysoberyl_faq')); ?>" class="gawao-dash-btn">
                        <?php echo esc_html(gawao_dash_t('FAQs', 'จัดการ FAQs')); ?>
                    </a>
                    <?php if (is_array($s['audit_stats'])) : ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=gawao-content-audit')); ?>" class="gawao-dash-btn">
                            <?php echo esc_html(gawao_dash_t('SEO Content Audit', 'SEO Content Audit')); ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(admin_url('upload.php')); ?>" class="gawao-dash-btn">
                        <?php echo esc_html(gawao_dash_t('Media Library', 'คลังสื่อ')); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php if (get_option('chrysoberyl_dashboard_hide_default_widgets', '1') === '1') : ?>
    <script>
    (function() {
        var btn = document.getElementById('gawao-dash-help-btn');
        if (!btn) return;
        btn.addEventListener('click', function() {
            var wpHelp = document.getElementById('contextual-help-link');
            if (wpHelp) {
                wpHelp.click();
                var expanded = wpHelp.getAttribute('aria-expanded') === 'true';
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
        });
    })();
    </script>
    <?php endif; ?>
    <?php
}
add_action('all_admin_notices', 'gawao_render_editorial_dashboard', 1);
