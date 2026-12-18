<?php
/**
 * Uninstall handler for Gawao Cookie Consent (GDPR & PDPA).
 *
 * Preserves legal Proof-of-Consent & DSAR records unless the administrator
 * explicitly enabled "Delete all plugin data & logs on uninstall".
 *
 * @package Gawao_Cookie_Consent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'gawao_cookie_consent_settings', array() );
$clean    = is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] ) && '1' === (string) $settings['delete_on_uninstall'];

wp_clear_scheduled_hook( 'gawao_cookie_consent_daily_prune' );

if ( $clean ) {
	global $wpdb;

	delete_option( 'gawao_cookie_consent_settings' );
	delete_option( 'gawao_cookie_consent_inventory' );
	delete_option( 'gawao_cookie_consent_db_version' );
	delete_option( 'gawao_cookie_consent_last_scan' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}gawao_consent_logs" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}gawao_dsar_requests" );
}
