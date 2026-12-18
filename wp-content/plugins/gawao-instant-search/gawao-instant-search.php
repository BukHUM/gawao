<?php
/**
 * Plugin Name: Gawao Instant Search (Ctrl+K)
 * Plugin URI: https://gawao.com
 * Description: Zero-DB instant Command Palette search (Ctrl+K / Cmd+K) powered by per-language static JSON indexes (Polylang & WPML ready), diacritic-smart client ranking (< 5 ms), zero jQuery, zero guest cookies (CF-Cache HIT safe), and < 9 KB frontend footprint.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-instant-search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_INSTANT_SEARCH_VERSION', '1.0.0' );
define( 'GAWAO_INSTANT_SEARCH_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_INSTANT_SEARCH_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_INSTANT_SEARCH_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_INSTANT_SEARCH_DIR . 'includes/class-search-i18n.php';
require_once GAWAO_INSTANT_SEARCH_DIR . 'includes/class-search-indexer.php';
require_once GAWAO_INSTANT_SEARCH_DIR . 'includes/class-search-frontend.php';
require_once GAWAO_INSTANT_SEARCH_DIR . 'includes/class-search-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_INSTANT_SEARCH_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-instant-search',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_INSTANT_SEARCH_VERSION,
		'name'            => 'Gawao Instant Search (Ctrl+K)',
		'menu_title'      => 'Instant Search',
		'menu_slug'       => 'gawao-instant-search',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Search_Admin', 'render_admin_page' ),
		'position'        => 110,
	)
);

/**
 * Fallback submenu under Settings (`options-general.php`) if Gawao_Suite_Core is unavailable.
 */
add_action(
	'admin_menu',
	function () {
		if ( ! class_exists( 'Gawao_Suite_Core' ) ) {
			add_options_page(
				'Gawao Instant Search (Ctrl+K)',
				'Instant Search (Ctrl+K)',
				'manage_options',
				'gawao-instant-search',
				array( 'Gawao_Search_Admin', 'render_admin_page' )
			);
		}
	},
	20
);

/**
 * Add quick "Settings" link on the Plugins list screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$page_url      = class_exists( 'Gawao_Suite_Core' )
			? admin_url( 'admin.php?page=gawao-instant-search' )
			: admin_url( 'options-general.php?page=gawao-instant-search' );
		$label         = Gawao_Search_I18n::admin( 'settings_link' );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $page_url ),
			esc_html( $label )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Initialize defaults and static JSON index directory on activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_Search_Indexer::OPTION_SETTINGS, false ) ) {
			add_option( Gawao_Search_Indexer::OPTION_SETTINGS, Gawao_Search_Indexer::get_default_settings() );
		}
		Gawao_Search_Indexer::ensure_index_dir();
		if ( Gawao_Search_Indexer::estimate_published_count() < 500 ) {
			Gawao_Search_Indexer::rebuild_all();
		} else {
			Gawao_Search_Indexer::schedule_rebuild( 5 );
		}
	}
);

/**
 * Clear pending background rebuild cron on deactivation.
 */
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( Gawao_Search_Indexer::CRON_HOOK );
	}
);

Gawao_Search_Indexer::init();
Gawao_Search_Frontend::init();
Gawao_Search_Admin::init();
