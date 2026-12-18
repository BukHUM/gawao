<?php
/**
 * Zero-Cache-Impact REST API Endpoints for Gawao Cookie Consent (GDPR & PDPA):
 *   1. POST /wp-json/gawao-consent/v1/log  — Anonymized Proof-of-Consent Beacon Logger
 *   2. POST /wp-json/gawao-consent/v1/dsar — PDPA / GDPR Data Subject Rights Submission
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_REST {

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register `gawao-consent/v1` endpoints.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			'gawao-consent/v1',
			'/log',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_consent_log' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'gawao-consent/v1',
			'/dsar',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_dsar_submit' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle `navigator.sendBeacon` / `fetch` Proof-of-Consent event.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response
	 */
	public static function handle_consent_log( WP_REST_Request $request ) {
		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['consent_log_enabled'] ) {
			return new WP_REST_Response( array( 'logged' => false, 'reason' => 'disabled' ), 200 );
		}

		// Rate-limit: max 15 consent events per minute per daily-hashed IP
		$meta     = Gawao_Cookie_DB::get_anonymized_client_meta();
		$rate_key = 'gawao_cclog_' . $meta['raw_hash'];
		$hits     = (int) get_transient( $rate_key );
		if ( $hits >= 15 ) {
			return new WP_REST_Response( array( 'logged' => false, 'reason' => 'rate_limited' ), 429 );
		}
		set_transient( $rate_key, $hits + 1, MINUTE_IN_SECONDS );

		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$raw = $request->get_body();
			if ( is_string( $raw ) && '' !== $raw ) {
				$decoded = json_decode( $raw, true );
				if ( is_array( $decoded ) ) {
					$params = $decoded;
				}
			}
		}
		if ( ! is_array( $params ) ) {
			return new WP_REST_Response( array( 'logged' => false ), 400 );
		}

		$ok = Gawao_Cookie_DB::insert_consent_log( $params );

		$resp = new WP_REST_Response( array( 'logged' => $ok ), $ok ? 200 : 500 );
		$resp->header( 'Cache-Control', 'no-store, private' );
		return $resp;
	}

	/**
	 * Handle public Data Subject Rights Request (DSAR) submission.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response
	 */
	public static function handle_dsar_submit( WP_REST_Request $request ) {
		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['dsar_enabled'] ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'DSAR form is disabled.' ), 403 );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		// Anti-bot honeypot
		if ( ! empty( $params['website_hp'] ) ) {
			return new WP_REST_Response( array( 'ok' => true, 'reference' => 'DSAR-FILTERED' ), 200 );
		}

		// Rate-limit: max 3 DSAR requests per 15 minutes per IP hash
		$meta     = Gawao_Cookie_DB::get_anonymized_client_meta();
		$rate_key = 'gawao_dsar_rl_' . $meta['raw_hash'];
		$hits     = (int) get_transient( $rate_key );
		if ( $hits >= 3 ) {
			return new WP_REST_Response(
				array(
					'ok'      => false,
					'message' => 'Too many requests submitted recently. Please wait 15 minutes and try again.',
				),
				429
			);
		}

		$name    = isset( $params['name'] ) ? trim( sanitize_text_field( (string) $params['name'] ) ) : '';
		$email   = isset( $params['email'] ) ? trim( sanitize_email( (string) $params['email'] ) ) : '';
		$type    = isset( $params['request_type'] ) ? sanitize_key( (string) $params['request_type'] ) : '';
		$details = isset( $params['details'] ) ? trim( sanitize_textarea_field( (string) $params['details'] ) ) : '';
		$receipt = isset( $params['consent_receipt_id'] ) ? trim( sanitize_text_field( (string) $params['consent_receipt_id'] ) ) : '';
		$lang    = isset( $params['lang'] ) ? sanitize_key( (string) $params['lang'] ) : 'en';
		$confirm = ! empty( $params['verify_confirm'] );

		$valid_types = array_keys( Gawao_Cookie_I18n::get_dsar_request_types( 'en' ) );
		if ( '' === $name || ! is_email( $email ) || ! in_array( $type, $valid_types, true ) || ! $confirm ) {
			return new WP_REST_Response(
				array(
					'ok'      => false,
					'message' => ( 'th' === $lang )
						? 'กรุณากรอกชื่อ อีเมลที่ถูกต้อง เลือกประเภทสิทธิ และติ๊กยืนยันตัวตนให้ครบถ้วน'
						: 'Please provide your full name, a valid email address, request type, and confirmation check.',
				),
				400
			);
		}

		set_transient( $rate_key, $hits + 1, 15 * MINUTE_IN_SECONDS );

		// Optional native bridge to WordPress Tools -> Export / Erase Personal Data email confirmation
		$wp_request_id = 0;
		if ( '1' === (string) $settings['dsar_wp_core_bridge'] && function_exists( 'wp_create_user_request' ) ) {
			$core_action = '';
			if ( in_array( $type, array( 'access', 'portability' ), true ) ) {
				$core_action = 'export_personal_data';
			} elseif ( 'erasure' === $type ) {
				$core_action = 'remove_personal_data';
			}
			if ( '' !== $core_action ) {
				$req_id = wp_create_user_request( $email, $core_action, array(), 'pending' );
				if ( ! is_wp_error( $req_id ) && $req_id > 0 ) {
					$wp_request_id = (int) $req_id;
					if ( function_exists( 'wp_send_user_request' ) ) {
						wp_send_user_request( $wp_request_id );
					}
				}
			}
		}

		$created = Gawao_Cookie_DB::insert_dsar_request(
			array(
				'name'               => $name,
				'email'              => $email,
				'request_type'       => $type,
				'consent_receipt_id' => $receipt,
				'details'            => $details,
				'wp_request_id'      => $wp_request_id,
				'lang'               => $lang,
			)
		);

		if ( ! $created ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Could not record DSAR request.' ), 500 );
		}

		self::notify_dpo_on_dsar( $created['reference_code'], $name, $email, $type, $receipt, $details );

		$strings = Gawao_Cookie_I18n::get_frontend_strings( $lang );
		$msg     = str_replace( '{id}', $created['reference_code'], $strings['dsar_success'] );

		$resp = new WP_REST_Response(
			array(
				'ok'        => true,
				'reference' => $created['reference_code'],
				'message'   => $msg,
			),
			200
		);
		$resp->header( 'Cache-Control', 'no-store, private' );
		return $resp;
	}

	/**
	 * Send instant Email & optional Telegram alert to DPO when a new DSAR arrives.
	 *
	 * @param string $ref_code DSAR reference code.
	 * @param string $name     Requester name.
	 * @param string $email    Requester email.
	 * @param string $type     Request right slug.
	 * @param string $receipt  Consent receipt UUID.
	 * @param string $details  Additional context.
	 * @return void
	 */
	private static function notify_dpo_on_dsar( $ref_code, $name, $email, $type, $receipt, $details ) {
		$settings = Gawao_Cookie_Consent::get_settings();
		$site     = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$sla_days = max( 7, min( 90, absint( $settings['dsar_sla_days'] ) ) );
		$admin_u  = admin_url( 'admin.php?page=gawao-cookie-consent&tab=dsar' );

		if ( '1' === (string) $settings['dsar_email_notify'] ) {
			$to = sanitize_email( (string) $settings['dpo_email'] );
			if ( ! is_email( $to ) ) {
				$to = get_option( 'admin_email' );
			}
			if ( is_email( $to ) ) {
				$subject = sprintf( '[%s] New PDPA/GDPR DSAR Request (%s - %s)', $site, $ref_code, strtoupper( $type ) );
				$body    = implode(
					"\n",
					array(
						"A new Data Subject Rights Request (DSAR) was submitted on {$site}.",
						'',
						"Reference ID : {$ref_code}",
						"Right Type   : " . strtoupper( $type ),
						"Requester    : {$name} <{$email}>",
						"Consent ID   : " . ( $receipt ? $receipt : 'N/A' ),
						"Statutory SLA: Within {$sla_days} days",
						'',
						'Details:',
						$details ? $details : '(No additional details provided)',
						'',
						"Review & Process in WordPress Admin:\n{$admin_u}",
					)
				);
				wp_mail( $to, $subject, $body );
			}
		}

		if ( '1' === (string) $settings['dsar_telegram_enabled'] ) {
			$token   = trim( (string) $settings['dsar_telegram_bot_token'] );
			$chat_id = trim( (string) $settings['dsar_telegram_chat_id'] );
			if ( '' !== $token && '' !== $chat_id ) {
				$tg_text = sprintf(
					"🛡️ *New PDPA/GDPR DSAR Request*\nSite: %s\nRef: `%s`\nType: `%s`\nFrom: %s (%s)\nSLA: %d days",
					$site,
					$ref_code,
					strtoupper( $type ),
					$name,
					$email,
					$sla_days
				);
				wp_remote_post(
					'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage',
					array(
						'timeout'   => 5,
						'blocking'  => false,
						'body'      => array(
							'chat_id'    => $chat_id,
							'text'       => $tg_text,
							'parse_mode' => 'Markdown',
						),
					)
				);
			}
		}
	}
}
