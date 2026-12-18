<?php
/**
 * Module 1: Accessible FAQ Accordion + Instant Live Filter + Aggregated FAQPage JSON-LD Schema
 *
 * @package Gawao_Interactive_Blocks
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_IB_FAQ {

	/**
	 * Temporary collector used while evaluating nested `[gawao_faq_item]` shortcodes.
	 *
	 * @var array<int,array{q:string,a:string}>|null
	 */
	private static $current_items = null;

	/**
	 * Aggregated FAQ entries across the current request for `FAQPage` JSON-LD output.
	 *
	 * @var array<string,array{q:string,a:string,force:bool}>
	 */
	private static $schema_items = array();

	/**
	 * Monotonic instance counter for unique ARIA IDs on a single page.
	 *
	 * @var int
	 */
	private static $instance_id = 0;

	/**
	 * Whether Rank Math or Yoast SEO already emitted an `FAQPage` schema node in `<head>`.
	 *
	 * @var bool
	 */
	private static $seo_plugin_faq_detected = false;

	/**
	 * Boot hooks for SEO coexistence detection and footer JSON-LD output.
	 */
	public static function init() {
		// Non-destructive inspection of Rank Math & Yoast JSON-LD graphs in <head> (runs before wp_footer).
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'inspect_rank_math_graph' ), 99 );
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'inspect_yoast_graph' ), 99 );

		add_action( 'wp_footer', array( __CLASS__, 'output_faq_schema' ), 99 );
	}

	/**
	 * Inspect Rank Math JSON-LD array without modifying it.
	 *
	 * @param mixed $data Rank Math JSON-LD graph array.
	 * @return mixed
	 */
	public static function inspect_rank_math_graph( $data ) {
		if ( is_array( $data ) && self::graph_contains_faqpage( $data ) ) {
			self::$seo_plugin_faq_detected = true;
		}
		return $data;
	}

	/**
	 * Inspect Yoast SEO JSON-LD graph array without modifying it.
	 *
	 * @param mixed $graph Yoast schema graph array.
	 * @return mixed
	 */
	public static function inspect_yoast_graph( $graph ) {
		if ( is_array( $graph ) && self::graph_contains_faqpage( $graph ) ) {
			self::$seo_plugin_faq_detected = true;
		}
		return $graph;
	}

	/**
	 * Recursively check if a JSON-LD array already contains `"@type": "FAQPage"`.
	 *
	 * @param array<mixed> $node Graph array or node.
	 * @return bool
	 */
	private static function graph_contains_faqpage( array $node ) {
		foreach ( $node as $k => $v ) {
			if ( '@type' === $k ) {
				if ( is_string( $v ) && 'FAQPage' === $v ) {
					return true;
				}
				if ( is_array( $v ) && in_array( 'FAQPage', $v, true ) ) {
					return true;
				}
			} elseif ( is_array( $v ) && self::graph_contains_faqpage( $v ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Shortcode handler for `[gawao_faq]` and `[gawao_ib_faq]`.
	 *
	 * @param array<string,mixed>|string $atts    Shortcode attributes.
	 * @param string|null                $content Enclosed `[gawao_faq_item]` shortcodes.
	 * @return string
	 */
	public static function render_shortcode( $atts, $content = null ) {
		$settings = Gawao_Interactive_Blocks::get_settings();
		$atts     = shortcode_atts(
			array(
				'title'      => '',
				'layout'     => $settings['default_faq_layout'],
				'search'     => $settings['default_faq_search'],
				'schema'     => $settings['schema_policy'],
				'open_first' => 'no',
			),
			$atts,
			'gawao_faq'
		);

		$prev_collector      = self::$current_items;
		self::$current_items = array();

		if ( null !== $content && '' !== trim( $content ) ) {
			do_shortcode( $content );
		}

		$items               = self::$current_items;
		self::$current_items = $prev_collector;

		return self::render_faq_markup( $items, $atts );
	}

	/**
	 * Nested shortcode handler for `[gawao_faq_item q="..." a="..."]...[/gawao_faq_item]`.
	 *
	 * @param array<string,mixed>|string $atts    Item attributes.
	 * @param string|null                $content Optional rich HTML answer body.
	 * @return string
	 */
	public static function render_item_shortcode( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'q'        => '',
				'question' => '',
				'a'        => '',
				'answer'   => '',
			),
			$atts,
			'gawao_faq_item'
		);

		$question = '' !== trim( (string) $atts['q'] ) ? (string) $atts['q'] : (string) $atts['question'];
		$answer   = '';

		if ( null !== $content && '' !== trim( $content ) ) {
			$answer = do_shortcode( $content );
		} elseif ( '' !== trim( (string) $atts['a'] ) ) {
			$answer = (string) $atts['a'];
		} else {
			$answer = (string) $atts['answer'];
		}

		$question = trim( wp_strip_all_tags( $question ) );
		$answer   = trim( $answer );

		if ( '' !== $question && '' !== $answer && is_array( self::$current_items ) ) {
			self::$current_items[] = array(
				'q' => $question,
				'a' => $answer,
			);
		}

		return '';
	}

	/**
	 * Dynamic Gutenberg block callback for `gawao/faq-accordion`.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$settings = Gawao_Interactive_Blocks::get_settings();
		$title    = isset( $attributes['title'] ) ? sanitize_text_field( (string) $attributes['title'] ) : '';
		$layout   = isset( $attributes['layout'] ) ? sanitize_key( (string) $attributes['layout'] ) : $settings['default_faq_layout'];
		$search   = isset( $attributes['search'] ) ? sanitize_key( (string) $attributes['search'] ) : $settings['default_faq_search'];
		$schema   = isset( $attributes['schema'] ) ? sanitize_key( (string) $attributes['schema'] ) : $settings['schema_policy'];
		$open     = ! empty( $attributes['openFirst'] ) ? 'yes' : 'no';

		$items = array();
		if ( ! empty( $attributes['items'] ) && is_array( $attributes['items'] ) ) {
			foreach ( $attributes['items'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$q = isset( $row['q'] ) ? trim( wp_strip_all_tags( (string) $row['q'] ) ) : '';
				$a = isset( $row['a'] ) ? trim( (string) $row['a'] ) : '';
				if ( '' !== $q && '' !== $a ) {
					$items[] = array(
						'q' => $q,
						'a' => $a,
					);
				}
			}
		} elseif ( ! empty( $attributes['itemsText'] ) && is_string( $attributes['itemsText'] ) ) {
			$lines = preg_split( '/\r\n|\r|\n/', trim( $attributes['itemsText'] ) );
			if ( is_array( $lines ) ) {
				foreach ( $lines as $line ) {
					$line = trim( $line );
					if ( '' === $line || false === strpos( $line, '::' ) ) {
						continue;
					}
					$parts = explode( '::', $line, 2 );
					$q     = trim( wp_strip_all_tags( $parts[0] ) );
					$a     = trim( $parts[1] );
					if ( '' !== $q && '' !== $a ) {
						$items[] = array(
							'q' => $q,
							'a' => $a,
						);
					}
				}
			}
		}

		return self::render_faq_markup(
			$items,
			array(
				'title'      => $title,
				'layout'     => $layout,
				'search'     => $search,
				'schema'     => $schema,
				'open_first' => $open,
			)
		);
	}

	/**
	 * Render accessible FAQ accordion HTML and register schema entries.
	 *
	 * @param array<int,array{q:string,a:string}> $items Question/answer pairs.
	 * @param array<string,string>                $args  Display options.
	 * @return string
	 */
	public static function render_faq_markup( array $items, array $args ) {
		if ( empty( $items ) ) {
			return '';
		}

		Gawao_Interactive_Blocks::enqueue_frontend_assets();

		++self::$instance_id;
		$uid = 'gib-faq-' . self::$instance_id;

		$layout = isset( $args['layout'] ) && 'grid' === $args['layout'] ? 'grid' : 'stack';
		$search = isset( $args['search'] ) ? strtolower( trim( (string) $args['search'] ) ) : 'auto';
		$schema = isset( $args['schema'] ) ? strtolower( trim( (string) $args['schema'] ) ) : 'auto';
		$open_1 = isset( $args['open_first'] ) && in_array( strtolower( (string) $args['open_first'] ), array( 'yes', '1', 'true' ), true );

		$show_search = ( 'yes' === $search ) || ( 'auto' === $search && count( $items ) >= 6 );

		$title = isset( $args['title'] ) ? trim( (string) $args['title'] ) : '';
		if ( 'auto' === strtolower( $title ) ) {
			$title = Gawao_IB_I18n::front( 'faq_heading' );
		}

		// Queue schema entries for footer aggregation unless disabled (`schema="no"`).
		if ( 'no' !== $schema && ! is_admin() ) {
			$force = ( 'yes' === $schema );
			foreach ( $items as $item ) {
				$hash = md5( strtolower( $item['q'] ) );
				if ( ! isset( self::$schema_items[ $hash ] ) ) {
					self::$schema_items[ $hash ] = array(
						'q'     => $item['q'],
						'a'     => $item['a'],
						'force' => $force,
					);
				} elseif ( $force ) {
					self::$schema_items[ $hash ]['force'] = true;
				}
			}
		}

		$settings   = Gawao_Interactive_Blocks::get_settings();
		$theme_mode = isset( $settings['dark_mode'] ) ? $settings['dark_mode'] : 'auto';

		ob_start();
		?>
		<section class="gib-box gib-faq gib-faq--<?php echo esc_attr( $layout ); ?> gib-theme--<?php echo esc_attr( $theme_mode ); ?>" id="<?php echo esc_attr( $uid ); ?>">
			<?php if ( '' !== $title || $show_search ) : ?>
				<div class="gib-faq-head">
					<?php if ( '' !== $title ) : ?>
						<h3 class="gib-title"><?php echo esc_html( $title ); ?></h3>
					<?php endif; ?>
					<?php if ( $show_search ) : ?>
						<div class="gib-faq-search">
							<input type="search" class="gib-faq-input" placeholder="<?php echo esc_attr( Gawao_IB_I18n::front( 'search_placeholder' ) ); ?>" aria-label="<?php echo esc_attr( Gawao_IB_I18n::front( 'search_placeholder' ) ); ?>" />
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="gib-faq-list">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$is_open  = ( 0 === $index && $open_1 );
					$btn_id   = $uid . '-q-' . $index;
					$panel_id = $uid . '-a-' . $index;
					$ans_html = wp_kses_post( wpautop( $item['a'] ) );
					?>
					<div class="gib-faq-item<?php echo $is_open ? ' is-open' : ''; ?>">
						<button type="button" class="gib-faq-q" id="<?php echo esc_attr( $btn_id ); ?>" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
							<span class="gib-faq-qt"><?php echo esc_html( $item['q'] ); ?></span>
							<span class="gib-faq-ic" aria-hidden="true"></span>
						</button>
						<div class="gib-faq-a" id="<?php echo esc_attr( $panel_id ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $btn_id ); ?>"<?php echo $is_open ? '' : ' hidden'; ?>>
							<div class="gib-faq-ab"><?php echo $ans_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $show_search ) : ?>
				<p class="gib-faq-empty" hidden><?php echo esc_html( Gawao_IB_I18n::front( 'no_results' ) ); ?></p>
			<?php endif; ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Output a single aggregated Google `FAQPage` JSON-LD block in `wp_footer`.
	 */
	public static function output_faq_schema() {
		if ( empty( self::$schema_items ) || is_admin() || is_feed() ) {
			return;
		}

		$settings = Gawao_Interactive_Blocks::get_settings();
		$policy   = isset( $settings['schema_policy'] ) ? $settings['schema_policy'] : 'auto';

		$any_forced = false;
		foreach ( self::$schema_items as $entry ) {
			if ( ! empty( $entry['force'] ) ) {
				$any_forced = true;
				break;
			}
		}

		if ( 'no' === $policy && ! $any_forced ) {
			return;
		}

		if ( ! $any_forced && 'yes' !== $policy && self::has_conflicting_faq_schema() ) {
			return;
		}

		$entities = array();
		foreach ( self::$schema_items as $entry ) {
			$clean_a = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $entry['a'] ) ) );
			if ( '' === $entry['q'] || '' === $clean_a ) {
				continue;
			}
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $entry['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $clean_a,
				),
			);
		}

		if ( empty( $entities ) ) {
			return;
		}

		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);

		echo "\n" . '<script type="application/ld+json" class="gawao-ib-faq-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

	/**
	 * Check whether Rank Math, Yoast SEO, or raw post markup already emits an `FAQPage` schema.
	 *
	 * @return bool
	 */
	private static function has_conflicting_faq_schema() {
		if ( self::$seo_plugin_faq_detected ) {
			return true;
		}

		$post_id = get_queried_object_id();
		if ( $post_id <= 0 ) {
			$post_id = (int) get_the_ID();
		}

		if ( $post_id > 0 ) {
			// Rank Math Custom Schema meta check.
			$rm_meta = get_post_meta( $post_id, 'rank_math_schema_FAQPage', true );
			if ( ! empty( $rm_meta ) ) {
				return true;
			}

			$post = get_post( $post_id );
			if ( $post instanceof WP_Post && '' !== $post->post_content ) {
				$raw = $post->post_content;
				if (
					false !== strpos( $raw, 'wp:rank-math/faq-block' ) ||
					false !== strpos( $raw, 'wp:yoast/faq-block' ) ||
					( false !== strpos( $raw, 'application/ld+json' ) && false !== strpos( $raw, 'FAQPage' ) )
				) {
					return true;
				}
			}
		}

		return (bool) apply_filters( 'gawao_ib_skip_faq_schema', false, $post_id );
	}
}
