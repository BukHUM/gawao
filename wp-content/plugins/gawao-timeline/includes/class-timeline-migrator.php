<?php
/**
 * 1-Click Cool Timeline Migrator & Sample Roadmap Demo Generator.
 *
 * Works seamlessly whether Cool Timeline is currently active OR already deactivated.
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Timeline_Migrator {

	/**
	 * Extract story date & FontAwesome icon from any Cool Timeline post (v1.x – v5.0.2+).
	 *
	 * Supports:
	 * 1. Codestar serialized `ctl_post_meta` (`story_type[ctl_story_date]`, `story_icon[fa_field_icon]`)
	 * 2. Codestar unserialized top-level `story_type` & `story_icon` arrays
	 * 3. Legacy flat meta `ctl_story_date` & `fa_field_icon`
	 *
	 * @param int    $ctl_post_id   Cool Timeline post ID.
	 * @param string $fallback_date Post publish date fallback.
	 * @return array{raw_date: string, label: string, sort_date: string, year_badge: string, fa_icon: string, svg_icon: string, custom_color: string}
	 */
	public static function extract_ctl_meta( $ctl_post_id, $fallback_date = '' ) {
		$ctl_meta   = get_post_meta( $ctl_post_id, 'ctl_post_meta', true );
		$story_type = get_post_meta( $ctl_post_id, 'story_type', true );
		$story_icon = get_post_meta( $ctl_post_id, 'story_icon', true );

		$raw_date = '';
		if ( is_array( $ctl_meta ) && ! empty( $ctl_meta['story_type']['ctl_story_date'] ) ) {
			$raw_date = (string) $ctl_meta['story_type']['ctl_story_date'];
		} elseif ( is_array( $ctl_meta ) && ! empty( $ctl_meta['ctl_story_date'] ) ) {
			$raw_date = (string) $ctl_meta['ctl_story_date'];
		} elseif ( is_array( $story_type ) && ! empty( $story_type['ctl_story_date'] ) ) {
			$raw_date = (string) $story_type['ctl_story_date'];
		} else {
			$flat_date = get_post_meta( $ctl_post_id, 'ctl_story_date', true );
			if ( ! empty( $flat_date ) ) {
				$raw_date = (string) $flat_date;
			}
		}

		// Custom label support if Cool Timeline Pro custom label exists.
		$custom_label = '';
		if ( is_array( $ctl_meta ) && ! empty( $ctl_meta['story_type']['ctl_story_lbl'] ) ) {
			$custom_label = (string) $ctl_meta['story_type']['ctl_story_lbl'];
		} elseif ( is_array( $story_type ) && ! empty( $story_type['ctl_story_lbl'] ) ) {
			$custom_label = (string) $story_type['ctl_story_lbl'];
		}

		$fa_icon = '';
		if ( is_array( $ctl_meta ) && ! empty( $ctl_meta['story_icon']['fa_field_icon'] ) ) {
			$fa_icon = (string) $ctl_meta['story_icon']['fa_field_icon'];
		} elseif ( is_array( $ctl_meta ) && ! empty( $ctl_meta['fa_field_icon'] ) ) {
			$fa_icon = (string) $ctl_meta['fa_field_icon'];
		} elseif ( is_array( $story_icon ) && ! empty( $story_icon['fa_field_icon'] ) ) {
			$fa_icon = (string) $story_icon['fa_field_icon'];
		} else {
			$flat_icon = get_post_meta( $ctl_post_id, 'fa_field_icon', true );
			if ( ! empty( $flat_icon ) ) {
				$fa_icon = (string) $flat_icon;
			}
		}

		$custom_color = '';
		if ( is_array( $ctl_meta ) && ! empty( $ctl_meta['ctl_story_color'] ) ) {
			$c = sanitize_hex_color( (string) $ctl_meta['ctl_story_color'] );
			if ( $c ) {
				$custom_color = $c;
			}
		}

		$raw_date = trim( sanitize_text_field( $raw_date ) );
		$parsed   = self::parse_ctl_date( $raw_date, $fallback_date );

		return array(
			'raw_date'     => $raw_date,
			'label'        => '' !== $custom_label ? sanitize_text_field( $custom_label ) : $parsed['label'],
			'sort_date'    => $parsed['sort_date'],
			'year_badge'   => $parsed['year_badge'],
			'fa_icon'      => sanitize_text_field( $fa_icon ),
			'svg_icon'     => Gawao_Timeline_Icons::map_fontawesome_to_key( $fa_icon ),
			'custom_color' => $custom_color,
		);
	}

	/**
	 * Parse Cool Timeline date formats (e.g. "12/25/2024 10:00", "2024-12-25", "January 2023")
	 * into normalized `sort_date` (YYYY-MM-DD), `year_badge` (YYYY), and display `label`.
	 *
	 * @param string $raw_date      Cool Timeline story date string.
	 * @param string $fallback_date Fallback WP post_date.
	 * @return array{label: string, sort_date: string, year_badge: string}
	 */
	private static function parse_ctl_date( $raw_date, $fallback_date = '' ) {
		$candidate = '' !== $raw_date ? $raw_date : $fallback_date;
		$timestamp = false;

		if ( '' !== $candidate ) {
			$timestamp = strtotime( $candidate );
			if ( false === $timestamp ) {
				$cleaned = trim( str_ireplace( array( 'am', 'pm' ), '', $candidate ) );
				$dt      = DateTime::createFromFormat( 'm/d/Y H:i', $cleaned );
				if ( ! $dt ) {
					$dt = DateTime::createFromFormat( 'd/m/Y H:i', $cleaned );
				}
				if ( $dt ) {
					$timestamp = $dt->getTimestamp();
				}
			}
		}

		if ( false !== $timestamp && $timestamp > 0 ) {
			$sort_date  = gmdate( 'Y-m-d', $timestamp );
			$year_badge = gmdate( 'Y', $timestamp );
			$label      = date_i18n( get_option( 'date_format', 'j M Y' ), $timestamp );
			return array(
				'label'      => $label,
				'sort_date'  => $sort_date,
				'year_badge' => $year_badge,
			);
		}

		$year_match = '';
		if ( preg_match( '/\b(19|20)\d{2}\b/', $candidate, $m ) ) {
			$year_match = $m[0];
		}

		return array(
			'label'      => '' !== $raw_date ? $raw_date : gmdate( 'Y-m-d' ),
			'sort_date'  => '' !== $year_match ? $year_match . '-01-01' : gmdate( 'Y-m-d' ),
			'year_badge' => $year_match,
		);
	}

	/**
	 * Build a lookup map of already-migrated Cool Timeline source post IDs -> new Gawao Timeline post IDs.
	 *
	 * @return array<int, int>
	 */
	public static function get_migrated_map() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS ctl_id, pm.post_id AS gtl_id
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = %s
				   AND p.post_type = %s
				   AND p.post_status != 'trash'",
				'_gawao_tl_migrated_from',
				Gawao_Timeline_CPT::POST_TYPE
			)
		);

		$map = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$map[ (int) $row->ctl_id ] = (int) $row->gtl_id;
			}
		}
		return $map;
	}

	/**
	 * Inspect existing `cool_timeline` posts directly from `$wpdb->posts`
	 * (works even after Cool Timeline is deactivated).
	 *
	 * @return array{total: int, migrated: int, pending: int, items: array<int, array<string, mixed>>}
	 */
	public static function get_cool_timeline_summary() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ctl_posts = $wpdb->get_results(
			"SELECT ID, post_title, post_date, post_status
			 FROM {$wpdb->posts}
			 WHERE post_type = 'cool_timeline'
			   AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')
			 ORDER BY post_date ASC, ID ASC"
		);

		if ( empty( $ctl_posts ) || ! is_array( $ctl_posts ) ) {
			return array(
				'total'    => 0,
				'migrated' => 0,
				'pending'  => 0,
				'items'    => array(),
			);
		}

		$migrated_map   = self::get_migrated_map();
		$migrated_count = 0;
		$items          = array();

		foreach ( $ctl_posts as $cp ) {
			$cid         = (int) $cp->ID;
			$is_migrated = isset( $migrated_map[ $cid ] );
			if ( $is_migrated ) {
				$migrated_count++;
			}

			$ext     = self::extract_ctl_meta( $cid, (string) $cp->post_date );
			$items[] = array(
				'ctl_id'      => $cid,
				'gtl_id'      => $is_migrated ? $migrated_map[ $cid ] : 0,
				'title'       => '' !== trim( (string) $cp->post_title ) ? (string) $cp->post_title : '(Untitled #' . $cid . ')',
				'post_status' => (string) $cp->post_status,
				'label'       => $ext['label'],
				'sort_date'   => $ext['sort_date'],
				'year_badge'  => $ext['year_badge'],
				'fa_icon'     => '' !== $ext['fa_icon'] ? $ext['fa_icon'] : 'fa fa-clock-o',
				'svg_icon'    => $ext['svg_icon'],
				'has_thumb'   => (bool) get_post_meta( $cid, '_thumbnail_id', true ),
				'migrated'    => $is_migrated,
			);
		}

		$total = count( $items );
		return array(
			'total'    => $total,
			'migrated' => $migrated_count,
			'pending'  => max( 0, $total - $migrated_count ),
			'items'    => $items,
		);
	}

	/**
	 * Run 1-Click Migration from Cool Timeline to Gawao Timeline.
	 *
	 * @return array{imported: int, skipped: int, group_slug: string}
	 */
	public static function migrate_from_cool_timeline() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ctl_posts = $wpdb->get_results(
			"SELECT *
			 FROM {$wpdb->posts}
			 WHERE post_type = 'cool_timeline'
			   AND post_status IN ('publish', 'future', 'draft', 'pending', 'private')
			 ORDER BY post_date ASC, ID ASC"
		);

		if ( empty( $ctl_posts ) ) {
			return array(
				'imported'   => 0,
				'skipped'    => 0,
				'group_slug' => '',
			);
		}

		$migrated_map = self::get_migrated_map();

		// Ensure a dedicated Timeline Group exists for imported Cool Timeline stories.
		$default_slug = 'cool-timeline';
		$term         = term_exists( $default_slug, Gawao_Timeline_CPT::TAXONOMY );
		if ( ! $term ) {
			$term = wp_insert_term(
				'Cool Timeline',
				Gawao_Timeline_CPT::TAXONOMY,
				array( 'slug' => $default_slug )
			);
		}
		$default_term_id = ( ! is_wp_error( $term ) && isset( $term['term_id'] ) ) ? (int) $term['term_id'] : 0;

		$imported = 0;
		$skipped  = 0;

		foreach ( $ctl_posts as $cp ) {
			$cid = (int) $cp->ID;
			if ( isset( $migrated_map[ $cid ] ) ) {
				$skipped++;
				continue;
			}

			$ext    = self::extract_ctl_meta( $cid, (string) $cp->post_date );
			$status = ( 'future' === $cp->post_status ) ? 'publish' : (string) $cp->post_status;

			$new_id = wp_insert_post(
				array(
					'post_type'    => Gawao_Timeline_CPT::POST_TYPE,
					'post_title'   => (string) $cp->post_title,
					'post_content' => (string) $cp->post_content,
					'post_excerpt' => (string) $cp->post_excerpt,
					'post_status'  => $status,
					'post_author'  => (int) $cp->post_author,
					'post_date'    => (string) $cp->post_date,
					'menu_order'   => (int) $cp->menu_order,
				),
				true
			);

			if ( is_wp_error( $new_id ) || ! $new_id ) {
				continue;
			}

			update_post_meta( $new_id, '_gawao_tl_label', $ext['label'] );
			update_post_meta( $new_id, '_gawao_tl_sort_date', $ext['sort_date'] );
			update_post_meta( $new_id, '_gawao_tl_year_badge', $ext['year_badge'] );
			update_post_meta( $new_id, '_gawao_tl_status', 'none' );
			update_post_meta( $new_id, '_gawao_tl_icon', $ext['svg_icon'] );
			update_post_meta( $new_id, '_gawao_tl_color', $ext['custom_color'] );
			update_post_meta( $new_id, '_gawao_tl_migrated_from', $cid );

			// Copy featured thumbnail if attached.
			$thumb_id = (int) get_post_meta( $cid, '_thumbnail_id', true );
			if ( $thumb_id > 0 ) {
				update_post_meta( $new_id, '_thumbnail_id', $thumb_id );
			}

			// Assign to Timeline Group (preserve `ctl-stories` terms if present, plus default `cool-timeline`).
			$assign_terms = $default_term_id > 0 ? array( $default_term_id ) : array();

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$legacy_terms = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT t.name, t.slug
					 FROM {$wpdb->term_relationships} tr
					 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					 INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
					 WHERE tr.object_id = %d AND tt.taxonomy = 'ctl-stories'",
					$cid
				)
			);
			if ( ! empty( $legacy_terms ) ) {
				foreach ( $legacy_terms as $lt ) {
					$match = term_exists( (string) $lt->slug, Gawao_Timeline_CPT::TAXONOMY );
					if ( ! $match ) {
						$match = wp_insert_term(
							(string) $lt->name,
							Gawao_Timeline_CPT::TAXONOMY,
							array( 'slug' => sanitize_title( (string) $lt->slug ) )
						);
					}
					if ( ! is_wp_error( $match ) && isset( $match['term_id'] ) ) {
						$assign_terms[] = (int) $match['term_id'];
					}
				}
			}

			if ( ! empty( $assign_terms ) ) {
				wp_set_object_terms( $new_id, array_unique( $assign_terms ), Gawao_Timeline_CPT::TAXONOMY );
			}

			$imported++;
		}

		return array(
			'imported'   => $imported,
			'skipped'    => $skipped,
			'group_slug' => $default_slug,
		);
	}

	/**
	 * Insert 4 Sample Product Roadmap demo items in 1 click (idempotent via `_gawao_tl_demo_key`).
	 *
	 * @return array{inserted: int, skipped: int, group_slug: string}
	 */
	public static function insert_sample_roadmap() {
		$group_slug = 'sample-roadmap';
		$term       = term_exists( $group_slug, Gawao_Timeline_CPT::TAXONOMY );
		if ( ! $term ) {
			$term = wp_insert_term(
				'Sample Roadmap',
				Gawao_Timeline_CPT::TAXONOMY,
				array( 'slug' => $group_slug )
			);
		}
		$term_id = ( ! is_wp_error( $term ) && isset( $term['term_id'] ) ) ? (int) $term['term_id'] : 0;

		$samples = array(
			array(
				'demo_key'   => 'demo-q1-foundation',
				'title'      => 'Core Architecture & Zero-Bloat Engine v1.0',
				'content'    => 'Launched the lightweight architecture with inline SVG icons, native CSS scroll-snap layouts, and zero jQuery or FontAwesome dependencies.',
				'label'      => 'Q1 2026',
				'sort_date'  => '2026-03-01',
				'year_badge' => '2026',
				'status'     => 'completed',
				'icon'       => 'rocket',
				'color'      => '#16a34a',
				'cta_text'   => 'Explore Architecture',
				'cta_url'    => home_url( '/' ),
			),
			array(
				'demo_key'   => 'demo-q3-security',
				'title'      => 'Unified Gawao Suite Hub & GitHub Auto-Updater',
				'content'    => 'Connected one-click updates, multilingual admin UI, and Google-compliant ItemList JSON-LD structured data across all timeline layouts.',
				'label'      => 'Q3 2026',
				'sort_date'  => '2026-08-15',
				'year_badge' => '2026',
				'status'     => 'completed',
				'icon'       => 'shield',
				'color'      => '#1a73e8',
				'cta_text'   => '',
				'cta_url'    => '',
			),
			array(
				'demo_key'   => 'demo-q1-interactive',
				'title'      => 'Interactive Roadmap Filters & Horizontal Carousel',
				'content'    => 'Live client-side status filtering, sticky milestone quick-jump bar, automatic Dark Mode tokens, and Lite YouTube embeds.',
				'label'      => 'Q1 2027',
				'sort_date'  => '2027-01-20',
				'year_badge' => '2027',
				'status'     => 'in_progress',
				'icon'       => 'bolt',
				'color'      => '#d97706',
				'cta_text'   => '',
				'cta_url'    => '',
			),
			array(
				'demo_key'   => 'demo-q3-nextgen',
				'title'      => 'REST API Feeds & Multi-Site Milestone Sync',
				'content'    => 'Syndicate public product roadmaps and release changelogs across external documentation portals via cached REST endpoints.',
				'label'      => 'Q3 2027',
				'sort_date'  => '2027-07-10',
				'year_badge' => '2027',
				'status'     => 'planned',
				'icon'       => 'star',
				'color'      => '#7c3aed',
				'cta_text'   => '',
				'cta_url'    => '',
			),
		);

		$inserted = 0;
		$skipped  = 0;

		foreach ( $samples as $idx => $sample ) {
			$existing = get_posts(
				array(
					'post_type'      => Gawao_Timeline_CPT::POST_TYPE,
					'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_gawao_tl_demo_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'     => $sample['demo_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);

			if ( ! empty( $existing ) ) {
				$skipped++;
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => Gawao_Timeline_CPT::POST_TYPE,
					'post_title'   => $sample['title'],
					'post_content' => $sample['content'],
					'post_excerpt' => $sample['content'],
					'post_status'  => 'publish',
					'menu_order'   => ( $idx + 1 ) * 10,
				),
				true
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			update_post_meta( $post_id, '_gawao_tl_demo_key', $sample['demo_key'] );
			update_post_meta( $post_id, '_gawao_tl_label', $sample['label'] );
			update_post_meta( $post_id, '_gawao_tl_sort_date', $sample['sort_date'] );
			update_post_meta( $post_id, '_gawao_tl_year_badge', $sample['year_badge'] );
			update_post_meta( $post_id, '_gawao_tl_status', $sample['status'] );
			update_post_meta( $post_id, '_gawao_tl_icon', $sample['icon'] );
			update_post_meta( $post_id, '_gawao_tl_color', $sample['color'] );
			update_post_meta( $post_id, '_gawao_tl_cta_text', $sample['cta_text'] );
			update_post_meta( $post_id, '_gawao_tl_cta_url', $sample['cta_url'] );

			if ( $term_id > 0 ) {
				wp_set_object_terms( $post_id, array( $term_id ), Gawao_Timeline_CPT::TAXONOMY );
			}

			$inserted++;
		}

		return array(
			'inserted'   => $inserted,
			'skipped'    => $skipped,
			'group_slug' => $group_slug,
		);
	}
}
