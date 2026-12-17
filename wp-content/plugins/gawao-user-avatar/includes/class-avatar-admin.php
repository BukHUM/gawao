<?php
/**
 * Gawao User Avatar — Gawao Suite Admin Settings UI, Profile Integration & 1-Click Migration
 *
 * @package Gawao_User_Avatar
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Avatar_Admin {

	/**
	 * Whether settings were just saved in this request.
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

		// User Profile & Edit User screen hooks.
		add_action( 'show_user_profile', array( __CLASS__, 'render_profile_section' ), 5 );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_profile_section' ), 5 );
		add_action( 'personal_options_update', array( __CLASS__, 'save_profile_fallback' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_profile_fallback' ) );
		add_filter( 'user_profile_picture_description', array( __CLASS__, 'filter_profile_picture_description' ), 20, 2 );

		// AJAX 1-Click Migration from One User Avatar / WP User Avatar / Simple Local Avatars.
		add_action( 'wp_ajax_gawao_avatar_migrate', array( __CLASS__, 'ajax_migrate_legacy' ) );
	}

	/**
	 * Handle settings form submission.
	 */
	public static function handle_settings_post() {
		if ( empty( $_POST['gawao_avatar_settings_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'gawao_avatar_save_settings', 'gawao_avatar_settings_nonce' );

		$disable_gravatar = ! empty( $_POST['disable_gravatar'] ) ? '1' : '0';

		$default_mode = isset( $_POST['default_mode'] ) ? sanitize_key( wp_unslash( $_POST['default_mode'] ) ) : 'initials';
		if ( ! in_array( $default_mode, array( 'initials', 'custom', 'wp_default' ), true ) ) {
			$default_mode = 'initials';
		}

		$custom_default_url = isset( $_POST['custom_default_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['custom_default_url'] ) ) ) : '';

		$raw_roles     = isset( $_POST['allowed_roles'] ) && is_array( $_POST['allowed_roles'] ) ? wp_unslash( $_POST['allowed_roles'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$valid_roles   = array_keys( wp_roles()->roles );
		$allowed_roles = array();
		foreach ( $raw_roles as $r ) {
			$rk = sanitize_key( (string) $r );
			if ( in_array( $rk, $valid_roles, true ) ) {
				$allowed_roles[] = $rk;
			}
		}
		if ( ! in_array( 'administrator', $allowed_roles, true ) ) {
			array_unshift( $allowed_roles, 'administrator' );
		}

		$max_size_kb = isset( $_POST['max_size_kb'] ) ? absint( $_POST['max_size_kb'] ) : 2048;
		$max_size_kb = max( 128, min( 20480, $max_size_kb ) );

		$enable_legacy = ! empty( $_POST['enable_legacy_shortcodes'] ) ? '1' : '0';

		$new_settings = array(
			'disable_gravatar'         => $disable_gravatar,
			'default_mode'             => $default_mode,
			'custom_default_url'       => $custom_default_url,
			'allowed_roles'            => array_values( array_unique( $allowed_roles ) ),
			'max_size_kb'              => $max_size_kb,
			'enable_legacy_shortcodes' => $enable_legacy,
		);

		update_option( Gawao_Avatar_Manager::OPTION_KEY, $new_settings );
		Gawao_Avatar_Manager::ensure_avatar_dir();
		self::$just_saved = true;
	}

	/**
	 * Enqueue styles and scripts on the Gawao User Avatar settings screen and WP Profile pages.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		// 1. User Profile / Edit User screens: enqueue interactive cropper.
		if ( 'profile.php' === $hook || 'user-edit.php' === $hook ) {
			$target_uid = 'profile.php' === $hook
				? get_current_user_id()
				: ( isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $target_uid > 0 && Gawao_Avatar_Manager::can_user_manage_avatar( $target_uid ) ) {
				Gawao_Avatar_Manager::enqueue_cropper_assets();
			}
			return;
		}

		// 2. Gawao User Avatar Settings page (under Gawao Suite or Settings fallback).
		if ( false === strpos( (string) $hook, 'gawao-user-avatar' ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'gawao-avatar-admin',
			GAWAO_AVATAR_URL . 'assets/avatar-admin.css',
			array(),
			GAWAO_AVATAR_VERSION
		);

		$lang = Gawao_Avatar_I18n::get_lang( false );

		wp_register_script( 'gawao-avatar-admin-js', '', array( 'jquery' ), GAWAO_AVATAR_VERSION, true );
		wp_enqueue_script( 'gawao-avatar-admin-js' );
		wp_localize_script(
			'gawao-avatar-admin-js',
			'GawaoAvatarAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gawao_avatar_admin_nonce' ),
				'i18n'    => array(
					'copy'         => Gawao_Avatar_I18n::t( 'btn_copy', $lang ),
					'copied'       => Gawao_Avatar_I18n::t( 'copied', $lang ),
					'migrating'    => Gawao_Avatar_I18n::t( 'migrating', $lang ),
					'migrate_done' => Gawao_Avatar_I18n::t( 'migrate_done', $lang ),
					'media_title'  => Gawao_Avatar_I18n::t( 'btn_upload_default', $lang ),
				),
			)
		);
		wp_add_inline_script( 'gawao-avatar-admin-js', self::get_admin_inline_js() );
	}

	/**
	 * Replace Gravatar link note on `profile.php` when Gravatar is disabled in Zero-CDN Privacy Mode.
	 *
	 * @param string  $description Default WP profile picture description.
	 * @param WP_User $profileuser User object.
	 * @return string
	 */
	public static function filter_profile_picture_description( $description, $profileuser ) {
		$settings = Gawao_Avatar_Manager::get_settings();
		if ( '1' === (string) $settings['disable_gravatar'] ) {
			return esc_html( Gawao_Avatar_I18n::t( 'uploader_help', Gawao_Avatar_I18n::get_lang( false ) ) );
		}
		return $description;
	}

	/**
	 * Render interactive Gawao Avatar uploader card on `wp-admin/profile.php` and `user-edit.php`.
	 *
	 * @param WP_User $user Profile user object.
	 */
	public static function render_profile_section( $user ) {
		if ( ! ( $user instanceof WP_User ) || ! Gawao_Avatar_Manager::can_user_manage_avatar( $user->ID ) ) {
			return;
		}
		$lang = Gawao_Avatar_I18n::get_lang( false );
		?>
		<h2 id="gawao-user-avatar-section"><?php echo esc_html( Gawao_Avatar_I18n::t( 'profile_section_title', $lang ) ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label><?php echo esc_html( Gawao_Avatar_I18n::t( 'profile_field_label', $lang ) ); ?></label></th>
				<td>
					<?php echo Gawao_Avatar_Manager::render_uploader_widget( $user->ID, 'admin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Fallback handler when profile form is submitted with hidden cropped dataURL or remove flag.
	 *
	 * @param int $user_id Target WP User ID.
	 */
	public static function save_profile_fallback( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 || empty( $_POST['gawao_avatar_profile_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gawao_avatar_profile_nonce'] ) ), 'gawao_avatar_profile_save' ) ) {
			return;
		}
		if ( ! Gawao_Avatar_Manager::can_user_manage_avatar( $user_id ) ) {
			return;
		}

		$cropped = isset( $_POST['gawao_avatar_cropped_data'] ) ? trim( wp_unslash( $_POST['gawao_avatar_cropped_data'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$remove  = isset( $_POST['gawao_avatar_remove_flag'] ) ? sanitize_text_field( wp_unslash( $_POST['gawao_avatar_remove_flag'] ) ) : '0';

		if ( '' !== $cropped ) {
			Gawao_Avatar_Manager::save_avatar_from_data_url( $user_id, $cropped );
		} elseif ( '1' === $remove ) {
			Gawao_Avatar_Manager::delete_user_avatar( $user_id );
		}
	}

	/**
	 * AJAX handler: 1-Click Migration of legacy One User Avatar / Simple Local Avatars to WebP.
	 */
	public static function ajax_migrate_legacy() {
		check_ajax_referer( 'gawao_avatar_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}

		$force  = ! empty( $_POST['force'] ) && '1' === (string) $_POST['force'];
		$result = Gawao_Avatar_Manager::migrate_legacy_avatars( $force, 50 );
		$scan   = Gawao_Avatar_Manager::scan_legacy_avatars();

		wp_send_json_success(
			array(
				'converted'        => $result['converted'],
				'skipped'          => $result['skipped'],
				'failed'           => $result['failed'],
				'remaining'        => $result['remaining'],
				'total_legacy'     => $scan['total_legacy'],
				'pending'          => $scan['pending'],
				'already_migrated' => $scan['already_migrated'],
				'total_webp'       => Gawao_Avatar_Manager::count_gawao_avatars(),
			)
		);
	}

	/**
	 * Render the 3-tab Gawao User Avatar Settings & Migration Dashboard.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lang       = Gawao_Avatar_I18n::get_lang( false );
		$settings   = Gawao_Avatar_Manager::get_settings();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $active_tab, array( 'settings', 'shortcodes', 'migration' ), true ) ) {
			$active_tab = 'settings';
		}

		$webp_count   = Gawao_Avatar_Manager::count_gawao_avatars();
		$has_webp_lib = Gawao_Avatar_Manager::supports_webp();
		$zero_cdn     = ( '1' === (string) $settings['disable_gravatar'] );
		$migration    = Gawao_Avatar_Manager::scan_legacy_avatars();

		// Sample names for Live Smart SVG Initials Preview.
		$preview_samples = array(
			array( 'name' => 'กาเหว่า', 'email' => 'editor@gawao.com', 'note' => 'กาเหว่า → ก' ),
			array( 'name' => 'ไพฑูรย์', 'email' => 'paitoon@gawao.com', 'note' => 'ไพฑูรย์ → พ' ),
			array( 'name' => 'ต้นกล้า', 'email' => 'tonkla@gawao.com', 'note' => 'ต้นกล้า → ต' ),
			array( 'name' => 'John Doe', 'email' => 'john.doe@example.com', 'note' => 'John Doe → JD' ),
			array( 'name' => '王小明', 'email' => 'wang@example.com', 'note' => '王小明 → 王' ),
		);

		$all_roles = wp_roles()->role_names;
		$std_order = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
		$ordered_roles = array();
		foreach ( $std_order as $rk ) {
			if ( isset( $all_roles[ $rk ] ) ) {
				$ordered_roles[ $rk ] = translate_user_role( $all_roles[ $rk ] );
			}
		}
		foreach ( $all_roles as $rk => $rlabel ) {
			if ( ! isset( $ordered_roles[ $rk ] ) ) {
				$ordered_roles[ $rk ] = translate_user_role( $rlabel );
			}
		}
		?>
		<div class="wrap gawao-ua-wrap">
			<!-- Header Card -->
			<div class="gawao-ua-header">
				<div class="gawao-ua-brand">
					<div class="gawao-ua-logo">
						<span class="dashicons dashicons-admin-users"></span>
					</div>
					<div>
						<h1>
							Gawao User Avatar
							<span class="gawao-ua-pill">v<?php echo esc_html( GAWAO_AVATAR_VERSION ); ?></span>
						</h1>
						<p class="gawao-ua-sub"><?php echo esc_html( Gawao_Avatar_I18n::t( 'plugin_subtitle', $lang ) ); ?></p>
					</div>
				</div>
				<div class="gawao-ua-actions">
					<a href="<?php echo esc_url( admin_url( 'profile.php#gawao-user-avatar-section' ) ); ?>" class="button gawao-ua-btn">
						<span class="dashicons dashicons-id-alt"></span>
						<?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_my_profile', $lang ) ); ?>
					</a>
					<?php if ( class_exists( 'Gawao_Suite_Core' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-suite' ) ); ?>" class="button gawao-ua-btn">
							<span class="dashicons dashicons-screenoptions"></span>
							<?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_suite_hub', $lang ) ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<!-- KPI Stats Strip -->
			<div class="gawao-ua-stats">
				<div class="gawao-ua-stat">
					<span class="gawao-ua-stat-label"><?php echo esc_html( Gawao_Avatar_I18n::t( 'stat_local_avatars', $lang ) ); ?></span>
					<strong class="gawao-ua-stat-val is-blue" id="gawao-ua-stat-webp"><?php echo (int) $webp_count; ?></strong>
				</div>
				<div class="gawao-ua-stat">
					<span class="gawao-ua-stat-label"><?php echo esc_html( Gawao_Avatar_I18n::t( 'stat_privacy_mode', $lang ) ); ?></span>
					<strong class="gawao-ua-stat-val <?php echo $zero_cdn ? 'is-green' : 'is-amber'; ?> is-text">
						<?php echo esc_html( Gawao_Avatar_I18n::t( $zero_cdn ? 'status_active_zero_cdn' : 'status_gravatar_allowed', $lang ) ); ?>
					</strong>
				</div>
				<div class="gawao-ua-stat">
					<span class="gawao-ua-stat-label"><?php echo esc_html( Gawao_Avatar_I18n::t( 'stat_webp_engine', $lang ) ); ?></span>
					<strong class="gawao-ua-stat-val <?php echo $has_webp_lib ? 'is-green' : 'is-amber'; ?> is-text">
						<?php echo $has_webp_lib ? 'WebP (512px + 128px)' : 'PNG Fallback'; ?>
					</strong>
				</div>
			</div>

			<?php if ( self::$just_saved ) : ?>
				<div class="gawao-ua-toast is-ok">
					<span class="dashicons dashicons-yes-alt"></span>
					<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'settings_saved', $lang ) ); ?></span>
				</div>
			<?php endif; ?>

			<!-- Navigation Tabs -->
			<div class="gawao-ua-tabs" role="tablist">
				<button type="button"
					class="gawao-ua-tab <?php echo 'settings' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="settings"
					role="tab"
					aria-selected="<?php echo 'settings' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-shield"></span>
					<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'tab_settings', $lang ) ); ?></span>
				</button>

				<button type="button"
					class="gawao-ua-tab <?php echo 'shortcodes' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="shortcodes"
					role="tab"
					aria-selected="<?php echo 'shortcodes' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-shortcode"></span>
					<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'tab_shortcodes', $lang ) ); ?></span>
				</button>

				<button type="button"
					class="gawao-ua-tab <?php echo 'migration' === $active_tab ? 'is-active' : ''; ?>"
					data-tab="migration"
					role="tab"
					aria-selected="<?php echo 'migration' === $active_tab ? 'true' : 'false'; ?>">
					<span class="dashicons dashicons-database-import"></span>
					<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'tab_migration', $lang ) ); ?></span>
					<?php if ( $migration['pending'] > 0 ) : ?>
						<span class="gawao-ua-tab-badge" id="gawao-ua-mig-badge"><?php echo (int) $migration['pending']; ?></span>
					<?php endif; ?>
				</button>
			</div>

			<!-- TAB 1: SETTINGS & PRIVACY -->
			<div class="gawao-ua-panel <?php echo 'settings' === $active_tab ? 'is-active' : ''; ?>" data-panel="settings">
				<form method="post" action="">
					<?php wp_nonce_field( 'gawao_avatar_save_settings', 'gawao_avatar_settings_nonce' ); ?>
					<input type="hidden" name="gawao_avatar_settings_submit" value="1" />

					<!-- Privacy & Fallback Card -->
					<div class="gawao-ua-card">
						<h2 class="gawao-ua-card-title">
							<span class="dashicons dashicons-lock"></span>
							<?php echo esc_html( Gawao_Avatar_I18n::t( 'card_privacy_title', $lang ) ); ?>
						</h2>

						<div class="gawao-ua-field">
							<label class="gawao-ua-switch-row">
								<input type="checkbox" name="disable_gravatar" value="1" <?php checked( '1', (string) $settings['disable_gravatar'] ); ?> />
								<span class="gawao-ua-switch-ui"></span>
								<span class="gawao-ua-switch-text">
									<strong><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_disable_gravatar', $lang ) ); ?></strong>
									<small><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_disable_gravatar_desc', $lang ) ); ?></small>
								</span>
							</label>
						</div>

						<hr class="gawao-ua-sep" />

						<div class="gawao-ua-field">
							<label class="gawao-ua-label"><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_default_mode', $lang ) ); ?></label>

							<div class="gawao-ua-radio-grid">
								<!-- Option 1: Smart SVG Initials -->
								<label class="gawao-ua-radio-card <?php echo 'initials' === $settings['default_mode'] ? 'is-selected' : ''; ?>">
									<div class="gawao-ua-radio-head">
										<input type="radio" name="default_mode" value="initials" <?php checked( 'initials', (string) $settings['default_mode'] ); ?> />
										<strong><?php echo esc_html( Gawao_Avatar_I18n::t( 'mode_initials_title', $lang ) ); ?></strong>
									</div>
									<p class="gawao-ua-radio-desc"><?php echo esc_html( Gawao_Avatar_I18n::t( 'mode_initials_desc', $lang ) ); ?></p>

									<div class="gawao-ua-preview-strip">
										<span class="gawao-ua-preview-caption"><?php echo esc_html( Gawao_Avatar_I18n::t( 'live_preview_label', $lang ) ); ?></span>
										<div class="gawao-ua-preview-avatars">
											<?php foreach ( $preview_samples as $sample ) : ?>
												<div class="gawao-ua-sample">
													<img src="<?php echo esc_url( Gawao_Avatar_Manager::generate_initials_svg_data_uri( $sample['name'], $sample['email'] ) ); ?>"
														alt="<?php echo esc_attr( $sample['name'] ); ?>"
														width="44"
														height="44" />
													<span><?php echo esc_html( $sample['note'] ); ?></span>
												</div>
											<?php endforeach; ?>
											<div class="gawao-ua-sample">
												<img src="<?php echo esc_url( Gawao_Avatar_Manager::generate_silhouette_svg_data_uri() ); ?>"
													alt="Guest"
													width="44"
													height="44" />
												<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'guest_label', $lang ) ); ?></span>
											</div>
										</div>
									</div>
								</label>

								<!-- Option 2: Custom Brand Image -->
								<label class="gawao-ua-radio-card <?php echo 'custom' === $settings['default_mode'] ? 'is-selected' : ''; ?>">
									<div class="gawao-ua-radio-head">
										<input type="radio" name="default_mode" value="custom" <?php checked( 'custom', (string) $settings['default_mode'] ); ?> />
										<strong><?php echo esc_html( Gawao_Avatar_I18n::t( 'mode_custom_title', $lang ) ); ?></strong>
									</div>

									<div class="gawao-ua-custom-url-row">
										<?php if ( ! empty( $settings['custom_default_url'] ) ) : ?>
											<img src="<?php echo esc_url( (string) $settings['custom_default_url'] ); ?>" alt="" class="gawao-ua-custom-thumb" id="gawao-ua-custom-thumb" width="44" height="44" />
										<?php else : ?>
											<img src="" alt="" class="gawao-ua-custom-thumb" id="gawao-ua-custom-thumb" width="44" height="44" style="display:none;" />
										<?php endif; ?>
										<input type="url"
											name="custom_default_url"
											id="gawao-ua-custom-url"
											class="regular-text gawao-ua-input"
											placeholder="https://example.com/wp-content/uploads/default-avatar.webp"
											value="<?php echo esc_attr( (string) $settings['custom_default_url'] ); ?>" />
										<button type="button" class="button gawao-ua-btn" id="gawao-ua-pick-media">
											<span class="dashicons dashicons-format-image"></span>
											<?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_upload_default', $lang ) ); ?>
										</button>
									</div>
								</label>

								<!-- Option 3: Subtle User Silhouette / WP Default -->
								<label class="gawao-ua-radio-card <?php echo 'wp_default' === $settings['default_mode'] ? 'is-selected' : ''; ?>">
									<div class="gawao-ua-radio-head">
										<input type="radio" name="default_mode" value="wp_default" <?php checked( 'wp_default', (string) $settings['default_mode'] ); ?> />
										<strong><?php echo esc_html( Gawao_Avatar_I18n::t( 'mode_wp_default_title', $lang ) ); ?></strong>
									</div>
								</label>
							</div>
						</div>
					</div>

					<!-- Upload Permissions & Limits Card -->
					<div class="gawao-ua-card">
						<h2 class="gawao-ua-card-title">
							<span class="dashicons dashicons-admin-settings"></span>
							<?php echo esc_html( Gawao_Avatar_I18n::t( 'card_permissions_title', $lang ) ); ?>
						</h2>

						<div class="gawao-ua-field">
							<label class="gawao-ua-label"><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_allowed_roles', $lang ) ); ?></label>
							<div class="gawao-ua-roles-grid">
								<?php foreach ( $ordered_roles as $role_key => $role_label ) :
									$is_admin_role = ( 'administrator' === $role_key );
									$is_checked    = $is_admin_role || in_array( $role_key, (array) $settings['allowed_roles'], true );
									?>
									<label class="gawao-ua-role-chip <?php echo $is_checked ? 'is-checked' : ''; ?>">
										<input type="checkbox"
											name="allowed_roles[]"
											value="<?php echo esc_attr( $role_key ); ?>"
											<?php checked( $is_checked ); ?>
											<?php disabled( $is_admin_role ); ?> />
										<span><?php echo esc_html( $role_label ); ?></span>
										<code><?php echo esc_html( $role_key ); ?></code>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<hr class="gawao-ua-sep" />

						<div class="gawao-ua-field gawao-ua-inline-field">
							<div>
								<label class="gawao-ua-label" for="gawao-ua-max-kb"><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_max_size', $lang ) ); ?></label>
								<p class="gawao-ua-hint"><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_max_size_desc', $lang ) ); ?></p>
							</div>
							<div class="gawao-ua-kb-box">
								<input type="number"
									id="gawao-ua-max-kb"
									name="max_size_kb"
									min="128"
									max="20480"
									step="128"
									class="gawao-ua-input gawao-ua-num"
									value="<?php echo esc_attr( (string) $settings['max_size_kb'] ); ?>" />
								<span>KB</span>
							</div>
						</div>

						<hr class="gawao-ua-sep" />

						<div class="gawao-ua-field">
							<label class="gawao-ua-switch-row">
								<input type="checkbox" name="enable_legacy_shortcodes" value="1" <?php checked( '1', (string) $settings['enable_legacy_shortcodes'] ); ?> />
								<span class="gawao-ua-switch-ui"></span>
								<span class="gawao-ua-switch-text">
									<strong><?php echo esc_html( Gawao_Avatar_I18n::t( 'field_legacy_shortcodes', $lang ) ); ?></strong>
								</span>
							</label>
						</div>

						<div class="gawao-ua-card-foot">
							<button type="submit" class="button button-primary gawao-ua-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_save_settings', $lang ) ); ?></span>
							</button>
						</div>
					</div>
				</form>
			</div>

			<!-- TAB 2: SHORTCODES & USAGE GUIDE -->
			<div class="gawao-ua-panel <?php echo 'shortcodes' === $active_tab ? 'is-active' : ''; ?>" data-panel="shortcodes">
				<div class="gawao-ua-card">
					<h2 class="gawao-ua-card-title">
						<span class="dashicons dashicons-shortcode"></span>
						<?php echo esc_html( Gawao_Avatar_I18n::t( 'sc_intro_title', $lang ) ); ?>
					</h2>
					<p class="gawao-ua-lead"><?php echo esc_html( Gawao_Avatar_I18n::t( 'sc_intro_desc', $lang ) ); ?></p>

					<div class="gawao-ua-sc-list">
						<?php
						$shortcodes = array(
							array(
								'title' => 'Frontend Interactive Avatar Cropper & Uploader',
								'code'  => '[gawao_avatar_upload]',
								'desc'  => 'Renders the pure Vanilla JS drag & zoom square cropper and instant WebP avatar uploader on any frontend Member / Account page.',
							),
							array(
								'title' => 'Display Current Logged-in User Avatar',
								'code'  => '[gawao_avatar user="current" size="128" shape="circle"]',
								'desc'  => 'Displays the logged-in user’s WebP avatar (or Smart SVG Initials fallback). Shapes: circle | rounded | square.',
							),
							array(
								'title' => 'Display Specific Author Avatar with Archive Link',
								'code'  => '[gawao_avatar user="1" size="160" shape="rounded" link="author"]',
								'desc'  => 'Accepts user ID, username, slug, email, or "current". Links to "author", "file", or any custom URL.',
							),
							array(
								'title' => 'Display Post Author Avatar with Caption',
								'code'  => '[gawao_avatar size="128" align="left"]Editorial Team[/gawao_avatar]',
								'desc'  => 'When `user` is omitted inside a post or author archive, automatically resolves the current post/archive author.',
							),
							array(
								'title' => 'Legacy One User Avatar / WP User Avatar Drop-in Compatibility',
								'code'  => '[avatar_upload]   /   [avatar user="current" size="96"]',
								'desc'  => 'Existing pages built with One User Avatar keep working automatically when Legacy Shortcodes are enabled in Settings.',
							),
						);
						foreach ( $shortcodes as $sc ) :
							$copy_val = '[avatar_upload]   /   [avatar user="current" size="96"]' === $sc['code'] ? '[avatar_upload]' : $sc['code'];
							?>
							<div class="gawao-ua-sc-item">
								<div class="gawao-ua-sc-head">
									<strong><?php echo esc_html( $sc['title'] ); ?></strong>
									<button type="button" class="button gawao-ua-btn gawao-ua-copy-btn" data-copy="<?php echo esc_attr( $copy_val ); ?>">
										<span class="dashicons dashicons-clipboard"></span>
										<span class="gawao-ua-copy-label"><?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_copy', $lang ) ); ?></span>
									</button>
								</div>
								<pre class="gawao-ua-code"><code><?php echo esc_html( $sc['code'] ); ?></code></pre>
								<p class="gawao-ua-sc-desc"><?php echo esc_html( $sc['desc'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- TAB 3: 1-CLICK MIGRATION -->
			<div class="gawao-ua-panel <?php echo 'migration' === $active_tab ? 'is-active' : ''; ?>" data-panel="migration">
				<div class="gawao-ua-card">
					<h2 class="gawao-ua-card-title">
						<span class="dashicons dashicons-database-import"></span>
						<?php echo esc_html( Gawao_Avatar_I18n::t( 'mig_card_title', $lang ) ); ?>
					</h2>
					<p class="gawao-ua-lead"><?php echo esc_html( Gawao_Avatar_I18n::t( 'mig_card_desc', $lang ) ); ?></p>

					<div class="gawao-ua-mig-stats">
						<div class="gawao-ua-mig-box">
							<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'mig_found_legacy', $lang ) ); ?></span>
							<strong id="gawao-mig-total"><?php echo (int) $migration['total_legacy']; ?></strong>
						</div>
						<div class="gawao-ua-mig-box is-amber">
							<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'mig_pending_count', $lang ) ); ?></span>
							<strong id="gawao-mig-pending"><?php echo (int) $migration['pending']; ?></strong>
						</div>
						<div class="gawao-ua-mig-box is-green">
							<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'mig_already_done', $lang ) ); ?></span>
							<strong id="gawao-mig-done"><?php echo (int) $migration['already_migrated']; ?></strong>
						</div>
					</div>

					<div id="gawao-mig-result" class="gawao-ua-toast" style="display:none;"></div>

					<?php if ( $migration['total_legacy'] > 0 ) : ?>
						<div class="gawao-ua-mig-actions">
							<?php if ( $migration['pending'] > 0 ) : ?>
								<button type="button" class="button button-primary gawao-ua-btn-primary" id="gawao-btn-migrate" data-force="0">
									<span class="dashicons dashicons-update"></span>
									<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_migrate_now', $lang ) ); ?></span>
								</button>
							<?php else : ?>
								<button type="button" class="button gawao-ua-btn" id="gawao-btn-migrate" data-force="1">
									<span class="dashicons dashicons-image-rotate"></span>
									<span><?php echo esc_html( Gawao_Avatar_I18n::t( 'btn_remigrate_all', $lang ) ); ?></span>
								</button>
							<?php endif; ?>
						</div>

						<div class="gawao-ua-table-wrap">
							<table class="gawao-ua-table">
								<thead>
									<tr>
										<th>ID</th>
										<th>User</th>
										<th>Legacy Source</th>
										<th>Status</th>
									</tr>
								</thead>
								<tbody>
									<?php
									$shown = 0;
									foreach ( $migration['items'] as $uid => $item ) :
										if ( ++$shown > 30 ) {
											break;
										}
										?>
										<tr>
											<td><code>#<?php echo (int) $uid; ?></code></td>
											<td>
												<div class="gawao-ua-user-cell">
													<img src="<?php echo esc_url( get_avatar_url( $uid, array( 'size' => 64 ) ) ); ?>" alt="" width="32" height="32" />
													<strong><?php echo esc_html( $item['display_name'] ); ?></strong>
												</div>
											</td>
											<td><?php echo esc_html( implode( ', ', $item['sources'] ) ); ?></td>
											<td>
												<?php if ( $item['is_migrated'] ) : ?>
													<span class="gawao-ua-pill is-green">WebP Ready</span>
												<?php else : ?>
													<span class="gawao-ua-pill is-amber" data-mig-row-pill>Pending</span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php else : ?>
						<div class="gawao-ua-empty-ok">
							<span class="dashicons dashicons-yes-alt"></span>
							<p><?php echo esc_html( Gawao_Avatar_I18n::t( 'mig_none_needed', $lang ) ); ?></p>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao User Avatar v<?php echo esc_html( GAWAO_AVATAR_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Inline admin JS for tabs, media picker, shortcode copy, and 1-Click AJAX Migration.
	 *
	 * @return string
	 */
	private static function get_admin_inline_js() {
		return '
		jQuery(function($){
			// 1. Tab switching with URL history sync
			$(".gawao-ua-tab").on("click", function(){
				var tab = $(this).data("tab");
				$(".gawao-ua-tab").removeClass("is-active").attr("aria-selected", "false");
				$(this).addClass("is-active").attr("aria-selected", "true");
				$(".gawao-ua-panel").removeClass("is-active");
				$(".gawao-ua-panel[data-panel=\"" + tab + "\"]").addClass("is-active");
				if (window.history && window.history.replaceState) {
					var url = new URL(window.location.href);
					url.searchParams.set("tab", tab);
					window.history.replaceState({}, "", url.toString());
				}
			});

			// 2. Highlight active radio card & role chips
			$("input[name=\"default_mode\"]").on("change", function(){
				$(".gawao-ua-radio-card").removeClass("is-selected");
				$(this).closest(".gawao-ua-radio-card").addClass("is-selected");
			});
			$(".gawao-ua-role-chip input[type=\"checkbox\"]").on("change", function(){
				$(this).closest(".gawao-ua-role-chip").toggleClass("is-checked", this.checked);
			});

			// 3. WP Media Library picker for Custom Default Brand Avatar
			var mediaFrame = null;
			$("#gawao-ua-pick-media").on("click", function(e){
				e.preventDefault();
				$("input[name=\"default_mode\"][value=\"custom\"]").prop("checked", true).trigger("change");
				if (mediaFrame) {
					mediaFrame.open();
					return;
				}
				mediaFrame = wp.media({
					title: GawaoAvatarAdmin.i18n.media_title,
					button: { text: GawaoAvatarAdmin.i18n.media_title },
					library: { type: "image" },
					multiple: false
				});
				mediaFrame.on("select", function(){
					var att = mediaFrame.state().get("selection").first().toJSON();
					var url = (att.sizes && att.sizes.medium && att.sizes.medium.url) ? att.sizes.medium.url : att.url;
					$("#gawao-ua-custom-url").val(url);
					$("#gawao-ua-custom-thumb").attr("src", url).show();
				});
				mediaFrame.open();
			});

			// 4. Copy shortcode button
			$(".gawao-ua-copy-btn").on("click", function(){
				var $btn = $(this), text = $btn.data("copy"), $lbl = $btn.find(".gawao-ua-copy-label");
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text);
				} else {
					var $tmp = $("<textarea>").val(text).appendTo("body").select();
					document.execCommand("copy");
					$tmp.remove();
				}
				$lbl.text(GawaoAvatarAdmin.i18n.copied);
				setTimeout(function(){ $lbl.text(GawaoAvatarAdmin.i18n.copy); }, 1800);
			});

			// 5. 1-Click AJAX Migration batch runner
			var totalConverted = 0;
			function runMigrationBatch(forceFlag, $btn) {
				$.post(GawaoAvatarAdmin.ajaxUrl, {
					action: "gawao_avatar_migrate",
					nonce: GawaoAvatarAdmin.nonce,
					force: forceFlag
				}).done(function(res){
					if (!res || !res.success) {
						var msg = (res && res.data && res.data.message) ? res.data.message : "Migration error";
						$("#gawao-mig-result").removeClass("is-ok").addClass("is-err").text(msg).show();
						$btn.prop("disabled", false).find(".dashicons").removeClass("gawao-spin");
						return;
					}
					var d = res.data;
					totalConverted += (d.converted || 0);
					$("#gawao-mig-total").text(d.total_legacy);
					$("#gawao-mig-pending").text(d.pending);
					$("#gawao-mig-done").text(d.already_migrated);
					$("#gawao-ua-stat-webp").text(d.total_webp);

					if (d.remaining > 0 && forceFlag === "0") {
						runMigrationBatch("0", $btn);
						return;
					}

					$("[data-mig-row-pill]").removeClass("is-amber").addClass("is-green").text("WebP Ready");
					$("#gawao-ua-mig-badge").remove();
					$("#gawao-mig-result")
						.removeClass("is-err")
						.addClass("is-ok")
						.text(GawaoAvatarAdmin.i18n.migrate_done + " (" + totalConverted + " WebP)")
						.show();
					$btn.prop("disabled", false).find(".dashicons").removeClass("gawao-spin");
				}).fail(function(xhr){
					$("#gawao-mig-result").removeClass("is-ok").addClass("is-err").text("HTTP " + xhr.status).show();
					$btn.prop("disabled", false).find(".dashicons").removeClass("gawao-spin");
				});
			}

			$("#gawao-btn-migrate").on("click", function(){
				var $btn = $(this), force = String($btn.data("force") || "0");
				totalConverted = 0;
				$btn.prop("disabled", true).find(".dashicons").addClass("gawao-spin");
				$("#gawao-mig-result").removeClass("is-err").addClass("is-ok").text(GawaoAvatarAdmin.i18n.migrating).show();
				runMigrationBatch(force, $btn);
			});
		});
		';
	}
}
