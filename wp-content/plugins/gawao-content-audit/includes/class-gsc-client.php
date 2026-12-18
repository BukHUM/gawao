<?php
/**
 * Zero-dependency Google Search Console API Client (Service Account RS256 JWT).
 * Supports Search Analytics API (clicks/impressions/CTR/position) & URL Inspection API.
 *
 * @package Gawao_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Audit_GSC_Client {

	const SCOPE_READONLY       = 'https://www.googleapis.com/auth/webmasters.readonly';
	const SCOPE_INDEXING       = 'https://www.googleapis.com/auth/indexing';
	const TOKEN_URL            = 'https://oauth2.googleapis.com/token';
	const INSPECT_URL          = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';
	const INDEXING_PUBLISH_URL = 'https://indexing.googleapis.com/v3/urlNotifications:publish';

	/**
	 * Check whether GSC property & service account JSON are configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		$property = trim( (string) get_option( 'gawao_audit_gsc_property', '' ) );
		$sa       = $this->get_service_account();
		return '' !== $property && ! empty( $sa['client_email'] ) && ! empty( $sa['private_key'] );
	}

	/**
	 * Return decoded Service Account JSON array or empty array.
	 *
	 * @return array<string, mixed>
	 */
	public function get_service_account() {
		$raw = get_option( 'gawao_audit_gsc_sa_json', '' );
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Normalize a GSC property string (URL-prefix properties require a trailing slash for URL Inspection API).
	 *
	 * @param string $property Raw property string.
	 * @return string
	 */
	public function normalize_property( $property ) {
		$property = trim( (string) $property );
		if ( '' === $property ) {
			return '';
		}
		if ( 0 === stripos( $property, 'sc-domain:' ) ) {
			$domain = trim( substr( $property, strlen( 'sc-domain:' ) ) );
			$domain = preg_replace( '#^https?://#i', '', $domain );
			$domain = rtrim( $domain, '/' );
			return 'sc-domain:' . strtolower( $domain );
		}
		if ( preg_match( '#^https?://#i', $property ) ) {
			return trailingslashit( $property );
		}
		return $property;
	}

	/**
	 * Get configured GSC property (e.g. "sc-domain:gawao.com" or "https://gawao.com/").
	 *
	 * @return string
	 */
	public function get_property() {
		return $this->normalize_property( (string) get_option( 'gawao_audit_gsc_property', '' ) );
	}

	/**
	 * Extract bare host (without www.) from a GSC property string for matching.
	 *
	 * @param string $property GSC property.
	 * @return string
	 */
	private function extract_property_host( $property ) {
		$property = $this->normalize_property( $property );
		if ( 0 === strpos( $property, 'sc-domain:' ) ) {
			$host = substr( $property, strlen( 'sc-domain:' ) );
		} else {
			$p    = wp_parse_url( $property );
			$host = isset( $p['host'] ) ? (string) $p['host'] : '';
		}
		return strtolower( preg_replace( '/^www\./i', '', trim( $host, '/' ) ) );
	}

	/**
	 * Fetch exact verified properties accessible to this Service Account via sites.list API.
	 *
	 * @param string $token OAuth2 Bearer token.
	 * @return array<int, array{siteUrl: string, permissionLevel: string}>
	 */
	public function list_verified_properties( $token ) {
		$resp = wp_remote_get(
			'https://searchconsole.googleapis.com/webmasters/v3/sites',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
				),
			)
		);
		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			return array();
		}
		$body    = json_decode( wp_remote_retrieve_body( $resp ), true );
		$entries = isset( $body['siteEntry'] ) && is_array( $body['siteEntry'] ) ? $body['siteEntry'] : array();
		$out     = array();
		foreach ( $entries as $e ) {
			if ( ! empty( $e['siteUrl'] ) ) {
				$out[] = array(
					'siteUrl'         => (string) $e['siteUrl'],
					'permissionLevel' => isset( $e['permissionLevel'] ) ? (string) $e['permissionLevel'] : '',
				);
			}
		}
		return $out;
	}

	/**
	 * Find the best matching verified property for a target property/host from sites.list.
	 *
	 * @param string $desired_property Configured property.
	 * @param array  $sites            Result of list_verified_properties().
	 * @return array{siteUrl: string, permissionLevel: string}|null
	 */
	private function find_matching_site_entry( $desired_property, array $sites ) {
		if ( empty( $sites ) ) {
			return null;
		}
		$desired_norm = $this->normalize_property( $desired_property );
		foreach ( $sites as $s ) {
			if ( $s['siteUrl'] === $desired_norm ) {
				return $s;
			}
		}
		// Match same bare host (prefer siteOwner / siteFullUser, and prefer sc-domain over URL-prefix)
		$target_host = $this->extract_property_host( $desired_norm );
		if ( '' === $target_host ) {
			$home_host   = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
			$target_host = strtolower( preg_replace( '/^www\./i', '', (string) $home_host ) );
		}
		$matches = array();
		foreach ( $sites as $s ) {
			if ( $this->extract_property_host( $s['siteUrl'] ) === $target_host ) {
				$matches[] = $s;
			}
		}
		if ( empty( $matches ) ) {
			return null;
		}
		usort(
			$matches,
			function( $a, $b ) {
				$perm_rank = array( 'siteOwner' => 0, 'siteFullUser' => 1, 'siteRestrictedUser' => 2 );
				$ra        = isset( $perm_rank[ $a['permissionLevel'] ] ) ? $perm_rank[ $a['permissionLevel'] ] : 9;
				$rb        = isset( $perm_rank[ $b['permissionLevel'] ] ) ? $perm_rank[ $b['permissionLevel'] ] : 9;
				if ( $ra !== $rb ) {
					return $ra - $rb;
				}
				$da = ( 0 === strpos( $a['siteUrl'], 'sc-domain:' ) ) ? 0 : 1;
				$db = ( 0 === strpos( $b['siteUrl'], 'sc-domain:' ) ) ? 0 : 1;
				return $da - $db;
			}
		);
		return $matches[0];
	}

	/**
	 * Normalize a URL's percent-encoding to RFC 3986 UPPERCASE hex (e.g. %e0%b8%aa -> %E0%B8%AA).
	 * Google's URL Inspection API performs a case-sensitive lookup against RFC 3986 uppercase-encoded URLs;
	 * WordPress outputs lowercase hex which otherwise causes false "URL is unknown to Google" on Thai/Unicode slugs.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public function canonicalize_url_encoding( $url ) {
		$parsed = wp_parse_url( (string) $url );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
			return preg_replace_callback(
				'/%[0-9a-f]{2}/',
				function( $m ) {
					return strtoupper( $m[0] );
				},
				(string) $url
			);
		}

		$scheme = isset( $parsed['scheme'] ) ? strtolower( $parsed['scheme'] ) : 'https';
		$host   = strtolower( $parsed['host'] );
		$port   = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
		$path   = isset( $parsed['path'] ) ? $parsed['path'] : '/';

		// Encode each path segment cleanly (avoids double-encoding while forcing uppercase RFC 3986 hex)
		$segments = explode( '/', $path );
		$encoded  = array();
		foreach ( $segments as $seg ) {
			$encoded[] = rawurlencode( rawurldecode( $seg ) );
		}
		$norm_path = implode( '/', $encoded );

		$query = '';
		if ( isset( $parsed['query'] ) && '' !== $parsed['query'] ) {
			$query = '?' . preg_replace_callback(
				'/%[0-9a-f]{2}/',
				function( $m ) {
					return strtoupper( $m[0] );
				},
				$parsed['query']
			);
		}

		return $scheme . '://' . $host . $port . $norm_path . $query;
	}

	/**
	 * Build canonical public inspection URL for a post (maps host to GSC domain & uppercases RFC 3986 percent-encoding).
	 *
	 * @param int    $post_id          Post ID.
	 * @param string $override_property Optional explicit GSC property.
	 * @return string
	 */
	public function get_post_inspection_url( $post_id, $override_property = '' ) {
		$permalink = (string) get_permalink( $post_id );
		if ( '' === $permalink ) {
			return '';
		}
		$property = '' !== $override_property ? $this->normalize_property( $override_property ) : $this->get_property();
		if ( '' === $property ) {
			return $this->canonicalize_url_encoding( $permalink );
		}

		// If property is sc-domain:example.com or https://example.com/, align scheme+host when running on staging/local
		$target_base = '';
		if ( strpos( $property, 'sc-domain:' ) === 0 ) {
			$domain      = trim( substr( $property, strlen( 'sc-domain:' ) ) );
			$target_base = 'https://' . rtrim( $domain, '/' );
		} elseif ( preg_match( '#^https?://#i', $property ) ) {
			$p           = wp_parse_url( $property );
			$target_base = ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? '' );
		}

		if ( '' !== $target_base ) {
			$parsed = wp_parse_url( $permalink );
			$path   = isset( $parsed['path'] ) ? $parsed['path'] : '/';
			$query  = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';
			return $this->canonicalize_url_encoding( rtrim( $target_base, '/' ) . $path . $query );
		}

		return $this->canonicalize_url_encoding( $permalink );
	}

	/**
	 * Build 1-click Google Search Console URL Inspection deep link.
	 *
	 * @param string $url Target URL.
	 * @return string
	 */
	public function get_gsc_deeplink( $url ) {
		$property = $this->get_property();
		if ( '' === $property ) {
			return 'https://search.google.com/search-console';
		}
		return 'https://search.google.com/search-console/inspect?resource_id=' . rawurlencode( $property ) . '&id=' . rawurlencode( $url );
	}

	/**
	 * Base64URL encode helper.
	 *
	 * @param string $data Raw bytes.
	 * @return string
	 */
	private function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Acquire OAuth2 access token via Service Account JWT (cached 50 min per scope).
	 *
	 * @param bool       $force_refresh Bypass transient cache.
	 * @param array|null $override_sa   Optional decoded Service Account array for testing unsaved credentials.
	 * @param string     $scope         OAuth scope (defaults to webmasters.readonly).
	 * @return string|WP_Error
	 */
	public function get_access_token( $force_refresh = false, $override_sa = null, $scope = self::SCOPE_READONLY ) {
		$transient_key  = ( self::SCOPE_INDEXING === $scope ) ? 'gawao_audit_indexing_token' : 'gawao_audit_gsc_token';
		$using_override = is_array( $override_sa );
		if ( ! $force_refresh && ! $using_override ) {
			$cached = get_transient( $transient_key );
			if ( is_string( $cached ) && '' !== $cached ) {
				return $cached;
			}
		}

		if ( ! function_exists( 'openssl_sign' ) ) {
			return new WP_Error( 'no_openssl', 'PHP OpenSSL extension is required for Google Service Account JWT signing.' );
		}

		$sa = $using_override ? $override_sa : $this->get_service_account();
		if ( empty( $sa['client_email'] ) || empty( $sa['private_key'] ) ) {
			return new WP_Error( 'missing_sa', 'Google Service Account JSON is not configured.' );
		}

		$now     = time();
		$header  = $this->base64url_encode( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$payload = $this->base64url_encode(
			wp_json_encode(
				array(
					'iss'   => $sa['client_email'],
					'scope' => $scope,
					'aud'   => self::TOKEN_URL,
					'iat'   => $now,
					'exp'   => $now + 3600,
				)
			)
		);

		$signing_input = $header . '.' . $payload;
		$signature     = '';
		$signed        = @openssl_sign( $signing_input, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256 );
		if ( ! $signed ) {
			return new WP_Error( 'jwt_sign_failed', 'Failed to sign JWT with Service Account private key. Please verify the JSON key.' );
		}

		$jwt      = $signing_input . '.' . $this->base64url_encode( $signature );
		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $jwt,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || empty( $body['access_token'] ) ) {
			$err = isset( $body['error_description'] ) ? $body['error_description'] : ( $body['error'] ?? 'HTTP ' . $code );
			return new WP_Error( 'token_error', 'Google OAuth error: ' . $err );
		}

		if ( ! $using_override ) {
			set_transient( $transient_key, $body['access_token'], 50 * MINUTE_IN_SECONDS );
		}
		return $body['access_token'];
	}

	/**
	 * Test GSC credentials and property access (accepts unsaved form inputs too).
	 *
	 * @param string $override_property Optional unsaved GSC property URL.
	 * @param string $override_sa_json  Optional unsaved Service Account JSON.
	 * @return array{ok: bool, message: string}
	 */
	public function test_connection( $override_property = '', $override_sa_json = '' ) {
		$property = '' !== trim( (string) $override_property )
			? $this->normalize_property( $override_property )
			: $this->get_property();
		if ( '' === $property ) {
			return array( 'ok' => false, 'message' => 'Please enter your GSC Property URL first (e.g. sc-domain:gawao.com or https://gawao.com/).' );
		}

		$override_sa = null;
		if ( '' !== trim( (string) $override_sa_json ) ) {
			$decoded = json_decode( trim( (string) $override_sa_json ), true );
			if ( ! is_array( $decoded ) || empty( $decoded['client_email'] ) || empty( $decoded['private_key'] ) ) {
				return array( 'ok' => false, 'message' => 'Invalid Service Account JSON. Make sure it contains client_email and private_key.' );
			}
			$override_sa = $decoded;
		}

		$token = $this->get_access_token( true, $override_sa );
		if ( is_wp_error( $token ) ) {
			return array( 'ok' => false, 'message' => $token->get_error_message() );
		}

		// Check exact properties registered under this Service Account via sites.list
		$sites       = $this->list_verified_properties( $token );
		$matched     = $this->find_matching_site_entry( $property, $sites );
		$detected    = '';
		$perm_notice = '';
		if ( $matched ) {
			if ( $matched['siteUrl'] !== $property ) {
				$property = $matched['siteUrl'];
				$detected = $matched['siteUrl'];
			}
			if ( 'siteRestrictedUser' === $matched['permissionLevel'] ) {
				$perm_notice = ' (Note: Permission is Restricted — upgrade to Full/Owner in Search Console for URL Inspection API)';
			}
		}

		$endpoint = 'https://searchconsole.googleapis.com/webmasters/v3/sites/' . rawurlencode( $property ) . '/searchAnalytics/query';
		$resp     = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'startDate'  => gmdate( 'Y-m-d', time() - 7 * DAY_IN_SECONDS ),
						'endDate'    => gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ),
						'dimensions' => array( 'page' ),
						'rowLimit'   => 1,
					)
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return array( 'ok' => false, 'message' => $resp->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $resp );
		if ( 200 !== $code ) {
			$body  = json_decode( wp_remote_retrieve_body( $resp ), true );
			$msg   = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
			$avail = array();
			foreach ( $sites as $s ) {
				$avail[] = $s['siteUrl'] . ' (' . $s['permissionLevel'] . ')';
			}
			if ( ! empty( $avail ) ) {
				$msg .= ' — Accessible properties: ' . implode( ', ', $avail );
			}
			return array( 'ok' => false, 'message' => 'GSC API error: ' . $msg );
		}

		$msg = 'Connected to Google Search Console (' . $property . ') successfully!' . $perm_notice;
		if ( '' !== $detected ) {
			$msg = 'Connected! Auto-matched exact GSC property: ' . $detected . ' (click Save Settings to keep it).' . $perm_notice;
		}
		return array(
			'ok'                => true,
			'message'           => $msg,
			'detected_property' => $property,
		);
	}

	/**
	 * Fetch 28-day search analytics for all pages and sync into DB for published posts.
	 *
	 * @param int $days Number of days (default 28).
	 * @return array|WP_Error Summary stats.
	 */
	public function sync_analytics_to_db( $days = 28 ) {
		$property = $this->get_property();
		if ( '' === $property ) {
			return new WP_Error( 'no_property', 'GSC Property URL is not configured.' );
		}

		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$days     = max( 7, min( 90, absint( $days ) ) );
		$endpoint = 'https://searchconsole.googleapis.com/webmasters/v3/sites/' . rawurlencode( $property ) . '/searchAnalytics/query';
		$resp     = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'startDate'  => gmdate( 'Y-m-d', time() - ( $days + 2 ) * DAY_IN_SECONDS ),
						'endDate'    => gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ),
						'dimensions' => array( 'page' ),
						'rowLimit'   => 25000,
					)
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = wp_remote_retrieve_response_code( $resp );
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( 200 !== $code ) {
			$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'gsc_analytics_error', 'GSC Analytics error: ' . $msg );
		}

		// Map normalized URL path -> metrics
		$by_path = array();
		if ( ! empty( $body['rows'] ) && is_array( $body['rows'] ) ) {
			foreach ( $body['rows'] as $row ) {
				$page_url = isset( $row['keys'][0] ) ? (string) $row['keys'][0] : '';
				if ( '' === $page_url ) {
					continue;
				}
				$norm = $this->normalize_path( $page_url );
				if ( ! isset( $by_path[ $norm ] ) ) {
					$by_path[ $norm ] = array(
						'clicks'      => 0,
						'impressions' => 0,
						'ctr'         => 0.0,
						'position'    => 0.0,
					);
				}
				$clicks               = (int) round( (float) ( $row['clicks'] ?? 0 ) );
				$impressions          = (int) round( (float) ( $row['impressions'] ?? 0 ) );
				$by_path[ $norm ]['clicks']      += $clicks;
				$by_path[ $norm ]['impressions'] += $impressions;
				$by_path[ $norm ]['position']     = (float) ( $row['position'] ?? 0 );
			}
			foreach ( $by_path as $k => $v ) {
				$by_path[ $k ]['ctr'] = $v['impressions'] > 0 ? ( $v['clicks'] / $v['impressions'] ) : 0.0;
			}
		}

		// Sync against all published posts & pages
		global $wpdb;
		$post_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post', 'page') AND post_status = 'publish'" );
		$now      = current_time( 'mysql' );
		$matched  = 0;

		foreach ( $post_ids as $pid ) {
			$pid  = (int) $pid;
			$url  = $this->get_post_inspection_url( $pid );
			$norm = $this->normalize_path( $url );
			$m    = isset( $by_path[ $norm ] ) ? $by_path[ $norm ] : array(
				'clicks'      => 0,
				'impressions' => 0,
				'ctr'         => 0.0,
				'position'    => 0.0,
			);
			if ( $m['impressions'] > 0 || $m['clicks'] > 0 ) {
				$matched++;
			}
			Gawao_Audit_Repository::upsert(
				$pid,
				array(
					'url'             => $url,
					'clicks_28d'      => $m['clicks'],
					'impressions_28d' => $m['impressions'],
					'ctr_28d'         => $m['ctr'],
					'position_28d'    => $m['position'],
					'analytics_at'    => $now,
				)
			);
		}

		update_option( 'gawao_audit_last_analytics_sync', $now, false );

		return array(
			'total_posts'   => count( $post_ids ),
			'gsc_rows'      => isset( $body['rows'] ) ? count( $body['rows'] ) : 0,
			'matched_posts' => $matched,
			'synced_at'     => $now,
		);
	}

	/**
	 * Track daily URL Inspection API usage safely under Google's 2,000/day limit.
	 *
	 * @return int
	 */
	public function get_today_quota_used() {
		$key = 'gawao_audit_quota_' . gmdate( 'Y-m-d' );
		return (int) get_transient( $key );
	}

	/**
	 * Increment daily URL Inspection quota counter.
	 */
	private function increment_quota() {
		$key  = 'gawao_audit_quota_' . gmdate( 'Y-m-d' );
		$used = (int) get_transient( $key );
		set_transient( $key, $used + 1, DAY_IN_SECONDS );
	}

	/**
	 * Inspect a single post via GSC URL Inspection API and save result to DB.
	 *
	 * @param int $post_id Post ID.
	 * @return array|WP_Error
	 */
	public function inspect_post( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || 'publish' !== get_post_status( $post_id ) ) {
			return new WP_Error( 'invalid_post', 'Post must be published to inspect.' );
		}
		if ( Gawao_Audit_Repository::is_post_in_inactive_language( $post_id ) ) {
			return new WP_Error( 'inactive_language', 'Skipped: this post belongs to a disabled Polylang language and is not public yet.' );
		}

		$daily_cap = min( 1900, max( 10, absint( get_option( 'gawao_audit_daily_quota_cap', 500 ) ) ) );
		if ( $this->get_today_quota_used() >= $daily_cap ) {
			return new WP_Error( 'quota_reached', 'Daily URL Inspection quota limit (' . $daily_cap . ') reached. Try again tomorrow.' );
		}

		$property = $this->get_property();
		if ( '' === $property ) {
			return new WP_Error( 'no_property', 'GSC Property URL is not configured.' );
		}

		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$url  = $this->get_post_inspection_url( $post_id, $property );
		$resp = $this->call_inspect_api( $token, $url, $property );

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );

		// Auto-heal siteUrl mismatch (e.g. sc-domain:gawao.com vs https://gawao.com/ or www vs non-www) via sites.list
		if ( 403 === $code || 400 === $code ) {
			$sites   = $this->list_verified_properties( $token );
			$matched = $this->find_matching_site_entry( $property, $sites );
			if ( $matched && $matched['siteUrl'] !== $property ) {
				$alt_property = $matched['siteUrl'];
				$alt_url      = $this->get_post_inspection_url( $post_id, $alt_property );
				$retry_resp   = $this->call_inspect_api( $token, $alt_url, $alt_property );
				if ( ! is_wp_error( $retry_resp ) && 200 === (int) wp_remote_retrieve_response_code( $retry_resp ) ) {
					$property = $alt_property;
					$url      = $alt_url;
					$code     = 200;
					$body     = json_decode( wp_remote_retrieve_body( $retry_resp ), true );
					update_option( 'gawao_audit_gsc_property', $property, false );
				}
			}

			if ( 200 !== $code ) {
				$msg   = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
				$avail = array();
				foreach ( $sites as $s ) {
					$avail[] = $s['siteUrl'] . ' (' . $s['permissionLevel'] . ')';
				}
				$detail = ' [siteUrl=' . $property . ', url=' . $url . ']';
				if ( ! empty( $avail ) ) {
					$detail .= ' | Accessible in GSC: ' . implode( ', ', $avail );
				} else {
					$detail .= ' | No properties found for this Service Account in GSC.';
				}
				return new WP_Error( 'inspect_permission_error', 'URL Inspection error: ' . $msg . $detail );
			}
		}

		if ( 200 !== $code ) {
			$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'inspect_error', 'URL Inspection error: ' . $msg );
		}

		$this->increment_quota();

		$idx            = isset( $body['inspectionResult']['indexStatusResult'] ) ? $body['inspectionResult']['indexStatusResult'] : array();
		$verdict        = isset( $idx['verdict'] ) ? sanitize_text_field( $idx['verdict'] ) : 'NEUTRAL';
		$coverage_state = isset( $idx['coverageState'] ) ? sanitize_text_field( $idx['coverageState'] ) : '';
		$indexing_state = isset( $idx['indexingState'] ) ? sanitize_text_field( $idx['indexingState'] ) : '';
		$google_canon   = isset( $idx['googleCanonical'] ) ? esc_url_raw( $idx['googleCanonical'] ) : '';
		$last_crawl_raw = isset( $idx['lastCrawlTime'] ) ? (string) $idx['lastCrawlTime'] : '';
		$last_crawl_sql = null;
		if ( '' !== $last_crawl_raw ) {
			$ts = strtotime( $last_crawl_raw );
			if ( $ts ) {
				$last_crawl_sql = gmdate( 'Y-m-d H:i:s', $ts );
			}
		}

		$now  = current_time( 'mysql' );
		$data = array(
			'url'              => $url,
			'index_verdict'    => $verdict,
			'coverage_state'   => $coverage_state,
			'indexing_state'   => $indexing_state,
			'last_crawl_time'  => $last_crawl_sql,
			'google_canonical' => $google_canon,
			'inspected_at'     => $now,
		);
		Gawao_Audit_Repository::upsert( $post_id, $data );

		return $data;
	}

	/**
	 * Low-level HTTP call to Google URL Inspection API.
	 *
	 * @param string $token    OAuth2 Bearer token.
	 * @param string $url      Page URL to inspect.
	 * @param string $property GSC property siteUrl.
	 * @return array|WP_Error
	 */
	private function call_inspect_api( $token, $url, $property ) {
		return wp_remote_post(
			self::INSPECT_URL,
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'inspectionUrl' => $url,
						'siteUrl'       => $property,
					)
				),
			)
		);
	}

	/**
	 * Inspect a batch of unchecked/stale published posts.
	 *
	 * @param int $limit Max URLs to inspect in this batch.
	 * @return array{inspected: int, errors: array<string>}
	 */
	public function inspect_stale_batch( $limit = 15 ) {
		$ids       = Gawao_Audit_Repository::get_stale_post_ids( $limit );
		$inspected = 0;
		$errors    = array();

		foreach ( $ids as $pid ) {
			$res = $this->inspect_post( $pid );
			if ( is_wp_error( $res ) ) {
				$errors[] = '#' . $pid . ': ' . $res->get_error_message();
				if ( in_array( $res->get_error_code(), array( 'quota_reached', 'token_error', 'inspect_permission_error' ), true ) ) {
					break;
				}
			} else {
				$inspected++;
			}
		}

		return array(
			'inspected' => $inspected,
			'errors'    => $errors,
		);
	}

	/**
	 * Track daily Google Web Search Indexing API usage safely under Google's 200/day limit.
	 *
	 * @return int
	 */
	public function get_today_indexing_quota_used() {
		$key = 'gawao_audit_idx_quota_' . gmdate( 'Y-m-d' );
		return (int) get_transient( $key );
	}

	/**
	 * Increment daily Indexing API quota counter.
	 */
	private function increment_indexing_quota() {
		$key  = 'gawao_audit_idx_quota_' . gmdate( 'Y-m-d' );
		$used = (int) get_transient( $key );
		set_transient( $key, $used + 1, DAY_IN_SECONDS );
	}

	/**
	 * Submit a single published post URL to Google Web Search Indexing API (URL_UPDATED).
	 * Requires Service Account Owner role in GSC + "Web Search Indexing API" enabled in GCP.
	 *
	 * @param int  $post_id          Post ID.
	 * @param bool $respect_cooldown Enforce cooldown window when called from auto-submit cron.
	 * @return array<string, mixed>|WP_Error
	 */
	public function submit_post_for_indexing( $post_id, $respect_cooldown = false ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || 'publish' !== get_post_status( $post_id ) ) {
			return new WP_Error( 'invalid_post', 'Only published posts can be submitted for indexing.' );
		}
		if ( Gawao_Audit_Repository::is_post_in_inactive_language( $post_id ) ) {
			return new WP_Error( 'inactive_language', 'Skipped: this post belongs to a disabled Polylang language and is not public yet.' );
		}

		$robots = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
			return new WP_Error( 'post_noindex', 'This post is set to noindex. Remove noindex before submitting to Google.' );
		}

		$daily_cap = min( 190, max( 1, absint( get_option( 'gawao_audit_daily_submit_cap', 30 ) ) ) );
		if ( $this->get_today_indexing_quota_used() >= $daily_cap ) {
			return new WP_Error( 'submit_quota_reached', 'Daily Indexing API limit (' . $daily_cap . ') reached. Try again tomorrow.' );
		}

		if ( $respect_cooldown ) {
			$cooldown_days = max( 1, absint( get_option( 'gawao_audit_submit_cooldown_days', 14 ) ) );
			$existing      = Gawao_Audit_Repository::get_row( $post_id );
			if ( $existing && ! empty( $existing->index_submitted_at ) ) {
				$elapsed = time() - strtotime( $existing->index_submitted_at );
				if ( $elapsed < ( $cooldown_days * DAY_IN_SECONDS ) ) {
					return new WP_Error( 'submit_cooldown', 'URL was already submitted within the ' . $cooldown_days . '-day cooldown window.' );
				}
			}
		}

		$token = $this->get_access_token( false, null, self::SCOPE_INDEXING );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$url  = $this->get_post_inspection_url( $post_id );
		$resp = wp_remote_post(
			self::INDEXING_PUBLISH_URL,
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'url'  => $url,
						'type' => 'URL_UPDATED',
					)
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( 200 !== $code ) {
			$msg = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
			if ( 403 === $code ) {
				if ( false !== stripos( $msg, 'not been used' ) || false !== stripos( $msg, 'disabled' ) ) {
					$msg = 'Web Search Indexing API is not enabled in your Google Cloud project yet. Enable "Web Search Indexing API" in GCP Console first.';
				} else {
					$msg = 'Indexing API permission denied (' . $msg . '). Make sure the Service Account has Owner permission in Google Search Console.';
				}
				return new WP_Error( 'indexing_permission_error', $msg );
			}
			return new WP_Error( 'indexing_error', 'Indexing API error: ' . $msg );
		}

		$this->increment_indexing_quota();
		$now = current_time( 'mysql' );

		Gawao_Audit_Repository::upsert(
			$post_id,
			array(
				'url'                 => $url,
				'index_submitted_at'  => $now,
				'index_submit_status' => 'SUBMITTED',
			)
		);

		return array(
			'url'                 => $url,
			'index_submitted_at'  => $now,
			'index_submit_status' => 'SUBMITTED',
			'submit_quota_used'   => $this->get_today_indexing_quota_used(),
		);
	}

	/**
	 * Submit a safe batch of eligible unindexed posts to Google Indexing API.
	 *
	 * @param int $limit Max posts per batch.
	 * @return array{submitted: int, errors: array<string>}
	 */
	public function auto_submit_unindexed_batch( $limit = 10 ) {
		$daily_cap     = min( 190, max( 1, absint( get_option( 'gawao_audit_daily_submit_cap', 30 ) ) ) );
		$remaining     = max( 0, $daily_cap - $this->get_today_indexing_quota_used() );
		$cooldown_days = max( 1, absint( get_option( 'gawao_audit_submit_cooldown_days', 14 ) ) );

		if ( $remaining <= 0 ) {
			return array( 'submitted' => 0, 'errors' => array() );
		}

		$batch_cap = min( $remaining, max( 1, absint( $limit ) ) );
		$ids       = Gawao_Audit_Repository::get_unindexed_submit_candidates( $batch_cap, $cooldown_days );
		$submitted = 0;
		$errors    = array();

		foreach ( $ids as $pid ) {
			$res = $this->submit_post_for_indexing( $pid, true );
			if ( is_wp_error( $res ) ) {
				$errors[] = '#' . $pid . ': ' . $res->get_error_message();
				if ( in_array( $res->get_error_code(), array( 'submit_quota_reached', 'token_error', 'indexing_permission_error' ), true ) ) {
					break;
				}
			} else {
				$submitted++;
			}
		}

		return array(
			'submitted' => $submitted,
			'errors'    => $errors,
		);
	}

	/**
	 * Normalize URL path for reliable matching across www/non-www/trailing slashes.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function normalize_path( $url ) {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$path = rawurldecode( $path );
		$path = '/' . trim( strtolower( $path ), '/' );
		return $path;
	}
}
