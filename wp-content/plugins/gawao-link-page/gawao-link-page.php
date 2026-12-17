<?php
/**
 * Plugin Name: Gawao Link Page
 * Plugin URI: https://gawao.com
 * Description: Modern Resource Directory, Link-in-Bio Hub, Async Local WebP Screenshot & Metadata Auto-Fetcher, Broken Link Health Checker, and Privacy-First Click Analytics for Gawao Suite.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-links
 *
 * @package Gawao_Link_Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_LINK_PAGE_VERSION', '1.0.1' );
define( 'GAWAO_LINK_PAGE_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_LINK_PAGE_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_LINK_PAGE_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_LINK_PAGE_DIR . 'includes/class-link-i18n.php';
require_once GAWAO_LINK_PAGE_DIR . 'includes/class-link-cpt.php';
require_once GAWAO_LINK_PAGE_DIR . 'includes/class-link-fetcher.php';
require_once GAWAO_LINK_PAGE_DIR . 'includes/class-link-tracker.php';
require_once GAWAO_LINK_PAGE_DIR . 'includes/class-link-frontend.php';
require_once GAWAO_LINK_PAGE_DIR . 'includes/class-link-admin.php';

// Register into unified Gawao Suite Core (menu, Suite Dashboard & GitHub Auto-Updater).
require_once GAWAO_LINK_PAGE_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-link-page',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_LINK_PAGE_VERSION,
		'name'            => 'Gawao Link Page',
		'menu_title'      => 'Link Page',
		'menu_slug'       => 'gawao-link-page',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Link_Admin', 'render_admin_page' ),
		'position'        => 35,
	)
);

/**
 * Add `Settings` quick link on the WordPress Plugins table.
 *
 * @param string[] $links Existing plugin action links.
 * @return string[]
 */
function gawao_link_page_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=gawao-link-page' ) ) . '">' . esc_html__( 'Settings', 'gawao-links' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'gawao_link_page_action_links' );

/**
 * Plugin activation: register CPT & `/go/<slug>` rewrite rules, flush permalinks,
 * prepare `uploads/gawao-links/` folder, and schedule weekly broken-link health check.
 */
function gawao_link_page_activate() {
	Gawao_Link_CPT::register_post_type_and_taxonomy();
	Gawao_Link_Tracker::register_rewrite_rules();
	flush_rewrite_rules();

	Gawao_Link_Fetcher::ensure_upload_dir();

	if ( ! wp_next_scheduled( Gawao_Link_Fetcher::CRON_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', Gawao_Link_Fetcher::CRON_HOOK );
	}
}
register_activation_hook( __FILE__, 'gawao_link_page_activate' );

/**
 * Plugin deactivation: unschedule cron and flush rewrite rules cleanly.
 */
function gawao_link_page_deactivate() {
	wp_clear_scheduled_hook( Gawao_Link_Fetcher::CRON_HOOK );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'gawao_link_page_deactivate' );

// Boot plugin components.
Gawao_Link_CPT::init();
Gawao_Link_Fetcher::init();
Gawao_Link_Tracker::init();
Gawao_Link_Frontend::init();
Gawao_Link_Admin::init();
