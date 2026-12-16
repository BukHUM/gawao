<?php
/**
 * Pillar 1: Performance, Live Cache/TTFB Probe, Database Autoload & PageSpeed Insights API Scanner.
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_Scanner_Performance {

	/**
	 * Protected option prefixes/names that MUST NEVER be set to autoload = 'no'.
	 *
	 * @return string[]
	 */
	public static function protected_autoload_options() {
		return array(
			'siteurl',
			'home',
			'blogname',
			'blogdescription',
			'active_plugins',
			'template',
			'stylesheet',
			'rewrite_rules',
			'wp_user_roles',
			'cron',
			'permalink_structure',
			'polylang',
			'rank-math-options-general',
			'rank-math-options-titles',
			'rank-math-options-sitemap',
			'sidebars_widgets',
			'theme_mods_gawao',
		);
	}

	/**
	 * Known orphan / legacy option patterns from uninstalled plugins.
	 *
	 * @param string $name Option name.
	 * @return bool
	 */
	public static function is_likely_orphan_option( $name ) {
		$active = implode( '|', (array) get_option( 'active_plugins', array() ) );
		$checks = array(
			'_transient_wc_'     => 'woocommerce',
			'woocommerce_'       => 'woocommerce',
			'whb_header_'        => 'woodmart',
			'ad_inserter'        => 'ad-inserter',
			'_wpadminify'        => 'adminify',
			'revslider'          => 'revslider',
			'aioseop_'           => 'all-in-one-seo',
			'quads_settings'     => 'quick-adsense',
			'WooZone_'           => 'woozone',
			'jp_sync_'           => 'jetpack',
			'hu_theme_options'   => 'hueman',
			'tt_font_theme_'     => 'easy-google-fonts',
		);
		foreach ( $checks as $prefix => $plugin_needle ) {
			if ( 0 === stripos( $name, $prefix ) && false === stripos( $active, $plugin_needle ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Run full Performance & Database audit.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan() {
		$findings = array();
		$score    = 100;

		// 1. Live HTTP TTFB & Cache probe (Home + Latest Post + First Category)
		$probes = self::probe_live_urls();
		$home_ttfb = 0;
		foreach ( $probes as $p ) {
			if ( 'home' === $p['key'] ) {
				$home_ttfb = (int) $p['warm_ms'];
			}
			if ( ! $p['ok'] ) {
				$score     -= 8;
				$findings[] = self::finding(
					'warning',
					'performance',
					sprintf( Gawao_Auditor_I18n::t( 'Could not probe %s', 'ไม่สามารถทดสอบ %s ได้' ), $p['label'] ),
					$p['error'] ?: ( 'HTTP ' . $p['status'] ),
					Gawao_Auditor_I18n::t( 'Check server loopback / firewall / Cloudflare rules.', 'ตรวจสอบการเชื่อมต่อ loopback / Firewall / Cloudflare' )
				);
				continue;
			}

			if ( 'BYPASS' === strtoupper( (string) $p['cf_cache'] ) ) {
				$penalty    = ( 'home' === $p['key'] ) ? 15 : 8;
				$score     -= $penalty;
				$cookie_hint = ! empty( $p['set_cookie'] )
					? sprintf( Gawao_Auditor_I18n::t( 'Set-Cookie detected: %s', 'พบ Set-Cookie: %s' ), $p['set_cookie'] )
					: Gawao_Auditor_I18n::t( 'Cache-Control or cookie header forces CDN bypass.', 'Header Cache-Control หรือคุกกี้ทำให้ CDN ข้ามแคช' );
				$findings[] = self::finding(
					'home' === $p['key'] ? 'critical' : 'warning',
					'performance',
					sprintf( Gawao_Auditor_I18n::t( '%s is bypassing Cloudflare Cache (CF=BYPASS · %dms)', '%s ติด Cloudflare Cache BYPASS (%dms)' ), $p['label'], $p['warm_ms'] ),
					$cookie_hint . ' · Cache-Control: ' . ( $p['cache_control'] ?: 'none' ),
					false !== stripos( (string) $p['set_cookie'], 'pll_language' )
						? Gawao_Auditor_I18n::t( 'Add define( \'PLL_COOKIE\', false ); to wp-config.php and purge cache.', 'เพิ่ม define( \'PLL_COOKIE\', false ); ใน wp-config.php แล้วกด Purge Cache' )
						: Gawao_Auditor_I18n::t( 'Review page caching plugin rules and remove unnecessary Set-Cookie headers for guests.', 'ตรวจสอบกฎแคชและปิดคุกกี้ที่ไม่จำเป็นสำหรับผู้เยี่ยมชมทั่วไป' )
				);
			} elseif ( $p['warm_ms'] > 800 ) {
				$score     -= 10;
				$findings[] = self::finding(
					'warning',
					'performance',
					sprintf( Gawao_Auditor_I18n::t( 'Slow TTFB on %1$s (%2$dms)', 'TTFB ช้าในหน้า %1$s (%2$dms)' ), $p['label'], $p['warm_ms'] ),
					sprintf( 'Cold: %dms · Warm: %dms · CF: %s', $p['cold_ms'], $p['warm_ms'], $p['cf_cache'] ?: 'N/A' ),
					Gawao_Auditor_I18n::t( 'Ensure full-page caching is active and reduce DB autoload / slow plugins.', 'ตรวจให้แน่ใจว่า Full-Page Cache ทำงานอยู่ และลดขนาด DB Autoload' )
				);
			}
		}

		// 2. Database & Autoload Health
		$db = self::scan_database();
		if ( $db['autoload_kb'] >= 800 ) {
			$score     -= 14;
			$findings[] = self::finding(
				'critical',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( 'High wp_options Autoload Size (%.1f KB)', 'ขนาด Database Autoload สูงเกินเกณฑ์ (%.1f KB)' ), $db['autoload_kb'] ),
				Gawao_Auditor_I18n::t( 'WordPress loads all autoloaded options into PHP memory on every uncached request. Recommended: < 500 KB (warning > 800 KB).', 'WordPress โหลดข้อมูล autoload เข้า RAM ทุกครั้งที่เกิด Cache MISS (เกณฑ์ดีควรต่ำกว่า 500–800 KB)' ),
				Gawao_Auditor_I18n::t( 'Open the Performance & DB tab to disable autoload on unused plugin options in 1 click.', 'เปิดแท็บ Performance & DB เพื่อกดปิด autoload ของปลั๊กอินเก่าที่ไม่ใช้แล้วได้ใน 1 คลิก' )
			);
		} elseif ( $db['autoload_kb'] >= 550 ) {
			$score     -= 5;
			$findings[] = self::finding(
				'warning',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( 'Moderate wp_options Autoload Size (%.1f KB)', 'ขนาด Database Autoload ปานกลาง (%.1f KB)' ), $db['autoload_kb'] ),
				Gawao_Auditor_I18n::t( 'Review top autoloaded options to keep origin PHP responses fast.', 'แนะนำให้ตรวจรายการ autoload ที่ใหญ่ที่สุดเพื่อความเร็วสูงสุด' ),
				Gawao_Auditor_I18n::t( 'Disable autoload on leftover options from uninstalled plugins.', 'ปิด autoload ของ option จากปลั๊กอินที่ถอนออกแล้ว' )
			);
		} else {
			$findings[] = self::finding(
				'passed',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( 'Healthy wp_options Autoload Size (%.1f KB)', 'ขนาด Database Autoload ปกติดีมาก (%.1f KB)' ), $db['autoload_kb'] ),
				Gawao_Auditor_I18n::t( 'Well within WordPress recommended threshold (< 800 KB).', 'อยู่ในเกณฑ์ที่เหมาะสม (< 800 KB)' )
			);
		}

		if ( $db['expired_transients'] > 100 ) {
			$score     -= 4;
			$findings[] = self::finding(
				'warning',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( '%d expired transients cluttering wp_options', 'พบ Expired Transients ค้างในฐานข้อมูล %d รายการ' ), $db['expired_transients'] ),
				Gawao_Auditor_I18n::t( 'Expired transients bloat the wp_options table over time.', 'Transient ที่หมดอายุแล้วทำให้ตาราง wp_options ใหญ่โดยไม่จำเป็น' ),
				Gawao_Auditor_I18n::t( 'Click "Clean Expired Transients" in the Performance & DB tab.', 'กดปุ่มล้าง Expired Transients ในแท็บ Performance & DB' )
			);
		}

		if ( $db['revisions'] > 150 ) {
			$score     -= 4;
			$findings[] = self::finding(
				'warning',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( '%d post revisions stored in wp_posts', 'พบ Post Revisions สะสมถึง %d รายการ' ), $db['revisions'] ),
				Gawao_Auditor_I18n::t( 'Excessive revisions slow down wp_posts queries and bloat backups.', 'Revisions จำนวนมากทำให้ตาราง wp_posts โตและสำรองข้อมูลช้าลง' ),
				Gawao_Auditor_I18n::t( 'Clean old revisions (keeps latest 3 per post) and add define( \'WP_POST_REVISIONS\', 5 ); to wp-config.php.', 'กดล้าง Revisions เก่า (เก็บล่าสุดไว้ 3 รุ่นต่อบทความ) และจำกัดจำนวนใน wp-config.php' )
			);
		}

		if ( ! empty( $db['myisam_tables'] ) ) {
			$score     -= 5;
			$findings[] = self::finding(
				'warning',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( '%d MyISAM table(s) detected', 'พบตาราง MyISAM จำนวน %d ตาราง' ), count( $db['myisam_tables'] ) ),
				implode( ', ', array_slice( $db['myisam_tables'], 0, 8 ) ),
				Gawao_Auditor_I18n::t( 'Convert MyISAM tables to InnoDB for row-level locking and better crash recovery.', 'ควรแปลงเป็น InnoDB เพื่อลด Table Lock และปลอดภัยกว่า' )
			);
		}

		// 3. PHP & Server Runtime
		$runtime = self::scan_runtime();
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			$score     -= 8;
			$findings[] = self::finding(
				'warning',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( 'Older PHP version (%s)', 'เวอร์ชัน PHP ค่อนข้างเก่า (%s)' ), PHP_VERSION ),
				Gawao_Auditor_I18n::t( 'PHP 8.2–8.4 provides significantly faster execution and active security updates.', 'PHP 8.2–8.4 ทำงานเร็วกว่าและได้แพตช์ความปลอดภัยต่อเนื่อง' ),
				Gawao_Auditor_I18n::t( 'Upgrade PHP to 8.2+ via your hosting control panel.', 'อัปเกรด PHP เป็น 8.2+ ในหน้าโฮสติ้ง' )
			);
		} else {
			$findings[] = self::finding(
				'passed',
				'performance',
				sprintf( Gawao_Auditor_I18n::t( 'Modern PHP Runtime (PHP %s)', 'PHP เวอร์ชันทันสมัย (PHP %s)' ), PHP_VERSION ),
				sprintf( 'Memory Limit: %s · OPcache: %s', $runtime['memory_limit'], $runtime['opcache_enabled'] ? 'ON (' . $runtime['opcache_hit_rate'] . '%)' : 'OFF' )
			);
		}

		if ( ! $runtime['opcache_enabled'] ) {
			$score     -= 8;
			$findings[] = self::finding(
				'warning',
				'performance',
				Gawao_Auditor_I18n::t( 'PHP OPcache is not enabled', 'PHP OPcache ไม่ได้เปิดใช้งาน' ),
				Gawao_Auditor_I18n::t( 'Without OPcache, PHP must recompile every WordPress file on every request.', 'หากไม่เปิด OPcache ระบบต้องคอมไพล์ไฟล์ PHP ใหม่ทุกครั้งที่เปิดเว็บ' ),
				Gawao_Auditor_I18n::t( 'Enable OPcache in your hosting PHP extensions panel.', 'เปิด OPcache ในหน้าตั้งค่า PHP Extensions ของโฮสติ้ง' )
			);
		}

		// 4. Cached PageSpeed Insights data (if already fetched)
		$psi = get_option( 'gawao_auditor_last_psi', null );

		return array(
			'score'     => max( 0, min( 100, $score ) ),
			'home_ttfb' => $home_ttfb,
			'probes'    => $probes,
			'db'        => $db,
			'runtime'   => $runtime,
			'psi'       => is_array( $psi ) ? $psi : null,
			'findings'  => $findings,
		);
	}

	/**
	 * Probe Homepage, Latest Post, and First Category (2 hits each to verify Cache HIT vs BYPASS).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function probe_live_urls() {
		$targets = array(
			array(
				'key'   => 'home',
				'label' => Gawao_Auditor_I18n::t( 'Homepage', 'หน้าแรก' ),
				'url'   => home_url( '/' ),
			),
		);

		$latest = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'numberposts'    => 1,
				'no_found_rows'  => true,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $latest ) ) {
			$targets[] = array(
				'key'   => 'single',
				'label' => Gawao_Auditor_I18n::t( 'Latest Post', 'บทความล่าสุด' ),
				'url'   => (string) get_permalink( (int) $latest[0] ),
			);
		}

		$cats = get_categories(
			array(
				'number'     => 1,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
			)
		);
		if ( ! empty( $cats ) && ! is_wp_error( $cats ) ) {
			$targets[] = array(
				'key'   => 'category',
				'label' => Gawao_Auditor_I18n::t( 'Top Category', 'หมวดหมู่หลัก' ),
				'url'   => (string) get_category_link( $cats[0]->term_id ),
			);
		}

		$results = array();
		foreach ( $targets as $t ) {
			$hit1 = self::http_probe_once( $t['url'] );
			$hit2 = $hit1['ok'] ? self::http_probe_once( $t['url'] ) : $hit1;

			$results[] = array(
				'key'           => $t['key'],
				'label'         => $t['label'],
				'url'           => $t['url'],
				'ok'            => $hit2['ok'],
				'status'        => $hit2['status'],
				'error'         => $hit2['error'],
				'cold_ms'       => $hit1['ms'],
				'warm_ms'       => $hit2['ms'],
				'cf_cache'      => $hit2['cf_cache'],
				'cache_control' => $hit2['cache_control'],
				'set_cookie'    => $hit2['set_cookie'],
				'encoding'      => $hit2['encoding'],
				'size_kb'       => $hit2['size_kb'],
			);
		}

		return $results;
	}

	/**
	 * Perform a single guest HTTP GET probe.
	 *
	 * @param string $url Target URL.
	 * @return array<string, mixed>
	 */
	private static function http_probe_once( $url ) {
		$t0   = microtime( true );
		$resp = wp_remote_get(
			$url,
			array(
				'timeout'     => 12,
				'redirection' => 3,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'headers'     => array(
					'Accept-Encoding' => 'gzip, br',
					'User-Agent'      => 'GawaoSiteAuditor/1.0 (+https://gawao.com)',
				),
			)
		);
		$ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );

		if ( is_wp_error( $resp ) ) {
			return array(
				'ok'            => false,
				'status'        => 0,
				'error'         => $resp->get_error_message(),
				'ms'            => $ms,
				'cf_cache'      => '',
				'cache_control' => '',
				'set_cookie'    => '',
				'encoding'      => '',
				'size_kb'       => 0,
			);
		}

		$code    = (int) wp_remote_retrieve_response_code( $resp );
		$headers = wp_remote_retrieve_headers( $resp );
		$body    = (string) wp_remote_retrieve_body( $resp );

		$get_h = function( $k ) use ( $headers ) {
			$val = isset( $headers[ $k ] ) ? $headers[ $k ] : '';
			if ( is_array( $val ) ) {
				return implode( '; ', $val );
			}
			return (string) $val;
		};

		// Extract cookie names only (never values)
		$raw_cookie   = $get_h( 'set-cookie' );
		$cookie_names = array();
		if ( '' !== $raw_cookie && preg_match_all( '/(?:^|;\s*)([a-zA-Z0-9_-]+)=/', $raw_cookie, $cm ) ) {
			foreach ( $cm[1] as $cn ) {
				if ( ! in_array( strtolower( $cn ), array( 'path', 'domain', 'expires', 'max-age', 'samesite' ), true ) ) {
					$cookie_names[ $cn ] = true;
				}
			}
		}

		return array(
			'ok'            => ( $code >= 200 && $code < 400 ),
			'status'        => $code,
			'error'         => '',
			'ms'            => $ms,
			'cf_cache'      => $get_h( 'cf-cache-status' ) ?: $get_h( 'x-litespeed-cache' ) ?: $get_h( 'x-cache' ),
			'cache_control' => $get_h( 'cache-control' ),
			'set_cookie'    => implode( ', ', array_keys( $cookie_names ) ),
			'encoding'      => $get_h( 'content-encoding' ),
			'size_kb'       => round( strlen( $body ) / 1024, 1 ),
		);
	}

	/**
	 * Scan database bloat, autoload options, and storage engines.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan_database() {
		global $wpdb;

		$autoload_kb = (float) $wpdb->get_var(
			"SELECT ROUND(SUM(LENGTH(option_value)) / 1024, 1)
			 FROM {$wpdb->options}
			 WHERE autoload IN ('yes', 'on', 'auto', 'auto-on')"
		);

		$top_rows = $wpdb->get_results(
			"SELECT option_name, ROUND(LENGTH(option_value) / 1024, 1) AS size_kb, autoload
			 FROM {$wpdb->options}
			 WHERE autoload IN ('yes', 'on', 'auto', 'auto-on')
			 ORDER BY LENGTH(option_value) DESC
			 LIMIT 20"
		);

		$protected    = self::protected_autoload_options();
		$top_autoload = array();
		foreach ( (array) $top_rows as $r ) {
			$name = (string) $r->option_name;
			$is_prot = in_array( $name, $protected, true ) || 0 === strpos( $name, 'rank-math-options-' ) || 0 === strpos( $name, 'theme_mods_' ) || 0 === strpos( $name, '_transient_pll_' );
			$top_autoload[] = array(
				'name'      => $name,
				'size_kb'   => (float) $r->size_kb,
				'autoload'  => (string) $r->autoload,
				'protected' => $is_prot,
				'orphan'    => ! $is_prot && self::is_likely_orphan_option( $name ),
			);
		}

		$now                = time();
		$expired_transients = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(option_id)
				 FROM {$wpdb->options}
				 WHERE option_name LIKE %s
				   AND CAST(option_value AS UNSIGNED) > 0
				   AND CAST(option_value AS UNSIGNED) < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$now
			)
		);

		$revisions = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'revision'"
		);
		$auto_drafts = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'auto-draft'"
		);
		$trashed_posts = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'trash'"
		);
		$spam_comments = (int) $wpdb->get_var(
			"SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved IN ('spam', 'trash')"
		);
		$orphan_postmeta = (int) $wpdb->get_var(
			"SELECT COUNT(pm.meta_id)
			 FROM {$wpdb->postmeta} pm
			 LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE p.ID IS NULL"
		);

		$myisam = array();
		$tables = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
		$db_mb  = 0.0;
		foreach ( (array) $tables as $tb ) {
			$db_mb += ( (float) $tb->Data_length + (float) $tb->Index_length ) / 1048576;
			if ( isset( $tb->Engine ) && 'MyISAM' === strtoupper( (string) $tb->Engine ) ) {
				$myisam[] = (string) $tb->Name;
			}
		}

		return array(
			'autoload_kb'        => $autoload_kb,
			'top_autoload'       => $top_autoload,
			'expired_transients' => $expired_transients,
			'revisions'          => $revisions,
			'auto_drafts'        => $auto_drafts,
			'trashed_posts'      => $trashed_posts,
			'spam_comments'      => $spam_comments,
			'orphan_postmeta'    => $orphan_postmeta,
			'myisam_tables'      => $myisam,
			'db_size_mb'         => round( $db_mb, 2 ),
		);
	}

	/**
	 * Inspect PHP & Server runtime settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan_runtime() {
		$opcache_enabled  = false;
		$opcache_hit_rate = 0;
		if ( function_exists( 'opcache_get_status' ) ) {
			$st = @opcache_get_status( false );
			if ( is_array( $st ) && ! empty( $st['opcache_enabled'] ) ) {
				$opcache_enabled  = true;
				$opcache_hit_rate = isset( $st['opcache_statistics']['opcache_hit_rate'] )
					? round( (float) $st['opcache_statistics']['opcache_hit_rate'], 1 )
					: 0;
			}
		}

		return array(
			'php_version'      => PHP_VERSION,
			'wp_version'       => get_bloginfo( 'version' ),
			'memory_limit'     => (string) ini_get( 'memory_limit' ),
			'max_exec_time'    => (int) ini_get( 'max_execution_time' ),
			'opcache_enabled'  => $opcache_enabled,
			'opcache_hit_rate' => $opcache_hit_rate,
			'object_cache'     => (bool) wp_using_ext_object_cache(),
			'server_software'  => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown',
		);
	}

	/**
	 * Fetch live Google PageSpeed Insights (Mobile + Desktop) on demand.
	 *
	 * @param string $url Target URL (default home_url).
	 * @return array<string, mixed>|WP_Error
	 */
	public static function fetch_pagespeed_insights( $url = '' ) {
		$target = '' !== $url ? $url : home_url( '/' );
		$api_key = trim( (string) get_option( 'gawao_auditor_psi_api_key', '' ) );

		$out = array(
			'url'        => $target,
			'fetched_at' => current_time( 'mysql' ),
			'mobile'     => null,
			'desktop'    => null,
		);

		foreach ( array( 'mobile', 'desktop' ) as $strategy ) {
			$endpoint = add_query_arg(
				array_filter(
					array(
						'url'      => $target,
						'strategy' => $strategy,
						'category' => 'performance',
						'key'      => $api_key,
					)
				),
				'https://www.googleapis.com/pagespeedonline/v5/runPagespeed'
			);

			$resp = wp_remote_get( $endpoint, array( 'timeout' => 45 ) );
			if ( is_wp_error( $resp ) ) {
				return $resp;
			}
			$code = (int) wp_remote_retrieve_response_code( $resp );
			$body = json_decode( wp_remote_retrieve_body( $resp ), true );
			if ( 200 !== $code || empty( $body['lighthouseResult'] ) ) {
				$msg = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
				return new WP_Error( 'psi_error', 'PageSpeed API (' . $strategy . '): ' . $msg );
			}

			$lr     = $body['lighthouseResult'];
			$audits = isset( $lr['audits'] ) ? $lr['audits'] : array();
			$perf   = isset( $lr['categories']['performance']['score'] ) ? (int) round( (float) $lr['categories']['performance']['score'] * 100 ) : 0;

			$blocking = array();
			if ( ! empty( $audits['render-blocking-resources']['details']['items'] ) ) {
				foreach ( array_slice( $audits['render-blocking-resources']['details']['items'], 0, 6 ) as $bi ) {
					$blocking[] = array(
						'url'       => isset( $bi['url'] ) ? (string) $bi['url'] : '',
						'wasted_ms' => isset( $bi['wastedMs'] ) ? (int) round( $bi['wastedMs'] ) : 0,
					);
				}
			}

			$out[ $strategy ] = array(
				'score'           => $perf,
				'lcp'             => isset( $audits['largest-contentful-paint']['displayValue'] ) ? (string) $audits['largest-contentful-paint']['displayValue'] : '—',
				'fcp'             => isset( $audits['first-contentful-paint']['displayValue'] ) ? (string) $audits['first-contentful-paint']['displayValue'] : '—',
				'cls'             => isset( $audits['cumulative-layout-shift']['displayValue'] ) ? (string) $audits['cumulative-layout-shift']['displayValue'] : '—',
				'tbt'             => isset( $audits['total-blocking-time']['displayValue'] ) ? (string) $audits['total-blocking-time']['displayValue'] : '—',
				'ttfb'            => isset( $audits['server-response-time']['displayValue'] ) ? (string) $audits['server-response-time']['displayValue'] : '—',
				'render_blocking' => $blocking,
			);
		}

		update_option( 'gawao_auditor_last_psi', $out, false );
		return $out;
	}

	/**
	 * Helper to build a normalized finding row.
	 */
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
