<?php
/**
 * Plugin Name: Gawao Login Shield & 2FA
 * Plugin URI: https://gawao.com
 * Description: 4-in-1 Zero-Bloat WordPress Login Defense: Custom Login URL (WPS Hide Login replacement), IP Brute-Force Lockout & 30-Day Security Log, Pure-PHP RFC 6238 TOTP Two-Factor Authentication with Hashed Backup Codes, Cloudflare Turnstile, and Instant Telegram Push Alerts. Zero guest cookies and 0 bytes on public pages (100% Cloudflare Edge Cache HIT safe).
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-login-shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_LOGIN_SHIELD_VERSION', '1.0.0' );
define( 'GAWAO_LOGIN_SHIELD_FILE', __FILE__ );
define( 'GAWAO_LOGIN_SHIELD_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_LOGIN_SHIELD_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_LOGIN_SHIELD_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Core Bootstrap & Shared Helpers for Gawao Login Shield & 2FA.
 */
final class Gawao_Login_Shield {

	const OPTION_KEY     = 'gawao_login_shield_settings';
	const DB_VERSION_KEY = 'gawao_login_shield_db_version';
	const CRON_HOOK      = 'gawao_login_shield_daily_prune';

	/**
	 * Request-level cached settings array.
	 *
	 * @var array<string,mixed>|null
	 */
	private static $settings_cache = null;

	/**
	 * Check whether emergency wp-config.php bypass constant is active.
	 *
	 * Defining `define( 'GAWAO_LOGIN_SHIELD_BYPASS', true );` in wp-config.php
	 * immediately disables Custom Login URL, IP Lockout, Turnstile, and 2FA enforcement.
	 *
	 * @return bool
	 */
	public static function is_bypassed() {
		return ( defined( 'GAWAO_LOGIN_SHIELD_BYPASS' ) && GAWAO_LOGIN_SHIELD_BYPASS );
	}

	/**
	 * Check if the current request is non-browser programmatic authentication
	 * (REST API, XML-RPC, WP-CLI, Cron, or HTTP Basic / Application Passwords).
	 *
	 * @return bool
	 */
	public static function is_non_browser_auth() {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return true;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return true;
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return true;
		}
		if ( ! empty( $_SERVER['PHP_AUTH_USER'] ) || ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) || ! empty( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Check whether the current execution is on wp-login.php (or custom login slug).
	 *
	 * @return bool
	 */
	public static function is_login_request() {
		if ( function_exists( 'is_login' ) && is_login() ) {
			return true;
		}
		if ( class_exists( 'Gawao_Login_Shield_Custom_URL' ) && Gawao_Login_Shield_Custom_URL::is_custom_login_request() ) {
			return true;
		}
		$pagenow = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';
		if ( 'wp-login.php' === $pagenow ) {
			return true;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '';
		return ( false !== strpos( $script, 'wp-login.php' ) );
	}

	/**
	 * Return default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'custom_login_enabled'    => '0',
			'custom_login_slug'       => '',
			'custom_login_block_mode' => '404',
			'lockout_enabled'         => '1',
			'max_attempts'            => 5,
			'attempt_window_mins'     => 15,
			'lockout_duration_mins'   => 30,
			'instant_lock_admin_user' => '1',
			'trust_cf_ip'             => '0',
			'ip_allowlist'            => '',
			'twofa_enabled'           => '1',
			'twofa_enforced_roles'    => array(),
			'turnstile_enabled'       => '0',
			'turnstile_site_key'      => '',
			'turnstile_secret_key'    => '',
			'turnstile_theme'         => 'auto',
			'turnstile_lostpassword'  => '1',
			'turnstile_fail_open'     => '1',
			'telegram_enabled'        => '0',
			'telegram_bot_token'      => '',
			'telegram_chat_id'        => '',
			'alert_on_admin_login'    => '1',
			'alert_on_lockout'        => '1',
			'email_alerts_enabled'    => '0',
			'email_alerts_recipient'  => '',
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		if ( null !== self::$settings_cache ) {
			return self::$settings_cache;
		}
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		self::$settings_cache = wp_parse_args( $saved, self::get_default_settings() );
		return self::$settings_cache;
	}

	/**
	 * Persist plugin settings and flush in-memory cache.
	 *
	 * @param array<string,mixed> $new_settings Settings to save.
	 * @return void
	 */
	public static function update_settings( array $new_settings ) {
		$merged               = wp_parse_args( $new_settings, self::get_default_settings() );
		self::$settings_cache = $merged;
		update_option( self::OPTION_KEY, $merged );
	}

	/**
	 * Get full DB table name for security logs.
	 *
	 * @return string
	 */
	public static function get_logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'gawao_login_logs';
	}

	/**
	 * Create or upgrade the `{$wpdb->prefix}gawao_login_logs` table via dbDelta.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		$table_name      = self::get_logs_table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_type varchar(32) NOT NULL,
			ip_address varchar(64) NOT NULL,
			username varchar(191) NOT NULL DEFAULT '',
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_agent varchar(255) NOT NULL DEFAULT '',
			details varchar(255) NOT NULL DEFAULT '',
			locked_until datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY event_type (event_type),
			KEY ip_address (ip_address),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::DB_VERSION_KEY, GAWAO_LOGIN_SHIELD_VERSION );
	}

	/**
	 * Ensure the custom table exists when running in admin or during login events.
	 *
	 * @return void
	 */
	public static function maybe_ensure_tables() {
		if ( GAWAO_LOGIN_SHIELD_VERSION !== (string) get_option( self::DB_VERSION_KEY, '' ) ) {
			self::create_tables();
		}
	}

	/**
	 * Plugin activation callback.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( self::OPTION_KEY, false ) ) {
			add_option( self::OPTION_KEY, self::get_default_settings() );
		}
		self::create_tables();

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Plugin deactivation callback.
	 *
	 * @return void
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
	}
}

require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/class-shield-i18n.php';
require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/class-custom-login-url.php';
require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/class-brute-force.php';
require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/class-totp-2fa.php';
require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/class-turnstile-alerts.php';
require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/class-shield-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_LOGIN_SHIELD_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-login-shield',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_LOGIN_SHIELD_VERSION,
		'name'            => 'Gawao Login Shield & 2FA',
		'menu_title'      => 'Login Shield',
		'menu_slug'       => 'gawao-login-shield',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Login_Shield_Admin', 'render_admin_page' ),
		'position'        => 100,
	)
);

/**
 * Fallback submenu under Settings (`options-general.php`) if Gawao_Suite_Core is unavailable.
 */
add_action(
	'admin_menu',
	function () {
		if ( ! class_exists( 'Gawao_Suite_Core' ) ) {
			add_options_page(
				'Gawao Login Shield & 2FA',
				'Login Shield',
				'manage_options',
				'gawao-login-shield',
				array( 'Gawao_Login_Shield_Admin', 'render_admin_page' )
			);
		}
	},
	20
);

/**
 * Add quick "Settings" link on the Plugins list screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$label         = Gawao_Login_Shield_I18n::t( 'settings_link' );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=gawao-login-shield' ) ),
			esc_html( $label )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

register_activation_hook( __FILE__, array( 'Gawao_Login_Shield', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Gawao_Login_Shield', 'deactivate' ) );

// Boot modules (0 bytes and 0 cookies on public frontend pages!).
Gawao_Login_Shield_Custom_URL::init();
Gawao_Login_Shield_Brute_Force::init();
Gawao_Login_Shield_TOTP::init();
Gawao_Login_Shield_Turnstile_Alerts::init();
Gawao_Login_Shield_Admin::init();
