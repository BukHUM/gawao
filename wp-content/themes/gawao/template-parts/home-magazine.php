<?php
/**
 * Template part: 6-Zone Multilingual Magazine + Learning Hub Homepage (v1.1.6)
 *
 * Zones:
 *  1. Bento Hero (1 High-LCP Lead 16:9 Card + 3 Diverse Top Picks)
 *  2. Quick Learning Hubs & Free Tools Strip (4 cards)
 *     + [Manual Ad #1: Horizontal Leaderboard Pause Point]
 *  3. IT, Cybersecurity & Global Tech News (2/3 Grid + [Manual Ad #2: In-Feed Card #4])
 *     + Right Sidebar (1/3 Popular This Week + [Manual Ad #3: Sticky Vertical Ad])
 *  4. Dark Cinema Video Tutorials Shelf (auto-shows when language has video posts)
 *  5. Guides & Troubleshooting Shelf (Instant 0-ms Tabs: All / Tech Tips / Office / Linux)
 *     + [Manual Ad #4: High-CPC Section Divider]
 *  6. AI & In-Depth Reviews (3-col) + Gawao Free Tools Evergreen Spotlight
 *
 * @package Gawao
 * @since 1.1.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cur_lang = function_exists( 'gawao_get_active_lang_slug' ) ? gawao_get_active_lang_slug() : 'th';
if ( empty( $cur_lang ) ) {
	$cur_lang = 'th';
}

// Explicit verified 6-language Category & Hub Page maps (with Polylang dynamic lookup first)
$cat_map = array(
	'news'    => array( 'th' => 172,   'en' => 10962, 'vi' => 10974, 'de' => 10966, 'fr' => 10978, 'zh' => 10970, 'es' => 19327, 'ja' => 19332, 'ko' => 19337 ),
	'gadgets' => array( 'th' => 10935, 'en' => 12515, 'vi' => 13952, 'de' => 13954, 'fr' => 13958, 'zh' => 13956, 'es' => 19340, 'ja' => 19342, 'ko' => 19344 ),
	'crypto'  => array( 'th' => 10937, 'en' => 12513, 'vi' => 15545, 'de' => 15547, 'fr' => 15551, 'zh' => 15549, 'es' => 19348, 'ja' => 19350, 'ko' => 19353 ),
	'guides'  => array( 'th' => 10934, 'en' => 12519, 'vi' => 12889, 'de' => 12885, 'fr' => 12891, 'zh' => 12887, 'es' => 19368, 'ja' => 19370, 'ko' => 19372 ),
	'tips'    => array( 'th' => 308,   'en' => 12521, 'vi' => 12915, 'de' => 12911, 'fr' => 12917, 'zh' => 12913, 'es' => 19386, 'ja' => 19388, 'ko' => 19390 ),
	'office'  => array( 'th' => 12795, 'en' => 12883, 'vi' => 12907, 'de' => 12901, 'fr' => 12909, 'zh' => 12905, 'es' => 19392, 'ja' => 19394, 'ko' => 19396 ),
	'linux'   => array( 'th' => 10867, 'en' => 12523, 'vi' => 12897, 'de' => 12893, 'fr' => 12899, 'zh' => 12895, 'es' => 19398, 'ja' => 19400, 'ko' => 19402 ),
	'reviews' => array( 'th' => 15566, 'en' => 15568, 'vi' => 15570, 'de' => 15572, 'fr' => 15574, 'zh' => 15576, 'es' => 19380, 'ja' => 19382, 'ko' => 19384 ),
	'ai'      => array( 'th' => 10936, 'en' => 12517, 'vi' => 15555, 'de' => 15557, 'fr' => 15553, 'zh' => 15561, 'es' => 19358, 'ja' => 19360, 'ko' => 19364 ),
	'free'    => array( 'th' => 17017, 'en' => 17019, 'vi' => 17021, 'de' => 17023, 'fr' => 17025, 'zh' => 17027, 'es' => 19374, 'ja' => 19376, 'ko' => 19378 ),
);

$resolve_cat = function( $slug_key ) use ( $cat_map, $cur_lang ) {
	if ( ! isset( $cat_map[ $slug_key ] ) ) {
		return 0;
	}
	$th_id = (int) $cat_map[ $slug_key ]['th'];
	if ( 'th' !== $cur_lang && function_exists( 'pll_get_term' ) ) {
		$tr = (int) pll_get_term( $th_id, $cur_lang );
		if ( $tr > 0 ) {
			return $tr;
		}
	}
	return isset( $cat_map[ $slug_key ][ $cur_lang ] ) ? (int) $cat_map[ $slug_key ][ $cur_lang ] : $th_id;
};

$cid_news    = $resolve_cat( 'news' );
$cid_gadgets = $resolve_cat( 'gadgets' );
$cid_crypto  = $resolve_cat( 'crypto' );
$cid_guides  = $resolve_cat( 'guides' );
$cid_tips    = $resolve_cat( 'tips' );
$cid_office  = $resolve_cat( 'office' );
$cid_linux   = $resolve_cat( 'linux' );
$cid_reviews = $resolve_cat( 'reviews' );
$cid_ai      = $resolve_cat( 'ai' );
$cid_free    = $resolve_cat( 'free' );

$page_map = array(
	'videos' => array( 'th' => 111468 ),
	'excel'  => array( 'th' => 105851, 'en' => 106208, 'vi' => 106075, 'de' => 108707, 'fr' => 108271, 'zh' => 107834 ),
	'word'   => array( 'th' => 106428, 'en' => 107285, 'vi' => 106855, 'de' => 108840, 'fr' => 108404, 'zh' => 107968 ),
);

$resolve_page_url = function( $key ) use ( $page_map, $cur_lang ) {
	if ( ! isset( $page_map[ $key ] ) ) {
		return '';
	}
	$pid = 0;
	if ( isset( $page_map[ $key ]['th'] ) && function_exists( 'pll_get_post' ) ) {
		$tr = (int) pll_get_post( (int) $page_map[ $key ]['th'], $cur_lang );
		if ( $tr > 0 ) {
			$pid = $tr;
		}
	}
	if ( ! $pid && isset( $page_map[ $key ][ $cur_lang ] ) ) {
		$pid = (int) $page_map[ $key ][ $cur_lang ];
	}
	if ( $pid > 0 && 'publish' === get_post_status( $pid ) ) {
		return get_permalink( $pid );
	}
	return '';
};

$ui_strings = array(
	'th' => array(
		'top_picks'     => 'เรื่องเด่นห้ามพลาดวันนี้',
		'read_min'      => 'อ่าน %d นาที',
		'has_video'     => 'มีวิดีโอ',
		'hub_video_t'   => 'วิดีโอสอนใช้งาน',
		'hub_video_s'   => 'คลิปสั้นจับมือทำ 1–2 นาที',
		'hub_ai_t'      => 'AI & ระบบอัตโนมัติ',
		'hub_ai_s'      => 'คู่มือใช้งานและรีวิวเครื่องมือ AI',
		'hub_excel_t'   => 'ซีรีส์ Excel คนทำงาน',
		'hub_excel_s'   => 'ครบ 16 ตอน + สูตรใช้งานจริง',
		'hub_word_t'    => 'ซีรีส์ Word คนทำงาน',
		'hub_word_s'    => 'ครบ 16 ตอน จัดเอกสารมืออาชีพ',
		'hub_free_t'    => 'ธีม & ปลั๊กอินแจกฟรี',
		'hub_free_s'    => 'โหลดฟรีจากทีมพัฒนา Gawao',
		'sec_news'      => 'ข่าวไอที ความปลอดภัย & เทรนด์โลก',
		'view_all_news' => 'ดูข่าวทั้งหมด',
		'popular_week'  => 'ยอดนิยมประจำสัปดาห์',
		'sec_videos'    => 'วิดีโอสอนใช้งานล่าสุด',
		'sec_videos_s'  => 'คลิปสั้นกระชับ ดูจบทำตามได้ทันที พร้อมลิงก์อ่านคู่มือฉบับเต็ม',
		'view_all_vid'  => 'ดูวิดีโอทั้งหมด',
		'read_guide'    => 'อ่านคู่มือเต็ม',
		'sec_guides'    => 'ความรู้ & วิธีใช้ (Guides & Troubleshooting)',
		'tab_all'       => 'ทั้งหมด',
		'tab_tips'      => 'เทคนิคทั่วไป',
		'tab_office'    => 'ออฟฟิศ',
		'tab_linux'     => 'Linux & Server',
		'view_all'      => 'ดูทั้งหมด',
		'sec_ai_rev'    => 'AI & รีวิวเจาะลึก (สเปก · ความปลอดภัย · ต้นทุน TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => 'ธีม & ปลั๊กอิน WordPress แจกฟรี',
		'ft_desc'       => 'เครื่องมือจริงที่เราพัฒนาใช้บนเซิร์ฟเวอร์โปรดักชัน Gawao.com โค้ดคลีน น้ำหนักเบา โหลดไปติดตั้งใช้งานได้ฟรี 100%',
		'ft_btn'        => 'ดูของแจกฟรีทั้งหมด',
		'ft_webtools'   => 'เปิดเครื่องมือออนไลน์ฟรี',
	),
	'en' => array(
		'top_picks'     => "Today's Top Picks",
		'read_min'      => '%d min read',
		'has_video'     => 'Video',
		'hub_video_t'   => 'Video Tutorials',
		'hub_video_s'   => 'Concise 2-min hands-on clips',
		'hub_ai_t'      => 'AI & Automation Hub',
		'hub_ai_s'      => 'Practical AI workflows & reviews',
		'hub_excel_t'   => 'Excel for Work (16 Parts)',
		'hub_excel_s'   => 'Formulas & real office sheets',
		'hub_word_t'    => 'Word for Work (16 Parts)',
		'hub_word_s'    => 'Pro document layout & styles',
		'hub_free_t'    => 'Free WordPress Tools',
		'hub_free_s'    => 'Themes & plugins built by Gawao',
		'sec_news'      => 'Tech, Cybersecurity & Industry News',
		'view_all_news' => 'All News',
		'popular_week'  => 'Trending This Week',
		'sec_videos'    => 'Latest Video Tutorials',
		'sec_videos_s'  => 'Short step-by-step walkthroughs paired with full written guides',
		'view_all_vid'  => 'All Videos',
		'read_guide'    => 'Full Guide',
		'sec_guides'    => 'Guides & Troubleshooting',
		'tab_all'       => 'All',
		'tab_tips'      => 'Tech Tips',
		'tab_office'    => 'Office',
		'tab_linux'     => 'Linux & Server',
		'view_all'      => 'View All',
		'sec_ai_rev'    => 'AI & In-Depth Reviews (Specs · Security · TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => 'Free Open WordPress Themes & Plugins',
		'ft_desc'       => 'Production-tested themes and SEO/server audit plugins engineered for Gawao.com — lightweight, clean, and 100% free.',
		'ft_btn'        => 'Explore Free Tools',
		'ft_webtools'   => 'Launch Online Web Tools',
	),
	'vi' => array(
		'top_picks'     => 'Tiêu điểm đáng chú ý',
		'read_min'      => '%d phút đọc',
		'has_video'     => 'Có video',
		'hub_video_t'   => 'Video hướng dẫn',
		'hub_video_s'   => 'Clip thực hành ngắn 1–2 phút',
		'hub_ai_t'      => 'AI & Tự động hóa',
		'hub_ai_s'      => 'Hướng dẫn & đánh giá công cụ AI',
		'hub_excel_t'   => 'Trọn bộ Excel (16 bài)',
		'hub_excel_s'   => 'Công thức thực chiến văn phòng',
		'hub_word_t'    => 'Trọn bộ Word (16 bài)',
		'hub_word_s'    => 'Soạn thảo & trình bày chuyên nghiệp',
		'hub_free_t'    => 'Theme & Plugin miễn phí',
		'hub_free_s'    => 'Công cụ WordPress từ đội ngũ Gawao',
		'sec_news'      => 'Tin Công nghệ, An ninh mạng & Xu hướng',
		'view_all_news' => 'Xem tất cả tin',
		'popular_week'  => 'Đọc nhiều trong tuần',
		'sec_videos'    => 'Video hướng dẫn mới nhất',
		'sec_videos_s'  => 'Video ngắn gọn dễ làm theo kèm bài hướng dẫn chi tiết',
		'view_all_vid'  => 'Tất cả video',
		'read_guide'    => 'Xem bài viết',
		'sec_guides'    => 'Hướng dẫn & Xử lý lỗi hệ thống',
		'tab_all'       => 'Tất cả',
		'tab_tips'      => 'Thủ thuật',
		'tab_office'    => 'Văn phòng',
		'tab_linux'     => 'Linux & Server',
		'view_all'      => 'Xem tất cả',
		'sec_ai_rev'    => 'AI & Đánh giá chuyên sâu (Thông số · Bảo mật · TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => 'Theme & Plugin WordPress Miễn phí',
		'ft_desc'       => 'Các công cụ tối ưu SEO và kiểm toán hệ thống được phát triển và vận hành thực tế trên Gawao.com — hoàn toàn miễn phí.',
		'ft_btn'        => 'Xem kho miễn phí',
		'ft_webtools'   => 'Mở Công cụ Web trực tuyến',
	),
	'de' => array(
		'top_picks'     => 'Top-Themen des Tages',
		'read_min'      => '%d Min. Lesezeit',
		'has_video'     => 'Video',
		'hub_video_t'   => 'Video-Tutorials',
		'hub_video_s'   => 'Kompakte 2-Minuten-Anleitungen',
		'hub_ai_t'      => 'KI & Automatisierung',
		'hub_ai_s'      => 'Praxiswissen & KI-Tool-Tests',
		'hub_excel_t'   => 'Excel im Büro (16 Folgen)',
		'hub_excel_s'   => 'Formeln & Praxis-Workflows',
		'hub_word_t'    => 'Word im Büro (16 Folgen)',
		'hub_word_s'    => 'Professionelle Dokumente',
		'hub_free_t'    => 'Kostenlose WP-Tools',
		'hub_free_s'    => 'Themes & Plugins von Gawao',
		'sec_news'      => 'Tech-News, IT-Sicherheit & Trends',
		'view_all_news' => 'Alle News',
		'popular_week'  => 'Beliebt in dieser Woche',
		'sec_videos'    => 'Neueste Video-Tutorials',
		'sec_videos_s'  => 'Kurze Schritt-für-Schritt-Videos mit ausführlichem Praxisleitfaden',
		'view_all_vid'  => 'Alle Videos',
		'read_guide'    => 'Zum Artikel',
		'sec_guides'    => 'Ratgeber & Fehlerbehebung',
		'tab_all'       => 'Alle',
		'tab_tips'      => 'Tipps & Tricks',
		'tab_office'    => 'Office',
		'tab_linux'     => 'Linux & Server',
		'view_all'      => 'Alle ansehen',
		'sec_ai_rev'    => 'KI & Ausführliche Testberichte (Sicherheit · Datenschutz · TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => 'Kostenlose WordPress-Themes & Plugins',
		'ft_desc'       => 'Schlanke, produktionserprobte WordPress-Themes und SEO-/Server-Audit-Plugins aus der Gawao-Entwicklung – 100 % kostenlos.',
		'ft_btn'        => 'Alle Gratis-Tools',
		'ft_webtools'   => 'Online-Tools starten',
	),
	'fr' => array(
		'top_picks'     => 'À la une aujourd’hui',
		'read_min'      => '%d min de lecture',
		'has_video'     => 'Vidéo',
		'hub_video_t'   => 'Tutoriels vidéo',
		'hub_video_s'   => 'Guides vidéo courts de 2 min',
		'hub_ai_t'      => 'IA & Automatisation',
		'hub_ai_s'      => 'Guides pratiques & tests IA',
		'hub_excel_t'   => 'Excel au bureau (16 ép.)',
		'hub_excel_s'   => 'Formules & cas concrets',
		'hub_word_t'    => 'Word au bureau (16 ép.)',
		'hub_word_s'    => 'Mise en page professionnelle',
		'hub_free_t'    => 'Outils WP Gratuits',
		'hub_free_s'    => 'Thèmes & extensions Gawao',
		'sec_news'      => 'Actualités Tech, Cybersécurité & Tendances',
		'view_all_news' => 'Toute l’actu',
		'popular_week'  => 'Populaires cette semaine',
		'sec_videos'    => 'Derniers tutoriels vidéo',
		'sec_videos_s'  => 'Démonstrations courtes accompagnées de guides complets',
		'view_all_vid'  => 'Toutes les vidéos',
		'read_guide'    => 'Lire le guide',
		'sec_guides'    => 'Guides pratiques & Dépannage',
		'tab_all'       => 'Tous',
		'tab_tips'      => 'Astuces',
		'tab_office'    => 'Bureautique',
		'tab_linux'     => 'Linux & Serveur',
		'view_all'      => 'Voir tout',
		'sec_ai_rev'    => 'IA & Tests approfondis (Sécurité · Confidentialité · TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => 'Thèmes & Extensions WordPress Gratuits',
		'ft_desc'       => 'Outils légers développés et éprouvés en production sur Gawao.com, téléchargeables gratuitement.',
		'ft_btn'        => 'Voir les outils gratuits',
		'ft_webtools'   => 'Ouvrir les Outils Web',
	),
	'zh' => array(
		'top_picks'     => '今日精選焦點',
		'read_min'      => '閱讀 %d 分鐘',
		'has_video'     => '附影片',
		'hub_video_t'   => '實戰教學影片',
		'hub_video_s'   => '2 分鐘快速上手短片',
		'hub_ai_t'      => 'AI 與自動化專區',
		'hub_ai_s'      => '實用 AI 流程與工具評測',
		'hub_excel_t'   => 'Excel 實戰系列（16 篇）',
		'hub_excel_s'   => '上班族必學公式與報表',
		'hub_word_t'    => 'Word 實戰系列（16 篇）',
		'hub_word_s'    => '專業文件排版完整攻略',
		'hub_free_t'    => '免費 WordPress 資源',
		'hub_free_s'    => 'Gawao 團隊開發主題與外掛',
		'sec_news'      => '科技新聞、資安漏洞與產業動態',
		'view_all_news' => '查看全部新聞',
		'popular_week'  => '本週熱門排行',
		'sec_videos'    => '最新實戰教學影片',
		'sec_videos_s'  => '精簡步驟示範短片，搭配完整圖文操作指南',
		'view_all_vid'  => '全部影片',
		'read_guide'    => '閱讀完整教學',
		'sec_guides'    => '教學指南與系統排錯',
		'tab_all'       => '全部',
		'tab_tips'      => '實用技巧',
		'tab_office'    => '辦公軟體',
		'tab_linux'     => 'Linux 與伺服器',
		'view_all'      => '查看全部',
		'sec_ai_rev'    => 'AI 與深度評測（規格 · 資安架構 · 總持有成本 TCO）',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => '免費開源 WordPress 主題與外掛',
		'ft_desc'       => '由 Gawao.com 團隊親自開發並於正式環境驗證的輕量化佈景主題與 SEO／系統檢測外掛，100% 免費下載。',
		'ft_btn'        => '瀏覽免費資源',
		'ft_webtools'   => '開啟免費線上工具箱',
	),
	'es' => array(
		'top_picks'     => 'Destacados de hoy',
		'read_min'      => '%d min de lectura',
		'has_video'     => 'Vídeo',
		'hub_video_t'   => 'Videotutoriales',
		'hub_video_s'   => 'Guías prácticas de 2 min',
		'hub_ai_t'      => 'IA y Automatización',
		'hub_ai_s'      => 'Flujos prácticos y análisis de IA',
		'hub_excel_t'   => 'Excel para el trabajo (16)',
		'hub_excel_s'   => 'Fórmulas y hojas reales',
		'hub_word_t'    => 'Word para el trabajo (16)',
		'hub_word_s'    => 'Diseño profesional de documentos',
		'hub_free_t'    => 'Herramientas WP Gratis',
		'hub_free_s'    => 'Temas y plugins de Gawao',
		'sec_news'      => 'Noticias Tech, Ciberseguridad y Tendencias',
		'view_all_news' => 'Ver todas las noticias',
		'popular_week'  => 'Tendencias de la semana',
		'sec_videos'    => 'Últimos videotutoriales',
		'sec_videos_s'  => 'Demostraciones breves paso a paso junto con guías completas',
		'view_all_vid'  => 'Todos los vídeos',
		'read_guide'    => 'Leer guía',
		'sec_guides'    => 'Guías y Solución de Problemas',
		'tab_all'       => 'Todo',
		'tab_tips'      => 'Trucos Tech',
		'tab_office'    => 'Ofimática',
		'tab_linux'     => 'Linux y Servidor',
		'view_all'      => 'Ver todo',
		'sec_ai_rev'    => 'IA y Análisis en Profundidad (Especificaciones · Seguridad · TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => 'Temas y Plugins Gratuitos para WordPress',
		'ft_desc'       => 'Temas ligeros y plugins de auditoría SEO y servidor probados en producción en Gawao.com — 100 % gratuitos.',
		'ft_btn'        => 'Explorar recursos gratis',
		'ft_webtools'   => 'Abrir Herramientas Web',
	),
	'ja' => array(
		'top_picks'     => '今日の注目記事',
		'read_min'      => '読了 %d 分',
		'has_video'     => '動画あり',
		'hub_video_t'   => '動画チュートリアル',
		'hub_video_s'   => '2分でわかる実践解説クリップ',
		'hub_ai_t'      => 'AI・自動化ハブ',
		'hub_ai_s'      => '実践AIワークフロー＆徹底比較',
		'hub_excel_t'   => '実務Excel講座（全16回）',
		'hub_excel_s'   => '現場で使える関数＆集計シート',
		'hub_word_t'    => '実務Word講座（全16回）',
		'hub_word_s'    => '美しいビジネス文書作成術',
		'hub_free_t'    => '無料WordPressツール',
		'hub_free_s'    => 'Gawao公式テーマ＆プラグイン',
		'sec_news'      => 'テックニュース・サイバーセキュリティ速報',
		'view_all_news' => 'ニュース一覧',
		'popular_week'  => '今週の人気記事',
		'sec_videos'    => '最新の解説動画',
		'sec_videos_s'  => '短時間で手順がわかる動画と詳細なテキストガイド',
		'view_all_vid'  => '動画一覧',
		'read_guide'    => '記事を読む',
		'sec_guides'    => '使い方ガイド＆トラブル解決',
		'tab_all'       => 'すべて',
		'tab_tips'      => 'IT活用術',
		'tab_office'    => 'オフィス',
		'tab_linux'     => 'Linux・サーバー',
		'view_all'      => 'すべて見る',
		'sec_ai_rev'    => 'AI＆徹底レビュー（仕様・セキュリティ設計・12か月TCO）',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => '無料オープンソース WordPress テーマ＆プラグイン',
		'ft_desc'       => 'Gawao.com 本番環境で開発・実証された軽量テーマとSEO・サーバー監査プラグインを100%無料配布。',
		'ft_btn'        => '無料配布ツールを見る',
		'ft_webtools'   => '無料オンラインWebツール',
	),
	'ko' => array(
		'top_picks'     => '오늘의 주요 추천 글',
		'read_min'      => '%d분 분량',
		'has_video'     => '동영상',
		'hub_video_t'   => '동영상 튜토리얼',
		'hub_video_s'   => '2분 핵심 따라하기 클립',
		'hub_ai_t'      => 'AI & 자동화 허브',
		'hub_ai_s'      => '실전 AI 활용법 및 도구 리뷰',
		'hub_excel_t'   => '실무 Excel 시리즈 (16편)',
		'hub_excel_s'   => '직장인 필수 수식 & 실전 예제',
		'hub_word_t'    => '실무 Word 시리즈 (16편)',
		'hub_word_s'    => '깔끔한 비즈니스 문서 서식',
		'hub_free_t'    => '무료 WordPress 도구',
		'hub_free_s'    => 'Gawao 자체 제작 테마 & 플러그인',
		'sec_news'      => '테크 뉴스 · 사이버 보안 & 글로벌 트렌드',
		'view_all_news' => '뉴스 전체보기',
		'popular_week'  => '이번 주 인기 글',
		'sec_videos'    => '최신 동영상 튜토리얼',
		'sec_videos_s'  => '짧고 명확한 단계별 실습 영상과 전체 텍스트 가이드',
		'view_all_vid'  => '동영상 전체보기',
		'read_guide'    => '전체 가이드 보기',
		'sec_guides'    => '가이드 & IT 문제 해결',
		'tab_all'       => '전체',
		'tab_tips'      => 'IT 활용팁',
		'tab_office'    => '오피스',
		'tab_linux'     => '리눅스 & 서버',
		'view_all'      => '전체보기',
		'sec_ai_rev'    => 'AI & 심층 리뷰 (스펙 · 보안 설계 · 12개월 TCO)',
		'ft_badge'      => 'GAWAO FREE TOOLS',
		'ft_title'      => '무료 오픈소스 WordPress 테마 & 플러그인',
		'ft_desc'       => 'Gawao.com 실서비스 환경에서 검증된 초경량 테마 및 SEO·서버 진단 플러그인을 100% 무료로 배포합니다.',
		'ft_btn'        => '무료 자료실 보기',
		'ft_webtools'   => '무료 온라인 웹 도구 열기',
	),
);
$t = isset( $ui_strings[ $cur_lang ] ) ? $ui_strings[ $cur_lang ] : $ui_strings['en'];

$base_q_args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);
if ( function_exists( 'pll_current_language' ) ) {
	$base_q_args['lang'] = $cur_lang;
}

// Helper: pick best badge category for a post
$pick_post_cat = function( $post_id, $prefer_ids = array() ) {
	$cats = get_the_category( $post_id );
	if ( empty( $cats ) ) {
		return null;
	}
	if ( ! empty( $prefer_ids ) ) {
		foreach ( $cats as $c ) {
			if ( in_array( (int) $c->term_id, $prefer_ids, true ) ) {
				return $c;
			}
		}
	}
	$primary = (int) get_post_meta( $post_id, 'rank_math_primary_category', true );
	if ( $primary > 0 ) {
		foreach ( $cats as $c ) {
			if ( (int) $c->term_id === $primary ) {
				return $c;
			}
		}
	}
	foreach ( $cats as $c ) {
		if ( (int) $c->parent > 0 ) {
			return $c;
		}
	}
	return $cats[0];
};

// ============================================================================
// 1. Query Hero Lead + 3 Diverse Top Picks
// ============================================================================
$hero_id = function_exists( 'chrysoberyl_get_hero_single_post_id' ) ? (int) chrysoberyl_get_hero_single_post_id() : 0;
if ( $hero_id > 0 && function_exists( 'pll_get_post_language' ) ) {
	$h_lang = pll_get_post_language( $hero_id, 'slug' );
	if ( $h_lang && $h_lang !== $cur_lang ) {
		$hero_id = 0;
	}
}
if ( $hero_id <= 0 || 'publish' !== get_post_status( $hero_id ) ) {
	$latest_one = get_posts( array_merge( $base_q_args, array( 'posts_per_page' => 1, 'fields' => 'ids' ) ) );
	$hero_id    = ! empty( $latest_one ) ? (int) $latest_one[0] : 0;
}
$hero_post = $hero_id > 0 ? get_post( $hero_id ) : null;

$used_hero_ids = $hero_id > 0 ? array( $hero_id ) : array();
$top_picks     = array();

// Diversify Top Picks (5 items): Tips, AI/Reviews, News, Office/Linux, Gadgets/Crypto + fallback to latest
$pick_buckets = array(
	array_filter( array( $cid_tips ) ),
	array_filter( array( $cid_reviews, $cid_ai ) ),
	array_filter( array( $cid_news ) ),
	array_filter( array( $cid_office, $cid_linux ) ),
	array_filter( array( $cid_gadgets, $cid_crypto ) ),
);
foreach ( $pick_buckets as $bucket_cids ) {
	if ( empty( $bucket_cids ) || count( $top_picks ) >= 5 ) {
		continue;
	}
	$found = get_posts( array_merge( $base_q_args, array(
		'posts_per_page' => 1,
		'category__in'   => $bucket_cids,
		'post__not_in'   => $used_hero_ids,
	) ) );
	if ( ! empty( $found ) ) {
		$top_picks[]     = $found[0];
		$used_hero_ids[] = (int) $found[0]->ID;
	}
}
if ( count( $top_picks ) < 5 ) {
	$fill = get_posts( array_merge( $base_q_args, array(
		'posts_per_page' => 5 - count( $top_picks ),
		'post__not_in'   => $used_hero_ids,
	) ) );
	foreach ( $fill as $fp ) {
		$top_picks[]     = $fp;
		$used_hero_ids[] = (int) $fp->ID;
	}
}

// Helper: render standard 3:2 card inside grids
$render_hm_card = function( $post_obj, $prefer_cids = array(), $extra_attrs = '' ) use ( $pick_post_cat, $t ) {
	$pid       = (int) $post_obj->ID;
	$permalink = function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $pid ) ) : get_permalink( $pid );
	$title     = get_the_title( $pid );
	$cat       = $pick_post_cat( $pid, $prefer_cids );
	$cat_name  = $cat ? $cat->name : '';
	$cat_link  = $cat ? get_category_link( $cat->term_id ) : '';
	$thumb_id  = get_post_thumbnail_id( $pid );
	$rt        = function_exists( 'chrysoberyl_get_reading_time' ) ? (int) chrysoberyl_get_reading_time( $pid ) : 0;
	$has_vid   = '' !== trim( (string) get_post_meta( $pid, '_gawao_video_url', true ) );
	?>
	<article class="gawao-hm-card group"<?php echo $extra_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<a href="<?php echo esc_url( $permalink ); ?>" class="gawao-hm-card-media" tabindex="-1" aria-hidden="true">
			<?php if ( $thumb_id ) : ?>
				<?php
				echo wp_get_attachment_image(
					$thumb_id,
					'chrysoberyl-card',
					false,
					array(
						'class'    => 'w-full h-full object-cover transition-transform duration-500 group-hover:scale-105',
						'alt'      => esc_attr( $title ),
						'loading'  => 'lazy',
						'decoding' => 'async',
						'sizes'    => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 360px',
					)
				);
				?>
			<?php else : ?>
				<span class="gawao-hm-noimg"><?php bloginfo( 'name' ); ?></span>
			<?php endif; ?>
			<?php if ( $has_vid ) : ?>
				<span class="gawao-hm-vid-chip">▶ <?php echo esc_html( $t['has_video'] ); ?></span>
			<?php endif; ?>
		</a>
		<div class="gawao-hm-card-body">
			<div>
				<?php if ( $cat_name && $cat_link ) : ?>
					<a href="<?php echo esc_url( $cat_link ); ?>" class="gawao-hm-card-cat"><?php echo esc_html( $cat_name ); ?></a>
				<?php endif; ?>
				<h3 class="gawao-hm-card-title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
				</h3>
			</div>
			<div class="gawao-hm-card-meta">
				<time datetime="<?php echo esc_attr( get_the_date( 'c', $pid ) ); ?>"><?php echo esc_html( get_the_date( '', $pid ) ); ?></time>
				<?php if ( $rt > 0 ) : ?>
					<span><?php echo esc_html( sprintf( $t['read_min'], $rt ) ); ?></span>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
};
?>

<div class="gawao-hm-wrap">

	<?php if ( $hero_post ) :
		$h_pid    = (int) $hero_post->ID;
		$h_link   = function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $h_pid ) ) : get_permalink( $h_pid );
		$h_title  = get_the_title( $h_pid );
		$h_exc    = has_excerpt( $h_pid ) ? get_the_excerpt( $h_pid ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $hero_post->post_content ) ), 26 );
		$h_thumb  = get_post_thumbnail_id( $h_pid );
		$h_cat    = $pick_post_cat( $h_pid );
		$h_rt     = function_exists( 'chrysoberyl_get_reading_time' ) ? (int) chrysoberyl_get_reading_time( $h_pid ) : 0;
	?>
	<!-- ZONE 1: BENTO HERO (1 High-LCP Lead + 3 Diverse Top Picks) -->
	<section class="gawao-hm-bento" aria-label="Featured stories">
		<article class="gawao-hm-lead group">
			<a href="<?php echo esc_url( $h_link ); ?>" class="gawao-hm-lead-media">
				<?php if ( $h_thumb ) : ?>
					<?php
					echo wp_get_attachment_image(
						$h_thumb,
						'chrysoberyl-hero',
						false,
						array(
							'class'         => 'w-full h-full object-cover transition-transform duration-500 group-hover:scale-105',
							'alt'           => esc_attr( $h_title ),
							'fetchpriority' => 'high',
							'loading'       => 'eager',
							'decoding'      => 'async',
							'sizes'         => '(max-width: 1024px) 100vw, 780px',
						)
					);
					?>
				<?php endif; ?>
			</a>
			<div class="gawao-hm-lead-body">
				<div class="gawao-hm-lead-topmeta">
					<?php if ( $h_cat ) : ?>
						<a href="<?php echo esc_url( get_category_link( $h_cat->term_id ) ); ?>" class="gawao-hm-pill-primary">
							<?php echo esc_html( $h_cat->name ); ?>
						</a>
					<?php endif; ?>
					<span class="gawao-hm-lead-date">
						<time datetime="<?php echo esc_attr( get_the_date( 'c', $h_pid ) ); ?>"><?php echo esc_html( get_the_date( '', $h_pid ) ); ?></time>
						<?php if ( $h_rt > 0 ) : ?>
							&bull; <?php echo esc_html( sprintf( $t['read_min'], $h_rt ) ); ?>
						<?php endif; ?>
					</span>
				</div>
				<h2 class="gawao-hm-lead-title">
					<a href="<?php echo esc_url( $h_link ); ?>"><?php echo esc_html( $h_title ); ?></a>
				</h2>
				<?php if ( $h_exc ) : ?>
					<p class="gawao-hm-lead-excerpt"><?php echo esc_html( wp_strip_all_tags( $h_exc ) ); ?></p>
				<?php endif; ?>
			</div>
		</article>

		<?php if ( ! empty( $top_picks ) ) : ?>
		<aside class="gawao-hm-picks" aria-label="<?php echo esc_attr( $t['top_picks'] ); ?>">
			<div class="gawao-hm-picks-hd">
				<span class="gawao-hm-bolt" aria-hidden="true">⚡</span>
				<h2><?php echo esc_html( $t['top_picks'] ); ?></h2>
			</div>
			<div class="gawao-hm-picks-list">
				<?php foreach ( $top_picks as $tp ) :
					$tp_id    = (int) $tp->ID;
					$tp_link  = function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $tp_id ) ) : get_permalink( $tp_id );
					$tp_title = get_the_title( $tp_id );
					$tp_thumb = get_post_thumbnail_id( $tp_id );
					$tp_cat   = $pick_post_cat( $tp_id );
					$tp_vid   = '' !== trim( (string) get_post_meta( $tp_id, '_gawao_video_url', true ) );
				?>
				<article class="gawao-hm-pick-item group">
					<a href="<?php echo esc_url( $tp_link ); ?>" class="gawao-hm-pick-thumb" tabindex="-1" aria-hidden="true">
						<?php if ( $tp_thumb ) : ?>
							<?php
							echo wp_get_attachment_image(
								$tp_thumb,
								'chrysoberyl-card',
								false,
								array(
									'class'    => 'w-full h-full object-cover transition-transform duration-300 group-hover:scale-105',
									'alt'      => esc_attr( $tp_title ),
									'loading'  => 'lazy',
									'decoding' => 'async',
									'sizes'    => '120px',
								)
							);
							?>
						<?php endif; ?>
					</a>
					<div class="gawao-hm-pick-info">
						<div class="gawao-hm-pick-catrow">
							<?php if ( $tp_cat ) : ?>
								<a href="<?php echo esc_url( get_category_link( $tp_cat->term_id ) ); ?>" class="gawao-hm-pick-cat"><?php echo esc_html( $tp_cat->name ); ?></a>
							<?php endif; ?>
							<?php if ( $tp_vid ) : ?>
								<span class="gawao-hm-pick-vtag">▶ <?php echo esc_html( $t['has_video'] ); ?></span>
							<?php endif; ?>
							<span class="gawao-hm-pick-date"><?php echo esc_html( get_the_date( '', $tp_id ) ); ?></span>
						</div>
						<h3><a href="<?php echo esc_url( $tp_link ); ?>"><?php echo esc_html( $tp_title ); ?></a></h3>
					</div>
				</article>
				<?php endforeach; ?>
			</div>
		</aside>
		<?php endif; ?>
	</section>
	<?php endif; ?>

	<?php
	// ============================================================================
	// ZONE 2: QUICK LEARNING HUBS & FREE TOOLS STRIP (4 cards)
	// ============================================================================
	$vid_hub_url   = $resolve_page_url( 'videos' );
	$excel_hub_url = $resolve_page_url( 'excel' );
	$word_hub_url  = $resolve_page_url( 'word' );
	$free_cat_url  = $cid_free > 0 ? get_category_link( $cid_free ) : '';
	$ai_cat_url    = $cid_ai > 0 ? get_category_link( $cid_ai ) : '';

	$hub_cards = array();
	if ( '' !== $vid_hub_url ) {
		$hub_cards[] = array(
			'url'   => $vid_hub_url,
			'badge' => '▶',
			'style' => 'red',
			'title' => $t['hub_video_t'],
			'sub'   => $t['hub_video_s'],
		);
	} elseif ( '' !== $ai_cat_url ) {
		$hub_cards[] = array(
			'url'   => $ai_cat_url,
			'badge' => 'AI',
			'style' => 'purple',
			'title' => $t['hub_ai_t'],
			'sub'   => $t['hub_ai_s'],
		);
	}
	if ( '' !== $excel_hub_url ) {
		$hub_cards[] = array(
			'url'   => $excel_hub_url,
			'badge' => 'XLS',
			'style' => 'green',
			'title' => $t['hub_excel_t'],
			'sub'   => $t['hub_excel_s'],
		);
	}
	if ( '' !== $word_hub_url ) {
		$hub_cards[] = array(
			'url'   => $word_hub_url,
			'badge' => 'DOC',
			'style' => 'blue',
			'title' => $t['hub_word_t'],
			'sub'   => $t['hub_word_s'],
		);
	} elseif ( '' !== $vid_hub_url && '' !== $ai_cat_url ) {
		// When Word Series Hub is still scheduled (future), fill the 4th slot with AI Hub so all 4 cards render symmetrically
		$hub_cards[] = array(
			'url'   => $ai_cat_url,
			'badge' => 'AI',
			'style' => 'purple',
			'title' => $t['hub_ai_t'],
			'sub'   => $t['hub_ai_s'],
		);
	}
	if ( '' !== $free_cat_url ) {
		$hub_cards[] = array(
			'url'   => $free_cat_url,
			'badge' => 'ZIP',
			'style' => 'amber',
			'title' => $t['hub_free_t'],
			'sub'   => $t['hub_free_s'],
		);
	}
	?>
	<?php if ( ! empty( $hub_cards ) ) : ?>
	<section class="gawao-hm-hubstrip" aria-label="Learning hubs">
		<?php foreach ( $hub_cards as $hc ) : ?>
			<a href="<?php echo esc_url( $hc['url'] ); ?>" class="gawao-hm-hubcard">
				<span class="gawao-hm-hubicon gawao-hm-hubicon--<?php echo esc_attr( $hc['style'] ); ?>" aria-hidden="true"><?php echo esc_html( $hc['badge'] ); ?></span>
				<span class="gawao-hm-hubtext">
					<strong><?php echo esc_html( $hc['title'] ); ?></strong>
					<small><?php echo esc_html( $hc['sub'] ); ?></small>
				</span>
			</a>
		<?php endforeach; ?>
	</section>
	<?php endif; ?>

	<?php
	// ★ MANUAL AD #1: Horizontal Leaderboard Pause Point
	if ( function_exists( 'gawao_smart_ads_render_home_slot' ) ) {
		gawao_smart_ads_render_home_slot( 'home_1' );
	}
	?>

	<?php
	// ============================================================================
	// ZONE 3: IT & CYBERSECURITY NEWS (2/3) + SIDEBAR (1/3 + STICKY AD #3)
	// ============================================================================
	$has_home_ad_2 = function_exists( 'gawao_smart_ads_get_home_slot_html' ) ? gawao_smart_ads_get_home_slot_html( 'home_2' ) : '';
	$news_needed   = ( '' !== $has_home_ad_2 ) ? 5 : 6;
	$news_cids     = array_filter( array( $cid_news, $cid_gadgets, $cid_crypto ) );
	$news_posts    = array();
	if ( ! empty( $news_cids ) ) {
		$news_posts = get_posts( array_merge( $base_q_args, array(
			'posts_per_page' => $news_needed,
			'category__in'   => $news_cids,
			'post__not_in'   => $hero_id > 0 ? array( $hero_id ) : array(),
		) ) );
	}
	if ( count( $news_posts ) < 4 ) {
		$existing_nids = array_map( function( $p ) { return (int) $p->ID; }, $news_posts );
		if ( $hero_id > 0 ) {
			$existing_nids[] = $hero_id;
		}
		$more_news = get_posts( array_merge( $base_q_args, array(
			'posts_per_page' => $news_needed - count( $news_posts ),
			'post__not_in'   => $existing_nids,
		) ) );
		$news_posts = array_merge( $news_posts, $more_news );
	}
	$news_more_url = $cid_news > 0 ? get_category_link( $cid_news ) : ( function_exists( 'pll_home_url' ) ? pll_home_url() . 'all-posts/' : home_url( '/all-posts/' ) );
	?>
	<section class="gawao-hm-zone3">
		<div class="gawao-hm-maincol">
			<div class="gawao-hm-sechd">
				<div class="gawao-hm-sectitle">
					<span class="gawao-hm-secbar gawao-hm-secbar--blue"></span>
					<h2><?php echo esc_html( $t['sec_news'] ); ?></h2>
				</div>
				<a href="<?php echo esc_url( $news_more_url ); ?>" class="gawao-hm-morelink">
					<?php echo esc_html( $t['view_all_news'] ); ?> &rarr;
				</a>
			</div>

			<div class="gawao-hm-grid2">
				<?php
				$n_idx = 0;
				foreach ( $news_posts as $np ) {
					$n_idx++;
					// Inject ★ MANUAL AD #2 seamlessly as Card #4 in the 2-column News Grid
					if ( 4 === $n_idx && '' !== $has_home_ad_2 ) {
						echo $has_home_ad_2; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					$render_hm_card( $np, $news_cids );
				}
				if ( $n_idx < 4 && '' !== $has_home_ad_2 ) {
					echo $has_home_ad_2; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		</div>

		<aside class="gawao-hm-sidecol" aria-label="Trending and sponsored">
			<?php
			$pop_query = function_exists( 'chrysoberyl_get_popular_posts' ) ? chrysoberyl_get_popular_posts( 5, 'views' ) : null;
			if ( ! $pop_query || ! $pop_query->have_posts() ) {
				$pop_query = function_exists( 'chrysoberyl_get_popular_posts' ) ? chrysoberyl_get_popular_posts( 5, 'date' ) : null;
			}
			if ( $pop_query && $pop_query->have_posts() ) :
			?>
			<div class="gawao-hm-popbox">
				<h3 class="gawao-hm-poptitle">
					<span aria-hidden="true">🔥</span>
					<?php echo esc_html( $t['popular_week'] ); ?>
				</h3>
				<div class="gawao-hm-poplist">
					<?php
					$rank = 0;
					while ( $pop_query->have_posts() ) :
						$pop_query->the_post();
						$rank++;
						$p_obj  = $pop_query->post;
						$p_link = function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $p_obj->ID ) ) : get_permalink( $p_obj->ID );
					?>
					<a href="<?php echo esc_url( $p_link ); ?>" class="gawao-hm-popitem">
						<span class="gawao-hm-popnum"><?php echo esc_html( str_pad( (string) $rank, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<span class="gawao-hm-poptext"><?php echo esc_html( $p_obj->post_title ); ?></span>
					</a>
					<?php endwhile; wp_reset_postdata(); ?>
				</div>
			</div>
			<?php endif; ?>

			<?php
			// ★ MANUAL AD #3: Desktop Sticky Sidebar Ad (300x600 / 300x250)
			if ( function_exists( 'gawao_smart_ads_render_home_slot' ) ) {
				gawao_smart_ads_render_home_slot( 'home_3' );
			}
			?>
		</aside>
	</section>

	<?php
	// ============================================================================
	// ZONE 4: DARK CINEMA VIDEO TUTORIALS SHELF (Auto-shows when language has videos)
	// ============================================================================
	$video_posts = get_posts( array_merge( $base_q_args, array(
		'posts_per_page' => 3,
		'meta_query'     => array(
			array(
				'key'     => '_gawao_video_url',
				'value'   => '',
				'compare' => '!=',
			),
		),
	) ) );
	if ( ! empty( $video_posts ) ) :
	?>
	<section class="gawao-hm-vidshelf" aria-label="<?php echo esc_attr( $t['sec_videos'] ); ?>">
		<div class="gawao-hm-sechd">
			<div class="gawao-hm-sectitle">
				<span class="gawao-hm-secbar gawao-hm-secbar--red"></span>
				<div>
					<h2><?php echo esc_html( $t['sec_videos'] ); ?></h2>
					<p class="gawao-hm-secsub"><?php echo esc_html( $t['sec_videos_s'] ); ?></p>
				</div>
			</div>
			<?php if ( '' !== $vid_hub_url ) : ?>
				<a href="<?php echo esc_url( $vid_hub_url ); ?>" class="gawao-hm-morelink gawao-hm-morelink--dark">
					<?php echo esc_html( $t['view_all_vid'] ); ?> &rarr;
				</a>
			<?php endif; ?>
		</div>

		<div class="gawao-hm-grid3">
			<?php foreach ( $video_posts as $vp ) :
				$v_pid  = (int) $vp->ID;
				$v_raw  = trim( (string) get_post_meta( $v_pid, '_gawao_video_url', true ) );
				$v_id   = function_exists( 'gawao_video_extract_youtube_id' ) ? gawao_video_extract_youtube_id( $v_raw ) : '';
				if ( '' === $v_id ) {
					continue;
				}
				$v_dur      = trim( (string) get_post_meta( $v_pid, '_gawao_video_duration', true ) );
				$v_link     = function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $v_pid ) ) : get_permalink( $v_pid );
				$v_title    = get_the_title( $v_pid );
				$v_thumb    = 'https://i.ytimg.com/vi/' . rawurlencode( $v_id ) . '/maxresdefault.jpg';
				$v_fallback = 'https://i.ytimg.com/vi/' . rawurlencode( $v_id ) . '/hqdefault.jpg';
			?>
			<article class="gawao-hm-vidcard">
				<div class="gawao-hm-vidstage" data-yt-id="<?php echo esc_attr( $v_id ); ?>">
					<button type="button" class="gawao-hm-vidplay" aria-label="Play <?php echo esc_attr( $v_title ); ?>">
						<img src="<?php echo esc_url( $v_thumb ); ?>" data-yt-fallback="<?php echo esc_url( $v_fallback ); ?>" alt="<?php echo esc_attr( $v_title ); ?>" loading="lazy" decoding="async" />
						<span class="gawao-hm-playcircle" aria-hidden="true">▶</span>
						<?php if ( '' !== $v_dur ) : ?>
							<span class="gawao-hm-viddur"><?php echo esc_html( $v_dur ); ?></span>
						<?php endif; ?>
					</button>
				</div>
				<div class="gawao-hm-vidbody">
					<h3><a href="<?php echo esc_url( $v_link ); ?>"><?php echo esc_html( $v_title ); ?></a></h3>
					<div class="gawao-hm-vidfoot">
						<a href="<?php echo esc_url( $v_link ); ?>"><?php echo esc_html( $t['read_guide'] ); ?> &rarr;</a>
						<a href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . rawurlencode( $v_id ) ); ?>" target="_blank" rel="noopener">YouTube &nearr;</a>
					</div>
				</div>
			</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	// ============================================================================
	// ZONE 5: GUIDES & TROUBLESHOOTING (Instant 0-ms Sub-Category Tabs)
	// ============================================================================
	$guide_tabs = array(
		'tips'   => array( 'cid' => $cid_tips,   'label' => $t['tab_tips'] ),
		'office' => array( 'cid' => $cid_office, 'label' => $t['tab_office'] ),
		'linux'  => array( 'cid' => $cid_linux,  'label' => $t['tab_linux'] ),
	);
	$tab_posts  = array();
	$all_pool   = array();
	$seen_gids  = array();

	foreach ( $guide_tabs as $tkey => $tinfo ) {
		if ( $tinfo['cid'] <= 0 ) {
			continue;
		}
		$gposts = get_posts( array_merge( $base_q_args, array(
			'posts_per_page' => 4,
			'category__in'   => array( $tinfo['cid'] ),
		) ) );
		if ( ! empty( $gposts ) ) {
			$tab_posts[ $tkey ] = $gposts;
			foreach ( $gposts as $gp ) {
				if ( ! isset( $seen_gids[ $gp->ID ] ) ) {
					$seen_gids[ $gp->ID ] = $tkey;
					$all_pool[]           = $gp;
				}
			}
		}
	}
	usort( $all_pool, function( $a, $b ) {
		return strcmp( $b->post_date_gmt, $a->post_date_gmt );
	} );
	$all_top4       = array_slice( $all_pool, 0, 4 );
	$all_top4_ids   = array_map( function( $p ) { return (int) $p->ID; }, $all_top4 );
	$guides_cat_url = $cid_guides > 0 ? get_category_link( $cid_guides ) : ( $cid_tips > 0 ? get_category_link( $cid_tips ) : '' );

	if ( ! empty( $all_pool ) ) :
	?>
	<section class="gawao-hm-guides" data-hm-guides>
		<div class="gawao-hm-sechd gawao-hm-sechd--wrap">
			<div class="gawao-hm-sectitle">
				<span class="gawao-hm-secbar gawao-hm-secbar--green"></span>
				<h2><?php echo esc_html( $t['sec_guides'] ); ?></h2>
			</div>
			<div class="gawao-hm-tabs" role="tablist">
				<button type="button" class="gawao-hm-tab is-active" data-hm-tab="all" role="tab" aria-selected="true">
					<?php echo esc_html( $t['tab_all'] ); ?>
				</button>
				<?php foreach ( $guide_tabs as $tkey => $tinfo ) :
					if ( empty( $tab_posts[ $tkey ] ) ) {
						continue;
					}
				?>
				<button type="button" class="gawao-hm-tab" data-hm-tab="<?php echo esc_attr( $tkey ); ?>" role="tab" aria-selected="false">
					<?php echo esc_html( $tinfo['label'] ); ?>
				</button>
				<?php endforeach; ?>
				<?php if ( '' !== $guides_cat_url ) : ?>
					<a href="<?php echo esc_url( $guides_cat_url ); ?>" class="gawao-hm-morelink">
						<?php echo esc_html( $t['view_all'] ); ?> &rarr;
					</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="gawao-hm-grid4">
			<?php
			// Render unique cards across tabs with membership flags so switching tabs takes 0 ms
			$card_memberships = array();
			$card_objects     = array();
			foreach ( $tab_posts as $tkey => $plist ) {
				foreach ( $plist as $gp ) {
					$card_objects[ $gp->ID ]            = $gp;
					$card_memberships[ $gp->ID ][ $tkey ] = true;
				}
			}
			foreach ( $card_objects as $gid => $gp_obj ) {
				$in_all     = in_array( (int) $gid, $all_top4_ids, true );
				$tab_tokens = array_keys( $card_memberships[ $gid ] );
				if ( $in_all ) {
					$tab_tokens[] = 'all';
				}
				$hidden_attr = $in_all ? '' : ' hidden';
				$extra       = ' data-hm-card-tabs="' . esc_attr( implode( ' ', $tab_tokens ) ) . '"' . $hidden_attr;
				$render_hm_card( $gp_obj, array_filter( array( $cid_tips, $cid_office, $cid_linux ) ), $extra );
			}
			?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	// ★ MANUAL AD #4: High-CPC Section Divider before AI & Deep Reviews
	if ( function_exists( 'gawao_smart_ads_render_home_slot' ) ) {
		gawao_smart_ads_render_home_slot( 'home_4' );
	}
	?>

	<?php
	// ============================================================================
	// ZONE 6A: AI & IN-DEPTH REVIEWS (3-Column High-CPC Shelf)
	// ============================================================================
	$ai_rev_cids  = array_filter( array( $cid_reviews, $cid_ai ) );
	$ai_rev_posts = ! empty( $ai_rev_cids ) ? get_posts( array_merge( $base_q_args, array(
		'posts_per_page' => 3,
		'category__in'   => $ai_rev_cids,
	) ) ) : array();
	$ai_rev_url   = $cid_reviews > 0 ? get_category_link( $cid_reviews ) : $ai_cat_url;

	if ( ! empty( $ai_rev_posts ) ) :
	?>
	<section class="gawao-hm-aireviews">
		<div class="gawao-hm-sechd">
			<div class="gawao-hm-sectitle">
				<span class="gawao-hm-secbar gawao-hm-secbar--purple"></span>
				<h2><?php echo esc_html( $t['sec_ai_rev'] ); ?></h2>
			</div>
			<?php if ( '' !== $ai_rev_url ) : ?>
				<a href="<?php echo esc_url( $ai_rev_url ); ?>" class="gawao-hm-morelink">
					<?php echo esc_html( $t['view_all'] ); ?> &rarr;
				</a>
			<?php endif; ?>
		</div>
		<div class="gawao-hm-grid3">
			<?php
			foreach ( $ai_rev_posts as $arp ) {
				$render_hm_card( $arp, $ai_rev_cids );
			}
			?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	// ============================================================================
	// ZONE 6B: GAWAO FREE TOOLS EVERGREEN SPOTLIGHT (Never falls off Homepage!)
	// ============================================================================
	$free_posts = $cid_free > 0 ? get_posts( array_merge( $base_q_args, array(
		'posts_per_page' => 3,
		'category__in'   => array( $cid_free ),
	) ) ) : array();
	if ( ! empty( $free_posts ) && '' !== $free_cat_url ) :
	?>
	<section class="gawao-hm-freetools" aria-label="<?php echo esc_attr( $t['ft_title'] ); ?>">
		<div class="gawao-hm-ft-intro">
			<span class="gawao-hm-ft-badge">✦ <?php echo esc_html( $t['ft_badge'] ); ?></span>
			<h2><?php echo esc_html( $t['ft_title'] ); ?></h2>
			<p><?php echo esc_html( $t['ft_desc'] ); ?></p>
			<div style="display:flex;flex-wrap:wrap;gap:0.65rem;align-items:center;">
				<?php if ( class_exists( 'Gawao_WT_I18n' ) ) : ?>
					<a href="<?php echo esc_url( Gawao_WT_I18n::get_hub_url( $cur_lang ) ); ?>" class="gawao-hm-ft-btn">
						⚡ <?php echo esc_html( $t['ft_webtools'] ); ?> &rarr;
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( $free_cat_url ); ?>" class="gawao-hm-ft-btn">
					<?php echo esc_html( $t['ft_btn'] ); ?> &rarr;
				</a>
			</div>
		</div>
		<div class="gawao-hm-ft-grid">
			<?php foreach ( $free_posts as $fp_item ) :
				$fp_id    = (int) $fp_item->ID;
				$fp_link  = function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $fp_id ) ) : get_permalink( $fp_id );
				$fp_title = get_the_title( $fp_id );
				$fp_thumb = get_post_thumbnail_id( $fp_id );
			?>
			<a href="<?php echo esc_url( $fp_link ); ?>" class="gawao-hm-ft-card group">
				<?php if ( $fp_thumb ) : ?>
					<div class="gawao-hm-ft-thumb">
						<?php
						echo wp_get_attachment_image(
							$fp_thumb,
							'chrysoberyl-card',
							false,
							array(
								'class'    => 'w-full h-full object-cover transition-transform duration-300 group-hover:scale-105',
								'alt'      => esc_attr( $fp_title ),
								'loading'  => 'lazy',
								'decoding' => 'async',
								'sizes'    => '260px',
							)
						);
						?>
					</div>
				<?php endif; ?>
				<strong><?php echo esc_html( $fp_title ); ?></strong>
			</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

</div>

<script id="gawao-hm-interactive-js">
(function() {
	// 1. Zone 5 Instant 0-ms Guide Sub-Category Tabs
	var guideSec = document.querySelector('[data-hm-guides]');
	if (guideSec) {
		var tabs = guideSec.querySelectorAll('[data-hm-tab]');
		var cards = guideSec.querySelectorAll('[data-hm-card-tabs]');
		tabs.forEach(function(btn) {
			btn.addEventListener('click', function() {
				var target = btn.getAttribute('data-hm-tab');
				tabs.forEach(function(b) {
					var active = b === btn;
					b.classList.toggle('is-active', active);
					b.setAttribute('aria-selected', active ? 'true' : 'false');
				});
				var shown = 0;
				cards.forEach(function(card) {
					var list = (' ' + (card.getAttribute('data-hm-card-tabs') || '') + ' ');
					var match = list.indexOf(' ' + target + ' ') !== -1 && shown < 4;
					if (match) {
						card.removeAttribute('hidden');
						shown++;
					} else {
						card.setAttribute('hidden', '');
					}
				});
			});
		});
	}

	// 2. Zone 4 YouTube Cover Fallback + Lite YouTube Click-to-Play (0 KB iframe until clicked)
	document.querySelectorAll('img[data-yt-fallback]').forEach(function(img) {
		var swap = function() {
			var fb = img.getAttribute('data-yt-fallback');
			if (fb && img.src !== fb) {
				img.src = fb;
			}
		};
		img.addEventListener('error', swap);
		img.addEventListener('load', function() {
			if (img.naturalWidth > 0 && img.naturalWidth <= 120) {
				swap();
			}
		});
		if (img.complete && (img.naturalWidth === 0 || img.naturalWidth <= 120)) {
			swap();
		}
	});
	document.querySelectorAll('.gawao-hm-vidstage[data-yt-id]').forEach(function(stage) {
		var btn = stage.querySelector('.gawao-hm-vidplay');
		if (!btn) return;
		btn.addEventListener('click', function() {
			var vid = stage.getAttribute('data-yt-id');
			if (!vid) return;
			var ifr = document.createElement('iframe');
			ifr.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(vid) + '?autoplay=1&rel=0';
			ifr.title = btn.getAttribute('aria-label') || 'YouTube video player';
			ifr.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			ifr.allowFullscreen = true;
			ifr.referrerPolicy = 'strict-origin-when-cross-origin';
			ifr.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;border:0;';
			stage.innerHTML = '';
			stage.appendChild(ifr);
		});
	});
})();
</script>
