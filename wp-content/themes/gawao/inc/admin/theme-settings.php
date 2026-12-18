<?php
/**
 * Custom Post Types
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create main admin menu for Chrysoberyl - Theme theme
 */
function chrysoberyl_add_admin_menu()
{
    // Main menu page
    add_menu_page(
        __('Gawao - Theme', 'gawao'),
        __('Gawao - Theme', 'gawao'),
        'edit_posts',
        'chrysoberyl',
        'chrysoberyl_admin_page',
        'dashicons-admin-site-alt3',
        5
    );

    // Dashboard submenu (default page)
    add_submenu_page(
        'chrysoberyl',
        __('Dashboard', 'gawao'),
        __('Dashboard', 'gawao'),
        'edit_posts',
        'chrysoberyl',
        'chrysoberyl_admin_page'
    );

    // Theme Settings submenu
    add_submenu_page(
        'chrysoberyl',
        __('Theme Settings', 'gawao'),
        __('Theme Settings', 'gawao'),
        'manage_options',
        'chrysoberyl-settings',
        'chrysoberyl_settings_page'
    );

    // Import Demo Data submenu
    add_submenu_page(
        'chrysoberyl',
        __('Import Demo Data', 'gawao'),
        __('Import Demo Data', 'gawao'),
        'manage_options',
        'chrysoberyl-import-demo',
        'chrysoberyl_import_demo_page'
    );
}
add_action('admin_menu', 'chrysoberyl_add_admin_menu', 9);

/**
 * Add FAQ Categories submenu under Gawao - Theme (after CPT registers its FAQs submenu)
 */
function gawao_add_faq_categories_submenu()
{
    add_submenu_page(
        'chrysoberyl',
        __('FAQ Categories', 'gawao'),
        __('FAQ Categories', 'gawao'),
        'edit_posts',
        'edit-tags.php?taxonomy=faq_category&post_type=chrysoberyl_faq'
    );
}
add_action('admin_menu', 'gawao_add_faq_categories_submenu', 20);

/**
 * Keep "Gawao - Theme" menu open and highlighted on FAQ & FAQ Categories admin screens
 */
function gawao_faq_admin_parent_file($parent_file)
{
    global $current_screen;
    if ($current_screen && ($current_screen->post_type === 'chrysoberyl_faq' || $current_screen->taxonomy === 'faq_category')) {
        return 'chrysoberyl';
    }
    return $parent_file;
}
add_filter('parent_file', 'gawao_faq_admin_parent_file');

function gawao_faq_admin_submenu_file($submenu_file)
{
    global $current_screen;
    if ($current_screen && $current_screen->taxonomy === 'faq_category') {
        return 'edit-tags.php?taxonomy=faq_category&post_type=chrysoberyl_faq';
    }
    if ($current_screen && $current_screen->post_type === 'chrysoberyl_faq') {
        return 'edit.php?post_type=chrysoberyl_faq';
    }
    return $submenu_file;
}
add_filter('submenu_file', 'gawao_faq_admin_submenu_file');

/**
 * Admin page callback for Chrysoberyl - Theme menu
 */
function chrysoberyl_admin_page()
{
    // Get statistics
    $post_counts = wp_count_posts('post');
    $page_counts = wp_count_posts('page');
    $comment_count = wp_count_comments();
    $user_count = count_users();

    // Get recent posts
    $recent_posts = get_posts(array(
        'post_type' => 'post',
        'posts_per_page' => 5,
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
    ));

    // Get theme version
    $theme = wp_get_theme();
    $theme_version = $theme->get('Version');

    // Get WordPress version
    global $wp_version;

    // Get PHP version
    $php_version = PHP_VERSION;

    // Get active plugins count
    $active_plugins = get_option('active_plugins', array());
    $active_plugins_count = count($active_plugins);

    // Get memory limit
    $memory_limit = ini_get('memory_limit');

    // Get upload directory info (cached 1 hour to avoid slow recursive scan on every load)
    $upload_dir  = wp_upload_dir();
    $upload_size = get_transient('gawao_upload_dir_size');
    if (false === $upload_size) {
        $upload_size = 0;
        if (isset($upload_dir['basedir']) && is_dir($upload_dir['basedir'])) {
            $upload_size = chrysoberyl_get_directory_size($upload_dir['basedir']);
        }
        set_transient('gawao_upload_dir_size', $upload_size, HOUR_IN_SECONDS);
    }
    ?>
    <div class="wrap chrysoberyl-dashboard-wrap">
        <h1 class="chrysoberyl-dashboard-title">
            <span class="dashicons dashicons-admin-site-alt3"></span>
            <?php echo esc_html(get_admin_page_title()); ?>
        </h1>

        <div class="chrysoberyl-dashboard">
            <!-- About Theme (top) -->
            <div class="chrysoberyl-dashboard-widgets chrysoberyl-developer-credit">
                <div class="chrysoberyl-widget chrysoberyl-widget-developer">
                    <div class="chrysoberyl-widget-header">
                        <h3>
                            <span class="dashicons dashicons-groups"></span>
                            <?php _e('เกี่ยวกับธีม', 'gawao'); ?>
                        </h3>
                    </div>
                    <div class="chrysoberyl-widget-content">
                        <p class="chrysoberyl-credit-intro">
                            <?php _e('Gawao Theme is developed and maintained by', 'gawao'); ?>
                        </p>
                        <ul class="chrysoberyl-credit-list">
                            <li>
                                <span class="chrysoberyl-credit-label"><?php _e('Development team:', 'gawao'); ?></span>
                                <a href="https://tonkla.co" target="_blank"
                                    rel="noopener noreferrer"><?php echo esc_html(__('Tonkla IT', 'gawao')); ?></a>
                            </li>
                            <li>
                                <span
                                    class="chrysoberyl-credit-label"><?php _e('Official website:', 'gawao'); ?></span>
                                <a href="https://gawao.com" target="_blank"
                                    rel="noopener noreferrer">gawao.com</a>
                            </li>
                        </ul>
                        <p class="chrysoberyl-credit-license">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php _e('ธีมนี้ใช้งานได้ฟรี ตามเงื่อนไขสัญญาอนุญาตของ WordPress (GPL)', 'gawao'); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Statistics Grid -->
            <div class="chrysoberyl-dashboard-widgets">
                <!-- Content Statistics -->
                <div class="chrysoberyl-widget">
                    <div class="chrysoberyl-widget-header">
                        <h3>
                            <span class="dashicons dashicons-chart-bar"></span>
                            <?php _e('Content Statistics', 'gawao'); ?>
                        </h3>
                    </div>
                    <div class="chrysoberyl-widget-content">
                        <div class="chrysoberyl-stats-grid">
                            <div class="chrysoberyl-stat-item">
                                <div class="stat-icon" style="background: #2271b1;">
                                    <span class="dashicons dashicons-admin-post"></span>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format_i18n($post_counts->publish); ?>
                                    </div>
                                    <div class="stat-label"><?php _e('บทความ', 'gawao'); ?></div>
                                </div>
                            </div>
                            <div class="chrysoberyl-stat-item">
                                <div class="stat-icon" style="background: #00a32a;">
                                    <span class="dashicons dashicons-admin-page"></span>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format_i18n($page_counts->publish); ?>
                                    </div>
                                    <div class="stat-label"><?php _e('หน้า', 'gawao'); ?></div>
                                </div>
                            </div>
                            <div class="chrysoberyl-stat-item">
                                <div class="stat-icon" style="background: #d63638;">
                                    <span class="dashicons dashicons-admin-comments"></span>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format_i18n($comment_count->approved); ?>
                                    </div>
                                    <div class="stat-label"><?php _e('ความคิดเห็น', 'gawao'); ?></div>
                                </div>
                            </div>
                            <div class="chrysoberyl-stat-item">
                                <div class="stat-icon" style="background: #f0b849;">
                                    <span class="dashicons dashicons-admin-users"></span>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format_i18n($user_count['total_users']); ?>
                                    </div>
                                    <div class="stat-label"><?php _e('ผู้ใช้', 'gawao'); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Recent Posts & System Info -->
            <div class="chrysoberyl-dashboard-widgets">
                <!-- Recent Posts -->
                <div class="chrysoberyl-widget">
                    <div class="chrysoberyl-widget-header">
                        <h3>
                            <span class="dashicons dashicons-clock"></span>
                            <?php _e('Recent Posts', 'gawao'); ?>
                        </h3>
                    </div>
                    <div class="chrysoberyl-widget-content">
                        <?php if (!empty($recent_posts)): ?>
                            <ul class="chrysoberyl-recent-posts">
                                <?php foreach ($recent_posts as $post):
                                    setup_postdata($post); ?>
                                    <li>
                                        <a href="<?php echo get_edit_post_link($post->ID); ?>">
                                            <strong><?php echo esc_html(get_the_title($post->ID)); ?></strong>
                                            <span class="post-date">
                                                <?php echo human_time_diff(get_the_time('U', $post->ID), current_time('timestamp')) . ' ' . __('ago', 'gawao'); ?>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach;
                                wp_reset_postdata(); ?>
                            </ul>
                        <?php else: ?>
                            <p><?php _e('ยังไม่มีบทความ', 'gawao'); ?></p>
                        <?php endif; ?>
                        <p style="margin-top: 15px;">
                            <a href="<?php echo admin_url('edit.php'); ?>" class="button button-small">
                                <?php _e('ดูบทความทั้งหมด', 'gawao'); ?>
                            </a>
                            <a href="<?php echo admin_url('post-new.php'); ?>" class="button button-small">
                                <?php _e('เขียนบทความใหม่', 'gawao'); ?>
                            </a>
                        </p>
                    </div>
                </div>

                <?php if (current_user_can('manage_options')) : ?>
                <!-- System Information (Administrators only) -->
                <div class="chrysoberyl-widget">
                    <div class="chrysoberyl-widget-header">
                        <h3>
                            <span class="dashicons dashicons-info"></span>
                            <?php _e('System Information', 'gawao'); ?>
                        </h3>
                    </div>
                    <div class="chrysoberyl-widget-content">
                        <ul class="chrysoberyl-system-info">
                            <li>
                                <strong><?php _e('Theme Version:', 'gawao'); ?></strong>
                                <span><?php echo esc_html($theme_version); ?></span>
                            </li>
                            <li>
                                <strong><?php _e('WordPress Version:', 'gawao'); ?></strong>
                                <span><?php echo esc_html($wp_version); ?></span>
                            </li>
                            <li>
                                <strong><?php _e('PHP Version:', 'gawao'); ?></strong>
                                <span><?php echo esc_html($php_version); ?></span>
                            </li>
                            <li>
                                <strong><?php _e('Memory Limit:', 'gawao'); ?></strong>
                                <span><?php echo esc_html($memory_limit); ?></span>
                            </li>
                            <li>
                                <strong><?php _e('Active Plugins:', 'gawao'); ?></strong>
                                <span><?php echo number_format_i18n($active_plugins_count); ?></span>
                            </li>
                            <li>
                                <strong><?php _e('Upload Directory Size:', 'gawao'); ?></strong>
                                <span><?php echo size_format($upload_size, 2); ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <style>
        .chrysoberyl-dashboard-wrap {
            max-width: none;
            width: auto !important;
            margin: 16px 20px 32px 0;
            box-sizing: border-box;
            font-family: "Google Sans", "Noto Sans Thai", -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .chrysoberyl-dashboard-title {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chrysoberyl-dashboard-title .dashicons {
            font-size: 32px;
            width: 32px;
            height: 32px;
        }

        .chrysoberyl-dashboard-widgets {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .chrysoberyl-widget {
            background: #fff;
            border: 1px solid #ccd0d4;
            box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
            border-radius: 4px;
            overflow: hidden;
        }

        .chrysoberyl-widget-header {
            background: #f6f7f7;
            padding: 15px 20px;
            border-bottom: 1px solid #ccd0d4;
        }

        .chrysoberyl-widget-header h2,
        .chrysoberyl-widget-header h3 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
        }

        .chrysoberyl-widget-header .dashicons {
            font-size: 20px;
            width: 20px;
            height: 20px;
        }

        .chrysoberyl-widget-content {
            padding: 20px;
        }

        .chrysoberyl-stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .chrysoberyl-stat-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex-shrink: 0;
        }

        .stat-icon .dashicons {
            font-size: 24px;
            width: 24px;
            height: 24px;
        }

        .stat-info {
            flex: 1;
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #1d2327;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 13px;
            color: #646970;
            margin-top: 2px;
        }

        .chrysoberyl-stats-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .chrysoberyl-stats-list li {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f1;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chrysoberyl-stats-list li:last-child {
            border-bottom: none;
        }

        .chrysoberyl-stats-list li a {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            text-decoration: none;
            color: inherit;
        }

        .chrysoberyl-stats-list li a:hover {
            color: #2271b1;
        }

        .chrysoberyl-stats-list .dashicons {
            color: #646970;
            font-size: 18px;
            width: 18px;
            height: 18px;
        }

        .chrysoberyl-stats-list .stat-value {
            margin-left: auto;
            font-weight: bold;
            color: #2271b1;
        }

        .chrysoberyl-recent-posts {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .chrysoberyl-recent-posts li {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f1;
        }

        .chrysoberyl-recent-posts li:last-child {
            border-bottom: none;
        }

        .chrysoberyl-recent-posts li a {
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .chrysoberyl-recent-posts li a:hover {
            color: #2271b1;
        }

        .chrysoberyl-recent-posts .post-date {
            display: block;
            font-size: 12px;
            color: #646970;
            margin-top: 4px;
        }

        .chrysoberyl-system-info {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .chrysoberyl-system-info li {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chrysoberyl-system-info li:last-child {
            border-bottom: none;
        }

        .chrysoberyl-system-info strong {
            color: #1d2327;
        }

        .chrysoberyl-system-info span {
            color: #646970;
        }

        .chrysoberyl-developer-credit {
            margin-top: 20px;
        }

        .chrysoberyl-widget-developer .chrysoberyl-credit-intro {
            margin: 0 0 12px 0;
            color: #646970;
            font-size: 14px;
        }

        .chrysoberyl-credit-list {
            list-style: none;
            margin: 0 0 15px 0;
            padding: 0;
        }

        .chrysoberyl-credit-list li {
            padding: 6px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chrysoberyl-credit-label {
            color: #1d2327;
            font-weight: 600;
            min-width: 100px;
        }

        .chrysoberyl-credit-list a {
            color: #2271b1;
            text-decoration: none;
        }

        .chrysoberyl-credit-list a:hover {
            text-decoration: underline;
        }

        .chrysoberyl-credit-license {
            margin: 0;
            padding: 12px 15px;
            background: #f0f6fc;
            border-left: 4px solid #2271b1;
            color: #1d2327;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chrysoberyl-credit-license .dashicons {
            font-size: 18px;
            width: 18px;
            height: 18px;
            color: #00a32a;
        }
    </style>
    <?php
}

/**
 * Get directory size recursively
 *
 * @param string $directory Directory path.
 * @return int Size in bytes.
 */
function chrysoberyl_get_directory_size($directory)
{
    $size = 0;
    if (is_dir($directory)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($files as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
    }
    return $size;
}

/**
 * Import Demo Data page callback
 * (Moved to inc/demo-data-import.php)
 */

/**
 * Theme Settings page callback
 */
function chrysoberyl_settings_page()
{
    // Save settings
    if (isset($_POST['chrysoberyl_save_settings']) && check_admin_referer('chrysoberyl_settings_nonce')) {
        if (current_user_can('manage_options')) {
            $pll_ml = function_exists('chrysoberyl_polylang_active') && chrysoberyl_polylang_active();

            // Save logo (Polylang-aware when chrysoberyl_logo_ml[] is posted)
            if (isset($_POST['chrysoberyl_logo'])) {
                if (function_exists('chrysoberyl_theme_ml_save_logo_from_post')) {
                    chrysoberyl_theme_ml_save_logo_from_post();
                } else {
                    update_option('chrysoberyl_logo', sanitize_text_field($_POST['chrysoberyl_logo']));
                }
            }

            if (function_exists('chrysoberyl_theme_ml_save_text_options_from_post')) {
                chrysoberyl_theme_ml_save_text_options_from_post();
            }
            // Show site name next to logo
            $show_site_name = (isset($_POST['chrysoberyl_show_site_name']) && $_POST['chrysoberyl_show_site_name'] === '1') ? '1' : '0';
            update_option('chrysoberyl_show_site_name', $show_site_name);
            // Save site name style when no logo (gray vs colorful)
            if (isset($_POST['chrysoberyl_site_name_style'])) {
                $style = sanitize_text_field($_POST['chrysoberyl_site_name_style']);
                if (in_array($style, array('gray', 'google_colors'), true)) {
                    update_option('chrysoberyl_site_name_style', $style);
                }
            }
            // Save login page style (theme style vs default WordPress)
            $login_use_theme_style = (isset($_POST['chrysoberyl_login_use_theme_style']) && $_POST['chrysoberyl_login_use_theme_style'] === '1') ? '1' : '0';
            update_option('chrysoberyl_login_use_theme_style', $login_use_theme_style);

            // Save Dark Mode toggle visibility
            $dark_mode_enabled = (isset($_POST['chrysoberyl_dark_mode_enabled']) && $_POST['chrysoberyl_dark_mode_enabled'] === '1') ? '1' : '0';
            update_option('chrysoberyl_dark_mode_enabled', $dark_mode_enabled);

            // Save Lightweight PWA (Web App Manifest + Network-First Service Worker) toggle
            $gawao_pwa_enabled = (isset($_POST['gawao_pwa_enabled']) && $_POST['gawao_pwa_enabled'] === '1') ? '1' : '0';
            update_option('gawao_pwa_enabled', $gawao_pwa_enabled);

            // Save Gawao Editorial Dashboard options
            $dashboard_stats_enabled = (isset($_POST['chrysoberyl_dashboard_stats_enabled']) && $_POST['chrysoberyl_dashboard_stats_enabled'] === '1') ? '1' : '0';
            update_option('chrysoberyl_dashboard_stats_enabled', $dashboard_stats_enabled);
            $dashboard_hide_default = (isset($_POST['chrysoberyl_dashboard_hide_default_widgets']) && $_POST['chrysoberyl_dashboard_hide_default_widgets'] === '1') ? '1' : '0';
            update_option('chrysoberyl_dashboard_hide_default_widgets', $dashboard_hide_default);
            delete_transient('gawao_dashboard_stats_v1');

            // Save Gawao Security Lite options (non-autoloaded where appropriate)
            if (isset($_POST['gawao_sec_settings_present'])) {
                update_option('gawao_sec_lockout_enabled', (isset($_POST['gawao_sec_lockout_enabled']) && $_POST['gawao_sec_lockout_enabled'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_lockout_attempts', max(3, min(20, absint($_POST['gawao_sec_lockout_attempts'] ?? 5))), false);
                update_option('gawao_sec_lockout_window', max(5, min(60, absint($_POST['gawao_sec_lockout_window'] ?? 15))), false);
                update_option('gawao_sec_lockout_minutes', max(5, min(1440, absint($_POST['gawao_sec_lockout_minutes'] ?? 30))), false);

                update_option('gawao_sec_block_enum', (isset($_POST['gawao_sec_block_enum']) && $_POST['gawao_sec_block_enum'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_block_xmlrpc', (isset($_POST['gawao_sec_block_xmlrpc']) && $_POST['gawao_sec_block_xmlrpc'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_hsts', (isset($_POST['gawao_sec_hsts']) && $_POST['gawao_sec_hsts'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_hardening', (isset($_POST['gawao_sec_hardening']) && $_POST['gawao_sec_hardening'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_2fa_enabled', (isset($_POST['gawao_sec_2fa_enabled']) && $_POST['gawao_sec_2fa_enabled'] === '1') ? '1' : '0', false);

                update_option('gawao_sec_turnstile_login', (isset($_POST['gawao_sec_turnstile_login']) && $_POST['gawao_sec_turnstile_login'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_turnstile_comments', (isset($_POST['gawao_sec_turnstile_comments']) && $_POST['gawao_sec_turnstile_comments'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_turnstile_site_key', sanitize_text_field(wp_unslash($_POST['gawao_sec_turnstile_site_key'] ?? '')), false);
                if (!empty($_POST['gawao_sec_clear_turnstile_secret'])) {
                    delete_option('gawao_sec_turnstile_secret_key');
                } elseif (!empty($_POST['gawao_sec_turnstile_secret_key'])) {
                    update_option('gawao_sec_turnstile_secret_key', sanitize_text_field(wp_unslash($_POST['gawao_sec_turnstile_secret_key'])), false);
                }

                update_option('gawao_sec_tg_on_login', (isset($_POST['gawao_sec_tg_on_login']) && $_POST['gawao_sec_tg_on_login'] === '1') ? '1' : '0', false);
                update_option('gawao_sec_tg_on_lockout', (isset($_POST['gawao_sec_tg_on_lockout']) && $_POST['gawao_sec_tg_on_lockout'] === '1') ? '1' : '0', false);
                if (!empty($_POST['gawao_sec_clear_tg'])) {
                    delete_option('gawao_sec_tg_token');
                } elseif (!empty($_POST['gawao_sec_tg_token'])) {
                    update_option('gawao_sec_tg_token', sanitize_text_field(wp_unslash($_POST['gawao_sec_tg_token'])), false);
                }
                update_option('gawao_sec_tg_chat_id', sanitize_text_field(wp_unslash($_POST['gawao_sec_tg_chat_id'] ?? '')), false);
            }

            // Save Smart AdSense options
            if (isset($_POST['gawao_ads_settings_present'])) {
                update_option('gawao_ads_enabled', (isset($_POST['gawao_ads_enabled']) && $_POST['gawao_ads_enabled'] === '1') ? '1' : '0', false);
                update_option('gawao_ads_hide_admins', (isset($_POST['gawao_ads_hide_admins']) && $_POST['gawao_ads_hide_admins'] === '1') ? '1' : '0', false);
                update_option('gawao_ads_load_script', (isset($_POST['gawao_ads_load_script']) && $_POST['gawao_ads_load_script'] === '1') ? '1' : '0', false);

                $raw_pub = sanitize_text_field(wp_unslash($_POST['gawao_ads_pub_id'] ?? ''));
                if (preg_match('/(ca-)?(pub-\d{10,20})/i', $raw_pub, $pm)) {
                    $raw_pub = 'ca-' . strtolower($pm[2]);
                } elseif ('' !== $raw_pub) {
                    $raw_pub = trim($raw_pub);
                }
                update_option('gawao_ads_pub_id', $raw_pub, false);
                update_option('gawao_ads_label', sanitize_text_field(wp_unslash($_POST['gawao_ads_label'] ?? 'Advertisement')), false);

                update_option('gawao_ads_top_after_p', max(1, min(6, absint($_POST['gawao_ads_top_after_p'] ?? 2))), false);
                update_option('gawao_ads_mid_min_p', max(5, min(20, absint($_POST['gawao_ads_mid_min_p'] ?? 8))), false);

                foreach (array('gawao_ads_slot_top', 'gawao_ads_slot_mid', 'gawao_ads_slot_after', 'gawao_ads_slot_sidebar') as $slot_opt) {
                    $raw_slot = isset($_POST[$slot_opt]) ? wp_unslash($_POST[$slot_opt]) : '';
                    $clean_slot = function_exists('gawao_smart_ads_extract_slot_id')
                        ? gawao_smart_ads_extract_slot_id($raw_slot)
                        : preg_replace('/\D+/', '', sanitize_text_field($raw_slot));
                    update_option($slot_opt, $clean_slot, false);
                }

                // Save Homepage Layout Mode & 4 Homepage Manual AdSense Slots (v1.1.6)
                $hm_layout = sanitize_key(wp_unslash($_POST['chrysoberyl_home_layout'] ?? 'magazine'));
                if (in_array($hm_layout, array('magazine', 'classic'), true)) {
                    update_option('chrysoberyl_home_layout', $hm_layout, false);
                }
                update_option('gawao_ads_home_enabled', (isset($_POST['gawao_ads_home_enabled']) && $_POST['gawao_ads_home_enabled'] === '1') ? '1' : '0', false);
                // Auto-capture Publisher ID if user pasted a full AdSense snippet into any homepage slot while pub_id was empty
                if ('' === get_option('gawao_ads_pub_id', '')) {
                    foreach (array('gawao_ads_home_1', 'gawao_ads_home_2', 'gawao_ads_home_3', 'gawao_ads_home_4') as $hchk) {
                        $hraw = isset($_POST[$hchk]) ? (string) wp_unslash($_POST[$hchk]) : '';
                        if (preg_match('/ca-pub-\d{10,20}/i', $hraw, $hpm)) {
                            update_option('gawao_ads_pub_id', strtolower($hpm[0]), false);
                            break;
                        }
                    }
                }
                foreach (array('gawao_ads_home_1', 'gawao_ads_home_2', 'gawao_ads_home_3', 'gawao_ads_home_4') as $hslot_opt) {
                    $raw_hslot = isset($_POST[$hslot_opt]) ? wp_unslash($_POST[$hslot_opt]) : '';
                    $clean_hslot = function_exists('gawao_smart_ads_extract_home_slot')
                        ? gawao_smart_ads_extract_home_slot($raw_hslot)
                        : preg_replace('/\D+/', '', sanitize_text_field($raw_hslot));
                    update_option($hslot_opt, $clean_hslot, false);
                }
            }

            // Save Language Switcher behavior on untranslated posts
            if (isset($_POST['chrysoberyl_lang_switcher_mode'])) {
                $lang_mode = sanitize_key($_POST['chrysoberyl_lang_switcher_mode']);
                if (in_array($lang_mode, array('smart', 'hide_untranslated'), true)) {
                    update_option('chrysoberyl_lang_switcher_mode', $lang_mode);
                }
            }

            // Save pagination type
            if (isset($_POST['chrysoberyl_pagination_type'])) {
                $pagination_type = sanitize_text_field($_POST['chrysoberyl_pagination_type']);
                if (in_array($pagination_type, array('pagination', 'load_more'), true)) {
                    update_option('chrysoberyl_pagination_type', $pagination_type);
                }
            }
            // Save homepage news grid columns (1–4)
            if (isset($_POST['chrysoberyl_home_news_columns'])) {
                $cols = absint($_POST['chrysoberyl_home_news_columns']);
                if ($cols >= 1 && $cols <= 4) {
                    update_option('chrysoberyl_home_news_columns', $cols);
                }
            }
            // Save hero section: display (single / slide) and number of slides
            if (isset($_POST['chrysoberyl_hero_style'])) {
                $hero_style = sanitize_text_field($_POST['chrysoberyl_hero_style']);
                if (in_array($hero_style, array('single', 'slide'), true)) {
                    update_option('chrysoberyl_hero_style', $hero_style);
                }
            }
            if (isset($_POST['chrysoberyl_hero_slides_count'])) {
                $hero_slides = absint($_POST['chrysoberyl_hero_slides_count']);
                if ($hero_slides >= 2 && $hero_slides <= 8) {
                    update_option('chrysoberyl_hero_slides_count', $hero_slides);
                }
            }

            // Save social sharing settings
            // Enable/Disable
            $social_sharing_enabled = isset($_POST['chrysoberyl_social_sharing_enabled']) ? '1' : '0';
            update_option('chrysoberyl_social_sharing_enabled', $social_sharing_enabled);

            // Show share on Post / Page
            $social_show_on_post = isset($_POST['chrysoberyl_social_show_on_post']) ? '1' : '0';
            update_option('chrysoberyl_social_show_on_post', $social_show_on_post);
            $social_show_on_page = isset($_POST['chrysoberyl_social_show_on_page']) ? '1' : '0';
            update_option('chrysoberyl_social_show_on_page', $social_show_on_page);

            // Selected platforms
            $available_platforms = array('facebook', 'twitter', 'line', 'linkedin', 'whatsapp', 'telegram', 'pinterest', 'copy_link');
            $selected_platforms = isset($_POST['chrysoberyl_social_platforms']) && is_array($_POST['chrysoberyl_social_platforms'])
                ? array_intersect($_POST['chrysoberyl_social_platforms'], $available_platforms)
                : array();
            update_option('chrysoberyl_social_platforms', $selected_platforms);

            // Display positions
            $display_positions = array();
            if (isset($_POST['chrysoberyl_social_display_single_top'])) {
                $display_positions[] = 'single_top';
            }
            if (isset($_POST['chrysoberyl_social_display_single_bottom'])) {
                $display_positions[] = 'single_bottom';
            }
            if (isset($_POST['chrysoberyl_social_display_floating'])) {
                $display_positions[] = 'floating';
            }
            update_option('chrysoberyl_social_display_positions', $display_positions);

            // Button style
            if (isset($_POST['chrysoberyl_social_button_style'])) {
                $button_style = sanitize_text_field($_POST['chrysoberyl_social_button_style']);
                if (in_array($button_style, array('icon_only', 'icon_text', 'button'), true)) {
                    update_option('chrysoberyl_social_button_style', $button_style);
                }
            }

            // Button size
            if (isset($_POST['chrysoberyl_social_button_size'])) {
                $button_size = sanitize_text_field($_POST['chrysoberyl_social_button_size']);
                if (in_array($button_size, array('small', 'medium', 'large'), true)) {
                    update_option('chrysoberyl_social_button_size', $button_size);
                }
            }

            // Icon style (branded vs mockup: เทา วงกลม hover)
            if (isset($_POST['chrysoberyl_social_icon_style'])) {
                $icon_style = sanitize_text_field($_POST['chrysoberyl_social_icon_style']);
                if (in_array($icon_style, array('branded', 'mockup'), true)) {
                    update_option('chrysoberyl_social_icon_style', $icon_style);
                }
            }

            // Twitter handle
            if (isset($_POST['chrysoberyl_twitter_handle'])) {
                $twitter_handle = sanitize_text_field($_POST['chrysoberyl_twitter_handle']);
                $twitter_handle = ltrim($twitter_handle, '@'); // Remove @ if present
                update_option('chrysoberyl_twitter_handle', $twitter_handle);
            }

            // Custom share text
            if (! ($pll_ml && ! empty($_POST['chrysoberyl_custom_share_text_ml']) && is_array($_POST['chrysoberyl_custom_share_text_ml']))) {
                if (isset($_POST['chrysoberyl_custom_share_text'])) {
                    update_option('chrysoberyl_custom_share_text', sanitize_textarea_field($_POST['chrysoberyl_custom_share_text']));
                }
            }

            // Save search settings
            // Enable/Disable
            $search_enabled = isset($_POST['chrysoberyl_search_enabled']) ? '1' : '0';
            update_option('chrysoberyl_search_enabled', $search_enabled);

            $search_suggestions_enabled = isset($_POST['chrysoberyl_search_suggestions_enabled']) ? '1' : '0';
            update_option('chrysoberyl_search_suggestions_enabled', $search_suggestions_enabled);

            $search_live_enabled = isset($_POST['chrysoberyl_search_live_enabled']) ? '1' : '0';
            update_option('chrysoberyl_search_live_enabled', $search_live_enabled);

            // Search behavior
            if (isset($_POST['chrysoberyl_search_suggestions_count'])) {
                $suggestions_count = absint($_POST['chrysoberyl_search_suggestions_count']);
                if ($suggestions_count > 0 && $suggestions_count <= 20) {
                    update_option('chrysoberyl_search_suggestions_count', $suggestions_count);
                }
            }

            if (isset($_POST['chrysoberyl_search_debounce'])) {
                $debounce = absint($_POST['chrysoberyl_search_debounce']);
                if ($debounce >= 0 && $debounce <= 2000) {
                    update_option('chrysoberyl_search_debounce', $debounce);
                }
            }

            if (isset($_POST['chrysoberyl_search_min_length'])) {
                $min_length = absint($_POST['chrysoberyl_search_min_length']);
                if ($min_length >= 1 && $min_length <= 10) {
                    update_option('chrysoberyl_search_min_length', $min_length);
                }
            }

            // Post types to search (post and page only; CPT removed)
            $available_post_types = array('post', 'page');
            $search_post_types = isset($_POST['chrysoberyl_search_post_types']) && is_array($_POST['chrysoberyl_search_post_types'])
                ? array_intersect($_POST['chrysoberyl_search_post_types'], $available_post_types)
                : array('post');
            update_option('chrysoberyl_search_post_types', $search_post_types);

            // Search fields
            $search_fields = array();
            if (isset($_POST['chrysoberyl_search_field_title'])) {
                $search_fields[] = 'title';
            }
            if (isset($_POST['chrysoberyl_search_field_content'])) {
                $search_fields[] = 'content';
            }
            if (isset($_POST['chrysoberyl_search_field_excerpt'])) {
                $search_fields[] = 'excerpt';
            }
            if (isset($_POST['chrysoberyl_search_field_categories'])) {
                $search_fields[] = 'categories';
            }
            if (isset($_POST['chrysoberyl_search_field_tags'])) {
                $search_fields[] = 'tags';
            }
            if (empty($search_fields)) {
                $search_fields = array('title', 'content'); // Default
            }
            update_option('chrysoberyl_search_fields', $search_fields);

            // Search display
            if (isset($_POST['chrysoberyl_search_suggestions_style'])) {
                $suggestions_style = sanitize_text_field($_POST['chrysoberyl_search_suggestions_style']);
                if (in_array($suggestions_style, array('dropdown', 'modal', 'fullpage'), true)) {
                    update_option('chrysoberyl_search_suggestions_style', $suggestions_style);
                }
            }

            $suggestions_display = array();
            if (isset($_POST['chrysoberyl_search_show_image'])) {
                $suggestions_display[] = 'image';
            }
            if (isset($_POST['chrysoberyl_search_show_excerpt'])) {
                $suggestions_display[] = 'excerpt';
            }

            // Save widget visibility settings
            $available_widgets = array(
                'popular_posts',
                'recent_posts',
                'trending_tags',
                'related_posts',
                'categories',
                'search',
                'social_follow',
                'most_commented',
                'archive',
                'custom_html',
            );
            if (isset($_POST['chrysoberyl_enabled_widgets']) && is_array($_POST['chrysoberyl_enabled_widgets'])) {
                $enabled_widgets = array_intersect($_POST['chrysoberyl_enabled_widgets'], $available_widgets);
            } else {
                // If no checkboxes are selected, save empty array
                $enabled_widgets = array();
            }
            update_option('chrysoberyl_enabled_widgets', $enabled_widgets);
            // Widget display order (comma-separated from hidden input)
            if (isset($_POST['chrysoberyl_widgets_order']) && is_string($_POST['chrysoberyl_widgets_order'])) {
                $order_raw = sanitize_text_field($_POST['chrysoberyl_widgets_order']);
                $order_keys = array_filter(array_map('trim', explode(',', $order_raw)));
                $allowed = array('popular_posts', 'recent_posts', 'trending_tags', 'related_posts', 'categories', 'search', 'social_follow', 'most_commented', 'archive', 'custom_html');
                $order_keys = array_values(array_intersect($order_keys, $allowed));
                if (!empty($order_keys)) {
                    update_option('chrysoberyl_widgets_order', $order_keys);
                }
            }

            // Sidebar on single post
            $sidebar_single_post_enabled = isset($_POST['chrysoberyl_sidebar_single_post_enabled']) ? '1' : '0';
            update_option('chrysoberyl_sidebar_single_post_enabled', $sidebar_single_post_enabled);
            // Author box on single post (below content, above related posts)
            $author_box_single_enabled = isset($_POST['chrysoberyl_author_box_single_enabled']) ? '1' : '0';
            update_option('chrysoberyl_author_box_single_enabled', $author_box_single_enabled);
            // Sidebar on page (static pages)
            $sidebar_single_page_enabled = isset($_POST['chrysoberyl_sidebar_single_page_enabled']) ? '1' : '0';
            update_option('chrysoberyl_sidebar_single_page_enabled', $sidebar_single_page_enabled);
            // Sidebar on homepage (hidden=0 when unchecked; when checked both sent, last wins or use array)
            $sidebar_home_raw = isset($_POST['chrysoberyl_sidebar_home_enabled']) ? $_POST['chrysoberyl_sidebar_home_enabled'] : '0';
            $is_home_enabled = ($sidebar_home_raw === '1') || (is_array($sidebar_home_raw) && in_array('1', $sidebar_home_raw, true));
            update_option('chrysoberyl_sidebar_home_enabled', $is_home_enabled ? '1' : '0');
            // Sidebar on archive (category, tag, author, date archives)
            $sidebar_archive_raw = isset($_POST['chrysoberyl_sidebar_archive_enabled']) ? $_POST['chrysoberyl_sidebar_archive_enabled'] : '0';
            $is_archive_enabled = ($sidebar_archive_raw === '1') || (is_array($sidebar_archive_raw) && in_array('1', $sidebar_archive_raw, true));
            update_option('chrysoberyl_sidebar_archive_enabled', $is_archive_enabled ? '1' : '0');

            // Floating Left Ad (skyscraper 120x600 or 160x600)
            $floating_left_ad_enabled = isset($_POST['chrysoberyl_floating_left_ad_enabled']) ? '1' : '0';
            update_option('chrysoberyl_floating_left_ad_enabled', $floating_left_ad_enabled);
            if (isset($_POST['chrysoberyl_floating_left_ad_size'])) {
                $size = sanitize_text_field($_POST['chrysoberyl_floating_left_ad_size']);
                if (in_array($size, array('120x600', '160x600'), true)) {
                    update_option('chrysoberyl_floating_left_ad_size', $size);
                }
            }
            if (isset($_POST['chrysoberyl_floating_left_ad_content'])) {
                // Allow raw HTML/script for AdSense when user can manage options (saving from Theme Settings).
                // Use manage_options so AdSense script is not stripped even if unfiltered_html is disabled.
                if (current_user_can('manage_options')) {
                    update_option('chrysoberyl_floating_left_ad_content', wp_unslash($_POST['chrysoberyl_floating_left_ad_content']));
                } else {
                    update_option('chrysoberyl_floating_left_ad_content', wp_kses_post($_POST['chrysoberyl_floating_left_ad_content']));
                }
            }

            // Save Breadcrumb settings
            $breadcrumb_enabled = isset($_POST['chrysoberyl_breadcrumb_enabled']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_enabled', $breadcrumb_enabled);

            $breadcrumb_show_on_home = isset($_POST['chrysoberyl_breadcrumb_show_on_home']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_home', $breadcrumb_show_on_home);

            $breadcrumb_show_on_single = isset($_POST['chrysoberyl_breadcrumb_show_on_single']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_single', $breadcrumb_show_on_single);

            $breadcrumb_show_on_page = isset($_POST['chrysoberyl_breadcrumb_show_on_page']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_page', $breadcrumb_show_on_page);

            $breadcrumb_show_on_category = isset($_POST['chrysoberyl_breadcrumb_show_on_category']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_category', $breadcrumb_show_on_category);

            $breadcrumb_show_on_tag = isset($_POST['chrysoberyl_breadcrumb_show_on_tag']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_tag', $breadcrumb_show_on_tag);

            $breadcrumb_show_on_author = isset($_POST['chrysoberyl_breadcrumb_show_on_author']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_author', $breadcrumb_show_on_author);

            $breadcrumb_show_on_date = isset($_POST['chrysoberyl_breadcrumb_show_on_date']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_date', $breadcrumb_show_on_date);

            $breadcrumb_show_on_search = isset($_POST['chrysoberyl_breadcrumb_show_on_search']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_search', $breadcrumb_show_on_search);

            $breadcrumb_show_on_404 = isset($_POST['chrysoberyl_breadcrumb_show_on_404']) ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_404', $breadcrumb_show_on_404);

            $breadcrumb_show_on_mobile = (isset($_POST['chrysoberyl_breadcrumb_show_on_mobile']) && $_POST['chrysoberyl_breadcrumb_show_on_mobile'] === '1') ? '1' : '0';
            update_option('chrysoberyl_breadcrumb_show_on_mobile', $breadcrumb_show_on_mobile);

            if (isset($_POST['chrysoberyl_search_show_date'])) {
                $suggestions_display[] = 'date';
            }
            if (isset($_POST['chrysoberyl_search_show_category'])) {
                $suggestions_display[] = 'category';
            }
            update_option('chrysoberyl_search_suggestions_display', $suggestions_display);

            // Search results page
            if (isset($_POST['chrysoberyl_search_results_layout'])) {
                $results_layout = sanitize_text_field($_POST['chrysoberyl_search_results_layout']);
                if (in_array($results_layout, array('list', 'grid', 'mixed'), true)) {
                    update_option('chrysoberyl_search_results_layout', $results_layout);
                }
            }

            if (isset($_POST['chrysoberyl_search_results_sort'])) {
                $results_sort = sanitize_text_field($_POST['chrysoberyl_search_results_sort']);
                if (in_array($results_sort, array('relevance', 'date_desc', 'date_asc', 'title_asc', 'title_desc'), true)) {
                    update_option('chrysoberyl_search_results_sort', $results_sort);
                }
            }

            // Search placeholder
            if (! ($pll_ml && ! empty($_POST['chrysoberyl_search_placeholder_ml']) && is_array($_POST['chrysoberyl_search_placeholder_ml']))) {
                if (isset($_POST['chrysoberyl_search_placeholder'])) {
                    update_option('chrysoberyl_search_placeholder', sanitize_text_field($_POST['chrysoberyl_search_placeholder']));
                }
            }

            // Exclude categories
            $exclude_categories = isset($_POST['chrysoberyl_search_exclude_categories']) && is_array($_POST['chrysoberyl_search_exclude_categories'])
                ? array_map('absint', $_POST['chrysoberyl_search_exclude_categories'])
                : array();
            update_option('chrysoberyl_search_exclude_categories', $exclude_categories);

            // Save Footer settings
            $footer_menu_section = (isset($_POST['chrysoberyl_footer_menu_section_enabled']) && $_POST['chrysoberyl_footer_menu_section_enabled'] === '1') ? '1' : '0';
            update_option('chrysoberyl_footer_menu_section_enabled', $footer_menu_section);
            $footer_legal_section = (isset($_POST['chrysoberyl_footer_legal_section_enabled']) && $_POST['chrysoberyl_footer_legal_section_enabled'] === '1') ? '1' : '0';
            update_option('chrysoberyl_footer_legal_section_enabled', $footer_legal_section);
            if (isset($_POST['chrysoberyl_facebook_url'])) {
                update_option('chrysoberyl_facebook_url', esc_url_raw($_POST['chrysoberyl_facebook_url']));
            }
            if (isset($_POST['chrysoberyl_twitter_url'])) {
                update_option('chrysoberyl_twitter_url', esc_url_raw($_POST['chrysoberyl_twitter_url']));
            }
            if (isset($_POST['chrysoberyl_instagram_url'])) {
                update_option('chrysoberyl_instagram_url', esc_url_raw($_POST['chrysoberyl_instagram_url']));
            }
            $footer_newsletter = (isset($_POST['chrysoberyl_footer_newsletter_enabled']) && $_POST['chrysoberyl_footer_newsletter_enabled'] === '1') ? '1' : '0';
            update_option('chrysoberyl_footer_newsletter_enabled', $footer_newsletter);
            $footer_tags = (isset($_POST['chrysoberyl_footer_tags_enabled']) && $_POST['chrysoberyl_footer_tags_enabled'] === '1') ? '1' : '0';
            update_option('chrysoberyl_footer_tags_enabled', $footer_tags);
            if (! ($pll_ml && ! empty($_POST['chrysoberyl_footer_copyright_text_ml']) && is_array($_POST['chrysoberyl_footer_copyright_text_ml']))) {
                if (isset($_POST['chrysoberyl_footer_copyright_text'])) {
                    update_option('chrysoberyl_footer_copyright_text', sanitize_textarea_field($_POST['chrysoberyl_footer_copyright_text']));
                }
            }
            $footer_column_types = array('sidebar', 'menu', 'social');
            for ($i = 1; $i <= 4; $i++) {
                $key = 'chrysoberyl_footer' . $i . '_type';
                if (isset($_POST[$key]) && in_array($_POST[$key], $footer_column_types, true)) {
                    update_option($key, sanitize_text_field($_POST[$key]));
                }
                $menu_key = 'chrysoberyl_footer' . $i . '_menu';
                if (isset($_POST[$menu_key])) {
                    update_option($menu_key, absint($_POST[$menu_key]));
                }
                $show_heading_key = 'chrysoberyl_footer' . $i . '_show_heading';
                $show_heading = (isset($_POST[$show_heading_key]) && $_POST[$show_heading_key] === '1') ? '1' : '0';
                update_option($show_heading_key, $show_heading);
                $heading_text_key = 'chrysoberyl_footer' . $i . '_heading_text';
                $heading_ml_key   = $heading_text_key . '_ml';
                if (! ($pll_ml && ! empty($_POST[$heading_ml_key]) && is_array($_POST[$heading_ml_key]))) {
                    if (isset($_POST[$heading_text_key])) {
                        update_option($heading_text_key, sanitize_text_field($_POST[$heading_text_key]));
                    }
                }
                $heading_icon_key = 'chrysoberyl_footer' . $i . '_heading_icon';
                $allowed_icons = array('', 'folder-open', 'info-circle', 'share-alt', 'link', 'list', 'sitemap', 'address-book', 'envelope', 'phone', 'map-marker-alt', 'th-large', 'bars', 'chevron-right', 'star', 'heart', 'bookmark');
                if (isset($_POST[$heading_icon_key]) && in_array($_POST[$heading_icon_key], $allowed_icons, true)) {
                    update_option($heading_icon_key, $_POST[$heading_icon_key]);
                }
            }

            // Save TOC settings
            // Enable/Disable
            $toc_enabled = isset($_POST['chrysoberyl_toc_enabled']) ? '1' : '0';
            update_option('chrysoberyl_toc_enabled', $toc_enabled);

            // Display on (Post single, Page single)
            $toc_show_on_single_post = isset($_POST['chrysoberyl_toc_show_on_single_post']) ? '1' : '0';
            update_option('chrysoberyl_toc_show_on_single_post', $toc_show_on_single_post);
            $toc_show_on_single_page = isset($_POST['chrysoberyl_toc_show_on_single_page']) ? '1' : '0';
            update_option('chrysoberyl_toc_show_on_single_page', $toc_show_on_single_page);

            $toc_mobile_enabled = isset($_POST['chrysoberyl_toc_mobile_enabled']) ? '1' : '0';
            update_option('chrysoberyl_toc_mobile_enabled', $toc_mobile_enabled);

            // Position
            if (isset($_POST['chrysoberyl_toc_position'])) {
                $toc_position = sanitize_text_field($_POST['chrysoberyl_toc_position']);
                if (in_array($toc_position, array('top', 'sidebar', 'floating'), true)) {
                    update_option('chrysoberyl_toc_position', $toc_position);
                }
            }

            // Mobile position
            // บนมือถือใช้ Sticky Dropdown เท่านั้น (ลบตัวเลือก Mobile Position ออกจากหลังบ้านแล้ว)
            update_option('chrysoberyl_toc_mobile_position', 'sticky_dropdown');

            // Heading levels
            $toc_headings = array();
            if (isset($_POST['chrysoberyl_toc_heading_h2'])) {
                $toc_headings[] = 'h2';
            }
            if (isset($_POST['chrysoberyl_toc_heading_h3'])) {
                $toc_headings[] = 'h3';
            }
            if (isset($_POST['chrysoberyl_toc_heading_h4'])) {
                $toc_headings[] = 'h4';
            }
            if (isset($_POST['chrysoberyl_toc_heading_h5'])) {
                $toc_headings[] = 'h5';
            }
            if (isset($_POST['chrysoberyl_toc_heading_h6'])) {
                $toc_headings[] = 'h6';
            }
            if (empty($toc_headings)) {
                $toc_headings = array('h2', 'h3', 'h4'); // Default
            }
            update_option('chrysoberyl_toc_headings', $toc_headings);

            // Style
            if (isset($_POST['chrysoberyl_toc_style'])) {
                $toc_style = sanitize_text_field($_POST['chrysoberyl_toc_style']);
                if (in_array($toc_style, array('simple', 'numbered', 'nested'), true)) {
                    update_option('chrysoberyl_toc_style', $toc_style);
                }
            }

            // Features
            $toc_smooth_scroll = isset($_POST['chrysoberyl_toc_smooth_scroll']) ? '1' : '0';
            update_option('chrysoberyl_toc_smooth_scroll', $toc_smooth_scroll);

            $toc_scroll_spy = isset($_POST['chrysoberyl_toc_scroll_spy']) ? '1' : '0';
            update_option('chrysoberyl_toc_scroll_spy', $toc_scroll_spy);

            $toc_collapsible = isset($_POST['chrysoberyl_toc_collapsible']) ? '1' : '0';
            update_option('chrysoberyl_toc_collapsible', $toc_collapsible);

            $toc_sticky = isset($_POST['chrysoberyl_toc_sticky']) ? '1' : '0';
            update_option('chrysoberyl_toc_sticky', $toc_sticky);

            $toc_auto_collapse_mobile = isset($_POST['chrysoberyl_toc_auto_collapse_mobile']) ? '1' : '0';
            update_option('chrysoberyl_toc_auto_collapse_mobile', $toc_auto_collapse_mobile);

            // Minimum headings count
            if (isset($_POST['chrysoberyl_toc_min_headings'])) {
                $min_headings = absint($_POST['chrysoberyl_toc_min_headings']);
                if ($min_headings >= 0 && $min_headings <= 20) {
                    update_option('chrysoberyl_toc_min_headings', $min_headings);
                }
            }

            // Custom title
            if (! ($pll_ml && ! empty($_POST['chrysoberyl_toc_title_ml']) && is_array($_POST['chrysoberyl_toc_title_ml']))) {
                if (isset($_POST['chrysoberyl_toc_title'])) {
                    update_option('chrysoberyl_toc_title', sanitize_text_field($_POST['chrysoberyl_toc_title']));
                }
            }

            echo '<div class="notice notice-success is-dismissible"><p>' . __('Settings saved successfully!', 'gawao') . '</p></div>';
        }
    }

    // Get active tab from POST, GET parameter, or default to general
    // JavaScript will handle hash-based navigation, but we can also check for tab parameter
    $active_tab = 'general';
    if (isset($_POST['chrysoberyl_active_tab'])) {
        $active_tab = sanitize_text_field($_POST['chrysoberyl_active_tab']);
    } elseif (isset($_GET['tab'])) {
        $active_tab = sanitize_text_field($_GET['tab']);
    }

    if (!in_array($active_tab, array('general', 'social-sharing', 'search', 'toc', 'widgets', 'footer', 'security', 'adsense'), true)) {
        $active_tab = 'general';
    }

    $logo_id = get_option('chrysoberyl_logo', '');
    $logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : '';
    $polylang_ml_logo = function_exists('chrysoberyl_polylang_active') && chrysoberyl_polylang_active();
    $logo_ml_state = function_exists('chrysoberyl_theme_ml_logo_admin_state') ? chrysoberyl_theme_ml_logo_admin_state() : array('default' => (string) $logo_id);
    $logo_preview_urls = function_exists('chrysoberyl_theme_ml_logo_preview_urls') ? chrysoberyl_theme_ml_logo_preview_urls($logo_ml_state) : array();
    $chrysoberyl_text_ml_for_js = array(
        'fields' => ($polylang_ml_logo && function_exists('chrysoberyl_theme_ml_text_fields_for_js'))
            ? chrysoberyl_theme_ml_text_fields_for_js()
            : array(),
    );
    $show_site_name = get_option('chrysoberyl_show_site_name', '1');
    $site_name_style = get_option('chrysoberyl_site_name_style', 'gray');
    $pagination_type = get_option('chrysoberyl_pagination_type', 'load_more'); // Default to load_more
    $home_news_columns = (int) get_option('chrysoberyl_home_news_columns', '2');
    $home_news_columns = max(1, min(4, $home_news_columns));
    $hero_style = get_option('chrysoberyl_hero_style', 'single');
    $hero_slides_count = (int) get_option('chrysoberyl_hero_slides_count', '4');
    $hero_slides_count = max(2, min(8, $hero_slides_count));

    // Get social sharing settings
    $social_sharing_enabled = get_option('chrysoberyl_social_sharing_enabled', '1');
    $social_show_on_post = get_option('chrysoberyl_social_show_on_post', '1');
    $social_show_on_page = get_option('chrysoberyl_social_show_on_page', '1');
    $selected_platforms = get_option('chrysoberyl_social_platforms', array('facebook', 'twitter', 'line'));
    $display_positions = get_option('chrysoberyl_social_display_positions', array('single_bottom'));
    $button_style = get_option('chrysoberyl_social_button_style', 'icon_only');
    $button_size = get_option('chrysoberyl_social_button_size', 'medium');
    $social_icon_style = get_option('chrysoberyl_social_icon_style', 'branded');
    $twitter_handle = get_option('chrysoberyl_twitter_handle', '');
    $custom_share_text = get_option('chrysoberyl_custom_share_text', '');

    $available_platforms = array(
        'facebook' => __('Facebook', 'gawao'),
        'twitter' => __('Twitter/X', 'gawao'),
        'line' => __('Line', 'gawao'),
        'linkedin' => __('LinkedIn', 'gawao'),
        'whatsapp' => __('WhatsApp', 'gawao'),
        'telegram' => __('Telegram', 'gawao'),
        'pinterest' => __('Pinterest', 'gawao'),
        'copy_link' => __('Copy Link', 'gawao'),
    );

    // Get search settings
    $search_enabled = get_option('chrysoberyl_search_enabled', '1');
    $search_suggestions_enabled = get_option('chrysoberyl_search_suggestions_enabled', '1');
    $search_live_enabled = get_option('chrysoberyl_search_live_enabled', '1');
    $search_suggestions_count = get_option('chrysoberyl_search_suggestions_count', 5);
    $search_debounce = get_option('chrysoberyl_search_debounce', 300);
    $search_min_length = get_option('chrysoberyl_search_min_length', 2);
    $search_post_types = get_option('chrysoberyl_search_post_types', array('post'));
    $search_fields = get_option('chrysoberyl_search_fields', array('title', 'content'));
    $search_suggestions_style = get_option('chrysoberyl_search_suggestions_style', 'dropdown');
    $search_suggestions_display = get_option('chrysoberyl_search_suggestions_display', array('image', 'excerpt'));
    $search_results_layout = get_option('chrysoberyl_search_results_layout', 'list');
    $search_results_sort = get_option('chrysoberyl_search_results_sort', 'relevance');
    $search_placeholder = get_option('chrysoberyl_search_placeholder', __('พิมพ์คำค้นหา...', 'gawao'));
    $search_exclude_categories = get_option('chrysoberyl_search_exclude_categories', array());

    $available_post_types = array(
        'post' => __('Posts', 'gawao'),
        'page' => __('Pages', 'gawao'),
    );

    // Get all categories for exclude list
    $all_categories = get_categories(array('hide_empty' => false));

    // Get Breadcrumb settings
    $breadcrumb_enabled = get_option('chrysoberyl_breadcrumb_enabled', '1');
    $breadcrumb_show_on_home = get_option('chrysoberyl_breadcrumb_show_on_home', '0');
    $breadcrumb_show_on_single = get_option('chrysoberyl_breadcrumb_show_on_single', '1');
    $breadcrumb_show_on_page = get_option('chrysoberyl_breadcrumb_show_on_page', '1');
    $breadcrumb_show_on_category = get_option('chrysoberyl_breadcrumb_show_on_category', '1');
    $breadcrumb_show_on_tag = get_option('chrysoberyl_breadcrumb_show_on_tag', '1');
    $breadcrumb_show_on_author = get_option('chrysoberyl_breadcrumb_show_on_author', '1');
    $breadcrumb_show_on_date = get_option('chrysoberyl_breadcrumb_show_on_date', '1');
    $breadcrumb_show_on_search = get_option('chrysoberyl_breadcrumb_show_on_search', '1');
    $breadcrumb_show_on_404 = get_option('chrysoberyl_breadcrumb_show_on_404', '1');
    $breadcrumb_show_on_mobile = get_option('chrysoberyl_breadcrumb_show_on_mobile', '1');

    // Get TOC settings
    $toc_enabled = get_option('chrysoberyl_toc_enabled', '1');
    $toc_mobile_enabled = get_option('chrysoberyl_toc_mobile_enabled', '1');
    $toc_position = get_option('chrysoberyl_toc_position', 'top');
    $toc_show_on_single_post = get_option('chrysoberyl_toc_show_on_single_post', '1');
    $toc_show_on_single_page = get_option('chrysoberyl_toc_show_on_single_page', '0');
    $toc_mobile_position = get_option('chrysoberyl_toc_mobile_position', 'sticky_dropdown');
    $toc_headings = get_option('chrysoberyl_toc_headings', array('h2', 'h3', 'h4'));
    $toc_style = get_option('chrysoberyl_toc_style', 'nested');
    $toc_smooth_scroll = get_option('chrysoberyl_toc_smooth_scroll', '1');
    $toc_scroll_spy = get_option('chrysoberyl_toc_scroll_spy', '1');
    $toc_collapsible = get_option('chrysoberyl_toc_collapsible', '1');
    $toc_sticky = get_option('chrysoberyl_toc_sticky', '0');
    $toc_auto_collapse_mobile = get_option('chrysoberyl_toc_auto_collapse_mobile', '1');
    $toc_min_headings = get_option('chrysoberyl_toc_min_headings', 2);
    $toc_title = get_option('chrysoberyl_toc_title', __('สารบัญ', 'gawao'));

    // Get Widget visibility settings
    $available_widgets = array(
        'popular_posts' => __('Popular Posts Widget', 'gawao'),
        'recent_posts' => __('Recent Posts Widget', 'gawao'),
        'trending_tags' => __('Trending Tags Widget', 'gawao'),
        'related_posts' => __('Related Posts Widget', 'gawao'),
        'categories' => __('Categories Widget', 'gawao'),
        'search' => __('Search Widget', 'gawao'),
        'social_follow' => __('Social Follow Widget', 'gawao'),
        'most_commented' => __('Most Commented Widget', 'gawao'),
        'archive' => __('Archive Widget', 'gawao'),
        'custom_html' => __('Custom HTML / Ad Widget', 'gawao'),
    );
    // Sidebar on single post / page / homepage / archive (default: show all)
    $sidebar_single_post_enabled = get_option('chrysoberyl_sidebar_single_post_enabled', '1');
    $author_box_single_enabled = get_option('chrysoberyl_author_box_single_enabled', '1');
    $sidebar_single_page_enabled = get_option('chrysoberyl_sidebar_single_page_enabled', '1');
    $sidebar_home_enabled = get_option('chrysoberyl_sidebar_home_enabled', '1');
    $sidebar_archive_enabled = get_option('chrysoberyl_sidebar_archive_enabled', '1');

    // Get enabled widgets - default to all enabled only if option doesn't exist
    $saved_widgets = get_option('chrysoberyl_enabled_widgets');
    if ($saved_widgets === false) {
        // First time - default to all enabled
        $enabled_widgets = array_keys($available_widgets);
    } else {
        // Use saved value (can be empty array if all unchecked)
        $enabled_widgets = is_array($saved_widgets) ? $saved_widgets : array();
    }

    ?>
    <div class="wrap chrysoberyl-settings-wrap">
        <div class="gawao-admin-header">
            <div class="gawao-admin-header-info">
                <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
                <p class="gawao-admin-subtitle"><?php _e('ปรับแต่งโลโก้ หน้าแรก ฟุตเตอร์ การค้นหา สารบัญ และวิดเจ็ตของธีม Gawao', 'gawao'); ?></p>
            </div>
            <div class="gawao-admin-header-actions">
                <a href="#changelog" class="gawao-version-pill" style="text-decoration:none;cursor:pointer;" title="<?php echo esc_attr(gawao_admin_t('Click to view Theme Changelog', 'คลิกเพื่อดูประวัติการอัปเดตธีม')); ?>">Gawao v<?php echo esc_html(wp_get_theme()->get('Version')); ?> &middot; <?php echo esc_html(gawao_admin_t('2026-12-18', '18 ธ.ค. 2026')); ?></a>
                <button type="submit" form="chrysoberyl-settings-form" name="chrysoberyl_save_settings" value="1" class="button button-primary gawao-save-btn">
                    <span class="dashicons dashicons-saved" aria-hidden="true"></span>
                    <?php esc_html_e('Save Settings', 'gawao'); ?>
                </button>
            </div>
        </div>

        <form method="post" action="" id="chrysoberyl-settings-form">
            <?php wp_nonce_field('chrysoberyl_settings_nonce'); ?>

            <!-- Hidden input to store active tab -->
            <input type="hidden" name="chrysoberyl_active_tab" id="chrysoberyl_active_tab"
                value="<?php echo esc_attr(isset($_POST['chrysoberyl_active_tab']) ? sanitize_text_field($_POST['chrysoberyl_active_tab']) : 'general'); ?>" />

            <!-- Tabs Navigation -->
            <nav class="nav-tab-wrapper chrysoberyl-nav-tabs">
                <a href="#general" class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>"
                    data-tab="general">
                    <span class="dashicons dashicons-admin-settings"></span> <?php _e('General', 'gawao'); ?>
                </a>
                <a href="#footer" class="nav-tab <?php echo $active_tab === 'footer' ? 'nav-tab-active' : ''; ?>"
                    data-tab="footer">
                    <span class="dashicons dashicons-editor-kitchensink"></span> <?php _e('Footer', 'gawao'); ?>
                </a>
                <a href="#social-sharing"
                    class="nav-tab <?php echo $active_tab === 'social-sharing' ? 'nav-tab-active' : ''; ?>"
                    data-tab="social-sharing">
                    <span class="dashicons dashicons-share"></span> <?php _e('Social Sharing', 'gawao'); ?>
                </a>
                <a href="#search" class="nav-tab <?php echo $active_tab === 'search' ? 'nav-tab-active' : ''; ?>"
                    data-tab="search">
                    <span class="dashicons dashicons-search"></span> <?php _e('Search', 'gawao'); ?>
                </a>
                <a href="#toc" class="nav-tab <?php echo $active_tab === 'toc' ? 'nav-tab-active' : ''; ?>" data-tab="toc">
                    <span class="dashicons dashicons-list-view"></span> <?php _e('Table of Contents', 'gawao'); ?>
                </a>
                <a href="#widgets" class="nav-tab <?php echo $active_tab === 'widgets' ? 'nav-tab-active' : ''; ?>"
                    data-tab="widgets">
                    <span class="dashicons dashicons-welcome-widgets-menus"></span> <?php _e('Widgets', 'gawao'); ?>
                </a>
                <a href="#security" class="nav-tab <?php echo $active_tab === 'security' ? 'nav-tab-active' : ''; ?>"
                    data-tab="security">
                    <span class="dashicons dashicons-shield"></span> <?php _e('Security', 'gawao'); ?>
                </a>
                <a href="#adsense" class="nav-tab <?php echo $active_tab === 'adsense' ? 'nav-tab-active' : ''; ?>"
                    data-tab="adsense">
                    <span class="dashicons dashicons-megaphone"></span> <?php _e('AdSense', 'gawao'); ?>
                </a>
                <a href="#changelog" class="nav-tab <?php echo $active_tab === 'changelog' ? 'nav-tab-active' : ''; ?>"
                    data-tab="changelog">
                    <span class="dashicons dashicons-backup"></span> <?php _e('Changelog', 'gawao'); ?>
                </a>
            </nav>

            <!-- General Settings Tab -->
            <div id="general-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'general' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-admin-customizer"></span>
                        <?php _e('General Settings', 'gawao'); ?>
                    </h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="chrysoberyl_logo"><?php _e('Website Logo', 'gawao'); ?></label>
                            </th>
                            <td>
                                <?php if ($polylang_ml_logo && function_exists('pll_the_languages')) : ?>
                                <p class="description" style="margin-top:0;"><?php esc_html_e('Pick a language, then upload or remove the logo. “Default” is used for any language without its own logo.', 'gawao'); ?></p>
                                <p style="margin: 8px 0 12px;">
                                    <label for="chrysoberyl_logo_ml_target"><span class="screen-reader-text"><?php esc_html_e('Logo language', 'gawao'); ?></span></label>
                                    <select id="chrysoberyl_logo_ml_target" name="chrysoberyl_logo_ml_target">
                                        <option value="__default__"><?php esc_html_e('Default (fallback for all languages)', 'gawao'); ?></option>
                                        <?php
                                        $pll_raw = pll_the_languages(array('raw' => 1));
                                        if (is_array($pll_raw)) {
                                            foreach ($pll_raw as $lg) {
                                                if (empty($lg['slug'])) {
                                                    continue;
                                                }
                                                printf(
                                                    '<option value="%1$s">%2$s</option>',
                                                    esc_attr($lg['slug']),
                                                    esc_html($lg['name'])
                                                );
                                            }
                                        }
                                        ?>
                                    </select>
                                    <button type="button" class="button" id="chrysoberyl_logo_ml_use_default" style="margin-left:8px;vertical-align:middle;display:none;"><?php esc_html_e('Use default site logo', 'gawao'); ?></button>
                                </p>
                                <?php endif; ?>
                                <div class="chrysoberyl-logo-upload">
                                    <input type="hidden" id="chrysoberyl_logo" name="chrysoberyl_logo"
                                        value="<?php echo esc_attr($logo_id); ?>" />
                                    <div id="chrysoberyl_logo_preview" class="chrysoberyl-logo-preview">
                                        <?php if ($logo_url): ?>
                                            <img src="<?php echo esc_url($logo_url); ?>"
                                                alt="<?php _e('Logo Preview', 'gawao'); ?>" />
                                        <?php else: ?>
                                            <div class="chrysoberyl-logo-placeholder">
                                                <span class="dashicons dashicons-format-image"></span>
                                                <p><?php _e('No logo uploaded', 'gawao'); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($polylang_ml_logo) : ?>
                                    <p class="description" id="chrysoberyl_logo_inherit_note" style="display:none;margin-top:8px;"><?php esc_html_e('Preview shows the default site logo (this language inherits it).', 'gawao'); ?></p>
                                    <?php endif; ?>
                                    <div class="chrysoberyl-logo-actions">
                                        <button type="button" class="button button-primary"
                                            id="chrysoberyl_upload_logo_btn">
                                            <span class="dashicons dashicons-upload"></span>
                                            <?php echo $logo_id ? __('Change Logo', 'gawao') : __('Upload Logo', 'gawao'); ?>
                                        </button>
                                        <?php if ($logo_id): ?>
                                            <button type="button" class="button" id="chrysoberyl_remove_logo_btn">
                                                <span class="dashicons dashicons-trash"></span>
                                                <?php _e('Remove', 'gawao'); ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <p class="description">
                                        <?php _e('Upload a logo for your website. Recommended size: 200x60 pixels or larger.', 'gawao'); ?>
                                    </p>
                                </div>
                                <p class="description" style="margin-top:10px;">
                                    <?php _e('เมื่อไม่มีโลโก้ แสดงชื่อเว็บใน header แบบใด:', 'gawao'); ?>
                                </p>
                                <fieldset class="chrysoberyl-radio-group" style="margin-top:8px;">
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_site_name_style" value="gray" <?php checked($site_name_style, 'gray'); ?> />
                                        <span class="radio-label"><?php _e('สีเทา (ค่าเริ่มต้น)', 'gawao'); ?></span>
                                    </label>
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_site_name_style" value="google_colors" <?php checked($site_name_style, 'google_colors'); ?> />
                                        <span
                                            class="radio-label"><?php _e('มีสีสัน (แบบโลโก้ Google)', 'gawao'); ?></span>
                                    </label>
                                </fieldset>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('แสดงชื่อไซต์ใน header', 'gawao'); ?></label>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_show_site_name" value="0" />
                                    <input type="checkbox" name="chrysoberyl_show_site_name" value="1" <?php checked($show_site_name, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('แสดงชื่อไซต์ข้างโลโก้', 'gawao'); ?></span>
                                </label>
                                <p class="description">
                                    <?php _e('ปิดใช้เพื่อแสดงเฉพาะโลโก้โดยไม่มีชื่อไซต์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_pagination_type"><?php _e('Pagination Type', 'gawao'); ?></label>
                            </th>
                            <td>
                                <fieldset class="chrysoberyl-radio-group">
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_pagination_type" value="pagination" <?php checked($pagination_type, 'pagination'); ?> />
                                        <span class="radio-label">
                                            <strong><?php _e('Pagination', 'gawao'); ?></strong>
                                            <small><?php _e('แสดงหมายเลขหน้า', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_pagination_type" value="load_more" <?php checked($pagination_type, 'load_more'); ?> />
                                        <span class="radio-label">
                                            <strong><?php _e('Load More', 'gawao'); ?></strong>
                                            <small><?php _e('โหลดข่าวเพิ่มเติม', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                </fieldset>
                                <p class="description">
                                    <?php _e('เลือกวิธีการแสดงผลบทความในหน้าแรก: แสดง pagination หรือปุ่มโหลดข่าวเพิ่มเติม', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_home_news_columns"><?php _e('จำนวนคอลัมน์ข่าวล่าสุด (หน้าแรก)', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_home_news_columns" id="chrysoberyl_home_news_columns">
                                    <?php for ($n = 1; $n <= 4; $n++): ?>
                                        <option value="<?php echo (int) $n; ?>" <?php selected($home_news_columns, $n); ?>>
                                            <?php echo (int) $n; ?>         <?php _e('คอลัมน์', 'gawao'); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกว่าจะให้กริดข่าวล่าสุดในหน้าแรกและหน้าอาร์คิฟแสดงกี่คอลัมน์ (จอขนาดกลางขึ้นไป)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Hero Section (หน้าแรก)', 'gawao'); ?></label>
                            </th>
                            <td>
                                <p class="description" style="margin-bottom:10px;">
                                    <?php _e('รูปแบบการแสดง Hero บนหน้าแรก:', 'gawao'); ?>
                                </p>
                                <fieldset class="chrysoberyl-radio-group" style="margin-bottom:12px;">
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_hero_style" value="single" <?php checked($hero_style, 'single'); ?> />
                                        <span class="radio-label"><?php _e('เดี่ยว (หนึ่งรายการ)', 'gawao'); ?></span>
                                    </label>
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_hero_style" value="slide" <?php checked($hero_style, 'slide'); ?> />
                                        <span class="radio-label"><?php _e('สไลด์ (หลายรายการ)', 'gawao'); ?></span>
                                    </label>
                                </fieldset>
                                <p class="description" style="margin-bottom:6px;">
                                    <?php _e('จำนวนสไลด์ (เมื่อเลือกแบบสไลด์):', 'gawao'); ?>
                                </p>
                                <select name="chrysoberyl_hero_slides_count" id="chrysoberyl_hero_slides_count">
                                    <?php for ($n = 2; $n <= 8; $n++): ?>
                                        <option value="<?php echo (int) $n; ?>" <?php selected($hero_slides_count, $n); ?>>
                                            <?php echo (int) $n; ?>         <?php _e('สไลด์', 'gawao'); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <p class="description" style="margin-top:8px;">
                                    <?php _e('แบบเดี่ยว = แสดงโพสต์ Sticky หรือโพสต์ล่าสุด 1 รายการ | แบบสไลด์ = แสดง Breaking News หลายสไลด์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('หน้าเข้าสู่ระบบ (Login)', 'gawao'); ?></th>
                            <td>
                                <?php $login_use_theme_style = get_option('chrysoberyl_login_use_theme_style', '1'); ?>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_login_use_theme_style" value="0" />
                                    <input type="checkbox" name="chrysoberyl_login_use_theme_style" value="1" <?php checked($login_use_theme_style, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('ใช้สไตล์ธีม (หน้าเข้าสู่ระบบ 2 คอลัมน์สไตล์ Gawao)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิด = แสดงหน้าเข้าสู่ระบบแบบดั้งเดิมของ WordPress', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('โหมดมืด (Dark Mode)', 'gawao'); ?></th>
                            <td>
                                <?php $dark_mode_enabled = get_option('chrysoberyl_dark_mode_enabled', '1'); ?>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_dark_mode_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_dark_mode_enabled" value="1" <?php checked($dark_mode_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('เปิดใช้งานปุ่มสลับ Dark Mode บนหน้าเว็บ', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิด = ซ่อนปุ่มสลับโหมดมืดบนแถบเมนูและแสดงโหมดสว่างตลอดเวลา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html(gawao_admin_t('Installable App (PWA)', 'ติดตั้งเว็บเป็นแอป (PWA)')); ?></th>
                            <td>
                                <?php $gawao_pwa_enabled = get_option('gawao_pwa_enabled', '1'); ?>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="gawao_pwa_enabled" value="0" />
                                    <input type="checkbox" name="gawao_pwa_enabled" value="1" <?php checked($gawao_pwa_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php echo esc_html(gawao_admin_t('Enable Web App Manifest & Offline Fallback Service Worker', 'เปิดให้ผู้ใช้มือถือและคอมกดติดตั้งเว็บเป็นแอปลงหน้าจอโฮม (Cache-Safe PWA)')); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php echo esc_html(gawao_admin_t('Uses strict Network-First HTML delivery so Cloudflare / Super Page Cache stays 100% intact.', 'ใช้โหมด Network-First ไม่กวนแคชหน้าเว็บของ Cloudflare / Super Page Cache 100%')); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Editorial Dashboard', 'gawao'); ?></th>
                            <td>
                                <?php
                                $dashboard_stats_enabled = get_option('chrysoberyl_dashboard_stats_enabled', '1');
                                $dashboard_hide_default  = get_option('chrysoberyl_dashboard_hide_default_widgets', '1');
                                ?>
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="chrysoberyl_dashboard_stats_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_dashboard_stats_enabled" value="1" <?php checked($dashboard_stats_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Show Gawao Editorial Stats on WordPress Dashboard', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_dashboard_hide_default_widgets" value="0" />
                                    <input type="checkbox" name="chrysoberyl_dashboard_hide_default_widgets" value="1" <?php checked($dashboard_hide_default, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Hide default WordPress News & Quick Draft widgets', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('Displays multilingual post counts, scheduled publishing runway, content health, and system pulse on the main Dashboard.', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Language Switcher', 'gawao'); ?></th>
                            <td>
                                <?php $lang_switcher_mode = get_option('chrysoberyl_lang_switcher_mode', 'smart'); ?>
                                <fieldset class="chrysoberyl-radio-group">
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_lang_switcher_mode" value="smart" <?php checked($lang_switcher_mode, 'smart'); ?> />
                                        <span class="radio-label">
                                            <strong><?php _e('Smart Modal (Recommended)', 'gawao'); ?></strong>
                                            <small><?php _e('Separate translated article links from site homepage editions (no dead links)', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                    <label class="chrysoberyl-radio-option">
                                        <input type="radio" name="chrysoberyl_lang_switcher_mode" value="hide_untranslated" <?php checked($lang_switcher_mode, 'hide_untranslated'); ?> />
                                        <span class="radio-label">
                                            <strong><?php _e('Hide on Untranslated Posts', 'gawao'); ?></strong>
                                            <small><?php _e('Hide navbar button on posts without translations; show only translated languages in modal', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                </fieldset>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Breadcrumb Settings Section -->
                <div class="chrysoberyl-settings-section" style="margin-top: 30px;">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-admin-links"></span>
                        <?php _e('Breadcrumb Settings', 'gawao'); ?>
                    </h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('เปิดใช้งาน Breadcrumbs', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_breadcrumb_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_breadcrumb_enabled" value="1" <?php checked($breadcrumb_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดง Breadcrumbs (เส้นทางนำทาง)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('เปิด/ปิดการแสดง breadcrumbs ทั้งหมดในเว็บไซต์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('แสดง Breadcrumbs บนมือถือ', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_breadcrumb_show_on_mobile" value="0" />
                                    <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_mobile" value="1" <?php checked($breadcrumb_show_on_mobile, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดง Breadcrumbs บนมือถือ', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้จะซ่อน breadcrumbs บนหน้าจอขนาดเล็ก (มือถือ)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('แสดง Breadcrumbs ที่', 'gawao'); ?></th>
                            <td>
                                <fieldset>
                                    <legend class="screen-reader-text">
                                        <span><?php _e('เลือกหน้าที่ต้องการแสดง Breadcrumbs', 'gawao'); ?></span>
                                    </legend>
                                    <p class="description" style="margin-bottom: 12px;">
                                        <?php _e('เลือกประเภทหน้าที่ต้องการแสดง breadcrumbs:', 'gawao'); ?>
                                    </p>
                                    <div
                                        style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 8px;">
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_home" value="1"
                                                <?php checked($breadcrumb_show_on_home, '1'); ?> />
                                            <?php _e('หน้าแรก (Homepage)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_single" value="1"
                                                <?php checked($breadcrumb_show_on_single, '1'); ?> />
                                            <?php _e('บทความ (Single Post)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_page" value="1"
                                                <?php checked($breadcrumb_show_on_page, '1'); ?> />
                                            <?php _e('หน้าเพจ (Page)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_category" value="1"
                                                <?php checked($breadcrumb_show_on_category, '1'); ?> />
                                            <?php _e('หมวดหมู่ (Category Archive)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_tag" value="1" <?php checked($breadcrumb_show_on_tag, '1'); ?> />
                                            <?php _e('แท็ก (Tag Archive)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_author" value="1"
                                                <?php checked($breadcrumb_show_on_author, '1'); ?> />
                                            <?php _e('ผู้เขียน (Author Archive)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_date" value="1"
                                                <?php checked($breadcrumb_show_on_date, '1'); ?> />
                                            <?php _e('วันที่ (Date Archive)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_search" value="1"
                                                <?php checked($breadcrumb_show_on_search, '1'); ?> />
                                            <?php _e('ผลการค้นหา (Search Results)', 'gawao'); ?>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="chrysoberyl_breadcrumb_show_on_404" value="1" <?php checked($breadcrumb_show_on_404, '1'); ?> />
                                            <?php _e('หน้าไม่พบ (404 Page)', 'gawao'); ?>
                                        </label>
                                    </div>
                                </fieldset>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Social Sharing Settings Tab -->
            <div id="social-sharing-tab"
                class="chrysoberyl-tab-content <?php echo $active_tab === 'social-sharing' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-share"></span>
                        <?php _e('Social Sharing Settings', 'gawao'); ?>
                    </h2>
                    <p class="chrysoberyl-section-description">
                        <?php _e('ตั้งค่าการแชร์เนื้อหาไปยัง Social Media platforms ต่างๆ', 'gawao'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <?php _e('Enable Social Sharing', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_social_sharing_enabled" value="1" <?php checked($social_sharing_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('เปิดใช้งานการแชร์เนื้อหาไปยัง Social Media', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('แสดงปุ่มแชร์ในหน้าบทความ', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_social_show_on_post" value="1" <?php checked($social_show_on_post, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงปุ่มแชร์ในหน้าบทความ (Single Post)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าไม่ต้องการให้มีปุ่มแชร์ในหน้าบทความ', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('แสดงปุ่มแชร์ในหน้าคงที่', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_social_show_on_page" value="1" <?php checked($social_show_on_page, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงปุ่มแชร์ในหน้าคงที่ (Page เช่น Privacy Policy)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าไม่ต้องการให้มีปุ่มแชร์ในหน้าคงที่', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Social Platforms', 'gawao'); ?></label>
                            </th>
                            <td>
                                <div class="chrysoberyl-platforms-grid">
                                    <?php
                                    $platform_icons = array(
                                        'facebook' => 'fab fa-facebook-f',
                                        'twitter' => 'fab fa-twitter',
                                        'line' => 'fab fa-line',
                                        'linkedin' => 'fab fa-linkedin-in',
                                        'whatsapp' => 'fab fa-whatsapp',
                                        'telegram' => 'fab fa-telegram-plane',
                                        'pinterest' => 'fab fa-pinterest-p',
                                        'copy_link' => 'fas fa-link',
                                    );
                                    foreach ($available_platforms as $platform_key => $platform_name):
                                        $icon = isset($platform_icons[$platform_key]) ? $platform_icons[$platform_key] : 'fas fa-share-alt';
                                        ?>
                                        <label class="chrysoberyl-platform-item">
                                            <input type="checkbox" name="chrysoberyl_social_platforms[]"
                                                value="<?php echo esc_attr($platform_key); ?>" <?php checked(in_array($platform_key, $selected_platforms), true); ?> />
                                            <span class="platform-icon">
                                                <i class="<?php echo esc_attr($icon); ?>"></i>
                                            </span>
                                            <span class="platform-name"><?php echo esc_html($platform_name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="description">
                                    <?php _e('เลือก Social Media platforms ที่ต้องการแสดงปุ่มแชร์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Display Positions', 'gawao'); ?></label>
                            </th>
                            <td>
                                <div class="chrysoberyl-positions-grid">
                                    <label class="chrysoberyl-position-item">
                                        <input type="checkbox" name="chrysoberyl_social_display_single_top" value="1" <?php checked(in_array('single_top', $display_positions), true); ?> />
                                        <span class="position-icon"><span
                                                class="dashicons dashicons-arrow-up-alt"></span></span>
                                        <span class="position-label">
                                            <strong><?php _e('ด้านบนบทความ', 'gawao'); ?></strong>
                                            <small><?php _e('Single Post', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                    <label class="chrysoberyl-position-item">
                                        <input type="checkbox" name="chrysoberyl_social_display_single_bottom" value="1"
                                            <?php checked(in_array('single_bottom', $display_positions), true); ?> />
                                        <span class="position-icon"><span
                                                class="dashicons dashicons-arrow-down-alt"></span></span>
                                        <span class="position-label">
                                            <strong><?php _e('ด้านล่างบทความ', 'gawao'); ?></strong>
                                            <small><?php _e('Single Post', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                    <label class="chrysoberyl-position-item">
                                        <input type="checkbox" name="chrysoberyl_social_display_floating" value="1" <?php checked(in_array('floating', $display_positions), true); ?> />
                                        <span class="position-icon"><span
                                                class="dashicons dashicons-admin-generic"></span></span>
                                        <span class="position-label">
                                            <strong><?php _e('Floating Buttons', 'gawao'); ?></strong>
                                            <small><?php _e('ด้านข้างหน้าจอ', 'gawao'); ?></small>
                                        </span>
                                    </label>
                                </div>
                                <p class="description">
                                    <?php _e('เลือกตำแหน่งที่ต้องการแสดงปุ่มแชร์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_social_button_style"><?php _e('Button Style', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_social_button_style" id="chrysoberyl_social_button_style">
                                    <option value="icon_only" <?php selected($button_style, 'icon_only'); ?>>
                                        <?php _e('Icon Only (ไอคอนเท่านั้น)', 'gawao'); ?>
                                    </option>
                                    <option value="icon_text" <?php selected($button_style, 'icon_text'); ?>>
                                        <?php _e('Icon + Text (ไอคอนและข้อความ)', 'gawao'); ?>
                                    </option>
                                    <option value="button" <?php selected($button_style, 'button'); ?>>
                                        <?php _e('Button Style (สไตล์ปุ่ม)', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกรูปแบบการแสดงผลปุ่มแชร์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_social_button_size"><?php _e('Button Size', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_social_button_size" id="chrysoberyl_social_button_size">
                                    <option value="small" <?php selected($button_size, 'small'); ?>>
                                        <?php _e('Small (เล็ก)', 'gawao'); ?>
                                    </option>
                                    <option value="medium" <?php selected($button_size, 'medium'); ?>>
                                        <?php _e('Medium (กลาง)', 'gawao'); ?>
                                    </option>
                                    <option value="large" <?php selected($button_size, 'large'); ?>>
                                        <?php _e('Large (ใหญ่)', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกขนาดปุ่มแชร์', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_social_icon_style"><?php _e('รูปลักษณะไอคอนแชร์', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_social_icon_style" id="chrysoberyl_social_icon_style">
                                    <option value="branded" <?php selected($social_icon_style, 'branded'); ?>>
                                        <?php _e('แบบสีแบรนด์ (Branded)', 'gawao'); ?>
                                    </option>
                                    <option value="mockup" <?php selected($social_icon_style, 'mockup'); ?>>
                                        <?php _e('แบบ Mockup (เทา วงกลม hover)', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('แบบ Mockup: ไอคอนสีเทา วงกลม เมื่อ hover เป็นพื้นหลังเทาอ่อน ตรงกับ mockup single', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_twitter_handle"><?php _e('Twitter Handle', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="text" name="chrysoberyl_twitter_handle" id="chrysoberyl_twitter_handle"
                                    value="<?php echo esc_attr($twitter_handle); ?>" placeholder="@username"
                                    class="regular-text" />
                                <p class="description">
                                    <?php _e('ใส่ Twitter/X username (ไม่ต้องใส่ @) เพื่อเพิ่มใน tweet', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_custom_share_text"><?php _e('Custom Share Text', 'gawao'); ?></label>
                            </th>
                            <td>
                                <?php
                                if (function_exists('chrysoberyl_theme_ml_render_text_lang_row')) {
                                    chrysoberyl_theme_ml_render_text_lang_row('custom_share_text');
                                }
                                ?>
                                <textarea name="chrysoberyl_custom_share_text" id="chrysoberyl_custom_share_text" rows="3"
                                    class="large-text"
                                    placeholder="<?php esc_attr_e('ข้อความที่ต้องการให้แสดงเมื่อแชร์ (ใช้ {title} สำหรับชื่อบทความ, {url} สำหรับลิงก์)', 'gawao'); ?>"><?php echo esc_textarea($custom_share_text); ?></textarea>
                                <p class="description">
                                    <?php _e('ข้อความที่ต้องการให้แสดงเมื่อแชร์ (ใช้ {title} สำหรับชื่อบทความ, {url} สำหรับลิงก์)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Search Settings Tab -->
            <div id="search-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'search' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-search"></span>
                        <?php _e('Search Settings', 'gawao'); ?>
                    </h2>
                    <p class="chrysoberyl-section-description">
                        <?php _e('ตั้งค่าการค้นหาและ Search Suggestions', 'gawao'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <?php _e('Enable Search', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_search_enabled" value="1" <?php checked($search_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('เปิดใช้งานการค้นหา', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Search Suggestions', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_search_suggestions_enabled" value="1" <?php checked($search_suggestions_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('เปิดใช้งาน Search Suggestions (Autocomplete)', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Live Search', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_search_live_enabled" value="1" <?php checked($search_live_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('เปิดใช้งาน Live Search (ค้นหาขณะพิมพ์)', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_suggestions_count"><?php _e('Suggestions Count', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="number" name="chrysoberyl_search_suggestions_count"
                                    id="chrysoberyl_search_suggestions_count"
                                    value="<?php echo esc_attr($search_suggestions_count); ?>" min="1" max="20"
                                    class="small-text" />
                                <p class="description">
                                    <?php _e('จำนวน Suggestions ที่แสดง (1-20)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_debounce"><?php _e('Debounce Delay (ms)', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="number" name="chrysoberyl_search_debounce" id="chrysoberyl_search_debounce"
                                    value="<?php echo esc_attr($search_debounce); ?>" min="0" max="2000" step="50"
                                    class="small-text" />
                                <p class="description">
                                    <?php _e('ระยะเวลาที่รอก่อนค้นหา (0-2000ms, แนะนำ 300ms)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_min_length"><?php _e('Minimum Length', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="number" name="chrysoberyl_search_min_length" id="chrysoberyl_search_min_length"
                                    value="<?php echo esc_attr($search_min_length); ?>" min="1" max="10"
                                    class="small-text" />
                                <p class="description">
                                    <?php _e('ความยาวขั้นต่ำของคำค้นหา (1-10 ตัวอักษร)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Post Types to Search', 'gawao'); ?></label>
                            </th>
                            <td>
                                <div class="chrysoberyl-platforms-grid">
                                    <?php foreach ($available_post_types as $post_type_key => $post_type_name): ?>
                                        <label class="chrysoberyl-platform-item">
                                            <input type="checkbox" name="chrysoberyl_search_post_types[]"
                                                value="<?php echo esc_attr($post_type_key); ?>" <?php checked(in_array($post_type_key, $search_post_types), true); ?> />
                                            <span class="platform-icon">
                                                <i class="fas fa-file-alt"></i>
                                            </span>
                                            <span class="platform-name"><?php echo esc_html($post_type_name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="description">
                                    <?php _e('เลือก Post Types ที่ต้องการให้ค้นหา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_suggestions_style"><?php _e('Suggestions Style', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_search_suggestions_style"
                                    id="chrysoberyl_search_suggestions_style">
                                    <option value="dropdown" <?php selected($search_suggestions_style, 'dropdown'); ?>>
                                        <?php _e('Dropdown (ใต้ search box)', 'gawao'); ?>
                                    </option>
                                    <option value="modal" <?php selected($search_suggestions_style, 'modal'); ?>>
                                        <?php _e('Modal/Popup', 'gawao'); ?>
                                    </option>
                                    <option value="fullpage" <?php selected($search_suggestions_style, 'fullpage'); ?>>
                                        <?php _e('Full Page', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกรูปแบบการแสดงผล Suggestions', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Suggestions Display', 'gawao'); ?></label>
                            </th>
                            <td>
                                <fieldset>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_search_show_image" value="1" <?php checked(in_array('image', $search_suggestions_display), true); ?> />
                                        <?php _e('Featured Image', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_search_show_excerpt" value="1" <?php checked(in_array('excerpt', $search_suggestions_display), true); ?> />
                                        <?php _e('Excerpt', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_search_show_date" value="1" <?php checked(in_array('date', $search_suggestions_display), true); ?> />
                                        <?php _e('Date', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_search_show_category" value="1" <?php checked(in_array('category', $search_suggestions_display), true); ?> />
                                        <?php _e('Category', 'gawao'); ?>
                                    </label>
                                </fieldset>
                                <p class="description">
                                    <?php _e('เลือกข้อมูลที่ต้องการแสดงใน Suggestions', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_results_layout"><?php _e('Results Layout', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_search_results_layout" id="chrysoberyl_search_results_layout">
                                    <option value="list" <?php selected($search_results_layout, 'list'); ?>>
                                        <?php _e('List View', 'gawao'); ?>
                                    </option>
                                    <option value="grid" <?php selected($search_results_layout, 'grid'); ?>>
                                        <?php _e('Grid View', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกรูปแบบการแสดงผลในหน้า Search Results', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_results_sort"><?php _e('Default Sort', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_search_results_sort" id="chrysoberyl_search_results_sort">
                                    <option value="relevance" <?php selected($search_results_sort, 'relevance'); ?>>
                                        <?php _e('Relevance (ความเกี่ยวข้อง)', 'gawao'); ?>
                                    </option>
                                    <option value="date_desc" <?php selected($search_results_sort, 'date_desc'); ?>>
                                        <?php _e('Date (ใหม่สุด)', 'gawao'); ?>
                                    </option>
                                    <option value="date_asc" <?php selected($search_results_sort, 'date_asc'); ?>>
                                        <?php _e('Date (เก่าสุด)', 'gawao'); ?>
                                    </option>
                                    <option value="title_asc" <?php selected($search_results_sort, 'title_asc'); ?>>
                                        <?php _e('Title (A-Z)', 'gawao'); ?>
                                    </option>
                                    <option value="title_desc" <?php selected($search_results_sort, 'title_desc'); ?>>
                                        <?php _e('Title (Z-A)', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกวิธีการเรียงลำดับผลการค้นหา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_search_placeholder"><?php _e('Search Placeholder', 'gawao'); ?></label>
                            </th>
                            <td>
                                <?php
                                if (function_exists('chrysoberyl_theme_ml_render_text_lang_row')) {
                                    chrysoberyl_theme_ml_render_text_lang_row('search_placeholder');
                                }
                                ?>
                                <input type="text" name="chrysoberyl_search_placeholder" id="chrysoberyl_search_placeholder"
                                    value="<?php echo esc_attr($search_placeholder); ?>" class="regular-text" />
                                <p class="description">
                                    <?php _e('ข้อความที่แสดงใน Search Box', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Exclude Categories', 'gawao'); ?></label>
                            </th>
                            <td>
                                <div
                                    style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px;">
                                    <?php if (!empty($all_categories)): ?>
                                        <?php foreach ($all_categories as $category): ?>
                                            <label style="display: block; margin-bottom: 8px;">
                                                <input type="checkbox" name="chrysoberyl_search_exclude_categories[]"
                                                    value="<?php echo esc_attr($category->term_id); ?>" <?php checked(in_array($category->term_id, $search_exclude_categories), true); ?> />
                                                <?php echo esc_html($category->name); ?> (<?php echo $category->count; ?>)
                                            </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="description"><?php _e('ไม่มีหมวดหมู่', 'gawao'); ?></p>
                                    <?php endif; ?>
                                </div>
                                <p class="description">
                                    <?php _e('เลือกหมวดหมู่ที่ต้องการยกเว้นจากการค้นหา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- TOC Settings Tab -->
            <div id="toc-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'toc' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-list-view"></span>
                        <?php _e('Table of Contents Settings', 'gawao'); ?>
                    </h2>
                    <p class="chrysoberyl-section-description">
                        <?php _e('ตั้งค่า Table of Contents (TOC) สำหรับบทความ', 'gawao'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <?php _e('Enable TOC', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_toc_enabled" value="1" <?php checked($toc_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('เปิดใช้งาน Table of Contents', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="chrysoberyl_toc_position"><?php _e('Position', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_toc_position" id="chrysoberyl_toc_position">
                                    <option value="top" <?php selected($toc_position, 'top'); ?>>
                                        <?php _e('Top (ด้านบนเนื้อหา)', 'gawao'); ?>
                                    </option>
                                    <option value="sidebar" <?php selected($toc_position, 'sidebar'); ?>>
                                        <?php _e('Sidebar (ด้านข้าง)', 'gawao'); ?>
                                    </option>
                                    <option value="floating" <?php selected($toc_position, 'floating'); ?>>
                                        <?php _e('Floating (ลอยด้านข้าง)', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกตำแหน่งที่ต้องการแสดง TOC', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Display on', 'gawao'); ?></label>
                            </th>
                            <td>
                                <fieldset>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_show_on_single_post" value="1" <?php checked($toc_show_on_single_post, '1'); ?> />
                                        <?php _e('Post single (บทความเดียว)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_show_on_single_page" value="1" <?php checked($toc_show_on_single_page, '1'); ?> />
                                        <?php _e('Page single (หน้าคงที่)', 'gawao'); ?>
                                    </label>
                                </fieldset>
                                <p class="description">
                                    <?php _e('เลือกว่าจะแสดง TOC ในหน้าประเภทใด', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Show on Mobile', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_toc_mobile_enabled" value="1" <?php checked($toc_mobile_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('แสดง TOC บน Mobile', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Heading Levels', 'gawao'); ?></label>
                            </th>
                            <td>
                                <fieldset>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_heading_h2" value="1" <?php checked(in_array('h2', $toc_headings), true); ?> />
                                        <?php _e('H2 (หัวข้อหลัก)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_heading_h3" value="1" <?php checked(in_array('h3', $toc_headings), true); ?> />
                                        <?php _e('H3 (หัวข้อย่อย)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_heading_h4" value="1" <?php checked(in_array('h4', $toc_headings), true); ?> />
                                        <?php _e('H4 (หัวข้อรอง)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_heading_h5" value="1" <?php checked(in_array('h5', $toc_headings), true); ?> />
                                        <?php _e('H5', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_heading_h6" value="1" <?php checked(in_array('h6', $toc_headings), true); ?> />
                                        <?php _e('H6', 'gawao'); ?>
                                    </label>
                                </fieldset>
                                <p class="description">
                                    <?php _e('เลือกระดับ Heading ที่ต้องการแสดงใน TOC', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="chrysoberyl_toc_style"><?php _e('Style', 'gawao'); ?></label>
                            </th>
                            <td>
                                <select name="chrysoberyl_toc_style" id="chrysoberyl_toc_style">
                                    <option value="simple" <?php selected($toc_style, 'simple'); ?>>
                                        <?php _e('Simple List (รายการธรรมดา)', 'gawao'); ?>
                                    </option>
                                    <option value="numbered" <?php selected($toc_style, 'numbered'); ?>>
                                        <?php _e('Numbered List (รายการแบบมีเลข)', 'gawao'); ?>
                                    </option>
                                    <option value="nested" <?php selected($toc_style, 'nested'); ?>>
                                        <?php _e('Nested/Indented (แบบซ้อน)', 'gawao'); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e('เลือกรูปแบบการแสดงผล TOC', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label><?php _e('Features', 'gawao'); ?></label>
                            </th>
                            <td>
                                <fieldset>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_smooth_scroll" value="1" <?php checked($toc_smooth_scroll, '1'); ?> />
                                        <?php _e('Smooth Scroll (เลื่อนแบบนุ่มนวล)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_scroll_spy" value="1" <?php checked($toc_scroll_spy, '1'); ?> />
                                        <?php _e('Scroll Spy (Highlight section ที่กำลังอ่าน)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_collapsible" value="1" <?php checked($toc_collapsible, '1'); ?> />
                                        <?php _e('Collapsible (ย่อ/ขยายได้)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_sticky" value="1" <?php checked($toc_sticky, '1'); ?> />
                                        <?php _e('Sticky (ติดตามเมื่อ scroll)', 'gawao'); ?>
                                    </label>
                                    <label style="display: block; margin-bottom: 8px;">
                                        <input type="checkbox" name="chrysoberyl_toc_auto_collapse_mobile" value="1" <?php checked($toc_auto_collapse_mobile, '1'); ?> />
                                        <?php _e('Auto-collapse on Mobile (ย่ออัตโนมัติบนมือถือ)', 'gawao'); ?>
                                    </label>
                                </fieldset>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_toc_min_headings"><?php _e('Minimum Headings', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="number" name="chrysoberyl_toc_min_headings" id="chrysoberyl_toc_min_headings"
                                    value="<?php echo esc_attr($toc_min_headings); ?>" min="0" max="20"
                                    class="small-text" />
                                <p class="description">
                                    <?php _e('จำนวน Heading ขั้นต่ำที่จะแสดง TOC (0 = แสดงเสมอ)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="chrysoberyl_toc_title"><?php _e('TOC Title', 'gawao'); ?></label>
                            </th>
                            <td>
                                <?php
                                if (function_exists('chrysoberyl_theme_ml_render_text_lang_row')) {
                                    chrysoberyl_theme_ml_render_text_lang_row('toc_title');
                                }
                                ?>
                                <input type="text" name="chrysoberyl_toc_title" id="chrysoberyl_toc_title"
                                    value="<?php echo esc_attr($toc_title); ?>" class="regular-text" />
                                <p class="description">
                                    <?php _e('ชื่อหัวข้อของ TOC (เช่น: สารบัญ, Table of Contents)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Widgets Tab -->
            <div id="widgets-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'widgets' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-welcome-widgets-menus"></span>
                        <?php _e('Widget Visibility Settings', 'gawao'); ?>
                    </h2>
                    <p class="chrysoberyl-section-description">
                        <?php _e('เลือก widgets ที่ต้องการให้แสดงใน WordPress Widgets area (Appearance > Widgets)', 'gawao'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <?php _e('Sidebar on Single Post', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_sidebar_single_post_enabled" value="1" <?php checked($sidebar_single_post_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดง sidebar ในหน้าบทความ (Single Post)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าต้องการให้บทความเต็มความกว้างโดยไม่มี sidebar ด้านขวา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Author Box on Single Post', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_author_box_single_enabled" value="1" <?php checked($author_box_single_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงกล่องข้อมูลผู้เขียน (Author info) ด้านล่างเนื้อหาในหน้าบทความ', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าไม่ต้องการแสดง Author box ก่อนส่วนบทความที่เกี่ยวข้อง', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Sidebar on Page', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="checkbox" name="chrysoberyl_sidebar_single_page_enabled" value="1" <?php checked($sidebar_single_page_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดง sidebar ในหน้าคงที่ (Page เช่น Privacy Policy, เกี่ยวกับเรา)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าต้องการให้หน้าคงที่เต็มความกว้างโดยไม่มี sidebar ด้านขวา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Sidebar on Homepage', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_sidebar_home_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_sidebar_home_enabled" value="1" <?php checked($sidebar_home_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดง sidebar (widget) ในหน้าแรก', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าต้องการให้หน้าแรกเต็มความกว้างโดยไม่มี widget ด้านขวา (Popular Posts, Recent Posts, Trending Tags)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Sidebar on Archive', 'gawao'); ?>
                            </th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_sidebar_archive_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_sidebar_archive_enabled" value="1" <?php checked($sidebar_archive_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดง sidebar (widget) ในหน้า Archive', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top: 8px;">
                                    <?php _e('ปิดใช้ถ้าต้องการให้หน้า Archive (หมวดหมู่, แท็ก, ผู้เขียน ฯลฯ) เต็มความกว้างโดยไม่มี widget ด้านขวา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Available Widgets', 'gawao'); ?>
                            </th>
                            <td>
                                <p class="description" style="margin-bottom: 10px;">
                                    <?php _e('ลากเพื่อเรียงลำดับการแสดงผล • เลือกติ๊กเพื่อเปิดใช้', 'gawao'); ?>
                                </p>
                                <input type="hidden" name="chrysoberyl_widgets_order" id="chrysoberyl_widgets_order"
                                    value="<?php echo esc_attr(implode(',', chrysoberyl_get_widgets_order())); ?>" />
                                <fieldset id="chrysoberyl-widgets-sortable" class="chrysoberyl-widgets-grid">
                                    <legend class="screen-reader-text">
                                        <span><?php _e('Select widgets to enable', 'gawao'); ?></span>
                                    </legend>
                                    <?php
                                    $widget_descriptions = array(
                                        'popular_posts' => __('แสดงบทความยอดนิยมตามจำนวน views', 'gawao'),
                                        'recent_posts' => __('แสดงบทความล่าสุด', 'gawao'),
                                        'trending_tags' => __('แสดง tags ที่มาแรง (Trending tags)', 'gawao'),
                                        'related_posts' => __('บทความที่เกี่ยวข้องตามหมวดหมู่/แท็ก (เหมาะกับหน้า single)', 'gawao'),
                                        'categories' => __('รายการหมวดหมู่พร้อมจำนวนบทความ', 'gawao'),
                                        'search' => __('ช่องค้นหาใน sidebar', 'gawao'),
                                        'social_follow' => __('ปุ่มติดตาม Facebook, Twitter, Line, YouTube ฯลฯ', 'gawao'),
                                        'most_commented' => __('บทความที่มีความเห็นมากที่สุด', 'gawao'),
                                        'archive' => __('อาร์คิฟแยกตามเดือน', 'gawao'),
                                        'custom_html' => __('พื้นที่โฆษณาหรือ HTML กำหนดเอง', 'gawao'),
                                    );
                                    foreach (chrysoberyl_get_widgets_order() as $widget_key):
                                        if (!isset($available_widgets[$widget_key])) {
                                            continue;
                                        }
                                        $widget_name = $available_widgets[$widget_key];
                                        $desc = isset($widget_descriptions[$widget_key]) ? $widget_descriptions[$widget_key] : '';
                                        ?>
                                        <label class="chrysoberyl-widget-item"
                                            data-widget-key="<?php echo esc_attr($widget_key); ?>"
                                            style="display: flex; align-items: flex-start; gap: 10px; margin: 0; padding: 12px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #2271b1; cursor: move;">
                                            <span class="dashicons dashicons-move"
                                                style="color: #72777c; flex-shrink: 0; margin-top: 2px;"
                                                aria-hidden="true"></span>
                                            <span style="flex: 1;">
                                                <input type="checkbox" name="chrysoberyl_enabled_widgets[]"
                                                    value="<?php echo esc_attr($widget_key); ?>" <?php checked(in_array($widget_key, $enabled_widgets, true)); ?> />
                                                <strong><?php echo esc_html($widget_name); ?></strong>
                                                <?php if ($desc): ?>
                                                    <p class="description" style="margin: 5px 0 0 25px; color: #646970;">
                                                        <?php echo esc_html($desc); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </fieldset>
                                <p class="description" style="margin-top: 15px;">
                                    <strong><?php _e('หมายเหตุ:', 'gawao'); ?></strong><br>
                                    <?php _e('• Widgets ที่ถูกเลือกจะแสดงใน Appearance > Widgets และสามารถเพิ่มไปยัง Widget Areas ต่างๆ ได้', 'gawao'); ?><br>
                                    <?php _e('• Widgets ที่ไม่ถูกเลือกจะไม่แสดงใน Widgets area แต่โค้ดยังคงทำงานอยู่', 'gawao'); ?><br>
                                    <?php _e('• การเปลี่ยนแปลงจะมีผลหลังจากบันทึกการตั้งค่า', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Floating Left Ad (Skyscraper)', 'gawao'); ?></th>
                            <?php
                            $floating_left_ad_enabled = get_option('chrysoberyl_floating_left_ad_enabled', '0');
                            $floating_left_ad_size = get_option('chrysoberyl_floating_left_ad_size', '160x600');
                            $floating_left_ad_content = get_option('chrysoberyl_floating_left_ad_content', '');
                            ?>
                            <td>
                                <p>
                                    <label>
                                        <input type="checkbox" name="chrysoberyl_floating_left_ad_enabled" value="1" <?php checked($floating_left_ad_enabled, '1'); ?> />
                                        <?php _e('เปิดใช้โฆษณาแบบลอยติดด้านซ้าย (ขนาด 120x600 หรือ 160x600) แสดงเฉพาะหน้า single post', 'gawao'); ?>
                                    </label>
                                </p>
                                <p style="margin-top: 10px;">
                                    <label
                                        for="chrysoberyl_floating_left_ad_size"><?php _e('ขนาด:', 'gawao'); ?></label>
                                    <select name="chrysoberyl_floating_left_ad_size" id="chrysoberyl_floating_left_ad_size">
                                        <option value="120x600" <?php selected($floating_left_ad_size, '120x600'); ?>>120
                                            × 600</option>
                                        <option value="160x600" <?php selected($floating_left_ad_size, '160x600'); ?>>160
                                            × 600</option>
                                    </select>
                                </p>
                                <p style="margin-top: 10px;">
                                    <label
                                        for="chrysoberyl_floating_left_ad_content"><?php _e('โค้ดโฆษณา (HTML / สคริปต์ AdSense):', 'gawao'); ?></label><br>
                                    <textarea name="chrysoberyl_floating_left_ad_content"
                                        id="chrysoberyl_floating_left_ad_content" class="large-text code" rows="6"
                                        style="width: 100%; max-width: 500px;"><?php echo esc_textarea($floating_left_ad_content); ?></textarea>
                                </p>
                                <p class="description">
                                    <?php _e('ถ้าไม่ใส่โค้ด จะแสดงกรอบ placeholder โฆษณา', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Footer Tab -->
            <?php
            $footer_newsletter_enabled = get_option('chrysoberyl_footer_newsletter_enabled', '1');
            $footer_tags_enabled = get_option('chrysoberyl_footer_tags_enabled', '1');
            $footer_copyright_text = get_option('chrysoberyl_footer_copyright_text', '');
            $nav_menus = wp_get_nav_menus();
            $footer_column_type_options = array(
                'sidebar' => __('Sidebar (Widgets)', 'gawao'),
                'menu' => __('Menu', 'gawao'),
                'social' => __('Social', 'gawao'),
            );
            ?>
            <div id="footer-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'footer' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-editor-kitchensink"></span>
                        <?php _e('Footer Settings', 'gawao'); ?>
                    </h2>
                    <p class="chrysoberyl-section-description">
                        <?php _e('ปรับแต่งส่วน footer: newsletter, tags, คอลัมน์ widget และข้อความ copyright', 'gawao'); ?>
                    </p>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('แสดงส่วน Footer', 'gawao'); ?></th>
                            <td>
                                <?php
                                $footer_menu_section_enabled = get_option('chrysoberyl_footer_menu_section_enabled', '1');
                                $footer_legal_section_enabled = get_option('chrysoberyl_footer_legal_section_enabled', '1');
                                ?>
                                <label class="chrysoberyl-toggle"
                                    style="margin-bottom: 12px; display: flex !important; align-items: center; gap: 12px;">
                                    <input type="hidden" name="chrysoberyl_footer_menu_section_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_footer_menu_section_enabled" value="1" <?php checked($footer_menu_section_enabled, '1'); ?> />
                                    <span class="toggle-slider" style="flex-shrink: 0;"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงส่วนเมนู footer (4 คอลัมน์: About, More from us, Support, Subscribe)', 'gawao'); ?></span>
                                </label>
                                <label class="chrysoberyl-toggle"
                                    style="display: flex !important; align-items: center; gap: 12px;">
                                    <input type="hidden" name="chrysoberyl_footer_legal_section_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_footer_legal_section_enabled" value="1" <?php checked($footer_legal_section_enabled, '1'); ?> />
                                    <span class="toggle-slider" style="flex-shrink: 0;"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงแถบ legal (Logo, Copyright, ลิงก์ Sitemap/FAQ/Privacy/Terms)', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('ลิงก์โซเชียล (Footer)', 'gawao'); ?></th>
                            <td>
                                <?php
                                $fb_url = get_option('chrysoberyl_facebook_url', '');
                                $tw_url = get_option('chrysoberyl_twitter_url', '');
                                $ig_url = get_option('chrysoberyl_instagram_url', '');
                                ?>
                                <p class="description" style="margin-bottom: 10px;">
                                    <?php _e('ใส่ URL สำหรับแสดงใน footer (เว้นว่าง = ไม่แสดงไอคอนนั้น)', 'gawao'); ?>
                                </p>
                                <p><label>Facebook: <input type="url" name="chrysoberyl_facebook_url"
                                            value="<?php echo esc_attr($fb_url); ?>" class="regular-text"
                                            placeholder="https://facebook.com/..." /></label></p>
                                <p><label>Twitter/X: <input type="url" name="chrysoberyl_twitter_url"
                                            value="<?php echo esc_attr($tw_url); ?>" class="regular-text"
                                            placeholder="https://twitter.com/..." /></label></p>
                                <p><label>Instagram: <input type="url" name="chrysoberyl_instagram_url"
                                            value="<?php echo esc_attr($ig_url); ?>" class="regular-text"
                                            placeholder="https://instagram.com/..." /></label></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Newsletter Box', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_footer_newsletter_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_footer_newsletter_enabled" value="1" <?php checked($footer_newsletter_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงกล่องสมัครรับข่าวสาร (Newsletter) ใน footer', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Tags Section', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="chrysoberyl_footer_tags_enabled" value="0" />
                                    <input type="checkbox" name="chrysoberyl_footer_tags_enabled" value="1" <?php checked($footer_tags_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span
                                        class="toggle-label"><?php _e('แสดงส่วน tags มาแรงใน footer', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Footer Columns (Footer1–Footer4)', 'gawao'); ?></th>
                            <td>
                                <p class="description" style="margin-bottom: 14px;">
                                    <?php _e('แต่ละคอลัมน์เลือกได้ว่าจะแสดง: Widget (จาก Appearance > Widgets), Menu หรือ Social', 'gawao'); ?>
                                </p>
                                <div class="gawao-footer-cols-grid">
                                <?php for ($col = 1; $col <= 4; $col++):
                                    $col_type = get_option('chrysoberyl_footer' . $col . '_type', 'sidebar');
                                    $col_menu = get_option('chrysoberyl_footer' . $col . '_menu', 0);
                                    $col_show_heading = get_option('chrysoberyl_footer' . $col . '_show_heading', '1');
                                    $col_heading_text = get_option('chrysoberyl_footer' . $col . '_heading_text', '');
                                    $col_heading_icon = get_option('chrysoberyl_footer' . $col . '_heading_icon', '');
                                    $footer_heading_icons = array(
                                        '' => __('— ไม่มีไอคอน', 'gawao'),
                                        'folder-open' => __('โฟลเดอร์ (folder-open)', 'gawao'),
                                        'info-circle' => __('ข้อมูล (info-circle)', 'gawao'),
                                        'share-alt' => __('แชร์ (share-alt)', 'gawao'),
                                        'link' => __('ลิงก์ (link)', 'gawao'),
                                        'list' => __('รายการ (list)', 'gawao'),
                                        'sitemap' => __('แผนผัง (sitemap)', 'gawao'),
                                        'address-book' => __('สมุดที่อยู่ (address-book)', 'gawao'),
                                        'envelope' => __('อีเมล (envelope)', 'gawao'),
                                        'phone' => __('โทรศัพท์ (phone)', 'gawao'),
                                        'map-marker-alt' => __('ตำแหน่ง (map-marker-alt)', 'gawao'),
                                        'th-large' => __('กริด (th-large)', 'gawao'),
                                        'bars' => __('เมนู (bars)', 'gawao'),
                                        'chevron-right' => __('ลูกศร (chevron-right)', 'gawao'),
                                        'star' => __('ดาว (star)', 'gawao'),
                                        'heart' => __('หัวใจ (heart)', 'gawao'),
                                        'bookmark' => __('ที่คั่น (bookmark)', 'gawao'),
                                    );
                                    ?>
                                    <div class="chrysoberyl-footer-col-block" data-col="<?php echo (int) $col; ?>">
                                        <strong><?php echo esc_html(sprintf(__('Footer%d', 'gawao'), $col)); ?></strong>
                                        <div style="margin-top: 8px;">
                                            <label>
                                                <?php _e('แสดงเป็น:', 'gawao'); ?>
                                                <select name="chrysoberyl_footer<?php echo (int) $col; ?>_type"
                                                    class="chrysoberyl-footer-type-select" style="margin-left: 6px;">
                                                    <?php foreach ($footer_column_type_options as $val => $label): ?>
                                                        <option value="<?php echo esc_attr($val); ?>" <?php selected($col_type, $val); ?>><?php echo esc_html($label); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                        </div>
                                        <?php if (!empty($nav_menus)): ?>
                                            <div class="chrysoberyl-footer-menu-opt"
                                                style="margin-top: 10px; display: <?php echo $col_type === 'menu' ? 'block' : 'none'; ?>;">
                                                <label>
                                                    <?php _e('เลือกเมนู:', 'gawao'); ?>
                                                    <select name="chrysoberyl_footer<?php echo (int) $col; ?>_menu"
                                                        style="margin-left: 6px; min-width: 200px;">
                                                        <option value="0">— <?php _e('เลือกเมนู', 'gawao'); ?> —</option>
                                                        <?php foreach ($nav_menus as $menu): ?>
                                                            <option value="<?php echo esc_attr($menu->term_id); ?>" <?php selected($col_menu, $menu->term_id); ?>>
                                                                <?php echo esc_html($menu->name); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </label>
                                            </div>
                                        <?php endif; ?>
                                        <div class="chrysoberyl-footer-sidebar-hint"
                                            style="margin-top: 10px; padding: 8px 10px; background: #f0f6fc; border-radius: 4px; display: <?php echo $col_type === 'sidebar' ? 'block' : 'none'; ?>;">
                                            <p class="description" style="margin: 0;">
                                                <?php _e('เนื้อหา: ไปที่ Appearance → Widgets แล้วเลือกพื้นที่ Footer1–Footer4 เพื่อเพิ่ม/จัดเรียง Widget ที่ต้องการ (Custom HTML, Categories, Social Follow ฯลฯ)', 'gawao'); ?>
                                            </p>
                                        </div>
                                        <div class="chrysoberyl-footer-heading-opt"
                                            style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e0e0e0; display: <?php echo ($col_type === 'menu' || $col_type === 'sidebar') ? 'block' : 'none'; ?>;">
                                            <p style="margin: 0 0 6px; font-weight: 600;">
                                                <?php _e('หัวข้อและไอคอน', 'gawao'); ?>
                                            </p>
                                            <?php
                                            if (function_exists('chrysoberyl_theme_ml_render_text_lang_row')) {
                                                chrysoberyl_theme_ml_render_text_lang_row('footer' . (int) $col . '_heading_text');
                                            }
                                            ?>
                                            <label class="chrysoberyl-toggle" style="display: inline-flex; margin-right: 15px;">
                                                <input type="hidden"
                                                    name="chrysoberyl_footer<?php echo (int) $col; ?>_show_heading" value="0" />
                                                <input type="checkbox"
                                                    name="chrysoberyl_footer<?php echo (int) $col; ?>_show_heading" value="1"
                                                    <?php checked($col_show_heading, '1'); ?> />
                                                <span class="toggle-slider"></span>
                                                <span class="toggle-label"><?php _e('แสดงหัวข้อ', 'gawao'); ?></span>
                                            </label>
                                            <label style="display: inline-block; margin-top: 6px;">
                                                <?php _e('ข้อความหัวข้อ:', 'gawao'); ?>
                                                <input type="text"
                                                    id="chrysoberyl_footer<?php echo (int) $col; ?>_heading_text"
                                                    name="chrysoberyl_footer<?php echo (int) $col; ?>_heading_text"
                                                    value="<?php echo esc_attr($col_heading_text); ?>" class="regular-text"
                                                    style="margin-left: 6px; min-width: 180px;"
                                                    placeholder="<?php echo esc_attr__('เช่น หมวดหมู่, เกี่ยวกับเรา', 'gawao'); ?>" />
                                            </label>
                                            <label style="display: inline-block; margin-top: 6px; margin-left: 15px;">
                                                <?php _e('ไอคอนหัวข้อ:', 'gawao'); ?>
                                                <select name="chrysoberyl_footer<?php echo (int) $col; ?>_heading_icon"
                                                    style="margin-left: 6px; min-width: 200px;">
                                                    <?php foreach ($footer_heading_icons as $icon_val => $icon_label): ?>
                                                        <option value="<?php echo esc_attr($icon_val); ?>" <?php selected($col_heading_icon, $icon_val); ?>>
                                                            <?php echo esc_html($icon_label); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                            <p class="description" style="margin: 6px 0 0;">
                                                <?php _e('เว้นว่าง = ใช้ชื่อเมนู (Menu) หรือหัวข้อตามคอลัมน์ (Sidebar)', 'gawao'); ?>
                                            </p>
                                        </div>
                                        <div class="chrysoberyl-footer-social-hint"
                                            style="margin-top: 10px; padding: 8px 10px; background: #fff8e5; border-radius: 4px; display: <?php echo $col_type === 'social' ? 'block' : 'none'; ?>;">
                                            <p class="description" style="margin: 0;">
                                                <strong><?php _e('เมื่อเลือก Social', 'gawao'); ?></strong> —
                                                <?php _e('จะแสดงปุ่มโซเชียล (Facebook, Twitter, Instagram, YouTube). ลิงก์ปัจจุบันเป็นตัวอย่าง (#). ถ้าต้องการกำหนด URL จริง ให้เลือก "Sidebar (Widgets)" แล้วไปที่ Appearance → Widgets → Footer นี้ แล้วใส่ Widget "Chrysoberyl - Theme: Social Follow" แล้วกรอกลิงก์ใน Widget', 'gawao'); ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label
                                    for="chrysoberyl_footer_copyright_text"><?php _e('Copyright Text', 'gawao'); ?></label>
                            </th>
                            <td>
                                <?php
                                if (function_exists('chrysoberyl_theme_ml_render_text_lang_row')) {
                                    chrysoberyl_theme_ml_render_text_lang_row('footer_copyright_text');
                                }
                                ?>
                                <textarea name="chrysoberyl_footer_copyright_text" id="chrysoberyl_footer_copyright_text"
                                    class="large-text" rows="3"
                                    style="width: 100%; max-width: 500px;"><?php echo esc_textarea($footer_copyright_text); ?></textarea>
                                <p class="description">
                                    <?php _e('ข้อความด้านซ้ายของแถบ copyright (เว้นว่าง = ใช้ค่าเริ่มต้น). ใช้ {year} สำหรับปี, {sitename} สำหรับชื่อเว็บ', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Footer Menus', 'gawao'); ?></th>
                            <td>
                                <p class="description">
                                    <?php _e('จัดการเมนูที่ Appearance → Menus: ตำแหน่ง "Footer Menu" (แถวบนขวา) และ "Footer Copyright Menu" (แถวล่างซ้าย)', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Security Lite Settings Tab -->
            <div id="security-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'security' ? 'active' : ''; ?>">
                <input type="hidden" name="gawao_sec_settings_present" value="1" />
                <?php
                $sec_lockout     = get_option('gawao_sec_lockout_enabled', '1');
                $sec_attempts    = absint(get_option('gawao_sec_lockout_attempts', 5));
                $sec_window      = absint(get_option('gawao_sec_lockout_window', 15));
                $sec_lock_mins   = absint(get_option('gawao_sec_lockout_minutes', 30));
                $sec_block_enum   = get_option('gawao_sec_block_enum', '1');
                $sec_block_xmlrpc = get_option('gawao_sec_block_xmlrpc', '1');
                $sec_hsts         = get_option('gawao_sec_hsts', '1');
                $sec_hardening    = get_option('gawao_sec_hardening', '1');
                $sec_htaccess     = function_exists('gawao_sec_htaccess_status') ? gawao_sec_htaccess_status() : array('exists' => false, 'writable' => false, 'active' => false);
                $sec_2fa         = get_option('gawao_sec_2fa_enabled', '1');
                $sec_ts_login    = get_option('gawao_sec_turnstile_login', '1');
                $sec_ts_comments = get_option('gawao_sec_turnstile_comments', '1');
                $sec_ts_site       = (string) get_option('gawao_sec_turnstile_site_key', '');
                $sec_ts_secret_raw = trim((string) get_option('gawao_sec_turnstile_secret_key', ''));
                $sec_ts_secret     = '' !== $sec_ts_secret_raw;
                $sec_ts_secret_ok  = $sec_ts_secret && (bool) preg_match('/^(0x4|[123]x00)/', $sec_ts_secret_raw);
                $sec_ts_secret_pfx = $sec_ts_secret ? substr($sec_ts_secret_raw, 0, 6) . '••••' : '';
                $sec_tg_login    = get_option('gawao_sec_tg_on_login', '0');
                $sec_tg_lockout  = get_option('gawao_sec_tg_on_lockout', '1');
                $sec_tg_set      = '' !== trim((string) get_option('gawao_sec_tg_token', ''));
                $sec_tg_chat     = (string) get_option('gawao_sec_tg_chat_id', '');
                $sec_locked_ips  = function_exists('gawao_sec_get_locked_ips') ? gawao_sec_get_locked_ips() : array();
                $sec_auditor_tg  = '' !== trim((string) get_option('gawao_auditor_tg_token', ''));
                ?>
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-shield"></span>
                        <?php _e('Gawao Security Lite (Zero-Cookie · Cache-Safe)', 'gawao'); ?>
                    </h2>
                    <p class="description" style="margin: 0 0 18px;">
                        <?php _e('Lightweight built-in security replacing heavy plugins like AIOS without setting frontend cookies (preserves Cloudflare CF=HIT). Emergency kill-switch in wp-config.php: define(\'GAWAO_DISABLE_SECURITY_LITE\', true);', 'gawao'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Login Brute-Force Lockout', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="gawao_sec_lockout_enabled" value="0" />
                                    <input type="checkbox" name="gawao_sec_lockout_enabled" value="1" <?php checked($sec_lockout, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Temporarily lock IP after repeated failed logins (Cloudflare CF-Connecting-IP aware)', 'gawao'); ?></span>
                                </label>
                                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:8px;">
                                    <label><?php _e('Max attempts:', 'gawao'); ?> <input type="number" name="gawao_sec_lockout_attempts" value="<?php echo esc_attr($sec_attempts); ?>" min="3" max="20" style="width:70px;" /></label>
                                    <label><?php _e('Window (min):', 'gawao'); ?> <input type="number" name="gawao_sec_lockout_window" value="<?php echo esc_attr($sec_window); ?>" min="5" max="60" style="width:70px;" /></label>
                                    <label><?php _e('Lockout (min):', 'gawao'); ?> <input type="number" name="gawao_sec_lockout_minutes" value="<?php echo esc_attr($sec_lock_mins); ?>" min="5" max="1440" style="width:80px;" /></label>
                                </div>
                                <div style="margin-top:10px;display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                                    <span style="font-size:12.5px;color:#475569;">
                                        <?php printf(esc_html__('Currently locked IPs: %d', 'gawao'), count($sec_locked_ips)); ?>
                                    </span>
                                    <?php if (!empty($sec_locked_ips)) : ?>
                                        <button type="button" id="gawao-sec-unlock-all-btn" class="button button-small"><?php _e('Unlock All IPs', 'gawao'); ?></button>
                                    <?php endif; ?>
                                    <span id="gawao-sec-unlock-out" style="font-size:12.5px;font-weight:600;"></span>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Hardening, XML-RPC & HSTS', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="gawao_sec_block_xmlrpc" value="0" />
                                    <input type="checkbox" name="gawao_sec_block_xmlrpc" value="1" <?php checked($sec_block_xmlrpc, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Block xmlrpc.php completely (HTTP 403 Forbidden — stops brute-force amplification)', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="gawao_sec_hsts" value="0" />
                                    <input type="checkbox" name="gawao_sec_hsts" value="1" <?php checked($sec_hsts, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Send Strict-Transport-Security (HSTS) header automatically on live HTTPS sites', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="gawao_sec_block_enum" value="0" />
                                    <input type="checkbox" name="gawao_sec_block_enum" value="1" <?php checked($sec_block_enum, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Block ?author=N scanning & hide /wp-json/wp/v2/users for logged-out guests', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="gawao_sec_hardening" value="0" />
                                    <input type="checkbox" name="gawao_sec_hardening" value="1" <?php checked($sec_hardening, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Remove X-Powered-By header, disable XML-RPC pingback & hide RSS WP version', 'gawao'); ?></span>
                                </label>

                                <div style="margin-top:14px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;max-width:620px;">
                                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                                        <div>
                                            <strong style="font-size:13px;color:#0f172a;"><?php _e('Server-Level .htaccess Shield (Apache / LiteSpeed)', 'gawao'); ?></strong>
                                            <span id="gawao-sec-ht-badge" style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;margin-left:6px;background:<?php echo !empty($sec_htaccess['active']) ? '#dcfce7;color:#166534;' : '#e2e8f0;color:#475569;'; ?>">
                                                <?php echo !empty($sec_htaccess['active']) ? esc_html__('Active in .htaccess', 'gawao') : esc_html__('PHP-level only', 'gawao'); ?>
                                            </span>
                                            <div style="font-size:12px;color:#64748b;margin-top:3px;">
                                                <?php _e('Blocks xmlrpc.php, readme.html & debug.log at web server level before PHP boots (zero CPU overhead).', 'gawao'); ?>
                                            </div>
                                        </div>
                                        <div>
                                            <?php if (!empty($sec_htaccess['writable'])) : ?>
                                                <button type="button" id="gawao-sec-ht-btn" class="button" data-mode="<?php echo !empty($sec_htaccess['active']) ? 'remove' : 'apply'; ?>">
                                                    <?php echo !empty($sec_htaccess['active']) ? esc_html__('Remove .htaccess Rules', 'gawao') : esc_html__('Apply .htaccess Rules', 'gawao'); ?>
                                                </button>
                                            <?php else : ?>
                                                <span style="font-size:12px;color:#94a3b8;"><?php _e('.htaccess not writable (PHP 403 block still active)', 'gawao'); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div id="gawao-sec-ht-out" style="font-size:12px;font-weight:600;margin-top:6px;"></div>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('2FA (Google Authenticator)', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="gawao_sec_2fa_enabled" value="0" />
                                    <input type="checkbox" name="gawao_sec_2fa_enabled" value="1" <?php checked($sec_2fa, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Enable opt-in TOTP 2FA (RFC 6238 + 8 backup recovery codes)', 'gawao'); ?></span>
                                </label>
                                <p class="description" style="margin-top:8px;">
                                    <?php _e('Each user activates 2FA on their own profile page:', 'gawao'); ?>
                                    <a href="<?php echo esc_url(admin_url('profile.php')); ?>"><strong><?php _e('Users → Profile → Gawao 2FA', 'gawao'); ?></strong></a>.
                                    <?php _e('Emergency bypass: define(\'GAWAO_DISABLE_2FA\', true); in wp-config.php.', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Cloudflare Turnstile (Free Anti-Spam)', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle" style="margin-bottom: 8px;">
                                    <input type="hidden" name="gawao_sec_turnstile_login" value="0" />
                                    <input type="checkbox" name="gawao_sec_turnstile_login" value="1" <?php checked($sec_ts_login, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Protect Login form (wp-login.php)', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle" style="margin-bottom: 12px;">
                                    <input type="hidden" name="gawao_sec_turnstile_comments" value="0" />
                                    <input type="checkbox" name="gawao_sec_turnstile_comments" value="1" <?php checked($sec_ts_comments, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Protect Guest Comment form (replaces AIOS cookie anti-spam without breaking Cloudflare cache)', 'gawao'); ?></span>
                                </label>
                                <div style="display:grid;gap:10px;max-width:480px;margin-top:6px;">
                                    <div>
                                        <label style="display:block;font-weight:600;margin-bottom:4px;"><?php _e('Turnstile Site Key', 'gawao'); ?></label>
                                        <input type="text" name="gawao_sec_turnstile_site_key" value="<?php echo esc_attr($sec_ts_site); ?>" placeholder="0x4AAAAAAA..." class="regular-text" style="width:100%;" />
                                    </div>
                                    <div>
                                        <label style="display:block;font-weight:600;margin-bottom:4px;">
                                            <?php _e('Turnstile Secret Key', 'gawao'); ?>
                                            <?php if ($sec_ts_secret && $sec_ts_secret_ok) : ?>
                                                <span style="display:inline-block;padding:1px 8px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;margin-left:6px;"><?php echo esc_html__('Configured', 'gawao') . ' (' . esc_html($sec_ts_secret_pfx) . ')'; ?></span>
                                            <?php elseif ($sec_ts_secret && !$sec_ts_secret_ok) : ?>
                                                <span style="display:inline-block;padding:1px 8px;border-radius:999px;background:#fee2e2;color:#991b1b;font-size:11px;margin-left:6px;"><?php _e('Invalid format — expected 0x4... (browser may have autofilled password)', 'gawao'); ?></span>
                                            <?php endif; ?>
                                        </label>
                                        <input type="password" name="gawao_sec_turnstile_secret_key" value="" placeholder="<?php echo esc_attr($sec_ts_secret ? '•••••••••••••••• (leave blank to keep)' : '0x4AAAAAAA...'); ?>" class="regular-text" style="width:100%;" autocomplete="new-password" data-lpignore="true" />
                                        <?php if ($sec_ts_secret) : ?>
                                            <label style="display:inline-flex;align-items:center;gap:5px;margin-top:4px;font-size:12px;"><input type="checkbox" name="gawao_sec_clear_turnstile_secret" value="1" /> <?php _e('Clear Secret Key', 'gawao'); ?></label>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <p class="description" style="margin-top:6px;">
                                    <?php _e('Get free keys at Cloudflare Dashboard → Turnstile. Leave empty to disable Turnstile completely (0 scripts loaded).', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Telegram Security Alerts', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle" style="margin-bottom: 8px;">
                                    <input type="hidden" name="gawao_sec_tg_on_lockout" value="0" />
                                    <input type="checkbox" name="gawao_sec_tg_on_lockout" value="1" <?php checked($sec_tg_lockout, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Alert on Brute-Force IP Lockout', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle" style="margin-bottom: 12px;">
                                    <input type="hidden" name="gawao_sec_tg_on_login" value="0" />
                                    <input type="checkbox" name="gawao_sec_tg_on_login" value="1" <?php checked($sec_tg_login, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Alert on every Administrator Login', 'gawao'); ?></span>
                                </label>
                                <div style="display:grid;gap:10px;max-width:480px;margin-top:6px;">
                                    <div>
                                        <label style="display:block;font-weight:600;margin-bottom:4px;">
                                            <?php _e('Telegram Bot Token', 'gawao'); ?>
                                            <?php if ($sec_tg_set) : ?>
                                                <span style="display:inline-block;padding:1px 8px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;margin-left:6px;"><?php _e('Configured', 'gawao'); ?></span>
                                            <?php elseif ($sec_auditor_tg) : ?>
                                                <span style="display:inline-block;padding:1px 8px;border-radius:999px;background:#dbeafe;color:#1e40af;font-size:11px;margin-left:6px;"><?php _e('Using Site Auditor Bot', 'gawao'); ?></span>
                                            <?php endif; ?>
                                        </label>
                                        <input type="password" id="gawao_sec_tg_token" name="gawao_sec_tg_token" value="" placeholder="<?php echo esc_attr($sec_tg_set ? '•••••••••••••••• (leave blank to keep)' : ($sec_auditor_tg ? 'Leave blank to reuse Gawao Site Auditor Bot' : '123456:ABC-DEF...')); ?>" class="regular-text" style="width:100%;" autocomplete="new-password" data-lpignore="true" />
                                        <?php if ($sec_tg_set) : ?>
                                            <label style="display:inline-flex;align-items:center;gap:5px;margin-top:4px;font-size:12px;"><input type="checkbox" name="gawao_sec_clear_tg" value="1" /> <?php _e('Clear Token', 'gawao'); ?></label>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <label style="display:block;font-weight:600;margin-bottom:4px;"><?php _e('Telegram Chat ID', 'gawao'); ?></label>
                                        <input type="text" id="gawao_sec_tg_chat_id" name="gawao_sec_tg_chat_id" value="<?php echo esc_attr($sec_tg_chat); ?>" placeholder="<?php echo esc_attr($sec_auditor_tg ? 'Leave blank to reuse Site Auditor Chat ID' : '123456789'); ?>" class="regular-text" style="width:100%;" />
                                    </div>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <button type="button" id="gawao-sec-test-tg-btn" class="button"><?php _e('Send Test Telegram Alert', 'gawao'); ?></button>
                                        <span id="gawao-sec-test-tg-out" style="font-size:12.5px;font-weight:600;"></span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
                <script>
                jQuery(function($) {
                    $('#gawao-sec-unlock-all-btn').on('click', function() {
                        var $b = $(this), $out = $('#gawao-sec-unlock-out');
                        $b.prop('disabled', true);
                        $.post(chrysoberylAdmin.ajaxurl, { action: 'gawao_sec_unlock_all', nonce: chrysoberylAdmin.nonce })
                            .done(function(res) {
                                $out.css('color', res.success ? '#16a34a' : '#dc2626').text(res.data && res.data.message ? res.data.message : 'Done');
                                if (res.success) $b.hide();
                            })
                            .always(function() { $b.prop('disabled', false); });
                    });
                    $('#gawao-sec-ht-btn').on('click', function() {
                        var $b = $(this), $out = $('#gawao-sec-ht-out'), $badge = $('#gawao-sec-ht-badge');
                        var mode = $b.attr('data-mode') || 'apply';
                        $b.prop('disabled', true); $out.text('...');
                        $.post(chrysoberylAdmin.ajaxurl, {
                            action: 'gawao_sec_toggle_htaccess',
                            nonce: chrysoberylAdmin.nonce,
                            mode: mode
                        })
                            .done(function(res) {
                                $out.css('color', res.success ? '#16a34a' : '#dc2626').text(res.data && res.data.message ? res.data.message : 'Done');
                                if (res.success && res.data) {
                                    var act = !!res.data.active;
                                    $b.attr('data-mode', act ? 'remove' : 'apply').text(act ? '<?php echo esc_js(__('Remove .htaccess Rules', 'gawao')); ?>' : '<?php echo esc_js(__('Apply .htaccess Rules', 'gawao')); ?>');
                                    $badge.text(act ? '<?php echo esc_js(__('Active in .htaccess', 'gawao')); ?>' : '<?php echo esc_js(__('PHP-level only', 'gawao')); ?>')
                                        .css({ background: act ? '#dcfce7' : '#e2e8f0', color: act ? '#166534' : '#475569' });
                                }
                            })
                            .always(function() { $b.prop('disabled', false); });
                    });
                    $('#gawao-sec-test-tg-btn').on('click', function() {
                        var $b = $(this), $out = $('#gawao-sec-test-tg-out');
                        $b.prop('disabled', true); $out.text('...');
                        $.post(chrysoberylAdmin.ajaxurl, {
                            action: 'gawao_sec_test_tg',
                            nonce: chrysoberylAdmin.nonce,
                            token: $.trim($('#gawao_sec_tg_token').val() || ''),
                            chat: $.trim($('#gawao_sec_tg_chat_id').val() || '')
                        })
                            .done(function(res) {
                                $out.css('color', res.success ? '#16a34a' : '#dc2626').text(res.data && res.data.message ? res.data.message : 'Done');
                            })
                            .always(function() { $b.prop('disabled', false); });
                    });
                });
                </script>
            </div>

            <!-- Smart AdSense Tab -->
            <div id="adsense-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'adsense' ? 'active' : ''; ?>">
                <input type="hidden" name="gawao_ads_settings_present" value="1" />
                <?php
                $ads_enabled      = get_option('gawao_ads_enabled', '0');
                $ads_hide_admins  = get_option('gawao_ads_hide_admins', '1');
                $ads_load_script  = get_option('gawao_ads_load_script', '0');
                $ads_pub_id       = (string) get_option('gawao_ads_pub_id', '');
                $ads_detected_pub = function_exists('gawao_smart_ads_get_pub_id') ? gawao_smart_ads_get_pub_id() : '';
                $ads_label        = (string) get_option('gawao_ads_label', 'Advertisement');
                $ads_top_after_p  = absint(get_option('gawao_ads_top_after_p', 2));
                $ads_mid_min_p    = absint(get_option('gawao_ads_mid_min_p', 8));
                $ads_slot_top     = (string) get_option('gawao_ads_slot_top', '');
                $ads_slot_mid     = (string) get_option('gawao_ads_slot_mid', '');
                $ads_slot_after   = (string) get_option('gawao_ads_slot_after', '');
                $ads_slot_sidebar = (string) get_option('gawao_ads_slot_sidebar', '');
                ?>
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-megaphone"></span>
                        <?php _e('Gawao Smart AdSense (High-CTR · Zero-CLS · Clean UX)', 'gawao'); ?>
                    </h2>
                    <p class="description" style="margin: 0 0 14px;">
                        <?php _e('Replaces cluttered Auto Ads with up to 4 curated high-CTR placements on single articles only (Homepage, Archives & Search stay 100% clean). Automatically skips nested tables/code/lists, reserves min-height (CLS = 0), lazy-loads on scroll, and collapses gracefully if unfilled.', 'gawao'); ?>
                    </p>

                    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:13px;line-height:1.65;color:#1e3a8a;">
                        <strong style="display:block;margin-bottom:4px;"><?php _e('Recommended Setup (Maximum Revenue + Zero Annoyance):', 'gawao'); ?></strong>
                        1. <?php _e('In AdSense Dashboard → Ads → By site → Edit: turn OFF "In-page ads", "Side rail", and "Vignette" (optional: keep only "Anchor ads — Bottom edge").', 'gawao'); ?><br />
                        2. <?php _e('In AdSense → Ads → By ad unit: create In-article units (for Top & Mid) and Display units (for After-Content & Sidebar).', 'gawao'); ?><br />
                        3. <?php _e('Paste either the 10-digit Slot ID OR the entire <ins> code snippet below — Gawao extracts the Slot ID cleanly on Save.', 'gawao'); ?>
                    </div>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Enable Smart AdSense', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="gawao_ads_enabled" value="0" />
                                    <input type="checkbox" name="gawao_ads_enabled" value="1" <?php checked($ads_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Activate Smart AdSense Slots on Single Posts', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle" style="margin-bottom: 10px;">
                                    <input type="hidden" name="gawao_ads_hide_admins" value="0" />
                                    <input type="checkbox" name="gawao_ads_hide_admins" value="1" <?php checked($ads_hide_admins, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Hide ads for logged-in Administrators (prevents accidental self-clicks)', 'gawao'); ?></span>
                                </label>
                                <br />
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="gawao_ads_load_script" value="0" />
                                    <input type="checkbox" name="gawao_ads_load_script" value="1" <?php checked($ads_load_script, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php _e('Load adsbygoogle.js via theme (leave OFF if Google Site Kit already loads AdSense)', 'gawao'); ?></span>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gawao_ads_pub_id"><?php _e('AdSense Publisher ID', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="gawao_ads_pub_id" name="gawao_ads_pub_id" value="<?php echo esc_attr($ads_pub_id); ?>" placeholder="<?php echo esc_attr($ads_detected_pub ? $ads_detected_pub . ' (auto-detected from Site Kit)' : 'ca-pub-1234567890123456'); ?>" class="regular-text" style="max-width:380px;width:100%;" />
                                <?php if ('' === $ads_pub_id && '' !== $ads_detected_pub) : ?>
                                    <span style="display:inline-block;padding:2px 9px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11.5px;font-weight:700;margin-left:8px;">
                                        <?php echo esc_html__('Auto-detected from Site Kit:', 'gawao') . ' ' . esc_html($ads_detected_pub); ?>
                                    </span>
                                <?php endif; ?>
                                <p class="description">
                                    <?php _e('Leave blank to automatically reuse your Google Site Kit AdSense Publisher ID, or enter ca-pub-XXXXXXXXXXXXXXXX manually.', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gawao_ads_label"><?php _e('Ad Slot Label', 'gawao'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="gawao_ads_label" name="gawao_ads_label" value="<?php echo esc_attr($ads_label); ?>" placeholder="Advertisement" style="width:240px;" />
                                <p class="description">
                                    <?php _e('Subtle micro-label shown above each ad unit (leave blank to hide).', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Slot 1: Top In-Article', 'gawao'); ?></th>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                                    <input type="text" name="gawao_ads_slot_top" value="<?php echo esc_attr($ads_slot_top); ?>" placeholder="<?php esc_attr_e('Slot ID (e.g. 1234567890) or paste <ins> snippet', 'gawao'); ?>" class="regular-text" style="max-width:340px;width:100%;" />
                                    <label style="font-size:13px;">
                                        <?php _e('After paragraph:', 'gawao'); ?>
                                        <input type="number" name="gawao_ads_top_after_p" value="<?php echo esc_attr($ads_top_after_p); ?>" min="1" max="6" style="width:68px;margin-left:4px;" />
                                    </label>
                                </div>
                                <p class="description">
                                    <?php _e('#1 Highest CTR position. Supports single Slot ID or comma-separated rotation pool (e.g. 1234567890:in_article, 9876543210:display) to mix In-article & image Display banners randomly.', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Slot 2: Mid-Article (Long Posts)', 'gawao'); ?></th>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                                    <input type="text" name="gawao_ads_slot_mid" value="<?php echo esc_attr($ads_slot_mid); ?>" placeholder="<?php esc_attr_e('Slot ID (e.g. 2345678901) or paste <ins> snippet', 'gawao'); ?>" class="regular-text" style="max-width:340px;width:100%;" />
                                    <label style="font-size:13px;">
                                        <?php _e('Min paragraphs required:', 'gawao'); ?>
                                        <input type="number" name="gawao_ads_mid_min_p" value="<?php echo esc_attr($ads_mid_min_p); ?>" min="5" max="20" style="width:68px;margin-left:4px;" />
                                    </label>
                                </div>
                                <p class="description">
                                    <?php _e('Only appears on longer articles so short news posts never look cluttered. Recommended Ad Unit type: "In-article ads".', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Slot 3: After Article Content', 'gawao'); ?></th>
                            <td>
                                <input type="text" name="gawao_ads_slot_after" value="<?php echo esc_attr($ads_slot_after); ?>" placeholder="<?php esc_attr_e('Slot ID (e.g. 3456789012) or paste <ins> snippet', 'gawao'); ?>" class="regular-text" style="max-width:340px;width:100%;" />
                                <p class="description">
                                    <?php _e('#2 Highest CTR position — shown cleanly right after the article ends (above Share / Tags / Related Posts). Recommended: "Display ads" (Responsive).', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e('Slot 4: Sticky Sidebar (Desktop)', 'gawao'); ?></th>
                            <td>
                                <input type="text" name="gawao_ads_slot_sidebar" value="<?php echo esc_attr($ads_slot_sidebar); ?>" placeholder="<?php esc_attr_e('Slot ID (e.g. 4567890123) or paste <ins> snippet', 'gawao'); ?>" class="regular-text" style="max-width:340px;width:100%;" />
                                <p class="description">
                                    <?php _e('Stays visible while desktop readers scroll; automatically hidden on mobile to keep mobile clean. Recommended: "Display ads" (Square / Vertical).', 'gawao'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php
                $hm_layout_val    = (string) get_option('chrysoberyl_home_layout', 'magazine');
                $ads_home_enabled = (string) get_option('gawao_ads_home_enabled', '1');
                $ads_home_1       = (string) get_option('gawao_ads_home_1', '');
                $ads_home_2       = (string) get_option('gawao_ads_home_2', '');
                $ads_home_3       = (string) get_option('gawao_ads_home_3', '');
                $ads_home_4       = (string) get_option('gawao_ads_home_4', '');
                ?>
                <div class="chrysoberyl-settings-section" style="margin-top:24px;">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-layout"></span>
                        <?php _e('Homepage Magazine + Learning Hub & Manual AdSense (4 Slots)', 'gawao'); ?>
                    </h2>
                    <p class="description" style="margin:0 0 16px;">
                        <?php echo esc_html(gawao_admin_t('Configure the 6-zone Homepage (supports all 6 Polylang languages automatically) and 4 Manual AdSense placements. Leave any ad field blank to hide that slot automatically.', 'ควบคุมโครงสร้างหน้าแรก 6 โซน (รองรับ Polylang ครบทั้ง 6 ภาษาอัตโนมัติ) และช่องวางโค้ดโฆษณา Manual AdSense บนหน้าแรกทั้ง 4 จุด — ช่องไหนเว้นว่างไว้ ระบบจะซ่อนให้อัตโนมัติ ไม่มีกรอบเปล่าโผล่หน้าบ้าน')); ?>
                    </p>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Homepage Layout Mode', 'gawao'); ?></th>
                            <td>
                                <select name="chrysoberyl_home_layout" style="min-width:340px;">
                                    <option value="magazine" <?php selected($hm_layout_val, 'magazine'); ?>><?php echo esc_html(gawao_admin_t('Magazine + Learning Hub (6 Category Zones — Recommended)', 'Magazine + Learning Hub (6 โซนแยกหมวดหมู่ — แนะนำ)')); ?></option>
                                    <option value="classic" <?php selected($hm_layout_val, 'classic'); ?>><?php echo esc_html(gawao_admin_t('Classic Chronological Feed', 'Classic Chronological Feed (ฟีดข่าวล่าสุดรวมแบบเดิม)')); ?></option>
                                </select>
                                <p class="description">
                                    <?php echo esc_html(gawao_admin_t('Switch homepage layout instantly without creating a static page or changing Settings → Reading.', 'สลับรูปแบบหน้าแรกได้ทันทีโดยไม่ต้องสร้าง Page ใหม่หรือแก้ Settings → Reading')); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Enable Homepage Manual Ads', 'gawao'); ?></th>
                            <td>
                                <label class="chrysoberyl-toggle">
                                    <input type="hidden" name="gawao_ads_home_enabled" value="0" />
                                    <input type="checkbox" name="gawao_ads_home_enabled" value="1" <?php checked($ads_home_enabled, '1'); ?> />
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label"><?php echo esc_html(gawao_admin_t('Show Manual AdSense slots on the Homepage (Note: if "Hide ads for Administrators" is enabled above, preview ads in an Incognito window).', 'เปิดแสดง Manual AdSense บนหน้าแรก (หมายเหตุ: ถ้าเปิด Hide ads for Administrators ด้านบนไว้ เวลาเช็กโฆษณาให้เปิดดูในโหมดไม่ระบุตัวตน / Incognito)')); ?></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Homepage Ad #1: Below Hero / Hub Strip', 'gawao'); ?></th>
                            <td>
                                <input type="text" name="gawao_ads_home_1" value="<?php echo esc_attr($ads_home_1); ?>" placeholder="<?php echo esc_attr(gawao_admin_t('Paste Slot ID or full <ins class="adsbygoogle"> snippet', 'วางเลข Slot ID หรือวางโค้ด <ins class="adsbygoogle"> ทั้งก้อน')); ?>" class="regular-text" style="max-width:440px;width:100%;" />
                                <p class="description"><?php echo esc_html(gawao_admin_t('High-viewability banner below the Quick Hub strip (80%+ viewability) · Recommended: Display Ads (Horizontal).', 'จุดพักสายตาแรกใต้แถบทางลัด (Viewability 80%+) · แนะนำสร้าง Ad Unit แบบ Display Ads (แนวนอน / Horizontal)')); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Homepage Ad #2: News Grid Card #4 (In-Feed)', 'gawao'); ?></th>
                            <td>
                                <input type="text" name="gawao_ads_home_2" value="<?php echo esc_attr($ads_home_2); ?>" placeholder="<?php echo esc_attr(gawao_admin_t('Paste full In-Feed <ins> snippet or Slot ID', 'วางโค้ด <ins> ของ In-Feed Ad ทั้งก้อน (ระบบดึง layout-key ให้อัตโนมัติ) หรือใส่ Slot ID')); ?>" class="regular-text" style="max-width:440px;width:100%;" />
                                <p class="description"><?php echo esc_html(gawao_admin_t('Blends seamlessly as Card #4 in the News grid · Recommended: In-feed ads (paste full <ins> snippet) or Display Square.', 'แทรกเนียนเป็นการ์ดใบที่ 4 ในหมวดข่าวสาร (CTR สูงสุดทั้งคอมและมือถือ) · แนะนำสร้างแบบ In-feed ads แล้ววางโค้ด <ins> ทั้งก้อน')); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Homepage Ad #3: Right Sidebar Sticky (Desktop)', 'gawao'); ?></th>
                            <td>
                                <input type="text" name="gawao_ads_home_3" value="<?php echo esc_attr($ads_home_3); ?>" placeholder="<?php echo esc_attr(gawao_admin_t('Paste Slot ID or <ins> snippet (supports 300x600 / 300x250 / auto)', 'วางเลข Slot ID หรือโค้ด <ins> (รองรับ 300×600 Half-Page และ 300×250)')); ?>" class="regular-text" style="max-width:440px;width:100%;" />
                                <p class="description"><?php echo esc_html(gawao_admin_t('Sticky right sidebar placement on desktop (automatically hidden on mobile) · Recommended: Display Ads (Vertical / Square).', 'เลื่อนตามสายตาใน Sidebar ขวาบนจอคอม (ซ่อนอัตโนมัติบนมือถือ) · แนะนำสร้างแบบ Display Ads (แนวตั้ง / Vertical)')); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Homepage Ad #4: Before AI & Deep Reviews', 'gawao'); ?></th>
                            <td>
                                <input type="text" name="gawao_ads_home_4" value="<?php echo esc_attr($ads_home_4); ?>" placeholder="<?php echo esc_attr(gawao_admin_t('Paste Slot ID or <ins> snippet', 'วางเลข Slot ID หรือโค้ด <ins>')); ?>" class="regular-text" style="max-width:440px;width:100%;" />
                                <p class="description"><?php echo esc_html(gawao_admin_t('Placed between Guides & How-To and AI & Deep Reviews · Recommended: Display Ads (Horizontal / Responsive).', 'คั่นระหว่างหมวดความรู้ & วิธีใช้ กับหมวด AI & รีวิวเจาะลึก (ดักโฆษณา CPC สูง) · แนะนำสร้างแบบ Display Ads (แนวนอน / Responsive)')); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Changelog Tab (Dated Release History in WP Admin) -->
            <div id="changelog-tab" class="chrysoberyl-tab-content <?php echo $active_tab === 'changelog' ? 'active' : ''; ?>">
                <div class="chrysoberyl-settings-section">
                    <h2 class="chrysoberyl-section-title">
                        <span class="dashicons dashicons-backup"></span>
                        <?php echo esc_html(gawao_admin_t('Gawao Theme Changelog', 'ประวัติการอัปเดตธีม Gawao (Theme Changelog)')); ?>
                    </h2>
                    <p class="description" style="margin:0 0 18px;">
                        <?php echo esc_html(gawao_admin_t('Dated release history of Gawao theme UX/UI, SEO, Security, and AdSense updates.', 'บันทึกการแก้ไขฟีเจอร์ UX/UI, SEO, ความปลอดภัย และโฆษณาของธีม Gawao พร้อมวันที่อัปเดตในแต่ละเวอร์ชัน')); ?>
                    </p>

                    <div style="display:flex;flex-direction:column;gap:14px;">
                        <div style="border:1px solid #bfdbfe;background:#eff6ff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#1a73e8;color:#fff;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.3.2 (<?php echo esc_html(gawao_admin_t('Latest', 'ล่าสุด')); ?>)</span>
                                <strong style="color:#1e3a8a;font-size:13.5px;"><?php echo esc_html(gawao_admin_t('December 18, 2026 (2026-12-18)', '18 ธันวาคม 2026 (2026-12-18)')); ?></strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#1e293b;">
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>PHP 8.x Compatibility Guard for Rank Math Author Schema (<code>inc/user-profile.php</code>):</strong> Resolved upstream Rank Math PHP Warning (<code>Undefined array key "url"</code> in <code>seo-by-rank-math/includes/modules/schema/snippets/class-author.php:41</code>) on Author Archive pages by pre-populating <code>$jsonld-&gt;parts[\'url\']</code> via <code>rank_math/json_ld</code> at priority 5 — 100% update-safe across future Rank Math upgrades.', '<strong>แก้ PHP 8.x Warning ของ Rank Math Author Schema แบบถาวรไม่หายเมื่ออัปเดตปลั๊กอิน (<code>inc/user-profile.php</code>):</strong> ป้องกันแจ้งเตือน <code>Undefined array key "url"</code> ในไฟล์ <code>class-author.php</code> บรรทัด 41 ของ Rank Math บนหน้ารวมบทความผู้เขียน (<code>/author/...</code>) ด้วยการเติมค่า <code>$jsonld-&gt;parts[\'url\']</code> ผ่าน Hook <code>rank_math/json_ld</code> ลำดับที่ 5 ก่อน Rank Math ประมวลผล Schema')); ?></li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.3.1</span>
                                <strong style="color:#334155;font-size:13.5px;"><?php echo esc_html(gawao_admin_t('December 17, 2026 (2026-12-17)', '17 ธันวาคม 2026 (2026-12-17)')); ?></strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#1e293b;">
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>9-Language Frontend Expansion (Added Spanish <code>ES</code>, Japanese <code>JA</code> &amp; Korean <code>KO</code>):</strong> Full native UI translations, SEO tagline/meta packs, Magazine Homepage category mappings, E-E-A-T Author Box bios, Video Tutorial labels, Learning Path, Interactive Checklists, and PWA start paths for <code>/es/</code>, <code>/ja/</code>, and <code>/ko/</code>.', '<strong>ขยายการรองรับหน้าบ้านครบ 9 ภาษา (เพิ่มสเปน <code>ES</code>, ญี่ปุ่น <code>JA</code> และเกาหลี <code>KO</code>):</strong> เพิ่มชุดคำแปล UI หน้าบ้าน, ชุด Meta Description/Tagline SEO, หมวดหมู่หน้าแรก 6 โซน Magazine, กล่องประวัติผู้เขียน E-E-A-T, ตัวเล่นวิดีโอ, Learning Path, เช็กลิสต์ และ PWA สำหรับ <code>/es/</code>, <code>/ja/</code>, <code>/ko/</code> ครบทุกส่วน')); ?></li>
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>SEO-Safe Temporarily Disabled Languages Guard (<code>inc/polylang.php</code>):</strong> Automatically excludes languages disabled in <em>Languages → Temporarily Disable Languages</em> (<code>gawao_pll_inactive_languages</code>) from Rank Math XML Sitemaps, <code>hreflang</code> tags, Language Switchers, and Geo popups, exposes the option to WP REST Settings, and pre-marks <code>es, ja, ko</code> as disabled until launch.', '<strong>เพิ่มเกราะป้องกัน SEO รั่วสำหรับภาษาที่ปิดชั่วคราว (<code>inc/polylang.php</code>):</strong> ตัดลิงก์ของภาษาที่ปิดไว้ในเมนู <em>ภาษา → ปิดภาษาชั่วคราว</em> ออกจาก Rank Math XML Sitemaps, แท็ก <code>hreflang</code> และปุ่มสลับภาษา 100% ไม่ให้ Googlebot เจอลิงก์ 404 ระหว่างเตรียมเนื้อหา พร้อมตั้งค่าปิด <code>es, ja, ko</code> ให้อัตโนมัติจนกว่าจะเปิดจริง')); ?></li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.3.0</span>
                                <strong style="color:#334155;font-size:13.5px;"><?php echo esc_html(gawao_admin_t('December 17, 2026 (2026-12-17)', '17 ธันวาคม 2026 (2026-12-17)')); ?></strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#1e293b;">
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>Series Learning Path Tracker (<code>inc/learning-path.php</code>):</strong> Automatically upgrades series navigation boxes (<code>&lt;!-- series-nav:start --&gt;</code> &amp; <code>[gawao_learning_path]</code>) across all 6 languages into interactive client-side course progress trackers (<code>localStorage</code>, 0 DB queries, auto-marks lesson read at 85% scroll, Dark Mode ready).', '<strong>เพิ่มระบบจำความคืบหน้าซีรีส์บทความ (Learning Path Tracker — <code>inc/learning-path.php</code>):</strong> ยกระดับกล่องสารบัญซีรีส์ (<code>&lt;!-- series-nav:start --&gt;</code> และ <code>[gawao_learning_path]</code>) ทั้ง 6 ภาษาให้แสดงหลอดความคืบหน้า ติ๊กตอนที่เรียนจบอัตโนมัติเมื่ออ่านถึง 85% ของบทความ และปุ่มเรียนต่อตอนถัดไป (เก็บใน <code>localStorage</code> 0 DB Query ไม่กวนแคช Cloudflare + รองรับ Dark Mode)')); ?></li>
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>Interactive Checklist Shortcode (<code>[gawao_checklist]</code>):</strong> Zero-bloat persistent client-side checklists with live completion progress bar and full 6-language UI.', '<strong>เพิ่ม Shortcode เช็กลิสต์โต้ตอบได้ (<code>[gawao_checklist]</code>):</strong> กล่องเช็กลิสต์กดติ๊กทีละข้อพร้อมหลอดคะแนนความครบถ้วน จำค่าในเบราว์เซอร์อัตโนมัติครบ 6 ภาษา (โหลดไฟล์ 0 KB บนหน้าที่ไม่ได้ใช้)')); ?></li>
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>Cache-Safe Installable PWA (<code>inc/pwa.php</code>) &amp; Homepage Web Tools CTA:</strong> Added Polylang-aware Web App Manifest + Network-First offline fallback Service Worker (toggleable in Theme Settings → General) and direct Online Web Tools Hub shortcut button in Homepage Zone 6B.', '<strong>เพิ่มระบบติดตั้งเว็บเป็นแอป (Cache-Safe PWA — <code>inc/pwa.php</code>) &amp; ปุ่มลัดเครื่องมือออนไลน์หน้าแรก:</strong> รองรับการกดติดตั้งเว็บลงหน้าจอมือถือและคอมด้วย Web App Manifest แยกตามภาษา + Network-First Service Worker (เปิด/ปิดได้ใน Theme Settings) พร้อมปุ่มเข้าหน้ารวมเครื่องมือออนไลน์ในโซน Free Tools หน้าแรก')); ?></li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.11</span>
                                <strong style="color:#334155;font-size:13.5px;"><?php echo esc_html(gawao_admin_t('December 16, 2026 (2026-12-16)', '16 ธันวาคม 2026 (2026-12-16)')); ?></strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>1:1 Rounded-Square Author Avatar:</strong> Updated Author Avatar in the Author Box (<code>104×104px</code>), Article Header (<code>40×40px</code>), Author Archive, and User Profile preview from a circle to a clean <code>1:1</code> rounded square so square artwork is displayed in full, plus auto-detected GitHub icon for <code>*.github.io</code> custom links.', '<strong>ปรับรูปโปรไฟล์ผู้เขียนเป็นสี่เหลี่ยมจัตุรัส <code>1:1</code>:</strong> เปลี่ยนกรอบ Avatar ในกล่องผู้เขียน (<code>104×104px</code>), หัวบทความ (<code>40×40px</code>), หน้าผู้เขียน และพรีวิวหลังบ้านจากวงกลมเป็นสี่เหลี่ยมจัตุรัส <code>1:1</code> ขอบมน เห็นรายละเอียดรูปครบเต็มเฟรม พร้อมตรวจจับไอคอน GitHub อัตโนมัติสำหรับลิงก์ <code>*.github.io</code>')); ?></li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.10</span>
                                <strong style="color:#334155;font-size:13.5px;"><?php echo esc_html(gawao_admin_t('December 16, 2026 (2026-12-16)', '16 ธันวาคม 2026 (2026-12-16)')); ?></strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>Fixed User Profile Avatar Uploader &amp; Added Direct File Upload:</strong> Deferred <code>wp.media</code> initialization until click time (after footer scripts load) and added a direct <em>Upload File from Computer</em> option with instant preview.', '<strong>แก้ปุ่มอัปโหลดรูปโปรไฟล์ผู้เขียน (Avatar) + เพิ่มปุ่มเลือกไฟล์จากเครื่องโดยตรง:</strong> แก้จังหวะเรียก <code>wp.media</code> ให้ทำงานหลังโหลดสคริปต์ท้ายหน้าเสร็จ พร้อมเพิ่มตัวเลือกอัปโหลดไฟล์รูปจากคอมพิวเตอร์โดยตรง')); ?></li>
                                <li><?php echo wp_kses_post(gawao_admin_t('<strong>User-Locale Aware Admin Language:</strong> User Profile &amp; Theme Settings fields now strictly respect each user\'s configured WordPress Profile Language (English / Thai).', '<strong>แสดงภาษาหลังบ้านตามภาษาที่ผู้ใช้ตั้งค่าไว้ (User Profile Language):</strong> หน้าโปรไฟล์ผู้เขียนและหน้าตั้งค่าธีมแสดงภาษาอังกฤษหรือไทยตามค่า Language ที่ User ตั้งไว้โดยอัตโนมัติ')); ?></li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.9</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>เพิ่มระบบอัปโหลดรูปโปรไฟล์ผู้เขียน (Custom User Avatar):</strong> เลือกรูปหรืออัปโหลด Avatar ได้โดยตรงในหน้า <code>Users → Profile / Edit User</code> แสดงผลแทน Gravatar อัตโนมัติทุกจุดทั่วเว็บไซต์ (หัวบทความ, Author Box, หน้าผู้เขียน, คอมเมนต์ และหลังบ้าน)</li>
                                <li><strong>เพิ่มระบบลิงก์โปรไฟล์ผู้เขียนหลายช่องทาง (GitHub, Social &amp; Unlimited Custom Links):</strong> รองรับ 12 แพลตฟอร์มยอดนิยมพร้อมไอคอน SVG (<code>GitHub, YouTube, X, Facebook, LinkedIn, Instagram, TikTok, Threads, LINE, Telegram, Discord, Website</code>) และปุ่ม <strong>+ เพิ่มลิงก์อื่นๆ ได้ไม่จำกัด</strong> (เช่น GitLab, Hugging Face, Medium, Portfolio) พร้อมส่งเข้า Schema <code>Person.sameAs</code> เสริม E-E-A-T SEO อัตโนมัติ</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.8</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>ปรับปรุงดีไซน์กล่องผู้เขียน (Author Box UX/UI):</strong> เพิ่มระยะห่างระหว่างรูปโปรไฟล์ (<code>84×84px</code> พร้อมวงแหวนขอบขาว) กับข้อความรายละเอียดเป็น <code>28px</code> และปรับลิงก์ <em>เกี่ยวกับเรา &amp; มาตรฐานกองบรรณาธิการ</em> กับ <em>บทความทั้งหมด</em> เป็นปุ่ม Pill แยกกันชัดเจน เว้นระยะห่างสบายตา รองรับ Dark Mode เต็มรูปแบบ</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.7</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>อัปเกรด UX/UI สารบัญลอย (Floating TOC) ไม่ทับ Sidebar ขวา 100%:</strong> บนหน้าจอ <code>768px–2039px</code> ปรับเป็นปุ่มลอยขนาดกะทัดรัดเหนือปุ่ม Back-to-Top ที่กดขยายขึ้นด้านบนได้ พร้อมพับเก็บอัตโนมัติเมื่อเลือกหัวข้อ/กด Esc/คลิกนอกกรอบ และรองรับ Dark Mode (ส่วนจอ Ultra-wide <code>&gt;= 2040px</code> เปิดค้างไว้ด้านข้างอัตโนมัติ)</li>
                                <li><strong>แก้บั๊กสารบัญ (TOC) ไม่แสดงหรือหัวข้อหายในภาษาอื่น (FR/DE/EN):</strong> เปลี่ยนการกรองหัวข้อจาก substring match (ที่เคยตัดคำว่า <code>comment</code> ในภาษาฝรั่งเศส และ <code>tag</code> ในภาษาเยอรมัน/อังกฤษทิ้ง) เป็น exact match เฉพาะหัวข้อ boilerplate เท่านั้น</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.6</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>ปรับความกว้างหน้าบทความ (Single Post) ให้สอดคล้องกับหน้าแรกและทั้งเว็บไซต์ (<code>1440px</code>):</strong> ขยาย Container ของหน้าบทความ (รวมถึง Navbar และ Footer ในหน้าบทความ) จากเดิม <code>1248px</code> เป็น <code>1440px</code> เท่ากับหน้าแรก หน้ารวมหมวดหมู่ หน้าค้นหา และหน้าเพจทุกหน้า พร้อมขยับระยะโฆษณาข้างจอฝั่งซ้าย (Floating Left Ad) ไม่ให้ทับขอบเนื้อหา</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.5</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>แก้ระบบภาษาจีน / เยอรมัน / ฝรั่งเศส (<code>/zh/</code>, <code>/de/</code>, <code>/fr/</code>) ดึงโพสต์อังกฤษและลิงก์ซ้อน <code>/zh/en/...</code>:</strong> อัปเกรดฟังก์ชันตรวจจับภาษา <code>gawao_get_active_lang_slug()</code> ให้รองรับครบทั้ง 6 ภาษา (เดิมรู้จักแค่ TH/EN/VI ทำให้ ZH/DE/FR ถูกบังคับเป็น EN), แก้ <code>chrysoberyl_fix_url()</code> ไม่ให้เติม <code>/zh</code> ซ้อนหน้าลิงก์ภายในโดเมนเดียวกัน และแยกแคชโพสต์ยอดนิยมตามภาษา 100%</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.4</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>แก้โฆษณาในบทความแลบทับตัวหนังสือ:</strong> ยกเลิกค่า <code>.prose iframe { margin-top: 2em; margin-bottom: 2em; }</code> เฉพาะกับ <code>iframe</code> ของ AdSense (<code>aswift_*</code> / <code>.google-auto-placed</code>) ไม่ให้ดันกรอบโฆษณาลงมาทับบรรทัดข้อความด้านล่าง</li>
                                <li><strong>ปรับโฆษณาในบทความและ Sidebar ขวาเป็นโหมด Responsive ไร้กรอบ:</strong> ตัดเส้นขอบ พื้นหลัง และคำว่า <code>ADVERTISEMENT</code> ออกทั้งหมด พร้อมใช้โหมด <code>data-ad-format="auto"</code> เต็มความกว้างอัตโนมัติ</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.2.1 – v1.2.3</span>
                                <strong style="color:#334155;font-size:13.5px;">16 ธันวาคม 2026 (2026-12-16)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>v1.2.3:</strong> เพิ่มแท็บ <strong>Changelog (ประวัติการอัปเดตพร้อมวันที่)</strong> ในหลังบ้าน WordPress (<code>Theme Settings → Changelog</code>), ป้ายวันที่มุมขวาบน และรายละเอียดเวอร์ชันในหน้า <code>Appearance → Themes</code></li>
                                <li><strong>v1.2.2:</strong> แก้หน้ารวมหมวดหมู่ (Category/Tag/Search/Page) โย้ซ้าย โดยจัดกึ่งกลาง <code>max-width: 1440px; margin: 0 auto</code> ให้ตรงแนวเดียวกับ Navbar และแก้คำโปรยการ์ดภาษาไทยที่เคยถูกตัดเหลือ 12 ตัวอักษรให้แสดงเต็ม 2 บรรทัด</li>
                                <li><strong>v1.2.1:</strong> เปลี่ยนรูปปกในโซน "วิดีโอสอนใช้งานล่าสุด" บนหน้าแรกให้ดึงภาพปกจาก YouTube (<code>maxresdefault.jpg</code> พร้อม fallback <code>hqdefault.jpg</code>) ตรงกับหน้า <code>/videos/</code></li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.1.6 – v1.2.0</span>
                                <strong style="color:#334155;font-size:13.5px;">15 ธันวาคม 2026 (2026-12-15)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>v1.2.0:</strong> ขยายโฆษณาแบนเนอร์แนวนอนหน้าแรก (<code>Homepage Ad #1 &amp; #4</code>) เป็นขนาด Billboard <code>1200×220px</code> และรองรับโหมด Fluid (<code>In-article</code> / <code>In-feed</code>) กางเต็มกรอบ <code>100%</code></li>
                                <li><strong>v1.1.8 – v1.1.9:</strong> ตัดเส้นขอบและคำว่า <code>ADVERTISEMENT</code> ออกจากโฆษณาหน้าแรกทั้งหมด พร้อมขยายโฆษณาช่อง <code>#2</code> (<code>436×420</code>) และ <code>#3 Sticky Sidebar</code> (<code>436×436</code>) ให้เต็มคอลัมน์</li>
                                <li><strong>v1.1.6 – v1.1.7:</strong> ยกเครื่องหน้าแรกเป็น <strong>Magazine + Learning Hub 6 โซน</strong> รองรับครบ 6 ภาษาอัตโนมัติ (Bento Hero 1+5 เรื่องเด่น, แถบทางลัด 4 กล่อง, โซนข่าว+Sidebar, โซนวิดีโอ Dark Cinema, โซนความรู้สลับแท็บย่อย <code>0 ms</code>, โซน AI/รีวิว + ของแจกฟรีถาวร) ขยายกริดเป็น <code>1440px</code> พร้อมช่องใส่โค้ด Manual AdSense หน้าแรก 4 จุด</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.1.3 – v1.1.5</span>
                                <strong style="color:#334155;font-size:13.5px;">15 ธันวาคม 2026 (2026-12-15)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>v1.1.5:</strong> เพิ่มระบบแปล Rank Math Meta Description, OpenGraph, Twitter Card และ Tagline อัตโนมัติครบ 6 ภาษา (TH/EN/VI/DE/FR/ZH) และตัดสโลแกนยาวท้าย <code>&lt;title&gt;</code> หน้าหมวดหมู่</li>
                                <li><strong>v1.1.4:</strong> ตัด <code>login-modal.php</code> ออกจาก DOM หน้าสาธารณะ, เพิ่ม <code>rel="nofollow"</code> ในปุ่มคำค้นยอดฮิต, อัปเกรดกล่อง Author Bio E-E-A-T 6 ภาษา และปรับ Breadcrumb แสดงลำดับหมวดแม่ → หมวดลูก</li>
                                <li><strong>v1.1.3:</strong> เพิ่มเทมเพลตหน้ารวมคลิป <code>Video Hub</code> (<code>page-videos.php</code>), แก้ CSP <code>frame-src</code> รองรับ YouTube Embed, ปรับปรุงดีไซน์สารบัญ (TOC) และระบบสุ่มสลับ Slot โฆษณา Smart AdSense</li>
                            </ul>
                        </div>

                        <div style="border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:14px 18px;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <span style="background:#e2e8f0;color:#0f172a;font-weight:700;font-size:12px;padding:2px 10px;border-radius:999px;">v1.1.0 – v1.1.2</span>
                                <strong style="color:#334155;font-size:13.5px;">12 – 14 ธันวาคม 2026 (2026-12-12 .. 2026-12-14)</strong>
                            </div>
                            <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
                                <li><strong>v1.1.2 (14 ธ.ค. 2026):</strong> ปรับปรุงระบบค้นหาแยกตามภาษา Polylang, ปรับดีไซน์ Navbar + ปุ่มแจกฟรีพร้อมไอคอน SVG, ปรับการ์ดข่าว Sidebar เต็มความกว้าง และระบบวิดีโอสอนใช้งาน + <code>VideoObject</code> Schema</li>
                                <li><strong>v1.1.0 – v1.1.1 (12–13 ธ.ค. 2026):</strong> ผสานระบบความปลอดภัย Gawao Security Lite &amp; Cloudflare Turnstile, ระบบ Smart AdSense Zero-CLS และปรับปรุง Widget หมวดหมู่ซ่อนหมวด 0 บทความ</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sticky Save Bar -->
            <div class="chrysoberyl-settings-footer">
                <div class="gawao-save-status" id="gawao-save-status">
                    <span class="gawao-save-dot" aria-hidden="true"></span>
                    <span class="gawao-save-status-text"><?php echo esc_html(gawao_admin_t('Click Save Settings to save all changes.', 'กดปุ่ม Save Settings เพื่อบันทึกการตั้งค่าทั้งหมด')); ?></span>
                </div>
                <button type="submit" name="chrysoberyl_save_settings" value="1" class="button button-primary button-large gawao-save-btn">
                    <span class="dashicons dashicons-saved" aria-hidden="true"></span>
                    <?php esc_html_e('Save Settings', 'gawao'); ?>
                </button>
            </div>
        </form>
    </div>

    <style>
        /* Gawao Theme Settings - Clean Full-Width Professional Admin UI (zero horizontal overflow) */
        .wrap.chrysoberyl-settings-wrap {
            max-width: none !important;
            width: auto !important;
            margin: 16px 20px 32px 0 !important;
            padding: 0 !important;
            box-sizing: border-box;
            font-family: "Google Sans", "Noto Sans Thai", -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1e293b;
        }

        .chrysoberyl-settings-wrap *,
        .chrysoberyl-settings-wrap *::before,
        .chrysoberyl-settings-wrap *::after {
            box-sizing: border-box;
        }

        /* Header Banner */
        .gawao-admin-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 24px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .gawao-admin-header h1 {
            margin: 0 !important;
            padding: 0 !important;
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }

        .gawao-admin-subtitle {
            margin: 4px 0 0;
            font-size: 13px;
            color: #64748b;
        }

        .gawao-admin-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .gawao-version-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #1a73e8;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 9999px;
        }

        /* Notice alignment */
        .chrysoberyl-settings-wrap .notice {
            margin: 0 0 16px !important;
            border-radius: 8px;
        }

        /* Tabs Bar */
        .chrysoberyl-nav-tabs {
            margin: 0 !important;
            padding: 8px 16px 0 !important;
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            border-radius: 12px 12px 0 0;
        }

        .chrysoberyl-nav-tabs .nav-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            float: none;
            padding: 11px 16px;
            font-size: 13.5px;
            font-weight: 600;
            color: #475569;
            border: none;
            border-bottom: 2.5px solid transparent;
            background: transparent;
            margin: 0 2px -1px 0;
            border-radius: 8px 8px 0 0;
            transition: color 0.15s ease, background 0.15s ease, border-color 0.15s ease;
        }

        .chrysoberyl-nav-tabs .nav-tab:hover {
            background: #f8fafc;
            color: #1a73e8;
        }

        .chrysoberyl-nav-tabs .nav-tab-active,
        .chrysoberyl-nav-tabs .nav-tab-active:hover {
            color: #1a73e8;
            border-bottom-color: #1a73e8;
            background: transparent;
        }

        .chrysoberyl-nav-tabs .nav-tab .dashicons {
            font-size: 17px;
            width: 17px;
            height: 17px;
            line-height: 17px;
            margin: 0;
        }

        /* Tab Content Card */
        .chrysoberyl-tab-content {
            display: none;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: none;
            border-radius: 0 0 12px 12px;
            padding: 24px 28px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .chrysoberyl-tab-content.active {
            display: block;
        }

        .chrysoberyl-settings-section {
            margin-bottom: 28px;
        }

        .chrysoberyl-settings-section:last-child {
            margin-bottom: 0;
        }

        .chrysoberyl-section-title {
            font-size: 16.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 6px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chrysoberyl-section-title .dashicons {
            color: #1a73e8;
            font-size: 20px;
            width: 20px;
            height: 20px;
        }

        .chrysoberyl-section-description {
            color: #64748b;
            margin: 8px 0 16px;
            font-size: 13.5px;
            font-style: normal;
        }

        /* Clean Form Table */
        .chrysoberyl-settings-wrap .form-table {
            margin-top: 4px;
            width: 100%;
            border-collapse: collapse;
        }

        .chrysoberyl-settings-wrap .form-table tr {
            border-bottom: 1px solid #f1f5f9;
        }

        .chrysoberyl-settings-wrap .form-table tr:last-child {
            border-bottom: none;
        }

        .chrysoberyl-settings-wrap .form-table th {
            width: 240px;
            padding: 18px 24px 18px 0;
            font-size: 13.5px;
            font-weight: 600;
            color: #1e293b;
            vertical-align: top;
            line-height: 1.5;
        }

        .chrysoberyl-settings-wrap .form-table td {
            padding: 18px 0;
            vertical-align: top;
        }

        .chrysoberyl-settings-wrap .description {
            font-style: normal !important;
            color: #64748b;
            font-size: 12.5px;
            line-height: 1.55;
            margin-top: 6px;
        }

        /* Inputs & Selects */
        .chrysoberyl-settings-wrap input[type="text"],
        .chrysoberyl-settings-wrap input[type="email"],
        .chrysoberyl-settings-wrap input[type="url"],
        .chrysoberyl-settings-wrap input[type="number"],
        .chrysoberyl-settings-wrap select,
        .chrysoberyl-settings-wrap textarea {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 6px 12px;
            font-family: inherit;
            font-size: 13.5px;
            color: #0f172a;
            background-color: #ffffff;
            max-width: 100%;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .chrysoberyl-settings-wrap select {
            min-height: 36px;
            padding-right: 28px;
        }

        .chrysoberyl-settings-wrap input:focus,
        .chrysoberyl-settings-wrap select:focus,
        .chrysoberyl-settings-wrap textarea:focus {
            border-color: #1a73e8;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.14);
            outline: none;
        }

        /* Buttons with Dashicons properly centered */
        .chrysoberyl-settings-wrap .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border-radius: 8px;
            min-height: 36px;
            padding: 0 14px;
            font-family: inherit;
            font-weight: 500;
        }

        .chrysoberyl-settings-wrap .button .dashicons {
            font-size: 16px;
            width: 16px;
            height: 16px;
            line-height: 16px;
            margin: 0;
        }

        .chrysoberyl-settings-wrap .button-primary,
        .gawao-save-btn {
            background: #1a73e8 !important;
            border-color: #1a73e8 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }

        .chrysoberyl-settings-wrap .button-primary:hover,
        .gawao-save-btn:hover {
            background: #1557b0 !important;
            border-color: #1557b0 !important;
        }

        /* Logo Upload Card */
        .chrysoberyl-logo-preview {
            margin-bottom: 12px;
            padding: 16px 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 220px;
            min-height: 76px;
        }

        .chrysoberyl-logo-preview img {
            max-width: 220px;
            max-height: 80px;
            height: auto;
            display: block;
        }

        .chrysoberyl-logo-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #64748b;
            gap: 4px;
        }

        .chrysoberyl-logo-placeholder .dashicons {
            font-size: 28px;
            width: 28px;
            height: 28px;
        }

        .chrysoberyl-logo-placeholder p {
            margin: 0;
            font-size: 12px;
        }

        .chrysoberyl-logo-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        /* Radio Option Cards (override WP core .form-table td fieldset label { display: block }) */
        .chrysoberyl-settings-wrap .form-table td fieldset.chrysoberyl-radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 0;
            padding: 0;
        }

        .chrysoberyl-settings-wrap .form-table td fieldset label.chrysoberyl-radio-option {
            display: inline-flex !important;
            align-items: flex-start !important;
            gap: 10px;
            margin: 0 !important;
            padding: 13px 16px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            cursor: pointer;
            background: #ffffff;
            min-width: 210px;
            flex: 0 1 auto;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .chrysoberyl-settings-wrap .form-table td fieldset label.chrysoberyl-radio-option:hover {
            border-color: #1a73e8;
            background: #f8fbff;
        }

        .chrysoberyl-settings-wrap .form-table td fieldset label.chrysoberyl-radio-option:has(input:checked) {
            border-color: #1a73e8;
            background: #eff6ff;
            box-shadow: 0 0 0 1px rgba(26, 115, 232, 0.25);
        }

        .chrysoberyl-settings-wrap .form-table td fieldset label.chrysoberyl-radio-option input[type="radio"] {
            margin: 2px 0 0 !important;
            flex-shrink: 0;
        }

        .chrysoberyl-radio-option .radio-label {
            display: flex;
            flex-direction: column;
            gap: 2px;
            font-size: 13.5px;
            color: #1e293b;
            line-height: 1.4;
        }

        .chrysoberyl-radio-option:has(input:checked) .radio-label strong {
            color: #1a73e8;
        }

        .chrysoberyl-radio-option .radio-label strong {
            font-size: 13.5px;
            font-weight: 600;
        }

        .chrysoberyl-radio-option .radio-label small {
            font-size: 12px;
            color: #64748b;
        }

        /* Toggle Switch (unified across all tabs) */
        .chrysoberyl-toggle {
            display: inline-flex !important;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }

        .chrysoberyl-toggle input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }

        .chrysoberyl-toggle .toggle-slider {
            position: relative;
            flex-shrink: 0;
            width: 44px;
            height: 24px;
            background: #cbd5e1;
            border-radius: 9999px;
            transition: background-color 0.2s ease;
        }

        .chrysoberyl-toggle .toggle-slider::before {
            content: '';
            position: absolute;
            width: 18px;
            height: 18px;
            background: #ffffff;
            border-radius: 50%;
            top: 3px;
            left: 3px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s ease;
        }

        .chrysoberyl-toggle input:checked + .toggle-slider {
            background: #1a73e8;
        }

        .chrysoberyl-toggle input:checked + .toggle-slider::before {
            transform: translateX(20px);
        }

        .chrysoberyl-toggle .toggle-label {
            font-size: 13.5px;
            font-weight: 500;
            color: #1e293b;
            line-height: 1.4;
        }

        /* Responsive Grids (take full advantage of wide screens) */
        .gawao-footer-cols-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 16px;
        }

        .chrysoberyl-footer-col-block {
            padding: 16px 18px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #1a73e8;
            border-radius: 10px;
        }

        .chrysoberyl-widgets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 12px;
            width: 100%;
        }

        .chrysoberyl-widgets-grid .chrysoberyl-widget-item {
            display: flex !important;
            align-items: flex-start !important;
            gap: 10px;
            margin: 0 !important;
            padding: 14px !important;
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            border-left: 3px solid #1a73e8 !important;
            border-radius: 10px !important;
            cursor: move;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .chrysoberyl-widgets-grid .chrysoberyl-widget-item:hover {
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }

        .chrysoberyl-widgets-grid .chrysoberyl-widget-item-placeholder {
            min-height: 64px;
            background: #eff6ff;
            border: 1.5px dashed #93c5fd;
            border-radius: 10px;
        }

        .chrysoberyl-platforms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }

        .chrysoberyl-platform-item {
            display: flex !important;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            background: #ffffff;
            text-align: center;
            transition: all 0.15s ease;
        }

        .chrysoberyl-platform-item:hover,
        .chrysoberyl-platform-item:has(input:checked) {
            border-color: #1a73e8;
            background: #eff6ff;
        }

        .chrysoberyl-platform-item input[type="checkbox"] {
            display: none;
        }

        .platform-icon {
            font-size: 26px;
            margin-bottom: 8px;
            color: #64748b;
        }

        .chrysoberyl-platform-item:has(input:checked) .platform-icon {
            color: #1a73e8;
        }

        .platform-name {
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
        }

        .chrysoberyl-positions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }

        .chrysoberyl-position-item {
            display: flex !important;
            align-items: center;
            gap: 12px;
            padding: 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            background: #ffffff;
            transition: all 0.15s ease;
        }

        .chrysoberyl-position-item:hover,
        .chrysoberyl-position-item:has(input:checked) {
            border-color: #1a73e8;
            background: #eff6ff;
        }

        .chrysoberyl-position-item input[type="checkbox"] {
            margin: 0;
        }

        .position-icon {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            border-radius: 50%;
            color: #64748b;
        }

        .chrysoberyl-position-item:has(input:checked) .position-icon {
            background: #1a73e8;
            color: #ffffff;
        }

        .position-label {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .position-label strong {
            font-size: 13.5px;
        }

        .position-label small {
            font-size: 12px;
            color: #64748b;
        }

        /* Sticky Save Bar (compact, informative, zero overflow) */
        .chrysoberyl-settings-footer {
            position: sticky;
            bottom: 12px;
            z-index: 40;
            margin-top: 20px;
            padding: 12px 20px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border: 1px solid #cbd5e1;
            border-left: 4px solid #1a73e8;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .gawao-save-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #475569;
        }

        .gawao-save-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            flex-shrink: 0;
        }

        .gawao-save-status.is-dirty {
            color: #b45309;
            font-weight: 600;
        }

        .gawao-save-status.is-dirty .gawao-save-dot {
            background: #f59e0b;
        }

        @media (max-width: 782px) {
            .wrap.chrysoberyl-settings-wrap {
                margin: 12px 10px 24px 0 !important;
            }

            .chrysoberyl-tab-content {
                padding: 18px 16px;
            }

            .chrysoberyl-settings-wrap .form-table th {
                width: 100%;
                padding: 14px 0 6px;
            }

            .chrysoberyl-settings-wrap .form-table td {
                padding: 0 0 16px;
            }

            .gawao-footer-cols-grid,
            .chrysoberyl-widgets-grid,
            .chrysoberyl-platforms-grid,
            .chrysoberyl-positions-grid {
                grid-template-columns: 1fr;
            }

            .chrysoberyl-settings-footer {
                bottom: 0;
                border-radius: 10px 10px 0 0;
            }
        }
    </style>

    <script type="text/javascript">
        (function ($) {
            'use strict';

            var logoUploader;
            var chrysoberylLogoMlPolylang = <?php echo $polylang_ml_logo ? 'true' : 'false'; ?>;
            var chrysoberylLogoMlState = <?php echo wp_json_encode($logo_ml_state); ?>;
            var chrysoberylLogoMlUrls = <?php echo wp_json_encode($logo_preview_urls); ?>;
            var chrysoberylLogoMlCurrent = 'default';

            var chrysoberylTextMlPolylang = <?php echo ! empty( $chrysoberyl_text_ml_for_js['fields'] ) ? 'true' : 'false'; ?>;
            var chrysoberylTextMlFields = <?php echo wp_json_encode( isset( $chrysoberyl_text_ml_for_js['fields'] ) ? $chrysoberyl_text_ml_for_js['fields'] : array() ); ?>;
            var chrysoberylTextMlStateByField = {};
            var chrysoberylTextMlCurrentLang = {};
            var chrysoberylTextMlInputToField = {};
            if (chrysoberylTextMlFields.length) {
                chrysoberylTextMlFields.forEach(function (f) {
                    chrysoberylTextMlStateByField[f.fieldKey] = $.extend({}, f.state);
                    chrysoberylTextMlCurrentLang[f.fieldKey] = 'default';
                    chrysoberylTextMlInputToField[f.inputId] = f.fieldKey;
                });
            }

            function chrysoberylTextMlFieldMeta(fieldKey) {
                var found = null;
                chrysoberylTextMlFields.forEach(function (x) {
                    if (x.fieldKey === fieldKey) {
                        found = x;
                    }
                });
                return found;
            }

            function chrysoberylTextMlPersistField(fieldKey) {
                var f = chrysoberylTextMlFieldMeta(fieldKey);
                if (!f) {
                    return;
                }
                var cur = chrysoberylTextMlCurrentLang[fieldKey];
                var $in = $('#' + f.inputId);
                if (cur === 'default') {
                    chrysoberylTextMlStateByField[fieldKey]['default'] = $in.val();
                    return;
                }
                if (chrysoberylTextMlStateByField[fieldKey][cur] === 'inherit') {
                    return;
                }
                chrysoberylTextMlStateByField[fieldKey][cur] = $in.val();
            }

            function chrysoberylTextMlApplyField(fieldKey) {
                var f = chrysoberylTextMlFieldMeta(fieldKey);
                if (!f) {
                    return;
                }
                var cur = chrysoberylTextMlCurrentLang[fieldKey];
                var st = chrysoberylTextMlStateByField[fieldKey];
                var v = st[cur];
                var $in = $('#' + f.inputId);
                var $note = $('.chrysoberyl-text-ml-inherit-note[data-ml-field="' + fieldKey + '"]');
                var $btn = $('.chrysoberyl-text-ml-use-default[data-ml-field="' + fieldKey + '"]');
                if (cur === 'default') {
                    $in.val(st['default']);
                    $note.hide();
                    $btn.hide();
                    return;
                }
                if (v === 'inherit') {
                    $in.val('');
                    $note.find('.chrysoberyl-text-ml-default-preview').text(st['default'] || '');
                    $note.show();
                    $btn.hide();
                    return;
                }
                $in.val(v);
                $note.hide();
                $btn.show();
            }

            function chrysoberylTextMlOnFormSubmit($form) {
                chrysoberylTextMlFields.forEach(function (f) {
                    chrysoberylTextMlPersistField(f.fieldKey);
                });
                $form.find('input.chrysoberyl-ml-text-hid').remove();
                chrysoberylTextMlFields.forEach(function (f) {
                    var st = chrysoberylTextMlStateByField[f.fieldKey];
                    $.each(st, function (langKey, val) {
                        var $h = $('<input>', {
                            type: 'hidden',
                            'class': 'chrysoberyl-ml-text-hid',
                            name: f.postKey + '[' + langKey + ']'
                        }).appendTo($form);
                        $h.val(val);
                    });
                });
            }

            function chrysoberylPersistLogoMlState() {
                if (!chrysoberylLogoMlPolylang) {
                    return;
                }
                var k = chrysoberylLogoMlCurrent;
                if (k === 'default') {
                    chrysoberylLogoMlState['default'] = $('#chrysoberyl_logo').val() || '';
                    return;
                }
                if (chrysoberylLogoMlState[k] === 'inherit') {
                    return;
                }
                chrysoberylLogoMlState[k] = $('#chrysoberyl_logo').val() || '';
            }

            function chrysoberylSetLogoPreview(url, inherited) {
                var $p = $('#chrysoberyl_logo_preview');
                if ($('#chrysoberyl_logo_inherit_note').length) {
                    $('#chrysoberyl_logo_inherit_note').toggle(inherited === true);
                }
                if (url) {
                    $p.html('<img src="' + url + '" style="max-width: 200px; height: auto; display: block; margin-bottom: 10px;" alt="" />');
                    if ($('#chrysoberyl_remove_logo_btn').length === 0) {
                        $('#chrysoberyl_upload_logo_btn').after('<button type="button" class="button" id="chrysoberyl_remove_logo_btn" style="margin-left: 10px;"><?php echo esc_js(__('Remove Logo', 'gawao')); ?></button>');
                    }
                } else {
                    $p.html('<div class="chrysoberyl-logo-placeholder"><span class="dashicons dashicons-format-image"></span><p><?php echo esc_js(__('No logo uploaded', 'gawao')); ?></p></div>');
                    $('#chrysoberyl_remove_logo_btn').remove();
                }
            }

            function chrysoberylLogoMlSyncUseDefaultBtn() {
                if (!chrysoberylLogoMlPolylang) {
                    return;
                }
                var k = chrysoberylLogoMlCurrent;
                if (k === 'default' || chrysoberylLogoMlState[k] === 'inherit') {
                    $('#chrysoberyl_logo_ml_use_default').hide();
                    return;
                }
                $('#chrysoberyl_logo_ml_use_default').show();
            }

            function chrysoberylApplyLogoMlToDom() {
                if (!chrysoberylLogoMlPolylang) {
                    return;
                }
                var k = chrysoberylLogoMlCurrent;
                var v = chrysoberylLogoMlState[k];
                if (k === 'default') {
                    $('#chrysoberyl_logo').val(v);
                    chrysoberylSetLogoPreview(v ? (chrysoberylLogoMlUrls[v] || '') : '', false);
                    chrysoberylLogoMlSyncUseDefaultBtn();
                    chrysoberylLogoMlSyncUploadBtnText(v);
                    return;
                }
                if (v === 'inherit') {
                    $('#chrysoberyl_logo').val('');
                    var defV = chrysoberylLogoMlState['default'] || '';
                    chrysoberylSetLogoPreview(defV ? (chrysoberylLogoMlUrls[defV] || '') : '', true);
                    chrysoberylLogoMlSyncUseDefaultBtn();
                    chrysoberylLogoMlSyncUploadBtnText(defV);
                    return;
                }
                $('#chrysoberyl_logo').val(v);
                chrysoberylSetLogoPreview(v ? (chrysoberylLogoMlUrls[v] || '') : '', false);
                chrysoberylLogoMlSyncUseDefaultBtn();
                chrysoberylLogoMlSyncUploadBtnText(v);
            }

            function chrysoberylLogoMlSyncUploadBtnText(hasId) {
                $('#chrysoberyl_upload_logo_btn').text(hasId ? '<?php echo esc_js(__('Change Logo', 'gawao')); ?>' : '<?php echo esc_js(__('Upload Logo', 'gawao')); ?>');
            }

            // Wait for wp.media to be available
            function initLogoUploader() {
                if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
                    setTimeout(initLogoUploader, 100);
                    return;
                }

                $('#chrysoberyl_upload_logo_btn').off('click').on('click', function (e) {
                    e.preventDefault();

                    // If the uploader object has already been created, reopen it
                    if (logoUploader) {
                        logoUploader.open();
                        return;
                    }

                    // Create the media uploader
                    logoUploader = wp.media({
                        title: '<?php echo esc_js(__('Choose Logo', 'gawao')); ?>',
                        button: {
                            text: '<?php echo esc_js(__('Use this logo', 'gawao')); ?>'
                        },
                        library: {
                            type: 'image'
                        },
                        multiple: false
                    });

                    // When an image is selected, run a callback
                    logoUploader.on('select', function () {
                        var attachment = logoUploader.state().get('selection').first().toJSON();
                        chrysoberylLogoMlUrls[String(attachment.id)] = attachment.url;
                        if (chrysoberylLogoMlPolylang) {
                            if (chrysoberylLogoMlCurrent === 'default') {
                                chrysoberylLogoMlState['default'] = String(attachment.id);
                            } else {
                                chrysoberylLogoMlState[chrysoberylLogoMlCurrent] = String(attachment.id);
                            }
                        }
                        $('#chrysoberyl_logo').val(attachment.id);
                        chrysoberylSetLogoPreview(attachment.url, false);
                        if ($('#chrysoberyl_logo_inherit_note').length) {
                            $('#chrysoberyl_logo_inherit_note').hide();
                        }
                        $('#chrysoberyl_upload_logo_btn').text('<?php echo esc_js(__('Change Logo', 'gawao')); ?>');
                        if ($('#chrysoberyl_remove_logo_btn').length === 0) {
                            $('#chrysoberyl_upload_logo_btn').after('<button type="button" class="button" id="chrysoberyl_remove_logo_btn" style="margin-left: 10px;"><?php echo esc_js(__('Remove Logo', 'gawao')); ?></button>');
                        }
                        chrysoberylLogoMlSyncUseDefaultBtn();
                    });

                    // Open the uploader
                    logoUploader.open();
                });

                // Remove logo
                $(document).off('click', '#chrysoberyl_remove_logo_btn').on('click', '#chrysoberyl_remove_logo_btn', function (e) {
                    e.preventDefault();
                    if (chrysoberylLogoMlPolylang) {
                        if (chrysoberylLogoMlCurrent === 'default') {
                            chrysoberylLogoMlState['default'] = '';
                        } else {
                            chrysoberylLogoMlState[chrysoberylLogoMlCurrent] = '';
                        }
                    }
                    $('#chrysoberyl_logo').val('');
                    chrysoberylSetLogoPreview('', false);
                    if ($('#chrysoberyl_logo_inherit_note').length) {
                        $('#chrysoberyl_logo_inherit_note').hide();
                    }
                    $('#chrysoberyl_upload_logo_btn').text('<?php echo esc_js(__('Upload Logo', 'gawao')); ?>');
                    $(this).remove();
                    chrysoberylLogoMlSyncUseDefaultBtn();
                });
            }

            // Initialize when DOM is ready
            $(document).ready(function () {
                initLogoUploader();
                if (chrysoberylLogoMlPolylang) {
                    $('#chrysoberyl_logo_ml_target').on('change', function () {
                        chrysoberylPersistLogoMlState();
                        var v = $(this).val();
                        chrysoberylLogoMlCurrent = (v === '__default__') ? 'default' : v;
                        chrysoberylApplyLogoMlToDom();
                    });
                    $('#chrysoberyl_logo_ml_use_default').on('click', function (e) {
                        e.preventDefault();
                        if (chrysoberylLogoMlCurrent === 'default') {
                            return;
                        }
                        chrysoberylLogoMlState[chrysoberylLogoMlCurrent] = 'inherit';
                        chrysoberylApplyLogoMlToDom();
                    });
                    $('#chrysoberyl-settings-form').on('submit', function () {
                        chrysoberylPersistLogoMlState();
                        $(this).find('input[name^="chrysoberyl_logo_ml"]').remove();
                        var $f = $(this);
                        $.each(chrysoberylLogoMlState, function (key, val) {
                            $('<input>', { type: 'hidden', name: 'chrysoberyl_logo_ml[' + key + ']', value: val }).appendTo($f);
                        });
                    });
                    chrysoberylApplyLogoMlToDom();
                }

                if (chrysoberylTextMlPolylang && chrysoberylTextMlFields.length) {
                    $('#chrysoberyl-settings-form').on('submit', function () {
                        chrysoberylTextMlOnFormSubmit($(this));
                    });
                    chrysoberylTextMlFields.forEach(function (f) {
                        chrysoberylTextMlApplyField(f.fieldKey);
                    });
                    $(document).on('change', '.chrysoberyl-text-ml-target', function () {
                        var fk = $(this).data('ml-field');
                        chrysoberylTextMlPersistField(fk);
                        var v = $(this).val();
                        chrysoberylTextMlCurrentLang[fk] = (v === '__default__') ? 'default' : v;
                        chrysoberylTextMlApplyField(fk);
                    });
                    $(document).on('click', '.chrysoberyl-text-ml-use-default', function (e) {
                        e.preventDefault();
                        var fk = $(this).data('ml-field');
                        if (chrysoberylTextMlCurrentLang[fk] === 'default') {
                            return;
                        }
                        chrysoberylTextMlStateByField[fk][chrysoberylTextMlCurrentLang[fk]] = 'inherit';
                        chrysoberylTextMlApplyField(fk);
                    });
                    $(document).on('input', '#chrysoberyl_search_placeholder, #chrysoberyl_toc_title, #chrysoberyl_footer_copyright_text, #chrysoberyl_footer1_heading_text, #chrysoberyl_footer2_heading_text, #chrysoberyl_footer3_heading_text, #chrysoberyl_footer4_heading_text, #chrysoberyl_custom_share_text', function () {
                        var id = $(this).attr('id');
                        var fk = chrysoberylTextMlInputToField[id];
                        if (!fk) {
                            return;
                        }
                        var cur = chrysoberylTextMlCurrentLang[fk];
                        if (cur === 'default') {
                            return;
                        }
                        if (chrysoberylTextMlStateByField[fk][cur] === 'inherit') {
                            chrysoberylTextMlStateByField[fk][cur] = $(this).val();
                            $('.chrysoberyl-text-ml-inherit-note[data-ml-field="' + fk + '"]').hide();
                            $('.chrysoberyl-text-ml-use-default[data-ml-field="' + fk + '"]').show();
                        }
                    });
                }

                // Tab switching
                $('.chrysoberyl-nav-tabs .nav-tab').on('click', function (e) {
                    e.preventDefault();
                    var targetTab = $(this).data('tab');

                    // Update hidden input
                    $('#chrysoberyl_active_tab').val(targetTab);

                    // Update URL hash without triggering hashchange
                    if (history.pushState) {
                        history.pushState(null, null, '#' + targetTab);
                    } else {
                        window.location.hash = '#' + targetTab;
                    }

                    // Update nav tabs
                    $('.chrysoberyl-nav-tabs .nav-tab').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');

                    // Update tab content
                    $('.chrysoberyl-tab-content').removeClass('active');
                    $('#' + targetTab + '-tab').addClass('active');
                });

                // Restore active tab on page load
                // First check URL hash
                var hash = window.location.hash.replace('#', '');
                var activeTab = hash || $('#chrysoberyl_active_tab').val() || 'general';

                // Update hidden input
                $('#chrysoberyl_active_tab').val(activeTab);

                // Switch to the correct tab
                if (activeTab && activeTab !== 'general') {
                    $('.chrysoberyl-nav-tabs .nav-tab[data-tab="' + activeTab + '"]').trigger('click');
                }

                // Handle hash changes (when clicking tabs)
                $(window).on('hashchange', function () {
                    var newHash = window.location.hash.replace('#', '');
                    if (newHash) {
                        var tabElement = $('.chrysoberyl-nav-tabs .nav-tab[data-tab="' + newHash + '"]');
                        if (tabElement.length) {
                            tabElement.trigger('click');
                        }
                    }
                });

                // Widget list: sortable and sync order to hidden input
                if ($('#chrysoberyl-widgets-sortable').length && $.fn.sortable) {
                    $('#chrysoberyl-widgets-sortable').sortable({
                        items: 'label.chrysoberyl-widget-item',
                        placeholder: 'chrysoberyl-widget-item-placeholder',
                        tolerance: 'pointer',
                        opacity: 0.8,
                        update: function () {
                            var order = [];
                            $('#chrysoberyl-widgets-sortable .chrysoberyl-widget-item').each(function () {
                                var key = $(this).data('widget-key');
                                if (key) order.push(key);
                            });
                            $('#chrysoberyl_widgets_order').val(order.join(','));
                        }
                    });
                }

                // Footer column: show/hide options based on "Display as" (type) selection
                function chrysoberylFooterColToggle(block) {
                    var type = block.find('.chrysoberyl-footer-type-select').val();
                    block.find('.chrysoberyl-footer-menu-opt').toggle(type === 'menu');
                    block.find('.chrysoberyl-footer-sidebar-hint').toggle(type === 'sidebar');
                    block.find('.chrysoberyl-footer-heading-opt').toggle(type === 'menu' || type === 'sidebar');
                    block.find('.chrysoberyl-footer-social-hint').toggle(type === 'social');
                }
                $('.chrysoberyl-footer-col-block').each(function () {
                    chrysoberylFooterColToggle($(this));
                });
                $(document).on('change', '.chrysoberyl-footer-type-select', function () {
                    chrysoberylFooterColToggle($(this).closest('.chrysoberyl-footer-col-block'));
                });

                // Highlight sticky save bar when any setting changes
                $('#chrysoberyl-settings-form').on('change input', 'input, select, textarea', function () {
                    var $status = $('#gawao-save-status');
                    if ($status.length && !$status.hasClass('is-dirty')) {
                        $status.addClass('is-dirty');
                        $status.find('.gawao-save-status-text').text('<?php echo esc_js(gawao_admin_t('You have unsaved changes — please click Save Settings.', 'มีการเปลี่ยนแปลงที่ยังไม่ได้บันทึก — กรุณากด Save Settings')); ?>');
                    }
                });
            });
        })(jQuery);
    </script>
    <?php
}
