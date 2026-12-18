<?php
/**
 * Gawao Smart TOC & Reading Progress — Bilingual EN/TH Admin Helper & 9-Language Frontend Auto-Translator
 *
 * Automatically resolves admin UI labels via `get_user_locale()` (EN / TH) and
 * provides 9-language frontend auto-translation (TH, EN, VI, DE, FR, ZH, ES, JA, KO)
 * detecting Polylang, WPML, or WordPress site locale.
 *
 * @package Gawao_Smart_TOC
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_TOC_I18n {

	/**
	 * Supported 9 frontend language codes.
	 *
	 * @var string[]
	 */
	const FRONTEND_LANGS = array( 'th', 'en', 'vi', 'de', 'fr', 'zh', 'es', 'ja', 'ko' );

	/**
	 * Detect active admin UI language ('th' or 'en') via `get_user_locale()`.
	 *
	 * @return string
	 */
	public static function get_admin_lang() {
		$locale = '';
		if ( function_exists( 'get_user_locale' ) ) {
			$locale = (string) get_user_locale();
		} elseif ( function_exists( 'get_locale' ) ) {
			$locale = (string) get_locale();
		}
		$prefix = substr( strtolower( trim( $locale ) ), 0, 2 );
		return ( 'th' === $prefix ) ? 'th' : 'en';
	}

	/**
	 * Detect active frontend language code among the 9 supported languages.
	 * Checks Polylang (`pll_current_language`), WPML (`wpml_current_language`), then `determine_locale()` / `get_locale()`.
	 *
	 * @return string Two-letter language slug (defaults to 'en').
	 */
	public static function get_frontend_lang() {
		$raw = '';

		// 1. Polylang.
		if ( function_exists( 'pll_current_language' ) ) {
			$pll = (string) pll_current_language( 'slug' );
			if ( '' !== $pll ) {
				$raw = $pll;
			}
		}

		// 2. WPML.
		if ( '' === $raw ) {
			if ( has_filter( 'wpml_current_language' ) ) {
				$wpml = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				if ( is_string( $wpml ) && '' !== $wpml ) {
					$raw = $wpml;
				}
			} elseif ( defined( 'ICL_LANGUAGE_CODE' ) && is_string( ICL_LANGUAGE_CODE ) ) {
				$raw = ICL_LANGUAGE_CODE;
			}
		}

		// 3. WordPress core locale.
		if ( '' === $raw ) {
			if ( function_exists( 'determine_locale' ) && ! is_admin() ) {
				$raw = (string) determine_locale();
			} elseif ( function_exists( 'get_locale' ) ) {
				$raw = (string) get_locale();
			}
		}

		$prefix = substr( strtolower( trim( $raw ) ), 0, 2 );
		if ( in_array( $prefix, self::FRONTEND_LANGS, true ) ) {
			return $prefix;
		}

		return 'en';
	}

	/**
	 * Return the 9-language TOC title map.
	 *
	 * @return array<string,string>
	 */
	public static function get_auto_toc_titles() {
		return array(
			'th' => 'สารบัญ',
			'en' => 'Table of Contents',
			'vi' => 'Mục lục',
			'de' => 'Inhaltsverzeichnis',
			'fr' => 'Sommaire',
			'zh' => '目錄',
			'es' => 'Tabla de contenidos',
			'ja' => '目次',
			'ko' => '목차',
		);
	}

	/**
	 * Resolve automatic TOC title for a 2-letter language code.
	 *
	 * @param string|null $lang Optional explicit language code.
	 * @return string
	 */
	public static function get_auto_toc_title( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_frontend_lang();
		}
		$titles = self::get_auto_toc_titles();
		return isset( $titles[ $lang ] ) ? $titles[ $lang ] : $titles['en'];
	}

	/**
	 * Return compact floating pill label across all 9 languages.
	 *
	 * @param string|null $lang Optional explicit language code.
	 * @return string
	 */
	public static function get_floating_pill_label( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_frontend_lang();
		}
		$labels = array(
			'th' => 'สารบัญ',
			'en' => 'Contents',
			'vi' => 'Mục lục',
			'de' => 'Inhalt',
			'fr' => 'Sommaire',
			'zh' => '目錄',
			'es' => 'Contenido',
			'ja' => '目次',
			'ko' => '목차',
		);
		return isset( $labels[ $lang ] ) ? $labels[ $lang ] : $labels['en'];
	}

	/**
	 * Format estimated reading time across all 9 languages.
	 *
	 * @param int         $minutes Estimated reading minutes (minimum 1).
	 * @param string|null $lang    Optional explicit language code.
	 * @return string
	 */
	public static function format_reading_time( $minutes, $lang = null ) {
		$minutes = max( 1, (int) $minutes );
		if ( null === $lang ) {
			$lang = self::get_frontend_lang();
		}
		$patterns = array(
			'th' => 'อ่าน %d นาที',
			'en' => '%d min read',
			'vi' => '%d phút đọc',
			'de' => '%d Min. Lesezeit',
			'fr' => '%d min de lecture',
			'zh' => '閱讀約 %d 分鐘',
			'es' => '%d min de lectura',
			'ja' => '約%d分で読めます',
			'ko' => '%d분 읽기',
		);
		$tpl = isset( $patterns[ $lang ] ) ? $patterns[ $lang ] : $patterns['en'];
		return sprintf( $tpl, $minutes );
	}

	/**
	 * Return accessible frontend toggle labels for the active language.
	 *
	 * @param string|null $lang Optional explicit language code.
	 * @return array<string,string>
	 */
	public static function get_frontend_aria( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_frontend_lang();
		}
		$map = array(
			'th' => array(
				'toggle' => 'แสดงหรือซ่อนสารบัญ',
				'close'  => 'ปิดสารบัญ',
			),
			'en' => array(
				'toggle' => 'Toggle Table of Contents',
				'close'  => 'Close Table of Contents',
			),
			'vi' => array(
				'toggle' => 'Ẩn/hiện mục lục',
				'close'  => 'Đóng mục lục',
			),
			'de' => array(
				'toggle' => 'Inhaltsverzeichnis umschalten',
				'close'  => 'Inhaltsverzeichnis schließen',
			),
			'fr' => array(
				'toggle' => 'Afficher ou masquer le sommaire',
				'close'  => 'Fermer le sommaire',
			),
			'zh' => array(
				'toggle' => '展開或收合目錄',
				'close'  => '關閉目錄',
			),
			'es' => array(
				'toggle' => 'Mostrar u ocultar tabla de contenidos',
				'close'  => 'Cerrar tabla de contenidos',
			),
			'ja' => array(
				'toggle' => '目次を開閉',
				'close'  => '目次を閉じる',
			),
			'ko' => array(
				'toggle' => '목차 열기/닫기',
				'close'  => '목차 닫기',
			),
		);
		return isset( $map[ $lang ] ) ? $map[ $lang ] : $map['en'];
	}

	/**
	 * Translate an admin UI key into EN or TH.
	 *
	 * @param string      $key  Translation dictionary key.
	 * @param string|null $lang Optional 'en' or 'th'.
	 * @return string
	 */
	public static function t( $key, $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_admin_lang();
		}
		$dict = self::get_admin_dictionary();
		if ( isset( $dict[ $key ][ $lang ] ) && '' !== $dict[ $key ][ $lang ] ) {
			return $dict[ $key ][ $lang ];
		}
		if ( isset( $dict[ $key ]['en'] ) ) {
			return $dict[ $key ]['en'];
		}
		return $key;
	}

	/**
	 * Bilingual EN/TH admin UI dictionary.
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function get_admin_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			'action_settings'             => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
			),
			'page_subtitle'               => array(
				'en' => 'Zero-jQuery, Cloudflare edge-cache-safe Table of Contents, Floating ScrollSpy Drawer & GPU Reading Progress Bar (< 8 KB total).',
				'th' => 'สารบัญอัจฉริยะ 9 ภาษา พร้อมปุ่มลอย ScrollSpy และแถบความคืบหน้าการอ่านแบบ GPU ไร้ jQuery และปลอดภัยต่อ Edge Cache 100% (< 8 KB)',
			),
			'badge_cache_safe'            => array(
				'en' => '0 Cookies · CF-Cache HIT Safe',
				'th' => 'ไร้คุกกี้ · รองรับ Edge Cache 100%',
			),
			'badge_lightweight'           => array(
				'en' => '< 8 KB Vanilla CSS+JS',
				'th' => 'เบาพิเศษ < 8 KB ไร้ jQuery',
			),
			'notice_saved'                => array(
				'en' => 'Gawao Smart TOC settings saved successfully.',
				'th' => 'บันทึกการตั้งค่า Gawao Smart TOC เรียบร้อยแล้ว',
			),
			'tab_general'                 => array(
				'en' => 'General & Placement',
				'th' => 'ทั่วไปและการแสดงผล',
			),
			'tab_appearance'              => array(
				'en' => 'Appearance, Floating Drawer & Progress Bar',
				'th' => 'ดีไซน์ ปุ่มลอย และแถบการอ่าน',
			),
			'tab_migration'               => array(
				'en' => 'Shortcodes & 1-Click Migration',
				'th' => 'Shortcodes และย้ายข้อมูล 1 คลิก',
			),
			'btn_save'                    => array(
				'en' => 'Save Changes',
				'th' => 'บันทึกการเปลี่ยนแปลง',
			),
			'btn_copy'                    => array(
				'en' => 'Copy',
				'th' => 'คัดลอก',
			),
			'copied'                      => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
			),
			'card_post_types'             => array(
				'en' => 'Content Scope & Heading Parser',
				'th' => 'ประเภทเนื้อหาและการดึงหัวข้อ',
			),
			'field_post_types'            => array(
				'en' => 'Auto-Enable on Post Types',
				'th' => 'เปิดใช้งานอัตโนมัติบนประเภทเนื้อหา',
			),
			'field_post_types_desc'       => array(
				'en' => 'Authors can still Force Enable or Disable TOC on any individual post via the Gawao Smart TOC editor meta box.',
				'th' => 'ผู้เขียนยังสามารถเลือกบังคับเปิดหรือปิดสารบัญรายบทความได้ผ่านกล่อง Gawao Smart TOC ในหน้าแก้ไขโพสต์',
			),
			'field_heading_levels'        => array(
				'en' => 'Heading Levels to Include',
				'th' => 'ระดับหัวข้อที่ต้องการนำมาสร้างสารบัญ',
			),
			'field_min_headings'          => array(
				'en' => 'Minimum Headings Required',
				'th' => 'จำนวนหัวข้อขั้นต่ำจึงจะแสดงสารบัญ',
			),
			'field_min_headings_desc'     => array(
				'en' => 'Skip auto-inserting TOC on short posts with fewer headings than this threshold (default: 3).',
				'th' => 'ไม่แทรกสารบัญอัตโนมัติหากบทความมีหัวข้อต่ำกว่าจำนวนนี้ (ค่าเริ่มต้น: 3 หัวข้อ)',
			),
			'card_inline_toc'             => array(
				'en' => 'Inline Collapsible TOC Card & 9-Language Title',
				'th' => 'กล่องสารบัญในเนื้อหา & ชื่อสารบัญอัตโนมัติ 9 ภาษา',
			),
			'field_inline_enabled'        => array(
				'en' => 'Enable Inline Collapsible TOC Card',
				'th' => 'เปิดใช้งานกล่องสารบัญในเนื้อหา (Inline TOC Card)',
			),
			'field_inline_enabled_desc'   => array(
				'en' => 'Injects a semantic, accessible TOC card inside the article body (or via shortcode / Gutenberg block).',
				'th' => 'แสดงกล่องสารบัญที่พับเก็บได้ภายในบทความ (หรือวางตำแหน่งเองผ่าน Shortcode / Gutenberg Block)',
			),
			'field_insert_position'       => array(
				'en' => 'Auto-Insert Position',
				'th' => 'ตำแหน่งการแทรกสารบัญอัตโนมัติ',
			),
			'pos_before_first_heading'    => array(
				'en' => 'Before 1st Heading (Recommended)',
				'th' => 'ก่อนหัวข้อแรก (แนะนำ)',
			),
			'pos_after_first_heading'     => array(
				'en' => 'After 1st Heading',
				'th' => 'หลังหัวข้อแรก',
			),
			'pos_after_first_paragraph'   => array(
				'en' => 'After 1st Paragraph',
				'th' => 'หลังย่อหน้าแรก',
			),
			'pos_top'                     => array(
				'en' => 'Top of Content',
				'th' => 'บนสุดของเนื้อหา',
			),
			'pos_manual'                  => array(
				'en' => 'Manual Only ([gawao_toc] or Gutenberg Block)',
				'th' => 'วางเองเท่านั้น ([gawao_toc] หรือบล็อก Gutenberg)',
			),
			'field_title_mode'            => array(
				'en' => 'TOC Heading Title',
				'th' => 'หัวข้อชื่อกล่องสารบัญ',
			),
			'title_mode_auto'             => array(
				'en' => 'Auto 9-Language Detection (Polylang / WPML / Locale)',
				'th' => 'แปลอัตโนมัติ 9 ภาษาตามหน้าเว็บ (Polylang / WPML / Locale)',
			),
			'title_mode_custom'           => array(
				'en' => 'Custom Static Title',
				'th' => 'กำหนดชื่อสารบัญเอง',
			),
			'field_hierarchical'          => array(
				'en' => 'Hierarchical Numbering (1., 1.1, 1.2)',
				'th' => 'แสดงลำดับหัวข้อย่อยอัตโนมัติ (1., 1.1, 1.2)',
			),
			'field_collapsible'           => array(
				'en' => 'Collapsible Toggle (localStorage Memory, 0 Cookies)',
				'th' => 'ปุ่มพับเก็บ/กางสารบัญ (จำค่าใน localStorage ไร้คุกกี้)',
			),
			'field_default_collapsed'     => array(
				'en' => 'Start Collapsed by Default for First-Time Visitors',
				'th' => 'พับเก็บสารบัญเป็นค่าเริ่มต้นสำหรับผู้เข้าชมครั้งแรก',
			),
			'field_reading_time'          => array(
				'en' => 'Show Estimated Reading Time Pill (Multilingual 9-Language)',
				'th' => 'แสดงป้ายเวลาอ่านโดยประมาณ (รองรับ 9 ภาษา + นับคำไทย/CJK แม่นยำ)',
			),
			'field_wpm'                   => array(
				'en' => 'Reading Speed (Words / Min)',
				'th' => 'ความเร็วการอ่าน (คำต่อนาที)',
			),
			'card_anchors_filters'        => array(
				'en' => 'Multilingual Anchors, Safe Exclusions & Theme Guard',
				'th' => 'ลิงก์หัวข้อหลายภาษา ตัวกรองคำปลอดภัย และการทำงานร่วมกับธีม',
			),
			'field_anchor_mode'           => array(
				'en' => 'Heading Anchor Slug Format',
				'th' => 'รูปแบบ Anchor ID ของหัวข้อ',
			),
			'anchor_multilingual'         => array(
				'en' => 'Clean Multilingual Readable Slugs (Thai, Latin/Vietnamese, CJK, JA, KO)',
				'th' => 'สลักอ่านง่ายรองรับหลายภาษา (ไทย, อังกฤษ/เวียดนาม, จีน, ญี่ปุ่น, เกาหลี)',
			),
			'anchor_ascii'                => array(
				'en' => 'Compact ASCII Prefix (#section-1, #section-2)',
				'th' => 'รหัสภาษาอังกฤษสั้นกระชับ (#section-1, #section-2)',
			),
			'field_exclude'               => array(
				'en' => 'Word-Boundary-Safe Exclude Headings (one pattern per line)',
				'th' => 'ยกเว้นหัวข้อไม่ให้เข้าสารบัญแบบ Word-Boundary-Safe (บรรทัดละ 1 รูปแบบ)',
			),
			'field_exclude_desc'          => array(
				'en' => 'Use * for wildcards (e.g. Related Posts*). Matches whole words/phrases safely — never strips French "Comment...", German "Alltag", or English "Storage".',
				'th' => 'ใช้ * แทนคำต่อท้ายได้ (เช่น Related Posts*) ระบบตรวจขอบเขตคำอัจฉริยะ ไม่ตัดคำผิดพลาดในภาษาฝรั่งเศส เยอรมัน หรืออังกฤษ',
			),
			'field_coexist_mode'          => array(
				'en' => 'Gawao Theme Built-in TOC Conflict Guard',
				'th' => 'โหมดป้องกันสารบัญซ้ำซ้อนกับธีม Gawao',
			),
			'coexist_override'            => array(
				'en' => 'Seamless Override — Replace built-in theme TOC & progress bar cleanly (Recommended)',
				'th' => 'แทนที่อัตโนมัติไร้รอยต่อ — ปิดสารบัญเดิมของธีมเพื่อไม่ให้แสดงซ้ำซ้อน (แนะนำ)',
			),
			'coexist_theme_primary'       => array(
				'en' => 'Defer to Theme TOC — Keep theme TOC active, use plugin for manual shortcodes only',
				'th' => 'ให้สารบัญของธีมเป็นหลัก — ใช้ปลั๊กอินเฉพาะจุดที่วาง Shortcode เอง',
			),
			'coexist_both'                => array(
				'en' => 'Coexist Mode — Leave theme output untouched (existing heading IDs always preserved)',
				'th' => 'ทำงานร่วมกัน — ไม่แตะค่าของธีม (ยังคงรักษา ID หัวข้อเดิมไม่สร้างซ้ำ)',
			),
			'card_style'                  => array(
				'en' => 'Card Design, Colors & Dark Mode',
				'th' => 'สไตล์กล่องสารบัญ สีหลัก และโหมดมืด (Dark Mode)',
			),
			'field_theme_preset'          => array(
				'en' => 'Card Style Preset',
				'th' => 'รูปแบบดีไซน์กล่องสารบัญ',
			),
			'preset_clean'                => array(
				'en' => 'Clean Card (Subtle border & soft surface)',
				'th' => 'Clean Card (การ์ดขาวสะอาด ขอบบางเรียบหรู)',
			),
			'preset_tinted'               => array(
				'en' => 'Tinted Accent (Soft brand tint + left accent bar)',
				'th' => 'Tinted Accent (พื้นหลังโทนสีแบรนด์อ่อนๆ พร้อมแถบสีด้านซ้าย)',
			),
			'preset_minimal'              => array(
				'en' => 'Minimal Editorial (Top/bottom hairlines, zero box)',
				'th' => 'Minimal Editorial (เส้นคั่นบางสไตล์นิตยสาร ไม่ตีกรอบ)',
			),
			'preset_bordered'             => array(
				'en' => 'Crisp Bordered (High-contrast outline)',
				'th' => 'Crisp Bordered (กรอบเส้นคมชัด อ่านง่าย)',
			),
			'field_accent_color'          => array(
				'en' => 'Primary Accent Color',
				'th' => 'สีหลัก (Accent Color)',
			),
			'field_border_radius'         => array(
				'en' => 'Card Corner Radius (px)',
				'th' => 'ความโค้งมนของขอบการ์ด (px)',
			),
			'field_scroll_offset'         => array(
				'en' => 'Sticky Header Scroll Offset (px)',
				'th' => 'ระยะเว้นขอบบนเวลาเลื่อนไปยังหัวข้อ (px)',
			),
			'card_floating'               => array(
				'en' => 'Smart Floating TOC Pill + Upward ScrollSpy Drawer',
				'th' => 'ปุ่มสารบัญลอยอัจฉริยะ + ลิ้นชัก ScrollSpy เปิดขึ้นด้านบน',
			),
			'field_floating_enabled'      => array(
				'en' => 'Enable Floating Pill & Popover Drawer (Contents · 42%)',
				'th' => 'เปิดใช้งานปุ่มลอยมุมล่างพร้อม % การอ่านและลิ้นชักสารบัญ',
			),
			'field_floating_enabled_desc' => array(
				'en' => 'Compact pill with live reading percentage and IntersectionObserver active section highlight — zero overlap with 1440px layouts or sidebars.',
				'th' => 'ปุ่มลอยกะทัดรัดแสดง % การอ่านแบบสด กดเปิดลิ้นชักชี้หัวข้อที่กำลังอ่านอัตโนมัติ ไม่บังเนื้อหาหรือ Sidebar บนจอ 1440px',
			),
			'field_floating_pos'          => array(
				'en' => 'Floating Pill Corner',
				'th' => 'ตำแหน่งปุ่มสารบัญลอย',
			),
			'pos_bottom_right'            => array(
				'en' => 'Bottom Right',
				'th' => 'มุมขวาล่าง',
			),
			'pos_bottom_left'             => array(
				'en' => 'Bottom Left',
				'th' => 'มุมซ้ายล่าง',
			),
			'field_ultrawide_dock'        => array(
				'en' => 'Ultra-Wide Auto-Dock on >= 2080px Monitors',
				'th' => 'กางเป็นแถบด้านข้างอัตโนมัติบนจอกว้างพิเศษ (>= 2080px)',
			),
			'field_ultrawide_dock_desc'   => array(
				'en' => 'Automatically docks the TOC cleanly in unused outer margin on 2080px+ displays without touching content or sidebars.',
				'th' => 'ใช้พื้นที่ขอบว่างด้านนอกบนจอ >= 2080px แสดงสารบัญด้านข้างอย่างสวยงามโดยไม่ทับเนื้อหาหลักหรือ Sidebar',
			),
			'card_progress'               => array(
				'en' => 'GPU-Accelerated Reading Progress Bar',
				'th' => 'แถบความคืบหน้าการอ่านแบบ GPU-Accelerated',
			),
			'field_progress_pos'          => array(
				'en' => 'Reading Progress Bar Position',
				'th' => 'ตำแหน่งแถบความคืบหน้าการอ่าน',
			),
			'prog_top'                    => array(
				'en' => 'Top of Viewport (GPU scaleX)',
				'th' => 'ขอบบนสุดของหน้าจอ (GPU scaleX ลื่นพิเศษ)',
			),
			'prog_bottom'                 => array(
				'en' => 'Bottom of Viewport',
				'th' => 'ขอบล่างสุดของหน้าจอ',
			),
			'prog_off'                    => array(
				'en' => 'Off / Disabled',
				'th' => 'ปิดใช้งาน',
			),
			'field_progress_height'       => array(
				'en' => 'Bar Thickness (px)',
				'th' => 'ความหนาของแถบ (px)',
			),
			'field_progress_color'        => array(
				'en' => 'Custom Progress Bar Color (optional, defaults to Accent Color)',
				'th' => 'กำหนดสีแถบแยกต่างหาก (เว้นว่างเพื่อใช้สีเดียวกับ Accent Color)',
			),
			'preview_title'               => array(
				'en' => 'Live Interactive Preview',
				'th' => 'ตัวอย่างแสดงผลจริงแบบโต้ตอบ (Live Preview)',
			),
			'preview_dark_toggle'         => array(
				'en' => 'Dark Mode Preview',
				'th' => 'จำลองโหมดมืด',
			),
			'card_shortcodes'             => array(
				'en' => 'Shortcodes & Gutenberg Block Reference',
				'th' => 'คู่มือ Shortcodes และบล็อก Gutenberg',
			),
			'card_migration'              => array(
				'en' => '1-Click Migration from Easy Table of Contents & LuckyWP TOC',
				'th' => 'ย้ายการตั้งค่าและ Shortcode ใน 1 คลิกจาก Easy TOC และ LuckyWP TOC',
			),
			'field_legacy_aliases'        => array(
				'en' => 'Keep Fallback [ez-toc] & [lwptoc] Shortcode Aliases Active',
				'th' => 'เปิดโหมดรองรับ Shortcode เดิม [ez-toc] และ [lwptoc] อัตโนมัติ',
			),
			'field_legacy_aliases_desc'   => array(
				'en' => 'Automatically renders Gawao Smart TOC wherever old [ez-toc] or [lwptoc] shortcodes exist after deactivating those plugins.',
				'th' => 'แปลงการแสดงผล [ez-toc] และ [lwptoc] ในบทความเก่าเป็น Gawao Smart TOC ทันทีเมื่อปิดปลั๊กอินเดิม ไม่ทิ้งโค้ดดิบหน้าเว็บ',
			),
			'btn_migrate_now'             => array(
				'en' => 'Run 1-Click Migration Now',
				'th' => 'เริ่มย้ายข้อมูลและแปลง Shortcode ใน 1 คลิก',
			),
			'migrating'                   => array(
				'en' => 'Migrating settings & shortcodes...',
				'th' => 'กำลังนำเข้าการตั้งค่าและแปลง Shortcode...',
			),
			'migrate_done'                => array(
				'en' => 'Migration completed!',
				'th' => 'ย้ายข้อมูลสำเร็จเรียบร้อย!',
			),
			'field_uninstall_clean'       => array(
				'en' => 'Delete plugin settings & post meta if plugin is uninstalled',
				'th' => 'ลบข้อมูลการตั้งค่าทั้งหมดเมื่อถอนการติดตั้งปลั๊กอิน',
			),
			'metabox_title'               => array(
				'en' => 'Gawao Smart TOC',
				'th' => 'Gawao Smart TOC (สารบัญ)',
			),
			'meta_status_label'           => array(
				'en' => 'TOC Display for This Post',
				'th' => 'การแสดงสารบัญสำหรับหน้านี้',
			),
			'meta_status_default'         => array(
				'en' => 'Default (Follow Global Settings)',
				'th' => 'ตามค่าเริ่มต้นของเว็บไซต์',
			),
			'meta_status_enable'          => array(
				'en' => 'Force Enable TOC',
				'th' => 'บังคับแสดงสารบัญในหน้านี้',
			),
			'meta_status_disable'         => array(
				'en' => 'Disable TOC on This Post',
				'th' => 'ปิดสารบัญในหน้านี้',
			),
			'meta_levels_label'           => array(
				'en' => 'Override Heading Levels (optional)',
				'th' => 'กำหนดระดับหัวข้อเฉพาะหน้านี้ (ไม่เลือก = ใช้ค่าหลัก)',
			),
		);

		return $dict;
	}
}
