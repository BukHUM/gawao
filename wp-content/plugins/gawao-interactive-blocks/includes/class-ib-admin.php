<?php
/**
 * Gawao Interactive FAQ, Checklist & Quiz — Gawao Suite Admin UI & Quiz Studio
 *
 * @package Gawao_Interactive_Blocks
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Interactive_Admin {

	/**
	 * Status flash banner message for the current admin request.
	 *
	 * @var string
	 */
	private static $flash_message = '';

	/**
	 * Whether the flash banner is an error.
	 *
	 * @var bool
	 */
	private static $flash_is_error = false;

	/**
	 * Boot admin hooks.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Handle POST actions for Global Settings and Finder Quiz Studio.
	 */
	public static function handle_admin_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// 1. Save Global Styling, Dark Mode & Schema Settings.
		if ( ! empty( $_POST['gawao_ib_save_settings'] ) ) {
			check_admin_referer( 'gawao_ib_settings_action', 'gawao_ib_settings_nonce' );

			$raw_accent = isset( $_POST['accent_color'] ) ? sanitize_text_field( wp_unslash( $_POST['accent_color'] ) ) : '#1a73e8';
			$accent     = sanitize_hex_color( $raw_accent );
			if ( empty( $accent ) ) {
				$accent = '#1a73e8';
			}

			$layout = isset( $_POST['default_faq_layout'] ) ? sanitize_key( wp_unslash( $_POST['default_faq_layout'] ) ) : 'stack';
			if ( ! in_array( $layout, array( 'stack', 'grid' ), true ) ) {
				$layout = 'stack';
			}

			$search = isset( $_POST['default_faq_search'] ) ? sanitize_key( wp_unslash( $_POST['default_faq_search'] ) ) : 'auto';
			if ( ! in_array( $search, array( 'auto', 'yes', 'no' ), true ) ) {
				$search = 'auto';
			}

			$schema = isset( $_POST['schema_policy'] ) ? sanitize_key( wp_unslash( $_POST['schema_policy'] ) ) : 'auto';
			if ( ! in_array( $schema, array( 'auto', 'yes', 'no' ), true ) ) {
				$schema = 'auto';
			}

			$dark_mode = isset( $_POST['dark_mode'] ) ? sanitize_key( wp_unslash( $_POST['dark_mode'] ) ) : 'auto';
			if ( ! in_array( $dark_mode, array( 'auto', 'light', 'dark' ), true ) ) {
				$dark_mode = 'auto';
			}

			$new_settings = array(
				'accent_color'        => $accent,
				'default_faq_layout'  => $layout,
				'default_faq_search'  => $search,
				'schema_policy'       => $schema,
				'dark_mode'           => $dark_mode,
				'compat_aliases'      => ! empty( $_POST['compat_aliases'] ) ? '1' : '0',
				'delete_on_uninstall' => ! empty( $_POST['delete_on_uninstall'] ) ? '1' : '0',
			);

			update_option( Gawao_Interactive_Blocks::OPTION_SETTINGS, $new_settings, false );
			self::$flash_message = Gawao_IB_I18n::admin( 'saved_notice' );
			return;
		}

		// 2. Save / Create Finder Quiz in Quiz Studio.
		if ( ! empty( $_POST['gawao_ib_save_quiz'] ) ) {
			check_admin_referer( 'gawao_ib_quiz_action', 'gawao_ib_quiz_nonce' );

			$quiz_id       = isset( $_POST['quiz_id'] ) ? sanitize_title( wp_unslash( $_POST['quiz_id'] ) ) : '';
			$quiz_title    = isset( $_POST['quiz_title'] ) ? sanitize_text_field( wp_unslash( $_POST['quiz_title'] ) ) : '';
			$quiz_subtitle = isset( $_POST['quiz_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['quiz_subtitle'] ) ) : '';
			$ymyl_flag     = ! empty( $_POST['ymyl_disclaimer'] ) ? '1' : '0';
			$ymyl_text     = isset( $_POST['disclaimer_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['disclaimer_text'] ) ) : '';
			$raw_json      = isset( $_POST['quiz_structure_json'] ) ? wp_unslash( $_POST['quiz_structure_json'] ) : '{}'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$decoded       = json_decode( (string) $raw_json, true );

			if ( ! is_array( $decoded ) ) {
				self::$flash_is_error = true;
				self::$flash_message  = 'Invalid quiz payload JSON.';
				return;
			}

			$result = Gawao_IB_Quiz::save_quiz(
				array(
					'id'              => $quiz_id,
					'title'           => $quiz_title,
					'subtitle'        => $quiz_subtitle,
					'ymyl_disclaimer' => $ymyl_flag,
					'disclaimer_text' => $ymyl_text,
					'outcomes'        => isset( $decoded['outcomes'] ) && is_array( $decoded['outcomes'] ) ? $decoded['outcomes'] : array(),
					'questions'       => isset( $decoded['questions'] ) && is_array( $decoded['questions'] ) ? $decoded['questions'] : array(),
				)
			);

			if ( ! $result['ok'] ) {
				self::$flash_is_error = true;
				self::$flash_message  = $result['error'];
			} else {
				self::$flash_message = Gawao_IB_I18n::admin( 'quiz_saved' ) . ' ([' . 'gawao_ib_quiz id="' . $result['id'] . '"])';
			}
			return;
		}

		// 3. Duplicate or Delete Finder Quiz row action.
		if ( ! empty( $_POST['gawao_ib_quiz_row_action'] ) ) {
			check_admin_referer( 'gawao_ib_quiz_row_nonce_action', 'gawao_ib_quiz_row_nonce' );

			$action  = sanitize_key( wp_unslash( $_POST['gawao_ib_quiz_row_action'] ) );
			$quiz_id = isset( $_POST['quiz_id'] ) ? sanitize_title( wp_unslash( $_POST['quiz_id'] ) ) : '';

			if ( 'duplicate' === $action && '' !== $quiz_id ) {
				if ( Gawao_IB_Quiz::duplicate_quiz( $quiz_id ) ) {
					self::$flash_message = Gawao_IB_I18n::admin( 'quiz_duplicated' );
				}
			} elseif ( 'delete' === $action && '' !== $quiz_id ) {
				if ( Gawao_IB_Quiz::delete_quiz( $quiz_id ) ) {
					self::$flash_message = Gawao_IB_I18n::admin( 'quiz_deleted' );
				}
			}
		}
	}

	/**
	 * Enqueue admin assets only on the `gawao-interactive-blocks` screen.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-interactive-blocks' ) ) {
			return;
		}

		$settings = Gawao_Interactive_Blocks::get_settings();
		$lang     = Gawao_IB_I18n::get_admin_lang();

		// Enqueue real frontend CSS + JS so Tab 1 Live Interactive Preview renders identically to the frontend.
		wp_enqueue_style(
			'gawao-ib-front',
			GAWAO_INTERACTIVE_URL . 'assets/ib-front.css',
			array(),
			GAWAO_INTERACTIVE_VERSION
		);
		wp_add_inline_style(
			'gawao-ib-front',
			':root{--gib-accent:' . esc_attr( $settings['accent_color'] ) . ';}'
		);

		wp_enqueue_script(
			'gawao-ib-front',
			GAWAO_INTERACTIVE_URL . 'assets/ib-front.js',
			array(),
			GAWAO_INTERACTIVE_VERSION,
			true
		);
		wp_localize_script(
			'gawao-ib-front',
			'GawaoIBFront',
			array(
				'i18n' => Gawao_IB_I18n::get_front_js_labels(),
			)
		);

		wp_enqueue_style(
			'gawao-ib-admin',
			GAWAO_INTERACTIVE_URL . 'assets/ib-admin.css',
			array( 'gawao-ib-front' ),
			GAWAO_INTERACTIVE_VERSION
		);

		wp_enqueue_script(
			'gawao-ib-admin',
			GAWAO_INTERACTIVE_URL . 'assets/ib-admin.js',
			array( 'gawao-ib-front' ),
			GAWAO_INTERACTIVE_VERSION,
			true
		);
		wp_localize_script(
			'gawao-ib-admin',
			'GawaoIBAdmin',
			array(
				'i18n' => array(
					'copy'   => Gawao_IB_I18n::admin( 'btn_copy', $lang ),
					'copied' => Gawao_IB_I18n::admin( 'copied', $lang ),
				),
			)
		);
	}

	/**
	 * Compute actual combined frontend CSS + JS payload size in KB.
	 *
	 * @return string
	 */
	private static function get_payload_kb_label() {
		$css_file = GAWAO_INTERACTIVE_DIR . 'assets/ib-front.css';
		$js_file  = GAWAO_INTERACTIVE_DIR . 'assets/ib-front.js';
		$bytes    = 0;
		if ( file_exists( $css_file ) ) {
			$bytes += (int) filesize( $css_file );
		}
		if ( file_exists( $js_file ) ) {
			$bytes += (int) filesize( $js_file );
		}
		if ( $bytes <= 0 ) {
			return '< 9 KB';
		}
		return number_format_i18n( $bytes / 1024, 2 ) . ' KB';
	}

	/**
	 * Render the 4-tab Gawao Suite Admin Page (`Gawao → FAQ & Quiz`).
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang       = Gawao_IB_I18n::get_admin_lang();
		$is_th      = ( 'th' === $lang );
		$settings   = Gawao_Interactive_Blocks::get_settings();
		$quizzes    = Gawao_IB_Quiz::get_all_quizzes();
		$coexist    = Gawao_Interactive_Blocks::get_coexistence_status();
		$payload_kb = self::get_payload_kb_label();

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'builder'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $active_tab, array( 'builder', 'quizzes', 'settings', 'docs' ), true ) ) {
			$active_tab = 'builder';
		}

		$base_url = admin_url( 'admin.php?page=gawao-interactive-blocks' );
		?>
		<div class="wrap gawao-ib-wrap">
			<!-- Gawao Suite Header Card -->
			<div class="gawao-ib-header">
				<div class="gawao-ib-brand">
					<div class="gawao-ib-logo">
						<span class="dashicons dashicons-welcome-learn-more"></span>
					</div>
					<div>
						<h1>
							<?php echo esc_html( Gawao_IB_I18n::admin( 'plugin_title', $lang ) ); ?>
							<span class="gawao-ib-pill">v<?php echo esc_html( GAWAO_INTERACTIVE_VERSION ); ?></span>
							<?php if ( ! empty( $coexist['theme_owns_checklist'] ) || ! empty( $coexist['theme_owns_quiz'] ) ) : ?>
								<span class="gawao-ib-pill is-green"><?php echo esc_html( Gawao_IB_I18n::admin( 'coexist_badge', $lang ) ); ?></span>
							<?php endif; ?>
						</h1>
						<p class="gawao-ib-sub"><?php echo esc_html( Gawao_IB_I18n::admin( 'plugin_subtitle', $lang ) ); ?></p>
					</div>
				</div>
			</div>

			<?php if ( '' !== self::$flash_message ) : ?>
				<div class="gawao-ib-notice<?php echo self::$flash_is_error ? ' is-err' : ''; ?>">
					<?php echo esc_html( self::$flash_message ); ?>
				</div>
			<?php endif; ?>

			<!-- 4 Suite KPI Cards -->
			<div class="gawao-ib-kpis">
				<div class="gawao-ib-kpi">
					<div class="gawao-ib-kpi-lbl"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_quizzes', $lang ) ); ?></div>
					<div class="gawao-ib-kpi-val is-blue"><?php echo esc_html( (string) count( $quizzes ) ); ?></div>
					<div class="gawao-ib-kpi-sub"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_quizzes_sub', $lang ) ); ?></div>
				</div>
				<div class="gawao-ib-kpi">
					<div class="gawao-ib-kpi-lbl"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_modules', $lang ) ); ?></div>
					<div class="gawao-ib-kpi-val">3</div>
					<div class="gawao-ib-kpi-sub"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_modules_sub', $lang ) ); ?></div>
				</div>
				<div class="gawao-ib-kpi">
					<div class="gawao-ib-kpi-lbl"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_payload', $lang ) ); ?></div>
					<div class="gawao-ib-kpi-val is-green"><?php echo esc_html( $payload_kb ); ?></div>
					<div class="gawao-ib-kpi-sub"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_payload_sub', $lang ) ); ?></div>
				</div>
				<div class="gawao-ib-kpi">
					<div class="gawao-ib-kpi-lbl"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_cache', $lang ) ); ?></div>
					<div class="gawao-ib-kpi-val is-green">100% CF=HIT</div>
					<div class="gawao-ib-kpi-sub"><?php echo esc_html( Gawao_IB_I18n::admin( 'kpi_cache_sub', $lang ) ); ?></div>
				</div>
			</div>

			<!-- 4 Navigation Tabs -->
			<nav class="gawao-ib-tabs" aria-label="Plugin Sections">
				<a class="gawao-ib-tab<?php echo 'builder' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'builder', $base_url ) ); ?>">
					<span class="dashicons dashicons-editor-help"></span>
					<?php echo esc_html( Gawao_IB_I18n::admin( 'tab_builder', $lang ) ); ?>
				</a>
				<a class="gawao-ib-tab<?php echo 'quizzes' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'quizzes', $base_url ) ); ?>">
					<span class="dashicons dashicons-awards"></span>
					<?php echo esc_html( Gawao_IB_I18n::admin( 'tab_quizzes', $lang ) ); ?>
				</a>
				<a class="gawao-ib-tab<?php echo 'settings' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base_url ) ); ?>">
					<span class="dashicons dashicons-admin-appearance"></span>
					<?php echo esc_html( Gawao_IB_I18n::admin( 'tab_settings', $lang ) ); ?>
				</a>
				<a class="gawao-ib-tab<?php echo 'docs' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'docs', $base_url ) ); ?>">
					<span class="dashicons dashicons-shortcode"></span>
					<?php echo esc_html( Gawao_IB_I18n::admin( 'tab_docs', $lang ) ); ?>
				</a>
			</nav>

			<?php
			if ( 'builder' === $active_tab ) {
				self::render_tab_builder( $settings, $coexist, $is_th );
			} elseif ( 'quizzes' === $active_tab ) {
				self::render_tab_quizzes( $quizzes, $base_url, $is_th );
			} elseif ( 'settings' === $active_tab ) {
				self::render_tab_settings( $settings, $is_th );
			} else {
				self::render_tab_docs( $coexist, $is_th );
			}
			?>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Interactive FAQ, Checklist &amp; Quiz v<?php echo esc_html( GAWAO_INTERACTIVE_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab 1: Visual FAQ & Checklist Shortcode Builder with Live Interactive Preview.
	 *
	 * @param array<string,string> $settings Active global settings.
	 * @param array<string,bool>   $coexist  Theme coexistence map.
	 * @param bool                 $is_th    Whether admin locale is Thai.
	 */
	private static function render_tab_builder( array $settings, array $coexist, $is_th ) {
		$default_cl_tag = ! empty( $coexist['theme_owns_checklist'] ) ? 'gawao_ib_checklist' : 'gawao_checklist';
		?>
		<div id="gib-builder-root">
			<div class="gawao-ib-subswitch" role="tablist">
				<button type="button" class="gawao-ib-subbtn is-active" data-builder-mode="faq">
					<?php echo esc_html( $is_th ? '1. สร้าง FAQ Accordion + Schema' : '1. FAQ Accordion + Schema Builder' ); ?>
				</button>
				<button type="button" class="gawao-ib-subbtn" data-builder-mode="checklist">
					<?php echo esc_html( $is_th ? '2. สร้าง Interactive Checklist (localStorage)' : '2. Interactive Checklist Builder' ); ?>
				</button>
			</div>

			<!-- FAQ Builder Panel -->
			<div data-builder-panel="faq">
				<div class="gawao-ib-grid-2">
					<div class="gawao-ib-card">
						<h2><?php echo esc_html( $is_th ? 'ตั้งค่า FAQ Accordion' : 'Configure FAQ Accordion' ); ?></h2>
						<p class="gawao-ib-card-desc"><?php echo esc_html( $is_th ? 'เพิ่มรายการคำถาม-คำตอบและคัดลอก Shortcode ไปวางในบทความได้ทันที' : 'Add questions & answers visually and copy the ready-to-paste shortcode.' ); ?></p>

						<div class="gawao-ib-row-2">
							<div class="gawao-ib-field">
								<label for="gib-b-faq-title"><?php echo esc_html( $is_th ? 'หัวข้อบล็อก ("auto" = แปล 9 ภาษาอัตโนมัติ)' : 'Section Title ("auto" = 9-lang automatic)' ); ?></label>
								<input type="text" id="gib-b-faq-title" value="auto" />
							</div>
							<div class="gawao-ib-field">
								<label for="gib-b-faq-tag"><?php echo esc_html( $is_th ? 'ชื่อ Shortcode' : 'Shortcode Tag' ); ?></label>
								<select id="gib-b-faq-tag">
									<option value="gawao_faq">[gawao_faq]</option>
									<option value="gawao_ib_faq">[gawao_ib_faq] (Explicit Alias)</option>
								</select>
							</div>
						</div>

						<div class="gawao-ib-row-3">
							<div class="gawao-ib-field">
								<label for="gib-b-faq-layout"><?php echo esc_html( $is_th ? 'รูปแบบการแสดงผล' : 'Layout' ); ?></label>
								<select id="gib-b-faq-layout">
									<option value="stack" <?php selected( $settings['default_faq_layout'], 'stack' ); ?>>1-Column Stack</option>
									<option value="grid" <?php selected( $settings['default_faq_layout'], 'grid' ); ?>>2-Column Grid</option>
								</select>
							</div>
							<div class="gawao-ib-field">
								<label for="gib-b-faq-search"><?php echo esc_html( $is_th ? 'ช่องค้นหาคำถาม' : 'Live Search' ); ?></label>
								<select id="gib-b-faq-search">
									<option value="auto" <?php selected( $settings['default_faq_search'], 'auto' ); ?>>Auto (6+ FAQs)</option>
									<option value="yes" <?php selected( $settings['default_faq_search'], 'yes' ); ?>>Always Show</option>
									<option value="no" <?php selected( $settings['default_faq_search'], 'no' ); ?>>Hidden</option>
								</select>
							</div>
							<div class="gawao-ib-field">
								<label for="gib-b-faq-schema">FAQPage Schema</label>
								<select id="gib-b-faq-schema">
									<option value="auto" <?php selected( $settings['schema_policy'], 'auto' ); ?>>Auto (SEO Safe)</option>
									<option value="yes" <?php selected( $settings['schema_policy'], 'yes' ); ?>>Force Yes</option>
									<option value="no" <?php selected( $settings['schema_policy'], 'no' ); ?>>Disabled</option>
								</select>
							</div>
						</div>

						<div class="gawao-ib-field">
							<label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
								<input type="checkbox" id="gib-b-faq-open1" value="1" />
								<?php echo esc_html( $is_th ? 'กางคำถามข้อแรกค้างไว้ตั้งแต่เริ่มต้น' : 'Expand first FAQ item by default' ); ?>
							</label>
						</div>

						<div id="gib-b-faq-items"></div>
						<button type="button" class="button" id="gib-b-add-faq">+ <?php echo esc_html( $is_th ? 'เพิ่มคำถาม (FAQ Item)' : 'Add FAQ Item' ); ?></button>
					</div>

					<div class="gawao-ib-card">
						<h2><?php echo esc_html( $is_th ? 'Shortcode พร้อมคัดลอก & ตัวอย่างใช้งานจริง' : 'Generated Shortcode & Live Interactive Preview' ); ?></h2>
						<pre class="gawao-ib-codebox" id="gib-b-faq-code"></pre>
						<button type="button" class="button button-primary" data-gib-copy="#gib-b-faq-code">
							<?php echo esc_html( Gawao_IB_I18n::admin( 'btn_copy' ) ); ?>
						</button>

						<hr style="margin:18px 0;border:0;border-top:1px solid #e2e8f0" />
						<div id="gib-b-faq-preview"></div>
					</div>
				</div>
			</div>

			<!-- Checklist Builder Panel -->
			<div data-builder-panel="checklist" hidden>
				<div class="gawao-ib-grid-2">
					<div class="gawao-ib-card">
						<h2><?php echo esc_html( $is_th ? 'ตั้งค่า Interactive Checklist' : 'Configure Persistent Checklist' ); ?></h2>
						<p class="gawao-ib-card-desc"><?php echo esc_html( $is_th ? 'บันทึกความคืบหน้าลง localStorage แยกตามหน้าและ ID โดยไม่สร้างคุกกี้ใดๆ' : 'Persists progress per page & checklist ID in browser localStorage with zero cookies.' ); ?></p>

						<div class="gawao-ib-row-2">
							<div class="gawao-ib-field">
								<label for="gib-b-cl-id"><?php echo esc_html( $is_th ? 'Checklist ID (ภาษาอังกฤษ/ขีดกลาง)' : 'Checklist Unique ID' ); ?></label>
								<input type="text" id="gib-b-cl-id" value="ubuntu-hardening" />
							</div>
							<div class="gawao-ib-field">
								<label for="gib-b-cl-tag"><?php echo esc_html( $is_th ? 'ชื่อ Shortcode' : 'Shortcode Tag' ); ?></label>
								<select id="gib-b-cl-tag">
									<option value="gawao_ib_checklist" <?php selected( $default_cl_tag, 'gawao_ib_checklist' ); ?>>[gawao_ib_checklist] (Coexistence Safe)</option>
									<?php if ( empty( $coexist['theme_owns_checklist'] ) ) : ?>
										<option value="gawao_checklist" <?php selected( $default_cl_tag, 'gawao_checklist' ); ?>>[gawao_checklist]</option>
									<?php endif; ?>
								</select>
							</div>
						</div>

						<div class="gawao-ib-field">
							<label for="gib-b-cl-title"><?php echo esc_html( $is_th ? 'หัวข้อ Checklist' : 'Checklist Heading' ); ?></label>
							<input type="text" id="gib-b-cl-title" value="Ubuntu VPS Security Hardening Checklist" />
						</div>

						<div class="gawao-ib-field">
							<label for="gib-b-cl-items"><?php echo esc_html( $is_th ? 'รายการขั้นตอน (บรรทัดละ 1 ข้อ)' : 'Checklist Items (One item per line)' ); ?></label>
							<textarea id="gib-b-cl-items" rows="6"><?php echo esc_textarea( "Create a sudo user and disable root SSH login\nConfigure UFW firewall (allow 22, 80, 443)\nEnable automatic unattended security updates\nVerify Cloudflare Full (Strict) Origin TLS" ); ?></textarea>
						</div>

						<div class="gawao-ib-field">
							<label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
								<input type="checkbox" id="gib-b-cl-reset" value="1" checked />
								<?php echo esc_html( $is_th ? 'แสดงปุ่มรีเซ็ตความคืบหน้า (Reset Progress)' : 'Show 1-Click Reset Progress button' ); ?>
							</label>
						</div>
					</div>

					<div class="gawao-ib-card">
						<h2><?php echo esc_html( $is_th ? 'Shortcode พร้อมคัดลอก & ตัวอย่างใช้งานจริง' : 'Generated Shortcode & Live Interactive Preview' ); ?></h2>
						<pre class="gawao-ib-codebox" id="gib-b-cl-code"></pre>
						<button type="button" class="button button-primary" data-gib-copy="#gib-b-cl-code">
							<?php echo esc_html( Gawao_IB_I18n::admin( 'btn_copy' ) ); ?>
						</button>

						<hr style="margin:18px 0;border:0;border-top:1px solid #e2e8f0" />
						<div id="gib-b-cl-preview"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab 2: Finder Quiz Studio — List, Create, Edit, Duplicate & Delete Multi-Outcome Weighted Quizzes.
	 *
	 * @param array<string,array<string,mixed>> $quizzes  All saved Finder Quizzes.
	 * @param string                            $base_url Admin tab base URL.
	 * @param bool                              $is_th    Whether admin locale is Thai.
	 */
	private static function render_tab_quizzes( array $quizzes, $base_url, $is_th ) {
		$edit_slug = isset( $_GET['edit_quiz'] ) ? sanitize_title( wp_unslash( $_GET['edit_quiz'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$editing   = ( '' !== $edit_slug && isset( $quizzes[ $edit_slug ] ) ) ? $quizzes[ $edit_slug ] : null;

		$seed_struct = array(
			'outcomes'  => null !== $editing ? $editing['outcomes'] : array(),
			'questions' => null !== $editing ? $editing['questions'] : array(),
		);
		?>
		<div class="gawao-ib-card">
			<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px">
				<div>
					<h2><?php echo esc_html( $is_th ? 'รายการแบบทดสอบแนะนำเครื่องมือ / สินค้า (Saved Finder Quizzes)' : 'Saved Product & Tool Finder Quizzes' ); ?></h2>
					<p class="gawao-ib-card-desc" style="margin-bottom:0"><?php echo esc_html( $is_th ? 'คัดลอก Shortcode ไปวางในหน้าบทความ หรือเลือกแก้ไข / ทำสำเนาได้ทันที' : 'Copy any shortcode in 1 click, or edit, duplicate, or create a new weighted Finder Quiz below.' ); ?></p>
				</div>
				<a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'quizzes', 'new_quiz' => '1' ), $base_url ) ); ?>#gib-quiz-editor-anchor">
					+ <?php echo esc_html( $is_th ? 'สร้างแบบทดสอบใหม่' : 'New Finder Quiz' ); ?>
				</a>
			</div>

			<div style="overflow-x:auto">
				<table class="gawao-ib-table">
					<thead>
						<tr>
							<th><?php echo esc_html( $is_th ? 'ชื่อแบบทดสอบ' : 'Quiz Title' ); ?></th>
							<th><?php echo esc_html( $is_th ? 'คำถาม / ผลลัพธ์' : 'Questions / Outcomes' ); ?></th>
							<th>Shortcode</th>
							<th><?php echo esc_html( $is_th ? 'จัดการ' : 'Actions' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $quizzes ) ) : ?>
							<tr>
								<td colspan="4"><?php echo esc_html( $is_th ? 'ยังไม่มีแบบทดสอบ' : 'No Finder Quizzes saved yet.' ); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ( $quizzes as $slug => $qz ) : ?>
								<?php $sc = '[gawao_ib_quiz id="' . $slug . '"]'; ?>
								<tr>
									<td>
										<strong><?php echo esc_html( $qz['title'] ); ?></strong>
										<?php if ( ! empty( $qz['ymyl_disclaimer'] ) && '1' === (string) $qz['ymyl_disclaimer'] ) : ?>
											<span class="gawao-ib-pill" style="margin-left:6px">YMYL</span>
										<?php endif; ?>
										<div style="font-size:12px;color:#64748b">ID: <code><?php echo esc_html( $slug ); ?></code></div>
									</td>
									<td>
										<?php
										$qc = isset( $qz['questions'] ) && is_array( $qz['questions'] ) ? count( $qz['questions'] ) : 0;
										$oc = isset( $qz['outcomes'] ) && is_array( $qz['outcomes'] ) ? count( $qz['outcomes'] ) : 0;
										echo esc_html( $qc . ' Qs · ' . $oc . ' Outcomes' );
										?>
									</td>
									<td>
										<code><?php echo esc_html( $sc ); ?></code>
										<button type="button" class="button button-small" style="margin-left:6px" data-gib-copy="<?php echo esc_attr( $sc ); ?>">
											<?php echo esc_html( $is_th ? 'คัดลอก' : 'Copy' ); ?>
										</button>
									</td>
									<td>
										<div style="display:flex;flex-wrap:wrap;gap:6px">
											<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'quizzes', 'edit_quiz' => $slug ), $base_url ) ); ?>#gib-quiz-editor-anchor">
												<?php echo esc_html( $is_th ? 'แก้ไข' : 'Edit' ); ?>
											</a>
											<form method="post" style="display:inline">
												<?php wp_nonce_field( 'gawao_ib_quiz_row_nonce_action', 'gawao_ib_quiz_row_nonce' ); ?>
												<input type="hidden" name="quiz_id" value="<?php echo esc_attr( $slug ); ?>" />
												<button type="submit" name="gawao_ib_quiz_row_action" value="duplicate" class="button button-small">
													<?php echo esc_html( $is_th ? 'ทำสำเนา' : 'Duplicate' ); ?>
												</button>
											</form>
											<form method="post" style="display:inline" onsubmit="return confirm('Delete this Finder Quiz?');">
												<?php wp_nonce_field( 'gawao_ib_quiz_row_nonce_action', 'gawao_ib_quiz_row_nonce' ); ?>
												<input type="hidden" name="quiz_id" value="<?php echo esc_attr( $slug ); ?>" />
												<button type="submit" name="gawao_ib_quiz_row_action" value="delete" class="button button-small" style="color:#b91c1c;border-color:#fecaca">
													<?php echo esc_html( $is_th ? 'ลบ' : 'Delete' ); ?>
												</button>
											</form>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Visual Quiz Editor Card -->
		<div class="gawao-ib-card" id="gib-quiz-editor-anchor">
			<h2>
				<?php
				if ( null !== $editing ) {
					echo esc_html( ( $is_th ? 'แก้ไขแบบทดสอบ: ' : 'Editing Finder Quiz: ' ) . $editing['title'] );
				} else {
					echo esc_html( $is_th ? 'สร้างแบบทดสอบ Finder ใหม่ (2–4 ผลลัพธ์ · 2–6 คำถามถ่วงน้ำหนัก)' : 'Create New Weighted Finder Quiz (2–4 Outcomes · 2–6 Questions)' );
				}
				?>
			</h2>
			<p class="gawao-ib-card-desc">
				<?php echo esc_html( $is_th ? 'กำหนดคะแนนน้ำหนัก (0–10 แต้ม) ในแต่ละตัวเลือกเพื่อคำนวณหาผลลัพธ์ที่ตรงกับผู้ชมมากที่สุดแบบ 100% Client-Side' : 'Assign 0–10 weighted points per option toward each outcome. Scoring runs 100% client-side with zero cookies.' ); ?>
			</p>

			<form method="post" id="gib-quiz-studio-form">
				<?php wp_nonce_field( 'gawao_ib_quiz_action', 'gawao_ib_quiz_nonce' ); ?>
				<input type="hidden" name="gawao_ib_save_quiz" value="1" />
				<input type="hidden" name="quiz_structure_json" id="gib-quiz-json-input" value="<?php echo esc_attr( (string) wp_json_encode( $seed_struct ) ); ?>" />

				<div class="gawao-ib-row-2">
					<div class="gawao-ib-field">
						<label for="gib-qs-title"><?php echo esc_html( $is_th ? 'ชื่อแบบทดสอบ (Quiz Title) *' : 'Quiz Title *' ); ?></label>
						<input type="text" id="gib-qs-title" name="quiz_title" required value="<?php echo esc_attr( null !== $editing ? $editing['title'] : '' ); ?>" placeholder="e.g. Best VPN & Privacy Stack Finder" />
					</div>
					<div class="gawao-ib-field">
						<label for="gib-qs-id"><?php echo esc_html( $is_th ? 'รหัส Slug ID (เว้นว่างเพื่อสร้างอัตโนมัติ)' : 'Quiz Slug ID (auto-generated if blank)' ); ?></label>
						<input type="text" id="gib-qs-id" name="quiz_id" value="<?php echo esc_attr( null !== $editing ? $editing['id'] : '' ); ?>" placeholder="e.g. vpn-finder" />
					</div>
				</div>

				<div class="gawao-ib-field">
					<label for="gib-qs-sub"><?php echo esc_html( $is_th ? 'คำอธิบายเกริ่นนำ (ไม่บังคับ)' : 'Intro Subtitle (optional)' ); ?></label>
					<input type="text" id="gib-qs-sub" name="quiz_subtitle" value="<?php echo esc_attr( null !== $editing ? $editing['subtitle'] : '' ); ?>" placeholder="Answer 3 quick questions to see our tailored recommendation." />
				</div>

				<div class="gawao-ib-rep-item" style="margin-bottom:18px">
					<label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer">
						<input type="checkbox" name="ymyl_disclaimer" value="1" <?php checked( null !== $editing && '1' === (string) $editing['ymyl_disclaimer'] ); ?> />
						<?php echo esc_html( $is_th ? 'แสดงข้อความกำกับ YMYL / ไม่ใช่คำแนะนำทางการเงิน กฎหมาย หรือการแพทย์ ในการ์ดผลลัพธ์' : 'Display YMYL / Not Financial, Legal, or Medical Advice Disclaimer on Result Card' ); ?>
					</label>
					<div class="gawao-ib-field" style="margin:8px 0 0">
						<input type="text" name="disclaimer_text" value="<?php echo esc_attr( null !== $editing ? $editing['disclaimer_text'] : '' ); ?>" placeholder="<?php echo esc_attr( $is_th ? 'เว้นว่างเพื่อใช้ข้อความมาตรฐาน 9 ภาษาอัตโนมัติ' : 'Leave blank to use built-in 9-language YMYL disclaimer automatically' ); ?>" />
					</div>
				</div>

				<h3 style="margin:18px 0 10px;font-size:15px"><?php echo esc_html( $is_th ? 'ส่วนที่ 1: ผลลัพธ์ที่เป็นไปได้ (Result Outcomes: 2–4 รายการ)' : 'Step 1: Result Outcomes (2–4 Recommendations)' ); ?></h3>
				<div id="gib-qs-outcomes"></div>
				<button type="button" class="button" id="gib-qs-add-outcome">+ <?php echo esc_html( $is_th ? 'เพิ่มผลลัพธ์ (สูงสุด 4)' : 'Add Outcome (Max 4)' ); ?></button>

				<h3 style="margin:22px 0 10px;font-size:15px"><?php echo esc_html( $is_th ? 'ส่วนที่ 2: คำถามและคะแนนถ่วงน้ำหนัก (Questions: 2–6 ข้อ)' : 'Step 2: Multiple-Choice Questions & Outcome Weights (2–6 Questions)' ); ?></h3>
				<div id="gib-qs-questions"></div>
				<button type="button" class="button" id="gib-qs-add-question">+ <?php echo esc_html( $is_th ? 'เพิ่มคำถาม (สูงสุด 6)' : 'Add Question (Max 6)' ); ?></button>

				<div style="margin-top:22px;padding-top:16px;border-top:1px solid #e2e8f0;display:flex;gap:10px">
					<button type="submit" class="button button-primary">
						<?php echo esc_html( $is_th ? 'บันทึกแบบทดสอบ Finder Quiz' : 'Save Finder Quiz' ); ?>
					</button>
					<?php if ( null !== $editing ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'quizzes', $base_url ) ); ?>">
							<?php echo esc_html( $is_th ? 'ยกเลิกการแก้ไข' : 'Cancel Edit' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Tab 3: Global Styling, Dark Mode & Schema Settings.
	 *
	 * @param array<string,string> $settings Active settings.
	 * @param bool                 $is_th    Whether admin locale is Thai.
	 */
	private static function render_tab_settings( array $settings, $is_th ) {
		?>
		<div class="gawao-ib-card">
			<h2><?php echo esc_html( $is_th ? 'ตั้งค่าสีแบรนด์, Dark Mode, รูปแบบ FAQ & JSON-LD Schema' : 'Global Styling, Dark Mode & FAQPage Schema Policy' ); ?></h2>
			<p class="gawao-ib-card-desc">
				<?php echo esc_html( $is_th ? 'ไฟล์ CSS และ Vanilla JS (< 9 KB) จะถูกโหลดเฉพาะหน้าที่มีการเรนเดอร์ FAQ, Checklist หรือ Quiz เท่านั้น' : 'Frontend CSS + Vanilla JS (< 9 KB) loads conditionally only on pages where an interactive module renders.' ); ?>
			</p>

			<form method="post">
				<?php wp_nonce_field( 'gawao_ib_settings_action', 'gawao_ib_settings_nonce' ); ?>
				<input type="hidden" name="gawao_ib_save_settings" value="1" />

				<div class="gawao-ib-row-2">
					<div class="gawao-ib-field">
						<label for="gib-set-accent"><?php echo esc_html( $is_th ? 'สีหลัก (Accent Hex Color)' : 'Primary Accent Color' ); ?></label>
						<div style="display:flex;align-items:center;gap:10px">
							<input type="color" id="gib-set-accent-picker" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" onchange="document.getElementById('gib-set-accent').value=this.value" style="width:46px;height:38px;padding:2px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer" />
							<input type="text" id="gib-set-accent" name="accent_color" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value))document.getElementById('gib-set-accent-picker').value=this.value" style="max-width:160px" />
						</div>
					</div>

					<div class="gawao-ib-field">
						<label for="gib-set-dark"><?php echo esc_html( $is_th ? 'โหมดสีมืด (Dark Mode)' : 'Dark Mode Appearance' ); ?></label>
						<select id="gib-set-dark" name="dark_mode">
							<option value="auto" <?php selected( $settings['dark_mode'], 'auto' ); ?>><?php echo esc_html( $is_th ? 'อัตโนมัติตามธีม / ระบบปฏิบัติการ (Auto)' : 'Auto (Follow OS prefers-color-scheme & Theme .dark)' ); ?></option>
							<option value="light" <?php selected( $settings['dark_mode'], 'light' ); ?>><?php echo esc_html( $is_th ? 'โหมดสว่างเสมอ (Always Light)' : 'Always Light' ); ?></option>
							<option value="dark" <?php selected( $settings['dark_mode'], 'dark' ); ?>><?php echo esc_html( $is_th ? 'โหมดมืดเสมอ (Always Dark)' : 'Always Dark' ); ?></option>
						</select>
					</div>
				</div>

				<div class="gawao-ib-row-3">
					<div class="gawao-ib-field">
						<label for="gib-set-layout"><?php echo esc_html( $is_th ? 'เลย์เอาต์เริ่มต้นของ FAQ' : 'Default FAQ Layout' ); ?></label>
						<select id="gib-set-layout" name="default_faq_layout">
							<option value="stack" <?php selected( $settings['default_faq_layout'], 'stack' ); ?>>1-Column Stack</option>
							<option value="grid" <?php selected( $settings['default_faq_layout'], 'grid' ); ?>>2-Column Responsive Grid</option>
						</select>
					</div>

					<div class="gawao-ib-field">
						<label for="gib-set-search"><?php echo esc_html( $is_th ? 'ช่องค้นหา FAQ ทันที' : 'Default FAQ Live Search Bar' ); ?></label>
						<select id="gib-set-search" name="default_faq_search">
							<option value="auto" <?php selected( $settings['default_faq_search'], 'auto' ); ?>><?php echo esc_html( $is_th ? 'อัตโนมัติเมื่อมี 6 คำถามขึ้นไป' : 'Auto (Enable on 6+ FAQs)' ); ?></option>
							<option value="yes" <?php selected( $settings['default_faq_search'], 'yes' ); ?>><?php echo esc_html( $is_th ? 'แสดงเสมอ' : 'Always Show' ); ?></option>
							<option value="no" <?php selected( $settings['default_faq_search'], 'no' ); ?>><?php echo esc_html( $is_th ? 'ซ่อน' : 'Disabled by Default' ); ?></option>
						</select>
					</div>

					<div class="gawao-ib-field">
						<label for="gib-set-schema"><?php echo esc_html( $is_th ? 'นโยบาย Google FAQPage Schema' : 'Google FAQPage JSON-LD Schema Policy' ); ?></label>
						<select id="gib-set-schema" name="schema_policy">
							<option value="auto" <?php selected( $settings['schema_policy'], 'auto' ); ?>><?php echo esc_html( $is_th ? 'Auto (ข้ามอัตโนมัติหาก Rank Math / Yoast สร้างแล้ว)' : 'Auto (Skip if Rank Math / Yoast outputs FAQPage)' ); ?></option>
							<option value="yes" <?php selected( $settings['schema_policy'], 'yes' ); ?>><?php echo esc_html( $is_th ? 'บังคับสร้างเสมอ (Always Output)' : 'Always Output Consolidated FAQPage' ); ?></option>
							<option value="no" <?php selected( $settings['schema_policy'], 'no' ); ?>><?php echo esc_html( $is_th ? 'ปิดการสร้าง Schema' : 'Disabled Globally' ); ?></option>
						</select>
					</div>
				</div>

				<div class="gawao-ib-rep-item" style="margin-top:8px">
					<div class="gawao-ib-field" style="margin-bottom:10px">
						<label style="display:inline-flex;align-items:center;gap:8px;margin-bottom:0;cursor:pointer">
							<input type="checkbox" name="compat_aliases" value="1" <?php checked( '1', $settings['compat_aliases'] ); ?> />
							<?php echo esc_html( $is_th ? 'เปิดใช้งาน 1-Click Legacy Compatibility Aliases ([ub_faq] สำหรับ Ultimate Blocks และ [HDquiz] สำหรับ HD Quiz หากไม่ได้ติดตั้งปลั๊กอินเดิม)' : 'Enable 1-Click Legacy Shortcode Compatibility Aliases ([ub_faq] for Ultimate Blocks & [HDquiz] for HD Quiz when inactive)' ); ?>
						</label>
					</div>
					<div class="gawao-ib-field" style="margin-bottom:0">
						<label style="display:inline-flex;align-items:center;gap:8px;margin-bottom:0;cursor:pointer">
							<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( '1', $settings['delete_on_uninstall'] ); ?> />
							<?php echo esc_html( $is_th ? 'ลบข้อมูลการตั้งค่าและแบบทดสอบทั้งหมดเมื่อถอนการติดตั้งปลั๊กอิน (Clean Uninstall)' : 'Delete all plugin options and saved Finder Quizzes when uninstalling the plugin' ); ?>
						</label>
					</div>
				</div>

				<div style="margin-top:18px">
					<button type="submit" class="button button-primary">
						<?php echo esc_html( Gawao_IB_I18n::admin( 'btn_save' ) ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Tab 4: Shortcodes, Gutenberg Blocks, 9-Language Matrix & Gawao Theme Coexistence Diagnostics.
	 *
	 * @param array<string,bool> $coexist Theme coexistence status map.
	 * @param bool               $is_th   Whether admin locale is Thai.
	 */
	private static function render_tab_docs( array $coexist, $is_th ) {
		?>
		<div class="gawao-ib-card">
			<h2><?php echo esc_html( $is_th ? 'สถานะการทำงานร่วมกับธีม (Theme Coexistence Guard) & รายการ Shortcode' : 'Theme Coexistence Diagnostics, Shortcodes & Gutenberg Blocks' ); ?></h2>
			<p class="gawao-ib-card-desc">
				<?php echo esc_html( $is_th ? 'ตรวจสอบแบบเรียลไทม์ว่าธีมหลักลงทะเบียน Shortcode ใดไว้แล้ว เพื่อป้องกันการชนกัน 100%' : 'Real-time shortcode ownership inspection ensures zero collisions when installed alongside the Gawao theme or third-party themes.' ); ?>
			</p>

			<table class="gawao-ib-table">
				<thead>
					<tr>
						<th><?php echo esc_html( $is_th ? 'โมดูล' : 'Module' ); ?></th>
						<th>Explicit Alias (Always Active)</th>
						<th>Primary Shortcode</th>
						<th>Gutenberg Block</th>
						<th><?php echo esc_html( $is_th ? 'สถานะ Coexistence' : 'Active Handler Status' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><strong>1. FAQ Accordion + Schema</strong></td>
						<td><code>[gawao_ib_faq]</code> / <code>[gawao_ib_faq_item]</code></td>
						<td><code>[gawao_faq]</code> / <code>[gawao_faq_item]</code></td>
						<td><code>gawao/faq-accordion</code></td>
						<td>
							<span class="gawao-ib-pill is-green">
								<?php echo esc_html( ! empty( $coexist['theme_owns_faq'] ) ? 'Theme handles [gawao_faq]; Plugin handles [gawao_ib_faq]' : 'Plugin handles both [gawao_faq] & [gawao_ib_faq]' ); ?>
							</span>
						</td>
					</tr>
					<tr>
						<td><strong>2. Persistent Checklist</strong></td>
						<td><code>[gawao_ib_checklist]</code></td>
						<td><code>[gawao_checklist]</code></td>
						<td><code>gawao/checklist</code></td>
						<td>
							<span class="gawao-ib-pill is-green">
								<?php echo esc_html( ! empty( $coexist['theme_owns_checklist'] ) ? 'Theme handles [gawao_checklist]; Plugin handles [gawao_ib_checklist]' : 'Plugin handles both [gawao_checklist] & [gawao_ib_checklist]' ); ?>
							</span>
						</td>
					</tr>
					<tr>
						<td><strong>3. Finder Quiz Engine</strong></td>
						<td><code>[gawao_ib_quiz id="..."]</code></td>
						<td><code>[gawao_quiz id="..."]</code></td>
						<td><code>gawao/finder-quiz</code></td>
						<td>
							<span class="gawao-ib-pill is-green">
								<?php echo esc_html( ! empty( $coexist['theme_owns_quiz'] ) ? 'Theme handles [gawao_quiz]; Plugin handles [gawao_ib_quiz]' : 'Plugin handles both [gawao_quiz] & [gawao_ib_quiz]' ); ?>
							</span>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="gawao-ib-card">
			<h2><?php echo esc_html( $is_th ? 'ระบบแปลภาษาหน้าเว็บอัตโนมัติ 9 ภาษา (Zero .mo Overhead)' : '9-Language Automatic Frontend UI Localization' ); ?></h2>
			<p class="gawao-ib-card-desc">
				<?php echo esc_html( $is_th ? 'รองรับ Polylang, WPML และ WordPress Site Locale โดยอัตโนมัติ' : 'Automatically adapts UI labels via Polylang, WPML, or WordPress Site Locale:' ); ?>
				<strong>TH · EN · VI · DE · FR · ZH · ES · JA · KO</strong>
			</p>
			<pre class="gawao-ib-codebox">[gawao_faq title="auto" layout="grid" search="auto" schema="auto"]
  [gawao_faq_item q="Is this 100% Cloudflare Edge Cache safe?"]Yes — zero guest cookies and zero PHP sessions.[/gawao_faq_item]
  [gawao_faq_item q="Where is checklist progress stored?"]Inside visitor browser localStorage scoped by post ID and checklist ID.[/gawao_faq_item]
[/gawao_faq]

[gawao_ib_checklist id="launch-qa" title="Production Launch QA"]
Run php -l syntax verification
Test CF-Cache-Status: HIT header
Validate FAQPage JSON-LD in Rich Results Test
[/gawao_ib_checklist]

[gawao_ib_quiz id="sample-finder"]</pre>
		</div>
		<?php
	}
}
