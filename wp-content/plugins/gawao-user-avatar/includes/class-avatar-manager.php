<?php
/**
 * Gawao User Avatar — Core Avatar Filter, Smart SVG Initials, WebP Optimizer, Shortcodes & Migration
 *
 * @package Gawao_User_Avatar
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Avatar_Manager {

	/**
	 * Option name storing plugin settings.
	 */
	const OPTION_KEY = 'gawao_avatar_settings';

	/**
	 * User meta key storing optimized avatar data.
	 */
	const META_KEY = 'gawao_avatar_data';

	/**
	 * Dedicated subdirectory inside `wp-content/uploads/`.
	 */
	const UPLOAD_SUBDIR = 'gawao-avatars';

	/**
	 * Deterministic high-contrast color palette for SVG initials.
	 *
	 * @var string[]
	 */
	private static $palette = array(
		'#1a73e8', // Gawao Blue
		'#4f46e5', // Indigo
		'#0d9488', // Teal
		'#7c3aed', // Violet
		'#0284c7', // Sky Blue
		'#059669', // Emerald
		'#e11d48', // Rose
		'#b45309', // Warm Amber
		'#334155', // Slate Navy
		'#a21caf', // Fuchsia
		'#0369a1', // Ocean
		'#dc2626', // Crimson
	);

	/**
	 * Guard flag against re-entrant avatar lookups.
	 *
	 * @var bool
	 */
	private static $filtering = false;

	/**
	 * Boot hooks.
	 */
	public static function init() {
		// Allow safe `data:image/...` URIs through `esc_url()` so inline SVG fallback avatars work everywhere.
		add_filter( 'kses_allowed_protocols', array( __CLASS__, 'allow_data_protocol' ) );
		add_filter( 'clean_url', array( __CLASS__, 'guard_data_url' ), 10, 3 );

		// Native WordPress avatar filters (works in get_avatar, Author Box, Comments, Admin Bar, REST API, Gutenberg, WooCommerce).
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'filter_pre_get_avatar_data' ), 10, 2 );
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'enforce_custom_avatar_late' ), 1000, 2 );
		add_filter( 'get_avatar_url', array( __CLASS__, 'filter_get_avatar_url' ), 10, 3 );
		add_filter( 'get_avatar', array( __CLASS__, 'optimize_svg_avatar_markup' ), 20, 6 );

		// Register assets & shortcodes.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_frontend_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_shortcodes' ), 20 );

		// AJAX endpoints for crop & save / remove (logged-in users).
		add_action( 'wp_ajax_gawao_avatar_save', array( __CLASS__, 'ajax_save_avatar' ) );
		add_action( 'wp_ajax_gawao_avatar_remove', array( __CLASS__, 'ajax_remove_avatar' ) );

		// Clean up physical avatar files when a WP user is deleted.
		add_action( 'delete_user', array( __CLASS__, 'delete_user_avatar' ) );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'disable_gravatar'         => '1',
			'default_mode'             => 'initials', // 'initials' | 'custom' | 'wp_default'
			'custom_default_url'       => '',
			'allowed_roles'            => array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' ),
			'max_size_kb'              => 2048,
			'enable_legacy_shortcodes' => '1',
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
		if ( ! is_array( $merged['allowed_roles'] ) ) {
			$merged['allowed_roles'] = $defaults['allowed_roles'];
		}
		$merged['max_size_kb'] = max( 128, min( 20480, absint( $merged['max_size_kb'] ) ) );
		return $merged;
	}

	/**
	 * Permit `data` scheme in `wp_allowed_protocols()` while `guard_data_url()` strictly whitelists image MIME data-URIs.
	 *
	 * @param string[] $protocols Allowed URL schemes.
	 * @return string[]
	 */
	public static function allow_data_protocol( $protocols ) {
		if ( is_array( $protocols ) && ! in_array( 'data', $protocols, true ) ) {
			$protocols[] = 'data';
		}
		return $protocols;
	}

	/**
	 * Security filter on `clean_url`: if a URL uses the `data:` scheme, strictly allow ONLY base64-encoded raster/SVG images
	 * without executable script payloads; reject `data:text/html`, `data:application/*`, etc.
	 *
	 * @param string $good_protocol_url Cleaned URL.
	 * @param string $original_url      Original URL.
	 * @param string $_context          Context ('display' or 'db').
	 * @return string
	 */
	public static function guard_data_url( $good_protocol_url, $original_url, $_context ) {
		if ( 0 !== stripos( $good_protocol_url, 'data:' ) ) {
			return $good_protocol_url;
		}

		if ( ! preg_match( '#^data:image/(?:svg\+xml|webp|png|jpeg|jpg|gif);base64,[A-Za-z0-9+/=]+$#i', $good_protocol_url ) ) {
			return '';
		}

		if ( 0 === stripos( $good_protocol_url, 'data:image/svg+xml;base64,' ) ) {
			$b64 = substr( $good_protocol_url, strlen( 'data:image/svg+xml;base64,' ) );
			$raw = base64_decode( $b64, true );
			if ( false === $raw || preg_match( '/<\s*script\b|\bon[a-z]+\s*=|javascript:/i', $raw ) ) {
				return '';
			}
		}

		return $good_protocol_url;
	}

	/**
	 * Check whether the server supports WebP output via GD or WP_Image_Editor.
	 *
	 * @return bool
	 */
	public static function supports_webp() {
		if ( function_exists( 'imagewebp' ) ) {
			return true;
		}
		if ( function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Ensure `/wp-content/uploads/gawao-avatars/` exists and has protective `index.php` and `.htaccess`.
	 *
	 * @return array{dir:string,url:string}|WP_Error
	 */
	public static function ensure_avatar_dir() {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return new WP_Error( 'upload_dir_error', $uploads['error'] );
		}

		$dir = trailingslashit( $uploads['basedir'] ) . self::UPLOAD_SUBDIR;
		$url = trailingslashit( $uploads['baseurl'] ) . self::UPLOAD_SUBDIR;

		if ( ! is_dir( $dir ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return new WP_Error( 'mkdir_failed', 'Could not create avatar storage directory.' );
			}
		}

		$index_file = $dir . '/index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$htaccess_file = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$rules = "Options -Indexes\n<FilesMatch \"\\.(php|php[0-9]|phtml|phar|pl|py|cgi|sh)$\">\n\t<IfModule mod_authz_core.c>\n\t\tRequire all denied\n\t</IfModule>\n\t<IfModule !mod_authz_core.c>\n\t\tOrder allow,deny\n\t\tDeny from all\n\t</IfModule>\n</FilesMatch>\n";
			@file_put_contents( $htaccess_file, $rules ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * Resolve any `$id_or_email` argument accepted by WordPress `get_avatar()` into user ID, display name, and email.
	 *
	 * @param mixed $id_or_email User ID, WP_User, WP_Post, WP_Comment, or email/hash string.
	 * @return array{user_id:int,user:WP_User|null,name:string,email:string}
	 */
	public static function resolve_identity( $id_or_email ) {
		$user    = null;
		$user_id = 0;
		$name    = '';
		$email   = '';

		if ( is_numeric( $id_or_email ) ) {
			$user_id = absint( $id_or_email );
			if ( $user_id > 0 ) {
				$user = get_user_by( 'id', $user_id );
			}
		} elseif ( $id_or_email instanceof WP_User ) {
			$user    = $id_or_email;
			$user_id = absint( $user->ID );
		} elseif ( $id_or_email instanceof WP_Post ) {
			$user_id = absint( $id_or_email->post_author );
			if ( $user_id > 0 ) {
				$user = get_user_by( 'id', $user_id );
			}
		} elseif ( is_object( $id_or_email ) && isset( $id_or_email->comment_ID ) ) {
			$name  = isset( $id_or_email->comment_author ) ? trim( (string) $id_or_email->comment_author ) : '';
			$email = isset( $id_or_email->comment_author_email ) ? trim( (string) $id_or_email->comment_author_email ) : '';
			if ( ! empty( $id_or_email->user_id ) ) {
				$user_id = absint( $id_or_email->user_id );
				$user    = get_user_by( 'id', $user_id );
			} elseif ( '' !== $email ) {
				$found = get_user_by( 'email', $email );
				if ( $found instanceof WP_User ) {
					$user    = $found;
					$user_id = absint( $found->ID );
				}
			}
		} elseif ( is_string( $id_or_email ) ) {
			$trimmed = trim( $id_or_email );
			if ( false !== strpos( $trimmed, '@' ) ) {
				$email = $trimmed;
				if ( 0 !== stripos( $email, 'unknown@' ) ) {
					$found = get_user_by( 'email', $email );
					if ( $found instanceof WP_User ) {
						$user    = $found;
						$user_id = absint( $found->ID );
					}
				}
			}
		}

		if ( $user instanceof WP_User ) {
			if ( '' === $name ) {
				$name = '' !== trim( (string) $user->display_name ) ? (string) $user->display_name : (string) $user->user_login;
			}
			if ( '' === $email ) {
				$email = (string) $user->user_email;
			}
		}

		return array(
			'user_id' => $user_id,
			'user'    => $user,
			'name'    => $name,
			'email'   => $email,
		);
	}

	/**
	 * Check if user currently has a native Gawao WebP/PNG avatar stored in `gawao_avatar_data`.
	 *
	 * @param int $user_id WP User ID.
	 * @return bool
	 */
	public static function has_gawao_avatar( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return false;
		}
		$meta = get_user_meta( $user_id, self::META_KEY, true );
		return is_array( $meta ) && ( ! empty( $meta['url_512'] ) || ! empty( $meta['url_128'] ) );
	}

	/**
	 * Get custom local avatar URL for a user (checks `gawao_avatar_data`, then unmigrated legacy plugin keys).
	 *
	 * @param int $user_id WP User ID.
	 * @param int $size    Requested pixel width.
	 * @return string Empty string if no custom avatar exists.
	 */
	public static function get_user_custom_avatar_url( $user_id, $size = 96 ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return '';
		}
		$size = max( 16, absint( $size ) );

		// 1. Native Gawao User Avatar WebP/PNG meta.
		$data = get_user_meta( $user_id, self::META_KEY, true );
		if ( is_array( $data ) ) {
			$chosen = '';
			if ( $size <= 128 && ! empty( $data['url_128'] ) ) {
				$chosen = (string) $data['url_128'];
			} elseif ( ! empty( $data['url_512'] ) ) {
				$chosen = (string) $data['url_512'];
			} elseif ( ! empty( $data['url_128'] ) ) {
				$chosen = (string) $data['url_128'];
			}

			if ( '' !== $chosen ) {
				$ver = ! empty( $data['updated'] ) ? absint( $data['updated'] ) : 0;
				if ( $ver > 0 && false === strpos( $chosen, '?v=' ) && false === strpos( $chosen, '&v=' ) ) {
					$chosen .= ( false === strpos( $chosen, '?' ) ? '?v=' : '&v=' ) . $ver;
				}
				return $chosen;
			}
		}

		// 2. Transparent fallback for unmigrated One User Avatar / WP User Avatar (`{blog_prefix}user_avatar`).
		$wpua_key = $wpdb->get_blog_prefix() . 'user_avatar';
		$wpua_id  = absint( get_user_meta( $user_id, $wpua_key, true ) );
		if ( $wpua_id > 0 ) {
			$wp_size = ( $size <= 150 ) ? 'thumbnail' : 'medium';
			$img_url = wp_get_attachment_image_url( $wpua_id, $wp_size );
			if ( ! $img_url ) {
				$img_url = wp_get_attachment_url( $wpua_id );
			}
			if ( ! empty( $img_url ) ) {
				return (string) $img_url;
			}
		}

		// 3. Transparent fallback for unmigrated Simple Local Avatars (`simple_local_avatar`).
		$sla = get_user_meta( $user_id, 'simple_local_avatar', true );
		if ( is_array( $sla ) ) {
			if ( ! empty( $sla['media_id'] ) ) {
				$sla_url = wp_get_attachment_image_url( absint( $sla['media_id'] ), $size <= 150 ? 'thumbnail' : 'medium' );
				if ( $sla_url ) {
					return (string) $sla_url;
				}
			}
			if ( $size <= 128 && ! empty( $sla[128] ) ) {
				return (string) $sla[128];
			}
			if ( $size <= 96 && ! empty( $sla[96] ) ) {
				return (string) $sla[96];
			}
			if ( ! empty( $sla['full'] ) ) {
				return (string) $sla['full'];
			}
		} elseif ( is_numeric( $sla ) && absint( $sla ) > 0 ) {
			$sla_url = wp_get_attachment_url( absint( $sla ) );
			if ( $sla_url ) {
				return (string) $sla_url;
			}
		}

		return '';
	}

	/**
	 * Extract Thai / CJK / Latin-aware grapheme initials.
	 *
	 * - Thai: skips leading vowels (\x{0E40}-\x{0E44}, i.e. เ แ โ ไ ใ) and returns the initial consonant
	 *   (`กาเหว่า` -> `ก`, `ไพฑูรย์` -> `พ`, `ต้นกล้า` -> `ต`).
	 * - CJK: returns the first CJK ideograph/kana/hangul character.
	 * - Latin / Vietnamese / European: returns up to 2 uppercase letters (`John Doe` -> `JD`, `Alice` -> `A`).
	 * - Empty / unknown / guest: returns `''` (triggers subtle silhouette SVG).
	 *
	 * @param string $name  Display name or comment author.
	 * @param string $email User/commenter email fallback.
	 * @return string
	 */
	public static function extract_initials( $name, $email = '' ) {
		$source = trim( wp_strip_all_tags( (string) $name ) );

		if ( '' === $source && '' !== $email && false !== strpos( $email, '@' ) && 0 !== stripos( $email, 'unknown@' ) ) {
			$local  = substr( $email, 0, strpos( $email, '@' ) );
			$source = trim( str_replace( array( '.', '_', '-', '+' ), ' ', $local ) );
		}

		if ( '' === $source ) {
			return '';
		}

		$lower_check = strtolower( $source );
		if ( in_array( $lower_check, array( 'anonymous', 'unknown', 'guest', 'mystery' ), true ) ) {
			return '';
		}

		// 1. Thai script check: skip leading vowels (\x{0E40}-\x{0E44}: เ แ โ ใ ไ) and pick the primary initial consonant (\x{0E01}-\x{0E2E}).
		if ( preg_match( '/[\x{0E00}-\x{0E7F}]/u', $source ) ) {
			$chars = preg_split( '//u', $source, -1, PREG_SPLIT_NO_EMPTY );
			if ( is_array( $chars ) ) {
				foreach ( $chars as $ch ) {
					// Skip whitespace, punctuation, and Thai leading vowels เ แ โ ใ ไ.
					if ( preg_match( '/^[\s\p{P}\p{S}\x{0E40}-\x{0E44}]$/u', $ch ) ) {
						continue;
					}
					// Match Thai consonant ก-ฮ (\x{0E01}-\x{0E2E}).
					if ( preg_match( '/^[\x{0E01}-\x{0E2E}]$/u', $ch ) ) {
						return $ch;
					}
					// If mixed string started with Latin/CJK before Thai, handle normally if letter.
					if ( preg_match( '/^\p{L}$/u', $ch ) && ! preg_match( '/^[\x{0E30}-\x{0E3A}\x{0E45}-\x{0E4E}]$/u', $ch ) ) {
						return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $ch, 'UTF-8' ) : strtoupper( $ch );
					}
				}
			}
		}

		// 2. CJK (Han, Hiragana, Katakana, Hangul): return first character.
		if ( preg_match( '/[\x{4E00}-\x{9FFF}\x{3400}-\x{4DBF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u', $source, $cjk_match ) ) {
			return $cjk_match[0];
		}

		// 3. Latin / Extended Latin / Cyrillic / Other alphabetic scripts: First + Last initial (e.g. John Doe -> JD).
		$words   = preg_split( '/[\s]+/u', $source, -1, PREG_SPLIT_NO_EMPTY );
		$letters = array();
		if ( is_array( $words ) ) {
			foreach ( $words as $word ) {
				if ( preg_match( '/\p{L}/u', $word, $m ) ) {
					$letters[] = $m[0];
				}
			}
		}

		if ( empty( $letters ) ) {
			return '';
		}

		if ( count( $letters ) >= 2 ) {
			$pair = $letters[0] . $letters[ count( $letters ) - 1 ];
		} else {
			$pair = $letters[0];
		}

		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $pair, 'UTF-8' ) : strtoupper( $pair );
	}

	/**
	 * Deterministic background hex color from name/email seed.
	 *
	 * @param string $seed Seed string.
	 * @return string Hex color.
	 */
	public static function pick_color_for_seed( $seed ) {
		$clean = strtolower( trim( (string) $seed ) );
		if ( '' === $clean ) {
			return '#64748b';
		}
		$hash  = abs( crc32( $clean ) );
		$index = $hash % count( self::$palette );
		return self::$palette[ $index ];
	}

	/**
	 * Generate a subtle neutral user silhouette SVG data-URI (for unknown/guest commenters or Zero-CDN mystery fallback).
	 *
	 * @return string `data:image/svg+xml;base64,...`
	 */
	public static function generate_silhouette_svg_data_uri() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128">'
			. '<rect width="128" height="128" fill="#cbd5e1"/>'
			. '<circle cx="64" cy="48" r="23" fill="#f8fafc"/>'
			. '<path d="M22 118c4-23 21-36 42-36s38 13 42 36H22z" fill="#f8fafc"/>'
			. '</svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Generate a crisp inline SVG initials data-URI (or silhouette SVG if no valid initials exist).
	 *
	 * @param string $name  Display name.
	 * @param string $email Email address.
	 * @return string `data:image/svg+xml;base64,...`
	 */
	public static function generate_initials_svg_data_uri( $name, $email = '' ) {
		$initials = self::extract_initials( $name, $email );
		if ( '' === $initials ) {
			return self::generate_silhouette_svg_data_uri();
		}

		$seed  = '' !== trim( (string) $email ) ? $email : $name;
		$bg    = self::pick_color_for_seed( $seed );
		$len   = function_exists( 'mb_strlen' ) ? mb_strlen( $initials, 'UTF-8' ) : strlen( $initials );
		$fsize = ( $len >= 2 ) ? 50 : 58;

		$safe_text = htmlspecialchars( $initials, ENT_QUOTES | ENT_XML1, 'UTF-8' );

		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128">'
			. '<rect width="128" height="128" fill="' . $bg . '"/>'
			. '<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#ffffff" '
			. 'font-family="-apple-system,BlinkMacSystemFont,\'Google Sans\',\'Noto Sans Thai\',\'Segoe UI\',Roboto,sans-serif" '
			. 'font-size="' . $fsize . '" font-weight="700">' . $safe_text . '</text>'
			. '</svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Build fallback avatar URL based on plugin settings (`initials` | `custom` | `wp_default`) and `disable_gravatar`.
	 *
	 * @param array<string,mixed> $identity Resolved identity from `resolve_identity()`.
	 * @return string Empty string ONLY if Gravatar is explicitly enabled and `wp_default` is selected.
	 */
	public static function get_fallback_avatar_url( array $identity ) {
		$settings         = self::get_settings();
		$disable_gravatar = ( '1' === (string) $settings['disable_gravatar'] );
		$mode             = (string) $settings['default_mode'];

		if ( 'custom' === $mode && ! empty( $settings['custom_default_url'] ) ) {
			return (string) $settings['custom_default_url'];
		}

		if ( 'initials' === $mode ) {
			return self::generate_initials_svg_data_uri(
				isset( $identity['name'] ) ? (string) $identity['name'] : '',
				isset( $identity['email'] ) ? (string) $identity['email'] : ''
			);
		}

		// 'wp_default' (or 'custom' without URL configured):
		if ( $disable_gravatar ) {
			// Zero-CDN mode: never allow WordPress to generate a gravatar.com request.
			return self::generate_silhouette_svg_data_uri();
		}

		return '';
	}

	/**
	 * Primary `pre_get_avatar_data` filter (priority 10, 2 args).
	 *
	 * Short-circuits Gravatar whenever:
	 *  - User has a local custom avatar (`gawao_avatar_data` or legacy attachment), OR
	 *  - `force_default` is absent/true and fallback mode (`initials`, `custom`, or `disable_gravatar = 1`) provides a local/SVG URL.
	 *
	 * @param array<string,mixed> $args        Avatar data arguments.
	 * @param mixed               $id_or_email Identifier passed to `get_avatar()` / `get_avatar_data()`.
	 * @return array<string,mixed>
	 */
	public static function filter_pre_get_avatar_data( $args, $id_or_email ) {
		if ( self::$filtering ) {
			return $args;
		}
		self::$filtering = true;

		$size          = isset( $args['size'] ) ? absint( $args['size'] ) : 96;
		$force_default = ! empty( $args['force_default'] );
		$identity      = self::resolve_identity( $id_or_email );

		if ( ! $force_default && $identity['user_id'] > 0 ) {
			$custom_url = self::get_user_custom_avatar_url( $identity['user_id'], $size );
			if ( '' !== $custom_url ) {
				$args['url']          = $custom_url;
				$args['found_avatar'] = true;
				self::$filtering      = false;
				return $args;
			}
		}

		$fallback_url = self::get_fallback_avatar_url( $identity );
		if ( '' !== $fallback_url ) {
			$args['url']          = $fallback_url;
			$args['found_avatar'] = true;
		}

		self::$filtering = false;
		return $args;
	}

	/**
	 * Late guard (`pre_get_avatar_data` priority 1000) ensuring users who uploaded a Gawao WebP avatar
	 * always display their new avatar even if a theme registers an older usermeta filter at priority 999,
	 * and ensuring `gravatar.com` is never leaked when `disable_gravatar` is active.
	 *
	 * @param array<string,mixed> $args        Avatar data arguments.
	 * @param mixed               $id_or_email Identifier.
	 * @return array<string,mixed>
	 */
	public static function enforce_custom_avatar_late( $args, $id_or_email ) {
		$size     = isset( $args['size'] ) ? absint( $args['size'] ) : 96;
		$identity = self::resolve_identity( $id_or_email );

		if ( empty( $args['force_default'] ) && $identity['user_id'] > 0 && self::has_gawao_avatar( $identity['user_id'] ) ) {
			$custom_url = self::get_user_custom_avatar_url( $identity['user_id'], $size );
			if ( '' !== $custom_url ) {
				$args['url']          = $custom_url;
				$args['found_avatar'] = true;
				return $args;
			}
		}

		$settings = self::get_settings();
		if ( '1' === (string) $settings['disable_gravatar'] && ! empty( $args['url'] ) && false !== stripos( (string) $args['url'], 'gravatar.com' ) ) {
			$args['url']          = self::get_fallback_avatar_url( $identity );
			$args['found_avatar'] = true;
		}

		return $args;
	}

	/**
	 * Filter `get_avatar_url` (priority 10, 3 args) as a belt-and-suspenders guard so no `gravatar.com` URL
	 * ever slips out when Zero-CDN privacy mode is enabled.
	 *
	 * @param string              $url         Computed avatar URL.
	 * @param mixed               $id_or_email Identifier.
	 * @param array<string,mixed> $args        Arguments.
	 * @return string
	 */
	public static function filter_get_avatar_url( $url, $id_or_email, $args ) {
		$settings = self::get_settings();
		if ( '1' === (string) $settings['disable_gravatar'] && ( '' === (string) $url || false !== stripos( (string) $url, 'gravatar.com' ) ) ) {
			$identity = self::resolve_identity( $id_or_email );
			$size     = isset( $args['size'] ) ? absint( $args['size'] ) : 96;
			if ( empty( $args['force_default'] ) && $identity['user_id'] > 0 ) {
				$custom = self::get_user_custom_avatar_url( $identity['user_id'], $size );
				if ( '' !== $custom ) {
					return $custom;
				}
			}
			$fallback = self::get_fallback_avatar_url( $identity );
			if ( '' !== $fallback ) {
				return $fallback;
			}
		}
		return $url;
	}

	/**
	 * Remove duplicate `srcset="data:image/svg+xml;base64,... 2x"` when `src` is already an infinite-resolution inline SVG.
	 *
	 * @param string              $avatar      HTML `<img>` tag.
	 * @param mixed               $id_or_email Identifier.
	 * @param int                 $size        Size in px.
	 * @param string              $default_val Default avatar key/URL.
	 * @param string              $alt         Alt text.
	 * @param array<string,mixed> $args        Avatar args.
	 * @return string
	 */
	public static function optimize_svg_avatar_markup( $avatar, $id_or_email, $size, $default_val, $alt, $args ) {
		if ( is_string( $avatar ) && false !== strpos( $avatar, 'data:image/svg+xml;base64,' ) ) {
			$avatar = preg_replace( '/\s+srcset=([\'"])data:image\/svg\+xml;base64,[^\'"]*\1/i', '', $avatar );
		}
		return $avatar;
	}

	/**
	 * Determine whether the current logged-in user is permitted to upload/remove an avatar for `$target_user_id`.
	 *
	 * @param int $target_user_id Target WP User ID.
	 * @return bool
	 */
	public static function can_user_manage_avatar( $target_user_id ) {
		$target_user_id = absint( $target_user_id );
		if ( $target_user_id <= 0 || ! is_user_logged_in() ) {
			return false;
		}

		$current_id = get_current_user_id();

		// Admins/user-managers editing another user's profile (or their own).
		if ( $current_id !== $target_user_id ) {
			return current_user_can( 'edit_user', $target_user_id );
		}

		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$user = wp_get_current_user();
		if ( ! ( $user instanceof WP_User ) || empty( $user->roles ) ) {
			return false;
		}

		$settings = self::get_settings();
		$allowed  = (array) $settings['allowed_roles'];

		foreach ( (array) $user->roles as $role ) {
			if ( in_array( (string) $role, $allowed, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Decode, validate, center-crop (if non-square), and write `512x512` & `128x128` WebP (with PNG fallback)
	 * files into `/wp-content/uploads/gawao-avatars/`, deleting the user's previous avatar files.
	 *
	 * @param int    $user_id      Target WP User ID.
	 * @param string $binary_bytes Raw image bytes (PNG/JPEG/WebP/GIF).
	 * @return array<string,mixed>|WP_Error Saved `gawao_avatar_data` array on success.
	 */
	public static function process_and_store_avatar_bytes( $user_id, $binary_bytes ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 || ! get_user_by( 'id', $user_id ) ) {
			return new WP_Error( 'invalid_user', 'Invalid user ID.' );
		}

		if ( ! is_string( $binary_bytes ) || '' === $binary_bytes ) {
			return new WP_Error( 'empty_image', Gawao_Avatar_I18n::t( 'err_not_image' ) );
		}

		$storage = self::ensure_avatar_dir();
		if ( is_wp_error( $storage ) ) {
			return $storage;
		}

		$dir   = $storage['dir'];
		$url   = $storage['url'];
		$token = strtolower( wp_generate_password( 8, false, false ) );

		$saved_files = null;

		// Primary path: fast, memory-clean GD resampling + WebP/PNG output.
		if ( function_exists( 'imagecreatefromstring' ) ) {
			$img_info = @getimagesizefromstring( $binary_bytes ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! is_array( $img_info ) || empty( $img_info[0] ) || empty( $img_info[1] ) ) {
				return new WP_Error( 'bad_image', Gawao_Avatar_I18n::t( 'err_load_failed' ) );
			}

			$allowed_types = array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF );
			if ( defined( 'IMAGETYPE_WEBP' ) ) {
				$allowed_types[] = IMAGETYPE_WEBP;
			}
			if ( empty( $img_info[2] ) || ! in_array( (int) $img_info[2], $allowed_types, true ) ) {
				return new WP_Error( 'unsupported_mime', Gawao_Avatar_I18n::t( 'err_not_image' ) );
			}

			if ( $img_info[0] > 10000 || $img_info[1] > 10000 ) {
				return new WP_Error( 'dimensions_too_large', Gawao_Avatar_I18n::t( 'err_too_large' ) );
			}

			$src = @imagecreatefromstring( $binary_bytes ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! $src ) {
				return new WP_Error( 'gd_decode_failed', Gawao_Avatar_I18n::t( 'err_load_failed' ) );
			}

			$src_w = imagesx( $src );
			$src_h = imagesy( $src );
			$side  = min( $src_w, $src_h );
			$src_x = (int) floor( ( $src_w - $side ) / 2 );
			$src_y = (int) floor( ( $src_h - $side ) / 2 );

			$use_webp = function_exists( 'imagewebp' );
			$ext      = $use_webp ? 'webp' : 'png';

			$name_512 = sprintf( 'avatar-%d-%s-512.%s', $user_id, $token, $ext );
			$name_128 = sprintf( 'avatar-%d-%s-128.%s', $user_id, $token, $ext );
			$path_512 = $dir . '/' . $name_512;
			$path_128 = $dir . '/' . $name_128;

			$ok_512 = self::gd_write_square( $src, $src_x, $src_y, $side, 512, $path_512, $use_webp, 86 );
			$ok_128 = self::gd_write_square( $src, $src_x, $src_y, $side, 128, $path_128, $use_webp, 84 );

			// Fallback to PNG if GD was compiled without functional WebP encoding.
			if ( $use_webp && ( ! $ok_512 || ! $ok_128 ) ) {
				@unlink( $path_512 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				@unlink( $path_128 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$ext      = 'png';
				$name_512 = sprintf( 'avatar-%d-%s-512.png', $user_id, $token );
				$name_128 = sprintf( 'avatar-%d-%s-128.png', $user_id, $token );
				$path_512 = $dir . '/' . $name_512;
				$path_128 = $dir . '/' . $name_128;
				$ok_512   = self::gd_write_square( $src, $src_x, $src_y, $side, 512, $path_512, false, 86 );
				$ok_128   = self::gd_write_square( $src, $src_x, $src_y, $side, 128, $path_128, false, 84 );
			}

			if ( is_resource( $src ) ) {
				imagedestroy( $src );
			}
			unset( $src );

			if ( $ok_512 && $ok_128 && file_exists( $path_512 ) && file_exists( $path_128 ) ) {
				$saved_files = array(
					'url_512'  => $url . '/' . $name_512,
					'url_128'  => $url . '/' . $name_128,
					'file_512' => $path_512,
					'file_128' => $path_128,
					'updated'  => time(),
				);
			}
		}

		// Secondary fallback: `wp_get_image_editor()` (Imagick) if GD is unavailable.
		if ( null === $saved_files ) {
			$tmp = wp_tempnam( 'gawao-avatar-' );
			if ( ! $tmp || false === @file_put_contents( $tmp, $binary_bytes ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				return new WP_Error( 'tmp_write_failed', Gawao_Avatar_I18n::t( 'err_save_failed' ) );
			}

			$use_webp = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
			$mime     = $use_webp ? 'image/webp' : 'image/png';
			$ext      = $use_webp ? 'webp' : 'png';

			$name_512 = sprintf( 'avatar-%d-%s-512.%s', $user_id, $token, $ext );
			$name_128 = sprintf( 'avatar-%d-%s-128.%s', $user_id, $token, $ext );
			$path_512 = $dir . '/' . $name_512;
			$path_128 = $dir . '/' . $name_128;

			$ed512 = wp_get_image_editor( $tmp );
			$ed128 = wp_get_image_editor( $tmp );

			if ( is_wp_error( $ed512 ) || is_wp_error( $ed128 ) ) {
				@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				return new WP_Error( 'editor_failed', Gawao_Avatar_I18n::t( 'err_load_failed' ) );
			}

			$ed512->set_quality( 86 );
			$ed512->resize( 512, 512, true );
			$r512 = $ed512->save( $path_512, $mime );

			$ed128->set_quality( 84 );
			$ed128->resize( 128, 128, true );
			$r128 = $ed128->save( $path_128, $mime );

			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

			if ( is_wp_error( $r512 ) || is_wp_error( $r128 ) || empty( $r512['path'] ) || empty( $r128['path'] ) ) {
				return new WP_Error( 'save_failed', Gawao_Avatar_I18n::t( 'err_save_failed' ) );
			}

			$saved_files = array(
				'url_512'  => $url . '/' . basename( $r512['path'] ),
				'url_128'  => $url . '/' . basename( $r128['path'] ),
				'file_512' => $r512['path'],
				'file_128' => $r128['path'],
				'updated'  => time(),
			);
		}

		// Delete previous avatar files for this user BEFORE replacing meta so zero orphan files accumulate.
		self::unlink_existing_user_files( $user_id );

		update_user_meta( $user_id, self::META_KEY, $saved_files );

		return $saved_files;
	}

	/**
	 * Resample a square region onto a target `$dest_size x $dest_size` canvas and encode as WebP or PNG.
	 *
	 * @param resource|\GdImage $src       Source GD image.
	 * @param int               $src_x     Crop X offset.
	 * @param int               $src_y     Crop Y offset.
	 * @param int               $src_side  Crop square width/height.
	 * @param int               $dest_size Output width/height (512 or 128).
	 * @param string            $dest_path Absolute destination file path.
	 * @param bool              $as_webp   True for WebP, false for PNG.
	 * @param int               $quality   WebP quality (0-100).
	 * @return bool
	 */
	private static function gd_write_square( $src, $src_x, $src_y, $src_side, $dest_size, $dest_path, $as_webp, $quality ) {
		$dst = imagecreatetruecolor( $dest_size, $dest_size );
		if ( ! $dst ) {
			return false;
		}

		if ( function_exists( 'imagepalettetotruecolor' ) ) {
			@imagepalettetotruecolor( $dst ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		imagealphablending( $dst, false );
		imagesavealpha( $dst, true );
		$transparent = imagecolorallocatealpha( $dst, 255, 255, 255, 127 );
		imagefilledrectangle( $dst, 0, 0, $dest_size, $dest_size, $transparent );

		$copied = imagecopyresampled( $dst, $src, 0, 0, $src_x, $src_y, $dest_size, $dest_size, $src_side, $src_side );
		if ( ! $copied ) {
			if ( is_resource( $dst ) ) {
				imagedestroy( $dst );
			}
			return false;
		}

		if ( $as_webp && function_exists( 'imagewebp' ) ) {
			$ok = @imagewebp( $dst, $dest_path, $quality ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} else {
			$ok = @imagepng( $dst, $dest_path, 6 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		if ( is_resource( $dst ) ) {
			imagedestroy( $dst );
		}
		unset( $dst );
		return (bool) $ok;
	}

	/**
	 * Decode a client-cropped `data:image/(png|webp|jpeg);base64,...` string and store optimized WebP files.
	 *
	 * @param int    $user_id  Target WP User ID.
	 * @param string $data_url Base64 data URL from `<canvas>`.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save_avatar_from_data_url( $user_id, $data_url ) {
		$data_url = trim( (string) $data_url );
		if ( ! preg_match( '#^data:image/(png|webp|jpeg|jpg|gif);base64,([A-Za-z0-9+/=\s]+)$#i', $data_url, $m ) ) {
			return new WP_Error( 'invalid_data_url', Gawao_Avatar_I18n::t( 'err_not_image' ) );
		}

		$binary = base64_decode( str_replace( array( ' ', "\r", "\n" ), '', $m[2] ), true );
		if ( false === $binary || '' === $binary ) {
			return new WP_Error( 'base64_decode_failed', Gawao_Avatar_I18n::t( 'err_load_failed' ) );
		}

		$settings  = self::get_settings();
		$max_bytes = max( absint( $settings['max_size_kb'] ) * 1024, 4 * 1024 * 1024 );
		if ( strlen( $binary ) > $max_bytes ) {
			return new WP_Error(
				'file_too_large',
				sprintf( Gawao_Avatar_I18n::t( 'err_too_large' ), number_format_i18n( $settings['max_size_kb'] ) )
			);
		}

		return self::process_and_store_avatar_bytes( $user_id, $binary );
	}

	/**
	 * Safely unlink a user's physical avatar files inside `/uploads/gawao-avatars/`.
	 *
	 * @param int $user_id WP User ID.
	 */
	public static function unlink_existing_user_files( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return;
		}

		$meta = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_array( $meta ) ) {
			return;
		}

		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return;
		}
		$allowed_dir = wp_normalize_path( trailingslashit( $uploads['basedir'] ) . self::UPLOAD_SUBDIR );

		foreach ( array( 'file_512', 'file_128' ) as $key ) {
			if ( empty( $meta[ $key ] ) ) {
				continue;
			}
			$candidate = (string) $meta[ $key ];
			// Support both absolute path and bare filename safely.
			if ( false === strpos( $candidate, '/' ) && false === strpos( $candidate, '\\' ) ) {
				$candidate = $allowed_dir . '/' . basename( $candidate );
			} else {
				$candidate = $allowed_dir . '/' . basename( $candidate );
			}
			$normalized = wp_normalize_path( $candidate );
			if ( 0 === strpos( $normalized, $allowed_dir . '/' ) && is_file( $normalized ) ) {
				@unlink( $normalized ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
	}

	/**
	 * Delete user's custom avatar files and `gawao_avatar_data` usermeta.
	 *
	 * @param int $user_id WP User ID.
	 */
	public static function delete_user_avatar( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return;
		}
		self::unlink_existing_user_files( $user_id );
		delete_user_meta( $user_id, self::META_KEY );
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_avatar_save`.
	 */
	public static function ajax_save_avatar() {
		check_ajax_referer( 'gawao_avatar_action', 'nonce' );

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : get_current_user_id();
		if ( ! self::can_user_manage_avatar( $user_id ) ) {
			wp_send_json_error( array( 'message' => Gawao_Avatar_I18n::t( 'role_not_allowed' ) ), 403 );
		}

		$data_url = isset( $_POST['avatar_data'] ) ? wp_unslash( $_POST['avatar_data'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$saved    = self::save_avatar_from_data_url( $user_id, (string) $data_url );

		if ( is_wp_error( $saved ) ) {
			wp_send_json_error( array( 'message' => $saved->get_error_message() ) );
		}

		$ver = ! empty( $saved['updated'] ) ? absint( $saved['updated'] ) : time();
		wp_send_json_success(
			array(
				'message'    => Gawao_Avatar_I18n::t( 'saved_ok' ),
				'avatar_url' => $saved['url_512'] . '?v=' . $ver,
				'thumb_url'  => $saved['url_128'] . '?v=' . $ver,
				'has_custom' => true,
				'badge_text' => Gawao_Avatar_I18n::t( 'badge_custom_webp' ),
			)
		);
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_avatar_remove`.
	 */
	public static function ajax_remove_avatar() {
		check_ajax_referer( 'gawao_avatar_action', 'nonce' );

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : get_current_user_id();
		if ( ! self::can_user_manage_avatar( $user_id ) ) {
			wp_send_json_error( array( 'message' => Gawao_Avatar_I18n::t( 'role_not_allowed' ) ), 403 );
		}

		self::delete_user_avatar( $user_id );

		$preview_url = get_avatar_url( $user_id, array( 'size' => 128 ) );
		$still_has   = '' !== self::get_user_custom_avatar_url( $user_id, 128 );

		wp_send_json_success(
			array(
				'message'    => Gawao_Avatar_I18n::t( 'removed_ok' ),
				'avatar_url' => $preview_url,
				'has_custom' => $still_has,
				'badge_text' => $still_has ? Gawao_Avatar_I18n::t( 'badge_custom_webp' ) : Gawao_Avatar_I18n::t( 'badge_fallback_svg' ),
			)
		);
	}

	/**
	 * Register cropper CSS & JS on the frontend (enqueued ONLY when upload widget renders).
	 */
	public static function register_frontend_assets() {
		wp_register_style(
			'gawao-avatar-cropper',
			GAWAO_AVATAR_URL . 'assets/avatar-cropper.css',
			array(),
			GAWAO_AVATAR_VERSION
		);

		wp_register_script(
			'gawao-avatar-cropper',
			GAWAO_AVATAR_URL . 'assets/avatar-cropper.js',
			array(),
			GAWAO_AVATAR_VERSION,
			true
		);
	}

	/**
	 * Enqueue and localize cropper assets (shared between wp-admin profile screen and frontend shortcode).
	 */
	public static function enqueue_cropper_assets() {
		if ( ! wp_style_is( 'gawao-avatar-cropper', 'registered' ) ) {
			self::register_frontend_assets();
		}

		wp_enqueue_style( 'gawao-avatar-cropper' );
		wp_enqueue_script( 'gawao-avatar-cropper' );

		static $localized = false;
		if ( ! $localized ) {
			$localized = true;
			$settings  = self::get_settings();
			$lang      = Gawao_Avatar_I18n::get_lang( ! is_admin() );

			wp_localize_script(
				'gawao-avatar-cropper',
				'GawaoAvatarConfig',
				array(
					'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'gawao_avatar_action' ),
					'maxSizeKb' => absint( $settings['max_size_kb'] ),
					'i18n'      => Gawao_Avatar_I18n::get_js_strings( $lang ),
				)
			);
		}
	}

	/**
	 * Render the interactive Avatar Uploader + Cropper widget HTML (for wp-admin profile or frontend shortcode).
	 *
	 * @param int    $user_id Target WP User ID.
	 * @param string $context `'admin'` or `'frontend'`.
	 * @return string HTML markup.
	 */
	public static function render_uploader_widget( $user_id, $context = 'frontend' ) {
		$user_id = absint( $user_id );
		$user    = get_user_by( 'id', $user_id );
		if ( ! ( $user instanceof WP_User ) ) {
			return '';
		}

		self::enqueue_cropper_assets();

		$lang       = Gawao_Avatar_I18n::get_lang( 'frontend' === $context );
		$has_gawao  = self::has_gawao_avatar( $user_id );
		$avatar_url = get_avatar_url( $user_id, array( 'size' => 256 ) );
		$settings   = self::get_settings();

		ob_start();
		?>
		<div class="gawao-av-widget <?php echo 'admin' === $context ? 'is-admin' : 'is-frontend'; ?>"
			data-gawao-avatar-uploader="1"
			data-user-id="<?php echo esc_attr( (string) $user_id ); ?>"
			data-context="<?php echo esc_attr( $context ); ?>">

			<div class="gawao-av-card">
				<div class="gawao-av-preview-wrap">
					<img src="<?php echo esc_url( $avatar_url ); ?>"
						alt="<?php echo esc_attr( $user->display_name ); ?>"
						class="gawao-av-preview-img"
						width="96"
						height="96"
						data-av-preview />
				</div>

				<div class="gawao-av-body">
					<div class="gawao-av-meta-top">
						<strong class="gawao-av-user-name"><?php echo esc_html( $user->display_name ); ?></strong>
						<span class="gawao-av-status-pill <?php echo $has_gawao ? 'is-custom' : 'is-fallback'; ?>" data-av-badge>
							<?php echo esc_html( Gawao_Avatar_I18n::t( $has_gawao ? 'badge_custom_webp' : 'badge_fallback_svg', $lang ) ); ?>
						</span>
					</div>

					<p class="gawao-av-help">
						<?php
						echo esc_html(
							Gawao_Avatar_I18n::t( 'uploader_help', $lang )
							. ' (Max ' . number_format_i18n( absint( $settings['max_size_kb'] ) ) . ' KB)'
						);
						?>
					</p>

					<div class="gawao-av-actions">
						<label class="gawao-av-btn gawao-av-btn-primary">
							<svg class="gawao-av-ico" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
							<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_choose', $lang ) ); ?></span>
							<input type="file"
								class="gawao-av-file-input"
								accept="image/jpeg,image/png,image/webp,image/gif"
								data-av-file />
						</label>

						<button type="button"
							class="gawao-av-btn gawao-av-btn-danger"
							data-av-remove
							<?php echo $has_gawao ? '' : 'style="display:none;"'; ?>>
							<svg class="gawao-av-ico" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
							<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_remove', $lang ) ); ?></span>
						</button>
					</div>

					<div class="gawao-av-notice" data-av-notice role="status" aria-live="polite"></div>
				</div>
			</div>

			<?php if ( 'admin' === $context ) : ?>
				<input type="hidden" name="gawao_avatar_cropped_data" value="" data-av-hidden-input />
				<input type="hidden" name="gawao_avatar_remove_flag" value="0" data-av-remove-flag />
				<?php wp_nonce_field( 'gawao_avatar_profile_save', 'gawao_avatar_profile_nonce' ); ?>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Register `[gawao_avatar]`, `[gawao_avatar_upload]`, and optional legacy `[avatar]` & `[avatar_upload]` shortcodes.
	 */
	public static function register_shortcodes() {
		add_shortcode( 'gawao_avatar', array( __CLASS__, 'shortcode_display_avatar' ) );
		add_shortcode( 'gawao_avatar_upload', array( __CLASS__, 'shortcode_upload_avatar' ) );

		$settings = self::get_settings();
		if ( '1' === (string) $settings['enable_legacy_shortcodes'] ) {
			if ( ! shortcode_exists( 'avatar' ) ) {
				add_shortcode( 'avatar', array( __CLASS__, 'shortcode_display_avatar' ) );
			}
			if ( ! shortcode_exists( 'avatar_upload' ) ) {
				add_shortcode( 'avatar_upload', array( __CLASS__, 'shortcode_upload_avatar' ) );
			}
		}
	}

	/**
	 * Shortcode `[gawao_avatar]` (and legacy `[avatar]`): render any user's avatar with size, shape, alignment, link, and caption.
	 *
	 * @param array<string,mixed>|string $atts    Shortcode attributes.
	 * @param string|null                $content Optional inner caption text.
	 * @return string
	 */
	public static function shortcode_display_avatar( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'user'   => '',
				'size'   => '96',
				'shape'  => 'circle', // 'circle' | 'rounded' | 'square'
				'align'  => '',       // '' | 'left' | 'right' | 'center'
				'link'   => '',       // '' | 'file' | 'author' | custom URL
				'target' => '',
				'alt'    => '',
				'class'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_avatar'
		);

		$target_user = null;
		$user_arg    = trim( (string) $atts['user'] );

		if ( '' !== $user_arg ) {
			if ( 'current' === strtolower( $user_arg ) ) {
				if ( is_user_logged_in() ) {
					$target_user = wp_get_current_user();
				}
			} elseif ( is_numeric( $user_arg ) ) {
				$target_user = get_user_by( 'id', absint( $user_arg ) );
			} else {
				$target_user = get_user_by( 'login', $user_arg );
				if ( ! $target_user ) {
					$target_user = get_user_by( 'slug', $user_arg );
				}
				if ( ! $target_user && false !== strpos( $user_arg, '@' ) ) {
					$target_user = get_user_by( 'email', $user_arg );
				}
			}
		} else {
			if ( is_author() ) {
				$queried = get_queried_object();
				if ( $queried instanceof WP_User ) {
					$target_user = $queried;
				}
			}
			if ( ! $target_user ) {
				$author_id = (int) get_the_author_meta( 'ID' );
				if ( $author_id > 0 ) {
					$target_user = get_user_by( 'id', $author_id );
				}
			}
		}

		$size_map = array(
			'thumbnail' => (int) get_option( 'thumbnail_size_w', 150 ),
			'medium'    => (int) get_option( 'medium_size_w', 300 ),
			'large'     => (int) get_option( 'large_size_w', 512 ),
			'original'  => 512,
		);
		$raw_size = strtolower( trim( (string) $atts['size'] ) );
		$px_size  = isset( $size_map[ $raw_size ] ) ? max( 24, $size_map[ $raw_size ] ) : max( 16, min( 512, absint( $raw_size ) ) );
		if ( $px_size <= 0 ) {
			$px_size = 96;
		}

		$id_or_email = ( $target_user instanceof WP_User ) ? $target_user->ID : ( '' !== $user_arg ? $user_arg : 0 );
		$alt_text    = '' !== trim( (string) $atts['alt'] )
			? (string) $atts['alt']
			: ( $target_user instanceof WP_User ? $target_user->display_name : '' );

		$classes = array( 'gawao-sc-avatar' );
		$shape   = strtolower( trim( (string) $atts['shape'] ) );
		if ( 'square' === $shape ) {
			$border_radius = '0';
		} elseif ( 'rounded' === $shape ) {
			$border_radius = '14px';
		} else {
			$border_radius = '50%';
		}

		$align = strtolower( trim( (string) $atts['align'] ) );
		if ( in_array( $align, array( 'left', 'right', 'center', 'none' ), true ) ) {
			$classes[] = 'align' . $align;
		}
		if ( '' !== trim( (string) $atts['class'] ) ) {
			$classes[] = sanitize_html_class( $atts['class'] );
		}

		$img_html = get_avatar(
			$id_or_email,
			$px_size,
			'',
			$alt_text,
			array(
				'class'      => implode( ' ', $classes ),
				'extra_attr' => sprintf( 'style="border-radius:%s;object-fit:cover;"', esc_attr( $border_radius ) ),
			)
		);

		if ( ! $img_html ) {
			return '';
		}

		$link_raw = trim( (string) $atts['link'] );
		$href     = '';
		if ( 'file' === $link_raw || 'attachment' === $link_raw ) {
			$href = get_avatar_url( $id_or_email, array( 'size' => 512 ) );
		} elseif ( 'author' === $link_raw && ( $target_user instanceof WP_User ) ) {
			$href = get_author_posts_url( $target_user->ID );
		} elseif ( '' !== $link_raw ) {
			$href = $link_raw;
		}

		if ( '' !== $href ) {
			$target_attr = '' !== trim( (string) $atts['target'] ) ? sprintf( ' target="%s" rel="noopener"', esc_attr( $atts['target'] ) ) : '';
			$img_html    = sprintf( '<a href="%s" class="gawao-sc-avatar-link"%s>%s</a>', esc_url( $href ), $target_attr, $img_html );
		}

		if ( null !== $content && '' !== trim( $content ) ) {
			$img_html = sprintf(
				'<figure class="wp-caption gawao-sc-avatar-figure %s" style="max-width:%dpx;">%s<figcaption class="wp-caption-text">%s</figcaption></figure>',
				in_array( $align, array( 'left', 'right', 'center' ), true ) ? 'align' . esc_attr( $align ) : '',
				$px_size + 12,
				$img_html,
				wp_kses_post( do_shortcode( $content ) )
			);
		}

		return $img_html;
	}

	/**
	 * Shortcode `[gawao_avatar_upload]` (and legacy `[avatar_upload]`): frontend interactive avatar cropper & uploader.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_upload_avatar( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'user' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_avatar_upload'
		);

		$lang = Gawao_Avatar_I18n::get_lang( true );

		if ( ! is_user_logged_in() ) {
			self::enqueue_cropper_assets();
			return sprintf(
				'<div class="gawao-av-guest-box">%s</div>',
				esc_html( Gawao_Avatar_I18n::t( 'login_required', $lang ) )
			);
		}

		$target_id = get_current_user_id();
		if ( ! empty( $atts['user'] ) && is_numeric( $atts['user'] ) && current_user_can( 'edit_user', absint( $atts['user'] ) ) ) {
			$target_id = absint( $atts['user'] );
		}

		if ( ! self::can_user_manage_avatar( $target_id ) ) {
			self::enqueue_cropper_assets();
			return sprintf(
				'<div class="gawao-av-guest-box is-denied">%s</div>',
				esc_html( Gawao_Avatar_I18n::t( 'role_not_allowed', $lang ) )
			);
		}

		return self::render_uploader_widget( $target_id, 'frontend' );
	}

	/**
	 * Count how many users currently have a native `gawao_avatar_data` WebP/PNG record.
	 *
	 * @return int
	 */
	public static function count_gawao_avatars() {
		global $wpdb;
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value <> ''",
				self::META_KEY
			)
		);
		return absint( $count );
	}

	/**
	 * Scan `$wpdb->usermeta` for legacy One User Avatar / WP User Avatar (`{prefix}user_avatar`)
	 * and Simple Local Avatars (`simple_local_avatar`) entries.
	 *
	 * @return array{total_legacy:int,already_migrated:int,pending:int,items:array<int,array<string,mixed>>}
	 */
	public static function scan_legacy_avatars() {
		global $wpdb;

		$wpua_key = $wpdb->get_blog_prefix() . 'user_avatar';

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT um.user_id, um.meta_key, um.meta_value, u.display_name, u.user_login
				 FROM {$wpdb->usermeta} um
				 INNER JOIN {$wpdb->users} u ON u.ID = um.user_id
				 WHERE um.meta_key IN (%s, %s) AND um.meta_value <> '' AND um.meta_value <> '0'
				 ORDER BY um.user_id ASC",
				$wpua_key,
				'simple_local_avatar'
			)
		);

		$by_user = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$uid = absint( $row->user_id );
				if ( $uid <= 0 ) {
					continue;
				}
				if ( ! isset( $by_user[ $uid ] ) ) {
					$by_user[ $uid ] = array(
						'user_id'      => $uid,
						'display_name' => '' !== trim( (string) $row->display_name ) ? (string) $row->display_name : (string) $row->user_login,
						'sources'      => array(),
						'wpua_id'      => 0,
						'sla_raw'      => null,
					);
				}
				if ( $row->meta_key === $wpua_key ) {
					$att_id = absint( $row->meta_value );
					if ( $att_id > 0 ) {
						$by_user[ $uid ]['wpua_id']   = $att_id;
						$by_user[ $uid ]['sources'][] = 'One User Avatar';
					}
				} elseif ( 'simple_local_avatar' === $row->meta_key ) {
					$val = maybe_unserialize( $row->meta_value );
					if ( ! empty( $val ) ) {
						$by_user[ $uid ]['sla_raw']   = $val;
						$by_user[ $uid ]['sources'][] = 'Simple Local Avatars';
					}
				}
			}
		}

		// Filter out users whose meta value didn't resolve to a real attachment/file.
		$valid_items      = array();
		$already_migrated = 0;
		$pending          = 0;

		foreach ( $by_user as $uid => $entry ) {
			if ( empty( $entry['wpua_id'] ) && empty( $entry['sla_raw'] ) ) {
				continue;
			}
			$has_native            = self::has_gawao_avatar( $uid );
			$entry['is_migrated']  = $has_native;
			$entry['sources']      = array_values( array_unique( $entry['sources'] ) );
			$valid_items[ $uid ]   = $entry;
			if ( $has_native ) {
				$already_migrated++;
			} else {
				$pending++;
			}
		}

		return array(
			'total_legacy'     => count( $valid_items ),
			'already_migrated' => $already_migrated,
			'pending'          => $pending,
			'items'            => $valid_items,
		);
	}

	/**
	 * Locate the local filesystem path for a legacy user avatar attachment/URL.
	 *
	 * @param array<string,mixed> $entry Item from `scan_legacy_avatars()`.
	 * @return string Empty string if source file cannot be read on disk.
	 */
	private static function resolve_legacy_file_path( array $entry ) {
		// 1. One User Avatar / WP User Avatar attachment ID.
		if ( ! empty( $entry['wpua_id'] ) ) {
			$file = get_attached_file( absint( $entry['wpua_id'] ) );
			if ( $file && is_readable( $file ) ) {
				return $file;
			}
		}

		// 2. Simple Local Avatars array or media ID.
		if ( ! empty( $entry['sla_raw'] ) ) {
			$sla = $entry['sla_raw'];
			if ( is_numeric( $sla ) ) {
				$file = get_attached_file( absint( $sla ) );
				if ( $file && is_readable( $file ) ) {
					return $file;
				}
			} elseif ( is_array( $sla ) ) {
				if ( ! empty( $sla['media_id'] ) ) {
					$file = get_attached_file( absint( $sla['media_id'] ) );
					if ( $file && is_readable( $file ) ) {
						return $file;
					}
				}
				if ( ! empty( $sla['full'] ) ) {
					$uploads = wp_upload_dir();
					if ( empty( $uploads['error'] ) && 0 === strpos( (string) $sla['full'], (string) $uploads['baseurl'] ) ) {
						$rel       = ltrim( substr( (string) $sla['full'], strlen( (string) $uploads['baseurl'] ) ), '/\\' );
						$candidate = wp_normalize_path( trailingslashit( $uploads['basedir'] ) . $rel );
						$basedir   = wp_normalize_path( trailingslashit( $uploads['basedir'] ) );
						if ( 0 === strpos( $candidate, $basedir ) && is_readable( $candidate ) ) {
							return $candidate;
						}
					}
				}
			}
		}

		return '';
	}

	/**
	 * Batch-import & convert legacy avatars to WebP (`512x512` & `128x128`).
	 *
	 * @param bool $force Re-convert even users who already have `gawao_avatar_data`.
	 * @param int  $limit Max users to convert in a single request (prevents timeouts).
	 * @return array{converted:int,skipped:int,failed:int,remaining:int}
	 */
	public static function migrate_legacy_avatars( $force = false, $limit = 50 ) {
		$scan      = self::scan_legacy_avatars();
		$converted = 0;
		$skipped   = 0;
		$failed    = 0;
		$processed = 0;
		$remaining = 0;

		foreach ( $scan['items'] as $uid => $entry ) {
			if ( ! $force && ! empty( $entry['is_migrated'] ) ) {
				$skipped++;
				continue;
			}

			if ( $processed >= $limit ) {
				$remaining++;
				continue;
			}

			$processed++;
			$path = self::resolve_legacy_file_path( $entry );
			if ( '' === $path ) {
				$failed++;
				continue;
			}

			$bytes = @file_get_contents( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( false === $bytes || '' === $bytes ) {
				$failed++;
				continue;
			}

			$res = self::process_and_store_avatar_bytes( $uid, $bytes );
			if ( is_wp_error( $res ) ) {
				$failed++;
			} else {
				$converted++;
			}
		}

		return array(
			'converted' => $converted,
			'skipped'   => $skipped,
			'failed'    => $failed,
			'remaining' => $remaining,
		);
	}
}
