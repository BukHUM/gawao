<?php
/**
 * Gawao Lite Video & Embed Facade — Bilingual EN/TH Admin UI & 9-Language Accessibility Helper
 *
 * Resolves user locale via `get_user_locale()` in wp-admin and Polylang / `get_locale()`
 * on the frontend for 9-language accessible Play button & Chapter `aria-label` strings
 * (TH, EN, VI, DE, FR, ZH, ES, JA, KO).
 *
 * @package Gawao_Lite_Embed
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Lite_Embed_I18n {

	/**
	 * Supported 2-letter language codes for frontend accessibility labels.
	 *
	 * @var string[]
	 */
	const FRONTEND_LANGS = array( 'th', 'en', 'vi', 'de', 'fr', 'zh', 'es', 'ja', 'ko' );

	/**
	 * Supported 2-letter language codes for admin UI.
	 *
	 * @var string[]
	 */
	const ADMIN_LANGS = array( 'th', 'en' );

	/**
	 * Detect active 2-letter language code.
	 *
	 * @param bool $prefer_frontend True to check Polylang / site locale (returns 1 of 9 frontend langs);
	 *                              false to check `get_user_locale()` for admin UI ('th' or 'en').
	 * @return string
	 */
	public static function get_lang( $prefer_frontend = false ) {
		$raw = '';

		if ( $prefer_frontend && ! is_admin() ) {
			if ( function_exists( 'pll_current_language' ) ) {
				$pll = (string) pll_current_language( 'slug' );
				if ( '' !== $pll ) {
					$raw = $pll;
				}
			}
			if ( '' === $raw && defined( 'ICL_LANGUAGE_CODE' ) ) {
				$raw = (string) ICL_LANGUAGE_CODE;
			}
		}

		if ( '' === $raw ) {
			if ( ! $prefer_frontend && function_exists( 'get_user_locale' ) ) {
				$raw = (string) get_user_locale();
			} elseif ( function_exists( 'get_locale' ) ) {
				$raw = (string) get_locale();
			} elseif ( function_exists( 'get_user_locale' ) ) {
				$raw = (string) get_user_locale();
			}
		}

		$raw    = strtolower( trim( $raw ) );
		$prefix = substr( $raw, 0, 2 );

		if ( $prefer_frontend ) {
			return in_array( $prefix, self::FRONTEND_LANGS, true ) ? $prefix : 'en';
		}

		return in_array( $prefix, self::ADMIN_LANGS, true ) ? $prefix : 'en';
	}

	/**
	 * Return localized 9-language accessible Play button `aria-label`.
	 *
	 * @param string      $video_title Optional video title.
	 * @param string|null $lang        Optional 2-letter language code.
	 * @return string
	 */
	public static function get_play_aria_label( $video_title = '', $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang( true );
		}

		$with_title = array(
			'th' => 'เล่นวิดีโอ: %s',
			'en' => 'Play video: %s',
			'vi' => 'Phát video: %s',
			'de' => 'Video abspielen: %s',
			'fr' => 'Lire la vidéo : %s',
			'zh' => '播放视频：%s',
			'es' => 'Reproducir video: %s',
			'ja' => '動画を再生: %s',
			'ko' => '동영상 재생: %s',
		);

		$plain = array(
			'th' => 'เล่นวิดีโอ',
			'en' => 'Play video',
			'vi' => 'Phát video',
			'de' => 'Video abspielen',
			'fr' => 'Lire la vidéo',
			'zh' => '播放视频',
			'es' => 'Reproducir video',
			'ja' => '動画を再生',
			'ko' => '동영상 재생',
		);

		$video_title = trim( wp_strip_all_tags( (string) $video_title ) );
		if ( '' !== $video_title ) {
			$tpl = isset( $with_title[ $lang ] ) ? $with_title[ $lang ] : $with_title['en'];
			return sprintf( $tpl, $video_title );
		}

		return isset( $plain[ $lang ] ) ? $plain[ $lang ] : $plain['en'];
	}

	/**
	 * Return localized 9-language chapter navigation `aria-label`.
	 *
	 * @param string|null $lang Optional 2-letter language code.
	 * @return string
	 */
	public static function get_chapters_aria_label( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang( true );
		}

		$labels = array(
			'th' => 'สารบัญช่วงเวลาวิดีโอ',
			'en' => 'Video chapters',
			'vi' => 'Các chương video',
			'de' => 'Videokapitel',
			'fr' => 'Chapitres de la vidéo',
			'zh' => '视频章节',
			'es' => 'Capítulos del video',
			'ja' => '動画チャプター',
			'ko' => '동영상 챕터',
		);

		return isset( $labels[ $lang ] ) ? $labels[ $lang ] : $labels['en'];
	}

	/**
	 * Return localized 9-language privacy badge caption.
	 *
	 * @param string      $provider 'youtube' or 'vimeo'.
	 * @param string|null $lang     Optional 2-letter language code.
	 * @return string
	 */
	public static function get_privacy_caption( $provider = 'youtube', $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang( true );
		}

		$brand  = 'vimeo' === $provider ? 'Vimeo' : 'YouTube';
		$labels = array(
			'th' => 'คลิกเพื่อโหลดวิดีโอจาก %s (โหมดปกป้องความเป็นส่วนตัว)',
			'en' => 'Click to load video from %s (Privacy-Enhanced)',
			'vi' => 'Nhấp để tải video từ %s (Bảo vệ quyền riêng tư)',
			'de' => 'Klicken, um Video von %s zu laden (Datenschutzmodus)',
			'fr' => 'Cliquez pour charger la vidéo %s (Mode confidentialité)',
			'zh' => '点击从 %s 加载视频（隐私增强模式）',
			'es' => 'Haz clic para cargar el video de %s (Modo privado)',
			'ja' => 'クリックして %s から動画を読み込む（プライバシー保護）',
			'ko' => '클릭하여 %s 동영상 로드 (개인정보 보호 모드)',
		);

		$tpl = isset( $labels[ $lang ] ) ? $labels[ $lang ] : $labels['en'];
		return sprintf( $tpl, $brand );
	}

	/**
	 * Translate an admin UI key into EN or TH.
	 *
	 * @param string      $key  Dictionary key.
	 * @param string|null $lang Optional explicit language code ('en' or 'th').
	 * @return string
	 */
	public static function t( $key, $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang( false );
		}
		$dict = self::get_dictionary();
		if ( isset( $dict[ $key ][ $lang ] ) && '' !== $dict[ $key ][ $lang ] ) {
			return $dict[ $key ][ $lang ];
		}
		if ( isset( $dict[ $key ]['en'] ) ) {
			return $dict[ $key ]['en'];
		}
		return $key;
	}

	/**
	 * Bilingual EN / TH dictionary for Admin UI & Post Meta Box.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			'settings_link'          => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
			),
			'page_title'             => array(
				'en' => 'Gawao Lite Video & Embed Facade',
				'th' => 'Gawao Lite Video & Embed Facade',
			),
			'page_subtitle'          => array(
				'en' => 'Ultra-fast < 5 KB YouTube & Vimeo facade with GDPR Local WebP Thumbnail Proxy, Interactive Chapters & GSC-Smart VideoObject Schema.',
				'th' => 'ระบบโหลดวิดีโอความเร็วสูง < 5 KB สำหรับ YouTube และ Vimeo พร้อมแคชภาพปก WebP ในเซิร์ฟเวอร์ (GDPR/PDPA), สารบัญช่วงเวลาคลิกข้ามได้ และควบคุม VideoObject Schema อัจฉริยะ',
			),
			'badge_privacy_on'       => array(
				'en' => 'Zero-IP Leak Proxy Active',
				'th' => 'ปกป้อง IP 100% (Local WebP)',
			),
			'badge_cf_hit'           => array(
				'en' => 'CF-Cache-Status: HIT Safe',
				'th' => 'รองรับ CF-Cache-Status: HIT',
			),
			'kpi_cached_thumbs'      => array(
				'en' => 'Cached Local WebP Thumbnails',
				'th' => 'ภาพปก WebP ในแคชเครื่อง',
			),
			'kpi_weight_saved'       => array(
				'en' => 'Est. Weight Saved / Video',
				'th' => 'ลดขนาดเพจโดยเฉลี่ย / วิดีโอ',
			),
			'kpi_privacy_mode'       => array(
				'en' => 'Privacy Mode',
				'th' => 'โหมดความเป็นส่วนตัว',
			),
			'kpi_schema_policy'      => array(
				'en' => 'GSC Schema Policy',
				'th' => 'นโยบาย Video SEO Schema',
			),
			'privacy_full'           => array(
				'en' => 'nocookie + Local WebP',
				'th' => 'nocookie + ภาพปก WebP ในเว็บ',
			),
			'privacy_nocookie_only'  => array(
				'en' => 'youtube-nocookie Only',
				'th' => 'เฉพาะ youtube-nocookie',
			),
			'privacy_standard'       => array(
				'en' => 'Standard Embed',
				'th' => 'ฝังแบบมาตรฐาน',
			),
			'schema_watch_short'     => array(
				'en' => 'Watch Pages Only (GSC Safe)',
				'th' => 'เฉพาะหน้า Watch Page (ปลอดภัยต่อ GSC)',
			),
			'schema_always_short'    => array(
				'en' => 'Every Video',
				'th' => 'ทุกวิดีโออัตโนมัติ',
			),
			'schema_off_short'       => array(
				'en' => 'Disabled (3rd-Party SEO)',
				'th' => 'ปิด (ให้ปลั๊กอิน SEO จัดการ)',
			),
			'tab_facade'             => array(
				'en' => 'Facade & GDPR Privacy Settings',
				'th' => 'ตั้งค่า Facade และความเป็นส่วนตัว GDPR',
			),
			'tab_builder'            => array(
				'en' => 'Shortcode & Chapters Builder',
				'th' => 'เครื่องมือสร้าง Shortcode และสารบัญเวลา',
			),
			'tab_seo_migrate'        => array(
				'en' => 'GSC Video SEO & 1-Click Migration',
				'th' => 'คู่มือ GSC Video SEO และย้ายข้อมูล 1-Click',
			),
			'saved_toast'            => array(
				'en' => 'Settings saved successfully.',
				'th' => 'บันทึกการตั้งค่าเรียบร้อยแล้ว',
			),
			'btn_save'               => array(
				'en' => 'Save Changes',
				'th' => 'บันทึกการตั้งค่า',
			),
			'btn_clear_cache'        => array(
				'en' => 'Clear Cached Thumbnails',
				'th' => 'ล้างแคชภาพปก WebP',
			),
			'clearing_cache'         => array(
				'en' => 'Clearing...',
				'th' => 'กำลังล้างแคช...',
			),
			'cache_cleared'          => array(
				'en' => 'Cleared cached thumbnails successfully.',
				'th' => 'ล้างไฟล์ภาพปกในแคชเรียบร้อยแล้ว',
			),
			'card_engine_title'      => array(
				'en' => 'Automatic < 5 KB Facade Engine',
				'th' => 'ระบบแปลงวิดีโอเป็น Facade อัตโนมัติ (< 5 KB)',
			),
			'card_engine_lead'       => array(
				'en' => 'Replaces heavy YouTube & Vimeo iframes (~820 KB+ of JavaScript per player) with an instant lightweight poster. Frontend CSS + JS loads ONLY on pages containing an active video facade (0 bytes everywhere else).',
				'th' => 'แทนที่ iframe ของ YouTube และ Vimeo ที่หนักกว่า ~820 KB ต่อคลิป ด้วยภาพปกน้ำหนักเบา โดยไฟล์ CSS + JS จะถูกโหลดเฉพาะหน้าที่มีวิดีโอจริงๆ เท่านั้น (หน้าอื่น 0 ไบต์ 100%)',
			),
			'lbl_auto_facade'        => array(
				'en' => 'Auto-Convert WordPress Embeds & Iframes',
				'th' => 'แปลง oEmbed, Gutenberg Block และ Iframe อัตโนมัติ',
			),
			'desc_auto_facade'       => array(
				'en' => 'Automatically intercepts Gutenberg Embed/HTML blocks, Classic Editor oEmbed URLs, and raw iframes while safely skipping any existing .gawao-lite-video or .gawao-yt-lite wrappers.',
				'th' => 'ดักจับบล็อกวิดีโอ Gutenberg, ลิงก์ oEmbed และโค้ด iframe อัตโนมัติ พร้อมข้ามวิดีโอที่ถูกครอบด้วย .gawao-lite-video หรือ .gawao-yt-lite ของธีมเพื่อป้องกันการครอบซ้ำ 100%',
			),
			'lbl_providers'          => array(
				'en' => 'Supported Video Providers',
				'th' => 'ผู้ให้บริการวิดีโอที่เปิดใช้งาน',
			),
			'lbl_youtube'            => array(
				'en' => 'YouTube (watch, youtu.be, embed & auto 9:16 Shorts)',
				'th' => 'YouTube (watch, youtu.be, embed และ Shorts แนวตั้ง 9:16 อัตโนมัติ)',
			),
			'lbl_vimeo'              => array(
				'en' => 'Vimeo (vimeo.com & player.vimeo.com)',
				'th' => 'Vimeo (vimeo.com และ player.vimeo.com)',
			),
			'card_gdpr_title'        => array(
				'en' => 'GDPR / PDPA Local WebP Thumbnail Proxy Cache',
				'th' => 'ระบบแคชภาพปก WebP บนเซิร์ฟเวอร์ (ปกป้อง GDPR / PDPA)',
			),
			'card_gdpr_lead'         => array(
				'en' => 'Downloads remote thumbnails once on the server, compresses them to crisp local .webp files inside /uploads/gawao-video-thumbs/, and serves them from your own domain — zero external connections or visitor IP addresses leak to Google/Vimeo before clicking Play.',
				'th' => 'ดาวน์โหลดภาพปกจาก YouTube (maxresdefault พร้อมสลับเป็น hqdefault อัตโนมัติเมื่อ 404) และ Vimeo มาบีบอัดเป็นไฟล์ .webp เก็บใน /uploads/gawao-video-thumbs/ เพื่อเสิร์ฟจากโดเมนของคุณเอง 100% ไม่มีการส่ง IP ผู้ชมไปยัง Google/Vimeo ก่อนกดปุ่มเล่น',
			),
			'lbl_local_proxy'        => array(
				'en' => 'Enable Local WebP Thumbnail Proxy Cache',
				'th' => 'เปิดใช้งาน Local WebP Thumbnail Proxy Cache',
			),
			'desc_local_proxy'       => array(
				'en' => 'Recommended for GDPR/PDPA compliance and faster LCP/HTTP/3 multiplexed image delivery from your own CDN.',
				'th' => 'แนะนำอย่างยิ่งเพื่อความสอดคล้องกับกฎหมาย GDPR/PDPA และช่วยให้โหลดภาพปกผ่าน CDN โดเมนเดียวกับเว็บไซต์ได้รวดเร็วขึ้น',
			),
			'lbl_webp_quality'       => array(
				'en' => 'WebP Compression Quality (50–95)',
				'th' => 'คุณภาพการบีบอัดไฟล์ WebP (50–95)',
			),
			'lbl_nocookie'           => array(
				'en' => 'Privacy-Enhanced Player Domain (youtube-nocookie.com & Vimeo DNT)',
				'th' => 'โหมดเล่นวิดีโอไร้คุกกี้ติดตาม (youtube-nocookie.com และ Vimeo dnt=1)',
			),
			'desc_nocookie'          => array(
				'en' => 'Loads videos via www.youtube-nocookie.com/embed/ and player.vimeo.com?dnt=1 upon click. Sets zero WordPress guest cookies so Cloudflare Full-Page Cache stays CF-Cache-Status: HIT.',
				'th' => 'เรียกใช้ www.youtube-nocookie.com/embed/ และพารามิเตอร์ dnt=1 ของ Vimeo เมื่อผู้ใช้คลิกเล่น และไม่สร้างคุกกี้ฝั่ง WordPress จึงรักษาสถานะ Cloudflare CF-Cache-Status: HIT ได้สมบูรณ์',
			),
			'card_ui_title'          => array(
				'en' => 'Player Appearance & Lifecycle',
				'th' => 'รูปลักษณ์ปุ่มเล่นและการจัดการข้อมูล',
			),
			'lbl_play_style'         => array(
				'en' => 'Play Button Style',
				'th' => 'สไตล์ปุ่ม Play บนภาพปก',
			),
			'style_youtube'          => array(
				'en' => 'Classic YouTube Red Rounded Pill',
				'th' => 'ปุ่มแดงทรงมนสไตล์ YouTube คลาสสิก',
			),
			'style_brand'            => array(
				'en' => 'Gawao Modern Blue Pill (#1a73e8)',
				'th' => 'ปุ่มสีน้ำเงินโมเดิร์น Gawao (#1a73e8)',
			),
			'style_minimal'          => array(
				'en' => 'Minimal Frosted Glass Circle',
				'th' => 'ปุ่มวงกลมกระจกใสสไตล์มินิมอล',
			),
			'lbl_title_overlay'      => array(
				'en' => 'Display Video Title Gradient Bar (when title is available)',
				'th' => 'แสดงแถบชื่อวิดีโอด้านบนภาพปก (เมื่อระบุชื่อวิดีโอ)',
			),
			'lbl_privacy_badge'      => array(
				'en' => 'Show Subtle Privacy-Enhanced Hint Badge on Poster',
				'th' => 'แสดงป้ายแจ้งโหมดปกป้องความเป็นส่วนตัวมุมล่างภาพปก',
			),
			'lbl_uninstall_clean'    => array(
				'en' => 'Delete cached WebP thumbnails & settings on plugin uninstall',
				'th' => 'ลบไฟล์แคชภาพปก WebP และการตั้งค่าทั้งหมดเมื่อถอนการติดตั้งปลั๊กอิน',
			),
			'builder_title'          => array(
				'en' => 'Interactive [gawao_video] Shortcode & Chapters Builder',
				'th' => 'เครื่องมือสร้าง Shortcode [gawao_video] พร้อมตัวอย่างแสดงผลสด',
			),
			'builder_lead'           => array(
				'en' => 'Customize a video embed with clickable chapter timestamp pills underneath the player. Clicking any chapter pill immediately loads & seeks the video to that exact second!',
				'th' => 'สร้างโค้ดฝังวิดีโอพร้อมปุ่มสารบัญช่วงเวลา (Chapters) ใต้กรอบวิดีโอ เมื่อผู้ชมคลิกช่วงเวลาใด ระบบจะโหลดและกระโดดไปยังวินาทีนั้นพร้อมเล่นทันที!',
			),
			'b_url'                  => array(
				'en' => 'YouTube / Shorts / Vimeo URL',
				'th' => 'ลิงก์วิดีโอ YouTube / Shorts / Vimeo',
			),
			'b_title'                => array(
				'en' => 'Accessible Video Title',
				'th' => 'ชื่อวิดีโอ (สำหรับแสดงผลและ Screen Reader / SEO)',
			),
			'b_aspect'               => array(
				'en' => 'Aspect Ratio',
				'th' => 'สัดส่วนกรอบวิดีโอ',
			),
			'b_schema'               => array(
				'en' => 'Per-Embed VideoObject Schema',
				'th' => 'การแสดงผล VideoObject Schema เฉพาะคลิปนี้',
			),
			'b_chapters'             => array(
				'en' => 'Chapter Timestamps (one per line: MM:SS Label)',
				'th' => 'สารบัญช่วงเวลา (บรรทัดละ 1 หัวข้อ เช่น 01:25 ตั้งค่าระบบ)',
			),
			'b_output'               => array(
				'en' => 'Generated Shortcode',
				'th' => 'โค้ด Shortcode ที่พร้อมใช้งาน',
			),
			'b_preview'              => array(
				'en' => 'Live Interactive Facade Preview',
				'th' => 'ตัวอย่าง Facade และปุ่มสารบัญแบบโต้ตอบสด',
			),
			'btn_copy'               => array(
				'en' => 'Copy Shortcode',
				'th' => 'คัดลอก Shortcode',
			),
			'copied'                 => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
			),
			'seo_card_title'         => array(
				'en' => 'GSC-Smart VideoObject JSON-LD Schema Controller',
				'th' => 'ตัวควบคุม VideoObject JSON-LD Schema ตามเกณฑ์ Google Search Console',
			),
			'seo_card_lead'          => array(
				'en' => 'Since December 2023, Google Search Console only indexes video thumbnails in Google Search when the video is the primary content of a Dedicated Watch Page. Outputting VideoObject schema on ordinary blog posts triggers GSC "Video isn\'t on a watch page" warnings.',
				'th' => 'ตั้งแต่เดือนธันวาคม 2023 Google Search Console จะแสดงผลภาพตัวอย่างวิดีโอบนหน้าค้นหาเฉพาะหน้าที่มีวิดีโอเป็นเนื้อหาหลัก (Dedicated Watch Page) เท่านั้น การฝัง VideoObject Schema ในบทความทั่วไปที่มีวิดีโอเป็นเพียงส่วนประกอบเสริมจะทำให้เกิดแจ้งเตือน "Video isn\'t on a watch page" ใน GSC',
			),
			'seo_mode_watch'         => array(
				'en' => 'Watch Pages Only (Recommended by Google — Zero GSC Warnings)',
				'th' => 'เฉพาะหน้า Dedicated Watch Page (แนะนำโดย Google — ไร้แจ้งเตือนกวนใจใน GSC)',
			),
			'seo_mode_watch_desc'    => array(
				'en' => 'Outputs VideoObject JSON-LD (plus Clip Key Moments when chapters are defined) ONLY on posts/pages checked as a "Dedicated Video Watch Page" in the post editor sidebar, or when using schema="yes" in [gawao_video].',
				'th' => 'สร้าง VideoObject JSON-LD (พร้อมข้อมูล Clip Key Moments อัตโนมัติเมื่อมีสารบัญเวลา) เฉพาะโพสต์/หน้าที่ติ๊กเลือก "Dedicated Video Watch Page" ในกล่องด้านข้างหน้าแก้ไขบทความ หรือเมื่อระบุ schema="yes" ใน [gawao_video] เท่านั้น',
			),
			'seo_mode_always'        => array(
				'en' => 'Always Output on Every Video Post',
				'th' => 'สร้าง VideoObject Schema ให้ทุกหน้าที่มีวิดีโออัตโนมัติ',
			),
			'seo_mode_always_desc'   => array(
				'en' => 'Outputs VideoObject JSON-LD for every detected video on singular posts/pages (ideal for dedicated video portals or course sites where every page is a watch page).',
				'th' => 'สร้าง VideoObject JSON-LD สำหรับทุกวิดีโอบนหน้าบทความ/เพจ เหมาะสำหรับเว็บไซต์คลังวิดีโอหรือคอร์สเรียนออนไลน์ที่ทุกหน้าเป็นหน้าดูวิดีโอหลักอยู่แล้ว',
			),
			'seo_mode_off'           => array(
				'en' => 'Off — Let Rank Math / Yoast SEO / Theme Handle Schema',
				'th' => 'ปิด — ให้ปลั๊กอิน Rank Math / Yoast SEO หรือธีมจัดการเอง',
			),
			'seo_mode_off_desc'      => array(
				'en' => 'Disables all JSON-LD output from Gawao Lite Video so there is never duplicate structured data.',
				'th' => 'ปิดการสร้าง JSON-LD จากปลั๊กอินนี้ทั้งหมด เพื่อป้องกัน Schema ซ้ำซ้อนหากคุณใช้ระบบ Video SEO อื่นอยู่แล้ว',
			),
			'mig_card_title'         => array(
				'en' => '1-Click Migration & Legacy Shortcode Compatibility',
				'th' => 'ย้ายข้อมูลใน 1 คลิก และรองรับ Shortcode จากปลั๊กอินเดิมอัตโนมัติ',
			),
			'mig_card_lead'          => array(
				'en' => 'Switching from WP YouTube Lyte or Lazy Load for Videos? Keep existing [lyte id="..."] shortcodes and httpv:// links working seamlessly without editing old posts.',
				'th' => 'ย้ายมาจาก WP YouTube Lyte หรือ Lazy Load for Videos ใช่ไหม? ระบบรองรับโค้ด [lyte id="..."] และลิงก์ httpv:// ในบทความเก่าให้แสดงผลเป็น Gawao Lite Video อัตโนมัติโดยไม่ต้องไล่แก้บทความเดิม',
			),
			'lbl_legacy_lyte'        => array(
				'en' => 'Enable [lyte] Shortcode & httpv:// Protocol Compatibility Alias',
				'th' => 'เปิดโหมดรองรับ Shortcode [lyte] และลิงก์ httpv:// อัตโนมัติ',
			),
			'btn_migrate'            => array(
				'en' => 'Run 1-Click Legacy Settings Import',
				'th' => 'นำเข้าการตั้งค่าจากปลั๊กอินเดิมใน 1 คลิก',
			),
			'migrating'              => array(
				'en' => 'Importing...',
				'th' => 'กำลังนำเข้าข้อมูล...',
			),
			'meta_box_title'         => array(
				'en' => 'Gawao Lite Video — Watch Page SEO',
				'th' => 'Gawao Lite Video — ตั้งค่าหน้า Watch Page SEO',
			),
			'meta_watch_label'       => array(
				'en' => 'Dedicated Video Watch Page (output VideoObject JSON-LD Schema)',
				'th' => 'หน้านี้มีวิดีโอเป็นเนื้อหาหลัก (สร้าง VideoObject JSON-LD Schema)',
			),
			'meta_watch_help'        => array(
				'en' => 'Enable only when a video is the focal point of this page to comply with Google Search Console Watch Page indexing rules.',
				'th' => 'ติ๊กเลือกเฉพาะเมื่อวิดีโอเป็นเนื้อหาหลักของหน้านี้ เพื่อให้ผ่านเกณฑ์ Dedicated Watch Page ของ Google Search Console',
			),
			'meta_custom_title'      => array(
				'en' => 'Custom Video Schema Title (optional)',
				'th' => 'ชื่อวิดีโอสำหรับ Schema (ไม่บังคับ)',
			),
			'meta_custom_desc'       => array(
				'en' => 'Custom Video Schema Description (optional)',
				'th' => 'คำอธิบายวิดีโอสำหรับ Schema (ไม่บังคับ)',
			),
		);

		return $dict;
	}
}
