<?php
/**
 * Polylang integration for Chrysoberyl theme
 *
 * Enables language switcher in navbar when Polylang is active.
 * Requires the free Polylang plugin: https://wordpress.org/plugins/polylang/
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check if Polylang is active and available.
 *
 * @return bool
 */
function chrysoberyl_polylang_active() {
    return function_exists( 'pll_the_languages' ) && function_exists( 'pll_current_language' );
}

/**
 * Return list of temporarily disabled Polylang language slugs (managed via Languages -> ปิดภาษาชั่วคราว).
 *
 * @return string[]
 */
function gawao_get_inactive_language_slugs() {
    $raw = get_option( 'gawao_pll_inactive_languages', array() );
    if ( ! is_array( $raw ) ) {
        return array();
    }
    $default_lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language( 'slug' ) : 'th';
    $out          = array();
    foreach ( $raw as $s ) {
        if ( is_string( $s ) && '' !== $s && $s !== $default_lang ) {
            $out[] = sanitize_key( $s );
        }
    }
    return array_values( array_unique( $out ) );
}

/**
 * Expose gawao_pll_inactive_languages in WP REST Settings (/wp/v2/settings) and
 * run a one-time seed marking newly staged ES/JA/KO languages as temporarily disabled.
 */
add_action( 'init', function() {
    register_setting(
        'general',
        'gawao_pll_inactive_languages',
        array(
            'type'              => 'array',
            'description'       => 'Polylang language slugs temporarily hidden from public frontend and sitemaps.',
            'default'           => array(),
            'sanitize_callback' => function( $val ) {
                if ( ! is_array( $val ) ) {
                    return array();
                }
                $default_lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language( 'slug' ) : 'th';
                return array_values( array_unique( array_diff( array_filter( array_map( 'sanitize_key', $val ) ), array( $default_lang ) ) ) );
            },
            'show_in_rest'      => array(
                'schema' => array(
                    'type'  => 'array',
                    'items' => array( 'type' => 'string' ),
                ),
            ),
        )
    );

    if ( ! get_option( 'gawao_pll_seeded_es_ja_ko_v131' ) && function_exists( 'pll_languages_list' ) ) {
        $all_slugs  = pll_languages_list( array( 'fields' => 'slug' ) );
        $to_disable = array_values( array_intersect( array( 'es', 'ja', 'ko' ), is_array( $all_slugs ) ? $all_slugs : array() ) );
        if ( ! empty( $to_disable ) ) {
            $cur    = gawao_get_inactive_language_slugs();
            $merged = array_values( array_unique( array_merge( $cur, $to_disable ) ) );
            update_option( 'gawao_pll_inactive_languages', $merged, true );
            update_option( 'gawao_pll_seeded_es_ja_ko_v131', '1', false );
        }
    }
}, 5 );

/**
 * Get configured language switcher behavior on untranslated singular posts.
 * 'smart'             => Keep navbar button; separate "This article in" vs "Other site editions (Home)".
 * 'hide_untranslated' => Hide navbar button on untranslated singular posts; show only real translations in modal.
 *
 * @return string
 */
function chrysoberyl_get_lang_switcher_mode() {
    $mode = (string) get_option( 'chrysoberyl_lang_switcher_mode', 'smart' );
    return ( 'hide_untranslated' === $mode ) ? 'hide_untranslated' : 'smart';
}

/**
 * Inspect Polylang languages for the current request, excluding empty (0-post) languages
 * and separating real translations of the current page from site-edition homepage links.
 *
 * @return array{
 *   all: array<int, array<string, mixed>>,
 *   current: array<string, mixed>|null,
 *   translated: array<int, array<string, mixed>>,
 *   other_translations: array<int, array<string, mixed>>,
 *   other_editions: array<int, array<string, mixed>>
 * }
 */
function chrysoberyl_get_polylang_context() {
    static $cache = null;
    if ( null !== $cache ) {
        return $cache;
    }

    $empty = array(
        'all'                => array(),
        'current'            => null,
        'translated'         => array(),
        'other_translations' => array(),
        'other_editions'     => array(),
    );

    if ( ! chrysoberyl_polylang_active() ) {
        $cache = $empty;
        return $cache;
    }

    $languages = pll_the_languages(
        array(
            'raw'        => 1,
            'hide_empty' => 1,
        )
    );
    if ( empty( $languages ) || ! is_array( $languages ) ) {
        $cache = $empty;
        return $cache;
    }

    $inactive_slugs     = gawao_get_inactive_language_slugs();
    $current_slug       = (string) pll_current_language();
    $all                = array();
    $current            = null;
    $translated         = array();
    $other_translations = array();
    $other_editions     = array();

    foreach ( $languages as $lang ) {
        if ( ! is_array( $lang ) || empty( $lang['slug'] ) ) {
            continue;
        }
        if ( in_array( $lang['slug'], $inactive_slugs, true ) ) {
            continue;
        }
        $is_current = ( $lang['slug'] === $current_slug ) || ! empty( $lang['current_lang'] );
        $no_trans   = ! empty( $lang['no_translation'] );
        $home_url   = function_exists( 'pll_home_url' ) ? (string) pll_home_url( $lang['slug'] ) : (string) $lang['url'];

        $lang['is_current'] = $is_current;
        $lang['home_url']   = $home_url;

        $all[] = $lang;
        if ( $is_current ) {
            $current      = $lang;
            $translated[] = $lang;
        } elseif ( ! $no_trans && ! empty( $lang['url'] ) ) {
            $translated[]         = $lang;
            $other_translations[] = $lang;
        } else {
            $other_editions[] = $lang;
        }
    }

    $cache = array(
        'all'                => $all,
        'current'            => $current,
        'translated'         => $translated,
        'other_translations' => $other_translations,
        'other_editions'     => $other_editions,
    );
    return $cache;
}

/**
 * Render crisp inline SVG country flag for a Polylang language slug (replaces blurry 16x11 raster PNGs).
 *
 * @param string $slug      Language slug (e.g. 'th', 'en', 'vi', 'zh', 'ja', 'ko', 'de', 'fr').
 * @param string $css_class Optional CSS class.
 * @return string Safe SVG HTML.
 */
function chrysoberyl_render_lang_flag_svg( $slug, $css_class = 'gawao-lang-svg-flag' ) {
    $code = strtolower( substr( preg_replace( '/[^a-zA-Z]/', '', (string) $slug ), 0, 2 ) );
    $cls  = esc_attr( $css_class );

    switch ( $code ) {
        case 'th':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#A51931"/><rect y="2.67" width="24" height="10.66" fill="#FFFFFF"/><rect y="5.33" width="24" height="5.34" fill="#2D2A4A"/></svg>';
        case 'vi':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#DA251D"/><polygon points="12,3.2 13.2,6.8 17,6.8 13.9,9 15.1,12.6 12,10.4 8.9,12.6 10.1,9 7,6.8 10.8,6.8" fill="#FFCD00"/></svg>';
        case 'en':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" fill="#012169"/><path d="M0,0 L24,16 M24,0 L0,16" stroke="#FFFFFF" stroke-width="3.2"/><path d="M0,0 L24,16 M24,0 L0,16" stroke="#C8102E" stroke-width="1.6"/><path d="M12,0 V16 M0,8 H24" stroke="#FFFFFF" stroke-width="5.2"/><path d="M12,0 V16 M0,8 H24" stroke="#C8102E" stroke-width="3"/></svg>';
        case 'zh':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#DE2910"/><polygon points="5.5,3 6.2,5.1 8.4,5.1 6.6,6.4 7.3,8.5 5.5,7.2 3.7,8.5 4.4,6.4 2.6,5.1 4.8,5.1" fill="#FFDE00"/></svg>';
        case 'ja':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#FFFFFF"/><circle cx="12" cy="8" r="4.4" fill="#BC002D"/></svg>';
        case 'ko':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#FFFFFF"/><circle cx="12" cy="8" r="4.2" fill="#CD2E3A"/><path d="M7.8,8 A4.2,4.2 0 0,0 16.2,8 A2.1,2.1 0 0,1 12,8 A2.1,2.1 0 0,0 7.8,8 Z" fill="#0047A0"/></svg>';
        case 'de':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#FFCE00"/><rect width="24" height="10.67" fill="#DD0000"/><rect width="24" height="5.33" fill="#000000"/></svg>';
        case 'fr':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#FFFFFF"/><rect width="8" height="16" fill="#0055A4"/><rect x="16" width="8" height="16" fill="#EF4135"/></svg>';
        case 'es':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#AA151B"/><rect y="4" width="24" height="8" fill="#F1BF00"/></svg>';
        case 'id':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#FFFFFF"/><rect width="24" height="8" fill="#CE1126"/></svg>';
        case 'ms':
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#CC0001"/><rect y="2.3" width="24" height="2.3" fill="#FFFFFF"/><rect y="6.9" width="24" height="2.3" fill="#FFFFFF"/><rect y="11.5" width="24" height="2.3" fill="#FFFFFF"/><rect width="12" height="8.5" fill="#010066"/><circle cx="5.5" cy="4.3" r="2.2" fill="#FFCC00"/><circle cx="6.4" cy="4.3" r="1.8" fill="#010066"/></svg>';
        default:
            return '<svg class="' . $cls . '" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2.5" fill="#E2E8F0"/><circle cx="12" cy="8" r="4.8" fill="none" stroke="#64748B" stroke-width="1.4"/><path d="M7.2,8 H16.8 M12,3.2 V12.8" stroke="#64748B" stroke-width="1.2"/></svg>';
    }
}

/**
 * Helper to render a single refined language card inside the Language Modal.
 *
 * @param array<string, mixed> $lang       Polylang language item.
 * @param bool                 $show_flags Whether to show flag.
 * @param bool                 $is_home_fb Whether this link goes to the language homepage instead of a translation.
 * @param string               $subtext    Optional secondary caption beneath the language name.
 * @return string
 */
function chrysoberyl_render_lang_modal_item( $lang, $show_flags = true, $is_home_fb = false, $subtext = '' ) {
    $is_current = ! empty( $lang['is_current'] );
    $url        = $is_home_fb ? (string) $lang['home_url'] : (string) $lang['url'];
    $name       = (string) $lang['name'];

    $row_class = 'gawao-lang-option';
    if ( $is_current ) {
        $row_class .= ' is-current';
    } elseif ( $is_home_fb ) {
        $row_class .= ' is-edition';
    }

    if ( '' === $subtext ) {
        if ( $is_current ) {
            $subtext = __( 'Current language', 'gawao' );
        } elseif ( $is_home_fb ) {
            $subtext = __( 'Go to homepage', 'gawao' );
        }
    }

    ob_start();
    ?>
    <li class="<?php echo $is_current ? 'chrysoberyl-lang-current' : ''; ?>">
        <a href="<?php echo esc_url( $url ); ?>"
           class="<?php echo esc_attr( $row_class ); ?>"
           hreflang="<?php echo esc_attr( $lang['slug'] ); ?>"
           <?php echo $is_current ? 'aria-current="true"' : ''; ?>>
            <?php if ( $show_flags ) : ?>
                <span class="gawao-lang-option-flag-wrap">
                    <?php echo chrysoberyl_render_lang_flag_svg( $lang['slug'], 'gawao-lang-svg-flag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            <?php endif; ?>
            <span class="gawao-lang-option-text">
                <span class="gawao-lang-option-name"><?php echo esc_html( $name ); ?></span>
                <?php if ( '' !== $subtext ) : ?>
                    <span class="gawao-lang-option-sub"><?php echo esc_html( $subtext ); ?></span>
                <?php endif; ?>
            </span>
            <span class="gawao-lang-option-trailing" aria-hidden="true">
                <?php if ( $is_current ) : ?>
                    <span class="gawao-lang-check-circle">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                <?php elseif ( $is_home_fb ) : ?>
                    <svg class="gawao-lang-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                <?php else : ?>
                    <svg class="gawao-lang-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                <?php endif; ?>
            </span>
        </a>
    </li>
    <?php
    return ob_get_clean();
}

/**
 * Get Polylang language switcher markup (smart context-aware list for modal).
 * Cleanly separates current language, real article translations, and other site editions — zero dead links.
 *
 * @param array $args Optional. 'show_flags' => bool.
 * @return string HTML markup.
 */
function chrysoberyl_polylang_switcher_list( $args = array() ) {
    if ( ! chrysoberyl_polylang_active() ) {
        return '';
    }

    $ctx = chrysoberyl_get_polylang_context();
    if ( empty( $ctx['all'] ) ) {
        return '';
    }

    $show_flags = isset( $args['show_flags'] ) ? (bool) $args['show_flags'] : true;
    $mode       = chrysoberyl_get_lang_switcher_mode();
    $singular   = is_singular();

    ob_start();

    if ( $singular ) :
        $has_translations = ! empty( $ctx['other_translations'] );
        $has_editions     = ! empty( $ctx['other_editions'] );

        if ( 'hide_untranslated' === $mode ) :
            ?>
            <p class="gawao-lang-section-title"><?php esc_html_e( 'Read this article in', 'gawao' ); ?></p>
            <ul class="chrysoberyl-lang-switcher-list" role="list">
                <?php
                foreach ( $ctx['translated'] as $lang ) {
                    $sub = ! empty( $lang['is_current'] ) ? __( 'Current language', 'gawao' ) : __( 'Translated article', 'gawao' );
                    echo chrysoberyl_render_lang_modal_item( $lang, $show_flags, false, $sub ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                ?>
            </ul>
            <?php
        elseif ( $has_translations ) :
            ?>
            <p class="gawao-lang-section-title"><?php esc_html_e( 'Read this article in', 'gawao' ); ?></p>
            <ul class="chrysoberyl-lang-switcher-list" role="list">
                <?php
                foreach ( $ctx['translated'] as $lang ) {
                    $sub = ! empty( $lang['is_current'] ) ? __( 'Current language', 'gawao' ) : __( 'Translated article', 'gawao' );
                    echo chrysoberyl_render_lang_modal_item( $lang, $show_flags, false, $sub ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                ?>
            </ul>
            <?php if ( $has_editions ) : ?>
                <div class="gawao-lang-divider"></div>
                <p class="gawao-lang-section-title"><?php esc_html_e( 'Switch site edition', 'gawao' ); ?></p>
                <ul class="chrysoberyl-lang-switcher-list" role="list">
                    <?php
                    foreach ( $ctx['other_editions'] as $lang ) {
                        echo chrysoberyl_render_lang_modal_item( $lang, $show_flags, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                </ul>
            <?php endif; ?>
            <?php
        else :
            // Smart mode + article exists ONLY in current language:
            // Show current language cleanly as active card with subtle "Only available in..." subtitle,
            // then ONLY the other languages under "Switch site edition" (no logical contradiction!).
            $cur_name = ! empty( $ctx['current']['name'] ) ? (string) $ctx['current']['name'] : strtoupper( (string) pll_current_language() );
            /* translators: %s: current language name */
            $only_sub = sprintf( __( 'This article is only available in %s.', 'gawao' ), $cur_name );
            ?>
            <?php if ( $ctx['current'] ) : ?>
                <ul class="chrysoberyl-lang-switcher-list" role="list">
                    <?php echo chrysoberyl_render_lang_modal_item( $ctx['current'], $show_flags, false, $only_sub ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </ul>
            <?php endif; ?>
            <?php if ( $has_editions ) : ?>
                <div class="gawao-lang-divider"></div>
                <p class="gawao-lang-section-title"><?php esc_html_e( 'Switch site edition', 'gawao' ); ?></p>
                <ul class="chrysoberyl-lang-switcher-list" role="list">
                    <?php
                    foreach ( $ctx['other_editions'] as $lang ) {
                        echo chrysoberyl_render_lang_modal_item( $lang, $show_flags, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                </ul>
            <?php endif; ?>
            <?php
        endif;
    else :
        ?>
        <ul class="chrysoberyl-lang-switcher-list" role="list">
            <?php
            foreach ( $ctx['all'] as $lang ) {
                $use_home = ! empty( $lang['no_translation'] ) && empty( $lang['is_current'] );
                $sub      = ! empty( $lang['is_current'] ) ? __( 'Current language', 'gawao' ) : ( $use_home ? __( 'Go to homepage', 'gawao' ) : '' );
                echo chrysoberyl_render_lang_modal_item( $lang, $show_flags, $use_home, $sub ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            ?>
        </ul>
        <?php
    endif;

    return ob_get_clean();
}

/**
 * Render inline translation pills on single articles when real translations exist in other languages.
 * Returns empty string if the article has no translations (zero clutter).
 *
 * @return string HTML markup.
 */
function chrysoberyl_render_post_translations_bar() {
    if ( ! is_singular() || ! chrysoberyl_polylang_active() ) {
        return '';
    }

    $ctx = chrysoberyl_get_polylang_context();
    if ( empty( $ctx['other_translations'] ) ) {
        return '';
    }

    ob_start();
    ?>
    <div class="gawao-post-translations" role="navigation" aria-label="<?php esc_attr_e( 'Also available in', 'gawao' ); ?>">
        <span class="gawao-post-translations-label">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="M2 12h20"/>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
            </svg>
            <?php esc_html_e( 'Also available in:', 'gawao' ); ?>
        </span>
        <div class="gawao-post-translations-list">
            <?php foreach ( $ctx['other_translations'] as $lang ) : ?>
                <a href="<?php echo esc_url( $lang['url'] ); ?>"
                   hreflang="<?php echo esc_attr( $lang['slug'] ); ?>"
                   class="gawao-post-translation-pill">
                    <?php echo chrysoberyl_render_lang_flag_svg( $lang['slug'], 'gawao-post-translation-flag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span><?php echo esc_html( $lang['name'] ); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Get compact language switcher for header bar (e.g. "TH | EN").
 *
 * @return string HTML or empty string.
 */
function chrysoberyl_polylang_switcher_compact() {
    if ( ! chrysoberyl_polylang_active() ) {
        return '';
    }

    $ctx = chrysoberyl_get_polylang_context();
    if ( count( $ctx['all'] ) < 2 ) {
        return '';
    }

    $mode   = chrysoberyl_get_lang_switcher_mode();
    $source = ( is_singular() && 'hide_untranslated' === $mode ) ? $ctx['translated'] : $ctx['all'];
    if ( count( $source ) < 2 ) {
        return '';
    }

    $items = array();
    foreach ( $source as $lang ) {
        $is_current   = ! empty( $lang['is_current'] );
        $url          = ( ! empty( $lang['no_translation'] ) && ! $is_current ) ? $lang['home_url'] : $lang['url'];
        $active_class = $is_current ? ' chrysoberyl-lang-active' : '';
        $items[]      = '<a href="' . esc_url( $url ) . '" class="chrysoberyl-lang-item px-2.5 py-1.5 rounded-md text-sm' . $active_class . '" hreflang="' . esc_attr( $lang['slug'] ) . '"' . ( $is_current ? ' aria-current="true"' : '' ) . '>' . esc_html( $lang['name'] ) . '</a>';
    }

    return '<div class="chrysoberyl-lang-switcher-compact flex items-center gap-0.5" role="navigation" aria-label="' . esc_attr__( 'Language switcher', 'gawao' ) . '">' . implode( '<span class="chrysoberyl-lang-sep text-gray-300 font-light" aria-hidden="true">|</span>', $items ) . '</div>';
}

/**
 * Enable language switcher in navbar when Polylang has 2+ active languages.
 * Automatically hides on untranslated singular posts if "Hide on Untranslated Posts" mode is selected.
 */
add_filter( 'chrysoberyl_show_language_switcher', function() {
    if ( ! chrysoberyl_polylang_active() ) {
        return false;
    }
    $ctx = chrysoberyl_get_polylang_context();
    if ( count( $ctx['all'] ) < 2 ) {
        return false;
    }
    if ( is_singular() && 'hide_untranslated' === chrysoberyl_get_lang_switcher_mode() && empty( $ctx['other_translations'] ) ) {
        return false;
    }
    return true;
}, 10, 0 );

/**
 * Add hreflang="x-default" automatically on multilingual pages for international SEO.
 * Prefers the English edition when available; falls back to the site's default language.
 *
 * @param array<string, string> $hreflangs Map of hreflang code => URL.
 * @return array<string, string>
 */
add_filter( 'pll_rel_hreflang_attributes', function( $hreflangs ) {
    if ( ! is_array( $hreflangs ) ) {
        return $hreflangs;
    }
    foreach ( gawao_get_inactive_language_slugs() as $inactive_slug ) {
        unset( $hreflangs[ $inactive_slug ] );
    }
    if ( count( $hreflangs ) < 2 || isset( $hreflangs['x-default'] ) ) {
        return $hreflangs;
    }

    if ( isset( $hreflangs['en'] ) && '' !== $hreflangs['en'] ) {
        $hreflangs['x-default'] = $hreflangs['en'];
    } else {
        $default_lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language( 'slug' ) : '';
        if ( '' !== $default_lang && isset( $hreflangs[ $default_lang ] ) ) {
            $hreflangs['x-default'] = $hreflangs[ $default_lang ];
        } else {
            $first = reset( $hreflangs );
            if ( is_string( $first ) && '' !== $first ) {
                $hreflangs['x-default'] = $first;
            }
        }
    }

    return $hreflangs;
}, 20 );

/**
 * Default country code (ISO 3166-1 alpha-2) to Polylang language slug mapping.
 * Used for geo-detection popup. Filter with 'chrysoberyl_geo_country_to_lang' to extend.
 *
 * @return array<string, string> Map of country code => pll slug.
 */
function chrysoberyl_geo_country_to_lang_default() {
    return array(
        'TH' => 'th',
        'US' => 'en',
        'GB' => 'en',
        'AU' => 'en',
        'CA' => 'en',
        'IN' => 'en',
        'JP' => 'ja',
        'KR' => 'ko',
        'CN' => 'zh',
        'TW' => 'zh',
        'HK' => 'zh',
        'DE' => 'de',
        'FR' => 'fr',
        'ES' => 'es',
        'IT' => 'it',
        'RU' => 'ru',
        'VI' => 'vi',
        'ID' => 'id',
        'MY' => 'ms',
        'PH' => 'tl',
        'SG' => 'en',
        'NL' => 'nl',
        'PL' => 'pl',
        'PT' => 'pt',
        'BR' => 'pt',
        'TR' => 'tr',
        'AR' => 'ar',
        'SA' => 'ar',
    );
}

/**
 * Get config for geo/language detection popup (for JS).
 * Only includes languages that exist in Polylang; country map is filtered to those slugs.
 *
 * @return array{enabled: bool, cookieName: string, cookieDays: int, languages: array, countryToLang: array, currentLang: string, strings: array}
 */
function chrysoberyl_geo_lang_config() {
    $enabled = chrysoberyl_polylang_active();
    $cookie_name = 'chrysoberyl_geo_choice';
    $cookie_days  = 365;

    $languages   = array();
    $current_slug = '';
    $country_to_lang = array();

    if ( $enabled && function_exists( 'pll_the_languages' ) ) {
        $inactive_slugs = gawao_get_inactive_language_slugs();
        $current_slug   = pll_current_language();
        $raw            = pll_the_languages( array( 'raw' => 1 ) );
        if ( is_array( $raw ) ) {
            foreach ( $raw as $lang ) {
                if ( ! empty( $lang['slug'] ) && in_array( $lang['slug'], $inactive_slugs, true ) ) {
                    continue;
                }
                $languages[ $lang['slug'] ] = array(
                    'slug' => $lang['slug'],
                    'name' => $lang['name'],
                    'url'  => $lang['no_translation'] ? '' : $lang['url'],
                    'flag' => ! empty( $lang['flag'] ) ? $lang['flag'] : '',
                );
            }
        }

        $default_map = chrysoberyl_geo_country_to_lang_default();
        $default_map = apply_filters( 'chrysoberyl_geo_country_to_lang', $default_map );
        foreach ( $default_map as $country => $slug ) {
            if ( isset( $languages[ $slug ] ) ) {
                $country_to_lang[ $country ] = $slug;
            }
        }
    }

    return array(
        'enabled'       => $enabled && count( $languages ) > 0,
        'cookieName'    => $cookie_name,
        'cookieDays'    => $cookie_days,
        'languages'     => $languages,
        'countryToLang' => $country_to_lang,
        'currentLang'   => $current_slug,
        'strings'       => array(
            'title'            => __( 'Choose your region or language', 'gawao' ),
            'detected'         => __( "We've detected you're in %s. Use %s?", 'gawao' ),
            'alreadyHere'      => __( "You're in %s. You're already viewing this site in %s.", 'gawao' ),
            'useThisLanguage'  => __( 'Use %s', 'gawao' ),
            'chooseOther'      => __( 'Choose another language', 'gawao' ),
            'dismiss'          => __( 'Stay on current', 'gawao' ),
        ),
    );
}

/**
 * Rewrite all attachment URLs to the default (main) language base when viewing a non-default language.
 * Fixes featured images, hero, Article Options, and any wp_get_attachment_image/url.
 * Uses untrailingslashit so replacement works whether home_url() has trailing slash or not.
 */
add_filter( 'wp_get_attachment_url', function( $url, $attachment_id ) {
    if ( empty( $url ) || ! chrysoberyl_polylang_active() || pll_current_language() === pll_default_language() ) {
        return $url;
    }
    $default_home = untrailingslashit( pll_home_url( pll_default_language() ) );
    $current_home = untrailingslashit( home_url() );
    if ( $default_home === $current_home ) {
        return $url;
    }
    return str_replace( $current_home, $default_home, $url );
}, 999, 2 ); // Priority 999: run after theme-helpers chrysoberyl_fix_image_url so we don't get rewritten back to /en/

/**
 * Rewrite image URLs inside post content (the_content) so images display on /en, /jp etc.
 * When editing in a non-default language, WordPress/Polylang can save img src (and srcset) with
 * the language subfolder (e.g. gawao.com/en/wp-content/uploads/...). Those URLs 404 because
 * the file lives at the default language base. We replace the current home with the default
 * home in img src and srcset. Uses untrailingslashit so replacement matches regardless of trailing slash.
 */
add_filter( 'the_content', function( $content ) {
    if ( empty( $content ) || ! chrysoberyl_polylang_active() || pll_current_language() === pll_default_language() ) {
        return $content;
    }
    $default_home = untrailingslashit( pll_home_url( pll_default_language() ) );
    $current_home = untrailingslashit( home_url() );
    if ( $default_home === $current_home ) {
        return $content;
    }
    $replace_url = function( $url ) use ( $current_home, $default_home ) {
        $url = trim( $url );
        if ( $url === '' ) {
            return $url;
        }
        if ( strpos( $url, $current_home ) === 0 ) {
            return $default_home . substr( $url, strlen( $current_home ) );
        }
        return $url;
    };
    return preg_replace_callback(
        '#<img([^>]*)>#i',
        function( $m ) use ( $replace_url, $current_home, $default_home ) {
            $tag = $m[0];
            $tag = preg_replace_callback( '#\ssrc=(["\'])([^"\']+)\1#i', function( $s ) use ( $replace_url ) {
                return ' src=' . $s[1] . $replace_url( $s[2] ) . $s[1];
            }, $tag );
            $tag = preg_replace_callback( '#\ssrcset=(["\'])([^"\']+)\1#i', function( $s ) use ( $replace_url ) {
                $parts = array_map( 'trim', explode( ',', $s[2] ) );
                $out   = array();
                foreach ( $parts as $part ) {
                    if ( preg_match( '#^(\S+)(\s+.*)?$#', $part, $u ) ) {
                        $out[] = $replace_url( $u[1] ) . ( isset( $u[2] ) ? $u[2] : '' );
                    } else {
                        $out[] = $part;
                    }
                }
                return ' srcset=' . $s[1] . implode( ', ', $out ) . $s[1];
            }, $tag );
            return $tag;
        },
        $content
    );
}, 999, 1 ); // Priority 999: run after theme-helpers chrysoberyl_filter_post_content so content img URLs use default-language base

/**
 * Localize geo/language config for front-end script.
 */
add_action( 'wp_enqueue_scripts', function() {
    if ( ! chrysoberyl_polylang_active() ) {
        return;
    }
    $config = chrysoberyl_geo_lang_config();
    if ( $config['enabled'] ) {
        wp_localize_script( 'chrysoberyl-main', 'chrysoberylGeo', $config );
    }
    // Non-default language: pass media base so JS can fix image URLs (works even when HTML is cached).
    if ( pll_current_language() !== pll_default_language() ) {
        $media_base   = untrailingslashit( pll_home_url( pll_default_language() ) );
        $current_base = untrailingslashit( home_url() );
        wp_localize_script( 'chrysoberyl-main', 'chrysoberylPllMedia', array(
            'mediaBase'   => $media_base,
            'currentBase' => $current_base,
        ) );
    }
}, 20 );

/**
 * Detect the Polylang language slug of a given site URL.
 *
 * @param string $url Target URL.
 * @return string Language slug or empty string if undetermined.
 */
function gawao_detect_url_language_slug( $url ) {
    if ( ! chrysoberyl_polylang_active() || empty( $url ) ) {
        return '';
    }

    $default_lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language( 'slug' ) : '';

    // 1. Check Polylang URL prefix/domain FIRST (avoids url_to_postid() slug collisions across languages)
    if ( function_exists( 'PLL' ) && isset( PLL()->links_model ) && method_exists( PLL()->links_model, 'get_language_from_url' ) ) {
        $url_lang = PLL()->links_model->get_language_from_url( $url );
        if ( is_string( $url_lang ) && '' !== $url_lang ) {
            return $url_lang;
        }
    }

    // 2. Match path prefix against non-default language home URLs (e.g. /en/, /vi/)
    $url_path = '/' . ltrim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
    if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_home_url' ) ) {
        foreach ( pll_languages_list( array( 'fields' => 'slug' ) ) as $slug ) {
            if ( $slug === $default_lang ) {
                continue;
            }
            $lang_path = '/' . trim( (string) wp_parse_url( pll_home_url( $slug ), PHP_URL_PATH ), '/' ) . '/';
            if ( '/' !== $lang_path && ( strpos( $url_path, $lang_path ) === 0 || rtrim( $url_path, '/' ) === rtrim( $lang_path, '/' ) ) ) {
                return $slug;
            }
        }
    }

    return $default_lang;
}

/**
 * Filter Rank Math [rank_math_html_sitemap] shortcode output so it only shows
 * posts, pages, and taxonomy links belonging to the active Polylang language.
 *
 * @param string $output Shortcode HTML output.
 * @param string $tag    Shortcode name.
 * @return string Filtered HTML output.
 */
function gawao_filter_rank_math_html_sitemap_by_lang( $output, $tag ) {
    if ( 'rank_math_html_sitemap' !== $tag || empty( $output ) || ! chrysoberyl_polylang_active() ) {
        return $output;
    }

    $current_lang = pll_current_language( 'slug' );
    if ( ! is_string( $current_lang ) || '' === $current_lang ) {
        return $output;
    }

    // Remove every <li> whose link belongs to a different language
    $filtered = preg_replace_callback(
        '/<li\b[^>]*>.*?<\/li>/is',
        function ( $matches ) use ( $current_lang ) {
            $li = $matches[0];
            if ( preg_match( '/<a\b[^>]*\bhref=(["\'])([^"\']+)\1/i', $li, $href_match ) ) {
                $url       = html_entity_decode( $href_match[2], ENT_QUOTES, 'UTF-8' );
                $item_lang = gawao_detect_url_language_slug( $url );
                if ( '' !== $item_lang && $item_lang !== $current_lang ) {
                    return '';
                }
            }
            return $li;
        },
        $output
    );

    if ( ! is_string( $filtered ) ) {
        return $output;
    }

    // Remove any sitemap section whose <ul> became empty after filtering
    $filtered = preg_replace(
        '/<div\b[^>]*class="[^"]*rank-math-html-sitemap__section[^"]*"[^>]*>(?:(?!<\/div>).)*?<ul\b[^>]*>\s*<\/ul>\s*<\/div>/is',
        '',
        $filtered
    );

    return is_string( $filtered ) ? $filtered : $output;
}
add_filter( 'do_shortcode_tag', 'gawao_filter_rank_math_html_sitemap_by_lang', 20, 2 );

/**
 * Exclude temporarily disabled Polylang languages (gawao_pll_inactive_languages)
 * from Rank Math XML Sitemaps (post-sitemap, page-sitemap, category-sitemap) so
 * Googlebot never discovers 404 URLs while a new language is being staged.
 *
 * @param array|false $url  Sitemap entry array with 'loc'.
 * @param string      $type Entry type ('post', 'term', 'user').
 * @param object      $obj  WP_Post or WP_Term object.
 * @return array|false
 */
function gawao_exclude_inactive_languages_from_rank_math_sitemap( $url, $type, $obj ) {
    if ( empty( $url ) || ! is_array( $url ) || empty( $url['loc'] ) ) {
        return $url;
    }
    $inactive = gawao_get_inactive_language_slugs();
    if ( empty( $inactive ) ) {
        return $url;
    }
    $obj_lang = '';
    if ( 'post' === $type && isset( $obj->ID ) && function_exists( 'pll_get_post_language' ) ) {
        $obj_lang = (string) pll_get_post_language( (int) $obj->ID, 'slug' );
    } elseif ( 'term' === $type && isset( $obj->term_id ) && function_exists( 'pll_get_term_language' ) ) {
        $obj_lang = (string) pll_get_term_language( (int) $obj->term_id, 'slug' );
    }
    if ( '' === $obj_lang ) {
        $obj_lang = gawao_detect_url_language_slug( (string) $url['loc'] );
    }
    if ( '' !== $obj_lang && in_array( $obj_lang, $inactive, true ) ) {
        return false;
    }
    return $url;
}
add_filter( 'rank_math/sitemap/entry', 'gawao_exclude_inactive_languages_from_rank_math_sitemap', 20, 3 );
