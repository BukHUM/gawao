<?php
/**
 * Uninstall routine for Gawao Login Shield & 2FA.
 *
 * Cleans up plugin options, custom security log table, scheduled cron event,
 * ephemeral transients, and per-user 2FA metadata when uninstalled via WordPress Admin.
 *
 * @package Gawao_Login_Shield
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// 1. Unschedule daily log-pruning cron job.
$cron_ts = wp_next_scheduled( 'gawao_login_shield_daily_prune' );
if ( $cron_ts ) {
	wp_unschedule_event( $cron_ts, 'gawao_login_shield_daily_prune' );
}

// 2. Delete plugin options.
delete_option( 'gawao_login_shield_settings' );
delete_option( 'gawao_login_shield_db_version' );

// 3. Drop custom `{$wpdb->prefix}gawao_login_logs` table.
$logs_table = $wpdb->prefix . 'gawao_login_logs';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$logs_table}" );

// 4. Clean per-user TOTP 2FA metadata.
$meta_keys = array(
	'_gls_totp_enabled',
	'_gls_totp_secret',
	'_gls_totp_pending_secret',
	'_gls_totp_backup_codes',
	'_gls_totp_last_slice',
	'_gls_totp_enabled_at',
);

foreach ( $meta_keys as $meta_key ) {
	delete_metadata( 'user', 0, $meta_key, '', true );
}

// 5. Remove active plugin transients from options table.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_gls_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_gls_' ) . '%'
	)
);
