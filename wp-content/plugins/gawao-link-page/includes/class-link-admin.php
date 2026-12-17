<?php
/**
 * Gawao Link Page — Unified Gawao Suite Admin UI
 *
 * Tabs:
 * 1. Analytics & Links Overview (KPIs, Quick Actions, Top & Broken Links Table, Manual Health Check)
 * 2. Link-in-Bio Settings (`[gawao_bio]` profile, theme, accent, socials, redirect & legacy options)
 * 3. Shortcode Builder (interactive generator for `[gawao_links]` + 1-click copy)
 * 4. 1-Click Migration from WP Links Page (`wplp_link` -> `gawao_link`, works even if legacy plugin is deactivated)
 *
 * @package Gawao_Link_Page
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Link_Admin {

	/**
	 * Initialize admin hooks.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'register_cpt_hub_shortcut' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_gawao_link_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_gawao_link_migrate_wplp', array( __CLASS__, 'ajax_migrate_wplp' ) );
	}

	/**
	 * Add a shortcut under the `Gawao Links` CPT menu pointing to `admin.php?page=gawao-link-page`.
	 */
	public static function register_cpt_hub_shortcut() {
		add_submenu_page(
			'edit.php?post_type=' . Gawao_Link_CPT::POST_TYPE,
			Gawao_Link_I18n::t( 'plugin_title' ),
			Gawao_Link_I18n::get_lang() === 'th' ? 'แดชบอร์ด & ตั้งค่า Bio' : 'Analytics & Bio Settings',
			'manage_options',
			'gawao-link-page-shortcut',
			array( __CLASS__, 'redirect_cpt_shortcut' )
		);
	}

	/**
	 * Render or redirect shortcut submenu to the main Gawao Suite Link Page screen.
	 */
	public static function redirect_cpt_shortcut() {
		self::render_admin_page();
	}

	/**
	 * Enqueue admin CSS, Vanilla JS, and WP Media Picker only on Gawao Link Page & `gawao_link` screens.
	 *
	 * @param string $hook Current admin hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_cpt    = ( $screen && Gawao_Link_CPT::POST_TYPE === $screen->post_type );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page_slug = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$is_hub    = in_array( $page_slug, array( 'gawao-link-page', 'gawao-link-page-shortcut' ), true )
			|| false !== strpos( (string) $hook, 'gawao-link-page' );

		if ( ! $is_cpt && ! $is_hub ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'gawao-links-admin',
			GAWAO_LINK_PAGE_URL . 'assets/links-admin.css',
			array(),
			GAWAO_LINK_PAGE_VERSION
		);

		wp_enqueue_script(
			'gawao-links-admin',
			GAWAO_LINK_PAGE_URL . 'assets/links-admin.js',
			array(),
			GAWAO_LINK_PAGE_VERSION,
			true
		);

		wp_localize_script(
			'gawao-links-admin',
			'GawaoLinksAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gawao_link_admin_nonce' ),
				'i18n'    => array(
					'working'      => Gawao_Link_I18n::t( 'working' ),
					'copied'       => Gawao_Link_I18n::t( 'copied' ),
					'copy'         => Gawao_Link_I18n::t( 'copy' ),
					'saved'        => Gawao_Link_I18n::t( 'saved_ok' ),
					'fetchSuccess' => Gawao_Link_I18n::get_lang() === 'th'
						? 'ดึงข้อมูลเว็บและสร้างภาพ WebP เรียบร้อยแล้ว!'
						: 'Fetched metadata & saved local WebP preview!',
					'enterUrl'     => Gawao_Link_I18n::get_lang() === 'th'
						? 'กรุณากรอก URL ปลายทางก่อนกดดึงข้อมูล'
						: 'Please enter a Destination URL first.',
				),
			)
		);
	}

	/**
	 * Detect legacy `wplp_link` posts in `$wpdb->posts` (works even when WP Links Page is deactivated).
	 *
	 * @return array{total:int,migrated:int,pending:int}
	 */
	public static function get_wplp_migration_stats() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wplp_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish', 'draft', 'private')",
				'wplp_link'
			)
		);

		$total    = is_array( $wplp_ids ) ? count( $wplp_ids ) : 0;
		$migrated = 0;

		if ( $total > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$migrated_old_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT pm.meta_value
					FROM {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status != 'trash'",
					'_gawao_migrated_from_wplp_id',
					Gawao_Link_CPT::POST_TYPE
				)
			);
			if ( is_array( $migrated_old_ids ) ) {
				$intersect = array_intersect( array_map( 'intval', $wplp_ids ), array_map( 'intval', $migrated_old_ids ) );
				$migrated  = count( $intersect );
			}
		}

		return array(
			'total'    => $total,
			'migrated' => $migrated,
			'pending'  => max( 0, $total - $migrated ),
		);
	}

	/**
	 * Render the unified Gawao Suite Link Page admin dashboard.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'gawao-links' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		if ( ! in_array( $active_tab, array( 'overview', 'bio', 'shortcodes', 'migration' ), true ) ) {
			$active_tab = 'overview';
		}

		$overview  = Gawao_Link_Tracker::get_dashboard_overview( 30 );
		$settings  = Gawao_Link_Frontend::get_settings();
		$mig_stats = self::get_wplp_migration_stats();
		$cats      = get_terms(
			array(
				'taxonomy'   => Gawao_Link_CPT::TAXONOMY,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $cats ) || ! is_array( $cats ) ) {
			$cats = array();
		}

		$is_th = ( 'th' === Gawao_Link_I18n::get_lang() );
		?>
		<div class="wrap gawao-links-admin-wrap">
			<header class="glp-admin-header">
				<div class="glp-admin-brand">
					<h1>
						<span class="dashicons dashicons-admin-links glp-brand-icon"></span>
						<span><?php echo esc_html( Gawao_Link_I18n::t( 'plugin_title' ) ); ?></span>
						<span class="gawao-version-pill">v<?php echo esc_html( GAWAO_LINK_PAGE_VERSION ); ?></span>
					</h1>
					<p class="glp-admin-sub"><?php echo esc_html( Gawao_Link_I18n::t( 'plugin_subtitle' ) ); ?></p>
				</div>

				<nav class="glp-admin-tabs" role="tablist">
					<button type="button" class="glp-tab-pill<?php echo 'overview' === $active_tab ? ' is-active' : ''; ?>" data-glp-tab="overview">
						<span class="dashicons dashicons-chart-bar"></span>
						<span><?php echo esc_html( Gawao_Link_I18n::t( 'tab_overview' ) ); ?></span>
					</button>
					<button type="button" class="glp-tab-pill<?php echo 'bio' === $active_tab ? ' is-active' : ''; ?>" data-glp-tab="bio">
						<span class="dashicons dashicons-id-alt"></span>
						<span><?php echo esc_html( Gawao_Link_I18n::t( 'tab_bio' ) ); ?></span>
					</button>
					<button type="button" class="glp-tab-pill<?php echo 'shortcodes' === $active_tab ? ' is-active' : ''; ?>" data-glp-tab="shortcodes">
						<span class="dashicons dashicons-shortcode"></span>
						<span><?php echo esc_html( Gawao_Link_I18n::t( 'tab_shortcodes' ) ); ?></span>
					</button>
					<button type="button" class="glp-tab-pill<?php echo 'migration' === $active_tab ? ' is-active' : ''; ?>" data-glp-tab="migration">
						<span class="dashicons dashicons-database-import"></span>
						<span><?php echo esc_html( Gawao_Link_I18n::t( 'tab_migration' ) ); ?></span>
						<?php if ( $mig_stats['pending'] > 0 ) : ?>
							<span class="glp-tab-count"><?php echo esc_html( (string) $mig_stats['pending'] ); ?></span>
						<?php endif; ?>
					</button>
				</nav>
			</header>

			<div id="glp-global-notice" class="glp-toast" hidden></div>

			<!-- TAB 1: ANALYTICS & LINKS OVERVIEW -->
			<section class="glp-tab-panel<?php echo 'overview' === $active_tab ? ' is-active' : ''; ?>" data-glp-panel="overview">
				<div class="glp-kpi-grid">
					<div class="glp-kpi-card">
						<div class="glp-kpi-icon is-blue"><span class="dashicons dashicons-admin-links"></span></div>
						<div>
							<div class="glp-kpi-label"><?php echo esc_html( Gawao_Link_I18n::t( 'kpi_total_links' ) ); ?></div>
							<div class="glp-kpi-value"><?php echo esc_html( number_format_i18n( $overview['total_links'] ) ); ?></div>
							<div class="glp-kpi-sub"><?php echo esc_html( count( $cats ) . ' ' . Gawao_Link_I18n::t( 'btn_categories' ) ); ?></div>
						</div>
					</div>

					<div class="glp-kpi-card">
						<div class="glp-kpi-icon is-green"><span class="dashicons dashicons-chart-line"></span></div>
						<div>
							<div class="glp-kpi-label"><?php echo esc_html( Gawao_Link_I18n::t( 'kpi_clicks_7d' ) ); ?></div>
							<div class="glp-kpi-value"><?php echo esc_html( number_format_i18n( $overview['clicks_7d'] ) ); ?></div>
							<div class="glp-kpi-sub"><?php echo esc_html( $is_th ? 'ไม่ใช้คุกกี้ (Cookie-Free)' : '100% Cookie-Free' ); ?></div>
						</div>
					</div>

					<div class="glp-kpi-card">
						<div class="glp-kpi-icon is-indigo"><span class="dashicons dashicons-performance"></span></div>
						<div>
							<div class="glp-kpi-label"><?php echo esc_html( Gawao_Link_I18n::t( 'kpi_clicks_30d' ) ); ?></div>
							<div class="glp-kpi-value"><?php echo esc_html( number_format_i18n( $overview['clicks_30d'] ) ); ?></div>
							<div class="glp-kpi-sub">
								<?php echo esc_html( ( $is_th ? 'สะสมทั้งหมด: ' : 'All-time: ' ) . number_format_i18n( $overview['clicks_total'] ) ); ?>
							</div>
						</div>
					</div>

					<div class="glp-kpi-card">
						<div class="glp-kpi-icon <?php echo $overview['broken_links'] > 0 ? 'is-red' : 'is-green'; ?>">
							<span class="dashicons <?php echo $overview['broken_links'] > 0 ? 'dashicons-warning' : 'dashicons-yes-alt'; ?>"></span>
						</div>
						<div>
							<div class="glp-kpi-label"><?php echo esc_html( Gawao_Link_I18n::t( 'kpi_broken_links' ) ); ?></div>
							<div class="glp-kpi-value" id="glp-kpi-broken"><?php echo esc_html( number_format_i18n( $overview['broken_links'] ) ); ?></div>
							<div class="glp-kpi-sub" id="glp-last-health">
								<?php
								if ( $overview['last_health_check'] > 0 ) {
									echo esc_html( ( $is_th ? 'ตรวจล่าสุด ' : 'Checked ' ) . human_time_diff( $overview['last_health_check'], time() ) . ( $is_th ? ' ที่แล้ว' : ' ago' ) );
								} else {
									echo esc_html( $is_th ? 'รอตรวจอัตโนมัติรายสัปดาห์' : 'Weekly WP-Cron active' );
								}
								?>
							</div>
						</div>
					</div>
				</div>

				<div class="glp-card-panel">
					<div class="glp-panel-head">
						<div>
							<h2><?php echo esc_html( $is_th ? 'จัดการด่วน & ตารางลิงก์ยอดนิยม / สุขภาพลิงก์' : 'Quick Actions & Top Links Performance' ); ?></h2>
							<p><?php echo esc_html( $is_th ? 'ลิงก์ที่มีปัญหา (HTTP >= 400) จะถูกดันขึ้นบนสุดโดยอัตโนมัติเพื่อให้แก้ไขได้ทันที' : 'Broken links (HTTP >= 400) automatically surface to the top, followed by highest 30-day click performers.' ); ?></p>
						</div>
						<div class="glp-quick-actions">
							<a class="button button-primary glp-btn-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Gawao_Link_CPT::POST_TYPE ) ); ?>">
								<span class="dashicons dashicons-plus-alt2"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'btn_add_link' ) ); ?></span>
							</a>
							<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Gawao_Link_CPT::POST_TYPE ) ); ?>">
								<span class="dashicons dashicons-list-view"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'btn_all_links' ) ); ?></span>
							</a>
							<a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . Gawao_Link_CPT::TAXONOMY . '&post_type=' . Gawao_Link_CPT::POST_TYPE ) ); ?>">
								<span class="dashicons dashicons-category"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'btn_categories' ) ); ?></span>
							</a>
							<button type="button" id="glp-run-health-btn" class="button">
								<span class="dashicons dashicons-heart"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'btn_check_health' ) ); ?></span>
							</button>
						</div>
					</div>

					<?php if ( empty( $overview['rows'] ) ) : ?>
						<div class="glp-empty-state">
							<span class="dashicons dashicons-admin-links"></span>
							<h3><?php echo esc_html( $is_th ? 'ยังไม่มีลิงก์ในระบบ' : 'No links published yet' ); ?></h3>
							<p><?php echo esc_html( $is_th ? 'เริ่มต้นเพิ่มลิงก์ใหม่พร้อมดึงภาพ WebP อัตโนมัติ หรือย้ายข้อมูลจาก WP Links Page ใน 1 คลิก' : 'Create your first link with 1-click WebP preview fetching, or import existing links from WP Links Page.' ); ?></p>
							<a class="button button-primary glp-btn-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Gawao_Link_CPT::POST_TYPE ) ); ?>">
								<span class="dashicons dashicons-plus-alt2"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'btn_add_link' ) ); ?></span>
							</a>
						</div>
					<?php else : ?>
						<div class="glp-table-wrap">
							<table class="glp-table">
								<thead>
									<tr>
										<th><?php echo esc_html( $is_th ? 'ลิงก์ / เว็บไซต์' : 'Link / Resource' ); ?></th>
										<th><?php echo esc_html( $is_th ? 'ปลายทาง & Shortlink' : 'Destination & Shortlink' ); ?></th>
										<th><?php echo esc_html( $is_th ? 'หมวดหมู่' : 'Category' ); ?></th>
										<th>7d</th>
										<th>30d</th>
										<th>Total</th>
										<th>HTTP</th>
										<th></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $overview['rows'] as $row ) : ?>
										<tr data-link-row="<?php echo esc_attr( (string) $row['id'] ); ?>">
											<td>
												<div class="glp-row-title-cell">
													<?php if ( '' !== $row['image'] ) : ?>
														<img src="<?php echo esc_url( $row['image'] ); ?>" alt="" class="glp-col-thumb" />
													<?php elseif ( '' !== $row['favicon'] ) : ?>
														<img src="<?php echo esc_url( $row['favicon'] ); ?>" alt="" class="glp-col-favicon" />
													<?php else : ?>
														<span class="glp-col-placeholder"><span class="dashicons dashicons-admin-links"></span></span>
													<?php endif; ?>
													<div>
														<strong><?php echo esc_html( $row['title'] ); ?></strong>
														<?php if ( $row['featured'] ) : ?>
															<span class="glp-mini-badge is-featured">★</span>
														<?php endif; ?>
														<?php if ( '' !== $row['badge'] ) : ?>
															<span class="glp-mini-badge"><?php echo esc_html( $row['badge'] ); ?></span>
														<?php endif; ?>
													</div>
												</div>
											</td>
											<td>
												<div class="glp-col-url">
													<a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener noreferrer">
														<?php echo esc_html( wp_html_excerpt( $row['url'], 46, '…' ) ); ?>
													</a>
												</div>
												<?php if ( '' !== $row['shortlink'] ) : ?>
													<div class="glp-col-short">
														<code>/go/<?php echo esc_html( $row['slug'] ); ?></code>
														<button type="button" class="button-link glp-copy-btn" data-copy="<?php echo esc_attr( $row['shortlink'] ); ?>">
															<?php echo esc_html( Gawao_Link_I18n::t( 'copy' ) ); ?>
														</button>
													</div>
												<?php endif; ?>
											</td>
											<td>
												<?php echo ! empty( $row['categories'] ) ? esc_html( implode( ', ', $row['categories'] ) ) : '<span class="glp-muted">—</span>'; ?>
											</td>
											<td><strong><?php echo esc_html( number_format_i18n( $row['d7'] ) ); ?></strong></td>
											<td><?php echo esc_html( number_format_i18n( $row['d30'] ) ); ?></td>
											<td><?php echo esc_html( number_format_i18n( $row['total'] ) ); ?></td>
											<td class="glp-health-cell">
												<?php if ( $row['http_code'] >= 200 && $row['http_code'] < 400 && ! $row['is_broken'] ) : ?>
													<span class="glp-health-pill is-ok"><?php echo esc_html( (string) $row['http_code'] ); ?> OK</span>
												<?php elseif ( $row['is_broken'] ) : ?>
													<span class="glp-health-pill is-broken"><?php echo $row['http_code'] > 0 ? esc_html( (string) $row['http_code'] ) : 'Error'; ?></span>
												<?php else : ?>
													<span class="glp-health-pill is-unknown">—</span>
												<?php endif; ?>
											</td>
											<td>
												<?php if ( $row['edit_url'] ) : ?>
													<a class="button button-small" href="<?php echo esc_url( $row['edit_url'] ); ?>">
														<?php echo esc_html( $is_th ? 'แก้ไข' : 'Edit' ); ?>
													</a>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<!-- TAB 2: LINK-IN-BIO SETTINGS -->
			<section class="glp-tab-panel<?php echo 'bio' === $active_tab ? ' is-active' : ''; ?>" data-glp-panel="bio">
				<div class="glp-card-panel">
					<div class="glp-shortcode-banner">
						<div>
							<strong><?php echo esc_html( $is_th ? 'วาง Shortcode นี้ในหน้า WordPress เช่น /links/ หรือ /bio/' : 'Embed your Link-in-Bio Hub on any page (e.g. /bio/ or /links/):' ); ?></strong>
							<code>[gawao_bio]</code>
						</div>
						<button type="button" class="button button-primary glp-btn-primary glp-copy-btn" data-copy="[gawao_bio]">
							<span class="dashicons dashicons-clipboard"></span>
							<span><?php echo esc_html( Gawao_Link_I18n::t( 'copy' ) ); ?></span>
						</button>
					</div>

					<form id="glp-bio-settings-form" class="glp-settings-form">
						<div class="glp-two-cols">
							<div>
								<h3 class="glp-section-title"><?php echo esc_html( $is_th ? 'ข้อมูลโปรไฟล์ Link-in-Bio' : 'Profile & Branding' ); ?></h3>

								<div class="glp-field-row">
									<label class="glp-label" for="bio_avatar"><?php echo esc_html( $is_th ? 'รูปโปรไฟล์ / โลโก้ (Avatar URL)' : 'Avatar / Logo URL' ); ?></label>
									<div class="glp-avatar-picker">
										<img
											id="glp-bio-avatar-preview"
											src="<?php echo '' !== $settings['bio_avatar'] ? esc_url( $settings['bio_avatar'] ) : ''; ?>"
											alt=""
											class="glp-avatar-thumb"
											style="<?php echo '' !== $settings['bio_avatar'] ? '' : 'display:none;'; ?>"
										/>
										<input type="url" id="bio_avatar" name="bio_avatar" class="glp-input" value="<?php echo esc_attr( $settings['bio_avatar'] ); ?>" placeholder="https://..." />
										<button type="button" class="button glp-media-pick-btn" data-target="#bio_avatar" data-preview="#glp-bio-avatar-preview">
											<span class="dashicons dashicons-admin-media"></span>
											<span><?php echo esc_html( $is_th ? 'เลือกรูป' : 'Media' ); ?></span>
										</button>
									</div>
								</div>

								<div class="glp-field-row">
									<label class="glp-label" for="bio_name"><?php echo esc_html( $is_th ? 'ชื่อที่แสดง (Display Name)' : 'Display Name' ); ?></label>
									<input type="text" id="bio_name" name="bio_name" class="glp-input" value="<?php echo esc_attr( $settings['bio_name'] ); ?>" />
								</div>

								<div class="glp-field-row">
									<label class="glp-label" for="bio_tagline"><?php echo esc_html( $is_th ? 'คำแนะนำตัวสั้นๆ (Bio Tagline)' : 'Bio Tagline' ); ?></label>
									<textarea id="bio_tagline" name="bio_tagline" class="glp-textarea" rows="2"><?php echo esc_textarea( $settings['bio_tagline'] ); ?></textarea>
								</div>

								<div class="glp-two-cols">
									<div class="glp-field-row">
										<label class="glp-label" for="bio_theme"><?php echo esc_html( $is_th ? 'โหมดสี (Theme)' : 'Color Theme' ); ?></label>
										<select id="bio_theme" name="bio_theme" class="glp-select">
											<option value="auto" <?php selected( 'auto', $settings['bio_theme'] ); ?>>Auto (Light / Dark)</option>
											<option value="light" <?php selected( 'light', $settings['bio_theme'] ); ?>>Light</option>
											<option value="dark" <?php selected( 'dark', $settings['bio_theme'] ); ?>>Dark</option>
										</select>
									</div>

									<div class="glp-field-row">
										<label class="glp-label" for="bio_button_style"><?php echo esc_html( $is_th ? 'รูปทรงปุ่มลิงก์' : 'Card / Button Shape' ); ?></label>
										<select id="bio_button_style" name="bio_button_style" class="glp-select">
											<option value="rounded" <?php selected( 'rounded', $settings['bio_button_style'] ); ?>>Rounded Card (14px)</option>
											<option value="pill" <?php selected( 'pill', $settings['bio_button_style'] ); ?>>Pill Shape</option>
										</select>
									</div>
								</div>

								<div class="glp-two-cols">
									<div class="glp-field-row">
										<label class="glp-label" for="bio_accent"><?php echo esc_html( $is_th ? 'สีหลัก (Accent Color)' : 'Accent Color' ); ?></label>
										<input type="color" id="bio_accent" name="bio_accent" value="<?php echo esc_attr( $settings['bio_accent'] ); ?>" class="glp-color-input" />
									</div>

									<div class="glp-field-row">
										<label class="glp-label" for="bio_limit"><?php echo esc_html( $is_th ? 'จำนวนลิงก์สูงสุด' : 'Max Links Shown' ); ?></label>
										<input type="number" id="bio_limit" name="bio_limit" class="glp-input" min="1" max="200" value="<?php echo esc_attr( (string) $settings['bio_limit'] ); ?>" />
									</div>
								</div>
							</div>

							<div>
								<h3 class="glp-section-title"><?php echo esc_html( $is_th ? 'โซเชียลมีเดีย & ตัวเลือกระบบ' : 'Social Row & Global Options' ); ?></h3>

								<div class="glp-socials-grid">
									<?php
									$social_labels = array(
										'website'   => 'Website URL',
										'facebook'  => 'Facebook URL',
										'youtube'   => 'YouTube URL',
										'tiktok'    => 'TikTok URL',
										'instagram' => 'Instagram URL',
										'x'         => 'X (Twitter) URL',
										'line'      => 'LINE Official / Add URL',
										'github'    => 'GitHub URL',
									);
									foreach ( $social_labels as $skey => $slabel ) :
										$sval = isset( $settings['socials'][ $skey ] ) ? $settings['socials'][ $skey ] : '';
										?>
										<div class="glp-field-row">
											<label class="glp-label" for="social_<?php echo esc_attr( $skey ); ?>"><?php echo esc_html( $slabel ); ?></label>
											<input
												type="url"
												id="social_<?php echo esc_attr( $skey ); ?>"
												name="socials[<?php echo esc_attr( $skey ); ?>]"
												class="glp-input"
												value="<?php echo esc_attr( $sval ); ?>"
												placeholder="https://..."
											/>
										</div>
									<?php endforeach; ?>
								</div>

								<div class="glp-checks-stack">
									<label class="glp-check-pill">
										<input type="checkbox" name="bio_verified" value="1" <?php checked( '1', $settings['bio_verified'] ); ?> />
										<span><?php echo esc_html( $is_th ? 'แสดงเครื่องหมาย Verified ข้างชื่อ' : 'Show Verified badge next to Display Name' ); ?></span>
									</label>
									<label class="glp-check-pill">
										<input type="checkbox" name="bio_show_featured" value="1" <?php checked( '1', $settings['bio_show_featured'] ); ?> />
										<span><?php echo esc_html( $is_th ? 'ปักหมุดลิงก์ Featured ไว้ด้านบนสุด' : 'Pin Featured links at top of Bio page' ); ?></span>
									</label>
									<label class="glp-check-pill">
										<input type="checkbox" name="bio_show_categories" value="1" <?php checked( '1', $settings['bio_show_categories'] ); ?> />
										<span><?php echo esc_html( $is_th ? 'จัดกลุ่มลิงก์ตามหัวข้อหมวดหมู่' : 'Group Bio links under Category headings' ); ?></span>
									</label>
									<label class="glp-check-pill">
										<input type="checkbox" name="bio_show_icons" value="1" <?php checked( '1', $settings['bio_show_icons'] ); ?> />
										<span><?php echo esc_html( $is_th ? 'แสดงไอคอน Favicon หน้าปุ่มลิงก์' : 'Show Favicon / Thumbnail inside Bio buttons' ); ?></span>
									</label>
									<label class="glp-check-pill">
										<input type="checkbox" name="use_pretty_redirects" value="1" <?php checked( '1', $settings['use_pretty_redirects'] ); ?> />
										<span><?php echo esc_html( $is_th ? 'ใช้ลิงก์ย่อ /go/<slug> อัตโนมัติเมื่อตั้งค่า Slug ไว้' : 'Route cards via /go/<slug> automatically when a link slug is set' ); ?></span>
									</label>
									<label class="glp-check-pill">
										<input type="checkbox" name="legacy_shortcodes" value="1" <?php checked( '1', $settings['legacy_shortcodes'] ); ?> />
										<span><?php echo esc_html( $is_th ? 'เปิดโหมดรองรับ Shortcode เดิม [wp_links_page] อัตโนมัติ' : 'Enable legacy [wp_links_page] & [wp_links_page_free] shortcode compatibility' ); ?></span>
									</label>
								</div>
							</div>
						</div>

						<div class="glp-form-footer">
							<button type="submit" id="glp-save-settings-btn" class="button button-primary glp-btn-primary">
								<span class="dashicons dashicons-saved"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'save_settings' ) ); ?></span>
							</button>
						</div>
					</form>
				</div>
			</section>

			<!-- TAB 3: SHORTCODE BUILDER -->
			<section class="glp-tab-panel<?php echo 'shortcodes' === $active_tab ? ' is-active' : ''; ?>" data-glp-panel="shortcodes">
				<div class="glp-card-panel">
					<h2><?php echo esc_html( Gawao_Link_I18n::t( 'tab_shortcodes' ) ); ?></h2>
					<p class="glp-muted">
						<?php echo esc_html( $is_th ? 'เลือกปรับรูปแบบการแสดงผล คอลัมน์ หมวดหมู่ และช่องค้นหา แล้วคัดลอก Shortcode ไปวางในหน้าหรือบทความได้ทันที (โหลด CSS/JS เฉพาะหน้าที่มี Shortcode เท่านั้น)' : 'Customize layout, columns, category filter, and instant search below. Assets load ONLY on pages where the shortcode is rendered.' ); ?>
					</p>

					<div class="glp-builder-grid">
						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-layout">Layout View</label>
							<select id="glp-sb-layout" class="glp-select">
								<option value="grid">Grid — Visual Website Previews (640×400 WebP)</option>
								<option value="cards">Cards — Compact Resource Cards (Favicon + Badge)</option>
								<option value="list">List — Directory Horizontal Rows</option>
							</select>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-columns">Columns (Grid / Cards)</label>
							<select id="glp-sb-columns" class="glp-select">
								<option value="2">2 Columns</option>
								<option value="3" selected>3 Columns</option>
								<option value="4">4 Columns</option>
								<option value="1">1 Column</option>
							</select>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-category">Category</label>
							<select id="glp-sb-category" class="glp-select">
								<option value=""><?php echo esc_html( $is_th ? 'ทุกหมวดหมู่ (All Categories)' : 'All Categories' ); ?></option>
								<?php foreach ( $cats as $term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name . ' (' . $term->slug . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-orderby">Order By</label>
							<select id="glp-sb-orderby" class="glp-select">
								<option value="menu_order">Menu Order (Featured First)</option>
								<option value="clicks">Most Popular (Clicks)</option>
								<option value="date">Newest Published</option>
								<option value="title">Alphabetical (A–Z)</option>
							</select>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-search">Instant Search Bar</label>
							<select id="glp-sb-search" class="glp-select">
								<option value="yes" selected>Yes</option>
								<option value="no">No</option>
							</select>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-filter">Category Filter Pills</label>
							<select id="glp-sb-filter" class="glp-select">
								<option value="yes" selected>Yes</option>
								<option value="no">No</option>
							</select>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="glp-sb-limit">Max Links (`limit`)</label>
							<input type="number" id="glp-sb-limit" class="glp-input" min="1" max="500" value="50" />
						</div>
					</div>

					<div class="glp-shortcode-output-box">
						<code id="glp-sb-output">[gawao_links layout="grid" columns="3" search="yes" filter="yes" limit="50" orderby="menu_order"]</code>
						<button type="button" id="glp-sb-copy" class="button button-primary glp-btn-primary">
							<span class="dashicons dashicons-clipboard"></span>
							<span><?php echo esc_html( Gawao_Link_I18n::t( 'copy' ) ); ?></span>
						</button>
					</div>

					<div class="glp-ref-cards">
						<div class="glp-ref-card">
							<strong>Link-in-Bio Hub (Linktree-style)</strong>
							<code>[gawao_bio]</code>
							<p><?php echo esc_html( $is_th ? 'หน้าโปรไฟล์รวมลิงก์โซเชียลและลิงก์แนะนำสำหรับมือถือ รองรับ Auto Dark Mode' : 'Mobile-first profile hub with Avatar, Social SVG icons, Featured pins & Auto Dark Mode.' ); ?></p>
						</div>
						<div class="glp-ref-card">
							<strong>Compact SaaS / Tools Directory</strong>
							<code>[gawao_links layout="cards" columns="3"]</code>
							<p><?php echo esc_html( $is_th ? 'การ์ดขนาดกะทัดรัดพร้อมไอคอน Favicon ป้าย Badge และคำอธิบาย 2 บรรทัด' : 'Clean favicon + badge resource cards ideal for curated tool directories.' ); ?></p>
						</div>
						<div class="glp-ref-card">
							<strong>Legacy WP Links Page Drop-In</strong>
							<code>[wp_links_page]</code>
							<p><?php echo esc_html( $is_th ? 'ทำงานแทนปลั๊กอิน WP Links Page เดิมได้ทันทีโดยไม่ต้องแก้หน้าเก่า' : 'Automatically renders migrated links on existing pages without editing old shortcodes.' ); ?></p>
						</div>
					</div>
				</div>
			</section>

			<!-- TAB 4: 1-CLICK MIGRATION FROM WP LINKS PAGE -->
			<section class="glp-tab-panel<?php echo 'migration' === $active_tab ? ' is-active' : ''; ?>" data-glp-panel="migration">
				<div class="glp-card-panel">
					<h2><?php echo esc_html( $is_th ? 'ย้ายข้อมูลจาก WP Links Page (wplp_link) ใน 1 คลิก' : '1-Click Migration from WP Links Page' ); ?></h2>
					<p class="glp-muted">
						<?php echo esc_html( $is_th ? 'ตรวจพบโพสต์ประเภท wplp_link จากฐานข้อมูลโดยตรง (ย้ายได้แม้ปิดใช้งานปลั๊กอิน WP Links Page ไปแล้ว) โดยไม่ลบข้อมูลต้นฉบับ และไม่สร้างข้อมูลซ้ำหากกดซ้ำ' : 'Scans wplp_link posts directly from your database (works whether WP Links Page is active or already deactivated). Safe & idempotent: never deletes original posts and never creates duplicates.' ); ?>
					</p>

					<div class="glp-kpi-grid" style="margin-top:16px;">
						<div class="glp-kpi-card">
							<div class="glp-kpi-icon is-blue"><span class="dashicons dashicons-database"></span></div>
							<div>
								<div class="glp-kpi-label"><?php echo esc_html( $is_th ? 'พบลิงก์จาก WP Links Page' : 'Detected wplp_link Posts' ); ?></div>
								<div class="glp-kpi-value" id="glp-mig-total"><?php echo esc_html( (string) $mig_stats['total'] ); ?></div>
							</div>
						</div>

						<div class="glp-kpi-card">
							<div class="glp-kpi-icon is-green"><span class="dashicons dashicons-yes-alt"></span></div>
							<div>
								<div class="glp-kpi-label"><?php echo esc_html( $is_th ? 'ย้ายเข้า Gawao Links แล้ว' : 'Already Imported' ); ?></div>
								<div class="glp-kpi-value" id="glp-mig-done"><?php echo esc_html( (string) $mig_stats['migrated'] ); ?></div>
							</div>
						</div>

						<div class="glp-kpi-card">
							<div class="glp-kpi-icon is-indigo"><span class="dashicons dashicons-migrate"></span></div>
							<div>
								<div class="glp-kpi-label"><?php echo esc_html( $is_th ? 'รอนำเข้า' : 'Ready to Import' ); ?></div>
								<div class="glp-kpi-value" id="glp-mig-pending"><?php echo esc_html( (string) $mig_stats['pending'] ); ?></div>
							</div>
						</div>
					</div>

					<div class="glp-migration-details">
						<ul>
							<li><strong>Title & URL:</strong> <code>wplp_display</code> → Link Title, legacy <code>post_title</code> / <code>wplp_url</code> → <code>_gawao_link_url</code></li>
							<li><strong>Affiliate Screenshot Override:</strong> <code>wplp_screenshot_url</code> → <code>_gawao_link_screenshot_target</code></li>
							<li><strong>Preview Image & Description:</strong> Featured Thumbnail → <code>_gawao_link_image</code> + Thumbnail ID, <code>post_content</code> → <code>_gawao_link_desc</code></li>
						</ul>

						<button
							type="button"
							id="glp-migrate-btn"
							class="button button-primary glp-btn-primary"
							<?php disabled( 0 === $mig_stats['pending'] ); ?>
						>
							<span class="dashicons dashicons-database-import"></span>
							<span>
								<?php
								echo esc_html(
									$is_th
										? 'นำเข้าลิงก์จาก WP Links Page ทันที'
										: 'Import Links from WP Links Page Now'
								);
								?>
							</span>
						</button>

						<div id="glp-migrate-result" class="glp-status-msg" style="margin-top:12px;"></div>
					</div>
				</div>
			</section>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Link Page v<?php echo esc_html( GAWAO_LINK_PAGE_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_link_save_settings`.
	 */
	public static function ajax_save_settings() {
		check_ajax_referer( 'gawao_link_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'gawao-links' ) ), 403 );
		}

		$current = Gawao_Link_Frontend::get_settings();

		$bio_theme = isset( $_POST['bio_theme'] ) ? sanitize_key( wp_unslash( $_POST['bio_theme'] ) ) : 'auto';
		if ( ! in_array( $bio_theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$bio_theme = 'auto';
		}

		$btn_style = isset( $_POST['bio_button_style'] ) ? sanitize_key( wp_unslash( $_POST['bio_button_style'] ) ) : 'rounded';
		if ( ! in_array( $btn_style, array( 'rounded', 'pill' ), true ) ) {
			$btn_style = 'rounded';
		}

		$accent = isset( $_POST['bio_accent'] ) ? sanitize_hex_color( wp_unslash( $_POST['bio_accent'] ) ) : '#1a73e8';
		if ( ! $accent ) {
			$accent = '#1a73e8';
		}

		$raw_socials   = isset( $_POST['socials'] ) && is_array( $_POST['socials'] ) ? wp_unslash( $_POST['socials'] ) : array();
		$clean_socials = array();
		foreach ( array_keys( $current['socials'] ) as $skey ) {
			$val                    = isset( $raw_socials[ $skey ] ) ? trim( sanitize_text_field( $raw_socials[ $skey ] ) ) : '';
			$clean_socials[ $skey ] = '' !== $val ? esc_url_raw( $val, array( 'http', 'https', 'mailto' ) ) : '';
		}

		$updated = array(
			'use_pretty_redirects' => ! empty( $_POST['use_pretty_redirects'] ) ? '1' : '0',
			'legacy_shortcodes'    => ! empty( $_POST['legacy_shortcodes'] ) ? '1' : '0',
			'bio_name'             => isset( $_POST['bio_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bio_name'] ) ) : $current['bio_name'],
			'bio_tagline'          => isset( $_POST['bio_tagline'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bio_tagline'] ) ) : '',
			'bio_avatar'           => isset( $_POST['bio_avatar'] ) ? esc_url_raw( trim( wp_unslash( $_POST['bio_avatar'] ) ), array( 'http', 'https' ) ) : '',
			'bio_verified'         => ! empty( $_POST['bio_verified'] ) ? '1' : '0',
			'bio_theme'            => $bio_theme,
			'bio_accent'           => $accent,
			'bio_button_style'     => $btn_style,
			'bio_show_featured'    => ! empty( $_POST['bio_show_featured'] ) ? '1' : '0',
			'bio_show_categories'  => ! empty( $_POST['bio_show_categories'] ) ? '1' : '0',
			'bio_show_icons'       => ! empty( $_POST['bio_show_icons'] ) ? '1' : '0',
			'bio_limit'            => isset( $_POST['bio_limit'] ) ? max( 1, min( 200, absint( $_POST['bio_limit'] ) ) ) : 50,
			'socials'              => $clean_socials,
		);

		update_option( Gawao_Link_Frontend::SETTINGS_OPTION, $updated );

		wp_send_json_success(
			array(
				'message' => Gawao_Link_I18n::t( 'saved_ok' ),
			)
		);
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_link_migrate_wplp`.
	 * Imports all unmigrated `wplp_link` posts into `gawao_link` in 1 click.
	 */
	public static function ajax_migrate_wplp() {
		check_ajax_referer( 'gawao_link_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'gawao-links' ) ), 403 );
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$legacy_posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_content, post_status, post_date, post_date_gmt, menu_order
				FROM {$wpdb->posts}
				WHERE post_type = %s AND post_status IN ('publish', 'draft', 'private')
				ORDER BY ID ASC",
				'wplp_link'
			)
		);

		if ( empty( $legacy_posts ) ) {
			wp_send_json_success(
				array(
					'imported' => 0,
					'skipped'  => 0,
					'stats'    => self::get_wplp_migration_stats(),
					'message'  => 'No WP Links Page posts found.',
				)
			);
		}

		$imported = 0;
		$skipped  = 0;

		foreach ( $legacy_posts as $old ) {
			$old_id = (int) $old->ID;

			$already = get_posts(
				array(
					'post_type'      => Gawao_Link_CPT::POST_TYPE,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => '_gawao_migrated_from_wplp_id',
					'meta_value'     => (string) $old_id,
				)
			);

			if ( ! empty( $already ) ) {
				$skipped++;
				continue;
			}

			// In WP Links Page Free/Pro, `post_title` holds the URL, while `wplp_display` holds the display label.
			$raw_url = trim( (string) get_post_meta( $old_id, 'wplp_url', true ) );
			if ( '' === $raw_url ) {
				$raw_url = trim( (string) $old->post_title );
			}
			if ( '' !== $raw_url && ! preg_match( '#^https?://#i', $raw_url ) ) {
				$raw_url = 'https://' . ltrim( $raw_url, '/' );
			}
			$clean_url = '' !== $raw_url ? esc_url_raw( $raw_url, array( 'http', 'https' ) ) : '';

			$parsed = '' !== $clean_url ? wp_parse_url( $clean_url ) : array();
			$domain = ! empty( $parsed['host'] ) ? preg_replace( '/^www\./i', '', strtolower( $parsed['host'] ) ) : '';

			$display_title = trim( (string) get_post_meta( $old_id, 'wplp_display', true ) );
			if ( '' === $display_title || 'Auto Draft' === $display_title ) {
				$display_title = '' !== $domain ? ucfirst( $domain ) : (string) $old->post_title;
			}

			$shot_url = trim( (string) get_post_meta( $old_id, 'wplp_screenshot_url', true ) );
			if ( '' !== $shot_url && ! preg_match( '#^https?://#i', $shot_url ) ) {
				$shot_url = 'https://' . ltrim( $shot_url, '/' );
			}
			$shot_url = '' !== $shot_url ? esc_url_raw( $shot_url, array( 'http', 'https' ) ) : '';

			$desc = trim( wp_strip_all_tags( (string) $old->post_content ) );

			$new_id = wp_insert_post(
				array(
					'post_type'     => Gawao_Link_CPT::POST_TYPE,
					'post_title'    => sanitize_text_field( $display_title ),
					'post_status'   => in_array( $old->post_status, array( 'publish', 'draft', 'private' ), true ) ? $old->post_status : 'publish',
					'post_date'     => $old->post_date,
					'post_date_gmt' => $old->post_date_gmt,
					'menu_order'    => (int) $old->menu_order,
				),
				true
			);

			if ( is_wp_error( $new_id ) || ! $new_id ) {
				continue;
			}

			update_post_meta( $new_id, '_gawao_link_url', $clean_url );
			update_post_meta( $new_id, '_gawao_link_screenshot_target', $shot_url );
			update_post_meta( $new_id, '_gawao_link_desc', sanitize_textarea_field( $desc ) );
			update_post_meta( $new_id, '_gawao_link_new_tab', '1' );
			update_post_meta( $new_id, '_gawao_link_featured', '0' );
			update_post_meta( $new_id, '_gawao_migrated_from_wplp_id', (string) $old_id );

			if ( '' !== $domain ) {
				update_post_meta( $new_id, '_gawao_link_favicon', 'https://www.google.com/s2/favicons?domain=' . rawurlencode( $domain ) . '&sz=64' );
			}

			// Preserve existing featured screenshot / uploaded media attachment.
			$thumb_id = (int) get_post_meta( $old_id, '_thumbnail_id', true );
			if ( $thumb_id > 0 ) {
				set_post_thumbnail( $new_id, $thumb_id );
				$img_url = wp_get_attachment_image_url( $thumb_id, 'large' );
				if ( ! $img_url ) {
					$img_url = wp_get_attachment_url( $thumb_id );
				}
				if ( $img_url ) {
					update_post_meta( $new_id, '_gawao_link_image', esc_url_raw( $img_url ) );
				}
			}

			// Migrate any taxonomy terms attached to the legacy `wplp_link` row.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$legacy_term_names = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT t.name
					FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
					WHERE tr.object_id = %d",
					$old_id
				)
			);

			if ( ! empty( $legacy_term_names ) ) {
				$assign_term_ids = array();
				foreach ( $legacy_term_names as $tname ) {
					$tname = sanitize_text_field( $tname );
					if ( '' === $tname ) {
						continue;
					}
					$existing_term = term_exists( $tname, Gawao_Link_CPT::TAXONOMY );
					if ( ! $existing_term ) {
						$existing_term = wp_insert_term( $tname, Gawao_Link_CPT::TAXONOMY );
					}
					if ( ! is_wp_error( $existing_term ) && is_array( $existing_term ) && ! empty( $existing_term['term_id'] ) ) {
						$assign_term_ids[] = (int) $existing_term['term_id'];
					}
				}
				if ( ! empty( $assign_term_ids ) ) {
					wp_set_object_terms( $new_id, $assign_term_ids, Gawao_Link_CPT::TAXONOMY );
				}
			}

			$imported++;
		}

		$stats = self::get_wplp_migration_stats();

		wp_send_json_success(
			array(
				'imported' => $imported,
				'skipped'  => $skipped,
				'stats'    => $stats,
				'message'  => sprintf(
					/* translators: 1: imported count, 2: skipped count */
					'Imported %1$d link(s) successfully (%2$d already migrated).',
					$imported,
					$skipped
				),
			)
		);
	}
}
