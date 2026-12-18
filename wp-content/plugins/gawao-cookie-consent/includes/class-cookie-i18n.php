<?php
/**
 * 9-Language Legal & Frontend Localization + Bilingual TH/EN Admin Dictionary
 * for Gawao Cookie Consent (GDPR, PDPA & Consent Mode v2).
 *
 * Supported Frontend Languages:
 *   th (ไทย), en (English), vi (Tiếng Việt), de (Deutsch), fr (Français),
 *   zh (繁體中文), es (Español), ja (日本語), ko (한국어)
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_I18n {

	/**
	 * Supported 9 languages list.
	 *
	 * @return array<string,string>
	 */
	public static function get_supported_languages() {
		return array(
			'th' => 'ไทย (TH)',
			'en' => 'English (EN)',
			'vi' => 'Tiếng Việt (VI)',
			'de' => 'Deutsch (DE)',
			'fr' => 'Français (FR)',
			'zh' => '繁體中文 (ZH)',
			'es' => 'Español (ES)',
			'ja' => '日本語 (JA)',
			'ko' => '한국어 (KO)',
		);
	}

	/**
	 * Detect active 2-letter frontend language (`th`, `en`, `vi`, `de`, `fr`, `zh`, `es`, `ja`, `ko`).
	 *
	 * @return string
	 */
	public static function detect_frontend_lang() {
		$raw = '';
		if ( function_exists( 'pll_current_language' ) ) {
			$pll = pll_current_language( 'slug' );
			if ( is_string( $pll ) && '' !== $pll ) {
				$raw = $pll;
			}
		}
		if ( '' === $raw && defined( 'ICL_LANGUAGE_CODE' ) && is_string( ICL_LANGUAGE_CODE ) ) {
			$raw = ICL_LANGUAGE_CODE;
		}
		if ( '' === $raw ) {
			$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
			$raw    = substr( strtolower( (string) $locale ), 0, 2 );
		}
		$code = strtolower( substr( trim( $raw ), 0, 2 ) );
		if ( 'vn' === $code ) {
			$code = 'vi';
		}
		$supported = self::get_supported_languages();
		return isset( $supported[ $code ] ) ? $code : 'en';
	}

	/**
	 * Detect current admin UI language (`th` or `en`).
	 *
	 * @return string
	 */
	public static function detect_admin_lang() {
		$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
		return ( 0 === strpos( strtolower( (string) $locale ), 'th' ) ) ? 'th' : 'en';
	}

	/**
	 * Quick bilingual admin UI string helper.
	 *
	 * @param string $key  Dictionary key.
	 * @param string $lang Optional forced lang.
	 * @return string
	 */
	public static function admin_t( $key, $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::detect_admin_lang();
		}
		$dict = array(
			'action_settings' => array(
				'th' => 'ตั้งค่า PDPA & Cookie',
				'en' => 'Settings',
			),
			'page_subtitle'   => array(
				'th' => 'จัดการแบนเนอร์คุกกี้ พ.ร.บ. PDPA ไทย + EU GDPR + CCPA/GPC, Google Consent Mode v2, บล็อกสคริปต์ก่อนได้รับอนุญาต, สแกนคุกกี้ในคลิกเดียว, บันทึกหลักฐานความยินยอม และระบบคำร้องเจ้าของข้อมูล (DSAR) แบบไม่ทำลาย Cloudflare Edge Cache',
				'en' => 'Self-hosted Thailand PDPA, EU/UK GDPR, CCPA/GPC & Google Consent Mode v2 suite — Prior-consent Script Blocker, 1-Click Cookie Scanner, Anonymized Proof-of-Consent Audit Log, and DSAR Portal with 0 PHP guest cookies (100% Cloudflare CF=HIT safe).',
			),
			'notice_saved'    => array(
				'th' => 'บันทึกการตั้งค่า Gawao Cookie Consent (GDPR & PDPA) เรียบร้อยแล้ว',
				'en' => 'Gawao Cookie Consent (GDPR & PDPA) settings saved successfully.',
			),
		);
		if ( isset( $dict[ $key ][ $lang ] ) ) {
			return $dict[ $key ][ $lang ];
		}
		return isset( $dict[ $key ]['en'] ) ? $dict[ $key ]['en'] : $key;
	}

	/**
	 * Full 9-language frontend copy bundle (merged with optional admin custom overrides).
	 *
	 * @param string $lang 2-letter language code.
	 * @return array<string,mixed>
	 */
	public static function get_frontend_strings( $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::detect_frontend_lang();
		}
		$all  = self::get_all_frontend_dictionaries();
		$base = isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];

		$settings = Gawao_Cookie_Consent::get_settings();
		if ( 'custom' === (string) $settings['lang_mode'] && ! empty( $settings['custom_copy'] ) && is_array( $settings['custom_copy'] ) ) {
			$overrides = isset( $settings['custom_copy'][ $lang ] ) && is_array( $settings['custom_copy'][ $lang ] )
				? $settings['custom_copy'][ $lang ]
				: ( isset( $settings['custom_copy']['default'] ) && is_array( $settings['custom_copy']['default'] ) ? $settings['custom_copy']['default'] : array() );
			foreach ( $overrides as $k => $v ) {
				if ( is_string( $v ) && '' !== trim( $v ) && isset( $base[ $k ] ) ) {
					$base[ $k ] = $v;
				}
			}
		}

		return $base;
	}

	/**
	 * Complete 9-language legal & UI dictionaries.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_all_frontend_dictionaries() {
		return array(
			'th' => array(
				'banner_title'        => 'เราให้ความสำคัญกับความเป็นส่วนตัวและข้อมูลส่วนบุคคลของคุณ (PDPA / GDPR)',
				'banner_desc'         => 'เว็บไซต์นี้ใช้คุกกี้ที่จำเป็นต่อการทำงาน และขอความยินยอมจากคุณก่อนเปิดใช้คุกกี้เพื่อจดจำการตั้งค่า วิเคราะห์สถิติ และการตลาด คุณสามารถยอมรับทั้งหมด ปฏิเสธคุกกี้ที่ไม่จำเป็น หรือเลือกตั้งค่ารายหมวดหมู่ได้ทุกเมื่อ',
				'btn_accept_all'      => 'ยอมรับทั้งหมด',
				'btn_reject_all'      => 'ปฏิเสธคุกกี้ที่ไม่จำเป็น',
				'btn_customize'       => 'ตั้งค่าคุกกี้',
				'btn_save_prefs'      => 'บันทึกการตั้งค่าของฉัน',
				'privacy_link_label'  => 'นโยบายความเป็นส่วนตัว',
				'cookie_link_label'   => 'นโยบายคุกกี้',
				'modal_title'         => 'ศูนย์จัดการความยินยอมคุกกี้และความเป็นส่วนตัว',
				'modal_intro'         => 'คุณสามารถเลือกเปิดหรือปิดคุกกี้แต่ละหมวดหมู่ด้านล่างได้อย่างอิสระตามสิทธิใน พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA) และ GDPR การถอนความยินยอมทำได้ง่ายทุกเมื่อโดยไม่กระทบต่อการใช้งานพื้นฐานของเว็บไซต์',
				'always_active'       => 'เปิดใช้งานเสมอ',
				'cat_necessary_title' => 'คุกกี้ที่จำเป็นอย่างยิ่ง (Strictly Necessary)',
				'cat_necessary_desc'  => 'จำเป็นต่อการทำงานพื้นฐาน ความปลอดภัย การป้องกันบอท และการจดจำสถานะความยินยอมของคุณ ไม่สามารถปิดได้',
				'cat_functional_title'=> 'คุกกี้เพื่อการทำงานและจดจำการตั้งค่า (Functional)',
				'cat_functional_desc' => 'จดจำภาษาที่เลือก โหมดมืด/สว่าง และเนื้อหาฝังจากภายนอก เช่น แผนที่และวิดีโอ',
				'cat_analytics_title' => 'คุกกี้เพื่อการวิเคราะห์และวัดผล (Analytics)',
				'cat_analytics_desc'  => 'ช่วยให้เราเข้าใจจำนวนผู้เข้าชมและบทความที่ได้รับความนิยมแบบไม่ระบุตัวตน เพื่อนำไปปรับปรุงคุณภาพเนื้อหา',
				'cat_marketing_title' => 'คุกกี้เพื่อการตลาดและโฆษณา (Marketing)',
				'cat_marketing_desc'  => 'ใช้วัดผลแคมเปญ จำกัดการแสดงโฆษณาซ้ำ และนำเสนอโฆษณาที่ตรงกับความสนใจของคุณ',
				'revisit_label'       => 'ตั้งค่าคุกกี้',
				'receipt_heading'     => 'ใบรับรองความยินยอมคุกกี้ของคุณ (Consent Receipt)',
				'receipt_id_label'    => 'รหัสอ้างอิงความยินยอม',
				'receipt_status'      => 'สถานะปัจจุบัน',
				'receipt_version'     => 'เวอร์ชันนโยบาย',
				'receipt_updated'     => 'อัปเดตล่าสุด',
				'receipt_none'        => 'ยังไม่ได้ให้ความยินยอม (ใช้เฉพาะคุกกี้ที่จำเป็น)',
				'btn_withdraw'        => 'ถอนความยินยอมคุกกี้ที่ไม่จำเป็น',
				'gpc_honored'         => 'ตรวจพบสัญญาณ Global Privacy Control (GPC) — ปิดคุกกี้ติดตามอัตโนมัติแล้ว',
				'embed_blocked_title' => 'เนื้อหาจาก {service} ถูกซ่อนไว้เพื่อปกป้องความเป็นส่วนตัวของคุณ',
				'embed_blocked_desc'  => 'การโหลดเนื้อหานี้อาจส่ง IP และตั้งคุกกี้หมวด "{category}" ไปยังผู้ให้บริการภายนอก',
				'embed_btn_once'      => 'โหลดเนื้อหานี้เฉพาะครั้งนี้',
				'embed_btn_always'    => 'อนุญาตหมวด {category} เสมอ',
				'audit_col_name'      => 'ชื่อคุกกี้ / คีย์',
				'audit_col_provider'  => 'ผู้ให้บริการ',
				'audit_col_type'      => 'ประเภท',
				'audit_col_duration'  => 'อายุการจัดเก็บ',
				'audit_col_purpose'   => 'วัตถุประสงค์การใช้งาน',
				'dsar_title'          => 'แบบฟอร์มขอใช้สิทธิเจ้าของข้อมูลส่วนบุคคล (PDPA / GDPR DSAR)',
				'dsar_intro'          => 'ยื่นคำร้องขอเข้าถึง รับสำเนา แก้ไข ลบ โอนย้าย ระงับใช้ หรือถอนความยินยอมข้อมูลส่วนบุคคลของคุณ เราจะดำเนินการและตอบกลับภายใน 30 วันตามกฎหมาย',
				'dsar_field_name'     => 'ชื่อ - นามสกุล',
				'dsar_field_email'    => 'อีเมลที่ใช้ติดต่อ / บัญชีผู้ใช้',
				'dsar_field_type'     => 'ประเภทสิทธิที่ต้องการใช้',
				'dsar_field_details'  => 'รายละเอียดเพิ่มเติม (เช่น URL, รหัส Consent Receipt หรือข้อมูลที่ต้องการให้ดำเนินการ)',
				'dsar_verify_check'   => 'ข้าพเจ้ายืนยันว่าเป็นเจ้าของข้อมูลส่วนบุคคลดังกล่าวจริง และยินยอมให้ติดต่อกลับทางอีเมลเพื่อตรวจสอบตัวตนตามขั้นตอนความปลอดภัย',
				'dsar_btn_submit'     => 'ส่งคำร้องใช้สิทธิเจ้าของข้อมูล',
				'dsar_success'        => 'รับคำร้องเรียบร้อยแล้ว! รหัสอ้างอิงของคุณคือ #{id} เจ้าหน้าที่คุ้มครองข้อมูลส่วนบุคคล (DPO) จะดำเนินการภายใน 30 วัน',
				'ccpa_dns_label'      => 'ห้ามขายหรือแบ่งปันข้อมูลส่วนบุคคลของฉัน (Do Not Sell or Share)',
				'ccpa_dns_saved'      => 'บันทึกการปฏิเสธคุกกี้โฆษณาและการแบ่งปันข้อมูลเรียบร้อยแล้ว',
			),
			'en' => array(
				'banner_title'        => 'We Value Your Privacy & Data Protection (GDPR / PDPA)',
				'banner_desc'         => 'We use strictly necessary storage to keep our site fast and secure. With your prior consent, we also use functional, analytics, and marketing cookies. You can accept all, reject non-essential cookies with one click, or customize your preferences at any time.',
				'btn_accept_all'      => 'Accept All',
				'btn_reject_all'      => 'Reject Non-Essential',
				'btn_customize'       => 'Cookie Settings',
				'btn_save_prefs'      => 'Save My Preferences',
				'privacy_link_label'  => 'Privacy Policy',
				'cookie_link_label'   => 'Cookie Policy',
				'modal_title'         => 'Privacy & Granular Cookie Preferences Center',
				'modal_intro'         => 'Under the EU/UK GDPR, Thailand PDPA, and global privacy laws, you have full control over non-essential cookies. Withdrawing consent is as easy as granting it and never restricts core access.',
				'always_active'       => 'Always Active',
				'cat_necessary_title' => 'Strictly Necessary',
				'cat_necessary_desc'  => 'Essential for core navigation, security protection, bot mitigation, and saving your privacy choices locally. Cannot be switched off.',
				'cat_functional_title'=> 'Functional & Preferences',
				'cat_functional_desc' => 'Remembers your preferred language, light/dark theme, and interactive third-party embeds such as maps and video players.',
				'cat_analytics_title' => 'Analytics & Performance',
				'cat_analytics_desc'  => 'Helps us measure anonymous traffic and understand which tutorials and articles are most helpful so we can improve.',
				'cat_marketing_title' => 'Marketing & Advertising',
				'cat_marketing_desc'  => 'Used to measure campaign performance, cap ad frequency, and display relevant advertisements when enabled.',
				'revisit_label'       => 'Cookie Settings',
				'receipt_heading'     => 'Your Privacy & Proof-of-Consent Receipt',
				'receipt_id_label'    => 'Consent Receipt ID',
				'receipt_status'      => 'Current Status',
				'receipt_version'     => 'Policy Version',
				'receipt_updated'     => 'Last Updated',
				'receipt_none'        => 'No optional cookies granted (Strictly Necessary only)',
				'btn_withdraw'        => 'Withdraw Non-Essential Consent',
				'gpc_honored'         => 'Global Privacy Control (GPC) signal detected — non-essential tracking automatically opted out.',
				'embed_blocked_title' => 'Embedded content from {service} is blocked to protect your privacy',
				'embed_blocked_desc'  => 'Loading this external content may share your IP address and store "{category}" cookies.',
				'embed_btn_once'      => 'Load Content Once',
				'embed_btn_always'    => 'Always Allow {category}',
				'audit_col_name'      => 'Cookie / Storage Key',
				'audit_col_provider'  => 'Provider',
				'audit_col_type'      => 'Type',
				'audit_col_duration'  => 'Retention',
				'audit_col_purpose'   => 'Purpose',
				'dsar_title'          => 'Data Subject Access & Privacy Rights Request (GDPR / PDPA DSAR)',
				'dsar_intro'          => 'Exercise your statutory rights to access, export, rectify, erase, restrict, object to processing, or withdraw consent. We process verified requests within 30 days.',
				'dsar_field_name'     => 'Full Name',
				'dsar_field_email'    => 'Email Address',
				'dsar_field_type'     => 'Right You Wish to Exercise',
				'dsar_field_details'  => 'Additional Context (e.g. Consent Receipt ID, account details, or specific URLs)',
				'dsar_verify_check'   => 'I confirm that I am the data subject (or authorized representative) and consent to identity verification via email to process this request.',
				'dsar_btn_submit'     => 'Submit Privacy Request',
				'dsar_success'        => 'Request received! Your reference number is #{id}. Our Data Protection Officer (DPO) will respond within 30 days.',
				'ccpa_dns_label'      => 'Do Not Sell or Share My Personal Information',
				'ccpa_dns_saved'      => 'Your opt-out preference for advertising and data sharing has been saved.',
			),
			'vi' => array(
				'banner_title'        => 'Chúng tôi tôn trọng quyền riêng tư & dữ liệu cá nhân của bạn',
				'banner_desc'         => 'Trang web sử dụng bộ nhớ thiết yếu để vận hành nhanh và an toàn. Với sự đồng ý của bạn, chúng tôi sử dụng thêm cookie chức năng, phân tích và tiếp thị. Bạn có thể chấp nhận tất cả, từ chối cookie không thiết yếu hoặc tùy chỉnh bất cứ lúc nào.',
				'btn_accept_all'      => 'Chấp nhận tất cả',
				'btn_reject_all'      => 'Từ chối không thiết yếu',
				'btn_customize'       => 'Tùy chỉnh Cookie',
				'btn_save_prefs'      => 'Lưu lựa chọn của tôi',
				'privacy_link_label'  => 'Chính sách bảo mật',
				'cookie_link_label'   => 'Chính sách Cookie',
				'modal_title'         => 'Trung tâm quản lý quyền riêng tư & Cookie',
				'modal_intro'         => 'Bạn có toàn quyền bật hoặc tắt từng nhóm cookie không thiết yếu dưới đây và có thể rút lại sự đồng ý bất kỳ lúc nào.',
				'always_active'       => 'Luôn bật',
				'cat_necessary_title' => 'Thiết yếu (Strictly Necessary)',
				'cat_necessary_desc'  => 'Cần thiết cho bảo mật, điều hướng cốt lõi và lưu lựa chọn quyền riêng tư của bạn.',
				'cat_functional_title'=> 'Chức năng & Tùy chọn (Functional)',
				'cat_functional_desc' => 'Ghi nhớ ngôn ngữ, giao diện sáng/tối và nội dung nhúng bên thứ ba.',
				'cat_analytics_title' => 'Phân tích & Hiệu suất (Analytics)',
				'cat_analytics_desc'  => 'Đo lường lưu lượng truy cập ẩn danh để cải thiện chất lượng bài viết.',
				'cat_marketing_title' => 'Tiếp thị & Quảng cáo (Marketing)',
				'cat_marketing_desc'  => 'Đo lường hiệu quả chiến dịch và hiển thị quảng cáo phù hợp khi được cho phép.',
				'revisit_label'       => 'Cài đặt Cookie',
				'receipt_heading'     => 'Biên nhận đồng ý Cookie của bạn',
				'receipt_id_label'    => 'Mã biên nhận',
				'receipt_status'      => 'Trạng thái',
				'receipt_version'     => 'Phiên bản chính sách',
				'receipt_updated'     => 'Cập nhật lần cuối',
				'receipt_none'        => 'Chưa cấp quyền cookie tùy chọn (Chỉ dùng thiết yếu)',
				'btn_withdraw'        => 'Rút lại sự đồng ý không thiết yếu',
				'gpc_honored'         => 'Đã phát hiện tín hiệu Global Privacy Control (GPC) — tự động tắt theo dõi.',
				'embed_blocked_title' => 'Nội dung nhúng từ {service} đang tạm chặn để bảo vệ quyền riêng tư',
				'embed_blocked_desc'  => 'Tải nội dung này có thể gửi IP và lưu cookie nhóm "{category}".',
				'embed_btn_once'      => 'Tải một lần này',
				'embed_btn_always'    => 'Luôn cho phép {category}',
				'audit_col_name'      => 'Tên Cookie / Khóa',
				'audit_col_provider'  => 'Nhà cung cấp',
				'audit_col_type'      => 'Loại',
				'audit_col_duration'  => 'Thời hạn',
				'audit_col_purpose'   => 'Mục đích',
				'dsar_title'          => 'Biểu mẫu yêu cầu quyền chủ thể dữ liệu (GDPR / PDPA / Nghị định 13)',
				'dsar_intro'          => 'Gửi yêu cầu truy cập, xuất, chỉnh sửa, xóa hoặc rút lại sự đồng ý xử lý dữ liệu cá nhân. Chúng tôi phản hồi trong vòng 30 ngày.',
				'dsar_field_name'     => 'Họ và tên',
				'dsar_field_email'    => 'Địa chỉ Email',
				'dsar_field_type'     => 'Quyền bạn muốn thực hiện',
				'dsar_field_details'  => 'Chi tiết bổ sung (Mã biên nhận hoặc URL liên quan)',
				'dsar_verify_check'   => 'Tôi xác nhận mình là chủ thể dữ liệu và đồng ý xác minh danh tính qua email.',
				'dsar_btn_submit'     => 'Gửi yêu cầu',
				'dsar_success'        => 'Đã tiếp nhận yêu cầu #{id}! Bộ phận bảo vệ dữ liệu sẽ phản hồi trong 30 ngày.',
				'ccpa_dns_label'      => 'Không bán hoặc chia sẻ thông tin cá nhân của tôi',
				'ccpa_dns_saved'      => 'Đã lưu tùy chọn từ chối chia sẻ dữ liệu quảng cáo.',
			),
			'de' => array(
				'banner_title'        => 'Wir respektieren Ihre Privatsphäre & Ihren Datenschutz (DSGVO / TTDSG)',
				'banner_desc'         => 'Wir verwenden technisch notwendige Speicherfunktionen für Sicherheit und Geschwindigkeit. Mit Ihrer ausdrücklichen Einwilligung nutzen wir zudem funktionale, Analyse- und Marketing-Cookies. Sie können alle akzeptieren, nicht notwendige ablehnen oder Ihre Auswahl jederzeit anpassen.',
				'btn_accept_all'      => 'Alle akzeptieren',
				'btn_reject_all'      => 'Nur notwendige',
				'btn_customize'       => 'Einstellungen',
				'btn_save_prefs'      => 'Auswahl speichern',
				'privacy_link_label'  => 'Datenschutzerklärung',
				'cookie_link_label'   => 'Cookie-Richtlinie',
				'modal_title'         => 'Datenschutz- & Cookie-Präferenzen (DSGVO)',
				'modal_intro'         => 'Gemäß DSGVO und TDDDG/TTDSG entscheiden Sie frei über jede optionale Kategorie. Ein Widerruf ist jederzeit mit einem Klick möglich.',
				'always_active'       => 'Immer aktiv',
				'cat_necessary_title' => 'Technisch notwendig',
				'cat_necessary_desc'  => 'Erforderlich für Grundfunktionen, Sicherheit und die lokale Speicherung Ihrer Einwilligung.',
				'cat_functional_title'=> 'Funktional & Präferenzen',
				'cat_functional_desc' => 'Speichert Sprachauswahl, Design-Modus sowie externe Einbettungen wie Videos und Karten.',
				'cat_analytics_title' => 'Analyse & Statistik',
				'cat_analytics_desc'  => 'Hilft uns durch anonymisierte Nutzungsstatistiken, unsere Inhalte stetig zu verbessern.',
				'cat_marketing_title' => 'Marketing & Werbung',
				'cat_marketing_desc'  => 'Wird zur Kampagnenmessung und Anzeige relevanter Werbung verwendet.',
				'revisit_label'       => 'Cookie-Einstellungen',
				'receipt_heading'     => 'Ihr Einwilligungsnachweis (Consent Receipt)',
				'receipt_id_label'    => 'Nachweis-ID',
				'receipt_status'      => 'Aktueller Status',
				'receipt_version'     => 'Richtlinien-Version',
				'receipt_updated'     => 'Zuletzt geändert',
				'receipt_none'        => 'Keine optionalen Cookies aktiviert (Nur technisch notwendige)',
				'btn_withdraw'        => 'Einwilligung widerrufen',
				'gpc_honored'         => 'Global Privacy Control (GPC) erkannt — optionales Tracking automatisch deaktiviert.',
				'embed_blocked_title' => 'Externe Inhalte von {service} wurden zum Schutz Ihrer Daten blockiert',
				'embed_blocked_desc'  => 'Beim Laden können Ihre IP-Adresse übertragen und Cookies der Kategorie „{category}“ gesetzt werden.',
				'embed_btn_once'      => 'Nur einmal laden',
				'embed_btn_always'    => '{category} immer erlauben',
				'audit_col_name'      => 'Cookie / Schlüssel',
				'audit_col_provider'  => 'Anbieter',
				'audit_col_type'      => 'Typ',
				'audit_col_duration'  => 'Speicherdauer',
				'audit_col_purpose'   => 'Zweck',
				'dsar_title'          => 'Betroffenenanfrage gemäß Art. 15–21 DSGVO (DSAR)',
				'dsar_intro'          => 'Machen Sie Ihr Recht auf Auskunft, Berichtigung, Löschung, Datenübertragbarkeit oder Widerruf geltend. Bearbeitung innerhalb von 30 Tagen.',
				'dsar_field_name'     => 'Vollständiger Name',
				'dsar_field_email'    => 'E-Mail-Adresse',
				'dsar_field_type'     => 'Gewünschtes Betroffenenrecht',
				'dsar_field_details'  => 'Weitere Angaben (z. B. Nachweis-ID oder betroffene URLs)',
				'dsar_verify_check'   => 'Ich bestätige, die betroffene Person zu sein, und stimme einer Identitätsprüfung per E-Mail zu.',
				'dsar_btn_submit'     => 'Anfrage absenden',
				'dsar_success'        => 'Anfrage #{id} eingegangen! Unser Datenschutzbeauftragter antwortet innerhalb von 30 Tagen.',
				'ccpa_dns_label'      => 'Meine personenbezogenen Daten nicht verkaufen oder teilen',
				'ccpa_dns_saved'      => 'Ihr Widerspruch gegen Werbe- und Datenweitergabe wurde gespeichert.',
			),
			'fr' => array(
				'banner_title'        => 'Nous respectons votre vie privée et vos données (RGPD / CNIL)',
				'banner_desc'         => 'Nous utilisons un stockage strictement nécessaire au bon fonctionnement et à la sécurité du site. Avec votre accord préalable, nous utilisons aussi des cookies fonctionnels, analytiques et marketing. Vous pouvez tout accepter, tout refuser en un clic ou personnaliser vos choix.',
				'btn_accept_all'      => 'Tout accepter',
				'btn_reject_all'      => 'Continuer sans accepter',
				'btn_customize'       => 'Personnaliser',
				'btn_save_prefs'      => 'Enregistrer mes choix',
				'privacy_link_label'  => 'Politique de confidentialité',
				'cookie_link_label'   => 'Politique de cookies',
				'modal_title'         => 'Centre de préférences de confidentialité (RGPD)',
				'modal_intro'         => 'Conformément au RGPD et aux recommandations de la CNIL, vous pouvez activer ou retirer votre consentement par finalité à tout moment.',
				'always_active'       => 'Toujours actif',
				'cat_necessary_title' => 'Strictement nécessaires',
				'cat_necessary_desc'  => 'Indispensables à la sécurité, à la navigation et à la mémorisation locale de vos choix.',
				'cat_functional_title'=> 'Fonctionnels & Préférences',
				'cat_functional_desc' => 'Mémorisent la langue, le thème clair/sombre et les contenus intégrés tiers.',
				'cat_analytics_title' => 'Mesure d’audience (Analytics)',
				'cat_analytics_desc'  => 'Permettent de mesurer la fréquentation de manière anonyme afin d’améliorer nos articles.',
				'cat_marketing_title' => 'Marketing & Publicité',
				'cat_marketing_desc'  => 'Utilisés pour mesurer les campagnes et proposer des annonces pertinentes.',
				'revisit_label'       => 'Gestion des cookies',
				'receipt_heading'     => 'Preuve de votre consentement (Consent Receipt)',
				'receipt_id_label'    => 'Identifiant du reçu',
				'receipt_status'      => 'Statut actuel',
				'receipt_version'     => 'Version de la politique',
				'receipt_updated'     => 'Dernière mise à jour',
				'receipt_none'        => 'Aucun cookie optionnel accepté (Strictement nécessaires uniquement)',
				'btn_withdraw'        => 'Retirer mon consentement',
				'gpc_honored'         => 'Signal Global Privacy Control (GPC) détecté — suivi optionnel désactivé.',
				'embed_blocked_title' => 'Le contenu intégré de {service} est masqué pour protéger votre vie privée',
				'embed_blocked_desc'  => 'L’affichage de ce contenu peut transmettre votre IP et déposer des cookies « {category} ».',
				'embed_btn_once'      => 'Charger une seule fois',
				'embed_btn_always'    => 'Toujours autoriser {category}',
				'audit_col_name'      => 'Nom du cookie / Clé',
				'audit_col_provider'  => 'Fournisseur',
				'audit_col_type'      => 'Type',
				'audit_col_duration'  => 'Durée',
				'audit_col_purpose'   => 'Finalité',
				'dsar_title'          => 'Exercer vos droits sur vos données personnelles (RGPD Art. 15–21)',
				'dsar_intro'          => 'Demandez l’accès, la rectification, l’effacement, la portabilité ou le retrait du consentement. Réponse sous 30 jours.',
				'dsar_field_name'     => 'Nom complet',
				'dsar_field_email'    => 'Adresse e-mail',
				'dsar_field_type'     => 'Droit que vous souhaitez exercer',
				'dsar_field_details'  => 'Précisions complémentaires (identifiant du reçu ou URL concernées)',
				'dsar_verify_check'   => 'Je confirme être la personne concernée et j’accepte une vérification d’identité par e-mail.',
				'dsar_btn_submit'     => 'Envoyer ma demande',
				'dsar_success'        => 'Demande #{id} enregistrée ! Notre DPO vous répondra sous 30 jours.',
				'ccpa_dns_label'      => 'Ne pas vendre ni partager mes données personnelles',
				'ccpa_dns_saved'      => 'Votre refus de partage publicitaire a bien été enregistré.',
			),
			'zh' => array(
				'banner_title'        => '我們重視您的隱私與個人資料保護（個資法 / GDPR / PDPA）',
				'banner_desc'         => '本網站使用絕對必要的本機儲存以維持安全與高速運作。在取得您的事前同意後，我們才會啟用功能偏好、流量分析與行銷 Cookie。您可隨時一鍵全部接受、拒絕非必要項目或自訂細項。',
				'btn_accept_all'      => '全部接受',
				'btn_reject_all'      => '拒絕非必要項目',
				'btn_customize'       => 'Cookie 設定',
				'btn_save_prefs'      => '儲存我的偏好設定',
				'privacy_link_label'  => '隱私權政策',
				'cookie_link_label'   => 'Cookie 政策',
				'modal_title'         => '隱私權與 Cookie 偏好管理中心',
				'modal_intro'         => '您可自由開啟或關閉下方各類非必要 Cookie，並可隨時撤回同意，不會影響網站基本瀏覽權益。',
				'always_active'       => '始終啟用',
				'cat_necessary_title' => '絕對必要 (Strictly Necessary)',
				'cat_necessary_desc'  => '維持網站核心安全、防範惡意機器人及記錄您的同意狀態所必需，無法關閉。',
				'cat_functional_title'=> '功能與偏好設定 (Functional)',
				'cat_functional_desc' => '記住您選擇的語言、深淺色模式，以及載入地圖或影片等第三方嵌入內容。',
				'cat_analytics_title' => '流量分析與效能 (Analytics)',
				'cat_analytics_desc'  => '以匿名方式統計瀏覽量與熱門教學文章，協助我們持續改善內容品質。',
				'cat_marketing_title' => '行銷與廣告 (Marketing)',
				'cat_marketing_desc'  => '用於衡量廣告成效、限制重複曝光並提供更貼近興趣的廣告內容。',
				'revisit_label'       => 'Cookie 設定',
				'receipt_heading'     => '您的隱私同意憑證 (Consent Receipt)',
				'receipt_id_label'    => '同意憑證編號',
				'receipt_status'      => '目前狀態',
				'receipt_version'     => '政策版本',
				'receipt_updated'     => '最後更新時間',
				'receipt_none'        => '尚未授權選用 Cookie（僅使用絕對必要項目）',
				'btn_withdraw'        => '撤回非必要 Cookie 同意',
				'gpc_honored'         => '已偵測到 Global Privacy Control (GPC) 訊號 — 已自動停用非必要追蹤。',
				'embed_blocked_title' => '為保護您的隱私，已暫時阻擋來自 {service} 的嵌入內容',
				'embed_blocked_desc'  => '載入此外部內容可能會傳送您的 IP 並寫入「{category}」類別 Cookie。',
				'embed_btn_once'      => '僅本次載入',
				'embed_btn_always'    => '始終允許 {category}',
				'audit_col_name'      => 'Cookie / 儲存鍵名',
				'audit_col_provider'  => '提供者',
				'audit_col_type'      => '類型',
				'audit_col_duration'  => '保存期限',
				'audit_col_purpose'   => '用途說明',
				'dsar_title'          => '個人資料當事人權利申請表 (GDPR / PDPA / 個資法)',
				'dsar_intro'          => '您可申請查詢、閱覽、製給複製本、更正、刪除、可攜或撤回同意。我們將於 30 日內完成處理並回覆。',
				'dsar_field_name'     => '姓名',
				'dsar_field_email'    => '電子郵件信箱',
				'dsar_field_type'     => '欲行使之當事人權利',
				'dsar_field_details'  => '補充說明（如同意憑證編號或相關網址）',
				'dsar_verify_check'   => '本人確認為資料當事人，並同意透過電子郵件進行身分驗證以確保資料安全。',
				'dsar_btn_submit'     => '送出權利申請',
				'dsar_success'        => '已收到您的申請（編號 #{id}）！資料保護官 (DPO) 將於 30 日內與您聯繫。',
				'ccpa_dns_label'      => '請勿出售或分享我的個人資訊',
				'ccpa_dns_saved'      => '已儲存您拒絕廣告資料分享的偏好設定。',
			),
			'es' => array(
				'banner_title'        => 'Valoramos su privacidad y la protección de sus datos (RGPD / LOPDGDD)',
				'banner_desc'         => 'Utilizamos almacenamiento estrictamente necesario para la seguridad y velocidad del sitio. Con su consentimiento previo, empleamos cookies funcionales, analíticas y de marketing. Puede aceptar todas, rechazar las no esenciales o configurar sus preferencias en cualquier momento.',
				'btn_accept_all'      => 'Aceptar todas',
				'btn_reject_all'      => 'Rechazar no esenciales',
				'btn_customize'       => 'Configurar cookies',
				'btn_save_prefs'      => 'Guardar mis preferencias',
				'privacy_link_label'  => 'Política de privacidad',
				'cookie_link_label'   => 'Política de cookies',
				'modal_title'         => 'Centro de preferencias de privacidad y cookies (RGPD)',
				'modal_intro'         => 'De acuerdo con el RGPD, puede activar o retirar su consentimiento por categoría en cualquier momento con total facilidad.',
				'always_active'       => 'Siempre activas',
				'cat_necessary_title' => 'Estrictamente necesarias',
				'cat_necessary_desc'  => 'Imprescindibles para la navegación, seguridad y para guardar localmente su elección de privacidad.',
				'cat_functional_title'=> 'Funcionales y de preferencias',
				'cat_functional_desc' => 'Recuerdan su idioma, modo oscuro/claro y contenidos incrustados de terceros.',
				'cat_analytics_title' => 'Analíticas y rendimiento',
				'cat_analytics_desc'  => 'Nos ayudan a medir el tráfico de forma anónima para mejorar nuestros tutoriales y artículos.',
				'cat_marketing_title' => 'Marketing y publicidad',
				'cat_marketing_desc'  => 'Se utilizan para medir campañas y mostrar anuncios relevantes cuando usted lo autoriza.',
				'revisit_label'       => 'Preferencias de cookies',
				'receipt_heading'     => 'Recibo de su consentimiento (Consent Receipt)',
				'receipt_id_label'    => 'ID de recibo',
				'receipt_status'      => 'Estado actual',
				'receipt_version'     => 'Versión de política',
				'receipt_updated'     => 'Última actualización',
				'receipt_none'        => 'Sin cookies opcionales aceptadas (Solo estrictamente necesarias)',
				'btn_withdraw'        => 'Retirar consentimiento opcional',
				'gpc_honored'         => 'Señal Global Privacy Control (GPC) detectada — rastreo opcional desactivado.',
				'embed_blocked_title' => 'El contenido de {service} está bloqueado para proteger su privacidad',
				'embed_blocked_desc'  => 'Al cargarlo se puede compartir su IP y guardar cookies de la categoría «{category}».',
				'embed_btn_once'      => 'Cargar solo esta vez',
				'embed_btn_always'    => 'Permitir siempre {category}',
				'audit_col_name'      => 'Cookie / Clave',
				'audit_col_provider'  => 'Proveedor',
				'audit_col_type'      => 'Tipo',
				'audit_col_duration'  => 'Duración',
				'audit_col_purpose'   => 'Finalidad',
				'dsar_title'          => 'Solicitud de derechos de protección de datos (RGPD Arts. 15–21 / ARCO)',
				'dsar_intro'          => 'Ejerza sus derechos de acceso, rectificación, supresión, portabilidad, oposición o retirada del consentimiento. Respuesta en un máximo de 30 días.',
				'dsar_field_name'     => 'Nombre completo',
				'dsar_field_email'    => 'Correo electrónico',
				'dsar_field_type'     => 'Derecho que desea ejercer',
				'dsar_field_details'  => 'Detalles adicionales (ID de recibo o URL relacionadas)',
				'dsar_verify_check'   => 'Confirmo ser el titular de los datos y acepto verificar mi identidad por correo electrónico.',
				'dsar_btn_submit'     => 'Enviar solicitud',
				'dsar_success'        => '¡Solicitud #{id} recibida! Nuestro Delegado de Protección de Datos responderá en 30 días.',
				'ccpa_dns_label'      => 'No vender ni compartir mi información personal',
				'ccpa_dns_saved'      => 'Se ha guardado su preferencia de exclusión publicitaria.',
			),
			'ja' => array(
				'banner_title'        => 'プライバシーと個人情報の保護について（APPI / GDPR / PDPA）',
				'banner_desc'         => '当サイトでは安全性と高速表示のために必須ストレージを使用しています。また、お客様の事前の同意に基づき、機能・アクセス解析・マーケティング用Cookieを使用します。「すべて同意」「必須のみ（拒否）」「詳細設定」からいつでも選択・変更できます。',
				'btn_accept_all'      => 'すべて同意する',
				'btn_reject_all'      => '必須のみ許可（拒否）',
				'btn_customize'       => 'Cookie設定',
				'btn_save_prefs'      => '設定を保存する',
				'privacy_link_label'  => 'プライバシーポリシー',
				'cookie_link_label'   => 'Cookieポリシー',
				'modal_title'         => 'プライバシー・Cookie同意管理センター',
				'modal_intro'         => '各カテゴリのCookieを個別にオン・オフできます。同意の撤回はいつでもワンクリックで行えます。',
				'always_active'       => '常に有効',
				'cat_necessary_title' => '必須Cookie (Strictly Necessary)',
				'cat_necessary_desc'  => 'サイトの基本動作、セキュリティ保護、同意状態のローカル保存に不可欠であり無効化できません。',
				'cat_functional_title'=> '機能・表示設定 (Functional)',
				'cat_functional_desc' => '言語設定、ダークモード、地図や動画などの外部埋め込みコンテンツを記憶します。',
				'cat_analytics_title' => 'アクセス解析・統計 (Analytics)',
				'cat_analytics_desc'  => '記事の品質向上のため、個人を特定しない形で閲覧数や利用状況を分析します。',
				'cat_marketing_title' => 'マーケティング・広告 (Marketing)',
				'cat_marketing_desc'  => '広告効果の測定や適切な広告配信のために使用されます。',
				'revisit_label'       => 'Cookie設定',
				'receipt_heading'     => 'あなたのCookie同意証明書 (Consent Receipt)',
				'receipt_id_label'    => '同意受付ID',
				'receipt_status'      => '現在のステータス',
				'receipt_version'     => 'ポリシー版数',
				'receipt_updated'     => '最終更新日時',
				'receipt_none'        => 'オプションCookie未同意（必須項目のみ有効）',
				'btn_withdraw'        => 'オプションCookieの同意を撤回',
				'gpc_honored'         => 'Global Privacy Control (GPC) シグナルを検出 — 追跡を自動的に無効化しました。',
				'embed_blocked_title' => 'プライバシー保護のため {service} の埋め込みコンテンツをブロックしています',
				'embed_blocked_desc'  => '読み込むとIPアドレスが送信され、「{category}」Cookieが保存される場合があります。',
				'embed_btn_once'      => '今回のみ読み込む',
				'embed_btn_always'    => '{category} を常に許可',
				'audit_col_name'      => 'Cookie / キー名',
				'audit_col_provider'  => '提供元',
				'audit_col_type'      => '種類',
				'audit_col_duration'  => '保持期間',
				'audit_col_purpose'   => '利用目的',
				'dsar_title'          => '保有個人データの開示・訂正・削除等の請求フォーム (APPI / GDPR / PDPA)',
				'dsar_intro'          => '個人データの開示、訂正、削除、データポータビリティ、同意撤回をご請求いただけます。30日以内に対応いたします。',
				'dsar_field_name'     => 'お名前',
				'dsar_field_email'    => 'メールアドレス',
				'dsar_field_type'     => 'ご希望の請求内容',
				'dsar_field_details'  => '詳細（同意受付IDや対象URLなど）',
				'dsar_verify_check'   => '私は本人であることを確認し、メールによる本人確認手続に同意します。',
				'dsar_btn_submit'     => '請求を送信する',
				'dsar_success'        => '請求（受付番号 #{id}）を受け付けました。30日以内に担当者よりご連絡いたします。',
				'ccpa_dns_label'      => '個人情報の販売・共有を拒否する (Do Not Sell or Share)',
				'ccpa_dns_saved'      => '広告およびデータ共有のオプトアウト設定を保存しました。',
			),
			'ko' => array(
				'banner_title'        => '개인정보 및 쿠키 프라이버시 안내 (PIPA / GDPR / PDPA)',
				'banner_desc'         => '본 사이트는 보안과 빠른 속도를 위해 필수 저장소를 사용하며, 귀하의 사전 동의가 있을 때만 기능·통계·마케팅 쿠키를 활성화합니다. 언제든지 모두 수락, 비필수 거부 또는 카테고리별 상세 설정을 선택하실 수 있습니다.',
				'btn_accept_all'      => '모두 수락',
				'btn_reject_all'      => '비필수 쿠키 거부',
				'btn_customize'       => '쿠키 설정',
				'btn_save_prefs'      => '내 설정 저장',
				'privacy_link_label'  => '개인정보처리방침',
				'cookie_link_label'   => '쿠키 정책',
				'modal_title'         => '개인정보 및 쿠키 동의 관리 센터',
				'modal_intro'         => '아래에서 각 쿠키 카테고리를 자유롭게 선택하거나 동의를 철회할 수 있으며, 철회 시에도 기본 서비스 이용에는 제한이 없습니다.',
				'always_active'       => '항상 활성',
				'cat_necessary_title' => '필수 쿠키 (Strictly Necessary)',
				'cat_necessary_desc'  => '사이트 핵심 보안, 봇 차단 및 동의 상태 로컬 저장에 필수적이며 비활성화할 수 없습니다.',
				'cat_functional_title'=> '기능 및 환경설정 (Functional)',
				'cat_functional_desc' => '언어 선택, 다크/라이트 모드 및 지도·동영상 등 외부 임베드 콘텐츠를 기억합니다.',
				'cat_analytics_title' => '통계 및 성능 분석 (Analytics)',
				'cat_analytics_desc'  => '익명화된 방문 통계를 통해 더 유익한 콘텐츠를 제공할 수 있도록 돕습니다.',
				'cat_marketing_title' => '마케팅 및 맞춤형 광고 (Marketing)',
				'cat_marketing_desc'  => '캠페인 성과 측정 및 관심사에 맞는 광고 제공에 사용됩니다.',
				'revisit_label'       => '쿠키 설정',
				'receipt_heading'     => '귀하의 쿠키 동의 영수증 (Consent Receipt)',
				'receipt_id_label'    => '동의 영수증 ID',
				'receipt_status'      => '현재 상태',
				'receipt_version'     => '정책 버전',
				'receipt_updated'     => '최근 변경일',
				'receipt_none'        => '선택 쿠키 미동의 (필수 쿠키만 사용 중)',
				'btn_withdraw'        => '비필수 쿠키 동의 철회',
				'gpc_honored'         => 'Global Privacy Control (GPC) 신호 감지됨 — 비필수 추적이 자동 차단되었습니다.',
				'embed_blocked_title' => '개인정보 보호를 위해 {service} 외부 콘텐츠가 차단되었습니다',
				'embed_blocked_desc'  => '콘텐츠를 불러오면 IP 주소가 전송되고 "{category}" 쿠키가 저장될 수 있습니다.',
				'embed_btn_once'      => '이번 한 번만 불러오기',
				'embed_btn_always'    => '{category} 항상 허용',
				'audit_col_name'      => '쿠키 / 저장 키',
				'audit_col_provider'  => '제공자',
				'audit_col_type'      => '유형',
				'audit_col_duration'  => '보관 기간',
				'audit_col_purpose'   => '사용 목적',
				'dsar_title'          => '정보주체 권리 행사 신청서 (개인정보보호법 / GDPR / PDPA)',
				'dsar_intro'          => '개인정보 열람, 정정, 삭제, 처리정지, 이동 또는 동의 철회를 요청하실 수 있으며 30일 이내에 처리 결과를 안내해 드립니다.',
				'dsar_field_name'     => '성명',
				'dsar_field_email'    => '이메일 주소',
				'dsar_field_type'     => '행사하려는 권리 유형',
				'dsar_field_details'  => '상세 내용 (동의 영수증 ID 또는 관련 URL 등)',
				'dsar_verify_check'   => '본인은 정보주체 본인임을 확인하며 이메일을 통한 본인 확인 절차에 동의합니다.',
				'dsar_btn_submit'     => '권리 행사 신청하기',
				'dsar_success'        => '신청(접수번호 #{id})이 완료되었습니다! 개인정보보호책임자(DPO)가 30일 이내에 회신드립니다.',
				'ccpa_dns_label'      => '내 개인정보 판매 또는 공유 거부 (Do Not Sell or Share)',
				'ccpa_dns_saved'      => '광고 및 데이터 공유 거부 설정이 저장되었습니다.',
			),
		);
	}

	/**
	 * Localized 7 Statutory DSAR Request Types (PDPA มาตรา 19, 30-36 & GDPR Art. 7, 15-21).
	 *
	 * @param string $lang 2-letter language code.
	 * @return array<string,string>
	 */
	public static function get_dsar_request_types( $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::detect_frontend_lang();
		}
		if ( 'th' === $lang ) {
			return array(
				'access'      => 'ขอเข้าถึงและขอรับสำเนาข้อมูลส่วนบุคคล (PDPA ม.30 / GDPR Art. 15)',
				'portability' => 'ขอรับหรือโอนย้ายข้อมูลส่วนบุคคลในรูปแบบอิเล็กทรอนิกส์ (PDPA ม.31 / GDPR Art. 20)',
				'object'      => 'ขอคัดค้านการเก็บรวบรวม ใช้ หรือเปิดเผยข้อมูล / การตลาดตรง (PDPA ม.32 / GDPR Art. 21)',
				'erasure'     => 'ขอลบหรือทำลายข้อมูลส่วนบุคคล — Right to Erasure (PDPA ม.33 / GDPR Art. 17)',
				'restriction' => 'ขอระงับการใช้ข้อมูลส่วนบุคคลชั่วคราว (PDPA ม.34 / GDPR Art. 18)',
				'rectify'     => 'ขอแก้ไขข้อมูลส่วนบุคคลให้ถูกต้องและเป็นปัจจุบัน (PDPA ม.35 / GDPR Art. 16)',
				'withdraw'    => 'ขอถอนความยินยอมที่ได้ให้ไว้ก่อนหน้า (PDPA ม.19 / GDPR Art. 7(3))',
			);
		}
		return array(
			'access'      => 'Access & Obtain a Copy of Personal Data (GDPR Art. 15 / PDPA Sec. 30)',
			'portability' => 'Data Portability in Machine-Readable Format (GDPR Art. 20 / PDPA Sec. 31)',
			'object'      => 'Object to Data Processing or Direct Marketing (GDPR Art. 21 / PDPA Sec. 32)',
			'erasure'     => 'Erasure / Right to be Forgotten (GDPR Art. 17 / PDPA Sec. 33)',
			'restriction' => 'Restrict Processing of Personal Data (GDPR Art. 18 / PDPA Sec. 34)',
			'rectify'     => 'Rectification of Inaccurate Personal Data (GDPR Art. 16 / PDPA Sec. 35)',
			'withdraw'    => 'Withdraw Previously Granted Consent (GDPR Art. 7(3) / PDPA Sec. 19)',
		);
	}
}
