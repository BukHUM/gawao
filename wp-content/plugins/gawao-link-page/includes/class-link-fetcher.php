<?php
/**
 * Gawao Link Page — Async Smart URL Metadata Auto-Fetcher, Local WebP Screenshot Engine
 * & Weekly / Manual Broken Link Health Checker.
 *
 * Security guarantees:
 * - Zero `file_get_contents()` calls; strictly uses `wp_remote_get()` / `wp_remote_head()`
 *   with clean 10s timeouts, `reject_unsafe_urls => true`, and `wp_http_validate_url()`
 *   plus public-IP validation to block SSRF (`127.0.0.1`, `169.254.169.254`, private LANs).
 *
 * @package Gawao_Link_Page
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Link_Fetcher {

	const CRON_HOOK       = 'gawao_links_health_cron';
	const UPLOAD_SUBDIR   = 'gawao-links';
	const PREVIEW_WIDTH   = 640;
	const PREVIEW_HEIGHT  = 400;
	const REQUEST_TIMEOUT = 10;

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_weekly_schedule' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_scheduled_health_check' ) );

		if ( is_admin() ) {
			add_action( 'wp_ajax_gawao_link_fetch_meta', array( __CLASS__, 'ajax_fetch_meta' ) );
			add_action( 'wp_ajax_gawao_link_check_health', array( __CLASS__, 'ajax_check_health' ) );
		}
	}

	/**
	 * Ensure `'weekly'` WP-Cron interval is available across all WordPress configs.
	 *
	 * @param array<string, array<string, mixed>> $schedules Registered cron schedules.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_weekly_schedule( $schedules ) {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'gawao-links' ),
			);
		}
		return $schedules;
	}

	/**
	 * Validate an external URL with strict SSRF protection against localhost,
	 * link-local cloud metadata (`169.254.169.254`), and private RFC1918 ranges.
	 *
	 * @param string $url Raw candidate URL.
	 * @return string|WP_Error Validated URL string or WP_Error.
	 */
	public static function validate_public_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return new WP_Error( 'empty_url', __( 'Please enter a valid URL.', 'gawao-links' ) );
		}

		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . ltrim( $url, '/' );
		}

		$clean = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( '' === $clean ) {
			return new WP_Error( 'invalid_scheme', __( 'Only HTTP and HTTPS URLs are allowed.', 'gawao-links' ) );
		}

		$parsed = wp_parse_url( $clean );
		if ( empty( $parsed['host'] ) ) {
			return new WP_Error( 'invalid_host', __( 'URL hostname is missing.', 'gawao-links' ) );
		}

		$host = strtolower( trim( $parsed['host'], '[]' ) );
		if ( in_array( $host, array( 'localhost', 'localhost.localdomain', 'ip6-localhost', 'ip6-loopback' ), true ) || '.local' === substr( $host, -6 ) || '.internal' === substr( $host, -9 ) ) {
			return new WP_Error( 'ssrf_blocked', __( 'Internal or local hostnames are not permitted.', 'gawao-links' ) );
		}

		// If literal IPv4 or IPv6, verify it is strictly public.
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			if ( ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return new WP_Error( 'ssrf_blocked_ip', __( 'Private or reserved IP addresses are strictly blocked.', 'gawao-links' ) );
			}
		} else {
			$resolved_ips = @gethostbynamel( $host );
			if ( is_array( $resolved_ips ) && ! empty( $resolved_ips ) ) {
				foreach ( $resolved_ips as $ip ) {
					if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
						return new WP_Error( 'ssrf_blocked_dns', __( 'Target hostname resolves to a private or reserved IP address.', 'gawao-links' ) );
					}
				}
			}
		}

		$validated = wp_http_validate_url( $clean );
		if ( ! $validated ) {
			return new WP_Error( 'wp_http_rejected', __( 'URL rejected by WordPress safe HTTP validator (non-public host or port).', 'gawao-links' ) );
		}

		return $validated;
	}

	/**
	 * Build standard SSRF-safe `wp_remote_get` / `wp_remote_head` request arguments.
	 *
	 * @param array<string, mixed> $overrides Optional overrides.
	 * @return array<string, mixed>
	 */
	private static function http_args( $overrides = array() ) {
		$defaults = array(
			'timeout'             => self::REQUEST_TIMEOUT,
			'redirection'         => 3,
			'reject_unsafe_urls'  => true,
			'sslverify'           => true,
			'limit_response_size' => 524288, // 512 KB cap for HTML parsing.
			'user-agent'          => 'Mozilla/5.0 (compatible; GawaoLinkPage/' . GAWAO_LINK_PAGE_VERSION . '; +' . home_url( '/' ) . ')',
			'headers'             => array(
				'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
				'Accept-Language' => 'th,en-US;q=0.9,en;q=0.8',
			),
		);

		return array_merge( $defaults, $overrides );
	}

	/**
	 * Ensure `wp-content/uploads/gawao-links/` exists and has a silent `index.php`.
	 *
	 * @return array{dir:string,url:string}|WP_Error
	 */
	public static function ensure_upload_dir() {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return new WP_Error( 'upload_dir_error', $uploads['error'] );
		}

		$dir = trailingslashit( $uploads['basedir'] ) . self::UPLOAD_SUBDIR;
		$url = trailingslashit( $uploads['baseurl'] ) . self::UPLOAD_SUBDIR;

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$guard = trailingslashit( $dir ) . 'index.php';
		if ( is_dir( $dir ) && ! file_exists( $guard ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $guard, "<?php\n// Silence is golden.\n" );
		}

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_link_fetch_meta`.
	 * Fetches page metadata + generates local 640x400 WebP screenshot/preview.
	 */
	public static function ajax_fetch_meta() {
		check_ajax_referer( 'gawao_link_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'gawao-links' ) ), 403 );
		}

		$raw_url         = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
		$raw_shot_target = isset( $_POST['screenshot_target'] ) ? sanitize_text_field( wp_unslash( $_POST['screenshot_target'] ) ) : '';
		$post_id         = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		$valid_url = self::validate_public_url( $raw_url );
		if ( is_wp_error( $valid_url ) ) {
			wp_send_json_error( array( 'message' => $valid_url->get_error_message() ) );
		}

		$shot_url = $valid_url;
		if ( '' !== trim( $raw_shot_target ) ) {
			$valid_shot = self::validate_public_url( $raw_shot_target );
			if ( is_wp_error( $valid_shot ) ) {
				wp_send_json_error( array( 'message' => 'Screenshot URL: ' . $valid_shot->get_error_message() ) );
			}
			$shot_url = $valid_shot;
		}

		$result = self::fetch_url_metadata_and_preview( $valid_url, $shot_url, $post_id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Fetch HTML metadata (`title`, `description`, `og:image`, `favicon`) and save a local 640x400 WebP preview.
	 *
	 * @param string $url      Validated destination URL.
	 * @param string $shot_url Validated URL to screenshot (same as `$url` unless affiliate override is used).
	 * @param int    $post_id  Optional post ID to update HTTP status on.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function fetch_url_metadata_and_preview( $url, $shot_url = '', $post_id = 0 ) {
		$target_for_meta = '' !== $shot_url ? $shot_url : $url;
		$parsed          = wp_parse_url( $target_for_meta );
		$host            = ! empty( $parsed['host'] ) ? strtolower( $parsed['host'] ) : '';
		$clean_domain    = preg_replace( '/^www\./i', '', $host );

		$title       = '';
		$description = '';
		$og_image    = '';
		$favicon     = '';
		$http_code   = 0;

		$response = wp_remote_get( $target_for_meta, self::http_args() );
		if ( ! is_wp_error( $response ) ) {
			$http_code = (int) wp_remote_retrieve_response_code( $response );
			$html      = (string) wp_remote_retrieve_body( $response );

			if ( '' !== $html ) {
				$extracted   = self::parse_html_metadata( $html, $target_for_meta );
				$title       = $extracted['title'];
				$description = $extracted['description'];
				$og_image    = $extracted['og_image'];
				$favicon     = $extracted['favicon'];
			}
		}

		if ( '' === $title ) {
			$title = ucfirst( $clean_domain );
		}

		if ( '' === $favicon && '' !== $clean_domain ) {
			$favicon = 'https://www.google.com/s2/favicons?domain=' . rawurlencode( $clean_domain ) . '&sz=64';
		}

		// Capture local 640x400 WebP preview (mShots live screenshot -> OG image fallback -> crisp branded WebP card).
		$preview_source = 'none';
		$local_image    = self::capture_local_webp_preview( $target_for_meta, $og_image, $clean_domain, $preview_source );

		// Record HTTP status on post if editing an existing draft/published post.
		if ( $post_id > 0 && current_user_can( 'edit_post', $post_id ) && $http_code > 0 ) {
			$now = time();
			update_post_meta(
				$post_id,
				'_gawao_link_http_status',
				array(
					'code'       => $http_code,
					'checked_at' => $now,
					'broken'     => $http_code >= 400,
					'error'      => '',
				)
			);
			update_post_meta( $post_id, '_gawao_link_http_code', $http_code );
			update_post_meta( $post_id, '_gawao_link_http_checked_ts', $now );
		}

		$suggested_slug = sanitize_title( preg_replace( '/\.[a-z]{2,10}$/i', '', $clean_domain ) );

		return array(
			'url'            => $url,
			'title'          => $title,
			'description'    => $description,
			'image'          => $local_image,
			'preview_source' => $preview_source,
			'favicon'        => $favicon,
			'http_code'      => $http_code,
			'suggested_slug' => $suggested_slug,
		);
	}

	/**
	 * Extract title, description, og:image, and favicon from raw HTML safely.
	 *
	 * @param string $html     Raw HTML string.
	 * @param string $base_url Base URL for resolving relative asset paths.
	 * @return array{title:string,description:string,og_image:string,favicon:string}
	 */
	public static function parse_html_metadata( $html, $base_url ) {
		$out = array(
			'title'       => '',
			'description' => '',
			'og_image'    => '',
			'favicon'     => '',
		);

		// Extract only `<head>` slice if present for fast parsing.
		$head = $html;
		if ( preg_match( '/<head\b[^>]*>(.*?)<\/head>/is', $html, $hm ) ) {
			$head = $hm[1];
		} else {
			$head = substr( $html, 0, 65536 );
		}

		// Detect charset and normalize to UTF-8 if needed.
		if ( function_exists( 'mb_detect_encoding' ) && function_exists( 'mb_convert_encoding' ) ) {
			if ( ! mb_check_encoding( $head, 'UTF-8' ) ) {
				$enc = mb_detect_encoding( $head, 'UTF-8, TIS-620, Windows-874, ISO-8859-1', true );
				if ( $enc && 'UTF-8' !== $enc ) {
					$head = mb_convert_encoding( $head, 'UTF-8', $enc );
				}
			}
		}

		$meta_map = array();
		if ( preg_match_all( '/<meta\b[^>]+>/is', $head, $meta_tags ) ) {
			foreach ( $meta_tags[0] as $tag ) {
				$key = '';
				if ( preg_match( '/\b(?:property|name)\s*=\s*(["\'])([^"\']+)\1/i', $tag, $km ) ) {
					$key = strtolower( trim( $km[2] ) );
				}
				if ( '' !== $key && preg_match( '/\bcontent\s*=\s*(["\'])(.*?)\1/is', $tag, $cm ) ) {
					if ( ! isset( $meta_map[ $key ] ) || '' === $meta_map[ $key ] ) {
						$meta_map[ $key ] = html_entity_decode( trim( $cm[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					}
				}
			}
		}

		// Title: prefer clean `<title>` or `og:title`.
		$raw_title = '';
		if ( ! empty( $meta_map['og:title'] ) ) {
			$raw_title = $meta_map['og:title'];
		} elseif ( preg_match( '/<title\b[^>]*>(.*?)<\/title>/is', $head, $tm ) ) {
			$raw_title = html_entity_decode( wp_strip_all_tags( $tm[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		} elseif ( ! empty( $meta_map['twitter:title'] ) ) {
			$raw_title = $meta_map['twitter:title'];
		}
		$out['title'] = sanitize_text_field( preg_replace( '/\s+/', ' ', trim( $raw_title ) ) );

		// Description: meta description -> og:description -> twitter:description.
		$raw_desc = '';
		if ( ! empty( $meta_map['description'] ) ) {
			$raw_desc = $meta_map['description'];
		} elseif ( ! empty( $meta_map['og:description'] ) ) {
			$raw_desc = $meta_map['og:description'];
		} elseif ( ! empty( $meta_map['twitter:description'] ) ) {
			$raw_desc = $meta_map['twitter:description'];
		}
		$raw_desc           = sanitize_textarea_field( preg_replace( '/\s+/', ' ', trim( $raw_desc ) ) );
		$out['description'] = mb_substr( $raw_desc, 0, 280 );

		// OG / Twitter Image.
		$raw_img = '';
		if ( ! empty( $meta_map['og:image'] ) ) {
			$raw_img = $meta_map['og:image'];
		} elseif ( ! empty( $meta_map['twitter:image'] ) ) {
			$raw_img = $meta_map['twitter:image'];
		}
		if ( '' !== $raw_img ) {
			$resolved_img = self::resolve_relative_url( $raw_img, $base_url );
			$valid_img    = self::validate_public_url( $resolved_img );
			if ( ! is_wp_error( $valid_img ) ) {
				$out['og_image'] = $valid_img;
			}
		}

		// Favicon (`rel="icon"`, `rel="shortcut icon"`, `rel="apple-touch-icon"`).
		if ( preg_match_all( '/<link\b[^>]+>/is', $head, $link_tags ) ) {
			foreach ( $link_tags[0] as $ltag ) {
				if ( preg_match( '/\brel\s*=\s*(["\'])([^"\']*icon[^"\']*)\1/i', $ltag ) ) {
					if ( preg_match( '/\bhref\s*=\s*(["\'])([^"\']+)\1/i', $ltag, $href_m ) ) {
						$candidate_fav = self::resolve_relative_url( trim( $href_m[2] ), $base_url );
						$valid_fav     = self::validate_public_url( $candidate_fav );
						if ( ! is_wp_error( $valid_fav ) ) {
							$out['favicon'] = $valid_fav;
							break;
						}
					}
				}
			}
		}

		return $out;
	}

	/**
	 * Resolve a possibly relative URL against a base URL.
	 *
	 * @param string $rel_url  Relative or absolute URL.
	 * @param string $base_url Base page URL.
	 * @return string
	 */
	public static function resolve_relative_url( $rel_url, $base_url ) {
		$rel_url = trim( $rel_url );
		if ( '' === $rel_url || 0 === strpos( $rel_url, 'data:' ) ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $rel_url ) ) {
			return $rel_url;
		}
		$parsed = wp_parse_url( $base_url );
		$scheme = ! empty( $parsed['scheme'] ) ? $parsed['scheme'] : 'https';
		$host   = ! empty( $parsed['host'] ) ? $parsed['host'] : '';
		if ( '' === $host ) {
			return '';
		}
		if ( 0 === strpos( $rel_url, '//' ) ) {
			return $scheme . ':' . $rel_url;
		}
		$origin = $scheme . '://' . $host . ( ! empty( $parsed['port'] ) ? ':' . $parsed['port'] : '' );
		if ( 0 === strpos( $rel_url, '/' ) ) {
			return $origin . $rel_url;
		}
		$path = ! empty( $parsed['path'] ) ? $parsed['path'] : '/';
		$dir  = trailingslashit( dirname( $path ) );
		return $origin . $dir . $rel_url;
	}

	/**
	 * Download mShots screenshot (with OG image fallback), convert to local 640x400 WebP
	 * (fallback JPG/PNG) inside `uploads/gawao-links/`, and return its local URL.
	 *
	 * @param string $target_url     Validated website URL to screenshot.
	 * @param string $og_image_url   Validated OG image fallback URL (or empty).
	 * @param string $clean_domain   Domain name for filename & fallback card.
	 * @param string $preview_source Output parameter indicating `'mshots'`, `'og_image'`, or `'generated'`.
	 * @return string Local image URL (or empty string if upload dir unavailable).
	 */
	public static function capture_local_webp_preview( $target_url, $og_image_url, $clean_domain, &$preview_source = 'none' ) {
		$upload_info = self::ensure_upload_dir();
		if ( is_wp_error( $upload_info ) ) {
			return '';
		}

		$mshots_url = 'https://s0.wp.com/mshots/v1/' . rawurlencode( $target_url ) . '?w=800&h=500';
		$img_bytes  = self::download_image_bytes( $mshots_url, true );

		if ( '' !== $img_bytes ) {
			$preview_source = 'mshots';
		} elseif ( '' !== $og_image_url ) {
			$valid_og = self::validate_public_url( $og_image_url );
			if ( ! is_wp_error( $valid_og ) ) {
				$img_bytes = self::download_image_bytes( $valid_og, false );
				if ( '' !== $img_bytes ) {
					$preview_source = 'og_image';
				}
			}
		}

		$slug_base = sanitize_file_name( preg_replace( '/[^a-z0-9\-]+/i', '-', $clean_domain ) );
		if ( '' === $slug_base ) {
			$slug_base = 'link';
		}
		$file_stem = $slug_base . '-' . substr( md5( $target_url . '|' . microtime( true ) ), 0, 8 );

		if ( '' !== $img_bytes ) {
			$saved_url = self::save_bytes_as_resized_webp( $img_bytes, $upload_info['dir'], $upload_info['url'], $file_stem );
			if ( '' !== $saved_url ) {
				return $saved_url;
			}
		}

		// Final fallback: generate a crisp local 640x400 WebP/PNG domain preview card via GD so preview is never broken.
		$fallback_url = self::generate_domain_card_webp( $clean_domain, $upload_info['dir'], $upload_info['url'], $file_stem );
		if ( '' !== $fallback_url ) {
			$preview_source = 'generated';
			return $fallback_url;
		}

		return '';
	}

	/**
	 * Fetch binary image bytes via `wp_remote_get()` (rejecting mShots `image/gif` queue placeholders).
	 *
	 * @param string $image_url  Validated public image URL.
	 * @param bool   $is_mshots  Whether this is a WordPress.com mShots endpoint (retry once if warming up).
	 * @return string Raw binary image bytes or empty string.
	 */
	private static function download_image_bytes( $image_url, $is_mshots = false ) {
		$attempts = $is_mshots ? 2 : 1;

		for ( $i = 0; $i < $attempts; $i++ ) {
			$resp = wp_remote_get(
				$image_url,
				self::http_args(
					array(
						'timeout'             => self::REQUEST_TIMEOUT,
						'limit_response_size' => 4194304, // 4 MB max image download.
						'headers'             => array(
							'Accept' => 'image/webp,image/png,image/jpeg,image/*;q=0.8',
						),
					)
				)
			);

			if ( is_wp_error( $resp ) ) {
				return '';
			}

			$code  = (int) wp_remote_retrieve_response_code( $resp );
			$ctype = strtolower( (string) wp_remote_retrieve_header( $resp, 'content-type' ) );
			$body  = (string) wp_remote_retrieve_body( $resp );

			if ( 200 === $code && strlen( $body ) > 1024 && 0 === strpos( $ctype, 'image/' ) ) {
				// mShots returns a small `default.gif` (`image/gif`) when screenshot render is still queued.
				if ( $is_mshots && false !== strpos( $ctype, 'image/gif' ) ) {
					if ( 0 === $i ) {
						usleep( 1200000 );
						continue;
					}
					return '';
				}
				return $body;
			}

			if ( $is_mshots && 0 === $i ) {
				usleep( 1200000 );
			}
		}

		return '';
	}

	/**
	 * Resize binary image data to `640x400` and save locally as WebP (fallback JPG/PNG).
	 *
	 * @param string $bytes     Raw image binary.
	 * @param string $dest_dir  Target directory path.
	 * @param string $dest_url  Target directory URL.
	 * @param string $file_stem Filename without extension.
	 * @return string Saved public URL or empty string on failure.
	 */
	private static function save_bytes_as_resized_webp( $bytes, $dest_dir, $dest_url, $file_stem ) {
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$tmp_file = wp_tempnam( $file_stem );
		if ( ! $tmp_file ) {
			return '';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$written = @file_put_contents( $tmp_file, $bytes );
		if ( ! $written ) {
			@unlink( $tmp_file );
			return '';
		}

		$saved_url = '';
		$editor    = wp_get_image_editor( $tmp_file );

		if ( ! is_wp_error( $editor ) ) {
			$editor->resize( self::PREVIEW_WIDTH, self::PREVIEW_HEIGHT, true );
			$editor->set_quality( 84 );

			if ( $editor->supports_mime_type( 'image/webp' ) ) {
				$target_path = trailingslashit( $dest_dir ) . $file_stem . '.webp';
				$res         = $editor->save( $target_path, 'image/webp' );
				if ( ! is_wp_error( $res ) && ! empty( $res['file'] ) ) {
					$saved_url = trailingslashit( $dest_url ) . $res['file'];
				}
			}

			if ( '' === $saved_url ) {
				$target_jpg = trailingslashit( $dest_dir ) . $file_stem . '.jpg';
				$res        = $editor->save( $target_jpg, 'image/jpeg' );
				if ( ! is_wp_error( $res ) && ! empty( $res['file'] ) ) {
					$saved_url = trailingslashit( $dest_url ) . $res['file'];
				}
			}
		}

		// Direct GD fallback if WP_Image_Editor failed on extensionless temp file.
		if ( '' === $saved_url && function_exists( 'imagecreatefromstring' ) ) {
			$src = @imagecreatefromstring( $bytes );
			if ( $src ) {
				$sw     = imagesx( $src );
				$sh     = imagesy( $src );
				$canvas = imagecreatetruecolor( self::PREVIEW_WIDTH, self::PREVIEW_HEIGHT );
				$white  = imagecolorallocate( $canvas, 248, 250, 252 );
				imagefilledrectangle( $canvas, 0, 0, self::PREVIEW_WIDTH, self::PREVIEW_HEIGHT, $white );

				// Top-aligned cover crop for website screenshots.
				$scale = max( self::PREVIEW_WIDTH / max( 1, $sw ), self::PREVIEW_HEIGHT / max( 1, $sh ) );
				$crop_w = (int) round( self::PREVIEW_WIDTH / $scale );
				$crop_h = (int) round( self::PREVIEW_HEIGHT / $scale );
				$src_x  = max( 0, (int) floor( ( $sw - $crop_w ) / 2 ) );
				$src_y  = 0;

				imagecopyresampled( $canvas, $src, 0, 0, $src_x, $src_y, self::PREVIEW_WIDTH, self::PREVIEW_HEIGHT, min( $sw, $crop_w ), min( $sh, $crop_h ) );

				if ( function_exists( 'imagewebp' ) ) {
					$fname = $file_stem . '.webp';
					if ( @imagewebp( $canvas, trailingslashit( $dest_dir ) . $fname, 84 ) ) {
						$saved_url = trailingslashit( $dest_url ) . $fname;
					}
				}
				if ( '' === $saved_url && function_exists( 'imagejpeg' ) ) {
					$fname = $file_stem . '.jpg';
					if ( @imagejpeg( $canvas, trailingslashit( $dest_dir ) . $fname, 85 ) ) {
						$saved_url = trailingslashit( $dest_url ) . $fname;
					}
				}

				imagedestroy( $canvas );
				imagedestroy( $src );
			}
		}

		@unlink( $tmp_file );
		return $saved_url;
	}

	/**
	 * Render a clean 640x400 browser-frame WebP fallback card via GD when a site blocks crawlers and lacks OG images.
	 *
	 * @param string $domain    Clean domain string.
	 * @param string $dest_dir  Destination directory.
	 * @param string $dest_url  Destination base URL.
	 * @param string $file_stem Filename stem.
	 * @return string
	 */
	private static function generate_domain_card_webp( $domain, $dest_dir, $dest_url, $file_stem ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return '';
		}

		$w      = self::PREVIEW_WIDTH;
		$h      = self::PREVIEW_HEIGHT;
		$canvas = imagecreatetruecolor( $w, $h );
		if ( ! $canvas ) {
			return '';
		}

		$bg      = imagecolorallocate( $canvas, 241, 245, 249 );
		$bar     = imagecolorallocate( $canvas, 226, 232, 240 );
		$card    = imagecolorallocate( $canvas, 255, 255, 255 );
		$blue    = imagecolorallocate( $canvas, 26, 115, 232 );
		$dark    = imagecolorallocate( $canvas, 15, 23, 42 );
		$dot_r   = imagecolorallocate( $canvas, 248, 113, 113 );
		$dot_y   = imagecolorallocate( $canvas, 251, 191, 36 );
		$dot_g   = imagecolorallocate( $canvas, 52, 211, 153 );

		imagefilledrectangle( $canvas, 0, 0, $w, $h, $bg );
		imagefilledrectangle( $canvas, 32, 28, $w - 32, $h - 28, $card );
		imagefilledrectangle( $canvas, 32, 28, $w - 32, 66, $bar );
		imagefilledellipse( $canvas, 54, 47, 10, 10, $dot_r );
		imagefilledellipse( $canvas, 72, 47, 10, 10, $dot_y );
		imagefilledellipse( $canvas, 90, 47, 10, 10, $dot_g );
		imagefilledrectangle( $canvas, 32, 66, $w - 32, 70, $blue );

		$label = '' !== $domain ? strtoupper( $domain ) : 'EXTERNAL LINK';
		$font  = 5;
		$tw    = imagefontwidth( $font ) * strlen( $label );
		$tx    = max( 48, (int) floor( ( $w - $tw ) / 2 ) );
		$ty    = (int) floor( $h / 2 );
		imagestring( $canvas, $font, $tx, $ty, $label, $dark );

		$saved_url = '';
		if ( function_exists( 'imagewebp' ) ) {
			$fname = $file_stem . '.webp';
			if ( @imagewebp( $canvas, trailingslashit( $dest_dir ) . $fname, 86 ) ) {
				$saved_url = trailingslashit( $dest_url ) . $fname;
			}
		} elseif ( function_exists( 'imagepng' ) ) {
			$fname = $file_stem . '.png';
			if ( @imagepng( $canvas, trailingslashit( $dest_dir ) . $fname ) ) {
				$saved_url = trailingslashit( $dest_url ) . $fname;
			}
		}

		imagedestroy( $canvas );
		return $saved_url;
	}

	/**
	 * Weekly WP-Cron handler: checks up to 25 links per batch.
	 */
	public static function run_scheduled_health_check() {
		self::run_health_check_batch( 25 );
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_link_check_health`.
	 */
	public static function ajax_check_health() {
		check_ajax_referer( 'gawao_link_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'gawao-links' ) ), 403 );
		}

		$summary = self::run_health_check_batch( 25 );
		wp_send_json_success( $summary );
	}

	/**
	 * Check up to `$limit` published `gawao_link` posts via `wp_remote_head()` (with GET fallback
	 * for HEAD-blocking servers) and flag HTTP >= 400 or unreachable targets.
	 *
	 * @param int $limit Max links per batch (default 25).
	 * @return array<string, mixed>
	 */
	public static function run_health_check_batch( $limit = 25 ) {
		$limit = max( 1, min( 25, (int) $limit ) );

		// Fetch all published link IDs and prioritize unchecked / least-recently-checked first.
		$all_ids = get_posts(
			array(
				'post_type'      => Gawao_Link_CPT::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 250,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$queue = array();
		foreach ( $all_ids as $pid ) {
			$queue[ (int) $pid ] = (int) get_post_meta( $pid, '_gawao_link_http_checked_ts', true );
		}
		asort( $queue, SORT_NUMERIC );
		$batch_ids = array_slice( array_keys( $queue ), 0, $limit );

		$checked_count = 0;
		$broken_in_run = 0;
		$items         = array();

		foreach ( $batch_ids as $post_id ) {
			$url = (string) get_post_meta( $post_id, '_gawao_link_url', true );
			$now = time();

			$valid = self::validate_public_url( $url );
			if ( is_wp_error( $valid ) ) {
				$status = array(
					'code'       => 0,
					'checked_at' => $now,
					'broken'     => true,
					'error'      => $valid->get_error_message(),
				);
			} else {
				$resp = wp_remote_head(
					$valid,
					self::http_args(
						array(
							'timeout'             => self::REQUEST_TIMEOUT,
							'limit_response_size' => 8192,
						)
					)
				);

				// Many WAFs/CDNs reject HEAD with 405 or 403; verify once with lightweight GET.
				if ( is_wp_error( $resp ) || in_array( (int) wp_remote_retrieve_response_code( $resp ), array( 403, 405, 501 ), true ) ) {
					$resp = wp_remote_get(
						$valid,
						self::http_args(
							array(
								'timeout'             => self::REQUEST_TIMEOUT,
								'limit_response_size' => 16384,
							)
						)
					);
				}

				if ( is_wp_error( $resp ) ) {
					$status = array(
						'code'       => 0,
						'checked_at' => $now,
						'broken'     => true,
						'error'      => $resp->get_error_message(),
					);
				} else {
					$code   = (int) wp_remote_retrieve_response_code( $resp );
					$status = array(
						'code'       => $code,
						'checked_at' => $now,
						'broken'     => ( $code >= 400 || 0 === $code ),
						'error'      => '',
					);
				}
			}

			update_post_meta( $post_id, '_gawao_link_http_status', $status );
			update_post_meta( $post_id, '_gawao_link_http_code', (int) $status['code'] );
			update_post_meta( $post_id, '_gawao_link_http_checked_ts', $now );

			$checked_count++;
			if ( ! empty( $status['broken'] ) ) {
				$broken_in_run++;
			}

			$items[] = array(
				'id'     => $post_id,
				'title'  => get_the_title( $post_id ),
				'code'   => (int) $status['code'],
				'broken' => ! empty( $status['broken'] ),
				'error'  => (string) $status['error'],
			);
		}

		update_option( 'gawao_links_last_health_check', time(), false );

		return array(
			'checked'      => $checked_count,
			'broken_found' => $broken_in_run,
			'checked_at'   => wp_date( 'Y-m-d H:i' ),
			'items'        => $items,
		);
	}
}
