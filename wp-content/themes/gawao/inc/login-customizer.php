<?php
/**
 * Login page customizer - 2-column modern tech design matching Gawao theme.
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue custom styles and fonts on wp-login.php
 */
function chrysoberyl_login_enqueue_scripts() {
	wp_enqueue_style(
		'chrysoberyl-login-font',
		'https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap',
		array(),
		null
	);
	$login_min = get_template_directory() . '/assets/css/login.min.css';
	$login_src = get_template_directory() . '/assets/css/login.css';
	$use_min   = ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG )
		&& file_exists( $login_min )
		&& ( ! file_exists( $login_src ) || filemtime( $login_min ) >= filemtime( $login_src ) );
	$login_css = $use_min ? $login_min : $login_src;
	$login_uri = $use_min
		? get_template_directory_uri() . '/assets/css/login.min.css'
		: get_template_directory_uri() . '/assets/css/login.css';

	wp_enqueue_style(
		'chrysoberyl-login',
		$login_uri,
		array( 'chrysoberyl-login-font' ),
		file_exists( $login_css ) ? filemtime( $login_css ) : wp_get_theme()->get( 'Version' )
	);
}

/**
 * Logo link goes to site home
 */
function chrysoberyl_login_headerurl( $url ) {
	return home_url( '/' );
}

/**
 * Logo title/alt text
 */
function chrysoberyl_login_headertext( $title ) {
	return get_bloginfo( 'name' );
}

/**
 * Add custom body class for 2-column split login layout
 */
function gawao_login_body_class( $classes ) {
	$classes[] = 'gawao-login-split';
	return $classes;
}

/**
 * Output custom logo CSS for mobile fallback header
 */
function chrysoberyl_login_head() {
	$logo_id = function_exists( 'chrysoberyl_get_login_logo_attachment_id' )
		? chrysoberyl_get_login_logo_attachment_id()
		: get_option( 'chrysoberyl_logo', '' );
	if ( ! $logo_id && has_custom_logo() ) {
		$logo_id = get_theme_mod( 'custom_logo' );
	}
	if ( ! $logo_id ) {
		return;
	}
	$logo_url = wp_get_attachment_image_url( $logo_id, 'medium' );
	if ( ! $logo_url ) {
		return;
	}
	?>
	<style type="text/css">
		.login h1 a {
			background-image: url(<?php echo esc_url( $logo_url ); ?>);
			background-size: contain;
			background-position: center;
			background-repeat: no-repeat;
			width: 100%;
			max-width: 220px;
			height: 48px;
		}
	</style>
	<?php
}

/**
 * Render Left Showcase Column & open Right Form Column wrapper (fires before #login).
 */
function gawao_login_open_split_layout() {
	$site_name = get_bloginfo( 'name' );
	$tagline   = get_bloginfo( 'description' );
	if ( empty( $tagline ) ) {
		$tagline = __( 'Tech News, IT Tips, AI & Digital Innovation', 'gawao' );
	}
	$logo_id = function_exists( 'chrysoberyl_get_login_logo_attachment_id' )
		? chrysoberyl_get_login_logo_attachment_id()
		: get_option( 'chrysoberyl_logo', '' );
	if ( ! $logo_id && has_custom_logo() ) {
		$logo_id = get_theme_mod( 'custom_logo' );
	}
	$logo_url = '';
	if ( $logo_id ) {
		$attached_file = get_attached_file( $logo_id );
		if ( $attached_file && file_exists( $attached_file ) ) {
			$logo_url = wp_get_attachment_image_url( $logo_id, 'medium' ) ?: '';
		}
	}
	$host     = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'gawao.com';
	?>
	<div class="gawao-login-shell">
		<aside class="gawao-login-showcase" aria-hidden="true">
			<div class="gawao-login-grid-bg"></div>
			<div class="gawao-login-orb gawao-login-orb-1"></div>
			<div class="gawao-login-orb gawao-login-orb-2"></div>

			<div class="gawao-login-showcase-inner">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gawao-login-brand" tabindex="-1">
					<?php if ( $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" class="gawao-login-brand-logo" />
					<?php else : ?>
						<span class="gawao-login-brand-mark"><?php echo esc_html( mb_substr( $site_name, 0, 1 ) ); ?></span>
						<span class="gawao-login-brand-text"><?php echo esc_html( $site_name ); ?></span>
					<?php endif; ?>
				</a>

				<div class="gawao-login-hero">
					<span class="gawao-login-eyebrow">EDITORIAL CONSOLE</span>
					<h2 class="gawao-login-heading">
						<?php echo esc_html( $site_name ); ?><br />
						<span class="gawao-login-heading-accent"><?php esc_html_e( 'Tech & IT Publishing', 'gawao' ); ?></span>
					</h2>
					<p class="gawao-login-sub"><?php echo esc_html( $tagline ); ?></p>

					<div class="gawao-login-terminal">
						<div class="gawao-login-terminal-bar">
							<span class="dot dot-red"></span>
							<span class="dot dot-yellow"></span>
							<span class="dot dot-green"></span>
							<span class="gawao-login-terminal-title">editor@<?php echo esc_html( $host ); ?>:~</span>
						</div>
						<div class="gawao-login-terminal-body">
							<div class="term-line"><span class="term-arrow">→</span> <span class="term-cmd">gawao status --editorial</span></div>
							<div class="term-line term-out"><span class="term-dot">●</span> theme.service &nbsp; Active: <span class="term-ok">running</span></div>
							<div class="term-line"><span class="term-arrow">→</span> <span class="term-cmd">gawao metrics --ready</span></div>
							<div class="term-line term-out">mode: <span class="term-val">News</span>, <span class="term-val">IT Tips</span>, <span class="term-val">AI</span> &amp; <span class="term-val">Dark Mode</span></div>
							<div class="term-line"><span class="term-arrow">→</span> <span class="term-cursor"></span></div>
						</div>
					</div>
				</div>

				<div class="gawao-login-features">
					<span><i></i> Tech News</span>
					<span><i></i> IT Tips &amp; Guides</span>
					<span><i></i> AI &amp; Reviews</span>
					<span><i></i> Multilingual</span>
				</div>
			</div>
		</aside>
		<div class="gawao-login-form-pane">
	<?php
}

/**
 * Close Right Form Column & Shell wrapper (after #login and .language-switcher).
 */
function gawao_login_close_split_layout() {
	?>
		</div><!-- .gawao-login-form-pane -->
	</div><!-- .gawao-login-shell -->
	<?php
}

// Only apply theme style to login page when option is enabled (Theme Settings > General).
if ( get_option( 'chrysoberyl_login_use_theme_style', '1' ) === '1' ) {
	add_action( 'login_enqueue_scripts', 'chrysoberyl_login_enqueue_scripts' );
	add_filter( 'login_headerurl', 'chrysoberyl_login_headerurl' );
	add_filter( 'login_headertext', 'chrysoberyl_login_headertext' );
	add_filter( 'login_body_class', 'gawao_login_body_class' );
	add_action( 'login_head', 'chrysoberyl_login_head' );
	add_action( 'login_header', 'gawao_login_open_split_layout', 1 );
	add_action( 'login_footer', 'gawao_login_close_split_layout', 99 );
}
