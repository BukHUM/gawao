<?php
/**
 * Uninstall Gawao Instant Search (Ctrl+K)
 *
 * Cleans plugin options, scheduled cron hooks, and static JSON index files
 * inside `wp-content/uploads/gawao-search/` using `wp_delete_file()`.
 *
 * @package Gawao_Instant_Search
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gawao_instant_search_settings' );
delete_option( 'gawao_instant_search_index_meta' );
wp_clear_scheduled_hook( 'gawao_instant_search_cron_rebuild' );

$uploads = wp_upload_dir();
if ( ! empty( $uploads['basedir'] ) ) {
	$search_dir = trailingslashit( $uploads['basedir'] ) . 'gawao-search';
	if ( is_dir( $search_dir ) ) {
		$patterns = array(
			trailingslashit( $search_dir ) . '*.json',
			trailingslashit( $search_dir ) . 'index.php',
		);
		foreach ( $patterns as $pattern ) {
			$matched = glob( $pattern );
			if ( is_array( $matched ) ) {
				foreach ( $matched as $file_path ) {
					if ( is_file( $file_path ) ) {
						wp_delete_file( $file_path );
					}
				}
			}
		}

		// Remove directory if empty via WP_Filesystem.
		$remaining = glob( trailingslashit( $search_dir ) . '*' );
		if ( is_array( $remaining ) && empty( $remaining ) ) {
			if ( ! function_exists( 'WP_Filesystem' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			if ( function_exists( 'WP_Filesystem' ) && WP_Filesystem() ) {
				global $wp_filesystem;
				if ( $wp_filesystem ) {
					$wp_filesystem->rmdir( $search_dir, false );
				}
			}
		}
	}
}
