<?php
/**
 * Gawao functions and definitions
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_VERSION', '1.0.0' );

/**
 * Set up theme defaults and register WordPress features.
 */
function gawao_setup() {
	load_theme_textdomain( 'gawao', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 60,
			'width'       => 220,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	add_theme_support(
		'custom-background',
		array(
			'default-color' => 'f8fafc',
		)
	);

	add_theme_support(
		'custom-header',
		array(
			'default-image'      => '',
			'width'              => 1600,
			'height'             => 320,
			'flex-width'         => true,
			'flex-height'        => true,
			'header-text'        => true,
			'default-text-color' => '0f172a',
			'wp-head-callback'   => 'gawao_header_style',
		)
	);

	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor-style.css' );

	// Custom image sizes for crisp cards and hero covers
	add_image_size( 'gawao-hero', 1200, 675, true );
	add_image_size( 'gawao-card', 640, 360, true );

	register_nav_menus(
		array(
			'primary'      => esc_html__( 'Primary Navigation', 'gawao' ),
			'footer-menu'  => esc_html__( 'Footer Menu', 'gawao' ),
			'footer-legal' => esc_html__( 'Footer Copyright Menu', 'gawao' ),
		)
	);
}
add_action( 'after_setup_theme', 'gawao_setup' );

/**
 * Set global content width for media embeds.
 */
function gawao_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'gawao_content_width', 820 );
}
add_action( 'after_setup_theme', 'gawao_content_width', 0 );

/**
 * Register widget areas (standard WordPress sidebars).
 */
function gawao_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Primary Sidebar', 'gawao' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Appears on the homepage, archives, and single posts when sidebar is enabled.', 'gawao' ),
			'before_widget' => '<section id="%1$s" class="gawao-widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="gawao-widget-title">',
			'after_title'   => '</h2>',
		)
	);

	for ( $i = 1; $i <= 4; $i++ ) {
		register_sidebar(
			array(
				'name'          => sprintf(
					/* translators: %d: Footer column number. */
					esc_html__( 'Footer Column %d', 'gawao' ),
					$i
				),
				'id'            => 'footer-' . $i,
				'description'   => esc_html__( 'Add widgets to appear in this footer column.', 'gawao' ),
				'before_widget' => '<div id="%1$s" class="gawao-footer-widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="gawao-footer-heading">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'gawao_widgets_init' );

/**
 * Enqueue local theme styles and scripts (zero external CDN requests).
 */
function gawao_scripts() {
	wp_enqueue_style(
		'gawao-style',
		get_stylesheet_uri(),
		array(),
		GAWAO_VERSION
	);

	wp_enqueue_style(
		'gawao-main',
		get_template_directory_uri() . '/assets/css/gawao.css',
		array( 'gawao-style' ),
		GAWAO_VERSION
	);

	// Dynamic accent color from Customizer
	$accent = sanitize_hex_color( get_theme_mod( 'gawao_accent_color', '#1a73e8' ) );
	if ( $accent && '#1a73e8' !== strtolower( $accent ) ) {
		$custom_css = sprintf( ':root { --gawao-accent: %1$s; --gawao-accent-hover: %1$s; }', $accent );
		wp_add_inline_style( 'gawao-main', $custom_css );
	}

	wp_enqueue_script(
		'gawao-main',
		get_template_directory_uri() . '/assets/js/gawao.js',
		array(),
		GAWAO_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'gawao-main',
		'gawaoTheme',
		array(
			'tocTitle'      => esc_html__( 'Table of Contents', 'gawao' ),
			'tocToggleShow' => esc_html__( 'Show table of contents', 'gawao' ),
			'tocToggleHide' => esc_html__( 'Hide table of contents', 'gawao' ),
			'copyCode'      => esc_html__( 'Copy', 'gawao' ),
			'copiedCode'    => esc_html__( 'Copied!', 'gawao' ),
			'darkModeLabel' => esc_html__( 'Switch to dark mode', 'gawao' ),
			'lightModeLabel'=> esc_html__( 'Switch to light mode', 'gawao' ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'gawao_scripts' );

/**
 * Custom excerpt length from Customizer.
 *
 * @param int $length Default excerpt word length.
 * @return int
 */
function gawao_excerpt_length( $length ) {
	if ( is_admin() ) {
		return $length;
	}
	return absint( get_theme_mod( 'gawao_excerpt_length', 24 ) );
}
add_filter( 'excerpt_length', 'gawao_excerpt_length', 999 );

/**
 * Clean ellipsis for excerpts.
 *
 * @return string
 */
function gawao_excerpt_more() {
	if ( is_admin() ) {
		return ' [&hellip;]';
	}
	return '&hellip;';
}
add_filter( 'excerpt_more', 'gawao_excerpt_more' );

/**
 * Output tiny anti-FOUC dark mode initializer in <head> when Dark Mode is enabled.
 */
function gawao_dark_mode_head_script() {
	if ( ! get_theme_mod( 'gawao_dark_mode_enabled', true ) ) {
		return;
	}
	$default_scheme = get_theme_mod( 'gawao_default_color_scheme', 'light' );
	?>
	<script>
	(function(){try{var s=localStorage.getItem('gawao-color-scheme');var d=<?php echo wp_json_encode( $default_scheme ); ?>;if(s==='dark'||(!s&&(d==='dark'||(d==='system'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)))){document.documentElement.classList.add('dark');}}catch(e){}})();
	</script>
	<?php
}
add_action( 'wp_head', 'gawao_dark_mode_head_script', 1 );

/**
 * Add pingback header for singularly identifiable articles.
 */
function gawao_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'gawao_pingback_header' );

/**
 * Add helpful body classes.
 *
 * @param array $classes Existing body classes.
 * @return array
 */
function gawao_body_classes( $classes ) {
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}
	if ( gawao_has_active_sidebar() ) {
		$classes[] = 'has-sidebar';
	} else {
		$classes[] = 'no-sidebar';
	}
	return $classes;
}
add_filter( 'body_class', 'gawao_body_classes' );

/**
 * Style the header site title if customized in Customizer > Header Image / Colors.
 */
function gawao_header_style() {
	$header_text_color = get_header_textcolor();
	if ( get_theme_support( 'custom-header', 'default-text-color' ) === $header_text_color ) {
		return;
	}
	?>
	<style id="gawao-custom-header-css">
		<?php if ( ! display_header_text() ) : ?>
			.gawao-site-title {
				position: absolute;
				clip: rect(1px, 1px, 1px, 1px);
				clip-path: inset(50%);
				width: 1px;
				height: 1px;
				overflow: hidden;
			}
		<?php else : ?>
			.gawao-site-title a {
				color: #<?php echo esc_attr( $header_text_color ); ?>;
			}
		<?php endif; ?>
	</style>
	<?php
}

// Include theme modules
require get_template_directory() . '/inc/icons.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/block-styles.php';
require get_template_directory() . '/inc/block-patterns.php';

// GitHub Suite Auto-Updater (backend & cron only; zero frontend overhead)
if ( is_admin() || wp_doing_cron() ) {
	$gawao_updater = get_template_directory() . '/inc/class-gawao-github-updater.php';
	if ( file_exists( $gawao_updater ) ) {
		require_once $gawao_updater;
		Gawao_GitHub_Updater::register_theme( array(
			'slug'    => 'gawao',
			'version' => wp_get_theme( 'gawao' )->get( 'Version' ),
		) );
	}
}
