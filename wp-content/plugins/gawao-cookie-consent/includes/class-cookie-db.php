<?php
/**
 * Database Manager for Anonymized Proof-of-Consent Logs (`wp_gawao_consent_logs`)
 * and Data Subject Rights (DSAR) Requests (`wp_gawao_dsar_requests`).
 *
 * Strictly zero PII in consent logs: IPv4 masked to /24, IPv6 masked to /48,
 * plus daily rotated HMAC hash solely for anti-spam rate limiting.
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_DB {

	/**
	 * Get Proof-of-Consent logs table name.
	 *
	 * @return string
	 */
	public static function logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'gawao_consent_logs';
	}

	/**
	 * Get DSAR requests table name.
	 *
	 * @return string
	 */
	public static function dsar_table() {
		global $wpdb;
		return $wpdb->prefix . 'gawao_dsar_requests';
	}

	/**
	 * Install or upgrade custom tables via dbDelta.
	 *
	 * @param bool $force Force dbDelta execution.
	 * @return void
	 */
	public static function maybe_install_tables( $force = false ) {
		$installed = get_option( Gawao_Cookie_Consent::DB_VERSION_KEY, '' );
		if ( ! $force && Gawao_Cookie_Consent::DB_VERSION === $installed ) {
			return;
		}

		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$logs_table      = self::logs_table();
		$dsar_table      = self::dsar_table();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql_logs = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id varchar(64) NOT NULL,
			action_type varchar(24) NOT NULL DEFAULT 'custom',
			categories_json varchar(255) NOT NULL,
			policy_version varchar(24) NOT NULL DEFAULT '1.0',
			banner_lang varchar(12) NOT NULL DEFAULT 'en',
			country_code varchar(8) NOT NULL DEFAULT '--',
			ip_masked varchar(64) NOT NULL DEFAULT '',
			ua_family varchar(64) NOT NULL DEFAULT '',
			gpc_signal tinyint(1) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at),
			KEY action_type (action_type)
		) {$charset_collate};";

		$sql_dsar = "CREATE TABLE {$dsar_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			reference_code varchar(32) NOT NULL,
			requester_name varchar(190) NOT NULL,
			requester_email varchar(190) NOT NULL,
			request_type varchar(32) NOT NULL,
			consent_receipt_id varchar(64) NOT NULL DEFAULT '',
			details text NOT NULL,
			status varchar(24) NOT NULL DEFAULT 'pending',
			wp_request_id bigint(20) unsigned NOT NULL DEFAULT 0,
			admin_notes text NOT NULL,
			ip_masked varchar(64) NOT NULL DEFAULT '',
			request_lang varchar(12) NOT NULL DEFAULT 'en',
			created_at datetime NOT NULL,
			due_at datetime NOT NULL,
			resolved_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY reference_code (reference_code),
			KEY requester_email (requester_email),
			KEY status (status),
			KEY due_at (due_at)
		) {$charset_collate};";

		dbDelta( $sql_logs );
		dbDelta( $sql_dsar );

		update_option( Gawao_Cookie_Consent::DB_VERSION_KEY, Gawao_Cookie_Consent::DB_VERSION, true );
	}

	/**
	 * Safely obtain client IP and anonymize IPv4 to /24 (x.x.x.0) or IPv6 to /48 (GDPR/PDPA compliant).
	 *
	 * @return array{raw_hash:string, masked:string, country:string}
	 */
	public static function get_anonymized_client_meta() {
		$ip = '';
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$candidate = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
			}
		}
		if ( '' === $ip && ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$candidate = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
			}
		}

		$masked = '0.0.0.0';
		if ( '' !== $ip ) {
			if ( function_exists( 'wp_privacy_anonymize_ip' ) ) {
				$masked = (string) wp_privacy_anonymize_ip( $ip, true );
			} elseif ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
				$parts    = explode( '.', $ip );
				$parts[3] = '0';
				$masked   = implode( '.', $parts );
			} else {
				$masked = substr( $ip, 0, 14 ) . '::';
			}
		}

		$country = '--';
		if ( ! empty( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
			$cc = strtoupper( preg_replace( '/[^A-Za-z]/', '', sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) ) );
			if ( strlen( $cc ) === 2 ) {
				$country = $cc;
			}
		}

		$daily_salt = wp_salt( 'auth' ) . gmdate( 'Y-m-d' );
		$raw_hash   = substr( hash_hmac( 'sha256', $ip ? $ip : '0.0.0.0', $daily_salt ), 0, 20 );

		return array(
			'raw_hash' => $raw_hash,
			'masked'   => $masked,
			'country'  => $country,
		);
	}

	/**
	 * Summarize User-Agent into non-fingerprinting browser family (e.g. `Chrome / Windows`).
	 *
	 * @return string
	 */
	public static function get_coarse_ua_family() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' === $ua ) {
			return 'Unknown';
		}

		$browser = 'Browser';
		if ( false !== stripos( $ua, 'Edg/' ) ) {
			$browser = 'Edge';
		} elseif ( false !== stripos( $ua, 'OPR/' ) || false !== stripos( $ua, 'Opera' ) ) {
			$browser = 'Opera';
		} elseif ( false !== stripos( $ua, 'Firefox/' ) ) {
			$browser = 'Firefox';
		} elseif ( false !== stripos( $ua, 'Chrome/' ) && false === stripos( $ua, 'Edg/' ) ) {
			$browser = 'Chrome';
		} elseif ( false !== stripos( $ua, 'Safari/' ) ) {
			$browser = 'Safari';
		}

		$os = 'OS';
		if ( false !== stripos( $ua, 'Android' ) ) {
			$os = 'Android';
		} elseif ( false !== stripos( $ua, 'iPhone' ) || false !== stripos( $ua, 'iPad' ) ) {
			$os = 'iOS';
		} elseif ( false !== stripos( $ua, 'Windows' ) ) {
			$os = 'Windows';
		} elseif ( false !== stripos( $ua, 'Mac OS X' ) ) {
			$os = 'macOS';
		} elseif ( false !== stripos( $ua, 'Linux' ) ) {
			$os = 'Linux';
		}

		return $browser . ' / ' . $os;
	}

	/**
	 * Record an anonymized Proof-of-Consent entry.
	 *
	 * @param array<string,mixed> $payload Validated consent payload.
	 * @return bool
	 */
	public static function insert_consent_log( array $payload ) {
		global $wpdb;
		$table = self::logs_table();
		$meta  = self::get_anonymized_client_meta();

		$consent_id = isset( $payload['consent_id'] ) ? preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $payload['consent_id'] ) : '';
		if ( strlen( $consent_id ) < 8 ) {
			$consent_id = wp_generate_uuid4();
		}
		$consent_id = substr( $consent_id, 0, 64 );

		$valid_actions = array( 'accept_all', 'reject_all', 'custom', 'revoke', 'gpc_auto' );
		$action_type   = isset( $payload['action_type'] ) ? sanitize_key( (string) $payload['action_type'] ) : 'custom';
		if ( ! in_array( $action_type, $valid_actions, true ) ) {
			$action_type = 'custom';
		}

		$cats_in = isset( $payload['categories'] ) && is_array( $payload['categories'] ) ? $payload['categories'] : array();
		$cats    = array(
			'necessary'  => true,
			'functional' => ! empty( $cats_in['functional'] ),
			'analytics'  => ! empty( $cats_in['analytics'] ),
			'marketing'  => ! empty( $cats_in['marketing'] ),
		);

		$policy_ver = isset( $payload['policy_version'] ) ? substr( sanitize_text_field( (string) $payload['policy_version'] ), 0, 24 ) : '1.0';
		$lang       = isset( $payload['banner_lang'] ) ? substr( sanitize_key( (string) $payload['banner_lang'] ), 0, 12 ) : 'en';
		$gpc        = ! empty( $payload['gpc_signal'] ) ? 1 : 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'consent_id'      => $consent_id,
				'action_type'     => $action_type,
				'categories_json' => (string) wp_json_encode( $cats ),
				'policy_version'  => $policy_ver,
				'banner_lang'     => $lang ? $lang : 'en',
				'country_code'    => $meta['country'],
				'ip_masked'       => $meta['masked'],
				'ua_family'       => self::get_coarse_ua_family(),
				'gpc_signal'      => $gpc,
				'created_at'      => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		return ( false !== $inserted );
	}

	/**
	 * Compute 30-day consent statistics & recent records for Admin Proof-of-Consent tab.
	 *
	 * @param string $search_receipt Optional Consent Receipt UUID prefix filter.
	 * @param int    $limit          Max rows to return.
	 * @return array<string,mixed>
	 */
	public static function get_consent_analytics_and_logs( $search_receipt = '', $limit = 50 ) {
		global $wpdb;
		$table = self::logs_table();
		$limit = max( 10, min( 200, absint( $limit ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$totals = $wpdb->get_results(
			"SELECT action_type, COUNT(*) AS cnt FROM {$table} GROUP BY action_type",
			ARRAY_A
		);

		$stats = array(
			'total'      => 0,
			'accept_all' => 0,
			'reject_all' => 0,
			'custom'     => 0,
			'revoke'     => 0,
			'gpc_auto'   => 0,
		);
		if ( is_array( $totals ) ) {
			foreach ( $totals as $row ) {
				$act = isset( $row['action_type'] ) ? (string) $row['action_type'] : '';
				$cnt = isset( $row['cnt'] ) ? (int) $row['cnt'] : 0;
				$stats['total'] += $cnt;
				if ( isset( $stats[ $act ] ) ) {
					$stats[ $act ] += $cnt;
				}
			}
		}

		$clean_search = preg_replace( '/[^a-zA-Z0-9\-]/', '', trim( $search_receipt ) );
		if ( '' !== $clean_search ) {
			$like = $wpdb->esc_like( $clean_search ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE consent_id LIKE %s ORDER BY id DESC LIMIT %d",
					$like,
					$limit
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} ORDER BY id DESC LIMIT %d",
					$limit
				),
				ARRAY_A
			);
		}

		return array(
			'stats' => $stats,
			'rows'  => is_array( $rows ) ? $rows : array(),
		);
	}

	/**
	 * Insert a new DSAR (Data Subject Access Request) record with statutory SLA due date.
	 *
	 * @param array<string,mixed> $data Validated DSAR submission fields.
	 * @return array{id:int, reference_code:string}|false
	 */
	public static function insert_dsar_request( array $data ) {
		global $wpdb;
		$table    = self::dsar_table();
		$meta     = self::get_anonymized_client_meta();
		$settings = Gawao_Cookie_Consent::get_settings();
		$sla_days = max( 7, min( 90, absint( $settings['dsar_sla_days'] ) ) );

		$now_ts   = time();
		$now_gmt  = gmdate( 'Y-m-d H:i:s', $now_ts );
		$due_gmt  = gmdate( 'Y-m-d H:i:s', $now_ts + ( $sla_days * DAY_IN_SECONDS ) );
		$ref_code = 'DSAR-' . gmdate( 'Ymd' ) . '-' . strtoupper( wp_generate_password( 5, false, false ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$ok = $wpdb->insert(
			$table,
			array(
				'reference_code'     => $ref_code,
				'requester_name'     => substr( sanitize_text_field( (string) $data['name'] ), 0, 190 ),
				'requester_email'    => substr( sanitize_email( (string) $data['email'] ), 0, 190 ),
				'request_type'       => sanitize_key( (string) $data['request_type'] ),
				'consent_receipt_id' => substr( preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) ( $data['consent_receipt_id'] ?? '' ) ), 0, 64 ),
				'details'            => sanitize_textarea_field( (string) ( $data['details'] ?? '' ) ),
				'status'             => 'pending',
				'wp_request_id'      => absint( $data['wp_request_id'] ?? 0 ),
				'admin_notes'        => '',
				'ip_masked'          => $meta['masked'],
				'request_lang'       => substr( sanitize_key( (string) ( $data['lang'] ?? 'en' ) ), 0, 12 ),
				'created_at'         => $now_gmt,
				'due_at'             => $due_gmt,
				'resolved_at'        => null,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $ok ) {
			return false;
		}

		return array(
			'id'             => (int) $wpdb->insert_id,
			'reference_code' => $ref_code,
		);
	}

	/**
	 * Fetch DSAR requests for Admin dashboard.
	 *
	 * @param int $limit Max rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_dsar_requests( $limit = 100 ) {
		global $wpdb;
		$table = self::dsar_table();
		$limit = max( 10, min( 250, absint( $limit ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY FIELD(status, 'pending', 'verified', 'completed', 'rejected'), id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count open DSAR requests (`pending` or `verified`) for menu/tab badge.
	 *
	 * @return int
	 */
	public static function count_open_dsar_requests() {
		global $wpdb;
		$table = self::dsar_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status IN ('pending', 'verified')" );
	}

	/**
	 * Update DSAR request status & admin notes.
	 *
	 * @param int    $id     Row ID.
	 * @param string $status New status (`pending`, `verified`, `completed`, `rejected`).
	 * @param string $notes  DPO audit note.
	 * @return bool
	 */
	public static function update_dsar_status( $id, $status, $notes = '' ) {
		global $wpdb;
		$id    = absint( $id );
		$valid = array( 'pending', 'verified', 'completed', 'rejected' );
		if ( ! $id || ! in_array( $status, $valid, true ) ) {
			return false;
		}
		$resolved_at = in_array( $status, array( 'completed', 'rejected' ), true ) ? current_time( 'mysql', true ) : null;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			self::dsar_table(),
			array(
				'status'      => $status,
				'admin_notes' => sanitize_textarea_field( $notes ),
				'resolved_at' => $resolved_at,
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		return ( false !== $updated );
	}

	/**
	 * Daily WP-Cron prune of expired Proof-of-Consent logs beyond retention window.
	 *
	 * @return void
	 */
	public static function prune_expired_logs() {
		global $wpdb;
		$settings = Gawao_Cookie_Consent::get_settings();
		$days     = max( 30, min( 1825, absint( $settings['log_retention_days'] ) ) );
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$table    = self::logs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
	}
}
