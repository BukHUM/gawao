<?php
/**
 * Gawao Cookie Consent (GDPR, PDPA & Consent Mode v2) — 6-Tab Gawao Suite Admin Dashboard
 *
 * Tabs:
 *   1. framework  — Legal Mode (PDPA/GDPR/CCPA/GPC), Google Consent Mode v2, Microsoft UET & Policy Version
 *   2. design     — Layout, Theme, Brand Color, Equal-Prominence Reject & 9-Language Copy Editor
 *   3. scanner    — 1-Click Live Cookie/Script Scanner, 19-Service Blocker Rules & Cookie Inventory Table
 *   4. logs       — Anonymized Proof-of-Consent Analytics, Receipt UUID Search & 1-Click CSV Audit Export
 *   5. dsar       — Data Controller & DPO Profile, DSAR Queue (30-Day Statutory SLA) & Shortcodes
 *   6. migration  — 1-Click CookieYes / Complianz / Moove Importer & Clean Uninstall
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_Admin {

	/**
	 * Whether settings were saved on the current POST request.
	 *
	 * @var bool
	 */
	private static $just_saved = false;

	/**
	 * Active tab slug after save.
	 *
	 * @var string
	 */
	private static $saved_tab = 'framework';

	/**
	 * Boot admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( __CLASS__, 'handle_post_and_exports' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_gawao_cookie_run_scan', array( __CLASS__, 'ajax_run_live_scan' ) );
		add_action( 'wp_ajax_gawao_cookie_update_dsar', array( __CLASS__, 'ajax_update_dsar_status' ) );
	}

	/**
	 * Enqueue admin CSS & JS only on our plugin page.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-cookie-consent' ) ) {
			return;
		}

		wp_enqueue_style(
			'gawao-cookie-admin',
			GAWAO_COOKIE_URL . 'assets/css/cookie-admin.css',
			array(),
			GAWAO_COOKIE_VERSION
		);

		wp_enqueue_script(
			'gawao-cookie-admin',
			GAWAO_COOKIE_URL . 'assets/js/cookie-admin.js',
			array(),
			GAWAO_COOKIE_VERSION,
			true
		);

		wp_localize_script(
			'gawao-cookie-admin',
			'gawaoCookieAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'gawao_cookie_admin_nonce' ),
				'dictionaries' => Gawao_Cookie_I18n::get_all_frontend_dictionaries(),
				'adminLang'    => Gawao_Cookie_I18n::detect_admin_lang(),
			)
		);
	}

	/**
	 * Guard CSV cells against spreadsheet formula injection.
	 *
	 * @param string $value Raw cell text.
	 * @return string
	 */
	private static function safe_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Handle settings POST save and Proof-of-Consent CSV export.
	 *
	 * @return void
	 */
	public static function handle_post_and_exports() {
		// 1. 1-Click Proof-of-Consent CSV Audit Export
		if ( isset( $_GET['gawao_cookie_export_csv'] ) && '1' === $_GET['gawao_cookie_export_csv'] ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Unauthorized', 403 );
			}
			check_admin_referer( 'gawao_cookie_export_csv' );

			global $wpdb;
			$table = Gawao_Cookie_DB::logs_table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 10000", ARRAY_A );

			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="gawao-proof-of-consent-' . gmdate( 'Y-m-d' ) . '.csv"' );

			$out = fopen( 'php://output', 'w' );
			if ( $out ) {
				// UTF-8 BOM so Excel displays Thai / CJK cleanly
				fwrite( $out, "\xEF\xBB\xBF" );
				fputcsv(
					$out,
					array( 'ID', 'Consent_Receipt_UUID', 'Action', 'Categories_JSON', 'Policy_Version', 'Language', 'Country', 'Anonymized_IP', 'Browser_OS', 'GPC_Signal', 'Timestamp_UTC' )
				);
				if ( is_array( $rows ) ) {
					foreach ( $rows as $r ) {
						fputcsv(
							$out,
							array(
								(int) $r['id'],
								self::safe_csv_cell( $r['consent_id'] ),
								self::safe_csv_cell( $r['action_type'] ),
								self::safe_csv_cell( $r['categories_json'] ),
								self::safe_csv_cell( $r['policy_version'] ),
								self::safe_csv_cell( $r['banner_lang'] ),
								self::safe_csv_cell( $r['country_code'] ),
								self::safe_csv_cell( $r['ip_masked'] ),
								self::safe_csv_cell( $r['ua_family'] ),
								(int) $r['gpc_signal'],
								self::safe_csv_cell( $r['created_at'] ),
							)
						);
					}
				}
				fclose( $out );
			}
			exit;
		}

		// 2. Main Settings Save
		if ( empty( $_POST['gawao_cookie_consent_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gawao_cookie_consent_save', 'gawao_cookie_consent_nonce' );

		$valid_tabs = array( 'framework', 'design', 'scanner', 'logs', 'dsar', 'migration' );
		$tab        = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( $_POST['active_tab'] ) ) : 'framework';
		if ( ! in_array( $tab, $valid_tabs, true ) ) {
			$tab = 'framework';
		}
		self::$saved_tab = $tab;

		$current = Gawao_Cookie_Consent::get_settings();

		// Legal Framework & Consent Mode v2
		$mode = isset( $_POST['compliance_mode'] ) ? sanitize_key( wp_unslash( $_POST['compliance_mode'] ) ) : 'gdpr_pdpa';
		if ( ! in_array( $mode, array( 'gdpr_pdpa', 'ccpa_optout', 'notice_only' ), true ) ) {
			$mode = 'gdpr_pdpa';
		}

		$policy_ver = isset( $_POST['policy_version'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['policy_version'] ) ) ) : '1.0';
		if ( '' === $policy_ver ) {
			$policy_ver = '1.0';
		}
		if ( ! empty( $_POST['bump_policy_version'] ) ) {
			$parts = explode( '.', $policy_ver );
			if ( count( $parts ) >= 2 && is_numeric( $parts[1] ) ) {
				$parts[1]   = (string) ( (int) $parts[1] + 1 );
				$policy_ver = implode( '.', $parts );
			} else {
				$policy_ver .= '.1';
			}
		}

		// Design & Layout
		$layout = isset( $_POST['layout_type'] ) ? sanitize_key( wp_unslash( $_POST['layout_type'] ) ) : 'card';
		if ( ! in_array( $layout, array( 'card', 'bar', 'modal' ), true ) ) {
			$layout = 'card';
		}

		$pos = isset( $_POST['banner_position'] ) ? sanitize_key( wp_unslash( $_POST['banner_position'] ) ) : 'bottom-left';
		if ( ! in_array( $pos, array( 'bottom-left', 'bottom-right', 'bottom-bar', 'top-bar', 'center' ), true ) ) {
			$pos = 'bottom-left';
		}

		$theme = isset( $_POST['theme_mode'] ) ? sanitize_key( wp_unslash( $_POST['theme_mode'] ) ) : 'auto';
		if ( ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$theme = 'auto';
		}

		$color = isset( $_POST['primary_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['primary_color'] ) ) : '#1a73e8';
		if ( ! $color ) {
			$color = '#1a73e8';
		}

		$revisit_pos = isset( $_POST['revisit_pill_position'] ) ? sanitize_key( wp_unslash( $_POST['revisit_pill_position'] ) ) : 'bottom-left';
		if ( ! in_array( $revisit_pos, array( 'bottom-left', 'bottom-right' ), true ) ) {
			$revisit_pos = 'bottom-left';
		}

		$lang_mode = isset( $_POST['lang_mode'] ) && 'custom' === $_POST['lang_mode'] ? 'custom' : 'auto';
		$custom_copy = isset( $current['custom_copy'] ) && is_array( $current['custom_copy'] ) ? $current['custom_copy'] : array();
		if ( isset( $_POST['custom_copy_default'] ) && is_array( $_POST['custom_copy_default'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_cc = wp_unslash( $_POST['custom_copy_default'] );
			$clean_cc = array();
			foreach ( array( 'banner_title', 'banner_desc', 'btn_accept_all', 'btn_reject_all', 'btn_customize' ) as $ck ) {
				if ( isset( $raw_cc[ $ck ] ) ) {
					$clean_cc[ $ck ] = sanitize_textarea_field( (string) $raw_cc[ $ck ] );
				}
			}
			$custom_copy['default'] = $clean_cc;
		}

		// Blocked Services whitelist
		$catalog_keys = array_keys( Gawao_Cookie_Scanner::get_service_catalog() );
		$raw_svcs     = isset( $_POST['blocked_services'] ) && is_array( $_POST['blocked_services'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['blocked_services'] ) )
			: array();
		$blocked_svcs = array_values( array_intersect( $raw_svcs, $catalog_keys ) );

		// Cookie Inventory Table Save
		if ( isset( $_POST['inv_name'] ) && is_array( $_POST['inv_name'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$names     = wp_unslash( $_POST['inv_name'] );
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$providers = isset( $_POST['inv_provider'] ) && is_array( $_POST['inv_provider'] ) ? wp_unslash( $_POST['inv_provider'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$cats      = isset( $_POST['inv_category'] ) && is_array( $_POST['inv_category'] ) ? wp_unslash( $_POST['inv_category'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$types     = isset( $_POST['inv_type'] ) && is_array( $_POST['inv_type'] ) ? wp_unslash( $_POST['inv_type'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$durations = isset( $_POST['inv_duration'] ) && is_array( $_POST['inv_duration'] ) ? wp_unslash( $_POST['inv_duration'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$purp_en   = isset( $_POST['inv_purpose_en'] ) && is_array( $_POST['inv_purpose_en'] ) ? wp_unslash( $_POST['inv_purpose_en'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$purp_th   = isset( $_POST['inv_purpose_th'] ) && is_array( $_POST['inv_purpose_th'] ) ? wp_unslash( $_POST['inv_purpose_th'] ) : array();

			$new_inv = array();
			foreach ( $names as $idx => $nm ) {
				$nm_clean = trim( sanitize_text_field( (string) $nm ) );
				if ( '' === $nm_clean ) {
					continue;
				}
				$cat_val = isset( $cats[ $idx ] ) ? sanitize_key( (string) $cats[ $idx ] ) : 'functional';
				if ( ! in_array( $cat_val, array( 'necessary', 'functional', 'analytics', 'marketing' ), true ) ) {
					$cat_val = 'functional';
				}
				$new_inv[] = array(
					'name'       => $nm_clean,
					'provider'   => isset( $providers[ $idx ] ) ? sanitize_text_field( (string) $providers[ $idx ] ) : '',
					'category'   => $cat_val,
					'type'       => isset( $types[ $idx ] ) ? sanitize_text_field( (string) $types[ $idx ] ) : 'HTTP Cookie',
					'duration'   => isset( $durations[ $idx ] ) ? sanitize_text_field( (string) $durations[ $idx ] ) : '',
					'purpose_en' => isset( $purp_en[ $idx ] ) ? sanitize_textarea_field( (string) $purp_en[ $idx ] ) : '',
					'purpose_th' => isset( $purp_th[ $idx ] ) ? sanitize_textarea_field( (string) $purp_th[ $idx ] ) : '',
				);
			}
			if ( ! empty( $new_inv ) ) {
				Gawao_Cookie_Consent::update_cookie_inventory( $new_inv );
			}
		}

		$new_settings = array(
			'banner_enabled'          => ! empty( $_POST['banner_enabled'] ) ? '1' : '0',
			'compliance_mode'         => $mode,
			'respect_gpc'             => ! empty( $_POST['respect_gpc'] ) ? '1' : '0',
			'respect_dnt'             => ! empty( $_POST['respect_dnt'] ) ? '1' : '0',
			'hide_for_admins'         => ! empty( $_POST['hide_for_admins'] ) ? '1' : '0',
			'hide_for_bots'           => ! empty( $_POST['hide_for_bots'] ) ? '1' : '0',
			'consent_expiry_days'     => max( 1, min( 730, isset( $_POST['consent_expiry_days'] ) ? absint( wp_unslash( $_POST['consent_expiry_days'] ) ) : 180 ) ),
			'policy_version'          => substr( $policy_ver, 0, 20 ),
			'mirror_js_cookie'        => ! empty( $_POST['mirror_js_cookie'] ) ? '1' : '0',
			'reload_on_revoke'        => ! empty( $_POST['reload_on_revoke'] ) ? '1' : '0',
			'shred_cookies_on_revoke' => ! empty( $_POST['shred_cookies_on_revoke'] ) ? '1' : '0',

			'gcm_enabled'             => ! empty( $_POST['gcm_enabled'] ) ? '1' : '0',
			'gcm_ads_data_redaction'  => ! empty( $_POST['gcm_ads_data_redaction'] ) ? '1' : '0',
			'gcm_url_passthrough'     => ! empty( $_POST['gcm_url_passthrough'] ) ? '1' : '0',
			'gcm_wait_for_update'     => max( 0, min( 3000, isset( $_POST['gcm_wait_for_update'] ) ? absint( wp_unslash( $_POST['gcm_wait_for_update'] ) ) : 500 ) ),
			'uet_consent_enabled'     => ! empty( $_POST['uet_consent_enabled'] ) ? '1' : '0',
			'wp_consent_api_bridge'   => ! empty( $_POST['wp_consent_api_bridge'] ) ? '1' : '0',

			'layout_type'             => $layout,
			'banner_position'         => $pos,
			'theme_mode'              => $theme,
			'primary_color'           => $color,
			'equal_reject_button'     => ! empty( $_POST['equal_reject_button'] ) ? '1' : '0',
			'show_category_pills'     => ! empty( $_POST['show_category_pills'] ) ? '1' : '0',
			'revisit_pill_enabled'    => ! empty( $_POST['revisit_pill_enabled'] ) ? '1' : '0',
			'revisit_pill_position'   => $revisit_pos,
			'revisit_pill_text_on'    => ! empty( $_POST['revisit_pill_text_on'] ) ? '1' : '0',
			'privacy_policy_page_id'  => isset( $_POST['privacy_policy_page_id'] ) ? absint( wp_unslash( $_POST['privacy_policy_page_id'] ) ) : 0,
			'cookie_policy_url'       => isset( $_POST['cookie_policy_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['cookie_policy_url'] ) ) ) : '',
			'lang_mode'               => $lang_mode,
			'custom_copy'             => $custom_copy,

			'script_blocker_enabled'  => ! empty( $_POST['script_blocker_enabled'] ) ? '1' : '0',
			'iframe_blocker_enabled'  => ! empty( $_POST['iframe_blocker_enabled'] ) ? '1' : '0',
			'blocked_services'        => $blocked_svcs,
			'custom_block_rules'      => isset( $_POST['custom_block_rules'] ) ? sanitize_textarea_field( wp_unslash( $_POST['custom_block_rules'] ) ) : '',

			'consent_log_enabled'     => ! empty( $_POST['consent_log_enabled'] ) ? '1' : '0',
			'log_retention_days'      => max( 30, min( 1825, isset( $_POST['log_retention_days'] ) ? absint( wp_unslash( $_POST['log_retention_days'] ) ) : 365 ) ),

			'controller_name'         => isset( $_POST['controller_name'] ) ? sanitize_text_field( wp_unslash( $_POST['controller_name'] ) ) : '',
			'controller_address'      => isset( $_POST['controller_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['controller_address'] ) ) : '',
			'dpo_name'                => isset( $_POST['dpo_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dpo_name'] ) ) : '',
			'dpo_email'               => isset( $_POST['dpo_email'] ) ? sanitize_email( wp_unslash( $_POST['dpo_email'] ) ) : '',
			'dpo_phone'               => isset( $_POST['dpo_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['dpo_phone'] ) ) : '',
			'dsar_enabled'            => ! empty( $_POST['dsar_enabled'] ) ? '1' : '0',
			'dsar_wp_core_bridge'     => ! empty( $_POST['dsar_wp_core_bridge'] ) ? '1' : '0',
			'dsar_sla_days'           => max( 7, min( 90, isset( $_POST['dsar_sla_days'] ) ? absint( wp_unslash( $_POST['dsar_sla_days'] ) ) : 30 ) ),
			'dsar_email_notify'       => ! empty( $_POST['dsar_email_notify'] ) ? '1' : '0',
			'dsar_telegram_enabled'   => ! empty( $_POST['dsar_telegram_enabled'] ) ? '1' : '0',
			'dsar_telegram_bot_token' => isset( $_POST['dsar_telegram_bot_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dsar_telegram_bot_token'] ) ) ) : '',
			'dsar_telegram_chat_id'   => isset( $_POST['dsar_telegram_chat_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dsar_telegram_chat_id'] ) ) ) : '',

			'legacy_shortcodes'       => ! empty( $_POST['legacy_shortcodes'] ) ? '1' : '0',
			'delete_on_uninstall'     => ! empty( $_POST['delete_on_uninstall'] ) ? '1' : '0',
		);

		Gawao_Cookie_Consent::update_settings( $new_settings );
		self::$just_saved = true;
	}

	/**
	 * AJAX: Run 1-Click Self-Hosted Cookie & Script Scanner.
	 *
	 * @return void
	 */
	public static function ajax_run_live_scan() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gawao_cookie_admin_nonce', 'nonce' );

		$report = Gawao_Cookie_Scanner::run_live_scan( true );
		wp_send_json_success(
			array(
				'report'    => $report,
				'inventory' => Gawao_Cookie_Consent::get_cookie_inventory(),
			)
		);
	}

	/**
	 * AJAX: Update DSAR Request Status & DPO Notes.
	 *
	 * @return void
	 */
	public static function ajax_update_dsar_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gawao_cookie_admin_nonce', 'nonce' );

		$id     = isset( $_POST['dsar_id'] ) ? absint( wp_unslash( $_POST['dsar_id'] ) ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'pending';
		$notes  = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		$ok = Gawao_Cookie_DB::update_dsar_status( $id, $status, $notes );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'Update failed' ), 400 );
		}
		wp_send_json_success( array( 'status' => $status ) );
	}

	/**
	 * Render 6-Tab Gawao Suite Admin Page.
	 *
	 * @return void
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		Gawao_Cookie_DB::maybe_install_tables();

		$settings   = Gawao_Cookie_Consent::get_settings();
		$lang       = Gawao_Cookie_I18n::detect_admin_lang();
		$is_th      = ( 'th' === $lang );
		$supported  = Gawao_Cookie_I18n::get_supported_languages();
		$catalog    = Gawao_Cookie_Scanner::get_service_catalog();
		$inventory  = Gawao_Cookie_Consent::get_cookie_inventory();
		$last_scan  = get_option( Gawao_Cookie_Scanner::LAST_SCAN_OPTION, array() );
		$mig_status = Gawao_Cookie_Migrator::get_migration_status();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$req_tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$active_tab = self::$just_saved ? self::$saved_tab : ( in_array( $req_tab, array( 'framework', 'design', 'scanner', 'logs', 'dsar', 'migration' ), true ) ? $req_tab : 'framework' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$receipt_q  = isset( $_GET['receipt_q'] ) ? sanitize_text_field( wp_unslash( $_GET['receipt_q'] ) ) : '';
		if ( '' !== $receipt_q && ! self::$just_saved ) {
			$active_tab = 'logs';
		}

		$log_bundle = Gawao_Cookie_DB::get_consent_analytics_and_logs( $receipt_q, 40 );
		$stats      = $log_bundle['stats'];
		$log_rows   = $log_bundle['rows'];

		$dsar_rows  = Gawao_Cookie_DB::get_dsar_requests( 60 );
		$open_dsar  = Gawao_Cookie_DB::count_open_dsar_requests();
		$dsar_types = Gawao_Cookie_I18n::get_dsar_request_types( $lang );

		$prev_lang  = Gawao_Cookie_I18n::detect_frontend_lang();
		$prev_str   = Gawao_Cookie_I18n::get_frontend_strings( $prev_lang );
		$cc_def     = isset( $settings['custom_copy']['default'] ) && is_array( $settings['custom_copy']['default'] ) ? $settings['custom_copy']['default'] : array();

		$csv_url    = wp_nonce_url(
			admin_url( 'admin.php?page=gawao-cookie-consent&gawao_cookie_export_csv=1' ),
			'gawao_cookie_export_csv'
		);

		$accept_rate = $stats['total'] > 0 ? round( ( ( $stats['accept_all'] + $stats['custom'] ) / $stats['total'] ) * 100, 1 ) : 0;
		?>
		<div class="wrap gawao-cc-admin-wrap">
			<!-- Header Card -->
			<div class="gawao-cc-header">
				<div class="gawao-cc-header-left">
					<div class="gawao-cc-logo">
						<span class="dashicons dashicons-shield-alt"></span>
					</div>
					<div>
						<h1>
							<span>Gawao Cookie Consent (GDPR &amp; PDPA)</span>
							<span class="gawao-cc-pill">v<?php echo esc_html( GAWAO_COOKIE_VERSION ); ?></span>
							<span class="gawao-cc-pill is-green"><?php echo esc_html( $is_th ? 'PDPA ไทย + EU GDPR + Consent Mode v2' : 'Thailand PDPA · EU GDPR · Consent Mode v2' ); ?></span>
							<span class="gawao-cc-pill is-slate"><?php echo esc_html( $is_th ? '0 PHP Guest Cookies · CF=HIT 100%' : '0 Guest Cookies · Cloudflare CF=HIT Safe' ); ?></span>
						</h1>
						<p class="gawao-cc-sub"><?php echo esc_html( Gawao_Cookie_I18n::admin_t( 'page_subtitle', $lang ) ); ?></p>
					</div>
				</div>
			</div>

			<?php if ( self::$just_saved ) : ?>
				<div class="gawao-cc-toast">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_Cookie_I18n::admin_t( 'notice_saved', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- 6-Tab Navigation -->
			<div class="gawao-cc-tabs" role="tablist">
				<button type="button" class="gawao-cc-tab <?php echo 'framework' === $active_tab ? 'is-active' : ''; ?>" data-tab="framework">
					<span class="dashicons dashicons-privacy"></span>
					<span><?php echo esc_html( $is_th ? 'กฎหมาย & Consent Mode v2' : 'Law & Consent Mode v2' ); ?></span>
				</button>
				<button type="button" class="gawao-cc-tab <?php echo 'design' === $active_tab ? 'is-active' : ''; ?>" data-tab="design">
					<span class="dashicons dashicons-art"></span>
					<span><?php echo esc_html( $is_th ? 'ดีไซน์ & ข้อความ 9 ภาษา' : 'Design & 9-Lang Copy' ); ?></span>
				</button>
				<button type="button" class="gawao-cc-tab <?php echo 'scanner' === $active_tab ? 'is-active' : ''; ?>" data-tab="scanner">
					<span class="dashicons dashicons-search"></span>
					<span><?php echo esc_html( $is_th ? 'สแกนคุกกี้ & บล็อกสคริปต์' : 'Scanner & Script Blocker' ); ?></span>
				</button>
				<button type="button" class="gawao-cc-tab <?php echo 'logs' === $active_tab ? 'is-active' : ''; ?>" data-tab="logs">
					<span class="dashicons dashicons-clipboard"></span>
					<span><?php echo esc_html( $is_th ? 'บันทึกหลักฐาน (Consent Logs)' : 'Proof-of-Consent Logs' ); ?></span>
				</button>
				<button type="button" class="gawao-cc-tab <?php echo 'dsar' === $active_tab ? 'is-active' : ''; ?>" data-tab="dsar">
					<span class="dashicons dashicons-id-alt"></span>
					<span><?php echo esc_html( $is_th ? 'คำร้องเจ้าของข้อมูล (DSAR & DPO)' : 'DSAR Rights & DPO' ); ?></span>
					<?php if ( $open_dsar > 0 ) : ?>
						<span class="gawao-cc-tab-badge"><?php echo (int) $open_dsar; ?></span>
					<?php endif; ?>
				</button>
				<button type="button" class="gawao-cc-tab <?php echo 'migration' === $active_tab ? 'is-active' : ''; ?>" data-tab="migration">
					<span class="dashicons dashicons-database-import"></span>
					<span><?php echo esc_html( $is_th ? 'ย้ายค่าย & เครื่องมือ' : 'Migration & Tools' ); ?></span>
				</button>
			</div>

			<form method="post" action="" id="gawao-cc-admin-form">
				<?php wp_nonce_field( 'gawao_cookie_consent_save', 'gawao_cookie_consent_nonce' ); ?>
				<input type="hidden" name="gawao_cookie_consent_submit" value="1" />
				<input type="hidden" name="active_tab" id="gawao-cc-active-tab" value="<?php echo esc_attr( $active_tab ); ?>" />

				<div class="gawao-cc-grid">
					<!-- LEFT COLUMN -->
					<div class="gawao-cc-main">

						<!-- ================= TAB 1: LEGAL FRAMEWORK & CONSENT MODE V2 ================= -->
						<div class="gawao-cc-pane <?php echo 'framework' === $active_tab ? 'is-active' : ''; ?>" data-pane="framework">
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-shield"></span>
									<?php echo esc_html( $is_th ? 'มาตรฐานกฎหมายคุ้มครองข้อมูลส่วนบุคคล (PDPA / GDPR / CCPA)' : 'Privacy Jurisdiction & Prior-Consent Enforcement' ); ?>
								</h2>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="banner_enabled" value="1" <?php checked( '1', (string) $settings['banner_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เปิดใช้งานแบนเนอร์ขอความยินยอมคุกกี้และตัวบล็อกสคริปต์หน้าบ้าน' : 'Enable Frontend Cookie Consent Banner & Script Shield' ); ?></strong>
										<small><?php echo esc_html( $is_th ? 'ทำงานบน localStorage ฝั่งเบราว์เซอร์ 100% — ไม่สร้าง PHP Set-Cookie กวน Cloudflare Super Page Cache' : '100% client-side localStorage state — emits 0 PHP Set-Cookie headers so Cloudflare Edge Cache stays 100% HIT.' ); ?></small>
									</span>
								</label>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'โหมดบังคับใช้ตามกฎหมาย' : 'Legal Compliance Framework' ); ?></label>
										<select name="compliance_mode" class="gawao-cc-select">
											<option value="gdpr_pdpa" <?php selected( 'gdpr_pdpa', $settings['compliance_mode'] ); ?>>
												<?php echo esc_html( $is_th ? 'เข้มงวด: พ.ร.บ. PDPA ไทย + EU/UK GDPR (บล็อกก่อนได้รับความยินยอม)' : 'Strict Prior Opt-In: Thailand PDPA + EU/UK GDPR (Recommended)' ); ?>
											</option>
											<option value="ccpa_optout" <?php selected( 'ccpa_optout', $settings['compliance_mode'] ); ?>>
												<?php echo esc_html( $is_th ? 'US CCPA / CPRA Opt-Out (อนุญาตเริ่มต้น + ปุ่มปฏิเสธ/ห้ามขายข้อมูล)' : 'US CCPA / CPRA Opt-Out (Allow until Opt-Out / GPC)' ); ?>
											</option>
											<option value="notice_only" <?php selected( 'notice_only', $settings['compliance_mode'] ); ?>>
												<?php echo esc_html( $is_th ? 'แจ้งเพื่อทราบอย่างเดียว (ไม่บล็อกสคริปต์)' : 'Informational Banner Only (No Script Blocking)' ); ?>
											</option>
										</select>
									</div>

									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'อายุความยินยอม (วัน)' : 'Consent Expiry (Days)' ); ?></label>
										<input type="number" name="consent_expiry_days" min="1" max="730" class="gawao-cc-input" value="<?php echo (int) $settings['consent_expiry_days']; ?>" />
										<p class="gawao-cc-hint"><?php echo esc_html( $is_th ? 'แนะนำ 180 วัน (6 เดือน) ตามแนวปฏิบัติ CNIL / PDPC' : 'Recommended: 180 days (6 months) per EU CNIL & Thailand PDPC best practices.' ); ?></p>
									</div>
								</div>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'เวอร์ชันนโยบายคุกกี้ (Policy Version)' : 'Active Policy Version' ); ?></label>
										<div class="gawao-cc-inline-row">
											<input type="text" name="policy_version" class="gawao-cc-input" style="max-width:130px;" value="<?php echo esc_attr( (string) $settings['policy_version'] ); ?>" />
											<button type="submit" name="bump_policy_version" value="1" class="button">
												<span class="dashicons dashicons-update" style="vertical-align:middle;"></span>
												<?php echo esc_html( $is_th ? '+ อัปเวอร์ชันเพื่อขอความยินยอมใหม่ทั้งหมด' : '+ Bump Version (Re-prompt Visitors)' ); ?>
											</button>
										</div>
										<p class="gawao-cc-hint"><?php echo esc_html( $is_th ? 'เมื่อปรับเลขเวอร์ชัน ผู้ชมเดิมที่เคยกดยินยอมในเวอร์ชันเก่าจะเห็นแบนเนอร์เพื่อขอความยินยอมใหม่อัตโนมัติ' : 'Incrementing Policy Version automatically re-prompts returning visitors whose stored consent was under an older policy.' ); ?></p>
									</div>
								</div>

								<hr class="gawao-cc-sep" />

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="respect_gpc" value="1" <?php checked( '1', (string) $settings['respect_gpc'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เคารพสัญญาณเบราว์เซอร์ Global Privacy Control (GPC) อัตโนมัติ' : 'Automatically Honor Browser Global Privacy Control (GPC)' ); ?></strong>
										<small><?php echo esc_html( $is_th ? 'หากเบราว์เซอร์ส่ง navigator.globalPrivacyControl = true ระบบจะปิดคุกกี้ติดตามให้อัตโนมัติโดยไม่เด้งแบนเนอร์รบกวน' : 'Automatically opts out non-essential tracking without banner nagging when navigator.globalPrivacyControl is true.' ); ?></small>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="shred_cookies_on_revoke" value="1" <?php checked( '1', (string) $settings['shred_cookies_on_revoke'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'ทำลายคุกกี้ติดตามทันทีเมื่อผู้ใช้ถอนความยินยอม (Active Cookie Shredder)' : 'Active First-Party Cookie Shredder on Consent Withdrawal' ); ?></strong>
										<small><?php echo esc_html( $is_th ? 'ลบคุกกี้ _ga, _gid, _fbp, _ttp, _gcl_au, __lt__ ทันทีที่ผู้ใช้กดปฏิเสธหรือถอนความยินยอม (ตาม PDPA ม.19 & GDPR Art. 7(3))' : 'Immediately expires _ga, _gid, _fbp, _ttp, _gcl_au, __lt__, and Clarity/Hotjar cookies across paths/domains on revocation.' ); ?></small>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="hide_for_bots" value="1" <?php checked( '1', (string) $settings['hide_for_bots'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'ซ่อนแบนเนอร์สำหรับบอท Search Engine (SEO & Core Web Vitals Safe)' : 'Bypass Overlay for Search Engine Crawlers (Googlebot / Bingbot / Lighthouse)' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="hide_for_admins" value="1" <?php checked( '1', (string) $settings['hide_for_admins'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'ซ่อนแบนเนอร์สำหรับผู้ดูแลระบบที่ล็อกอินอยู่' : 'Hide Banner for Logged-In Administrators' ); ?></strong>
									</span>
								</label>
							</div>

							<!-- Google Consent Mode v2 & Microsoft UET Card -->
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-chart-area"></span>
									<?php echo esc_html( $is_th ? 'Google Consent Mode v2, Microsoft UET & WP Consent API' : 'Google Consent Mode v2, Microsoft UET & WP Consent API' ); ?>
								</h2>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="gcm_enabled" value="1" <?php checked( '1', (string) $settings['gcm_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เปิดใช้ Google Consent Mode v2 เต็มรูปแบบ (ครบทั้ง 7 สัญญาณที่ wp_head ลำดับที่ 1)' : 'Enable Google Consent Mode v2 (All 7 Signals injected at wp_head Priority 1)' ); ?></strong>
										<small><code>ad_storage</code>, <code>ad_user_data</code>, <code>ad_personalization</code>, <code>analytics_storage</code>, <code>functionality_storage</code>, <code>personalization_storage</code>, <code>security_storage</code></small>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="gcm_ads_data_redaction" value="1" <?php checked( '1', (string) $settings['gcm_ads_data_redaction'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เปิด ads_data_redaction เมื่อผู้ใช้ปฏิเสธคุกกี้การตลาด' : 'Enable Google ads_data_redaction when Marketing is denied' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="gcm_url_passthrough" value="1" <?php checked( '1', (string) $settings['gcm_url_passthrough'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เปิด url_passthrough (ส่งต่อพารามิเตอร์ gclid/dclid ผ่านลิงก์โดยไม่ใช้คุกกี้)' : 'Enable Google url_passthrough (cookieless ad click attribution across links)' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="uet_consent_enabled" value="1" <?php checked( '1', (string) $settings['uet_consent_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'ส่งสัญญาณ Microsoft UET Consent Mode (Bing Ads)' : 'Enable Microsoft UET Consent Mode Signal' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="wp_consent_api_bridge" value="1" <?php checked( '1', (string) $settings['wp_consent_api_bridge'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เชื่อมต่อกับ WordPress Consent API (wp_set_consent)' : 'Bridge with WordPress Consent API (wp_set_consent)' ); ?></strong>
									</span>
								</label>
							</div>
						</div>

						<!-- ================= TAB 2: DESIGN & 9-LANGUAGE COPY ================= -->
						<div class="gawao-cc-pane <?php echo 'design' === $active_tab ? 'is-active' : ''; ?>" data-pane="design">
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-art"></span>
									<?php echo esc_html( $is_th ? 'รูปแบบการจัดวาง สีแบรนด์ และหลักการปลอด Dark-Pattern (EDPB / PDPC)' : 'Banner Layout, Theme & Anti-Dark-Pattern Controls' ); ?>
								</h2>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'รูปแบบแบนเนอร์' : 'Banner Layout Style' ); ?></label>
										<select name="layout_type" id="gcc-layout-type" class="gawao-cc-select">
											<option value="card" <?php selected( 'card', $settings['layout_type'] ); ?>><?php echo esc_html( $is_th ? 'การ์ดลอยมุมจอ (Floating Card — ไม่บังบทความ)' : 'Floating Corner Card (Modern & Non-Intrusive)' ); ?></option>
											<option value="bar" <?php selected( 'bar', $settings['layout_type'] ); ?>><?php echo esc_html( $is_th ? 'แถบเต็มความกว้าง (Full-Width Bar)' : 'Full-Width Bottom / Top Bar' ); ?></option>
											<option value="modal" <?php selected( 'modal', $settings['layout_type'] ); ?>><?php echo esc_html( $is_th ? 'หน้าต่างกลางจอพร้อมฉากหลังเบลอ (Centered Modal)' : 'Centered Compliance Modal with Backdrop' ); ?></option>
										</select>
									</div>

									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'ตำแหน่งแบนเนอร์' : 'Position' ); ?></label>
										<select name="banner_position" id="gcc-banner-pos" class="gawao-cc-select">
											<option value="bottom-left" <?php selected( 'bottom-left', $settings['banner_position'] ); ?>><?php echo esc_html( $is_th ? 'มุมซ้ายล่าง (Bottom-Left)' : 'Bottom-Left' ); ?></option>
											<option value="bottom-right" <?php selected( 'bottom-right', $settings['banner_position'] ); ?>><?php echo esc_html( $is_th ? 'มุมขวาล่าง (Bottom-Right)' : 'Bottom-Right' ); ?></option>
											<option value="bottom-bar" <?php selected( 'bottom-bar', $settings['banner_position'] ); ?>><?php echo esc_html( $is_th ? 'แถบล่างสุด (Bottom Bar)' : 'Bottom Full Bar' ); ?></option>
											<option value="top-bar" <?php selected( 'top-bar', $settings['banner_position'] ); ?>><?php echo esc_html( $is_th ? 'แถบบนสุด (Top Bar)' : 'Top Full Bar' ); ?></option>
											<option value="center" <?php selected( 'center', $settings['banner_position'] ); ?>><?php echo esc_html( $is_th ? 'กึ่งกลางหน้าจอ (Center)' : 'Center Screen' ); ?></option>
										</select>
									</div>
								</div>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'โหมดสี (Theme)' : 'Color Theme' ); ?></label>
										<select name="theme_mode" id="gcc-theme-mode" class="gawao-cc-select">
											<option value="auto" <?php selected( 'auto', $settings['theme_mode'] ); ?>><?php echo esc_html( $is_th ? 'อัตโนมัติ (ปรับตามโหมดมืด/สว่างของ Gawao Theme & OS)' : 'Auto (Syncs with Gawao Dark Mode & OS)' ); ?></option>
											<option value="light" <?php selected( 'light', $settings['theme_mode'] ); ?>><?php echo esc_html( $is_th ? 'สว่าง (Light)' : 'Light' ); ?></option>
											<option value="dark" <?php selected( 'dark', $settings['theme_mode'] ); ?>><?php echo esc_html( $is_th ? 'มืด (Dark)' : 'Dark' ); ?></option>
										</select>
									</div>

									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'สีหลักของปุ่มและโล่ (Primary Color)' : 'Primary Brand Color' ); ?></label>
										<input type="color" name="primary_color" id="gcc-primary-color" value="<?php echo esc_attr( (string) $settings['primary_color'] ); ?>" style="height:38px;width:90px;padding:2px;border-radius:8px;border:1px solid #cbd5e1;cursor:pointer;" />
									</div>
								</div>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="equal_reject_button" id="gcc-equal-reject" value="1" <?php checked( '1', (string) $settings['equal_reject_button'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'แสดงปุ่ม "ปฏิเสธคุกกี้ที่ไม่จำเป็น" เด่นชัดทัดเทียมปุ่มยอมรับในชั้นแรก (ตามเกณฑ์ สคส. PDPC & EU EDPB)' : 'Equal-Prominence "Reject Non-Essential" Button on Layer 1 (EU EDPB & Thailand PDPC Compliant)' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="show_category_pills" id="gcc-show-pills" value="1" <?php checked( '1', (string) $settings['show_category_pills'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'แสดงป้ายติ๊กหมวดคุกกี้แบบด่วนบนแบนเนอร์ชั้นแรก' : 'Show Quick-Toggle Category Pills on Layer 1 Banner' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="revisit_pill_enabled" value="1" <?php checked( '1', (string) $settings['revisit_pill_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'แสดงปุ่มโล่ลอยมุมจอสำหรับกลับมาแก้ไข/ถอนความยินยอมภายหลัง' : 'Show Floating Corner Shield Button to Reopen / Withdraw Consent Anytime' ); ?></strong>
									</span>
								</label>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'ตำแหน่งปุ่มโล่ลอย' : 'Floating Shield Position' ); ?></label>
										<select name="revisit_pill_position" class="gawao-cc-select">
											<option value="bottom-left" <?php selected( 'bottom-left', $settings['revisit_pill_position'] ); ?>>Bottom-Left</option>
											<option value="bottom-right" <?php selected( 'bottom-right', $settings['revisit_pill_position'] ); ?>>Bottom-Right</option>
										</select>
									</div>
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'หน้านโยบายความเป็นส่วนตัว (เชื่อม Polylang อัตโนมัติ)' : 'Privacy Policy Page (Polylang Auto-Translated)' ); ?></label>
										<?php
										wp_dropdown_pages(
											array(
												'name'              => 'privacy_policy_page_id',
												'selected'          => (int) $settings['privacy_policy_page_id'],
												'show_option_none'  => $is_th ? '— ใช้ค่าเริ่มต้นของ WordPress —' : '— Use WordPress Default Privacy Page —',
												'option_none_value' => '0',
												'class'             => 'gawao-cc-select',
											)
										);
										?>
									</div>
								</div>

								<div class="gawao-cc-field">
									<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'ลิงก์หน้านโยบายคุกกี้เพิ่มเติม (ถ้าแยกจากหน้านโยบายความเป็นส่วนตัว)' : 'Optional Separate Cookie Policy URL' ); ?></label>
									<input type="url" name="cookie_policy_url" class="gawao-cc-input" placeholder="https://example.com/cookie-policy/" value="<?php echo esc_attr( (string) $settings['cookie_policy_url'] ); ?>" />
								</div>
							</div>

							<!-- 9-Language Auto-Localization Card -->
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-translation"></span>
									<?php echo esc_html( $is_th ? 'ระบบแปลข้อความกฎหมายอัตโนมัติ 9 ภาษา (Polylang / WPML Ready)' : '9-Language Automatic Legal Copy (TH, EN, VI, DE, FR, ZH, ES, JA, KO)' ); ?>
								</h2>

								<p class="gawao-cc-hint" style="margin-top:0;">
									<?php echo esc_html( $is_th ? 'คลิกป้ายภาษาด้านล่างเพื่อทดสอบตัวอย่างแบนเนอร์จริงทางขวาได้ทันที:' : 'Click any language chip below to preview its localized banner & modal live on the right:' ); ?>
								</p>
								<div class="gawao-cc-lang-bar">
									<?php foreach ( $supported as $code => $label ) : ?>
										<button type="button" class="gawao-cc-lang-chip <?php echo $code === $prev_lang ? 'is-active' : ''; ?>" data-preview-lang="<?php echo esc_attr( $code ); ?>">
											<?php echo esc_html( $label ); ?>
										</button>
									<?php endforeach; ?>
								</div>

								<div class="gawao-cc-field" style="margin-top:14px;">
									<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'โหมดข้อความบนแบนเนอร์' : 'Banner Copy Mode' ); ?></label>
									<select name="lang_mode" id="gcc-lang-mode" class="gawao-cc-select">
										<option value="auto" <?php selected( 'auto', $settings['lang_mode'] ); ?>>
											<?php echo esc_html( $is_th ? 'แปลอัตโนมัติครบ 9 ภาษาตามหน้าเว็บ (แนะนำสำหรับเว็บหลายภาษา)' : 'Automatic 9-Language Legal Dictionary (Recommended)' ); ?>
										</option>
										<option value="custom" <?php selected( 'custom', $settings['lang_mode'] ); ?>>
											<?php echo esc_html( $is_th ? 'กำหนดข้อความเองด้านล่าง' : 'Custom Copy Override Below' ); ?>
										</option>
									</select>
								</div>

								<div id="gcc-custom-copy-box" style="<?php echo 'custom' === $settings['lang_mode'] ? '' : 'display:none;'; ?>">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'หัวข้อแบนเนอร์' : 'Banner Heading' ); ?></label>
										<input type="text" name="custom_copy_default[banner_title]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $cc_def['banner_title'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $prev_str['banner_title'] ); ?>" />
									</div>
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'คำอธิบายแบนเนอร์' : 'Banner Message' ); ?></label>
										<textarea name="custom_copy_default[banner_desc]" rows="3" class="gawao-cc-textarea" placeholder="<?php echo esc_attr( $prev_str['banner_desc'] ); ?>"><?php echo esc_textarea( (string) ( $cc_def['banner_desc'] ?? '' ) ); ?></textarea>
									</div>
									<div class="gawao-cc-field-grid">
										<div class="gawao-cc-field">
											<label class="gawao-cc-lbl">Accept All Button</label>
											<input type="text" name="custom_copy_default[btn_accept_all]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $cc_def['btn_accept_all'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $prev_str['btn_accept_all'] ); ?>" />
										</div>
										<div class="gawao-cc-field">
											<label class="gawao-cc-lbl">Reject Button</label>
											<input type="text" name="custom_copy_default[btn_reject_all]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $cc_def['btn_reject_all'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $prev_str['btn_reject_all'] ); ?>" />
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- ================= TAB 3: COOKIE SCANNER & PRIOR-CONSENT SCRIPT BLOCKER ================= -->
						<div class="gawao-cc-pane <?php echo 'scanner' === $active_tab ? 'is-active' : ''; ?>" data-pane="scanner">
							<div class="gawao-cc-card">
								<div class="gawao-cc-card-head-flex">
									<h2 class="gawao-cc-card-title" style="margin:0;">
										<span class="dashicons dashicons-search"></span>
										<?php echo esc_html( $is_th ? 'ตัวสแกนคุกกี้ & สคริปต์อัตโนมัติในเซิร์ฟเวอร์ตัวเอง (1-Click Local Scanner)' : '1-Click Self-Hosted Cookie, Script & Edge-Cache Header Scanner' ); ?>
									</h2>
									<button type="button" class="button gawao-cc-btn-primary" id="gcc-run-scan-btn">
										<span class="dashicons dashicons-search"></span>
										<span><?php echo esc_html( $is_th ? 'สแกนเว็บไซต์ตอนนี้' : 'Scan Website Now' ); ?></span>
									</button>
								</div>
								<p class="gawao-cc-hint">
									<?php echo esc_html( $is_th ? 'จำลองการเข้าหน้าเว็บแบบผู้ชมทั่วไป (Anonymous Guest) เพื่อตรวจหา HTTP Set-Cookie ที่รั่วกวน Cloudflare Cache รวมถึงสคริปต์วิเคราะห์/โฆษณา และเพิ่มลงตาราง Cookie Policy ด้านล่างให้อัตโนมัติ' : 'Fetches your homepage and sample post as an anonymous guest to detect HTTP Set-Cookie leaks, third-party tracking scripts, and embeds — automatically populating your Cookie Inventory.' ); ?>
								</p>

								<div id="gcc-scan-report" class="gawao-cc-scan-box" <?php echo empty( $last_scan ) ? 'hidden' : ''; ?>>
									<?php if ( ! empty( $last_scan ) ) : ?>
										<div>
											<strong><?php echo esc_html( $is_th ? 'ผลสแกนล่าสุด:' : 'Last Scan:' ); ?></strong>
											<?php echo esc_html( (string) ( $last_scan['scanned_at'] ?? '' ) ); ?>
											&middot;
											<?php if ( ! empty( $last_scan['edge_cache_safe'] ) ) : ?>
												<span style="color:#059669;font-weight:700;"><?php echo esc_html( $is_th ? '✓ 0 HTTP Guest Cookies (Cloudflare CF=HIT ปลอดภัย 100%)' : '✓ 0 HTTP Guest Set-Cookie Headers (100% Edge Cache Safe)' ); ?></span>
											<?php else : ?>
												<span style="color:#d97706;font-weight:700;">
													<?php echo esc_html( sprintf( 'Detected %d server Set-Cookie header(s): %s', count( $last_scan['guest_set_cookies'] ), implode( ', ', $last_scan['guest_set_cookies'] ) ) ); ?>
												</span>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>

							<!-- Automatic Script & Iframe Blocker -->
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-lock"></span>
									<?php echo esc_html( $is_th ? 'บล็อกสคริปต์และ Iframe ภายนอกอัตโนมัติก่อนได้รับความยินยอม (Prior-Consent Shield)' : 'Automatic Prior-Consent Script & Third-Party Iframe Blocker' ); ?>
								</h2>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="script_blocker_enabled" value="1" <?php checked( '1', (string) $settings['script_blocker_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เปิดบล็อกสคริปต์ติดตาม (<script>) ที่ติ๊กด้านล่างจนกว่าผู้ใช้จะกดยินยอมหมวดนั้น' : 'Hold Back Matched Tracking <script> Tags Until Category Consent Is Granted' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="iframe_blocker_enabled" value="1" <?php checked( '1', (string) $settings['iframe_blocker_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'แปลง Iframe ภายนอกที่เลือก (เช่น Google Maps / TikTok / Facebook) เป็นการ์ดขออนุญาตก่อนโหลด' : 'Replace Blocked Third-Party <iframe> Embeds with Click-to-Unblock Privacy Placeholders' ); ?></strong>
									</span>
								</label>

								<div class="gawao-cc-svc-grid">
									<?php
									$enabled_svcs = is_array( $settings['blocked_services'] ) ? $settings['blocked_services'] : array();
									foreach ( $catalog as $svc_id => $svc ) :
										?>
										<label class="gawao-cc-svc-item">
											<input type="checkbox" name="blocked_services[]" value="<?php echo esc_attr( $svc_id ); ?>" <?php checked( in_array( $svc_id, $enabled_svcs, true ) ); ?> />
											<div>
												<strong><?php echo esc_html( $svc['label'] ); ?></strong>
												<span class="gawao-cc-cat-tag is-<?php echo esc_attr( $svc['category'] ); ?>"><?php echo esc_html( ucfirst( $svc['category'] ) ); ?> &middot; <?php echo esc_html( $svc['target'] ); ?></span>
											</div>
										</label>
									<?php endforeach; ?>
								</div>

								<div class="gawao-cc-field" style="margin-top:16px;">
									<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'กฎบล็อกสคริปต์เพิ่มเติมแบบกำหนดเอง (บรรทัดละ 1 กฎ: URL_หรือ_คำค้น|หมวดหมู่|ชื่อบริการ|script_หรือ_iframe)' : 'Custom Blocking Rules (One per line: url_pattern|category|Service Label|script_or_iframe)' ); ?></label>
									<textarea name="custom_block_rules" rows="3" class="gawao-cc-textarea" placeholder="cdn.example-tracker.com|marketing|Example Ad Tracker|script"><?php echo esc_textarea( (string) $settings['custom_block_rules'] ); ?></textarea>
								</div>
							</div>

							<!-- Editable Cookie Inventory Table -->
							<div class="gawao-cc-card">
								<div class="gawao-cc-card-head-flex">
									<h2 class="gawao-cc-card-title" style="margin:0;">
										<span class="dashicons dashicons-list-view"></span>
										<?php echo esc_html( $is_th ? 'รายการคุกกี้สำหรับแสดงในตาราง [gawao_cookie_audit_table]' : 'Declared Cookie Inventory (Powers [gawao_cookie_audit_table])' ); ?>
									</h2>
									<button type="button" class="button" id="gcc-add-cookie-row">+ <?php echo esc_html( $is_th ? 'เพิ่มรายการคุกกี้' : 'Add Cookie Row' ); ?></button>
								</div>

								<div class="gawao-cc-table-wrap" style="margin-top:12px;">
									<table class="gawao-cc-admin-table" id="gcc-inventory-table">
										<thead>
											<tr>
												<th><?php echo esc_html( $is_th ? 'ชื่อคุกกี้' : 'Cookie / Key' ); ?></th>
												<th><?php echo esc_html( $is_th ? 'ผู้ให้บริการ' : 'Provider' ); ?></th>
												<th><?php echo esc_html( $is_th ? 'หมวด' : 'Category' ); ?></th>
												<th><?php echo esc_html( $is_th ? 'ประเภท' : 'Type' ); ?></th>
												<th><?php echo esc_html( $is_th ? 'อายุ' : 'Duration' ); ?></th>
												<th><?php echo esc_html( $is_th ? 'คำอธิบาย (EN / TH)' : 'Purpose (EN / TH)' ); ?></th>
												<th></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $inventory as $item ) : ?>
												<tr>
													<td><input type="text" name="inv_name[]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $item['name'] ?? '' ) ); ?>" /></td>
													<td><input type="text" name="inv_provider[]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $item['provider'] ?? '' ) ); ?>" /></td>
													<td>
														<select name="inv_category[]" class="gawao-cc-select">
															<?php foreach ( array( 'necessary', 'functional', 'analytics', 'marketing' ) as $c_opt ) : ?>
																<option value="<?php echo esc_attr( $c_opt ); ?>" <?php selected( $c_opt, $item['category'] ?? 'functional' ); ?>><?php echo esc_html( ucfirst( $c_opt ) ); ?></option>
															<?php endforeach; ?>
														</select>
													</td>
													<td><input type="text" name="inv_type[]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $item['type'] ?? 'HTTP Cookie' ) ); ?>" /></td>
													<td><input type="text" name="inv_duration[]" class="gawao-cc-input" value="<?php echo esc_attr( (string) ( $item['duration'] ?? '' ) ); ?>" /></td>
													<td>
														<input type="text" name="inv_purpose_en[]" class="gawao-cc-input" placeholder="Purpose (EN)" value="<?php echo esc_attr( (string) ( $item['purpose_en'] ?? '' ) ); ?>" style="margin-bottom:4px;" />
														<input type="text" name="inv_purpose_th[]" class="gawao-cc-input" placeholder="วัตถุประสงค์ (TH)" value="<?php echo esc_attr( (string) ( $item['purpose_th'] ?? '' ) ); ?>" />
													</td>
													<td><button type="button" class="button-link-delete gcc-remove-row" title="Remove">&times;</button></td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							</div>
						</div>

						<!-- ================= TAB 4: ANONYMIZED PROOF-OF-CONSENT LOGS ================= -->
						<div class="gawao-cc-pane <?php echo 'logs' === $active_tab ? 'is-active' : ''; ?>" data-pane="logs">
							<div class="gawao-cc-kpi-row">
								<div class="gawao-cc-kpi">
									<span><?php echo esc_html( $is_th ? 'บันทึกความยินยอมทั้งหมด' : 'Total Consent Records' ); ?></span>
									<strong><?php echo number_format_i18n( (int) $stats['total'] ); ?></strong>
								</div>
								<div class="gawao-cc-kpi">
									<span><?php echo esc_html( $is_th ? 'อัตราอนุญาต (Accept + Custom)' : 'Opt-In Rate' ); ?></span>
									<strong style="color:#059669;"><?php echo esc_html( (string) $accept_rate ); ?>%</strong>
								</div>
								<div class="gawao-cc-kpi">
									<span><?php echo esc_html( $is_th ? 'ปฏิเสธ / ถอนความยินยอม' : 'Rejected / Withdrawn' ); ?></span>
									<strong><?php echo number_format_i18n( (int) ( $stats['reject_all'] + $stats['revoke'] ) ); ?></strong>
								</div>
								<div class="gawao-cc-kpi">
									<span><?php echo esc_html( $is_th ? 'GPC อัตโนมัติ' : 'GPC Auto Opt-Out' ); ?></span>
									<strong><?php echo number_format_i18n( (int) $stats['gpc_auto'] ); ?></strong>
								</div>
							</div>

							<div class="gawao-cc-card">
								<div class="gawao-cc-card-head-flex">
									<h2 class="gawao-cc-card-title" style="margin:0;">
										<span class="dashicons dashicons-clipboard"></span>
										<?php echo esc_html( $is_th ? 'ทะเบียนหลักฐานความยินยอมแบบนิรนาม (GDPR Art. 7(1) & PDPA ม.19)' : 'Anonymized Proof-of-Consent Audit Trail (Zero PII)' ); ?>
									</h2>
									<a href="<?php echo esc_url( $csv_url ); ?>" class="button gawao-cc-btn-primary">
										<span class="dashicons dashicons-download"></span>
										<?php echo esc_html( $is_th ? 'ส่งออกไฟล์ CSV สำหรับตรวจสอบ' : 'Export Audit CSV' ); ?>
									</a>
								</div>

								<div class="gawao-cc-field-grid" style="margin-top:14px;">
									<div>
										<label class="gawao-cc-switch-row" style="margin:0;">
											<input type="checkbox" name="consent_log_enabled" value="1" <?php checked( '1', (string) $settings['consent_log_enabled'] ); ?> />
											<span class="gawao-cc-sw-ui"></span>
											<span class="gawao-cc-sw-txt">
												<strong><?php echo esc_html( $is_th ? 'บันทึกหลักฐานผ่าน Async Beacon (IP ถูกตัดท้าย /24 เป็นนิรนาม 100%)' : 'Record Anonymized Consent Receipts via Async Beacon (IPv4 masked to /24)' ); ?></strong>
											</span>
										</label>
									</div>
									<div class="gawao-cc-field" style="margin:0;">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'เก็บประวัติย้อนหลังอัตโนมัติ (วัน)' : 'Auto-Prune Logs Older Than (Days)' ); ?></label>
										<input type="number" name="log_retention_days" min="30" max="1825" class="gawao-cc-input" value="<?php echo (int) $settings['log_retention_days']; ?>" />
									</div>
								</div>

								<div class="gawao-cc-inline-row" style="margin:14px 0;">
									<input type="search" id="gcc-receipt-search" class="gawao-cc-input" style="max-width:340px;" placeholder="<?php echo esc_attr( $is_th ? 'ค้นหาด้วยรหัส Consent Receipt UUID...' : 'Search by Consent Receipt UUID...' ); ?>" value="<?php echo esc_attr( $receipt_q ); ?>" />
									<button type="button" class="button" id="gcc-receipt-search-btn"><?php echo esc_html( $is_th ? 'ค้นหาใบรับรอง' : 'Verify Receipt' ); ?></button>
								</div>

								<div class="gawao-cc-table-wrap">
									<table class="gawao-cc-admin-table">
										<thead>
											<tr>
												<th>Receipt UUID</th>
												<th>Action</th>
												<th>Categories</th>
												<th>Policy</th>
												<th>Lang / Geo</th>
												<th>Masked IP</th>
												<th>Timestamp (UTC)</th>
											</tr>
										</thead>
										<tbody>
											<?php if ( empty( $log_rows ) ) : ?>
												<tr><td colspan="7" style="text-align:center;color:#64748b;padding:18px;"><?php echo esc_html( $is_th ? 'ยังไม่มีรายการบันทึกความยินยอม' : 'No consent receipts recorded yet.' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $log_rows as $lr ) : ?>
													<tr>
														<td><code><?php echo esc_html( substr( (string) $lr['consent_id'], 0, 18 ) ); ?>&hellip;</code></td>
														<td><span class="gawao-cc-act-badge is-<?php echo esc_attr( (string) $lr['action_type'] ); ?>"><?php echo esc_html( (string) $lr['action_type'] ); ?></span></td>
														<td><code><?php echo esc_html( (string) $lr['categories_json'] ); ?></code></td>
														<td>v<?php echo esc_html( (string) $lr['policy_version'] ); ?></td>
														<td><?php echo esc_html( strtoupper( (string) $lr['banner_lang'] ) . ' / ' . (string) $lr['country_code'] ); ?></td>
														<td><code><?php echo esc_html( (string) $lr['ip_masked'] ); ?></code></td>
														<td><?php echo esc_html( (string) $lr['created_at'] ); ?></td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>
						</div>

						<!-- ================= TAB 5: DSAR PORTAL, DPO PROFILE & SHORTCODES ================= -->
						<div class="gawao-cc-pane <?php echo 'dsar' === $active_tab ? 'is-active' : ''; ?>" data-pane="dsar">
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-businessperson"></span>
									<?php echo esc_html( $is_th ? 'ข้อมูลผู้ควบคุมข้อมูลส่วนบุคคล (Data Controller) & เจ้าหน้าที่ DPO' : 'Data Controller & Data Protection Officer (DPO) Profile' ); ?>
								</h2>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'ชื่อองค์กร / ผู้ควบคุมข้อมูลส่วนบุคคล' : 'Organization / Data Controller Name' ); ?></label>
										<input type="text" name="controller_name" class="gawao-cc-input" value="<?php echo esc_attr( (string) $settings['controller_name'] ); ?>" />
									</div>
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'ชื่อเจ้าหน้าที่คุ้มครองข้อมูล (DPO / ผู้ประสานงาน)' : 'DPO / Privacy Contact Name' ); ?></label>
										<input type="text" name="dpo_name" class="gawao-cc-input" value="<?php echo esc_attr( (string) $settings['dpo_name'] ); ?>" />
									</div>
								</div>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'อีเมลรับคำร้อง DPO' : 'DPO Privacy Email' ); ?></label>
										<input type="email" name="dpo_email" class="gawao-cc-input" value="<?php echo esc_attr( (string) $settings['dpo_email'] ); ?>" />
									</div>
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'เบอร์โทรศัพท์ติดต่อ (ไม่บังคับ)' : 'DPO Phone (Optional)' ); ?></label>
										<input type="text" name="dpo_phone" class="gawao-cc-input" value="<?php echo esc_attr( (string) $settings['dpo_phone'] ); ?>" />
									</div>
								</div>

								<div class="gawao-cc-field">
									<label class="gawao-cc-lbl"><?php echo esc_html( $is_th ? 'สถานที่ติดต่อผู้ควบคุมข้อมูล' : 'Controller Postal Address' ); ?></label>
									<textarea name="controller_address" rows="2" class="gawao-cc-textarea"><?php echo esc_textarea( (string) $settings['controller_address'] ); ?></textarea>
								</div>

								<hr class="gawao-cc-sep" />

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="dsar_enabled" value="1" <?php checked( '1', (string) $settings['dsar_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'เปิดใช้งานฟอร์มขอใช้สิทธิเจ้าของข้อมูล 7 ประเภท [gawao_dsar_form] (PDPA ม.30-36 / GDPR Art. 15-21)' : 'Enable 7-Right Self-Service DSAR Form [gawao_dsar_form]' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="dsar_wp_core_bridge" value="1" <?php checked( '1', (string) $settings['dsar_wp_core_bridge'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'ส่งอีเมลยืนยันตัวตนเชื่อมกับระบบ Export / Erase Personal Data ของ WordPress อัตโนมัติ' : 'Auto-Trigger WordPress Core Export / Erase Personal Data Verification Email' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="dsar_telegram_enabled" value="1" <?php checked( '1', (string) $settings['dsar_telegram_enabled'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'แจ้งเตือนคำร้อง DSAR ใหม่เข้า Telegram ทันที (ไม่ให้พลาดกำหนด 30 วัน)' : 'Instant Telegram Push Alert on New DSAR Request' ); ?></strong>
									</span>
								</label>

								<div class="gawao-cc-field-grid">
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl">Telegram Bot Token</label>
										<input type="password" name="dsar_telegram_bot_token" class="gawao-cc-input" autocomplete="off" value="<?php echo esc_attr( (string) $settings['dsar_telegram_bot_token'] ); ?>" />
									</div>
									<div class="gawao-cc-field">
										<label class="gawao-cc-lbl">Telegram Chat ID</label>
										<input type="text" name="dsar_telegram_chat_id" class="gawao-cc-input" value="<?php echo esc_attr( (string) $settings['dsar_telegram_chat_id'] ); ?>" />
									</div>
								</div>
							</div>

							<!-- DSAR Requests Queue with 30-Day SLA Countdown -->
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-clock"></span>
									<?php echo esc_html( $is_th ? 'คิวคำร้องเจ้าของข้อมูลส่วนบุคคล (DSAR Queue — กรอบเวลา 30 วันตามกฎหมาย)' : 'Data Subject Rights (DSAR) Queue & 30-Day Statutory SLA Tracker' ); ?>
								</h2>

								<div class="gawao-cc-table-wrap">
									<table class="gawao-cc-admin-table">
										<thead>
											<tr>
												<th>Reference</th>
												<th>Requester</th>
												<th>Right</th>
												<th>SLA Due</th>
												<th>Status</th>
												<th>Action</th>
											</tr>
										</thead>
										<tbody>
											<?php if ( empty( $dsar_rows ) ) : ?>
												<tr><td colspan="6" style="text-align:center;color:#64748b;padding:18px;"><?php echo esc_html( $is_th ? 'ยังไม่มีคำร้องขอใช้สิทธิเจ้าของข้อมูล' : 'No DSAR requests submitted yet.' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $dsar_rows as $dr ) : ?>
													<?php
													$due_ts    = strtotime( (string) $dr['due_at'] . ' UTC' );
													$days_left = $due_ts ? (int) ceil( ( $due_ts - time() ) / DAY_IN_SECONDS ) : 30;
													$r_type    = (string) $dr['request_type'];
													?>
													<tr data-dsar-row="<?php echo (int) $dr['id']; ?>">
														<td>
															<strong><?php echo esc_html( (string) $dr['reference_code'] ); ?></strong>
															<?php if ( ! empty( $dr['consent_receipt_id'] ) ) : ?>
																<br /><small>Receipt: <code><?php echo esc_html( substr( (string) $dr['consent_receipt_id'], 0, 12 ) ); ?>&hellip;</code></small>
															<?php endif; ?>
														</td>
														<td>
															<strong><?php echo esc_html( (string) $dr['requester_name'] ); ?></strong><br />
															<small><?php echo esc_html( (string) $dr['requester_email'] ); ?></small>
															<?php if ( ! empty( $dr['details'] ) ) : ?>
																<div style="font-size:11.5px;color:#475569;margin-top:3px;"><?php echo esc_html( (string) $dr['details'] ); ?></div>
															<?php endif; ?>
														</td>
														<td><span class="gawao-cc-pill is-slate"><?php echo esc_html( strtoupper( $r_type ) ); ?></span></td>
														<td>
															<?php echo esc_html( substr( (string) $dr['due_at'], 0, 10 ) ); ?>
															<?php if ( in_array( $dr['status'], array( 'pending', 'verified' ), true ) ) : ?>
																<br /><small style="color:<?php echo $days_left <= 5 ? '#dc2626' : '#059669'; ?>;font-weight:700;"><?php echo (int) $days_left; ?>d left</small>
															<?php endif; ?>
														</td>
														<td>
															<select class="gawao-cc-select gcc-dsar-status" style="min-width:120px;">
																<?php foreach ( array( 'pending', 'verified', 'completed', 'rejected' ) as $st ) : ?>
																	<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $st, $dr['status'] ); ?>><?php echo esc_html( ucfirst( $st ) ); ?></option>
																<?php endforeach; ?>
															</select>
														</td>
														<td>
															<button type="button" class="button gcc-save-dsar-btn" data-id="<?php echo (int) $dr['id']; ?>"><?php echo esc_html( $is_th ? 'อัปเดต' : 'Update' ); ?></button>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<!-- Shortcodes Reference Card -->
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-shortcode"></span>
									<?php echo esc_html( $is_th ? 'Shortcodes สำหรับวางในหน้านโยบายความเป็นส่วนตัว & นโยบายคุกกี้' : 'Ready-to-Use Policy & Self-Service Shortcodes' ); ?>
								</h2>
								<ul class="gawao-cc-sc-list">
									<li><code>[gawao_cookie_audit_table]</code> — <?php echo esc_html( $is_th ? 'ตารางรายการคุกกี้แยกตามหมวดหมู่ (แปลหัวตารางอัตโนมัติ 9 ภาษา)' : 'Live categorized Cookie Declaration Table (9 languages)' ); ?></li>
									<li><code>[gawao_consent_receipt]</code> — <?php echo esc_html( $is_th ? 'กล่องแสดงรหัสใบรับรองความยินยอมของผู้ชม + ปุ่มถอนความยินยอมในคลิกเดียว' : 'Visitor Consent Receipt UUID card + 1-Click Withdraw Consent button' ); ?></li>
									<li><code>[gawao_dsar_form]</code> — <?php echo esc_html( $is_th ? 'แบบฟอร์มขอใช้สิทธิเจ้าของข้อมูลส่วนบุคคล 7 สิทธิ พร้อมข้อมูลติดต่อ DPO' : '7-Right PDPA / GDPR Data Subject Access Request Form + DPO Card' ); ?></li>
									<li><code>[gawao_cookie_settings_button]</code> — <?php echo esc_html( $is_th ? 'ปุ่มเปิดหน้าต่างตั้งค่าคุกกี้ (หรือใช้ลิงก์ URL #cookie-settings ในเมนู Footer ได้เลย)' : 'Button to reopen Cookie Settings (or link any menu item to #cookie-settings)' ); ?></li>
									<li><code>[gawao_do_not_sell]</code> — <?php echo esc_html( $is_th ? 'ปุ่มปฏิเสธการขาย/แบ่งปันข้อมูลส่วนบุคคลตามกฎหมาย CCPA/CPRA' : 'CCPA / CPRA "Do Not Sell or Share My Personal Information" toggle' ); ?></li>
								</ul>
							</div>
						</div>

						<!-- ================= TAB 6: 1-CLICK MIGRATION & LIFECYCLE ================= -->
						<div class="gawao-cc-pane <?php echo 'migration' === $active_tab ? 'is-active' : ''; ?>" data-pane="migration">
							<div class="gawao-cc-card">
								<h2 class="gawao-cc-card-title">
									<span class="dashicons dashicons-database-import"></span>
									<?php echo esc_html( $is_th ? 'ย้ายค่ายในคลิกเดียวจาก CookieYes / Complianz / Moove GDPR' : '1-Click Migration from CookieYes, Complianz & Moove GDPR' ); ?>
								</h2>

								<div class="gawao-cc-kpi-row" style="margin-bottom:14px;">
									<div class="gawao-cc-kpi">
										<span>CookieYes (cookie-law-info)</span>
										<strong><?php echo esc_html( $mig_status['has_cookieyes'] ? ( $is_th ? 'พบค่าเดิม' : 'Detected' ) : ( $is_th ? 'ไม่พบ' : 'None' ) ); ?></strong>
									</div>
									<div class="gawao-cc-kpi">
										<span>Complianz GDPR</span>
										<strong><?php echo esc_html( $mig_status['has_complianz'] ? ( $is_th ? 'พบค่าเดิม' : 'Detected' ) : ( $is_th ? 'ไม่พบ' : 'None' ) ); ?></strong>
									</div>
									<div class="gawao-cc-kpi">
										<span>Legacy Shortcodes</span>
										<strong><?php echo (int) $mig_status['legacy_shortcodes_posts']; ?> <?php echo esc_html( $is_th ? 'หน้า' : 'pages' ); ?></strong>
									</div>
								</div>

								<button type="button" class="button gawao-cc-btn-primary" id="gcc-run-migration-btn">
									<span class="dashicons dashicons-update"></span>
									<span><?php echo esc_html( $is_th ? 'โอนย้ายการตั้งค่า & เปิดรองรับ Shortcode เดิมทันที' : 'Import Legacy Settings & Enable Shortcode Aliases' ); ?></span>
								</button>
								<div id="gcc-mig-feedback" class="gawao-cc-scan-box" hidden style="margin-top:12px;"></div>

								<hr class="gawao-cc-sep" />

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="legacy_shortcodes" value="1" <?php checked( '1', (string) $settings['legacy_shortcodes'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'แปลง Shortcode เก่า [cookie_audit], [cmplz-cookies], [wt_cli_manage_consent] ให้แสดงตารางของ Gawao อัตโนมัติ' : 'Render Legacy Shortcodes ([cookie_audit], [cmplz-cookies], [wt_cli_manage_consent]) Automatically' ); ?></strong>
									</span>
								</label>

								<label class="gawao-cc-switch-row">
									<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( '1', (string) $settings['delete_on_uninstall'] ); ?> />
									<span class="gawao-cc-sw-ui"></span>
									<span class="gawao-cc-sw-txt">
										<strong><?php echo esc_html( $is_th ? 'ลบตารางฐานข้อมูลและการตั้งค่าทั้งหมดเมื่อถอนการติดตั้งปลั๊กอิน (ปิดไว้เป็นค่าเริ่มต้นเพื่อเก็บหลักฐานทางกฎหมาย)' : 'Delete All Settings, Proof-of-Consent Logs & DSAR Tables on Uninstall' ); ?></strong>
									</span>
								</label>
							</div>
						</div>

						<!-- Sticky Save Footer -->
						<div class="gawao-cc-save-bar">
							<button type="submit" class="button gawao-cc-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( $is_th ? 'บันทึกการตั้งค่าทั้งหมด' : 'Save All Settings' ); ?></span>
							</button>
						</div>
					</div>

					<!-- RIGHT COLUMN: LIVE INTERACTIVE BANNER & MODAL PREVIEW -->
					<aside class="gawao-cc-aside">
						<div class="gawao-cc-preview-shell" id="gcc-preview-shell">
							<div class="gawao-cc-pv-top">
								<strong><?php echo esc_html( $is_th ? 'ตัวอย่างแบนเนอร์เสมือนจริง (Live Preview)' : 'Interactive Live Preview' ); ?></strong>
								<span class="gawao-cc-pill" id="gcc-pv-lang-badge"><?php echo esc_html( strtoupper( $prev_lang ) ); ?></span>
							</div>

							<div class="gawao-cc-pv-stage" id="gcc-pv-stage">
								<div class="gawao-cc-pv-fake-page">
									<div class="pv-line is-w60"></div>
									<div class="pv-line"></div>
									<div class="pv-line is-w80"></div>
								</div>

								<div class="gawao-cc-pv-banner" id="gcc-pv-banner" style="--pv-primary:<?php echo esc_attr( (string) $settings['primary_color'] ); ?>;">
									<div class="pv-hd">
										<span class="pv-ic"><span class="dashicons dashicons-shield-alt"></span></span>
										<strong id="gcc-pv-title"><?php echo esc_html( $prev_str['banner_title'] ); ?></strong>
									</div>
									<p id="gcc-pv-desc"><?php echo esc_html( $prev_str['banner_desc'] ); ?></p>
									<div class="pv-chips" id="gcc-pv-chips" <?php echo '1' === (string) $settings['show_category_pills'] ? '' : 'hidden'; ?>>
										<span>&#10003; Necessary</span>
										<span>&#9744; Functional</span>
										<span>&#9744; Analytics</span>
										<span>&#9744; Marketing</span>
									</div>
									<div class="pv-btns">
										<span class="pv-btn-ghost" id="gcc-pv-btn-cust"><?php echo esc_html( $prev_str['btn_customize'] ); ?></span>
										<span class="pv-btn-rej <?php echo '1' === (string) $settings['equal_reject_button'] ? 'is-equal' : ''; ?>" id="gcc-pv-btn-rej"><?php echo esc_html( $prev_str['btn_reject_all'] ); ?></span>
										<span class="pv-btn-acc" id="gcc-pv-btn-acc"><?php echo esc_html( $prev_str['btn_accept_all'] ); ?></span>
									</div>
								</div>
							</div>

							<div class="gawao-cc-pv-checklist">
								<div>&#9989; <?php echo esc_html( $is_th ? 'พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA) & สคส.' : 'Thailand PDPA & PDPC Guidelines' ); ?></div>
								<div>&#9989; <?php echo esc_html( $is_th ? 'EU/UK GDPR & EDPB ปุ่มปฏิเสธไม่ซ่อนเร้น' : 'EU/UK GDPR Equal-Prominence Reject' ); ?></div>
								<div>&#9989; <?php echo esc_html( $is_th ? 'Google Consent Mode v2 ครบ 7 สัญญาณ' : 'Google Consent Mode v2 (All 7 Signals)' ); ?></div>
								<div>&#9989; <?php echo esc_html( $is_th ? '0 PHP Set-Cookie — Cloudflare CF=HIT 100%' : '0 PHP Set-Cookie — Cloudflare CF=HIT 100%' ); ?></div>
							</div>
						</div>
					</aside>
				</div>
			</form>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Cookie Consent (GDPR &amp; PDPA) v<?php echo esc_html( GAWAO_COOKIE_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}
}
