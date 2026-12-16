<?php
/**
 * Pillar 4: Technical SEO, Crawlability, Hreflang, Redirects & WP-Cron Scanner.
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_Scanner_SEO {

	/**
	 * Run Technical SEO & Crawlability audit.
	 *
	 * @return array<string, mixed>
	 */
	public static function scan() {
		$findings = array();
		$score    = 100;
		$checks   = array();

		// 1. Search Engine Visibility (blog_public)
		$is_public = '1' === (string) get_option( 'blog_public', '1' );
		$checks['blog_public'] = $is_public;
		if ( ! $is_public ) {
			$score     -= 30;
			$findings[] = self::finding(
				'critical',
				'seo',
				Gawao_Auditor_I18n::t( 'Search engines are discouraged from indexing this site!', 'เปิดบล็อกไม่ให้ Search Engine เก็บข้อมูลเว็บ (Discourage search engines) อยู่!' ),
				'Settings → Reading → Search engine visibility',
				Gawao_Auditor_I18n::t( 'Uncheck "Discourage search engines from indexing this site" immediately for production.', 'เอาติ๊กถูกที่ "กีดกันเครื่องมือค้นหา" ออกทันที' )
			);
		}

		// 2. Homepage HTML & Redirect Chain check (without auto-following redirects first)
		$home_url = home_url( '/' );
		$r0       = wp_remote_get(
			$home_url,
			array(
				'timeout'     => 12,
				'redirection' => 0,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'headers'     => array( 'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' ),
			)
		);
		$first_code = is_wp_error( $r0 ) ? 0 : (int) wp_remote_retrieve_response_code( $r0 );
		$checks['home_first_status'] = $first_code;

		if ( $first_code >= 300 && $first_code < 400 ) {
			$loc        = (string) wp_remote_retrieve_header( $r0, 'location' );
			$score     -= 15;
			$findings[] = self::finding(
				'critical',
				'seo',
				sprintf( Gawao_Auditor_I18n::t( 'Homepage returns HTTP %d redirect to Googlebot', 'หน้าแรกส่ง HTTP %d Redirect ใส่ Googlebot' ), $first_code ),
				'Location: ' . ( $loc ?: 'unknown' ),
				Gawao_Auditor_I18n::t( 'Disable Polylang "Detect browser language" and avoid redirecting the homepage root.', 'ปิด Polylang "Detect browser language" เพื่อไม่ให้ Googlebot เจอ Redirect error' )
			);
		}

		// Fetch final HTML of homepage
		$r_html = ( 200 === $first_code ) ? $r0 : wp_remote_get(
			$home_url,
			array(
				'timeout'     => 12,
				'redirection' => 3,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
			)
		);
		$html = ( ! is_wp_error( $r_html ) && 200 === (int) wp_remote_retrieve_response_code( $r_html ) ) ? (string) wp_remote_retrieve_body( $r_html ) : '';

		if ( '' !== $html ) {
			$has_title     = (bool) preg_match( '/<title[^>]*>[^<]+<\/title>/i', $html );
			$has_meta_desc = (bool) preg_match( '/<meta[^>]+name=["\']description["\'][^>]+content=["\'][^"\']+["\']/i', $html );
			$has_canonical = (bool) preg_match( '/<link[^>]+rel=["\']canonical["\']/i', $html );
			$has_h1        = (bool) preg_match( '/<h1\b/i', $html );
			$has_xdefault  = (bool) preg_match( '/hreflang=["\']x-default["\']/i', $html );

			$checks['html'] = compact( 'has_title', 'has_meta_desc', 'has_canonical', 'has_h1', 'has_xdefault' );

			if ( ! $has_canonical ) {
				$score     -= 8;
				$findings[] = self::finding( 'warning', 'seo', Gawao_Auditor_I18n::t( 'Missing canonical link tag on homepage', 'ไม่พบแท็ก rel="canonical" บนหน้าแรก' ), $home_url );
			}
			if ( ! $has_meta_desc ) {
				$score     -= 6;
				$findings[] = self::finding( 'warning', 'seo', Gawao_Auditor_I18n::t( 'Missing meta description on homepage', 'ไม่พบ Meta Description บนหน้าแรก' ), $home_url );
			}
			if ( ! $has_h1 ) {
				$score     -= 5;
				$findings[] = self::finding( 'warning', 'seo', Gawao_Auditor_I18n::t( 'Missing <h1> heading on homepage', 'ไม่พบหัวข้อ <h1> บนหน้าแรก' ), $home_url );
			}
			if ( function_exists( 'pll_languages_list' ) && ! $has_xdefault ) {
				$score     -= 5;
				$findings[] = self::finding( 'warning', 'seo', Gawao_Auditor_I18n::t( 'Multilingual site missing hreflang="x-default"', 'เว็บหลายภาษายังไม่มี hreflang="x-default"' ), $home_url );
			}
			if ( $has_title && $has_meta_desc && $has_canonical && $has_h1 ) {
				$findings[] = self::finding(
					'passed',
					'seo',
					Gawao_Auditor_I18n::t( 'Homepage On-Page SEO Tags Valid', 'โครงสร้าง SEO หน้าแรกครบถ้วนสมบูรณ์' ),
					'Title, Meta Description, Canonical, H1' . ( $has_xdefault ? ', hreflang x-default' : '' )
				);
			}
		}

		// 3. robots.txt check
		$r_robots    = wp_remote_get( home_url( '/robots.txt' ), array( 'timeout' => 8, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) );
		$robots_code = is_wp_error( $r_robots ) ? 0 : (int) wp_remote_retrieve_response_code( $r_robots );
		$robots_body = is_wp_error( $r_robots ) ? '' : (string) wp_remote_retrieve_body( $r_robots );
		$checks['robots_status'] = $robots_code;
		if ( 200 !== $robots_code ) {
			$score     -= 8;
			$findings[] = self::finding( 'warning', 'seo', Gawao_Auditor_I18n::t( 'robots.txt unreachable', 'ไม่สามารถเปิด robots.txt ได้' ), 'HTTP ' . $robots_code );
		} elseif ( false === stripos( $robots_body, 'sitemap:' ) ) {
			$score     -= 4;
			$findings[] = self::finding( 'warning', 'seo', Gawao_Auditor_I18n::t( 'robots.txt does not declare a Sitemap URL', 'robots.txt ยังไม่ได้ระบุบรรทัด Sitemap:' ), home_url( '/robots.txt' ) );
		}

		// 4. XML Sitemap check (Rank Math / Yoast / WP Core)
		$sitemap_ok  = false;
		$sitemap_url = '';
		foreach ( array( '/sitemap_index.xml', '/wp-sitemap.xml' ) as $sm_path ) {
			$u  = home_url( $sm_path );
			$sr = wp_remote_head( $u, array( 'timeout' => 8, 'redirection' => 2, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) );
			if ( ! is_wp_error( $sr ) && 200 === (int) wp_remote_retrieve_response_code( $sr ) ) {
				$sitemap_ok  = true;
				$sitemap_url = $u;
				break;
			}
		}
		$checks['sitemap_ok']  = $sitemap_ok;
		$checks['sitemap_url'] = $sitemap_url;
		if ( ! $sitemap_ok ) {
			$score     -= 10;
			$findings[] = self::finding(
				'warning',
				'seo',
				Gawao_Auditor_I18n::t( 'No XML Sitemap returned HTTP 200', 'ไม่พบ XML Sitemap ที่ตอบกลับ HTTP 200' ),
				'Checked /sitemap_index.xml and /wp-sitemap.xml',
				Gawao_Auditor_I18n::t( 'Enable XML Sitemap in Rank Math / Yoast and flush permalinks.', 'เปิดใช้งาน XML Sitemap และกด Save Permalinks' )
			);
		} else {
			$findings[] = self::finding( 'passed', 'seo', Gawao_Auditor_I18n::t( 'XML Sitemap Healthy (HTTP 200)', 'XML Sitemap พร้อมใช้งาน (HTTP 200)' ), $sitemap_url );
		}

		// 5. WP-Cron Reachability & Missed Schedules
		global $wpdb;
		$missed = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'future' AND post_date_gmt < %s",
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		$checks['missed_schedules'] = $missed;
		if ( $missed > 0 ) {
			$score     -= 8;
			$findings[] = self::finding(
				'warning',
				'seo',
				sprintf( Gawao_Auditor_I18n::t( '%d post(s) stuck in Missed Schedule', 'มีบทความติด Missed Schedule (เลยเวลาเผยแพร่) %d เรื่อง' ), $missed ),
				Gawao_Auditor_I18n::t( 'WP-Cron may not be triggering reliably.', 'ระบบ WP-Cron อาจทำงานไม่สม่ำเสมอ' ),
				Gawao_Auditor_I18n::t( 'Set up a real Server Cron calling wp-cron.php every 15 minutes.', 'ตั้ง Server Cron เรียก wp-cron.php ทุก 15 นาทีบนโฮสติ้ง' )
			);
		}

		return array(
			'score'    => max( 0, min( 100, $score ) ),
			'checks'   => $checks,
			'findings' => $findings,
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
