<?php
/**
 * Plugin Name: Gawao Interactive FAQ, Checklist & Quiz
 * Plugin URI: https://gawao.com
 * Description: Zero-cookie, edge-cache-safe (100% CF=HIT) 3-in-1 interactive content suite: Accessible FAQ Accordion + Live Filter + FAQPage JSON-LD Schema, Persistent localStorage Checklist, and Visual Product/Tool Finder Quiz (< 9 KB CSS+JS loaded conditionally).
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-interactive-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_INTERACTIVE_VERSION', '1.0.0' );
define( 'GAWAO_INTERACTIVE_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_INTERACTIVE_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_INTERACTIVE_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_INTERACTIVE_DIR . 'includes/class-ib-i18n.php';
require_once GAWAO_INTERACTIVE_DIR . 'includes/class-ib-faq.php';
require_once GAWAO_INTERACTIVE_DIR . 'includes/class-ib-checklist.php';
require_once GAWAO_INTERACTIVE_DIR . 'includes/class-ib-quiz.php';
require_once GAWAO_INTERACTIVE_DIR . 'includes/class-ib-admin.php';

// Gawao Suite Core integration (unified Gawao menu, Suite Dashboard & GitHub auto-updater).
require_once GAWAO_INTERACTIVE_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-interactive-blocks',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_INTERACTIVE_VERSION,
		'name'            => 'Gawao Interactive FAQ, Checklist & Quiz',
		'menu_title'      => 'FAQ & Quiz',
		'menu_slug'       => 'gawao-interactive-blocks',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Interactive_Admin', 'render_admin_page' ),
		'position'        => 130,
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
				'Gawao Interactive FAQ, Checklist & Quiz',
				'FAQ & Quiz',
				'manage_options',
				'gawao-interactive-blocks',
				array( 'Gawao_Interactive_Admin', 'render_admin_page' )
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
			esc_url( admin_url( 'admin.php?page=gawao-interactive-blocks' ) ),
			esc_html__( 'Settings', 'gawao-interactive-blocks' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Main Bootstrap & Conditional Asset Orchestrator.
 */
class Gawao_Interactive_Blocks {

	/**
	 * Option key for global plugin settings.
	 */
	const OPTION_SETTINGS = 'gawao_ib_settings';

	/**
	 * Guard ensuring frontend assets + inline localization are attached at most once per request.
	 *
	 * @var bool
	 */
	private static $assets_enqueued = false;

	/**
	 * Theme shortcode coexistence diagnostic flags populated at `init` priority 20.
	 *
	 * @var array<string,bool>
	 */
	private static $coexistence = array(
		'theme_owns_faq'       => false,
		'theme_owns_checklist' => false,
		'theme_owns_quiz'      => false,
	);

	/**
	 * Boot hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shortcodes_and_blocks' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_block_editor_assets' ) );

		Gawao_IB_FAQ::init();
		Gawao_Interactive_Admin::init();
	}

	/**
	 * Return default plugin settings.
	 *
	 * @return array<string,string>
	 */
	public static function get_default_settings() {
		return array(
			'accent_color'        => '#1a73e8',
			'default_faq_layout'  => 'stack',
			'default_faq_search'  => 'auto',
			'schema_policy'       => 'auto',
			'dark_mode'           => 'auto',
			'compat_aliases'      => '0',
			'delete_on_uninstall' => '0',
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array<string,string>
	 */
	public static function get_settings() {
		$saved    = get_option( self::OPTION_SETTINGS, array() );
		$defaults = self::get_default_settings();
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Return shortcode coexistence status map.
	 *
	 * @return array<string,bool>
	 */
	public static function get_coexistence_status() {
		return self::$coexistence;
	}

	/**
	 * Register shortcodes (with Gawao theme coexistence guard) and dynamic Gutenberg blocks.
	 * Runs on `init` priority 20 after active theme `functions.php` has executed.
	 */
	public static function register_shortcodes_and_blocks() {
		$settings = self::get_settings();

		// 1. Always register explicit non-conflicting `[gawao_ib_*]` shortcodes.
		add_shortcode( 'gawao_ib_faq', array( 'Gawao_IB_FAQ', 'render_shortcode' ) );
		add_shortcode( 'gawao_ib_faq_item', array( 'Gawao_IB_FAQ', 'render_item_shortcode' ) );
		add_shortcode( 'gawao_ib_checklist', array( 'Gawao_IB_Checklist', 'render_shortcode' ) );
		add_shortcode( 'gawao_ib_quiz', array( 'Gawao_IB_Quiz', 'render_shortcode' ) );

		// 2. Coexistence-guarded primary shortcodes (`[gawao_faq]`, `[gawao_checklist]`, `[gawao_quiz]`).
		if ( shortcode_exists( 'gawao_faq' ) ) {
			self::$coexistence['theme_owns_faq'] = true;
		} else {
			add_shortcode( 'gawao_faq', array( 'Gawao_IB_FAQ', 'render_shortcode' ) );
		}

		if ( ! shortcode_exists( 'gawao_faq_item' ) ) {
			add_shortcode( 'gawao_faq_item', array( 'Gawao_IB_FAQ', 'render_item_shortcode' ) );
		}

		if ( shortcode_exists( 'gawao_checklist' ) ) {
			self::$coexistence['theme_owns_checklist'] = true;
		} else {
			add_shortcode( 'gawao_checklist', array( 'Gawao_IB_Checklist', 'render_shortcode' ) );
		}

		if ( shortcode_exists( 'gawao_quiz' ) ) {
			self::$coexistence['theme_owns_quiz'] = true;
		} else {
			add_shortcode( 'gawao_quiz', array( 'Gawao_IB_Quiz', 'render_shortcode' ) );
		}

		// 3. Optional 1-Click Legacy Compatibility Aliases (Ultimate Blocks / HD Quiz).
		if ( '1' === (string) $settings['compat_aliases'] ) {
			if ( ! shortcode_exists( 'ub_faq' ) ) {
				add_shortcode( 'ub_faq', array( 'Gawao_IB_FAQ', 'render_shortcode' ) );
			}
			if ( ! shortcode_exists( 'HDquiz' ) ) {
				add_shortcode( 'HDquiz', array( 'Gawao_IB_Quiz', 'render_shortcode' ) );
			}
		}

		// 4. Dynamic Gutenberg Blocks (`gawao/faq-accordion`, `gawao/checklist`, `gawao/finder-quiz`).
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type(
				'gawao/faq-accordion',
				array(
					'api_version'     => 2,
					'render_callback' => array( 'Gawao_IB_FAQ', 'render_block' ),
					'attributes'      => array(
						'title'     => array( 'type' => 'string', 'default' => 'auto' ),
						'layout'    => array( 'type' => 'string', 'default' => $settings['default_faq_layout'] ),
						'search'    => array( 'type' => 'string', 'default' => $settings['default_faq_search'] ),
						'schema'    => array( 'type' => 'string', 'default' => $settings['schema_policy'] ),
						'openFirst' => array( 'type' => 'boolean', 'default' => false ),
						'itemsText' => array(
							'type'    => 'string',
							'default' => "Does this break Cloudflare Edge Cache? :: Never — zero cookies and zero PHP sessions are used.\nDoes it emit duplicate FAQPage Schema? :: No — Auto mode detects Rank Math & Yoast FAQPage output automatically.",
						),
					),
				)
			);

			register_block_type(
				'gawao/checklist',
				array(
					'api_version'     => 2,
					'render_callback' => array( 'Gawao_IB_Checklist', 'render_block' ),
					'attributes'      => array(
						'checklistId' => array( 'type' => 'string', 'default' => 'guide-steps' ),
						'title'       => array( 'type' => 'string', 'default' => 'Interactive Step-by-Step Checklist' ),
						'showReset'   => array( 'type' => 'boolean', 'default' => true ),
						'itemsText'   => array(
							'type'    => 'string',
							'default' => "Back up WordPress database & uploads\nEnable Cloudflare Cache Rule\nVerify CF-Cache-Status: HIT in DevTools",
						),
					),
				)
			);

			register_block_type(
				'gawao/finder-quiz',
				array(
					'api_version'     => 2,
					'render_callback' => array( 'Gawao_IB_Quiz', 'render_block' ),
					'attributes'      => array(
						'quizId' => array( 'type' => 'string', 'default' => 'sample-finder' ),
					),
				)
			);
		}
	}

	/**
	 * Enqueue Gutenberg Block Editor script + preview CSS.
	 */
	public static function enqueue_block_editor_assets() {
		$settings = self::get_settings();
		$quizzes  = Gawao_IB_Quiz::get_all_quizzes();
		$options  = array();

		foreach ( $quizzes as $slug => $qz ) {
			$options[] = array(
				'label' => $qz['title'] . ' (' . $slug . ')',
				'value' => $slug,
			);
		}

		wp_enqueue_style(
			'gawao-ib-front',
			GAWAO_INTERACTIVE_URL . 'assets/ib-front.css',
			array(),
			GAWAO_INTERACTIVE_VERSION
		);
		wp_add_inline_style(
			'gawao-ib-front',
			':root{--gib-accent:' . esc_attr( $settings['accent_color'] ) . ';}'
		);

		wp_enqueue_script(
			'gawao-ib-blocks',
			GAWAO_INTERACTIVE_URL . 'assets/ib-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
			GAWAO_INTERACTIVE_VERSION,
			true
		);
		wp_localize_script(
			'gawao-ib-blocks',
			'GawaoIBBlocksData',
			array(
				'quizzes' => $options,
			)
		);
	}

	/**
	 * Conditionally enqueue `< 9 KB` frontend CSS + Vanilla JS ONLY when a module renders.
	 */
	public static function enqueue_frontend_assets() {
		if ( self::$assets_enqueued || is_admin() ) {
			return;
		}
		self::$assets_enqueued = true;

		$settings = self::get_settings();
		$accent   = sanitize_hex_color( $settings['accent_color'] );
		if ( empty( $accent ) ) {
			$accent = '#1a73e8';
		}

		wp_enqueue_style(
			'gawao-ib-front',
			GAWAO_INTERACTIVE_URL . 'assets/ib-front.css',
			array(),
			GAWAO_INTERACTIVE_VERSION
		);
		wp_add_inline_style(
			'gawao-ib-front',
			':root{--gib-accent:' . esc_attr( $accent ) . ';}'
		);

		wp_enqueue_script(
			'gawao-ib-front',
			GAWAO_INTERACTIVE_URL . 'assets/ib-front.js',
			array(),
			GAWAO_INTERACTIVE_VERSION,
			true
		);
		wp_localize_script(
			'gawao-ib-front',
			'GawaoIBFront',
			array(
				'i18n' => Gawao_IB_I18n::get_front_js_labels(),
			)
		);
	}
}

/**
 * Seed default settings and pre-seed sample Finder Quiz ("WordPress Caching & Hosting Finder") on activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_Interactive_Blocks::OPTION_SETTINGS, false ) ) {
			add_option( Gawao_Interactive_Blocks::OPTION_SETTINGS, Gawao_Interactive_Blocks::get_default_settings(), '', false );
		}
		Gawao_IB_Quiz::ensure_seeded();
	}
);

Gawao_Interactive_Blocks::init();
