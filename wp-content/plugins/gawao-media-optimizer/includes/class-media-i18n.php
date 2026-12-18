<?php
/**
 * Gawao Local WebP & Media Cleaner — Bilingual EN / TH Admin UI Helper
 *
 * Automatically resolves user locale via `get_user_locale()` (`th*` -> Thai, else English)
 * with zero external .mo compilation dependency while remaining WordPress.org friendly.
 *
 * @package Gawao_Media_Optimizer
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Media_I18n {

	/**
	 * Cached dictionary array.
	 *
	 * @var array<string,array<string,string>>|null
	 */
	private static $dictionary = null;

	/**
	 * Detect active admin language ('th' if locale starts with 'th', otherwise 'en').
	 *
	 * @return string
	 */
	public static function get_lang() {
		$locale = '';
		if ( function_exists( 'get_user_locale' ) ) {
			$locale = (string) get_user_locale();
		} elseif ( function_exists( 'get_locale' ) ) {
			$locale = (string) get_locale();
		}

		$locale = strtolower( trim( $locale ) );
		if ( 0 === strpos( $locale, 'th' ) ) {
			return 'th';
		}

		return 'en';
	}

	/**
	 * Translate a UI key into the active language (falling back to English).
	 *
	 * @param string      $key  Dictionary key.
	 * @param string|null $lang Optional explicit 'en' or 'th'.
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
	 * Return localized strings needed by `media-admin.js`.
	 *
	 * @param string|null $lang Optional explicit language code.
	 * @return array<string,string>
	 */
	public static function get_js_strings( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang();
		}

		$keys = array(
			'converting',
			'convert_btn',
			'bulk_starting',
			'bulk_running',
			'bulk_stopped',
			'bulk_complete',
			'bulk_none_left',
			'scan_starting',
			'scan_running',
			'scan_stopped',
			'scan_complete',
			'scan_empty',
			'select_items_first',
			'confirm_quarantine_selected',
			'confirm_delete_permanent',
			'confirm_empty_quarantine',
			'quarantining',
			'restoring',
			'deleting',
			'importing',
			'import_done',
			'err_network',
			'saved_label',
			'files_label',
			'quarantine_btn',
			'restore_btn',
			'delete_perm_btn',
			'parent_label',
			'unattached_label',
			'quarantine_empty',
		);

		$out = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::t( $k, $lang );
		}
		return $out;
	}

	/**
	 * Full bilingual dictionary (EN / TH).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_dictionary() {
		if ( null !== self::$dictionary ) {
			return self::$dictionary;
		}

		self::$dictionary = array(
			'settings_link'               => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
			),
			'plugin_title'                => array(
				'en' => 'Gawao Local WebP & Media Cleaner',
				'th' => 'Gawao Local WebP & Media Cleaner',
			),
			'plugin_subtitle'             => array(
				'en' => '100% Local Auto-WebP/AVIF Converter, EXIF Privacy Stripper & Smart Unused Media Quarantine — Zero Cloud APIs, 0 KB Frontend Bloat.',
				'th' => 'แปลงรูปเป็น WebP/AVIF อัตโนมัติในเซิร์ฟเวอร์ ลบข้อมูลพิกัด EXIF/GPS และสแกนไฟล์มีเดียที่ไม่ได้ใช้พร้อมถังพักกู้คืนในคลิกเดียว — ไม่พึ่ง Cloud API และไม่เพิ่มภาระหน้าเว็บ (0 KB)',
			),
			'btn_media_library'           => array(
				'en' => 'Media Library',
				'th' => 'คลังสื่อ (Media)',
			),
			'btn_suite_hub'               => array(
				'en' => 'Gawao Suite',
				'th' => 'Gawao Suite',
			),
			'notice_saved'                => array(
				'en' => 'Media Optimizer settings saved successfully.',
				'th' => 'บันทึกการตั้งค่า Media Optimizer เรียบร้อยแล้ว',
			),

			// KPI Strip.
			'kpi_engine'                  => array(
				'en' => 'Server Image Engine',
				'th' => 'เอนจินประมวลผลรูปภาพ',
			),
			'kpi_saved'                   => array(
				'en' => 'Total Space Saved',
				'th' => 'พื้นที่จัดเก็บที่ประหยัดได้',
			),
			'kpi_saved_sub'               => array(
				'en' => 'Across %d optimized media files',
				'th' => 'จากไฟล์รูปที่แปลงแล้ว %d รายการ',
			),
			'kpi_unoptimized'             => array(
				'en' => 'Unoptimized JPEGs / PNGs',
				'th' => 'ไฟล์ JPEG / PNG ที่ยังไม่ได้แปลง',
			),
			'kpi_unoptimized_sub'         => array(
				'en' => 'Ready for 1-click WebP conversion',
				'th' => 'พร้อมแปลงเป็น WebP แบบกลุ่ม',
			),
			'kpi_quarantined'             => array(
				'en' => 'Quarantined Files',
				'th' => 'ไฟล์ในถังพัก (Quarantine)',
			),
			'kpi_quarantined_sub'         => array(
				'en' => 'Safe vault · 1-Click Restore anytime',
				'th' => 'กู้คืนกลับตำแหน่งเดิมได้ในคลิกเดียว',
			),
			'engine_none'                 => array(
				'en' => 'No WebP Engine Detected',
				'th' => 'ไม่พบส่วนเสริม GD/Imagick WebP',
			),

			// Tabs.
			'tab_optimizer'               => array(
				'en' => 'WebP & Upload Optimizer',
				'th' => 'แปลง WebP & ปรับแต่งอัปโหลด',
			),
			'tab_cleaner'                 => array(
				'en' => 'Unused Media Cleaner & Quarantine',
				'th' => 'สแกนมีเดียไม่ได้ใช้ & ถังพัก',
			),
			'tab_system'                  => array(
				'en' => 'System Capabilities & Migration',
				'th' => 'ความสามารถเซิร์ฟเวอร์ & ย้ายข้อมูล',
			),

			// Tab 1: Settings.
			'card_upload_title'           => array(
				'en' => 'Automatic Local WebP / AVIF Upload Engine',
				'th' => 'ระบบแปลงไฟล์ WebP / AVIF อัตโนมัติเมื่ออัปโหลด',
			),
			'card_upload_desc'            => array(
				'en' => 'Converts newly uploaded JPEGs and PNGs directly on your server using PHP GD or Imagick before WordPress generates thumbnails — so every sub-size is native WebP automatically.',
				'th' => 'แปลงไฟล์ JPEG และ PNG ที่อัปโหลดใหม่บนเซิร์ฟเวอร์ของคุณทันทีด้วย PHP GD หรือ Imagick ก่อนสร้างขนาดย่อ ทำให้รูปทุกขนาดเป็น WebP โดยอัตโนมัติ',
			),
			'lbl_auto_convert'            => array(
				'en' => 'Auto-Convert New Uploads',
				'th' => 'แปลงรูปอัปโหลดใหม่อัตโนมัติ',
			),
			'desc_auto_convert'           => array(
				'en' => 'Automatically convert newly uploaded JPEG and PNG images (preserving 8-bit PNG alpha transparency; animated PNGs are safely skipped).',
				'th' => 'แปลงรูป JPEG และ PNG ที่อัปโหลดใหม่เป็น WebP/AVIF ทันที (รองรับพื้นหลังโปร่งใส PNG และข้ามไฟล์ PNG เคลื่อนไหวอย่างปลอดภัย)',
			),
			'lbl_target_format'           => array(
				'en' => 'Output Image Format',
				'th' => 'รูปแบบไฟล์ปลายทาง',
			),
			'opt_format_webp'             => array(
				'en' => 'WebP — Recommended (Fastest encoding & 99% browser compatibility)',
				'th' => 'WebP — แนะนำ (ประมวลผลไว รองรับทุกเบราว์เซอร์กว่า 99%)',
			),
			'opt_format_avif'             => array(
				'en' => 'AVIF — Next-Gen Compression (Auto-falls back to WebP if unsupported)',
				'th' => 'AVIF — บีบอัดสูงสุดยุคใหม่ (สลับใช้ WebP อัตโนมัติหากเซิร์ฟเวอร์ไม่รองรับ)',
			),
			'avif_unavailable_hint'       => array(
				'en' => 'Note: Your current PHP build does not advertise AVIF encoding; WebP will be used.',
				'th' => 'หมายเหตุ: PHP ของเซิร์ฟเวอร์นี้ยังไม่เปิดใช้งานตัวเข้ารหัส AVIF ระบบจะใช้ WebP แทนอัตโนมัติ',
			),
			'lbl_quality'                 => array(
				'en' => 'Compression Quality (60–95)',
				'th' => 'ระดับคุณภาพการบีบอัด (60–95)',
			),
			'desc_quality'                => array(
				'en' => 'Default 82 delivers crisp visual fidelity while cutting JPEG/PNG weight by 45%–75%.',
				'th' => 'ค่าแนะนำ 82 ให้ความคมชัดสูงเทียบเท่าต้นฉบับ แต่ลดขนาดไฟล์ลงได้ถึง 45%–75%',
			),
			'lbl_max_dim'                 => array(
				'en' => 'Max Dimension Downscale',
				'th' => 'ย่อขนาดรูปใหญ่เกินพิกัดอัตโนมัติ',
			),
			'desc_max_dim'                => array(
				'en' => 'Proportionally resize oversized camera uploads (e.g. 6000px DSLR photos) down to a sane maximum width/height without upscaling smaller images.',
				'th' => 'ย่อสัดส่วนภาพถ่ายขนาดใหญ่เกินจำเป็น (เช่น ภาพจากกล้อง 6000px) ลงตามด้านกว้าง/ยาวสูงสุดที่กำหนด โดยไม่ขยายภาพขนาดเล็ก',
			),
			'lbl_max_px'                  => array(
				'en' => 'Max px:',
				'th' => 'ขนาดสูงสุด (px):',
			),
			'lbl_strip_exif'              => array(
				'en' => 'Strip EXIF & GPS Metadata',
				'th' => 'ล้างข้อมูล EXIF และพิกัด GPS',
			),
			'desc_strip_exif'             => array(
				'en' => 'Auto-orients smartphone portrait photos first, then strips camera serials, timestamps, and GPS coordinates for privacy and smaller files.',
				'th' => 'หมุนแนวตั้งภาพถ่ายจากมือถือให้ถูกต้องก่อน แล้วลบข้อมูลรุ่นกล้อง เวลา และพิกัด GPS เพื่อความเป็นส่วนตัวและลดขนาดไฟล์',
			),
			'lbl_skip_larger'             => array(
				'en' => 'Smart Size Guard',
				'th' => 'ป้องกันไฟล์ใหญ่กว่าเดิม (Smart Guard)',
			),
			'desc_skip_larger'            => array(
				'en' => 'Keep the original file if a tiny already-compressed PNG/JPEG would become larger after conversion.',
				'th' => 'คงไฟล์ต้นฉบับไว้หากไฟล์ขนาดเล็กที่ถูกบีบอัดมาแล้วมีขนาดใหญ่ขึ้นหลังแปลง',
			),
			'lbl_update_urls'             => array(
				'en' => 'Update Post Content URLs (Bulk)',
				'th' => 'อัปเดต URL รูปในเนื้อหาโพสต์อัตโนมัติ',
			),
			'desc_update_urls'            => array(
				'en' => 'When converting existing library attachments, safely replace old .jpg/.png URLs inside post_content and post_excerpt with the new .webp/.avif URLs.',
				'th' => 'เมื่อแปลงรูปเก่าในคลังสื่อ ให้แทนที่ลิงก์ .jpg/.png เดิมในเนื้อหาบทความให้ชี้ไปยังไฟล์ .webp/.avif ใหม่อัตโนมัติ',
			),
			'lbl_delete_orig'             => array(
				'en' => 'Delete Original JPG/PNG on Bulk',
				'th' => 'ลบไฟล์ต้นฉบับ JPG/PNG หลังแปลงแบบกลุ่ม',
			),
			'desc_delete_orig'            => array(
				'en' => 'Delete original .jpg/.png files from disk after bulk conversion to maximize disk savings. Leave unchecked to keep original files on disk for external hotlinks.',
				'th' => 'ลบไฟล์ .jpg/.png เดิมออกจากดิสก์หลังแปลงเสร็จเพื่อประหยัดพื้นที่สูงสุด (หากไม่ติ๊ก ระบบจะเก็บไฟล์เดิมไว้เผื่อมีเว็บภายนอกลิงก์ตรงหาไฟล์เก่า)',
			),
			'btn_save_settings'           => array(
				'en' => 'Save Optimizer Settings',
				'th' => 'บันทึกการตั้งค่า',
			),

			// Tab 1: Bulk Converter.
			'card_bulk_title'             => array(
				'en' => 'Bulk Convert Existing Media Library',
				'th' => 'แปลงรูปเก่าในคลังสื่อทั้งหมด (Bulk WebP Converter)',
			),
			'card_bulk_desc'              => array(
				'en' => 'Processes existing JPEG & PNG attachments in safe AJAX batches, converts every intermediate thumbnail, updates WordPress metadata & post content URLs, and logs exact space saved.',
				'th' => 'ทยอยแปลงไฟล์ JPEG และ PNG เดิมในคลังสื่อทีละชุดอย่างปลอดภัย พร้อมแปลงรูปย่อทุกขนาด อัปเดตฐานข้อมูลและ URL ในบทความ และสรุปพื้นที่ที่ประหยัดได้แบบเรียลไทม์',
			),
			'btn_start_bulk'              => array(
				'en' => 'Start Bulk Conversion',
				'th' => 'เริ่มแปลงรูปทั้งหมดเป็น WebP',
			),
			'btn_stop'                    => array(
				'en' => 'Stop',
				'th' => 'หยุดพัก',
			),
			'bulk_stat_pending'           => array(
				'en' => 'Pending JPEGs/PNGs',
				'th' => 'รอการแปลง',
			),
			'bulk_stat_done'              => array(
				'en' => 'Converted This Run',
				'th' => 'แปลงสำเร็จรอบนี้',
			),
			'bulk_stat_saved'             => array(
				'en' => 'Saved This Run',
				'th' => 'ประหยัดได้รอบนี้',
			),
			'bulk_log_placeholder'        => array(
				'en' => 'Ready. Click "Start Bulk Conversion" to optimize existing JPEG & PNG attachments locally.',
				'th' => 'พร้อมทำงาน คลิกปุ่ม "เริ่มแปลงรูปทั้งหมดเป็น WebP" เพื่อเริ่มประมวลผลไฟล์ในคลังสื่อ',
			),

			// Tab 2: Unused Media Cleaner & Quarantine.
			'card_scanner_title'          => array(
				'en' => 'Smart Unused Media Scanner',
				'th' => 'สแกนหาไฟล์มีเดียที่ไม่ได้ใช้งาน (Smart Deep Scanner)',
			),
			'card_scanner_desc'           => array(
				'en' => 'Deep-checks Featured Images, WooCommerce galleries, Gutenberg blocks, Classic HTML, Elementor, ACF, Rank Math / Yoast social images, Term/User meta, Gawao Suite plugins, Site Icon, Custom Logo, and Theme Mods before flagging an attachment.',
				'th' => 'ตรวจสอบเชิงลึกครอบคลุม รูปหน้าปก, แกลเลอรี WooCommerce, บล็อกเนื้อหา, Elementor, ACF, รูปแชร์โซเชียล Rank Math / Yoast, ข้อมูลหมวดหมู่/ผู้ใช้, ปลั๊กอินในชุด Gawao Suite, Site Icon และโลโก้ธีม เพื่อป้องกันการลบไฟล์สำคัญผิดพลาด',
			),
			'btn_scan_unused'             => array(
				'en' => 'Scan Unused Media',
				'th' => 'เริ่มสแกนมีเดียที่ไม่ได้ใช้',
			),
			'btn_quarantine_selected'     => array(
				'en' => 'Move Selected to Quarantine',
				'th' => 'ย้ายรายการที่เลือกเข้าถังพัก',
			),
			'scan_ready_hint'             => array(
				'en' => 'Click "Scan Unused Media" to inspect your Media Library in safe background batches.',
				'th' => 'คลิก "เริ่มสแกนมีเดียที่ไม่ได้ใช้" เพื่อตรวจสอบคลังสื่ออย่างละเอียดทีละชุด',
			),
			'col_preview'                 => array(
				'en' => 'Preview',
				'th' => 'ตัวอย่าง',
			),
			'col_file'                    => array(
				'en' => 'Attachment & Filename',
				'th' => 'ชื่อไฟล์ & รหัสแนบ',
			),
			'col_dimensions'              => array(
				'en' => 'Type / Dimensions',
				'th' => 'ชนิด / ขนาดภาพ',
			),
			'col_size'                    => array(
				'en' => 'Disk Size',
				'th' => 'ขนาดไฟล์รวม',
			),
			'col_date'                    => array(
				'en' => 'Date',
				'th' => 'วันที่',
			),
			'col_actions'                 => array(
				'en' => 'Actions',
				'th' => 'จัดการ',
			),
			'card_quarantine_title'       => array(
				'en' => 'Safe Quarantine Vault (1-Click Restore)',
				'th' => 'ถังพักไฟล์ปลอดภัย (Quarantine Vault — กู้คืนในคลิกเดียว)',
			),
			'card_quarantine_desc'        => array(
				'en' => 'Quarantined files are moved out of public uploads into a locked directory (/uploads/gawao-media-quarantine/) while preserving their attachment ID & path manifest. Verify your site looks great, then empty quarantine whenever ready — or restore any item in 1 click!',
				'th' => 'ไฟล์ที่ถูกพักจะถูกย้ายออกจากโฟลเดอร์สาธารณะไปยังโฟลเดอร์นิรภัย (/uploads/gawao-media-quarantine/) พร้อมเก็บแผนผังตำแหน่งเดิมไว้ครบถ้วน คุณสามารถตรวจสอบหน้าเว็บให้มั่นใจก่อนลบถาวร หรือกดกู้คืนกลับที่เดิมได้ทันทีใน 1 คลิก',
			),
			'btn_restore_selected'        => array(
				'en' => 'Restore Selected',
				'th' => 'กู้คืนที่เลือก',
			),
			'btn_delete_selected'         => array(
				'en' => 'Delete Selected Permanently',
				'th' => 'ลบถาวรที่เลือก',
			),
			'btn_empty_quarantine'        => array(
				'en' => 'Empty Quarantine',
				'th' => 'ล้างถังพักทั้งหมด',
			),
			'quarantine_empty'            => array(
				'en' => 'Quarantine vault is clean — 0 files waiting.',
				'th' => 'ถังพักว่างเปล่า — ไม่มีไฟล์ที่รอการตรวจสอบ',
			),

			// Tab 3: System Capabilities & Migration.
			'card_sys_title'              => array(
				'en' => 'Server Image Capabilities & Privacy Verification',
				'th' => 'ตรวจสอบความพร้อมเซิร์ฟเวอร์ & ระบบปกป้องความเป็นส่วนตัว',
			),
			'card_sys_desc'               => array(
				'en' => 'Live diagnostics of your local PHP GD & Imagick image encoders, EXIF orientation/stripping support, and Quarantine directory security.',
				'th' => 'รายงานสถานะจริงของตัวแปลงภาพ PHP GD และ Imagick บนเซิร์ฟเวอร์ ระบบล้างข้อมูล EXIF/GPS และความปลอดภัยของโฟลเดอร์ถังพักไฟล์',
			),
			'sys_col_check'               => array(
				'en' => 'Capability / Component',
				'th' => 'รายการตรวจสอบ',
			),
			'sys_col_status'              => array(
				'en' => 'Status',
				'th' => 'สถานะ',
			),
			'sys_col_details'             => array(
				'en' => 'Technical Details',
				'th' => 'รายละเอียดทางเทคนิค',
			),
			'status_ready'                => array(
				'en' => 'Active / Supported',
				'th' => 'พร้อมใช้งาน',
			),
			'status_optional'             => array(
				'en' => 'Not Available (Optional)',
				'th' => 'ไม่รองรับ (ทางเลือกเสริม)',
			),
			'status_warn'                 => array(
				'en' => 'Action Needed',
				'th' => 'ควรตรวจสอบ',
			),
			'sys_active_engine'           => array(
				'en' => 'Active Conversion Engine',
				'th' => 'เอนจินหลักที่เลือกใช้งาน',
			),
			'sys_gd_webp'                 => array(
				'en' => 'PHP GD WebP Encoder (imagewebp)',
				'th' => 'ตัวเข้ารหัส PHP GD WebP (imagewebp)',
			),
			'sys_gd_avif'                 => array(
				'en' => 'PHP GD AVIF Encoder (imageavif)',
				'th' => 'ตัวเข้ารหัส PHP GD AVIF (imageavif)',
			),
			'sys_imagick_webp'            => array(
				'en' => 'ImageMagick (Imagick) WebP Format',
				'th' => 'โมดูล ImageMagick (Imagick) WebP',
			),
			'sys_imagick_avif'            => array(
				'en' => 'ImageMagick (Imagick) AVIF Format',
				'th' => 'โมดูล ImageMagick (Imagick) AVIF',
			),
			'sys_exif_strip'              => array(
				'en' => 'EXIF / GPS Metadata Stripping & Auto-Orient',
				'th' => 'ระบบล้างพิกัด EXIF / GPS และหมุนภาพอัตโนมัติ',
			),
			'sys_quarantine_dir'          => array(
				'en' => 'Quarantine Vault Security (.htaccess + index.php)',
				'th' => 'ความปลอดภัยโฟลเดอร์ถังพัก (.htaccess + index.php)',
			),
			'sys_php_limits'              => array(
				'en' => 'PHP Runtime & Upload Limits',
				'th' => 'ขีดจำกัดหน่วยความจำและการอัปโหลด PHP',
			),

			// Tab 3: Migration.
			'card_mig_title'              => array(
				'en' => '1-Click Settings Migration',
				'th' => 'นำเข้าการตั้งค่าจากปลั๊กอินเดิมใน 1 คลิก',
			),
			'card_mig_desc'               => array(
				'en' => 'Switching from Converter for Media or EWWW Image Optimizer? Import your existing quality, max-dimension, and metadata settings with a single click.',
				'th' => 'ย้ายมาจาก Converter for Media หรือ EWWW Image Optimizer ใช่ไหม? นำเข้าค่าระดับคุณภาพ ขนาดภาพสูงสุด และการลบข้อมูล EXIF เดิมได้ทันทีในคลิกเดียว',
			),
			'mig_detected'                => array(
				'en' => 'Settings Detected in Database',
				'th' => 'ตรวจพบการตั้งค่าเดิมในฐานข้อมูล',
			),
			'mig_not_detected'            => array(
				'en' => 'No Legacy Options Found',
				'th' => 'ไม่พบข้อมูลการตั้งค่าเดิม',
			),
			'btn_import_settings'         => array(
				'en' => '1-Click Import Settings',
				'th' => 'นำเข้าการตั้งค่าใน 1 คลิก',
			),

			// Media Library Column.
			'media_col_header'            => array(
				'en' => 'WebP / Saved',
				'th' => 'WebP / ประหยัด',
			),
			'badge_quarantined'           => array(
				'en' => 'Quarantined',
				'th' => 'อยู่ในถังพัก',
			),
			'badge_optimized'             => array(
				'en' => 'Optimized',
				'th' => 'ปรับแต่งแล้ว',
			),
			'saved_short'                 => array(
				'en' => 'saved',
				'th' => 'ประหยัดได้',
			),

			// JS Strings.
			'converting'                  => array(
				'en' => 'Converting…',
				'th' => 'กำลังแปลง…',
			),
			'convert_btn'                 => array(
				'en' => 'Convert to WebP',
				'th' => 'แปลงเป็น WebP',
			),
			'bulk_starting'               => array(
				'en' => 'Initializing bulk conversion queue…',
				'th' => 'กำลังเตรียมคิวแปลงรูปภาพ…',
			),
			'bulk_running'                => array(
				'en' => 'Converting attachments…',
				'th' => 'กำลังแปลงไฟล์รูปภาพ…',
			),
			'bulk_stopped'                => array(
				'en' => 'Bulk conversion paused by user.',
				'th' => 'หยุดพักการแปลงรูปชั่วคราวแล้ว',
			),
			'bulk_complete'               => array(
				'en' => 'Bulk conversion complete!',
				'th' => 'แปลงรูปภาพทั้งหมดเสร็จสมบูรณ์!',
			),
			'bulk_none_left'              => array(
				'en' => 'All JPEG & PNG attachments are already optimized!',
				'th' => 'ไฟล์ JPEG และ PNG ทั้งหมดได้รับการปรับแต่งเรียบร้อยแล้ว!',
			),
			'scan_starting'               => array(
				'en' => 'Starting deep reference scan across posts, meta & theme options…',
				'th' => 'กำลังเริ่มสแกนตรวจสอบการอ้างอิงในโพสต์ เมตา และการตั้งค่าธีม…',
			),
			'scan_running'                => array(
				'en' => 'Scanned %1$d of %2$d attachments (%3$d unused found)…',
				'th' => 'สแกนแล้ว %1$d จาก %2$d รายการ (พบไม่ได้ใช้ %3$d รายการ)…',
			),
			'scan_stopped'                => array(
				'en' => 'Scan paused.',
				'th' => 'หยุดการสแกนชั่วคราว',
			),
			'scan_complete'               => array(
				'en' => 'Scan complete — inspected %1$d attachments, found %2$d unused.',
				'th' => 'สแกนเสร็จสิ้น — ตรวจสอบ %1$d รายการ พบไฟล์ที่ไม่ได้ใช้ %2$d รายการ',
			),
			'scan_empty'                  => array(
				'en' => 'Great news! No unused media attachments were found.',
				'th' => 'ยอดเยี่ยม! ไม่พบไฟล์มีเดียที่ไม่ได้ใช้งานเลย',
			),
			'select_items_first'          => array(
				'en' => 'Please select at least one item first.',
				'th' => 'กรุณาเลือกรายการอย่างน้อย 1 ไฟล์ก่อน',
			),
			'confirm_quarantine_selected' => array(
				'en' => 'Move the selected attachments to the safe Quarantine vault? You can restore them in 1 click anytime.',
				'th' => 'ต้องการย้ายไฟล์ที่เลือกไปยังถังพักปลอดภัย (Quarantine) หรือไม่? คุณสามารถกดกู้คืนกลับที่เดิมได้ใน 1 คลิกทุกเมื่อ',
			),
			'confirm_delete_permanent'    => array(
				'en' => 'Permanently delete from disk and WordPress database? This action cannot be undone.',
				'th' => 'ยืนยันการลบไฟล์ออกจากดิสก์และฐานข้อมูลอย่างถาวรหรือไม่? การกระทำนี้ไม่สามารถเรียกคืนได้',
			),
			'confirm_empty_quarantine'    => array(
				'en' => 'Permanently delete ALL files currently in Quarantine? Make sure you have verified your site first.',
				'th' => 'ยืนยันการล้างถังพักและลบไฟล์ทั้งหมดอย่างถาวรหรือไม่? โปรดตรวจสอบความเรียบร้อยของหน้าเว็บก่อนดำเนินการ',
			),
			'quarantining'                => array(
				'en' => 'Moving…',
				'th' => 'กำลังย้าย…',
			),
			'restoring'                   => array(
				'en' => 'Restoring…',
				'th' => 'กำลังกู้คืน…',
			),
			'deleting'                    => array(
				'en' => 'Deleting…',
				'th' => 'กำลังลบ…',
			),
			'importing'                   => array(
				'en' => 'Importing…',
				'th' => 'กำลังนำเข้า…',
			),
			'import_done'                 => array(
				'en' => 'Imported!',
				'th' => 'นำเข้าแล้ว!',
			),
			'err_network'                 => array(
				'en' => 'Request failed. Please refresh and try again.',
				'th' => 'การเชื่อมต่อขัดข้อง กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง',
			),
			'saved_label'                 => array(
				'en' => 'saved',
				'th' => 'ประหยัด',
			),
			'files_label'                 => array(
				'en' => 'files',
				'th' => 'ไฟล์',
			),
			'quarantine_btn'              => array(
				'en' => 'Quarantine',
				'th' => 'ย้ายเข้าถังพัก',
			),
			'restore_btn'                 => array(
				'en' => '1-Click Restore',
				'th' => 'กู้คืนทันที',
			),
			'delete_perm_btn'             => array(
				'en' => 'Delete Permanently',
				'th' => 'ลบถาวร',
			),
			'parent_label'                => array(
				'en' => 'Uploaded to:',
				'th' => 'อัปโหลดใน:',
			),
			'unattached_label'            => array(
				'en' => 'Unattached',
				'th' => 'ไม่ได้ผูกโพสต์',
			),
		);

		return self::$dictionary;
	}
}
