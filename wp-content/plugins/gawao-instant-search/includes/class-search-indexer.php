<?php
/**
 * Gawao Instant Search — Zero-DB Static JSON Index Compiler (Polylang / WPML Aware)
 *
 * Compiles published posts, pages, and selected public CPTs into ultra-compact
 * per-language static JSON files inside `wp-content/uploads/gawao-search/`.
 * Visitors query static JSON directly with 0 MySQL queries and 0 admin-ajax hits.
 *
 * @package Gawao_Instant_Search
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Search_Indexer {

	/**
	 * Option key for plugin settings.
	 */
	const OPTION_SETTINGS = 'gawao_instant_search_settings';

	/**
	 * Option key for compiled index metadata & per-language file hashes.
	 */
	const OPTION_META = 'gawao_instant_search_index_meta';

	/**
	 * WP-Cron hook for debounced background rebuilds on large sites (>= 500 posts).
	 */
	const CRON_HOOK = 'gawao_instant_search_cron_rebuild';

	/**
	 * Whether a rebuild is queued for shutdown in the current PHP request.
	 *
	 * @var bool
	 */
	private static $shutdown_queued = false;

	/**
	 * Register post lifecycle & cron hooks.
	 */
	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'on_post_change' ), 20, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'on_post_deleted' ), 20, 1 );
		add_action( 'trashed_post', array( __CLASS__, 'on_post_deleted' ), 20, 1 );
		add_action( 'untrashed_post', array( __CLASS__, 'on_post_deleted' ), 20, 1 );
		add_action( self::CRON_HOOK, array( __CLASS__, 'rebuild_all' ) );
	}

	/**
	 * Return default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'enabled'             => '1',
			'post_types'          => array( 'post', 'page' ),
			'exclude_noindex'     => '1',
			'include_thumbnails'  => '1',
			'relative_urls'       => '1',
			'shortcut_ctrl_k'     => '1',
			'shortcut_slash'      => '1',
			'hijack_theme_search' => '1',
			'accent_color'        => '#1a73e8',
			'max_results'         => 12,
			'pinned_links'        => '',
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved    = get_option( self::OPTION_SETTINGS, array() );
		$defaults = self::get_default_settings();
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		$merged = wp_parse_args( $saved, $defaults );

		if ( ! is_array( $merged['post_types'] ) || empty( $merged['post_types'] ) ) {
			$merged['post_types'] = array( 'post', 'page' );
		} else {
			$merged['post_types'] = array_values( array_unique( array_map( 'sanitize_key', $merged['post_types'] ) ) );
		}

		$merged['max_results'] = max( 5, min( 30, absint( $merged['max_results'] ) ) );
		$color                 = sanitize_hex_color( (string) $merged['accent_color'] );
		$merged['accent_color'] = $color ? $color : '#1a73e8';

		return $merged;
	}

	/**
	 * Retrieve stored index build metadata.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_index_meta() {
		$meta = get_option( self::OPTION_META, array() );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		return wp_parse_args(
			$meta,
			array(
				'last_built'  => 0,
				'mode'        => 'single',
				'total_items' => 0,
				'total_bytes' => 0,
				'files'       => array(),
			)
		);
	}

	/**
	 * Return upload directory paths & URLs for `uploads/gawao-search/`.
	 *
	 * @return array{dir: string, url: string}
	 */
	public static function get_storage_location() {
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'gawao-search';
		$url     = trailingslashit( $uploads['baseurl'] ) . 'gawao-search';

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * Ensure `uploads/gawao-search/` exists with an `index.php` directory listing guard
	 * while keeping `.json` files publicly fetchable for static browser/CDN caching.
	 *
	 * @return string Absolute directory path.
	 */
	public static function ensure_index_dir() {
		$loc = self::get_storage_location();
		$dir = $loc['dir'];

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$guard = $dir . '/index.php';
		if ( is_dir( $dir ) && ! file_exists( $guard ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $guard, "<?php\n// Silence is golden.\n" );
		}

		return $dir;
	}

	/**
	 * Detect active languages and sharding mode (`polylang`, `wpml`, or `single`).
	 * Respects `gawao_pll_inactive_languages` if configured.
	 *
	 * @return array{mode: string, languages: string[], default: string}
	 */
	public static function get_language_config() {
		$inactive_raw = get_option( 'gawao_pll_inactive_languages', array() );
		$inactive     = array();
		if ( is_array( $inactive_raw ) ) {
			$inactive = array_map( 'sanitize_key', $inactive_raw );
		} elseif ( is_string( $inactive_raw ) && '' !== trim( $inactive_raw ) ) {
			$inactive = array_map( 'sanitize_key', array_filter( array_map( 'trim', explode( ',', $inactive_raw ) ) ) );
		}

		// 1. Polylang detection.
		if ( function_exists( 'pll_languages_list' ) ) {
			$pll_langs = pll_languages_list( array( 'fields' => 'slug' ) );
			if ( is_array( $pll_langs ) && ! empty( $pll_langs ) ) {
				$active = array();
				foreach ( $pll_langs as $slug ) {
					$clean = sanitize_key( (string) $slug );
					if ( '' !== $clean && ! in_array( $clean, $inactive, true ) ) {
						$active[] = $clean;
					}
				}
				if ( ! empty( $active ) ) {
					$def = function_exists( 'pll_default_language' ) ? sanitize_key( (string) pll_default_language( 'slug' ) ) : $active[0];
					if ( ! in_array( $def, $active, true ) ) {
						$def = $active[0];
					}
					return array(
						'mode'      => 'polylang',
						'languages' => array_values( array_unique( $active ) ),
						'default'   => $def,
					);
				}
			}
		}

		// 2. WPML detection.
		if ( has_filter( 'wpml_active_languages' ) ) {
			$wpml_langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			if ( is_array( $wpml_langs ) && ! empty( $wpml_langs ) ) {
				$active = array();
				foreach ( array_keys( $wpml_langs ) as $code ) {
					$clean = sanitize_key( (string) $code );
					if ( '' !== $clean && ! in_array( $clean, $inactive, true ) ) {
						$active[] = $clean;
					}
				}
				if ( ! empty( $active ) ) {
					$def = (string) apply_filters( 'wpml_default_language', $active[0] );
					$def = sanitize_key( $def );
					if ( ! in_array( $def, $active, true ) ) {
						$def = $active[0];
					}
					return array(
						'mode'      => 'wpml',
						'languages' => array_values( array_unique( $active ) ),
						'default'   => $def,
					);
				}
			}
		}

		// 3. Single-site / standard WordPress.
		return array(
			'mode'      => 'single',
			'languages' => array( 'default' ),
			'default'   => 'default',
		);
	}

	/**
	 * Resolve static JSON URL + cache-busting hash for the active visitor language.
	 * Builds the index once automatically if missing on disk.
	 *
	 * @return array{url: string, shard: string, ui_lang: string}
	 */
	public static function get_active_index_endpoint() {
		$lang_cfg = self::get_language_config();
		$loc      = self::get_storage_location();
		$meta     = self::get_index_meta();

		$shard = $lang_cfg['default'];
		if ( 'polylang' === $lang_cfg['mode'] && function_exists( 'pll_current_language' ) ) {
			$cur = sanitize_key( (string) pll_current_language( 'slug' ) );
			if ( '' !== $cur && in_array( $cur, $lang_cfg['languages'], true ) ) {
				$shard = $cur;
			}
		} elseif ( 'wpml' === $lang_cfg['mode'] && has_filter( 'wpml_current_language' ) ) {
			$cur = sanitize_key( (string) apply_filters( 'wpml_current_language', null ) );
			if ( '' !== $cur && in_array( $cur, $lang_cfg['languages'], true ) ) {
				$shard = $cur;
			}
		}

		$filename = 'default' === $shard ? 'index.json' : 'index-' . $shard . '.json';
		$filepath = trailingslashit( $loc['dir'] ) . $filename;

		if ( ! file_exists( $filepath ) ) {
			$meta = self::rebuild_all();
		}

		$hash = isset( $meta['files'][ $shard ]['hash'] )
			? (string) $meta['files'][ $shard ]['hash']
			: (string) ( $meta['last_built'] ? $meta['last_built'] : GAWAO_INSTANT_SEARCH_VERSION );

		$url     = trailingslashit( $loc['url'] ) . $filename . '?v=' . rawurlencode( $hash );
		$ui_lang = Gawao_Search_I18n::get_frontend_lang( 'default' === $shard ? '' : $shard );

		return array(
			'url'     => $url,
			'shard'   => $shard,
			'ui_lang' => $ui_lang,
		);
	}

	/**
	 * Estimate total published items across configured post types.
	 *
	 * @return int
	 */
	public static function estimate_published_count() {
		$settings = self::get_settings();
		$total    = 0;
		foreach ( $settings['post_types'] as $pt ) {
			if ( post_type_exists( $pt ) ) {
				$counts = wp_count_posts( $pt );
				if ( isset( $counts->publish ) ) {
					$total += (int) $counts->publish;
				}
			}
		}
		return $total;
	}

	/**
	 * Handle `save_post` and trigger debounced or shutdown rebuild.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function on_post_change( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}
		if ( in_array( $post->post_status, array( 'auto-draft', 'inherit' ), true ) ) {
			return;
		}

		$settings = self::get_settings();
		if ( ! in_array( $post->post_type, $settings['post_types'], true ) ) {
			return;
		}

		self::trigger_smart_rebuild();
	}

	/**
	 * Handle post trash / untrash / permanent delete.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_post_deleted( $post_id ) {
		$post_type = get_post_type( $post_id );
		if ( $post_type ) {
			$settings = self::get_settings();
			if ( ! in_array( $post_type, $settings['post_types'], true ) ) {
				return;
			}
		}
		self::trigger_smart_rebuild();
	}

	/**
	 * Rebuild at shutdown if `< 500` posts, or debounce via 30s single WP-Cron event.
	 */
	public static function trigger_smart_rebuild() {
		if ( self::estimate_published_count() < 500 ) {
			if ( ! self::$shutdown_queued ) {
				self::$shutdown_queued = true;
				add_action( 'shutdown', array( __CLASS__, 'rebuild_all' ) );
			}
		} else {
			self::schedule_rebuild( 30 );
		}
	}

	/**
	 * Schedule a debounced single WP-Cron rebuild event.
	 *
	 * @param int $delay_seconds Seconds from now.
	 */
	public static function schedule_rebuild( $delay_seconds = 30 ) {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time() + max( 1, (int) $delay_seconds ), self::CRON_HOOK );
		}
	}

	/**
	 * Compile all per-language static JSON index files in `uploads/gawao-search/`.
	 *
	 * @return array<string, mixed> Compiled index metadata.
	 */
	public static function rebuild_all() {
		$dir      = self::ensure_index_dir();
		$settings = self::get_settings();
		$lang_cfg = self::get_language_config();

		$valid_pts = array();
		foreach ( $settings['post_types'] as $pt ) {
			if ( post_type_exists( $pt ) && 'attachment' !== $pt ) {
				$valid_pts[] = $pt;
			}
		}
		if ( empty( $valid_pts ) ) {
			$valid_pts = array( 'post', 'page' );
		}

		// Initialize empty shard buckets for every active language.
		$buckets = array();
		foreach ( $lang_cfg['languages'] as $lang_key ) {
			$buckets[ $lang_key ] = array();
		}

		$exclude_noindex = '1' === (string) $settings['exclude_noindex'];
		$include_thumbs  = '1' === (string) $settings['include_thumbnails'];
		$relative_urls   = '1' === (string) $settings['relative_urls'];
		$home_origin     = self::get_home_origin();

		$pt_labels = array();
		foreach ( $valid_pts as $pt ) {
			$obj              = get_post_type_object( $pt );
			$pt_labels[ $pt ] = ( $obj && ! empty( $obj->labels->singular_name ) ) ? (string) $obj->labels->singular_name : ucfirst( $pt );
		}

		$batch_size = 250;
		$offset     = 0;

		while ( true ) {
			$query_args = array(
				'post_type'              => $valid_pts,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $batch_size,
				'offset'                 => $offset,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'suppress_filters'       => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
				'lang'                   => '',
			);

			$query = new WP_Query( $query_args );
			if ( empty( $query->posts ) ) {
				break;
			}

			foreach ( $query->posts as $post ) {
				if ( ! ( $post instanceof WP_Post ) ) {
					continue;
				}

				// Never index password-protected or non-published posts.
				if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
					continue;
				}

				if ( $exclude_noindex && self::is_post_noindex( $post->ID ) ) {
					continue;
				}

				if ( apply_filters( 'gawao_instant_search_exclude_post', false, $post ) ) {
					continue;
				}

				$shard = self::resolve_post_shard( $post->ID, $lang_cfg );
				if ( '' === $shard || ! isset( $buckets[ $shard ] ) ) {
					continue;
				}

				$item = self::build_post_entry( $post, $pt_labels, $include_thumbs, $relative_urls, $home_origin );
				if ( null !== $item ) {
					$buckets[ $shard ][] = $item;
				}
			}

			$fetched = count( $query->posts );
			$offset += $fetched;
			if ( $fetched < $batch_size ) {
				break;
			}
		}

		// Write each active shard JSON file and collect stats.
		$expected_files = array();
		$files_meta     = array();
		$total_items    = 0;
		$total_bytes    = 0;
		$now            = time();

		foreach ( $buckets as $shard => $items ) {
			$filename         = 'default' === $shard ? 'index.json' : 'index-' . $shard . '.json';
			$expected_files[] = $filename;
			$filepath         = trailingslashit( $dir ) . $filename;

			$json = wp_json_encode( $items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			if ( false === $json ) {
				$json = '[]';
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $filepath, $json );

			$bytes       = strlen( $json );
			$count       = count( $items );
			$hash        = substr( md5( $json ), 0, 10 );
			$total_items += $count;
			$total_bytes += $bytes;

			$files_meta[ $shard ] = array(
				'file'    => $filename,
				'count'   => $count,
				'bytes'   => $bytes,
				'hash'    => $hash,
				'updated' => $now,
			);
		}

		// Clean up obsolete `index*.json` shards via `wp_delete_file()`.
		$existing_jsons = glob( trailingslashit( $dir ) . 'index*.json' );
		if ( is_array( $existing_jsons ) ) {
			foreach ( $existing_jsons as $old_path ) {
				$base = basename( $old_path );
				if ( ! in_array( $base, $expected_files, true ) ) {
					wp_delete_file( $old_path );
				}
			}
		}

		$meta = array(
			'last_built'  => $now,
			'mode'        => $lang_cfg['mode'],
			'total_items' => $total_items,
			'total_bytes' => $total_bytes,
			'files'       => $files_meta,
		);

		update_option( self::OPTION_META, $meta, false );

		return $meta;
	}

	/**
	 * Determine which language shard a post belongs to.
	 *
	 * @param int                  $post_id  Post ID.
	 * @param array<string, mixed> $lang_cfg Language configuration from `get_language_config()`.
	 * @return string Shard key or empty string if post is in an inactive language.
	 */
	private static function resolve_post_shard( $post_id, $lang_cfg ) {
		if ( 'polylang' === $lang_cfg['mode'] && function_exists( 'pll_get_post_language' ) ) {
			$slug = sanitize_key( (string) pll_get_post_language( $post_id, 'slug' ) );
			if ( '' === $slug ) {
				$slug = $lang_cfg['default'];
			}
			return in_array( $slug, $lang_cfg['languages'], true ) ? $slug : '';
		}

		if ( 'wpml' === $lang_cfg['mode'] && has_filter( 'wpml_post_language_details' ) ) {
			$details = apply_filters( 'wpml_post_language_details', null, $post_id );
			$slug    = ( is_array( $details ) && ! empty( $details['language_code'] ) )
				? sanitize_key( (string) $details['language_code'] )
				: $lang_cfg['default'];
			return in_array( $slug, $lang_cfg['languages'], true ) ? $slug : '';
		}

		return 'default';
	}

	/**
	 * Check whether a post is marked `noindex` in Rank Math, Yoast SEO, SEOPress, or The SEO Framework.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private static function is_post_noindex( $post_id ) {
		// Rank Math (`rank_math_robots` array or serialized string).
		$rm_robots = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $rm_robots ) && in_array( 'noindex', $rm_robots, true ) ) {
			return true;
		}
		if ( is_string( $rm_robots ) && '' !== $rm_robots && false !== strpos( $rm_robots, 'noindex' ) ) {
			return true;
		}

		// Yoast SEO (`_yoast_wpseo_meta-robots-noindex` == '1').
		if ( '1' === (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return true;
		}

		// SEOPress (`_seopress_robots_index` == 'yes').
		if ( 'yes' === (string) get_post_meta( $post_id, '_seopress_robots_index', true ) ) {
			return true;
		}

		// The SEO Framework (`_genesis_noindex` == '1').
		if ( '1' === (string) get_post_meta( $post_id, '_genesis_noindex', true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Build a single ultra-compact index item (`t`, `u`, `e`, `c`, `k`, `i`, `d`).
	 *
	 * @param WP_Post               $post           Post object.
	 * @param array<string, string> $pt_labels      Singular labels by post type.
	 * @param bool                  $include_thumbs Whether to include small thumbnail URL.
	 * @param bool                  $relative_urls  Whether to strip local origin from URLs.
	 * @param string                $home_origin    Scheme + host (+ port) of `home_url()`.
	 * @return array<string, string>|null
	 */
	private static function build_post_entry( $post, $pt_labels, $include_thumbs, $relative_urls, $home_origin ) {
		$title = self::clean_plain_text( $post->post_title );
		if ( '' === $title ) {
			return null;
		}

		$permalink = get_permalink( $post );
		if ( ! is_string( $permalink ) || '' === $permalink ) {
			return null;
		}
		if ( $relative_urls && '' !== $home_origin && 0 === strpos( $permalink, $home_origin ) ) {
			$rel       = substr( $permalink, strlen( $home_origin ) );
			$permalink = '' !== $rel ? $rel : '/';
		}

		// Primary category or post-type badge (`c`).
		$badge = isset( $pt_labels[ $post->post_type ] ) ? $pt_labels[ $post->post_type ] : ucfirst( $post->post_type );
		if ( 'post' === $post->post_type ) {
			$cats = get_the_category( $post->ID );
			if ( is_array( $cats ) && ! empty( $cats ) && ! is_wp_error( $cats ) ) {
				$primary_cat = $cats[0];
				$rm_primary  = (int) get_post_meta( $post->ID, 'rank_math_primary_category', true );
				if ( ! $rm_primary ) {
					$rm_primary = (int) get_post_meta( $post->ID, '_yoast_wpseo_primary_category', true );
				}
				if ( $rm_primary > 0 ) {
					foreach ( $cats as $cat_obj ) {
						if ( (int) $cat_obj->term_id === $rm_primary ) {
							$primary_cat = $cat_obj;
							break;
						}
					}
				}
				$badge = self::clean_plain_text( $primary_cat->name );
			}
		}

		// Extract headings (`h2`, `h3`) for rich keyword & summary indexing.
		$headings = self::extract_headings_text( (string) $post->post_content );

		// Clean 130-char summary (`e`).
		$raw_summary = '' !== trim( (string) $post->post_excerpt )
			? (string) $post->post_excerpt
			: ( '' !== $headings ? $headings . ' — ' . (string) $post->post_content : (string) $post->post_content );
		$summary     = self::truncate_utf8( self::clean_plain_text( strip_shortcodes( $raw_summary ) ), 130 );

		// Tags, section headings & focus keywords (`k`).
		$kw_parts = array();
		$tags     = get_the_tags( $post->ID );
		if ( is_array( $tags ) && ! empty( $tags ) && ! is_wp_error( $tags ) ) {
			foreach ( $tags as $tag_obj ) {
				$kw_parts[] = self::clean_plain_text( $tag_obj->name );
			}
		}
		$focus_kw = (string) get_post_meta( $post->ID, 'rank_math_focus_keyword', true );
		if ( '' === $focus_kw ) {
			$focus_kw = (string) get_post_meta( $post->ID, '_yoast_wpseo_focuskw', true );
		}
		if ( '' !== trim( $focus_kw ) ) {
			$kw_parts[] = self::clean_plain_text( $focus_kw );
		}
		if ( '' !== $headings ) {
			$kw_parts[] = self::truncate_utf8( $headings, 90 );
		}
		$keywords = self::truncate_utf8( implode( ' ', array_unique( array_filter( $kw_parts ) ) ), 140 );

		$entry = array(
			't' => $title,
			'u' => $permalink,
			'e' => $summary,
			'c' => $badge,
			'd' => substr( (string) $post->post_date, 0, 10 ),
		);

		if ( '' !== $keywords ) {
			$entry['k'] = $keywords;
		}

		if ( $include_thumbs ) {
			$thumb_url = get_the_post_thumbnail_url( $post->ID, 'thumbnail' );
			if ( is_string( $thumb_url ) && '' !== $thumb_url ) {
				if ( $relative_urls && '' !== $home_origin && 0 === strpos( $thumb_url, $home_origin ) ) {
					$thumb_url = substr( $thumb_url, strlen( $home_origin ) );
				}
				$entry['i'] = $thumb_url;
			}
		}

		return $entry;
	}

	/**
	 * Extract clean H2/H3 text from post HTML content.
	 *
	 * @param string $html Raw post content.
	 * @return string
	 */
	private static function extract_headings_text( $html ) {
		if ( '' === $html || false === stripos( $html, '<h' ) ) {
			return '';
		}
		if ( ! preg_match_all( '/<h[23][^>]*>(.*?)<\/h[23]>/isu', $html, $matches ) || empty( $matches[1] ) ) {
			return '';
		}
		$items = array();
		foreach ( array_slice( $matches[1], 0, 6 ) as $raw_h ) {
			$clean = self::clean_plain_text( $raw_h );
			if ( '' !== $clean ) {
				$items[] = $clean;
			}
		}
		return implode( ' · ', $items );
	}

	/**
	 * Strip HTML tags, decode entities, and collapse whitespace to a single space.
	 *
	 * @param string $text Raw text or HTML.
	 * @return string
	 */
	private static function clean_plain_text( $text ) {
		$stripped = wp_strip_all_tags( (string) $text, true );
		$decoded  = html_entity_decode( $stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$compact  = preg_replace( '/\s+/u', ' ', $decoded );
		return trim( is_string( $compact ) ? $compact : $decoded );
	}

	/**
	 * Truncate UTF-8 text cleanly without splitting multi-byte characters.
	 *
	 * @param string $text   Plain UTF-8 string.
	 * @param int    $length Maximum character count.
	 * @return string
	 */
	private static function truncate_utf8( $text, $length ) {
		if ( '' === $text ) {
			return '';
		}
		if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
			if ( mb_strlen( $text, 'UTF-8' ) <= $length ) {
				return $text;
			}
			return rtrim( mb_substr( $text, 0, $length, 'UTF-8' ) ) . '…';
		}
		if ( strlen( $text ) <= $length ) {
			return $text;
		}
		return rtrim( substr( $text, 0, $length ) ) . '…';
	}

	/**
	 * Parse Admin-Configured Pinned Quick Links (`Label | URL | Badge | optional_lang`).
	 *
	 * @param string $active_lang Optional 2-letter active language filter.
	 * @return array<int, array{t: string, u: string, c: string}>
	 */
	public static function get_pinned_links( $active_lang = '' ) {
		$settings = self::get_settings();
		$raw      = trim( (string) $settings['pinned_links'] );
		if ( '' === $raw ) {
			return array();
		}

		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		if ( ! is_array( $lines ) ) {
			return array();
		}

		$lang_prefix = '' !== $active_lang ? strtolower( substr( $active_lang, 0, 2 ) ) : '';
		$links       = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line || 0 === strpos( $line, '#' ) ) {
				continue;
			}
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
				continue;
			}
			if ( isset( $parts[3] ) && '' !== $parts[3] && '' !== $lang_prefix ) {
				if ( strtolower( substr( $parts[3], 0, 2 ) ) !== $lang_prefix ) {
					continue;
				}
			}

			$url = $parts[1];
			if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
				$clean_url = esc_url_raw( home_url( $url ) );
			} else {
				$clean_url = esc_url_raw( $url );
			}
			if ( '' === $clean_url ) {
				continue;
			}

			$links[] = array(
				't' => sanitize_text_field( $parts[0] ),
				'u' => $clean_url,
				'c' => isset( $parts[2] ) && '' !== $parts[2] ? sanitize_text_field( $parts[2] ) : 'Quick Link',
			);
		}

		return array_slice( $links, 0, 12 );
	}

	/**
	 * Return `scheme://host[:port]` origin of `home_url()` for compact relative URL stripping.
	 *
	 * @return string
	 */
	private static function get_home_origin() {
		$parsed = wp_parse_url( home_url() );
		if ( ! is_array( $parsed ) || empty( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return '';
		}
		$origin = $parsed['scheme'] . '://' . $parsed['host'];
		if ( ! empty( $parsed['port'] ) ) {
			$origin .= ':' . (int) $parsed['port'];
		}
		return $origin;
	}
}
