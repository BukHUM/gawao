<?php
/**
 * Custom Post Types & Taxonomies
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register Custom Post Types
 * FAQ: chrysoberyl_faq for FAQ page (Questions & Answers).
 */
function chrysoberyl_register_post_types()
{
    $faq_labels = array(
        'name' => _x('FAQs', 'post type general name', 'gawao'),
        'singular_name' => _x('FAQ', 'post type singular name', 'gawao'),
        'menu_name' => _x('FAQs', 'admin menu', 'gawao'),
        'add_new' => _x('Add New', 'FAQ', 'gawao'),
        'add_new_item' => __('Add New FAQ', 'gawao'),
        'edit_item' => __('Edit FAQ', 'gawao'),
        'new_item' => __('New FAQ', 'gawao'),
        'view_item' => __('View FAQ', 'gawao'),
        'search_items' => __('Search FAQs', 'gawao'),
        'not_found' => __('No FAQs found.', 'gawao'),
        'not_found_in_trash' => __('No FAQs found in Trash.', 'gawao'),
    );
    register_post_type('chrysoberyl_faq', array(
        'labels' => $faq_labels,
        'public' => false,
        'publicly_queryable' => false,
        'show_ui' => true,
        'show_in_menu' => 'chrysoberyl',
        'supports' => array('title', 'editor', 'page-attributes'),
        'has_archive' => false,
        'rewrite' => false,
        'capability_type' => 'post',
    ));
}
add_action('init', 'chrysoberyl_register_post_types');

/**
 * Flush rewrite rules on theme activation
 */
function chrysoberyl_flush_rewrite_rules()
{
    chrysoberyl_register_post_types();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'chrysoberyl_flush_rewrite_rules');

/**
 * Register Custom Taxonomies for Custom Post Types
 * faq_category: group FAQs (About Us, Usage, Join Us, etc.)
 */
function chrysoberyl_register_taxonomies()
{
    $faq_cat_labels = array(
        'name' => _x('FAQ Categories', 'taxonomy general name', 'gawao'),
        'singular_name' => _x('FAQ Category', 'taxonomy singular name', 'gawao'),
        'search_items' => __('Search FAQ Categories', 'gawao'),
        'all_items' => __('All FAQ Categories', 'gawao'),
        'edit_item' => __('Edit FAQ Category', 'gawao'),
        'add_new_item' => __('Add New FAQ Category', 'gawao'),
    );
    register_taxonomy('faq_category', array('chrysoberyl_faq'), array(
        'labels' => $faq_cat_labels,
        'hierarchical' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'rewrite' => array('slug' => 'faq-category'),
    ));
}
add_action('init', 'chrysoberyl_register_taxonomies');

/**
 * Create default FAQ categories if none exist (mockup: เกี่ยวกับเรา, การใช้งาน, ร่วมงานกับเรา)
 */
function chrysoberyl_maybe_create_default_faq_categories()
{
    if (get_option('chrysoberyl_faq_categories_created', false)) {
        return;
    }
    $terms = get_terms(array('taxonomy' => 'faq_category', 'hide_empty' => false));
    if (!is_wp_error($terms) && !empty($terms)) {
        update_option('chrysoberyl_faq_categories_created', true);
        return;
    }
    $defaults = array(
        'about-us' => _x('About Us', 'FAQ category', 'gawao'),
        'usage' => _x('Usage', 'FAQ category', 'gawao'),
        'join-us' => _x('Join Us', 'FAQ category', 'gawao'),
    );
    foreach ($defaults as $slug => $name) {
        if (!term_exists($slug, 'faq_category')) {
            wp_insert_term($name, 'faq_category', array('slug' => $slug));
        }
    }
    update_option('chrysoberyl_faq_categories_created', true);
}
add_action('init', 'chrysoberyl_maybe_create_default_faq_categories', 20);

/**
 * Add custom columns to post type admin lists
 */
function chrysoberyl_add_custom_columns($columns)
{
    $current_pt = isset($_GET['post_type']) ? sanitize_key($_GET['post_type']) : 'post';

    // Only add thumbnail column for post types that actually support featured images
    if (post_type_supports($current_pt, 'thumbnail')) {
        $new_columns = array();

        // Add checkbox column first
        if (isset($columns['cb'])) {
            $new_columns['cb'] = $columns['cb'];
            unset($columns['cb']);
        }

        // Add thumbnail column after checkbox
        $new_columns['featured_image'] = __('Image', 'gawao');

        // Merge with existing columns
        $columns = array_merge($new_columns, $columns);
    }

    // Add custom columns for posts
    if ($current_pt === 'post') {
        $columns['post_views'] = __('Views', 'gawao');
    }

    return $columns;
}
add_filter('manage_posts_columns', 'chrysoberyl_add_custom_columns');
add_filter('manage_pages_columns', 'chrysoberyl_add_custom_columns');

/**
 * Display custom column content
 */
function chrysoberyl_custom_column_content($column, $post_id)
{
    switch ($column) {
        case 'featured_image':
            if (has_post_thumbnail($post_id)) {
                $thumb_id    = get_post_thumbnail_id($post_id);
                $preview_url = wp_get_attachment_image_url($thumb_id, 'medium_large') ?: wp_get_attachment_image_url($thumb_id, 'large');
                $thumbnail   = get_the_post_thumbnail($post_id, 'medium', array('class' => 'gawao-admin-thumb-img', 'loading' => 'lazy'));
                $edit_link   = get_edit_post_link($post_id);
                $post_title  = get_the_title($post_id);
                echo '<a href="' . esc_url($edit_link) . '" class="gawao-admin-thumb-link" data-preview-url="' . esc_url($preview_url) . '" data-preview-title="' . esc_attr($post_title) . '">' . $thumbnail . '</a>';
            } else {
                echo '<span class="gawao-admin-thumb-empty">' . esc_html__('No image', 'gawao') . '</span>';
            }
            break;

        case 'post_views':
            $views = get_post_meta($post_id, 'post_views', true);
            echo $views ? number_format_i18n($views) : '0';
            break;
    }
}
add_action('manage_posts_custom_column', 'chrysoberyl_custom_column_content', 10, 2);
add_action('manage_pages_custom_column', 'chrysoberyl_custom_column_content', 10, 2);
