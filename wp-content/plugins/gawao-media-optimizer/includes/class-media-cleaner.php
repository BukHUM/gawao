<?php
/**
 * Gawao Local WebP & Media Cleaner — Smart Unused Media Deep Scanner & Quarantine Vault
 *
 * Scans attachments in safe AJAX chunks across Featured Images, WooCommerce galleries,
 * Gutenberg blocks, Classic HTML, Elementor, ACF, Rank Math / Yoast, Term/User meta,
 * Gawao Suite plugins, Site Icon, Custom Logo, and Theme Mods, with a locked Quarantine
 * vault supporting instant 1-Click Restore.
 *
 * @package Gawao_Media_Optimizer
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Media_Cleaner {

	/**
	 * Option key storing the most recent unused media scan results.
	 */
	const SCAN_RESULTS_OPTION = 'gawao_media_unused_scan';

	/**
	 * Subdirectory inside `wp-content/uploads/` used for quarantined files.
	 */
	const QUARANTINE_SUBDIR = 'gawao-media-quarantine';

	/**
	 * Boot admin-only hooks (0 KB frontend footprint).
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		// Hide quarantined attachments from the "Add Media" picker modal so editors don't insert parked files.
		add_filter( 'ajax_query_attachments_args', array( __CLASS__, 'exclude_quarantined_from_modal' ) );

		// If a quarantined attachment is deleted via WP core Media Library, clean up its vault folder too.
		add_action( 'delete_attachment', array( __CLASS__, 'cleanup_vault_on_core_delete' ) );
	}

	/**
	 * Exclude quarantined attachments from Media Modal AJAX queries.
	 *
	 * @param array<string,mixed> $query WP_Query args for attachment modal.
	 * @return array<string,mixed>
	 */
	public static function exclude_quarantined_from_modal( $query ) {
		if ( ! is_array( $query ) ) {
			return $query;
		}
		$meta_query   = isset( $query['meta_query'] ) && is_array( $query['meta_query'] ) ? $query['meta_query'] : array();
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_gawao_quarantined',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_gawao_quarantined',
				'value'   => '1',
				'compare' => '!=',
			),
		);
		$query['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		return $query;
	}

	/**
	 * Return absolute path to `/uploads/gawao-media-quarantine/`.
	 *
	 * @return string
	 */
	public static function get_quarantine_base_dir() {
		$uploads = wp_get_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . self::QUARANTINE_SUBDIR;
	}

	/**
	 * Ensure `/uploads/gawao-media-quarantine/` exists and is locked with `.htaccess` + `index.php`.
	 *
	 * @return array<string,mixed> Diagnostics array.
	 */
	public static function ensure_quarantine_dir() {
		$dir     = self::get_quarantine_base_dir();
		$created = wp_mkdir_p( $dir );

		$htaccess_path = trailingslashit( $dir ) . '.htaccess';
		$index_path    = trailingslashit( $dir ) . 'index.php';

		if ( $created && ! file_exists( $htaccess_path ) ) {
			$rules = "Options -Indexes\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $htaccess_path, $rules );
		}

		if ( $created && ! file_exists( $index_path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $index_path, "<?php\n// Silence is golden.\n" );
		}

		return array(
			'path'         => $dir,
			'exists'       => is_dir( $dir ),
			'writable'     => is_dir( $dir ) && wp_is_writable( $dir ),
			'has_htaccess' => file_exists( $htaccess_path ),
			'has_index'    => file_exists( $index_path ),
		);
	}

	/**
	 * Count total non-quarantined attachments in the Media Library for scan progress bar.
	 *
	 * @return int
	 */
	public static function count_scannable_attachments() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(p.ID)
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} q
				  ON (q.post_id = p.ID AND q.meta_key = %s)
				WHERE p.post_type = %s
				  AND (q.meta_value IS NULL OR q.meta_value != %s)",
				'_gawao_quarantined',
				'attachment',
				'1'
			)
		);
	}

	/**
	 * Run a chunked unused-media scan batch.
	 *
	 * When `$offset === 0`, resets cached scan results. Appends newly discovered unused
	 * attachments into `SCAN_RESULTS_OPTION` so results persist across page refreshes.
	 *
	 * @param int $offset Batch offset (>= 0).
	 * @param int $limit  Batch size (1..40).
	 * @return array<string,mixed>
	 */
	public static function scan_batch( $offset = 0, $limit = 20 ) {
		global $wpdb;

		$offset = max( 0, absint( $offset ) );
		$limit  = max( 1, min( 40, absint( $limit ) ) );
		$total  = self::count_scannable_attachments();

		if ( 0 === $offset ) {
			$state = array(
				'scanned_at' => current_time( 'mysql' ),
				'total'      => $total,
				'items'      => array(),
			);
		} else {
			$state = get_option( self::SCAN_RESULTS_OPTION, array() );
			if ( ! is_array( $state ) || ! isset( $state['items'] ) || ! is_array( $state['items'] ) ) {
				$state = array(
					'scanned_at' => current_time( 'mysql' ),
					'total'      => $total,
					'items'      => array(),
				);
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$attachments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_title, p.post_mime_type, p.post_date, p.post_parent
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} q
				  ON (q.post_id = p.ID AND q.meta_key = %s)
				WHERE p.post_type = %s
				  AND (q.meta_value IS NULL OR q.meta_value != %s)
				ORDER BY p.ID DESC
				LIMIT %d OFFSET %d",
				'_gawao_quarantined',
				'attachment',
				'1',
				$limit,
				$offset
			)
		);

		$global_refs = self::collect_global_references();
		$batch_found = array();

		if ( ! empty( $attachments ) ) {
			foreach ( $attachments as $att ) {
				$att_id = (int) $att->ID;
				if ( ! self::is_attachment_referenced( $att_id, $global_refs ) ) {
					$item = self::format_unused_item( $att );
					if ( null !== $item ) {
						$batch_found[]               = $item;
						$state['items'][ $att_id ] = $item;
					}
				}
			}
		}

		$processed          = min( $total, $offset + count( is_array( $attachments ) ? $attachments : array() ) );
		$done               = ( empty( $attachments ) || $processed >= $total );
		$state['total']     = $total;
		$state['scanned_at'] = current_time( 'mysql' );

		update_option( self::SCAN_RESULTS_OPTION, $state, false );

		return array(
			'done'         => $done,
			'total'        => $total,
			'processed'    => $processed,
			'next_offset'  => $processed,
			'batch_unused' => $batch_found,
			'total_unused' => count( $state['items'] ),
		);
	}

	/**
	 * Return persisted unused scan results (filtering out any attachment quarantined/deleted since scan).
	 *
	 * @return array<string,mixed>
	 */
	public static function get_saved_scan_results() {
		$state = get_option( self::SCAN_RESULTS_OPTION, array() );
		if ( ! is_array( $state ) || empty( $state['items'] ) || ! is_array( $state['items'] ) ) {
			return array(
				'scanned_at' => isset( $state['scanned_at'] ) ? (string) $state['scanned_at'] : '',
				'total'      => isset( $state['total'] ) ? (int) $state['total'] : 0,
				'items'      => array(),
			);
		}

		$clean_items = array();
		foreach ( $state['items'] as $id => $item ) {
			$att_id = absint( $id );
			$post   = get_post( $att_id );
			if ( ! $post || 'attachment' !== $post->post_type ) {
				continue;
			}
			if ( '1' === (string) get_post_meta( $att_id, '_gawao_quarantined', true ) ) {
				continue;
			}
			$clean_items[] = $item;
		}

		return array(
			'scanned_at' => isset( $state['scanned_at'] ) ? (string) $state['scanned_at'] : '',
			'total'      => isset( $state['total'] ) ? (int) $state['total'] : 0,
			'items'      => $clean_items,
		);
	}

	/**
	 * Collect global protected attachment IDs and option text haystacks once per batch.
	 *
	 * Covers `site_icon`, `custom_logo`, `theme_mods_*`, `widget_*`, `gawao_*` options,
	 * Rank Math / Yoast social fallbacks, `_thumbnail_id`, and WooCommerce `_product_image_gallery`.
	 *
	 * @return array<string,mixed>
	 */
	private static function collect_global_references() {
		global $wpdb;

		$protected_ids = array();

		$site_icon = absint( get_option( 'site_icon', 0 ) );
		if ( $site_icon > 0 ) {
			$protected_ids[ $site_icon ] = true;
		}

		$custom_logo = absint( get_theme_mod( 'custom_logo', 0 ) );
		if ( $custom_logo > 0 ) {
			$protected_ids[ $custom_logo ] = true;
		}

		$header_data = get_theme_mod( 'header_image_data' );
		if ( is_object( $header_data ) && ! empty( $header_data->attachment_id ) ) {
			$protected_ids[ absint( $header_data->attachment_id ) ] = true;
		} elseif ( is_array( $header_data ) && ! empty( $header_data['attachment_id'] ) ) {
			$protected_ids[ absint( $header_data['attachment_id'] ) ] = true;
		}

		// Featured images (`_thumbnail_id`) on non-trashed posts/pages/CPTs.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$thumb_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				  AND p.post_status NOT IN (%s, %s)",
				'_thumbnail_id',
				'trash',
				'auto-draft'
			)
		);
		if ( is_array( $thumb_ids ) ) {
			foreach ( $thumb_ids as $tid ) {
				$tid_int = absint( $tid );
				if ( $tid_int > 0 ) {
					$protected_ids[ $tid_int ] = true;
				}
			}
		}

		// WooCommerce `_product_image_gallery` comma-separated attachment IDs.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$galleries = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT pm.meta_value
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				  AND pm.meta_value != ''
				  AND p.post_status NOT IN (%s, %s)",
				'_product_image_gallery',
				'trash',
				'auto-draft'
			)
		);
		if ( is_array( $galleries ) ) {
			foreach ( $galleries as $csv ) {
				$parts = explode( ',', (string) $csv );
				foreach ( $parts as $part ) {
					$gid = absint( trim( $part ) );
					if ( $gid > 0 ) {
						$protected_ids[ $gid ] = true;
					}
				}
			}
		}

		// Theme mods, widgets, Gawao Suite options, and SEO social options haystack.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$opt_values = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_value
				FROM {$wpdb->options}
				WHERE option_name LIKE %s
				   OR option_name LIKE %s
				   OR option_name LIKE %s
				   OR option_name IN (%s, %s, %s)",
				$wpdb->esc_like( 'theme_mods_' ) . '%',
				$wpdb->esc_like( 'widget_' ) . '%',
				$wpdb->esc_like( 'gawao_' ) . '%',
				'rank-math-options-titles',
				'wpseo_social',
				'wpseo_titles'
			)
		);

		$options_blob = is_array( $opt_values ) ? implode( "\n", $opt_values ) : '';

		return array(
			'ids'          => $protected_ids,
			'options_blob' => $options_blob,
		);
	}

	/**
	 * Deep-check whether an attachment is referenced anywhere in WordPress.
	 *
	 * @param int                 $att_id      Attachment ID.
	 * @param array<string,mixed> $global_refs Preloaded global references.
	 * @return bool True if referenced (used), false if unused.
	 */
	public static function is_attachment_referenced( $att_id, $global_refs ) {
		global $wpdb;

		$att_id = absint( $att_id );
		if ( $att_id <= 0 ) {
			return true;
		}

		// 1. Global protected IDs (Site Icon, Custom Logo, Featured Images, WooCommerce Gallery).
		if ( ! empty( $global_refs['ids'][ $att_id ] ) ) {
			return true;
		}

		$attached_rel = (string) get_post_meta( $att_id, '_wp_attached_file', true );
		if ( '' === $attached_rel ) {
			$abs_file     = get_attached_file( $att_id );
			$attached_rel = $abs_file ? wp_basename( $abs_file ) : '';
		}
		if ( '' === $attached_rel ) {
			return false;
		}

		$attached_rel = ltrim( wp_normalize_path( $attached_rel ), '/' );
		$basename     = wp_basename( $attached_rel );
		$dir_rel      = trim( dirname( $attached_rel ), './\\' );
		$stem         = pathinfo( $basename, PATHINFO_FILENAME );
		$stem_prefix  = ( '' !== $dir_rel ? $dir_rel . '/' : '' ) . $stem;

		// Gather all known filenames for this attachment (main + sub-sizes + kept originals).
		$known_filenames = array( $basename );
		$meta            = wp_get_attachment_metadata( $att_id );
		if ( is_array( $meta ) ) {
			if ( ! empty( $meta['original_image'] ) ) {
				$known_filenames[] = (string) $meta['original_image'];
			}
			if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $sz ) {
					if ( ! empty( $sz['file'] ) ) {
						$known_filenames[] = (string) $sz['file'];
					}
				}
			}
		}
		$kept_orig = get_post_meta( $att_id, '_gawao_webp_kept_originals', true );
		if ( is_array( $kept_orig ) ) {
			foreach ( $kept_orig as $krel ) {
				$known_filenames[] = wp_basename( (string) $krel );
			}
		}
		$known_filenames = array_values( array_unique( array_filter( $known_filenames ) ) );

		// 2. Check Theme Mods / Widgets / Gawao Suite options blob.
		if ( ! empty( $global_refs['options_blob'] ) ) {
			$blob = (string) $global_refs['options_blob'];
			foreach ( $known_filenames as $fn ) {
				if ( false !== strpos( $blob, $fn ) ) {
					return true;
				}
			}
			// Check serialized integer/string ID in theme_mods/widgets.
			if (
				false !== strpos( $blob, 'i:' . $att_id . ';' ) ||
				false !== strpos( $blob, '"id":' . $att_id ) ||
				false !== strpos( $blob, '"' . $att_id . '"' )
			) {
				return true;
			}
		}

		// 3. Check `post_content` & `post_excerpt` of non-trashed posts/pages/CPTs.
		// Match `wp-image-<ID>`, Gutenberg `"id":<ID>`, `"mediaId":<ID>`, exact `stem.` (any ext), or `basename`.
		$like_wp_image  = '%' . $wpdb->esc_like( 'wp-image-' . $att_id ) . '%';
		$like_json_id   = '%' . $wpdb->esc_like( '"id":' . $att_id ) . '%';
		$like_json_id_s = '%' . $wpdb->esc_like( '"id": ' . $att_id ) . '%';
		$like_stem_dot  = '%' . $wpdb->esc_like( $stem_prefix . '.' ) . '%';
		$like_basename  = '%' . $wpdb->esc_like( $basename ) . '%';
		$like_stem_sub  = '%' . $wpdb->esc_like( $stem_prefix . '-' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_hit = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID
				FROM {$wpdb->posts}
				WHERE post_type NOT IN (%s, %s)
				  AND post_status NOT IN (%s, %s)
				  AND (
				        post_content LIKE %s
				     OR post_content LIKE %s
				     OR post_content LIKE %s
				     OR post_content LIKE %s
				     OR post_content LIKE %s
				     OR post_excerpt LIKE %s
				     OR post_excerpt LIKE %s
				  )
				LIMIT 1",
				'revision',
				'attachment',
				'trash',
				'auto-draft',
				$like_wp_image,
				$like_json_id,
				$like_json_id_s,
				$like_stem_dot,
				$like_basename,
				$like_stem_dot,
				$like_basename
			)
		);
		if ( ! empty( $post_hit ) ) {
			return true;
		}

		// Secondary check for resized sub-size URLs (e.g. `2026/04/photo-300x200.webp`) or `[gallery ids="..."]`.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sub_candidates = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_content
				FROM {$wpdb->posts}
				WHERE post_type NOT IN (%s, %s)
				  AND post_status NOT IN (%s, %s)
				  AND (post_content LIKE %s OR post_content LIKE %s)
				LIMIT 15",
				'revision',
				'attachment',
				'trash',
				'auto-draft',
				$like_stem_sub,
				'%[gallery%'
			)
		);
		if ( ! empty( $sub_candidates ) ) {
			$gallery_pattern = '/\[gallery[^\]]*ids=["\'][^"\']*\b' . $att_id . '\b[^"\']*["\']/i';
			foreach ( $sub_candidates as $content_chunk ) {
				foreach ( $known_filenames as $fn ) {
					if ( false !== strpos( (string) $content_chunk, $fn ) ) {
						return true;
					}
				}
				if ( preg_match( $gallery_pattern, (string) $content_chunk ) ) {
					return true;
				}
			}
		}

		// 4. Check `$wpdb->postmeta` on other non-trashed posts (Elementor, ACF, Rank Math, Yoast, Gawao Suite).
		$id_str        = (string) $att_id;
		$like_ser_int  = '%' . $wpdb->esc_like( 'i:' . $att_id . ';' ) . '%';
		$like_ser_str  = '%' . $wpdb->esc_like( '"' . $att_id . '"' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$pm_hit = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT pm.meta_id
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.post_id != %d
				  AND p.post_status NOT IN (%s, %s)
				  AND pm.meta_key NOT IN (%s, %s)
				  AND (
				        pm.meta_value = %s
				     OR pm.meta_value LIKE %s
				     OR pm.meta_value LIKE %s
				     OR pm.meta_value LIKE %s
				     OR pm.meta_value LIKE %s
				     OR pm.meta_value LIKE %s
				  )
				LIMIT 1",
				$att_id,
				'trash',
				'auto-draft',
				'_edit_lock',
				'_edit_last',
				$id_str,
				$like_json_id,
				$like_ser_int,
				$like_ser_str,
				$like_stem_dot,
				$like_basename
			)
		);
		if ( ! empty( $pm_hit ) ) {
			return true;
		}

		// 5. Check `$wpdb->termmeta` (Category/Taxonomy thumbnails, WooCommerce categories, ACF term fields).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$tm_hit = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_id
				FROM {$wpdb->termmeta}
				WHERE meta_value = %s
				   OR meta_value LIKE %s
				   OR meta_value LIKE %s
				   OR meta_value LIKE %s
				LIMIT 1",
				$id_str,
				$like_ser_str,
				$like_stem_dot,
				$like_basename
			)
		);
		if ( ! empty( $tm_hit ) ) {
			return true;
		}

		// 6. Check `$wpdb->usermeta` (Gawao User Avatar, Simple Local Avatars, One User Avatar, author banners).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$um_hit = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT umeta_id
				FROM {$wpdb->usermeta}
				WHERE meta_value = %s
				   OR meta_value LIKE %s
				   OR meta_value LIKE %s
				LIMIT 1",
				$id_str,
				$like_stem_dot,
				$like_basename
			)
		);
		if ( ! empty( $um_hit ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Format an unused attachment row for the admin scanner UI table.
	 *
	 * @param object $att Row from `$wpdb->posts`.
	 * @return array<string,mixed>|null
	 */
	private static function format_unused_item( $att ) {
		$att_id    = (int) $att->ID;
		$main_file = get_attached_file( $att_id );
		if ( ! $main_file || ! file_exists( $main_file ) ) {
			return null;
		}

		$files_info  = self::collect_attachment_disk_files( $att_id );
		$total_bytes = $files_info['total_bytes'];
		$meta        = wp_get_attachment_metadata( $att_id );
		$width       = isset( $meta['width'] ) ? (int) $meta['width'] : 0;
		$height      = isset( $meta['height'] ) ? (int) $meta['height'] : 0;

		$thumb_src = '';
		if ( 0 === strpos( (string) $att->post_mime_type, 'image/' ) ) {
			$img_arr = wp_get_attachment_image_src( $att_id, 'thumbnail' );
			if ( ! empty( $img_arr[0] ) ) {
				$thumb_src = (string) $img_arr[0];
			} else {
				$thumb_src = (string) wp_get_attachment_url( $att_id );
			}
		}

		$parent_id    = absint( $att->post_parent );
		$parent_title = '';
		if ( $parent_id > 0 ) {
			$parent_post = get_post( $parent_id );
			if ( $parent_post && 'trash' !== $parent_post->post_status ) {
				$parent_title = get_the_title( $parent_post );
			}
		}

		return array(
			'id'             => $att_id,
			'title'          => '' !== trim( (string) $att->post_title ) ? (string) $att->post_title : wp_basename( $main_file ),
			'filename'       => wp_basename( $main_file ),
			'mime'           => (string) $att->post_mime_type,
			'thumb_url'      => $thumb_src,
			'full_url'       => (string) wp_get_attachment_url( $att_id ),
			'edit_url'       => (string) get_edit_post_link( $att_id, 'raw' ),
			'width'          => $width,
			'height'         => $height,
			'dimensions'     => ( $width > 0 && $height > 0 ) ? ( $width . ' × ' . $height ) : strtoupper( str_replace( array( 'image/', 'application/' ), '', (string) $att->post_mime_type ) ),
			'bytes'          => $total_bytes,
			'size_formatted' => size_format( $total_bytes, 1 ),
			'file_count'     => count( $files_info['files'] ),
			'date'           => mysql2date( 'Y-m-d', (string) $att->post_date ),
			'parent_id'      => $parent_id,
			'parent_title'   => $parent_title,
		);
	}

	/**
	 * Collect all physical disk files belonging to an attachment (main + sub-sizes + original_image + kept originals).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array{files:array<int,array<string,mixed>>,total_bytes:int}
	 */
	public static function collect_attachment_disk_files( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$uploads       = wp_get_upload_dir();
		$basedir       = wp_normalize_path( trailingslashit( $uploads['basedir'] ) );
		$main_file     = get_attached_file( $attachment_id );

		$seen_paths  = array();
		$files       = array();
		$total_bytes = 0;

		$add_candidate = function ( $abs_path, $role ) use ( &$seen_paths, &$files, &$total_bytes, $basedir ) {
			if ( ! $abs_path || ! file_exists( $abs_path ) || ! is_file( $abs_path ) ) {
				return;
			}
			$norm = wp_normalize_path( $abs_path );
			if ( isset( $seen_paths[ $norm ] ) ) {
				return;
			}
			// Safety boundary: file must reside within `wp-content/uploads/`.
			if ( 0 !== strpos( $norm, $basedir ) ) {
				return;
			}
			$seen_paths[ $norm ] = true;
			clearstatcache( true, $abs_path );
			$bytes        = (int) @filesize( $abs_path );
			$total_bytes += $bytes;
			$files[]      = array(
				'role'     => $role,
				'abs_path' => $abs_path,
				'rel_path' => ltrim( str_replace( $basedir, '', $norm ), '/' ),
				'bytes'    => $bytes,
			);
		};

		if ( $main_file ) {
			$add_candidate( $main_file, 'main' );
			$dir  = dirname( $main_file );
			$meta = wp_get_attachment_metadata( $attachment_id );
			if ( is_array( $meta ) ) {
				if ( ! empty( $meta['original_image'] ) ) {
					$add_candidate( trailingslashit( $dir ) . $meta['original_image'], 'original_image' );
				}
				if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
					foreach ( $meta['sizes'] as $skey => $sdata ) {
						if ( ! empty( $sdata['file'] ) ) {
							$add_candidate( trailingslashit( $dir ) . $sdata['file'], 'size:' . $skey );
						}
					}
				}
			}
		}

		$kept = get_post_meta( $attachment_id, '_gawao_webp_kept_originals', true );
		if ( is_array( $kept ) ) {
			foreach ( $kept as $idx => $rel ) {
				$rel_clean = ltrim( wp_normalize_path( (string) $rel ), '/' );
				if ( '' !== $rel_clean && false === strpos( $rel_clean, '..' ) ) {
					$add_candidate( $basedir . $rel_clean, 'kept:' . $idx );
				}
			}
		}

		return array(
			'files'       => $files,
			'total_bytes' => $total_bytes,
		);
	}

	/**
	 * Build a tiny 56x56 base64 data-URI preview before moving an image into `.htaccess`-locked quarantine.
	 *
	 * @param string $src_path Source image path.
	 * @return string Data URI or empty string.
	 */
	private static function build_mini_preview_data_uri( $src_path ) {
		if ( ! function_exists( 'wp_get_image_editor' ) || ! file_exists( $src_path ) ) {
			return '';
		}
		$info = @getimagesize( $src_path );
		if ( empty( $info['mime'] ) || 0 !== strpos( (string) $info['mime'], 'image/' ) ) {
			return '';
		}

		$editor = wp_get_image_editor( $src_path );
		if ( is_wp_error( $editor ) ) {
			return '';
		}

		$editor->resize( 64, 64, true );
		$tmp_base = wp_tempnam( 'gawao-qprev' );
		if ( ! $tmp_base ) {
			return '';
		}
		wp_delete_file( $tmp_base );
		$tmp_webp = $tmp_base . '.webp';
		$saved    = $editor->save( $tmp_webp, 'image/webp' );
		if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! file_exists( $saved['path'] ) ) {
			$tmp_jpg = $tmp_base . '.jpg';
			$saved   = $editor->save( $tmp_jpg, 'image/jpeg' );
		}

		$uri = '';
		if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && file_exists( $saved['path'] ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw = @file_get_contents( $saved['path'] );
			if ( false !== $raw && strlen( $raw ) < 16384 ) {
				$mime = ! empty( $saved['mime-type'] ) ? $saved['mime-type'] : 'image/jpeg';
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				$uri = 'data:' . $mime . ';base64,' . base64_encode( $raw );
			}
			wp_delete_file( $saved['path'] );
		}

		return $uri;
	}

	/**
	 * Safely move a file on disk (uses `rename()` with `copy()` + `wp_delete_file()` cross-volume fallback).
	 *
	 * @param string $from Source path.
	 * @param string $to   Destination path.
	 * @return bool
	 */
	private static function move_file_safe( $from, $to ) {
		if ( ! file_exists( $from ) ) {
			return false;
		}
		wp_mkdir_p( dirname( $to ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		if ( @rename( $from, $to ) ) {
			return true;
		}
		if ( @copy( $from, $to ) && file_exists( $to ) ) {
			wp_delete_file( $from );
			return true;
		}
		return false;
	}

	/**
	 * Move an attachment and all its sub-sizes into `/uploads/gawao-media-quarantine/<id>/`.
	 *
	 * Preserves DB attachment row + exact file path manifest so 1-Click Restore is 100% lossless.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function quarantine_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$post          = get_post( $attachment_id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new WP_Error( 'not_found', 'Attachment does not exist.' );
		}

		if ( '1' === (string) get_post_meta( $attachment_id, '_gawao_quarantined', true ) ) {
			return new WP_Error( 'already_quarantined', 'Attachment is already in Quarantine.' );
		}

		self::ensure_quarantine_dir();
		$item_vault_dir = trailingslashit( self::get_quarantine_base_dir() ) . $attachment_id;
		if ( ! wp_mkdir_p( $item_vault_dir ) ) {
			return new WP_Error( 'vault_mkdir_failed', 'Could not create quarantine subdirectory.' );
		}

		$collected = self::collect_attachment_disk_files( $attachment_id );
		if ( empty( $collected['files'] ) ) {
			return new WP_Error( 'no_disk_files', 'No physical files found on disk for this attachment.' );
		}

		$main_path        = $collected['files'][0]['abs_path'];
		$preview_data_uri = self::build_mini_preview_data_uri( $main_path );

		$moved_entries = array();
		$moved_pairs   = array();

		foreach ( $collected['files'] as $idx => $entry ) {
			$vault_filename = $idx . '_' . wp_basename( $entry['abs_path'] );
			$vault_abs      = trailingslashit( $item_vault_dir ) . $vault_filename;

			if ( ! self::move_file_safe( $entry['abs_path'], $vault_abs ) ) {
				// Rollback any already-moved files on partial failure.
				foreach ( $moved_pairs as $pair ) {
					self::move_file_safe( $pair['vault'], $pair['orig'] );
				}
				return new WP_Error( 'move_failed', 'Failed moving attachment files into Quarantine.' );
			}

			$moved_pairs[]   = array(
				'orig'  => $entry['abs_path'],
				'vault' => $vault_abs,
			);
			$moved_entries[] = array(
				'role'       => $entry['role'],
				'orig_rel'   => $entry['rel_path'],
				'vault_file' => $vault_filename,
				'bytes'      => (int) $entry['bytes'],
			);
		}

		$quarantined_at = current_time( 'mysql' );
		$manifest       = array(
			'attachment_id'    => $attachment_id,
			'title'            => '' !== trim( (string) $post->post_title ) ? (string) $post->post_title : wp_basename( $main_path ),
			'filename'         => wp_basename( $main_path ),
			'mime_type'        => (string) $post->post_mime_type,
			'quarantined_at'   => $quarantined_at,
			'total_bytes'      => (int) $collected['total_bytes'],
			'preview_data_uri' => $preview_data_uri,
			'files'            => $moved_entries,
		);

		$manifest_file = trailingslashit( $item_vault_dir ) . 'manifest.json';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $manifest_file, wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );

		update_post_meta( $attachment_id, '_gawao_quarantined', '1' );
		update_post_meta( $attachment_id, '_gawao_quarantined_at', $quarantined_at );
		update_post_meta( $attachment_id, '_gawao_quarantined_bytes', (int) $collected['total_bytes'] );
		update_post_meta( $attachment_id, '_gawao_quarantine_manifest', $manifest );

		// Remove from saved unused scan cache immediately.
		$saved_scan = get_option( self::SCAN_RESULTS_OPTION, array() );
		if ( is_array( $saved_scan ) && isset( $saved_scan['items'][ $attachment_id ] ) ) {
			unset( $saved_scan['items'][ $attachment_id ] );
			update_option( self::SCAN_RESULTS_OPTION, $saved_scan, false );
		}

		return array(
			'id'             => $attachment_id,
			'filename'       => $manifest['filename'],
			'bytes'          => $manifest['total_bytes'],
			'size_formatted' => size_format( $manifest['total_bytes'], 1 ),
		);
	}

	/**
	 * 1-Click Restore: move all quarantined files back to their exact original `/uploads/...` paths.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function restore_attachment( $attachment_id ) {
		$attachment_id  = absint( $attachment_id );
		$item_vault_dir = trailingslashit( self::get_quarantine_base_dir() ) . $attachment_id;
		$manifest       = get_post_meta( $attachment_id, '_gawao_quarantine_manifest', true );

		if ( ! is_array( $manifest ) || empty( $manifest['files'] ) ) {
			$manifest_path = trailingslashit( $item_vault_dir ) . 'manifest.json';
			if ( file_exists( $manifest_path ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$decoded = json_decode( (string) @file_get_contents( $manifest_path ), true );
				if ( is_array( $decoded ) ) {
					$manifest = $decoded;
				}
			}
		}

		if ( ! is_array( $manifest ) || empty( $manifest['files'] ) ) {
			return new WP_Error( 'missing_manifest', 'Quarantine manifest not found for this attachment.' );
		}

		$uploads = wp_get_upload_dir();
		$basedir = wp_normalize_path( trailingslashit( $uploads['basedir'] ) );

		foreach ( $manifest['files'] as $entry ) {
			if ( empty( $entry['orig_rel'] ) || empty( $entry['vault_file'] ) ) {
				continue;
			}
			$rel_clean = ltrim( wp_normalize_path( (string) $entry['orig_rel'] ), '/' );
			if ( '' === $rel_clean || false !== strpos( $rel_clean, '..' ) ) {
				continue;
			}
			$vault_abs = trailingslashit( $item_vault_dir ) . wp_basename( (string) $entry['vault_file'] );
			$orig_abs  = $basedir . $rel_clean;

			if ( file_exists( $vault_abs ) ) {
				self::move_file_safe( $vault_abs, $orig_abs );
			}
		}

		self::purge_item_vault_dir( $item_vault_dir );

		delete_post_meta( $attachment_id, '_gawao_quarantined' );
		delete_post_meta( $attachment_id, '_gawao_quarantined_at' );
		delete_post_meta( $attachment_id, '_gawao_quarantined_bytes' );
		delete_post_meta( $attachment_id, '_gawao_quarantine_manifest' );

		return array(
			'id'       => $attachment_id,
			'filename' => isset( $manifest['filename'] ) ? (string) $manifest['filename'] : '',
		);
	}

	/**
	 * Permanently delete a quarantined attachment from disk (`wp_delete_file`) and DB (`wp_delete_attachment`).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function delete_quarantined_permanently( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return new WP_Error( 'invalid_id', 'Invalid attachment ID.' );
		}

		$freed_bytes    = (int) get_post_meta( $attachment_id, '_gawao_quarantined_bytes', true );
		$item_vault_dir = trailingslashit( self::get_quarantine_base_dir() ) . $attachment_id;

		self::purge_item_vault_dir( $item_vault_dir );

		// Delete WordPress attachment row & postmeta permanently.
		wp_delete_attachment( $attachment_id, true );

		return array(
			'id'          => $attachment_id,
			'freed_bytes' => $freed_bytes,
		);
	}

	/**
	 * Empty all items currently in Quarantine permanently.
	 *
	 * @return array{deleted_count:int,freed_bytes:int,freed_formatted:string}
	 */
	public static function empty_quarantine() {
		$items         = self::get_quarantined_items();
		$deleted_count = 0;
		$freed_bytes   = 0;

		foreach ( $items as $item ) {
			$res = self::delete_quarantined_permanently( (int) $item['id'] );
			if ( ! is_wp_error( $res ) ) {
				++$deleted_count;
				$freed_bytes += (int) $res['freed_bytes'];
			}
		}

		return array(
			'deleted_count'   => $deleted_count,
			'freed_bytes'     => $freed_bytes,
			'freed_formatted' => size_format( $freed_bytes, 2 ),
		);
	}

	/**
	 * Hook callback: clean up vault folder if a quarantined attachment is deleted directly via WP core.
	 *
	 * @param int $attachment_id Attachment ID being deleted.
	 */
	public static function cleanup_vault_on_core_delete( $attachment_id ) {
		$attachment_id  = absint( $attachment_id );
		$item_vault_dir = trailingslashit( self::get_quarantine_base_dir() ) . $attachment_id;
		if ( is_dir( $item_vault_dir ) ) {
			self::purge_item_vault_dir( $item_vault_dir );
		}
	}

	/**
	 * Delete all files inside a specific `/gawao-media-quarantine/<id>/` folder using `wp_delete_file()`.
	 *
	 * @param string $item_vault_dir Absolute path to `<id>` vault folder.
	 */
	private static function purge_item_vault_dir( $item_vault_dir ) {
		if ( ! is_dir( $item_vault_dir ) ) {
			return;
		}
		$entries = @scandir( $item_vault_dir );
		if ( is_array( $entries ) ) {
			foreach ( $entries as $entry ) {
				if ( '.' === $entry || '..' === $entry ) {
					continue;
				}
				$fp = trailingslashit( $item_vault_dir ) . $entry;
				if ( is_file( $fp ) ) {
					wp_delete_file( $fp );
				}
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		@rmdir( $item_vault_dir );
	}

	/**
	 * List all attachments currently in Quarantine + aggregate byte summary.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_quarantined_items() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} q
				  ON (q.post_id = p.ID AND q.meta_key = %s AND q.meta_value = %s)
				WHERE p.post_type = %s
				ORDER BY p.ID DESC",
				'_gawao_quarantined',
				'1',
				'attachment'
			)
		);

		if ( empty( $ids ) ) {
			return array();
		}

		$list = array();
		foreach ( $ids as $raw_id ) {
			$id       = absint( $raw_id );
			$manifest = get_post_meta( $id, '_gawao_quarantine_manifest', true );
			$bytes    = (int) get_post_meta( $id, '_gawao_quarantined_bytes', true );
			$q_at     = (string) get_post_meta( $id, '_gawao_quarantined_at', true );

			if ( is_array( $manifest ) ) {
				$bytes = isset( $manifest['total_bytes'] ) ? (int) $manifest['total_bytes'] : $bytes;
				$q_at  = ! empty( $manifest['quarantined_at'] ) ? (string) $manifest['quarantined_at'] : $q_at;
			}

			$list[] = array(
				'id'               => $id,
				'title'            => is_array( $manifest ) && ! empty( $manifest['title'] ) ? (string) $manifest['title'] : get_the_title( $id ),
				'filename'         => is_array( $manifest ) && ! empty( $manifest['filename'] ) ? (string) $manifest['filename'] : '#' . $id,
				'mime'             => is_array( $manifest ) && ! empty( $manifest['mime_type'] ) ? (string) $manifest['mime_type'] : (string) get_post_mime_type( $id ),
				'preview_data_uri' => is_array( $manifest ) && ! empty( $manifest['preview_data_uri'] ) ? (string) $manifest['preview_data_uri'] : '',
				'file_count'       => is_array( $manifest ) && ! empty( $manifest['files'] ) ? count( $manifest['files'] ) : 1,
				'bytes'            => $bytes,
				'size_formatted'   => size_format( $bytes, 1 ),
				'quarantined_at'   => '' !== $q_at ? mysql2date( 'Y-m-d H:i', $q_at ) : '',
			);
		}

		return $list;
	}

	/**
	 * Get Quarantine KPI summary (`count`, `total_bytes`, `size_formatted`).
	 *
	 * @return array{count:int,total_bytes:int,size_formatted:string}
	 */
	public static function get_quarantine_summary() {
		$items = self::get_quarantined_items();
		$bytes = 0;
		foreach ( $items as $it ) {
			$bytes += (int) $it['bytes'];
		}
		return array(
			'count'          => count( $items ),
			'total_bytes'    => $bytes,
			'size_formatted' => size_format( $bytes, 2 ),
		);
	}
}
