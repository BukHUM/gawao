<?php
/**
 * Gawao Login Shield & 2FA — Custom Login Slug (`WPS Hide Login` Replacement)
 *
 * Seamlessly serves `wp-login.php` at `home_url( '/' . $slug . '/' )`, rewrites
 * `site_url` / `network_site_url` / `wp_redirect` for `wp-login.php` (preserving
 * `?action=logout`, `?action=rp`, `?action=lostpassword`, `?action=postpass`, etc.),
 * and blocks direct bot probes against `/wp-login.php` and unauthenticated `/wp-admin`
 * with zero guest cookies and zero frontend assets.
 *
 * @package Gawao_Login_Shield
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Login_Shield_Custom_URL {

	/**
	 * Whether the current request hit `/wp-login.php` directly and should be blocked.
	 *
	 * @var bool
	 */
	private static $wp_login_php_blocked = false;

	/**
	 * Whether the current request matched the configured custom login slug.
	 *
	 * @var bool
	 */
	private static $is_custom_login = false;

	/**
	 * Reserved WordPress slugs that must never be used as a custom login slug.
	 *
	 * @return string[]
	 */
	public static function get_reserved_slugs() {
		return array(
			'wp-admin',
			'admin',
			'login',
			'wp-login',
			'wp-login-php',
			'feed',
			'rdf',
			'rss',
			'rss2',
			'atom',
			'wp-json',
			'json',
			'api',
			'go',
			'wp-content',
			'wp-includes',
			'xmlrpc',
			'xmlrpc-php',
			'dashboard',
			'register',
			'signup',
			'comments',
			'search',
			'author',
			'tag',
			'category',
			'page',
			'embed',
			'robots',
			'robots-txt',
			'sitemap',
			'favicon',
			'favicon-ico',
		);
	}

	/**
	 * Sanitize and validate a candidate custom login slug strictly to `[a-z0-9-]+`.
	 *
	 * Returns an empty string if the slug is invalid or reserved, or returns the
	 * clean normalized slug.
	 *
	 * @param string      $raw_slug   Raw user input.
	 * @param string|null $error_code Optional by-ref error code ('empty', 'reserved', 'too_short').
	 * @return string
	 */
	public static function sanitize_login_slug( $raw_slug, &$error_code = null ) {
		$error_code = null;
		$slug       = strtolower( trim( (string) $raw_slug ) );
		$slug       = trim( $slug, '/' );
		$slug       = preg_replace( '/[^a-z0-9-]+/', '-', $slug );
		$slug       = preg_replace( '/-+/', '-', (string) $slug );
		$slug       = trim( (string) $slug, '-' );

		if ( '' === $slug ) {
			$error_code = 'empty';
			return '';
		}
		if ( strlen( $slug ) < 2 ) {
			$error_code = 'too_short';
			return '';
		}
		if ( in_array( $slug, self::get_reserved_slugs(), true ) ) {
			$error_code = 'reserved';
			return '';
		}
		return $slug;
	}

	/**
	 * Check whether Custom Login URL protection is currently active.
	 *
	 * @return bool
	 */
	public static function is_active() {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return false;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['custom_login_enabled'] ) {
			return false;
		}
		$slug = self::sanitize_login_slug( (string) $settings['custom_login_slug'] );
		return ( '' !== $slug );
	}

	/**
	 * Get the active custom login slug (or empty string if disabled).
	 *
	 * @return string
	 */
	public static function get_slug() {
		$settings = Gawao_Login_Shield::get_settings();
		return self::sanitize_login_slug( (string) $settings['custom_login_slug'] );
	}

	/**
	 * Check whether the current request is rendering the custom login endpoint.
	 *
	 * @return bool
	 */
	public static function is_custom_login_request() {
		return self::$is_custom_login;
	}

	/**
	 * Build the public custom login URL (respecting pretty vs. plain permalinks).
	 *
	 * @param string|null $scheme Optional URL scheme.
	 * @return string
	 */
	public static function get_custom_login_url( $scheme = null ) {
		$slug = self::get_slug();
		if ( '' === $slug ) {
			return site_url( 'wp-login.php', $scheme );
		}

		if ( get_option( 'permalink_structure' ) ) {
			return self::user_trailingslashit( home_url( '/' . $slug, $scheme ) );
		}

		return home_url( '/', $scheme ) . '?' . $slug;
	}

	/**
	 * Apply trailing slash matching site's permalink structure.
	 *
	 * @param string $url URL string.
	 * @return string
	 */
	private static function user_trailingslashit( $url ) {
		$permalink_structure = (string) get_option( 'permalink_structure' );
		$use_trailing        = ( '' !== $permalink_structure && '/' === substr( $permalink_structure, -1 ) );
		return $use_trailing ? trailingslashit( $url ) : untrailingslashit( $url );
	}

	/**
	 * Boot hooks if Custom Login URL is enabled.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! self::is_active() ) {
			return;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return;
		}

		add_action( 'plugins_loaded', array( __CLASS__, 'inspect_request' ), 1 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_request' ), 1 );

		add_filter( 'site_url', array( __CLASS__, 'filter_wp_login_url' ), 10, 4 );
		add_filter( 'network_site_url', array( __CLASS__, 'filter_network_wp_login_url' ), 10, 3 );
		add_filter( 'wp_redirect', array( __CLASS__, 'filter_wp_redirect' ), 10, 2 );
		add_filter( 'site_option_welcome_email', array( __CLASS__, 'filter_welcome_email' ) );

		// Prevent WordPress canonical redirect from redirecting `/<slug>` back to `/wp-login.php`.
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	}

	/**
	 * Inspect the incoming request URI on `plugins_loaded` to classify custom login vs. direct wp-login.php hits.
	 *
	 * @return void
	 */
	public static function inspect_request() {
		if ( ! self::is_active() ) {
			return;
		}

		$raw_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$request_path    = (string) wp_parse_url( $raw_request_uri, PHP_URL_PATH );
		$decoded_path    = rawurldecode( $request_path );
		$script_name     = isset( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '';
		$slug            = self::get_slug();

		// Allow core password-protected post form submission (`?action=postpass`) even if theme hardcodes wp-login.php.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$hits_wp_login_file = (
			false !== strpos( strtolower( $decoded_path ), 'wp-login.php' )
			|| false !== strpos( strtolower( $script_name ), 'wp-login.php' )
		);

		if ( $hits_wp_login_file && ! is_admin() ) {
			if ( 'postpass' === $action ) {
				return;
			}
			// Allow already-authenticated user logout with valid `log-out` nonce if a 3rd-party link hardcoded wp-login.php.
			if ( 'logout' === $action && is_user_logged_in() && isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'log-out' ) ) {
				return;
			}

			self::$wp_login_php_blocked = true;
			$GLOBALS['pagenow']         = 'index.php';
			return;
		}

		// Match custom slug path relative to `home_url()` path.
		$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path = '/' . trim( $home_path, '/' );
		$rel_path  = $decoded_path;

		if ( '/' !== $home_path && 0 === strpos( $rel_path, $home_path ) ) {
			$rel_path = substr( $rel_path, strlen( $home_path ) );
		}
		$rel_slug = trim( $rel_path, '/' );

		$has_pretty_permalinks = (bool) get_option( 'permalink_structure' );
		$matched_pretty        = ( $rel_slug === $slug );
		$matched_plain         = ( ! $has_pretty_permalinks && isset( $_GET[ $slug ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $matched_pretty || $matched_plain ) {
			self::$is_custom_login = true;
			$GLOBALS['pagenow']    = 'wp-login.php';
		}
	}

	/**
	 * Execute custom login rendering or block direct `/wp-login.php` & unauthenticated `/wp-admin` probes on `wp_loaded`.
	 *
	 * @return void
	 */
	public static function handle_request() {
		if ( ! self::is_active() ) {
			return;
		}

		// 1. Block unauthenticated direct `/wp-admin` requests (excluding AJAX, admin-post, async-upload).
		if (
			is_admin()
			&& ! is_user_logged_in()
			&& ! defined( 'DOING_AJAX' )
			&& ! defined( 'WP_CLI' )
		) {
			$pagenow     = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';
			$allowed_adm = array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php', 'load-scripts.php', 'load-styles.php' );
			if ( ! in_array( $pagenow, $allowed_adm, true ) ) {
				self::render_blocked_response();
			}
		}

		// 2. Block direct `/wp-login.php` requests.
		if ( self::$wp_login_php_blocked ) {
			self::render_blocked_response();
		}

		// 3. Render `wp-login.php` seamlessly at the custom login URL.
		if ( self::$is_custom_login ) {
			$raw_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$parsed          = wp_parse_url( $raw_request_uri );
			$has_pretty      = (bool) get_option( 'permalink_structure' );

			// Normalize trailing slash on GET requests so relative URLs and bookmarks stay clean.
			if ( $has_pretty && isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) && ! empty( $parsed['path'] ) ) {
				$permalink_structure = (string) get_option( 'permalink_structure' );
				$wants_slash         = ( '/' === substr( $permalink_structure, -1 ) );
				$has_slash           = ( '/' === substr( $parsed['path'], -1 ) );

				if ( $wants_slash !== $has_slash ) {
					$target = self::user_trailingslashit( self::get_custom_login_url() );
					if ( ! empty( $parsed['query'] ) ) {
						$target .= '?' . $parsed['query'];
					}
					wp_safe_redirect( $target );
					exit;
				}
			}

			self::include_wp_login_php();
		}
	}

	/**
	 * Safely include core `wp-login.php` with global variables declared so PHP 8.x emits zero undefined variable warnings.
	 *
	 * @return void
	 */
	private static function include_wp_login_php() {
		global $pagenow, $error, $interim_login, $action, $user_login, $user, $redirect_to, $requested_redirect_to, $errors, $wp_version;

		$pagenow = 'wp-login.php';
		if ( ! isset( $user_login ) ) {
			$user_login = '';
		}
		if ( ! isset( $error ) ) {
			$error = '';
		}

		status_header( 200 );
		nocache_headers();

		require_once ABSPATH . 'wp-login.php';
		exit;
	}

	/**
	 * Return either a clean HTTP 404 or redirect to the homepage when bots probe `/wp-login.php` or `/wp-admin`.
	 *
	 * Note: sets zero cookies so Cloudflare / reverse-proxy caches stay clean.
	 *
	 * @return void
	 */
	private static function render_blocked_response() {
		$settings = Gawao_Login_Shield::get_settings();
		$mode     = isset( $settings['custom_login_block_mode'] ) ? (string) $settings['custom_login_block_mode'] : '404';

		if ( 'home' === $mode ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}

		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		nocache_headers();

		$template_404 = get_404_template();
		if ( $template_404 && file_exists( $template_404 ) ) {
			include $template_404;
		} else {
			wp_die(
				esc_html__( '404 Not Found', 'gawao-login-shield' ),
				esc_html__( '404 Not Found', 'gawao-login-shield' ),
				array( 'response' => 404 )
			);
		}
		exit;
	}

	/**
	 * Filter `site_url` to rewrite `wp-login.php` URLs to the custom login slug while preserving all query parameters.
	 *
	 * @param string      $url     Complete site URL.
	 * @param string      $path    Path relative to site URL.
	 * @param string|null $scheme  Scheme context.
	 * @param int|null    $blog_id Blog ID.
	 * @return string
	 */
	public static function filter_wp_login_url( $url, $path, $scheme, $blog_id = null ) {
		return self::rewrite_login_url( $url, $scheme );
	}

	/**
	 * Filter `network_site_url` to rewrite `wp-login.php` URLs.
	 *
	 * @param string      $url    Complete network site URL.
	 * @param string      $path   Path relative to site URL.
	 * @param string|null $scheme Scheme context.
	 * @return string
	 */
	public static function filter_network_wp_login_url( $url, $path, $scheme ) {
		return self::rewrite_login_url( $url, $scheme );
	}

	/**
	 * Filter `wp_redirect` to ensure core redirects targeting `wp-login.php` (logout, lostpassword, resetpass, checkemail) use the custom slug.
	 *
	 * @param string $location Redirect destination.
	 * @param int    $status   HTTP redirect status.
	 * @return string
	 */
	public static function filter_wp_redirect( $location, $status = 302 ) {
		if ( false === strpos( (string) $location, 'wp-login.php' ) ) {
			return $location;
		}
		// If someone explicitly hit blocked wp-login.php directly, don't reveal the secret login URL in a redirect!
		if ( self::$wp_login_php_blocked ) {
			return home_url( '/' );
		}
		return self::rewrite_login_url( $location, is_ssl() ? 'https' : 'http' );
	}

	/**
	 * Rewrite any URL referencing `wp-login.php` to the configured custom login URL, preserving query strings (`?action=logout`, `?action=rp`, `?action=lostpassword`, `?action=postpass`, etc.).
	 *
	 * @param string      $url    Original URL.
	 * @param string|null $scheme Scheme context.
	 * @return string
	 */
	public static function rewrite_login_url( $url, $scheme = null ) {
		if ( ! self::is_active() ) {
			return $url;
		}
		if ( false === strpos( (string) $url, 'wp-login.php' ) ) {
			return $url;
		}
		// Never rewrite URLs containing directories that merely happen to include wp-login.php inside another filename.
		$parsed = wp_parse_url( $url );
		if ( empty( $parsed['path'] ) || 'wp-login.php' !== basename( $parsed['path'] ) ) {
			return $url;
		}

		$base = self::get_custom_login_url( $scheme );
		if ( ! empty( $parsed['query'] ) ) {
			$sep  = ( false === strpos( $base, '?' ) ) ? '?' : '&';
			$base = $base . $sep . $parsed['query'];
		}
		if ( ! empty( $parsed['fragment'] ) ) {
			$base .= '#' . $parsed['fragment'];
		}
		return $base;
	}

	/**
	 * Rewrite `wp-login.php` inside multisite welcome email template.
	 *
	 * @param string $value Welcome email template string.
	 * @return string
	 */
	public static function filter_welcome_email( $value ) {
		if ( ! self::is_active() ) {
			return $value;
		}
		$slug = self::get_slug();
		if ( '' === $slug ) {
			return $value;
		}
		return str_replace( 'wp-login.php', trailingslashit( $slug ), (string) $value );
	}
}
