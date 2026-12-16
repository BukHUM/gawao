<?php
/**
 * Gawao Security Lite — Lightweight, Cache-Safe Security Suite Built into Gawao Theme
 *
 * Modules (all toggleable in Gawao - Theme > Theme Settings > Security):
 * 1. Login Brute-Force Lockout (Cloudflare-aware real IP, transient-based, zero extra DB tables)
 * 2. Block User Enumeration (?author=N + REST /wp/v2/users for guests)
 * 3. Cloudflare Turnstile on Login & Comments (zero cookies, never breaks Cloudflare CF=HIT)
 * 4. Opt-in TOTP 2FA (Google Authenticator RFC 6238 + 8 hashed backup codes + GAWAO_DISABLE_2FA)
 * 5. Telegram Login & Lockout Alerts (reuses Gawao Site Auditor bot if left blank)
 * 6. Lightweight Hardening (remove X-Powered-By, disable XML-RPC pingback, hide RSS generator)
 *
 * Emergency kill-switches (wp-config.php):
 *   define( 'GAWAO_DISABLE_SECURITY_LITE', true );
 *   define( 'GAWAO_DISABLE_2FA', true );
 *
 * @package Gawao
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'GAWAO_DISABLE_SECURITY_LITE' ) && GAWAO_DISABLE_SECURITY_LITE ) {
	return;
}

/**
 * Bilingual admin label helper (English default, Thai when admin locale is Thai).
 *
 * @param string $en English text.
 * @param string $th Thai text.
 * @return string
 */
function gawao_sec_t( $en, $th = '' ) {
	static $is_th = null;
	if ( null === $is_th ) {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_user_locale();
		$is_th  = ( 0 === strpos( (string) $locale, 'th' ) );
	}
	return ( '' !== $th && $is_th ) ? $th : $en;
}

/**
 * Get real visitor IP address (Cloudflare CF-Connecting-IP aware, safely validated).
 *
 * @return string
 */
function gawao_sec_get_client_ip() {
	$candidates = array();
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
		$candidates[] = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
	}
	if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$candidates[] = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}
	foreach ( $candidates as $ip ) {
		$ip = trim( $ip );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return $ip;
		}
	}
	return '0.0.0.0';
}

/**
 * Check if current request is a REST API / XML-RPC / WP-CLI / Application Password call
 * (so browser-only Turnstile / 2FA form fields never break REST API publishing pipelines!).
 *
 * @return bool
 */
function gawao_sec_is_non_browser_auth() {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return true;
	}
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		return true;
	}
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return true;
	}
	if ( ! empty( $_SERVER['PHP_AUTH_USER'] ) || ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
		return true;
	}
	return false;
}

/**
 * ============================================================================
 * 1. LIGHTWEIGHT HARDENING (XML-RPC 403 Block, X-Powered-By, Pingback, RSS)
 * ============================================================================
 */
function gawao_sec_block_xmlrpc_early() {
	if ( '1' !== (string) get_option( 'gawao_sec_block_xmlrpc', '1' ) ) {
		return;
	}
	// Remove RSD discovery link from HTML <head>
	remove_action( 'wp_head', 'rsd_link' );

	// Return HTTP 403 Forbidden immediately for ANY request to xmlrpc.php (GET, HEAD, POST, ?rsd)
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		if ( ! headers_sent() ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Robots-Tag: noindex, nofollow' );
		}
		exit( 'XML-RPC is disabled.' );
	}
}
add_action( 'init', 'gawao_sec_block_xmlrpc_early', 0 );

function gawao_sec_apply_hardening() {
	if ( '1' !== (string) get_option( 'gawao_sec_hardening', '1' ) ) {
		return;
	}

	// Hide PHP X-Powered-By header
	add_action( 'send_headers', function() {
		if ( ! headers_sent() && function_exists( 'header_remove' ) ) {
			@header_remove( 'X-Powered-By' );
		}
	}, 1 );

	// Remove X-Pingback header
	add_filter( 'wp_headers', function( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	} );

	// Disable XML-RPC pingback methods
	add_filter( 'xmlrpc_methods', function( $methods ) {
		unset( $methods['pingback.ping'] );
		unset( $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	} );

	// Remove WP version from RSS feeds & Site Kit generator meta tag
	add_filter( 'the_generator', '__return_empty_string' );
	add_filter( 'googlesitekit_generator', '__return_empty_string' );
}
add_action( 'init', 'gawao_sec_apply_hardening', 1 );

/**
 * ============================================================================
 * 2. BLOCK USER ENUMERATION (?author=N & REST /wp/v2/users for guests)
 * ============================================================================
 */
function gawao_sec_block_author_query() {
	if ( '1' !== (string) get_option( 'gawao_sec_block_enum', '1' ) ) {
		return;
	}
	if ( is_admin() || is_user_logged_in() ) {
		return;
	}
	if ( isset( $_GET['author'] ) && is_numeric( $_GET['author'] ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'gawao_sec_block_author_query', 1 );

function gawao_sec_hide_rest_users_for_guests( $endpoints ) {
	if ( '1' !== (string) get_option( 'gawao_sec_block_enum', '1' ) ) {
		return $endpoints;
	}
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'] );
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'gawao_sec_hide_rest_users_for_guests' );

/**
 * ============================================================================
 * 3. LOGIN BRUTE-FORCE LOCKOUT (Transient-based, Zero Extra DB Tables)
 * ============================================================================
 */
function gawao_sec_lockout_key( $ip ) {
	return 'gawao_sec_lock_' . md5( $ip );
}

function gawao_sec_attempts_key( $ip ) {
	return 'gawao_sec_fail_' . md5( $ip );
}

/**
 * Get active locked IPs list (prunes expired entries automatically).
 *
 * @return array<string, array{ip: string, until: int, user: string}>
 */
function gawao_sec_get_locked_ips() {
	$list = get_option( 'gawao_sec_locked_ips', array() );
	if ( ! is_array( $list ) ) {
		return array();
	}
	$now     = time();
	$cleaned = array();
	foreach ( $list as $k => $row ) {
		if ( ! empty( $row['until'] ) && (int) $row['until'] > $now ) {
			$cleaned[ $k ] = $row;
		}
	}
	if ( count( $cleaned ) !== count( $list ) ) {
		update_option( 'gawao_sec_locked_ips', $cleaned, false );
	}
	return $cleaned;
}

/**
 * Block authentication early if IP is locked out.
 */
function gawao_sec_check_lockout( $user, $username, $password ) {
	if ( '1' !== (string) get_option( 'gawao_sec_lockout_enabled', '1' ) ) {
		return $user;
	}
	if ( '' === (string) $username && '' === (string) $password ) {
		return $user;
	}

	$ip    = gawao_sec_get_client_ip();
	$until = (int) get_transient( gawao_sec_lockout_key( $ip ) );
	if ( $until > time() ) {
		$mins = max( 1, (int) ceil( ( $until - time() ) / 60 ) );
		return new WP_Error(
			'gawao_sec_locked',
			sprintf(
				/* translators: %d: minutes remaining */
				esc_html__( 'Too many failed login attempts. Please try again in %d minute(s).', 'gawao' ),
				$mins
			)
		);
	}
	return $user;
}
add_filter( 'authenticate', 'gawao_sec_check_lockout', 15, 3 );

/**
 * Track failed logins and lock IP once threshold is reached.
 *
 * @param string        $username Submitted username.
 * @param WP_Error|null $error    Authentication error object (WP 5.4+).
 */
function gawao_sec_on_login_failed( $username, $error = null ) {
	if ( '1' !== (string) get_option( 'gawao_sec_lockout_enabled', '1' ) ) {
		return;
	}
	// Do not penalize IP for Turnstile/2FA/already-locked errors
	if ( $error instanceof WP_Error ) {
		$skip_codes = array( 'gawao_turnstile_failed', 'gawao_sec_locked' );
		foreach ( $error->get_error_codes() as $code ) {
			if ( in_array( $code, $skip_codes, true ) ) {
				return;
			}
		}
	}

	$ip           = gawao_sec_get_client_ip();
	$max_attempts = max( 3, min( 20, absint( get_option( 'gawao_sec_lockout_attempts', 5 ) ) ) );
	$window_mins  = max( 5, min( 60, absint( get_option( 'gawao_sec_lockout_window', 15 ) ) ) );
	$lock_mins    = max( 5, min( 1440, absint( get_option( 'gawao_sec_lockout_minutes', 30 ) ) ) );

	$akey  = gawao_sec_attempts_key( $ip );
	$fails = (int) get_transient( $akey ) + 1;
	set_transient( $akey, $fails, $window_mins * MINUTE_IN_SECONDS );

	if ( $fails >= $max_attempts ) {
		$until = time() + ( $lock_mins * MINUTE_IN_SECONDS );
		set_transient( gawao_sec_lockout_key( $ip ), $until, $lock_mins * MINUTE_IN_SECONDS );
		delete_transient( $akey );

		$locked               = gawao_sec_get_locked_ips();
		$locked[ md5( $ip ) ] = array(
			'ip'    => $ip,
			'until' => $until,
			'user'  => sanitize_user( (string) $username ),
		);
		update_option( 'gawao_sec_locked_ips', $locked, false );

		// Optional Telegram lockout alert
		if ( '1' === (string) get_option( 'gawao_sec_tg_on_lockout', '1' ) ) {
			$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
			$msg  = "🚨 Gawao Security — IP Locked Out\n"
				. "Site: {$host}\n"
				. "IP: {$ip}\n"
				. 'Attempted User: ' . sanitize_user( (string) $username ) . "\n"
				. "Reason: {$max_attempts} failed logins → locked {$lock_mins} min\n"
				. 'Time: ' . current_time( 'mysql' );
			gawao_sec_send_telegram( $msg, true );
		}
	}
}
add_action( 'wp_login_failed', 'gawao_sec_on_login_failed', 10, 2 );

/**
 * Clear failed login counter and optionally send Admin Login Telegram alert.
 */
function gawao_sec_on_login_success( $user_login, $user ) {
	$ip = gawao_sec_get_client_ip();
	delete_transient( gawao_sec_attempts_key( $ip ) );

	if ( '1' === (string) get_option( 'gawao_sec_tg_on_login', '0' ) && $user instanceof WP_User && user_can( $user, 'manage_options' ) ) {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 100 ) : 'Unknown';
		$msg  = "🔐 Gawao Security — Admin Login\n"
			. "Site: {$host}\n"
			. "User: {$user_login}\n"
			. "IP: {$ip}\n"
			. 'Time: ' . current_time( 'mysql' ) . "\n"
			. "Agent: {$ua}";
		gawao_sec_send_telegram( $msg, true );
	}
}
add_action( 'wp_login', 'gawao_sec_on_login_success', 10, 2 );

/**
 * ============================================================================
 * 4. CLOUDFLARE TURNSTILE (Login & Comments — Zero Cookies, Cache-Safe)
 * ============================================================================
 */
function gawao_sec_turnstile_is_configured() {
	$site   = trim( (string) get_option( 'gawao_sec_turnstile_site_key', '' ) );
	$secret = trim( (string) get_option( 'gawao_sec_turnstile_secret_key', '' ) );
	return ( '' !== $site && '' !== $secret );
}

/**
 * Verify Turnstile token with Cloudflare Siteverify API.
 *
 * @param string $token Token from $_POST['cf-turnstile-response'].
 * @return array{ok: bool, codes: string[]}
 */
function gawao_sec_verify_turnstile( $token ) {
	$secret = trim( (string) get_option( 'gawao_sec_turnstile_secret_key', '' ) );
	$token  = trim( (string) $token );
	if ( '' === $secret ) {
		return array( 'ok' => false, 'codes' => array( 'missing-input-secret' ) );
	}
	if ( '' === $token ) {
		return array( 'ok' => false, 'codes' => array( 'missing-input-response' ) );
	}

	// Note: remoteip is intentionally omitted per Cloudflare docs to avoid IPv4/IPv6
	// dual-stack or reverse-proxy mismatches between browser and origin server.
	$resp = wp_remote_post(
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $secret,
				'response' => sanitize_text_field( $token ),
			),
		)
	);
	if ( is_wp_error( $resp ) ) {
		// Fail open only if Cloudflare API itself is unreachable, so admin isn't locked out by CF outage
		return array( 'ok' => true, 'codes' => array() );
	}
	$body  = json_decode( wp_remote_retrieve_body( $resp ), true );
	$ok    = ! empty( $body['success'] );
	$codes = ( ! empty( $body['error-codes'] ) && is_array( $body['error-codes'] ) ) ? array_map( 'sanitize_text_field', $body['error-codes'] ) : array();
	return array( 'ok' => $ok, 'codes' => $codes );
}

/**
 * Format a clear user-facing Turnstile failure message including error code hints.
 *
 * @param string[] $codes Cloudflare Turnstile error-codes.
 * @return string
 */
function gawao_sec_turnstile_error_message( $codes ) {
	if ( in_array( 'invalid-input-secret', $codes, true ) || in_array( 'missing-input-secret', $codes, true ) ) {
		return gawao_sec_t(
			'Cloudflare Turnstile Secret Key is invalid. Please re-copy the Secret Key from Cloudflare Dashboard → Turnstile.',
			'Turnstile Secret Key ไม่ถูกต้อง กรุณาก๊อปปี้ Secret Key จาก Cloudflare Dashboard → Turnstile มาใส่ใหม่ใน Theme Settings → Security'
		);
	}
	if ( in_array( 'missing-input-response', $codes, true ) ) {
		return gawao_sec_t(
			'Please wait for the Cloudflare Turnstile checkmark before clicking Log In.',
			'กรุณารอให้กล่อง Cloudflare Turnstile ขึ้นเครื่องหมายถูก (Success!) ก่อนกดเข้าสู่ระบบ'
		);
	}
	if ( in_array( 'timeout-or-duplicate', $codes, true ) ) {
		return gawao_sec_t(
			'Cloudflare Turnstile token expired. Please refresh the page and try again.',
			'โทเค็นยืนยัน Cloudflare Turnstile หมดอายุแล้ว กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง'
		);
	}
	$suffix = ! empty( $codes ) ? ' (' . implode( ', ', $codes ) . ')' : '';
	return gawao_sec_t(
		'Cloudflare Turnstile verification failed. Please try again.',
		'การยืนยัน Cloudflare Turnstile ไม่ผ่าน กรุณาลองใหม่อีกครั้ง'
	) . $suffix;
}

// 4a. Login page Turnstile
add_action( 'login_enqueue_scripts', function() {
	if ( ! gawao_sec_turnstile_is_configured() || '1' !== (string) get_option( 'gawao_sec_turnstile_login', '1' ) ) {
		return;
	}
	wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true );
} );

add_action( 'login_form', function() {
	if ( ! gawao_sec_turnstile_is_configured() || '1' !== (string) get_option( 'gawao_sec_turnstile_login', '1' ) ) {
		return;
	}
	$site_key = trim( (string) get_option( 'gawao_sec_turnstile_site_key', '' ) );
	echo '<div class="cf-turnstile" data-sitekey="' . esc_attr( $site_key ) . '" data-theme="light" style="margin: 12px 0;"></div>';
} );

add_filter( 'authenticate', function( $user, $username, $password ) {
	if ( ! gawao_sec_turnstile_is_configured() || '1' !== (string) get_option( 'gawao_sec_turnstile_login', '1' ) ) {
		return $user;
	}
	if ( gawao_sec_is_non_browser_auth() || '' === (string) $username || '' === (string) $password ) {
		return $user;
	}
	if ( is_wp_error( $user ) ) {
		return $user;
	}
	$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
	$check = gawao_sec_verify_turnstile( $token );
	if ( empty( $check['ok'] ) ) {
		return new WP_Error( 'gawao_turnstile_failed', esc_html( gawao_sec_turnstile_error_message( $check['codes'] ) ) );
	}
	return $user;
}, 25, 3 );

// 4b. Comment form Turnstile (guests only — zero cookies, zero CF=BYPASS!)
add_action( 'wp_enqueue_scripts', function() {
	if ( is_user_logged_in() || ! is_singular() || ! comments_open() ) {
		return;
	}
	if ( ! gawao_sec_turnstile_is_configured() || '1' !== (string) get_option( 'gawao_sec_turnstile_comments', '1' ) ) {
		return;
	}
	wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true );
}, 20 );

add_action( 'comment_form_after_fields', function() {
	if ( is_user_logged_in() || ! gawao_sec_turnstile_is_configured() || '1' !== (string) get_option( 'gawao_sec_turnstile_comments', '1' ) ) {
		return;
	}
	$site_key = trim( (string) get_option( 'gawao_sec_turnstile_site_key', '' ) );
	echo '<div class="cf-turnstile" data-sitekey="' . esc_attr( $site_key ) . '" style="margin: 12px 0;"></div>';
} );

add_filter( 'preprocess_comment', function( $commentdata ) {
	if ( is_admin() || is_user_logged_in() || ! gawao_sec_turnstile_is_configured() || '1' !== (string) get_option( 'gawao_sec_turnstile_comments', '1' ) ) {
		return $commentdata;
	}
	$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
	$check = gawao_sec_verify_turnstile( $token );
	if ( empty( $check['ok'] ) ) {
		wp_die(
			esc_html( gawao_sec_turnstile_error_message( $check['codes'] ) ),
			esc_html__( 'Comment Verification Failed', 'gawao' ),
			array( 'response' => 403, 'back_link' => true )
		);
	}
	return $commentdata;
} );

/**
 * ============================================================================
 * 5. OPT-IN TOTP 2FA (Google Authenticator — Pure PHP RFC 6238 + Backup Codes)
 * ============================================================================
 */
class Gawao_TOTP {

	const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/**
	 * Generate a cryptographically secure 16-char Base32 secret.
	 *
	 * @param int $length Secret length.
	 * @return string
	 */
	public static function generate_secret( $length = 16 ) {
		$secret = '';
		$max    = strlen( self::ALPHABET ) - 1;
		for ( $i = 0; $i < $length; $i++ ) {
			$secret .= self::ALPHABET[ random_int( 0, $max ) ];
		}
		return $secret;
	}

	/**
	 * Decode Base32 string to raw binary.
	 *
	 * @param string $b32 Base32 string.
	 * @return string
	 */
	public static function base32_decode( $b32 ) {
		$b32    = strtoupper( preg_replace( '/[^A-Z2-7]/i', '', (string) $b32 ) );
		$bits   = '';
		$len    = strlen( $b32 );
		for ( $i = 0; $i < $len; $i++ ) {
			$val = strpos( self::ALPHABET, $b32[ $i ] );
			if ( false === $val ) {
				continue;
			}
			$bits .= str_pad( decbin( $val ), 5, '0', STR_PAD_LEFT );
		}
		$out   = '';
		$blen  = strlen( $bits );
		for ( $i = 0; $i + 8 <= $blen; $i += 8 ) {
			$out .= chr( bindec( substr( $bits, $i, 8 ) ) );
		}
		return $out;
	}

	/**
	 * Compute 6-digit TOTP code for a given time slice.
	 *
	 * @param string   $secret    Base32 secret.
	 * @param int|null $time_step Optional 30s time step.
	 * @return string
	 */
	public static function get_code( $secret, $time_step = null ) {
		if ( null === $time_step ) {
			$time_step = (int) floor( time() / 30 );
		}
		$key  = self::base32_decode( $secret );
		$time = pack( 'N*', 0 ) . pack( 'N*', $time_step );
		$hash = hash_hmac( 'sha1', $time, $key, true );
		$off  = ord( substr( $hash, -1 ) ) & 0x0F;
		$part = substr( $hash, $off, 4 );
		$val  = unpack( 'N', $part );
		$code = ( $val[1] & 0x7FFFFFFF ) % 1000000;
		return str_pad( (string) $code, 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Verify a user-entered 6-digit TOTP code (±1 step = ±30s clock tolerance).
	 *
	 * @param string $secret Base32 secret.
	 * @param string $code   Entered 6-digit code.
	 * @param int    $window Allowed step drift.
	 * @return bool
	 */
	public static function verify_code( $secret, $code, $window = 1 ) {
		$code = preg_replace( '/\s+/', '', (string) $code );
		if ( ! preg_match( '/^\d{6}$/', $code ) ) {
			return false;
		}
		$now_step = (int) floor( time() / 30 );
		for ( $i = -$window; $i <= $window; $i++ ) {
			if ( hash_equals( self::get_code( $secret, $now_step + $i ), $code ) ) {
				return true;
			}
		}
		return false;
	}
}

function gawao_sec_2fa_is_globally_enabled() {
	if ( defined( 'GAWAO_DISABLE_2FA' ) && GAWAO_DISABLE_2FA ) {
		return false;
	}
	return '1' === (string) get_option( 'gawao_sec_2fa_enabled', '1' );
}

function gawao_sec_user_has_2fa( $user_id ) {
	$enabled = '1' === (string) get_user_meta( $user_id, 'gawao_2fa_enabled', true );
	$secret  = (string) get_user_meta( $user_id, 'gawao_2fa_secret', true );
	return ( $enabled && '' !== $secret );
}

// Render optional 2FA input on wp-login.php when 2FA is enabled globally and at least 1 user uses it
add_action( 'login_form', function() {
	if ( ! gawao_sec_2fa_is_globally_enabled() ) {
		return;
	}
	?>
	<p class="gawao-2fa-login-field" style="margin-bottom: 14px;">
		<label for="gawao_2fa_code"><?php echo esc_html( gawao_sec_t( '2FA Code (if enabled)', 'รหัส 2FA (เฉพาะบัญชีที่เปิดใช้)' ) ); ?></label>
		<input type="text" name="gawao_2fa_code" id="gawao_2fa_code" class="input" value="" size="20" inputmode="numeric" autocomplete="one-time-code" placeholder="6-digit or backup code" />
	</p>
	<?php
} );

// Verify 2FA on browser login (runs after password check succeeds!)
add_filter( 'authenticate', function( $user, $username, $password ) {
	if ( ! gawao_sec_2fa_is_globally_enabled() || gawao_sec_is_non_browser_auth() ) {
		return $user;
	}
	if ( ! ( $user instanceof WP_User ) ) {
		return $user;
	}
	if ( ! gawao_sec_user_has_2fa( $user->ID ) ) {
		return $user;
	}

	$entered = isset( $_POST['gawao_2fa_code'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gawao_2fa_code'] ) ) ) : '';
	if ( '' === $entered ) {
		return new WP_Error( 'gawao_2fa_required', esc_html__( 'Please enter your 6-digit Authenticator 2FA code (or a backup recovery code).', 'gawao' ) );
	}

	$secret = (string) get_user_meta( $user->ID, 'gawao_2fa_secret', true );
	if ( Gawao_TOTP::verify_code( $secret, $entered, 1 ) ) {
		return $user;
	}

	// Check one-time hashed backup recovery codes
	$backups = get_user_meta( $user->ID, 'gawao_2fa_backup_codes', true );
	if ( is_array( $backups ) && ! empty( $backups ) ) {
		$norm = strtoupper( preg_replace( '/\s+/', '', $entered ) );
		foreach ( $backups as $idx => $hash ) {
			if ( wp_check_password( $norm, $hash ) ) {
				unset( $backups[ $idx ] );
				update_user_meta( $user->ID, 'gawao_2fa_backup_codes', array_values( $backups ) );
				return $user;
			}
		}
	}

	return new WP_Error( 'gawao_2fa_invalid', esc_html__( 'Invalid 2FA code. Check your Authenticator app clock or use a backup recovery code.', 'gawao' ) );
}, 35, 3 );

/**
 * Render 2FA Setup UI inside Users > Profile.
 */
function gawao_sec_render_user_2fa_profile( $user ) {
	if ( ! gawao_sec_2fa_is_globally_enabled() ) {
		return;
	}
	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return;
	}

	$active   = gawao_sec_user_has_2fa( $user->ID );
	$pending  = (string) get_user_meta( $user->ID, 'gawao_2fa_pending_secret', true );
	if ( ! $active && '' === $pending ) {
		$pending = Gawao_TOTP::generate_secret( 16 );
		update_user_meta( $user->ID, 'gawao_2fa_pending_secret', $pending );
	}

	$issuer   = rawurlencode( get_bloginfo( 'name' ) ?: 'Gawao' );
	$account  = rawurlencode( $user->user_email ?: $user->user_login );
	$otp_uri  = "otpauth://totp/{$issuer}:{$account}?secret={$pending}&issuer={$issuer}";
	$qr_url   = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . rawurlencode( $otp_uri );
	$backups  = get_user_meta( $user->ID, 'gawao_2fa_backup_codes', true );
	$rem_bak  = is_array( $backups ) ? count( $backups ) : 0;
	$just_bak = get_transient( 'gawao_2fa_show_backups_' . $user->ID );
	if ( $just_bak ) {
		delete_transient( 'gawao_2fa_show_backups_' . $user->ID );
	}
	?>
	<h2><?php echo esc_html( gawao_sec_t( 'Gawao Two-Factor Authentication (2FA)', 'ยืนยันตัวตน 2 ชั้น — Gawao 2FA (Google Authenticator)' ) ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php echo esc_html( gawao_sec_t( '2FA Status', 'สถานะ 2FA' ) ); ?></th>
			<td>
				<?php wp_nonce_field( 'gawao_2fa_profile_action', 'gawao_2fa_nonce' ); ?>
				<?php if ( $active ) : ?>
					<p style="margin-top:0;">
						<span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#dcfce7;color:#166534;font-weight:700;font-size:12px;">
							<?php echo esc_html( gawao_sec_t( 'Enabled', 'เปิดใช้งานอยู่' ) ); ?>
						</span>
						&nbsp;
						<span style="color:#64748b;font-size:13px;">
							<?php printf( esc_html( gawao_sec_t( 'Remaining backup codes: %d', 'รหัสสำรองคงเหลือ: %d ชุด' ) ), (int) $rem_bak ); ?>
						</span>
					</p>
					<?php if ( is_array( $just_bak ) && ! empty( $just_bak ) ) : ?>
						<div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:14px 16px;margin:10px 0;max-width:460px;">
							<strong style="color:#92400e;display:block;margin-bottom:6px;"><?php echo esc_html( gawao_sec_t( 'Save these 8 one-time Backup Recovery Codes now (shown once):', 'กรุณาบันทึกรหัสสำรอง 8 ชุดนี้เก็บไว้ทันที (แสดงเพียงครั้งเดียว):' ) ); ?></strong>
							<pre style="margin:0;font-size:13px;line-height:1.7;background:#ffffff;padding:10px;border-radius:6px;border:1px solid #fde68a;"><?php echo esc_html( implode( "\n", $just_bak ) ); ?></pre>
						</div>
					<?php endif; ?>
					<label style="display:inline-flex;align-items:center;gap:6px;color:#b91c1c;font-weight:600;">
						<input type="checkbox" name="gawao_2fa_disable" value="1" />
						<?php echo esc_html( gawao_sec_t( 'Disable 2FA for this account (click Update Profile to apply)', 'ปิดใช้งาน 2FA สำหรับบัญชีนี้ (กด Update Profile เพื่อยืนยัน)' ) ); ?>
					</label>
				<?php else : ?>
					<p style="margin-top:0;color:#475569;">
						<?php echo esc_html( gawao_sec_t( 'Scan this QR code with Google Authenticator, Authy, or 1Password, then enter the 6-digit code below and click Update Profile to activate.', 'สแกน QR Code นี้ด้วยแอป Google Authenticator / Authy แล้วกรอกรหัส 6 หลักด้านล่าง กด Update Profile เพื่อเปิดใช้งาน' ) ); ?>
					</p>
					<div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;margin:12px 0;">
						<img src="<?php echo esc_url( $qr_url ); ?>" width="160" height="160" alt="2FA QR Code" style="border:1px solid #e2e8f0;border-radius:10px;padding:6px;background:#fff;" />
						<div>
							<p style="margin:0 0 8px;"><strong><?php echo esc_html( gawao_sec_t( 'Manual Secret Key:', 'คีย์สำหรับกรอกเอง:' ) ); ?></strong><br /><code style="font-size:14px;padding:4px 8px;"><?php echo esc_html( $pending ); ?></code></p>
							<label for="gawao_2fa_verify_code" style="display:block;font-weight:600;margin-bottom:4px;"><?php echo esc_html( gawao_sec_t( 'Enter 6-digit code to activate:', 'กรอกรหัส 6 หลักเพื่อยืนยันเปิดใช้:' ) ); ?></label>
							<input type="text" name="gawao_2fa_verify_code" id="gawao_2fa_verify_code" value="" inputmode="numeric" placeholder="123456" style="width:160px;" autocomplete="off" />
						</div>
					</div>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'gawao_sec_render_user_2fa_profile' );
add_action( 'edit_user_profile', 'gawao_sec_render_user_2fa_profile' );

/**
 * Save 2FA activation / deactivation from Users > Profile.
 */
function gawao_sec_save_user_2fa_profile( $user_id ) {
	if ( ! gawao_sec_2fa_is_globally_enabled() || ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	if ( empty( $_POST['gawao_2fa_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gawao_2fa_nonce'] ) ), 'gawao_2fa_profile_action' ) ) {
		return;
	}

	if ( ! empty( $_POST['gawao_2fa_disable'] ) ) {
		delete_user_meta( $user_id, 'gawao_2fa_enabled' );
		delete_user_meta( $user_id, 'gawao_2fa_secret' );
		delete_user_meta( $user_id, 'gawao_2fa_backup_codes' );
		delete_user_meta( $user_id, 'gawao_2fa_pending_secret' );
		return;
	}

	$code = isset( $_POST['gawao_2fa_verify_code'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gawao_2fa_verify_code'] ) ) ) : '';
	if ( '' !== $code && ! gawao_sec_user_has_2fa( $user_id ) ) {
		$pending = (string) get_user_meta( $user_id, 'gawao_2fa_pending_secret', true );
		if ( '' !== $pending && Gawao_TOTP::verify_code( $pending, $code, 1 ) ) {
			update_user_meta( $user_id, 'gawao_2fa_secret', $pending );
			update_user_meta( $user_id, 'gawao_2fa_enabled', '1' );
			delete_user_meta( $user_id, 'gawao_2fa_pending_secret' );

			// Generate 8 one-time backup recovery codes (store hashed!)
			$plain  = array();
			$hashed = array();
			for ( $i = 0; $i < 8; $i++ ) {
				$raw      = strtoupper( bin2hex( random_bytes( 4 ) ) );
				$pretty   = substr( $raw, 0, 4 ) . '-' . substr( $raw, 4, 4 );
				$plain[]  = $pretty;
				$hashed[] = wp_hash_password( str_replace( '-', '', $pretty ) );
			}
			update_user_meta( $user_id, 'gawao_2fa_backup_codes', $hashed );
			set_transient( 'gawao_2fa_show_backups_' . $user_id, $plain, 5 * MINUTE_IN_SECONDS );
		}
	}
}
add_action( 'personal_options_update', 'gawao_sec_save_user_2fa_profile' );
add_action( 'edit_user_profile_update', 'gawao_sec_save_user_2fa_profile' );

/**
 * ============================================================================
 * 6. TELEGRAM ALERTS & ADMIN AJAX HELPERS
 * ============================================================================
 */
function gawao_sec_get_telegram_creds() {
	$token = trim( (string) get_option( 'gawao_sec_tg_token', '' ) );
	$chat  = trim( (string) get_option( 'gawao_sec_tg_chat_id', '' ) );
	// Fallback to Gawao Site Auditor Telegram settings if left blank here
	if ( '' === $token ) {
		$token = trim( (string) get_option( 'gawao_auditor_tg_token', '' ) );
	}
	if ( '' === $chat ) {
		$chat = trim( (string) get_option( 'gawao_auditor_tg_chat_id', '' ) );
	}
	return array( $token, $chat );
}

function gawao_sec_send_telegram( $text, $non_blocking = false, $override_token = '', $override_chat = '' ) {
	list( $token, $chat ) = gawao_sec_get_telegram_creds();
	if ( '' !== trim( $override_token ) ) {
		$token = trim( $override_token );
	}
	if ( '' !== trim( $override_chat ) ) {
		$chat = trim( $override_chat );
	}
	if ( '' === $token || '' === $chat ) {
		return array( 'ok' => false, 'message' => gawao_sec_t( 'Telegram Bot Token or Chat ID is not configured.', 'ยังไม่ได้กรอก Telegram Bot Token หรือ Chat ID' ) );
	}

	$url  = 'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage';
	$resp = wp_remote_post(
		$url,
		array(
			'timeout'  => $non_blocking ? 3 : 12,
			'blocking' => ! $non_blocking,
			'body'     => array(
				'chat_id'                  => $chat,
				'text'                     => $text,
				'disable_web_page_preview' => true,
			),
		)
	);

	if ( $non_blocking ) {
		return array( 'ok' => true, 'message' => 'Dispatched.' );
	}
	if ( is_wp_error( $resp ) ) {
		return array( 'ok' => false, 'message' => $resp->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $resp );
	$body = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( 200 === $code && ! empty( $body['ok'] ) ) {
		return array( 'ok' => true, 'message' => gawao_sec_t( 'Telegram alert sent successfully!', 'ส่งข้อความทดสอบเข้า Telegram สำเร็จ!' ) );
	}
	return array( 'ok' => false, 'message' => 'Telegram error: ' . ( $body['description'] ?? 'HTTP ' . $code ) );
}

/**
 * AJAX: Unlock all currently locked IPs.
 */
add_action( 'wp_ajax_gawao_sec_unlock_all', function() {
	check_ajax_referer( 'chrysoberyl_settings_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
	}
	$locked = gawao_sec_get_locked_ips();
	foreach ( $locked as $row ) {
		if ( ! empty( $row['ip'] ) ) {
			delete_transient( gawao_sec_lockout_key( $row['ip'] ) );
			delete_transient( gawao_sec_attempts_key( $row['ip'] ) );
		}
	}
	update_option( 'gawao_sec_locked_ips', array(), false );
	wp_send_json_success( array( 'message' => gawao_sec_t( 'All locked IPs have been unlocked.', 'ปลดล็อก IP ทั้งหมดเรียบร้อยแล้ว' ) ) );
} );

/**
 * ============================================================================
 * 7. OPTIONAL SERVER-LEVEL .HTACCESS HARDENING (Apache / LiteSpeed)
 * ============================================================================
 * Blocks xmlrpc.php, readme.html, and debug.log BEFORE PHP boots.
 * Uses WordPress core insert_with_markers() for safe, reversible updates.
 */
function gawao_sec_htaccess_path() {
	return trailingslashit( ABSPATH ) . '.htaccess';
}

function gawao_sec_htaccess_status() {
	$path = gawao_sec_htaccess_path();
	if ( ! file_exists( $path ) ) {
		return array(
			'exists'   => false,
			'writable' => is_writable( dirname( $path ) ),
			'active'   => false,
		);
	}
	$content = @file_get_contents( $path );
	$active  = false;
	if ( is_string( $content ) && preg_match( '/# BEGIN Gawao Security Lite(.*?)# END Gawao Security Lite/s', $content, $m ) ) {
		$active = ( '' !== trim( $m[1] ) );
	}
	return array(
		'exists'   => true,
		'writable' => is_writable( $path ),
		'active'   => $active,
	);
}

function gawao_sec_htaccess_rules() {
	return array(
		'<FilesMatch "^(xmlrpc\.php|readme\.html|debug\.log)$">',
		'    <IfModule mod_authz_core.c>',
		'        Require all denied',
		'    </IfModule>',
		'    <IfModule !mod_authz_core.c>',
		'        Order allow,deny',
		'        Deny from all',
		'    </IfModule>',
		'</FilesMatch>',
	);
}

function gawao_sec_toggle_htaccess_rules( $enable ) {
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}
	$path   = gawao_sec_htaccess_path();
	$status = gawao_sec_htaccess_status();
	if ( ! $status['writable'] ) {
		return array(
			'ok'      => false,
			'active'  => $status['active'],
			'message' => gawao_sec_t( '.htaccess is not writable on this server. PHP-level XML-RPC 403 block is still active.', 'ไฟล์ .htaccess ไม่สามารถเขียนได้ (ระบบบล็อก xmlrpc.php ระดับ PHP ยังคงทำงานปกติ)' ),
		);
	}

	$lines = $enable ? gawao_sec_htaccess_rules() : array();
	$ok    = insert_with_markers( $path, 'Gawao Security Lite', $lines );
	if ( ! $ok ) {
		return array(
			'ok'      => false,
			'active'  => $status['active'],
			'message' => gawao_sec_t( 'Could not update .htaccess. Please check file permissions.', 'ไม่สามารถอัปเดตไฟล์ .htaccess ได้ กรุณาตรวจสอบสิทธิ์ไฟล์' ),
		);
	}

	$new_status = gawao_sec_htaccess_status();
	return array(
		'ok'      => true,
		'active'  => $new_status['active'],
		'message' => $enable
			? gawao_sec_t( '.htaccess firewall rules applied (xmlrpc.php, readme.html, debug.log blocked before PHP).', 'เขียนกฎป้องกันลง .htaccess เรียบร้อยแล้ว (บล็อก xmlrpc.php, readme.html, debug.log ตั้งแต่ระดับเซิร์ฟเวอร์)' )
			: gawao_sec_t( '.htaccess firewall rules removed cleanly.', 'ลบกฎ Gawao Security Lite ออกจาก .htaccess เรียบร้อยแล้ว' ),
	);
}

/**
 * AJAX: Toggle server-level .htaccess hardening rules.
 */
add_action( 'wp_ajax_gawao_sec_toggle_htaccess', function() {
	check_ajax_referer( 'chrysoberyl_settings_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
	}
	$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'apply';
	$res  = gawao_sec_toggle_htaccess_rules( 'apply' === $mode );
	if ( $res['ok'] ) {
		wp_send_json_success( $res );
	}
	wp_send_json_error( $res );
} );

/**
 * AJAX: Test Security Telegram alert from Theme Settings.
 */
add_action( 'wp_ajax_gawao_sec_test_tg', function() {
	check_ajax_referer( 'chrysoberyl_settings_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
	}
	$tok  = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$chat = isset( $_POST['chat'] ) ? sanitize_text_field( wp_unslash( $_POST['chat'] ) ) : '';
	$msg  = "🛡 Gawao Security Lite — Test Alert\nSite: " . home_url() . "\nTime: " . current_time( 'mysql' ) . "\nStatus: Connected OK!";
	$res  = gawao_sec_send_telegram( $msg, false, $tok, $chat );
	if ( $res['ok'] ) {
		wp_send_json_success( $res );
	}
	wp_send_json_error( $res );
} );
