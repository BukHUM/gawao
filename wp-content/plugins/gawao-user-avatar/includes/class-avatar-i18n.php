<?php
/**
 * Gawao User Avatar — Built-in 6-Language UI Helper (TH, EN, VI, DE, FR, ZH)
 *
 * Automatically resolves user/site locale via `get_user_locale()` in wp-admin
 * and Polylang / `get_locale()` on the frontend without external .mo overhead.
 *
 * @package Gawao_User_Avatar
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Avatar_I18n {

	/**
	 * Supported 2-letter language codes.
	 *
	 * @var string[]
	 */
	const SUPPORTED = array( 'th', 'en', 'vi', 'de', 'fr', 'zh' );

	/**
	 * Detect active language slug ('th', 'en', 'vi', 'de', 'fr', 'zh').
	 *
	 * @param bool $prefer_frontend Prefer Polylang / site locale on frontend pages.
	 * @return string
	 */
	public static function get_lang( $prefer_frontend = false ) {
		$raw = '';

		if ( $prefer_frontend && ! is_admin() && function_exists( 'pll_current_language' ) ) {
			$pll = (string) pll_current_language( 'slug' );
			if ( '' !== $pll ) {
				$raw = $pll;
			}
		}

		if ( '' === $raw ) {
			if ( is_admin() && function_exists( 'get_user_locale' ) ) {
				$raw = (string) get_user_locale();
			} elseif ( function_exists( 'get_locale' ) ) {
				$raw = (string) get_locale();
			} elseif ( function_exists( 'get_user_locale' ) ) {
				$raw = (string) get_user_locale();
			}
		}

		$raw    = strtolower( trim( $raw ) );
		$prefix = substr( $raw, 0, 2 );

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
			$lang = self::get_lang( ! is_admin() );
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
	 * Return localized strings needed by `avatar-cropper.js`.
	 *
	 * @param string|null $lang Optional explicit language code.
	 * @return array<string,string>
	 */
	public static function get_js_strings( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_lang( ! is_admin() );
		}
		$keys = array(
			'modal_title',
			'zoom_label',
			'drag_hint',
			'shape_circle',
			'shape_square',
			'btn_apply_save',
			'btn_apply_crop',
			'btn_cancel',
			'btn_choose',
			'btn_remove',
			'confirm_remove',
			'saving',
			'saved_ok',
			'removed_ok',
			'err_not_image',
			'err_too_large',
			'err_load_failed',
			'err_save_failed',
			'copied',
			'migrating',
			'migrate_done',
		);
		$out = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::t( $k, $lang );
		}
		return $out;
	}

	/**
	 * Full 6-language UI dictionary.
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function get_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			// Header & Navigation
			'plugin_subtitle' => array(
				'th' => 'ระบบรูปโปรไฟล์ความเร็วสูง ครอปภาพอัจฉริยะ บีบอัด WebP อัตโนมัติ ปิด Gravatar 100% (PDPA/GDPR) พร้อม SVG ตัวอักษรย่อภาษาไทย',
				'en' => 'Zero-CDN local user avatars with interactive drag & zoom cropper, auto-WebP optimization, 100% Gravatar privacy shield, and Thai/CJK/Latin SVG initials.',
				'vi' => 'Ảnh đại diện cục bộ tốc độ cao, cắt & thu phóng trực quan, tối ưu WebP tự động, chặn Gravatar 100% và tạo chữ viết tắt SVG thông minh.',
				'de' => 'Lokale Benutzer-Avatare ohne CDN mit Drag-&-Zoom-Zuschneiden, automatischer WebP-Optimierung, 100 % Gravatar-Datenschutz (DSGVO) und SVG-Initialen.',
				'fr' => 'Avatars locaux sans CDN avec recadrage interactif, conversion WebP automatique, blocage Gravatar 100 % (RGPD) et initiales SVG intelligentes.',
				'zh' => '零外部 CDN 本地用户头像：支持拖拽缩放裁剪、自动转 WebP 优化、100% 屏蔽 Gravatar 隐私保护及中英泰智能 SVG 首字母头像。',
			),
			'tab_settings' => array(
				'th' => 'ตั้งค่า & ความเป็นส่วนตัว',
				'en' => 'Settings & Privacy',
				'vi' => 'Cài đặt & Quyền riêng tư',
				'de' => 'Einstellungen & Datenschutz',
				'fr' => 'Paramètres & Confidentialité',
				'zh' => '设置与隐私保护',
			),
			'tab_shortcodes' => array(
				'th' => 'Shortcodes & วิธีใช้งาน',
				'en' => 'Shortcodes & Usage Guide',
				'vi' => 'Shortcodes & Hướng dẫn',
				'de' => 'Shortcodes & Anleitung',
				'fr' => 'Shortcodes & Guide',
				'zh' => '短代码与使用指南',
			),
			'tab_migration' => array(
				'th' => 'ย้ายข้อมูล 1-Click (Migration)',
				'en' => '1-Click Migration',
				'vi' => 'Di chuyển 1-Click',
				'de' => '1-Klick-Migration',
				'fr' => 'Migration en 1 clic',
				'zh' => '一键迁移旧头像',
			),
			'btn_my_profile' => array(
				'th' => 'แก้ไขรูปโปรไฟล์ของฉัน',
				'en' => 'My Profile Avatar',
				'vi' => 'Ảnh hồ sơ của tôi',
				'de' => 'Mein Profilbild',
				'fr' => 'Mon avatar de profil',
				'zh' => '编辑我的头像',
			),
			'btn_suite_hub' => array(
				'th' => 'Gawao Suite',
				'en' => 'Gawao Suite',
				'vi' => 'Gawao Suite',
				'de' => 'Gawao Suite',
				'fr' => 'Gawao Suite',
				'zh' => 'Gawao Suite',
			),

			// Stats strip
			'stat_local_avatars' => array(
				'th' => 'สมาชิกที่มีรูปโปรไฟล์ WebP',
				'en' => 'Users with WebP Avatars',
				'vi' => 'Thành viên có ảnh WebP',
				'de' => 'Nutzer mit WebP-Avatar',
				'fr' => 'Utilisateurs avec avatar WebP',
				'zh' => '已启用 WebP 头像用户',
			),
			'stat_privacy_mode' => array(
				'th' => 'โหมดความเป็นส่วนตัว (Zero-CDN)',
				'en' => 'Gravatar Privacy Shield',
				'vi' => 'Chế độ chặn Gravatar',
				'de' => 'Gravatar-Schutz (Zero-CDN)',
				'fr' => 'Protection Gravatar (Zero-CDN)',
				'zh' => 'Gravatar 隐私屏蔽',
			),
			'stat_webp_engine' => array(
				'th' => 'เครื่องมือบีบอัดรูปภาพ',
				'en' => 'Image Optimizer Engine',
				'vi' => 'Bộ tối ưu hình ảnh',
				'de' => 'Bildoptimierungs-Engine',
				'fr' => 'Moteur de compression',
				'zh' => '图像压缩引擎',
			),
			'status_active_zero_cdn' => array(
				'th' => 'ปิด Gravatar 100%',
				'en' => '100% Blocked (Zero-CDN)',
				'vi' => 'Đã chặn 100%',
				'de' => '100 % Blockiert',
				'fr' => '100 % Bloqué',
				'zh' => '100% 已屏蔽',
			),
			'status_gravatar_allowed' => array(
				'th' => 'อนุญาต Gravatar',
				'en' => 'Gravatar Allowed',
				'vi' => 'Cho phép Gravatar',
				'de' => 'Gravatar erlaubt',
				'fr' => 'Gravatar autorisé',
				'zh' => '允许 Gravatar',
			),

			// Settings form
			'settings_saved' => array(
				'th' => 'บันทึกการตั้งค่า Gawao User Avatar เรียบร้อยแล้ว',
				'en' => 'Gawao User Avatar settings saved successfully.',
				'vi' => 'Đã lưu cài đặt Gawao User Avatar thành công.',
				'de' => 'Einstellungen für Gawao User Avatar wurden gespeichert.',
				'fr' => 'Paramètres Gawao User Avatar enregistrés avec succès.',
				'zh' => 'Gawao User Avatar 设置已成功保存。',
			),
			'card_privacy_title' => array(
				'th' => 'ความเป็นส่วนตัว & รูปโปรไฟล์เริ่มต้น (Fallback Avatar)',
				'en' => 'Privacy Shield & Fallback Avatar Style',
				'vi' => 'Quyền riêng tư & Ảnh đại diện mặc định',
				'de' => 'Datenschutz & Standard-Avatar',
				'fr' => 'Confidentialité & Avatar par défaut',
				'zh' => '隐私保护与默认头像样式',
			),
			'field_disable_gravatar' => array(
				'th' => 'ปิดการเชื่อมต่อ Gravatar 100% (Zero-CDN / PDPA & GDPR)',
				'en' => 'Disable Gravatar 100% (Zero-CDN Privacy Mode)',
				'vi' => 'Tắt Gravatar 100% (Chế độ bảo mật Zero-CDN)',
				'de' => 'Gravatar zu 100 % deaktivieren (Zero-CDN / DSGVO)',
				'fr' => 'Désactiver Gravatar à 100 % (Mode RGPD sans CDN)',
				'zh' => '100% 禁用 Gravatar（零外部请求隐私模式）',
			),
			'field_disable_gravatar_desc' => array(
				'th' => 'ป้องกันไม่ให้เบราว์เซอร์ส่ง Hash อีเมลและ IP ของผู้อ่านไปยังเซิร์ฟเวอร์ภายนอก (gravatar.com) ช่วยให้หน้าเว็บโหลดเร็วขึ้นและสอดคล้องกฎหมาย PDPA/GDPR 100%',
				'en' => 'Completely prevents external requests to gravatar.com. Protects visitor IP & email hashes (GDPR/PDPA compliant) and eliminates external DNS/TLS latency.',
				'vi' => 'Ngăn chặn hoàn toàn mọi kết nối tới gravatar.com, bảo vệ IP/email người đọc và tăng tốc tải trang.',
				'de' => 'Verhindert jegliche externen Anfragen an gravatar.com. Schützt Besucher-IPs (DSGVO-konform) und spart DNS-Ladezeit.',
				'fr' => 'Empêche toute requête externe vers gravatar.com. Protège les adresses IP (conforme RGPD) et accélère le chargement.',
				'zh' => '彻底阻止向 gravatar.com 发起外部请求，保护访客隐私并消除外部 DNS 延迟。',
			),
			'field_default_mode' => array(
				'th' => 'รูปแบบรูปเริ่มต้น (เมื่อผู้ใช้ยังไม่ได้อัปโหลดรูป)',
				'en' => 'Fallback Avatar Style (When user has no custom avatar)',
				'vi' => 'Kiểu ảnh mặc định (Khi chưa tải ảnh lên)',
				'de' => 'Fallback-Avatar-Stil (Ohne eigenes Profilbild)',
				'fr' => 'Style d’avatar par défaut (Sans image personnalisée)',
				'zh' => '默认头像样式（用户未上传自定义头像时）',
			),
			'mode_initials_title' => array(
				'th' => 'Smart SVG ตัวอักษรย่ออัจฉริยะ (แนะนำ — รองรับสระนำภาษาไทย / EN / CJK)',
				'en' => 'Smart SVG Initials (Recommended — Thai Leading-Vowel Aware / Latin / CJK)',
				'vi' => 'Chữ viết tắt SVG thông minh (Khuyên dùng — Hỗ trợ Tiếng Việt / Thái / EN / CJK)',
				'de' => 'Intelligente SVG-Initialen (Empfohlen — Latein / Thai / CJK)',
				'fr' => 'Initiales SVG intelligentes (Recommandé — Latin / Thaï / CJK)',
				'zh' => '智能 SVG 首字母头像（推荐 — 支持中文 / 英文 / 泰语前导元音识别）',
			),
			'mode_initials_desc' => array(
				'th' => 'สร้างภาพ SVG คมชัดสูงแบบ Inline อัตโนมัติ ข้ามสระนำภาษาไทย (เ แ โ ไ ใ) เช่น "กาเหว่า" → ก, "ไพฑูรย์" → พ, "ต้นกล้า" → ต, "John Doe" → JD และไอคอน Silhouette สำหรับผู้เยี่ยมชมทั่วไป',
				'en' => 'Generates crisp inline SVG data-URIs with deterministic colors. Skips Thai leading vowels (เ แ โ ไ ใ) so กาเหว่า → ก, ไพฑูรย์ → พ, ต้นกล้า → ต, John Doe → JD, and a clean silhouette for guests.',
				'vi' => 'Tạo SVG sắc nét với màu sắc tự động theo tên/email và biểu tượng bóng mờ cho khách.',
				'de' => 'Erzeugt gestochen scharfe Inline-SVGs mit konsistenten Farben sowie eine dezente Silhouette für Gäste.',
				'fr' => 'Génère des SVG inline nets avec couleurs déterministes et une silhouette élégante pour les invités.',
				'zh' => '自动生成高清内联 SVG 矢量头像，智能跳过泰语前导元音，支持中文单字、英文双首字母及访客剪影。',
			),
			'mode_custom_title' => array(
				'th' => 'รูปภาพแบรนด์เริ่มต้นที่กำหนดเอง (Custom Brand Avatar)',
				'en' => 'Custom Default Brand Avatar URL',
				'vi' => 'Ảnh mặc định tùy chỉnh của thương hiệu',
				'de' => 'Eigenes Standard-Markenbild (URL)',
				'fr' => 'Image de marque par défaut personnalisée',
				'zh' => '自定义品牌默认头像图片',
			),
			'mode_wp_default_title' => array(
				'th' => 'ไอคอนผู้ใช้มาตรฐาน (Silhouette / WordPress Default)',
				'en' => 'Subtle User Silhouette / WordPress Default',
				'vi' => 'Biểu tượng người dùng mặc định',
				'de' => 'Standard-Silhouette / WordPress-Standard',
				'fr' => 'Silhouette standard / Défaut WordPress',
				'zh' => '简约用户剪影 / WordPress 默认',
			),
			'live_preview_label' => array(
				'th' => 'ตัวอย่างการสกัดตัวอักษรย่ออัจฉริยะ (Live SVG Preview):',
				'en' => 'Live Smart SVG Initials Preview:',
				'vi' => 'Xem trước SVG chữ viết tắt trực tiếp:',
				'de' => 'Live-Vorschau der SVG-Initialen:',
				'fr' => 'Aperçu en direct des initiales SVG :',
				'zh' => '智能 SVG 首字母实时预览：',
			),
			'guest_label' => array(
				'th' => 'ผู้เยี่ยมชม (Guest)',
				'en' => 'Guest / Unknown',
				'vi' => 'Khách (Guest)',
				'de' => 'Gast / Unbekannt',
				'fr' => 'Invité / Inconnu',
				'zh' => '访客 (Guest)',
			),
			'field_custom_url' => array(
				'th' => 'URL รูปโปรไฟล์เริ่มต้นของเว็บ (ใช้เมื่อเลือก Custom Brand Avatar)',
				'en' => 'Custom Default Avatar Image URL',
				'vi' => 'URL ảnh đại diện mặc định tùy chỉnh',
				'de' => 'URL des eigenen Standard-Avatars',
				'fr' => 'URL de l’avatar par défaut personnalisé',
				'zh' => '自定义默认头像图片 URL',
			),
			'btn_upload_default' => array(
				'th' => 'อัปโหลดรูปเริ่มต้น',
				'en' => 'Upload Default Image',
				'vi' => 'Tải ảnh mặc định',
				'de' => 'Standardbild hochladen',
				'fr' => 'Téléverser une image',
				'zh' => '上传默认图片',
			),

			// Upload permissions card
			'card_permissions_title' => array(
				'th' => 'สิทธิ์การอัปโหลด ขนาดไฟล์ & ความเข้ากันได้',
				'en' => 'Upload Permissions, Limits & Compatibility',
				'vi' => 'Quyền tải lên, Giới hạn & Tương thích',
				'de' => 'Upload-Berechtigungen, Limits & Kompatibilität',
				'fr' => 'Permissions, Limites & Compatibilité',
				'zh' => '上传权限、大小限制与兼容性',
			),
			'field_allowed_roles' => array(
				'th' => 'กลุ่มผู้ใช้ (Roles) ที่อนุญาตให้อัปโหลดรูปโปรไฟล์ของตนเอง',
				'en' => 'User Roles Allowed to Upload Own Avatar',
				'vi' => 'Vai trò được phép tự tải ảnh đại diện',
				'de' => 'Benutzerrollen mit Berechtigung zum eigenen Avatar-Upload',
				'fr' => 'Rôles autorisés à téléverser leur propre avatar',
				'zh' => '允许自行上传头像的用户角色',
			),
			'field_max_size' => array(
				'th' => 'ขนาดไฟล์ต้นฉบับสูงสุดก่อนครอป (KB)',
				'en' => 'Max Source Image Upload Size (KB)',
				'vi' => 'Dung lượng ảnh gốc tối đa (KB)',
				'de' => 'Maximale Upload-Dateigröße (KB)',
				'fr' => 'Taille maximale du fichier source (Ko)',
				'zh' => '源文件最大上传大小 (KB)',
			),
			'field_max_size_desc' => array(
				'th' => 'ระบบจะครอปในเบราว์เซอร์และบีบอัดเป็นไฟล์ WebP ขนาด 512×512 และ 128×128 อัตโนมัติ (เหลือเพียง ~8–25 KB ต่อคน ไม่รก Media Library!)',
				'en' => 'Images are cropped client-side and auto-saved as crisp 512×512 & 128×128 WebP files in /uploads/gawao-avatars/ (~8–25 KB each, zero Media Library clutter!).',
				'vi' => 'Ảnh được cắt trên trình duyệt và lưu thành WebP 512×512 & 128×128 trong /uploads/gawao-avatars/, không làm rác Media Library.',
				'de' => 'Bilder werden im Browser zugeschnitten und als 512×512 & 128×128 WebP in /uploads/gawao-avatars/ gespeichert (kein Mediathek-Müll).',
				'fr' => 'Les images sont recadrées côté client et converties en WebP 512×512 & 128×128 dans /uploads/gawao-avatars/ sans encombrer la médiathèque.',
				'zh' => '图片在浏览器端完成裁剪，服务端自动生成 512×512 和 128×128 高清 WebP 文件，不污染媒体库！',
			),
			'field_legacy_shortcodes' => array(
				'th' => 'เปิดใช้งาน Shortcode เดิม `[avatar]` และ `[avatar_upload]` (แทนที่ One User Avatar ทันที)',
				'en' => 'Enable legacy `[avatar]` and `[avatar_upload]` shortcodes (Seamless One User Avatar drop-in replacement)',
				'vi' => 'Bật shortcode cũ `[avatar]` và `[avatar_upload]` (Tương thích One User Avatar)',
				'de' => 'Legacy-Shortcodes `[avatar]` und `[avatar_upload]` aktivieren (Nahtloser One User Avatar Ersatz)',
				'fr' => 'Activer les shortcodes hérités `[avatar]` et `[avatar_upload]` (Remplacement direct de One User Avatar)',
				'zh' => '启用兼容短代码 `[avatar]` 与 `[avatar_upload]`（无缝替代 One User Avatar）',
			),
			'btn_save_settings' => array(
				'th' => 'บันทึกการตั้งค่า',
				'en' => 'Save Settings',
				'vi' => 'Lưu cài đặt',
				'de' => 'Einstellungen speichern',
				'fr' => 'Enregistrer les modifications',
				'zh' => '保存设置',
			),

			// Shortcodes tab
			'sc_intro_title' => array(
				'th' => 'ใช้งานได้ทันทีทุกจุดใน WordPress + Shortcodes สำหรับหน้าเว็บ',
				'en' => 'Automatic Everywhere in WordPress + Frontend Shortcodes',
				'vi' => 'Tự động trên toàn bộ WordPress + Shortcode giao diện',
				'de' => 'Automatisch überall in WordPress + Frontend-Shortcodes',
				'fr' => 'Automatique partout dans WordPress + Shortcodes Frontend',
				'zh' => '全站自动生效 + 前端短代码指南',
			),
			'sc_intro_desc' => array(
				'th' => 'Gawao User Avatar เชื่อมต่อกับฟังก์ชันมาตรฐาน get_avatar() และ get_avatar_url() ของ WordPress โดยอัตโนมัติ แสดงผลครบทั้งกล่องผู้เขียน (Author Box), คอมเมนต์, Admin Bar, Gutenberg Blocks, REST API และ WooCommerce โดยไม่ต้องแก้โค้ดธีมแม้แต่บรรทัดเดียว',
				'en' => 'Gawao User Avatar hooks natively into WordPress core get_avatar() and get_avatar_url(). Custom WebP avatars and SVG initials work automatically in Author Boxes, Comments, Admin Bar, Gutenberg blocks, REST API, and WooCommerce with zero theme edits.',
				'vi' => 'Gawao User Avatar tích hợp trực tiếp vào get_avatar() và get_avatar_url() của WordPress mà không cần chỉnh sửa giao diện.',
				'de' => 'Gawao User Avatar integriert sich nativ in get_avatar() und get_avatar_url() — funktioniert in Autorenboxen, Kommentaren, Gutenberg, REST API und WooCommerce ohne Theme-Änderungen.',
				'fr' => 'Gawao User Avatar s’intègre nativement à get_avatar() et get_avatar_url() dans les boîtes auteur, commentaires, blocs Gutenberg, API REST et WooCommerce.',
				'zh' => 'Gawao User Avatar 原生接管 WordPress 的 get_avatar() 与 get_avatar_url()，无需修改主题即可在作者栏、评论区、古腾堡区块、REST API 与 WooCommerce 自动生效。',
			),
			'btn_copy' => array(
				'th' => 'คัดลอก',
				'en' => 'Copy',
				'vi' => 'Sao chép',
				'de' => 'Kopieren',
				'fr' => 'Copier',
				'zh' => '复制',
			),
			'copied' => array(
				'th' => 'คัดลอกแล้ว!',
				'en' => 'Copied!',
				'vi' => 'Đã chép!',
				'de' => 'Kopiert!',
				'fr' => 'Copié !',
				'zh' => '已复制！',
			),

			// Migration tab
			'mig_card_title' => array(
				'th' => 'ย้ายรูปโปรไฟล์จาก One User Avatar / WP User Avatar / Simple Local Avatars',
				'en' => '1-Click Migration from One User Avatar / WP User Avatar / Simple Local Avatars',
				'vi' => 'Di chuyển 1-Click từ One User Avatar / WP User Avatar / Simple Local Avatars',
				'de' => '1-Klick-Migration von One User Avatar / WP User Avatar / Simple Local Avatars',
				'fr' => 'Migration en 1 clic depuis One User Avatar / WP User Avatar / Simple Local Avatars',
				'zh' => '从 One User Avatar / WP User Avatar / Simple Local Avatars 一键迁移并转为 WebP',
			),
			'mig_card_desc' => array(
				'th' => 'สแกนฐานข้อมูล usermeta เพื่อค้นหารูปโปรไฟล์เดิมจากปลั๊กอินเก่า แล้วนำเข้าพร้อมย่อขนาดเป็นไฟล์ WebP 512×512 และ 128×128 ความเร็วสูงโดยไม่ลบไฟล์ต้นฉบับเดิมใน Media Library (ปลอดภัย 100%)',
				'en' => 'Scans usermeta for legacy `{prefix}user_avatar` and `simple_local_avatar` records, converts each user avatar into optimized 512×512 & 128×128 WebP files, and preserves your original Media Library attachments untouched.',
				'vi' => 'Quét usermeta tìm ảnh từ plugin cũ và chuyển đổi sang WebP 512×512 & 128×128 tối ưu mà vẫn giữ nguyên tệp gốc trong Media Library.',
				'de' => 'Durchsucht usermeta nach alten Avatar-Einträgen und konvertiert sie sicher in optimierte 512×512 & 128×128 WebP-Dateien.',
				'fr' => 'Analyse usermeta pour convertir les anciens avatars en fichiers WebP 512×512 & 128×128 optimisés sans supprimer vos médias originaux.',
				'zh' => '自动扫描数据库中的旧版头像记录，批量转换为 512×512 和 128×128 高速 WebP 头像，同时保留媒体库原图不丢失。',
			),
			'mig_found_legacy' => array(
				'th' => 'พบบัญชีผู้ใช้ที่มีรูปจากปลั๊กอินเดิมทั้งหมด',
				'en' => 'Users with legacy plugin avatars detected',
				'vi' => 'Người dùng có ảnh từ plugin cũ',
				'de' => 'Gefundene Nutzer mit Legacy-Avataren',
				'fr' => 'Utilisateurs avec anciens avatars détectés',
				'zh' => '检测到拥有旧插件头像的用户数',
			),
			'mig_pending_count' => array(
				'th' => 'รอนำเข้าและแปลงเป็น WebP',
				'en' => 'Pending WebP import & conversion',
				'vi' => 'Đang chờ chuyển sang WebP',
				'de' => 'Ausstehende WebP-Konvertierung',
				'fr' => 'En attente de conversion WebP',
				'zh' => '待导入并转换为 WebP',
			),
			'mig_already_done' => array(
				'th' => 'แปลงเป็น Gawao WebP แล้ว',
				'en' => 'Already using Gawao WebP avatar',
				'vi' => 'Đã dùng ảnh WebP của Gawao',
				'de' => 'Bereits auf Gawao WebP migriert',
				'fr' => 'Déjà convertis en WebP Gawao',
				'zh' => '已启用 Gawao WebP 头像',
			),
			'btn_migrate_now' => array(
				'th' => 'นำเข้า & แปลงเป็น WebP ทั้งหมดในคลิกเดียว',
				'en' => 'Import & Convert All to WebP (1-Click)',
				'vi' => 'Nhập & Chuyển tất cả sang WebP (1-Click)',
				'de' => 'Alle importieren & in WebP umwandeln (1-Klick)',
				'fr' => 'Tout importer & convertir en WebP (1 clic)',
				'zh' => '一键导入并全部转换为 WebP',
			),
			'btn_remigrate_all' => array(
				'th' => 'แปลงซ้ำทั้งหมดอีกครั้ง (Force Re-convert)',
				'en' => 'Re-import & Convert Legacy Avatars',
				'vi' => 'Nhập & chuyển đổi lại tất cả',
				'de' => 'Alle erneut importieren & konvertieren',
				'fr' => 'Réimporter & reconvertir les avatars',
				'zh' => '重新导入并转换旧头像',
			),
			'mig_none_needed' => array(
				'th' => 'ไม่พบรูปค้างจากปลั๊กอินเก่าในฐานข้อมูล หรือผู้ใช้ทั้งหมดใช้ระบบ Gawao User Avatar เรียบร้อยแล้ว!',
				'en' => 'No unmigrated legacy avatars found — your site is 100% clean and ready!',
				'vi' => 'Không có ảnh cũ nào cần chuyển đổi — trang web của bạn đã sẵn sàng 100%!',
				'de' => 'Keine offenen Legacy-Avatare gefunden — alles ist bereits auf dem neuesten Stand!',
				'fr' => 'Aucun ancien avatar en attente — votre site est 100 % prêt !',
				'zh' => '未发现待迁移的旧版头像，您的网站已 100% 就绪！',
			),
			'migrating' => array(
				'th' => 'กำลังนำเข้าและแปลงรูปเป็น WebP...',
				'en' => 'Importing & converting avatars to WebP...',
				'vi' => 'Đang nhập và chuyển đổi sang WebP...',
				'de' => 'Importiere & konvertiere in WebP...',
				'fr' => 'Importation et conversion en WebP...',
				'zh' => '正在导入并转换为 WebP...',
			),
			'migrate_done' => array(
				'th' => 'นำเข้าและแปลงไฟล์ WebP สำเร็จ!',
				'en' => 'Migration & WebP conversion completed!',
				'vi' => 'Đã hoàn tất chuyển đổi WebP!',
				'de' => 'Migration & WebP-Konvertierung abgeschlossen!',
				'fr' => 'Migration et conversion WebP terminées !',
				'zh' => '头像导入与 WebP 转换已完成！',
			),

			// Profile & Frontend Uploader + Cropper Modal
			'profile_section_title' => array(
				'th' => 'รูปโปรไฟล์ (Gawao User Avatar)',
				'en' => 'Profile Avatar (Gawao User Avatar)',
				'vi' => 'Ảnh đại diện (Gawao User Avatar)',
				'de' => 'Profilbild (Gawao User Avatar)',
				'fr' => 'Photo de profil (Gawao User Avatar)',
				'zh' => '个人头像 (Gawao User Avatar)',
			),
			'profile_field_label' => array(
				'th' => 'รูปโปรไฟล์ของคุณ',
				'en' => 'Custom Avatar',
				'vi' => 'Ảnh đại diện tùy chỉnh',
				'de' => 'Eigenes Profilbild',
				'fr' => 'Avatar personnalisé',
				'zh' => '自定义头像',
			),
			'badge_custom_webp' => array(
				'th' => 'รูปโปรไฟล์ WebP ความเร็วสูง',
				'en' => 'Custom WebP Avatar Active',
				'vi' => 'Đang dùng ảnh WebP tùy chỉnh',
				'de' => 'Eigener WebP-Avatar aktiv',
				'fr' => 'Avatar WebP personnalisé actif',
				'zh' => '已启用自定义 WebP 头像',
			),
			'badge_fallback_svg' => array(
				'th' => 'กำลังใช้รูปเริ่มต้นอัตโนมัติ (Fallback)',
				'en' => 'Using Automatic Fallback Avatar',
				'vi' => 'Đang dùng ảnh mặc định tự động',
				'de' => 'Automatischer Standard-Avatar aktiv',
				'fr' => 'Avatar par défaut automatique',
				'zh' => '当前使用自动默认头像',
			),
			'uploader_help' => array(
				'th' => 'รองรับไฟล์ JPG, PNG, WebP หรือ GIF — ลากจัดตำแหน่งและซูมครอปสี่เหลี่ยมจัตุรัสได้ทันที ระบบแปลงเป็น WebP (512×512 & 128×128) อัตโนมัติ',
				'en' => 'Supports JPG, PNG, WebP, or GIF — interactive drag & zoom square cropper automatically optimizes into 512×512 & 128×128 WebP.',
				'vi' => 'Hỗ trợ JPG, PNG, WebP, GIF — kéo & thu phóng khung vuông, tự động tối ưu thành WebP 512×512 & 128×128.',
				'de' => 'Unterstützt JPG, PNG, WebP oder GIF — interaktiver Quadrat-Zuschnitt mit automatischer 512×512 & 128×128 WebP-Optimierung.',
				'fr' => 'Formats JPG, PNG, WebP ou GIF — recadrage carré interactif et optimisation WebP 512×512 & 128×128 automatique.',
				'zh' => '支持 JPG、PNG、WebP 或 GIF — 拖拽与缩放正方形裁剪，自动优化为 512×512 与 128×128 WebP。',
			),
			'login_required' => array(
				'th' => 'กรุณาเข้าสู่ระบบเพื่อเปลี่ยนรูปโปรไฟล์ของคุณ',
				'en' => 'Please log in to upload or change your profile avatar.',
				'vi' => 'Vui lòng đăng nhập để thay đổi ảnh đại diện.',
				'de' => 'Bitte melden Sie sich an, um Ihr Profilbild zu ändern.',
				'fr' => 'Veuillez vous connecter pour modifier votre avatar.',
				'zh' => '请先登录以修改您的个人头像。',
			),
			'role_not_allowed' => array(
				'th' => 'ระดับสิทธิ์บัญชีของคุณไม่ได้รับอนุญาตให้อัปโหลดรูปโปรไฟล์',
				'en' => 'Your user role does not have permission to upload a custom avatar.',
				'vi' => 'Vai trò tài khoản của bạn không có quyền tải ảnh đại diện.',
				'de' => 'Ihre Benutzerrolle ist nicht zum Hochladen eines eigenen Profilbilds berechtigt.',
				'fr' => 'Votre rôle utilisateur n’est pas autorisé à téléverser un avatar.',
				'zh' => '您当前的用户角色无权上传自定义头像。',
			),
			'modal_title' => array(
				'th' => 'จัดตำแหน่งและครอปรูปโปรไฟล์',
				'en' => 'Crop & Adjust Profile Avatar',
				'vi' => 'Cắt & Căn chỉnh ảnh đại diện',
				'de' => 'Profilbild zuschneiden & anpassen',
				'fr' => 'Recadrer et ajuster l’avatar',
				'zh' => '裁剪与调整个人头像',
			),
			'zoom_label' => array(
				'th' => 'ซูมขยาย',
				'en' => 'Zoom',
				'vi' => 'Thu phóng',
				'de' => 'Zoom',
				'fr' => 'Zoom',
				'zh' => '缩放',
			),
			'drag_hint' => array(
				'th' => 'ลากรูปเพื่อจัดกึ่งกลางใบหน้า • เลื่อนแถบเพื่อซูม',
				'en' => 'Drag image to reposition • Use slider or scroll wheel to zoom',
				'vi' => 'Kéo ảnh để căn chỉnh • Dùng thanh trượt để thu phóng',
				'de' => 'Bild ziehen zum Positionieren • Regler oder Mausrad zum Zoomen',
				'fr' => 'Glissez l’image pour centrer • Utilisez le curseur pour zoomer',
				'zh' => '拖动图片调整位置 • 使用滑块或滚轮缩放',
			),
			'shape_circle' => array(
				'th' => 'กรอบวงกลม',
				'en' => 'Circle Guide',
				'vi' => 'Khung tròn',
				'de' => 'Kreis-Vorschau',
				'fr' => 'Aperçu rond',
				'zh' => '圆形参考线',
			),
			'shape_square' => array(
				'th' => 'กรอบสี่เหลี่ยม',
				'en' => 'Square Guide',
				'vi' => 'Khung vuông',
				'de' => 'Quadrat-Vorschau',
				'fr' => 'Aperçu carré',
				'zh' => '方形参考线',
			),
			'btn_choose' => array(
				'th' => 'เลือกรูปโปรไฟล์ใหม่',
				'en' => 'Choose New Image',
				'vi' => 'Chọn ảnh mới',
				'de' => 'Neues Bild wählen',
				'fr' => 'Choisir une image',
				'zh' => '选择新头像图片',
			),
			'btn_remove' => array(
				'th' => 'ลบรูปโปรไฟล์',
				'en' => 'Remove Avatar',
				'vi' => 'Xóa ảnh',
				'de' => ' Profilbild entfernen',
				'fr' => 'Supprimer l’avatar',
				'zh' => '移除自定义头像',
			),
			'btn_apply_save' => array(
				'th' => 'ครอป & บันทึกรูปโปรไฟล์',
				'en' => 'Crop & Save Avatar',
				'vi' => 'Cắt & Lưu ảnh đại diện',
				'de' => 'Zuschneiden & Speichern',
				'fr' => 'Recadrer & Enregistrer',
				'zh' => '裁剪并保存头像',
			),
			'btn_apply_crop' => array(
				'th' => 'ใช้รูปที่ครอปนี้',
				'en' => 'Apply Cropped Avatar',
				'vi' => 'Áp dụng ảnh đã cắt',
				'de' => 'Zuschnitt übernehmen',
				'fr' => 'Appliquer le recadrage',
				'zh' => '应用裁剪结果',
			),
			'btn_cancel' => array(
				'th' => 'ยกเลิก',
				'en' => 'Cancel',
				'vi' => 'Hủy',
				'de' => 'Abbrechen',
				'fr' => 'Annuler',
				'zh' => '取消',
			),
			'confirm_remove' => array(
				'th' => 'ต้องการลบรูปโปรไฟล์ปัจจุบัน และกลับไปใช้รูปเริ่มต้นอัตโนมัติใช่หรือไม่?',
				'en' => 'Remove your custom avatar and revert to the default avatar?',
				'vi' => 'Xóa ảnh đại diện hiện tại và quay về ảnh mặc định?',
				'de' => 'Eigenes Profilbild löschen und zum Standard-Avatar zurückkehren?',
				'fr' => 'Supprimer votre avatar personnalisé et revenir à l’avatar par défaut ?',
				'zh' => '确定要移除当前自定义头像并恢复默认头像吗？',
			),
			'saving' => array(
				'th' => 'กำลังบีบอัด WebP และบันทึก...',
				'en' => 'Optimizing WebP & saving...',
				'vi' => 'Đang tối ưu WebP & lưu...',
				'de' => 'Optimiere WebP & speichere...',
				'fr' => 'Optimisation WebP et enregistrement...',
				'zh' => '正在优化 WebP 并保存...',
			),
			'saved_ok' => array(
				'th' => 'อัปเดตรูปโปรไฟล์ WebP เรียบร้อยแล้ว!',
				'en' => 'Avatar updated and optimized to WebP!',
				'vi' => 'Đã cập nhật ảnh đại diện WebP thành công!',
				'de' => 'Profilbild erfolgreich als WebP gespeichert!',
				'fr' => 'Avatar mis à jour et optimisé en WebP !',
				'zh' => '头像已成功更新并优化为 WebP！',
			),
			'removed_ok' => array(
				'th' => 'ลบรูปโปรไฟล์เรียบร้อยแล้ว',
				'en' => 'Custom avatar removed.',
				'vi' => 'Đã xóa ảnh đại diện tùy chỉnh.',
				'de' => 'Eigenes Profilbild wurde entfernt.',
				'fr' => 'Avatar personnalisé supprimé.',
				'zh' => '自定义头像已移除。',
			),
			'err_not_image' => array(
				'th' => 'กรุณาเลือกไฟล์รูปภาพที่ถูกต้อง (JPG, PNG, WebP หรือ GIF)',
				'en' => 'Please select a valid image file (JPG, PNG, WebP, or GIF).',
				'vi' => 'Vui lòng chọn tệp hình ảnh hợp lệ (JPG, PNG, WebP, GIF).',
				'de' => 'Bitte wählen Sie eine gültige Bilddatei (JPG, PNG, WebP oder GIF).',
				'fr' => 'Veuillez sélectionner une image valide (JPG, PNG, WebP ou GIF).',
				'zh' => '请选择有效的图片文件（JPG、PNG、WebP 或 GIF）。',
			),
			'err_too_large' => array(
				'th' => 'ไฟล์รูปมีขนาดใหญ่เกินกำหนด กรุณาเลือกรูปที่มีขนาดไม่เกิน %s KB',
				'en' => 'Selected file exceeds the maximum allowed size (%s KB).',
				'vi' => 'Tệp vượt quá dung lượng tối đa cho phép (%s KB).',
				'de' => 'Die Datei überschreitet die maximale Größe (%s KB).',
				'fr' => 'Le fichier dépasse la taille maximale autorisée (%s Ko).',
				'zh' => '所选图片超过最大允许大小（%s KB）。',
			),
			'err_load_failed' => array(
				'th' => 'ไม่สามารถอ่านไฟล์รูปภาพนี้ได้ กรุณาลองไฟล์อื่น',
				'en' => 'Could not decode the selected image. Please try another file.',
				'vi' => 'Không thể đọc tệp ảnh này, vui lòng thử tệp khác.',
				'de' => 'Das Bild konnte nicht geladen werden. Bitte wählen Sie eine andere Datei.',
				'fr' => 'Impossible de lire cette image. Veuillez essayer un autre fichier.',
				'zh' => '无法读取该图片文件，请更换其他图片重试。',
			),
			'err_save_failed' => array(
				'th' => 'เกิดข้อผิดพลาดในการบันทึกรูปโปรไฟล์',
				'en' => 'Failed to save avatar. Please try again.',
				'vi' => 'Không thể lưu ảnh đại diện, vui lòng thử lại.',
				'de' => 'Fehler beim Speichern des Profilbilds.',
				'fr' => 'Échec de l’enregistrement de l’avatar.',
				'zh' => '保存头像失败，请稍后重试。',
			),
		);

		return $dict;
	}
}
