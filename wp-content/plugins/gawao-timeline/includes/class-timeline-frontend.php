<?php
/**
 * Frontend Renderer, Shortcodes ([gawao_timeline] & [cool-timeline]),
 * Dynamic Gutenberg Block (gawao/timeline) & JSON-LD ItemList Schema.
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Timeline_Frontend {

	/**
	 * Auto-increment instance counter per page request.
	 *
	 * @var int
	 */
	private static $instance_id = 0;

	/**
	 * Initialize shortcodes, assets registration & Gutenberg block.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets_and_block' ), 20 );
		add_shortcode( 'gawao_timeline', array( __CLASS__, 'render_shortcode' ) );

		// Legacy compatibility shortcode `[cool-timeline]` when Cool Timeline is deactivated
		// (or override if registered earlier so existing pages keep working seamlessly).
		add_action( 'init', array( __CLASS__, 'register_legacy_cool_timeline_shortcode' ), 99 );
	}

	/**
	 * Register frontend CSS/JS handles (NOT enqueued globally — only enqueued when a timeline renders!)
	 * and register Dynamic Gutenberg Block `gawao/timeline`.
	 */
	public static function register_assets_and_block() {
		wp_register_style(
			'gawao-timeline',
			GAWAO_TIMELINE_URL . 'assets/timeline.css',
			array(),
			GAWAO_TIMELINE_VERSION
		);

		wp_register_script(
			'gawao-timeline',
			GAWAO_TIMELINE_URL . 'assets/timeline.js',
			array(),
			GAWAO_TIMELINE_VERSION,
			true
		);

		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script(
				'gawao-timeline-block',
				GAWAO_TIMELINE_URL . 'assets/timeline-block.js',
				array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
				GAWAO_TIMELINE_VERSION,
				true
			);

			$groups     = get_terms(
				array(
					'taxonomy'   => Gawao_Timeline_CPT::TAXONOMY,
					'hide_empty' => false,
				)
			);
			$group_opts = array(
				array(
					'label' => Gawao_Timeline_I18n::t( 'All Timeline Groups', array( 'th' => 'ทุกกลุ่มไทม์ไลน์' ) ),
					'value' => '',
				),
			);
			if ( ! is_wp_error( $groups ) && is_array( $groups ) ) {
				foreach ( $groups as $term ) {
					$group_opts[] = array(
						'label' => $term->name . ' (' . $term->slug . ')',
						'value' => $term->slug,
					);
				}
			}

			wp_localize_script(
				'gawao-timeline-block',
				'GawaoTimelineBlockData',
				array(
					'groups' => $group_opts,
				)
			);

			register_block_type(
				'gawao/timeline',
				array(
					'api_version'     => 2,
					'editor_script'   => 'gawao-timeline-block',
					'editor_style'    => 'gawao-timeline',
					'style'           => 'gawao-timeline',
					'render_callback' => array( __CLASS__, 'render_block' ),
					'attributes'      => array(
						'layout'   => array(
							'type'    => 'string',
							'default' => 'vertical',
						),
						'source'   => array(
							'type'    => 'string',
							'default' => 'stories',
						),
						'group'    => array(
							'type'    => 'string',
							'default' => '',
						),
						'category' => array(
							'type'    => 'string',
							'default' => '',
						),
						'order'    => array(
							'type'    => 'string',
							'default' => 'ASC',
						),
						'limit'    => array(
							'type'    => 'number',
							'default' => 30,
						),
						'filter'   => array(
							'type'    => 'string',
							'default' => 'yes',
						),
						'jump_bar' => array(
							'type'    => 'string',
							'default' => 'yes',
						),
						'content'  => array(
							'type'    => 'string',
							'default' => 'excerpt',
						),
						'schema'   => array(
							'type'    => 'string',
							'default' => 'yes',
						),
						'accent'   => array(
							'type'    => 'string',
							'default' => '#1a73e8',
						),
					),
				)
			);
		}
	}

	/**
	 * Register `[cool-timeline]` legacy compatibility shortcode if Cool Timeline is inactive.
	 */
	public static function register_legacy_cool_timeline_shortcode() {
		if ( ! shortcode_exists( 'cool-timeline' ) ) {
			add_shortcode( 'cool-timeline', array( __CLASS__, 'render_legacy_cool_timeline' ) );
		}
	}

	/**
	 * Map legacy `[cool-timeline]` attributes cleanly to `[gawao_timeline]`.
	 *
	 * @param array|string $atts Legacy shortcode attributes.
	 * @return string
	 */
	public static function render_legacy_cool_timeline( $atts ) {
		$raw = is_array( $atts ) ? $atts : array();

		$ctl_layout = isset( $raw['layout'] ) ? strtolower( sanitize_text_field( $raw['layout'] ) ) : 'default';
		$layout_map = array(
			'default'    => 'vertical',
			'vertical'   => 'vertical',
			'horizontal' => 'horizontal',
			'one-side'   => 'compact',
			'simple'     => 'compact',
			'compact'    => 'compact',
		);
		$layout = isset( $layout_map[ $ctl_layout ] ) ? $layout_map[ $ctl_layout ] : 'vertical';

		$order = isset( $raw['order'] ) && 'DESC' === strtoupper( $raw['order'] ) ? 'DESC' : 'ASC';
		$limit = isset( $raw['show-posts'] ) ? max( 1, (int) $raw['show-posts'] ) : 30;

		$story_content = isset( $raw['story-content'] ) ? strtolower( sanitize_text_field( $raw['story-content'] ) ) : 'short';
		$content_mode  = ( 'full' === $story_content ) ? 'full' : 'excerpt';

		$group = '';
		if ( ! empty( $raw['category'] ) ) {
			$group = sanitize_text_field( $raw['category'] );
		}

		return self::render_shortcode(
			array(
				'layout'   => $layout,
				'source'   => isset( $raw['post-type'] ) && 'post' === $raw['post-type'] ? 'posts' : 'stories',
				'group'    => $group,
				'category' => ! empty( $raw['post-category'] ) ? sanitize_text_field( $raw['post-category'] ) : '',
				'order'    => $order,
				'limit'    => $limit,
				'content'  => $content_mode,
				'filter'   => 'no',
				'jump_bar' => 'yes',
				'schema'   => 'yes',
			)
		);
	}

	/**
	 * Gutenberg `gawao/timeline` dynamic block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		return self::render_shortcode( is_array( $attributes ) ? $attributes : array() );
	}

	/**
	 * Render `[gawao_timeline ...]` shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'layout'   => 'vertical',
				'source'   => 'stories',
				'group'    => '',
				'category' => '',
				'order'    => 'ASC',
				'limit'    => 30,
				'filter'   => 'yes',
				'jump_bar' => 'yes',
				'content'  => 'excerpt',
				'schema'   => 'yes',
				'accent'   => '#1a73e8',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_timeline'
		);

		$allowed_layouts = array( 'vertical', 'compact', 'horizontal' );
		$layout          = strtolower( sanitize_key( $atts['layout'] ) );
		if ( ! in_array( $layout, $allowed_layouts, true ) ) {
			$layout = 'vertical';
		}

		$source       = ( 'posts' === strtolower( $atts['source'] ) ) ? 'posts' : 'stories';
		$order        = ( 'DESC' === strtoupper( $atts['order'] ) ) ? 'DESC' : 'ASC';
		$limit        = max( 1, min( 200, (int) $atts['limit'] ) );
		$show_filter  = ( 'yes' === strtolower( (string) $atts['filter'] ) );
		$show_jumpbar = ( 'yes' === strtolower( (string) $atts['jump_bar'] ) );
		$content_mode = ( 'full' === strtolower( (string) $atts['content'] ) ) ? 'full' : 'excerpt';
		$show_schema  = ( 'yes' === strtolower( (string) $atts['schema'] ) );
		$accent       = sanitize_hex_color( $atts['accent'] );
		if ( ! $accent ) {
			$accent = '#1a73e8';
		}

		// Enqueue lightweight CSS & Vanilla JS ONLY when a timeline actually renders.
		wp_enqueue_style( 'gawao-timeline' );
		wp_enqueue_script( 'gawao-timeline' );

		$items = ( 'posts' === $source )
			? self::query_blog_posts( $atts['category'], $order, $limit, $content_mode )
			: self::query_story_items( $atts['group'], $order, $limit, $content_mode );

		self::$instance_id++;
		$uid = 'gtl-' . self::$instance_id;

		if ( empty( $items ) ) {
			return sprintf(
				'<div id="%1$s" class="gtl-wrap gtl-empty" style="--gtl-accent:%2$s;"><p class="gtl-empty-msg">%3$s</p></div>',
				esc_attr( $uid ),
				esc_attr( $accent ),
				esc_html( Gawao_Timeline_I18n::t( 'no_items' ) )
			);
		}

		// Collect unique year/milestone jump anchors & filterable pills.
		$milestones     = array();
		$statuses_found = array();
		$groups_found   = array();

		foreach ( $items as $idx => &$item ) {
			$item['anchor_id'] = '';
			if ( '' !== $item['year_badge'] && ! isset( $milestones[ $item['year_badge'] ] ) ) {
				$anchor_id                        = $uid . '-ms-' . count( $milestones );
				$milestones[ $item['year_badge'] ] = $anchor_id;
				$item['anchor_id']                = $anchor_id;
			}
			if ( 'none' !== $item['status'] ) {
				$statuses_found[ $item['status'] ] = true;
			}
			if ( ! empty( $item['groups'] ) ) {
				foreach ( $item['groups'] as $g_slug => $g_name ) {
					$groups_found[ $g_slug ] = $g_name;
				}
			}
		}
		unset( $item );

		$status_labels = array(
			'completed'   => Gawao_Timeline_I18n::t( 'status_completed' ),
			'in_progress' => Gawao_Timeline_I18n::t( 'status_in_progress' ),
			'planned'     => Gawao_Timeline_I18n::t( 'status_planned' ),
		);

		ob_start();
		?>
		<section id="<?php echo esc_attr( $uid ); ?>"
			class="gtl-wrap gtl-layout--<?php echo esc_attr( $layout ); ?> gtl-source--<?php echo esc_attr( $source ); ?>"
			style="--gtl-accent: <?php echo esc_attr( $accent ); ?>;"
			data-gtl-layout="<?php echo esc_attr( $layout ); ?>">

			<?php if ( ( $show_jumpbar && count( $milestones ) > 1 ) || ( $show_filter && ( ! empty( $statuses_found ) || count( $groups_found ) > 1 ) ) ) : ?>
				<div class="gtl-toolbar">
					<?php if ( $show_jumpbar && count( $milestones ) > 1 ) : ?>
						<nav class="gtl-jumpbar" aria-label="<?php echo esc_attr( Gawao_Timeline_I18n::t( 'jump_to' ) ); ?>">
							<span class="gtl-jumpbar-label"><?php echo esc_html( Gawao_Timeline_I18n::t( 'jump_to' ) ); ?>:</span>
							<div class="gtl-jumpbar-links">
								<?php foreach ( $milestones as $ms_label => $ms_anchor ) : ?>
									<a href="#<?php echo esc_attr( $ms_anchor ); ?>" class="gtl-jump-pill" data-gtl-jump="<?php echo esc_attr( $ms_anchor ); ?>">
										<?php echo esc_html( $ms_label ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</nav>
					<?php endif; ?>

					<?php if ( $show_filter && ! empty( $statuses_found ) ) : ?>
						<div class="gtl-filters" role="tablist" aria-label="Filter by Status">
							<button type="button" class="gtl-filter-pill is-active" data-gtl-filter-type="status" data-gtl-filter="all">
								<?php echo esc_html( Gawao_Timeline_I18n::t( 'filter_all' ) ); ?>
							</button>
							<?php foreach ( $status_labels as $st_key => $st_text ) : ?>
								<?php if ( isset( $statuses_found[ $st_key ] ) ) : ?>
									<button type="button" class="gtl-filter-pill gtl-filter-pill--<?php echo esc_attr( $st_key ); ?>" data-gtl-filter-type="status" data-gtl-filter="<?php echo esc_attr( $st_key ); ?>">
										<span class="gtl-status-dot"></span>
										<?php echo esc_html( $st_text ); ?>
									</button>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					<?php elseif ( $show_filter && count( $groups_found ) > 1 ) : ?>
						<div class="gtl-filters" role="tablist" aria-label="Filter by Group">
							<button type="button" class="gtl-filter-pill is-active" data-gtl-filter-type="group" data-gtl-filter="all">
								<?php echo esc_html( Gawao_Timeline_I18n::t( 'filter_all' ) ); ?>
							</button>
							<?php foreach ( $groups_found as $g_slug => $g_name ) : ?>
								<button type="button" class="gtl-filter-pill" data-gtl-filter-type="group" data-gtl-filter="<?php echo esc_attr( $g_slug ); ?>">
									<?php echo esc_html( $g_name ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( 'horizontal' === $layout ) : ?>
				<div class="gtl-h-controls">
					<button type="button" class="gtl-h-btn gtl-h-prev" aria-label="Previous">&#8592;</button>
					<button type="button" class="gtl-h-btn gtl-h-next" aria-label="Next">&#8594;</button>
				</div>
			<?php endif; ?>

			<div class="gtl-track">
				<div class="gtl-spine" aria-hidden="true"></div>

				<?php foreach ( $items as $index => $item ) :
					$side_class   = ( 0 === $index % 2 ) ? 'gtl-item--left' : 'gtl-item--right';
					$item_style   = '' !== $item['color'] ? '--gtl-item-accent:' . $item['color'] . ';' : '';
					$group_tokens = ! empty( $item['groups'] ) ? implode( ' ', array_keys( $item['groups'] ) ) : '';
					$yt_id        = '' !== $item['video_url'] ? self::extract_youtube_id( $item['video_url'] ) : '';
					?>
					<article
						<?php if ( '' !== $item['anchor_id'] ) : ?>id="<?php echo esc_attr( $item['anchor_id'] ); ?>"<?php endif; ?>
						class="gtl-item <?php echo esc_attr( $side_class ); ?>"
						<?php if ( '' !== $item_style ) : ?>style="<?php echo esc_attr( $item_style ); ?>"<?php endif; ?>
						data-gtl-status="<?php echo esc_attr( $item['status'] ); ?>"
						data-gtl-groups="<?php echo esc_attr( $group_tokens ); ?>"
						data-gtl-milestone="<?php echo esc_attr( $item['year_badge'] ); ?>">

						<?php if ( '' !== $item['anchor_id'] && 'horizontal' !== $layout ) : ?>
							<div class="gtl-year-divider">
								<span class="gtl-year-chip"><?php echo esc_html( $item['year_badge'] ); ?></span>
							</div>
						<?php endif; ?>

						<div class="gtl-node" aria-hidden="true">
							<span class="gtl-node-ring">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe static SVG.
								echo Gawao_Timeline_Icons::get_svg( $item['icon'], 16 );
								?>
							</span>
						</div>

						<div class="gtl-card">
							<div class="gtl-card-meta">
								<?php if ( '' !== $item['label'] ) : ?>
									<span class="gtl-date-badge"><?php echo esc_html( $item['label'] ); ?></span>
								<?php endif; ?>

								<?php if ( 'horizontal' === $layout && '' !== $item['year_badge'] ) : ?>
									<span class="gtl-ms-mini"><?php echo esc_html( $item['year_badge'] ); ?></span>
								<?php endif; ?>

								<?php if ( 'none' !== $item['status'] && isset( $status_labels[ $item['status'] ] ) ) : ?>
									<span class="gtl-status-pill gtl-status-pill--<?php echo esc_attr( $item['status'] ); ?>">
										<span class="gtl-status-dot"></span>
										<?php echo esc_html( $status_labels[ $item['status'] ] ); ?>
									</span>
								<?php endif; ?>
							</div>

							<h3 class="gtl-card-title">
								<?php if ( ! empty( $item['title_url'] ) ) : ?>
									<a href="<?php echo esc_url( $item['title_url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $item['title'] ); ?>
								<?php endif; ?>
							</h3>

							<?php if ( '' !== $yt_id ) : ?>
								<div class="gtl-lite-yt" data-gtl-yt="<?php echo esc_attr( $yt_id ); ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr( 'Play video: ' . $item['title'] ); ?>">
									<img src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $yt_id . '/hqdefault.jpg' ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" decoding="async" />
									<span class="gtl-lite-yt-play" aria-hidden="true">
										<svg viewBox="0 0 68 48" width="54" height="38"><path d="M66.52 7.74c-.78-2.93-2.49-5.41-5.42-6.19C55.79.13 34 0 34 0S12.21.13 6.9 1.55c-2.93.78-4.63 3.26-5.42 6.19C.06 13.05 0 24 0 24s.06 10.95 1.48 16.26c.78 2.93 2.49 5.41 5.42 6.19C12.21 47.87 34 48 34 48s21.79-.13 27.1-1.55c2.93-.78 4.64-3.26 5.42-6.19C67.94 34.95 68 24 68 24s-.06-10.95-1.48-16.26z" fill="#ff0000"/><path d="M45 24 27 14v20" fill="#fff"/></svg>
									</span>
								</div>
							<?php elseif ( ! empty( $item['thumb_html'] ) ) : ?>
								<div class="gtl-card-media">
									<?php
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_get_attachment_image().
									echo $item['thumb_html'];
									?>
								</div>
							<?php endif; ?>

							<?php if ( '' !== $item['body_html'] ) : ?>
								<div class="gtl-card-body">
									<?php echo wp_kses_post( $item['body_html'] ); ?>
								</div>
							<?php endif; ?>

							<?php if ( '' !== $item['cta_url'] ) : ?>
								<div class="gtl-card-footer">
									<a href="<?php echo esc_url( $item['cta_url'] ); ?>" class="gtl-cta-btn">
										<span><?php echo esc_html( '' !== $item['cta_text'] ? $item['cta_text'] : Gawao_Timeline_I18n::t( 'read_more' ) ); ?></span>
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
									</a>
								</div>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $show_schema ) : ?>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode with JSON_HEX_* flags inside application/ld+json.
				echo self::build_json_ld_schema( $items );
				?>
			<?php endif; ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Query `gawao_timeline_item` stories sorted accurately by `_gawao_tl_sort_date`.
	 *
	 * @param string $group_csv    Optional comma-separated group slug(s) or ID(s).
	 * @param string $order        ASC or DESC.
	 * @param int    $limit        Max items.
	 * @param string $content_mode 'excerpt' or 'full'.
	 * @return array<int, array<string, mixed>>
	 */
	private static function query_story_items( $group_csv, $order, $limit, $content_mode ) {
		$args = array(
			'post_type'              => Gawao_Timeline_CPT::POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		$group_csv = trim( (string) $group_csv );
		if ( '' !== $group_csv ) {
			$raw_terms = array_filter( array_map( 'trim', explode( ',', $group_csv ) ) );
			$ids       = array();
			$slugs     = array();
			foreach ( $raw_terms as $rt ) {
				if ( ctype_digit( $rt ) ) {
					$ids[] = (int) $rt;
				} else {
					$slugs[] = sanitize_title( $rt );
				}
			}
			$tax_query = array( 'relation' => 'OR' );
			if ( ! empty( $slugs ) ) {
				$tax_query[] = array(
					'taxonomy' => Gawao_Timeline_CPT::TAXONOMY,
					'field'    => 'slug',
					'terms'    => $slugs,
				);
			}
			if ( ! empty( $ids ) ) {
				$tax_query[] = array(
					'taxonomy' => Gawao_Timeline_CPT::TAXONOMY,
					'field'    => 'term_id',
					'terms'    => $ids,
				);
			}
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		// Fetch candidate stories and sort in PHP by `_gawao_tl_sort_date` (fallback `menu_order`, `post_date`)
		// so stories without `_gawao_tl_sort_date` are never accidentally excluded by an INNER meta JOIN.
		$query = new WP_Query( $args );
		if ( empty( $query->posts ) ) {
			return array();
		}

		$rows = array();
		foreach ( $query->posts as $post ) {
			$meta      = Gawao_Timeline_CPT::get_story_meta( $post->ID );
			$sort_key  = '' !== $meta['sort_date'] ? $meta['sort_date'] : substr( (string) $post->post_date, 0, 10 );
			$year_chip = $meta['year_badge'];

			if ( '' === $year_chip && preg_match( '/^(\d{4})/', $sort_key, $m ) ) {
				$year_chip = $m[1];
			}

			$label = $meta['label'];
			if ( '' === $label ) {
				$label = get_the_date( '', $post );
			}

			if ( 'full' === $content_mode ) {
				$body_html = wpautop( do_shortcode( $post->post_content ) );
			} else {
				$raw_ex    = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 34, '…' );
				$body_html = '' !== trim( $raw_ex ) ? '<p>' . esc_html( $raw_ex ) . '</p>' : '';
			}

			$thumb_html = '';
			if ( has_post_thumbnail( $post->ID ) ) {
				$thumb_html = get_the_post_thumbnail(
					$post->ID,
					'medium_large',
					array(
						'class'    => 'gtl-img',
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				);
			}

			$terms      = get_the_terms( $post->ID, Gawao_Timeline_CPT::TAXONOMY );
			$groups_map = array();
			if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
				foreach ( $terms as $t ) {
					$groups_map[ $t->slug ] = $t->name;
				}
			}

			$rows[] = array(
				'id'         => $post->ID,
				'title'      => get_the_title( $post ),
				'title_url'  => '',
				'label'      => $label,
				'sort_key'   => $sort_key,
				'menu_order' => (int) $post->menu_order,
				'year_badge' => $year_chip,
				'status'     => $meta['status'],
				'icon'       => $meta['icon'],
				'color'      => $meta['color'],
				'cta_text'   => $meta['cta_text'],
				'cta_url'    => $meta['cta_url'],
				'video_url'  => $meta['video_url'],
				'thumb_html' => $thumb_html,
				'body_html'  => $body_html,
				'plain_desc' => wp_trim_words( wp_strip_all_tags( $body_html ), 32, '…' ),
				'groups'     => $groups_map,
			);
		}

		usort(
			$rows,
			function ( $a, $b ) use ( $order ) {
				$cmp = strnatcasecmp( (string) $a['sort_key'], (string) $b['sort_key'] );
				if ( 0 === $cmp ) {
					$cmp = $a['menu_order'] - $b['menu_order'];
				}
				if ( 0 === $cmp ) {
					$cmp = $a['id'] - $b['id'];
				}
				return ( 'DESC' === $order ) ? -$cmp : $cmp;
			}
		);

		return $rows;
	}

	/**
	 * Query standard WordPress blog `post` items (`source="posts"`).
	 *
	 * @param string $category_csv Optional category slug(s) or ID(s).
	 * @param string $order        ASC or DESC.
	 * @param int    $limit        Max posts.
	 * @param string $content_mode 'excerpt' or 'full'.
	 * @return array<int, array<string, mixed>>
	 */
	private static function query_blog_posts( $category_csv, $order, $limit, $content_mode ) {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'orderby'             => 'date',
			'order'               => $order,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$category_csv = trim( (string) $category_csv );
		if ( '' !== $category_csv ) {
			$parts = array_filter( array_map( 'trim', explode( ',', $category_csv ) ) );
			$ids   = array();
			$slugs = array();
			foreach ( $parts as $p ) {
				if ( ctype_digit( $p ) ) {
					$ids[] = (int) $p;
				} else {
					$slugs[] = sanitize_title( $p );
				}
			}
			if ( ! empty( $ids ) && empty( $slugs ) ) {
				$args['category__in'] = $ids;
			} else {
				$args['category_name'] = implode( ',', $slugs );
			}
		}

		$query = new WP_Query( $args );
		if ( empty( $query->posts ) ) {
			return array();
		}

		$rows = array();
		foreach ( $query->posts as $post ) {
			$permalink = (string) get_permalink( $post );
			$year_chip = get_the_date( 'Y', $post );
			$label     = get_the_date( '', $post );

			if ( 'full' === $content_mode ) {
				$body_html = wpautop( do_shortcode( $post->post_content ) );
			} else {
				$raw_ex    = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '…' );
				$body_html = '' !== trim( $raw_ex ) ? '<p>' . esc_html( $raw_ex ) . '</p>' : '';
			}

			$thumb_html = '';
			if ( has_post_thumbnail( $post->ID ) ) {
				$img        = get_the_post_thumbnail(
					$post->ID,
					'medium_large',
					array(
						'class'    => 'gtl-img',
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				);
				$thumb_html = sprintf( '<a href="%s">%s</a>', esc_url( $permalink ), $img );
			}

			$cats       = get_the_category( $post->ID );
			$groups_map = array();
			if ( is_array( $cats ) ) {
				foreach ( $cats as $c ) {
					$groups_map[ $c->slug ] = $c->name;
				}
			}

			$rows[] = array(
				'id'         => $post->ID,
				'title'      => get_the_title( $post ),
				'title_url'  => $permalink,
				'label'      => $label,
				'sort_key'   => get_the_date( 'Y-m-d', $post ),
				'year_badge' => $year_chip,
				'status'     => 'none',
				'icon'       => 'calendar',
				'color'      => '',
				'cta_text'   => Gawao_Timeline_I18n::t( 'read_more' ),
				'cta_url'    => $permalink,
				'video_url'  => '',
				'thumb_html' => $thumb_html,
				'body_html'  => $body_html,
				'plain_desc' => wp_trim_words( wp_strip_all_tags( $body_html ), 32, '…' ),
				'groups'     => $groups_map,
			);
		}

		return $rows;
	}

	/**
	 * Extract an 11-character YouTube video ID from watch, youtu.be, shorts, or embed URLs.
	 *
	 * @param string $url Raw YouTube URL.
	 * @return string Video ID or empty string.
	 */
	public static function extract_youtube_id( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( preg_match( '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match ) ) {
			return $match[1];
		}
		return '';
	}

	/**
	 * Build Google-compliant `ItemList` JSON-LD Schema script tag.
	 *
	 * @param array<int, array<string, mixed>> $items Timeline items.
	 * @return string
	 */
	private static function build_json_ld_schema( array $items ) {
		$elements = array();
		$pos      = 1;

		foreach ( $items as $item ) {
			$entry = array(
				'@type'    => 'ListItem',
				'position' => $pos,
				'name'     => (string) $item['title'],
			);
			if ( ! empty( $item['plain_desc'] ) ) {
				$entry['description'] = (string) $item['plain_desc'];
			}
			if ( ! empty( $item['cta_url'] ) ) {
				$entry['url'] = esc_url_raw( $item['cta_url'] );
			} elseif ( ! empty( $item['title_url'] ) ) {
				$entry['url'] = esc_url_raw( $item['title_url'] );
			}
			$elements[] = $entry;
			$pos++;
		}

		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $elements ),
			'itemListElement' => $elements,
		);

		return '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>';
	}
}
