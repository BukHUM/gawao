<?php
/**
 * Uninstall routine for Gawao Lite Video & Embed Facade.
 *
 * Cleans options, post meta, transients, and cached local WebP thumbnails
 * when the administrator opted into data removal on uninstall.
 *
 * @package Gawao_Lite_Embed
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$gawao_le_settings = get_option( 'gawao_lite_embed_settings', array() );
$gawao_le_clean    = is_array( $gawao_le_settings ) && ! empty( $gawao_le_settings['delete_data_on_uninstall'] ) && '1' === (string) $gawao_le_settings['delete_data_on_uninstall'];

if ( $gawao_le_clean ) {
	delete_option( 'gawao_lite_embed_settings' );
	delete_option( 'gawao_lite_embed_migration_log' );

	delete_post_meta_by_key( '_gawao_lite_embed_watch_page' );
	delete_post_meta_by_key( '_gawao_lite_embed_schema_title' );
	delete_post_meta_by_key( '_gawao_lite_embed_schema_desc' );

	global $wpdb;
	if ( isset( $wpdb ) && $wpdb instanceof wpdb ) {
		$gawao_le_like_1 = $wpdb->esc_like( '_transient_gawao_le_' ) . '%';
		$gawao_le_like_2 = $wpdb->esc_like( '_transient_timeout_gawao_le_' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$gawao_le_like_1,
				$gawao_le_like_2
			)
		);
	}

	$gawao_le_uploads = wp_upload_dir();
	$gawao_le_dir     = trailingslashit( $gawao_le_uploads['basedir'] ) . 'gawao-video-thumbs';

	if ( is_dir( $gawao_le_dir ) ) {
		$gawao_le_files = scandir( $gawao_le_dir );
		if ( is_array( $gawao_le_files ) ) {
			foreach ( $gawao_le_files as $gawao_le_file ) {
				if ( '.' === $gawao_le_file || '..' === $gawao_le_file ) {
					continue;
				}
				$gawao_le_full = trailingslashit( $gawao_le_dir ) . $gawao_le_file;
				if ( is_file( $gawao_le_full ) ) {
					wp_delete_file( $gawao_le_full );
				}
			}
		}
		$gawao_le_remaining = scandir( $gawao_le_dir );
		if ( is_array( $gawao_le_remaining ) && count( $gawao_le_remaining ) <= 2 ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			rmdir( $gawao_le_dir );
		}
	}
}
