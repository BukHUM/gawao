<?php
/**
 * Gawao Review Box & Specs Table — Reusable CPT (`gawao_review`), Per-Post Review Meta Box,
 * Structured Postmeta Sanitizer & Native Gawao Link Page (`/go/<slug>`) Integration.
 *
 * @package Gawao_Review_Box
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Review_CPT {

	const POST_TYPE    = 'gawao_review';
	const META_DATA    = '_gawao_review_data';
	const META_ENABLED = '_gawao_review_enabled';
	const META_SCORE   = '_gawao_review_score';

	const ALLOWED_CATEGORIES = array( 'Product', 'SoftwareApplication', 'EditorialOnly' );
	const ALLOWED_CURRENCIES = array( 'THB', 'USD', 'VND', 'EUR', 'TWD', 'JPY', 'KRW' );
	const ALLOWED_BADGES     = array( '', 'editors_choice', 'best_value', 'best_budget', 'custom' );
	const ALLOWED_RELS       = array( 'sponsored nofollow', 'sponsored', 'nofollow', '' );
	const ALLOWED_DISCLOSURE = array( 'default', 'affiliate', 'crypto_nfa', 'both', 'custom', 'none' );
	const ALLOWED_SCHEMA_OVR = array( 'default', 'on', 'off' );

	/**
	 * Cached list of published Gawao Link Page tracked links for the current request.
	 *
	 * @var array<int, array<string, string>>|null
	 */
	private static $tracked_links_cache = null;

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ), 9 );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
			add_action( 'save_post', array( __CLASS__, 'save_meta_box' ), 10, 2 );
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'filter_columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
			add_filter( 'enter_title_here', array( __CLASS__, 'filter_title_placeholder' ), 10, 2 );
		}
	}

	/**
	 * Register reusable `gawao_review` Custom Post Type (`show_in_menu => false` per Gawao Suite standard).
	 */
	public static function register_post_type() {
		$labels = array(
			'name'               => _x( 'Review Boxes', 'post type general name', 'gawao-review-box' ),
			'singular_name'      => _x( 'Review Box', 'post type singular name', 'gawao-review-box' ),
			'menu_name'          => __( 'Review Boxes', 'gawao-review-box' ),
			'name_admin_bar'     => __( 'Gawao Review Box', 'gawao-review-box' ),
			'add_new'            => __( 'Add New Review Box', 'gawao-review-box' ),
			'add_new_item'       => __( 'Add New Review Box', 'gawao-review-box' ),
			'new_item'           => __( 'New Review Box', 'gawao-review-box' ),
			'edit_item'          => __( 'Edit Review Box', 'gawao-review-box' ),
			'view_item'          => __( 'View Review Box', 'gawao-review-box' ),
			'all_items'          => __( 'All Review Boxes', 'gawao-review-box' ),
			'search_items'       => __( 'Search Review Boxes', 'gawao-review-box' ),
			'not_found'          => __( 'No review boxes found.', 'gawao-review-box' ),
			'not_found_in_trash' => __( 'No review boxes found in Trash.', 'gawao-review-box' ),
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
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'hierarchical'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'thumbnail' ),
			)
		);

		add_filter( 'parent_file', array( __CLASS__, 'keep_suite_parent_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'keep_suite_submenu_highlight' ) );
		add_action( 'all_admin_notices', array( __CLASS__, 'render_cpt_subnav_bar' ) );
		add_action( 'in_admin_footer', array( __CLASS__, 'render_cpt_credit_footer' ) );
	}

	/**
	 * Keep `Gawao Suite` expanded in admin sidebar when managing `gawao_review` posts.
	 *
	 * @param string $parent_file Current parent menu slug.
	 * @return string
	 */
	public static function keep_suite_parent_menu( $parent_file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type && class_exists( 'Gawao_Suite_Core' ) ) {
			return Gawao_Suite_Core::MENU_SLUG;
		}
		return $parent_file;
	}

	/**
	 * Highlight `Review Box` under `Gawao Suite` on `gawao_review` CPT screens.
	 *
	 * @param string|null $submenu_file Current submenu slug.
	 * @return string|null
	 */
	public static function keep_suite_submenu_highlight( $submenu_file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type && class_exists( 'Gawao_Suite_Core' ) ) {
			return 'gawao-review-box';
		}
		return $submenu_file;
	}

	/**
	 * Render top subnav bar on `gawao_review` admin screens.
	 */
	public static function render_cpt_subnav_bar() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$hub_url  = admin_url( 'admin.php?page=gawao-review-box' );
		$list_url = admin_url( 'edit.php?post_type=' . self::POST_TYPE );
		$new_url  = admin_url( 'post-new.php?post_type=' . self::POST_TYPE );

		echo '<div style="margin:16px 20px 0 0;padding:10px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;display:flex;flex-wrap:wrap;align-items:center;gap:8px;">';
		echo '<a href="' . esc_url( $hub_url ) . '" class="button">&larr; ' . esc_html( Gawao_Review_I18n::admin_t( 'Review Box Dashboard', 'หน้าหลัก Review Box' ) ) . '</a>';
		echo '<a href="' . esc_url( $list_url ) . '" class="button">' . esc_html( Gawao_Review_I18n::admin_t( 'All Review Boxes', 'กล่องรีวิวทั้งหมด' ) ) . '</a>';
		echo '<a href="' . esc_url( $new_url ) . '" class="button button-primary">+ ' . esc_html( Gawao_Review_I18n::admin_t( 'Add New Review Box', 'สร้างกล่องรีวิวใหม่' ) ) . '</a>';
		echo '</div>';
	}

	/**
	 * Render standard Gawao Suite bottom-right credit footer on `gawao_review` admin screens.
	 */
	public static function render_cpt_credit_footer() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}
		?>
		<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
			<span>Gawao Review Box &amp; Specs Table v<?php echo esc_html( GAWAO_REVIEW_BOX_VERSION ); ?></span>
			<span>&middot;</span>
			<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
		</div>
		<?php
	}

	/**
	 * Customize title placeholder for `gawao_review` CPT.
	 *
	 * @param string  $text Placeholder text.
	 * @param WP_Post $post Current post.
	 * @return string
	 */
	public static function filter_title_placeholder( $text, $post ) {
		if ( $post instanceof WP_Post && self::POST_TYPE === $post->post_type ) {
			return Gawao_Review_I18n::admin_t(
				'Product / Software / Review Card Title (e.g. MacBook Pro M4 Pro 14-inch)',
				'ชื่อสินค้า / ซอฟต์แวร์ / หัวข้อรีวิว (เช่น MacBook Pro M4 Pro 14 นิ้ว)'
			);
		}
		return $text;
	}

	/**
	 * Customize list table columns on `edit.php?post_type=gawao_review`.
	 *
	 * @param array<string, string> $columns Default columns.
	 * @return array<string, string>
	 */
	public static function filter_columns( $columns ) {
		return array(
			'cb'            => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
			'title'         => Gawao_Review_I18n::admin_t( 'Product / Review Card', 'ชื่อสินค้า / กล่องรีวิว' ),
			'grb_score'     => Gawao_Review_I18n::admin_t( 'Overall Score', 'คะแนนรวม' ),
			'grb_schema'    => Gawao_Review_I18n::admin_t( 'Category / Schema', 'หมวดหมู่ / Schema' ),
			'grb_shortcode' => Gawao_Review_I18n::admin_t( 'Shortcode', 'Shortcode' ),
			'date'          => isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'gawao-review-box' ),
		);
	}

	/**
	 * Render custom column cells on `edit.php?post_type=gawao_review`.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function render_column( $column, $post_id ) {
		$data = self::get_review_data( $post_id );

		if ( 'grb_score' === $column ) {
			$score = (float) $data['overall_score'];
			$bg    = $score >= 8.5 ? '#ecfdf5' : ( $score >= 7.0 ? '#eff6ff' : '#fffbeb' );
			$fg    = $score >= 8.5 ? '#047857' : ( $score >= 7.0 ? '#1d4ed8' : '#b45309' );
			$bd    = $score >= 8.5 ? '#a7f3d0' : ( $score >= 7.0 ? '#bfdbfe' : '#fde68a' );
			printf(
				'<span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:999px;font-weight:700;font-size:12.5px;background:%s;color:%s;border:1px solid %s;">%s <small style="opacity:.75;font-weight:600;">/ 10</small></span>',
				esc_attr( $bg ),
				esc_attr( $fg ),
				esc_attr( $bd ),
				esc_html( number_format( $score, 1 ) )
			);
			if ( '' !== $data['subtitle'] ) {
				echo '<div style="margin-top:4px;font-size:12px;color:#64748b;">' . esc_html( $data['subtitle'] ) . '</div>';
			}
		} elseif ( 'grb_schema' === $column ) {
			$cat = $data['category_type'];
			if ( 'EditorialOnly' === $cat ) {
				echo '<span style="display:inline-block;padding:2px 8px;border-radius:6px;background:#f1f5f9;color:#475569;font-size:12px;font-weight:600;">EditorialOnly (No Schema)</span>';
			} else {
				echo '<span style="display:inline-block;padding:2px 8px;border-radius:6px;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:600;">' . esc_html( $cat ) . ' JSON-LD</span>';
			}
		} elseif ( 'grb_shortcode' === $column ) {
			$sc = sprintf( '[gawao_review id="%d"]', (int) $post_id );
			printf(
				'<code class="grb-copy-pill" data-copy="%1$s" title="Click to copy" style="cursor:pointer;padding:4px 8px;border-radius:6px;background:#f8fafc;border:1px solid #cbd5e1;font-size:12px;user-select:all;">%2$s</code>',
				esc_attr( $sc ),
				esc_html( $sc )
			);
		}
	}

	/**
	 * Register meta boxes on `gawao_review` CPT and standard `post` (if enabled).
	 */
	public static function register_meta_boxes() {
		add_meta_box(
			'gawao_review_editor_box',
			Gawao_Review_I18n::admin_t(
				'Gawao Review Box — Multi-Axis Scorecard, Pros/Cons, Buy/Skip Matrix, Specs & Affiliate CTAs',
				'Gawao Review Box — ตารางคะแนนหลายแกน, จุดเด่น/ข้อสังเกต, Buy/Skip, ตารางสเปก และปุ่ม Affiliate'
			),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		$settings = gawao_review_box_get_settings();
		if ( '1' === (string) $settings['enable_post_metabox'] ) {
			add_meta_box(
				'gawao_review_editor_box',
				Gawao_Review_I18n::admin_t(
					'Gawao Review Box & Specs Table (Optional Per-Article Review — [gawao_review])',
					'Gawao Review Box & Specs Table (แนบกล่องรีวิวและตารางสเปกประจำบทความ — [gawao_review])'
				),
				array( __CLASS__, 'render_meta_box' ),
				'post',
				'normal',
				'default'
			);
		}
	}

	/**
	 * Return default structured review data for a post.
	 *
	 * @param int $post_id Optional post ID.
	 * @return array<string, mixed>
	 */
	public static function get_default_review_data( $post_id = 0 ) {
		$settings = gawao_review_box_get_settings();
		$is_cpt   = ( $post_id > 0 && self::POST_TYPE === get_post_type( $post_id ) );

		return array(
			'enabled'           => $is_cpt ? '1' : '0',
			'product_name'      => '',
			'subtitle'          => '',
			'category_type'     => 'Product',
			'app_category'      => 'BusinessApplication',
			'operating_system'  => 'Web, iOS, Android, Windows, macOS',
			'image_url'         => '',
			'badge_preset'      => '',
			'badge_custom'      => '',
			'price'             => '',
			'currency'          => isset( $settings['default_currency'] ) ? $settings['default_currency'] : 'THB',
			'summary'           => '',
			'criteria'          => array(
				array( 'label' => Gawao_Review_I18n::admin_t( 'Performance & Speed', 'ประสิทธิภาพและความเร็ว' ), 'score' => 9.0 ),
				array( 'label' => Gawao_Review_I18n::admin_t( 'Design & Usability', 'ดีไซน์และการใช้งานจริง' ), 'score' => 8.8 ),
				array( 'label' => Gawao_Review_I18n::admin_t( 'Features & Ecosystem', 'ฟีเจอร์และระบบนิเวศ' ), 'score' => 9.0 ),
				array( 'label' => Gawao_Review_I18n::admin_t( 'Value for Money', 'ความคุ้มค่าต่อราคา' ), 'score' => 8.6 ),
			),
			'manual_score'      => '',
			'overall_score'     => 8.9,
			'pros'              => array(),
			'cons'              => array(),
			'buy_if'            => array(),
			'skip_if'           => array(),
			'specs'             => array(),
			'ctas'              => array(),
			'disclosure_mode'   => 'default',
			'disclosure_custom' => '',
			'schema_override'   => 'default',
		);
	}

	/**
	 * Fetch normalized structured review data for a `gawao_review` or `post` ID.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function get_review_data( $post_id ) {
		$post_id  = (int) $post_id;
		$defaults = self::get_default_review_data( $post_id );
		if ( $post_id <= 0 ) {
			return $defaults;
		}

		$saved = get_post_meta( $post_id, self::META_DATA, true );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$data = wp_parse_args( $saved, $defaults );

		if ( self::POST_TYPE === get_post_type( $post_id ) ) {
			$data['enabled'] = '1';
		} else {
			$enabled_flag    = get_post_meta( $post_id, self::META_ENABLED, true );
			$data['enabled'] = ( '1' === (string) $enabled_flag || ( isset( $saved['enabled'] ) && '1' === (string) $saved['enabled'] ) ) ? '1' : '0';
		}

		if ( '' === trim( (string) $data['product_name'] ) ) {
			$title = get_the_title( $post_id );
			if ( is_string( $title ) && '' !== trim( $title ) ) {
				$data['product_name'] = $title;
			}
		}

		if ( '' === trim( (string) $data['image_url'] ) ) {
			$thumb_id = get_post_thumbnail_id( $post_id );
			if ( $thumb_id ) {
				$thumb_url = wp_get_attachment_image_url( $thumb_id, 'large' );
				if ( $thumb_url ) {
					$data['image_url'] = $thumb_url;
				}
			}
		}

		if ( ! is_array( $data['criteria'] ) ) {
			$data['criteria'] = array();
		}
		foreach ( array( 'pros', 'cons', 'buy_if', 'skip_if', 'specs', 'ctas' ) as $list_key ) {
			if ( ! is_array( $data[ $list_key ] ) ) {
				$data[ $list_key ] = array();
			}
		}

		$data['overall_score'] = self::calculate_overall_score( $data['criteria'], (string) $data['manual_score'] );

		return $data;
	}

	/**
	 * Calculate overall score (0.0 – 10.0) from criteria rows or manual override.
	 *
	 * @param array<int, array<string, mixed>> $criteria     Criteria array.
	 * @param string                           $manual_score Optional manual override.
	 * @return float
	 */
	public static function calculate_overall_score( $criteria, $manual_score = '' ) {
		$manual_trim = trim( (string) $manual_score );
		if ( '' !== $manual_trim && is_numeric( $manual_trim ) ) {
			$val = (float) $manual_trim;
			return round( max( 0.0, min( 10.0, $val ) ), 1 );
		}

		if ( empty( $criteria ) || ! is_array( $criteria ) ) {
			return 0.0;
		}

		$sum   = 0.0;
		$count = 0;
		foreach ( $criteria as $row ) {
			if ( isset( $row['score'] ) && is_numeric( $row['score'] ) && '' !== trim( (string) ( isset( $row['label'] ) ? $row['label'] : '' ) ) ) {
				$sum += max( 0.0, min( 10.0, (float) $row['score'] ) );
				++$count;
			}
		}

		if ( 0 === $count ) {
			return 0.0;
		}

		return round( $sum / $count, 1 );
	}

	/**
	 * Query published `gawao_link` items for Native Gawao Link Page Ecosystem Integration.
	 * Works whether Gawao Link Page is currently active (`post_type_exists('gawao_link')`)
	 * or `gawao_link` posts exist in `$wpdb->posts`.
	 *
	 * @return array<int, array{id: int, title: string, slug: string, url: string, rel: string}>
	 */
	public static function get_gawao_tracked_links() {
		if ( null !== self::$tracked_links_cache ) {
			return self::$tracked_links_cache;
		}

		global $wpdb;
		self::$tracked_links_cache = array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_name FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s ORDER BY post_title ASC LIMIT %d",
				'gawao_link',
				'publish',
				250
			)
		);

		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return self::$tracked_links_cache;
		}

		$pretty_permalinks = ( '' !== (string) get_option( 'permalink_structure' ) );

		foreach ( $rows as $row ) {
			$link_id   = (int) $row->ID;
			$meta_slug = (string) get_post_meta( $link_id, '_gawao_link_slug', true );
			$token     = '' !== trim( $meta_slug ) ? sanitize_title( $meta_slug ) : ( '' !== $row->post_name ? sanitize_title( $row->post_name ) : (string) $link_id );

			if ( class_exists( 'Gawao_Link_Tracker' ) && method_exists( 'Gawao_Link_Tracker', 'get_shortlink_url' ) ) {
				$short_url = Gawao_Link_Tracker::get_shortlink_url( $token );
			} elseif ( $pretty_permalinks ) {
				$short_url = home_url( '/go/' . $token . '/' );
			} else {
				$short_url = add_query_arg( 'gawao_go', $token, home_url( '/' ) );
			}

			$raw_rel = get_post_meta( $link_id, '_gawao_link_rel', true );
			$rel_str = 'sponsored nofollow';
			if ( is_array( $raw_rel ) && ! empty( $raw_rel ) ) {
				$has_sp  = in_array( 'sponsored', $raw_rel, true );
				$has_nf  = in_array( 'nofollow', $raw_rel, true );
				$rel_str = ( $has_sp && $has_nf ) ? 'sponsored nofollow' : ( $has_sp ? 'sponsored' : ( $has_nf ? 'nofollow' : 'sponsored nofollow' ) );
			}

			$title = '' !== trim( (string) $row->post_title ) ? $row->post_title : '/go/' . $token;

			self::$tracked_links_cache[] = array(
				'id'    => $link_id,
				'title' => $title,
				'slug'  => $token,
				'url'   => $short_url,
				'rel'   => $rel_str,
			);
		}

		return self::$tracked_links_cache;
	}

	/**
	 * Render the Review Box Meta Box on `gawao_review` and `post`.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'gawao_review_save_meta', 'gawao_review_meta_nonce' );

		$is_cpt        = ( self::POST_TYPE === $post->post_type );
		$saved_raw     = get_post_meta( $post->ID, self::META_DATA, true );
		$data          = self::get_review_data( $post->ID );
		$raw_prod_name = ( is_array( $saved_raw ) && isset( $saved_raw['product_name'] ) ) ? (string) $saved_raw['product_name'] : '';
		$raw_img_url   = ( is_array( $saved_raw ) && isset( $saved_raw['image_url'] ) ) ? (string) $saved_raw['image_url'] : '';
		$tracked_links = self::get_gawao_tracked_links();
		$has_link_page = post_type_exists( 'gawao_link' ) || ! empty( $tracked_links );

		$criteria_rows = ! empty( $data['criteria'] ) ? $data['criteria'] : self::get_default_review_data( $post->ID )['criteria'];
		$spec_rows     = ! empty( $data['specs'] ) ? $data['specs'] : array(
			array( 'key' => '', 'value' => '' ),
		);
		$cta_rows      = ! empty( $data['ctas'] ) ? $data['ctas'] : array(
			array(
				'label' => '',
				'url'   => '',
				'price' => '',
				'rel'   => 'sponsored nofollow',
				'style' => 'primary',
			),
		);
		?>
		<div class="grb-metabox" data-is-cpt="<?php echo $is_cpt ? '1' : '0'; ?>">
			<?php if ( ! $is_cpt ) : ?>
				<div class="grb-mb-enable-bar">
					<label class="grb-switch-label">
						<input
							type="checkbox"
							id="grb-enable-toggle"
							name="grb[enabled]"
							value="1"
							<?php checked( '1', $data['enabled'] ); ?>
						/>
						<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Enable Review Box & Specs Table on this Article', 'เปิดใช้งานกล่องรีวิวและตารางสเปกในบทความนี้' ) ); ?></strong>
					</label>
					<span class="grb-mb-shortcode-hint">
						<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Embed anywhere in post:', 'วางในเนื้อหาด้วย:' ) ); ?>
						<code class="grb-copy-pill" data-copy="[gawao_review]">[gawao_review]</code>
					</span>
				</div>
			<?php else : ?>
				<input type="hidden" name="grb[enabled]" value="1" />
				<?php if ( 'auto-draft' !== $post->post_status ) : ?>
					<div class="grb-mb-enable-bar grb-mb-enable-bar--cpt">
						<span>
							<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Reusable Review Shortcode:', 'Shortcode สำหรับนำไปวางในบทความ:' ) ); ?></strong>
							<code class="grb-copy-pill" data-copy="<?php echo esc_attr( sprintf( '[gawao_review id="%d"]', (int) $post->ID ) ); ?>">
								<?php echo esc_html( sprintf( '[gawao_review id="%d"]', (int) $post->ID ) ); ?>
							</code>
						</span>
						<span class="grb-mb-shortcode-hint">
							<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Compare 2–3 cards:', 'เปรียบเทียบ 2–3 รุ่น:' ) ); ?>
							<code><?php echo esc_html( sprintf( '[gawao_comparison ids="%d,..."]', (int) $post->ID ) ); ?></code>
						</span>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<div id="grb-mb-fields-body" class="grb-mb-body <?php echo ( ! $is_cpt && '1' !== $data['enabled'] ) ? 'is-collapsed' : ''; ?>">

				<!-- Section 1: Core Product Identity & Badge -->
				<div class="grb-mb-section">
					<h4 class="grb-mb-sec-title">
						<span class="dashicons dashicons-awards"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( '1. Product / Software Identity, Price & Editorial Verdict', '1. ข้อมูลสินค้า / ซอฟต์แวร์ ป้ายรางวัล ราคา และบทสรุป' ) ); ?>
					</h4>

					<div class="grb-grid-2">
						<div class="grb-field">
							<label for="grb_product_name"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Product / Software Name', 'ชื่อสินค้า / ซอฟต์แวร์' ) ); ?></label>
							<input
								type="text"
								id="grb_product_name"
								name="grb[product_name]"
								class="grb-input"
								value="<?php echo esc_attr( $raw_prod_name ); ?>"
								placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Defaults to post title if left empty', 'หากเว้นว่างจะใช้ชื่อหัวข้อด้านบนอัตโนมัติ' ) ); ?>"
							/>
						</div>

						<div class="grb-field">
							<label for="grb_subtitle"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Subtitle / Brand / Model', 'ชื่อแบรนด์ / รุ่นย่อย (Subtitle)' ) ); ?></label>
							<input
								type="text"
								id="grb_subtitle"
								name="grb[subtitle]"
								class="grb-input"
								value="<?php echo esc_attr( $data['subtitle'] ); ?>"
								placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'e.g. Apple · Flagship Creator Laptop (2026)', 'เช่น Apple · โน้ตบุ๊กสายครีเอเตอร์ (2026)' ) ); ?>"
							/>
						</div>
					</div>

					<div class="grb-grid-3">
						<div class="grb-field">
							<label for="grb_category_type"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Category & Schema Type', 'ประเภทหมวดหมู่และ Google Schema' ) ); ?></label>
							<select id="grb_category_type" name="grb[category_type]" class="grb-select">
								<option value="Product" <?php selected( 'Product', $data['category_type'] ); ?>>
									<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Product (Hardware / Gadget / Physical Item)', 'Product (สินค้า / อุปกรณ์ฮาร์ดแวร์)' ) ); ?>
								</option>
								<option value="SoftwareApplication" <?php selected( 'SoftwareApplication', $data['category_type'] ); ?>>
									<?php echo esc_html( Gawao_Review_I18n::admin_t( 'SoftwareApplication (App / SaaS / Plugin)', 'SoftwareApplication (แอป / SaaS / ซอฟต์แวร์)' ) ); ?>
								</option>
								<option value="EditorialOnly" <?php selected( 'EditorialOnly', $data['category_type'] ); ?>>
									<?php echo esc_html( Gawao_Review_I18n::admin_t( 'EditorialOnly (Skip Schema — Crypto Token / Service)', 'EditorialOnly (งดส่ง Schema — เหรียญคริปโต / บทวิเคราะห์)' ) ); ?>
								</option>
							</select>
						</div>

						<div class="grb-field">
							<label for="grb_price"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Reference Price', 'ราคาอ้างอิง' ) ); ?></label>
							<div class="grb-inline-pair">
								<select name="grb[currency]" class="grb-select grb-select--currency" aria-label="Currency">
									<?php foreach ( self::ALLOWED_CURRENCIES as $curr ) : ?>
										<option value="<?php echo esc_attr( $curr ); ?>" <?php selected( $curr, $data['currency'] ); ?>>
											<?php echo esc_html( $curr ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<input
									type="text"
									id="grb_price"
									name="grb[price]"
									class="grb-input"
									value="<?php echo esc_attr( $data['price'] ); ?>"
									placeholder="e.g. 54,900 or 29.00"
								/>
							</div>
						</div>

						<div class="grb-field">
							<label for="grb_badge_preset"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Award Badge', 'ป้ายรางวัลพิเศษ (Badge)' ) ); ?></label>
							<div class="grb-inline-pair">
								<select id="grb_badge_preset" name="grb[badge_preset]" class="grb-select">
									<option value="" <?php selected( '', $data['badge_preset'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'None', 'ไม่มีป้าย' ) ); ?></option>
									<option value="editors_choice" <?php selected( 'editors_choice', $data['badge_preset'] ); ?>>Editor's Choice (9-Lang Auto)</option>
									<option value="best_value" <?php selected( 'best_value', $data['badge_preset'] ); ?>>Best Value (9-Lang Auto)</option>
									<option value="best_budget" <?php selected( 'best_budget', $data['badge_preset'] ); ?>>Best Budget (9-Lang Auto)</option>
									<option value="custom" <?php selected( 'custom', $data['badge_preset'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Custom Badge...', 'กำหนดข้อความเอง...' ) ); ?></option>
								</select>
								<input
									type="text"
									id="grb_badge_custom"
									name="grb[badge_custom]"
									class="grb-input <?php echo 'custom' !== $data['badge_preset'] ? 'is-hidden' : ''; ?>"
									value="<?php echo esc_attr( $data['badge_custom'] ); ?>"
									placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Custom badge label', 'ข้อความป้าย' ) ); ?>"
								/>
							</div>
						</div>
					</div>

					<div id="grb-software-extra" class="grb-grid-2 <?php echo 'SoftwareApplication' !== $data['category_type'] ? 'is-hidden' : ''; ?>">
						<div class="grb-field">
							<label for="grb_app_category"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Software Application Category (Schema)', 'หมวดหมู่แอปพลิเคชัน (Schema)' ) ); ?></label>
							<input
								type="text"
								id="grb_app_category"
								name="grb[app_category]"
								class="grb-input"
								value="<?php echo esc_attr( $data['app_category'] ); ?>"
								placeholder="BusinessApplication, FinanceApplication, DeveloperApplication..."
							/>
						</div>
						<div class="grb-field">
							<label for="grb_operating_system"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Supported Platforms / OS', 'ระบบปฏิบัติการที่รองรับ' ) ); ?></label>
							<input
								type="text"
								id="grb_operating_system"
								name="grb[operating_system]"
								class="grb-input"
								value="<?php echo esc_attr( $data['operating_system'] ); ?>"
								placeholder="Web, iOS, Android, Windows, macOS"
							/>
						</div>
					</div>

					<div class="grb-field">
						<label for="grb_image_url"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Product Image URL (or Featured Image fallback)', 'รูปภาพสินค้า (URL หรือเลือกจากคลังสื่อ — หากเว้นว่างจะใช้ Featured Image)' ) ); ?></label>
						<div class="grb-inline-pair">
							<input
								type="url"
								id="grb_image_url"
								name="grb[image_url]"
								class="grb-input"
								value="<?php echo esc_attr( $raw_img_url ); ?>"
								placeholder="https://..."
							/>
							<button type="button" class="button" id="grb-pick-image-btn">
								<span class="dashicons dashicons-format-image"></span>
								<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Choose Image', 'เลือกรูปภาพ' ) ); ?>
							</button>
						</div>
					</div>

					<div class="grb-field">
						<label for="grb_summary"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Summary Verdict (Editorial Bottom Line)', 'บทสรุปจากกองบรรณาธิการ (Summary Verdict)' ) ); ?></label>
						<textarea
							id="grb_summary"
							name="grb[summary]"
							class="grb-textarea"
							rows="3"
							placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Concise 2–3 sentence verdict summarizing why this product stands out and who it serves best...', 'สรุปจุดยืน 2–3 ประโยคว่าสินค้านี้โดดเด่นด้านใดและคุ้มค่าเพียงใดจากการทดสอบจริง...' ) ); ?>"
						><?php echo esc_textarea( $data['summary'] ); ?></textarea>
					</div>
				</div>

				<!-- Section 2: Multi-Axis Scorecard (0.0 – 10.0) -->
				<div class="grb-mb-section">
					<div class="grb-mb-sec-head">
						<h4 class="grb-mb-sec-title">
							<span class="dashicons dashicons-chart-bar"></span>
							<?php echo esc_html( Gawao_Review_I18n::admin_t( '2. Multi-Axis Scorecard (3–6 Criteria · 0.0 – 10.0)', '2. ตารางคะแนนหลายแกน (แนะนำ 3–6 หัวข้อ · 0.0 – 10.0)' ) ); ?>
						</h4>
						<div class="grb-live-score-box">
							<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Overall Score:', 'คะแนนเฉลี่ยรวม:' ) ); ?></span>
							<strong id="grb-live-overall"><?php echo esc_html( number_format( (float) $data['overall_score'], 1 ) ); ?></strong>
							<small>/ 10</small>
						</div>
					</div>

					<div id="grb-criteria-rows" class="grb-repeater-list">
						<?php foreach ( $criteria_rows as $idx => $crit ) : ?>
							<div class="grb-repeater-row grb-criteria-row">
								<input
									type="text"
									name="grb[criteria_label][]"
									class="grb-input"
									value="<?php echo esc_attr( isset( $crit['label'] ) ? (string) $crit['label'] : '' ); ?>"
									placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Criterion label (e.g. Battery Life, Security, UX)', 'ชื่อหัวข้อประเมิน (เช่น แบตเตอรี่, ความปลอดภัย)' ) ); ?>"
								/>
								<input
									type="number"
									name="grb[criteria_score][]"
									class="grb-input grb-input--score grb-crit-score-input"
									step="0.1"
									min="0"
									max="10"
									value="<?php echo esc_attr( isset( $crit['score'] ) ? (string) $crit['score'] : '8.5' ); ?>"
								/>
								<button type="button" class="button grb-remove-row" aria-label="Remove">&times;</button>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="grb-repeater-footer">
						<button type="button" class="button" id="grb-add-criterion">
							+ <?php echo esc_html( Gawao_Review_I18n::admin_t( 'Add Criterion', 'เพิ่มหัวข้อให้คะแนน' ) ); ?>
						</button>
						<div class="grb-manual-override">
							<label for="grb_manual_score"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Manual Overall Override (optional):', 'กำหนดคะแนนรวมเอง (ถ้าต้องการแทนค่าเฉลี่ย):' ) ); ?></label>
							<input
								type="number"
								id="grb_manual_score"
								name="grb[manual_score]"
								class="grb-input grb-input--score"
								step="0.1"
								min="0"
								max="10"
								value="<?php echo esc_attr( (string) $data['manual_score'] ); ?>"
								placeholder="Auto"
							/>
						</div>
					</div>
				</div>

				<!-- Section 3: Pros & Cons + Buy If / Skip If Decision Matrix -->
				<div class="grb-mb-section">
					<h4 class="grb-mb-sec-title">
						<span class="dashicons dashicons-yes-alt"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( '3. Pros & Cons (Google Rich Results) + Buy If / Skip If Decision Matrix', '3. จุดเด่น & ข้อสังเกต (รองรับ Google Rich Results) + ตารางช่วยตัดสินใจ Buy If / Skip If' ) ); ?>
					</h4>

					<div class="grb-grid-2">
						<div class="grb-field grb-field--pros">
							<label for="grb_pros"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Pros — One item per line (maps to Schema positiveNotes)', 'จุดเด่น (Pros) — บรรทัดละ 1 ข้อ (ส่งเข้า Google Schema positiveNotes)' ) ); ?></label>
							<textarea
								id="grb_pros"
								name="grb[pros_raw]"
								class="grb-textarea"
								rows="4"
								placeholder="<?php echo esc_attr( "Sustained multi-core speed on battery\nBright 1,600-nit Mini-LED display\nThree Thunderbolt 5 ports" ); ?>"
							><?php echo esc_textarea( implode( "\n", $data['pros'] ) ); ?></textarea>
						</div>

						<div class="grb-field grb-field--cons">
							<label for="grb_cons"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Cons — One item per line (maps to Schema negativeNotes)', 'ข้อสังเกต (Cons) — บรรทัดละ 1 ข้อ (ส่งเข้า Google Schema negativeNotes)' ) ); ?></label>
							<textarea
								id="grb_cons"
								name="grb[cons_raw]"
								class="grb-textarea"
								rows="4"
								placeholder="<?php echo esc_attr( "RAM and SSD are not user-upgradeable\nStorage upgrades remain expensive" ); ?>"
							><?php echo esc_textarea( implode( "\n", $data['cons'] ) ); ?></textarea>
						</div>
					</div>

					<div class="grb-grid-2" style="margin-top:12px;">
						<div class="grb-field">
							<label for="grb_buy_if"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Buy If — Who should choose this? (One per line)', 'เหมาะกับใคร / Buy If (บรรทัดละ 1 ข้อ)' ) ); ?></label>
							<textarea
								id="grb_buy_if"
								name="grb[buy_if_raw]"
								class="grb-textarea"
								rows="3"
								placeholder="<?php echo esc_attr( "You edit 4K/8K video or compile large codebases on the go\nYou need reliable 16+ hour real-world battery life" ); ?>"
							><?php echo esc_textarea( implode( "\n", $data['buy_if'] ) ); ?></textarea>
						</div>

						<div class="grb-field">
							<label for="grb_skip_if"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Skip If — Who should look elsewhere? (One per line)', 'ข้ามไปก่อนถ้า / Skip If (บรรทัดละ 1 ข้อ)' ) ); ?></label>
							<textarea
								id="grb_skip_if"
								name="grb[skip_if_raw]"
								class="grb-textarea"
								rows="3"
								placeholder="<?php echo esc_attr( "Your workflow is 100% browser-based (a lighter ultrabook saves money)\nYou require native AAA PC gaming compatibility" ); ?>"
							><?php echo esc_textarea( implode( "\n", $data['skip_if'] ) ); ?></textarea>
						</div>
					</div>
				</div>

				<!-- Section 4: Responsive Technical Specs Table -->
				<div class="grb-mb-section">
					<h4 class="grb-mb-sec-title">
						<span class="dashicons dashicons-editor-table"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( '4. Technical Specifications Table (Key | Value — also used in Side-by-Side Comparison!)', '4. ตารางข้อมูลจำเพาะทางเทคนิค (หัวข้อสเปก | รายละเอียด — ใช้แสดงในตารางเปรียบเทียบหลายรุ่นด้วย)' ) ); ?>
					</h4>

					<div id="grb-specs-rows" class="grb-repeater-list">
						<?php foreach ( $spec_rows as $spec ) : ?>
							<div class="grb-repeater-row grb-spec-row">
								<input
									type="text"
									name="grb[spec_key][]"
									class="grb-input grb-input--spec-key"
									value="<?php echo esc_attr( isset( $spec['key'] ) ? (string) $spec['key'] : '' ); ?>"
									placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Spec Key (e.g. Processor, Display, Battery, Weight)', 'หัวข้อสเปก (เช่น ชิปประมวลผล, หน้าจอ, น้ำหนัก)' ) ); ?>"
								/>
								<input
									type="text"
									name="grb[spec_val][]"
									class="grb-input"
									value="<?php echo esc_attr( isset( $spec['value'] ) ? (string) $spec['value'] : '' ); ?>"
									placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Spec Value (e.g. 14-core CPU / 20-core GPU, 24GB Unified RAM)', 'รายละเอียด (เช่น 14-core CPU, แบตเตอรี่ 22 ชม.)' ) ); ?>"
								/>
								<button type="button" class="button grb-remove-row" aria-label="Remove">&times;</button>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="grb-repeater-footer">
						<button type="button" class="button" id="grb-add-spec">
							+ <?php echo esc_html( Gawao_Review_I18n::admin_t( 'Add Spec Row', 'เพิ่มแถวสเปก' ) ); ?>
						</button>
					</div>
				</div>

				<!-- Section 5: Multi-Store Affiliate / CTA Buttons + Gawao Link Page Picker -->
				<div class="grb-mb-section">
					<div class="grb-mb-sec-head">
						<h4 class="grb-mb-sec-title">
							<span class="dashicons dashicons-cart"></span>
							<?php echo esc_html( Gawao_Review_I18n::admin_t( '5. Multi-Store Affiliate / CTA Buttons', '5. ปุ่มเช็คราคา / ร้านค้าพาร์ทเนอร์ (Multi-Store CTA Buttons)' ) ); ?>
						</h4>
						<?php if ( $has_link_page ) : ?>
							<span class="grb-linkpage-pill">
								<span class="dashicons dashicons-admin-links"></span>
								<?php
								printf(
									/* translators: %d: tracked links count */
									esc_html( Gawao_Review_I18n::admin_t( 'Gawao Link Page Connected (%d /go/ links)', 'เชื่อมต่อ Gawao Link Page แล้ว (%d ลิงก์ /go/)' ) ),
									count( $tracked_links )
								);
								?>
							</span>
						<?php endif; ?>
					</div>

					<div id="grb-cta-rows" class="grb-repeater-list">
						<?php foreach ( $cta_rows as $cta ) : ?>
							<div class="grb-cta-card-row grb-repeater-row">
								<div class="grb-cta-row-grid">
									<input
										type="text"
										name="grb[cta_label][]"
										class="grb-input grb-cta-label"
										value="<?php echo esc_attr( isset( $cta['label'] ) ? (string) $cta['label'] : '' ); ?>"
										placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Store / Button Label (e.g. Check Official Store)', 'ข้อความปุ่ม / ชื่อร้าน (เช่น เช็คราคา Shopee Mall)' ) ); ?>"
									/>
									<input
										type="url"
										name="grb[cta_url][]"
										class="grb-input grb-cta-url"
										value="<?php echo esc_attr( isset( $cta['url'] ) ? (string) $cta['url'] : '' ); ?>"
										placeholder="https://... or /go/slug/"
									/>
									<input
										type="text"
										name="grb[cta_price][]"
										class="grb-input grb-cta-price"
										value="<?php echo esc_attr( isset( $cta['price'] ) ? (string) $cta['price'] : '' ); ?>"
										placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Badge Price (optional)', 'ป้ายราคา (ถ้ามี)' ) ); ?>"
									/>
									<select name="grb[cta_rel][]" class="grb-select grb-cta-rel" aria-label="Rel attribute">
										<?php $cur_rel = isset( $cta['rel'] ) ? (string) $cta['rel'] : 'sponsored nofollow'; ?>
										<option value="sponsored nofollow" <?php selected( 'sponsored nofollow', $cur_rel ); ?>>rel="sponsored nofollow"</option>
										<option value="sponsored" <?php selected( 'sponsored', $cur_rel ); ?>>rel="sponsored"</option>
										<option value="nofollow" <?php selected( 'nofollow', $cur_rel ); ?>>rel="nofollow"</option>
										<option value="" <?php selected( '', $cur_rel ); ?>>rel="noopener" (Editorial)</option>
									</select>
									<button type="button" class="button grb-remove-row" aria-label="Remove">&times;</button>
								</div>
								<?php if ( ! empty( $tracked_links ) ) : ?>
									<div class="grb-linkpage-picker-bar">
										<span><?php echo esc_html( Gawao_Review_I18n::admin_t( '1-Click Gawao Link Page (/go/):', 'เลือกจาก Gawao Link Page (/go/) ในคลิกเดียว:' ) ); ?></span>
										<select class="grb-select grb-quickpick-gawao-link">
											<option value=""><?php echo esc_html( Gawao_Review_I18n::admin_t( '— Insert tracked /go/<slug> affiliate link —', '— เลือกลิงก์ /go/<slug> ที่ติดตามคลิกแบบไร้คุกกี้ —' ) ); ?></option>
											<?php foreach ( $tracked_links as $tl ) : ?>
												<option
													value="<?php echo esc_attr( $tl['url'] ); ?>"
													data-title="<?php echo esc_attr( $tl['title'] ); ?>"
													data-rel="<?php echo esc_attr( $tl['rel'] ); ?>"
												>
													<?php echo esc_html( $tl['title'] . ' (/go/' . $tl['slug'] . '/)' ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="grb-repeater-footer">
						<button type="button" class="button" id="grb-add-cta">
							+ <?php echo esc_html( Gawao_Review_I18n::admin_t( 'Add Store / CTA Button', 'เพิ่มปุ่มร้านค้า / ลิงก์' ) ); ?>
						</button>
					</div>
				</div>

				<!-- Section 6: YMYL / Affiliate Disclosure / Schema Override -->
				<div class="grb-mb-section">
					<h4 class="grb-mb-sec-title">
						<span class="dashicons dashicons-shield"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( '6. YMYL / Affiliate / Crypto NFA Footer & Schema Control', '6. ข้อความเปิดเผยข้อมูล (Affiliate / YMYL / Crypto NFA) และการตั้งค่า Schema' ) ); ?>
					</h4>

					<div class="grb-grid-2">
						<div class="grb-field">
							<label for="grb_disclosure_mode"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Footer Disclosure Notice (Auto-translated in 9 Languages)', 'ข้อความกำกับท้ายกล่องรีวิว (แปลอัตโนมัติ 9 ภาษา)' ) ); ?></label>
							<select id="grb_disclosure_mode" name="grb[disclosure_mode]" class="grb-select">
								<option value="default" <?php selected( 'default', $data['disclosure_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Use Global Default Setting', 'ใช้ค่าเริ่มต้นของปลั๊กอิน' ) ); ?></option>
								<option value="affiliate" <?php selected( 'affiliate', $data['disclosure_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Editorial & Affiliate Disclosure', 'เปิดเผยลิงก์พาร์ทเนอร์ (Affiliate Disclosure)' ) ); ?></option>
								<option value="crypto_nfa" <?php selected( 'crypto_nfa', $data['disclosure_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Crypto / Financial Not Financial Advice (NFA)', 'คำเตือนสินทรัพย์ดิจิทัล / การเงิน (NFA / DYOR)' ) ); ?></option>
								<option value="both" <?php selected( 'both', $data['disclosure_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Combined Affiliate + Financial NFA', 'แสดงทั้ง Affiliate Disclosure + คำเตือน NFA' ) ); ?></option>
								<option value="custom" <?php selected( 'custom', $data['disclosure_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Custom Disclosure Text...', 'กำหนดข้อความกำกับเอง...' ) ); ?></option>
								<option value="none" <?php selected( 'none', $data['disclosure_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Hidden (No Footer Notice)', 'ไม่แสดงข้อความท้ายกล่อง' ) ); ?></option>
							</select>
						</div>

						<div class="grb-field">
							<label for="grb_schema_override"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Google Pros/Cons Review JSON-LD Schema', 'การส่ง Google Review JSON-LD Schema' ) ); ?></label>
							<select id="grb_schema_override" name="grb[schema_override]" class="grb-select">
								<option value="default" <?php selected( 'default', $data['schema_override'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Follow Global Setting (Auto Duplicate Guard)', 'ตามค่าเริ่มต้นระบบ (ป้องกันซ้ำกับ Rank Math / Yoast อัตโนมัติ)' ) ); ?></option>
								<option value="on" <?php selected( 'on', $data['schema_override'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Force On (except EditorialOnly)', 'บังคับเปิดส่ง Schema (ยกเว้นหมวด EditorialOnly)' ) ); ?></option>
								<option value="off" <?php selected( 'off', $data['schema_override'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Force Off for this Review', 'ปิดการส่ง Schema เฉพาะรีวิวนี้' ) ); ?></option>
							</select>
						</div>
					</div>

					<div id="grb-custom-disclosure-wrap" class="grb-field <?php echo 'custom' !== $data['disclosure_mode'] ? 'is-hidden' : ''; ?>">
						<label for="grb_disclosure_custom"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Custom Footer Disclosure Text', 'ข้อความเปิดเผยข้อมูลแบบกำหนดเอง' ) ); ?></label>
						<input
							type="text"
							id="grb_disclosure_custom"
							name="grb[disclosure_custom]"
							class="grb-input"
							value="<?php echo esc_attr( $data['disclosure_custom'] ); ?>"
							placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Enter custom editorial or regulatory disclosure...', 'ระบุข้อความเปิดเผยข้อมูลหรือคำเตือน...' ) ); ?>"
						/>
					</div>
				</div>
			</div>

			<!-- Hidden HTML Templates for Dynamic JS Repeater Rows -->
			<template id="grb-tpl-criterion">
				<div class="grb-repeater-row grb-criteria-row">
					<input type="text" name="grb[criteria_label][]" class="grb-input" value="" placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Criterion label', 'ชื่อหัวข้อประเมิน' ) ); ?>" />
					<input type="number" name="grb[criteria_score][]" class="grb-input grb-input--score grb-crit-score-input" step="0.1" min="0" max="10" value="8.5" />
					<button type="button" class="button grb-remove-row" aria-label="Remove">&times;</button>
				</div>
			</template>

			<template id="grb-tpl-spec">
				<div class="grb-repeater-row grb-spec-row">
					<input type="text" name="grb[spec_key][]" class="grb-input grb-input--spec-key" value="" placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Spec Key', 'หัวข้อสเปก' ) ); ?>" />
					<input type="text" name="grb[spec_val][]" class="grb-input" value="" placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Spec Value', 'รายละเอียด' ) ); ?>" />
					<button type="button" class="button grb-remove-row" aria-label="Remove">&times;</button>
				</div>
			</template>

			<template id="grb-tpl-cta">
				<div class="grb-cta-card-row grb-repeater-row">
					<div class="grb-cta-row-grid">
						<input type="text" name="grb[cta_label][]" class="grb-input grb-cta-label" value="" placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Store / Button Label', 'ข้อความปุ่ม / ชื่อร้าน' ) ); ?>" />
						<input type="url" name="grb[cta_url][]" class="grb-input grb-cta-url" value="" placeholder="https://... or /go/slug/" />
						<input type="text" name="grb[cta_price][]" class="grb-input grb-cta-price" value="" placeholder="<?php echo esc_attr( Gawao_Review_I18n::admin_t( 'Badge Price (optional)', 'ป้ายราคา (ถ้ามี)' ) ); ?>" />
						<select name="grb[cta_rel][]" class="grb-select grb-cta-rel">
							<option value="sponsored nofollow" selected>rel="sponsored nofollow"</option>
							<option value="sponsored">rel="sponsored"</option>
							<option value="nofollow">rel="nofollow"</option>
							<option value="">rel="noopener" (Editorial)</option>
						</select>
						<button type="button" class="button grb-remove-row" aria-label="Remove">&times;</button>
					</div>
					<?php if ( ! empty( $tracked_links ) ) : ?>
						<div class="grb-linkpage-picker-bar">
							<span><?php echo esc_html( Gawao_Review_I18n::admin_t( '1-Click Gawao Link Page (/go/):', 'เลือกจาก Gawao Link Page (/go/) ในคลิกเดียว:' ) ); ?></span>
							<select class="grb-select grb-quickpick-gawao-link">
								<option value=""><?php echo esc_html( Gawao_Review_I18n::admin_t( '— Insert tracked /go/<slug> affiliate link —', '— เลือกลิงก์ /go/<slug> ที่ติดตามคลิกแบบไร้คุกกี้ —' ) ); ?></option>
								<?php foreach ( $tracked_links as $tl ) : ?>
									<option
										value="<?php echo esc_attr( $tl['url'] ); ?>"
										data-title="<?php echo esc_attr( $tl['title'] ); ?>"
										data-rel="<?php echo esc_attr( $tl['rel'] ); ?>"
									>
										<?php echo esc_html( $tl['title'] . ' (/go/' . $tl['slug'] . '/)' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
				</div>
			</template>
		</div>
		<?php
	}

	/**
	 * Sanitize a multi-line textarea into a clean non-empty string list.
	 *
	 * @param string $raw Raw unslashed textarea input.
	 * @return string[]
	 */
	public static function sanitize_line_list( $raw ) {
		$lines  = preg_split( '/\r\n|\r|\n/', (string) $raw );
		$result = array();
		if ( is_array( $lines ) ) {
			foreach ( $lines as $line ) {
				$clean = sanitize_text_field( preg_replace( '/^[\s•\-\*]+/u', '', trim( $line ) ) );
				if ( '' !== $clean ) {
					$result[] = $clean;
				}
			}
		}
		return $result;
	}

	/**
	 * Save and strictly sanitize Review Box postmeta on `gawao_review` and `post`.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save_meta_box( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! ( $post instanceof WP_Post ) || ! in_array( $post->post_type, array( self::POST_TYPE, 'post' ), true ) ) {
			return;
		}
		if ( ! isset( $_POST['gawao_review_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_review_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gawao_review_save_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['grb'] ) || ! is_array( $_POST['grb'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw = wp_unslash( $_POST['grb'] );

		$is_cpt  = ( self::POST_TYPE === $post->post_type );
		$enabled = $is_cpt ? '1' : ( ( isset( $raw['enabled'] ) && '1' === (string) $raw['enabled'] ) ? '1' : '0' );

		// On standard posts, if review box is disabled and no existing review data was saved, avoid cluttering postmeta.
		if ( ! $is_cpt && '0' === $enabled && '' === (string) get_post_meta( $post_id, self::META_ENABLED, true ) ) {
			return;
		}

		$category_type = isset( $raw['category_type'] ) ? sanitize_text_field( (string) $raw['category_type'] ) : 'Product';
		if ( ! in_array( $category_type, self::ALLOWED_CATEGORIES, true ) ) {
			$category_type = 'Product';
		}

		$currency = isset( $raw['currency'] ) ? strtoupper( sanitize_text_field( (string) $raw['currency'] ) ) : 'THB';
		if ( ! in_array( $currency, self::ALLOWED_CURRENCIES, true ) ) {
			$currency = 'THB';
		}

		$badge_preset = isset( $raw['badge_preset'] ) ? sanitize_key( (string) $raw['badge_preset'] ) : '';
		if ( ! in_array( $badge_preset, self::ALLOWED_BADGES, true ) ) {
			$badge_preset = '';
		}

		$disclosure_mode = isset( $raw['disclosure_mode'] ) ? sanitize_key( (string) $raw['disclosure_mode'] ) : 'default';
		if ( ! in_array( $disclosure_mode, self::ALLOWED_DISCLOSURE, true ) ) {
			$disclosure_mode = 'default';
		}

		$schema_override = isset( $raw['schema_override'] ) ? sanitize_key( (string) $raw['schema_override'] ) : 'default';
		if ( ! in_array( $schema_override, self::ALLOWED_SCHEMA_OVR, true ) ) {
			$schema_override = 'default';
		}

		// Sanitize criteria rows (up to 10 rows).
		$criteria    = array();
		$crit_labels = isset( $raw['criteria_label'] ) && is_array( $raw['criteria_label'] ) ? $raw['criteria_label'] : array();
		$crit_scores = isset( $raw['criteria_score'] ) && is_array( $raw['criteria_score'] ) ? $raw['criteria_score'] : array();
		$max_crit    = min( 10, count( $crit_labels ) );

		for ( $i = 0; $i < $max_crit; $i++ ) {
			$label = sanitize_text_field( (string) $crit_labels[ $i ] );
			if ( '' === $label ) {
				continue;
			}
			$score_raw  = isset( $crit_scores[ $i ] ) ? (float) $crit_scores[ $i ] : 0.0;
			$score_val  = round( max( 0.0, min( 10.0, $score_raw ) ), 1 );
			$criteria[] = array(
				'label' => $label,
				'score' => $score_val,
			);
		}

		$manual_score = '';
		if ( isset( $raw['manual_score'] ) && '' !== trim( (string) $raw['manual_score'] ) && is_numeric( $raw['manual_score'] ) ) {
			$manual_score = (string) round( max( 0.0, min( 10.0, (float) $raw['manual_score'] ) ), 1 );
		}

		$overall_score = self::calculate_overall_score( $criteria, $manual_score );

		// Sanitize specs table rows (up to 40 rows).
		$specs     = array();
		$spec_keys = isset( $raw['spec_key'] ) && is_array( $raw['spec_key'] ) ? $raw['spec_key'] : array();
		$spec_vals = isset( $raw['spec_val'] ) && is_array( $raw['spec_val'] ) ? $raw['spec_val'] : array();
		$max_specs = min( 40, count( $spec_keys ) );

		for ( $i = 0; $i < $max_specs; $i++ ) {
			$s_key = sanitize_text_field( (string) $spec_keys[ $i ] );
			$s_val = isset( $spec_vals[ $i ] ) ? sanitize_text_field( (string) $spec_vals[ $i ] ) : '';
			if ( '' === $s_key && '' === $s_val ) {
				continue;
			}
			$specs[] = array(
				'key'   => $s_key,
				'value' => $s_val,
			);
		}

		// Sanitize Multi-Store CTA Buttons (up to 10 buttons).
		$ctas       = array();
		$cta_labels = isset( $raw['cta_label'] ) && is_array( $raw['cta_label'] ) ? $raw['cta_label'] : array();
		$cta_urls   = isset( $raw['cta_url'] ) && is_array( $raw['cta_url'] ) ? $raw['cta_url'] : array();
		$cta_prices = isset( $raw['cta_price'] ) && is_array( $raw['cta_price'] ) ? $raw['cta_price'] : array();
		$cta_rels   = isset( $raw['cta_rel'] ) && is_array( $raw['cta_rel'] ) ? $raw['cta_rel'] : array();
		$max_ctas   = min( 10, count( $cta_urls ) );

		for ( $i = 0; $i < $max_ctas; $i++ ) {
			$raw_url = trim( (string) $cta_urls[ $i ] );
			if ( '' === $raw_url ) {
				continue;
			}
			// Support relative `/go/<slug>` URLs cleanly by expanding against home_url if starting with `/`.
			if ( 0 === strpos( $raw_url, '/' ) && 0 !== strpos( $raw_url, '//' ) ) {
				$raw_url = home_url( $raw_url );
			}
			$clean_url = esc_url_raw( $raw_url );
			if ( '' === $clean_url ) {
				continue;
			}

			$clean_rel = isset( $cta_rels[ $i ] ) ? sanitize_text_field( (string) $cta_rels[ $i ] ) : 'sponsored nofollow';
			if ( ! in_array( $clean_rel, self::ALLOWED_RELS, true ) ) {
				$clean_rel = 'sponsored nofollow';
			}

			$ctas[] = array(
				'label' => isset( $cta_labels[ $i ] ) ? sanitize_text_field( (string) $cta_labels[ $i ] ) : '',
				'url'   => $clean_url,
				'price' => isset( $cta_prices[ $i ] ) ? sanitize_text_field( (string) $cta_prices[ $i ] ) : '',
				'rel'   => $clean_rel,
				'style' => ( 0 === count( $ctas ) ) ? 'primary' : 'secondary',
			);
		}

		$clean_data = array(
			'enabled'           => $enabled,
			'product_name'      => isset( $raw['product_name'] ) ? sanitize_text_field( (string) $raw['product_name'] ) : '',
			'subtitle'          => isset( $raw['subtitle'] ) ? sanitize_text_field( (string) $raw['subtitle'] ) : '',
			'category_type'     => $category_type,
			'app_category'      => isset( $raw['app_category'] ) ? sanitize_text_field( (string) $raw['app_category'] ) : 'BusinessApplication',
			'operating_system'  => isset( $raw['operating_system'] ) ? sanitize_text_field( (string) $raw['operating_system'] ) : 'Web',
			'image_url'         => isset( $raw['image_url'] ) ? esc_url_raw( trim( (string) $raw['image_url'] ) ) : '',
			'badge_preset'      => $badge_preset,
			'badge_custom'      => isset( $raw['badge_custom'] ) ? sanitize_text_field( (string) $raw['badge_custom'] ) : '',
			'price'             => isset( $raw['price'] ) ? sanitize_text_field( (string) $raw['price'] ) : '',
			'currency'          => $currency,
			'summary'           => isset( $raw['summary'] ) ? sanitize_textarea_field( (string) $raw['summary'] ) : '',
			'criteria'          => $criteria,
			'manual_score'      => $manual_score,
			'overall_score'     => $overall_score,
			'pros'              => isset( $raw['pros_raw'] ) ? self::sanitize_line_list( (string) $raw['pros_raw'] ) : array(),
			'cons'              => isset( $raw['cons_raw'] ) ? self::sanitize_line_list( (string) $raw['cons_raw'] ) : array(),
			'buy_if'            => isset( $raw['buy_if_raw'] ) ? self::sanitize_line_list( (string) $raw['buy_if_raw'] ) : array(),
			'skip_if'           => isset( $raw['skip_if_raw'] ) ? self::sanitize_line_list( (string) $raw['skip_if_raw'] ) : array(),
			'specs'             => $specs,
			'ctas'              => $ctas,
			'disclosure_mode'   => $disclosure_mode,
			'disclosure_custom' => isset( $raw['disclosure_custom'] ) ? sanitize_text_field( (string) $raw['disclosure_custom'] ) : '',
			'schema_override'   => $schema_override,
		);

		update_post_meta( $post_id, self::META_DATA, $clean_data );
		update_post_meta( $post_id, self::META_ENABLED, $enabled );
		update_post_meta( $post_id, self::META_SCORE, $overall_score );
	}
}
