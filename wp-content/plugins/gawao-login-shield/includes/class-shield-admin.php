<?php
/**
 * Gawao Login Shield & 2FA — Gawao Suite 4-Tab Admin Dashboard & Settings Handler
 *
 * @package Gawao_Login_Shield
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Login_Shield_Admin {

	/**
	 * Whether settings were saved during this request.
	 *
	 * @var bool
	 */
	private static $just_saved = false;

	/**
	 * Optional validation warning message shown after saving (e.g. invalid/reserved custom login slug).
	 *
	 * @var string
	 */
	private static $save_warning = '';

	/**
	 * Active tab after form submission.
	 *
	 * @var string
	 */
	private static $submitted_tab = '';

	/**
	 * Boot admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( __CLASS__, 'handle_settings_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Process settings form POST with strict nonce verification, capability check, and sanitization.
	 *
	 * @return void
	 */
	public static function handle_settings_save() {
		if ( empty( $_POST['gls_settings_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gls_save_settings_action', 'gls_settings_nonce' );

		$existing = Gawao_Login_Shield::get_settings();

		$valid_tabs          = array( 'overview', 'login-brute', '2fa-turnstile', 'alerts-migration' );
		$posted_tab          = isset( $_POST['gls_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['gls_active_tab'] ) ) : 'login-brute';
		self::$submitted_tab = in_array( $posted_tab, $valid_tabs, true ) ? $posted_tab : 'login-brute';

		// 1. Custom Login URL settings.
		$custom_login_enabled = ! empty( $_POST['custom_login_enabled'] ) ? '1' : '0';
		$raw_slug             = isset( $_POST['custom_login_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_login_slug'] ) ) : '';
		$slug_err             = null;
		$clean_slug           = Gawao_Login_Shield_Custom_URL::sanitize_login_slug( $raw_slug, $slug_err );

		if ( '1' === $custom_login_enabled && '' === $clean_slug ) {
			$custom_login_enabled = '0';
			if ( 'reserved' === $slug_err ) {
				self::$save_warning = Gawao_Login_Shield_I18n::tr(
					'The chosen Custom Login Slug is a reserved WordPress path (e.g. wp-admin, login, wp-json) and cannot be used. Custom Login URL remained disabled.',
					'Slug ที่เลือกเป็นคำสงวนของ WordPress (เช่น wp-admin, login, wp-json) ไม่สามารถใช้งานได้ ระบบจึงยังไม่เปิดใช้ Custom Login URL'
				);
			} else {
				self::$save_warning = Gawao_Login_Shield_I18n::tr(
					'Please enter a valid Custom Login Slug (at least 2 characters, a-z, 0-9, hyphen) to enable Custom Login URL.',
					'กรุณากรอก Custom Login Slug อย่างน้อย 2 ตัวอักษร (a-z, 0-9 หรือ -) เพื่อเปิดใช้งานการซ่อน URL ล็อกอิน'
				);
			}
			// Preserve previous valid slug if user submitted blank accidentally.
			if ( '' === trim( $raw_slug ) && '' !== (string) $existing['custom_login_slug'] ) {
				$clean_slug = (string) $existing['custom_login_slug'];
			}
		}

		$block_mode = isset( $_POST['custom_login_block_mode'] ) ? sanitize_key( wp_unslash( $_POST['custom_login_block_mode'] ) ) : '404';
		if ( ! in_array( $block_mode, array( '404', 'home' ), true ) ) {
			$block_mode = '404';
		}

		// 2. Brute-Force Lockout settings.
		$lockout_enabled         = ! empty( $_POST['lockout_enabled'] ) ? '1' : '0';
		$max_attempts            = isset( $_POST['max_attempts'] ) ? max( 2, min( 100, absint( $_POST['max_attempts'] ) ) ) : 5;
		$attempt_window_mins     = isset( $_POST['attempt_window_mins'] ) ? max( 1, min( 1440, absint( $_POST['attempt_window_mins'] ) ) ) : 15;
		$lockout_duration_mins   = isset( $_POST['lockout_duration_mins'] ) ? max( 1, min( 10080, absint( $_POST['lockout_duration_mins'] ) ) ) : 30;
		$instant_lock_admin_user = ! empty( $_POST['instant_lock_admin_user'] ) ? '1' : '0';
		$trust_cf_ip             = ! empty( $_POST['trust_cf_ip'] ) ? '1' : '0';
		$raw_allowlist           = isset( $_POST['ip_allowlist'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ip_allowlist'] ) ) : '';
		$clean_allowlist         = Gawao_Login_Shield_Brute_Force::sanitize_allowlist( $raw_allowlist );

		// 3. Two-Factor Auth (2FA) & Role Enforcement.
		$twofa_enabled  = ! empty( $_POST['twofa_enabled'] ) ? '1' : '0';
		$raw_roles      = isset( $_POST['twofa_enforced_roles'] ) && is_array( $_POST['twofa_enforced_roles'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['twofa_enforced_roles'] ) )
			: array();
		$valid_wp_roles = array_keys( wp_roles()->roles );
		$enforced_roles = array_values( array_intersect( $raw_roles, $valid_wp_roles ) );

		// 4. Cloudflare Turnstile.
		$turnstile_enabled = ! empty( $_POST['turnstile_enabled'] ) ? '1' : '0';
		$turnstile_site    = isset( $_POST['turnstile_site_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['turnstile_site_key'] ) ) ) : '';
		$turnstile_secret  = isset( $_POST['turnstile_secret_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['turnstile_secret_key'] ) ) ) : '';
		if ( 0 === strpos( $turnstile_secret, '••••' ) ) {
			$turnstile_secret = (string) $existing['turnstile_secret_key'];
		}
		$turnstile_theme = isset( $_POST['turnstile_theme'] ) ? sanitize_key( wp_unslash( $_POST['turnstile_theme'] ) ) : 'auto';
		if ( ! in_array( $turnstile_theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$turnstile_theme = 'auto';
		}
		$turnstile_lostpw    = ! empty( $_POST['turnstile_lostpassword'] ) ? '1' : '0';
		$turnstile_fail_open = ! empty( $_POST['turnstile_fail_open'] ) ? '1' : '0';

		// 5. Telegram & Email Alerts.
		$telegram_enabled = ! empty( $_POST['telegram_enabled'] ) ? '1' : '0';
		$tg_token         = isset( $_POST['telegram_bot_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['telegram_bot_token'] ) ) ) : '';
		if ( 0 === strpos( $tg_token, '••••' ) ) {
			$tg_token = (string) $existing['telegram_bot_token'];
		}
		$tg_chat_id       = isset( $_POST['telegram_chat_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['telegram_chat_id'] ) ) ) : '';
		$alert_admin_log  = ! empty( $_POST['alert_on_admin_login'] ) ? '1' : '0';
		$alert_lockout    = ! empty( $_POST['alert_on_lockout'] ) ? '1' : '0';
		$email_enabled    = ! empty( $_POST['email_alerts_enabled'] ) ? '1' : '0';
		$email_recipient  = isset( $_POST['email_alerts_recipient'] ) ? sanitize_email( wp_unslash( $_POST['email_alerts_recipient'] ) ) : '';

		$new_settings = array(
			'custom_login_enabled'    => $custom_login_enabled,
			'custom_login_slug'       => $clean_slug,
			'custom_login_block_mode' => $block_mode,
			'lockout_enabled'         => $lockout_enabled,
			'max_attempts'            => $max_attempts,
			'attempt_window_mins'     => $attempt_window_mins,
			'lockout_duration_mins'   => $lockout_duration_mins,
			'instant_lock_admin_user' => $instant_lock_admin_user,
			'trust_cf_ip'             => $trust_cf_ip,
			'ip_allowlist'            => $clean_allowlist,
			'twofa_enabled'           => $twofa_enabled,
			'twofa_enforced_roles'    => $enforced_roles,
			'turnstile_enabled'       => $turnstile_enabled,
			'turnstile_site_key'      => $turnstile_site,
			'turnstile_secret_key'    => $turnstile_secret,
			'turnstile_theme'         => $turnstile_theme,
			'turnstile_lostpassword'  => $turnstile_lostpw,
			'turnstile_fail_open'     => $turnstile_fail_open,
			'telegram_enabled'        => $telegram_enabled,
			'telegram_bot_token'      => $tg_token,
			'telegram_chat_id'        => $tg_chat_id,
			'alert_on_admin_login'    => $alert_admin_log,
			'alert_on_lockout'        => $alert_lockout,
			'email_alerts_enabled'    => $email_enabled,
			'email_alerts_recipient'  => $email_recipient,
		);

		Gawao_Login_Shield::update_settings( $new_settings );
		self::$just_saved = true;
	}

	/**
	 * Enqueue admin CSS & JS strictly on the Login Shield dashboard and WP User Profile screens.
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return void
	 */
	public static function enqueue_admin_assets( $hook ) {
		$is_shield_page  = ( false !== strpos( (string) $hook, 'gawao-login-shield' ) );
		$is_profile_page = ( 'profile.php' === $hook || 'user-edit.php' === $hook );

		if ( ! $is_shield_page && ! $is_profile_page ) {
			return;
		}

		wp_enqueue_style(
			'gawao-login-shield-admin',
			GAWAO_LOGIN_SHIELD_URL . 'assets/shield-admin.css',
			array(),
			GAWAO_LOGIN_SHIELD_VERSION
		);

		wp_enqueue_script(
			'gawao-login-shield-admin',
			GAWAO_LOGIN_SHIELD_URL . 'assets/shield-admin.js',
			array(),
			GAWAO_LOGIN_SHIELD_VERSION,
			true
		);

		wp_localize_script(
			'gawao-login-shield-admin',
			'GawaoLoginShield',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'gls_admin_nonce' ),
				'homeBase'  => trailingslashit( home_url() ),
				'usePretty' => (bool) get_option( 'permalink_structure' ),
				'currentIp' => Gawao_Login_Shield_Brute_Force::get_client_ip(),
				'i18n'      => Gawao_Login_Shield_I18n::get_js_strings(),
			)
		);
	}

	/**
	 * Mask a stored API secret for safe HTML form value rendering (`••••••••XXXX`).
	 *
	 * @param string $secret Stored secret string.
	 * @return string
	 */
	private static function mask_secret_for_input( $secret ) {
		$secret = trim( (string) $secret );
		if ( '' === $secret ) {
			return '';
		}
		if ( strlen( $secret ) <= 6 ) {
			return '••••••••';
		}
		return '••••••••••••' . substr( $secret, -4 );
	}

	/**
	 * Render the 4-KPI, 4-Tab Gawao Login Shield & 2FA Admin Dashboard.
	 *
	 * @return void
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang       = Gawao_Login_Shield_I18n::get_lang();
		$settings   = Gawao_Login_Shield::get_settings();
		$is_bypass  = Gawao_Login_Shield::is_bypassed();
		$kpi        = Gawao_Login_Shield_Brute_Force::get_kpi_stats();
		$logs       = Gawao_Login_Shield_Brute_Force::get_recent_logs( 50 );
		$twofa_cov  = Gawao_Login_Shield_TOTP::get_admin_2fa_coverage();
		$migration  = Gawao_Login_Shield_Turnstile_Alerts::scan_legacy_plugins();
		$current_ip = Gawao_Login_Shield_Brute_Force::get_client_ip();
		$cur_uid    = get_current_user_id();
		$my_has_2fa = ( Gawao_Login_Shield_TOTP::user_has_2fa( $cur_uid ) || Gawao_Login_Shield_TOTP::user_has_active_theme_2fa( $cur_uid ) );

		$valid_tabs = array( 'overview', 'login-brute', '2fa-turnstile', 'alerts-migration' );
		if ( '' !== self::$submitted_tab ) {
			$active_tab = self::$submitted_tab;
		} else {
			$req_tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$active_tab = in_array( $req_tab, $valid_tabs, true ) ? $req_tab : 'overview';
		}

		$custom_url_on  = Gawao_Login_Shield_Custom_URL::is_active();
		$preview_slug   = '' !== (string) $settings['custom_login_slug'] ? (string) $settings['custom_login_slug'] : 'secret-portal';
		$preview_url    = get_option( 'permalink_structure' )
			? trailingslashit( home_url( '/' . $preview_slug ) )
			: ( home_url( '/' ) . '?' . $preview_slug );

		$all_roles = wp_roles()->role_names;
		?>
		<div class="wrap gls-wrap">
			<!-- Header Card -->
			<div class="gls-header">
				<div class="gls-brand">
					<div class="gls-logo">
						<span class="dashicons dashicons-shield-alt"></span>
					</div>
					<div>
						<h1>
							Gawao Login Shield &amp; 2FA
							<span class="gls-pill">v<?php echo esc_html( GAWAO_LOGIN_SHIELD_VERSION ); ?></span>
							<span class="gls-pill is-green">CF Cache HIT Safe</span>
						</h1>
						<p class="gls-sub"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'plugin_subtitle', $lang ) ); ?></p>
					</div>
				</div>
				<div class="gls-actions">
					<a href="<?php echo esc_url( admin_url( 'profile.php#gls-2fa-profile-card' ) ); ?>" class="button gls-btn">
						<span class="dashicons dashicons-lock"></span>
						<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'btn_my_2fa', $lang ) ); ?>
					</a>
					<?php if ( class_exists( 'Gawao_Suite_Core' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-suite' ) ); ?>" class="button gls-btn">
							<span class="dashicons dashicons-screenoptions"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'btn_suite_hub', $lang ) ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $is_bypass ) : ?>
				<div class="gls-toast is-warn">
					<span class="dashicons dashicons-warning"></span>
					<div>
						<strong><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'bypass_warning_title', $lang ) ); ?></strong>
						<div style="font-weight:400;margin-top:2px;"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'bypass_warning_desc', $lang ) ); ?></div>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( self::$just_saved ) : ?>
				<div class="gls-toast is-ok">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'settings_saved', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( '' !== self::$save_warning ) : ?>
				<div class="gls-toast is-warn">
					<span class="dashicons dashicons-info"></span>
					<span><?php echo esc_html( self::$save_warning ); ?></span>
				</div>
			<?php endif; ?>

			<!-- 4 KPI Cards -->
			<div class="gls-stats">
				<div class="gls-stat">
					<div>
						<span class="gls-stat-label"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'kpi_status', $lang ) ); ?></span>
						<div class="gls-stat-note">
							<?php
							$active_mods = array();
							if ( $custom_url_on ) {
								$active_mods[] = 'Custom URL';
							}
							if ( '1' === (string) $settings['lockout_enabled'] ) {
								$active_mods[] = 'Brute-Force';
							}
							if ( '1' === (string) $settings['twofa_enabled'] ) {
								$active_mods[] = '2FA';
							}
							if ( Gawao_Login_Shield_Turnstile_Alerts::is_turnstile_active() ) {
								$active_mods[] = 'Turnstile';
							}
							echo esc_html( ! empty( $active_mods ) ? implode( ' · ', $active_mods ) : 'Standby' );
							?>
						</div>
					</div>
					<strong class="gls-stat-val is-text <?php echo $is_bypass ? 'is-amber' : 'is-green'; ?>">
						<?php echo esc_html( Gawao_Login_Shield_I18n::t( $is_bypass ? 'kpi_status_bypassed' : 'kpi_status_active', $lang ) ); ?>
					</strong>
				</div>

				<div class="gls-stat">
					<div>
						<span class="gls-stat-label"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'kpi_blocked_30d', $lang ) ); ?></span>
						<div class="gls-stat-note"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Auto-prunes > 30 days', 'ลบอัตโนมัติเมื่อเกิน 30 วัน' ) ); ?></div>
					</div>
					<strong class="gls-stat-val is-blue" id="gls-kpi-blocked"><?php echo (int) $kpi['blocked_30d']; ?></strong>
				</div>

				<div class="gls-stat">
					<div>
						<span class="gls-stat-label"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'kpi_active_lockouts', $lang ) ); ?></span>
						<div class="gls-stat-note"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( '1-click unlock ready', 'ปลดล็อกได้ในคลิกเดียว' ) ); ?></div>
					</div>
					<strong class="gls-stat-val <?php echo $kpi['active_lockouts'] > 0 ? 'is-amber' : 'is-green'; ?>" id="gls-kpi-lockouts"><?php echo (int) $kpi['active_lockouts']; ?></strong>
				</div>

				<div class="gls-stat">
					<div>
						<span class="gls-stat-label"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'kpi_admins_2fa', $lang ) ); ?></span>
						<div class="gls-stat-note"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'RFC 6238 TOTP coverage', 'สัดส่วนผู้ดูแลที่เปิด 2FA' ) ); ?></div>
					</div>
					<strong class="gls-stat-val <?php echo ( $twofa_cov['enabled'] > 0 ) ? 'is-green' : 'is-amber'; ?>">
						<?php echo (int) $twofa_cov['enabled'] . ' / ' . (int) $twofa_cov['total']; ?>
					</strong>
				</div>
			</div>

			<!-- 4 Navigation Tabs -->
			<div class="gls-tabs" role="tablist">
				<button type="button"
					class="gls-tab <?php echo 'overview' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="overview"
					role="tab"
					aria-selected="<?php echo 'overview' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-visibility"></span>
					<span><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'tab_overview', $lang ) ); ?></span>
					<?php if ( $kpi['active_lockouts'] > 0 ) : ?>
						<span class="gls-tab-badge" id="gls-tab-lock-badge"><?php echo (int) $kpi['active_lockouts']; ?></span>
					<?php endif; ?>
				</button>

				<button type="button"
					class="gls-tab <?php echo 'login-brute' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="login-brute"
					role="tab"
					aria-selected="<?php echo 'login-brute' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-admin-network"></span>
					<span><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'tab_login_brute', $lang ) ); ?></span>
				</button>

				<button type="button"
					class="gls-tab <?php echo '2fa-turnstile' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="2fa-turnstile"
					role="tab"
					aria-selected="<?php echo '2fa-turnstile' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-smartphone"></span>
					<span><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'tab_2fa_turnstile', $lang ) ); ?></span>
				</button>

				<button type="button"
					class="gls-tab <?php echo 'alerts-migration' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="alerts-migration"
					role="tab"
					aria-selected="<?php echo 'alerts-migration' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-megaphone"></span>
					<span><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'tab_alerts_migration', $lang ) ); ?></span>
					<?php if ( $migration['has_any'] && ! $custom_url_on ) : ?>
						<span class="gls-tab-badge">!</span>
					<?php endif; ?>
				</button>
			</div>

			<!-- TAB 1: OVERVIEW & LIVE ACTIVITY LOG -->
			<div class="gls-panel <?php echo 'overview' === $active_tab ? 'is-active' : ''; ?>" data-panel="overview">
				<!-- Active Defense Summary Bar -->
				<div class="gls-card">
					<h2 class="gls-card-title">
						<span class="dashicons dashicons-shield"></span>
						<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Active Defense Layers & Cache Guarantee', 'สถานะชั้นการป้องกัน & การรับรองความเร็วแคช' ) ); ?>
					</h2>
					<div class="gls-overview-pills">
						<div class="gls-ov-item">
							<span class="gls-ov-dot <?php echo $custom_url_on ? 'is-green' : 'is-slate'; ?>"></span>
							<div>
								<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Custom Login URL', 'ซ่อน URL ล็อกอิน' ) ); ?></strong>
								<span>
									<?php if ( $custom_url_on ) : ?>
										<code><?php echo esc_html( Gawao_Login_Shield_Custom_URL::get_custom_login_url() ); ?></code>
									<?php else : ?>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Default (/wp-login.php)', 'ค่าเริ่มต้น (/wp-login.php)' ) ); ?>
									<?php endif; ?>
								</span>
							</div>
						</div>

						<div class="gls-ov-item">
							<span class="gls-ov-dot <?php echo '1' === (string) $settings['lockout_enabled'] ? 'is-green' : 'is-amber'; ?>"></span>
							<div>
								<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'IP Brute-Force Lockout', 'บล็อก IP สุ่มรหัสผ่าน' ) ); ?></strong>
								<span>
									<?php
									echo esc_html(
										sprintf(
											Gawao_Login_Shield_I18n::tr( '%1$d fails / %2$dm → %3$dm lock', 'ผิด %1$d ครั้งใน %2$d นาที → ล็อก %3$d นาที' ),
											(int) $settings['max_attempts'],
											(int) $settings['attempt_window_mins'],
											(int) $settings['lockout_duration_mins']
										)
									);
									?>
								</span>
							</div>
						</div>

						<div class="gls-ov-item">
							<span class="gls-ov-dot <?php echo $my_has_2fa ? 'is-green' : 'is-amber'; ?>"></span>
							<div>
								<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Your Account 2FA', 'สถานะ 2FA บัญชีของคุณ' ) ); ?></strong>
								<span>
									<?php if ( $my_has_2fa ) : ?>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Protected (TOTP Active)', 'เปิดใช้งานแล้ว (ปลอดภัย)' ) ); ?>
									<?php else : ?>
										<a href="<?php echo esc_url( admin_url( 'profile.php#gls-2fa-profile-card' ) ); ?>"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Set up in Profile →', 'คลิกเพื่อตั้งค่าในโปรไฟล์ →' ) ); ?></a>
									<?php endif; ?>
								</span>
							</div>
						</div>

						<div class="gls-ov-item">
							<span class="gls-ov-dot is-green"></span>
							<div>
								<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Public Frontend Footprint', 'ผลกระทบหน้าเว็บสาธารณะ' ) ); ?></strong>
								<span>0 Bytes CSS/JS &middot; 0 Guest Cookies</span>
							</div>
						</div>
					</div>
				</div>

				<!-- Live Security Activity Log Card -->
				<div class="gls-card">
					<div class="gls-card-head-flex">
						<h2 class="gls-card-title" style="margin:0;">
							<span class="dashicons dashicons-list-view"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Recent Lockouts, Failed Attempts & Admin Logins (Last 50)', 'บันทึกการบล็อก IP, ล็อกอินผิดพลาด และการเข้าสู่ระบบของผู้ดูแล (50 รายการล่าสุด)' ) ); ?>
						</h2>
						<button type="button" class="button gls-btn" id="gls-clear-logs-btn" <?php disabled( empty( $logs ) ); ?>>
							<span class="dashicons dashicons-trash"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Clear Logs', 'ล้างประวัติ' ) ); ?>
						</button>
					</div>

					<div id="gls-log-feedback" class="gls-inline-notice" style="display:none;"></div>

					<div class="gls-table-wrap">
						<table class="gls-table" id="gls-logs-table">
							<thead>
								<tr>
									<th><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Time (UTC)', 'เวลา (UTC)' ) ); ?></th>
									<th><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Event', 'เหตุการณ์' ) ); ?></th>
									<th><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'IP Address', 'หมายเลข IP' ) ); ?></th>
									<th><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Username', 'ชื่อผู้ใช้' ) ); ?></th>
									<th><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Details & User-Agent', 'รายละเอียด & เบราว์เซอร์' ) ); ?></th>
									<th style="text-align:right;"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Action', 'จัดการ' ) ); ?></th>
								</tr>
							</thead>
							<tbody id="gls-logs-tbody">
								<?php if ( empty( $logs ) ) : ?>
									<tr class="gls-empty-row">
										<td colspan="6"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'No security events recorded yet. Your login gateway is clean!', 'ยังไม่มีบันทึกเหตุการณ์ผิดปกติ ประตูล็อกอินของคุณปลอดภัย!' ) ); ?></td>
									</tr>
								<?php else : ?>
									<?php
									foreach ( $logs as $row ) :
										$etype     = (string) $row['event_type'];
										$row_ip    = (string) $row['ip_address'];
										$is_locked = isset( $kpi['active_ips'][ $row_ip ] ) && ( 'lockout' === $etype );

										if ( 'lockout' === $etype ) {
											$badge_cls   = $is_locked ? 'is-red' : 'is-slate';
											$badge_label = $is_locked
												? Gawao_Login_Shield_I18n::tr( 'Locked Out', 'กำลังถูกล็อก' )
												: Gawao_Login_Shield_I18n::tr( 'Lockout (Expired)', 'เคยถูกล็อก' );
										} elseif ( 'admin_login' === $etype ) {
											$badge_cls   = 'is-green';
											$badge_label = Gawao_Login_Shield_I18n::tr( 'Admin Login', 'แอดมินเข้าสู่ระบบ' );
										} else {
											$badge_cls   = 'is-amber';
											$badge_label = Gawao_Login_Shield_I18n::tr( 'Failed Attempt', 'ล็อกอินผิดพลาด' );
										}
										?>
										<tr data-ip="<?php echo esc_attr( $row_ip ); ?>">
											<td class="gls-mono"><?php echo esc_html( (string) $row['created_at'] ); ?></td>
											<td><span class="gls-badge <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( $badge_label ); ?></span></td>
											<td class="gls-mono"><strong><?php echo esc_html( $row_ip ); ?></strong></td>
											<td><code><?php echo esc_html( '' !== (string) $row['username'] ? (string) $row['username'] : '—' ); ?></code></td>
											<td class="gls-ua-cell">
												<div><?php echo esc_html( (string) $row['details'] ); ?></div>
												<?php if ( ! empty( $row['user_agent'] ) ) : ?>
													<small><?php echo esc_html( substr( (string) $row['user_agent'], 0, 88 ) ); ?></small>
												<?php endif; ?>
											</td>
											<td style="text-align:right;">
												<?php if ( isset( $kpi['active_ips'][ $row_ip ] ) ) : ?>
													<button type="button"
														class="button button-small gls-unlock-ip-btn"
														data-ip="<?php echo esc_attr( $row_ip ); ?>">
														<span class="dashicons dashicons-unlock"></span>
														<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Unlock IP', 'ปลดล็อก IP' ) ); ?>
													</button>
												<?php else : ?>
													<span style="color:#94a3b8;">—</span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>

			<!-- UNIFIED SETTINGS FORM FOR TABS 2, 3, AND 4 -->
			<form method="post" action="" id="gls-settings-form">
				<?php wp_nonce_field( 'gls_save_settings_action', 'gls_settings_nonce' ); ?>
				<input type="hidden" name="gls_settings_submit" value="1" />
				<input type="hidden" name="gls_active_tab" id="gls-active-tab-input" value="<?php echo esc_attr( $active_tab ); ?>" />

				<!-- TAB 2: CUSTOM LOGIN URL & BRUTE-FORCE RULES -->
				<div class="gls-panel <?php echo 'login-brute' === $active_tab ? 'is-active' : ''; ?>" data-panel="login-brute">
					<!-- Custom Login URL Card -->
					<div class="gls-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-admin-links"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Custom Login Slug (WPS Hide Login Replacement)', 'ซ่อน URL หน้าล็อกอิน (ทำงานแทน WPS Hide Login)' ) ); ?>
						</h2>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="custom_login_enabled" value="1" <?php checked( '1', (string) $settings['custom_login_enabled'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enable Custom Login URL & Hide /wp-login.php', 'เปิดใช้งาน URL ล็อกอินแบบกำหนดเอง และซ่อน /wp-login.php' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Unauthenticated bots probing /wp-login.php or /wp-admin directly receive an instant 404 (or homepage redirect) while logout, password reset, and protected posts continue working seamlessly.', 'บอทที่ยิงเข้า /wp-login.php หรือ /wp-admin โดยตรงจะได้รับหน้า 404 ทันที โดยที่ลิงก์ออกจากระบบ ลืมรหัสผ่าน และโพสต์ติดรหัสผ่านยังทำงานได้ครบถ้วน' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-grid-2">
							<div class="gls-field">
								<label class="gls-label" for="gls-custom-slug"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Custom Login Slug ([a-z0-9-]+)', 'กำหนด Slug หน้าล็อกอินใหม่ (a-z, 0-9, ขีดกลาง)' ) ); ?></label>
								<input type="text"
									id="gls-custom-slug"
									name="custom_login_slug"
									class="regular-text gls-input"
									placeholder="secret-portal"
									pattern="[a-zA-Z0-9-]+"
									value="<?php echo esc_attr( (string) $settings['custom_login_slug'] ); ?>" />
								<p class="gls-help">
									<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Reserved slugs (wp-admin, admin, login, feed, wp-json, go) are automatically blocked for safety.', 'ระบบป้องกันการใช้คำสงวนของ WordPress (เช่น wp-admin, admin, login, feed, wp-json, go) ให้อัตโนมัติ' ) ); ?>
								</p>
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-block-mode"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'When Unauthenticated Bots Hit /wp-login.php', 'เมื่อบอทเข้า /wp-login.php หรือ /wp-admin โดยตรง' ) ); ?></label>
								<select id="gls-block-mode" name="custom_login_block_mode" class="gls-select">
									<option value="404" <?php selected( '404', (string) $settings['custom_login_block_mode'] ); ?>>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Return Clean HTTP 404 Not Found (Recommended)', 'แสดงหน้า 404 Not Found (แนะนำ)' ) ); ?>
									</option>
									<option value="home" <?php selected( 'home', (string) $settings['custom_login_block_mode'] ); ?>>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Redirect to Homepage (302)', 'ส่งกลับไปหน้าแรกของเว็บไซต์ (302)' ) ); ?>
									</option>
								</select>
							</div>
						</div>

						<div class="gls-url-preview-box">
							<div>
								<span class="gls-url-preview-label"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Your Secret Login URL:', 'ลิงก์เข้าสู่ระบบของคุณ:' ) ); ?></span>
								<code id="gls-login-url-preview"><?php echo esc_html( $preview_url ); ?></code>
							</div>
							<button type="button" class="button gls-btn gls-copy-btn" data-copy-target="#gls-login-url-preview">
								<span class="dashicons dashicons-clipboard"></span>
								<span><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Copy URL', 'คัดลอกลิงก์' ) ); ?></span>
							</button>
						</div>
					</div>

					<!-- Brute-Force Lockout Rules Card -->
					<div class="gls-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-lock"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'IP Brute-Force Lockout & Allowlist Rules', 'กฎการบล็อก IP สุ่มรหัสผ่าน & รายการ IP ยกเว้น' ) ); ?>
						</h2>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="lockout_enabled" value="1" <?php checked( '1', (string) $settings['lockout_enabled'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enable IP Brute-Force Lockout Protection', 'เปิดระบบบล็อก IP ที่สุ่มรหัสผ่านหรือรหัส 2FA ผิดเกินกำหนด' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Automatically blocks brute-force bots before expensive password hashing runs and auto-prunes logs older than 30 days.', 'ตัดการประมวลผลรหัสผ่านของบอทตั้งแต่ด่านแรกช่วยประหยัด CPU และล้างประวัติเก่าเกิน 30 วันอัตโนมัติ' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-grid-3">
							<div class="gls-field">
								<label class="gls-label" for="gls-max-attempts"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Max Failed Attempts', 'จำนวนครั้งที่ผิดได้สูงสุด' ) ); ?></label>
								<input type="number" id="gls-max-attempts" name="max_attempts" min="2" max="100" class="gls-input" value="<?php echo (int) $settings['max_attempts']; ?>" />
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-window-mins"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Within Window (Minutes)', 'ภายในช่วงเวลา (นาที)' ) ); ?></label>
								<input type="number" id="gls-window-mins" name="attempt_window_mins" min="1" max="1440" class="gls-input" value="<?php echo (int) $settings['attempt_window_mins']; ?>" />
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-lockout-mins"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Lockout Duration (Minutes)', 'ระยะเวลาที่ล็อก IP (นาที)' ) ); ?></label>
								<input type="number" id="gls-lockout-mins" name="lockout_duration_mins" min="1" max="10080" class="gls-input" value="<?php echo (int) $settings['lockout_duration_mins']; ?>" />
							</div>
						</div>

						<hr class="gls-sep" />

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="instant_lock_admin_user" value="1" <?php checked( '1', (string) $settings['instant_lock_admin_user'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Immediate Lockout on Non-Existent "admin" Username Probes', 'บล็อกทันทีเมื่อบอทสุ่มล็อกอินด้วยชื่อ "admin" ที่ไม่มีอยู่จริงในระบบ' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Instantly locks out credential-stuffing bots on their very first probe if your site has no user named "admin" or "administrator".', 'หากเว็บของคุณไม่ได้ใช้ชื่อบัญชี "admin" ระบบจะล็อก IP บอททันทีตั้งแต่ครั้งแรกที่ยิงสุ่มเข้ามา' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="trust_cf_ip" value="1" <?php checked( '1', (string) $settings['trust_cf_ip'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Trust Cloudflare CF-Connecting-IP Header (Opt-In)', 'เชื่อถือเฮดเดอร์ CF-Connecting-IP ของ Cloudflare (เปิดเมื่อเว็บอยู่หลัง Cloudflare เท่านั้น)' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enable ONLY when your domain is proxied (Orange Cloud) through Cloudflare so real visitor IPs are detected accurately.', 'เปิดเฉพาะกรณีที่โดเมนของคุณผ่าน Cloudflare Proxy (เมฆสีส้ม) เพื่อให้อ่าน IP จริงของผู้เข้าชมได้แม่นยำ' ) ); ?></small>
								</span>
							</label>
						</div>

						<hr class="gls-sep" />

						<div class="gls-field">
							<div class="gls-label-flex">
								<label class="gls-label" for="gls-ip-allowlist" style="margin:0;">
									<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'IP Allowlist (Single IPv4/IPv6 or CIDR Range, one per line)', 'รายการ IP ยกเว้นไม่ถูกล็อก (รองรับ IP เดี่ยว และ CIDR บรรทัดละ 1 รายการ)' ) ); ?>
								</label>
								<button type="button" class="button gls-btn" id="gls-add-my-ip-btn" data-ip="<?php echo esc_attr( $current_ip ); ?>">
									<span class="dashicons dashicons-plus-alt2"></span>
									<?php
									echo esc_html(
										sprintf(
											Gawao_Login_Shield_I18n::tr( 'Add My Current IP (%s)', 'เพิ่ม IP ปัจจุบันของฉัน (%s)' ),
											$current_ip
										)
									);
									?>
								</button>
							</div>
							<textarea id="gls-ip-allowlist"
								name="ip_allowlist"
								rows="4"
								class="large-text code gls-textarea"
								placeholder="203.0.113.10 # Office IP&#10;192.168.1.0/24"><?php echo esc_textarea( (string) $settings['ip_allowlist'] ); ?></textarea>
							<div id="gls-allowlist-msg" class="gls-help" style="color:#15803d;font-weight:600;display:none;"></div>
						</div>

						<div class="gls-save-bar">
							<button type="submit" class="button gls-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'btn_save_changes', $lang ) ); ?>
							</button>
						</div>
					</div>
				</div>

				<!-- TAB 3: TWO-FACTOR AUTH (2FA) & CLOUDFLARE TURNSTILE -->
				<div class="gls-panel <?php echo '2fa-turnstile' === $active_tab ? 'is-active' : ''; ?>" data-panel="2fa-turnstile">
					<!-- Pure-PHP TOTP 2FA Card -->
					<div class="gls-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-smartphone"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Pure-PHP RFC 6238 Two-Factor Authentication (TOTP + 10 Hashed Backup Codes)', 'ระบบยืนยันตัวตน 2 ชั้นมาตรฐาน RFC 6238 (TOTP + รหัสสำรองเข้ารหัส 10 ชุด)' ) ); ?>
						</h2>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="twofa_enabled" value="1" <?php checked( '1', (string) $settings['twofa_enabled'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enable Two-Step TOTP 2FA & Local SVG QR Setup', 'เปิดใช้งานระบบยืนยันตัวตน 2 ชั้น (2-Step Login Challenge)' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Zero external QR APIs (secrets never leave your server!), ±30s clock tolerance, time-slice replay protection, and 0 guest cookies.', 'สร้าง QR Code ด้วย Pure-PHP SVG ในเครื่อง 100% ไม่ส่งรหัสลับออกนอกเซิร์ฟเวอร์ ป้องกันการใช้รหัสซ้ำ (Replay Protection) และไม่สร้างคุกกี้ผู้เยี่ยมชม' ) ); ?></small>
								</span>
							</label>
						</div>

						<!-- Quick Profile Setup Callout -->
						<div class="gls-callout <?php echo $my_has_2fa ? 'is-green' : 'is-blue'; ?>">
							<div>
								<strong>
									<?php if ( $my_has_2fa ) : ?>
										&#10003; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Your Admin Account has 2FA Enabled!', 'บัญชีผู้ดูแลของคุณเปิดใช้งาน 2FA เรียบร้อยแล้ว!' ) ); ?>
									<?php else : ?>
										&#128274; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Protect Your Account with Google / Microsoft Authenticator', 'ปกป้องบัญชีของคุณด้วยแอป Authenticator ทันที' ) ); ?>
									<?php endif; ?>
								</strong>
								<p>
									<?php
									echo esc_html(
										Gawao_Login_Shield_I18n::tr(
											'Scan your local SVG QR code, verify a 6-digit code, or regenerate your 10 single-use backup codes inside your WordPress User Profile.',
											'สแกน QR Code เพื่อผูกแอป Authenticator หรือสร้างรหัสสำรองฉุกเฉิน 10 ชุดได้ที่หน้าข้อมูลส่วนตัว (Profile) ของคุณ'
										)
									);
									?>
								</p>
							</div>
							<a href="<?php echo esc_url( admin_url( 'profile.php#gls-2fa-profile-card' ) ); ?>" class="button gls-btn-primary">
								<span class="dashicons dashicons-id-alt"></span>
								<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Configure My 2FA in Profile →', 'ไปที่หน้าตั้งค่า 2FA ในโปรไฟล์ →' ) ); ?>
							</a>
						</div>

						<hr class="gls-sep" />

						<div class="gls-field">
							<label class="gls-label"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Role Enforcement Policy (Prompt Selected Roles in wp-admin to Enable 2FA)', 'นโยบายบังคับเตือนให้ตั้งค่า 2FA ตามบทบาทผู้ใช้ (Role Enforcement)' ) ); ?></label>
							<div class="gls-roles-grid">
								<?php
								foreach ( $all_roles as $role_key => $role_name ) :
									$checked = in_array( $role_key, (array) $settings['twofa_enforced_roles'], true );
									?>
									<label class="gls-role-chip <?php echo $checked ? 'is-checked' : ''; ?>">
										<input type="checkbox"
											name="twofa_enforced_roles[]"
											value="<?php echo esc_attr( $role_key ); ?>"
											<?php checked( $checked ); ?> />
										<span><?php echo esc_html( translate_user_role( $role_name ) ); ?></span>
										<code><?php echo esc_html( $role_key ); ?></code>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="gls-help">
								<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Users in checked roles without 2FA will see a persistent setup banner in wp-admin guiding them to scan their QR code (never locking you out before setup).', 'ผู้ใช้ในบทบาทที่เลือกที่ยังไม่ได้เปิด 2FA จะเห็นแถบแจ้งเตือนในหลังบ้านให้ไปสแกน QR Code ตั้งค่า (ไม่ล็อกบัญชีทิ้งก่อนตั้งค่า)' ) ); ?>
							</p>
						</div>
					</div>

					<!-- Cloudflare Turnstile Card -->
					<div class="gls-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-cloud-saved"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Cloudflare Turnstile Bot Shield (Login & Lost Password Only)', 'ป้องกันบอทด้วย Cloudflare Turnstile (เฉพาะหน้าล็อกอิน & ลืมรหัสผ่าน)' ) ); ?>
						</h2>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="turnstile_enabled" value="1" <?php checked( '1', (string) $settings['turnstile_enabled'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enable Cloudflare Turnstile on Login Form', 'เปิดใช้งาน Cloudflare Turnstile บนหน้าเข้าสู่ระบบ' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Loads challenges.cloudflare.com strictly on wp-login.php (0 bytes on public pages, zero CAPTCHA puzzles).', 'โหลดสคริปต์เฉพาะบนหน้าล็อกอินเท่านั้น (หน้าบทความสาธารณะเป็น 0 ไบต์ ไม่กระทบความเร็วเว็บ)' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-grid-3">
							<div class="gls-field">
								<label class="gls-label" for="gls-ts-site"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Turnstile Site Key', 'Turnstile Site Key' ) ); ?></label>
								<input type="text"
									id="gls-ts-site"
									name="turnstile_site_key"
									class="regular-text gls-input code"
									placeholder="0x4AAAAAAA..."
									value="<?php echo esc_attr( (string) $settings['turnstile_site_key'] ); ?>" />
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-ts-secret"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Turnstile Secret Key', 'Turnstile Secret Key' ) ); ?></label>
								<input type="password"
									id="gls-ts-secret"
									name="turnstile_secret_key"
									class="regular-text gls-input code"
									autocomplete="new-password"
									placeholder="0x4AAAAAAA..."
									value="<?php echo esc_attr( self::mask_secret_for_input( (string) $settings['turnstile_secret_key'] ) ); ?>" />
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-ts-theme"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Widget Theme', 'โทนสีกล่อง Turnstile' ) ); ?></label>
								<select id="gls-ts-theme" name="turnstile_theme" class="gls-select">
									<option value="auto" <?php selected( 'auto', (string) $settings['turnstile_theme'] ); ?>>Auto</option>
									<option value="light" <?php selected( 'light', (string) $settings['turnstile_theme'] ); ?>>Light</option>
									<option value="dark" <?php selected( 'dark', (string) $settings['turnstile_theme'] ); ?>>Dark</option>
								</select>
							</div>
						</div>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="turnstile_lostpassword" value="1" <?php checked( '1', (string) $settings['turnstile_lostpassword'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Also Protect Lost Password Form (?action=lostpassword)', 'ป้องกันฟอร์มขอลืมรหัสผ่านด้วย (?action=lostpassword)' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Blocks automated password-reset email flooding bots.', 'ป้องกันบอทยิงสแปมขอรีเซ็ตรหัสผ่านรัวๆ' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="turnstile_fail_open" value="1" <?php checked( '1', (string) $settings['turnstile_fail_open'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Fail-Open on Cloudflare API Network Timeout (Recommended)', 'อนุญาตให้ผ่านชั่วคราวหาก API ของ Cloudflare ล่มหรือเชื่อมต่อไม่ได้ (แนะนำ)' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Prevents administrators from being locked out if your server loses outbound connectivity to challenges.cloudflare.com.', 'ป้องกันแอดมินเข้าเว็บไม่ได้ในกรณีที่เซิร์ฟเวอร์เชื่อมต่อออกไปยัง Cloudflare ขัดข้องชั่วคราว' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-save-bar">
							<button type="submit" class="button gls-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'btn_save_changes', $lang ) ); ?>
							</button>
						</div>
					</div>
				</div>

				<!-- TAB 4: TELEGRAM ALERTS, 1-CLICK MIGRATION & EMERGENCY RECOVERY -->
				<div class="gls-panel <?php echo 'alerts-migration' === $active_tab ? 'is-active' : ''; ?>" data-panel="alerts-migration">
					<!-- Telegram Bot Push Alerts Card -->
					<div class="gls-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-megaphone"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Instant Telegram Bot Push & Email Security Alerts', 'แจ้งเตือนเข้า Telegram ทันทีเมื่อแอดมินล็อกอินหรือมี IP ถูกล็อก' ) ); ?>
						</h2>

						<div class="gls-field">
							<label class="gls-switch-row">
								<input type="checkbox" name="telegram_enabled" value="1" <?php checked( '1', (string) $settings['telegram_enabled'] ); ?> />
								<span class="gls-switch-ui"></span>
								<span class="gls-switch-text">
									<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enable Instant Telegram Bot Push Alerts', 'เปิดใช้งานการแจ้งเตือนผ่าน Telegram Bot API' ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Dispatches non-blocking push alerts via api.telegram.org using your own @BotFather token.', 'ส่งแจ้งเตือนแบบ Non-blocking ผ่านบอทของคุณเองโดยไม่ทำให้การล็อกอินช้าลง' ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gls-grid-2">
							<div class="gls-field">
								<label class="gls-label" for="gls-tg-token"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Telegram Bot Token (@BotFather)', 'Telegram Bot Token (จาก @BotFather)' ) ); ?></label>
								<input type="password"
									id="gls-tg-token"
									name="telegram_bot_token"
									class="regular-text gls-input code"
									autocomplete="new-password"
									placeholder="123456789:ABCdefGHIjklMNOpqr..."
									value="<?php echo esc_attr( self::mask_secret_for_input( (string) $settings['telegram_bot_token'] ) ); ?>" />
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-tg-chat"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Telegram Chat ID / Group ID', 'Telegram Chat ID หรือรหัสกลุ่ม' ) ); ?></label>
								<div class="gls-inline-input-btn">
									<input type="text"
										id="gls-tg-chat"
										name="telegram_chat_id"
										class="regular-text gls-input code"
										placeholder="-1001234567890"
										value="<?php echo esc_attr( (string) $settings['telegram_chat_id'] ); ?>" />
									<button type="button" class="button gls-btn" id="gls-test-telegram-btn">
										<span class="dashicons dashicons-email-alt"></span>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Send Test Telegram Alert', 'ส่งข้อความทดสอบ' ) ); ?>
									</button>
								</div>
							</div>
						</div>

						<div id="gls-tg-test-feedback" class="gls-inline-notice" style="display:none;"></div>

						<div class="gls-grid-2">
							<div class="gls-field">
								<label class="gls-switch-row">
									<input type="checkbox" name="alert_on_admin_login" value="1" <?php checked( '1', (string) $settings['alert_on_admin_login'] ); ?> />
									<span class="gls-switch-ui"></span>
									<span class="gls-switch-text">
										<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Alert on Successful Administrator Login', 'แจ้งเตือนเมื่อผู้ดูแลระบบ (Admin) เข้าสู่ระบบสำเร็จ' ) ); ?></strong>
										<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Includes IP address, username, 2FA verification status, browser User-Agent, and time.', 'แจ้ง IP, ชื่อบัญชี, สถานะ 2FA, เบราว์เซอร์ และเวลาที่ล็อกอิน' ) ); ?></small>
									</span>
								</label>
							</div>

							<div class="gls-field">
								<label class="gls-switch-row">
									<input type="checkbox" name="alert_on_lockout" value="1" <?php checked( '1', (string) $settings['alert_on_lockout'] ); ?> />
									<span class="gls-switch-ui"></span>
									<span class="gls-switch-text">
										<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Alert on IP Brute-Force Lockout', 'แจ้งเตือนเมื่อมี IP ถูกล็อกจากความพยายามสุ่มรหัส' ) ); ?></strong>
										<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Notifies you immediately when an attacker IP hits your lockout threshold.', 'แจ้งเตือนทันทีเมื่อบอทหรือผู้ไม่หวังดีสุ่มรหัสจนถูกระบบบล็อก IP' ) ); ?></small>
									</span>
								</label>
							</div>
						</div>

						<hr class="gls-sep" />

						<div class="gls-grid-2">
							<div class="gls-field">
								<label class="gls-switch-row">
									<input type="checkbox" name="email_alerts_enabled" value="1" <?php checked( '1', (string) $settings['email_alerts_enabled'] ); ?> />
									<span class="gls-switch-ui"></span>
									<span class="gls-switch-text">
										<strong><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Also Send Email Security Alerts', 'ส่งอีเมลแจ้งเตือนความปลอดภัยควบคู่ด้วย' ) ); ?></strong>
										<small><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Uses WordPress wp_mail() for the selected events above.', 'ส่งอีเมลแจ้งเตือนตามเงื่อนไขเหตุการณ์ที่เลือกด้านบน' ) ); ?></small>
									</span>
								</label>
							</div>

							<div class="gls-field">
								<label class="gls-label" for="gls-email-recip"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Alert Recipient Email', 'อีเมลผู้รับแจ้งเตือน' ) ); ?></label>
								<input type="email"
									id="gls-email-recip"
									name="email_alerts_recipient"
									class="regular-text gls-input"
									placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>"
									value="<?php echo esc_attr( (string) $settings['email_alerts_recipient'] ); ?>" />
							</div>
						</div>

						<div class="gls-save-bar">
							<button type="submit" class="button gls-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'btn_save_changes', $lang ) ); ?>
							</button>
						</div>
					</div>

					<!-- 1-Click Migration Card -->
					<div class="gls-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-database-import"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( '1-Click Migration from WPS Hide Login & Limit Login Attempts Reloaded', 'ย้ายการตั้งค่าในคลิกเดียวจาก WPS Hide Login & Limit Login Attempts Reloaded' ) ); ?>
						</h2>

						<div class="gls-mig-list">
							<div class="gls-mig-item">
								<div>
									<strong>WPS Hide Login</strong>
									<small><code>whl_page</code></small>
								</div>
								<?php if ( $migration['has_wps_hide'] ) : ?>
									<span class="gls-badge is-green">
										<?php echo esc_html( sprintf( Gawao_Login_Shield_I18n::tr( 'Detected: /%s/', 'ตรวจพบ: /%s/' ), $migration['whl_slug'] ) ); ?>
									</span>
								<?php else : ?>
									<span class="gls-badge is-slate"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Not found in DB', 'ไม่พบข้อมูลเดิม' ) ); ?></span>
								<?php endif; ?>
							</div>

							<div class="gls-mig-item">
								<div>
									<strong>Limit Login Attempts Reloaded</strong>
									<small><code>limit_login_*</code></small>
								</div>
								<?php if ( $migration['has_llar'] ) : ?>
									<span class="gls-badge is-green">
										<?php
										echo esc_html(
											sprintf(
												Gawao_Login_Shield_I18n::tr( 'Detected (%d retries, %d allowlisted IPs)', 'ตรวจพบ (ผิดได้ %d ครั้ง, ยกเว้น %d IP)' ),
												(int) ( $migration['llar_retries'] ? $migration['llar_retries'] : 5 ),
												(int) $migration['llar_allow_cnt']
											)
										);
										?>
									</span>
								<?php else : ?>
									<span class="gls-badge is-slate"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Not found in DB', 'ไม่พบข้อมูลเดิม' ) ); ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div id="gls-migrate-feedback" class="gls-inline-notice" style="display:none;"></div>

						<div style="margin-top:14px;">
							<button type="button" class="button gls-btn" id="gls-migrate-btn" <?php disabled( ! $migration['has_any'] ); ?>>
								<span class="dashicons dashicons-download"></span>
								<?php echo esc_html( Gawao_Login_Shield_I18n::tr( '1-Click Import Legacy Settings', 'นำเข้าการตั้งค่าเดิมในคลิกเดียว' ) ); ?>
							</button>
						</div>
					</div>

					<!-- Emergency wp-config.php Recovery Snippet Card -->
					<div class="gls-card gls-recovery-card">
						<h2 class="gls-card-title">
							<span class="dashicons dashicons-sos"></span>
							<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Emergency wp-config.php Recovery Snippet (Lost Phone / 2FA Bypass)', 'โค้ดกู้คืนฉุกเฉินผ่าน wp-config.php (กรณีทำมือถือหาย หรือลืม URL ล็อกอิน)' ) ); ?>
						</h2>
						<p class="gls-help" style="margin-top:0;">
							<?php
							echo esc_html(
								Gawao_Login_Shield_I18n::tr(
									'If you ever lose your Authenticator phone and backup codes, paste this single line into wp-config.php via SFTP/Hosting File Manager to temporarily bypass Custom Login URL, IP Lockout, Turnstile, and 2FA:',
									'หากคุณทำโทรศัพท์หายและไม่มีรหัสสำรอง สามารถวางโค้ดบรรทัดนี้ลงในไฟล์ wp-config.php ผ่าน SFTP/โฮสติ้ง เพื่อข้ามการซ่อน URL, บล็อก IP, Turnstile และ 2FA ชั่วคราวได้ทันที:'
								)
							);
							?>
						</p>
						<div class="gls-code-copy-row">
							<code id="gls-recovery-snippet">define( 'GAWAO_LOGIN_SHIELD_BYPASS', true );</code>
							<button type="button" class="button gls-btn gls-copy-btn" data-copy-target="#gls-recovery-snippet">
								<span class="dashicons dashicons-clipboard"></span>
								<span><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Copy Snippet', 'คัดลอกโค้ด' ) ); ?></span>
							</button>
						</div>
					</div>
				</div>
			</form>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Login Shield &amp; 2FA v<?php echo esc_html( GAWAO_LOGIN_SHIELD_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}
}
