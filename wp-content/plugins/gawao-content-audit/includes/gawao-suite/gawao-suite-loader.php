<?php
/**
 * Gawao Suite — Version-Safe Loader
 *
 * Bundled inside every Gawao plugin under `includes/gawao-suite/`.
 * Multiple active Gawao plugins register their bundled core path & version;
 * at `plugins_loaded` priority 5, ONLY the highest semver core is loaded.
 *
 * @package Gawao_Suite
 * @version 1.0.7
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $GLOBALS['gawao_suite_candidates'] ) ) {
	$GLOBALS['gawao_suite_candidates'] = array();
}
if ( ! isset( $GLOBALS['gawao_suite_products'] ) ) {
	$GLOBALS['gawao_suite_products'] = array();
}

if ( ! function_exists( 'gawao_suite_register_core' ) ) {
	/**
	 * Register a bundled copy of Gawao Suite Core.
	 *
	 * @param string $version Semver of bundled Gawao Suite Core.
	 * @param string $dir     Absolute directory path containing `class-gawao-suite-core.php`.
	 */
	function gawao_suite_register_core( $version, $dir ) {
		$GLOBALS['gawao_suite_candidates'][ $version ] = rtrim( $dir, '/\\' );
	}
}

if ( ! function_exists( 'gawao_suite_register_product' ) ) {
	/**
	 * Register an active Gawao plugin into the unified Gawao menu, Suite Hub, and GitHub Auto-Updater.
	 *
	 * @param array $args {
	 *     @type string   $slug            Product slug matching catalog.json (e.g. 'gawao-user-avatar').
	 *     @type string   $plugin_file     Plugin basename (`plugin_basename( __FILE__ )`).
	 *     @type string   $version         Installed version string.
	 *     @type string   $name            Full product name.
	 *     @type string   $menu_title      Short submenu title under `Gawao`.
	 *     @type string   $menu_slug       wp-admin page slug (e.g. 'gawao-user-avatar').
	 *     @type string   $capability      Required capability (default 'manage_options').
	 *     @type callable $render_callback Callback rendering the plugin's admin page.
	 *     @type int      $position        Submenu sort order (default 20).
	 * }
	 */
	function gawao_suite_register_product( array $args ) {
		if ( empty( $args['slug'] ) ) {
			return;
		}
		$GLOBALS['gawao_suite_products'][ $args['slug'] ] = $args;

		if ( class_exists( 'Gawao_Suite_Core', false ) ) {
			Gawao_Suite_Core::sync_registered_products();
		}
	}
}

if ( ! has_action( 'plugins_loaded', 'gawao_suite_boot_highest_core' ) ) {
	/**
	 * Boot only the newest bundled Gawao_Suite_Core across all active plugins.
	 */
	function gawao_suite_boot_highest_core() {
		if ( class_exists( 'Gawao_Suite_Core', false ) || empty( $GLOBALS['gawao_suite_candidates'] ) ) {
			return;
		}

		$candidates = $GLOBALS['gawao_suite_candidates'];
		uksort( $candidates, 'version_compare' );
		$best_dir  = end( $candidates );
		$core_file = $best_dir . '/class-gawao-suite-core.php';

		if ( file_exists( $core_file ) ) {
			require_once $core_file;
			if ( class_exists( 'Gawao_Suite_Core', false ) ) {
				Gawao_Suite_Core::init();
			}
		}
	}
	add_action( 'plugins_loaded', 'gawao_suite_boot_highest_core', 5 );
}

// Register this copy automatically when required.
gawao_suite_register_core( '1.0.7', __DIR__ );
