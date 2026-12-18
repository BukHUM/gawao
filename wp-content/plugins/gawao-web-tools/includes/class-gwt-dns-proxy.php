<?php
/**
 * Gawao Web Tools — Lightweight DNS-over-HTTPS Fallback Proxy
 *
 * The primary DNSChecker engine runs 100% client-side in the visitor's browser
 * using Globalping physical probes (20+ countries) + Cloudflare/Google DoH.
 * This lightweight REST endpoint (`/wp-json/gawao-wt/v1/dns-check`) acts strictly
 * as an automatic fallback when a visitor's corporate firewall blocks direct external DoH calls.
 *
 * @package Gawao_Web_Tools
 * @since 1.8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_DNS_Proxy {

	/**
	 * Register REST route.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register `/wp-json/gawao-wt/v1/dns-check`.
	 */
	public static function register_routes() {
		register_rest_route(
			'gawao-wt/v1',
			'/dns-check',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'name' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'type' => array(
						'required'          => false,
						'default'           => 'A',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'ecs'  => array(
						'required'          => false,
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'callback'            => array( __CLASS__, 'handle_dns_query' ),
			)
		);
	}

	/**
	 * Sanitize and validate a domain name or PTR reverse name.
	 *
	 * @param string $raw Raw input.
	 * @return string Empty string if invalid.
	 */
	public static function clean_domain( $raw ) {
		$d = strtolower( trim( (string) $raw ) );
		$d = preg_replace( '#^[a-z]+://#i', '', $d );
		$d = preg_replace( '#/.*$#', '', $d );
		$d = preg_replace( '#:\d+$#', '', $d );
		$d = trim( $d, ". \t\n\r\0\x0B" );

		if ( '' === $d || strlen( $d ) > 253 ) {
			return '';
		}

		// Convert internationalized domain names if intl is loaded
		if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x20-\x7e]/', $d ) ) {
			$ascii = idn_to_ascii( $d, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );
			if ( is_string( $ascii ) && '' !== $ascii ) {
				$d = strtolower( $ascii );
			}
		}

		// Allow standard DNS labels including leading underscores for _dmarc / _dkim
		if ( ! preg_match( '/^[a-z0-9_][a-z0-9._-]{0,251}[a-z0-9]$/i', $d ) || false === strpos( $d, '.' ) ) {
			return '';
		}

		// Block internal/private hostnames
		if ( preg_match( '/\.(?:local|internal|lan|localhost)$/i', $d ) ) {
			return '';
		}

		return $d;
	}

	/**
	 * Execute a lightweight cached DoH query via Google or Cloudflare JSON DNS API.
	 *
	 * @param WP_REST_Request $req Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_dns_query( $req ) {
		$raw_name = (string) $req->get_param( 'name' );
		$type     = strtoupper( trim( (string) $req->get_param( 'type' ) ) );
		$ecs      = trim( (string) $req->get_param( 'ecs' ) );

		$allowed_types = array( 'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'CAA', 'SOA', 'SRV', 'PTR' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'A';
		}

		// If PTR and raw IPv4 passed, convert to in-addr.arpa
		if ( 'PTR' === $type && filter_var( $raw_name, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts    = array_reverse( explode( '.', $raw_name ) );
			$raw_name = implode( '.', $parts ) . '.in-addr.arpa';
		}

		$domain = self::clean_domain( $raw_name );
		if ( '' === $domain ) {
			return new WP_REST_Response(
				array(
					'ok'    => false,
					'error' => 'Invalid domain name.',
				),
				400
			);
		}

		if ( '' !== $ecs && ! preg_match( '/^\d{1,3}(?:\.\d{1,3}){3}\/\d{1,2}$/', $ecs ) ) {
			$ecs = '';
		}

		// Basic per-IP rate protection (max 60 fallback requests / min)
		$ip_hash = md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'anon' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$rl_key  = 'gwt_dns_rl_' . substr( $ip_hash, 0, 12 );
		$hits    = (int) get_transient( $rl_key );
		if ( $hits > 60 ) {
			return new WP_REST_Response(
				array(
					'ok'    => false,
					'error' => 'Rate limit exceeded. Please wait a moment.',
				),
				429
			);
		}
		set_transient( $rl_key, $hits + 1, 60 );

		$cache_key = 'gwt_dns_' . md5( $domain . '|' . $type . '|' . $ecs );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return rest_ensure_response( $cached );
		}

		$q_args = array(
			'name' => $domain,
			'type' => $type,
		);
		if ( '' !== $ecs ) {
			$q_args['edns_client_subnet'] = $ecs;
		}

		$url  = add_query_arg( $q_args, 'https://dns.google/resolve' );
		$t0   = microtime( true );
		$resp = wp_remote_get(
			$url,
			array(
				'timeout' => 6,
				'headers' => array( 'Accept' => 'application/dns-json' ),
			)
		);

		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			$cf_url = add_query_arg(
				array(
					'name' => $domain,
					'type' => $type,
				),
				'https://cloudflare-dns.com/dns-query'
			);
			$resp   = wp_remote_get(
				$cf_url,
				array(
					'timeout' => 6,
					'headers' => array( 'Accept' => 'application/dns-json' ),
				)
			);
		}

		$ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );
		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			return new WP_REST_Response(
				array(
					'ok'    => false,
					'error' => 'Upstream DoH unreachable.',
				),
				502
			);
		}

		$json = json_decode( wp_remote_retrieve_body( $resp ), true );
		$out  = array(
			'ok'     => true,
			'domain' => $domain,
			'type'   => $type,
			'ms'     => $ms,
			'data'   => is_array( $json ) ? $json : array(),
		);

		set_transient( $cache_key, $out, 20 );
		return rest_ensure_response( $out );
	}
}
