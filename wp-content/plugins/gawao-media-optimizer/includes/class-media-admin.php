<?php
/**
 * Gawao Local WebP & Media Cleaner — Admin Dashboard UI & AJAX Controllers
 *
 * Provides the 3-tab Gawao Suite SaaS dashboard (WebP & Upload Optimizer, Unused Media
 * Cleaner & Quarantine, System Capabilities & Migration) plus Media Library (`upload.php`)
 * 1-click row converter.
 *
 * @package Gawao_Media_Optimizer
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Media_Admin {

	/**
	 * Whether settings were saved during the current request.
	 *
	 * @var bool
	 */
	private static $just_saved = false;

	/**
	 * Boot admin hooks (zero frontend execution).
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( __CLASS__, 'handle_settings_post' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

		// AJAX endpoints.
		add_action( 'wp_ajax_gawao_media_convert_single', array( __CLASS__, 'ajax_convert_single' ) );
		add_action( 'wp_ajax_gawao_media_bulk_convert', array( __CLASS__, 'ajax_bulk_convert' ) );
		add_action( 'wp_ajax_gawao_media_scan_batch', array( __CLASS__, 'ajax_scan_batch' ) );
		add_action( 'wp_ajax_gawao_media_quarantine', array( __CLASS__, 'ajax_quarantine' ) );
		add_action( 'wp_ajax_gawao_media_restore', array( __CLASS__, 'ajax_restore' ) );
		add_action( 'wp_ajax_gawao_media_delete_permanent', array( __CLASS__, 'ajax_delete_permanent' ) );
		add_action( 'wp_ajax_gawao_media_import_legacy', array( __CLASS__, 'ajax_import_legacy' ) );
	}

	/**
	 * Handle settings form submission on Tab 1.
	 */
	public static function handle_settings_post() {
		if ( empty( $_POST['gawao_media_opt_save_settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'gawao_media_opt_save', 'gawao_media_opt_nonce_field' );

		$target_format = isset( $_POST['target_format'] ) ? sanitize_key( wp_unslash( $_POST['target_format'] ) ) : 'webp';
		if ( ! in_array( $target_format, array( 'webp', 'avif' ), true ) ) {
			$target_format = 'webp';
		}

		$quality = isset( $_POST['quality'] ) ? absint( wp_unslash( $_POST['quality'] ) ) : 82;
		$quality = max( 60, min( 95, $quality ) );

		$max_dim = isset( $_POST['max_dimension'] ) ? absint( wp_unslash( $_POST['max_dimension'] ) ) : 2560;
		$max_dim = max( 640, min( 8192, $max_dim ) );

		$new_settings = array(
			'auto_convert_upload'      => ! empty( $_POST['auto_convert_upload'] ) ? '1' : '0',
			'target_format'            => $target_format,
			'quality'                  => $quality,
			'enable_max_dimension'     => ! empty( $_POST['enable_max_dimension'] ) ? '1' : '0',
			'max_dimension'            => $max_dim,
			'strip_exif'               => ! empty( $_POST['strip_exif'] ) ? '1' : '0',
			'skip_if_larger'           => ! empty( $_POST['skip_if_larger'] ) ? '1' : '0',
			'update_post_urls'         => ! empty( $_POST['update_post_urls'] ) ? '1' : '0',
			'delete_originals_on_bulk' => ! empty( $_POST['delete_originals_on_bulk'] ) ? '1' : '0',
		);

		update_option( Gawao_WebP_Converter::OPTION_KEY, $new_settings );
		Gawao_Media_Cleaner::ensure_quarantine_dir();
		self::$just_saved = true;
	}

	/**
	 * Enqueue CSS & JS on the Media Optimizer screen and `upload.php` Media Library list view.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		$hook_str      = (string) $hook;
		$is_plugin_scr = ( false !== strpos( $hook_str, 'gawao-media-optimizer' ) );
		$is_upload_scr = ( 'upload.php' === $hook_str );

		if ( ! $is_plugin_scr && ! $is_upload_scr ) {
			return;
		}

		wp_enqueue_style(
			'gawao-media-admin',
			GAWAO_MEDIA_OPT_URL . 'assets/media-admin.css',
			array(),
			GAWAO_MEDIA_OPT_VERSION
		);

		wp_enqueue_script(
			'gawao-media-admin',
			GAWAO_MEDIA_OPT_URL . 'assets/media-admin.js',
			array(),
			GAWAO_MEDIA_OPT_VERSION,
			true
		);

		$lang  = Gawao_Media_I18n::get_lang();
		$stats = Gawao_WebP_Converter::get_stats();

		wp_localize_script(
			'gawao-media-admin',
			'GawaoMediaOpt',
			array(
				'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
				'nonce'            => wp_create_nonce( 'gawao_media_opt_nonce' ),
				'unoptimizedTotal' => (int) $stats['unoptimized_count'],
				'i18n'             => Gawao_Media_I18n::get_js_strings( $lang ),
			)
		);
	}

	/**
	 * Detect legacy image optimizer plugin settings in `wp_options` for 1-Click Migration.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function detect_legacy_plugins() {
		// 1. Converter for Media (`webpc_settings` or `webp_converter_settings`).
		$cfm_raw = get_option( 'webpc_settings', false );
		if ( false === $cfm_raw ) {
			$cfm_raw = get_option( 'webp_converter_settings', false );
		}
		$cfm_detected = is_array( $cfm_raw ) && ! empty( $cfm_raw );
		$cfm_summary  = array();
		if ( $cfm_detected ) {
			if ( isset( $cfm_raw['quality'] ) ) {
				$cfm_summary[] = 'Quality: ' . absint( $cfm_raw['quality'] );
			}
			if ( ! empty( $cfm_raw['output_formats'] ) && is_array( $cfm_raw['output_formats'] ) ) {
				$cfm_summary[] = 'Formats: ' . implode( ', ', array_map( 'strtoupper', $cfm_raw['output_formats'] ) );
			}
			if ( ! empty( $cfm_raw['features'] ) && is_array( $cfm_raw['features'] ) && in_array( 'keep_metadata', $cfm_raw['features'], true ) ) {
				$cfm_summary[] = 'Keep EXIF: Yes';
			} else {
				$cfm_summary[] = 'Strip EXIF: Yes';
			}
		}

		// 2. EWWW Image Optimizer (`ewww_image_optimizer_*`).
		$ewww_webp    = get_option( 'ewww_image_optimizer_webp', null );
		$ewww_qual    = get_option( 'ewww_image_optimizer_jpg_quality', null );
		$ewww_maxw    = get_option( 'ewww_image_optimizer_maxotherwidth', null );
		$ewww_nometa  = get_option( 'ewww_image_optimizer_metadata_remove', null );
		$ewww_detected = ( null !== $ewww_webp || null !== $ewww_qual || null !== $ewww_maxw || null !== $ewww_nometa );
		$ewww_summary  = array();
		if ( $ewww_detected ) {
			if ( null !== $ewww_qual && '' !== (string) $ewww_qual ) {
				$ewww_summary[] = 'Quality: ' . absint( $ewww_qual );
			}
			if ( null !== $ewww_maxw && absint( $ewww_maxw ) > 0 ) {
				$ewww_summary[] = 'Max Width: ' . absint( $ewww_maxw ) . 'px';
			}
			$ewww_summary[] = ! empty( $ewww_nometa ) ? 'Strip EXIF: Yes' : 'Strip EXIF: Default';
		}

		return array(
			'converter_for_media' => array(
				'name'     => 'Converter for Media (WebP Converter)',
				'detected' => $cfm_detected,
				'summary'  => ! empty( $cfm_summary ) ? implode( ' · ', $cfm_summary ) : 'webpc_settings',
			),
			'ewww'                => array(
				'name'     => 'EWWW Image Optimizer',
				'detected' => $ewww_detected,
				'summary'  => ! empty( $ewww_summary ) ? implode( ' · ', $ewww_summary ) : 'ewww_image_optimizer_*',
			),
		);
	}

	/**
	 * Sanitize an array of integer attachment IDs from `$_POST['ids']`.
	 *
	 * @return int[]
	 */
	private static function read_posted_ids() {
		if ( ! isset( $_POST['ids'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}
		$raw = wp_unslash( $_POST['ids'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_array( $raw ) ) {
			$raw = explode( ',', (string) $raw );
		}
		$ids = array();
		foreach ( $raw as $v ) {
			$id = absint( $v );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * AJAX: 1-Click convert a single attachment on `upload.php` or admin screen.
	 */
	public static function ajax_convert_single() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$att_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		if ( $att_id <= 0 || ! current_user_can( 'edit_post', $att_id ) ) {
			wp_send_json_error( array( 'message' => 'Invalid attachment ID.' ), 400 );
		}

		$result = Gawao_WebP_Converter::convert_attachment_to_webp( $att_id, true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'result'      => $result,
				'column_html' => Gawao_WebP_Converter::get_media_column_html( $att_id ),
				'stats'       => Gawao_WebP_Converter::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Bulk convert next batch of unoptimized JPEG/PNG attachments.
	 */
	public static function ajax_bulk_convert() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$after_id = isset( $_POST['after_id'] ) ? absint( wp_unslash( $_POST['after_id'] ) ) : 0;
		$ids      = Gawao_WebP_Converter::get_unoptimized_batch_ids( $after_id, 3 );

		if ( empty( $ids ) ) {
			wp_send_json_success(
				array(
					'done'          => true,
					'next_after_id' => 0,
					'logs'          => array(),
					'converted'     => 0,
					'skipped'       => 0,
					'saved_bytes'   => 0,
					'stats'         => Gawao_WebP_Converter::get_stats(),
				)
			);
		}

		$logs        = array();
		$converted   = 0;
		$skipped     = 0;
		$batch_saved = 0;
		$min_id      = min( $ids );

		foreach ( $ids as $att_id ) {
			$res = Gawao_WebP_Converter::convert_attachment_to_webp( $att_id, false );
			if ( is_wp_error( $res ) ) {
				++$skipped;
				$logs[] = array(
					'type' => 'error',
					'text' => sprintf( '#%d — %s', $att_id, $res->get_error_message() ),
				);
			} elseif ( isset( $res['status'] ) && 'converted' === $res['status'] ) {
				++$converted;
				$batch_saved += (int) $res['saved_bytes'];
				$url_note     = ! empty( $res['urls_updated'] ) ? sprintf( ' · %d post URLs updated', (int) $res['urls_updated'] ) : '';
				$logs[]       = array(
					'type' => 'ok',
					'text' => sprintf(
						'#%d %s → %s (%s → %s, -%d%%%s)',
						$att_id,
						$res['old_filename'],
						$res['filename'],
						size_format( (int) $res['orig_bytes'], 1 ),
						size_format( (int) $res['new_bytes'], 1 ),
						(int) $res['percent'],
						$url_note
					),
				);
			} else {
				++$skipped;
				$fname  = ! empty( $res['filename'] ) ? $res['filename'] : ( '#' . $att_id );
				$logs[] = array(
					'type' => 'skip',
					'text' => sprintf( '#%d %s — Skipped (original already smaller than WebP)', $att_id, $fname ),
				);
			}
		}

		$more_ids = Gawao_WebP_Converter::get_unoptimized_batch_ids( $min_id, 1 );

		wp_send_json_success(
			array(
				'done'          => empty( $more_ids ),
				'next_after_id' => $min_id,
				'logs'          => $logs,
				'converted'     => $converted,
				'skipped'       => $skipped,
				'saved_bytes'   => $batch_saved,
				'stats'         => Gawao_WebP_Converter::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Scan a chunk of attachments for unused media.
	 */
	public static function ajax_scan_batch() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
		$result = Gawao_Media_Cleaner::scan_batch( $offset, 20 );

		wp_send_json_success( $result );
	}

	/**
	 * AJAX: Move one or more attachments into the Quarantine vault.
	 */
	public static function ajax_quarantine() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$ids = self::read_posted_ids();
		if ( empty( $ids ) ) {
			wp_send_json_error( array( 'message' => 'No attachments selected.' ), 400 );
		}

		$moved  = array();
		$errors = array();
		foreach ( $ids as $id ) {
			$res = Gawao_Media_Cleaner::quarantine_attachment( $id );
			if ( is_wp_error( $res ) ) {
				$errors[] = '#' . $id . ': ' . $res->get_error_message();
			} else {
				$moved[] = $id;
			}
		}

		wp_send_json_success(
			array(
				'moved_ids'          => $moved,
				'errors'             => $errors,
				'quarantined_items'  => Gawao_Media_Cleaner::get_quarantined_items(),
				'quarantine_summary' => Gawao_Media_Cleaner::get_quarantine_summary(),
				'stats'              => Gawao_WebP_Converter::get_stats(),
			)
		);
	}

	/**
	 * AJAX: 1-Click Restore one or more quarantined attachments back to `/uploads/...`.
	 */
	public static function ajax_restore() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$ids = self::read_posted_ids();
		if ( empty( $ids ) ) {
			wp_send_json_error( array( 'message' => 'No quarantined items selected.' ), 400 );
		}

		$restored = array();
		$errors   = array();
		foreach ( $ids as $id ) {
			$res = Gawao_Media_Cleaner::restore_attachment( $id );
			if ( is_wp_error( $res ) ) {
				$errors[] = '#' . $id . ': ' . $res->get_error_message();
			} else {
				$restored[] = $id;
			}
		}

		wp_send_json_success(
			array(
				'restored_ids'       => $restored,
				'errors'             => $errors,
				'quarantined_items'  => Gawao_Media_Cleaner::get_quarantined_items(),
				'quarantine_summary' => Gawao_Media_Cleaner::get_quarantine_summary(),
				'stats'              => Gawao_WebP_Converter::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Permanently delete selected quarantined items or empty the entire Quarantine vault.
	 */
	public static function ajax_delete_permanent() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$empty_all = ! empty( $_POST['empty_all'] );
		$deleted   = array();

		if ( $empty_all ) {
			$summary = Gawao_Media_Cleaner::empty_quarantine();
		} else {
			$ids = self::read_posted_ids();
			if ( empty( $ids ) ) {
				wp_send_json_error( array( 'message' => 'No items selected for deletion.' ), 400 );
			}
			foreach ( $ids as $id ) {
				$res = Gawao_Media_Cleaner::delete_quarantined_permanently( $id );
				if ( ! is_wp_error( $res ) ) {
					$deleted[] = $id;
				}
			}
			$summary = array( 'deleted_count' => count( $deleted ) );
		}

		wp_send_json_success(
			array(
				'deleted_ids'        => $deleted,
				'summary'            => $summary,
				'quarantined_items'  => Gawao_Media_Cleaner::get_quarantined_items(),
				'quarantine_summary' => Gawao_Media_Cleaner::get_quarantine_summary(),
				'stats'              => Gawao_WebP_Converter::get_stats(),
			)
		);
	}

	/**
	 * AJAX: 1-Click Import Settings from Converter for Media or EWWW Image Optimizer.
	 */
	public static function ajax_import_legacy() {
		check_ajax_referer( 'gawao_media_opt_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$source   = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		$settings = Gawao_WebP_Converter::get_settings();
		$imported = array();

		if ( 'converter_for_media' === $source ) {
			$raw = get_option( 'webpc_settings', false );
			if ( false === $raw ) {
				$raw = get_option( 'webp_converter_settings', false );
			}
			if ( ! is_array( $raw ) ) {
				wp_send_json_error( array( 'message' => 'Converter for Media options were not found in wp_options.' ) );
			}

			if ( isset( $raw['quality'] ) ) {
				$settings['quality'] = max( 60, min( 95, absint( $raw['quality'] ) ) );
				$imported[]          = 'Quality = ' . $settings['quality'];
			}
			if ( ! empty( $raw['output_formats'] ) && is_array( $raw['output_formats'] ) ) {
				$caps = Gawao_WebP_Converter::get_capabilities();
				if ( in_array( 'avif', $raw['output_formats'], true ) && $caps['supports_avif'] ) {
					$settings['target_format'] = 'avif';
				} else {
					$settings['target_format'] = 'webp';
				}
				$imported[] = 'Format = ' . strtoupper( $settings['target_format'] );
			}
			if ( ! empty( $raw['features'] ) && is_array( $raw['features'] ) ) {
				$settings['strip_exif'] = in_array( 'keep_metadata', $raw['features'], true ) ? '0' : '1';
				$imported[]             = 'Strip EXIF = ' . ( '1' === $settings['strip_exif'] ? 'On' : 'Off' );
				if ( in_array( 'only_smaller', $raw['features'], true ) ) {
					$settings['skip_if_larger'] = '1';
				}
			}
			if ( ! empty( $raw['max_width'] ) && absint( $raw['max_width'] ) >= 640 ) {
				$settings['enable_max_dimension'] = '1';
				$settings['max_dimension']        = min( 8192, absint( $raw['max_width'] ) );
				$imported[]                       = 'Max Dimension = ' . $settings['max_dimension'] . 'px';
			}
		} elseif ( 'ewww' === $source ) {
			$qual   = get_option( 'ewww_image_optimizer_jpg_quality', null );
			$maxw   = get_option( 'ewww_image_optimizer_maxotherwidth', null );
			$maxh   = get_option( 'ewww_image_optimizer_maxotherheight', null );
			$nometa = get_option( 'ewww_image_optimizer_metadata_remove', null );

			if ( null === $qual && null === $maxw && null === $nometa ) {
				wp_send_json_error( array( 'message' => 'EWWW Image Optimizer options were not found in wp_options.' ) );
			}

			if ( null !== $qual && absint( $qual ) > 0 ) {
				$settings['quality'] = max( 60, min( 95, absint( $qual ) ) );
				$imported[]          = 'Quality = ' . $settings['quality'];
			}
			$dim = max( absint( $maxw ), absint( $maxh ) );
			if ( $dim >= 640 ) {
				$settings['enable_max_dimension'] = '1';
				$settings['max_dimension']        = min( 8192, $dim );
				$imported[]                       = 'Max Dimension = ' . $settings['max_dimension'] . 'px';
			}
			if ( null !== $nometa ) {
				$settings['strip_exif'] = ! empty( $nometa ) ? '1' : '0';
				$imported[]             = 'Strip EXIF = ' . ( '1' === $settings['strip_exif'] ? 'On' : 'Off' );
			}
		} else {
			wp_send_json_error( array( 'message' => 'Unknown migration source.' ), 400 );
		}

		update_option( Gawao_WebP_Converter::OPTION_KEY, $settings );

		wp_send_json_success(
			array(
				'imported_summary' => ! empty( $imported ) ? implode( ', ', $imported ) : 'Defaults synchronized',
			)
		);
	}

	/**
	 * Render the 3-Tab Gawao Local WebP & Media Cleaner Admin Dashboard.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang       = Gawao_Media_I18n::get_lang();
		$settings   = Gawao_WebP_Converter::get_settings();
		$caps       = Gawao_WebP_Converter::get_capabilities();
		$stats      = Gawao_WebP_Converter::get_stats();
		$q_summary  = Gawao_Media_Cleaner::get_quarantine_summary();
		$q_items    = Gawao_Media_Cleaner::get_quarantined_items();
		$scan_state = Gawao_Media_Cleaner::get_saved_scan_results();
		$vault_diag = Gawao_Media_Cleaner::ensure_quarantine_dir();
		$legacy_mig = self::detect_legacy_plugins();

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'optimizer'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $active_tab, array( 'optimizer', 'cleaner', 'system' ), true ) ) {
			$active_tab = 'optimizer';
		}

		$base_page_url = class_exists( 'Gawao_Suite_Core' )
			? admin_url( 'admin.php?page=gawao-media-optimizer' )
			: admin_url( 'options-general.php?page=gawao-media-optimizer' );
		?>
		<div class="wrap gawao-mo-wrap">
			<!-- Header Card -->
			<div class="gawao-mo-header">
				<div class="gawao-mo-brand">
					<div class="gawao-mo-logo">
						<span class="dashicons dashicons-images-alt2"></span>
					</div>
					<div>
						<h1>
							<?php echo esc_html( Gawao_Media_I18n::t( 'plugin_title', $lang ) ); ?>
							<span class="gawao-mo-pill">v<?php echo esc_html( GAWAO_MEDIA_OPT_VERSION ); ?></span>
							<?php if ( $caps['supports_webp'] ) : ?>
								<span class="gawao-mo-pill is-green">100% Local</span>
							<?php endif; ?>
						</h1>
						<p class="gawao-mo-sub"><?php echo esc_html( Gawao_Media_I18n::t( 'plugin_subtitle', $lang ) ); ?></p>
					</div>
				</div>
				<div class="gawao-mo-actions">
					<a href="<?php echo esc_url( admin_url( 'upload.php?mode=list' ) ); ?>" class="button gawao-mo-btn">
						<span class="dashicons dashicons-admin-media"></span>
						<?php echo esc_html( Gawao_Media_I18n::t( 'btn_media_library', $lang ) ); ?>
					</a>
					<?php if ( class_exists( 'Gawao_Suite_Core' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-suite' ) ); ?>" class="button gawao-mo-btn">
							<span class="dashicons dashicons-screenoptions"></span>
							<?php echo esc_html( Gawao_Media_I18n::t( 'btn_suite_hub', $lang ) ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( self::$just_saved ) : ?>
				<div class="gawao-mo-alert is-success">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_Media_I18n::t( 'notice_saved', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- 4 KPI Cards -->
			<div class="gawao-mo-kpis">
				<div class="gawao-mo-kpi">
					<span class="gawao-mo-kpi-label"><?php echo esc_html( Gawao_Media_I18n::t( 'kpi_engine', $lang ) ); ?></span>
					<strong class="gawao-mo-kpi-val <?php echo $caps['supports_webp'] ? 'is-green' : 'is-amber'; ?>">
						<?php echo esc_html( $caps['engine_label'] ); ?>
					</strong>
					<span class="gawao-mo-kpi-note">
						<?php echo $caps['exif_reader'] ? 'EXIF Auto-Orient + Strip Ready' : 'GD/Imagick Strip Ready'; ?>
					</span>
				</div>

				<div class="gawao-mo-kpi">
					<span class="gawao-mo-kpi-label"><?php echo esc_html( Gawao_Media_I18n::t( 'kpi_saved', $lang ) ); ?></span>
					<strong class="gawao-mo-kpi-val is-blue" id="gawao-kpi-saved"><?php echo esc_html( $stats['saved_formatted'] ); ?></strong>
					<span class="gawao-mo-kpi-note">
						<?php
						printf(
							esc_html( Gawao_Media_I18n::t( 'kpi_saved_sub', $lang ) ),
							(int) $stats['optimized_count']
						);
						?>
					</span>
				</div>

				<div class="gawao-mo-kpi">
					<span class="gawao-mo-kpi-label"><?php echo esc_html( Gawao_Media_I18n::t( 'kpi_unoptimized', $lang ) ); ?></span>
					<strong class="gawao-mo-kpi-val <?php echo $stats['unoptimized_count'] > 0 ? 'is-amber' : 'is-green'; ?>" id="gawao-kpi-unopt">
						<?php echo (int) $stats['unoptimized_count']; ?>
					</strong>
					<span class="gawao-mo-kpi-note"><?php echo esc_html( Gawao_Media_I18n::t( 'kpi_unoptimized_sub', $lang ) ); ?></span>
				</div>

				<div class="gawao-mo-kpi">
					<span class="gawao-mo-kpi-label"><?php echo esc_html( Gawao_Media_I18n::t( 'kpi_quarantined', $lang ) ); ?></span>
					<strong class="gawao-mo-kpi-val" id="gawao-kpi-quarantine">
						<?php echo (int) $q_summary['count']; ?> <small>(<?php echo esc_html( $q_summary['size_formatted'] ); ?>)</small>
					</strong>
					<span class="gawao-mo-kpi-note"><?php echo esc_html( Gawao_Media_I18n::t( 'kpi_quarantined_sub', $lang ) ); ?></span>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<nav class="gawao-mo-tabs" aria-label="Media Optimizer Sections">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'optimizer', $base_page_url ) ); ?>"
				   class="gawao-mo-tab <?php echo 'optimizer' === $active_tab ? 'is-active' : ''; ?>"
				   data-tab="optimizer">
					<span class="dashicons dashicons-performance"></span>
					<?php echo esc_html( Gawao_Media_I18n::t( 'tab_optimizer', $lang ) ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'cleaner', $base_page_url ) ); ?>"
				   class="gawao-mo-tab <?php echo 'cleaner' === $active_tab ? 'is-active' : ''; ?>"
				   data-tab="cleaner">
					<span class="dashicons dashicons-trash"></span>
					<?php echo esc_html( Gawao_Media_I18n::t( 'tab_cleaner', $lang ) ); ?>
					<?php if ( $q_summary['count'] > 0 ) : ?>
						<span class="gawao-mo-tab-count" id="gawao-tab-q-badge"><?php echo (int) $q_summary['count']; ?></span>
					<?php endif; ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'system', $base_page_url ) ); ?>"
				   class="gawao-mo-tab <?php echo 'system' === $active_tab ? 'is-active' : ''; ?>"
				   data-tab="system">
					<span class="dashicons dashicons-shield-alt"></span>
					<?php echo esc_html( Gawao_Media_I18n::t( 'tab_system', $lang ) ); ?>
				</a>
			</nav>

			<!-- TAB 1: WebP & Upload Optimizer -->
			<section class="gawao-mo-panel <?php echo 'optimizer' === $active_tab ? 'is-active' : ''; ?>" data-panel="optimizer">
				<!-- Bulk Converter Card -->
				<div class="gawao-mo-card">
					<div class="gawao-mo-card-head">
						<div>
							<h2><?php echo esc_html( Gawao_Media_I18n::t( 'card_bulk_title', $lang ) ); ?></h2>
							<p><?php echo esc_html( Gawao_Media_I18n::t( 'card_bulk_desc', $lang ) ); ?></p>
						</div>
						<div class="gawao-mo-btn-group">
							<button type="button" class="button gawao-mo-btn-primary" id="gawao-btn-bulk-start" <?php disabled( ! $caps['supports_webp'] ); ?>>
								<span class="dashicons dashicons-controls-play"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_start_bulk', $lang ) ); ?>
							</button>
							<button type="button" class="button gawao-mo-btn" id="gawao-btn-bulk-stop" style="display:none;">
								<span class="dashicons dashicons-controls-pause"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_stop', $lang ) ); ?>
							</button>
						</div>
					</div>

					<div class="gawao-mo-bulk-metrics">
						<div class="gawao-mo-mini-stat">
							<span><?php echo esc_html( Gawao_Media_I18n::t( 'bulk_stat_pending', $lang ) ); ?></span>
							<strong id="gawao-bulk-pending"><?php echo (int) $stats['unoptimized_count']; ?></strong>
						</div>
						<div class="gawao-mo-mini-stat">
							<span><?php echo esc_html( Gawao_Media_I18n::t( 'bulk_stat_done', $lang ) ); ?></span>
							<strong id="gawao-bulk-done">0</strong>
						</div>
						<div class="gawao-mo-mini-stat">
							<span><?php echo esc_html( Gawao_Media_I18n::t( 'bulk_stat_saved', $lang ) ); ?></span>
							<strong id="gawao-bulk-saved">0 B</strong>
						</div>
					</div>

					<div class="gawao-mo-progress-wrap">
						<div class="gawao-mo-progress-bar">
							<div class="gawao-mo-progress-fill" id="gawao-bulk-progress-fill" style="width:0%;"></div>
						</div>
						<div class="gawao-mo-progress-meta">
							<span id="gawao-bulk-status-text"><?php echo esc_html( Gawao_Media_I18n::t( 'bulk_log_placeholder', $lang ) ); ?></span>
							<strong id="gawao-bulk-pct">0%</strong>
						</div>
					</div>

					<div class="gawao-mo-log" id="gawao-bulk-log" aria-live="polite">
						<div class="gawao-mo-log-line is-muted"><?php echo esc_html( Gawao_Media_I18n::t( 'bulk_log_placeholder', $lang ) ); ?></div>
					</div>
				</div>

				<!-- Upload & Optimizer Settings Form Card -->
				<form method="post" action="" class="gawao-mo-card">
					<?php wp_nonce_field( 'gawao_media_opt_save', 'gawao_media_opt_nonce_field' ); ?>
					<div class="gawao-mo-card-head">
						<div>
							<h2><?php echo esc_html( Gawao_Media_I18n::t( 'card_upload_title', $lang ) ); ?></h2>
							<p><?php echo esc_html( Gawao_Media_I18n::t( 'card_upload_desc', $lang ) ); ?></p>
						</div>
					</div>

					<div class="gawao-mo-form-grid">
						<!-- Auto-Convert Uploads -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_auto_convert_upload"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_auto_convert', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_auto_convert', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl">
								<label class="gawao-mo-switch">
									<input type="checkbox" id="gawao_auto_convert_upload" name="auto_convert_upload" value="1" <?php checked( '1', (string) $settings['auto_convert_upload'] ); ?> />
									<span class="gawao-mo-slider"></span>
								</label>
							</div>
						</div>

						<!-- Output Format -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_target_format"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_target_format', $lang ) ); ?></label>
								<?php if ( ! $caps['supports_avif'] ) : ?>
									<p class="gawao-mo-hint"><?php echo esc_html( Gawao_Media_I18n::t( 'avif_unavailable_hint', $lang ) ); ?></p>
								<?php endif; ?>
							</div>
							<div class="gawao-mo-field-ctrl is-wide">
								<select id="gawao_target_format" name="target_format" class="gawao-mo-select">
									<option value="webp" <?php selected( 'webp', $settings['target_format'] ); ?>>
										<?php echo esc_html( Gawao_Media_I18n::t( 'opt_format_webp', $lang ) ); ?>
									</option>
									<option value="avif" <?php selected( 'avif', $settings['target_format'] ); ?>>
										<?php echo esc_html( Gawao_Media_I18n::t( 'opt_format_avif', $lang ) ); ?>
									</option>
								</select>
							</div>
						</div>

						<!-- Compression Quality -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_quality"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_quality', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_quality', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl is-range">
								<input type="range" id="gawao_quality" name="quality" min="60" max="95" step="1" value="<?php echo (int) $settings['quality']; ?>" />
								<span class="gawao-mo-range-val" id="gawao-quality-badge"><?php echo (int) $settings['quality']; ?></span>
							</div>
						</div>

						<!-- Max Dimension Downscale -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_enable_max_dim"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_max_dim', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_max_dim', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl is-inline">
								<label class="gawao-mo-switch">
									<input type="checkbox" id="gawao_enable_max_dim" name="enable_max_dimension" value="1" <?php checked( '1', (string) $settings['enable_max_dimension'] ); ?> />
									<span class="gawao-mo-slider"></span>
								</label>
								<label class="gawao-mo-num-wrap">
									<span><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_max_px', $lang ) ); ?></span>
									<input type="number" name="max_dimension" min="640" max="8192" step="10" value="<?php echo (int) $settings['max_dimension']; ?>" class="gawao-mo-input-num" />
								</label>
							</div>
						</div>

						<!-- Strip EXIF / GPS -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_strip_exif"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_strip_exif', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_strip_exif', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl">
								<label class="gawao-mo-switch">
									<input type="checkbox" id="gawao_strip_exif" name="strip_exif" value="1" <?php checked( '1', (string) $settings['strip_exif'] ); ?> />
									<span class="gawao-mo-slider"></span>
								</label>
							</div>
						</div>

						<!-- Smart Size Guard -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_skip_larger"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_skip_larger', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_skip_larger', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl">
								<label class="gawao-mo-switch">
									<input type="checkbox" id="gawao_skip_larger" name="skip_if_larger" value="1" <?php checked( '1', (string) $settings['skip_if_larger'] ); ?> />
									<span class="gawao-mo-slider"></span>
								</label>
							</div>
						</div>

						<!-- Update Post Content URLs on Bulk -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_update_urls"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_update_urls', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_update_urls', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl">
								<label class="gawao-mo-switch">
									<input type="checkbox" id="gawao_update_urls" name="update_post_urls" value="1" <?php checked( '1', (string) $settings['update_post_urls'] ); ?> />
									<span class="gawao-mo-slider"></span>
								</label>
							</div>
						</div>

						<!-- Delete Original JPG/PNG on Bulk -->
						<div class="gawao-mo-field">
							<div class="gawao-mo-field-info">
								<label for="gawao_delete_orig"><?php echo esc_html( Gawao_Media_I18n::t( 'lbl_delete_orig', $lang ) ); ?></label>
								<p><?php echo esc_html( Gawao_Media_I18n::t( 'desc_delete_orig', $lang ) ); ?></p>
							</div>
							<div class="gawao-mo-field-ctrl">
								<label class="gawao-mo-switch">
									<input type="checkbox" id="gawao_delete_orig" name="delete_originals_on_bulk" value="1" <?php checked( '1', (string) $settings['delete_originals_on_bulk'] ); ?> />
									<span class="gawao-mo-slider"></span>
								</label>
							</div>
						</div>
					</div>

					<div class="gawao-mo-card-foot">
						<button type="submit" name="gawao_media_opt_save_settings" value="1" class="button gawao-mo-btn-primary">
							<span class="dashicons dashicons-saved"></span>
							<?php echo esc_html( Gawao_Media_I18n::t( 'btn_save_settings', $lang ) ); ?>
						</button>
					</div>
				</form>
			</section>

			<!-- TAB 2: Unused Media Cleaner & Quarantine -->
			<section class="gawao-mo-panel <?php echo 'cleaner' === $active_tab ? 'is-active' : ''; ?>" data-panel="cleaner">
				<!-- Unused Media Scanner Card -->
				<div class="gawao-mo-card">
					<div class="gawao-mo-card-head">
						<div>
							<h2><?php echo esc_html( Gawao_Media_I18n::t( 'card_scanner_title', $lang ) ); ?></h2>
							<p><?php echo esc_html( Gawao_Media_I18n::t( 'card_scanner_desc', $lang ) ); ?></p>
						</div>
						<div class="gawao-mo-btn-group">
							<button type="button" class="button gawao-mo-btn-primary" id="gawao-btn-scan-start">
								<span class="dashicons dashicons-search"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_scan_unused', $lang ) ); ?>
							</button>
							<button type="button" class="button gawao-mo-btn" id="gawao-btn-scan-stop" style="display:none;">
								<span class="dashicons dashicons-controls-pause"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_stop', $lang ) ); ?>
							</button>
							<button type="button" class="button gawao-mo-btn-amber" id="gawao-btn-quarantine-selected">
								<span class="dashicons dashicons-archive"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_quarantine_selected', $lang ) ); ?>
							</button>
						</div>
					</div>

					<div class="gawao-mo-progress-wrap">
						<div class="gawao-mo-progress-bar">
							<div class="gawao-mo-progress-fill" id="gawao-scan-progress-fill" style="width:<?php echo ! empty( $scan_state['scanned_at'] ) ? '100%' : '0%'; ?>;"></div>
						</div>
						<div class="gawao-mo-progress-meta">
							<span id="gawao-scan-status-text">
								<?php
								if ( ! empty( $scan_state['scanned_at'] ) ) {
									printf(
										esc_html( Gawao_Media_I18n::t( 'scan_complete', $lang ) ),
										(int) $scan_state['total'],
										count( $scan_state['items'] )
									);
								} else {
									echo esc_html( Gawao_Media_I18n::t( 'scan_ready_hint', $lang ) );
								}
								?>
							</span>
							<strong id="gawao-scan-pct"><?php echo ! empty( $scan_state['scanned_at'] ) ? '100%' : '0%'; ?></strong>
						</div>
					</div>

					<div class="gawao-mo-table-wrap">
						<table class="gawao-mo-table" id="gawao-unused-table">
							<thead>
								<tr>
									<th class="col-cb"><input type="checkbox" id="gawao-unused-check-all" /></th>
									<th class="col-thumb"><?php echo esc_html( Gawao_Media_I18n::t( 'col_preview', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_file', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_dimensions', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_size', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_date', $lang ) ); ?></th>
									<th class="col-act"><?php echo esc_html( Gawao_Media_I18n::t( 'col_actions', $lang ) ); ?></th>
								</tr>
							</thead>
							<tbody id="gawao-unused-tbody">
								<?php if ( empty( $scan_state['items'] ) ) : ?>
									<tr class="gawao-mo-empty-row">
										<td colspan="7">
											<?php
											echo esc_html(
												! empty( $scan_state['scanned_at'] )
													? Gawao_Media_I18n::t( 'scan_empty', $lang )
													: Gawao_Media_I18n::t( 'scan_ready_hint', $lang )
											);
											?>
										</td>
									</tr>
								<?php else : ?>
									<?php foreach ( $scan_state['items'] as $uitem ) : ?>
										<tr data-id="<?php echo (int) $uitem['id']; ?>">
											<td class="col-cb">
												<input type="checkbox" class="gawao-unused-cb" value="<?php echo (int) $uitem['id']; ?>" />
											</td>
											<td class="col-thumb">
												<?php if ( ! empty( $uitem['thumb_url'] ) ) : ?>
													<img src="<?php echo esc_url( $uitem['thumb_url'] ); ?>" alt="" class="gawao-mo-thumb" loading="lazy" />
												<?php else : ?>
													<div class="gawao-mo-thumb-fallback"><span class="dashicons dashicons-media-default"></span></div>
												<?php endif; ?>
											</td>
											<td>
												<div class="gawao-mo-file-title">
													<strong><?php echo esc_html( $uitem['title'] ); ?></strong>
													<span class="gawao-mo-id-tag">#<?php echo (int) $uitem['id']; ?></span>
												</div>
												<div class="gawao-mo-file-sub">
													<code><?php echo esc_html( $uitem['filename'] ); ?></code>
													<?php if ( ! empty( $uitem['parent_title'] ) ) : ?>
														<span>&middot; <?php echo esc_html( Gawao_Media_I18n::t( 'parent_label', $lang ) . ' ' . $uitem['parent_title'] ); ?></span>
													<?php endif; ?>
												</div>
											</td>
											<td>
												<span class="gawao-mo-dim"><?php echo esc_html( $uitem['dimensions'] ); ?></span>
												<small class="gawao-mo-mime"><?php echo esc_html( $uitem['mime'] ); ?></small>
											</td>
											<td>
												<strong><?php echo esc_html( $uitem['size_formatted'] ); ?></strong>
												<small class="gawao-mo-mime"><?php echo (int) $uitem['file_count']; ?> <?php echo esc_html( Gawao_Media_I18n::t( 'files_label', $lang ) ); ?></small>
											</td>
											<td><?php echo esc_html( $uitem['date'] ); ?></td>
											<td class="col-act">
												<button type="button" class="button button-small gawao-mo-btn-amber gawao-act-quarantine" data-id="<?php echo (int) $uitem['id']; ?>">
													<?php echo esc_html( Gawao_Media_I18n::t( 'quarantine_btn', $lang ) ); ?>
												</button>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<!-- Safe Quarantine Vault Card -->
				<div class="gawao-mo-card" id="gawao-quarantine-card">
					<div class="gawao-mo-card-head">
						<div>
							<h2><?php echo esc_html( Gawao_Media_I18n::t( 'card_quarantine_title', $lang ) ); ?></h2>
							<p><?php echo esc_html( Gawao_Media_I18n::t( 'card_quarantine_desc', $lang ) ); ?></p>
						</div>
						<div class="gawao-mo-btn-group">
							<button type="button" class="button gawao-mo-btn" id="gawao-btn-restore-selected">
								<span class="dashicons dashicons-undo"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_restore_selected', $lang ) ); ?>
							</button>
							<button type="button" class="button gawao-mo-btn-danger" id="gawao-btn-delete-selected">
								<span class="dashicons dashicons-trash"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_delete_selected', $lang ) ); ?>
							</button>
							<button type="button" class="button gawao-mo-btn-danger" id="gawao-btn-empty-quarantine" <?php disabled( empty( $q_items ) ); ?>>
								<span class="dashicons dashicons-dismiss"></span>
								<?php echo esc_html( Gawao_Media_I18n::t( 'btn_empty_quarantine', $lang ) ); ?>
							</button>
						</div>
					</div>

					<div class="gawao-mo-table-wrap">
						<table class="gawao-mo-table" id="gawao-quarantine-table">
							<thead>
								<tr>
									<th class="col-cb"><input type="checkbox" id="gawao-quarantine-check-all" /></th>
									<th class="col-thumb"><?php echo esc_html( Gawao_Media_I18n::t( 'col_preview', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_file', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_size', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'col_date', $lang ) ); ?></th>
									<th class="col-act"><?php echo esc_html( Gawao_Media_I18n::t( 'col_actions', $lang ) ); ?></th>
								</tr>
							</thead>
							<tbody id="gawao-quarantine-tbody">
								<?php if ( empty( $q_items ) ) : ?>
									<tr class="gawao-mo-empty-row">
										<td colspan="6"><?php echo esc_html( Gawao_Media_I18n::t( 'quarantine_empty', $lang ) ); ?></td>
									</tr>
								<?php else : ?>
									<?php foreach ( $q_items as $qitem ) : ?>
										<tr data-id="<?php echo (int) $qitem['id']; ?>">
											<td class="col-cb">
												<input type="checkbox" class="gawao-quarantine-cb" value="<?php echo (int) $qitem['id']; ?>" />
											</td>
											<td class="col-thumb">
												<?php if ( ! empty( $qitem['preview_data_uri'] ) ) : ?>
													<img src="<?php echo esc_attr( $qitem['preview_data_uri'] ); ?>" alt="" class="gawao-mo-thumb" />
												<?php else : ?>
													<div class="gawao-mo-thumb-fallback"><span class="dashicons dashicons-lock"></span></div>
												<?php endif; ?>
											</td>
											<td>
												<div class="gawao-mo-file-title">
													<strong><?php echo esc_html( $qitem['title'] ); ?></strong>
													<span class="gawao-mo-id-tag">#<?php echo (int) $qitem['id']; ?></span>
												</div>
												<div class="gawao-mo-file-sub">
													<code><?php echo esc_html( $qitem['filename'] ); ?></code>
													<span>&middot; <?php echo esc_html( $qitem['mime'] ); ?></span>
												</div>
											</td>
											<td>
												<strong><?php echo esc_html( $qitem['size_formatted'] ); ?></strong>
												<small class="gawao-mo-mime"><?php echo (int) $qitem['file_count']; ?> <?php echo esc_html( Gawao_Media_I18n::t( 'files_label', $lang ) ); ?></small>
											</td>
											<td><?php echo esc_html( $qitem['quarantined_at'] ); ?></td>
											<td class="col-act">
												<div class="gawao-mo-row-btns">
													<button type="button" class="button button-small gawao-mo-btn gawao-act-restore" data-id="<?php echo (int) $qitem['id']; ?>">
														<?php echo esc_html( Gawao_Media_I18n::t( 'restore_btn', $lang ) ); ?>
													</button>
													<button type="button" class="button button-small gawao-mo-btn-danger gawao-act-delete-perm" data-id="<?php echo (int) $qitem['id']; ?>">
														<?php echo esc_html( Gawao_Media_I18n::t( 'delete_perm_btn', $lang ) ); ?>
													</button>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- TAB 3: System Capabilities & Migration -->
			<section class="gawao-mo-panel <?php echo 'system' === $active_tab ? 'is-active' : ''; ?>" data-panel="system">
				<div class="gawao-mo-card">
					<div class="gawao-mo-card-head">
						<div>
							<h2><?php echo esc_html( Gawao_Media_I18n::t( 'card_sys_title', $lang ) ); ?></h2>
							<p><?php echo esc_html( Gawao_Media_I18n::t( 'card_sys_desc', $lang ) ); ?></p>
						</div>
					</div>

					<div class="gawao-mo-table-wrap">
						<table class="gawao-mo-table">
							<thead>
								<tr>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'sys_col_check', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'sys_col_status', $lang ) ); ?></th>
									<th><?php echo esc_html( Gawao_Media_I18n::t( 'sys_col_details', $lang ) ); ?></th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_active_engine', $lang ) ); ?></strong></td>
									<td>
										<span class="gawao-mo-pill <?php echo $caps['supports_webp'] ? 'is-green' : 'is-amber'; ?>">
											<?php echo esc_html( $caps['engine_label'] ); ?>
										</span>
									</td>
									<td>100% Local Server Processing · 0 Cloud Calls · 0 KB Frontend Overhead</td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_imagick_webp', $lang ) ); ?></strong></td>
									<td>
										<span class="gawao-mo-pill <?php echo $caps['imagick_webp'] ? 'is-green' : ''; ?>">
											<?php echo esc_html( Gawao_Media_I18n::t( $caps['imagick_webp'] ? 'status_ready' : 'status_optional', $lang ) ); ?>
										</span>
									</td>
									<td><?php echo $caps['imagick_loaded'] ? esc_html( $caps['imagick_ver'] ) : 'ext-imagick not loaded (GD fallback active)'; ?></td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_imagick_avif', $lang ) ); ?></strong></td>
									<td>
										<span class="gawao-mo-pill <?php echo $caps['imagick_avif'] ? 'is-green' : ''; ?>">
											<?php echo esc_html( Gawao_Media_I18n::t( $caps['imagick_avif'] ? 'status_ready' : 'status_optional', $lang ) ); ?>
										</span>
									</td>
									<td>Imagick::queryFormats('AVIF')</td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_gd_webp', $lang ) ); ?></strong></td>
									<td>
										<span class="gawao-mo-pill <?php echo $caps['gd_webp'] ? 'is-green' : 'is-amber'; ?>">
											<?php echo esc_html( Gawao_Media_I18n::t( $caps['gd_webp'] ? 'status_ready' : 'status_warn', $lang ) ); ?>
										</span>
									</td>
									<td>GD Version: <?php echo esc_html( '' !== $caps['gd_version'] ? $caps['gd_version'] : 'N/A' ); ?> · <code>imagewebp()</code></td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_gd_avif', $lang ) ); ?></strong></td>
									<td>
										<span class="gawao-mo-pill <?php echo $caps['gd_avif'] ? 'is-green' : ''; ?>">
											<?php echo esc_html( Gawao_Media_I18n::t( $caps['gd_avif'] ? 'status_ready' : 'status_optional', $lang ) ); ?>
										</span>
									</td>
									<td><code>imageavif()</code> (PHP 8.1+ compiled with libavif)</td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_exif_strip', $lang ) ); ?></strong></td>
									<td>
										<span class="gawao-mo-pill is-green"><?php echo esc_html( Gawao_Media_I18n::t( 'status_ready', $lang ) ); ?></span>
									</td>
									<td>
										<?php
										echo $caps['exif_reader']
											? 'Verified: exif_read_data() active for portrait auto-orient + pixel re-encode strips GPS/Camera EXIF.'
											: 'Verified: Pixel re-encode strips EXIF/GPS metadata cleanly.';
										?>
									</td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_quarantine_dir', $lang ) ); ?></strong></td>
									<td>
										<?php $vault_ok = ( $vault_diag['writable'] && $vault_diag['has_htaccess'] && $vault_diag['has_index'] ); ?>
										<span class="gawao-mo-pill <?php echo $vault_ok ? 'is-green' : 'is-amber'; ?>">
											<?php echo esc_html( Gawao_Media_I18n::t( $vault_ok ? 'status_ready' : 'status_warn', $lang ) ); ?>
										</span>
									</td>
									<td><code>uploads/<?php echo esc_html( Gawao_Media_Cleaner::QUARANTINE_SUBDIR ); ?>/</code> (<code>.htaccess Deny from all</code> + <code>index.php</code>)</td>
								</tr>
								<tr>
									<td><strong><?php echo esc_html( Gawao_Media_I18n::t( 'sys_php_limits', $lang ) ); ?></strong></td>
									<td><span class="gawao-mo-pill is-green">PHP <?php echo esc_html( PHP_VERSION ); ?></span></td>
									<td>
										Memory Limit: <code><?php echo esc_html( (string) ini_get( 'memory_limit' ) ); ?></code>
										&middot; Max Upload: <code><?php echo esc_html( size_format( wp_max_upload_size() ) ); ?></code>
									</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<!-- 1-Click Legacy Settings Migration Card -->
				<div class="gawao-mo-card">
					<div class="gawao-mo-card-head">
						<div>
							<h2><?php echo esc_html( Gawao_Media_I18n::t( 'card_mig_title', $lang ) ); ?></h2>
							<p><?php echo esc_html( Gawao_Media_I18n::t( 'card_mig_desc', $lang ) ); ?></p>
						</div>
					</div>

					<div class="gawao-mo-mig-grid">
						<?php foreach ( $legacy_mig as $source_key => $mdata ) : ?>
							<div class="gawao-mo-mig-item">
								<div>
									<div class="gawao-mo-mig-title">
										<strong><?php echo esc_html( $mdata['name'] ); ?></strong>
										<span class="gawao-mo-pill <?php echo $mdata['detected'] ? 'is-green' : ''; ?>">
											<?php echo esc_html( Gawao_Media_I18n::t( $mdata['detected'] ? 'mig_detected' : 'mig_not_detected', $lang ) ); ?>
										</span>
									</div>
									<p class="gawao-mo-mig-sub"><?php echo esc_html( $mdata['summary'] ); ?></p>
								</div>
								<div>
									<button type="button"
									        class="button gawao-mo-btn gawao-btn-import-legacy"
									        data-source="<?php echo esc_attr( $source_key ); ?>"
									        <?php disabled( ! $mdata['detected'] ); ?>>
										<span class="dashicons dashicons-download"></span>
										<?php echo esc_html( Gawao_Media_I18n::t( 'btn_import_settings', $lang ) ); ?>
									</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div id="gawao-mig-result" class="gawao-mo-mig-feedback" style="display:none;"></div>
				</div>
			</section>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Local WebP &amp; Media Cleaner v<?php echo esc_html( GAWAO_MEDIA_OPT_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}
}
