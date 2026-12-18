<?php
/**
 * Uninstall handler for Gawao Review Box & Specs Table.
 *
 * Removes plugin options, `gawao_review` posts, and `_gawao_review_*` postmeta
 * ONLY when the administrator explicitly enabled `delete_on_uninstall` in Settings.
 *
 * @package Gawao_Review_Box
 * @since   1.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$gawao_rb_settings = get_option( 'gawao_review_box_settings', array() );

if ( is_array( $gawao_rb_settings ) && isset( $gawao_rb_settings['delete_on_uninstall'] ) && '1' === (string) $gawao_rb_settings['delete_on_uninstall'] ) {
	global $wpdb;

	// Delete all reusable `gawao_review` CPT posts and their postmeta cleanly.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$gawao_rb_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s",
			'gawao_review'
		)
	);

	if ( is_array( $gawao_rb_ids ) ) {
		foreach ( $gawao_rb_ids as $gawao_rb_post_id ) {
			wp_delete_post( (int) $gawao_rb_post_id, true );
		}
	}

	// Delete per-post `_gawao_review_*` and migration marker meta keys via prepared SQL.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->postmeta} WHERE meta_key IN (%s, %s, %s, %s, %s)",
			'_gawao_review_data',
			'_gawao_review_enabled',
			'_gawao_review_score',
			'_gawao_review_demo_key',
			'_gawao_migrated_wp_review'
		)
	);

	delete_option( 'gawao_review_box_settings' );
}
