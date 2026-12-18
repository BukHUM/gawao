<?php
/**
 * Gawao Lite Video & Embed Facade — Gawao Suite Admin UI, Watch Page Meta Box & AJAX Controllers
 *
 * @package Gawao_Lite_Embed
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Lite_Embed_Admin {

	/**
	 * Whether settings were saved in the current request.
	 *
	 * @var bool
	 */
	private static $just_saved = false;

	/**
	 * Boot admin hooks.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( __CLASS__, 'handle_settings_post' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_watch_page_meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_watch_page_meta_box' ), 10, 2 );

		add_action( 'wp_ajax_gawao_lite_embed_clear_cache', array( __CLASS__, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_gawao_lite_embed_migrate', array( __CLASS__, 'ajax_migrate_legacy' ) );
	}

	/**
	 * Process settings form submission.
	 */
	public static function handle_settings_post() {
		if ( empty( $_POST['gawao_lite_embed_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gawao_lite_embed_save_settings', 'gawao_lite_embed_nonce' );

		$play_style = isset( $_POST['play_button_style'] ) ? sanitize_key( wp_unslash( $_POST['play_button_style'] ) ) : 'youtube';
		if ( ! in_array( $play_style, array( 'youtube', 'brand', 'minimal' ), true ) ) {
			$play_style = 'youtube';
		}

		$schema_mode = isset( $_POST['schema_mode'] ) ? sanitize_key( wp_unslash( $_POST['schema_mode'] ) ) : 'watch_only';
		if ( ! in_array( $schema_mode, array( 'watch_only', 'always', 'off' ), true ) ) {
			$schema_mode = 'watch_only';
		}

		$webp_quality = isset( $_POST['webp_quality'] ) ? absint( $_POST['webp_quality'] ) : 82;
		$webp_quality = max( 50, min( 95, $webp_quality ) );

		$new_settings = array(
			'enable_auto_facade'       => ! empty( $_POST['enable_auto_facade'] ) ? '1' : '0',
			'enable_youtube'           => ! empty( $_POST['enable_youtube'] ) ? '1' : '0',
			'enable_vimeo'             => ! empty( $_POST['enable_vimeo'] ) ? '1' : '0',
			'local_webp_proxy'         => ! empty( $_POST['local_webp_proxy'] ) ? '1' : '0',
			'webp_quality'             => $webp_quality,
			'privacy_nocookie'         => ! empty( $_POST['privacy_nocookie'] ) ? '1' : '0',
			'play_button_style'        => $play_style,
			'show_title_overlay'       => ! empty( $_POST['show_title_overlay'] ) ? '1' : '0',
			'show_privacy_badge'       => ! empty( $_POST['show_privacy_badge'] ) ? '1' : '0',
			'schema_mode'              => $schema_mode,
			'enable_legacy_lyte'       => ! empty( $_POST['enable_legacy_lyte'] ) ? '1' : '0',
			'delete_data_on_uninstall' => ! empty( $_POST['delete_data_on_uninstall'] ) ? '1' : '0',
		);

		update_option( Gawao_Lite_Embed_Facade::OPTION_KEY, $new_settings );
		Gawao_Lite_Embed_Thumb_Cache::ensure_cache_dir();
		self::$just_saved = true;
	}

	/**
	 * Enqueue Zero-jQuery admin CSS & JS only on the Gawao Lite Video settings screen.
	 *
	 * @param string $hook Current admin hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-lite-embed' ) ) {
			return;
		}

		wp_enqueue_style(
			'gawao-lite-embed-front-preview',
			GAWAO_LITE_EMBED_URL . 'assets/lite-embed.css',
			array(),
			GAWAO_LITE_EMBED_VERSION
		);

		wp_enqueue_style(
			'gawao-lite-embed-admin',
			GAWAO_LITE_EMBED_URL . 'assets/embed-admin.css',
			array(),
			GAWAO_LITE_EMBED_VERSION
		);

		wp_enqueue_script(
			'gawao-lite-embed-front-preview-js',
			GAWAO_LITE_EMBED_URL . 'assets/lite-embed.js',
			array(),
			GAWAO_LITE_EMBED_VERSION,
			true
		);

		wp_enqueue_script(
			'gawao-lite-embed-admin-js',
			GAWAO_LITE_EMBED_URL . 'assets/embed-admin.js',
			array(),
			GAWAO_LITE_EMBED_VERSION,
			true
		);

		$lang     = Gawao_Lite_Embed_I18n::get_lang( false );
		$settings = Gawao_Lite_Embed_Facade::get_settings();

		wp_localize_script(
			'gawao-lite-embed-admin-js',
			'GawaoLiteEmbedAdmin',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'gawao_lite_embed_admin_nonce' ),
				'playStyle'   => $settings['play_button_style'],
				'fallbackSvg' => Gawao_Lite_Embed_Thumb_Cache::get_fallback_svg_data_uri(),
				'i18n'        => array(
					'clearing'  => Gawao_Lite_Embed_I18n::t( 'clearing_cache', $lang ),
					'migrating' => Gawao_Lite_Embed_I18n::t( 'migrating', $lang ),
					'copied'    => Gawao_Lite_Embed_I18n::t( 'copied', $lang ),
				),
			)
		);
	}

	/**
	 * AJAX: 1-Click Clear Cached WebP Thumbnails.
	 */
	public static function ajax_clear_cache() {
		check_ajax_referer( 'gawao_lite_embed_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$deleted = Gawao_Lite_Embed_Thumb_Cache::clear_cache();
		$stats   = Gawao_Lite_Embed_Thumb_Cache::get_cache_stats();
		$lang    = Gawao_Lite_Embed_I18n::get_lang( false );

		wp_send_json_success(
			array(
				'deleted'        => $deleted,
				'count'          => $stats['count'],
				'formatted_size' => $stats['formatted_size'],
				'message'        => Gawao_Lite_Embed_I18n::t( 'cache_cleared', $lang ) . ' (' . $deleted . ')',
			)
		);
	}

	/**
	 * AJAX: 1-Click Legacy Plugin Migration (WP YouTube Lyte / Lazy Load for Videos).
	 */
	public static function ajax_migrate_legacy() {
		check_ajax_referer( 'gawao_lite_embed_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$result  = Gawao_Lite_Embed_Migrator::run_migration();
		$lang    = Gawao_Lite_Embed_I18n::get_lang( false );
		$sources = ! empty( $result['imported_sources'] ) ? implode( ', ', $result['imported_sources'] ) : 'Compatibility Alias';

		$msg = 'th' === $lang
			? sprintf( 'นำเข้าการตั้งค่าเรียบร้อย (%1$s) — เปิดใช้งานโหมดรองรับโพสต์เก่า [lyte] จำนวน %2$d โพสต์แล้ว', $sources, (int) $result['lyte_post_count'] )
			: sprintf( 'Imported legacy settings (%1$s) — [lyte] & httpv:// compatibility active across %2$d posts.', $sources, (int) $result['lyte_post_count'] );

		wp_send_json_success(
			array(
				'message' => $msg,
				'result'  => $result,
			)
		);
	}

	/**
	 * Register per-post "Dedicated Video Watch Page" sidebar Meta Box for GSC Video SEO compliance.
	 */
	public static function register_watch_page_meta_box() {
		$post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $post_types['attachment'] );

		$title = Gawao_Lite_Embed_I18n::t( 'meta_box_title' );

		foreach ( $post_types as $pt ) {
			add_meta_box(
				'gawao-lite-embed-watch-page',
				$title,
				array( __CLASS__, 'render_watch_page_meta_box' ),
				$pt,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the per-post Watch Page SEO Meta Box.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_watch_page_meta_box( $post ) {
		wp_nonce_field( 'gawao_lite_embed_watch_meta', 'gawao_lite_embed_watch_meta_nonce' );

		$is_watch     = '1' === (string) get_post_meta( $post->ID, Gawao_Lite_Embed_Facade::META_WATCH_PAGE, true );
		$custom_title = (string) get_post_meta( $post->ID, Gawao_Lite_Embed_Facade::META_SCHEMA_TITLE, true );
		$custom_desc  = (string) get_post_meta( $post->ID, Gawao_Lite_Embed_Facade::META_SCHEMA_DESC, true );
		$lang         = Gawao_Lite_Embed_I18n::get_lang( false );
		?>
		<p style="margin:6px 0 8px;">
			<label style="display:flex;align-items:flex-start;gap:7px;font-weight:600;">
				<input type="checkbox" name="gawao_le_watch_page" value="1" <?php checked( $is_watch ); ?> style="margin-top:2px;" />
				<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'meta_watch_label', $lang ) ); ?></span>
			</label>
		</p>
		<p class="description" style="margin:0 0 10px;font-size:12px;">
			<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'meta_watch_help', $lang ) ); ?>
		</p>
		<p style="margin:0 0 8px;">
			<label for="gawao_le_schema_title" style="display:block;font-size:12px;font-weight:600;margin-bottom:3px;">
				<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'meta_custom_title', $lang ) ); ?>
			</label>
			<input type="text" id="gawao_le_schema_title" name="gawao_le_schema_title" value="<?php echo esc_attr( $custom_title ); ?>" class="widefat" />
		</p>
		<p style="margin:0;">
			<label for="gawao_le_schema_desc" style="display:block;font-size:12px;font-weight:600;margin-bottom:3px;">
				<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'meta_custom_desc', $lang ) ); ?>
			</label>
			<textarea id="gawao_le_schema_desc" name="gawao_le_schema_desc" rows="2" class="widefat"><?php echo esc_textarea( $custom_desc ); ?></textarea>
		</p>
		<?php
	}

	/**
	 * Save per-post Dedicated Watch Page meta fields.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save_watch_page_meta_box( $post_id, $post ) {
		if ( ! isset( $_POST['gawao_lite_embed_watch_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_lite_embed_watch_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gawao_lite_embed_watch_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['gawao_le_watch_page'] ) ) {
			update_post_meta( $post_id, Gawao_Lite_Embed_Facade::META_WATCH_PAGE, '1' );
		} else {
			delete_post_meta( $post_id, Gawao_Lite_Embed_Facade::META_WATCH_PAGE );
		}

		$schema_title = isset( $_POST['gawao_le_schema_title'] ) ? sanitize_text_field( wp_unslash( $_POST['gawao_le_schema_title'] ) ) : '';
		if ( '' !== $schema_title ) {
			update_post_meta( $post_id, Gawao_Lite_Embed_Facade::META_SCHEMA_TITLE, $schema_title );
		} else {
			delete_post_meta( $post_id, Gawao_Lite_Embed_Facade::META_SCHEMA_TITLE );
		}

		$schema_desc = isset( $_POST['gawao_le_schema_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['gawao_le_schema_desc'] ) ) : '';
		if ( '' !== $schema_desc ) {
			update_post_meta( $post_id, Gawao_Lite_Embed_Facade::META_SCHEMA_DESC, $schema_desc );
		} else {
			delete_post_meta( $post_id, Gawao_Lite_Embed_Facade::META_SCHEMA_DESC );
		}
	}

	/**
	 * Render the main Gawao Suite admin dashboard page.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang        = Gawao_Lite_Embed_I18n::get_lang( false );
		$settings    = Gawao_Lite_Embed_Facade::get_settings();
		$cache_stats = Gawao_Lite_Embed_Thumb_Cache::get_cache_stats();
		$legacy      = Gawao_Lite_Embed_Migrator::get_legacy_status();

		$css_bytes   = file_exists( GAWAO_LITE_EMBED_DIR . 'assets/lite-embed.css' ) ? (int) filesize( GAWAO_LITE_EMBED_DIR . 'assets/lite-embed.css' ) : 0;
		$js_bytes    = file_exists( GAWAO_LITE_EMBED_DIR . 'assets/lite-embed.js' ) ? (int) filesize( GAWAO_LITE_EMBED_DIR . 'assets/lite-embed.js' ) : 0;
		$asset_kb    = number_format_i18n( ( $css_bytes + $js_bytes ) / 1024, 2 ) . ' KB';

		$is_proxy    = '1' === (string) $settings['local_webp_proxy'];
		$is_nocookie = '1' === (string) $settings['privacy_nocookie'];

		if ( $is_proxy && $is_nocookie ) {
			$priv_kpi = Gawao_Lite_Embed_I18n::t( 'privacy_full', $lang );
		} elseif ( $is_nocookie ) {
			$priv_kpi = Gawao_Lite_Embed_I18n::t( 'privacy_nocookie_only', $lang );
		} else {
			$priv_kpi = Gawao_Lite_Embed_I18n::t( 'privacy_standard', $lang );
		}

		$schema_map = array(
			'watch_only' => Gawao_Lite_Embed_I18n::t( 'schema_watch_short', $lang ),
			'always'     => Gawao_Lite_Embed_I18n::t( 'schema_always_short', $lang ),
			'off'        => Gawao_Lite_Embed_I18n::t( 'schema_off_short', $lang ),
		);
		$schema_kpi = isset( $schema_map[ $settings['schema_mode'] ] ) ? $schema_map[ $settings['schema_mode'] ] : $schema_map['watch_only'];
		?>
		<div class="wrap gawao-le-wrap">
			<!-- Header Card -->
			<div class="gawao-le-header">
				<div class="gawao-le-brand">
					<div class="gawao-le-logo">
						<span class="dashicons dashicons-format-video"></span>
					</div>
					<div>
						<h1>
							<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'page_title', $lang ) ); ?>
							<span class="gawao-le-pill">v<?php echo esc_html( GAWAO_LITE_EMBED_VERSION ); ?></span>
							<?php if ( $is_proxy ) : ?>
								<span class="gawao-le-pill is-green"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'badge_privacy_on', $lang ) ); ?></span>
							<?php endif; ?>
							<span class="gawao-le-pill is-green"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'badge_cf_hit', $lang ) ); ?></span>
						</h1>
						<p class="gawao-le-sub"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'page_subtitle', $lang ) ); ?></p>
					</div>
				</div>
				<div class="gawao-le-actions">
					<button type="button" class="button gawao-le-btn js-gle-clear-cache">
						<span class="dashicons dashicons-trash"></span>
						<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'btn_clear_cache', $lang ) ); ?></span>
					</button>
				</div>
			</div>

			<?php if ( self::$just_saved ) : ?>
				<div class="gawao-le-toast is-ok">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'saved_toast', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- KPI Stats Grid -->
			<div class="gawao-le-stats">
				<div class="gawao-le-stat">
					<span class="gawao-le-stat-label"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'kpi_cached_thumbs', $lang ) ); ?></span>
					<span class="gawao-le-stat-val is-blue" id="gle-kpi-cache-count"><?php echo esc_html( number_format_i18n( $cache_stats['count'] ) . ' files' ); ?></span>
					<span class="gawao-le-stat-meta" id="gle-kpi-cache-size"><?php echo esc_html( $cache_stats['formatted_size'] . ' (/uploads/' . Gawao_Lite_Embed_Thumb_Cache::CACHE_SUBDIR . '/)' ); ?></span>
				</div>
				<div class="gawao-le-stat">
					<span class="gawao-le-stat-label"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'kpi_weight_saved', $lang ) ); ?></span>
					<span class="gawao-le-stat-val is-green">~820 KB</span>
					<span class="gawao-le-stat-meta"><?php echo esc_html( 'CSS + JS payload: ' . $asset_kb . ' (< 5 KB budget)' ); ?></span>
				</div>
				<div class="gawao-le-stat">
					<span class="gawao-le-stat-label"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'kpi_privacy_mode', $lang ) ); ?></span>
					<span class="gawao-le-stat-val is-text"><?php echo esc_html( $priv_kpi ); ?></span>
					<span class="gawao-le-stat-meta"><?php echo esc_html( $cache_stats['webp_supported'] ? 'GD/Imagick WebP Encoder Ready' : 'Local JPEG Fallback Ready' ); ?></span>
				</div>
				<div class="gawao-le-stat">
					<span class="gawao-le-stat-label"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'kpi_schema_policy', $lang ) ); ?></span>
					<span class="gawao-le-stat-val is-text"><?php echo esc_html( $schema_kpi ); ?></span>
					<span class="gawao-le-stat-meta">Google Search Console Dec 2023+ Policy</span>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<div class="gawao-le-tabs" role="tablist">
				<button type="button" class="gawao-le-tab is-active" data-tab="facade">
					<span class="dashicons dashicons-shield"></span>
					<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'tab_facade', $lang ) ); ?></span>
				</button>
				<button type="button" class="gawao-le-tab" data-tab="builder">
					<span class="dashicons dashicons-playlist-video"></span>
					<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'tab_builder', $lang ) ); ?></span>
				</button>
				<button type="button" class="gawao-le-tab" data-tab="seo">
					<span class="dashicons dashicons-chart-area"></span>
					<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'tab_seo_migrate', $lang ) ); ?></span>
				</button>
			</div>

			<form method="post" action="">
				<?php wp_nonce_field( 'gawao_lite_embed_save_settings', 'gawao_lite_embed_nonce' ); ?>

				<!-- TAB 1: Facade & GDPR Privacy Settings -->
				<div class="gawao-le-panel is-active" data-panel="facade">
					<div class="gawao-le-card">
						<h2 class="gawao-le-card-title">
							<span class="dashicons dashicons-performance"></span>
							<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'card_engine_title', $lang ) ); ?></span>
						</h2>
						<p class="gawao-le-lead"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'card_engine_lead', $lang ) ); ?></p>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="enable_auto_facade" value="1" <?php checked( '1', (string) $settings['enable_auto_facade'] ); ?> />
								<div>
									<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_auto_facade', $lang ) ); ?></span>
									<p class="gawao-le-help"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'desc_auto_facade', $lang ) ); ?></p>
								</div>
							</label>
						</div>

						<div class="gawao-le-row">
							<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_providers', $lang ) ); ?></span>
							<div class="gawao-le-inline-controls">
								<label class="gawao-le-check">
									<input type="checkbox" name="enable_youtube" value="1" <?php checked( '1', (string) $settings['enable_youtube'] ); ?> />
									<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_youtube', $lang ) ); ?></span>
								</label>
								<label class="gawao-le-check">
									<input type="checkbox" name="enable_vimeo" value="1" <?php checked( '1', (string) $settings['enable_vimeo'] ); ?> />
									<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_vimeo', $lang ) ); ?></span>
								</label>
							</div>
						</div>
					</div>

					<div class="gawao-le-card">
						<h2 class="gawao-le-card-title">
							<span class="dashicons dashicons-lock"></span>
							<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'card_gdpr_title', $lang ) ); ?></span>
						</h2>
						<p class="gawao-le-lead"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'card_gdpr_lead', $lang ) ); ?></p>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="local_webp_proxy" value="1" <?php checked( '1', (string) $settings['local_webp_proxy'] ); ?> />
								<div>
									<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_local_proxy', $lang ) ); ?></span>
									<p class="gawao-le-help"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'desc_local_proxy', $lang ) ); ?></p>
								</div>
							</label>
							<div class="gawao-le-inline-controls" style="margin-left:27px;margin-top:12px;">
								<label for="gle-webp-quality" style="font-size:13px;font-weight:600;">
									<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_webp_quality', $lang ) ); ?>:
								</label>
								<input type="number" id="gle-webp-quality" name="webp_quality" min="50" max="95" value="<?php echo esc_attr( (string) $settings['webp_quality'] ); ?>" class="gawao-le-input" style="width:90px;" />
								<button type="button" class="button gawao-le-btn js-gle-clear-cache">
									<span class="dashicons dashicons-trash"></span>
									<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'btn_clear_cache', $lang ) ); ?></span>
								</button>
								<span id="gle-cache-msg" style="display:none;font-size:12.5px;font-weight:600;color:#16a34a;"></span>
							</div>
						</div>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="privacy_nocookie" value="1" <?php checked( '1', (string) $settings['privacy_nocookie'] ); ?> />
								<div>
									<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_nocookie', $lang ) ); ?></span>
									<p class="gawao-le-help"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'desc_nocookie', $lang ) ); ?></p>
								</div>
							</label>
						</div>
					</div>

					<div class="gawao-le-card">
						<h2 class="gawao-le-card-title">
							<span class="dashicons dashicons-art"></span>
							<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'card_ui_title', $lang ) ); ?></span>
						</h2>

						<div class="gawao-le-row">
							<label for="gle-play-style" class="gawao-le-check-title" style="margin-bottom:6px;">
								<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_play_style', $lang ) ); ?>
							</label>
							<select id="gle-play-style" name="play_button_style" class="gawao-le-select" style="max-width:360px;">
								<option value="youtube" <?php selected( 'youtube', $settings['play_button_style'] ); ?>><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'style_youtube', $lang ) ); ?></option>
								<option value="brand" <?php selected( 'brand', $settings['play_button_style'] ); ?>><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'style_brand', $lang ) ); ?></option>
								<option value="minimal" <?php selected( 'minimal', $settings['play_button_style'] ); ?>><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'style_minimal', $lang ) ); ?></option>
							</select>
						</div>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="show_title_overlay" value="1" <?php checked( '1', (string) $settings['show_title_overlay'] ); ?> />
								<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_title_overlay', $lang ) ); ?></span>
							</label>
						</div>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="show_privacy_badge" value="1" <?php checked( '1', (string) $settings['show_privacy_badge'] ); ?> />
								<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_privacy_badge', $lang ) ); ?></span>
							</label>
						</div>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="delete_data_on_uninstall" value="1" <?php checked( '1', (string) $settings['delete_data_on_uninstall'] ); ?> />
								<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_uninstall_clean', $lang ) ); ?></span>
							</label>
						</div>
					</div>
				</div>

				<!-- TAB 2: Interactive Shortcode & Chapters Builder (with Live Preview!) -->
				<div class="gawao-le-panel" data-panel="builder">
					<div class="gawao-le-card">
						<h2 class="gawao-le-card-title">
							<span class="dashicons dashicons-shortcode"></span>
							<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'builder_title', $lang ) ); ?></span>
						</h2>
						<p class="gawao-le-lead"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'builder_lead', $lang ) ); ?></p>

						<div class="gawao-le-builder-grid">
							<div>
								<div class="gawao-le-form-group">
									<label for="gle-b-url"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_url', $lang ) ); ?></label>
									<input type="url" id="gle-b-url" class="gawao-le-input" value="https://www.youtube.com/watch?v=M7lc1UVf-VE" placeholder="https://youtu.be/..." />
								</div>

								<div class="gawao-le-form-group">
									<label for="gle-b-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_title', $lang ) ); ?></label>
									<input type="text" id="gle-b-title" class="gawao-le-input" value="Complete Setup & Speed Optimization Guide" />
								</div>

								<div class="gawao-le-inline-controls" style="margin-bottom:14px;">
									<div style="flex:1;min-width:160px;">
										<label for="gle-b-aspect" style="display:block;font-size:13px;font-weight:600;margin-bottom:5px;"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_aspect', $lang ) ); ?></label>
										<select id="gle-b-aspect" class="gawao-le-select">
											<option value="auto">Auto (16:9 / 9:16 Shorts)</option>
											<option value="16:9">16:9 Widescreen</option>
											<option value="9:16">9:16 Vertical Shorts</option>
											<option value="4:3">4:3 Classic</option>
											<option value="1:1">1:1 Square</option>
										</select>
									</div>
									<div style="flex:1;min-width:180px;">
										<label for="gle-b-schema" style="display:block;font-size:13px;font-weight:600;margin-bottom:5px;"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_schema', $lang ) ); ?></label>
										<select id="gle-b-schema" class="gawao-le-select">
											<option value="auto">auto (Follow Global Policy)</option>
											<option value="yes">yes (Dedicated Watch Page)</option>
											<option value="no">no (Suppress Schema)</option>
										</select>
									</div>
								</div>

								<div class="gawao-le-form-group">
									<label for="gle-b-chapters"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_chapters', $lang ) ); ?></label>
									<textarea id="gle-b-chapters" rows="4" class="gawao-le-textarea"><?php echo esc_textarea( "00:00 Overview\n01:25 Configuration\n03:40 Verification" ); ?></textarea>
								</div>

								<div class="gawao-le-form-group" style="margin-bottom:0;">
									<label><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_output', $lang ) ); ?></label>
									<div id="gle-b-code" class="gawao-le-code-box"></div>
									<button type="button" id="gle-b-copy" class="button gawao-le-btn">
										<span class="dashicons dashicons-clipboard"></span>
										<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'btn_copy', $lang ) ); ?></span>
									</button>
								</div>
							</div>

							<!-- Live Interactive Facade Preview -->
							<div>
								<label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">
									<?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'b_preview', $lang ) ); ?>
								</label>
								<div class="gawao-le-preview-shell">
									<div id="gle-b-preview-wrap" class="gawao-lite-video-wrap">
										<div id="gle-b-preview-box" class="gawao-lite-video gle-ar-16-9 gle-btn-<?php echo esc_attr( $settings['play_button_style'] ); ?>" data-gle-embed="https://www.youtube-nocookie.com/embed/M7lc1UVf-VE?rel=0&amp;playsinline=1" data-provider="youtube" data-start="0" data-title="Video preview">
											<img id="gle-b-preview-img" class="gle-poster" src="<?php echo esc_attr( Gawao_Lite_Embed_Thumb_Cache::get_fallback_svg_data_uri() ); ?>" alt="Video preview" />
											<div id="gle-b-preview-title" class="gle-title">Complete Setup &amp; Speed Optimization Guide</div>
											<button type="button" class="gle-play" aria-label="Play video">
												<?php echo Gawao_Lite_Embed_Facade::get_play_icon_svg( $settings['play_button_style'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</button>
										</div>
										<nav id="gle-b-preview-chaps" class="gle-chapters" data-for="gle-b-preview-box" aria-label="Video chapters"></nav>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- TAB 3: GSC Video SEO Guide & 1-Click Migration -->
				<div class="gawao-le-panel" data-panel="seo">
					<div class="gawao-le-card">
						<h2 class="gawao-le-card-title">
							<span class="dashicons dashicons-google"></span>
							<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_card_title', $lang ) ); ?></span>
						</h2>
						<p class="gawao-le-lead"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_card_lead', $lang ) ); ?></p>

						<div class="gawao-le-radio-grid">
							<label class="gawao-le-radio-card">
								<input type="radio" name="schema_mode" value="watch_only" <?php checked( 'watch_only', $settings['schema_mode'] ); ?> />
								<div>
									<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_mode_watch', $lang ) ); ?></span>
									<p class="gawao-le-help"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_mode_watch_desc', $lang ) ); ?></p>
								</div>
							</label>

							<label class="gawao-le-radio-card">
								<input type="radio" name="schema_mode" value="always" <?php checked( 'always', $settings['schema_mode'] ); ?> />
								<div>
									<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_mode_always', $lang ) ); ?></span>
									<p class="gawao-le-help"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_mode_always_desc', $lang ) ); ?></p>
								</div>
							</label>

							<label class="gawao-le-radio-card">
								<input type="radio" name="schema_mode" value="off" <?php checked( 'off', $settings['schema_mode'] ); ?> />
								<div>
									<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_mode_off', $lang ) ); ?></span>
									<p class="gawao-le-help"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'seo_mode_off_desc', $lang ) ); ?></p>
								</div>
							</label>
						</div>
					</div>

					<div class="gawao-le-card">
						<h2 class="gawao-le-card-title">
							<span class="dashicons dashicons-migrate"></span>
							<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'mig_card_title', $lang ) ); ?></span>
						</h2>
						<p class="gawao-le-lead"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'mig_card_lead', $lang ) ); ?></p>

						<div class="gawao-le-status-box">
							<strong>WP YouTube Lyte:</strong>
							<?php echo esc_html( $legacy['has_lyte_options'] ? 'Detected in database' : 'No legacy options detected' ); ?>
							&nbsp;&middot;&nbsp;
							<strong>Lazy Load for Videos:</strong>
							<?php echo esc_html( $legacy['has_llv_options'] ? 'Detected in database' : 'No legacy options detected' ); ?>
							&nbsp;&middot;&nbsp;
							<strong>[lyte] / httpv:// Posts:</strong>
							<?php echo esc_html( number_format_i18n( $legacy['lyte_post_count'] ) ); ?>
							<?php if ( '' !== $legacy['last_migrated'] ) : ?>
								&nbsp;&middot;&nbsp;
								<strong>Last Imported:</strong> <?php echo esc_html( $legacy['last_migrated'] ); ?>
							<?php endif; ?>
						</div>

						<div class="gawao-le-row">
							<label class="gawao-le-check">
								<input type="checkbox" name="enable_legacy_lyte" value="1" <?php checked( '1', (string) $settings['enable_legacy_lyte'] ); ?> />
								<span class="gawao-le-check-title"><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'lbl_legacy_lyte', $lang ) ); ?></span>
							</label>
						</div>

						<div class="gawao-le-inline-controls" style="margin-top:12px;">
							<button type="button" id="gle-btn-migrate" class="button gawao-le-btn">
								<span class="dashicons dashicons-database-import"></span>
								<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'btn_migrate', $lang ) ); ?></span>
							</button>
							<span id="gle-migrate-result" style="display:none;font-size:13px;font-weight:600;color:#16a34a;"></span>
						</div>
					</div>
				</div>

				<div class="gawao-le-save-bar">
					<button type="submit" name="gawao_lite_embed_submit" value="1" class="button button-primary gawao-le-btn-primary">
						<span class="dashicons dashicons-saved"></span>
						<span><?php echo esc_html( Gawao_Lite_Embed_I18n::t( 'btn_save', $lang ) ); ?></span>
					</button>
				</div>
			</form>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Lite Video &amp; Embed Facade v<?php echo esc_html( GAWAO_LITE_EMBED_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}
}
