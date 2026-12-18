<?php
/**
 * Gawao Code Snippets & Safe Header/Footer — 1-Click Migration & JSON Backup Import/Export
 *
 * Detects & imports without duplicates from:
 * 1. Code Snippets (`{$wpdb->prefix}snippets` table)
 * 2. WPCode / Insert Headers and Footers (`wpcode` CPT + `ihaf_insert_*` / `wpcode_headers_footers` options)
 * Plus portable JSON Backup Export & JSON Import.
 *
 * @package Gawao_Code_Snippets
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Snippets_Migrator {

	/**
	 * Detect available legacy plugin data in the current WordPress database.
	 *
	 * @return array{
	 *   code_snippets: array{detected:bool,count:int,plugin_active:bool},
	 *   wpcode: array{detected:bool,count:int,has_hf:bool,plugin_active:bool}
	 * }
	 */
	public static function detect_sources() {
		global $wpdb;

		if ( ! function_exists( 'is_plugin_active' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		// 1. Code Snippets (`{$wpdb->prefix}snippets`).
		$cs_table = $wpdb->prefix . 'snippets';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$cs_found = $wpdb->get_var(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$wpdb->esc_like( $cs_table )
			)
		);

		$cs_count = 0;
		if ( $cs_found === $cs_table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$cs_count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$cs_table} WHERE id >= %d",
					1
				)
			);
		}

		$cs_active = function_exists( 'is_plugin_active' ) && (
			is_plugin_active( 'code-snippets/code-snippets.php' ) ||
			is_plugin_active( 'code-snippets-pro/code-snippets.php' )
		);

		// 2. WPCode / Insert Headers and Footers (`wpcode` CPT + `ihaf_insert_*` options).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpcode_posts = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish', 'draft', 'private')",
				'wpcode'
			)
		);

		$ihaf_head   = trim( (string) get_option( 'ihaf_insert_header', '' ) );
		$ihaf_body   = trim( (string) get_option( 'ihaf_insert_body', '' ) );
		$ihaf_footer = trim( (string) get_option( 'ihaf_insert_footer', '' ) );
		$wpcode_hf   = get_option( 'wpcode_headers_footers', array() );

		$has_hf = ( '' !== $ihaf_head || '' !== $ihaf_body || '' !== $ihaf_footer );
		if ( ! $has_hf && is_array( $wpcode_hf ) ) {
			$has_hf = ! empty( $wpcode_hf['header'] ) || ! empty( $wpcode_hf['body'] ) || ! empty( $wpcode_hf['footer'] );
		}

		$wpcode_total  = $wpcode_posts + ( $has_hf ? 1 : 0 );
		$wpcode_active = function_exists( 'is_plugin_active' ) && (
			is_plugin_active( 'insert-headers-and-footers/ihaf.php' ) ||
			is_plugin_active( 'wpcode-premium/wpcode.php' )
		);

		return array(
			'code_snippets' => array(
				'detected'      => $cs_count > 0,
				'count'         => $cs_count,
				'plugin_active' => $cs_active,
			),
			'wpcode'        => array(
				'detected'      => $wpcode_total > 0,
				'count'         => $wpcode_total,
				'has_hf'        => $has_hf,
				'plugin_active' => $wpcode_active,
			),
		);
	}

	/**
	 * Migrate snippets from the Code Snippets plugin (`{$wpdb->prefix}snippets`) without duplicates.
	 *
	 * @return array{imported:int,skipped:int}
	 */
	public static function migrate_from_code_snippets() {
		global $wpdb;

		$sources  = self::detect_sources();
		$cs_info  = $sources['code_snippets'];
		$cs_table = $wpdb->prefix . 'snippets';

		if ( empty( $cs_info['detected'] ) ) {
			return array(
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$cs_table} WHERE id >= %d ORDER BY id ASC",
				1
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array(
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		$imported = 0;
		$skipped  = 0;

		foreach ( $rows as $row ) {
			$title = isset( $row['name'] ) ? sanitize_text_field( trim( (string) $row['name'] ) ) : '';
			$scope = isset( $row['scope'] ) ? strtolower( trim( (string) $row['scope'] ) ) : 'global';
			$code  = isset( $row['code'] ) ? (string) $row['code'] : '';
			$desc  = isset( $row['description'] ) ? wp_strip_all_tags( (string) $row['description'] ) : '';
			$prio  = isset( $row['priority'] ) ? (int) $row['priority'] : 10;
			$act   = ! empty( $row['active'] ) ? 1 : 0;

			list( $code_type, $location ) = self::map_code_snippets_scope( $scope );

			if ( '' === $title ) {
				$title = sprintf( 'Imported Code Snippet #%d', isset( $row['id'] ) ? (int) $row['id'] : ( $imported + 1 ) );
			}

			if ( Gawao_Snippets_DB::snippet_exists_by_title_and_type( $title, $code_type ) ) {
				++$skipped;
				continue;
			}

			$last_error = '';
			// Keep imported PHP snippets inactive if Code Snippets plugin is still active to prevent duplicate function fatals.
			if ( 'php' === $code_type ) {
				if ( $cs_info['plugin_active'] ) {
					$act = 0;
				} elseif ( $act ) {
					$syntax = Gawao_Snippets_Runner::validate_php_syntax( $code );
					if ( ! $syntax['valid'] ) {
						$act        = 0;
						$last_error = $syntax['message'];
					}
				}
			}

			$saved_id = Gawao_Snippets_DB::save_snippet(
				array(
					'title'       => $title,
					'description' => $desc,
					'code_type'   => $code_type,
					'code'        => $code,
					'location'    => $location,
					'priority'    => $prio,
					'is_active'   => $act,
					'last_error'  => $last_error,
				)
			);

			if ( false !== $saved_id ) {
				++$imported;
			}
		}

		return array(
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Map Code Snippets `scope` string to Gawao `(code_type, location)`.
	 *
	 * @param string $scope Legacy scope string.
	 * @return array{0:string,1:string}
	 */
	private static function map_code_snippets_scope( $scope ) {
		switch ( $scope ) {
			case 'admin':
				return array( 'php', 'admin_only' );
			case 'front-end':
				return array( 'php', 'frontend_only' );
			case 'single-use':
				return array( 'php', 'shortcode_only' );
			case 'content':
				return array( 'html', 'shortcode_only' );
			case 'head-content':
				return array( 'html', 'site_head' );
			case 'footer-content':
				return array( 'html', 'site_footer' );
			case 'admin-css':
				return array( 'css', 'admin_only' );
			case 'site-css':
				return array( 'css', 'site_head' );
			case 'site-head-js':
				return array( 'js', 'site_head' );
			case 'site-footer-js':
				return array( 'js', 'site_footer' );
			default:
				return array( 'php', 'everywhere' );
		}
	}

	/**
	 * Migrate snippets & global Header/Body/Footer scripts from WPCode / Insert Headers and Footers.
	 *
	 * @return array{imported:int,skipped:int,hf_merged:bool}
	 */
	public static function migrate_from_wpcode() {
		global $wpdb;

		$sources = self::detect_sources();
		$wp_info = $sources['wpcode'];

		$imported  = 0;
		$skipped   = 0;
		$hf_merged = false;

		// 1. Merge Global Header / Body / Footer options (`ihaf_insert_*` and `wpcode_headers_footers`).
		$current_hf = Gawao_Snippets_DB::get_hf_settings();
		$legacy_h   = trim( (string) get_option( 'ihaf_insert_header', '' ) );
		$legacy_b   = trim( (string) get_option( 'ihaf_insert_body', '' ) );
		$legacy_f   = trim( (string) get_option( 'ihaf_insert_footer', '' ) );

		$wpcode_hf = get_option( 'wpcode_headers_footers', array() );
		if ( is_array( $wpcode_hf ) ) {
			if ( '' === $legacy_h && ! empty( $wpcode_hf['header'] ) ) {
				$legacy_h = trim( (string) $wpcode_hf['header'] );
			}
			if ( '' === $legacy_b && ! empty( $wpcode_hf['body'] ) ) {
				$legacy_b = trim( (string) $wpcode_hf['body'] );
			}
			if ( '' === $legacy_f && ! empty( $wpcode_hf['footer'] ) ) {
				$legacy_f = trim( (string) $wpcode_hf['footer'] );
			}
		}

		$updated_hf = $current_hf;
		if ( '' !== $legacy_h && false === strpos( $updated_hf['header_scripts'], $legacy_h ) ) {
			$updated_hf['header_scripts'] = trim( $updated_hf['header_scripts'] . "\n" . $legacy_h );
			$hf_merged                    = true;
		}
		if ( '' !== $legacy_b && false === strpos( $updated_hf['body_scripts'], $legacy_b ) ) {
			$updated_hf['body_scripts'] = trim( $updated_hf['body_scripts'] . "\n" . $legacy_b );
			$hf_merged                  = true;
		}
		if ( '' !== $legacy_f && false === strpos( $updated_hf['footer_scripts'], $legacy_f ) ) {
			$updated_hf['footer_scripts'] = trim( $updated_hf['footer_scripts'] . "\n" . $legacy_f );
			$hf_merged                    = true;
		}

		if ( $hf_merged ) {
			Gawao_Snippets_DB::save_hf_settings( $updated_hf );
		}

		// 2. Import `wpcode` custom post type snippets.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_content, post_excerpt, post_status FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish', 'draft', 'private') ORDER BY ID ASC",
				'wpcode'
			),
			ARRAY_A
		);

		if ( is_array( $posts ) ) {
			foreach ( $posts as $p ) {
				$pid   = (int) $p['ID'];
				$title = sanitize_text_field( trim( (string) $p['post_title'] ) );
				if ( '' === $title ) {
					$title = sprintf( 'Imported WPCode Snippet #%d', $pid );
				}

				$raw_type = (string) get_post_meta( $pid, '_wpcode_code_type', true );
				if ( '' === $raw_type ) {
					$terms = wp_get_object_terms( $pid, 'wpcode_type', array( 'fields' => 'slugs' ) );
					if ( is_array( $terms ) && ! empty( $terms[0] ) ) {
						$raw_type = (string) $terms[0];
					}
				}
				$code_type = self::map_wpcode_type( $raw_type );

				if ( Gawao_Snippets_DB::snippet_exists_by_title_and_type( $title, $code_type ) ) {
					++$skipped;
					continue;
				}

				$raw_loc = (string) get_post_meta( $pid, '_wpcode_location', true );
				if ( '' === $raw_loc ) {
					$loc_terms = wp_get_object_terms( $pid, 'wpcode_location', array( 'fields' => 'slugs' ) );
					if ( is_array( $loc_terms ) && ! empty( $loc_terms[0] ) ) {
						$raw_loc = (string) $loc_terms[0];
					}
				}
				$auto_insert = get_post_meta( $pid, '_wpcode_auto_insert', true );
				$location    = ( '0' === (string) $auto_insert ) ? 'shortcode_only' : self::map_wpcode_location( $raw_loc, $code_type );

				$prio = get_post_meta( $pid, '_wpcode_priority', true );
				$prio = '' !== (string) $prio ? (int) $prio : 10;

				$note = (string) get_post_meta( $pid, '_wpcode_note', true );
				if ( '' === $note && ! empty( $p['post_excerpt'] ) ) {
					$note = (string) $p['post_excerpt'];
				}

				$is_active  = ( 'publish' === $p['post_status'] ) ? 1 : 0;
				$last_error = '';
				if ( 'php' === $code_type ) {
					if ( $wp_info['plugin_active'] ) {
						$is_active = 0;
					} elseif ( $is_active ) {
						$syntax = Gawao_Snippets_Runner::validate_php_syntax( (string) $p['post_content'] );
						if ( ! $syntax['valid'] ) {
							$is_active  = 0;
							$last_error = $syntax['message'];
						}
					}
				}

				$saved_id = Gawao_Snippets_DB::save_snippet(
					array(
						'title'       => $title,
						'description' => $note,
						'code_type'   => $code_type,
						'code'        => (string) $p['post_content'],
						'location'    => $location,
						'priority'    => $prio,
						'is_active'   => $is_active,
						'last_error'  => $last_error,
					)
				);

				if ( false !== $saved_id ) {
					++$imported;
				}
			}
		}

		return array(
			'imported'  => $imported,
			'skipped'   => $skipped,
			'hf_merged' => $hf_merged,
		);
	}

	/**
	 * Map WPCode type slug to Gawao `code_type`.
	 *
	 * @param string $raw_type WPCode type slug.
	 * @return string
	 */
	private static function map_wpcode_type( $raw_type ) {
		$t = strtolower( trim( $raw_type ) );
		if ( in_array( $t, array( 'js', 'javascript' ), true ) ) {
			return 'js';
		}
		if ( 'css' === $t ) {
			return 'css';
		}
		if ( in_array( $t, array( 'html', 'text', 'universal', 'blocks' ), true ) ) {
			return 'html';
		}
		return 'php';
	}

	/**
	 * Map WPCode location slug to Gawao `location`.
	 *
	 * @param string $raw_loc   WPCode location slug.
	 * @param string $code_type Gawao code type.
	 * @return string
	 */
	private static function map_wpcode_location( $raw_loc, $code_type ) {
		$loc = strtolower( trim( $raw_loc ) );
		switch ( $loc ) {
			case 'everywhere':
				return 'everywhere';
			case 'frontend_only':
			case 'frontend_cl':
				return 'frontend_only';
			case 'admin_only':
				return 'admin_only';
			case 'site_wide_header':
				return 'site_head';
			case 'site_wide_body':
				return 'body_open';
			case 'site_wide_footer':
				return 'site_footer';
			case 'before_post':
			case 'before_content':
				return 'before_content';
			case 'after_post':
			case 'after_content':
				return 'after_content';
			default:
				return 'php' === $code_type ? 'everywhere' : 'site_head';
		}
	}

	/**
	 * Build a portable JSON export payload containing snippets, Header/Footer scripts, and Tweaks.
	 *
	 * @return string Pretty-printed JSON string.
	 */
	public static function export_json() {
		$all      = Gawao_Snippets_DB::get_all_snippets();
		$snippets = array();

		foreach ( $all as $row ) {
			$snippets[] = array(
				'title'       => $row['title'],
				'description' => $row['description'],
				'code_type'   => $row['code_type'],
				'code'        => $row['code'],
				'location'    => $row['location'],
				'conditions'  => $row['conditions'],
				'priority'    => (int) $row['priority'],
				'is_active'   => (int) $row['is_active'],
			);
		}

		$payload = array(
			'plugin'        => 'gawao-code-snippets',
			'schema'        => '1.0',
			'version'       => GAWAO_SNIPPETS_VERSION,
			'exported_at'   => gmdate( 'c' ),
			'snippets'      => $snippets,
			'header_footer' => Gawao_Snippets_DB::get_hf_settings(),
			'tweaks'        => Gawao_Snippets_Tweaks::get_settings(),
		);

		$json = wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		return is_string( $json ) ? $json : '{}';
	}

	/**
	 * Import snippets (and optional Header/Footer & Tweaks) from JSON backup string.
	 * Also accepts standard Code Snippets JSON (`{"snippets": [...]}`) format!
	 *
	 * @param string $json_raw Raw JSON file contents.
	 * @return array{ok:bool,imported:int,skipped:int}
	 */
	public static function import_json( $json_raw ) {
		$decoded = json_decode( trim( (string) $json_raw ), true );
		if ( ! is_array( $decoded ) ) {
			return array(
				'ok'       => false,
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		$items = array();
		if ( isset( $decoded['snippets'] ) && is_array( $decoded['snippets'] ) ) {
			$items = $decoded['snippets'];
		} elseif ( isset( $decoded[0] ) && is_array( $decoded[0] ) ) {
			$items = $decoded;
		} elseif ( ! isset( $decoded['header_footer'] ) && ! isset( $decoded['tweaks'] ) ) {
			return array(
				'ok'       => false,
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		$imported = 0;
		$skipped  = 0;

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			// Support both Gawao JSON (`title`, `code_type`) and Code Snippets JSON (`name`, `scope`).
			$title = '';
			if ( isset( $item['title'] ) ) {
				$title = sanitize_text_field( trim( (string) $item['title'] ) );
			} elseif ( isset( $item['name'] ) ) {
				$title = sanitize_text_field( trim( (string) $item['name'] ) );
			}

			if ( isset( $item['code_type'] ) ) {
				$code_type = Gawao_Snippets_DB::sanitize_code_type( $item['code_type'] );
				$location  = Gawao_Snippets_DB::sanitize_location( isset( $item['location'] ) ? $item['location'] : 'everywhere', $code_type );
			} elseif ( isset( $item['scope'] ) ) {
				list( $code_type, $location ) = self::map_code_snippets_scope( (string) $item['scope'] );
			} else {
				$code_type = 'php';
				$location  = 'everywhere';
			}

			if ( '' === $title ) {
				$title = sprintf( 'Imported %s Snippet', strtoupper( $code_type ) );
			}

			if ( Gawao_Snippets_DB::snippet_exists_by_title_and_type( $title, $code_type ) ) {
				++$skipped;
				continue;
			}

			$code = isset( $item['code'] ) ? (string) $item['code'] : '';
			$desc = isset( $item['description'] ) ? (string) $item['description'] : ( isset( $item['desc'] ) ? (string) $item['desc'] : '' );
			$prio = isset( $item['priority'] ) ? (int) $item['priority'] : 10;
			$act  = ! empty( $item['is_active'] ) || ! empty( $item['active'] ) ? 1 : 0;

			$conditions = isset( $item['conditions'] ) && is_array( $item['conditions'] )
				? $item['conditions']
				: Gawao_Snippets_DB::default_conditions();

			$last_error = '';
			if ( 'php' === $code_type && $act ) {
				$syntax = Gawao_Snippets_Runner::validate_php_syntax( $code );
				if ( ! $syntax['valid'] ) {
					$act        = 0;
					$last_error = $syntax['message'];
				}
			}

			$saved_id = Gawao_Snippets_DB::save_snippet(
				array(
					'title'       => $title,
					'description' => $desc,
					'code_type'   => $code_type,
					'code'        => $code,
					'location'    => $location,
					'conditions'  => $conditions,
					'priority'    => $prio,
					'is_active'   => $act,
					'last_error'  => $last_error,
				)
			);

			if ( false !== $saved_id ) {
				++$imported;
			}
		}

		if ( isset( $decoded['header_footer'] ) && is_array( $decoded['header_footer'] ) ) {
			$cur_hf = Gawao_Snippets_DB::get_hf_settings();
			$in_hf  = $decoded['header_footer'];
			foreach ( array( 'header_scripts', 'body_scripts', 'footer_scripts' ) as $hf_key ) {
				if ( ! empty( $in_hf[ $hf_key ] ) && '' === trim( $cur_hf[ $hf_key ] ) ) {
					$cur_hf[ $hf_key ] = (string) $in_hf[ $hf_key ];
				}
			}
			if ( isset( $in_hf['exclude_admins'] ) ) {
				$cur_hf['exclude_admins'] = '1' === (string) $in_hf['exclude_admins'] ? '1' : '0';
			}
			Gawao_Snippets_DB::save_hf_settings( $cur_hf );
		}

		if ( isset( $decoded['tweaks'] ) && is_array( $decoded['tweaks'] ) ) {
			Gawao_Snippets_Tweaks::save_settings( $decoded['tweaks'] );
		}

		return array(
			'ok'       => true,
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}
}
