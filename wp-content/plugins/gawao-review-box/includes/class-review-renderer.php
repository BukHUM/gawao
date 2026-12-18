<?php
/**
 * Gawao Review Box & Specs Table — Frontend Shortcodes ([gawao_review] & [gawao_comparison]),
 * Dynamic Gutenberg Block (gawao/review-box), Conditional Asset Enqueue (< 7 KB CSS, 0 KB JS),
 * and Smart Google-Compliant Pros/Cons Review JSON-LD Schema.
 *
 * @package Gawao_Review_Box
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Review_Renderer {

	/**
	 * Track review IDs that have already emitted JSON-LD Schema during the current request.
	 *
	 * @var array<int, bool>
	 */
	private static $emitted_schema_ids = array();

	/**
	 * Guard against recursive `the_content` filtering.
	 *
	 * @var bool
	 */
	private static $in_content_filter = false;

	/**
	 * Initialize shortcodes, assets, Gutenberg block & optional auto-append hook.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets_and_block' ), 20 );
		add_shortcode( 'gawao_review', array( __CLASS__, 'render_review_shortcode' ) );
		add_shortcode( 'gawao_comparison', array( __CLASS__, 'render_comparison_shortcode' ) );
		add_filter( 'the_content', array( __CLASS__, 'maybe_auto_append_post_review' ), 25 );
	}

	/**
	 * Register frontend CSS (NOT enqueued globally — loaded ONLY when a review box or comparison renders!)
	 * and register Dynamic Gutenberg Block `gawao/review-box`.
	 */
	public static function register_assets_and_block() {
		wp_register_style(
			'gawao-review-box-front',
			GAWAO_REVIEW_BOX_URL . 'assets/review-front.css',
			array(),
			GAWAO_REVIEW_BOX_VERSION
		);

		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'gawao-review-box-block',
			GAWAO_REVIEW_BOX_URL . 'assets/review-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			GAWAO_REVIEW_BOX_VERSION,
			true
		);

		if ( is_admin() ) {
			$review_opts = array(
				array(
					'label' => Gawao_Review_I18n::admin_t( 'Current Post (Attached Per-Article Review)', 'ใช้ข้อมูลรีวิวที่แนบในบทความปัจจุบัน' ),
					'value' => '0',
				),
			);

			$reviews = get_posts(
				array(
					'post_type'      => Gawao_Review_CPT::POST_TYPE,
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);

			if ( is_array( $reviews ) ) {
				foreach ( $reviews as $rev ) {
					$score         = (float) get_post_meta( $rev->ID, Gawao_Review_CPT::META_SCORE, true );
					$review_opts[] = array(
						'label' => sprintf( '#%d — %s (%.1f/10)', (int) $rev->ID, $rev->post_title, $score ),
						'value' => (string) $rev->ID,
					);
				}
			}

			wp_localize_script(
				'gawao-review-box-block',
				'GawaoReviewBlockData',
				array(
					'reviews' => $review_opts,
				)
			);
		}

		register_block_type(
			'gawao/review-box',
			array(
				'api_version'     => 2,
				'editor_script'   => 'gawao-review-box-block',
				'editor_style'    => 'gawao-review-box-front',
				'render_callback' => array( __CLASS__, 'render_gutenberg_block' ),
				'attributes'      => array(
					'mode'   => array(
						'type'    => 'string',
						'default' => 'single',
					),
					'id'     => array(
						'type'    => 'string',
						'default' => '0',
					),
					'ids'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'lang'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'schema' => array(
						'type'    => 'string',
						'default' => '',
					),
					'accent' => array(
						'type'    => 'string',
						'default' => '',
					),
					'title'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Render callback for Gutenberg Block `gawao/review-box`.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_gutenberg_block( $attributes ) {
		$mode = isset( $attributes['mode'] ) ? sanitize_key( (string) $attributes['mode'] ) : 'single';

		if ( 'comparison' === $mode ) {
			return self::render_comparison_shortcode(
				array(
					'ids'    => isset( $attributes['ids'] ) ? (string) $attributes['ids'] : '',
					'lang'   => isset( $attributes['lang'] ) ? (string) $attributes['lang'] : '',
					'accent' => isset( $attributes['accent'] ) ? (string) $attributes['accent'] : '',
					'title'  => isset( $attributes['title'] ) ? (string) $attributes['title'] : '',
				)
			);
		}

		return self::render_review_shortcode(
			array(
				'id'     => isset( $attributes['id'] ) ? (string) $attributes['id'] : '0',
				'lang'   => isset( $attributes['lang'] ) ? (string) $attributes['lang'] : '',
				'schema' => isset( $attributes['schema'] ) ? (string) $attributes['schema'] : '',
				'accent' => isset( $attributes['accent'] ) ? (string) $attributes['accent'] : '',
			)
		);
	}

	/**
	 * Optional auto-append/prepend for standard posts with an enabled Per-Article Review Box
	 * when the post content does not already contain `[gawao_review` or `wp:gawao/review-box`.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function maybe_auto_append_post_review( $content ) {
		if ( self::$in_content_filter || is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$settings = gawao_review_box_get_settings();
		$pos      = isset( $settings['auto_append_post_review'] ) ? (string) $settings['auto_append_post_review'] : 'none';
		if ( ! in_array( $pos, array( 'top', 'bottom' ), true ) ) {
			return $content;
		}

		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 || '1' !== (string) get_post_meta( $post_id, Gawao_Review_CPT::META_ENABLED, true ) ) {
			return $content;
		}

		$raw_post = get_post( $post_id );
		if ( $raw_post instanceof WP_Post ) {
			if ( false !== strpos( $raw_post->post_content, '[gawao_review' ) || false !== strpos( $raw_post->post_content, 'wp:gawao/review-box' ) ) {
				return $content;
			}
		}

		self::$in_content_filter = true;
		$box_html                = self::render_review_shortcode( array( 'id' => $post_id ) );
		self::$in_content_filter = false;

		if ( '' === $box_html ) {
			return $content;
		}

		return ( 'top' === $pos ) ? ( $box_html . $content ) : ( $content . $box_html );
	}

	/**
	 * Sanitize hex accent color or fall back to global setting.
	 *
	 * @param string $accent Raw hex color.
	 * @return string
	 */
	private static function resolve_accent_color( $accent ) {
		$clean = sanitize_hex_color( trim( (string) $accent ) );
		if ( $clean ) {
			return $clean;
		}
		$settings = gawao_review_box_get_settings();
		$global   = isset( $settings['accent_color'] ) ? sanitize_hex_color( $settings['accent_color'] ) : '';
		return $global ? $global : '#1a73e8';
	}

	/**
	 * Resolve localized award badge label.
	 *
	 * @param array<string, mixed> $data Review data.
	 * @param string               $lang Resolved language code.
	 * @return string
	 */
	private static function resolve_badge_text( $data, $lang ) {
		$preset = isset( $data['badge_preset'] ) ? (string) $data['badge_preset'] : '';
		if ( '' === $preset ) {
			return '';
		}
		if ( 'custom' === $preset ) {
			return isset( $data['badge_custom'] ) ? trim( (string) $data['badge_custom'] ) : '';
		}
		if ( in_array( $preset, array( 'editors_choice', 'best_value', 'best_budget' ), true ) ) {
			return Gawao_Review_I18n::front_label( $preset, $lang );
		}
		return '';
	}

	/**
	 * Resolve localized YMYL / Affiliate / Crypto NFA footer disclosure text.
	 *
	 * @param array<string, mixed> $data Review data.
	 * @param string               $lang Resolved language code.
	 * @return string
	 */
	private static function resolve_disclosure_text( $data, $lang ) {
		$settings = gawao_review_box_get_settings();
		$mode     = isset( $data['disclosure_mode'] ) ? (string) $data['disclosure_mode'] : 'default';

		if ( 'none' === $mode ) {
			return '';
		}
		if ( 'custom' === $mode ) {
			return isset( $data['disclosure_custom'] ) ? trim( (string) $data['disclosure_custom'] ) : '';
		}
		if ( 'default' === $mode ) {
			$custom_global = isset( $settings['custom_disclosure_text'] ) ? trim( (string) $settings['custom_disclosure_text'] ) : '';
			if ( '' !== $custom_global ) {
				return $custom_global;
			}
			$mode = isset( $settings['default_disclosure_type'] ) ? (string) $settings['default_disclosure_type'] : 'affiliate';
		}

		if ( 'affiliate' === $mode ) {
			return Gawao_Review_I18n::front_label( 'disclosure_affiliate', $lang );
		}
		if ( 'crypto_nfa' === $mode ) {
			return Gawao_Review_I18n::front_label( 'disclosure_nfa', $lang );
		}
		if ( 'both' === $mode ) {
			return Gawao_Review_I18n::front_label( 'disclosure_both', $lang );
		}

		return '';
	}

	/**
	 * Return CSS score-tier modifier class for a 0–10 rating.
	 *
	 * @param float $score Rating 0.0 – 10.0.
	 * @return string
	 */
	private static function get_score_tier_class( $score ) {
		if ( $score >= 8.5 ) {
			return 'grb-tier--high';
		}
		if ( $score >= 7.0 ) {
			return 'grb-tier--good';
		}
		if ( $score >= 5.0 ) {
			return 'grb-tier--mid';
		}
		return 'grb-tier--low';
	}

	/**
	 * Render `[gawao_review id="..." lang="" schema="" accent=""]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_review_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => '0',
				'lang'   => '',
				'schema' => '',
				'accent' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_review'
		);

		$review_id = absint( $atts['id'] );
		if ( 0 === $review_id ) {
			$review_id = (int) get_the_ID();
		}
		if ( $review_id <= 0 ) {
			return '';
		}

		$post = get_post( $review_id );
		if ( ! ( $post instanceof WP_Post ) ) {
			return '';
		}

		// Require published status on frontend (allow preview for editors in admin / block preview).
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $review_id ) ) {
			return '';
		}

		$data = Gawao_Review_CPT::get_review_data( $review_id );
		if ( Gawao_Review_CPT::POST_TYPE !== $post->post_type && '1' !== (string) $data['enabled'] ) {
			return '';
		}

		// Conditionally enqueue `< 7 KB` pure CSS stylesheet ONLY when a review actually renders.
		wp_enqueue_style( 'gawao-review-box-front' );

		$lang       = Gawao_Review_I18n::get_frontend_lang( sanitize_key( (string) $atts['lang'] ) );
		$accent     = self::resolve_accent_color( (string) $atts['accent'] );
		$badge_text = self::resolve_badge_text( $data, $lang );
		$price_disp = Gawao_Review_I18n::format_price_display( (string) $data['price'], (string) $data['currency'] );
		$score      = (float) $data['overall_score'];
		$tier_class = self::get_score_tier_class( $score );
		$disclosure = self::resolve_disclosure_text( $data, $lang );

		ob_start();
		?>
		<aside class="grb-card" style="--grb-accent:<?php echo esc_attr( $accent ); ?>;" aria-label="<?php echo esc_attr( $data['product_name'] ); ?>">
			<?php if ( '' !== $badge_text ) : ?>
				<div class="grb-badge">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z"/></svg>
					<span><?php echo esc_html( $badge_text ); ?></span>
				</div>
			<?php endif; ?>

			<div class="grb-head">
				<?php if ( '' !== $data['image_url'] ) : ?>
					<div class="grb-thumb">
						<img src="<?php echo esc_url( $data['image_url'] ); ?>" alt="<?php echo esc_attr( $data['product_name'] ); ?>" loading="lazy" decoding="async" />
					</div>
				<?php endif; ?>

				<div class="grb-identity">
					<h3 class="grb-title"><?php echo esc_html( $data['product_name'] ); ?></h3>
					<?php if ( '' !== $data['subtitle'] ) : ?>
						<p class="grb-subtitle"><?php echo esc_html( $data['subtitle'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $price_disp ) : ?>
						<div class="grb-price-pill">
							<span><?php echo esc_html( Gawao_Review_I18n::front_label( 'price_label', $lang ) ); ?>:</span>
							<strong><?php echo esc_html( $price_disp ); ?></strong>
						</div>
					<?php endif; ?>
				</div>

				<div class="grb-score-shield <?php echo esc_attr( $tier_class ); ?>">
					<div class="grb-score-num"><?php echo esc_html( number_format( $score, 1 ) ); ?></div>
					<div class="grb-score-max">/ 10</div>
					<div class="grb-score-cap"><?php echo esc_html( Gawao_Review_I18n::front_label( 'overall_score', $lang ) ); ?></div>
				</div>
			</div>

			<?php if ( '' !== trim( (string) $data['summary'] ) ) : ?>
				<div class="grb-verdict">
					<div class="grb-verdict-label"><?php echo esc_html( Gawao_Review_I18n::front_label( 'verdict', $lang ) ); ?></div>
					<p><?php echo nl2br( esc_html( $data['summary'] ) ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $data['criteria'] ) ) : ?>
				<div class="grb-criteria">
					<div class="grb-sec-label"><?php echo esc_html( Gawao_Review_I18n::front_label( 'score_breakdown', $lang ) ); ?></div>
					<div class="grb-bars">
						<?php foreach ( $data['criteria'] as $crit ) : ?>
							<?php
							$c_score = isset( $crit['score'] ) ? max( 0.0, min( 10.0, (float) $crit['score'] ) ) : 0.0;
							$c_pct   = round( $c_score * 10, 1 );
							?>
							<div class="grb-bar-item">
								<div class="grb-bar-top">
									<span class="grb-bar-name"><?php echo esc_html( (string) $crit['label'] ); ?></span>
									<strong class="grb-bar-val"><?php echo esc_html( number_format( $c_score, 1 ) ); ?></strong>
								</div>
								<div class="grb-bar-track" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $c_score ); ?>" aria-valuemin="0" aria-valuemax="10">
									<span class="grb-bar-fill <?php echo esc_attr( self::get_score_tier_class( $c_score ) ); ?>" style="width:<?php echo esc_attr( $c_pct . '%' ); ?>;"></span>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $data['pros'] ) || ! empty( $data['cons'] ) ) : ?>
				<div class="grb-split">
					<?php if ( ! empty( $data['pros'] ) ) : ?>
						<div class="grb-box grb-box--pros">
							<h4 class="grb-box-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
								<span><?php echo esc_html( Gawao_Review_I18n::front_label( 'pros', $lang ) ); ?></span>
							</h4>
							<ul class="grb-list">
								<?php foreach ( $data['pros'] as $pro ) : ?>
									<li><?php echo esc_html( $pro ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $data['cons'] ) ) : ?>
						<div class="grb-box grb-box--cons">
							<h4 class="grb-box-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/></svg>
								<span><?php echo esc_html( Gawao_Review_I18n::front_label( 'cons', $lang ) ); ?></span>
							</h4>
							<ul class="grb-list">
								<?php foreach ( $data['cons'] as $con ) : ?>
									<li><?php echo esc_html( $con ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $data['buy_if'] ) || ! empty( $data['skip_if'] ) ) : ?>
				<div class="grb-split grb-split--matrix">
					<?php if ( ! empty( $data['buy_if'] ) ) : ?>
						<div class="grb-box grb-box--buy">
							<h4 class="grb-box-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg>
								<span><?php echo esc_html( Gawao_Review_I18n::front_label( 'buy_if', $lang ) ); ?></span>
							</h4>
							<ul class="grb-list">
								<?php foreach ( $data['buy_if'] as $item ) : ?>
									<li><?php echo esc_html( $item ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $data['skip_if'] ) ) : ?>
						<div class="grb-box grb-box--skip">
							<h4 class="grb-box-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
								<span><?php echo esc_html( Gawao_Review_I18n::front_label( 'skip_if', $lang ) ); ?></span>
							</h4>
							<ul class="grb-list">
								<?php foreach ( $data['skip_if'] as $item ) : ?>
									<li><?php echo esc_html( $item ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $data['specs'] ) ) : ?>
				<div class="grb-specs-wrap">
					<h4 class="grb-sec-label"><?php echo esc_html( Gawao_Review_I18n::front_label( 'specs', $lang ) ); ?></h4>
					<table class="grb-specs">
						<tbody>
							<?php foreach ( $data['specs'] as $spec ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( (string) $spec['key'] ); ?></th>
									<td><?php echo esc_html( (string) $spec['value'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $data['ctas'] ) ) : ?>
				<div class="grb-ctas">
					<?php foreach ( $data['ctas'] as $idx => $cta ) : ?>
						<?php
						$btn_label = '' !== trim( (string) $cta['label'] ) ? (string) $cta['label'] : Gawao_Review_I18n::front_label( 'check_price', $lang );
						$rel_parts = array_filter( array_merge( array( 'noopener' ), explode( ' ', trim( (string) $cta['rel'] ) ) ) );
						$rel_attr  = implode( ' ', array_unique( $rel_parts ) );
						$is_pri    = ( 0 === $idx );
						?>
						<a
							href="<?php echo esc_url( (string) $cta['url'] ); ?>"
							class="grb-btn <?php echo $is_pri ? 'grb-btn--primary' : 'grb-btn--secondary'; ?>"
							target="_blank"
							rel="<?php echo esc_attr( $rel_attr ); ?>"
						>
							<span><?php echo esc_html( $btn_label ); ?></span>
							<?php if ( '' !== trim( (string) $cta['price'] ) ) : ?>
								<em class="grb-btn-price"><?php echo esc_html( (string) $cta['price'] ); ?></em>
							<?php endif; ?>
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $disclosure ) : ?>
				<div class="grb-disclosure"><?php echo esc_html( $disclosure ); ?></div>
			<?php endif; ?>
		</aside>
		<?php

		$schema_html = self::maybe_build_schema_script( $review_id, $post, $data, sanitize_key( (string) $atts['schema'] ) );

		return (string) ob_get_clean() . $schema_html;
	}

	/**
	 * Render side-by-side comparison matrix `[gawao_comparison ids="101,102,103" lang="" accent="" title=""]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_comparison_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'    => '',
				'lang'   => '',
				'accent' => '',
				'title'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_comparison'
		);

		$raw_ids = preg_split( '/[\s,]+/', (string) $atts['ids'], -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $raw_ids ) || empty( $raw_ids ) ) {
			return '';
		}

		$items = array();
		foreach ( $raw_ids as $raw_id ) {
			$pid = absint( $raw_id );
			if ( $pid <= 0 || isset( $items[ $pid ] ) ) {
				continue;
			}
			$p = get_post( $pid );
			if ( ! ( $p instanceof WP_Post ) ) {
				continue;
			}
			if ( 'publish' !== $p->post_status && ! current_user_can( 'edit_post', $pid ) ) {
				continue;
			}
			$d = Gawao_Review_CPT::get_review_data( $pid );
			if ( Gawao_Review_CPT::POST_TYPE !== $p->post_type && '1' !== (string) $d['enabled'] ) {
				continue;
			}
			$items[ $pid ] = $d;
			if ( count( $items ) >= 4 ) {
				break;
			}
		}

		if ( empty( $items ) ) {
			return '';
		}

		wp_enqueue_style( 'gawao-review-box-front' );

		$lang    = Gawao_Review_I18n::get_frontend_lang( sanitize_key( (string) $atts['lang'] ) );
		$accent  = self::resolve_accent_color( (string) $atts['accent'] );
		$heading = '' !== trim( (string) $atts['title'] ) ? sanitize_text_field( (string) $atts['title'] ) : Gawao_Review_I18n::front_label( 'comparison_title', $lang );

		// Build ordered union of unique Spec Keys across all compared items.
		$spec_keys = array();
		$spec_maps = array();
		foreach ( $items as $pid => $d ) {
			$spec_maps[ $pid ] = array();
			foreach ( $d['specs'] as $sp ) {
				$k = trim( (string) $sp['key'] );
				if ( '' === $k ) {
					continue;
				}
				if ( ! in_array( $k, $spec_keys, true ) ) {
					$spec_keys[] = $k;
				}
				$spec_maps[ $pid ][ $k ] = (string) $sp['value'];
			}
		}

		ob_start();
		?>
		<section class="grb-cmp" style="--grb-accent:<?php echo esc_attr( $accent ); ?>;" aria-label="<?php echo esc_attr( $heading ); ?>">
			<div class="grb-cmp-head">
				<h3 class="grb-cmp-title"><?php echo esc_html( $heading ); ?></h3>
			</div>

			<div class="grb-cmp-scroll">
				<table class="grb-cmp-table">
					<thead>
						<tr>
							<th class="grb-cmp-label-col"><?php echo esc_html( Gawao_Review_I18n::front_label( 'spec_column', $lang ) ); ?></th>
							<?php foreach ( $items as $pid => $d ) : ?>
								<?php
								$b_txt = self::resolve_badge_text( $d, $lang );
								$score = (float) $d['overall_score'];
								?>
								<th class="grb-cmp-prod-col <?php echo '' !== $b_txt ? 'is-featured' : ''; ?>">
									<?php if ( '' !== $b_txt ) : ?>
										<span class="grb-cmp-badge"><?php echo esc_html( $b_txt ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $d['image_url'] ) : ?>
										<div class="grb-cmp-img">
											<img src="<?php echo esc_url( $d['image_url'] ); ?>" alt="<?php echo esc_attr( $d['product_name'] ); ?>" loading="lazy" decoding="async" />
										</div>
									<?php endif; ?>
									<div class="grb-cmp-name"><?php echo esc_html( $d['product_name'] ); ?></div>
									<?php if ( '' !== $d['subtitle'] ) : ?>
										<div class="grb-cmp-sub"><?php echo esc_html( $d['subtitle'] ); ?></div>
									<?php endif; ?>
								</th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<tr>
							<th scope="row"><?php echo esc_html( Gawao_Review_I18n::front_label( 'overall_score', $lang ) ); ?></th>
							<?php foreach ( $items as $d ) : ?>
								<?php $sc = (float) $d['overall_score']; ?>
								<td>
									<span class="grb-cmp-score <?php echo esc_attr( self::get_score_tier_class( $sc ) ); ?>">
										<?php echo esc_html( number_format( $sc, 1 ) ); ?> <small>/ 10</small>
									</span>
								</td>
							<?php endforeach; ?>
						</tr>

						<tr>
							<th scope="row"><?php echo esc_html( Gawao_Review_I18n::front_label( 'price_label', $lang ) ); ?></th>
							<?php foreach ( $items as $d ) : ?>
								<?php $pr = Gawao_Review_I18n::format_price_display( (string) $d['price'], (string) $d['currency'] ); ?>
								<td><strong><?php echo '' !== $pr ? esc_html( $pr ) : '&mdash;'; ?></strong></td>
							<?php endforeach; ?>
						</tr>

						<?php foreach ( $spec_keys as $s_key ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $s_key ); ?></th>
								<?php foreach ( $items as $pid => $d ) : ?>
									<?php $val = isset( $spec_maps[ $pid ][ $s_key ] ) && '' !== trim( $spec_maps[ $pid ][ $s_key ] ) ? $spec_maps[ $pid ][ $s_key ] : ''; ?>
									<td><?php echo '' !== $val ? esc_html( $val ) : '&mdash;'; ?></td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>

						<tr>
							<th scope="row"><?php echo esc_html( Gawao_Review_I18n::front_label( 'pros', $lang ) ); ?></th>
							<?php foreach ( $items as $d ) : ?>
								<td>
									<?php if ( ! empty( $d['pros'] ) ) : ?>
										<ul class="grb-cmp-pros">
											<?php foreach ( array_slice( $d['pros'], 0, 3 ) as $p_item ) : ?>
												<li><?php echo esc_html( $p_item ); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>

						<tr class="grb-cmp-cta-row">
							<th scope="row"><?php echo esc_html( Gawao_Review_I18n::front_label( 'check_price', $lang ) ); ?></th>
							<?php foreach ( $items as $d ) : ?>
								<td>
									<?php if ( ! empty( $d['ctas'] ) ) : ?>
										<?php
										$c0    = $d['ctas'][0];
										$c_lbl = '' !== trim( (string) $c0['label'] ) ? (string) $c0['label'] : Gawao_Review_I18n::front_label( 'check_price', $lang );
										$c_rel = implode( ' ', array_unique( array_filter( array_merge( array( 'noopener' ), explode( ' ', trim( (string) $c0['rel'] ) ) ) ) ) );
										?>
										<a href="<?php echo esc_url( (string) $c0['url'] ); ?>" class="grb-btn grb-btn--primary grb-btn--sm" target="_blank" rel="<?php echo esc_attr( $c_rel ); ?>">
											<span><?php echo esc_html( $c_lbl ); ?></span>
											<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>
										</a>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					</tbody>
				</table>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Build Google-Compliant `Product` or `SoftwareApplication` + nested `Review` JSON-LD Schema
	 * including `positiveNotes` and `negativeNotes` ItemList for Google Pros/Cons Rich Results.
	 *
	 * @param int                  $review_id       Review or post ID.
	 * @param WP_Post              $post            Post object.
	 * @param array<string, mixed> $data            Normalized review data.
	 * @param string               $shortcode_param Optional shortcode `schema="on|off|auto"`.
	 * @return string
	 */
	private static function maybe_build_schema_script( $review_id, $post, $data, $shortcode_param = '' ) {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return '';
		}

		// Never emit schema for `EditorialOnly` (e.g. crypto tokens, market commentary, unsupported schema types).
		if ( 'EditorialOnly' === $data['category_type'] ) {
			return '';
		}

		// Prevent duplicate emission for the same review ID on one page.
		if ( isset( self::$emitted_schema_ids[ $review_id ] ) ) {
			return '';
		}

		$settings = gawao_review_box_get_settings();
		$mode     = isset( $settings['schema_mode'] ) ? (string) $settings['schema_mode'] : 'auto';

		if ( in_array( $data['schema_override'], array( 'on', 'off' ), true ) ) {
			$mode = $data['schema_override'];
		}
		if ( in_array( $shortcode_param, array( 'on', 'off', 'auto' ), true ) ) {
			$mode = $shortcode_param;
		}

		if ( 'off' === $mode ) {
			return '';
		}

		if ( 'auto' === $mode && self::has_external_seo_product_schema() ) {
			return '';
		}

		$should_output = (bool) apply_filters( 'gawao_review_box_should_output_schema', true, $review_id, $data );
		if ( ! $should_output ) {
			return '';
		}

		self::$emitted_schema_ids[ $review_id ] = true;

		$host_post_id = is_singular() ? (int) get_queried_object_id() : $review_id;
		$host_post    = get_post( $host_post_id );
		if ( ! ( $host_post instanceof WP_Post ) ) {
			$host_post = $post;
		}

		$author_name = get_the_author_meta( 'display_name', (int) $host_post->post_author );
		$author_node = '' !== trim( (string) $author_name )
			? array(
				'@type' => 'Person',
				'name'  => $author_name,
			)
			: array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			);

		$rating_val = max( 1.0, min( 10.0, (float) $data['overall_score'] ) );

		$review_node = array(
			'@type'         => 'Review',
			'name'          => $data['product_name'],
			'datePublished' => get_the_date( DATE_W3C, $host_post ),
			'dateModified'  => get_the_modified_date( DATE_W3C, $host_post ),
			'author'        => $author_node,
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			),
			'reviewRating'  => array(
				'@type'       => 'Rating',
				'ratingValue' => number_format( $rating_val, 1, '.', '' ),
				'bestRating'  => '10',
				'worstRating' => '1',
			),
		);

		if ( '' !== trim( (string) $data['summary'] ) ) {
			$review_node['reviewBody'] = $data['summary'];
		}

		if ( ! empty( $data['pros'] ) ) {
			$pos_items = array();
			$pos_idx   = 1;
			foreach ( $data['pros'] as $pro_text ) {
				$pos_items[] = array(
					'@type'    => 'ListItem',
					'position' => $pos_idx++,
					'name'     => $pro_text,
				);
			}
			$review_node['positiveNotes'] = array(
				'@type'           => 'ItemList',
				'itemListElement' => $pos_items,
			);
		}

		if ( ! empty( $data['cons'] ) ) {
			$neg_items = array();
			$neg_idx   = 1;
			foreach ( $data['cons'] as $con_text ) {
				$neg_items[] = array(
					'@type'    => 'ListItem',
					'position' => $neg_idx++,
					'name'     => $con_text,
				);
			}
			$review_node['negativeNotes'] = array(
				'@type'           => 'ItemList',
				'itemListElement' => $neg_items,
			);
		}

		$schema_type = ( 'SoftwareApplication' === $data['category_type'] ) ? 'SoftwareApplication' : 'Product';

		$root = array(
			'@context' => 'https://schema.org',
			'@type'    => $schema_type,
			'name'     => $data['product_name'],
		);

		if ( '' !== trim( (string) $data['summary'] ) ) {
			$root['description'] = $data['summary'];
		}
		if ( '' !== $data['image_url'] ) {
			$root['image'] = array( $data['image_url'] );
		}

		if ( 'SoftwareApplication' === $schema_type ) {
			$root['applicationCategory'] = '' !== trim( (string) $data['app_category'] ) ? $data['app_category'] : 'BusinessApplication';
			$root['operatingSystem']     = '' !== trim( (string) $data['operating_system'] ) ? $data['operating_system'] : 'Web';
		} elseif ( '' !== trim( (string) $data['subtitle'] ) ) {
			$brand_parts   = preg_split( '/[·|—\-]/u', (string) $data['subtitle'] );
			$brand_name    = is_array( $brand_parts ) && '' !== trim( $brand_parts[0] ) ? trim( $brand_parts[0] ) : trim( (string) $data['subtitle'] );
			$root['brand'] = array(
				'@type' => 'Brand',
				'name'  => $brand_name,
			);
		}

		// Attach Offer if a clean numeric price can be parsed (or Free -> 0).
		$numeric_price = self::extract_numeric_price( (string) $data['price'] );
		if ( null !== $numeric_price ) {
			$offer_url = ! empty( $data['ctas'] ) && ! empty( $data['ctas'][0]['url'] )
				? (string) $data['ctas'][0]['url']
				: (string) get_permalink( $host_post );

			$root['offers'] = array(
				'@type'         => 'Offer',
				'price'         => $numeric_price,
				'priceCurrency' => $data['currency'],
				'availability'  => 'https://schema.org/InStock',
				'url'           => $offer_url,
			);
		}

		$root['review'] = $review_node;

		$json = wp_json_encode( $root, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $json ) || '' === $json ) {
			return '';
		}

		return "\n" . '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}

	/**
	 * Parse a clean numeric price string for Schema `Offer.price`, or null if non-numeric.
	 *
	 * @param string $raw_price Display price string.
	 * @return string|null
	 */
	private static function extract_numeric_price( $raw_price ) {
		$trim = trim( $raw_price );
		if ( '' === $trim ) {
			return null;
		}
		if ( preg_match( '/^(free|ฟรี)$/iu', $trim ) ) {
			return '0';
		}
		if ( preg_match( '/([0-9][0-9,]*(?:\.[0-9]{1,2})?)/', $trim, $m ) ) {
			$normalized = str_replace( ',', '', $m[1] );
			if ( is_numeric( $normalized ) ) {
				return $normalized;
			}
		}
		return null;
	}

	/**
	 * Duplicate Schema Guard (`auto` mode): detect if Rank Math, Yoast, or WooCommerce
	 * already outputs a Product / SoftwareApplication rich snippet on the current singular post.
	 *
	 * @return bool
	 */
	private static function has_external_seo_product_schema() {
		if ( ! is_singular() ) {
			return false;
		}

		$queried_id = (int) get_queried_object_id();
		if ( $queried_id <= 0 ) {
			return false;
		}

		if ( 'product' === get_post_type( $queried_id ) ) {
			return true;
		}

		// Rank Math rich snippet postmeta check.
		$rm_snippet = strtolower( (string) get_post_meta( $queried_id, 'rank_math_rich_snippet', true ) );
		if ( in_array( $rm_snippet, array( 'product', 'software', 'review' ), true ) ) {
			return true;
		}

		// Rank Math Pro / Schema Generator custom schema meta check.
		$rm_schemas = get_post_meta( $queried_id, 'rank_math_schema_Product', true );
		if ( ! empty( $rm_schemas ) ) {
			return true;
		}

		// Yoast SEO schema page type check.
		$yoast_type = strtolower( (string) get_post_meta( $queried_id, '_yoast_wpseo_schema_page_type', true ) );
		if ( false !== strpos( $yoast_type, 'product' ) ) {
			return true;
		}

		return false;
	}
}
