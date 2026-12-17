<?php
/**
 * Plugin Name: Gawao Timeline
 * Plugin URI: https://gawao.com
 * Description: Fast, zero-bloat vertical, compact & horizontal timelines, product roadmaps, changelogs, dynamic blog post timelines, Gutenberg block, JSON-LD Schema, and 1-click Cool Timeline migration — 100% free with zero FontAwesome or jQuery bloat.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * Text Domain: gawao-timeline
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_TIMELINE_VERSION', '1.0.1' );
define( 'GAWAO_TIMELINE_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_TIMELINE_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_TIMELINE_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_TIMELINE_DIR . 'includes/class-timeline-i18n.php';
require_once GAWAO_TIMELINE_DIR . 'includes/class-timeline-icons.php';
require_once GAWAO_TIMELINE_DIR . 'includes/class-timeline-cpt.php';
require_once GAWAO_TIMELINE_DIR . 'includes/class-timeline-frontend.php';
require_once GAWAO_TIMELINE_DIR . 'includes/class-timeline-migrator.php';
require_once GAWAO_TIMELINE_DIR . 'includes/class-timeline-admin.php';

require_once GAWAO_TIMELINE_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-timeline',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_TIMELINE_VERSION,
		'name'            => 'Gawao Timeline',
		'menu_title'      => 'Timeline',
		'menu_slug'       => 'gawao-timeline',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Timeline_Admin', 'render_admin_page' ),
		'position'        => 40,
	)
);

/**
 * Add Settings action link on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function gawao_timeline_plugin_action_links( $links ) {
	$settings_url  = admin_url( 'admin.php?page=gawao-timeline' );
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( $settings_url ),
		esc_html( Gawao_Timeline_I18n::t( 'Settings' ) )
	);
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . GAWAO_TIMELINE_BASENAME, 'gawao_timeline_plugin_action_links' );

/**
 * Boot Gawao Timeline subsystems.
 */
function gawao_timeline_boot() {
	Gawao_Timeline_CPT::init();
	Gawao_Timeline_Frontend::init();
	if ( is_admin() ) {
		Gawao_Timeline_Admin::init();
	}
}
add_action( 'plugins_loaded', 'gawao_timeline_boot', 10 );

/**
 * Register CPT & flush rewrite rules cleanly on activation.
 */
function gawao_timeline_activate() {
	Gawao_Timeline_CPT::register_post_type_and_taxonomy();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'gawao_timeline_activate' );
