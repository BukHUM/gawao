<?php
/**
 * Admin UI & AJAX handlers for Gawao Site Auditor.
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_Admin_UI {

	private static function t( $en, $th = '' ) {
		return Gawao_Auditor_I18n::t( $en, $th );
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		add_action( 'wp_ajax_gawao_auditor_scan_step', array( __CLASS__, 'ajax_scan_step' ) );
		add_action( 'wp_ajax_gawao_auditor_run_psi', array( __CLASS__, 'ajax_run_psi' ) );
		add_action( 'wp_ajax_gawao_auditor_quick_fix', array( __CLASS__, 'ajax_quick_fix' ) );
		add_action( 'wp_ajax_gawao_auditor_test_alert', array( __CLASS__, 'ajax_test_alert' ) );
	}

	public static function register_menu() {
		if ( class_exists( 'Gawao_Suite_Core' ) ) {
			return;
		}
		add_menu_page(
			self::t( 'Gawao Site Auditor', 'Gawao Site Auditor' ),
			self::t( 'Site Auditor', 'Site Auditor' ),
			'manage_options',
			'gawao-site-auditor',
			array( __CLASS__, 'render_page' ),
			'dashicons-shield-alt',
			7
		);
	}

	public static function enqueue_assets( $hook ) {
		$is_auditor_page = ( 'toplevel_page_gawao-site-auditor' === $hook )
			|| ( 'gawao_page_gawao-site-auditor' === $hook )
			|| ( isset( $_GET['page'] ) && 'gawao-site-auditor' === $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $is_auditor_page ) {
			return;
		}
		wp_enqueue_style(
			'gawao-auditor-fonts',
			'https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap',
			array(),
			null
		);
		wp_enqueue_style(
			'gawao-auditor-css',
			GAWAO_AUDITOR_URL . 'assets/auditor.css',
			array( 'gawao-auditor-fonts' ),
			filemtime( GAWAO_AUDITOR_DIR . 'assets/auditor.css' )
		);
		wp_enqueue_script(
			'gawao-auditor-js',
			GAWAO_AUDITOR_URL . 'assets/auditor.js',
			array( 'jquery' ),
			filemtime( GAWAO_AUDITOR_DIR . 'assets/auditor.js' ),
			true
		);
		wp_localize_script(
			'gawao-auditor-js',
			'gawaoAuditor',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gawao_auditor_nonce' ),
				'i18n'    => array(
					'step_perf'   => self::t( '1/5 Scanning Live TTFB, Cloudflare Cache, DB Autoload & PHP Runtime...', '1/5 กำลังตรวจความเร็ว TTFB, Cloudflare Cache, DB Autoload และ PHP...' ),
					'step_sec'    => self::t( '2/5 Checking Security Headers, Hardening & WordPress Core Integrity...', '2/5 กำลังตรวจ Security Headers, Hardening และความถูกต้องไฟล์ Core...' ),
					'step_code'   => self::t( '3/5 Analyzing Theme/Plugin Source Code & PHP Error Logs...', '3/5 กำลังสแกน Source Code ธีม/ปลั๊กอิน และ PHP Error Log...' ),
					'step_seo'    => self::t( '4/5 Auditing Technical SEO, Sitemap, Hreflang & Redirects...', '4/5 กำลังตรวจ Technical SEO, Sitemap, Hreflang และ Redirect...' ),
					'step_save'   => self::t( '5/5 Calculating Score, Trend Diff & Saving Report...', '5/5 กำลังคำนวณคะแนน เปรียบเทียบรอบก่อน และบันทึกรายงาน...' ),
					'scan_done'   => self::t( 'Full Site Audit Complete! Reloading...', 'สแกนครบทุกหมวดแล้ว! กำลังโหลดผลลัพธ์...' ),
					'psi_running' => self::t( 'Running Google PageSpeed (20–35s)...', 'กำลังทดสอบ Google PageSpeed (20–35 วินาที)...' ),
					'psi_done'    => self::t( 'PageSpeed Insights updated! Reloading...', 'อัปเดตผล PageSpeed เรียบร้อย! กำลังรีโหลด...' ),
					'copied'      => self::t( 'Copied Markdown!', 'คัดลอกรายงานแล้ว!' ),
					'err'         => self::t( 'Request failed. Please try again.', 'คำขอล้มเหลว กรุณาลองใหม่' ),
				),
			)
		);
	}

	private static function maybe_save_settings() {
		if ( empty( $_POST['gawao_auditor_save_settings'] ) ) {
			return null;
		}
		check_admin_referer( 'gawao_auditor_settings_save' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized', 403 );
		}

		$schedule = isset( $_POST['gawao_auditor_schedule'] ) ? sanitize_key( wp_unslash( $_POST['gawao_auditor_schedule'] ) ) : 'daily';
		if ( ! in_array( $schedule, array( 'off', 'twicedaily', 'daily', 'weekly' ), true ) ) {
			$schedule = 'daily';
		}
		update_option( 'gawao_auditor_schedule', $schedule, false );

		$policy = isset( $_POST['gawao_auditor_alert_policy'] ) ? sanitize_key( wp_unslash( $_POST['gawao_auditor_alert_policy'] ) ) : 'issues_only';
		if ( ! in_array( $policy, array( 'issues_only', 'always' ), true ) ) {
			$policy = 'issues_only';
		}
		update_option( 'gawao_auditor_alert_policy', $policy, false );

		if ( ! empty( $_POST['gawao_auditor_clear_tg'] ) ) {
			delete_option( 'gawao_auditor_tg_token' );
		} elseif ( ! empty( $_POST['gawao_auditor_tg_token'] ) ) {
			update_option( 'gawao_auditor_tg_token', sanitize_text_field( wp_unslash( $_POST['gawao_auditor_tg_token'] ) ), false );
		}
		update_option( 'gawao_auditor_tg_chat_id', sanitize_text_field( wp_unslash( $_POST['gawao_auditor_tg_chat_id'] ?? '' ) ), false );

		update_option( 'gawao_auditor_email_enabled', ! empty( $_POST['gawao_auditor_email_enabled'] ) ? '1' : '0', false );
		$email_to = sanitize_email( wp_unslash( $_POST['gawao_auditor_email_to'] ?? '' ) );
		update_option( 'gawao_auditor_email_to', $email_to, false );

		if ( ! empty( $_POST['gawao_auditor_clear_psi'] ) ) {
			delete_option( 'gawao_auditor_psi_api_key' );
		} elseif ( ! empty( $_POST['gawao_auditor_psi_api_key'] ) ) {
			update_option( 'gawao_auditor_psi_api_key', sanitize_text_field( wp_unslash( $_POST['gawao_auditor_psi_api_key'] ) ), false );
		}

		$plugins = isset( $_POST['gawao_auditor_code_plugins'] ) && is_array( $_POST['gawao_auditor_code_plugins'] )
			? array_values( array_filter( array_map( 'sanitize_file_name', wp_unslash( $_POST['gawao_auditor_code_plugins'] ) ) ) )
			: array();
		update_option( 'gawao_auditor_code_plugins', $plugins, false );

		if ( function_exists( 'gawao_auditor_reschedule_cron' ) ) {
			gawao_auditor_reschedule_cron();
		}

		return self::t( 'Settings saved & schedule updated.', 'บันทึกการตั้งค่าและอัปเดตตารางสแกนอัตโนมัติแล้ว' );
	}

	private static function score_tone( $score ) {
		if ( $score >= 85 ) return 'tone-green';
		if ( $score >= 65 ) return 'tone-amber';
		return 'tone-red';
	}

	private static function score_stroke( $score ) {
		if ( $score >= 85 ) return '#16a34a';
		if ( $score >= 65 ) return '#d97706';
		return '#dc2626';
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved_msg = self::maybe_save_settings();
		$tab       = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		$valid     = array( 'overview', 'performance', 'security', 'history', 'settings' );
		if ( ! in_array( $tab, $valid, true ) ) {
			$tab = 'overview';
		}

		$report = Gawao_Auditor_Runner::get_latest_report();
		$base   = admin_url( 'admin.php?page=gawao-site-auditor' );
		?>
		<div class="wrap gawao-sa-wrap">
			<div class="gawao-sa-header">
				<div>
					<h1>
						<span class="dashicons dashicons-shield-alt" style="color:#1a73e8;font-size:24px;width:24px;height:24px;"></span>
						<?php echo esc_html( self::t( 'Gawao Site Auditor', 'Gawao Site Auditor — ตรวจสอบสุขภาพเว็บครบวงจร' ) ); ?>
						<span class="gawao-sa-ver-pill">v<?php echo esc_html( GAWAO_AUDITOR_VERSION ); ?></span>
					</h1>
					<p class="gawao-sa-sub">
						<?php echo esc_html( self::t( 'Performance, Cloudflare Cache, DB Autoload, Security Hardening, Source Code Static Scan, Technical SEO & Auto-Alerts', 'สแกนความเร็ว, Cloudflare Cache, DB Autoload, ความปลอดภัย, Source Code, SEO และแจ้งเตือนอัตโนมัติ' ) ); ?>
					</p>
				</div>
				<div class="gawao-sa-actions">
					<button type="button" id="gawao-sa-run-scan" class="button button-primary">
						<span class="dashicons dashicons-search" style="font-size:16px;width:16px;height:16px;"></span>
						<?php echo esc_html( self::t( 'Run Full Audit Now', 'เริ่มสแกนเว็บทั้งหมดตอนนี้' ) ); ?>
					</button>
					<?php if ( $report ) : ?>
						<button type="button" id="gawao-sa-copy-md" class="button">
							<?php echo esc_html( self::t( 'Copy Markdown (for AI)', 'คัดลอกรายงาน (ส่งให้ AI)' ) ); ?>
						</button>
						<button type="button" id="gawao-sa-download-md" class="button">
							<?php echo esc_html( self::t( 'Download .md', 'ดาวน์โหลด .md' ) ); ?>
						</button>
						<textarea id="gawao-sa-md-source" style="display:none;"><?php echo esc_textarea( Gawao_Auditor_Runner::build_markdown_report( $report ) ); ?></textarea>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $saved_msg ) : ?>
				<div class="notice notice-success is-dismissible" style="margin:0 0 14px;"><p><?php echo esc_html( $saved_msg ); ?></p></div>
			<?php endif; ?>

			<div id="gawao-sa-toast" class="gawao-sa-toast" role="status" aria-live="polite"></div>
			<div id="gawao-sa-progress" class="gawao-sa-progress">
				<strong id="gawao-sa-progress-text"></strong>
				<div class="gawao-sa-progress-track"><div id="gawao-sa-progress-fill" class="gawao-sa-progress-fill"></div></div>
			</div>

			<nav class="gawao-sa-tabs" aria-label="Site Auditor tabs">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'overview', $base ) ); ?>" class="gawao-sa-tab <?php echo 'overview' === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( self::t( 'Overview', 'ภาพรวม' ) ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'performance', $base ) ); ?>" class="gawao-sa-tab <?php echo 'performance' === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( self::t( 'Performance & DB', 'ความเร็ว & ฐานข้อมูล' ) ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'security', $base ) ); ?>" class="gawao-sa-tab <?php echo 'security' === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( self::t( 'Security & Source Code', 'ความปลอดภัย & โค้ด' ) ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'history', $base ) ); ?>" class="gawao-sa-tab <?php echo 'history' === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( self::t( 'History & Trends', 'ประวัติการสแกน' ) ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base ) ); ?>" class="gawao-sa-tab <?php echo 'settings' === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( self::t( 'Settings & Alerts', 'ตั้งค่า & บอทแจ้งเตือน' ) ); ?></a>
			</nav>

			<?php
			if ( 'settings' === $tab ) {
				self::render_settings_tab();
			} elseif ( 'history' === $tab ) {
				self::render_history_tab();
			} elseif ( ! $report ) {
				?>
				<div class="gawao-sa-card" style="text-align:center;padding:48px 24px;">
					<h2 style="margin-bottom:8px !important;"><?php echo esc_html( self::t( 'No audit report yet', 'ยังไม่มีรายงานการสแกน' ) ); ?></h2>
					<p style="color:#64748b;margin:0 0 18px;"><?php echo esc_html( self::t( 'Click "Run Full Audit Now" above to scan your live server across Performance, Security, Source Code, and Technical SEO.', 'กดปุ่ม "เริ่มสแกนเว็บทั้งหมดตอนนี้" ด้านบน เพื่อเริ่มตรวจสอบความเร็ว ความปลอดภัย Source Code และ SEO บนเซิร์ฟเวอร์จริง' ) ); ?></p>
				</div>
				<?php
			} elseif ( 'performance' === $tab ) {
				self::render_performance_tab( $report );
			} elseif ( 'security' === $tab ) {
				self::render_security_code_tab( $report );
			} else {
				self::render_overview_tab( $report );
			}
			?>

			<div class="gawao-sa-footer">
				<span>Gawao Site Auditor v<?php echo esc_html( GAWAO_AUDITOR_VERSION ); ?></span>
				<span>·</span>
				<span><?php echo esc_html( self::t( 'Plugin by', 'Plugin by' ) ); ?> <a href="https://gawao.com" target="_blank" rel="noopener"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}

	private static function render_overview_tab( array $r ) {
		$overall = (int) ( $r['overall_score'] ?? 0 );
		$circ    = 2 * M_PI * 56;
		$offset  = $circ * ( 1 - ( $overall / 100 ) );
		$stroke  = self::score_stroke( $overall );
		$diff    = $r['diff'] ?? array();
		$scores  = $r['scores'] ?? array();

		$pillars = array(
			array( 'k' => 'performance', 'label' => self::t( 'Performance & Cache', 'ความเร็ว & แคช' ), 'meta' => sprintf( 'TTFB %dms · Autoload %.1f KB', $r['home_ttfb_ms'] ?? 0, $r['autoload_kb'] ?? 0 ) ),
			array( 'k' => 'security',    'label' => self::t( 'Security & Hardening', 'ความปลอดภัย' ), 'meta' => sprintf( self::t( 'Core integrity: %s', 'ความถูกต้อง Core: %s' ), strtoupper( (string) ( $r['security']['integrity']['status'] ?? 'N/A' ) ) ) ),
			array( 'k' => 'code',        'label' => self::t( 'Source Code & Logs', 'Source Code & Error Log' ), 'meta' => sprintf( self::t( '%d files scanned · %d findings', 'สแกน %d ไฟล์ · พบ %d จุด' ), (int) ( $r['code']['files_scanned'] ?? 0 ), count( $r['code']['issues'] ?? array() ) ) ),
			array( 'k' => 'seo',         'label' => self::t( 'Technical SEO & Cron', 'Technical SEO & Cron' ), 'meta' => sprintf( 'Sitemap: %s · Missed Cron: %d', ! empty( $r['seo']['checks']['sitemap_ok'] ) ? 'OK' : 'Check', (int) ( $r['seo']['checks']['missed_schedules'] ?? 0 ) ) ),
		);
		?>
		<div class="gawao-sa-hero">
			<div class="gawao-sa-gauge-card">
				<div class="gawao-sa-gauge">
					<svg viewBox="0 0 136 136">
						<circle cx="68" cy="68" r="56" fill="none" stroke="#e2e8f0" stroke-width="11" />
						<circle cx="68" cy="68" r="56" fill="none" stroke="<?php echo esc_attr( $stroke ); ?>" stroke-width="11" stroke-linecap="round"
							stroke-dasharray="<?php echo esc_attr( round( $circ, 2 ) ); ?>"
							stroke-dashoffset="<?php echo esc_attr( round( $offset, 2 ) ); ?>" />
					</svg>
					<div class="gawao-sa-gauge-center">
						<span class="gawao-sa-gauge-num"><?php echo esc_html( $overall ); ?></span>
						<span class="gawao-sa-gauge-grade"><?php echo esc_html( self::t( 'Grade', 'เกรด' ) . ' ' . ( $r['grade'] ?? '' ) ); ?></span>
					</div>
				</div>
				<div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:center;margin-bottom:6px;">
					<span class="gawao-sa-pill pill-critical"><?php echo esc_html( (int) $r['critical_count'] ); ?> <?php echo esc_html( self::t( 'Critical', 'วิกฤต' ) ); ?></span>
					<span class="gawao-sa-pill pill-warning"><?php echo esc_html( (int) $r['warning_count'] ); ?> <?php echo esc_html( self::t( 'Warnings', 'เตือน' ) ); ?></span>
				</div>
				<?php if ( ! empty( $diff['has_prev'] ) ) :
					$d = (int) $diff['score_delta'];
					$d_cls = $d > 0 ? 'pill-passed' : ( $d < 0 ? 'pill-critical' : 'pill-muted' );
					$d_txt = $d > 0 ? ( '+' . $d . ' vs prev' ) : ( $d < 0 ? ( $d . ' vs prev' ) : self::t( 'No change', 'เท่าเดิม' ) );
					?>
					<span class="gawao-sa-pill <?php echo esc_attr( $d_cls ); ?>"><?php echo esc_html( $d_txt ); ?></span>
				<?php endif; ?>
				<div style="font-size:11.5px;color:#64748b;margin-top:8px;">
					<?php echo esc_html( self::t( 'Last scan:', 'สแกนล่าสุด:' ) . ' ' . ( $r['scanned_at'] ?? '' ) ); ?>
				</div>
			</div>

			<div class="gawao-sa-pillars">
				<?php foreach ( $pillars as $p ) :
					$sc = (int) ( $scores[ $p['k'] ] ?? 0 );
					$tn = self::score_tone( $sc );
					?>
					<div class="gawao-sa-pillar">
						<div class="gawao-sa-pillar-top">
							<span class="gawao-sa-pillar-label"><?php echo esc_html( $p['label'] ); ?></span>
							<span class="gawao-sa-pillar-score"><?php echo esc_html( $sc ); ?><small style="font-size:13px;color:#94a3b8;">/100</small></span>
						</div>
						<div class="gawao-sa-bar"><span class="<?php echo esc_attr( $tn ); ?>" style="width:<?php echo esc_attr( $sc ); ?>%;"></span></div>
						<div style="font-size:12px;color:#64748b;"><?php echo esc_html( $p['meta'] ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Prioritized Findings -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Audit Findings & Recommended Improvements', 'ผลการตรวจและรายการที่ควรปรับปรุง' ) ); ?></h2>
			</div>
			<?php
			$findings = (array) ( $r['findings'] ?? array() );
			$order    = array( 'critical' => 0, 'warning' => 1, 'info' => 2, 'passed' => 3 );
			usort( $findings, function( $a, $b ) use ( $order ) {
				return ( $order[ $a['severity'] ?? 'info' ] ?? 9 ) <=> ( $order[ $b['severity'] ?? 'info' ] ?? 9 );
			} );
			?>
			<div class="gawao-sa-finding-list">
				<?php foreach ( $findings as $f ) :
					$sev = (string) ( $f['severity'] ?? 'info' );
					?>
					<div class="gawao-sa-finding sev-<?php echo esc_attr( $sev ); ?>">
						<div class="gawao-sa-finding-title">
							<span class="gawao-sa-pill pill-<?php echo esc_attr( $sev ); ?>"><?php echo esc_html( strtoupper( $sev ) ); ?></span>
							<span class="gawao-sa-pill pill-muted"><?php echo esc_html( strtoupper( (string) ( $f['category'] ?? '' ) ) ); ?></span>
							<span><?php echo esc_html( $f['title'] ?? '' ); ?></span>
						</div>
						<?php if ( ! empty( $f['detail'] ) ) : ?>
							<p class="gawao-sa-finding-detail"><?php echo esc_html( $f['detail'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $f['fix'] ) ) : ?>
							<p class="gawao-sa-finding-fix">&rarr; <?php echo esc_html( $f['fix'] ); ?></p>
						<?php endif; ?>
						<?php
						$f_title = (string) ( $f['title'] ?? '' );
						$f_cat   = (string) ( $f['category'] ?? '' );
						if ( 'code' === $f_cat && false !== stripos( $f_title, 'error log' ) ) :
							?>
							<div style="margin-top:8px;">
								<button type="button" class="button button-small gawao-sa-quick-fix" data-fix="clear_error_log">
									<?php echo esc_html( self::t( '✓ Clear / Dismiss Resolved Error Log', '✓ ล้างประวัติ Error Log เก่าที่แก้แล้ว' ) ); ?>
								</button>
							</div>
						<?php elseif ( 'performance' === $f_cat && false !== stripos( $f_title, 'post revisions' ) ) : ?>
							<div style="margin-top:8px;">
								<button type="button" class="button button-small gawao-sa-quick-fix" data-fix="clean_revisions">
									<?php echo esc_html( self::t( '✓ Clean Old Revisions', '✓ ลบ Revisions เก่าในคลิกเดียว' ) ); ?>
								</button>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private static function render_performance_tab( array $r ) {
		$perf = $r['performance'] ?? array();
		$db   = $perf['db'] ?? array();
		$psi  = get_option( 'gawao_auditor_last_psi', $perf['psi'] ?? null );
		?>
		<!-- Live TTFB & Cache Table -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Live TTFB & CDN Cache Probes', 'ผลการทดสอบความเร็ว TTFB & แคชหน้าเว็บจริง' ) ); ?></h2>
			</div>
			<table class="gawao-sa-table">
				<thead>
					<tr>
						<th><?php echo esc_html( self::t( 'Page', 'หน้าเว็บ' ) ); ?></th>
						<th>HTTP</th>
						<th>Cold TTFB</th>
						<th>Warm TTFB</th>
						<th>CDN / Cache</th>
						<th>Set-Cookie</th>
						<th>HTML Size</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( (array) ( $perf['probes'] ?? array() ) as $p ) :
						$cf = strtoupper( (string) ( $p['cf_cache'] ?? '' ) );
						$cf_cls = 'HIT' === $cf ? 'pill-passed' : ( 'BYPASS' === $cf ? 'pill-critical' : 'pill-warning' );
						?>
						<tr>
							<td><strong><?php echo esc_html( $p['label'] ); ?></strong><div style="font-size:11.5px;color:#64748b;"><?php echo esc_html( $p['url'] ); ?></div></td>
							<td><?php echo esc_html( $p['status'] ); ?></td>
							<td><?php echo esc_html( $p['cold_ms'] ); ?> ms</td>
							<td><strong><?php echo esc_html( $p['warm_ms'] ); ?> ms</strong></td>
							<td><span class="gawao-sa-pill <?php echo esc_attr( $cf_cls ); ?>"><?php echo esc_html( $cf ?: 'N/A' ); ?></span></td>
							<td><?php echo ! empty( $p['set_cookie'] ) ? '<span class="gawao-sa-pill pill-warning">' . esc_html( $p['set_cookie'] ) . '</span>' : '<span class="gawao-sa-pill pill-passed">None</span>'; ?></td>
							<td><?php echo esc_html( $p['size_kb'] ); ?> KB</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<!-- Google PageSpeed Insights -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Google PageSpeed Insights (Core Web Vitals)', 'Google PageSpeed Insights (คะแนนจริง Mobile & Desktop)' ) ); ?></h2>
				<button type="button" id="gawao-sa-run-psi" class="button button-primary">
					<?php echo esc_html( self::t( 'Run Live PageSpeed Check', 'ทดสอบ PageSpeed ตอนนี้' ) ); ?>
				</button>
			</div>
			<?php if ( is_array( $psi ) && ( ! empty( $psi['mobile'] ) || ! empty( $psi['desktop'] ) ) ) : ?>
				<p style="font-size:12px;color:#64748b;margin:0 0 12px;"><?php echo esc_html( self::t( 'Last tested:', 'ทดสอบล่าสุด:' ) . ' ' . ( $psi['fetched_at'] ?? '' ) . ' · ' . ( $psi['url'] ?? '' ) ); ?></p>
				<div class="gawao-sa-psi-grid">
					<?php foreach ( array( 'mobile' => 'Mobile', 'desktop' => 'Desktop' ) as $k => $lbl ) :
						if ( empty( $psi[ $k ] ) ) continue;
						$pm = $psi[ $k ];
						?>
						<div class="gawao-sa-psi-box">
							<div style="display:flex;justify-content:space-between;align-items:center;">
								<strong style="font-size:15px;"><?php echo esc_html( $lbl ); ?></strong>
								<span class="gawao-sa-pill <?php echo $pm['score'] >= 90 ? 'pill-passed' : ( $pm['score'] >= 50 ? 'pill-warning' : 'pill-critical' ); ?>" style="font-size:14px;"><?php echo esc_html( $pm['score'] ); ?>/100</span>
							</div>
							<div class="gawao-sa-psi-metrics">
								<div class="gawao-sa-psi-m"><span>LCP</span><strong><?php echo esc_html( $pm['lcp'] ); ?></strong></div>
								<div class="gawao-sa-psi-m"><span>FCP</span><strong><?php echo esc_html( $pm['fcp'] ); ?></strong></div>
								<div class="gawao-sa-psi-m"><span>CLS</span><strong><?php echo esc_html( $pm['cls'] ); ?></strong></div>
								<div class="gawao-sa-psi-m"><span>TBT</span><strong><?php echo esc_html( $pm['tbt'] ); ?></strong></div>
								<div class="gawao-sa-psi-m"><span>TTFB</span><strong><?php echo esc_html( $pm['ttfb'] ); ?></strong></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p style="color:#64748b;margin:0;"><?php echo esc_html( self::t( 'Click "Run Live PageSpeed Check" to fetch real Mobile & Desktop Core Web Vitals directly from Google.', 'กดปุ่ม "ทดสอบ PageSpeed ตอนนี้" เพื่อดึงคะแนน LCP, FCP, CLS จาก Google โดยตรง' ) ); ?></p>
			<?php endif; ?>
		</div>

		<!-- Safe 1-Click DB Cleanup -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Safe 1-Click Database Cleanup', 'ล้างขยะฐานข้อมูลอย่างปลอดภัย (1 คลิก)' ) ); ?></h2>
				<span class="gawao-sa-pill pill-info"><?php echo esc_html( sprintf( 'DB Size: %.2f MB', (float) ( $db['db_size_mb'] ?? 0 ) ) ); ?></span>
			</div>
			<div class="gawao-sa-cleanup-grid">
				<div class="gawao-sa-cleanup-box">
					<span style="font-size:12px;color:#64748b;font-weight:600;"><?php echo esc_html( self::t( 'Expired Transients', 'Expired Transients' ) ); ?></span>
					<span class="gawao-sa-cleanup-val"><?php echo esc_html( number_format_i18n( (int) ( $db['expired_transients'] ?? 0 ) ) ); ?></span>
					<button type="button" class="button gawao-sa-quick-fix" data-fix="clean_transients" <?php disabled( empty( $db['expired_transients'] ) ); ?>><?php echo esc_html( self::t( 'Clean Now', 'ล้างเลย' ) ); ?></button>
				</div>
				<div class="gawao-sa-cleanup-box">
					<span style="font-size:12px;color:#64748b;font-weight:600;"><?php echo esc_html( self::t( 'Post Revisions', 'Post Revisions' ) ); ?></span>
					<span class="gawao-sa-cleanup-val"><?php echo esc_html( number_format_i18n( (int) ( $db['revisions'] ?? 0 ) ) ); ?></span>
					<button type="button" class="button gawao-sa-quick-fix" data-fix="clean_revisions" data-confirm="<?php echo esc_attr( self::t( 'Delete older post revisions (keeps 30 most recent)?', 'ลบ Revisions เก่า (เก็บ 30 รายการล่าสุดไว้)?' ) ); ?>" <?php disabled( ( (int) ( $db['revisions'] ?? 0 ) ) <= 30 ); ?>><?php echo esc_html( self::t( 'Prune Old', 'ล้างของเก่า' ) ); ?></button>
				</div>
				<div class="gawao-sa-cleanup-box">
					<span style="font-size:12px;color:#64748b;font-weight:600;"><?php echo esc_html( self::t( 'Spam / Trash Comments', 'คอมเมนต์สแปม/ถังขยะ' ) ); ?></span>
					<span class="gawao-sa-cleanup-val"><?php echo esc_html( number_format_i18n( (int) ( $db['spam_comments'] ?? 0 ) ) ); ?></span>
					<button type="button" class="button gawao-sa-quick-fix" data-fix="clean_comments" <?php disabled( empty( $db['spam_comments'] ) ); ?>><?php echo esc_html( self::t( 'Clean Now', 'ล้างเลย' ) ); ?></button>
				</div>
				<div class="gawao-sa-cleanup-box">
					<span style="font-size:12px;color:#64748b;font-weight:600;"><?php echo esc_html( self::t( 'Orphan Postmeta', 'Orphan Postmeta' ) ); ?></span>
					<span class="gawao-sa-cleanup-val"><?php echo esc_html( number_format_i18n( (int) ( $db['orphan_postmeta'] ?? 0 ) ) ); ?></span>
					<button type="button" class="button gawao-sa-quick-fix" data-fix="clean_orphan_meta" <?php disabled( empty( $db['orphan_postmeta'] ) ); ?>><?php echo esc_html( self::t( 'Clean Now', 'ล้างเลย' ) ); ?></button>
				</div>
			</div>
		</div>

		<!-- Top 20 Autoload Table -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Top 20 wp_options Autoload Entries', '20 อันดับ Database Autoload ที่ใหญ่ที่สุด' ) ); ?></h2>
				<span class="gawao-sa-pill <?php echo ( (float) ( $db['autoload_kb'] ?? 0 ) ) >= 800 ? 'pill-critical' : 'pill-passed'; ?>">
					Total: <?php echo esc_html( number_format( (float) ( $db['autoload_kb'] ?? 0 ), 1 ) ); ?> KB
				</span>
			</div>
			<table class="gawao-sa-table">
				<thead>
					<tr>
						<th>Option Name</th>
						<th>Size (KB)</th>
						<th>Autoload</th>
						<th>Status</th>
						<th style="text-align:right;">Action</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( (array) ( $db['top_autoload'] ?? array() ) as $opt ) : ?>
						<tr>
							<td><code><?php echo esc_html( $opt['name'] ); ?></code></td>
							<td><strong><?php echo esc_html( number_format( (float) $opt['size_kb'], 1 ) ); ?> KB</strong></td>
							<td><?php echo esc_html( $opt['autoload'] ); ?></td>
							<td>
								<?php if ( ! empty( $opt['protected'] ) ) : ?>
									<span class="gawao-sa-pill pill-info"><?php echo esc_html( self::t( 'Core / Protected', 'ค่าระบบสำคัญ' ) ); ?></span>
								<?php elseif ( ! empty( $opt['orphan'] ) ) : ?>
									<span class="gawao-sa-pill pill-critical"><?php echo esc_html( self::t( 'Likely Orphan Plugin', 'คาดว่าค้างจากปลั๊กอินเก่า' ) ); ?></span>
								<?php else : ?>
									<span class="gawao-sa-pill pill-muted"><?php echo esc_html( self::t( 'Plugin / Custom', 'ปลั๊กอิน / ทั่วไป' ) ); ?></span>
								<?php endif; ?>
							</td>
							<td style="text-align:right;">
								<?php if ( empty( $opt['protected'] ) ) : ?>
									<button type="button" class="button button-small gawao-sa-quick-fix" data-fix="disable_autoload" data-extra="<?php echo esc_attr( $opt['name'] ); ?>" data-confirm="<?php echo esc_attr( sprintf( self::t( 'Set autoload = "no" for "%s"? (Safe: data is kept, only stops loading on every page.)', 'ตั้ง autoload = "no" ให้ "%s" ใช่ไหม? (ปลอดภัย ข้อมูลไม่ถูกลบ แค่หยุดโหลดทุกหน้า)' ), $opt['name'] ) ); ?>">
										<?php echo esc_html( self::t( 'Disable Autoload', 'ปิด Autoload' ) ); ?>
									</button>
								<?php else : ?>
									<span style="color:#94a3b8;font-size:12px;">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private static function render_security_code_tab( array $r ) {
		$sec  = $r['security'] ?? array();
		$code = $r['code'] ?? array();
		$log  = $code['error_log'] ?? array();
		?>
		<div class="gawao-sa-grid-2">
			<!-- Security Headers -->
			<div class="gawao-sa-card">
				<div class="gawao-sa-card-head">
					<h2><?php echo esc_html( self::t( 'HTTP Security Headers', 'HTTP Security Headers' ) ); ?></h2>
				</div>
				<table class="gawao-sa-table">
					<tbody>
						<?php foreach ( (array) ( $sec['headers'] ?? array() ) as $h ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $h['label'] ); ?></strong><?php if ( ! empty( $h['value'] ) ) : ?><div style="font-size:11.5px;color:#64748b;word-break:break-all;"><?php echo esc_html( $h['value'] ); ?></div><?php endif; ?></td>
								<td style="text-align:right;"><span class="gawao-sa-pill <?php echo $h['present'] ? 'pill-passed' : 'pill-warning'; ?>"><?php echo $h['present'] ? 'OK' : 'Missing'; ?></span></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<!-- Hardening & Core Checksums -->
			<div class="gawao-sa-card">
				<div class="gawao-sa-card-head">
					<h2><?php echo esc_html( self::t( 'Hardening, Hygiene & Core Integrity', 'ความปลอดภัย & ความถูกต้องไฟล์ระบบ' ) ); ?></h2>
				</div>
				<table class="gawao-sa-table">
					<tbody>
						<?php foreach ( (array) ( $sec['exposures'] ?? array() ) as $ex ) : ?>
							<tr>
								<td><?php echo esc_html( basename( $ex['url'] ) ); ?> <small style="color:#64748b;">(HTTP <?php echo esc_html( $ex['status'] ); ?>)</small></td>
								<td style="text-align:right;"><span class="gawao-sa-pill <?php echo $ex['exposed'] ? 'pill-critical' : 'pill-passed'; ?>"><?php echo $ex['exposed'] ? 'Exposed' : 'Blocked'; ?></span></td>
							</tr>
						<?php endforeach; ?>
						<tr>
							<td><?php echo esc_html( self::t( 'WordPress Core MD5 Checksums', 'ตรวจความถูกต้อง WordPress Core' ) ); ?></td>
							<td style="text-align:right;">
								<?php
								$ist = $sec['integrity']['status'] ?? 'skipped';
								$icls = 'ok' === $ist ? 'pill-passed' : ( 'modified' === $ist ? 'pill-critical' : 'pill-muted' );
								?>
								<span class="gawao-sa-pill <?php echo esc_attr( $icls ); ?>"><?php echo esc_html( strtoupper( $ist ) . ' (' . (int) ( $sec['integrity']['checked'] ?? 0 ) . ' files)' ); ?></span>
							</td>
						</tr>
						<tr>
							<td><?php echo esc_html( self::t( 'Inactive Plugins', 'ปลั๊กอินที่ปิดค้างไว้' ) ); ?></td>
							<td style="text-align:right;"><strong><?php echo esc_html( (int) ( $sec['hygiene']['inactive_plugins'] ?? 0 ) ); ?></strong></td>
						</tr>
						<tr>
							<td><?php echo esc_html( self::t( 'Pending Updates', 'อัปเดตที่ค้างอยู่' ) ); ?></td>
							<td style="text-align:right;"><strong><?php echo esc_html( (int) ( $sec['hygiene']['pending_updates'] ?? 0 ) ); ?></strong></td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Source Code Static Findings -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Source Code Static Analysis', 'ผลสแกน Source Code (ธีม & ปลั๊กอินที่เลือก)' ) ); ?></h2>
				<span class="gawao-sa-pill pill-info"><?php echo esc_html( sprintf( '%d files · %s', (int) ( $code['files_scanned'] ?? 0 ), implode( ', ', (array) ( $code['targets'] ?? array() ) ) ) ); ?></span>
			</div>
			<?php if ( empty( $code['issues'] ) ) : ?>
				<p style="color:#16a34a;font-weight:600;margin:0;"><?php echo esc_html( self::t( 'No security red flags or severe code smells found!', 'ไม่พบจุดเสี่ยงหรือปัญหาโค้ดที่รุนแรง!' ) ); ?></p>
			<?php else : ?>
				<table class="gawao-sa-table">
					<thead>
						<tr>
							<th style="width:90px;">Severity</th>
							<th style="width:145px;">Rule</th>
							<th>File &amp; Line</th>
							<th>Finding</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $code['issues'] as $ci ) : ?>
							<tr>
								<td><span class="gawao-sa-pill pill-<?php echo esc_attr( $ci['severity'] ); ?>"><?php echo esc_html( strtoupper( $ci['severity'] ) ); ?></span></td>
								<td><code><?php echo esc_html( $ci['rule'] ); ?></code></td>
								<td><code><?php echo esc_html( $ci['file'] . ':' . $ci['line'] ); ?></code></td>
								<td><?php echo esc_html( $ci['message'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<!-- PHP Error Log Watcher -->
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'PHP Error Log Watcher', 'ตรวจสอบ PHP Error Log ล่าสุด' ) ); ?></h2>
				<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
					<?php if ( ! empty( $log['found'] ) ) : ?>
						<span class="gawao-sa-pill pill-muted"><?php echo esc_html( $log['path'] . ' (' . $log['size_kb'] . ' KB)' ); ?></span>
						<button type="button" class="button gawao-sa-quick-fix" data-fix="clear_error_log" data-confirm="<?php echo esc_attr( self::t( 'Clear all entries in this PHP error log file?', 'ต้องการล้างข้อมูลเก่าทั้งหมดในไฟล์ PHP Error Log นี้ใช่หรือไม่?' ) ); ?>">
							<?php echo esc_html( self::t( 'Clear Error Log', 'ล้าง Error Log' ) ); ?>
						</button>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( empty( $log['entries'] ) ) : ?>
				<p style="color:#64748b;margin:0;"><?php echo esc_html( self::t( 'No recent PHP Fatal/Warning entries detected in debug.log / PHP error_log.', 'ไม่พบ PHP Fatal/Warning ล่าสุดใน Error Log' ) ); ?></p>
			<?php else : ?>
				<table class="gawao-sa-table">
					<thead>
						<tr>
							<th style="width:100px;">Level</th>
							<th style="width:70px;">Count</th>
							<th>Message</th>
							<th style="width:160px;">Last Seen</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $log['entries'] as $le ) : ?>
							<tr>
								<td><span class="gawao-sa-pill <?php echo 'fatal' === $le['level'] ? 'pill-critical' : 'pill-warning'; ?>"><?php echo esc_html( strtoupper( $le['level'] ) ); ?></span></td>
								<td><strong>&times;<?php echo esc_html( (int) $le['count'] ); ?></strong></td>
								<td style="font-family:ui-monospace,monospace;font-size:12px;word-break:break-all;"><?php echo esc_html( $le['message'] ); ?></td>
								<td style="font-size:12px;color:#64748b;"><?php echo esc_html( $le['last_seen'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_history_tab() {
		$rows = Gawao_Auditor_Runner::get_history( 25 );
		?>
		<div class="gawao-sa-card">
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Audit History & Score Trends', 'ประวัติการสแกนย้อนหลัง' ) ); ?></h2>
			</div>
			<?php if ( empty( $rows ) ) : ?>
				<p style="color:#64748b;margin:0;"><?php echo esc_html( self::t( 'No history recorded yet.', 'ยังไม่มีประวัติการสแกน' ) ); ?></p>
			<?php else : ?>
				<table class="gawao-sa-table">
					<thead>
						<tr>
							<th>Date</th>
							<th>Trigger</th>
							<th>Overall</th>
							<th>Perf</th>
							<th>Sec</th>
							<th>Code</th>
							<th>SEO</th>
							<th>Critical / Warn</th>
							<th>Autoload</th>
							<th>Home TTFB</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) :
							$ov = (int) $row->overall_score;
							?>
							<tr>
								<td><?php echo esc_html( $row->scanned_at ); ?></td>
								<td><span class="gawao-sa-pill pill-muted"><?php echo esc_html( $row->trigger_source ); ?></span></td>
								<td><span class="gawao-sa-pill <?php echo $ov >= 85 ? 'pill-passed' : ( $ov >= 65 ? 'pill-warning' : 'pill-critical' ); ?>"><?php echo esc_html( $ov . '/100' ); ?></span></td>
								<td><?php echo esc_html( (int) $row->perf_score ); ?></td>
								<td><?php echo esc_html( (int) $row->sec_score ); ?></td>
								<td><?php echo esc_html( (int) $row->code_score ); ?></td>
								<td><?php echo esc_html( (int) $row->seo_score ); ?></td>
								<td><?php echo esc_html( (int) $row->critical_count . ' / ' . (int) $row->warning_count ); ?></td>
								<td><?php echo esc_html( number_format( (float) $row->autoload_kb, 1 ) ); ?> KB</td>
								<td><?php echo esc_html( (int) $row->home_ttfb_ms ); ?> ms</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_settings_tab() {
		$schedule    = (string) get_option( 'gawao_auditor_schedule', 'daily' );
		$policy      = (string) get_option( 'gawao_auditor_alert_policy', 'issues_only' );
		$tg_set      = '' !== trim( (string) get_option( 'gawao_auditor_tg_token', '' ) );
		$tg_chat     = (string) get_option( 'gawao_auditor_tg_chat_id', '' );
		$email_on    = '1' === (string) get_option( 'gawao_auditor_email_enabled', '0' );
		$email_to    = (string) get_option( 'gawao_auditor_email_to', get_option( 'admin_email' ) );
		$psi_set     = '' !== trim( (string) get_option( 'gawao_auditor_psi_api_key', '' ) );
		$next_run    = wp_next_scheduled( 'gawao_auditor_scheduled_scan' );
		$saved_plugs = get_option( 'gawao_auditor_code_plugins', null );

		// Discover installed plugin directories for Source Code scanner
		$plugin_dirs = array();
		if ( is_dir( WP_PLUGIN_DIR ) ) {
			foreach ( (array) scandir( WP_PLUGIN_DIR ) as $entry ) {
				if ( '.' !== $entry[0] && 'gawao-site-auditor' !== $entry && is_dir( WP_PLUGIN_DIR . '/' . $entry ) ) {
					$plugin_dirs[] = $entry;
				}
			}
		}
		if ( null === $saved_plugs || ! is_array( $saved_plugs ) ) {
			$saved_plugs = array_values( array_filter( $plugin_dirs, function( $d ) { return 0 === strpos( $d, 'gawao-' ); } ) );
		}
		?>
		<form method="post" class="gawao-sa-card">
			<?php wp_nonce_field( 'gawao_auditor_settings_save' ); ?>
			<div class="gawao-sa-card-head">
				<h2><?php echo esc_html( self::t( 'Automated Scan Schedule & Bot Alerts (Phase 2)', 'ตั้งเวลาสแกนอัตโนมัติ & บอทแจ้งเตือน' ) ); ?></h2>
				<?php if ( $next_run ) : ?>
					<span class="gawao-sa-pill pill-passed"><?php echo esc_html( self::t( 'Next scheduled scan:', 'รอบสแกนถัดไป:' ) . ' ' . wp_date( 'Y-m-d H:i', $next_run ) ); ?></span>
				<?php endif; ?>
			</div>

			<div class="gawao-sa-field">
				<label for="gawao_auditor_schedule"><?php echo esc_html( self::t( 'Auto-Scan Frequency', 'ความถี่ในการสแกนอัตโนมัติ' ) ); ?></label>
				<select id="gawao_auditor_schedule" name="gawao_auditor_schedule">
					<option value="off" <?php selected( $schedule, 'off' ); ?>><?php echo esc_html( self::t( 'Off (Manual only)', 'ปิด (กดสแกนเองเท่านั้น)' ) ); ?></option>
					<option value="twicedaily" <?php selected( $schedule, 'twicedaily' ); ?>><?php echo esc_html( self::t( 'Twice Daily (every 12 hours)', 'วันละ 2 ครั้ง (ทุก 12 ชม.)' ) ); ?></option>
					<option value="daily" <?php selected( $schedule, 'daily' ); ?>><?php echo esc_html( self::t( 'Daily (Recommended)', 'วันละ 1 ครั้ง (แนะนำ)' ) ); ?></option>
					<option value="weekly" <?php selected( $schedule, 'weekly' ); ?>><?php echo esc_html( self::t( 'Weekly', 'สัปดาห์ละ 1 ครั้ง' ) ); ?></option>
				</select>
			</div>

			<div class="gawao-sa-field">
				<label for="gawao_auditor_alert_policy"><?php echo esc_html( self::t( 'When to Send Alerts', 'เงื่อนไขการส่งแจ้งเตือน' ) ); ?></label>
				<select id="gawao_auditor_alert_policy" name="gawao_auditor_alert_policy">
					<option value="issues_only" <?php selected( $policy, 'issues_only' ); ?>><?php echo esc_html( self::t( 'Smart: Only when Critical issues found or Score drops >= 5 pts', 'อัจฉริยะ: แจ้งเฉพาะเมื่อพบ Critical หรือคะแนนตก >= 5 คะแนน' ) ); ?></option>
					<option value="always" <?php selected( $policy, 'always' ); ?>><?php echo esc_html( self::t( 'Always send summary after every scheduled scan', 'ส่งสรุปทุกครั้งที่สแกนตามเวลา' ) ); ?></option>
				</select>
			</div>

			<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;" />

			<h3 style="margin:0 0 12px;"><?php echo esc_html( self::t( 'Telegram Bot Alert', 'แจ้งเตือนผ่าน Telegram Bot' ) ); ?></h3>
			<div class="gawao-sa-field">
				<label for="gawao_auditor_tg_token">Telegram Bot Token <?php if ( $tg_set ) echo '<span class="gawao-sa-pill pill-passed">Configured</span>'; ?></label>
				<input type="password" id="gawao_auditor_tg_token" name="gawao_auditor_tg_token" value="" placeholder="<?php echo esc_attr( $tg_set ? '•••••••••••••••• (leave blank to keep)' : '123456:ABC-DEF...' ); ?>" autocomplete="off" />
				<?php if ( $tg_set ) : ?>
					<label style="font-weight:500;margin-top:6px;"><input type="checkbox" name="gawao_auditor_clear_tg" value="1" /> <?php echo esc_html( self::t( 'Clear saved token', 'ล้าง Token ที่บันทึกไว้' ) ); ?></label>
				<?php endif; ?>
				<p class="gawao-sa-help"><?php echo esc_html( self::t( 'Create a bot via @BotFather on Telegram to get your Bot Token.', 'สร้างบอทผ่าน @BotFather บน Telegram เพื่อรับ Bot Token' ) ); ?></p>
			</div>
			<div class="gawao-sa-field">
				<label for="gawao_auditor_tg_chat_id">Telegram Chat ID</label>
				<input type="text" id="gawao_auditor_tg_chat_id" name="gawao_auditor_tg_chat_id" value="<?php echo esc_attr( $tg_chat ); ?>" placeholder="e.g. 123456789 or -100..." />
				<div style="margin-top:8px;display:flex;align-items:center;gap:10px;">
					<button type="button" id="gawao-sa-test-tg" class="button"><?php echo esc_html( self::t( 'Send Test Telegram Alert', 'ส่งข้อความทดสอบเข้า Telegram' ) ); ?></button>
					<span id="gawao-sa-test-tg-out" style="font-size:12.5px;font-weight:600;"></span>
				</div>
			</div>

			<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;" />

			<h3 style="margin:0 0 12px;"><?php echo esc_html( self::t( 'Email Alert', 'แจ้งเตือนทางอีเมล' ) ); ?></h3>
			<div class="gawao-sa-field">
				<label style="font-weight:600;"><input type="checkbox" name="gawao_auditor_email_enabled" value="1" <?php checked( $email_on ); ?> /> <?php echo esc_html( self::t( 'Enable Email Audit Alerts', 'เปิดส่งรายงานแจ้งเตือนทางอีเมล' ) ); ?></label>
			</div>
			<div class="gawao-sa-field">
				<label for="gawao_auditor_email_to"><?php echo esc_html( self::t( 'Recipient Email', 'อีเมลผู้รับ' ) ); ?></label>
				<input type="email" id="gawao_auditor_email_to" name="gawao_auditor_email_to" value="<?php echo esc_attr( $email_to ); ?>" />
				<div style="margin-top:8px;display:flex;align-items:center;gap:10px;">
					<button type="button" id="gawao-sa-test-email" class="button"><?php echo esc_html( self::t( 'Send Test Email', 'ส่งอีเมลทดสอบ' ) ); ?></button>
					<span id="gawao-sa-test-email-out" style="font-size:12.5px;font-weight:600;"></span>
				</div>
			</div>

			<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;" />

			<h3 style="margin:0 0 12px;"><?php echo esc_html( self::t( 'Google PageSpeed Insights API & Source Code Targets', 'Google PageSpeed API & ขอบเขตสแกน Source Code' ) ); ?></h3>
			<div class="gawao-sa-field">
				<label for="gawao_auditor_psi_api_key">Google PageSpeed API Key (Optional) <?php if ( $psi_set ) echo '<span class="gawao-sa-pill pill-passed">Configured</span>'; ?></label>
				<input type="password" id="gawao_auditor_psi_api_key" name="gawao_auditor_psi_api_key" value="" placeholder="<?php echo esc_attr( $psi_set ? '•••••••••••••••• (leave blank to keep)' : 'Optional — works free without key for occasional checks' ); ?>" autocomplete="off" />
				<?php if ( $psi_set ) : ?>
					<label style="font-weight:500;margin-top:6px;"><input type="checkbox" name="gawao_auditor_clear_psi" value="1" /> <?php echo esc_html( self::t( 'Clear saved API key', 'ล้าง API Key' ) ); ?></label>
				<?php endif; ?>
			</div>

			<div class="gawao-sa-field">
				<label><?php echo esc_html( self::t( 'Custom Plugins to Include in Source Code Scan (Active Theme is always scanned)', 'เลือกปลั๊กอินที่ต้องการสแกน Source Code เพิ่มเติม (สแกนธีมที่ใช้อยู่เสมอ)' ) ); ?></label>
				<div style="display:flex;flex-wrap:wrap;gap:10px 18px;max-width:720px;margin-top:6px;">
					<?php foreach ( $plugin_dirs as $pd ) : ?>
						<label style="font-weight:500;display:inline-flex;align-items:center;gap:6px;margin:0;">
							<input type="checkbox" name="gawao_auditor_code_plugins[]" value="<?php echo esc_attr( $pd ); ?>" <?php checked( in_array( $pd, $saved_plugs, true ) ); ?> />
							<code><?php echo esc_html( $pd ); ?></code>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<p style="margin-top:20px;">
				<button type="submit" name="gawao_auditor_save_settings" value="1" class="button button-primary button-large">
					<?php echo esc_html( self::t( 'Save Settings', 'บันทึกการตั้งค่า' ) ); ?>
				</button>
			</p>
		</form>
		<?php
	}

	/**
	 * Step-by-step AJAX scan handler (stores intermediate results in short transient).
	 */
	public static function ajax_scan_step() {
		check_ajax_referer( 'gawao_auditor_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}

		$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		$key  = 'gawao_auditor_wip_' . get_current_user_id();
		$wip  = get_transient( $key );
		if ( ! is_array( $wip ) ) {
			$wip = array();
		}

		switch ( $step ) {
			case 'performance':
				$wip = array( 'performance' => Gawao_Auditor_Scanner_Performance::scan() );
				set_transient( $key, $wip, 10 * MINUTE_IN_SECONDS );
				wp_send_json_success( array( 'score' => $wip['performance']['score'] ) );
				break;

			case 'security':
				$wip['security'] = Gawao_Auditor_Scanner_Security::scan();
				set_transient( $key, $wip, 10 * MINUTE_IN_SECONDS );
				wp_send_json_success( array( 'score' => $wip['security']['score'] ) );
				break;

			case 'code':
				$wip['code'] = Gawao_Auditor_Scanner_Code::scan();
				set_transient( $key, $wip, 10 * MINUTE_IN_SECONDS );
				wp_send_json_success( array( 'score' => $wip['code']['score'] ) );
				break;

			case 'seo':
				$wip['seo'] = Gawao_Auditor_Scanner_SEO::scan();
				set_transient( $key, $wip, 10 * MINUTE_IN_SECONDS );
				wp_send_json_success( array( 'score' => $wip['seo']['score'] ) );
				break;

			case 'finalize':
				$perf   = $wip['performance'] ?? Gawao_Auditor_Scanner_Performance::scan();
				$sec    = $wip['security'] ?? Gawao_Auditor_Scanner_Security::scan();
				$code   = $wip['code'] ?? Gawao_Auditor_Scanner_Code::scan();
				$seo    = $wip['seo'] ?? Gawao_Auditor_Scanner_SEO::scan();
				$report = Gawao_Auditor_Runner::finalize_and_save( $perf, $sec, $code, $seo, 'manual', false );
				delete_transient( $key );
				wp_send_json_success( array( 'overall_score' => $report['overall_score'] ) );
				break;
		}

		wp_send_json_error( array( 'message' => 'Unknown scan step.' ) );
	}

	public static function ajax_run_psi() {
		check_ajax_referer( 'gawao_auditor_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		$res = Gawao_Auditor_Scanner_Performance::fetch_pagespeed_insights();
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_send_json_success( $res );
	}

	public static function ajax_quick_fix() {
		check_ajax_referer( 'gawao_auditor_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		$fix   = isset( $_POST['fix'] ) ? sanitize_key( wp_unslash( $_POST['fix'] ) ) : '';
		$extra = isset( $_POST['extra'] ) ? sanitize_text_field( wp_unslash( $_POST['extra'] ) ) : '';
		$res   = Gawao_Auditor_Runner::run_quick_fix( $fix, $extra );
		if ( $res['ok'] ) {
			wp_send_json_success( $res );
		}
		wp_send_json_error( $res );
	}

	public static function ajax_test_alert() {
		check_ajax_referer( 'gawao_auditor_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		$channel = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';

		if ( 'telegram' === $channel ) {
			$token = trim( (string) sanitize_text_field( wp_unslash( $_POST['tg_token'] ?? '' ) ) );
			if ( '' === $token ) {
				$token = trim( (string) get_option( 'gawao_auditor_tg_token', '' ) );
			}
			$chat = trim( (string) sanitize_text_field( wp_unslash( $_POST['tg_chat'] ?? '' ) ) );
			if ( '' === $chat ) {
				$chat = trim( (string) get_option( 'gawao_auditor_tg_chat_id', '' ) );
			}
			if ( '' === $token || '' === $chat ) {
				wp_send_json_error( array( 'message' => self::t( 'Please enter both Telegram Bot Token and Chat ID.', 'กรุณากรอกทั้ง Telegram Bot Token และ Chat ID' ) ) );
			}
			$msg = "🛡 Gawao Site Auditor — Test Alert\nSite: " . home_url() . "\nTime: " . current_time( 'mysql' ) . "\nStatus: Connected OK!";
			$res = Gawao_Auditor_Runner::send_telegram_message( $token, $chat, $msg );
			if ( $res['ok'] ) {
				wp_send_json_success( $res );
			}
			wp_send_json_error( $res );
		}

		if ( 'email' === $channel ) {
			$to = sanitize_email( wp_unslash( $_POST['email_to'] ?? '' ) );
			if ( ! is_email( $to ) ) {
				$to = (string) get_option( 'admin_email' );
			}
			$ok = wp_mail( $to, '[Gawao Site Auditor] Test Alert — ' . home_url(), "Gawao Site Auditor test alert sent successfully at " . current_time( 'mysql' ) . '.' );
			if ( $ok ) {
				wp_send_json_success( array( 'message' => sprintf( self::t( 'Test email sent to %s!', 'ส่งอีเมลทดสอบไปยัง %s แล้ว!' ), $to ) ) );
			}
			wp_send_json_error( array( 'message' => self::t( 'wp_mail() failed — check your SMTP plugin settings.', 'ส่งอีเมลไม่สำเร็จ กรุณาตรวจปลั๊กอิน SMTP' ) ) );
		}

		wp_send_json_error( array( 'message' => 'Unknown alert channel.' ) );
	}
}
