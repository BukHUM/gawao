<?php
/**
 * Plugin Name: Gawao User Avatar
 * Plugin URI: https://gawao.com
 * Description: Zero-CDN local user avatars with interactive drag & zoom square cropper, automatic 512px & 128px WebP optimizer, 100% Gravatar privacy shield (GDPR/PDPA), Thai/CJK/Latin-aware Smart SVG Initials fallback, and 1-Click One User Avatar migration.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-avatar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_AVATAR_VERSION', '1.0.1' );
define( 'GAWAO_AVATAR_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_AVATAR_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_AVATAR_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_AVATAR_DIR . 'includes/class-avatar-i18n.php';
require_once GAWAO_AVATAR_DIR . 'includes/class-avatar-manager.php';
require_once GAWAO_AVATAR_DIR . 'includes/class-avatar-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_AVATAR_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-user-avatar',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_AVATAR_VERSION,
		'name'            => 'Gawao User Avatar',
		'menu_title'      => 'User Avatar',
		'menu_slug'       => 'gawao-user-avatar',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Avatar_Admin', 'render_settings_page' ),
		'position'        => 30,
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
				'Gawao User Avatar',
				'Gawao User Avatar',
				'manage_options',
				'gawao-user-avatar',
				array( 'Gawao_Avatar_Admin', 'render_settings_page' )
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
		$label         = Gawao_Avatar_I18n::t( 'tab_settings', Gawao_Avatar_I18n::get_lang( false ) );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=gawao-user-avatar' ) ),
			esc_html( '' !== $label ? 'Settings' : 'Settings' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Initialize default options and secured `/uploads/gawao-avatars/` directory on plugin activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_Avatar_Manager::OPTION_KEY, false ) ) {
			add_option( Gawao_Avatar_Manager::OPTION_KEY, Gawao_Avatar_Manager::get_default_settings() );
		}
		Gawao_Avatar_Manager::ensure_avatar_dir();
	}
);

Gawao_Avatar_Manager::init();
Gawao_Avatar_Admin::init();
