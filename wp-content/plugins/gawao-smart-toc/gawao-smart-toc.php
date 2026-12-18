<?php
/**
 * Plugin Name: Gawao Smart TOC & Reading Progress
 * Plugin URI: https://gawao.com
 * Description: Zero-jQuery, edge-cache-safe Table of Contents & GPU Reading Progress Bar with 9-language auto-title, multilingual clean anchors, Inline Collapsible Card, Smart Floating Pill Drawer with ScrollSpy, and 1-Click Easy TOC / LuckyWP migration.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-smart-toc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_SMART_TOC_VERSION', '1.0.0' );
define( 'GAWAO_SMART_TOC_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_SMART_TOC_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_SMART_TOC_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_SMART_TOC_DIR . 'includes/class-toc-i18n.php';
require_once GAWAO_SMART_TOC_DIR . 'includes/class-toc-engine.php';
require_once GAWAO_SMART_TOC_DIR . 'includes/class-toc-migrator.php';
require_once GAWAO_SMART_TOC_DIR . 'includes/class-toc-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_SMART_TOC_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-smart-toc',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_SMART_TOC_VERSION,
		'name'            => 'Gawao Smart TOC & Reading Progress',
		'menu_title'      => 'Smart TOC',
		'menu_slug'       => 'gawao-smart-toc',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_TOC_Admin', 'render_admin_page' ),
		'position'        => 70,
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
				'Gawao Smart TOC & Reading Progress',
				'Smart TOC',
				'manage_options',
				'gawao-smart-toc',
				array( 'Gawao_TOC_Admin', 'render_admin_page' )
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
		$label         = Gawao_TOC_I18n::t( 'action_settings' );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=gawao-smart-toc' ) ),
			esc_html( $label )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Initialize default options on plugin activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_TOC_Engine::OPTION_KEY, false ) ) {
			add_option( Gawao_TOC_Engine::OPTION_KEY, Gawao_TOC_Engine::get_default_settings() );
		}
	}
);

Gawao_TOC_Engine::init();
Gawao_TOC_Migrator::init();
Gawao_TOC_Admin::init();
