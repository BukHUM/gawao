<?php
/**
 * Gawao Local WebP & Media Cleaner — 100% Local Auto-WebP / AVIF & Bulk Converter Engine
 *
 * Uses PHP Imagick or GD locally with EXIF auto-orientation & GPS stripping, optional
 * max-dimension downscaling, PNG alpha preservation, safe post_content URL updating,
 * and Media Library custom column integration. Zero frontend hooks or bloat.
 *
 * @package Gawao_Media_Optimizer
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WebP_Converter {

	/**
	 * Option key in `wp_options`.
	 */
	const OPTION_KEY = 'gawao_media_opt_settings';

	/**
	 * In-request map of newly converted upload paths => byte savings stats,
	 * persisted to attachment postmeta when `wp_generate_attachment_metadata` fires.
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private static $recent_upload_stats = array();

	/**
	 * Register upload and Media Library hooks (zero frontend page-view overhead).
	 */
	public static function init() {
		add_filter( 'wp_handle_upload', array( __CLASS__, 'handle_new_upload' ), 10, 2 );
		add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'record_upload_metadata' ), 20, 2 );

		if ( is_admin() ) {
			add_filter( 'manage_media_columns', array( __CLASS__, 'add_media_column' ) );
			add_action( 'manage_media_custom_column', array( __CLASS__, 'render_media_column' ), 10, 2 );
		}
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'auto_convert_upload'      => '1',
			'target_format'            => 'webp',
			'quality'                  => 82,
			'enable_max_dimension'     => '1',
			'max_dimension'            => 2560,
			'strip_exif'               => '1',
			'skip_if_larger'           => '1',
			'update_post_urls'         => '1',
			'delete_originals_on_bulk' => '0',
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
		$merged                  = wp_parse_args( $saved, $defaults );
		$merged['quality']       = max( 60, min( 95, absint( $merged['quality'] ) ) );
		$merged['max_dimension'] = max( 640, min( 8192, absint( $merged['max_dimension'] ) ) );
		$merged['target_format'] = in_array( $merged['target_format'], array( 'webp', 'avif' ), true ) ? $merged['target_format'] : 'webp';
		return $merged;
	}

	/**
	 * Inspect local PHP GD & Imagick WebP/AVIF & EXIF capabilities.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_capabilities() {
		$gd_loaded = extension_loaded( 'gd' ) && function_exists( 'gd_info' );
		$gd_info   = $gd_loaded ? gd_info() : array();
		$gd_webp   = $gd_loaded && function_exists( 'imagewebp' ) && ! empty( $gd_info['WebP Support'] );
		$gd_avif   = $gd_loaded && function_exists( 'imageavif' ) && ! empty( $gd_info['AVIF Support'] );

		$im_loaded = extension_loaded( 'imagick' ) && class_exists( 'Imagick' );
		$im_webp   = false;
		$im_avif   = false;
		$im_ver    = '';

		if ( $im_loaded ) {
			try {
				$im_webp = ! empty( Imagick::queryFormats( 'WEBP' ) );
				$im_avif = ! empty( Imagick::queryFormats( 'AVIF' ) );
				$ver_arr = Imagick::getVersion();
				if ( ! empty( $ver_arr['versionString'] ) ) {
					$im_ver = (string) $ver_arr['versionString'];
				}
			} catch ( Exception $e ) {
				$im_webp = false;
				$im_avif = false;
			}
		}

		$supports_webp = ( $im_webp || $gd_webp );
		$supports_avif = ( $im_avif || $gd_avif );
		$exif_reader   = function_exists( 'exif_read_data' );

		$active_engine = 'none';
		$engine_label  = Gawao_Media_I18n::t( 'engine_none' );
		if ( $im_webp ) {
			$active_engine = 'imagick';
			$engine_label  = $im_avif ? 'Imagick · WebP + AVIF' : 'Imagick · WebP Ready';
		} elseif ( $gd_webp ) {
			$active_engine = 'gd';
			$engine_label  = $gd_avif ? 'PHP GD · WebP + AVIF' : 'PHP GD · WebP Ready';
		}

		return array(
			'gd_loaded'      => $gd_loaded,
			'gd_version'     => isset( $gd_info['GD Version'] ) ? (string) $gd_info['GD Version'] : '',
			'gd_webp'        => $gd_webp,
			'gd_avif'        => $gd_avif,
			'imagick_loaded' => $im_loaded,
			'imagick_ver'    => $im_ver,
			'imagick_webp'   => $im_webp,
			'imagick_avif'   => $im_avif,
			'supports_webp'  => $supports_webp,
			'supports_avif'  => $supports_avif,
			'exif_reader'    => $exif_reader,
			'active_engine'  => $active_engine,
			'engine_label'   => $engine_label,
		);
	}

	/**
	 * Resolve effective output format ('webp' or 'avif') based on settings + server support.
	 *
	 * @param array<string,mixed>|null $settings Optional settings array.
	 * @return string 'webp'|'avif'|''
	 */
	public static function resolve_output_format( $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		}
		$caps = self::get_capabilities();
		if ( 'avif' === $settings['target_format'] && $caps['supports_avif'] ) {
			return 'avif';
		}
		if ( $caps['supports_webp'] ) {
			return 'webp';
		}
		if ( $caps['supports_avif'] ) {
			return 'avif';
		}
		return '';
	}

	/**
	 * Detect animated PNG (APNG) by checking for `acTL` chunk before `IDAT`.
	 *
	 * @param string $file_path Absolute path to PNG file.
	 * @return bool
	 */
	public static function is_animated_png( $file_path ) {
		if ( ! is_readable( $file_path ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$fh = @fopen( $file_path, 'rb' );
		if ( ! $fh ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
		$header = (string) fread( $fh, 65536 );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $fh );

		$actl_pos = strpos( $header, 'acTL' );
		if ( false === $actl_pos ) {
			return false;
		}
		$idat_pos = strpos( $header, 'IDAT' );
		return ( false === $idat_pos || $actl_pos < $idat_pos );
	}

	/**
	 * Convert a single JPEG or PNG file on disk to WebP or AVIF.
	 *
	 * Handles EXIF auto-orientation first, strips EXIF/GPS metadata when enabled,
	 * optionally downscales to `max_dim`, and preserves 8-bit PNG alpha transparency.
	 *
	 * @param string              $src_path  Source `.jpg`/`.jpeg`/`.png` path.
	 * @param string              $dest_path Destination `.webp`/`.avif` path.
	 * @param array<string,mixed> $args      Conversion options: format, quality, max_dim, strip_exif.
	 * @return true|WP_Error
	 */
	public static function encode_image_file( $src_path, $dest_path, $args = array() ) {
		if ( ! file_exists( $src_path ) || ! is_readable( $src_path ) ) {
			return new WP_Error( 'missing_source', 'Source image file does not exist or is not readable.' );
		}

		$img_info = @getimagesize( $src_path );
		if ( empty( $img_info ) || empty( $img_info['mime'] ) ) {
			return new WP_Error( 'invalid_image', 'Could not read source image headers.' );
		}

		$src_mime = strtolower( (string) $img_info['mime'] );
		if ( ! in_array( $src_mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			return new WP_Error( 'unsupported_mime', 'Only JPEG and PNG images are eligible for conversion.' );
		}

		if ( 'image/png' === $src_mime && self::is_animated_png( $src_path ) ) {
			return new WP_Error( 'animated_png', 'Animated PNG detected; skipped to preserve animation.' );
		}

		$format     = isset( $args['format'] ) && 'avif' === $args['format'] ? 'avif' : 'webp';
		$quality    = isset( $args['quality'] ) ? max( 60, min( 95, absint( $args['quality'] ) ) ) : 82;
		$max_dim    = isset( $args['max_dim'] ) ? absint( $args['max_dim'] ) : 0;
		$strip_exif = ! isset( $args['strip_exif'] ) || ! empty( $args['strip_exif'] );

		$caps    = self::get_capabilities();
		$encoded = false;
		$last_err = '';

		// 1. Attempt Imagick first when supported.
		$can_im = ( 'avif' === $format ) ? $caps['imagick_avif'] : $caps['imagick_webp'];
		if ( $can_im ) {
			$im_res = self::encode_with_imagick( $src_path, $dest_path, $format, $quality, $max_dim, $strip_exif );
			if ( true === $im_res && file_exists( $dest_path ) && filesize( $dest_path ) > 0 ) {
				$encoded = true;
			} elseif ( is_wp_error( $im_res ) ) {
				$last_err = $im_res->get_error_message();
			}
		}

		// 2. Fallback to PHP GD.
		if ( ! $encoded ) {
			$can_gd = ( 'avif' === $format ) ? $caps['gd_avif'] : $caps['gd_webp'];
			if ( $can_gd ) {
				$gd_res = self::encode_with_gd( $src_path, $dest_path, $src_mime, $format, $quality, $max_dim );
				if ( true === $gd_res && file_exists( $dest_path ) && filesize( $dest_path ) > 0 ) {
					$encoded = true;
				} elseif ( is_wp_error( $gd_res ) ) {
					$last_err = $gd_res->get_error_message();
				}
			}
		}

		// 3. If AVIF failed on edge-case dimensions/build, gracefully fall back to WebP?
		// Note: caller controls extension, so only succeed if requested format wrote valid bytes.
		if ( ! $encoded ) {
			if ( file_exists( $dest_path ) ) {
				wp_delete_file( $dest_path );
			}
			return new WP_Error(
				'encode_failed',
				'' !== $last_err ? $last_err : 'Local WebP/AVIF encoder failed on this image.'
			);
		}

		clearstatcache( true, $dest_path );
		return true;
	}

	/**
	 * Encode image via PHP Imagick extension.
	 *
	 * @param string $src_path   Source path.
	 * @param string $dest_path  Destination path.
	 * @param string $format     'webp' or 'avif'.
	 * @param int    $quality    Quality 60..95.
	 * @param int    $max_dim    Optional max width/height (0 = disabled).
	 * @param bool   $strip_exif Whether to strip EXIF/GPS metadata.
	 * @return true|WP_Error
	 */
	private static function encode_with_imagick( $src_path, $dest_path, $format, $quality, $max_dim, $strip_exif ) {
		$im = null;
		try {
			$im = new Imagick();
			$im->readImage( $src_path );

			// Skip multi-frame images safely.
			if ( $im->getNumberImages() > 1 ) {
				$im->clear();
				$im->destroy();
				return new WP_Error( 'multiframe_image', 'Multi-frame image skipped to preserve animation.' );
			}

			// Normalize smartphone EXIF orientation BEFORE stripping EXIF tags.
			if ( method_exists( $im, 'autoOrient' ) ) {
				$im->autoOrient();
			} elseif ( method_exists( $im, 'autoOrientImage' ) ) {
				$im->autoOrientImage();
			}

			$orig_w = $im->getImageWidth();
			$orig_h = $im->getImageHeight();

			if ( $max_dim > 0 && ( $orig_w > $max_dim || $orig_h > $max_dim ) ) {
				$im->resizeImage( $max_dim, $max_dim, Imagick::FILTER_LANCZOS, 1, true );
			}

			if ( $strip_exif ) {
				// Preserve ICC color profile if present, then strip all EXIF/GPS/XMP metadata.
				$icc_profiles = $im->getImageProfiles( 'icc', true );
				$im->stripImage();
				if ( ! empty( $icc_profiles['icc'] ) ) {
					$im->profileImage( 'icc', $icc_profiles['icc'] );
				}
			}

			$im->setImageFormat( strtoupper( $format ) );
			$im->setImageCompressionQuality( $quality );
			if ( 'webp' === $format ) {
				$im->setOption( 'webp:method', '4' );
				$im->setOption( 'webp:alpha-quality', '90' );
			}

			$ok = $im->writeImage( $dest_path );
			$im->clear();
			$im->destroy();

			if ( ! $ok ) {
				return new WP_Error( 'imagick_write_failed', 'Imagick could not write output file.' );
			}
			return true;
		} catch ( Exception $e ) {
			if ( $im instanceof Imagick ) {
				try {
					$im->clear();
					$im->destroy();
				} catch ( Exception $ignore ) {
					// Ignore cleanup error.
				}
			}
			return new WP_Error( 'imagick_exception', $e->getMessage() );
		}
	}

	/**
	 * Encode image via PHP GD extension (always strips EXIF/GPS cleanly on pixel re-encode).
	 *
	 * @param string $src_path  Source path.
	 * @param string $dest_path Destination path.
	 * @param string $src_mime  'image/jpeg' or 'image/png'.
	 * @param string $format    'webp' or 'avif'.
	 * @param int    $quality   Quality 60..95.
	 * @param int    $max_dim   Optional max width/height (0 = disabled).
	 * @return true|WP_Error
	 */
	private static function encode_with_gd( $src_path, $dest_path, $src_mime, $format, $quality, $max_dim ) {
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'image' );
		}

		if ( 'image/jpeg' === $src_mime ) {
			if ( ! function_exists( 'imagecreatefromjpeg' ) ) {
				return new WP_Error( 'gd_no_jpeg', 'GD JPEG reader is not enabled.' );
			}
			$img = @imagecreatefromjpeg( $src_path );
			if ( ! $img ) {
				return new WP_Error( 'gd_jpeg_load_failed', 'GD failed to decode JPEG image.' );
			}
			$img = self::apply_gd_exif_orientation( $img, $src_path );
		} else {
			if ( ! function_exists( 'imagecreatefrompng' ) ) {
				return new WP_Error( 'gd_no_png', 'GD PNG reader is not enabled.' );
			}
			$img = @imagecreatefrompng( $src_path );
			if ( ! $img ) {
				return new WP_Error( 'gd_png_load_failed', 'GD failed to decode PNG image.' );
			}
			if ( function_exists( 'imagepalettetotruecolor' ) ) {
				@imagepalettetotruecolor( $img );
			}
			imagealphablending( $img, false );
			imagesavealpha( $img, true );
		}

		$src_w = imagesx( $img );
		$src_h = imagesy( $img );

		if ( $max_dim > 0 && ( $src_w > $max_dim || $src_h > $max_dim ) ) {
			$ratio = min( $max_dim / $src_w, $max_dim / $src_h );
			$dst_w = max( 1, (int) round( $src_w * $ratio ) );
			$dst_h = max( 1, (int) round( $src_h * $ratio ) );

			$resized = imagecreatetruecolor( $dst_w, $dst_h );
			if ( $resized ) {
				imagealphablending( $resized, false );
				imagesavealpha( $resized, true );
				$transparent = imagecolorallocatealpha( $resized, 0, 0, 0, 127 );
				imagefilledrectangle( $resized, 0, 0, $dst_w, $dst_h, $transparent );
				imagecopyresampled( $resized, $img, 0, 0, 0, 0, $dst_w, $dst_h, $src_w, $src_h );
				imagedestroy( $img );
				$img = $resized;
			}
		}

		$ok = false;
		if ( 'avif' === $format && function_exists( 'imageavif' ) ) {
			$ok = @imageavif( $img, $dest_path, $quality );
		} elseif ( function_exists( 'imagewebp' ) ) {
			$ok = @imagewebp( $img, $dest_path, $quality );
		}

		imagedestroy( $img );

		if ( ! $ok ) {
			return new WP_Error( 'gd_write_failed', 'GD failed to encode output image.' );
		}

		return true;
	}

	/**
	 * Apply EXIF orientation fix to a GD JPEG resource before EXIF metadata is stripped.
	 *
	 * @param resource|\GdImage $img      GD image resource/object.
	 * @param string            $src_path Original JPEG path.
	 * @return resource|\GdImage
	 */
	private static function apply_gd_exif_orientation( $img, $src_path ) {
		if ( ! function_exists( 'exif_read_data' ) ) {
			return $img;
		}
		$exif = @exif_read_data( $src_path );
		if ( empty( $exif['Orientation'] ) ) {
			return $img;
		}

		$orientation = (int) $exif['Orientation'];
		switch ( $orientation ) {
			case 2:
				if ( function_exists( 'imageflip' ) ) {
					imageflip( $img, IMG_FLIP_HORIZONTAL );
				}
				break;
			case 3:
				$rotated = @imagerotate( $img, 180, 0 );
				if ( $rotated ) {
					imagedestroy( $img );
					$img = $rotated;
				}
				break;
			case 4:
				if ( function_exists( 'imageflip' ) ) {
					imageflip( $img, IMG_FLIP_VERTICAL );
				}
				break;
			case 5:
				if ( function_exists( 'imageflip' ) ) {
					imageflip( $img, IMG_FLIP_HORIZONTAL );
				}
				$rotated = @imagerotate( $img, 270, 0 );
				if ( $rotated ) {
					imagedestroy( $img );
					$img = $rotated;
				}
				break;
			case 6:
				$rotated = @imagerotate( $img, -90, 0 );
				if ( $rotated ) {
					imagedestroy( $img );
					$img = $rotated;
				}
				break;
			case 7:
				if ( function_exists( 'imageflip' ) ) {
					imageflip( $img, IMG_FLIP_HORIZONTAL );
				}
				$rotated = @imagerotate( $img, -90, 0 );
				if ( $rotated ) {
					imagedestroy( $img );
					$img = $rotated;
				}
				break;
			case 8:
				$rotated = @imagerotate( $img, 90, 0 );
				if ( $rotated ) {
					imagedestroy( $img );
					$img = $rotated;
				}
				break;
		}

		return $img;
	}

	/**
	 * Automatically convert newly uploaded JPEG/PNG files in `wp_handle_upload`.
	 *
	 * Replaces `$upload['file']`, `$upload['url']`, and `$upload['type']` cleanly so
	 * WordPress 5.8+ generates every intermediate thumbnail natively as WebP/AVIF.
	 *
	 * @param array<string,mixed> $upload  Array of `file`, `url`, `type`.
	 * @param string              $context Upload context ('upload' or 'sideload').
	 * @return array<string,mixed>
	 */
	public static function handle_new_upload( $upload, $context = 'upload' ) {
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['type'] ) ) {
			return $upload;
		}

		$settings = self::get_settings();
		if ( '1' !== (string) $settings['auto_convert_upload'] ) {
			return $upload;
		}

		$mime = strtolower( (string) $upload['type'] );
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			return $upload;
		}

		$format = self::resolve_output_format( $settings );
		if ( '' === $format ) {
			return $upload;
		}

		$src_file = (string) $upload['file'];
		if ( ! file_exists( $src_file ) ) {
			return $upload;
		}

		clearstatcache( true, $src_file );
		$orig_size = (int) @filesize( $src_file );
		if ( $orig_size <= 0 ) {
			return $upload;
		}

		$dir           = dirname( $src_file );
		$orig_basename = wp_basename( $src_file );
		$stem          = pathinfo( $orig_basename, PATHINFO_FILENAME );
		$ext           = ( 'avif' === $format ) ? 'avif' : 'webp';
		$target_mime   = ( 'avif' === $format ) ? 'image/avif' : 'image/webp';
		$new_filename  = wp_unique_filename( $dir, $stem . '.' . $ext );
		$dest_file     = trailingslashit( $dir ) . $new_filename;

		$max_dim = ( '1' === (string) $settings['enable_max_dimension'] ) ? (int) $settings['max_dimension'] : 0;

		$result = self::encode_image_file(
			$src_file,
			$dest_file,
			array(
				'format'     => $format,
				'quality'    => (int) $settings['quality'],
				'max_dim'    => $max_dim,
				'strip_exif' => ( '1' === (string) $settings['strip_exif'] ),
			)
		);

		if ( is_wp_error( $result ) || ! file_exists( $dest_file ) ) {
			return $upload;
		}

		clearstatcache( true, $dest_file );
		$new_size = (int) @filesize( $dest_file );

		// Smart Size Guard: keep original if converted output is larger (unless downscaling occurred).
		if ( '1' === (string) $settings['skip_if_larger'] && $new_size >= $orig_size ) {
			wp_delete_file( $dest_file );
			return $upload;
		}

		// Delete temporary uploaded JPEG/PNG now that WebP/AVIF succeeded.
		wp_delete_file( $src_file );

		// Replace URL basename safely.
		$old_url = (string) $upload['url'];
		$url_dir = dirname( $old_url );
		$new_url = trailingslashit( $url_dir ) . rawurlencode( $new_filename );

		$upload['file'] = $dest_file;
		$upload['url']  = $new_url;
		$upload['type'] = $target_mime;

		$norm_key                               = wp_normalize_path( $dest_file );
		self::$recent_upload_stats[ $norm_key ] = array(
			'orig_size'   => $orig_size,
			'new_size'    => $new_size,
			'saved_bytes' => max( 0, $orig_size - $new_size ),
			'format'      => $format,
		);

		return $upload;
	}

	/**
	 * Persist space-saving metrics onto attachment postmeta right after WP generates sub-sizes.
	 *
	 * @param array<string,mixed> $metadata      Attachment metadata.
	 * @param int                 $attachment_id Attachment post ID.
	 * @return array<string,mixed>
	 */
	public static function record_upload_metadata( $metadata, $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return $metadata;
		}

		$attached_file = get_attached_file( $attachment_id );
		if ( ! $attached_file ) {
			return $metadata;
		}

		$norm_key = wp_normalize_path( $attached_file );
		if ( isset( self::$recent_upload_stats[ $norm_key ] ) ) {
			$stat = self::$recent_upload_stats[ $norm_key ];
			update_post_meta( $attachment_id, '_gawao_webp_orig_size', (int) $stat['orig_size'] );
			update_post_meta( $attachment_id, '_gawao_webp_new_size', (int) $stat['new_size'] );
			update_post_meta( $attachment_id, '_gawao_webp_saved_bytes', (int) $stat['saved_bytes'] );
			update_post_meta( $attachment_id, '_gawao_webp_format', sanitize_key( (string) $stat['format'] ) );
			update_post_meta( $attachment_id, '_gawao_webp_converted_at', current_time( 'mysql' ) );
			unset( self::$recent_upload_stats[ $norm_key ] );
		}

		return $metadata;
	}

	/**
	 * Convert an existing JPEG or PNG attachment (plus all intermediate thumbnails) to WebP/AVIF.
	 *
	 * Updates `_wp_attached_file`, `_wp_attachment_metadata`, `post_mime_type`, optionally rewrites
	 * embedded URLs across `$wpdb->posts`, and records exact byte savings.
	 *
	 * @param int  $attachment_id    Attachment post ID.
	 * @param bool $bypass_size_guard Set true on manual single-item 1-click conversion.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function convert_attachment_to_webp( $attachment_id, $bypass_size_guard = false ) {
		global $wpdb;

		$attachment_id = absint( $attachment_id );
		$post          = get_post( $attachment_id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new WP_Error( 'invalid_attachment', 'Attachment not found.' );
		}

		if ( '1' === (string) get_post_meta( $attachment_id, '_gawao_quarantined', true ) ) {
			return new WP_Error( 'quarantined', 'Attachment is currently in Quarantine. Restore it before converting.' );
		}

		$orig_mime = strtolower( (string) $post->post_mime_type );
		if ( in_array( $orig_mime, array( 'image/webp', 'image/avif' ), true ) ) {
			return array(
				'status'      => 'already_optimized',
				'id'          => $attachment_id,
				'filename'    => wp_basename( (string) get_attached_file( $attachment_id ) ),
				'saved_bytes' => (int) get_post_meta( $attachment_id, '_gawao_webp_saved_bytes', true ),
			);
		}

		if ( ! in_array( $orig_mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			return new WP_Error( 'unsupported_mime', 'Only JPEG and PNG attachments can be converted.' );
		}

		$settings = self::get_settings();
		$format   = self::resolve_output_format( $settings );
		if ( '' === $format ) {
			return new WP_Error( 'no_engine', 'Neither Imagick nor GD supports WebP/AVIF on this server.' );
		}

		$main_file = get_attached_file( $attachment_id );
		if ( ! $main_file || ! file_exists( $main_file ) ) {
			return new WP_Error( 'missing_file', sprintf( 'Original file missing on disk (#%d).', $attachment_id ) );
		}

		$uploads   = wp_get_upload_dir();
		$basedir   = wp_normalize_path( trailingslashit( $uploads['basedir'] ) );
		$baseurl   = untrailingslashit( $uploads['baseurl'] );
		$main_norm = wp_normalize_path( $main_file );
		$dir       = dirname( $main_file );

		$ext         = ( 'avif' === $format ) ? 'avif' : 'webp';
		$target_mime = ( 'avif' === $format ) ? 'image/avif' : 'image/webp';
		$quality     = (int) $settings['quality'];
		$strip_exif  = ( '1' === (string) $settings['strip_exif'] );
		$max_dim     = ( '1' === (string) $settings['enable_max_dimension'] ) ? (int) $settings['max_dimension'] : 0;

		$orig_basename = wp_basename( $main_file );
		$main_stem     = pathinfo( $orig_basename, PATHINFO_FILENAME );
		$desired_main  = $main_stem . '.' . $ext;
		$new_main_name = file_exists( trailingslashit( $dir ) . $desired_main )
			? wp_unique_filename( $dir, $desired_main )
			: $desired_main;
		$new_main_file = trailingslashit( $dir ) . $new_main_name;

		clearstatcache( true, $main_file );
		$orig_main_bytes = (int) @filesize( $main_file );

		$enc_main = self::encode_image_file(
			$main_file,
			$new_main_file,
			array(
				'format'     => $format,
				'quality'    => $quality,
				'max_dim'    => $max_dim,
				'strip_exif' => $strip_exif,
			)
		);

		if ( is_wp_error( $enc_main ) ) {
			return $enc_main;
		}

		clearstatcache( true, $new_main_file );
		$new_main_bytes = (int) @filesize( $new_main_file );

		if ( ! $bypass_size_guard && '1' === (string) $settings['skip_if_larger'] && $new_main_bytes >= $orig_main_bytes ) {
			wp_delete_file( $new_main_file );
			update_post_meta( $attachment_id, '_gawao_webp_skipped', '1' );
			return array(
				'status'      => 'skipped_larger',
				'id'          => $attachment_id,
				'filename'    => $orig_basename,
				'orig_bytes'  => $orig_main_bytes,
				'new_bytes'   => $new_main_bytes,
				'saved_bytes' => 0,
			);
		}

		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}

		$total_orig_bytes = $orig_main_bytes;
		$total_new_bytes  = $new_main_bytes;
		$old_files_disk   = array( $main_file );
		$url_replacements = array();

		// Track main file relative paths for URL replacement.
		$old_main_rel = ltrim( str_replace( $basedir, '', $main_norm ), '/' );
		$new_main_rel = ltrim( str_replace( $basedir, '', wp_normalize_path( $new_main_file ) ), '/' );
		if ( '' !== $old_main_rel && '' !== $new_main_rel && $old_main_rel !== $new_main_rel ) {
			$url_replacements[ $old_main_rel ] = $new_main_rel;
		}

		// Convert intermediate sub-sizes (`thumbnail`, `medium`, `large`, theme sizes).
		$converted_sub_map = array(); // old sub filename => array( 'new_file' => ..., 'bytes' => ... )
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size_key => $size_data ) {
				if ( empty( $size_data['file'] ) ) {
					continue;
				}
				$old_sub_name = (string) $size_data['file'];
				$old_sub_path = trailingslashit( $dir ) . $old_sub_name;

				// Reuse if multiple size keys point to the exact same sub-size filename.
				if ( isset( $converted_sub_map[ $old_sub_name ] ) ) {
					$cached                             = $converted_sub_map[ $old_sub_name ];
					$meta['sizes'][ $size_key ]['file'] = $cached['new_name'];
					$meta['sizes'][ $size_key ]['mime-type'] = $target_mime;
					$meta['sizes'][ $size_key ]['filesize']  = $cached['bytes'];
					continue;
				}

				if ( ! file_exists( $old_sub_path ) ) {
					continue;
				}

				clearstatcache( true, $old_sub_path );
				$sub_orig_bytes = (int) @filesize( $old_sub_path );
				$sub_stem       = pathinfo( $old_sub_name, PATHINFO_FILENAME );
				$desired_sub    = $sub_stem . '.' . $ext;
				$new_sub_name   = ( file_exists( trailingslashit( $dir ) . $desired_sub ) && $desired_sub !== $new_main_name )
					? wp_unique_filename( $dir, $desired_sub )
					: ( $desired_sub === $new_main_name ? wp_unique_filename( $dir, $desired_sub ) : $desired_sub );
				$new_sub_path   = trailingslashit( $dir ) . $new_sub_name;

				$enc_sub = self::encode_image_file(
					$old_sub_path,
					$new_sub_path,
					array(
						'format'     => $format,
						'quality'    => $quality,
						'max_dim'    => 0,
						'strip_exif' => $strip_exif,
					)
				);

				if ( ! is_wp_error( $enc_sub ) && file_exists( $new_sub_path ) ) {
					clearstatcache( true, $new_sub_path );
					$sub_new_bytes   = (int) @filesize( $new_sub_path );
					$total_orig_bytes += $sub_orig_bytes;
					$total_new_bytes  += $sub_new_bytes;
					$old_files_disk[]  = $old_sub_path;

					$meta['sizes'][ $size_key ]['file']      = $new_sub_name;
					$meta['sizes'][ $size_key ]['mime-type'] = $target_mime;
					$meta['sizes'][ $size_key ]['filesize']  = $sub_new_bytes;

					$converted_sub_map[ $old_sub_name ] = array(
						'new_name' => $new_sub_name,
						'bytes'    => $sub_new_bytes,
					);

					$sub_dir_rel = trim( dirname( $old_main_rel ), './\\' );
					$old_sub_rel = ( '' !== $sub_dir_rel ? $sub_dir_rel . '/' : '' ) . $old_sub_name;
					$new_sub_rel = ( '' !== $sub_dir_rel ? $sub_dir_rel . '/' : '' ) . $new_sub_name;
					if ( $old_sub_rel !== $new_sub_rel ) {
						$url_replacements[ $old_sub_rel ] = $new_sub_rel;
					}
				}
			}
		}

		// Handle WordPress 5.3+ `-scaled` `original_image` if present.
		if ( ! empty( $meta['original_image'] ) ) {
			$orig_big_name = (string) $meta['original_image'];
			$orig_big_path = trailingslashit( $dir ) . $orig_big_name;
			if ( file_exists( $orig_big_path ) && wp_normalize_path( $orig_big_path ) !== $main_norm ) {
				clearstatcache( true, $orig_big_path );
				$big_orig_bytes = (int) @filesize( $orig_big_path );
				$big_stem       = pathinfo( $orig_big_name, PATHINFO_FILENAME );
				$new_big_name   = wp_unique_filename( $dir, $big_stem . '.' . $ext );
				$new_big_path   = trailingslashit( $dir ) . $new_big_name;

				$enc_big = self::encode_image_file(
					$orig_big_path,
					$new_big_path,
					array(
						'format'     => $format,
						'quality'    => $quality,
						'max_dim'    => $max_dim,
						'strip_exif' => $strip_exif,
					)
				);

				if ( ! is_wp_error( $enc_big ) && file_exists( $new_big_path ) ) {
					clearstatcache( true, $new_big_path );
					$total_orig_bytes       += $big_orig_bytes;
					$total_new_bytes        += (int) @filesize( $new_big_path );
					$old_files_disk[]        = $orig_big_path;
					$meta['original_image']  = $new_big_name;
					$sub_dir_rel             = trim( dirname( $old_main_rel ), './\\' );
					$old_big_rel             = ( '' !== $sub_dir_rel ? $sub_dir_rel . '/' : '' ) . $orig_big_name;
					$new_big_rel             = ( '' !== $sub_dir_rel ? $sub_dir_rel . '/' : '' ) . $new_big_name;
					$url_replacements[ $old_big_rel ] = $new_big_rel;
				}
			}
		}

		// Update main image dimensions & filesize in metadata.
		$new_dims = @getimagesize( $new_main_file );
		if ( ! empty( $new_dims[0] ) && ! empty( $new_dims[1] ) ) {
			$meta['width']  = (int) $new_dims[0];
			$meta['height'] = (int) $new_dims[1];
		}
		$meta['file']     = $new_main_rel;
		$meta['filesize'] = $new_main_bytes;

		update_attached_file( $attachment_id, $new_main_file );
		wp_update_attachment_metadata( $attachment_id, $meta );

		// Update `post_mime_type` in `wp_posts`.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->posts,
			array( 'post_mime_type' => $target_mime ),
			array( 'ID' => $attachment_id ),
			array( '%s' ),
			array( '%d' )
		);
		clean_post_cache( $attachment_id );

		// Safely rewrite old `.jpg`/`.png` URLs inside `post_content` & `post_excerpt`.
		$urls_updated = 0;
		if ( '1' === (string) $settings['update_post_urls'] && ! empty( $url_replacements ) ) {
			$urls_updated = self::replace_urls_in_posts( $baseurl, $url_replacements );
		}

		// Delete or track original `.jpg`/`.png` files on disk.
		$unique_old_files = array_values( array_unique( $old_files_disk ) );
		if ( '1' === (string) $settings['delete_originals_on_bulk'] ) {
			foreach ( $unique_old_files as $old_f ) {
				if ( file_exists( $old_f ) && wp_normalize_path( $old_f ) !== wp_normalize_path( $new_main_file ) ) {
					wp_delete_file( $old_f );
				}
			}
			delete_post_meta( $attachment_id, '_gawao_webp_kept_originals' );
		} else {
			$kept_rels = array();
			foreach ( $unique_old_files as $old_f ) {
				$rel = ltrim( str_replace( $basedir, '', wp_normalize_path( $old_f ) ), '/' );
				if ( '' !== $rel ) {
					$kept_rels[] = $rel;
				}
			}
			if ( ! empty( $kept_rels ) ) {
				update_post_meta( $attachment_id, '_gawao_webp_kept_originals', $kept_rels );
			}
		}

		$saved_bytes = max( 0, $total_orig_bytes - $total_new_bytes );
		update_post_meta( $attachment_id, '_gawao_webp_orig_size', $total_orig_bytes );
		update_post_meta( $attachment_id, '_gawao_webp_new_size', $total_new_bytes );
		update_post_meta( $attachment_id, '_gawao_webp_saved_bytes', $saved_bytes );
		update_post_meta( $attachment_id, '_gawao_webp_format', $format );
		update_post_meta( $attachment_id, '_gawao_webp_converted_at', current_time( 'mysql' ) );
		delete_post_meta( $attachment_id, '_gawao_webp_skipped' );

		$pct = $total_orig_bytes > 0 ? round( ( $saved_bytes / $total_orig_bytes ) * 100 ) : 0;

		return array(
			'status'       => 'converted',
			'id'           => $attachment_id,
			'old_filename' => $orig_basename,
			'filename'     => $new_main_name,
			'format'       => strtoupper( $format ),
			'orig_bytes'   => $total_orig_bytes,
			'new_bytes'    => $total_new_bytes,
			'saved_bytes'  => $saved_bytes,
			'percent'      => $pct,
			'urls_updated' => $urls_updated,
		);
	}

	/**
	 * Safely replace old upload URLs with new WebP/AVIF upload URLs in `$wpdb->posts`.
	 *
	 * @param string               $baseurl          Uploads base URL without trailing slash.
	 * @param array<string,string> $url_replacements Map of old relative upload path => new relative upload path.
	 * @return int Number of affected post rows across replacements.
	 */
	private static function replace_urls_in_posts( $baseurl, $url_replacements ) {
		global $wpdb;

		$parsed_path = wp_parse_url( $baseurl, PHP_URL_PATH );
		$rel_prefix  = $parsed_path ? untrailingslashit( $parsed_path ) : '/wp-content/uploads';
		$affected    = 0;

		foreach ( $url_replacements as $old_rel => $new_rel ) {
			// Match upload-path suffix (e.g. `/wp-content/uploads/2026/04/img.jpg`) which covers both full URLs and root-relative URLs in one query!
			$old_needle = $rel_prefix . '/' . ltrim( $old_rel, '/' );
			$new_needle = $rel_prefix . '/' . ltrim( $new_rel, '/' );
			$like       = '%' . $wpdb->esc_like( $old_needle ) . '%';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->posts}
					SET post_content = REPLACE(post_content, %s, %s),
					    post_excerpt = REPLACE(post_excerpt, %s, %s)
					WHERE post_type != %s
					  AND (post_content LIKE %s OR post_excerpt LIKE %s)",
					$old_needle,
					$new_needle,
					$old_needle,
					$new_needle,
					'revision',
					$like,
					$like
				)
			);

			if ( is_numeric( $rows ) && $rows > 0 ) {
				$affected += (int) $rows;
			}
		}

		return $affected;
	}

	/**
	 * Fetch next batch of eligible JPEG/PNG attachment IDs for bulk conversion.
	 *
	 * Uses a descending `after_id` cursor so skipped/unconvertible files never cause an infinite loop.
	 *
	 * @param int $after_id Cursor: fetch IDs strictly less than `$after_id` (0 = start from highest ID).
	 * @param int $limit    Batch size (1..20).
	 * @return int[]
	 */
	public static function get_unoptimized_batch_ids( $after_id = 0, $limit = 3 ) {
		global $wpdb;

		$after_id = absint( $after_id );
		$limit    = max( 1, min( 20, absint( $limit ) ) );

		if ( $after_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID
					FROM {$wpdb->posts} p
					LEFT JOIN {$wpdb->postmeta} q
					  ON (q.post_id = p.ID AND q.meta_key = %s)
					WHERE p.post_type = %s
					  AND p.post_mime_type IN (%s, %s)
					  AND (q.meta_value IS NULL OR q.meta_value != %s)
					  AND p.ID < %d
					ORDER BY p.ID DESC
					LIMIT %d",
					'_gawao_quarantined',
					'attachment',
					'image/jpeg',
					'image/png',
					'1',
					$after_id,
					$limit
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID
					FROM {$wpdb->posts} p
					LEFT JOIN {$wpdb->postmeta} q
					  ON (q.post_id = p.ID AND q.meta_key = %s)
					WHERE p.post_type = %s
					  AND p.post_mime_type IN (%s, %s)
					  AND (q.meta_value IS NULL OR q.meta_value != %s)
					ORDER BY p.ID DESC
					LIMIT %d",
					'_gawao_quarantined',
					'attachment',
					'image/jpeg',
					'image/png',
					'1',
					$limit
				)
			);
		}

		return array_map( 'absint', is_array( $ids ) ? $ids : array() );
	}

	/**
	 * Gather summary statistics for the admin KPI strip.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_stats() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$saved_bytes = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)), 0)
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				  AND p.post_type = %s",
				'_gawao_webp_saved_bytes',
				'attachment'
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$optimized_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(p.ID)
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} q
				  ON (q.post_id = p.ID AND q.meta_key = %s)
				WHERE p.post_type = %s
				  AND p.post_mime_type IN (%s, %s)
				  AND (q.meta_value IS NULL OR q.meta_value != %s)",
				'_gawao_quarantined',
				'attachment',
				'image/webp',
				'image/avif',
				'1'
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$unoptimized_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(p.ID)
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} q
				  ON (q.post_id = p.ID AND q.meta_key = %s)
				WHERE p.post_type = %s
				  AND p.post_mime_type IN (%s, %s)
				  AND (q.meta_value IS NULL OR q.meta_value != %s)",
				'_gawao_quarantined',
				'attachment',
				'image/jpeg',
				'image/png',
				'1'
			)
		);

		return array(
			'saved_bytes'       => $saved_bytes,
			'saved_formatted'   => size_format( $saved_bytes, 2 ),
			'optimized_count'   => $optimized_count,
			'unoptimized_count' => $unoptimized_count,
		);
	}

	/**
	 * Add `WebP / Saved` column to `upload.php` Media Library list view.
	 *
	 * @param array<string,string> $columns Existing columns.
	 * @return array<string,string>
	 */
	public static function add_media_column( $columns ) {
		$columns['gawao_webp_status'] = Gawao_Media_I18n::t( 'media_col_header' );
		return $columns;
	}

	/**
	 * Render `WebP / Saved` column content on `upload.php`.
	 *
	 * @param string $column_name Column slug.
	 * @param int    $post_id     Attachment ID.
	 */
	public static function render_media_column( $column_name, $post_id ) {
		if ( 'gawao_webp_status' !== $column_name ) {
			return;
		}

		echo wp_kses_post( self::get_media_column_html( $post_id ) );
	}

	/**
	 * Generate HTML badge / 1-click convert button for a single Media Library row.
	 *
	 * @param int $post_id Attachment ID.
	 * @return string
	 */
	public static function get_media_column_html( $post_id ) {
		$post_id = absint( $post_id );
		$mime    = strtolower( (string) get_post_mime_type( $post_id ) );

		if ( '1' === (string) get_post_meta( $post_id, '_gawao_quarantined', true ) ) {
			$q_url = admin_url( 'admin.php?page=gawao-media-optimizer&tab=cleaner#gawao-quarantine-card' );
			return sprintf(
				'<a href="%s" class="gawao-mo-col-pill is-amber">%s</a>',
				esc_url( $q_url ),
				esc_html( Gawao_Media_I18n::t( 'badge_quarantined' ) )
			);
		}

		if ( in_array( $mime, array( 'image/webp', 'image/avif' ), true ) ) {
			$fmt_label   = ( 'image/avif' === $mime ) ? 'AVIF' : 'WebP';
			$saved_bytes = (int) get_post_meta( $post_id, '_gawao_webp_saved_bytes', true );
			$orig_bytes  = (int) get_post_meta( $post_id, '_gawao_webp_orig_size', true );

			if ( $saved_bytes > 0 && $orig_bytes > 0 ) {
				$pct = round( ( $saved_bytes / $orig_bytes ) * 100 );
				return sprintf(
					'<span class="gawao-mo-col-pill is-green">%s &middot; -%d%% (%s %s)</span>',
					esc_html( $fmt_label ),
					(int) $pct,
					esc_html( size_format( $saved_bytes, 1 ) ),
					esc_html( Gawao_Media_I18n::t( 'saved_short' ) )
				);
			}

			return sprintf(
				'<span class="gawao-mo-col-pill is-green">%s &middot; %s</span>',
				esc_html( $fmt_label ),
				esc_html( Gawao_Media_I18n::t( 'badge_optimized' ) )
			);
		}

		if ( in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			$file       = get_attached_file( $post_id );
			$size_label = ( $file && file_exists( $file ) ) ? size_format( (int) @filesize( $file ), 1 ) : strtoupper( str_replace( 'image/', '', $mime ) );

			return sprintf(
				'<div class="gawao-mo-col-wrap" data-id="%1$d"><span class="gawao-mo-col-orig">%2$s</span><button type="button" class="button button-small gawao-mo-row-convert" data-id="%1$d">%3$s</button></div>',
				$post_id,
				esc_html( $size_label ),
				esc_html( Gawao_Media_I18n::t( 'convert_btn' ) )
			);
		}

		return '<span class="gawao-mo-col-muted">&mdash;</span>';
	}
}
