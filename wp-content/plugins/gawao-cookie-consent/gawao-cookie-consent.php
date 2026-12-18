<?php
/**
 * Plugin Name: Gawao Cookie Consent (GDPR, PDPA & Consent Mode v2)
 * Plugin URI: https://gawao.com
 * Description: Enterprise-grade, 100% self-hosted Cookie Consent, Thailand PDPA, EU/UK GDPR, CCPA/GPC & Google Consent Mode v2 suite. Zero PHP guest cookies (100% Cloudflare Edge Cache HIT safe), prior-consent Script & Iframe Blocker, 1-Click Local Cookie Scanner, Tamper-Evident Anonymized Consent Audit Log (CSV export), Data Subject Rights (DSAR) Portal with 30-day SLA tracking, and native 9-language auto-localization.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Gawao
 * Author URI: https://gawao.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gawao-cookie-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAWAO_COOKIE_VERSION', '1.0.0' );
define( 'GAWAO_COOKIE_FILE', __FILE__ );
define( 'GAWAO_COOKIE_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAWAO_COOKIE_URL', plugin_dir_url( __FILE__ ) );
define( 'GAWAO_COOKIE_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Core Bootstrap & Settings Manager for Gawao Cookie Consent (GDPR & PDPA).
 */
final class Gawao_Cookie_Consent {

	const OPTION_KEY         = 'gawao_cookie_consent_settings';
	const INVENTORY_KEY      = 'gawao_cookie_consent_inventory';
	const DB_VERSION_KEY     = 'gawao_cookie_consent_db_version';
	const DB_VERSION         = '1.0.0';
	const CRON_HOOK          = 'gawao_cookie_consent_daily_prune';

	/**
	 * Request-level cached settings.
	 *
	 * @var array<string,mixed>|null
	 */
	private static $settings_cache = null;

	/**
	 * Emergency wp-config.php bypass check (`define( 'GAWAO_COOKIE_CONSENT_BYPASS', true );`).
	 *
	 * @return bool
	 */
	public static function is_bypassed() {
		return ( defined( 'GAWAO_COOKIE_CONSENT_BYPASS' ) && GAWAO_COOKIE_CONSENT_BYPASS );
	}

	/**
	 * Default plugin settings covering GDPR, Thailand PDPA, CCPA/GPC, Consent Mode v2, UI & DPO.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			// 1. Banner & Legal Framework
			'banner_enabled'           => '1',
			'compliance_mode'          => 'gdpr_pdpa', // gdpr_pdpa | ccpa_optout | geo_smart | notice_only
			'respect_gpc'              => '1',
			'respect_dnt'              => '0',
			'hide_for_admins'          => '0',
			'hide_for_bots'            => '1',
			'consent_expiry_days'      => 180,
			'policy_version'           => '1.0',
			'mirror_js_cookie'         => '0', // 0 = pure localStorage (0 bytes Cookie header), 1 = also set JS 1st-party cookie
			'reload_on_revoke'         => '0',
			'shred_cookies_on_revoke'  => '1',

			// 2. Google Consent Mode v2 & Microsoft UET
			'gcm_enabled'              => '1',
			'gcm_default_state'        => 'denied', // denied | geo_eea_th
			'gcm_ads_data_redaction'   => '1',
			'gcm_url_passthrough'      => '0',
			'gcm_wait_for_update'      => 500,
			'uet_consent_enabled'      => '1',
			'wp_consent_api_bridge'    => '1',

			// 3. Appearance, Layout & UX (EDPB / PDPC Dark-Pattern Free)
			'layout_type'              => 'card', // card | bar | modal
			'banner_position'          => 'bottom-left', // bottom-left | bottom-right | bottom-bar | top-bar | center
			'theme_mode'               => 'auto', // auto | light | dark
			'primary_color'            => '#1a73e8',
			'equal_reject_button'      => '1', // Equal visual prominence for Accept All & Reject Non-Essential (GDPR/PDPA strict)
			'show_category_pills'      => '1',
			'revisit_pill_enabled'     => '1',
			'revisit_pill_position'    => 'bottom-left', // bottom-left | bottom-right
			'revisit_pill_text_on'     => '0',
			'privacy_policy_page_id'   => (int) get_option( 'wp_page_for_privacy_policy', 0 ),
			'cookie_policy_url'        => '',
			'lang_mode'                => 'auto', // auto | custom
			'custom_copy'              => array(),

			// 4. Prior-Consent Script & Iframe Blocker
			'script_blocker_enabled'   => '1',
			'iframe_blocker_enabled'   => '1',
			'blocked_services'         => array(
				'google_analytics',
				'microsoft_clarity',
				'hotjar',
				'matomo',
				'google_adsense',
				'meta_pixel',
				'tiktok_pixel',
				'linkedin_insight',
				'twitter_pixel',
				'line_tag',
				'google_maps',
			), // GTM & YouTube left opt-in configurable so Consent Mode v2 / Lite Embed sites don't double-block unless chosen
			'custom_block_rules'       => '', // One rule per line: pattern|category|label

			// 5. Proof-of-Consent Audit Log
			'consent_log_enabled'      => '1',
			'log_retention_days'       => 365,

			// 6. Data Controller, DPO & DSAR (PDPA ม.30-37 / GDPR Art. 15-21)
			'controller_name'          => get_bloginfo( 'name' ),
			'controller_address'       => '',
			'dpo_name'                 => '',
			'dpo_email'                => get_option( 'admin_email', '' ),
			'dpo_phone'                => '',
			'dsar_enabled'             => '1',
			'dsar_wp_core_bridge'      => '1',
			'dsar_sla_days'            => 30,
			'dsar_email_notify'        => '1',
			'dsar_telegram_enabled'    => '0',
			'dsar_telegram_bot_token'  => '',
			'dsar_telegram_chat_id'    => '',

			// 7. Migration & Lifecycle
			'legacy_shortcodes'        => '1',
			'delete_on_uninstall'      => '0',
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		if ( null !== self::$settings_cache ) {
			return self::$settings_cache;
		}
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		self::$settings_cache = wp_parse_args( $saved, self::get_default_settings() );
		return self::$settings_cache;
	}

	/**
	 * Save plugin settings and clear in-memory cache.
	 *
	 * @param array<string,mixed> $new_settings Settings to persist.
	 * @return void
	 */
	public static function update_settings( array $new_settings ) {
		$merged               = wp_parse_args( $new_settings, self::get_default_settings() );
		self::$settings_cache = $merged;
		update_option( self::OPTION_KEY, $merged, true );
	}

	/**
	 * Retrieve declared & scanned Cookie Inventory entries.
	 *
	 * @return array<int,array<string,string>>
	 */
	public static function get_cookie_inventory() {
		$items = get_option( self::INVENTORY_KEY, null );
		if ( ! is_array( $items ) || empty( $items ) ) {
			return self::get_default_cookie_inventory();
		}
		return $items;
	}

	/**
	 * Update Cookie Inventory entries.
	 *
	 * @param array<int,array<string,string>> $items Sanitized cookie inventory rows.
	 * @return void
	 */
	public static function update_cookie_inventory( array $items ) {
		update_option( self::INVENTORY_KEY, array_values( $items ), false );
	}

	/**
	 * Default starter Cookie Inventory so `[gawao_cookie_audit_table]` works immediately out of the box.
	 *
	 * @return array<int,array<string,string>>
	 */
	public static function get_default_cookie_inventory() {
		return array(
			array(
				'name'       => 'gawao_consent_v1',
				'provider'   => wp_parse_url( home_url(), PHP_URL_HOST ) ? (string) wp_parse_url( home_url(), PHP_URL_HOST ) : 'First-Party',
				'category'   => 'necessary',
				'type'       => 'localStorage',
				'duration'   => '180 days',
				'purpose_en' => 'Stores your granular GDPR/PDPA cookie consent preferences and Consent Receipt UUID locally without sending server cookies.',
				'purpose_th' => 'บันทึกสถานะความยินยอมคุกกี้รายหมวดหมู่และรหัสใบรับรองความยินยอม (Consent Receipt) ไว้ในเบราว์เซอร์โดยไม่ส่งคุกกี้กวนแคชเซิร์ฟเวอร์',
			),
			array(
				'name'       => 'pll_language',
				'provider'   => 'Polylang (First-Party)',
				'category'   => 'functional',
				'type'       => 'HTTP Cookie',
				'duration'   => '1 year',
				'purpose_en' => 'Remembers your selected interface and article reading language across visits.',
				'purpose_th' => 'จดจำภาษาของหน้าเว็บไซต์ที่คุณเลือกใช้งานในการเข้าชมครั้งถัดไป',
			),
			array(
				'name'       => '_ga, _ga_*',
				'provider'   => 'Google Analytics 4',
				'category'   => 'analytics',
				'type'       => 'HTTP Cookie',
				'duration'   => '2 years',
				'purpose_en' => 'Measures anonymous page views, session duration, and article performance under Google Consent Mode v2.',
				'purpose_th' => 'ใช้วัดสถิติผู้เข้าชมและประสิทธิภาพบทความแบบไม่ระบุตัวตนภายใต้มาตรฐาน Google Consent Mode v2',
			),
			array(
				'name'       => '_gcl_au, IDE, __gads',
				'provider'   => 'Google Ads / AdSense',
				'category'   => 'marketing',
				'type'       => 'HTTP Cookie',
				'duration'   => '90 days - 13 months',
				'purpose_en' => 'Measures ad conversion efficiency, frequency capping, and personalized advertising when marketing consent is granted.',
				'purpose_th' => 'ใช้วัดผลโฆษณา จำกัดความถี่ในการแสดงโฆษณาซ้ำ และปรับโฆษณาให้ตรงความสนใจเมื่อได้รับความยินยอมหมวดการตลาด',
			),
		);
	}

	/**
	 * Resolve Privacy Policy URL (Polylang/WPML translation aware).
	 *
	 * @param string $lang 2-letter language code.
	 * @return string
	 */
	public static function get_privacy_policy_url( $lang = '' ) {
		$settings = self::get_settings();
		$page_id  = absint( $settings['privacy_policy_page_id'] );
		if ( $page_id > 0 ) {
			if ( $lang && function_exists( 'pll_get_post' ) ) {
				$tr_id = (int) pll_get_post( $page_id, $lang );
				if ( $tr_id > 0 ) {
					$page_id = $tr_id;
				}
			} elseif ( $lang && has_filter( 'wpml_object_id' ) ) {
				$tr_id = (int) apply_filters( 'wpml_object_id', $page_id, 'page', true, $lang );
				if ( $tr_id > 0 ) {
					$page_id = $tr_id;
				}
			}
			$permalink = get_permalink( $page_id );
			if ( $permalink ) {
				return (string) $permalink;
			}
		}
		$wp_privacy = get_privacy_policy_url();
		return $wp_privacy ? (string) $wp_privacy : '';
	}
}

require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-i18n.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-db.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-scanner.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-blocker.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-rest.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-shortcodes.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-migrator.php';
require_once GAWAO_COOKIE_DIR . 'includes/class-cookie-admin.php';

// Gawao Suite Core integration (unified Gawao Suite menu, Dashboard & GitHub auto-updater).
require_once GAWAO_COOKIE_DIR . 'includes/gawao-suite/gawao-suite-loader.php';

gawao_suite_register_product(
	array(
		'slug'            => 'gawao-cookie-consent',
		'plugin_file'     => plugin_basename( __FILE__ ),
		'version'         => GAWAO_COOKIE_VERSION,
		'name'            => 'Gawao Cookie Consent (GDPR & PDPA)',
		'menu_title'      => 'Cookie & PDPA',
		'menu_slug'       => 'gawao-cookie-consent',
		'capability'      => 'manage_options',
		'render_callback' => array( 'Gawao_Cookie_Admin', 'render_admin_page' ),
		'position'        => 58,
	)
);

/**
 * Fallback submenu under Settings (`options-general.php`) if Gawao_Suite_Core is unavailable.
 */
add_action(
	'admin_menu',
	function () {
		if ( ! class_exists( 'Gawao_Suite_Core' ) ) {
			add_options_page(
				'Gawao Cookie Consent (GDPR & PDPA)',
				'Cookie & PDPA',
				'manage_options',
				'gawao-cookie-consent',
				array( 'Gawao_Cookie_Admin', 'render_admin_page' )
			);
		}
	},
	20
);

/**
 * Add quick "Settings" link on the Plugins list screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$label         = Gawao_Cookie_I18n::admin_t( 'action_settings' );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=gawao-cookie-consent' ) ),
			esc_html( $label )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Activation: create Proof-of-Consent & DSAR tables, seed default options, and schedule daily retention prune.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( Gawao_Cookie_Consent::OPTION_KEY, false ) ) {
			add_option( Gawao_Cookie_Consent::OPTION_KEY, Gawao_Cookie_Consent::get_default_settings(), '', true );
		}
		if ( false === get_option( Gawao_Cookie_Consent::INVENTORY_KEY, false ) ) {
			add_option( Gawao_Cookie_Consent::INVENTORY_KEY, Gawao_Cookie_Consent::get_default_cookie_inventory(), '', false );
		}
		Gawao_Cookie_DB::maybe_install_tables( true );
		if ( ! wp_next_scheduled( Gawao_Cookie_Consent::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Gawao_Cookie_Consent::CRON_HOOK );
		}
	}
);

/**
 * Deactivation: unschedule daily pruning cron.
 */
register_deactivation_hook(
	__FILE__,
	function () {
		$ts = wp_next_scheduled( Gawao_Cookie_Consent::CRON_HOOK );
		if ( $ts ) {
			wp_unschedule_event( $ts, Gawao_Cookie_Consent::CRON_HOOK );
		}
	}
);

add_action( 'plugins_loaded', array( 'Gawao_Cookie_DB', 'maybe_install_tables' ) );
add_action( Gawao_Cookie_Consent::CRON_HOOK, array( 'Gawao_Cookie_DB', 'prune_expired_logs' ) );

Gawao_Cookie_Blocker::init();
Gawao_Cookie_REST::init();
Gawao_Cookie_Shortcodes::init();
Gawao_Cookie_Migrator::init();
Gawao_Cookie_Admin::init();
