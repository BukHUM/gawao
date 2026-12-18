<?php
/**
 * Gawao Interactive FAQ, Checklist & Quiz — Bilingual EN/TH Admin + 9-Language Frontend UI Helper
 *
 * Automatically resolves wp-admin locale via `get_user_locale()` (EN / TH)
 * and frontend visitor locale via Polylang / WPML / `get_locale()` across 9 languages:
 * TH, EN, VI, DE, FR, ZH, ES, JA, KO.
 *
 * @package Gawao_Interactive_Blocks
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_IB_I18n {

	/**
	 * Supported 2-letter frontend language codes (9 languages).
	 *
	 * @var string[]
	 */
	const FRONT_LANGS = array( 'th', 'en', 'vi', 'de', 'fr', 'zh', 'es', 'ja', 'ko' );

	/**
	 * Detect active admin language ('th' or 'en') from `get_user_locale()`.
	 *
	 * @return string
	 */
	public static function get_admin_lang() {
		$raw = function_exists( 'get_user_locale' ) ? (string) get_user_locale() : (string) get_locale();
		$raw = strtolower( trim( $raw ) );
		return ( 0 === strpos( $raw, 'th' ) ) ? 'th' : 'en';
	}

	/**
	 * Detect active frontend language across 9 supported languages.
	 *
	 * @return string
	 */
	public static function get_front_lang() {
		$raw = '';

		if ( ! is_admin() && function_exists( 'pll_current_language' ) ) {
			$pll = (string) pll_current_language( 'slug' );
			if ( '' !== $pll ) {
				$raw = $pll;
			}
		}

		if ( '' === $raw && defined( 'ICL_LANGUAGE_CODE' ) ) {
			$raw = (string) ICL_LANGUAGE_CODE;
		}

		if ( '' === $raw ) {
			$raw = function_exists( 'get_locale' ) ? (string) get_locale() : 'en';
		}

		$prefix = substr( strtolower( trim( $raw ) ), 0, 2 );
		if ( in_array( $prefix, self::FRONT_LANGS, true ) ) {
			return $prefix;
		}

		return 'en';
	}

	/**
	 * Translate a frontend UI label into one of 9 languages (TH, EN, VI, DE, FR, ZH, ES, JA, KO).
	 *
	 * @param string      $key  Frontend label key.
	 * @param string|null $lang Optional explicit 2-letter language slug.
	 * @return string
	 */
	public static function front( $key, $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_front_lang();
		}
		$dict = self::get_frontend_dictionary();
		if ( isset( $dict[ $key ][ $lang ] ) && '' !== $dict[ $key ][ $lang ] ) {
			return $dict[ $key ][ $lang ];
		}
		if ( isset( $dict[ $key ]['en'] ) ) {
			return $dict[ $key ]['en'];
		}
		return $key;
	}

	/**
	 * Return all localized frontend UI labels for inline JS localization.
	 *
	 * @param string|null $lang Optional explicit 2-letter language slug.
	 * @return array<string,string>
	 */
	public static function get_front_js_labels( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::get_front_lang();
		}
		$keys = array(
			'completed',
			'reset_progress',
			'step',
			'of',
			'prev_question',
			'next_question',
			'see_result',
			'start_over',
			'recommended_for_you',
			'match_label',
			'no_results',
			'ymyl_disclaimer',
		);
		$out  = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::front( $k, $lang );
		}
		return $out;
	}

	/**
	 * Translate an admin UI key ('en' or 'th').
	 *
	 * @param string      $key  Admin dictionary key.
	 * @param string|null $lang Optional 'en' or 'th'.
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
	 * 9-language frontend dictionary (TH, EN, VI, DE, FR, ZH, ES, JA, KO).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_frontend_dictionary() {
		static $dict = null;
		if ( null !== $dict ) {
			return $dict;
		}

		$dict = array(
			'faq_heading'         => array(
				'en' => 'Frequently Asked Questions',
				'th' => 'คำถามที่พบบ่อย (FAQ)',
				'vi' => 'Câu hỏi thường gặp',
				'de' => 'Häufig gestellte Fragen',
				'fr' => 'Questions fréquentes',
				'zh' => '常见问题解答',
				'es' => 'Preguntas frecuentes',
				'ja' => 'よくある質問',
				'ko' => '자주 묻는 질문',
			),
			'search_placeholder'  => array(
				'en' => 'Search questions...',
				'th' => 'ค้นหาคำถาม...',
				'vi' => 'Tìm kiếm câu hỏi...',
				'de' => 'Fragen durchsuchen...',
				'fr' => 'Rechercher une question...',
				'zh' => '搜索问题...',
				'es' => 'Buscar preguntas...',
				'ja' => '質問を検索...',
				'ko' => '질문 검색...',
			),
			'no_results'          => array(
				'en' => 'No matching questions found.',
				'th' => 'ไม่พบคำถามที่ตรงกับการค้นหา',
				'vi' => 'Không tìm thấy câu hỏi phù hợp.',
				'de' => 'Keine passenden Fragen gefunden.',
				'fr' => 'Aucune question correspondante trouvée.',
				'zh' => '未找到匹配的问题。',
				'es' => 'No se encontraron preguntas coincidentes.',
				'ja' => '一致する質問が見つかりませんでした。',
				'ko' => '일치하는 질문을 찾을 수 없습니다.',
			),
			'completed'           => array(
				'en' => 'Completed',
				'th' => 'ดำเนินการแล้ว',
				'vi' => 'Hoàn thành',
				'de' => 'Abgeschlossen',
				'fr' => 'Terminé',
				'zh' => '已完成',
				'es' => 'Completado',
				'ja' => '完了',
				'ko' => '완료됨',
			),
			'reset_progress'      => array(
				'en' => 'Reset Progress',
				'th' => 'รีเซ็ตความคืบหน้า',
				'vi' => 'Đặt lại tiến độ',
				'de' => 'Fortschritt zurücksetzen',
				'fr' => 'Réinitialiser',
				'zh' => '重置进度',
				'es' => 'Reiniciar progreso',
				'ja' => '進捗をリセット',
				'ko' => '진행률 초기화',
			),
			'step'                => array(
				'en' => 'Step',
				'th' => 'ขั้นตอนที่',
				'vi' => 'Bước',
				'de' => 'Schritt',
				'fr' => 'Étape',
				'zh' => '第',
				'es' => 'Paso',
				'ja' => 'ステップ',
				'ko' => '단계',
			),
			'of'                  => array(
				'en' => 'of',
				'th' => 'จาก',
				'vi' => 'trên',
				'de' => 'von',
				'fr' => 'sur',
				'zh' => '/',
				'es' => 'de',
				'ja' => '/',
				'ko' => '/',
			),
			'prev_question'       => array(
				'en' => 'Back',
				'th' => 'ย้อนกลับ',
				'vi' => 'Quay lại',
				'de' => 'Zurück',
				'fr' => 'Retour',
				'zh' => '上一步',
				'es' => 'Atrás',
				'ja' => '戻る',
				'ko' => '이전',
			),
			'next_question'       => array(
				'en' => 'Next Question',
				'th' => 'คำถามถัดไป',
				'vi' => 'Câu hỏi tiếp theo',
				'de' => 'Nächste Frage',
				'fr' => 'Question suivante',
				'zh' => '下一题',
				'es' => 'Siguiente pregunta',
				'ja' => '次の質問',
				'ko' => '다음 질문',
			),
			'see_result'          => array(
				'en' => 'See Recommendation',
				'th' => 'ดูคำแนะนำที่เหมาะกับคุณ',
				'vi' => 'Xem đề xuất',
				'de' => 'Empfehlung anzeigen',
				'fr' => 'Voir la recommandation',
				'zh' => '查看推荐结果',
				'es' => 'Ver recomendación',
				'ja' => 'おすすめを見る',
				'ko' => '추천 결과 보기',
			),
			'start_over'          => array(
				'en' => 'Start Over',
				'th' => 'ทำแบบทดสอบใหม่',
				'vi' => 'Làm lại',
				'de' => 'Neu starten',
				'fr' => 'Recommencer',
				'zh' => '重新开始',
				'es' => 'Empezar de nuevo',
				'ja' => '最初からやり直す',
				'ko' => '다시 시작',
			),
			'recommended_for_you' => array(
				'en' => 'Recommended for You',
				'th' => 'ตัวเลือกที่แนะนำสำหรับคุณ',
				'vi' => 'Đề xuất dành cho bạn',
				'de' => 'Für Sie empfohlen',
				'fr' => 'Recommandé pour vous',
				'zh' => '为您推荐',
				'es' => 'Recomendado para ti',
				'ja' => 'あなたへのおすすめ',
				'ko' => '맞춤 추천 결과',
			),
			'match_label'         => array(
				'en' => 'Match',
				'th' => 'ความเหมาะสม',
				'vi' => 'Độ phù hợp',
				'de' => 'Übereinstimmung',
				'fr' => 'Compatibilité',
				'zh' => '匹配度',
				'es' => 'Coincidencia',
				'ja' => 'マッチ度',
				'ko' => '일치도',
			),
			'ymyl_disclaimer'     => array(
				'en' => 'Informational guidance only — not financial, legal, or medical advice. Please verify specifications before deciding.',
				'th' => 'ข้อมูลนี้จัดทำขึ้นเพื่อประกอบการตัดสินใจเบื้องต้นเท่านั้น ไม่ใช่คำแนะนำทางการเงิน กฎหมาย หรือการแพทย์ โปรดตรวจสอบเงื่อนไขก่อนตัดสินใจ',
				'vi' => 'Chỉ mang tính tham khảo thông tin — không phải tư vấn tài chính, pháp lý hay y tế.',
				'de' => 'Nur zur Information — keine Finanz-, Rechts- oder Medizinberatung.',
				'fr' => 'À titre informatif uniquement — ne constitue pas un conseil financier, juridique ou médical.',
				'zh' => '仅供参考，不构成财务、法律或医疗建议，请以官方最新说明为准。',
				'es' => 'Solo con fines informativos: no constituye asesoramiento financiero, legal ni médico.',
				'ja' => '情報提供のみを目的としており、金融・法律・医療上の助言ではありません。',
				'ko' => '정보 제공 목적의 안내이며 재무·법률·의료 자문이 아닙니다.',
			),
		);

		return $dict;
	}

	/**
	 * Bilingual EN / TH Admin UI dictionary.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_admin_dictionary() {
		static $admin = null;
		if ( null !== $admin ) {
			return $admin;
		}

		$admin = array(
			'plugin_title'     => array(
				'en' => 'Gawao Interactive FAQ, Checklist & Quiz',
				'th' => 'Gawao Interactive FAQ, Checklist & Quiz',
			),
			'plugin_subtitle'  => array(
				'en' => '3-in-1 Zero-Cookie Interactive Content Suite — Accessible FAQ + Schema, Persistent localStorage Checklist & Weighted Finder Quiz (100% Edge-Cache Safe).',
				'th' => 'ชุดเครื่องมือคอนเทนต์โต้ตอบ 3-in-1 ไร้คุกกี้ — FAQ Accordion พร้อม Schema, Checklist บันทึกความคืบหน้าในเบราว์เซอร์ และแบบทดสอบแนะนำสินค้า/เครื่องมือ (รองรับ Cloudflare Edge Cache 100%)',
			),
			'kpi_quizzes'      => array(
				'en' => 'Saved Finder Quizzes',
				'th' => 'แบบทดสอบ Finder ที่บันทึกไว้',
			),
			'kpi_quizzes_sub'  => array(
				'en' => 'CPT-free JSON quiz repository',
				'th' => 'เก็บข้อมูลเบาไร้ CPT พร้อมใช้งานทันที',
			),
			'kpi_modules'      => array(
				'en' => 'Active Modules',
				'th' => 'โมดูลที่เปิดใช้งาน',
			),
			'kpi_modules_sub'  => array(
				'en' => 'FAQ · Checklist · Finder Quiz',
				'th' => 'FAQ · Checklist · Finder Quiz',
			),
			'kpi_payload'      => array(
				'en' => 'Frontend Payload',
				'th' => 'ขนาดไฟล์หน้าเว็บ (CSS+JS)',
			),
			'kpi_payload_sub'  => array(
				'en' => 'Conditional load (< 9 KB target)',
				'th' => 'โหลดเฉพาะหน้าที่มีบล็อก (< 9 KB)',
			),
			'kpi_cache'        => array(
				'en' => 'Edge Cache Compatibility',
				'th' => 'รองรับ Cloudflare Edge Cache',
			),
			'kpi_cache_sub'    => array(
				'en' => 'Zero guest cookies · localStorage only',
				'th' => 'ไร้คุกกี้ผู้ชม · ใช้ localStorage 100%',
			),
			'tab_builder'      => array(
				'en' => 'Visual FAQ & Checklist Builder',
				'th' => 'สร้าง FAQ & Checklist พร้อมพรีวิว',
			),
			'tab_quizzes'      => array(
				'en' => 'Finder Quiz Studio',
				'th' => 'สตูดิโอสร้างแบบทดสอบ (Quiz Studio)',
			),
			'tab_settings'     => array(
				'en' => 'Global Styling, Dark Mode & Schema',
				'th' => 'ตั้งค่าดีไซน์, Dark Mode & Schema',
			),
			'tab_docs'         => array(
				'en' => 'Shortcodes, Blocks & Coexistence',
				'th' => 'คู่มือ Shortcode, บล็อก & การทำงานร่วมกับธีม',
			),
			'saved_notice'     => array(
				'en' => 'Settings updated successfully.',
				'th' => 'บันทึกการตั้งค่าเรียบร้อยแล้ว',
			),
			'quiz_saved'       => array(
				'en' => 'Finder Quiz saved successfully.',
				'th' => 'บันทึกแบบทดสอบ Finder เรียบร้อยแล้ว',
			),
			'quiz_deleted'     => array(
				'en' => 'Finder Quiz deleted.',
				'th' => 'ลบแบบทดสอบเรียบร้อยแล้ว',
			),
			'quiz_duplicated'  => array(
				'en' => 'Finder Quiz duplicated.',
				'th' => 'ทำสำเนาแบบทดสอบเรียบร้อยแล้ว',
			),
			'btn_copy'         => array(
				'en' => 'Copy Shortcode',
				'th' => 'คัดลอก Shortcode',
			),
			'copied'           => array(
				'en' => 'Copied!',
				'th' => 'คัดลอกแล้ว!',
			),
			'btn_save'         => array(
				'en' => 'Save Global Settings',
				'th' => 'บันทึกการตั้งค่าทั้งหมด',
			),
			'coexist_badge'    => array(
				'en' => 'Gawao Theme Coexistence Active',
				'th' => 'โหมดทำงานร่วมกับธีม Gawao อัตโนมัติ',
			),
		);

		return $admin;
	}
}
