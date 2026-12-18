<?php
/**
 * Gawao Web Tools — Directory Hub Shortcode [gawao_tools_hub]
 *
 * Clean, human-crafted editorial directory layout integrated with Gawao_WT_Admin settings.
 *
 * @package Gawao_Web_Tools
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_Hub {

	/**
	 * Resolve Free Downloads category URL for the active Polylang language.
	 *
	 * @param string $lang Language slug.
	 * @return string
	 */
	public static function get_free_downloads_url( $lang ) {
		$cat_ids = array(
			'th' => 17017,
			'en' => 17019,
			'vi' => 17021,
			'de' => 17023,
			'fr' => 17025,
			'zh' => 17027,
		);
		$cid     = isset( $cat_ids[ $lang ] ) ? $cat_ids[ $lang ] : 17017;
		$link    = get_category_link( $cid );
		if ( ! is_wp_error( $link ) && $link ) {
			return $link;
		}
		return '';
	}

	/**
	 * Resolve a Polylang-translated published Page permalink from its Thai base Post ID.
	 *
	 * @param int    $th_post_id Thai page post ID.
	 * @param string $lang       Active language slug.
	 * @return string Empty string if not found or not published.
	 */
	public static function get_translated_page_url( $th_post_id, $lang ) {
		$pid = (int) $th_post_id;
		if ( function_exists( 'pll_get_post' ) ) {
			$tr = (int) pll_get_post( $pid, $lang );
			if ( $tr > 0 ) {
				$pid = $tr;
			}
		}
		if ( $pid > 0 && 'publish' === get_post_status( $pid ) ) {
			$u = get_permalink( $pid );
			return $u ? $u : '';
		}
		return '';
	}

	/**
	 * Render [gawao_tools_hub] instant filterable grid respecting WP Admin settings.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		wp_enqueue_style( 'gawao-wt-core' );
		wp_enqueue_script( 'gawao-wt-core' );

		$lang     = Gawao_WT_I18n::get_active_lang();
		$ui       = Gawao_WT_I18n::get_ui_labels( $lang );
		$settings = class_exists( 'Gawao_WT_Admin' ) ? Gawao_WT_Admin::get_settings() : Gawao_WT_Admin::get_defaults();
		$catalog  = Gawao_WT_I18n::get_tools_catalog( $lang, false );
		$dl_url   = ! empty( $settings['hub_show_dl_banner'] ) ? self::get_free_downloads_url( $lang ) : '';

		$show_filters = ! empty( $settings['hub_show_filters'] );
		$show_counts  = ! empty( $settings['hub_show_counts'] );
		$show_search  = ! empty( $settings['hub_show_search'] );
		$show_quick   = ! empty( $settings['hub_show_quicklinks'] );
		$cols         = ( isset( $settings['hub_columns'] ) && 2 === (int) $settings['hub_columns'] ) ? 2 : 3;

		$all_cats = array(
			'all'      => $ui['cat_all'],
			'hardware' => $ui['cat_hardware'],
			'ai'       => $ui['cat_ai'],
			'office'   => $ui['cat_office'],
			'linux'    => $ui['cat_linux'],
		);

		$counts = array(
			'all'      => count( $catalog ),
			'hardware' => 0,
			'ai'       => 0,
			'office'   => 0,
			'linux'    => 0,
		);
		foreach ( $catalog as $t ) {
			if ( isset( $counts[ $t['category'] ] ) ) {
				$counts[ $t['category'] ]++;
			}
		}

		// Only show category tabs that actually have at least 1 enabled tool
		$cats = array();
		foreach ( $all_cats as $ckey => $clabel ) {
			if ( 'all' === $ckey || $counts[ $ckey ] > 0 ) {
				$cats[ $ckey ] = $clabel;
			}
		}

		$ai_matrix_url = $show_quick ? self::get_translated_page_url( 115360, $lang ) : '';
		$cve_radar_url = $show_quick ? self::get_translated_page_url( 115361, $lang ) : '';

		ob_start();
		?>
		<div class="gwt-hub not-prose" data-gwt-hub>
			<?php if ( $show_filters || $show_search ) : ?>
				<div class="gwt-toolbar">
					<?php if ( $show_filters ) : ?>
						<div class="gwt-filter-tabs" role="tablist" aria-label="Categories">
							<?php foreach ( $cats as $ckey => $clabel ) : ?>
								<button type="button"
									class="gwt-filter-btn<?php echo 'all' === $ckey ? ' is-active' : ''; ?>"
									data-gwt-hub-cat="<?php echo esc_attr( $ckey ); ?>"
									role="tab"
									aria-selected="<?php echo 'all' === $ckey ? 'true' : 'false'; ?>">
									<span><?php echo esc_html( $clabel ); ?></span>
									<?php if ( $show_counts ) : ?>
										<span class="gwt-filter-num" data-gwt-cat-count="<?php echo esc_attr( $ckey ); ?>"><?php echo (int) $counts[ $ckey ]; ?></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( $show_search ) : ?>
						<div class="gwt-search-field">
							<svg class="gwt-search-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
								<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
							</svg>
							<input type="search"
								class="gwt-search-input"
								data-gwt-hub-search
								placeholder="<?php echo esc_attr( $ui['hub_search_ph'] ); ?>"
								aria-label="<?php echo esc_attr( $ui['hub_search_ph'] ); ?>" />
							<kbd class="gwt-kbd" aria-hidden="true">/</kbd>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $show_quick && ( '' !== $ai_matrix_url || '' !== $cve_radar_url ) ) : ?>
				<div class="gwt-ref-links">
					<?php if ( '' !== $ai_matrix_url ) : ?>
						<a href="<?php echo esc_url( $ai_matrix_url ); ?>"><?php echo esc_html( $ui['quick_ai_matrix'] ); ?> &#8599;</a>
					<?php endif; ?>
					<?php if ( '' !== $cve_radar_url ) : ?>
						<a href="<?php echo esc_url( $cve_radar_url ); ?>"><?php echo esc_html( $ui['quick_cve_radar'] ); ?> &#8599;</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="gwt-hub-grid<?php echo 2 === $cols ? ' gwt-cols-2' : ''; ?>" data-gwt-hub-grid>
				<?php foreach ( $catalog as $tid => $tool ) : ?>
					<article class="gwt-hub-card"
						data-gwt-card-cat="<?php echo esc_attr( $tool['category'] ); ?>"
						data-gwt-card-kw="<?php echo esc_attr( strtolower( $tool['keywords'] ) ); ?>">
						<div class="gwt-hub-card-top">
							<span class="gwt-hub-icon" aria-hidden="true">
								<?php echo Gawao_WT_I18n::get_icon_svg( $tool['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>

							<div class="gwt-hub-card-tags">
								<?php if ( ! empty( $tool['is_live'] ) ) : ?>
									<span class="gwt-live-tag">LIVE</span>
								<?php endif; ?>
								<?php if ( ! empty( $tool['is_featured'] ) ) : ?>
									<span class="gwt-feat-tag"><?php echo esc_html( $ui['featured_label'] ); ?></span>
								<?php endif; ?>
								<button type="button"
									class="gwt-cat-tag gwt-tag-<?php echo esc_attr( $tool['category'] ); ?>"
									data-gwt-cat-jump="<?php echo esc_attr( $tool['category'] ); ?>"
									title="<?php echo esc_attr( sprintf( $ui['filter_by_cat'], $tool['cat_label'] ) ); ?>">
									<?php echo esc_html( $tool['cat_label'] ); ?>
								</button>
							</div>
						</div>

						<h2 class="gwt-hub-card-title">
							<a href="<?php echo esc_url( $tool['url'] ); ?>" class="gwt-hub-card-link"><?php echo esc_html( $tool['name'] ); ?></a>
						</h2>

						<p class="gwt-hub-card-desc"><?php echo esc_html( $tool['desc'] ); ?></p>

						<div class="gwt-hub-card-foot">
							<span class="gwt-card-specs">
								<?php echo esc_html( implode( ' · ', $tool['chips'] ) ); ?>
							</span>
							<span class="gwt-card-go" aria-hidden="true">
								<span><?php echo esc_html( $ui['open_tool'] ); ?></span>
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
							</span>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="gwt-hub-empty" data-gwt-hub-empty hidden>
				<p><?php echo esc_html( $ui['no_match'] ); ?></p>
				<button type="button" class="gwt-btn gwt-btn-secondary gwt-btn-sm" data-gwt-hub-reset>
					<?php echo esc_html( $ui['reset_filter'] ); ?>
				</button>
			</div>

			<?php if ( '' !== $dl_url ) : ?>
				<div class="gwt-hub-footbar">
					<span class="gwt-hub-footnote"><?php echo esc_html( $ui['privacy_badge'] ); ?></span>
					<a href="<?php echo esc_url( $dl_url ); ?>" class="gwt-hub-footlink">
						<?php echo esc_html( $ui['free_dl_cta'] ); ?> &rarr;
					</a>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
