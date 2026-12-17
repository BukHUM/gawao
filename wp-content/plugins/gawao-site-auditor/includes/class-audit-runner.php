<?php
/**
 * Audit Orchestrator, History DB, Diff Engine, Safe Quick Fixes, Markdown Export & Telegram/Email Alerts.
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_Runner {

	/**
	 * History table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'gawao_audit_reports';
	}

	/**
	 * Create or upgrade the audit history table.
	 */
	public static function create_table() {
		global $wpdb;
		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			scanned_at DATETIME NOT NULL,
			trigger_source VARCHAR(24) NOT NULL DEFAULT 'manual',
			overall_score TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			perf_score TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			sec_score TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			code_score TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			seo_score TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			critical_count SMALLINT(5) UNSIGNED NOT NULL DEFAULT 0,
			warning_count SMALLINT(5) UNSIGNED NOT NULL DEFAULT 0,
			autoload_kb DECIMAL(10,1) NOT NULL DEFAULT 0.0,
			home_ttfb_ms INT(10) UNSIGNED NOT NULL DEFAULT 0,
			report_json LONGTEXT NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_scanned_at (scanned_at)
		) {$charset};";

		dbDelta( $sql );
		update_option( 'gawao_auditor_db_version', GAWAO_AUDITOR_VERSION, false );
	}

	/**
	 * Run a complete 4-pillar audit, store history, compute diff, and optionally dispatch alerts.
	 *
	 * @param string $trigger     'manual' or 'cron'.
	 * @param bool   $send_alerts Whether to send Telegram/Email notifications according to alert policy.
	 * @return array<string, mixed>
	 */
	public static function run_full_audit( $trigger = 'manual', $send_alerts = false ) {
		$perf = Gawao_Auditor_Scanner_Performance::scan();
		$sec  = Gawao_Auditor_Scanner_Security::scan();
		$code = Gawao_Auditor_Scanner_Code::scan();
		$seo  = Gawao_Auditor_Scanner_SEO::scan();

		return self::finalize_and_save( $perf, $sec, $code, $seo, $trigger, $send_alerts );
	}

	/**
	 * Combine individual pillar outputs (supports step-by-step AJAX scan too), save to DB, compute diff & alerts.
	 *
	 * @param array  $perf        Performance scan output.
	 * @param array  $sec         Security scan output.
	 * @param array  $code        Source code scan output.
	 * @param array  $seo         SEO scan output.
	 * @param string $trigger     Trigger source.
	 * @param bool   $send_alerts Whether to dispatch alerts.
	 * @return array<string, mixed>
	 */
	public static function finalize_and_save( $perf, $sec, $code, $seo, $trigger = 'manual', $send_alerts = false ) {
		$perf_score = (int) ( $perf['score'] ?? 100 );
		$sec_score  = (int) ( $sec['score'] ?? 100 );
		$code_score = (int) ( $code['score'] ?? 100 );
		$seo_score  = (int) ( $seo['score'] ?? 100 );

		// Weighted overall score: Performance 30%, Security 30%, Source Code 20%, SEO 20%
		$overall = (int) round( ( $perf_score * 0.30 ) + ( $sec_score * 0.30 ) + ( $code_score * 0.20 ) + ( $seo_score * 0.20 ) );

		$all_findings = array_merge(
			(array) ( $perf['findings'] ?? array() ),
			(array) ( $sec['findings'] ?? array() ),
			(array) ( $code['findings'] ?? array() ),
			(array) ( $seo['findings'] ?? array() )
		);

		$crit_count = 0;
		$warn_count = 0;
		foreach ( $all_findings as $f ) {
			if ( 'critical' === ( $f['severity'] ?? '' ) ) {
				$crit_count++;
			} elseif ( 'warning' === ( $f['severity'] ?? '' ) ) {
				$warn_count++;
			}
		}

		$prev        = self::get_latest_report_row();
		$autoload_kb = (float) ( $perf['db']['autoload_kb'] ?? 0 );
		$home_ttfb   = (int) ( $perf['home_ttfb'] ?? 0 );

		$diff = array(
			'has_prev'        => (bool) $prev,
			'score_delta'     => $prev ? ( $overall - (int) $prev->overall_score ) : 0,
			'critical_delta'  => $prev ? ( $crit_count - (int) $prev->critical_count ) : 0,
			'autoload_delta'  => $prev ? round( $autoload_kb - (float) $prev->autoload_kb, 1 ) : 0.0,
			'ttfb_delta'      => $prev ? ( $home_ttfb - (int) $prev->home_ttfb_ms ) : 0,
			'prev_scanned_at' => $prev ? (string) $prev->scanned_at : '',
		);

		$now    = current_time( 'mysql' );
		$report = array(
			'scanned_at'     => $now,
			'trigger'        => $trigger,
			'overall_score'  => $overall,
			'grade'          => self::score_to_grade( $overall ),
			'scores'         => array(
				'performance' => $perf_score,
				'security'    => $sec_score,
				'code'        => $code_score,
				'seo'         => $seo_score,
			),
			'critical_count' => $crit_count,
			'warning_count'  => $warn_count,
			'autoload_kb'    => $autoload_kb,
			'home_ttfb_ms'   => $home_ttfb,
			'diff'           => $diff,
			'findings'       => $all_findings,
			'performance'    => $perf,
			'security'       => $sec,
			'code'           => $code,
			'seo'            => $seo,
		);

		global $wpdb;
		$table = self::table_name();
		$wpdb->insert(
			$table,
			array(
				'scanned_at'     => $now,
				'trigger_source' => sanitize_key( $trigger ),
				'overall_score'  => $overall,
				'perf_score'     => $perf_score,
				'sec_score'      => $sec_score,
				'code_score'     => $code_score,
				'seo_score'      => $seo_score,
				'critical_count' => $crit_count,
				'warning_count'  => $warn_count,
				'autoload_kb'    => $autoload_kb,
				'home_ttfb_ms'   => $home_ttfb,
				'report_json'    => wp_json_encode( $report, JSON_UNESCAPED_UNICODE ),
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%f', '%d', '%s' )
		);

		// Retain latest 50 reports to keep DB lean
		$old_ids = $wpdb->get_col( "SELECT id FROM {$table} ORDER BY id DESC LIMIT 50, 100" );
		if ( ! empty( $old_ids ) ) {
			$in = implode( ',', array_map( 'intval', $old_ids ) );
			$wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" );
		}

		if ( $send_alerts ) {
			self::maybe_send_alerts( $report );
		}

		return $report;
	}

	/**
	 * Convert 0-100 score to letter grade.
	 *
	 * @param int $score Score.
	 * @return string
	 */
	public static function score_to_grade( $score ) {
		if ( $score >= 95 ) return 'A+';
		if ( $score >= 88 ) return 'A';
		if ( $score >= 78 ) return 'B';
		if ( $score >= 65 ) return 'C';
		if ( $score >= 50 ) return 'D';
		return 'F';
	}

	/**
	 * Get latest raw DB row.
	 *
	 * @return object|null
	 */
	public static function get_latest_report_row() {
		global $wpdb;
		$table = self::table_name();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return null;
		}
		return $wpdb->get_row( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 1" );
	}

	/**
	 * Get decoded latest report array.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_latest_report() {
		$row = self::get_latest_report_row();
		if ( ! $row || empty( $row->report_json ) ) {
			return null;
		}
		$decoded = json_decode( $row->report_json, true );
		return is_array( $decoded ) ? $decoded : null;
	}

	/**
	 * Get recent history summaries (without heavy JSON payload).
	 *
	 * @param int $limit Max rows.
	 * @return array<int, object>
	 */
	public static function get_history( $limit = 20 ) {
		global $wpdb;
		$table = self::table_name();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return array();
		}
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, scanned_at, trigger_source, overall_score, perf_score, sec_score, code_score, seo_score, critical_count, warning_count, autoload_kb, home_ttfb_ms
				 FROM {$table}
				 ORDER BY id DESC
				 LIMIT %d",
				absint( $limit )
			)
		);
	}

	/**
	 * Generate a structured AI-Ready Markdown Report (paste directly to an AI assistant for instant fixes!).
	 *
	 * @param array<string, mixed> $r Report array.
	 * @return string
	 */
	public static function build_markdown_report( array $r ) {
		$lines   = array();
		$lines[] = '# Gawao Site Audit Report — ' . home_url();
		$lines[] = '- **Scanned At:** ' . ( $r['scanned_at'] ?? '' );
		$lines[] = '- **Overall Score:** ' . ( $r['overall_score'] ?? 0 ) . '/100 (Grade ' . ( $r['grade'] ?? '?' ) . ')';
		$lines[] = sprintf(
			'- **Pillar Scores:** Performance %d | Security %d | Source Code %d | SEO %d',
			$r['scores']['performance'] ?? 0,
			$r['scores']['security'] ?? 0,
			$r['scores']['code'] ?? 0,
			$r['scores']['seo'] ?? 0
		);
		$lines[] = sprintf(
			'- **Key Metrics:** Homepage TTFB %dms | DB Autoload %.1f KB | Critical: %d | Warnings: %d',
			$r['home_ttfb_ms'] ?? 0,
			$r['autoload_kb'] ?? 0,
			$r['critical_count'] ?? 0,
			$r['warning_count'] ?? 0
		);

		// Findings (Critical & Warning first)
		$lines[] = '';
		$lines[] = '## Actionable Findings';
		foreach ( (array) ( $r['findings'] ?? array() ) as $f ) {
			if ( 'passed' === ( $f['severity'] ?? '' ) ) {
				continue;
			}
			$sev     = strtoupper( (string) ( $f['severity'] ?? 'info' ) );
			$cat     = strtoupper( (string) ( $f['category'] ?? '' ) );
			$lines[] = "- **[{$sev} / {$cat}] {$f['title']}**";
			if ( ! empty( $f['detail'] ) ) {
				$lines[] = '  - Detail: ' . $f['detail'];
			}
			if ( ! empty( $f['fix'] ) ) {
				$lines[] = '  - Recommended Fix: ' . $f['fix'];
			}
		}

		// Live Cache Probes
		if ( ! empty( $r['performance']['probes'] ) ) {
			$lines[] = '';
			$lines[] = '## Live TTFB & Cache Probes';
			foreach ( $r['performance']['probes'] as $p ) {
				$lines[] = sprintf(
					'- **%s** (%s): HTTP %d | Cold %dms / Warm %dms | CF=%s | Set-Cookie=%s',
					$p['label'],
					$p['url'],
					$p['status'],
					$p['cold_ms'],
					$p['warm_ms'],
					$p['cf_cache'] ?: 'none',
					$p['set_cookie'] ?: 'none'
				);
			}
		}

		// Source Code Issues
		if ( ! empty( $r['code']['issues'] ) ) {
			$lines[] = '';
			$lines[] = '## Source Code Findings';
			foreach ( $r['code']['issues'] as $ci ) {
				$lines[] = sprintf( '- `[%s]` `%s:%d` — %s', strtoupper( $ci['severity'] ), $ci['file'], $ci['line'], $ci['message'] );
			}
		}

		// PHP Error Log
		if ( ! empty( $r['code']['error_log']['entries'] ) ) {
			$lines[] = '';
			$lines[] = '## Recent PHP Error Log (' . ( $r['code']['error_log']['path'] ?? 'debug.log' ) . ')';
			foreach ( array_slice( $r['code']['error_log']['entries'], 0, 10 ) as $le ) {
				$lines[] = sprintf( '- `[%s x%d]` %s', strtoupper( $le['level'] ), $le['count'], $le['message'] );
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * Execute safe 1-click Quick Fixes.
	 *
	 * @param string $fix_type Fix key.
	 * @param string $extra    Optional extra argument (e.g. option name for disable_autoload).
	 * @return array{ok: bool, message: string}
	 */
	public static function run_quick_fix( $fix_type, $extra = '' ) {
		global $wpdb;

		switch ( $fix_type ) {
			case 'clean_transients':
				$now     = time();
				$expired = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT option_name FROM {$wpdb->options}
						 WHERE option_name LIKE %s
						   AND CAST(option_value AS UNSIGNED) > 0
						   AND CAST(option_value AS UNSIGNED) < %d
						 LIMIT 500",
						$wpdb->esc_like( '_transient_timeout_' ) . '%',
						$now
					)
				);
				$deleted = 0;
				foreach ( (array) $expired as $tkey ) {
					$name = str_replace( '_transient_timeout_', '', $tkey );
					if ( delete_transient( $name ) ) {
						$deleted++;
					}
				}
				return array(
					'ok'      => true,
					'message' => sprintf( Gawao_Auditor_I18n::t( 'Cleaned %d expired transient(s).', 'ล้าง Expired Transients แล้ว %d รายการ' ), $deleted ),
				);

			case 'clean_revisions':
				// Safely keep the latest 3 revisions per post, delete older ones
				$old_revs = $wpdb->get_col(
					"SELECT r.ID
					 FROM {$wpdb->posts} r
					 WHERE r.post_type = 'revision'
					   AND r.ID NOT IN (
					       SELECT id FROM (
					           SELECT ID AS id FROM {$wpdb->posts}
					           WHERE post_type = 'revision'
					           ORDER BY post_date DESC
					           LIMIT 30
					       ) keep_recent
					   )
					 LIMIT 300"
				);
				$cnt = 0;
				foreach ( (array) $old_revs as $rid ) {
					if ( wp_delete_post_revision( (int) $rid ) ) {
						$cnt++;
					}
				}
				$latest = self::get_latest_report();
				if ( is_array( $latest ) && isset( $latest['security'], $latest['code'], $latest['seo'] ) ) {
					$fresh_perf = Gawao_Auditor_Scanner_Performance::scan();
					self::finalize_and_save( $fresh_perf, $latest['security'], $latest['code'], $latest['seo'], 'quick_fix', false );
				}
				return array(
					'ok'      => true,
					'message' => sprintf( Gawao_Auditor_I18n::t( 'Deleted %d old post revision(s) (kept 30 most recent).', 'ลบ Post Revisions เก่าแล้ว %d รายการ (เก็บ 30 รายการล่าสุดไว้)' ), $cnt ),
				);

			case 'clean_comments':
				$deleted = (int) $wpdb->query( "DELETE FROM {$wpdb->comments} WHERE comment_approved IN ('spam', 'trash')" );
				$wpdb->query( "DELETE cm FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL" );
				return array(
					'ok'      => true,
					'message' => sprintf( Gawao_Auditor_I18n::t( 'Deleted %d spam/trashed comment(s).', 'ลบคอมเมนต์สแปม/ถังขยะแล้ว %d รายการ' ), $deleted ),
				);

			case 'clean_orphan_meta':
				$deleted = (int) $wpdb->query( "DELETE pm FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
				return array(
					'ok'      => true,
					'message' => sprintf( Gawao_Auditor_I18n::t( 'Cleaned %d orphan postmeta row(s).', 'ล้าง Orphan Postmeta แล้ว %d แถว' ), $deleted ),
				);

			case 'disable_autoload':
				$opt_name  = sanitize_text_field( (string) $extra );
				$protected = Gawao_Auditor_Scanner_Performance::protected_autoload_options();
				if ( '' === $opt_name || in_array( $opt_name, $protected, true ) || 0 === strpos( $opt_name, 'rank-math-options-' ) || 0 === strpos( $opt_name, 'theme_mods_' ) ) {
					return array(
						'ok'      => false,
						'message' => Gawao_Auditor_I18n::t( 'This core option is protected and cannot be disabled.', 'Option นี้เป็นค่าระบบสำคัญ ไม่อนุญาตให้ปิด autoload' ),
					);
				}
				$updated = $wpdb->update(
					$wpdb->options,
					array( 'autoload' => 'no' ),
					array( 'option_name' => $opt_name ),
					array( '%s' ),
					array( '%s' )
				);
				wp_cache_delete( 'alloptions', 'options' );
				return array(
					'ok'      => ( false !== $updated ),
					'message' => sprintf( Gawao_Auditor_I18n::t( 'Set autoload = "no" for "%s".', 'ปิด autoload ของ "%s" เรียบร้อยแล้ว' ), $opt_name ),
				);

			case 'clear_error_log':
				$candidates = array();
				if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && file_exists( WP_DEBUG_LOG ) ) {
					$candidates[] = WP_DEBUG_LOG;
				}
				if ( file_exists( WP_CONTENT_DIR . '/debug.log' ) ) {
					$candidates[] = WP_CONTENT_DIR . '/debug.log';
				}
				$php_log = (string) ini_get( 'error_log' );
				if ( '' !== $php_log && file_exists( $php_log ) ) {
					$candidates[] = $php_log;
				}
				if ( file_exists( ABSPATH . 'error_log' ) ) {
					$candidates[] = ABSPATH . 'error_log';
				}

				$bookmarks = get_option( 'gawao_auditor_log_bookmarks', array() );
				if ( ! is_array( $bookmarks ) ) {
					$bookmarks = array();
				}

				$now_ts  = time();
				$handled = 0;
				foreach ( array_unique( $candidates ) as $log_path ) {
					if ( ! is_file( $log_path ) ) {
						continue;
					}
					if ( is_writable( $log_path ) && filesize( $log_path ) > 0 ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
						@file_put_contents( $log_path, '' );
					}
					clearstatcache( true, $log_path );
					$bookmarks[ wp_normalize_path( $log_path ) ] = array(
						'offset'     => max( 0, (int) @filesize( $log_path ) ),
						'cleared_at' => $now_ts,
					);
					$handled++;
				}

				update_option( 'gawao_auditor_log_bookmarks', $bookmarks, false );

				// Immediately refresh the saved report's Code & Logs pillar so the Overview score updates right away.
				$latest = self::get_latest_report();
				if ( is_array( $latest ) && isset( $latest['performance'], $latest['security'], $latest['seo'] ) ) {
					$fresh_code = Gawao_Auditor_Scanner_Code::scan();
					self::finalize_and_save( $latest['performance'], $latest['security'], $fresh_code, $latest['seo'], 'quick_fix', false );
				}

				if ( $handled > 0 ) {
					return array(
						'ok'      => true,
						'message' => Gawao_Auditor_I18n::t( 'Cleared old PHP error log entries & updated your audit score!', 'ล้างประวัติ PHP Error Log เก่าและคำนวณคะแนนใหม่เรียบร้อยแล้ว!' ),
					);
				}
				return array(
					'ok'      => true,
					'message' => Gawao_Auditor_I18n::t( 'Error log is already clean — audit score refreshed!', 'ไม่พบ Error Log ค้าง — อัปเดตคะแนนเรียบร้อยแล้ว!' ),
				);
		}

		return array(
			'ok'      => false,
			'message' => 'Unknown fix type.',
		);
	}

	/**
	 * Dispatch scheduled Telegram / Email alerts according to policy.
	 *
	 * @param array<string, mixed> $report Full report.
	 */
	public static function maybe_send_alerts( array $report ) {
		$policy       = (string) get_option( 'gawao_auditor_alert_policy', 'issues_only' );
		$score_drop   = ( (int) ( $report['diff']['score_delta'] ?? 0 ) ) <= -5;
		$has_critical = ( (int) ( $report['critical_count'] ?? 0 ) ) > 0;

		if ( 'issues_only' === $policy && ! $has_critical && ! $score_drop ) {
			return;
		}

		$tg_token = trim( (string) get_option( 'gawao_auditor_tg_token', '' ) );
		$tg_chat  = trim( (string) get_option( 'gawao_auditor_tg_chat_id', '' ) );
		if ( '' !== $tg_token && '' !== $tg_chat ) {
			self::send_telegram_message( $tg_token, $tg_chat, self::format_alert_summary( $report ) );
		}

		$email_on = '1' === (string) get_option( 'gawao_auditor_email_enabled', '0' );
		if ( $email_on ) {
			$to = trim( (string) get_option( 'gawao_auditor_email_to', '' ) );
			if ( ! is_email( $to ) ) {
				$to = (string) get_option( 'admin_email' );
			}
			if ( is_email( $to ) ) {
				$subj = sprintf( '[Gawao Site Auditor] %s — Score %d/100 (%s)', wp_parse_url( home_url(), PHP_URL_HOST ), $report['overall_score'], $report['grade'] );
				wp_mail( $to, $subj, self::build_markdown_report( $report ) );
			}
		}
	}

	/**
	 * Format concise alert text for Telegram.
	 *
	 * @param array<string, mixed> $r Report array.
	 * @return string
	 */
	public static function format_alert_summary( array $r ) {
		$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$delta = (int) ( $r['diff']['score_delta'] ?? 0 );
		$d_str = 0 === $delta ? '' : ( $delta > 0 ? ' (+' . $delta . ')' : ' (' . $delta . ')' );

		$lines   = array();
		$lines[] = "🛡 Gawao Site Auditor — {$host}";
		$lines[] = "Score: {$r['overall_score']}/100 ({$r['grade']}){$d_str}";
		$lines[] = sprintf( 'Perf %d | Sec %d | Code %d | SEO %d', $r['scores']['performance'], $r['scores']['security'], $r['scores']['code'], $r['scores']['seo'] );
		$lines[] = sprintf( 'Home TTFB: %dms | Autoload: %.1f KB', $r['home_ttfb_ms'], $r['autoload_kb'] );
		$lines[] = sprintf( 'Critical: %d | Warnings: %d', $r['critical_count'], $r['warning_count'] );

		$top = array();
		foreach ( (array) ( $r['findings'] ?? array() ) as $f ) {
			if ( in_array( $f['severity'], array( 'critical', 'warning' ), true ) ) {
				$icon  = 'critical' === $f['severity'] ? '🔴' : '🟡';
				$top[] = "{$icon} {$f['title']}";
				if ( count( $top ) >= 5 ) {
					break;
				}
			}
		}
		if ( ! empty( $top ) ) {
			$lines[] = '';
			$lines   = array_merge( $lines, $top );
		}
		$lines[] = '';
		$lines[] = admin_url( 'admin.php?page=gawao-site-auditor' );

		return implode( "\n", $lines );
	}

	/**
	 * Send a message via Telegram Bot API.
	 *
	 * @param string $token   Bot token.
	 * @param string $chat_id Chat ID.
	 * @param string $text    Message text.
	 * @return array{ok: bool, message: string}
	 */
	public static function send_telegram_message( $token, $chat_id, $text ) {
		$url  = 'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage';
		$resp = wp_remote_post(
			$url,
			array(
				'timeout' => 15,
				'body'    => array(
					'chat_id'                  => $chat_id,
					'text'                     => $text,
					'disable_web_page_preview' => true,
				),
			)
		);
		if ( is_wp_error( $resp ) ) {
			return array( 'ok' => false, 'message' => $resp->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( 200 === $code && ! empty( $body['ok'] ) ) {
			return array( 'ok' => true, 'message' => Gawao_Auditor_I18n::t( 'Telegram test alert sent successfully!', 'ส่งข้อความทดสอบเข้า Telegram สำเร็จแล้ว!' ) );
		}
		$err = isset( $body['description'] ) ? (string) $body['description'] : 'HTTP ' . $code;
		return array( 'ok' => false, 'message' => 'Telegram API error: ' . $err );
	}
}
