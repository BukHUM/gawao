<?php
/**
 * Gawao Instant Search — Gawao Suite Admin UI, Live Test & 1-Click AJAX Index Rebuild
 *
 * @package Gawao_Instant_Search
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Search_Admin {

	/**
	 * Whether settings were saved in the current request.
	 *
	 * @var bool
	 */
	private static $just_saved = false;

	/**
	 * Register admin hooks & AJAX handlers.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( __CLASS__, 'handle_settings_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_gawao_instant_search_rebuild', array( __CLASS__, 'ajax_rebuild_index' ) );
	}

	/**
	 * Handle settings POST submission and rebuild static JSON index.
	 */
	public static function handle_settings_save() {
		if ( empty( $_POST['gawao_is_save_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gawao_is_save_settings', 'gawao_is_nonce' );

		$public_pts = self::get_selectable_post_types();
		$valid_slugs = array_keys( $public_pts );

		$raw_pts      = isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] )
			? wp_unslash( $_POST['post_types'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			: array();
		$selected_pts = array();
		foreach ( $raw_pts as $pt ) {
			$clean_pt = sanitize_key( (string) $pt );
			if ( in_array( $clean_pt, $valid_slugs, true ) ) {
				$selected_pts[] = $clean_pt;
			}
		}
		if ( empty( $selected_pts ) ) {
			$selected_pts = array( 'post', 'page' );
		}

		$accent = isset( $_POST['accent_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['accent_color'] ) ) : '#1a73e8';
		if ( ! $accent ) {
			$accent = '#1a73e8';
		}

		$max_results = isset( $_POST['max_results'] ) ? absint( $_POST['max_results'] ) : 12;
		$max_results = max( 5, min( 30, $max_results ) );

		$raw_pinned   = isset( $_POST['pinned_links'] ) ? (string) wp_unslash( $_POST['pinned_links'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean_lines  = array();
		$pinned_lines = preg_split( '/\r\n|\r|\n/', $raw_pinned );
		if ( is_array( $pinned_lines ) ) {
			foreach ( $pinned_lines as $line ) {
				$trimmed = trim( wp_strip_all_tags( $line ) );
				if ( '' !== $trimmed ) {
					$clean_lines[] = $trimmed;
				}
			}
		}

		$new_settings = array(
			'enabled'             => ! empty( $_POST['enabled'] ) ? '1' : '0',
			'post_types'          => array_values( array_unique( $selected_pts ) ),
			'exclude_noindex'     => ! empty( $_POST['exclude_noindex'] ) ? '1' : '0',
			'include_thumbnails'  => ! empty( $_POST['include_thumbnails'] ) ? '1' : '0',
			'relative_urls'       => ! empty( $_POST['relative_urls'] ) ? '1' : '0',
			'shortcut_ctrl_k'     => ! empty( $_POST['shortcut_ctrl_k'] ) ? '1' : '0',
			'shortcut_slash'      => ! empty( $_POST['shortcut_slash'] ) ? '1' : '0',
			'hijack_theme_search' => ! empty( $_POST['hijack_theme_search'] ) ? '1' : '0',
			'accent_color'        => $accent,
			'max_results'         => $max_results,
			'pinned_links'        => implode( "\n", $clean_lines ),
		);

		update_option( Gawao_Search_Indexer::OPTION_SETTINGS, $new_settings );
		Gawao_Search_Indexer::rebuild_all();
		self::$just_saved = true;
	}

	/**
	 * Enqueue admin CSS, Vanilla JS, and live Command Palette preview on the Instant Search settings screen.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-instant-search' ) ) {
			return;
		}

		wp_enqueue_style(
			'gawao-instant-search-admin',
			GAWAO_INSTANT_SEARCH_URL . 'assets/search-admin.css',
			array(),
			GAWAO_INSTANT_SEARCH_VERSION
		);

		wp_enqueue_script(
			'gawao-instant-search-admin',
			GAWAO_INSTANT_SEARCH_URL . 'assets/search-admin.js',
			array(),
			GAWAO_INSTANT_SEARCH_VERSION,
			true
		);

		$lang = Gawao_Search_I18n::get_admin_lang();
		wp_localize_script(
			'gawao-instant-search-admin',
			'GawaoSearchAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gawao_is_admin_ajax' ),
				'homeUrl' => home_url( '/' ),
				'i18n'    => array(
					'rebuilding'  => Gawao_Search_I18n::admin( 'rebuilding', $lang ),
					'rebuildDone' => Gawao_Search_I18n::admin( 'rebuild_done', $lang ),
					'rebuildBtn'  => Gawao_Search_I18n::admin( 'btn_rebuild_now', $lang ),
					'copy'        => Gawao_Search_I18n::admin( 'copy', $lang ),
					'copied'      => Gawao_Search_I18n::admin( 'copied', $lang ),
				),
			)
		);

		// Enqueue actual frontend Command Palette so "Test Command Palette Live" works immediately inside admin.
		Gawao_Search_Frontend::enqueue_palette_assets( true );
	}

	/**
	 * AJAX handler: 1-Click "Rebuild Static Index Now".
	 */
	public static function ajax_rebuild_index() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'gawao_is_admin_ajax', 'nonce' );

		$t0      = microtime( true );
		$meta    = Gawao_Search_Indexer::rebuild_all();
		$elapsed = round( ( microtime( true ) - $t0 ) * 1000, 1 );
		$loc     = Gawao_Search_Indexer::get_storage_location();

		$rows = array();
		foreach ( $meta['files'] as $shard => $info ) {
			$kb      = round( $info['bytes'] / 1024, 1 );
			$gzip_kb = round( ( $info['bytes'] * 0.32 ) / 1024, 1 );
			$rows[]  = array(
				'shard'   => strtoupper( $shard ),
				'file'    => $info['file'],
				'url'     => trailingslashit( $loc['url'] ) . $info['file'] . '?v=' . $info['hash'],
				'count'   => (int) $info['count'],
				'size'    => number_format_i18n( $kb, 1 ) . ' KB (~' . number_format_i18n( max( 0.2, $gzip_kb ), 1 ) . ' KB gzip)',
				'updated' => wp_date( 'Y-m-d H:i:s', (int) $info['updated'] ),
			);
		}

		$file_count = count( $meta['files'] );
		$total_kb   = number_format_i18n( round( $meta['total_bytes'] / 1024, 1 ), 1 );

		wp_send_json_success(
			array(
				'totalItems' => number_format_i18n( (int) $meta['total_items'] ),
				'filesLabel' => sprintf( '%d %s · %s KB', $file_count, 1 === $file_count ? 'file' : 'files', $total_kb ),
				'elapsedMs'  => $elapsed,
				'rows'       => $rows,
			)
		);
	}

	/**
	 * Return public selectable post types (excluding `attachment`).
	 *
	 * @return array<string, WP_Post_Type>
	 */
	private static function get_selectable_post_types() {
		$objects = get_post_types( array( 'public' => true ), 'objects' );
		unset( $objects['attachment'] );
		return $objects;
	}

	/**
	 * Render the Gawao Suite Admin Settings Screen.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang       = Gawao_Search_I18n::get_admin_lang();
		$settings   = Gawao_Search_Indexer::get_settings();
		$meta       = Gawao_Search_Indexer::get_index_meta();
		if ( empty( $meta['files'] ) ) {
			$meta = Gawao_Search_Indexer::rebuild_all();
		}

		$loc        = Gawao_Search_Indexer::get_storage_location();
		$lang_cfg   = Gawao_Search_Indexer::get_language_config();
		$post_types = self::get_selectable_post_types();

		$file_count = count( $meta['files'] );
		$total_kb   = number_format_i18n( round( (int) $meta['total_bytes'] / 1024, 1 ), 1 );
		$files_kpi  = sprintf( '%d %s · %s KB', $file_count, 1 === $file_count ? 'file' : 'files', $total_kb );

		$active_langs_display = 'single' === $lang_cfg['mode']
			? strtoupper( Gawao_Search_I18n::get_frontend_lang() )
			: implode( ', ', array_map( 'strtoupper', $lang_cfg['languages'] ) );

		$active_tab = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( $_POST['active_tab'] ) ) : 'index'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! in_array( $active_tab, array( 'index', 'ux', 'shortcode' ), true ) ) {
			$active_tab = 'index';
		}
		?>
		<div class="wrap gis-admin-wrap">

			<?php if ( self::$just_saved ) : ?>
				<div class="gis-toast is-success">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_Search_I18n::admin( 'saved_notice', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- Gawao Suite Header Card -->
			<div class="gis-header">
				<div class="gis-brand">
					<div class="gis-logo">
						<span class="dashicons dashicons-search"></span>
					</div>
					<div>
						<h1>
							<?php echo esc_html( Gawao_Search_I18n::admin( 'page_title', $lang ) ); ?>
							<span class="gis-pill">v<?php echo esc_html( GAWAO_INSTANT_SEARCH_VERSION ); ?></span>
							<span class="gis-pill is-green"><?php echo esc_html( Gawao_Search_I18n::admin( 'badge_zero_db', $lang ) ); ?></span>
						</h1>
						<p class="gis-sub"><?php echo esc_html( Gawao_Search_I18n::admin( 'page_subtitle', $lang ) ); ?></p>
					</div>
				</div>
				<div class="gis-header-actions">
					<button type="button" class="button" id="gis-btn-test-top">
						<span class="dashicons dashicons-visibility"></span>
						<span><?php echo esc_html( Gawao_Search_I18n::admin( 'btn_test_live', $lang ) ); ?></span>
					</button>
					<button type="button" class="button button-primary" id="gis-btn-rebuild-top">
						<span class="dashicons dashicons-update"></span>
						<span class="gis-rebuild-lbl"><?php echo esc_html( Gawao_Search_I18n::admin( 'btn_rebuild_now', $lang ) ); ?></span>
					</button>
				</div>
			</div>

			<!-- 4 KPI Cards -->
			<div class="gis-kpi-grid">
				<div class="gis-kpi-card">
					<div class="gis-kpi-label"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_items', $lang ) ); ?></div>
					<div class="gis-kpi-value" id="gis-kpi-items"><?php echo esc_html( number_format_i18n( (int) $meta['total_items'] ) ); ?></div>
					<div class="gis-kpi-sub"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_items_sub', $lang ) ); ?></div>
				</div>

				<div class="gis-kpi-card">
					<div class="gis-kpi-label"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_files', $lang ) ); ?></div>
					<div class="gis-kpi-value is-blue" id="gis-kpi-files"><?php echo esc_html( $files_kpi ); ?></div>
					<div class="gis-kpi-sub"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_files_sub', $lang ) ); ?></div>
				</div>

				<div class="gis-kpi-card">
					<div class="gis-kpi-label"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_db', $lang ) ); ?></div>
					<div class="gis-kpi-value is-green">0</div>
					<div class="gis-kpi-sub"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_db_sub', $lang ) ); ?></div>
				</div>

				<div class="gis-kpi-card">
					<div class="gis-kpi-label"><?php echo esc_html( Gawao_Search_I18n::admin( 'kpi_langs', $lang ) ); ?></div>
					<div class="gis-kpi-value"><?php echo esc_html( $active_langs_display ); ?></div>
					<div class="gis-kpi-sub">
						<?php echo esc_html( strtoupper( $lang_cfg['mode'] ) . ' · ' . Gawao_Search_I18n::admin( 'kpi_langs_sub', $lang ) ); ?>
					</div>
				</div>
			</div>

			<!-- 3-Tab Navigation -->
			<div class="gis-tabs" role="tablist">
				<button type="button" class="gis-tab<?php echo 'index' === $active_tab ? ' is-active' : ''; ?>" data-tab="index">
					<span class="dashicons dashicons-database-view"></span>
					<span><?php echo esc_html( Gawao_Search_I18n::admin( 'tab_index', $lang ) ); ?></span>
				</button>
				<button type="button" class="gis-tab<?php echo 'ux' === $active_tab ? ' is-active' : ''; ?>" data-tab="ux">
					<span class="dashicons dashicons-admin-customizer"></span>
					<span><?php echo esc_html( Gawao_Search_I18n::admin( 'tab_ux', $lang ) ); ?></span>
				</button>
				<button type="button" class="gis-tab<?php echo 'shortcode' === $active_tab ? ' is-active' : ''; ?>" data-tab="shortcode">
					<span class="dashicons dashicons-shortcode"></span>
					<span><?php echo esc_html( Gawao_Search_I18n::admin( 'tab_shortcode', $lang ) ); ?></span>
				</button>
			</div>

			<form method="post" action="" id="gis-settings-form">
				<?php wp_nonce_field( 'gawao_is_save_settings', 'gawao_is_nonce' ); ?>
				<input type="hidden" name="active_tab" id="gis-active-tab-input" value="<?php echo esc_attr( $active_tab ); ?>">

				<!-- TAB 1: Index Status & Post Types -->
				<div class="gis-panel<?php echo 'index' === $active_tab ? ' is-active' : ''; ?>" data-panel="index">
					<div class="gis-card">
						<div class="gis-card-head">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'shards_title', $lang ) ); ?></h2>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'shards_desc', $lang ) ); ?></p>
							</div>
							<div class="gis-head-right">
								<span id="gis-rebuild-status" class="gis-status-msg"></span>
								<button type="button" class="button" id="gis-btn-rebuild-table">
									<span class="dashicons dashicons-update"></span>
									<span class="gis-rebuild-lbl"><?php echo esc_html( Gawao_Search_I18n::admin( 'btn_rebuild_now', $lang ) ); ?></span>
								</button>
							</div>
						</div>

						<div class="gis-table-wrap">
							<table class="gis-table">
								<thead>
									<tr>
										<th><?php echo esc_html( Gawao_Search_I18n::admin( 'col_lang', $lang ) ); ?></th>
										<th><?php echo esc_html( Gawao_Search_I18n::admin( 'col_file', $lang ) ); ?></th>
										<th><?php echo esc_html( Gawao_Search_I18n::admin( 'col_count', $lang ) ); ?></th>
										<th><?php echo esc_html( Gawao_Search_I18n::admin( 'col_size', $lang ) ); ?></th>
										<th><?php echo esc_html( Gawao_Search_I18n::admin( 'col_built', $lang ) ); ?></th>
									</tr>
								</thead>
								<tbody id="gis-shards-tbody">
									<?php foreach ( $meta['files'] as $shard => $info ) : ?>
										<?php
										$kb        = round( (int) $info['bytes'] / 1024, 1 );
										$gzip_kb   = round( ( (int) $info['bytes'] * 0.32 ) / 1024, 1 );
										$shard_url = trailingslashit( $loc['url'] ) . $info['file'] . '?v=' . $info['hash'];
										?>
										<tr>
											<td><span class="gis-pill"><?php echo esc_html( strtoupper( (string) $shard ) ); ?></span></td>
											<td>
												<a href="<?php echo esc_url( $shard_url ); ?>" target="_blank" rel="noopener" class="gis-code-link">
													<code>uploads/gawao-search/<?php echo esc_html( $info['file'] ); ?></code>
												</a>
											</td>
											<td><strong><?php echo esc_html( number_format_i18n( (int) $info['count'] ) ); ?></strong></td>
											<td><?php echo esc_html( number_format_i18n( $kb, 1 ) . ' KB (~' . number_format_i18n( max( 0.2, $gzip_kb ), 1 ) . ' KB gzip)' ); ?></td>
											<td><?php echo esc_html( wp_date( 'Y-m-d H:i:s', (int) $info['updated'] ) ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>

					<div class="gis-card">
						<div class="gis-card-head">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'scope_title', $lang ) ); ?></h2>
							</div>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-enabled"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_enabled', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_enabled_desc', $lang ) ); ?></p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-enabled" name="enabled" value="1" <?php checked( '1', (string) $settings['enabled'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>

						<div class="gis-field-row is-block">
							<div class="gis-field-info">
								<label><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_post_types', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_post_types_desc', $lang ) ); ?></p>
							</div>
							<div class="gis-pt-grid">
								<?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
									<?php
									$counts = wp_count_posts( $pt_slug );
									$pub    = isset( $counts->publish ) ? (int) $counts->publish : 0;
									?>
									<label class="gis-pt-chip">
										<input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, $settings['post_types'], true ) ); ?>>
										<span><?php echo esc_html( $pt_obj->labels->name ); ?></span>
										<code><?php echo esc_html( $pt_slug ); ?> (<?php echo esc_html( number_format_i18n( $pub ) ); ?>)</code>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-noindex"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_noindex', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_noindex_desc', $lang ) ); ?></p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-noindex" name="exclude_noindex" value="1" <?php checked( '1', (string) $settings['exclude_noindex'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-thumbs"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_thumbs', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_thumbs_desc', $lang ) ); ?></p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-thumbs" name="include_thumbnails" value="1" <?php checked( '1', (string) $settings['include_thumbnails'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-rel-urls"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_rel_urls', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_rel_urls_desc', $lang ) ); ?></p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-rel-urls" name="relative_urls" value="1" <?php checked( '1', (string) $settings['relative_urls'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>
					</div>
				</div>

				<!-- TAB 2: Command Palette UX & Pinned Quick Links -->
				<div class="gis-panel<?php echo 'ux' === $active_tab ? ' is-active' : ''; ?>" data-panel="ux">
					<div class="gis-card">
						<div class="gis-card-head">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'ux_title', $lang ) ); ?></h2>
							</div>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-ctrl-k"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_ctrl_k', $lang ) ); ?></label>
								<p><code>Ctrl+K</code> (Windows / Linux) &middot; <code>&#8984;K</code> (macOS)</p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-ctrl-k" name="shortcut_ctrl_k" value="1" <?php checked( '1', (string) $settings['shortcut_ctrl_k'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-slash"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_slash', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_slash_desc', $lang ) ); ?></p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-slash" name="shortcut_slash" value="1" <?php checked( '1', (string) $settings['shortcut_slash'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-hijack"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_hijack', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_hijack_desc', $lang ) ); ?></p>
							</div>
							<label class="gis-switch">
								<input type="checkbox" id="gis-hijack" name="hijack_theme_search" value="1" <?php checked( '1', (string) $settings['hijack_theme_search'] ); ?>>
								<span class="gis-slider"></span>
							</label>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-accent"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_accent', $lang ) ); ?></label>
							</div>
							<div class="gis-color-group">
								<input type="color" id="gis-accent" name="accent_color" value="<?php echo esc_attr( $settings['accent_color'] ); ?>">
								<code id="gis-accent-hex"><?php echo esc_html( $settings['accent_color'] ); ?></code>
							</div>
						</div>

						<div class="gis-field-row">
							<div class="gis-field-info">
								<label for="gis-max-results"><?php echo esc_html( Gawao_Search_I18n::admin( 'lbl_max_results', $lang ) ); ?></label>
							</div>
							<input type="number" id="gis-max-results" name="max_results" min="5" max="30" value="<?php echo esc_attr( (string) $settings['max_results'] ); ?>" class="small-text">
						</div>
					</div>

					<div class="gis-card">
						<div class="gis-card-head">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'pinned_title', $lang ) ); ?></h2>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'pinned_desc', $lang ) ); ?></p>
							</div>
							<button type="button" class="button" id="gis-add-pin-row"><?php echo esc_html( Gawao_Search_I18n::admin( 'btn_add_pin', $lang ) ); ?></button>
						</div>

						<div id="gis-pin-repeater" class="gis-pin-repeater"></div>

						<div class="gis-raw-pinned">
							<label for="gis-pinned-textarea"><code>Label | URL | Badge</code></label>
							<textarea id="gis-pinned-textarea" name="pinned_links" rows="4" placeholder="Getting Started Guide | /getting-started/ | Guide&#10;All Tools & Calculators | /tools/ | Tools"><?php echo esc_textarea( (string) $settings['pinned_links'] ); ?></textarea>
						</div>
					</div>
				</div>

				<!-- TAB 3: Shortcode, Menu Trigger & Live Test -->
				<div class="gis-panel<?php echo 'shortcode' === $active_tab ? ' is-active' : ''; ?>" data-panel="shortcode">
					<div class="gis-card gis-live-card">
						<div class="gis-live-inner">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'test_card_title', $lang ) ); ?></h2>
								<p><?php echo esc_html( Gawao_Search_I18n::admin( 'test_card_desc', $lang ) ); ?></p>
							</div>
							<div class="gis-live-btns">
								<?php echo Gawao_Search_Frontend::render_search_button_shortcode( array( 'shortcut' => 'Ctrl+K' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<button type="button" class="button button-primary" id="gis-btn-test-tab">
									<span class="dashicons dashicons-search"></span>
									<span><?php echo esc_html( Gawao_Search_I18n::admin( 'btn_test_live', $lang ) ); ?></span>
								</button>
							</div>
						</div>
					</div>

					<div class="gis-card">
						<div class="gis-card-head">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'embed_card_title', $lang ) ); ?></h2>
							</div>
						</div>

						<div class="gis-copy-grid">
							<div class="gis-copy-box">
								<span class="gis-copy-title">1. Default Search Pill Shortcode</span>
								<div class="gis-copy-row">
									<code id="gis-sc-1">[gawao_search_button]</code>
									<button type="button" class="button gis-copy-btn" data-copy-target="gis-sc-1"><?php echo esc_html( Gawao_Search_I18n::admin( 'copy', $lang ) ); ?></button>
								</div>
							</div>

							<div class="gis-copy-box">
								<span class="gis-copy-title">2. Custom Label &amp; Shortcut Badge</span>
								<div class="gis-copy-row">
									<code id="gis-sc-2">[gawao_search_button label="Search articles..." shortcut="Ctrl+K"]</code>
									<button type="button" class="button gis-copy-btn" data-copy-target="gis-sc-2"><?php echo esc_html( Gawao_Search_I18n::admin( 'copy', $lang ) ); ?></button>
								</div>
							</div>

							<div class="gis-copy-box">
								<span class="gis-copy-title">3. WordPress Navigation Menu Trigger (Appearance &rarr; Menus &rarr; Custom Link URL)</span>
								<div class="gis-copy-row">
									<code id="gis-sc-3">#gawao-search</code>
									<button type="button" class="button gis-copy-btn" data-copy-target="gis-sc-3"><?php echo esc_html( Gawao_Search_I18n::admin( 'copy', $lang ) ); ?></button>
								</div>
							</div>
						</div>
					</div>

					<div class="gis-card">
						<div class="gis-card-head">
							<div>
								<h2><?php echo esc_html( Gawao_Search_I18n::admin( 'migrate_card_title', $lang ) ); ?></h2>
							</div>
						</div>
						<ul class="gis-migrate-list">
							<li><strong>Ivory Search / SearchWP Live Ajax / FiboSearch:</strong> Traditional live search plugins fire a <code>POST /wp-admin/admin-ajax.php</code> SQL <code>LIKE '%term%'</code> query on every keystroke, bypassing page cache and spiking MySQL CPU under traffic.</li>
							<li><strong>Zero-Step Drop-In Replacement:</strong> Keep <em>Hijack Theme Search Inputs &amp; Buttons</em> enabled in Tab 2, or place <code>#gawao-search</code> / <code>[gawao_search_button]</code> in your header, then deactivate your legacy live-search plugin.</li>
							<li><strong>Cloudflare &amp; Edge Cache Safe:</strong> Gawao Instant Search sets <strong>0 cookies</strong>, loads <strong>&lt; 9 KB</strong> of Vanilla CSS+JS, and serves static <code>uploads/gawao-search/index*.json</code> files straight from CDN edge cache (<code>CF-Cache-Status: HIT</code>).</li>
						</ul>
					</div>
				</div>

				<div class="gis-save-bar">
					<button type="submit" name="gawao_is_save_submit" value="1" class="button button-primary button-large">
						<span class="dashicons dashicons-saved"></span>
						<span><?php echo esc_html( Gawao_Search_I18n::admin( 'btn_save', $lang ) ); ?></span>
					</button>
				</div>
			</form>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Instant Search (Ctrl+K) v<?php echo esc_html( GAWAO_INSTANT_SEARCH_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>

		</div>
		<?php
	}
}
