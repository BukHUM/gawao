<?php
/**
 * Gawao Learning Path — Zero-DB Client-Side Series Progress Tracker
 *
 * Automatically enhances series navigation blocks (<!-- series-nav:start --> ... <!-- series-nav:end -->)
 * on both Single Episode Posts and Series Hub Pages (Excel, Word, Linux, etc.) across all 6 languages,
 * and also provides [gawao_learning_path] for custom course lists.
 *
 * Zero database writes, 100% compatible with Cloudflare / Super Page Cache, 0 KB loaded on non-series pages.
 *
 * @package Gawao
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get localized Learning Path labels for the active Polylang language.
 *
 * @return array<string,string>
 */
function gawao_lp_get_labels() {
	$lang = function_exists( 'gawao_get_active_lang_slug' )
		? gawao_get_active_lang_slug()
		: strtolower( substr( (string) get_locale(), 0, 2 ) );

	$dict = array(
		'th' => array(
			'progress'   => 'ความคืบหน้าการเรียนของคุณ',
			'done_count' => 'เรียนจบแล้ว %1$s / %2$s ตอน (%3$s%%)',
			'mark_done'  => 'ทำเครื่องหมายว่าเรียนจบตอนนี้แล้ว',
			'completed'  => '✓ เรียนจบตอนนี้แล้ว',
			'next_ep'    => 'เรียนต่อตอนถัดไป',
			'continue'   => 'เรียนต่อจากตอนล่าสุด',
			'reset'      => 'ล้างความคืบหน้า',
			'saved_note' => 'บันทึกอัตโนมัติในเบราว์เซอร์เครื่องนี้ (ไม่ต้องล็อกอิน)',
		),
		'en' => array(
			'progress'   => 'Your Course Progress',
			'done_count' => 'Completed %1$s / %2$s lessons (%3$s%%)',
			'mark_done'  => 'Mark this lesson complete',
			'completed'  => '✓ Lesson Completed',
			'next_ep'    => 'Next Lesson',
			'continue'   => 'Continue Next Unread Lesson',
			'reset'      => 'Reset Progress',
			'saved_note' => 'Saved automatically in this browser (no login required)',
		),
		'vi' => array(
			'progress'   => 'Tiến độ học tập của bạn',
			'done_count' => 'Đã hoàn thành %1$s / %2$s bài (%3$s%%)',
			'mark_done'  => 'Đánh dấu đã học xong bài này',
			'completed'  => '✓ Đã học xong bài này',
			'next_ep'    => 'Học tiếp bài sau',
			'continue'   => 'Tiếp tục bài chưa học',
			'reset'      => 'Đặt lại tiến độ',
			'saved_note' => 'Tự động lưu trên trình duyệt này (không cần đăng nhập)',
		),
		'de' => array(
			'progress'   => 'Ihr Lernfortschritt',
			'done_count' => '%1$s / %2$s Lektionen abgeschlossen (%3$s%%)',
			'mark_done'  => 'Diese Lektion als erledigt markieren',
			'completed'  => '✓ Lektion abgeschlossen',
			'next_ep'    => 'Nächste Lektion',
			'continue'   => 'Mit nächster Lektion fortfahren',
			'reset'      => 'Fortschritt zurücksetzen',
			'saved_note' => 'Automatisch lokal im Browser gespeichert (kein Login nötig)',
		),
		'fr' => array(
			'progress'   => 'Votre progression dans la série',
			'done_count' => '%1$s / %2$s leçons terminées (%3$s%%)',
			'mark_done'  => 'Marquer cette leçon comme terminée',
			'completed'  => '✓ Leçon terminée',
			'next_ep'    => 'Leçon suivante',
			'continue'   => 'Reprendre à la prochaine leçon',
			'reset'      => 'Réinitialiser',
			'saved_note' => 'Sauvegardé automatiquement dans votre navigateur (sans compte)',
		),
		'zh' => array(
			'progress'   => '您的系列課程學習進度',
			'done_count' => '已完成 %1$s / %2$s 集 (%3$s%%)',
			'mark_done'  => '標記本集為已讀完',
			'completed'  => '✓ 本集已完成學習',
			'next_ep'    => '前往下一集',
			'continue'   => '繼續學習下一集',
			'reset'      => '重設學習進度',
			'saved_note' => '進度自動儲存於本機瀏覽器（免註冊登入）',
		),
		'es' => array(
			'progress'   => 'Tu progreso en la serie',
			'done_count' => '%1$s / %2$s lecciones completadas (%3$s%%)',
			'mark_done'  => 'Marcar esta lección como completada',
			'completed'  => '✓ Lección completada',
			'next_ep'    => 'Siguiente lección',
			'continue'   => 'Continuar siguiente lección',
			'reset'      => 'Reiniciar progreso',
			'saved_note' => 'Guardado automáticamente en este navegador (sin registro)',
		),
		'ja' => array(
			'progress'   => 'シリーズの学習進捗',
			'done_count' => '%1$s / %2$s 回 完了 (%3$s%%)',
			'mark_done'  => 'この回を完了としてマーク',
			'completed'  => '✓ 学習完了',
			'next_ep'    => '次の回へ進む',
			'continue'   => '未読の回から続ける',
			'reset'      => '進捗をリセット',
			'saved_note' => 'このブラウザに自動保存されます（ログイン不要）',
		),
		'ko' => array(
			'progress'   => '시리즈 학습 진도',
			'done_count' => '%1$s / %2$s편 학습 완료 (%3$s%%)',
			'mark_done'  => '이 강의 완료로 표시',
			'completed'  => '✓ 학습 완료됨',
			'next_ep'    => '다음 강의 보기',
			'continue'   => '다음 미학습 강의 이어보기',
			'reset'      => '진도 초기화',
			'saved_note' => '현재 브라우저에 자동 저장됩니다 (로그인 불필요)',
		),
	);

	return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['en'];
}

/**
 * Global flag tracking whether current request rendered a Learning Path block.
 *
 * @param bool $set Optional setter.
 * @return bool
 */
function gawao_lp_is_active_on_request( $set = false ) {
	static $active = false;
	if ( $set ) {
		$active = true;
	}
	return $active;
}

/**
 * Automatically wrap <!-- series-nav:start --> ... <!-- series-nav:end --> blocks
 * with data-gawao-lp container so client-side JS upgrades them into interactive trackers.
 *
 * @param string $content Post HTML content.
 * @return string
 */
function gawao_lp_enhance_series_nav_content( $content ) {
	if ( ! is_singular() || false === strpos( $content, 'series-nav:start' ) ) {
		return $content;
	}

	gawao_lp_is_active_on_request( true );
	$mode = is_page() ? 'hub' : 'episode';

	return preg_replace(
		'/<!--\s*series-nav:start\s*-->(.*?)<!--\s*series-nav:end\s*-->/s',
		'<!-- series-nav:start --><div class="gawao-lp-wrap not-prose" data-gawao-lp="' . esc_attr( $mode ) . '">$1</div><!-- series-nav:end -->',
		$content
	);
}
add_filter( 'the_content', 'gawao_lp_enhance_series_nav_content', 25 );

/**
 * Optional [gawao_learning_path title="..."]...[/gawao_learning_path] shortcode for custom lists.
 *
 * @param array       $atts    Shortcode attributes.
 * @param string|null $content Enclosed HTML list.
 * @return string
 */
function gawao_lp_shortcode( $atts = array(), $content = null ) {
	if ( null === $content || '' === trim( $content ) ) {
		return '';
	}
	$atts = shortcode_atts(
		array(
			'title' => '',
			'mode'  => is_page() ? 'hub' : 'episode',
		),
		$atts,
		'gawao_learning_path'
	);

	gawao_lp_is_active_on_request( true );
	$heading = '' !== $atts['title'] ? '<p style="margin:0 0 10px;font-weight:700;font-size:1.1em">' . esc_html( $atts['title'] ) . '</p>' : '';

	return '<div class="gawao-lp-wrap not-prose" data-gawao-lp="' . esc_attr( $atts['mode'] ) . '"><div class="gawao-lp-box">' . $heading . do_shortcode( $content ) . '</div></div>';
}
add_shortcode( 'gawao_learning_path', 'gawao_lp_shortcode' );

/**
 * Output compact CSS & JS strictly in wp_footer ONLY on pages that actually rendered a Learning Path.
 */
function gawao_lp_output_footer_assets() {
	if ( ! gawao_lp_is_active_on_request() ) {
		return;
	}

	$labels = gawao_lp_get_labels();
	?>
	<style id="gawao-lp-css">
		.gawao-lp-wrap > div {
			background: #f8fafc !important;
			border: 1px solid #dbe4ef !important;
			border-radius: 14px !important;
			padding: 20px 22px !important;
			margin: 28px 0 !important;
			color: #0f172a;
		}
		html.dark .gawao-lp-wrap > div {
			background: #0f172a !important;
			border-color: #1e293b !important;
			color: #f8fafc !important;
		}
		html.dark .gawao-lp-wrap a {
			color: #93c5fd !important;
		}
		.gawao-lp-header {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 10px;
			padding: 14px 16px;
			margin-bottom: 14px;
		}
		html.dark .gawao-lp-header {
			background: #1e293b;
			border-color: #334155;
		}
		.gawao-lp-toprow {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
			margin-bottom: 8px;
		}
		.gawao-lp-title {
			font-size: 0.88rem;
			font-weight: 700;
			color: #0f172a;
		}
		html.dark .gawao-lp-title { color: #f8fafc; }
		.gawao-lp-stat {
			font-size: 0.84rem;
			font-weight: 700;
			color: #1a73e8;
		}
		html.dark .gawao-lp-stat { color: #60a5fa; }
		.gawao-lp-bar {
			height: 9px;
			border-radius: 999px;
			background: #e2e8f0;
			overflow: hidden;
		}
		html.dark .gawao-lp-bar { background: #0f172a; }
		.gawao-lp-bar-fill {
			height: 100%;
			background: linear-gradient(90deg, #1a73e8, #16a34a);
			width: 0%;
			transition: width 0.25s ease;
		}
		.gawao-lp-actions {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
			margin-top: 12px;
		}
		.gawao-lp-btn {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 7px 14px;
			border-radius: 999px;
			font-size: 0.83rem;
			font-weight: 600;
			border: 1px solid #cbd5e1;
			background: #ffffff;
			color: #0f172a !important;
			text-decoration: none !important;
			cursor: pointer;
			transition: all 0.15s ease;
		}
		.gawao-lp-btn.is-done {
			background: #dcfce7;
			border-color: #16a34a;
			color: #15803d !important;
		}
		.gawao-lp-btn.is-primary {
			background: #1a73e8;
			border-color: #1a73e8;
			color: #ffffff !important;
		}
		html.dark .gawao-lp-btn {
			background: #0f172a;
			border-color: #334155;
			color: #e2e8f0 !important;
		}
		html.dark .gawao-lp-btn.is-done {
			background: rgba(22, 163, 74, 0.2);
			border-color: #22c55e;
			color: #86efac !important;
		}
		html.dark .gawao-lp-btn.is-primary {
			background: #3b82f6;
			border-color: #3b82f6;
			color: #ffffff !important;
		}
		.gawao-lp-note {
			font-size: 0.75rem;
			color: #64748b;
		}
		html.dark .gawao-lp-note { color: #94a3b8; }
		.gawao-lp-chk {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 18px;
			height: 18px;
			border-radius: 5px;
			border: 1.5px solid #94a3b8;
			margin-right: 7px;
			font-size: 11px;
			font-weight: 700;
			vertical-align: text-bottom;
			cursor: pointer;
			color: transparent;
			background: transparent;
		}
		.gawao-lp-chk.is-checked {
			background: #16a34a;
			border-color: #16a34a;
			color: #ffffff;
		}
	</style>
	<script id="gawao-lp-js">
	(function () {
		var L = <?php echo wp_json_encode( $labels, JSON_UNESCAPED_UNICODE ); ?>;
		var KEY = 'gawao_lp_done_v1';

		function normPath(url) {
			try {
				var u = new URL(url, window.location.origin);
				return u.pathname.replace(/\/+$/, '') || '/';
			} catch (e) {
				return '';
			}
		}

		function loadMap() {
			try {
				return JSON.parse(localStorage.getItem(KEY) || '{}') || {};
			} catch (e) {
				return {};
			}
		}

		function saveMap(m) {
			try {
				localStorage.setItem(KEY, JSON.stringify(m));
			} catch (e) {}
		}

		var curPath = normPath(window.location.href);

		document.querySelectorAll('[data-gawao-lp]').forEach(function (wrap) {
			var mode = wrap.getAttribute('data-gawao-lp') || 'episode';
			var inner = wrap.firstElementChild;
			var list = wrap.querySelector('ol, ul');
			if (!inner || !list) return;

			var items = Array.prototype.slice.call(list.querySelectorAll('li'));
			if (!items.length) return;

			var header = document.createElement('div');
			header.className = 'gawao-lp-header';
			inner.insertBefore(header, inner.firstChild);

			function render() {
				var doneMap = loadMap();
				var totalCount = items.length;
				var doneCount = 0;
				var nextUnreadUrl = '';
				var foundCurrent = false;
				var nextAfterCurrentUrl = '';

				items.forEach(function (li) {
					var a = li.querySelector('a[href]');
					var isCur = !a && li.querySelector('strong');
					var p = a ? normPath(a.getAttribute('href')) : (isCur ? curPath : '');

					var oldChk = li.querySelector('.gawao-lp-chk');
					if (oldChk) oldChk.remove();

					if (p) {
						var isDone = !!doneMap[p];
						if (isDone) doneCount++;
						if (!isDone && a && !nextUnreadUrl) {
							nextUnreadUrl = a.getAttribute('href');
						}
						if (foundCurrent && a && !nextAfterCurrentUrl) {
							nextAfterCurrentUrl = a.getAttribute('href');
						}
						if (isCur) foundCurrent = true;

						var chk = document.createElement('button');
						chk.type = 'button';
						chk.className = 'gawao-lp-chk' + (isDone ? ' is-checked' : '');
						chk.textContent = '✓';
						chk.setAttribute('aria-label', L.mark_done);
						chk.addEventListener('click', function () {
							var m = loadMap();
							if (m[p]) delete m[p];
							else m[p] = 1;
							saveMap(m);
							render();
						});
						li.insertBefore(chk, li.firstChild);
					}
				});

				var pct = Math.round((doneCount / Math.max(1, totalCount)) * 100);
				var statTxt = L.done_count
					.replace('%1$s', String(doneCount))
					.replace('%2$s', String(totalCount))
					.replace('%3$s', String(pct));

				var curIsDone = !!doneMap[curPath];
				var btnsHtml = '';
				if (mode === 'episode') {
					btnsHtml += '<button type="button" class="gawao-lp-btn' + (curIsDone ? ' is-done' : '') + '" data-lp-toggle-cur>' +
						(curIsDone ? L.completed : L.mark_done) + '</button>';
					if (nextAfterCurrentUrl) {
						btnsHtml += '<a href="' + nextAfterCurrentUrl + '" class="gawao-lp-btn is-primary">' + L.next_ep + ' &rarr;</a>';
					}
				} else {
					if (nextUnreadUrl) {
						btnsHtml += '<a href="' + nextUnreadUrl + '" class="gawao-lp-btn is-primary">' + L.continue + ' &rarr;</a>';
					}
					if (doneCount > 0) {
						btnsHtml += '<button type="button" class="gawao-lp-btn" data-lp-reset>' + L.reset + '</button>';
					}
				}

				header.innerHTML =
					'<div class="gawao-lp-toprow">' +
						'<span class="gawao-lp-title">🎯 ' + L.progress + '</span>' +
						'<span class="gawao-lp-stat">' + statTxt + '</span>' +
					'</div>' +
					'<div class="gawao-lp-bar"><div class="gawao-lp-bar-fill" style="width:' + pct + '%"></div></div>' +
					'<div class="gawao-lp-actions">' +
						'<div style="display:flex;flex-wrap:wrap;gap:8px;">' + btnsHtml + '</div>' +
						'<span class="gawao-lp-note">' + L.saved_note + '</span>' +
					'</div>';

				var btnCur = header.querySelector('[data-lp-toggle-cur]');
				if (btnCur) {
					btnCur.addEventListener('click', function () {
						var m = loadMap();
						if (m[curPath]) delete m[curPath];
						else m[curPath] = 1;
						saveMap(m);
						render();
					});
				}

				var btnReset = header.querySelector('[data-lp-reset]');
				if (btnReset) {
					btnReset.addEventListener('click', function () {
						var m = loadMap();
						items.forEach(function (li) {
							var a = li.querySelector('a[href]');
							if (a) delete m[normPath(a.getAttribute('href'))];
						});
						saveMap(m);
						render();
					});
				}
			}

			render();

			// Auto-mark episode completed when reader scrolls past 85% of article content
			if (mode === 'episode') {
				var art = document.getElementById('article-content');
				var autoMarked = false;
				if (art) {
					window.addEventListener('scroll', function () {
						if (autoMarked) return;
						var rect = art.getBoundingClientRect();
						var readRatio = (window.innerHeight - rect.top) / Math.max(1, rect.height);
						if (readRatio >= 0.85) {
							autoMarked = true;
							var m = loadMap();
							if (!m[curPath]) {
								m[curPath] = 1;
								saveMap(m);
								render();
							}
						}
					}, { passive: true });
				}
			}
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'gawao_lp_output_footer_assets', 30 );
