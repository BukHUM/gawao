<?php
/**
 * Template part: Search overlay (centered Spotlight-style modal with live trending keywords)
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

$search_enabled = get_option( 'chrysoberyl_search_enabled', '1' );
if ( $search_enabled !== '1' ) {
    return;
}

$search_placeholder = function_exists( 'chrysoberyl_get_option_ml' )
	? chrysoberyl_get_option_ml( 'search_placeholder', __( 'พิมพ์คำค้นหา...', 'gawao' ) )
	: get_option( 'chrysoberyl_search_placeholder', __( 'พิมพ์คำค้นหา...', 'gawao' ) );
$search_suggestions_style = get_option( 'chrysoberyl_search_suggestions_style', 'modal' );

if ( $search_suggestions_style !== 'modal' && $search_suggestions_style !== 'fullpage' ) {
    return;
}

// Dynamic trending searches (real visitor searches + recency-weighted breaking tags per language)
$popular_searches = function_exists( 'chrysoberyl_get_trending_search_terms' )
    ? chrysoberyl_get_trending_search_terms( 6 )
    : array();
?>

<div id="chrysoberyl-search-modal" class="chrysoberyl-search-modal hidden fixed inset-0 z-[60]" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php esc_attr_e( 'Search', 'gawao' ); ?>">
    <div class="chrysoberyl-search-backdrop fixed inset-0"></div>

    <div class="chrysoberyl-search-modal-content relative">
        <div class="gawao-search-input-row">
            <form action="<?php echo esc_url( function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ) ); ?>" method="get" role="search" class="gawao-search-form">
                <svg class="gawao-search-icon" width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <input type="search" name="s"
                    class="chrysoberyl-search-input gawao-search-input"
                    placeholder="<?php echo esc_attr( $search_placeholder ); ?>"
                    autocomplete="off"
                    aria-label="<?php esc_attr_e( 'Search', 'gawao' ); ?>">
            </form>
            <kbd class="gawao-search-kbd" aria-hidden="true">ESC</kbd>
            <button type="button" class="chrysoberyl-search-close gawao-search-close-btn" aria-label="<?php esc_attr_e( 'Close search', 'gawao' ); ?>">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <?php if ( ! empty( $popular_searches ) ) : ?>
            <div class="gawao-search-trending">
                <p class="gawao-search-trending-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                        <polyline points="16 7 22 7 22 13"/>
                    </svg>
                    <?php esc_html_e( 'Popular Searches', 'gawao' ); ?>
                </p>
                <div class="gawao-search-trending-list">
                    <?php foreach ( $popular_searches as $term ) :
                        $term_label = is_array( $term ) ? (string) ( $term['label'] ?? '' ) : (string) $term;
                        if ( '' === $term_label ) {
                            continue;
                        }
                        $search_url = is_array( $term ) && ! empty( $term['url'] )
                            ? (string) $term['url']
                            : add_query_arg( 's', $term_label, function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ) );
                    ?>
                    <a href="<?php echo esc_url( $search_url ); ?>" class="gawao-search-trend-chip" rel="nofollow">
                        <?php echo esc_html( $term_label ); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="chrysoberyl-search-suggestions gawao-search-suggestions-box"></div>
    </div>
</div>
