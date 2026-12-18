<?php
/**
 * Self-Hosted 1-Click Cookie, Script & Guest Set-Cookie Header Scanner
 * + Built-in 19-Service Knowledge Base for Gawao Cookie Consent (GDPR & PDPA).
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_Scanner {

	const LAST_SCAN_OPTION = 'gawao_cookie_consent_last_scan';

	/**
	 * Built-in catalog of 19 common Analytics, Marketing, and Functional services.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function get_service_catalog() {
		return array(
			'google_analytics'   => array(
				'label'      => 'Google Analytics 4 (GA4)',
				'category'   => 'analytics',
				'target'     => 'script',
				'patterns'   => array( 'googletagmanager.com/gtag/js', 'google-analytics.com/analytics.js', 'google-analytics.com/g/collect' ),
				'inline_sig' => array( "gtag('config', 'G-", 'gtag("config", "G-', 'GoogleAnalyticsObject' ),
				'cookies'    => '_ga, _ga_*, _gid',
				'duration'   => '2 years',
				'purpose_en' => 'Collects anonymous pageview, session, and engagement metrics under Google Consent Mode v2.',
				'purpose_th' => 'เก็บสถิติยอดเข้าชมและพฤติกรรมการอ่านบทความแบบไม่ระบุตัวตนภายใต้ Google Consent Mode v2',
			),
			'google_tag_manager' => array(
				'label'      => 'Google Tag Manager (Strict Container Block)',
				'category'   => 'analytics',
				'target'     => 'script',
				'patterns'   => array( 'googletagmanager.com/gtm.js' ),
				'inline_sig' => array( 'googletagmanager.com/gtm.js?id=GTM-' ),
				'cookies'    => '_dc_gtm_*',
				'duration'   => 'Session',
				'purpose_en' => 'Tag container manager. Leave unchecked if you want GTM to load immediately using Google Consent Mode v2 denied signals.',
				'purpose_th' => 'ตัวจัดการแท็ก GTM (แนะนำไม่ต้องติ๊กบล็อกตัวนี้ หากต้องการให้ GTM ทำงานร่วมกับ Google Consent Mode v2 ทันที)',
			),
			'microsoft_clarity'  => array(
				'label'      => 'Microsoft Clarity (Heatmaps & Session Replay)',
				'category'   => 'analytics',
				'target'     => 'script',
				'patterns'   => array( 'clarity.ms/tag/' ),
				'inline_sig' => array( 'clarity.ms/tag/' ),
				'cookies'    => '_clck, _clsk, CLID',
				'duration'   => '1 year',
				'purpose_en' => 'Records anonymized click heatmaps and scroll depth to improve UX.',
				'purpose_th' => 'วิเคราะห์จุดคลิกและระยะการเลื่อนหน้าจอแบบไม่ระบุตัวตนเพื่อปรับปรุงประสบการณ์ใช้งาน',
			),
			'hotjar'             => array(
				'label'      => 'Hotjar UX Analytics',
				'category'   => 'analytics',
				'target'     => 'script',
				'patterns'   => array( 'static.hotjar.com' ),
				'inline_sig' => array( 'static.hotjar.com/c/hotjar-' ),
				'cookies'    => '_hjSessionUser_*, _hjSession_*',
				'duration'   => '1 year',
				'purpose_en' => 'Provides anonymous user feedback polls and interaction heatmaps.',
				'purpose_th' => 'วิเคราะห์การใช้งานหน้าเว็บและแบบสำรวจความพึงพอใจแบบนิรนาม',
			),
			'matomo'             => array(
				'label'      => 'Matomo / Piwik Analytics',
				'category'   => 'analytics',
				'target'     => 'script',
				'patterns'   => array( '/matomo.js', '/piwik.js' ),
				'inline_sig' => array( '_paq.push' ),
				'cookies'    => '_pk_id.*, _pk_ses.*',
				'duration'   => '13 months',
				'purpose_en' => 'Self-hosted web analytics statistics.',
				'purpose_th' => 'วิเคราะห์สถิติผู้เข้าชมเว็บไซต์ด้วยระบบ Matomo',
			),
			'google_adsense'     => array(
				'label'      => 'Google AdSense & Google Ads Conversion',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'pagead2.googlesyndication.com/pagead/js/adsbygoogle.js', 'googleadservices.com/pagead/conversion' ),
				'inline_sig' => array( 'adsbygoogle.js' ),
				'cookies'    => '_gcl_au, IDE, __gads, __gpi',
				'duration'   => '90 days - 13 months',
				'purpose_en' => 'Serves relevant ads, caps frequency, and measures ad conversions.',
				'purpose_th' => 'แสดงโฆษณาที่เหมาะสม จำกัดการแสดงซ้ำ และวัดผลแคมเปญโฆษณา',
			),
			'meta_pixel'         => array(
				'label'      => 'Meta / Facebook Pixel',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'connect.facebook.net' ),
				'inline_sig' => array( 'connect.facebook.net', "fbq('init'" ),
				'cookies'    => '_fbp, _fbc, fr',
				'duration'   => '90 days',
				'purpose_en' => 'Measures Facebook/Instagram ad conversions and retargeting audiences.',
				'purpose_th' => 'วัดผลโฆษณาและกลุ่มเป้าหมายบนแพลตฟอร์ม Facebook และ Instagram',
			),
			'tiktok_pixel'       => array(
				'label'      => 'TikTok Ads Pixel',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'analytics.tiktok.com' ),
				'inline_sig' => array( 'analytics.tiktok.com/i18n/pixel/' ),
				'cookies'    => '_ttp, _tt_enable_cookie',
				'duration'   => '13 months',
				'purpose_en' => 'Measures TikTok campaign attribution and ad performance.',
				'purpose_th' => 'วัดผลแคมเปญโฆษณาและการเข้าชมจาก TikTok',
			),
			'line_tag'           => array(
				'label'      => 'LINE Tag (LINE Official Account / Ads)',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'd.line-scdn.net/n/line_tag/' ),
				'inline_sig' => array( 'd.line-scdn.net/n/line_tag/' ),
				'cookies'    => '__lt__cid, __lt__sid',
				'duration'   => '2 years',
				'purpose_en' => 'Measures conversions and audience reach for LINE Official Account & LINE Ads Platform.',
				'purpose_th' => 'ใช้วัดผลโฆษณาและการติดตามแคมเปญของ LINE Official Account และ LINE Ads',
			),
			'linkedin_insight'   => array(
				'label'      => 'LinkedIn Insight Tag',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'snap.licdn.com/li.lms-analytics/' ),
				'inline_sig' => array( 'snap.licdn.com/li.lms-analytics/' ),
				'cookies'    => 'bcookie, lidc, UserMatchHistory',
				'duration'   => '6 - 12 months',
				'purpose_en' => 'B2B campaign conversion tracking for LinkedIn Ads.',
				'purpose_th' => 'วัดผลแคมเปญโฆษณา B2B บน LinkedIn',
			),
			'twitter_pixel'      => array(
				'label'      => 'X / Twitter Ads Pixel',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'static.ads-twitter.com/uwt.js' ),
				'inline_sig' => array( 'static.ads-twitter.com/uwt.js' ),
				'cookies'    => 'muc_ads, personalization_id',
				'duration'   => '2 years',
				'purpose_en' => 'Conversion measurement for X (Twitter) advertising.',
				'purpose_th' => 'วัดผลแคมเปญโฆษณาบนแพลตฟอร์ม X (Twitter)',
			),
			'hubspot'            => array(
				'label'      => 'HubSpot CRM & Marketing Tracker',
				'category'   => 'marketing',
				'target'     => 'script',
				'patterns'   => array( 'js.hs-scripts.com', 'js.hs-analytics.net' ),
				'inline_sig' => array( 'js.hs-scripts.com' ),
				'cookies'    => '__hstc, hubspotutk, __hssc',
				'duration'   => '6 months',
				'purpose_en' => 'CRM lead attribution and marketing automation analytics.',
				'purpose_th' => 'ติดตามแหล่งที่มาของฟอร์มติดต่อและระบบการตลาดอัตโนมัติ HubSpot',
			),
			'live_chat'          => array(
				'label'      => 'Live Chat Widgets (Intercom / Crisp / Tawk.to)',
				'category'   => 'functional',
				'target'     => 'script',
				'patterns'   => array( 'widget.intercom.io', 'client.crisp.chat', 'embed.tawk.to' ),
				'inline_sig' => array( 'client.crisp.chat', 'embed.tawk.to', 'widget.intercom.io' ),
				'cookies'    => 'intercom-id-*, crisp-client/*, TawkConnectionTime',
				'duration'   => '6 - 12 months',
				'purpose_en' => 'Maintains customer support chat history across page navigation.',
				'purpose_th' => 'ใช้จดจำห้องสนทนาแชตช่วยเหลือลูกค้าเมื่อเปลี่ยนหน้าเว็บ',
			),
			'google_maps'        => array(
				'label'      => 'Google Maps Iframe Embed',
				'category'   => 'functional',
				'target'     => 'iframe',
				'patterns'   => array( 'google.com/maps/embed', 'maps.google.com/maps' ),
				'inline_sig' => array(),
				'cookies'    => 'NID, CONSENT',
				'duration'   => '6 months',
				'purpose_en' => 'Displays interactive Google Maps embeds on location pages.',
				'purpose_th' => 'แสดงแผนที่แบบโต้ตอบจาก Google Maps',
			),
			'youtube_embed'      => array(
				'label'      => 'YouTube Video Iframe Embed',
				'category'   => 'functional',
				'target'     => 'iframe',
				'patterns'   => array( 'youtube.com/embed/', 'youtube-nocookie.com/embed/' ),
				'inline_sig' => array(),
				'cookies'    => 'YSC, VISITOR_INFO1_LIVE',
				'duration'   => '6 months',
				'purpose_en' => 'Plays embedded YouTube tutorial videos (leave unchecked if using Gawao Lite Video Facade).',
				'purpose_th' => 'เล่นวิดีโอฝังจาก YouTube (ไม่ต้องติ๊กหากใช้ปลั๊กอิน Gawao Lite Video Facade อยู่แล้ว)',
			),
			'vimeo_embed'        => array(
				'label'      => 'Vimeo Video Iframe Embed',
				'category'   => 'functional',
				'target'     => 'iframe',
				'patterns'   => array( 'player.vimeo.com/video/' ),
				'inline_sig' => array(),
				'cookies'    => 'vuid',
				'duration'   => '2 years',
				'purpose_en' => 'Plays embedded Vimeo video players.',
				'purpose_th' => 'เล่นวิดีโอฝังจากผู้ให้บริการ Vimeo',
			),
			'spotify_embed'      => array(
				'label'      => 'Spotify Audio / Podcast Embed',
				'category'   => 'functional',
				'target'     => 'iframe',
				'patterns'   => array( 'open.spotify.com/embed' ),
				'inline_sig' => array(),
				'cookies'    => 'sp_t, sp_landing',
				'duration'   => '1 year',
				'purpose_en' => 'Plays embedded Spotify podcast and audio players.',
				'purpose_th' => 'เล่นพอดแคสต์และเสียงจาก Spotify',
			),
			'facebook_embed'     => array(
				'label'      => 'Facebook Page / Post / Video Iframe',
				'category'   => 'marketing',
				'target'     => 'iframe',
				'patterns'   => array( 'facebook.com/plugins/' ),
				'inline_sig' => array(),
				'cookies'    => 'datr, fr',
				'duration'   => '90 days',
				'purpose_en' => 'Renders embedded Facebook posts, reels, and page widgets.',
				'purpose_th' => 'แสดงโพสต์และวิดเจ็ตเพจจาก Facebook',
			),
			'tiktok_embed'       => array(
				'label'      => 'TikTok Video Iframe Embed',
				'category'   => 'marketing',
				'target'     => 'iframe',
				'patterns'   => array( 'tiktok.com/embed' ),
				'inline_sig' => array(),
				'cookies'    => 'tt_webid, _ttp',
				'duration'   => '13 months',
				'purpose_en' => 'Renders embedded TikTok short videos.',
				'purpose_th' => 'แสดงคลิปวิดีโอสั้นที่ฝังจาก TikTok',
			),
		);
	}

	/**
	 * Run an anonymous guest HTTP scan against Homepage + Latest Post + Sample Page.
	 *
	 * Detects:
	 * 1) Server `Set-Cookie` headers (flagging Cloudflare cache-breaking guest cookie leaks!)
	 * 2) External `<script>` & inline tracking signatures
	 * 3) Third-party `<iframe>` embeds
	 * 4) Active WordPress plugins known to store cookies/localStorage (Polylang, WooCommerce, Site Kit, etc.)
	 *
	 * @param bool $merge_inventory Automatically add newly discovered cookies to Cookie Inventory.
	 * @return array<string,mixed>
	 */
	public static function run_live_scan( $merge_inventory = true ) {
		$urls = array( home_url( '/' ) );

		$recent_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $recent_posts[0] ) ) {
			$p_url = get_permalink( (int) $recent_posts[0] );
			if ( $p_url ) {
				$urls[] = $p_url;
			}
		}

		$urls              = array_values( array_unique( $urls ) );
		$catalog           = self::get_service_catalog();
		$detected_services = array();
		$guest_set_cookies = array();
		$pages_scanned     = 0;

		foreach ( $urls as $url ) {
			$res = wp_remote_get(
				$url,
				array(
					'timeout'    => 10,
					'redirection'=> 3,
					'cookies'    => array(),
					'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) GawaoCookieScanner/1.0',
					'sslverify'  => false,
				)
			);

			if ( is_wp_error( $res ) ) {
				continue;
			}

			++$pages_scanned;

			// 1. Inspect HTTP Set-Cookie headers on anonymous guest request
			$headers    = wp_remote_retrieve_headers( $res );
			$raw_cookie = isset( $headers['set-cookie'] ) ? $headers['set-cookie'] : array();
			if ( is_string( $raw_cookie ) ) {
				$raw_cookie = array( $raw_cookie );
			}
			if ( is_array( $raw_cookie ) ) {
				foreach ( $raw_cookie as $line ) {
					$semi = explode( ';', (string) $line );
					$pair = explode( '=', trim( $semi[0] ), 2 );
					$name = trim( $pair[0] );
					if ( '' !== $name && 0 !== strpos( strtolower( $name ), '__cf' ) && 'cf_clearance' !== strtolower( $name ) ) {
						$guest_set_cookies[ $name ] = $line;
					}
				}
			}

			// 2. Scan HTML body against 19 service signatures
			$body = (string) wp_remote_retrieve_body( $res );
			if ( '' === $body ) {
				continue;
			}

			foreach ( $catalog as $svc_id => $svc ) {
				if ( isset( $detected_services[ $svc_id ] ) ) {
					continue;
				}
				$matched = false;
				foreach ( $svc['patterns'] as $pat ) {
					if ( false !== stripos( $body, $pat ) ) {
						$matched = true;
						break;
					}
				}
				if ( ! $matched && ! empty( $svc['inline_sig'] ) ) {
					foreach ( $svc['inline_sig'] as $sig ) {
						if ( false !== stripos( $body, $sig ) ) {
							$matched = true;
							break;
						}
					}
				}
				if ( $matched ) {
					$detected_services[ $svc_id ] = array(
						'id'       => $svc_id,
						'label'    => $svc['label'],
						'category' => $svc['category'],
						'target'   => $svc['target'],
						'cookies'  => $svc['cookies'],
						'duration' => $svc['duration'],
					);
				}
			}
		}

		// 3. Detect local WP integrations (Polylang, WooCommerce, Gawao Instant Search / Smart TOC / Checklist)
		$discovered_inventory = Gawao_Cookie_Consent::get_default_cookie_inventory();

		foreach ( $detected_services as $svc_id => $found ) {
			$svc                    = $catalog[ $svc_id ];
			$discovered_inventory[] = array(
				'name'       => $svc['cookies'],
				'provider'   => $svc['label'],
				'category'   => $svc['category'],
				'type'       => ( 'iframe' === $svc['target'] ) ? 'Third-Party Embed' : 'HTTP Cookie',
				'duration'   => $svc['duration'],
				'purpose_en' => $svc['purpose_en'],
				'purpose_th' => $svc['purpose_th'],
			);
		}

		foreach ( array_keys( $guest_set_cookies ) as $ck_name ) {
			$discovered_inventory[] = array(
				'name'       => $ck_name,
				'provider'   => 'First-Party Server (Set-Cookie)',
				'category'   => 'functional',
				'type'       => 'HTTP Set-Cookie',
				'duration'   => 'Session / Custom',
				'purpose_en' => 'Detected via live HTTP Set-Cookie header during anonymous guest scan.',
				'purpose_th' => 'ตรวจพบจาก HTTP Set-Cookie Header ขณะสแกนหน้าเว็บแบบผู้ชมทั่วไป',
			);
		}

		$added_count = 0;
		if ( $merge_inventory ) {
			$existing = Gawao_Cookie_Consent::get_cookie_inventory();
			$by_name  = array();
			foreach ( $existing as $item ) {
				if ( ! empty( $item['name'] ) ) {
					$by_name[ strtolower( trim( (string) $item['name'] ) ) ] = true;
				}
			}
			foreach ( $discovered_inventory as $cand ) {
				$k = strtolower( trim( (string) $cand['name'] ) );
				if ( '' !== $k && ! isset( $by_name[ $k ] ) ) {
					$existing[]    = $cand;
					$by_name[ $k ] = true;
					++$added_count;
				}
			}
			if ( $added_count > 0 ) {
				Gawao_Cookie_Consent::update_cookie_inventory( $existing );
			}
		}

		$report = array(
			'scanned_at'        => current_time( 'Y-m-d H:i:s' ),
			'pages_scanned'     => $pages_scanned,
			'urls'              => $urls,
			'guest_set_cookies' => array_keys( $guest_set_cookies ),
			'edge_cache_safe'   => empty( $guest_set_cookies ),
			'detected_services' => array_values( $detected_services ),
			'inventory_added'   => $added_count,
		);

		update_option( self::LAST_SCAN_OPTION, $report, false );
		return $report;
	}
}
