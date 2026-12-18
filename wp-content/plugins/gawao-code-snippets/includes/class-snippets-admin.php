<?php
/**
 * Gawao Code Snippets & Safe Header/Footer — 4-Tab Gawao Suite Admin UI & AJAX Controllers
 *
 * @package Gawao_Code_Snippets
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Snippets_Admin {

	/**
	 * Toast status message for current admin screen render.
	 *
	 * @var array{type:string,text:string}|null
	 */
	private static $toast = null;

	/**
	 * Active tab slug after form submission (`snippets`, `hf`, `tweaks`, `migration`).
	 *
	 * @var string
	 */
	private static $active_tab = 'snippets';

	/**
	 * Boot admin hooks & AJAX endpoints.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( __CLASS__, 'handle_form_submissions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// Nonce-protected AJAX endpoints.
		add_action( 'wp_ajax_gawao_snippets_toggle', array( __CLASS__, 'ajax_toggle_snippet' ) );
		add_action( 'wp_ajax_gawao_snippets_delete', array( __CLASS__, 'ajax_delete_snippet' ) );
		add_action( 'wp_ajax_gawao_snippets_clear_error', array( __CLASS__, 'ajax_clear_error' ) );
		add_action( 'wp_ajax_gawao_snippets_check_syntax', array( __CLASS__, 'ajax_check_syntax' ) );
		add_action( 'wp_ajax_gawao_snippets_migrate', array( __CLASS__, 'ajax_migrate_legacy' ) );
	}

	/**
	 * Enqueue admin CSS & JS only on the Gawao Code Snippets screen.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'gawao-code-snippets' ) ) {
			return;
		}

		wp_enqueue_style(
			'gawao-snippets-admin',
			GAWAO_SNIPPETS_URL . 'assets/snippets-admin.css',
			array(),
			GAWAO_SNIPPETS_VERSION
		);

		wp_enqueue_script(
			'gawao-snippets-admin',
			GAWAO_SNIPPETS_URL . 'assets/snippets-admin.js',
			array(),
			GAWAO_SNIPPETS_VERSION,
			true
		);

		$lang = Gawao_Snippets_I18n::get_lang();

		wp_localize_script(
			'gawao-snippets-admin',
			'GawaoSnippetsAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gawao_snippets_admin_nonce' ),
				'i18n'    => Gawao_Snippets_I18n::get_js_strings( $lang ),
			)
		);
	}

	/**
	 * Handle POST form actions (Save Snippet, Save Header/Footer, Save Tweaks, Export/Import JSON, Uninstall Pref).
	 */
	public static function handle_form_submissions() {
		if ( empty( $_POST['gawao_snippets_action'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['gawao_snippets_action'] ) );
		$lang   = Gawao_Snippets_I18n::get_lang();

		switch ( $action ) {
			case 'save_snippet':
				check_admin_referer( 'gawao_snippets_save_snippet', 'gawao_snippets_nonce' );
				self::$active_tab = 'snippets';

				$code_type = isset( $_POST['snippet_code_type'] )
					? Gawao_Snippets_DB::sanitize_code_type( wp_unslash( $_POST['snippet_code_type'] ) )
					: 'php';

				if ( ! Gawao_Snippets_DB::current_user_can_manage( $code_type ) ) {
					self::$toast = array(
						'type' => 'err',
						'text' => Gawao_Snippets_I18n::t( 'msg_perm_denied', $lang ),
					);
					return;
				}

				$id          = isset( $_POST['snippet_id'] ) ? absint( $_POST['snippet_id'] ) : 0;
				$title       = isset( $_POST['snippet_title'] ) ? sanitize_text_field( wp_unslash( $_POST['snippet_title'] ) ) : '';
				$description = isset( $_POST['snippet_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['snippet_description'] ) ) : '';
				$location    = isset( $_POST['snippet_location'] ) ? sanitize_key( wp_unslash( $_POST['snippet_location'] ) ) : 'everywhere';
				$priority    = isset( $_POST['snippet_priority'] ) ? (int) $_POST['snippet_priority'] : 10;
				$is_active   = ! empty( $_POST['snippet_is_active'] ) ? 1 : 0;

				// Raw code is intentionally preserved after capability + nonce verification.
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$raw_code = isset( $_POST['snippet_code'] ) ? (string) wp_unslash( $_POST['snippet_code'] ) : '';

				$raw_pts = isset( $_POST['cond_post_types'] ) && is_array( $_POST['cond_post_types'] )
					? array_map( 'sanitize_key', wp_unslash( $_POST['cond_post_types'] ) )
					: array();
				$raw_url = isset( $_POST['cond_url_pattern'] ) ? sanitize_text_field( wp_unslash( $_POST['cond_url_pattern'] ) ) : '';
				$no_adm  = ! empty( $_POST['cond_exclude_admins'] );

				$last_error = '';
				if ( 'php' === $code_type ) {
					$syntax = Gawao_Snippets_Runner::validate_php_syntax( $raw_code );
					if ( ! $syntax['valid'] ) {
						$is_active  = 0;
						$last_error = $syntax['message'];
					}
				}

				Gawao_Snippets_DB::save_snippet(
					array(
						'id'          => $id,
						'title'       => $title,
						'description' => $description,
						'code_type'   => $code_type,
						'code'        => $raw_code,
						'location'    => $location,
						'conditions'  => array(
							'post_types'     => $raw_pts,
							'url_pattern'    => $raw_url,
							'exclude_admins' => $no_adm,
						),
						'priority'    => $priority,
						'is_active'   => $is_active,
						'last_error'  => $last_error,
					)
				);

				if ( '' !== $last_error ) {
					self::$toast = array(
						'type' => 'err',
						'text' => Gawao_Snippets_I18n::t( 'msg_snippet_syntax_err', $lang ) . ' ' . $last_error,
					);
				} else {
					self::$toast = array(
						'type' => 'ok',
						'text' => Gawao_Snippets_I18n::t( 'msg_snippet_saved', $lang ),
					);
				}
				break;

			case 'save_hf':
				check_admin_referer( 'gawao_snippets_save_hf', 'gawao_snippets_hf_nonce' );
				self::$active_tab = 'hf';

				if ( ! Gawao_Snippets_DB::current_user_can_manage( 'html' ) ) {
					self::$toast = array(
						'type' => 'err',
						'text' => Gawao_Snippets_I18n::t( 'msg_perm_denied', $lang ),
					);
					return;
				}

				// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$head_scripts   = isset( $_POST['header_scripts'] ) ? (string) wp_unslash( $_POST['header_scripts'] ) : '';
				$body_scripts   = isset( $_POST['body_scripts'] ) ? (string) wp_unslash( $_POST['body_scripts'] ) : '';
				$footer_scripts = isset( $_POST['footer_scripts'] ) ? (string) wp_unslash( $_POST['footer_scripts'] ) : '';
				// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

				Gawao_Snippets_DB::save_hf_settings(
					array(
						'header_scripts' => $head_scripts,
						'body_scripts'   => $body_scripts,
						'footer_scripts' => $footer_scripts,
						'exclude_admins' => ! empty( $_POST['exclude_admins'] ) ? '1' : '0',
					)
				);

				self::$toast = array(
					'type' => 'ok',
					'text' => Gawao_Snippets_I18n::t( 'msg_hf_saved', $lang ),
				);
				break;

			case 'save_tweaks':
				check_admin_referer( 'gawao_snippets_save_tweaks', 'gawao_snippets_tweaks_nonce' );
				self::$active_tab = 'tweaks';

				$submitted = isset( $_POST['tweaks'] ) && is_array( $_POST['tweaks'] )
					? array_map( 'sanitize_text_field', wp_unslash( $_POST['tweaks'] ) )
					: array();

				Gawao_Snippets_Tweaks::save_settings( $submitted );

				self::$toast = array(
					'type' => 'ok',
					'text' => Gawao_Snippets_I18n::t( 'msg_tweaks_saved', $lang ),
				);
				break;

			case 'export_json':
				check_admin_referer( 'gawao_snippets_export_json', 'gawao_snippets_export_nonce' );
				if ( ! Gawao_Snippets_DB::current_user_can_manage( 'php' ) ) {
					return;
				}

				$json     = Gawao_Snippets_Migrator::export_json();
				$filename = sprintf( 'gawao-code-snippets-backup-%s.json', gmdate( 'Y-m-d' ) );

				nocache_headers();
				header( 'Content-Type: application/json; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
				header( 'Content-Length: ' . strlen( $json ) );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Streaming raw JSON file download.
				echo $json;
				exit;

			case 'import_json':
				check_admin_referer( 'gawao_snippets_import_json', 'gawao_snippets_import_nonce' );
				self::$active_tab = 'migration';

				if ( ! Gawao_Snippets_DB::current_user_can_manage( 'php' ) ) {
					self::$toast = array(
						'type' => 'err',
						'text' => Gawao_Snippets_I18n::t( 'msg_perm_denied', $lang ),
					);
					return;
				}

				if ( empty( $_FILES['gawao_import_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['gawao_import_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					self::$toast = array(
						'type' => 'err',
						'text' => Gawao_Snippets_I18n::t( 'msg_import_err', $lang ),
					);
					return;
				}

				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$raw_json = (string) @file_get_contents( $_FILES['gawao_import_file']['tmp_name'] );
				$result   = Gawao_Snippets_Migrator::import_json( $raw_json );

				if ( ! $result['ok'] ) {
					self::$toast = array(
						'type' => 'err',
						'text' => Gawao_Snippets_I18n::t( 'msg_import_err', $lang ),
					);
				} else {
					self::$toast = array(
						'type' => 'ok',
						'text' => sprintf(
							'%s +%d imported (%d duplicates skipped).',
							Gawao_Snippets_I18n::t( 'msg_import_done', $lang ),
							(int) $result['imported'],
							(int) $result['skipped']
						),
					);
				}
				break;

			case 'save_uninstall_pref':
				check_admin_referer( 'gawao_snippets_uninstall_pref', 'gawao_snippets_uninstall_nonce' );
				self::$active_tab = 'migration';
				$clean_val        = ! empty( $_POST['clean_uninstall'] ) ? '1' : '0';
				update_option( Gawao_Snippets_DB::UNINSTALL_OPT_KEY, $clean_val, false );
				self::$toast = array(
					'type' => 'ok',
					'text' => Gawao_Snippets_I18n::t( 'saved_ok', $lang ),
				);
				break;
		}
	}

	/**
	 * AJAX: Toggle snippet active/inactive with pre-activation PHP syntax guard.
	 */
	public static function ajax_toggle_snippet() {
		check_ajax_referer( 'gawao_snippets_admin_nonce', 'nonce' );

		$id        = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$is_active = ! empty( $_POST['is_active'] );

		$snippet = Gawao_Snippets_DB::get_snippet( $id );
		if ( ! $snippet ) {
			wp_send_json_error( array( 'message' => 'Snippet not found.' ), 404 );
		}

		if ( ! Gawao_Snippets_DB::current_user_can_manage( $snippet['code_type'] ) ) {
			wp_send_json_error( array( 'message' => Gawao_Snippets_I18n::t( 'msg_perm_denied' ) ), 403 );
		}

		if ( $is_active && 'php' === $snippet['code_type'] ) {
			$syntax = Gawao_Snippets_Runner::validate_php_syntax( $snippet['code'] );
			if ( ! $syntax['valid'] ) {
				Gawao_Snippets_DB::record_fatal_pause( $id, $syntax['message'] );
				wp_send_json_error(
					array(
						'message'    => $syntax['message'],
						'last_error' => $syntax['message'],
					),
					422
				);
			}
		}

		$ok = Gawao_Snippets_DB::set_active( $id, $is_active, true );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'Database update failed.' ), 500 );
		}

		$active_count = count( Gawao_Snippets_DB::get_active_snippets() );
		wp_send_json_success(
			array(
				'id'           => $id,
				'is_active'    => $is_active ? 1 : 0,
				'active_count' => $active_count,
			)
		);
	}

	/**
	 * AJAX: Delete snippet by ID.
	 */
	public static function ajax_delete_snippet() {
		check_ajax_referer( 'gawao_snippets_admin_nonce', 'nonce' );

		$id      = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$snippet = Gawao_Snippets_DB::get_snippet( $id );
		if ( ! $snippet ) {
			wp_send_json_error( array( 'message' => 'Snippet not found.' ), 404 );
		}

		if ( ! Gawao_Snippets_DB::current_user_can_manage( $snippet['code_type'] ) ) {
			wp_send_json_error( array( 'message' => Gawao_Snippets_I18n::t( 'msg_perm_denied' ) ), 403 );
		}

		Gawao_Snippets_DB::delete_snippet( $id );
		wp_send_json_success(
			array(
				'id'           => $id,
				'active_count' => count( Gawao_Snippets_DB::get_active_snippets() ),
			)
		);
	}

	/**
	 * AJAX: Clear `last_error` alert badge on an auto-paused snippet.
	 */
	public static function ajax_clear_error() {
		check_ajax_referer( 'gawao_snippets_admin_nonce', 'nonce' );

		if ( ! Gawao_Snippets_DB::current_user_can_manage( 'settings' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		Gawao_Snippets_DB::clear_error( $id );
		wp_send_json_success( array( 'id' => $id ) );
	}

	/**
	 * AJAX: Live pre-save PHP syntax validation inside the snippet editor.
	 */
	public static function ajax_check_syntax() {
		check_ajax_referer( 'gawao_snippets_admin_nonce', 'nonce' );

		if ( ! Gawao_Snippets_DB::current_user_can_manage( 'php' ) ) {
			wp_send_json_error( array( 'message' => Gawao_Snippets_I18n::t( 'msg_perm_denied' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$code   = isset( $_POST['code'] ) ? (string) wp_unslash( $_POST['code'] ) : '';
		$result = Gawao_Snippets_Runner::validate_php_syntax( $code );

		if ( $result['valid'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	/**
	 * AJAX: 1-Click Migration from Code Snippets or WPCode.
	 */
	public static function ajax_migrate_legacy() {
		check_ajax_referer( 'gawao_snippets_admin_nonce', 'nonce' );

		if ( ! Gawao_Snippets_DB::current_user_can_manage( 'php' ) ) {
			wp_send_json_error( array( 'message' => Gawao_Snippets_I18n::t( 'msg_perm_denied' ) ), 403 );
		}

		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		if ( 'code_snippets' === $source ) {
			$res = Gawao_Snippets_Migrator::migrate_from_code_snippets();
			wp_send_json_success(
				array(
					'message' => sprintf( 'Code Snippets: +%d imported (%d skipped as duplicates).', (int) $res['imported'], (int) $res['skipped'] ),
					'result'  => $res,
				)
			);
		}

		if ( 'wpcode' === $source ) {
			$res    = Gawao_Snippets_Migrator::migrate_from_wpcode();
			$hf_txt = ! empty( $res['hf_merged'] ) ? ' + Global Header/Footer scripts merged.' : '';
			wp_send_json_success(
				array(
					'message' => sprintf( 'WPCode: +%d imported (%d skipped as duplicates)%s', (int) $res['imported'], (int) $res['skipped'], $hf_txt ),
					'result'  => $res,
				)
			);
		}

		wp_send_json_error( array( 'message' => 'Unknown migration source.' ), 400 );
	}

	/**
	 * Render the 4-Tab Gawao Suite Admin Page.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang             = Gawao_Snippets_I18n::get_lang();
		$all_snippets     = Gawao_Snippets_DB::get_all_snippets();
		$error_snippets   = Gawao_Snippets_DB::get_error_snippets();
		$hf_settings      = Gawao_Snippets_DB::get_hf_settings();
		$tweaks_catalog   = Gawao_Snippets_Tweaks::get_catalog();
		$tweaks_settings  = Gawao_Snippets_Tweaks::get_settings();
		$active_tweaks_ct = Gawao_Snippets_Tweaks::count_active();
		$mig_sources      = Gawao_Snippets_Migrator::detect_sources();
		$safe_mode_src    = Gawao_Snippets_Runner::get_safe_mode_source();
		$clean_uninstall  = '1' === (string) get_option( Gawao_Snippets_DB::UNINSTALL_OPT_KEY, '0' );

		$total_count  = count( $all_snippets );
		$active_count = 0;
		$type_counts  = array(
			'all'  => $total_count,
			'php'  => 0,
			'js'   => 0,
			'css'  => 0,
			'html' => 0,
		);

		foreach ( $all_snippets as $row ) {
			if ( ! empty( $row['is_active'] ) ) {
				++$active_count;
			}
			$ct = $row['code_type'];
			if ( isset( $type_counts[ $ct ] ) ) {
				++$type_counts[ $ct ];
			}
		}

		$hf_configured = ( '' !== $hf_settings['header_scripts'] || '' !== $hf_settings['body_scripts'] || '' !== $hf_settings['footer_scripts'] );

		// Support URL `?tab=...` and `?edit_id=...`.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$req_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( in_array( $req_tab, array( 'snippets', 'hf', 'tweaks', 'migration' ), true ) ) {
			self::$active_tab = $req_tab;
		}
		$current_tab = self::$active_tab;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_id      = isset( $_GET['edit_id'] ) ? absint( $_GET['edit_id'] ) : 0;
		$edit_snippet = $edit_id > 0 ? Gawao_Snippets_DB::get_snippet( $edit_id ) : null;

		$public_post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $public_post_types['attachment'] );

		$locations = array(
			'everywhere'     => Gawao_Snippets_I18n::t( 'loc_everywhere', $lang ),
			'frontend_only'  => Gawao_Snippets_I18n::t( 'loc_frontend_only', $lang ),
			'admin_only'     => Gawao_Snippets_I18n::t( 'loc_admin_only', $lang ),
			'site_head'      => Gawao_Snippets_I18n::t( 'loc_site_head', $lang ),
			'body_open'      => Gawao_Snippets_I18n::t( 'loc_body_open', $lang ),
			'site_footer'    => Gawao_Snippets_I18n::t( 'loc_site_footer', $lang ),
			'before_content' => Gawao_Snippets_I18n::t( 'loc_before_content', $lang ),
			'after_content'  => Gawao_Snippets_I18n::t( 'loc_after_content', $lang ),
			'shortcode_only' => Gawao_Snippets_I18n::t( 'loc_shortcode_only', $lang ),
		);

		$recovery_url = admin_url( 'admin.php?page=gawao-code-snippets&gawao_safe_mode=1' );
		$normal_url   = admin_url( 'admin.php?page=gawao-code-snippets' );
		?>
		<div class="wrap gawao-cs-wrap">

			<!-- Header Card -->
			<div class="gawao-cs-header">
				<div class="gawao-cs-brand">
					<div class="gawao-cs-logo">
						<span class="dashicons dashicons-editor-code"></span>
					</div>
					<div>
						<h1>
							<?php echo esc_html( Gawao_Snippets_I18n::t( 'page_title', $lang ) ); ?>
							<span class="gawao-cs-pill">v<?php echo esc_html( GAWAO_SNIPPETS_VERSION ); ?></span>
							<?php if ( '' !== $safe_mode_src ) : ?>
								<span class="gawao-cs-pill is-amber">
									<span class="dashicons dashicons-warning"></span>
									<?php echo esc_html( Gawao_Snippets_I18n::t( 'pill_safe_mode_on', $lang ) ); ?>
								</span>
							<?php else : ?>
								<span class="gawao-cs-pill is-green">
									<span class="dashicons dashicons-shield-alt"></span>
									<?php echo esc_html( Gawao_Snippets_I18n::t( 'pill_shield_ready', $lang ) ); ?>
								</span>
							<?php endif; ?>
						</h1>
						<p class="gawao-cs-sub"><?php echo esc_html( Gawao_Snippets_I18n::t( 'page_sub', $lang ) ); ?></p>
					</div>
				</div>
				<div class="gawao-cs-actions">
					<button type="button" class="button gawao-cs-btn-primary" id="gawao-cs-open-new">
						<span class="dashicons dashicons-plus-alt2"></span>
						<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_new_snippet', $lang ) ); ?></span>
					</button>
				</div>
			</div>

			<!-- Safe-Mode Active Banner -->
			<?php if ( '' !== $safe_mode_src ) : ?>
				<div class="gawao-cs-alert is-amber">
					<div class="gawao-cs-alert-body">
						<span class="dashicons dashicons-shield"></span>
						<div>
							<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'safe_mode_banner_title', $lang ) ); ?></strong>
							<p>
								<?php
								echo esc_html(
									'constant' === $safe_mode_src
										? Gawao_Snippets_I18n::t( 'safe_mode_banner_const', $lang )
										: Gawao_Snippets_I18n::t( 'safe_mode_banner_url', $lang )
								);
								?>
							</p>
						</div>
					</div>
					<?php if ( 'url' === $safe_mode_src ) : ?>
						<a href="<?php echo esc_url( $normal_url ); ?>" class="button gawao-cs-btn">
							<?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_exit_safe_mode', $lang ) ); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<!-- Auto-Paused Fatal Snippets Recovery Alert -->
			<?php if ( ! empty( $error_snippets ) ) : ?>
				<div class="gawao-cs-alert is-red" id="gawao-cs-paused-banner">
					<div class="gawao-cs-alert-stack">
						<div class="gawao-cs-alert-head">
							<span class="dashicons dashicons-warning"></span>
							<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'paused_alert_title', $lang ) ); ?></strong>
						</div>
						<ul class="gawao-cs-paused-list">
							<?php foreach ( $error_snippets as $err_row ) : ?>
								<li data-error-row="<?php echo esc_attr( (string) $err_row['id'] ); ?>">
									<div class="gawao-cs-paused-info">
										<strong>#<?php echo esc_html( (string) $err_row['id'] ); ?> — <?php echo esc_html( $err_row['title'] ); ?></strong>
										<code><?php echo esc_html( $err_row['last_error'] ); ?></code>
									</div>
									<div class="gawao-cs-paused-btns">
										<button type="button" class="button gawao-cs-btn gawao-cs-edit-trigger" data-id="<?php echo esc_attr( (string) $err_row['id'] ); ?>">
											<span class="dashicons dashicons-edit"></span>
											<?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_edit_fix', $lang ) ); ?>
										</button>
										<button type="button" class="button gawao-cs-btn gawao-cs-clear-err-btn" data-id="<?php echo esc_attr( (string) $err_row['id'] ); ?>">
											<?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_dismiss_error', $lang ) ); ?>
										</button>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			<?php endif; ?>

			<!-- Toast Feedback -->
			<?php if ( null !== self::$toast ) : ?>
				<div class="gawao-cs-toast <?php echo 'ok' === self::$toast['type'] ? 'is-ok' : 'is-err'; ?>">
					<span class="dashicons <?php echo 'ok' === self::$toast['type'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
					<span><?php echo esc_html( self::$toast['text'] ); ?></span>
				</div>
			<?php endif; ?>

			<!-- 4 Executive KPI Cards -->
			<div class="gawao-cs-stats">
				<div class="gawao-cs-stat">
					<span class="gawao-cs-stat-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'stat_active_snippets', $lang ) ); ?></span>
					<span class="gawao-cs-stat-val is-blue">
						<span id="gawao-cs-kpi-active"><?php echo esc_html( (string) $active_count ); ?></span>
						<small>/ <?php echo esc_html( (string) $total_count ); ?></small>
					</span>
				</div>
				<div class="gawao-cs-stat">
					<span class="gawao-cs-stat-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'stat_panic_shield', $lang ) ); ?></span>
					<?php if ( ! empty( $error_snippets ) ) : ?>
						<span class="gawao-cs-stat-val is-text is-red">
							<?php echo esc_html( count( $error_snippets ) . ' ' . Gawao_Snippets_I18n::t( 'stat_shield_paused', $lang ) ); ?>
						</span>
					<?php else : ?>
						<span class="gawao-cs-stat-val is-text is-green">
							<?php echo esc_html( Gawao_Snippets_I18n::t( 'stat_shield_ok', $lang ) ); ?>
						</span>
					<?php endif; ?>
				</div>
				<div class="gawao-cs-stat">
					<span class="gawao-cs-stat-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'stat_hf_scripts', $lang ) ); ?></span>
					<span class="gawao-cs-stat-val is-text <?php echo $hf_configured ? 'is-blue' : ''; ?>">
						<?php echo esc_html( Gawao_Snippets_I18n::t( $hf_configured ? 'stat_hf_active' : 'stat_hf_empty', $lang ) ); ?>
					</span>
				</div>
				<div class="gawao-cs-stat">
					<span class="gawao-cs-stat-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'stat_tweaks', $lang ) ); ?></span>
					<span class="gawao-cs-stat-val is-green">
						<?php echo esc_html( (string) $active_tweaks_ct ); ?>
						<small>/ 10</small>
					</span>
				</div>
			</div>

			<!-- 4 Main Navigation Tabs -->
			<div class="gawao-cs-tabs" role="tablist">
				<button type="button" class="gawao-cs-tab <?php echo 'snippets' === $current_tab ? 'is-active' : ''; ?>" data-tab="snippets">
					<span class="dashicons dashicons-editor-code"></span>
					<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'tab_snippets', $lang ) ); ?></span>
					<span class="gawao-cs-tab-count"><?php echo esc_html( (string) $total_count ); ?></span>
				</button>
				<button type="button" class="gawao-cs-tab <?php echo 'hf' === $current_tab ? 'is-active' : ''; ?>" data-tab="hf">
					<span class="dashicons dashicons-media-code"></span>
					<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'tab_header_footer', $lang ) ); ?></span>
				</button>
				<button type="button" class="gawao-cs-tab <?php echo 'tweaks' === $current_tab ? 'is-active' : ''; ?>" data-tab="tweaks">
					<span class="dashicons dashicons-performance"></span>
					<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'tab_tweaks', $lang ) ); ?></span>
					<?php if ( $active_tweaks_ct > 0 ) : ?>
						<span class="gawao-cs-tab-count is-green"><?php echo esc_html( (string) $active_tweaks_ct ); ?></span>
					<?php endif; ?>
				</button>
				<button type="button" class="gawao-cs-tab <?php echo 'migration' === $current_tab ? 'is-active' : ''; ?>" data-tab="migration">
					<span class="dashicons dashicons-database-import"></span>
					<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'tab_migration', $lang ) ); ?></span>
				</button>
			</div>

			<!-- =================================================================== -->
			<!-- TAB 1: ALL SNIPPETS & EDITOR                                        -->
			<!-- =================================================================== -->
			<div class="gawao-cs-panel <?php echo 'snippets' === $current_tab ? 'is-active' : ''; ?>" data-panel="snippets">

				<?php
				$ed_id       = $edit_snippet ? (int) $edit_snippet['id'] : 0;
				$ed_title    = $edit_snippet ? (string) $edit_snippet['title'] : '';
				$ed_desc     = $edit_snippet ? (string) $edit_snippet['description'] : '';
				$ed_type     = $edit_snippet ? (string) $edit_snippet['code_type'] : 'php';
				$ed_code     = $edit_snippet ? (string) $edit_snippet['code'] : '';
				$ed_loc      = $edit_snippet ? (string) $edit_snippet['location'] : 'everywhere';
				$ed_prio     = $edit_snippet ? (int) $edit_snippet['priority'] : 10;
				$ed_act      = $edit_snippet ? (int) $edit_snippet['is_active'] : 1;
				$ed_cond     = $edit_snippet ? $edit_snippet['conditions'] : Gawao_Snippets_DB::default_conditions();
				$drawer_open = ( null !== $edit_snippet );
				?>

				<!-- Add / Edit Snippet Drawer Card -->
				<div class="gawao-cs-card gawao-cs-editor-drawer <?php echo $drawer_open ? 'is-open' : ''; ?>" id="gawao-cs-editor-drawer">
					<div class="gawao-cs-drawer-head">
						<h2 class="gawao-cs-card-title" id="gawao-cs-editor-heading">
							<span class="dashicons dashicons-edit"></span>
							<span><?php echo esc_html( Gawao_Snippets_I18n::t( $ed_id > 0 ? 'editor_edit_title' : 'editor_add_title', $lang ) ); ?></span>
						</h2>
						<div class="gawao-cs-shortcode-preview <?php echo $ed_id > 0 ? '' : 'is-hidden'; ?>" id="gawao-cs-editor-sc-wrap">
							<code id="gawao-cs-editor-sc">[gawao_snippet id="<?php echo esc_html( (string) $ed_id ); ?>"]</code>
							<button type="button" class="button gawao-cs-btn gawao-cs-copy-btn" data-copy-target="#gawao-cs-editor-sc">
								<?php echo esc_html( Gawao_Snippets_I18n::t( 'copy', $lang ) ); ?>
							</button>
						</div>
					</div>

					<form method="post" action="" id="gawao-cs-snippet-form">
						<?php wp_nonce_field( 'gawao_snippets_save_snippet', 'gawao_snippets_nonce' ); ?>
						<input type="hidden" name="gawao_snippets_action" value="save_snippet" />
						<input type="hidden" name="snippet_id" id="gawao-cs-f-id" value="<?php echo esc_attr( (string) $ed_id ); ?>" />

						<div class="gawao-cs-form-grid-4">
							<div class="gawao-cs-col-span-2">
								<label class="gawao-cs-label" for="gawao-cs-f-title"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_title', $lang ) ); ?></label>
								<input type="text" class="gawao-cs-input" name="snippet_title" id="gawao-cs-f-title" required value="<?php echo esc_attr( $ed_title ); ?>" placeholder="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'field_title_ph', $lang ) ); ?>" />
							</div>
							<div>
								<label class="gawao-cs-label" for="gawao-cs-f-type"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_code_type', $lang ) ); ?></label>
								<select class="gawao-cs-select" name="snippet_code_type" id="gawao-cs-f-type">
									<option value="php" <?php selected( $ed_type, 'php' ); ?>>PHP (Functions / Hooks)</option>
									<option value="js" <?php selected( $ed_type, 'js' ); ?>>JavaScript (JS)</option>
									<option value="css" <?php selected( $ed_type, 'css' ); ?>>CSS Styles</option>
									<option value="html" <?php selected( $ed_type, 'html' ); ?>>HTML / Mixed Embed</option>
								</select>
							</div>
							<div>
								<label class="gawao-cs-label" for="gawao-cs-f-priority"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_priority', $lang ) ); ?></label>
								<input type="number" class="gawao-cs-input" name="snippet_priority" id="gawao-cs-f-priority" value="<?php echo esc_attr( (string) $ed_prio ); ?>" min="-999" max="9999" />
							</div>
						</div>

						<div class="gawao-cs-form-grid-2">
							<div>
								<label class="gawao-cs-label" for="gawao-cs-f-location"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_location', $lang ) ); ?></label>
								<select class="gawao-cs-select" name="snippet_location" id="gawao-cs-f-location">
									<?php foreach ( $locations as $loc_key => $loc_label ) : ?>
										<option value="<?php echo esc_attr( $loc_key ); ?>" <?php selected( $ed_loc, $loc_key ); ?>>
											<?php echo esc_html( $loc_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div>
								<label class="gawao-cs-label" for="gawao-cs-f-desc"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_description', $lang ) ); ?></label>
								<input type="text" class="gawao-cs-input" name="snippet_description" id="gawao-cs-f-desc" value="<?php echo esc_attr( $ed_desc ); ?>" placeholder="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'field_desc_ph', $lang ) ); ?>" />
							</div>
						</div>

						<!-- Monospace Code Editor with Line Gutter -->
						<div class="gawao-cs-code-section">
							<div class="gawao-cs-code-bar">
								<label class="gawao-cs-label" for="gawao-cs-f-code"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_code', $lang ) ); ?></label>
								<button type="button" class="button gawao-cs-btn" id="gawao-cs-check-syntax-btn">
									<span class="dashicons dashicons-yes"></span>
									<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_check_syntax', $lang ) ); ?></span>
								</button>
							</div>

							<div class="gawao-cs-editor-shell">
								<div class="gawao-cs-line-gutter" id="gawao-cs-line-gutter" aria-hidden="true">1</div>
								<textarea class="gawao-cs-code-area gawao-cs-tab-editor" name="snippet_code" id="gawao-cs-f-code" rows="13" spellcheck="false" autocapitalize="off" autocomplete="off" autocorrect="off"><?php echo esc_textarea( $ed_code ); ?></textarea>
							</div>

							<div class="gawao-cs-syntax-result is-hidden" id="gawao-cs-syntax-result"></div>

							<p class="gawao-cs-hint" id="gawao-cs-type-hint"
								data-hint-php="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'field_code_hint_php', $lang ) ); ?>"
								data-hint-js="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'field_code_hint_js', $lang ) ); ?>"
								data-hint-css="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'field_code_hint_css', $lang ) ); ?>"
								data-hint-html="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'field_code_hint_html', $lang ) ); ?>">
								<?php echo esc_html( Gawao_Snippets_I18n::t( 'field_code_hint_' . $ed_type, $lang ) ); ?>
							</p>
						</div>

						<!-- Smart Targeting Conditions -->
						<details class="gawao-cs-conditions-box" <?php echo ( ! empty( $ed_cond['post_types'] ) || ! empty( $ed_cond['url_pattern'] ) || ! empty( $ed_cond['exclude_admins'] ) ) ? 'open' : ''; ?>>
							<summary>
								<span class="dashicons dashicons-filter"></span>
								<?php echo esc_html( Gawao_Snippets_I18n::t( 'field_conditions_title', $lang ) ); ?>
							</summary>
							<div class="gawao-cs-conditions-inner">
								<div class="gawao-cs-form-grid-2">
									<div>
										<span class="gawao-cs-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_cond_post_types', $lang ) ); ?></span>
										<div class="gawao-cs-pt-chips">
											<?php foreach ( $public_post_types as $pt_slug => $pt_obj ) : ?>
												<label class="gawao-cs-pt-chip">
													<input type="checkbox" name="cond_post_types[]" class="gawao-cs-f-pt" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, (array) $ed_cond['post_types'], true ) ); ?> />
													<span><?php echo esc_html( $pt_obj->labels->singular_name . ' (' . $pt_slug . ')' ); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									</div>
									<div>
										<label class="gawao-cs-label" for="gawao-cs-f-url"><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_cond_url', $lang ) ); ?></label>
										<input type="text" class="gawao-cs-input gawao-cs-mono-input" name="cond_url_pattern" id="gawao-cs-f-url" value="<?php echo esc_attr( (string) $ed_cond['url_pattern'] ); ?>" placeholder="/blog/*" />
									</div>
								</div>

								<div class="gawao-cs-mt-12">
									<label class="gawao-cs-switch-row">
										<input type="checkbox" name="cond_exclude_admins" id="gawao-cs-f-noadmin" value="1" <?php checked( ! empty( $ed_cond['exclude_admins'] ) ); ?> />
										<span class="gawao-cs-switch-ui"></span>
										<span class="gawao-cs-switch-text">
											<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_cond_no_admin', $lang ) ); ?></strong>
										</span>
									</label>
								</div>
							</div>
						</details>

						<div class="gawao-cs-drawer-footer">
							<label class="gawao-cs-switch-row">
								<input type="checkbox" name="snippet_is_active" id="gawao-cs-f-active" value="1" <?php checked( 1 === $ed_act ); ?> />
								<span class="gawao-cs-switch-ui"></span>
								<span class="gawao-cs-switch-text">
									<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'field_active_on_save', $lang ) ); ?></strong>
								</span>
							</label>

							<div class="gawao-cs-drawer-btns">
								<button type="button" class="button gawao-cs-btn" id="gawao-cs-cancel-edit">
									<?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_cancel_edit', $lang ) ); ?>
								</button>
								<button type="submit" class="button gawao-cs-btn-primary">
									<span class="dashicons dashicons-saved"></span>
									<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_save_snippet', $lang ) ); ?></span>
								</button>
							</div>
						</div>
					</form>
				</div>

				<!-- Snippets Library Card (Live Filter + Table) -->
				<div class="gawao-cs-card">
					<div class="gawao-cs-toolbar">
						<div class="gawao-cs-filter-pills" role="group">
							<button type="button" class="gawao-cs-filter-pill is-active" data-filter-type="all">
								<?php echo esc_html( Gawao_Snippets_I18n::t( 'filter_all', $lang ) ); ?>
								<span><?php echo esc_html( (string) $type_counts['all'] ); ?></span>
							</button>
							<button type="button" class="gawao-cs-filter-pill" data-filter-type="php">
								PHP <span><?php echo esc_html( (string) $type_counts['php'] ); ?></span>
							</button>
							<button type="button" class="gawao-cs-filter-pill" data-filter-type="js">
								JS <span><?php echo esc_html( (string) $type_counts['js'] ); ?></span>
							</button>
							<button type="button" class="gawao-cs-filter-pill" data-filter-type="css">
								CSS <span><?php echo esc_html( (string) $type_counts['css'] ); ?></span>
							</button>
							<button type="button" class="gawao-cs-filter-pill" data-filter-type="html">
								HTML <span><?php echo esc_html( (string) $type_counts['html'] ); ?></span>
							</button>
						</div>

						<div class="gawao-cs-search-box">
							<span class="dashicons dashicons-search"></span>
							<input type="search" id="gawao-cs-search-input" placeholder="<?php echo esc_attr( Gawao_Snippets_I18n::t( 'search_placeholder', $lang ) ); ?>" />
						</div>
					</div>

					<?php if ( empty( $all_snippets ) ) : ?>
						<div class="gawao-cs-empty">
							<span class="dashicons dashicons-editor-code"></span>
							<h3><?php echo esc_html( Gawao_Snippets_I18n::t( 'empty_snippets_title', $lang ) ); ?></h3>
							<p><?php echo esc_html( Gawao_Snippets_I18n::t( 'empty_snippets_desc', $lang ) ); ?></p>
						</div>
					<?php else : ?>
						<div class="gawao-cs-table-wrap">
							<table class="gawao-cs-table" id="gawao-cs-snippets-table">
								<thead>
									<tr>
										<th class="col-status"><?php echo esc_html( Gawao_Snippets_I18n::t( 'col_status', $lang ) ); ?></th>
										<th class="col-snippet"><?php echo esc_html( Gawao_Snippets_I18n::t( 'col_snippet', $lang ) ); ?></th>
										<th class="col-type"><?php echo esc_html( Gawao_Snippets_I18n::t( 'col_type', $lang ) ); ?></th>
										<th class="col-location"><?php echo esc_html( Gawao_Snippets_I18n::t( 'col_location', $lang ) ); ?></th>
										<th class="col-priority"><?php echo esc_html( Gawao_Snippets_I18n::t( 'col_priority', $lang ) ); ?></th>
										<th class="col-actions"><?php echo esc_html( Gawao_Snippets_I18n::t( 'col_actions', $lang ) ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $all_snippets as $row ) : ?>
										<?php
										$rid        = (int) $row['id'];
										$rtype      = (string) $row['code_type'];
										$rloc       = (string) $row['location'];
										$rloc_label = isset( $locations[ $rloc ] ) ? $locations[ $rloc ] : $rloc;
										$rcond      = $row['conditions'];
										$shortcode  = sprintf( '[gawao_snippet id="%d"]', $rid );
										$search_str = strtolower( $rid . ' ' . $row['title'] . ' ' . $row['description'] . ' ' . $rtype . ' ' . $rloc );
										?>
										<tr class="gawao-cs-row <?php echo ! empty( $row['last_error'] ) ? 'has-error' : ''; ?>"
											data-row-id="<?php echo esc_attr( (string) $rid ); ?>"
											data-type="<?php echo esc_attr( $rtype ); ?>"
											data-search="<?php echo esc_attr( $search_str ); ?>">
											<td class="col-status">
												<label class="gawao-cs-switch-row is-compact">
													<input type="checkbox" class="gawao-cs-ajax-toggle" data-id="<?php echo esc_attr( (string) $rid ); ?>" <?php checked( 1 === (int) $row['is_active'] ); ?> />
													<span class="gawao-cs-switch-ui"></span>
												</label>
											</td>
											<td class="col-snippet">
												<div class="gawao-cs-row-title">
													<a href="#" class="gawao-cs-edit-trigger" data-id="<?php echo esc_attr( (string) $rid ); ?>">
														<?php echo esc_html( $row['title'] ); ?>
													</a>
													<span class="gawao-cs-id-tag">#<?php echo esc_html( (string) $rid ); ?></span>
												</div>
												<?php if ( '' !== $row['description'] ) : ?>
													<p class="gawao-cs-row-desc"><?php echo esc_html( $row['description'] ); ?></p>
												<?php endif; ?>
												<div class="gawao-cs-row-meta">
													<code class="gawao-cs-sc-chip gawao-cs-copy-inline" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="Click to copy shortcode">
														<?php echo esc_html( $shortcode ); ?>
													</code>
												</div>
												<div class="gawao-cs-row-err <?php echo '' === $row['last_error'] ? 'is-hidden' : ''; ?>">
													<span class="dashicons dashicons-warning"></span>
													<span class="gawao-cs-row-err-text"><?php echo esc_html( $row['last_error'] ); ?></span>
												</div>
											</td>
											<td class="col-type">
												<span class="gawao-cs-type-badge type-<?php echo esc_attr( $rtype ); ?>">
													<?php echo esc_html( strtoupper( $rtype ) ); ?>
												</span>
											</td>
											<td class="col-location">
												<div class="gawao-cs-loc-main"><?php echo esc_html( $rloc_label ); ?></div>
												<div class="gawao-cs-cond-tags">
													<?php if ( ! empty( $rcond['post_types'] ) ) : ?>
														<span class="gawao-cs-cond-tag"><?php echo esc_html( implode( ', ', $rcond['post_types'] ) ); ?></span>
													<?php endif; ?>
													<?php if ( ! empty( $rcond['url_pattern'] ) ) : ?>
														<span class="gawao-cs-cond-tag"><?php echo esc_html( $rcond['url_pattern'] ); ?></span>
													<?php endif; ?>
													<?php if ( ! empty( $rcond['exclude_admins'] ) ) : ?>
														<span class="gawao-cs-cond-tag">No Admins</span>
													<?php endif; ?>
												</div>
											</td>
											<td class="col-priority">
												<span class="gawao-cs-prio-pill"><?php echo esc_html( (string) $row['priority'] ); ?></span>
											</td>
											<td class="col-actions">
												<div class="gawao-cs-row-actions">
													<button type="button" class="button gawao-cs-btn is-sm gawao-cs-edit-trigger" data-id="<?php echo esc_attr( (string) $rid ); ?>">
														<span class="dashicons dashicons-edit"></span>
														<?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_edit', $lang ) ); ?>
													</button>
													<button type="button" class="button gawao-cs-btn is-sm is-danger gawao-cs-delete-btn" data-id="<?php echo esc_attr( (string) $rid ); ?>">
														<span class="dashicons dashicons-trash"></span>
													</button>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
							<div class="gawao-cs-no-match is-hidden" id="gawao-cs-no-match">
								<?php echo esc_html( Gawao_Snippets_I18n::t( 'no_match_filter', $lang ) ); ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<!-- Emergency Panic Safe-Mode Recovery URL Box -->
				<div class="gawao-cs-card gawao-cs-recovery-card">
					<h3 class="gawao-cs-card-title">
						<span class="dashicons dashicons-sos"></span>
						<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'recovery_card_title', $lang ) ); ?></span>
					</h3>
					<p class="gawao-cs-lead"><?php echo esc_html( Gawao_Snippets_I18n::t( 'recovery_card_desc', $lang ) ); ?></p>

					<div class="gawao-cs-form-grid-2">
						<div>
							<span class="gawao-cs-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'recovery_admin_url_lbl', $lang ) ); ?></span>
							<div class="gawao-cs-copy-box">
								<code id="gawao-cs-rec-url"><?php echo esc_html( $recovery_url ); ?></code>
								<button type="button" class="button gawao-cs-btn gawao-cs-copy-btn" data-copy-target="#gawao-cs-rec-url">
									<?php echo esc_html( Gawao_Snippets_I18n::t( 'copy', $lang ) ); ?>
								</button>
							</div>
						</div>
						<div>
							<span class="gawao-cs-label"><?php echo esc_html( Gawao_Snippets_I18n::t( 'recovery_wpconfig_lbl', $lang ) ); ?></span>
							<div class="gawao-cs-copy-box">
								<code id="gawao-cs-rec-const">define( 'GAWAO_SNIPPETS_SAFE_MODE', true );</code>
								<button type="button" class="button gawao-cs-btn gawao-cs-copy-btn" data-copy-target="#gawao-cs-rec-const">
									<?php echo esc_html( Gawao_Snippets_I18n::t( 'copy', $lang ) ); ?>
								</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Embedded JSON map for 0-ms drawer editing -->
				<?php
				$snippets_map = array();
				foreach ( $all_snippets as $s_row ) {
					$snippets_map[ (int) $s_row['id'] ] = array(
						'id'          => (int) $s_row['id'],
						'title'       => $s_row['title'],
						'description' => $s_row['description'],
						'code_type'   => $s_row['code_type'],
						'code'        => $s_row['code'],
						'location'    => $s_row['location'],
						'priority'    => (int) $s_row['priority'],
						'is_active'   => (int) $s_row['is_active'],
						'conditions'  => $s_row['conditions'],
					);
				}
				?>
				<script type="application/json" id="gawao-cs-snippets-json"><?php echo wp_json_encode( $snippets_map, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
			</div>

			<!-- =================================================================== -->
			<!-- TAB 2: GLOBAL HEADER & FOOTER SCRIPTS                               -->
			<!-- =================================================================== -->
			<div class="gawao-cs-panel <?php echo 'hf' === $current_tab ? 'is-active' : ''; ?>" data-panel="hf">
				<div class="gawao-cs-card">
					<h2 class="gawao-cs-card-title">
						<span class="dashicons dashicons-media-code"></span>
						<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_card_title', $lang ) ); ?></span>
					</h2>
					<p class="gawao-cs-lead"><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_card_desc', $lang ) ); ?></p>

					<form method="post" action="">
						<?php wp_nonce_field( 'gawao_snippets_save_hf', 'gawao_snippets_hf_nonce' ); ?>
						<input type="hidden" name="gawao_snippets_action" value="save_hf" />

						<div class="gawao-cs-highlight-switch">
							<label class="gawao-cs-switch-row">
								<input type="checkbox" name="exclude_admins" value="1" <?php checked( '1' === $hf_settings['exclude_admins'] ); ?> />
								<span class="gawao-cs-switch-ui"></span>
								<span class="gawao-cs-switch-text">
									<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_exclude_admins_title', $lang ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_exclude_admins_desc', $lang ) ); ?></small>
								</span>
							</label>
						</div>

						<div class="gawao-cs-hf-block">
							<label class="gawao-cs-label" for="gawao-cs-hf-head"><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_head_label', $lang ) ); ?></label>
							<textarea class="gawao-cs-code-area is-standalone gawao-cs-tab-editor" name="header_scripts" id="gawao-cs-hf-head" rows="7" spellcheck="false" placeholder="<!-- Google tag (gtag.js) or Search Console meta tag -->"><?php echo esc_textarea( $hf_settings['header_scripts'] ); ?></textarea>
						</div>

						<div class="gawao-cs-hf-block">
							<label class="gawao-cs-label" for="gawao-cs-hf-body"><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_body_label', $lang ) ); ?></label>
							<textarea class="gawao-cs-code-area is-standalone gawao-cs-tab-editor" name="body_scripts" id="gawao-cs-hf-body" rows="5" spellcheck="false" placeholder="<!-- Google Tag Manager (noscript) -->"><?php echo esc_textarea( $hf_settings['body_scripts'] ); ?></textarea>
						</div>

						<div class="gawao-cs-hf-block">
							<label class="gawao-cs-label" for="gawao-cs-hf-footer"><?php echo esc_html( Gawao_Snippets_I18n::t( 'hf_footer_label', $lang ) ); ?></label>
							<textarea class="gawao-cs-code-area is-standalone gawao-cs-tab-editor" name="footer_scripts" id="gawao-cs-hf-footer" rows="7" spellcheck="false" placeholder="<!-- Deferred analytics or chat widget scripts -->"><?php echo esc_textarea( $hf_settings['footer_scripts'] ); ?></textarea>
						</div>

						<div class="gawao-cs-save-bar">
							<button type="submit" class="button gawao-cs-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_save_hf', $lang ) ); ?></span>
							</button>
						</div>
					</form>
				</div>
			</div>

			<!-- =================================================================== -->
			<!-- TAB 3: 1-CLICK ZERO-BLOAT WP TWEAKS (10 READY-MADE SWITCHES)        -->
			<!-- =================================================================== -->
			<div class="gawao-cs-panel <?php echo 'tweaks' === $current_tab ? 'is-active' : ''; ?>" data-panel="tweaks">
				<div class="gawao-cs-card">
					<div class="gawao-cs-card-head-flex">
						<div>
							<h2 class="gawao-cs-card-title is-borderless">
								<span class="dashicons dashicons-performance"></span>
								<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'tweaks_card_title', $lang ) ); ?></span>
							</h2>
							<p class="gawao-cs-lead gawao-cs-mb-0"><?php echo esc_html( Gawao_Snippets_I18n::t( 'tweaks_card_desc', $lang ) ); ?></p>
						</div>
						<button type="button" class="button gawao-cs-btn" id="gawao-cs-preset-recommended">
							<span class="dashicons dashicons-awards"></span>
							<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_preset_recommended', $lang ) ); ?></span>
						</button>
					</div>

					<hr class="gawao-cs-sep" />

					<form method="post" action="">
						<?php wp_nonce_field( 'gawao_snippets_save_tweaks', 'gawao_snippets_tweaks_nonce' ); ?>
						<input type="hidden" name="gawao_snippets_action" value="save_tweaks" />

						<div class="gawao-cs-tweaks-grid">
							<?php foreach ( $tweaks_catalog as $tw_key => $tw_meta ) : ?>
								<?php $is_on = ( '1' === $tweaks_settings[ $tw_key ] ); ?>
								<label class="gawao-cs-tweak-card <?php echo $is_on ? 'is-enabled' : ''; ?>">
									<div class="gawao-cs-tweak-top">
										<div class="gawao-cs-tweak-icon">
											<span class="dashicons <?php echo esc_attr( $tw_meta['icon'] ); ?>"></span>
										</div>
										<div class="gawao-cs-tweak-badges">
											<span class="gawao-cs-pill <?php echo esc_attr( $tw_meta['cat_badge'] ); ?>">
												<?php echo esc_html( Gawao_Snippets_I18n::t( $tw_meta['cat_key'], $lang ) ); ?>
											</span>
										</div>
										<div class="gawao-cs-switch-row is-compact">
											<input type="checkbox"
												class="gawao-cs-tweak-cb"
												name="tweaks[<?php echo esc_attr( $tw_key ); ?>]"
												value="1"
												data-recommended="<?php echo ! empty( $tw_meta['recommended'] ) ? '1' : '0'; ?>"
												<?php checked( $is_on ); ?> />
											<span class="gawao-cs-switch-ui"></span>
										</div>
									</div>
									<div class="gawao-cs-tweak-content">
										<strong><?php echo esc_html( Gawao_Snippets_I18n::t( $tw_meta['title_key'], $lang ) ); ?></strong>
										<p><?php echo esc_html( Gawao_Snippets_I18n::t( $tw_meta['desc_key'], $lang ) ); ?></p>
									</div>
								</label>
							<?php endforeach; ?>
						</div>

						<div class="gawao-cs-save-bar">
							<button type="submit" class="button gawao-cs-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_save_tweaks', $lang ) ); ?></span>
							</button>
						</div>
					</form>
				</div>
			</div>

			<!-- =================================================================== -->
			<!-- TAB 4: IMPORT / EXPORT & 1-CLICK MIGRATION                          -->
			<!-- =================================================================== -->
			<div class="gawao-cs-panel <?php echo 'migration' === $current_tab ? 'is-active' : ''; ?>" data-panel="migration">

				<!-- 1-Click Legacy Plugin Migration -->
				<div class="gawao-cs-card">
					<h2 class="gawao-cs-card-title">
						<span class="dashicons dashicons-migrate"></span>
						<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_card_title', $lang ) ); ?></span>
					</h2>
					<p class="gawao-cs-lead"><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_card_desc', $lang ) ); ?></p>

					<div class="gawao-cs-form-grid-2">
						<!-- Code Snippets Card -->
						<div class="gawao-cs-mig-box">
							<div class="gawao-cs-mig-info">
								<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_cs_title', $lang ) ); ?></strong>
								<?php if ( $mig_sources['code_snippets']['detected'] ) : ?>
									<span class="gawao-cs-pill is-green">
										<?php echo esc_html( sprintf( Gawao_Snippets_I18n::t( 'mig_detected_fmt', $lang ), (int) $mig_sources['code_snippets']['count'] ) ); ?>
									</span>
								<?php else : ?>
									<span class="gawao-cs-pill is-muted"><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_not_detected', $lang ) ); ?></span>
								<?php endif; ?>
							</div>
							<button type="button"
								class="button gawao-cs-btn-primary gawao-cs-migrate-btn"
								data-source="code_snippets"
								<?php disabled( ! $mig_sources['code_snippets']['detected'] ); ?>>
								<span class="dashicons dashicons-download"></span>
								<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_migrate_now', $lang ) ); ?></span>
							</button>
						</div>

						<!-- WPCode / Insert Headers and Footers Card -->
						<div class="gawao-cs-mig-box">
							<div class="gawao-cs-mig-info">
								<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_wpcode_title', $lang ) ); ?></strong>
								<?php if ( $mig_sources['wpcode']['detected'] ) : ?>
									<span class="gawao-cs-pill is-green">
										<?php echo esc_html( sprintf( Gawao_Snippets_I18n::t( 'mig_detected_fmt', $lang ), (int) $mig_sources['wpcode']['count'] ) ); ?>
									</span>
								<?php else : ?>
									<span class="gawao-cs-pill is-muted"><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_not_detected', $lang ) ); ?></span>
								<?php endif; ?>
							</div>
							<button type="button"
								class="button gawao-cs-btn-primary gawao-cs-migrate-btn"
								data-source="wpcode"
								<?php disabled( ! $mig_sources['wpcode']['detected'] ); ?>>
								<span class="dashicons dashicons-download"></span>
								<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_migrate_now', $lang ) ); ?></span>
							</button>
						</div>
					</div>

					<div class="gawao-cs-mig-result is-hidden" id="gawao-cs-mig-result"></div>
					<p class="gawao-cs-hint gawao-cs-mt-12"><?php echo esc_html( Gawao_Snippets_I18n::t( 'mig_active_plugin_note', $lang ) ); ?></p>
				</div>

				<!-- JSON Backup Export & Import -->
				<div class="gawao-cs-card">
					<h2 class="gawao-cs-card-title">
						<span class="dashicons dashicons-database-export"></span>
						<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'json_card_title', $lang ) ); ?></span>
					</h2>

					<div class="gawao-cs-form-grid-2">
						<!-- Export JSON -->
						<div class="gawao-cs-io-box">
							<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'json_export_title', $lang ) ); ?></strong>
							<p><?php echo esc_html( Gawao_Snippets_I18n::t( 'json_export_desc', $lang ) ); ?></p>
							<form method="post" action="">
								<?php wp_nonce_field( 'gawao_snippets_export_json', 'gawao_snippets_export_nonce' ); ?>
								<input type="hidden" name="gawao_snippets_action" value="export_json" />
								<button type="submit" class="button gawao-cs-btn-primary">
									<span class="dashicons dashicons-download"></span>
									<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_export_json', $lang ) ); ?></span>
								</button>
							</form>
						</div>

						<!-- Import JSON -->
						<div class="gawao-cs-io-box">
							<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'json_import_title', $lang ) ); ?></strong>
							<p><?php echo esc_html( Gawao_Snippets_I18n::t( 'json_import_desc', $lang ) ); ?></p>
							<form method="post" action="" enctype="multipart/form-data" class="gawao-cs-import-form">
								<?php wp_nonce_field( 'gawao_snippets_import_json', 'gawao_snippets_import_nonce' ); ?>
								<input type="hidden" name="gawao_snippets_action" value="import_json" />
								<input type="file" name="gawao_import_file" accept=".json,application/json" required />
								<button type="submit" class="button gawao-cs-btn">
									<span class="dashicons dashicons-upload"></span>
									<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_import_json', $lang ) ); ?></span>
								</button>
							</form>
						</div>
					</div>
				</div>

				<!-- Clean Uninstall Preference -->
				<div class="gawao-cs-card">
					<h2 class="gawao-cs-card-title">
						<span class="dashicons dashicons-admin-generic"></span>
						<span><?php echo esc_html( Gawao_Snippets_I18n::t( 'uninstall_card_title', $lang ) ); ?></span>
					</h2>
					<form method="post" action="" class="gawao-cs-uninstall-form">
						<?php wp_nonce_field( 'gawao_snippets_uninstall_pref', 'gawao_snippets_uninstall_nonce' ); ?>
						<input type="hidden" name="gawao_snippets_action" value="save_uninstall_pref" />
						<label class="gawao-cs-switch-row">
							<input type="checkbox" name="clean_uninstall" value="1" <?php checked( $clean_uninstall ); ?> />
							<span class="gawao-cs-switch-ui"></span>
							<span class="gawao-cs-switch-text">
								<strong><?php echo esc_html( Gawao_Snippets_I18n::t( 'uninstall_toggle_title', $lang ) ); ?></strong>
								<small><?php echo esc_html( Gawao_Snippets_I18n::t( 'uninstall_toggle_desc', $lang ) ); ?></small>
							</span>
						</label>
						<div class="gawao-cs-mt-12">
							<button type="submit" class="button gawao-cs-btn">
								<?php echo esc_html( Gawao_Snippets_I18n::t( 'btn_save_uninstall', $lang ) ); ?>
							</button>
						</div>
					</form>
				</div>
			</div>

			<!-- Gawao Suite Standard Credit Footer -->
			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Code Snippets &amp; Safe Header/Footer v<?php echo esc_html( GAWAO_SNIPPETS_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>

		</div>
		<?php
	}
}
