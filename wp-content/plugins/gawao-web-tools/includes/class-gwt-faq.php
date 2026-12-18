<?php
/**
 * Gawao Web Tools — Editorial Guide & Interactive FAQ Accordion Transformer
 *
 * Automatically upgrades trailing `<h2>` guide + `<h3>` FAQ blocks below `[gawao_tool]`
 * into a clean, human-crafted 2-column Editorial Guide + Hairline `<details>` Accordion,
 * converts stray backticks into `<code class="gwt-inline-code">`, and extracts Q&A pairs
 * for Google `FAQPage` JSON-LD Schema.
 *
 * @package Gawao_Web_Tools
 * @since 1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_FAQ {

	/**
	 * Hook into `the_content` after `wpautop` (10) and `do_shortcode` (11).
	 */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'transform_tool_doc_content' ), 15 );
	}

	/**
	 * Convert stray inline markdown backticks `` `code` `` into `<code class="gwt-inline-code">code</code>`
	 * and normalize inline `<code>` tags outside `<pre>`.
	 *
	 * @param string $html HTML fragment.
	 * @return string
	 */
	public static function format_inline_code( $html ) {
		if ( '' === $html ) {
			return '';
		}
		// Convert `token` (not spanning across HTML tags) into <code>
		$html = (string) preg_replace_callback(
			'/`([^`\r\n]{1,120})`/',
			function ( $m ) {
				return '<code class="gwt-inline-code">' . esc_html( wp_specialchars_decode( $m[1], ENT_QUOTES ) ) . '</code>';
			},
			$html
		);
		// Add .gwt-inline-code to bare <code> tags
		$html = str_replace( '<code>', '<code class="gwt-inline-code">', $html );
		return $html;
	}

	/**
	 * Extract plain-text Q&A pairs from a WP_Post's raw content for `FAQPage` JSON-LD Schema.
	 *
	 * @param WP_Post|null $post Post object.
	 * @return array<int,array{q:string,a:string}>
	 */
	public static function extract_faqs_from_post( $post ) {
		if ( ! ( $post instanceof WP_Post ) || '' === $post->post_content ) {
			return array();
		}

		if ( class_exists( 'Gawao_WT_Admin' ) ) {
			$settings = Gawao_WT_Admin::get_settings();
			if ( isset( $settings['tool_show_faq'] ) && ! $settings['tool_show_faq'] ) {
				return array();
			}
		}

		$raw   = $post->post_content;
		$pairs = array();

		if ( preg_match_all( '/<h3[^>]*>(.*?)<\/h3>\s*(?:<p[^>]*>(.*?)<\/p>)/is', $raw, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				$q = trim( wp_strip_all_tags( str_replace( '`', '', $m[1] ) ) );
				$a = trim( wp_strip_all_tags( str_replace( '`', '', $m[2] ) ) );
				if ( '' !== $q && '' !== $a ) {
					$pairs[] = array(
						'q' => $q,
						'a' => $a,
					);
				}
			}
		}

		return $pairs;
	}

	/**
	 * Transform trailing `<h2>` guide + `<h3>` FAQ HTML below `.gwt-app` on `[gawao_tool]` pages.
	 *
	 * @param string $content Rendered post content.
	 * @return string
	 */
	public static function transform_tool_doc_content( $content ) {
		if ( ! is_singular() || '' === trim( $content ) ) {
			return $content;
		}

		$detected = gawao_wt_detect_page_features();
		if ( empty( $detected['tools'] ) ) {
			return $content;
		}

		return self::transform_html_string( $content );
	}

	/**
	 * Core HTML parser/renderer (callable standalone for unit tests & preview rendering).
	 *
	 * @param string $content Rendered HTML containing `.gwt-app` followed by `<h2>` / `<h3>`.
	 * @param string $lang    Optional language override.
	 * @return string
	 */
	public static function transform_html_string( $content, $lang = '' ) {
		if ( false !== strpos( $content, 'gwt-doc-section' ) ) {
			return $content;
		}

		// Locate the last closing workspace marker before trailing documentation headings
		$last_app_pos = strrpos( $content, 'data-gwt-quiz' );
		if ( false === $last_app_pos ) {
			$last_app_pos = strpos( $content, 'data-gwt-matrix' );
		}
		if ( false === $last_app_pos ) {
			$last_app_pos = strpos( $content, 'class="gwt-app' );
		}

		// Find first <h2 or <h3 that starts the documentation/FAQ block after the tool shortcode output
		$search_offset = 0;
		if ( false !== $last_app_pos ) {
			// Find the first <h2> after the start of the last .gwt-app (none of our tool workspaces use <h2> inside .gwt-app)
			$h2_pos = strpos( $content, '<h2', $last_app_pos );
			if ( false !== $h2_pos ) {
				$search_offset = $h2_pos;
			} else {
				return $content;
			}
		} else {
			$h2_pos = strpos( $content, '<h2' );
			if ( false === $h2_pos ) {
				return $content;
			}
			$search_offset = $h2_pos;
		}

		$app_part = substr( $content, 0, $search_offset );
		$doc_part = trim( substr( $content, $search_offset ) );
		if ( '' === $doc_part ) {
			return $content;
		}

		$settings = class_exists( 'Gawao_WT_Admin' ) ? Gawao_WT_Admin::get_settings() : array(
			'tool_show_faq'  => 1,
			'faq_open_first' => 1,
		);
		if ( isset( $settings['tool_show_faq'] ) && ! $settings['tool_show_faq'] ) {
			return $app_part;
		}
		$open_first = ! isset( $settings['faq_open_first'] ) || ! empty( $settings['faq_open_first'] );

		if ( '' === $lang ) {
			$lang = Gawao_WT_I18n::get_active_lang();
		}
		$ui = Gawao_WT_I18n::get_ui_labels( $lang );

		// Split doc_part at the first <h3 (everything before <h3 is the Guide block; everything from <h3 onward is FAQs)
		$first_h3 = strpos( $doc_part, '<h3' );
		if ( false !== $first_h3 ) {
			$guide_raw = trim( substr( $doc_part, 0, $first_h3 ) );
			$faqs_raw  = trim( substr( $doc_part, $first_h3 ) );
		} else {
			$guide_raw = $doc_part;
			$faqs_raw  = '';
		}

		// 1. Parse Guide block: H2 title, body paragraphs, and optional Related Article link
		$guide_title = '';
		$guide_body  = array();
		$rel_href    = '';
		$rel_text    = '';

		if ( preg_match( '/<h2[^>]*>(.*?)<\/h2>/is', $guide_raw, $hm ) ) {
			$guide_title = trim( self::format_inline_code( $hm[1] ) );
			$after_h2    = trim( substr( $guide_raw, strpos( $guide_raw, $hm[0] ) + strlen( $hm[0] ) ) );
		} else {
			$after_h2 = $guide_raw;
		}

		if ( '' !== $after_h2 && preg_match_all( '/<p[^>]*>(.*?)<\/p>/is', $after_h2, $pm ) ) {
			foreach ( $pm[1] as $p_inner ) {
				$p_trim = trim( $p_inner );
				if ( '' === $p_trim ) {
					continue;
				}
				// Detect standalone related article link paragraph: <strong><a href="...">...</a></strong>
				if ( preg_match( '/^(?:<strong>\s*)?<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>(?:\s*<\/strong>)?$/is', $p_trim, $lm ) ) {
					$rel_href = $lm[1];
					$clean_lt = trim( str_replace( array( '&rarr;', '→' ), '', wp_strip_all_tags( $lm[2] ) ) );
					$rel_text = $clean_lt;
				} else {
					$guide_body[] = '<p>' . self::format_inline_code( $p_trim ) . '</p>';
				}
			}
		}

		// 2. Parse FAQ items: each <h3>Question</h3> followed by content up to the next <h3>
		$faqs = array();
		if ( '' !== $faqs_raw ) {
			$chunks = preg_split( '/(?=<h3\b)/i', $faqs_raw, -1, PREG_SPLIT_NO_EMPTY );
			if ( is_array( $chunks ) ) {
				foreach ( $chunks as $chunk ) {
					if ( preg_match( '/<h3[^>]*>(.*?)<\/h3>(.*)$/is', trim( $chunk ), $fm ) ) {
						$q_html = trim( self::format_inline_code( wp_strip_all_tags( $fm[1] ) ) );
						$a_raw  = trim( $fm[2] );
						if ( '' !== $q_html && '' !== $a_raw ) {
							if ( false === stripos( $a_raw, '<p' ) ) {
								$a_raw = '<p>' . $a_raw . '</p>';
							}
							$faqs[] = array(
								'q' => $q_html,
								'a' => self::format_inline_code( $a_raw ),
							);
						}
					}
				}
			}
		}

		if ( '' === $guide_title && empty( $faqs ) ) {
			return $content;
		}

		$has_both = ( '' !== $guide_title && ! empty( $faqs ) );

		ob_start();
		?>
		<section class="gwt-doc-section not-prose<?php echo $has_both ? '' : ' gwt-doc-single'; ?>" data-gwt-doc>
			<?php if ( '' !== $guide_title ) : ?>
				<div class="gwt-doc-guide">
					<span class="gwt-doc-eyebrow"><?php echo esc_html( $ui['guide_eyebrow'] ); ?></span>
					<h2 class="gwt-doc-h2"><?php echo wp_kses_post( $guide_title ); ?></h2>
					<?php if ( ! empty( $guide_body ) ) : ?>
						<div class="gwt-doc-prose">
							<?php echo wp_kses_post( implode( "\n", $guide_body ) ); ?>
						</div>
					<?php endif; ?>

					<?php if ( '' !== $rel_href && '' !== $rel_text ) : ?>
						<a href="<?php echo esc_url( $rel_href ); ?>" class="gwt-rel-card">
							<div class="gwt-rel-card-text">
								<span class="gwt-rel-kicker"><?php echo esc_html( $ui['rel_eyebrow'] ); ?></span>
								<strong><?php echo esc_html( $rel_text ); ?></strong>
							</div>
							<span class="gwt-rel-arrow" aria-hidden="true">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
							</span>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $faqs ) ) : ?>
				<div class="gwt-doc-faqs" data-gwt-faq-group>
					<div class="gwt-faq-head">
						<h2 class="gwt-faq-heading"><?php echo esc_html( $ui['faq_heading'] ); ?></h2>
						<?php if ( count( $faqs ) > 1 ) : ?>
							<button type="button"
								class="gwt-faq-expand-btn"
								data-gwt-faq-toggle-all
								data-label-expand="<?php echo esc_attr( $ui['faq_expand_all'] ); ?>"
								data-label-collapse="<?php echo esc_attr( $ui['faq_collapse_all'] ); ?>">
								<?php echo esc_html( $ui['faq_expand_all'] ); ?>
							</button>
						<?php endif; ?>
					</div>

					<div class="gwt-faq-box">
						<?php foreach ( $faqs as $idx => $fitem ) : ?>
							<details class="gwt-faq-item"<?php echo ( 0 === $idx && $open_first ) ? ' open' : ''; ?>>
								<summary class="gwt-faq-q">
									<span class="gwt-faq-q-text"><?php echo wp_kses_post( $fitem['q'] ); ?></span>
									<span class="gwt-faq-ico" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
											<line x1="5" y1="12" x2="19" y2="12"/>
											<line class="gwt-faq-ico-v" x1="12" y1="5" x2="12" y2="19"/>
										</svg>
									</span>
								</summary>
								<div class="gwt-faq-a">
									<?php echo wp_kses_post( $fitem['a'] ); ?>
								</div>
							</details>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</section>
		<?php
		$rendered_doc = (string) ob_get_clean();

		return $app_part . "\n" . $rendered_doc;
	}
}
