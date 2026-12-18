<?php
/**
 * Gawao Web Tools — 30-Second Interactive Decision Finder Quiz Engine [gawao_quiz id="..."]
 *
 * Includes 4 localized decision engines across 6 languages (TH, EN, VI, DE, FR, ZH):
 * 1. wifi-mesh-finder    — Wi-Fi 7 Router vs Mesh Node Count Planner
 * 2. ai-tool-finder      — Best AI Tool & Subscription Matcher
 * 3. crypto-wallet-finder— Cold vs Hot Crypto Wallet Matcher (with mandatory NFA notice)
 * 4. work-monitor-finder — Work & Photo Monitor Finder (IPS vs OLED, 4K vs QHD, Mac/Win Scaling)
 *
 * @package Gawao_Web_Tools
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_Quiz {

	/**
	 * Normalize quiz ID aliases.
	 *
	 * @param string $raw Raw id attribute.
	 * @return string
	 */
	public static function normalize_quiz_id( $raw ) {
		$id      = sanitize_title( trim( $raw ) );
		$allowed = array(
			'wifi-mesh-finder',
			'ai-tool-finder',
			'crypto-wallet-finder',
			'work-monitor-finder',
		);
		return in_array( $id, $allowed, true ) ? $id : '';
	}

	/**
	 * Resolve published post URL by ID if live, else empty string.
	 *
	 * @param int $post_id WordPress Post ID.
	 * @return string
	 */
	private static function post_url( $post_id ) {
		if ( $post_id <= 0 ) {
			return '';
		}
		$status = get_post_status( $post_id );
		if ( 'publish' === $status ) {
			$u = get_permalink( $post_id );
			return $u ? $u : '';
		}
		return '';
	}

	/**
	 * Return UI chrome strings for the quiz widget.
	 *
	 * @param string $lang Language slug.
	 * @return array<string,string>
	 */
	public static function get_quiz_ui( $lang ) {
		$ui = array(
			'th' => array(
				'kicker'   => 'ตัวช่วยเลือกใน 30 วินาที',
				'step_of'  => 'ข้อที่ %1$s จาก %2$s',
				'res_tag'  => 'ผลลัพธ์ที่เหมาะกับคุณที่สุด',
				'restart'  => 'ทำแบบทดสอบใหม่อีกครั้ง',
				'read_rev' => 'อ่านบทความรีวิว / คู่มือเจาะลึก',
				'nfa'      => 'คำเตือนความเสี่ยง (Not Financial Advice): ผลลัพธ์นี้เป็นเพียงข้อมูลเปรียบเทียบด้านความปลอดภัยทางเทคนิค ไม่ใช่คำแนะนำในการลงทุนหรือซื้อขายสินทรัพย์ดิจิทัล',
			),
			'en' => array(
				'kicker'   => '30-Second Interactive Finder',
				'step_of'  => 'Question %1$s of %2$s',
				'res_tag'  => 'Recommended Match for Your Setup',
				'restart'  => 'Retake Quiz',
				'read_rev' => 'Read Full In-Depth Review / Buying Guide',
				'nfa'      => 'Risk Disclaimer (Not Financial Advice): This tool compares technical wallet security architectures for educational purposes only and is not financial or investment advice.',
			),
			'vi' => array(
				'kicker'   => 'Trợ lý chọn nhanh trong 30 giây',
				'step_of'  => 'Câu %1$s / %2$s',
				'res_tag'  => 'Lựa chọn phù hợp nhất với bạn',
				'restart'  => 'Làm lại bài trắc nghiệm',
				'read_rev' => 'Đọc bài đánh giá & hướng dẫn chi tiết',
				'nfa'      => 'Cảnh báo rủi ro (Không phải lời khuyên tài chính): Công cụ chỉ so sánh kiến trúc bảo mật kỹ thuật của ví, không phải lời khuyên đầu tư tài sản số.',
			),
			'de' => array(
				'kicker'   => 'Interaktiver 30-Sekunden-Berater',
				'step_of'  => 'Frage %1$s von %2$s',
				'res_tag'  => 'Unsere Empfehlung für Ihr Profil',
				'restart'  => 'Auswahl neu starten',
				'read_rev' => 'Zum ausführlichen Test & Kaufberater',
				'nfa'      => 'Risikohinweis (Keine Anlageberatung): Dieses Tool vergleicht ausschließlich technische Sicherheitsmerkmale von Wallets und stellt keine Finanzberatung dar.',
			),
			'fr' => array(
				'kicker'   => 'Assistant de choix en 30 secondes',
				'step_of'  => 'Question %1$s sur %2$s',
				'res_tag'  => 'Recommandation adaptée à votre profil',
				'restart'  => 'Recommencer le test',
				'read_rev' => 'Lire le comparatif & guide complet',
				'nfa'      => 'Avertissement (Pas un conseil financier) : Cet outil compare uniquement la sécurité technique des portefeuilles à titre éducatif.',
			),
			'zh' => array(
				'kicker'   => '30 秒互動選購幫手',
				'step_of'  => '第 %1$s / %2$s 題',
				'res_tag'  => '最適合您的推薦方案',
				'restart'  => '重新測驗',
				'read_rev' => '閱讀完整深度評測與選購指南',
				'nfa'      => '風險聲明（非投資建議）：本工具僅針對錢包硬體與技術資安架構進行教育性比較，不構成任何加密資產投資建議。',
			),
		);
		return isset( $ui[ $lang ] ) ? $ui[ $lang ] : $ui['en'];
	}

	/**
	 * Build localized quiz definition (questions, weighted options, and outcome cards).
	 *
	 * @param string $quiz_id Quiz slug.
	 * @param string $lang    Language slug.
	 * @return array|null
	 */
	public static function get_quiz_definition( $quiz_id, $lang ) {
		$rel = array(
			'wifi'     => array( 'th' => 109761, 'en' => 109766, 'vi' => 109772, 'de' => 109778, 'fr' => 109784, 'zh' => 109790 ),
			'ai_perp'  => array( 'th' => 109106, 'en' => 109111, 'vi' => 109117, 'de' => 109123, 'fr' => 109129, 'zh' => 109135 ),
			'ai_code'  => array( 'th' => 109532, 'en' => 109540, 'vi' => 109549, 'de' => 109558, 'fr' => 109567, 'zh' => 109576 ),
			'ai_nb'    => array( 'th' => 109869, 'en' => 109877, 'vi' => 109886, 'de' => 109895, 'fr' => 109904, 'zh' => 109913 ),
			'ai_loc'   => array( 'th' => 109583, 'en' => 109588, 'vi' => 109594, 'de' => 109600, 'fr' => 109606, 'zh' => 109612 ),
			'cw_cold'  => array( 'th' => 109141, 'en' => 109146, 'vi' => 109152, 'de' => 109158, 'fr' => 109164, 'zh' => 109170 ),
			'cw_hot'   => array( 'th' => 109711, 'en' => 109719, 'vi' => 109728, 'de' => 109737, 'fr' => 109746, 'zh' => 109755 ),
			'monitor'  => array( 'th' => 109435, 'en' => 109440, 'vi' => 109446, 'de' => 109452, 'fr' => 109458, 'zh' => 109464 ),
		);

		$u = function ( $key ) use ( $rel, $lang ) {
			$pid = isset( $rel[ $key ][ $lang ] ) ? $rel[ $key ][ $lang ] : 0;
			return self::post_url( $pid );
		};

		if ( 'wifi-mesh-finder' === $quiz_id ) {
			$titles = array(
				'th' => 'คำนวณจุดวางเราเตอร์ Wi-Fi 7 & Mesh Wi-Fi ตามขนาดบ้านของคุณ',
				'en' => 'Wi-Fi 7 Router vs Mesh Node Count Finder for Your Home',
				'vi' => 'Tính số lượng cục phát Mesh Wi-Fi 7 tối ưu theo diện tích nhà',
				'de' => 'WLAN-7-Router & Mesh-Knoten-Berater nach Wohnfläche',
				'fr' => 'Calculateur du nombre de bornes Mesh Wi-Fi 7 pour votre logement',
				'zh' => '家用 Wi-Fi 7 路由器與 Mesh 節點數量選購測驗',
			);
			$qs = array(
				'th' => array(
					array( 'q' => '1. พื้นที่และจำนวนชั้นของที่พักอาศัย?', 'opts' => array( array( 'คอนโด / ห้องชั้นเดียว (< 65 ตร.ม.)', 'single' ), array( 'บ้าน 2 ชั้น / คอนโดใหญ่ (70–160 ตร.ม.)', 'mesh2' ), array( 'บ้าน 3 ชั้นขึ้นไป / พื้นที่กว้าง (> 170 ตร.ม.)', 'mesh3' ) ) ),
					array( 'q' => '2. ผนังกั้นห้องเป็นวัสดุแบบใด?', 'opts' => array( array( 'ผนังเบา / ยิปซัม / ห้องโล่ง', 'single' ), array( 'อิฐฉาบปูนมาตรฐาน', 'mesh2' ), array( 'คอนกรีตเสริมเหล็กหนา / ประตูกระจกหลายชั้น', 'mesh3' ) ) ),
					array( 'q' => '3. มีสาย LAN เดินตามห้องหรือระหว่างชั้นหรือไม่?', 'opts' => array( array( 'วางเราเตอร์กลางห้องจุดเดียวถึงทุกมุม', 'single' ), array( 'ไม่มีสาย LAN (ต้องเกาะสัญญาณไร้สาย MLO 6 GHz)', 'mesh2' ), array( 'มีพอร์ตสาย LAN ทุกชั้น (ทำ Ethernet Backhaul ได้)', 'mesh3' ) ) ),
				),
				'en' => array(
					array( 'q' => '1. Home size and number of floors?', 'opts' => array( array( 'Studio / 1-Bedroom Apartment (< 700 sq ft / 65 m²)', 'single' ), array( '2-Story Home / Large Condo (750–1,700 sq ft)', 'mesh2' ), array( '3+ Floors / Large House (> 1,800 sq ft / 170 m²)', 'mesh3' ) ) ),
					array( 'q' => '2. Interior wall construction?', 'opts' => array( array( 'Open plan / Drywall', 'single' ), array( 'Brick / Plaster walls', 'mesh2' ), array( 'Thick reinforced concrete floors & walls', 'mesh3' ) ) ),
					array( 'q' => '3. Wired Ethernet wall jacks between rooms/floors?', 'opts' => array( array( 'Central router reaches everywhere', 'single' ), array( 'No Ethernet wiring (Wireless 6 GHz MLO Backhaul needed)', 'mesh2' ), array( 'Wired Ethernet available per floor (Ethernet Backhaul)', 'mesh3' ) ) ),
				),
			);
			$res = array(
				'th' => array(
					'single' => array( 'title' => 'เราเตอร์เดี่ยว Wi-Fi 7 Dual/Tri-Band คุณภาพสูง 1 ตัวจบ', 'desc' => 'พื้นที่ชั้นเดียวไม่เกิน 65 ตร.ม. ใช้เราเตอร์หลักตัวเดียววางกลางห้องจะได้ความเร็วสูงสุดและ Latency ต่ำกว่าการตั้ง Mesh หลายจุดเกินจำเป็น (จะกวนคลื่นกันเอง)' ),
					'mesh2'  => array( 'title' => 'ชุด Mesh Wi-Fi 7 แบบ Tri-Band (มีคลื่น 6 GHz) จำนวน 2 จุด', 'desc' => 'เหมาะที่สุดสำหรับบ้าน 2 ชั้นหรือผนังอิฐที่ไม่ได้เดินสาย LAN โดยให้คลื่น 6 GHz / MLO ทำหน้าที่รับส่งข้อมูลระหว่างตัวแม่กับตัวลูกโดยความเร็วไม่ตกครึ่ง' ),
					'mesh3'  => array( 'title' => 'ชุด Mesh Wi-Fi 7 จำนวน 3 จุด (แนะนำต่อสาย LAN Ethernet Backhaul)', 'desc' => 'บ้าน 3 ชั้นหรือผนังคอนกรีตหนาควรวางชั้นละ 1 จุด และเสียบสาย LAN 2.5GbE เชื่อมแต่ละจุดเข้าหากันเพื่อให้ได้ความเร็วเต็มสปีดเน็ตไฟเบอร์ทุกชั้น' ),
				),
				'en' => array(
					'single' => array( 'title' => '1 Standalone High-Performance Wi-Fi 7 Router', 'desc' => 'For single-floor spaces under 65 m², one centrally placed Wi-Fi 7 router delivers lower latency and zero unnecessary roaming handoffs.' ),
					'mesh2'  => array( 'title' => '2-Pack Tri-Band Wi-Fi 7 Mesh (Dedicated 6 GHz / MLO Backhaul)', 'desc' => 'Ideal for 2-story or brick-wall homes without Ethernet drops: Tri-Band 6 GHz MLO keeps wireless node-to-node throughput high.' ),
					'mesh3'  => array( 'title' => '3-Pack Wi-Fi 7 Mesh (With 2.5GbE Wired Ethernet Backhaul)', 'desc' => 'Reinforced concrete or 3+ floors require 1 node per floor, ideally linked via wired Ethernet backhaul for full multi-gigabit speeds.' ),
				),
			);
			$q_use = isset( $qs[ $lang ] ) ? $qs[ $lang ] : $qs['en'];
			$r_use = isset( $res[ $lang ] ) ? $res[ $lang ] : $res['en'];
			$link  = $u( 'wifi' );
			foreach ( $r_use as $k => $v ) {
				$r_use[ $k ]['url'] = $link;
			}
			return array(
				'title'     => isset( $titles[ $lang ] ) ? $titles[ $lang ] : $titles['en'],
				'nfa'       => false,
				'questions' => $q_use,
				'results'   => $r_use,
			);
		}

		if ( 'ai-tool-finder' === $quiz_id ) {
			$titles = array(
				'th' => 'เลือกเครื่องมือ AI ตัวไหนคุ้มงบและตรงสายงานคุณที่สุด?',
				'en' => 'Which AI Workspace or Local Setup Fits Your Workflow Best?',
				'vi' => 'Công cụ AI nào đáng tiền và hợp công việc của bạn nhất?',
				'de' => 'Welches KI-Tool passt optimal zu Ihrem Arbeitsalltag?',
				'fr' => 'Quel outil IA est le plus rentable pour votre métier ?',
				'zh' => '哪一款 AI 工具最符合您的工作流程與預算？',
			);
			$qs = array(
				'th' => array(
					array( 'q' => '1. งานหลักที่คุณใช้ AI บ่อยที่สุดคืออะไร?', 'opts' => array( array( 'ค้นข้อมูลเว็บพร้อมแหล่งอ้างอิงแม่นยำ', 'perp' ), array( 'เขียนโค้ด แก้บั๊กหลายไฟล์ในโปรเจกต์', 'code' ), array( 'สรุปรายงาน PDF/เอกสารหลายสิบไฟล์ให้ไม่ออกนอกตำรา', 'nb' ), array( 'ข้อมูลลับองค์กร ห้ามส่งออกคลาวด์ภายนอกเด็ดขาด', 'local' ) ) ),
					array( 'q' => '2. ข้อจำกัดด้านงบประมาณและความเป็นส่วนตัว?', 'opts' => array( array( 'จ่ายรายเดือน ~$20 ได้ ขอประหยัดเวลาค้นข้อมูลสูงสุด', 'perp' ), array( 'จ่าย ~$10–$20 สำหรับตัวช่วยใน IDE พร้อมโหมด Zero-Data Retention', 'code' ), array( 'อยากเริ่มใช้ฟรี หรือพ่วงพื้นที่ Google One 2 TB ที่ใช้อยู่แล้ว', 'nb' ), array( 'งบรายเดือน $0 มีการ์ดจอหรือ Mac ของตัวเองรันออฟไลน์', 'local' ) ) ),
				),
				'en' => array(
					array( 'q' => '1. What is your #1 daily AI workload?', 'opts' => array( array( 'Live web research with verified citations', 'perp' ), array( 'Multi-file software development & IDE refactoring', 'code' ), array( 'Synthesizing 50+ PDFs/docs strictly grounded in your sources', 'nb' ), array( 'Classified / sensitive data that must never touch external clouds', 'local' ) ) ),
					array( 'q' => '2. Budget and privacy requirement?', 'opts' => array( array( '~$20/mo for fast Deep Research & multi-model switching', 'perp' ), array( '~$10–$20/mo for an AI IDE with Privacy / ZDR mode', 'code' ), array( 'Free tier or bundled with Google One 2 TB storage', 'nb' ), array( '$0/mo recurring — run 100% offline on my own GPU / Mac', 'local' ) ) ),
				),
			);
			$res = array(
				'th' => array(
					'perp'  => array( 'title' => 'Perplexity Pro (สายค้นคว้าวิจัย & Deep Research พร้อมแหล่งอ้างอิง)', 'desc' => 'ตอบโจทย์งานค้นข้อมูลสดที่มีลิงก์ยืนยันทุกย่อหน้า สลับโมเดลเรือธงได้ในที่เดียว ลดเวลาเปิดแท็บค้น Google เองได้มหาศาล', 'url' => $u( 'ai_perp' ) ),
					'code'  => array( 'title' => 'Cursor Pro / Windsurf / GitHub Copilot (สายนักพัฒนาเขียนโค้ด)', 'desc' => 'แก้ไขโค้ดข้ามไฟล์ ดู Inline Diff และเปิด Privacy Mode (Zero Data Retention) ป้องกันไม่ให้นำโค้ดบริษัทไปฝึกโมเดลได้ตรงจุด', 'url' => $u( 'ai_code' ) ),
					'nb'    => array( 'title' => 'Google NotebookLM / NotebookLM Plus (สายสรุปเอกสาร & Audio Overview)', 'desc' => 'ยึดตามไฟล์ต้นฉบับที่คุณอัปโหลดเท่านั้น อาการมั่วข้อมูลต่ำมาก และถ้าใช้ Google One 2 TB อยู่แล้ว การอัปเกรดจะคุ้มต้นทุน TCO ที่สุด', 'url' => $u( 'ai_nb' ) ),
					'local' => array( 'title' => 'Ollama + Open WebUI รันออฟไลน์บนเครื่องตัวเอง 100%', 'desc' => 'ปลอดภัยสูงสุดสำหรับเอกสารลับ ข้อมูลไม่หลุดออกอินเทอร์เน็ตแม้แต่ไบต์เดียว และไม่มีค่ารายเดือน (เช็กสเปกการ์ดจอได้ที่เครื่องมือคำนวณ VRAM ของเรา)', 'url' => $u( 'ai_loc' ) ),
				),
				'en' => array(
					'perp'  => array( 'title' => 'Perplexity Pro (Citation-First Web & Deep Research)', 'desc' => 'Best for researchers, analysts, and writers needing real-time cited answers and frontier model switching.', 'url' => $u( 'ai_perp' ) ),
					'code'  => array( 'title' => 'Cursor / GitHub Copilot / Windsurf (AI Code Editor with ZDR Privacy)', 'desc' => 'Built directly into your codebase with multi-file agent diffs, `.cursorignore`, and Zero Data Retention mode.', 'url' => $u( 'ai_code' ) ),
					'nb'    => array( 'title' => 'NotebookLM / NotebookLM Plus (Source-Grounded Docs & Audio)', 'desc' => 'Answers strictly from your uploaded PDFs/Docs with clickable inline citations — unbeatable TCO when bundled with 2 TB cloud storage.', 'url' => $u( 'ai_nb' ) ),
					'local' => array( 'title' => 'Local Offline Ollama + Open WebUI (100% Air-Gapped Privacy)', 'desc' => 'Zero recurring subscription fees and 100% local data sovereignty on your own NVIDIA GPU or Apple Silicon Mac.', 'url' => $u( 'ai_loc' ) ),
				),
			);
			return array(
				'title'     => isset( $titles[ $lang ] ) ? $titles[ $lang ] : $titles['en'],
				'nfa'       => false,
				'questions' => isset( $qs[ $lang ] ) ? $qs[ $lang ] : $qs['en'],
				'results'   => isset( $res[ $lang ] ) ? $res[ $lang ] : $res['en'],
			);
		}

		if ( 'crypto-wallet-finder' === $quiz_id ) {
			$titles = array(
				'th' => 'เลือกสถาปัตยกรรมเก็บคริปโต (Cold Wallet vs Hot Wallet) แบบไหนปลอดภัยเหมาะกับคุณ?',
				'en' => 'Crypto Wallet Architecture Finder: Cold Hardware Vault vs Pre-Sign Hot Wallet',
				'vi' => 'Chọn ví lưu trữ Crypto (Ví lạnh hay Ví nóng) an toàn cho nhu cầu của bạn',
				'de' => 'Krypto-Wallet-Berater: Hardware-Cold-Wallet vs. Hot-Wallet-Setup',
				'fr' => 'Assistant de sécurité Portefeuille Crypto : Cold Wallet vs Hot Wallet',
				'zh' => '加密貨幣錢包架構選購測驗：冷錢包金庫 vs 熱錢包日常互動',
			);
			$qs = array(
				'th' => array(
					array( 'q' => '1. รูปแบบการถือครองและทำธุรกรรมหลักของคุณ?', 'opts' => array( array( 'เก็บออมระยะยาวบนคอม PC/Mac เน้นซอฟต์แวร์ Open-Source ตรวจสอบได้', 'trezor' ), array( 'เก็บระยะยาวแต่ใช้ผ่านมือถือ iOS/Android ต้องการจอ E-Ink & Bluetooth/NFC', 'ledger' ), array( 'ใช้งาน DeFi / Swap รายวันด้วยงบย่อย (และแยกกระเป๋าเก็บหลักต่างหาก)', 'hot' ) ) ),
					array( 'q' => '2. ฟีเจอร์ความปลอดภัยที่คุณให้ความสำคัญสูงสุด?', 'opts' => array( array( 'เฟิร์มแวร์โอเพนซอร์ส + ชิป Secure Element EAL6+ ไร้แบตเตอรี่เสื่อม', 'trezor' ), array( 'หน้าจอสัมผัส E-Ink อ่านรายละเอียดธุรกรรมชัด (Clear Signing) พกพาสะดวก', 'ledger' ), array( 'ระบบจำลองธุรกรรมเตือนเว็บดูดเหรียญ (Pre-Sign Drainer Alert) บนเบราว์เซอร์', 'hot' ) ) ),
				),
				'en' => array(
					array( 'q' => '1. Primary holding & signing workflow?', 'opts' => array( array( 'Long-term cold vault primarily via USB-C desktop + Open-Source firmware', 'trezor' ), array( 'Mobile iOS/Android Bluetooth/NFC signing with large E-Ink Clear Signing display', 'ledger' ), array( 'Frequent daily DeFi / DApp swaps using a small segregated spending balance', 'hot' ) ) ),
					array( 'q' => '2. Top technical security priority?', 'opts' => array( array( 'Auditable open-source stack + NDA-free EAL6+ Secure Element + no internal battery', 'trezor' ), array( 'Readable E-Ink touchscreen for human-verifiable smart-contract Clear Signing', 'ledger' ), array( 'Real-time Pre-Sign transaction simulation (Blockaid / Blowfish drainer alerts)', 'hot' ) ) ),
				),
			);
			$res = array(
				'th' => array(
					'trezor' => array( 'title' => 'Trezor Safe 5 (Cold Wallet โอเพนซอร์ส + ชิป EAL6+ สำหรับเก็บระยะยาว)', 'desc' => 'เหมาะกับผู้ที่เน้นความโปร่งใสของโค้ด Open-Source ไม่มีแบตเตอรี่ในตัวให้เสื่อมตามกาลเวลา ใช้คู่กับ Passphrase และแผ่นเหล็กเก็บ Seed Phrase', 'url' => $u( 'cw_cold' ) ),
					'ledger' => array( 'title' => 'Ledger Flex (Cold Wallet จอ E-Ink Clear Signing เชื่อมมือถือ iOS/Android)', 'desc' => 'โดดเด่นด้วยหน้าจอ E-Ink อ่านสัญญาธุรกรรมชัดเจนและเชื่อม iPhone/Android ผ่าน Bluetooth/NFC สะดวกสำหรับคนเช็กและเซ็นธุรกรรมนอกสถานที่', 'url' => $u( 'cw_cold' ) ),
					'hot'    => array( 'title' => 'สูตรแยก 2 กระเป๋า: Phantom / MetaMask (มี Pre-Sign Alert) + เชื่อม Hardware Wallet', 'desc' => 'แยกกระเป๋า Hot Wallet ติดตั้งระบบเตือนเว็บดูดเหรียญไว้ใช้เฉพาะเงินก้อนเล็กทำ DeFi และเก็บสินทรัพย์หลักไว้ใน Cold Wallet คนละ Seed Phrase เสมอ', 'url' => $u( 'cw_hot' ) ),
				),
				'en' => array(
					'trezor' => array( 'title' => 'Trezor Safe 5 (Open-Source Firmware + NDA-Free EAL6+ Cold Vault)', 'desc' => 'Ideal for desktop-first cold storage without an aging internal battery, combining open-source auditability with tactile Gorilla Glass color feedback.', 'url' => $u( 'cw_cold' ) ),
					'ledger' => array( 'title' => 'Ledger Flex (E-Ink Clear Signing + iOS/Android Bluetooth & NFC)', 'desc' => 'Best for mobile-friendly cold storage with a high-contrast E-Ink touchscreen designed to prevent blind-signing smart contracts.', 'url' => $u( 'cw_cold' ) ),
					'hot'    => array( 'title' => 'Vault-Split Setup: Phantom / MetaMask (Pre-Sign Simulation) + Hardware Signer', 'desc' => 'Keep only small active DApp funds in a hot wallet with Blockaid/Blowfish pre-sign simulation, and isolate main holdings on a separate cold seed.', 'url' => $u( 'cw_hot' ) ),
				),
			);
			return array(
				'title'     => isset( $titles[ $lang ] ) ? $titles[ $lang ] : $titles['en'],
				'nfa'       => true,
				'questions' => isset( $qs[ $lang ] ) ? $qs[ $lang ] : $qs['en'],
				'results'   => isset( $res[ $lang ] ) ? $res[ $lang ] : $res['en'],
			);
		}

		if ( 'work-monitor-finder' === $quiz_id ) {
			$titles = array(
				'th' => 'ตัวช่วยเลือกสเปกจอคอมทำงานและแต่งภาพ (IPS vs OLED, 4K vs QHD)',
				'en' => 'Work & Photo Monitor Spec Finder (IPS vs OLED, 4K vs QHD, USB-C)',
				'vi' => 'Trợ lý chọn màn hình làm việc & đồ họa (IPS hay OLED, 4K hay 2K)',
				'de' => 'Monitor-Kaufberater für Büro, Coding & Bildbearbeitung',
				'fr' => 'Assistant de choix d’écran bureautique, code & retouche photo',
				'zh' => '工作寫程式與修圖螢幕規格選購測驗 (IPS vs OLED / 4K vs 2K)',
			);
			$qs = array(
				'th' => array(
					array( 'q' => '1. คุณต่อจอกับคอมพิวเตอร์ระบบใดเป็นหลัก?', 'opts' => array( array( 'Windows 11 PC / โน้ตบุ๊ก Windows', 'ips4k' ), array( 'MacBook / Mac mini (ซีเรียสเรื่องสเกลตัวอักษรคมกริบไร้โหลด GPU)', 'macqhd' ), array( 'ใช้ผสมทั้งทำงาน ตัดต่อวิดีโอ HDR และดูหนัง/เล่นเกมในห้องคุมแสง', 'oled4k' ) ) ),
					array( 'q' => '2. ลักษณะหน้าจอที่เปิดค้างไว้นานที่สุดในแต่ละวัน?', 'opts' => array( array( 'เปิดตาราง Excel, โค้ด, เอกสารพื้นขาวค้างวันละ 8–10 ชม. + ชาร์จโน้ตบุ๊กสายเดียว', 'ips4k' ), array( 'เน้นงบคุ้มค่า หรือขยับไปจอ 5K แท้สำหรับ Mac', 'macqhd' ), array( 'งานเกรดสี DCI-P3 / คอนทราสต์ดำสนิท ซ่อน Taskbar ป้องกันจอเบิร์นได้', 'oled4k' ) ) ),
				),
				'en' => array(
					array( 'q' => '1. Primary computer connected to the monitor?', 'opts' => array( array( 'Windows 11 Desktop / Laptop (Native vector 150% scaling)', 'ips4k' ), array( 'MacBook / Mac mini (Prefer native 1:1 109 PPI or true 5K 218 PPI)', 'macqhd' ), array( 'Hybrid HDR video grading, creative work & gaming', 'oled4k' ) ) ),
					array( 'q' => '2. Daily screen content for 8+ hours?', 'opts' => array( array( 'Static IDE code, spreadsheets & docs + single-cable USB-C PD 90W', 'ips4k' ), array( 'Best value 27" QHD productivity or step-up 27" 5K Retina', 'macqhd' ), array( 'True-black HDR / DCI-P3 mastery with mixed dynamic content', 'oled4k' ) ) ),
				),
			);
			$link = $u( 'monitor' );
			$res  = array(
				'th' => array(
					'ips4k'  => array( 'title' => 'จอ 27 นิ้ว 4K IPS / IPS Black พร้อมพอร์ต USB-C PD 90W (ตัวจบคนทำงาน)', 'desc' => 'ให้ตัวหนังสือคมกริบระดับ ~163 PPI ไม่ต้องกังวลเรื่องจอเบิร์นแม้เปิด Excel/IDE ค้างทั้งวัน และเสียบสาย USB-C เส้นเดียวทั้งขึ้นภาพและชาร์จโน้ตบุ๊กครบ', 'url' => $link ),
					'macqhd' => array( 'title' => 'จอ 27 นิ้ว QHD (109 PPI ตรงสเกล 1x) หรือขยับไป 27 นิ้ว 5K Retina (218 PPI)', 'desc' => 'หลีกเลี่ยงโซน Fractional Scaling ของ macOS ได้สะอาดที่สุด: ถ้างบประหยัดเลือก 27" QHD IPS แต่ถ้าต้องการความคมระดับจอ MacBook แท้ให้เลือก 27" 5K', 'url' => $link ),
					'oled4k' => array( 'title' => 'จอ 32 นิ้ว / 27 นิ้ว 4K QD-OLED / WOLED รุ่นใหม่ (คอนทราสต์สมบูรณ์แบบ)', 'desc' => 'สีดำสนิทและขอบเขตสี DCI-P3 ยอดเยี่ยมสำหรับตัดต่อ HDR และความบันเทิง แนะนำตั้งซ่อน Taskbar อัตโนมัติและเปิดระบบ Pixel Refresh ตามรอบ', 'url' => $link ),
				),
				'en' => array(
					'ips4k'  => array( 'title' => '27" 4K IPS / IPS Black with USB-C PD 90W & KVM', 'desc' => 'Zero burn-in risk for 10-hour static spreadsheets/IDEs, razor-sharp 163 PPI text at 150% scaling, and single-cable laptop docking.', 'url' => $link ),
					'macqhd' => array( 'title' => '27" QHD (Native 109 PPI 1x) or 27" 5K Retina (True 218 PPI 2x)', 'desc' => 'Hits Apple’s exact integer scaling targets: pick 27" QHD for budget efficiency or 27" 5K for true Retina clarity without fractional GPU scaling.', 'url' => $link ),
					'oled4k' => array( 'title' => '27" / 32" 4K OLED (True Black HDR & Wide-Gamut Color Grading)', 'desc' => 'Unmatched per-pixel contrast and response speed for HDR video/photo and entertainment — pair with auto-hidden taskbars for static desktop safety.', 'url' => $link ),
				),
			);
			return array(
				'title'     => isset( $titles[ $lang ] ) ? $titles[ $lang ] : $titles['en'],
				'nfa'       => false,
				'questions' => isset( $qs[ $lang ] ) ? $qs[ $lang ] : $qs['en'],
				'results'   => isset( $res[ $lang ] ) ? $res[ $lang ] : $res['en'],
			);
		}

		return null;
	}

	/**
	 * Render [gawao_quiz id="..."] interactive card.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'id' => '' ), $atts, 'gawao_quiz' );
		$qid  = self::normalize_quiz_id( (string) $atts['id'] );
		if ( '' === $qid ) {
			return '';
		}
		if ( class_exists( 'Gawao_WT_Admin' ) && ! Gawao_WT_Admin::is_quiz_enabled( $qid ) ) {
			return '';
		}

		wp_enqueue_style( 'gawao-wt-core' );
		wp_enqueue_script( 'gawao-wt-core' );
		wp_enqueue_script( 'gawao-wt-quiz' );

		$lang = Gawao_WT_I18n::get_active_lang();
		$def  = self::get_quiz_definition( $qid, $lang );
		if ( ! $def ) {
			return '';
		}
		$ui      = self::get_quiz_ui( $lang );
		$payload = array(
			'ui'        => $ui,
			'nfa'       => $def['nfa'],
			'questions' => $def['questions'],
			'results'   => $def['results'],
		);

		ob_start();
		?>
		<div class="gwt-app gwt-quiz not-prose" data-gwt-quiz="<?php echo esc_attr( wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ) ); ?>">
			<div class="gwt-quiz-head">
				<span class="gwt-quiz-kicker"><?php echo esc_html( $ui['kicker'] ); ?></span>
				<h3 class="gwt-quiz-title"><?php echo esc_html( $def['title'] ); ?></h3>
			</div>
			<div class="gwt-quiz-stage" data-gwt-quiz-stage></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
