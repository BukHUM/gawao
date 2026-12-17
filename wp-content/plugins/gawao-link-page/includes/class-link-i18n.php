<?php
/**
 * Gawao Link Page — Multilingual UI Dictionary (th, en, vi, de, fr, zh)
 *
 * Detects active Polylang language on frontend or WordPress user locale in wp-admin.
 *
 * @package Gawao_Link_Page
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Link_I18n {

	/**
	 * Supported language codes.
	 *
	 * @var string[]
	 */
	const SUPPORTED = array( 'th', 'en', 'vi', 'de', 'fr', 'zh' );

	/**
	 * Detect active 2-letter language code.
	 *
	 * @return string
	 */
	public static function get_lang() {
		if ( ! is_admin() && function_exists( 'pll_current_language' ) ) {
			$pll = pll_current_language( 'slug' );
			if ( is_string( $pll ) && '' !== $pll ) {
				$short = strtolower( substr( $pll, 0, 2 ) );
				if ( in_array( $short, self::SUPPORTED, true ) ) {
					return $short;
				}
			}
		}

		$locale = is_admin() && function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
		$short  = strtolower( substr( (string) $locale, 0, 2 ) );

		if ( in_array( $short, self::SUPPORTED, true ) ) {
			return $short;
		}

		return 'en';
	}

	/**
	 * Translate a UI key into the active language (th, en, vi, de, fr, zh) with English fallback.
	 *
	 * @param string $key     Dictionary key.
	 * @param string $default Optional fallback text.
	 * @return string
	 */
	public static function t( $key, $default = '' ) {
		$lang = self::get_lang();
		$dict = self::get_dictionary();

		if ( isset( $dict[ $key ][ $lang ] ) && '' !== $dict[ $key ][ $lang ] ) {
			return $dict[ $key ][ $lang ];
		}
		if ( isset( $dict[ $key ]['en'] ) && '' !== $dict[ $key ]['en'] ) {
			return $dict[ $key ]['en'];
		}

		return '' !== $default ? $default : $key;
	}

	/**
	 * Full 6-language UI dictionary.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			'plugin_title'       => array(
				'en' => 'Gawao Link Page',
				'th' => 'Gawao Link Page ระบบจัดการลิงก์ & Bio',
				'vi' => 'Gawao Link Page — Danh bạ liên kết & Bio',
				'de' => 'Gawao Link Page — Linkverzeichnis & Bio',
				'fr' => 'Gawao Link Page — Annuaire de liens & Bio',
				'zh' => 'Gawao Link Page 链接目录与个人主页',
			),
			'plugin_subtitle'    => array(
				'en' => 'Resource Directory, Link-in-Bio Hub, Async Local WebP Previews, Broken Link Health Checker & Privacy-First Click Analytics.',
				'th' => 'ระบบคลังรวมลิงก์คุณภาพ หน้า Link-in-Bio ดึงภาพตัวอย่างเว็บเป็น WebP อัตโนมัติ ตรวจลิงก์เสีย และนับยอดคลิกแบบไม่ใช้คุกกี้',
				'vi' => 'Danh bạ tài nguyên, trang Link-in-Bio, chụp ảnh WebP tự động, kiểm tra liên kết hỏng & thống kê lượt nhấp bảo mật.',
				'de' => 'Ressourcenverzeichnis, Link-in-Bio-Hub, lokale WebP-Vorschauen, Broken-Link-Checker & datenschutzfreundliche Klick-Analyse.',
				'fr' => 'Annuaire de ressources, page Link-in-Bio, aperçus WebP locaux, vérificateur de liens brisés & statistiques sans cookies.',
				'zh' => '资源导航目录、Link-in-Bio 主页、本地 WebP 网页截图自动抓取、死链检测与无 Cookie 点击统计。',
			),
			'tab_overview'       => array(
				'en' => 'Analytics & Links Overview',
				'th' => 'ภาพรวม & สถิติคลิก',
				'vi' => 'Tổng quan & Thống kê',
				'de' => 'Statistiken & Übersicht',
				'fr' => 'Aperçu & Statistiques',
				'zh' => '数据概览与链接统计',
			),
			'tab_bio'            => array(
				'en' => 'Link-in-Bio Settings',
				'th' => 'ตั้งค่าหน้า Link-in-Bio',
				'vi' => 'Cài đặt Link-in-Bio',
				'de' => 'Link-in-Bio Einstellungen',
				'fr' => 'Paramètres Link-in-Bio',
				'zh' => 'Link-in-Bio 设置',
			),
			'tab_shortcodes'     => array(
				'en' => 'Shortcode Builder',
				'th' => 'สร้าง Shortcode',
				'vi' => 'Trình tạo Shortcode',
				'de' => 'Shortcode-Generator',
				'fr' => 'Générateur de Shortcode',
				'zh' => '短代码生成器',
			),
			'tab_migration'      => array(
				'en' => '1-Click Migration',
				'th' => 'ย้ายข้อมูลใน 1 คลิก',
				'vi' => 'Di chuyển 1-Click',
				'de' => '1-Klick-Migration',
				'fr' => 'Migration en 1 clic',
				'zh' => '一键迁移导入',
			),
			'kpi_total_links'    => array(
				'en' => 'Published Links',
				'th' => 'ลิงก์ที่เผยแพร่ทั้งหมด',
				'vi' => 'Liên kết đang hoạt động',
				'de' => 'Veröffentlichte Links',
				'fr' => 'Liens publiés',
				'zh' => '已发布链接',
			),
			'kpi_clicks_7d'      => array(
				'en' => '7-Day Clicks',
				'th' => 'ยอดคลิก 7 วันล่าสุด',
				'vi' => 'Lượt nhấp 7 ngày',
				'de' => 'Klicks (7 Tage)',
				'fr' => 'Clics (7 jours)',
				'zh' => '近 7 天点击',
			),
			'kpi_clicks_30d'     => array(
				'en' => '30-Day Clicks',
				'th' => 'ยอดคลิก 30 วันล่าสุด',
				'vi' => 'Lượt nhấp 30 ngày',
				'de' => 'Klicks (30 Tage)',
				'fr' => 'Clics (30 jours)',
				'zh' => '近 30 天点击',
			),
			'kpi_broken_links'   => array(
				'en' => 'Broken Links',
				'th' => 'ลิงก์เสียที่ตรวจพบ',
				'vi' => 'Liên kết hỏng',
				'de' => 'Defekte Links',
				'fr' => 'Liens brisés',
				'zh' => '异常/死链数',
			),
			'btn_add_link'       => array(
				'en' => 'Add New Link',
				'th' => 'เพิ่มลิงก์ใหม่',
				'vi' => 'Thêm liên kết mới',
				'de' => 'Neuen Link hinzufügen',
				'fr' => 'Ajouter un lien',
				'zh' => '添加新链接',
			),
			'btn_all_links'      => array(
				'en' => 'Manage All Links',
				'th' => 'จัดการลิงก์ทั้งหมด',
				'vi' => 'Quản lý tất cả liên kết',
				'de' => 'Alle Links verwalten',
				'fr' => 'Gérer tous les liens',
				'zh' => '管理所有链接',
			),
			'btn_categories'     => array(
				'en' => 'Categories',
				'th' => 'หมวดหมู่ลิงก์',
				'vi' => 'Danh mục',
				'de' => 'Kategorien',
				'fr' => 'Catégories',
				'zh' => '链接分类',
			),
			'btn_check_health'   => array(
				'en' => 'Check Broken Links Now',
				'th' => 'ตรวจเช็กลิงก์เสียทันที',
				'vi' => 'Kiểm tra liên kết hỏng ngay',
				'de' => 'Defekte Links jetzt prüfen',
				'fr' => 'Vérifier les liens brisés',
				'zh' => '立即检测死链',
			),
			'search_placeholder' => array(
				'en' => 'Search links, tools, or resources...',
				'th' => 'ค้นหาลิงก์ เครื่องมือ หรือเว็บไซต์...',
				'vi' => 'Tìm kiếm liên kết, công cụ hoặc tài nguyên...',
				'de' => 'Links, Tools oder Ressourcen durchsuchen...',
				'fr' => 'Rechercher des liens, outils ou ressources...',
				'zh' => '搜索链接、工具或资源...',
			),
			'filter_all'         => array(
				'en' => 'All',
				'th' => 'ทั้งหมด',
				'vi' => 'Tất cả',
				'de' => 'Alle',
				'fr' => 'Tous',
				'zh' => '全部',
			),
			'no_results'         => array(
				'en' => 'No matching links found.',
				'th' => 'ไม่พบลิงก์ที่ตรงกับการค้นหา',
				'vi' => 'Không tìm thấy liên kết phù hợp.',
				'de' => 'Keine passenden Links gefunden.',
				'fr' => 'Aucun lien correspondant trouvé.',
				'zh' => '未找到匹配的链接。',
			),
			'default_cta'        => array(
				'en' => 'Visit Site',
				'th' => 'ไปยังเว็บไซต์',
				'vi' => 'Truy cập',
				'de' => 'Webseite öffnen',
				'fr' => 'Visiter le site',
				'zh' => '访问网站',
			),
			'featured_label'     => array(
				'en' => 'Featured',
				'th' => 'แนะนำพิเศษ',
				'vi' => 'Nổi bật',
				'de' => 'Empfohlen',
				'fr' => 'À la une',
				'zh' => '精选推荐',
			),
			'copied'             => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
				'vi' => 'Đã sao chép!',
				'de' => 'Kopiert!',
				'fr' => 'Copié !',
				'zh' => '已复制！',
			),
			'copy'               => array(
				'en' => 'Copy',
				'th' => 'คัดลอก',
				'vi' => 'Sao chép',
				'de' => 'Kopieren',
				'fr' => 'Copier',
				'zh' => '复制',
			),
			'working'            => array(
				'en' => 'Working...',
				'th' => 'กำลังดำเนินการ...',
				'vi' => 'Đang xử lý...',
				'de' => 'Wird ausgeführt...',
				'fr' => 'Traitement en cours...',
				'zh' => '正在处理...',
			),
			'fetch_btn'          => array(
				'en' => 'Auto-Fetch Info & WebP Screenshot',
				'th' => 'ดึงข้อมูลเว็บ & ภาพตัวอย่าง WebP อัตโนมัติ',
				'vi' => 'Tự động lấy thông tin & ảnh WebP',
				'de' => 'Infos & WebP-Screenshot abrufen',
				'fr' => 'Récupérer infos & capture WebP',
				'zh' => '自动抓取网站信息与 WebP 截图',
			),
			'save_settings'      => array(
				'en' => 'Save Settings',
				'th' => 'บันทึกการตั้งค่า',
				'vi' => 'Lưu cài đặt',
				'de' => 'Einstellungen speichern',
				'fr' => 'Enregistrer les paramètres',
				'zh' => '保存设置',
			),
			'saved_ok'           => array(
				'en' => 'Settings saved successfully.',
				'th' => 'บันทึกการตั้งค่าเรียบร้อยแล้ว',
				'vi' => 'Đã lưu cài đặt thành công.',
				'de' => 'Einstellungen erfolgreich gespeichert.',
				'fr' => 'Paramètres enregistrés avec succès.',
				'zh' => '设置已成功保存。',
			),
		);

		return $dict;
	}
}
