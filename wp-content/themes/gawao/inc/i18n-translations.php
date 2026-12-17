<?php
/**
 * Frontend Multilingual UI Translations (TH / EN / VI)
 * Ensures all theme UI strings, alerts, and system messages match the active Polylang / WP language.
 *
 * @package Gawao
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine active frontend language slug ('th', 'en', 'vi').
 *
 * @return string
 */
function gawao_get_active_lang_slug() {
	static $lang = null;
	if ( null !== $lang && ! wp_doing_ajax() ) {
		return $lang;
	}

	$slug = '';
	if ( function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language( 'slug' );
		if ( is_string( $pll ) && '' !== $pll ) {
			$slug = strtolower( $pll );
		}
	}

	if ( '' === $slug ) {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$slug   = strtolower( substr( (string) $locale, 0, 2 ) );
	}

	if ( strpos( $slug, 'zh' ) === 0 ) {
		$lang = 'zh';
	} elseif ( strpos( $slug, 'de' ) === 0 ) {
		$lang = 'de';
	} elseif ( strpos( $slug, 'fr' ) === 0 ) {
		$lang = 'fr';
	} elseif ( strpos( $slug, 'es' ) === 0 ) {
		$lang = 'es';
	} elseif ( strpos( $slug, 'ja' ) === 0 ) {
		$lang = 'ja';
	} elseif ( strpos( $slug, 'ko' ) === 0 ) {
		$lang = 'ko';
	} elseif ( strpos( $slug, 'vi' ) === 0 ) {
		$lang = 'vi';
	} elseif ( strpos( $slug, 'th' ) === 0 ) {
		$lang = 'th';
	} elseif ( strpos( $slug, 'en' ) === 0 ) {
		$lang = 'en';
	} else {
		$lang = '' !== $slug ? substr( $slug, 0, 2 ) : 'en';
	}

	return $lang;
}

/**
 * Frontend UI translation dictionary keyed by original PHP source string.
 *
 * @return array<string, array<string, string>>
 */
function gawao_get_ui_translations() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}

	$map = array(
		// Home & Feed
		'ข่าวล่าสุด' => array(
			'th' => 'ข่าวล่าสุด',
			'en' => 'Latest News',
			'vi' => 'Tin mới nhất',
		),
		'Latest News' => array(
			'th' => 'ข่าวล่าสุด',
			'en' => 'Latest News',
			'vi' => 'Tin mới nhất',
		),
		'Latest Stories' => array(
			'th' => 'เรื่องราวล่าสุด',
			'en' => 'Latest Stories',
			'vi' => 'Bài viết mới nhất',
		),
		'ดูทั้งหมด' => array(
			'th' => 'ดูทั้งหมด',
			'en' => 'View all',
			'vi' => 'Xem tất cả',
		),
		'โหลดข่าวเพิ่มเติม' => array(
			'th' => 'โหลดข่าวเพิ่มเติม',
			'en' => 'Load more stories',
			'vi' => 'Tải thêm bài viết',
		),
		'กำลังโหลด...' => array(
			'th' => 'กำลังโหลด...',
			'en' => 'Loading...',
			'vi' => 'Đang tải...',
		),
		'Read Story' => array(
			'th' => 'อ่านเรื่องราว',
			'en' => 'Read Story',
			'vi' => 'Đọc bài viết',
		),
		'Featured story' => array(
			'th' => 'เรื่องเด่น',
			'en' => 'Featured story',
			'vi' => 'Bài viết nổi bật',
		),
		'No image' => array(
			'th' => 'ไม่มีรูปภาพ',
			'en' => 'No image',
			'vi' => 'Không có hình ảnh',
		),
		'Pros, Cons & Compare' => array(
			'th' => 'ข้อดี-ข้อเสีย & เปรียบเทียบ',
			'en' => 'Pros, Cons & Compare',
			'vi' => 'Ưu nhược điểm & So sánh',
		),

		// Empty / Not Found / 404
		'ไม่พบข่าว' => array(
			'th' => 'ไม่พบข่าว',
			'en' => 'No posts found',
			'vi' => 'Không tìm thấy bài viết',
		),
		'ขออภัย ไม่พบเนื้อหาที่คุณกำลังมองหา ลองค้นหาด้วยคำอื่น' => array(
			'th' => 'ขออภัย ไม่พบเนื้อหาที่คุณกำลังมองหา ลองค้นหาด้วยคำอื่น',
			'en' => 'Sorry, we could not find what you are looking for. Try searching with different keywords.',
			'vi' => 'Rất tiếc, không tìm thấy nội dung bạn đang tìm kiếm. Hãy thử tìm với từ khóa khác.',
		),
		'พร้อมที่จะเผยแพร่โพสต์แรกของคุณแล้ว? <a href="%1$s">เริ่มที่นี่</a>.' => array(
			'th' => 'พร้อมที่จะเผยแพร่โพสต์แรกของคุณแล้ว? <a href="%1$s">เริ่มที่นี่</a>.',
			'en' => 'Ready to publish your first post? <a href="%1$s">Get started here</a>.',
			'vi' => 'Sẵn sàng đăng bài viết đầu tiên của bạn? <a href="%1$s">Bắt đầu tại đây</a>.',
		),
		'ดูเหมือนว่าเราไม่พบสิ่งที่คุณกำลังมองหา ลองค้นหาดู' => array(
			'th' => 'ดูเหมือนว่าเราไม่พบสิ่งที่คุณกำลังมองหา ลองค้นหาดู',
			'en' => 'It seems we cannot find what you are looking for. Perhaps searching can help.',
			'vi' => 'Có vẻ chúng tôi không tìm thấy nội dung bạn cần. Hãy thử tìm kiếm nhé.',
		),
		'ไม่พบผลการค้นหา' => array(
			'th' => 'ไม่พบผลการค้นหา',
			'en' => 'No results found',
			'vi' => 'Không tìm thấy kết quả',
		),
		'ลองใช้คำค้นหาอื่น หรือตรวจสอบการสะกด' => array(
			'th' => 'ลองใช้คำค้นหาอื่น หรือตรวจสอบการสะกด',
			'en' => 'Try different keywords or check your spelling.',
			'vi' => 'Hãy thử từ khóa khác hoặc kiểm tra lại chính tả.',
		),
		'ไม่พบหน้า' => array(
			'th' => 'ไม่พบหน้า',
			'en' => 'Page not found',
			'vi' => 'Không tìm thấy trang',
		),
		'The page you are looking for was not found' => array(
			'th' => 'ไม่พบหน้าที่คุณกำลังค้นหา',
			'en' => 'The page you are looking for was not found',
			'vi' => 'Không tìm thấy trang bạn đang tìm kiếm',
		),
		'The page you want may have been moved, removed, or the URL is incorrect.' => array(
			'th' => 'หน้าที่คุณต้องการอาจถูกย้าย ลบออก หรือ URL ไม่ถูกต้อง',
			'en' => 'The page you want may have been moved, removed, or the URL is incorrect.',
			'vi' => 'Trang bạn cần có thể đã bị di chuyển, xóa hoặc đường dẫn không đúng.',
		),
		'Or try searching for what you need' => array(
			'th' => 'หรือลองค้นหาสิ่งที่คุณต้องการ',
			'en' => 'Or try searching for what you need',
			'vi' => 'Hoặc thử tìm kiếm nội dung bạn cần',
		),
		'กลับหน้าแรก' => array(
			'th' => 'กลับหน้าแรก',
			'en' => 'Back to home',
			'vi' => 'Về trang chủ',
		),
		'Back to home' => array(
			'th' => 'กลับหน้าแรก',
			'en' => 'Back to home',
			'vi' => 'Về trang chủ',
		),
		'Back to top' => array(
			'th' => 'กลับขึ้นด้านบน',
			'en' => 'Back to top',
			'vi' => 'Lên đầu trang',
		),

		// Search
		'ค้นหาข่าวและเทคนิคไอที' => array(
			'th' => 'ค้นหาข่าวและเทคนิคไอที',
			'en' => 'Search Tech News & IT Tips',
			'vi' => 'Tìm kiếm tin công nghệ & thủ thuật CNTT',
		),
		'ค้นหาบทความ' => array(
			'th' => 'ค้นหาบทความ',
			'en' => 'Search articles',
			'vi' => 'Tìm kiếm bài viết',
		),
		'ค้นหา' => array(
			'th' => 'ค้นหา',
			'en' => 'Search',
			'vi' => 'Tìm kiếm',
		),
		'Search' => array(
			'th' => 'ค้นหา',
			'en' => 'Search',
			'vi' => 'Tìm kiếm',
		),
		'Search...' => array(
			'th' => 'ค้นหา...',
			'en' => 'Search...',
			'vi' => 'Tìm kiếm...',
		),
		'ค้นหา...' => array(
			'th' => 'ค้นหา...',
			'en' => 'Search...',
			'vi' => 'Tìm kiếm...',
		),
		'พิมพ์คำค้นหา...' => array(
			'th' => 'พิมพ์คำค้นหา...',
			'en' => 'Type to search...',
			'vi' => 'Nhập từ khóa tìm kiếm...',
			'de' => 'Suchbegriff eingeben...',
			'fr' => 'Rechercher...',
			'zh' => '輸入搜尋關鍵字...',
			'es' => 'Escribe para buscar...',
			'ja' => 'キーワードで検索...',
			'ko' => '검색어를 입력하세요...',
		),
		'กำลังค้นหา...' => array(
			'th' => 'กำลังค้นหา...',
			'en' => 'Searching...',
			'vi' => 'Đang tìm kiếm...',
			'de' => 'Suche läuft...',
			'fr' => 'Recherche en cours...',
			'zh' => '搜尋中...',
			'es' => 'Buscando...',
			'ja' => '検索中...',
			'ko' => '검색 중...',
		),
		'Search articles...' => array(
			'th' => 'ค้นหาบทความ...',
			'en' => 'Search articles...',
			'vi' => 'Tìm kiếm bài viết...',
		),
		'คำค้นยอดฮิต:' => array(
			'th' => 'คำค้นยอดฮิต:',
			'en' => 'Popular searches:',
			'vi' => 'Tìm kiếm phổ biến:',
		),
		'Popular Searches' => array(
			'th' => 'คำค้นยอดฮิต',
			'en' => 'Popular Searches',
			'vi' => 'Tìm kiếm phổ biến',
			'de' => 'Beliebte Suchanfragen',
			'fr' => 'Recherches populaires',
			'zh' => '熱門搜尋',
			'es' => 'Búsquedas populares',
			'ja' => 'よく検索されるキーワード',
			'ko' => '인기 검색어',
		),
		'ผลการค้นหา' => array(
			'th' => 'ผลการค้นหา',
			'en' => 'Search Results',
			'vi' => 'Kết quả tìm kiếm',
		),
		'ผลการค้นหาสำหรับ %s' => array(
			'th' => 'ผลการค้นหาสำหรับ %s',
			'en' => 'Search results for %s',
			'vi' => 'Kết quả tìm kiếm cho %s',
		),
		'รายการ' => array(
			'th' => 'รายการ',
			'en' => 'results',
			'vi' => 'kết quả',
		),
		'Close search' => array(
			'th' => 'ปิดการค้นหา',
			'en' => 'Close search',
			'vi' => 'Đóng tìm kiếm',
		),

		// Single Post, Meta & TOC
		'Author' => array(
			'th' => 'ผู้เขียน',
			'en' => 'Author',
			'vi' => 'Tác giả',
		),
		'About the author' => array(
			'th' => 'เกี่ยวกับผู้เขียน',
			'en' => 'About the author',
			'vi' => 'Về tác giả',
		),
		'All posts by author' => array(
			'th' => 'บทความทั้งหมดของผู้เขียน',
			'en' => 'All posts by author',
			'vi' => 'Tất cả bài viết của tác giả',
		),
		'อัปเดต %s' => array(
			'th' => 'อัปเดต %s',
			'en' => 'Updated %s',
			'vi' => 'Cập nhật %s',
		),
		'Last updated: %s' => array(
			'th' => 'อัปเดตล่าสุด: %s',
			'en' => 'Last updated: %s',
			'vi' => 'Cập nhật lần cuối: %s',
		),
		'Published: %s' => array(
			'th' => 'เผยแพร่: %s',
			'en' => 'Published: %s',
			'vi' => 'Đăng ngày: %s',
		),
		'%d minute to read' => array(
			'th' => 'อ่าน %d นาที',
			'en' => '%d minute to read',
			'vi' => '%d phút đọc',
		),
		'%d minutes to read' => array(
			'th' => 'อ่าน %d นาที',
			'en' => '%d minutes to read',
			'vi' => '%d phút đọc',
		),
		'%d min read' => array(
			'th' => 'อ่าน %d นาที',
			'en' => '%d min read',
			'vi' => '%d phút đọc',
		),
		'ago' => array(
			'th' => 'ที่แล้ว',
			'en' => 'ago',
			'vi' => 'trước',
		),
		'สารบัญ' => array(
			'th' => 'สารบัญ',
			'en' => 'Table of Contents',
			'vi' => 'Mục lục',
		),
		'Close table of contents' => array(
			'th' => 'ปิดสารบัญ',
			'en' => 'Close table of contents',
			'vi' => 'Đóng mục lục',
		),
		'แชร์' => array(
			'th' => 'แชร์',
			'en' => 'Share',
			'vi' => 'Chia sẻ',
		),
		'Copy link' => array(
			'th' => 'คัดลอกลิงก์',
			'en' => 'Copy link',
			'vi' => 'Sao chép liên kết',
		),
		'Share on %s' => array(
			'th' => 'แชร์ไปยัง %s',
			'en' => 'Share on %s',
			'vi' => 'Chia sẻ lên %s',
		),
		'ขยายภาพ' => array(
			'th' => 'ขยายภาพ',
			'en' => 'Zoom image',
			'vi' => 'Phóng to ảnh',
		),
		'ปิด' => array(
			'th' => 'ปิด',
			'en' => 'Close',
			'vi' => 'Đóng',
		),
		'Close' => array(
			'th' => 'ปิด',
			'en' => 'Close',
			'vi' => 'Đóng',
		),

		// Context-aware Language Switcher & Article Translations
		'Read this article in' => array(
			'th' => 'อ่านบทความนี้ในภาษาอื่น',
			'en' => 'Read this article in',
			'vi' => 'Đọc bài viết này bằng',
		),
		'Switch site edition' => array(
			'th' => 'เปลี่ยนไปหน้าแรกภาษาอื่น',
			'en' => 'Switch site edition',
			'vi' => 'Chuyển sang phiên bản khác',
		),
		'This article is only available in %s.' => array(
			'th' => 'บทความนี้มีเฉพาะภาษา%s',
			'en' => 'This article is only available in %s.',
			'vi' => 'Bài viết này chỉ có bằng %s.',
		),
		'Also available in:' => array(
			'th' => 'มีในภาษาอื่น:',
			'en' => 'Also available in:',
			'vi' => 'Có sẵn bằng:',
		),
		'Also available in' => array(
			'th' => 'มีในภาษาอื่น',
			'en' => 'Also available in',
			'vi' => 'Có sẵn bằng',
		),
		'Home' => array(
			'th' => 'หน้าแรก',
			'en' => 'Home',
			'vi' => 'Trang chủ',
		),
		'Choose your preferred language' => array(
			'th' => 'เลือกภาษาที่ต้องการใช้งาน',
			'en' => 'Choose your preferred language',
			'vi' => 'Chọn ngôn ngữ bạn muốn sử dụng',
		),
		'Current language' => array(
			'th' => 'ภาษาปัจจุบัน',
			'en' => 'Current language',
			'vi' => 'Ngôn ngữ hiện tại',
		),
		'Go to homepage' => array(
			'th' => 'ไปที่หน้าแรก',
			'en' => 'Go to homepage',
			'vi' => 'Đi tới trang chủ',
		),
		'Translated article' => array(
			'th' => 'อ่านฉบับแปลของบทความนี้',
			'en' => 'Read translated article',
			'vi' => 'Đọc bản dịch bài viết này',
		),

		// Sidebar & Widgets
		'ข่าวน่าสนใจ' => array(
			'th' => 'ข่าวน่าสนใจ',
			'en' => 'Featured News',
			'vi' => 'Tin nổi bật',
		),
		'บทความที่เกี่ยวข้อง' => array(
			'th' => 'บทความที่เกี่ยวข้อง',
			'en' => 'Related Articles',
			'vi' => 'Bài viết liên quan',
		),
		'บทความที่มีความเห็นมาก' => array(
			'th' => 'บทความที่มีความเห็นมาก',
			'en' => 'Most Commented',
			'vi' => 'Bình luận nhiều nhất',
		),
		'Categories' => array(
			'th' => 'หมวดหมู่',
			'en' => 'Categories',
			'vi' => 'Danh mục',
		),
		'Category' => array(
			'th' => 'หมวดหมู่',
			'en' => 'Category',
			'vi' => 'Danh mục',
		),
		'Recent Posts' => array(
			'th' => 'บทความล่าสุด',
			'en' => 'Recent Posts',
			'vi' => 'Bài viết gần đây',
		),
		'Trending Tags' => array(
			'th' => 'แท็กยอดนิยม',
			'en' => 'Trending Tags',
			'vi' => 'Thẻ phổ biến',
		),
		'Trending topics' => array(
			'th' => 'หัวข้อยอดนิยม',
			'en' => 'Trending topics',
			'vi' => 'Chủ đề thịnh hành',
		),
		'มาแรง:' => array(
			'th' => 'มาแรง:',
			'en' => 'Trending:',
			'vi' => 'Thịnh hành:',
		),
		'ยอดนิยม' => array(
			'th' => 'ยอดนิยม',
			'en' => 'Popular',
			'vi' => 'Phổ biến',
		),
		'บทความ' => array(
			'th' => 'บทความ',
			'en' => 'articles',
			'vi' => 'bài viết',
		),
		'ความเห็น' => array(
			'th' => 'ความเห็น',
			'en' => 'comments',
			'vi' => 'bình luận',
		),
		'ติดตามเรา' => array(
			'th' => 'ติดตามเรา',
			'en' => 'Follow Us',
			'vi' => 'Theo dõi chúng tôi',
		),
		'อาร์คิฟ' => array(
			'th' => 'คลังบทความ',
			'en' => 'Archives',
			'vi' => 'Lưu trữ',
		),
		'เลือกเดือน' => array(
			'th' => 'เลือกเดือน',
			'en' => 'Select month',
			'vi' => 'Chọn tháng',
		),
		'แสดงหมวดย่อย' => array(
			'th' => 'แสดงหมวดย่อย',
			'en' => 'Show subcategories',
			'vi' => 'Hiện danh mục con',
		),
		'แสดง/ซ่อนหมวดย่อย' => array(
			'th' => 'แสดง/ซ่อนหมวดย่อย',
			'en' => 'Toggle subcategories',
			'vi' => 'Hiện/Ẩn danh mục con',
		),
		'โฆษณา' => array(
			'th' => 'โฆษณา',
			'en' => 'Advertisement',
			'vi' => 'Quảng cáo',
		),
		'No popular posts found.' => array(
			'th' => 'ไม่พบบทความยอดนิยม',
			'en' => 'No popular posts found.',
			'vi' => 'Chưa có bài viết phổ biến.',
		),
		'No recent posts found.' => array(
			'th' => 'ไม่พบบทความล่าสุด',
			'en' => 'No recent posts found.',
			'vi' => 'Chưa có bài viết gần đây.',
		),
		'No tags found.' => array(
			'th' => 'ไม่พบแท็ก',
			'en' => 'No tags found.',
			'vi' => 'Không tìm thấy thẻ nào.',
		),

		// Pagination & Navigation
		'หน้าแรก' => array(
			'th' => 'หน้าแรก',
			'en' => 'Home',
			'vi' => 'Trang chủ',
		),
		'Home' => array(
			'th' => 'หน้าแรก',
			'en' => 'Home',
			'vi' => 'Trang chủ',
		),
		'ก่อนหน้า' => array(
			'th' => 'ก่อนหน้า',
			'en' => 'Previous',
			'vi' => 'Trước',
		),
		'ถัดไป' => array(
			'th' => 'ถัดไป',
			'en' => 'Next',
			'vi' => 'Tiếp',
		),
		'Menu' => array(
			'th' => 'เมนู',
			'en' => 'Menu',
			'vi' => 'Menu',
		),
		'Language' => array(
			'th' => 'ภาษา',
			'en' => 'Language',
			'vi' => 'Ngôn ngữ',
		),
		'Current' => array(
			'th' => 'ปัจจุบัน',
			'en' => 'Current',
			'vi' => 'Hiện tại',
		),
		'Choose your region or language' => array(
			'th' => 'เลือกภูมิภาคหรือภาษาของคุณ',
			'en' => 'Choose your region or language',
			'vi' => 'Chọn khu vực hoặc ngôn ngữ của bạn',
		),
		'Change language or region' => array(
			'th' => 'เปลี่ยนภาษาหรือภูมิภาค',
			'en' => 'Change language or region',
			'vi' => 'Đổi ngôn ngữ hoặc khu vực',
		),
		'Toggle dark mode' => array(
			'th' => 'สลับโหมดมืด/สว่าง',
			'en' => 'Toggle dark mode',
			'vi' => 'Chuyển chế độ tối/sáng',
		),
		'Skip to content' => array(
			'th' => 'ข้ามไปยังเนื้อหา',
			'en' => 'Skip to content',
			'vi' => 'Chuyển đến nội dung chính',
		),
		'All' => array(
			'th' => 'ทั้งหมด',
			'en' => 'All',
			'vi' => 'Tất cả',
		),
		'Archive' => array(
			'th' => 'คลังบทความ',
			'en' => 'Archive',
			'vi' => 'Lưu trữ',
		),
		'บทความล่าสุดจากทุกหมวดหมู่' => array(
			'th' => 'บทความล่าสุดจากทุกหมวดหมู่',
			'en' => 'Latest articles from all categories',
			'vi' => 'Bài viết mới nhất từ tất cả danh mục',
		),

		// Newsletter & Footer
		'Subscribe' => array(
			'th' => 'ติดตามข่าวสาร',
			'en' => 'Subscribe',
			'vi' => 'Đăng ký nhận tin',
		),
		'Sign up' => array(
			'th' => 'สมัคร',
			'en' => 'Sign up',
			'vi' => 'Đăng ký',
		),
		'Email address' => array(
			'th' => 'อีเมลของคุณ',
			'en' => 'Email address',
			'vi' => 'Địa chỉ email',
		),
		'Get the latest updates delivered to your inbox.' => array(
			'th' => 'รับข่าวสารและเทคนิคไอทีล่าสุดส่งตรงถึงอีเมลของคุณ',
			'en' => 'Get the latest updates delivered to your inbox.',
			'vi' => 'Nhận tin tức và thủ thuật CNTT mới nhất qua email.',
		),
		'ขอบคุณที่สมัครรับข่าวสาร!' => array(
			'th' => 'ขอบคุณที่สมัครรับข่าวสาร!',
			'en' => 'Thank you for subscribing!',
			'vi' => 'Cảm ơn bạn đã đăng ký nhận tin!',
		),
		'กรุณากรอกอีเมลให้ถูกต้อง' => array(
			'th' => 'กรุณากรอกอีเมลให้ถูกต้อง',
			'en' => 'Please enter a valid email address.',
			'vi' => 'Vui lòng nhập địa chỉ email hợp lệ.',
		),
		'ส่งคำขอถี่เกินไป กรุณาลองใหม่ภายหลัง' => array(
			'th' => 'ส่งคำขอถี่เกินไป กรุณาลองใหม่ภายหลัง',
			'en' => 'Too many requests. Please try again later.',
			'vi' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.',
		),
		'ไม่พลาดทุกเทรนด์' => array(
			'th' => 'ไม่พลาดทุกเทรนด์',
			'en' => 'Never miss a trend',
			'vi' => 'Đừng bỏ lỡ xu hướng',
		),
		'สมัครรับข่าวสารสรุปประจำวันส่งตรงถึงอีเมลของคุณ' => array(
			'th' => 'สมัครรับข่าวสารสรุปประจำวันส่งตรงถึงอีเมลของคุณ',
			'en' => 'Subscribe to get daily digests straight to your inbox.',
			'vi' => 'Đăng ký nhận bản tin tổng hợp hàng ngày qua email.',
		),
		'ใส่อีเมลของคุณ' => array(
			'th' => 'ใส่อีเมลของคุณ',
			'en' => 'Enter your email',
			'vi' => 'Nhập email của bạn',
		),
		'ติดตาม' => array(
			'th' => 'ติดตาม',
			'en' => 'Subscribe',
			'vi' => 'Đăng ký',
		),
		'About Us' => array(
			'th' => 'เกี่ยวกับเรา',
			'en' => 'About Us',
			'vi' => 'Về chúng tôi',
		),
		'Contact Us' => array(
			'th' => 'ติดต่อเรา',
			'en' => 'Contact Us',
			'vi' => 'Liên hệ',
		),
		'Privacy Policy' => array(
			'th' => 'นโยบายความเป็นส่วนตัว',
			'en' => 'Privacy Policy',
			'vi' => 'Chính sách bảo mật',
		),
		'Terms of Service' => array(
			'th' => 'เงื่อนไขการใช้งาน',
			'en' => 'Terms of Service',
			'vi' => 'Điều khoản sử dụng',
		),
		'Sitemap' => array(
			'th' => 'แผนผังเว็บไซต์',
			'en' => 'Sitemap',
			'vi' => 'Sơ đồ trang web',
		),
		'Privacy' => array(
			'th' => 'ความเป็นส่วนตัว',
			'en' => 'Privacy',
			'vi' => 'Bảo mật',
		),
		'Terms' => array(
			'th' => 'เงื่อนไข',
			'en' => 'Terms',
			'vi' => 'Điều khoản',
		),

		// Comments & Login Modal
		'Comments' => array(
			'th' => 'ความคิดเห็น',
			'en' => 'Comments',
			'vi' => 'Bình luận',
		),
		'Leave a Reply' => array(
			'th' => 'แสดงความคิดเห็น',
			'en' => 'Leave a Reply',
			'vi' => 'Để lại bình luận',
		),
		'Leave a Reply to %s' => array(
			'th' => 'ตอบกลับ %s',
			'en' => 'Leave a Reply to %s',
			'vi' => 'Trả lời %s',
		),
		'Cancel reply' => array(
			'th' => 'ยกเลิกการตอบกลับ',
			'en' => 'Cancel reply',
			'vi' => 'Hủy trả lời',
		),
		'Post Comment' => array(
			'th' => 'ส่งความคิดเห็น',
			'en' => 'Post Comment',
			'vi' => 'Gửi bình luận',
		),
		'Comment' => array(
			'th' => 'ความคิดเห็น',
			'en' => 'Comment',
			'vi' => 'Bình luận',
		),
		'Name' => array(
			'th' => 'ชื่อ',
			'en' => 'Name',
			'vi' => 'Tên',
		),
		'Email' => array(
			'th' => 'อีเมล',
			'en' => 'Email',
			'vi' => 'Email',
		),
		'Website' => array(
			'th' => 'เว็บไซต์',
			'en' => 'Website',
			'vi' => 'Trang web',
		),
		'Comments are closed.' => array(
			'th' => 'ปิดรับความคิดเห็นแล้ว',
			'en' => 'Comments are closed.',
			'vi' => 'Bình luận đã đóng.',
		),
		'Your comment is awaiting moderation.' => array(
			'th' => 'ความคิดเห็นของคุณกำลังรอการอนุมัติ',
			'en' => 'Your comment is awaiting moderation.',
			'vi' => 'Bình luận của bạn đang chờ kiểm duyệt.',
		),
		'Log in' => array(
			'th' => 'เข้าสู่ระบบ',
			'en' => 'Log in',
			'vi' => 'Đăng nhập',
		),
		'Username or Email' => array(
			'th' => 'ชื่อผู้ใช้หรืออีเมล',
			'en' => 'Username or Email',
			'vi' => 'Tên đăng nhập hoặc Email',
		),
		'Password' => array(
			'th' => 'รหัสผ่าน',
			'en' => 'Password',
			'vi' => 'Mật khẩu',
		),
		'Remember me' => array(
			'th' => 'จดจำฉันไว้',
			'en' => 'Remember me',
			'vi' => 'Ghi nhớ đăng nhập',
		),
		'Lost your password?' => array(
			'th' => 'ลืมรหัสผ่าน?',
			'en' => 'Lost your password?',
			'vi' => 'Quên mật khẩu?',
		),
		'Please enter username and password.' => array(
			'th' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน',
			'en' => 'Please enter username and password.',
			'vi' => 'Vui lòng nhập tên đăng nhập và mật khẩu.',
		),
		'Invalid username or password.' => array(
			'th' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',
			'en' => 'Invalid username or password.',
			'vi' => 'Tên đăng nhập hoặc mật khẩu không đúng.',
		),
		'Too many login attempts. Please wait a minute and try again.' => array(
			'th' => 'พยายามเข้าสู่ระบบมากเกินไป กรุณารอสักครู่แล้วลองใหม่',
			'en' => 'Too many login attempts. Please wait a minute and try again.',
			'vi' => 'Thử đăng nhập quá nhiều lần. Vui lòng đợi một phút và thử lại.',
		),
		'Too many requests. Please try again later.' => array(
			'th' => 'ส่งคำขอมากเกินไป กรุณาลองใหม่ภายหลัง',
			'en' => 'Too many requests. Please try again later.',
			'vi' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.',
		),
		'You must be <a href="#chrysoberyl-login-modal" class="chrysoberyl-login-trigger text-google-blue hover:underline font-medium" data-open-login-modal aria-label="%s">logged in</a> to post a comment.' => array(
			'th' => 'คุณต้อง<a href="#chrysoberyl-login-modal" class="chrysoberyl-login-trigger text-google-blue hover:underline font-medium" data-open-login-modal aria-label="%s">เข้าสู่ระบบ</a>ก่อนแสดงความคิดเห็น',
			'en' => 'You must be <a href="#chrysoberyl-login-modal" class="chrysoberyl-login-trigger text-google-blue hover:underline font-medium" data-open-login-modal aria-label="%s">logged in</a> to post a comment.',
			'vi' => 'Bạn cần <a href="#chrysoberyl-login-modal" class="chrysoberyl-login-trigger text-google-blue hover:underline font-medium" data-open-login-modal aria-label="%s">đăng nhập</a> để gửi bình luận.',
		),

		// Review / Comparison / FAQ
		'Compared' => array(
			'th' => 'เปรียบเทียบ',
			'en' => 'Compared',
			'vi' => 'So sánh',
		),
		'Product' => array(
			'th' => 'สินค้า',
			'en' => 'Product',
			'vi' => 'Sản phẩm',
		),
		'Rating' => array(
			'th' => 'คะแนน',
			'en' => 'Rating',
			'vi' => 'Đánh giá',
		),
		'Key feature' => array(
			'th' => 'จุดเด่น',
			'en' => 'Key feature',
			'vi' => 'Tính năng nổi bật',
		),
		'Price' => array(
			'th' => 'ราคา',
			'en' => 'Price',
			'vi' => 'Giá',
		),
		'Link' => array(
			'th' => 'ลิงก์',
			'en' => 'Link',
			'vi' => 'Liên kết',
		),
		'Pros' => array(
			'th' => 'ข้อดี',
			'en' => 'Pros',
			'vi' => 'Ưu điểm',
		),
		'Cons' => array(
			'th' => 'ข้อเสีย',
			'en' => 'Cons',
			'vi' => 'Nhược điểm',
		),
		'Our Top Pick' => array(
			'th' => 'แนะนำที่สุด',
			'en' => 'Our Top Pick',
			'vi' => 'Lựa chọn hàng đầu',
		),
		'Our Pick' => array(
			'th' => 'แนะนำ',
			'en' => 'Our Pick',
			'vi' => 'Đề xuất',
		),
		'Still have questions?' => array(
			'th' => 'ยังมีคำถามเพิ่มเติมหรือไม่?',
			'en' => 'Still have questions?',
			'vi' => 'Bạn vẫn còn câu hỏi?',
		),
		'Answers to questions people often ask about %s.' => array(
			'th' => 'คำตอบสำหรับคำถามที่พบบ่อยเกี่ยวกับ %s',
			'en' => 'Answers to questions people often ask about %s.',
			'vi' => 'Giải đáp các câu hỏi thường gặp về %s.',
		),
		'All links of %s for easy navigation' => array(
			'th' => 'รวมลิงก์ทั้งหมดของ %s เพื่อการเข้าถึงที่สะดวก',
			'en' => 'All links of %s for easy navigation',
			'vi' => 'Tất cả liên kết của %s giúp điều hướng dễ dàng',
		),
	);

	return $map;
}

/**
 * Admin UI translation dictionary (English default; switches to Thai when user selects Thai admin).
 * Covers strings not present in gawao-en_US.mo and ensures zero Thai leaks on English/other backends.
 *
 * @return array<string, array<string, string>>
 */
function gawao_get_admin_translations() {
	static $admin_map = null;
	if ( null !== $admin_map ) {
		return $admin_map;
	}

	$admin_map = array(
		// About Theme card
		'Gawao Theme is developed and maintained by' => array(
			'en' => 'Gawao Theme is developed and maintained by',
			'th' => 'ธีม Gawao พัฒนาและดูแลโดย',
		),
		'Development team:' => array(
			'en' => 'Development team:',
			'th' => 'ทีมผู้พัฒนา:',
		),
		'Tonkla IT' => array(
			'en' => 'Tonkla IT',
			'th' => 'ต้นกล้าไอที',
		),
		'Official website:' => array(
			'en' => 'Official website:',
			'th' => 'เว็บที่ใช้งานจริง:',
		),
		// General & Settings Header
		'ปรับแต่งโลโก้ หน้าแรก ฟุตเตอร์ การค้นหา สารบัญ และวิดเจ็ตของธีม Gawao' => array(
			'en' => 'Customize logo, homepage, footer, search, table of contents, and widgets for Gawao theme.',
			'th' => 'ปรับแต่งโลโก้ หน้าแรก ฟุตเตอร์ การค้นหา สารบัญ และวิดเจ็ตของธีม Gawao',
		),
		'แสดงชื่อไซต์ใน header' => array(
			'en' => 'Show Site Name in Header',
			'th' => 'แสดงชื่อไซต์ใน header',
		),
		'แสดงชื่อไซต์ข้างโลโก้' => array(
			'en' => 'Display site name next to logo',
			'th' => 'แสดงชื่อไซต์ข้างโลโก้',
		),
		'ปิดใช้เพื่อแสดงเฉพาะโลโก้โดยไม่มีชื่อไซต์' => array(
			'en' => 'Disable to display only the logo without the site name.',
			'th' => 'ปิดใช้เพื่อแสดงเฉพาะโลโก้โดยไม่มีชื่อไซต์',
		),
		'Hero Section (หน้าแรก)' => array(
			'en' => 'Hero Section (Homepage)',
			'th' => 'Hero Section (หน้าแรก)',
		),
		'รูปแบบการแสดง Hero บนหน้าแรก:' => array(
			'en' => 'Homepage Hero layout:',
			'th' => 'รูปแบบการแสดง Hero บนหน้าแรก:',
		),
		'เดี่ยว (หนึ่งรายการ)' => array(
			'en' => 'Single (Featured Story)',
			'th' => 'เดี่ยว (หนึ่งรายการ)',
		),
		'สไลด์ (หลายรายการ)' => array(
			'en' => 'Slider (Multiple Slides)',
			'th' => 'สไลด์ (หลายรายการ)',
		),
		'จำนวนสไลด์ (เมื่อเลือกแบบสไลด์):' => array(
			'en' => 'Number of slides (Slider mode):',
			'th' => 'จำนวนสไลด์ (เมื่อเลือกแบบสไลด์):',
		),
		'สไลด์' => array(
			'en' => 'slides',
			'th' => 'สไลด์',
		),
		'แบบเดี่ยว = แสดงโพสต์ Sticky หรือโพสต์ล่าสุด 1 รายการ | แบบสไลด์ = แสดง Breaking News หลายสไลด์' => array(
			'en' => 'Single = displays 1 sticky or latest post | Slider = displays multiple Breaking News slides.',
			'th' => 'แบบเดี่ยว = แสดงโพสต์ Sticky หรือโพสต์ล่าสุด 1 รายการ | แบบสไลด์ = แสดง Breaking News หลายสไลด์',
		),
		'หน้าเข้าสู่ระบบ (Login)' => array(
			'en' => 'Login Page',
			'th' => 'หน้าเข้าสู่ระบบ (Login)',
		),
		'ใช้สไตล์ธีม (หน้าเข้าสู่ระบบ 2 คอลัมน์สไตล์ Gawao)' => array(
			'en' => 'Use Gawao 2-column split login page design',
			'th' => 'ใช้สไตล์ธีม (หน้าเข้าสู่ระบบ 2 คอลัมน์สไตล์ Gawao)',
		),
		'ปิด = แสดงหน้าเข้าสู่ระบบแบบดั้งเดิมของ WordPress' => array(
			'en' => 'Disable to use the default WordPress login screen.',
			'th' => 'ปิด = แสดงหน้าเข้าสู่ระบบแบบดั้งเดิมของ WordPress',
		),
		'โหมดมืด (Dark Mode)' => array(
			'en' => 'Dark Mode',
			'th' => 'โหมดมืด (Dark Mode)',
		),
		'เปิดใช้งานปุ่มสลับ Dark Mode บนหน้าเว็บ' => array(
			'en' => 'Enable Dark Mode toggle button on frontend',
			'th' => 'เปิดใช้งานปุ่มสลับ Dark Mode บนหน้าเว็บ',
		),
		'ปิด = ซ่อนปุ่มสลับโหมดมืดบนแถบเมนูและแสดงโหมดสว่างตลอดเวลา' => array(
			'en' => 'Disable to hide the Dark Mode switch in navbar and always use Light Mode.',
			'th' => 'ปิด = ซ่อนปุ่มสลับโหมดมืดบนแถบเมนูและแสดงโหมดสว่างตลอดเวลา',
		),
		'แสดง Breadcrumbs บนมือถือ' => array(
			'en' => 'Show Breadcrumbs on Mobile',
			'th' => 'แสดง Breadcrumbs บนมือถือ',
		),
		'ปิดใช้จะซ่อน breadcrumbs บนหน้าจอขนาดเล็ก (มือถือ)' => array(
			'en' => 'Disable to hide breadcrumbs on small mobile screens.',
			'th' => 'ปิดใช้จะซ่อน breadcrumbs บนหน้าจอขนาดเล็ก (มือถือ)',
		),
		'จัดการเมนูที่ Appearance → Menus: ตำแหน่ง "Footer Menu" (แถวบนขวา) และ "Footer Copyright Menu" (แถวล่างซ้าย)' => array(
			'en' => 'Manage menus in Appearance → Menus: assign "Footer Menu" (top right) and "Footer Copyright Menu" (bottom left).',
			'th' => 'จัดการเมนูที่ Appearance → Menus: ตำแหน่ง "Footer Menu" (แถวบนขวา) และ "Footer Copyright Menu" (แถวล่างซ้าย)',
		),
		'กดปุ่ม Save Settings เพื่อบันทึกการตั้งค่าทั้งหมด' => array(
			'en' => 'Click Save Settings to apply all changes.',
			'th' => 'กดปุ่ม Save Settings เพื่อบันทึกการตั้งค่าทั้งหมด',
		),
		'มีการเปลี่ยนแปลงที่ยังไม่ได้บันทึก — กรุณากด Save Settings' => array(
			'en' => 'You have unsaved changes — click Save Settings to save.',
			'th' => 'มีการเปลี่ยนแปลงที่ยังไม่ได้บันทึก — กรุณากด Save Settings',
		),
		// Article Options metabox descriptions
		'Display the product review block in this article. Shortcode: [chrysoberyl_product_review] — วางในเนื้อหาโพสต์ที่ต้องการแสดงบล็อก (ไม่ต้องใส่ attribute ข้อมูลดึงจากฟิลด์ด้านล่าง)' => array(
			'en' => 'Display the product review block in this article. Shortcode: [chrysoberyl_product_review] (place anywhere in post content; data is pulled from the fields below).',
			'th' => 'แสดงบล็อกรีวิวสินค้าในบทความนี้ Shortcode: [chrysoberyl_product_review] — วางในเนื้อหาโพสต์ที่ต้องการแสดงบล็อก (ไม่ต้องใส่ attribute ข้อมูลดึงจากฟิลด์ด้านล่าง)',
		),
		'Display the pros and cons block. Shortcode: [chrysoberyl_pros_cons] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute ใส่รายการ Pros/Cons ด้านล่าง แยกบรรทัด)' => array(
			'en' => 'Display the pros and cons block. Shortcode: [chrysoberyl_pros_cons] (enter Pros/Cons one per line below).',
			'th' => 'แสดงบล็อกข้อดี-ข้อเสีย Shortcode: [chrysoberyl_pros_cons] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute ใส่รายการ Pros/Cons ด้านล่าง แยกบรรทัด)',
		),
		'Shortcode: [chrysoberyl_comparison_table] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute กรอก Table Heading และเพิ่ม Rows ด้านล่าง)' => array(
			'en' => 'Shortcode: [chrysoberyl_comparison_table] (fill in the Table Heading and add Rows below).',
			'th' => 'Shortcode: [chrysoberyl_comparison_table] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute กรอก Table Heading และเพิ่ม Rows ด้านล่าง)',
		),
		'Shortcode: [chrysoberyl_newsletter] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute กำหนด Heading / Subtext / ปุ่มด้านล่าง)' => array(
			'en' => 'Shortcode: [chrysoberyl_newsletter] (configure Heading, Subtext, and Button text below).',
			'th' => 'Shortcode: [chrysoberyl_newsletter] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute กำหนด Heading / Subtext / ปุ่มด้านล่าง)',
		),
	);

	return $admin_map;
}

/**
 * Filter gettext for 'gawao' domain (both frontend Polylang and backend user-locale with English default).
 */
function gawao_filter_gettext( $translation, $text, $domain ) {
	if ( 'gawao' !== $domain ) {
		return $translation;
	}

	if ( is_admin() && ! wp_doing_ajax() ) {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_user_locale();
		$lang   = ( strpos( (string) $locale, 'th' ) === 0 ) ? 'th' : 'en';
		$amap   = gawao_get_admin_translations();
		if ( isset( $amap[ $text ][ $lang ] ) ) {
			return $amap[ $text ][ $lang ];
		}
		// Replace any leftover "Chrysoberyl" brand name from legacy .mo translations
		if ( strpos( $translation, 'Chrysoberyl' ) !== false ) {
			$translation = str_replace( 'Chrysoberyl - Theme', 'Gawao', $translation );
			$translation = str_replace( 'Chrysoberyl', 'Gawao', $translation );
		}
		return $translation;
	}

	$lang  = gawao_get_active_lang_slug();
	$extra = array(
		'หน้าแรก' => array( 'de' => 'Startseite', 'fr' => 'Accueil', 'zh' => '首頁', 'es' => 'Inicio', 'ja' => 'ホーム', 'ko' => '홈' ),
		'ข่าวล่าสุด' => array( 'de' => 'Neueste Beiträge', 'fr' => 'Derniers articles', 'zh' => '最新文章', 'es' => 'Últimos artículos', 'ja' => '最新記事', 'ko' => '최신 글' ),
		'Latest News' => array( 'de' => 'Neueste Beiträge', 'fr' => 'Derniers articles', 'zh' => '最新文章', 'es' => 'Últimas noticias', 'ja' => '最新ニュース', 'ko' => '최신 뉴스' ),
		'ข่าวน่าสนใจ' => array( 'de' => 'Empfohlene Beiträge', 'fr' => 'À découvrir', 'zh' => '精選文章', 'es' => 'Destacados', 'ja' => '注目記事', 'ko' => '추천 글' ),
		'ยอดนิยม' => array( 'de' => 'Beliebt', 'fr' => 'Populaires', 'zh' => '熱門排行', 'es' => 'Populares', 'ja' => '人気記事', 'ko' => '인기 글' ),
		'หมวดหมู่' => array( 'de' => 'Kategorien', 'fr' => 'Catégories', 'zh' => '文章分類', 'es' => 'Categorías', 'ja' => 'カテゴリー', 'ko' => '카테고리' ),
		'สารบัญ' => array( 'de' => 'Inhaltsverzeichnis', 'fr' => 'Sommaire', 'zh' => '文章目錄', 'es' => 'Índice de contenidos', 'ja' => '目次', 'ko' => '목차' ),
		'บทความที่เกี่ยวข้อง' => array( 'de' => 'Ähnliche Beiträge', 'fr' => 'Articles similaires', 'zh' => '相關文章', 'es' => 'Artículos relacionados', 'ja' => '関連記事', 'ko' => '관련 글' ),
		'ดูทั้งหมด' => array( 'de' => 'Alle ansehen', 'fr' => 'Voir tout', 'zh' => '查看全部', 'es' => 'Ver todo', 'ja' => 'すべて見る', 'ko' => '전체보기' ),
		'โหลดข่าวเพิ่มเติม' => array( 'de' => 'Mehr laden', 'fr' => 'Charger plus', 'zh' => '載入更多', 'es' => 'Cargar más', 'ja' => 'さらに読み込む', 'ko' => '더 불러오기' ),
		'Author' => array( 'de' => 'Autor', 'fr' => 'Auteur', 'zh' => '作者', 'es' => 'Autor', 'ja' => '著者', 'ko' => '작성자' ),
		'ago' => array( 'de' => 'zuvor', 'fr' => 'plus tôt', 'zh' => '前', 'es' => 'atrás', 'ja' => '前', 'ko' => '전' ),
		'บทความ' => array( 'de' => 'Beiträge', 'fr' => 'articles', 'zh' => '篇文章', 'es' => 'artículos', 'ja' => '件の記事', 'ko' => '개의 글' ),
		'อัปเดต %s' => array( 'de' => 'Aktualisiert am %s', 'fr' => 'Mis à jour le %s', 'zh' => '更新於 %s', 'es' => 'Actualizado el %s', 'ja' => '%s 更新', 'ko' => '%s 업데이트' ),
		'About' => array( 'de' => 'Über', 'fr' => 'À propos de', 'zh' => '關於', 'es' => 'Acerca de', 'ja' => '当サイトについて', 'ko' => '소개' ),
		'More from us' => array( 'de' => 'Rubriken', 'fr' => 'Rubriques', 'zh' => '熱門分類', 'es' => 'Secciones', 'ja' => '主なカテゴリー', 'ko' => '주요 카테고리' ),
		'Support' => array( 'de' => 'Infos', 'fr' => 'Informations', 'zh' => '網站資訊', 'es' => 'Información', 'ja' => 'サイト情報', 'ko' => '사이트 정보' ),
		'Subscribe' => array( 'de' => 'Newsletter', 'fr' => 'Newsletter', 'zh' => '訂閱電子報', 'es' => 'Suscribirse', 'ja' => 'ニュースレター', 'ko' => '뉴스레터 구독' ),
		'Sitemap' => array( 'de' => 'Sitemap', 'fr' => 'Plan du site', 'zh' => '網站地圖', 'es' => 'Mapa del sitio', 'ja' => 'サイトマップ', 'ko' => '사이트맵' ),
		'Privacy Policy' => array( 'de' => 'Datenschutz', 'fr' => 'Confidentialité', 'zh' => '隱私權政策', 'es' => 'Política de privacidad', 'ja' => 'プライバシーポリシー', 'ko' => '개인정보 처리방침' ),
		'About Us' => array( 'de' => 'Über uns', 'fr' => 'À propos', 'zh' => '關於我們', 'es' => 'Sobre nosotros', 'ja' => '運営者情報', 'ko' => '소개' ),
	);
	if ( isset( $extra[ $text ][ $lang ] ) ) {
		return $extra[ $text ][ $lang ];
	}
	$map = gawao_get_ui_translations();
	if ( isset( $map[ $text ][ $lang ] ) ) {
		return $map[ $text ][ $lang ];
	}
	if ( 'th' !== $lang && isset( $map[ $text ]['en'] ) ) {
		return $map[ $text ]['en'];
	}
	return $translation;
}
add_filter( 'gettext', 'gawao_filter_gettext', 20, 3 );

/**
 * Filter ngettext for 'gawao' domain on frontend & AJAX requests.
 */
function gawao_filter_ngettext( $translation, $single, $plural, $number, $domain ) {
	if ( 'gawao' !== $domain ) {
		return $translation;
	}
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $translation;
	}
	$lang  = gawao_get_active_lang_slug();
	$n_ext = array(
		'%d minute to read'  => array( 'de' => '%d Min. Lesezeit', 'fr' => '%d min de lecture', 'zh' => '閱讀 %d 分鐘', 'es' => '%d min de lectura', 'ja' => '読了 %d 分', 'ko' => '%d분 분량' ),
		'%d minutes to read' => array( 'de' => '%d Min. Lesezeit', 'fr' => '%d min de lecture', 'zh' => '閱讀 %d 分鐘', 'es' => '%d min de lectura', 'ja' => '読了 %d 分', 'ko' => '%d분 분량' ),
		'%d min read'        => array( 'de' => '%d Min. Lesezeit', 'fr' => '%d min de lecture', 'zh' => '閱讀 %d 分鐘', 'es' => '%d min de lectura', 'ja' => '読了 %d 分', 'ko' => '%d분 분량' ),
	);
	$key = ( 1 === (int) $number ) ? $single : $plural;
	if ( isset( $n_ext[ $key ][ $lang ] ) ) {
		return $n_ext[ $key ][ $lang ];
	}
	$map = gawao_get_ui_translations();
	if ( isset( $map[ $key ][ $lang ] ) ) {
		return $map[ $key ][ $lang ];
	}
	if ( 'th' !== $lang && isset( $map[ $key ]['en'] ) ) {
		return $map[ $key ]['en'];
	}
	return $translation;
}
add_filter( 'ngettext', 'gawao_filter_ngettext', 20, 5 );

/**
 * Translate default Thai TOC title when no per-language override is set for EN/VI.
 *
 * @param string $title Raw TOC title from option.
 * @return string
 */
function gawao_localize_toc_title( $title ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $title;
	}
	$trimmed = trim( (string) $title );
	if ( '' === $trimmed || 'สารบัญ' === $trimmed ) {
		return __( 'สารบัญ', 'gawao' );
	}
	return $title;
}

/**
 * Translate default Thai footer copyright text when no per-language override is set for EN/VI.
 *
 * @param string $text Raw footer copyright text.
 * @return string
 */
/**
 * Centralized 6-language SEO metadata dictionary (taglines, homepage descriptions, latest-news descriptions).
 *
 * @param string $lang 2-letter Polylang slug.
 * @return array{tagline:string,footer_tagline:string,home_desc:string,latest_desc:string,cat_tpl:string}
 */
function gawao_get_multilang_seo_pack( $lang = '' ) {
	if ( '' === $lang ) {
		$lang = gawao_get_active_lang_slug();
	}
	$packs = array(
		'th' => array(
			'tagline'        => 'สาระไอที เทคนิคการใช้งาน และอัปเดตเทรนด์อนาคตก่อนใคร เกาะติดข่าวไอที รีวิวแกดเจ็ต และสรุปโลกคริปโตฉบับเข้าใจง่าย',
			'footer_tagline' => 'สาระไอที ความปลอดภัยไซเบอร์ AI & คู่มือใช้งานจริง',
			'home_desc'      => 'อัปเดตข่าวไอทีและความปลอดภัยไซเบอร์ คู่มือแก้ปัญหา Windows/Linux ซีรีส์สอน Excel & Word รีวิวแกดเจ็ต AI คริปโตวอลเล็ต และแจกธีม-ปลั๊กอิน WordPress ฟรี',
			'latest_desc'    => 'รวมข่าวไอทีล่าสุด แจ้งเตือนช่องโหว่ความปลอดภัย (CVE) คู่มือแก้ปัญหาคอมพิวเตอร์ รีวิวอุปกรณ์ AI และเทคนิคการทำงานอัปเดตใหม่ทุกวันจาก Gawao.com',
			'cat_tpl'        => 'รวมบทความ ข่าวสาร และคู่มือใช้งานจริงในหมวด %s จากกองบรรณาธิการ Gawao.com',
		),
		'en' => array(
			'tagline'        => 'Tech News, Cybersecurity, IT Guides, AI & Hardware Reviews',
			'footer_tagline' => 'Tech, Cybersecurity, AI & Practical IT Guides',
			'home_desc'      => 'Tech & cybersecurity news, Windows/Linux troubleshooting, Excel & Word guides, in-depth AI, gadget & crypto wallet reviews, plus free WordPress tools.',
			'latest_desc'    => 'Latest technology news, CVE cybersecurity alerts, step-by-step IT troubleshooting guides, and in-depth AI & hardware reviews on Gawao.com.',
			'cat_tpl'        => 'Practical guides, deep-dive reviews, and latest updates in %s from Gawao.com.',
		),
		'vi' => array(
			'tagline'        => 'Tin Công Nghệ, An Ninh Mạng, Thủ Thuật CNTT, AI & Đánh Giá',
			'footer_tagline' => 'Cập nhật Công nghệ, An ninh mạng, AI & Thủ thuật CNTT',
			'home_desc'      => 'Cập nhật tin công nghệ & an ninh mạng, thủ thuật sửa lỗi Windows/Linux, hướng dẫn Excel & Word, đánh giá AI, thiết bị, ví cứng và công cụ WordPress miễn phí.',
			'latest_desc'    => 'Tổng hợp tin tức công nghệ mới nhất, cảnh báo lỗ hổng bảo mật (CVE), thủ thuật sửa lỗi máy tính và đánh giá chuyên sâu mỗi ngày trên Gawao.com.',
			'cat_tpl'        => 'Tổng hợp bài viết, hướng dẫn thực hành và phân tích chuyên sâu thuộc chuyên mục %s trên Gawao.com.',
		),
		'de' => array(
			'tagline'        => 'Tech-News, IT-Sicherheit, Praxis-Ratgeber, KI & Testberichte',
			'footer_tagline' => 'Tech-News, IT-Sicherheit, KI & Praxis-Ratgeber',
			'home_desc'      => 'Aktuelle Tech- & IT-Sicherheitsnews, Windows-/Linux-Praxisratgeber, Excel- & Word-Tutorials, fundierte KI-, Gadget- & Wallet-Tests sowie freie WordPress-Tools.',
			'latest_desc'    => 'Neueste Technologie-Nachrichten, CVE-Sicherheitswarnungen, praxisnahe IT-Anleitungen und ausführliche Hardware- & KI-Testberichte auf Gawao.com.',
			'cat_tpl'        => 'Praxisnahe Anleitungen, aktuelle Analysen und Testberichte im Bereich %s auf Gawao.com.',
		),
		'fr' => array(
			'tagline'        => 'Actualités Tech, Cybersécurité, Guides IT, IA & Tests',
			'footer_tagline' => 'Actualités Tech, Cybersécurité, IA & Guides Pratiques',
			'home_desc'      => 'Actualités tech & cybersécurité, guides Windows/Linux, tutoriels Excel & Word, tests IA, gadgets & wallets crypto, plus thèmes et plugins WordPress gratuits.',
			'latest_desc'    => 'Dernières actualités technologiques, alertes de cybersécurité (CVE), tutoriels informatiques pas à pas et tests approfondis sur Gawao.com.',
			'cat_tpl'        => 'Guides pratiques, analyses techniques et derniers articles de la rubrique %s sur Gawao.com.',
		),
		'zh' => array(
			'tagline'        => '科技新聞、資安漏洞通報、IT 實戰教學、AI 與硬體評測',
			'footer_tagline' => '科技新聞、資安防護、AI 與 IT 實戰指南',
			'home_desc'      => '掌握最新科技與資安新聞、Windows／Linux 系統排錯指南、Excel 與 Word 辦公室實戰教學、AI 與硬體錢包深度評測，以及免費 WordPress 主題與外掛資源。',
			'latest_desc'    => '最新全球科技新聞、CVE 資安漏洞修補通報、電腦與伺服器排錯教學及 AI／3C 深度評測總整理 — Gawao.com。',
			'cat_tpl'        => '整理 Gawao.com「%s」分類下的最新文章、實戰教學與深度評測解析。',
		),
		'es' => array(
			'tagline'        => 'Noticias Tech, Ciberseguridad, Guías IT, IA y Análisis',
			'footer_tagline' => 'Tecnología, Ciberseguridad, IA y Guías Prácticas de TI',
			'home_desc'      => 'Noticias de tecnología y ciberseguridad, solución de errores en Windows y Linux, cursos de Excel y Word, análisis de IA y billeteras cripto, y plugins gratuitos para WordPress.',
			'latest_desc'    => 'Últimas noticias tecnológicas, alertas de vulnerabilidades CVE, tutoriales paso a paso de informática y análisis en profundidad en Gawao.com.',
			'cat_tpl'        => 'Guías prácticas, análisis detallados y últimos artículos en la categoría %s de Gawao.com.',
		),
		'ja' => array(
			'tagline'        => 'テックニュース・サイバーセキュリティ・実践ITガイド・AI＆徹底レビュー',
			'footer_tagline' => 'テクノロジー・セキュリティ・AI＆実践ITナレッジ',
			'home_desc'      => '最新テック＆セキュリティ情報、Windows／Linuxトラブル解決ガイド、実務Excel・Word講座、AI・ガジェット・ハードウェアウォレット徹底レビュー、無料WordPressツール配布。',
			'latest_desc'    => '最新のテクノロジーニュース、CVE脆弱性対策、PC・サーバー実践ガイド、AI・ハードウェア徹底レビュー一覧 — Gawao.com。',
			'cat_tpl'        => 'Gawao.com「%s」カテゴリーの実践ガイド・最新解説・徹底レビュー記事一覧。',
		),
		'ko' => array(
			'tagline'        => '테크 뉴스, 사이버 보안, 실전 IT 가이드, AI & 심층 리뷰',
			'footer_tagline' => '테크 · 사이버 보안 · AI & 실전 IT 가이드',
			'home_desc'      => '최신 테크 및 사이버 보안 뉴스, Windows/Linux 트러블슈팅 가이드, 실무 Excel·Word 시리즈, AI·가젯·하드웨어 지갑 심층 리뷰와 무료 WordPress 테마·플러그인.',
			'latest_desc'    => '최신 IT 뉴스, CVE 보안 취약점 대응 가이드, 시스템 문제 해결 튜토리얼 및 AI·하드웨어 심층 리뷰 — Gawao.com.',
			'cat_tpl'        => 'Gawao.com %s 카테고리의 실전 가이드, 기술 분석 및 최신 글 모음입니다.',
		),
	);
	return isset( $packs[ $lang ] ) ? $packs[ $lang ] : $packs['en'];
}

function gawao_localize_footer_copyright( $text ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $text;
	}
	$lang = gawao_get_active_lang_slug();
	if ( 'th' === $lang || '' === trim( (string) $text ) ) {
		return $text;
	}

	if ( preg_match( '/[\x{0E00}-\x{0E7F}]/u', (string) $text ) ) {
		$pack        = gawao_get_multilang_seo_pack( $lang );
		$replacement = $pack['footer_tagline'];
		if ( strpos( $text, '{sitename}' ) !== false ) {
			return '{sitename} ' . $replacement;
		}
		return get_bloginfo( 'name' ) . ' — ' . $replacement;
	}

	return $text;
}

/**
 * Translate default Thai site tagline (blogdescription) across all 6 Polylang languages.
 */
function gawao_filter_blogdescription_multilang( $value ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $value;
	}
	$lang = gawao_get_active_lang_slug();
	if ( 'th' === $lang ) {
		return $value;
	}
	if ( is_string( $value ) && ( '' === trim( $value ) || preg_match( '/[\x{0E00}-\x{0E7F}]/u', $value ) ) ) {
		$pack = gawao_get_multilang_seo_pack( $lang );
		return $pack['tagline'];
	}
	return $value;
}
add_filter( 'option_blogdescription', 'gawao_filter_blogdescription_multilang', 99 );

/**
 * Filter Rank Math's global Titles & Meta options on the frontend:
 *  1) Localizes homepage_description & homepage_facebook_description across EN/VI/DE/FR/ZH
 *     so Rank Math's meta tags AND JSON-LD WebPage/WebSite schema use the active language.
 *  2) Removes %sitedesc% bloat from taxonomy/archive title templates (%term% - %sitename%).
 */
function gawao_filter_rank_math_titles_options( $opts ) {
	if ( is_admin() || ! is_array( $opts ) ) {
		return $opts;
	}
	$lang = gawao_get_active_lang_slug();
	$pack = gawao_get_multilang_seo_pack( $lang );

	if ( 'th' !== $lang ) {
		foreach ( array( 'homepage_description', 'homepage_facebook_description' ) as $k ) {
			if ( empty( $opts[ $k ] ) || preg_match( '/[\x{0E00}-\x{0E7F}]/u', (string) $opts[ $k ] ) ) {
				$opts[ $k ] = $pack['home_desc'];
			}
		}
		foreach ( array( 'homepage_title', 'homepage_facebook_title' ) as $k ) {
			if ( ! empty( $opts[ $k ] ) && preg_match( '/[\x{0E00}-\x{0E7F}]/u', (string) $opts[ $k ] ) ) {
				$opts[ $k ] = '%sitename% %sep% %sitedesc%';
			}
		}
	}

	// Prevent long %sitedesc% slogan bloat on Category/Tag archive titles in all 6 languages
	foreach ( array( 'tax_category_title', 'tax_post_tag_title', 'author_archive_title', 'date_archive_title' ) as $tk ) {
		if ( ! empty( $opts[ $tk ] ) && is_string( $opts[ $tk ] ) && strpos( $opts[ $tk ], '%sitedesc%' ) !== false ) {
			$cleaned    = trim( preg_replace( '/\s+/', ' ', str_replace( array( '%sep% %sitedesc%', '%sitedesc% %sep%', '%sitedesc%' ), '', $opts[ $tk ] ) ) );
			$opts[ $tk ] = '' !== $cleaned ? $cleaned : '%term% %sep% %sitename%';
		}
	}

	return $opts;
}
add_filter( 'option_rank-math-options-titles', 'gawao_filter_rank_math_titles_options', 99 );

/**
 * Safeguard Rank Math & WordPress document title across all 6 languages and strip archive slogan bloat.
 */
function gawao_filter_document_title_multilang( $title ) {
	if ( is_admin() || ! is_string( $title ) || '' === $title ) {
		return $title;
	}
	$lang          = gawao_get_active_lang_slug();
	$pack          = gawao_get_multilang_seo_pack( $lang );
	$raw_thai_desc = 'สาระไอที เทคนิคการใช้งาน และอัปเดตเทรนด์อนาคตก่อนใคร เกาะติดข่าวไอที รีวิวแกดเจ็ต และสรุปโลกคริปโตฉบับเข้าใจง่าย';

	// Strip long slogan if it leaked onto a non-homepage archive/single title
	if ( ! is_front_page() && ! is_home() ) {
		$slogans = array(
			$raw_thai_desc,
			'Tech News, IT Tips, AI & Gadget Reviews',
			'Tin Công Nghệ, Thủ Thuật CNTT, AI & Đánh Giá Thiết Bị',
			$pack['tagline'],
		);
		foreach ( $slogans as $sl ) {
			if ( '' !== $sl && strpos( $title, $sl ) !== false ) {
				$title = preg_replace( '/\s*[-–|]\s*' . preg_quote( $sl, '/' ) . '\s*/u', ' - ', $title );
				$title = trim( preg_replace( '/\s*[-–|]\s*[-–|]\s*/u', ' - ', $title ), " 	

-–|" );
			}
		}
	} elseif ( 'th' !== $lang ) {
		if ( strpos( $title, $raw_thai_desc ) !== false ) {
			$title = str_replace( $raw_thai_desc, $pack['tagline'], $title );
		} elseif ( 'en' !== $lang && strpos( $title, 'Tech News, IT Tips, AI & Gadget Reviews' ) !== false ) {
			$title = str_replace( 'Tech News, IT Tips, AI & Gadget Reviews', $pack['tagline'], $title );
		}
	}

	return $title;
}
add_filter( 'pre_get_document_title', 'gawao_filter_document_title_multilang', 999 );
add_filter( 'rank_math/frontend/title', 'gawao_filter_document_title_multilang', 999 );
add_filter( 'rank_math/opengraph/facebook/og_title', 'gawao_filter_document_title_multilang', 999 );
add_filter( 'rank_math/opengraph/twitter/title', 'gawao_filter_document_title_multilang', 999 );

/**
 * Ensure <meta name="description">, og:description, and twitter:description always match
 * the active Polylang language (TH / EN / VI / DE / FR / ZH) across Home, Latest News, Archives, and Posts.
 */
function gawao_filter_meta_description_multilang( $desc ) {
	if ( is_admin() ) {
		return $desc;
	}
	$lang     = gawao_get_active_lang_slug();
	$pack     = gawao_get_multilang_seo_pack( $lang );
	$desc_str = trim( (string) $desc );
	$has_thai = ( '' !== $desc_str && (bool) preg_match( '/[\x{0E00}-\x{0E7F}]/u', $desc_str ) );

	// 1. Custom /all-posts/ ("Latest News") archive route
	if ( (int) get_query_var( 'chrysoberyl_all_posts' ) === 1 ) {
		if ( '' === $desc_str || ( 'th' !== $lang && $has_thai ) ) {
			return $pack['latest_desc'];
		}
		return $desc_str;
	}

	// 2. Category / Tag / Custom Taxonomy archives
	if ( is_category() || is_tag() || is_tax() ) {
		if ( '' === $desc_str || ( 'th' !== $lang && $has_thai ) ) {
			$term_desc = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( term_description() ) ) );
			if ( '' !== $term_desc && ! ( 'th' !== $lang && preg_match( '/[\x{0E00}-\x{0E7F}]/u', $term_desc ) ) ) {
				return $term_desc;
			}
			$term_name = trim( wp_strip_all_tags( single_term_title( '', false ) ) );
			if ( '' !== $term_name ) {
				return sprintf( $pack['cat_tpl'], $term_name );
			}
			return $pack['home_desc'];
		}
		return $desc_str;
	}

	// 3. Singular Post / Page: never leak global Thai site description onto a foreign post/page
	if ( is_singular() ) {
		if ( 'th' !== $lang && ( '' === $desc_str || $has_thai ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$raw = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
				$raw = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $raw ) ) );
				if ( '' !== $raw && ! preg_match( '/[\x{0E00}-\x{0E7F}]/u', $raw ) ) {
					return wp_trim_words( $raw, 28, '...' );
				}
			}
			return $pack['home_desc'];
		}
		return $desc_str;
	}

	// 4. Homepage / Author / Date / Search / Other views
	if ( 'th' !== $lang && ( '' === $desc_str || $has_thai ) ) {
		return $pack['home_desc'];
	}
	if ( 'th' === $lang && '' === $desc_str && ( is_front_page() || is_home() ) ) {
		return $pack['home_desc'];
	}

	return $desc_str;
}
add_filter( 'rank_math/frontend/description', 'gawao_filter_meta_description_multilang', 999 );
add_filter( 'rank_math/opengraph/facebook/og_description', 'gawao_filter_meta_description_multilang', 999 );
add_filter( 'rank_math/opengraph/facebook/description', 'gawao_filter_meta_description_multilang', 999 );
add_filter( 'rank_math/opengraph/twitter/description', 'gawao_filter_meta_description_multilang', 999 );
add_filter( 'rank_math/opengraph/twitter/twitter_description', 'gawao_filter_meta_description_multilang', 999 );
