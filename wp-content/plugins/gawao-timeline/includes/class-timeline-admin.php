<?php
/**
 * Gawao Suite Admin UI — Overview, Interactive Visual Shortcode Builder,
 * 1-Click Sample Roadmap Demo & 1-Click Cool Timeline Migration.
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Timeline_Admin {

	/**
	 * Action notice stored during current request.
	 *
	 * @var array{type: string, message: string}|null
	 */
	private static $flash_notice = null;

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'handle_post_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue admin CSS & JS only on Gawao Timeline admin page and `gawao_timeline_item` screens.
	 *
	 * @param string $hook Current admin hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		$screen       = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_cpt       = $screen && ( Gawao_Timeline_CPT::POST_TYPE === $screen->post_type );
		$is_hub_page  = ( false !== strpos( (string) $hook, 'gawao-timeline' ) );

		if ( ! $is_cpt && ! $is_hub_page ) {
			return;
		}

		wp_enqueue_style(
			'gawao-timeline-admin',
			GAWAO_TIMELINE_URL . 'assets/timeline-admin.css',
			array(),
			GAWAO_TIMELINE_VERSION
		);

		wp_enqueue_script(
			'gawao-timeline-admin',
			GAWAO_TIMELINE_URL . 'assets/timeline-admin.js',
			array(),
			GAWAO_TIMELINE_VERSION,
			true
		);

		wp_localize_script(
			'gawao-timeline-admin',
			'GawaoTimelineAdmin',
			array(
				'copyText'   => Gawao_Timeline_I18n::t( 'copy_shortcode' ),
				'copiedText' => Gawao_Timeline_I18n::t( 'copied' ),
			)
		);
	}

	/**
	 * Handle nonced 1-Click Demo Insert & 1-Click Cool Timeline Migration submissions.
	 */
	public static function handle_post_actions() {
		if ( ! isset( $_POST['gawao_tl_admin_action'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_POST['gawao_tl_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gawao_tl_admin_nonce'] ) ), 'gawao_tl_admin_action' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['gawao_tl_admin_action'] ) );

		if ( 'insert_demo' === $action ) {
			$res = Gawao_Timeline_Migrator::insert_sample_roadmap();
			if ( $res['inserted'] > 0 ) {
				self::$flash_notice = array(
					'type'    => 'success',
					'message' => sprintf(
						/* translators: 1: inserted count, 2: group slug */
						Gawao_Timeline_I18n::t(
							'Inserted %1$d Sample Roadmap items into group "%2$s"! Use [gawao_timeline group="%2$s"] to display it.',
							array( 'th' => 'สร้างตัวอย่าง Roadmap จำนวน %1$d รายการในกลุ่ม "%2$s" เรียบร้อยแล้ว! วาง Shortcode [gawao_timeline group="%2$s"] ในหน้าเว็บได้ทันที' )
						),
						$res['inserted'],
						$res['group_slug']
					),
				);
			} else {
				self::$flash_notice = array(
					'type'    => 'info',
					'message' => sprintf(
						Gawao_Timeline_I18n::t(
							'Sample Roadmap items already exist in group "%s" (no duplicates created).',
							array( 'th' => 'มีข้อมูลตัวอย่าง Roadmap อยู่ในกลุ่ม "%s" แล้ว (ระบบป้องกันการสร้างซ้ำอัตโนมัติ)' )
						),
						$res['group_slug']
					),
				);
			}
		} elseif ( 'migrate_ctl' === $action ) {
			$res = Gawao_Timeline_Migrator::migrate_from_cool_timeline();
			if ( $res['imported'] > 0 ) {
				self::$flash_notice = array(
					'type'    => 'success',
					'message' => sprintf(
						Gawao_Timeline_I18n::t(
							'Successfully migrated %1$d stories from Cool Timeline into group "%2$s" (%3$d already migrated were skipped)!',
							array( 'th' => 'ย้ายข้อมูลจาก Cool Timeline สำเร็จ %1$d รายการ เข้าสู่กลุ่ม "%2$s" (ข้ามรายการที่เคยย้ายแล้ว %3$d รายการ)!' )
						),
						$res['imported'],
						$res['group_slug'],
						$res['skipped']
					),
				);
			} else {
				self::$flash_notice = array(
					'type'    => 'info',
					'message' => Gawao_Timeline_I18n::t(
						'All detected Cool Timeline stories have already been migrated — zero duplicates created.',
						array( 'th' => 'เรื่องราวทั้งหมดจาก Cool Timeline ถูกย้ายมาครบถ้วนแล้ว (ไม่มีรายการใหม่ที่ต้องนำเข้าซ้ำ)' )
					),
				);
			}
		}
	}

	/**
	 * Render the Gawao Timeline Admin Dashboard (`admin.php?page=gawao-timeline`).
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'builder';
		if ( ! in_array( $active_tab, array( 'builder', 'migrate' ), true ) ) {
			$active_tab = 'builder';
		}

		$counts          = wp_count_posts( Gawao_Timeline_CPT::POST_TYPE );
		$published_count = isset( $counts->publish ) ? (int) $counts->publish : 0;

		$groups = get_terms(
			array(
				'taxonomy'   => Gawao_Timeline_CPT::TAXONOMY,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $groups ) || ! is_array( $groups ) ) {
			$groups = array();
		}

		$categories = get_categories( array( 'hide_empty' => false ) );
		if ( ! is_array( $categories ) ) {
			$categories = array();
		}

		$ctl_summary = Gawao_Timeline_Migrator::get_cool_timeline_summary();

		$add_story_url     = admin_url( 'post-new.php?post_type=' . Gawao_Timeline_CPT::POST_TYPE );
		$all_stories_url   = admin_url( 'edit.php?post_type=' . Gawao_Timeline_CPT::POST_TYPE );
		$manage_groups_url = admin_url( 'edit-tags.php?taxonomy=' . Gawao_Timeline_CPT::TAXONOMY . '&post_type=' . Gawao_Timeline_CPT::POST_TYPE );
		$base_page_url     = admin_url( 'admin.php?page=gawao-timeline' );
		?>
		<div class="wrap gawao-tl-admin-wrap">
			<!-- Header -->
			<div class="gawao-tl-header">
				<div class="gawao-tl-brand">
					<div class="gawao-tl-logo">
						<span class="dashicons dashicons-backup"></span>
					</div>
					<div>
						<h1>
							Gawao Timeline
							<span class="gawao-version-pill">v<?php echo esc_html( GAWAO_TIMELINE_VERSION ); ?></span>
						</h1>
						<p class="gawao-tl-sub"><?php echo esc_html( Gawao_Timeline_I18n::t( 'subtitle' ) ); ?></p>
					</div>
				</div>

				<div class="gawao-tl-header-actions">
					<a href="<?php echo esc_url( $add_story_url ); ?>" class="button button-primary">
						<span class="dashicons dashicons-plus-alt2"></span>
						<?php echo esc_html( Gawao_Timeline_I18n::t( 'add_story' ) ); ?>
					</a>
					<a href="<?php echo esc_url( $all_stories_url ); ?>" class="button">
						<span class="dashicons dashicons-list-view"></span>
						<?php echo esc_html( Gawao_Timeline_I18n::t( 'manage_stories' ) ); ?>
					</a>
					<a href="<?php echo esc_url( $manage_groups_url ); ?>" class="button">
						<span class="dashicons dashicons-category"></span>
						<?php echo esc_html( Gawao_Timeline_I18n::t( 'manage_groups' ) ); ?>
					</a>
				</div>
			</div>

			<?php if ( null !== self::$flash_notice ) : ?>
				<div class="gawao-tl-alert gawao-tl-alert--<?php echo esc_attr( self::$flash_notice['type'] ); ?>">
					<span class="dashicons <?php echo 'success' === self::$flash_notice['type'] ? 'dashicons-yes-alt' : 'dashicons-info'; ?>"></span>
					<span><?php echo esc_html( self::$flash_notice['message'] ); ?></span>
				</div>
			<?php endif; ?>

			<!-- KPI Stats -->
			<div class="gawao-tl-stats">
				<div class="gawao-tl-stat">
					<span class="gawao-tl-stat-label"><?php echo esc_html( Gawao_Timeline_I18n::t( 'stat_stories' ) ); ?></span>
					<strong class="gawao-tl-stat-val"><?php echo (int) $published_count; ?></strong>
				</div>
				<div class="gawao-tl-stat">
					<span class="gawao-tl-stat-label"><?php echo esc_html( Gawao_Timeline_I18n::t( 'stat_groups' ) ); ?></span>
					<strong class="gawao-tl-stat-val is-blue"><?php echo (int) count( $groups ); ?></strong>
				</div>
				<div class="gawao-tl-stat">
					<span class="gawao-tl-stat-label"><?php echo esc_html( Gawao_Timeline_I18n::t( 'stat_footprint' ) ); ?></span>
					<strong class="gawao-tl-stat-val is-green">&lt; 13 KB · 0 jQuery</strong>
				</div>
				<div class="gawao-tl-stat">
					<span class="gawao-tl-stat-label"><?php echo esc_html( Gawao_Timeline_I18n::t( 'stat_ctl' ) ); ?></span>
					<strong class="gawao-tl-stat-val <?php echo $ctl_summary['pending'] > 0 ? 'is-amber' : ''; ?>">
						<?php echo (int) $ctl_summary['total']; ?>
						<?php if ( $ctl_summary['pending'] > 0 ) : ?>
							<small>(<?php echo (int) $ctl_summary['pending']; ?> <?php echo esc_html( Gawao_Timeline_I18n::t( 'pending', array( 'th' => 'รอย้าย' ) ) ); ?>)</small>
						<?php endif; ?>
					</strong>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<div class="gawao-tl-tabs">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'builder', $base_page_url ) ); ?>"
					class="gawao-tl-tab <?php echo 'builder' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-shortcode"></span>
					<?php echo esc_html( Gawao_Timeline_I18n::t( 'tab_builder' ) ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'migrate', $base_page_url ) ); ?>"
					class="gawao-tl-tab <?php echo 'migrate' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-database-import"></span>
					<?php echo esc_html( Gawao_Timeline_I18n::t( 'tab_migrate' ) ); ?>
					<?php if ( $ctl_summary['pending'] > 0 ) : ?>
						<span class="gawao-tl-tab-badge"><?php echo (int) $ctl_summary['pending']; ?></span>
					<?php endif; ?>
				</a>
			</div>

			<?php if ( 'builder' === $active_tab ) : ?>
				<?php self::render_builder_tab( $groups, $categories ); ?>
			<?php else : ?>
				<?php self::render_migration_tab( $ctl_summary ); ?>
			<?php endif; ?>

			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Timeline v<?php echo esc_html( GAWAO_TIMELINE_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 1: Overview, Interactive Visual Shortcode Builder & 1-Click Sample Roadmap.
	 *
	 * @param array $groups     Taxonomy terms.
	 * @param array $categories WP post categories.
	 */
	private static function render_builder_tab( array $groups, array $categories ) {
		?>
		<div class="gawao-tl-grid-2">
			<!-- Left Column: Visual Shortcode Builder -->
			<div class="gawao-tl-card">
				<div class="gawao-tl-card-head">
					<h2>
						<span class="dashicons dashicons-admin-settings"></span>
						<?php echo esc_html( Gawao_Timeline_I18n::t( 'Visual Shortcode Builder', array( 'th' => 'ตัวสร้าง Shortcode แบบโต้ตอบสด (Visual Shortcode Builder)' ) ) ); ?>
					</h2>
					<p><?php echo esc_html( Gawao_Timeline_I18n::t( 'Customize options below to generate your ready-to-paste shortcode or insert the "Gawao Timeline" block directly in Gutenberg.', array( 'th' => 'ปรับแต่งรูปแบบด้านล่างเพื่อสร้าง Shortcode พร้อมคัดลอก หรือค้นหาบล็อก "Gawao Timeline" ใน Gutenberg ได้ทันที' ) ) ); ?></p>
				</div>

				<div class="gawao-tl-builder-form" id="gtl-shortcode-builder">
					<div class="gawao-tl-field-grid">
						<div class="gawao-tl-field">
							<label for="gtl-b-layout"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Timeline Layout', array( 'th' => 'รูปแบบการจัดวาง (Layout)' ) ) ); ?></label>
							<select id="gtl-b-layout">
								<option value="vertical"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Vertical — Alternating Left / Right Spine', array( 'th' => 'Vertical — สลับซ้าย-ขวา คลาสสิก' ) ) ); ?></option>
								<option value="compact"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Compact — Clean One-Side Docs / Changelog', array( 'th' => 'Compact — เรียงฝั่งเดียวสำหรับ Changelog / ขั้นตอน' ) ) ); ?></option>
								<option value="horizontal"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Horizontal — CSS Scroll-Snap Roadmap Carousel', array( 'th' => 'Horizontal — แนวนอนเลื่อนสมูท (0 Swiper Bloat)' ) ) ); ?></option>
							</select>
						</div>

						<div class="gawao-tl-field">
							<label for="gtl-b-source"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Content Source', array( 'th' => 'แหล่งข้อมูล (Content Source)' ) ) ); ?></label>
							<select id="gtl-b-source">
								<option value="stories"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Timeline Stories (CPT)', array( 'th' => 'เรื่องราวไทม์ไลน์ (Timeline Stories)' ) ) ); ?></option>
								<option value="posts"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Dynamic WordPress Blog Posts', array( 'th' => 'ดึงบทความบล็อก WordPress อัตโนมัติ (Posts)' ) ) ); ?></option>
							</select>
						</div>

						<div class="gawao-tl-field" id="gtl-b-group-wrap">
							<label for="gtl-b-group"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Timeline Group (Unlimited Timelines)', array( 'th' => 'เลือกกลุ่มไทม์ไลน์ (แยกได้ไม่จำกัด)' ) ) ); ?></label>
							<select id="gtl-b-group">
								<option value=""><?php echo esc_html( Gawao_Timeline_I18n::t( 'All Groups', array( 'th' => 'แสดงทุกกลุ่มรวมกัน' ) ) ); ?></option>
								<?php foreach ( $groups as $g ) : ?>
									<option value="<?php echo esc_attr( $g->slug ); ?>">
										<?php echo esc_html( $g->name . ' (' . $g->count . ')' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="gawao-tl-field" id="gtl-b-cat-wrap" style="display:none;">
							<label for="gtl-b-category"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Blog Post Category', array( 'th' => 'หมวดหมู่บทความ WordPress' ) ) ); ?></label>
							<select id="gtl-b-category">
								<option value=""><?php echo esc_html( Gawao_Timeline_I18n::t( 'All Categories', array( 'th' => 'ทุกหมวดหมู่' ) ) ); ?></option>
								<?php foreach ( $categories as $cat ) : ?>
									<option value="<?php echo esc_attr( $cat->slug ); ?>">
										<?php echo esc_html( $cat->name . ' (' . $cat->count . ')' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="gawao-tl-field">
							<label for="gtl-b-order"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Sort Order', array( 'th' => 'ลำดับเวลา' ) ) ); ?></label>
							<select id="gtl-b-order">
								<option value="ASC"><?php echo esc_html( Gawao_Timeline_I18n::t( 'ASC — Oldest / Step 1 First', array( 'th' => 'ASC — เก่าไปใหม่ / Step 1 เริ่มก่อน' ) ) ); ?></option>
								<option value="DESC"><?php echo esc_html( Gawao_Timeline_I18n::t( 'DESC — Newest / Latest Release First', array( 'th' => 'DESC — ใหม่ล่าสุดขึ้นก่อน (เหมาะกับ Changelog)' ) ) ); ?></option>
							</select>
						</div>

						<div class="gawao-tl-field">
							<label for="gtl-b-content"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Story Body Display', array( 'th' => 'การแสดงเนื้อหาในการ์ด' ) ) ); ?></label>
							<select id="gtl-b-content">
								<option value="excerpt"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Excerpt (Clean Summary)', array( 'th' => 'เนื้อหาย่อกระชับ (Excerpt)' ) ) ); ?></option>
								<option value="full"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Full Rich Content', array( 'th' => 'เนื้อหาเต็มทั้งหมด (Full Content)' ) ) ); ?></option>
							</select>
						</div>

						<div class="gawao-tl-field">
							<label for="gtl-b-limit"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Max Items Limit', array( 'th' => 'จำนวนรายการสูงสุด' ) ) ); ?></label>
							<input type="number" id="gtl-b-limit" value="30" min="1" max="200" />
						</div>

						<div class="gawao-tl-field">
							<label for="gtl-b-accent"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Primary Accent Color', array( 'th' => 'สีหลักของไทม์ไลน์ (Accent)' ) ) ); ?></label>
							<div class="gtl-color-row">
								<input type="text" id="gtl-b-accent" value="#1a73e8" />
								<input type="color" id="gtl-b-accent-picker" value="#1a73e8" aria-label="Accent Color" />
							</div>
						</div>
					</div>

					<div class="gawao-tl-toggles">
						<label class="gawao-tl-toggle">
							<input type="checkbox" id="gtl-b-jumpbar" checked />
							<span><?php echo esc_html( Gawao_Timeline_I18n::t( 'Sticky Milestone / Year Quick-Jump Bar', array( 'th' => 'แถบปุ่มกระโดดข้ามปี/หมุดหมาย (Sticky Quick-Jump Bar)' ) ) ); ?></span>
						</label>
						<label class="gawao-tl-toggle">
							<input type="checkbox" id="gtl-b-filter" checked />
							<span><?php echo esc_html( Gawao_Timeline_I18n::t( 'Live Status / Group Filter Pills', array( 'th' => 'ปุ่มกรองสถานะ Roadmap / กลุ่มแบบไม่ต้องโหลดหน้าใหม่' ) ) ); ?></span>
						</label>
						<label class="gawao-tl-toggle">
							<input type="checkbox" id="gtl-b-schema" checked />
							<span><?php echo esc_html( Gawao_Timeline_I18n::t( 'Google ItemList JSON-LD SEO Schema', array( 'th' => 'สร้าง JSON-LD Schema (ItemList) สำหรับ Google SEO' ) ) ); ?></span>
						</label>
					</div>

					<div class="gawao-tl-output-box">
						<code id="gtl-shortcode-output">[gawao_timeline]</code>
						<button type="button" class="button button-primary" id="gtl-copy-btn">
							<span class="dashicons dashicons-clipboard"></span>
							<span class="gtl-copy-label"><?php echo esc_html( Gawao_Timeline_I18n::t( 'copy_shortcode' ) ); ?></span>
						</button>
					</div>
				</div>
			</div>

			<!-- Right Column: Quick Start Demo + Comparison vs Cool Timeline -->
			<div class="gawao-tl-side-stack">
				<div class="gawao-tl-card gawao-tl-card--highlight">
					<div class="gawao-tl-card-head">
						<h2>
							<span class="dashicons dashicons-welcome-learn-more"></span>
							<?php echo esc_html( Gawao_Timeline_I18n::t( 'Instant Test Drive — Sample Roadmap', array( 'th' => 'ทดสอบใช้งานทันทีใน 1 คลิก!' ) ) ); ?>
						</h2>
						<p><?php echo esc_html( Gawao_Timeline_I18n::t( 'Create 4 pre-configured Product Roadmap milestones (Completed, In Progress, Planned) with custom SVG icons & colors so you can preview every layout right away.', array( 'th' => 'สร้างข้อมูลตัวอย่าง Product Roadmap 4 รายการ (ครบทั้งสถานะ เสร็จสมบูรณ์ / กำลังดำเนินการ / แผนงานถัดไป พร้อมไอคอน SVG และสีแยกแต่ละหมุด) เพื่อทดสอบทุก Layout ได้ทันที' ) ) ); ?></p>
					</div>

					<form method="post" action="">
						<?php wp_nonce_field( 'gawao_tl_admin_action', 'gawao_tl_admin_nonce' ); ?>
						<input type="hidden" name="gawao_tl_admin_action" value="insert_demo" />
						<button type="submit" class="button button-primary gawao-tl-full-btn">
							<span class="dashicons dashicons-superhero-alt"></span>
							<?php echo esc_html( Gawao_Timeline_I18n::t( 'insert_demo' ) ); ?>
						</button>
					</form>
				</div>

				<div class="gawao-tl-card">
					<div class="gawao-tl-card-head">
						<h2>
							<span class="dashicons dashicons-awards"></span>
							<?php echo esc_html( Gawao_Timeline_I18n::t( 'Why Gawao Timeline Beats Cool Timeline', array( 'th' => 'ทำไม Gawao Timeline ถึงเหนือกว่า Cool Timeline' ) ) ); ?>
						</h2>
					</div>

					<table class="gawao-tl-compare-table">
						<thead>
							<tr>
								<th><?php echo esc_html( Gawao_Timeline_I18n::t( 'Capability', array( 'th' => 'ความสามารถ' ) ) ); ?></th>
								<th>Cool Timeline Free</th>
								<th>Gawao Timeline</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><?php echo esc_html( Gawao_Timeline_I18n::t( 'Multiple Separate Timelines', array( 'th' => 'แยกหลายไทม์ไลน์อิสระ' ) ) ); ?></td>
								<td class="is-no">Pro Only ($29+)</td>
								<td class="is-yes">✓ 100% Free</td>
							</tr>
							<tr>
								<td><?php echo esc_html( Gawao_Timeline_I18n::t( 'Dynamic Blog Post Timelines', array( 'th' => 'ดึงบทความบล็อกมาทำไทม์ไลน์' ) ) ); ?></td>
								<td class="is-no">Pro Only</td>
								<td class="is-yes">✓ 100% Free</td>
							</tr>
							<tr>
								<td><?php echo esc_html( Gawao_Timeline_I18n::t( 'Custom Labels (Q1 2027 / Step 1)', array( 'th' => 'ป้ายข้อความอิสระ & สีรายหมุด' ) ) ); ?></td>
								<td class="is-no">Pro Only</td>
								<td class="is-yes">✓ 100% Free</td>
							</tr>
							<tr>
								<td><?php echo esc_html( Gawao_Timeline_I18n::t( 'Live Status Filters & Quick-Jump', array( 'th' => 'กรองสถานะสด & แถบข้ามปี' ) ) ); ?></td>
								<td class="is-no">Pro Only</td>
								<td class="is-yes">✓ 100% Free</td>
							</tr>
							<tr>
								<td><?php echo esc_html( Gawao_Timeline_I18n::t( 'Frontend Asset Weight', array( 'th' => 'ภาระโหลดไฟล์หน้าเว็บ' ) ) ); ?></td>
								<td class="is-no">FontAwesome + Swiper + jQuery</td>
								<td class="is-yes">&lt; 13 KB Inline SVG + CSS Snap</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 2: 1-Click Migration from Cool Timeline.
	 *
	 * @param array $ctl_summary Summary from Gawao_Timeline_Migrator::get_cool_timeline_summary().
	 */
	private static function render_migration_tab( array $ctl_summary ) {
		?>
		<div class="gawao-tl-card">
			<div class="gawao-tl-card-head gawao-tl-card-head--split">
				<div>
					<h2>
						<span class="dashicons dashicons-database-import"></span>
						<?php echo esc_html( Gawao_Timeline_I18n::t( '1-Click Migration from Cool Timeline', array( 'th' => 'ย้ายข้อมูลจาก Cool Timeline เข้าสู่ Gawao Timeline ใน 1 คลิก' ) ) ); ?>
					</h2>
					<p>
						<?php
						echo esc_html(
							Gawao_Timeline_I18n::t(
								'Automatically imports all cool_timeline stories, parses Codestar ctl_post_meta dates, maps FontAwesome icons to crisp built-in SVGs, preserves featured images, and prevents duplicate imports. Legacy [cool-timeline] shortcodes continue working automatically once Cool Timeline is deactivated!',
								array( 'th' => 'ดึงข้อมูลเรื่องราวจาก cool_timeline ทั้งหมด แปลงวันที่จาก Codestar ctl_post_meta จับคู่ไอคอน FontAwesome เป็น Inline SVG อัตโนมัติ คัดลอกรูปปก Featured Image และป้องกันข้อมูลซ้ำ 100% — นอกจากนี้หน้าเว็บเดิมที่ใช้ [cool-timeline] จะแสดงผลต่อได้ทันทีเมื่อปิดปลั๊กอินตัวเก่า!' )
							)
						);
						?>
					</p>
				</div>

				<?php if ( $ctl_summary['total'] > 0 ) : ?>
					<form method="post" action="">
						<?php wp_nonce_field( 'gawao_tl_admin_action', 'gawao_tl_admin_nonce' ); ?>
						<input type="hidden" name="gawao_tl_admin_action" value="migrate_ctl" />
						<button type="submit" class="button button-primary" <?php disabled( 0 === $ctl_summary['pending'] ); ?>>
							<span class="dashicons dashicons-migrate"></span>
							<?php
							if ( $ctl_summary['pending'] > 0 ) {
								printf(
									/* translators: %d: number of pending stories */
									esc_html( Gawao_Timeline_I18n::t( 'Migrate %d Cool Timeline Stories Now', array( 'th' => 'นำเข้าเรื่องราวที่เหลือ %d รายการทันที' ) ) ),
									(int) $ctl_summary['pending']
								);
							} else {
								echo esc_html( Gawao_Timeline_I18n::t( 'All Stories Migrated ✓', array( 'th' => 'ย้ายข้อมูลครบทุกรายการแล้ว ✓' ) ) );
							}
							?>
						</button>
					</form>
				<?php endif; ?>
			</div>

			<?php if ( 0 === $ctl_summary['total'] ) : ?>
				<div class="gawao-tl-empty-state">
					<span class="dashicons dashicons-yes-alt"></span>
					<h3><?php echo esc_html( Gawao_Timeline_I18n::t( 'No Cool Timeline stories detected in this database', array( 'th' => 'ไม่พบข้อมูลเรื่องราวจากปลั๊กอิน Cool Timeline ในฐานข้อมูลนี้' ) ) ); ?></h3>
					<p><?php echo esc_html( Gawao_Timeline_I18n::t( 'You are starting fresh! Head over to the Shortcode Builder tab to insert the 4-item Sample Roadmap or create your first Timeline Story.', array( 'th' => 'เว็บไซต์นี้พร้อมเริ่มต้นใช้งานแบบคลีน 100%! คุณสามารถกดปุ่มสร้างตัวอย่าง Roadmap 4 รายการในแท็บแรก หรือเพิ่มเรื่องราวใหม่ได้ทันที' ) ) ); ?></p>
				</div>
			<?php else : ?>
				<div class="gawao-tl-table-wrap">
					<table class="wp-list-table widefat striped gawao-tl-migrate-table">
						<thead>
							<tr>
								<th>ID</th>
								<th><?php echo esc_html( Gawao_Timeline_I18n::t( 'Story Title', array( 'th' => 'ชื่อเรื่องราว' ) ) ); ?></th>
								<th><?php echo esc_html( Gawao_Timeline_I18n::t( 'Parsed Date & Sort Key', array( 'th' => 'วันที่ & คีย์เรียงลำดับ' ) ) ); ?></th>
								<th><?php echo esc_html( Gawao_Timeline_I18n::t( 'FA Icon → Built-in SVG', array( 'th' => 'แปลงไอคอน FA → SVG' ) ) ); ?></th>
								<th><?php echo esc_html( Gawao_Timeline_I18n::t( 'Thumbnail', array( 'th' => 'รูปปก' ) ) ); ?></th>
								<th><?php echo esc_html( Gawao_Timeline_I18n::t( 'Status', array( 'th' => 'สถานะการย้าย' ) ) ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $ctl_summary['items'] as $row ) : ?>
								<tr>
									<td><code>#<?php echo (int) $row['ctl_id']; ?></code></td>
									<td><strong><?php echo esc_html( $row['title'] ); ?></strong></td>
									<td>
										<?php echo esc_html( $row['label'] ); ?>
										<small style="display:block;color:#64748b;"><code><?php echo esc_html( $row['sort_date'] ); ?></code></small>
									</td>
									<td>
										<div class="gtl-fa-map">
											<code><?php echo esc_html( $row['fa_icon'] ); ?></code>
											<span>→</span>
											<span class="gtl-col-icon" style="color:#1a73e8;background:#eff6ff;">
												<?php
												// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												echo Gawao_Timeline_Icons::get_svg( $row['svg_icon'], 15 );
												?>
											</span>
											<strong><?php echo esc_html( $row['svg_icon'] ); ?></strong>
										</div>
									</td>
									<td><?php echo $row['has_thumb'] ? '✓' : '—'; ?></td>
									<td>
										<?php if ( $row['migrated'] ) : ?>
											<span class="gtl-col-status gtl-col-status--completed">
												<?php echo esc_html( Gawao_Timeline_I18n::t( 'Migrated', array( 'th' => 'ย้ายแล้ว' ) ) ); ?>
												(#<?php echo (int) $row['gtl_id']; ?>)
											</span>
										<?php else : ?>
											<span class="gtl-col-status gtl-col-status--in_progress">
												<?php echo esc_html( Gawao_Timeline_I18n::t( 'Ready to Import', array( 'th' => 'พร้อมนำเข้า' ) ) ); ?>
											</span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
