<?php
/**
 * Gawao Code Snippets & Safe Header/Footer — 10 Built-in Zero-Bloat WordPress Tweaks
 *
 * Replaces 5+ micro-plugins with native, zero-overhead WordPress core hooks.
 *
 * @package Gawao_Code_Snippets
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Snippets_Tweaks {

	/**
	 * Ordered catalog of the 10 built-in tweak switches.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function get_catalog() {
		return array(
			'disable_xmlrpc'              => array(
				'title_key'   => 'tw_xmlrpc_title',
				'desc_key'    => 'tw_xmlrpc_desc',
				'cat_key'     => 'tweak_cat_security',
				'cat_badge'   => 'is-red',
				'icon'        => 'dashicons-shield',
				'recommended' => true,
			),
			'disable_rest_users'          => array(
				'title_key'   => 'tw_restusers_title',
				'desc_key'    => 'tw_restusers_desc',
				'cat_key'     => 'tweak_cat_security',
				'cat_badge'   => 'is-red',
				'icon'        => 'dashicons-lock',
				'recommended' => true,
			),
			'remove_wp_version'           => array(
				'title_key'   => 'tw_wpver_title',
				'desc_key'    => 'tw_wpver_desc',
				'cat_key'     => 'tweak_cat_security',
				'cat_badge'   => 'is-red',
				'icon'        => 'dashicons-hidden',
				'recommended' => true,
			),
			'disable_emojis'              => array(
				'title_key'   => 'tw_emojis_title',
				'desc_key'    => 'tw_emojis_desc',
				'cat_key'     => 'tweak_cat_perf',
				'cat_badge'   => 'is-green',
				'icon'        => 'dashicons-performance',
				'recommended' => true,
			),
			'disable_dashicons_guests'    => array(
				'title_key'   => 'tw_dashicons_title',
				'desc_key'    => 'tw_dashicons_desc',
				'cat_key'     => 'tweak_cat_perf',
				'cat_badge'   => 'is-green',
				'icon'        => 'dashicons-visibility',
				'recommended' => true,
			),
			'disable_block_css_non_block' => array(
				'title_key'   => 'tw_blockcss_title',
				'desc_key'    => 'tw_blockcss_desc',
				'cat_key'     => 'tweak_cat_perf',
				'cat_badge'   => 'is-green',
				'icon'        => 'dashicons-editor-table',
				'recommended' => false,
			),
			'disable_self_pingbacks'      => array(
				'title_key'   => 'tw_selfping_title',
				'desc_key'    => 'tw_selfping_desc',
				'cat_key'     => 'tweak_cat_clean',
				'cat_badge'   => 'is-blue',
				'icon'        => 'dashicons-admin-links',
				'recommended' => true,
			),
			'limit_revisions'             => array(
				'title_key'   => 'tw_revisions_title',
				'desc_key'    => 'tw_revisions_desc',
				'cat_key'     => 'tweak_cat_clean',
				'cat_badge'   => 'is-blue',
				'icon'        => 'dashicons-backup',
				'recommended' => true,
			),
			'safe_webp_svg_upload'        => array(
				'title_key'   => 'tw_svgwebp_title',
				'desc_key'    => 'tw_svgwebp_desc',
				'cat_key'     => 'tweak_cat_media',
				'cat_badge'   => 'is-amber',
				'icon'        => 'dashicons-format-image',
				'recommended' => false,
			),
			'disable_rss_feeds'           => array(
				'title_key'   => 'tw_rss_title',
				'desc_key'    => 'tw_rss_desc',
				'cat_key'     => 'tweak_cat_clean',
				'cat_badge'   => 'is-blue',
				'icon'        => 'dashicons-rss',
				'recommended' => false,
			),
		);
	}

	/**
	 * Return default tweaks array (all `'0'` off by default).
	 *
	 * @return array<string,string>
	 */
	public static function get_defaults() {
		$defaults = array();
		foreach ( array_keys( self::get_catalog() ) as $key ) {
			$defaults[ $key ] = '0';
		}
		return $defaults;
	}

	/**
	 * Fetch saved tweaks normalized against catalog keys.
	 *
	 * @return array<string,string>
	 */
	public static function get_settings() {
		$defaults = self::get_defaults();
		$saved    = get_option( Gawao_Snippets_DB::TWEAKS_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		$out = array();
		foreach ( $defaults as $key => $def ) {
			$out[ $key ] = ! empty( $saved[ $key ] ) && '1' === (string) $saved[ $key ] ? '1' : '0';
		}
		return $out;
	}

	/**
	 * Save tweak switches.
	 *
	 * @param array<string,mixed> $raw Submitted flags.
	 */
	public static function save_settings( array $raw ) {
		$clean = array();
		foreach ( array_keys( self::get_catalog() ) as $key ) {
			$clean[ $key ] = ! empty( $raw[ $key ] ) && '0' !== (string) $raw[ $key ] ? '1' : '0';
		}
		update_option( Gawao_Snippets_DB::TWEAKS_OPTION_KEY, $clean, true );
	}

	/**
	 * Count how many tweaks are currently active.
	 *
	 * @return int
	 */
	public static function count_active() {
		$count = 0;
		foreach ( self::get_settings() as $val ) {
			if ( '1' === $val ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Register WordPress hooks for all enabled tweaks.
	 */
	public static function init() {
		$tweaks = self::get_settings();

		// 1. Disable xmlrpc.php methods & pingback headers.
		if ( '1' === $tweaks['disable_xmlrpc'] ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array' );
			add_filter( 'pings_open', '__return_false', 99 );
			add_filter( 'wp_headers', array( __CLASS__, 'remove_x_pingback_header' ) );
			remove_action( 'wp_head', 'rsd_link' );
		}

		// 2. Disable WordPress Emoji JS & CSS.
		if ( '1' === $tweaks['disable_emojis'] ) {
			add_action( 'init', array( __CLASS__, 'disable_wp_emojis' ) );
		}

		// 3. Remove WP Version meta generator tag.
		if ( '1' === $tweaks['remove_wp_version'] ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}

		// 4. Disable Self-Pingbacks.
		if ( '1' === $tweaks['disable_self_pingbacks'] ) {
			add_action( 'pre_ping', array( __CLASS__, 'disable_self_pings' ) );
		}

		// 5. Disable Dashicons CSS on frontend for logged-out visitors.
		if ( '1' === $tweaks['disable_dashicons_guests'] ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_dashicons_for_guests' ), 100 );
		}

		// 6. Limit Post Revisions to 5.
		if ( '1' === $tweaks['limit_revisions'] ) {
			add_filter( 'wp_revisions_to_keep', array( __CLASS__, 'limit_post_revisions' ), 10, 2 );
		}

		// 7. Disable RSS / Atom Feeds.
		if ( '1' === $tweaks['disable_rss_feeds'] ) {
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
			$feed_hooks = array(
				'do_feed',
				'do_feed_rdf',
				'do_feed_rss',
				'do_feed_rss2',
				'do_feed_atom',
				'do_feed_rss2_comments',
				'do_feed_atom_comments',
			);
			foreach ( $feed_hooks as $hook ) {
				add_action( $hook, array( __CLASS__, 'redirect_disabled_feed' ), 1 );
			}
		}

		// 8. Block REST API /wp/v2/users enumeration for unauthenticated guests.
		if ( '1' === $tweaks['disable_rest_users'] ) {
			add_filter( 'rest_endpoints', array( __CLASS__, 'restrict_rest_user_endpoints' ) );
		}

		// 9. Enable safe WebP & sanitized SVG uploads for Administrators.
		if ( '1' === $tweaks['safe_webp_svg_upload'] ) {
			add_filter( 'upload_mimes', array( __CLASS__, 'allow_admin_webp_svg_mimes' ) );
			add_filter( 'wp_check_filetype_and_ext', array( __CLASS__, 'check_svg_filetype' ), 10, 4 );
			add_filter( 'wp_handle_upload_prefilter', array( __CLASS__, 'sanitize_uploaded_svg' ) );
			add_filter( 'wp_prepare_attachment_for_js', array( __CLASS__, 'prepare_svg_media_preview' ), 10, 3 );
		}

		// 10. Dequeue Gutenberg Block Library CSS on non-block singular pages.
		if ( '1' === $tweaks['disable_block_css_non_block'] ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_block_css_on_non_block_pages' ), 100 );
		}
	}

	/**
	 * Remove `X-Pingback` HTTP response header.
	 *
	 * @param array<string,string> $headers HTTP headers.
	 * @return array<string,string>
	 */
	public static function remove_x_pingback_header( $headers ) {
		if ( is_array( $headers ) ) {
			unset( $headers['X-Pingback'], $headers['x-pingback'] );
		}
		return $headers;
	}

	/**
	 * Remove all core emoji scripts, styles, TinyMCE plugins, and CDN prefetch hints.
	 */
	public static function disable_wp_emojis() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter(
			'tiny_mce_plugins',
			function ( $plugins ) {
				return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
			}
		);
	}

	/**
	 * Strip internal URLs belonging to this site from outgoing pingbacks.
	 *
	 * @param string[] $links Outgoing ping URLs passed by reference.
	 */
	public static function disable_self_pings( &$links ) {
		if ( ! is_array( $links ) ) {
			return;
		}
		$home = home_url();
		foreach ( $links as $idx => $link ) {
			if ( 0 === strpos( (string) $link, $home ) ) {
				unset( $links[ $idx ] );
			}
		}
	}

	/**
	 * Dequeue Dashicons stylesheet on the frontend for logged-out guests.
	 */
	public static function dequeue_dashicons_for_guests() {
		if ( is_user_logged_in() || ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
			return;
		}
		if ( ! wp_style_is( 'admin-bar', 'enqueued' ) ) {
			wp_deregister_style( 'dashicons' );
		}
	}

	/**
	 * Cap post revisions at 5 while respecting post types that have revisions disabled (`0`).
	 *
	 * @param int     $num  Current revision limit.
	 * @param WP_Post $post Post object.
	 * @return int
	 */
	public static function limit_post_revisions( $num, $post ) {
		if ( 0 === (int) $num && $post instanceof WP_Post && ! post_type_supports( $post->post_type, 'revisions' ) ) {
			return 0;
		}
		return 5;
	}

	/**
	 * Redirect disabled RSS/Atom feed requests cleanly to the homepage.
	 */
	public static function redirect_disabled_feed() {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/**
	 * Hide `/wp/v2/users` endpoints from unauthenticated visitors without `list_users` capability.
	 *
	 * @param array<string,mixed> $endpoints Registered REST endpoints.
	 * @return array<string,mixed>
	 */
	public static function restrict_rest_user_endpoints( $endpoints ) {
		if ( function_exists( 'current_user_can' ) && ( current_user_can( 'list_users' ) || current_user_can( 'edit_posts' ) ) ) {
			return $endpoints;
		}

		if ( isset( $endpoints['/wp/v2/users'] ) ) {
			unset( $endpoints['/wp/v2/users'] );
		}
		if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
			unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}

		return $endpoints;
	}

	/**
	 * Check whether the current user is allowed to upload sanitized SVG / WebP files.
	 *
	 * @return bool
	 */
	private static function can_admin_upload_svg() {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( is_multisite() && ! is_super_admin() ) {
			return false;
		}
		return true;
	}

	/**
	 * Allow `.webp` and `.svg` MIME types for Administrators only.
	 *
	 * @param array<string,string> $mimes Allowed upload MIME types.
	 * @return array<string,string>
	 */
	public static function allow_admin_webp_svg_mimes( $mimes ) {
		if ( ! is_array( $mimes ) ) {
			$mimes = array();
		}
		if ( self::can_admin_upload_svg() ) {
			$mimes['webp'] = 'image/webp';
			$mimes['svg']  = 'image/svg+xml';
		}
		return $mimes;
	}

	/**
	 * Confirm `.svg` extension & MIME type during `wp_check_filetype_and_ext` for Administrators.
	 *
	 * @param array<string,mixed> $data     File check array (`ext`, `type`, `proper_filename`).
	 * @param string              $file     Full path to the file.
	 * @param string              $filename Client file name.
	 * @param string[]|null       $mimes    Allowed mimes.
	 * @return array<string,mixed>
	 */
	public static function check_svg_filetype( $data, $file, $filename, $mimes ) {
		unset( $file, $mimes );
		if ( ! self::can_admin_upload_svg() ) {
			return $data;
		}

		$ext = strtolower( (string) pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		if ( 'svg' === $ext ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}

		return $data;
	}

	/**
	 * Inspect and sanitize uploaded `.svg` files before WordPress moves them into `/uploads/`.
	 *
	 * Blocks XXE (`<!ENTITY` / `<!DOCTYPE`), strips `<script>`, `<foreignObject>`, `<iframe>`,
	 * `<object>`, `<embed>`, removes all `on*` event attributes, and strips `javascript:` URIs.
	 *
	 * @param array<string,mixed> $file Uploaded `$_FILES` item.
	 * @return array<string,mixed>
	 */
	public static function sanitize_uploaded_svg( $file ) {
		if ( ! is_array( $file ) || empty( $file['name'] ) || empty( $file['tmp_name'] ) ) {
			return $file;
		}

		$ext  = strtolower( (string) pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
		$type = isset( $file['type'] ) ? strtolower( (string) $file['type'] ) : '';

		if ( 'svg' !== $ext && 'image/svg+xml' !== $type ) {
			return $file;
		}

		if ( ! self::can_admin_upload_svg() ) {
			$file['error'] = 'Only Administrators are permitted to upload SVG files.';
			return $file;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$raw = @file_get_contents( $file['tmp_name'] );
		if ( false === $raw || '' === trim( $raw ) ) {
			$file['error'] = 'Empty or unreadable SVG file.';
			return $file;
		}

		if ( 1 === preg_match( '/<!(?:ENTITY|DOCTYPE)\b/i', $raw ) ) {
			$file['error'] = 'SVG upload rejected: XML DOCTYPE / ENTITY declarations are forbidden for security.';
			return $file;
		}

		$clean_svg = self::clean_svg_xml( $raw );
		if ( false === $clean_svg ) {
			$file['error'] = 'SVG upload rejected: malformed XML structure.';
			return $file;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$written = @file_put_contents( $file['tmp_name'], $clean_svg );
		if ( false === $written ) {
			$file['error'] = 'Could not write sanitized SVG file.';
			return $file;
		}

		$file['size'] = strlen( $clean_svg );
		return $file;
	}

	/**
	 * Parse and sanitize raw SVG XML via `DOMDocument`.
	 *
	 * @param string $raw Raw SVG markup.
	 * @return string|false Clean SVG XML string, or false if invalid XML / missing `<svg>` root.
	 */
	public static function clean_svg_xml( $raw ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return false;
		}

		$prev_errors = libxml_use_internal_errors( true );
		$dom         = new \DOMDocument();
		$dom->formatOutput       = false;
		$dom->preserveWhiteSpace = true;

		$loaded = $dom->loadXML( $raw, LIBXML_NONET | LIBXML_NOENT );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev_errors );

		if ( ! $loaded || ! $dom->documentElement || 'svg' !== strtolower( (string) $dom->documentElement->localName ) ) {
			return false;
		}

		$forbidden_tags = array(
			'script',
			'foreignobject',
			'iframe',
			'object',
			'embed',
			'applet',
			'audio',
			'video',
			'handler',
			'set',
			'animate',
		);

		$all_elements = $dom->getElementsByTagName( '*' );
		$to_remove    = array();

		foreach ( $all_elements as $el ) {
			$local = strtolower( trim( (string) $el->localName ) );
			if ( in_array( $local, $forbidden_tags, true ) ) {
				$to_remove[] = $el;
				continue;
			}

			if ( $el->hasAttributes() ) {
				$bad_attrs = array();
				foreach ( $el->attributes as $attr ) {
					$attr_name = strtolower( (string) $attr->nodeName );
					$local_att = strtolower( (string) $attr->localName );
					$attr_val  = trim( (string) $attr->nodeValue );

					if ( 0 === strpos( $attr_name, 'on' ) || 0 === strpos( $local_att, 'on' ) ) {
						$bad_attrs[] = $attr;
						continue;
					}

					if ( in_array( $local_att, array( 'href', 'src', 'action', 'formaction' ), true ) ) {
						$compact = preg_replace( '/\s+/', '', strtolower( $attr_val ) );
						if (
							0 === strpos( (string) $compact, 'javascript:' ) ||
							0 === strpos( (string) $compact, 'vbscript:' ) ||
							0 === strpos( (string) $compact, 'data:text/html' ) ||
							0 === strpos( (string) $compact, 'data:image/svg' )
						) {
							$bad_attrs[] = $attr;
						}
					}
				}

				foreach ( $bad_attrs as $bad ) {
					$el->removeAttributeNode( $bad );
				}
			}
		}

		foreach ( $to_remove as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}

		$saved = $dom->saveXML( $dom->documentElement );
		return is_string( $saved ) && '' !== trim( $saved ) ? $saved : false;
	}

	/**
	 * Ensure SVG attachments render previews smoothly inside the WordPress Media Library modal.
	 *
	 * @param array<string,mixed> $response   Prepared attachment array.
	 * @param WP_Post             $attachment Attachment post object.
	 * @param array<string,mixed> $meta       Attachment metadata.
	 * @return array<string,mixed>
	 */
	public static function prepare_svg_media_preview( $response, $attachment, $meta ) {
		unset( $attachment, $meta );
		if ( is_array( $response ) && isset( $response['mime'] ) && 'image/svg+xml' === $response['mime'] && empty( $response['sizes'] ) && ! empty( $response['url'] ) ) {
			$response['sizes'] = array(
				'full' => array(
					'url'         => $response['url'],
					'width'       => 200,
					'height'      => 200,
					'orientation' => 'landscape',
				),
			);
		}
		return $response;
	}

	/**
	 * Dequeue Gutenberg block library CSS on singular non-block pages (classic themes only).
	 */
	public static function dequeue_block_css_on_non_block_pages() {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) ) {
			return;
		}

		if ( function_exists( 'has_blocks' ) && ! has_blocks( $post->post_content ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
		}
	}
}
