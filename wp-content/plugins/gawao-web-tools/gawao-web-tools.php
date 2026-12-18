<?php
/**
 * Plugin Name: Gawao Web Tools
 * Plugin URI: https://gawao.com/tools/
 * Description: Zero-bloat, 100% client-side interactive web tools (Global DNS Checker, Local PDF Toolkit, Watermark/E-Sign, Hardware/AI/NAS/CSV calculators), live 24/7 CVE/AI reference radars, and Gawao Suite-integrated tools directory hub across 6 languages (TH, EN, VI, DE, FR, ZH) with Dark Mode and WebApplication + FAQPage JSON-LD Schema.
 * Version: 2.0.1
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: กาเหว่า (Gawao)
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-web-tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_WT_VERSION', '2.0.1' );
define( 'GAWAO_WT_RELEASE_DATE', '2026-12-18' );
define( 'GAWAO_WT_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_WT_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_WT_BASENAME', plugin_basename( __FILE__ ) );

require_once GAWAO_WT_DIR . 'includes/class-gwt-i18n.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-admin.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-schema.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-hub.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-tools-renderer.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-quiz.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-faq.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-cve-radar.php';
require_once GAWAO_WT_DIR . 'includes/class-gwt-dns-proxy.php';

// Gawao Suite Core integration (unified `Gawao Suite` menu & shared admin shell).
$gawao_wt_suite_loader = GAWAO_WT_DIR . 'includes/gawao-suite/gawao-suite-loader.php';
if ( file_exists( $gawao_wt_suite_loader ) ) {
	require_once $gawao_wt_suite_loader;
}

if ( function_exists( 'gawao_suite_register_product' ) ) {
	gawao_suite_register_product(
		array(
			'slug'            => 'gawao-web-tools',
			'plugin_file'     => GAWAO_WT_BASENAME,
			'version'         => GAWAO_WT_VERSION,
			'name'            => 'Gawao Web Tools',
			'menu_title'      => 'Web Tools',
			'menu_slug'       => 'gawao-web-tools',
			'capability'      => 'manage_options',
			'render_callback' => array( 'Gawao_WT_Admin', 'render_page' ),
			'position'        => 25,
		)
	);
}

Gawao_WT_FAQ::init();
Gawao_WT_CVE_Radar::init();
Gawao_WT_DNS_Proxy::init();
register_deactivation_hook( __FILE__, array( 'Gawao_WT_CVE_Radar', 'deactivate' ) );

if ( is_admin() ) {
	Gawao_WT_Admin::init();
}

/**
 * Inspect a post's raw content to determine whether Gawao Web Tools shortcodes or live matrices exist
 * and which specific tool/radar IDs are used (so we enqueue 0 KB on unrelated pages).
 *
 * @param WP_Post|null $post Post object.
 * @return array{has_any:bool,has_hub:bool,has_quiz:bool,has_matrix:bool,tools:string[]}
 */
function gawao_wt_detect_page_features( $post = null ) {
	$result = array(
		'has_any'    => false,
		'has_hub'    => false,
		'has_quiz'   => false,
		'has_matrix' => false,
		'tools'      => array(),
	);

	if ( ! $post && is_singular() ) {
		$post = get_queried_object();
	}
	if ( ! ( $post instanceof WP_Post ) || '' === $post->post_content ) {
		return $result;
	}

	$content = $post->post_content;

	if ( has_shortcode( $content, 'gawao_tools_hub' ) ) {
		$result['has_any'] = true;
		$result['has_hub'] = true;
	}

	if ( has_shortcode( $content, 'gawao_quiz' ) ) {
		$result['has_any']  = true;
		$result['has_quiz'] = true;
	}

	if ( has_shortcode( $content, 'gawao_cve_radar' ) ) {
		$result['has_any']    = true;
		$result['has_matrix'] = true;
		$result['tools'][]    = 'critical-cve-patch-radar';
	}

	if ( false !== strpos( $content, 'data-gwt-matrix' ) || false !== strpos( $content, 'data-gwt-follow-hub' ) ) {
		$result['has_any']    = true;
		$result['has_matrix'] = ( false !== strpos( $content, 'data-gwt-matrix' ) );

		$matrix_map = Gawao_WT_I18n::get_live_matrix_page_map();
		$slug       = (string) $post->post_name;
		if ( isset( $matrix_map[ $slug ] ) ) {
			$result['tools'][] = $slug;
		} else {
			foreach ( $matrix_map as $mid => $lang_ids ) {
				if ( in_array( (int) $post->ID, $lang_ids, true ) ) {
					$result['tools'][] = $mid;
					break;
				}
			}
		}
	}

	if ( has_shortcode( $content, 'gawao_tool' ) ) {
		$result['has_any'] = true;
		if ( preg_match_all( '/\[gawao_tool\b([^\]]*)\]/i', $content, $matches ) ) {
			foreach ( $matches[1] as $attr_str ) {
				$atts = shortcode_parse_atts( $attr_str );
				if ( is_array( $atts ) && ! empty( $atts['id'] ) ) {
					$tid = Gawao_WT_I18n::normalize_tool_id( (string) $atts['id'] );
					if ( '' !== $tid && ! in_array( $tid, $result['tools'], true ) ) {
						$result['tools'][] = $tid;
					}
				}
			}
		}
	}

	return $result;
}

/**
 * Respect disabled state on Live Matrix / Radar pages when disabled_behavior === 'notice'.
 */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_singular() || false === strpos( $content, 'data-gwt-matrix' ) ) {
			return $content;
		}
		$detected = gawao_wt_detect_page_features();
		if ( ! empty( $detected['tools'] ) ) {
			$tid = $detected['tools'][0];
			if ( ! Gawao_WT_Admin::is_tool_enabled( $tid ) ) {
				$settings = Gawao_WT_Admin::get_settings();
				if ( 'notice' === $settings['disabled_behavior'] ) {
					$lang    = Gawao_WT_I18n::get_active_lang();
					$ui      = Gawao_WT_I18n::get_ui_labels( $lang );
					$hub_url = Gawao_WT_I18n::get_hub_url( $lang );
					return '<div class="gwt-app gwt-disabled-notice not-prose"><p style="margin:0 0 0.85rem;font-weight:600;">'
						. esc_html( $ui['tool_disabled'] )
						. '</p><a href="' . esc_url( $hub_url ) . '" class="gwt-btn gwt-btn-secondary gwt-btn-sm">'
						. esc_html( $ui['all_tools_btn'] ) . ' &rarr;</a></div>';
				}
			}
		}
		return $content;
	},
	12
);

/**
 * Add `gwt-has-tools` body class on tool/hub pages so header spacer height matches
 * single.php and archive.php instead of collapsing under `body.page`.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function gawao_wt_body_class( $classes ) {
	if ( is_singular() ) {
		$detected = gawao_wt_detect_page_features();
		if ( $detected['has_any'] ) {
			$classes[] = 'gwt-has-tools';
			if ( ! empty( $detected['has_hub'] ) ) {
				$classes[] = 'gwt-is-hub';
			}
		}
	}
	return $classes;
}
add_filter( 'body_class', 'gawao_wt_body_class', 20 );

/**
 * Register all plugin assets, and conditionally enqueue ONLY on pages containing our shortcodes.
 */
function gawao_wt_register_and_enqueue_assets() {
	wp_register_style(
		'gawao-wt-core',
		GAWAO_WT_URL . 'assets/css/gwt-core.css',
		array(),
		GAWAO_WT_VERSION
	);

	wp_register_script(
		'gawao-wt-core',
		GAWAO_WT_URL . 'assets/js/gwt-core.js',
		array(),
		GAWAO_WT_VERSION,
		true
	);

	wp_register_script(
		'gawao-wt-quiz',
		GAWAO_WT_URL . 'assets/js/gwt-quiz.js',
		array( 'gawao-wt-core' ),
		GAWAO_WT_VERSION,
		true
	);

	wp_register_script(
		'gawao-wt-pdflib',
		GAWAO_WT_URL . 'assets/vendor/pdf-lib.min.js',
		array(),
		'1.17.1',
		true
	);

	wp_register_script(
		'gawao-wt-pdfjs',
		GAWAO_WT_URL . 'assets/vendor/pdf.min.js',
		array(),
		'3.11.174',
		true
	);

	$pdf_tools    = array( 'pdf-toolkit', 'pdf-watermark-sign' );
	$tool_scripts = Gawao_WT_I18n::get_tool_script_map();
	foreach ( $tool_scripts as $tool_id => $rel_file ) {
		$deps = in_array( $tool_id, $pdf_tools, true )
			? array( 'gawao-wt-core', 'gawao-wt-pdflib', 'gawao-wt-pdfjs' )
			: array( 'gawao-wt-core' );
		wp_register_script(
			'gawao-wt-tool-' . $tool_id,
			GAWAO_WT_URL . 'assets/js/' . $rel_file,
			$deps,
			GAWAO_WT_VERSION,
			true
		);
	}

	if ( ! is_singular() ) {
		return;
	}

	$detected = gawao_wt_detect_page_features();
	if ( ! $detected['has_any'] ) {
		return;
	}

	wp_enqueue_style( 'gawao-wt-core' );
	wp_enqueue_script( 'gawao-wt-core' );

	$lang = Gawao_WT_I18n::get_active_lang();
	wp_localize_script(
		'gawao-wt-core',
		'GawaoWTConfig',
		array(
			'lang'      => $lang,
			'strings'   => Gawao_WT_I18n::get_js_strings( $lang ),
			'locale'    => Gawao_WT_I18n::get_bcp47_locale( $lang ),
			'vendorUrl' => GAWAO_WT_URL . 'assets/vendor/',
			'restUrl'   => rest_url( 'gawao-wt/v1/' ),
		)
	);

	if ( ! empty( $detected['has_quiz'] ) ) {
		wp_enqueue_script( 'gawao-wt-quiz' );
	}

	$settings = Gawao_WT_Admin::get_settings();
	foreach ( $detected['tools'] as $tid ) {
		if ( isset( $tool_scripts[ $tid ] ) ) {
			if ( ! Gawao_WT_Admin::is_tool_enabled( $tid ) && 'notice' === $settings['disabled_behavior'] ) {
				continue;
			}
			wp_enqueue_script( 'gawao-wt-tool-' . $tid );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'gawao_wt_register_and_enqueue_assets', 20 );

/**
 * Use our dedicated 1440px full-width interactive app template for Pages containing
 * [gawao_tools_hub], [gawao_tool], or [data-gwt-matrix].
 *
 * @param string $template Current template path.
 * @return string
 */
function gawao_wt_template_include( $template ) {
	if ( is_page() ) {
		$detected = gawao_wt_detect_page_features();
		if ( $detected['has_any'] ) {
			$custom = GAWAO_WT_DIR . 'templates/page-gawao-tool.php';
			if ( file_exists( $custom ) ) {
				return $custom;
			}
		}
	}
	return $template;
}
add_filter( 'template_include', 'gawao_wt_template_include', 99 );

/**
 * Expose a lightweight public REST status endpoint (/wp-json/gawao-wt/v1/status)
 * so deployment automation can verify the plugin version & active tools cleanly.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'gawao-wt/v1',
			'/status',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$cve_cache = get_option( Gawao_WT_CVE_Radar::CACHE_OPTION, array() );
					return rest_ensure_response(
						array(
							'active'              => true,
							'version'             => GAWAO_WT_VERSION,
							'release_date'        => GAWAO_WT_RELEASE_DATE,
							'tools'               => array_keys( Gawao_WT_I18n::get_tools_catalog( 'en', false ) ),
							'total_catalog'       => count( Gawao_WT_I18n::get_all_catalog_ids() ),
							'cve_radar_auto_sync' => Gawao_WT_CVE_Radar::get_configured_schedule(),
							'cve_radar_last_gmt'  => isset( $cve_cache['synced_at_gmt'] ) ? $cve_cache['synced_at_gmt'] : null,
							'cve_radar_items'     => isset( $cve_cache['items'] ) && is_array( $cve_cache['items'] ) ? count( $cve_cache['items'] ) : 0,
						)
					);
				},
			)
		);
	}
);

/**
 * Initialize shortcodes and JSON-LD schema hooks.
 */
add_action(
	'init',
	function () {
		add_shortcode( 'gawao_tools_hub', array( 'Gawao_WT_Hub', 'render_shortcode' ) );
		add_shortcode( 'gawao_tool', array( 'Gawao_WT_Tools_Renderer', 'render_shortcode' ) );
		add_shortcode( 'gawao_quiz', array( 'Gawao_WT_Quiz', 'render_shortcode' ) );
	}
);

add_action( 'wp_head', array( 'Gawao_WT_Schema', 'output_json_ld' ), 25 );
