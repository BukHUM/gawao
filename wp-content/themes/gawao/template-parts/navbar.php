<?php
/**
 * Template part for displaying header & navbar (mockup: components/header.html)
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

$search_enabled = get_option( 'chrysoberyl_search_enabled', '1' );
$search_suggestions_style = get_option( 'chrysoberyl_search_suggestions_style', 'modal' );
$show_language = apply_filters( 'chrysoberyl_show_language_switcher', false );
?>

<header class="fixed w-full top-0 z-50 bg-google-gray-50 transition-shadow duration-300" id="main-header" role="banner">
    <div class="border-b border-gray-200">
        <div class="container mx-auto px-4 md:px-6 lg:px-8 h-16 flex items-center justify-between max-w-[1248px]">
            <!-- Logo Area -->
            <div class="flex items-center gap-6">
                <?php
                $theme_logo_id = function_exists( 'chrysoberyl_get_option_ml' ) ? chrysoberyl_get_option_ml( 'logo', '' ) : get_option( 'chrysoberyl_logo', '' );
                $theme_logo_src = $theme_logo_id ? wp_get_attachment_image_src( $theme_logo_id, 'medium' ) : false;
                if ( ! $theme_logo_src && has_custom_logo() ) {
                    $theme_logo_id = get_theme_mod( 'custom_logo' );
                    $theme_logo_src = $theme_logo_id ? wp_get_attachment_image_src( $theme_logo_id, 'medium' ) : false;
                }
                $theme_logo_url = $theme_logo_src ? $theme_logo_src[0] : '';
                $theme_logo_w   = $theme_logo_src && ! empty( $theme_logo_src[1] ) ? (int) $theme_logo_src[1] : 160;
                $theme_logo_h   = $theme_logo_src && ! empty( $theme_logo_src[2] ) ? (int) $theme_logo_src[2] : 32;
                $show_site_name = get_option( 'chrysoberyl_show_site_name', '1' );
                $site_name_style = get_option( 'chrysoberyl_site_name_style', 'gray' );
                $use_google_colors = ( $site_name_style === 'google_colors' );
                ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-2 group" aria-label="<?php bloginfo( 'name' ); ?>">
                    <?php if ( $theme_logo_url ) : ?>
                        <img src="<?php echo esc_url( $theme_logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="<?php echo esc_attr( $theme_logo_w ); ?>" height="<?php echo esc_attr( $theme_logo_h ); ?>" class="h-8 w-auto" />
                    <?php else : ?>
                        <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-google-blue text-white font-bold text-sm"><?php echo esc_html( substr( get_bloginfo( 'name' ), 0, 1 ) ); ?></span>
                    <?php endif; ?>
                    <?php if ( $show_site_name === '1' ) : ?>
                        <?php if ( $use_google_colors ) : ?>
                            <span class="text-xl font-normal relative top-[1px] chrysoberyl-site-name-google-colors"><?php echo chrysoberyl_get_site_name_google_colors(); ?></span>
                        <?php else : ?>
                            <span class="text-xl text-google-gray-500 font-normal relative top-[1px]"><?php bloginfo( 'name' ); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Navigation (Desktop) -->
            <nav class="hidden md:flex items-center gap-6 lg:gap-8" aria-label="<?php esc_attr_e( 'Main navigation', 'gawao' ); ?>">
                <?php
                wp_nav_menu( array(
                    'theme_location'  => 'primary',
                    'menu_class'      => 'flex items-center gap-6 lg:gap-8 chrysoberyl-nav-desktop',
                    'container'       => false,
                    'fallback_cb'     => false,
                    'walker'          => new chrysoberyl_Walker_Nav_Menu(),
                    'depth'           => 2,
                ) );
                ?>
            </nav>

            <!-- Icons: Dark Mode, Language, Search, Mobile menu -->
            <div class="flex items-center gap-2">
                <?php if ( get_option( 'chrysoberyl_dark_mode_enabled', '1' ) === '1' ) : ?>
                <button type="button" id="chrysoberyl-theme-toggle"
                    class="chrysoberyl-theme-toggle p-2 text-google-gray-500 hover:bg-google-gray-100 rounded-full transition-colors"
                    aria-label="<?php esc_attr_e( 'Toggle dark mode', 'gawao' ); ?>"
                    title="<?php esc_attr_e( 'Toggle dark mode', 'gawao' ); ?>"
                    aria-pressed="false">
                    <svg class="chrysoberyl-icon-moon w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg class="chrysoberyl-icon-sun w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="5" />
                        <path stroke-linecap="round" d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" />
                    </svg>
                </button>
                <?php endif; ?>
                <?php if ( $show_language ) : ?>
                <?php
                $cur_lang_slug = strtolower( substr( (string) get_locale(), 0, 2 ) );
                if ( function_exists( 'pll_current_language' ) ) {
                    $pll_cur = (string) pll_current_language( 'slug' );
                    if ( '' !== $pll_cur ) {
                        $cur_lang_slug = strtolower( $pll_cur );
                    }
                }
                $cur_lang_code = strtoupper( $cur_lang_slug );
                ?>
                <button type="button" onclick="typeof toggleLanguageModal === 'function' && toggleLanguageModal();"
                    class="chrysoberyl-lang-globe-btn"
                    aria-label="<?php esc_attr_e( 'Change language or region', 'gawao' ); ?>"
                    title="<?php esc_attr_e( 'Change language or region', 'gawao' ); ?>"
                    aria-haspopup="dialog"
                    aria-expanded="false">
                    <?php
                    if ( function_exists( 'chrysoberyl_render_lang_flag_svg' ) ) {
                        echo chrysoberyl_render_lang_flag_svg( $cur_lang_slug, 'chrysoberyl-lang-btn-flag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                    <span class="chrysoberyl-lang-btn-code"><?php echo esc_html( $cur_lang_code ); ?></span>
                    <svg class="chrysoberyl-lang-globe-icon" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm6.93 6h-2.95a15.65 15.65 0 0 0-1.38-3.56c1.84.63 3.37 1.91 4.33 3.56zM12 4.04c.83 1.2 1.48 2.53 1.91 3.96h-3.82c.43-1.43 1.08-2.76 1.91-3.96zM4.26 14C4.1 13.36 4 12.69 4 12s.1-1.36.26-2h3.38c-.08.66-.14 1.32-.14 2 0 .68.06 1.34.14 2H4.26zm.82 2h2.95c.32 1.25.78 2.45 1.38 3.56-1.84-.63-3.37-1.9-4.33-3.56zm2.95-8H5.08c.96-1.66 2.49-2.93 4.33-3.56C8.81 5.55 8.35 6.75 8.03 8zM12 19.96c-.83-1.2-1.48-2.53-1.91-3.96h3.82c-.43 1.43-1.08 2.76-1.91 3.96zM14.34 14H9.66c-.09-.66-.16-1.32-.16-2 0-.68.07-1.35.16-2h4.68c.09.65.16 1.32.16 2 0 .68-.07 1.34-.16 2zm.25 5.56c.6-1.11 1.06-2.31 1.38-3.56h2.95c-.96 1.65-2.49 2.93-4.33 3.56zM16.36 14c.08-.66.14-1.32.14-2 0-.68-.06-1.34-.14-2h3.38c.16.64.26 1.31.26 2s-.1 1.36-.26 2h-3.38z" />
                    </svg>
                </button>
                <?php endif; ?>

                <?php if ( $search_enabled === '1' && ( $search_suggestions_style === 'modal' || $search_suggestions_style === 'fullpage' ) ) : ?>
                <button type="button" class="chrysoberyl-search-toggle p-2 text-google-gray-500 hover:bg-google-gray-100 rounded-full transition-colors"
                    aria-label="<?php esc_attr_e( 'Search', 'gawao' ); ?>">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="#5f6368" aria-hidden="true">
                        <path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" />
                    </svg>
                </button>
                <?php elseif ( $search_enabled === '1' ) : ?>
                <a href="<?php echo esc_url( home_url( '/?s=' ) ); ?>"
                    class="p-2 text-google-gray-500 hover:bg-google-gray-100 rounded-full transition-colors"
                    aria-label="<?php esc_attr_e( 'Search', 'gawao' ); ?>">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="#5f6368"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" /></svg>
                </a>
                <?php endif; ?>

                <!-- Mobile Menu Button -->
                <button type="button" onclick="typeof toggleMobileMenu === 'function' && toggleMobileMenu();"
                    class="md:hidden p-2 text-google-gray-500 hover:bg-google-gray-100 rounded-full transition-colors"
                    aria-label="<?php esc_attr_e( 'Toggle menu', 'gawao' ); ?>"
                    aria-expanded="false"
                    id="mobile-menu-button"
                    aria-controls="mobile-menu-drawer">
                    <svg class="mobile-menu-icon-open w-6 h-6" width="24" height="24" viewBox="0 0 24 24" fill="#5f6368" aria-hidden="true">
                        <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z" />
                    </svg>
                    <svg class="mobile-menu-icon-close w-6 h-6 hidden" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Drawer (smooth slide-in right drawer) -->
    <div id="mobile-menu-drawer" class="fixed inset-0 z-[60] hidden md:hidden" aria-hidden="true">
        <div class="gawao-mobile-drawer-backdrop fixed inset-0 bg-gray-900/50" onclick="typeof toggleMobileMenu === 'function' && toggleMobileMenu();" aria-hidden="true"></div>
        <nav class="gawao-mobile-drawer-panel fixed top-0 right-0 z-[65] w-72 max-w-[85vw] h-full overflow-y-auto bg-white shadow-2xl py-6 px-6" role="navigation" aria-label="<?php esc_attr_e( 'Mobile menu', 'gawao' ); ?>">
            <div class="flex items-center justify-between mb-8">
                <span class="text-lg font-medium text-google-gray"><?php _e( 'Menu', 'gawao' ); ?></span>
                <button type="button" onclick="typeof toggleMobileMenu === 'function' && toggleMobileMenu();" class="p-2 text-gray-500 hover:text-gray-700" aria-label="<?php esc_attr_e( 'Close menu', 'gawao' ); ?>">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="flex flex-col gap-6">
                <?php
                wp_nav_menu( array(
                    'theme_location' => 'primary',
                    'menu_class'     => 'flex flex-col gap-6 chrysoberyl-nav-mobile',
                    'container'      => false,
                    'fallback_cb'    => false,
                    'walker'         => new chrysoberyl_Walker_Nav_Menu_Mobile(),
                    'depth'          => 2,
                ) );
                ?>
            </div>
        </nav>
    </div>

    <?php if ( $show_language ) : ?>
    <!-- Geo / Region & Language Modal (first visit: suggest language by country) -->
    <div id="chrysoberyl-geo-modal" class="fixed inset-0 z-[70] hidden flex items-center justify-center p-4" aria-modal="true" aria-hidden="true" role="dialog" aria-labelledby="chrysoberyl-geo-modal-title">
        <div class="chrysoberyl-geo-backdrop fixed inset-0 bg-gray-600 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-sm w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 id="chrysoberyl-geo-modal-title" class="text-lg font-medium text-google-gray"><?php esc_html_e( 'Choose your region or language', 'gawao' ); ?></h3>
                <button type="button" class="chrysoberyl-geo-close p-2 text-gray-400 hover:text-gray-600 rounded-full" aria-label="<?php esc_attr_e( 'Close', 'gawao' ); ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <p id="chrysoberyl-geo-message" class="text-sm text-google-gray-600 mb-4"></p>
            <div id="chrysoberyl-geo-actions" class="flex flex-col gap-2"></div>
        </div>
    </div>
    <!-- Language Modal -->
    <div id="chrysoberyl-language-modal" class="gawao-lang-modal fixed inset-0 z-[60] hidden flex items-center justify-center p-4" aria-modal="true" aria-hidden="true" role="dialog" aria-labelledby="chrysoberyl-language-modal-title">
        <div class="gawao-lang-modal-backdrop fixed inset-0" onclick="typeof toggleLanguageModal === 'function' && toggleLanguageModal();"></div>
        <div class="gawao-lang-modal-panel relative">
            <div class="gawao-lang-modal-head">
                <div class="gawao-lang-modal-title-wrap">
                    <span class="gawao-lang-modal-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M2 12h20"/>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 id="chrysoberyl-language-modal-title" class="gawao-lang-modal-title"><?php esc_html_e( 'Language', 'gawao' ); ?></h3>
                        <p class="gawao-lang-modal-sub"><?php esc_html_e( 'Choose your preferred language', 'gawao' ); ?></p>
                    </div>
                </div>
                <button type="button" onclick="typeof toggleLanguageModal === 'function' && toggleLanguageModal();" class="gawao-lang-modal-close" aria-label="<?php esc_attr_e( 'Close', 'gawao' ); ?>">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="gawao-lang-modal-body">
                <?php
                if ( function_exists( 'chrysoberyl_polylang_active' ) && chrysoberyl_polylang_active() && function_exists( 'chrysoberyl_polylang_switcher_list' ) ) {
                    echo chrysoberyl_polylang_switcher_list( array( 'show_flags' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                } else {
                    ?>
                    <p class="text-sm text-google-gray-500"><?php esc_html_e( 'Select your language. Install and set up Polylang for multilingual support.', 'gawao' ); ?></p>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>
<?php
// Spacers shared by all pages (mockup: header min-h-[64px] then Spacer h-4 md:h-6).
// 1) h-16 compensates for fixed header so main content starts below the bar. On .page we collapse this via CSS to match mockup.
// 2) h-4 md:h-6 matches mockup gap between header and content. Do not remove for consistency.
?>
<div class="chrysoberyl-header-spacer h-16" aria-hidden="true"></div>
<div class="h-4 md:h-6" aria-hidden="true"></div>
