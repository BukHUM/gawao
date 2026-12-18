<?php
/**
 * Gawao Review Box & Specs Table — Gawao Suite Admin Dashboard, KPI Cards,
 * Interactive Shortcode & Comparison Builder, 1-Click Sample Deep Review Demo,
 * Global Settings & 1-Click WP Review (`wp_review_*`) Migrator.
 *
 * @package Gawao_Review_Box
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Review_Admin {

	/**
	 * Flash notice stored during current admin request.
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
	 * Enqueue admin CSS & JS only on Gawao Review Box hub page, `gawao_review` CPT, and `post` editor.
	 *
	 * @param string $hook Current admin hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		$screen      = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_hub_page = ( false !== strpos( (string) $hook, 'gawao-review-box' ) );
		$is_cpt      = ( $screen && Gawao_Review_CPT::POST_TYPE === $screen->post_type );
		$is_post     = ( $screen && 'post' === $screen->post_type && in_array( $screen->base, array( 'post', 'post-new' ), true ) );

		if ( ! $is_hub_page && ! $is_cpt && ! $is_post ) {
			return;
		}

		if ( $is_cpt || $is_post ) {
			wp_enqueue_media();
		}

		wp_enqueue_style(
			'gawao-review-box-admin',
			GAWAO_REVIEW_BOX_URL . 'assets/review-admin.css',
			array(),
			GAWAO_REVIEW_BOX_VERSION
		);

		wp_enqueue_script(
			'gawao-review-box-admin',
			GAWAO_REVIEW_BOX_URL . 'assets/review-admin.js',
			array(),
			GAWAO_REVIEW_BOX_VERSION,
			true
		);

		wp_localize_script(
			'gawao-review-box-admin',
			'GawaoReviewAdmin',
			array(
				'copyText'    => Gawao_Review_I18n::admin_t( 'Copy Shortcode', 'คัดลอก Shortcode' ),
				'copiedText'  => Gawao_Review_I18n::admin_t( 'Copied!', 'คัดลอกแล้ว!' ),
				'mediaTitle'  => Gawao_Review_I18n::admin_t( 'Select Product Image', 'เลือกรูปภาพสินค้า' ),
				'mediaButton' => Gawao_Review_I18n::admin_t( 'Use This Image', 'ใช้รูปภาพนี้' ),
			)
		);
	}

	/**
	 * Handle nonced Admin POST actions (Settings save, 1-Click Sample Demo, 1-Click WP Review Migration).
	 */
	public static function handle_post_actions() {
		if ( ! isset( $_POST['gawao_rb_admin_action'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_POST['gawao_rb_admin_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_rb_admin_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gawao_rb_admin_action' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['gawao_rb_admin_action'] ) );

		if ( 'save_settings' === $action ) {
			self::save_global_settings();
		} elseif ( 'insert_demo' === $action ) {
			$res = self::insert_sample_deep_reviews();
			if ( $res['inserted'] > 0 ) {
				$ids_str            = implode( ',', $res['ids'] );
				self::$flash_notice = array(
					'type'    => 'success',
					'message' => sprintf(
						Gawao_Review_I18n::admin_t(
							'Inserted %1$d Sample Deep Review Cards! Test single card with [gawao_review id="%2$d"] or comparison matrix with [gawao_comparison ids="%3$s"].',
							'สร้างตัวอย่างกล่องรีวิวเชิงลึก %1$d รายการสำเร็จ! ทดสอบวาง [gawao_review id="%2$d"] หรือเปรียบเทียบด้วย [gawao_comparison ids="%3$s"] ได้ทันที'
						),
						$res['inserted'],
						$res['ids'][0],
						$ids_str
					),
				);
			} else {
				$ids_str            = implode( ',', $res['ids'] );
				self::$flash_notice = array(
					'type'    => 'info',
					'message' => sprintf(
						Gawao_Review_I18n::admin_t(
							'Sample Deep Review Cards already exist (IDs: %s) — zero duplicates created.',
							'มีข้อมูลตัวอย่างกล่องรีวิวอยู่แล้ว (IDs: %s) — ระบบป้องกันการสร้างซ้ำอัตโนมัติ'
						),
						$ids_str
					),
				);
			}
		} elseif ( 'migrate_wp_review' === $action ) {
			$res = self::migrate_from_wp_review();
			if ( $res['imported'] > 0 ) {
				self::$flash_notice = array(
					'type'    => 'success',
					'message' => sprintf(
						Gawao_Review_I18n::admin_t(
							'Successfully migrated %1$d WP Review posts into Gawao Review Box (%2$d already migrated skipped)!',
							'ย้ายข้อมูลจาก WP Review สำเร็จ %1$d บทความ (%2$d รายการที่ย้ายแล้วถูกข้ามอัตโนมัติ)!'
						),
						$res['imported'],
						$res['skipped']
					),
				);
			} else {
				self::$flash_notice = array(
					'type'    => 'info',
					'message' => Gawao_Review_I18n::admin_t(
						'No unmigrated WP Review items remaining — zero duplicates created.',
						'ไม่พบรายการ WP Review ที่รอย้ายเพิ่มเติม'
					),
				);
			}
		}
	}

	/**
	 * Save global settings submitted from the Settings tab.
	 */
	private static function save_global_settings() {
		$enable_post_mb = isset( $_POST['enable_post_metabox'] ) ? '1' : '0';

		$auto_append = isset( $_POST['auto_append_post_review'] ) ? sanitize_key( wp_unslash( $_POST['auto_append_post_review'] ) ) : 'none';
		if ( ! in_array( $auto_append, array( 'none', 'top', 'bottom' ), true ) ) {
			$auto_append = 'none';
		}

		$schema_mode = isset( $_POST['schema_mode'] ) ? sanitize_key( wp_unslash( $_POST['schema_mode'] ) ) : 'auto';
		if ( ! in_array( $schema_mode, array( 'auto', 'on', 'off' ), true ) ) {
			$schema_mode = 'auto';
		}

		$accent = isset( $_POST['accent_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['accent_color'] ) ) : '#1a73e8';
		if ( ! $accent ) {
			$accent = '#1a73e8';
		}

		$currency = isset( $_POST['default_currency'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['default_currency'] ) ) ) : 'THB';
		if ( ! in_array( $currency, Gawao_Review_CPT::ALLOWED_CURRENCIES, true ) ) {
			$currency = 'THB';
		}

		$disclosure = isset( $_POST['default_disclosure_type'] ) ? sanitize_key( wp_unslash( $_POST['default_disclosure_type'] ) ) : 'affiliate';
		if ( ! in_array( $disclosure, array( 'affiliate', 'crypto_nfa', 'both', 'none' ), true ) ) {
			$disclosure = 'affiliate';
		}

		$custom_disc = isset( $_POST['custom_disclosure_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['custom_disclosure_text'] ) ) : '';
		$del_uninst  = isset( $_POST['delete_on_uninstall'] ) ? '1' : '0';

		update_option(
			GAWAO_REVIEW_BOX_OPTION,
			array(
				'enable_post_metabox'     => $enable_post_mb,
				'auto_append_post_review' => $auto_append,
				'schema_mode'             => $schema_mode,
				'accent_color'            => $accent,
				'default_currency'        => $currency,
				'default_disclosure_type' => $disclosure,
				'custom_disclosure_text'  => $custom_disc,
				'delete_on_uninstall'     => $del_uninst,
			)
		);

		self::$flash_notice = array(
			'type'    => 'success',
			'message' => Gawao_Review_I18n::admin_t(
				'Settings saved successfully.',
				'บันทึกการตั้งค่าเรียบร้อยแล้ว'
			),
		);
	}

	/**
	 * 1-Click Sample Deep Review Demo generator (idempotent — creates 2 realistic review cards
	 * so both `[gawao_review id="X"]` and `[gawao_comparison ids="X,Y"]` work out of the box!).
	 *
	 * @return array{inserted: int, ids: int[]}
	 */
	private static function insert_sample_deep_reviews() {
		global $wpdb;

		$tracked_links = Gawao_Review_CPT::get_gawao_tracked_links();
		$sample_url_1  = ! empty( $tracked_links ) ? $tracked_links[0]['url'] : home_url( '/' );
		$sample_url_2  = isset( $tracked_links[1] ) ? $tracked_links[1]['url'] : home_url( '/' );

		$samples = array(
			'demo-macbook-pro-m4-pro' => array(
				'title' => 'MacBook Pro 14-inch (M4 Pro)',
				'data'  => array(
					'enabled'           => '1',
					'product_name'      => 'MacBook Pro 14-inch (M4 Pro)',
					'subtitle'          => 'Apple · Flagship Creator Workstation',
					'category_type'     => 'Product',
					'app_category'      => 'BusinessApplication',
					'operating_system'  => 'macOS',
					'image_url'         => '',
					'badge_preset'      => 'editors_choice',
					'badge_custom'      => '',
					'price'             => '69,900',
					'currency'          => 'THB',
					'summary'           => 'An uncompromising creator laptop delivering desktop-class multi-core compilation, Thunderbolt 5 bandwidth, a 1,600-nit XDR display, and genuine 18-hour battery endurance without fan noise.',
					'criteria'          => array(
						array( 'label' => 'CPU & GPU Sustained Speed', 'score' => 9.6 ),
						array( 'label' => 'Mini-LED XDR Display & Audio', 'score' => 9.5 ),
						array( 'label' => 'Battery Life & Thermals', 'score' => 9.4 ),
						array( 'label' => 'Ports & Value for Money', 'score' => 8.9 ),
					),
					'manual_score'      => '',
					'overall_score'     => 9.4,
					'pros'              => array(
						'Unmatched unplugged sustained performance',
						'Three Thunderbolt 5 ports + HDMI 2.1 + SDXC card reader',
						'Optional nano-texture anti-glare XDR screen',
						'24GB unified RAM standard on M4 Pro base tier',
					),
					'cons'              => array(
						'Memory and internal SSD are soldered at purchase',
						'BTO storage upgrades carry steep pricing',
					),
					'buy_if'            => array(
						'You compile large projects, run local LLMs, or edit 4K/8K ProRes video',
						'You want workstation speed without carrying a heavy power brick',
					),
					'skip_if'           => array(
						'Your daily work lives 100% inside browser tabs and docs',
						'You prioritize native Windows AAA gaming',
					),
					'specs'             => array(
						array( 'key' => 'Processor', 'value' => 'Apple M4 Pro (12-core CPU / 16-core GPU)' ),
						array( 'key' => 'Unified Memory', 'value' => '24 GB LPDDR5X (273 GB/s bandwidth)' ),
						array( 'key' => 'Display', 'value' => '14.2" Liquid Retina XDR 120Hz ProMotion' ),
						array( 'key' => 'Connectivity', 'value' => '3x Thunderbolt 5, HDMI 2.1, SDXC, MagSafe 3' ),
						array( 'key' => 'Battery & Weight', 'value' => 'Up to 22 hrs · 1.60 kg' ),
					),
					'ctas'              => array(
						array(
							'label' => 'Check Official Store',
							'url'   => $sample_url_1,
							'price' => '฿69,900',
							'rel'   => 'sponsored nofollow',
							'style' => 'primary',
						),
					),
					'disclosure_mode'   => 'default',
					'disclosure_custom' => '',
					'schema_override'   => 'default',
				),
			),
			'demo-macbook-air-m4'     => array(
				'title' => 'MacBook Air 13-inch (M4)',
				'data'  => array(
					'enabled'           => '1',
					'product_name'      => 'MacBook Air 13-inch (M4)',
					'subtitle'          => 'Apple · Fanless Everyday Ultrabook',
					'category_type'     => 'Product',
					'app_category'      => 'BusinessApplication',
					'operating_system'  => 'macOS',
					'image_url'         => '',
					'badge_preset'      => 'best_value',
					'badge_custom'      => '',
					'price'             => '34,900',
					'currency'          => 'THB',
					'summary'           => 'The sweet-spot ultrabook for 90% of professionals and students: completely silent fanless design, 16GB base unified memory, dual external display support, and featherweight portability.',
					'criteria'          => array(
						array( 'label' => 'CPU & GPU Sustained Speed', 'score' => 8.7 ),
						array( 'label' => 'Liquid Retina Display & Audio', 'score' => 8.6 ),
						array( 'label' => 'Battery Life & Portability', 'score' => 9.5 ),
						array( 'label' => 'Ports & Value for Money', 'score' => 9.4 ),
					),
					'manual_score'      => '',
					'overall_score'     => 9.1,
					'pros'              => array(
						'1.24 kg fanless chassis with zero acoustic noise',
						'16GB unified RAM included on entry configuration',
						'Drives two external 6K displays simultaneously',
					),
					'cons'              => array(
						'60Hz IPS display lacks Mini-LED HDR contrast',
						'No built-in HDMI or SD card slot',
					),
					'buy_if'            => array(
						'You travel daily and want maximum performance per baht',
						'You value silent fanless operation for writing, coding, and office workflows',
					),
					'skip_if'           => array(
						'You render 30+ minute 3D scenes or heavy multi-hour video exports',
					),
					'specs'             => array(
						array( 'key' => 'Processor', 'value' => 'Apple M4 (10-core CPU / 8-core GPU)' ),
						array( 'key' => 'Unified Memory', 'value' => '16 GB Unified Memory (120 GB/s)' ),
						array( 'key' => 'Display', 'value' => '13.6" Liquid Retina IPS 500 nits (60Hz)' ),
						array( 'key' => 'Connectivity', 'value' => '2x Thunderbolt 4, MagSafe 3, 3.5mm Jack' ),
						array( 'key' => 'Battery & Weight', 'value' => 'Up to 18 hrs · 1.24 kg' ),
					),
					'ctas'              => array(
						array(
							'label' => 'Check Official Store',
							'url'   => $sample_url_2,
							'price' => '฿34,900',
							'rel'   => 'sponsored nofollow',
							'style' => 'primary',
						),
					),
					'disclosure_mode'   => 'default',
					'disclosure_custom' => '',
					'schema_override'   => 'default',
				),
			),
		);

		$inserted = 0;
		$ids      = array();

		foreach ( $samples as $demo_key => $item ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id WHERE p.post_type = %s AND p.post_status != 'trash' AND pm.meta_key = %s AND pm.meta_value = %s LIMIT 1",
					Gawao_Review_CPT::POST_TYPE,
					'_gawao_review_demo_key',
					$demo_key
				)
			);

			if ( $existing_id > 0 ) {
				$ids[] = $existing_id;
				continue;
			}

			$new_id = wp_insert_post(
				array(
					'post_type'   => Gawao_Review_CPT::POST_TYPE,
					'post_title'  => $item['title'],
					'post_status' => 'publish',
				),
				true
			);

			if ( ! is_wp_error( $new_id ) && $new_id > 0 ) {
				update_post_meta( $new_id, '_gawao_review_demo_key', $demo_key );
				update_post_meta( $new_id, Gawao_Review_CPT::META_DATA, $item['data'] );
				update_post_meta( $new_id, Gawao_Review_CPT::META_ENABLED, '1' );
				update_post_meta( $new_id, Gawao_Review_CPT::META_SCORE, (float) $item['data']['overall_score'] );
				$ids[] = (int) $new_id;
				++$inserted;
			}
		}

		return array(
			'inserted' => $inserted,
			'ids'      => $ids,
		);
	}

	/**
	 * Detect legacy *WP Review* (`wp_review_type` postmeta) records in `$wpdb->postmeta`.
	 *
	 * @return array{total: int, migrated: int, pending: int, post_ids: int[]}
	 */
	public static function get_wp_review_migration_summary() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND pm.meta_value NOT IN ('', 'none') AND p.post_status != %s LIMIT %d",
				'wp_review_type',
				'trash',
				500
			)
		);

		if ( empty( $post_ids ) || ! is_array( $post_ids ) ) {
			return array(
				'total'    => 0,
				'migrated' => 0,
				'pending'  => 0,
				'post_ids' => array(),
			);
		}

		$clean_ids = array_map( 'intval', $post_ids );
		$migrated  = 0;
		foreach ( $clean_ids as $pid ) {
			if ( '1' === (string) get_post_meta( $pid, '_gawao_migrated_wp_review', true ) ) {
				++$migrated;
			}
		}

		$total = count( $clean_ids );
		return array(
			'total'    => $total,
			'migrated' => $migrated,
			'pending'  => max( 0, $total - $migrated ),
			'post_ids' => $clean_ids,
		);
	}

	/**
	 * Normalize a WP Review score (`star` 0-5, `point` 0-10, `percentage` / `circle` 0-100) to `0.0 – 10.0`.
	 *
	 * @param float  $raw_val Raw WP Review score.
	 * @param string $type    WP Review type (`star`, `point`, `percentage`, `circle`).
	 * @return float
	 */
	private static function normalize_wp_review_score( $raw_val, $type ) {
		$type = strtolower( trim( $type ) );
		if ( 'star' === $type ) {
			$val = $raw_val * 2.0;
		} elseif ( in_array( $type, array( 'percentage', 'circle' ), true ) ) {
			$val = $raw_val / 10.0;
		} else {
			$val = $raw_val;
		}
		return round( max( 0.0, min( 10.0, $val ) ), 1 );
	}

	/**
	 * Perform non-destructive 1-Click Migration from *WP Review* (`wp_review_*` postmeta).
	 *
	 * @return array{imported: int, skipped: int}
	 */
	private static function migrate_from_wp_review() {
		$summary  = self::get_wp_review_migration_summary();
		$imported = 0;
		$skipped  = 0;

		foreach ( $summary['post_ids'] as $pid ) {
			if ( '1' === (string) get_post_meta( $pid, '_gawao_migrated_wp_review', true ) ) {
				++$skipped;
				continue;
			}

			$type    = (string) get_post_meta( $pid, 'wp_review_type', true );
			$heading = sanitize_text_field( (string) get_post_meta( $pid, 'wp_review_heading', true ) );
			$desc    = sanitize_textarea_field( wp_strip_all_tags( (string) get_post_meta( $pid, 'wp_review_desc', true ) ) );
			$total   = (float) get_post_meta( $pid, 'wp_review_total', true );
			$price   = sanitize_text_field( (string) get_post_meta( $pid, 'wp_review_product_price', true ) );

			$raw_items = get_post_meta( $pid, 'wp_review_item', true );
			$criteria  = array();
			if ( is_array( $raw_items ) ) {
				foreach ( $raw_items as $it ) {
					if ( ! is_array( $it ) ) {
						continue;
					}
					$lbl = isset( $it['wp_review_item_title'] ) ? sanitize_text_field( (string) $it['wp_review_item_title'] ) : '';
					$sc  = isset( $it['wp_review_item_star'] ) ? (float) $it['wp_review_item_star'] : 0.0;
					if ( '' !== $lbl ) {
						$criteria[] = array(
							'label' => $lbl,
							'score' => self::normalize_wp_review_score( $sc, $type ),
						);
					}
				}
			}

			$pros_raw = (string) get_post_meta( $pid, 'wp_review_pros', true );
			$cons_raw = (string) get_post_meta( $pid, 'wp_review_cons', true );

			$raw_links = get_post_meta( $pid, 'wp_review_links', true );
			$ctas      = array();
			if ( is_array( $raw_links ) ) {
				foreach ( $raw_links as $lnk ) {
					if ( ! is_array( $lnk ) || empty( $lnk['url'] ) ) {
						continue;
					}
					$clean_u = esc_url_raw( (string) $lnk['url'] );
					if ( '' === $clean_u ) {
						continue;
					}
					$ctas[] = array(
						'label' => isset( $lnk['text'] ) ? sanitize_text_field( (string) $lnk['text'] ) : '',
						'url'   => $clean_u,
						'price' => '',
						'rel'   => 'sponsored nofollow',
						'style' => ( 0 === count( $ctas ) ) ? 'primary' : 'secondary',
					);
				}
			}

			$norm_total = $total > 0 ? self::normalize_wp_review_score( $total, $type ) : Gawao_Review_CPT::calculate_overall_score( $criteria, '' );
			$defaults   = Gawao_Review_CPT::get_default_review_data( $pid );

			$migrated_data = array_merge(
				$defaults,
				array(
					'enabled'       => '1',
					'product_name'  => '' !== $heading ? $heading : get_the_title( $pid ),
					'price'         => $price,
					'summary'       => $desc,
					'criteria'      => $criteria,
					'manual_score'  => empty( $criteria ) && $norm_total > 0 ? (string) $norm_total : '',
					'overall_score' => $norm_total,
					'pros'          => Gawao_Review_CPT::sanitize_line_list( wp_strip_all_tags( $pros_raw ) ),
					'cons'          => Gawao_Review_CPT::sanitize_line_list( wp_strip_all_tags( $cons_raw ) ),
					'ctas'          => $ctas,
				)
			);

			update_post_meta( $pid, Gawao_Review_CPT::META_DATA, $migrated_data );
			update_post_meta( $pid, Gawao_Review_CPT::META_ENABLED, '1' );
			update_post_meta( $pid, Gawao_Review_CPT::META_SCORE, $norm_total );
			update_post_meta( $pid, '_gawao_migrated_wp_review', '1' );
			++$imported;
		}

		return array(
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Render the Gawao Suite Admin Dashboard (`admin.php?page=gawao-review-box`).
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		global $wpdb;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'builder';
		if ( ! in_array( $active_tab, array( 'builder', 'settings', 'migrate' ), true ) ) {
			$active_tab = 'builder';
		}

		$settings       = gawao_review_box_get_settings();
		$counts         = wp_count_posts( Gawao_Review_CPT::POST_TYPE );
		$cpt_published  = isset( $counts->publish ) ? (int) $counts->publish : 0;

		// Count standard posts with an enabled per-post review box.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_rev_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id WHERE p.post_type = %s AND p.post_status = %s AND pm.meta_key = %s AND pm.meta_value = %s",
				'post',
				'publish',
				Gawao_Review_CPT::META_ENABLED,
				'1'
			)
		);

		$total_reviews  = $cpt_published + $post_rev_count;
		$tracked_links  = Gawao_Review_CPT::get_gawao_tracked_links();
		$link_page_on   = post_type_exists( 'gawao_link' ) || ! empty( $tracked_links );
		$wpr_summary    = self::get_wp_review_migration_summary();

		$css_path       = GAWAO_REVIEW_BOX_DIR . 'assets/review-front.css';
		$css_kb         = file_exists( $css_path ) ? number_format( filesize( $css_path ) / 1024, 1 ) : '5.3';

		$review_posts   = get_posts(
			array(
				'post_type'      => Gawao_Review_CPT::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		if ( ! is_array( $review_posts ) ) {
			$review_posts = array();
		}

		$add_new_url = admin_url( 'post-new.php?post_type=' . Gawao_Review_CPT::POST_TYPE );
		$all_url     = admin_url( 'edit.php?post_type=' . Gawao_Review_CPT::POST_TYPE );
		$base_url    = admin_url( 'admin.php?page=gawao-review-box' );
		?>
		<div class="wrap grb-admin-wrap">
			<!-- Header -->
			<div class="grb-header">
				<div class="grb-brand">
					<div class="grb-logo">
						<span class="dashicons dashicons-awards"></span>
					</div>
					<div>
						<h1>
							Gawao Review Box &amp; Specs Table
							<span class="grb-version-pill">v<?php echo esc_html( GAWAO_REVIEW_BOX_VERSION ); ?></span>
						</h1>
						<p class="grb-sub">
							<?php
							echo esc_html(
								Gawao_Review_I18n::admin_t(
									'Zero-JS Editorial Review Scorecards, Pros/Cons, Buy If / Skip If Matrix, Specs Tables, 2–3 Product Comparisons & Google Rich Results Schema.',
									'กล่องรีวิวคะแนนหลายแกน, Pros/Cons, Buy/Skip Matrix, ตารางสเปก, ตารางเปรียบเทียบสินค้า 2–3 รุ่น และ Google Pros/Cons Schema (0 KB JS!)'
								)
							);
							?>
						</p>
					</div>
				</div>

				<div class="grb-header-actions">
					<a href="<?php echo esc_url( $add_new_url ); ?>" class="button button-primary">
						<span class="dashicons dashicons-plus-alt2"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Add New Review Box', 'สร้างกล่องรีวิวใหม่' ) ); ?>
					</a>
					<a href="<?php echo esc_url( $all_url ); ?>" class="button">
						<span class="dashicons dashicons-list-view"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( 'All Review Boxes', 'จัดการกล่องรีวิวทั้งหมด' ) ); ?>
					</a>
				</div>
			</div>

			<?php if ( null !== self::$flash_notice ) : ?>
				<div class="grb-alert grb-alert--<?php echo esc_attr( self::$flash_notice['type'] ); ?>">
					<span class="dashicons <?php echo 'success' === self::$flash_notice['type'] ? 'dashicons-yes-alt' : 'dashicons-info'; ?>"></span>
					<span><?php echo esc_html( self::$flash_notice['message'] ); ?></span>
				</div>
			<?php endif; ?>

			<!-- 4 KPI Cards -->
			<div class="grb-stats">
				<div class="grb-stat">
					<div>
						<span class="grb-stat-label"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Published Review Boxes', 'กล่องรีวิวที่เผยแพร่แล้ว' ) ); ?></span>
						<div class="grb-stat-hint">
							<?php
							printf(
								/* translators: 1: CPT count, 2: post meta count */
								esc_html( Gawao_Review_I18n::admin_t( '%1$d Cards · %2$d Post Reviews', '%1$d การ์ดรีวิว · %2$d รีวิวในบทความ' ) ),
								$cpt_published,
								$post_rev_count
							);
							?>
						</div>
					</div>
					<strong class="grb-stat-val"><?php echo (int) $total_reviews; ?></strong>
				</div>

				<div class="grb-stat">
					<div>
						<span class="grb-stat-label"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Gawao Link Page Integration', 'เชื่อมต่อ Gawao Link Page' ) ); ?></span>
						<div class="grb-stat-hint"><?php echo esc_html( Gawao_Review_I18n::admin_t( '1-Click /go/<slug> Affiliate Picker', 'ตัวเลือกลิงก์ /go/ แบบไร้คุกกี้' ) ); ?></div>
					</div>
					<strong class="grb-stat-val <?php echo $link_page_on ? 'is-green' : 'is-blue'; ?>">
						<?php
						if ( $link_page_on ) {
							printf(
								/* translators: %d: tracked link count */
								esc_html( Gawao_Review_I18n::admin_t( 'Active (%d)', 'เชื่อมต่อแล้ว (%d)' ) ),
								count( $tracked_links )
							);
						} else {
							echo esc_html( Gawao_Review_I18n::admin_t( 'Standby', 'พร้อมเชื่อมต่อ' ) );
						}
						?>
					</strong>
				</div>

				<div class="grb-stat">
					<div>
						<span class="grb-stat-label"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Google Pros/Cons Schema', 'Google Pros/Cons Schema' ) ); ?></span>
						<div class="grb-stat-hint"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'positiveNotes + negativeNotes JSON-LD', 'ป้องกันซ้ำกับ Rank Math / Yoast' ) ); ?></div>
					</div>
					<strong class="grb-stat-val is-blue">
						<?php
						$sm = $settings['schema_mode'];
						echo esc_html( 'auto' === $sm ? 'Auto Guard' : ( 'on' === $sm ? 'Enabled' : 'Off' ) );
						?>
					</strong>
				</div>

				<div class="grb-stat">
					<div>
						<span class="grb-stat-label"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Frontend JS Footprint', 'ขนาดไฟล์ JS หน้าบ้าน' ) ); ?></span>
						<div class="grb-stat-hint">
							<?php
							printf(
								/* translators: %s: CSS size in KB */
								esc_html( Gawao_Review_I18n::admin_t( 'CSS %s KB (Conditional) · CF HIT Safe', 'CSS เพียง %s KB · รองรับ Cloudflare HIT' ) ),
								esc_html( $css_kb )
							);
							?>
						</div>
					</div>
					<strong class="grb-stat-val is-green">0 KB · Pure CSS</strong>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<div class="grb-tabs">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'builder', $base_url ) ); ?>" class="grb-tab <?php echo 'builder' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-shortcode"></span>
					<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Shortcode & Comparison Builder', 'สร้าง Shortcode & ตารางเปรียบเทียบ' ) ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base_url ) ); ?>" class="grb-tab <?php echo 'settings' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-admin-generic"></span>
					<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Settings & Schema', 'ตั้งค่าระบบและ Schema' ) ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'migrate', $base_url ) ); ?>" class="grb-tab <?php echo 'migrate' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-database-import"></span>
					<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Demo & WP Review Migration', 'ข้อมูลตัวอย่าง & ย้ายจาก WP Review' ) ); ?>
					<?php if ( $wpr_summary['pending'] > 0 ) : ?>
						<span class="grb-tab-badge"><?php echo (int) $wpr_summary['pending']; ?></span>
					<?php endif; ?>
				</a>
			</div>

			<?php if ( 'builder' === $active_tab ) : ?>
				<div class="grb-admin-grid">
					<!-- Interactive Shortcode & Comparison Builder -->
					<div class="grb-panel">
						<h2>
							<span class="dashicons dashicons-shortcode"></span>
							<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Interactive Shortcode & Comparison Matrix Builder', 'เครื่องมือสร้าง Shortcode กล่องรีวิวและตารางเปรียบเทียบ 2–3 รุ่น' ) ); ?>
						</h2>
						<p class="grb-panel-desc">
							<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Configure a Single Review Card or a 2–3 Product Comparison Matrix below, or insert the "Gawao Review Box & Specs" block directly inside Gutenberg.', 'เลือกสร้าง Shortcode สำหรับกล่องรีวิวเดี่ยว หรือตารางเปรียบเทียบสินค้า 2–3 รุ่นด้านล่าง (หรือค้นหาบล็อก "Gawao Review Box & Specs" ใน Gutenberg ได้โดยตรง)' ) ); ?>
						</p>

						<div class="grb-grid-2">
							<div class="grb-field">
								<label for="grb-b-mode"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Embed Type', 'รูปแบบการแสดงผล' ) ); ?></label>
								<select id="grb-b-mode" class="grb-select">
									<option value="single"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Single Review Box & Specs ([gawao_review])', 'กล่องรีวิวเดี่ยว + ตารางสเปก ([gawao_review])' ) ); ?></option>
									<option value="comparison"><?php echo esc_html( Gawao_Review_I18n::admin_t( '2–3 Product Comparison Matrix ([gawao_comparison])', 'ตารางเปรียบเทียบสินค้า 2–3 รุ่น ([gawao_comparison])' ) ); ?></option>
								</select>
							</div>

							<div class="grb-field">
								<label for="grb-b-lang"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Frontend Labels Language (9 Languages)', 'ภาษาป้ายหัวข้อหน้าบ้าน (รองรับ 9 ภาษา)' ) ); ?></label>
								<select id="grb-b-lang" class="grb-select">
									<option value=""><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Auto-Detect (Polylang / WPML / Site Locale)', 'ตรวจจับภาษาอัตโนมัติ (9 ภาษา)' ) ); ?></option>
									<option value="th">ไทย (TH)</option>
									<option value="en">English (EN)</option>
									<option value="vi">Tiếng Việt (VI)</option>
									<option value="de">Deutsch (DE)</option>
									<option value="fr">Français (FR)</option>
									<option value="zh">中文 (ZH)</option>
									<option value="es">Español (ES)</option>
									<option value="ja">日本語 (JA)</option>
									<option value="ko">한국어 (KO)</option>
								</select>
							</div>
						</div>

						<!-- Single Review Selector -->
						<div id="grb-b-single-wrap" class="grb-field">
							<label for="grb-b-id"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Select Review Box', 'เลือกกล่องรีวิว' ) ); ?></label>
							<select id="grb-b-id" class="grb-select">
								<option value=""><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Current Article Attached Review ([gawao_review])', 'ใช้ข้อมูลรีวิวที่แนบในบทความนั้นๆ ([gawao_review])' ) ); ?></option>
								<?php foreach ( $review_posts as $rp ) : ?>
									<?php $rp_score = (float) get_post_meta( $rp->ID, Gawao_Review_CPT::META_SCORE, true ); ?>
									<option value="<?php echo esc_attr( (string) $rp->ID ); ?>">
										<?php echo esc_html( sprintf( '#%d — %s (%.1f/10)', (int) $rp->ID, $rp->post_title, $rp_score ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<!-- Comparison Multi-Picker -->
						<div id="grb-b-cmp-wrap" class="grb-field is-hidden">
							<label><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Check 2–3 Review Boxes to Compare Side-by-Side:', 'ติ๊กเลือก 2–3 กล่องรีวิวที่ต้องการนำมาเปรียบเทียบสเปกและคะแนน:' ) ); ?></label>
							<?php if ( empty( $review_posts ) ) : ?>
								<p class="grb-muted-note"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'No reusable Review Boxes yet — click "Insert Sample Deep Review Demo" on the right to create 2 ready-to-compare demo items!', 'ยังไม่มีการ์ดรีวิว — กดปุ่ม "สร้างตัวอย่างรีวิวเชิงลึก (Demo)" ด้านขวามือเพื่อสร้างข้อมูลตัวอย่าง 2 รุ่นสำหรับเปรียบเทียบได้ทันที!' ) ); ?></p>
							<?php else : ?>
								<div class="grb-cmp-checklist">
									<?php foreach ( $review_posts as $idx => $rp ) : ?>
										<?php $rp_score = (float) get_post_meta( $rp->ID, Gawao_Review_CPT::META_SCORE, true ); ?>
										<label class="grb-cmp-check-item">
											<input type="checkbox" class="grb-b-cmp-cb" value="<?php echo esc_attr( (string) $rp->ID ); ?>" <?php checked( $idx < 2 ); ?> />
											<span><?php echo esc_html( sprintf( '#%d — %s (%.1f/10)', (int) $rp->ID, $rp->post_title, $rp_score ) ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="grb-grid-2">
							<div class="grb-field" id="grb-b-schema-wrap">
								<label for="grb-b-schema"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'JSON-LD Schema Override', 'การส่ง JSON-LD Schema' ) ); ?></label>
								<select id="grb-b-schema" class="grb-select">
									<option value=""><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Default (Follow Global Auto Guard)', 'ตามค่าเริ่มต้น (Auto Guard)' ) ); ?></option>
									<option value="on">schema="on"</option>
									<option value="off">schema="off"</option>
								</select>
							</div>

							<div class="grb-field">
								<label for="grb-b-accent"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Custom Accent Color (optional)', 'สีหลักเฉพาะกล่องนี้ (ถ้าต้องการเปลี่ยน)' ) ); ?></label>
								<input type="text" id="grb-b-accent" class="grb-input" placeholder="<?php echo esc_attr( $settings['accent_color'] ); ?>" />
							</div>
						</div>

						<div class="grb-shortcode-output-box">
							<code id="grb-b-result">[gawao_review]</code>
							<button type="button" class="button button-primary" id="grb-b-copy-btn">
								<span class="dashicons dashicons-clipboard"></span>
								<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Copy Shortcode', 'คัดลอก Shortcode' ) ); ?></span>
							</button>
						</div>
					</div>

					<!-- Right Column: 1-Click Sample Deep Review Demo & Quick List -->
					<div class="grb-side-stack">
						<div class="grb-panel">
							<h2>
								<span class="dashicons dashicons-welcome-learn-more"></span>
								<?php echo esc_html( Gawao_Review_I18n::admin_t( '1-Click Sample Deep Review Demo', 'สร้างตัวอย่างรีวิวเชิงลึกใน 1 คลิก' ) ); ?>
							</h2>
							<p class="grb-panel-desc">
								<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Instantly generate 2 flagship sample review cards (MacBook Pro M4 Pro & MacBook Air M4) complete with 4-axis scorecards, Pros/Cons, Buy If / Skip If matrices, 5-row specs tables, and CTA buttons so you can test both single reviews and side-by-side comparisons immediately.', 'สร้างการ์ดรีวิวตัวอย่างแบบจัดเต็ม 2 รุ่นพร้อมคะแนน 4 แกน, Pros/Cons, ตารางช่วยตัดสินใจ Buy If / Skip If และตารางสเปก เพื่อทดสอบทั้งกล่องรีวิวเดี่ยวและตารางเปรียบเทียบ 2 รุ่นได้ทันที' ) ); ?>
							</p>
							<form method="post" action="">
								<?php wp_nonce_field( 'gawao_rb_admin_action', 'gawao_rb_admin_nonce' ); ?>
								<input type="hidden" name="gawao_rb_admin_action" value="insert_demo" />
								<button type="submit" class="button button-primary">
									<span class="dashicons dashicons-plus-alt"></span>
									<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Insert Sample Deep Review Demo', 'สร้างตัวอย่างรีวิวเชิงลึก (Demo)' ) ); ?>
								</button>
							</form>
						</div>

						<div class="grb-panel">
							<h2>
								<span class="dashicons dashicons-awards"></span>
								<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Recent Reusable Review Boxes', 'กล่องรีวิวล่าสุด' ) ); ?>
							</h2>
							<?php if ( empty( $review_posts ) ) : ?>
								<p class="grb-muted-note"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'No reusable review boxes created yet.', 'ยังไม่มีกล่องรีวิวที่สร้างไว้' ) ); ?></p>
							<?php else : ?>
								<div class="grb-mini-list">
									<?php foreach ( array_slice( $review_posts, 0, 6 ) as $rp ) : ?>
										<?php
										$d_rp = Gawao_Review_CPT::get_review_data( $rp->ID );
										$sc_s = sprintf( '[gawao_review id="%d"]', (int) $rp->ID );
										?>
										<div class="grb-mini-row">
											<div>
												<a href="<?php echo esc_url( (string) get_edit_post_link( $rp->ID ) ); ?>" class="grb-mini-title">
													<?php echo esc_html( $rp->post_title ); ?>
												</a>
												<div class="grb-mini-meta">
													<span><?php echo esc_html( number_format( (float) $d_rp['overall_score'], 1 ) . '/10' ); ?></span>
													&middot;
													<span><?php echo esc_html( $d_rp['category_type'] ); ?></span>
												</div>
											</div>
											<code class="grb-copy-pill" data-copy="<?php echo esc_attr( $sc_s ); ?>" title="Click to copy"><?php echo esc_html( $sc_s ); ?></code>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>

			<?php elseif ( 'settings' === $active_tab ) : ?>
				<div class="grb-panel">
					<h2>
						<span class="dashicons dashicons-admin-settings"></span>
						<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Global Review Box, Schema & Disclosure Settings', 'ตั้งค่าระบบกล่องรีวิว, Google Schema และข้อความเปิดเผยข้อมูล' ) ); ?>
					</h2>

					<form method="post" action="">
						<?php wp_nonce_field( 'gawao_rb_admin_action', 'gawao_rb_admin_nonce' ); ?>
						<input type="hidden" name="gawao_rb_admin_action" value="save_settings" />

						<div class="grb-settings-rows">
							<div class="grb-setting-item">
								<div>
									<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Per-Post Review Meta Box on Articles (`post`)', 'เปิดกล่องตั้งค่ารีวิวท้ายหน้าแก้ไขบทความทั่วไป (`post`)' ) ); ?></strong>
									<p><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Allows authors to attach a review directly to any standard blog post and render it with [gawao_review].', 'ช่วยให้ผู้เขียนแนบข้อมูลรีวิวไว้ในตัวบทความได้โดยตรง (แสดงผลด้วย [gawao_review] โดยไม่ต้องใส่ id)' ) ); ?></p>
								</div>
								<label class="grb-switch-label">
									<input type="checkbox" name="enable_post_metabox" value="1" <?php checked( '1', $settings['enable_post_metabox'] ); ?> />
									<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Enabled', 'เปิดใช้งาน' ) ); ?></span>
								</label>
							</div>

							<div class="grb-setting-item">
								<div>
									<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Auto-Insert Attached Per-Post Review', 'แทรกกล่องรีวิวประจำบทความอัตโนมัติ' ) ); ?></strong>
									<p><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Automatically prepend or append an enabled per-article review if [gawao_review] is not manually placed inside the post.', 'แทรกกล่องรีวิวต้นหรือท้ายบทความอัตโนมัติ (เฉพาะบทความที่ติ๊กเปิดรีวิวและไม่ได้วาง Shortcode เอง)' ) ); ?></p>
								</div>
								<select name="auto_append_post_review" class="grb-select grb-select--setting">
									<option value="none" <?php selected( 'none', $settings['auto_append_post_review'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Manual (Shortcode / Gutenberg Block only)', 'วางเองด้วย Shortcode หรือ Gutenberg Block' ) ); ?></option>
									<option value="bottom" <?php selected( 'bottom', $settings['auto_append_post_review'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Auto-Append at Bottom of Article', 'แทรกท้ายบทความอัตโนมัติ' ) ); ?></option>
									<option value="top" <?php selected( 'top', $settings['auto_append_post_review'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Auto-Prepend at Top of Article', 'แทรกต้นบทความอัตโนมัติ' ) ); ?></option>
								</select>
							</div>

							<div class="grb-setting-item">
								<div>
									<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Google Pros/Cons `Review` JSON-LD Schema Mode', 'โหมดส่ง Google Pros/Cons `Review` JSON-LD Schema' ) ); ?></strong>
									<p><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Outputs Product or SoftwareApplication + Review + positiveNotes/negativeNotes ItemList. Auto mode automatically skips if Rank Math / Yoast / WooCommerce already outputs Product schema on that post (and EditorialOnly items always skip schema).', 'ส่ง JSON-LD พร้อม positiveNotes / negativeNotes สำหรับ Google Rich Results โดยโหมด Auto จะงดส่งซ้ำหากตรวจพบ Product Schema จาก Rank Math / Yoast ในหน้านั้น' ) ); ?></p>
								</div>
								<select name="schema_mode" class="grb-select grb-select--setting">
									<option value="auto" <?php selected( 'auto', $settings['schema_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Auto (Recommended — Smart Duplicate Guard)', 'Auto (แนะนำ — ป้องกันซ้ำอัตโนมัติ)' ) ); ?></option>
									<option value="on" <?php selected( 'on', $settings['schema_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Always On (except EditorialOnly)', 'เปิดตลอด (ยกเว้นหมวด EditorialOnly)' ) ); ?></option>
									<option value="off" <?php selected( 'off', $settings['schema_mode'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Disabled Globally', 'ปิดการส่ง Schema ทั้งระบบ' ) ); ?></option>
								</select>
							</div>

							<div class="grb-setting-item">
								<div>
									<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Default Brand Accent Color & Currency', 'สีหลักของป้าย/ปุ่ม CTA และสกุลเงินเริ่มต้น' ) ); ?></strong>
									<p><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Used for Editor\'s Choice ribbons and primary affiliate CTA buttons.', 'ใช้แสดงบนป้ายรางวัลและปุ่มเช็คราคาหลัก รองรับทั้งโหมดสว่างและโหมดมืด' ) ); ?></p>
								</div>
								<div class="grb-inline-pair">
									<input type="color" name="accent_color" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" style="height:38px;width:54px;padding:2px;border-radius:8px;border:1px solid #cbd5e1;cursor:pointer;" />
									<select name="default_currency" class="grb-select" style="width:110px;">
										<?php foreach ( Gawao_Review_CPT::ALLOWED_CURRENCIES as $curr ) : ?>
											<option value="<?php echo esc_attr( $curr ); ?>" <?php selected( $curr, $settings['default_currency'] ); ?>><?php echo esc_html( $curr ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="grb-setting-item">
								<div>
									<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Default YMYL / Affiliate / Crypto NFA Footer', 'ข้อความเปิดเผยข้อมูลท้ายกล่องรีวิวเริ่มต้น (รองรับ 9 ภาษาอัตโนมัติ)' ) ); ?></strong>
									<p><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Automatically rendered in the visitor\'s active language (TH, EN, VI, DE, FR, ZH, ES, JA, KO).', 'แปลเป็นภาษาของหน้านั้นๆ อัตโนมัติครบ 9 ภาษา (หรือระบุข้อความกำหนดเองด้านล่าง)' ) ); ?></p>
								</div>
								<select name="default_disclosure_type" class="grb-select grb-select--setting">
									<option value="affiliate" <?php selected( 'affiliate', $settings['default_disclosure_type'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Editorial & Affiliate Disclosure (9-Lang)', 'Affiliate Disclosure (9 ภาษาอัตโนมัติ)' ) ); ?></option>
									<option value="crypto_nfa" <?php selected( 'crypto_nfa', $settings['default_disclosure_type'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Crypto / Financial NFA Warning (9-Lang)', 'คำเตือนสินทรัพย์ดิจิทัล NFA / DYOR (9 ภาษา)' ) ); ?></option>
									<option value="both" <?php selected( 'both', $settings['default_disclosure_type'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Combined Affiliate + Financial NFA (9-Lang)', 'รวม Affiliate + คำเตือน NFA (9 ภาษา)' ) ); ?></option>
									<option value="none" <?php selected( 'none', $settings['default_disclosure_type'] ); ?>><?php echo esc_html( Gawao_Review_I18n::admin_t( 'None (Hidden by default)', 'ซ่อนข้อความเริ่มต้น' ) ); ?></option>
								</select>
							</div>

							<div class="grb-field" style="margin-top:12px;">
								<label for="grb_custom_disc_global"><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Optional Global Custom Disclosure Override (leave blank to use automatic 9-language translation above)', 'ข้อความเปิดเผยข้อมูลกำหนดเองระดับเว็บไซต์ (เว้นว่างไว้เพื่อใช้ระบบแปลอัตโนมัติ 9 ภาษา)' ) ); ?></label>
								<textarea id="grb_custom_disc_global" name="custom_disclosure_text" class="grb-textarea" rows="2"><?php echo esc_textarea( $settings['custom_disclosure_text'] ); ?></textarea>
							</div>

							<div class="grb-setting-item" style="margin-top:12px;">
								<div>
									<strong><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Clean Data Removal on Plugin Uninstall', 'ลบข้อมูลทั้งหมดเมื่อถอนการติดตั้งปลั๊กอิน (Uninstall)' ) ); ?></strong>
									<p><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Keep unchecked for safe plugin updates; check only if permanently removing all Review Boxes and postmeta.', 'แนะนำให้เว้นว่างไว้เพื่อความปลอดภัยเวลาอัปเดตปลั๊กอิน' ) ); ?></p>
								</div>
								<label class="grb-switch-label">
									<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( '1', $settings['delete_on_uninstall'] ); ?> />
									<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Delete all data on uninstall', 'ลบข้อมูลเมื่อถอนการติดตั้ง' ) ); ?></span>
								</label>
							</div>
						</div>

						<div style="margin-top:20px;">
							<button type="submit" class="button button-primary">
								<span class="dashicons dashicons-saved"></span>
								<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Save Settings', 'บันทึกการตั้งค่า' ) ); ?>
							</button>
						</div>
					</form>
				</div>

			<?php elseif ( 'migrate' === $active_tab ) : ?>
				<div class="grb-admin-grid">
					<div class="grb-panel">
						<h2>
							<span class="dashicons dashicons-database-import"></span>
							<?php echo esc_html( Gawao_Review_I18n::admin_t( '1-Click Migration from WP Review (`wp_review_*`)', 'ย้ายข้อมูลจากปลั๊กอิน WP Review (`wp_review_*`) ใน 1 คลิก' ) ); ?>
						</h2>
						<p class="grb-panel-desc">
							<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Automatically scans postmeta for legacy WP Review scorecards (5-Star, 10-Point, and 100% scales), normalizes all ratings to 0.0–10.0, and imports headings, summaries, criteria, Pros, Cons, prices, and CTA links non-destructively.', 'สแกนข้อมูลรีวิวเดิมจากปลั๊กอิน WP Review (ทั้งระบบ 5 ดาว, 10 คะแนน และ 100%) แปลงเป็นสเกลมาตรฐาน 0.0–10.0 พร้อมดึงหัวข้อ, บทสรุป, Pros/Cons และปุ่มลิงก์เข้าสู่ Gawao Review Box โดยไม่ลบข้อมูลต้นฉบับ' ) ); ?>
						</p>

						<div class="grb-migrate-stats">
							<div>
								<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Detected WP Review Posts:', 'ตรวจพบข้อมูล WP Review:' ) ); ?></span>
								<strong><?php echo (int) $wpr_summary['total']; ?></strong>
							</div>
							<div>
								<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Already Migrated:', 'ย้ายสำเร็จแล้ว:' ) ); ?></span>
								<strong><?php echo (int) $wpr_summary['migrated']; ?></strong>
							</div>
							<div>
								<span><?php echo esc_html( Gawao_Review_I18n::admin_t( 'Pending Migration:', 'รอดำเนินการย้าย:' ) ); ?></span>
								<strong><?php echo (int) $wpr_summary['pending']; ?></strong>
							</div>
						</div>

						<?php if ( $wpr_summary['pending'] > 0 ) : ?>
							<form method="post" action="">
								<?php wp_nonce_field( 'gawao_rb_admin_action', 'gawao_rb_admin_nonce' ); ?>
								<input type="hidden" name="gawao_rb_admin_action" value="migrate_wp_review" />
								<button type="submit" class="button button-primary">
									<span class="dashicons dashicons-update"></span>
									<?php
									printf(
										/* translators: %d: pending count */
										esc_html( Gawao_Review_I18n::admin_t( 'Migrate %d WP Review Posts Now', 'เริ่มย้ายข้อมูล WP Review ทั้ง %d รายการทันที' ) ),
										(int) $wpr_summary['pending']
									);
									?>
								</button>
							</form>
						<?php else : ?>
							<div class="grb-clean-badge">
								<span class="dashicons dashicons-yes-alt"></span>
								<?php
								echo esc_html(
									$wpr_summary['total'] > 0
										? Gawao_Review_I18n::admin_t( 'All detected WP Review posts have been migrated!', 'ข้อมูลจาก WP Review ทั้งหมดถูกย้ายครบถ้วนแล้ว!' )
										: Gawao_Review_I18n::admin_t( 'No legacy WP Review (`wp_review_*`) postmeta detected on this site.', 'ไม่พบข้อมูลตกค้างจากปลั๊กอิน WP Review (`wp_review_*`) บนเว็บไซต์นี้' )
								);
								?>
							</div>
						<?php endif; ?>
					</div>

					<div class="grb-panel">
						<h2>
							<span class="dashicons dashicons-welcome-learn-more"></span>
							<?php echo esc_html( Gawao_Review_I18n::admin_t( '1-Click Sample Deep Review Demo', 'สร้างตัวอย่างรีวิวเชิงลึก (Demo)' ) ); ?>
						</h2>
						<p class="grb-panel-desc">
							<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Create 2 complete sample review cards to test single review scorecards and 2-product side-by-side comparison tables immediately.', 'สร้างการ์ดรีวิวตัวอย่าง 2 รุ่นพร้อมตารางสเปกและคะแนนครบชุด (ปลอดภัย กดซ้ำไม่สร้างรายการซ้ำ)' ) ); ?>
						</p>
						<form method="post" action="">
							<?php wp_nonce_field( 'gawao_rb_admin_action', 'gawao_rb_admin_nonce' ); ?>
							<input type="hidden" name="gawao_rb_admin_action" value="insert_demo" />
							<button type="submit" class="button button-primary">
								<span class="dashicons dashicons-plus-alt"></span>
								<?php echo esc_html( Gawao_Review_I18n::admin_t( 'Insert Sample Deep Review Demo', 'สร้างตัวอย่างรีวิวเชิงลึก (Demo)' ) ); ?>
							</button>
						</form>
					</div>
				</div>
			<?php endif; ?>

			<!-- Standard Gawao Suite Credit Footer -->
			<div class="gawao-plugin-credit-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:16px;font-size:12.5px;color:#64748b;">
				<span>Gawao Review Box &amp; Specs Table v<?php echo esc_html( GAWAO_REVIEW_BOX_VERSION ); ?></span>
				<span>&middot;</span>
				<span>Plugin by <a href="https://gawao.com" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:none;"><strong>Gawao</strong></a></span>
			</div>
		</div>
		<?php
	}
}
