<?php
/**
 * Module 2: Persistent Interactive Checklist (`localStorage` — Zero Cookies, Zero DB Writes)
 *
 * @package Gawao_Interactive_Blocks
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_IB_Checklist {

	/**
	 * Monotonic instance counter on the current page.
	 *
	 * @var int
	 */
	private static $instance_id = 0;

	/**
	 * Shortcode callback for `[gawao_checklist]` and `[gawao_ib_checklist]`.
	 *
	 * @param array<string,mixed>|string $atts    Shortcode attributes.
	 * @param string|null                $content Newline-separated checklist items.
	 * @return string
	 */
	public static function render_shortcode( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'title' => '',
				'items' => '',
				'reset' => 'yes',
			),
			$atts,
			'gawao_ib_checklist'
		);

		$raw_source = ( null !== $content && '' !== trim( $content ) ) ? (string) $content : (string) $atts['items'];
		$items      = self::parse_items( $raw_source );

		return self::render_checklist_markup(
			$items,
			array(
				'id'    => (string) $atts['id'],
				'title' => (string) $atts['title'],
				'reset' => (string) $atts['reset'],
			)
		);
	}

	/**
	 * Dynamic Gutenberg block callback for `gawao/checklist`.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$id         = isset( $attributes['checklistId'] ) ? sanitize_title( (string) $attributes['checklistId'] ) : '';
		$title      = isset( $attributes['title'] ) ? sanitize_text_field( (string) $attributes['title'] ) : '';
		$show_reset = ( ! isset( $attributes['showReset'] ) || ! empty( $attributes['showReset'] ) ) ? 'yes' : 'no';
		$items_text = isset( $attributes['itemsText'] ) ? (string) $attributes['itemsText'] : '';
		$items      = self::parse_items( $items_text );

		return self::render_checklist_markup(
			$items,
			array(
				'id'    => $id,
				'title' => $title,
				'reset' => $show_reset,
			)
		);
	}

	/**
	 * Parse checklist items from shortcode body (handles wpautop `<p>`, `<br>`, `<li>`, `\n`, or `|` separators).
	 *
	 * @param string $raw Raw content string.
	 * @return string[]
	 */
	public static function parse_items( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return array();
		}

		// Normalize HTML block/line-break boundaries from wpautop or TinyMCE lists into newlines.
		$normalized = preg_replace( '/<br\s*\/?>/i', "\n", $raw );
		$normalized = preg_replace( '/<\/(p|li|div)>/i', "\n", (string) $normalized );
		$normalized = preg_replace( '/<(p|ul|ol|li|div)[^>]*>/i', '', (string) $normalized );

		// Support literal `\n` sequence typed inside single-line attributes/previews.
		if ( false === strpos( (string) $normalized, "\n" ) && false !== strpos( (string) $normalized, '\n' ) ) {
			$normalized = str_replace( '\n', "\n", (string) $normalized );
		}

		if ( false === strpos( (string) $normalized, "\n" ) && false !== strpos( (string) $normalized, '|' ) ) {
			$lines = explode( '|', (string) $normalized );
		} else {
			$lines = preg_split( '/\r\n|\r|\n/', (string) $normalized );
		}

		if ( ! is_array( $lines ) ) {
			return array();
		}

		$allowed_inline = array(
			'code'   => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);

		$items = array();
		foreach ( $lines as $line ) {
			$clean = trim( $line );
			if ( '' === $clean ) {
				continue;
			}
			// Strip leading markdown bullets like `- [ ] `, `- [x] `, `* `, `- `.
			$clean = (string) preg_replace( '/^(?:[-*+]\s*(?:\[[ xX]\]\s*)?|\d+\.\s+)/u', '', $clean );
			$clean = trim( wp_kses( $clean, $allowed_inline ) );
			if ( '' !== $clean ) {
				$items[] = $clean;
			}
		}

		return $items;
	}

	/**
	 * Render checklist card HTML.
	 *
	 * @param string[]             $items Sanitized checklist item HTML strings.
	 * @param array<string,string> $args  Display configuration (`id`, `title`, `reset`).
	 * @return string
	 */
	public static function render_checklist_markup( array $items, array $args ) {
		if ( empty( $items ) ) {
			return '';
		}

		Gawao_Interactive_Blocks::enqueue_frontend_assets();

		++self::$instance_id;
		$total = count( $items );
		$title = isset( $args['title'] ) ? trim( sanitize_text_field( $args['title'] ) ) : '';
		$slug  = isset( $args['id'] ) ? sanitize_key( str_replace( '-', '_', sanitize_title( $args['id'] ) ) ) : '';

		if ( '' === $slug ) {
			$seed = '' !== $title ? $title : implode( '|', $items );
			$slug = substr( md5( $seed ), 0, 10 );
		}

		$post_id     = (int) get_queried_object_id();
		$storage_key = 'gib_cl_' . ( $post_id > 0 ? $post_id : 0 ) . '_' . $slug;
		$show_reset  = ! isset( $args['reset'] ) || ! in_array( strtolower( $args['reset'] ), array( 'no', '0', 'false' ), true );

		$settings   = Gawao_Interactive_Blocks::get_settings();
		$theme_mode = isset( $settings['dark_mode'] ) ? $settings['dark_mode'] : 'auto';
		$uid        = 'gib-cl-' . self::$instance_id;

		ob_start();
		?>
		<section class="gib-box gib-cl gib-theme--<?php echo esc_attr( $theme_mode ); ?>" id="<?php echo esc_attr( $uid ); ?>" data-key="<?php echo esc_attr( $storage_key ); ?>" data-total="<?php echo esc_attr( (string) $total ); ?>">
			<div class="gib-cl-head">
				<div class="gib-cl-meta">
					<?php if ( '' !== $title ) : ?>
						<h3 class="gib-title"><?php echo esc_html( $title ); ?></h3>
					<?php endif; ?>
					<div class="gib-cl-stat">
						<span class="gib-cl-count">0 / <?php echo esc_html( (string) $total ); ?> (0%)</span>
						<span class="gib-cl-lbl"><?php echo esc_html( Gawao_IB_I18n::front( 'completed' ) ); ?></span>
					</div>
				</div>
				<?php if ( $show_reset ) : ?>
					<button type="button" class="gib-btn-ghost gib-cl-reset"><?php echo esc_html( Gawao_IB_I18n::front( 'reset_progress' ) ); ?></button>
				<?php endif; ?>
			</div>

			<div class="gib-prog" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php echo esc_attr( Gawao_IB_I18n::front( 'completed' ) ); ?>">
				<div class="gib-prog-bar" style="width:0%"></div>
			</div>

			<ul class="gib-cl-list">
				<?php foreach ( $items as $idx => $item_html ) : ?>
					<li class="gib-cl-li">
						<label class="gib-cl-row">
							<input type="checkbox" class="gib-cl-cb" data-idx="<?php echo esc_attr( (string) $idx ); ?>" />
							<span class="gib-cl-box" aria-hidden="true"></span>
							<span class="gib-cl-txt"><?php echo $item_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
