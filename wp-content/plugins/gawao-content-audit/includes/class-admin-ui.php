<?php
/**
 * Admin UI, Posts list columns & AJAX handlers for Gawao SEO Content Audit.
 *
 * @package Gawao_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Audit_Admin_UI {

	/**
	 * Cached audit rows for current edit.php list query (eliminates N+1 queries).
	 *
	 * @var array<int, object>
	 */
	private static $posts_table_cache = array();

	/**
	 * Shorthand localization helper.
	 *
	 * @param string $text English source string.
	 * @return string
	 */
	private static function t( $text ) {
		return class_exists( 'Gawao_Audit_I18n' ) ? Gawao_Audit_I18n::t( $text ) : $text;
	}

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// Posts & Pages list columns
		add_filter( 'manage_post_posts_columns', array( __CLASS__, 'add_posts_columns' ) );
		add_action( 'manage_post_posts_custom_column', array( __CLASS__, 'render_posts_column' ), 10, 2 );
		add_filter( 'manage_page_posts_columns', array( __CLASS__, 'add_posts_columns' ) );
		add_action( 'manage_page_posts_custom_column', array( __CLASS__, 'render_posts_column' ), 10, 2 );
		add_filter( 'the_posts', array( __CLASS__, 'prime_posts_table_cache' ), 10, 2 );

		// Authenticated admin-only AJAX endpoints
		add_action( 'wp_ajax_gawao_audit_test_gsc', array( __CLASS__, 'ajax_test_gsc' ) );
		add_action( 'wp_ajax_gawao_audit_test_gemini', array( __CLASS__, 'ajax_test_gemini' ) );
		add_action( 'wp_ajax_gawao_audit_test_cron', array( __CLASS__, 'ajax_test_cron' ) );
		add_action( 'wp_ajax_gawao_audit_run_auto_now', array( __CLASS__, 'ajax_run_auto_now' ) );
		add_action( 'wp_ajax_gawao_audit_sync_analytics', array( __CLASS__, 'ajax_sync_analytics' ) );
		add_action( 'wp_ajax_gawao_audit_inspect_batch', array( __CLASS__, 'ajax_inspect_batch' ) );
		add_action( 'wp_ajax_gawao_audit_inspect_one', array( __CLASS__, 'ajax_inspect_one' ) );
		add_action( 'wp_ajax_gawao_audit_submit_index', array( __CLASS__, 'ajax_submit_index' ) );
		add_action( 'wp_ajax_gawao_audit_submit_batch', array( __CLASS__, 'ajax_submit_batch' ) );
		add_action( 'wp_ajax_gawao_audit_ai_analyze', array( __CLASS__, 'ajax_ai_analyze' ) );
		add_action( 'wp_ajax_gawao_audit_post_action', array( __CLASS__, 'ajax_post_action' ) );
		add_action( 'wp_ajax_gawao_audit_bulk_action', array( __CLASS__, 'ajax_bulk_action' ) );
	}

	/**
	 * Register top-level admin menu (Administrators only).
	 */
	public static function register_menu() {
		if ( class_exists( 'Gawao_Suite_Core' ) ) {
			return;
		}
		add_menu_page(
			self::t( 'SEO Content Audit' ),
			self::t( 'Content Audit' ),
			'manage_options',
			'gawao-content-audit',
			array( __CLASS__, 'render_page' ),
			'dashicons-chart-area',
			6
		);
	}

	/**
	 * Enqueue styles and scripts strictly on Content Audit & edit.php pages.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_assets( $hook ) {
		$is_audit_page = ( 'toplevel_page_gawao-content-audit' === $hook )
			|| ( 'gawao_page_gawao-content-audit' === $hook )
			|| ( isset( $_GET['page'] ) && 'gawao-content-audit' === $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $is_audit_page ) {
			wp_enqueue_style(
				'gawao-audit-fonts',
				'https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap',
				array(),
				null
			);
			wp_enqueue_style(
				'gawao-audit-admin',
				GAWAO_AUDIT_URL . 'assets/admin-audit.css',
				array( 'gawao-audit-fonts' ),
				filemtime( GAWAO_AUDIT_DIR . 'assets/admin-audit.css' )
			);
			wp_enqueue_script(
				'gawao-audit-admin',
				GAWAO_AUDIT_URL . 'assets/admin-audit.js',
				array( 'jquery' ),
				filemtime( GAWAO_AUDIT_DIR . 'assets/admin-audit.js' ),
				true
			);
			wp_localize_script(
				'gawao-audit-admin',
				'gawaoAudit',
				array(
					'ajaxurl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'gawao_audit_nonce' ),
					'i18n'    => Gawao_Audit_I18n::js_strings(),
				)
			);
		} elseif ( 'edit.php' === $hook ) {
			wp_enqueue_style(
				'gawao-audit-admin',
				GAWAO_AUDIT_URL . 'assets/admin-audit.css',
				array(),
				filemtime( GAWAO_AUDIT_DIR . 'assets/admin-audit.css' )
			);
		}
	}

	/**
	 * Prime audit cache for edit.php main query in 1 SQL query.
	 *
	 * @param WP_Post[] $posts Posts array.
	 * @param WP_Query  $query Query object.
	 * @return WP_Post[]
	 */
	public static function prime_posts_table_cache( $posts, $query ) {
		global $pagenow;
		if ( 'edit.php' === $pagenow && $query->is_main_query() && ! empty( $posts ) ) {
			$q_type = $query->get( 'post_type' );
			if ( '' === $q_type || in_array( $q_type, array( 'post', 'page' ), true ) ) {
				$ids                     = wp_list_pluck( $posts, 'ID' );
				self::$posts_table_cache = Gawao_Audit_Repository::get_rows_by_ids( $ids );
			}
		}
		return $posts;
	}

	/**
	 * Add Google Index & 28d Traffic columns to Posts table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function add_posts_columns( $columns ) {
		$columns['gawao_gsc_index']   = self::t( 'Google Index' );
		$columns['gawao_gsc_traffic'] = self::t( '28d Search' );
		return $columns;
	}

	/**
	 * Render custom column cells on Posts list table.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Post ID.
	 */
	public static function render_posts_column( $column, $post_id ) {
		if ( 'gawao_gsc_index' !== $column && 'gawao_gsc_traffic' !== $column ) {
			return;
		}
		if ( Gawao_Audit_Repository::is_post_in_inactive_language( $post_id ) ) {
			echo '<span class="gawao-muted">—</span>';
			return;
		}
		$row = isset( self::$posts_table_cache[ $post_id ] ) ? self::$posts_table_cache[ $post_id ] : Gawao_Audit_Repository::get_row( $post_id );

		if ( 'gawao_gsc_index' === $column ) {
			$verdict  = $row ? $row->index_verdict : 'UNCHECKED';
			$coverage = $row ? $row->coverage_state : '';
			echo self::render_verdict_badge( $verdict, $coverage ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( self::is_post_noindex( $post_id ) ) {
				echo ' <span class="gawao-badge gawao-badge-muted">noindex</span>';
			}
		} elseif ( 'gawao_gsc_traffic' === $column ) {
			if ( ! $row || empty( $row->analytics_at ) ) {
				echo '<span class="gawao-muted">—</span>';
			} else {
				echo '<strong>' . esc_html( number_format_i18n( (int) $row->clicks_28d ) ) . '</strong> <span class="gawao-muted">/ ' . esc_html( number_format_i18n( (int) $row->impressions_28d ) ) . '</span>';
			}
		}
	}

	/**
	 * Check whether post has Rank Math noindex set.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_post_noindex( $post_id ) {
		$robots = get_post_meta( $post_id, 'rank_math_robots', true );
		return is_array( $robots ) && in_array( 'noindex', $robots, true );
	}

	/**
	 * Render escaped index verdict badge.
	 *
	 * @param string $verdict  PASS|NEUTRAL|FAIL|UNCHECKED.
	 * @param string $coverage Coverage state tooltip.
	 * @return string
	 */
	public static function render_verdict_badge( $verdict, $coverage = '' ) {
		$title = $coverage ? ' title="' . esc_attr( $coverage ) . '"' : '';
		switch ( $verdict ) {
			case 'PASS':
				return '<span class="gawao-badge gawao-badge-green"' . $title . '>' . esc_html( self::t( 'Indexed' ) ) . '</span>';
			case 'NEUTRAL':
				return '<span class="gawao-badge gawao-badge-amber"' . $title . '>' . esc_html( self::t( 'Not Indexed' ) ) . '</span>';
			case 'FAIL':
				return '<span class="gawao-badge gawao-badge-red"' . $title . '>' . esc_html( self::t( 'Error' ) ) . '</span>';
			default:
				return '<span class="gawao-badge gawao-badge-muted">' . esc_html( self::t( 'Unchecked' ) ) . '</span>';
		}
	}

	/**
	 * Render AI action badge label.
	 *
	 * @param string $action AI action key.
	 * @return string
	 */
	public static function format_ai_action( $action ) {
		$labels = array(
			'keep_refresh'     => array( 'Keep & Refresh', 'blue' ),
			'fix_ctr'          => array( 'Fix Title / CTR', 'purple' ),
			'boost_index'      => array( 'Boost Index', 'amber' ),
			'merge'            => array( 'Merge Post', 'amber' ),
			'noindex_or_prune' => array( 'Noindex / Prune', 'red' ),
		);
		if ( ! isset( $labels[ $action ] ) ) {
			return '<span class="gawao-muted">—</span>';
		}
		return '<span class="gawao-badge gawao-badge-' . esc_attr( $labels[ $action ][1] ) . '">' . esc_html( self::t( $labels[ $action ][0] ) ) . '</span>';
	}

	/**
	 * Crisp inline SVG icons for row action buttons.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	private static function svg_icon( $name ) {
		$icons = array(
			'inspect'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/></svg>',
			'submit'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>',
			'ai'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>',
			'gsc'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>',
			'noindex'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>',
			'index'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
			'draft'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></svg>',
		);
		return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
	}

	/**
	 * Handle Settings POST save.
	 *
	 * @return string|null Notice message.
	 */
	private static function maybe_save_settings() {
		if ( empty( $_POST['gawao_audit_save_settings'] ) ) {
			return null;
		}
		check_admin_referer( 'gawao_audit_settings_save' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'gawao-audit' ), 403 );
		}

		$property = isset( $_POST['gawao_audit_gsc_property'] ) ? sanitize_text_field( wp_unslash( $_POST['gawao_audit_gsc_property'] ) ) : '';
		update_option( 'gawao_audit_gsc_property', $property, false );

		if ( ! empty( $_POST['gawao_audit_clear_sa'] ) ) {
			delete_option( 'gawao_audit_gsc_sa_json' );
			delete_transient( 'gawao_audit_gsc_token' );
			delete_transient( 'gawao_audit_indexing_token' );
		} elseif ( ! empty( $_POST['gawao_audit_gsc_sa_json'] ) ) {
			$raw_json = trim( (string) wp_unslash( $_POST['gawao_audit_gsc_sa_json'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$decoded  = json_decode( $raw_json, true );
			if ( is_array( $decoded ) && ! empty( $decoded['client_email'] ) && ! empty( $decoded['private_key'] ) ) {
				update_option( 'gawao_audit_gsc_sa_json', $raw_json, false );
				delete_transient( 'gawao_audit_gsc_token' );
				delete_transient( 'gawao_audit_indexing_token' );
			} else {
				return 'error:Invalid Service Account JSON. Make sure it contains client_email and private_key.';
			}
		}

		if ( ! empty( $_POST['gawao_audit_clear_gemini'] ) ) {
			delete_option( 'gawao_audit_gemini_api_key' );
			delete_option( 'gawao_audit_gemini_models_cache' );
		} elseif ( ! empty( $_POST['gawao_audit_gemini_api_key'] ) ) {
			$api_key = sanitize_text_field( wp_unslash( $_POST['gawao_audit_gemini_api_key'] ) );
			update_option( 'gawao_audit_gemini_api_key', $api_key, false );
		}

		if ( ! empty( $_POST['gawao_audit_gemini_model'] ) ) {
			$model = sanitize_text_field( wp_unslash( $_POST['gawao_audit_gemini_model'] ) );
			if ( preg_match( '/^[a-zA-Z0-9._-]+$/', $model ) ) {
				update_option( 'gawao_audit_gemini_model', $model, false );
			}
		}

		$allowed_ai_langs = array( 'auto', 'en', 'th', 'vi', 'zh', 'ja', 'de', 'fr', 'es' );
		$ai_lang          = isset( $_POST['gawao_audit_ai_lang'] ) ? sanitize_key( wp_unslash( $_POST['gawao_audit_ai_lang'] ) ) : 'auto';
		if ( ! in_array( $ai_lang, $allowed_ai_langs, true ) ) {
			$ai_lang = 'auto';
		}
		update_option( 'gawao_audit_ai_lang', $ai_lang, false );

		$cron_enabled = ! empty( $_POST['gawao_audit_cron_enabled'] ) ? '1' : '0';
		update_option( 'gawao_audit_cron_enabled', $cron_enabled, false );

		$allowed_schedules = array( 'gawao_15min', 'hourly', 'gawao_6hours', 'twicedaily', 'daily' );
		$cron_schedule     = isset( $_POST['gawao_audit_cron_schedule'] ) ? sanitize_key( wp_unslash( $_POST['gawao_audit_cron_schedule'] ) ) : 'hourly';
		if ( ! in_array( $cron_schedule, $allowed_schedules, true ) ) {
			$cron_schedule = 'hourly';
		}
		update_option( 'gawao_audit_cron_schedule', $cron_schedule, false );

		$quota_cap = min( 1900, max( 10, absint( $_POST['gawao_audit_daily_quota_cap'] ?? 500 ) ) );
		update_option( 'gawao_audit_daily_quota_cap', $quota_cap, false );

		$cron_batch = min( 50, max( 5, absint( $_POST['gawao_audit_cron_batch_size'] ?? 15 ) ) );
		update_option( 'gawao_audit_cron_batch_size', $cron_batch, false );

		$reinspect_days = min( 90, max( 1, absint( $_POST['gawao_audit_reinspect_days'] ?? 7 ) ) );
		update_option( 'gawao_audit_reinspect_days', $reinspect_days, false );

		$unindexed_hours = min( 168, max( 6, absint( $_POST['gawao_audit_unindexed_reinspect_hours'] ?? 24 ) ) );
		update_option( 'gawao_audit_unindexed_reinspect_hours', $unindexed_hours, false );

		$zombie_days = min( 365, max( 7, absint( $_POST['gawao_audit_zombie_days'] ?? 30 ) ) );
		update_option( 'gawao_audit_zombie_days', $zombie_days, false );

		$auto_submit = ! empty( $_POST['gawao_audit_auto_submit_enabled'] ) ? '1' : '0';
		update_option( 'gawao_audit_auto_submit_enabled', $auto_submit, false );

		$submit_cap = min( 190, max( 1, absint( $_POST['gawao_audit_daily_submit_cap'] ?? 30 ) ) );
		update_option( 'gawao_audit_daily_submit_cap', $submit_cap, false );

		$submit_cooldown = min( 90, max( 3, absint( $_POST['gawao_audit_submit_cooldown_days'] ?? 14 ) ) );
		update_option( 'gawao_audit_submit_cooldown_days', $submit_cooldown, false );

		if ( function_exists( 'gawao_audit_reschedule_crons' ) ) {
			gawao_audit_reschedule_crons();
		}

		return 'success:' . self::t( 'Settings saved & automation schedule updated.' );
	}

	/**
	 * Render main admin page (Dashboard + Settings tabs).
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice = self::maybe_save_settings();
		$tab    = isset( $_GET['tab'] ) && 'settings' === $_GET['tab'] ? 'settings' : 'dashboard';
		$gsc    = new Gawao_Audit_GSC_Client();
		$ai     = new Gawao_Audit_AI_Advisor();
		?>
		<div class="wrap gawao-audit-wrap">
			<div class="gawao-audit-header">
				<div>
					<h1><?php echo esc_html( self::t( 'SEO Content Audit' ) ); ?> <span class="gawao-version-pill">v<?php echo esc_html( GAWAO_AUDIT_VERSION ); ?></span></h1>
					<p class="gawao-audit-sub"><?php echo esc_html( self::t( 'Google Search Console Indexing, 28-Day Search Traffic & Gemini AI Recommendations' ) ); ?></p>
				</div>
				<div class="gawao-audit-header-nav">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-content-audit&tab=dashboard' ) ); ?>" class="gawao-tab-pill <?php echo 'dashboard' === $tab ? 'is-active' : ''; ?>">
						<span class="dashicons dashicons-chart-bar"></span> <?php echo esc_html( self::t( 'Dashboard' ) ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-content-audit&tab=settings' ) ); ?>" class="gawao-tab-pill <?php echo 'settings' === $tab ? 'is-active' : ''; ?>">
						<span class="dashicons dashicons-admin-generic"></span> <?php echo esc_html( self::t( 'Settings & Setup Guide' ) ); ?>
					</a>
				</div>
			</div>

			<?php if ( $notice ) :
				$parts = explode( ':', $notice, 2 );
				$type  = 'error' === $parts[0] ? 'notice-error' : 'notice-success';
				?>
				<div class="notice <?php echo esc_attr( $type ); ?> is-dismissible" style="margin: 0 0 16px;">
					<p><?php echo esc_html( $parts[1] ?? '' ); ?></p>
				</div>
			<?php endif; ?>

			<div id="gawao-audit-toast" class="gawao-audit-toast" role="status" aria-live="polite"></div>

			<?php
			if ( 'settings' === $tab ) {
				self::render_settings_tab( $gsc, $ai );
			} else {
				self::render_dashboard_tab( $gsc, $ai );
			}
			?>

			<div class="gawao-audit-footer">
				<span>Gawao SEO Content Audit v<?php echo esc_html( GAWAO_AUDIT_VERSION ); ?></span>
				<span>·</span>
				<span><?php echo esc_html( self::t( 'Plugin by' ) ); ?> <a href="https://gawao.com" target="_blank" rel="noopener"><strong><?php echo esc_html( self::t( 'Gawao' ) ); ?></strong></a></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Dashboard Tab.
	 *
	 * @param Gawao_Audit_GSC_Client $gsc GSC client.
	 * @param Gawao_Audit_AI_Advisor $ai  AI advisor.
	 */
	private static function render_dashboard_tab( $gsc, $ai ) {
		$bucket      = isset( $_GET['bucket'] ) ? sanitize_key( $_GET['bucket'] ) : 'all';
		$type_filter = isset( $_GET['type_filter'] ) ? sanitize_key( $_GET['type_filter'] ) : '';
		if ( ! in_array( $type_filter, array( 'post', 'page' ), true ) ) {
			$type_filter = '';
		}
		$lang           = isset( $_GET['lang_filter'] ) ? sanitize_key( $_GET['lang_filter'] ) : '';
		$inactive_langs = Gawao_Audit_Repository::get_inactive_language_slugs();
		if ( '' !== $lang && in_array( $lang, $inactive_langs, true ) ) {
			$lang = '';
		}
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'date';
		$order   = ( isset( $_GET['order'] ) && strtoupper( $_GET['order'] ) === 'ASC' ) ? 'ASC' : 'DESC';
		$paged   = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );

		$counts  = Gawao_Audit_Repository::get_summary_counts( $lang, $type_filter );
		$results = Gawao_Audit_Repository::query_posts(
			array(
				'bucket'    => $bucket,
				'post_type' => $type_filter,
				'lang'      => $lang,
				'search'    => $search,
				'orderby'   => $orderby,
				'order'     => $order,
				'paged'     => $paged,
				'per_page'  => 25,
			)
		);

		$quota_used        = $gsc->get_today_quota_used();
		$quota_cap         = absint( get_option( 'gawao_audit_daily_quota_cap', 500 ) );
		$submit_quota_used = $gsc->get_today_indexing_quota_used();
		$submit_quota_cap  = absint( get_option( 'gawao_audit_daily_submit_cap', 30 ) );
		$last_sync         = get_option( 'gawao_audit_last_analytics_sync', '' );
		$cron_enabled      = '1' === (string) get_option( 'gawao_audit_cron_enabled', '1' );
		$auto_submit_on    = '1' === (string) get_option( 'gawao_audit_auto_submit_enabled', '0' );
		$cron_schedule     = (string) get_option( 'gawao_audit_cron_schedule', 'hourly' );
		$cron_batch        = absint( get_option( 'gawao_audit_cron_batch_size', 15 ) );
		$cron_health       = function_exists( 'gawao_audit_get_cron_health' ) ? gawao_audit_get_cron_health() : array( 'status' => 'ok', 'next_auto' => false );
		$next_auto_ts      = $cron_health['next_auto'];
		$last_cron_run     = get_option( 'gawao_audit_last_cron_run', array() );
		$schedule_labels   = array(
			'gawao_15min'  => self::t( 'Every 15 min' ),
			'hourly'       => self::t( 'Hourly' ),
			'gawao_6hours' => self::t( 'Every 6h' ),
			'twicedaily'   => self::t( 'Twice daily' ),
			'daily'        => self::t( 'Daily' ),
		);
		$schedule_label = isset( $schedule_labels[ $cron_schedule ] ) ? $schedule_labels[ $cron_schedule ] : self::t( 'Hourly' );
		$base_url       = admin_url( 'admin.php?page=gawao-content-audit&tab=dashboard' );
		?>

		<?php if ( ! $gsc->is_configured() ) : ?>
			<div class="gawao-audit-callout">
				<div>
					<strong><?php echo esc_html( self::t( 'Connect Google Search Console to start auditing' ) ); ?></strong>
					<p><?php echo esc_html( self::t( 'Add your GSC Property URL and Service Account JSON in Settings to sync 28-day search traffic and check Google index status automatically.' ) ); ?></p>
				</div>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-content-audit&tab=settings' ) ); ?>" class="button button-primary"><?php echo esc_html( self::t( 'Open Settings & Setup Guide' ) ); ?></a>
			</div>
		<?php endif; ?>

		<!-- KPI Summary Cards -->
		<?php
		$total_kpi_label = 'page' === $type_filter
			? self::t( 'Published Pages' )
			: ( 'post' === $type_filter ? self::t( 'Published Posts' ) : self::t( 'Published Content' ) );
		?>
		<div class="gawao-kpi-grid">
			<a href="<?php echo esc_url( add_query_arg( array( 'bucket' => 'all', 'lang_filter' => $lang, 'type_filter' => $type_filter ), $base_url ) ); ?>" class="gawao-kpi-card <?php echo 'all' === $bucket ? 'is-selected' : ''; ?>">
				<span class="gawao-kpi-label"><?php echo esc_html( $total_kpi_label ); ?></span>
				<strong class="gawao-kpi-val"><?php echo esc_html( number_format_i18n( $counts['total'] ) ); ?></strong>
				<span class="gawao-kpi-meta"><?php echo esc_html( number_format_i18n( $counts['unchecked'] ) . ' ' . self::t( 'unchecked' ) ); ?></span>
			</a>
			<a href="<?php echo esc_url( add_query_arg( array( 'bucket' => 'indexed', 'lang_filter' => $lang, 'type_filter' => $type_filter ), $base_url ) ); ?>" class="gawao-kpi-card kpi-green <?php echo 'indexed' === $bucket ? 'is-selected' : ''; ?>">
				<span class="gawao-kpi-label"><?php echo esc_html( self::t( 'Indexed in Google' ) ); ?></span>
				<strong class="gawao-kpi-val"><?php echo esc_html( number_format_i18n( $counts['indexed'] ) ); ?></strong>
				<span class="gawao-kpi-meta"><?php echo esc_html( self::t( 'Verdict: PASS' ) ); ?></span>
			</a>
			<a href="<?php echo esc_url( add_query_arg( array( 'bucket' => 'zombie', 'lang_filter' => $lang, 'type_filter' => $type_filter ), $base_url ) ); ?>" class="gawao-kpi-card kpi-red <?php echo 'zombie' === $bucket ? 'is-selected' : ''; ?>">
				<span class="gawao-kpi-label"><?php echo esc_html( self::t( 'Zombie (Not Indexed & 0 Traffic)' ) ); ?></span>
				<strong class="gawao-kpi-val"><?php echo esc_html( number_format_i18n( $counts['zombie'] ) ); ?></strong>
				<span class="gawao-kpi-meta"><?php echo esc_html( self::t( 'Candidates to refresh / noindex / prune' ) ); ?></span>
			</a>
			<a href="<?php echo esc_url( add_query_arg( array( 'bucket' => 'not_indexed', 'lang_filter' => $lang, 'type_filter' => $type_filter ), $base_url ) ); ?>" class="gawao-kpi-card kpi-amber <?php echo 'not_indexed' === $bucket ? 'is-selected' : ''; ?>">
				<span class="gawao-kpi-label"><?php echo esc_html( self::t( 'All Not Indexed' ) ); ?></span>
				<strong class="gawao-kpi-val"><?php echo esc_html( number_format_i18n( $counts['not_indexed'] ) ); ?></strong>
				<span class="gawao-kpi-meta"><?php echo esc_html( self::t( 'Waiting / Crawled / Excluded' ) ); ?></span>
			</a>
			<a href="<?php echo esc_url( add_query_arg( array( 'bucket' => 'low_ctr', 'lang_filter' => $lang, 'type_filter' => $type_filter ), $base_url ) ); ?>" class="gawao-kpi-card kpi-purple <?php echo 'low_ctr' === $bucket ? 'is-selected' : ''; ?>">
				<span class="gawao-kpi-label"><?php echo esc_html( self::t( 'Low CTR Opportunities' ) ); ?></span>
				<strong class="gawao-kpi-val"><?php echo esc_html( number_format_i18n( $counts['low_ctr'] ) ); ?></strong>
				<span class="gawao-kpi-meta"><?php echo esc_html( self::t( 'Indexed, 50+ Imp, CTR < 1.5%' ) ); ?></span>
			</a>
		</div>

		<!-- Action & Sync Bar -->
		<div class="gawao-toolbar-card">
			<div class="gawao-toolbar-left">
				<button type="button" id="gawao-btn-sync-analytics" class="button button-primary" <?php disabled( ! $gsc->is_configured() ); ?>>
					<span class="dashicons dashicons-update"></span> <?php echo esc_html( self::t( 'Sync 28d Traffic (GSC)' ) ); ?>
				</button>
				<button type="button" id="gawao-btn-inspect-batch" class="button" <?php disabled( ! $gsc->is_configured() ); ?>>
					<span class="dashicons dashicons-visibility"></span> <?php echo esc_html( self::t( 'Inspect Next 15 URLs' ) ); ?>
				</button>
				<span class="gawao-toolbar-meta">
					<?php echo esc_html( self::t( 'Daily Inspection Quota:' ) ); ?> <strong id="gawao-quota-used"><?php echo esc_html( $quota_used ); ?></strong> / <?php echo esc_html( $quota_cap ); ?>
					<?php if ( $last_sync ) : ?>
						&nbsp;·&nbsp; <?php echo esc_html( self::t( 'Last traffic sync:' ) ); ?> <?php echo esc_html( $last_sync ); ?>
					<?php endif; ?>
				</span>
			</div>

			<form method="get" class="gawao-filter-form">
				<input type="hidden" name="page" value="gawao-content-audit" />
				<input type="hidden" name="tab" value="dashboard" />
				<input type="hidden" name="bucket" value="<?php echo esc_attr( $bucket ); ?>" />
				<select name="type_filter" onchange="this.form.submit()">
					<option value="" <?php selected( $type_filter, '' ); ?>><?php echo esc_html( self::t( 'All Content' ) ); ?></option>
					<option value="post" <?php selected( $type_filter, 'post' ); ?>><?php echo esc_html( self::t( 'Posts Only' ) ); ?></option>
					<option value="page" <?php selected( $type_filter, 'page' ); ?>><?php echo esc_html( self::t( 'Pages Only' ) ); ?></option>
				</select>
				<?php if ( function_exists( 'pll_languages_list' ) ) :
					$langs = array_values( array_diff( (array) pll_languages_list( array( 'fields' => 'slug' ) ), $inactive_langs ) );
					?>
					<select name="lang_filter" onchange="this.form.submit()">
						<option value=""><?php echo esc_html( self::t( 'All Languages' ) ); ?></option>
						<?php foreach ( $langs as $lg ) : ?>
							<option value="<?php echo esc_attr( $lg ); ?>" <?php selected( $lang, $lg ); ?>><?php echo esc_html( strtoupper( $lg ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
				<select name="orderby" onchange="this.form.submit()">
					<option value="date" <?php selected( $orderby, 'date' ); ?>><?php echo esc_html( self::t( 'Sort: Publish Date' ) ); ?></option>
					<option value="clicks" <?php selected( $orderby, 'clicks' ); ?>><?php echo esc_html( self::t( 'Sort: 28d Clicks' ) ); ?></option>
					<option value="impressions" <?php selected( $orderby, 'impressions' ); ?>><?php echo esc_html( self::t( 'Sort: 28d Impressions' ) ); ?></option>
					<option value="position" <?php selected( $orderby, 'position' ); ?>><?php echo esc_html( self::t( 'Sort: Avg Position' ) ); ?></option>
				</select>
				<select name="order" onchange="this.form.submit()">
					<option value="DESC" <?php selected( $order, 'DESC' ); ?>><?php echo esc_html( self::t( 'High → Low / Newest' ) ); ?></option>
					<option value="ASC" <?php selected( $order, 'ASC' ); ?>><?php echo esc_html( self::t( 'Low → High / Oldest' ) ); ?></option>
				</select>
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr( self::t( 'Search title...' ) ); ?>" />
				<button type="submit" class="button"><?php echo esc_html( self::t( 'Filter' ) ); ?></button>
			</form>
		</div>

		<!-- Automation & Indexing Status Strip -->
		<div class="gawao-auto-bar">
			<div class="gawao-auto-bar-left">
				<span class="gawao-auto-pill <?php echo $cron_enabled ? 'is-on' : 'is-off'; ?>">
					<?php echo esc_html( self::t( 'Auto-Inspect:' ) ); ?> <?php echo $cron_enabled ? esc_html( $schedule_label . ' · ' . $cron_batch . ' ' . self::t( 'URLs/run' ) ) : esc_html( self::t( 'OFF' ) ); ?>
				</span>
				<span class="gawao-auto-pill <?php echo $auto_submit_on ? 'is-on' : 'is-off'; ?>">
					<?php echo esc_html( self::t( 'Auto-Submit Index:' ) ); ?> <?php echo esc_html( $auto_submit_on ? self::t( 'ON' ) : self::t( 'OFF' ) ); ?>
				</span>
				<?php if ( 'warn' === $cron_health['status'] ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-content-audit&tab=settings#gawao-cron-health' ) ); ?>" class="gawao-auto-pill is-warn" style="text-decoration:none;">
						WP-Cron: <?php echo esc_html( self::t( 'Needs Attention' ) ); ?>
					</a>
				<?php elseif ( 'external' === $cron_health['status'] ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-content-audit&tab=settings#gawao-cron-health' ) ); ?>" class="gawao-auto-pill is-info" style="text-decoration:none;">
						<?php echo esc_html( self::t( 'External Cron Mode' ) ); ?>
					</a>
				<?php endif; ?>
				<span class="gawao-auto-meta">
					<?php echo esc_html( self::t( 'Indexing Quota Today:' ) ); ?> <strong id="gawao-submit-quota-used"><?php echo esc_html( $submit_quota_used ); ?></strong> / <?php echo esc_html( $submit_quota_cap ); ?>
				</span>
				<?php if ( $cron_enabled && $next_auto_ts ) : ?>
					<span class="gawao-auto-meta">
						<?php echo esc_html( self::t( 'Next Auto-Run:' ) ); ?> <strong><?php echo esc_html( wp_date( 'm/d H:i', $next_auto_ts ) ); ?></strong>
					</span>
				<?php endif; ?>
				<?php if ( is_array( $last_cron_run ) && ! empty( $last_cron_run['ran_at'] ) ) : ?>
					<span class="gawao-auto-meta">
						<?php echo esc_html( self::t( 'Last Auto-Run:' ) ); ?> <?php echo esc_html( mysql2date( 'm/d H:i', $last_cron_run['ran_at'] ) ); ?>
						(<?php echo esc_html( (int) ( $last_cron_run['inspected'] ?? 0 ) . ' ' . self::t( 'inspected' ) ); ?><?php echo ! empty( $last_cron_run['submitted'] ) ? ', ' . esc_html( (int) $last_cron_run['submitted'] . ' ' . self::t( 'submitted' ) ) : ''; ?>)
					</span>
				<?php endif; ?>
			</div>
			<div class="gawao-auto-bar-right">
				<button type="button" id="gawao-btn-submit-batch" class="button button-small" <?php disabled( ! $gsc->is_configured() || 0 === $counts['not_indexed'] ); ?>>
					<?php echo esc_html( self::t( 'Submit Unindexed Batch' ) ); ?>
				</button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=gawao-content-audit&tab=settings#gawao-automation' ) ); ?>" class="gawao-auto-link"><?php echo esc_html( self::t( 'Schedule Settings →' ) ); ?></a>
			</div>
		</div>

		<!-- Contextual Bulk Action Bar (shown when 1+ posts are checked) -->
		<div id="gawao-bulk-bar" class="gawao-bulk-bar" hidden>
			<div class="gawao-bulk-left">
				<span class="gawao-bulk-count-pill"><strong id="gawao-bulk-count">0</strong> <?php echo esc_html( self::t( 'selected' ) ); ?></span>
				<button type="button" id="gawao-bulk-clear" class="button-link gawao-bulk-clear"><?php echo esc_html( self::t( 'Clear selection' ) ); ?></button>
			</div>
			<div class="gawao-bulk-right">
				<select id="gawao-bulk-action" aria-label="<?php echo esc_attr( self::t( 'Bulk action' ) ); ?>">
					<option value=""><?php echo esc_html( self::t( '— Select Bulk Action —' ) ); ?></option>
					<option value="submit" <?php disabled( ! $gsc->is_configured() ); ?>><?php echo esc_html( self::t( 'Submit to Google Index' ) ); ?></option>
					<option value="draft"><?php echo esc_html( self::t( 'Move to Draft' ) ); ?></option>
					<option value="trash"><?php echo esc_html( self::t( 'Move to Trash' ) ); ?></option>
					<option value="delete"><?php echo esc_html( self::t( 'Delete Permanently' ) ); ?></option>
				</select>
				<button type="button" id="gawao-bulk-apply" class="button button-primary" disabled><?php echo esc_html( self::t( 'Apply' ) ); ?></button>
			</div>
		</div>

		<!-- Audit Data Table -->
		<div class="gawao-table-card">
			<table class="gawao-audit-table">
				<thead>
					<tr>
						<th class="gawao-col-check">
							<input type="checkbox" id="gawao-select-all" aria-label="<?php echo esc_attr( self::t( 'Select all posts on this page' ) ); ?>" />
						</th>
						<th style="width: 37%;"><?php echo esc_html( self::t( 'Article' ) ); ?></th>
						<th style="width: 18%;"><?php echo esc_html( self::t( 'Google Index Status' ) ); ?></th>
						<th style="width: 15%;"><?php echo esc_html( self::t( '28d Search Traffic' ) ); ?></th>
						<th style="width: 12%;"><?php echo esc_html( self::t( 'AI Verdict' ) ); ?></th>
						<th style="width: 16%; text-align: right;"><?php echo esc_html( self::t( 'Actions' ) ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $results['items'] ) ) : ?>
						<tr>
							<td colspan="6" style="text-align: center; padding: 36px; color: #64748b;">
								<?php echo esc_html( self::t( 'No posts match the current filter.' ) ); ?>
							</td>
						</tr>
					<?php else : ?>
						<?php foreach ( $results['items'] as $item ) :
							$pid        = (int) $item->ID;
							$edit_url   = get_edit_post_link( $pid );
							$view_url   = get_permalink( $pid );
							$insp_url   = $gsc->get_post_inspection_url( $pid );
							$gsc_link   = $gsc->get_gsc_deeplink( $insp_url );
							$lang_slug  = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $pid, 'slug' ) : '';
							$post_lang  = strtoupper( $lang_slug );
							$post_meta  = self::build_post_meta_payload( $pid );
							$noindex    = self::is_post_noindex( $pid );
							$has_ai     = ! empty( $item->ai_recommendation );
							$tip_insp   = self::t( 'Inspect Google Index now' );
							$tip_sub    = self::t( 'Submit URL to Google Indexing API' );
							$tip_ai     = self::t( 'Get Gemini AI SEO Recommendation' );
							$tip_gsc    = self::t( 'Open in Google Search Console' );
							$tip_ni     = $noindex ? self::t( 'Restore to index (Rank Math)' ) : self::t( 'Set to noindex (Rank Math)' );
							$tip_draft  = self::t( 'Move post to Draft' );
							?>
							<tr data-post-id="<?php echo esc_attr( $pid ); ?>" data-post-meta="<?php echo esc_attr( wp_json_encode( $post_meta, JSON_UNESCAPED_UNICODE ) ); ?>">
								<td class="gawao-col-check">
									<input type="checkbox" class="gawao-row-check" value="<?php echo esc_attr( $pid ); ?>" aria-label="<?php echo esc_attr( sprintf( self::t( 'Select %s' ), $item->post_title ) ); ?>" />
								</td>
								<td>
									<div class="gawao-post-title-row">
										<?php if ( $post_lang ) : ?>
											<span class="gawao-lang-pill" title="<?php echo esc_attr( $post_lang ); ?>">
												<?php echo Gawao_Audit_I18n::render_flag_svg( $lang_slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<span><?php echo esc_html( $post_lang ); ?></span>
											</span>
										<?php endif; ?>
										<?php if ( isset( $item->post_type ) && 'page' === $item->post_type ) : ?>
											<span class="gawao-type-pill"><?php echo esc_html( self::t( 'Page' ) ); ?></span>
										<?php endif; ?>
										<a href="<?php echo esc_url( $edit_url ); ?>" class="gawao-post-title" target="_blank"><?php echo esc_html( $item->post_title ); ?></a>
									</div>
									<div class="gawao-post-meta">
										<span><?php echo esc_html( self::t( 'Published:' ) ); ?> <?php echo esc_html( mysql2date( 'Y-m-d', $item->post_date ) ); ?></span>
										<span>·</span>
										<a href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( self::t( 'View' ) ); ?></a>
										<?php if ( $noindex ) : ?>
											<span class="gawao-badge gawao-badge-muted gawao-noindex-pill">noindex</span>
										<?php endif; ?>
									</div>
								</td>
								<td class="gawao-col-index">
									<?php echo self::render_verdict_badge( $item->index_verdict, $item->coverage_state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php if ( ! empty( $item->coverage_state ) ) : ?>
										<div class="gawao-coverage-text"><?php echo esc_html( $item->coverage_state ); ?></div>
									<?php endif; ?>
									<?php if ( ! empty( $item->inspected_at ) ) : ?>
										<div class="gawao-small-time"><?php echo esc_html( self::t( 'Checked:' ) ); ?> <?php echo esc_html( mysql2date( 'm/d H:i', $item->inspected_at ) ); ?></div>
									<?php endif; ?>
									<?php if ( ! empty( $item->index_submitted_at ) ) : ?>
										<div class="gawao-submitted-tag"><?php echo esc_html( self::t( 'Submitted:' ) ); ?> <?php echo esc_html( mysql2date( 'm/d H:i', $item->index_submitted_at ) ); ?></div>
									<?php endif; ?>
								</td>
								<td>
									<div class="gawao-metrics-row">
										<span><strong><?php echo esc_html( number_format_i18n( (int) $item->clicks_28d ) ); ?></strong> <?php echo esc_html( self::t( 'clicks' ) ); ?></span>
										<span><strong><?php echo esc_html( number_format_i18n( (int) $item->impressions_28d ) ); ?></strong> <?php echo esc_html( self::t( 'imp' ) ); ?></span>
									</div>
									<div class="gawao-small-time">
										CTR: <?php echo esc_html( round( (float) $item->ctr_28d * 100, 1 ) ); ?>%
										<?php if ( (float) $item->position_28d > 0 ) : ?>
											· <?php echo esc_html( self::t( 'Pos:' ) ); ?> <?php echo esc_html( round( (float) $item->position_28d, 1 ) ); ?>
										<?php endif; ?>
									</div>
								</td>
								<td class="gawao-col-ai">
									<?php if ( $has_ai ) : ?>
										<button type="button" class="gawao-ai-view-btn" data-post-id="<?php echo esc_attr( $pid ); ?>" data-post-title="<?php echo esc_attr( $item->post_title ); ?>" data-ai="<?php echo esc_attr( $item->ai_recommendation ); ?>">
											<?php echo self::format_ai_action( $item->ai_action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
									<?php else : ?>
										<span class="gawao-muted">—</span>
									<?php endif; ?>
								</td>
								<td class="gawao-col-actions">
									<div class="gawao-row-actions">
										<button type="button" class="gawao-icon-btn is-blue gawao-act-inspect" data-post-id="<?php echo esc_attr( $pid ); ?>" data-tip="<?php echo esc_attr( $tip_insp ); ?>" title="<?php echo esc_attr( $tip_insp ); ?>" aria-label="<?php echo esc_attr( $tip_insp ); ?>" <?php disabled( ! $gsc->is_configured() ); ?>>
											<?php echo self::svg_icon( 'inspect' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
										<?php if ( 'PASS' !== $item->index_verdict ) : ?>
											<button type="button" class="gawao-icon-btn is-emerald gawao-act-submit" data-post-id="<?php echo esc_attr( $pid ); ?>" data-tip="<?php echo esc_attr( $tip_sub ); ?>" title="<?php echo esc_attr( $tip_sub ); ?>" aria-label="<?php echo esc_attr( $tip_sub ); ?>" <?php disabled( ! $gsc->is_configured() || $noindex ); ?>>
												<?php echo self::svg_icon( 'submit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</button>
										<?php endif; ?>
										<button type="button" class="gawao-icon-btn is-purple gawao-act-ai" data-post-id="<?php echo esc_attr( $pid ); ?>" data-post-title="<?php echo esc_attr( $item->post_title ); ?>" data-tip="<?php echo esc_attr( $tip_ai ); ?>" title="<?php echo esc_attr( $tip_ai ); ?>" aria-label="<?php echo esc_attr( $tip_ai ); ?>" <?php disabled( ! $ai->is_configured() ); ?>>
											<?php echo self::svg_icon( 'ai' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
										<a href="<?php echo esc_url( $gsc_link ); ?>" target="_blank" rel="noopener" class="gawao-icon-btn is-slate" data-tip="<?php echo esc_attr( $tip_gsc ); ?>" title="<?php echo esc_attr( $tip_gsc ); ?>" aria-label="<?php echo esc_attr( $tip_gsc ); ?>">
											<?php echo self::svg_icon( 'gsc' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</a>
										<button type="button" class="gawao-icon-btn is-amber gawao-act-noindex <?php echo $noindex ? 'is-active' : ''; ?>" data-post-id="<?php echo esc_attr( $pid ); ?>" data-mode="<?php echo $noindex ? 'index' : 'noindex'; ?>" data-tip="<?php echo esc_attr( $tip_ni ); ?>" title="<?php echo esc_attr( $tip_ni ); ?>" aria-label="<?php echo esc_attr( $tip_ni ); ?>">
											<?php echo self::svg_icon( $noindex ? 'index' : 'noindex' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
										<button type="button" class="gawao-icon-btn is-red gawao-act-draft" data-post-id="<?php echo esc_attr( $pid ); ?>" data-tip="<?php echo esc_attr( $tip_draft ); ?>" title="<?php echo esc_attr( $tip_draft ); ?>" aria-label="<?php echo esc_attr( $tip_draft ); ?>">
											<?php echo self::svg_icon( 'draft' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<?php if ( $results['pages'] > 1 ) : ?>
				<div class="gawao-pagination">
					<span><?php echo esc_html( self::t( 'Showing page' ) . ' ' . $paged . ' ' . self::t( 'of' ) . ' ' . $results['pages'] . ' (' . number_format_i18n( $results['total'] ) . ' ' . self::t( 'posts' ) . ')' ); ?></span>
					<div class="gawao-page-links">
						<?php
						for ( $p = max( 1, $paged - 3 ); $p <= min( $results['pages'], $paged + 3 ); $p++ ) {
							$url = add_query_arg(
								array(
									'bucket'      => $bucket,
									'lang_filter' => $lang,
									's'           => $search,
									'orderby'     => $orderby,
									'order'       => $order,
									'paged'       => $p,
								),
								$base_url
							);
							printf(
								'<a href="%s" class="button button-small %s">%d</a>',
								esc_url( $url ),
								$p === $paged ? 'button-primary' : '',
								(int) $p
							);
						}
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<!-- AI Recommendation Modal -->
		<div id="gawao-ai-modal" class="gawao-ai-modal" hidden>
			<div class="gawao-ai-modal-backdrop"></div>
			<div class="gawao-ai-modal-panel" role="dialog" aria-modal="true" aria-labelledby="gawao-ai-modal-title">
				<div class="gawao-ai-modal-header">
					<div class="gawao-ai-modal-head-text">
						<span class="gawao-ai-eyebrow">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 5.3L19 10l-5.1 1.7L12 17l-1.9-5.3L5 10l5.1-1.7L12 3z"/></svg>
							<?php echo esc_html( self::t( 'Gemini AI SEO Audit' ) ); ?>
							<span id="gawao-ai-modal-analyzed" class="gawao-ai-analyzed-time"></span>
						</span>
						<h2 id="gawao-ai-modal-title"><?php echo esc_html( self::t( 'Gemini AI SEO Recommendation' ) ); ?></h2>
					</div>
					<button type="button" class="gawao-ai-modal-close" aria-label="<?php echo esc_attr( self::t( 'Close' ) ); ?>">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
					</button>
				</div>
				<div id="gawao-ai-modal-meta" class="gawao-ai-meta-bar"></div>
				<div id="gawao-ai-modal-body" class="gawao-ai-modal-body"></div>
				<div class="gawao-ai-modal-footer">
					<div class="gawao-ai-footer-left">
						<button type="button" id="gawao-ai-reanalyze-btn" class="button">
							<?php echo esc_html( self::t( 'Re-analyze with AI' ) ); ?>
						</button>
						<button type="button" id="gawao-ai-copy-full-btn" class="button">
							<?php echo esc_html( self::t( 'Copy Full Report' ) ); ?>
						</button>
					</div>
					<div class="gawao-ai-footer-right">
						<a id="gawao-ai-edit-post-btn" href="#" target="_blank" rel="noopener" class="button" style="display:none;"><?php echo esc_html( self::t( 'Edit Post' ) ); ?> &nearr;</a>
						<button type="button" class="button button-primary gawao-ai-modal-close"><?php echo esc_html( self::t( 'Close' ) ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Settings & Setup Guide Tab.
	 *
	 * @param Gawao_Audit_GSC_Client $gsc GSC client.
	 * @param Gawao_Audit_AI_Advisor $ai  AI advisor.
	 */
	private static function render_settings_tab( $gsc, $ai ) {
		$property        = $gsc->get_property();
		$sa              = $gsc->get_service_account();
		$sa_configured   = ! empty( $sa['client_email'] );
		$gemini_key      = (string) get_option( 'gawao_audit_gemini_api_key', '' );
		$gemini_set      = '' !== trim( $gemini_key );
		$gemini_model    = $ai->get_model();
		$ai_lang         = (string) get_option( 'gawao_audit_ai_lang', 'auto' );
		$cron_enabled    = (string) get_option( 'gawao_audit_cron_enabled', '1' );
		$cron_schedule   = (string) get_option( 'gawao_audit_cron_schedule', 'hourly' );
		$quota_cap       = absint( get_option( 'gawao_audit_daily_quota_cap', 500 ) );
		$cron_batch      = absint( get_option( 'gawao_audit_cron_batch_size', 15 ) );
		$reinspect_days  = absint( get_option( 'gawao_audit_reinspect_days', 7 ) );
		$unindexed_hours = absint( get_option( 'gawao_audit_unindexed_reinspect_hours', 24 ) );
		$zombie_days     = absint( get_option( 'gawao_audit_zombie_days', 30 ) );
		$auto_submit     = (string) get_option( 'gawao_audit_auto_submit_enabled', '0' );
		$submit_cap      = absint( get_option( 'gawao_audit_daily_submit_cap', 30 ) );
		$submit_cooldown = absint( get_option( 'gawao_audit_submit_cooldown_days', 14 ) );
		$cron_health     = function_exists( 'gawao_audit_get_cron_health' ) ? gawao_audit_get_cron_health() : array();
		?>
		<div class="gawao-settings-grid">
			<form method="post" class="gawao-card">
				<?php wp_nonce_field( 'gawao_audit_settings_save' ); ?>

				<h2><?php echo esc_html( self::t( '1. Google Search Console API' ) ); ?></h2>
				<div class="gawao-field">
					<label for="gawao_audit_gsc_property"><?php echo esc_html( self::t( 'GSC Property URL' ) ); ?></label>
					<input type="text" id="gawao_audit_gsc_property" name="gawao_audit_gsc_property" value="<?php echo esc_attr( $property ); ?>" placeholder="sc-domain:gawao.com or https://gawao.com/" />
					<p class="gawao-help"><?php echo esc_html( self::t( 'Use exact property format from Google Search Console (e.g. sc-domain:gawao.com for Domain property, or https://gawao.com/ for URL-prefix property).' ) ); ?></p>
				</div>

				<div class="gawao-field">
					<label for="gawao_audit_gsc_sa_json"><?php echo esc_html( self::t( 'Google Service Account JSON Key' ) ); ?></label>
					<?php if ( $sa_configured ) : ?>
						<div class="gawao-secret-status">
							<span class="gawao-badge gawao-badge-green"><?php echo esc_html( self::t( 'Configured' ) ); ?></span>
							<code><?php echo esc_html( $sa['client_email'] ); ?></code>
							<label class="gawao-inline-check"><input type="checkbox" name="gawao_audit_clear_sa" value="1" /> <?php echo esc_html( self::t( 'Clear key' ) ); ?></label>
						</div>
					<?php endif; ?>
					<textarea id="gawao_audit_gsc_sa_json" name="gawao_audit_gsc_sa_json" rows="4" placeholder="<?php echo esc_attr( $sa_configured ? self::t( 'Paste new Service Account JSON to replace existing key...' ) : self::t( 'Paste the full contents of your Google Cloud Service Account .json key file here...' ) ); ?>"></textarea>
					<div class="gawao-field-actions">
						<button type="button" id="gawao-btn-test-gsc" class="button"><?php echo esc_html( self::t( 'Test GSC Connection' ) ); ?></button>
						<span id="gawao-test-gsc-result" class="gawao-test-result"></span>
					</div>
				</div>

				<hr class="gawao-divider" />

				<h2><?php echo esc_html( self::t( '2. Gemini AI Recommendations' ) ); ?></h2>
				<div class="gawao-field">
					<label for="gawao_audit_gemini_api_key"><?php echo esc_html( self::t( 'Gemini API Key' ) ); ?></label>
					<?php if ( $gemini_set ) : ?>
						<div class="gawao-secret-status">
							<span class="gawao-badge gawao-badge-green"><?php echo esc_html( self::t( 'Configured' ) ); ?></span>
							<code>••••<?php echo esc_html( substr( $gemini_key, -4 ) ); ?></code>
							<label class="gawao-inline-check"><input type="checkbox" name="gawao_audit_clear_gemini" value="1" /> <?php echo esc_html( self::t( 'Clear key' ) ); ?></label>
						</div>
					<?php endif; ?>
					<input type="password" id="gawao_audit_gemini_api_key" name="gawao_audit_gemini_api_key" autocomplete="new-password" placeholder="<?php echo esc_attr( $gemini_set ? self::t( 'Leave blank to keep existing key...' ) : 'AIza... / AQ....' ); ?>" />
					<p class="gawao-help"><?php echo esc_html( self::t( 'Supports both Google AI Studio keys (AIza...) and Vertex AI Express keys (AQ....) automatically.' ) ); ?></p>
					<div class="gawao-field-actions">
						<button type="button" id="gawao-btn-test-gemini" class="button"><?php echo esc_html( self::t( 'Test Gemini API' ) ); ?></button>
						<span id="gawao-test-gemini-result" class="gawao-test-result"></span>
					</div>
				</div>

				<?php
				$cached_models = $ai->get_cached_models();
				$models_ready  = ! empty( $cached_models );
				?>
				<div class="gawao-field-row">
					<div class="gawao-field">
						<label for="gawao_audit_gemini_model"><?php echo esc_html( self::t( 'Gemini Model' ) ); ?></label>
						<select id="gawao_audit_gemini_model" name="gawao_audit_gemini_model" <?php disabled( ! $models_ready ); ?>>
							<?php if ( $models_ready ) : ?>
								<?php foreach ( $cached_models as $m ) : ?>
									<?php
									$m_id    = isset( $m['id'] ) ? (string) $m['id'] : '';
									$m_label = isset( $m['label'] ) ? (string) $m['label'] : $m_id;
									if ( '' === $m_id ) {
										continue;
									}
									?>
									<option value="<?php echo esc_attr( $m_id ); ?>" <?php selected( $gemini_model, $m_id ); ?>><?php echo esc_html( $m_label ); ?></option>
								<?php endforeach; ?>
							<?php else : ?>
								<option value=""><?php echo esc_html( self::t( '— Connect & click "Test Gemini API" first to load models —' ) ); ?></option>
							<?php endif; ?>
						</select>
						<p class="gawao-help" id="gawao-gemini-model-help">
							<?php if ( $models_ready ) : ?>
								<?php echo esc_html( sprintf( self::t( 'Loaded %d models from API. Click Test Gemini API anytime to refresh the list.' ), count( $cached_models ) ) ); ?>
							<?php else : ?>
								<?php echo esc_html( self::t( 'Available models will be fetched automatically after a successful API connection.' ) ); ?>
							<?php endif; ?>
						</p>
					</div>
					<div class="gawao-field">
						<label for="gawao_audit_ai_lang"><?php echo esc_html( self::t( 'AI Explanation Language' ) ); ?></label>
						<select id="gawao_audit_ai_lang" name="gawao_audit_ai_lang">
							<option value="auto" <?php selected( $ai_lang, 'auto' ); ?>><?php echo esc_html( self::t( 'Auto (Match Admin Language)' ) ); ?></option>
							<option value="en" <?php selected( $ai_lang, 'en' ); ?>>English</option>
							<option value="th" <?php selected( $ai_lang, 'th' ); ?>>ไทย (Thai)</option>
							<option value="vi" <?php selected( $ai_lang, 'vi' ); ?>>Tiếng Việt (Vietnamese)</option>
							<option value="zh" <?php selected( $ai_lang, 'zh' ); ?>>中文 (Chinese)</option>
							<option value="ja" <?php selected( $ai_lang, 'ja' ); ?>>日本語 (Japanese)</option>
							<option value="de" <?php selected( $ai_lang, 'de' ); ?>>Deutsch (German)</option>
							<option value="fr" <?php selected( $ai_lang, 'fr' ); ?>>Français (French)</option>
							<option value="es" <?php selected( $ai_lang, 'es' ); ?>>Español (Spanish)</option>
						</select>
					</div>
				</div>

				<hr class="gawao-divider" id="gawao-automation" />

				<h2><?php echo esc_html( self::t( '3. Automation, Auto-Indexing & Thresholds' ) ); ?></h2>
				<div class="gawao-field">
					<label class="gawao-inline-check">
						<input type="checkbox" name="gawao_audit_cron_enabled" value="1" <?php checked( $cron_enabled, '1' ); ?> />
						<strong><?php echo esc_html( self::t( 'Enable automatic drip inspection & daily traffic sync (WP-Cron)' ) ); ?></strong>
					</label>
					<p class="gawao-help"><?php echo esc_html( self::t( 'Gradually inspects unchecked/stale posts in small background batches without slowing down your server.' ) ); ?></p>
				</div>
				<div class="gawao-field-row">
					<div class="gawao-field">
						<label for="gawao_audit_cron_schedule"><?php echo esc_html( self::t( 'Auto-Inspect Frequency' ) ); ?></label>
						<select id="gawao_audit_cron_schedule" name="gawao_audit_cron_schedule">
							<option value="gawao_15min" <?php selected( $cron_schedule, 'gawao_15min' ); ?>><?php echo esc_html( self::t( 'Every 15 Minutes (Fast catch-up)' ) ); ?></option>
							<option value="hourly" <?php selected( $cron_schedule, 'hourly' ); ?>><?php echo esc_html( self::t( 'Every Hour (Recommended)' ) ); ?></option>
							<option value="gawao_6hours" <?php selected( $cron_schedule, 'gawao_6hours' ); ?>><?php echo esc_html( self::t( 'Every 6 Hours' ) ); ?></option>
							<option value="twicedaily" <?php selected( $cron_schedule, 'twicedaily' ); ?>><?php echo esc_html( self::t( 'Twice Daily (Every 12 Hours)' ) ); ?></option>
							<option value="daily" <?php selected( $cron_schedule, 'daily' ); ?>><?php echo esc_html( self::t( 'Once Daily' ) ); ?></option>
						</select>
					</div>
					<div class="gawao-field">
						<label for="gawao_audit_cron_batch_size"><?php echo esc_html( self::t( 'URLs Inspected per Auto-Run' ) ); ?></label>
						<input type="number" id="gawao_audit_cron_batch_size" name="gawao_audit_cron_batch_size" min="5" max="50" value="<?php echo esc_attr( $cron_batch ); ?>" />
						<p class="gawao-help"><?php echo esc_html( self::t( 'Recommended: 10–15 URLs per run (stops automatically at Daily Cap).' ) ); ?></p>
					</div>
				</div>
				<div class="gawao-field-row">
					<div class="gawao-field">
						<label for="gawao_audit_daily_quota_cap"><?php echo esc_html( self::t( 'Daily Inspection Quota Cap' ) ); ?></label>
						<input type="number" id="gawao_audit_daily_quota_cap" name="gawao_audit_daily_quota_cap" min="10" max="1900" value="<?php echo esc_attr( $quota_cap ); ?>" />
						<p class="gawao-help"><?php echo esc_html( self::t( 'Google allows 2,000/day. Recommended: 500.' ) ); ?></p>
					</div>
					<div class="gawao-field">
						<label for="gawao_audit_reinspect_days"><?php echo esc_html( self::t( 'Re-inspect Interval (Days)' ) ); ?></label>
						<input type="number" id="gawao_audit_reinspect_days" name="gawao_audit_reinspect_days" min="1" max="90" value="<?php echo esc_attr( $reinspect_days ); ?>" />
						<p class="gawao-help"><?php echo esc_html( self::t( 'For already-Indexed (PASS) & noindex URLs.' ) ); ?></p>
					</div>
				</div>
				<div class="gawao-field-row">
					<div class="gawao-field">
						<label for="gawao_audit_unindexed_reinspect_hours"><?php echo esc_html( self::t( 'Fast Re-inspect Not Indexed (Hours)' ) ); ?></label>
						<input type="number" id="gawao_audit_unindexed_reinspect_hours" name="gawao_audit_unindexed_reinspect_hours" min="6" max="168" value="<?php echo esc_attr( $unindexed_hours ); ?>" />
						<p class="gawao-help"><?php echo esc_html( self::t( 'Recommended: 24–48h. Prioritizes submitted URLs waiting to turn Indexed.' ) ); ?></p>
					</div>
					<div class="gawao-field">
						<label for="gawao_audit_zombie_days"><?php echo esc_html( self::t( 'Zombie Post Age Threshold (Days)' ) ); ?></label>
						<input type="number" id="gawao_audit_zombie_days" name="gawao_audit_zombie_days" min="7" max="365" value="<?php echo esc_attr( $zombie_days ); ?>" />
					</div>
				</div>

				<!-- WP-Cron Health Diagnostic Box -->
				<?php
				$ch_status = $cron_health['status'] ?? 'ok';
				$ch_badge  = 'gawao-badge-green';
				$ch_label  = self::t( 'Ready' );
				$ch_desc   = self::t( 'WP-Cron is enabled in WordPress and scheduled properly.' );
				if ( 'disabled' === $ch_status ) {
					$ch_badge = 'gawao-badge-muted';
					$ch_label = self::t( 'OFF' );
					$ch_desc  = self::t( 'Auto-Inspect is currently disabled.' );
				} elseif ( 'external' === $ch_status ) {
					$ch_badge = 'gawao-badge-blue';
					$ch_label = self::t( 'External Cron Mode' );
					$ch_desc  = self::t( 'DISABLE_WP_CRON is set to true in wp-config.php. Make sure your hosting Server Cron (cPanel / Plesk / crontab) runs wp-cron.php every 15 minutes.' );
				} elseif ( 'warn' === $ch_status ) {
					$ch_badge = 'gawao-badge-amber';
					$ch_label = self::t( 'Needs Attention' );
					$ch_desc  = self::t( 'Scheduled cron event appears overdue. Click "Check wp-cron.php" below or configure a Server Cron.' );
				}
				?>
				<div class="gawao-subbox gawao-cron-health" id="gawao-cron-health">
					<div class="gawao-cron-health-head">
						<h3><?php echo esc_html( self::t( 'WP-Cron Health Check' ) ); ?></h3>
						<span class="gawao-badge <?php echo esc_attr( $ch_badge ); ?>"><?php echo esc_html( $ch_label ); ?></span>
					</div>
					<p class="gawao-help" style="margin-top:0;"><?php echo esc_html( $ch_desc ); ?></p>
					<div class="gawao-field-actions" style="margin-top:10px; flex-wrap:wrap;">
						<button type="button" id="gawao-btn-test-cron" class="button"><?php echo esc_html( self::t( 'Check wp-cron.php' ) ); ?></button>
						<button type="button" id="gawao-btn-run-auto-now" class="button" <?php disabled( ! $gsc->is_configured() ); ?>><?php echo esc_html( self::t( 'Run Auto-Batch Now' ) ); ?></button>
						<span id="gawao-test-cron-result" class="gawao-test-result"></span>
					</div>
					<?php if ( ! empty( $cron_health['server_cmd'] ) ) : ?>
						<div class="gawao-cron-cmd-wrap">
							<p class="gawao-help" style="margin-bottom:6px;"><?php echo esc_html( self::t( 'Recommended Server Cron Command (Optional for 100% reliability):' ) ); ?></p>
							<div class="gawao-cron-cmd">
								<code id="gawao-cron-cmd-text"><?php echo esc_html( $cron_health['server_cmd'] ); ?></code>
								<button type="button" id="gawao-copy-cron-cmd" class="button button-small"><?php echo esc_html( self::t( 'Copy' ) ); ?></button>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<div class="gawao-subbox">
					<h3><?php echo esc_html( self::t( 'Auto-Submit Unindexed Posts (Google Indexing API)' ) ); ?></h3>
					<div class="gawao-field">
						<label class="gawao-inline-check">
							<input type="checkbox" name="gawao_audit_auto_submit_enabled" value="1" <?php checked( $auto_submit, '1' ); ?> />
							<strong><?php echo esc_html( self::t( 'Automatically submit Not-Indexed posts to Google Indexing API during auto-runs' ) ); ?></strong>
						</label>
						<p class="gawao-help"><?php echo esc_html( self::t( 'Safe guardrails: automatically skips noindex posts, enforces daily cap & cooldown. Requires Web Search Indexing API enabled in GCP + Service Account set as Owner in Search Console.' ) ); ?></p>
					</div>
					<div class="gawao-field-row">
						<div class="gawao-field">
							<label for="gawao_audit_daily_submit_cap"><?php echo esc_html( self::t( 'Daily Auto-Submit Limit' ) ); ?></label>
							<input type="number" id="gawao_audit_daily_submit_cap" name="gawao_audit_daily_submit_cap" min="1" max="190" value="<?php echo esc_attr( $submit_cap ); ?>" />
							<p class="gawao-help"><?php echo esc_html( self::t( 'Google max is 200/day. Recommended: 20–50/day.' ) ); ?></p>
						</div>
						<div class="gawao-field">
							<label for="gawao_audit_submit_cooldown_days"><?php echo esc_html( self::t( 'Re-submit Cooldown (Days)' ) ); ?></label>
							<input type="number" id="gawao_audit_submit_cooldown_days" name="gawao_audit_submit_cooldown_days" min="3" max="90" value="<?php echo esc_attr( $submit_cooldown ); ?>" />
							<p class="gawao-help"><?php echo esc_html( self::t( 'Wait at least this many days before auto-submitting the same URL again.' ) ); ?></p>
						</div>
					</div>
				</div>

				<p style="margin-top: 20px;">
					<button type="submit" name="gawao_audit_save_settings" value="1" class="button button-primary button-large"><?php echo esc_html( self::t( 'Save Settings' ) ); ?></button>
				</p>
			</form>

			<!-- Setup Guide Sidebar Card -->
			<aside class="gawao-card gawao-guide-card">
				<h2><?php echo esc_html( self::t( 'Setup Guide (5 Minutes)' ) ); ?></h2>
				<ol class="gawao-guide-steps">
					<li>
						<strong><a href="https://console.cloud.google.com/apis/library/searchconsole.googleapis.com" target="_blank" rel="noopener"><?php echo esc_html( self::t( 'Enable Search Console API' ) ); ?> &nearr;</a></strong>
						<p><?php echo esc_html( self::t( 'Open Google Cloud Console, select your project, and click Enable on Google Search Console API.' ) ); ?></p>
					</li>
					<li>
						<strong><?php echo esc_html( self::t( 'Create a Service Account JSON Key' ) ); ?></strong>
						<p><?php echo esc_html( self::t( 'Go to IAM & Admin → Service Accounts → Create Service Account → Keys tab → Add Key → Create new key → JSON.' ) ); ?></p>
					</li>
					<li>
						<strong><a href="https://search.google.com/search-console" target="_blank" rel="noopener"><?php echo esc_html( self::t( 'Grant Access in Search Console' ) ); ?> &nearr;</a></strong>
						<p><?php echo esc_html( self::t( 'Copy client_email from the JSON file, open Google Search Console → Settings → Users and permissions → Add user (Owner recommended for both Inspection & Indexing API).' ) ); ?></p>
					</li>
					<li>
						<strong><a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener"><?php echo esc_html( self::t( 'Get a Gemini API Key' ) ); ?> &nearr;</a></strong>
						<p><?php echo esc_html( self::t( 'Open Google AI Studio, click Create API Key, paste it on the left, and click Test Gemini API to load live models.' ) ); ?></p>
					</li>
					<li>
						<strong><?php echo esc_html( self::t( 'Save & Sync' ) ); ?></strong>
						<p><?php echo esc_html( self::t( 'Click Save Settings, test both connections, then open the Dashboard tab to sync 28-day traffic and inspect URLs.' ) ); ?></p>
					</li>
					<li>
						<strong><a href="https://console.cloud.google.com/apis/library/indexing.googleapis.com" target="_blank" rel="noopener"><?php echo esc_html( self::t( 'Enable Web Search Indexing API (Optional for Auto-Submit)' ) ); ?> &nearr;</a></strong>
						<p><?php echo esc_html( self::t( 'Enable Web Search Indexing API in the same GCP project and make sure the Service Account has Owner access in Search Console.' ) ); ?></p>
					</li>
				</ol>
			</aside>
		</div>
		<?php
	}

	/**
	 * Common AJAX security guard (nonce + manage_options).
	 */
	private static function verify_ajax_admin() {
		check_ajax_referer( 'gawao_audit_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
	}

	public static function ajax_test_gsc() {
		self::verify_ajax_admin();
		$property = isset( $_POST['property'] ) ? sanitize_text_field( wp_unslash( $_POST['property'] ) ) : '';
		$sa_json  = isset( $_POST['sa_json'] ) ? trim( (string) wp_unslash( $_POST['sa_json'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$gsc      = new Gawao_Audit_GSC_Client();
		$res      = $gsc->test_connection( $property, $sa_json );
		if ( $res['ok'] ) {
			wp_send_json_success( $res );
		}
		wp_send_json_error( $res );
	}

	public static function ajax_test_gemini() {
		self::verify_ajax_admin();
		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		$model   = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
		$ai      = new Gawao_Audit_AI_Advisor();
		$res     = $ai->test_connection( $api_key, $model );
		if ( $res['ok'] ) {
			wp_send_json_success( $res );
		}
		wp_send_json_error( $res );
	}

	public static function ajax_test_cron() {
		self::verify_ajax_admin();
		$res = function_exists( 'gawao_audit_ping_wp_cron' )
			? gawao_audit_ping_wp_cron()
			: array( 'ok' => false, 'message' => 'Cron helper unavailable.' );
		if ( $res['ok'] ) {
			wp_send_json_success( $res );
		}
		wp_send_json_error( $res );
	}

	public static function ajax_run_auto_now() {
		self::verify_ajax_admin();
		if ( ! function_exists( 'gawao_audit_run_auto_inspect_batch' ) ) {
			wp_send_json_error( array( 'message' => 'Auto-batch handler unavailable.' ) );
		}
		$res = gawao_audit_run_auto_inspect_batch();
		if ( ! empty( $res['skipped'] ) ) {
			wp_send_json_error( array( 'message' => $res['note'] ?? 'Skipped.' ) );
		}
		$insp = (int) ( $res['inspected'] ?? 0 );
		$sub  = (int) ( $res['submitted'] ?? 0 );
		$msg  = sprintf( self::t( 'Auto-batch finished: %1$d inspected, %2$d submitted' ), $insp, $sub );
		if ( ! empty( $res['note'] ) ) {
			$msg .= ' (' . $res['note'] . ')';
		}
		wp_send_json_success( array( 'message' => $msg, 'summary' => $res ) );
	}

	public static function ajax_sync_analytics() {
		self::verify_ajax_admin();
		$gsc = new Gawao_Audit_GSC_Client();
		$res = $gsc->sync_analytics_to_db( 28 );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_send_json_success( $res );
	}

	public static function ajax_inspect_batch() {
		self::verify_ajax_admin();
		$gsc               = new Gawao_Audit_GSC_Client();
		$res               = $gsc->inspect_stale_batch( 15 );
		$res['quota_used'] = $gsc->get_today_quota_used();
		wp_send_json_success( $res );
	}

	public static function ajax_inspect_one() {
		self::verify_ajax_admin();
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$gsc     = new Gawao_Audit_GSC_Client();
		$res     = $gsc->inspect_post( $post_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		$row                    = Gawao_Audit_Repository::get_row( $post_id );
		$res['badge_html']      = self::render_verdict_badge( $res['index_verdict'], $res['coverage_state'] );
		$res['checked_display'] = mysql2date( 'm/d H:i', $res['inspected_at'] );
		$res['submitted_display'] = ( $row && ! empty( $row->index_submitted_at ) )
			? mysql2date( 'm/d H:i', $row->index_submitted_at )
			: '';
		$res['quota_used']      = $gsc->get_today_quota_used();
		wp_send_json_success( $res );
	}

	public static function ajax_submit_index() {
		self::verify_ajax_admin();
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$gsc     = new Gawao_Audit_GSC_Client();
		$res     = $gsc->submit_post_for_indexing( $post_id, false );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		$res['submitted_display'] = mysql2date( 'm/d H:i', $res['index_submitted_at'] );
		wp_send_json_success( $res );
	}

	public static function ajax_submit_batch() {
		self::verify_ajax_admin();
		$gsc                      = new Gawao_Audit_GSC_Client();
		$limit                    = min( 20, max( 5, absint( get_option( 'gawao_audit_cron_batch_size', 15 ) ) ) );
		$res                      = $gsc->auto_submit_unindexed_batch( $limit );
		$res['submit_quota_used'] = $gsc->get_today_indexing_quota_used();
		wp_send_json_success( $res );
	}

	/**
	 * Build structured post metadata payload for the AI Audit modal (ID, language, categories, URLs).
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	private static function build_post_meta_payload( $post_id ) {
		$post_id   = (int) $post_id;
		$lang_slug = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'slug' ) : '';
		$lang_name = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'name' ) : '';

		if ( '' === $lang_slug ) {
			$locale    = (string) get_locale();
			$lang_slug = strtolower( substr( $locale, 0, 2 ) );
		}
		if ( '' === $lang_name ) {
			$fallback_names = array(
				'th' => 'ไทย',
				'en' => 'English',
				'vi' => 'Tiếng Việt',
				'zh' => '中文',
				'ja' => '日本語',
				'de' => 'Deutsch',
				'fr' => 'Français',
				'es' => 'Español',
			);
			$lang_name = isset( $fallback_names[ $lang_slug ] ) ? $fallback_names[ $lang_slug ] : strtoupper( $lang_slug );
		}

		$cats      = get_the_category( $post_id );
		$cat_names = array();
		if ( ! empty( $cats ) && ! is_wp_error( $cats ) ) {
			foreach ( $cats as $c ) {
				$cat_names[] = html_entity_decode( (string) $c->name, ENT_QUOTES, 'UTF-8' );
			}
		}

		return array(
			'id'         => $post_id,
			'title'      => html_entity_decode( (string) get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
			'lang_slug'  => $lang_slug,
			'lang_name'  => $lang_name,
			'flag_svg'   => Gawao_Audit_I18n::render_flag_svg( $lang_slug ),
			'categories' => $cat_names,
			'url'        => (string) get_permalink( $post_id ),
			'edit_url'   => (string) get_edit_post_link( $post_id, 'raw' ),
			'published'  => (string) get_the_date( 'Y-m-d', $post_id ),
		);
	}

	public static function ajax_ai_analyze() {
		self::verify_ajax_admin();
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$ai      = new Gawao_Audit_AI_Advisor();
		$res     = $ai->analyze_post( $post_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		$res['action_badge_html'] = self::format_ai_action( $res['action'] );
		$res['post_meta']         = self::build_post_meta_payload( $post_id );
		wp_send_json_success( $res );
	}

	public static function ajax_post_action() {
		self::verify_ajax_admin();
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$act     = isset( $_POST['post_action'] ) ? sanitize_key( $_POST['post_action'] ) : '';

		if ( ! $post_id || ! in_array( get_post_type( $post_id ), array( 'post', 'page' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid post or page.' ) );
		}

		if ( 'noindex' === $act ) {
			update_post_meta( $post_id, 'rank_math_robots', array( 'noindex', 'follow' ) );
			wp_send_json_success(
				array(
					'message' => self::t( 'Set to noindex (Rank Math updated).' ),
					'noindex' => true,
					'icon'    => self::svg_icon( 'index' ),
				)
			);
		} elseif ( 'index' === $act ) {
			update_post_meta( $post_id, 'rank_math_robots', array( 'index' ) );
			wp_send_json_success(
				array(
					'message' => self::t( 'Restored to index (Rank Math updated).' ),
					'noindex' => false,
					'icon'    => self::svg_icon( 'noindex' ),
				)
			);
		} elseif ( 'draft' === $act ) {
			wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
			wp_send_json_success(
				array(
					'message'                => self::t( 'Post moved to Draft.' ),
					'removed_from_published' => true,
				)
			);
		}

		wp_send_json_error( array( 'message' => 'Unknown action.' ) );
	}

	/**
	 * Handle bulk actions (Submit to Google Index, Move to Draft, Move to Trash, Delete Permanently) on selected posts.
	 */
	public static function ajax_bulk_action() {
		self::verify_ajax_admin();

		$act      = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : '';
		$raw_ids  = isset( $_POST['post_ids'] ) && is_array( $_POST['post_ids'] ) ? wp_unslash( $_POST['post_ids'] ) : array();
		$post_ids = array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) );

		if ( ! in_array( $act, array( 'submit', 'draft', 'trash', 'delete' ), true ) ) {
			wp_send_json_error( array( 'message' => self::t( 'Please select a valid bulk action.' ) ) );
		}
		if ( empty( $post_ids ) ) {
			wp_send_json_error( array( 'message' => self::t( 'Please select at least one post.' ) ) );
		}

		// Handle Bulk Submit to Google Indexing API
		if ( 'submit' === $act ) {
			$gsc = new Gawao_Audit_GSC_Client();
			if ( ! $gsc->is_configured() ) {
				wp_send_json_error( array( 'message' => self::t( 'Google Search Console is not configured.' ) ) );
			}

			$post_ids      = array_slice( $post_ids, 0, 50 );
			$submitted_map = array();
			$skipped       = 0;
			$errors        = array();

			foreach ( $post_ids as $pid ) {
				if ( ! in_array( get_post_type( $pid ), array( 'post', 'page' ), true ) || 'publish' !== get_post_status( $pid ) ) {
					$skipped++;
					continue;
				}
				if ( self::is_post_noindex( $pid ) ) {
					$skipped++;
					continue;
				}
				$existing = Gawao_Audit_Repository::get_row( $pid );
				if ( $existing && 'PASS' === $existing->index_verdict ) {
					$skipped++;
					continue;
				}

				$res = $gsc->submit_post_for_indexing( $pid, false );
				if ( is_wp_error( $res ) ) {
					$errors[] = '#' . $pid . ': ' . $res->get_error_message();
					if ( in_array( $res->get_error_code(), array( 'submit_quota_reached', 'token_error', 'indexing_permission_error' ), true ) ) {
						break;
					}
				} else {
					$submitted_map[ $pid ] = mysql2date( 'm/d H:i', $res['index_submitted_at'] );
				}
			}

			$count = count( $submitted_map );
			if ( 0 === $count && ! empty( $errors ) ) {
				wp_send_json_error(
					array(
						'message'           => $errors[0],
						'submit_quota_used' => $gsc->get_today_indexing_quota_used(),
					)
				);
			}
			if ( 0 === $count ) {
				wp_send_json_error(
					array(
						'message'           => self::t( 'No eligible unindexed posts in your selection (already indexed or noindex).' ),
						'submit_quota_used' => $gsc->get_today_indexing_quota_used(),
					)
				);
			}

			$msg = sprintf( self::t( 'Submitted %d post(s) to Google Indexing API.' ), $count );
			if ( $skipped > 0 ) {
				$msg .= ' ' . sprintf( self::t( '(%d skipped: already indexed or noindex)' ), $skipped );
			}
			if ( ! empty( $errors ) ) {
				$msg .= ' ' . sprintf( self::t( 'Errors: %s' ), implode( '; ', array_slice( $errors, 0, 2 ) ) );
			}

			wp_send_json_success(
				array(
					'keep_rows'         => true,
					'processed'         => $count,
					'skipped'           => $skipped,
					'failed'            => count( $errors ),
					'post_ids'          => array_keys( $submitted_map ),
					'submitted_map'     => $submitted_map,
					'submit_quota_used' => $gsc->get_today_indexing_quota_used(),
					'message'           => $msg,
				)
			);
		}

		// Safety cap per batch for post status/delete actions
		$post_ids = array_slice( $post_ids, 0, 100 );

		global $wpdb;
		$table     = Gawao_Audit_Repository::table_name();
		$processed = array();
		$failed    = 0;

		foreach ( $post_ids as $pid ) {
			if ( ! in_array( get_post_type( $pid ), array( 'post', 'page' ), true ) ) {
				$failed++;
				continue;
			}

			if ( 'draft' === $act ) {
				if ( ! current_user_can( 'edit_post', $pid ) ) {
					$failed++;
					continue;
				}
				$updated = wp_update_post(
					array(
						'ID'          => $pid,
						'post_status' => 'draft',
					),
					true
				);
				if ( is_wp_error( $updated ) ) {
					$failed++;
				} else {
					$processed[] = $pid;
				}
			} elseif ( 'trash' === $act ) {
				if ( ! current_user_can( 'delete_post', $pid ) ) {
					$failed++;
					continue;
				}
				$trashed = wp_trash_post( $pid );
				if ( $trashed ) {
					$processed[] = $pid;
				} else {
					$failed++;
				}
			} elseif ( 'delete' === $act ) {
				if ( ! current_user_can( 'delete_post', $pid ) ) {
					$failed++;
					continue;
				}
				$deleted = wp_delete_post( $pid, true );
				if ( $deleted ) {
					$wpdb->delete( $table, array( 'post_id' => $pid ), array( '%d' ) );
					$processed[] = $pid;
				} else {
					$failed++;
				}
			}
		}

		$count = count( $processed );
		if ( 0 === $count ) {
			wp_send_json_error( array( 'message' => self::t( 'No posts could be updated.' ) ) );
		}

		if ( 'draft' === $act ) {
			$msg = sprintf( self::t( 'Moved %d post(s) to Draft.' ), $count );
		} elseif ( 'trash' === $act ) {
			$msg = sprintf( self::t( 'Moved %d post(s) to Trash.' ), $count );
		} else {
			$msg = sprintf( self::t( 'Permanently deleted %d post(s).' ), $count );
		}

		wp_send_json_success(
			array(
				'processed' => $count,
				'failed'    => $failed,
				'post_ids'  => $processed,
				'message'   => $msg,
			)
		);
	}
}
