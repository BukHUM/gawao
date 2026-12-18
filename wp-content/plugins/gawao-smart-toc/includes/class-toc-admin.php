<?php
/**
 * Gawao Smart TOC & Reading Progress — Gawao Suite Admin UI, Live Preview, Meta Box & AJAX Migration
 *
 * @package Gawao_Smart_TOC
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_TOC_Admin {

	/**
	 * Whether settings were saved during the current request.
	 *
	 * @var bool
	 */
	private static $just_saved = false;

	/**
	 * Active tab slug after form submission.
	 *
	 * @var string
	 */
	private static $saved_tab = 'general';

	/**
	 * Boot admin hooks.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( __CLASS__, 'handle_settings_post' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_post_meta' ), 10, 2 );
		add_action( 'wp_ajax_gawao_toc_migrate', array( __CLASS__, 'ajax_run_migration' ) );
	}

	/**
	 * Process and sanitize settings form submission.
	 */
	public static function handle_settings_post() {
		if ( empty( $_POST['gawao_smart_toc_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gawao_smart_toc_save', 'gawao_smart_toc_nonce' );

		$tab = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( $_POST['active_tab'] ) ) : 'general';
		if ( ! in_array( $tab, array( 'general', 'appearance', 'migration' ), true ) ) {
			$tab = 'general';
		}
		self::$saved_tab = $tab;

		$public_pts = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_pts['attachment'] );

		$raw_pts     = isset( $_POST['enabled_post_types'] ) && is_array( $_POST['enabled_post_types'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['enabled_post_types'] ) )
			: array();
		$enabled_pts = array();
		foreach ( $raw_pts as $pt ) {
			if ( isset( $public_pts[ $pt ] ) ) {
				$enabled_pts[] = $pt;
			}
		}

		$raw_levels = isset( $_POST['heading_levels'] ) && is_array( $_POST['heading_levels'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['heading_levels'] ) )
			: array();
		$levels     = array();
		foreach ( $raw_levels as $lvl ) {
			if ( in_array( $lvl, array( 'h2', 'h3', 'h4' ), true ) ) {
				$levels[] = $lvl;
			}
		}
		if ( empty( $levels ) ) {
			$levels = array( 'h2', 'h3' );
		}

		$min_headings = isset( $_POST['min_headings'] ) ? absint( wp_unslash( $_POST['min_headings'] ) ) : 3;
		$min_headings = max( 1, min( 20, $min_headings ) );

		$title_mode = isset( $_POST['title_mode'] ) ? sanitize_key( wp_unslash( $_POST['title_mode'] ) ) : 'auto';
		if ( ! in_array( $title_mode, array( 'auto', 'custom' ), true ) ) {
			$title_mode = 'auto';
		}

		$custom_title = isset( $_POST['custom_title'] )
			? sanitize_text_field( wp_unslash( $_POST['custom_title'] ) )
			: '';

		$insert_position = isset( $_POST['insert_position'] ) ? sanitize_key( wp_unslash( $_POST['insert_position'] ) ) : 'before_first_heading';
		$valid_positions = array( 'before_first_heading', 'after_first_heading', 'after_first_paragraph', 'top', 'manual' );
		if ( ! in_array( $insert_position, $valid_positions, true ) ) {
			$insert_position = 'before_first_heading';
		}

		$wpm = isset( $_POST['words_per_minute'] ) ? absint( wp_unslash( $_POST['words_per_minute'] ) ) : 220;
		$wpm = max( 80, min( 600, $wpm ) );

		$anchor_mode = isset( $_POST['anchor_mode'] ) ? sanitize_key( wp_unslash( $_POST['anchor_mode'] ) ) : 'multilingual';
		if ( ! in_array( $anchor_mode, array( 'multilingual', 'ascii' ), true ) ) {
			$anchor_mode = 'multilingual';
		}

		$exclude_patterns = isset( $_POST['exclude_patterns'] )
			? sanitize_textarea_field( wp_unslash( $_POST['exclude_patterns'] ) )
			: '';

		$coexist_mode = isset( $_POST['coexist_mode'] ) ? sanitize_key( wp_unslash( $_POST['coexist_mode'] ) ) : 'override_theme';
		if ( ! in_array( $coexist_mode, array( 'override_theme', 'theme_primary', 'coexist' ), true ) ) {
			$coexist_mode = 'override_theme';
		}

		$theme_preset = isset( $_POST['theme_preset'] ) ? sanitize_key( wp_unslash( $_POST['theme_preset'] ) ) : 'clean';
		if ( ! in_array( $theme_preset, array( 'clean', 'tinted', 'minimal', 'bordered' ), true ) ) {
			$theme_preset = 'clean';
		}

		$raw_accent   = isset( $_POST['accent_color'] ) ? sanitize_text_field( wp_unslash( $_POST['accent_color'] ) ) : '#1a73e8';
		$accent_color = Gawao_TOC_Engine::sanitize_hex_or_default( $raw_accent, '#1a73e8' );

		$border_radius = isset( $_POST['border_radius'] ) ? absint( wp_unslash( $_POST['border_radius'] ) ) : 14;
		$border_radius = max( 0, min( 28, $border_radius ) );

		$scroll_offset = isset( $_POST['smooth_scroll_offset'] ) ? absint( wp_unslash( $_POST['smooth_scroll_offset'] ) ) : 88;
		$scroll_offset = max( 0, min( 240, $scroll_offset ) );

		$floating_pos = isset( $_POST['floating_position'] ) ? sanitize_key( wp_unslash( $_POST['floating_position'] ) ) : 'bottom_right';
		if ( ! in_array( $floating_pos, array( 'bottom_right', 'bottom_left' ), true ) ) {
			$floating_pos = 'bottom_right';
		}

		$progress_pos = isset( $_POST['progress_position'] ) ? sanitize_key( wp_unslash( $_POST['progress_position'] ) ) : 'top';
		if ( ! in_array( $progress_pos, array( 'top', 'bottom', 'off' ), true ) ) {
			$progress_pos = 'top';
		}

		$progress_height = isset( $_POST['progress_height'] ) ? absint( wp_unslash( $_POST['progress_height'] ) ) : 3;
		$progress_height = max( 2, min( 8, $progress_height ) );

		$raw_prog_color = isset( $_POST['progress_color'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['progress_color'] ) ) ) : '';
		$progress_color = '';
		if ( '' !== $raw_prog_color ) {
			$hex            = sanitize_hex_color( $raw_prog_color );
			$progress_color = is_string( $hex ) ? $hex : '';
		}

		$new_settings = array(
			'enabled_post_types'   => array_values( array_unique( $enabled_pts ) ),
			'heading_levels'       => array_values( array_unique( $levels ) ),
			'min_headings'         => $min_headings,
			'title_mode'           => $title_mode,
			'custom_title'         => $custom_title,
			'inline_enabled'       => ! empty( $_POST['inline_enabled'] ) ? '1' : '0',
			'insert_position'      => $insert_position,
			'hierarchical_num'     => ! empty( $_POST['hierarchical_num'] ) ? '1' : '0',
			'collapsible'          => ! empty( $_POST['collapsible'] ) ? '1' : '0',
			'default_collapsed'    => ! empty( $_POST['default_collapsed'] ) ? '1' : '0',
			'show_reading_time'    => ! empty( $_POST['show_reading_time'] ) ? '1' : '0',
			'words_per_minute'     => $wpm,
			'anchor_mode'          => $anchor_mode,
			'exclude_patterns'     => $exclude_patterns,
			'coexist_mode'         => $coexist_mode,
			'theme_preset'         => $theme_preset,
			'accent_color'         => $accent_color,
			'border_radius'        => $border_radius,
			'smooth_scroll_offset' => $scroll_offset,
			'floating_enabled'     => ! empty( $_POST['floating_enabled'] ) ? '1' : '0',
			'floating_position'    => $floating_pos,
			'ultrawide_autodock'   => ! empty( $_POST['ultrawide_autodock'] ) ? '1' : '0',
			'progress_position'    => $progress_pos,
			'progress_height'      => $progress_height,
			'progress_color'       => $progress_color,
			'legacy_shortcodes'    => ! empty( $_POST['legacy_shortcodes'] ) ? '1' : '0',
			'delete_on_uninstall'  => ! empty( $_POST['delete_on_uninstall'] ) ? '1' : '0',
		);

		update_option( Gawao_TOC_Engine::OPTION_KEY, $new_settings );
		self::$just_saved = true;
	}

	/**
	 * Enqueue admin CSS & JS only on the Gawao Smart TOC settings screen.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-smart-toc' ) ) {
			return;
		}

		wp_enqueue_style(
			'gawao-smart-toc-admin',
			GAWAO_SMART_TOC_URL . 'assets/toc-admin.css',
			array(),
			GAWAO_SMART_TOC_VERSION
		);

		wp_enqueue_script(
			'gawao-smart-toc-admin',
			GAWAO_SMART_TOC_URL . 'assets/toc-admin.js',
			array(),
			GAWAO_SMART_TOC_VERSION,
			true
		);

		$lang      = Gawao_TOC_I18n::get_admin_lang();
		$rt_map    = array();
		$pill_map  = array();
		foreach ( Gawao_TOC_I18n::FRONTEND_LANGS as $fl ) {
			$rt_map[ $fl ]   = Gawao_TOC_I18n::format_reading_time( 4, $fl );
			$pill_map[ $fl ] = Gawao_TOC_I18n::get_floating_pill_label( $fl );
		}

		wp_localize_script(
			'gawao-smart-toc-admin',
			'GawaoTocAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'gawao_toc_admin_nonce' ),
				'autoTitles' => Gawao_TOC_I18n::get_auto_toc_titles(),
				'rtLabels'   => $rt_map,
				'pillLabels' => $pill_map,
				'i18n'       => array(
					'copy'        => Gawao_TOC_I18n::t( 'btn_copy', $lang ),
					'copied'      => Gawao_TOC_I18n::t( 'copied', $lang ),
					'migrating'   => Gawao_TOC_I18n::t( 'migrating', $lang ),
					'migrateDone' => Gawao_TOC_I18n::t( 'migrate_done', $lang ),
				),
			)
		);
	}

	/**
	 * Register per-post Gawao Smart TOC meta box on public post types.
	 */
	public static function register_meta_boxes() {
		$public_pts = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_pts['attachment'] );

		$title = Gawao_TOC_I18n::t( 'metabox_title' );
		foreach ( $public_pts as $pt ) {
			add_meta_box(
				'gawao-smart-toc-metabox',
				$title,
				array( __CLASS__, 'render_meta_box' ),
				$pt,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render per-post TOC override meta box.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_meta_box( $post ) {
		$lang = Gawao_TOC_I18n::get_admin_lang();
		$meta = Gawao_TOC_Engine::get_post_meta_settings( $post->ID );
		wp_nonce_field( 'gawao_smart_toc_save_meta', 'gawao_smart_toc_meta_nonce' );
		?>
		<div style="font-size:13px;line-height:1.5;">
			<p style="margin:0 0 6px;font-weight:600;color:#1e293b;">
				<label for="gawao-toc-meta-status"><?php echo esc_html( Gawao_TOC_I18n::t( 'meta_status_label', $lang ) ); ?></label>
			</p>
			<select name="gawao_toc_meta_status" id="gawao-toc-meta-status" style="width:100%;margin-bottom:12px;">
				<option value="default" <?php selected( 'default', $meta['status'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'meta_status_default', $lang ) ); ?></option>
				<option value="enable" <?php selected( 'enable', $meta['status'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'meta_status_enable', $lang ) ); ?></option>
				<option value="disable" <?php selected( 'disable', $meta['status'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'meta_status_disable', $lang ) ); ?></option>
			</select>

			<p style="margin:0 0 6px;font-weight:600;color:#1e293b;">
				<?php echo esc_html( Gawao_TOC_I18n::t( 'meta_levels_label', $lang ) ); ?>
			</p>
			<div style="display:flex;gap:12px;flex-wrap:wrap;">
				<?php foreach ( array( 'h2', 'h3', 'h4' ) as $lvl ) : ?>
					<label style="display:inline-flex;align-items:center;gap:4px;">
						<input type="checkbox"
							name="gawao_toc_meta_levels[]"
							value="<?php echo esc_attr( $lvl ); ?>"
							<?php checked( in_array( $lvl, $meta['heading_levels'], true ) ); ?> />
						<span><?php echo esc_html( strtoupper( $lvl ) ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Save per-post TOC overrides safely.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save_post_meta( $post_id, $post ) {
		if ( ! isset( $_POST['gawao_smart_toc_meta_nonce'] ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_smart_toc_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gawao_smart_toc_save_meta' ) ) {
			return;
		}
		if ( ! ( $post instanceof WP_Post ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$status = isset( $_POST['gawao_toc_meta_status'] ) ? sanitize_key( wp_unslash( $_POST['gawao_toc_meta_status'] ) ) : 'default';
		if ( ! in_array( $status, array( 'default', 'enable', 'disable' ), true ) ) {
			$status = 'default';
		}

		$raw_lvls = isset( $_POST['gawao_toc_meta_levels'] ) && is_array( $_POST['gawao_toc_meta_levels'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['gawao_toc_meta_levels'] ) )
			: array();
		$levels   = array();
		foreach ( $raw_lvls as $lvl ) {
			if ( in_array( $lvl, array( 'h2', 'h3', 'h4' ), true ) ) {
				$levels[] = $lvl;
			}
		}

		if ( 'default' === $status && empty( $levels ) ) {
			delete_post_meta( $post_id, Gawao_TOC_Engine::META_KEY );
			return;
		}

		update_post_meta(
			$post_id,
			Gawao_TOC_Engine::META_KEY,
			array(
				'status'         => $status,
				'heading_levels' => array_values( array_unique( $levels ) ),
			)
		);
	}

	/**
	 * Handle AJAX 1-Click Migration request.
	 */
	public static function ajax_run_migration() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gawao_toc_admin_nonce', 'nonce' );

		$source  = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'auto';
		$convert = ! isset( $_POST['convert_shortcodes'] ) || '1' === sanitize_text_field( wp_unslash( $_POST['convert_shortcodes'] ) );
		if ( ! in_array( $source, array( 'auto', 'eztoc', 'lwptoc' ), true ) ) {
			$source = 'auto';
		}

		$result = Gawao_TOC_Migrator::run_migration( $source, $convert );
		$status = Gawao_TOC_Migrator::get_migration_status();
		$lang   = Gawao_TOC_I18n::get_admin_lang();

		$sources_label = ! empty( $result['imported_sources'] )
			? implode( ' & ', $result['imported_sources'] )
			: ( 'th' === $lang ? 'ไม่พบตัวเลือกปลั๊กอินเดิม (ตรวจสอบ Shortcode เสร็จสิ้น)' : 'No legacy option tables found (shortcode scan completed)' );

		$summary = ( 'th' === $lang )
			? sprintf(
				'นำเข้าจาก: %1$s · แปลง Shortcode ในบทความ: %2$d หน้า · ย้ายค่า Meta รายโพสต์: %3$d หน้า',
				$sources_label,
				(int) $result['converted_posts'],
				(int) $result['migrated_postmeta']
			)
			: sprintf(
				'Imported: %1$s · Converted posts: %2$d · Migrated per-post meta: %3$d',
				$sources_label,
				(int) $result['converted_posts'],
				(int) $result['migrated_postmeta']
			);

		wp_send_json_success(
			array(
				'summary' => $summary,
				'result'  => $result,
				'status'  => $status,
			)
		);
	}

	/**
	 * Render the Gawao Smart TOC & Reading Progress admin screen.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang       = Gawao_TOC_I18n::get_admin_lang();
		$settings   = Gawao_TOC_Engine::get_settings();
		$mig_status = Gawao_TOC_Migrator::get_migration_status();
		$has_theme  = Gawao_TOC_Engine::has_gawao_theme_toc();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$req_tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : self::$saved_tab;
		$active_tab = in_array( $req_tab, array( 'general', 'appearance', 'migration' ), true ) ? $req_tab : 'general';

		$public_pts = get_post_types( array( 'public' => true ), 'objects' );
		unset( $public_pts['attachment'] );

		$auto_titles  = Gawao_TOC_I18n::get_auto_toc_titles();
		$color_swatches = array( '#1a73e8', '#0f766e', '#2563eb', '#7c3aed', '#e11d48', '#d97706', '#0f172a' );
		?>
		<div class="wrap gawao-stoc-wrap">
			<!-- Header Card -->
			<div class="gawao-stoc-header">
				<div class="gawao-stoc-brand">
					<div class="gawao-stoc-logo" aria-hidden="true">
						<span class="dashicons dashicons-editor-ol"></span>
					</div>
					<div>
						<h1>
							<span>Gawao Smart TOC &amp; Reading Progress</span>
							<span class="gawao-stoc-pill">v<?php echo esc_html( GAWAO_SMART_TOC_VERSION ); ?></span>
							<span class="gawao-stoc-pill is-green"><?php echo esc_html( Gawao_TOC_I18n::t( 'badge_cache_safe', $lang ) ); ?></span>
							<span class="gawao-stoc-pill is-slate"><?php echo esc_html( Gawao_TOC_I18n::t( 'badge_lightweight', $lang ) ); ?></span>
						</h1>
						<p class="gawao-stoc-sub"><?php echo esc_html( Gawao_TOC_I18n::t( 'page_subtitle', $lang ) ); ?></p>
					</div>
				</div>
			</div>

			<?php if ( self::$just_saved ) : ?>
				<div class="gawao-stoc-toast">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_TOC_I18n::t( 'notice_saved', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- Tabs Navigation -->
			<div class="gawao-stoc-tabs" role="tablist">
				<button type="button"
					class="gawao-stoc-tab <?php echo 'general' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="general"
					role="tab"
					aria-selected="<?php echo 'general' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-admin-settings"></span>
					<span><?php echo esc_html( Gawao_TOC_I18n::t( 'tab_general', $lang ) ); ?></span>
				</button>

				<button type="button"
					class="gawao-stoc-tab <?php echo 'appearance' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="appearance"
					role="tab"
					aria-selected="<?php echo 'appearance' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-art"></span>
					<span><?php echo esc_html( Gawao_TOC_I18n::t( 'tab_appearance', $lang ) ); ?></span>
				</button>

				<button type="button"
					class="gawao-stoc-tab <?php echo 'migration' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="migration"
					role="tab"
					aria-selected="<?php echo 'migration' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-database-import"></span>
					<span><?php echo esc_html( Gawao_TOC_I18n::t( 'tab_migration', $lang ) ); ?></span>
					<?php if ( $mig_status['has_eztoc'] || $mig_status['has_lwptoc'] || $mig_status['eztoc_posts'] > 0 || $mig_status['lwptoc_posts'] > 0 ) : ?>
						<span class="gawao-stoc-badge"><?php echo esc_html( ( $mig_status['eztoc_posts'] + $mig_status['lwptoc_posts'] ) > 0 ? (string) ( $mig_status['eztoc_posts'] + $mig_status['lwptoc_posts'] ) : '!' ); ?></span>
					<?php endif; ?>
				</button>
			</div>

			<form method="post" action="" id="gawao-stoc-form">
				<?php wp_nonce_field( 'gawao_smart_toc_save', 'gawao_smart_toc_nonce' ); ?>
				<input type="hidden" name="gawao_smart_toc_submit" value="1" />
				<input type="hidden" name="active_tab" id="gawao-stoc-active-tab" value="<?php echo esc_attr( $active_tab ); ?>" />

				<div class="gawao-stoc-grid">
					<!-- LEFT COLUMN: SETTINGS PANELS -->
					<div class="gawao-stoc-main">

						<!-- TAB 1: GENERAL & PLACEMENT -->
						<div class="gawao-stoc-panel <?php echo 'general' === $active_tab ? 'is-active' : ''; ?>" data-panel="general">

							<!-- Content Scope & Heading Parser -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-welcome-widgets-menus"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_post_types', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_post_types', $lang ) ); ?></label>
									<div class="gawao-stoc-chips">
										<?php foreach ( $public_pts as $pt_slug => $pt_obj ) :
											$pt_checked = in_array( $pt_slug, (array) $settings['enabled_post_types'], true );
											?>
											<label class="gawao-stoc-chip <?php echo $pt_checked ? 'is-checked' : ''; ?>">
												<input type="checkbox"
													name="enabled_post_types[]"
													value="<?php echo esc_attr( $pt_slug ); ?>"
													<?php checked( $pt_checked ); ?> />
												<span><?php echo esc_html( $pt_obj->labels->name ); ?></span>
												<code><?php echo esc_html( $pt_slug ); ?></code>
											</label>
										<?php endforeach; ?>
									</div>
									<p class="gawao-stoc-hint"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_post_types_desc', $lang ) ); ?></p>
								</div>

								<hr class="gawao-stoc-sep" />

								<div class="gawao-stoc-row-2">
									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_heading_levels', $lang ) ); ?></label>
										<div class="gawao-stoc-chips">
											<?php foreach ( array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ) as $lvl_key => $lvl_lbl ) :
												$lvl_checked = in_array( $lvl_key, (array) $settings['heading_levels'], true );
												?>
												<label class="gawao-stoc-chip <?php echo $lvl_checked ? 'is-checked' : ''; ?>">
													<input type="checkbox"
														name="heading_levels[]"
														class="gtoc-live-level"
														value="<?php echo esc_attr( $lvl_key ); ?>"
														<?php checked( $lvl_checked ); ?> />
													<strong><?php echo esc_html( $lvl_lbl ); ?></strong>
												</label>
											<?php endforeach; ?>
										</div>
									</div>

									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-min-headings"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_min_headings', $lang ) ); ?></label>
										<input type="number"
											id="gtoc-min-headings"
											name="min_headings"
											class="gawao-stoc-input gawao-stoc-num"
											min="1"
											max="20"
											value="<?php echo esc_attr( (string) $settings['min_headings'] ); ?>" />
										<p class="gawao-stoc-hint"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_min_headings_desc', $lang ) ); ?></p>
									</div>
								</div>
							</div>

							<!-- Inline Collapsible TOC Card & 9-Language Auto-Title -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-list-view"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_inline_toc', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-switch">
										<input type="checkbox" id="gtoc-inline-enabled" name="inline_enabled" value="1" <?php checked( '1', (string) $settings['inline_enabled'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_inline_enabled', $lang ) ); ?></strong>
											<small><?php echo esc_html( Gawao_TOC_I18n::t( 'field_inline_enabled_desc', $lang ) ); ?></small>
										</span>
									</label>
								</div>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label" for="gtoc-insert-pos"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_insert_position', $lang ) ); ?></label>
									<select name="insert_position" id="gtoc-insert-pos" class="gawao-stoc-select">
										<option value="before_first_heading" <?php selected( 'before_first_heading', $settings['insert_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_before_first_heading', $lang ) ); ?></option>
										<option value="after_first_heading" <?php selected( 'after_first_heading', $settings['insert_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_after_first_heading', $lang ) ); ?></option>
										<option value="after_first_paragraph" <?php selected( 'after_first_paragraph', $settings['insert_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_after_first_paragraph', $lang ) ); ?></option>
										<option value="top" <?php selected( 'top', $settings['insert_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_top', $lang ) ); ?></option>
										<option value="manual" <?php selected( 'manual', $settings['insert_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_manual', $lang ) ); ?></option>
									</select>
								</div>

								<hr class="gawao-stoc-sep" />

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_title_mode', $lang ) ); ?></label>
									<div class="gawao-stoc-radio-stack">
										<label class="gawao-stoc-radio-box <?php echo 'auto' === $settings['title_mode'] ? 'is-selected' : ''; ?>">
											<div class="gawao-stoc-radio-top">
												<input type="radio" name="title_mode" value="auto" class="gtoc-title-mode" <?php checked( 'auto', $settings['title_mode'] ); ?> />
												<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'title_mode_auto', $lang ) ); ?></strong>
											</div>
											<div class="gawao-stoc-lang-badges">
												<?php foreach ( $auto_titles as $code => $ltitle ) : ?>
													<span class="gawao-stoc-lang-tag" data-preview-lang="<?php echo esc_attr( $code ); ?>" title="Click to preview <?php echo esc_attr( strtoupper( $code ) ); ?>">
														<b><?php echo esc_html( strtoupper( $code ) ); ?></b> <?php echo esc_html( $ltitle ); ?>
													</span>
												<?php endforeach; ?>
											</div>
										</label>

										<label class="gawao-stoc-radio-box <?php echo 'custom' === $settings['title_mode'] ? 'is-selected' : ''; ?>">
											<div class="gawao-stoc-radio-top">
												<input type="radio" name="title_mode" value="custom" class="gtoc-title-mode" <?php checked( 'custom', $settings['title_mode'] ); ?> />
												<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'title_mode_custom', $lang ) ); ?></strong>
											</div>
											<input type="text"
												name="custom_title"
												id="gtoc-custom-title"
												class="gawao-stoc-input"
												placeholder="<?php echo esc_attr( 'th' === $lang ? 'เช่น สารบัญเนื้อหาในบทความนี้' : 'e.g. In This Article' ); ?>"
												value="<?php echo esc_attr( (string) $settings['custom_title'] ); ?>" />
										</label>
									</div>
								</div>

								<hr class="gawao-stoc-sep" />

								<div class="gawao-stoc-toggles-list">
									<label class="gawao-stoc-switch">
										<input type="checkbox" id="gtoc-hierarchical" name="hierarchical_num" value="1" <?php checked( '1', (string) $settings['hierarchical_num'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_hierarchical', $lang ) ); ?></strong>
										</span>
									</label>

									<label class="gawao-stoc-switch">
										<input type="checkbox" id="gtoc-collapsible" name="collapsible" value="1" <?php checked( '1', (string) $settings['collapsible'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_collapsible', $lang ) ); ?></strong>
										</span>
									</label>

									<label class="gawao-stoc-switch">
										<input type="checkbox" id="gtoc-default-collapsed" name="default_collapsed" value="1" <?php checked( '1', (string) $settings['default_collapsed'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_default_collapsed', $lang ) ); ?></strong>
										</span>
									</label>

									<div class="gawao-stoc-inline-split">
										<label class="gawao-stoc-switch">
											<input type="checkbox" id="gtoc-reading-time" name="show_reading_time" value="1" <?php checked( '1', (string) $settings['show_reading_time'] ); ?> />
											<span class="gawao-stoc-switch-ui"></span>
											<span class="gawao-stoc-switch-txt">
												<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_reading_time', $lang ) ); ?></strong>
											</span>
										</label>
										<div class="gawao-stoc-mini-num">
											<label for="gtoc-wpm"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_wpm', $lang ) ); ?></label>
											<input type="number" id="gtoc-wpm" name="words_per_minute" min="80" max="600" step="10" class="gawao-stoc-input gawao-stoc-num" value="<?php echo esc_attr( (string) $settings['words_per_minute'] ); ?>" />
										</div>
									</div>
								</div>
							</div>

							<!-- Multilingual Anchors, Word-Boundary Exclusions & Theme Conflict Guard -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-shield-alt"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_anchors_filters', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label" for="gtoc-anchor-mode"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_anchor_mode', $lang ) ); ?></label>
									<select name="anchor_mode" id="gtoc-anchor-mode" class="gawao-stoc-select">
										<option value="multilingual" <?php selected( 'multilingual', $settings['anchor_mode'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'anchor_multilingual', $lang ) ); ?></option>
										<option value="ascii" <?php selected( 'ascii', $settings['anchor_mode'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'anchor_ascii', $lang ) ); ?></option>
									</select>
								</div>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label" for="gtoc-exclude"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_exclude', $lang ) ); ?></label>
									<textarea name="exclude_patterns" id="gtoc-exclude" rows="3" class="gawao-stoc-textarea" placeholder="Related Posts*&#10;References"><?php echo esc_textarea( (string) $settings['exclude_patterns'] ); ?></textarea>
									<p class="gawao-stoc-hint"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_exclude_desc', $lang ) ); ?></p>
								</div>

								<hr class="gawao-stoc-sep" />

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label" for="gtoc-coexist-mode">
										<?php echo esc_html( Gawao_TOC_I18n::t( 'field_coexist_mode', $lang ) ); ?>
										<?php if ( $has_theme ) : ?>
											<span class="gawao-stoc-pill is-green" style="margin-left:6px;"><?php echo esc_html( 'th' === $lang ? 'ตรวจพบธีม Gawao' : 'Gawao Theme Detected' ); ?></span>
										<?php endif; ?>
									</label>
									<select name="coexist_mode" id="gtoc-coexist-mode" class="gawao-stoc-select">
										<option value="override_theme" <?php selected( 'override_theme', $settings['coexist_mode'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'coexist_override', $lang ) ); ?></option>
										<option value="theme_primary" <?php selected( 'theme_primary', $settings['coexist_mode'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'coexist_theme_primary', $lang ) ); ?></option>
										<option value="coexist" <?php selected( 'coexist', $settings['coexist_mode'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'coexist_both', $lang ) ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<!-- TAB 2: APPEARANCE, FLOATING DRAWER & PROGRESS BAR -->
						<div class="gawao-stoc-panel <?php echo 'appearance' === $active_tab ? 'is-active' : ''; ?>" data-panel="appearance">

							<!-- Card Design & Colors -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-palmtree"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_style', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-label"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_theme_preset', $lang ) ); ?></label>
									<div class="gawao-stoc-preset-grid">
										<?php
										$presets = array(
											'clean'    => Gawao_TOC_I18n::t( 'preset_clean', $lang ),
											'tinted'   => Gawao_TOC_I18n::t( 'preset_tinted', $lang ),
											'minimal'  => Gawao_TOC_I18n::t( 'preset_minimal', $lang ),
											'bordered' => Gawao_TOC_I18n::t( 'preset_bordered', $lang ),
										);
										foreach ( $presets as $p_key => $p_label ) :
											?>
											<label class="gawao-stoc-preset-item <?php echo $p_key === $settings['theme_preset'] ? 'is-selected' : ''; ?>">
												<input type="radio" name="theme_preset" class="gtoc-preset-radio" value="<?php echo esc_attr( $p_key ); ?>" <?php checked( $p_key, $settings['theme_preset'] ); ?> />
												<span><?php echo esc_html( $p_label ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</div>

								<hr class="gawao-stoc-sep" />

								<div class="gawao-stoc-row-3">
									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-accent-color"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_accent_color', $lang ) ); ?></label>
										<div class="gawao-stoc-color-row">
											<input type="color" id="gtoc-accent-picker" value="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" />
											<input type="text" id="gtoc-accent-color" name="accent_color" class="gawao-stoc-input gawao-stoc-hex" value="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" maxlength="7" />
										</div>
										<div class="gawao-stoc-swatches">
											<?php foreach ( $color_swatches as $sw ) : ?>
												<button type="button" class="gawao-stoc-swatch" data-color="<?php echo esc_attr( $sw ); ?>" style="background:<?php echo esc_attr( $sw ); ?>;" aria-label="<?php echo esc_attr( $sw ); ?>"></button>
											<?php endforeach; ?>
										</div>
									</div>

									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-radius"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_border_radius', $lang ) ); ?></label>
										<input type="number" id="gtoc-radius" name="border_radius" min="0" max="28" class="gawao-stoc-input gawao-stoc-num" value="<?php echo esc_attr( (string) $settings['border_radius'] ); ?>" />
									</div>

									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-scroll-offset"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_scroll_offset', $lang ) ); ?></label>
										<input type="number" id="gtoc-scroll-offset" name="smooth_scroll_offset" min="0" max="240" class="gawao-stoc-input gawao-stoc-num" value="<?php echo esc_attr( (string) $settings['smooth_scroll_offset'] ); ?>" />
									</div>
								</div>
							</div>

							<!-- Smart Floating Pill + Upward Popover Drawer -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-slides"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_floating', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-field">
									<label class="gawao-stoc-switch">
										<input type="checkbox" id="gtoc-floating-enabled" name="floating_enabled" value="1" <?php checked( '1', (string) $settings['floating_enabled'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_floating_enabled', $lang ) ); ?></strong>
											<small><?php echo esc_html( Gawao_TOC_I18n::t( 'field_floating_enabled_desc', $lang ) ); ?></small>
										</span>
									</label>
								</div>

								<div class="gawao-stoc-row-2">
									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-floating-pos"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_floating_pos', $lang ) ); ?></label>
										<select name="floating_position" id="gtoc-floating-pos" class="gawao-stoc-select">
											<option value="bottom_right" <?php selected( 'bottom_right', $settings['floating_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_bottom_right', $lang ) ); ?></option>
											<option value="bottom_left" <?php selected( 'bottom_left', $settings['floating_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'pos_bottom_left', $lang ) ); ?></option>
										</select>
									</div>

									<div class="gawao-stoc-field" style="display:flex;align-items:center;">
										<label class="gawao-stoc-switch">
											<input type="checkbox" name="ultrawide_autodock" value="1" <?php checked( '1', (string) $settings['ultrawide_autodock'] ); ?> />
											<span class="gawao-stoc-switch-ui"></span>
											<span class="gawao-stoc-switch-txt">
												<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_ultrawide_dock', $lang ) ); ?></strong>
												<small><?php echo esc_html( Gawao_TOC_I18n::t( 'field_ultrawide_dock_desc', $lang ) ); ?></small>
											</span>
										</label>
									</div>
								</div>
							</div>

							<!-- GPU-Accelerated Top Reading Progress Bar -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-performance"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_progress', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-row-3">
									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-progress-pos"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_progress_pos', $lang ) ); ?></label>
										<select name="progress_position" id="gtoc-progress-pos" class="gawao-stoc-select">
											<option value="top" <?php selected( 'top', $settings['progress_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'prog_top', $lang ) ); ?></option>
											<option value="bottom" <?php selected( 'bottom', $settings['progress_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'prog_bottom', $lang ) ); ?></option>
											<option value="off" <?php selected( 'off', $settings['progress_position'] ); ?>><?php echo esc_html( Gawao_TOC_I18n::t( 'prog_off', $lang ) ); ?></option>
										</select>
									</div>

									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-progress-height"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_progress_height', $lang ) ); ?></label>
										<input type="number" id="gtoc-progress-height" name="progress_height" min="2" max="8" class="gawao-stoc-input gawao-stoc-num" value="<?php echo esc_attr( (string) $settings['progress_height'] ); ?>" />
									</div>

									<div class="gawao-stoc-field">
										<label class="gawao-stoc-label" for="gtoc-progress-color"><?php echo esc_html( Gawao_TOC_I18n::t( 'field_progress_color', $lang ) ); ?></label>
										<input type="text" id="gtoc-progress-color" name="progress_color" class="gawao-stoc-input gawao-stoc-hex" placeholder="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" value="<?php echo esc_attr( (string) $settings['progress_color'] ); ?>" maxlength="7" />
									</div>
								</div>
							</div>
						</div>

						<!-- TAB 3: SHORTCODES & 1-CLICK MIGRATION -->
						<div class="gawao-stoc-panel <?php echo 'migration' === $active_tab ? 'is-active' : ''; ?>" data-panel="migration">

							<!-- Shortcodes & Gutenberg Block Reference -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-shortcode"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_shortcodes', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-code-list">
									<div class="gawao-stoc-code-item">
										<div>
											<code>[gawao_toc]</code>
											<p><?php echo esc_html( 'th' === $lang ? 'แทรกกล่องสารบัญในตำแหน่งที่ต้องการ (ระบบจะหยุดแทรกซ้ำอัตโนมัติ)' : 'Insert the Inline Collapsible TOC Card anywhere in post content (auto-insert skips duplicates automatically).' ); ?></p>
										</div>
										<button type="button" class="button gawao-stoc-btn gtoc-copy-btn" data-copy="[gawao_toc]">
											<span class="dashicons dashicons-clipboard"></span>
											<span><?php echo esc_html( Gawao_TOC_I18n::t( 'btn_copy', $lang ) ); ?></span>
										</button>
									</div>

									<div class="gawao-stoc-code-item">
										<div>
											<code>[gawao_toc title="Quick Guide" levels="h2,h3" collapsible="1"]</code>
											<p><?php echo esc_html( 'th' === $lang ? 'กำหนดชื่อสารบัญหรือระดับหัวข้อเฉพาะจุดได้ทันที' : 'Override TOC title, heading levels, or collapsible state inline.' ); ?></p>
										</div>
										<button type="button" class="button gawao-stoc-btn gtoc-copy-btn" data-copy='[gawao_toc title="Quick Guide" levels="h2,h3" collapsible="1"]'>
											<span class="dashicons dashicons-clipboard"></span>
											<span><?php echo esc_html( Gawao_TOC_I18n::t( 'btn_copy', $lang ) ); ?></span>
										</button>
									</div>

									<div class="gawao-stoc-code-item">
										<div>
											<code>[gawao_reading_time]</code>
											<p><?php echo esc_html( 'th' === $lang ? 'ป้ายเวลาอ่านโดยประมาณแบบแยกเดี่ยว รองรับ 9 ภาษาอัตโนมัติ (เช่น อ่าน 4 นาที / 4 min read)' : 'Standalone 9-language Estimated Reading Time badge for post intros, headers, or templates.' ); ?></p>
										</div>
										<button type="button" class="button gawao-stoc-btn gtoc-copy-btn" data-copy="[gawao_reading_time]">
											<span class="dashicons dashicons-clipboard"></span>
											<span><?php echo esc_html( Gawao_TOC_I18n::t( 'btn_copy', $lang ) ); ?></span>
										</button>
									</div>

									<div class="gawao-stoc-code-item">
										<div>
											<code>Gutenberg Block: Gawao Smart TOC (gawao/smart-toc)</code>
											<p><?php echo esc_html( 'th' === $lang ? 'พิมพ์ /toc ในตัวแก้ไขบล็อก Gutenberg เพื่อวางสารบัญแบบ Dynamic Block' : 'Type /toc in the WordPress Block Editor to place the native Gawao Smart TOC block.' ); ?></p>
										</div>
									</div>
								</div>
							</div>

							<!-- 1-Click Migration Card -->
							<div class="gawao-stoc-card">
								<h2 class="gawao-stoc-card-title">
									<span class="dashicons dashicons-database-import"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'card_migration', $lang ) ); ?>
								</h2>

								<div class="gawao-stoc-mig-stats">
									<div class="gawao-stoc-mig-box">
										<span class="gawao-stoc-mig-lbl">Easy Table of Contents</span>
										<strong><?php echo esc_html( $mig_status['has_eztoc'] ? ( 'th' === $lang ? 'พบการตั้งค่าเดิม' : 'Settings Detected' ) : ( 'th' === $lang ? 'ไม่พบตารางตั้งค่า' : 'No Option Found' ) ); ?></strong>
										<small><span id="gtoc-mig-ez-count"><?php echo (int) $mig_status['eztoc_posts']; ?></span> <?php echo esc_html( 'th' === $lang ? 'โพสต์มี [ez-toc]' : 'posts with [ez-toc]' ); ?></small>
									</div>

									<div class="gawao-stoc-mig-box">
										<span class="gawao-stoc-mig-lbl">LuckyWP TOC</span>
										<strong><?php echo esc_html( $mig_status['has_lwptoc'] ? ( 'th' === $lang ? 'พบการตั้งค่าเดิม' : 'Settings Detected' ) : ( 'th' === $lang ? 'ไม่พบตารางตั้งค่า' : 'No Option Found' ) ); ?></strong>
										<small><span id="gtoc-mig-lw-count"><?php echo (int) $mig_status['lwptoc_posts']; ?></span> <?php echo esc_html( 'th' === $lang ? 'โพสต์มี [lwptoc]' : 'posts with [lwptoc]' ); ?></small>
									</div>

									<div class="gawao-stoc-mig-box">
										<span class="gawao-stoc-mig-lbl"><?php echo esc_html( 'th' === $lang ? 'ค่าตั้งค่ารายบทความเดิม' : 'Legacy Per-Post Meta' ); ?></span>
										<strong id="gtoc-mig-meta-count"><?php echo (int) $mig_status['legacy_meta']; ?></strong>
										<small><?php echo esc_html( 'th' === $lang ? 'รายการพร้อมโอนย้าย' : 'posts with TOC overrides' ); ?></small>
									</div>
								</div>

								<div class="gawao-stoc-mig-actions">
									<button type="button" class="button gawao-stoc-btn-primary" id="gtoc-run-migration">
										<span class="dashicons dashicons-update"></span>
										<span><?php echo esc_html( Gawao_TOC_I18n::t( 'btn_migrate_now', $lang ) ); ?></span>
									</button>
									<div id="gtoc-mig-result" class="gawao-stoc-mig-result" hidden></div>
								</div>

								<hr class="gawao-stoc-sep" />

								<div class="gawao-stoc-toggles-list">
									<label class="gawao-stoc-switch">
										<input type="checkbox" name="legacy_shortcodes" value="1" <?php checked( '1', (string) $settings['legacy_shortcodes'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_legacy_aliases', $lang ) ); ?></strong>
											<small><?php echo esc_html( Gawao_TOC_I18n::t( 'field_legacy_aliases_desc', $lang ) ); ?></small>
										</span>
									</label>

									<label class="gawao-stoc-switch">
										<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( '1', (string) $settings['delete_on_uninstall'] ); ?> />
										<span class="gawao-stoc-switch-ui"></span>
										<span class="gawao-stoc-switch-txt">
											<strong><?php echo esc_html( Gawao_TOC_I18n::t( 'field_uninstall_clean', $lang ) ); ?></strong>
										</span>
									</label>
								</div>
							</div>
						</div>

						<!-- Save Footer Bar -->
						<div class="gawao-stoc-save-bar">
							<button type="submit" class="button gawao-stoc-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( Gawao_TOC_I18n::t( 'btn_save', $lang ) ); ?></span>
							</button>
						</div>

					</div>

					<!-- RIGHT COLUMN: LIVE INTERACTIVE PREVIEW CARD -->
					<aside class="gawao-stoc-aside">
						<div class="gawao-stoc-preview-shell" id="gtoc-preview-shell">
							<div class="gawao-stoc-preview-top">
								<strong>
									<span class="dashicons dashicons-visibility"></span>
									<?php echo esc_html( Gawao_TOC_I18n::t( 'preview_title', $lang ) ); ?>
								</strong>
								<label class="gawao-stoc-dark-chip">
									<input type="checkbox" id="gtoc-preview-dark" />
									<span><?php echo esc_html( Gawao_TOC_I18n::t( 'preview_dark_toggle', $lang ) ); ?></span>
								</label>
							</div>

							<!-- Language quick switcher inside preview -->
							<div class="gawao-stoc-preview-langs" id="gtoc-preview-langs">
								<?php
								$default_prev_lang = ( 'th' === $lang ) ? 'th' : 'en';
								foreach ( Gawao_TOC_I18n::FRONTEND_LANGS as $fl ) :
									?>
									<button type="button"
										class="gtoc-lang-btn <?php echo $fl === $default_prev_lang ? 'is-active' : ''; ?>"
										data-lang="<?php echo esc_attr( $fl ); ?>">
										<?php echo esc_html( strtoupper( $fl ) ); ?>
									</button>
								<?php endforeach; ?>
							</div>

							<!-- Simulated Viewport Canvas -->
							<div class="gtoc-pv-viewport" id="gtoc-pv-viewport" data-lang="<?php echo esc_attr( $default_prev_lang ); ?>">
								<!-- Simulated Top/Bottom Reading Progress Bar -->
								<div class="gtoc-pv-prog is-top" id="gtoc-pv-prog">
									<div class="gtoc-pv-prog-bar" id="gtoc-pv-prog-bar"></div>
								</div>

								<div class="gtoc-pv-article">
									<div class="gtoc-pv-kicker">GAWAO EDITORIAL</div>
									<div class="gtoc-pv-h1"><?php echo esc_html( 'th' === $lang ? 'คู่มือปรับแต่ง WordPress ให้เร็วและรองรับ Edge Cache 100%' : 'Complete Guide to High-Speed Edge-Cached WordPress' ); ?></div>

									<!-- Simulated Inline Collapsible TOC Card -->
									<div class="gtoc-pv-card is-clean" id="gtoc-pv-card">
										<button type="button" class="gtoc-pv-card-head" id="gtoc-pv-toggle">
											<span class="gtoc-pv-card-title">
												<span class="dashicons dashicons-editor-ul"></span>
												<span id="gtoc-pv-title-txt"><?php echo esc_html( Gawao_TOC_I18n::get_auto_toc_title( $default_prev_lang ) ); ?></span>
											</span>
											<span class="gtoc-pv-card-meta">
												<span class="gtoc-pv-rt" id="gtoc-pv-rt"><?php echo esc_html( Gawao_TOC_I18n::format_reading_time( 4, $default_prev_lang ) ); ?></span>
												<span class="gtoc-pv-chev" id="gtoc-pv-chev">&#9662;</span>
											</span>
										</button>
										<ol class="gtoc-pv-list" id="gtoc-pv-list">
											<li class="is-h2"><a href="#pv-1"><span class="gtoc-pv-num">1.</span><span><?php echo esc_html( 'th' === $lang ? 'สถาปัตยกรรม Zero-Cookie Cache' : 'Zero-Cookie Edge Architecture' ); ?></span></a></li>
											<li class="is-h3 is-active"><a href="#pv-2"><span class="gtoc-pv-num">1.1</span><span><?php echo esc_html( 'th' === $lang ? 'การทำงานของ ScrollSpy & GPU Bar' : 'IntersectionObserver & GPU scaleX' ); ?></span></a></li>
											<li class="is-h4"><a href="#pv-3"><span class="gtoc-pv-num">1.1.1</span><span><?php echo esc_html( 'th' === $lang ? 'สลักหัวข้อหลายภาษาอัตโนมัติ' : 'Multilingual Clean Anchor Slugs' ); ?></span></a></li>
											<li class="is-h2"><a href="#pv-4"><span class="gtoc-pv-num">2.</span><span><?php echo esc_html( 'th' === $lang ? 'ผลทดสอบความเร็ว Core Web Vitals' : 'Core Web Vitals Benchmarks' ); ?></span></a></li>
										</ol>
									</div>

									<div class="gtoc-pv-lines">
										<span></span><span></span><span class="is-short"></span>
									</div>
								</div>

								<!-- Simulated Floating Pill + Upward Popover Drawer -->
								<div class="gtoc-pv-float is-right" id="gtoc-pv-float">
									<div class="gtoc-pv-drawer" id="gtoc-pv-drawer" hidden>
										<div class="gtoc-pv-drawer-hd">
											<strong id="gtoc-pv-drawer-title"><?php echo esc_html( Gawao_TOC_I18n::get_auto_toc_title( $default_prev_lang ) ); ?></strong>
											<button type="button" id="gtoc-pv-drawer-close" aria-label="Close">&times;</button>
										</div>
										<ul>
											<li>1. <?php echo esc_html( 'th' === $lang ? 'สถาปัตยกรรม Zero-Cookie' : 'Zero-Cookie Edge Architecture' ); ?></li>
											<li class="is-active">1.1 <?php echo esc_html( 'th' === $lang ? 'ScrollSpy & GPU Bar' : 'IntersectionObserver & GPU' ); ?></li>
											<li>2. <?php echo esc_html( 'th' === $lang ? 'ผลทดสอบความเร็ว' : 'Core Web Vitals Benchmarks' ); ?></li>
										</ul>
									</div>
									<button type="button" class="gtoc-pv-pill" id="gtoc-pv-pill">
										<span class="dashicons dashicons-editor-ul"></span>
										<span id="gtoc-pv-pill-lbl"><?php echo esc_html( Gawao_TOC_I18n::get_floating_pill_label( $default_prev_lang ) ); ?></span>
										<span>&middot;</span>
										<strong>42%</strong>
									</button>
								</div>
							</div>
							<p class="gtoc-pv-caption"><?php echo esc_html( 'th' === $lang ? 'ลองคลิกพับสารบัญ หรือคลิกปุ่มลอย "42%" เพื่อทดสอบลิ้นชัก ScrollSpy!' : 'Click the TOC header or the "42%" floating pill above to test interactive collapse & upward drawer!' ); ?></p>
						</div>
					</aside>
				</div>
			</form>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Smart TOC &amp; Reading Progress v<?php echo esc_html( GAWAO_SMART_TOC_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}
}
