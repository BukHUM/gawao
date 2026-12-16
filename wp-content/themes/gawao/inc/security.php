<?php
/**
 * Security Functions
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sanitize array of values
 *
 * @param array $values Array of values to sanitize.
 * @param string $type Sanitization type (text, int, url, email).
 * @return array Sanitized array.
 */
function chrysoberyl_sanitize_array($values, $type = 'text')
{
    if (!is_array($values)) {
        return array();
    }

    $sanitized = array();
    foreach ($values as $key => $value) {
        switch ($type) {
            case 'int':
                $sanitized[$key] = absint($value);
                break;
            case 'url':
                $sanitized[$key] = esc_url_raw($value);
                break;
            case 'email':
                $sanitized[$key] = sanitize_email($value);
                break;
            case 'text':
            default:
                $sanitized[$key] = sanitize_text_field($value);
                break;
        }
    }

    return $sanitized;
}

/**
 * Validate and sanitize search query
 *
 * @param string $query Search query.
 * @return string Sanitized search query.
 */
function chrysoberyl_sanitize_search_query($query)
{
    // Remove potentially dangerous characters
    $query = sanitize_text_field($query);
    $query = trim($query);

    // Limit length
    if (strlen($query) > 200) {
        $query = substr($query, 0, 200);
    }

    return $query;
}

/**
 * Add security headers
 */
function chrysoberyl_add_security_headers()
{
    if (!is_admin() && !headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

        // Strict-Transport-Security (HSTS): only on live HTTPS domains (never on localhost/.test/.local)
        if ('1' === (string) get_option('gawao_sec_hsts', '1')) {
            $is_https = is_ssl()
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && 'https' === strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']))
                || (!empty($_SERVER['HTTP_CF_VISITOR']) && false !== strpos((string) $_SERVER['HTTP_CF_VISITOR'], '"https"'));
            $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
            $is_local = (bool) preg_match('/(\.local|\.test|localhost|127\.0\.0\.1)$/i', $host);
            if ($is_https && !$is_local) {
                header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
            }
        }

        // Content Security Policy (basic). worker-src blob: for wp-emoji-loader.
        // AdSense: script-src/frame-src/connect-src include Google ad domains so ads can load.
        $csp = "default-src 'self'; ";
        $csp .= "object-src 'none'; ";
        $csp .= "base-uri 'self'; ";
        $csp .= "frame-ancestors 'self'; ";
        $csp .= "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://fonts.googleapis.com https://pagead2.googlesyndication.com https://*.googlesyndication.com https://googleads.g.doubleclick.net https://securepubads.g.doubleclick.net https://www.googletagservices.com https://adservice.google.com https://adservice.google.co.th https://www.googletagmanager.com https://tpc.googlesyndication.com https://www.google.com https://www.gstatic.com https://fundingchoicesmessages.google.com blob:; ";
        $csp .= "worker-src 'self' blob:; ";
        $csp .= "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; ";
        $csp .= "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com; ";
        $csp .= "img-src 'self' data: https:; ";
        $csp .= "frame-src https://challenges.cloudflare.com https://googleads.g.doubleclick.net https://securepubads.g.doubleclick.net https://tpc.googlesyndication.com https://pagead2.googlesyndication.com https://*.googlesyndication.com https://www.google.com https://fundingchoicesmessages.google.com https://www.youtube.com https://www.youtube-nocookie.com; ";
        $csp .= "connect-src 'self' https:;";
        header("Content-Security-Policy: $csp");
    }
}
add_action('send_headers', 'chrysoberyl_add_security_headers');

/**
 * Rate limit AJAX requests
 *
 * @param string $action AJAX action name.
 * @param int $limit Maximum requests per minute.
 * @return bool True if allowed, false if rate limited.
 */
function chrysoberyl_check_rate_limit($action, $limit = 60)
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
    $transient_key = 'chrysoberyl_rl_' . md5($ip . '|' . $action);
    $now = time();

    $data = get_transient($transient_key);
    if (!is_array($data) || empty($data['expires']) || $data['expires'] <= $now) {
        $data = array(
            'count'   => 0,
            'expires' => $now + MINUTE_IN_SECONDS,
        );
    }

    if ((int) $data['count'] >= (int) $limit) {
        return false;
    }

    $data['count'] = (int) $data['count'] + 1;
    $ttl = max(1, (int) $data['expires'] - $now);
    set_transient($transient_key, $data, $ttl);
    return true;
}

/**
 * Enhanced nonce verification for AJAX
 *
 * @param string $action Action name.
 * @param string $nonce_name Nonce field name.
 * @return bool True if verified, false otherwise.
 */
function chrysoberyl_verify_ajax_nonce($action, $nonce_name = 'nonce')
{
    if (!isset($_POST[$nonce_name])) {
        return false;
    }

    $nonce = sanitize_text_field($_POST[$nonce_name]);
    return wp_verify_nonce($nonce, $action);
}

/**
 * Sanitize file upload
 *
 * @param array $file File array from $_FILES.
 * @param array $allowed_types Allowed MIME types.
 * @param int $max_size Maximum file size in bytes.
 * @return array|WP_Error Sanitized file array or WP_Error.
 */
function chrysoberyl_sanitize_file_upload($file, $allowed_types = array(), $max_size = 5242880)
{
    if (empty($file) || !isset($file['tmp_name'])) {
        return new WP_Error('no_file', __('No file uploaded.', 'gawao'));
    }

    // Check file size
    if ($file['size'] > $max_size) {
        return new WP_Error('file_too_large', __('File is too large.', 'gawao'));
    }

    // Check real file MIME type & extension
    if (!empty($allowed_types)) {
        $file_type = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        if (empty($file_type['type']) || !in_array($file_type['type'], $allowed_types, true)) {
            return new WP_Error('invalid_file_type', __('Invalid file type.', 'gawao'));
        }
    }

    if (!is_uploaded_file($file['tmp_name']) || !is_readable($file['tmp_name'])) {
        return new WP_Error('file_read_error', __('Could not read file.', 'gawao'));
    }

    return $file;
}

/**
 * Escape output for JavaScript
 *
 * @param string $string String to escape.
 * @return string Escaped string.
 */
function chrysoberyl_escape_js($string)
{
    return esc_js($string);
}

/**
 * Escape output for HTML attributes
 *
 * @param string $string String to escape.
 * @return string Escaped string.
 */
function chrysoberyl_escape_attr($string)
{
    return esc_attr($string);
}

/**
 * Escape output for HTML
 *
 * @param string $string String to escape.
 * @return string Escaped string.
 */
function chrysoberyl_escape_html($string)
{
    return esc_html($string);
}

/**
 * Clear cache when post is saved.
 * Purges transients and triggers full-page cache purge so Article Options
 * and other post meta show correctly for guests (logged-out users).
 */
function chrysoberyl_clear_cache_on_save($post_id)
{
    $post_id = (int) $post_id;
    if (!$post_id) {
        return;
    }

    // Clear breaking news & popular posts caches (default + per-language keys)
    $langs = array('', '_th', '_en', '_vi');
    if (function_exists('pll_languages_list')) {
        foreach ((array) pll_languages_list(array('fields' => 'slug')) as $slug) {
            $s = '_' . sanitize_key($slug);
            if (!in_array($s, $langs, true)) {
                $langs[] = $s;
            }
        }
    }
    foreach ($langs as $lang_suffix) {
        delete_transient('chrysoberyl_breaking_news_1' . $lang_suffix);
        delete_transient('chrysoberyl_breaking_news_4' . $lang_suffix);
        delete_transient('chrysoberyl_breaking_news_5' . $lang_suffix);
        delete_transient('chrysoberyl_breaking_news_6' . $lang_suffix);
        delete_transient('chrysoberyl_popular_views_4' . $lang_suffix);
        delete_transient('chrysoberyl_popular_views_5' . $lang_suffix);
        delete_transient('chrysoberyl_popular_comments_5' . $lang_suffix);
        delete_transient('chrysoberyl_popular_date_4' . $lang_suffix);
        delete_transient('chrysoberyl_popular_date_5' . $lang_suffix);
    }

    // Purge full-page cache for this post so Article Options show for logged-out visitors
    if (get_post_status($post_id) === 'publish') {
        do_action('chrysoberyl_purge_post_cache', $post_id);

        // LiteSpeed Cache (purge single post so guests see updated Article Options)
        do_action('litespeed_purge_post', $post_id);

        // WP Rocket
        if (function_exists('rocket_clean_post')) {
            rocket_clean_post($post_id);
        }

        // W3 Total Cache
        if (function_exists('w3tc_flush_post')) {
            w3tc_flush_post($post_id);
        }

        // WP Super Cache / others: clean post URL from cache if supported
        clean_post_cache($post_id);
    }
}
add_action('save_post', 'chrysoberyl_clear_cache_on_save');
add_action('delete_post', 'chrysoberyl_clear_cache_on_save');

// Hide WordPress version meta tag from HTML <head>
remove_action('wp_head', 'wp_generator');

// Disable XML-RPC at WordPress layer (defense-in-depth alongside .htaccess)
add_filter('xmlrpc_enabled', '__return_false');

/**
 * Prevent username enumeration on standard wp-login.php without masking
 * Security Lite messages (Turnstile, Lockout, 2FA).
 */
function gawao_generic_login_error($error)
{
    if (empty($error)) {
        return $error;
    }

    global $errors;
    if ($errors instanceof WP_Error) {
        $codes = $errors->get_error_codes();
        $passthrough = array(
            'gawao_turnstile_failed',
            'gawao_sec_locked',
            'gawao_2fa_required',
            'gawao_2fa_invalid',
            'empty_username',
            'empty_password',
        );
        foreach ($codes as $code) {
            if (in_array($code, $passthrough, true)) {
                return $error;
            }
        }
    }

    return esc_html__('Invalid username or password.', 'gawao');
}
add_filter('login_errors', 'gawao_generic_login_error');
