<?php
/**
 * Plugin Name: Gawao Local WebP & Media Cleaner
 * Plugin URI: https://gawao.com
 * Description: 100% local automatic WebP & AVIF converter, max-dimension upload resizer, EXIF/GPS metadata stripper, bulk existing media optimizer with content URL updating, and smart unused media scanner with 1-click restore quarantine. Zero cloud APIs and zero frontend bloat.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-media-optimizer
 *
 * @package Gawao_Media_Optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_MEDIA_OPT_VERSION', '1.0.0' );
define( 'GAWAO_MEDIA_OPT_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_MEDIA_OPT_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_MEDIA_OPT_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_MEDIA_OPT_DIR . 'includes/class-media-i18n.php';
require_once GAWAO_MEDIA_OPT_DIR . 'includes/class-webp-converter.php';
require_once GAWAO_MEDIA_OPT_DIR . 'includes/class-media-cleaner.php';
require_once GAWAO_MEDIA_OPT_DIR . 'includes/class-media-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_MEDIA_OPT_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-media-optimizer',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_MEDIA_OPT_VERSION,
		'name'            => 'Gawao Local WebP & Media Cleaner',
		'menu_title'      => 'Media Optimizer',
		'menu_slug'       => 'gawao-media-optimizer',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Media_Admin', 'render_admin_page' ),
		'position'        => 60,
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
				'Gawao Local WebP & Media Cleaner',
				'Media Optimizer',
				'manage_options',
				'gawao-media-optimizer',
				array( 'Gawao_Media_Admin', 'render_admin_page' )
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
			? admin_url( 'admin.php?page=gawao-media-optimizer' )
			: admin_url( 'options-general.php?page=gawao-media-optimizer' );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $page_url ),
			esc_html( Gawao_Media_I18n::t( 'settings_link' ) )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Initialize default options and secured `/uploads/gawao-media-quarantine/` directory on activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_WebP_Converter::OPTION_KEY, false ) ) {
			add_option( Gawao_WebP_Converter::OPTION_KEY, Gawao_WebP_Converter::get_default_settings() );
		}
		Gawao_Media_Cleaner::ensure_quarantine_dir();
	}
);

Gawao_WebP_Converter::init();
Gawao_Media_Cleaner::init();
Gawao_Media_Admin::init();
