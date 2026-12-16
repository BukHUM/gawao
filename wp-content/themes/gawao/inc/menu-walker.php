<?php
/**
 * Custom Navigation Walker for Chrysoberyl Theme
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Custom Walker Class for Navigation Menu
 */
class chrysoberyl_Walker_Nav_Menu extends Walker_Nav_Menu {

    /**
     * Start the element output.
     *
     * @param string $output Passed by reference. Used to append additional content.
     * @param object $item   Menu item data object.
     * @param int    $depth  Depth of menu item. Used for padding.
     * @param array  $args   An array of arguments. @see wp_nav_menu()
     * @param int    $id     Current item ID.
     */
    function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
        $indent = ( $depth ) ? str_repeat( "\t", $depth ) : '';

        $classes = empty( $item->classes ) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;

        /**
         * Filter the CSS class(es) applied to a menu item's list item element.
         */
        $class_names = join( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args ) );
        $class_names = $class_names ? ' class="' . esc_attr( $class_names ) . '"' : '';

        /**
         * Filter the ID applied to a menu item's list item element.
         */
        $id = apply_filters( 'nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args );
        $id = $id ? ' id="' . esc_attr( $id ) . '"' : '';

        $output .= $indent . '<li' . $id . $class_names .'>';

        $attributes  = ! empty( $item->attr_title ) ? ' title="'  . esc_attr( $item->attr_title ) .'"' : '';
        $attributes .= ! empty( $item->target )     ? ' target="' . esc_attr( $item->target     ) .'"' : '';
        $attributes .= ! empty( $item->xfn )        ? ' rel="'    . esc_attr( $item->xfn        ) .'"' : '';
        $attributes .= ! empty( $item->url )         ? ' href="'   . esc_attr( $item->url        ) .'"' : '';

        // Get menu item icon
        $icon = function_exists( 'chrysoberyl_get_menu_item_icon' ) ? chrysoberyl_get_menu_item_icon( $item->ID ) : '';
        $icon_html = $icon ? '<i class="' . esc_attr( $icon ) . ' mr-1"></i>' : '';

        // Check if current menu item is active (including ancestor check for subcategories)
        $is_current = in_array( 'current-menu-item', $classes ) 
                     || in_array( 'current_page_item', $classes )
                     || in_array( 'current-menu-ancestor', $classes )
                     || in_array( 'current-menu-parent', $classes );
        
        // Only one category nav item active: single post or category archive (no underline on all)
        static $category_match_used = false;
        if ( ! is_single() && ! is_category() ) {
            $category_match_used = false;
        }
        $is_category_link = strpos( $item->url, '/category/' ) !== false;
        if ( is_category() && $is_current && $is_category_link ) {
            // On category page: highlight only the exact category, not parent (e.g. คริปโต not ไอที)
            if ( in_array( 'current-menu-ancestor', $classes ) && ! in_array( 'current-menu-item', $classes ) ) {
                $is_current = false;
            } elseif ( $category_match_used ) {
                $is_current = false;
            } else {
                $category_match_used = true;
            }
        } elseif ( is_single() && $is_current && $is_category_link ) {
            if ( $category_match_used ) {
                $is_current = false;
            } else {
                $category_match_used = true;
            }
        }
        
        // Also check for category/subcategory relationship (when not already set by WordPress)
        if ( ! $is_current && ( is_single() || is_category() ) ) {
            $menu_url = $item->url;
            
            if ( strpos( $menu_url, '/category/' ) !== false ) {
                $url_parts = parse_url( $menu_url );
                if ( isset( $url_parts['path'] ) ) {
                    $path_parts = explode( '/category/', $url_parts['path'] );
                    if ( isset( $path_parts[1] ) ) {
                        $category_slug = trim( $path_parts[1], '/' );
                        $category_slug = explode( '/', $category_slug );
                        $category_slug = $category_slug[0];
                        
                        $menu_category = get_category_by_slug( $category_slug );
                        
                        if ( $menu_category ) {
                            $menu_category_id = $menu_category->term_id;
                            
                            if ( is_single() ) {
                                if ( $category_match_used ) {
                                    $is_current = false;
                                } else {
                                    $post_categories = get_the_category();
                                    foreach ( $post_categories as $post_category ) {
                                        if ( $post_category->term_id == $menu_category_id ) {
                                            $is_current = true;
                                            $category_match_used = true;
                                            break;
                                        }
                                        $category_ancestors = get_ancestors( $post_category->term_id, 'category' );
                                        if ( in_array( $menu_category_id, $category_ancestors ) ) {
                                            $is_current = true;
                                            $category_match_used = true;
                                            break;
                                        }
                                    }
                                }
                            } elseif ( is_category() ) {
                                if ( $category_match_used ) {
                                    $is_current = false;
                                } else {
                                    $current_category = get_queried_object();
                                    $post_categories = array( $current_category );
                                    foreach ( $post_categories as $post_category ) {
                                        if ( $post_category->term_id == $menu_category_id ) {
                                            $is_current = true;
                                            $category_match_used = true;
                                            break;
                                        }
                                        $category_ancestors = get_ancestors( $post_category->term_id, 'category' );
                                        if ( in_array( $menu_category_id, $category_ancestors ) ) {
                                            $is_current = true;
                                            $category_match_used = true;
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        
        // Detect Home / หน้าแรก active state reliably on front page across all Polylang languages
        if ( ! $is_current && 0 === (int) $depth && ( is_front_page() || is_home() ) && ! is_search() ) {
            $norm_item = trim( (string) wp_parse_url( (string) $item->url, PHP_URL_PATH ), '/' );
            $norm_home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
            $norm_pll  = function_exists( 'pll_home_url' ) ? trim( (string) wp_parse_url( pll_home_url(), PHP_URL_PATH ), '/' ) : $norm_home;
            $item_host = strtolower( (string) wp_parse_url( (string) $item->url, PHP_URL_HOST ) );
            $site_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
            if ( ( '' === $item_host || $item_host === $site_host ) && ( $norm_item === $norm_pll || $norm_item === $norm_home ) ) {
                $is_current = true;
            }
        }

        // Detect highlighted top-level menu item:
        // 1) Flexible CSS class trigger in Appearance -> Menus: nav-highlight / menu-highlight / menu-cta
        // 2) Auto-detect Free Tools / แจกฟรี across all 6 languages (can be disabled per item with nav-no-highlight)
        $is_freebies_item = false;
        $is_highlighted   = false;
        if ( 0 === (int) $depth && ! in_array( 'nav-no-highlight', $classes, true ) ) {
            $has_highlight_class = in_array( 'nav-highlight', $classes, true )
                || in_array( 'menu-highlight', $classes, true )
                || in_array( 'menu-cta', $classes, true );
            $freebie_cat_ids = array( 17017, 17019, 17021, 17023, 17025, 17027 );
            $item_url_lc     = strtolower( (string) $item->url );
            if ( in_array( (int) $item->object_id, $freebie_cat_ids, true )
                || preg_match( '#/(free-tools|free-tools-th|mien-phi|kostenlos|gratuit|zh-free-tools)(/|$)#', $item_url_lc ) ) {
                $is_freebies_item = true;
            }
            $is_highlighted = $has_highlight_class || $is_freebies_item;
        }
        if ( ( $is_freebies_item || in_array( 'nav-icon-gift', $classes, true ) ) && '' === $icon_html ) {
            $icon_html = '<svg class="gawao-nav-pill-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>';
        }

        // Mockup: crisp editorial nav typography + active state + highlighted pill support
        $link_classes = $is_current
            ? 'gawao-nav-link is-active text-[15px] font-semibold text-google-blue inline-flex items-center'
            : 'gawao-nav-link text-[15px] font-semibold text-google-gray-500 hover:text-google-blue transition-colors inline-flex items-center';
        if ( $is_highlighted ) {
            $link_classes .= ' gawao-nav-freebies-pill';
        }

        $text_span_classes = 'nav-link-text';
        
        // Add custom classes for styling
        $item_output = isset( $args->before ) ? $args->before : '';
        $item_output .= '<a' . $attributes . ' class="' . esc_attr( $link_classes ) . '">';
        $item_output .= $icon_html;
        $item_output .= '<span class="' . esc_attr( $text_span_classes ) . '">';
        $item_output .= ( isset( $args->link_before ) ? $args->link_before : '' ) . apply_filters( 'the_title', $item->title, $item->ID ) . ( isset( $args->link_after ) ? $args->link_after : '' );
        $item_output .= '</span>';
        $item_output .= '</a>';
        $item_output .= isset( $args->after ) ? $args->after : '';

        $output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $item, $depth, $args );
    }

    /**
     * Start sub-menu (dropdown) output.
     */
    function start_lvl( &$output, $depth = 0, $args = null ) {
        if ( isset( $args->item_spacing ) && 'discard' === $args->item_spacing ) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $indent = str_repeat( $t, $depth );
        $output .= "{$n}{$indent}<ul class=\"sub-menu chrysoberyl-nav-dropdown\">{$n}";
    }

    /**
     * End sub-menu output.
     */
    function end_lvl( &$output, $depth = 0, $args = null ) {
        if ( isset( $args->item_spacing ) && 'discard' === $args->item_spacing ) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $indent = str_repeat( $t, $depth );
        $output .= "{$indent}</ul>{$n}";
    }

    /**
     * End the element output.
     */
    function end_el( &$output, $item, $depth = 0, $args = null ) {
        $output .= "</li>\n";
    }
}

/**
 * Mobile Menu Walker
 */
class chrysoberyl_Walker_Nav_Menu_Mobile extends Walker_Nav_Menu {

    /**
     * Start the element output.
     */
    function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
        $indent = ( $depth ) ? str_repeat( "\t", $depth ) : '';

        $classes = empty( $item->classes ) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;

        $class_names = join( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args ) );
        $class_names = $class_names ? ' class="' . esc_attr( $class_names ) . '"' : '';

        $id = apply_filters( 'nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args );
        $id = $id ? ' id="' . esc_attr( $id ) . '"' : '';

        $output .= $indent . '<li' . $id . $class_names .'>';

        $attributes  = ! empty( $item->attr_title ) ? ' title="'  . esc_attr( $item->attr_title ) .'"' : '';
        $attributes .= ! empty( $item->target )     ? ' target="' . esc_attr( $item->target     ) .'"' : '';
        $attributes .= ! empty( $item->xfn )        ? ' rel="'    . esc_attr( $item->xfn        ) .'"' : '';
        $attributes .= ! empty( $item->url )         ? ' href="'   . esc_attr( $item->url        ) .'"' : '';

        // Get menu item icon
        $icon = function_exists( 'chrysoberyl_get_menu_item_icon' ) ? chrysoberyl_get_menu_item_icon( $item->ID ) : '';
        $icon_html = $icon ? '<i class="' . esc_attr( $icon ) . ' mr-2"></i>' : '';

        // Mockup: text-base font-medium text-google-gray-500 hover:text-google-blue
        $is_current = in_array( 'current-menu-item', $classes ) || in_array( 'current_page_item', $classes );
        $link_classes = $is_current
            ? 'block text-base font-medium text-google-blue'
            : 'block text-base font-medium text-google-gray-500 hover:text-google-blue';
        
        $item_output = isset( $args->before ) ? $args->before : '';
        $item_output .= '<a' . $attributes . ' class="' . esc_attr( $link_classes ) . '" role="menuitem">';
        $item_output .= $icon_html;
        $item_output .= ( isset( $args->link_before ) ? $args->link_before : '' ) . apply_filters( 'the_title', $item->title, $item->ID ) . ( isset( $args->link_after ) ? $args->link_after : '' );
        $item_output .= '</a>';
        $item_output .= isset( $args->after ) ? $args->after : '';

        $output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $item, $depth, $args );
    }

    /**
     * Start sub-menu (nested list) output.
     */
    function start_lvl( &$output, $depth = 0, $args = null ) {
        if ( isset( $args->item_spacing ) && 'discard' === $args->item_spacing ) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $indent = str_repeat( $t, $depth );
        $output .= "{$n}{$indent}<ul class=\"sub-menu chrysoberyl-nav-mobile-sub\">{$n}";
    }

    /**
     * End sub-menu output.
     */
    function end_lvl( &$output, $depth = 0, $args = null ) {
        if ( isset( $args->item_spacing ) && 'discard' === $args->item_spacing ) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $indent = str_repeat( $t, $depth );
        $output .= "{$indent}</ul>{$n}";
    }

    /**
     * End the element output.
     */
    function end_el( &$output, $item, $depth = 0, $args = null ) {
        $output .= "</li>\n";
    }
}
