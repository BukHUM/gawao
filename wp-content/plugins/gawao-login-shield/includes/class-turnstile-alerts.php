<?php
/**
 * Gawao Login Shield & 2FA — Cloudflare Turnstile, Instant Telegram/Email Alerts & 1-Click Migration
 *
 * - Optional Cloudflare Turnstile on Login & Lost Password forms (`0 bytes` on public frontend pages,
 *   with optional fail-open if Cloudflare API times out).
 * - Optional Instant Telegram Bot Push Alerts & Email Alerts on Successful Administrator Login and IP Lockout,
 *   plus 1-Click "Send Test Telegram Alert" button.
 * - Non-destructive 1-Click Migration from WPS Hide Login (`whl_page`) and Limit Login Attempts Reloaded (`limit_login_*`).
 *
 * @package Gawao_Login_Shield
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Login_Shield_Turnstile_Alerts {

	/**
	 * Track whether Turnstile token has already been verified during the current request.
	 *
	 * @var bool
	 */
	private static $turnstile_verified_this_request = false;

	/**
	 * Boot Turnstile login hooks, security alert listeners, and admin AJAX actions.
	 *
	 * @return void
	 */
	public static function init() {
		// Cloudflare Turnstile hooks (strictly on wp-login.php — never loaded on public frontend!).
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'enqueue_login_turnstile' ) );
		add_action( 'login_form', array( __CLASS__, 'render_login_turnstile_widget' ) );
		add_action( 'lostpassword_form', array( __CLASS__, 'render_lostpassword_turnstile_widget' ) );
		add_filter( 'authenticate', array( __CLASS__, 'verify_login_turnstile' ), 22, 3 );
		add_action( 'lostpassword_post', array( __CLASS__, 'verify_lostpassword_turnstile' ), 10, 1 );

		// Security Alert listeners (Telegram Bot Push & Email).
		add_action( 'gawao_login_shield_admin_login', array( __CLASS__, 'on_admin_login_alert' ), 10, 2 );
		add_action( 'gawao_login_shield_ip_locked', array( __CLASS__, 'on_ip_lockout_alert' ), 10, 5 );

		// Admin AJAX endpoints.
		if ( is_admin() ) {
			add_action( 'wp_ajax_gls_test_telegram', array( __CLASS__, 'ajax_test_telegram' ) );
			add_action( 'wp_ajax_gls_migrate_legacy', array( __CLASS__, 'ajax_migrate_legacy' ) );
		}
	}

	/**
	 * Check whether Cloudflare Turnstile is configured and active.
	 *
	 * @return bool
	 */
	public static function is_turnstile_active() {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return false;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['turnstile_enabled'] ) {
			return false;
		}
		$site_key   = trim( (string) $settings['turnstile_site_key'] );
		$secret_key = trim( (string) $settings['turnstile_secret_key'] );
		return ( '' !== $site_key && '' !== $secret_key );
	}

	/**
	 * Coexistence check: return true if Gawao Theme already renders Turnstile on `login_form`.
	 *
	 * @return bool
	 */
	private static function theme_renders_login_turnstile() {
		if ( function_exists( 'gawao_sec_turnstile_is_configured' ) && gawao_sec_turnstile_is_configured() ) {
			if ( '1' === (string) get_option( 'gawao_sec_turnstile_login', '1' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Enqueue Cloudflare Turnstile JS ONLY on `wp-login.php` when active.
	 *
	 * @return void
	 */
	public static function enqueue_login_turnstile() {
		if ( ! self::is_turnstile_active() ) {
			return;
		}
		wp_enqueue_script(
			'gawao-login-shield-turnstile',
			'https://challenges.cloudflare.com/turnstile/v0/api.js',
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			true
		);
	}

	/**
	 * Render Cloudflare Turnstile widget inside `login_form`.
	 *
	 * @return void
	 */
	public static function render_login_turnstile_widget() {
		if ( ! self::is_turnstile_active() || self::theme_renders_login_turnstile() ) {
			return;
		}
		self::output_turnstile_div( 'login' );
	}

	/**
	 * Render Cloudflare Turnstile widget inside `lostpassword_form`.
	 *
	 * @return void
	 */
	public static function render_lostpassword_turnstile_widget() {
		if ( ! self::is_turnstile_active() ) {
			return;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['turnstile_lostpassword'] ) {
			return;
		}
		self::output_turnstile_div( 'lostpassword' );
	}

	/**
	 * Output the `<div class="cf-turnstile">` container and compact login-width adjustment CSS.
	 *
	 * @param string $action_name Turnstile action label.
	 * @return void
	 */
	private static function output_turnstile_div( $action_name ) {
		$settings = Gawao_Login_Shield::get_settings();
		$site_key = trim( (string) $settings['turnstile_site_key'] );
		$theme    = in_array( (string) $settings['turnstile_theme'], array( 'auto', 'light', 'dark' ), true )
			? (string) $settings['turnstile_theme']
			: 'auto';
		?>
		<style>#login{min-width:336px;}.gls-turnstile-wrap{margin:4px 0 16px;display:flex;justify-content:center;}</style>
		<div class="gls-turnstile-wrap">
			<div class="cf-turnstile"
				data-sitekey="<?php echo esc_attr( $site_key ); ?>"
				data-theme="<?php echo esc_attr( $theme ); ?>"
				data-action="<?php echo esc_attr( $action_name ); ?>"
				data-size="normal"></div>
		</div>
		<?php
	}

	/**
	 * Verify Turnstile token on `authenticate` (runs only on browser login POSTs).
	 *
	 * @param WP_User|WP_Error|null $user     Authenticated user or error.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public static function verify_login_turnstile( $user, $username, $password ) {
		if ( ! self::is_turnstile_active() || self::theme_renders_login_turnstile() || Gawao_Login_Shield::is_non_browser_auth() ) {
			return $user;
		}
		if ( '' === (string) $username && '' === (string) $password ) {
			return $user;
		}
		if ( ! Gawao_Login_Shield::is_login_request() ) {
			return $user;
		}
		// Skip if already blocked by IP lockout earlier in the filter chain.
		if ( $user instanceof WP_Error && in_array( 'gls_ip_locked', $user->get_error_codes(), true ) ) {
			return $user;
		}
		if ( self::$turnstile_verified_this_request ) {
			return $user;
		}

		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$check = self::verify_turnstile_token( $token );

		if ( ! $check['ok'] ) {
			return new WP_Error( $check['code'], esc_html( $check['message'] ) );
		}

		self::$turnstile_verified_this_request = true;
		return $user;
	}

	/**
	 * Verify Turnstile token on Lost Password form submission.
	 *
	 * @param WP_Error $errors Lost password validation errors object.
	 * @return void
	 */
	public static function verify_lostpassword_turnstile( $errors ) {
		if ( ! self::is_turnstile_active() || Gawao_Login_Shield::is_non_browser_auth() ) {
			return;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['turnstile_lostpassword'] ) {
			return;
		}

		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$check = self::verify_turnstile_token( $token );

		if ( ! $check['ok'] && ( $errors instanceof WP_Error ) ) {
			$errors->add( $check['code'], esc_html( $check['message'] ) );
		}
	}

	/**
	 * Validate a submitted `cf-turnstile-response` token against Cloudflare Siteverify API.
	 *
	 * @param string $token Submitted Turnstile response token.
	 * @return array{ok: bool, code: string, message: string}
	 */
	public static function verify_turnstile_token( $token ) {
		$settings   = Gawao_Login_Shield::get_settings();
		$secret_key = trim( (string) $settings['turnstile_secret_key'] );
		$fail_open  = ( '1' === (string) $settings['turnstile_fail_open'] );
		$token      = trim( (string) $token );

		if ( '' === $token ) {
			return array(
				'ok'      => false,
				'code'    => 'gls_turnstile_missing',
				'message' => Gawao_Login_Shield_I18n::t( 'err_turnstile_missing' ),
			);
		}

		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => $secret_key,
					'response' => $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			if ( $fail_open ) {
				return array(
					'ok'      => true,
					'code'    => '',
					'message' => '',
				);
			}
			return array(
				'ok'      => false,
				'code'    => 'gls_turnstile_failed',
				'message' => Gawao_Login_Shield_I18n::t( 'err_turnstile_failed' ),
			);
		}

		$body  = json_decode( wp_remote_retrieve_body( $response ), true );
		$is_ok = ( is_array( $body ) && ! empty( $body['success'] ) );

		if ( $is_ok ) {
			return array(
				'ok'      => true,
				'code'    => '',
				'message' => '',
			);
		}

		$err_codes = ( is_array( $body ) && ! empty( $body['error-codes'] ) && is_array( $body['error-codes'] ) )
			? array_map( 'sanitize_text_field', $body['error-codes'] )
			: array();

		if ( in_array( 'invalid-input-secret', $err_codes, true ) || in_array( 'missing-input-secret', $err_codes, true ) ) {
			$msg = Gawao_Login_Shield_I18n::t( 'err_turnstile_secret' );
		} else {
			$msg = Gawao_Login_Shield_I18n::t( 'err_turnstile_failed' );
		}

		return array(
			'ok'      => false,
			'code'    => 'gls_turnstile_failed',
			'message' => $msg,
		);
	}

	/**
	 * Send Telegram &/or Email notification on successful Administrator login.
	 *
	 * @param WP_User $user Authenticated administrator.
	 * @param string  $ip   Client IP address.
	 * @return void
	 */
	public static function on_admin_login_alert( $user, $ip ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['alert_on_admin_login'] ) {
			return;
		}

		$host      = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$ua        = Gawao_Login_Shield_Brute_Force::get_user_agent();
		$ua_short  = '' !== $ua ? substr( $ua, 0, 120 ) : 'Unknown';
		$timestamp = current_time( 'Y-m-d H:i:s' );
		$twofa_tag = Gawao_Login_Shield_TOTP::user_has_2fa( $user->ID ) ? 'Verified (TOTP 2FA)' : 'Standard Password';

		$message = "🛡️ Gawao Login Shield — Admin Login\n"
			. "Site: {$host}\n"
			. "Admin: {$user->user_login} (#{$user->ID})\n"
			. "Auth: {$twofa_tag}\n"
			. "IP: {$ip}\n"
			. "Time: {$timestamp}\n"
			. "Agent: {$ua_short}";

		if ( '1' === (string) $settings['telegram_enabled'] ) {
			self::send_telegram_message(
				$message,
				(string) $settings['telegram_bot_token'],
				(string) $settings['telegram_chat_id'],
				false
			);
		}

		if ( '1' === (string) $settings['email_alerts_enabled'] ) {
			$subject = sprintf( '[%s] Gawao Login Shield: Admin Login (%s)', $host, $user->user_login );
			self::send_email_alert( $subject, $message, $settings );
		}
	}

	/**
	 * Send Telegram &/or Email notification when an IP Brute-Force Lockout occurs.
	 *
	 * @param string $ip           Locked IP address.
	 * @param string $username     Target username probed.
	 * @param int    $attempts     Failed attempts count.
	 * @param int    $lockout_mins Lockout duration in minutes.
	 * @param bool   $instant_trap Whether triggered by instant non-existent `admin` trap.
	 * @return void
	 */
	public static function on_ip_lockout_alert( $ip, $username, $attempts, $lockout_mins, $instant_trap = false ) {
		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['alert_on_lockout'] ) {
			return;
		}

		$host      = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$ua        = Gawao_Login_Shield_Brute_Force::get_user_agent();
		$ua_short  = '' !== $ua ? substr( $ua, 0, 120 ) : 'Unknown';
		$timestamp = current_time( 'Y-m-d H:i:s' );
		$trigger   = $instant_trap
			? 'Instant Non-Existent "admin" Trap'
			: sprintf( '%d Failed Login Attempts', (int) $attempts );

		$message = "🚨 Gawao Login Shield — IP Brute-Force Lockout\n"
			. "Site: {$host}\n"
			. "Blocked IP: {$ip}\n"
			. "Probed User: {$username}\n"
			. "Trigger: {$trigger}\n"
			. "Lockout: {$lockout_mins} minutes\n"
			. "Time: {$timestamp}\n"
			. "Agent: {$ua_short}";

		if ( '1' === (string) $settings['telegram_enabled'] ) {
			self::send_telegram_message(
				$message,
				(string) $settings['telegram_bot_token'],
				(string) $settings['telegram_chat_id'],
				false
			);
		}

		if ( '1' === (string) $settings['email_alerts_enabled'] ) {
			$subject = sprintf( '[%s] Gawao Login Shield: IP Locked Out (%s)', $host, $ip );
			self::send_email_alert( $subject, $message, $settings );
		}
	}

	/**
	 * Dispatch a message via the Telegram Bot API (`api.telegram.org`).
	 *
	 * @param string $text      Plaintext notification message.
	 * @param string $bot_token Telegram Bot Token.
	 * @param string $chat_id   Telegram Chat / Channel ID.
	 * @param bool   $blocking  Whether to wait for response (false for fast live logins, true for admin test button).
	 * @return array{ok: bool, error: string}
	 */
	public static function send_telegram_message( $text, $bot_token, $chat_id, $blocking = false ) {
		$bot_token = trim( (string) $bot_token );
		$chat_id   = trim( (string) $chat_id );

		if ( '' === $bot_token || '' === $chat_id ) {
			return array(
				'ok'    => false,
				'error' => Gawao_Login_Shield_I18n::tr(
					'Please enter both Telegram Bot Token and Chat ID.',
					'กรุณากรอกทั้ง Telegram Bot Token และ Chat ID ให้ครบถ้วน'
				),
			);
		}

		if ( ! preg_match( '/^[0-9]{6,16}:[A-Za-z0-9_-]{25,60}$/', $bot_token ) ) {
			return array(
				'ok'    => false,
				'error' => Gawao_Login_Shield_I18n::tr(
					'Invalid Telegram Bot Token format (expected 123456789:ABCdef...).',
					'รูปแบบ Telegram Bot Token ไม่ถูกต้อง (ตัวอย่างที่ถูกต้อง: 123456789:ABCdef...)'
				),
			);
		}

		$endpoint = sprintf( 'https://api.telegram.org/bot%s/sendMessage', $bot_token );
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'  => $blocking ? 10 : 4,
				'blocking' => (bool) $blocking,
				'body'     => array(
					'chat_id'                  => $chat_id,
					'text'                     => $text,
					'disable_web_page_preview' => 'true',
				),
			)
		);

		if ( ! $blocking ) {
			return array(
				'ok'    => ! is_wp_error( $response ),
				'error' => is_wp_error( $response ) ? $response->get_error_message() : '',
			);
		}

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'error' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === $code && is_array( $body ) && ! empty( $body['ok'] ) ) {
			return array(
				'ok'    => true,
				'error' => '',
			);
		}

		$desc = ( is_array( $body ) && ! empty( $body['description'] ) )
			? sanitize_text_field( (string) $body['description'] )
			: sprintf( 'HTTP %d', $code );

		return array(
			'ok'    => false,
			'error' => $desc,
		);
	}

	/**
	 * Send optional Email security alert via `wp_mail()`.
	 *
	 * @param string              $subject  Email subject.
	 * @param string              $message  Email body.
	 * @param array<string,mixed> $settings Plugin settings.
	 * @return void
	 */
	private static function send_email_alert( $subject, $message, array $settings ) {
		$recipient = ! empty( $settings['email_alerts_recipient'] )
			? sanitize_email( (string) $settings['email_alerts_recipient'] )
			: sanitize_email( (string) get_option( 'admin_email' ) );

		if ( '' !== $recipient && is_email( $recipient ) ) {
			wp_mail( $recipient, $subject, $message );
		}
	}

	/**
	 * AJAX: 1-Click "Send Test Telegram Alert".
	 *
	 * @return void
	 */
	public static function ajax_test_telegram() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gls_admin_nonce', 'nonce' );

		$settings  = Gawao_Login_Shield::get_settings();
		$bot_token = isset( $_POST['bot_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['bot_token'] ) ) ) : '';
		$chat_id   = isset( $_POST['chat_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['chat_id'] ) ) ) : '';

		// Fall back to saved token if masked placeholder or blank was sent.
		if ( '' === $bot_token || 0 === strpos( $bot_token, '••••' ) ) {
			$bot_token = (string) $settings['telegram_bot_token'];
		}
		if ( '' === $chat_id ) {
			$chat_id = (string) $settings['telegram_chat_id'];
		}

		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$user = wp_get_current_user();
		$ip   = Gawao_Login_Shield_Brute_Force::get_client_ip();

		$test_msg = "✅ Gawao Login Shield & 2FA — Test Alert\n"
			. "Site: {$host}\n"
			. "Tested by: {$user->user_login}\n"
			. "IP: {$ip}\n"
			. 'Time: ' . current_time( 'Y-m-d H:i:s' ) . "\n"
			. 'Status: Instant Telegram alerts are working!';

		$result = self::send_telegram_message( $test_msg, $bot_token, $chat_id, true );

		if ( $result['ok'] ) {
			wp_send_json_success(
				array(
					'message' => Gawao_Login_Shield_I18n::tr(
						'Test Telegram alert delivered! Check your Telegram chat.',
						'ส่งข้อความทดสอบเข้า Telegram สำเร็จแล้ว! กรุณาตรวจสอบแชตของคุณ'
					),
				)
			);
		}

		wp_send_json_error(
			array(
				'message' => sprintf(
					Gawao_Login_Shield_I18n::tr(
						'Telegram API returned an error: %s',
						'ส่งไม่สำเร็จ (Telegram API แจ้งว่า: %s)'
					),
					$result['error']
				),
			),
			400
		);
	}

	/**
	 * Scan WordPress options for legacy WPS Hide Login (`whl_page`) and Limit Login Attempts Reloaded (`limit_login_*`) data.
	 *
	 * @return array<string,mixed>
	 */
	public static function scan_legacy_plugins() {
		$whl_page     = get_option( 'whl_page', false );
		$whl_slug     = ( false !== $whl_page && is_string( $whl_page ) ) ? Gawao_Login_Shield_Custom_URL::sanitize_login_slug( $whl_page ) : '';
		$has_wps_hide = ( '' !== $whl_slug );

		$llar_retries   = get_option( 'limit_login_allowed_retries', false );
		$llar_lock_sec  = get_option( 'limit_login_lockout_duration', false );
		$llar_whitelist = get_option( 'limit_login_whitelist', false );

		$has_llar = ( false !== $llar_retries || false !== $llar_lock_sec || ! empty( $llar_whitelist ) );

		$whitelist_count = 0;
		if ( is_array( $llar_whitelist ) ) {
			$whitelist_count = count( array_filter( $llar_whitelist ) );
		} elseif ( is_string( $llar_whitelist ) && '' !== trim( $llar_whitelist ) ) {
			$lines           = preg_split( '/[\r\n,]+/', trim( $llar_whitelist ) );
			$whitelist_count = is_array( $lines ) ? count( array_filter( $lines ) ) : 0;
		}

		return array(
			'has_any'         => ( $has_wps_hide || $has_llar ),
			'has_wps_hide'    => $has_wps_hide,
			'whl_slug'        => $whl_slug,
			'has_llar'        => $has_llar,
			'llar_retries'    => ( false !== $llar_retries ) ? max( 2, min( 100, (int) $llar_retries ) ) : null,
			'llar_lock_mins'  => ( false !== $llar_lock_sec ) ? max( 1, (int) round( ( (int) $llar_lock_sec ) / 60 ) ) : null,
			'llar_allow_cnt'  => $whitelist_count,
		);
	}

	/**
	 * AJAX: Non-destructive 1-Click Migration from WPS Hide Login & Limit Login Attempts Reloaded.
	 *
	 * @return void
	 */
	public static function ajax_migrate_legacy() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gls_admin_nonce', 'nonce' );

		$scan     = self::scan_legacy_plugins();
		$settings = Gawao_Login_Shield::get_settings();
		$imported = array();

		if ( $scan['has_wps_hide'] && '' !== $scan['whl_slug'] ) {
			$settings['custom_login_slug']    = $scan['whl_slug'];
			$settings['custom_login_enabled'] = '1';
			$imported[]                       = sprintf( 'WPS Hide Login slug "/%s/"', $scan['whl_slug'] );
		}

		if ( $scan['has_llar'] ) {
			if ( null !== $scan['llar_retries'] ) {
				$settings['max_attempts'] = (int) $scan['llar_retries'];
			}
			if ( null !== $scan['llar_lock_mins'] ) {
				$settings['lockout_duration_mins'] = (int) $scan['llar_lock_mins'];
			}

			$raw_wl = get_option( 'limit_login_whitelist', false );
			if ( ! empty( $raw_wl ) ) {
				$wl_lines = is_array( $raw_wl ) ? implode( "\n", $raw_wl ) : (string) $raw_wl;
				$merged   = trim( (string) $settings['ip_allowlist'] . "\n" . $wl_lines );
				$settings['ip_allowlist'] = Gawao_Login_Shield_Brute_Force::sanitize_allowlist( $merged );
			}

			$settings['lockout_enabled'] = '1';
			$imported[]                  = 'Limit Login Attempts Reloaded rules & IP allowlist';
		}

		if ( empty( $imported ) ) {
			wp_send_json_error(
				array(
					'message' => Gawao_Login_Shield_I18n::tr(
						'No WPS Hide Login or Limit Login Attempts Reloaded options were found in the database.',
						'ไม่พบข้อมูลการตั้งค่าของ WPS Hide Login หรือ Limit Login Attempts Reloaded ในฐานข้อมูล'
					),
				),
				404
			);
		}

		Gawao_Login_Shield::update_settings( $settings );

		wp_send_json_success(
			array(
				'imported'         => $imported,
				'custom_login_url' => Gawao_Login_Shield_Custom_URL::get_custom_login_url(),
				'message'          => sprintf(
					Gawao_Login_Shield_I18n::tr(
						'Successfully migrated: %s. You can now safely deactivate the legacy plugin(s)!',
						'นำเข้าการตั้งค่าสำเร็จ (%s) คุณสามารถปิดใช้งานปลั๊กอินตัวเก่าได้ทันที!'
					),
					implode( ' + ', $imported )
				),
			)
		);
	}
}
