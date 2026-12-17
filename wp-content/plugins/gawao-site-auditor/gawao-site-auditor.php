<?php
/**
 * Plugin Name: Gawao Site Auditor
 * Plugin URI: https://gawao.com
 * Description: Comprehensive WordPress Site Auditor (Inside-Out & Outside-In): Performance, Cloudflare Cache & TTFB, PageSpeed Insights, DB Autoload & Cleanup, Security Hardening, Core Checksums, Theme/Plugin Source Code Static Analysis, PHP Error Log Watcher, Technical SEO, and Scheduled Telegram/Email Alerts.
 * Version: 1.1.3
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: กาเหว่า
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * Text Domain: gawao-auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_AUDITOR_VERSION', '1.1.3' );
define( 'GAWAO_AUDITOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_AUDITOR_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_AUDITOR_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Add weekly cron interval if missing.
 */
add_filter( 'cron_schedules', function( $schedules ) {
	if ( ! isset( $schedules['weekly'] ) ) {
		$schedules['weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => 'Once Weekly',
		);
	}
	return $schedules;
} );

/**
 * Load plugin classes strictly in Admin, WP-Cron, or WP-CLI (ZERO frontend overhead).
 */
function gawao_auditor_load_dependencies() {
	require_once GAWAO_AUDITOR_DIR . 'includes/class-auditor-i18n.php';
	require_once GAWAO_AUDITOR_DIR . 'includes/class-scanner-performance.php';
	require_once GAWAO_AUDITOR_DIR . 'includes/class-scanner-security.php';
	require_once GAWAO_AUDITOR_DIR . 'includes/class-scanner-code.php';
	require_once GAWAO_AUDITOR_DIR . 'includes/class-scanner-seo.php';
	require_once GAWAO_AUDITOR_DIR . 'includes/class-audit-runner.php';
	if ( is_admin() ) {
		require_once GAWAO_AUDITOR_DIR . 'includes/class-admin-ui.php';
	}
}

if ( is_admin() || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	gawao_auditor_load_dependencies();
}

/**
 * Sync WP-Cron schedule with saved settings.
 */
function gawao_auditor_reschedule_cron() {
	$schedule = (string) get_option( 'gawao_auditor_schedule', 'daily' );
	$allowed  = array( 'off', 'twicedaily', 'daily', 'weekly' );
	if ( ! in_array( $schedule, $allowed, true ) ) {
		$schedule = 'daily';
	}

	$current = function_exists( 'wp_get_scheduled_event' ) ? wp_get_scheduled_event( 'gawao_auditor_scheduled_scan' ) : false;
	if ( 'off' === $schedule ) {
		wp_clear_scheduled_hook( 'gawao_auditor_scheduled_scan' );
		return;
	}
	if ( ! $current || ( isset( $current->schedule ) && $current->schedule !== $schedule ) ) {
		wp_clear_scheduled_hook( 'gawao_auditor_scheduled_scan' );
		wp_schedule_event( time() + 600, $schedule, 'gawao_auditor_scheduled_scan' );
	}
}

/**
 * Activation: create history table & schedule cron.
 */
function gawao_auditor_activate() {
	gawao_auditor_load_dependencies();
	Gawao_Auditor_Runner::create_table();
	gawao_auditor_reschedule_cron();
}
register_activation_hook( __FILE__, 'gawao_auditor_activate' );

/**
 * Deactivation: clear cron hook.
 */
function gawao_auditor_deactivate() {
	wp_clear_scheduled_hook( 'gawao_auditor_scheduled_scan' );
}
register_deactivation_hook( __FILE__, 'gawao_auditor_deactivate' );

/**
 * Scheduled automated audit & alert runner.
 */
add_action( 'gawao_auditor_scheduled_scan', function() {
	gawao_auditor_load_dependencies();
	if ( 'off' === (string) get_option( 'gawao_auditor_schedule', 'daily' ) ) {
		return;
	}
	Gawao_Auditor_Runner::run_full_audit( 'cron', true );
} );

/**
 * Auto-create/upgrade DB table even when uploaded directly via FTP.
 */
add_action( 'admin_init', function() {
	if ( get_option( 'gawao_auditor_db_version' ) !== GAWAO_AUDITOR_VERSION ) {
		if ( class_exists( 'Gawao_Auditor_Runner' ) ) {
			Gawao_Auditor_Runner::create_table();
			gawao_auditor_reschedule_cron();
		}
	}
} );

/**
 * Quick link on Plugins page.
 */
add_filter( 'plugin_action_links_' . GAWAO_AUDITOR_BASENAME, function( $links ) {
	$url   = admin_url( 'admin.php?page=gawao-site-auditor' );
	$label = class_exists( 'Gawao_Auditor_I18n' ) ? Gawao_Auditor_I18n::t( 'Open Auditor', 'เปิด Site Auditor' ) : 'Open Auditor';
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' );
	return $links;
} );

/**
 * Load Gawao Suite Core (Unified Gawao menu, Suite Dashboard & GitHub Auto-Updater)
 * and initialize Admin UI on backend only.
 */
if ( is_admin() || wp_doing_cron() ) {
	$gawao_suite_loader = __DIR__ . '/includes/gawao-suite/gawao-suite-loader.php';
	if ( file_exists( $gawao_suite_loader ) ) {
		require_once $gawao_suite_loader;
		gawao_suite_register_product( array(
			'slug'            => 'gawao-site-auditor',
			'plugin_file'     => GAWAO_AUDITOR_BASENAME,
			'version'         => GAWAO_AUDITOR_VERSION,
			'name'            => 'Gawao Site Auditor',
			'menu_title'      => 'Site Auditor',
			'menu_slug'       => 'gawao-site-auditor',
			'capability'      => 'manage_options',
			'render_callback' => array( 'Gawao_Auditor_Admin_UI', 'render_page' ),
			'position'        => 20,
		) );
	}
}

add_action( 'plugins_loaded', function() {
	if ( is_admin() && class_exists( 'Gawao_Auditor_Admin_UI' ) ) {
		Gawao_Auditor_Admin_UI::init();
	}
} );
