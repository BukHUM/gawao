<?php
/**
 * Plugin Name: Gawao Lite Video & Embed Facade
 * Plugin URI: https://gawao.com
 * Description: Ultra-fast <5 KB YouTube & Vimeo facade with GDPR/PDPA local WebP thumbnail proxy cache, interactive chapter timestamps, GSC-smart VideoObject JSON-LD schema controller, and 1-click WP YouTube Lyte migration.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-lite-embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_LITE_EMBED_VERSION', '1.0.0' );
define( 'GAWAO_LITE_EMBED_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_LITE_EMBED_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_LITE_EMBED_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_LITE_EMBED_DIR . 'includes/class-embed-i18n.php';
require_once GAWAO_LITE_EMBED_DIR . 'includes/class-thumb-cache.php';
require_once GAWAO_LITE_EMBED_DIR . 'includes/class-facade-renderer.php';
require_once GAWAO_LITE_EMBED_DIR . 'includes/class-embed-migrator.php';
require_once GAWAO_LITE_EMBED_DIR . 'includes/class-embed-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_LITE_EMBED_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-lite-embed',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_LITE_EMBED_VERSION,
		'name'            => 'Gawao Lite Video & Embed Facade',
		'menu_title'      => 'Lite Video',
		'menu_slug'       => 'gawao-lite-embed',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Lite_Embed_Admin', 'render_admin_page' ),
		'position'        => 90,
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
				'Gawao Lite Video & Embed Facade',
				'Lite Video',
				'manage_options',
				'gawao-lite-embed',
				array( 'Gawao_Lite_Embed_Admin', 'render_admin_page' )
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
			? admin_url( 'admin.php?page=gawao-lite-embed' )
			: admin_url( 'options-general.php?page=gawao-lite-embed' );
		$label         = Gawao_Lite_Embed_I18n::t( 'settings_link', Gawao_Lite_Embed_I18n::get_lang( false ) );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $page_url ),
			esc_html( '' !== $label ? $label : 'Settings' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Initialize default options and secured `/uploads/gawao-video-thumbs/` directory on plugin activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_Lite_Embed_Facade::OPTION_KEY, false ) ) {
			add_option( Gawao_Lite_Embed_Facade::OPTION_KEY, Gawao_Lite_Embed_Facade::get_default_settings() );
		}
		Gawao_Lite_Embed_Thumb_Cache::ensure_cache_dir();
	}
);

Gawao_Lite_Embed_Facade::init();
Gawao_Lite_Embed_Migrator::init();
Gawao_Lite_Embed_Admin::init();
