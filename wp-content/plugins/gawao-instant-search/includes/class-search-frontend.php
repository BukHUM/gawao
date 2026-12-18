<?php
/**
 * Gawao Instant Search — Zero-jQuery, Zero-Cookie Frontend Command Palette & Triggers
 *
 * Enqueues < 9 KB combined Vanilla CSS + JS, registers `[gawao_search_button]` shortcode
 * and `gawao/instant-search-button` dynamic Gutenberg block, and passes localized 9-language
 * UI dictionary + static JSON shard URL (`0 KB` fetched until first Ctrl+K or trigger hover).
 *
 * @package Gawao_Instant_Search
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Search_Frontend {

	/**
	 * Boot frontend hooks, shortcode, and Gutenberg block.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shortcodes_and_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Register `[gawao_search_button]` shortcode and dynamic Gutenberg block.
	 */
	public static function register_shortcodes_and_block() {
		add_shortcode( 'gawao_search_button', array( __CLASS__, 'render_search_button_shortcode' ) );

		if ( function_exists( 'register_block_type' ) ) {
			register_block_type(
				'gawao/instant-search-button',
				array(
					'api_version'     => 2,
					'attributes'      => array(
						'label'    => array(
							'type'    => 'string',
							'default' => '',
						),
						'shortcut' => array(
							'type'    => 'string',
							'default' => 'Ctrl+K',
						),
					),
					'render_callback' => array( __CLASS__, 'render_search_button_shortcode' ),
				)
			);
		}
	}

	/**
	 * Enqueue Command Palette assets on the public frontend when enabled.
	 */
	public static function enqueue_frontend_assets() {
		if ( is_admin() ) {
			return;
		}
		$settings = Gawao_Search_Indexer::get_settings();
		if ( '1' !== (string) $settings['enabled'] ) {
			return;
		}
		self::enqueue_palette_assets( false );
	}

	/**
	 * Enqueue Command Palette CSS & JS (shared by public frontend and Admin Live Preview).
	 *
	 * @param bool $force_in_admin True when loading inside wp-admin for Live Test.
	 */
	public static function enqueue_palette_assets( $force_in_admin = false ) {
		if ( is_admin() && ! $force_in_admin ) {
			return;
		}

		$settings = Gawao_Search_Indexer::get_settings();
		$endpoint = Gawao_Search_Indexer::get_active_index_endpoint();
		$ui_lang  = $endpoint['ui_lang'];

		wp_enqueue_style(
			'gawao-instant-search',
			GAWAO_INSTANT_SEARCH_URL . 'assets/instant-search.css',
			array(),
			GAWAO_INSTANT_SEARCH_VERSION
		);

		$accent = sanitize_hex_color( (string) $settings['accent_color'] );
		if ( $accent && '#1a73e8' !== strtolower( $accent ) ) {
			wp_add_inline_style(
				'gawao-instant-search',
				'.gis-modal,.gis-btn{--a:' . $accent . ';}'
			);
		}

		wp_enqueue_script(
			'gawao-instant-search',
			GAWAO_INSTANT_SEARCH_URL . 'assets/instant-search.js',
			array(),
			GAWAO_INSTANT_SEARCH_VERSION,
			true
		);

		$config = array(
			'url'    => $endpoint['url'],
			'home'   => untrailingslashit( home_url() ),
			'max'    => (int) $settings['max_results'],
			'ctrlK'  => '1' === (string) $settings['shortcut_ctrl_k'] ? 1 : 0,
			'slash'  => ( ! $force_in_admin && '1' === (string) $settings['shortcut_slash'] ) ? 1 : 0,
			'hijack' => ( ! $force_in_admin && '1' === (string) $settings['hijack_theme_search'] ) ? 1 : 0,
			'pinned' => Gawao_Search_Indexer::get_pinned_links( $ui_lang ),
			'i18n'   => Gawao_Search_I18n::get_palette_strings( $ui_lang ),
		);

		wp_add_inline_script(
			'gawao-instant-search',
			'window.GawaoSearchCfg=' . wp_json_encode( $config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';',
			'before'
		);
	}

	/**
	 * Render `[gawao_search_button label="..." shortcut="Ctrl+K"]` trigger pill.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string HTML button markup.
	 */
	public static function render_search_button_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'label'    => '',
				'shortcut' => 'Ctrl+K',
				'class'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'gawao_search_button'
		);

		$i18n  = Gawao_Search_I18n::get_palette_strings();
		$label = '' !== trim( (string) $atts['label'] ) ? (string) $atts['label'] : $i18n['btn_label'];
		$kbd   = trim( (string) $atts['shortcut'] );
		$extra = '' !== trim( (string) $atts['class'] ) ? ' ' . sanitize_html_class( (string) $atts['class'] ) : '';

		ob_start();
		?>
		<button type="button" class="gis-btn<?php echo esc_attr( $extra ); ?>" data-gawao-search="1" aria-label="<?php echo esc_attr( $label ); ?>">
			<svg class="gis-btn-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
			<span class="gis-btn-txt"><?php echo esc_html( $label ); ?></span>
			<?php if ( '' !== $kbd ) : ?>
				<kbd class="gis-kbd"><?php echo esc_html( $kbd ); ?></kbd>
			<?php endif; ?>
		</button>
		<?php
		return trim( (string) ob_get_clean() );
	}
}
