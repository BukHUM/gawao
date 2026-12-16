<?php
/**
 * Search Functions
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Modify search query based on settings
 *
 * @param WP_Query $query The WP_Query instance.
 */
function chrysoberyl_modify_search_query( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
        // Get search settings
        $search_enabled = get_option( 'chrysoberyl_search_enabled', '1' );
        if ( $search_enabled !== '1' ) {
            $query->set( 'post__in', array( 0 ) ); // Return no results
            return;
        }
        
        $search_post_types = get_option( 'chrysoberyl_search_post_types', array( 'post' ) );
        $search_exclude_categories = get_option( 'chrysoberyl_search_exclude_categories', array() );
        $search_results_sort = get_option( 'chrysoberyl_search_results_sort', 'relevance' );
        
        // Keep search results strictly in the active Polylang language
        if ( function_exists( 'pll_current_language' ) && ! $query->get( 'lang' ) ) {
            $cur_lang = (string) pll_current_language( 'slug' );
            if ( '' !== $cur_lang ) {
                $query->set( 'lang', $cur_lang );
            }
        }

        // Set post types
        if ( ! empty( $search_post_types ) ) {
            $query->set( 'post_type', $search_post_types );
        }
        
        // Exclude categories
        if ( ! empty( $search_exclude_categories ) ) {
            $query->set( 'category__not_in', $search_exclude_categories );
        }
        
        // Set sort order
        switch ( $search_results_sort ) {
            case 'date_desc':
                $query->set( 'orderby', 'date' );
                $query->set( 'order', 'DESC' );
                break;
            case 'date_asc':
                $query->set( 'orderby', 'date' );
                $query->set( 'order', 'ASC' );
                break;
            case 'title_asc':
                $query->set( 'orderby', 'title' );
                $query->set( 'order', 'ASC' );
                break;
            case 'title_desc':
                $query->set( 'orderby', 'title' );
                $query->set( 'order', 'DESC' );
                break;
            case 'relevance':
            default:
                // WordPress default relevance search
                $query->set( 'orderby', 'relevance' );
                break;
        }
    }
}
add_action( 'pre_get_posts', 'chrysoberyl_modify_search_query' );

/**
 * Record real visitor search queries (only when >= 1 article matches) to power live trending searches.
 * Rolling 14-day window, per-language, privacy-safe, autoload=false.
 */
function chrysoberyl_log_real_search_query() {
    if ( is_admin() || ! is_search() || is_paged() || ! have_posts() ) {
        return;
    }

    // Ignore obvious bots/crawlers
    $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    if ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|headless/i', $ua ) ) {
        return;
    }

    $raw = trim( (string) get_search_query( false ) );
    $raw = preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $raw ) );
    $len = function_exists( 'mb_strlen' ) ? mb_strlen( $raw, 'UTF-8' ) : strlen( $raw );
    if ( $len < 2 || $len > 40 || preg_match( '#https?://|[<>{}\[\];]#i', $raw ) ) {
        return;
    }

    $lang  = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'default';
    $lang  = '' !== $lang ? sanitize_key( $lang ) : 'default';
    $today = gmdate( 'Y-m-d' );
    $key   = function_exists( 'mb_strtolower' ) ? mb_strtolower( $raw, 'UTF-8' ) : strtolower( $raw );

    $log = get_option( 'gawao_trending_searches_log', array() );
    if ( ! is_array( $log ) ) {
        $log = array();
    }
    if ( ! isset( $log[ $lang ] ) || ! is_array( $log[ $lang ] ) ) {
        $log[ $lang ] = array();
    }

    // Prune entries older than 14 days
    $cutoff = gmdate( 'Y-m-d', time() - ( 14 * DAY_IN_SECONDS ) );
    foreach ( $log[ $lang ] as $k => $entry ) {
        if ( empty( $entry['last'] ) || $entry['last'] < $cutoff ) {
            unset( $log[ $lang ][ $k ] );
        }
    }

    if ( ! isset( $log[ $lang ][ $key ] ) ) {
        $log[ $lang ][ $key ] = array(
            'label' => $raw,
            'count' => 1,
            'last'  => $today,
        );
    } else {
        $log[ $lang ][ $key ]['count'] = min( 10000, (int) $log[ $lang ][ $key ]['count'] + 1 );
        $log[ $lang ][ $key ]['last']  = $today;
        $log[ $lang ][ $key ]['label'] = $raw;
    }

    // Keep top 50 terms per language so option stays tiny
    if ( count( $log[ $lang ] ) > 50 ) {
        uasort(
            $log[ $lang ],
            function ( $a, $b ) {
                return ( (int) ( $b['count'] ?? 0 ) ) <=> ( (int) ( $a['count'] ?? 0 ) );
            }
        );
        $log[ $lang ] = array_slice( $log[ $lang ], 0, 50, true );
    }

    update_option( 'gawao_trending_searches_log', $log, false );
}
add_action( 'wp', 'chrysoberyl_log_real_search_query' );

/**
 * Flush trending search term caches whenever a post is published or updated
 * so breaking-news keywords surface immediately.
 */
function chrysoberyl_flush_trending_search_cache( $post_id ) {
    if ( wp_is_post_revision( $post_id ) || 'post' !== get_post_type( $post_id ) ) {
        return;
    }
    $langs = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'slug' ) ) : array( 'default' );
    $langs[] = 'default';
    foreach ( array_unique( $langs ) as $lg ) {
        delete_transient( 'gawao_trend_terms_' . sanitize_key( $lg ) . '_6' );
        delete_transient( 'gawao_trend_terms_' . sanitize_key( $lg ) . '_5' );
    }
}
add_action( 'save_post_post', 'chrysoberyl_flush_trending_search_cache' );

/**
 * Compute dynamic, up-to-date trending search keywords for the active language.
 * Combines:
 *  1) Real visitor searches from the last 14 days (that returned real posts)
 *  2) Recency-weighted tags from the latest published posts (7d x3, 14d x2, 30d x1),
 *     deprioritizing generic umbrella category names so fresh specific topics rise first
 *  3) Clean fallback to top tags in the active language (never leaking other languages).
 *
 * @param int    $limit Max keywords to return.
 * @param string $lang  Optional Polylang language slug.
 * @return array<int, array{label: string, url: string, type: string}>
 */
function chrysoberyl_get_trending_search_terms( $limit = 6, $lang = '' ) {
    $limit = max( 1, min( 12, absint( $limit ) ) );
    if ( '' === $lang ) {
        $lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'default';
    }
    $lang      = '' !== $lang ? sanitize_key( $lang ) : 'default';
    $cache_key = 'gawao_trend_terms_' . $lang . '_' . $limit;
    $cached    = get_transient( $cache_key );
    if ( is_array( $cached ) && ! empty( $cached ) ) {
        return $cached;
    }

    $scores      = array(); // lower_key => array('label' => ..., 'score' => float, 'type' => 'search'|'tag')
    $lower_fn    = function ( $s ) {
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $s ), 'UTF-8' ) : strtolower( trim( (string) $s ) );
    };

    // Build set of generic category names so specific news topics outrank broad umbrellas
    $cat_names = array();
    $cats      = get_categories( array( 'hide_empty' => false ) );
    if ( is_array( $cats ) ) {
        foreach ( $cats as $c ) {
            $cat_names[ $lower_fn( $c->name ) ] = true;
        }
    }

    // 1. Live visitor searches (last 14 days)
    $log    = get_option( 'gawao_trending_searches_log', array() );
    $cutoff = gmdate( 'Y-m-d', time() - ( 14 * DAY_IN_SECONDS ) );
    if ( isset( $log[ $lang ] ) && is_array( $log[ $lang ] ) ) {
        foreach ( $log[ $lang ] as $k => $entry ) {
            if ( empty( $entry['label'] ) || empty( $entry['last'] ) || $entry['last'] < $cutoff ) {
                continue;
            }
            $cnt = (int) ( $entry['count'] ?? 0 );
            if ( $cnt < 2 ) {
                continue;
            }
            $days_old = max( 0, (int) floor( ( time() - strtotime( $entry['last'] ) ) / DAY_IN_SECONDS ) );
            $recency  = $days_old <= 3 ? 2.5 : ( $days_old <= 7 ? 1.8 : 1.0 );
            $scores[ $k ] = array(
                'label' => (string) $entry['label'],
                'score' => ( $cnt * 2.0 * $recency ),
                'type'  => 'search',
            );
        }
    }

    // 2. Recency-weighted tags from latest 35 published posts in this language
    $query_args = array(
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'posts_per_page'         => 35,
        'orderby'                => 'date',
        'order'                  => 'DESC',
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
    );
    if ( 'default' !== $lang && function_exists( 'pll_current_language' ) ) {
        $query_args['lang'] = $lang;
    }

    $recent_ids = get_posts( $query_args );
    $now        = time();
    if ( ! empty( $recent_ids ) ) {
        foreach ( $recent_ids as $pid ) {
            $post_ts  = (int) get_post_time( 'U', true, $pid );
            $age_days = max( 0, (int) floor( ( $now - $post_ts ) / DAY_IN_SECONDS ) );
            $weight   = $age_days <= 7 ? 3.5 : ( $age_days <= 14 ? 2.2 : ( $age_days <= 30 ? 1.4 : 0.7 ) );
            $tags     = get_the_tags( $pid );
            if ( ! is_array( $tags ) ) {
                continue;
            }
            foreach ( $tags as $tag ) {
                $k = $lower_fn( $tag->name );
                if ( '' === $k ) {
                    continue;
                }
                // Skip tags identical to broad category names (already in navbar) or overly long tags (> 26 chars)
                $tag_len = function_exists( 'mb_strlen' ) ? mb_strlen( $tag->name, 'UTF-8' ) : strlen( $tag->name );
                if ( isset( $cat_names[ $k ] ) || $tag_len > 26 ) {
                    continue;
                }
                $add = $weight;

                if ( ! isset( $scores[ $k ] ) ) {
                    $scores[ $k ] = array(
                        'label' => $tag->name,
                        'score' => $add,
                        'type'  => 'tag',
                    );
                } else {
                    $scores[ $k ]['score'] += $add;
                }
            }
        }
    }

    // Sort highest trending score first
    uasort(
        $scores,
        function ( $a, $b ) {
            if ( $b['score'] === $a['score'] ) {
                return 0;
            }
            return ( $b['score'] > $a['score'] ) ? 1 : -1;
        }
    );

    // Pick diverse trending topics (avoid 5 variations of the same word like "Excel", "สูตร Excel", "คีย์ลัด Excel")
    $results        = array();
    $picked_tokens  = array();
    $picked_labels  = array();
    $home_base      = ( 'default' !== $lang && function_exists( 'pll_home_url' ) ) ? pll_home_url( $lang ) : home_url( '/' );
    $is_near_dup    = function ( $label ) use ( $lower_fn, &$picked_labels, &$picked_tokens ) {
        $low = $lower_fn( $label );
        foreach ( $picked_labels as $pl ) {
            if ( $low === $pl || false !== strpos( $low, $pl ) || false !== strpos( $pl, $low ) ) {
                return true;
            }
        }
        if ( preg_match_all( '/[a-z0-9]{3,}|[\p{Thai}\p{L}]{4,}/u', $low, $tm ) ) {
            foreach ( $tm[0] as $tok ) {
                if ( isset( $picked_tokens[ $tok ] ) ) {
                    return true;
                }
            }
        }
        return false;
    };
    $remember_label = function ( $label ) use ( $lower_fn, &$picked_labels, &$picked_tokens ) {
        $low             = $lower_fn( $label );
        $picked_labels[] = $low;
        if ( preg_match_all( '/[a-z0-9]{3,}|[\p{Thai}\p{L}]{4,}/u', $low, $tm ) ) {
            foreach ( $tm[0] as $tok ) {
                $picked_tokens[ $tok ] = true;
            }
        }
    };

    foreach ( $scores as $item ) {
        if ( $is_near_dup( $item['label'] ) ) {
            continue;
        }
        $results[] = array(
            'label' => $item['label'],
            'url'   => add_query_arg( 's', $item['label'], $home_base ),
            'type'  => $item['type'],
        );
        $remember_label( $item['label'] );
        if ( count( $results ) >= $limit ) {
            break;
        }
    }

    // 3. Fallback to popular tags in current language if fewer than $limit found
    if ( count( $results ) < $limit ) {
        $existing = array();
        foreach ( $results as $r ) {
            $existing[ $lower_fn( $r['label'] ) ] = true;
        }
        $tag_args = array(
            'orderby' => 'count',
            'order'   => 'DESC',
            'number'  => $limit * 2,
        );
        if ( 'default' !== $lang && function_exists( 'pll_current_language' ) ) {
            $tag_args['lang'] = $lang;
        }
        $fallback_tags = get_tags( $tag_args );
        if ( is_array( $fallback_tags ) ) {
            foreach ( $fallback_tags as $ft ) {
                $k = $lower_fn( $ft->name );
                if ( isset( $existing[ $k ] ) ) {
                    continue;
                }
                $results[]      = array(
                    'label' => $ft->name,
                    'url'   => add_query_arg( 's', $ft->name, $home_base ),
                    'type'  => 'tag',
                );
                $existing[ $k ] = true;
                if ( count( $results ) >= $limit ) {
                    break;
                }
            }
        }
    }

    if ( empty( $results ) ) {
        foreach ( array( 'AI', 'ChatGPT', 'Gemini', 'Windows', 'iPhone' ) as $fb ) {
            $results[] = array(
                'label' => $fb,
                'url'   => add_query_arg( 's', $fb, $home_base ),
                'type'  => 'fallback',
            );
        }
    }

    $results = apply_filters( 'chrysoberyl_popular_searches', $results );
    set_transient( $cache_key, $results, HOUR_IN_SECONDS );

    return $results;
}
