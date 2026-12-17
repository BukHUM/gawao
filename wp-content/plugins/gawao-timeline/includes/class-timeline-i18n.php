<?php
/**
 * Multilingual UI Helper (th, en, vi, de, fr, zh).
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Timeline_I18n {

	/**
	 * Detect 2-letter language code from user/site locale.
	 *
	 * @return string One of 'th', 'en', 'vi', 'de', 'fr', 'zh'.
	 */
	public static function get_lang() {
		$locale = function_exists( 'get_user_locale' ) && is_admin() ? get_user_locale() : get_locale();
		$short  = strtolower( substr( (string) $locale, 0, 2 ) );
		$valid  = array( 'th', 'en', 'vi', 'de', 'fr', 'zh' );
		return in_array( $short, $valid, true ) ? $short : 'en';
	}

	/**
	 * Translate a known UI key or return English fallback.
	 *
	 * @param string $en_or_key English default string or dictionary key.
	 * @param array  $overrides Optional inline per-language map e.g. array( 'th' => '...' ).
	 * @return string
	 */
	public static function t( $en_or_key, array $overrides = array() ) {
		$lang = self::get_lang();

		if ( ! empty( $overrides[ $lang ] ) ) {
			return $overrides[ $lang ];
		}

		$dict = self::get_dictionary();
		if ( isset( $dict[ $en_or_key ][ $lang ] ) ) {
			return $dict[ $en_or_key ][ $lang ];
		}
		if ( isset( $dict[ $en_or_key ]['en'] ) ) {
			return $dict[ $en_or_key ]['en'];
		}

		return $en_or_key;
	}

	/**
	 * Built-in dictionary covering th, en, vi, de, fr, zh.
	 *
	 * @return array
	 */
	private static function get_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			'Settings' => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
				'vi' => 'Cài đặt',
				'de' => 'Einstellungen',
				'fr' => 'Réglages',
				'zh' => '设置',
			),
			'subtitle' => array(
				'en' => 'Zero-bloat vertical, compact & horizontal timelines, product roadmaps, dynamic post timelines, and 1-click Cool Timeline migration.',
				'th' => 'สร้างไทม์ไลน์ประวัติองค์กร Product Roadmap และ Changelog ความเร็วสูง ไร้ jQuery/FontAwesome พร้อมย้ายข้อมูลจาก Cool Timeline ในคลิกเดียว',
				'vi' => 'Dòng thời gian dọc, gọn & ngang siêu nhẹ, lộ trình sản phẩm và chuyển đổi Cool Timeline chỉ với 1 cú nhấp.',
				'de' => 'Ultraschnelle vertikale, kompakte & horizontale Timelines, Produkt-Roadmaps und 1-Klick Cool Timeline Migration.',
				'fr' => 'Chronologies verticales, compactes et horizontales ultra-légères, feuilles de route et migration Cool Timeline en 1 clic.',
				'zh' => '零臃肿的垂直、紧凑与水平时间轴、产品路线图，支持一键从 Cool Timeline 迁移。',
			),
			'tab_builder' => array(
				'en' => 'Overview & Shortcode Builder',
				'th' => 'ภาพรวม & ตัวสร้าง Shortcode',
				'vi' => 'Tổng quan & Tạo Shortcode',
				'de' => 'Übersicht & Shortcode-Builder',
				'fr' => 'Aperçu & Générateur de Shortcode',
				'zh' => '概览与短代码生成器',
			),
			'tab_migrate' => array(
				'en' => '1-Click Cool Timeline Migration',
				'th' => 'ย้ายข้อมูลจาก Cool Timeline (1 คลิก)',
				'vi' => 'Chuyển từ Cool Timeline (1-Click)',
				'de' => '1-Klick Cool Timeline Migration',
				'fr' => 'Migration Cool Timeline en 1 clic',
				'zh' => '一键迁移 Cool Timeline',
			),
			'add_story' => array(
				'en' => 'Add Timeline Story',
				'th' => 'เพิ่มเรื่องราวในไทม์ไลน์',
				'vi' => 'Thêm mục Timeline',
				'de' => 'Eintrag hinzufügen',
				'fr' => 'Ajouter un événement',
				'zh' => '添加时间轴条目',
			),
			'manage_stories' => array(
				'en' => 'All Stories',
				'th' => 'เรื่องราวทั้งหมด',
				'vi' => 'Tất cả mục',
				'de' => 'Alle Einträge',
				'fr' => 'Tous les événements',
				'zh' => '所有条目',
			),
			'manage_groups' => array(
				'en' => 'Timeline Groups',
				'th' => 'กลุ่มไทม์ไลน์',
				'vi' => 'Nhóm Timeline',
				'de' => 'Timeline-Gruppen',
				'fr' => 'Groupes de chronologie',
				'zh' => '时间轴分组',
			),
			'insert_demo' => array(
				'en' => 'Insert Sample Roadmap (4 Demo Items)',
				'th' => 'สร้างตัวอย่าง Roadmap ทดสอบทันที (4 รายการ)',
				'vi' => 'Chèn Roadmap mẫu (4 mục demo)',
				'de' => 'Beispiel-Roadmap einfügen (4 Einträge)',
				'fr' => 'Insérer une feuille de route démo (4 éléments)',
				'zh' => '插入示例路线图（4 个演示条目）',
			),
			'stat_stories' => array(
				'en' => 'Published Stories',
				'th' => 'เรื่องราวที่เผยแพร่แล้ว',
				'vi' => 'Mục đã xuất bản',
				'de' => 'Veröffentlichte Einträge',
				'fr' => 'Événements publiés',
				'zh' => '已发布条目',
			),
			'stat_groups' => array(
				'en' => 'Timeline Groups',
				'th' => 'กลุ่มไทม์ไลน์แยกอิสระ',
				'vi' => 'Nhóm Timeline',
				'de' => 'Timeline-Gruppen',
				'fr' => 'Groupes actifs',
				'zh' => '时间轴分组数',
			),
			'stat_footprint' => array(
				'en' => 'Frontend Footprint',
				'th' => 'ขนาดไฟล์หน้าเว็บ (CSS+JS)',
				'vi' => 'Dung lượng Frontend',
				'de' => 'Frontend-Größe',
				'fr' => 'Poids Frontend',
				'zh' => '前端资源体积',
			),
			'stat_ctl' => array(
				'en' => 'Cool Timeline Stories Found',
				'th' => 'ข้อมูลจาก Cool Timeline ที่พบ',
				'vi' => 'Mục Cool Timeline tìm thấy',
				'de' => 'Gefundene Cool Timeline Einträge',
				'fr' => 'Entrées Cool Timeline détectées',
				'zh' => '检测到的 Cool Timeline 条目',
			),
			'copy_shortcode' => array(
				'en' => 'Copy Shortcode',
				'th' => 'คัดลอก Shortcode',
				'vi' => 'Sao chép Shortcode',
				'de' => 'Shortcode kopieren',
				'fr' => 'Copier le Shortcode',
				'zh' => '复制短代码',
			),
			'copied' => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
				'vi' => 'Đã sao chép!',
				'de' => 'Kopiert!',
				'fr' => 'Copié !',
				'zh' => '已复制！',
			),
			'filter_all' => array(
				'en' => 'All',
				'th' => 'ทั้งหมด',
				'vi' => 'Tất cả',
				'de' => 'Alle',
				'fr' => 'Tout',
				'zh' => '全部',
			),
			'status_completed' => array(
				'en' => 'Completed',
				'th' => 'เสร็จสมบูรณ์',
				'vi' => 'Hoàn thành',
				'de' => 'Abgeschlossen',
				'fr' => 'Terminé',
				'zh' => '已完成',
			),
			'status_in_progress' => array(
				'en' => 'In Progress',
				'th' => 'กำลังดำเนินการ',
				'vi' => 'Đang thực hiện',
				'de' => 'In Arbeit',
				'fr' => 'En cours',
				'zh' => '进行中',
			),
			'status_planned' => array(
				'en' => 'Planned',
				'th' => 'แผนงานถัดไป',
				'vi' => 'Dự kiến',
				'de' => 'Geplant',
				'fr' => 'Planifié',
				'zh' => '计划中',
			),
			'read_more' => array(
				'en' => 'Read More',
				'th' => 'อ่านเพิ่มเติม',
				'vi' => 'Xem thêm',
				'de' => 'Weiterlesen',
				'fr' => 'Lire la suite',
				'zh' => '阅读更多',
			),
			'jump_to' => array(
				'en' => 'Milestones',
				'th' => 'ข้ามไปยังช่วงเวลา',
				'vi' => 'Cột mốc',
				'de' => 'Meilensteine',
				'fr' => 'Jalons',
				'zh' => '快速跳转',
			),
			'no_items' => array(
				'en' => 'No timeline stories found yet.',
				'th' => 'ยังไม่มีรายการไทม์ไลน์ในกลุ่มนี้',
				'vi' => 'Chưa có mục dòng thời gian nào.',
				'de' => 'Noch keine Timeline-Einträge gefunden.',
				'fr' => 'Aucun événement trouvé pour cette chronologie.',
				'zh' => '暂无时间轴内容。',
			),
		);

		return $dict;
	}
}
