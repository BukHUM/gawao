<?php
/**
 * Gawao Link Page — Custom Post Type (`gawao_link`), Taxonomy (`gawao_link_cat`),
 * Editor Meta Box & Custom List Table Columns.
 *
 * @package Gawao_Link_Page
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Link_CPT {

	const POST_TYPE = 'gawao_link';
	const TAXONOMY  = 'gawao_link_cat';

	/**
	 * Allowed `rel` token values.
	 *
	 * @var string[]
	 */
	const ALLOWED_REL = array( 'nofollow', 'sponsored', 'ugc' );

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type_and_taxonomy' ), 8 );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'register_meta_boxes' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta_box' ), 10, 2 );
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'filter_columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
			add_filter( 'views_edit-' . self::POST_TYPE, array( __CLASS__, 'render_list_table_banner' ) );
			add_filter( 'enter_title_here', array( __CLASS__, 'filter_title_placeholder' ), 10, 2 );
		}
	}

	/**
	 * Register CPT `gawao_link` and taxonomy `gawao_link_cat`.
	 */
	public static function register_post_type_and_taxonomy() {
		$labels = array(
			'name'               => _x( 'Gawao Links', 'post type general name', 'gawao-links' ),
			'singular_name'      => _x( 'Link', 'post type singular name', 'gawao-links' ),
			'menu_name'          => __( 'Gawao Links', 'gawao-links' ),
			'name_admin_bar'     => __( 'Gawao Link', 'gawao-links' ),
			'add_new'            => __( 'Add New Link', 'gawao-links' ),
			'add_new_item'       => __( 'Add New Link', 'gawao-links' ),
			'new_item'           => __( 'New Link', 'gawao-links' ),
			'edit_item'          => __( 'Edit Link', 'gawao-links' ),
			'view_item'          => __( 'View Link', 'gawao-links' ),
			'all_items'          => __( 'All Links', 'gawao-links' ),
			'search_items'       => __( 'Search Links', 'gawao-links' ),
			'not_found'          => __( 'No links found.', 'gawao-links' ),
			'not_found_in_trash' => __( 'No links found in Trash.', 'gawao-links' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => false,
				'menu_position'       => 59,
				'menu_icon'           => 'dashicons-admin-links',
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'hierarchical'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
			)
		);

		$tax_labels = array(
			'name'              => _x( 'Link Categories', 'taxonomy general name', 'gawao-links' ),
			'singular_name'     => _x( 'Link Category', 'taxonomy singular name', 'gawao-links' ),
			'search_items'      => __( 'Search Link Categories', 'gawao-links' ),
			'all_items'         => __( 'All Link Categories', 'gawao-links' ),
			'parent_item'       => __( 'Parent Category', 'gawao-links' ),
			'parent_item_colon' => __( 'Parent Category:', 'gawao-links' ),
			'edit_item'         => __( 'Edit Link Category', 'gawao-links' ),
			'update_item'       => __( 'Update Link Category', 'gawao-links' ),
			'add_new_item'      => __( 'Add New Link Category', 'gawao-links' ),
			'new_item_name'     => __( 'New Link Category Name', 'gawao-links' ),
			'menu_name'         => __( 'Categories', 'gawao-links' ),
		);

		register_taxonomy(
			self::TAXONOMY,
			array( self::POST_TYPE ),
			array(
				'hierarchical'      => true,
				'labels'            => $tax_labels,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => false,
				'show_tagcloud'     => false,
				'show_in_rest'      => true,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);

		add_filter( 'parent_file', array( __CLASS__, 'keep_suite_parent_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'keep_suite_submenu_highlight' ) );
		add_action( 'all_admin_notices', array( __CLASS__, 'render_cpt_subnav_bar' ) );
		add_action( 'in_admin_footer', array( __CLASS__, 'render_cpt_credit_footer' ) );
	}

	/**
	 * Keep `Gawao Suite` expanded when managing `gawao_link` posts or `gawao_link_cat` terms.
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
	 * Highlight `Link Page` under `Gawao Suite` on CPT/taxonomy screens.
	 *
	 * @param string|null $submenu_file Current submenu slug.
	 * @return string|null
	 */
	public static function keep_suite_submenu_highlight( $submenu_file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ( self::POST_TYPE === $screen->post_type || self::TAXONOMY === $screen->taxonomy ) && class_exists( 'Gawao_Suite_Core' ) ) {
			return 'gawao-link-page';
		}
		return $submenu_file;
	}

	/**
	 * Render clean navigation bar on `gawao_link` & `gawao_link_cat` admin screens.
	 */
	public static function render_cpt_subnav_bar() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( self::POST_TYPE !== $screen->post_type && self::TAXONOMY !== $screen->taxonomy ) ) {
			return;
		}
		$hub_url  = admin_url( 'admin.php?page=gawao-link-page' );
		$list_url = admin_url( 'edit.php?post_type=' . self::POST_TYPE );
		$new_url  = admin_url( 'post-new.php?post_type=' . self::POST_TYPE );
		$cat_url  = admin_url( 'edit-tags.php?taxonomy=' . self::TAXONOMY . '&post_type=' . self::POST_TYPE );
		echo '<div style="margin:16px 20px 0 0;padding:10px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;display:flex;flex-wrap:wrap;align-items:center;gap:8px;">';
		echo '<a href="' . esc_url( $hub_url ) . '" class="button">&larr; Link Page Dashboard</a>';
		echo '<a href="' . esc_url( $list_url ) . '" class="button">All Links</a>';
		echo '<a href="' . esc_url( $new_url ) . '" class="button button-primary">+ Add New Link</a>';
		echo '<a href="' . esc_url( $cat_url ) . '" class="button">Link Categories</a>';
		echo '</div>';
	}

	/**
	 * Render bottom-right Gawao credit footer on `gawao_link` & `gawao_link_cat` admin screens.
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
		echo '<span>Gawao Link Page v' . esc_html( GAWAO_LINK_PAGE_VERSION ) . '</span>';
		echo '<span>&middot;</span>';
		echo '<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>';
		echo '</div>';
	}

	/**
	 * Customize title placeholder for `gawao_link`.
	 *
	 * @param string  $text Placeholder.
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	public static function filter_title_placeholder( $text, $post ) {
		if ( $post instanceof WP_Post && self::POST_TYPE === $post->post_type ) {
			return Gawao_Link_I18n::get_lang() === 'th'
				? 'ชื่อเว็บไซต์ / เครื่องมือ (หรือกดดึงข้อมูลจาก URL ด้านล่างอัตโนมัติ)'
				: 'Link / Resource Title (or auto-fetch from URL below)';
		}
		return $text;
	}

	/**
	 * Register structured Link Details & Preview meta box.
	 */
	public static function register_meta_boxes() {
		add_meta_box(
			'gawao_link_details_box',
			'Gawao Link — URL, Auto-Preview, Shortlink & SEO Attributes',
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Read all normalized meta fields for a `gawao_link` post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function get_link_meta( $post_id ) {
		$raw_rel = get_post_meta( $post_id, '_gawao_link_rel', true );
		if ( is_string( $raw_rel ) && '' !== $raw_rel ) {
			$raw_rel = preg_split( '/[\s,]+/', $raw_rel, -1, PREG_SPLIT_NO_EMPTY );
		}
		if ( ! is_array( $raw_rel ) ) {
			$raw_rel = array();
		}
		$rel = array_values( array_intersect( self::ALLOWED_REL, $raw_rel ) );

		$new_tab = get_post_meta( $post_id, '_gawao_link_new_tab', true );
		if ( '' === $new_tab ) {
			$new_tab = '1';
		}

		$featured = get_post_meta( $post_id, '_gawao_link_featured', true );
		$featured = ( '1' === (string) $featured ) ? '1' : '0';

		$http_status = get_post_meta( $post_id, '_gawao_link_http_status', true );
		if ( ! is_array( $http_status ) ) {
			$code        = is_numeric( $http_status ) ? (int) $http_status : 0;
			$http_status = array(
				'code'       => $code,
				'checked_at' => (int) get_post_meta( $post_id, '_gawao_link_http_checked_ts', true ),
				'broken'     => $code >= 400,
				'error'      => '',
			);
		}

		$image = (string) get_post_meta( $post_id, '_gawao_link_image', true );
		if ( '' === $image ) {
			$thumb_id = get_post_thumbnail_id( $post_id );
			if ( $thumb_id ) {
				$thumb_url = wp_get_attachment_image_url( $thumb_id, 'large' );
				if ( $thumb_url ) {
					$image = $thumb_url;
				}
			}
		}

		return array(
			'url'               => (string) get_post_meta( $post_id, '_gawao_link_url', true ),
			'screenshot_target' => (string) get_post_meta( $post_id, '_gawao_link_screenshot_target', true ),
			'desc'              => (string) get_post_meta( $post_id, '_gawao_link_desc', true ),
			'image'             => $image,
			'favicon'           => (string) get_post_meta( $post_id, '_gawao_link_favicon', true ),
			'badge'             => (string) get_post_meta( $post_id, '_gawao_link_badge', true ),
			'cta'               => (string) get_post_meta( $post_id, '_gawao_link_cta', true ),
			'slug'              => (string) get_post_meta( $post_id, '_gawao_link_slug', true ),
			'rel'               => $rel,
			'new_tab'           => ( '0' === (string) $new_tab ) ? '0' : '1',
			'featured'          => $featured,
			'http_status'       => $http_status,
		);
	}

	/**
	 * Render the `gawao_link` editor meta box.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'gawao_link_save_meta', 'gawao_link_meta_nonce' );

		$meta       = self::get_link_meta( $post->ID );
		$stats      = Gawao_Link_Tracker::get_click_stats( $post->ID );
		$shortlink  = '' !== $meta['slug'] ? Gawao_Link_Tracker::get_shortlink_url( $meta['slug'] ) : '';
		$http_code  = isset( $meta['http_status']['code'] ) ? (int) $meta['http_status']['code'] : 0;
		$checked_at = isset( $meta['http_status']['checked_at'] ) ? (int) $meta['http_status']['checked_at'] : 0;
		?>
		<div class="gawao-link-metabox">
			<div class="glp-mb-grid">
				<div class="glp-mb-main">
					<div class="glp-field-row">
						<label class="glp-label" for="gawao_link_url">
							<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'URL ปลายทาง (Destination URL) *' : 'Destination URL *' ); ?>
						</label>
						<div class="glp-input-action">
							<input
								type="url"
								id="gawao_link_url"
								name="_gawao_link_url"
								class="glp-input"
								value="<?php echo esc_attr( $meta['url'] ); ?>"
								placeholder="https://example.com"
								required
							/>
							<button
								type="button"
								id="glp-fetch-meta-btn"
								class="button button-primary glp-btn-primary"
								data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>"
							>
								<span class="dashicons dashicons-camera-alt"></span>
								<span><?php echo esc_html( Gawao_Link_I18n::t( 'fetch_btn' ) ); ?></span>
							</button>
						</div>
						<p class="glp-help">
							<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'วางลิงก์ปลายทางแล้วกดปุ่มเพื่อดึงชื่อเว็บ คำอธิบาย Favicon และสร้างภาพตัวอย่าง WebP (640x400) เก็บในเซิร์ฟเวอร์อัตโนมัติ' : 'Paste the target URL and click Auto-Fetch to populate Title, Description, Favicon, and save a local 640x400 WebP preview.' ); ?>
						</p>
						<div id="glp-fetch-status" class="glp-status-msg" aria-live="polite"></div>
					</div>

					<div class="glp-field-row">
						<label class="glp-label" for="gawao_link_screenshot_target">
							<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'URL สำหรับจับภาพหน้าจอ (กรณีลิงก์ด้านบนเป็น Affiliate Redirect)' : 'Clean Screenshot Target URL (Optional — for Affiliate Redirect Links)' ); ?>
						</label>
						<input
							type="url"
							id="gawao_link_screenshot_target"
							name="_gawao_link_screenshot_target"
							class="glp-input"
							value="<?php echo esc_attr( $meta['screenshot_target'] ); ?>"
							placeholder="https://clean-landing-page.com"
						/>
					</div>

					<div class="glp-field-row">
						<label class="glp-label" for="gawao_link_desc">
							<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'คำอธิบายสั้น (Short Description)' : 'Short Description' ); ?>
						</label>
						<textarea
							id="gawao_link_desc"
							name="_gawao_link_desc"
							class="glp-textarea"
							rows="3"
							placeholder="<?php echo esc_attr( Gawao_Link_I18n::get_lang() === 'th' ? 'สรุปจุดเด่นของเว็บไซต์หรือเครื่องมือนี้...' : 'Concise summary of this website, tool, or resource...' ); ?>"
						><?php echo esc_textarea( $meta['desc'] ); ?></textarea>
					</div>

					<div class="glp-two-cols">
						<div class="glp-field-row">
							<label class="glp-label" for="gawao_link_badge">
								<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ป้ายกำกับเด่น (Badge)' : 'Highlight Badge' ); ?>
							</label>
							<input
								type="text"
								id="gawao_link_badge"
								name="_gawao_link_badge"
								class="glp-input"
								maxlength="40"
								value="<?php echo esc_attr( $meta['badge'] ); ?>"
								placeholder="Recommended / Free / Hot / 20% Off"
							/>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="gawao_link_cta">
								<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ข้อความปุ่มกด (CTA Label)' : 'Custom CTA Label' ); ?>
							</label>
							<input
								type="text"
								id="gawao_link_cta"
								name="_gawao_link_cta"
								class="glp-input"
								maxlength="50"
								value="<?php echo esc_attr( $meta['cta'] ); ?>"
								placeholder="<?php echo esc_attr( Gawao_Link_I18n::t( 'default_cta' ) ); ?>"
							/>
						</div>
					</div>

					<div class="glp-field-row">
						<label class="glp-label" for="gawao_link_slug">
							<?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ลิงก์ย่อสวยงาม (Pretty Shortlink Slug: /go/<slug>)' : 'Pretty Redirect Slug (/go/<slug>)' ); ?>
						</label>
						<div class="glp-slug-wrap">
							<span class="glp-slug-prefix"><?php echo esc_html( home_url( '/go/' ) ); ?></span>
							<input
								type="text"
								id="gawao_link_slug"
								name="_gawao_link_slug"
								class="glp-input"
								value="<?php echo esc_attr( $meta['slug'] ); ?>"
								placeholder="canva-pro"
							/>
							<?php if ( '' !== $shortlink ) : ?>
								<button type="button" class="button glp-copy-btn" data-copy="<?php echo esc_attr( $shortlink ); ?>">
									<span class="dashicons dashicons-clipboard"></span>
									<span><?php echo esc_html( Gawao_Link_I18n::t( 'copy' ) ); ?></span>
								</button>
							<?php endif; ?>
						</div>
						<p class="glp-help">
							<?php
							echo esc_html(
								Gawao_Link_I18n::get_lang() === 'th'
									? 'รองรับทั้ง /go/<slug> และลิงก์สำรอง ?gawao_go=<slug> ทันทีโดยไม่ต้องรอ Flush Permalink'
									: 'Supports both /go/<slug> (302 redirect) and instant fallback ?gawao_go=<slug> even before permalink flush.'
							);
							?>
						</p>
					</div>

					<div class="glp-two-cols">
						<div class="glp-field-row">
							<span class="glp-label">SEO Link Attributes (<code>rel</code>)</span>
							<div class="glp-checkbox-group">
								<?php foreach ( self::ALLOWED_REL as $token ) : ?>
									<label class="glp-check-pill">
										<input
											type="checkbox"
											name="_gawao_link_rel[]"
											value="<?php echo esc_attr( $token ); ?>"
											<?php checked( in_array( $token, $meta['rel'], true ) ); ?>
										/>
										<span><code><?php echo esc_html( $token ); ?></code></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="glp-field-row">
							<span class="glp-label"><?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ตัวเลือกการแสดงผล' : 'Display & Target Options' ); ?></span>
							<div class="glp-checkbox-group">
								<label class="glp-check-pill">
									<input type="checkbox" name="_gawao_link_new_tab" value="1" <?php checked( '1', $meta['new_tab'] ); ?> />
									<span><?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'เปิดแท็บใหม่ (_blank)' : 'Open in new tab' ); ?></span>
								</label>
								<label class="glp-check-pill">
									<input type="checkbox" name="_gawao_link_featured" value="1" <?php checked( '1', $meta['featured'] ); ?> />
									<span><?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ปักหมุดแนะนำ (Featured)' : 'Featured Link' ); ?></span>
								</label>
							</div>
						</div>
					</div>
				</div>

				<div class="glp-mb-side">
					<div class="glp-preview-card">
						<div class="glp-preview-header">
							<strong><?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ภาพตัวอย่างเว็บไซต์ (WebP 640×400)' : 'Website Preview (WebP 640×400)' ); ?></strong>
						</div>
						<div class="glp-preview-frame" id="glp-preview-frame">
							<?php if ( '' !== $meta['image'] ) : ?>
								<img id="glp-preview-img" src="<?php echo esc_url( $meta['image'] ); ?>" alt="" />
							<?php else : ?>
								<img id="glp-preview-img" src="" alt="" style="display:none;" />
								<div id="glp-preview-empty" class="glp-preview-empty">
									<span class="dashicons dashicons-format-image"></span>
									<span><?php echo esc_html( Gawao_Link_I18n::get_lang() === 'th' ? 'ยังไม่มีภาพตัวอย่าง' : 'No preview image yet' ); ?></span>
								</div>
							<?php endif; ?>
						</div>

						<div class="glp-field-row" style="margin-top:10px;">
							<label class="glp-label" for="gawao_link_image">Image URL</label>
							<div class="glp-input-action">
								<input
									type="url"
									id="gawao_link_image"
									name="_gawao_link_image"
									class="glp-input"
									value="<?php echo esc_attr( $meta['image'] ); ?>"
									placeholder="https://..."
								/>
								<button type="button" class="button glp-media-pick-btn" data-target="#gawao_link_image" data-preview="#glp-preview-img">
									<span class="dashicons dashicons-admin-media"></span>
								</button>
							</div>
						</div>

						<div class="glp-field-row">
							<label class="glp-label" for="gawao_link_favicon">Favicon URL</label>
							<div class="glp-favicon-row">
								<img
									id="glp-favicon-preview"
									src="<?php echo '' !== $meta['favicon'] ? esc_url( $meta['favicon'] ) : ''; ?>"
									alt=""
									class="glp-favicon-thumb"
									style="<?php echo '' !== $meta['favicon'] ? '' : 'display:none;'; ?>"
								/>
								<input
									type="url"
									id="gawao_link_favicon"
									name="_gawao_link_favicon"
									class="glp-input"
									value="<?php echo esc_attr( $meta['favicon'] ); ?>"
									placeholder="https://.../favicon.ico"
								/>
							</div>
						</div>

						<div class="glp-mini-stats">
							<div>
								<span class="glp-mini-k">7d / 30d / Total</span>
								<strong class="glp-mini-v">
									<?php echo esc_html( number_format_i18n( $stats['d7'] ) . ' / ' . number_format_i18n( $stats['d30'] ) . ' / ' . number_format_i18n( $stats['total'] ) ); ?>
								</strong>
							</div>
							<div>
								<span class="glp-mini-k">HTTP Status</span>
								<strong class="glp-mini-v">
									<?php
									if ( $http_code >= 200 && $http_code < 400 ) {
										echo '<span class="glp-health-pill is-ok">' . esc_html( (string) $http_code ) . ' OK</span>';
									} elseif ( $http_code >= 400 ) {
										echo '<span class="glp-health-pill is-broken">' . esc_html( (string) $http_code ) . ' Error</span>';
									} else {
										echo '<span class="glp-health-pill is-unknown">Unchecked</span>';
									}
									?>
								</strong>
							</div>
							<?php if ( $checked_at > 0 ) : ?>
								<div class="glp-mini-checked">
									<?php
									echo esc_html(
										sprintf(
											'Checked %s ago',
											human_time_diff( $checked_at, time() )
										)
									);
									?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save meta box fields on `save_post_gawao_link`.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save_meta_box( $post_id, $post ) {
		if ( ! isset( $_POST['gawao_link_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_link_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gawao_link_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! ( $post instanceof WP_Post ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$url = isset( $_POST['_gawao_link_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['_gawao_link_url'] ) ) ) : '';
		if ( '' !== $url && ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . ltrim( $url, '/' );
		}
		$url = '' !== $url ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
		update_post_meta( $post_id, '_gawao_link_url', $url );

		$shot_target = isset( $_POST['_gawao_link_screenshot_target'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['_gawao_link_screenshot_target'] ) ) ) : '';
		if ( '' !== $shot_target && ! preg_match( '#^https?://#i', $shot_target ) ) {
			$shot_target = 'https://' . ltrim( $shot_target, '/' );
		}
		$shot_target = '' !== $shot_target ? esc_url_raw( $shot_target, array( 'http', 'https' ) ) : '';
		update_post_meta( $post_id, '_gawao_link_screenshot_target', $shot_target );

		$desc = isset( $_POST['_gawao_link_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_gawao_link_desc'] ) ) : '';
		update_post_meta( $post_id, '_gawao_link_desc', $desc );

		$image = isset( $_POST['_gawao_link_image'] ) ? esc_url_raw( trim( wp_unslash( $_POST['_gawao_link_image'] ) ), array( 'http', 'https' ) ) : '';
		update_post_meta( $post_id, '_gawao_link_image', $image );

		$favicon = isset( $_POST['_gawao_link_favicon'] ) ? esc_url_raw( trim( wp_unslash( $_POST['_gawao_link_favicon'] ) ), array( 'http', 'https' ) ) : '';
		update_post_meta( $post_id, '_gawao_link_favicon', $favicon );

		$badge = isset( $_POST['_gawao_link_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['_gawao_link_badge'] ) ) : '';
		update_post_meta( $post_id, '_gawao_link_badge', mb_substr( $badge, 0, 40 ) );

		$cta = isset( $_POST['_gawao_link_cta'] ) ? sanitize_text_field( wp_unslash( $_POST['_gawao_link_cta'] ) ) : '';
		update_post_meta( $post_id, '_gawao_link_cta', mb_substr( $cta, 0, 50 ) );

		$raw_slug = isset( $_POST['_gawao_link_slug'] ) ? sanitize_title( wp_unslash( $_POST['_gawao_link_slug'] ) ) : '';
		if ( '' !== $raw_slug ) {
			$raw_slug = self::ensure_unique_slug( $raw_slug, $post_id );
		}
		update_post_meta( $post_id, '_gawao_link_slug', $raw_slug );

		$rel_input = isset( $_POST['_gawao_link_rel'] ) && is_array( $_POST['_gawao_link_rel'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['_gawao_link_rel'] ) )
			: array();
		$rel_clean = array_values( array_intersect( self::ALLOWED_REL, $rel_input ) );
		update_post_meta( $post_id, '_gawao_link_rel', $rel_clean );

		$new_tab  = isset( $_POST['_gawao_link_new_tab'] ) ? '1' : '0';
		$featured = isset( $_POST['_gawao_link_featured'] ) ? '1' : '0';
		update_post_meta( $post_id, '_gawao_link_new_tab', $new_tab );
		update_post_meta( $post_id, '_gawao_link_featured', $featured );
	}

	/**
	 * Ensure `_gawao_link_slug` is unique across `gawao_link` posts.
	 *
	 * @param string $slug    Desired sanitized slug.
	 * @param int    $post_id Current post ID.
	 * @return string
	 */
	public static function ensure_unique_slug( $slug, $post_id = 0 ) {
		$base      = sanitize_title( $slug );
		$candidate = $base;
		$suffix    = 2;

		while ( '' !== $candidate ) {
			$existing = get_posts(
				array(
					'post_type'      => self::POST_TYPE,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'post__not_in'   => $post_id > 0 ? array( (int) $post_id ) : array(),
					'meta_key'       => '_gawao_link_slug',
					'meta_value'     => $candidate,
				)
			);
			if ( empty( $existing ) ) {
				return $candidate;
			}
			$candidate = $base . '-' . $suffix;
			$suffix++;
		}

		return $base;
	}

	/**
	 * Add quick navigation banner above `edit.php?post_type=gawao_link`.
	 *
	 * @param array<string, string> $views List table views.
	 * @return array<string, string>
	 */
	public static function render_list_table_banner( $views ) {
		$hub_url   = admin_url( 'admin.php?page=gawao-link-page' );
		$bio_url   = admin_url( 'admin.php?page=gawao-link-page&tab=bio' );
		$short_url = admin_url( 'admin.php?page=gawao-link-page&tab=shortcodes' );

		echo '<div class="gawao-links-list-banner">';
		echo '<div class="gawao-links-list-banner-title"><strong>Gawao Link Page</strong> <span class="gawao-version-pill">v' . esc_html( GAWAO_LINK_PAGE_VERSION ) . '</span></div>';
		echo '<div class="gawao-links-list-banner-actions">';
		echo '<a class="button button-primary" href="' . esc_url( $hub_url ) . '"><span class="dashicons dashicons-chart-bar"></span> ' . esc_html( Gawao_Link_I18n::t( 'tab_overview' ) ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $bio_url ) . '"><span class="dashicons dashicons-id-alt"></span> ' . esc_html( Gawao_Link_I18n::t( 'tab_bio' ) ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $short_url ) . '"><span class="dashicons dashicons-shortcode"></span> ' . esc_html( Gawao_Link_I18n::t( 'tab_shortcodes' ) ) . '</a>';
		echo '</div></div>';

		return $views;
	}

	/**
	 * Customize columns on `edit.php?post_type=gawao_link`.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public static function filter_columns( $columns ) {
		$new = array(
			'cb'              => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
			'glp_preview'     => __( 'Preview', 'gawao-links' ),
			'title'           => __( 'Link Title', 'gawao-links' ),
			'glp_destination' => __( 'Destination & Shortlink', 'gawao-links' ),
		);

		if ( isset( $columns[ 'taxonomy-' . self::TAXONOMY ] ) ) {
			$new[ 'taxonomy-' . self::TAXONOMY ] = $columns[ 'taxonomy-' . self::TAXONOMY ];
		}

		$new['glp_clicks'] = __( 'Clicks (7d / Total)', 'gawao-links' );
		$new['glp_health'] = __( 'Health', 'gawao-links' );
		$new['date']       = isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'gawao-links' );

		return $new;
	}

	/**
	 * Render custom column cell values.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Post ID.
	 */
	public static function render_column( $column, $post_id ) {
		$meta = self::get_link_meta( $post_id );

		switch ( $column ) {
			case 'glp_preview':
				if ( '' !== $meta['image'] ) {
					echo '<img src="' . esc_url( $meta['image'] ) . '" alt="" class="glp-col-thumb" />';
				} elseif ( '' !== $meta['favicon'] ) {
					echo '<img src="' . esc_url( $meta['favicon'] ) . '" alt="" class="glp-col-favicon" />';
				} else {
					echo '<span class="glp-col-placeholder"><span class="dashicons dashicons-admin-links"></span></span>';
				}
				break;

			case 'glp_destination':
				if ( '' !== $meta['url'] ) {
					echo '<div class="glp-col-url"><a href="' . esc_url( $meta['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( $meta['url'], 52, '…' ) ) . '</a></div>';
				}
				if ( '' !== $meta['slug'] ) {
					$short = Gawao_Link_Tracker::get_shortlink_url( $meta['slug'] );
					echo '<div class="glp-col-short"><code>/go/' . esc_html( $meta['slug'] ) . '</code> ';
					echo '<button type="button" class="button-link glp-copy-btn" data-copy="' . esc_attr( $short ) . '">' . esc_html( Gawao_Link_I18n::t( 'copy' ) ) . '</button></div>';
				}
				if ( '' !== $meta['badge'] || '1' === $meta['featured'] ) {
					echo '<div class="glp-col-badges">';
					if ( '1' === $meta['featured'] ) {
						echo '<span class="glp-mini-badge is-featured">★ ' . esc_html( Gawao_Link_I18n::t( 'featured_label' ) ) . '</span>';
					}
					if ( '' !== $meta['badge'] ) {
						echo '<span class="glp-mini-badge">' . esc_html( $meta['badge'] ) . '</span>';
					}
					echo '</div>';
				}
				break;

			case 'glp_clicks':
				$stats = Gawao_Link_Tracker::get_click_stats( $post_id );
				echo '<strong>' . esc_html( number_format_i18n( $stats['d7'] ) ) . '</strong>';
				echo ' <span class="glp-muted">/ ' . esc_html( number_format_i18n( $stats['total'] ) ) . '</span>';
				break;

			case 'glp_health':
				$code = isset( $meta['http_status']['code'] ) ? (int) $meta['http_status']['code'] : 0;
				if ( $code >= 200 && $code < 400 ) {
					echo '<span class="glp-health-pill is-ok">' . esc_html( (string) $code ) . ' OK</span>';
				} elseif ( $code >= 400 ) {
					echo '<span class="glp-health-pill is-broken">' . esc_html( (string) $code ) . '</span>';
				} elseif ( ! empty( $meta['http_status']['broken'] ) ) {
					echo '<span class="glp-health-pill is-broken">Unreachable</span>';
				} else {
					echo '<span class="glp-health-pill is-unknown">—</span>';
				}
				break;
		}
	}
}
