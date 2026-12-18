<?php
/**
 * Gawao Login Shield & 2FA — Bilingual EN / TH Dictionary Helper
 *
 * Resolves user locale via `get_user_locale()` in wp-admin and site locale on wp-login.php
 * without external .mo overhead while maintaining full WordPress i18n compatibility.
 *
 * @package Gawao_Login_Shield
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Login_Shield_I18n {

	/**
	 * Detect active language code ('th' or 'en').
	 *
	 * @return string
	 */
	public static function get_lang() {
		$locale = '';
		if ( is_admin() && function_exists( 'get_user_locale' ) ) {
			$locale = (string) get_user_locale();
		} elseif ( function_exists( 'determine_locale' ) ) {
			$locale = (string) determine_locale();
		} elseif ( function_exists( 'get_locale' ) ) {
			$locale = (string) get_locale();
		}
		$locale = strtolower( trim( $locale ) );
		return ( 0 === strpos( $locale, 'th' ) ) ? 'th' : 'en';
	}

	/**
	 * Quick inline bilingual helper.
	 *
	 * @param string $en English text.
	 * @param string $th Thai text.
	 * @return string
	 */
	public static function tr( $en, $th = '' ) {
		if ( '' !== $th && 'th' === self::get_lang() ) {
			return $th;
		}
		return $en;
	}

	/**
	 * Translate a dictionary key into the active language.
	 *
	 * @param string      $key  Dictionary key.
	 * @param string|null $lang Optional explicit language ('en' or 'th').
	 * @return string
	 */
	public static function t( $key, $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang();
		}
		$dict = self::get_dictionary();
		if ( isset( $dict[ $key ][ $lang ] ) && '' !== $dict[ $key ][ $lang ] ) {
			return $dict[ $key ][ $lang ];
		}
		if ( isset( $dict[ $key ]['en'] ) ) {
			return $dict[ $key ]['en'];
		}
		return $key;
	}

	/**
	 * Return localized strings for admin & profile JS.
	 *
	 * @return array<string,string>
	 */
	public static function get_js_strings() {
		$lang = self::get_lang();
		$keys = array(
			'copied',
			'copy_failed',
			'unlocking',
			'unlocked_ok',
			'clearing_logs',
			'confirm_clear_logs',
			'cleared_ok',
			'sending_test',
			'migrating',
			'verifying_2fa',
			'disabling_2fa',
			'confirm_disable_2fa',
			'regenerating_codes',
			'confirm_regen_codes',
			'ip_added',
			'ip_already_listed',
			'err_generic',
		);
		$out  = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::t( $k, $lang );
		}
		return $out;
	}

	/**
	 * Complete EN / TH dictionary.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_dictionary() {
		return array(
			'settings_link'          => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
			),
			'plugin_subtitle'        => array(
				'en' => '4-in-1 Zero-Bloat Login Defense: Custom Login URL, IP Brute-Force Lockout, Pure-PHP RFC 6238 2FA & Cloudflare Turnstile (100% CF Edge Cache HIT safe).',
				'th' => 'เกราะป้องกันระบบล็อกอิน 4-in-1 ไร้โค้ดส่วนเกิน: ซ่อน URL ล็อกอิน, บล็อก IP สุ่มรหัสผ่าน, ยืนยันตัวตน 2 ชั้น (TOTP 2FA) และ Cloudflare Turnstile (ปลอดภัยต่อ CF Cache HIT 100%)',
			),
			'btn_my_2fa'             => array(
				'en' => 'My 2FA Setup',
				'th' => 'ตั้งค่า 2FA ของฉัน',
			),
			'btn_suite_hub'          => array(
				'en' => 'Gawao Suite',
				'th' => 'Gawao Suite',
			),
			'btn_save_changes'       => array(
				'en' => 'Save Shield Settings',
				'th' => 'บันทึกการตั้งค่าความปลอดภัย',
			),
			'settings_saved'         => array(
				'en' => 'Gawao Login Shield settings saved successfully.',
				'th' => 'บันทึกการตั้งค่า Gawao Login Shield เรียบร้อยแล้ว',
			),
			'bypass_warning_title'   => array(
				'en' => 'Emergency Bypass Constant Active (GAWAO_LOGIN_SHIELD_BYPASS)',
				'th' => 'เปิดใช้งานโหมดข้ามการป้องกันฉุกเฉินอยู่ (GAWAO_LOGIN_SHIELD_BYPASS)',
			),
			'bypass_warning_desc'    => array(
				'en' => 'Custom Login URL, IP Brute-Force Lockout, Cloudflare Turnstile, and 2FA challenges are temporarily disabled via wp-config.php. Remove GAWAO_LOGIN_SHIELD_BYPASS once you finish recovery.',
				'th' => 'ระบบซ่อน URL ล็อกอิน, บล็อก IP, Turnstile และ 2FA ถูกปิดชั่วคราวผ่าน wp-config.php กรุณาลบบรรทัด GAWAO_LOGIN_SHIELD_BYPASS ออกเมื่อกู้คืนบัญชีเสร็จสิ้น',
			),

			// KPI Cards.
			'kpi_status'             => array(
				'en' => 'Protection Status',
				'th' => 'สถานะเกราะป้องกัน',
			),
			'kpi_status_active'      => array(
				'en' => 'Shield Active',
				'th' => 'ทำงานปกติ',
			),
			'kpi_status_bypassed'    => array(
				'en' => 'Bypassed (wp-config)',
				'th' => 'ข้ามชั่วคราว (wp-config)',
			),
			'kpi_blocked_30d'        => array(
				'en' => 'Blocked Attacks (30d)',
				'th' => 'สกัดกั้นการโจมตี (30 วัน)',
			),
			'kpi_active_lockouts'    => array(
				'en' => 'Active IP Lockouts',
				'th' => 'IP ที่ถูกล็อกขณะนี้',
			),
			'kpi_admins_2fa'         => array(
				'en' => 'Admins with 2FA Enabled',
				'th' => 'ผู้ดูแลที่เปิดใช้ 2FA',
			),

			// Tabs.
			'tab_overview'           => array(
				'en' => 'Overview & Live Activity Log',
				'th' => 'ภาพรวม & บันทึกเหตุการณ์ล่าสุด',
			),
			'tab_login_brute'        => array(
				'en' => 'Custom Login URL & Brute-Force',
				'th' => 'ซ่อน URL ล็อกอิน & ป้องกันสุ่มรหัส',
			),
			'tab_2fa_turnstile'      => array(
				'en' => 'Two-Factor Auth (2FA) & Turnstile',
				'th' => 'ยืนยันตัวตน 2 ชั้น (2FA) & Turnstile',
			),
			'tab_alerts_migration'   => array(
				'en' => 'Telegram Alerts & Migration',
				'th' => 'แจ้งเตือน Telegram & ย้ายข้อมูล',
			),

			// Login / Lockout / Turnstile / 2FA runtime prompts.
			'err_ip_locked'          => array(
				'en' => 'Too many failed login attempts from your IP (%1$s). Access is temporarily locked for %2$d minute(s).',
				'th' => 'ตรวจพบการล็อกอินผิดพลาดเกินกำหนดจาก IP (%1$s) ระบบระงับการเข้าสู่ระบบชั่วคราวเป็นเวลา %2$d นาที',
			),
			'err_turnstile_missing'  => array(
				'en' => 'Please complete the Cloudflare Turnstile security check before signing in.',
				'th' => 'กรุณารอให้กล่องตรวจสอบความปลอดภัย Cloudflare Turnstile ขึ้นเครื่องหมายถูกก่อนเข้าสู่ระบบ',
			),
			'err_turnstile_failed'   => array(
				'en' => 'Cloudflare Turnstile verification failed or expired. Please refresh and try again.',
				'th' => 'การยืนยัน Cloudflare Turnstile ไม่สำเร็จหรือหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง',
			),
			'err_turnstile_secret'   => array(
				'en' => 'Cloudflare Turnstile Secret Key is invalid. Please verify your Turnstile keys in Gawao Login Shield settings.',
				'th' => 'Turnstile Secret Key ไม่ถูกต้อง กรุณาตรวจสอบคีย์ในหน้าตั้งค่า Gawao Login Shield',
			),
			'twofa_challenge_title'  => array(
				'en' => 'Two-Factor Verification',
				'th' => 'ยืนยันตัวตน 2 ชั้น (2FA)',
			),
			'twofa_challenge_desc'   => array(
				'en' => 'Enter the 6-digit code from your Authenticator app, or one of your 8-character single-use backup recovery codes.',
				'th' => 'กรอกรหัส 6 หลักจากแอป Authenticator หรือรหัสสำรองฉุกเฉิน 8 ตัวอักษร (ใช้ได้ครั้งเดียว)',
			),
			'twofa_code_label'       => array(
				'en' => 'Authentication or Backup Code',
				'th' => 'รหัสยืนยัน 6 หลัก หรือ รหัสสำรอง 8 หลัก',
			),
			'twofa_btn_verify'       => array(
				'en' => 'Verify & Log In',
				'th' => 'ยืนยันและเข้าสู่ระบบ',
			),
			'twofa_back_to_login'    => array(
				'en' => '← Cancel and return to login',
				'th' => '← ยกเลิกและกลับไปหน้าล็อกอิน',
			),
			'twofa_err_expired'      => array(
				'en' => 'Your 2FA verification session expired. Please sign in again.',
				'th' => 'เซสชันยืนยันตัวตน 2 ชั้นหมดเวลาแล้ว กรุณาล็อกอินใหม่อีกครั้ง',
			),
			'twofa_err_invalid'      => array(
				'en' => 'Invalid 2FA code or backup recovery code. Please check your Authenticator app clock and try again.',
				'th' => 'รหัส 2FA หรือรหัสสำรองไม่ถูกต้อง กรุณาตรวจสอบเวลาบนมือถือและลองใหม่อีกครั้ง',
			),
			'twofa_err_replay'       => array(
				'en' => 'This 6-digit code was already used. Please wait a few seconds for the next code in your Authenticator app.',
				'th' => 'รหัส 6 หลักนี้ถูกใช้งานไปแล้ว กรุณารอรหัสชุดถัดไปในแอป Authenticator อีกสักครู่',
			),

			// JS feedback strings.
			'copied'                 => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
			),
			'copy_failed'            => array(
				'en' => 'Could not copy automatically. Please select and copy manually.',
				'th' => 'ไม่สามารถคัดลอกอัตโนมัติได้ กรุณาคลุมดำแล้วคัดลอกด้วยตนเอง',
			),
			'unlocking'              => array(
				'en' => 'Unlocking...',
				'th' => 'กำลังปลดล็อก...',
			),
			'unlocked_ok'            => array(
				'en' => 'IP Unlocked',
				'th' => 'ปลดล็อก IP แล้ว',
			),
			'clearing_logs'          => array(
				'en' => 'Clearing...',
				'th' => 'กำลังล้างประวัติ...',
			),
			'confirm_clear_logs'     => array(
				'en' => 'Clear all security activity logs and active IP lockouts?',
				'th' => 'ยืนยันการล้างบันทึกเหตุการณ์ความปลอดภัยและปลดล็อก IP ทั้งหมดหรือไม่?',
			),
			'cleared_ok'             => array(
				'en' => 'All security logs cleared.',
				'th' => 'ล้างบันทึกเหตุการณ์ทั้งหมดเรียบร้อยแล้ว',
			),
			'sending_test'           => array(
				'en' => 'Sending test alert...',
				'th' => 'กำลังส่งข้อความทดสอบ...',
			),
			'migrating'              => array(
				'en' => 'Importing legacy settings...',
				'th' => 'กำลังนำเข้าการตั้งค่าเดิม...',
			),
			'verifying_2fa'          => array(
				'en' => 'Verifying code...',
				'th' => 'กำลังตรวจสอบรหัส...',
			),
			'disabling_2fa'          => array(
				'en' => 'Disabling 2FA...',
				'th' => 'กำลังปิดใช้งาน 2FA...',
			),
			'confirm_disable_2fa'    => array(
				'en' => 'Disable Two-Factor Authentication for this account?',
				'th' => 'ยืนยันการปิดใช้งานการยืนยันตัวตน 2 ชั้น (2FA) สำหรับบัญชีนี้หรือไม่?',
			),
			'regenerating_codes'     => array(
				'en' => 'Generating new codes...',
				'th' => 'กำลังสร้างรหัสสำรองชุดใหม่...',
			),
			'confirm_regen_codes'    => array(
				'en' => 'Generate 10 new backup codes? Any previous unused backup codes will be invalidated immediately.',
				'th' => 'สร้างรหัสสำรองชุดใหม่ 10 รหัสหรือไม่? รหัสสำรองชุดเก่าที่ยังไม่ได้ใช้จะถูกยกเลิกทันที',
			),
			'ip_added'               => array(
				'en' => 'Added your IP to the allowlist. Click Save Shield Settings to apply.',
				'th' => 'เพิ่ม IP ของคุณลงในรายการยกเว้นแล้ว อย่าลืมกดปุ่มบันทึกการตั้งค่า',
			),
			'ip_already_listed'      => array(
				'en' => 'Your current IP is already in the allowlist.',
				'th' => 'IP ปัจจุบันของคุณอยู่ในรายการยกเว้นเรียบร้อยแล้ว',
			),
			'err_generic'            => array(
				'en' => 'Request failed. Please refresh the page and try again.',
				'th' => 'เกิดข้อผิดพลาด กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง',
			),
		);
	}
}
