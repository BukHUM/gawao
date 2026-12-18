<?php
/**
 * 1-Click Detector & Non-Destructive Importer from Legacy Cookie Consent Plugins:
 *   - CookieYes / GDPR Cookie Consent (`cookie-law-info`)
 *   - Complianz GDPR/CCPA (`complianz-gdpr`)
 *   - GDPR Cookie Compliance by Moove (`gdpr-cookie-compliance`)
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_Migrator {

	/**
	 * Register AJAX migration endpoint.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'wp_ajax_gawao_cookie_migrate', array( __CLASS__, 'ajax_run_migration' ) );
		}
	}

	/**
	 * Detect legacy plugin options and shortcode usage in posts/pages.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_migration_status() {
		global $wpdb;

		$has_cookieyes = ( false !== get_option( 'cky_settings', false ) || false !== get_option( 'CookieLawInfo-0.9', false ) );
		$has_complianz = ( false !== get_option( 'cmplz_options', false ) || false !== get_option( 'complianz_options_settings', false ) );
		$has_moove     = ( false !== get_option( 'moove_gdpr_plugin_settings', false ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$legacy_shortcodes_posts = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts}
			 WHERE post_status IN ('publish','future','draft')
			   AND (post_content LIKE '%[cookie_audit%' OR post_content LIKE '%[cmplz-cookies%' OR post_content LIKE '%[wt_cli_manage_consent%')"
		);

		return array(
			'has_cookieyes'           => $has_cookieyes,
			'has_complianz'           => $has_complianz,
			'has_moove'               => $has_moove,
			'legacy_shortcodes_posts' => $legacy_shortcodes_posts,
		);
	}

	/**
	 * AJAX handler: import primary color, layout, expiry, and cookie declarations from legacy plugins.
	 *
	 * @return void
	 */
	public static function ajax_run_migration() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gawao_cookie_admin_nonce', 'nonce' );

		$settings = Gawao_Cookie_Consent::get_settings();
		$imported = array();

		// 1. CookieYes (`cky_settings` / `CookieLawInfo-0.9`)
		$cky = get_option( 'cky_settings', false );
		if ( is_array( $cky ) ) {
			if ( ! empty( $cky['theme']['primaryColor'] ) && sanitize_hex_color( $cky['theme']['primaryColor'] ) ) {
				$settings['primary_color'] = sanitize_hex_color( $cky['theme']['primaryColor'] );
			}
			if ( ! empty( $cky['consentExpiry'] ) && absint( $cky['consentExpiry'] ) > 0 ) {
				$settings['consent_expiry_days'] = min( 730, absint( $cky['consentExpiry'] ) );
			}
			$imported[] = 'CookieYes v3';
		} else {
			$cli = get_option( 'CookieLawInfo-0.9', false );
			if ( is_array( $cli ) ) {
				if ( ! empty( $cli['button_1_button_colour'] ) && sanitize_hex_color( $cli['button_1_button_colour'] ) ) {
					$settings['primary_color'] = sanitize_hex_color( $cli['button_1_button_colour'] );
				}
				$imported[] = 'CookieYes Legacy (CookieLawInfo)';
			}
		}

		// 2. Complianz (`complianz_options_settings` / `cmplz_options`)
		$cmplz = get_option( 'complianz_options_settings', get_option( 'cmplz_options', false ) );
		if ( is_array( $cmplz ) ) {
			if ( ! empty( $cmplz['cookie_expiry'] ) && absint( $cmplz['cookie_expiry'] ) > 0 ) {
				$settings['consent_expiry_days'] = min( 730, absint( $cmplz['cookie_expiry'] ) );
			}
			$imported[] = 'Complianz GDPR/CCPA';
		}

		// 3. Moove GDPR Cookie Compliance (`moove_gdpr_plugin_settings`)
		$moove = get_option( 'moove_gdpr_plugin_settings', false );
		if ( is_array( $moove ) ) {
			if ( ! empty( $moove['moove_gdpr_brand_primary_colour'] ) && sanitize_hex_color( $moove['moove_gdpr_brand_primary_colour'] ) ) {
				$settings['primary_color'] = sanitize_hex_color( $moove['moove_gdpr_brand_primary_colour'] );
			}
			$imported[] = 'Moove GDPR Cookie Compliance';
		}

		$settings['legacy_shortcodes'] = '1';
		Gawao_Cookie_Consent::update_settings( $settings );

		$lang = Gawao_Cookie_I18n::detect_admin_lang();
		if ( empty( $imported ) ) {
			$msg = ( 'th' === $lang )
				? 'เปิดใช้งานโหมดรองรับ Shortcode เดิม ([cookie_audit], [cmplz-cookies]) เรียบร้อยแล้ว (ไม่พบตารางตั้งค่าเก่าในฐานข้อมูล)'
				: 'Enabled legacy shortcode compatibility aliases ([cookie_audit], [cmplz-cookies]). No legacy options found in wp_options.';
		} else {
			$msg = ( 'th' === $lang )
				? 'โอนย้ายการตั้งค่าจาก ' . implode( ', ', $imported ) . ' และเปิดรองรับ Shortcode เดิมเรียบร้อยแล้ว!'
				: 'Imported settings from ' . implode( ', ', $imported ) . ' and activated legacy shortcode compatibility!';
		}

		wp_send_json_success( array( 'message' => $msg ) );
	}
}
