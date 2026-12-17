<?php
/**
 * Custom Post Type, Multiple Timelines Taxonomy & Rich Story Meta Box.
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Timeline_CPT {

	const POST_TYPE = 'gawao_timeline_item';
	const TAXONOMY  = 'gawao_timeline_group';

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type_and_taxonomy' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_story_meta' ), 10, 2 );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'filter_admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_admin_column' ), 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'handle_admin_sorting' ) );
	}

	/**
	 * Register `gawao_timeline_item` CPT and `gawao_timeline_group` taxonomy.
	 */
	public static function register_post_type_and_taxonomy() {
		$cpt_labels = array(
			'name'               => Gawao_Timeline_I18n::t( 'Timeline Stories', array( 'th' => 'เรื่องราวไทม์ไลน์' ) ),
			'singular_name'      => Gawao_Timeline_I18n::t( 'Timeline Story', array( 'th' => 'เรื่องราวไทม์ไลน์' ) ),
			'menu_name'          => Gawao_Timeline_I18n::t( 'Timeline Stories', array( 'th' => 'Timeline Stories' ) ),
			'add_new'            => Gawao_Timeline_I18n::t( 'Add New Story', array( 'th' => 'เพิ่มเรื่องราวใหม่' ) ),
			'add_new_item'       => Gawao_Timeline_I18n::t( 'Add New Timeline Story', array( 'th' => 'เพิ่มเรื่องราวไทม์ไลน์ใหม่' ) ),
			'edit_item'          => Gawao_Timeline_I18n::t( 'Edit Timeline Story', array( 'th' => 'แก้ไขเรื่องราวไทม์ไลน์' ) ),
			'new_item'           => Gawao_Timeline_I18n::t( 'New Timeline Story', array( 'th' => 'เรื่องราวไทม์ไลน์ใหม่' ) ),
			'view_item'          => Gawao_Timeline_I18n::t( 'View Timeline Story', array( 'th' => 'ดูเรื่องราว' ) ),
			'search_items'       => Gawao_Timeline_I18n::t( 'Search Stories', array( 'th' => 'ค้นหาเรื่องราว' ) ),
			'not_found'          => Gawao_Timeline_I18n::t( 'No timeline stories found.', array( 'th' => 'ยังไม่มีเรื่องราวในไทม์ไลน์' ) ),
			'not_found_in_trash' => Gawao_Timeline_I18n::t( 'No timeline stories found in Trash.', array( 'th' => 'ไม่พบเรื่องราวในถังขยะ' ) ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $cpt_labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => true,
				'menu_position'       => 59,
				'menu_icon'           => 'dashicons-backup',
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'rewrite'             => false,
			)
		);

		$tax_labels = array(
			'name'              => Gawao_Timeline_I18n::t( 'Timeline Groups', array( 'th' => 'กลุ่มไทม์ไลน์' ) ),
			'singular_name'     => Gawao_Timeline_I18n::t( 'Timeline Group', array( 'th' => 'กลุ่มไทม์ไลน์' ) ),
			'search_items'      => Gawao_Timeline_I18n::t( 'Search Timeline Groups', array( 'th' => 'ค้นหากลุ่มไทม์ไลน์' ) ),
			'all_items'         => Gawao_Timeline_I18n::t( 'All Timeline Groups', array( 'th' => 'กลุ่มไทม์ไลน์ทั้งหมด' ) ),
			'parent_item'       => Gawao_Timeline_I18n::t( 'Parent Group', array( 'th' => 'กลุ่มหลัก' ) ),
			'parent_item_colon' => Gawao_Timeline_I18n::t( 'Parent Group:', array( 'th' => 'กลุ่มหลัก:' ) ),
			'edit_item'         => Gawao_Timeline_I18n::t( 'Edit Timeline Group', array( 'th' => 'แก้ไขกลุ่มไทม์ไลน์' ) ),
			'update_item'       => Gawao_Timeline_I18n::t( 'Update Timeline Group', array( 'th' => 'อัปเดตกลุ่มไทม์ไลน์' ) ),
			'add_new_item'      => Gawao_Timeline_I18n::t( 'Add New Timeline Group', array( 'th' => 'เพิ่มกลุ่มไทม์ไลน์ใหม่' ) ),
			'new_item_name'     => Gawao_Timeline_I18n::t( 'New Timeline Group Name', array( 'th' => 'ชื่อกลุ่มไทม์ไลน์ใหม่' ) ),
			'menu_name'         => Gawao_Timeline_I18n::t( 'Timeline Groups', array( 'th' => 'Timeline Groups' ) ),
		);

		register_taxonomy(
			self::TAXONOMY,
			array( self::POST_TYPE ),
			array(
				'labels'            => $tax_labels,
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);

		add_filter( 'parent_file', array( __CLASS__, 'keep_suite_parent_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'keep_suite_submenu_highlight' ) );
		add_action( 'all_admin_notices', array( __CLASS__, 'render_cpt_subnav_bar' ) );
		add_action( 'in_admin_footer', array( __CLASS__, 'render_cpt_credit_footer' ) );
	}

	/**
	 * Keep `Gawao Suite` expanded when managing timeline stories or groups.
	 *
	 * @param string $parent_file Current parent menu slug.
	 * @return string
	 */
	public static function keep_suite_parent_menu( $parent_file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ( self::POST_TYPE === $screen->post_type || self::TAXONOMY === $screen->taxonomy ) && class_exists( 'Gawao_Suite_Core' ) ) {
			return Gawao_Suite_Core::MENU_SLUG;
		}
		return $parent_file;
	}

	/**
	 * Highlight `Timeline` under `Gawao Suite` on CPT/taxonomy screens.
	 *
	 * @param string|null $submenu_file Current submenu slug.
	 * @return string|null
	 */
	public static function keep_suite_submenu_highlight( $submenu_file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ( self::POST_TYPE === $screen->post_type || self::TAXONOMY === $screen->taxonomy ) && class_exists( 'Gawao_Suite_Core' ) ) {
			return 'gawao-timeline';
		}
		return $submenu_file;
	}

	/**
	 * Render clean navigation bar on timeline CPT & taxonomy screens.
	 */
	public static function render_cpt_subnav_bar() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( self::POST_TYPE !== $screen->post_type && self::TAXONOMY !== $screen->taxonomy ) ) {
			return;
		}
		$hub_url  = admin_url( 'admin.php?page=gawao-timeline' );
		$list_url = admin_url( 'edit.php?post_type=' . self::POST_TYPE );
		$new_url  = admin_url( 'post-new.php?post_type=' . self::POST_TYPE );
		$grp_url  = admin_url( 'edit-tags.php?taxonomy=' . self::TAXONOMY . '&post_type=' . self::POST_TYPE );
		echo '<div style="margin:16px 20px 0 0;padding:10px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;display:flex;flex-wrap:wrap;align-items:center;gap:8px;">';
		echo '<a href="' . esc_url( $hub_url ) . '" class="button">&larr; Timeline Dashboard</a>';
		echo '<a href="' . esc_url( $list_url ) . '" class="button">All Stories</a>';
		echo '<a href="' . esc_url( $new_url ) . '" class="button button-primary">+ Add New Story</a>';
		echo '<a href="' . esc_url( $grp_url ) . '" class="button">Timeline Groups</a>';
		echo '</div>';
	}

	/**
	 * Render bottom-right Gawao credit footer on timeline CPT & taxonomy admin screens.
	 */
	public static function render_cpt_credit_footer() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( self::POST_TYPE !== $screen->post_type && self::TAXONOMY !== $screen->taxonomy ) ) {
			return;
		}
		if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}
		echo '<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin:0 0 8px;font-size:12.5px;color:#64748b;">';
		echo '<span>Gawao Timeline v' . esc_html( GAWAO_TIMELINE_VERSION ) . '</span>';
		echo '<span>&middot;</span>';
		echo '<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>';
		echo '</div>';
	}

	/**
	 * Allowed roadmap status keys and human labels.
	 *
	 * @return array<string, string>
	 */
	public static function get_status_choices() {
		return array(
			'none'        => Gawao_Timeline_I18n::t( 'None (Standard History / Story)', array( 'th' => 'ไม่แสดงสถานะ (ไทม์ไลน์ทั่วไป)' ) ),
			'completed'   => Gawao_Timeline_I18n::t( 'status_completed' ),
			'in_progress' => Gawao_Timeline_I18n::t( 'status_in_progress' ),
			'planned'     => Gawao_Timeline_I18n::t( 'status_planned' ),
		);
	}

	/**
	 * Register Story Settings Meta Box on `gawao_timeline_item`.
	 */
	public static function register_meta_boxes() {
		add_meta_box(
			'gawao_timeline_story_meta',
			Gawao_Timeline_I18n::t( 'Gawao Timeline — Story & Roadmap Settings', array( 'th' => 'ตั้งค่ารายละเอียดไทม์ไลน์ & Roadmap (Gawao Timeline)' ) ),
			array( __CLASS__, 'render_story_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Read all normalized story meta for a post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, string>
	 */
	public static function get_story_meta( $post_id ) {
		$status  = (string) get_post_meta( $post_id, '_gawao_tl_status', true );
		$choices = self::get_status_choices();
		if ( ! isset( $choices[ $status ] ) ) {
			$status = 'none';
		}

		$color = (string) get_post_meta( $post_id, '_gawao_tl_color', true );
		if ( '' !== $color && ! preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $color ) ) {
			$color = '';
		}

		return array(
			'label'      => (string) get_post_meta( $post_id, '_gawao_tl_label', true ),
			'sort_date'  => (string) get_post_meta( $post_id, '_gawao_tl_sort_date', true ),
			'year_badge' => (string) get_post_meta( $post_id, '_gawao_tl_year_badge', true ),
			'status'     => $status,
			'icon'       => Gawao_Timeline_Icons::sanitize_key( (string) get_post_meta( $post_id, '_gawao_tl_icon', true ) ),
			'color'      => $color,
			'cta_text'   => (string) get_post_meta( $post_id, '_gawao_tl_cta_text', true ),
			'cta_url'    => (string) get_post_meta( $post_id, '_gawao_tl_cta_url', true ),
			'video_url'  => (string) get_post_meta( $post_id, '_gawao_tl_video_url', true ),
		);
	}

	/**
	 * Render rich Story Meta Box UI.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_story_meta_box( $post ) {
		wp_nonce_field( 'gawao_tl_save_meta', 'gawao_tl_meta_nonce' );
		$meta    = self::get_story_meta( $post->ID );
		$icons   = Gawao_Timeline_Icons::get_choices();
		$st_list = self::get_status_choices();
		?>
		<div class="gtl-metabox">
			<div class="gtl-meta-grid">
				<div class="gtl-meta-field">
					<label for="gawao_tl_label">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'Display Date / Custom Label', array( 'th' => 'ป้ายวันที่แสดงผล / หัวข้อย่อย' ) ) ); ?></strong>
					</label>
					<input type="text" id="gawao_tl_label" name="_gawao_tl_label" value="<?php echo esc_attr( $meta['label'] ); ?>" placeholder="e.g. 17 Dec 2026, Q1 2027, Step 01, Phase 2" />
					<span class="gtl-meta-hint"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Shown above the story title (supports dates, quarters, versions, or steps).', array( 'th' => 'แสดงเหนือหัวข้อเรื่อง เช่น 17 ธ.ค. 2026, Q1 2027, Step 01, v2.0' ) ) ); ?></span>
				</div>

				<div class="gtl-meta-field">
					<label for="gawao_tl_sort_date">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'Chronological Sort Key (YYYY-MM-DD or Number)', array( 'th' => 'คีย์เรียงลำดับเวลา (YYYY-MM-DD หรือตัวเลข)' ) ) ); ?></strong>
					</label>
					<input type="text" id="gawao_tl_sort_date" name="_gawao_tl_sort_date" value="<?php echo esc_attr( $meta['sort_date'] ); ?>" placeholder="e.g. 2026-12-17 or 0010" />
					<span class="gtl-meta-hint"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Used for accurate ASC/DESC ordering. Defaults to publish date if empty.', array( 'th' => 'ใช้เรียงลำดับก่อน-หลังอย่างแม่นยำ (หากเว้นว่างจะใช้วันที่เผยแพร่)' ) ) ); ?></span>
				</div>

				<div class="gtl-meta-field">
					<label for="gawao_tl_year_badge">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'Milestone / Year Group Heading', array( 'th' => 'ป้ายหมุดหมาย / ปี (Sticky Quick-Jump)' ) ) ); ?></strong>
					</label>
					<input type="text" id="gawao_tl_year_badge" name="_gawao_tl_year_badge" value="<?php echo esc_attr( $meta['year_badge'] ); ?>" placeholder="e.g. 2026, 2027, Phase 1" />
					<span class="gtl-meta-hint"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Creates a milestone anchor & appears in the Sticky Quick-Jump Bar.', array( 'th' => 'ใช้สร้างหมุดแบ่งช่วงปี/เฟส และแสดงในแถบกระโดดข้าม (Quick-Jump Bar)' ) ) ); ?></span>
				</div>

				<div class="gtl-meta-field">
					<label for="gawao_tl_status">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'Roadmap Status Pill', array( 'th' => 'ป้ายสถานะ Roadmap' ) ) ); ?></strong>
					</label>
					<select id="gawao_tl_status" name="_gawao_tl_status">
						<?php foreach ( $st_list as $st_key => $st_label ) : ?>
							<option value="<?php echo esc_attr( $st_key ); ?>" <?php selected( $meta['status'], $st_key ); ?>>
								<?php echo esc_html( $st_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="gtl-meta-hint"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Enables live frontend filtering by Completed / In Progress / Planned.', array( 'th' => 'แสดงป้ายสถานะสีสวยคมชัด พร้อมรองรับการกดกรองสถานะบนหน้าเว็บทันที' ) ) ); ?></span>
				</div>
			</div>

			<div class="gtl-meta-section">
				<label class="gtl-meta-block-label">
					<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'Marker SVG Icon (Zero-CDN Built-in)', array( 'th' => 'ไอคอนหมุดไทม์ไลน์ (Inline SVG ความเร็วสูง ไม่พึ่ง FontAwesome)' ) ) ); ?></strong>
				</label>
				<div class="gtl-icon-picker" id="gtl-icon-picker">
					<?php foreach ( $icons as $icon_key => $icon_label ) : ?>
						<label class="gtl-icon-option <?php echo $meta['icon'] === $icon_key ? 'is-selected' : ''; ?>">
							<input type="radio" name="_gawao_tl_icon" value="<?php echo esc_attr( $icon_key ); ?>" <?php checked( $meta['icon'], $icon_key ); ?> />
							<span class="gtl-icon-preview">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static sanitized SVG from Gawao_Timeline_Icons.
								echo Gawao_Timeline_Icons::get_svg( $icon_key, 18 );
								?>
							</span>
							<span class="gtl-icon-name"><?php echo esc_html( ucfirst( $icon_key ) ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="gtl-meta-grid gtl-meta-grid--3">
				<div class="gtl-meta-field">
					<label for="gawao_tl_color">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'Custom Accent Color (Optional)', array( 'th' => 'สีประจำรายการนี้ (ไม่บังคับ)' ) ) ); ?></strong>
					</label>
					<div class="gtl-color-row">
						<input type="text" id="gawao_tl_color" name="_gawao_tl_color" value="<?php echo esc_attr( $meta['color'] ); ?>" placeholder="#1a73e8 (leave blank for default)" />
						<input type="color" id="gawao_tl_color_picker" value="<?php echo esc_attr( '' !== $meta['color'] ? $meta['color'] : '#1a73e8' ); ?>" aria-label="Color Picker" />
					</div>
				</div>

				<div class="gtl-meta-field">
					<label for="gawao_tl_cta_text">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'CTA Button Label (Optional)', array( 'th' => 'ข้อความปุ่มลิงก์ (ไม่บังคับ)' ) ) ); ?></strong>
					</label>
					<input type="text" id="gawao_tl_cta_text" name="_gawao_tl_cta_text" value="<?php echo esc_attr( $meta['cta_text'] ); ?>" placeholder="e.g. View Release Notes" />
				</div>

				<div class="gtl-meta-field">
					<label for="gawao_tl_cta_url">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'CTA Button URL (Optional)', array( 'th' => 'URL ปุ่มลิงก์ (ไม่บังคับ)' ) ) ); ?></strong>
					</label>
					<input type="url" id="gawao_tl_cta_url" name="_gawao_tl_cta_url" value="<?php echo esc_attr( $meta['cta_url'] ); ?>" placeholder="https://..." />
				</div>
			</div>

			<div class="gtl-meta-section">
				<div class="gtl-meta-field">
					<label for="gawao_tl_video_url">
						<strong><?php echo esc_html( Gawao_Timeline_I18n::t( 'YouTube Video URL — Zero-Bloat Lite Embed (Optional)', array( 'th' => 'ลิงก์วิดีโอ YouTube — โหลดเฉพาะภาพปกคลิกแล้วค่อยเล่น (ไม่บังคับ)' ) ) ); ?></strong>
					</label>
					<input type="url" id="gawao_tl_video_url" name="_gawao_tl_video_url" value="<?php echo esc_attr( $meta['video_url'] ); ?>" placeholder="https://www.youtube.com/watch?v=..." />
					<span class="gtl-meta-hint"><?php echo esc_html( Gawao_Timeline_I18n::t( 'Renders a fast zero-iframe preview card that loads the player only when clicked.', array( 'th' => 'แสดงการ์ดปก YouTube น้ำหนักเบา ไม่ดึง iframe หนักหน้าเว็บจนกว่าผู้ใช้จะคลิกเล่น' ) ) ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save Story Meta Box fields securely.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save_story_meta( $post_id, $post ) {
		if ( ! isset( $_POST['gawao_tl_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_tl_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gawao_tl_save_meta' ) ) {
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

		$label      = isset( $_POST['_gawao_tl_label'] ) ? sanitize_text_field( wp_unslash( $_POST['_gawao_tl_label'] ) ) : '';
		$sort_date  = isset( $_POST['_gawao_tl_sort_date'] ) ? sanitize_text_field( wp_unslash( $_POST['_gawao_tl_sort_date'] ) ) : '';
		$year_badge = isset( $_POST['_gawao_tl_year_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['_gawao_tl_year_badge'] ) ) : '';
		$status     = isset( $_POST['_gawao_tl_status'] ) ? sanitize_key( wp_unslash( $_POST['_gawao_tl_status'] ) ) : 'none';
		$icon       = isset( $_POST['_gawao_tl_icon'] ) ? Gawao_Timeline_Icons::sanitize_key( wp_unslash( $_POST['_gawao_tl_icon'] ) ) : 'dot';
		$raw_color  = isset( $_POST['_gawao_tl_color'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['_gawao_tl_color'] ) ) ) : '';
		$color      = ( '' !== $raw_color && sanitize_hex_color( $raw_color ) ) ? sanitize_hex_color( $raw_color ) : '';
		$cta_text   = isset( $_POST['_gawao_tl_cta_text'] ) ? sanitize_text_field( wp_unslash( $_POST['_gawao_tl_cta_text'] ) ) : '';
		$cta_url    = isset( $_POST['_gawao_tl_cta_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['_gawao_tl_cta_url'] ) ) ) : '';
		$video_url  = isset( $_POST['_gawao_tl_video_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['_gawao_tl_video_url'] ) ) ) : '';

		$valid_statuses = self::get_status_choices();
		if ( ! isset( $valid_statuses[ $status ] ) ) {
			$status = 'none';
		}

		if ( '' === $sort_date ) {
			$sort_date = ! empty( $post->post_date ) && '0000-00-00 00:00:00' !== $post->post_date
				? substr( $post->post_date, 0, 10 )
				: gmdate( 'Y-m-d' );
		}

		update_post_meta( $post_id, '_gawao_tl_label', $label );
		update_post_meta( $post_id, '_gawao_tl_sort_date', $sort_date );
		update_post_meta( $post_id, '_gawao_tl_year_badge', $year_badge );
		update_post_meta( $post_id, '_gawao_tl_status', $status );
		update_post_meta( $post_id, '_gawao_tl_icon', $icon );
		update_post_meta( $post_id, '_gawao_tl_color', $color );
		update_post_meta( $post_id, '_gawao_tl_cta_text', $cta_text );
		update_post_meta( $post_id, '_gawao_tl_cta_url', $cta_url );
		update_post_meta( $post_id, '_gawao_tl_video_url', $video_url );
	}

	/**
	 * Customize wp-admin columns for `gawao_timeline_item`.
	 *
	 * @param array $columns Default columns.
	 * @return array
	 */
	public static function filter_admin_columns( $columns ) {
		$new = array();
		if ( isset( $columns['cb'] ) ) {
			$new['cb'] = $columns['cb'];
		}
		$new['gtl_icon']       = '';
		$new['title']          = isset( $columns['title'] ) ? $columns['title'] : 'Title';
		$new['gtl_label']      = Gawao_Timeline_I18n::t( 'Display Label', array( 'th' => 'ป้ายวันที่/หัวข้อ' ) );
		$new['gtl_year_badge'] = Gawao_Timeline_I18n::t( 'Milestone', array( 'th' => 'หมุดปี/เฟส' ) );
		$new['gtl_status']     = Gawao_Timeline_I18n::t( 'Status', array( 'th' => 'สถานะ' ) );
		$new['gtl_sort_date']  = Gawao_Timeline_I18n::t( 'Sort Key', array( 'th' => 'คีย์เรียงลำดับ' ) );
		if ( isset( $columns[ 'taxonomy-' . self::TAXONOMY ] ) ) {
			$new[ 'taxonomy-' . self::TAXONOMY ] = $columns[ 'taxonomy-' . self::TAXONOMY ];
		}
		if ( isset( $columns['date'] ) ) {
			$new['date'] = $columns['date'];
		}
		return $new;
	}

	/**
	 * Render custom column values on the Stories list screen.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function render_admin_column( $column, $post_id ) {
		$meta = self::get_story_meta( $post_id );

		switch ( $column ) {
			case 'gtl_icon':
				$accent = '' !== $meta['color'] ? $meta['color'] : '#1a73e8';
				printf(
					'<span class="gtl-col-icon" style="color:%s;background:%s18;">%s</span>',
					esc_attr( $accent ),
					esc_attr( $accent ),
					Gawao_Timeline_Icons::get_svg( $meta['icon'], 16 ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				);
				break;

			case 'gtl_label':
				echo '' !== $meta['label']
					? '<strong>' . esc_html( $meta['label'] ) . '</strong>'
					: '<span style="color:#94a3b8;">—</span>';
				break;

			case 'gtl_year_badge':
				echo '' !== $meta['year_badge']
					? '<span class="gtl-col-pill">' . esc_html( $meta['year_badge'] ) . '</span>'
					: '<span style="color:#94a3b8;">—</span>';
				break;

			case 'gtl_status':
				if ( 'none' === $meta['status'] ) {
					echo '<span style="color:#94a3b8;">—</span>';
				} else {
					$labels = self::get_status_choices();
					$text   = isset( $labels[ $meta['status'] ] ) ? $labels[ $meta['status'] ] : $meta['status'];
					printf(
						'<span class="gtl-col-status gtl-col-status--%s">%s</span>',
						esc_attr( $meta['status'] ),
						esc_html( $text )
					);
				}
				break;

			case 'gtl_sort_date':
				echo '<code>' . esc_html( '' !== $meta['sort_date'] ? $meta['sort_date'] : get_the_date( 'Y-m-d', $post_id ) ) . '</code>';
				break;
		}
	}

	/**
	 * Register sortable admin columns.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public static function sortable_columns( $columns ) {
		$columns['gtl_sort_date'] = 'gtl_sort_date';
		return $columns;
	}

	/**
	 * Support sorting by `_gawao_tl_sort_date` in wp-admin list table.
	 *
	 * @param WP_Query $query Current query.
	 */
	public static function handle_admin_sorting( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( self::POST_TYPE === $query->get( 'post_type' ) && 'gtl_sort_date' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_gawao_tl_sort_date' );
			$query->set( 'orderby', 'meta_value' );
		}
	}
}
