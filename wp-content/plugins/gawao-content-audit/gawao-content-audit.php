<?php
/**
 * Plugin Name: Gawao SEO Content Audit
 * Plugin URI: https://gawao.com
 * Description: Track Google Search Console index status and 28-day search traffic per post, identify zombie/unindexed posts, run 1-click SEO actions (Noindex, Draft, GSC Inspect), and get Gemini AI content improvement recommendations.
 * Version: 1.3.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: กาเหว่า
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * Text Domain: gawao-audit
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_AUDIT_VERSION', '1.3.0' );
define( 'GAWAO_AUDIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_AUDIT_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_AUDIT_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Register custom WP-Cron intervals for drip URL inspection.
 */
add_filter( 'cron_schedules', function( $schedules ) {
	if ( ! isset( $schedules['gawao_15min'] ) ) {
		$schedules['gawao_15min'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => 'Every 15 Minutes (Gawao Content Audit)',
		);
	}
	if ( ! isset( $schedules['gawao_6hours'] ) ) {
		$schedules['gawao_6hours'] = array(
			'interval' => 6 * HOUR_IN_SECONDS,
			'display'  => 'Every 6 Hours (Gawao Content Audit)',
		);
	}
	return $schedules;
} );

/**
 * Load plugin classes only when needed (Admin, WP-Cron, or WP-CLI) — zero frontend overhead.
 */
function gawao_audit_load_dependencies() {
	require_once GAWAO_AUDIT_DIR . 'includes/class-audit-i18n.php';
	require_once GAWAO_AUDIT_DIR . 'includes/class-audit-repository.php';
	require_once GAWAO_AUDIT_DIR . 'includes/class-gsc-client.php';
	require_once GAWAO_AUDIT_DIR . 'includes/class-ai-advisor.php';
	if ( is_admin() ) {
		require_once GAWAO_AUDIT_DIR . 'includes/class-admin-ui.php';
	}
}

if ( is_admin() || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	gawao_audit_load_dependencies();
}

/**
 * Sync WP-Cron schedules with saved plugin settings.
 */
function gawao_audit_reschedule_crons() {
	$allowed_schedules = array( 'gawao_15min', 'hourly', 'gawao_6hours', 'twicedaily', 'daily' );
	$schedule          = (string) get_option( 'gawao_audit_cron_schedule', 'hourly' );
	if ( ! in_array( $schedule, $allowed_schedules, true ) ) {
		$schedule = 'hourly';
	}
	$enabled = '1' === (string) get_option( 'gawao_audit_cron_enabled', '1' );

	// 1. Daily 28d Search Analytics sync
	if ( $enabled ) {
		if ( ! wp_next_scheduled( 'gawao_audit_daily_sync' ) ) {
			wp_schedule_event( time() + 600, 'daily', 'gawao_audit_daily_sync' );
		}
	} else {
		wp_clear_scheduled_hook( 'gawao_audit_daily_sync' );
	}

	// 2. Flexible Drip Auto-Inspect (+ optional Auto-Submit Indexing)
	$current_event = function_exists( 'wp_get_scheduled_event' ) ? wp_get_scheduled_event( 'gawao_audit_auto_inspect' ) : false;
	if ( ! $enabled ) {
		wp_clear_scheduled_hook( 'gawao_audit_auto_inspect' );
	} elseif ( ! $current_event || ( isset( $current_event->schedule ) && $current_event->schedule !== $schedule ) ) {
		wp_clear_scheduled_hook( 'gawao_audit_auto_inspect' );
		wp_schedule_event( time() + 180, $schedule, 'gawao_audit_auto_inspect' );
	}
}

/**
 * Activation: create custom table & schedule WP-Cron jobs.
 */
function gawao_audit_activate() {
	gawao_audit_load_dependencies();
	Gawao_Audit_Repository::create_table();
	gawao_audit_reschedule_crons();
}
register_activation_hook( __FILE__, 'gawao_audit_activate' );

/**
 * Deactivation: clear scheduled cron events.
 */
function gawao_audit_deactivate() {
	wp_clear_scheduled_hook( 'gawao_audit_daily_sync' );
	wp_clear_scheduled_hook( 'gawao_audit_auto_inspect' );
}
register_deactivation_hook( __FILE__, 'gawao_audit_deactivate' );

/**
 * Daily background sync: refresh GSC 28d search traffic metrics.
 */
function gawao_audit_run_daily_cron() {
	gawao_audit_load_dependencies();
	if ( '1' !== (string) get_option( 'gawao_audit_cron_enabled', '1' ) ) {
		return;
	}
	$gsc = new Gawao_Audit_GSC_Client();
	if ( ! $gsc->is_configured() ) {
		return;
	}
	$gsc->sync_analytics_to_db( 28 );
}
add_action( 'gawao_audit_daily_sync', 'gawao_audit_run_daily_cron' );

/**
 * Scheduled Drip Auto-Inspect + optional Smart Auto-Submit Indexing.
 * Protected by a 2-minute lock transient so overlapping runs cannot happen.
 *
 * @return array<string, mixed>
 */
function gawao_audit_run_auto_inspect_batch() {
	gawao_audit_load_dependencies();
	if ( get_transient( 'gawao_audit_cron_lock' ) ) {
		return array( 'skipped' => true, 'note' => 'Another batch is already running.' );
	}
	set_transient( 'gawao_audit_cron_lock', 1, 120 );

	$summary = array(
		'ran_at'    => current_time( 'mysql' ),
		'inspected' => 0,
		'submitted' => 0,
		'errors'    => 0,
		'note'      => '',
	);

	try {
		$gsc = new Gawao_Audit_GSC_Client();
		if ( ! $gsc->is_configured() ) {
			$summary['note'] = 'GSC not configured.';
			update_option( 'gawao_audit_last_cron_run', $summary, false );
			return $summary;
		}

		$batch_size  = min( max( 5, absint( get_option( 'gawao_audit_cron_batch_size', 15 ) ) ), 50 );
		$inspect_res = $gsc->inspect_stale_batch( $batch_size );
		$summary['inspected'] = (int) ( $inspect_res['inspected'] ?? 0 );
		$summary['errors']   += count( $inspect_res['errors'] ?? array() );

		// Optional Smart Auto-Submit to Google Web Search Indexing API for unindexed posts
		if ( '1' === (string) get_option( 'gawao_audit_auto_submit_enabled', '0' ) ) {
			$submit_res           = $gsc->auto_submit_unindexed_batch( $batch_size );
			$summary['submitted'] = (int) ( $submit_res['submitted'] ?? 0 );
			$summary['errors']   += count( $submit_res['errors'] ?? array() );
			if ( ! empty( $submit_res['errors'] ) ) {
				$summary['note'] = (string) $submit_res['errors'][0];
			}
		}

		if ( '' === $summary['note'] && ! empty( $inspect_res['errors'] ) ) {
			$summary['note'] = (string) $inspect_res['errors'][0];
		}

		update_option( 'gawao_audit_last_cron_run', $summary, false );
	} finally {
		delete_transient( 'gawao_audit_cron_lock' );
	}

	return $summary;
}
add_action( 'gawao_audit_auto_inspect', function() {
	if ( '1' === (string) get_option( 'gawao_audit_cron_enabled', '1' ) ) {
		gawao_audit_run_auto_inspect_batch();
	}
} );

/**
 * Ensure DB table & cron schedules are upgraded cleanly if files were uploaded directly.
 */
add_action( 'admin_init', function() {
	if ( get_option( 'gawao_audit_db_version' ) !== GAWAO_AUDIT_VERSION ) {
		Gawao_Audit_Repository::create_table();
		gawao_audit_reschedule_crons();
	}
} );

/**
 * Evaluate WP-Cron configuration & schedule health without making blocking HTTP requests on page load.
 *
 * @return array<string, mixed>
 */
function gawao_audit_get_cron_health() {
	$enabled        = '1' === (string) get_option( 'gawao_audit_cron_enabled', '1' );
	$disable_const  = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
	$alt_const      = defined( 'ALTERNATE_WP_CRON' ) && ALTERNATE_WP_CRON;
	$next_auto      = wp_next_scheduled( 'gawao_audit_auto_inspect' );
	$next_daily     = wp_next_scheduled( 'gawao_audit_daily_sync' );
	$overdue        = ( $enabled && $next_auto && ( $next_auto < time() - 900 ) );
	$cron_url       = site_url( 'wp-cron.php?doing_wp_cron' );
	$server_cmd     = '*/15 * * * * curl -s "' . $cron_url . '" >/dev/null 2>&1';

	$status = 'ok';
	if ( ! $enabled ) {
		$status = 'disabled';
	} elseif ( $disable_const ) {
		$status = 'external';
	} elseif ( $overdue || ! $next_auto ) {
		$status = 'warn';
	}

	return array(
		'status'        => $status,
		'enabled'       => $enabled,
		'disable_const' => $disable_const,
		'alt_const'     => $alt_const,
		'next_auto'     => $next_auto,
		'next_daily'    => $next_daily,
		'overdue'       => $overdue,
		'cron_url'      => $cron_url,
		'server_cmd'    => $server_cmd,
	);
}

/**
 * Perform a live HTTP loopback test against wp-cron.php to verify it is reachable and unblocked.
 *
 * @return array{ok: bool, message: string, http_code: int}
 */
function gawao_audit_ping_wp_cron() {
	$url      = add_query_arg( 'doing_wp_cron', sprintf( '%.22F', microtime( true ) ), site_url( 'wp-cron.php' ) );
	$response = wp_remote_post(
		$url,
		array(
			'timeout'   => 10,
			'blocking'  => true,
			'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
			'headers'   => array( 'Cache-Control' => 'no-cache' ),
		)
	);

	if ( is_wp_error( $response ) ) {
		$err = $response->get_error_message();
		$tpl = class_exists( 'Gawao_Audit_I18n' )
			? Gawao_Audit_I18n::t( 'Could not reach wp-cron.php (%s) — please set up a Server Cron on your hosting panel.' )
			: 'Could not reach wp-cron.php (%s) — please set up a Server Cron on your hosting panel.';
		return array( 'ok' => false, 'message' => sprintf( $tpl, $err ), 'http_code' => 0 );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code >= 200 && $code < 300 ) {
		$tpl = class_exists( 'Gawao_Audit_I18n' )
			? Gawao_Audit_I18n::t( 'wp-cron.php is reachable & ready (HTTP %d)!' )
			: 'wp-cron.php is reachable & ready (HTTP %d)!';
		$msg = sprintf( $tpl, $code );
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			$note = class_exists( 'Gawao_Audit_I18n' )
				? Gawao_Audit_I18n::t( 'Note: DISABLE_WP_CRON is true — make sure your Server Cron triggers it.' )
				: 'Note: DISABLE_WP_CRON is true — make sure your Server Cron triggers it.';
			$msg .= ' (' . $note . ')';
		}
		return array( 'ok' => true, 'message' => $msg, 'http_code' => $code );
	}

	$tpl = class_exists( 'Gawao_Audit_I18n' )
		? Gawao_Audit_I18n::t( 'wp-cron.php returned HTTP %d (possibly blocked by Firewall / Cloudflare / Basic Auth). Consider setting up a Server Cron.' )
		: 'wp-cron.php returned HTTP %d (possibly blocked by Firewall / Cloudflare / Basic Auth). Consider setting up a Server Cron.';
	return array( 'ok' => false, 'message' => sprintf( $tpl, $code ), 'http_code' => $code );
}

/**
 * Add quick Settings link on the WordPress Plugins page.
 */
add_filter( 'plugin_action_links_' . GAWAO_AUDIT_BASENAME, function( $links ) {
	$label = class_exists( 'Gawao_Audit_I18n' ) ? Gawao_Audit_I18n::t( 'Settings' ) : 'Settings';
	$url   = admin_url( 'admin.php?page=gawao-content-audit&tab=settings' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' );
	return $links;
} );

/**
 * Load standard WordPress .mo translations from /languages when available (for any WP locale).
 */
add_action( 'init', function() {
	if ( is_admin() ) {
		load_plugin_textdomain( 'gawao-audit', false, dirname( GAWAO_AUDIT_BASENAME ) . '/languages' );
	}
} );

/**
 * Load Gawao Suite Core (Unified Gawao menu, Suite Dashboard & GitHub Auto-Updater)
 * and initialize Admin UI on backend only (zero frontend overhead).
 */
if ( is_admin() || wp_doing_cron() ) {
	$gawao_suite_loader = __DIR__ . '/includes/gawao-suite/gawao-suite-loader.php';
	if ( file_exists( $gawao_suite_loader ) ) {
		require_once $gawao_suite_loader;
		gawao_suite_register_product( array(
			'slug'            => 'gawao-content-audit',
			'plugin_file'     => GAWAO_AUDIT_BASENAME,
			'version'         => GAWAO_AUDIT_VERSION,
			'name'            => 'Gawao SEO Content Audit',
			'menu_title'      => 'Content Audit',
			'menu_slug'       => 'gawao-content-audit',
			'capability'      => 'manage_options',
			'render_callback' => array( 'Gawao_Audit_Admin_UI', 'render_page' ),
			'position'        => 10,
		) );
	}
}

add_action( 'plugins_loaded', function() {
	if ( is_admin() && class_exists( 'Gawao_Audit_Admin_UI' ) ) {
		Gawao_Audit_Admin_UI::init();
	}
} );
