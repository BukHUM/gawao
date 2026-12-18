<?php
/**
 * Gawao Lite Video & Embed Facade — < 5 KB Facade Renderer, Interactive Chapters & GSC Schema Engine
 *
 * Hooks `embed_oembed_html`, `render_block`, `the_content`, and `[gawao_video]` shortcode to
 * replace heavy YouTube/Shorts/Vimeo iframes with an accessible, privacy-enhanced HTML facade,
 * clickable chapter timestamp pills, conditional asset enqueueing, and GSC-smart `VideoObject`
 * JSON-LD structured data.
 *
 * @package Gawao_Lite_Embed
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Lite_Embed_Facade {

	/**
	 * Option name storing plugin settings.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'gawao_lite_embed_settings';

	/**
	 * Post meta key marking a post/page as a Dedicated Video Watch Page for Google Search Console.
	 *
	 * @var string
	 */
	const META_WATCH_PAGE = '_gawao_lite_embed_watch_page';

	/**
	 * Post meta key for optional custom VideoObject Schema title.
	 *
	 * @var string
	 */
	const META_SCHEMA_TITLE = '_gawao_lite_embed_schema_title';

	/**
	 * Post meta key for optional custom VideoObject Schema description.
	 *
	 * @var string
	 */
	const META_SCHEMA_DESC = '_gawao_lite_embed_schema_desc';

	/**
	 * Whether at least one facade has been rendered during the current HTTP request.
	 *
	 * @var bool
	 */
	private static $assets_enqueued = false;

	/**
	 * Videos rendered during the current request (for `VideoObject` JSON-LD output in `wp_footer`).
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private static $rendered_videos = array();

	/**
	 * Sequential counter for accessible element IDs.
	 *
	 * @var int
	 */
	private static $instance_counter = 0;

	/**
	 * Boot frontend hooks and shortcodes.
	 */
	public static function init() {
		add_shortcode( 'gawao_video', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_and_maybe_enqueue_assets' ), 10 );
		add_filter( 'embed_oembed_html', array( __CLASS__, 'filter_oembed_html' ), 20, 4 );
		add_filter( 'render_block', array( __CLASS__, 'filter_render_block' ), 20, 2 );
		add_filter( 'the_content', array( __CLASS__, 'filter_the_content' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'output_json_ld_schema' ), 30 );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'enable_auto_facade'       => '1',
			'enable_youtube'           => '1',
			'enable_vimeo'             => '1',
			'local_webp_proxy'         => '1',
			'webp_quality'             => 82,
			'privacy_nocookie'         => '1',
			'play_button_style'        => 'youtube',
			'show_title_overlay'       => '1',
			'show_privacy_badge'       => '0',
			'schema_mode'              => 'watch_only',
			'enable_legacy_lyte'       => '1',
			'delete_data_on_uninstall' => '0',
		);
	}

	/**
	 * Get merged plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_default_settings() );
	}

	/**
	 * Register frontend CSS & JS (`< 5 KB` combined, 0 jQuery, 0 cookies) and pre-enqueue in `<head>`
	 * ONLY when the queried singular post visibly contains a supported video embed or shortcode.
	 */
	public static function register_and_maybe_enqueue_assets() {
		wp_register_style(
			'gawao-lite-embed',
			GAWAO_LITE_EMBED_URL . 'assets/lite-embed.css',
			array(),
			GAWAO_LITE_EMBED_VERSION
		);

		wp_register_script(
			'gawao-lite-embed',
			GAWAO_LITE_EMBED_URL . 'assets/lite-embed.js',
			array(),
			GAWAO_LITE_EMBED_VERSION,
			true
		);

		if ( self::$assets_enqueued ) {
			wp_enqueue_style( 'gawao-lite-embed' );
			wp_enqueue_script( 'gawao-lite-embed' );
			return;
		}

		// Pre-detect in singular post_content so CSS prints cleanly inside <head> (zero FOUC),
		// while pages without videos still load 0 bytes.
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && '' !== $post->post_content ) {
				if ( self::content_likely_has_video( $post->post_content ) ) {
					self::enqueue_assets();
				}
			}
		}
	}

	/**
	 * Fast substring check on post_content to pre-enqueue `<head>` CSS only on pages with videos.
	 *
	 * @param string $content Raw post content.
	 * @return bool
	 */
	private static function content_likely_has_video( $content ) {
		$needles = array(
			'[gawao_video',
			'youtube.com/',
			'youtu.be/',
			'youtube-nocookie.com/',
			'vimeo.com/',
			'[lyte',
			'httpv://',
			'httpvh://',
		);

		foreach ( $needles as $needle ) {
			if ( false !== stripos( $content, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Ensure `< 5 KB` frontend CSS & JS are enqueued when a facade renders.
	 */
	public static function enqueue_assets() {
		self::$assets_enqueued = true;
		wp_enqueue_style( 'gawao-lite-embed' );
		wp_enqueue_script( 'gawao-lite-embed' );
	}

	/**
	 * Check whether automatic iframe-to-facade conversion should run on this request.
	 *
	 * @return bool
	 */
	private static function should_auto_transform() {
		if ( is_admin() || is_feed() || wp_doing_ajax() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		$settings = self::get_settings();
		return '1' === (string) $settings['enable_auto_facade'];
	}

	/**
	 * Detect whether an HTML snippet is already wrapped by Gawao Lite Video or Gawao Theme `.gawao-yt-lite`.
	 *
	 * @param string $html HTML fragment.
	 * @return bool
	 */
	public static function is_already_wrapped( $html ) {
		if ( '' === $html ) {
			return false;
		}
		return (
			false !== strpos( $html, 'gawao-lite-video' ) ||
			false !== strpos( $html, 'gawao-yt-lite' ) ||
			false !== strpos( $html, 'data-gle-embed' ) ||
			false !== strpos( $html, 'lyte-wrapper' )
		);
	}

	/**
	 * Filter `embed_oembed_html` to convert YouTube & Vimeo oEmbeds into lightweight facades.
	 *
	 * @param string|false $cache   Cached HTML markup for embed.
	 * @param string       $url     The attempted embed URL.
	 * @param array        $attr    Shortcode attributes.
	 * @param int          $post_id Post ID.
	 * @return string|false
	 */
	public static function filter_oembed_html( $cache, $url, $attr, $post_id ) {
		if ( ! is_string( $cache ) || '' === $cache || ! self::should_auto_transform() ) {
			return $cache;
		}

		if ( self::is_already_wrapped( $cache ) ) {
			return $cache;
		}

		$parsed = self::parse_video_url( (string) $url );
		if ( null === $parsed ) {
			return self::convert_iframes_in_fragment( $cache );
		}

		if ( ! self::is_provider_enabled( $parsed['provider'] ) ) {
			return $cache;
		}

		$title = self::extract_iframe_title( $cache );

		return self::render_facade(
			array(
				'provider' => $parsed['provider'],
				'id'       => $parsed['id'],
				'hash'     => $parsed['hash'],
				'start'    => $parsed['start'],
				'aspect'   => $parsed['is_short'] ? '9:16' : '16:9',
				'title'    => $title,
				'chapters' => '',
				'schema'   => 'auto',
			)
		);
	}

	/**
	 * Filter Gutenberg `core/embed` and `core/html` blocks.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block metadata & attributes.
	 * @return string
	 */
	public static function filter_render_block( $block_content, $block ) {
		if ( '' === $block_content || ! self::should_auto_transform() ) {
			return $block_content;
		}

		$block_name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( ! in_array( $block_name, array( 'core/embed', 'core/html' ), true ) ) {
			return $block_content;
		}

		if ( self::is_already_wrapped( $block_content ) ) {
			return $block_content;
		}

		// Check explicit URL attribute on `core/embed` (preserves `/shorts/` detection!).
		$hint_url = '';
		if ( 'core/embed' === $block_name && ! empty( $block['attrs']['url'] ) ) {
			$hint_url = (string) $block['attrs']['url'];
		}

		return self::convert_iframes_in_fragment( $block_content, $hint_url );
	}

	/**
	 * Filter `the_content` to catch raw YouTube/Vimeo iframes in Classic Editor / custom HTML,
	 * safely skipping any existing `.gawao-lite-video` or Gawao Theme `.gawao-yt-lite` wrappers.
	 *
	 * @param string $content Post HTML content.
	 * @return string
	 */
	public static function filter_the_content( $content ) {
		if ( ! is_string( $content ) || '' === $content || false === stripos( $content, '<iframe' ) ) {
			return $content;
		}
		if ( ! self::should_auto_transform() ) {
			return $content;
		}

		return self::convert_iframes_in_fragment( $content );
	}

	/**
	 * Replace eligible YouTube/Vimeo `<iframe>` tags inside an HTML fragment while guaranteeing
	 * zero double-wrapping of existing `.gawao-lite-video` or `.gawao-yt-lite` containers.
	 *
	 * @param string $html     HTML fragment.
	 * @param string $hint_url Optional original oEmbed URL (used to detect `/shorts/`).
	 * @return string
	 */
	public static function convert_iframes_in_fragment( $html, $hint_url = '' ) {
		if ( false === stripos( $html, '<iframe' ) ) {
			return $html;
		}

		$hint_parsed = '' !== $hint_url ? self::parse_video_url( $hint_url ) : null;

		$result = preg_replace_callback(
			'~<iframe\b([^>]*)>\s*</iframe>~is',
			function ( $matches ) use ( $html, $hint_parsed ) {
				$full_tag = $matches[0];
				$attrs    = $matches[1];

				// Skip iframes marked with data-no-lazy / data-no-facade / gawao-no-facade.
				if ( preg_match( '~\b(?:data-no-facade|data-no-lazy|gawao-no-facade)\b~i', $attrs ) ) {
					return $full_tag;
				}

				// Inspect surrounding context before this iframe to never double-wrap theme facades.
				$pos = strpos( $html, $full_tag );
				if ( false !== $pos ) {
					$start_ctx = max( 0, $pos - 320 );
					$before    = substr( $html, $start_ctx, $pos - $start_ctx );
					if ( self::is_already_wrapped( $before ) ) {
						return $full_tag;
					}
				}

				$src = '';
				if ( preg_match( '~\bsrc\s*=\s*(["\'])([^"\']+)\1~i', $attrs, $src_match ) ) {
					$src = html_entity_decode( $src_match[2], ENT_QUOTES, 'UTF-8' );
				}
				if ( '' === $src && preg_match( '~\bdata-src\s*=\s*(["\'])([^"\']+)\1~i', $attrs, $dsrc_match ) ) {
					$src = html_entity_decode( $dsrc_match[2], ENT_QUOTES, 'UTF-8' );
				}

				if ( '' === $src ) {
					return $full_tag;
				}

				$parsed = self::parse_video_url( $src );
				if ( null === $parsed ) {
					return $full_tag;
				}

				if ( ! self::is_provider_enabled( $parsed['provider'] ) ) {
					return $full_tag;
				}

				$is_short = $parsed['is_short'];
				if ( ! $is_short && is_array( $hint_parsed ) && ! empty( $hint_parsed['is_short'] ) ) {
					$is_short = true;
				}

				// Also detect vertical iframe dimensions (e.g. width="315" height="560").
				if ( ! $is_short ) {
					$w = preg_match( '~\bwidth\s*=\s*["\']?(\d+)~i', $attrs, $wm ) ? (int) $wm[1] : 0;
					$h = preg_match( '~\bheight\s*=\s*["\']?(\d+)~i', $attrs, $hm ) ? (int) $hm[1] : 0;
					if ( $w > 0 && $h > 0 && ( $h / $w ) >= 1.5 ) {
						$is_short = true;
					}
				}

				$title = self::extract_iframe_title( $full_tag );

				return self::render_facade(
					array(
						'provider' => $parsed['provider'],
						'id'       => $parsed['id'],
						'hash'     => $parsed['hash'],
						'start'    => $parsed['start'],
						'aspect'   => $is_short ? '9:16' : '16:9',
						'title'    => $title,
						'chapters' => '',
						'schema'   => 'auto',
					)
				);
			},
			$html
		);

		return is_string( $result ) ? $result : $html;
	}

	/**
	 * Shortcode handler for `[gawao_video]`.
	 *
	 * Usage:
	 * `[gawao_video url="https://youtu.be/..." title="..." aspect="16:9" chapters="00:00 Overview | 01:25 Setup" schema="auto"]`
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'url'      => '',
				'id'       => '',
				'provider' => 'youtube',
				'title'    => '',
				'aspect'   => 'auto',
				'poster'   => '',
				'start'    => '',
				'chapters' => '',
				'schema'   => 'auto',
			),
			$atts,
			'gawao_video'
		);

		$url    = trim( (string) $atts['url'] );
		$parsed = '' !== $url ? self::parse_video_url( $url ) : null;

		if ( null === $parsed && '' !== trim( (string) $atts['id'] ) ) {
			$prov   = 'vimeo' === strtolower( trim( (string) $atts['provider'] ) ) ? 'vimeo' : 'youtube';
			$raw_id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $atts['id'] );
			if ( '' !== $raw_id ) {
				$parsed = array(
					'provider' => $prov,
					'id'       => $raw_id,
					'hash'     => '',
					'is_short' => false,
					'start'    => 0,
				);
			}
		}

		if ( null === $parsed ) {
			return '';
		}

		$aspect = strtolower( trim( (string) $atts['aspect'] ) );
		if ( 'auto' === $aspect || '' === $aspect ) {
			$aspect = $parsed['is_short'] ? '9:16' : '16:9';
		}

		$start = $parsed['start'];
		if ( '' !== trim( (string) $atts['start'] ) ) {
			$start = self::parse_timestamp_to_seconds( (string) $atts['start'] );
		}

		return self::render_facade(
			array(
				'provider' => $parsed['provider'],
				'id'       => $parsed['id'],
				'hash'     => $parsed['hash'],
				'start'    => $start,
				'aspect'   => $aspect,
				'title'    => (string) $atts['title'],
				'poster'   => (string) $atts['poster'],
				'chapters' => (string) $atts['chapters'],
				'schema'   => (string) $atts['schema'],
			)
		);
	}

	/**
	 * Render a lightweight accessible HTML video facade (+ interactive chapters bar if provided).
	 *
	 * @param array<string,mixed> $args Facade arguments.
	 * @return string
	 */
	public static function render_facade( array $args ) {
		$settings = self::get_settings();

		$provider = ( isset( $args['provider'] ) && 'vimeo' === $args['provider'] ) ? 'vimeo' : 'youtube';
		$video_id = isset( $args['id'] ) ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $args['id'] ) : '';
		if ( '' === $video_id ) {
			return '';
		}

		$vimeo_hash = isset( $args['hash'] ) ? preg_replace( '/[^a-zA-Z0-9]/', '', (string) $args['hash'] ) : '';
		$start      = isset( $args['start'] ) ? max( 0, (int) $args['start'] ) : 0;
		$title      = isset( $args['title'] ) ? trim( wp_strip_all_tags( (string) $args['title'] ) ) : '';

		// Ignore generic iframe placeholder titles like "YouTube video player".
		if ( in_array( strtolower( $title ), array( 'youtube video player', 'vimeo video player' ), true ) ) {
			$title = '';
		}

		$aspect_map   = array(
			'16:9' => 'gle-ar-16-9',
			'9:16' => 'gle-ar-9-16',
			'4:3'  => 'gle-ar-4-3',
			'1:1'  => 'gle-ar-1-1',
		);
		$aspect_raw   = isset( $args['aspect'] ) ? (string) $args['aspect'] : '16:9';
		$aspect_class = isset( $aspect_map[ $aspect_raw ] ) ? $aspect_map[ $aspect_raw ] : 'gle-ar-16-9';

		$custom_poster = isset( $args['poster'] ) ? esc_url_raw( trim( (string) $args['poster'] ) ) : '';
		if ( '' !== $custom_poster ) {
			$thumb_url = $custom_poster;
		} else {
			$local_proxy = '1' === (string) $settings['local_webp_proxy'];
			$quality     = isset( $settings['webp_quality'] ) ? (int) $settings['webp_quality'] : 82;
			$thumb_url   = Gawao_Lite_Embed_Thumb_Cache::get_thumbnail_url( $provider, $video_id, $local_proxy, $quality, $vimeo_hash );
		}

		$nocookie   = '1' === (string) $settings['privacy_nocookie'];
		$embed_base = self::build_embed_base_url( $provider, $video_id, $nocookie, $vimeo_hash );
		$watch_url  = self::build_watch_url( $provider, $video_id, $vimeo_hash );

		$chapters = isset( $args['chapters'] ) ? self::parse_chapters( (string) $args['chapters'] ) : array();

		$schema_attr = isset( $args['schema'] ) ? strtolower( trim( (string) $args['schema'] ) ) : 'auto';
		if ( ! in_array( $schema_attr, array( 'auto', 'yes', 'no', '1', '0', 'true', 'false' ), true ) ) {
			$schema_attr = 'auto';
		}
		if ( in_array( $schema_attr, array( '1', 'true' ), true ) ) {
			$schema_attr = 'yes';
		} elseif ( in_array( $schema_attr, array( '0', 'false' ), true ) ) {
			$schema_attr = 'no';
		}

		// Enqueue < 5 KB CSS + JS ONLY because a facade actually rendered!
		self::enqueue_assets();

		// Record video for GSC-smart VideoObject JSON-LD in wp_footer.
		$record_key = $provider . ':' . $video_id;
		if ( ! isset( self::$rendered_videos[ $record_key ] ) || 'yes' === $schema_attr || ! empty( $chapters ) ) {
			self::$rendered_videos[ $record_key ] = array(
				'provider'    => $provider,
				'id'          => $video_id,
				'title'       => $title,
				'thumb_url'   => $thumb_url,
				'embed_url'   => $embed_base,
				'watch_url'   => $watch_url,
				'chapters'    => $chapters,
				'schema_attr' => $schema_attr,
			);
		}

		++self::$instance_counter;
		$uid = 'gle-' . self::$instance_counter;

		$play_style = isset( $settings['play_button_style'] ) ? (string) $settings['play_button_style'] : 'youtube';
		if ( ! in_array( $play_style, array( 'youtube', 'brand', 'minimal' ), true ) ) {
			$play_style = 'youtube';
		}

		$aria_play = Gawao_Lite_Embed_I18n::get_play_aria_label( $title );
		$img_alt   = '' !== $title ? $title : $aria_play;

		$classes = array(
			'gawao-lite-video',
			$aspect_class,
			'gle-btn-' . $play_style,
		);

		$html  = '<div class="gawao-lite-video-wrap' . ( 'gle-ar-9-16' === $aspect_class ? ' is-vertical' : '' ) . '">';
		$html .= sprintf(
			'<div id="%1$s" class="%2$s" data-gle-embed="%3$s" data-provider="%4$s" data-start="%5$d" data-title="%6$s">',
			esc_attr( $uid ),
			esc_attr( implode( ' ', $classes ) ),
			esc_url( $embed_base ),
			esc_attr( $provider ),
			(int) $start,
			esc_attr( $aria_play )
		);

		$html .= sprintf(
			'<img class="gle-poster" src="%1$s" alt="%2$s" loading="lazy" decoding="async" />',
			esc_attr( $thumb_url ),
			esc_attr( $img_alt )
		);

		if ( '' !== $title && '1' === (string) $settings['show_title_overlay'] ) {
			$html .= '<div class="gle-title">' . esc_html( $title ) . '</div>';
		}

		$html .= sprintf(
			'<button type="button" class="gle-play" aria-label="%s">',
			esc_attr( $aria_play )
		);
		$html .= self::get_play_icon_svg( $play_style );
		$html .= '</button>';

		if ( '1' === (string) $settings['show_privacy_badge'] ) {
			$html .= '<span class="gle-priv" aria-hidden="true">' . esc_html( Gawao_Lite_Embed_I18n::get_privacy_caption( $provider ) ) . '</span>';
		}

		$html .= '</div>';

		// Interactive Chapter Timestamps Bar underneath the player.
		if ( ! empty( $chapters ) ) {
			$html .= sprintf(
				'<nav class="gle-chapters" data-for="%1$s" aria-label="%2$s">',
				esc_attr( $uid ),
				esc_attr( Gawao_Lite_Embed_I18n::get_chapters_aria_label() )
			);
			foreach ( $chapters as $ch ) {
				$html .= sprintf(
					'<button type="button" class="gle-chap" data-seek="%1$d"><span class="gle-chap-t">%2$s</span><span class="gle-chap-l">%3$s</span></button>',
					(int) $ch['seconds'],
					esc_html( $ch['time'] ),
					esc_html( $ch['label'] )
				);
			}
			$html .= '</nav>';
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Output GSC-Smart `VideoObject` JSON-LD Schema in `wp_footer`.
	 */
	public static function output_json_ld_schema() {
		if ( empty( self::$rendered_videos ) || ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}

		$settings      = self::get_settings();
		$schema_mode   = isset( $settings['schema_mode'] ) ? (string) $settings['schema_mode'] : 'watch_only';
		$is_watch_page = '1' === (string) get_post_meta( $post->ID, self::META_WATCH_PAGE, true );
		$meta_title    = trim( (string) get_post_meta( $post->ID, self::META_SCHEMA_TITLE, true ) );
		$meta_desc     = trim( (string) get_post_meta( $post->ID, self::META_SCHEMA_DESC, true ) );

		$post_title = trim( wp_strip_all_tags( get_the_title( $post ) ) );
		$post_desc  = $meta_desc;
		if ( '' === $post_desc ) {
			$raw_excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( strip_shortcodes( wp_strip_all_tags( $post->post_content ) ), 32, '...' );
			$post_desc   = trim( wp_strip_all_tags( (string) $raw_excerpt ) );
		}
		if ( '' === $post_desc ) {
			$post_desc = '' !== $post_title ? $post_title : get_bloginfo( 'name' );
		}

		$upload_date = get_the_date( 'c', $post );
		$permalink   = get_permalink( $post );
		$schemas     = array();

		foreach ( self::$rendered_videos as $video ) {
			$attr = $video['schema_attr'];

			if ( 'no' === $attr ) {
				continue;
			}

			$should_emit = false;
			if ( 'yes' === $attr ) {
				$should_emit = true;
			} elseif ( 'always' === $schema_mode ) {
				$should_emit = true;
			} elseif ( 'watch_only' === $schema_mode && $is_watch_page ) {
				$should_emit = true;
			}

			if ( ! $should_emit ) {
				continue;
			}

			$video_name = '' !== $meta_title ? $meta_title : ( '' !== $video['title'] ? $video['title'] : $post_title );
			if ( '' === $video_name ) {
				$video_name = get_bloginfo( 'name' );
			}

			$thumbs = array();
			if ( '' !== $video['thumb_url'] && 0 !== strpos( $video['thumb_url'], 'data:' ) ) {
				$thumbs[] = $video['thumb_url'];
			} elseif ( 'youtube' === $video['provider'] ) {
				$thumbs[] = 'https://i.ytimg.com/vi/' . rawurlencode( $video['id'] ) . '/hqdefault.jpg';
			}

			$embed_clean = strtok( (string) $video['embed_url'], '?' );

			$item = array(
				'@context'     => 'https://schema.org',
				'@type'        => 'VideoObject',
				'name'         => $video_name,
				'description'  => $post_desc,
				'uploadDate'   => $upload_date,
				'embedUrl'     => $embed_clean,
				'contentUrl'   => $video['watch_url'],
			);

			if ( ! empty( $thumbs ) ) {
				$item['thumbnailUrl'] = $thumbs;
			}

			// Add Google Key Moments `Clip` structured data when interactive chapters are present.
			if ( ! empty( $video['chapters'] ) && is_string( $permalink ) && '' !== $permalink ) {
				$clips = array();
				$count = count( $video['chapters'] );
				for ( $i = 0; $i < $count; $i++ ) {
					$ch   = $video['chapters'][ $i ];
					$clip = array(
						'@type'       => 'Clip',
						'name'        => $ch['label'],
						'startOffset' => (int) $ch['seconds'],
						'url'         => $permalink . '#t=' . (int) $ch['seconds'],
					);
					if ( isset( $video['chapters'][ $i + 1 ] ) && (int) $video['chapters'][ $i + 1 ]['seconds'] > (int) $ch['seconds'] ) {
						$clip['endOffset'] = (int) $video['chapters'][ $i + 1 ]['seconds'];
					}
					$clips[] = $clip;
				}
				if ( ! empty( $clips ) ) {
					$item['hasPart'] = $clips;
				}
			}

			$schemas[] = $item;
		}

		if ( empty( $schemas ) ) {
			return;
		}

		$payload = 1 === count( $schemas ) ? $schemas[0] : $schemas;
		echo "\n" . '<script type="application/ld+json" class="gawao-lite-embed-schema">' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Parse a YouTube (watch, youtu.be, embed, shorts, live, youtube-nocookie) or Vimeo URL.
	 *
	 * @param string $url Raw URL string.
	 * @return array{provider:string,id:string,hash:string,is_short:bool,start:int}|null
	 */
	public static function parse_video_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}

		// Protocol-relative iframe src (`//www.youtube.com/embed/...`).
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}

		// Legacy WP YouTube Lyte `httpv://` / `httpvh://` schemes.
		$url = preg_replace( '~^httpv(?:h|s)?://~i', 'https://', $url );

		// 1. YouTube detection.
		if ( preg_match( '~(?:https?://)?(?:www\.|m\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:(?:embed|shorts|live|v)/|watch\?(?:[^#\s]*&)?v=))([a-zA-Z0-9_-]{11})~i', $url, $yt_match ) ) {
			$video_id = $yt_match[1];
			$is_short = (bool) preg_match( '~youtube(?:-nocookie)?\.com/shorts/~i', $url );
			$start    = 0;

			if ( preg_match( '~[?&#](?:start|t)=([0-9hmsHMS]+)~', $url, $tm ) ) {
				$start = self::parse_timestamp_to_seconds( $tm[1] );
			}

			return array(
				'provider' => 'youtube',
				'id'       => $video_id,
				'hash'     => '',
				'is_short' => $is_short,
				'start'    => $start,
			);
		}

		// 2. Vimeo detection (`vimeo.com/123456`, `vimeo.com/123456/abcdef`, `player.vimeo.com/video/123456?h=abcdef`).
		if ( preg_match( '~(?:https?://)?(?:www\.)?(?:player\.vimeo\.com/video/|vimeo\.com/(?:channels/[^/?#\s]+/|groups/[^/?#\s]+/videos/|video/)?)(\d{5,12})(?:/([a-zA-Z0-9]+))?~i', $url, $vm_match ) ) {
			$video_id = $vm_match[1];
			$hash     = isset( $vm_match[2] ) ? $vm_match[2] : '';

			if ( '' === $hash && preg_match( '~[?&]h=([a-zA-Z0-9]+)~', $url, $hm ) ) {
				$hash = $hm[1];
			}

			$start = 0;
			if ( preg_match( '~[#?&]t=([0-9hmsHMS]+)~', $url, $tm ) ) {
				$start = self::parse_timestamp_to_seconds( $tm[1] );
			}

			return array(
				'provider' => 'vimeo',
				'id'       => $video_id,
				'hash'     => $hash,
				'is_short' => false,
				'start'    => $start,
			);
		}

		return null;
	}

	/**
	 * Parse `chapters` attribute (`00:00 Overview | 01:25 Configuration | 03:40 Verification` or newline-separated).
	 *
	 * @param string $raw Raw chapters string.
	 * @return array<int,array{time:string,seconds:int,label:string}>
	 */
	public static function parse_chapters( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return array();
		}

		$parts = preg_split( '~[|\r\n]+~', $raw );
		if ( ! is_array( $parts ) ) {
			return array();
		}

		$chapters = array();
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			if ( preg_match( '~^((?:\d{1,2}:)?\d{1,2}:\d{2})\s+(.+)$~u', $part, $m ) ) {
				$time_str = $m[1];
				$label    = trim( wp_strip_all_tags( $m[2] ) );
				if ( '' !== $label ) {
					$chapters[] = array(
						'time'    => $time_str,
						'seconds' => self::parse_timestamp_to_seconds( $time_str ),
						'label'   => $label,
					);
				}
			}
		}

		return $chapters;
	}

	/**
	 * Convert `MM:SS`, `HH:MM:SS`, `1m25s`, or integer seconds string into seconds.
	 *
	 * @param string $raw Timestamp string.
	 * @return int
	 */
	public static function parse_timestamp_to_seconds( $raw ) {
		$raw = trim( strtolower( (string) $raw ) );
		if ( '' === $raw ) {
			return 0;
		}
		if ( ctype_digit( $raw ) ) {
			return (int) $raw;
		}
		if ( false !== strpos( $raw, ':' ) ) {
			$segs = array_map( 'intval', explode( ':', $raw ) );
			if ( 3 === count( $segs ) ) {
				return ( $segs[0] * 3600 ) + ( $segs[1] * 60 ) + $segs[2];
			}
			if ( 2 === count( $segs ) ) {
				return ( $segs[0] * 60 ) + $segs[1];
			}
		}
		if ( preg_match( '~^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$~', $raw, $m ) ) {
			$h = ! empty( $m[1] ) ? (int) $m[1] : 0;
			$i = ! empty( $m[2] ) ? (int) $m[2] : 0;
			$s = ! empty( $m[3] ) ? (int) $m[3] : 0;
			return ( $h * 3600 ) + ( $i * 60 ) + $s;
		}
		return 0;
	}

	/**
	 * Check whether a video provider is enabled in settings.
	 *
	 * @param string $provider 'youtube' or 'vimeo'.
	 * @return bool
	 */
	private static function is_provider_enabled( $provider ) {
		$settings = self::get_settings();
		if ( 'vimeo' === $provider ) {
			return '1' === (string) $settings['enable_vimeo'];
		}
		return '1' === (string) $settings['enable_youtube'];
	}

	/**
	 * Build privacy-enhanced iframe base URL (without `autoplay=1` until user clicks).
	 *
	 * @param string $provider   'youtube' or 'vimeo'.
	 * @param string $video_id   Clean video ID.
	 * @param bool   $nocookie   Use privacy-enhanced domain / DNT parameter.
	 * @param string $vimeo_hash Optional Vimeo privacy hash.
	 * @return string
	 */
	public static function build_embed_base_url( $provider, $video_id, $nocookie = true, $vimeo_hash = '' ) {
		if ( 'vimeo' === $provider ) {
			$params = array();
			if ( '' !== $vimeo_hash ) {
				$params['h'] = $vimeo_hash;
			}
			if ( $nocookie ) {
				$params['dnt'] = '1';
			}
			$base = 'https://player.vimeo.com/video/' . rawurlencode( $video_id );
			return ! empty( $params ) ? $base . '?' . http_build_query( $params, '', '&' ) : $base;
		}

		$host = $nocookie ? 'https://www.youtube-nocookie.com' : 'https://www.youtube.com';
		return $host . '/embed/' . rawurlencode( $video_id ) . '?rel=0&playsinline=1';
	}

	/**
	 * Build canonical watch URL for `VideoObject.contentUrl`.
	 *
	 * @param string $provider   'youtube' or 'vimeo'.
	 * @param string $video_id   Clean video ID.
	 * @param string $vimeo_hash Optional Vimeo privacy hash.
	 * @return string
	 */
	private static function build_watch_url( $provider, $video_id, $vimeo_hash = '' ) {
		if ( 'vimeo' === $provider ) {
			$base = 'https://vimeo.com/' . rawurlencode( $video_id );
			return '' !== $vimeo_hash ? $base . '/' . rawurlencode( $vimeo_hash ) : $base;
		}
		return 'https://www.youtube.com/watch?v=' . rawurlencode( $video_id );
	}

	/**
	 * Extract `title="..."` attribute from an `<iframe>` HTML snippet.
	 *
	 * @param string $html HTML snippet.
	 * @return string
	 */
	private static function extract_iframe_title( $html ) {
		if ( preg_match( '~\btitle\s*=\s*(["\'])([^"\']+)\1~i', $html, $m ) ) {
			return html_entity_decode( trim( $m[2] ), ENT_QUOTES, 'UTF-8' );
		}
		return '';
	}

	/**
	 * Return crisp inline SVG play button icon matching the selected button style.
	 *
	 * @param string $style 'youtube', 'brand', or 'minimal'.
	 * @return string
	 */
	public static function get_play_icon_svg( $style = 'youtube' ) {
		if ( 'minimal' === $style ) {
			return '<svg viewBox="0 0 64 64" width="64" height="64" aria-hidden="true" focusable="false"><circle cx="32" cy="32" r="30" class="gle-svg-bg"/><path d="M26 21l20 11-20 11V21z" fill="#fff"/></svg>';
		}
		return '<svg viewBox="0 0 68 48" width="68" height="48" aria-hidden="true" focusable="false"><path class="gle-svg-bg" d="M66.5 7.7c-.8-2.9-2.5-5.4-5.4-6.2C55.8.1 34 0 34 0S12.2.1 6.9 1.5c-2.9.8-4.6 3.3-5.4 6.2C.1 13 0 24 0 24s.1 11 1.5 16.3c.8 2.9 2.5 5.4 5.4 6.2C12.2 47.9 34 48 34 48s21.8-.1 27.1-1.5c2.9-.8 4.6-3.3 5.4-6.2C67.9 35 68 24 68 24s-.1-11-1.5-16.3z"/><path d="M45 24L27 14v20" fill="#fff"/></svg>';
	}
}
