<?php
/**
 * Gawao Link Page — 4 Modern Frontend Views (`grid`, `cards`, `list`, `[gawao_bio]`)
 * + Legacy `[wp_links_page]` / `[wp_links_page_free]` Compatibility.
 *
 * Zero jQuery, zero GIF bloat, conditional asset enqueue ONLY when shortcode renders,
 * Dark Mode (`.dark` & `prefers-color-scheme: dark`), and instant client-side Search + Filter.
 *
 * @package Gawao_Link_Page
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Link_Frontend {

	const SETTINGS_OPTION = 'gawao_link_page_settings';

	/**
	 * Initialize hooks and shortcodes.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_shortcode( 'gawao_links', array( __CLASS__, 'render_links_shortcode' ) );
		add_shortcode( 'gawao_bio', array( __CLASS__, 'render_bio_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'maybe_register_legacy_shortcodes' ), 25 );
	}

	/**
	 * Retrieve merged plugin & Bio Page settings with sensible defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved = get_option( self::SETTINGS_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$site_name = get_bloginfo( 'name' );
		$site_desc = get_bloginfo( 'description' );

		$defaults = array(
			'use_pretty_redirects' => '1',
			'legacy_shortcodes'    => '1',
			'bio_name'             => '' !== $site_name ? $site_name : 'Gawao',
			'bio_tagline'          => $site_desc,
			'bio_avatar'           => '',
			'bio_verified'         => '1',
			'bio_theme'            => 'auto', // auto | light | dark
			'bio_accent'           => '#1a73e8',
			'bio_button_style'     => 'rounded', // rounded | pill
			'bio_show_featured'    => '1',
			'bio_show_categories'  => '1',
			'bio_show_icons'       => '1',
			'bio_limit'            => 50,
			'socials'              => array(
				'website'   => '',
				'facebook'  => '',
				'youtube'   => '',
				'tiktok'    => '',
				'instagram' => '',
				'x'         => '',
				'line'      => '',
				'github'    => '',
			),
		);

		$merged            = array_merge( $defaults, $saved );
		$merged['socials'] = array_merge(
			$defaults['socials'],
			( isset( $saved['socials'] ) && is_array( $saved['socials'] ) ) ? $saved['socials'] : array()
		);

		return $merged;
	}

	/**
	 * Register frontend CSS & Vanilla JS (NOT enqueued until a shortcode actually renders!).
	 */
	public static function register_assets() {
		wp_register_style(
			'gawao-links-front',
			GAWAO_LINK_PAGE_URL . 'assets/links-front.css',
			array(),
			GAWAO_LINK_PAGE_VERSION
		);

		wp_register_script(
			'gawao-links-front',
			GAWAO_LINK_PAGE_URL . 'assets/links-front.js',
			array(),
			GAWAO_LINK_PAGE_VERSION,
			true
		);

		wp_localize_script(
			'gawao-links-front',
			'GawaoLinksFront',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gawao_link_click' ),
			)
		);
	}

	/**
	 * Enqueue frontend assets on-demand inside shortcode callbacks.
	 */
	private static function enqueue_now() {
		wp_enqueue_style( 'gawao-links-front' );
		wp_enqueue_script( 'gawao-links-front' );
	}

	/**
	 * Register `[wp_links_page]` and `[wp_links_page_free]` legacy compatibility shortcodes
	 * when enabled (default: ON) and the legacy plugin is inactive.
	 */
	public static function maybe_register_legacy_shortcodes() {
		$settings = self::get_settings();
		if ( '1' !== (string) $settings['legacy_shortcodes'] ) {
			return;
		}

		if ( ! shortcode_exists( 'wp_links_page' ) ) {
			add_shortcode( 'wp_links_page', array( __CLASS__, 'render_legacy_wplp_shortcode' ) );
		}
		if ( ! shortcode_exists( 'wp_links_page_free' ) ) {
			add_shortcode( 'wp_links_page_free', array( __CLASS__, 'render_legacy_wplp_shortcode' ) );
		}
	}

	/**
	 * Bridge legacy `[wp_links_page display="grid|list" cols="3" ids="..."]` attributes to `[gawao_links]`.
	 *
	 * @param array<string, mixed>|string $atts Legacy shortcode attributes.
	 * @return string
	 */
	public static function render_legacy_wplp_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'     => '',
				'type'    => '',
				'display' => 'grid',
				'cols'    => '3',
				'orderby' => 'menu_order',
				'order'   => 'ASC',
			),
			$atts,
			'wp_links_page'
		);

		$layout = '' !== $atts['type'] ? strtolower( $atts['type'] ) : strtolower( $atts['display'] );
		if ( ! in_array( $layout, array( 'grid', 'list', 'cards' ), true ) ) {
			$layout = 'grid';
		}

		// Map legacy `wplp_link` IDs to migrated `gawao_link` IDs if `ids` was specified.
		$mapped_ids = '';
		if ( '' !== trim( (string) $atts['ids'] ) ) {
			$raw_ids = array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) );
			$new_ids = array();
			foreach ( $raw_ids as $old_id ) {
				$post = get_post( $old_id );
				if ( $post instanceof WP_Post && Gawao_Link_CPT::POST_TYPE === $post->post_type ) {
					$new_ids[] = $old_id;
					continue;
				}
				$found = get_posts(
					array(
						'post_type'      => Gawao_Link_CPT::POST_TYPE,
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'meta_key'       => '_gawao_migrated_from_wplp_id',
						'meta_value'     => (string) $old_id,
					)
				);
				if ( ! empty( $found[0] ) ) {
					$new_ids[] = (int) $found[0];
				}
			}
			if ( ! empty( $new_ids ) ) {
				$mapped_ids = implode( ',', $new_ids );
			}
		}

		$rendered = self::render_links_shortcode(
			array(
				'layout'  => $layout,
				'columns' => (string) max( 1, min( 4, absint( $atts['cols'] ) ? absint( $atts['cols'] ) : 3 ) ),
				'ids'     => $mapped_ids,
				'search'  => 'no',
				'filter'  => 'no',
				'limit'   => '100',
				'orderby' => 'ID' === strtoupper( $atts['orderby'] ) ? 'date' : 'menu_order',
			)
		);

		// Zero-downtime fallback if admin deactivated WP Links Page before clicking 1-Click Migration.
		if ( false !== strpos( $rendered, 'gawao-links-empty' ) ) {
			$fallback = self::render_unmigrated_wplp_fallback( $layout, max( 1, min( 4, absint( $atts['cols'] ) ? absint( $atts['cols'] ) : 3 ) ), (string) $atts['ids'] );
			if ( '' !== $fallback ) {
				return $fallback;
			}
		}

		return $rendered;
	}

	/**
	 * Zero-downtime fallback renderer reading legacy `wplp_link` rows directly if migration hasn't run yet.
	 *
	 * @param string $layout  Layout (`grid`, `cards`, `list`).
	 * @param int    $columns Grid columns.
	 * @param string $ids_csv Optional CSV of legacy post IDs.
	 * @return string
	 */
	private static function render_unmigrated_wplp_fallback( $layout, $columns, $ids_csv = '' ) {
		global $wpdb;

		$id_filter_sql = '';
		if ( '' !== trim( $ids_csv ) ) {
			$clean_ids = array_filter( array_map( 'absint', explode( ',', $ids_csv ) ) );
			if ( ! empty( $clean_ids ) ) {
				$id_filter_sql = ' AND ID IN (' . implode( ',', $clean_ids ) . ')';
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'wplp_link' AND post_status = 'publish'{$id_filter_sql} ORDER BY menu_order ASC, ID DESC LIMIT 100" );
		if ( empty( $rows ) ) {
			return '';
		}

		self::enqueue_now();

		$items = array();
		foreach ( $rows as $row ) {
			$oid     = (int) $row->ID;
			$raw_url = trim( (string) $row->post_title );
			if ( '' !== $raw_url && ! preg_match( '#^https?://#i', $raw_url ) ) {
				$raw_url = 'https://' . ltrim( $raw_url, '/' );
			}
			$url = esc_url_raw( $raw_url, array( 'http', 'https' ) );
			if ( '' === $url ) {
				continue;
			}
			$parsed  = wp_parse_url( $url );
			$domain  = ! empty( $parsed['host'] ) ? preg_replace( '/^www\./i', '', strtolower( $parsed['host'] ) ) : '';
			$display = trim( (string) get_post_meta( $oid, 'wplp_display', true ) );
			$thumb   = (int) get_post_meta( $oid, '_thumbnail_id', true );
			$img     = $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '';

			$items[] = array(
				'id'            => $oid,
				'title'         => '' !== $display ? $display : ( '' !== $domain ? ucfirst( $domain ) : $url ),
				'href'          => $url,
				'raw_url'       => $url,
				'via_shortlink' => true, // Skip gawao_link beacon for unmigrated wplp_link IDs.
				'click_sig'     => '',
				'domain'        => $domain,
				'desc'          => trim( wp_strip_all_tags( (string) $row->post_content ) ),
				'image'         => $img,
				'favicon'       => '' !== $domain ? 'https://www.google.com/s2/favicons?domain=' . rawurlencode( $domain ) . '&sz=64' : '',
				'badge'         => '',
				'cta'           => Gawao_Link_I18n::t( 'default_cta' ),
				'rel'           => 'noopener noreferrer',
				'new_tab'       => true,
				'featured'      => false,
				'clicks'        => 0,
				'cat_slugs'     => array(),
				'cat_labels'    => array(),
			);
		}

		if ( empty( $items ) ) {
			return '';
		}

		$out = '<div class="gawao-links-wrap" data-gawao-links data-layout="' . esc_attr( $layout ) . '">';
		$out .= '<div class="glp-items glp-layout-' . esc_attr( $layout ) . ' glp-cols-' . esc_attr( (string) $columns ) . '">';
		foreach ( $items as $item ) {
			$out .= self::render_single_item( $item, $layout );
		}
		$out .= '</div></div>';

		return $out;
	}

	/**
	 * Query and normalize `gawao_link` items for frontend rendering.
	 *
	 * @param array<string, mixed> $args Query options (`category`, `ids`, `limit`, `orderby`, `featured_first`).
	 * @return array{items:array<int,array<string,mixed>>,categories:array<string,string>}
	 */
	private static function query_link_items( $args ) {
		$limit   = isset( $args['limit'] ) ? max( 1, min( 500, (int) $args['limit'] ) ) : 50;
		$orderby = isset( $args['orderby'] ) ? strtolower( (string) $args['orderby'] ) : 'menu_order';
		$cat_raw = isset( $args['category'] ) ? trim( (string) $args['category'] ) : '';
		$ids_raw = isset( $args['ids'] ) ? trim( (string) $args['ids'] ) : '';

		$query_args = array(
			'post_type'      => Gawao_Link_CPT::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
		);

		if ( 'date' === $orderby ) {
			$query_args['orderby'] = 'date';
			$query_args['order']   = 'DESC';
		} elseif ( 'title' === $orderby ) {
			$query_args['orderby'] = 'title';
			$query_args['order']   = 'ASC';
		} else {
			$query_args['orderby'] = array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			);
		}

		if ( '' !== $cat_raw ) {
			$slugs   = array_filter( array_map( 'sanitize_title', explode( ',', $cat_raw ) ) );
			$cat_ids = array_filter( array_map( 'absint', explode( ',', $cat_raw ) ) );

			if ( ! empty( $cat_ids ) && count( $cat_ids ) === count( explode( ',', $cat_raw ) ) ) {
				$query_args['tax_query'] = array(
					array(
						'taxonomy' => Gawao_Link_CPT::TAXONOMY,
						'field'    => 'term_id',
						'terms'    => $cat_ids,
					),
				);
			} elseif ( ! empty( $slugs ) ) {
				$query_args['tax_query'] = array(
					array(
						'taxonomy' => Gawao_Link_CPT::TAXONOMY,
						'field'    => 'slug',
						'terms'    => $slugs,
					),
				);
			}
		}

		if ( '' !== $ids_raw ) {
			$id_list = array_filter( array_map( 'absint', explode( ',', $ids_raw ) ) );
			if ( ! empty( $id_list ) ) {
				$query_args['post__in'] = $id_list;
				$query_args['orderby']  = 'post__in';
			}
		}

		$posts    = get_posts( $query_args );
		$settings = self::get_settings();
		$use_go   = '1' === (string) $settings['use_pretty_redirects'];

		$items      = array();
		$categories = array();

		foreach ( $posts as $post ) {
			$pid  = (int) $post->ID;
			$meta = Gawao_Link_CPT::get_link_meta( $pid );
			if ( '' === $meta['url'] ) {
				continue;
			}

			$parsed = wp_parse_url( '' !== $meta['screenshot_target'] ? $meta['screenshot_target'] : $meta['url'] );
			$domain = ! empty( $parsed['host'] ) ? preg_replace( '/^www\./i', '', strtolower( $parsed['host'] ) ) : '';

			$favicon = $meta['favicon'];
			if ( '' === $favicon && '' !== $domain ) {
				$favicon = 'https://www.google.com/s2/favicons?domain=' . rawurlencode( $domain ) . '&sz=64';
			}

			$terms      = get_the_terms( $pid, Gawao_Link_CPT::TAXONOMY );
			$cat_slugs  = array();
			$cat_labels = array();
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$cat_slugs[]               = $term->slug;
					$cat_labels[]              = $term->name;
					$categories[ $term->slug ] = $term->name;
				}
			}

			$via_shortlink = ( $use_go && '' !== $meta['slug'] );
			$href          = $via_shortlink ? Gawao_Link_Tracker::get_shortlink_url( $meta['slug'] ) : $meta['url'];

			$rel_tokens = $meta['rel'];
			if ( '1' === $meta['new_tab'] ) {
				$rel_tokens[] = 'noopener';
				$rel_tokens[] = 'noreferrer';
			}
			$rel_attr = implode( ' ', array_unique( array_filter( $rel_tokens ) ) );

			$items[] = array(
				'id'            => $pid,
				'title'         => '' !== $post->post_title ? $post->post_title : $domain,
				'href'          => $href,
				'raw_url'       => $meta['url'],
				'via_shortlink' => $via_shortlink,
				'click_sig'     => Gawao_Link_Tracker::get_click_signature( $pid ),
				'domain'        => $domain,
				'desc'          => $meta['desc'],
				'image'         => $meta['image'],
				'favicon'       => $favicon,
				'badge'         => $meta['badge'],
				'cta'           => '' !== $meta['cta'] ? $meta['cta'] : Gawao_Link_I18n::t( 'default_cta' ),
				'rel'           => $rel_attr,
				'new_tab'       => '1' === $meta['new_tab'],
				'featured'      => '1' === $meta['featured'],
				'clicks'        => (int) get_post_meta( $pid, '_gawao_link_clicks_total', true ),
				'cat_slugs'     => $cat_slugs,
				'cat_labels'    => $cat_labels,
			);
		}

		if ( 'clicks' === $orderby ) {
			usort(
				$items,
				function ( $a, $b ) {
					if ( $b['clicks'] !== $a['clicks'] ) {
						return $b['clicks'] - $a['clicks'];
					}
					return (int) $b['featured'] - (int) $a['featured'];
				}
			);
		} elseif ( ! empty( $args['featured_first'] ) ) {
			usort(
				$items,
				function ( $a, $b ) {
					if ( $a['featured'] !== $b['featured'] ) {
						return $a['featured'] ? -1 : 1;
					}
					return 0;
				}
			);
		}

		return array(
			'items'      => $items,
			'categories' => $categories,
		);
	}

	/**
	 * Render `[gawao_links]` shortcode (`grid`, `cards`, or `list` layout + instant search & category filter).
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_links_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'layout'   => 'grid',
				'columns'  => '3',
				'category' => '',
				'ids'      => '',
				'search'   => 'yes',
				'filter'   => 'yes',
				'limit'    => '50',
				'orderby'  => 'menu_order',
			),
			$atts,
			'gawao_links'
		);

		self::enqueue_now();

		$layout = strtolower( trim( (string) $atts['layout'] ) );
		if ( ! in_array( $layout, array( 'grid', 'list', 'cards' ), true ) ) {
			$layout = 'grid';
		}

		$columns     = max( 1, min( 4, absint( $atts['columns'] ) ? absint( $atts['columns'] ) : 3 ) );
		$show_search = in_array( strtolower( (string) $atts['search'] ), array( 'yes', 'true', '1' ), true );
		$show_filter = in_array( strtolower( (string) $atts['filter'] ), array( 'yes', 'true', '1' ), true );

		$data       = self::query_link_items(
			array(
				'category'       => $atts['category'],
				'ids'            => $atts['ids'],
				'limit'          => absint( $atts['limit'] ) ? absint( $atts['limit'] ) : 50,
				'orderby'        => $atts['orderby'],
				'featured_first' => true,
			)
		);
		$items      = $data['items'];
		$categories = $data['categories'];

		if ( empty( $items ) ) {
			return '<div class="gawao-links-empty">' . esc_html( Gawao_Link_I18n::t( 'no_results' ) ) . '</div>';
		}

		ob_start();
		?>
		<div class="gawao-links-wrap" data-gawao-links data-layout="<?php echo esc_attr( $layout ); ?>">
			<?php if ( $show_search || ( $show_filter && count( $categories ) > 1 ) ) : ?>
				<div class="glp-toolbar">
					<?php if ( $show_search ) : ?>
						<div class="glp-search-box">
							<svg class="glp-search-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
								<circle cx="11" cy="11" r="7"></circle>
								<line x1="20" y1="20" x2="16.2" y2="16.2"></line>
							</svg>
							<input
								type="search"
								class="glp-search-input"
								data-glp-search
								placeholder="<?php echo esc_attr( Gawao_Link_I18n::t( 'search_placeholder' ) ); ?>"
								aria-label="<?php echo esc_attr( Gawao_Link_I18n::t( 'search_placeholder' ) ); ?>"
							/>
						</div>
					<?php endif; ?>

					<?php if ( $show_filter && count( $categories ) > 1 ) : ?>
						<div class="glp-filter-pills" role="tablist">
							<button type="button" class="glp-pill is-active" data-glp-cat="all">
								<?php echo esc_html( Gawao_Link_I18n::t( 'filter_all' ) ); ?>
							</button>
							<?php foreach ( $categories as $cat_slug => $cat_name ) : ?>
								<button type="button" class="glp-pill" data-glp-cat="<?php echo esc_attr( $cat_slug ); ?>">
									<?php echo esc_html( $cat_name ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="glp-items glp-layout-<?php echo esc_attr( $layout ); ?> glp-cols-<?php echo esc_attr( (string) $columns ); ?>">
				<?php foreach ( $items as $item ) : ?>
					<?php echo self::render_single_item( $item, $layout ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>

			<div class="glp-no-match" data-glp-empty hidden>
				<?php echo esc_html( Gawao_Link_I18n::t( 'no_results' ) ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render a single link card/row for `grid`, `cards`, or `list` layout.
	 *
	 * @param array<string, mixed> $item   Normalized link item.
	 * @param string               $layout Layout (`grid`, `cards`, `list`).
	 * @return string Escaped HTML.
	 */
	private static function render_single_item( $item, $layout ) {
		$search_blob = strtolower(
			implode(
				' ',
				array(
					$item['title'],
					$item['desc'],
					$item['domain'],
					$item['badge'],
					implode( ' ', $item['cat_labels'] ),
				)
			)
		);
		$cats_attr   = implode( ',', $item['cat_slugs'] );
		$target_attr = $item['new_tab'] ? ' target="_blank"' : '';
		$rel_attr    = '' !== $item['rel'] ? ' rel="' . esc_attr( $item['rel'] ) . '"' : '';

		// Only fire JS beacon if link does NOT already route through `/go/<slug>` redirect counter.
		$beacon_attrs = $item['via_shortlink']
			? ''
			: ' data-glp-track="' . esc_attr( (string) $item['id'] ) . '" data-glp-sig="' . esc_attr( $item['click_sig'] ) . '"';

		ob_start();
		?>
		<article
			class="glp-card<?php echo $item['featured'] ? ' is-featured' : ''; ?>"
			data-glp-item
			data-cats="<?php echo esc_attr( $cats_attr ); ?>"
			data-search="<?php echo esc_attr( $search_blob ); ?>"
		>
			<a class="glp-card-link" href="<?php echo esc_url( $item['href'] ); ?>"<?php echo $target_attr . $rel_attr . $beacon_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<?php if ( 'grid' === $layout ) : ?>
					<div class="glp-card-thumb">
						<?php if ( '' !== $item['image'] ) : ?>
							<img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" decoding="async" />
						<?php else : ?>
							<div class="glp-thumb-fallback">
								<?php if ( '' !== $item['favicon'] ) : ?>
									<img src="<?php echo esc_url( $item['favicon'] ); ?>" alt="" width="36" height="36" loading="lazy" />
								<?php endif; ?>
								<span><?php echo esc_html( $item['domain'] ); ?></span>
							</div>
						<?php endif; ?>

						<?php if ( '' !== $item['badge'] ) : ?>
							<span class="glp-badge"><?php echo esc_html( $item['badge'] ); ?></span>
						<?php elseif ( $item['featured'] ) : ?>
							<span class="glp-badge is-featured">★ <?php echo esc_html( Gawao_Link_I18n::t( 'featured_label' ) ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="glp-card-body">
					<div class="glp-card-head">
						<?php if ( 'list' === $layout && '' !== $item['image'] ) : ?>
							<img class="glp-list-thumb" src="<?php echo esc_url( $item['image'] ); ?>" alt="" loading="lazy" decoding="async" />
						<?php elseif ( '' !== $item['favicon'] ) : ?>
							<span class="glp-icon-box">
								<img src="<?php echo esc_url( $item['favicon'] ); ?>" alt="" width="24" height="24" loading="lazy" />
							</span>
						<?php endif; ?>

						<div class="glp-title-wrap">
							<h3 class="glp-card-title">
								<?php echo esc_html( $item['title'] ); ?>
							</h3>
							<?php if ( '' !== $item['domain'] ) : ?>
								<span class="glp-card-domain"><?php echo esc_html( $item['domain'] ); ?></span>
							<?php endif; ?>
						</div>

						<?php if ( 'grid' !== $layout && ( '' !== $item['badge'] || $item['featured'] ) ) : ?>
							<span class="glp-badge-inline<?php echo '' === $item['badge'] ? ' is-featured' : ''; ?>">
								<?php echo esc_html( '' !== $item['badge'] ? $item['badge'] : '★ ' . Gawao_Link_I18n::t( 'featured_label' ) ); ?>
							</span>
						<?php endif; ?>
					</div>

					<?php if ( '' !== $item['desc'] ) : ?>
						<p class="glp-card-desc"><?php echo esc_html( $item['desc'] ); ?></p>
					<?php endif; ?>

					<div class="glp-card-foot">
						<?php if ( ! empty( $item['cat_labels'] ) ) : ?>
							<span class="glp-cat-tag"><?php echo esc_html( $item['cat_labels'][0] ); ?></span>
						<?php else : ?>
							<span></span>
						<?php endif; ?>
						<span class="glp-cta-label">
							<?php echo esc_html( $item['cta'] ); ?>
							<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
								<path d="M7 17L17 7M9 7h8v8"></path>
							</svg>
						</span>
					</div>
				</div>
			</a>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render `[gawao_bio]` — Dedicated Link-in-Bio (Linktree-style) mobile-first hub.
	 *
	 * @param array<string, mixed>|string $atts Optional overrides (`category`, `theme`, `search`).
	 * @return string
	 */
	public static function render_bio_shortcode( $atts ) {
		$settings = self::get_settings();
		$atts     = shortcode_atts(
			array(
				'category' => '',
				'theme'    => $settings['bio_theme'],
				'search'   => 'no',
				'limit'    => (string) $settings['bio_limit'],
			),
			$atts,
			'gawao_bio'
		);

		self::enqueue_now();

		$theme = strtolower( (string) $atts['theme'] );
		if ( ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$theme = 'auto';
		}

		$accent = sanitize_hex_color( (string) $settings['bio_accent'] );
		if ( ! $accent ) {
			$accent = '#1a73e8';
		}

		$btn_style = ( 'pill' === $settings['bio_button_style'] ) ? 'is-pill' : 'is-rounded';
		$show_icons = '1' === (string) $settings['bio_show_icons'];
		$show_cats  = '1' === (string) $settings['bio_show_categories'];
		$show_feat  = '1' === (string) $settings['bio_show_featured'];
		$show_srch  = in_array( strtolower( (string) $atts['search'] ), array( 'yes', 'true', '1' ), true );

		$data  = self::query_link_items(
			array(
				'category'       => $atts['category'],
				'limit'          => absint( $atts['limit'] ) ? absint( $atts['limit'] ) : 50,
				'orderby'        => 'menu_order',
				'featured_first' => $show_feat,
			)
		);
		$items = $data['items'];

		// Group links into Featured + Category groups when `bio_show_categories` is active.
		$featured_items = array();
		$grouped        = array();
		$ungrouped      = array();

		foreach ( $items as $item ) {
			if ( $show_feat && $item['featured'] ) {
				$featured_items[] = $item;
				continue;
			}
			if ( $show_cats && ! empty( $item['cat_labels'][0] ) ) {
				$gname = $item['cat_labels'][0];
				if ( ! isset( $grouped[ $gname ] ) ) {
					$grouped[ $gname ] = array();
				}
				$grouped[ $gname ][] = $item;
			} else {
				$ungrouped[] = $item;
			}
		}

		$initials = mb_strtoupper( mb_substr( trim( (string) $settings['bio_name'] ), 0, 1 ) );
		if ( '' === $initials ) {
			$initials = 'G';
		}

		ob_start();
		?>
		<div
			class="gawao-bio-hub glp-bio-theme-<?php echo esc_attr( $theme ); ?> <?php echo esc_attr( $btn_style ); ?>"
			style="--glp-accent: <?php echo esc_attr( $accent ); ?>;"
			data-gawao-links
		>
			<div class="glp-bio-profile">
				<div class="glp-bio-avatar">
					<?php if ( '' !== trim( (string) $settings['bio_avatar'] ) ) : ?>
						<img src="<?php echo esc_url( $settings['bio_avatar'] ); ?>" alt="<?php echo esc_attr( $settings['bio_name'] ); ?>" />
					<?php else : ?>
						<span class="glp-bio-initials"><?php echo esc_html( $initials ); ?></span>
					<?php endif; ?>
				</div>

				<h2 class="glp-bio-name">
					<span><?php echo esc_html( $settings['bio_name'] ); ?></span>
					<?php if ( '1' === (string) $settings['bio_verified'] ) : ?>
						<svg class="glp-bio-verified" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-label="Verified">
							<path d="M12 2l2.4 2.1 3.1-.4 1.2 2.9 2.9 1.2-.4 3.1L23.3 13l-2.1 2.4.4 3.1-2.9 1.2-1.2 2.9-3.1-.4L12 24.3l-2.4-2.1-3.1.4-1.2-2.9-2.9-1.2.4-3.1L.7 13l2.1-2.4-.4-3.1 2.9-1.2 1.2-2.9 3.1.4L12 2zm-1.2 14.6l6.1-6.1-1.4-1.4-4.7 4.7-2.3-2.3-1.4 1.4 3.7 3.7z"/>
						</svg>
					<?php endif; ?>
				</h2>

				<?php if ( '' !== trim( (string) $settings['bio_tagline'] ) ) : ?>
					<p class="glp-bio-tagline"><?php echo esc_html( $settings['bio_tagline'] ); ?></p>
				<?php endif; ?>

				<?php echo self::render_social_row( $settings['socials'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<?php if ( $show_srch ) : ?>
				<div class="glp-search-box glp-bio-search">
					<input
						type="search"
						class="glp-search-input"
						data-glp-search
						placeholder="<?php echo esc_attr( Gawao_Link_I18n::t( 'search_placeholder' ) ); ?>"
					/>
				</div>
			<?php endif; ?>

			<div class="glp-bio-list">
				<?php if ( ! empty( $featured_items ) ) : ?>
					<div class="glp-bio-section">
						<?php foreach ( $featured_items as $item ) : ?>
							<?php echo self::render_bio_button( $item, $show_icons, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php foreach ( $grouped as $cat_title => $cat_items ) : ?>
					<div class="glp-bio-section">
						<h3 class="glp-bio-cat-heading"><?php echo esc_html( $cat_title ); ?></h3>
						<?php foreach ( $cat_items as $item ) : ?>
							<?php echo self::render_bio_button( $item, $show_icons, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<?php if ( ! empty( $ungrouped ) ) : ?>
					<div class="glp-bio-section">
						<?php foreach ( $ungrouped as $item ) : ?>
							<?php echo self::render_bio_button( $item, $show_icons, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="glp-no-match" data-glp-empty hidden>
				<?php echo esc_html( Gawao_Link_I18n::t( 'no_results' ) ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render a single Link-in-Bio card button.
	 *
	 * @param array<string, mixed> $item        Normalized item.
	 * @param bool                 $show_icons  Show thumbnail/favicon.
	 * @param bool                 $is_featured Highlight style.
	 * @return string
	 */
	private static function render_bio_button( $item, $show_icons, $is_featured ) {
		$search_blob = strtolower( $item['title'] . ' ' . $item['desc'] . ' ' . $item['badge'] );
		$target_attr = $item['new_tab'] ? ' target="_blank"' : '';
		$rel_attr    = '' !== $item['rel'] ? ' rel="' . esc_attr( $item['rel'] ) . '"' : '';
		$beacon      = $item['via_shortlink']
			? ''
			: ' data-glp-track="' . esc_attr( (string) $item['id'] ) . '" data-glp-sig="' . esc_attr( $item['click_sig'] ) . '"';

		ob_start();
		?>
		<a
			class="glp-bio-item<?php echo $is_featured ? ' is-featured' : ''; ?>"
			href="<?php echo esc_url( $item['href'] ); ?>"
			data-glp-item
			data-cats="<?php echo esc_attr( implode( ',', $item['cat_slugs'] ) ); ?>"
			data-search="<?php echo esc_attr( $search_blob ); ?>"
			<?php echo $target_attr . $rel_attr . $beacon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		>
			<?php if ( $show_icons && ( '' !== $item['favicon'] || '' !== $item['image'] ) ) : ?>
				<span class="glp-bio-item-icon">
					<img src="<?php echo esc_url( '' !== $item['favicon'] ? $item['favicon'] : $item['image'] ); ?>" alt="" loading="lazy" />
				</span>
			<?php endif; ?>

			<span class="glp-bio-item-text">
				<span class="glp-bio-item-title">
					<?php echo esc_html( $item['title'] ); ?>
					<?php if ( '' !== $item['badge'] ) : ?>
						<span class="glp-bio-badge"><?php echo esc_html( $item['badge'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( '' !== $item['desc'] ) : ?>
					<span class="glp-bio-item-desc"><?php echo esc_html( $item['desc'] ); ?></span>
				<?php endif; ?>
			</span>

			<span class="glp-bio-arrow" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
					<path d="M9 6l6 6-6 6"></path>
				</svg>
			</span>
		</a>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render crisp inline-SVG social icons row for `[gawao_bio]` (zero external icon fonts).
	 *
	 * @param array<string, string> $socials Social URLs keyed by network.
	 * @return string
	 */
	private static function render_social_row( $socials ) {
		if ( ! is_array( $socials ) ) {
			return '';
		}

		$svgs = array(
			'website'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>',
			'facebook'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.5c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 4v2.1H8v3h2.5V21h3z"/></svg>',
			'youtube'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 5 12 5 12 5s-6 0-7.7.3a2.7 2.7 0 0 0-1.9 1.9C2 8.9 2 12 2 12s0 3.1.4 4.8a2.7 2.7 0 0 0 1.9 1.9C6 19 12 19 12 19s6 0 7.7-.3a2.7 2.7 0 0 0 1.9-1.9c.4-1.7.4-4.8.4-4.8s0-3.1-.4-4.8zM10 15V9l5.2 3-5.2 3z"/></svg>',
			'tiktok'    => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M16.6 5.8A4.3 4.3 0 0 1 15 2.5h-2.8v12.2a2.4 2.4 0 1 1-1.7-2.3V9.5a5.3 5.3 0 1 0 4.5 5.2V8.8a7.1 7.1 0 0 0 4.2 1.4V7.4c-.9 0-1.9-.6-2.6-1.6z"/></svg>',
			'instagram' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/></svg>',
			'x'         => '<svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor"><path d="M18.2 3h2.9l-6.3 7.2L22.2 21h-5.8l-4.5-5.9L6.7 21H3.8l6.8-7.7L3.4 3h6l4.1 5.4L18.2 3zm-1 16.3h1.6L8.3 4.6H6.6l10.6 14.7z"/></svg>',
			'line'      => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 3c-5.2 0-9.5 3.4-9.5 7.7 0 3.8 3.4 7 8 7.6.3.1.7.2.8.5.1.3.1.7 0 1l-.1.8c0 .3-.2 1.1 1 .6 1.2-.5 6.4-3.8 8.7-6.5 1.6-1.8 2.1-3.6 2.1-5.5C21.5 6.4 17.2 3 12 3z"/></svg>',
			'github'    => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.7c-2.8.6-3.4-1.2-3.4-1.2-.4-1.1-1.1-1.4-1.1-1.4-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.5 2.3 1.1 2.9.8.1-.6.3-1.1.6-1.3-2.2-.3-4.6-1.1-4.6-5a3.9 3.9 0 0 1 1-2.7 3.6 3.6 0 0 1 .1-2.7s.8-.3 2.7 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.7-1 2.7-1 .4 1 .2 2 .1 2.7a3.9 3.9 0 0 1 1 2.7c0 3.9-2.4 4.7-4.6 5 .4.3.7.9.7 1.9v2.8c0 .3.2.6.7.5A10 10 0 0 0 12 2z"/></svg>',
		);

		$html = '';
		foreach ( $svgs as $key => $svg ) {
			if ( empty( $socials[ $key ] ) ) {
				continue;
			}
			$url = esc_url( $socials[ $key ] );
			if ( '' === $url ) {
				continue;
			}
			$html .= '<a class="glp-bio-social" href="' . $url . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( ucfirst( $key ) ) . '">' . $svg . '</a>';
		}

		if ( '' === $html ) {
			return '';
		}

		return '<div class="glp-bio-socials">' . $html . '</div>';
	}
}
