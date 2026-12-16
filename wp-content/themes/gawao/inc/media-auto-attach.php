<?php
/**
 * Automatic Media Attachment & Safe Unused Media Deep Auditor
 *
 * 1. Automatically attaches unattached (post_parent = 0) featured images, inline images,
 *    Gutenberg media blocks, and uploaded document links (.docx, .pdf, .zip) on every
 *    REST API insert/update and manual editor save.
 * 2. Provides a 1-click Batch Backfill tool AND a Zero-False-Positive Deep Unused Media
 *    Auditor right inside Media Library (upload.php) that scans posts, pages, CPTs,
 *    postmeta, options (logos/site_icon/widgets), usermeta (avatars), and termmeta
 *    before letting admins safely delete truly unused files.
 *
 * @package Gawao
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bilingual admin UI helper (English default, Thai when admin locale is Thai).
 *
 * @param string $en English string.
 * @param string $th Thai string.
 * @return string
 */
function gawao_media_t( $en, $th ) {
	static $is_th = null;
	if ( null === $is_th ) {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_user_locale();
		$is_th  = ( strpos( (string) $locale, 'th' ) === 0 );
	}
	return $is_th ? $th : $en;
}

/**
 * Get public/content post types to scan for media usage (excludes revisions, attachments, nav items).
 *
 * @return string[]
 */
function gawao_media_scannable_post_types() {
	$types = get_post_types( array(), 'names' );
	$skip  = array( 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face' );
	$out   = array();
	foreach ( $types as $pt ) {
		if ( ! in_array( $pt, $skip, true ) ) {
			$out[] = $pt;
		}
	}
	return ! empty( $out ) ? $out : array( 'post', 'page' );
}

/**
 * Extract all attachment IDs referenced by a post (featured image + post_content images,
 * Gutenberg media blocks, upload links, and URL/WebP variants) and attach any currently
 * unattached (post_parent = 0) items to that post.
 *
 * @param int $post_id Post ID.
 * @return int Number of newly attached media items.
 */
function gawao_auto_attach_post_media( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return 0;
	}

	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, gawao_media_scannable_post_types(), true ) ) {
		return 0;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
		return 0;
	}

	global $wpdb;

	$found_ids      = array();
	$rel_candidates = array();

	// 1. Featured image (_thumbnail_id)
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb_id > 0 ) {
		$found_ids[ $thumb_id ] = true;
	}

	$content = (string) $post->post_content;
	if ( '' !== $content ) {
		// 2a. Explicit wp-image-{ID} classes
		if ( preg_match_all( '/\bwp-image-(\d+)\b/i', $content, $m_cls ) ) {
			foreach ( $m_cls[1] as $id_str ) {
				$id = (int) $id_str;
				if ( $id > 0 ) {
					$found_ids[ $id ] = true;
				}
			}
		}

		// 2b. Gutenberg media block JSON IDs: <!-- wp:image {"id":123} -->, wp:file, wp:cover, wp:media-text
		if ( preg_match_all( '/<!--\s*wp:(?:image|file|cover|media-text|audio|video)\s+\{[^}]*"id"\s*:\s*(\d+)/i', $content, $m_blk ) ) {
			foreach ( $m_blk[1] as $id_str ) {
				$id = (int) $id_str;
				if ( $id > 0 ) {
					$found_ids[ $id ] = true;
				}
			}
		}

		// 3. Any /wp-content/uploads/... path inside src, href, srcset, data-src, data-full-url
		if ( preg_match_all( '#/wp-content/uploads/([^\s"\'<>),?\#]+)#i', $content, $m_urls ) ) {
			foreach ( $m_urls[1] as $raw_rel ) {
				$rel = ltrim( rawurldecode( trim( $raw_rel ) ), '/' );
				if ( '' === $rel ) {
					continue;
				}
				$rel_candidates[ $rel ] = true;

				// Strip -WxH thumbnail suffix so resized variants resolve to parent attachment
				$stripped = preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', $rel );
				$base_rel = ( $stripped && $stripped !== $rel ) ? $stripped : $rel;
				$rel_candidates[ $base_rel ] = true;

				// WordPress big-image scaled variant (e.g. photo-scaled.webp)
				$scaled = preg_replace( '/(\.[a-z0-9]+)$/i', '-scaled$1', $base_rel );
				if ( $scaled ) {
					$rel_candidates[ $scaled ] = true;
				}

				// Cross-extension WebP <-> JPG/PNG matching (in case optimizer converted image)
				if ( preg_match( '/\.webp$/i', $base_rel ) ) {
					$rel_candidates[ preg_replace( '/\.webp$/i', '.jpg', $base_rel ) ]  = true;
					$rel_candidates[ preg_replace( '/\.webp$/i', '.jpeg', $base_rel ) ] = true;
					$rel_candidates[ preg_replace( '/\.webp$/i', '.png', $base_rel ) ]  = true;
				} elseif ( preg_match( '/\.(jpe?g|png)$/i', $base_rel ) ) {
					$rel_candidates[ preg_replace( '/\.(jpe?g|png)$/i', '.webp', $base_rel ) ] = true;
				}
			}
		}
	}

	// 4. Also check postmeta values containing /wp-content/uploads/ (Rank Math OG images, Carbon Fields, etc.)
	$meta_uploads = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_value LIKE %s",
			$post_id,
			'%/wp-content/uploads/%'
		)
	);
	foreach ( (array) $meta_uploads as $mv ) {
		if ( preg_match_all( '#/wp-content/uploads/([^\s"\'<>),?\#]+)#i', (string) $mv, $mm ) ) {
			foreach ( $mm[1] as $raw_rel ) {
				$rel = ltrim( rawurldecode( trim( $raw_rel ) ), '/' );
				if ( '' !== $rel ) {
					$rel_candidates[ $rel ] = true;
				}
			}
		}
	}

	// Resolve all candidate relative upload paths in 1 batched SQL query
	if ( ! empty( $rel_candidates ) ) {
		$paths        = array_keys( $rel_candidates );
		$placeholders = implode( ',', array_fill( 0, count( $paths ), '%s' ) );
		$sql          = $wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value IN ({$placeholders})",
			$paths
		);
		$resolved = $wpdb->get_col( $sql );
		foreach ( (array) $resolved as $rid ) {
			$rid = (int) $rid;
			if ( $rid > 0 ) {
				$found_ids[ $rid ] = true;
			}
		}
	}

	if ( empty( $found_ids ) ) {
		return 0;
	}

	$att_ids = array_keys( $found_ids );
	$in_list = implode( ',', array_map( 'intval', $att_ids ) );

	// Only attach items that are currently unattached (post_parent = 0) so shared media isn't stolen
	$updated = $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->posts}
			 SET post_parent = %d
			 WHERE ID IN ({$in_list})
			   AND post_type = 'attachment'
			   AND post_parent = 0",
			$post_id
		)
	);

	if ( $updated > 0 ) {
		foreach ( $att_ids as $aid ) {
			clean_post_cache( $aid );
		}
	}

	return max( 0, (int) $updated );
}

/**
 * Attach a single featured image immediately whenever _thumbnail_id meta is added or updated.
 */
function gawao_auto_attach_on_thumbnail_meta( $meta_id, $post_id, $meta_key, $meta_value ) {
	if ( '_thumbnail_id' !== $meta_key ) {
		return;
	}
	$att_id  = absint( $meta_value );
	$post_id = absint( $post_id );
	if ( ! $att_id || ! $post_id ) {
		return;
	}
	$pt = get_post_type( $post_id );
	if ( ! in_array( $pt, gawao_media_scannable_post_types(), true ) ) {
		return;
	}

	global $wpdb;
	$updated = $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->posts}
			 SET post_parent = %d
			 WHERE ID = %d
			   AND post_type = 'attachment'
			   AND post_parent = 0",
			$post_id,
			$att_id
		)
	);
	if ( $updated > 0 ) {
		clean_post_cache( $att_id );
	}
}
add_action( 'added_post_meta', 'gawao_auto_attach_on_thumbnail_meta', 20, 4 );
add_action( 'updated_post_meta', 'gawao_auto_attach_on_thumbnail_meta', 20, 4 );

/**
 * Run auto-attach on normal WordPress saves (Publish, Schedule, Draft, Update).
 */
function gawao_auto_attach_on_save_post( $post_id, $post, $update ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	gawao_auto_attach_post_media( $post_id );
}
add_action( 'save_post_post', 'gawao_auto_attach_on_save_post', 20, 3 );
add_action( 'save_post_page', 'gawao_auto_attach_on_save_post', 20, 3 );

/**
 * Run auto-attach AFTER WordPress REST API finishes inserting/updating post + featured_media + meta.
 */
function gawao_auto_attach_on_rest_insert( $post, $request, $creating ) {
	if ( $post instanceof WP_Post ) {
		gawao_auto_attach_post_media( $post->ID );
	}
}
add_action( 'rest_after_insert_post', 'gawao_auto_attach_on_rest_insert', 20, 3 );
add_action( 'rest_after_insert_page', 'gawao_auto_attach_on_rest_insert', 20, 3 );

/**
 * ============================================================================
 * Zero-False-Positive Deep Audit Engine (verifies whether an Unattached file
 * is truly unused across the ENTIRE WordPress database).
 * ============================================================================
 */

/**
 * Build a fast in-memory lookup index of all media IDs & filename stems used in:
 * - wp_options (logos, site_icon, widgets, theme_mods, Carbon Fields, Rank Math)
 * - wp_usermeta (avatars)
 * - wp_termmeta (category images, term OG images)
 * - wp_postmeta (_thumbnail_id & upload URLs)
 *
 * @return array{ids: array<int, string>, blob: string}
 */
function gawao_build_global_media_protection_index() {
	global $wpdb;

	$protected_ids = array();
	$blobs         = array();

	// 1. Core & theme option attachment IDs
	$site_icon = absint( get_option( 'site_icon', 0 ) );
	if ( $site_icon > 0 ) {
		$protected_ids[ $site_icon ] = gawao_media_t( 'Site Icon (Favicon)', 'Site Icon (Favicon)' );
	}
	$custom_logo = absint( get_theme_mod( 'custom_logo', 0 ) );
	if ( $custom_logo > 0 ) {
		$protected_ids[ $custom_logo ] = gawao_media_t( 'Site Logo (Customizer)', 'โลโก้เว็บ (Customizer)' );
	}

	// Gawao theme logos (single + multilingual chrysoberyl_logo_*)
	$logo_opts = $wpdb->get_results(
		"SELECT option_name, option_value FROM {$wpdb->options}
		 WHERE option_name LIKE 'chrysoberyl_logo%'
		    OR option_name IN ('main_logo', '_main_logo', 'footer_logo', '_footer_logo', 'ad_sidebar_image', '_ad_sidebar_image', 'chrysoberyl_login_bg_image')"
	);
	foreach ( (array) $logo_opts as $opt ) {
		if ( is_numeric( $opt->option_value ) && (int) $opt->option_value > 0 ) {
			$protected_ids[ (int) $opt->option_value ] = gawao_media_t( 'Theme Setting:', 'ตั้งค่าธีม:' ) . ' ' . $opt->option_name;
		} elseif ( is_string( $opt->option_value ) && '' !== $opt->option_value ) {
			$blobs[] = $opt->option_value;
		}
	}

	// 2. Options containing upload URLs (widgets, Rank Math default OG, theme_mods, etc.)
	$url_opts = $wpdb->get_col(
		"SELECT option_value FROM {$wpdb->options}
		 WHERE option_value LIKE '%/wp-content/uploads/%'
		   AND option_name NOT LIKE '_transient_%'
		   AND option_name NOT LIKE '_site_transient_%'"
	);
	foreach ( (array) $url_opts as $val ) {
		$blobs[] = (string) $val;
	}

	// 3. User avatars (One User Avatar / WP User Avatar / custom avatar meta)
	$avatar_rows = $wpdb->get_results(
		"SELECT meta_key, meta_value FROM {$wpdb->usermeta}
		 WHERE meta_key LIKE '%avatar%' OR meta_value LIKE '%/wp-content/uploads/%'"
	);
	foreach ( (array) $avatar_rows as $ar ) {
		if ( is_numeric( $ar->meta_value ) && (int) $ar->meta_value > 0 ) {
			$protected_ids[ (int) $ar->meta_value ] = gawao_media_t( 'User Avatar', 'รูปโปรไฟล์ผู้ใช้ (Avatar)' );
		} elseif ( is_string( $ar->meta_value ) && '' !== $ar->meta_value ) {
			$blobs[] = $ar->meta_value;
		}
	}

	// 4. Term meta (Category images, Rank Math term OG)
	$term_rows = $wpdb->get_results(
		"SELECT meta_key, meta_value FROM {$wpdb->termmeta}
		 WHERE meta_key LIKE '%image%' OR meta_key LIKE '%thumb%' OR meta_value LIKE '%/wp-content/uploads/%'"
	);
	foreach ( (array) $term_rows as $tr ) {
		if ( is_numeric( $tr->meta_value ) && (int) $tr->meta_value > 0 ) {
			$protected_ids[ (int) $tr->meta_value ] = gawao_media_t( 'Category / Term Meta', 'รูปหมวดหมู่ / Term Meta' );
		} elseif ( is_string( $tr->meta_value ) && '' !== $tr->meta_value ) {
			$blobs[] = $tr->meta_value;
		}
	}

	return array(
		'ids'  => $protected_ids,
		'blob' => strtolower( implode( "\n", $blobs ) ),
	);
}

/**
 * Compute total disk size (bytes) of an attachment including all registered thumbnail sizes & WebP siblings.
 *
 * @param int $att_id Attachment ID.
 * @return int Bytes.
 */
function gawao_get_attachment_disk_bytes( $att_id ) {
	$bytes = 0;
	$file  = get_attached_file( $att_id );
	if ( $file && file_exists( $file ) ) {
		$bytes += (int) filesize( $file );
		$webp   = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $file );
		if ( $webp && $webp !== $file && file_exists( $webp ) ) {
			$bytes += (int) filesize( $webp );
		}
	}
	$meta = wp_get_attachment_metadata( $att_id );
	if ( $file && is_array( $meta ) && ! empty( $meta['sizes'] ) ) {
		$dir = dirname( $file );
		foreach ( $meta['sizes'] as $sz ) {
			if ( empty( $sz['file'] ) ) {
				continue;
			}
			$sp = $dir . '/' . $sz['file'];
			if ( file_exists( $sp ) ) {
				$bytes += (int) filesize( $sp );
			}
		}
	}
	return $bytes;
}

/**
 * Deep-verify a single unattached attachment ID across the entire WordPress database.
 *
 * @param int   $att_id       Attachment ID.
 * @param array $global_index Output of gawao_build_global_media_protection_index().
 * @return array{status: string, reason: string, post_id: int, bytes: int, filename: string, title: string, date: string, thumb: string, edit_url: string}
 */
function gawao_deep_check_attachment_usage( $att_id, array $global_index ) {
	global $wpdb;

	$att_id   = (int) $att_id;
	$post_obj = get_post( $att_id );
	$rel_file = (string) get_post_meta( $att_id, '_wp_attached_file', true );
	$basename = '' !== $rel_file ? basename( $rel_file ) : '';
	$stem     = '' !== $basename ? preg_replace( '/(-scaled)?\.[a-z0-9]+$/i', '', $basename ) : '';
	$thumb    = wp_get_attachment_image_url( $att_id, 'thumbnail' ) ?: wp_get_attachment_url( $att_id );
	$bytes    = gawao_get_attachment_disk_bytes( $att_id );

	$result = array(
		'id'       => $att_id,
		'status'   => 'unused', // unused | used_site | used_post | used_trash
		'reason'   => gawao_media_t( 'Unused (0 refs)', 'ไม่ได้ใช้ (0 จุด)' ),
		'post_id'  => 0,
		'bytes'    => $bytes,
		'filename' => $basename ?: ( '#' . $att_id ),
		'title'    => $post_obj ? html_entity_decode( (string) $post_obj->post_title, ENT_QUOTES, 'UTF-8' ) : '',
		'date'     => $post_obj ? mysql2date( 'Y-m-d', $post_obj->post_date ) : '',
		'thumb'    => (string) $thumb,
		'is_image' => wp_attachment_is_image( $att_id ),
		'edit_url' => (string) get_edit_post_link( $att_id, 'raw' ),
	);

	// 1. Check protected branding filenames (logo / favicon / site-icon)
	$lower_base = strtolower( $basename );
	if ( '' !== $lower_base && ( preg_match( '/(^|[-_])logo([-_\.]|$)/', $lower_base ) || preg_match( '/^(favicon|site[-_]?icon)/', $lower_base ) ) ) {
		$result['status'] = 'used_site';
		$result['reason'] = gawao_media_t( 'Protected branding filename (Logo/Favicon)', 'ไฟล์โลโก้/Favicon ของเว็บ (ป้องกันไว้)' );
		return $result;
	}

	// 2. Check global options / avatars / termmeta ID map
	if ( isset( $global_index['ids'][ $att_id ] ) ) {
		$result['status'] = 'used_site';
		$result['reason'] = $global_index['ids'][ $att_id ];
		return $result;
	}

	// 3. Check global options / widgets / avatars / termmeta text blob for basename or stem
	if ( '' !== $lower_base && false !== strpos( $global_index['blob'], $lower_base ) ) {
		$result['status'] = 'used_site';
		$result['reason'] = gawao_media_t( 'Referenced in Theme / Widget / User / Term settings', 'ถูกใช้งานในตั้งค่าธีม / Widget / Avatar / หมวดหมู่' );
		return $result;
	}

	// 4. Check _thumbnail_id across ALL posts (live vs trash)
	$thumb_post = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT p.ID, p.post_title, p.post_status
			 FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = '_thumbnail_id' AND pm.meta_value = %s
			   AND p.post_type NOT IN ('revision', 'attachment')
			 ORDER BY (p.post_status = 'trash') ASC
			 LIMIT 1",
			(string) $att_id
		)
	);
	if ( $thumb_post ) {
		$result['post_id'] = (int) $thumb_post->ID;
		if ( 'trash' === $thumb_post->post_status ) {
			$result['status'] = 'used_trash';
			$result['reason'] = sprintf( gawao_media_t( 'Featured image of trashed post #%d', 'ภาพปกของบทความในถังขยะ #%d' ), (int) $thumb_post->ID );
		} else {
			$result['status'] = 'used_post';
			$result['reason'] = sprintf( gawao_media_t( 'Featured image of #%1$d (%2$s)', 'ภาพปกของบทความ #%1$d (%2$s)' ), (int) $thumb_post->ID, $thumb_post->post_status );
			// Auto-attach right away!
			$wpdb->update( $wpdb->posts, array( 'post_parent' => (int) $thumb_post->ID ), array( 'ID' => $att_id, 'post_parent' => 0 ), array( '%d' ), array( '%d', '%d' ) );
			clean_post_cache( $att_id );
		}
		return $result;
	}

	// 5. Search wp_posts.post_content / post_excerpt by filename stem (catches .webp, .jpg, -WxH, Gutenberg, links) OR wp-image-{ID}
	$like_clauses = array();
	$like_params  = array();
	$like_clauses[] = 'post_content LIKE %s';
	$like_params[]  = '%' . $wpdb->esc_like( 'wp-image-' . $att_id ) . '%';

	if ( '' !== $stem && strlen( $stem ) >= 4 ) {
		$like_clauses[] = 'post_content LIKE %s';
		$like_params[]  = '%' . $wpdb->esc_like( $stem ) . '%';
		$like_clauses[] = 'post_excerpt LIKE %s';
		$like_params[]  = '%' . $wpdb->esc_like( $stem ) . '%';
	} elseif ( '' !== $basename ) {
		$like_clauses[] = 'post_content LIKE %s';
		$like_params[]  = '%' . $wpdb->esc_like( $basename ) . '%';
	}

	$where_like = implode( ' OR ', $like_clauses );
	$content_post = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT ID, post_title, post_status, post_type
			 FROM {$wpdb->posts}
			 WHERE post_type NOT IN ('revision', 'attachment', 'nav_menu_item')
			   AND post_status != 'auto-draft'
			   AND ({$where_like})
			 ORDER BY (post_status = 'trash') ASC, ID DESC
			 LIMIT 1",
			$like_params
		)
	);
	if ( $content_post ) {
		$result['post_id'] = (int) $content_post->ID;
		if ( 'trash' === $content_post->post_status ) {
			$result['status'] = 'used_trash';
			$result['reason'] = sprintf( gawao_media_t( 'Used only in trashed %1$s #%2$d', 'ใช้อยู่เฉพาะในบทความถังขยะ #%2$d (%1$s)' ), $content_post->post_type, (int) $content_post->ID );
		} else {
			$result['status'] = 'used_post';
			$result['reason'] = sprintf( gawao_media_t( 'Found in %1$s #%2$d (%3$s)', 'พบในเนื้อหา %1$s #%2$d (%3$s)' ), $content_post->post_type, (int) $content_post->ID, $content_post->post_status );
			$wpdb->update( $wpdb->posts, array( 'post_parent' => (int) $content_post->ID ), array( 'ID' => $att_id, 'post_parent' => 0 ), array( '%d' ), array( '%d', '%d' ) );
			clean_post_cache( $att_id );
		}
		return $result;
	}

	// 6. Search any other postmeta (Rank Math OG, Carbon Fields, custom fields) by filename stem
	if ( '' !== $stem && strlen( $stem ) >= 5 ) {
		$meta_post = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT p.ID, p.post_status, pm.meta_key
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.post_id != %d
				   AND pm.meta_key NOT IN ('_wp_attached_file', '_wp_attachment_metadata')
				   AND pm.meta_value LIKE %s
				   AND p.post_type NOT IN ('revision', 'attachment')
				 ORDER BY (p.post_status = 'trash') ASC
				 LIMIT 1",
				$att_id,
				'%' . $wpdb->esc_like( $stem ) . '%'
			)
		);
		if ( $meta_post ) {
			$result['post_id'] = (int) $meta_post->ID;
			if ( 'trash' === $meta_post->post_status ) {
				$result['status'] = 'used_trash';
				$result['reason'] = sprintf( gawao_media_t( 'Meta of trashed post #%d', 'อยู่ใน Meta ของบทความถังขยะ #%d' ), (int) $meta_post->ID );
			} else {
				$result['status'] = 'used_post';
				$result['reason'] = sprintf( gawao_media_t( 'Referenced in post #%1$d meta (%2$s)', 'พบใน Meta บทความ #%1$d (%2$s)' ), (int) $meta_post->ID, $meta_post->meta_key );
				$wpdb->update( $wpdb->posts, array( 'post_parent' => (int) $meta_post->ID ), array( 'ID' => $att_id, 'post_parent' => 0 ), array( '%d' ), array( '%d', '%d' ) );
				clean_post_cache( $att_id );
			}
			return $result;
		}
	}

	// 7. Extra safety: check if another Polylang/duplicate attachment shares the exact same _wp_attached_file AND is attached
	if ( '' !== $rel_file ) {
		$shared_attached = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.post_parent
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_wp_attached_file'
				   AND pm.meta_value = %s
				   AND p.ID != %d
				   AND p.post_type = 'attachment'
				   AND p.post_parent > 0
				 LIMIT 1",
				$rel_file,
				$att_id
			)
		);
		if ( $shared_attached > 0 ) {
			$result['status']  = 'used_site';
			$result['post_id'] = $shared_attached;
			$result['reason']  = sprintf( gawao_media_t( 'Shared file with attached media (Post #%d) — do not delete', 'ไฟล์เดียวกับรูปที่ผูกกับบทความ #%d (ห้ามลบ)' ), $shared_attached );
			return $result;
		}
	}

	return $result;
}

/**
 * ============================================================================
 * Admin UI on Media Library (upload.php): Auto-Attach Bar + Deep Unused Cleaner Modal
 * ============================================================================
 */
function gawao_render_media_attach_bar() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'upload' !== $screen->id ) {
		return;
	}

	global $wpdb;
	$unattached_count = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_parent = 0 AND post_status = 'inherit'"
	);
	$total_posts = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type IN ('post', 'page') AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')"
	);
	$nonce = wp_create_nonce( 'gawao_attach_media_nonce' );
	?>
	<style>
		.gawao-media-attach-bar {
			clear: both;
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 12px 18px;
			margin: 12px 20px 10px 0;
			padding: 13px 18px;
			background: #ffffff;
			border: 1px solid #dbeafe;
			border-left: 4px solid #1a73e8;
			border-radius: 10px;
			box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
			font-family: "Google Sans", "Noto Sans Thai", -apple-system, BlinkMacSystemFont, sans-serif;
		}
		.gawao-media-attach-info {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px 14px;
			font-size: 13px;
			color: #1e293b;
		}
		.gawao-media-pill {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			padding: 3px 10px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
		}
		.gawao-media-pill.is-green { background: #dcfce7; color: #166534; }
		.gawao-media-pill.is-amber { background: #fef3c7; color: #92400e; }
		.gawao-media-pill.is-red   { background: #fee2e2; color: #991b1b; }
		.gawao-media-pill.is-blue  { background: #dbeafe; color: #1e40af; }
		.gawao-media-attach-actions {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
		}
		.gawao-media-progress-wrap {
			width: 100%;
			display: none;
			margin-top: 4px;
		}
		.gawao-media-progress-track {
			width: 100%;
			height: 7px;
			background: #e2e8f0;
			border-radius: 999px;
			overflow: hidden;
		}
		.gawao-media-progress-fill {
			height: 100%;
			width: 0%;
			background: linear-gradient(90deg, #1a73e8, #3b82f6);
			transition: width 0.25s ease;
		}
		.gawao-media-progress-text {
			margin-top: 6px;
			font-size: 12.5px;
			color: #475569;
			font-weight: 500;
		}
		/* Deep Unused Media Cleaner Modal */
		.gawao-um-modal {
			position: fixed;
			inset: 0;
			z-index: 100050;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 20px;
			font-family: "Google Sans", "Noto Sans Thai", -apple-system, BlinkMacSystemFont, sans-serif;
		}
		.gawao-um-modal[hidden] { display: none; }
		.gawao-um-backdrop {
			position: fixed;
			inset: 0;
			background: rgba(15, 23, 42, 0.58);
			backdrop-filter: blur(4px);
		}
		.gawao-um-panel {
			position: relative;
			z-index: 2;
			width: 100%;
			max-width: 920px;
			max-height: 88vh;
			background: #ffffff;
			border-radius: 16px;
			border: 1px solid #e2e8f0;
			box-shadow: 0 28px 60px rgba(15, 23, 42, 0.3);
			display: flex;
			flex-direction: column;
			overflow: hidden;
		}
		.gawao-um-header {
			display: flex;
			align-items: flex-start;
			justify-content: space-between;
			gap: 16px;
			padding: 18px 24px 14px;
			border-bottom: 1px solid #e2e8f0;
		}
		.gawao-um-header h2 {
			margin: 0 !important;
			font-size: 18px;
			font-weight: 700;
			color: #0f172a;
		}
		.gawao-um-sub {
			margin: 4px 0 0;
			font-size: 12.5px;
			color: #64748b;
		}
		.gawao-um-close-icon {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 34px;
			height: 34px;
			padding: 0;
			border-radius: 50%;
			border: 1px solid #e2e8f0;
			background: #f8fafc;
			color: #475569;
			font-size: 20px;
			line-height: 1;
			cursor: pointer;
			flex-shrink: 0;
			transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
		}
		.gawao-um-close-icon:hover { background: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }
		.gawao-um-table .gawao-media-pill {
			border-radius: 8px;
			padding: 4px 10px;
			line-height: 1.35;
			white-space: nowrap;
		}
		.gawao-um-summary {
			display: grid;
			grid-template-columns: repeat(4, minmax(0, 1fr));
			gap: 10px;
			padding: 14px 24px;
			background: #f8fafc;
			border-bottom: 1px solid #e2e8f0;
		}
		.gawao-um-stat {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 10px;
			padding: 10px 14px;
			cursor: pointer;
			text-align: left;
			transition: border-color 0.15s ease, box-shadow 0.15s ease;
		}
		.gawao-um-stat.is-active {
			border-color: #1a73e8;
			box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.14);
		}
		.gawao-um-stat-label { font-size: 11.5px; font-weight: 600; color: #64748b; display: block; }
		.gawao-um-stat-val { font-size: 20px; font-weight: 700; color: #0f172a; margin-top: 2px; display: block; }
		.gawao-um-stat-val.is-red { color: #dc2626; }
		.gawao-um-stat-val.is-green { color: #16a34a; }
		.gawao-um-stat-val.is-amber { color: #d97706; }
		.gawao-um-body {
			padding: 14px 24px;
			overflow-y: auto;
			flex: 1;
		}
		.gawao-um-table {
			width: 100%;
			border-collapse: collapse;
			font-size: 13px;
		}
		.gawao-um-table th {
			text-align: left;
			font-size: 11.5px;
			text-transform: uppercase;
			color: #64748b;
			padding: 8px 10px;
			border-bottom: 1px solid #e2e8f0;
			background: #f8fafc;
			position: sticky;
			top: 0;
		}
		.gawao-um-table td {
			padding: 9px 10px;
			border-bottom: 1px solid #f1f5f9;
			vertical-align: middle;
		}
		.gawao-um-thumb {
			width: 44px;
			height: 44px;
			border-radius: 7px;
			object-fit: cover;
			background: #f1f5f9;
			border: 1px solid #e2e8f0;
			display: block;
		}
		.gawao-um-file-doc {
			width: 44px;
			height: 44px;
			border-radius: 7px;
			background: #eff6ff;
			color: #1d4ed8;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 11px;
			font-weight: 700;
			border: 1px solid #bfdbfe;
		}
		.gawao-um-footer {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
			padding: 14px 24px;
			border-top: 1px solid #e2e8f0;
			background: #f8fafc;
		}
		.gawao-um-footer .button {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			min-height: 36px;
			padding: 0 18px;
			border-radius: 8px;
			font-size: 13px;
			font-weight: 600;
			width: auto;
			line-height: 1;
		}
		.gawao-um-btn-danger {
			background: #dc2626 !important;
			border-color: #b91c1c !important;
			color: #ffffff !important;
		}
		.gawao-um-btn-danger:hover:not(:disabled) {
			background: #b91c1c !important;
		}
		.gawao-um-btn-danger:disabled {
			background: #f1f5f9 !important;
			border-color: #e2e8f0 !important;
			color: #94a3b8 !important;
		}
		@media (max-width: 720px) {
			.gawao-um-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
		}
	</style>

	<div id="gawao-media-attach-bar" class="gawao-media-attach-bar">
		<div class="gawao-media-attach-info">
			<span class="gawao-media-pill is-green">
				<?php echo esc_html( gawao_media_t( 'Auto-Attach (REST API & Editor): Active', 'Auto-Attach อัตโนมัติ (REST API & Editor): เปิดใช้งาน' ) ); ?>
			</span>
			<span>
				<?php echo esc_html( gawao_media_t( 'Currently unattached:', 'ไฟล์ที่ยังไม่ผูกบทความ:' ) ); ?>
				&nbsp;<strong id="gawao-unattached-num"><?php echo esc_html( number_format_i18n( $unattached_count ) ); ?></strong>
			</span>
		</div>
		<div class="gawao-media-attach-actions">
			<button type="button" id="gawao-btn-attach-media" class="button" <?php disabled( 0 === $unattached_count || 0 === $total_posts ); ?>>
				<?php echo esc_html( gawao_media_t( 'Attach Existing Media to Posts', 'สแกนผูกไฟล์เก่าเข้าบทความ' ) ); ?>
			</button>
			<button type="button" id="gawao-btn-deep-audit" class="button button-primary" <?php disabled( 0 === $unattached_count ); ?>>
				<?php echo esc_html( gawao_media_t( 'Deep Check & Clean Unused Media', 'ตรวจเจาะลึก & ล้างไฟล์ที่ไม่ได้ใช้จริง' ) ); ?>
			</button>
		</div>
		<div id="gawao-media-progress-wrap" class="gawao-media-progress-wrap">
			<div class="gawao-media-progress-track">
				<div id="gawao-media-progress-fill" class="gawao-media-progress-fill"></div>
			</div>
			<div id="gawao-media-progress-text" class="gawao-media-progress-text"></div>
		</div>
	</div>

	<!-- Deep Unused Media Cleaner Modal -->
	<div id="gawao-um-modal" class="gawao-um-modal" hidden>
		<div class="gawao-um-backdrop"></div>
		<div class="gawao-um-panel" role="dialog" aria-modal="true">
			<div class="gawao-um-header">
				<div>
					<h2><?php echo esc_html( gawao_media_t( 'Deep Unused Media Audit & Safe Cleaner', 'ตรวจเจาะลึกไฟล์ที่ไม่ได้ใช้งานจริง & ลบอย่างปลอดภัย' ) ); ?></h2>
					<p class="gawao-um-sub"><?php echo esc_html( gawao_media_t( 'Verifies posts, pages, CPTs, postmeta, logos, site icons, widgets, avatars, and categories before marking any file as safe to delete.', 'ตรวจสอบครบทั้งบทความ, เพจ, Post Meta, โลโก้, Favicon, Widget, Avatar และหมวดหมู่ ก่อนยืนยันว่าไฟล์ไหนไม่ได้ใช้งานจริง' ) ); ?></p>
				</div>
				<button type="button" class="gawao-um-close-icon gawao-um-close-trigger" aria-label="Close">&times;</button>
			</div>
			<div class="gawao-um-summary">
				<button type="button" class="gawao-um-stat is-active" data-tab="unused">
					<span class="gawao-um-stat-label"><?php echo esc_html( gawao_media_t( 'Safe to Delete (Unused)', 'ลบได้จริง (ไม่ได้ใช้ที่ไหนเลย)' ) ); ?></span>
					<span class="gawao-um-stat-val is-red" id="gawao-um-cnt-unused">0</span>
				</button>
				<button type="button" class="gawao-um-stat" data-tab="used_trash">
					<span class="gawao-um-stat-label"><?php echo esc_html( gawao_media_t( 'Only in Trash', 'ใช้อยู่เฉพาะในถังขยะ' ) ); ?></span>
					<span class="gawao-um-stat-val is-amber" id="gawao-um-cnt-trash">0</span>
				</button>
				<button type="button" class="gawao-um-stat" data-tab="used_post">
					<span class="gawao-um-stat-label"><?php echo esc_html( gawao_media_t( 'Found & Auto-Attached', 'พบในบทความ (ผูกให้แล้ว)' ) ); ?></span>
					<span class="gawao-um-stat-val is-green" id="gawao-um-cnt-attached">0</span>
				</button>
				<button type="button" class="gawao-um-stat" data-tab="used_site">
					<span class="gawao-um-stat-label"><?php echo esc_html( gawao_media_t( 'Protected (Logo/Avatar/Site)', 'ป้องกันไว้ (โลโก้/Avatar/ธีม)' ) ); ?></span>
					<span class="gawao-um-stat-val" id="gawao-um-cnt-site">0</span>
				</button>
			</div>
			<div id="gawao-um-body" class="gawao-um-body"></div>
			<div class="gawao-um-footer">
				<div id="gawao-um-footer-meta" style="font-size:13px;color:#475569;font-weight:600;"></div>
				<div style="display:flex;gap:8px;align-items:center;">
					<button type="button" id="gawao-um-delete-btn" class="button gawao-um-btn-danger" disabled>
						<?php echo esc_html( gawao_media_t( 'Delete Selected Permanently', 'ลบไฟล์ที่เลือกถาวร' ) ); ?>
					</button>
					<button type="button" class="button gawao-um-close-trigger"><?php echo esc_html( gawao_media_t( 'Close', 'ปิด' ) ); ?></button>
				</div>
			</div>
		</div>
	</div>

	<script>
	(function() {
		var attachBtn = document.getElementById('gawao-btn-attach-media');
		var auditBtn  = document.getElementById('gawao-btn-deep-audit');
		var wrap      = document.getElementById('gawao-media-progress-wrap');
		var fill      = document.getElementById('gawao-media-progress-fill');
		var txt       = document.getElementById('gawao-media-progress-text');
		var numEl     = document.getElementById('gawao-unattached-num');
		var modal     = document.getElementById('gawao-um-modal');
		var modalBody = document.getElementById('gawao-um-body');
		var delBtn    = document.getElementById('gawao-um-delete-btn');
		var footMeta  = document.getElementById('gawao-um-footer-meta');
		var nonce     = <?php echo wp_json_encode( $nonce ); ?>;
		var running   = false;
		var auditItems = { unused: [], used_trash: [], used_post: [], used_site: [] };
		var activeTab = 'unused';

		var i18n = {
			scanning: <?php echo wp_json_encode( gawao_media_t( 'Scanning...', 'กำลังสแกน...' ) ); ?>,
			attachProg: <?php echo wp_json_encode( gawao_media_t( 'Scanned %1$d / %2$d posts · Attached %3$d files...', 'สแกนแล้ว %1$d / %2$d บทความ · ผูกสำเร็จ %3$d ไฟล์...' ) ); ?>,
			attachDone: <?php echo wp_json_encode( gawao_media_t( 'Done! Attached %1$d files. Remaining unattached: %2$d. Reloading...', 'เสร็จสิ้น! ผูกสำเร็จ %1$d ไฟล์ (เหลือที่ยังไม่ผูก %2$d ไฟล์) กำลังรีโหลด...' ) ); ?>,
			auditProg: <?php echo wp_json_encode( gawao_media_t( 'Deep checking unattached files: %1$d / %2$d (Unused: %3$d · Auto-attached: %4$d)...', 'กำลังตรวจเจาะลึกไฟล์ที่ยังไม่ผูก: %1$d / %2$d (ไม่ได้ใช้จริง: %3$d · ผูกให้แล้ว: %4$d)...' ) ); ?>,
			auditDone: <?php echo wp_json_encode( gawao_media_t( 'Deep audit complete! Unused: %1$d (%2$s) · Auto-attached: %3$d · Protected: %4$d', 'ตรวจเจาะลึกเสร็จสิ้น! ไม่ได้ใช้จริง: %1$d ไฟล์ (%2$s) · ผูกให้แล้ว: %3$d · ป้องกันไว้: %4$d' ) ); ?>,
			confirmDel: <?php echo wp_json_encode( gawao_media_t( 'PERMANENTLY DELETE %d selected media file(s) from database and disk? This cannot be undone!', 'ยืนยันลบถาวร %d ไฟล์ที่เลือกออกจากฐานข้อมูลและดิสก์ใช่ไหม? (ไม่สามารถกู้คืนได้!)' ) ); ?>,
			deleting: <?php echo wp_json_encode( gawao_media_t( 'Deleting %1$d / %2$d...', 'กำลังลบ %1$d / %2$d...' ) ); ?>,
			deletedDone: <?php echo wp_json_encode( gawao_media_t( 'Deleted %1$d files (freed %2$s). Reloading...', 'ลบสำเร็จ %1$d ไฟล์ (คืนพื้นที่ %2$s) กำลังรีโหลด...' ) ); ?>,
			emptyTab: <?php echo wp_json_encode( gawao_media_t( 'No files in this category.', 'ไม่มีไฟล์ในหมวดนี้' ) ); ?>,
			colFile: <?php echo wp_json_encode( gawao_media_t( 'File', 'ไฟล์' ) ); ?>,
			colStatus: <?php echo wp_json_encode( gawao_media_t( 'Audit Result', 'ผลตรวจ' ) ); ?>,
			colSize: <?php echo wp_json_encode( gawao_media_t( 'Size', 'ขนาด' ) ); ?>,
			colDate: <?php echo wp_json_encode( gawao_media_t( 'Date', 'วันที่' ) ); ?>,
			selectedMeta: <?php echo wp_json_encode( gawao_media_t( 'Selected: %1$d files (%2$s)', 'เลือกแล้ว: %1$d ไฟล์ (%2$s)' ) ); ?>,
			reclaimMeta: <?php echo wp_json_encode( gawao_media_t( 'Reclaimable in this tab: %1$d files (%2$s)', 'พื้นที่ที่ลบได้ในแท็บนี้: %1$d ไฟล์ (%2$s)' ) ); ?>
		};

		function esc(s) {
			return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
		}
		function fmtBytes(b) {
			b = Number(b) || 0;
			if (b >= 1048576) return (b / 1048576).toFixed(2) + ' MB';
			if (b >= 1024) return (b / 1024).toFixed(1) + ' KB';
			return b + ' B';
		}

		// 1. Batch Attach Existing Media to Posts
		if (attachBtn) {
			var totalAttached = 0;
			function runAttachBatch(offset) {
				var fd = new FormData();
				fd.append('action', 'gawao_batch_attach_media');
				fd.append('nonce', nonce);
				fd.append('offset', String(offset));
				fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						if (!res || !res.success) throw new Error('Failed');
						var d = res.data;
						totalAttached += (d.attached_in_batch || 0);
						var pct = d.total_posts > 0 ? Math.min(100, Math.round((d.processed / d.total_posts) * 100)) : 100;
						fill.style.width = pct + '%';
						if (numEl && typeof d.remaining_unattached === 'number') numEl.textContent = d.remaining_unattached.toLocaleString();
						if (!d.done) {
							txt.textContent = i18n.attachProg.replace('%1$d', d.processed).replace('%2$d', d.total_posts).replace('%3$d', totalAttached);
							runAttachBatch(d.next_offset);
						} else {
							txt.textContent = i18n.attachDone.replace('%1$d', totalAttached).replace('%2$d', d.remaining_unattached);
							running = false;
							setTimeout(function() { window.location.reload(); }, 1200);
						}
					})
					.catch(function() { running = false; attachBtn.disabled = false; auditBtn.disabled = false; });
			}
			attachBtn.addEventListener('click', function() {
				if (running) return;
				running = true; totalAttached = 0;
				attachBtn.disabled = true; auditBtn.disabled = true;
				wrap.style.display = 'block'; fill.style.width = '4%'; txt.textContent = i18n.scanning;
				runAttachBatch(0);
			});
		}

		// 2. Deep Unused Media Audit
		function renderAuditTab(tab) {
			activeTab = tab;
			document.querySelectorAll('.gawao-um-stat').forEach(function(el) {
				el.classList.toggle('is-active', el.getAttribute('data-tab') === tab);
			});
			var list = auditItems[tab] || [];
			var canDelete = (tab === 'unused' || tab === 'used_trash');
			var totalB = list.reduce(function(acc, x) { return acc + (x.bytes || 0); }, 0);

			if (!list.length) {
				modalBody.innerHTML = '<p style="text-align:center;color:#64748b;padding:36px 12px;">' + esc(i18n.emptyTab) + '</p>';
				delBtn.disabled = true;
				footMeta.textContent = '';
				return;
			}

			var html = '<table class="gawao-um-table"><thead><tr>';
			if (canDelete) {
				html += '<th style="width:34px;text-align:center;"><input type="checkbox" id="gawao-um-check-all" /></th>';
			}
			html += '<th style="width:56px;"></th><th>' + esc(i18n.colFile) + '</th><th>' + esc(i18n.colStatus) + '</th><th style="width:88px;">' + esc(i18n.colSize) + '</th><th style="width:92px;">' + esc(i18n.colDate) + '</th></tr></thead><tbody>';

			list.forEach(function(it) {
				html += '<tr data-att-id="' + it.id + '">';
				if (canDelete) {
					html += '<td style="text-align:center;"><input type="checkbox" class="gawao-um-chk" value="' + it.id + '" data-bytes="' + (it.bytes || 0) + '" /></td>';
				}
				if (it.is_image && it.thumb) {
					html += '<td><img src="' + esc(it.thumb) + '" class="gawao-um-thumb" loading="lazy" alt="" /></td>';
				} else {
					var ext = (it.filename.split('.').pop() || 'FILE').toUpperCase().slice(0, 4);
					html += '<td><div class="gawao-um-file-doc">' + esc(ext) + '</div></td>';
				}
				html += '<td><a href="' + esc(it.edit_url || '#') + '" target="_blank" style="font-weight:600;color:#0f172a;text-decoration:none;">' + esc(it.title || it.filename) + '</a><div style="font-size:11.5px;color:#64748b;word-break:break-all;">' + esc(it.filename) + ' (#' + it.id + ')</div></td>';
				var pillCls = tab === 'unused' ? 'is-red' : (tab === 'used_trash' ? 'is-amber' : (tab === 'used_post' ? 'is-green' : 'is-blue'));
				html += '<td><span class="gawao-media-pill ' + pillCls + '">' + esc(it.reason) + '</span></td>';
				html += '<td style="white-space:nowrap;font-weight:600;">' + esc(fmtBytes(it.bytes)) + '</td>';
				html += '<td style="white-space:nowrap;color:#64748b;">' + esc(it.date) + '</td>';
				html += '</tr>';
			});
			html += '</tbody></table>';
			modalBody.innerHTML = html;

			function syncSelection() {
				var chks = modalBody.querySelectorAll('.gawao-um-chk:checked');
				var cnt = chks.length;
				var selB = 0;
				chks.forEach(function(c) { selB += Number(c.getAttribute('data-bytes') || 0); });
				delBtn.disabled = !canDelete || cnt === 0;
				if (canDelete && cnt > 0) {
					footMeta.textContent = i18n.selectedMeta.replace('%1$d', cnt).replace('%2$s', fmtBytes(selB));
				} else {
					footMeta.textContent = i18n.reclaimMeta.replace('%1$d', list.length).replace('%2$s', fmtBytes(totalB));
				}
			}

			var checkAll = document.getElementById('gawao-um-check-all');
			if (checkAll) {
				checkAll.addEventListener('change', function() {
					modalBody.querySelectorAll('.gawao-um-chk').forEach(function(c) { c.checked = checkAll.checked; });
					syncSelection();
				});
			}
			modalBody.querySelectorAll('.gawao-um-chk').forEach(function(c) {
				c.addEventListener('change', syncSelection);
			});
			syncSelection();
		}

		if (auditBtn) {
			var checkedSoFar = 0;
			function runAuditBatch(lastId, totalInitial) {
				var fd = new FormData();
				fd.append('action', 'gawao_deep_audit_unattached');
				fd.append('nonce', nonce);
				fd.append('last_id', String(lastId));
				fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						if (!res || !res.success) throw new Error('Failed');
						var d = res.data;
						var total = totalInitial || d.total_initial || 1;
						(d.items || []).forEach(function(it) {
							checkedSoFar++;
							if (auditItems[it.status]) {
								auditItems[it.status].push(it);
							}
						});
						var pct = Math.min(100, Math.round((checkedSoFar / total) * 100));
						fill.style.width = pct + '%';
						txt.textContent = i18n.auditProg
							.replace('%1$d', checkedSoFar)
							.replace('%2$d', total)
							.replace('%3$d', auditItems.unused.length)
							.replace('%4$d', auditItems.used_post.length);

						if (!d.done && d.next_last_id > 0) {
							runAuditBatch(d.next_last_id, total);
						} else {
							running = false;
							attachBtn.disabled = false;
							auditBtn.disabled = false;
							var unusedBytes = auditItems.unused.reduce(function(a, b) { return a + (b.bytes || 0); }, 0);
							txt.textContent = i18n.auditDone
								.replace('%1$d', auditItems.unused.length)
								.replace('%2$s', fmtBytes(unusedBytes))
								.replace('%3$d', auditItems.used_post.length)
								.replace('%4$d', auditItems.used_site.length);
							if (numEl && typeof d.remaining_unattached === 'number') {
								numEl.textContent = d.remaining_unattached.toLocaleString();
							}
							document.getElementById('gawao-um-cnt-unused').textContent = auditItems.unused.length;
							document.getElementById('gawao-um-cnt-trash').textContent = auditItems.used_trash.length;
							document.getElementById('gawao-um-cnt-attached').textContent = auditItems.used_post.length;
							document.getElementById('gawao-um-cnt-site').textContent = auditItems.used_site.length;
							renderAuditTab(auditItems.unused.length ? 'unused' : (auditItems.used_trash.length ? 'used_trash' : 'used_post'));
							modal.removeAttribute('hidden');
						}
					})
					.catch(function() { running = false; attachBtn.disabled = false; auditBtn.disabled = false; });
			}

			auditBtn.addEventListener('click', function() {
				if (running) return;
				running = true;
				checkedSoFar = 0;
				auditItems = { unused: [], used_trash: [], used_post: [], used_site: [] };
				attachBtn.disabled = true;
				auditBtn.disabled = true;
				wrap.style.display = 'block';
				fill.style.width = '4%';
				txt.textContent = i18n.scanning;
				runAuditBatch(0, 0);
			});
		}

		// Modal tab switches & close
		document.querySelectorAll('.gawao-um-stat').forEach(function(el) {
			el.addEventListener('click', function() {
				renderAuditTab(el.getAttribute('data-tab'));
			});
		});
		document.querySelectorAll('.gawao-um-close-trigger, .gawao-um-backdrop').forEach(function(el) {
			el.addEventListener('click', function() { modal.setAttribute('hidden', 'hidden'); });
		});

		// Batch permanent delete selected unused attachments (20 per AJAX call)
		if (delBtn) {
			delBtn.addEventListener('click', function() {
				var chks = Array.prototype.slice.call(modalBody.querySelectorAll('.gawao-um-chk:checked'));
				var ids  = chks.map(function(c) { return parseInt(c.value, 10); }).filter(Boolean);
				if (!ids.length) return;
				if (!window.confirm(i18n.confirmDel.replace('%d', ids.length))) return;

				delBtn.disabled = true;
				var totalDel = ids.length;
				var deletedCnt = 0;
				var freedBytes = 0;

				function deleteChunk(idx) {
					var chunk = ids.slice(idx, idx + 20);
					if (!chunk.length) {
						footMeta.textContent = i18n.deletedDone.replace('%1$d', deletedCnt).replace('%2$s', fmtBytes(freedBytes));
						setTimeout(function() { window.location.reload(); }, 1100);
						return;
					}
					footMeta.textContent = i18n.deleting.replace('%1$d', Math.min(idx + chunk.length, totalDel)).replace('%2$d', totalDel);
					var fd = new FormData();
					fd.append('action', 'gawao_delete_unused_media');
					fd.append('nonce', nonce);
					chunk.forEach(function(id) { fd.append('ids[]', String(id)); });
					fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
						.then(function(r) { return r.json(); })
						.then(function(res) {
							if (res && res.success && res.data) {
								deletedCnt += (res.data.deleted || 0);
								freedBytes += (res.data.freed_bytes || 0);
								(res.data.deleted_ids || []).forEach(function(did) {
									var tr = modalBody.querySelector('tr[data-att-id="' + did + '"]');
									if (tr) tr.remove();
								});
							}
							deleteChunk(idx + 20);
						})
						.catch(function() { delBtn.disabled = false; });
				}
				deleteChunk(0);
			});
		}
	})();
	</script>
	<?php
}
add_action( 'all_admin_notices', 'gawao_render_media_attach_bar', 5 );

/**
 * AJAX: Batch-attach unattached media across all existing posts/pages/CPTs (50 per request).
 */
function gawao_ajax_batch_attach_media() {
	check_ajax_referer( 'gawao_attach_media_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	global $wpdb;
	$offset     = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$batch_size = 50;
	$pts        = gawao_media_scannable_post_types();
	$pt_in      = implode( ',', array_fill( 0, count( $pts ), '%s' ) );

	$total_posts = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(ID)
			 FROM {$wpdb->posts}
			 WHERE post_type IN ({$pt_in})
			   AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')",
			$pts
		)
	);

	$params   = array_merge( $pts, array( $batch_size, $offset ) );
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID
			 FROM {$wpdb->posts}
			 WHERE post_type IN ({$pt_in})
			   AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')
			 ORDER BY ID DESC
			 LIMIT %d OFFSET %d",
			$params
		)
	);

	$attached_in_batch = 0;
	foreach ( (array) $post_ids as $pid ) {
		$attached_in_batch += gawao_auto_attach_post_media( (int) $pid );
	}

	$processed = min( $total_posts, $offset + count( $post_ids ) );
	$done      = ( empty( $post_ids ) || $processed >= $total_posts );
	$remaining = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_parent = 0 AND post_status = 'inherit'"
	);

	wp_send_json_success(
		array(
			'done'                 => $done,
			'processed'            => $processed,
			'total_posts'          => $total_posts,
			'next_offset'          => $offset + $batch_size,
			'attached_in_batch'    => $attached_in_batch,
			'remaining_unattached' => $remaining,
		)
	);
}
add_action( 'wp_ajax_gawao_batch_attach_media', 'gawao_ajax_batch_attach_media' );

/**
 * AJAX: Deep-audit unattached attachments in cursor-paginated batches (35 per request)
 * using keyset pagination (ID > last_id) so auto-attaching mid-scan never skips rows.
 */
function gawao_ajax_deep_audit_unattached() {
	check_ajax_referer( 'gawao_attach_media_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	global $wpdb;
	$last_id    = isset( $_POST['last_id'] ) ? absint( $_POST['last_id'] ) : 0;
	$batch_size = 35;

	$total_initial = 0;
	if ( 0 === $last_id ) {
		$total_initial = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_parent = 0 AND post_status = 'inherit'"
		);
	}

	$att_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID
			 FROM {$wpdb->posts}
			 WHERE post_type = 'attachment'
			   AND post_parent = 0
			   AND post_status = 'inherit'
			   AND ID > %d
			 ORDER BY ID ASC
			 LIMIT %d",
			$last_id,
			$batch_size
		)
	);

	$global_index = gawao_build_global_media_protection_index();
	$items        = array();
	$next_last_id = 0;

	foreach ( (array) $att_ids as $aid ) {
		$aid          = (int) $aid;
		$next_last_id = $aid;
		$items[]      = gawao_deep_check_attachment_usage( $aid, $global_index );
	}

	$done      = ( count( $att_ids ) < $batch_size );
	$remaining = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_parent = 0 AND post_status = 'inherit'"
	);

	wp_send_json_success(
		array(
			'done'                 => $done,
			'next_last_id'         => $done ? 0 : $next_last_id,
			'total_initial'        => $total_initial,
			'items'                => $items,
			'remaining_unattached' => $remaining,
		)
	);
}
add_action( 'wp_ajax_gawao_deep_audit_unattached', 'gawao_ajax_deep_audit_unattached' );

/**
 * AJAX: Permanently delete selected verified unused attachments (DB + all disk thumbnails/WebP).
 */
function gawao_ajax_delete_unused_media() {
	check_ajax_referer( 'gawao_attach_media_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	$raw_ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array();
	$ids     = array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) );
	$ids     = array_slice( $ids, 0, 50 );

	$deleted_ids = array();
	$freed_bytes = 0;

	foreach ( $ids as $aid ) {
		$p = get_post( $aid );
		if ( ! $p || 'attachment' !== $p->post_type || (int) $p->post_parent !== 0 ) {
			continue;
		}
		if ( ! current_user_can( 'delete_post', $aid ) ) {
			continue;
		}
		$bytes = gawao_get_attachment_disk_bytes( $aid );
		// Also clean sibling WebP files if Tonkla Optimizer created them alongside JPG/PNG
		$file = get_attached_file( $aid );
		$webp_to_clean = array();
		if ( $file ) {
			$w = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $file );
			if ( $w && $w !== $file && file_exists( $w ) ) {
				$webp_to_clean[] = $w;
			}
		}

		if ( wp_delete_attachment( $aid, true ) ) {
			foreach ( $webp_to_clean as $wf ) {
				@unlink( $wf );
			}
			$deleted_ids[] = $aid;
			$freed_bytes  += $bytes;
		}
	}

	wp_send_json_success(
		array(
			'deleted'     => count( $deleted_ids ),
			'deleted_ids' => $deleted_ids,
			'freed_bytes' => $freed_bytes,
		)
	);
}
add_action( 'wp_ajax_gawao_delete_unused_media', 'gawao_ajax_delete_unused_media' );
