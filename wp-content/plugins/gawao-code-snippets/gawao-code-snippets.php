<?php
/**
 * Plugin Name: Gawao Code Snippets & Safe Header/Footer
 * Plugin URI: https://gawao.com
 * Description: Zero-bloat PHP, JS, CSS & HTML snippets manager with Auto Panic Safe-Mode recovery shield, clean Global Header/Body/Footer scripts (with 1-click Admin exclusion), 10 built-in WordPress performance/security tweaks, and 1-Click Code Snippets & WPCode migration.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 6.9
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-code-snippets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_SNIPPETS_VERSION', '1.0.0' );
define( 'GAWAO_SNIPPETS_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_SNIPPETS_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_SNIPPETS_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_SNIPPETS_DIR . 'includes/class-snippets-i18n.php';
require_once GAWAO_SNIPPETS_DIR . 'includes/class-snippets-db.php';
require_once GAWAO_SNIPPETS_DIR . 'includes/class-snippets-runner.php';
require_once GAWAO_SNIPPETS_DIR . 'includes/class-snippets-tweaks.php';
require_once GAWAO_SNIPPETS_DIR . 'includes/class-snippets-migrator.php';
require_once GAWAO_SNIPPETS_DIR . 'includes/class-snippets-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_SNIPPETS_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-code-snippets',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_SNIPPETS_VERSION,
		'name'            => 'Gawao Code Snippets & Safe Header/Footer',
		'menu_title'      => 'Code Snippets',
		'menu_slug'       => 'gawao-code-snippets',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Snippets_Admin', 'render_admin_page' ),
		'position'        => 80,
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
				'Gawao Code Snippets & Safe Header/Footer',
				'Code Snippets',
				'manage_options',
				'gawao-code-snippets',
				array( 'Gawao_Snippets_Admin', 'render_admin_page' )
			);
		}
	},
	20
);

/**
 * Add quick "Settings" link on the WordPress Plugins list screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=gawao-code-snippets' ) ),
			esc_html( 'Settings' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Create `{$wpdb->prefix}gawao_snippets` table via `dbDelta` and initialize default options on activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		Gawao_Snippets_DB::install_table();

		if ( false === get_option( Gawao_Snippets_DB::HF_OPTION_KEY, false ) ) {
			add_option( Gawao_Snippets_DB::HF_OPTION_KEY, Gawao_Snippets_DB::get_hf_settings(), '', true );
		}
		if ( false === get_option( Gawao_Snippets_DB::TWEAKS_OPTION_KEY, false ) ) {
			add_option( Gawao_Snippets_DB::TWEAKS_OPTION_KEY, Gawao_Snippets_Tweaks::get_defaults(), '', true );
		}
	}
);

Gawao_Snippets_Runner::init();
Gawao_Snippets_Tweaks::init();
Gawao_Snippets_Admin::init();
