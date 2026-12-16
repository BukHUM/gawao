<?php
/**
 * Pillar 2: Security Headers, Server Hardening, Account/Plugin Hygiene & WordPress Core Integrity Scanner.
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_Scanner_Security {

	/**
	 * Run full Security & Hardening audit.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan() {
		$findings = array();
		$score    = 100;

		// 1. HTTP Security Headers check on homepage
		$headers_report = self::check_security_headers();
		$missing_h      = array();
		foreach ( $headers_report as $hk => $hinfo ) {
			if ( ! $hinfo['present'] ) {
				$missing_h[] = $hinfo['label'];
				$score      -= $hinfo['penalty'];
			}
		}
		if ( ! empty( $missing_h ) ) {
			$findings[] = self::finding(
				count( $missing_h ) >= 3 ? 'warning' : 'info',
				'security',
				sprintf( Gawao_Auditor_I18n::t( 'Missing %d HTTP Security Header(s)', 'ขาด HTTP Security Header %d รายการ' ), count( $missing_h ) ),
				implode( ', ', $missing_h ),
				Gawao_Auditor_I18n::t( 'Add missing headers via your theme send_headers hook, .htaccess, or Cloudflare Transform Rules.', 'เพิ่ม Header ที่ขาดผ่าน send_headers, .htaccess หรือ Cloudflare' )
			);
		} else {
			$findings[] = self::finding(
				'passed',
				'security',
				Gawao_Auditor_I18n::t( 'All 6 Core HTTP Security Headers Present', 'มี HTTP Security Headers ครบทั้ง 6 รายการ' ),
				'HSTS, CSP, X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy'
			);
		}

		// 2. HTTPS & WordPress Config Hardening
		if ( ! is_ssl() && 0 !== strpos( home_url(), 'https://' ) ) {
			$score     -= 15;
			$findings[] = self::finding(
				'critical',
				'security',
				Gawao_Auditor_I18n::t( 'Site URL is not using HTTPS', 'URL เว็บไซต์ไม่ได้ใช้ HTTPS' ),
				home_url(),
				Gawao_Auditor_I18n::t( 'Enable SSL/HTTPS and force HTTPS redirects.', 'เปิดใช้งาน SSL/HTTPS และ Redirect จาก HTTP ไป HTTPS' )
			);
		}

		$is_local = self::is_local_environment();
		if ( defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY && defined( 'WP_DEBUG' ) && WP_DEBUG && ! $is_local ) {
			$score     -= 15;
			$findings[] = self::finding(
				'critical',
				'security',
				Gawao_Auditor_I18n::t( 'WP_DEBUG_DISPLAY is enabled on production!', 'WP_DEBUG_DISPLAY เปิดค้างไว้บนเว็บจริง!' ),
				Gawao_Auditor_I18n::t( 'PHP errors and internal server paths may leak to public visitors.', 'อาจทำให้ข้อมูล path ภายในเซิร์ฟเวอร์หลุดออกไปหน้าเว็บ' ),
				Gawao_Auditor_I18n::t( 'Set define( \'WP_DEBUG_DISPLAY\', false ); in wp-config.php.', 'ตั้งค่า define( \'WP_DEBUG_DISPLAY\', false ); ใน wp-config.php' )
			);
		}

		if ( ! defined( 'DISALLOW_FILE_EDIT' ) || ! DISALLOW_FILE_EDIT ) {
			$score     -= 5;
			$findings[] = self::finding(
				'warning',
				'security',
				Gawao_Auditor_I18n::t( 'Built-in Theme/Plugin File Editor is enabled', 'เปิดใช้งานตัวแก้ไขไฟล์ Theme/Plugin ในหลังบ้านไว้' ),
				Gawao_Auditor_I18n::t( 'DISALLOW_FILE_EDIT is not set to true in wp-config.php.', 'ยังไม่ได้ตั้ง DISALLOW_FILE_EDIT เป็น true ใน wp-config.php' ),
				Gawao_Auditor_I18n::t( 'Add define( \'DISALLOW_FILE_EDIT\', true ); to wp-config.php to prevent PHP edits if an admin account is compromised.', 'เพิ่ม define( \'DISALLOW_FILE_EDIT\', true ); ใน wp-config.php' )
			);
		}

		// 3. Exposed Sensitive Files & Endpoints Probe
		$exposures = self::probe_sensitive_endpoints();
		foreach ( $exposures as $ex ) {
			if ( $ex['exposed'] ) {
				$score     -= $ex['penalty'];
				$findings[] = self::finding(
					$ex['severity'],
					'security',
					$ex['title'],
					$ex['url'] . ' (HTTP ' . $ex['status'] . ')',
					$ex['fix']
				);
			}
		}

		// 4. File permissions check (Linux/Unix only)
		$perms = self::check_file_permissions();
		foreach ( $perms as $pm ) {
			if ( ! $pm['ok'] ) {
				$score     -= 8;
				$findings[] = self::finding(
					'warning',
					'security',
					sprintf( Gawao_Auditor_I18n::t( 'Weak permissions on %1$s (%2$s)', 'สิทธิ์ไฟล์ %1$s กว้างเกินไป (%2$s)' ), $pm['name'], $pm['mode'] ),
					$pm['path'],
					sprintf( Gawao_Auditor_I18n::t( 'Tighten permissions to %s.', 'ปรับสิทธิ์ไฟล์เป็น %s' ), $pm['recommended'] )
				);
			}
		}

		// 5. Account & Plugin/Theme Hygiene
		$hygiene = self::check_hygiene();
		if ( $hygiene['has_admin_user'] ) {
			$score     -= 8;
			$findings[] = self::finding(
				'warning',
				'security',
				Gawao_Auditor_I18n::t( 'Default username "admin" exists', 'พบบัญชีชื่อผู้ใช้เริ่มต้น "admin"' ),
				Gawao_Auditor_I18n::t( 'Attackers target the username "admin" first in brute-force attacks.', 'แฮกเกอร์มักสุ่มรหัสผ่านกับชื่อผู้ใช้ admin เป็นอันดับแรก' ),
				Gawao_Auditor_I18n::t( 'Create a new Administrator account with a unique username and remove "admin".', 'สร้างบัญชีแอดมินชื่ออื่นแล้วลบบัญชี admin ออก' )
			);
		}
		if ( $hygiene['inactive_plugins'] > 0 ) {
			$score     -= min( 8, $hygiene['inactive_plugins'] * 2 );
			$findings[] = self::finding(
				'warning',
				'security',
				sprintf( Gawao_Auditor_I18n::t( '%d inactive plugin(s) left installed', 'มีปลั๊กอินที่ปิดไว้แต่ยังไม่ลบ %d ตัว' ), $hygiene['inactive_plugins'] ),
				implode( ', ', array_slice( $hygiene['inactive_plugin_names'], 0, 6 ) ),
				Gawao_Auditor_I18n::t( 'Delete unused plugins completely — inactive PHP files can still contain exploitable vulnerabilities.', 'ควรลบปลั๊กอินที่ไม่ได้ใช้ออกจากเซิร์ฟเวอร์ เพื่อลดช่องโหว่' )
			);
		}
		if ( $hygiene['pending_updates'] > 0 ) {
			$score     -= min( 12, $hygiene['pending_updates'] * 3 );
			$findings[] = self::finding(
				'warning',
				'security',
				sprintf( Gawao_Auditor_I18n::t( '%d pending plugin/theme/core update(s)', 'มีอัปเดตปลั๊กอิน/ธีม/Core ค้างอยู่ %d รายการ' ), $hygiene['pending_updates'] ),
				sprintf( 'Core: %d · Plugins: %d · Themes: %d', $hygiene['core_updates'], $hygiene['plugin_updates'], $hygiene['theme_updates'] ),
				Gawao_Auditor_I18n::t( 'Keep WordPress core, plugins, and themes updated to patch known CVEs.', 'อัปเดตปลั๊กอินและ Core ให้เป็นเวอร์ชันล่าสุดสม่ำเสมอ' )
			);
		}

		// 6. WordPress Core File Integrity (Checksums vs WordPress.org)
		$integrity = self::check_core_integrity();
		if ( 'ok' === $integrity['status'] ) {
			$findings[] = self::finding(
				'passed',
				'security',
				sprintf( Gawao_Auditor_I18n::t( 'WordPress Core Integrity Verified (%d files checked)', 'ตรวจสอบความถูกต้องไฟล์ WordPress Core ผ่าน (%d ไฟล์)' ), $integrity['checked'] ),
				sprintf( 'WP %s checksums match official WordPress.org signatures.', $integrity['version'] )
			);
		} elseif ( 'modified' === $integrity['status'] ) {
			$score     -= 20;
			$findings[] = self::finding(
				'critical',
				'security',
				sprintf( Gawao_Auditor_I18n::t( '%d modified WordPress Core file(s) detected!', 'พบไฟล์ WordPress Core ถูกแก้ไข %d ไฟล์!' ), count( $integrity['modified'] ) ),
				implode( ', ', array_slice( $integrity['modified'], 0, 8 ) ),
				Gawao_Auditor_I18n::t( 'Inspect modified core files immediately and reinstall WordPress Core if unexpected.', 'ตรวจสอบไฟล์ที่ถูกแก้ไขทันที หากไม่ได้แก้เองให้กด Re-install WordPress Core' )
			);
		}

		return array(
			'score'     => max( 0, min( 100, $score ) ),
			'headers'   => $headers_report,
			'exposures' => $exposures,
			'perms'     => $perms,
			'hygiene'   => $hygiene,
			'integrity' => $integrity,
			'findings'  => $findings,
		);
	}

	/**
	 * Check 6 standard HTTP security headers on homepage.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function check_security_headers() {
		$resp = wp_remote_head(
			home_url( '/' ),
			array(
				'timeout'     => 10,
				'redirection' => 2,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
			)
		);
		$headers = is_wp_error( $resp ) ? array() : wp_remote_retrieve_headers( $resp );

		$spec = array(
			'strict-transport-security' => array( 'label' => 'Strict-Transport-Security (HSTS)', 'penalty' => 4 ),
			'content-security-policy'   => array( 'label' => 'Content-Security-Policy (CSP)', 'penalty' => 3 ),
			'x-content-type-options'    => array( 'label' => 'X-Content-Type-Options', 'penalty' => 4 ),
			'x-frame-options'           => array( 'label' => 'X-Frame-Options', 'penalty' => 3 ),
			'referrer-policy'           => array( 'label' => 'Referrer-Policy', 'penalty' => 2 ),
			'permissions-policy'        => array( 'label' => 'Permissions-Policy', 'penalty' => 2 ),
		);

		$out = array();
		foreach ( $spec as $k => $meta ) {
			$val = isset( $headers[ $k ] ) ? $headers[ $k ] : '';
			if ( is_array( $val ) ) {
				$val = implode( '; ', $val );
			}
			$val       = trim( (string) $val );
			$out[ $k ] = array(
				'label'   => $meta['label'],
				'present' => '' !== $val,
				'value'   => strlen( $val ) > 120 ? substr( $val, 0, 120 ) . '...' : $val,
				'penalty' => $meta['penalty'],
			);
		}
		return $out;
	}

	/**
	 * Probe sensitive endpoints to confirm they are blocked or absent.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function probe_sensitive_endpoints() {
		$checks = array(
			array(
				'key'      => 'debug_log',
				'url'      => content_url( 'debug.log' ),
				'title'    => Gawao_Auditor_I18n::t( 'wp-content/debug.log is publicly accessible!', 'ไฟล์ wp-content/debug.log เปิดอ่านได้จากภายนอก!' ),
				'severity' => 'critical',
				'penalty'  => 18,
				'fix'      => Gawao_Auditor_I18n::t( 'Block debug.log in .htaccess (Deny from all) and delete old log files.', 'บล็อกไฟล์ debug.log ใน .htaccess และลบไฟล์เก่าทิ้ง' ),
			),
			array(
				'key'      => 'xmlrpc',
				'url'      => site_url( 'xmlrpc.php' ),
				'title'    => Gawao_Auditor_I18n::t( 'xmlrpc.php is publicly reachable (HTTP 200/405)', 'xmlrpc.php ยังเปิดรับการเชื่อมต่อจากภายนอก' ),
				'severity' => 'warning',
				'penalty'  => 6,
				'fix'      => Gawao_Auditor_I18n::t( 'Block xmlrpc.php at .htaccess or Cloudflare WAF to stop brute-force amplification.', 'บล็อก xmlrpc.php ที่ .htaccess หรือ Cloudflare WAF' ),
			),
			array(
				'key'      => 'readme',
				'url'      => site_url( 'readme.html' ),
				'title'    => Gawao_Auditor_I18n::t( 'WordPress readme.html is publicly visible', 'ไฟล์ readme.html เปิดอ่านได้จากภายนอก' ),
				'severity' => 'info',
				'penalty'  => 2,
				'fix'      => Gawao_Auditor_I18n::t( 'Delete or block readme.html to avoid exposing exact WordPress version.', 'ลบหรือบล็อกไฟล์ readme.html เพื่อไม่ให้เผยเวอร์ชัน WP' ),
			),
		);

		$out = array();
		foreach ( $checks as $c ) {
			$resp   = wp_remote_head(
				$c['url'],
				array(
					'timeout'     => 6,
					'redirection' => 0,
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				)
			);
			$code    = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
			$exposed = ( 'xmlrpc' === $c['key'] ) ? in_array( $code, array( 200, 405 ), true ) : ( 200 === $code );
			$out[]   = array_merge(
				$c,
				array(
					'status'  => $code,
					'exposed' => $exposed,
				)
			);
		}
		return $out;
	}

	/**
	 * Check Unix file permissions on wp-config.php and uploads dir.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function check_file_permissions() {
		if ( 0 === stripos( PHP_OS, 'WIN' ) ) {
			return array();
		}

		$list   = array();
		$config = file_exists( ABSPATH . 'wp-config.php' ) ? ABSPATH . 'wp-config.php' : ( file_exists( dirname( ABSPATH ) . '/wp-config.php' ) ? dirname( ABSPATH ) . '/wp-config.php' : '' );
		if ( '' !== $config ) {
			$mode   = substr( sprintf( '%o', fileperms( $config ) ), -4 );
			$ok     = in_array( $mode, array( '0400', '0440', '0600', '0640', '0644' ), true );
			$list[] = array(
				'name'        => 'wp-config.php',
				'path'        => $config,
				'mode'        => $mode,
				'recommended' => '0600 / 0640',
				'ok'          => $ok,
			);
		}

		$up = wp_upload_dir();
		if ( ! empty( $up['basedir'] ) && is_dir( $up['basedir'] ) ) {
			$mode   = substr( sprintf( '%o', fileperms( $up['basedir'] ) ), -4 );
			$ok     = ( '0777' !== $mode && '0776' !== $mode );
			$list[] = array(
				'name'        => 'wp-content/uploads',
				'path'        => $up['basedir'],
				'mode'        => $mode,
				'recommended' => '0755',
				'ok'          => $ok,
			);
		}
		return $list;
	}

	/**
	 * Check user accounts, inactive plugins/themes, and pending updates.
	 *
	 * @return array<string, mixed>
	 */
	public static function check_hygiene() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$admin_user  = get_user_by( 'login', 'admin' );
		$admins      = get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) );
		$all_plugins = get_plugins();
		$active      = (array) get_option( 'active_plugins', array() );

		$inactive_names = array();
		foreach ( $all_plugins as $file => $pdata ) {
			if ( ! in_array( $file, $active, true ) ) {
				$inactive_names[] = ! empty( $pdata['Name'] ) ? (string) $pdata['Name'] : $file;
			}
		}

		$update_plugins = get_site_transient( 'update_plugins' );
		$update_themes  = get_site_transient( 'update_themes' );
		$update_core    = get_site_transient( 'update_core' );

		$p_upd = ( is_object( $update_plugins ) && ! empty( $update_plugins->response ) ) ? count( $update_plugins->response ) : 0;
		$t_upd = ( is_object( $update_themes ) && ! empty( $update_themes->response ) ) ? count( $update_themes->response ) : 0;
		$c_upd = 0;
		if ( is_object( $update_core ) && ! empty( $update_core->updates ) && is_array( $update_core->updates ) ) {
			foreach ( $update_core->updates as $u ) {
				if ( isset( $u->response ) && 'upgrade' === $u->response ) {
					$c_upd = 1;
					break;
				}
			}
		}

		return array(
			'has_admin_user'        => (bool) $admin_user,
			'admin_count'           => count( $admins ),
			'total_plugins'         => count( $all_plugins ),
			'active_plugins'        => count( $active ),
			'inactive_plugins'      => count( $inactive_names ),
			'inactive_plugin_names' => $inactive_names,
			'core_updates'          => $c_upd,
			'plugin_updates'        => $p_upd,
			'theme_updates'         => $t_upd,
			'pending_updates'       => $c_upd + $p_upd + $t_upd,
		);
	}

	/**
	 * Verify WordPress Core PHP files against official WordPress.org MD5 checksums.
	 *
	 * @return array<string, mixed>
	 */
	public static function check_core_integrity() {
		global $wp_version;
		$locale    = get_locale();
		$cache_key = 'gawao_auditor_core_cs_' . md5( $wp_version . '_' . $locale );
		$checksums = get_transient( $cache_key );

		if ( false === $checksums ) {
			$url  = add_query_arg(
				array(
					'version' => $wp_version,
					'locale'  => $locale,
				),
				'https://api.wordpress.org/core/checksums/1.0/'
			);
			$resp = wp_remote_get( $url, array( 'timeout' => 12 ) );
			if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
				$body = json_decode( wp_remote_retrieve_body( $resp ), true );
				if ( ! empty( $body['checksums'] ) && is_array( $body['checksums'] ) ) {
					$checksums = $body['checksums'];
					set_transient( $cache_key, $checksums, 6 * HOUR_IN_SECONDS );
				}
			}
		}

		if ( ! is_array( $checksums ) || empty( $checksums ) ) {
			return array(
				'status'   => 'skipped',
				'version'  => $wp_version,
				'checked'  => 0,
				'modified' => array(),
			);
		}

		$checked  = 0;
		$modified = array();
		foreach ( $checksums as $rel => $expected_md5 ) {
			// Skip wp-content (user themes/plugins) & non-PHP files for speed
			if ( 0 === strpos( $rel, 'wp-content/' ) || '.php' !== substr( $rel, -4 ) ) {
				continue;
			}
			$full = ABSPATH . $rel;
			if ( ! file_exists( $full ) ) {
				continue;
			}
			$checked++;
			if ( md5_file( $full ) !== $expected_md5 ) {
				$modified[] = $rel;
			}
		}

		return array(
			'status'   => empty( $modified ) ? 'ok' : 'modified',
			'version'  => $wp_version,
			'checked'  => $checked,
			'modified' => $modified,
		);
	}

	/**
	 * Detect local dev environment so WP_DEBUG on localhost isn't flagged as Critical.
	 */
	private static function is_local_environment() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return (bool) preg_match( '/(\.local|\.test|localhost|127\.0\.0\.1)$/i', $host );
	}

	private static function finding( $severity, $category, $title, $detail, $fix = '' ) {
		return array(
			'severity' => $severity,
			'category' => $category,
			'title'    => $title,
			'detail'   => $detail,
			'fix'      => $fix,
		);
	}
}
