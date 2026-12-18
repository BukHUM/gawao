<?php
/**
 * Gawao Smart TOC & Reading Progress — Multilingual Heading Parser, Dual TOC Injector & GPU Progress Bar
 *
 * @package Gawao_Smart_TOC
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_TOC_Engine {

	/**
	 * WordPress option key storing plugin settings.
	 */
	const OPTION_KEY = 'gawao_smart_toc_settings';

	/**
	 * Per-post meta key storing TOC overrides.
	 */
	const META_KEY = '_gawao_smart_toc_meta';

	/**
	 * Parsed TOC payload for the main singular query on the current request, used by `wp_footer`.
	 *
	 * @var array<string,mixed>|null
	 */
	private static $active_toc = null;

	/**
	 * Whether Reading Progress Bar should render on the current singular request.
	 *
	 * @var bool
	 */
	private static $active_progress = false;

	/**
	 * Guard flag preventing re-entrant `the_content` execution.
	 *
	 * @var bool
	 */
	private static $in_filter = false;

	/**
	 * Boot frontend, block, and shortcode hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shortcodes_and_block' ) );
		add_action( 'wp', array( __CLASS__, 'setup_theme_conflict_guard' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'filter_the_content' ), 12 );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer_widgets' ), 20 );
	}

	/**
	 * Return default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'enabled_post_types'   => array( 'post' ),
			'heading_levels'       => array( 'h2', 'h3' ),
			'min_headings'         => 3,
			'title_mode'           => 'auto',
			'custom_title'         => '',
			'inline_enabled'       => '1',
			'insert_position'      => 'before_first_heading',
			'hierarchical_num'     => '1',
			'collapsible'          => '1',
			'default_collapsed'    => '0',
			'show_reading_time'    => '1',
			'words_per_minute'     => 220,
			'anchor_mode'          => 'multilingual',
			'exclude_patterns'     => "Related Posts*\nShare*",
			'coexist_mode'         => 'override_theme',
			'theme_preset'         => 'clean',
			'accent_color'         => '#1a73e8',
			'border_radius'        => 14,
			'smooth_scroll_offset' => 88,
			'floating_enabled'     => '1',
			'floating_position'    => 'bottom_right',
			'ultrawide_autodock'   => '1',
			'progress_position'    => 'top',
			'progress_height'      => 3,
			'progress_color'       => '',
			'legacy_shortcodes'    => '1',
			'delete_on_uninstall'  => '0',
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		$saved    = get_option( self::OPTION_KEY, array() );
		$defaults = self::get_default_settings();
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		$merged = array_merge( $defaults, $saved );

		if ( ! is_array( $merged['enabled_post_types'] ) ) {
			$merged['enabled_post_types'] = array( 'post' );
		}
		if ( ! is_array( $merged['heading_levels'] ) || empty( $merged['heading_levels'] ) ) {
			$merged['heading_levels'] = array( 'h2', 'h3' );
		}

		return $merged;
	}

	/**
	 * Retrieve sanitized per-post TOC meta.
	 *
	 * @param int $post_id Post ID.
	 * @return array{status:string,heading_levels:string[]}
	 */
	public static function get_post_meta_settings( $post_id ) {
		$raw = get_post_meta( (int) $post_id, self::META_KEY, true );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		$status = isset( $raw['status'] ) && in_array( $raw['status'], array( 'default', 'enable', 'disable' ), true )
			? $raw['status']
			: 'default';

		$levels = array();
		if ( ! empty( $raw['heading_levels'] ) && is_array( $raw['heading_levels'] ) ) {
			foreach ( $raw['heading_levels'] as $lvl ) {
				if ( in_array( $lvl, array( 'h2', 'h3', 'h4' ), true ) ) {
					$levels[] = $lvl;
				}
			}
		}

		return array(
			'status'         => $status,
			'heading_levels' => array_values( array_unique( $levels ) ),
		);
	}

	/**
	 * Detect whether the active theme is Gawao / Chrysoberyl with built-in TOC options.
	 *
	 * @return bool
	 */
	public static function has_gawao_theme_toc() {
		return function_exists( 'chrysoberyl_show_toc_for_post' ) || 'gawao' === get_template();
	}

	/**
	 * Determine whether TOC is enabled for a given post ID (ignoring heading count).
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_toc_enabled_for_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! ( $post instanceof WP_Post ) ) {
			return false;
		}

		$meta = self::get_post_meta_settings( $post->ID );
		if ( 'disable' === $meta['status'] ) {
			return false;
		}
		if ( 'enable' === $meta['status'] ) {
			return true;
		}

		$settings = self::get_settings();
		if ( 'theme_primary' === $settings['coexist_mode'] && self::has_gawao_theme_toc() ) {
			if ( '1' === (string) get_option( 'chrysoberyl_toc_enabled', '1' ) ) {
				return false;
			}
		}

		return in_array( $post->post_type, (array) $settings['enabled_post_types'], true );
	}

	/**
	 * Seamless conflict guard when Gawao theme also ships a built-in TOC & reading progress bar.
	 */
	public static function setup_theme_conflict_guard() {
		if ( is_admin() || ! is_singular() || ! self::has_gawao_theme_toc() ) {
			return;
		}

		$settings = self::get_settings();
		if ( 'override_theme' !== $settings['coexist_mode'] ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( $post_id > 0 && self::is_toc_enabled_for_post( $post_id ) ) {
			$return_zero = static function () {
				return '0';
			};
			add_filter( 'pre_option_chrysoberyl_toc_enabled', $return_zero );
			add_filter( 'pre_option_chrysoberyl_toc_show_on_single_post', $return_zero );
			add_filter( 'pre_option_chrysoberyl_toc_show_on_single_page', $return_zero );
		}
	}

	/**
	 * Register `[gawao_toc]`, `[gawao_reading_time]`, and dynamic Gutenberg block `gawao/smart-toc`.
	 */
	public static function register_shortcodes_and_block() {
		add_shortcode( 'gawao_toc', array( __CLASS__, 'shortcode_toc' ) );
		add_shortcode( 'gawao_reading_time', array( __CLASS__, 'shortcode_reading_time' ) );

		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script(
				'gawao-smart-toc-block',
				GAWAO_SMART_TOC_URL . 'assets/toc-block.js',
				array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components' ),
				GAWAO_SMART_TOC_VERSION,
				true
			);

			register_block_type(
				'gawao/smart-toc',
				array(
					'api_version'     => 2,
					'editor_script'   => 'gawao-smart-toc-block',
					'render_callback' => array( __CLASS__, 'render_gutenberg_block' ),
					'attributes'      => array(
						'title'       => array(
							'type'    => 'string',
							'default' => '',
						),
						'levels'      => array(
							'type'    => 'string',
							'default' => '',
						),
						'collapsible' => array(
							'type'    => 'string',
							'default' => '',
						),
						'readingTime' => array(
							'type'    => 'string',
							'default' => '',
						),
					),
				)
			);
		}
	}

	/**
	 * Render `[gawao_toc]` shortcode slot (resolved inside `filter_the_content` at priority 12).
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_toc( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'title'        => '',
				'levels'       => '',
				'min'          => '',
				'collapsible'  => '',
				'reading_time' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_toc'
		);

		return sprintf(
			'<div class="gawao-toc-slot" data-title="%s" data-levels="%s" data-min="%s" data-collapsible="%s" data-rt="%s"></div>',
			esc_attr( sanitize_text_field( (string) $atts['title'] ) ),
			esc_attr( sanitize_text_field( (string) $atts['levels'] ) ),
			esc_attr( sanitize_text_field( (string) $atts['min'] ) ),
			esc_attr( sanitize_text_field( (string) $atts['collapsible'] ) ),
			esc_attr( sanitize_text_field( (string) $atts['reading_time'] ) )
		);
	}

	/**
	 * Render `gawao/smart-toc` dynamic Gutenberg block.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_gutenberg_block( $attributes = array() ) {
		return self::shortcode_toc(
			array(
				'title'        => isset( $attributes['title'] ) ? (string) $attributes['title'] : '',
				'levels'       => isset( $attributes['levels'] ) ? (string) $attributes['levels'] : '',
				'collapsible'  => isset( $attributes['collapsible'] ) ? (string) $attributes['collapsible'] : '',
				'reading_time' => isset( $attributes['readingTime'] ) ? (string) $attributes['readingTime'] : '',
			)
		);
	}

	/**
	 * Render standalone `[gawao_reading_time]` pill shortcode.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_reading_time( $atts = array() ) {
		$settings = self::get_settings();
		$atts     = shortcode_atts(
			array(
				'post_id' => 0,
				'wpm'     => (int) $settings['words_per_minute'],
				'lang'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_reading_time'
		);

		$post_id = absint( $atts['post_id'] );
		if ( 0 === $post_id ) {
			$post_id = (int) get_the_ID();
		}
		if ( $post_id <= 0 ) {
			return '';
		}

		$raw_content = (string) get_post_field( 'post_content', $post_id );
		$wpm         = max( 80, min( 600, absint( $atts['wpm'] ) ) );
		$minutes     = self::calculate_reading_time_minutes( $raw_content, $wpm );
		$lang_arg    = sanitize_key( (string) $atts['lang'] );
		$lang        = in_array( $lang_arg, Gawao_TOC_I18n::FRONTEND_LANGS, true ) ? $lang_arg : null;
		$label       = Gawao_TOC_I18n::format_reading_time( $minutes, $lang );

		return sprintf(
			'<span class="gawao-rt-badge"><svg class="gawao-toc-ico" viewBox="0 0 20 20" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M10 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16Zm0 1.6a6.4 6.4 0 1 1 0 12.8 6.4 6.4 0 0 1 0-12.8Zm-.8 2.4v4.4l3.4 2 .8-1.3-2.6-1.5V6h-1.6Z"/></svg><span>%s</span></span>',
			esc_html( $label )
		);
	}

	/**
	 * Enqueue ultra-lightweight zero-jQuery frontend CSS & JS on singular views.
	 */
	public static function enqueue_frontend_assets() {
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}

		$settings   = self::get_settings();
		$post       = get_post( $post_id );
		$has_manual = ( $post instanceof WP_Post ) && (
			false !== strpos( $post->post_content, '[gawao_toc' ) ||
			false !== strpos( $post->post_content, 'wp:gawao/smart-toc' ) ||
			false !== strpos( $post->post_content, '[gawao_reading_time' ) ||
			( '1' === (string) $settings['legacy_shortcodes'] && ( false !== strpos( $post->post_content, '[ez-toc' ) || false !== strpos( $post->post_content, '[lwptoc' ) ) )
		);

		if ( ! self::is_toc_enabled_for_post( $post_id ) && ! $has_manual ) {
			return;
		}

		wp_enqueue_style(
			'gawao-smart-toc',
			GAWAO_SMART_TOC_URL . 'assets/toc-front.css',
			array(),
			GAWAO_SMART_TOC_VERSION
		);

		$accent      = self::sanitize_hex_or_default( (string) $settings['accent_color'], '#1a73e8' );
		$prog_color  = '' !== trim( (string) $settings['progress_color'] )
			? self::sanitize_hex_or_default( (string) $settings['progress_color'], $accent )
			: $accent;
		$radius      = max( 0, min( 28, (int) $settings['border_radius'] ) );
		$offset      = max( 0, min( 240, (int) $settings['smooth_scroll_offset'] ) );
		$prog_height = max( 2, min( 8, (int) $settings['progress_height'] ) );

		$custom_css = sprintf(
			':root{--ga:%1$s;--gp:%2$s;--gr:%3$dpx;--go:%4$dpx;--gph:%5$dpx;}',
			$accent,
			$prog_color,
			$radius,
			$offset,
			$prog_height
		);

		// Hide theme's duplicate progress bar cleanly when Seamless Override + plugin progress bar are active.
		if (
			'override_theme' === $settings['coexist_mode'] &&
			'off' !== $settings['progress_position'] &&
			self::has_gawao_theme_toc()
		) {
			$custom_css .= '#reading-progress{display:none!important}';
		}

		wp_add_inline_style( 'gawao-smart-toc', $custom_css );

		wp_enqueue_script(
			'gawao-smart-toc',
			GAWAO_SMART_TOC_URL . 'assets/toc-front.js',
			array(),
			GAWAO_SMART_TOC_VERSION,
			true
		);
	}

	/**
	 * Parse headings, inject clean anchors, and insert Inline TOC on `the_content`.
	 *
	 * @param string $content Post HTML content.
	 * @return string
	 */
	public static function filter_the_content( $content ) {
		if ( self::$in_filter || is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( '' === trim( $content ) ) {
			return $content;
		}

		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 ) {
			return $content;
		}

		$settings    = self::get_settings();
		$has_slot    = ( false !== strpos( $content, 'class="gawao-toc-slot"' ) );
		$auto_enable = self::is_toc_enabled_for_post( $post_id );

		if ( ! $auto_enable && ! $has_slot ) {
			return $content;
		}

		self::$in_filter = true;

		$meta           = self::get_post_meta_settings( $post_id );
		$allowed_levels = ! empty( $meta['heading_levels'] ) ? $meta['heading_levels'] : (array) $settings['heading_levels'];
		$slot_overrides = $has_slot ? self::extract_first_slot_overrides( $content ) : array();

		if ( ! empty( $slot_overrides['levels'] ) ) {
			$allowed_levels = $slot_overrides['levels'];
		}

		// Enable Reading Progress Bar on enabled singular posts even if inline TOC is collapsed/manual.
		if ( ( $auto_enable || $has_slot ) && 'off' !== $settings['progress_position'] ) {
			self::$active_progress = true;
		}

		$parsed = self::parse_and_inject_anchors(
			$content,
			$allowed_levels,
			(string) $settings['anchor_mode'],
			(string) $settings['exclude_patterns']
		);

		$updated_html = $parsed['content'];
		$headings     = $parsed['headings'];
		$min_headings = isset( $slot_overrides['min'] ) && $slot_overrides['min'] > 0
			? $slot_overrides['min']
			: max( 1, (int) $settings['min_headings'] );

		$wpm          = max( 80, min( 600, (int) $settings['words_per_minute'] ) );
		$read_minutes = self::calculate_reading_time_minutes( $content, $wpm );
		$toc_title    = self::resolve_toc_title( $settings, isset( $slot_overrides['title'] ) ? $slot_overrides['title'] : '' );

		$meets_threshold = count( $headings ) >= $min_headings;

		if ( $has_slot ) {
			if ( ! empty( $headings ) && ( $meets_threshold || ! isset( $slot_overrides['min'] ) || 0 === $slot_overrides['min'] ) ) {
				$card_html    = self::render_inline_toc_card( $headings, $settings, $toc_title, $read_minutes, $slot_overrides );
				$updated_html = preg_replace( '/<div class="gawao-toc-slot"[^>]*><\/div>/i', str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $card_html ), $updated_html, 1 );
				$updated_html = preg_replace( '/<div class="gawao-toc-slot"[^>]*><\/div>/i', '', (string) $updated_html );
			} else {
				$updated_html = preg_replace( '/<div class="gawao-toc-slot"[^>]*><\/div>/i', '', $updated_html );
			}
		} elseif ( $auto_enable && $meets_threshold && '1' === (string) $settings['inline_enabled'] && 'manual' !== $settings['insert_position'] ) {
			$card_html    = self::render_inline_toc_card( $headings, $settings, $toc_title, $read_minutes, array() );
			$updated_html = self::insert_inline_card( $updated_html, $card_html, (string) $settings['insert_position'] );
		}

		// Store active headings for Floating Pill + ScrollSpy Drawer in `wp_footer`.
		if ( ( $auto_enable || $has_slot ) && $meets_threshold && ! empty( $headings ) ) {
			self::$active_toc = array(
				'headings'     => $headings,
				'title'        => $toc_title,
				'read_minutes' => $read_minutes,
			);
		}

		if ( self::$active_progress || null !== self::$active_toc ) {
			$updated_html = '<span class="gawao-toc-bound" data-gtoc-start hidden></span>' . $updated_html . '<span class="gawao-toc-bound" data-gtoc-end hidden></span>';
		}

		self::$in_filter = false;
		return (string) $updated_html;
	}

	/**
	 * Parse `<h2>`-`<h4>` headings, preserve existing IDs or inject clean multilingual IDs, and exclude filtered headings.
	 *
	 * @param string   $html             HTML content.
	 * @param string[] $allowed_levels   Array of allowed lowercase tag names, e.g. `['h2','h3']`.
	 * @param string   $anchor_mode      'multilingual' or 'ascii'.
	 * @param string   $exclude_patterns Raw newline/pipe-separated exclude rules.
	 * @return array{content:string,headings:array<int,array{id:string,text:string,level:int,num:string}>}
	 */
	public static function parse_and_inject_anchors( $html, $allowed_levels, $anchor_mode = 'multilingual', $exclude_patterns = '' ) {
		// Protect <pre>, <script>, <style>, <textarea> blocks so headings inside code snippets are never parsed.
		$masks  = array();
		$masked = preg_replace_callback(
			'/<(pre|script|style|textarea)\b[^>]*>.*?<\/\1>/isu',
			static function ( $m ) use ( &$masks ) {
				$token           = "\x1AGAWAO_MASK_" . count( $masks ) . "\x1A";
				$masks[ $token ] = $m[0];
				return $token;
			},
			$html
		);
		if ( null !== $masked ) {
			$html = $masked;
		}
		$valid_levels = array();
		foreach ( $allowed_levels as $lvl ) {
			$lvl = strtolower( trim( (string) $lvl ) );
			if ( in_array( $lvl, array( 'h2', 'h3', 'h4' ), true ) ) {
				$valid_levels[] = substr( $lvl, 1 );
			}
		}
		if ( empty( $valid_levels ) ) {
			$valid_levels = array( '2', '3' );
		}

		$level_char_class = implode( '', array_unique( $valid_levels ) );
		$exclude_regexes  = self::compile_exclude_regexes( $exclude_patterns );

		// Pre-collect existing IDs anywhere in the HTML so generated anchors never collide with existing DOM elements.
		$used_ids = array();
		if ( preg_match_all( '/\bid\s*=\s*(["\'])([^"\']+)\1/iu', $html, $existing_matches ) ) {
			foreach ( $existing_matches[2] as $existing_id ) {
				$existing_id = trim( $existing_id );
				if ( '' !== $existing_id ) {
					$used_ids[ $existing_id ] = true;
				}
			}
		}

		$headings = array();
		$seq      = 0;

		$regex = '/<h([' . $level_char_class . '])(\b[^>]*)>(.*?)<\/h\1>/isu';

		$updated = preg_replace_callback(
			$regex,
			static function ( $m ) use ( &$headings, &$used_ids, &$seq, $anchor_mode, $exclude_regexes ) {
				$level_num = (int) $m[1];
				$attrs     = $m[2];
				$inner     = $m[3];

				// Skip headings marked with ignore classes.
				if ( preg_match( '/\bclass\s*=\s*(["\'])[^"\']*\b(?:gawao-toc-ignore|no-toc|ez-toc-skip)\b[^"\']*\1/iu', $attrs ) ) {
					return $m[0];
				}

				$plain = self::clean_heading_text( $inner );
				if ( '' === $plain ) {
					return $m[0];
				}

				if ( self::is_heading_excluded( $plain, $exclude_regexes ) ) {
					return $m[0];
				}

				++$seq;

				// Preserve existing `id="..."` attribute without double-injecting.
				if ( preg_match( '/\bid\s*=\s*(["\'])([^"\']+)\1/iu', $attrs, $id_match ) && '' !== trim( $id_match[2] ) ) {
					$anchor_id              = trim( $id_match[2] );
					$used_ids[ $anchor_id ] = true;
					$headings[]             = array(
						'id'    => $anchor_id,
						'text'  => $plain,
						'level' => $level_num,
						'num'   => '',
					);
					return $m[0];
				}

				$anchor_id = self::generate_anchor_id( $plain, $seq, $anchor_mode, $used_ids );

				$headings[] = array(
					'id'    => $anchor_id,
					'text'  => $plain,
					'level' => $level_num,
					'num'   => '',
				);

				return sprintf( '<h%d id="%s"%s>%s</h%d>', $level_num, esc_attr( $anchor_id ), $attrs, $inner, $level_num );
			},
			$html
		);

		if ( null === $updated ) {
			$updated = $html;
		}
		if ( ! empty( $masks ) ) {
			$updated = strtr( $updated, $masks );
		}

		$headings = self::assign_hierarchical_numbers( $headings );

		return array(
			'content'  => $updated,
			'headings' => $headings,
		);
	}

	/**
	 * Assign clean hierarchical numbering (`1.`, `1.1`, `1.2`, `2.`, `2.1`) without gaps even if heading levels skip.
	 *
	 * @param array<int,array{id:string,text:string,level:int,num:string}> $headings Headings array.
	 * @return array<int,array{id:string,text:string,level:int,num:string}>
	 */
	public static function assign_hierarchical_numbers( $headings ) {
		if ( empty( $headings ) ) {
			return $headings;
		}

		$min_level = 6;
		foreach ( $headings as $h ) {
			if ( $h['level'] < $min_level ) {
				$min_level = $h['level'];
			}
		}

		$counters   = array( 0, 0, 0 );
		$prev_depth = 0;

		foreach ( $headings as $idx => $h ) {
			$raw_depth = max( 0, min( 2, $h['level'] - $min_level ) );
			// Prevent jumping more than 1 indent level deeper than previous item (e.g. H2 -> H4 becomes depth 1).
			$depth = min( $raw_depth, $prev_depth + 1 );
			if ( 0 === $idx ) {
				$depth = 0;
			}

			++$counters[ $depth ];
			for ( $d = $depth + 1; $d <= 2; $d++ ) {
				$counters[ $d ] = 0;
			}
			if ( 0 === $counters[0] ) {
				$counters[0] = 1;
			}

			$parts = array();
			for ( $d = 0; $d <= $depth; $d++ ) {
				$parts[] = max( 1, $counters[ $d ] );
			}

			$headings[ $idx ]['depth'] = $depth;
			$headings[ $idx ]['num']   = ( 0 === $depth ) ? ( $parts[0] . '.' ) : implode( '.', $parts );
			$prev_depth                = $depth;
		}

		return $headings;
	}

	/**
	 * Generate a clean, multilingual-safe anchor slug supporting Latin, Vietnamese diacritics, Thai, CJK, Japanese, and Korean.
	 *
	 * @param string              $text        Plain heading text.
	 * @param int                 $seq         1-based heading sequence index.
	 * @param string              $anchor_mode 'multilingual' or 'ascii'.
	 * @param array<string,bool>  $used_ids    Reference map of already used element IDs.
	 * @return string
	 */
	public static function generate_anchor_id( $text, $seq, $anchor_mode, &$used_ids ) {
		$base = '';

		if ( 'ascii' !== $anchor_mode ) {
			$slug = self::transliterate_latin_diacritics( $text );
			if ( function_exists( 'mb_strtolower' ) ) {
				$slug = mb_strtolower( $slug, 'UTF-8' );
			} else {
				$slug = strtolower( $slug );
			}

			// Keep Unicode letters (\p{L}), combining marks (\p{M} — essential for Thai vowels/tones!), and numbers (\p{N}).
			$slug = preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', '-', $slug );
			$slug = trim( (string) $slug, '-' );

			if ( '' !== $slug ) {
				if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strlen' ) && mb_strlen( $slug, 'UTF-8' ) > 88 ) {
					$slug = rtrim( mb_substr( $slug, 0, 88, 'UTF-8' ), '-' );
				}
				// HTML id best practice: prefix if starting with a digit so CSS `#id` / `querySelector` works effortlessly.
				if ( preg_match( '/^[0-9]/', $slug ) ) {
					$slug = 's-' . $slug;
				}
				$base = $slug;
			}
		}

		if ( '' === $base ) {
			$base = 'section-' . max( 1, (int) $seq );
		}

		$candidate = $base;
		$suffix    = 2;
		while ( isset( $used_ids[ $candidate ] ) ) {
			$candidate = $base . '-' . $suffix;
			++$suffix;
		}

		$used_ids[ $candidate ] = true;
		return $candidate;
	}

	/**
	 * Transliterate Vietnamese diacritics and common Latin accents into clean ASCII letters while leaving Thai, CJK, Kana, and Hangul untouched.
	 *
	 * @param string $str Input UTF-8 string.
	 * @return string
	 */
	public static function transliterate_latin_diacritics( $str ) {
		static $map = null;
		if ( null === $map ) {
			$map = array(
				// Vietnamese lowercase & uppercase.
				'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
				'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
				'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
				'À' => 'a', 'Á' => 'a', 'Ả' => 'a', 'Ã' => 'a', 'Ạ' => 'a',
				'Ă' => 'a', 'Ằ' => 'a', 'Ắ' => 'a', 'Ẳ' => 'a', 'Ẵ' => 'a', 'Ặ' => 'a',
				'Â' => 'a', 'Ầ' => 'a', 'Ấ' => 'a', 'Ẩ' => 'a', 'Ẫ' => 'a', 'Ậ' => 'a',
				'đ' => 'd', 'Đ' => 'd',
				'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
				'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
				'È' => 'e', 'É' => 'e', 'Ẻ' => 'e', 'Ẽ' => 'e', 'Ẹ' => 'e',
				'Ê' => 'e', 'Ề' => 'e', 'Ế' => 'e', 'Ể' => 'e', 'Ễ' => 'e', 'Ệ' => 'e',
				'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
				'Ì' => 'i', 'Í' => 'i', 'Ỉ' => 'i', 'Ĩ' => 'i', 'Ị' => 'i',
				'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
				'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
				'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
				'Ò' => 'o', 'Ó' => 'o', 'Ỏ' => 'o', 'Õ' => 'o', 'Ọ' => 'o',
				'Ô' => 'o', 'Ồ' => 'o', 'Ố' => 'o', 'Ổ' => 'o', 'Ỗ' => 'o', 'Ộ' => 'o',
				'Ơ' => 'o', 'Ờ' => 'o', 'Ớ' => 'o', 'Ở' => 'o', 'Ỡ' => 'o', 'Ợ' => 'o',
				'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
				'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
				'Ù' => 'u', 'Ú' => 'u', 'Ủ' => 'u', 'Ũ' => 'u', 'Ụ' => 'u',
				'Ư' => 'u', 'Ừ' => 'u', 'Ứ' => 'u', 'Ử' => 'u', 'Ữ' => 'u', 'Ự' => 'u',
				'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
				'Ỳ' => 'y', 'Ý' => 'y', 'Ỷ' => 'y', 'Ỹ' => 'y', 'Ỵ' => 'y',
				// German, French, Spanish & European accents.
				'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
				'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue',
				'ç' => 'c', 'Ç' => 'c', 'ñ' => 'n', 'Ñ' => 'n',
				'ë' => 'e', 'Ë' => 'e', 'ï' => 'i', 'Ï' => 'i',
				'î' => 'i', 'Î' => 'i', 'û' => 'u', 'Û' => 'u',
				'œ' => 'oe', 'Œ' => 'oe', 'æ' => 'ae', 'Æ' => 'ae',
			);
		}
		return strtr( $str, $map );
	}

	/**
	 * Compile word-boundary-safe PCRE patterns from newline/pipe-separated wildcard rules.
	 *
	 * Prevents substring bugs so rules like `Comment*`, `Tag*`, or `Related Posts*` never strip
	 * French `"Comment choisir..."`, German `"Alltag"`, or English `"Storage"`.
	 *
	 * @param string $raw_patterns Newline or `|` separated patterns.
	 * @return string[] Compiled PCRE regex strings.
	 */
	public static function compile_exclude_regexes( $raw_patterns ) {
		if ( '' === trim( $raw_patterns ) ) {
			return array();
		}

		$lines   = preg_split( '/[\r\n|]+/', $raw_patterns );
		$regexes = array();

		if ( ! is_array( $lines ) ) {
			return array();
		}

		foreach ( $lines as $line ) {
			$rule = trim( (string) $line );
			if ( '' === $rule ) {
				continue;
			}

			$lead_wild  = ( '*' === substr( $rule, 0, 1 ) );
			$trail_wild = ( '*' === substr( $rule, -1 ) );
			$core       = trim( $rule, '*' );
			$core       = trim( (string) preg_replace( '/\s+/u', ' ', $core ) );

			if ( '' === $core ) {
				continue;
			}

			$escaped = preg_quote( $core, '/' );
			$escaped = str_replace( array( '\\*', ' ' ), array( '.*', '\\s+' ), $escaped );

			$prefix = $lead_wild ? '^.*(?<![\\p{L}\\p{M}])' : '^';
			$suffix = $trail_wild ? '(?![\\p{L}\\p{M}]).*$' : '$';

			$regexes[] = '/' . $prefix . $escaped . $suffix . '/iu';
		}

		return $regexes;
	}

	/**
	 * Check whether a plain heading text matches any word-boundary-safe exclude regex.
	 *
	 * @param string   $heading_text    Normalized plain heading text.
	 * @param string[] $exclude_regexes Compiled PCRE regexes from `compile_exclude_regexes()`.
	 * @return bool
	 */
	public static function is_heading_excluded( $heading_text, $exclude_regexes ) {
		if ( empty( $exclude_regexes ) ) {
			return false;
		}
		foreach ( $exclude_regexes as $rx ) {
			if ( 1 === preg_match( $rx, $heading_text ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Strip HTML tags & decode HTML entities from heading inner HTML.
	 *
	 * @param string $inner_html Raw inner HTML of heading.
	 * @return string
	 */
	public static function clean_heading_text( $inner_html ) {
		$plain = wp_strip_all_tags( $inner_html );
		$plain = html_entity_decode( $plain, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$plain = (string) preg_replace( '/\s+/u', ' ', $plain );
		return trim( $plain );
	}

	/**
	 * Estimate reading time in minutes accurately across Latin, Thai, Chinese, Japanese, and Korean.
	 *
	 * @param string $html Raw post HTML/content.
	 * @param int    $wpm  Words per minute for space-delimited scripts (default 220).
	 * @return int Minimum 1 minute.
	 */
	public static function calculate_reading_time_minutes( $html, $wpm = 220 ) {
		$wpm   = max( 80, min( 600, (int) $wpm ) );
		$clean = (string) preg_replace( '/<(script|style)\b[^>]*>.*?<\/\1>/isu', ' ', $html );
		$clean = strip_shortcodes( $clean );
		$clean = wp_strip_all_tags( $clean );
		$clean = html_entity_decode( $clean, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		// Count non-space-delimited graphemes (Thai, Han/CJK, Hiragana, Katakana, Hangul).
		$cjk_thai_count = preg_match_all( '/[\p{Thai}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u', $clean );
		if ( false === $cjk_thai_count ) {
			$cjk_thai_count = 0;
		}

		// Remove counted scripts and count remaining space-delimited words.
		$space_scripts = (string) preg_replace( '/[\p{Thai}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]+/u', ' ', $clean );
		$words         = preg_split( '/\s+/u', trim( $space_scripts ), -1, PREG_SPLIT_NO_EMPTY );
		$word_count    = is_array( $words ) ? count( $words ) : 0;

		$minutes = ( $word_count / $wpm ) + ( $cjk_thai_count / ( $wpm * 2.1 ) );
		return max( 1, (int) ceil( $minutes ) );
	}

	/**
	 * Resolve effective TOC title (per-shortcode override -> custom static title -> 9-language auto title).
	 *
	 * @param array<string,mixed> $settings       Plugin settings.
	 * @param string              $title_override Optional explicit title from shortcode/block.
	 * @return string
	 */
	public static function resolve_toc_title( $settings, $title_override = '' ) {
		$title_override = trim( $title_override );
		if ( '' !== $title_override ) {
			return $title_override;
		}
		if ( 'custom' === $settings['title_mode'] && '' !== trim( (string) $settings['custom_title'] ) ) {
			return trim( (string) $settings['custom_title'] );
		}
		return Gawao_TOC_I18n::get_auto_toc_title();
	}

	/**
	 * Render the Inline Collapsible TOC Card HTML.
	 *
	 * @param array<int,array<string,mixed>> $headings       Parsed headings.
	 * @param array<string,mixed>            $settings       Plugin settings.
	 * @param string                         $title          Resolved TOC title.
	 * @param int                            $read_minutes   Estimated reading minutes.
	 * @param array<string,mixed>            $slot_overrides Optional shortcode/block overrides.
	 * @return string
	 */
	public static function render_inline_toc_card( $headings, $settings, $title, $read_minutes, $slot_overrides = array() ) {
		$preset = in_array( $settings['theme_preset'], array( 'clean', 'tinted', 'minimal', 'bordered' ), true )
			? $settings['theme_preset']
			: 'clean';

		$collapsible = isset( $slot_overrides['collapsible'] ) && '' !== $slot_overrides['collapsible']
			? ( '1' === $slot_overrides['collapsible'] || 'true' === $slot_overrides['collapsible'] )
			: ( '1' === (string) $settings['collapsible'] );

		$show_rt = isset( $slot_overrides['rt'] ) && '' !== $slot_overrides['rt']
			? ( '1' === $slot_overrides['rt'] || 'true' === $slot_overrides['rt'] )
			: ( '1' === (string) $settings['show_reading_time'] );

		$show_num  = ( '1' === (string) $settings['hierarchical_num'] );
		$collapsed = $collapsible && ( '1' === (string) $settings['default_collapsed'] );
		$aria      = Gawao_TOC_I18n::get_frontend_aria();

		$classes = array(
			'gawao-toc-card',
			'is-' . $preset,
		);
		if ( $collapsed ) {
			$classes[] = 'is-collapsed';
		}

		$rt_html = '';
		if ( $show_rt ) {
			$rt_label = Gawao_TOC_I18n::format_reading_time( $read_minutes );
			$rt_html  = sprintf(
				'<span class="gawao-toc-rt"><svg class="gawao-toc-ico" viewBox="0 0 20 20" width="13" height="13" aria-hidden="true"><path fill="currentColor" d="M10 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16Zm0 1.6a6.4 6.4 0 1 1 0 12.8 6.4 6.4 0 0 1 0-12.8Zm-.8 2.4v4.4l3.4 2 .8-1.3-2.6-1.5V6h-1.6Z"/></svg><span>%s</span></span>',
				esc_html( $rt_label )
			);
		}

		$list_html = self::render_toc_list_items( $headings, $show_num );

		$header_inner = sprintf(
			'<span class="gawao-toc-title-wrap"><svg class="gawao-toc-ico gawao-toc-brand-ico" viewBox="0 0 20 20" width="17" height="17" aria-hidden="true"><path fill="currentColor" d="M3 4.5A1.5 1.5 0 0 1 4.5 3h11a1.5 1.5 0 0 1 0 3h-11A1.5 1.5 0 0 1 3 4.5Zm0 5.5A1.5 1.5 0 0 1 4.5 8.5h11a1.5 1.5 0 0 1 0 3h-11A1.5 1.5 0 0 1 3 10Zm1.5 4a1.5 1.5 0 0 0 0 3h7a1.5 1.5 0 0 0 0-3h-7Z"/></svg><span class="gawao-toc-title">%s</span></span>',
			esc_html( $title )
		);

		if ( $collapsible ) {
			$header_html = sprintf(
				'<button type="button" class="gawao-toc-head gawao-toc-toggle" aria-expanded="%1$s" aria-label="%2$s">%3$s<span class="gawao-toc-meta">%4$s<svg class="gawao-toc-chev" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.5 4.5 4.5 4.5-4.5"/></svg></span></button>',
				$collapsed ? 'false' : 'true',
				esc_attr( $aria['toggle'] ),
				$header_inner,
				$rt_html
			);
		} else {
			$header_html = sprintf(
				'<div class="gawao-toc-head">%1$s<span class="gawao-toc-meta">%2$s</span></div>',
				$header_inner,
				$rt_html
			);
		}

		return sprintf(
			'<nav class="%1$s" aria-label="%2$s" data-gtoc-card="1" data-default-collapsed="%3$s">%4$s<div class="gawao-toc-body"><div class="gawao-toc-inner">%5$s</div></div></nav>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $title ),
			$collapsed ? '1' : '0',
			$header_html,
			$list_html
		);
	}

	/**
	 * Render flat depth-annotated `<ol class="gawao-toc-list">` for clean CSS indentation & zero broken nested DOM tags.
	 *
	 * @param array<int,array<string,mixed>> $headings Parsed headings with `depth` and `num`.
	 * @param bool                           $show_num Whether to display hierarchical numbers.
	 * @return string
	 */
	public static function render_toc_list_items( $headings, $show_num = true ) {
		$items = '';
		foreach ( $headings as $h ) {
			$depth    = isset( $h['depth'] ) ? (int) $h['depth'] : 0;
			$num_html = $show_num
				? sprintf( '<span class="gawao-toc-num">%s</span>', esc_html( (string) $h['num'] ) )
				: '';
			$items   .= sprintf(
				'<li class="gawao-toc-item is-d%1$d"><a class="gawao-toc-link" href="#%2$s" data-gtoc-target="%2$s">%3$s<span class="gawao-toc-txt">%4$s</span></a></li>',
				$depth,
				esc_attr( (string) $h['id'] ),
				$num_html,
				esc_html( (string) $h['text'] )
			);
		}
		return '<ol class="gawao-toc-list">' . $items . '</ol>';
	}

	/**
	 * Insert the Inline TOC Card into `$html` at the configured placement.
	 *
	 * @param string $html     Article HTML.
	 * @param string $card     Rendered Inline TOC Card HTML.
	 * @param string $position Placement slug.
	 * @return string
	 */
	private static function insert_inline_card( $html, $card, $position ) {
		if ( 'top' === $position ) {
			return $card . "\n" . $html;
		}

		if ( 'after_first_paragraph' === $position ) {
			if ( preg_match( '/<\/p>/iu', $html, $m, PREG_OFFSET_CAPTURE ) ) {
				$pos = $m[0][1] + strlen( $m[0][0] );
				return substr( $html, 0, $pos ) . "\n" . $card . substr( $html, $pos );
			}
			return $card . "\n" . $html;
		}

		if ( 'after_first_heading' === $position ) {
			if ( preg_match( '/<h[2-4]\b[^>]*>.*?<\/h[2-4]>/isu', $html, $m, PREG_OFFSET_CAPTURE ) ) {
				$pos = $m[0][1] + strlen( $m[0][0] );
				return substr( $html, 0, $pos ) . "\n" . $card . substr( $html, $pos );
			}
			return $card . "\n" . $html;
		}

		// Default: 'before_first_heading'.
		if ( preg_match( '/<h[2-4]\b[^>]*>/iu', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			$pos = $m[0][1];
			return substr( $html, 0, $pos ) . $card . "\n" . substr( $html, $pos );
		}

		return $card . "\n" . $html;
	}

	/**
	 * Extract overrides from the first `.gawao-toc-slot` placeholder in content.
	 *
	 * @param string $html Content HTML containing `.gawao-toc-slot`.
	 * @return array<string,mixed>
	 */
	private static function extract_first_slot_overrides( $html ) {
		$out = array();
		if ( ! preg_match( '/<div class="gawao-toc-slot"([^>]*)><\/div>/i', $html, $m ) ) {
			return $out;
		}
		$attr_str = $m[1];

		foreach ( array( 'title', 'levels', 'min', 'collapsible', 'rt' ) as $key ) {
			if ( preg_match( '/\bdata-' . $key . '="([^"]*)"/i', $attr_str, $am ) ) {
				$val = html_entity_decode( $am[1], ENT_QUOTES, 'UTF-8' );
				if ( '' !== $val ) {
					$out[ $key ] = $val;
				}
			}
		}

		if ( ! empty( $out['levels'] ) ) {
			$parts  = preg_split( '/[\s,]+/', strtolower( (string) $out['levels'] ) );
			$levels = array();
			if ( is_array( $parts ) ) {
				foreach ( $parts as $p ) {
					$p = trim( $p );
					if ( in_array( $p, array( '2', '3', '4' ), true ) ) {
						$p = 'h' . $p;
					}
					if ( in_array( $p, array( 'h2', 'h3', 'h4' ), true ) ) {
						$levels[] = $p;
					}
				}
			}
			$out['levels'] = array_values( array_unique( $levels ) );
		}

		if ( isset( $out['min'] ) ) {
			$out['min'] = absint( $out['min'] );
		}

		return $out;
	}

	/**
	 * Render GPU Reading Progress Bar and Smart Floating TOC Pill + Upward Popover Drawer in `wp_footer`.
	 */
	public static function render_footer_widgets() {
		if ( is_admin() || ( ! self::$active_progress && null === self::$active_toc ) ) {
			return;
		}

		$settings = self::get_settings();

		// 1. GPU-Accelerated Top/Bottom Reading Progress Bar.
		if ( self::$active_progress && in_array( $settings['progress_position'], array( 'top', 'bottom' ), true ) ) {
			printf(
				'<div class="gawao-toc-progress is-%1$s" aria-hidden="true"><div class="gawao-toc-progress-bar" id="gawao-toc-progress-bar"></div></div>',
				esc_attr( (string) $settings['progress_position'] )
			);
		}

		// 2. Smart Floating TOC Pill + Upward Popover Drawer.
		if ( null !== self::$active_toc && '1' === (string) $settings['floating_enabled'] ) {
			$pos_class  = ( 'bottom_left' === $settings['floating_position'] ) ? 'is-left' : 'is-right';
			$dock_class = ( '1' === (string) $settings['ultrawide_autodock'] ) ? ' is-autodock' : '';
			$pill_label = Gawao_TOC_I18n::get_floating_pill_label();
			$aria       = Gawao_TOC_I18n::get_frontend_aria();
			$show_num   = ( '1' === (string) $settings['hierarchical_num'] );
			$list_html  = self::render_toc_list_items( self::$active_toc['headings'], $show_num );
			$rt_label   = Gawao_TOC_I18n::format_reading_time( (int) self::$active_toc['read_minutes'] );

			printf(
				'<div class="gawao-toc-float %1$s%2$s" id="gawao-toc-float">' .
				'<div class="gawao-toc-drawer" id="gawao-toc-drawer" role="dialog" aria-modal="false" aria-label="%3$s" hidden>' .
					'<div class="gawao-toc-drawer-head">' .
						'<div class="gawao-toc-drawer-title"><strong>%4$s</strong><span>%5$s</span></div>' .
						'<button type="button" class="gawao-toc-drawer-close" data-gtoc-close aria-label="%6$s">&times;</button>' .
					'</div>' .
					'<nav class="gawao-toc-drawer-body" aria-label="%3$s">%7$s</nav>' .
				'</div>' .
				'<button type="button" class="gawao-toc-pill" id="gawao-toc-pill" aria-expanded="false" aria-controls="gawao-toc-drawer">' .
					'<svg class="gawao-toc-ico" viewBox="0 0 20 20" width="15" height="15" aria-hidden="true"><path fill="currentColor" d="M3 4.5A1.5 1.5 0 0 1 4.5 3h11a1.5 1.5 0 0 1 0 3h-11A1.5 1.5 0 0 1 3 4.5Zm0 5.5A1.5 1.5 0 0 1 4.5 8.5h11a1.5 1.5 0 0 1 0 3h-11A1.5 1.5 0 0 1 3 10Zm1.5 4a1.5 1.5 0 0 0 0 3h7a1.5 1.5 0 0 0 0-3h-7Z"/></svg>' .
					'<span class="gawao-toc-pill-lbl">%8$s</span>' .
					'<span class="gawao-toc-pill-sep" aria-hidden="true">&middot;</span>' .
					'<span class="gawao-toc-pill-pct" id="gawao-toc-pct">0%%</span>' .
				'</button>' .
				'</div>',
				esc_attr( $pos_class ),
				esc_attr( $dock_class ),
				esc_attr( (string) self::$active_toc['title'] ),
				esc_html( (string) self::$active_toc['title'] ),
				esc_html( $rt_label ),
				esc_attr( $aria['close'] ),
				$list_html, // Already escaped in `render_toc_list_items()`.
				esc_html( $pill_label )
			);
		}
	}

	/**
	 * Sanitize a `#rrggbb` or `#rgb` hex color string with a safe fallback.
	 *
	 * @param string $color    Raw color input.
	 * @param string $fallback Fallback hex color.
	 * @return string
	 */
	public static function sanitize_hex_or_default( $color, $fallback = '#1a73e8' ) {
		$clean = sanitize_hex_color( trim( $color ) );
		return ( is_string( $clean ) && '' !== $clean ) ? $clean : $fallback;
	}
}
