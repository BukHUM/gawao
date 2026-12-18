<?php
/**
 * Gawao Web Tools — Gawao Suite Admin Settings UI
 *
 * Unified with Gawao Suite (`Gawao Suite -> Web Tools`), featuring full-width zero-overflow layout,
 * brand header + version pill, 4 KPI stat cards, pill navigation tabs, 12-item Tools & Live Radars
 * manager (including Critical CVE & Patch Radar and Live AI Pricing Matrix), Finder Quizzes manager,
 * Hub & FAQ layout switches, and dark-code Shortcode Reference.
 *
 * @package Gawao_Web_Tools
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_Admin {

	const OPTION_KEY = 'gawao_wt_settings';

	/**
	 * Register WordPress Admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_fallback_menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'handle_form_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . GAWAO_WT_BASENAME, array( __CLASS__, 'add_plugin_action_links' ) );
	}

	/**
	 * Bilingual EN / TH string helper respecting the admin user's WP Profile Language (matches Gawao Suite Core).
	 *
	 * @param string $en English text.
	 * @param string $th Thai text.
	 * @return string
	 */
	public static function t( $en, $th ) {
		if ( class_exists( 'Gawao_Suite_Core' ) && method_exists( 'Gawao_Suite_Core', 't' ) ) {
			return Gawao_Suite_Core::t( $en, $th );
		}
		$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
		if ( '' !== $th && 0 === strpos( (string) $locale, 'th' ) ) {
			return $th;
		}
		return $en;
	}

	/**
	 * Default plugin settings (stored as a single lightweight autoloaded option).
	 *
	 * @return array<string,mixed>
	 */
	public static function get_defaults() {
		$all_ids       = Gawao_WT_I18n::get_all_catalog_ids();
		$default_order = array();
		$pos           = 1;
		foreach ( $all_ids as $tid ) {
			$default_order[ $tid ] = $pos++;
		}

		return array(
			'disabled_tools'      => array(),
			'tool_order'          => $default_order,
			'featured_tools'      => array(),
			'disabled_quizzes'    => array(),
			'disabled_behavior'   => 'notice', // 'notice' | 'allow_direct'
			'hub_show_search'     => 1,
			'hub_show_filters'    => 1,
			'hub_show_counts'     => 1,
			'hub_show_quicklinks' => 0,
			'hub_show_dl_banner'  => 1,
			'hub_columns'         => 3,
			'tool_show_faq'       => 1,
			'faq_open_first'      => 1,
			'cve_sync_interval'   => 'gawao_cve_6h',
			'cve_max_items'       => 50,
		);
	}

	/**
	 * Retrieve merged & normalized settings (cached in static memory per request).
	 *
	 * @param bool $force_refresh Force reload from DB.
	 * @return array<string,mixed>
	 */
	public static function get_settings( $force_refresh = false ) {
		static $cached = null;
		if ( null !== $cached && ! $force_refresh ) {
			return $cached;
		}

		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$merged                      = array_merge( $defaults, $saved );
		$merged['disabled_tools']    = isset( $saved['disabled_tools'] ) && is_array( $saved['disabled_tools'] ) ? array_values( array_unique( array_map( 'sanitize_key', $saved['disabled_tools'] ) ) ) : array();
		$merged['featured_tools']    = isset( $saved['featured_tools'] ) && is_array( $saved['featured_tools'] ) ? array_values( array_unique( array_map( 'sanitize_key', $saved['featured_tools'] ) ) ) : array();
		$merged['disabled_quizzes']  = isset( $saved['disabled_quizzes'] ) && is_array( $saved['disabled_quizzes'] ) ? array_values( array_unique( array_map( 'sanitize_key', $saved['disabled_quizzes'] ) ) ) : array();
		$merged['disabled_behavior'] = ( isset( $merged['disabled_behavior'] ) && 'allow_direct' === $merged['disabled_behavior'] ) ? 'allow_direct' : 'notice';
		$merged['hub_columns']       = ( isset( $merged['hub_columns'] ) && 2 === (int) $merged['hub_columns'] ) ? 2 : 3;
		$valid_iv                    = array( 'gawao_cve_3h', 'gawao_cve_6h', 'gawao_cve_12h', 'daily' );
		$merged['cve_sync_interval'] = ( isset( $merged['cve_sync_interval'] ) && in_array( $merged['cve_sync_interval'], $valid_iv, true ) ) ? $merged['cve_sync_interval'] : 'gawao_cve_6h';
		$merged['cve_max_items']     = isset( $merged['cve_max_items'] ) ? max( 20, min( 100, (int) $merged['cve_max_items'] ) ) : 50;

		$order = $defaults['tool_order'];
		if ( isset( $saved['tool_order'] ) && is_array( $saved['tool_order'] ) ) {
			foreach ( $order as $tid => $def_pos ) {
				if ( isset( $saved['tool_order'][ $tid ] ) ) {
					$order[ $tid ] = max( 1, min( 999, (int) $saved['tool_order'][ $tid ] ) );
				}
			}
		}
		$merged['tool_order'] = $order;

		$cached = $merged;
		return $cached;
	}

	/**
	 * Check whether a canonical tool/radar ID is currently enabled.
	 *
	 * @param string $tool_id Canonical tool ID.
	 * @return bool
	 */
	public static function is_tool_enabled( $tool_id ) {
		$settings = self::get_settings();
		return ! in_array( $tool_id, $settings['disabled_tools'], true );
	}

	/**
	 * Check whether a quiz ID is currently enabled.
	 *
	 * @param string $quiz_id Canonical quiz ID.
	 * @return bool
	 */
	public static function is_quiz_enabled( $quiz_id ) {
		$settings = self::get_settings();
		return ! in_array( $quiz_id, $settings['disabled_quizzes'], true );
	}

	/**
	 * Add quick "Settings" link on the Plugins list screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public static function add_plugin_action_links( $links ) {
		$url           = admin_url( 'admin.php?page=gawao-web-tools' );
		$label         = self::t( 'Settings', 'ตั้งค่า' );
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Fallback submenu under Settings (`options-general.php`) ONLY if Gawao_Suite_Core is unavailable.
	 */
	public static function register_fallback_menu() {
		if ( ! class_exists( 'Gawao_Suite_Core' ) ) {
			add_options_page(
				'Gawao Web Tools',
				'Gawao Web Tools',
				'manage_options',
				'gawao-web-tools',
				array( __CLASS__, 'render_page' )
			);
		}
	}

	/**
	 * Enqueue Gawao Suite-styled admin CSS strictly on our settings screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-web-tools' ) ) {
			return;
		}
		wp_enqueue_style(
			'gawao-wt-admin',
			GAWAO_WT_URL . 'assets/css/gwt-admin.css',
			array(),
			GAWAO_WT_VERSION
		);
	}

	/**
	 * Process settings form submission securely.
	 */
	public static function handle_form_save() {
		if ( ! isset( $_POST['gawao_wt_save_settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gawao_wt_settings_action', 'gawao_wt_settings_nonce' );

		$all_tools   = Gawao_WT_I18n::get_all_catalog_ids();
		$all_quizzes = array( 'wifi-mesh-finder', 'ai-tool-finder', 'crypto-wallet-finder', 'work-monitor-finder' );

		$enabled_posted = isset( $_POST['enabled_tools'] ) && is_array( $_POST['enabled_tools'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['enabled_tools'] ) )
			: array();

		$disabled_tools = array();
		foreach ( $all_tools as $tid ) {
			if ( ! in_array( $tid, $enabled_posted, true ) ) {
				$disabled_tools[] = $tid;
			}
		}

		$featured_posted = isset( $_POST['featured_tools'] ) && is_array( $_POST['featured_tools'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['featured_tools'] ) )
			: array();
		$featured_tools  = array_values( array_intersect( $all_tools, $featured_posted ) );

		$tool_order = array();
		$raw_order  = isset( $_POST['tool_order'] ) && is_array( $_POST['tool_order'] )
			? wp_unslash( $_POST['tool_order'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			: array();
		$idx        = 1;
		foreach ( $all_tools as $tid ) {
			$tool_order[ $tid ] = isset( $raw_order[ $tid ] ) ? max( 1, min( 999, (int) $raw_order[ $tid ] ) ) : $idx;
			$idx++;
		}

		$enabled_q_posted = isset( $_POST['enabled_quizzes'] ) && is_array( $_POST['enabled_quizzes'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['enabled_quizzes'] ) )
			: array();
		$disabled_quizzes = array();
		foreach ( $all_quizzes as $qid ) {
			if ( ! in_array( $qid, $enabled_q_posted, true ) ) {
				$disabled_quizzes[] = $qid;
			}
		}

		$behavior = isset( $_POST['disabled_behavior'] ) ? sanitize_key( wp_unslash( $_POST['disabled_behavior'] ) ) : 'notice';
		if ( ! in_array( $behavior, array( 'notice', 'allow_direct' ), true ) ) {
			$behavior = 'notice';
		}

		$cols       = isset( $_POST['hub_columns'] ) ? (int) $_POST['hub_columns'] : 3;
		$cols       = ( 2 === $cols ) ? 2 : 3;
		$cve_iv     = isset( $_POST['cve_sync_interval'] ) ? sanitize_key( wp_unslash( $_POST['cve_sync_interval'] ) ) : 'gawao_cve_6h';
		if ( ! in_array( $cve_iv, array( 'gawao_cve_3h', 'gawao_cve_6h', 'gawao_cve_12h', 'daily' ), true ) ) {
			$cve_iv = 'gawao_cve_6h';
		}
		$cve_max    = isset( $_POST['cve_max_items'] ) ? max( 20, min( 100, (int) $_POST['cve_max_items'] ) ) : 50;
		$active_tab = isset( $_POST['gawao_wt_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['gawao_wt_active_tab'] ) ) : 'tools';
		if ( ! in_array( $active_tab, array( 'tools', 'cve', 'hub', 'quizzes', 'shortcodes' ), true ) ) {
			$active_tab = 'tools';
		}

		$new_settings = array(
			'disabled_tools'      => $disabled_tools,
			'tool_order'          => $tool_order,
			'featured_tools'      => $featured_tools,
			'disabled_quizzes'    => $disabled_quizzes,
			'disabled_behavior'   => $behavior,
			'hub_show_search'     => ! empty( $_POST['hub_show_search'] ) ? 1 : 0,
			'hub_show_filters'    => ! empty( $_POST['hub_show_filters'] ) ? 1 : 0,
			'hub_show_counts'     => ! empty( $_POST['hub_show_counts'] ) ? 1 : 0,
			'hub_show_quicklinks' => ! empty( $_POST['hub_show_quicklinks'] ) ? 1 : 0,
			'hub_show_dl_banner'  => ! empty( $_POST['hub_show_dl_banner'] ) ? 1 : 0,
			'hub_columns'         => $cols,
			'tool_show_faq'       => ! empty( $_POST['tool_show_faq'] ) ? 1 : 0,
			'faq_open_first'      => ! empty( $_POST['faq_open_first'] ) ? 1 : 0,
			'cve_sync_interval'   => $cve_iv,
			'cve_max_items'       => $cve_max,
		);

		update_option( self::OPTION_KEY, $new_settings, true );
		self::get_settings( true );

		if ( class_exists( 'Gawao_WT_CVE_Radar' ) ) {
			Gawao_WT_CVE_Radar::reschedule( $cve_iv );
		}

		// Flush page caches if Super Page Cache / LiteSpeed / WP Rocket is present
		if ( has_action( 'swcfpc_purge_cache' ) ) {
			do_action( 'swcfpc_purge_cache' );
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'gawao-web-tools',
					'tab'     => $active_tab,
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Locate published WordPress Pages mapped to each tool & live radar across all 6 languages.
	 *
	 * @return array<string,array<string,string>> tool_id => array( lang => url )
	 */
	private static function get_admin_tool_page_map() {
		$map   = array();
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 150,
				's'              => '[gawao_tool',
				'no_found_rows'  => true,
				'lang'           => '',
			)
		);
		foreach ( $pages as $p ) {
			if ( preg_match( '/\[gawao_tool\b[^\]]*id=["\']?([a-z0-9_-]+)/i', $p->post_content, $m ) ) {
				$cid = Gawao_WT_I18n::normalize_tool_id( $m[1] );
				if ( '' === $cid ) {
					continue;
				}
				$plang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $p->ID, 'slug' ) : 'th';
				if ( '' === $plang ) {
					$plang = 'th';
				}
				if ( ! isset( $map[ $cid ] ) ) {
					$map[ $cid ] = array();
				}
				$map[ $cid ][ $plang ] = get_permalink( $p->ID );
			}
		}

		// Also populate Live Reference Radars & Matrices (Critical CVE Radar + Live AI Pricing Matrix)
		$matrix_map = Gawao_WT_I18n::get_live_matrix_page_map();
		foreach ( $matrix_map as $mid => $lang_ids ) {
			$map[ $mid ] = array();
			foreach ( $lang_ids as $lg => $pid ) {
				$resolved_id = (int) $pid;
				if ( function_exists( 'pll_get_post' ) ) {
					$tr = (int) pll_get_post( (int) $lang_ids['th'], $lg );
					if ( $tr > 0 ) {
						$resolved_id = $tr;
					}
				}
				if ( $resolved_id > 0 && in_array( get_post_status( $resolved_id ), array( 'publish', 'draft' ), true ) ) {
					$u = get_permalink( $resolved_id );
					if ( $u ) {
						$map[ $mid ][ $lg ] = $u;
					}
				}
			}
		}

		return $map;
	}

	/**
	 * Render the Gawao Suite-aligned WordPress Admin Settings UI.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$is_th      = ( 0 === strpos( (string) ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() ), 'th' ) );
		$ui_lang    = $is_th ? 'th' : 'en';
		$settings   = self::get_settings( true );
		$catalog    = Gawao_WT_I18n::get_tools_catalog( $ui_lang, true );
		$page_map   = self::get_admin_tool_page_map();
		$hub_url    = Gawao_WT_I18n::get_hub_url( $ui_lang );
		$cve_url    = Gawao_WT_I18n::get_tool_permalink( 'critical-cve-patch-radar', $ui_lang );
		$ai_mx_url  = Gawao_WT_I18n::get_tool_permalink( 'ai-pricing-quota-matrix', $ui_lang );
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'tools'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $active_tab, array( 'tools', 'cve', 'hub', 'quizzes', 'shortcodes' ), true ) ) {
			$active_tab = 'tools';
		}

		$cve_raw_cache = class_exists( 'Gawao_WT_CVE_Radar' ) ? get_option( Gawao_WT_CVE_Radar::CACHE_OPTION, false ) : false;
		$cve_has_cache = is_array( $cve_raw_cache ) && ! empty( $cve_raw_cache['items'] );
		$cve_is_v2     = $cve_has_cache && ! empty( $cve_raw_cache['engine_ver'] ) && (int) $cve_raw_cache['engine_ver'] >= 2;
		$cve_total_cnt = $cve_has_cache ? count( $cve_raw_cache['items'] ) : 0;
		$cve_kev_cnt   = ( $cve_has_cache && isset( $cve_raw_cache['kev_count'] ) ) ? (int) $cve_raw_cache['kev_count'] : 0;
		$cve_nvd_cnt   = ( $cve_has_cache && isset( $cve_raw_cache['nvd_count'] ) ) ? (int) $cve_raw_cache['nvd_count'] : 0;
		$cve_day0_cnt  = ( $cve_has_cache && isset( $cve_raw_cache['day0_count'] ) ) ? (int) $cve_raw_cache['day0_count'] : 0;
		$cve_match_cnt = ( $cve_has_cache && isset( $cve_raw_cache['gawao_matched'] ) ) ? (int) $cve_raw_cache['gawao_matched'] : 0;
		$cve_last_str  = ( $cve_has_cache && ! empty( $cve_raw_cache['synced_ts'] ) )
			? ( function_exists( 'wp_date' ) ? wp_date( 'Y-m-d H:i:s', (int) $cve_raw_cache['synced_ts'] ) : gmdate( 'Y-m-d H:i:s', (int) $cve_raw_cache['synced_ts'] ) )
			: self::t( 'Pending first sync...', 'กำลังซิงก์ครั้งแรก...' );
		$cve_next_ts   = ( class_exists( 'Gawao_WT_CVE_Radar' ) && function_exists( 'wp_next_scheduled' ) ) ? wp_next_scheduled( Gawao_WT_CVE_Radar::CRON_HOOK ) : false;
		$cve_next_str  = $cve_next_ts
			? ( function_exists( 'wp_date' ) ? wp_date( 'Y-m-d H:i', (int) $cve_next_ts ) : gmdate( 'Y-m-d H:i', (int) $cve_next_ts ) )
			: self::t( 'Scheduled on next visit', 'ตั้งเวลาอัตโนมัติแล้ว' );

		$enabled_tools_count = 0;
		$enabled_live_count  = 0;
		foreach ( $catalog as $t ) {
			if ( ! empty( $t['is_enabled'] ) ) {
				$enabled_tools_count++;
				if ( ! empty( $t['is_live'] ) ) {
					$enabled_live_count++;
				}
			}
		}

		$quizzes_meta = array(
			'wifi-mesh-finder'     => self::t(
				'Wi-Fi 7 Router vs Mesh Node Planner (30-Second Decision Quiz)',
				'ช่วยเลือกเราเตอร์ Wi-Fi 7 vs Mesh Wi-Fi ตามขนาดบ้านและชั้น'
			),
			'ai-tool-finder'       => self::t(
				'Best AI Subscription & Workflow Matcher',
				'ช่วยเลือกเครื่องมือ AI & แพ็กเกจรายเดือนที่คุ้มกับงานที่สุด'
			),
			'crypto-wallet-finder' => self::t(
				'Cold vs Hot Crypto Wallet Security Matcher (Includes NFA Notice)',
				'ช่วยเลือกกระเป๋าคริปโต Cold vs Hot Wallet (พร้อมกล่องคำเตือนความเสี่ยง NFA)'
			),
			'work-monitor-finder'  => self::t(
				'Work & Photo Editing Monitor Finder (IPS vs OLED / 4K Scaling)',
				'ช่วยเลือกสเปกจอทำงาน & แต่งภาพ (IPS vs OLED / 4K Scaling)'
			),
		);

		$enabled_quiz_count = 0;
		foreach ( array_keys( $quizzes_meta ) as $qid ) {
			if ( ! in_array( $qid, $settings['disabled_quizzes'], true ) ) {
				$enabled_quiz_count++;
			}
		}
		?>
		<div class="wrap gawao-wt-wrap">
			<!-- Header Card (Gawao Suite Design System) -->
			<div class="gawao-wt-header">
				<div class="gawao-wt-brand">
					<div class="gawao-wt-logo">
						<span class="dashicons dashicons-admin-tools"></span>
					</div>
					<div>
						<h1>
							Gawao Web Tools
							<span class="gawao-wt-pill">v<?php echo esc_html( GAWAO_WT_VERSION ); ?></span>
						</h1>
						<p class="gawao-wt-sub">
							<?php echo esc_html( self::t( 'Manage 100% client-side interactive tools, live CVE/AI reference radars, 30-second finder quizzes, and 6-language /tools/ hub.', 'จัดการเครื่องมือออนไลน์ เรดาร์ช่องโหว่ CVE ตารางราคา AI และแบบทดสอบช่วยเลือกบนหน้ารวม /tools/ ครบทั้ง 6 ภาษา' ) ); ?>
						</p>
					</div>
				</div>

				<div class="gawao-wt-actions">
					<a href="<?php echo esc_url( $hub_url ); ?>" target="_blank" rel="noopener" class="button gawao-wt-btn">
						<span class="dashicons dashicons-external"></span>
						<span><?php echo esc_html( self::t( 'Open /tools/', 'เปิดหน้า /tools/' ) ); ?></span>
					</a>
					<a href="<?php echo esc_url( $cve_url ); ?>" target="_blank" rel="noopener" class="button gawao-wt-btn">
						<span class="dashicons dashicons-shield"></span>
						<span><?php echo esc_html( self::t( 'CVE Radar', 'เรดาร์ CVE' ) ); ?></span>
					</a>
					<a href="<?php echo esc_url( $ai_mx_url ); ?>" target="_blank" rel="noopener" class="button gawao-wt-btn">
						<span class="dashicons dashicons-chart-bar"></span>
						<span><?php echo esc_html( self::t( 'AI Pricing Matrix', 'ตารางราคา AI' ) ); ?></span>
					</a>
					<?php if ( class_exists( 'Gawao_Suite_Core' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-suite' ) ); ?>" class="button gawao-wt-btn">
							<span class="dashicons dashicons-screenoptions"></span>
							<span><?php echo esc_html( self::t( 'Suite Dashboard', 'แดชบอร์ดรวม (Suite)' ) ); ?></span>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<!-- KPI Stats Strip -->
			<div class="gawao-wt-stats">
				<div class="gawao-wt-stat">
					<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Active Tools & Radars', 'เครื่องมือ & เรดาร์ที่เปิดใช้' ) ); ?></span>
					<strong class="gawao-wt-stat-val is-blue" id="gwt-stat-active-tools">
						<?php echo (int) $enabled_tools_count . ' / ' . (int) count( $catalog ); ?>
					</strong>
				</div>
				<div class="gawao-wt-stat">
					<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Live Reference Radars', 'ตารางข้อมูลสด (CVE + AI)' ) ); ?></span>
					<strong class="gawao-wt-stat-val is-green">
						<?php echo (int) $enabled_live_count . ' / 2'; ?>
					</strong>
				</div>
				<div class="gawao-wt-stat">
					<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Active Finder Quizzes', 'แบบทดสอบ 30 วินาที' ) ); ?></span>
					<strong class="gawao-wt-stat-val is-purple">
						<?php echo (int) $enabled_quiz_count . ' / ' . (int) count( $quizzes_meta ); ?>
					</strong>
				</div>
				<div class="gawao-wt-stat">
					<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Multilingual Coverage', 'ภาษาที่เชื่อมต่อ (Polylang)' ) ); ?></span>
					<strong class="gawao-wt-stat-val is-text">TH · EN · VI · DE · FR · ZH</strong>
				</div>
			</div>

			<?php if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="gawao-wt-toast is-ok">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( self::t( 'Settings saved and page cache purged successfully.', 'บันทึกการตั้งค่า Gawao Web Tools และล้างแคชหน้าเว็บเรียบร้อยแล้ว' ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- Pill Navigation Tabs (Matches Gawao Suite) -->
			<div class="gawao-wt-tabs" role="tablist">
				<button type="button"
					class="gawao-wt-tab <?php echo 'tools' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="tools"
					role="tab"
					aria-selected="<?php echo 'tools' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-admin-tools"></span>
					<span><?php echo esc_html( self::t( 'Tools & Live Radars', 'จัดการเครื่องมือ & เรดาร์' ) ); ?></span>
					<span class="gawao-wt-tab-count"><?php echo (int) count( $catalog ); ?></span>
				</button>

				<button type="button"
					class="gawao-wt-tab <?php echo 'cve' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="cve"
					role="tab"
					aria-selected="<?php echo 'cve' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-shield"></span>
					<span><?php echo esc_html( self::t( 'CVE Auto-Radar', 'เรดาร์ CVE อัตโนมัติ' ) ); ?></span>
					<span class="gawao-wt-tab-count" id="gwt-tab-cve-count"><?php echo (int) $cve_total_cnt; ?></span>
				</button>

				<button type="button"
					class="gawao-wt-tab <?php echo 'hub' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="hub"
					role="tab"
					aria-selected="<?php echo 'hub' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-layout"></span>
					<span><?php echo esc_html( self::t( 'Hub & FAQ Settings', 'ตั้งค่าหน้า /tools/ & FAQ' ) ); ?></span>
				</button>

				<button type="button"
					class="gawao-wt-tab <?php echo 'quizzes' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="quizzes"
					role="tab"
					aria-selected="<?php echo 'quizzes' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-forms"></span>
					<span><?php echo esc_html( self::t( '30s Finder Quizzes', 'แบบทดสอบ 30 วินาที' ) ); ?></span>
					<span class="gawao-wt-tab-count"><?php echo (int) count( $quizzes_meta ); ?></span>
				</button>

				<button type="button"
					class="gawao-wt-tab <?php echo 'shortcodes' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="shortcodes"
					role="tab"
					aria-selected="<?php echo 'shortcodes' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-shortcode"></span>
					<span><?php echo esc_html( self::t( 'Shortcodes & API', 'คู่มือ Shortcode & API' ) ); ?></span>
				</button>
			</div>

			<form method="post" action="" id="gawao-wt-settings-form">
				<?php wp_nonce_field( 'gawao_wt_settings_action', 'gawao_wt_settings_nonce' ); ?>
				<input type="hidden" name="gawao_wt_save_settings" value="1" />
				<input type="hidden" name="gawao_wt_active_tab" id="gawao-wt-active-tab" value="<?php echo esc_attr( $active_tab ); ?>" />

				<!-- TAB 1: TOOLS & LIVE RADARS MANAGER -->
				<div class="gawao-wt-panel <?php echo 'tools' === $active_tab ? 'is-active' : ''; ?>" data-panel="tools">
					<div class="gawao-wt-card">
						<div class="gawao-wt-card-head">
							<h2 class="gawao-wt-card-title">
								<span class="dashicons dashicons-yes-alt"></span>
								<span><?php echo esc_html( self::t( 'Tools & Live Reference Radars Visibility', 'เลือกเปิด/ปิดเครื่องมือออนไลน์ & เรดาร์ข้อมูลสด และจัดลำดับการ์ด' ) ); ?></span>
							</h2>
							<div style="display:flex;gap:8px;">
								<button type="button" class="button gawao-wt-btn gawao-wt-btn-sm" id="gwt-enable-all">
									<?php echo esc_html( self::t( 'Enable All', 'เปิดทั้งหมด' ) ); ?>
								</button>
								<button type="button" class="button gawao-wt-btn gawao-wt-btn-sm" id="gwt-disable-all">
									<?php echo esc_html( self::t( 'Disable All', 'ปิดทั้งหมด' ) ); ?>
								</button>
							</div>
						</div>

						<p class="gawao-wt-lead">
							<?php echo esc_html( self::t( 'Toggle switches control which tools and live radars appear on the /tools/ directory across all 6 languages. Use the Up/Down arrows to reorder cards.', 'สวิตช์ด้านล่างใช้ควบคุมว่าจะให้เครื่องมือหรือตารางเรดาร์ตัวใดแสดงบนหน้า /tools/ (มีผลอัตโนมัติครบทั้ง 6 ภาษา) และกดลูกศรขึ้น/ลงเพื่อจัดลำดับการ์ดได้ทันที' ) ); ?>
						</p>

						<div class="gawao-wt-table-wrap">
							<table class="gawao-wt-table" id="gwt-tools-admin-table">
								<thead>
									<tr>
										<th style="width:76px;"><?php echo esc_html( self::t( 'Active', 'แสดงผล' ) ); ?></th>
										<th style="width:124px;"><?php echo esc_html( self::t( 'Order', 'ลำดับ' ) ); ?></th>
										<th><?php echo esc_html( self::t( 'Tool / Radar Name & Shortcode', 'ชื่อเครื่องมือ / เรดาร์ & Shortcode' ) ); ?></th>
										<th style="width:190px;"><?php echo esc_html( self::t( 'Filter Category', 'หมวดหมู่ (Filter)' ) ); ?></th>
										<th style="width:88px;text-align:center;"><?php echo esc_html( self::t( 'Featured', 'แนะนำ' ) ); ?></th>
										<th style="width:248px;"><?php echo esc_html( self::t( 'Live Pages (6 Languages)', 'ลิงก์หน้าเว็บจริง (6 ภาษา)' ) ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									$row_pos = 1;
									foreach ( $catalog as $tid => $tool ) :
										$is_on   = ! empty( $tool['is_enabled'] );
										$is_feat = in_array( $tid, $settings['featured_tools'], true );
										$is_live = ! empty( $tool['is_live'] );
										$sc_code = $is_live ? ( '/tools/' . $tid . '/' ) : ( '[gawao_tool id="' . $tid . '"]' );
										$t_langs = isset( $page_map[ $tid ] ) ? $page_map[ $tid ] : array();
										?>
										<tr class="gwt-adm-row<?php echo $is_on ? '' : ' is-disabled'; ?>">
											<td>
												<label class="gawao-wt-switch" title="<?php echo esc_attr( self::t( 'Enable or disable this item', 'เปิด/ปิดการแสดงผลรายการนี้' ) ); ?>">
													<input type="checkbox" class="gwt-tool-toggle" name="enabled_tools[]" value="<?php echo esc_attr( $tid ); ?>" <?php checked( $is_on ); ?> />
													<span class="gawao-wt-switch-ui"></span>
												</label>
											</td>
											<td>
												<div class="gawao-wt-order-box">
													<input type="number" min="1" max="99" class="gawao-wt-order-input" name="tool_order[<?php echo esc_attr( $tid ); ?>]" value="<?php echo (int) $row_pos; ?>" />
													<button type="button" class="gawao-wt-move" data-move="up" title="Up">&uarr;</button>
													<button type="button" class="gawao-wt-move" data-move="down" title="Down">&darr;</button>
												</div>
											</td>
											<td>
												<div class="gawao-wt-item-head">
													<span class="gawao-wt-item-name"><?php echo esc_html( $tool['name'] ); ?></span>
													<?php if ( $is_live ) : ?>
														<span class="gawao-wt-kind-badge">LIVE RADAR</span>
													<?php endif; ?>
												</div>
												<code class="gawao-wt-code-inline"><?php echo esc_html( $sc_code ); ?></code>
												<button type="button" class="gawao-wt-copy-mini" data-copy="<?php echo esc_attr( $is_live ? $tool['url'] : $sc_code ); ?>">
													<?php echo esc_html( self::t( 'Copy', 'คัดลอก' ) ); ?>
												</button>
											</td>
											<td>
												<span class="gawao-wt-cat gawao-wt-cat-<?php echo esc_attr( $tool['category'] ); ?>">
													<?php echo esc_html( $tool['cat_label'] ); ?>
												</span>
											</td>
											<td style="text-align:center;">
												<input type="checkbox" name="featured_tools[]" value="<?php echo esc_attr( $tid ); ?>" <?php checked( $is_feat ); ?> />
											</td>
											<td>
												<?php if ( ! empty( $t_langs ) ) : ?>
													<div class="gawao-wt-langs">
														<?php foreach ( array( 'th', 'en', 'vi', 'de', 'fr', 'zh' ) as $lg ) : ?>
															<?php if ( ! empty( $t_langs[ $lg ] ) ) : ?>
																<a href="<?php echo esc_url( $t_langs[ $lg ] ); ?>" target="_blank" rel="noopener" class="gawao-wt-lang-pill"><?php echo esc_html( $lg ); ?></a>
															<?php endif; ?>
														<?php endforeach; ?>
													</div>
												<?php else : ?>
													<span style="color:#94a3b8;font-size:12px;"><?php echo esc_html( self::t( 'No page found', 'ยังไม่พบหน้าเพจ' ) ); ?></span>
												<?php endif; ?>
											</td>
										</tr>
										<?php
										$row_pos++;
									endforeach;
									?>
								</tbody>
							</table>
						</div>

						<div class="gawao-wt-card-foot">
							<div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;">
								<strong style="font-size:13px;color:#475569;"><?php echo esc_html( self::t( 'Direct URL behavior when disabled:', 'เมื่อปิดรายการแล้วมีคนเข้าผ่าน URL ตรง:' ) ); ?></strong>
								<select name="disabled_behavior" class="gawao-wt-select">
									<option value="notice" <?php selected( $settings['disabled_behavior'], 'notice' ); ?>>
										<?php echo esc_html( self::t( 'Hide from /tools/ & show temporary maintenance notice on page', 'ซ่อนจาก /tools/ และแสดงกล่องแจ้งปิดปรับปรุงชั่วคราวบนหน้าเพจนั้น' ) ); ?>
									</option>
									<option value="allow_direct" <?php selected( $settings['disabled_behavior'], 'allow_direct' ); ?>>
										<?php echo esc_html( self::t( 'Hide from /tools/ directory only (direct URL stays usable)', 'ซ่อนเฉพาะการ์ดในหน้ารวม /tools/ แต่ยังเข้าใช้งานผ่านลิงก์ตรงได้' ) ); ?>
									</option>
								</select>
							</div>

							<button type="submit" class="button button-primary gawao-wt-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( self::t( 'Save Settings', 'บันทึกการตั้งค่า' ) ); ?></span>
							</button>
						</div>
					</div>
				</div>

				<!-- TAB 1B: AUTOMATIC GLOBAL CVE RADAR ENGINE -->
				<div class="gawao-wt-panel <?php echo 'cve' === $active_tab ? 'is-active' : ''; ?>" data-panel="cve">
					<div class="gawao-wt-card">
						<div class="gawao-wt-card-head">
							<h2 class="gawao-wt-card-title">
								<span class="dashicons dashicons-shield"></span>
								<span><?php echo esc_html( self::t( 'Global 4-Source Automatic CVE & Day-0 Exploit Radar', 'ระบบติดตามช่องโหว่ CVE & Day-0 Exploit ทั่วโลกอัตโนมัติ (4 แหล่งข้อมูล)' ) ); ?></span>
							</h2>
							<button type="button" class="button gawao-wt-btn" id="gwt-btn-sync-cve" data-needs-init="<?php echo $cve_is_v2 ? '0' : '1'; ?>">
								<span class="dashicons dashicons-update"></span>
								<span id="gwt-sync-cve-label"><?php echo esc_html( self::t( 'Sync Global CVEs Now', 'ซิงก์ข้อมูล CVE ทั่วโลกเดี๋ยวนี้' ) ); ?></span>
							</button>
						</div>

						<p class="gawao-wt-lead">
							<?php echo esc_html( self::t( 'Automatically polls 4 official global feeds via WP-Cron: (1) US CISA KEV active exploits, (2) NIST NVD Critical CVSS 9.0+, (3) Openwall oss-security + Red Hat Security API for Day-0 Linux Kernel/Container LPE exploits (CVSS 7.5+), and (4) GitHub Reviewed Critical Security Advisories.', 'เซิร์ฟเวอร์ WordPress ตรวจสอบอัตโนมัติจาก 4 แหล่งข้อมูลทั่วโลก: (1) CISA KEV ช่องโหว่ที่ถูกโจมตีจริง, (2) NIST NVD วิกฤต CVSS 9.0+, (3) Openwall oss-security + Red Hat Security API ดักช่องโหว่ Linux/Container ยึดสิทธิ์ ROOT ที่มี Public Exploit ตั้งแต่วันแรก และ (4) GitHub Reviewed Critical Advisories' ) ); ?>
						</p>

						<div class="gawao-wt-stats" style="margin-bottom:20px;">
							<div class="gawao-wt-stat" style="background:#f8fafc;">
								<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Last Global Sync', 'ซิงก์ข้อมูลล่าสุด' ) ); ?></span>
								<strong class="gawao-wt-stat-val is-text is-blue" id="gwt-cve-last-sync"><?php echo esc_html( $cve_last_str ); ?></strong>
							</div>
							<div class="gawao-wt-stat" style="background:#f8fafc;">
								<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Cached CVEs (KEV + NVD)', 'จำนวน CVE ในเรดาร์' ) ); ?></span>
								<strong class="gawao-wt-stat-val is-green" id="gwt-cve-total-val"><?php echo (int) $cve_total_cnt; ?></strong>
							</div>
							<div class="gawao-wt-stat" style="background:#f8fafc;">
								<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Sources (KEV / NVD / Day-0)', 'แหล่งที่มา (KEV / NVD / Day-0)' ) ); ?></span>
								<strong class="gawao-wt-stat-val is-text" id="gwt-cve-split-val"><?php echo (int) $cve_kev_cnt . ' KEV · ' . (int) $cve_nvd_cnt . ' NVD · ' . (int) $cve_day0_cnt . ' Day-0'; ?></strong>
							</div>
							<div class="gawao-wt-stat" style="background:#f8fafc;">
								<span class="gawao-wt-stat-label"><?php echo esc_html( self::t( 'Next Scheduled Check', 'รอบตรวจอัตโนมัติถัดไป' ) ); ?></span>
								<strong class="gawao-wt-stat-val is-text"><?php echo esc_html( $cve_next_str ); ?></strong>
							</div>
						</div>

						<div class="gawao-wt-inline-field">
							<div class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Automatic Background Check Interval (WP-Cron)', 'ความถี่ในการตรวจสอบ CVE ทั่วโลกอัตโนมัติ (WP-Cron)' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Runs completely in the background with zero impact on visitor page load speed.', 'ทำงานเบื้องหลังบนเซิร์ฟเวอร์โดยไม่หน่วงความเร็วเวลาคนเปิดหน้าเว็บ' ) ); ?></small>
							</div>
							<select name="cve_sync_interval" class="gawao-wt-select">
								<option value="gawao_cve_3h" <?php selected( $settings['cve_sync_interval'], 'gawao_cve_3h' ); ?>><?php echo esc_html( self::t( 'Every 3 Hours (High Alert)', 'ทุก 3 ชั่วโมง (ถี่พิเศษ)' ) ); ?></option>
								<option value="gawao_cve_6h" <?php selected( $settings['cve_sync_interval'], 'gawao_cve_6h' ); ?>><?php echo esc_html( self::t( 'Every 6 Hours (Recommended · 4x/day)', 'ทุก 6 ชั่วโมง (ค่าแนะนำ · วันละ 4 รอบ)' ) ); ?></option>
								<option value="gawao_cve_12h" <?php selected( $settings['cve_sync_interval'], 'gawao_cve_12h' ); ?>><?php echo esc_html( self::t( 'Every 12 Hours (2x/day)', 'ทุก 12 ชั่วโมง (วันละ 2 รอบ)' ) ); ?></option>
								<option value="daily" <?php selected( $settings['cve_sync_interval'], 'daily' ); ?>><?php echo esc_html( self::t( 'Every 24 Hours (Daily)', 'ทุก 24 ชั่วโมง (วันละ 1 รอบ)' ) ); ?></option>
							</select>
						</div>

						<hr class="gawao-wt-sep" />

						<div class="gawao-wt-inline-field">
							<div class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Maximum Advisories Displayed on Radar Table', 'จำนวนรายการช่องโหว่สูงสุดที่แสดงบนตารางเรดาร์' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Matched Gawao security articles: ', 'พบข่าวความปลอดภัยบน Gawao ที่เชื่อมกับรหัส CVE อัตโนมัติแล้ว: ' ) . (int) $cve_match_cnt ); ?></small>
							</div>
							<select name="cve_max_items" class="gawao-wt-select">
								<option value="30" <?php selected( (int) $settings['cve_max_items'], 30 ); ?>><?php echo esc_html( self::t( 'Latest 30 CVEs', '30 รายการล่าสุด' ) ); ?></option>
								<option value="50" <?php selected( (int) $settings['cve_max_items'], 50 ); ?>><?php echo esc_html( self::t( 'Latest 50 CVEs', '50 รายการล่าสุด' ) ); ?></option>
								<option value="60" <?php selected( (int) $settings['cve_max_items'], 60 ); ?>><?php echo esc_html( self::t( 'Latest 60 CVEs (Default)', '60 รายการล่าสุด (ค่ามาตรฐาน)' ) ); ?></option>
								<option value="90" <?php selected( (int) $settings['cve_max_items'], 90 ); ?>><?php echo esc_html( self::t( 'Latest 90 CVEs', '90 รายการล่าสุด' ) ); ?></option>
							</select>
						</div>

						<div class="gawao-wt-card-foot" style="justify-content:space-between;">
							<a href="<?php echo esc_url( $cve_url ); ?>" target="_blank" rel="noopener" class="button gawao-wt-btn">
								<span class="dashicons dashicons-external"></span>
								<span><?php echo esc_html( self::t( 'View Live CVE Radar Page', 'เปิดดูหน้าเรดาร์ CVE หน้าบ้าน' ) ); ?></span>
							</a>
							<button type="submit" class="button button-primary gawao-wt-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( self::t( 'Save Settings', 'บันทึกการตั้งค่า' ) ); ?></span>
							</button>
						</div>
					</div>
				</div>

				<!-- TAB 2: HUB & FAQ LAYOUT SETTINGS -->
				<div class="gawao-wt-panel <?php echo 'hub' === $active_tab ? 'is-active' : ''; ?>" data-panel="hub">
					<div class="gawao-wt-card">
						<div class="gawao-wt-card-head">
							<h2 class="gawao-wt-card-title">
								<span class="dashicons dashicons-layout"></span>
								<span><?php echo esc_html( self::t( 'Directory Hub (/tools/) & Tool FAQ Display Options', 'ตั้งค่าการแสดงผลหน้ารวม /tools/ และส่วนคำถามที่พบบ่อย (FAQ)' ) ); ?></span>
							</h2>
						</div>

						<label class="gawao-wt-switch-row">
							<input type="checkbox" name="hub_show_filters" value="1" <?php checked( ! empty( $settings['hub_show_filters'] ) ); ?> />
							<span class="gawao-wt-switch-ui"></span>
							<span class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Show Category Filter Bar on /tools/', 'แสดงแถบปุ่มกรองหมวดหมู่บนหน้า /tools/' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Instant 0-ms filtering across Hardware, AI & LLM, Office & Privacy, and Linux & Server.', 'กรองการ์ดตามหมวด แกดเจ็ต & ฮาร์ดแวร์, AI & LLM, ออฟฟิศ & ความเป็นส่วนตัว และ Linux & เซิร์ฟเวอร์ แบบ 0 ms' ) ); ?></small>
							</span>
						</label>

						<hr class="gawao-wt-sep" />

						<label class="gawao-wt-switch-row">
							<input type="checkbox" name="hub_show_counts" value="1" <?php checked( ! empty( $settings['hub_show_counts'] ) ); ?> />
							<span class="gawao-wt-switch-ui"></span>
							<span class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Show Tool Count Numbers Inside Filter Tabs', 'แสดงตัวเลขจำนวนเครื่องมือบนปุ่มหมวดหมู่' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Automatically updates counts as visitors filter or type in the search field.', 'คำนวณและอัปเดตจำนวนเครื่องมือที่เปิดใช้งานอยู่ในแต่ละหมวดอัตโนมัติ' ) ); ?></small>
							</span>
						</label>

						<hr class="gawao-wt-sep" />

						<label class="gawao-wt-switch-row">
							<input type="checkbox" name="hub_show_search" value="1" <?php checked( ! empty( $settings['hub_show_search'] ) ); ?> />
							<span class="gawao-wt-switch-ui"></span>
							<span class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Show Instant Search Box (with "/" Keyboard Shortcut)', 'แสดงช่องค้นหาเครื่องมือแบบทันที (รองรับปุ่มลัด "/")' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Lets users press "/" anywhere on /tools/ to jump straight into instant keyword filtering.', 'ค้นหาตามชื่อและคีย์เวิร์ดทันที พร้อมกดปุ่ม / บนคีย์บอร์ดเพื่อโฟกัสช่องค้นหา' ) ); ?></small>
							</span>
						</label>

						<hr class="gawao-wt-sep" />

						<label class="gawao-wt-switch-row">
							<input type="checkbox" name="tool_show_faq" value="1" <?php checked( ! empty( $settings['tool_show_faq'] ) ); ?> />
							<span class="gawao-wt-switch-ui"></span>
							<span class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Enable 2-Column Editorial Guide & Collapsible FAQ Accordion + FAQPage Schema', 'แสดงส่วนคู่มือ & คำถามที่พบบ่อยแบบ 2 คอลัมน์พับเก็บได้ (FAQ Accordion) ใต้เครื่องมือ' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Formats trailing H2/H3 documentation below each tool into a clean 2-column layout and outputs Google FAQPage JSON-LD.', 'จัดระเบียบเนื้อหาวิธีใช้และคำถามพบบ่อยใต้เครื่องมือให้อ่านง่าย พร้อมฝัง FAQPage JSON-LD Schema อัตโนมัติ' ) ); ?></small>
							</span>
						</label>

						<hr class="gawao-wt-sep" />

						<label class="gawao-wt-switch-row">
							<input type="checkbox" name="faq_open_first" value="1" <?php checked( ! empty( $settings['faq_open_first'] ) ); ?> />
							<span class="gawao-wt-switch-ui"></span>
							<span class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Expand First FAQ Answer by Default', 'กางคำถามที่พบบ่อยข้อแรกไว้เป็นค่าเริ่มต้น' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Shows the first FAQ answer immediately while keeping remaining items neatly collapsed.', 'ช่วยให้ผู้อ่านเห็นคำตอบข้อแรกทันทีโดยไม่ต้องกดกางเองทุกข้อ' ) ); ?></small>
							</span>
						</label>

						<hr class="gawao-wt-sep" />

						<label class="gawao-wt-switch-row">
							<input type="checkbox" name="hub_show_dl_banner" value="1" <?php checked( ! empty( $settings['hub_show_dl_banner'] ) ); ?> />
							<span class="gawao-wt-switch-ui"></span>
							<span class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Show Free Downloads Link in /tools/ Footer', 'แสดงแถบลิงก์ไปหมวดแจกฟรีท้ายหน้า /tools/' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Links visitors from /tools/ to your localized Free Themes, Plugins & Cheat Sheets category.', 'เชื่อมผู้ชมไปยังหมวดดาวน์โหลดฟรี (Themes, Plugins & Cheat Sheets) ของแต่ละภาษา' ) ); ?></small>
							</span>
						</label>

						<hr class="gawao-wt-sep" />

						<div class="gawao-wt-inline-field">
							<div class="gawao-wt-switch-text">
								<strong><?php echo esc_html( self::t( 'Desktop Grid Columns on /tools/', 'จำนวนคอลัมน์การ์ดบนจอคอมพิวเตอร์ (Desktop Grid)' ) ); ?></strong>
								<small><?php echo esc_html( self::t( 'Choose 3 columns (standard 1440px grid) or 2 wider cards per row.', 'เลือกรูปแบบตารางการ์ดบนจอเดสก์ท็อป' ) ); ?></small>
							</div>
							<select name="hub_columns" class="gawao-wt-select">
								<option value="3" <?php selected( (int) $settings['hub_columns'], 3 ); ?>><?php echo esc_html( self::t( '3 Columns (Default 1440px)', '3 คอลัมน์ (ค่ามาตรฐาน 1440px)' ) ); ?></option>
								<option value="2" <?php selected( (int) $settings['hub_columns'], 2 ); ?>><?php echo esc_html( self::t( '2 Columns (Wide Cards)', '2 คอลัมน์ (การ์ดกว้างพิเศษ)' ) ); ?></option>
							</select>
						</div>

						<div class="gawao-wt-card-foot" style="justify-content:flex-end;">
							<button type="submit" class="button button-primary gawao-wt-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( self::t( 'Save Settings', 'บันทึกการตั้งค่า' ) ); ?></span>
							</button>
						</div>
					</div>
				</div>

				<!-- TAB 3: 30-SECOND INTERACTIVE FINDER QUIZZES -->
				<div class="gawao-wt-panel <?php echo 'quizzes' === $active_tab ? 'is-active' : ''; ?>" data-panel="quizzes">
					<div class="gawao-wt-card">
						<div class="gawao-wt-card-head">
							<h2 class="gawao-wt-card-title">
								<span class="dashicons dashicons-forms"></span>
								<span><?php echo esc_html( self::t( '30-Second Decision Finder Quizzes ([gawao_quiz])', 'แบบทดสอบช่วยตัดสินใจใน 30 วินาที ([gawao_quiz])' ) ); ?></span>
							</h2>
						</div>

						<p class="gawao-wt-lead">
							<?php echo esc_html( self::t( 'Embed interactive decision finders inside any review or buying guide. Each quiz automatically detects the active Polylang language (TH, EN, VI, DE, FR, ZH).', 'คัดลอก Shortcode ไปวางในบทความรีวิวหรือคู่มือเลือกซื้อได้ทุกภาษา ตัวแบบทดสอบจะเปลี่ยนภาษาตามหน้าบทความให้อัตโนมัติครบ 6 ภาษา' ) ); ?>
						</p>

						<div class="gawao-wt-table-wrap">
							<table class="gawao-wt-table">
								<thead>
									<tr>
										<th style="width:76px;"><?php echo esc_html( self::t( 'Active', 'เปิดใช้' ) ); ?></th>
										<th><?php echo esc_html( self::t( 'Finder Quiz Topic', 'หัวข้อแบบทดสอบ' ) ); ?></th>
										<th style="width:360px;">Shortcode</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $quizzes_meta as $qid => $qdesc ) :
										$q_on = ! in_array( $qid, $settings['disabled_quizzes'], true );
										$q_sc = '[gawao_quiz id="' . $qid . '"]';
										?>
										<tr class="<?php echo $q_on ? '' : 'is-disabled'; ?>">
											<td>
												<label class="gawao-wt-switch">
													<input type="checkbox" class="gwt-quiz-toggle" name="enabled_quizzes[]" value="<?php echo esc_attr( $qid ); ?>" <?php checked( $q_on ); ?> />
													<span class="gawao-wt-switch-ui"></span>
												</label>
											</td>
											<td><strong class="gawao-wt-item-name"><?php echo esc_html( $qdesc ); ?></strong></td>
											<td>
												<code class="gawao-wt-code-inline"><?php echo esc_html( $q_sc ); ?></code>
												<button type="button" class="gawao-wt-copy-mini" data-copy="<?php echo esc_attr( $q_sc ); ?>">
													<?php echo esc_html( self::t( 'Copy', 'คัดลอก' ) ); ?>
												</button>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<div class="gawao-wt-card-foot" style="justify-content:flex-end;">
							<button type="submit" class="button button-primary gawao-wt-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( self::t( 'Save Settings', 'บันทึกการตั้งค่า' ) ); ?></span>
							</button>
						</div>
					</div>
				</div>

				<!-- TAB 4: SHORTCODES & REST API REFERENCE -->
				<div class="gawao-wt-panel <?php echo 'shortcodes' === $active_tab ? 'is-active' : ''; ?>" data-panel="shortcodes">
					<div class="gawao-wt-card">
						<div class="gawao-wt-card-head">
							<h2 class="gawao-wt-card-title">
								<span class="dashicons dashicons-shortcode"></span>
								<span><?php echo esc_html( self::t( 'Shortcodes & Status API Reference', 'คู่มือ Shortcode และจุดเชื่อมต่อระบบ' ) ); ?></span>
							</h2>
						</div>

						<div class="gawao-wt-sc-list">
							<?php
							$sc_cards = array(
								array(
									'title' => self::t( 'Web Tools Directory Hub', 'หน้ารวมเครื่องมือออนไลน์ทั้งหมด (Hub)' ),
									'code'  => '[gawao_tools_hub]',
									'desc'  => self::t( 'Renders the instant 0-ms filterable & searchable tools directory grid in the active Polylang language.', 'แสดงตารางรวมเครื่องมือออนไลน์พร้อมปุ่มกรองหมวดหมู่และช่องค้นหาแบบ 0 ms ตามภาษาปัจจุบันของหน้าเพจ' ),
								),
								array(
									'title' => self::t( 'Embed Any Single Web Tool', 'ฝังเครื่องมือออนไลน์รายตัว' ),
									'code'  => '[gawao_tool id="csv-utf8-fixer"]',
									'desc'  => self::t( 'Enqueues ONLY the single JS module for that tool (0 KB on all other pages) + outputs WebApplication & FAQPage JSON-LD.', 'โหลดสคริปต์เฉพาะของเครื่องมือนั้นตัวเดียว (หน้าอื่น 0 KB) พร้อมสร้าง WebApplication และ FAQPage Schema อัตโนมัติ' ),
								),
								array(
									'title' => self::t( 'Embed 30-Second Finder Quiz', 'ฝังแบบทดสอบช่วยเลือกใน 30 วินาที' ),
									'code'  => '[gawao_quiz id="work-monitor-finder"]',
									'desc'  => self::t( 'Available IDs: wifi-mesh-finder | ai-tool-finder | crypto-wallet-finder | work-monitor-finder.', 'รหัสที่ใช้ได้: wifi-mesh-finder | ai-tool-finder | crypto-wallet-finder | work-monitor-finder' ),
								),
								array(
									'title' => self::t( 'Live Auto-Synced Global CVE Radar', 'ตารางเรดาร์ช่องโหว่ CVE อัตโนมัติทั่วโลก' ),
									'code'  => '[gawao_cve_radar]',
									'desc'  => self::t( 'Renders the auto-updated CISA KEV + NIST NVD Critical CVE table with 0-ms stack filters and Gawao article cross-links.', 'แสดงตารางช่องโหว่วิกฤตที่ซิงก์อัตโนมัติจาก CISA KEV และ NIST NVD พร้อมปุ่มกรองตามระบบและลิงก์เชื่อมบทความข่าวบน Gawao' ),
								),
								array(
									'title' => self::t( 'Public Health & Version REST Endpoint', 'REST API ตรวจสอบสถานะปลั๊กอิน' ),
									'code'  => home_url( '/wp-json/gawao-wt/v1/status' ),
									'desc'  => self::t( 'Returns active plugin version, release date, and enabled catalog tool slugs in JSON.', 'ส่งค่าเวอร์ชันปลั๊กอิน วันที่อัปเดต และรายชื่อเครื่องมือที่เปิดแสดงผลอยู่เป็น JSON' ),
								),
							);
							foreach ( $sc_cards as $sc ) :
								?>
								<div class="gawao-wt-sc-item">
									<div class="gawao-wt-sc-head">
										<strong><?php echo esc_html( $sc['title'] ); ?></strong>
										<button type="button" class="button gawao-wt-btn gawao-wt-btn-sm" data-copy="<?php echo esc_attr( $sc['code'] ); ?>">
											<span class="dashicons dashicons-clipboard"></span>
											<span><?php echo esc_html( self::t( 'Copy', 'คัดลอก' ) ); ?></span>
										</button>
									</div>
									<pre class="gawao-wt-code"><code><?php echo esc_html( $sc['code'] ); ?></code></pre>
									<p class="gawao-wt-sc-desc"><?php echo esc_html( $sc['desc'] ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</form>
		</div>

		<script>
		(function() {
			var wrap = document.querySelector('.gawao-wt-wrap');
			if (!wrap) return;

			// 1. Pill Tab Switching
			var tabs = wrap.querySelectorAll('.gawao-wt-tab[data-tab]');
			var panels = wrap.querySelectorAll('.gawao-wt-panel[data-panel]');
			var hiddenTab = document.getElementById('gawao-wt-active-tab');

			tabs.forEach(function(btn) {
				btn.addEventListener('click', function() {
					var target = btn.getAttribute('data-tab');
					if (hiddenTab) hiddenTab.value = target;
					tabs.forEach(function(t) {
						var on = (t === btn);
						t.classList.toggle('is-active', on);
						t.setAttribute('aria-selected', on ? 'true' : 'false');
					});
					panels.forEach(function(p) {
						p.classList.toggle('is-active', p.getAttribute('data-panel') === target);
					});
				});
			});

			// 2. Tools & Radars Table Controls
			var table = document.getElementById('gwt-tools-admin-table');
			var statTools = document.getElementById('gwt-stat-active-tools');

			function refreshToolsState() {
				if (!table) return;
				var rows = table.querySelectorAll('tbody tr.gwt-adm-row');
				var active = 0;
				rows.forEach(function(row, idx) {
					var inp = row.querySelector('.gawao-wt-order-input');
					if (inp) inp.value = idx + 1;
					var cb = row.querySelector('.gwt-tool-toggle');
					if (cb) {
						row.classList.toggle('is-disabled', !cb.checked);
						if (cb.checked) active++;
					}
				});
				if (statTools) {
					statTools.textContent = active + ' / ' + rows.length;
				}
			}

			if (table) {
				table.addEventListener('change', function(e) {
					if (e.target.classList.contains('gwt-tool-toggle')) {
						refreshToolsState();
					}
				});

				table.addEventListener('click', function(e) {
					var moveBtn = e.target.closest('.gawao-wt-move');
					if (!moveBtn) return;
					var row = moveBtn.closest('tr.gwt-adm-row');
					var dir = moveBtn.getAttribute('data-move');
					if (dir === 'up' && row.previousElementSibling) {
						row.parentNode.insertBefore(row, row.previousElementSibling);
						refreshToolsState();
					} else if (dir === 'down' && row.nextElementSibling) {
						row.parentNode.insertBefore(row.nextElementSibling, row);
						refreshToolsState();
					}
				});
			}

			var btnAllOn = document.getElementById('gwt-enable-all');
			var btnAllOff = document.getElementById('gwt-disable-all');
			if (btnAllOn && table) {
				btnAllOn.addEventListener('click', function() {
					table.querySelectorAll('.gwt-tool-toggle').forEach(function(cb) { cb.checked = true; });
					refreshToolsState();
				});
			}
			if (btnAllOff && table) {
				btnAllOff.addEventListener('click', function() {
					table.querySelectorAll('.gwt-tool-toggle').forEach(function(cb) { cb.checked = false; });
					refreshToolsState();
				});
			}

			wrap.querySelectorAll('.gwt-quiz-toggle').forEach(function(cb) {
				cb.addEventListener('change', function() {
					var tr = cb.closest('tr');
					if (tr) tr.classList.toggle('is-disabled', !cb.checked);
				});
			});

			// 3. One-Click Copy Buttons
			wrap.querySelectorAll('[data-copy]').forEach(function(btn) {
				btn.addEventListener('click', function() {
					var txt = btn.getAttribute('data-copy');
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(txt);
					}
					var labelEl = btn.querySelector('span:last-child') || btn;
					var old = labelEl.textContent;
					labelEl.textContent = '✓';
					setTimeout(function() { labelEl.textContent = old; }, 1200);
				});
			});

			// 4. 1-Click & Auto-Bootstrap AJAX Global CVE Sync
			var syncBtn = document.getElementById('gwt-btn-sync-cve');
			var syncLbl = document.getElementById('gwt-sync-cve-label');
			if (syncBtn) {
				var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
				var syncNonce = <?php echo wp_json_encode( wp_create_nonce( 'gawao_wt_cve_sync_nonce' ) ); ?>;
				var running = false;

				function runCveSync() {
					if (running) return;
					running = true;
					var origText = syncLbl ? syncLbl.textContent : '';
					if (syncLbl) syncLbl.textContent = 'กำลังดึงข้อมูล CISA & NVD...';
					syncBtn.disabled = true;

					var fd = new FormData();
					fd.append('action', 'gawao_wt_sync_cve');
					fd.append('nonce', syncNonce);

					fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
						.then(function(r) { return r.json(); })
						.then(function(res) {
							if (res && res.success && res.data) {
								var d = res.data;
								var elLast = document.getElementById('gwt-cve-last-sync');
								var elTot = document.getElementById('gwt-cve-total-val');
								var elSpl = document.getElementById('gwt-cve-split-val');
								var elTab = document.getElementById('gwt-tab-cve-count');
								if (elLast) elLast.textContent = d.synced_local;
								if (elTot) elTot.textContent = d.total;
								if (elSpl) elSpl.textContent = d.kev_count + ' KEV · ' + d.nvd_count + ' NVD · ' + (d.day0_count || 0) + ' Day-0';
								if (elTab) elTab.textContent = d.total;
								if (syncLbl) syncLbl.textContent = 'ซิงก์สำเร็จ (' + d.total + ' CVE) ✓';
								setTimeout(function() { if (syncLbl) syncLbl.textContent = origText; }, 2200);
							} else {
								if (syncLbl) syncLbl.textContent = origText;
							}
						})
						.catch(function() {
							if (syncLbl) syncLbl.textContent = origText;
						})
						.finally(function() {
							running = false;
							syncBtn.disabled = false;
						});
				}

				syncBtn.addEventListener('click', runCveSync);
				if (syncBtn.getAttribute('data-needs-init') === '1') {
					runCveSync();
				}
			}
		})();
		</script>
		<?php
	}
}
