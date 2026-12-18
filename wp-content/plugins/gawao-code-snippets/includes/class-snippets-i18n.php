<?php
/**
 * Gawao Code Snippets & Safe Header/Footer — Bilingual EN / TH Admin UI Helper
 *
 * Automatically resolves user locale via `get_user_locale()` in wp-admin
 * (falling back to `get_locale()` and English) with zero external .mo overhead.
 *
 * @package Gawao_Code_Snippets
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Snippets_I18n {

	/**
	 * Supported 2-letter language codes.
	 *
	 * @var string[]
	 */
	const SUPPORTED = array( 'en', 'th' );

	/**
	 * Detect active admin language ('th' or 'en').
	 *
	 * @return string
	 */
	public static function get_lang() {
		$raw = '';
		if ( function_exists( 'get_user_locale' ) ) {
			$raw = (string) get_user_locale();
		} elseif ( function_exists( 'get_locale' ) ) {
			$raw = (string) get_locale();
		}

		$prefix = substr( strtolower( trim( $raw ) ), 0, 2 );
		if ( in_array( $prefix, self::SUPPORTED, true ) ) {
			return $prefix;
		}
		return 'en';
	}

	/**
	 * Translate a UI key into the active language (falling back to English).
	 *
	 * @param string      $key  Dictionary key.
	 * @param string|null $lang Optional explicit 2-letter language code.
	 * @return string
	 */
	public static function t( $key, $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang();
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
	 * Return localized strings for `assets/snippets-admin.js`.
	 *
	 * @param string|null $lang Optional explicit language code.
	 * @return array<string,string>
	 */
	public static function get_js_strings( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang();
		}
		$keys = array(
			'confirm_delete',
			'copied',
			'copy',
			'saving',
			'saved_ok',
			'toggle_failed',
			'migrating',
			'migrate_done',
			'syntax_checking',
			'syntax_valid',
			'editor_add_title',
			'editor_edit_title',
			'no_match_filter',
		);
		$out  = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::t( $k, $lang );
		}
		return $out;
	}

	/**
	 * Bilingual EN / TH dictionary.
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function get_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			// Header & Pills
			'page_title'               => array(
				'en' => 'Gawao Code Snippets & Safe Header/Footer',
				'th' => 'Gawao Code Snippets & Safe Header/Footer',
			),
			'page_sub'                 => array(
				'en' => 'Zero-bloat PHP, JS, CSS & HTML snippets with Auto Panic Safe-Mode recovery, clean Header/Footer scripts, and 10 ready-made WordPress tweaks.',
				'th' => 'ระบบจัดการโค้ด PHP, JS, CSS และ HTML แบบไร้น้ำหนักส่วนเกิน พร้อมเกราะป้องกันเว็บล่มอัตโนมัติ (Auto Panic Safe-Mode), ช่องใส่สคริปต์ Header/Footer และสวิตช์ปรับแต่ง WordPress สำเร็จรูป 10 รายการ',
			),
			'pill_shield_ready'        => array(
				'en' => 'Auto Panic Shield Active',
				'th' => 'เกราะป้องกันเว็บล่มทำงานอยู่',
			),
			'pill_safe_mode_on'        => array(
				'en' => 'SAFE MODE ACTIVE (PHP Paused)',
				'th' => 'โหมดกู้ชีพทำงานอยู่ (หยุด PHP ชั่วคราว)',
			),
			'btn_new_snippet'          => array(
				'en' => 'Add New Snippet',
				'th' => 'เพิ่มโค้ด Snippet ใหม่',
			),
			'settings_link'            => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
			),

			// KPI Stats
			'stat_active_snippets'     => array(
				'en' => 'Active Snippets',
				'th' => 'Snippets ที่เปิดใช้งาน',
			),
			'stat_panic_shield'        => array(
				'en' => 'Auto Panic Safe-Mode',
				'th' => 'สถานะเกราะป้องกันเว็บล่ม',
			),
			'stat_shield_ok'           => array(
				'en' => '0 Fatal Errors',
				'th' => 'ปกติ (0 ข้อผิดพลาด)',
			),
			'stat_shield_paused'       => array(
				'en' => 'Auto-Paused',
				'th' => 'หยุดอัตโนมัติ',
			),
			'stat_hf_scripts'          => array(
				'en' => 'Header & Footer Scripts',
				'th' => 'สคริปต์ Header & Footer',
			),
			'stat_hf_active'           => array(
				'en' => 'Configured',
				'th' => 'ตั้งค่าแล้ว',
			),
			'stat_hf_empty'            => array(
				'en' => 'Empty',
				'th' => 'ยังไม่ได้ใส่',
			),
			'stat_tweaks'              => array(
				'en' => 'Zero-Bloat WP Tweaks',
				'th' => 'สวิตช์ปรับแต่งความเร็ว/ความปลอดภัย',
			),

			// Tabs
			'tab_snippets'             => array(
				'en' => 'All Snippets & Editor',
				'th' => 'จัดการ Snippets & แก้ไขโค้ด',
			),
			'tab_header_footer'        => array(
				'en' => 'Header & Footer Scripts',
				'th' => 'สคริปต์ Header & Footer',
			),
			'tab_tweaks'               => array(
				'en' => '1-Click Zero-Bloat Tweaks',
				'th' => 'สวิตช์ปรับแต่ง WP (10 รายการ)',
			),
			'tab_migration'            => array(
				'en' => 'Import / Export & Migration',
				'th' => 'นำเข้า / ส่งออก & ย้ายปลั๊กอิน',
			),

			// Alerts & Banners
			'safe_mode_banner_title'   => array(
				'en' => 'Safe-Mode Recovery is Currently Active — All custom PHP snippets are temporarily bypassed.',
				'th' => 'กำลังอยู่ในโหมดกู้ชีพ (Safe-Mode) — หยุดรันโค้ด PHP ทั้งหมดชั่วคราวเพื่อให้คุณแก้ไขหรือปิด Snippet ที่มีปัญหาได้',
			),
			'safe_mode_banner_const'   => array(
				'en' => 'Triggered by GAWAO_SNIPPETS_SAFE_MODE in wp-config.php. Remove or set it to false when ready.',
				'th' => 'เปิดใช้งานผ่านค่าคงที่ GAWAO_SNIPPETS_SAFE_MODE ในไฟล์ wp-config.php (ลบออกหรือตั้งเป็น false เมื่อแก้ไขเสร็จ)',
			),
			'safe_mode_banner_url'     => array(
				'en' => 'Triggered via ?gawao_safe_mode=1 recovery URL. Deactivate any problematic snippet below, then exit Safe-Mode.',
				'th' => 'เปิดใช้งานผ่านลิงก์กู้ชีพ ?gawao_safe_mode=1 กรุณาปิดสวิตช์ Snippet ที่มีปัญหาด้านล่าง แล้วกดออกจาก Safe-Mode',
			),
			'btn_exit_safe_mode'       => array(
				'en' => 'Exit Safe-Mode',
				'th' => 'ออกจาก Safe-Mode',
			),
			'paused_alert_title'       => array(
				'en' => 'Auto Panic Safe-Mode caught a PHP error and automatically paused the snippet below to keep your site online:',
				'th' => 'เกราะ Auto Panic Safe-Mode ตรวจพบข้อผิดพลาดร้ายแรงและปิดสวิตช์ Snippet อัตโนมัติเพื่อป้องกันเว็บล่ม:',
			),
			'btn_edit_fix'             => array(
				'en' => 'Edit & Fix',
				'th' => 'เปิดแก้ไขโค้ด',
			),
			'btn_dismiss_error'        => array(
				'en' => 'Clear Error',
				'th' => 'ล้างแจ้งเตือน',
			),

			// Toast Messages
			'msg_snippet_saved'        => array(
				'en' => 'Snippet saved successfully.',
				'th' => 'บันทึกโค้ด Snippet เรียบร้อยแล้ว',
			),
			'msg_snippet_syntax_err'   => array(
				'en' => 'Snippet saved as INACTIVE because PHP syntax check detected an error:',
				'th' => 'บันทึกโค้ดไว้ในสถานะ "ปิดชั่วคราว" เนื่องจากตรวจพบข้อผิดพลาดทางไวยากรณ์ PHP:',
			),
			'msg_snippet_deleted'      => array(
				'en' => 'Snippet deleted.',
				'th' => 'ลบ Snippet เรียบร้อยแล้ว',
			),
			'msg_hf_saved'             => array(
				'en' => 'Global Header, Body & Footer scripts saved.',
				'th' => 'บันทึกสคริปต์ Header, Body และ Footer เรียบร้อยแล้ว',
			),
			'msg_tweaks_saved'         => array(
				'en' => '1-Click Zero-Bloat WordPress Tweaks updated.',
				'th' => 'บันทึกการตั้งค่าสวิตช์ปรับแต่ง WordPress เรียบร้อยแล้ว',
			),
			'msg_import_done'          => array(
				'en' => 'JSON import completed:',
				'th' => 'นำเข้าไฟล์ JSON สำเร็จ:',
			),
			'msg_import_err'           => array(
				'en' => 'Invalid JSON backup file. Please choose a valid Gawao Code Snippets export file.',
				'th' => 'ไฟล์ JSON ไม่ถูกต้อง กรุณาเลือกไฟล์สำรองข้อมูลจาก Gawao Code Snippets',
			),
			'msg_perm_denied'          => array(
				'en' => 'Permission denied. Multisite Super Admin or unfiltered_html capability is required to manage executable code.',
				'th' => 'ไม่มีสิทธิ์ดำเนินการ (บน Multisite ต้องเป็น Super Admin หรือมีสิทธิ์ unfiltered_html จึงจะจัดการโค้ดได้)',
			),

			// Snippets List & Filters
			'filter_all'               => array(
				'en' => 'All',
				'th' => 'ทั้งหมด',
			),
			'search_placeholder'       => array(
				'en' => 'Search snippets by title, description, or ID...',
				'th' => 'ค้นหาชื่อ Snippet, คำอธิบาย หรือหมายเลข ID...',
			),
			'col_status'               => array(
				'en' => 'Active',
				'th' => 'สถานะ',
			),
			'col_snippet'              => array(
				'en' => 'Snippet & Shortcode',
				'th' => 'ชื่อโค้ด & Shortcode',
			),
			'col_type'                 => array(
				'en' => 'Type',
				'th' => 'ประเภท',
			),
			'col_location'             => array(
				'en' => 'Location & Conditions',
				'th' => 'ตำแหน่งที่รัน & เงื่อนไข',
			),
			'col_priority'             => array(
				'en' => 'Priority',
				'th' => 'ลำดับ',
			),
			'col_actions'              => array(
				'en' => 'Actions',
				'th' => 'จัดการ',
			),
			'empty_snippets_title'     => array(
				'en' => 'No custom snippets yet',
				'th' => 'ยังไม่มีโค้ด Snippet ในระบบ',
			),
			'empty_snippets_desc'      => array(
				'en' => 'Click "Add New Snippet" to create your first PHP, JS, CSS, or HTML snippet, or import from Code Snippets / WPCode in 1 click.',
				'th' => 'กดปุ่ม "เพิ่มโค้ด Snippet ใหม่" เพื่อสร้างโค้ด PHP, JS, CSS หรือ HTML ชิ้นแรก หรือนำเข้าจากปลั๊กอินเดิมในแท็บย้ายปลั๊กอิน',
			),
			'no_match_filter'          => array(
				'en' => 'No snippets match your current filter or search query.',
				'th' => 'ไม่พบ Snippet ที่ตรงกับหมวดหมู่หรือคำค้นหา',
			),
			'btn_edit'                 => array(
				'en' => 'Edit',
				'th' => 'แก้ไข',
			),
			'btn_delete'               => array(
				'en' => 'Delete',
				'th' => 'ลบ',
			),

			// Editor Drawer / Form
			'editor_add_title'         => array(
				'en' => 'Create New Code Snippet',
				'th' => 'สร้างโค้ด Snippet ใหม่',
			),
			'editor_edit_title'        => array(
				'en' => 'Edit Code Snippet',
				'th' => 'แก้ไขโค้ด Snippet',
			),
			'field_title'              => array(
				'en' => 'Snippet Title',
				'th' => 'ชื่อ Snippet',
			),
			'field_title_ph'           => array(
				'en' => 'e.g. Custom Excerpt Length or Pricing Page Schema',
				'th' => 'เช่น ปรับความยาว Excerpt หรือ เพิ่ม Schema หน้าสินค้า',
			),
			'field_code_type'          => array(
				'en' => 'Code Type',
				'th' => 'ประเภทโค้ด',
			),
			'field_location'           => array(
				'en' => 'Execution Location',
				'th' => 'ตำแหน่งที่ต้องการรัน',
			),
			'field_priority'           => array(
				'en' => 'Priority',
				'th' => 'ลำดับการทำงาน (Priority)',
			),
			'field_code'               => array(
				'en' => 'Code Editor (Tab indents · Ctrl/Cmd+S saves)',
				'th' => 'ช่องเขียนโค้ด (กด Tab เพื่อย่อหน้า · กด Ctrl/Cmd+S เพื่อบันทึก)',
			),
			'field_code_hint_php'      => array(
				'en' => 'Write pure PHP code (opening <?php tag is optional and stripped automatically). Pre-save syntax check & Panic Safe-Mode are active.',
				'th' => 'เขียนโค้ด PHP ได้ทันที (ไม่ต้องใส่ <?php เปิดหัวไฟล์ หรือใส่ก็ได้ระบบตัดให้อัตโนมัติ) มีระบบตรวจไวยากรณ์ก่อนบันทึกและป้องกันเว็บล่ม',
			),
			'field_code_hint_js'       => array(
				'en' => 'Write JavaScript code (automatically wrapped in <script> tags unless you include your own <script> tag).',
				'th' => 'เขียนโค้ด JavaScript ได้ทันที (ระบบครอบแท็ก <script> ให้อัตโนมัติ เว้นแต่คุณระบุ <script> เอง)',
			),
			'field_code_hint_css'      => array(
				'en' => 'Write CSS rules (automatically wrapped in <style> tags unless you include your own <style> tag).',
				'th' => 'เขียนโค้ด CSS ได้ทันที (ระบบครอบแท็ก <style> ให้อัตโนมัติ เว้นแต่คุณระบุ <style> เอง)',
			),
			'field_code_hint_html'     => array(
				'en' => 'Write raw HTML, shortcodes, or mixed <script>/<style> embeds.',
				'th' => 'เขียน HTML, Shortcode หรือโค้ดฝัง <script>/<style> ได้ตามต้องการ',
			),
			'field_description'        => array(
				'en' => 'Notes / Description (Optional)',
				'th' => 'คำอธิบาย / บันทึกช่วยจำ (ไม่บังคับ)',
			),
			'field_desc_ph'            => array(
				'en' => 'Brief note explaining why this snippet exists...',
				'th' => 'อธิบายสั้นๆ ว่าโค้ดนี้ใช้ทำอะไร...',
			),
			'field_conditions_title'   => array(
				'en' => 'Smart Targeting Conditions (Optional)',
				'th' => 'เงื่อนไขจำกัดการรันโค้ด (ไม่บังคับ)',
			),
			'field_cond_post_types'    => array(
				'en' => 'Limit to Singular Post Types (leave unchecked for all)',
				'th' => 'รันเฉพาะหน้าเนื้อหาประเภทที่เลือก (ไม่ติ๊ก = รันทุกหน้า)',
			),
			'field_cond_url'           => array(
				'en' => 'URL Path Match Pattern (supports * wildcard, e.g. /blog/* or /checkout*)',
				'th' => 'รันเฉพาะ URL Path ที่ตรงรูปแบบ (รองรับ * เช่น /blog/* หรือ /shop/*)',
			),
			'field_cond_no_admin'      => array(
				'en' => 'Skip execution for logged-in Administrators',
				'th' => 'ไม่ต้องรันโค้ดนี้สำหรับผู้ดูแลระบบ (Administrator) ที่ล็อกอินอยู่',
			),
			'field_active_on_save'     => array(
				'en' => 'Activate snippet immediately',
				'th' => 'เปิดใช้งาน Snippet นี้ทันทีหลังบันทึก',
			),
			'btn_save_snippet'         => array(
				'en' => 'Save Snippet',
				'th' => 'บันทึก Snippet',
			),
			'btn_cancel_edit'          => array(
				'en' => 'Cancel',
				'th' => 'ยกเลิก',
			),
			'btn_check_syntax'         => array(
				'en' => 'Verify PHP Syntax',
				'th' => 'ตรวจไวยากรณ์ PHP',
			),
			'syntax_checking'          => array(
				'en' => 'Checking PHP syntax...',
				'th' => 'กำลังตรวจไวยากรณ์ PHP...',
			),
			'syntax_valid'             => array(
				'en' => 'PHP syntax OK — 0 parse errors detected.',
				'th' => 'ไวยากรณ์ PHP ถูกต้อง 100% ไม่พบข้อผิดพลาด',
			),

			// Locations Labels
			'loc_everywhere'           => array(
				'en' => 'Run Everywhere (Frontend & Admin)',
				'th' => 'รันทุกหน้า (หน้าเว็บ & หลังบ้าน)',
			),
			'loc_frontend_only'        => array(
				'en' => 'Frontend Only',
				'th' => 'เฉพาะหน้าบ้าน (Frontend Only)',
			),
			'loc_admin_only'           => array(
				'en' => 'WP Admin Only',
				'th' => 'เฉพาะหลังบ้าน (WP Admin Only)',
			),
			'loc_site_head'            => array(
				'en' => 'Site <head> (wp_head)',
				'th' => 'ในส่วน <head> ของเว็บ (wp_head)',
			),
			'loc_body_open'            => array(
				'en' => 'After <body> Open (wp_body_open)',
				'th' => 'หลังเปิดแท็ก <body> (wp_body_open)',
			),
			'loc_site_footer'          => array(
				'en' => 'Site Footer (wp_footer)',
				'th' => 'ส่วนท้ายเว็บก่อนปิด </body> (wp_footer)',
			),
			'loc_before_content'       => array(
				'en' => 'Before Post Content',
				'th' => 'ก่อนเนื้อหาบทความ (Before Content)',
			),
			'loc_after_content'        => array(
				'en' => 'After Post Content',
				'th' => 'หลังเนื้อหาบทความ (After Content)',
			),
			'loc_shortcode_only'       => array(
				'en' => 'Shortcode Only [gawao_snippet]',
				'th' => 'เรียกใช้ผ่าน Shortcode เท่านั้น',
			),

			// Safe-Mode Recovery Card
			'recovery_card_title'      => array(
				'en' => 'Emergency Panic Safe-Mode Recovery Guide',
				'th' => 'คู่มือกู้ชีพฉุกเฉิน (Auto Panic Safe-Mode Recovery)',
			),
			'recovery_card_desc'       => array(
				'en' => 'Bookmark the URL below. Even if a custom snippet ever conflicts with another plugin update, visiting this URL as an admin or on wp-login.php immediately bypasses all PHP snippets so you can never lock yourself out.',
				'th' => 'บุ๊กมาร์กลิงก์ฉุกเฉินนี้ไว้ได้เลย หากในอนาคตมีโค้ด PHP ขัดแย้งกับการอัปเดตปลั๊กอินอื่น การเปิดลิงก์นี้หรือเติม ?gawao_safe_mode=1 ที่หน้า wp-login.php จะข้ามการรันโค้ด PHP ทั้งหมดทันที ทำให้เข้าหลังบ้านได้ 100% ไม่มีวันล็อกตัวเองออกนอกเว็บ',
			),
			'recovery_admin_url_lbl'   => array(
				'en' => 'Admin Safe-Mode Recovery URL',
				'th' => 'ลิงก์เข้าหลังบ้านแบบ Safe-Mode',
			),
			'recovery_wpconfig_lbl'    => array(
				'en' => 'wp-config.php Constant (Optional server-level override)',
				'th' => 'ค่าคงที่สำหรับใส่ใน wp-config.php (กรณีต้องการปิดผ่านไฟล์เซิร์ฟเวอร์)',
			),

			// Tab 2: Header & Footer Scripts
			'hf_card_title'            => array(
				'en' => 'Global Header, Body & Footer Scripts',
				'th' => 'สคริปต์ระดับทั้งเว็บไซต์ (Header, Body & Footer)',
			),
			'hf_card_desc'             => array(
				'en' => 'Paste Google Analytics (GA4), Google Tag Manager, Search Console verification tags, AdSense, or chat widgets cleanly without editing theme files.',
				'th' => 'วางโค้ด Google Analytics (GA4), Google Tag Manager, แท็กยืนยัน Search Console, AdSense หรือวิดเจ็ตแชทได้โดยไม่ต้องแก้ไฟล์ธีม (อัปเดตธีมแล้วโค้ดไม่หาย)',
			),
			'hf_exclude_admins_title'  => array(
				'en' => 'Do not load tracking scripts for logged-in Administrators',
				'th' => 'ไม่ต้องโหลดสคริปต์เหล่านี้สำหรับผู้ดูแลระบบ (Administrator) ที่ล็อกอินอยู่',
			),
			'hf_exclude_admins_desc'   => array(
				'en' => 'Recommended: keeps your own admin pageviews out of Google Analytics / Meta Pixel metrics and speeds up frontend browsing while logged in.',
				'th' => 'แนะนำให้เปิด: ช่วยป้องกันยอดวิวของแอดมินเองไม่ให้ปะปนในสถิติ Google Analytics / AdSense และช่วยให้แอดมินเปิดดูหน้าเว็บเร็วขึ้น',
			),
			'hf_head_label'            => array(
				'en' => 'Scripts in <head> (wp_head)',
				'th' => 'โค้ดในส่วน <head> (wp_head — เช่น GA4, Search Console, AdSense, Meta Pixel)',
			),
			'hf_body_label'            => array(
				'en' => 'Scripts right after <body> open (wp_body_open)',
				'th' => 'โค้ดหลังเปิดแท็ก <body> ทันที (wp_body_open — เช่น Google Tag Manager <noscript>)',
			),
			'hf_footer_label'          => array(
				'en' => 'Scripts in Footer before </body> (wp_footer)',
				'th' => 'โค้ดส่วนท้ายเว็บก่อนปิด </body> (wp_footer — เช่น Live Chat, Deferred JS)',
			),
			'btn_save_hf'              => array(
				'en' => 'Save Header & Footer Scripts',
				'th' => 'บันทึกสคริปต์ Header & Footer',
			),

			// Tab 3: 10 Ready-Made Tweaks
			'tweaks_card_title'        => array(
				'en' => '1-Click Zero-Bloat WordPress Tweaks (10 Ready-Made Switches)',
				'th' => 'สวิตช์ปรับแต่งความเร็วและความปลอดภัย WordPress สำเร็จรูป (10 รายการ ไม่ต้องเขียนโค้ด)',
			),
			'tweaks_card_desc'         => array(
				'en' => 'Replace 5+ micro-plugins with native, zero-overhead WordPress core hooks. All switches are off by default so you stay in 100% control.',
				'th' => 'ทดแทนการลงปลั๊กอินย่อยๆ กว่า 5 ตัวด้วย Hook มาตรฐานของ WordPress ที่กินทรัพยากรเป็นศูนย์ ทุกสวิตช์เริ่มต้นที่ "ปิด" เพื่อให้คุณเลือกเปิดเฉพาะสิ่งที่ต้องการ',
			),
			'btn_preset_recommended'   => array(
				'en' => 'Select Recommended Safe Preset',
				'th' => 'เลือกชุดแนะนำที่ปลอดภัย (Recommended)',
			),
			'btn_save_tweaks'          => array(
				'en' => 'Save Zero-Bloat Tweaks',
				'th' => 'บันทึกสวิตช์ปรับแต่งทั้งหมด',
			),
			'tweak_cat_security'       => array(
				'en' => 'Security',
				'th' => 'ความปลอดภัย',
			),
			'tweak_cat_perf'           => array(
				'en' => 'Performance',
				'th' => 'ความเร็วเว็บ',
			),
			'tweak_cat_clean'          => array(
				'en' => 'Cleanup',
				'th' => 'ลดขยะระบบ',
			),
			'tweak_cat_media'          => array(
				'en' => 'Media',
				'th' => 'ไฟล์มีเดีย',
			),

			'tw_xmlrpc_title'          => array(
				'en' => 'Disable XML-RPC & Pingback Headers',
				'th' => 'ปิด XML-RPC และลบ Pingback Headers',
			),
			'tw_xmlrpc_desc'           => array(
				'en' => 'Blocks brute-force amplification attacks via xmlrpc.php and removes X-Pingback / RSD header bloat.',
				'th' => 'บล็อกช่องทางยิงรหัสผ่านแบบ Brute-Force ผ่านไฟล์ xmlrpc.php และลบ X-Pingback / RSD ออกจาก HTTP Header',
			),
			'tw_emojis_title'          => array(
				'en' => 'Disable WordPress Emoji JS & CSS',
				'th' => 'ปิดการโหลดสคริปต์ wp-emoji-release.min.js',
			),
			'tw_emojis_desc'           => array(
				'en' => 'Removes legacy wp-emoji-release.min.js and inline emoji styles; modern OSes render native emojis automatically.',
				'th' => 'ตัดไฟล์ JS/CSS อีโมจิรุ่นเก่าของ WordPress ออกเพื่อลด HTTP Request (อุปกรณ์ยุคใหม่แสดงผลอีโมจิได้เองอยู่แล้ว)',
			),
			'tw_wpver_title'           => array(
				'en' => 'Remove WP Version Meta Generator Tag',
				'th' => 'ซ่อนเลขเวอร์ชัน WordPress (<meta name="generator">)',
			),
			'tw_wpver_desc'            => array(
				'en' => 'Strips exact WordPress version numbers from HTML head and RSS feeds to reduce automated version fingerprinting.',
				'th' => 'ลบแท็กเปิดเผยเลขเวอร์ชัน WordPress ออกจาก HTML <head> และ RSS Feed เพื่อลดการสแกนหาช่องโหว่อัตโนมัติ',
			),
			'tw_selfping_title'        => array(
				'en' => 'Disable Self-Pingbacks',
				'th' => 'ปิดการส่ง Pingback หาบทความในเว็บตัวเอง',
			),
			'tw_selfping_desc'         => array(
				'en' => 'Stops WordPress from spamming your own comment moderation queue whenever you link internally between articles.',
				'th' => 'หยุดไม่ให้ WordPress สร้างคอมเมนต์แจ้งเตือนรกคิวทุกครั้งที่คุณวางลิงก์เชื่อมโยงบทความภายในเว็บไซต์ตัวเอง',
			),
			'tw_dashicons_title'       => array(
				'en' => 'Disable Dashicons CSS for Logged-Out Visitors',
				'th' => 'ปิดการโหลดไฟล์ฟอนต์ Dashicons สำหรับผู้ชมทั่วไป',
			),
			'tw_dashicons_desc'        => array(
				'en' => 'Saves ~36 KB of render-blocking CSS on the frontend for guests while keeping the Admin Bar intact for logged-in users.',
				'th' => 'ประหยัดไฟล์ CSS บล็อกการเรนเดอร์ ~36 KB สำหรับผู้เข้าชมที่ไม่ได้ล็อกอิน (แอดมินที่ล็อกอินยังเห็นไอคอนตามปกติ)',
			),
			'tw_revisions_title'       => array(
				'en' => 'Limit Post Revisions to 5',
				'th' => 'จำกัดประวัติการแก้ไขบทความ (Post Revisions) ไว้ที่ 5 เวอร์ชัน',
			),
			'tw_revisions_desc'        => array(
				'en' => 'Prevents wp_posts database table bloat while keeping your 5 most recent revision undo points safe.',
				'th' => 'ป้องกันตารางฐานข้อมูล wp_posts บวมจากการเซฟซ้ำหลายสิบครั้ง โดยยังเก็บประวัติย้อนหลังล่าสุดไว้ให้ 5 ครั้งเสมอ',
			),
			'tw_rss_title'             => array(
				'en' => 'Disable RSS / Atom Feeds (Brochure Sites)',
				'th' => 'ปิดระบบ RSS / Atom Feeds (เหมาะกับเว็บองค์กร/หน้าเดียว)',
			),
			'tw_rss_desc'              => array(
				'en' => 'Redirects /feed/ endpoints cleanly to the homepage and removes feed <link> tags. Keep OFF for news/blog sites.',
				'th' => 'เปลี่ยนเส้นทาง /feed/ กลับสู่หน้าแรกเพื่อกันบอทดูดบทความ (สำหรับเว็บบล็อก/สำนักข่าวแนะนำให้ "ปิด" สวิตช์นี้ไว้)',
			),
			'tw_restusers_title'       => array(
				'en' => 'Block REST API /wp/v2/users Guest Enumeration',
				'th' => 'บล็อกคนภายนอกไม่ให้ดึงรายชื่อแอดมินผ่าน /wp/v2/users',
			),
			'tw_restusers_desc'        => array(
				'en' => 'Hides user login slugs from unauthenticated bots on /wp-json/wp/v2/users while keeping Gutenberg author dropdowns working.',
				'th' => 'ซ่อนรายชื่อบัญชีผู้ใช้ไม่ให้บอทภายนอกส่องผ่าน REST API โดยไม่กระทบระบบเลือกผู้เขียนในหน้าแก้ไขบทความ Gutenberg',
			),
			'tw_svgwebp_title'         => array(
				'en' => 'Enable Safe WebP & Sanitized SVG Uploads (Admins)',
				'th' => 'เปิดอัปโหลดไฟล์ WebP และ SVG แบบกรองโค้ดอันตราย (เฉพาะแอดมิน)',
			),
			'tw_svgwebp_desc'          => array(
				'en' => 'Allows Administrators to upload SVG & WebP logos while stripping XML external entities, <script>, <foreignObject>, and on* XSS attributes.',
				'th' => 'อนุญาตเฉพาะแอดมินให้อัปโหลดไฟล์โลโก้ SVG และ WebP พร้อมระบบล้างแท็ก <script>, <foreignObject> และ Event XSS อัตโนมัติ',
			),
			'tw_blockcss_title'        => array(
				'en' => 'Dequeue Gutenberg Block CSS on Non-Block Singular Pages',
				'th' => 'ตัดไฟล์ CSS ของ Gutenberg ออกในหน้าที่ไม่ได้ใช้ Block',
			),
			'tw_blockcss_desc'         => array(
				'en' => 'Skips loading wp-block-library.min.css on classic/custom-template pages that contain zero Gutenberg blocks (auto-skipped on FSE block themes).',
				'th' => 'ไม่โหลดไฟล์ wp-block-library CSS ในหน้าเนื้อหาที่ไม่ได้ใช้บล็อก Gutenberg (ระบบข้ามให้อัตโนมัติหากใช้ FSE Block Theme)',
			),

			// Tab 4: Migration & Import/Export
			'mig_card_title'           => array(
				'en' => '1-Click Migration from Code Snippets & WPCode',
				'th' => 'ย้ายข้อมูลจากปลั๊กอิน Code Snippets และ WPCode ในคลิกเดียว',
			),
			'mig_card_desc'            => array(
				'en' => 'Automatically detects existing snippet tables and header/footer options on this site and imports them without duplicates.',
				'th' => 'ตรวจหาตารางข้อมูลของปลั๊กอินยอดนิยมเดิมในเว็บนี้อัตโนมัติ และนำเข้าทั้งหมดโดยไม่สร้างรายการซ้ำ',
			),
			'mig_cs_title'             => array(
				'en' => 'Code Snippets Plugin (wp_snippets table)',
				'th' => 'ปลั๊กอิน Code Snippets (ตาราง wp_snippets)',
			),
			'mig_wpcode_title'         => array(
				'en' => 'WPCode / Insert Headers and Footers',
				'th' => 'ปลั๊กอิน WPCode / Insert Headers and Footers',
			),
			'mig_not_detected'         => array(
				'en' => 'Not detected on this site',
				'th' => 'ไม่พบข้อมูลของปลั๊กอินนี้ในระบบ',
			),
			'mig_detected_fmt'         => array(
				'en' => '%d items detected in database',
				'th' => 'ตรวจพบข้อมูล %d รายการในฐานข้อมูล',
			),
			'btn_migrate_now'          => array(
				'en' => 'Import in 1 Click',
				'th' => 'นำเข้าข้อมูลใน 1 คลิก',
			),
			'mig_active_plugin_note'   => array(
				'en' => 'Note: Imported PHP snippets are kept Inactive when the legacy plugin is still active so functions are never declared twice. Deactivate the old plugin first, then toggle your snippets ON.',
				'th' => 'หมายเหตุ: โค้ด PHP ที่นำเข้าจะถูกตั้งเป็น "ปิดชั่วคราว" หากปลั๊กอินเดิมยังเปิดใช้งานอยู่ เพื่อป้องกันชื่อฟังก์ชันซ้ำกัน แนะนำให้ปิดปลั๊กอินเดิมก่อนแล้วค่อยกดเปิดสวิตช์ใช้งาน',
			),

			'json_card_title'          => array(
				'en' => 'JSON Backup Export & Site-to-Site Import',
				'th' => 'สำรองข้อมูลไฟล์ JSON และย้ายข้ามเว็บไซต์',
			),
			'json_export_title'        => array(
				'en' => 'Export Snippets & Settings to JSON',
				'th' => 'ส่งออกข้อมูล Snippets และการตั้งค่าเป็นไฟล์ .json',
			),
			'json_export_desc'         => array(
				'en' => 'Downloads a clean portable JSON file containing your snippets, Global Header/Footer scripts, and 1-Click Tweak switches.',
				'th' => 'ดาวน์โหลดไฟล์สำรองข้อมูล .json รวมโค้ด Snippets ทั้งหมด, สคริปต์ Header/Footer และการตั้งค่าสวิตช์ปรับแต่ง',
			),
			'btn_export_json'          => array(
				'en' => 'Download JSON Backup',
				'th' => 'ดาวน์โหลดไฟล์สำรอง JSON',
			),
			'json_import_title'        => array(
				'en' => 'Import Snippets from JSON File',
				'th' => 'นำเข้าข้อมูลจากไฟล์สำรอง .json',
			),
			'json_import_desc'         => array(
				'en' => 'Select a Gawao Code Snippets (.json) export file. Existing snippets with the same title & type are skipped automatically.',
				'th' => 'เลือกไฟล์ .json ของ Gawao Code Snippets ระบบจะข้ามรายการที่ชื่อและประเภทซ้ำให้อัตโนมัติ พร้อมตรวจไวยากรณ์ PHP ก่อนนำเข้า',
			),
			'btn_import_json'          => array(
				'en' => 'Upload & Import JSON',
				'th' => 'อัปโหลดและนำเข้าไฟล์ JSON',
			),
			'uninstall_card_title'     => array(
				'en' => 'Clean Uninstall Preference',
				'th' => 'ตัวเลือกการล้างข้อมูลเมื่อถอนการติดตั้งปลั๊กอิน',
			),
			'uninstall_toggle_title'   => array(
				'en' => 'Delete all snippets & settings from database if plugin is deleted',
				'th' => 'ลบตารางโค้ด Snippets และการตั้งค่าทั้งหมดออกจากฐานข้อมูลเมื่อกดลบปลั๊กอิน',
			),
			'uninstall_toggle_desc'    => array(
				'en' => 'Keep OFF (default) so reinstalling or updating manually never deletes your custom snippets.',
				'th' => 'ค่าเริ่มต้นคือ "ปิด" เพื่อป้องกันโค้ดหายหากเผลอลบปลั๊กอินแล้วลงใหม่ (เปิดเฉพาะเมื่อต้องการล้างข้อมูลถาวร)',
			),
			'btn_save_uninstall'       => array(
				'en' => 'Save Preference',
				'th' => 'บันทึกตัวเลือก',
			),

			// Generic JS
			'confirm_delete'           => array(
				'en' => 'Delete this snippet permanently? This action cannot be undone.',
				'th' => 'ต้องการลบ Snippet นี้ถาวรหรือไม่? เมื่อลบแล้วไม่สามารถกู้คืนได้',
			),
			'copy'                     => array(
				'en' => 'Copy',
				'th' => 'คัดลอก',
			),
			'copied'                   => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
			),
			'saving'                   => array(
				'en' => 'Saving...',
				'th' => 'กำลังบันทึก...',
			),
			'saved_ok'                 => array(
				'en' => 'Saved',
				'th' => 'บันทึกแล้ว',
			),
			'toggle_failed'            => array(
				'en' => 'Could not update snippet status. Please check syntax or permissions.',
				'th' => 'ไม่สามารถเปลี่ยนสถานะ Snippet ได้ กรุณาตรวจสอบไวยากรณ์โค้ดหรือสิทธิ์ผู้ใช้งาน',
			),
			'migrating'                => array(
				'en' => 'Importing...',
				'th' => 'กำลังนำเข้า...',
			),
			'migrate_done'             => array(
				'en' => 'Import complete! Reloading...',
				'th' => 'นำเข้าสำเร็จ! กำลังโหลดข้อมูลใหม่...',
			),
		);

		return $dict;
	}
}
