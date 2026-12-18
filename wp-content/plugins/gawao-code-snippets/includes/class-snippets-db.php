<?php
/**
 * Gawao Code Snippets & Safe Header/Footer — Database CRUD & Zero-Overhead Cache Repository
 *
 * Manages `{$wpdb->prefix}gawao_snippets` via `dbDelta`, strict `$wpdb->prepare()` queries,
 * and a non-bloated active-snippets cache so runtime overhead is near-zero.
 *
 * @package Gawao_Code_Snippets
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Snippets_DB {

	/**
	 * Database schema version.
	 */
	const DB_VERSION        = '1.0.0';
	const DB_VERSION_OPTION = 'gawao_snippets_db_version';

	/**
	 * Option keys.
	 */
	const ACTIVE_CACHE_OPTION = 'gawao_snippets_active_cache';
	const HF_OPTION_KEY       = 'gawao_snippets_hf_settings';
	const TWEAKS_OPTION_KEY   = 'gawao_snippets_tweaks';
	const UNINSTALL_OPT_KEY   = 'gawao_snippets_clean_uninstall';

	/**
	 * Object cache group & key.
	 */
	const CACHE_GROUP = 'gawao_code_snippets';
	const CACHE_KEY   = 'active_snippets_v1';

	/**
	 * Max serialized payload bytes for storing active cache in autoloaded option (192 KB).
	 * Larger libraries automatically fall back to a single indexed query + WP object cache.
	 */
	const MAX_OPTION_CACHE_BYTES = 196608;

	/**
	 * Allowed code types.
	 *
	 * @var string[]
	 */
	const ALLOWED_TYPES = array( 'php', 'html', 'css', 'js' );

	/**
	 * Allowed execution locations.
	 *
	 * @var string[]
	 */
	const ALLOWED_LOCATIONS = array(
		'everywhere',
		'frontend_only',
		'admin_only',
		'site_head',
		'body_open',
		'site_footer',
		'before_content',
		'after_content',
		'shortcode_only',
	);

	/**
	 * Return full table name (`{$wpdb->prefix}gawao_snippets`).
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'gawao_snippets';
	}

	/**
	 * Strict capability check for managing snippets / header-footer / tweaks.
	 *
	 * Requires `manage_options`, and on Multisite requires `is_super_admin()` or
	 * `unfiltered_html` whenever executable PHP/JS/HTML code is involved.
	 *
	 * @param string $code_type Code type ('php', 'js', 'html', 'css', or 'settings').
	 * @return bool
	 */
	public static function current_user_can_manage( $code_type = 'php' ) {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		if ( is_multisite() && in_array( $code_type, array( 'php', 'js', 'html' ), true ) ) {
			if ( ! is_super_admin() && ! current_user_can( 'unfiltered_html' ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Create or upgrade `{$wpdb->prefix}gawao_snippets` table via `dbDelta`.
	 */
	public static function install_table() {
		global $wpdb;

		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL DEFAULT '',
			description text NOT NULL,
			code_type varchar(20) NOT NULL DEFAULT 'php',
			code longtext NOT NULL,
			location varchar(40) NOT NULL DEFAULT 'everywhere',
			conditions_json text NOT NULL,
			priority int(11) NOT NULL DEFAULT 10,
			is_active tinyint(1) unsigned NOT NULL DEFAULT 0,
			last_error text NOT NULL,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY is_active_priority (is_active, priority),
			KEY code_type (code_type),
			KEY location (location)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, true );
	}

	/**
	 * Ensure table exists if plugin was copied directly into `wp-content/plugins/` without activation hook.
	 */
	public static function maybe_install_table() {
		if ( self::DB_VERSION !== get_option( self::DB_VERSION_OPTION, '' ) ) {
			self::install_table();
		}
	}

	/**
	 * Check whether the custom table currently exists in MySQL.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;
		$table = self::table_name();
		$found = $wpdb->get_var(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$wpdb->esc_like( $table )
			)
		);
		return $found === $table;
	}

	/**
	 * Flush active snippets runtime cache (both object cache and autoloaded option cache).
	 */
	public static function flush_active_cache() {
		wp_cache_delete( self::CACHE_KEY, self::CACHE_GROUP );
		delete_option( self::ACTIVE_CACHE_OPTION );
	}

	/**
	 * Fetch all active snippets (`is_active = 1`), ordered by `priority ASC, id ASC`.
	 *
	 * Uses 2-tier fast cache:
	 * 1. In-memory WP Object Cache (`wp_cache_get`)
	 * 2. Compact autoloaded WP option (`gawao_snippets_active_cache`) for 0 extra SQL queries
	 * 3. Single indexed SQL query fallback if cache is cold or oversized
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_active_snippets() {
		$cached = wp_cache_get( self::CACHE_KEY, self::CACHE_GROUP );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$opt_cache = get_option( self::ACTIVE_CACHE_OPTION, false );
		if ( is_array( $opt_cache ) && isset( $opt_cache['mode'] ) ) {
			if ( 'inline' === $opt_cache['mode'] && isset( $opt_cache['items'] ) && is_array( $opt_cache['items'] ) ) {
				wp_cache_set( self::CACHE_KEY, $opt_cache['items'], self::CACHE_GROUP );
				return $opt_cache['items'];
			}
		}

		if ( '' === get_option( self::DB_VERSION_OPTION, '' ) && ! self::table_exists() ) {
			return array();
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, title, code_type, code, location, conditions_json, priority, is_active FROM {$table} WHERE is_active = %d ORDER BY priority ASC, id ASC",
				1
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = self::normalize_row( $row );
		}

		wp_cache_set( self::CACHE_KEY, $items, self::CACHE_GROUP );

		$serialized_size = strlen( maybe_serialize( $items ) );
		if ( $serialized_size <= self::MAX_OPTION_CACHE_BYTES ) {
			update_option(
				self::ACTIVE_CACHE_OPTION,
				array(
					'mode'  => 'inline',
					'items' => $items,
				),
				true
			);
		} else {
			update_option(
				self::ACTIVE_CACHE_OPTION,
				array(
					'mode' => 'db',
				),
				true
			);
		}

		return $items;
	}

	/**
	 * Fetch all snippets for the Admin UI table.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_all_snippets() {
		self::maybe_install_table();

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id >= %d ORDER BY is_active DESC, priority ASC, id DESC",
				1
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$out = array();
		foreach ( $rows as $row ) {
			$out[] = self::normalize_row( $row );
		}
		return $out;
	}

	/**
	 * Fetch a single snippet by ID.
	 *
	 * @param int $id Snippet ID.
	 * @return array<string,mixed>|null
	 */
	public static function get_snippet( $id ) {
		$id = absint( $id );
		if ( $id <= 0 ) {
			return null;
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d LIMIT 1",
				$id
			),
			ARRAY_A
		);

		return is_array( $row ) ? self::normalize_row( $row ) : null;
	}

	/**
	 * Return snippets that currently have a non-empty `last_error` (auto-paused by Panic Safe-Mode).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_error_snippets() {
		self::maybe_install_table();

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE last_error != %s ORDER BY updated_at DESC, id DESC",
				''
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$out = array();
		foreach ( $rows as $row ) {
			$out[] = self::normalize_row( $row );
		}
		return $out;
	}

	/**
	 * Check whether a snippet with the given title and code_type already exists (duplicate guard).
	 *
	 * @param string $title     Snippet title.
	 * @param string $code_type Code type.
	 * @return bool
	 */
	public static function snippet_exists_by_title_and_type( $title, $code_type ) {
		self::maybe_install_table();

		global $wpdb;
		$table = self::table_name();

		$title     = sanitize_text_field( (string) $title );
		$code_type = self::sanitize_code_type( $code_type );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE title = %s AND code_type = %s LIMIT 1",
				$title,
				$code_type
			)
		);

		return ! empty( $existing_id );
	}

	/**
	 * Insert or update a snippet record.
	 *
	 * @param array<string,mixed> $data Raw or structured snippet fields.
	 * @return int|false Snippet ID on success, false on failure.
	 */
	public static function save_snippet( array $data ) {
		self::maybe_install_table();

		global $wpdb;
		$table = self::table_name();

		$id        = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$code_type = self::sanitize_code_type( isset( $data['code_type'] ) ? $data['code_type'] : 'php' );
		$location  = self::sanitize_location( isset( $data['location'] ) ? $data['location'] : 'everywhere', $code_type );

		$title = isset( $data['title'] ) ? sanitize_text_field( trim( (string) $data['title'] ) ) : '';
		if ( '' === $title ) {
			$title = sprintf( 'Untitled %s Snippet', strtoupper( $code_type ) );
		}

		$description = isset( $data['description'] ) ? sanitize_textarea_field( trim( (string) $data['description'] ) ) : '';
		$code        = isset( $data['code'] ) ? (string) $data['code'] : '';
		if ( 'php' === $code_type ) {
			$code = self::normalize_php_code( $code );
		}

		$conditions = isset( $data['conditions'] ) && is_array( $data['conditions'] )
			? self::sanitize_conditions( $data['conditions'] )
			: ( isset( $data['conditions_json'] ) ? self::decode_conditions( (string) $data['conditions_json'] ) : self::default_conditions() );

		$conditions_json = wp_json_encode( $conditions );
		if ( ! is_string( $conditions_json ) ) {
			$conditions_json = '{}';
		}

		$priority   = isset( $data['priority'] ) ? max( -999, min( 9999, (int) $data['priority'] ) ) : 10;
		$is_active  = ! empty( $data['is_active'] ) ? 1 : 0;
		$last_error = isset( $data['last_error'] ) ? sanitize_textarea_field( (string) $data['last_error'] ) : '';
		$updated_at = current_time( 'mysql' );

		$row_data = array(
			'title'           => $title,
			'description'     => $description,
			'code_type'       => $code_type,
			'code'            => $code,
			'location'        => $location,
			'conditions_json' => $conditions_json,
			'priority'        => $priority,
			'is_active'       => $is_active,
			'last_error'      => $last_error,
			'updated_at'      => $updated_at,
		);

		$formats = array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' );

		if ( $id > 0 && null !== self::get_snippet( $id ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ok = $wpdb->update(
				$table,
				$row_data,
				array( 'id' => $id ),
				$formats,
				array( '%d' )
			);
			self::flush_active_cache();
			return false === $ok ? false : $id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$ok = $wpdb->insert( $table, $row_data, $formats );
		if ( false === $ok ) {
			return false;
		}

		$new_id = (int) $wpdb->insert_id;
		self::flush_active_cache();
		return $new_id;
	}

	/**
	 * Toggle snippet active flag (`0` or `1`).
	 *
	 * @param int  $id          Snippet ID.
	 * @param bool $is_active   New active status.
	 * @param bool $clear_error Clear `last_error` when re-activating.
	 * @return bool
	 */
	public static function set_active( $id, $is_active, $clear_error = true ) {
		$id = absint( $id );
		if ( $id <= 0 ) {
			return false;
		}

		global $wpdb;
		$table      = self::table_name();
		$active_int = $is_active ? 1 : 0;
		$now        = current_time( 'mysql' );

		if ( $clear_error && $active_int ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$res = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET is_active = %d, last_error = %s, updated_at = %s WHERE id = %d",
					$active_int,
					'',
					$now,
					$id
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$res = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET is_active = %d, updated_at = %s WHERE id = %d",
					$active_int,
					$now,
					$id
				)
			);
		}

		self::flush_active_cache();
		return false !== $res;
	}

	/**
	 * Auto-pause a snippet on runtime fatal/throwable error and record `last_error`.
	 * Safe to invoke inside `register_shutdown_function()`.
	 *
	 * @param int    $id            Snippet ID.
	 * @param string $error_message Human-readable error line & message.
	 */
	public static function record_fatal_pause( $id, $error_message ) {
		$id = absint( $id );
		if ( $id <= 0 ) {
			return;
		}

		global $wpdb;
		$table = self::table_name();
		$clean = substr( trim( wp_strip_all_tags( (string) $error_message ) ), 0, 1000 );
		$now   = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET is_active = %d, last_error = %s, updated_at = %s WHERE id = %d",
				0,
				$clean,
				$now,
				$id
			)
		);

		self::flush_active_cache();
	}

	/**
	 * Clear `last_error` for a snippet.
	 *
	 * @param int $id Snippet ID.
	 * @return bool
	 */
	public static function clear_error( $id ) {
		$id = absint( $id );
		if ( $id <= 0 ) {
			return false;
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$res = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET last_error = %s WHERE id = %d",
				'',
				$id
			)
		);

		return false !== $res;
	}

	/**
	 * Delete a snippet by ID.
	 *
	 * @param int $id Snippet ID.
	 * @return bool
	 */
	public static function delete_snippet( $id ) {
		$id = absint( $id );
		if ( $id <= 0 ) {
			return false;
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$res = $wpdb->delete(
			$table,
			array( 'id' => $id ),
			array( '%d' )
		);

		self::flush_active_cache();
		return false !== $res;
	}

	/**
	 * Strip leading `<?php` / `<?` and trailing `?>` from PHP snippet code.
	 *
	 * @param string $code Raw PHP code.
	 * @return string
	 */
	public static function normalize_php_code( $code ) {
		$code = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $code ) );
		$code = preg_replace( '/^\s*<\?(?:php|=)?\s*/i', '', $code );
		$code = preg_replace( '/\s*\?>\s*$/', '', (string) $code );
		return trim( (string) $code );
	}

	/**
	 * Sanitize code_type against whitelist.
	 *
	 * @param string $type Candidate code type.
	 * @return string
	 */
	public static function sanitize_code_type( $type ) {
		$type = strtolower( trim( (string) $type ) );
		if ( 'javascript' === $type ) {
			$type = 'js';
		}
		return in_array( $type, self::ALLOWED_TYPES, true ) ? $type : 'php';
	}

	/**
	 * Sanitize execution location against whitelist.
	 *
	 * @param string $location  Candidate location.
	 * @param string $code_type Code type.
	 * @return string
	 */
	public static function sanitize_location( $location, $code_type = 'php' ) {
		$location = strtolower( trim( (string) $location ) );
		if ( ! in_array( $location, self::ALLOWED_LOCATIONS, true ) ) {
			return 'php' === $code_type ? 'everywhere' : 'site_head';
		}
		return $location;
	}

	/**
	 * Default targeting conditions array.
	 *
	 * @return array<string,mixed>
	 */
	public static function default_conditions() {
		return array(
			'post_types'     => array(),
			'url_pattern'    => '',
			'exclude_admins' => false,
		);
	}

	/**
	 * Sanitize structured targeting conditions.
	 *
	 * @param array<string,mixed> $raw Raw conditions array.
	 * @return array<string,mixed>
	 */
	public static function sanitize_conditions( array $raw ) {
		$post_types = array();
		if ( ! empty( $raw['post_types'] ) && is_array( $raw['post_types'] ) ) {
			foreach ( $raw['post_types'] as $pt ) {
				$clean_pt = sanitize_key( (string) $pt );
				if ( '' !== $clean_pt ) {
					$post_types[] = $clean_pt;
				}
			}
		}

		$url_pattern = isset( $raw['url_pattern'] ) ? sanitize_text_field( trim( (string) $raw['url_pattern'] ) ) : '';
		$exclude     = ! empty( $raw['exclude_admins'] );

		return array(
			'post_types'     => array_values( array_unique( $post_types ) ),
			'url_pattern'    => substr( $url_pattern, 0, 255 ),
			'exclude_admins' => (bool) $exclude,
		);
	}

	/**
	 * Decode JSON conditions string safely into normalized array.
	 *
	 * @param string $json Raw JSON string from database.
	 * @return array<string,mixed>
	 */
	public static function decode_conditions( $json ) {
		if ( '' === trim( (string) $json ) ) {
			return self::default_conditions();
		}
		$decoded = json_decode( (string) $json, true );
		if ( ! is_array( $decoded ) ) {
			return self::default_conditions();
		}
		return self::sanitize_conditions( $decoded );
	}

	/**
	 * Normalize a database row with typed fields and decoded `conditions`.
	 *
	 * @param array<string,mixed> $row Database row.
	 * @return array<string,mixed>
	 */
	private static function normalize_row( array $row ) {
		$row['id']         = isset( $row['id'] ) ? (int) $row['id'] : 0;
		$row['priority']   = isset( $row['priority'] ) ? (int) $row['priority'] : 10;
		$row['is_active']  = ! empty( $row['is_active'] ) ? 1 : 0;
		$row['code_type']  = self::sanitize_code_type( isset( $row['code_type'] ) ? $row['code_type'] : 'php' );
		$row['location']   = self::sanitize_location( isset( $row['location'] ) ? $row['location'] : 'everywhere', $row['code_type'] );
		$row['conditions'] = self::decode_conditions( isset( $row['conditions_json'] ) ? (string) $row['conditions_json'] : '' );
		if ( ! isset( $row['description'] ) ) {
			$row['description'] = '';
		}
		if ( ! isset( $row['last_error'] ) ) {
			$row['last_error'] = '';
		}
		if ( ! isset( $row['updated_at'] ) ) {
			$row['updated_at'] = '';
		}
		return $row;
	}

	/**
	 * Get Global Header / Body / Footer settings.
	 *
	 * @return array<string,string>
	 */
	public static function get_hf_settings() {
		$defaults = array(
			'header_scripts' => '',
			'body_scripts'   => '',
			'footer_scripts' => '',
			'exclude_admins' => '0',
		);
		$saved    = get_option( self::HF_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return array(
			'header_scripts' => isset( $saved['header_scripts'] ) ? (string) $saved['header_scripts'] : '',
			'body_scripts'   => isset( $saved['body_scripts'] ) ? (string) $saved['body_scripts'] : '',
			'footer_scripts' => isset( $saved['footer_scripts'] ) ? (string) $saved['footer_scripts'] : '',
			'exclude_admins' => ! empty( $saved['exclude_admins'] ) && '1' === (string) $saved['exclude_admins'] ? '1' : '0',
		);
	}

	/**
	 * Save Global Header / Body / Footer settings.
	 *
	 * @param array<string,mixed> $raw New settings.
	 */
	public static function save_hf_settings( array $raw ) {
		$clean = array(
			'header_scripts' => isset( $raw['header_scripts'] ) ? trim( (string) $raw['header_scripts'] ) : '',
			'body_scripts'   => isset( $raw['body_scripts'] ) ? trim( (string) $raw['body_scripts'] ) : '',
			'footer_scripts' => isset( $raw['footer_scripts'] ) ? trim( (string) $raw['footer_scripts'] ) : '',
			'exclude_admins' => ! empty( $raw['exclude_admins'] ) && '0' !== (string) $raw['exclude_admins'] ? '1' : '0',
		);
		update_option( self::HF_OPTION_KEY, $clean, true );
	}
}
