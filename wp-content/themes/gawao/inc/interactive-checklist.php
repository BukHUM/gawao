<?php
/**
 * Gawao Interactive Checklist — Persistent Client-Side Checklist Shortcode
 *
 * Usage:
 * [gawao_checklist id="2fa-phone-migration" title="เช็กลิสต์ก่อนล้างเครื่องเก่า"]
 * <ul>
 *   <li>สำรอง Google Authenticator QR Export</li>
 *   <li>จด Backup Codes 10 ชุดเก็บออฟไลน์</li>
 * </ul>
 * [/gawao_checklist]
 *
 * Zero database load, 100% Cloudflare cache-safe, 0 KB on posts without shortcode.
 *
 * @package Gawao
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Track whether [gawao_checklist] was used on the current request.
 *
 * @param bool $set Optional setter.
 * @return bool
 */
function gawao_chk_is_active( $set = false ) {
	static $used = false;
	if ( $set ) {
		$used = true;
	}
	return $used;
}

/**
 * Localized UI labels for Interactive Checklists (6 languages).
 *
 * @return array<string,string>
 */
function gawao_chk_get_labels() {
	$lang = function_exists( 'gawao_get_active_lang_slug' )
		? gawao_get_active_lang_slug()
		: strtolower( substr( (string) get_locale(), 0, 2 ) );

	$dict = array(
		'th' => array(
			'default_title' => 'เช็กลิสต์ตรวจสอบทีละข้อ',
			'status'        => 'ทำครบแล้ว %1$s / %2$s ข้อ (%3$s%%)',
			'all_done'      => '🎉 ครบทุกข้อแล้ว! พร้อมดำเนินการอย่างปลอดภัย',
			'reset'         => 'รีเซ็ตเช็กลิสต์',
		),
		'en' => array(
			'default_title' => 'Interactive Step-by-Step Checklist',
			'status'        => '%1$s / %2$s items checked (%3$s%%)',
			'all_done'      => '🎉 All items verified! You are good to go.',
			'reset'         => 'Reset Checklist',
		),
		'vi' => array(
			'default_title' => 'Danh sách kiểm tra từng bước',
			'status'        => 'Đã hoàn tất %1$s / %2$s mục (%3$s%%)',
			'all_done'      => '🎉 Đã kiểm tra đủ 100% các mục quan trọng!',
			'reset'         => 'Đặt lại',
		),
		'de' => array(
			'default_title' => 'Interaktive Schritt-für-Schritt-Checkliste',
			'status'        => '%1$s / %2$s Punkte erledigt (%3$s%%)',
			'all_done'      => '🎉 Alle Punkte abgeschlossen!',
			'reset'         => 'Zurücksetzen',
		),
		'fr' => array(
			'default_title' => 'Liste de contrôle interactive',
			'status'        => '%1$s / %2$s étapes validées (%3$s%%)',
			'all_done'      => '🎉 Toutes les vérifications sont terminées !',
			'reset'         => 'Réinitialiser',
		),
		'zh' => array(
			'default_title' => '互動式逐項檢查清單',
			'status'        => '已完成 %1$s / %2$s 項 (%3$s%%)',
			'all_done'      => '🎉 恭喜！已完成所有關鍵檢查項目。',
			'reset'         => '重設清單',
		),
		'es' => array(
			'default_title' => 'Lista de verificación paso a paso',
			'status'        => '%1$s / %2$s puntos completados (%3$s%%)',
			'all_done'      => '🎉 ¡Todos los puntos verificados! Listo para continuar.',
			'reset'         => 'Reiniciar lista',
		),
		'ja' => array(
			'default_title' => 'ステップ確認チェックリスト',
			'status'        => '%1$s / %2$s 項目チェック済み (%3$s%%)',
			'all_done'      => '🎉 すべての項目を確認しました！',
			'reset'         => 'リセット',
		),
		'ko' => array(
			'default_title' => '단계별 점검 체크리스트',
			'status'        => '%1$s / %2$s 항목 완료 (%3$s%%)',
			'all_done'      => '🎉 모든 항목 확인 완료!',
			'reset'         => '초기화',
		),
	);

	return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['en'];
}

/**
 * Render [gawao_checklist id="..." title="..."]...[/gawao_checklist].
 *
 * @param array       $atts    Shortcode attributes.
 * @param string|null $content Inner HTML (`<ul><li>...</li></ul>` or newline items).
 * @return string
 */
function gawao_checklist_shortcode( $atts = array(), $content = null ) {
	if ( null === $content || '' === trim( $content ) ) {
		return '';
	}

	$labels = gawao_chk_get_labels();
	$atts   = shortcode_atts(
		array(
			'id'    => 'post-' . get_the_ID(),
			'title' => $labels['default_title'],
		),
		$atts,
		'gawao_checklist'
	);

	$cid   = sanitize_key( $atts['id'] );
	$items = array();

	if ( preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $content, $matches ) ) {
		foreach ( $matches[1] as $raw_li ) {
			$clean = trim( wp_kses_post( $raw_li ) );
			if ( '' !== $clean ) {
				$items[] = $clean;
			}
		}
	} else {
		foreach ( preg_split( '/\r?\n/', wp_strip_all_tags( $content ) ) as $line ) {
			$line = trim( ltrim( trim( $line ), '-*•' ) );
			if ( '' !== $line ) {
				$items[] = esc_html( $line );
			}
		}
	}

	if ( empty( $items ) ) {
		return '';
	}

	gawao_chk_is_active( true );

	ob_start();
	?>
	<div class="gawao-chk-card not-prose" data-gawao-chk="<?php echo esc_attr( $cid ); ?>">
		<div class="gawao-chk-head">
			<div>
				<h3 class="gawao-chk-title">☑ <?php echo esc_html( $atts['title'] ); ?></h3>
				<div class="gawao-chk-stat" data-chk-stat></div>
			</div>
			<button type="button" class="gawao-chk-reset" data-chk-reset><?php echo esc_html( $labels['reset'] ); ?></button>
		</div>
		<div class="gawao-chk-bar"><div class="gawao-chk-bar-fill" data-chk-bar></div></div>
		<ul class="gawao-chk-list">
			<?php foreach ( $items as $idx => $item_html ) : ?>
				<li class="gawao-chk-item" data-chk-idx="<?php echo esc_attr( (string) $idx ); ?>" tabindex="0" role="checkbox" aria-checked="false">
					<span class="gawao-chk-box" aria-hidden="true">✓</span>
					<span class="gawao-chk-text"><?php echo $item_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="gawao-chk-done" data-chk-done hidden><?php echo esc_html( $labels['all_done'] ); ?></div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'gawao_checklist', 'gawao_checklist_shortcode' );

/**
 * Output checklist CSS/JS in footer ONLY when [gawao_checklist] is present on the page.
 */
function gawao_chk_output_footer_assets() {
	if ( ! gawao_chk_is_active() ) {
		return;
	}
	$labels = gawao_chk_get_labels();
	?>
	<style id="gawao-chk-css">
		.gawao-chk-card {
			background: #f8fafc;
			border: 1px solid #cbd5e1;
			border-radius: 14px;
			padding: 18px 20px;
			margin: 26px 0;
		}
		html.dark .gawao-chk-card {
			background: #0f172a;
			border-color: #1e293b;
		}
		.gawao-chk-head {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
			margin-bottom: 10px;
		}
		.gawao-chk-title {
			margin: 0;
			font-size: 1.05rem;
			font-weight: 700;
			color: #0f172a;
		}
		html.dark .gawao-chk-title { color: #f8fafc; }
		.gawao-chk-stat {
			font-size: 0.82rem;
			font-weight: 600;
			color: #1a73e8;
			margin-top: 2px;
		}
		html.dark .gawao-chk-stat { color: #60a5fa; }
		.gawao-chk-reset {
			padding: 5px 11px;
			border-radius: 999px;
			border: 1px solid #cbd5e1;
			background: #ffffff;
			color: #475569;
			font-size: 0.76rem;
			font-weight: 600;
			cursor: pointer;
		}
		html.dark .gawao-chk-reset {
			background: #1e293b;
			border-color: #334155;
			color: #cbd5e1;
		}
		.gawao-chk-bar {
			height: 8px;
			border-radius: 999px;
			background: #e2e8f0;
			overflow: hidden;
			margin-bottom: 14px;
		}
		html.dark .gawao-chk-bar { background: #1e293b; }
		.gawao-chk-bar-fill {
			height: 100%;
			width: 0%;
			background: linear-gradient(90deg, #1a73e8, #16a34a);
			transition: width 0.2s ease;
		}
		.gawao-chk-list {
			list-style: none !important;
			margin: 0 !important;
			padding: 0 !important;
			display: flex;
			flex-direction: column;
			gap: 8px;
		}
		.gawao-chk-item {
			display: flex;
			align-items: flex-start;
			gap: 10px;
			padding: 10px 12px;
			border-radius: 10px;
			background: #ffffff;
			border: 1px solid #e2e8f0;
			cursor: pointer;
			user-select: none;
			transition: border-color 0.15s ease, background 0.15s ease;
		}
		.gawao-chk-item:hover { border-color: #1a73e8; }
		html.dark .gawao-chk-item {
			background: #1e293b;
			border-color: #334155;
		}
		.gawao-chk-box {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 20px;
			height: 20px;
			border-radius: 6px;
			border: 2px solid #94a3b8;
			color: transparent;
			font-size: 12px;
			font-weight: 700;
			flex-shrink: 0;
			margin-top: 2px;
		}
		.gawao-chk-text {
			font-size: 0.94rem;
			line-height: 1.55;
			color: #1e293b;
		}
		html.dark .gawao-chk-text { color: #e2e8f0; }
		.gawao-chk-item.is-checked .gawao-chk-box {
			background: #16a34a;
			border-color: #16a34a;
			color: #ffffff;
		}
		.gawao-chk-item.is-checked .gawao-chk-text {
			text-decoration: line-through;
			opacity: 0.72;
		}
		.gawao-chk-done {
			margin-top: 12px;
			padding: 10px 14px;
			border-radius: 10px;
			background: #dcfce7;
			color: #15803d;
			font-size: 0.88rem;
			font-weight: 700;
		}
		html.dark .gawao-chk-done {
			background: rgba(22, 163, 74, 0.2);
			color: #86efac;
		}
	</style>
	<script id="gawao-chk-js">
	(function () {
		var L = <?php echo wp_json_encode( $labels, JSON_UNESCAPED_UNICODE ); ?>;
		document.querySelectorAll('[data-gawao-chk]').forEach(function (card) {
			var id = 'gawao_chk_' + (card.getAttribute('data-gawao-chk') || 'default');
			var items = card.querySelectorAll('[data-chk-idx]');
			var statEl = card.querySelector('[data-chk-stat]');
			var barEl = card.querySelector('[data-chk-bar]');
			var doneEl = card.querySelector('[data-chk-done]');
			var resetBtn = card.querySelector('[data-chk-reset]');
			var state = {};

			try { state = JSON.parse(localStorage.getItem(id) || '{}') || {}; } catch (e) {}

			function save() {
				try { localStorage.setItem(id, JSON.stringify(state)); } catch (e) {}
			}

			function sync() {
				var done = 0;
				items.forEach(function (li) {
					var idx = li.getAttribute('data-chk-idx');
					var on = !!state[idx];
					if (on) done++;
					li.classList.toggle('is-checked', on);
					li.setAttribute('aria-checked', on ? 'true' : 'false');
				});
				var pct = Math.round((done / Math.max(1, items.length)) * 100);
				if (barEl) barEl.style.width = pct + '%';
				if (statEl) {
					statEl.textContent = L.status
						.replace('%1$s', String(done))
						.replace('%2$s', String(items.length))
						.replace('%3$s', String(pct));
				}
				if (doneEl) {
					if (done === items.length) doneEl.removeAttribute('hidden');
					else doneEl.setAttribute('hidden', '');
				}
			}

			items.forEach(function (li) {
				function toggle() {
					var idx = li.getAttribute('data-chk-idx');
					if (state[idx]) delete state[idx];
					else state[idx] = 1;
					save();
					sync();
				}
				li.addEventListener('click', function (e) {
					if (e.target.tagName === 'A') return;
					toggle();
				});
				li.addEventListener('keydown', function (e) {
					if (e.key === ' ' || e.key === 'Enter') {
						e.preventDefault();
						toggle();
					}
				});
			});

			if (resetBtn) {
				resetBtn.addEventListener('click', function () {
					state = {};
					save();
					sync();
				});
			}

			sync();
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'gawao_chk_output_footer_assets', 31 );
