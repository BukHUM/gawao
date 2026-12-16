<?php
/**
 * Theme helper functions
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get enabled widgets from settings
 *
 * @return array Array of enabled widget keys
 */
function chrysoberyl_get_enabled_widgets()
{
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
    $saved_widgets = get_option('chrysoberyl_enabled_widgets');

    if ($saved_widgets === false) {
        // First time - default to all enabled
        return $available_widgets;
    } else {
        // Use saved value (can be empty array if all unchecked)
        return is_array($saved_widgets) ? $saved_widgets : array();
    }
}

/**
 * Get display order of widget keys (for settings UI and default sidebar blocks)
 *
 * @return array Ordered array of widget keys.
 */
function chrysoberyl_get_widgets_order()
{
    $default_order = array(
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
    $saved = get_option('chrysoberyl_widgets_order');
    if (!is_array($saved) || empty($saved)) {
        return $default_order;
    }
    $result = array_values(array_intersect($saved, $default_order));
    foreach ($default_order as $key) {
        if (!in_array($key, $result, true)) {
            $result[] = $key;
        }
    }
    return $result;
}

/**
 * Check if a specific widget is enabled
 *
 * @param string $widget_key Widget key to check (popular_posts, recent_posts, trending_tags).
 * @return bool True if enabled, false otherwise.
 */
function chrysoberyl_is_widget_enabled($widget_key)
{
    $enabled_widgets = chrysoberyl_get_enabled_widgets();
    return in_array($widget_key, $enabled_widgets, true);
}

/**
 * Widget key to WP widget id_base mapping (for programmatic render)
 *
 * @return array Associative array widget_key => id_base
 */
function chrysoberyl_get_widget_id_bases()
{
    return array(
        'categories' => 'chrysoberyl_categories',
        'search' => 'chrysoberyl_search',
        'social_follow' => 'chrysoberyl_social_follow',
        'most_commented' => 'chrysoberyl_most_commented',
        'archive' => 'chrysoberyl_archive',
        'custom_html' => 'chrysoberyl_custom_html',
    );
}

/**
 * Render a theme widget by key in sidebar style (for default blocks when sidebar-1 is empty)
 *
 * @param string $widget_key One of categories, search, social_follow, most_commented, archive, custom_html.
 * @return void
 */
function chrysoberyl_render_sidebar_widget_by_key($widget_key)
{
    $id_bases = chrysoberyl_get_widget_id_bases();
    if (!isset($id_bases[$widget_key])) {
        return;
    }
    $id_base = $id_bases[$widget_key];
    global $wp_widget_factory;
    $widget = $wp_widget_factory->get_widget_object($id_base);
    if (!$widget) {
        return;
    }
    $before_widget = '<section id="%1$s" class="widget %2$s bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow duration-300 mb-6">';
    $after_widget = '</section>';
    $before_title = '<h3 class="widget-title font-bold text-xl mb-5 flex items-center gap-1">';
    $after_title = '</h3>';
    $args = array(
        'before_widget' => $before_widget,
        'after_widget' => $after_widget,
        'before_title' => $before_title,
        'after_title' => $after_title,
        'widget_id' => $id_base . '-sidebar-single',
        'widget_name' => $widget->name,
    );
    $instance = array();
    $widget->widget($args, $instance);
}

/**
 * Get Tailwind grid class for homepage/archive news grid by column count (จากหลังบ้าน)
 * Gap ตรง mockup: gap-x-8 gap-y-12
 *
 * @return string CSS classes for grid
 */
function chrysoberyl_get_home_news_grid_class()
{
    $cols = (int) get_option('chrysoberyl_home_news_columns', '3');
    $cols = max(1, min(4, $cols));
    $gap  = 'gap-x-8 gap-y-12';
    $classes = array(
        1 => 'grid grid-cols-1 ' . $gap,
        2 => 'grid grid-cols-1 md:grid-cols-2 ' . $gap,
        3 => 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 ' . $gap,
        4 => 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 ' . $gap,
    );
    return isset($classes[$cols]) ? $classes[$cols] : $classes[3];
}

/**
 * Get theme version
 *
 * @return string Theme version
 */
function chrysoberyl_get_theme_version()
{
    $theme = wp_get_theme();
    return $theme->get('Version');
}

/**
 * Check if post has featured image
 *
 * @param int $post_id Post ID.
 * @return bool True if has featured image, false otherwise.
 */
function chrysoberyl_has_featured_image($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    return has_post_thumbnail($post_id);
}

/**
 * Get reading time for post using a script-aware multilingual algorithm.
 * Accurately handles mixed-language articles (Thai, Lao, Khmer, Myanmar, Chinese,
 * Japanese, Korean, Vietnamese, English, European, Cyrillic, Arabic, etc.),
 * plus embedded images and code blocks.
 *
 * @param int|null $post_id Post ID.
 * @return int Reading time in minutes (minimum 1).
 */
function chrysoberyl_get_reading_time($post_id = null)
{
    $post_id = $post_id ? absint($post_id) : absint(get_the_ID());
    if (!$post_id) {
        return 1;
    }

    // Honor explicit manual override in post meta if set
    $manual = get_post_meta($post_id, 'reading_time', true);
    if ($manual !== '' && $manual !== false && absint($manual) > 0) {
        return absint($manual);
    }

    // In-request & object cache keyed by post_modified_gmt so archive loops stay fast
    static $request_cache = array();
    if (isset($request_cache[$post_id])) {
        return $request_cache[$post_id];
    }

    $modified  = (string) get_post_field('post_modified_gmt', $post_id);
    $cache_key = 'gawao_rt_' . $post_id . '_' . md5($modified);
    $cached    = wp_cache_get($cache_key, 'gawao_reading_time');
    if (false !== $cached) {
        $request_cache[$post_id] = (int) $cached;
        return $request_cache[$post_id];
    }

    $content = (string) get_post_field('post_content', $post_id);
    if ('' === trim($content)) {
        $request_cache[$post_id] = 1;
        return 1;
    }

    // 1. Embedded images viewing time (Medium standard: 12s, 11s, ... down to 3s each)
    $img_count   = preg_match_all('/<img\b[^>]*>/i', $content, $im);
    $img_seconds = 0;
    for ($i = 0; $i < min($img_count, 10); $i++) {
        $img_seconds += max(3, 12 - $i);
    }
    if ($img_count > 10) {
        $img_seconds += ($img_count - 10) * 3;
    }

    // 2. Code blocks (<pre>...</pre>): counted separately at ~600 chars/min
    $code_chars      = 0;
    $content_no_code = preg_replace_callback(
        '/<pre\b[^>]*>.*?<\/pre>/is',
        function ($m) use (&$code_chars) {
            $plain = html_entity_decode(wp_strip_all_tags($m[0]), ENT_QUOTES, 'UTF-8');
            $plain = preg_replace('/\s+/u', ' ', trim($plain));
            $code_chars += function_exists('mb_strlen') ? mb_strlen($plain, 'UTF-8') : strlen($plain);
            return ' ';
        },
        $content
    );
    if (null === $content_no_code) {
        $content_no_code = $content;
    }

    // 3. Clean prose text (strip scripts/styles, shortcodes, HTML tags & decode entities)
    $text = preg_replace('/<(script|style|noscript)\b[^>]*>.*?<\/\1>/is', ' ', $content_no_code);
    $text = strip_shortcodes((string) $text);
    $text = html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', trim($text));

    // 4. CJK Ideographs & Japanese Kana (~350 chars/min for informative/tech reading)
    $cjk_chars = (int) preg_match_all('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $text, $m_cjk);

    // 5. Korean Hangul (~350 syllable blocks/min)
    $hangul_chars = (int) preg_match_all('/\p{Hangul}/u', $text, $m_ko);

    // 6. Non-space-delimited SEA scripts (Thai, Lao, Khmer, Myanmar):
    // Strip combining marks (\p{Mn} like tone marks & above/below vowels) and count base characters at ~750 chars/min
    $sea_base_chars = 0;
    if (preg_match_all('/[\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]+/u', $text, $m_sea)) {
        $sea_text       = implode('', $m_sea[0]);
        $sea_base       = preg_replace('/\p{Mn}/u', '', $sea_text);
        $sea_base_chars = function_exists('mb_strlen') ? mb_strlen($sea_base, 'UTF-8') : strlen($sea_base);
    }

    // 7. Remaining space-delimited scripts (English, Vietnamese, German, French, Cyrillic, Arabic, etc.)
    $remaining   = preg_replace('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]+/u', ' ', $text);
    $space_words = (int) preg_match_all('/[\p{L}\p{N}]+(?:[\'\-\x{2019}][\p{L}\p{N}]+)*/u', (string) $remaining, $m_words);

    // Vietnamese splits words into space-separated syllables (~260 syllables/min vs ~220 words/min for EN/EU)
    $post_lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language($post_id, 'slug') : '';
    $is_vi     = ('vi' === $post_lang) || (bool) preg_match('/[ăâđêôơưĂÂĐÊÔƠƯ]/u', (string) $remaining);
    $space_wpm = $is_vi ? 260 : 220;

    $total_minutes = ($cjk_chars / 350)
        + ($hangul_chars / 350)
        + ($sea_base_chars / 750)
        + ($space_words / $space_wpm)
        + ($code_chars / 600)
        + ($img_seconds / 60);

    $reading_time = max(1, (int) round($total_minutes));

    wp_cache_set($cache_key, $reading_time, 'gawao_reading_time', HOUR_IN_SECONDS);
    $request_cache[$post_id] = $reading_time;

    return $reading_time;
}

/**
 * Get category color
 *
 * @param int $category_id Category ID.
 * @param string $default Default color if not set.
 * @return string Category color.
 */
function chrysoberyl_get_category_color($category_id = null, $default = '#3B82F6')
{
    // If category_id is not provided, try to get current category
    if (!$category_id) {
        $categories = get_the_category();
        if (!empty($categories)) {
            $category_id = $categories[0]->term_id;
        } else {
            return $default;
        }
    }

    // Get category color from term meta
    $color = get_term_meta($category_id, 'category_color', true);
    if (!empty($color)) {
        return $color;
    }

    // Fallback to default color
    return $default;
}

/**
 * Check if post is breaking news
 *
 * @param int $post_id Post ID.
 * @return bool True if breaking news, false otherwise.
 */
function chrysoberyl_is_breaking_news($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    return '1' === get_post_meta($post_id, 'breaking_news', true);
}

/**
 * Get excerpt with custom length
 *
 * @param int $post_id Post ID.
 * @param int $length Excerpt length.
 * @param string $more More text.
 * @return string Excerpt.
 */
function chrysoberyl_get_excerpt($post_id = null, $length = 20, $more = '...')
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }

    // Check for custom excerpt first
    $custom_excerpt = get_post_meta($post_id, 'custom_excerpt', true);
    if (!empty($custom_excerpt)) {
        return $custom_excerpt;
    }

    $excerpt = get_the_excerpt($post_id);

    if (empty($excerpt)) {
        $content = get_post_field('post_content', $post_id);
        $excerpt = wp_trim_words($content, $length, $more);
    }

    return $excerpt;
}

/**
 * Sanitize hex color
 *
 * @param string $color Color value.
 * @return string Sanitized color.
 */
function chrysoberyl_sanitize_hex_color($color)
{
    if (empty($color)) {
        return '';
    }

    // Remove # if present
    $color = ltrim($color, '#');

    // Check if valid hex color
    if (preg_match('/^([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $color)) {
        return '#' . $color;
    }

    return '';
}

/**
 * Get social share URLs
 *
 * @param string $platform Social platform.
 * @param int $post_id Post ID.
 * @return string Share URL.
 */
function chrysoberyl_get_share_url($platform, $post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }

    $url = chrysoberyl_fix_url(get_permalink($post_id));
    $encoded_url = urlencode($url);
    $title = urlencode(get_the_title($post_id));

    // Get custom share text if available (Polylang-aware when set per language)
    $custom_share_text = function_exists('chrysoberyl_get_option_ml')
        ? chrysoberyl_get_option_ml('custom_share_text', '')
        : get_option('chrysoberyl_custom_share_text', '');
    if (!empty($custom_share_text)) {
        $custom_share_text = str_replace('{title}', get_the_title($post_id), $custom_share_text);
        $custom_share_text = str_replace('{url}', $url, $custom_share_text);
        $text = urlencode($custom_share_text);
    } else {
        $text = $title;
    }

    // Get Twitter handle
    $twitter_handle = get_option('chrysoberyl_twitter_handle', '');
    $twitter_via = !empty($twitter_handle) ? '&via=' . urlencode($twitter_handle) : '';

    switch ($platform) {
        case 'facebook':
            return 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url;
        case 'twitter':
            return 'https://twitter.com/intent/tweet?url=' . $encoded_url . '&text=' . $text . $twitter_via;
        case 'line':
            return 'https://social-plugins.line.me/lineit/share?url=' . $encoded_url;
        case 'linkedin':
            return 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url;
        case 'whatsapp':
            return 'https://wa.me/?text=' . $text . '%20' . $encoded_url;
        case 'telegram':
            return 'https://t.me/share/url?url=' . $encoded_url . '&text=' . $text;
        case 'pinterest':
            return 'https://pinterest.com/pin/create/button/?url=' . $encoded_url . '&description=' . $text;
        case 'copy_link':
            return '#'; // Will be handled by JavaScript
        default:
            return '';
    }
}

/**
 * Get social share button label
 *
 * @param string $platform Social platform.
 * @return string Button label.
 */
function chrysoberyl_get_share_label($platform)
{
    $labels = array(
        'facebook' => __('Facebook', 'gawao'),
        'twitter' => __('Twitter', 'gawao'),
        'line' => __('Line', 'gawao'),
        'linkedin' => __('LinkedIn', 'gawao'),
        'whatsapp' => __('WhatsApp', 'gawao'),
        'telegram' => __('Telegram', 'gawao'),
        'pinterest' => __('Pinterest', 'gawao'),
        'copy_link' => __('Copy Link', 'gawao'),
    );
    return isset($labels[$platform]) ? $labels[$platform] : '';
}

/**
 * Get social share icon class
 *
 * @param string $platform Social platform.
 * @return string Icon class.
 */
function chrysoberyl_get_share_icon($platform)
{
    $icons = array(
        'facebook' => 'fab fa-facebook-f',
        'twitter' => 'fab fa-twitter',
        'line' => 'fab fa-line',
        'linkedin' => 'fab fa-linkedin-in',
        'whatsapp' => 'fab fa-whatsapp',
        'telegram' => 'fab fa-telegram-plane',
        'pinterest' => 'fab fa-pinterest-p',
        'copy_link' => 'fas fa-link',
    );
    return isset($icons[$platform]) ? $icons[$platform] : 'fas fa-share-alt';
}

/**
 * Get social share button color
 *
 * @param string $platform Social platform.
 * @return string Color code.
 */
function chrysoberyl_get_share_color($platform)
{
    $colors = array(
        'facebook' => '#1877F2',
        'twitter' => '#1DA1F2',
        'line' => '#00C300',
        'linkedin' => '#0077B5',
        'whatsapp' => '#25D366',
        'telegram' => '#0088CC',
        'pinterest' => '#E60023',
        'copy_link' => '#6B7280',
    );
    return isset($colors[$platform]) ? $colors[$platform] : '#6B7280';
}

/**
 * Check if post is video news (CPT removed — always false).
 *
 * @param int $post_id Post ID.
 * @return bool True if video news, false otherwise.
 */
function chrysoberyl_is_video_news($post_id = null)
{
    return false;
}

/**
 * Check if post is gallery (CPT removed — always false).
 *
 * @param int $post_id Post ID.
 * @return bool True if gallery, false otherwise.
 */
function chrysoberyl_is_gallery($post_id = null)
{
    return false;
}

/**
 * Check if post is featured story (CPT removed — always false).
 *
 * @param int $post_id Post ID.
 * @return bool True if featured story, false otherwise.
 */
function chrysoberyl_is_featured_story($post_id = null)
{
    return false;
}

/**
 * Get video URL from post
 *
 * @param int $post_id Post ID.
 * @return string Video URL.
 */
function chrysoberyl_get_video_url($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    return get_post_meta($post_id, 'video_url', true);
}

/**
 * Get video duration
 *
 * @param int $post_id Post ID.
 * @return string Video duration.
 */
function chrysoberyl_get_video_duration($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    return get_post_meta($post_id, 'video_duration', true);
}

/**
 * Get gallery images (CPT gallery removed — always empty).
 *
 * @param int $post_id Post ID.
 * @return array Array of image IDs.
 */
function chrysoberyl_get_gallery_images($post_id = null)
{
    return array();
}

/**
 * Get featured story priority
 *
 * @param int $post_id Post ID.
 * @return int Priority (1-10).
 */
function chrysoberyl_get_featured_priority($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $priority = get_post_meta($post_id, 'featured_priority', true);
    return $priority ? absint($priority) : 5;
}

/**
 * Get post views count
 *
 * @param int $post_id Post ID.
 * @return int View count.
 */
function chrysoberyl_get_post_views($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $views = get_post_meta($post_id, 'post_views', true);
    return $views ? absint($views) : 0;
}

/**
 * Increment post views
 *
 * @param int $post_id Post ID.
 */
function chrysoberyl_increment_post_views($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $views = chrysoberyl_get_post_views($post_id);
    update_post_meta($post_id, 'post_views', $views + 1);
}

/**
 * Get custom author name
 *
 * @param int $post_id Post ID.
 * @return string Author name.
 */
function chrysoberyl_get_author_name($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }

    // Check for custom author name first
    $custom_author = get_post_meta($post_id, 'author_name', true);
    if (!empty($custom_author) && trim($custom_author) !== '') {
        return trim($custom_author);
    }

    // Fallback to WordPress author
    $author_name = get_the_author();
    if (!empty($author_name) && trim($author_name) !== '') {
        return trim($author_name);
    }

    // Final fallback
    return __('กองบรรณาธิการ', 'gawao');
}

/**
 * Get custom author bio
 *
 * @param int $post_id Post ID.
 * @return string Author bio.
 */
function chrysoberyl_get_author_bio($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    return get_post_meta($post_id, 'author_bio', true);
}

/**
 * Get featured image alt text
 *
 * @param int $post_id Post ID.
 * @return string Alt text.
 */
function chrysoberyl_get_featured_image_alt($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $alt = get_post_meta($post_id, 'featured_image_alt', true);
    if (!empty($alt)) {
        return $alt;
    }
    // Fallback to attachment alt text
    $thumbnail_id = get_post_thumbnail_id($post_id);
    if ($thumbnail_id) {
        return get_post_meta($thumbnail_id, '_wp_attachment_image_alt', true);
    }
    return '';
}

/**
 * Get social sharing image
 *
 * @param int $post_id Post ID.
 * @return int|false Attachment ID or false.
 */
function chrysoberyl_get_social_sharing_image($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $image_id = get_post_meta($post_id, 'social_sharing_image', true);
    if ($image_id) {
        return absint($image_id);
    }
    // Fallback to featured image
    return get_post_thumbnail_id($post_id);
}

/**
 * Get related posts
 *
 * @param int $post_id Post ID.
 * @return array Array of post IDs.
 */
function chrysoberyl_get_related_posts($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $related = get_post_meta($post_id, 'related_posts', true);
    return is_array($related) ? $related : array();
}

/**
 * Get SEO meta title
 *
 * @param int $post_id Post ID.
 * @return string Meta title.
 */
function chrysoberyl_get_meta_title($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $meta_title = get_post_meta($post_id, 'meta_title', true);
    if (!empty($meta_title)) {
        return $meta_title;
    }
    return get_the_title($post_id);
}

/**
 * Get SEO meta description
 *
 * @param int $post_id Post ID.
 * @return string Meta description.
 */
function chrysoberyl_get_meta_description($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $meta_description = get_post_meta($post_id, 'meta_description', true);
    if (!empty($meta_description)) {
        return $meta_description;
    }
    return chrysoberyl_get_excerpt($post_id, 25);
}

/**
 * Get SEO meta keywords
 *
 * @param int $post_id Post ID.
 * @return string Meta keywords.
 */
function chrysoberyl_get_meta_keywords($post_id = null)
{
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    return get_post_meta($post_id, 'meta_keywords', true);
}

/**
 * Get flexible image URL that works with any site URL
 * Converts absolute URLs to use current site URL
 *
 * @param string|int $url_or_id Image URL or attachment ID.
 * @param string $size Image size.
 * @return string|array Image URL or array with image data.
 */
function chrysoberyl_get_flexible_image_url($url_or_id, $size = 'full')
{
    // If it's an attachment ID, get the image URL
    if (is_numeric($url_or_id)) {
        $image = wp_get_attachment_image_src($url_or_id, $size);
        if ($image) {
            return chrysoberyl_fix_image_url($image[0]);
        }
        return '';
    }

    // If it's already a URL, fix it
    return chrysoberyl_fix_image_url($url_or_id);
}

/**
 * Get current site URL (Multisite compatible)
 *
 * @return string Current site URL.
 */
function chrysoberyl_get_current_site_url()
{
    // In Multisite, use get_site_url() to get the current site URL
    if (is_multisite()) {
        return get_site_url(get_current_blog_id());
    }
    return home_url();
}

/**
 * Base URL to use when fixing image/upload URLs (Polylang-aware).
 * On non-default language, uploads live at default language base — use it so images don't 404.
 *
 * @return string Base URL (no trailing slash).
 */
function chrysoberyl_get_media_base_url()
{
    $site_url = chrysoberyl_get_current_site_url();
    if (function_exists('pll_current_language') && function_exists('pll_default_language') && function_exists('pll_home_url')) {
        if (pll_current_language() !== pll_default_language()) {
            return untrailingslashit(pll_home_url(pll_default_language()));
        }
    }
    return untrailingslashit($site_url);
}

/**
 * Fix URL to use current site URL instead of hardcoded URL
 * This ensures URLs work when site URL changes
 * Multisite compatible
 *
 * @param string $url URL to fix.
 * @return string Fixed URL.
 */
function chrysoberyl_fix_url($url)
{
    if (empty($url)) {
        return $url;
    }

    // If it's already a relative URL, make it absolute using current site URL
    if (strpos($url, 'http') !== 0) {
        // It's a relative URL, prepend site URL
        // In Multisite, this will use the current site's URL
        return esc_url(chrysoberyl_get_current_site_url() . '/' . ltrim($url, '/'));
    }

    // It's an absolute URL, check if it's from our site
    $site_url = chrysoberyl_get_current_site_url();
    $parsed_url = parse_url($url);
    $parsed_site_url = parse_url($site_url);

    if (!isset($parsed_url['host']) || !isset($parsed_site_url['host'])) {
        // Couldn't parse, return as is
        return esc_url($url);
    }

    // Get the path from URL
    $path = isset($parsed_url['path']) ? $parsed_url['path'] : '';
    $query = isset($parsed_url['query']) ? '?' . $parsed_url['query'] : '';
    $fragment = isset($parsed_url['fragment']) ? '#' . $parsed_url['fragment'] : '';

    // For /wp-content/ (uploads, etc.) on Polylang non-default language, use default-language base so images don't 404
    $is_media_path = (strpos($path, '/wp-content/') !== false);
    $rebuild_url = $site_url;
    $rebuild_path = $path;
    if ($is_media_path && function_exists('pll_current_language') && function_exists('pll_default_language') && pll_current_language() !== pll_default_language()) {
        $rebuild_url = chrysoberyl_get_media_base_url();
        $lang_slug = pll_current_language();
        if ($lang_slug && strpos($path, '/' . $lang_slug . '/') === 0) {
            $rebuild_path = substr($path, strlen($lang_slug) + 1);
        }
    }

    // Get site path from site URL (for multisite subdirectory structure)
    $site_path = isset($parsed_site_url['path']) ? rtrim($parsed_site_url['path'], '/') : '';

    // In Multisite, check if it's from the same network or same site
    if (is_multisite()) {
        $current_blog_id = get_current_blog_id();
        $url_blog_id = get_blog_id_from_url($parsed_url['host'], $path);

        // If URL belongs to current site, rebuild with current site URL (or media base for uploads + Polylang)
        if ($url_blog_id === $current_blog_id || $parsed_url['host'] === $parsed_site_url['host']) {
            if (!$is_media_path || $rebuild_url === $site_url) {
                if (!empty($site_path) && strpos($path, $site_path) === 0) {
                    $rebuild_path = substr($path, strlen($site_path));
                }
            }
            return esc_url($rebuild_url . $rebuild_path . $query . $fragment);
        }

        // If it's from same network but different site, check if we should fix it
        // For now, only fix URLs from the same site
    }

    // Check if it's from the same site (domain matches)
    if ($parsed_url['host'] === $parsed_site_url['host']) {
        // Non-media same-host URLs (permalinks from WordPress/Polylang) already carry the exact right language prefix — never prepend current Polylang /zh or /en home_url!
        if (!$is_media_path) {
            return esc_url($url);
        }
        if ($rebuild_url === $site_url && !empty($site_path) && strpos($path, $site_path) === 0) {
            $rebuild_path = substr($path, strlen($site_path));
        }
        return esc_url($rebuild_url . $rebuild_path . $query . $fragment);
    }

    // Different domain - only treat as "internal" if path clearly belongs to WordPress
    // (e.g. migrated content with old domain). Do NOT treat external .php/.html URLs as internal.
    $is_internal = false;

    if (
        strpos($path, '/wp-content/') !== false ||
        strpos($path, '/wp-admin/') !== false ||
        strpos($path, '/wp-includes/') !== false ||
        strpos($path, '/wp-json/') !== false
    ) {
        $is_internal = true;
    }

    // If it's internal (WordPress path on another domain), replace domain with current site URL
    if ($is_internal) {
        // Get site path from site URL (for multisite subdirectory structure)
        $site_path = isset($parsed_site_url['path']) ? rtrim($parsed_site_url['path'], '/') : '';

        // Check if path already contains site path to avoid duplication
        if (!empty($site_path) && strpos($path, $site_path) === 0) {
            // Path already includes site path, remove it and use site_url (which already has it)
            $clean_path = substr($path, strlen($site_path));
            return esc_url($site_url . $clean_path . $query . $fragment);
        } else {
            // Path doesn't include site path, site_url already has it, so just use path
            return esc_url($site_url . $path . $query . $fragment);
        }
    }

    // External URL, return as is
    return esc_url($url);
}

/**
 * Fix image URL to use current site URL instead of hardcoded URL
 * This ensures images work when site URL changes
 *
 * @param string $url Image URL.
 * @return string Fixed image URL.
 */
function chrysoberyl_fix_image_url($url)
{
    return chrysoberyl_fix_url($url);
}

/**
 * Get flexible attachment image src
 * Wrapper for wp_get_attachment_image_src with URL fixing
 *
 * @param int $attachment_id Attachment ID.
 * @param string $size Image size.
 * @return array|false Image data array or false.
 */
function chrysoberyl_get_attachment_image_src($attachment_id, $size = 'full')
{
    $image = wp_get_attachment_image_src($attachment_id, $size);
    if ($image && isset($image[0])) {
        $image[0] = chrysoberyl_fix_image_url($image[0]);
    }
    return $image;
}

/**
 * Filter attachment URLs to use current site URL
 * This ensures images work when site URL changes
 *
 * @param string $url Attachment URL.
 * @param int $post_id Attachment ID.
 * @return string Fixed attachment URL.
 */
function chrysoberyl_filter_attachment_url($url, $post_id)
{
    return chrysoberyl_fix_image_url($url);
}
add_filter('wp_get_attachment_url', 'chrysoberyl_filter_attachment_url', 10, 2);

/**
 * Filter image srcset URLs to use current site URL
 *
 * @param array $sources Image sources array.
 * @param array $size_array Array of width and height values.
 * @param string $image_src Image source URL.
 * @param array $image_meta Image metadata.
 * @param int $attachment_id Attachment ID.
 * @return array Fixed image sources.
 */
function chrysoberyl_filter_image_srcset($sources, $size_array, $image_src, $image_meta, $attachment_id)
{
    if (is_array($sources)) {
        foreach ($sources as &$source) {
            if (isset($source['url'])) {
                $source['url'] = chrysoberyl_fix_image_url($source['url']);
            }
        }
    }
    return $sources;
}
add_filter('wp_calculate_image_srcset', 'chrysoberyl_filter_image_srcset', 10, 5);

/**
 * Filter custom logo URL to use current site URL
 *
 * @param string $html Custom logo HTML.
 * @return string Fixed custom logo HTML.
 */
function chrysoberyl_filter_custom_logo($html)
{
    if (empty($html)) {
        return $html;
    }

    // Extract URL from img src
    preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $html, $matches);
    if (isset($matches[1])) {
        $old_url = $matches[1];
        $new_url = chrysoberyl_fix_image_url($old_url);
        $html = str_replace($old_url, $new_url, $html);
    }

    return $html;
}
add_filter('get_custom_logo', 'chrysoberyl_filter_custom_logo', 10, 1);

/**
 * Get site name HTML with Google-logo style colors per character (for header when no logo).
 * Cycles through blue, red, yellow, green like Google logo.
 *
 * @return string HTML string, each character wrapped in a span with color.
 */
function chrysoberyl_get_site_name_google_colors()
{
    $name = get_bloginfo('name');
    if ($name === '') {
        return '';
    }

    $colors = array('#4285F4', '#EA4335', '#FBBC05', '#34A853'); // Google logo palette
    $chars = function_exists('mb_str_split')
        ? mb_str_split($name)
        : preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY);

    $html = '';
    foreach ($chars as $i => $char) {
        $color = $colors[$i % count($colors)];
        $html .= '<span style="color:' . esc_attr($color) . '">' . esc_html($char) . '</span>';
    }
    return $html;
}

/**
 * Filter post thumbnail HTML to fix image URLs
 *
 * @param string $html Post thumbnail HTML.
 * @param int $post_id Post ID.
 * @param int $post_thumbnail_id Post thumbnail ID.
 * @param string $size Image size.
 * @param array $attr Image attributes.
 * @return string Fixed post thumbnail HTML.
 */
function chrysoberyl_filter_post_thumbnail_html($html, $post_id, $post_thumbnail_id, $size, $attr)
{
    if (empty($html)) {
        return $html;
    }

    // Extract all image URLs from the HTML
    preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/', $html, $matches);
    if (!empty($matches[1])) {
        foreach ($matches[1] as $old_url) {
            $new_url = chrysoberyl_fix_image_url($old_url);
            $html = str_replace($old_url, $new_url, $html);
        }
    }

    // Also fix srcset URLs
    preg_match_all('/srcset=["\']([^"\']+)["\']/', $html, $srcset_matches);
    if (!empty($srcset_matches[1])) {
        foreach ($srcset_matches[1] as $srcset) {
            $urls = explode(',', $srcset);
            $fixed_urls = array();
            foreach ($urls as $url_part) {
                $url_part = trim($url_part);
                $parts = explode(' ', $url_part);
                if (!empty($parts[0])) {
                    $parts[0] = chrysoberyl_fix_image_url($parts[0]);
                    $fixed_urls[] = implode(' ', $parts);
                } else {
                    $fixed_urls[] = $url_part;
                }
            }
            $new_srcset = implode(', ', $fixed_urls);
            $html = str_replace($srcset, $new_srcset, $html);
        }
    }

    return $html;
}
add_filter('post_thumbnail_html', 'chrysoberyl_filter_post_thumbnail_html', 10, 5);

/**
 * Filter attachment image HTML to fix image URLs
 *
 * @param string $html Attachment image HTML.
 * @param int $attachment_id Attachment ID.
 * @param string|array $size Image size.
 * @param bool $icon Whether to show icon.
 * @param string|array $attr Image attributes.
 * @return string Fixed attachment image HTML.
 */
function chrysoberyl_filter_attachment_image_html($html, $attachment_id, $size, $icon, $attr)
{
    if (empty($html)) {
        return $html;
    }

    // Extract all image URLs from the HTML
    preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/', $html, $matches);
    if (!empty($matches[1])) {
        foreach ($matches[1] as $old_url) {
            $new_url = chrysoberyl_fix_image_url($old_url);
            $html = str_replace($old_url, $new_url, $html);
        }
    }

    // Also fix srcset URLs
    preg_match_all('/srcset=["\']([^"\']+)["\']/', $html, $srcset_matches);
    if (!empty($srcset_matches[1])) {
        foreach ($srcset_matches[1] as $srcset) {
            $urls = explode(',', $srcset);
            $fixed_urls = array();
            foreach ($urls as $url_part) {
                $url_part = trim($url_part);
                $parts = explode(' ', $url_part);
                if (!empty($parts[0])) {
                    $parts[0] = chrysoberyl_fix_image_url($parts[0]);
                    $fixed_urls[] = implode(' ', $parts);
                } else {
                    $fixed_urls[] = $url_part;
                }
            }
            $new_srcset = implode(', ', $fixed_urls);
            $html = str_replace($srcset, $new_srcset, $html);
        }
    }

    return $html;
}
add_filter('wp_get_attachment_image', 'chrysoberyl_filter_attachment_image_html', 10, 5);

/**
 * Filter post content to fix URLs (images, links, etc.)
 * This ensures all URLs in post content work when site URL changes
 *
 * @param string $content Post content.
 * @return string Fixed post content.
 */
function chrysoberyl_filter_post_content($content)
{
    if (empty($content)) {
        return $content;
    }

    // Fix img src attributes
    $content = preg_replace_callback(
        '/<img([^>]+)src=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];
            $fixed_url = chrysoberyl_fix_url($url);
            return '<img' . $before_attrs . 'src="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $content
    );

    // Fix anchor href attributes (links)
    $content = preg_replace_callback(
        '/<a([^>]+)href=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];

            // Don't modify mailto:, tel:, javascript:, fragment-only
            if (
                strpos($url, 'mailto:') === 0 ||
                strpos($url, 'tel:') === 0 ||
                strpos($url, 'javascript:') === 0 ||
                strpos($url, '#') === 0
            ) {
                return '<a' . $before_attrs . 'href="' . esc_attr($url) . '"' . $after_attrs . '>';
            }

            // Relative URL: make it absolute using current site URL
            if (strpos($url, 'http') !== 0) {
                $fixed_url = chrysoberyl_fix_url($url);
                return '<a' . $before_attrs . 'href="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
            }

            // Absolute URL: only fix if same host as current site (e.g. old domain migration)
            // Never replace domain for external links (different host)
            $parsed_url = parse_url($url);
            $parsed_site = parse_url(home_url());
            if (isset($parsed_url['host']) && isset($parsed_site['host'])) {
                $url_host = strtolower($parsed_url['host']);
                $site_host = strtolower($parsed_site['host']);
                // Normalize www so www.gawao.com matches gawao.com
                $url_host_normalized = (strpos($url_host, 'www.') === 0) ? substr($url_host, 4) : $url_host;
                $site_host_normalized = (strpos($site_host, 'www.') === 0) ? substr($site_host, 4) : $site_host;
                if ($url_host_normalized !== $site_host_normalized) {
                    // External link: do not modify
                    return '<a' . $before_attrs . 'href="' . esc_attr($url) . '"' . $after_attrs . '>';
                }
            }

            // Same site (or unparseable): allow fix for migrated/old internal URLs
            $fixed_url = chrysoberyl_fix_url($url);
            return '<a' . $before_attrs . 'href="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $content
    );

    // Fix background-image URLs in style attributes
    $content = preg_replace_callback(
        '/style=["\']([^"\']*background[^"\']*url\([^)]+\)[^"\']*)["\']/i',
        function ($matches) {
            $style = $matches[1];
            $style = preg_replace_callback(
                '/url\(["\']?([^"\'()]+)["\']?\)/i',
                function ($url_matches) {
                    $url = $url_matches[1];
                    $fixed_url = chrysoberyl_fix_url($url);
                    return 'url("' . esc_attr($fixed_url) . '")';
                },
                $style
            );
            return 'style="' . esc_attr($style) . '"';
        },
        $content
    );

    // Fix iframe src attributes
    $content = preg_replace_callback(
        '/<iframe([^>]+)src=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];
            $fixed_url = chrysoberyl_fix_url($url);
            return '<iframe' . $before_attrs . 'src="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $content
    );

    // Fix video source src attributes
    $content = preg_replace_callback(
        '/<source([^>]+)src=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];
            $fixed_url = chrysoberyl_fix_url($url);
            return '<source' . $before_attrs . 'src="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $content
    );

    return $content;
}
add_filter('the_content', 'chrysoberyl_filter_post_content', 20, 1);

/**
 * Filter post excerpt to fix URLs
 *
 * @param string $excerpt Post excerpt.
 * @return string Fixed post excerpt.
 */
function chrysoberyl_filter_post_excerpt($excerpt)
{
    if (empty($excerpt)) {
        return $excerpt;
    }

    // Fix anchor href attributes (links) in excerpt (same logic as the_content: never rewrite external hosts)
    $excerpt = preg_replace_callback(
        '/<a([^>]+)href=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];

            if (
                strpos($url, 'mailto:') === 0 ||
                strpos($url, 'tel:') === 0 ||
                strpos($url, 'javascript:') === 0 ||
                strpos($url, '#') === 0
            ) {
                return '<a' . $before_attrs . 'href="' . esc_attr($url) . '"' . $after_attrs . '>';
            }
            if (strpos($url, 'http') !== 0) {
                $fixed_url = chrysoberyl_fix_url($url);
                return '<a' . $before_attrs . 'href="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
            }
            $parsed_url = parse_url($url);
            $parsed_site = parse_url(home_url());
            if (isset($parsed_url['host']) && isset($parsed_site['host'])) {
                $url_host = strtolower($parsed_url['host']);
                $site_host = strtolower($parsed_site['host']);
                $url_host_normalized = (strpos($url_host, 'www.') === 0) ? substr($url_host, 4) : $url_host;
                $site_host_normalized = (strpos($site_host, 'www.') === 0) ? substr($site_host, 4) : $site_host;
                if ($url_host_normalized !== $site_host_normalized) {
                    return '<a' . $before_attrs . 'href="' . esc_attr($url) . '"' . $after_attrs . '>';
                }
            }
            $fixed_url = chrysoberyl_fix_url($url);
            return '<a' . $before_attrs . 'href="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $excerpt
    );

    return $excerpt;
}
add_filter('get_the_excerpt', 'chrysoberyl_filter_post_excerpt', 20, 1);
add_filter('the_excerpt', 'chrysoberyl_filter_post_excerpt', 20, 1);

/**
 * Filter permalink to ensure it uses current site URL
 * This fixes permalinks that may have old domain hardcoded
 *
 * @param string $permalink Permalink URL.
 * @param int|WP_Post $post Post ID or object.
 * @return string Fixed permalink URL.
 */
function chrysoberyl_filter_permalink($permalink, $post)
{
    if (empty($permalink)) {
        return $permalink;
    }

    $current_site_url = chrysoberyl_get_current_site_url();
    $parsed_permalink = parse_url($permalink);
    $parsed_site_url = parse_url($current_site_url);

    // If permalink has a different domain, replace it
    if (isset($parsed_permalink['host']) && isset($parsed_site_url['host'])) {
        if ($parsed_permalink['host'] !== $parsed_site_url['host']) {
            // Different domain - extract path and rebuild with current domain
            $path = isset($parsed_permalink['path']) ? $parsed_permalink['path'] : '';
            $query = isset($parsed_permalink['query']) ? '?' . $parsed_permalink['query'] : '';
            $fragment = isset($parsed_permalink['fragment']) ? '#' . $parsed_permalink['fragment'] : '';

            // Rebuild with current site URL
            $scheme = isset($parsed_permalink['scheme']) ? $parsed_permalink['scheme'] : 'http';
            if (is_ssl()) {
                $scheme = 'https';
            }

            // In Multisite, preserve the site path if using subdirectory structure
            $site_path = '';
            if (is_multisite() && isset($parsed_site_url['path'])) {
                $site_path = rtrim($parsed_site_url['path'], '/');
            }

            return esc_url($scheme . '://' . $parsed_site_url['host'] .
                (isset($parsed_site_url['port']) ? ':' . $parsed_site_url['port'] : '') .
                $site_path . $path . $query . $fragment);
        }
    }

    // Use the fix_url function for any other cases
    return chrysoberyl_fix_url($permalink);
}
// Use high priority to ensure it runs before other filters
add_filter('post_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('page_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('post_type_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('attachment_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('term_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('category_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('tag_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('author_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('day_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('month_link', 'chrysoberyl_filter_permalink', 5, 2);
add_filter('year_link', 'chrysoberyl_filter_permalink', 5, 2);

/**
 * Filter get_permalink to ensure it uses current site URL
 * This is a catch-all for any permalink that might have old domain
 *
 * @param string $permalink Permalink URL.
 * @param int $post_id Post ID.
 * @param bool $leavename Whether to leave post name.
 * @return string Fixed permalink URL.
 */
function chrysoberyl_filter_get_permalink($permalink, $post_id, $leavename)
{
    return chrysoberyl_filter_permalink($permalink, $post_id);
}
add_filter('get_permalink', 'chrysoberyl_filter_get_permalink', 5, 3);

/**
 * Output buffer filter to fix any remaining URLs in the output
 * This catches URLs that might have been generated before filters ran
 */
function chrysoberyl_output_buffer_callback($buffer)
{
    if (empty($buffer)) {
        return $buffer;
    }

    $current_site_url = chrysoberyl_get_current_site_url();
    $parsed_site_url = parse_url($current_site_url);
    $current_domain = isset($parsed_site_url['host']) ? $parsed_site_url['host'] : '';

    // List of known old domains to replace (can be extended)
    $old_domains = array('chrysoberyl.local', 'localhost', '127.0.0.1');

    // Fix href attributes with old domains
    foreach ($old_domains as $old_domain) {
        if ($old_domain === $current_domain) {
            continue; // Skip if it's the current domain
        }

        // Pattern to match href with old domain
        $pattern = '/href=["\'](https?:\/\/' . preg_quote($old_domain, '/') . ')([^"\']*)["\']/i';
        $buffer = preg_replace_callback($pattern, function ($matches) use ($current_site_url) {
            $old_url = $matches[1] . $matches[2];
            $fixed_url = chrysoberyl_fix_url($old_url);
            return 'href="' . esc_attr($fixed_url) . '"';
        }, $buffer);

        // Also fix onclick with window.location.href
        $pattern = '/onclick=["\']([^"\']*window\.location\.href\s*=\s*["\'])(https?:\/\/' . preg_quote($old_domain, '/') . ')([^"\']*)(["\'][^"\']*)["\']/i';
        $buffer = preg_replace_callback($pattern, function ($matches) use ($current_site_url) {
            $old_url = $matches[2] . $matches[3];
            $fixed_url = chrysoberyl_fix_url($old_url);
            return $matches[1] . $fixed_url . $matches[4];
        }, $buffer);
    }

    return $buffer;
}

// Note: Global output buffering (ob_start) was removed for performance (TTFB/streaming).
// Migrated URLs should be updated in the database once via WP-CLI search-replace.

/**
 * Multisite compatibility: Ensure theme works correctly in Multisite environment
 */
if (is_multisite()) {
    /**
     * Filter permalink to use current site URL in Multisite
     * This ensures permalinks use the correct site URL in network
     *
     * @param string $permalink Permalink URL.
     * @param int|WP_Post $post Post ID or object.
     * @return string Fixed permalink URL.
     */
    function chrysoberyl_multisite_filter_permalink($permalink, $post)
    {
        // In Multisite, ensure permalink uses current site URL
        $current_site_url = get_site_url(get_current_blog_id());
        $parsed_permalink = parse_url($permalink);
        $parsed_site_url = parse_url($current_site_url);

        // If permalink has a different domain/path, replace it
        if (isset($parsed_permalink['host']) && isset($parsed_site_url['host'])) {
            if ($parsed_permalink['host'] !== $parsed_site_url['host']) {
                // Different domain - extract path and rebuild with current site
                $path = isset($parsed_permalink['path']) ? $parsed_permalink['path'] : '';
                $query = isset($parsed_permalink['query']) ? '?' . $parsed_permalink['query'] : '';
                $fragment = isset($parsed_permalink['fragment']) ? '#' . $parsed_permalink['fragment'] : '';

                // Get site path from site URL
                $site_path = isset($parsed_site_url['path']) ? rtrim($parsed_site_url['path'], '/') : '';

                // Check if path already contains site path to avoid duplication
                if (!empty($site_path) && strpos($path, $site_path) === 0) {
                    // Path already includes site path, use as is
                    $final_path = $path;
                } else {
                    // Path doesn't include site path, add it
                    $final_path = $site_path . $path;
                }

                // Rebuild with current site URL
                $scheme = isset($parsed_permalink['scheme']) ? $parsed_permalink['scheme'] : (is_ssl() ? 'https' : 'http');
                return esc_url($scheme . '://' . $parsed_site_url['host'] .
                    (isset($parsed_site_url['port']) ? ':' . $parsed_site_url['port'] : '') .
                    $final_path . $query . $fragment);
            }
        }

        // Same domain - check if path needs fixing
        $site_path = isset($parsed_site_url['path']) ? rtrim($parsed_site_url['path'], '/') : '';
        $path = isset($parsed_permalink['path']) ? $parsed_permalink['path'] : '';

        // If path already contains site path, return as is
        if (!empty($site_path) && strpos($path, $site_path) === 0) {
            return $permalink;
        }

        return $permalink;
    }

    // Add Multisite-specific filters with higher priority
    add_filter('post_link', 'chrysoberyl_multisite_filter_permalink', 3, 2);
    add_filter('page_link', 'chrysoberyl_multisite_filter_permalink', 3, 2);
    add_filter('post_type_link', 'chrysoberyl_multisite_filter_permalink', 3, 2);
}

/**
 * Filter home_url to ensure it always uses current site URL
 * This is a safety measure in case WordPress settings haven't been updated
 *
 * @param string $url Home URL.
 * @param string $path URL path.
 * @param string|null $scheme URL scheme.
 * @param int|null $blog_id Blog ID.
 * @return string Fixed home URL.
 */
function chrysoberyl_filter_home_url($url, $path, $scheme, $blog_id)
{
    // This filter ensures home_url always returns the correct current URL
    // WordPress should handle this, but this is a safety net
    return $url;
}
// Note: We don't filter home_url as it should already be correct from WordPress settings
// But we ensure all URLs are fixed when used

/**
 * Filter widget content to fix URLs
 *
 * @param string $content Widget content.
 * @return string Fixed widget content.
 */
function chrysoberyl_filter_widget_content($content)
{
    if (empty($content)) {
        return $content;
    }

    // Fix anchor href attributes (links) in widget content
    $content = preg_replace_callback(
        '/<a([^>]+)href=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];

            // Only fix internal links
            if (
                strpos($url, 'http') === 0 &&
                strpos($url, home_url()) !== 0 &&
                strpos($url, 'mailto:') !== 0 &&
                strpos($url, 'tel:') !== 0 &&
                strpos($url, 'javascript:') !== 0 &&
                strpos($url, '#') !== 0
            ) {
                $fixed_url = chrysoberyl_fix_url($url);
            } elseif (strpos($url, 'http') !== 0) {
                $fixed_url = chrysoberyl_fix_url($url);
            } else {
                $fixed_url = $url;
            }

            return '<a' . $before_attrs . 'href="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $content
    );

    // Fix img src attributes in widget content
    $content = preg_replace_callback(
        '/<img([^>]+)src=["\']([^"\']+)["\']([^>]*)>/i',
        function ($matches) {
            $before_attrs = $matches[1];
            $url = $matches[2];
            $after_attrs = $matches[3];
            $fixed_url = chrysoberyl_fix_url($url);
            return '<img' . $before_attrs . 'src="' . esc_attr($fixed_url) . '"' . $after_attrs . '>';
        },
        $content
    );

    return $content;
}
add_filter('widget_text', 'chrysoberyl_filter_widget_content', 20, 1);
add_filter('widget_custom_html_content', 'chrysoberyl_filter_widget_content', 20, 1);

/**
 * Filter menu item URL to ensure it uses current site URL
 *
 * @param array $atts Menu item attributes.
 * @param WP_Post $item Menu item object.
 * @param stdClass $args Menu arguments.
 * @return array Fixed menu item attributes.
 */
function chrysoberyl_filter_nav_menu_link_attributes($atts, $item, $args)
{
    if (isset($atts['href'])) {
        $atts['href'] = chrysoberyl_fix_url($atts['href']);
    }
    return $atts;
}
add_filter('nav_menu_link_attributes', 'chrysoberyl_filter_nav_menu_link_attributes', 10, 3);

/**
 * Filter menu item URL in walker
 * This ensures menu URLs are fixed when rendered
 *
 * @param string $url Menu item URL.
 * @param WP_Post $item Menu item object.
 * @return string Fixed menu item URL.
 */
function chrysoberyl_filter_nav_menu_item_url($url, $item)
{
    return chrysoberyl_fix_url($url);
}
add_filter('nav_menu_item_url', 'chrysoberyl_filter_nav_menu_item_url', 10, 2);

/**
 * Optimize in-content images on frontend:
 * - Add loading="lazy" and decoding="async" when missing (skip fetchpriority="high").
 * - Inject explicit width/height from WordPress attachment metadata when missing to eliminate CLS.
 *
 * @param string $content Post HTML content.
 * @return string Optimized HTML content.
 */
function gawao_optimize_content_images($content)
{
    if (is_admin() || is_feed() || empty($content) || stripos($content, '<img') === false) {
        return $content;
    }

    static $dim_cache = array();
    $upload_dir       = wp_get_upload_dir();
    $upload_baseurl   = !empty($upload_dir['baseurl']) ? $upload_dir['baseurl'] : '';

    return preg_replace_callback(
        '/<img\b([^>]*?)(\s*\/?)>/i',
        function ($matches) use (&$dim_cache, $upload_baseurl) {
            $attrs = $matches[1];
            $close = $matches[2];

            // Skip images explicitly marked fetchpriority="high"
            if (stripos($attrs, 'fetchpriority=') === false && stripos($attrs, 'loading=') === false) {
                $attrs .= ' loading="lazy"';
            }
            if (stripos($attrs, 'decoding=') === false) {
                $attrs .= ' decoding="async"';
            }

            // Fill missing width / height for local WordPress attachments to prevent CLS
            $has_width  = (bool) preg_match('/\bwidth\s*=/i', $attrs);
            $has_height = (bool) preg_match('/\bheight\s*=/i', $attrs);
            if (!$has_width || !$has_height) {
                $att_id = 0;
                if (preg_match('/\bwp-image-(\d+)\b/i', $attrs, $id_m)) {
                    $att_id = (int) $id_m[1];
                } elseif (!empty($upload_baseurl) && preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $attrs, $src_m)) {
                    $src = $src_m[1];
                    if (strpos($src, '/wp-content/uploads/') !== false) {
                        $cache_k = 'url:' . $src;
                        if (isset($dim_cache[$cache_k])) {
                            $att_id = $dim_cache[$cache_k];
                        } else {
                            // Strip -WxH suffix to locate parent attachment cleanly
                            $clean_src = preg_replace('/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $src);
                            $att_id    = (int) attachment_url_to_postid($clean_src);
                            if (!$att_id && $clean_src !== $src) {
                                $att_id = (int) attachment_url_to_postid($src);
                            }
                            $dim_cache[$cache_k] = $att_id;
                        }
                    }
                }

                if ($att_id > 0) {
                    $meta_k = 'id:' . $att_id;
                    if (!array_key_exists($meta_k, $dim_cache)) {
                        $meta = wp_get_attachment_metadata($att_id);
                        $dim_cache[$meta_k] = (is_array($meta) && !empty($meta['width']) && !empty($meta['height']))
                            ? array((int) $meta['width'], (int) $meta['height'])
                            : null;
                    }
                    if (!empty($dim_cache[$meta_k])) {
                        list($w, $h) = $dim_cache[$meta_k];
                        if (!$has_width) {
                            $attrs .= ' width="' . $w . '"';
                        }
                        if (!$has_height) {
                            $attrs .= ' height="' . $h . '"';
                        }
                    }
                }
            }

            return '<img' . $attrs . $close . '>';
        },
        $content
    );
}
add_filter('the_content', 'gawao_optimize_content_images', 99);

/**
 * Ensure avatars (including WP User Avatar / custom avatar plugins) always include
 * loading="lazy" and decoding="async" when not explicitly set.
 *
 * @param string $avatar Avatar <img> HTML.
 * @return string Optimized avatar HTML.
 */
function gawao_optimize_avatar_img($avatar)
{
    if (is_admin() || empty($avatar) || stripos($avatar, '<img') === false) {
        return $avatar;
    }
    if (stripos($avatar, 'loading=') === false) {
        $avatar = preg_replace('/<img\b/i', '<img loading="lazy"', $avatar, 1);
    }
    if (stripos($avatar, 'decoding=') === false) {
        $avatar = preg_replace('/<img\b/i', '<img decoding="async"', $avatar, 1);
    }
    return $avatar;
}
add_filter('get_avatar', 'gawao_optimize_avatar_img', 99);

/**
 * Check whether the current logged-in WP Admin user's configured profile language is Thai.
 * Respects Users -> Profile -> Language (`locale` user_meta), falling back to get_user_locale().
 *
 * @return bool
 */
function gawao_admin_is_thai()
{
    $uid = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    if ($uid > 0) {
        $u_loc = get_user_meta($uid, 'locale', true);
        if (is_string($u_loc) && '' !== trim($u_loc)) {
            return (0 === strpos(strtolower(trim($u_loc)), 'th'));
        }
    }
    $loc = function_exists('get_user_locale') ? get_user_locale($uid) : get_locale();
    return (0 === strpos(strtolower((string) $loc), 'th'));
}

/**
 * Return English or Thai admin UI text matching the logged-in user's configured language.
 *
 * @param string $en English string (default for all non-Thai user locales).
 * @param string $th Thai string (used when user locale is Thai).
 * @return string
 */
function gawao_admin_t($en, $th = '')
{
    return ('' !== $th && gawao_admin_is_thai()) ? $th : $en;
}


