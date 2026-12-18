<?php
/**
 * Plugin Name: Gawao Review Box & Specs Table
 * Plugin URI: https://gawao.com
 * Description: Zero-JS Editorial Review Boxes, Multi-Axis 0–10 Scorecards, Pros & Cons, Buy If / Skip If Decision Matrix, Responsive Specs Tables, 2–3 Product Comparison Matrix, Google Pros/Cons Review JSON-LD Schema, and Native Gawao Link Page Affiliate Integration.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-review-box
 *
 * @package Gawao_Review_Box
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_REVIEW_BOX_VERSION', '1.0.0' );
define( 'GAWAO_REVIEW_BOX_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_REVIEW_BOX_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_REVIEW_BOX_BASENAME', plugin_basename( __FILE__ ) );
define( 'GAWAO_REVIEW_BOX_OPTION', 'gawao_review_box_settings' );

/**
 * Return default global plugin settings.
 *
 * @return array<string, string>
 */
function gawao_review_box_default_settings() {
	return array(
		'enable_post_metabox'     => '1',
		'auto_append_post_review' => 'none',
		'schema_mode'             => 'auto',
		'accent_color'            => '#1a73e8',
		'default_currency'        => 'THB',
		'default_disclosure_type' => 'affiliate',
		'custom_disclosure_text'  => '',
		'delete_on_uninstall'     => '0',
	);
}

/**
 * Retrieve merged global plugin settings.
 *
 * @return array<string, string>
 */
function gawao_review_box_get_settings() {
	$defaults = gawao_review_box_default_settings();
	$saved    = get_option( GAWAO_REVIEW_BOX_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, $defaults );
}

require_once GAWAO_REVIEW_BOX_DIR . 'includes/class-review-i18n.php';
require_once GAWAO_REVIEW_BOX_DIR . 'includes/class-review-cpt.php';
require_once GAWAO_REVIEW_BOX_DIR . 'includes/class-review-renderer.php';
require_once GAWAO_REVIEW_BOX_DIR . 'includes/class-review-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_REVIEW_BOX_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-review-box',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_REVIEW_BOX_VERSION,
		'name'            => 'Gawao Review Box & Specs Table',
		'menu_title'      => 'Review Box',
		'menu_slug'       => 'gawao-review-box',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Review_Admin', 'render_admin_page' ),
		'position'        => 120,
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
				'Gawao Review Box & Specs Table',
				'Gawao Review Box',
				'manage_options',
				'gawao-review-box',
				array( 'Gawao_Review_Admin', 'render_admin_page' )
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
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=gawao-review-box' ) ),
			esc_html__( 'Settings', 'gawao-review-box' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Initialize default settings and register CPT cleanly on activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( GAWAO_REVIEW_BOX_OPTION, false ) ) {
			add_option( GAWAO_REVIEW_BOX_OPTION, gawao_review_box_default_settings() );
		}
		Gawao_Review_CPT::register_post_type();
		flush_rewrite_rules();
	}
);

/**
 * Flush rewrite rules cleanly on deactivation.
 */
register_deactivation_hook(
	__FILE__,
	function () {
		flush_rewrite_rules();
	}
);

/**
 * Boot plugin subsystems.
 */
add_action(
	'plugins_loaded',
	function () {
		Gawao_Review_CPT::init();
		Gawao_Review_Renderer::init();
		if ( is_admin() ) {
			Gawao_Review_Admin::init();
		}
	},
	10
);
