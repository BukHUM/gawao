<?php
/**
 * Gawao Web Tools — 6-Language Dictionary & Tool Metadata Registry
 *
 * Supports: th (Thai), en (English), vi (Vietnamese), de (German),
 * fr (French), zh (Traditional Chinese — Taiwan terminology).
 *
 * @package Gawao_Web_Tools
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_I18n {

	/**
	 * Normalize tool ID aliases to canonical slugs.
	 *
	 * @param string $raw Raw shortcode id attribute.
	 * @return string
	 */
	public static function normalize_tool_id( $raw ) {
		$id      = sanitize_title( trim( $raw ) );
		$aliases = array(
			'screen-tester'              => 'screen-hardware-tester',
			'dead-pixel'                 => 'screen-hardware-tester',
			'vram-calculator'            => 'llm-vram-calculator',
			'llm-vram'                   => 'llm-vram-calculator',
			'nas-raid'                   => 'nas-raid-calculator',
			'nas-raid-tco-calculator'    => 'nas-raid-calculator',
			'csv-fixer'                  => 'csv-utf8-fixer',
			'csv-utf8-bom-fixer'         => 'csv-utf8-fixer',
			'privacy-qr'                 => 'privacy-image-qr',
			'privacy-image-qr-studio'    => 'privacy-image-qr',
			'server-config'              => 'server-config-builder',
			'server-config-cron-builder' => 'server-config-builder',
			'monitor-ppi'                => 'monitor-ppi-scaling',
			'ppi-calculator'             => 'monitor-ppi-scaling',
			'ai-cost'                    => 'ai-cost-calculator',
			'ai-cost-tco-calculator'     => 'ai-cost-calculator',
			'excel-formula'              => 'excel-formula-helper',
			'excel-formula-translator'   => 'excel-formula-helper',
			'subnet-calculator'          => 'subnet-cidr-calculator',
			'wireguard-allowedips'       => 'subnet-cidr-calculator',
			'dns-checker'                => 'dns-propagation-checker',
			'dnschecker'                 => 'dns-propagation-checker',
			'dns-lookup'                 => 'dns-propagation-checker',
			'pdf-tools'                  => 'pdf-toolkit',
			'pdf-merge'                  => 'pdf-toolkit',
			'pdf-merge-split'            => 'pdf-toolkit',
			'pdf-watermark'              => 'pdf-watermark-sign',
			'id-card-watermark'          => 'pdf-watermark-sign',
		);
		if ( isset( $aliases[ $id ] ) ) {
			return $aliases[ $id ];
		}
		$map = self::get_tool_script_map();
		return isset( $map[ $id ] ) ? $id : '';
	}

	/**
	 * Map Live Reference Matrix / Radar slugs to their published Polylang Page IDs across 6 languages.
	 *
	 * @return array<string,array<string,int>>
	 */
	public static function get_live_matrix_page_map() {
		return array(
			'critical-cve-patch-radar' => array(
				'th' => 115361,
				'en' => 115363,
				'vi' => 115365,
				'de' => 115367,
				'fr' => 115369,
				'zh' => 115371,
			),
			'ai-pricing-quota-matrix'  => array(
				'th' => 115360,
				'en' => 115362,
				'vi' => 115364,
				'de' => 115366,
				'fr' => 115368,
				'zh' => 115370,
			),
		);
	}

	/**
	 * Return all canonical catalog item IDs (10 JS tools + 2 Live Reference Radars/Matrices).
	 *
	 * @return string[]
	 */
	public static function get_all_catalog_ids() {
		return array_merge(
			array_keys( self::get_tool_script_map() ),
			array_keys( self::get_live_matrix_page_map() )
		);
	}

	/**
	 * Map canonical tool ID to its isolated JavaScript module filename.
	 *
	 * @return array<string,string>
	 */
	public static function get_tool_script_map() {
		return array(
			'screen-hardware-tester' => 'tool-screen-hardware.js',
			'llm-vram-calculator'    => 'tool-llm-vram.js',
			'nas-raid-calculator'    => 'tool-nas-raid.js',
			'csv-utf8-fixer'         => 'tool-csv-fixer.js',
			'privacy-image-qr'       => 'tool-privacy-qr.js',
			'server-config-builder'  => 'tool-server-config.js',
			'monitor-ppi-scaling'    => 'tool-monitor-ppi.js',
			'ai-cost-calculator'     => 'tool-ai-cost.js',
			'excel-formula-helper'    => 'tool-excel-formula.js',
			'subnet-cidr-calculator'  => 'tool-subnet-cidr.js',
			'dns-propagation-checker' => 'tool-dns-checker.js',
			'pdf-toolkit'             => 'tool-pdf-toolkit.js',
			'pdf-watermark-sign'      => 'tool-pdf-watermark.js',
		);
	}

	/**
	 * Map category key to unified color accent and icon key (shared across Filter tabs & Card top-right badges).
	 *
	 * @param string $category Category slug.
	 * @return array{accent:string,icon:string}
	 */
	public static function get_category_theme( $category ) {
		$themes = array(
			'all'      => array(
				'accent' => 'blue',
				'icon'   => 'grid',
			),
			'hardware' => array(
				'accent' => 'blue',
				'icon'   => 'monitor',
			),
			'ai'       => array(
				'accent' => 'purple',
				'icon'   => 'sparkles',
			),
			'office'   => array(
				'accent' => 'emerald',
				'icon'   => 'shield',
			),
			'linux'    => array(
				'accent' => 'amber',
				'icon'   => 'terminal',
			),
		);
		return isset( $themes[ $category ] ) ? $themes[ $category ] : $themes['all'];
	}

	/**
	 * Detect active Polylang / WordPress language slug across the 6 supported languages.
	 *
	 * @return string One of th, en, vi, de, fr, zh.
	 */
	public static function get_active_lang() {
		$supported = array( 'th', 'en', 'vi', 'de', 'fr', 'zh' );

		if ( function_exists( 'gawao_get_active_lang_slug' ) ) {
			$g = strtolower( (string) gawao_get_active_lang_slug() );
			if ( in_array( $g, $supported, true ) ) {
				return $g;
			}
		}

		if ( function_exists( 'pll_current_language' ) ) {
			$pll = strtolower( (string) pll_current_language( 'slug' ) );
			if ( '' !== $pll ) {
				$short = substr( $pll, 0, 2 );
				if ( in_array( $short, $supported, true ) ) {
					return $short;
				}
			}
		}

		$locale = strtolower( substr( (string) get_locale(), 0, 2 ) );
		return in_array( $locale, $supported, true ) ? $locale : 'en';
	}

	/**
	 * Return BCP-47 locale code for Intl formatting & Schema inLanguage.
	 *
	 * @param string $lang Language slug.
	 * @return string
	 */
	public static function get_bcp47_locale( $lang ) {
		$map = array(
			'th' => 'th-TH',
			'en' => 'en-US',
			'vi' => 'vi-VN',
			'de' => 'de-DE',
			'fr' => 'fr-FR',
			'zh' => 'zh-TW',
		);
		return isset( $map[ $lang ] ) ? $map[ $lang ] : 'en-US';
	}

	/**
	 * Return expected Hub URL slug per language (used as fallback if page lookup by shortcode misses).
	 *
	 * @param string $lang Language slug.
	 * @return string
	 */
	public static function get_hub_url( $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::get_active_lang();
		}

		static $cache = array();
		if ( isset( $cache[ $lang ] ) ) {
			return $cache[ $lang ];
		}

		$args = array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			's'              => '[gawao_tools_hub',
			'no_found_rows'  => true,
		);
		if ( function_exists( 'pll_current_language' ) ) {
			$args['lang'] = $lang;
		}
		$pages = get_posts( $args );
		if ( ! empty( $pages ) ) {
			$url            = get_permalink( $pages[0]->ID );
			$cache[ $lang ] = $url ? $url : home_url( '/tools/' );
			return $cache[ $lang ];
		}

		$paths = array(
			'th' => '/tools/',
			'en' => '/en/web-tools/',
			'vi' => '/vi/cong-cu/',
			'de' => '/de/online-tools/',
			'fr' => '/fr/outils/',
			'zh' => '/zh/online-tools-tw/',
		);
		$rel            = isset( $paths[ $lang ] ) ? $paths[ $lang ] : '/tools/';
		$cache[ $lang ] = home_url( $rel );
		return $cache[ $lang ];
	}

	/**
	 * Resolve actual published permalink for a specific tool ID in the active language.
	 *
	 * @param string $tool_id Canonical tool ID.
	 * @param string $lang    Language slug.
	 * @return string
	 */
	public static function get_tool_permalink( $tool_id, $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::get_active_lang();
		}

		$matrix_pages = self::get_live_matrix_page_map();
		if ( isset( $matrix_pages[ $tool_id ] ) ) {
			$pid   = 0;
			$th_id = $matrix_pages[ $tool_id ]['th'];
			if ( function_exists( 'pll_get_post' ) ) {
				$tr = (int) pll_get_post( $th_id, $lang );
				if ( $tr > 0 ) {
					$pid = $tr;
				}
			}
			if ( ! $pid && isset( $matrix_pages[ $tool_id ][ $lang ] ) ) {
				$pid = (int) $matrix_pages[ $tool_id ][ $lang ];
			}
			if ( $pid > 0 && 'publish' === get_post_status( $pid ) ) {
				$u = get_permalink( $pid );
				if ( $u ) {
					return $u;
				}
			}
			return rtrim( self::get_hub_url( $lang ), '/' ) . '/' . $tool_id . '/';
		}

		static $url_map = array();
		if ( ! isset( $url_map[ $lang ] ) ) {
			$url_map[ $lang ] = array();
			$args             = array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 60,
				's'              => '[gawao_tool',
				'no_found_rows'  => true,
			);
			if ( function_exists( 'pll_current_language' ) ) {
				$args['lang'] = $lang;
			}
			$pages = get_posts( $args );
			foreach ( $pages as $p ) {
				if ( preg_match( '/\[gawao_tool\b[^\]]*id=["\']?([a-z0-9_-]+)/i', $p->post_content, $m ) ) {
					$cid = self::normalize_tool_id( $m[1] );
					if ( '' !== $cid && ! isset( $url_map[ $lang ][ $cid ] ) ) {
						$url_map[ $lang ][ $cid ] = get_permalink( $p->ID );
					}
				}
			}
		}

		if ( ! empty( $url_map[ $lang ][ $tool_id ] ) ) {
			return $url_map[ $lang ][ $tool_id ];
		}

		$prefixes = array(
			'th' => '/',
			'en' => '/en/',
			'vi' => '/vi/',
			'de' => '/de/',
			'fr' => '/fr/',
			'zh' => '/zh/',
		);
		$pfx = isset( $prefixes[ $lang ] ) ? $prefixes[ $lang ] : '/';
		return home_url( $pfx . $tool_id . '/' );
	}

	/**
	 * Global UI shell labels for template, breadcrumb, hub filters, and privacy badges.
	 *
	 * @param string $lang Language slug.
	 * @return array<string,string>
	 */
	public static function get_ui_labels( $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::get_active_lang();
		}

		$dict = array(
			'th' => array(
				'home'             => 'หน้าแรก',
				'hub_bc'           => 'เครื่องมือออนไลน์',
				'hub_title'        => 'เครื่องมือออนไลน์',
				'hub_subtitle'     => 'คำนวณสเปกฮาร์ดแวร์ เช็กหน้าจอ แก้ไฟล์เอกสาร และสร้างไฟล์ตั้งค่าเซิร์ฟเวอร์ ประมวลผลบนเบราว์เซอร์โดยไม่ส่งไฟล์ออกจากเครื่อง',
				'hub_search_ph'    => 'ค้นหาเครื่องมือ เช่น VRAM, NAS, CSV...',
				'cat_all'          => 'ทั้งหมด',
				'cat_hardware'     => 'แกดเจ็ต & ฮาร์ดแวร์',
				'cat_ai'           => 'AI & LLM',
				'cat_office'       => 'ออฟฟิศ & ความเป็นส่วนตัว',
				'cat_linux'        => 'Linux & เซิร์ฟเวอร์',
				'open_tool'        => 'เปิดใช้งาน',
				'featured_label'   => 'แนะนำ',
				'tool_disabled'    => 'เครื่องมือนี้ปิดปรับปรุงชั่วคราว สามารถเลือกใช้เครื่องมืออื่นได้จากหน้ารวมเครื่องมือออนไลน์',
				'filter_by_cat'    => 'กรองเฉพาะหมวด: %s',
				'reset_filter'     => 'แสดงเครื่องมือทั้งหมด',
				'privacy_badge'    => 'ประมวลผลในเบราว์เซอร์ 100% · ข้อมูลไม่ส่งขึ้นเซิร์ฟเวอร์',
				'free_dl_cta'      => 'ดูหมวดแจกฟรี (Themes, Plugins & Cheat Sheets)',
				'quick_ai_matrix'  => 'ตารางเทียบราคา AI ล่าสุด',
				'quick_cve_radar'  => 'เรดาร์ช่องโหว่ความปลอดภัย CVE',
				'quick_free_dl'    => 'ดาวน์โหลดฟรี & Cheat Sheets',
				'more_tools'       => 'เครื่องมือออนไลน์อื่นๆ ที่น่าสนใจ',
				'all_tools_btn'    => 'ดูเครื่องมือทั้งหมด',
				'no_match'         => 'ไม่พบเครื่องมือที่ตรงกับคำค้นหาหรือหมวดที่เลือก',
				'guide_heading'    => 'คู่มือการใช้งานและคำถามที่พบบ่อย',
				'guide_eyebrow'    => 'หลักการทำงานและวิธีใช้',
				'rel_eyebrow'      => 'บทความเจาะลึกที่เกี่ยวข้อง',
				'faq_heading'      => 'คำถามที่พบบ่อย',
				'faq_expand_all'   => 'เปิดอ่านทั้งหมด',
				'faq_collapse_all' => 'ย่อเก็บทั้งหมด',
			),
			'en' => array(
				'home'             => 'Home',
				'hub_bc'           => 'Web Tools',
				'hub_title'        => 'Online Tools & Utilities',
				'hub_subtitle'     => 'Browser-based hardware testers, AI/NAS calculators, CSV encoding fixers, EXIF cleaners, and server config generators. Files stay on your device.',
				'hub_search_ph'    => 'Search tools (VRAM, NAS, CSV)...',
				'cat_all'          => 'All',
				'cat_hardware'     => 'Hardware & Gadgets',
				'cat_ai'           => 'AI & Local LLM',
				'cat_office'       => 'Office & Privacy',
				'cat_linux'        => 'Linux & Server',
				'open_tool'        => 'Open',
				'featured_label'   => 'Featured',
				'tool_disabled'    => 'This tool is temporarily unavailable. Browse all active tools in our directory.',
				'filter_by_cat'    => 'Filter category: %s',
				'reset_filter'     => 'Show All Tools',
				'privacy_badge'    => '100% Client-Side Processing · Zero Server Upload',
				'free_dl_cta'      => 'Browse Free Downloads (Themes, Plugins & Cheat Sheets)',
				'quick_ai_matrix'  => 'Live AI Pricing Matrix',
				'quick_cve_radar'  => 'Critical CVE Patch Radar',
				'quick_free_dl'    => 'Free Downloads & Cheat Sheets',
				'more_tools'       => 'More Free Online Tools',
				'all_tools_btn'    => 'All Web Tools',
				'no_match'         => 'No tools match your current filter or search query.',
				'guide_heading'    => 'How It Works & FAQ',
				'guide_eyebrow'    => 'How It Works',
				'rel_eyebrow'      => 'Related In-Depth Guide',
				'faq_heading'      => 'Frequently Asked Questions',
				'faq_expand_all'   => 'Expand all',
				'faq_collapse_all' => 'Collapse all',
			),
			'vi' => array(
				'home'             => 'Trang chủ',
				'hub_bc'           => 'Công cụ Web',
				'hub_title'        => 'Công cụ trực tuyến',
				'hub_subtitle'     => 'Kiểm tra màn hình & bàn phím, tính VRAM AI, tính NAS RAID, sửa lỗi font CSV Excel, xóa GPS ảnh và tạo cấu hình Linux trực tiếp trên trình duyệt.',
				'hub_search_ph'    => 'Tìm công cụ (VRAM, NAS, CSV)...',
				'cat_all'          => 'Tất cả',
				'cat_hardware'     => 'Phần cứng & Thiết bị',
				'cat_ai'           => 'AI & LLM cục bộ',
				'cat_office'       => 'Văn phòng & Bảo mật',
				'cat_linux'        => 'Linux & Máy chủ',
				'open_tool'        => 'Mở',
				'featured_label'   => 'Đề xuất',
				'tool_disabled'    => 'Công cụ này đang tạm ngưng bảo trì. Vui lòng xem các công cụ khác trong danh mục.',
				'filter_by_cat'    => 'Lọc theo danh mục: %s',
				'reset_filter'     => 'Xem tất cả công cụ',
				'privacy_badge'    => '100% Xử lý tại trình duyệt · Dữ liệu không gửi lên máy chủ',
				'free_dl_cta'      => 'Xem mục Tải miễn phí (Themes, Plugins & Cheat Sheets)',
				'quick_ai_matrix'  => 'Bảng giá AI mới nhất',
				'quick_cve_radar'  => 'Radar lỗ hổng bảo mật CVE',
				'quick_free_dl'    => 'Tải miễn phí & Cheat Sheets',
				'more_tools'       => 'Các công cụ trực tuyến khác',
				'all_tools_btn'    => 'Tất cả công cụ',
				'no_match'         => 'Không tìm thấy công cụ phù hợp với bộ lọc hiện tại.',
				'guide_heading'    => 'Hướng dẫn sử dụng & Câu hỏi thường gặp',
				'guide_eyebrow'    => 'Nguyên lý & Cách sử dụng',
				'rel_eyebrow'      => 'Bài viết chuyên sâu liên quan',
				'faq_heading'      => 'Câu hỏi thường gặp',
				'faq_expand_all'   => 'Mở tất cả',
				'faq_collapse_all' => 'Thu gọn',
			),
			'de' => array(
				'home'             => 'Startseite',
				'hub_bc'           => 'Online-Tools',
				'hub_title'        => 'Online-Werkzeuge & Rechner',
				'hub_subtitle'     => 'Monitor- & Tastatur-Tester, KI-VRAM- & NAS-RAID-Rechner, Excel-CSV-Konverter, EXIF-Reiniger und Linux-Generatoren. Lokal im Browser ohne Datei-Upload.',
				'hub_search_ph'    => 'Tools suchen (VRAM, NAS, CSV)...',
				'cat_all'          => 'Alle',
				'cat_hardware'     => 'Hardware & Gadgets',
				'cat_ai'           => 'KI & Lokale LLMs',
				'cat_office'       => 'Office & Datenschutz',
				'cat_linux'        => 'Linux & Server',
				'open_tool'        => 'Öffnen',
				'featured_label'   => 'Empfohlen',
				'tool_disabled'    => 'Dieses Werkzeug ist vorübergehend deaktiviert. Alle aktiven Tools finden Sie in der Übersicht.',
				'filter_by_cat'    => 'Kategorie filtern: %s',
				'reset_filter'     => 'Alle Tools anzeigen',
				'privacy_badge'    => '100 % lokal im Browser berechnet · Kein Server-Upload (DSGVO-freundlich)',
				'free_dl_cta'      => 'Gratis-Downloads entdecken (Themes, Plugins & Cheat-Sheets)',
				'quick_ai_matrix'  => 'KI-Preisvergleich Live',
				'quick_cve_radar'  => 'Kritischer CVE-Patch-Radar',
				'quick_free_dl'    => 'Gratis-Downloads & Cheat-Sheets',
				'more_tools'       => 'Weitere kostenlose Online-Tools',
				'all_tools_btn'    => 'Alle Online-Tools',
				'no_match'         => 'Keine passenden Tools für diese Auswahl gefunden.',
				'guide_heading'    => 'Anleitung & Häufige Fragen',
				'guide_eyebrow'    => 'Funktionsweise & Hinweise',
				'rel_eyebrow'      => 'Weiterführender Ratgeber',
				'faq_heading'      => 'Häufig gestellte Fragen',
				'faq_expand_all'   => 'Alle öffnen',
				'faq_collapse_all' => 'Alle schließen',
			),
			'fr' => array(
				'home'             => 'Accueil',
				'hub_bc'           => 'Outils Web',
				'hub_title'        => 'Outils & Calculateurs en ligne',
				'hub_subtitle'     => 'Testeurs d’écran et clavier, calculateurs VRAM IA et NAS RAID, correcteur CSV Excel, nettoyeur EXIF photo et générateurs Linux exécutés localement.',
				'hub_search_ph'    => 'Rechercher (VRAM, NAS, CSV)...',
				'cat_all'          => 'Tous',
				'cat_hardware'     => 'Matériel & Écrans',
				'cat_ai'           => 'IA & LLM local',
				'cat_office'       => 'Bureautique & Vie privée',
				'cat_linux'        => 'Linux & Serveur',
				'open_tool'        => 'Ouvrir',
				'featured_label'   => 'Recommandé',
				'tool_disabled'    => 'Cet outil est temporairement indisponible. Consultez tous nos outils actifs sur la page principale.',
				'filter_by_cat'    => 'Filtrer la catégorie : %s',
				'reset_filter'     => 'Afficher tous les outils',
				'privacy_badge'    => '100 % exécuté dans votre navigateur · Aucun transfert serveur',
				'free_dl_cta'      => 'Voir les Téléchargements gratuits (Thèmes, Extensions & Fiches)',
				'quick_ai_matrix'  => 'Comparatif Prix IA Live',
				'quick_cve_radar'  => 'Radar de failles CVE',
				'quick_free_dl'    => 'Téléchargements & Fiches Mémo',
				'more_tools'       => 'Autres outils en ligne gratuits',
				'all_tools_btn'    => 'Tous les outils',
				'no_match'         => 'Aucun outil ne correspond à ce filtre ou cette recherche.',
				'guide_heading'    => 'Guide d’utilisation & FAQ',
				'guide_eyebrow'    => 'Fonctionnement & Conseils',
				'rel_eyebrow'      => 'Guide complet associé',
				'faq_heading'      => 'Questions fréquentes',
				'faq_expand_all'   => 'Tout déplier',
				'faq_collapse_all' => 'Tout replier',
			),
			'zh' => array(
				'home'             => '首頁',
				'hub_bc'           => '線上工具',
				'hub_title'        => '線上工具與試算器',
				'hub_subtitle'     => '螢幕與鍵盤檢測、本機 AI 模型 VRAM 與 NAS RAID 容量試算、Excel CSV 亂碼修復、照片定位清除與伺服器設定產生器，全程於瀏覽器本機處理。',
				'hub_search_ph'    => '搜尋工具（VRAM、NAS、CSV）...',
				'cat_all'          => '全部',
				'cat_hardware'     => '硬體與螢幕檢測',
				'cat_ai'           => 'AI 與本機模型',
				'cat_office'       => '辦公文件與隱私',
				'cat_linux'        => 'Linux 與伺服器',
				'open_tool'        => '開啟',
				'featured_label'   => '推薦',
				'tool_disabled'    => '此工具目前暫停開放，請返回線上工具總覽選用其他工具。',
				'filter_by_cat'    => '篩選分類：%s',
				'reset_filter'     => '顯示全部工具',
				'privacy_badge'    => '100% 瀏覽器本機端處理 · 檔案與資料不會上傳至伺服器',
				'free_dl_cta'      => '前往免費下載專區 (佈景主題、外掛與速查表)',
				'quick_ai_matrix'  => 'AI 訂閱與 API 價格表',
				'quick_cve_radar'  => '重大資安漏洞修補雷達',
				'quick_free_dl'    => '免費資源與高清速查表',
				'more_tools'       => '更多實用線上工具',
				'all_tools_btn'    => '查看全部工具',
				'no_match'         => '找不到符合目前分類或搜尋字詞的工具。',
				'guide_heading'    => '使用教學與常見問題',
				'guide_eyebrow'    => '運作原理與使用說明',
				'rel_eyebrow'      => '相關深度教學文章',
				'faq_heading'      => '常見問題解答',
				'faq_expand_all'   => '展開全部',
				'faq_collapse_all' => '收合全部',
			),
		);

		return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['en'];
	}

	/**
	 * Shared JS runtime notifications & strings localized into `window.GawaoWTConfig`.
	 *
	 * @param string $lang Language slug.
	 * @return array<string,string>
	 */
	public static function get_js_strings( $lang = '' ) {
		if ( '' === $lang ) {
			$lang = self::get_active_lang();
		}

		$dict = array(
			'th' => array(
				'copied'         => 'คัดลอกเรียบร้อยแล้ว!',
				'copy_fail'      => 'คัดลอกไม่สำเร็จ กรุณาคลุมดำเพื่อคัดลอก',
				'downloaded'     => 'ดาวน์โหลดไฟล์เรียบร้อยแล้ว',
				'exit_fs_hint'   => 'คลิกซ้าย / Space = เปลี่ยนสี · กด ESC = ออกจากโหมดเต็มจอ',
				'chatter_warn'   => 'พบอาการปุ่มเบิ้ล (Chatter < 35 ms):',
				'chatter_ok'     => 'ปกติ (ยังไม่พบปุ่มเบิ้ล)',
				'fit_fast'       => 'รันบน GPU ได้ 100% (เร็วมาก)',
				'fit_partial'    => 'VRAM ไม่พอเต็ม 100% (ต้องแบ่งรันบน CPU/RAM ช้าลง)',
				'fit_no'         => 'หน่วยความจำไม่พอ (แนะนำลดขนาดโมเดลหรือใช้ Q4_K_M)',
				'gps_found'      => 'พบพิกัด GPS ฝังอยู่ในภาพ! แนะนำให้ล้างออกก่อนแชร์',
				'exif_found'     => 'พบข้อมูลกล้อง/EXIF ฝังอยู่ในไฟล์ภาพ (ไม่พบพิกัด GPS)',
				'exif_clean'     => 'ไม่พบข้อมูล EXIF/GPS ฝังอยู่ในไฟล์นี้',
				'saved_pct'      => 'ลดขนาดลง',
				'increased_pct'  => 'ขนาดเพิ่มขึ้น',
				'cron_invalid'   => 'รูปแบบ Crontab ไม่ถูกต้อง (ต้องมี 5 ช่อง: นาที ชั่วโมง วันที่ เดือน วันในสัปดาห์)',
				'cron_every_min' => 'ทำงานทุกๆ นาที',
			),
			'en' => array(
				'copied'         => 'Copied to clipboard!',
				'copy_fail'      => 'Copy failed — please select and copy manually.',
				'downloaded'     => 'File downloaded!',
				'exit_fs_hint'   => 'Click / Space = Next pattern · Press ESC = Exit fullscreen',
				'chatter_warn'   => 'Key chatter (< 35 ms double-bounce) detected:',
				'chatter_ok'     => 'Healthy (0 chatter events detected)',
				'fit_fast'       => '100% GPU Offload (Full Speed)',
				'fit_partial'    => 'Partial CPU/RAM Offload (Slower generation)',
				'fit_no'         => 'Insufficient Memory (Choose smaller model or Q4_K_M)',
				'gps_found'      => 'GPS coordinates detected inside image! Strip before sharing.',
				'exif_found'     => 'Camera EXIF metadata detected (No GPS coordinates).',
				'exif_clean'     => 'Clean — no EXIF/GPS metadata found.',
				'saved_pct'      => 'Saved',
				'increased_pct'  => 'Size +',
				'cron_invalid'   => 'Invalid crontab syntax (expected 5 fields: min hour day month weekday).',
				'cron_every_min' => 'Runs every single minute',
			),
			'vi' => array(
				'copied'         => 'Đã sao chép vào bộ nhớ tạm!',
				'copy_fail'      => 'Không thể tự sao chép, vui lòng bôi đen để chép.',
				'downloaded'     => 'Đã tải tệp xuống!',
				'exit_fs_hint'   => 'Nhấp chuột / Space = Đổi màu · Nhấn ESC = Thoát toàn màn hình',
				'chatter_warn'   => 'Phát hiện lỗi double-click phím (< 35 ms):',
				'chatter_ok'     => 'Tốt (Không phát hiện phím bị lặp)',
				'fit_fast'       => 'Chạy 100% trên GPU (Tốc độ tối đa)',
				'fit_partial'    => 'Tràn VRAM — phải chia sang CPU/RAM (Chậm hơn)',
				'fit_no'         => 'Không đủ bộ nhớ (Hãy giảm tham số hoặc chọn Q4_K_M)',
				'gps_found'      => 'Phát hiện tọa độ GPS trong ảnh! Nên xóa trước khi đăng.',
				'exif_found'     => 'Có dữ liệu máy ảnh EXIF (Không có tọa độ GPS).',
				'exif_clean'     => 'Sạch — không có dữ liệu EXIF/GPS.',
				'saved_pct'      => 'Giảm được',
				'increased_pct'  => 'Tăng',
				'cron_invalid'   => 'Cú pháp Crontab không hợp lệ (cần đúng 5 trường: phút giờ ngày tháng thứ).',
				'cron_every_min' => 'Chạy mỗi phút một lần',
			),
			'de' => array(
				'copied'         => 'In die Zwischenablage kopiert!',
				'copy_fail'      => 'Kopieren fehlgeschlagen – bitte manuell markieren.',
				'downloaded'     => 'Datei heruntergeladen!',
				'exit_fs_hint'   => 'Klick / Leertaste = Nächste Farbe · ESC = Vollbild beenden',
				'chatter_warn'   => 'Tastenprellen (Chatter < 35 ms) erkannt:',
				'chatter_ok'     => 'Einwandfrei (Kein Tastenprellen erkannt)',
				'fit_fast'       => '100 % GPU-Ausführung (Maximale Geschwindigkeit)',
				'fit_partial'    => 'Teilweiser CPU/RAM-Offload (Deutlich langsamer)',
				'fit_no'         => 'Zu wenig Speicher (Kleineres Modell oder Q4_K_M wählen)',
				'gps_found'      => 'GPS-Standortdaten im Bild gefunden! Vor dem Teilen entfernen.',
				'exif_found'     => 'Kamera-EXIF-Daten gefunden (Keine GPS-Koordinaten).',
				'exif_clean'     => 'Sauber – keine EXIF/GPS-Metadaten vorhanden.',
				'saved_pct'      => 'Ersparnis',
				'increased_pct'  => 'Größer um',
				'cron_invalid'   => 'Ungültiger Crontab-Ausdruck (5 Felder erforderlich: Min Std Tag Mon Wochentag).',
				'cron_every_min' => 'Wird jede Minute ausgeführt',
			),
			'fr' => array(
				'copied'         => 'Copié dans le presse-papiers !',
				'copy_fail'      => 'Échec de la copie — veuillez sélectionner manuellement.',
				'downloaded'     => 'Fichier téléchargé !',
				'exit_fs_hint'   => 'Clic / Espace = Couleur suivante · Échap = Quitter le plein écran',
				'chatter_warn'   => 'Rebond de touche (< 35 ms) détecté :',
				'chatter_ok'     => 'Normal (Aucun rebond détecté)',
				'fit_fast'       => '100 % sur GPU (Vitesse maximale)',
				'fit_partial'    => 'Débordement CPU/RAM partiel (Génération ralentie)',
				'fit_no'         => 'Mémoire insuffisante (Choisissez un modèle plus compact ou Q4_K_M)',
				'gps_found'      => 'Coordonnées GPS détectées dans l’image ! Supprimez-les avant partage.',
				'exif_found'     => 'Métadonnées appareil EXIF détectées (Sans GPS).',
				'exif_clean'     => 'Propre — aucune métadonnée EXIF/GPS trouvée.',
				'saved_pct'      => 'Gain de',
				'increased_pct'  => 'Taille +',
				'cron_invalid'   => 'Syntaxe crontab invalide (5 champs attendus : min heure jour mois jour_semaine).',
				'cron_every_min' => 'S’exécute chaque minute',
			),
			'zh' => array(
				'copied'         => '已複製到剪貼簿！',
				'copy_fail'      => '無法自動複製，請手動選取複製。',
				'downloaded'     => '檔案已下載完成！',
				'exit_fs_hint'   => '點擊滑鼠 / 空白鍵 = 切換測試色 · 按 ESC = 離開全螢幕',
				'chatter_warn'   => '偵測到按鍵連點異常 (< 35 ms)：',
				'chatter_ok'     => '正常（未偵測到按鍵連點）',
				'fit_fast'       => '100% GPU 顯示記憶體載入（全速推論）',
				'fit_partial'    => '顯示記憶體不足，需部分卸載至 CPU/RAM（速度較慢）',
				'fit_no'         => '記憶體容量不足（建議改選較小參數模型或 Q4_K_M 量化）',
				'gps_found'      => '照片內含 GPS 拍攝座標！建議清除後再上傳分享。',
				'exif_found'     => '偵測到相機 EXIF 拍攝資訊（無 GPS 座標）。',
				'exif_clean'     => '乾淨 — 未偵測到 EXIF 或 GPS 隱藏資訊。',
				'saved_pct'      => '檔案縮小',
				'increased_pct'  => '檔案增加',
				'cron_invalid'   => 'Crontab 語法錯誤（需包含 5 個欄位：分 時 日 月 星期）。',
				'cron_every_min' => '每分鐘執行一次',
			),
		);

		return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['en'];
	}

	/**
	 * Complete catalog of all 10 Gawao Web Tools with crisp 1-line card titles,
	 * 3 quick capability chips, unified category color theme, and top-right category badge
	 * strictly aligned with the Hub Filter buttons.
	 *
	 * @param string $lang             Language slug.
	 * @param bool   $include_disabled Whether to include tools disabled in WP Admin (for Admin table).
	 * @return array<string,array<string,mixed>>
	 */
	public static function get_tools_catalog( $lang = '', $include_disabled = false ) {
		if ( '' === $lang ) {
			$lang = self::get_active_lang();
		}

		$ui       = self::get_ui_labels( $lang );
		$settings = class_exists( 'Gawao_WT_Admin' ) ? Gawao_WT_Admin::get_settings() : array(
			'disabled_tools' => array(),
			'featured_tools' => array(),
			'tool_order'     => array(),
		);

		$base = array(
			'screen-hardware-tester' => array(
				'category' => 'hardware',
				'icon'     => 'monitor',
				'keywords' => 'dead pixel monitor screen refresh rate hz fps keyboard chatter test เช็กจอ จุดเดดพิกเซล คีย์บอร์ด 螢幕亮暗點 鍵盤',
				'th'       => array(
					'name'  => 'เช็กหน้าจอ, วัดค่า Hz & คีย์บอร์ด',
					'chips' => array( 'Dead Pixel', 'วัด Hz จริง', 'เช็กปุ่มเบิ้ล' ),
					'desc'  => 'เปิดสีเต็มจอตรวจจุดเสียและแสงรั่ว วัดอัตรารีเฟรชเรต (Hz) เรียลไทม์ พร้อมตรวจปุ่มคีย์บอร์ดค้างหรือเบิ้ล (< 35 ms)',
				),
				'en'       => array(
					'name'  => 'Screen, Refresh Rate & Keyboard Test',
					'chips' => array( 'Dead Pixel', 'Live Hz Graph', 'Key Chatter' ),
					'desc'  => 'Fullscreen dead-pixel & banding inspector, real-time Hz frame-pacing graph, and N-key rollover / key-chatter detector.',
				),
				'vi'       => array(
					'name'  => 'Test màn hình, tần số Hz & bàn phím',
					'chips' => array( 'Điểm chết', 'Đo Hz thực', 'Test lặp phím' ),
					'desc'  => 'Bật màu toàn màn hình tìm điểm chết/hở sáng, đo tần số quét Hz thực tế và phát hiện lỗi kẹt hoặc lặp phím (< 35 ms).',
				),
				'de'       => array(
					'name'  => 'Monitor-, Hz- & Tastatur-Tester',
					'chips' => array( 'Pixelfehler', 'Echtzeit-Hz', 'Tastenprellen' ),
					'desc'  => 'Vollbild-Pixelfehler- & Banding-Test, Echtzeit-Hz-Messung sowie Tastatur-Rollover- und Prell-Detektor (< 35 ms).',
				),
				'fr'       => array(
					'name'  => 'Test écran, fréquence Hz & clavier',
					'chips' => array( 'Pixels morts', 'Hz en direct', 'Rebond touches' ),
					'desc'  => 'Inspection plein écran des pixels morts, mesure en direct des Hz réels et détection de touches défectueuses ou rebonds (< 35 ms).',
				),
				'zh'       => array(
					'name'  => '螢幕亮暗點、Hz 更新率與鍵盤檢測',
					'chips' => array( '全螢幕驗機', '真實 Hz 偵測', '按鍵連點測試' ),
					'desc'  => '全螢幕純色與漸層檢查面板亮暗點、即時量測螢幕更新率 (Hz) 與幀率穩定度，並偵測機械鍵盤連點 (< 35 ms) 與按鍵衝突。',
				),
			),
			'llm-vram-calculator' => array(
				'category' => 'ai',
				'icon'     => 'cpu',
				'keywords' => 'ollama llm vram gpu unified memory llama qwen deepseek gemma quantization q4_k_m tok/s คำนวณการ์ดจอ รัน ai',
				'th'       => array(
					'name'  => 'คำนวณสเปก VRAM รัน Local AI',
					'chips' => array( 'Ollama / GGUF', 'VRAM + KV', 'ความเร็ว tok/s' ),
					'desc'  => 'เช็กขนาด VRAM + KV Cache ที่ต้องใช้รัน Llama, Qwen, DeepSeek, Gemma พร้อมประเมินความเร็ว tok/s และคำสั่งรัน Ollama',
				),
				'en'       => array(
					'name'  => 'Local AI & LLM VRAM Calculator',
					'chips' => array( 'Ollama / GGUF', 'VRAM + KV', 'tok/s Speed' ),
					'desc'  => 'Calculate exact model weights + KV cache VRAM for Llama, Qwen, DeepSeek & Gemma across GGUF quantizations with tok/s estimates.',
				),
				'vi'       => array(
					'name'  => 'Tính VRAM & RAM chạy AI cục bộ',
					'chips' => array( 'Ollama / GGUF', 'VRAM + KV', 'Tốc độ tok/s' ),
					'desc'  => 'Ước tính chính xác VRAM + KV Cache cho Llama, Qwen, DeepSeek, Gemma theo chuẩn lượng tử hóa Q4_K_M/Q8 kèm tốc độ tok/s.',
				),
				'de'       => array(
					'name'  => 'Lokale KI & LLM VRAM-Rechner',
					'chips' => array( 'Ollama / GGUF', 'VRAM + KV', 'tok/s-Tempo' ),
					'desc'  => 'Berechnet Modellgewicht + KV-Cache-Speicherbedarf für Llama, Qwen, DeepSeek & Gemma nach Quantisierung inkl. tok/s-Schätzung.',
				),
				'fr'       => array(
					'name'  => 'Calculateur VRAM IA Locale (LLM)',
					'chips' => array( 'Ollama / GGUF', 'VRAM + KV', 'Vitesse tok/s' ),
					'desc'  => 'Calculez la VRAM requise (poids + cache KV) pour Llama, Qwen, DeepSeek et Gemma selon la quantification GGUF avec estimation tok/s.',
				),
				'zh'       => array(
					'name'  => '本機 AI 模型 VRAM 與速度試算',
					'chips' => array( 'Ollama / GGUF', '記憶體估算', '推論速度 tok/s' ),
					'desc'  => '精準計算 Llama、Qwen、DeepSeek、Gemma 在各種量化與 Context 長度下所需的 GPU VRAM / Mac 統一記憶體與預估 tok/s 速度。',
				),
			),
			'nas-raid-calculator' => array(
				'category' => 'hardware',
				'icon'     => 'harddrive',
				'keywords' => 'nas raid synology shr shr-2 qnap raid 1 5 6 10 hdd capacity power cost tco คำนวณพื้นที่ nas ค่าไฟ',
				'th'       => array(
					'name'  => 'คำนวณพื้นที่ NAS RAID & ค่าไฟ',
					'chips' => array( 'Synology SHR', 'RAID 1/5/6/10', 'ค่าไฟ 3 ปี' ),
					'desc'  => 'จัดสเปกฮาร์ดดิสก์คละขนาดสูงสุด 8 ลูก เทียบพื้นที่ใช้งานจริงระหว่าง Synology SHR กับ RAID 0/1/5/6/10 พร้อมคำนวณค่าไฟเปิด 24 ชม.',
				),
				'en'       => array(
					'name'  => 'NAS RAID / SHR & Power Calculator',
					'chips' => array( 'Synology SHR', 'RAID 1/5/6/10', '3-Yr Power Cost' ),
					'desc'  => 'Mix up to 8 drives to compare usable TB/TiB, parity protection, and wasted space across Synology SHR vs RAID 1/5/6/10 plus 24/7 power cost.',
				),
				'vi'       => array(
					'name'  => 'Tính dung lượng NAS RAID & tiền điện',
					'chips' => array( 'Synology SHR', 'RAID 1/5/6/10', 'Điện 3 năm' ),
					'desc'  => 'Mô phỏng tối đa 8 ổ cứng khác dung lượng, so sánh dung lượng thực tế giữa Synology SHR và RAID 1/5/6/10 cùng tiền điện chạy 24/7.',
				),
				'de'       => array(
					'name'  => 'NAS-RAID / SHR & Stromrechner',
					'chips' => array( 'Synology SHR', 'RAID 1/5/6/10', '3J-Stromkosten' ),
					'desc'  => 'Bis zu 8 Festplatten kombinieren: Nutzbare Kapazität (TB/TiB) bei Synology SHR vs. RAID 1/5/6/10 sowie 3-Jahres-Stromkosten im 24/7-Betrieb.',
				),
				'fr'       => array(
					'name'  => 'Calculateur NAS RAID / SHR & conso',
					'chips' => array( 'Synology SHR', 'RAID 1/5/6/10', 'Coût élec. 3 ans' ),
					'desc'  => 'Combinez jusqu’à 8 disques pour comparer l’espace utile (To/Tio) entre Synology SHR et RAID 1/5/6/10 ainsi que la consommation sur 3 ans.',
				),
				'zh'       => array(
					'name'  => 'NAS RAID / SHR 容量與電費試算',
					'chips' => array( 'Synology SHR', '8 槽硬碟混插', '三年電費 TCO' ),
					'desc'  => '支援最多 8 顆不同容量硬碟混插模擬，即時比較 Synology SHR 與傳統 RAID 1/5/6/10 的可用空間、容錯硬碟數與 24 小時開機電費。',
				),
			),
			'csv-utf8-fixer' => array(
				'category' => 'office',
				'icon'     => 'table',
				'keywords' => 'csv excel utf-8 bom mojibake tis-620 windows-874 big5 garbled text แก้ไฟล์ csv ภาษาต่างด้าว 亂碼',
				'th'       => array(
					'name'  => 'แก้ไฟล์ CSV ภาษาต่างด้าว (Excel)',
					'chips' => array( 'TIS-620 → UTF-8', 'เติม BOM อัตโนมัติ', 'ไม่อัปโหลดไฟล์' ),
					'desc'  => 'แปลงไฟล์ CSV รหัส TIS-620 / Windows-874 / UTF-8 / Big5 ที่เปิดใน Excel แล้วเพี้ยน ให้เปิดอ่านชัดทุกคอลัมน์โดยไฟล์ไม่หลุดออกจากเครื่อง',
				),
				'en'       => array(
					'name'  => 'Excel CSV Mojibake & UTF-8 Fixer',
					'chips' => array( 'Auto Charset', 'UTF-8 + BOM', 'Zero Upload' ),
					'desc'  => 'Fix garbled Thai, Chinese, Japanese, Vietnamese & European characters in Excel CSVs by decoding legacy charsets and adding UTF-8 BOM locally.',
				),
				'vi'       => array(
					'name'  => 'Sửa lỗi font CSV mở trong Excel',
					'chips' => array( 'Chuẩn UTF-8 BOM', 'Xem trước bảng', 'Bảo mật 100%' ),
					'desc'  => 'Khắc phục ngay tệp CSV tiếng Việt, Thái, Trung bị lỗi ký tự trong Microsoft Excel bằng chuẩn UTF-8 kèm BOM ngay trên trình duyệt.',
				),
				'de'       => array(
					'name'  => 'Excel CSV-Umlaute & UTF-8 Retter',
					'chips' => array( 'UTF-8 mit BOM', 'Komma ↔ Semikolon', '100 % Lokal' ),
					'desc'  => 'Repariert kaputte Umlaute und Sonderzeichen in CSV-Dateien für Microsoft Excel inkl. Trennzeichen-Umwandlung komplett lokal im Browser.',
				),
				'fr'       => array(
					'name'  => 'Correcteur CSV Excel & UTF-8 BOM',
					'chips' => array( 'Accents réparés', 'Virgule ↔ ;', 'Zéro transfert' ),
					'desc'  => 'Corrigez les accents cassés et caractères illisibles des fichiers CSV dans Excel (avec conversion virgule ↔ point-virgule) dans votre navigateur.',
				),
				'zh'       => array(
					'name'  => 'Excel CSV 亂碼修復 (UTF-8 BOM)',
					'chips' => array( 'Big5 / UTF-8', '一鍵修復亂碼', '報表免上傳' ),
					'desc'  => '一鍵修復 Big5、UTF-8 無 BOM、Shift-JIS 等 CSV 報表在 Excel 開啟變成亂碼的問題，全程本機轉換，公司財務與客戶名單絕不外流。',
				),
			),
			'privacy-image-qr' => array(
				'category' => 'office',
				'icon'     => 'shield',
				'keywords' => 'exif gps metadata remover strip webp image converter qr code wifi svg png ล้างพิกัดรูป แปลงรูป สร้าง qr',
				'th'       => array(
					'name'  => 'ล้างพิกัดรูป EXIF, แปลง WebP & QR',
					'chips' => array( 'ลบพิกัด GPS', 'บีบอัด WebP', 'QR ลิงก์/Wi-Fi' ),
					'desc'  => 'ตรวจและลบพิกัด GPS บ้าน/ข้อมูลกล้องออกจากภาพถ่ายพร้อมบีบอัดเป็น WebP และสร้าง QR Code (ลิงก์ / Wi-Fi) คมชัดระดับ SVG/PNG ไม่มีวันหมดอายุ',
				),
				'en'       => array(
					'name'  => 'EXIF/GPS Cleaner, WebP & QR Studio',
					'chips' => array( 'Strip GPS', 'WebP Compress', 'SVG/PNG QR' ),
					'desc'  => 'Inspect and strip hidden GPS coordinates & camera EXIF data while converting to WebP, plus generate non-expiring SVG/PNG URL & Wi-Fi QR codes.',
				),
				'vi'       => array(
					'name'  => 'Xóa GPS ảnh, nén WebP & tạo mã QR',
					'chips' => array( 'Xóa EXIF/GPS', 'Nén ảnh WebP', 'QR Wi-Fi/Link' ),
					'desc'  => 'Kiểm tra và gỡ bỏ vị trí GPS ẩn trong ảnh chụp, nén sang WebP siêu nhẹ và tạo mã QR (Link / Wi-Fi) SVG/PNG vĩnh viễn không qua máy chủ.',
				),
				'de'       => array(
					'name'  => 'Foto-GPS löschen, WebP & QR-Studio',
					'chips' => array( 'EXIF entfernen', 'WebP-Konverter', 'Offline-QR' ),
					'desc'  => 'Versteckte GPS-Koordinaten aus Fotos prüfen & löschen, Bilder in WebP umwandeln und dauerhafte SVG/PNG-QR-Codes (URL & WLAN) lokal erstellen.',
				),
				'fr'       => array(
					'name'  => 'Nettoyeur EXIF/GPS, WebP & QR Code',
					'chips' => array( 'Supprimer GPS', 'Convertir WebP', 'QR SVG/PNG' ),
					'desc'  => 'Détectez et supprimez les coordonnées GPS cachées de vos photos tout en les compressant en WebP, et générez des QR codes SVG/PNG sans expiration.',
				),
				'zh'       => array(
					'name'  => '照片定位清除、WebP 壓縮與 QR 產生',
					'chips' => array( '清除 GPS 隱私', '轉高壓縮 WebP', '永久有效 QR' ),
					'desc'  => '檢查並徹底清除手機照片內嵌的 GPS 座標與相機資訊、一鍵轉為輕量 WebP 格式，並離線產生永久有效的網址與 Wi-Fi SVG/PNG QR Code。',
				),
			),
			'server-config-builder' => array(
				'category' => 'linux',
				'icon'     => 'terminal',
				'keywords' => 'nginx reverse proxy ssl certbot wslconfig docker compose crontab cron builder สร้าง config linux แปลเวลา cron',
				'th'       => array(
					'name'  => 'สร้าง Config เซิร์ฟเวอร์ & แปล Cron',
					'chips' => array( 'Nginx + SSL', 'WSL2 / Docker', 'แปลเวลา Cron' ),
					'desc'  => 'สร้างไฟล์ตั้งค่า Nginx Reverse Proxy + Certbot SSL, จำกัดแรม .wslconfig / Docker Compose และแปลนิพจน์ Crontab พร้อมเวลารัน 5 รอบถัดไป',
				),
				'en'       => array(
					'name'  => 'Nginx SSL, Docker & Crontab Builder',
					'chips' => array( 'Nginx + SSL', 'WSL2 / Docker', 'Cron Preview' ),
					'desc'  => 'Generate hardened Nginx Reverse Proxy + Let’s Encrypt configs, .wslconfig / Docker Compose limits, and human-readable crontab schedules.',
				),
				'vi'       => array(
					'name'  => 'Tạo cấu hình Nginx, Docker & Crontab',
					'chips' => array( 'Nginx + SSL', 'WSL2 / Docker', 'Dịch giờ Cron' ),
					'desc'  => 'Tạo nhanh file cấu hình Nginx Reverse Proxy + SSL, giới hạn RAM .wslconfig / Docker Compose và dịch biểu thức Crontab kèm 5 lần chạy tới.',
				),
				'de'       => array(
					'name'  => 'Nginx-SSL, Docker & Crontab-Builder',
					'chips' => array( 'Nginx + SSL', 'WSL2 / Docker', 'Cron-Vorschau' ),
					'desc'  => 'Produktionsreife Nginx-Reverse-Proxy- & Certbot-Configs, .wslconfig- / Docker-Compose-Limits sowie Crontab-Zeitpläne in Klartext erstellen.',
				),
				'fr'       => array(
					'name'  => 'Générateur Nginx, Docker & Crontab',
					'chips' => array( 'Nginx + SSL', 'WSL2 / Docker', 'Aperçu Cron' ),
					'desc'  => 'Générez des configurations Nginx Reverse Proxy + SSL durcies, des limites .wslconfig / Docker Compose et traduisez vos tâches Crontab.',
				),
				'zh'       => array(
					'name'  => 'Nginx SSL、Docker 與 Crontab 產生器',
					'chips' => array( '反向代理 SSL', 'WSL2 / Docker', '排程白話翻譯' ),
					'desc'  => '一鍵產生安全的 Nginx Reverse Proxy + SSL 設定檔、.wslconfig 與 Docker 記憶體限制，並將 Crontab 語法翻譯為白話文與下次執行時間。',
				),
			),
			'monitor-ppi-scaling' => array(
				'category' => 'hardware',
				'icon'     => 'monitor',
				'keywords' => 'monitor ppi calculator hidpi retina scaling macos windows 11 4k qhd 5k 27 inch 32 inch คำนวณความคมชัดจอ 螢幕 ppi',
				'th'       => array(
					'name'  => 'คำนวณความคมชัดจอ PPI & สเกลภาพ',
					'chips' => array( 'ค่า PPI จอ', 'ระยะนั่งดู', 'macOS / Win11' ),
					'desc'  => 'ใส่ขนาดนิ้วและความละเอียดจอ (FHD / QHD / 4K / 5K) ดูค่า PPI ระยะนั่งที่เหมาะสม และเช็กว่าจอติดโซนเบลอ Scaling บน Mac หรือ Windows 11 หรือไม่',
				),
				'en'       => array(
					'name'  => 'Monitor PPI & HiDPI Scaling Checker',
					'chips' => array( 'Pixel Density', 'Retina Distance', 'macOS / Win11' ),
					'desc'  => 'Compute exact pixel density (PPI), dot pitch, Retina viewing distance, optimal Windows 11 scale %, and macOS 1x / 2x Retina scaling compatibility.',
				),
				'vi'       => array(
					'name'  => 'Tính mật độ PPI màn hình & Scaling',
					'chips' => array( 'Chuẩn PPI', 'Khoảng cách nhìn', 'macOS / Win11' ),
					'desc'  => 'Nhập kích thước inch và độ phân giải (QHD / 4K / 5K) để tính chuẩn PPI, khoảng cách ngồi tối ưu và kiểm tra độ tương thích HiDPI Mac & Windows.',
				),
				'de'       => array(
					'name'  => 'Monitor-PPI & HiDPI-Skalierung',
					'chips' => array( 'Pixeldichte', 'Sitzabstand', 'macOS / Win11' ),
					'desc'  => 'Berechnet Pixeldichte (PPI), Pixelabstand, Retina-Sitzabstand, ideale Windows-11-Skalierung und prüft die macOS-Retina-Kompatibilität (109/218 PPI).',
				),
				'fr'       => array(
					'name'  => 'Calculateur PPI écran & HiDPI',
					'chips' => array( 'Densité PPI', 'Distance Retina', 'macOS / Win11' ),
					'desc'  => 'Calculez la densité de pixels (PPI), le pas de masque, la distance Retina et vérifiez la zone de mise à l’échelle idéale sous macOS et Windows 11.',
				),
				'zh'       => array(
					'name'  => '螢幕 PPI 精細度與 HiDPI 縮放試算',
					'chips' => array( '像素密度 PPI', '最佳觀看距離', 'Mac 2x 檢測' ),
					'desc'  => '輸入螢幕吋數與解析度（2K QHD / 4K / 5K），立即計算 PPI 精細度、視網膜觀看距離，並檢測是否符合 macOS 原生 2x HiDPI 清晰區間。',
				),
			),
			'ai-cost-calculator' => array(
				'category' => 'ai',
				'icon'     => 'coins',
				'keywords' => 'ai cost calculator subscription vs api token price chatgpt plus claude pro perplexity cursor tco คำนวณค่าใช้จ่าย ai',
				'th'       => array(
					'name'  => 'เทียบความคุ้มค่า AI รายเดือน vs API',
					'chips' => array( 'เหมาจ่ายรายเดือน', 'คิดตาม Token', 'จุดคุ้มทุน 1 ปี' ),
					'desc'  => 'ประเมินปริมาณแชตและขนาดไฟล์ต่อวัน เพื่อหาจุดคุ้มทุนว่าควรสมัครแพ็กเกจรายเดือน ($20/$100) หรือจ่ายผ่าน API ตาม Token จริงประหยัดกว่ากัน',
				),
				'en'       => array(
					'name'  => 'AI Subscription vs API Cost Calculator',
					'chips' => array( '$20/mo Plans', 'Pay-per-Token', 'Break-Even TCO' ),
					'desc'  => 'Find your exact break-even point between $20/$100 flat AI subscriptions (ChatGPT, Claude, Perplexity) and pay-per-token Frontier / Flash APIs.',
				),
				'vi'       => array(
					'name'  => 'So sánh chi phí AI tháng vs API Token',
					'chips' => array( 'Thuê bao tháng', 'Trả theo Token', 'Điểm hòa vốn' ),
					'desc'  => 'So sánh chi phí thực tế 12 tháng giữa gói cước cố định ($20/tháng) của ChatGPT, Claude với hình thức nạp tiền API trả theo lượng Token sử dụng.',
				),
				'de'       => array(
					'name'  => 'KI-Monatsabo vs. API-Kostenrechner',
					'chips' => array( '20-$-Abos', 'Token-Preise', 'Break-Even' ),
					'desc'  => 'Ermitteln Sie ab welchem Nutzungsvolumen sich ein Monatsabo (ChatGPT Plus, Claude Pro) gegenüber der nutzungsbasierten API-Abrechnung lohnt.',
				),
				'fr'       => array(
					'name'  => 'Comparateur Abonnement IA vs API',
					'chips' => array( 'Forfait mensuel', 'Coût au Token', 'Seuil rentabilité' ),
					'desc'  => 'Comparez le coût annuel d’un abonnement mensuel fixe (ChatGPT, Claude, Perplexity) face à la facturation réelle au jeton (API Frontier / Flash).',
				),
				'zh'       => array(
					'name'  => 'AI 月費訂閱 vs API 用量划算度試算',
					'chips' => array( '$20 月費比較', 'Token 按量計費', '年度損益平衡' ),
					'desc'  => '依每日對話次數與文件長度，精算訂閱月費方案（ChatGPT Plus / Claude Pro）與串接 API 按量計費哪一種在一年下來最省錢。',
				),
			),
			'excel-formula-helper' => array(
				'category' => 'office',
				'icon'     => 'table',
				'keywords' => 'excel formula translator builder xlookup sverweis recherchev sumifs summewenns iferror wennfehler แปลสูตร excel สร้างสูตร',
				'th'       => array(
					'name'  => 'ช่วยสร้าง & แปลสูตรลัด Excel',
					'chips' => array( 'XLOOKUP', 'SUMIFS กันพัง', 'แปลสูตร EN/DE/FR' ),
					'desc'  => 'ประกอบสูตร XLOOKUP, INDEX-MATCH และ SUMIFS พร้อมกัน Error แบบไม่ต้องจำไวยากรณ์ และแปลชื่อฟังก์ชันพร้อมตัวคั่น (, ↔ ;) ข้ามภาษาอัตโนมัติ',
				),
				'en'       => array(
					'name'  => 'Excel Formula Builder & Translator',
					'chips' => array( 'XLOOKUP', 'Safe SUMIFS', 'EN ↔ DE ↔ FR' ),
					'desc'  => 'Translate nested Excel formulas across English, German (SVERWEIS), and French (RECHERCHEV) including (, ↔ ;) separators, plus build XLOOKUP visually.',
				),
				'vi'       => array(
					'name'  => 'Tạo nhanh & dịch công thức Excel',
					'chips' => array( 'XLOOKUP', 'SUMIFS chuẩn', 'Dịch EN/DE/FR' ),
					'desc'  => 'Tạo nhanh công thức XLOOKUP, INDEX-MATCH, SUMIFS chuẩn xác không lo sai dấu phẩy/chấm phẩy và dịch tự động hơn 60 hàm Excel quốc tế.',
				),
				'de'       => array(
					'name'  => 'Excel-Formel-Baukasten & Übersetzer',
					'chips' => array( 'XVERWEIS', 'SUMMEWENNS', 'DE ↔ EN ↔ FR' ),
					'desc'  => 'Übersetzt verschachtelte Excel-Formeln zwischen Deutsch (SVERWEIS; Semikolon) und Englisch (VLOOKUP, Komma) inkl. visuellem XVERWEIS-Generator.',
				),
				'fr'       => array(
					'name'  => 'Assistant & traducteur formules Excel',
					'chips' => array( 'RECHERCHEX', 'SOMME.SI.ENS', 'FR ↔ EN ↔ DE' ),
					'desc'  => 'Traduisez vos formules Excel entre le français (RECHERCHEV ; point-virgule) et l’anglais (VLOOKUP , virgule) et assemblez RECHERCHEX sans erreur.',
				),
				'zh'       => array(
					'name'  => 'Excel 公式產生器與跨語系互譯',
					'chips' => array( 'XLOOKUP 組合', 'SUMIFS 防錯', '英德法函數互譯' ),
					'desc'  => '免背語法快速組合 XLOOKUP、INDEX+MATCH 與 SUMIFS 防錯公式，並支援跨國企業常見的英／德／法語系 Excel 函數與分隔符號自動轉換。',
				),
			),
			'subnet-cidr-calculator' => array(
				'category' => 'linux',
				'icon'     => 'network',
				'keywords' => 'ip subnet cidr calculator netmask wildcard broadcast wireguard allowedips split tunnel คำนวณ ip subnet',
				'th'       => array(
					'name'  => 'คำนวณ IP Subnet & วง WireGuard',
					'chips' => array( 'IPv4 / CIDR', 'ช่วง IP ใช้งาน', 'แยกวง LAN VPN' ),
					'desc'  => 'คำนวณช่วง IP, Netmask, Broadcast, จำนวนเครื่องลูกข่าย และสร้างบรรทัด AllowedIPs ของ WireGuard เพื่อยกเว้นวง LAN ในบ้าน/ออฟฟิศอัตโนมัติ',
				),
				'en'       => array(
					'name'  => 'IPv4 Subnet & WireGuard Calculator',
					'chips' => array( 'CIDR / Netmask', 'Host Range', 'WireGuard LAN' ),
					'desc'  => 'Calculate network/broadcast addresses, usable host ranges, wildcard masks, and compute exact WireGuard AllowedIPs CIDR lists excluding local LANs.',
				),
				'vi'       => array(
					'name'  => 'Tính IP Subnet & WireGuard AllowedIPs',
					'chips' => array( 'IPv4 / CIDR', 'Dải IP khả dụng', 'Tách LAN VPN' ),
					'desc'  => 'Tính nhanh địa chỉ mạng, Broadcast, dải IP khả dụng, Wildcard Mask và tự động tạo danh sách AllowedIPs loại trừ mạng LAN cho WireGuard.',
				),
				'de'       => array(
					'name'  => 'IPv4-Subnetz & WireGuard-Rechner',
					'chips' => array( 'CIDR / Netzmaske', 'Host-Bereich', 'WireGuard-LAN' ),
					'desc'  => 'Berechnet Netzadresse, Broadcast, Host-Bereich und Wildcard-Maske sowie exakte WireGuard-AllowedIPs-Listen zum Ausklammern lokaler LAN-Subnetze.',
				),
				'fr'       => array(
					'name'  => 'Calculateur Subnet IPv4 & WireGuard',
					'chips' => array( 'CIDR / Masque', 'Plage d’hôtes', 'Exclusion LAN' ),
					'desc'  => 'Calculez le masque réseau, la plage d’hôtes utilisables et générez automatiquement la liste CIDR AllowedIPs WireGuard excluant votre LAN.',
				),
				'zh'       => array(
					'name'  => 'IPv4 子網段與 WireGuard 路由計算',
					'chips' => array( 'CIDR 遮罩計算', '可用 IP 範圍', 'VPN 排除區網' ),
					'desc'  => '即時計算網段位址、廣播位址、可用 IP 範圍與萬用遮罩，並自動算出排除家用／公司區網網段的 WireGuard AllowedIPs 精確路由清單。',
				),
			),
			'dns-propagation-checker' => array(
				'category' => 'linux',
				'icon'     => 'globe',
				'keywords' => 'dns checker propagation lookup global map spf dmarc mx cname txt ns caa dnssec เช็ก dns ทั่วโลก โดเมน อีเมล 全球 dns 查詢',
				'th'       => array(
					'name'  => 'เช็ก DNS ทั่วโลก & ตรวจ SPF/DMARC',
					'chips' => array( '20 จุดตรวจทั่วโลก', 'แผนที่โลกสด', 'ตรวจ SPF & DMARC' ),
					'desc'  => 'ตรวจสอบการอัปเดตค่า DNS (A, AAAA, CNAME, MX, TXT, NS, CAA) จาก 20 เมืองทั่วโลกแบบเรียลไทม์บนแผนที่โลก พร้อมสแกนความปลอดภัยอีเมลโดเมนในคลิกเดียว',
				),
				'en'       => array(
					'name'  => 'Global DNS Checker & Email Audit',
					'chips' => array( '20 Global Nodes', 'Live World Map', 'SPF & DMARC Audit' ),
					'desc'  => 'Verify live DNS propagation (A, AAAA, CNAME, MX, TXT, NS, CAA, PTR) across 20 global probes on an interactive world map plus 1-click SPF/DMARC/DNSSEC audit.',
				),
				'vi'       => array(
					'name'  => 'Kiểm tra DNS toàn cầu & SPF/DMARC',
					'chips' => array( '20 máy chủ quốc tế', 'Bản đồ trực tiếp', 'Kiểm tra SPF/DMARC' ),
					'desc'  => 'Kiểm tra cập nhật bản ghi DNS (A, AAAA, CNAME, MX, TXT, NS, CAA) từ 20 quốc gia trên bản đồ thế giới kèm quét bảo mật email tên miền.',
				),
				'de'       => array(
					'name'  => 'Globaler DNS-Checker & E-Mail-Audit',
					'chips' => array( '20 Welt-Standorte', 'Live-Weltkarte', 'SPF- & DMARC-Check' ),
					'desc'  => 'Prüfen Sie die weltweite DNS-Propagation (A, AAAA, CNAME, MX, TXT, NS, CAA) über 20 Standorte auf der Weltkarte inklusive SPF-, DMARC- und DNSSEC-Prüfung.',
				),
				'fr'       => array(
					'name'  => 'Vérificateur DNS Mondial & SPF/DMARC',
					'chips' => array( '20 nœuds mondiaux', 'Carte en direct', 'Audit SPF & DMARC' ),
					'desc'  => 'Vérifiez la propagation DNS mondiale (A, AAAA, CNAME, MX, TXT, NS, CAA) sur 20 serveurs internationaux avec carte interactive et diagnostic SPF/DMARC.',
				),
				'zh'       => array(
					'name'  => '全球 DNS 生效查詢與信箱安全檢測',
					'chips' => array( '全球 20 節點實測', '即時世界地圖', 'SPF 與 DMARC 健檢' ),
					'desc'  => '即時檢測網域 DNS 紀錄（A、AAAA、CNAME、MX、TXT、NS、CAA）於台灣與全球 20 座城市的生效狀態，並一鍵掃描企業信箱防偽設定。',
				),
			),
			'pdf-toolkit' => array(
				'category' => 'office',
				'icon'     => 'file-pdf',
				'keywords' => 'pdf merge split rotate compress pdf to jpg image to pdf local privacy รวมไฟล์ pdf แยกหน้า บีบอัด แปลงรูปเป็น pdf 合併 分割 壓縮',
				'th'       => array(
					'name'  => 'รวม แยก หมุน & บีบอัดไฟล์ PDF',
					'chips' => array( 'ทำในเครื่อง 100%', 'รวม & แยกหน้า PDF', 'รูป ↔ PDF & บีบอัด' ),
					'desc'  => 'รวมหลายไฟล์ PDF และรูปภาพ แยกหรือหมุนหน้าจากพรีวิว แปลงหน้า PDF เป็นรูปความละเอียดสูง และบีบอัดไฟล์สแกนในเบราว์เซอร์โดยไม่อัปโหลดไฟล์ขึ้นเซิร์ฟเวอร์',
				),
				'en'       => array(
					'name'  => 'Local PDF Merge, Split & Compress',
					'chips' => array( '100% Zero-Upload', 'Merge & Split', 'PDF ↔ Image & Shrink' ),
					'desc'  => 'Merge PDFs and images, visually extract or rotate pages, convert PDF pages to 300-DPI PNG/JPG, and shrink scanned PDFs locally in browser memory.',
				),
				'vi'       => array(
					'name'  => 'Gộp, Tách, Xoay & Nén PDF tại máy',
					'chips' => array( 'Không tải lên server', 'Gộp & Tách trang', 'Ảnh ↔ PDF & Nén' ),
					'desc'  => 'Gộp nhiều file PDF và ảnh, xem trước để tách hoặc xoay trang, xuất PDF ra ảnh nét cao và nén PDF bản quét ngay trên trình duyệt bảo mật 100%.',
				),
				'de'       => array(
					'name'  => 'PDF lokal zusammenfügen & teilen',
					'chips' => array( '100 % ohne Upload', 'Merge & Split', 'Bild ↔ PDF & Komprim.' ),
					'desc'  => 'PDF-Dateien lokal im Browser zusammenfügen, Seiten per Vorschau trennen oder drehen, in 300-DPI-Bilder umwandeln und Scan-PDFs DSGVO-sicher verkleinern.',
				),
				'fr'       => array(
					'name'  => 'Fusionner, Diviser & Compresser PDF',
					'chips' => array( '100 % sans envoi', 'Fusion & Découpe', 'Image ↔ PDF' ),
					'desc'  => 'Fusionnez vos PDF et images, extrayez ou pivotez des pages visuellement, convertissez en PNG/JPG haute définition et réduisez les PDF scannés en local.',
				),
				'zh'       => array(
					'name'  => '本機 PDF 合併、分割、轉圖與壓縮',
					'chips' => array( '100% 免上傳伺服器', '合併與擷取頁面', '圖片互轉與壓縮' ),
					'desc'  => '完全在瀏覽器本機記憶體內合併多份 PDF 與照片、預覽旋轉或擷取指定頁面、輸出 300 DPI 高畫質圖片並縮小掃描檔體積，機密文件絕不外流。',
				),
			),
			'pdf-watermark-sign' => array(
				'category' => 'office',
				'icon'     => 'stamp',
				'keywords' => 'pdf watermark signature id card stamp สำเนาถูกต้อง บัตรประชาชน เซ็นเอกสาร ลายน้ำ pdf ออนไลน์ 身分證浮水印 電子簽名',
				'th'       => array(
					'name'  => 'ประทับสำเนาถูกต้อง & เซ็นเอกสาร PDF',
					'chips' => array( 'ขีดคร่อมสำเนาบัตร', 'สระไทยไม่ลอย', 'วาดลายเซ็นแปะ PDF' ),
					'desc'  => 'คาดเส้นคู่สำเนาถูกต้องพร้อมวันที่อัตโนมัติและวาดลายเซ็นลงบนไฟล์ PDF หรือรูปบัตรประชาชนในเครื่องคุณ 100% ไฟล์ส่วนตัวไม่ถูกส่งขึ้นเว็บใดๆ ทั้งสิ้น',
				),
				'en'       => array(
					'name'  => 'PDF & ID Watermark + E-Sign Studio',
					'chips' => array( 'Cross-Line ID Stamp', 'Draw E-Signature', 'Zero Server Upload' ),
					'desc'  => 'Add anti-tamper crossed verification watermarks, dates, and hand-drawn or transparent PNG signatures onto PDFs and ID scans 100% locally.',
				),
				'vi'       => array(
					'name'  => 'Đóng dấu bản sao & Ký tên PDF/CCCD',
					'chips' => array( 'Gạch chéo bảo vệ', 'Ký tên điện tử', 'Xử lý tại máy 100%' ),
					'desc'  => 'Chèn dòng chữ gạch chéo bảo vệ ảnh CCCD/hồ sơ và ký tên trực tiếp lên file PDF ngay trên trình duyệt mà không tải giấy tờ cá nhân lên mạng.',
				),
				'de'       => array(
					'name'  => 'PDF- & Ausweis-Wasserzeichen + Signatur',
					'chips' => array( 'Kopierschutz-Linien', 'E-Unterschrift', '100 % Lokal' ),
					'desc'  => 'Versehen Sie Ausweiskopien und PDF-Verträge lokal im Browser mit zweizeiligen Prüfwasserzeichen, Datum und gezeichneter Unterschrift ohne Server-Upload.',
				),
				'fr'       => array(
					'name'  => 'Filigrane CNI & Signature PDF Locale',
					'chips' => array( 'Filigrane anti-usurpation', 'Signature manuscrite', 'Zéro transfert' ),
					'desc'  => 'Protégez vos justificatifs d’identité et signez vos documents PDF directement dans votre navigateur sans jamais envoyer vos pièces sur un serveur.',
				),
				'zh'       => array(
					'name'  => '身分證防盜用浮水印與 PDF 電子簽名',
					'chips' => array( '雙線斜跨防偽印記', '手寫簽名與印章', '證件絕不上傳雲端' ),
					'desc'  => '於本機瀏覽器為身分證影本或合約 PDF 加上「僅供申辦使用」雙線斜跨浮水印、日期與手寫電子簽名，徹底杜絕個資外洩風險。',
				),
			),
			'critical-cve-patch-radar' => array(
				'category' => 'linux',
				'icon'     => 'radar',
				'is_live'  => true,
				'keywords' => 'cve security vulnerability radar cvss patch zero day linux windows docker fortinet nginx ช่องโหว่ความปลอดภัย เรดาร์ cve แพตช์ 資安漏洞',
				'th'       => array(
					'name'  => 'เรดาร์ช่องโหว่ความปลอดภัย CVE',
					'chips' => array( 'CVSS 9.0+', 'เวอร์ชันแพตช์ล่าสุด', 'กรองตามระบบ' ),
					'desc'  => 'ติดตามช่องโหว่ระดับวิกฤตของ Windows, Linux, Docker, อุปกรณ์เครือข่าย และเบราว์เซอร์ พร้อมเวอร์ชันที่แก้ไขแล้วและวิธีป้องกันเร่งด่วน',
				),
				'en'       => array(
					'name'  => 'Critical CVE & Sysadmin Patch Radar',
					'chips' => array( 'CVSS 9.0+', 'Patched Versions', 'Instant Filter' ),
					'desc'  => 'Track critical and actively exploited vulnerabilities across Windows, Linux, Docker, VPN appliances, and browsers with fixed versions.',
				),
				'vi'       => array(
					'name'  => 'Radar lỗ hổng bảo mật CVE & Bản vá',
					'chips' => array( 'CVSS 9.0+', 'Phiên bản vá lỗi', 'Lọc theo hệ thống' ),
					'desc'  => 'Theo dõi các lỗ hổng bảo mật nghiêm trọng trên Windows, Linux, Docker, thiết bị mạng và trình duyệt kèm phiên bản khắc phục.',
				),
				'de'       => array(
					'name'  => 'Kritischer CVE- & Sysadmin-Patch-Radar',
					'chips' => array( 'CVSS 9.0+', 'Patch-Versionen', 'Systemfilter' ),
					'desc'  => 'Aktuelle Übersicht kritischer Sicherheitslücken in Windows, Linux, Docker, Netzwerkgeräten und Browsern inklusive behobener Versionen.',
				),
				'fr'       => array(
					'name'  => 'Radar des failles critiques CVE & Correctifs',
					'chips' => array( 'CVSS 9.0+', 'Versions corrigées', 'Filtre système' ),
					'desc'  => 'Suivez les vulnérabilités critiques touchant Windows, Linux, Docker, équipements réseau et navigateurs avec les versions corrigées.',
				),
				'zh'       => array(
					'name'  => '重大資安漏洞 CVE 與修補版本雷達',
					'chips' => array( 'CVSS 9.0+', '官方修補版本', '依系統篩選' ),
					'desc'  => '彙整 Windows、Linux、Docker、網通設備與瀏覽器近期重大資安漏洞、受影響範圍與安全修補版本速查表。',
				),
			),
			'ai-pricing-quota-matrix' => array(
				'category' => 'ai',
				'icon'     => 'coins',
				'is_live'  => true,
				'keywords' => 'ai pricing matrix quota token rate chatgpt plus claude pro gemini perplexity cursor privacy ตารางเทียบราคา ai โควตา 價格表',
				'th'       => array(
					'name'  => 'ตารางเทียบราคา & โควตาเครื่องมือ AI',
					'chips' => array( 'เทียบแพ็กเกจรายเดือน', 'ราคา API Token', 'นโยบายเทรนข้อมูล' ),
					'desc'  => 'เปรียบเทียบราคารายเดือน โควตาข้อความ ราคา API ต่อล้าน Token และนโยบายความเป็นส่วนตัวของ ChatGPT, Claude, Gemini, Cursor และ Perplexity',
				),
				'en'       => array(
					'name'  => 'Live AI Pricing, Quotas & Privacy Matrix',
					'chips' => array( 'Monthly Plans', 'API $/1M Tokens', 'Training Privacy' ),
					'desc'  => 'Side-by-side comparison of subscription tiers, message caps, API token rates, and data-training policies across major AI platforms.',
				),
				'vi'       => array(
					'name'  => 'Bảng so sánh giá, hạn mức & bảo mật AI',
					'chips' => array( 'Gói thuê bao tháng', 'Giá API Token', 'Quyền riêng tư' ),
					'desc'  => 'So sánh trực tiếp giá gói tháng, giới hạn tin nhắn, đơn giá API và chính sách huấn luyện dữ liệu của ChatGPT, Claude, Gemini, Cursor.',
				),
				'de'       => array(
					'name'  => 'KI-Preis-, Kontingent- & Datenschutz-Matrix',
					'chips' => array( 'Monatsabos', 'API-Tokenpreise', 'Datenschutz' ),
					'desc'  => 'Direkter Vergleich von Abopreisen, Nachrichtenlimits, API-Kosten pro 1 Mio. Tokens und Trainings-Opt-out bei ChatGPT, Claude, Gemini & Cursor.',
				),
				'fr'       => array(
					'name'  => 'Comparatif Prix, Quotas & Confidentialité IA',
					'chips' => array( 'Forfaits mensuels', 'Tarifs API Token', 'Confidentialité' ),
					'desc'  => 'Tableau comparatif des abonnements, quotas de messages, prix API au million de jetons et règles de confidentialité (ChatGPT, Claude, Gemini, Cursor).',
				),
				'zh'       => array(
					'name'  => 'AI 訂閱價格、額度與隱私條款對照表',
					'chips' => array( '月費方案比較', 'API 百萬 Token 價', '資料訓練隱私' ),
					'desc'  => '一站對照 ChatGPT、Claude、Gemini、Cursor 與 Perplexity 的最新月費、訊息額度上限、API 計價與預設模型訓練隱私政策。',
				),
			),
		);

		$out = array();
		$pos = 1;
		foreach ( $base as $tid => $info ) {
			$is_enabled = ! in_array( $tid, $settings['disabled_tools'], true );
			if ( ! $include_disabled && ! $is_enabled ) {
				$pos++;
				continue;
			}

			$loc         = isset( $info[ $lang ] ) ? $info[ $lang ] : $info['en'];
			$cat_key     = 'cat_' . $info['category'];
			$cat_label   = isset( $ui[ $cat_key ] ) ? $ui[ $cat_key ] : $info['category'];
			$cat_theme   = self::get_category_theme( $info['category'] );
			$chips       = isset( $loc['chips'] ) && is_array( $loc['chips'] ) ? $loc['chips'] : array();
			$order_num   = isset( $settings['tool_order'][ $tid ] ) ? (int) $settings['tool_order'][ $tid ] : $pos;
			$is_featured = in_array( $tid, $settings['featured_tools'], true );

			$out[ $tid ] = array(
				'id'          => $tid,
				'category'    => $info['category'],
				'accent'      => $cat_theme['accent'],
				'cat_icon'    => $cat_theme['icon'],
				'cat_label'   => $cat_label,
				'badge'       => $cat_label,
				'icon'        => $info['icon'],
				'chips'       => $chips,
				'keywords'    => $info['keywords'] . ' ' . $cat_label . ' ' . $loc['name'] . ' ' . implode( ' ', $chips ) . ' ' . $loc['desc'],
				'name'        => $loc['name'],
				'desc'        => $loc['desc'],
				'url'         => self::get_tool_permalink( $tid, $lang ),
				'is_enabled'  => $is_enabled,
				'is_featured' => $is_featured,
				'is_live'     => ! empty( $info['is_live'] ),
				'order'       => $order_num,
				'_orig_pos'   => $pos,
			);
			$pos++;
		}

		uasort(
			$out,
			function ( $a, $b ) {
				if ( $a['order'] === $b['order'] ) {
					return $a['_orig_pos'] <=> $b['_orig_pos'];
				}
				return $a['order'] <=> $b['order'];
			}
		);

		return $out;
	}

	/**
	 * Render crisp inline SVG icon by key.
	 *
	 * @param string $icon Icon key.
	 * @return string Safe SVG HTML.
	 */
	public static function get_icon_svg( $icon ) {
		$svgs = array(
			'grid'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>',
			'sparkles'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/><path d="M5 3v4"/><path d="M3 5h4"/></svg>',
			'monitor'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
			'cpu'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>',
			'harddrive' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="12" x2="2" y2="12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><line x1="6" y1="16" x2="6.01" y2="16"/><line x1="10" y1="16" x2="10.01" y2="16"/></svg>',
			'table'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>',
			'shield'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
			'terminal'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/></svg>',
			'coins'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/></svg>',
			'network'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="16" y="16" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="9" y="2" width="6" height="6" rx="1"/><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M12 12V8"/></svg>',
			'radar'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/><path d="M12 12 18.36 5.64"/></svg>',
			'globe'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
			'file-pdf'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/></svg>',
			'stamp'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 22h14"/><path d="M19.27 13.73A2.5 2.5 0 0 0 17.5 13h-11A2.5 2.5 0 0 0 4 15.5V17a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1.5c0-.66-.26-1.3-.73-1.77Z"/><path d="M14 13V8.5C14 7 15 7 15 5a3 3 0 0 0-6 0c0 2 1 2 1 3.5V13"/></svg>',
		);
		return isset( $svgs[ $icon ] ) ? $svgs[ $icon ] : $svgs['terminal'];
	}
}
