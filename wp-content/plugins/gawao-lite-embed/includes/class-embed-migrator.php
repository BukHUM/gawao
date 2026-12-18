<?php
/**
 * Gawao Lite Video & Embed Facade — 1-Click Migration & Legacy Compatibility Aliases
 *
 * Provides seamless `[lyte id="..."]` & `httpv://` fallback compatibility for sites
 * switching from WP YouTube Lyte or Lazy Load for Videos, plus 1-click legacy option import.
 *
 * @package Gawao_Lite_Embed
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Lite_Embed_Migrator {

	/**
	 * Option storing the last 1-click migration timestamp & details.
	 *
	 * @var string
	 */
	const MIGRATION_LOG_KEY = 'gawao_lite_embed_migration_log';

	/**
	 * Boot runtime compatibility aliases on `init` (after other plugins register shortcodes).
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_compatibility_aliases' ), 25 );
		add_filter( 'the_content', array( __CLASS__, 'filter_legacy_httpv_links' ), 8 );
	}

	/**
	 * Register `[lyte]` fallback shortcode when `enable_legacy_lyte` is enabled and WP YouTube Lyte is inactive.
	 */
	public static function register_compatibility_aliases() {
		$settings = Gawao_Lite_Embed_Facade::get_settings();
		if ( '1' !== (string) $settings['enable_legacy_lyte'] ) {
			return;
		}

		if ( ! shortcode_exists( 'lyte' ) ) {
			add_shortcode( 'lyte', array( __CLASS__, 'render_lyte_shortcode' ) );
		}
	}

	/**
	 * Render legacy `[lyte id="VIDEO_ID_OR_URL" /]` shortcodes via Gawao Lite Video Facade.
	 *
	 * @param array|string $atts Legacy `[lyte]` attributes.
	 * @return string
	 */
	public static function render_lyte_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => '',
				'playlist' => '',
				'audio'    => '',
				'title'    => '',
			),
			$atts,
			'lyte'
		);

		$raw_id = trim( (string) $atts['id'] );
		if ( '' === $raw_id ) {
			return '';
		}

		// `[lyte id="..."]` may contain either an 11-char YouTube ID, a full URL, or `v=VIDEO_ID`.
		$parsed = Gawao_Lite_Embed_Facade::parse_video_url( $raw_id );
		if ( null !== $parsed ) {
			return Gawao_Lite_Embed_Facade::render_facade(
				array(
					'provider' => $parsed['provider'],
					'id'       => $parsed['id'],
					'hash'     => $parsed['hash'],
					'start'    => $parsed['start'],
					'aspect'   => $parsed['is_short'] ? '9:16' : '16:9',
					'title'    => (string) $atts['title'],
					'schema'   => 'auto',
				)
			);
		}

		// Strip query suffix if `[lyte id="dQw4w9WgXcQ&start=30"]` was used.
		$start    = 0;
		$clean_id = $raw_id;
		if ( preg_match( '~^([a-zA-Z0-9_-]{11})(?:[?&].*)?$~', $raw_id, $m ) ) {
			$clean_id = $m[1];
			if ( preg_match( '~[?&](?:start|t)=(\d+)~', $raw_id, $tm ) ) {
				$start = (int) $tm[1];
			}
		} else {
			$clean_id = preg_replace( '/[^a-zA-Z0-9_-]/', '', $raw_id );
		}

		if ( '' === $clean_id ) {
			return '';
		}

		return Gawao_Lite_Embed_Facade::render_facade(
			array(
				'provider' => 'youtube',
				'id'       => $clean_id,
				'start'    => $start,
				'aspect'   => '16:9',
				'title'    => (string) $atts['title'],
				'schema'   => 'auto',
			)
		);
	}

	/**
	 * Convert WP YouTube Lyte legacy `httpv://` / `httpvh://` / `httpvs://` standalone URLs in post content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function filter_legacy_httpv_links( $content ) {
		if ( ! is_string( $content ) || false === stripos( $content, 'httpv' ) ) {
			return $content;
		}
		if ( is_admin() || is_feed() ) {
			return $content;
		}

		$settings = Gawao_Lite_Embed_Facade::get_settings();
		if ( '1' !== (string) $settings['enable_legacy_lyte'] ) {
			return $content;
		}

		$converted = preg_replace_callback(
			'~(?:<p>\s*)?(httpv(?:h|s)?://[^\s<"\']+)(?:\s*</p>)?~i',
			function ( $matches ) {
				$parsed = Gawao_Lite_Embed_Facade::parse_video_url( $matches[1] );
				if ( null === $parsed ) {
					return $matches[0];
				}
				return Gawao_Lite_Embed_Facade::render_facade(
					array(
						'provider' => $parsed['provider'],
						'id'       => $parsed['id'],
						'hash'     => $parsed['hash'],
						'start'    => $parsed['start'],
						'aspect'   => $parsed['is_short'] ? '9:16' : '16:9',
						'schema'   => 'auto',
					)
				);
			},
			$content
		);

		return is_string( $converted ) ? $converted : $content;
	}

	/**
	 * Inspect database for WP YouTube Lyte & Lazy Load for Videos options and `[lyte]` / `httpv://` posts.
	 *
	 * @return array{has_lyte_options:bool,has_llv_options:bool,lyte_post_count:int,last_migrated:string}
	 */
	public static function get_legacy_status() {
		global $wpdb;

		$lyte_keys = array( 'lyte_version', 'lyte_yt_api', 'lyte_local_thumb', 'lyte_notification', 'lyte_size', 'lyte_hidef' );
		$has_lyte  = false;
		foreach ( $lyte_keys as $k ) {
			if ( false !== get_option( $k, false ) ) {
				$has_lyte = true;
				break;
			}
		}

		$llv_keys = array( 'll_opt', 'lly_opt', 'llv_opt', 'll_attribute', 'lly_bg_color_play' );
		$has_llv  = false;
		foreach ( $llv_keys as $k ) {
			if ( false !== get_option( $k, false ) ) {
				$has_llv = true;
				break;
			}
		}

		$post_count = 0;
		if ( isset( $wpdb ) && $wpdb instanceof wpdb ) {
			$like_sc    = '%' . $wpdb->esc_like( '[lyte' ) . '%';
			$like_httpv = '%' . $wpdb->esc_like( 'httpv' ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$post_count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','future','private') AND (post_content LIKE %s OR post_content LIKE %s)",
					$like_sc,
					$like_httpv
				)
			);
		}

		$log           = get_option( self::MIGRATION_LOG_KEY, array() );
		$last_migrated = ( is_array( $log ) && ! empty( $log['migrated_at'] ) ) ? (string) $log['migrated_at'] : '';

		return array(
			'has_lyte_options' => $has_lyte,
			'has_llv_options'  => $has_llv,
			'lyte_post_count'  => $post_count,
			'last_migrated'    => $last_migrated,
		);
	}

	/**
	 * Run 1-Click Migration importing compatible settings from WP YouTube Lyte & Lazy Load for Videos.
	 *
	 * @return array{imported_sources:string[],lyte_post_count:int,migrated_at:string}
	 */
	public static function run_migration() {
		$settings = Gawao_Lite_Embed_Facade::get_settings();
		$sources  = array();

		// 1. WP YouTube Lyte settings mapping.
		$lyte_local = get_option( 'lyte_local_thumb', false );
		$lyte_notif = get_option( 'lyte_notification', false );
		$lyte_ver   = get_option( 'lyte_version', false );

		if ( false !== $lyte_local || false !== $lyte_notif || false !== $lyte_ver ) {
			$sources[] = 'WP YouTube Lyte';
			if ( '1' === (string) $lyte_local || 'yes' === strtolower( (string) $lyte_local ) ) {
				$settings['local_webp_proxy'] = '1';
			}
			if ( '' !== trim( (string) $lyte_notif ) && '0' !== (string) $lyte_notif ) {
				$settings['show_privacy_badge'] = '1';
			}
			$settings['privacy_nocookie']   = '1';
			$settings['enable_legacy_lyte'] = '1';
		}

		// 2. Lazy Load for Videos settings mapping.
		$ll_opt  = get_option( 'll_opt', false );
		$lly_opt = get_option( 'lly_opt', false );
		$llv_opt = get_option( 'llv_opt', false );

		if ( false !== $ll_opt || false !== $lly_opt || false !== $llv_opt ) {
			$sources[]                      = 'Lazy Load for Videos';
			$settings['enable_auto_facade'] = '1';
			$settings['enable_youtube']     = '1';
			$settings['enable_vimeo']       = '1';

			if ( is_array( $ll_opt ) && ! empty( $ll_opt['button_style'] ) ) {
				$btn = strtolower( (string) $ll_opt['button_style'] );
				if ( false !== strpos( $btn, 'white' ) || false !== strpos( $btn, 'css' ) ) {
					$settings['play_button_style'] = 'minimal';
				}
			}
		}

		// Always ensure `[lyte]` & `httpv://` alias is active after running migration.
		$settings['enable_legacy_lyte'] = '1';
		$settings['local_webp_proxy']   = '1';

		update_option( Gawao_Lite_Embed_Facade::OPTION_KEY, $settings );

		$status      = self::get_legacy_status();
		$migrated_at = current_time( 'Y-m-d H:i:s' );

		update_option(
			self::MIGRATION_LOG_KEY,
			array(
				'migrated_at'      => $migrated_at,
				'imported_sources' => $sources,
				'lyte_post_count'  => $status['lyte_post_count'],
			),
			false
		);

		return array(
			'imported_sources' => $sources,
			'lyte_post_count'  => $status['lyte_post_count'],
			'migrated_at'      => $migrated_at,
		);
	}
}
