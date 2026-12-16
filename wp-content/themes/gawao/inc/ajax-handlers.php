<?php
/**
 * AJAX Handlers
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Load more posts via AJAX
 */
function chrysoberyl_load_more_posts() {
    check_ajax_referer( 'chrysoberyl-nonce', 'nonce' );

    if ( ! chrysoberyl_check_rate_limit( 'load_more_posts', 60 ) ) {
        wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'gawao' ) ), 429 );
    }

    $page = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
    $posts_per_page = isset( $_POST['posts_per_page'] ) ? absint( $_POST['posts_per_page'] ) : absint( get_option( 'posts_per_page', 10 ) );
    $posts_per_page = min( max( 1, $posts_per_page ), 24 );
    $category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
    $search_query = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
    $tag_id = isset( $_POST['tag_id'] ) ? absint( $_POST['tag_id'] ) : 0;
    $cat_id = isset( $_POST['cat_id'] ) ? absint( $_POST['cat_id'] ) : 0;

    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => $posts_per_page,
        'paged'          => $page,
        'post_status'    => 'publish',
    );

    // Handle category filter (from category filters)
    if ( ! empty( $category ) && $category !== 'all' ) {
        $args['cat'] = absint( $category );
    }
    
    // Handle archive category
    if ( $cat_id > 0 ) {
        $args['cat'] = $cat_id;
    }
    
    // Handle archive tag
    if ( $tag_id > 0 ) {
        $args['tag_id'] = $tag_id;
    }
    
    // Handle search query
    if ( ! empty( $search_query ) ) {
        $args['s'] = $search_query;
    }

    $query = new WP_Query( $args );

    ob_start();

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            get_template_part( 'template-parts/news-card' );
        }
        wp_reset_postdata();
    }

    $html = ob_get_clean();

    wp_send_json_success( array(
        'html' => $html,
        'has_more' => $query->max_num_pages > $page,
        'next_page' => $page + 1,
    ) );
}
add_action( 'wp_ajax_load_more_posts', 'chrysoberyl_load_more_posts' );
add_action( 'wp_ajax_nopriv_load_more_posts', 'chrysoberyl_load_more_posts' );

/**
 * Filter posts by category via AJAX
 */
function chrysoberyl_filter_posts() {
    check_ajax_referer( 'chrysoberyl-nonce', 'nonce' );

    if ( ! chrysoberyl_check_rate_limit( 'filter_posts', 60 ) ) {
        wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'gawao' ) ), 429 );
    }

    $category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'all';
    $posts_per_page = isset( $_POST['posts_per_page'] ) ? absint( $_POST['posts_per_page'] ) : absint( get_option( 'posts_per_page', 10 ) );
    $posts_per_page = min( max( 1, $posts_per_page ), 24 );

    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => $posts_per_page,
        'post_status'    => 'publish',
    );

    if ( ! empty( $category ) && $category !== 'all' ) {
        $args['cat'] = absint( $category );
    }

    $query = new WP_Query( $args );

    ob_start();

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            get_template_part( 'template-parts/news-card' );
        }
        wp_reset_postdata();
    } else {
        get_template_part( 'template-parts/content', 'none' );
    }

    $html = ob_get_clean();

    wp_send_json_success( array(
        'html' => $html,
        'found_posts' => $query->found_posts,
        'max_pages' => $query->max_num_pages,
    ) );
}
add_action( 'wp_ajax_filter_posts', 'chrysoberyl_filter_posts' );
add_action( 'wp_ajax_nopriv_filter_posts', 'chrysoberyl_filter_posts' );

/**
 * Search suggestions via AJAX
 */
function chrysoberyl_search_suggestions() {
    check_ajax_referer( 'chrysoberyl-nonce', 'nonce' );
    
    // Rate limiting
    if ( ! chrysoberyl_check_rate_limit( 'search_suggestions', 30 ) ) {
        wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'gawao' ) ) );
    }

    // Get search settings
    $search_enabled = get_option( 'chrysoberyl_search_enabled', '1' );
    $search_suggestions_enabled = get_option( 'chrysoberyl_search_suggestions_enabled', '1' );
    $search_min_length = get_option( 'chrysoberyl_search_min_length', 2 );
    $search_suggestions_count = get_option( 'chrysoberyl_search_suggestions_count', 5 );
    $search_post_types = get_option( 'chrysoberyl_search_post_types', array( 'post' ) );
    $search_fields = get_option( 'chrysoberyl_search_fields', array( 'title', 'content' ) );
    $search_suggestions_display = get_option( 'chrysoberyl_search_suggestions_display', array( 'image', 'excerpt' ) );
    $search_exclude_categories = get_option( 'chrysoberyl_search_exclude_categories', array() );

    if ( $search_enabled !== '1' || $search_suggestions_enabled !== '1' ) {
        wp_send_json_success( array( 'suggestions' => array() ) );
    }

    $search_term = isset( $_POST['search'] ) ? chrysoberyl_sanitize_search_query( $_POST['search'] ) : '';

    if ( strlen( $search_term ) < $search_min_length ) {
        wp_send_json_success( array( 'suggestions' => array() ) );
    }

    // Build search query (scoped to active Polylang language)
    $args = array(
        'post_type'      => $search_post_types,
        'posts_per_page' => $search_suggestions_count,
        's'              => $search_term,
        'post_status'    => 'publish',
    );
    $req_lang = isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( $_POST['lang'] ) ) : '';
    if ( '' === $req_lang && function_exists( 'pll_current_language' ) ) {
        $req_lang = (string) pll_current_language( 'slug' );
    }
    if ( '' !== $req_lang && function_exists( 'pll_languages_list' ) ) {
        $valid_langs = (array) pll_languages_list( array( 'fields' => 'slug' ) );
        if ( in_array( $req_lang, $valid_langs, true ) ) {
            $args['lang'] = $req_lang;
        }
    }

    // Exclude categories
    if ( ! empty( $search_exclude_categories ) ) {
        $args['category__not_in'] = $search_exclude_categories;
    }

    $query = new WP_Query( $args );

    $suggestions = array();

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $suggestion = array(
                'title' => html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
                'url'   => chrysoberyl_fix_url( get_permalink() ),
                'type'  => get_post_type(),
            );

            // Add optional fields based on settings
            if ( in_array( 'image', $search_suggestions_display ) && has_post_thumbnail() ) {
                $suggestion['image'] = get_the_post_thumbnail_url( get_the_ID(), 'thumbnail' );
            }

            if ( in_array( 'excerpt', $search_suggestions_display ) ) {
                $suggestion['excerpt'] = html_entity_decode( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 15, '...' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            }

            if ( in_array( 'date', $search_suggestions_display ) ) {
                $suggestion['date'] = human_time_diff( get_the_time( 'U' ), current_time( 'timestamp' ) ) . ' ' . __( 'ago', 'gawao' );
            }

            if ( in_array( 'category', $search_suggestions_display ) ) {
                $categories = get_the_category();
                if ( ! empty( $categories ) ) {
                    $suggestion['category'] = html_entity_decode( wp_strip_all_tags( $categories[0]->name ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                    $suggestion['category_color'] = get_term_meta( $categories[0]->term_id, 'category_color', true ) ?: '#3B82F6';
                }
            }

            $suggestions[] = $suggestion;
        }
        wp_reset_postdata();
    }

    wp_send_json_success( array( 'suggestions' => $suggestions ) );
}
add_action( 'wp_ajax_search_suggestions', 'chrysoberyl_search_suggestions' );
add_action( 'wp_ajax_nopriv_search_suggestions', 'chrysoberyl_search_suggestions' );

/**
 * Increment post views via AJAX
 */
function chrysoberyl_increment_views() {
    check_ajax_referer( 'chrysoberyl-nonce', 'nonce' );

    if ( ! chrysoberyl_check_rate_limit( 'increment_views', 20 ) ) {
        wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'gawao' ) ), 429 );
    }

    $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

    if ( ! $post_id || 'publish' !== get_post_status( $post_id ) || 'post' !== get_post_type( $post_id ) ) {
        wp_send_json_error( array( 'message' => __( 'Invalid post ID', 'gawao' ) ), 400 );
    }

    chrysoberyl_increment_post_views( $post_id );
    $views = chrysoberyl_get_post_views( $post_id );

    wp_send_json_success( array( 'views' => $views ) );
}
add_action( 'wp_ajax_increment_views', 'chrysoberyl_increment_views' );
add_action( 'wp_ajax_nopriv_increment_views', 'chrysoberyl_increment_views' );

/**
 * AJAX login (modal) — stay on current page after login
 */
function chrysoberyl_ajax_login() {
    check_ajax_referer( 'chrysoberyl_ajax_login', 'chrysoberyl_login_nonce' );

    if ( ! chrysoberyl_check_rate_limit( 'ajax_login', 10 ) ) {
        wp_send_json_error( array( 'message' => __( 'Too many login attempts. Please wait a minute and try again.', 'gawao' ) ), 429 );
    }

    $log = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
    $pwd = isset( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $remember = ! empty( $_POST['remember'] );
    $redirect_to = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';

    if ( empty( $log ) || empty( $pwd ) ) {
        wp_send_json_error( array( 'message' => __( 'Please enter username and password.', 'gawao' ) ) );
    }

    // Allow only validated same-host redirect
    $fallback_url = home_url( '/' );
    $redirect_to  = $redirect_to ? wp_validate_redirect( $redirect_to, $fallback_url ) : $fallback_url;

    $credentials = array(
        'user_login'    => $log,
        'user_password' => $pwd,
        'remember'      => $remember,
    );
    $user = wp_signon( $credentials, is_ssl() );

    if ( is_wp_error( $user ) ) {
        // Generic error message to prevent username enumeration
        wp_send_json_error( array( 'message' => __( 'Invalid username or password.', 'gawao' ) ) );
    }

    wp_send_json_success( array( 'redirect' => $redirect_to ) );
}
add_action( 'wp_ajax_nopriv_chrysoberyl_ajax_login', 'chrysoberyl_ajax_login' );

