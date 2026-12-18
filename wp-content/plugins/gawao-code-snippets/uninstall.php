<?php
/**
 * Uninstall handler for Gawao Code Snippets & Safe Header/Footer.
 *
 * Always removes runtime cache options. Drops the custom snippets table and
 * saved settings only if the administrator explicitly enabled Clean Uninstall.
 *
 * @package Gawao_Code_Snippets
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gawao_snippets_active_cache' );

if ( '1' === (string) get_option( 'gawao_snippets_clean_uninstall', '0' ) ) {
	global $wpdb;
	$table = $wpdb->prefix . 'gawao_snippets';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );

	delete_option( 'gawao_snippets_db_version' );
	delete_option( 'gawao_snippets_hf_settings' );
	delete_option( 'gawao_snippets_tweaks' );
	delete_option( 'gawao_snippets_clean_uninstall' );
}
