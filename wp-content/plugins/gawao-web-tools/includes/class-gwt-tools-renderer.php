<?php
/**
 * Gawao Web Tools — Server-Side Tool Workspace Shells [gawao_tool id="..."]
 *
 * Renders localized semantic HTML controls for all 6 Phase 1A tools and enqueues
 * ONLY the single JS module required for the requested tool.
 *
 * @package Gawao_Web_Tools
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_Tools_Renderer {

	/**
	 * Shortcode callback for [gawao_tool id="..."].
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id' => '',
			),
			$atts,
			'gawao_tool'
		);

		$tid = Gawao_WT_I18n::normalize_tool_id( (string) $atts['id'] );
		if ( '' === $tid ) {
			return '';
		}

		$lang = Gawao_WT_I18n::get_active_lang();

		if ( class_exists( 'Gawao_WT_Admin' ) && ! Gawao_WT_Admin::is_tool_enabled( $tid ) ) {
			$settings = Gawao_WT_Admin::get_settings();
			if ( 'notice' === $settings['disabled_behavior'] ) {
				wp_enqueue_style( 'gawao-wt-core' );
				$ui      = Gawao_WT_I18n::get_ui_labels( $lang );
				$hub_url = Gawao_WT_I18n::get_hub_url( $lang );
				return '<div class="gwt-app gwt-disabled-notice not-prose"><p style="margin:0 0 0.85rem;font-weight:600;">'
					. esc_html( $ui['tool_disabled'] )
					. '</p><a href="' . esc_url( $hub_url ) . '" class="gwt-btn gwt-btn-secondary gwt-btn-sm">'
					. esc_html( $ui['all_tools_btn'] ) . ' &rarr;</a></div>';
			}
		}

		wp_enqueue_style( 'gawao-wt-core' );
		wp_enqueue_script( 'gawao-wt-core' );
		if ( in_array( $tid, array( 'pdf-toolkit', 'pdf-watermark-sign' ), true ) ) {
			wp_enqueue_script( 'gawao-wt-pdflib' );
			wp_enqueue_script( 'gawao-wt-pdfjs' );
		}
		wp_enqueue_script( 'gawao-wt-tool-' . $tid );

		switch ( $tid ) {
			case 'screen-hardware-tester':
				return self::render_screen_hardware( $lang );
			case 'llm-vram-calculator':
				return self::render_llm_vram( $lang );
			case 'nas-raid-calculator':
				return self::render_nas_raid( $lang );
			case 'csv-utf8-fixer':
				return self::render_csv_fixer( $lang );
			case 'privacy-image-qr':
				return self::render_privacy_qr( $lang );
			case 'server-config-builder':
				return self::render_server_config( $lang );
			case 'monitor-ppi-scaling':
				return self::render_monitor_ppi( $lang );
			case 'ai-cost-calculator':
				return self::render_ai_cost( $lang );
			case 'excel-formula-helper':
				return self::render_excel_formula( $lang );
			case 'subnet-cidr-calculator':
				return self::render_subnet_cidr( $lang );
			case 'dns-propagation-checker':
				return self::render_dns_checker( $lang );
			case 'pdf-toolkit':
				return self::render_pdf_toolkit( $lang );
			case 'pdf-watermark-sign':
				return self::render_pdf_watermark_sign( $lang );
		}

		return '';
	}

	/**
	 * Helper to look up a localized label dictionary by language with EN fallback.
	 *
	 * @param array  $dict Key => array(lang => text) or lang => array(key => text).
	 * @param string $lang Language slug.
	 * @return array
	 */
	private static function pick_lang( $dict, $lang ) {
		return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['en'];
	}

	/**
	 * Tool 1: Monitor Dead Pixel, Live Refresh Rate (Hz) & Keyboard Chatter Tester.
	 */
	private static function render_screen_hardware( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					't_pixel'   => '1. เช็กจุด Dead Pixel & แสงรั่ว',
					't_hz'      => '2. วัดค่า Refresh Rate (Hz) จริง',
					't_kb'      => '3. ทดสอบคีย์บอร์ด & ปุ่มเบิ้ล',
					'start_fs'  => 'เปิดโหมดเต็มจอ (Fullscreen Test)',
					'px_desc'   => 'เลือกสีด้านล่างหรือกดเปิดเต็มจอ แล้วคลิกเมาส์ / กด Spacebar เพื่อสลับสีตรวจหาจุดมืด จุดสว่างค้าง และแสงรั่วตามขอบจอ',
					'c_black'   => 'ดำสนิท (เช็กแสงรั่ว/จุดสว่าง)',
					'c_white'   => 'ขาวสว่าง (เช็กจุดมืด/ฝุ่น)',
					'c_red'     => 'แดง (Sub-pixel R)',
					'c_green'   => 'เขียว (Sub-pixel G)',
					'c_blue'    => 'น้ำเงิน (Sub-pixel B)',
					'c_gray'    => 'เทา 50% (เช็กจอเบิร์น/Uniformity)',
					'c_grad'    => 'ไล่เฉดสี (เช็ก Color Banding)',
					'hz_live'   => 'อัตรารีเฟรชเรตที่วัดได้จริง',
					'hz_tier'   => 'ระดับหน้าจอที่ตรวจพบ',
					'hz_jitter' => 'ความนิ่งของเฟรม (Jitter)',
					'hz_note'   => 'หมายเหตุ: หากจอ 144Hz แต่วัดได้แค่ 60Hz ให้เช็กตั้งค่า Display Settings > Advanced Display หรือปิดโหมดประหยัดพลังงานของเบราว์เซอร์',
					'kb_pressed'=> 'ปุ่มที่กดล่าสุด',
					'kb_tested' => 'ปุ่มที่ทดสอบผ่านแล้ว',
					'kb_nkro'   => 'กดพร้อมกันสูงสุด (NKRO)',
					'kb_chatter'=> 'สถานะปุ่มเบิ้ล (Chatter < 35ms)',
					'kb_reset'  => 'รีเซ็ตผลคีย์บอร์ด',
				),
				'en' => array(
					't_pixel'   => '1. Dead Pixel & Backlight Test',
					't_hz'      => '2. Live Refresh Rate (Hz) Meter',
					't_kb'      => '3. Keyboard & Chatter Tester',
					'start_fs'  => 'Start Fullscreen Pixel Test',
					'px_desc'   => 'Click any color swatch or launch Fullscreen mode. Click or press Spacebar/Arrow keys to cycle solid patterns and inspect for dead/stuck sub-pixels or backlight bleed.',
					'c_black'   => 'Pure Black (Bleed / Stuck Pixels)',
					'c_white'   => 'Pure White (Dead Pixels / Tint)',
					'c_red'     => 'Pure Red (R Sub-pixel)',
					'c_green'   => 'Pure Green (G Sub-pixel)',
					'c_blue'    => 'Pure Blue (B Sub-pixel)',
					'c_gray'    => '50% Gray (OLED Burn-in / DSE)',
					'c_grad'    => 'Gradient Ramp (Color Banding)',
					'hz_live'   => 'Measured Refresh Rate',
					'hz_tier'   => 'Detected Display Tier',
					'hz_jitter' => 'Frame Pacing Jitter',
					'hz_note'   => 'Tip: If a 120Hz/144Hz monitor reads 60Hz, check OS Advanced Display settings or disable browser Battery Saver / Low Power Mode.',
					'kb_pressed'=> 'Last Key Pressed',
					'kb_tested' => 'Keys Verified',
					'kb_nkro'   => 'Max Simultaneous (NKRO)',
					'kb_chatter'=> 'Switch Chatter (< 35ms Bounce)',
					'kb_reset'  => 'Reset Keyboard Board',
				),
				'vi' => array(
					't_pixel'   => '1. Kiểm tra điểm chết & hở sáng',
					't_hz'      => '2. Đo tần số quét (Hz) thực tế',
					't_kb'      => '3. Kiểm tra bàn phím & double-click',
					'start_fs'  => 'Bật kiểm tra toàn màn hình',
					'px_desc'   => 'Chọn màu bên dưới hoặc bật toàn màn hình. Nhấp chuột / phím Space để đổi màu kiểm tra điểm chết, điểm đơ sáng và hở sáng viền.',
					'c_black'   => 'Đen thuần (Hở sáng / Điểm sáng)',
					'c_white'   => 'Trắng thuần (Điểm chết / Bụi)',
					'c_red'     => 'Đỏ (Điểm ảnh phụ R)',
					'c_green'   => 'Xanh lá (Điểm ảnh phụ G)',
					'c_blue'    => 'Xanh dương (Điểm ảnh phụ B)',
					'c_gray'    => 'Xám 50% (Lưu ảnh OLED / Độ đều màu)',
					'c_grad'    => 'Dải chuyển màu (Kiểm tra Banding)',
					'hz_live'   => 'Tần số quét đo được',
					'hz_tier'   => 'Chuẩn màn hình nhận diện',
					'hz_jitter' => 'Độ trễ khung hình (Jitter)',
					'hz_note'   => 'Lưu ý: Nếu màn 144Hz chỉ hiện 60Hz, hãy kiểm tra cài đặt Advanced Display trong Windows/macOS hoặc tắt chế độ tiết kiệm pin.',
					'kb_pressed'=> 'Phím vừa nhấn',
					'kb_tested' => 'Số phím đã kiểm tra',
					'kb_nkro'   => 'Nhấn cùng lúc tối đa (NKRO)',
					'kb_chatter'=> 'Trạng thái lặp phím (< 35ms)',
					'kb_reset'  => 'Đặt lại bàn phím',
				),
				'de' => array(
					't_pixel'   => '1. Pixelfehler- & Backlight-Test',
					't_hz'      => '2. Echtzeit-Bildwiederholrate (Hz)',
					't_kb'      => '3. Tastatur- & Prell-Tester',
					'start_fs'  => 'Vollbild-Pixeltest starten',
					'px_desc'   => 'Wählen Sie eine Testfarbe oder starten Sie den Vollbildmodus. Mit Klick oder Leertaste wechseln Sie die Farben zur Prüfung auf Pixelfehler und Backlight-Bleeding.',
					'c_black'   => 'Tiefschwarz (Backlight-Bleed)',
					'c_white'   => 'Reinweiß (Tote Pixel / Schmutz)',
					'c_red'     => 'Rot (R-Subpixel)',
					'c_green'   => 'Grün (G-Subpixel)',
					'c_blue'    => 'Blau (B-Subpixel)',
					'c_gray'    => '50 % Grau (OLED Burn-in / Homogenität)',
					'c_grad'    => 'Grauverlauf (Color-Banding)',
					'hz_live'   => 'Gemessene Bildwiederholrate',
					'hz_tier'   => 'Erkannte Hz-Stufe',
					'hz_jitter' => 'Frame-Jitter',
					'hz_note'   => 'Hinweis: Zeigt ein 144-Hz-Monitor nur 60 Hz an, prüfen Sie die erweiterten Anzeigeeinstellungen oder deaktivieren Sie den Energiesparmodus.',
					'kb_pressed'=> 'Zuletzt gedrückte Taste',
					'kb_tested' => 'Geprüfte Tasten',
					'kb_nkro'   => 'Gleichzeitig gedrückt (NKRO)',
					'kb_chatter'=> 'Tastenprellen (Chatter < 35 ms)',
					'kb_reset'  => 'Tastatur zurücksetzen',
				),
				'fr' => array(
					't_pixel'   => '1. Test pixels morts & fuites',
					't_hz'      => '2. Fréquence réelle (Hz) en direct',
					't_kb'      => '3. Testeur clavier & rebonds',
					'start_fs'  => 'Lancer le test plein écran',
					'px_desc'   => 'Cliquez sur une couleur ou lancez le mode plein écran. Cliquez ou appuyez sur Espace pour faire défiler les mires et repérer les pixels morts ou fuites de lumière.',
					'c_black'   => 'Noir pur (Fuites / Pixels figés)',
					'c_white'   => 'Blanc pur (Pixels morts / Taches)',
					'c_red'     => 'Rouge (Sous-pixel R)',
					'c_green'   => 'Vert (Sous-pixel V)',
					'c_blue'    => 'Bleu (Sous-pixel B)',
					'c_gray'    => 'Gris 50 % (Marquage OLED / Uniformité)',
					'c_grad'    => 'Dégradé (Postérisation / Banding)',
					'hz_live'   => 'Fréquence mesurée en direct',
					'hz_tier'   => 'Palier d’écran détecté',
					'hz_jitter' => 'Variation inter-trames (Jitter)',
					'hz_note'   => 'Astuce : Si un écran 144 Hz plafonne à 60 Hz, vérifiez les paramètres d’affichage avancés de l’OS ou désactivez l’économiseur d’énergie.',
					'kb_pressed'=> 'Dernière touche pressée',
					'kb_tested' => 'Touches validées',
					'kb_nkro'   => 'Touches simultanées max (NKRO)',
					'kb_chatter'=> 'Rebond mécanique (< 35 ms)',
					'kb_reset'  => 'Réinitialiser le clavier',
				),
				'zh' => array(
					't_pixel'   => '1. 螢幕亮暗點與漏光檢測',
					't_hz'      => '2. 真實螢幕更新率 (Hz) 量測',
					't_kb'      => '3. 鍵盤按鍵與連點檢測',
					'start_fs'  => '開啟全螢幕亮暗點測試',
					'px_desc'   => '點擊下方色塊或進入全螢幕模式，按滑鼠左鍵或空白鍵即可切換純色背景，輕鬆檢查面板亮點、暗點、烙印與邊緣漏光。',
					'c_black'   => '純黑（檢查邊緣漏光／亮點）',
					'c_white'   => '純白（檢查暗點／入塵／色偏）',
					'c_red'     => '純紅（R 子像素檢測）',
					'c_green'   => '純綠（G 子像素檢測）',
					'c_blue'    => '純藍（B 子像素檢測）',
					'c_gray'    => '50% 中性灰（OLED 烙印／均勻度）',
					'c_grad'    => '灰階漸層（色彩斷層 Banding）',
					'hz_live'   => '即時實測更新率',
					'hz_tier'   => '偵測面板檔位',
					'hz_jitter' => '幀率波動 (Jitter)',
					'hz_note'   => '提示：若 144Hz 螢幕僅測出 60Hz，請至系統「進階顯示設定」確認更新率，或關閉瀏覽器省電模式。',
					'kb_pressed'=> '最後觸發按鍵',
					'kb_tested' => '已通過按鍵數',
					'kb_nkro'   => '最大同時觸發 (NKRO)',
					'kb_chatter'=> '按鍵連點狀態 (< 35ms)',
					'kb_reset'  => '重設鍵盤測試紀錄',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-screen-hw" data-gwt-tabs>
			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="pixel" role="tab" aria-selected="true"><?php echo esc_html( $l['t_pixel'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="hz" role="tab" aria-selected="false"><?php echo esc_html( $l['t_hz'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="kb" role="tab" aria-selected="false"><?php echo esc_html( $l['t_kb'] ); ?></button>
			</div>

			<div data-gwt-tab-pane="pixel">
				<p style="margin:0 0 1rem 0;color:var(--gwt-text-2);font-size:0.95rem;"><?php echo esc_html( $l['px_desc'] ); ?></p>
				<button type="button" class="gwt-btn gwt-btn-primary" id="gwt-px-start-btn"><?php echo esc_html( $l['start_fs'] ); ?></button>
				<div class="gwt-color-swatches">
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="0"><span class="gwt-swatch-dot" style="background:#000000"></span><span><?php echo esc_html( $l['c_black'] ); ?></span></button>
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="1"><span class="gwt-swatch-dot" style="background:#ffffff"></span><span><?php echo esc_html( $l['c_white'] ); ?></span></button>
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="2"><span class="gwt-swatch-dot" style="background:#ff0000"></span><span><?php echo esc_html( $l['c_red'] ); ?></span></button>
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="3"><span class="gwt-swatch-dot" style="background:#00ff00"></span><span><?php echo esc_html( $l['c_green'] ); ?></span></button>
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="4"><span class="gwt-swatch-dot" style="background:#0000ff"></span><span><?php echo esc_html( $l['c_blue'] ); ?></span></button>
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="5"><span class="gwt-swatch-dot" style="background:#808080"></span><span><?php echo esc_html( $l['c_gray'] ); ?></span></button>
					<button type="button" class="gwt-swatch-btn" data-gwt-swatch="6"><span class="gwt-swatch-dot" style="background:linear-gradient(90deg,#000,#fff)"></span><span><?php echo esc_html( $l['c_grad'] ); ?></span></button>
				</div>
				<div id="gwt-fs-stage" class="gwt-fs-stage" hidden>
					<div id="gwt-fs-hud" class="gwt-fs-hud"></div>
				</div>
			</div>

			<div data-gwt-tab-pane="hz" hidden>
				<div class="gwt-stat-grid">
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['hz_live'] ); ?></div>
						<div class="gwt-stat-v" id="gwt-hz-val">-- Hz</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['hz_tier'] ); ?></div>
						<div class="gwt-stat-v" id="gwt-hz-tier">--</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['hz_jitter'] ); ?></div>
						<div class="gwt-stat-v" id="gwt-hz-jitter">-- ms</div>
					</div>
				</div>
				<div class="gwt-panel" style="padding:0.9rem;">
					<canvas id="gwt-hz-canvas" width="900" height="160" style="width:100%;height:150px;display:block;border-radius:0.5rem;"></canvas>
				</div>
				<p style="margin:0.85rem 0 0 0;font-size:0.85rem;color:var(--gwt-muted);"><?php echo esc_html( $l['hz_note'] ); ?></p>
			</div>

			<div data-gwt-tab-pane="kb" hidden>
				<div class="gwt-stat-grid">
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['kb_pressed'] ); ?></div>
						<div class="gwt-stat-v" id="gwt-kb-last">--</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['kb_tested'] ); ?></div>
						<div class="gwt-stat-v" id="gwt-kb-count">0</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['kb_nkro'] ); ?></div>
						<div class="gwt-stat-v" id="gwt-kb-nkro">0 KRO</div>
					</div>
				</div>
				<div id="gwt-kb-chatter-box" class="gwt-verdict gwt-verdict-ok">
					<strong><?php echo esc_html( $l['kb_chatter'] ); ?>:</strong> <span id="gwt-kb-chatter-msg">--</span>
				</div>
				<div style="margin-bottom:0.85rem;display:flex;justify-content:flex-end;">
					<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" id="gwt-kb-reset"><?php echo esc_html( $l['kb_reset'] ); ?></button>
				</div>
				<div class="gwt-kb-board" id="gwt-kb-board" aria-label="Interactive Keyboard Matrix"></div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 2: Local AI & LLM GPU VRAM / Unified Memory Calculator.
	 */
	private static function render_llm_vram( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					'model'    => '1. เลือกโมเดล LLM (หรือกำหนดจำนวนพันล้านพารามิเตอร์เอง)',
					'params'   => 'ขนาดพารามิเตอร์รวม (Billion Params)',
					'quant'    => '2. ระดับการบีบอัดโมเดล (Quantization)',
					'ctx'      => '3. ความยาว Context Window (Tokens)',
					'hw'       => '4. การ์ดจอ / เครื่องที่ใช้ทดสอบเทียบ',
					'tot_vram' => 'VRAM / Unified Memory ที่ต้องใช้รวม',
					'w_mem'    => 'น้ำหนักโมเดล (Weights)',
					'kv_mem'   => 'หน่วยความจำบริบท (KV Cache + Overhead)',
					'speed'    => 'ความเร็วสร้างข้อความโดยประมาณ',
					'cli_lbl'  => 'คำสั่งรัน Ollama พร้อมตั้งค่า Context ที่เหมาะสม',
				),
				'en' => array(
					'model'    => '1. Select Open-Weight LLM Preset (or Custom Parameters)',
					'params'   => 'Total Parameters (Billions)',
					'quant'    => '2. Quantization Precision (GGUF / AWQ / FP16)',
					'ctx'      => '3. Context Window Length (Tokens)',
					'hw'       => '4. Target GPU / Apple Silicon Hardware',
					'tot_vram' => 'Total Required VRAM / Unified Memory',
					'w_mem'    => 'Model Weights',
					'kv_mem'   => 'KV Cache + Runtime Overhead',
					'speed'    => 'Estimated Generation Speed',
					'cli_lbl'  => 'Ready-to-Run Ollama Command & Context Config',
				),
				'vi' => array(
					'model'    => '1. Chọn mô hình LLM (hoặc tự nhập số tỷ tham số)',
					'params'   => 'Tổng số tham số (Tỷ - Billion)',
					'quant'    => '2. Chuẩn lượng tử hóa (Quantization)',
					'ctx'      => '3. Độ dài ngữ cảnh Context (Tokens)',
					'hw'       => '4. Card đồ họa GPU / Máy Mac mục tiêu',
					'tot_vram' => 'Tổng VRAM / Unified Memory cần thiết',
					'w_mem'    => 'Trọng số mô hình (Weights)',
					'kv_mem'   => 'Bộ nhớ KV Cache + Hệ thống',
					'speed'    => 'Tốc độ sinh từ ước tính',
					'cli_lbl'  => 'Lệnh chạy Ollama tối ưu sẵn sàng sao chép',
				),
				'de' => array(
					'model'    => '1. Sprachmodell (LLM) auswählen (oder Parameter frei eingeben)',
					'params'   => 'Modellgröße (Milliarden Parameter)',
					'quant'    => '2. Quantisierungsstufe (GGUF / FP16)',
					'ctx'      => '3. Kontextfenster-Größe (Tokens)',
					'hw'       => '4. Ziel-Grafikkarte (GPU) / Apple Silicon Mac',
					'tot_vram' => 'Benötigter Gesamtspeicher (VRAM / Unified Memory)',
					'w_mem'    => 'Modellgewichte (Weights)',
					'kv_mem'   => 'KV-Cache + Laufzeit-Overhead',
					'speed'    => 'Geschätzte Geschwindigkeit',
					'cli_lbl'  => 'Fertiger Ollama-Startbefehl inkl. Kontext-Limit',
				),
				'fr' => array(
					'model'    => '1. Modèle LLM prédéfini (ou nombre de paramètres personnalisé)',
					'params'   => 'Taille totale (Milliards de paramètres)',
					'quant'    => '2. Niveau de quantification (GGUF / FP16)',
					'ctx'      => '3. Fenêtre de contexte (Tokens)',
					'hw'       => '4. Carte graphique (GPU) / Mac Apple Silicon cible',
					'tot_vram' => 'VRAM / Mémoire unifiée totale requise',
					'w_mem'    => 'Poids du modèle',
					'kv_mem'   => 'Cache KV + Surcharge moteur',
					'speed'    => 'Vitesse estimée (génération)',
					'cli_lbl'  => 'Commande Ollama prête à l’emploi',
				),
				'zh' => array(
					'model'    => '1. 選擇開源 LLM 模型（或自訂十億參數規模）',
					'params'   => '模型總參數量 (Billion 十億)',
					'quant'    => '2. 模型量化精度 (GGUF / FP16)',
					'ctx'      => '3. 上下文記憶長度 Context (Tokens)',
					'hw'       => '4. 目標顯示卡 (GPU) 或 Apple Silicon 機種',
					'tot_vram' => '預估總需 VRAM / 統一記憶體',
					'w_mem'    => '模型權重佔用 (Weights)',
					'kv_mem'   => 'KV 快取與執行環境開銷',
					'speed'    => '預估推論生成速度',
					'cli_lbl'  => '可直接複製執行的 Ollama 指令與參數設定',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-llm-vram">
			<div class="gwt-grid-2">
				<div class="gwt-panel">
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-llm-preset"><?php echo esc_html( $l['model'] ); ?></label>
						<select id="gwt-llm-preset" class="gwt-select">
							<option value="8|8|llama3.1:8b">Llama 3.1 / 3.2 — 8B</option>
							<option value="14.8|14.8|qwen2.5:14b" selected>Qwen 2.5 / Qwen 3 — 14B</option>
							<option value="7.6|7.6|qwen2.5:7b">Qwen 2.5 / DeepSeek-R1 Distill — 7B</option>
							<option value="12|12|gemma3:12b">Google Gemma 3 — 12B</option>
							<option value="27|27|gemma3:27b">Google Gemma 3 — 27B</option>
							<option value="32.5|32.5|deepseek-r1:32b">DeepSeek-R1 Distill / Qwen — 32B</option>
							<option value="70.6|70.6|llama3.3:70b">Llama 3.3 / DeepSeek-R1 Distill — 70B</option>
							<option value="30.5|3.3|qwen3:30b-a3b">Qwen 3 MoE — 30B-A3B (30B Total / 3B Active)</option>
							<option value="109|17|llama4:scout">Llama 4 Scout MoE — 109B (17B Active)</option>
							<option value="custom|custom|custom-model">Custom Parameters (กำหนดเอง)</option>
						</select>
					</div>

					<div class="gwt-field">
						<label class="gwt-label" for="gwt-llm-params">
							<span><?php echo esc_html( $l['params'] ); ?></span>
							<strong id="gwt-llm-params-lbl">14.8 B</strong>
						</label>
						<input type="number" id="gwt-llm-params" class="gwt-input" min="0.5" max="700" step="0.5" value="14.8" />
					</div>

					<div class="gwt-field">
						<label class="gwt-label" for="gwt-llm-quant"><?php echo esc_html( $l['quant'] ); ?></label>
						<select id="gwt-llm-quant" class="gwt-select">
							<option value="16">FP16 / BF16 (16-bit Full Precision)</option>
							<option value="8.5">Q8_0 (8-bit Near-Lossless)</option>
							<option value="6.6">Q6_K (6-bit Very High Quality)</option>
							<option value="5.7">Q5_K_M (5-bit Balanced High)</option>
							<option value="4.85" selected>Q4_K_M (4-bit Recommended Default)</option>
							<option value="3.9">Q3_K_M (3-bit Tight VRAM)</option>
							<option value="2.7">IQ2_XS (2-bit Extreme Compression)</option>
						</select>
					</div>

					<div class="gwt-field">
						<label class="gwt-label" for="gwt-llm-ctx">
							<span><?php echo esc_html( $l['ctx'] ); ?></span>
							<strong id="gwt-llm-ctx-lbl">8,192</strong>
						</label>
						<input type="range" id="gwt-llm-ctx" class="gwt-range" min="0" max="6" step="1" value="2" />
					</div>

					<div class="gwt-field">
						<label class="gwt-label" for="gwt-llm-hw"><?php echo esc_html( $l['hw'] ); ?></label>
						<select id="gwt-llm-hw" class="gwt-select">
							<option value="8|272|gpu">NVIDIA RTX 4060 / 3070 (8 GB VRAM · 272 GB/s)</option>
							<option value="12|504|gpu">NVIDIA RTX 4070 / 5070 (12 GB VRAM · 504 GB/s)</option>
							<option value="16|672|gpu" selected>NVIDIA RTX 4070 Ti Super / 5070 Ti (16 GB VRAM · 672 GB/s)</option>
							<option value="24|1008|gpu">NVIDIA RTX 3090 / 4090 (24 GB VRAM · 1,008 GB/s)</option>
							<option value="32|1792|gpu">NVIDIA RTX 5090 (32 GB VRAM · 1,792 GB/s)</option>
							<option value="16|120|mac">Apple Mac M4 (16 GB Unified · ~12 GB GPU Alloc · 120 GB/s)</option>
							<option value="24|273|mac">Apple Mac M4 Pro (24 GB Unified · ~18 GB GPU Alloc · 273 GB/s)</option>
							<option value="48|273|mac">Apple Mac M4 Pro (48 GB Unified · ~36 GB GPU Alloc · 273 GB/s)</option>
							<option value="64|546|mac">Apple Mac M4 Max (64 GB Unified · ~48 GB GPU Alloc · 546 GB/s)</option>
							<option value="128|546|mac">Apple Mac M4 Max (128 GB Unified · ~96 GB GPU Alloc · 546 GB/s)</option>
						</select>
					</div>
				</div>

				<div>
					<div id="gwt-llm-verdict" class="gwt-verdict gwt-verdict-ok">--</div>

					<div class="gwt-stat-grid">
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['tot_vram'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-llm-total">-- GB</div>
							<div class="gwt-stat-sub" id="gwt-llm-avail">--</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['speed'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-llm-speed">-- tok/s</div>
							<div class="gwt-stat-sub" id="gwt-llm-bw">--</div>
						</div>
					</div>

					<div class="gwt-panel" style="margin-bottom:1.1rem;">
						<div style="display:flex;justify-content:space-between;font-size:0.84rem;margin-bottom:0.3rem;">
							<span><strong style="color:#3b82f6;">●</strong> <?php echo esc_html( $l['w_mem'] ); ?>: <strong id="gwt-llm-w-val">-- GB</strong></span>
							<span><strong style="color:#f59e0b;">●</strong> <?php echo esc_html( $l['kv_mem'] ); ?>: <strong id="gwt-llm-kv-val">-- GB</strong></span>
						</div>
						<div class="gwt-stackbar">
							<div id="gwt-llm-bar-w" class="gwt-stack-seg" style="background:#3b82f6;width:60%;"></div>
							<div id="gwt-llm-bar-kv" class="gwt-stack-seg" style="background:#f59e0b;width:15%;"></div>
						</div>
					</div>

					<div class="gwt-field">
						<div class="gwt-label"><?php echo esc_html( $l['cli_lbl'] ); ?></div>
						<div class="gwt-code-wrap">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-llm-cli">Copy</button>
							<pre id="gwt-llm-cli"></pre>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 3: NAS RAID / Synology SHR Capacity & 3-Year Power TCO Calculator.
	 */
	private static function render_nas_raid( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					'add_hdd'  => '1. คลิกเพิ่มขนาดฮาร์ดดิสก์เข้าช่อง Bay (สูงสุด 8 ลูก — คละขนาดได้)',
					'clear'    => 'ล้างทั้งหมด',
					'mode'     => '2. เลือกรูปแบบ RAID / Synology SHR',
					'rate_lbl' => 'ค่าไฟต่อหน่วย (kWh)',
					'curr'     => '฿',
					'def_rate' => '4.2',
					'usable'   => 'พื้นที่ใช้งานได้จริง (Usable)',
					'prot'     => 'พื้นที่สำรองกันลูกเสีย (Parity)',
					'unused'   => 'พื้นที่เสียเปล่า (คละขนาด)',
					'fault'    => 'ทนฮาร์ดดิสก์เสียพร้อมกันได้',
					'pwr_yr'   => 'ค่าไฟเปิด 24 ชม. (ต่อปี / 3 ปี)',
					'tbl_mode' => 'โหมด RAID',
					'tbl_use'  => 'พื้นที่ใช้จริง (TB / TiB)',
					'tbl_par'  => 'สำรองป้องกัน',
					'tbl_ft'   => 'ทนลูกเสีย',
					'drives_u' => 'ลูก',
				),
				'en' => array(
					'add_hdd'  => '1. Click Drive Sizes to Populate NAS Bays (Up to 8 Drives — Mixed Sizes OK)',
					'clear'    => 'Reset Bays',
					'mode'     => '2. Primary RAID / Synology SHR Mode',
					'rate_lbl' => 'Electricity Rate (per kWh)',
					'curr'     => '$',
					'def_rate' => '0.16',
					'usable'   => 'Usable Storage Capacity',
					'prot'     => 'Protection / Parity',
					'unused'   => 'Unusable (Mixed Size Gap)',
					'fault'    => 'Drive Fault Tolerance',
					'pwr_yr'   => '24/7 Power Cost (1 Yr / 3 Yrs)',
					'tbl_mode' => 'RAID Type',
					'tbl_use'  => 'Usable (TB / Real TiB)',
					'tbl_par'  => 'Parity Space',
					'tbl_ft'   => 'Fault Tolerance',
					'drives_u' => 'drive(s)',
				),
				'vi' => array(
					'add_hdd'  => '1. Nhấp chọn dung lượng ổ cứng để lắp vào khay NAS (Tối đa 8 ổ — Trộn cỡ được)',
					'clear'    => 'Đặt lại',
					'mode'     => '2. Chế độ RAID / Synology SHR',
					'rate_lbl' => 'Giá điện (mỗi kWh)',
					'curr'     => '₫',
					'def_rate' => '3000',
					'usable'   => 'Dung lượng sử dụng thực tế',
					'prot'     => 'Dung lượng dự phòng (Parity)',
					'unused'   => 'Dung lượng bỏ trống (khác cỡ)',
					'fault'    => 'Số ổ chịu lỗi đồng thời',
					'pwr_yr'   => 'Tiền điện 24/7 (1 năm / 3 năm)',
					'tbl_mode' => 'Chuẩn RAID',
					'tbl_use'  => 'Khả dụng (TB / TiB thực)',
					'tbl_par'  => 'Dự phòng',
					'tbl_ft'   => 'Chịu lỗi',
					'drives_u' => 'ổ',
				),
				'de' => array(
					'add_hdd'  => '1. Festplattengrößen anklicken & Bays bestücken (Bis zu 8 HDDs – Mischgrößen möglich)',
					'clear'    => 'Zurücksetzen',
					'mode'     => '2. RAID- / Synology-SHR-Modus',
					'rate_lbl' => 'Strompreis (pro kWh)',
					'curr'     => '€',
					'def_rate' => '0.35',
					'usable'   => 'Nutzbare Speicherkapazität',
					'prot'     => 'Ausfallschutz (Parität)',
					'unused'   => 'Ungenutzt (Größendifferenz)',
					'fault'    => 'Ausfallsicherheit',
					'pwr_yr'   => '24/7-Stromkosten (1 J. / 3 J.)',
					'tbl_mode' => 'RAID-Typ',
					'tbl_use'  => 'Nutzbar (TB / Echte TiB)',
					'tbl_par'  => 'Schutz/Parität',
					'tbl_ft'   => 'Ausfallschutz',
					'drives_u' => 'HDD(s)',
				),
				'fr' => array(
					'add_hdd'  => '1. Cliquez pour ajouter des disques aux baies NAS (Jusqu’à 8 disques — Tailles mixtes)',
					'clear'    => 'Réinitialiser',
					'mode'     => '2. Mode RAID / Synology SHR',
					'rate_lbl' => 'Tarif électricité (par kWh)',
					'curr'     => '€',
					'def_rate' => '0.25',
					'usable'   => 'Capacité utile disponible',
					'prot'     => 'Protection / Parité',
					'unused'   => 'Espace non alloué (écart taille)',
					'fault'    => 'Tolérance de panne',
					'pwr_yr'   => 'Coût électrique 24h/24 (1 an / 3 ans)',
					'tbl_mode' => 'Type RAID',
					'tbl_use'  => 'Utile (To / Tio réels)',
					'tbl_par'  => 'Protection',
					'tbl_ft'   => 'Tolérance',
					'drives_u' => 'disque(s)',
				),
				'zh' => array(
					'add_hdd'  => '1. 點擊硬碟容量加入 NAS 磁碟槽（最多 8 顆，支援不同容量混插）',
					'clear'    => '重設硬碟槽',
					'mode'     => '2. 選擇 RAID 或 Synology SHR 模式',
					'rate_lbl' => '每度電費單價 (kWh)',
					'curr'     => 'NT$',
					'def_rate' => '3.5',
					'usable'   => '實際可用儲存空間',
					'prot'     => '容錯保護空間 (Parity)',
					'unused'   => '未分配閒置空間（混插落差）',
					'fault'    => '允許同時損壞硬碟數',
					'pwr_yr'   => '24 小時全年電費（1 年 / 3 年）',
					'tbl_mode' => '陣列模式',
					'tbl_use'  => '可用空間 (TB / 系統顯示 TiB)',
					'tbl_par'  => '容錯保護',
					'tbl_ft'   => '允許損壞',
					'drives_u' => '顆',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-nas-raid"
			data-curr="<?php echo esc_attr( $l['curr'] ); ?>"
			data-unit-drv="<?php echo esc_attr( $l['drives_u'] ); ?>">
			<div class="gwt-panel" style="margin-bottom:1.25rem;">
				<div class="gwt-label">
					<span><?php echo esc_html( $l['add_hdd'] ); ?></span>
					<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" id="gwt-nas-reset"><?php echo esc_html( $l['clear'] ); ?></button>
				</div>
				<div class="gwt-chip-row">
					<?php foreach ( array( 2, 4, 6, 8, 12, 16, 20, 24 ) as $tb ) : ?>
						<button type="button" class="gwt-chip" data-gwt-add-hdd="<?php echo esc_attr( (string) $tb ); ?>">+ <?php echo esc_html( (string) $tb ); ?> TB</button>
					<?php endforeach; ?>
				</div>
				<div class="gwt-bay-slots" id="gwt-nas-bays"></div>
			</div>

			<div class="gwt-grid-2">
				<div class="gwt-panel">
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-nas-mode"><?php echo esc_html( $l['mode'] ); ?></label>
						<select id="gwt-nas-mode" class="gwt-select">
							<option value="shr" selected>Synology SHR (1-Drive Fault Tolerance · Best for Mixed Drives)</option>
							<option value="shr2">Synology SHR-2 (2-Drive Fault Tolerance)</option>
							<option value="raid1">RAID 1 (Mirroring)</option>
							<option value="raid5">RAID 5 (Striping with Single Parity)</option>
							<option value="raid6">RAID 6 (Striping with Dual Parity)</option>
							<option value="raid10">RAID 10 (Mirrored Stripes · Even Drives >= 4)</option>
							<option value="raid0">RAID 0 (No Protection · Max Speed/Size)</option>
						</select>
					</div>
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-nas-rate">
							<span><?php echo esc_html( $l['rate_lbl'] ); ?> (<?php echo esc_html( $l['curr'] ); ?>)</span>
						</label>
						<input type="number" id="gwt-nas-rate" class="gwt-input" min="0" step="0.01" value="<?php echo esc_attr( $l['def_rate'] ); ?>" />
					</div>
				</div>

				<div>
					<div class="gwt-stat-grid">
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['usable'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-nas-usable">-- TB</div>
							<div class="gwt-stat-sub" id="gwt-nas-tib">-- TiB</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['fault'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-nas-fault">--</div>
							<div class="gwt-stat-sub" id="gwt-nas-watts">-- W</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['pwr_yr'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-nas-cost1">--</div>
							<div class="gwt-stat-sub" id="gwt-nas-cost3">--</div>
						</div>
					</div>

					<div class="gwt-panel">
						<div style="display:flex;flex-wrap:wrap;gap:1rem;font-size:0.82rem;">
							<span><strong style="color:#10b981;">●</strong> <?php echo esc_html( $l['usable'] ); ?>: <strong id="gwt-nas-leg-u">0 TB</strong></span>
							<span><strong style="color:#3b82f6;">●</strong> <?php echo esc_html( $l['prot'] ); ?>: <strong id="gwt-nas-leg-p">0 TB</strong></span>
							<span><strong style="color:#94a3b8;">●</strong> <?php echo esc_html( $l['unused'] ); ?>: <strong id="gwt-nas-leg-w">0 TB</strong></span>
						</div>
						<div class="gwt-stackbar">
							<div id="gwt-nas-bar-u" class="gwt-stack-seg" style="background:#10b981;width:50%;"></div>
							<div id="gwt-nas-bar-p" class="gwt-stack-seg" style="background:#3b82f6;width:50%;"></div>
							<div id="gwt-nas-bar-w" class="gwt-stack-seg" style="background:#94a3b8;width:0%;"></div>
						</div>
					</div>
				</div>
			</div>

			<div class="gwt-table-wrap" style="margin-top:1.25rem;">
				<table class="gwt-table">
					<thead>
						<tr>
							<th><?php echo esc_html( $l['tbl_mode'] ); ?></th>
							<th><?php echo esc_html( $l['tbl_use'] ); ?></th>
							<th><?php echo esc_html( $l['tbl_par'] ); ?></th>
							<th><?php echo esc_html( $l['unused'] ); ?></th>
							<th><?php echo esc_html( $l['tbl_ft'] ); ?></th>
						</tr>
					</thead>
					<tbody id="gwt-nas-compare-body"></tbody>
				</table>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 4: Excel CSV Mojibake & UTF-8 with BOM Fixer.
	 */
	private static function render_csv_fixer( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					'drop'     => 'ลากไฟล์ .CSV / .TSV / .TXT มาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์',
					'drop_sub' => 'ทำงานในเบราว์เซอร์ 100% — ไฟล์บัญชีและรายชื่อลูกค้าของคุณไม่ถูกส่งขึ้นเซิร์ฟเวอร์',
					'sample'   => 'ลองโหลดไฟล์ตัวอย่างภาษาไทยเพี้ยน',
					'enc'      => 'รหัสภาษาต้นฉบับ (Source Encoding)',
					'delim'    => 'ตัวคั่นคอลัมน์ขาออกสำหรับ Excel',
					'dl_btn'   => 'ดาวน์โหลดไฟล์ CSV แก้แล้ว (UTF-8 with BOM เปิดใน Excel ไม่เพี้ยน)',
					'preview'  => 'ตัวอย่างข้อมูล 12 แถวแรกหลังถอดรหัสภาษา',
				),
				'en' => array(
					'drop'     => 'Drag & drop your .CSV / .TSV / .TXT file here, or click to browse',
					'drop_sub' => '100% browser-only decoding — confidential spreadsheets never leave your computer',
					'sample'   => 'Load Multilingual Sample CSV',
					'enc'      => 'Source Character Encoding',
					'delim'    => 'Output Column Delimiter for Excel',
					'dl_btn'   => 'Download Excel-Ready CSV (UTF-8 with BOM)',
					'preview'  => 'Live Decoded Table Preview (First 12 Rows)',
				),
				'vi' => array(
					'drop'     => 'Kéo thả tệp .CSV / .TSV / .TXT vào đây hoặc nhấp để chọn tệp',
					'drop_sub' => 'Giải mã 100% ngay trong trình duyệt — dữ liệu nội bộ tuyệt đối không tải lên máy chủ',
					'sample'   => 'Thử với tệp CSV mẫu tiếng Việt',
					'enc'      => 'Bảng mã gốc (Source Encoding)',
					'delim'    => 'Dấu phân cách cột xuất ra cho Excel',
					'dl_btn'   => 'Tải xuống CSV chuẩn Excel (UTF-8 kèm BOM không lỗi font)',
					'preview'  => 'Xem trước 12 dòng đầu sau khi sửa mã chữ',
				),
				'de' => array(
					'drop'     => '.CSV- / .TSV- / .TXT-Datei hierher ziehen oder zum Auswählen klicken',
					'drop_sub' => '100 % lokale Verarbeitung im Browser – vertrauliche Tabellen verlassen Ihr Gerät nie',
					'sample'   => 'Beispiel-CSV mit Umlauten laden',
					'enc'      => 'Quell-Zeichenkodierung',
					'delim'    => 'Ausgabe-Trennzeichen (Semikolon empfohlen für deutsches Excel)',
					'dl_btn'   => 'Reparierte Excel-CSV herunterladen (UTF-8 mit BOM)',
					'preview'  => 'Live-Tabellenvorschau (Erste 12 Zeilen)',
				),
				'fr' => array(
					'drop'     => 'Glissez-déposez votre fichier .CSV / .TSV / .TXT ici ou cliquez pour parcourir',
					'drop_sub' => 'Traitement 100 % local dans le navigateur — vos données confidentielles restent sur votre poste',
					'sample'   => 'Charger un exemple CSV avec accents',
					'enc'      => 'Encodage d’origine du fichier',
					'delim'    => 'Séparateur de sortie (Point-virgule recommandé pour Excel FR)',
					'dl_btn'   => 'Télécharger le CSV corrigé pour Excel (UTF-8 avec BOM)',
					'preview'  => 'Aperçu en direct des 12 premières lignes',
				),
				'zh' => array(
					'drop'     => '將 .CSV / .TSV / .TXT 報表拖曳至此，或點擊選擇檔案',
					'drop_sub' => '100% 瀏覽器本機解碼 — 財務報表與客戶資料絕不上傳至任何伺服器',
					'sample'   => '載入繁體中文測試範例',
					'enc'      => '原始檔案編碼（若仍亂碼可切換 Big5 / UTF-8）',
					'delim'    => '匯出欄位分隔符號',
					'dl_btn'   => '下載修復後 Excel 專用 CSV（含 UTF-8 BOM 不亂碼）',
					'preview'  => '即時解碼預覽（前 12 筆資料）',
				),
			),
			$lang
		);

		$semi_default = in_array( $lang, array( 'de', 'fr' ), true );

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-csv-fixer">
			<div class="gwt-dropzone" id="gwt-csv-drop">
				<input type="file" id="gwt-csv-file" accept=".csv,.tsv,.txt,text/csv,text/plain" hidden />
				<div style="font-size:1.05rem;font-weight:700;color:var(--gwt-text);margin-bottom:0.35rem;"><?php echo esc_html( $l['drop'] ); ?></div>
				<div style="font-size:0.85rem;color:var(--gwt-muted);margin-bottom:0.9rem;"><?php echo esc_html( $l['drop_sub'] ); ?></div>
				<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" id="gwt-csv-sample"><?php echo esc_html( $l['sample'] ); ?></button>
			</div>

			<div class="gwt-grid-2" style="margin-top:1.25rem;">
				<div class="gwt-field">
					<label class="gwt-label" for="gwt-csv-enc"><?php echo esc_html( $l['enc'] ); ?></label>
					<select id="gwt-csv-enc" class="gwt-select">
						<option value="auto" selected>Auto-Detect (UTF-8 → Local Legacy Fallback)</option>
						<option value="utf-8">UTF-8 (Missing BOM)</option>
						<option value="windows-874">Thai — Windows-874 / TIS-620</option>
						<option value="big5">Traditional Chinese — Big5 (繁體中文)</option>
						<option value="gb18030">Simplified Chinese — GB18030 / GBK</option>
						<option value="windows-1258">Vietnamese — Windows-1258</option>
						<option value="windows-1252">Western European (DE/FR) — Windows-1252 / ISO-8859-1</option>
						<option value="shift_jis">Japanese — Shift_JIS</option>
					</select>
				</div>
				<div class="gwt-field">
					<label class="gwt-label" for="gwt-csv-delim"><?php echo esc_html( $l['delim'] ); ?></label>
					<select id="gwt-csv-delim" class="gwt-select">
						<option value=","<?php echo ! $semi_default ? ' selected' : ''; ?>>Comma ( , ) — Standard Excel TH/EN/ZH/VI</option>
						<option value=";"<?php echo $semi_default ? ' selected' : ''; ?>>Semicolon ( ; ) — European Excel DE/FR</option>
						<option value="tab">Tab ( \t ) — TSV</option>
					</select>
				</div>
			</div>

			<div id="gwt-csv-result" style="margin-top:1.25rem;" hidden>
				<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.85rem;margin-bottom:0.9rem;">
					<div>
						<strong id="gwt-csv-meta" style="font-size:0.92rem;color:var(--gwt-text);"></strong>
					</div>
					<button type="button" class="gwt-btn gwt-btn-primary" id="gwt-csv-download"><?php echo esc_html( $l['dl_btn'] ); ?></button>
				</div>
				<div class="gwt-label"><?php echo esc_html( $l['preview'] ); ?></div>
				<div class="gwt-table-wrap">
					<table class="gwt-table" id="gwt-csv-table"></table>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 5: Privacy Image EXIF/GPS Stripper, WebP Converter & Pure Offline QR Studio.
	 */
	private static function render_privacy_qr( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					't_img'    => '1. ล้างพิกัด GPS/EXIF รูปภาพ & แปลงเป็น WebP',
					't_qr'     => '2. สร้าง QR Code ออฟไลน์ (URL / Wi-Fi / ข้อความ)',
					'drop'     => 'ลากรูปภาพ (JPG / PNG / WebP) มาวาง หรือคลิกเลือกไฟล์',
					'drop_sub' => 'ตรวจสอบพิกัด GPS ที่ซ่อนอยู่และล้างข้อมูล EXIF ออก 100% พร้อมบีบอัดขนาดในเบราว์เซอร์',
					'fmt'      => 'รูปแบบไฟล์ขาออก',
					'qual'     => 'คุณภาพการบีบอัด',
					'dl_img'   => 'ดาวน์โหลดภาพที่ล้าง EXIF แล้ว',
					'qr_mode'  => 'ประเภท QR Code',
					'qr_url'   => 'เว็บไซต์ / ลิงก์ / ข้อความ',
					'qr_wifi'  => 'สแกนต่อ Wi-Fi อัตโนมัติ',
					'qr_text'  => 'ลิงก์ URL หรือข้อความ (รองรับภาษาไทย/จีน)',
					'wf_ssid'  => 'ชื่อเครือข่าย Wi-Fi (SSID)',
					'wf_pass'  => 'รหัสผ่าน Wi-Fi',
					'wf_enc'   => 'ระบบความปลอดภัย',
					'qr_fg'    => 'สีตัว QR',
					'dl_svg'   => 'ดาวน์โหลด SVG (คมชัดทุกระยะพิมพ์)',
					'dl_png'   => 'ดาวน์โหลด PNG (1024×1024 px)',
				),
				'en' => array(
					't_img'    => '1. Photo EXIF/GPS Cleaner & WebP Converter',
					't_qr'     => '2. Offline QR Code Generator (URL / Wi-Fi)',
					'drop'     => 'Drop an image (JPG / PNG / WebP) here or click to select',
					'drop_sub' => 'Inspects hidden camera/GPS metadata and exports a 100% metadata-free image locally',
					'fmt'      => 'Output Image Format',
					'qual'     => 'Compression Quality',
					'dl_img'   => 'Download Clean Image (Zero EXIF/GPS)',
					'qr_mode'  => 'QR Payload Type',
					'qr_url'   => 'URL / Text',
					'qr_wifi'  => 'Wi-Fi Auto-Connect',
					'qr_text'  => 'Destination URL or Text (UTF-8 Supported)',
					'wf_ssid'  => 'Wi-Fi Network Name (SSID)',
					'wf_pass'  => 'Wi-Fi Password',
					'wf_enc'   => 'Encryption',
					'qr_fg'    => 'Foreground Color',
					'dl_svg'   => 'Download Vector SVG',
					'dl_png'   => 'Download High-Res PNG (1024px)',
				),
				'vi' => array(
					't_img'    => '1. Xóa tọa độ GPS/EXIF ảnh & nén sang WebP',
					't_qr'     => '2. Tạo mã QR ngoại tuyến (URL / Wi-Fi)',
					'drop'     => 'Kéo thả ảnh (JPG / PNG / WebP) vào đây hoặc nhấp để chọn',
					'drop_sub' => 'Phát hiện vị trí GPS ẩn trong ảnh và xuất ảnh sạch 100% ngay trên trình duyệt',
					'fmt'      => 'Định dạng ảnh xuất ra',
					'qual'     => 'Chất lượng nén',
					'dl_img'   => 'Tải ảnh sạch đã xóa EXIF/GPS',
					'qr_mode'  => 'Loại mã QR',
					'qr_url'   => 'Liên kết URL / Văn bản',
					'qr_wifi'  => 'Kết nối Wi-Fi tự động',
					'qr_text'  => 'Nhập URL hoặc văn bản (Hỗ trợ tiếng Việt)',
					'wf_ssid'  => 'Tên mạng Wi-Fi (SSID)',
					'wf_pass'  => 'Mật khẩu Wi-Fi',
					'wf_enc'   => 'Chuẩn bảo mật',
					'qr_fg'    => 'Màu mã QR',
					'dl_svg'   => 'Tải file Vector SVG',
					'dl_png'   => 'Tải ảnh PNG sắc nét (1024px)',
				),
				'de' => array(
					't_img'    => '1. Foto-EXIF/GPS-Entferner & WebP-Konverter',
					't_qr'     => '2. Offline-QR-Code-Generator (URL / WLAN)',
					'drop'     => 'Bild (JPG / PNG / WebP) hier ablegen oder anklicken',
					'drop_sub' => 'Prüft auf versteckte GPS-Koordinaten und entfernt alle Metadaten 100 % lokal im Browser',
					'fmt'      => 'Ausgabeformat',
					'qual'     => 'Komprimierungsqualität',
					'dl_img'   => 'Bereinigtes Bild herunterladen (Ohne EXIF/GPS)',
					'qr_mode'  => 'QR-Code-Typ',
					'qr_url'   => 'Webadresse (URL) / Text',
					'qr_wifi'  => 'WLAN-Direktverbindung',
					'qr_text'  => 'Ziel-URL oder Text eingeben',
					'wf_ssid'  => 'WLAN-Name (SSID)',
					'wf_pass'  => 'WLAN-Passwort',
					'wf_enc'   => 'Verschlüsselung',
					'qr_fg'    => 'QR-Farbe',
					'dl_svg'   => 'Als Vektor-SVG speichern',
					'dl_png'   => 'Als PNG speichern (1024×1024 px)',
				),
				'fr' => array(
					't_img'    => '1. Nettoyeur EXIF/GPS photo & convertisseur WebP',
					't_qr'     => '2. Générateur QR Code hors-ligne (URL / Wi-Fi)',
					'drop'     => 'Déposez une image (JPG / PNG / WebP) ici ou cliquez pour choisir',
					'drop_sub' => 'Inspecte les coordonnées GPS cachées et exporte une image propre 100 % localement',
					'fmt'      => 'Format de sortie',
					'qual'     => 'Qualité de compression',
					'dl_img'   => 'Télécharger l’image nettoyée (Sans EXIF/GPS)',
					'qr_mode'  => 'Type de QR Code',
					'qr_url'   => 'Lien URL / Texte',
					'qr_wifi'  => 'Connexion Wi-Fi automatique',
					'qr_text'  => 'URL de destination ou texte',
					'wf_ssid'  => 'Nom du réseau Wi-Fi (SSID)',
					'wf_pass'  => 'Mot de passe Wi-Fi',
					'wf_enc'   => 'Sécurité',
					'qr_fg'    => 'Couleur du QR',
					'dl_svg'   => 'Télécharger en SVG vectoriel',
					'dl_png'   => 'Télécharger en PNG HD (1024px)',
				),
				'zh' => array(
					't_img'    => '1. 照片 EXIF/GPS 定位清除與 WebP 壓縮轉檔',
					't_qr'     => '2. 離線永久有效 QR Code 產生器 (網址 / Wi-Fi)',
					'drop'     => '將照片 (JPG / PNG / WebP) 拖曳至此，或點擊選擇檔案',
					'drop_sub' => '自動掃描隱藏的 GPS 拍攝座標與相機資訊，100% 於瀏覽器本機清除並壓縮',
					'fmt'      => '輸出圖片格式',
					'qual'     => '壓縮品質',
					'dl_img'   => '下載已清除 EXIF/GPS 的乾淨圖片',
					'qr_mode'  => 'QR Code 類型',
					'qr_url'   => '網址連結 / 純文字',
					'qr_wifi'  => 'Wi-Fi 掃碼自動連線',
					'qr_text'  => '輸入網址或文字內容（支援繁體中文）',
					'wf_ssid'  => 'Wi-Fi 名稱 (SSID)',
					'wf_pass'  => 'Wi-Fi 密碼',
					'wf_enc'   => '加密方式',
					'qr_fg'    => '條碼顏色',
					'dl_svg'   => '下載向量 SVG 檔（印刷不失真）',
					'dl_png'   => '下載高解析 PNG 檔 (1024px)',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-privacy-qr" data-gwt-tabs>
			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="img" role="tab" aria-selected="true"><?php echo esc_html( $l['t_img'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="qr" role="tab" aria-selected="false"><?php echo esc_html( $l['t_qr'] ); ?></button>
			</div>

			<div data-gwt-tab-pane="img">
				<div class="gwt-dropzone" id="gwt-img-drop">
					<input type="file" id="gwt-img-file" accept="image/jpeg,image/png,image/webp" hidden />
					<div style="font-size:1.05rem;font-weight:700;color:var(--gwt-text);margin-bottom:0.35rem;"><?php echo esc_html( $l['drop'] ); ?></div>
					<div style="font-size:0.85rem;color:var(--gwt-muted);"><?php echo esc_html( $l['drop_sub'] ); ?></div>
				</div>

				<div class="gwt-grid-2" style="margin-top:1.2rem;">
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-img-fmt"><?php echo esc_html( $l['fmt'] ); ?></label>
						<select id="gwt-img-fmt" class="gwt-select">
							<option value="image/webp" selected>WebP (Modern Web · Smallest Size)</option>
							<option value="image/jpeg">JPEG (.jpg · Universal Compatibility)</option>
							<option value="image/png">PNG (.png · Lossless)</option>
						</select>
					</div>
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-img-qual">
							<span><?php echo esc_html( $l['qual'] ); ?></span>
							<strong id="gwt-img-qual-lbl">84%</strong>
						</label>
						<input type="range" id="gwt-img-qual" class="gwt-range" min="40" max="98" step="2" value="84" />
					</div>
				</div>

				<div id="gwt-img-result" style="margin-top:1.25rem;" hidden>
					<div id="gwt-img-exif-alert" class="gwt-verdict gwt-verdict-ok"></div>
					<div id="gwt-img-exif-details" style="font-size:0.84rem;color:var(--gwt-text-2);margin-bottom:0.9rem;"></div>
					<div class="gwt-panel" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;">
						<div style="display:flex;align-items:center;gap:1rem;">
							<img id="gwt-img-thumb" src="" alt="Preview" style="width:76px;height:76px;object-fit:cover;border-radius:0.55rem;border:1px solid var(--gwt-border);" />
							<div>
								<strong id="gwt-img-name" style="display:block;font-size:0.92rem;"></strong>
								<span id="gwt-img-sizes" style="font-size:0.83rem;color:var(--gwt-muted);"></span>
							</div>
						</div>
						<button type="button" class="gwt-btn gwt-btn-primary" id="gwt-img-dl"><?php echo esc_html( $l['dl_img'] ); ?></button>
					</div>
				</div>
			</div>

			<div data-gwt-tab-pane="qr" hidden>
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-qr-mode"><?php echo esc_html( $l['qr_mode'] ); ?></label>
							<select id="gwt-qr-mode" class="gwt-select">
								<option value="url" selected><?php echo esc_html( $l['qr_url'] ); ?></option>
								<option value="wifi"><?php echo esc_html( $l['qr_wifi'] ); ?></option>
							</select>
						</div>

						<div id="gwt-qr-pane-url" class="gwt-field">
							<label class="gwt-label" for="gwt-qr-text"><?php echo esc_html( $l['qr_text'] ); ?></label>
							<input type="text" id="gwt-qr-text" class="gwt-input" value="https://gawao.com" />
						</div>

						<div id="gwt-qr-pane-wifi" hidden>
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-qr-ssid"><?php echo esc_html( $l['wf_ssid'] ); ?></label>
								<input type="text" id="gwt-qr-ssid" class="gwt-input" placeholder="Home_WiFi_5G" />
							</div>
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-qr-pass"><?php echo esc_html( $l['wf_pass'] ); ?></label>
								<input type="text" id="gwt-qr-pass" class="gwt-input" placeholder="••••••••" />
							</div>
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-qr-enc"><?php echo esc_html( $l['wf_enc'] ); ?></label>
								<select id="gwt-qr-enc" class="gwt-select">
									<option value="WPA" selected>WPA / WPA2 / WPA3</option>
									<option value="WEP">WEP</option>
									<option value="nopass">Open (No Password)</option>
								</select>
							</div>
						</div>

						<div class="gwt-field">
							<label class="gwt-label" for="gwt-qr-color"><?php echo esc_html( $l['qr_fg'] ); ?></label>
							<input type="color" id="gwt-qr-color" value="#0f172a" style="height:2.4rem;width:5rem;border-radius:0.4rem;border:1px solid var(--gwt-border-strong);cursor:pointer;" />
						</div>
					</div>

					<div class="gwt-panel" style="display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;">
						<div id="gwt-qr-preview" style="background:#ffffff;padding:1rem;border-radius:0.85rem;border:1px solid #e2e8f0;width:232px;height:232px;display:flex;align-items:center;justify-content:center;margin-bottom:1.1rem;"></div>
						<div style="display:flex;flex-wrap:wrap;gap:0.65rem;justify-content:center;">
							<button type="button" class="gwt-btn gwt-btn-primary" id="gwt-qr-dl-png"><?php echo esc_html( $l['dl_png'] ); ?></button>
							<button type="button" class="gwt-btn gwt-btn-secondary" id="gwt-qr-dl-svg"><?php echo esc_html( $l['dl_svg'] ); ?></button>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 6: Server Config (Nginx Reverse Proxy + SSL, WSL2/Docker) & 6-Language Crontab Builder.
	 */
	private static function render_server_config( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					't_nginx' => '1. Nginx Reverse Proxy + SSL',
					't_wsl'   => '2. จำกัดแรม WSL2 & Docker Compose',
					't_cron'  => '3. ตัวแปลเวลา Crontab & รอบรันถัดไป',
					'domain'  => 'ชื่อโดเมน (Domain Name)',
					'port'    => 'พอร์ตแอปหลังบ้าน (Upstream Localhost Port)',
					'upload'  => 'จำกัดขนาดอัปโหลดสูงสุด (client_max_body_size)',
					'ws'      => 'รองรับ WebSockets (จำเป็นสำหรับ Open WebUI / Node / Chat)',
					'sec'     => 'เพิ่ม Security Headers (HSTS, X-Frame-Options, nosniff)',
					'ram_tot' => 'RAM ทั้งหมดของเครื่องคุณ (GB)',
					'cpu_tot' => 'จำนวนคอร์ CPU ที่ยอมให้ WSL2 / Container ใช้',
					'cron_in' => 'นิพจน์ Crontab (นาที ชั่วโมง วันที่ เดือน วันในสัปดาห์)',
					'cron_cmd'=> 'คำสั่งหรือสคริปต์ที่ต้องการรัน',
					'flock'   => 'ครอบด้วย flock ป้องกันสคริปต์รันซ้ำซ้อนถ้ารอบเก่ายังไม่จบ',
					'next5'   => 'เวลาที่จะทำงานจริง 5 รอบถัดไป (ตามเวลาเครื่องของคุณ)',
				),
				'en' => array(
					't_nginx' => '1. Nginx Reverse Proxy + SSL',
					't_wsl'   => '2. WSL2 .wslconfig & Docker Hardening',
					't_cron'  => '3. Crontab Translator & Next 5 Runs',
					'domain'  => 'Domain / Subdomain',
					'port'    => 'Upstream Localhost Port',
					'upload'  => 'Max Upload Body Size (MB)',
					'ws'      => 'Enable WebSocket Upgrade (Open WebUI / Next.js / Realtime)',
					'sec'     => 'Inject Hardened Security Headers (HSTS, nosniff, XFO)',
					'ram_tot' => 'Host Total System RAM (GB)',
					'cpu_tot' => 'CPU Cores Limit',
					'cron_in' => '5-Field Crontab Expression (min hour day month weekday)',
					'cron_cmd'=> 'Command or Backup Script Path',
					'flock'   => 'Wrap with flock -n lockfile to prevent overlapping runs',
					'next5'   => 'Next 5 Scheduled Execution Times (Local Time)',
				),
				'vi' => array(
					't_nginx' => '1. Nginx Reverse Proxy + SSL',
					't_wsl'   => '2. Giới hạn RAM WSL2 & Docker Compose',
					't_cron'  => '3. Dịch lịch Crontab & 5 lần chạy tới',
					'domain'  => 'Tên miền (Domain / Subdomain)',
					'port'    => 'Cổng ứng dụng nội bộ (127.0.0.1 Port)',
					'upload'  => 'Giới hạn dung lượng tải lên tối đa (MB)',
					'ws'      => 'Bật hỗ trợ WebSocket (Cần cho Open WebUI / Node.js)',
					'sec'     => 'Thêm Security Headers bảo mật (HSTS, nosniff)',
					'ram_tot' => 'Tổng RAM máy chủ / PC của bạn (GB)',
					'cpu_tot' => 'Giới hạn số nhân CPU cấp phát',
					'cron_in' => 'Biểu thức Crontab 5 trường (phút giờ ngày tháng thứ)',
					'cron_cmd'=> 'Đường dẫn lệnh hoặc script cần chạy',
					'flock'   => 'Bọc thêm flock -n chống chạy chồng chéo khi tác vụ cũ chưa xong',
					'next5'   => '5 thời điểm kích hoạt tiếp theo',
				),
				'de' => array(
					't_nginx' => '1. Nginx Reverse Proxy + SSL',
					't_wsl'   => '2. WSL2 .wslconfig & Docker-Limits',
					't_cron'  => '3. Crontab-Übersetzer & Nächste Läufe',
					'domain'  => 'Domain / Subdomain',
					'port'    => 'Lokaler Upstream-Port (127.0.0.1)',
					'upload'  => 'Maximale Upload-Größe (MB)',
					'ws'      => 'WebSocket-Unterstützung aktivieren (Open WebUI / Realtime)',
					'sec'     => 'Security-Header einfügen (HSTS, nosniff, Frame-Schutz)',
					'ram_tot' => 'Gesamter Systemspeicher / Host-RAM (GB)',
					'cpu_tot' => 'CPU-Kern-Limit',
					'cron_in' => 'Crontab-Ausdruck (Minute Stunde Tag Monat Wochentag)',
					'cron_cmd'=> 'Auszuführender Befehl / Skriptpfad',
					'flock'   => 'Mit flock -n absichern (verhindert parallele Doppelstarts)',
					'next5'   => 'Die nächsten 5 Ausführungszeitpunkte',
				),
				'fr' => array(
					't_nginx' => '1. Nginx Reverse Proxy + SSL',
					't_wsl'   => '2. Limites RAM WSL2 & Docker Compose',
					't_cron'  => '3. Traducteur Crontab & 5 exécutions',
					'domain'  => 'Nom de domaine / Sous-domaine',
					'port'    => 'Port local de l’application (127.0.0.1)',
					'upload'  => 'Taille maximale d’envoi (Mo)',
					'ws'      => 'Activer le support WebSocket (Open WebUI / Temps réel)',
					'sec'     => 'Ajouter les en-têtes de sécurité (HSTS, nosniff)',
					'ram_tot' => 'Mémoire RAM totale de la machine (Go)',
					'cpu_tot' => 'Limite de cœurs CPU alloués',
					'cron_in' => 'Expression Crontab à 5 champs (min heure jour mois jour_sem)',
					'cron_cmd'=> 'Commande ou script à exécuter',
					'flock'   => 'Protéger avec flock -n contre les exécutions chevauchées',
					'next5'   => '5 prochaines dates d’exécution prévues',
				),
				'zh' => array(
					't_nginx' => '1. Nginx 反向代理 + SSL 產生器',
					't_wsl'   => '2. WSL2 與 Docker 記憶體限制設定',
					't_cron'  => '3. Crontab 排程白話翻譯與時間預覽',
					'domain'  => '網域名稱 (Domain / Subdomain)',
					'port'    => '後端服務本機連接埠 (127.0.0.1 Port)',
					'upload'  => '最大上傳檔案限制 (MB)',
					'ws'      => '啟用 WebSocket 連線支援（Open WebUI / 即時通訊必備）',
					'sec'     => '加入資安防護標頭 (HSTS, X-Content-Type-Options)',
					'ram_tot' => '主機實體記憶體總容量 (GB)',
					'cpu_tot' => '限制最高可用 CPU 核心數',
					'cron_in' => 'Crontab 5 欄排程語法（分 時 日 月 星期）',
					'cron_cmd'=> '欲執行的指令或備份腳本路徑',
					'flock'   => '加上 flock -n 檔案鎖（防止前次排程未結束而重複執行）',
					'next5'   => '接下來 5 次實際觸發時間',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-server-cfg" data-gwt-tabs>
			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="nginx" role="tab" aria-selected="true"><?php echo esc_html( $l['t_nginx'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="wsl" role="tab" aria-selected="false"><?php echo esc_html( $l['t_wsl'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="cron" role="tab" aria-selected="false"><?php echo esc_html( $l['t_cron'] ); ?></button>
			</div>

			<div data-gwt-tab-pane="nginx">
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-ng-domain"><?php echo esc_html( $l['domain'] ); ?></label>
							<input type="text" id="gwt-ng-domain" class="gwt-input" value="app.example.com" />
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-ng-port"><?php echo esc_html( $l['port'] ); ?></label>
							<input type="number" id="gwt-ng-port" class="gwt-input" min="1" max="65535" value="3000" />
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-ng-upload"><?php echo esc_html( $l['upload'] ); ?></label>
							<input type="number" id="gwt-ng-upload" class="gwt-input" min="1" max="10240" value="50" />
						</div>
						<div class="gwt-field">
							<label style="display:flex;align-items:center;gap:0.5rem;font-size:0.88rem;cursor:pointer;">
								<input type="checkbox" id="gwt-ng-ws" checked />
								<span><?php echo esc_html( $l['ws'] ); ?></span>
							</label>
						</div>
						<div class="gwt-field">
							<label style="display:flex;align-items:center;gap:0.5rem;font-size:0.88rem;cursor:pointer;">
								<input type="checkbox" id="gwt-ng-sec" checked />
								<span><?php echo esc_html( $l['sec'] ); ?></span>
							</label>
						</div>
					</div>
					<div>
						<div class="gwt-code-wrap">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-ng-out">Copy</button>
							<pre id="gwt-ng-out"></pre>
						</div>
					</div>
				</div>
			</div>

			<div data-gwt-tab-pane="wsl" hidden>
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-wsl-ram">
								<span><?php echo esc_html( $l['ram_tot'] ); ?></span>
								<strong id="gwt-wsl-ram-lbl">16 GB</strong>
							</label>
							<select id="gwt-wsl-ram" class="gwt-select">
								<option value="8">8 GB Host RAM → Cap WSL2 at 4 GB</option>
								<option value="16" selected>16 GB Host RAM → Cap WSL2 at 6 GB</option>
								<option value="32">32 GB Host RAM → Cap WSL2 at 12 GB</option>
								<option value="64">64 GB Host RAM → Cap WSL2 at 24 GB</option>
							</select>
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-wsl-cpu"><?php echo esc_html( $l['cpu_tot'] ); ?></label>
							<input type="number" id="gwt-wsl-cpu" class="gwt-input" min="1" max="64" value="4" />
						</div>
					</div>
					<div>
						<div class="gwt-label">%UserProfile%\.wslconfig</div>
						<div class="gwt-code-wrap" style="margin-bottom:1rem;">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-wsl-out">Copy</button>
							<pre id="gwt-wsl-out"></pre>
						</div>
						<div class="gwt-label">compose.yaml (Hardened 127.0.0.1 + Resource Limits)</div>
						<div class="gwt-code-wrap">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-dc-out">Copy</button>
							<pre id="gwt-dc-out"></pre>
						</div>
					</div>
				</div>
			</div>

			<div data-gwt-tab-pane="cron" hidden>
				<div class="gwt-chip-row" style="margin-bottom:1rem;">
					<button type="button" class="gwt-chip" data-gwt-cron-preset="*/5 * * * *">*/5 * * * * (5m)</button>
					<button type="button" class="gwt-chip" data-gwt-cron-preset="0 * * * *">0 * * * * (Hourly)</button>
					<button type="button" class="gwt-chip is-active" data-gwt-cron-preset="30 2 * * *">30 2 * * * (02:30 Daily)</button>
					<button type="button" class="gwt-chip" data-gwt-cron-preset="0 3 * * 0">0 3 * * 0 (Sun 03:00)</button>
					<button type="button" class="gwt-chip" data-gwt-cron-preset="15 4 1 * *">15 4 1 * * (1st Monthly)</button>
				</div>
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-cron-expr"><?php echo esc_html( $l['cron_in'] ); ?></label>
							<input type="text" id="gwt-cron-expr" class="gwt-input" value="30 2 * * *" style="font-family:monospace;font-size:1.05rem;font-weight:700;" />
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-cron-cmd"><?php echo esc_html( $l['cron_cmd'] ); ?></label>
							<input type="text" id="gwt-cron-cmd" class="gwt-input" value="/usr/local/bin/backup-321.sh >> /var/log/backup.log 2>&1" />
						</div>
						<div class="gwt-field">
							<label style="display:flex;align-items:center;gap:0.5rem;font-size:0.88rem;cursor:pointer;">
								<input type="checkbox" id="gwt-cron-flock" checked />
								<span><?php echo esc_html( $l['flock'] ); ?></span>
							</label>
						</div>
					</div>
					<div>
						<div id="gwt-cron-human" class="gwt-verdict gwt-verdict-ok">--</div>
						<div class="gwt-code-wrap" style="margin-bottom:1rem;">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-cron-line">Copy</button>
							<pre id="gwt-cron-line"></pre>
						</div>
						<div class="gwt-panel">
							<div class="gwt-label"><?php echo esc_html( $l['next5'] ); ?></div>
							<ul id="gwt-cron-next" style="margin:0;padding-left:1.2rem;font-size:0.86rem;line-height:1.7;color:var(--gwt-text-2);"></ul>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 7 (Phase 1B): Monitor PPI, Viewing Distance & macOS / Windows HiDPI Scaling Calculator.
	 */
	private static function render_monitor_ppi( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					'preset'  => 'เลือกขนาดจอและความละเอียดยอดนิยม (หรือกรอกเองด้านล่าง)',
					'diag'    => 'ขนาดหน้าจอแนวทแยง (นิ้ว / Inches)',
					'res_w'   => 'ความละเอียดแนวนอน (Width px)',
					'res_h'   => 'ความละเอียดแนวตั้ง (Height px)',
					'ppi'     => 'ความหนาแน่นพิกเซล (PPI)',
					'dist'    => 'ระยะนั่งระดับ Retina (ไม่เห็นเม็ดพิกเซล)',
					'win'     => 'สเกลที่แนะนำบน Windows 11',
					'logical' => 'พื้นที่ทำงานจริงหลังปรับสเกล',
				),
				'en' => array(
					'preset'  => 'Quick Display Preset (or Enter Custom Size & Resolution)',
					'diag'    => 'Diagonal Screen Size (Inches)',
					'res_w'   => 'Horizontal Resolution (Width px)',
					'res_h'   => 'Vertical Resolution (Height px)',
					'ppi'     => 'Pixel Density (PPI)',
					'dist'    => 'Retina Viewing Distance (20/20 Vision)',
					'win'     => 'Recommended Windows 11 Scale',
					'logical' => 'Effective Logical Workspace',
				),
				'vi' => array(
					'preset'  => 'Chọn nhanh kích thước màn hình phổ biến (hoặc tự nhập)',
					'diag'    => 'Kích thước đường chéo (Inch)',
					'res_w'   => 'Độ phân giải ngang (Width px)',
					'res_h'   => 'Độ phân giải dọc (Height px)',
					'ppi'     => 'Mật độ điểm ảnh (PPI)',
					'dist'    => 'Khoảng cách nhìn chuẩn Retina',
					'win'     => 'Tỷ lệ Scale khuyên dùng trên Windows 11',
					'logical' => 'Không gian hiển thị thực tế',
				),
				'de' => array(
					'preset'  => 'Monitor-Vorlage wählen (oder Maße manuell eingeben)',
					'diag'    => 'Bildschirmdiagonale (Zoll / Inch)',
					'res_w'   => 'Horizontale Auflösung (Breite in px)',
					'res_h'   => 'Vertikale Auflösung (Höhe in px)',
					'ppi'     => 'Pixeldichte (PPI)',
					'dist'    => 'Idealer Retina-Sitzabstand',
					'win'     => 'Empfohlene Windows-11-Skalierung',
					'logical' => 'Effektive Arbeitsfläche (Logisch)',
				),
				'fr' => array(
					'preset'  => 'Préréglage d’écran courant (ou saisie personnalisée)',
					'diag'    => 'Diagonale de l’écran (Pouces / Inches)',
					'res_w'   => 'Résolution horizontale (Largeur px)',
					'res_h'   => 'Résolution verticale (Hauteur px)',
					'ppi'     => 'Densité de pixels (PPI)',
					'dist'    => 'Distance de recul Retina optimale',
					'win'     => 'Mise à l’échelle Windows 11 conseillée',
					'logical' => 'Espace de travail logique effectif',
				),
				'zh' => array(
					'preset'  => '快速選擇常見螢幕規格（或於下方自訂吋數與解析度）',
					'diag'    => '螢幕對角線尺寸 (吋 / Inches)',
					'res_w'   => '水平解析度 (寬度 px)',
					'res_h'   => '垂直解析度 (高度 px)',
					'ppi'     => '像素密度 (PPI)',
					'dist'    => '視網膜最佳觀看距離 (無顆粒感)',
					'win'     => 'Windows 11 建議縮放比例',
					'logical' => '縮放後實際工作視野範圍',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-ppi">
			<div class="gwt-grid-2">
				<div class="gwt-panel">
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-ppi-preset"><?php echo esc_html( $l['preset'] ); ?></label>
						<select id="gwt-ppi-preset" class="gwt-select">
							<option value="24|1920|1080">24" Full HD (1920 × 1080 · 16:9)</option>
							<option value="27|2560|1440">27" QHD 2K (2560 × 1440 · 16:9)</option>
							<option value="27|3840|2160" selected>27" 4K UHD (3840 × 2160 · 16:9)</option>
							<option value="27|5120|2880">27" 5K Retina (5120 × 2880 · Studio Display)</option>
							<option value="32|3840|2160">32" 4K UHD (3840 × 2160 · 16:9)</option>
							<option value="32|6016|3384">32" 6K Retina (6016 × 3384)</option>
							<option value="34|3440|1440">34" Ultrawide WQHD (3440 × 1440 · 21:9)</option>
							<option value="14|2880|1800">14" OLED Ultrabook (2880 × 1800 · 16:10)</option>
							<option value="15.3|2880|1864">15.3" MacBook Air (2880 × 1864)</option>
							<option value="custom">Custom Size & Resolution</option>
						</select>
					</div>
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-ppi-diag"><?php echo esc_html( $l['diag'] ); ?></label>
						<input type="number" id="gwt-ppi-diag" class="gwt-input" min="4" max="120" step="0.1" value="27" />
					</div>
					<div class="gwt-grid-2">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-ppi-w"><?php echo esc_html( $l['res_w'] ); ?></label>
							<input type="number" id="gwt-ppi-w" class="gwt-input" min="320" max="15360" value="3840" />
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-ppi-h"><?php echo esc_html( $l['res_h'] ); ?></label>
							<input type="number" id="gwt-ppi-h" class="gwt-input" min="240" max="8640" value="2160" />
						</div>
					</div>
				</div>
				<div>
					<div id="gwt-ppi-mac-verdict" class="gwt-verdict gwt-verdict-ok">--</div>
					<div class="gwt-stat-grid">
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['ppi'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-ppi-val">-- PPI</div>
							<div class="gwt-stat-sub" id="gwt-ppi-pitch">--</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['dist'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-ppi-dist">-- cm</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['win'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-ppi-win">--%</div>
							<div class="gwt-stat-sub" id="gwt-ppi-logical">--</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 8 (Phase 1B): AI Subscription vs API Token Cost & TCO Calculator.
	 */
	private static function render_ai_cost( $lang ) {
		$def_curr = array( 'th' => 'THB', 'en' => 'USD', 'vi' => 'VND', 'de' => 'EUR', 'fr' => 'EUR', 'zh' => 'TWD' );
		$c_sel    = isset( $def_curr[ $lang ] ) ? $def_curr[ $lang ] : 'USD';

		$l = self::pick_lang(
			array(
				'th' => array(
					'msgs'    => 'จำนวนคำถาม / คำสั่งที่ส่งต่อวันทำงาน',
					'days'    => 'จำนวนวันที่ใช้งานต่อเดือน',
					'prof'    => 'ลักษณะงานและความยาวบริบทเฉลี่ยต่อคำสั่ง',
					'curr'    => 'สกุลเงินแสดงผล',
					'tok_mo'  => 'ปริมาณ Token รวมต่อเดือน',
					'sub_mo'  => 'แพ็กเกจรายเดือนมาตรฐาน ($20)',
					'api_flg' => 'จ่ายจริงผ่าน Frontier API',
					'api_fst' => 'จ่ายจริงผ่าน Fast/Mini API',
					'th_plan' => 'รูปแบบการใช้งาน / โมเดล',
					'th_mo'   => 'ค่าใช้จ่าย / เดือน',
					'th_yr'   => 'ต้นทุนรวม 12 เดือน (TCO)',
					'th_note' => 'หมายเหตุ',
				),
				'en' => array(
					'msgs'    => 'Prompts / Messages Sent per Workday',
					'days'    => 'Active Days per Month',
					'prof'    => 'Workload & Average Context Window per Prompt',
					'curr'    => 'Display Currency',
					'tok_mo'  => 'Estimated Monthly Tokens',
					'sub_mo'  => 'Standard Flat Subscription ($20)',
					'api_flg' => 'Frontier API Pay-As-You-Go',
					'api_fst' => 'Flash / Mini API Pay-As-You-Go',
					'th_plan' => 'Plan / API Tier',
					'th_mo'   => 'Monthly Cost',
					'th_yr'   => '12-Month TCO',
					'th_note' => 'Billing Model',
				),
				'vi' => array(
					'msgs'    => 'Số câu lệnh / tin nhắn gửi mỗi ngày làm việc',
					'days'    => 'Số ngày sử dụng trong tháng',
					'prof'    => 'Loại công việc & độ dài ngữ cảnh trung bình',
					'curr'    => 'Đơn vị tiền tệ',
					'tok_mo'  => 'Tổng Token ước tính / tháng',
					'sub_mo'  => 'Thuê bao cố định ($20/tháng)',
					'api_flg' => 'Trả theo API Frontier',
					'api_fst' => 'Trả theo API Flash / Mini',
					'th_plan' => 'Gói thuê bao / Cấp API',
					'th_mo'   => 'Chi phí / tháng',
					'th_yr'   => 'Tổng chi phí 12 tháng',
					'th_note' => 'Ghi chú',
				),
				'de' => array(
					'msgs'    => 'Prompts / Anfragen pro Arbeitstag',
					'days'    => 'Nutzungstage pro Monat',
					'prof'    => 'Aufgabentyp & durchschnittliche Kontextlänge',
					'curr'    => 'Anzeigewährung',
					'tok_mo'  => 'Geschätzte Tokens / Monat',
					'sub_mo'  => 'Standard-Monatsabo (20 $)',
					'api_flg' => 'Frontier-API (Nutzungsbasiert)',
					'api_fst' => 'Flash-/Mini-API (Nutzungsbasiert)',
					'th_plan' => 'Tarif / API-Stufe',
					'th_mo'   => 'Kosten / Monat',
					'th_yr'   => '12-Monats-TCO',
					'th_note' => 'Abrechnung',
				),
				'fr' => array(
					'msgs'    => 'Requêtes / messages envoyés par jour ouvré',
					'days'    => 'Jours d’utilisation par mois',
					'prof'    => 'Type d’usage & taille moyenne du contexte',
					'curr'    => 'Devise d’affichage',
					'tok_mo'  => 'Volume mensuel estimé (Tokens)',
					'sub_mo'  => 'Abonnement fixe standard (20 $)',
					'api_flg' => 'API Frontier à l’usage',
					'api_fst' => 'API Flash / Mini à l’usage',
					'th_plan' => 'Formule / Niveau API',
					'th_mo'   => 'Coût mensuel',
					'th_yr'   => 'Coût total sur 12 mois',
					'th_note' => 'Modèle',
				),
				'zh' => array(
					'msgs'    => '每個工作天發送的對話／指令次數',
					'days'    => '每月實際使用天數',
					'prof'    => '工作型態與單次平均上下文長度',
					'curr'    => '顯示幣別',
					'tok_mo'  => '預估每月總 Token 用量',
					'sub_mo'  => '標準月費訂閱方案 ($20)',
					'api_flg' => '旗艦級 API 按量計費',
					'api_fst' => '輕量級 Flash/Mini API 計費',
					'th_plan' => '方案／API 等級',
					'th_mo'   => '每月費用',
					'th_yr'   => '12 個月總持有成本 (TCO)',
					'th_note' => '計費特性',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-ai-cost">
			<div class="gwt-grid-2">
				<div class="gwt-panel">
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-aic-msgs">
							<span><?php echo esc_html( $l['msgs'] ); ?></span>
							<strong id="gwt-aic-msgs-lbl">35</strong>
						</label>
						<input type="range" id="gwt-aic-msgs" class="gwt-range" min="5" max="250" step="5" value="35" />
					</div>
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-aic-days">
							<span><?php echo esc_html( $l['days'] ); ?></span>
							<strong id="gwt-aic-days-lbl">22</strong>
						</label>
						<input type="range" id="gwt-aic-days" class="gwt-range" min="1" max="31" step="1" value="22" />
					</div>
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-aic-profile"><?php echo esc_html( $l['prof'] ); ?></label>
						<select id="gwt-aic-profile" class="gwt-select">
							<option value="1200|450">Quick Q&A / Email Drafting (~1.2K in / 450 out)</option>
							<option value="5000|800" selected>Daily Coding & Article Research (~5K in / 800 out)</option>
							<option value="20000|1200">Long PDF / Multi-File Codebase (~20K in / 1.2K out)</option>
							<option value="55000|1800">Heavy Agentic Refactoring (~55K in / 1.8K out)</option>
						</select>
					</div>
					<div class="gwt-field">
						<label class="gwt-label" for="gwt-aic-curr"><?php echo esc_html( $l['curr'] ); ?></label>
						<select id="gwt-aic-curr" class="gwt-select">
							<?php foreach ( array( 'THB' => 'THB (฿)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'TWD' => 'TWD (NT$)', 'VND' => 'VND (₫)' ) as $ck => $cv ) : ?>
								<option value="<?php echo esc_attr( $ck ); ?>"<?php echo $ck === $c_sel ? ' selected' : ''; ?>><?php echo esc_html( $cv ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div>
					<div id="gwt-aic-verdict" class="gwt-verdict gwt-verdict-ok">--</div>
					<div class="gwt-stat-grid">
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['tok_mo'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-aic-tokens">--</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['sub_mo'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-aic-sub">--</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['api_flg'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-aic-api-flag">--</div>
						</div>
						<div class="gwt-stat-card">
							<div class="gwt-stat-k"><?php echo esc_html( $l['api_fst'] ); ?></div>
							<div class="gwt-stat-v" id="gwt-aic-api-fast">--</div>
						</div>
					</div>
				</div>
			</div>
			<div class="gwt-table-wrap" style="margin-top:1.25rem;">
				<table class="gwt-table">
					<thead>
						<tr>
							<th><?php echo esc_html( $l['th_plan'] ); ?></th>
							<th><?php echo esc_html( $l['th_mo'] ); ?></th>
							<th><?php echo esc_html( $l['th_yr'] ); ?></th>
							<th><?php echo esc_html( $l['th_note'] ); ?></th>
						</tr>
					</thead>
					<tbody id="gwt-aic-table"></tbody>
				</table>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 9 (Phase 1B): Multilingual Excel Formula Translator (EN <-> DE <-> FR) & Visual Builder.
	 */
	private static function render_excel_formula( $lang ) {
		$def_dst = ( 'de' === $lang ) ? 'de' : ( ( 'fr' === $lang ) ? 'fr' : 'de' );

		$l = self::pick_lang(
			array(
				'th' => array(
					't_tr'   => '1. แปลสูตร Excel ข้ามภาษา (EN ↔ DE ↔ FR)',
					't_bld'  => '2. ตัวช่วยประกอบสูตร XLOOKUP / SUMIFS สำเร็จรูป',
					'src'    => 'ภาษาของสูตรต้นฉบับ',
					'dst'    => 'แปลเป็นภาษาเป้าหมาย (พร้อมเปลี่ยน `,` ↔ `;` อัตโนมัติ)',
					'swap'   => 'สลับภาษา ⇄',
					'in_lbl' => 'วางสูตร Excel ที่ต้องการแปล',
					'search' => 'ค้นหาชื่อฟังก์ชันในพจนานุกรม 60+ สูตร...',
					'b_type' => 'เลือกประเภทสูตรที่ต้องการสร้าง',
					'b_loc'  => 'รูปแบบภาษาและตัวคั่นของเครื่องคุณ',
					'b_key'  => 'ช่องค่าที่ใช้ค้นหา / เงื่อนไข (เช่น A2)',
					'b_look' => 'คอลัมน์ที่ใช้เทียบค้นหา (เช่น Products!A:A)',
					'b_ret'  => 'คอลัมน์ผลลัพธ์ / ยอดรวม (เช่น Products!C:C)',
					'b_fb'   => 'ข้อความเมื่อไม่พบข้อมูล (กัน #N/A)',
				),
				'en' => array(
					't_tr'   => '1. Excel Formula Translator (EN ↔ DE ↔ FR)',
					't_bld'  => '2. Visual XLOOKUP / INDEX-MATCH / SUMIFS Builder',
					'src'    => 'Source Formula Locale',
					'dst'    => 'Target Locale (Auto-converts `,` ↔ `;` separators)',
					'swap'   => 'Swap ⇄',
					'in_lbl' => 'Paste Nested Excel Formula',
					'search' => 'Filter 60+ function dictionary (e.g. XLOOKUP, SVERWEIS, RECHERCHEV)...',
					'b_type' => 'Formula Pattern',
					'b_loc'  => 'Target Excel Language & Delimiter',
					'b_key'  => 'Lookup Value / Criteria Cell (e.g. A2)',
					'b_look' => 'Lookup / Criteria Column (e.g. Sales!A:A)',
					'b_ret'  => 'Return / Sum Column (e.g. Sales!D:D)',
					'b_fb'   => 'Fallback Text if Not Found (Prevents #N/A)',
				),
				'vi' => array(
					't_tr'   => '1. Dịch công thức Excel đa ngôn ngữ (EN ↔ DE ↔ FR)',
					't_bld'  => '2. Trình lắp ghép hàm XLOOKUP / SUMIFS trực quan',
					'src'    => 'Ngôn ngữ công thức gốc',
					'dst'    => 'Ngôn ngữ đích (Tự động đổi dấu `,` ↔ `;`)',
					'swap'   => 'Đảo chiều ⇄',
					'in_lbl' => 'Dán công thức Excel cần chuyển đổi',
					'search' => 'Tra cứu nhanh hơn 60 hàm Excel...',
					'b_type' => 'Mẫu công thức cần tạo',
					'b_loc'  => 'Chuẩn Excel mục tiêu',
					'b_key'  => 'Ô giá trị cần tìm / Điều kiện (vd: A2)',
					'b_look' => 'Cột dò tìm (vd: Data!A:A)',
					'b_ret'  => 'Cột lấy kết quả / Tính tổng (vd: Data!C:C)',
					'b_fb'   => 'Giá trị thay thế nếu không tìm thấy (chống lỗi #N/A)',
				),
				'de' => array(
					't_tr'   => '1. Excel-Formel-Übersetzer (Englisch ↔ Deutsch ↔ Französisch)',
					't_bld'  => '2. Visueller XVERWEIS / SUMMEWENNS Baukasten',
					'src'    => 'Quellsprache der Formel',
					'dst'    => 'Zielsprache (inkl. Komma ↔ Semikolon Konvertierung)',
					'swap'   => 'Tauschen ⇄',
					'in_lbl' => 'Excel-Formel hier einfügen',
					'search' => 'Über 60 Excel-Funktionen durchsuchen (z. B. SVERWEIS, XLOOKUP)...',
					'b_type' => 'Formel-Vorlage wählen',
					'b_loc'  => 'Ziel-Excel-Sprache & Trennzeichen',
					'b_key'  => 'Suchkriterium-Zelle (z. B. A2)',
					'b_look' => 'Suchmatrix / Kriterienbereich (z. B. Daten!A:A)',
					'b_ret'  => 'Rückgabematrix / Summenbereich (z. B. Daten!C:C)',
					'b_fb'   => 'Text wenn nicht gefunden (verhindert #NV)',
				),
				'fr' => array(
					't_tr'   => '1. Traducteur de formules Excel (EN ↔ FR ↔ DE)',
					't_bld'  => '2. Générateur visuel RECHERCHEX / SOMME.SI.ENS',
					'src'    => 'Langue d’origine de la formule',
					'dst'    => 'Langue cible (conversion `,` ↔ `;` incluse)',
					'swap'   => 'Inverser ⇄',
					'in_lbl' => 'Collez votre formule Excel ici',
					'search' => 'Rechercher parmi 60+ fonctions (ex. RECHERCHEV, VLOOKUP)...',
					'b_type' => 'Modèle de formule',
					'b_loc'  => 'Langue Excel cible',
					'b_key'  => 'Valeur cherchée / Critère (ex. A2)',
					'b_look' => 'Plage de recherche (ex. Ventes!A:A)',
					'b_ret'  => 'Plage renvoyée / Somme (ex. Ventes!C:C)',
					'b_fb'   => 'Texte si introuvable (évite #N/A)',
				),
				'zh' => array(
					't_tr'   => '1. 跨語系 Excel 公式自動互譯 (英 ↔ 德 ↔ 法)',
					't_bld'  => '2. 視覺化 XLOOKUP / SUMIFS 防錯公式產生器',
					'src'    => '原始公式語系',
					'dst'    => '目標語系（自動轉換 `,` 與 `;` 分隔符號）',
					'swap'   => '雙向切換 ⇄',
					'in_lbl' => '貼上欲轉換的巢狀 Excel 公式',
					'search' => '搜尋 60+ 個常用 Excel 函數對照表...',
					'b_type' => '選擇欲建立的公式類型',
					'b_loc'  => '目標 Excel 語系與分隔符號',
					'b_key'  => '查詢值／條件儲存格（例如 A2）',
					'b_look' => '搜尋欄位範圍（例如 Data!A:A）',
					'b_ret'  => '回傳結果／加總範圍（例如 Data!C:C）',
					'b_fb'   => '查無資料時顯示文字（防止出現 #N/A）',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-excel" data-gwt-tabs>
			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="tr" role="tab" aria-selected="true"><?php echo esc_html( $l['t_tr'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="bld" role="tab" aria-selected="false"><?php echo esc_html( $l['t_bld'] ); ?></button>
			</div>

			<div data-gwt-tab-pane="tr">
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div style="display:flex;align-items:flex-end;gap:0.6rem;margin-bottom:1rem;">
							<div style="flex:1;">
								<label class="gwt-label" for="gwt-xl-src"><?php echo esc_html( $l['src'] ); ?></label>
								<select id="gwt-xl-src" class="gwt-select">
									<option value="en" selected>English (EN · Comma ,)</option>
									<option value="de">Deutsch (DE · Semikolon ;)</option>
									<option value="fr">Français (FR · Point-virgule ;)</option>
								</select>
							</div>
							<button type="button" class="gwt-btn gwt-btn-secondary" id="gwt-xl-swap"><?php echo esc_html( $l['swap'] ); ?></button>
							<div style="flex:1;">
								<label class="gwt-label" for="gwt-xl-dst"><?php echo esc_html( $l['dst'] ); ?></label>
								<select id="gwt-xl-dst" class="gwt-select">
									<option value="en">English (EN · Comma ,)</option>
									<option value="de"<?php echo 'de' === $def_dst ? ' selected' : ''; ?>>Deutsch (DE · Semikolon ;)</option>
									<option value="fr"<?php echo 'fr' === $def_dst ? ' selected' : ''; ?>>Français (FR · Point-virgule ;)</option>
								</select>
							</div>
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-xl-in"><?php echo esc_html( $l['in_lbl'] ); ?></label>
							<textarea id="gwt-xl-in" class="gwt-textarea" rows="3" style="font-family:monospace;">=IFERROR(XLOOKUP(A2, Sales!A:A, Sales!D:D, "Not Found"), 0)</textarea>
						</div>
					</div>
					<div>
						<div class="gwt-code-wrap" style="min-height:110px;margin-bottom:1rem;">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-xl-out">Copy</button>
							<pre id="gwt-xl-out" style="white-space:pre-wrap;word-break:break-all;font-size:0.96rem;"></pre>
						</div>
						<input type="search" id="gwt-xl-search" class="gwt-input" placeholder="<?php echo esc_attr( $l['search'] ); ?>" style="margin-bottom:0.65rem;" />
						<div class="gwt-table-wrap" style="max-height:220px;overflow-y:auto;">
							<table class="gwt-table">
								<thead><tr><th>English (EN)</th><th>Deutsch (DE)</th><th>Français (FR)</th></tr></thead>
								<tbody id="gwt-xl-dict"></tbody>
							</table>
						</div>
					</div>
				</div>
			</div>

			<div data-gwt-tab-pane="bld" hidden>
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-xlb-type"><?php echo esc_html( $l['b_type'] ); ?></label>
							<select id="gwt-xlb-type" class="gwt-select">
								<option value="xlookup" selected>XLOOKUP (Modern Microsoft 365 / Excel 2021+)</option>
								<option value="indexmatch">IFERROR + INDEX + MATCH (Compatible with All Excel Versions)</option>
								<option value="sumifs">SUMIFS (Conditional Sum by Criteria)</option>
							</select>
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-xlb-loc"><?php echo esc_html( $l['b_loc'] ); ?></label>
							<select id="gwt-xlb-loc" class="gwt-select">
								<option value="en"<?php echo ! in_array( $lang, array( 'de', 'fr' ), true ) ? ' selected' : ''; ?>>English / International (TH/EN/VI/ZH · Comma ,)</option>
								<option value="de"<?php echo 'de' === $lang ? ' selected' : ''; ?>>Deutsch (XVERWEIS / SUMMEWENNS · Semikolon ;)</option>
								<option value="fr"<?php echo 'fr' === $lang ? ' selected' : ''; ?>>Français (RECHERCHEX / SOMME.SI.ENS · Point-virgule ;)</option>
							</select>
						</div>
						<div class="gwt-grid-2">
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-xlb-key"><?php echo esc_html( $l['b_key'] ); ?></label>
								<input type="text" id="gwt-xlb-key" class="gwt-input" value="A2" />
							</div>
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-xlb-fb"><?php echo esc_html( $l['b_fb'] ); ?></label>
								<input type="text" id="gwt-xlb-fb" class="gwt-input" value="Not Found" />
							</div>
						</div>
						<div class="gwt-grid-2">
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-xlb-lookup"><?php echo esc_html( $l['b_look'] ); ?></label>
								<input type="text" id="gwt-xlb-lookup" class="gwt-input" value="Products!A:A" />
							</div>
							<div class="gwt-field">
								<label class="gwt-label" for="gwt-xlb-return"><?php echo esc_html( $l['b_ret'] ); ?></label>
								<input type="text" id="gwt-xlb-return" class="gwt-input" value="Products!C:C" />
							</div>
						</div>
					</div>
					<div>
						<div class="gwt-code-wrap" style="padding:1.4rem;">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-xlb-out">Copy</button>
							<pre id="gwt-xlb-out" style="white-space:pre-wrap;word-break:break-all;font-size:1.02rem;"></pre>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 10 (Phase 1B): IPv4 Subnet / CIDR & WireGuard AllowedIPs Split-Tunnel Calculator.
	 */
	private static function render_subnet_cidr( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					't_sub'  => '1. คำนวณวงแลน IPv4 Subnet / CIDR',
					't_wg'   => '2. คำนวณ WireGuard AllowedIPs (ยกเว้นวง LAN ในบ้าน)',
					'ip'     => 'หมายเลข IPv4 Address',
					'cidr'   => 'ขนาดวงเครือข่าย (CIDR Prefix)',
					'net'    => 'Network Address',
					'bcast'  => 'Broadcast Address',
					'hosts'  => 'จำนวนเครื่องที่ใช้งานได้จริง',
					'range'  => 'ช่วง IP ที่แจกเครื่องลูกข่ายได้ (Usable Host Range)',
					'mask'   => 'Subnet Mask & Wildcard Mask',
					'wg_all' => 'วงเครือข่ายที่ต้องการวิ่งผ่าน VPN (เช่น 0.0.0.0/0 คือทั้งหมด)',
					'wg_exc' => 'วง LAN ที่ต้องการยกเว้นไม่ให้วิ่งเข้า VPN (คั่นด้วยจุลภาค เช่น 192.168.1.0/24)',
				),
				'en' => array(
					't_sub'  => '1. IPv4 Subnet & CIDR Calculator',
					't_wg'   => '2. WireGuard AllowedIPs LAN-Exclusion Calculator',
					'ip'     => 'IPv4 Address',
					'cidr'   => 'CIDR Prefix Length',
					'net'    => 'Network Address',
					'bcast'  => 'Broadcast Address',
					'hosts'  => 'Usable Host Count',
					'range'  => 'Usable Host IP Range',
					'mask'   => 'Subnet Mask & Wildcard Mask',
					'wg_all' => 'Allowed Base Network(s) (e.g. 0.0.0.0/0 for Full Tunnel)',
					'wg_exc' => 'Excluded Local LAN Subnets (comma-separated, e.g. 192.168.1.0/24, 10.0.0.0/24)',
				),
				'vi' => array(
					't_sub'  => '1. Tính chia mạng IPv4 Subnet / CIDR',
					't_wg'   => '2. Tính WireGuard AllowedIPs (Loại trừ mạng LAN nội bộ)',
					'ip'     => 'Địa chỉ IPv4',
					'cidr'   => 'Độ dài tiền tố CIDR',
					'net'    => 'Địa chỉ mạng (Network)',
					'bcast'  => 'Địa chỉ quảng bá (Broadcast)',
					'hosts'  => 'Số IP máy trạm khả dụng',
					'range'  => 'Dải IP cấp phát được (Usable Range)',
					'mask'   => 'Subnet Mask & Wildcard Mask',
					'wg_all' => 'Dải mạng đi qua VPN (mặc định 0.0.0.0/0)',
					'wg_exc' => 'Dải mạng LAN muốn loại trừ khỏi VPN (ngăn cách bằng dấu phẩy)',
				),
				'de' => array(
					't_sub'  => '1. IPv4-Subnetz- & CIDR-Rechner',
					't_wg'   => '2. WireGuard AllowedIPs Split-Tunnel (LAN ausklammern)',
					'ip'     => 'IPv4-Adresse',
					'cidr'   => 'CIDR-Präfixlänge',
					'net'    => 'Netzadresse',
					'bcast'  => 'Broadcast-Adresse',
					'hosts'  => 'Nutzbare Hosts',
					'range'  => 'Nutzbarer Host-IP-Bereich',
					'mask'   => 'Subnetzmaske & Wildcard-Maske',
					'wg_all' => 'Basis-Netzwerk über VPN (z. B. 0.0.0.0/0 für gesamten Traffic)',
					'wg_exc' => 'Ausgeschlossene lokale LAN-Subnetze (z. B. 192.168.178.0/24 für FRITZ!Box)',
				),
				'fr' => array(
					't_sub'  => '1. Calculateur de sous-réseau IPv4 / CIDR',
					't_wg'   => '2. Calculateur WireGuard AllowedIPs (Exclusion LAN local)',
					'ip'     => 'Adresse IPv4',
					'cidr'   => 'Préfixe CIDR',
					'net'    => 'Adresse réseau',
					'bcast'  => 'Adresse de diffusion (Broadcast)',
					'hosts'  => 'Hôtes utilisables',
					'range'  => 'Plage d’adresses IP utilisables',
					'mask'   => 'Masque de sous-réseau & Wildcard',
					'wg_all' => 'Réseau routé via VPN (ex. 0.0.0.0/0)',
					'wg_exc' => 'Sous-réseaux LAN locaux à exclure du tunnel VPN (ex. 192.168.1.0/24)',
				),
				'zh' => array(
					't_sub'  => '1. IPv4 子網路遮罩與 CIDR 網段計算機',
					't_wg'   => '2. WireGuard AllowedIPs 區網排除 (Split-Tunnel) 產生器',
					'ip'     => 'IPv4 位址',
					'cidr'   => 'CIDR 前綴長度',
					'net'    => '網段位址 (Network)',
					'bcast'  => '廣播位址 (Broadcast)',
					'hosts'  => '可用主機 IP 數量',
					'range'  => '可分配主機 IP 範圍',
					'mask'   => '子網路遮罩與萬用遮罩 (Wildcard)',
					'wg_all' => '欲走 VPN 的基礎網段（預設 0.0.0.0/0 全流量）',
					'wg_exc' => '欲排除不走 VPN 的本地區網（以逗號分隔，例如 192.168.1.0/24 保留連 NAS）',
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" id="gwt-tool-subnet" data-gwt-tabs>
			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="sub" role="tab" aria-selected="true"><?php echo esc_html( $l['t_sub'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="wg" role="tab" aria-selected="false"><?php echo esc_html( $l['t_wg'] ); ?></button>
			</div>

			<div data-gwt-tab-pane="sub">
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-sub-ip"><?php echo esc_html( $l['ip'] ); ?></label>
							<input type="text" id="gwt-sub-ip" class="gwt-input" value="192.168.10.50" style="font-family:monospace;" />
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-sub-cidr"><?php echo esc_html( $l['cidr'] ); ?></label>
							<select id="gwt-sub-cidr" class="gwt-select">
								<?php for ( $p = 8; $p <= 32; $p++ ) : ?>
									<option value="<?php echo esc_attr( (string) $p ); ?>"<?php echo 24 === $p ? ' selected' : ''; ?>>/<?php echo esc_html( (string) $p ); ?></option>
								<?php endfor; ?>
							</select>
						</div>
						<div class="gwt-code-wrap">
							<pre id="gwt-sub-bin"></pre>
						</div>
					</div>
					<div>
						<div class="gwt-stat-grid">
							<div class="gwt-stat-card">
								<div class="gwt-stat-k"><?php echo esc_html( $l['net'] ); ?></div>
								<div class="gwt-stat-v" id="gwt-sub-net">--</div>
								<div class="gwt-stat-sub" id="gwt-sub-scope">--</div>
							</div>
							<div class="gwt-stat-card">
								<div class="gwt-stat-k"><?php echo esc_html( $l['bcast'] ); ?></div>
								<div class="gwt-stat-v" id="gwt-sub-bcast">--</div>
							</div>
							<div class="gwt-stat-card">
								<div class="gwt-stat-k"><?php echo esc_html( $l['hosts'] ); ?></div>
								<div class="gwt-stat-v" id="gwt-sub-hosts">--</div>
							</div>
						</div>
						<div class="gwt-panel">
							<div class="gwt-field">
								<div class="gwt-label"><?php echo esc_html( $l['range'] ); ?></div>
								<strong id="gwt-sub-range" style="font-family:monospace;font-size:1.05rem;">--</strong>
							</div>
							<div class="gwt-field">
								<div class="gwt-label"><?php echo esc_html( $l['mask'] ); ?></div>
								<span id="gwt-sub-mask" style="font-family:monospace;font-size:0.92rem;">--</span>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div data-gwt-tab-pane="wg" hidden>
				<div class="gwt-grid-2">
					<div class="gwt-panel">
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-wg-allow"><?php echo esc_html( $l['wg_all'] ); ?></label>
							<input type="text" id="gwt-wg-allow" class="gwt-input" value="0.0.0.0/0" style="font-family:monospace;" />
						</div>
						<div class="gwt-field">
							<label class="gwt-label" for="gwt-wg-exclude">
								<span><?php echo esc_html( $l['wg_exc'] ); ?></span>
								<strong id="gwt-wg-count">--</strong>
							</label>
							<input type="text" id="gwt-wg-exclude" class="gwt-input" value="192.168.1.0/24" style="font-family:monospace;" />
						</div>
					</div>
					<div>
						<div class="gwt-code-wrap">
							<button type="button" class="gwt-copy-top" data-gwt-copy-target="gwt-wg-out">Copy</button>
							<pre id="gwt-wg-out" style="white-space:pre-wrap;word-break:break-word;"></pre>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 11: Global DNS Propagation Checker (20 Probes + Interactive World Map) & Email DNS Audit.
	 */
	private static function render_dns_checker( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					't_prop'       => '1. เช็ก DNS Propagation ทั่วโลก (20 จุดตรวจ)',
					't_audit'      => '2. ตรวจสุขภาพ DNS อีเมล & ความปลอดภัยโดเมน',
					'dom_lbl'      => 'ชื่อโดเมน หรือ IP Address (สำหรับ PTR)',
					'dom_ph'       => 'เช่น gawao.com หรือ sub.example.com',
					'exp_lbl'      => 'ค่า IP / เป้าหมายที่คาดหวัง (ตัวเลือกเสริม)',
					'exp_ph'       => 'ใส่ IP ใหม่เพื่อเทียบว่าจุดไหนอัปเดตตรงแล้ว',
					'btn_run'      => 'ตรวจสอบ DNS ทั่วโลก',
					'btn_copy'     => 'คัดลอกรายงาน',
					'k_prop'       => 'อัปเดตสำเร็จ (Propagated)',
					'k_prim'       => 'ค่าหลักที่ตรวจพบ',
					'k_lat'        => 'ค่า TTL / เวลาตอบสนองเฉลี่ย',
					'k_dnssec'     => 'สถานะ DNSSEC',
					'reg_all'      => 'ทั้งหมด (20)',
					'reg_apac'     => 'เอเชีย-แปซิฟิก (8)',
					'reg_eu'       => 'ยุโรป (6)',
					'reg_amer'     => 'อเมริกา & อื่นๆ (6)',
					'col_loc'      => 'เมือง / เครือข่ายผู้ให้บริการ DNS',
					'col_ans'      => 'ค่า DNS Record ที่ตรวจพบ & TTL',
					'col_stat'     => 'สถานะ',
					'map_title'    => 'แผนที่สถานะ DNS ทั่วโลกแบบเรียลไทม์',
					'map_sub'      => 'ชี้หรือคลิกที่หมุดเมืองบนแผนที่เพื่อดูค่า IP และเวลาตอบสนองของจุดตรวจนั้น',
					'aud_desc'     => 'ตรวจสอบความครบถ้วนของ NS, IPv4/IPv6, MX, SPF, DMARC, CAA และ DNSSEC ในคลิกเดียว เพื่อป้องกันอีเมลตกถังขยะ (Spam) และการปลอมแปลงชื่อโดเมน',
					'aud_btn'      => 'สแกนสุขภาพโดเมน',
					'aud_c1'       => 'รายการตรวจ',
					'aud_c2'       => 'ผลประเมิน',
					'aud_c3'       => 'ค่า Record ปัจจุบัน',
					'aud_c4'       => 'คำแนะนำทางเทคนิค',
					'js'           => array(
						'ready'        => 'พร้อมตรวจสอบ',
						'checking'     => 'กำลังสอบถาม DNS...',
						'no_record'    => 'ไม่พบค่า Record (NXDOMAIN / ว่าง)',
						'dnssec_on'    => 'เปิดใช้แล้ว (Signed AD)',
						'dnssec_off'   => 'ไม่ได้เปิด (Unsigned)',
						'missing'      => 'ไม่พบการตั้งค่า',
						'aud_ns_ok'    => 'ตั้งค่า Nameserver สำรองตั้งแต่ 2 ตัวขึ้นไปถูกต้องตามมาตรฐาน',
						'aud_ns_warn'  => 'ควรมี Nameserver อย่างน้อย 2 ตัวเพื่อป้องกันเว็บล่มเมื่อ DNS หลักมีปัญหา',
						'aud_v6_ok'    => 'รองรับทั้งเครือข่าย IPv4 และ IPv6 (Dual-Stack) ครบถ้วน',
						'aud_v6_tip'   => 'ใช้งาน IPv4 ปกติ (สามารถเพิ่ม AAAA Record เพื่อรองรับเน็ตมือถือ IPv6 ยุคใหม่ได้)',
						'aud_mx_ok'    => 'พบเซิร์ฟเวอร์รับส่งอีเมล (MX) พร้อมใช้งาน',
						'aud_mx_none'  => 'โดเมนนี้ไม่ได้ตั้งค่า MX สำหรับรับอีเมลขาเข้า',
						'aud_spf_miss' => 'ยังไม่มี SPF (v=spf1) เสี่ยงถูกแอบอ้างชื่อโดเมนส่งอีเมลปลอม',
						'aud_spf_dup'  => 'พบ SPF ซ้ำเกิน 1 บรรทัด! ผิดมาตรฐาน RFC 7208 ต้องยุบรวมให้เหลือบรรทัดเดียว',
						'aud_spf_plus' => 'อันตราย: ตั้งค่า +all อนุญาตให้ทุกเซิร์ฟเวอร์บนโลกส่งเมลในนามโดเมนคุณได้',
						'aud_spf_ok'   => 'ตั้งค่านโยบาย SPF จำกัดสิทธิ์เซิร์ฟเวอร์ส่งอีเมลถูกต้อง',
						'aud_dm_miss'  => 'ยังไม่มี _dmarc Record (Gmail และ Yahoo บังคับใช้สำหรับโดเมนที่ส่งอีเมลธุรกิจ)',
						'aud_dm_ok'    => 'บังคับใช้นโยบาย DMARC ป้องกันอีเมลปลอมแปลงระดับเข้มงวดแล้ว',
						'aud_dm_none'  => 'มี DMARC แล้วแต่ยังเป็นโหมดสังเกตการณ์ (p=none) ควรปรับเป็น quarantine/reject เมื่อพร้อม',
						'aud_caa_ok'   => 'ล็อกสิทธิ์ผู้ออกใบรับรอง SSL (CAA) ไว้เรียบร้อย',
						'aud_caa_tip'  => 'ตัวเลือกเสริม: เพิ่ม CAA Record เพื่อระบุว่า CA เจ้าใดออก SSL ให้โดเมนนี้ได้บ้าง',
					),
				),
				'en' => array(
					't_prop'       => '1. Global DNS Propagation (20 Probes)',
					't_audit'      => '2. Email & Domain Security DNS Audit',
					'dom_lbl'      => 'Domain Name or IPv4 (for PTR)',
					'dom_ph'       => 'e.g. gawao.com or mail.example.com',
					'exp_lbl'      => 'Expected Value / New IP (Optional)',
					'exp_ph'       => 'Highlight servers matching your new IP',
					'btn_run'      => 'Check Global DNS',
					'btn_copy'     => 'Copy Report',
					'k_prop'       => 'Global Propagation',
					'k_prim'       => 'Primary Answer',
					'k_lat'        => 'TTL / Avg Latency',
					'k_dnssec'     => 'DNSSEC Status',
					'reg_all'      => 'All Nodes (20)',
					'reg_apac'     => 'Asia-Pacific (8)',
					'reg_eu'       => 'Europe (6)',
					'reg_amer'     => 'Americas & MEA (6)',
					'col_loc'      => 'Location / DNS Network',
					'col_ans'      => 'Resolved Record & TTL',
					'col_stat'     => 'Status',
					'map_title'    => 'Live Global DNS Propagation Map',
					'map_sub'      => 'Hover or click any city pin to inspect resolved IP, TTL, and probe latency.',
					'aud_desc'     => 'Run a 1-click diagnostic across NS, A/AAAA, MX, SPF, DMARC, CAA, and DNSSEC to spot email deliverability or spoofing issues.',
					'aud_btn'      => 'Run Domain Audit',
					'aud_c1'       => 'Check',
					'aud_c2'       => 'Status',
					'aud_c3'       => 'Live Record Value',
					'aud_c4'       => 'Engineering Recommendation',
					'js'           => array(
						'ready'      => 'Ready',
						'checking'   => 'Querying probes...',
						'no_record'  => 'No record / NXDOMAIN',
						'dnssec_on'  => 'Signed (Valid AD)',
						'dnssec_off' => 'Unsigned',
					),
				),
				'vi' => array(
					't_prop'       => '1. Kiểm tra DNS toàn cầu (20 điểm đo)',
					't_audit'      => '2. Kiểm tra bảo mật Email & Tên miền (SPF/DMARC)',
					'dom_lbl'      => 'Tên miền hoặc địa chỉ IP (cho PTR)',
					'dom_ph'       => 'VD: gawao.com hoặc sub.example.com',
					'exp_lbl'      => 'Giá trị IP kỳ vọng (Tùy chọn)',
					'exp_ph'       => 'Nhập IP mới để đối chiếu máy chủ đã cập nhật',
					'btn_run'      => 'Kiểm tra DNS quốc tế',
					'btn_copy'     => 'Sao chép báo cáo',
					'k_prop'       => 'Tỷ lệ cập nhật (Propagated)',
					'k_prim'       => 'Kết quả chính',
					'k_lat'        => 'TTL / Độ trễ TB',
					'k_dnssec'     => 'Trạng thái DNSSEC',
					'reg_all'      => 'Tất cả (20)',
					'reg_apac'     => 'Châu Á - TBD (8)',
					'reg_eu'       => 'Châu Âu (6)',
					'reg_amer'     => 'Châu Mỹ & Khác (6)',
					'col_loc'      => 'Thành phố / Nhà mạng DNS',
					'col_ans'      => 'Giá trị bản ghi & TTL',
					'col_stat'     => 'Trạng thái',
					'map_title'    => 'Bản đồ cập nhật DNS toàn cầu trực tiếp',
					'map_sub'      => 'Di chuột hoặc nhấp vào điểm đo trên bản đồ để xem chi tiết IP và độ trễ.',
					'aud_desc'     => 'Quét nhanh NS, IPv4/IPv6, MX, SPF, DMARC, CAA và DNSSEC chỉ với 1 cú nhấp để tránh email vào mục Spam và chống giả mạo tên miền.',
					'aud_btn'      => 'Quét bảo mật tên miền',
					'aud_c1'       => 'Hạng mục',
					'aud_c2'       => 'Đánh giá',
					'aud_c3'       => 'Bản ghi hiện tại',
					'aud_c4'       => 'Khuyến nghị kỹ thuật',
					'js'           => array(
						'ready'      => 'Sẵn sàng',
						'checking'   => 'Đang truy vấn DNS...',
						'no_record'  => 'Không có bản ghi (NXDOMAIN)',
						'dnssec_on'  => 'Đã bật (Signed AD)',
						'dnssec_off' => 'Chưa bật (Unsigned)',
					),
				),
				'de' => array(
					't_prop'       => '1. Weltweite DNS-Propagation (20 Standorte)',
					't_audit'      => '2. E-Mail- & Domain-Sicherheits-Audit',
					'dom_lbl'      => 'Domainname oder IPv4-Adresse (für PTR)',
					'dom_ph'       => 'z. B. gawao.com oder mail.example.de',
					'exp_lbl'      => 'Erwarteter Wert / Neue IP (Optional)',
					'exp_ph'       => 'Ziel-IP zum Abgleich der Migration eingeben',
					'btn_run'      => 'DNS weltweit prüfen',
					'btn_copy'     => 'Bericht kopieren',
					'k_prop'       => 'Propagations-Status',
					'k_prim'       => 'Hauptantwort',
					'k_lat'        => 'TTL / Ø Latenz',
					'k_dnssec'     => 'DNSSEC-Status',
					'reg_all'      => 'Alle (20)',
					'reg_apac'     => 'Asien-Pazifik (8)',
					'reg_eu'       => 'Europa (6)',
					'reg_amer'     => 'Amerika & MEA (6)',
					'col_loc'      => 'Standort / DNS-Provider',
					'col_ans'      => 'Aufgelöster Wert & TTL',
					'col_stat'     => 'Status',
					'map_title'    => 'Globale DNS-Propagationskarte in Echtzeit',
					'map_sub'      => 'Klicken oder zeigen Sie auf einen Standort-Pin für IP-, TTL- und Latenzdetails.',
					'aud_desc'     => '1-Klick-Prüfung von NS, A/AAAA, MX, SPF, DMARC, CAA und DNSSEC gegen E-Mail-Spoofing und Zustellprobleme.',
					'aud_btn'      => 'Domain-Audit starten',
					'aud_c1'       => 'Prüfpunkt',
					'aud_c2'       => 'Status',
					'aud_c3'       => 'Aktueller DNS-Eintrag',
					'aud_c4'       => 'Empfehlung',
					'js'           => array(
						'ready'      => 'Bereit',
						'checking'   => 'Abfrage läuft...',
						'no_record'  => 'Kein Eintrag / NXDOMAIN',
						'dnssec_on'  => 'Signiert (AD gültig)',
						'dnssec_off' => 'Nicht signiert',
					),
				),
				'fr' => array(
					't_prop'       => '1. Propagation DNS Mondiale (20 nœuds)',
					't_audit'      => '2. Audit Sécurité Courriel & Domaine (SPF/DMARC)',
					'dom_lbl'      => 'Nom de domaine ou adresse IP (pour PTR)',
					'dom_ph'       => 'ex. gawao.com ou mail.exemple.fr',
					'exp_lbl'      => 'Valeur attendue / Nouvelle IP (Optionnel)',
					'exp_ph'       => 'Comparer avec votre nouvelle adresse IP cible',
					'btn_run'      => 'Vérifier la propagation DNS',
					'btn_copy'     => 'Copier le rapport',
					'k_prop'       => 'Propagation mondiale',
					'k_prim'       => 'Réponse principale',
					'k_lat'        => 'TTL / Latence moy.',
					'k_dnssec'     => 'État DNSSEC',
					'reg_all'      => 'Tous (20)',
					'reg_apac'     => 'Asie-Pacifique (8)',
					'reg_eu'       => 'Europe (6)',
					'reg_amer'     => 'Amériques & MEA (6)',
					'col_loc'      => 'Ville / Opérateur DNS',
					'col_ans'      => 'Enregistrement résolu & TTL',
					'col_stat'     => 'Statut',
					'map_title'    => 'Carte mondiale de propagation DNS en direct',
					'map_sub'      => 'Survolez ou cliquez sur un marqueur pour afficher l’IP résolue, le TTL et la latence.',
					'aud_desc'     => 'Diagnostic en un clic des entrées NS, A/AAAA, MX, SPF, DMARC, CAA et DNSSEC pour sécuriser la délivrabilité de vos courriels.',
					'aud_btn'      => 'Lancer l’audit DNS',
					'aud_c1'       => 'Contrôle',
					'aud_c2'       => 'Résultat',
					'aud_c3'       => 'Valeur actuelle',
					'aud_c4'       => 'Recommandation technique',
					'js'           => array(
						'ready'      => 'Prêt',
						'checking'   => 'Requête en cours...',
						'no_record'  => 'Aucun enregistrement / NXDOMAIN',
						'dnssec_on'  => 'Signé (AD valide)',
						'dnssec_off' => 'Non signé',
					),
				),
				'zh' => array(
					't_prop'       => '1. 全球 DNS 生效檢測（20 座城市節點）',
					't_audit'      => '2. 企業信箱與網域安全健檢（SPF / DMARC）',
					'dom_lbl'      => '網域名稱或 IP 位址（反查 PTR）',
					'dom_ph'       => '例如 gawao.com 或 mail.example.com.tw',
					'exp_lbl'      => '預期的新 IP 或目標值（選填）',
					'exp_ph'       => '輸入新主機 IP 以比對各國節點是否已同步',
					'btn_run'      => '開始全球 DNS 檢測',
					'btn_copy'     => '複製檢測報告',
					'k_prop'       => '全球同步比例',
					'k_prim'       => '主要回應紀錄',
					'k_lat'        => 'TTL ／ 平均延遲',
					'k_dnssec'     => 'DNSSEC 簽章狀態',
					'reg_all'      => '全部節點 (20)',
					'reg_apac'     => '亞太地區 (8)',
					'reg_eu'       => '歐洲地區 (6)',
					'reg_amer'     => '美洲與其他 (6)',
					'col_loc'      => '檢測城市 ／ 電信與 DNS 網路',
					'col_ans'      => '解析結果與 TTL',
					'col_stat'     => '狀態',
					'map_title'    => '全球 DNS 即時生效分佈地圖',
					'map_sub'      => '將滑鼠移至或點擊地圖上的城市節點，即可檢視該地電信解析出的 IP 與反應時間。',
					'aud_desc'     => '一鍵掃描網域的 NS、A/AAAA、MX、SPF、DMARC、CAA 與 DNSSEC 設定，避免商業信件遭 Gmail 退信或網域遭偽冒寄信。',
					'aud_btn'      => '執行網域安全健檢',
					'aud_c1'       => '檢查項目',
					'aud_c2'       => '評估結果',
					'aud_c3'       => '目前線上紀錄',
					'aud_c4'       => '技術改善建議',
					'js'           => array(
						'ready'      => '準備就緒',
						'checking'   => '正在查詢各國節點...',
						'no_record'  => '查無紀錄 (NXDOMAIN)',
						'dnssec_on'  => '已啟用 (Signed AD)',
						'dnssec_off' => '未啟用 (Unsigned)',
					),
				),
			),
			$lang
		);

		$types = array( 'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'CAA', 'SOA', 'SRV', 'PTR' );
		ob_start();
		?>
		<div class="gwt-app not-prose" data-gwt-tool="dns-propagation-checker" data-gwt-tabs data-dns-i18n="<?php echo esc_attr( wp_json_encode( $l['js'] ) ); ?>">
			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="dns-prop"><?php echo esc_html( $l['t_prop'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="dns-audit"><?php echo esc_html( $l['t_audit'] ); ?></button>
			</div>

			<div data-gwt-tab-pane="dns-prop">
				<div class="gwt-panel" style="margin-bottom:1rem;">
					<div class="gwt-dns-bar">
						<div class="gwt-field" style="margin:0;flex:1.4;min-width:220px;">
							<label class="gwt-label" for="gwt-dns-domain"><?php echo esc_html( $l['dom_lbl'] ); ?></label>
							<input type="text" id="gwt-dns-domain" class="gwt-input" data-dns-domain placeholder="<?php echo esc_attr( $l['dom_ph'] ); ?>" autocomplete="off" spellcheck="false" />
						</div>
						<div class="gwt-field" style="margin:0;width:130px;min-width:115px;">
							<label class="gwt-label" for="gwt-dns-type">Record</label>
							<select id="gwt-dns-type" class="gwt-select" data-dns-type>
								<?php foreach ( $types as $tp ) : ?>
									<option value="<?php echo esc_attr( $tp ); ?>"><?php echo esc_html( $tp ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="gwt-field" style="margin:0;flex:1;min-width:200px;">
							<label class="gwt-label" for="gwt-dns-exp"><?php echo esc_html( $l['exp_lbl'] ); ?></label>
							<input type="text" id="gwt-dns-exp" class="gwt-input" data-dns-expected placeholder="<?php echo esc_attr( $l['exp_ph'] ); ?>" autocomplete="off" spellcheck="false" />
						</div>
						<div class="gwt-dns-bar-btns">
							<button type="button" class="gwt-btn gwt-btn-primary" data-dns-run><?php echo esc_html( $l['btn_run'] ); ?></button>
							<button type="button" class="gwt-btn gwt-btn-secondary" data-dns-copy><?php echo esc_html( $l['btn_copy'] ); ?></button>
						</div>
					</div>

					<div class="gwt-dns-quicktypes">
						<?php foreach ( array( 'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'CAA', 'SOA', 'PTR' ) as $idx => $qtp ) : ?>
							<button type="button" class="gwt-preset-chip<?php echo 0 === $idx ? ' is-active' : ''; ?>" data-dns-type-btn="<?php echo esc_attr( $qtp ); ?>"><?php echo esc_html( $qtp ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="gwt-stat-grid" style="margin-bottom:1rem;">
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['k_prop'] ); ?></div>
						<div class="gwt-stat-v is-accent" data-dns-kpi-prop>--</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['k_prim'] ); ?></div>
						<div class="gwt-stat-v" data-dns-kpi-primary style="font-size:1.05rem;font-family:monospace;word-break:break-all;">--</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['k_lat'] ); ?></div>
						<div class="gwt-stat-v" data-dns-kpi-latency style="font-size:1.08rem;">--</div>
					</div>
					<div class="gwt-stat-card">
						<div class="gwt-stat-k"><?php echo esc_html( $l['k_dnssec'] ); ?></div>
						<div class="gwt-stat-v" data-dns-kpi-dnssec style="font-size:1rem;">--</div>
					</div>
				</div>

				<div class="gwt-dns-grid">
					<div class="gwt-dns-list-col">
						<div class="gwt-filter-tabs" style="margin-bottom:0.75rem;">
							<button type="button" class="gwt-filter-btn is-active" data-dns-region="all"><?php echo esc_html( $l['reg_all'] ); ?></button>
							<button type="button" class="gwt-filter-btn" data-dns-region="apac"><?php echo esc_html( $l['reg_apac'] ); ?></button>
							<button type="button" class="gwt-filter-btn" data-dns-region="eu"><?php echo esc_html( $l['reg_eu'] ); ?></button>
							<button type="button" class="gwt-filter-btn" data-dns-region="amer"><?php echo esc_html( $l['reg_amer'] ); ?></button>
						</div>

						<div class="gwt-table-wrap">
							<table class="gwt-table gwt-dns-table">
								<thead>
									<tr>
										<th><?php echo esc_html( $l['col_loc'] ); ?></th>
										<th><?php echo esc_html( $l['col_ans'] ); ?></th>
										<th style="width:88px;text-align:right;"><?php echo esc_html( $l['col_stat'] ); ?></th>
									</tr>
								</thead>
								<tbody data-dns-tbody></tbody>
							</table>
						</div>
					</div>

					<div class="gwt-dns-map-col">
						<div class="gwt-panel gwt-dns-map-card">
							<div class="gwt-dns-map-head">
								<strong><?php echo esc_html( $l['map_title'] ); ?></strong>
								<small><?php echo esc_html( $l['map_sub'] ); ?></small>
							</div>
							<div class="gwt-dns-map-box" data-dns-map></div>
							<div class="gwt-dns-pin-card" data-dns-pin-detail>
								<strong>Bangkok, Thailand</strong>
								<span class="gwt-dns-pin-ans">--</span>
								<small>NT / Thai ISP Node</small>
							</div>
							<div class="gwt-dns-consensus" data-dns-consensus></div>
						</div>
					</div>
				</div>
			</div>

			<div data-gwt-tab-pane="dns-audit" hidden>
				<div class="gwt-panel" style="margin-bottom:1rem;">
					<p style="margin:0 0 0.85rem;font-size:0.9rem;color:var(--gwt-text-2);"><?php echo esc_html( $l['aud_desc'] ); ?></p>
					<div class="gwt-dns-bar">
						<div class="gwt-field" style="margin:0;flex:1;">
							<input type="text" class="gwt-input" data-audit-domain value="gawao.com" placeholder="example.com" spellcheck="false" />
						</div>
						<button type="button" class="gwt-btn gwt-btn-primary" data-audit-run><?php echo esc_html( $l['aud_btn'] ); ?></button>
					</div>
				</div>

				<div class="gwt-table-wrap">
					<table class="gwt-table gwt-dns-table">
						<thead>
							<tr>
								<th style="width:150px;"><?php echo esc_html( $l['aud_c1'] ); ?></th>
								<th style="width:140px;"><?php echo esc_html( $l['aud_c2'] ); ?></th>
								<th style="width:320px;"><?php echo esc_html( $l['aud_c3'] ); ?></th>
								<th><?php echo esc_html( $l['aud_c4'] ); ?></th>
							</tr>
						</thead>
						<tbody data-audit-tbody></tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 12: Local PDF Toolkit (Merge, Visual Split/Rotate, PDF <-> High-DPI Images, Compress & Scrub Metadata).
	 */
	private static function render_pdf_toolkit( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					't_merge'      => '1. รวมไฟล์ PDF & รูปภาพ',
					't_split'      => '2. แยกหน้า / ลบหน้า / หมุนหน้า',
					't_img'        => '3. แปลงหน้า PDF เป็นรูปคมชัดสูง',
					't_comp'       => '4. บีบอัดขนาด PDF & ล้าง Metadata',
					'priv_note'    => 'ประมวลผลในหน่วยความจำเบราว์เซอร์บนเครื่องคุณ 100% ไฟล์สัญญาและเอกสารสำคัญไม่ถูกอัปโหลดขึ้นเซิร์ฟเวอร์',
					'm_drop_t'     => 'ลากไฟล์ PDF หรือรูปภาพ (JPG, PNG, WebP) มาวางที่นี่ หรือคลิกเลือกไฟล์',
					'm_drop_s'     => 'รองรับการรวมหลายไฟล์ PDF เข้าด้วยกัน หรือแทรกรูปสลิป/เอกสารเรียงต่อท้ายเป็นไฟล์เดียว',
					'm_pnum'       => 'พิมพ์เลขหน้าอัตโนมัติมุมล่างกลาง (1 / N)',
					'm_run'        => 'รวมไฟล์และดาวน์โหลด PDF',
					'm_clear'      => 'ล้างรายการ',
					's_drop_t'     => 'เลือกไฟล์ PDF ที่ต้องการแยกหน้า ลบหน้า หรือหมุนหน้า',
					's_range_ph'   => 'ระบุช่วงหน้า เช่น 1-3, 5',
					's_all'        => 'เลือกทุกหน้า',
					's_none'       => 'ยกเลิกทั้งหมด',
					's_rot'        => 'หมุนหน้าที่เลือก 90°',
					's_ext'        => 'ดึงเฉพาะหน้าที่เลือกเป็น PDF ใหม่',
					's_del'        => 'ลบหน้าที่เลือกออกแล้วบันทึก',
					'i_drop_t'     => 'เลือกไฟล์ PDF เพื่อแยกแต่ละหน้าออกเป็นรูปภาพ PNG / JPG ความละเอียดสูง',
					'i_dpi_150'    => '150 DPI (มาตรฐาน ส่งแชต/เว็บ)',
					'i_dpi_300'    => '300 DPI (คมชัดพิเศษ สำหรับพิมพ์)',
					'i_dl_all'     => 'ดาวน์โหลดรูปครบทุกหน้า',
					'c_drop_t'     => 'เลือกไฟล์ PDF ที่ต้องการย่อขนาดไฟล์ หรือล้างข้อมูลผู้สร้างแฝง (Metadata)',
					'c_m_scan'     => 'บีบอัดไฟล์สแกนขนาดใหญ่ (150 DPI · ลดขนาดสูงสุดสำหรับแนบส่งระบบออนไลน์/ราชการ)',
					'c_m_strong'   => 'บีบอัดสูงสุดพิเศษ (110 DPI · เน้นไฟล์เล็กสุด)',
					'c_m_lossless' => 'ล้างเฉพาะ Metadata แฝงแบบไม่ลดความคมชัด (ข้อความยังคลุมดำก๊อปปี้ได้ 100%)',
					'c_note'       => 'หมายเหตุ: โหมดบีบอัดไฟล์สแกนจะรวมเลเยอร์แต่ละหน้าเป็นภาพ JPEG เพื่อลดขนาดไฟล์จากระดับ 20 MB เหลือ 1-2 MB (หากต้องการคงข้อความคลุมดำได้ ให้เลือกโหมดล้าง Metadata)',
					'c_run'        => 'เริ่มบีบอัดและดาวน์โหลด PDF',
					'js'           => array(
						'merge_empty' => 'ยังไม่มีไฟล์ในคิว ลากไฟล์ PDF หรือรูปภาพตั้งแต่ 2 ไฟล์ขึ้นไปมาวางด้านบนได้เลย',
						'pages'       => 'หน้า',
						'page'        => 'หน้า',
						'files'       => 'ไฟล์',
						'total'       => 'รวมทั้งหมด',
						'selected'    => 'เลือกอยู่',
						'processing'  => 'กำลังประมวลผลในเครื่อง...',
						'done'        => 'เสร็จสมบูรณ์! ดาวน์โหลดไฟล์แล้ว',
						'download'    => 'บันทึกรูป',
					),
				),
				'en' => array(
					't_merge'      => '1. Merge PDFs & Images',
					't_split'      => '2. Split, Delete & Rotate Pages',
					't_img'        => '3. PDF to High-DPI Images',
					't_comp'       => '4. Compress PDF & Scrub Metadata',
					'priv_note'    => '100% Client-Side Processing: Your confidential PDFs stay strictly inside browser RAM and are never uploaded to any server.',
					'm_drop_t'     => 'Drop multiple PDF or Image files (JPG, PNG, WebP) here, or click to browse',
					'm_drop_s'     => 'Reorder items freely before combining them into a single clean PDF document.',
					'm_pnum'       => 'Stamp footer page numbers (1 / N)',
					'm_run'        => 'Merge & Download PDF',
					'm_clear'      => 'Clear Queue',
					's_drop_t'     => 'Drop a PDF file to preview thumbnails, extract page ranges, delete pages, or rotate',
					's_range_ph'   => 'Page range e.g. 1-3, 5',
					's_all'        => 'Select All',
					's_none'       => 'Clear Selection',
					's_rot'        => 'Rotate Selected 90°',
					's_ext'        => 'Extract Selected Pages to New PDF',
					's_del'        => 'Delete Selected & Save Remaining',
					'i_drop_t'     => 'Drop a PDF file to export each page as a crisp PNG or JPG image',
					'i_dpi_150'    => '150 DPI (Standard Web / Share)',
					'i_dpi_300'    => '300 DPI (Print Quality)',
					'i_dl_all'     => 'Download All Pages',
					'c_drop_t'     => 'Drop a PDF to shrink scanned file size or strip hidden author/software metadata',
					'c_m_scan'     => 'Balanced Scan Compression (150 DPI · Ideal for upload portals & email limits)',
					'c_m_strong'   => 'Maximum Size Reduction (110 DPI · Smallest file size)',
					'c_m_lossless' => 'Lossless Metadata Scrubber Only (100% selectable vector text preserved)',
					'c_note'       => 'Note: Scan compression rasterizes pages into optimized JPEG streams to shrink 20 MB scans down to 1-2 MB. Choose Lossless mode if you need selectable text.',
					'c_run'        => 'Optimize & Download PDF',
					'js'           => array(
						'merge_empty' => 'No files queued yet. Drop 2 or more PDFs or images above.',
						'pages'       => 'pages',
						'page'        => 'page',
						'files'       => 'files',
						'total'       => 'Total',
						'selected'    => 'Selected',
						'processing'  => 'Processing locally...',
						'done'        => 'Completed & downloaded',
						'download'    => 'Save',
					),
				),
				'vi' => array(
					't_merge'      => '1. Gộp file PDF & Hình ảnh',
					't_split'      => '2. Tách, Xóa & Xoay trang',
					't_img'        => '3. Chuyển PDF sang Ảnh nét cao',
					't_comp'       => '4. Nén PDF & Xóa Metadata',
					'priv_note'    => 'Xử lý 100% ngay trên trình duyệt của bạn: Hồ sơ và hợp đồng mật không bao giờ bị tải lên máy chủ.',
					'm_drop_t'     => 'Kéo thả nhiều file PDF hoặc Ảnh (JPG, PNG, WebP) vào đây hoặc nhấp để chọn',
					'm_drop_s'     => 'Sắp xếp thứ tự tùy ý và gộp thành một tệp PDF duy nhất chỉ trong vài giây.',
					'm_pnum'       => 'Đánh số trang tự động ở cuối trang (1 / N)',
					'm_run'        => 'Gộp & Tải xuống PDF',
					'm_clear'      => 'Xóa danh sách',
					's_drop_t'     => 'Chọn file PDF để xem trước từng trang, tách trang, xóa hoặc xoay góc 90°',
					's_range_ph'   => 'Nhập trang VD: 1-3, 5',
					's_all'        => 'Chọn tất cả',
					's_none'       => 'Bỏ chọn',
					's_rot'        => 'Xoay trang chọn 90°',
					's_ext'        => 'Tách các trang đã chọn ra PDF mới',
					's_del'        => 'Xóa trang đã chọn & Lưu phần còn lại',
					'i_drop_t'     => 'Chọn file PDF để xuất từng trang thành ảnh PNG hoặc JPG độ phân giải cao',
					'i_dpi_150'    => '150 DPI (Tiêu chuẩn gửi chat/web)',
					'i_dpi_300'    => '300 DPI (Sắc nét để in ấn)',
					'i_dl_all'     => 'Tải xuống tất cả trang',
					'c_drop_t'     => 'Chọn file PDF cần giảm dung lượng hoặc xóa thông tin ẩn (Metadata)',
					'c_m_scan'     => 'Nén bản quét cân bằng (150 DPI · Phù hợp nộp cổng dịch vụ công & email)',
					'c_m_strong'   => 'Nén tối đa (110 DPI · Dung lượng nhỏ nhất)',
					'c_m_lossless' => 'Chỉ xóa Metadata ẩn (Giữ nguyên 100% văn bản bôi đen copy được)',
					'c_note'       => 'Lưu ý: Chế độ nén bản quét sẽ chuyển trang thành ảnh tối ưu để giảm tệp 20 MB xuống 1-2 MB. Chọn chế độ Xóa Metadata nếu cần giữ chữ copy được.',
					'c_run'        => 'Tối ưu & Tải xuống PDF',
					'js'           => array(
						'merge_empty' => 'Chưa có tệp nào. Hãy kéo thả PDF hoặc hình ảnh vào khung phía trên.',
						'pages'       => 'trang',
						'page'        => 'trang',
						'files'       => 'tệp',
						'total'       => 'Tổng cộng',
						'selected'    => 'Đã chọn',
						'processing'  => 'Đang xử lý cục bộ...',
						'done'        => 'Hoàn tất & đã tải xuống',
						'download'    => 'Lưu ảnh',
					),
				),
				'de' => array(
					't_merge'      => '1. PDFs & Bilder zusammenfügen',
					't_split'      => '2. Seiten teilen, löschen & drehen',
					't_img'        => '3. PDF in Bilder (300 DPI)',
					't_comp'       => '4. PDF komprimieren & Metadaten',
					'priv_note'    => '100 % lokale Browser-Verarbeitung (DSGVO-sicher): Ihre Dokumente verlassen niemals Ihr Gerät.',
					'm_drop_t'     => 'Mehrere PDF- oder Bilddateien (JPG, PNG, WebP) hier ablegen oder auswählen',
					'm_drop_s'     => 'Reihenfolge per Pfeil ändern und lokal zu einer PDF-Datei verbinden.',
					'm_pnum'       => 'Seitenzahlen unten mittig einfügen (1 / N)',
					'm_run'        => 'Zusammenfügen & PDF speichern',
					'm_clear'      => 'Liste leeren',
					's_drop_t'     => 'PDF ablegen, um Seitenvorschauen auszuwählen, zu extrahieren oder um 90° zu drehen',
					's_range_ph'   => 'Bereich z. B. 1-3, 5',
					's_all'        => 'Alle wählen',
					's_none'       => 'Auswahl aufheben',
					's_rot'        => 'Auswahl 90° drehen',
					's_ext'        => 'Gewählte Seiten als neues PDF speichern',
					's_del'        => 'Gewählte Seiten löschen & Rest speichern',
					'i_drop_t'     => 'PDF auswählen, um jede Seite als hochauflösendes PNG oder JPG zu exportieren',
					'i_dpi_150'    => '150 DPI (Standard Web / E-Mail)',
					'i_dpi_300'    => '300 DPI (Druckqualität)',
					'i_dl_all'     => 'Alle Seiten herunterladen',
					'c_drop_t'     => 'PDF ablegen, um große Scan-Dateien zu verkleinern oder Metadaten zu entfernen',
					'c_m_scan'     => 'Scan-Komprimierung (150 DPI · Ideal für Behördenportale & E-Mail-Anhänge)',
					'c_m_strong'   => 'Maximale Verkleinerung (110 DPI · Kleinste Dateigröße)',
					'c_m_lossless' => 'Verlustfreie Metadaten-Bereinigung (Text bleibt zu 100 % markierbar)',
					'c_note'       => 'Hinweis: Die Scan-Komprimierung wandelt Seiten in kompakte Bildströme um. Nutzen Sie den verlustfreien Modus, wenn Text markierbar bleiben soll.',
					'c_run'        => 'Optimieren & PDF herunterladen',
					'js'           => array(
						'merge_empty' => 'Noch keine Dateien in der Liste.',
						'pages'       => 'Seiten',
						'page'        => 'Seite',
						'files'       => 'Dateien',
						'total'       => 'Gesamt',
						'selected'    => 'Ausgewählt',
						'processing'  => 'Lokale Verarbeitung...',
						'done'        => 'Fertig! Datei heruntergeladen',
						'download'    => 'Speichern',
					),
				),
				'fr' => array(
					't_merge'      => '1. Fusionner PDF & Images',
					't_split'      => '2. Diviser, Supprimer & Pivoter',
					't_img'        => '3. Convertir PDF en Images HD',
					't_comp'       => '4. Compresser & Nettoyer Métadonnées',
					'priv_note'    => 'Traitement 100 % local dans votre navigateur : aucun fichier confidentiel n’est envoyé vers un serveur.',
					'm_drop_t'     => 'Glissez vos fichiers PDF ou Images (JPG, PNG, WebP) ici ou cliquez pour parcourir',
					'm_drop_s'     => 'Réordonnez vos documents librement avant de les assembler en un seul PDF.',
					'm_pnum'       => 'Numéroter automatiquement les pages (1 / N)',
					'm_run'        => 'Fusionner & Télécharger le PDF',
					'm_clear'      => 'Vider la liste',
					's_drop_t'     => 'Déposez un PDF pour prévisualiser, extraire, supprimer ou pivoter des pages à 90°',
					's_range_ph'   => 'Plage ex. 1-3, 5',
					's_all'        => 'Tout sélectionner',
					's_none'       => 'Tout désélectionner',
					's_rot'        => 'Pivoter la sélection 90°',
					's_ext'        => 'Extraire la sélection en nouveau PDF',
					's_del'        => 'Supprimer la sélection & Enregistrer',
					'i_drop_t'     => 'Déposez un PDF pour exporter chaque page en image PNG ou JPG haute résolution',
					'i_dpi_150'    => '150 DPI (Standard Web / Partage)',
					'i_dpi_300'    => '300 DPI (Qualité impression)',
					'i_dl_all'     => 'Tout télécharger',
					'c_drop_t'     => 'Déposez un PDF pour réduire le poids d’un scan ou effacer les métadonnées cachées',
					'c_m_scan'     => 'Compression Scan équilibrée (150 DPI · Idéal portails administratifs & courriels)',
					'c_m_strong'   => 'Compression maximale (110 DPI · Poids minimal)',
					'c_m_lossless' => 'Suppression des métadonnées sans perte (Texte 100 % sélectionnable conservé)',
					'c_note'       => 'Note : La compression scan aplatie les pages en flux JPEG optimisés. Choisissez le mode sans perte pour conserver le texte sélectionnable.',
					'c_run'        => 'Optimiser & Télécharger le PDF',
					'js'           => array(
						'merge_empty' => 'Aucun fichier en attente. Glissez vos PDF ou images ci-dessus.',
						'pages'       => 'pages',
						'page'        => 'page',
						'files'       => 'fichiers',
						'total'       => 'Total',
						'selected'    => 'Sélection',
						'processing'  => 'Traitement local en cours...',
						'done'        => 'Terminé et téléchargé',
						'download'    => 'Enregistrer',
					),
				),
				'zh' => array(
					't_merge'      => '1. 合併 PDF 與圖片',
					't_split'      => '2. 分割、刪除與旋轉頁面',
					't_img'        => '3. PDF 轉高畫質圖片',
					't_comp'       => '4. 壓縮 PDF 與清除隱藏資訊',
					'priv_note'    => '100% 於瀏覽器本機記憶體內執行：您的合約、報表與掃描檔絕不上傳至任何外部伺服器。',
					'm_drop_t'     => '將多份 PDF 或圖片（JPG、PNG、WebP）拖曳至此，或點擊選取檔案',
					'm_drop_s'     => '可自由調整上下順序，一鍵合併為單一乾淨的 PDF 文件。',
					'm_pnum'       => '自動於頁尾加上頁碼 (1 / N)',
					'm_run'        => '合併並下載 PDF',
					'm_clear'      => '清空清單',
					's_drop_t'     => '選取 PDF 以預覽各頁縮圖、擷取指定頁碼、刪除多餘頁或旋轉 90°',
					's_range_ph'   => '輸入頁碼範圍 如 1-3, 5',
					's_all'        => '全選頁面',
					's_none'       => '取消全選',
					's_rot'        => '選取頁旋轉 90°',
					's_ext'        => '將選取頁面另存為新 PDF',
					's_del'        => '刪除選取頁面並儲存其餘頁',
					'i_drop_t'     => '選取 PDF 將每一頁匯出為高解析度 PNG 或 JPG 圖檔',
					'i_dpi_150'    => '150 DPI（標準傳檔／網頁用）',
					'i_dpi_300'    => '300 DPI（高畫質列印等級）',
					'i_dl_all'     => '一次下載全部圖片',
					'c_drop_t'     => '選取 PDF 以縮小掃描檔體積，或清除隱藏作者與軟體資訊（Metadata）',
					'c_m_scan'     => '掃描檔平衡壓縮（150 DPI · 適合政府機關線上申辦與信件附件限制）',
					'c_m_strong'   => '極限體積壓縮（110 DPI · 檔案最小）',
					'c_m_lossless' => '無損清除隱藏 Metadata（100% 保留可反白複製的向量文字）',
					'c_note'       => '提示：掃描壓縮模式會將頁面影像最佳化，可將 20 MB 掃描檔縮減至 1-2 MB；若需保留文字選取功能請選無損模式。',
					'c_run'        => '開始最佳化並下載 PDF',
					'js'           => array(
						'merge_empty' => '尚未加入檔案，請將 2 份以上的 PDF 或圖片拖曳至上方區塊。',
						'pages'       => '頁',
						'page'        => '頁',
						'files'       => '個檔案',
						'total'       => '總計',
						'selected'    => '已選取',
						'processing'  => '本機端處理中...',
						'done'        => '處理完成並已下載',
						'download'    => '儲存圖片',
					),
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" data-gwt-tool="pdf-toolkit" data-gwt-tabs data-pdf-i18n="<?php echo esc_attr( wp_json_encode( $l['js'] ) ); ?>">
			<div class="gwt-priv-strip">
				<span class="gwt-cve-pulse" aria-hidden="true"></span>
				<span><?php echo esc_html( $l['priv_note'] ); ?></span>
			</div>

			<div class="gwt-tabs" role="tablist">
				<button type="button" class="gwt-tab-btn is-active" data-gwt-tab-target="pdf-merge"><?php echo esc_html( $l['t_merge'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="pdf-split"><?php echo esc_html( $l['t_split'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="pdf-img"><?php echo esc_html( $l['t_img'] ); ?></button>
				<button type="button" class="gwt-tab-btn" data-gwt-tab-target="pdf-comp"><?php echo esc_html( $l['t_comp'] ); ?></button>
			</div>

			<!-- TAB 1: MERGE -->
			<div data-gwt-tab-pane="pdf-merge">
				<div class="gwt-pdf-drop" data-merge-drop>
					<input type="file" accept=".pdf,image/jpeg,image/png,image/webp" multiple hidden data-merge-input />
					<strong><?php echo esc_html( $l['m_drop_t'] ); ?></strong>
					<small><?php echo esc_html( $l['m_drop_s'] ); ?></small>
				</div>

				<div class="gwt-pdf-queue" data-merge-list></div>

				<div class="gwt-pdf-toolbar">
					<label class="gwt-check-label">
						<input type="checkbox" data-merge-pagenums />
						<span><?php echo esc_html( $l['m_pnum'] ); ?></span>
					</label>
					<div style="display:flex;align-items:center;gap:0.65rem;flex-wrap:wrap;">
						<span class="gwt-muted" data-merge-status style="font-size:0.84rem;"></span>
						<button type="button" class="gwt-btn gwt-btn-secondary" data-merge-clear><?php echo esc_html( $l['m_clear'] ); ?></button>
						<button type="button" class="gwt-btn gwt-btn-primary" data-merge-run disabled><?php echo esc_html( $l['m_run'] ); ?></button>
					</div>
				</div>
			</div>

			<!-- TAB 2: SPLIT & ROTATE -->
			<div data-gwt-tab-pane="pdf-split" hidden>
				<div class="gwt-pdf-drop" data-split-drop>
					<input type="file" accept=".pdf,application/pdf" hidden data-split-input />
					<strong><?php echo esc_html( $l['s_drop_t'] ); ?></strong>
				</div>

				<div data-split-workspace hidden style="margin-top:1rem;">
					<div class="gwt-pdf-toolbar" style="margin-bottom:0.9rem;">
						<strong data-split-info style="font-size:0.9rem;"></strong>
						<div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
							<input type="text" class="gwt-input" style="width:170px;padding:0.42rem 0.65rem;font-size:0.84rem;" data-split-range placeholder="<?php echo esc_attr( $l['s_range_ph'] ); ?>" />
							<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-split-sel-all><?php echo esc_html( $l['s_all'] ); ?></button>
							<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-split-sel-none><?php echo esc_html( $l['s_none'] ); ?></button>
							<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-split-rot-sel><?php echo esc_html( $l['s_rot'] ); ?></button>
						</div>
					</div>

					<div class="gwt-pdf-thumb-grid" data-split-grid></div>

					<div class="gwt-pdf-toolbar" style="margin-top:1rem;justify-content:flex-end;">
						<button type="button" class="gwt-btn gwt-btn-secondary" data-split-delete><?php echo esc_html( $l['s_del'] ); ?></button>
						<button type="button" class="gwt-btn gwt-btn-primary" data-split-extract><?php echo esc_html( $l['s_ext'] ); ?></button>
					</div>
				</div>
			</div>

			<!-- TAB 3: PDF TO HIGH-DPI IMAGES -->
			<div data-gwt-tab-pane="pdf-img" hidden>
				<div class="gwt-panel" style="margin-bottom:1rem;">
					<div class="gwt-dns-bar">
						<div class="gwt-field" style="margin:0;flex:1;">
							<label class="gwt-label">DPI</label>
							<select class="gwt-select" data-p2i-scale>
								<option value="2"><?php echo esc_html( $l['i_dpi_150'] ); ?></option>
								<option value="3.2"><?php echo esc_html( $l['i_dpi_300'] ); ?></option>
							</select>
						</div>
						<div class="gwt-field" style="margin:0;width:160px;">
							<label class="gwt-label">Format</label>
							<select class="gwt-select" data-p2i-fmt>
								<option value="png">PNG (Lossless)</option>
								<option value="jpg">JPG (Compact)</option>
							</select>
						</div>
						<button type="button" class="gwt-btn gwt-btn-primary" data-p2i-dlall hidden><?php echo esc_html( $l['i_dl_all'] ); ?></button>
					</div>
				</div>

				<div class="gwt-pdf-drop" data-p2i-drop>
					<input type="file" accept=".pdf,application/pdf" hidden data-p2i-input />
					<strong><?php echo esc_html( $l['i_drop_t'] ); ?></strong>
				</div>

				<div class="gwt-pdf-imggrid" data-p2i-grid></div>
			</div>

			<!-- TAB 4: COMPRESS & METADATA SCRUB -->
			<div data-gwt-tab-pane="pdf-comp" hidden>
				<div class="gwt-pdf-drop" data-comp-drop>
					<input type="file" accept=".pdf,application/pdf" hidden data-comp-input />
					<strong><?php echo esc_html( $l['c_drop_t'] ); ?></strong>
				</div>

				<div class="gwt-panel" data-comp-box hidden style="margin-top:1rem;">
					<div style="margin-bottom:0.85rem;font-weight:600;font-size:0.92rem;" data-comp-meta></div>
					<div class="gwt-field">
						<select class="gwt-select" data-comp-mode>
							<option value="scan"><?php echo esc_html( $l['c_m_scan'] ); ?></option>
							<option value="strong"><?php echo esc_html( $l['c_m_strong'] ); ?></option>
							<option value="lossless"><?php echo esc_html( $l['c_m_lossless'] ); ?></option>
						</select>
					</div>
					<p class="gwt-muted" style="font-size:0.83rem;margin:0 0 1rem;"><?php echo esc_html( $l['c_note'] ); ?></p>
					<div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
						<div data-comp-result style="font-size:0.92rem;color:var(--gwt-green);"></div>
						<button type="button" class="gwt-btn gwt-btn-primary" data-comp-run><?php echo esc_html( $l['c_run'] ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Tool 13: Local PDF & ID Card Cross-Line Watermark ("สำเนาถูกต้อง") + E-Signature Studio.
	 */
	private static function render_pdf_watermark_sign( $lang ) {
		$l = self::pick_lang(
			array(
				'th' => array(
					'priv_note'    => 'ปลอดภัยสูงสุดสำหรับบัตรประชาชนและสัญญา: รูปและไฟล์ PDF ประมวลผลในเครื่องคุณ 100% ไม่มีการส่งไฟล์ขึ้นเซิร์ฟเวอร์ใดๆ',
					'drop_t'       => 'คลิกเลือกไฟล์ PDF หรือรูปบัตรประชาชน (JPG, PNG, WebP) หรือลากมาวางที่นี่',
					'sec_wm'       => '1. ตั้งค่าข้อความประทับสำเนาถูกต้อง / ลายน้ำ',
					'presets'      => array(
						'สำเนาถูกต้อง ใช้สำหรับสมัครงานเท่านั้น',
						'สำเนาถูกต้อง ใช้สำหรับเปิดบัญชี/ยืนยันตัวตนเท่านั้น',
						'สำเนาถูกต้อง ใช้สำหรับติดต่อราชการเท่านั้น',
						'เอกสารลับ (Confidential) ห้ามเผยแพร่ซ้ำ',
					),
					'txt_lbl'      => 'ข้อความลายน้ำ (รองรับภาษาไทยสระไม่ลอย 100%)',
					'txt_def'      => 'สำเนาถูกต้อง ใช้สำหรับสมัครงานเท่านั้น',
					'date_chk'     => 'ประทับวันที่กำกับอัตโนมัติใต้ข้อความ',
					'style_lbl'    => 'รูปแบบการคาดลายน้ำ',
					'st_cross'     => 'เส้นคู่ขีดคร่อมสำเนาบัตร (มาตรฐานป้องกันมิจฉาชีพตัดต่อ)',
					'st_diag'      => 'ข้อความคาดเฉียงกลางหน้า (ไม่มีเส้นขีด)',
					'st_tiled'     => 'ลายน้ำตารางกระจายเต็มหน้าเอกสาร',
					'col_lbl'      => 'สีหมึกประทับ & ลายเซ็น',
					'c_blue'       => 'หมึกน้ำเงินปากกา',
					'c_red'        => 'หมึกแดงตราประทับ',
					'c_dark'       => 'หมึกดำเข้ม',
					'op_lbl'       => 'ความเข้มลายน้ำ (%)',
					'sz_lbl'       => 'ขนาดตัวอักษร',
					'ang_lbl'      => 'องศาความเอียง',
					'sec_sig'      => '2. วาดลายเซ็นอิเล็กทรอนิกส์ หรืออัปโหลดตราประทับ PNG พื้นใส',
					'sig_clear'    => 'ล้างลายเซ็น',
					'sig_up'       => 'ใช้ไฟล์รูป PNG พื้นใส',
					'sig_scale'    => 'ขนาดลายเซ็น (%)',
					'sig_pos_tip'  => 'ทิป: คลิกหรือลากเมาส์บนภาพตัวอย่างด้านขวาเพื่อวางตำแหน่งลายเซ็นได้ทันที',
					'sig_target'   => 'หน้าที่ต้องการแปะลายเซ็น (สำหรับ PDF หลายหน้า)',
					'tg_all'       => 'ประทับทุกหน้า',
					'tg_last'      => 'เฉพาะหน้าสุดท้าย',
					'tg_first'     => 'เฉพาะหน้าแรก',
					'prev_title'   => 'ตัวอย่างเอกสารแบบเรียลไทม์',
					'dl_pdf'       => 'ดาวน์โหลดเป็นไฟล์ PDF',
					'dl_png'       => 'ดาวน์โหลดเป็นรูป PNG',
					'js'           => array(
						'sample_title' => 'ตัวอย่างเอกสาร / สำเนาบัตรประชาชน (ทำในเครื่อง 100%)',
						'sample_hint'  => 'ลากไฟล์ PDF หรือรูปถ่ายบัตรของคุณมาวางด้านซ้ายเพื่อแทนที่ตัวอย่างนี้',
						'date_prefix'  => 'วันที่ ',
						'processing'   => 'กำลังสร้างไฟล์ในเครื่อง...',
						'done'         => 'บันทึกไฟล์เรียบร้อยแล้ว',
					),
				),
				'en' => array(
					'priv_note'    => 'Zero-Upload ID & Contract Protection: Your PDF or ID scan never leaves your browser memory.',
					'drop_t'       => 'Drop a PDF or ID Card Image (JPG, PNG, WebP) here, or click to select',
					'sec_wm'       => '1. Verification Watermark & Anti-Tamper Cross-Lines',
					'presets'      => array(
						'VERIFIED COPY · FOR KYC VERIFICATION ONLY',
						'FOR JOB APPLICATION USE ONLY · DO NOT REUSE',
						'CONFIDENTIAL · INTERNAL REVIEW ONLY',
						'DRAFT DOCUMENT · NOT FOR DISTRIBUTION',
					),
					'txt_lbl'      => 'Watermark Text',
					'txt_def'      => 'VERIFIED COPY · FOR KYC VERIFICATION ONLY',
					'date_chk'     => 'Include current date stamp automatically',
					'style_lbl'    => 'Watermark Layout',
					'st_cross'     => 'Dual Parallel Cross-Lines (Anti-Tamper ID Standard)',
					'st_diag'      => 'Single Center Diagonal Stamp',
					'st_tiled'     => 'Repeated Tiled Grid Across Page',
					'col_lbl'      => 'Ink Color',
					'c_blue'       => 'Pen Blue',
					'c_red'        => 'Stamp Red',
					'c_dark'       => 'Charcoal Black',
					'op_lbl'       => 'Opacity (%)',
					'sz_lbl'       => 'Font Size',
					'ang_lbl'      => 'Rotation Angle',
					'sec_sig'      => '2. Draw E-Signature or Load Transparent PNG Seal',
					'sig_clear'    => 'Clear Pad',
					'sig_up'       => 'Load Transparent PNG',
					'sig_scale'    => 'Signature Size (%)',
					'sig_pos_tip'  => 'Tip: Click or drag directly on the live document preview to place your signature.',
					'sig_target'   => 'Apply Signature To (Multi-Page PDF)',
					'tg_all'       => 'Every Page',
					'tg_last'      => 'Last Page Only',
					'tg_first'     => 'First Page Only',
					'prev_title'   => 'Live Document Preview',
					'dl_pdf'       => 'Download Signed PDF',
					'dl_png'       => 'Download PNG Image',
					'js'           => array(
						'sample_title' => 'SAMPLE DOCUMENT / ID SCAN PREVIEW (100% LOCAL)',
						'sample_hint'  => 'Drop your real PDF or ID image to replace this preview',
						'date_prefix'  => 'Date: ',
						'processing'   => 'Generating file locally...',
						'done'         => 'Saved cleanly!',
					),
				),
				'vi' => array(
					'priv_note'    => 'An toàn tuyệt đối cho CCCD & Hợp đồng: Tệp được xử lý 100% trong bộ nhớ trình duyệt, không gửi lên bất kỳ máy chủ nào.',
					'drop_t'       => 'Chọn file PDF hoặc ảnh chụp CCCD/Hộ chiếu (JPG, PNG, WebP)',
					'sec_wm'       => '1. Nội dung đóng dấu bản sao / Hình mờ bảo vệ',
					'presets'      => array(
						'BẢN SAO CHỈ DÙNG ĐỂ ỨNG TUYỂN VIỆC LÀM',
						'CHỈ DÙNG ĐỂ XÁC MINH TÀI KHOẢN · KHÔNG SỬ DỤNG MỤC ĐÍCH KHÁC',
						'TÀI LIỆU NỘI BỘ · CẤM SAO CHÉP',
					),
					'txt_lbl'      => 'Dòng chữ đóng dấu (Hỗ trợ tiếng Việt chuẩn dấu)',
					'txt_def'      => 'CHỈ DÙNG ĐỂ XÁC MINH HỒ SƠ · KHÔNG DÙNG MỤC ĐÍCH KHÁC',
					'date_chk'     => 'Tự động chèn ngày tháng hiện tại',
					'style_lbl'    => 'Kiểu đóng dấu',
					'st_cross'     => 'Hai vạch kẻ chéo song song (Chống cắt ghép CCCD)',
					'st_diag'      => 'Chữ chéo giữa trang',
					'st_tiled'     => 'Lặp lại dạng lưới toàn trang',
					'col_lbl'      => 'Màu mực & chữ ký',
					'c_blue'       => 'Xanh bút bi',
					'c_red'        => 'Đỏ con dấu',
					'c_dark'       => 'Đen đậm',
					'op_lbl'       => 'Độ đậm (%)',
					'sz_lbl'       => 'Cỡ chữ',
					'ang_lbl'      => 'Góc nghiêng',
					'sec_sig'      => '2. Ký tên điện tử hoặc tải ảnh con dấu PNG nền trong',
					'sig_clear'    => 'Xóa chữ ký',
					'sig_up'       => 'Tải ảnh PNG',
					'sig_scale'    => 'Kích thước chữ ký (%)',
					'sig_pos_tip'  => 'Mẹo: Nhấp hoặc kéo trực tiếp trên khung xem trước bên phải để đặt vị trí chữ ký.',
					'sig_target'   => 'Áp dụng chữ ký cho',
					'tg_all'       => 'Tất cả các trang',
					'tg_last'      => 'Chỉ trang cuối',
					'tg_first'     => 'Chỉ trang đầu',
					'prev_title'   => 'Xem trước trực tiếp',
					'dl_pdf'       => 'Tải xuống file PDF',
					'dl_png'       => 'Tải xuống ảnh PNG',
					'js'           => array(
						'sample_title' => 'XEM TRƯỚC GIẤY TỜ / CCCD MẪU (100% TẠI MÁY)',
						'sample_hint'  => 'Tải tệp PDF hoặc ảnh giấy tờ thật của bạn để thay thế bản mẫu này',
						'date_prefix'  => 'Ngày: ',
						'processing'   => 'Đang xuất tệp cục bộ...',
						'done'         => 'Đã tải xuống thành công!',
					),
				),
				'de' => array(
					'priv_note'    => 'Maximaler Ausweis- & Vertragsdatenschutz: PDFs und Ausweiskopien werden zu 100 % lokal im Browser verarbeitet.',
					'drop_t'       => 'PDF oder Ausweisbild (JPG, PNG, WebP) hier ablegen oder klicken',
					'sec_wm'       => '1. Kopierschutz-Wasserzeichen konfigurieren',
					'presets'      => array(
						'KOPIE · NUR ZUR IDENTITÄTSPRÜFUNG BESTIMMT',
						'NUR FÜR BEWERBUNGSZWECKE · KEINE WEITERGABE',
						'VERTRAULICH · NUR FÜR DEN INTERNEN GEBRAUCH',
					),
					'txt_lbl'      => 'Wasserzeichen-Text',
					'txt_def'      => 'KOPIE · NUR ZUR IDENTITÄTSPRÜFUNG BESTIMMT',
					'date_chk'     => 'Aktuelles Tagesdatum automatisch einfügen',
					'style_lbl'    => 'Stil',
					'st_cross'     => 'Doppelte Prüflinien quer (Ausweisschutz-Standard)',
					'st_diag'      => 'Diagonales Einzel-Wasserzeichen',
					'st_tiled'     => 'Gekacheltes Raster über die gesamte Seite',
					'col_lbl'      => 'Stift- & Stempelfarbe',
					'c_blue'       => 'Unterschriftenblau',
					'c_red'        => 'Stempelrot',
					'c_dark'       => 'Tiefschwarz',
					'op_lbl'       => 'Deckkraft (%)',
					'sz_lbl'       => 'Schriftgröße',
					'ang_lbl'      => 'Winkel',
					'sec_sig'      => '2. Unterschrift zeichnen oder transparentes PNG-Siegel laden',
					'sig_clear'    => 'Löschen',
					'sig_up'       => 'PNG laden',
					'sig_scale'    => 'Unterschrift-Größe (%)',
					'sig_pos_tip'  => 'Tipp: Klicken oder ziehen Sie direkt auf der Vorschau rechts, um die Unterschrift zu platzieren.',
					'sig_target'   => 'Unterschrift einfügen auf',
					'tg_all'       => 'Allen Seiten',
					'tg_last'      => 'Nur letzte Seite',
					'tg_first'     => 'Nur erste Seite',
					'prev_title'   => 'Live-Dokumentvorschau',
					'dl_pdf'       => 'Als PDF speichern',
					'dl_png'       => 'Als PNG-Bild speichern',
					'js'           => array(
						'sample_title' => 'DOKUMENT- / AUSWEISVORSCHAU (100 % LOKAL)',
						'sample_hint'  => 'Legen Sie Ihr eigenes PDF oder Bild ab, um diese Vorschau zu ersetzen',
						'date_prefix'  => 'Datum: ',
						'processing'   => 'PDF wird lokal erstellt...',
						'done'         => 'Erfolgreich gespeichert!',
					),
				),
				'fr' => array(
					'priv_note'    => 'Protection maximale CNI & Contrats : traitement 100 % local dans la mémoire du navigateur, zéro envoi réseau.',
					'drop_t'       => 'Déposez un PDF ou une photo de pièce d’identité (JPG, PNG, WebP)',
					'sec_wm'       => '1. Texte du filigrane anti-usurpation',
					'presets'      => array(
						'COPIE CERTIFIÉE · UNIQUEMENT POUR DOSSIER DE LOCATION',
						'UNIQUEMENT POUR VÉRIFICATION D’IDENTITÉ',
						'CONFIDENTIEL · NE PAS DIFFUSER',
					),
					'txt_lbl'      => 'Texte du filigrane',
					'txt_def'      => 'COPIE · UNIQUEMENT POUR VÉRIFICATION D’IDENTITÉ',
					'date_chk'     => 'Ajouter automatiquement la date du jour',
					'style_lbl'    => 'Disposition',
					'st_cross'     => 'Doubles traits parallèles (Protection CNI recommandée)',
					'st_diag'      => 'Tampon diagonal centré',
					'st_tiled'     => 'Mosaïque répétée sur toute la page',
					'col_lbl'      => 'Couleur d’encre',
					'c_blue'       => 'Bleu stylo',
					'c_red'        => 'Rouge tampon',
					'c_dark'       => 'Noir',
					'op_lbl'       => 'Opacité (%)',
					'sz_lbl'       => 'Taille du texte',
					'ang_lbl'      => 'Angle',
					'sec_sig'      => '2. Dessiner votre signature ou charger un cachet PNG transparent',
					'sig_clear'    => 'Effacer',
					'sig_up'       => 'Charger PNG',
					'sig_scale'    => 'Taille signature (%)',
					'sig_pos_tip'  => 'Astuce : Cliquez ou glissez directement sur l’aperçu à droite pour positionner la signature.',
					'sig_target'   => 'Pages à signer',
					'tg_all'       => 'Toutes les pages',
					'tg_last'      => 'Dernière page uniquement',
					'tg_first'     => 'Première page uniquement',
					'prev_title'   => 'Aperçu en direct',
					'dl_pdf'       => 'Télécharger en PDF',
					'dl_png'       => 'Télécharger en PNG',
					'js'           => array(
						'sample_title' => 'APERÇU PIÈCE D’IDENTITÉ / PDF (100 % LOCAL)',
						'sample_hint'  => 'Importez votre PDF ou image pour remplacer cet aperçu',
						'date_prefix'  => 'Date : ',
						'processing'   => 'Génération locale en cours...',
						'done'         => 'Fichier enregistré !',
					),
				),
				'zh' => array(
					'priv_note'    => '身分證影本與合約最高安全防護：檔案 100% 在您的本機瀏覽器內處理，絕不上傳至任何外部伺服器。',
					'drop_t'       => '點擊選取 PDF 或身分證／證件照片（JPG、PNG、WebP），或直接拖曳至此',
					'sec_wm'       => '1. 防盜用浮水印內容與雙線樣式',
					'presets'      => array(
						'本影本僅供申辦門號業務使用 他用無效',
						'僅供金融開戶身分核驗使用 再製無效',
						'僅供求職報到人事建檔使用 他用無效',
						'機密文件 嚴禁外流翻印',
					),
					'txt_lbl'      => '浮水印文字（完美支援繁體中文排版）',
					'txt_def'      => '本影本僅供身分核驗申辦使用 他用無效',
					'date_chk'     => '自動於文字下方押上今日日期',
					'style_lbl'    => '浮水印樣式',
					'st_cross'     => '雙平行斜線防偽印記（防修圖塗改標準格式）',
					'st_diag'      => '單行斜向置中印記',
					'st_tiled'     => '滿版重複網格浮水印',
					'col_lbl'      => '印泥與簽名墨色',
					'c_blue'       => '原子筆藍',
					'c_red'        => '印章朱紅',
					'c_dark'       => '深碳黑',
					'op_lbl'       => '透明度 (%)',
					'sz_lbl'       => '字體大小',
					'ang_lbl'      => '傾斜角度',
					'sec_sig'      => '2. 手寫電子簽名或載入透明背景 PNG 公司章',
					'sig_clear'    => '清除重簽',
					'sig_up'       => '載入透明 PNG 章',
					'sig_scale'    => '簽名縮放比例 (%)',
					'sig_pos_tip'  => '小技巧：可直接在右側預覽畫面上點擊或拖曳滑鼠，即時移動簽名位置。',
					'sig_target'   => '簽名套用頁數（多頁 PDF）',
					'tg_all'       => '套用全部頁面',
					'tg_last'      => '僅最後一頁',
					'tg_first'     => '僅第一頁',
					'prev_title'   => '即時證件／文件預覽',
					'dl_pdf'       => '下載防偽簽名 PDF',
					'dl_png'       => '下載 PNG 圖檔',
					'js'           => array(
						'sample_title' => '證件影本 ／ 合約文件即時預覽（100% 本機處理）',
						'sample_hint'  => '請於左側選取您的真實 PDF 或證件照片以取代此範例畫面',
						'date_prefix'  => '日期：',
						'processing'   => '正在本機產生檔案...',
						'done'         => '已安全下載！',
					),
				),
			),
			$lang
		);

		ob_start();
		?>
		<div class="gwt-app not-prose" data-gwt-tool="pdf-watermark-sign" data-wm-i18n="<?php echo esc_attr( wp_json_encode( $l['js'] ) ); ?>">
			<div class="gwt-priv-strip">
				<span class="gwt-cve-pulse" aria-hidden="true"></span>
				<span><?php echo esc_html( $l['priv_note'] ); ?></span>
			</div>

			<div class="gwt-pdf-drop" data-wm-drop style="margin-bottom:1.15rem;">
				<input type="file" accept=".pdf,image/jpeg,image/png,image/webp" hidden data-wm-file />
				<strong><?php echo esc_html( $l['drop_t'] ); ?></strong>
				<small data-wm-fileinfo></small>
			</div>

			<div class="gwt-wm-layout">
				<div class="gwt-wm-controls">
					<div class="gwt-panel" style="margin-bottom:1rem;">
						<h3 class="gwt-wm-h3"><?php echo esc_html( $l['sec_wm'] ); ?></h3>
						<div class="gwt-preset-row" style="margin-bottom:0.75rem;">
							<?php foreach ( $l['presets'] as $pr ) : ?>
								<button type="button" class="gwt-preset-chip" data-wm-preset="<?php echo esc_attr( $pr ); ?>"><?php echo esc_html( $pr ); ?></button>
							<?php endforeach; ?>
						</div>

						<div class="gwt-field">
							<label class="gwt-label"><?php echo esc_html( $l['txt_lbl'] ); ?></label>
							<input type="text" class="gwt-input" data-wm-text value="<?php echo esc_attr( $l['txt_def'] ); ?>" />
						</div>

						<label class="gwt-check-label" style="margin-bottom:0.85rem;">
							<input type="checkbox" data-wm-date checked />
							<span><?php echo esc_html( $l['date_chk'] ); ?></span>
						</label>

						<div class="gwt-field">
							<label class="gwt-label"><?php echo esc_html( $l['style_lbl'] ); ?></label>
							<select class="gwt-select" data-wm-style>
								<option value="crosslines"><?php echo esc_html( $l['st_cross'] ); ?></option>
								<option value="diagonal"><?php echo esc_html( $l['st_diag'] ); ?></option>
								<option value="tiled"><?php echo esc_html( $l['st_tiled'] ); ?></option>
							</select>
						</div>

						<div class="gwt-field">
							<label class="gwt-label"><?php echo esc_html( $l['col_lbl'] ); ?></label>
							<div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
								<button type="button" class="gwt-preset-chip is-active" data-wm-color="#1d4ed8"><?php echo esc_html( $l['c_blue'] ); ?></button>
								<button type="button" class="gwt-preset-chip" data-wm-color="#dc2626"><?php echo esc_html( $l['c_red'] ); ?></button>
								<button type="button" class="gwt-preset-chip" data-wm-color="#111827"><?php echo esc_html( $l['c_dark'] ); ?></button>
							</div>
						</div>

						<div class="gwt-wm-sliders">
							<div class="gwt-field" style="margin:0;">
								<label class="gwt-label"><?php echo esc_html( $l['op_lbl'] ); ?></label>
								<input type="range" class="gwt-range" min="15" max="90" value="56" data-wm-opacity />
							</div>
							<div class="gwt-field" style="margin:0;">
								<label class="gwt-label"><?php echo esc_html( $l['sz_lbl'] ); ?></label>
								<input type="range" class="gwt-range" min="14" max="48" value="25" data-wm-size />
							</div>
							<div class="gwt-field" style="margin:0;">
								<label class="gwt-label"><?php echo esc_html( $l['ang_lbl'] ); ?></label>
								<input type="range" class="gwt-range" min="-60" max="60" value="-26" data-wm-angle />
							</div>
						</div>
					</div>

					<div class="gwt-panel">
						<div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.65rem;flex-wrap:wrap;">
							<h3 class="gwt-wm-h3" style="margin:0;"><?php echo esc_html( $l['sec_sig'] ); ?></h3>
							<div style="display:flex;gap:0.4rem;">
								<label class="gwt-btn gwt-btn-secondary gwt-btn-sm" style="cursor:pointer;margin:0;">
									<span><?php echo esc_html( $l['sig_up'] ); ?></span>
									<input type="file" accept="image/png,image/webp,image/jpeg" hidden data-wm-sigupload />
								</label>
								<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-wm-sigclear><?php echo esc_html( $l['sig_clear'] ); ?></button>
							</div>
						</div>

						<canvas class="gwt-wm-sigpad" width="520" height="150" data-wm-sigpad></canvas>
						<small class="gwt-muted" style="display:block;margin:0.45rem 0 0.75rem;"><?php echo esc_html( $l['sig_pos_tip'] ); ?></small>

						<div class="gwt-wm-sliders">
							<div class="gwt-field" style="margin:0;">
								<label class="gwt-label"><?php echo esc_html( $l['sig_scale'] ); ?></label>
								<input type="range" class="gwt-range" min="10" max="55" value="24" data-wm-sigscale />
							</div>
							<div class="gwt-field" style="margin:0;">
								<label class="gwt-label"><?php echo esc_html( $l['sig_target'] ); ?></label>
								<select class="gwt-select" data-wm-sigtarget>
									<option value="all"><?php echo esc_html( $l['tg_all'] ); ?></option>
									<option value="last"><?php echo esc_html( $l['tg_last'] ); ?></option>
									<option value="first"><?php echo esc_html( $l['tg_first'] ); ?></option>
								</select>
							</div>
						</div>
						<input type="hidden" data-wm-sigx value="74" />
						<input type="hidden" data-wm-sigy value="80" />
					</div>
				</div>

				<div class="gwt-wm-preview-col">
					<div class="gwt-panel gwt-wm-preview-card">
						<div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;margin-bottom:0.75rem;flex-wrap:wrap;">
							<strong><?php echo esc_html( $l['prev_title'] ); ?></strong>
							<span class="gwt-muted" data-wm-status style="font-size:0.82rem;"></span>
						</div>
						<div class="gwt-wm-canvas-wrap">
							<canvas data-wm-preview></canvas>
						</div>
						<div style="display:flex;gap:0.65rem;margin-top:0.95rem;flex-wrap:wrap;">
							<button type="button" class="gwt-btn gwt-btn-primary" style="flex:1;" data-wm-dl-pdf><?php echo esc_html( $l['dl_pdf'] ); ?></button>
							<button type="button" class="gwt-btn gwt-btn-secondary" data-wm-dl-png><?php echo esc_html( $l['dl_png'] ); ?></button>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
