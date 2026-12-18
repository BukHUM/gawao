<?php
/**
 * Gawao Review Box & Specs Table — Bilingual Admin (EN/TH) & 9-Language Frontend Labels.
 *
 * Supported Frontend Languages:
 * TH (Thai), EN (English), VI (Vietnamese), DE (German), FR (French),
 * ZH (Chinese), ES (Spanish), JA (Japanese), KO (Korean).
 *
 * @package Gawao_Review_Box
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Review_I18n {

	/**
	 * Supported 9-language frontend codes.
	 *
	 * @var string[]
	 */
	const FRONTEND_LANGS = array( 'th', 'en', 'vi', 'de', 'fr', 'zh', 'es', 'ja', 'ko' );

	/**
	 * Detect admin UI language ('th' or 'en') from current user locale.
	 *
	 * @return string
	 */
	public static function get_admin_lang() {
		$locale = function_exists( 'get_user_locale' ) ? (string) get_user_locale() : (string) get_locale();
		return ( 0 === stripos( $locale, 'th' ) ) ? 'th' : 'en';
	}

	/**
	 * Translate an admin string between English and Thai.
	 *
	 * @param string $en English string.
	 * @param string $th Thai string.
	 * @return string
	 */
	public static function admin_t( $en, $th = '' ) {
		if ( '' !== $th && 'th' === self::get_admin_lang() ) {
			return $th;
		}
		return $en;
	}

	/**
	 * Detect active frontend 2-letter language code among the 9 supported languages.
	 * Respects explicit override, Polylang, WPML, and WordPress locale.
	 *
	 * @param string $override Optional explicit language code (e.g. 'th', 'en', 'ja').
	 * @return string
	 */
	public static function get_frontend_lang( $override = '' ) {
		if ( '' !== $override ) {
			$clean = strtolower( substr( trim( $override ), 0, 2 ) );
			if ( in_array( $clean, self::FRONTEND_LANGS, true ) ) {
				return $clean;
			}
		}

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
			$raw = function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale();
		}

		$code = strtolower( substr( trim( $raw ), 0, 2 ) );
		if ( in_array( $code, self::FRONTEND_LANGS, true ) ) {
			return $code;
		}

		return 'en';
	}

	/**
	 * Return all 9-language frontend label dictionaries.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_frontend_dictionary() {
		return array(
			'overall_score'        => array(
				'en' => 'Overall Score',
				'th' => 'คะแนนรวม',
				'vi' => 'Điểm tổng thể',
				'de' => 'Gesamtbewertung',
				'fr' => 'Note globale',
				'zh' => '综合评分',
				'es' => 'Puntuación general',
				'ja' => '総合スコア',
				'ko' => '종합 점수',
			),
			'editors_choice'       => array(
				'en' => "Editor's Choice",
				'th' => 'แนะนำโดยกองบรรณาธิการ',
				'vi' => 'Lựa chọn của Biên tập viên',
				'de' => 'Empfehlung der Redaktion',
				'fr' => 'Choix de la rédaction',
				'zh' => '编辑精选',
				'es' => 'Elección del editor',
				'ja' => '編集部おすすめ',
				'ko' => '에디터 추천',
			),
			'best_value'           => array(
				'en' => 'Best Value',
				'th' => 'คุ้มค่าที่สุด',
				'vi' => 'Đáng tiền nhất',
				'de' => 'Preis-Leistungs-Sieger',
				'fr' => 'Meilleur rapport qualité-prix',
				'zh' => '最佳性价比',
				'es' => 'Mejor calidad-precio',
				'ja' => 'ベストバリュー',
				'ko' => '최고의 가성비',
			),
			'best_budget'          => array(
				'en' => 'Best Budget',
				'th' => 'ประหยัดงบยอดเยี่ยม',
				'vi' => 'Tiết kiệm tốt nhất',
				'de' => 'Bester Budget-Tipp',
				'fr' => 'Meilleur choix budget',
				'zh' => '最佳预算之选',
				'es' => 'Mejor opción económica',
				'ja' => 'ベストバジェット',
				'ko' => '최고의 보급형',
			),
			'pros'                 => array(
				'en' => 'Pros',
				'th' => 'จุดเด่น',
				'vi' => 'Ưu điểm',
				'de' => 'Vorteile',
				'fr' => 'Points forts',
				'zh' => '优点',
				'es' => 'Ventajas',
				'ja' => 'メリット',
				'ko' => '장점',
			),
			'cons'                 => array(
				'en' => 'Cons',
				'th' => 'ข้อสังเกต',
				'vi' => 'Nhược điểm',
				'de' => 'Nachteile',
				'fr' => 'Points faibles',
				'zh' => '缺点',
				'es' => 'Desventajas',
				'ja' => 'デメリット',
				'ko' => '단점',
			),
			'buy_if'               => array(
				'en' => 'Buy If',
				'th' => 'เหมาะกับใคร (ควรเลือกถ้า...)',
				'vi' => 'Nên mua nếu',
				'de' => 'Kaufen, wenn',
				'fr' => 'Achetez si',
				'zh' => '适合购买',
				'es' => 'Comprar si',
				'ja' => 'おすすめな人',
				'ko' => '이런 분께 추천',
			),
			'skip_if'              => array(
				'en' => 'Skip If',
				'th' => 'ข้ามไปก่อนถ้า...',
				'vi' => 'Bỏ qua nếu',
				'de' => 'Nicht kaufen, wenn',
				'fr' => 'Passez si',
				'zh' => '不建议购买',
				'es' => 'Evitar si',
				'ja' => '向いていない人',
				'ko' => '이런 분은 비추천',
			),
			'specs'                => array(
				'en' => 'Technical Specifications',
				'th' => 'ข้อมูลจำเพาะทางเทคนิค',
				'vi' => 'Thông số kỹ thuật',
				'de' => 'Technische Daten',
				'fr' => 'Caractéristiques techniques',
				'zh' => '技术规格',
				'es' => 'Especificaciones técnicas',
				'ja' => '主な仕様・スペック',
				'ko' => '상세 스펙',
			),
			'check_price'          => array(
				'en' => 'Check Price',
				'th' => 'เช็คราคา / ดูรายละเอียด',
				'vi' => 'Xem giá',
				'de' => 'Preis prüfen',
				'fr' => 'Voir le prix',
				'zh' => '查看价格',
				'es' => 'Ver precio',
				'ja' => '価格をチェック',
				'ko' => '가격 확인',
			),
			'verdict'              => array(
				'en' => 'Editorial Verdict',
				'th' => 'บทสรุปจากกองบรรณาธิการ',
				'vi' => 'Đánh giá tổng kết',
				'de' => 'Fazit der Redaktion',
				'fr' => 'Verdict de la rédaction',
				'zh' => '编辑总结',
				'es' => 'Veredicto editorial',
				'ja' => '総合評価・結論',
				'ko' => '에디터 총평',
			),
			'score_breakdown'      => array(
				'en' => 'Score Breakdown',
				'th' => 'คะแนนแยกตามหัวข้อ',
				'vi' => 'Chi tiết điểm số',
				'de' => 'Detailbewertung',
				'fr' => 'Détail des notes',
				'zh' => '分项评分',
				'es' => 'Desglose de puntuación',
				'ja' => '項目別スコア',
				'ko' => '세부 항목 점수',
			),
			'comparison_title'     => array(
				'en' => 'Side-by-Side Comparison',
				'th' => 'ตารางเปรียบเทียบสเปกและคะแนน',
				'vi' => 'So sánh chi tiết',
				'de' => 'Direktvergleich',
				'fr' => 'Comparatif côte à côte',
				'zh' => '产品横向对比',
				'es' => 'Comparativa lado a lado',
				'ja' => 'スペック・スコア徹底比較',
				'ko' => '제품 스펙·점수 비교',
			),
			'spec_column'          => array(
				'en' => 'Specification',
				'th' => 'หัวข้อเปรียบเทียบ',
				'vi' => 'Thông số',
				'de' => 'Merkmal',
				'fr' => 'Caractéristique',
				'zh' => '对比项目',
				'es' => 'Especificación',
				'ja' => '比較項目',
				'ko' => '비교 항목',
			),
			'price_label'          => array(
				'en' => 'Price',
				'th' => 'ราคาอ้างอิง',
				'vi' => 'Giá tham khảo',
				'de' => 'Preis',
				'fr' => 'Prix',
				'zh' => '参考价格',
				'es' => 'Precio',
				'ja' => '参考価格',
				'ko' => '참고 가격',
			),
			'disclosure_affiliate' => array(
				'en' => 'Editorial Disclosure: Some links in this review may earn an affiliate commission at no extra cost to you. Our scores and verdicts remain 100% editorially independent.',
				'th' => 'การเปิดเผยข้อมูล (Editorial Disclosure): ลิงก์บางส่วนในรีวิวนี้อาจเป็นลิงก์พาร์ทเนอร์ (Affiliate) ซึ่งไม่มีค่าใช้จ่ายเพิ่มเติมใดๆ กับผู้อ่าน ทั้งนี้คะแนนและบทสรุปเป็นความเห็นอิสระของกองบรรณาธิการ 100%',
				'vi' => 'Công bố biên tập: Một số liên kết trong bài đánh giá này có thể là liên kết tiếp thị liên kết mà không phát sinh thêm chi phí cho bạn. Điểm số và nhận định hoàn toàn độc lập.',
				'de' => 'Redaktioneller Hinweis: Einige Links in diesem Testbericht sind Affiliate-Links. Für Sie entstehen keine Mehrkosten; unsere Bewertungen bleiben zu 100 % unabhängig.',
				'fr' => 'Transparence éditoriale : Certains liens de cet avis peuvent être affiliés sans frais supplémentaires pour vous. Nos notes et verdicts restent 100 % indépendants.',
				'zh' => '编辑声明：本评测中的部分链接可能包含合作伙伴推广链接，不会增加您的任何费用；我们的评分与结论保持 100% 独立客观。',
				'es' => 'Aviso editorial: Algunos enlaces de esta reseña pueden ser enlaces de afiliados sin coste adicional para usted. Nuestras puntuaciones y veredictos son 100 % independientes.',
				'ja' => '編集ポリシー・広告開示：本レビュー内の一部リンクにはアフィリエイトプログラムが含まれる場合がありますが、読者の追加負担はなく、評価とスコアは100%独自の基準に基づいています。',
				'ko' => '편집 고지: 본 리뷰의 일부 링크는 제휴 링크일 수 있으나 독자에게 추가 비용이 발생하지 않으며, 모든 점수와 평가는 100% 독립적으로 작성됩니다.',
			),
			'disclosure_nfa'       => array(
				'en' => 'Not Financial Advice (NFA) / Editorial Disclosure: Digital assets, Web3 tools, and financial software carry risk. Content is for informational purposes only — always do your own research (DYOR).',
				'th' => 'คำเตือนความเสี่ยง (Not Financial Advice / NFA): เนื้อหารีวิวเครื่องมือการเงินและสินทรัพย์ดิจิทัลจัดทำขึ้นเพื่อให้ข้อมูลทางเทคนิคเท่านั้น ไม่ใช่คำแนะนำในการลงทุน โปรดศึกษาข้อมูลด้วยตนเอง (DYOR)',
				'vi' => 'Không phải lời khuyên tài chính (NFA): Nội dung đánh giá tài sản số và công cụ tài chính chỉ mang tính chất tham khảo thông tin. Hãy luôn tự nghiên cứu (DYOR).',
				'de' => 'Keine Finanzberatung (NFA): Digitale Vermögenswerte und Finanz-Tools bergen Risiken. Dieser Inhalt dient nur zu Informationszwecken – bitte recherchieren Sie stets selbst (DYOR).',
				'fr' => 'Pas un conseil financier (NFA) : Les actifs numériques et outils financiers comportent des risques. Contenu à titre informatif uniquement — faites vos propres recherches (DYOR).',
				'zh' => '非财务建议 (NFA) / 风险提示：数字资产与金融工具存在风险，本文仅供技术与信息参考，不构成任何投资建议，请务必自行研究 (DYOR)。',
				'es' => 'No es asesoramiento financiero (NFA): Los activos digitales y herramientas financieras conllevan riesgos. Contenido solo informativo — investigue siempre por su cuenta (DYOR).',
				'ja' => '非投資助言（NFA）/ 免責事項：暗号資産や金融ツールにはリスクが伴います。本記事は情報提供のみを目的としており、投資助言ではありません（DYOR）。',
				'ko' => '비재무 조언(NFA) / 유의사항: 디지털 자산 및 금융 도구는 위험을 수반합니다. 본 콘텐츠는 정보 제공 목적이며 투자 권유가 아닙니다(DYOR).',
			),
			'disclosure_both'      => array(
				'en' => 'Not Financial Advice & Editorial Disclosure: Some links may earn a partner commission at no extra cost to you. Scores are 100% independent, and content is informational only (NFA / DYOR).',
				'th' => 'การเปิดเผยข้อมูลและคำเตือน (Editorial Disclosure & NFA): บางลิงก์อาจเป็นลิงก์พาร์ทเนอร์โดยไม่มีค่าใช้จ่ายเพิ่ม คะแนนประเมินเป็นอิสระ 100% และเนื้อหาจัดทำเพื่อให้ข้อมูลเท่านั้น ไม่ใช่คำแนะนำการลงทุน (DYOR)',
				'vi' => 'Công bố biên tập & NFA: Một số liên kết có thể nhận hoa hồng đối tác. Điểm số độc lập 100% và nội dung chỉ mang tính thông tin, không phải lời khuyên tài chính (DYOR).',
				'de' => 'Redaktioneller Hinweis & NFA: Einige Links sind Partnerlinks ohne Mehrkosten. Bewertungen sind 100 % unabhängig; keine Finanzberatung (DYOR).',
				'fr' => 'Transparence éditoriale & NFA : Certains liens sont affiliés sans surcoût. Notes 100 % indépendantes ; contenu informatif uniquement, non financier (DYOR).',
				'zh' => '编辑声明与非财务建议 (NFA)：部分链接可能为合作伙伴链接且不增加您的费用。评分 100% 独立客观，内容仅供参考，不构成投资建议 (DYOR)。',
				'es' => 'Aviso editorial y NFA: Algunos enlaces pueden ser de afiliados sin coste extra. Puntuaciones 100 % independientes; contenido informativo, no financiero (DYOR).',
				'ja' => '広告開示および非投資助言（NFA）：一部リンクはアフィリエイトを含みますが評価は100%独立しています。また本記事は投資助言ではありません（DYOR）。',
				'ko' => '편집 고지 및 비재무 조언(NFA): 일부 링크는 제휴 링크일 수 있으나 평가는 100% 독립적이며, 본 내용은 투자 조언이 아닙니다(DYOR).',
			),
		);
	}

	/**
	 * Fetch a localized frontend label in one of the 9 supported languages.
	 *
	 * @param string $key  Label key.
	 * @param string $lang Optional 2-letter language override.
	 * @return string
	 */
	public static function front_label( $key, $lang = '' ) {
		$resolved_lang = self::get_frontend_lang( $lang );
		$dict          = self::get_frontend_dictionary();
		if ( ! isset( $dict[ $key ] ) ) {
			return $key;
		}
		if ( isset( $dict[ $key ][ $resolved_lang ] ) ) {
			return $dict[ $key ][ $resolved_lang ];
		}
		return isset( $dict[ $key ]['en'] ) ? $dict[ $key ]['en'] : $key;
	}

	/**
	 * Format currency + price string cleanly for display across supported currencies.
	 *
	 * @param string $price    Display price string (e.g. "5,490" or "149").
	 * @param string $currency Currency ISO code (THB, USD, VND, EUR, TWD, JPY, KRW).
	 * @return string
	 */
	public static function format_price_display( $price, $currency ) {
		$price = trim( (string) $price );
		if ( '' === $price ) {
			return '';
		}

		// If the editor already wrote a currency symbol or non-numeric word like "Free", preserve it cleanly.
		if ( preg_match( '/^(free|ฟรี|฿|\$|€|¥|₩|₫|NT\$)/iu', $price ) ) {
			return $price;
		}

		$symbols = array(
			'THB' => '฿',
			'USD' => '$',
			'VND' => '₫',
			'EUR' => '€',
			'TWD' => 'NT$',
			'JPY' => '¥',
			'KRW' => '₩',
		);

		$code = strtoupper( trim( (string) $currency ) );
		$sym  = isset( $symbols[ $code ] ) ? $symbols[ $code ] : $code . ' ';

		if ( 'VND' === $code ) {
			return $price . ' ' . $sym;
		}

		return $sym . $price;
	}
}
