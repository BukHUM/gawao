<?php
/**
 * Gawao Instant Search — Bilingual EN/TH Admin Dictionary & 9-Language Frontend Command Palette UI
 *
 * Admin UI adapts automatically to `get_user_locale()` (EN / TH).
 * Frontend Command Palette supports 9 languages out of the box:
 * TH, EN, VI, DE, FR, ZH, ES, JA, KO — zero external .mo loading overhead.
 *
 * @package Gawao_Instant_Search
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Search_I18n {

	/**
	 * Supported 2-letter frontend palette language codes.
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
		if ( isset( $_GET['gawao_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$override = sanitize_key( wp_unslash( $_GET['gawao_lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( in_array( $override, array( 'th', 'en' ), true ) ) {
				return $override;
			}
		}

		$locale = function_exists( 'get_user_locale' ) ? (string) get_user_locale() : (string) get_locale();
		$prefix = strtolower( substr( trim( $locale ), 0, 2 ) );

		return 'th' === $prefix ? 'th' : 'en';
	}

	/**
	 * Detect active frontend language slug ('th', 'en', 'vi', 'de', 'fr', 'zh', 'es', 'ja', 'ko').
	 *
	 * @param string $preferred Optional explicit language slug from Polylang / WPML shard.
	 * @return string
	 */
	public static function get_frontend_lang( $preferred = '' ) {
		$raw = trim( (string) $preferred );

		if ( '' === $raw && ! is_admin() ) {
			if ( function_exists( 'pll_current_language' ) ) {
				$pll = (string) pll_current_language( 'slug' );
				if ( '' !== $pll ) {
					$raw = $pll;
				}
			}
			if ( '' === $raw && has_filter( 'wpml_current_language' ) ) {
				$wpml = (string) apply_filters( 'wpml_current_language', null );
				if ( '' !== $wpml && 'all' !== $wpml ) {
					$raw = $wpml;
				}
			}
		}

		if ( '' === $raw ) {
			$raw = function_exists( 'get_locale' ) ? (string) get_locale() : 'en';
		}

		$prefix = strtolower( substr( trim( $raw ), 0, 2 ) );
		if ( in_array( $prefix, self::FRONTEND_LANGS, true ) ) {
			return $prefix;
		}

		return 'en';
	}

	/**
	 * Translate an admin UI key into EN or TH.
	 *
	 * @param string      $key  Admin dictionary key.
	 * @param string|null $lang Optional explicit 'en' or 'th'.
	 * @return string
	 */
	public static function admin( $key, $lang = null ) {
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
	 * Return the 9-language Command Palette UI strings for a single language.
	 *
	 * @param string|null $lang Optional 2-letter language slug.
	 * @return array<string, string>
	 */
	public static function get_palette_strings( $lang = null ) {
		$code = self::get_frontend_lang( null !== $lang ? $lang : '' );
		$all  = self::get_palette_dictionary();

		return isset( $all[ $code ] ) ? $all[ $code ] : $all['en'];
	}

	/**
	 * 9-Language Frontend Command Palette Dictionary (TH, EN, VI, DE, FR, ZH, ES, JA, KO).
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_palette_dictionary() {
		return array(
			'en' => array(
				'placeholder' => 'Search articles, guides & tools...',
				'pinned'      => 'Pinned Quick Links',
				'recent'      => 'Recent Searches',
				'results'     => 'Search Results',
				'no_results'  => 'No results found',
				'try_again'   => 'Try different keywords or browse quick links.',
				'loading'     => 'Loading instant index...',
				'clear'       => 'Clear',
				'nav'         => 'Navigate',
				'open'        => 'Open',
				'close'       => 'Close',
				'hint_full'   => '↑↓ Navigate · ↵ Open · ESC Close',
				'btn_label'   => 'Search...',
			),
			'th' => array(
				'placeholder' => 'ค้นหาบทความ คู่มือ และเครื่องมือ...',
				'pinned'      => 'ลิงก์ด่วนแนะนำ',
				'recent'      => 'การค้นหาล่าสุด',
				'results'     => 'ผลการค้นหา',
				'no_results'  => 'ไม่พบผลลัพธ์ที่ตรงกัน',
				'try_again'   => 'ลองใช้คำค้นหาอื่น หรือเลือกจากลิงก์ด่วนด้านล่าง',
				'loading'     => 'กำลังโหลดดัชนีค้นหา...',
				'clear'       => 'ล้างประวัติ',
				'nav'         => 'เลื่อนดู',
				'open'        => 'เปิดหน้า',
				'close'       => 'ปิดหน้าต่าง',
				'hint_full'   => '↑↓ เลื่อนดู · ↵ เปิดหน้า · ESC ปิด',
				'btn_label'   => 'ค้นหา...',
			),
			'vi' => array(
				'placeholder' => 'Tìm kiếm bài viết, hướng dẫn & công cụ...',
				'pinned'      => 'Liên kết nhanh đã ghim',
				'recent'      => 'Tìm kiếm gần đây',
				'results'     => 'Kết quả tìm kiếm',
				'no_results'  => 'Không tìm thấy kết quả',
				'try_again'   => 'Hãy thử từ khóa khác hoặc xem liên kết nhanh.',
				'loading'     => 'Đang tải chỉ mục...',
				'clear'       => 'Xóa',
				'nav'         => 'Di chuyển',
				'open'        => 'Mở',
				'close'       => 'Đóng',
				'hint_full'   => '↑↓ Di chuyển · ↵ Mở · ESC Đóng',
				'btn_label'   => 'Tìm kiếm...',
			),
			'de' => array(
				'placeholder' => 'Artikel, Anleitungen & Tools durchsuchen...',
				'pinned'      => 'Angepinnte Schnelllinks',
				'recent'      => 'Letzte Suchanfragen',
				'results'     => 'Suchergebnisse',
				'no_results'  => 'Keine Ergebnisse gefunden',
				'try_again'   => 'Versuchen Sie andere Suchbegriffe.',
				'loading'     => 'Suchindex wird geladen...',
				'clear'       => 'Löschen',
				'nav'         => 'Navigieren',
				'open'        => 'Öffnen',
				'close'       => 'Schließen',
				'hint_full'   => '↑↓ Navigieren · ↵ Öffnen · ESC Schließen',
				'btn_label'   => 'Suchen...',
			),
			'fr' => array(
				'placeholder' => 'Rechercher articles, guides et outils...',
				'pinned'      => 'Liens rapides épinglés',
				'recent'      => 'Recherches récentes',
				'results'     => 'Résultats de recherche',
				'no_results'  => 'Aucun résultat trouvé',
				'try_again'   => 'Essayez d’autres mots-clés ou liens rapides.',
				'loading'     => 'Chargement de l’index...',
				'clear'       => 'Effacer',
				'nav'         => 'Naviguer',
				'open'        => 'Ouvrir',
				'close'       => 'Fermer',
				'hint_full'   => '↑↓ Naviguer · ↵ Ouvrir · ESC Fermer',
				'btn_label'   => 'Rechercher...',
			),
			'zh' => array(
				'placeholder' => '搜索文章、指南与工具...',
				'pinned'      => '置顶快捷链接',
				'recent'      => '最近搜索',
				'results'     => '搜索结果',
				'no_results'  => '未找到匹配结果',
				'try_again'   => '请尝试其他关键词或浏览快捷链接。',
				'loading'     => '正在加载搜索索引...',
				'clear'       => '清除',
				'nav'         => '选择',
				'open'        => '打开',
				'close'       => '关闭',
				'hint_full'   => '↑↓ 选择 · ↵ 打开 · ESC 关闭',
				'btn_label'   => '搜索...',
			),
			'es' => array(
				'placeholder' => 'Buscar artículos, guías y herramientas...',
				'pinned'      => 'Enlaces rápidos fijados',
				'recent'      => 'Búsquedas recientes',
				'results'     => 'Resultados de búsqueda',
				'no_results'  => 'No se encontraron resultados',
				'try_again'   => 'Prueba con otras palabras clave.',
				'loading'     => 'Cargando índice...',
				'clear'       => 'Borrar',
				'nav'         => 'Navegar',
				'open'        => 'Abrir',
				'close'       => 'Cerrar',
				'hint_full'   => '↑↓ Navegar · ↵ Abrir · ESC Cerrar',
				'btn_label'   => 'Buscar...',
			),
			'ja' => array(
				'placeholder' => '記事・ガイド・ツールを検索...',
				'pinned'      => '固定クイックリンク',
				'recent'      => '最近の検索',
				'results'     => '検索結果',
				'no_results'  => '一致する結果が見つかりません',
				'try_again'   => '別のキーワードをお試しください。',
				'loading'     => 'インデックスを読み込み中...',
				'clear'       => 'クリア',
				'nav'         => '移動',
				'open'        => '開く',
				'close'       => '閉じる',
				'hint_full'   => '↑↓ 移動 · ↵ 開く · ESC 閉じる',
				'btn_label'   => '検索...',
			),
			'ko' => array(
				'placeholder' => '문서, 가이드 및 도구 검색...',
				'pinned'      => '고정 빠른 링크',
				'recent'      => '최근 검색어',
				'results'     => '검색 결과',
				'no_results'  => '검색 결과가 없습니다',
				'try_again'   => '다른 키워드로 다시 검색해 보세요.',
				'loading'     => '검색 색인 불러오는 중...',
				'clear'       => '지우기',
				'nav'         => '이동',
				'open'        => '열기',
				'close'       => '닫기',
				'hint_full'   => '↑↓ 이동 · ↵ 열기 · ESC 닫기',
				'btn_label'   => '검색...',
			),
		);
	}

	/**
	 * Bilingual EN / TH Admin UI Dictionary.
	 *
	 * @return array<string, array<string, string>>
	 */
	private static function get_admin_dictionary() {
		return array(
			'settings_link'       => array(
				'en' => 'Settings',
				'th' => 'ตั้งค่า',
			),
			'page_title'          => array(
				'en' => 'Gawao Instant Search (Ctrl+K)',
				'th' => 'Gawao Instant Search (ค้นหาทันใจ Ctrl+K)',
			),
			'page_subtitle'       => array(
				'en' => 'Zero-DB Command Palette search powered by static per-language JSON shards — 0 MySQL queries per search, zero guest cookies, CF-Cache HIT safe.',
				'th' => 'ระบบค้นหา Command Palette ความเร็วสูงจากไฟล์ Static JSON แยกตามภาษา — 0 MySQL Query ต่อการค้นหา ไร้คุกกี้ผู้เยี่ยมชม รองรับ Cloudflare Cache HIT 100%',
			),
			'badge_zero_db'       => array(
				'en' => '0 DB Queries · CF-Cache HIT',
				'th' => '0 DB Query · รองรับ CF-Cache HIT',
			),
			'btn_rebuild_now'     => array(
				'en' => 'Rebuild Static Index Now',
				'th' => 'สร้างไฟล์ดัชนี JSON ใหม่ทันที',
			),
			'btn_test_live'       => array(
				'en' => 'Test Command Palette Live (Ctrl+K)',
				'th' => 'ทดสอบ Command Palette สด (Ctrl+K)',
			),
			'btn_save'            => array(
				'en' => 'Save Settings & Sync Index',
				'th' => 'บันทึกการตั้งค่าและอัปเดตดัชนี',
			),
			'saved_notice'        => array(
				'en' => 'Settings saved and static JSON search index synchronized.',
				'th' => 'บันทึกการตั้งค่าและอัปเดตไฟล์ดัชนีค้นหา Static JSON เรียบร้อยแล้ว',
			),
			'kpi_items'           => array(
				'en' => 'Indexed Items',
				'th' => 'รายการในดัชนีทั้งหมด',
			),
			'kpi_items_sub'       => array(
				'en' => 'Published posts & pages ready',
				'th' => 'บทความและหน้าที่เผยแพร่แล้ว',
			),
			'kpi_files'           => array(
				'en' => 'Static JSON Files & Size',
				'th' => 'ไฟล์ Static JSON และขนาดรวม',
			),
			'kpi_files_sub'       => array(
				'en' => 'Lazy-loaded only on Ctrl+K',
				'th' => 'โหลดเฉพาะเมื่อกด Ctrl+K เท่านั้น',
			),
			'kpi_db'              => array(
				'en' => 'DB Queries per Search',
				'th' => 'จำนวน DB Query ต่อการค้นหา',
			),
			'kpi_db_sub'          => array(
				'en' => 'Zero admin-ajax.php load',
				'th' => 'ไม่เรียก admin-ajax.php 100%',
			),
			'kpi_langs'           => array(
				'en' => 'Active Languages',
				'th' => 'ภาษาที่เปิดใช้งานดัชนี',
			),
			'kpi_langs_sub'       => array(
				'en' => '9 UI languages built-in',
				'th' => 'รองรับ UI 9 ภาษาอัตโนมัติ',
			),
			'tab_index'           => array(
				'en' => 'Index Status & Post Types',
				'th' => 'สถานะดัชนี & ประเภทเนื้อหา',
			),
			'tab_ux'              => array(
				'en' => 'Command Palette UX & Pinned Links',
				'th' => 'ปรับแต่ง UX & ลิงก์ด่วนแนะนำ',
			),
			'tab_shortcode'       => array(
				'en' => 'Shortcode, Menu Trigger & Live Test',
				'th' => 'Shortcode, เมนูลัด & ทดสอบสด',
			),
			'shards_title'        => array(
				'en' => 'Per-Language Static JSON Shards (uploads/gawao-search/)',
				'th' => 'ตารางไฟล์ Static JSON แยกตามภาษา (uploads/gawao-search/)',
			),
			'shards_desc'         => array(
				'en' => 'Browsers download 0 KB on initial page load and lazily fetch only the active language JSON file on first Ctrl+K or trigger hover.',
				'th' => 'หน้าเว็บเริ่มต้นโหลด JSON 0 KB และจะดึงเฉพาะไฟล์ภาษาปัจจุบันเมื่อผู้ใช้กด Ctrl+K หรือชี้ปุ่มค้นหาครั้งแรกเท่านั้น',
			),
			'col_lang'            => array(
				'en' => 'Language / Shard',
				'th' => 'ภาษา / Shard',
			),
			'col_file'            => array(
				'en' => 'Static JSON File',
				'th' => 'ชื่อไฟล์ Static JSON',
			),
			'col_count'           => array(
				'en' => 'Items',
				'th' => 'จำนวนรายการ',
			),
			'col_size'            => array(
				'en' => 'Raw Size (Est. Gzip)',
				'th' => 'ขนาดไฟล์ (ประมาณการ Gzip)',
			),
			'col_built'           => array(
				'en' => 'Last Built',
				'th' => 'อัปเดตล่าสุด',
			),
			'scope_title'         => array(
				'en' => 'Indexing Scope & SEO Privacy',
				'th' => 'ขอบเขตการทำดัชนี & ความปลอดภัย SEO',
			),
			'lbl_enabled'         => array(
				'en' => 'Enable Frontend Command Palette',
				'th' => 'เปิดใช้งาน Command Palette หน้าเว็บ',
			),
			'lbl_enabled_desc'    => array(
				'en' => 'Loads lightweight Vanilla CSS + JS (< 9 KB total, zero jQuery, zero cookies) on the frontend.',
				'th' => 'โหลด Vanilla CSS + JS ขนาดเบา (< 9 KB รวมกัน ไม่พึ่ง jQuery และไม่สร้างคุกกี้) บนหน้าเว็บ',
			),
			'lbl_post_types'      => array(
				'en' => 'Indexed Public Post Types',
				'th' => 'ประเภทเนื้อหา (Post Types) ที่ต้องการทำดัชนี',
			),
			'lbl_post_types_desc' => array(
				'en' => 'Password-protected posts and non-published drafts/private items are strictly excluded so private text never enters JSON.',
				'th' => 'บทความที่ตั้งรหัสผ่าน (Password-protected) และฉบับร่าง/ส่วนตัวจะถูกตัดออกเสมอ เพื่อไม่ให้ข้อมูลลับรั่วไหลในไฟล์ JSON',
			),
			'lbl_noindex'         => array(
				'en' => 'Exclude SEO noindex Posts',
				'th' => 'ซ่อนหน้าที่ตั้งค่า SEO noindex',
			),
			'lbl_noindex_desc'    => array(
				'en' => 'Automatically skips posts marked noindex in Rank Math, Yoast SEO, SEOPress, or The SEO Framework.',
				'th' => 'ข้ามหน้าหรือบทความที่ตั้งค่า noindex ใน Rank Math, Yoast SEO, SEOPress หรือ The SEO Framework อัตโนมัติ',
			),
			'lbl_thumbs'          => array(
				'en' => 'Include Small Thumbnails in Results',
				'th' => 'แสดงรูปปกขนาดย่อในผลการค้นหา',
			),
			'lbl_thumbs_desc'     => array(
				'en' => 'Adds thumbnail URL (`thumbnail` size) to result rows when available.',
				'th' => 'เพิ่ม URL รูปขนาดย่อในรายการค้นหาเพื่อความสวยงามและสังเกตง่าย',
			),
			'lbl_rel_urls'        => array(
				'en' => 'Compact Relative Permalinks',
				'th' => 'บีบอัดลิงก์แบบ Relative URL',
			),
			'lbl_rel_urls_desc'   => array(
				'en' => 'Stores `/sample-post/` instead of full domain URLs to shrink JSON size by 15–25%.',
				'th' => 'บันทึกเฉพาะ `/sample-post/` แทนโดเมนเต็ม ช่วยลดขนาดไฟล์ JSON ลงอีก 15–25%',
			),
			'ux_title'            => array(
				'en' => 'Keyboard Shortcuts & Theme Integration',
				'th' => 'คีย์ลัดแป้นพิมพ์ & การเชื่อมต่อธีม',
			),
			'lbl_ctrl_k'          => array(
				'en' => 'Enable Ctrl+K / Cmd+K Shortcut',
				'th' => 'เปิดคีย์ลัด Ctrl+K / Cmd+K',
			),
			'lbl_slash'           => array(
				'en' => 'Enable "/" Quick-Focus Shortcut',
				'th' => 'เปิดคีย์ลัดปุ่ม "/" เพื่อค้นหาทันที',
			),
			'lbl_slash_desc'      => array(
				'en' => 'Opens the Command Palette when pressing `/` outside input, textarea, or contenteditable fields.',
				'th' => 'กดปุ่ม `/` เพื่อเปิดหน้าต่างค้นหาได้ทันที (ไม่ทำงานซ้อนขณะพิมพ์ในช่องข้อความหรือฟอร์ม)',
			),
			'lbl_hijack'          => array(
				'en' => 'Hijack Theme Search Inputs & Buttons',
				'th' => 'เชื่อมช่องค้นหาของธีมเข้ากับ Command Palette',
			),
			'lbl_hijack_desc'     => array(
				'en' => 'Intercepts clicks/focus on `.search-field`, `input[name="s"]`, and `[data-search-toggle]` to open the instant modal.',
				'th' => 'เมื่อคลิกช่อง `.search-field`, `input[name="s"]` หรือ `[data-search-toggle]` ของธีม จะเปิดหน้าต่างค้นหาทันใจให้อัตโนมัติ',
			),
			'lbl_accent'          => array(
				'en' => 'Accent Brand Color',
				'th' => 'สีหลักของหน้าต่างค้นหา (Accent Color)',
			),
			'lbl_max_results'     => array(
				'en' => 'Max Instant Results Shown',
				'th' => 'จำนวนผลลัพธ์สูงสุดที่แสดงต่อครั้ง',
			),
			'pinned_title'        => array(
				'en' => 'Pinned Quick Links (Shown When Search Input Is Empty)',
				'th' => 'ลิงก์ด่วนแนะนำ (แสดงเมื่อช่องค้นหายังว่าง)',
			),
			'pinned_desc'         => array(
				'en' => 'Guide visitors to popular tools, docs, or categories before they type. Format: Label | URL | Badge (optional 4th column: 2-letter language code like th or en).',
				'th' => 'แนะนำหน้ายอดนิยม คู่มือ หรือหมวดหมู่สำคัญทันทีที่เปิดหน้าต่าง รูปแบบ: ชื่อลิงก์ | URL | ป้ายกำกับ (ระบุรหัสภาษา เช่น th หรือ en ในคอลัมน์ที่ 4 ได้หากต้องการแยกภาษา)',
			),
			'btn_add_pin'         => array(
				'en' => '+ Add Quick Link Row',
				'th' => '+ เพิ่มแถวลิงก์ด่วน',
			),
			'test_card_title'     => array(
				'en' => 'Live Interactive Command Palette Preview',
				'th' => 'ทดสอบหน้าต่างค้นหา Command Palette แบบสด',
			),
			'test_card_desc'      => array(
				'en' => 'Click the button below (or press Ctrl+K / Cmd+K right now) to search your real static JSON index directly inside WordPress Admin.',
				'th' => 'คลิกปุ่มด้านล่าง (หรือกด Ctrl+K / Cmd+K ตอนนี้ได้เลย) เพื่อทดสอบค้นหาจากไฟล์ดัชนี JSON จริงของเว็บไซต์ทันที',
			),
			'embed_card_title'    => array(
				'en' => 'Shortcode, Navigation Menu & Block Triggers',
				'th' => 'วิธีติดปุ่มค้นหาด้วย Shortcode, เมนูนำทาง & Gutenberg Block',
			),
			'migrate_card_title'  => array(
				'en' => 'Replacing Ivory Search / SearchWP Live Ajax / FiboSearch',
				'th' => 'คำแนะนำการย้ายจาก Ivory Search / SearchWP Live Ajax',
			),
			'rebuilding'          => array(
				'en' => 'Rebuilding index...',
				'th' => 'กำลังสร้างดัชนี...',
			),
			'rebuild_done'        => array(
				'en' => 'Static JSON index rebuilt!',
				'th' => 'สร้างดัชนี JSON สำเร็จ!',
			),
			'copy'                => array(
				'en' => 'Copy',
				'th' => 'คัดลอก',
			),
			'copied'              => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
			),
		);
	}
}
