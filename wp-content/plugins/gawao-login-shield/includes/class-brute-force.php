<?php
/**
 * Gawao Login Shield & 2FA — IP Brute-Force Lockout & 30-Day Security Event Log
 *
 * Tracks failed logins, active IP lockouts, and successful administrator logins in
 * `{$wpdb->prefix}gawao_login_logs` with automatic 30-day pruning, CIDR IP allowlist,
 * opt-in Cloudflare `CF-Connecting-IP` support, and 1-Click Unlock IP / Clear Logs AJAX.
 *
 * @package Gawao_Login_Shield
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Login_Shield_Brute_Force {

	/**
	 * Boot authentication, login logging, pruning cron, and admin AJAX hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Cron hook for automatic 30-day DB log pruning.
		add_action( Gawao_Login_Shield::CRON_HOOK, array( __CLASS__, 'prune_old_logs' ) );

		// Authentication & login tracking hooks (zero overhead on public guest pages).
		add_filter( 'authenticate', array( __CLASS__, 'check_authenticate_lockout' ), 10, 3 );
		add_action( 'wp_login_failed', array( __CLASS__, 'on_login_failed' ), 10, 2 );
		add_action( 'wp_login', array( __CLASS__, 'on_login_success' ), 10, 2 );

		// Admin AJAX actions.
		if ( is_admin() ) {
			add_action( 'wp_ajax_gls_unlock_ip', array( __CLASS__, 'ajax_unlock_ip' ) );
			add_action( 'wp_ajax_gls_clear_logs', array( __CLASS__, 'ajax_clear_logs' ) );
		}
	}

	/**
	 * Resolve visitor IP address safely.
	 *
	 * Only trusts `HTTP_CF_CONNECTING_IP` when the administrator explicitly enabled
	 * `trust_cf_ip` in Gawao Login Shield settings.
	 *
	 * @return string
	 */
	public static function get_client_ip() {
		$settings = Gawao_Login_Shield::get_settings();
		$trust_cf = ( '1' === (string) $settings['trust_cf_ip'] );

		if ( $trust_cf && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$cf_ip = trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) );
			if ( filter_var( $cf_ip, FILTER_VALIDATE_IP ) ) {
				return $cf_ip;
			}
		}

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$remote_ip = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			if ( filter_var( $remote_ip, FILTER_VALIDATE_IP ) ) {
				return $remote_ip;
			}
		}

		return '0.0.0.0';
	}

	/**
	 * Sanitize User-Agent string truncated to 250 characters for compact DB storage.
	 *
	 * @return string
	 */
	public static function get_user_agent() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}
		$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		return substr( $ua, 0, 250 );
	}

	/**
	 * Check whether an IPv4 or IPv6 address matches a single IP or CIDR range (e.g. `192.168.1.0/24` or `2001:db8::/32`).
	 *
	 * @param string $ip   IP address to test.
	 * @param string $rule Single IP or CIDR rule.
	 * @return bool
	 */
	public static function ip_matches_rule( $ip, $rule ) {
		$ip   = trim( (string) $ip );
		$rule = trim( (string) $rule );

		if ( '' === $ip || '' === $rule || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		// Exact IP match.
		if ( false === strpos( $rule, '/' ) ) {
			if ( ! filter_var( $rule, FILTER_VALIDATE_IP ) ) {
				return false;
			}
			$ip_bin   = @inet_pton( $ip );
			$rule_bin = @inet_pton( $rule );
			return ( false !== $ip_bin && false !== $rule_bin && $ip_bin === $rule_bin );
		}

		// CIDR match (`network/prefix`).
		$parts = explode( '/', $rule, 2 );
		if ( 2 !== count( $parts ) || ! is_numeric( $parts[1] ) ) {
			return false;
		}

		$net_ip = trim( $parts[0] );
		$prefix = (int) $parts[1];

		if ( ! filter_var( $net_ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		$ip_bin  = @inet_pton( $ip );
		$net_bin = @inet_pton( $net_ip );
		if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) {
			return false;
		}

		$max_bits = strlen( $ip_bin ) * 8; // 32 for IPv4, 128 for IPv6.
		if ( $prefix < 0 || $prefix > $max_bits ) {
			return false;
		}

		$full_bytes = intdiv( $prefix, 8 );
		$rem_bits   = $prefix % 8;

		if ( $full_bytes > 0 && substr( $ip_bin, 0, $full_bytes ) !== substr( $net_bin, 0, $full_bytes ) ) {
			return false;
		}

		if ( $rem_bits > 0 ) {
			$mask = ( 0xFF << ( 8 - $rem_bits ) ) & 0xFF;
			if ( ( ord( $ip_bin[ $full_bytes ] ) & $mask ) !== ( ord( $net_bin[ $full_bytes ] ) & $mask ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check whether an IP address is in the configured IP Allowlist.
	 *
	 * @param string      $ip            IP address to test.
	 * @param string|null $allowlist_raw Optional raw allowlist textarea string.
	 * @return bool
	 */
	public static function is_ip_allowlisted( $ip, $allowlist_raw = null ) {
		if ( null === $allowlist_raw ) {
			$settings      = Gawao_Login_Shield::get_settings();
			$allowlist_raw = isset( $settings['ip_allowlist'] ) ? (string) $settings['ip_allowlist'] : '';
		}
		if ( '' === trim( $allowlist_raw ) ) {
			return false;
		}

		$lines = preg_split( '/[\r\n,]+/', $allowlist_raw );
		if ( ! is_array( $lines ) ) {
			return false;
		}

		foreach ( $lines as $line ) {
			// Strip optional `#` comment.
			$hash_pos = strpos( $line, '#' );
			if ( false !== $hash_pos ) {
				$line = substr( $line, 0, $hash_pos );
			}
			$rule = trim( $line );
			if ( '' !== $rule && self::ip_matches_rule( $ip, $rule ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Normalize and clean an IP Allowlist textarea string (preserving valid single IPs, CIDRs, and `#` comments).
	 *
	 * @param string $raw Raw textarea value.
	 * @return string
	 */
	public static function sanitize_allowlist( $raw ) {
		$lines = preg_split( '/[\r\n]+/', (string) $raw );
		if ( ! is_array( $lines ) ) {
			return '';
		}
		$clean = array();
		foreach ( $lines as $line ) {
			$line    = sanitize_text_field( $line );
			$comment = '';
			$pos     = strpos( $line, '#' );
			if ( false !== $pos ) {
				$comment = trim( substr( $line, $pos ) );
				$line    = substr( $line, 0, $pos );
			}
			$rule = trim( $line );
			if ( '' === $rule ) {
				continue;
			}

			// Validate single IP or CIDR syntax.
			$is_valid = false;
			if ( false === strpos( $rule, '/' ) ) {
				$is_valid = (bool) filter_var( $rule, FILTER_VALIDATE_IP );
			} else {
				$parts = explode( '/', $rule, 2 );
				if ( 2 === count( $parts ) && filter_var( trim( $parts[0] ), FILTER_VALIDATE_IP ) && ctype_digit( trim( $parts[1] ) ) ) {
					$bin      = @inet_pton( trim( $parts[0] ) );
					$max_bits = ( false !== $bin ) ? strlen( $bin ) * 8 : 0;
					$prefix   = (int) trim( $parts[1] );
					$is_valid = ( $max_bits > 0 && $prefix >= 0 && $prefix <= $max_bits );
					$rule     = trim( $parts[0] ) . '/' . $prefix;
				}
			}

			if ( $is_valid ) {
				$clean[] = ( '' !== $comment ) ? ( $rule . ' ' . $comment ) : $rule;
			}
		}
		return implode( "\n", array_values( array_unique( $clean ) ) );
	}

	/**
	 * Transient key for active IP lockout timestamp.
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function get_lock_transient_key( $ip ) {
		return 'gls_lock_' . md5( (string) $ip );
	}

	/**
	 * Transient key for failed login attempts window counter.
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function get_fail_transient_key( $ip ) {
		return 'gls_fail_' . md5( (string) $ip );
	}

	/**
	 * Check how many seconds remain on an active lockout for `$ip` (`0` if not locked).
	 *
	 * @param string|null $ip Optional IP address (defaults to current client IP).
	 * @return int Seconds remaining (> 0 if locked).
	 */
	public static function get_lockout_remaining( $ip = null ) {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return 0;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['lockout_enabled'] ) {
			return 0;
		}

		if ( null === $ip ) {
			$ip = self::get_client_ip();
		}
		if ( self::is_ip_allowlisted( $ip ) ) {
			return 0;
		}

		$now         = time();
		$until_trans = (int) get_transient( self::get_lock_transient_key( $ip ) );
		if ( $until_trans > $now ) {
			return ( $until_trans - $now );
		}

		// Double-check DB table in case object cache evicted the transient early.
		global $wpdb;
		Gawao_Login_Shield::maybe_ensure_tables();
		$table   = Gawao_Login_Shield::get_logs_table();
		$now_gmt = gmdate( 'Y-m-d H:i:s', $now );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$locked_until = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX(locked_until) FROM {$table} WHERE ip_address = %s AND event_type = %s AND locked_until > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$ip,
				'lockout',
				$now_gmt
			)
		);

		if ( ! empty( $locked_until ) ) {
			$until_ts = strtotime( $locked_until . ' UTC' );
			if ( $until_ts && $until_ts > $now ) {
				set_transient( self::get_lock_transient_key( $ip ), $until_ts, $until_ts - $now );
				return ( $until_ts - $now );
			}
		}

		return 0;
	}

	/**
	 * Short-circuit `authenticate` early when the visitor's IP is currently locked out.
	 *
	 * @param WP_User|WP_Error|null $user     Authenticated user or error.
	 * @param string                $username Submitted username.
	 * @param string                $password Submitted password.
	 * @return WP_User|WP_Error|null
	 */
	public static function check_authenticate_lockout( $user, $username, $password ) {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return $user;
		}
		if ( '' === (string) $username && '' === (string) $password ) {
			return $user;
		}

		$ip        = self::get_client_ip();
		$remaining = self::get_lockout_remaining( $ip );
		if ( $remaining > 0 ) {
			$mins = max( 1, (int) ceil( $remaining / 60 ) );
			return new WP_Error(
				'gls_ip_locked',
				sprintf(
					Gawao_Login_Shield_I18n::t( 'err_ip_locked' ),
					esc_html( $ip ),
					$mins
				)
			);
		}

		return $user;
	}

	/**
	 * Handle core `wp_login_failed` hook.
	 *
	 * @param string        $username Submitted username.
	 * @param WP_Error|null $error    WP_Error object (WP 5.4+).
	 * @return void
	 */
	public static function on_login_failed( $username, $error = null ) {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['lockout_enabled'] ) {
			return;
		}

		// Do not double-count requests that were already blocked by lockout or Turnstile widget check.
		if ( $error instanceof WP_Error ) {
			$skip_codes = array(
				'gls_ip_locked',
				'gawao_sec_locked',
				'gls_turnstile_missing',
				'gls_turnstile_failed',
				'gawao_turnstile_failed',
				'empty_username',
				'empty_password',
			);
			foreach ( $error->get_error_codes() as $code ) {
				if ( in_array( $code, $skip_codes, true ) ) {
					return;
				}
			}
		}

		self::record_failed_attempt( (string) $username, 'failed_password' );
	}

	/**
	 * Record a failed login or failed 2FA attempt and trigger IP lockout if threshold is reached.
	 *
	 * @param string $username Target username.
	 * @param string $reason   Short reason tag ('failed_password', 'invalid_2fa', etc.).
	 * @return bool True if the IP is now locked out.
	 */
	public static function record_failed_attempt( $username, $reason = 'failed_password' ) {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return false;
		}

		$settings       = Gawao_Login_Shield::get_settings();
		$ip             = self::get_client_ip();
		$clean_username = substr( sanitize_text_field( (string) $username ), 0, 190 );

		if ( '1' !== (string) $settings['lockout_enabled'] ) {
			return false;
		}

		if ( self::is_ip_allowlisted( $ip ) ) {
			self::insert_log( 'failed_login', $ip, $clean_username, 0, $reason . ' (allowlisted)' );
			return false;
		}

		$max_attempts  = max( 2, min( 100, (int) $settings['max_attempts'] ) );
		$window_mins   = max( 1, min( 1440, (int) $settings['attempt_window_mins'] ) );
		$lockout_mins  = max( 1, min( 10080, (int) $settings['lockout_duration_mins'] ) );
		$instant_admin = ( '1' === (string) $settings['instant_lock_admin_user'] );

		$is_instant_trap = (
			$instant_admin
			&& in_array( strtolower( $clean_username ), array( 'admin', 'administrator' ), true )
			&& ! username_exists( $clean_username )
		);

		$fail_key  = self::get_fail_transient_key( $ip );
		$fail_data = get_transient( $fail_key );
		$now       = time();

		if ( ! is_array( $fail_data ) || empty( $fail_data['first_at'] ) || ( $now - (int) $fail_data['first_at'] ) > ( $window_mins * 60 ) ) {
			$fail_data = array(
				'count'    => 1,
				'first_at' => $now,
			);
		} else {
			$fail_data['count'] = (int) $fail_data['count'] + 1;
		}

		$attempts = (int) $fail_data['count'];
		set_transient( $fail_key, $fail_data, $window_mins * 60 );

		$detail_note = sprintf( '%s (%d/%d)', $reason, $attempts, $max_attempts );
		if ( $is_instant_trap ) {
			$detail_note = 'instant_admin_trap';
		}

		self::insert_log( 'failed_login', $ip, $clean_username, 0, $detail_note );

		if ( $is_instant_trap || $attempts >= $max_attempts ) {
			$until_ts  = $now + ( $lockout_mins * 60 );
			$until_gmt = gmdate( 'Y-m-d H:i:s', $until_ts );

			set_transient( self::get_lock_transient_key( $ip ), $until_ts, $lockout_mins * 60 );
			delete_transient( $fail_key );

			$lock_reason = $is_instant_trap
				? sprintf( 'Instant lockout (non-existent "%s" probe) for %dm', $clean_username, $lockout_mins )
				: sprintf( 'Locked after %d failed attempts for %dm', $attempts, $lockout_mins );

			self::insert_log( 'lockout', $ip, $clean_username, 0, $lock_reason, $until_gmt );

			/**
			 * Fires immediately when an IP address is locked out by Gawao Login Shield.
			 *
			 * @param string $ip           Locked IP address.
			 * @param string $username     Submitted username.
			 * @param int    $attempts     Number of failed attempts.
			 * @param int    $lockout_mins Lockout duration in minutes.
			 * @param bool   $instant_trap Whether triggered by non-existent `admin` trap.
			 */
			do_action( 'gawao_login_shield_ip_locked', $ip, $clean_username, $attempts, $lockout_mins, $is_instant_trap );

			return true;
		}

		return false;
	}

	/**
	 * Clear failed attempts counter on successful login and log Administrator sign-ins.
	 *
	 * @param string  $user_login Username.
	 * @param WP_User $user       Authenticated WP_User instance.
	 * @return void
	 */
	public static function on_login_success( $user_login, $user ) {
		$ip = self::get_client_ip();
		delete_transient( self::get_fail_transient_key( $ip ) );

		if ( $user instanceof WP_User && user_can( $user, 'manage_options' ) ) {
			$twofa_used = Gawao_Login_Shield_TOTP::user_has_2fa( $user->ID ) ? 'admin_login_2fa' : 'admin_login';
			self::insert_log( 'admin_login', $ip, $user->user_login, (int) $user->ID, $twofa_used );

			/**
			 * Fires when an Administrator (`manage_options`) successfully logs in.
			 *
			 * @param WP_User $user Authenticated administrator user object.
			 * @param string  $ip   Client IP address.
			 */
			do_action( 'gawao_login_shield_admin_login', $user, $ip );
		}
	}

	/**
	 * Insert a security event row into `{$wpdb->prefix}gawao_login_logs`.
	 *
	 * @param string      $event_type   Event type ('failed_login', 'lockout', 'admin_login').
	 * @param string      $ip           IP address.
	 * @param string      $username     Username.
	 * @param int         $user_id      User ID (0 if unauthenticated).
	 * @param string      $details      Short details string.
	 * @param string|null $locked_until Optional GMT datetime (`Y-m-d H:i:s`) for lockouts.
	 * @return void
	 */
	public static function insert_log( $event_type, $ip, $username = '', $user_id = 0, $details = '', $locked_until = null ) {
		global $wpdb;

		Gawao_Login_Shield::maybe_ensure_tables();
		$table = Gawao_Login_Shield::get_logs_table();

		$data    = array(
			'event_type' => sanitize_key( $event_type ),
			'ip_address' => substr( sanitize_text_field( (string) $ip ), 0, 64 ),
			'username'   => substr( sanitize_text_field( (string) $username ), 0, 190 ),
			'user_id'    => absint( $user_id ),
			'user_agent' => self::get_user_agent(),
			'details'    => substr( sanitize_text_field( (string) $details ), 0, 250 ),
			'created_at' => gmdate( 'Y-m-d H:i:s' ),
		);
		$formats = array( '%s', '%s', '%s', '%d', '%s', '%s', '%s' );

		if ( null !== $locked_until ) {
			$data['locked_until'] = $locked_until;
			$formats[]            = '%s';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( $table, $data, $formats );

		// Opportunistic lightweight 30-day pruning (1 in 25 log writes) in case WP-Cron is disabled.
		if ( 1 === random_int( 1, 25 ) ) {
			self::prune_old_logs();
		}
	}

	/**
	 * Prune log rows older than 30 days to guarantee zero database bloat.
	 *
	 * @param int $days Retention window in days (default 30).
	 * @return void
	 */
	public static function prune_old_logs( $days = 30 ) {
		global $wpdb;

		Gawao_Login_Shield::maybe_ensure_tables();
		$table  = Gawao_Login_Shield::get_logs_table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $days ) * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$cutoff
			)
		);
	}

	/**
	 * Immediately unlock a specific IP address across both transients and DB lockout rows.
	 *
	 * @param string $ip IP address to unlock.
	 * @return bool
	 */
	public static function unlock_ip( $ip ) {
		global $wpdb;

		$ip = trim( sanitize_text_field( (string) $ip ) );
		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		delete_transient( self::get_lock_transient_key( $ip ) );
		delete_transient( self::get_fail_transient_key( $ip ) );

		// Sync-clear Gawao Theme Security Lite transients if present.
		delete_transient( 'gawao_sec_lock_' . md5( $ip ) );
		delete_transient( 'gawao_sec_fail_' . md5( $ip ) );

		Gawao_Login_Shield::maybe_ensure_tables();
		$table   = Gawao_Login_Shield::get_logs_table();
		$now_gmt = gmdate( 'Y-m-d H:i:s' );
		$expired = gmdate( 'Y-m-d H:i:s', time() - 1 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET locked_until = %s, details = CONCAT(details, %s) WHERE ip_address = %s AND event_type = %s AND locked_until > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$expired,
				' [Unlocked]',
				$ip,
				'lockout',
				$now_gmt
			)
		);

		return true;
	}

	/**
	 * Clear all security logs and active IP lockouts.
	 *
	 * @return void
	 */
	public static function clear_all_logs() {
		global $wpdb;

		Gawao_Login_Shield::maybe_ensure_tables();
		$table = Gawao_Login_Shield::get_logs_table();

		// Clear active lock transients for currently locked IPs before truncating.
		$active_ips = self::get_active_locked_ips();
		foreach ( array_keys( $active_ips ) as $ip ) {
			delete_transient( self::get_lock_transient_key( $ip ) );
			delete_transient( self::get_fail_transient_key( $ip ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$table}" );
	}

	/**
	 * Return map of currently locked IP addresses (`ip => locked_until_gmt`).
	 *
	 * @return array<string,string>
	 */
	public static function get_active_locked_ips() {
		global $wpdb;

		Gawao_Login_Shield::maybe_ensure_tables();
		$table   = Gawao_Login_Shield::get_logs_table();
		$now_gmt = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ip_address, MAX(locked_until) AS until_gmt FROM {$table} WHERE event_type = %s AND locked_until > %s GROUP BY ip_address", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'lockout',
				$now_gmt
			),
			ARRAY_A
		);

		$map = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( ! empty( $row['ip_address'] ) && ! empty( $row['until_gmt'] ) ) {
					$map[ (string) $row['ip_address'] ] = (string) $row['until_gmt'];
				}
			}
		}
		return $map;
	}

	/**
	 * Query 30-day blocked attacks count and active IP lockouts count for admin KPI cards.
	 *
	 * @return array{blocked_30d: int, active_lockouts: int, active_ips: array<string,string>}
	 */
	public static function get_kpi_stats() {
		global $wpdb;

		Gawao_Login_Shield::maybe_ensure_tables();
		$table      = Gawao_Login_Shield::get_logs_table();
		$cutoff_gmt = gmdate( 'Y-m-d H:i:s', time() - ( 30 * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$blocked_30d = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE event_type IN (%s, %s) AND created_at >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'failed_login',
				'lockout',
				$cutoff_gmt
			)
		);

		$active_ips = self::get_active_locked_ips();

		return array(
			'blocked_30d'     => $blocked_30d,
			'active_lockouts' => count( $active_ips ),
			'active_ips'      => $active_ips,
		);
	}

	/**
	 * Retrieve recent security activity log rows for the Live Activity Log table.
	 *
	 * @param int $limit Maximum rows to return.
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_recent_logs( $limit = 50 ) {
		global $wpdb;

		Gawao_Login_Shield::maybe_ensure_tables();
		$table = Gawao_Login_Shield::get_logs_table();
		$limit = max( 1, min( 200, (int) $limit ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, event_type, ip_address, username, user_id, user_agent, details, locked_until, created_at FROM {$table} ORDER BY id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * AJAX: 1-Click Unlock IP.
	 *
	 * @return void
	 */
	public static function ajax_unlock_ip() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gls_admin_nonce', 'nonce' );

		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		if ( ! self::unlock_ip( $ip ) ) {
			wp_send_json_error( array( 'message' => 'Invalid IP address.' ), 400 );
		}

		$stats = self::get_kpi_stats();
		wp_send_json_success(
			array(
				'ip'              => $ip,
				'active_lockouts' => $stats['active_lockouts'],
				'message'         => Gawao_Login_Shield_I18n::t( 'unlocked_ok' ),
			)
		);
	}

	/**
	 * AJAX: 1-Click Clear Logs.
	 *
	 * @return void
	 */
	public static function ajax_clear_logs() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gls_admin_nonce', 'nonce' );

		self::clear_all_logs();

		wp_send_json_success(
			array(
				'blocked_30d'     => 0,
				'active_lockouts' => 0,
				'message'         => Gawao_Login_Shield_I18n::t( 'cleared_ok' ),
			)
		);
	}
}
