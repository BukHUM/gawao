<?php
/**
 * Uninstall handler for Gawao Local WebP & Media Cleaner.
 *
 * Safely restores any attachments still parked in Quarantine back to their original
 * `/wp-content/uploads/` paths so no broken media records remain, removes empty vault
 * guard files using `wp_delete_file()`, and deletes plugin options.
 *
 * @package Gawao_Media_Optimizer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-media-i18n.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-webp-converter.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-media-cleaner.php';

// 1. Restore any attachments currently in Quarantine so the user never loses parked files on uninstall.
$quarantined = Gawao_Media_Cleaner::get_quarantined_items();
if ( ! empty( $quarantined ) ) {
	foreach ( $quarantined as $item ) {
		if ( ! empty( $item['id'] ) ) {
			Gawao_Media_Cleaner::restore_attachment( (int) $item['id'] );
		}
	}
}

// 2. Remove `.htaccess` and `index.php` inside `/uploads/gawao-media-quarantine/` if empty.
$vault_dir = Gawao_Media_Cleaner::get_quarantine_base_dir();
if ( is_dir( $vault_dir ) ) {
	$guard_files = array(
		trailingslashit( $vault_dir ) . '.htaccess',
		trailingslashit( $vault_dir ) . 'index.php',
	);
	foreach ( $guard_files as $gf ) {
		if ( file_exists( $gf ) ) {
			wp_delete_file( $gf );
		}
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	@rmdir( $vault_dir );
}

// 3. Delete plugin options.
delete_option( Gawao_WebP_Converter::OPTION_KEY );
delete_option( Gawao_Media_Cleaner::SCAN_RESULTS_OPTION );
