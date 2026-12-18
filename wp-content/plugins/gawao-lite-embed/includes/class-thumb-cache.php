<?php
/**
 * Gawao Lite Video & Embed Facade — GDPR Local WebP Thumbnail Proxy Cache
 *
 * Downloads remote YouTube (`maxresdefault.jpg` -> `hqdefault.jpg` fallback) and Vimeo
 * thumbnails once on the server via `wp_safe_remote_get()`, compresses them into local
 * `.webp` files via `wp_get_image_editor()` inside `uploads/gawao-video-thumbs/`, and
 * serves them 100% from the site's own domain so zero visitor IP addresses leak to
 * Google/YouTube/Vimeo prior to explicit click consent.
 *
 * @package Gawao_Lite_Embed
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Lite_Embed_Thumb_Cache {

	/**
	 * Subdirectory name inside `wp-content/uploads/`.
	 *
	 * @var string
	 */
	const CACHE_SUBDIR = 'gawao-video-thumbs';

	/**
	 * Transient prefix for temporary download failure cooldown (15 minutes).
	 *
	 * @var string
	 */
	const FAIL_TRANSIENT_PREFIX = 'gawao_le_fail_';

	/**
	 * Resolve cache directory absolute path and base URL.
	 *
	 * @return array{dir:string,url:string}
	 */
	public static function get_cache_paths() {
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . self::CACHE_SUBDIR;
		$url     = trailingslashit( $uploads['baseurl'] ) . self::CACHE_SUBDIR;

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * Ensure `uploads/gawao-video-thumbs/` exists and is hardened against script execution.
	 *
	 * @return bool
	 */
	public static function ensure_cache_dir() {
		$paths = self::get_cache_paths();
		$dir   = $paths['dir'];

		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$index_file = trailingslashit( $dir ) . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
		}

		$htaccess_file = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$rules  = "<IfModule mod_authz_core.c>\n";
			$rules .= "\t<FilesMatch \"\\.(php|phtml|php[0-9]|phar|pl|py|cgi|sh)$\">\n";
			$rules .= "\t\tRequire all denied\n";
			$rules .= "\t</FilesMatch>\n";
			$rules .= "</IfModule>\n";
			$rules .= "<IfModule !mod_authz_core.c>\n";
			$rules .= "\t<FilesMatch \"\\.(php|phtml|php[0-9]|phar|pl|py|cgi|sh)$\">\n";
			$rules .= "\t\tOrder allow,deny\n";
			$rules .= "\t\tDeny from all\n";
			$rules .= "\t</FilesMatch>\n";
			$rules .= "</IfModule>\n";
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $htaccess_file, $rules );
		}

		return true;
	}

	/**
	 * Resolve the poster thumbnail URL for a given provider and video ID.
	 *
	 * When `$local_proxy` is enabled, serves a locally cached `.webp` (or `.jpg` fallback if
	 * WebP encoding is unavailable in GD/Imagick) from `uploads/gawao-video-thumbs/`.
	 *
	 * @param string $provider    'youtube' or 'vimeo'.
	 * @param string $video_id    Sanitized provider video ID.
	 * @param bool   $local_proxy Whether GDPR Local WebP Proxy Cache is active.
	 * @param int    $quality     WebP compression quality (50-95).
	 * @param string $vimeo_hash  Optional unlisted Vimeo hash parameter.
	 * @return string URL or inline SVG data URI.
	 */
	public static function get_thumbnail_url( $provider, $video_id, $local_proxy = true, $quality = 82, $vimeo_hash = '' ) {
		$provider = 'vimeo' === $provider ? 'vimeo' : 'youtube';
		$clean_id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $video_id );

		if ( '' === $clean_id ) {
			return self::get_fallback_svg_data_uri();
		}

		$paths     = self::get_cache_paths();
		$base_name = $provider . '-' . $clean_id;
		$webp_path = trailingslashit( $paths['dir'] ) . $base_name . '.webp';
		$webp_url  = trailingslashit( $paths['url'] ) . $base_name . '.webp';
		$jpg_path  = trailingslashit( $paths['dir'] ) . $base_name . '.jpg';
		$jpg_url   = trailingslashit( $paths['url'] ) . $base_name . '.jpg';

		if ( $local_proxy ) {
			if ( file_exists( $webp_path ) && filesize( $webp_path ) > 200 ) {
				return $webp_url;
			}
			if ( file_exists( $jpg_path ) && filesize( $jpg_path ) > 200 ) {
				return $jpg_url;
			}

			$fail_key = self::FAIL_TRANSIENT_PREFIX . substr( md5( $base_name ), 0, 16 );
			if ( false !== get_transient( $fail_key ) ) {
				return self::get_fallback_svg_data_uri();
			}

			$cached_url = self::download_and_convert_to_webp( $provider, $clean_id, $quality, $vimeo_hash );
			if ( '' !== $cached_url ) {
				return $cached_url;
			}

			set_transient( $fail_key, 1, 15 * MINUTE_IN_SECONDS );
			return self::get_fallback_svg_data_uri();
		}

		// Direct CDN mode (only when admin explicitly turns off GDPR Local WebP Proxy).
		if ( 'youtube' === $provider ) {
			return 'https://i.ytimg.com/vi/' . rawurlencode( $clean_id ) . '/hqdefault.jpg';
		}

		$vimeo_remote = self::resolve_vimeo_remote_thumb_url( $clean_id, $vimeo_hash );
		return '' !== $vimeo_remote ? $vimeo_remote : self::get_fallback_svg_data_uri();
	}

	/**
	 * Download remote thumbnail via `wp_safe_remote_get()` and convert to compressed local `.webp`.
	 *
	 * @param string $provider   'youtube' or 'vimeo'.
	 * @param string $clean_id   Alphanumeric video ID.
	 * @param int    $quality    WebP quality (50-95).
	 * @param string $vimeo_hash Optional Vimeo privacy hash.
	 * @return string Cached local URL on success, empty string on failure.
	 */
	private static function download_and_convert_to_webp( $provider, $clean_id, $quality = 82, $vimeo_hash = '' ) {
		if ( ! self::ensure_cache_dir() ) {
			return '';
		}

		$quality     = max( 50, min( 95, absint( $quality ) ) );
		$image_bytes = '';

		if ( 'youtube' === $provider ) {
			$candidates = array(
				'https://i.ytimg.com/vi/' . rawurlencode( $clean_id ) . '/maxresdefault.jpg',
				'https://i.ytimg.com/vi/' . rawurlencode( $clean_id ) . '/hqdefault.jpg',
				'https://i.ytimg.com/vi/' . rawurlencode( $clean_id ) . '/mqdefault.jpg',
			);

			foreach ( $candidates as $candidate_url ) {
				$bytes = self::fetch_remote_image_bytes( $candidate_url );
				if ( '' !== $bytes ) {
					$image_bytes = $bytes;
					break;
				}
			}
		} else {
			$remote_url = self::resolve_vimeo_remote_thumb_url( $clean_id, $vimeo_hash );
			if ( '' !== $remote_url ) {
				$image_bytes = self::fetch_remote_image_bytes( $remote_url );
			}
		}

		if ( '' === $image_bytes ) {
			return '';
		}

		$paths     = self::get_cache_paths();
		$base_name = $provider . '-' . $clean_id;
		$tmp_path  = trailingslashit( $paths['dir'] ) . '.tmp-' . $base_name . '-' . wp_generate_password( 6, false ) . '.jpg';
		$webp_path = trailingslashit( $paths['dir'] ) . $base_name . '.webp';
		$webp_url  = trailingslashit( $paths['url'] ) . $base_name . '.webp';
		$jpg_path  = trailingslashit( $paths['dir'] ) . $base_name . '.jpg';
		$jpg_url   = trailingslashit( $paths['url'] ) . $base_name . '.jpg';

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$written = file_put_contents( $tmp_path, $image_bytes );
		if ( false === $written || $written < 200 ) {
			if ( file_exists( $tmp_path ) ) {
				wp_delete_file( $tmp_path );
			}
			return '';
		}

		$result_url = '';
		$editor     = wp_get_image_editor( $tmp_path );

		if ( ! is_wp_error( $editor ) ) {
			$size = $editor->get_size();
			if ( is_array( $size ) && ! empty( $size['width'] ) && (int) $size['width'] > 1280 ) {
				$editor->resize( 1280, 720, false );
			}

			$editor->set_quality( $quality );

			if ( $editor->supports_mime_type( 'image/webp' ) ) {
				$saved = $editor->save( $webp_path, 'image/webp' );
				if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && file_exists( $saved['path'] ) ) {
					if ( $saved['path'] !== $webp_path ) {
						// Normalize path if WP appended extension differently.
						// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
						copy( $saved['path'], $webp_path );
						wp_delete_file( $saved['path'] );
					}
					$result_url = $webp_url;
				}
			}

			// Graceful local JPEG fallback if PHP GD/Imagick lacks WebP support.
			if ( '' === $result_url ) {
				$saved_jpg = $editor->save( $jpg_path, 'image/jpeg' );
				if ( ! is_wp_error( $saved_jpg ) && ! empty( $saved_jpg['path'] ) && file_exists( $saved_jpg['path'] ) ) {
					if ( $saved_jpg['path'] !== $jpg_path ) {
						copy( $saved_jpg['path'], $jpg_path );
						wp_delete_file( $saved_jpg['path'] );
					}
					$result_url = $jpg_url;
				}
			}
		}

		if ( file_exists( $tmp_path ) ) {
			wp_delete_file( $tmp_path );
		}

		return $result_url;
	}

	/**
	 * Download raw image bytes via `wp_safe_remote_get()` and verify HTTP 200 & non-stub payload.
	 *
	 * @param string $url Remote image URL.
	 * @return string Raw binary string or empty string on 404/error.
	 */
	private static function fetch_remote_image_bytes( $url ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 2,
				'limit_response_size' => 4 * 1024 * 1024,
				'user-agent'          => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return '';
		}

		$content_type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
		if ( '' !== $content_type && false === strpos( $content_type, 'image/' ) ) {
			return '';
		}

		$body = (string) wp_remote_retrieve_body( $response );
		// Reject YouTube's tiny ~1 KB 120x90 grey placeholder returned on missing thumbnails.
		if ( strlen( $body ) < 1400 ) {
			return '';
		}

		return $body;
	}

	/**
	 * Query Vimeo's official oEmbed endpoint to discover the thumbnail URL for a Vimeo video ID.
	 *
	 * @param string $clean_id   Numeric Vimeo ID.
	 * @param string $vimeo_hash Optional unlisted video hash.
	 * @return string Remote image URL or empty string.
	 */
	private static function resolve_vimeo_remote_thumb_url( $clean_id, $vimeo_hash = '' ) {
		$cache_key = 'gawao_le_vim_' . substr( md5( $clean_id . ':' . $vimeo_hash ), 0, 16 );
		$cached    = get_transient( $cache_key );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$video_url = 'https://vimeo.com/' . rawurlencode( $clean_id );
		if ( '' !== $vimeo_hash ) {
			$clean_hash = preg_replace( '/[^a-zA-Z0-9]/', '', $vimeo_hash );
			if ( '' !== $clean_hash ) {
				$video_url .= '/' . $clean_hash;
			}
		}

		$oembed_url = 'https://vimeo.com/api/oembed.json?width=1280&url=' . rawurlencode( $video_url );
		$response   = wp_safe_remote_get(
			$oembed_url,
			array(
				'timeout'     => 5,
				'redirection' => 2,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return '';
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['thumbnail_url'] ) ) {
			return '';
		}

		$thumb_url = esc_url_raw( (string) $data['thumbnail_url'] );
		if ( '' !== $thumb_url ) {
			set_transient( $cache_key, $thumb_url, DAY_IN_SECONDS );
		}

		return $thumb_url;
	}

	/**
	 * Zero-network dark slate gradient SVG data URI fallback (prevents any IP leak if offline).
	 *
	 * @return string
	 */
	public static function get_fallback_svg_data_uri() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720">'
			. '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
			. '<stop offset="0%" stop-color="#0f172a"/><stop offset="100%" stop-color="#1e293b"/>'
			. '</linearGradient></defs>'
			. '<rect width="1280" height="720" fill="url(#g)"/>'
			. '<circle cx="640" cy="360" r="140" fill="#ffffff" fill-opacity="0.04"/>'
			. '</svg>';

		return 'data:image/svg+xml;charset=utf-8,' . rawurlencode( $svg );
	}

	/**
	 * Get cache statistics for the Gawao Suite Admin KPI dashboard.
	 *
	 * @return array{count:int,bytes:int,formatted_size:string,dir:string,webp_supported:bool}
	 */
	public static function get_cache_stats() {
		$paths = self::get_cache_paths();
		$dir   = $paths['dir'];
		$count = 0;
		$bytes = 0;

		if ( is_dir( $dir ) ) {
			$entries = scandir( $dir );
			if ( is_array( $entries ) ) {
				foreach ( $entries as $entry ) {
					if ( '.' === $entry || '..' === $entry || 'index.php' === $entry || '.htaccess' === $entry ) {
						continue;
					}
					$ext = strtolower( (string) pathinfo( $entry, PATHINFO_EXTENSION ) );
					if ( ! in_array( $ext, array( 'webp', 'jpg', 'jpeg', 'png' ), true ) ) {
						continue;
					}
					$full = trailingslashit( $dir ) . $entry;
					if ( is_file( $full ) ) {
						++$count;
						$bytes += (int) filesize( $full );
					}
				}
			}
		}

		$webp_supported = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );

		return array(
			'count'          => $count,
			'bytes'          => $bytes,
			'formatted_size' => $bytes > 0 ? size_format( $bytes, 1 ) : '0 B',
			'dir'            => $dir,
			'webp_supported' => (bool) $webp_supported,
		);
	}

	/**
	 * Delete all cached local WebP/JPEG thumbnails using `wp_delete_file()`.
	 *
	 * @return int Number of deleted thumbnail files.
	 */
	public static function clear_cache() {
		global $wpdb;

		$paths   = self::get_cache_paths();
		$dir     = $paths['dir'];
		$deleted = 0;

		if ( is_dir( $dir ) ) {
			$entries = scandir( $dir );
			if ( is_array( $entries ) ) {
				foreach ( $entries as $entry ) {
					if ( '.' === $entry || '..' === $entry || 'index.php' === $entry || '.htaccess' === $entry ) {
						continue;
					}
					$ext = strtolower( (string) pathinfo( $entry, PATHINFO_EXTENSION ) );
					if ( in_array( $ext, array( 'webp', 'jpg', 'jpeg', 'png', 'img' ), true ) ) {
						$full = trailingslashit( $dir ) . $entry;
						if ( is_file( $full ) ) {
							wp_delete_file( $full );
							if ( ! file_exists( $full ) ) {
								++$deleted;
							}
						}
					}
				}
			}
		}

		// Clear temporary download failure & Vimeo lookup transients.
		if ( isset( $wpdb ) && $wpdb instanceof wpdb ) {
			$like_fail = $wpdb->esc_like( '_transient_' . self::FAIL_TRANSIENT_PREFIX ) . '%';
			$like_tout = $wpdb->esc_like( '_transient_timeout_' . self::FAIL_TRANSIENT_PREFIX ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like_fail, $like_tout ) );
		}

		return $deleted;
	}
}
