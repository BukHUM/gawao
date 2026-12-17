<?php
/**
 * Pillar 3: Static Source Code Analyzer (Active Theme + Custom Plugins) & PHP Error Log Watcher.
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_Scanner_Code {

	/**
	 * Run Source Code Static Analysis + PHP Error Log Watcher.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan() {
		$findings    = array();
		$code_issues = array();
		$score       = 100;

		$targets       = self::get_scan_targets();
		$files_scanned = 0;

		foreach ( $targets as $target ) {
			if ( ! is_dir( $target['path'] ) ) {
				continue;
			}
			$res            = self::scan_directory( $target['path'], $target['label'] );
			$files_scanned += $res['files'];
			$code_issues    = array_merge( $code_issues, $res['issues'] );
		}

		$crit_cnt = 0;
		$warn_cnt = 0;
		foreach ( $code_issues as $ci ) {
			if ( 'critical' === $ci['severity'] ) {
				$crit_cnt++;
				$score -= 10;
			} elseif ( 'warning' === $ci['severity'] ) {
				$warn_cnt++;
				$score -= 3;
			} else {
				$score -= 1;
			}
		}

		if ( $crit_cnt > 0 ) {
			$findings[] = self::finding(
				'critical',
				'code',
				sprintf( Gawao_Auditor_I18n::t( '%d high-risk source code security issue(s) found', 'พบจุดเสี่ยงความปลอดภัยระดับสูงในโค้ด %d จุด' ), $crit_cnt ),
				Gawao_Auditor_I18n::t( 'Inspect exact file & line numbers in the Security & Code tab.', 'ดูชื่อไฟล์และเลขบรรทัดในแท็บ Security & Code' ),
				Gawao_Auditor_I18n::t( 'Use $wpdb->prepare(), escape output, and verify nonces/capabilities.', 'ใช้ $wpdb->prepare(), ฟังก์ชัน escape และตรวจ nonce/capability ให้ครบ' )
			);
		}
		if ( $warn_cnt > 0 ) {
			$findings[] = self::finding(
				'warning',
				'code',
				sprintf( Gawao_Auditor_I18n::t( '%d code quality / performance warning(s) across %d files', 'พบข้อควรปรับปรุงโค้ด/ประสิทธิภาพ %d จุด (สแกน %d ไฟล์)' ), $warn_cnt, $files_scanned ),
				Gawao_Auditor_I18n::t( 'Review unbounded queries, unminified assets, or AJAX checks in Security & Code tab.', 'ตรวจสอบรายละเอียดในแท็บ Security & Code' )
			);
		}
		if ( 0 === $crit_cnt && 0 === $warn_cnt ) {
			$findings[] = self::finding(
				'passed',
				'code',
				sprintf( Gawao_Auditor_I18n::t( 'Source Code Static Scan Clean (%d files scanned)', 'สแกน Source Code ผ่านสะอาด (%d ไฟล์)' ), $files_scanned ),
				Gawao_Auditor_I18n::t( 'No critical security patterns or severe code smells detected in active theme & custom plugins.', 'ไม่พบรูปแบบโค้ดเสี่ยงในธีมและปลั๊กอินที่พัฒนาเอง' )
			);
		}

		// PHP Error Log Watcher
		$log_report = self::scan_php_error_log();
		if ( $log_report['fatal_count'] > 0 ) {
			$score     -= 15;
			$findings[] = self::finding(
				'critical',
				'code',
				sprintf( Gawao_Auditor_I18n::t( '%d PHP Fatal Error(s) found in recent error log', 'พบ PHP Fatal Error ล่าสุด %d รายการใน Error Log' ), $log_report['fatal_count'] ),
				! empty( $log_report['entries'][0]['message'] ) ? $log_report['entries'][0]['message'] : '',
				Gawao_Auditor_I18n::t( 'Inspect the PHP Error Log section in the Security & Code tab.', 'ดูรายละเอียดไฟล์และบรรทัดในส่วน PHP Error Log' )
			);
		} elseif ( $log_report['warning_count'] > 0 ) {
			$score     -= min( 8, $log_report['warning_count'] );
			$findings[] = self::finding(
				'warning',
				'code',
				sprintf( Gawao_Auditor_I18n::t( '%d PHP Warning / Deprecated entries in recent error log', 'พบ PHP Warning / Deprecated ล่าสุด %d รายการ' ), $log_report['warning_count'] ),
				! empty( $log_report['entries'][0]['message'] ) ? $log_report['entries'][0]['message'] : '',
				Gawao_Auditor_I18n::t( 'Fix PHP 8.x warnings to keep logs clean and prevent future breakage.', 'แก้ไข PHP Warning เพื่อความเสถียรใน PHP 8.x' )
			);
		}

		return array(
			'score'         => max( 0, min( 100, $score ) ),
			'files_scanned' => $files_scanned,
			'targets'       => wp_list_pluck( $targets, 'label' ),
			'issues'        => array_slice( $code_issues, 0, 80 ),
			'error_log'     => $log_report,
			'findings'      => $findings,
		);
	}

	/**
	 * Resolve directories to scan (active theme + configured custom plugins; auto-includes gawao-* plugins).
	 *
	 * @return array<int, array{label: string, path: string}>
	 */
	public static function get_scan_targets() {
		$targets = array(
			array(
				'label' => 'Theme: ' . get_stylesheet(),
				'path'  => get_stylesheet_directory(),
			),
		);

		$custom_slugs = get_option( 'gawao_auditor_code_plugins', null );
		if ( null === $custom_slugs || ! is_array( $custom_slugs ) ) {
			// Default: auto-scan custom gawao-* plugins (excluding self to avoid meta-rule false positives)
			$custom_slugs = array();
			if ( is_dir( WP_PLUGIN_DIR ) ) {
				foreach ( (array) scandir( WP_PLUGIN_DIR ) as $entry ) {
					if ( 0 === strpos( $entry, 'gawao-' ) && 'gawao-site-auditor' !== $entry && is_dir( WP_PLUGIN_DIR . '/' . $entry ) ) {
						$custom_slugs[] = $entry;
					}
				}
			}
		}

		foreach ( $custom_slugs as $slug ) {
			$slug = sanitize_file_name( (string) $slug );
			if ( '' !== $slug && 'gawao-site-auditor' !== $slug && is_dir( WP_PLUGIN_DIR . '/' . $slug ) ) {
				$targets[] = array(
					'label' => 'Plugin: ' . $slug,
					'path'  => WP_PLUGIN_DIR . '/' . $slug,
				);
			}
		}

		return $targets;
	}

	/**
	 * Recursively analyze PHP/CSS/JS files in a target directory.
	 *
	 * @param string $dir   Root directory.
	 * @param string $label Display target name.
	 * @return array{files: int, issues: array<int, array<string, mixed>>}
	 */
	private static function scan_directory( $dir, $label ) {
		$files  = 0;
		$issues = array();
		$dir    = wp_normalize_path( $dir );

		try {
			$it = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS )
			);
		} catch ( Exception $e ) {
			return array( 'files' => 0, 'issues' => array() );
		}

		foreach ( $it as $file ) {
			if ( ! $file->isFile() ) {
				continue;
			}
			$full = wp_normalize_path( $file->getPathname() );
			if ( preg_match( '#/(node_modules|vendor|\.git|languages/dict)/#i', $full ) ) {
				continue;
			}
			$ext = strtolower( pathinfo( $full, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, array( 'php', 'js', 'css' ), true ) ) {
				continue;
			}
			if ( preg_match( '/\.min\.(js|css)$/i', $full ) ) {
				continue;
			}

			$files++;
			$rel = $label . '/' . ltrim( str_replace( $dir, '', $full ), '/' );

			// Check large unminified JS/CSS without a .min. sibling
			if ( 'js' === $ext || 'css' === $ext ) {
				$sz = (int) $file->getSize();
				if ( $sz > 40960 ) {
					$min_twin = preg_replace( '/\.(js|css)$/i', '.min.$1', $full );
					if ( ! $min_twin || ! file_exists( $min_twin ) ) {
						$issues[] = array(
							'severity' => 'info',
							'rule'     => 'UNMINIFIED_ASSET',
							'file'     => $rel,
							'line'     => 1,
							'message'  => sprintf( Gawao_Auditor_I18n::t( 'Large unminified %1$s file (%2$s KB) without a .min.%1$s build', 'ไฟล์ %1$s ขนาดใหญ่ (%2$s KB) ยังไม่มีเวอร์ชัน .min.%1$s' ), strtoupper( $ext ), round( $sz / 1024, 1 ) ),
						);
					}
				}
				continue;
			}

			// PHP Static Security & Performance Rules
			if ( (int) $file->getSize() > 524288 ) {
				continue;
			}
			$raw = @file_get_contents( $full );
			if ( false === $raw ) {
				continue;
			}

			$lines = explode( "\n", $raw );
			foreach ( $lines as $idx => $line ) {
				$ln   = $idx + 1;
				$trim = trim( $line );
				// Skip pure comments
				if ( '' === $trim || 0 === strpos( $trim, '//' ) || 0 === strpos( $trim, '*' ) || 0 === strpos( $trim, '/*' ) ) {
					continue;
				}

				// Rule 1: Dangerous execution functions
				if ( preg_match( '/\b(eval|shell_exec|passthru|proc_open|popen)\s*\(/i', $line, $m ) ) {
					$issues[] = array(
						'severity' => 'critical',
						'rule'     => 'DANGEROUS_FUNC',
						'file'     => $rel,
						'line'     => $ln,
						'message'  => sprintf( Gawao_Auditor_I18n::t( 'Dangerous PHP function call: %s()', 'พบคำสั่ง PHP ที่มีความเสี่ยงสูง: %s()' ), $m[1] ),
					);
				}

				// Rule 2: Direct unescaped echo of raw superglobals
				if ( preg_match( '/\becho\s+\$_(GET|POST|REQUEST|COOKIE)\b/i', $line, $m ) ) {
					$issues[] = array(
						'severity' => 'critical',
						'rule'     => 'RAW_XSS_ECHO',
						'file'     => $rel,
						'line'     => $ln,
						'message'  => sprintf( Gawao_Auditor_I18n::t( 'Direct unescaped echo of $_%s (XSS risk)', 'แสดงค่า $_%s โดยตรงโดยไม่ Escape (เสี่ยง XSS)' ), strtoupper( $m[1] ) ),
					);
				}

				// Rule 3: Unprepared $wpdb query directly interpolating superglobals
				if ( preg_match( '/\$wpdb->(query|get_results|get_var|get_row|get_col)\s*\([^;]*\$_(GET|POST|REQUEST)/i', $line ) && false === stripos( $line, 'prepare' ) ) {
					$issues[] = array(
						'severity' => 'critical',
						'rule'     => 'UNPREPARED_SQL',
						'file'     => $rel,
						'line'     => $ln,
						'message'  => Gawao_Auditor_I18n::t( 'Database query references superglobal without $wpdb->prepare() (SQL Injection risk)', 'คำสั่ง SQL ใช้ตัวแปร Input โดยไม่ผ่าน $wpdb->prepare() (เสี่ยง SQL Injection)' ),
					);
				}

				// Rule 4: Unbounded WP_Query (posts_per_page => -1)
				if ( preg_match( '/[\'"](?:posts_per_page|numberposts)[\'"]\s*=>\s*-1\b/', $line ) ) {
					$issues[] = array(
						'severity' => 'warning',
						'rule'     => 'UNBOUNDED_QUERY',
						'file'     => $rel,
						'line'     => $ln,
						'message'  => Gawao_Auditor_I18n::t( 'Unbounded query (posts_per_page => -1) can cause memory spikes as post count grows', 'Query ไม่จำกัดจำนวน (-1) อาจกิน RAM สูงเมื่อบทความเพิ่มขึ้น' ),
					);
				}

				// Rule 5: Blocking remote file_get_contents('http...')
				if ( preg_match( '/\bfile_get_contents\s*\(\s*[\'"]https?:\/\//i', $line ) ) {
					$issues[] = array(
						'severity' => 'warning',
						'rule'     => 'BLOCKING_FGC',
						'file'     => $rel,
						'line'     => $ln,
						'message'  => Gawao_Auditor_I18n::t( 'Uses file_get_contents() on remote URL — prefer wp_remote_get() with timeout', 'ใช้ file_get_contents() กับ URL ภายนอก ควรเปลี่ยนเป็น wp_remote_get() พร้อม timeout' ),
					);
				}
			}

			// File-level check: wp_ajax_ registration without any nonce check in file
			if ( preg_match( '/add_action\s*\(\s*[\'"]wp_ajax_(?:nopriv_)?([a-z0-9_-]+)[\'"]/i', $raw, $am ) ) {
				if ( ! preg_match( '/(check_ajax_referer|wp_verify_nonce|verify_ajax)/i', $raw ) ) {
					$issues[] = array(
						'severity' => 'warning',
						'rule'     => 'AJAX_NO_NONCE',
						'file'     => $rel,
						'line'     => 1,
						'message'  => sprintf( Gawao_Auditor_I18n::t( 'AJAX endpoint "%s" found in file without obvious nonce verification', 'พบ AJAX endpoint "%s" แต่ไม่พบการตรวจ Nonce ในไฟล์นี้' ), $am[1] ),
					);
				}
			}
		}

		return array(
			'files'  => $files,
			'issues' => $issues,
		);
	}

	/**
	 * Read tail of WordPress debug.log / PHP error_log and group recent Fatal/Warning/Deprecated entries.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan_php_error_log() {
		$candidates = array();
		if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && file_exists( WP_DEBUG_LOG ) ) {
			$candidates[] = WP_DEBUG_LOG;
		}
		if ( file_exists( WP_CONTENT_DIR . '/debug.log' ) ) {
			$candidates[] = WP_CONTENT_DIR . '/debug.log';
		}
		$php_log = (string) ini_get( 'error_log' );
		if ( '' !== $php_log && file_exists( $php_log ) && is_readable( $php_log ) ) {
			$candidates[] = $php_log;
		}
		if ( file_exists( ABSPATH . 'error_log' ) && is_readable( ABSPATH . 'error_log' ) ) {
			$candidates[] = ABSPATH . 'error_log';
		}

		$bookmarks = get_option( 'gawao_auditor_log_bookmarks', array() );
		if ( ! is_array( $bookmarks ) ) {
			$bookmarks = array();
		}

		$log_file = '';
		foreach ( array_unique( $candidates ) as $c ) {
			clearstatcache( true, $c );
			if ( is_readable( $c ) && filesize( $c ) > 0 ) {
				$log_file = $c;
				break;
			}
		}

		if ( '' === $log_file ) {
			return array(
				'found'         => false,
				'path'          => '',
				'size_kb'       => 0,
				'fatal_count'   => 0,
				'warning_count' => 0,
				'entries'       => array(),
			);
		}

		$size         = (int) filesize( $log_file );
		$norm_path    = wp_normalize_path( $log_file );
		$bm           = isset( $bookmarks[ $norm_path ] ) && is_array( $bookmarks[ $norm_path ] ) ? $bookmarks[ $norm_path ] : array();
		$bm_offset    = isset( $bm['offset'] ) ? max( 0, (int) $bm['offset'] ) : 0;
		$cleared_at   = isset( $bm['cleared_at'] ) ? max( 0, (int) $bm['cleared_at'] ) : 0;
		$start_offset = ( $bm_offset > 0 && $size >= $bm_offset ) ? $bm_offset : 0;
		$unread_bytes = max( 0, $size - $start_offset );

		if ( 0 === $unread_bytes ) {
			return array(
				'found'         => true,
				'path'          => basename( $log_file ),
				'size_kb'       => round( $size / 1024, 1 ),
				'fatal_count'   => 0,
				'warning_count' => 0,
				'entries'       => array(),
			);
		}

		$fp = @fopen( $log_file, 'rb' );
		if ( ! $fp ) {
			return array( 'found' => false, 'path' => $log_file, 'size_kb' => 0, 'fatal_count' => 0, 'warning_count' => 0, 'entries' => array() );
		}

		// Read at most the last 64 KB of unread log entries safely
		$read_bytes = min( 65536, $unread_bytes );
		fseek( $fp, -$read_bytes, SEEK_END );
		$chunk = (string) fread( $fp, $read_bytes );
		fclose( $fp );

		$lines   = array_reverse( explode( "\n", $chunk ) );
		$grouped = array();
		$fatals  = 0;
		$warns   = 0;

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( ! preg_match( '/PHP\s+(Fatal error|Parse error|Warning|Deprecated|Notice):\s*(.+)$/i', $line, $m ) ) {
				continue;
			}
			$ts = '';
			if ( preg_match( '/^\[([^\]]+)\]/', $line, $tm ) ) {
				$ts = $tm[1];
				if ( $cleared_at > 0 ) {
					$parsed_ts = strtotime( $ts );
					if ( false !== $parsed_ts && $parsed_ts <= $cleared_at ) {
						continue;
					}
				}
			}
			$level = strtolower( $m[1] );
			$msg   = trim( $m[2] );
			// Normalize absolute path for cleaner display
			$msg_short = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $msg ) );
			$key       = $level . '|' . substr( $msg_short, 0, 140 );

			$is_fatal = ( false !== strpos( $level, 'fatal' ) || false !== strpos( $level, 'parse' ) );
			if ( $is_fatal ) {
				$fatals++;
			} elseif ( 'warning' === $level || 'deprecated' === $level ) {
				$warns++;
			}

			if ( ! isset( $grouped[ $key ] ) ) {
				$grouped[ $key ] = array(
					'level'     => $is_fatal ? 'fatal' : $level,
					'message'   => substr( $msg_short, 0, 260 ),
					'last_seen' => $ts,
					'count'     => 1,
				);
			} else {
				$grouped[ $key ]['count']++;
			}

			if ( count( $grouped ) >= 20 ) {
				break;
			}
		}

		return array(
			'found'         => true,
			'path'          => basename( $log_file ),
			'size_kb'       => round( $size / 1024, 1 ),
			'fatal_count'   => $fatals,
			'warning_count' => $warns,
			'entries'       => array_values( $grouped ),
		);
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
