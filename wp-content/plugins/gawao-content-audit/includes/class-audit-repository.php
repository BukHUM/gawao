<?php
/**
 * Database repository for Gawao SEO Content Audit.
 *
 * @package Gawao_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Audit_Repository {

	/**
	 * Table name helper.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'gawao_content_audit';
	}

	/**
	 * Return slugs of all temporarily disabled / non-public Polylang languages.
	 * Detects both Gawao's `gawao_pll_inactive_languages` option and Polylang Pro's native `$lang->active === false` flag.
	 *
	 * @return string[]
	 */
	public static function get_inactive_language_slugs() {
		$out = array();
		$raw = get_option( 'gawao_pll_inactive_languages', array() );
		if ( is_array( $raw ) ) {
			foreach ( $raw as $slug ) {
				if ( is_string( $slug ) && '' !== $slug ) {
					$out[] = sanitize_key( $slug );
				}
			}
		}

		if ( function_exists( 'PLL' ) && isset( PLL()->model ) && method_exists( PLL()->model, 'get_languages_list' ) ) {
			$pll_langs = PLL()->model->get_languages_list();
			if ( is_array( $pll_langs ) ) {
				foreach ( $pll_langs as $lang_obj ) {
					if ( is_object( $lang_obj ) && ! empty( $lang_obj->slug ) && isset( $lang_obj->active ) && ! $lang_obj->active ) {
						$out[] = sanitize_key( (string) $lang_obj->slug );
					}
				}
			}
		}

		$default_lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language( 'slug' ) : '';
		if ( '' !== $default_lang ) {
			$out = array_diff( $out, array( $default_lang ) );
		}

		$out = apply_filters( 'gawao_audit_inactive_language_slugs', $out );
		return array_values( array_unique( array_filter( is_array( $out ) ? $out : array() ) ) );
	}

	/**
	 * Return `term_taxonomy_id` list for all disabled Polylang languages.
	 *
	 * @return int[]
	 */
	public static function get_inactive_language_tt_ids() {
		if ( ! taxonomy_exists( 'language' ) ) {
			return array();
		}
		$slugs  = self::get_inactive_language_slugs();
		$tt_ids = array();
		foreach ( $slugs as $slug ) {
			$term = get_term_by( 'slug', $slug, 'language' );
			if ( $term && ! is_wp_error( $term ) && ! empty( $term->term_taxonomy_id ) ) {
				$tt_ids[] = (int) $term->term_taxonomy_id;
			}
		}
		return array_values( array_unique( array_filter( $tt_ids ) ) );
	}

	/**
	 * Build a fast primary-key anti-join SQL snippet excluding posts/pages assigned to disabled Polylang languages.
	 *
	 * @param string $post_alias SQL alias of `wp_posts` (default 'p').
	 * @return string Empty string when no languages are disabled, or ` AND NOT EXISTS (...)`.
	 */
	private static function get_inactive_language_sql_clause( $post_alias = 'p' ) {
		global $wpdb;
		$tt_ids = self::get_inactive_language_tt_ids();
		if ( empty( $tt_ids ) ) {
			return '';
		}
		$in_list = implode( ',', array_map( 'intval', $tt_ids ) );
		return " AND NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr_inact WHERE tr_inact.object_id = {$post_alias}.ID AND tr_inact.term_taxonomy_id IN ({$in_list})) ";
	}

	/**
	 * Check whether a specific post/page belongs to a disabled Polylang language.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_post_in_inactive_language( $post_id ) {
		$inactive = self::get_inactive_language_slugs();
		if ( empty( $inactive ) || ! function_exists( 'pll_get_post_language' ) ) {
			return false;
		}
		$plang = (string) pll_get_post_language( absint( $post_id ), 'slug' );
		return '' !== $plang && in_array( $plang, $inactive, true );
	}

	/**
	 * Create or upgrade the audit table via dbDelta.
	 */
	public static function create_table() {
		global $wpdb;
		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			post_id BIGINT(20) UNSIGNED NOT NULL,
			url TEXT NOT NULL,
			lang VARCHAR(16) NOT NULL DEFAULT '',
			index_verdict VARCHAR(32) NOT NULL DEFAULT 'UNCHECKED',
			coverage_state VARCHAR(191) NOT NULL DEFAULT '',
			indexing_state VARCHAR(100) NOT NULL DEFAULT '',
			last_crawl_time DATETIME NULL DEFAULT NULL,
			google_canonical TEXT NULL,
			clicks_28d INT(11) UNSIGNED NOT NULL DEFAULT 0,
			impressions_28d INT(11) UNSIGNED NOT NULL DEFAULT 0,
			ctr_28d FLOAT NOT NULL DEFAULT 0,
			position_28d FLOAT NOT NULL DEFAULT 0,
			inspected_at DATETIME NULL DEFAULT NULL,
			analytics_at DATETIME NULL DEFAULT NULL,
			index_submitted_at DATETIME NULL DEFAULT NULL,
			index_submit_status VARCHAR(64) NOT NULL DEFAULT '',
			ai_action VARCHAR(32) NOT NULL DEFAULT '',
			ai_priority VARCHAR(16) NOT NULL DEFAULT '',
			ai_recommendation LONGTEXT NULL,
			ai_analyzed_at DATETIME NULL DEFAULT NULL,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (post_id),
			KEY idx_verdict (index_verdict),
			KEY idx_lang (lang),
			KEY idx_clicks (clicks_28d),
			KEY idx_impressions (impressions_28d),
			KEY idx_inspected (inspected_at),
			KEY idx_submitted (index_submitted_at)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		update_option( 'gawao_audit_db_version', GAWAO_AUDIT_VERSION, false );
	}

	/**
	 * Upsert partial audit record for a post.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $data    Associative array of columns to update.
	 */
	public static function upsert( $post_id, array $data ) {
		global $wpdb;
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return false;
		}

		$table = self::table_name();
		$lang  = '';
		if ( function_exists( 'pll_get_post_language' ) ) {
			$lang = (string) pll_get_post_language( $post_id, 'slug' );
		}

		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE post_id = %d", $post_id ) );
		$data['updated_at'] = current_time( 'mysql' );
		if ( ! isset( $data['url'] ) ) {
			$data['url'] = (string) get_permalink( $post_id );
		}
		if ( ! isset( $data['lang'] ) ) {
			$data['lang'] = $lang;
		}

		if ( $exists > 0 ) {
			return false !== $wpdb->update( $table, $data, array( 'post_id' => $post_id ) );
		}

		$defaults = array(
			'post_id'         => $post_id,
			'url'             => '',
			'lang'            => '',
			'index_verdict'   => 'UNCHECKED',
			'coverage_state'  => '',
			'indexing_state'  => '',
			'clicks_28d'      => 0,
			'impressions_28d' => 0,
			'ctr_28d'         => 0,
			'position_28d'    => 0,
			'updated_at'      => current_time( 'mysql' ),
		);
		$row = array_merge( $defaults, $data );
		return false !== $wpdb->insert( $table, $row );
	}

	/**
	 * Get single audit row by post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return object|null
	 */
	public static function get_row( $post_id ) {
		global $wpdb;
		$table = self::table_name();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d", absint( $post_id ) ) );
	}

	/**
	 * Bulk fetch audit rows keyed by post_id (avoids N+1 queries on Posts list table).
	 *
	 * @param int[] $post_ids Post IDs.
	 * @return array<int, object>
	 */
	public static function get_rows_by_ids( array $post_ids ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'absint', $post_ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$table        = self::table_name();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql          = $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id IN ({$placeholders})", $ids );
		$rows         = $wpdb->get_results( $sql );
		$map          = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$map[ (int) $r->post_id ] = $r;
			}
		}
		return $map;
	}

	/**
	 * Compute bucket counts for published posts.
	 *
	 * @param string $lang Optional Polylang slug filter.
	 * @return array<string, int>
	 */
	public static function get_summary_counts( $lang = '', $post_type = '' ) {
		global $wpdb;
		$table       = self::table_name();
		$zombie_days = max( 7, absint( get_option( 'gawao_audit_zombie_days', 30 ) ) );
		$cutoff      = gmdate( 'Y-m-d H:i:s', time() - ( $zombie_days * DAY_IN_SECONDS ) );

		$type_where = "p.post_type IN ('post', 'page')";
		if ( 'post' === $post_type ) {
			$type_where = "p.post_type = 'post'";
		} elseif ( 'page' === $post_type ) {
			$type_where = "p.post_type = 'page'";
		}

		$lang_join  = '';
		$lang_where = '';
		$params     = array();
		if ( '' !== $lang && taxonomy_exists( 'language' ) ) {
			$term = get_term_by( 'slug', $lang, 'language' );
			if ( $term && ! is_wp_error( $term ) ) {
				$lang_join  = " INNER JOIN {$wpdb->term_relationships} tr ON (p.ID = tr.object_id) ";
				$lang_where = ' AND tr.term_taxonomy_id = %d ';
				$params[]   = (int) $term->term_taxonomy_id;
			}
		}

		$inactive_sql = self::get_inactive_language_sql_clause( 'p' );

		$base_sql = "SELECT
			COUNT(p.ID) AS total,
			SUM(CASE WHEN a.index_verdict = 'PASS' THEN 1 ELSE 0 END) AS indexed,
			SUM(CASE WHEN a.index_verdict IN ('NEUTRAL','FAIL') AND COALESCE(a.clicks_28d,0) = 0 AND COALESCE(a.impressions_28d,0) = 0 AND p.post_date_gmt <= %s THEN 1 ELSE 0 END) AS zombie,
			SUM(CASE WHEN a.index_verdict IN ('NEUTRAL','FAIL') THEN 1 ELSE 0 END) AS not_indexed,
			SUM(CASE WHEN a.index_verdict = 'PASS' AND COALESCE(a.impressions_28d,0) >= 50 AND COALESCE(a.ctr_28d,0) < 0.015 THEN 1 ELSE 0 END) AS low_ctr,
			SUM(CASE WHEN a.post_id IS NULL OR a.index_verdict = 'UNCHECKED' THEN 1 ELSE 0 END) AS unchecked
		FROM {$wpdb->posts} p
		LEFT JOIN {$table} a ON (p.ID = a.post_id)
		{$lang_join}
		WHERE {$type_where} AND p.post_status = 'publish' {$lang_where} {$inactive_sql}";

		array_unshift( $params, $cutoff );
		$row = $wpdb->get_row( $wpdb->prepare( $base_sql, $params ), ARRAY_A );

		return array(
			'total'       => isset( $row['total'] ) ? (int) $row['total'] : 0,
			'indexed'     => isset( $row['indexed'] ) ? (int) $row['indexed'] : 0,
			'zombie'      => isset( $row['zombie'] ) ? (int) $row['zombie'] : 0,
			'not_indexed' => isset( $row['not_indexed'] ) ? (int) $row['not_indexed'] : 0,
			'low_ctr'     => isset( $row['low_ctr'] ) ? (int) $row['low_ctr'] : 0,
			'unchecked'   => isset( $row['unchecked'] ) ? (int) $row['unchecked'] : 0,
		);
	}

	/**
	 * Query paginated audit list with filters.
	 *
	 * @param array $args Filter arguments.
	 * @return array{items: array, total: int, pages: int}
	 */
	public static function query_posts( array $args = array() ) {
		global $wpdb;
		$table       = self::table_name();
		$bucket      = isset( $args['bucket'] ) ? sanitize_key( $args['bucket'] ) : 'all';
		$post_type   = isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : '';
		$lang        = isset( $args['lang'] ) ? sanitize_key( $args['lang'] ) : '';
		$search      = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$orderby     = isset( $args['orderby'] ) ? sanitize_key( $args['orderby'] ) : 'date';
		$order       = ( isset( $args['order'] ) && strtoupper( $args['order'] ) === 'ASC' ) ? 'ASC' : 'DESC';
		$page        = max( 1, isset( $args['paged'] ) ? absint( $args['paged'] ) : 1 );
		$per_page    = min( 100, max( 10, isset( $args['per_page'] ) ? absint( $args['per_page'] ) : 25 ) );
		$zombie_days = max( 7, absint( get_option( 'gawao_audit_zombie_days', 30 ) ) );
		$cutoff      = gmdate( 'Y-m-d H:i:s', time() - ( $zombie_days * DAY_IN_SECONDS ) );

		$type_clause = "p.post_type IN ('post', 'page')";
		if ( 'post' === $post_type ) {
			$type_clause = "p.post_type = 'post'";
		} elseif ( 'page' === $post_type ) {
			$type_clause = "p.post_type = 'page'";
		}

		$joins        = "LEFT JOIN {$table} a ON (p.ID = a.post_id)";
		$where        = array( $type_clause, "p.post_status = 'publish'" );
		$params       = array();
		$inactive_tts = self::get_inactive_language_tt_ids();
		if ( ! empty( $inactive_tts ) ) {
			$in_list = implode( ',', array_map( 'intval', $inactive_tts ) );
			$where[] = "NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr_inact WHERE tr_inact.object_id = p.ID AND tr_inact.term_taxonomy_id IN ({$in_list}))";
		}

		if ( '' !== $lang && taxonomy_exists( 'language' ) ) {
			$term = get_term_by( 'slug', $lang, 'language' );
			if ( $term && ! is_wp_error( $term ) ) {
				$joins   .= " INNER JOIN {$wpdb->term_relationships} tr ON (p.ID = tr.object_id)";
				$where[]  = 'tr.term_taxonomy_id = %d';
				$params[] = (int) $term->term_taxonomy_id;
			}
		}

		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(p.post_title LIKE %s OR p.post_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		switch ( $bucket ) {
			case 'zombie':
				$where[]  = "a.index_verdict IN ('NEUTRAL','FAIL') AND COALESCE(a.clicks_28d,0) = 0 AND COALESCE(a.impressions_28d,0) = 0 AND p.post_date_gmt <= %s";
				$params[] = $cutoff;
				break;
			case 'not_indexed':
				$where[] = "a.index_verdict IN ('NEUTRAL','FAIL')";
				break;
			case 'low_ctr':
				$where[] = "a.index_verdict = 'PASS' AND COALESCE(a.impressions_28d,0) >= 50 AND COALESCE(a.ctr_28d,0) < 0.015";
				break;
			case 'indexed':
				$where[] = "a.index_verdict = 'PASS'";
				break;
			case 'unchecked':
				$where[] = "(a.post_id IS NULL OR a.index_verdict = 'UNCHECKED')";
				break;
		}

		$order_map = array(
			'date'        => 'p.post_date',
			'clicks'      => 'COALESCE(a.clicks_28d, 0)',
			'impressions' => 'COALESCE(a.impressions_28d, 0)',
			'position'    => 'CASE WHEN COALESCE(a.position_28d, 0) = 0 THEN 9999 ELSE a.position_28d END',
		);
		$order_col = isset( $order_map[ $orderby ] ) ? $order_map[ $orderby ] : 'p.post_date';

		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(p.ID) FROM {$wpdb->posts} p {$joins} WHERE {$where_sql}";
		$total     = empty( $params )
			? (int) $wpdb->get_var( $count_sql )
			: (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );

		$offset   = ( $page - 1 ) * $per_page;
		$list_sql = "SELECT
			p.ID, p.post_type, p.post_title, p.post_date, p.post_modified, p.post_status,
			COALESCE(a.index_verdict, 'UNCHECKED') AS index_verdict,
			COALESCE(a.coverage_state, '') AS coverage_state,
			a.last_crawl_time,
			COALESCE(a.clicks_28d, 0) AS clicks_28d,
			COALESCE(a.impressions_28d, 0) AS impressions_28d,
			COALESCE(a.ctr_28d, 0) AS ctr_28d,
			COALESCE(a.position_28d, 0) AS position_28d,
			a.inspected_at,
			a.index_submitted_at,
			a.index_submit_status,
			a.ai_action,
			a.ai_priority,
			a.ai_recommendation,
			a.ai_analyzed_at
		FROM {$wpdb->posts} p
		{$joins}
		WHERE {$where_sql}
		ORDER BY {$order_col} {$order}, p.ID DESC
		LIMIT %d OFFSET %d";

		$list_params = array_merge( $params, array( $per_page, $offset ) );
		$items       = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ) );

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
			'pages' => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Fetch a batch of published post/page IDs that have never been inspected or are stale.
	 * Uses a smart 2-tier schedule:
	 *  - Unchecked URLs first
	 *  - Not-Indexed URLs (excluding Rank Math noindex) re-checked after $unindexed_hours (default 24h), prioritizing already-submitted URLs
	 *  - Already-Indexed (PASS) and noindex URLs re-checked after $stale_days (default 7d)
	 *
	 * @param int $limit Max post IDs.
	 * @return int[]
	 */
	public static function get_stale_post_ids( $limit = 15 ) {
		global $wpdb;
		$table            = self::table_name();
		$max_out          = min( 100, max( 1, absint( $limit ) ) );
		$fetch_limit      = min( 200, max( 25, $max_out * 3 ) );
		$stale_days       = max( 1, absint( get_option( 'gawao_audit_reinspect_days', 7 ) ) );
		$unindexed_hours  = min( 168, max( 6, absint( get_option( 'gawao_audit_unindexed_reinspect_hours', 24 ) ) ) );
		$indexed_cutoff   = wp_date( 'Y-m-d H:i:s', time() - ( $stale_days * DAY_IN_SECONDS ) );
		$unindexed_cutoff = wp_date( 'Y-m-d H:i:s', time() - ( $unindexed_hours * HOUR_IN_SECONDS ) );

		$inactive_sql = self::get_inactive_language_sql_clause( 'p' );

		$sql = $wpdb->prepare(
			"SELECT p.ID, a.inspected_at, a.index_verdict
			FROM {$wpdb->posts} p
			LEFT JOIN {$table} a ON (p.ID = a.post_id)
			WHERE p.post_type IN ('post', 'page')
			  AND p.post_status = 'publish'
			  {$inactive_sql}
			  AND (
			    a.inspected_at IS NULL
			    OR a.inspected_at < %s
			    OR (a.index_verdict IN ('NEUTRAL', 'FAIL') AND a.inspected_at < %s)
			  )
			ORDER BY
			  (a.inspected_at IS NULL) DESC,
			  (a.index_verdict IN ('NEUTRAL', 'FAIL') AND a.index_submitted_at IS NOT NULL) DESC,
			  (a.index_verdict IN ('NEUTRAL', 'FAIL')) DESC,
			  a.inspected_at ASC,
			  p.post_date DESC
			LIMIT %d",
			$indexed_cutoff,
			$unindexed_cutoff,
			$fetch_limit
		);

		$rows = $wpdb->get_results( $sql );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array();
		}

		$eligible = array();
		foreach ( $rows as $row ) {
			$pid = (int) $row->ID;
			if ( self::is_post_in_inactive_language( $pid ) ) {
				continue;
			}
			// Do not burn fast 24h re-inspect quota on posts intentionally marked noindex in Rank Math
			if ( ! empty( $row->inspected_at ) && $row->inspected_at >= $indexed_cutoff ) {
				$robots = get_post_meta( $pid, 'rank_math_robots', true );
				if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
					continue;
				}
			}
			$eligible[] = $pid;
			if ( count( $eligible ) >= $max_out ) {
				break;
			}
		}

		return $eligible;
	}

	/**
	 * Fetch published, non-noindex, not-indexed post IDs eligible for Google Indexing API submission
	 * (respecting per-URL cooldown to avoid spamming Google).
	 *
	 * @param int $limit         Max post IDs.
	 * @param int $cooldown_days Minimum days between submissions for the same URL.
	 * @return int[]
	 */
	public static function get_unindexed_submit_candidates( $limit = 10, $cooldown_days = 14 ) {
		global $wpdb;
		$table         = self::table_name();
		$cooldown_days = max( 1, absint( $cooldown_days ) );
		$cutoff        = wp_date( 'Y-m-d H:i:s', time() - ( $cooldown_days * DAY_IN_SECONDS ) );
		$fetch_limit   = min( 150, max( 10, absint( $limit ) * 3 ) );

		$inactive_sql = self::get_inactive_language_sql_clause( 'p' );

		$sql = $wpdb->prepare(
			"SELECT p.ID
			FROM {$wpdb->posts} p
			INNER JOIN {$table} a ON (p.ID = a.post_id)
			WHERE p.post_type IN ('post', 'page')
			  AND p.post_status = 'publish'
			  {$inactive_sql}
			  AND a.index_verdict IN ('NEUTRAL', 'FAIL')
			  AND (a.index_submitted_at IS NULL OR a.index_submitted_at < %s)
			ORDER BY (a.index_submitted_at IS NULL) DESC, p.post_date DESC
			LIMIT %d",
			$cutoff,
			$fetch_limit
		);

		$raw_ids = $wpdb->get_col( $sql );
		if ( ! is_array( $raw_ids ) || empty( $raw_ids ) ) {
			return array();
		}

		$eligible = array();
		foreach ( $raw_ids as $raw_id ) {
			$pid = (int) $raw_id;
			if ( self::is_post_in_inactive_language( $pid ) ) {
				continue;
			}
			$robots = get_post_meta( $pid, 'rank_math_robots', true );
			if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
				continue;
			}
			$eligible[] = $pid;
			if ( count( $eligible ) >= $limit ) {
				break;
			}
		}

		return $eligible;
	}
}
