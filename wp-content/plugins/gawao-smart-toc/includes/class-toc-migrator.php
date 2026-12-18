<?php
/**
 * Gawao Smart TOC & Reading Progress — 1-Click Migrator & Legacy Shortcode Compatibility
 *
 * Supports seamless 1-Click Migration from Easy Table of Contents (`ez-toc-settings`)
 * and LuckyWP Table of Contents (`lwptoc_*`), plus zero-breakage `[ez-toc]` and `[lwptoc]`
 * fallback shortcode aliases when legacy plugins are deactivated.
 *
 * @package Gawao_Smart_TOC
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_TOC_Migrator {

	/**
	 * Boot fallback legacy shortcode aliases after other plugins register shortcodes.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_fallback_shortcodes' ), 25 );
	}

	/**
	 * Register fallback `[ez-toc]`, `[toc]`, and `[lwptoc]` shortcode aliases if legacy plugins are inactive.
	 */
	public static function register_fallback_shortcodes() {
		$settings = Gawao_TOC_Engine::get_settings();
		if ( '1' !== (string) $settings['legacy_shortcodes'] ) {
			return;
		}

		if ( ! shortcode_exists( 'ez-toc' ) ) {
			add_shortcode( 'ez-toc', array( __CLASS__, 'render_legacy_eztoc_shortcode' ) );
		}
		if ( ! shortcode_exists( 'lwptoc' ) ) {
			add_shortcode( 'lwptoc', array( __CLASS__, 'render_legacy_lwptoc_shortcode' ) );
		}
		if ( ! shortcode_exists( 'toc' ) ) {
			add_shortcode( 'toc', array( __CLASS__, 'render_legacy_eztoc_shortcode' ) );
		}
	}

	/**
	 * Map legacy `[ez-toc]` attributes to `Gawao_TOC_Engine::shortcode_toc()`.
	 *
	 * @param array<string,mixed>|string $atts Legacy shortcode attributes.
	 * @return string
	 */
	public static function render_legacy_eztoc_shortcode( $atts = array() ) {
		$atts  = is_array( $atts ) ? $atts : array();
		$title = '';
		if ( ! empty( $atts['header_label'] ) ) {
			$title = (string) $atts['header_label'];
		} elseif ( ! empty( $atts['title'] ) ) {
			$title = (string) $atts['title'];
		}
		$levels = ! empty( $atts['heading_levels'] ) ? (string) $atts['heading_levels'] : '';

		return Gawao_TOC_Engine::shortcode_toc(
			array(
				'title'  => $title,
				'levels' => $levels,
			)
		);
	}

	/**
	 * Map legacy `[lwptoc]` attributes to `Gawao_TOC_Engine::shortcode_toc()`.
	 *
	 * @param array<string,mixed>|string $atts Legacy shortcode attributes.
	 * @return string
	 */
	public static function render_legacy_lwptoc_shortcode( $atts = array() ) {
		$atts  = is_array( $atts ) ? $atts : array();
		$title = ! empty( $atts['title'] ) ? (string) $atts['title'] : '';
		$min   = isset( $atts['min'] ) ? (string) absint( $atts['min'] ) : '';

		$levels = '';
		if ( isset( $atts['depth'] ) ) {
			$depth = absint( $atts['depth'] );
			if ( 1 === $depth ) {
				$levels = 'h2';
			} elseif ( 2 === $depth ) {
				$levels = 'h2,h3';
			} elseif ( $depth >= 3 ) {
				$levels = 'h2,h3,h4';
			}
		}

		return Gawao_TOC_Engine::shortcode_toc(
			array(
				'title'  => $title,
				'min'    => $min,
				'levels' => $levels,
			)
		);
	}

	/**
	 * Inspect database for Easy Table of Contents and LuckyWP TOC settings, shortcodes, and post meta.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_migration_status() {
		global $wpdb;

		$eztoc_opt  = get_option( 'ez-toc-settings', false );
		$has_eztoc  = is_array( $eztoc_opt ) && ! empty( $eztoc_opt );

		$lwptoc_gen = get_option( 'lwptoc_general', false );
		$lwptoc_ins = get_option( 'lwptoc_autoInsert', false );
		$lwptoc_app = get_option( 'lwptoc_appearance', false );
		$has_lwptoc = is_array( $lwptoc_gen ) || is_array( $lwptoc_ins ) || is_array( $lwptoc_app );

		// Count posts containing `[ez-toc` or `[lwptoc` shortcodes.
		$like_ez = '%' . $wpdb->esc_like( '[ez-toc' ) . '%';
		$like_lw = '%' . $wpdb->esc_like( '[lwptoc' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$eztoc_posts = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','nav_menu_item') AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s",
				$like_ez
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$lwptoc_posts = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','nav_menu_item') AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s",
				$like_lw
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$legacy_meta = (int) $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ('_ez-toc-disabled','_ez-toc-insert','_lwptoc_settings')"
		);

		$total_items = ( $has_eztoc ? 1 : 0 ) + ( $has_lwptoc ? 1 : 0 ) + $eztoc_posts + $lwptoc_posts + $legacy_meta;

		return array(
			'has_eztoc'    => $has_eztoc,
			'has_lwptoc'   => $has_lwptoc,
			'eztoc_posts'  => $eztoc_posts,
			'lwptoc_posts' => $lwptoc_posts,
			'legacy_meta'  => $legacy_meta,
			'total_items'  => $total_items,
		);
	}

	/**
	 * Execute 1-Click Migration from Easy Table of Contents and/or LuckyWP TOC.
	 *
	 * @param string $source             'auto' | 'eztoc' | 'lwptoc'.
	 * @param bool   $convert_shortcodes Whether to rewrite `[ez-toc...]` and `[lwptoc...]` in `post_content` to `[gawao_toc]`.
	 * @return array<string,mixed> Summary report.
	 */
	public static function run_migration( $source = 'auto', $convert_shortcodes = true ) {
		global $wpdb;

		$settings          = Gawao_TOC_Engine::get_settings();
		$imported_sources  = array();
		$converted_posts   = 0;
		$migrated_postmeta = 0;

		$eztoc_opt  = get_option( 'ez-toc-settings', false );
		$lwptoc_gen = get_option( 'lwptoc_general', false );
		$lwptoc_ins = get_option( 'lwptoc_autoInsert', false );
		$lwptoc_app = get_option( 'lwptoc_appearance', false );
		$lwptoc_msc = get_option( 'lwptoc_misc', false );

		// 1. Import LuckyWP TOC settings if selected or present.
		if ( in_array( $source, array( 'auto', 'lwptoc' ), true ) && ( is_array( $lwptoc_gen ) || is_array( $lwptoc_ins ) || is_array( $lwptoc_app ) ) ) {
			$settings           = self::map_lwptoc_to_settings( $settings, $lwptoc_gen, $lwptoc_ins, $lwptoc_app, $lwptoc_msc );
			$imported_sources[] = 'LuckyWP Table of Contents';
		}

		// 2. Import Easy Table of Contents settings if selected or present (takes precedence in 'auto' if both exist).
		if ( in_array( $source, array( 'auto', 'eztoc' ), true ) && is_array( $eztoc_opt ) && ! empty( $eztoc_opt ) ) {
			$settings           = self::map_eztoc_to_settings( $settings, $eztoc_opt );
			$imported_sources[] = 'Easy Table of Contents';
		}

		update_option( Gawao_TOC_Engine::OPTION_KEY, $settings );

		// 3. Migrate per-post meta overrides (`_ez-toc-disabled`, `_ez-toc-insert`, `_lwptoc_settings`).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$meta_rows = $wpdb->get_results(
			"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_ez-toc-disabled','_ez-toc-insert','_lwptoc_settings') LIMIT 2000"
		);

		if ( is_array( $meta_rows ) && ! empty( $meta_rows ) ) {
			$by_post = array();
			foreach ( $meta_rows as $row ) {
				$pid = (int) $row->post_id;
				if ( $pid > 0 ) {
					$by_post[ $pid ][ $row->meta_key ] = $row->meta_value;
				}
			}

			foreach ( $by_post as $pid => $mset ) {
				$existing = get_post_meta( $pid, Gawao_TOC_Engine::META_KEY, true );
				if ( is_array( $existing ) && ! empty( $existing['status'] ) && 'default' !== $existing['status'] ) {
					continue;
				}

				$new_status = 'default';
				if ( ! empty( $mset['_ez-toc-disabled'] ) ) {
					$new_status = 'disable';
				} elseif ( ! empty( $mset['_ez-toc-insert'] ) ) {
					$new_status = 'enable';
				} elseif ( ! empty( $mset['_lwptoc_settings'] ) ) {
					$lw_post = maybe_unserialize( $mset['_lwptoc_settings'] );
					if ( is_array( $lw_post ) ) {
						if ( isset( $lw_post['processHeadings'] ) && ! $lw_post['processHeadings'] ) {
							$new_status = 'disable';
						} elseif ( ! empty( $lw_post['enable'] ) ) {
							$new_status = 'enable';
						}
					}
				}

				if ( 'default' !== $new_status ) {
					update_post_meta(
						$pid,
						Gawao_TOC_Engine::META_KEY,
						array(
							'status'         => $new_status,
							'heading_levels' => array(),
						)
					);
					++$migrated_postmeta;
				}
			}
		}

		// 4. Seamlessly convert `[ez-toc...]` and `[lwptoc...]` shortcodes in `post_content` to `[gawao_toc]`.
		if ( $convert_shortcodes ) {
			$like_ez = '%' . $wpdb->esc_like( '[ez-toc' ) . '%';
			$like_lw = '%' . $wpdb->esc_like( '[lwptoc' ) . '%';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$posts = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','nav_menu_item') AND post_status NOT IN ('trash','auto-draft') AND (post_content LIKE %s OR post_content LIKE %s) LIMIT 1000",
					$like_ez,
					$like_lw
				)
			);

			if ( is_array( $posts ) ) {
				foreach ( $posts as $p ) {
					$updated_content = self::convert_legacy_shortcodes_in_text( (string) $p->post_content );
					if ( $updated_content !== $p->post_content ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$ok = $wpdb->update(
							$wpdb->posts,
							array( 'post_content' => $updated_content ),
							array( 'ID' => (int) $p->ID ),
							array( '%s' ),
							array( '%d' )
						);
						if ( false !== $ok ) {
							clean_post_cache( (int) $p->ID );
							++$converted_posts;
						}
					}
				}
			}
		}

		return array(
			'imported_sources'  => $imported_sources,
			'converted_posts'   => $converted_posts,
			'migrated_postmeta' => $migrated_postmeta,
			'settings'          => $settings,
		);
	}

	/**
	 * Convert `[ez-toc...]` and `[lwptoc...]` shortcode occurrences in post content to `[gawao_toc...]`.
	 *
	 * @param string $content Raw `post_content`.
	 * @return string
	 */
	public static function convert_legacy_shortcodes_in_text( $content ) {
		return (string) preg_replace_callback(
			'/\[(ez-toc|lwptoc)(\s[^\]]*)?\]/iu',
			static function ( $m ) {
				$raw_attrs = isset( $m[2] ) ? trim( $m[2] ) : '';
				if ( '' === $raw_attrs ) {
					return '[gawao_toc]';
				}
				$parsed = shortcode_parse_atts( $raw_attrs );
				$title  = '';
				if ( is_array( $parsed ) ) {
					if ( ! empty( $parsed['header_label'] ) ) {
						$title = sanitize_text_field( (string) $parsed['header_label'] );
					} elseif ( ! empty( $parsed['title'] ) ) {
						$title = sanitize_text_field( (string) $parsed['title'] );
					}
				}
				if ( '' !== $title ) {
					return sprintf( '[gawao_toc title="%s"]', esc_attr( $title ) );
				}
				return '[gawao_toc]';
			},
			$content
		);
	}

	/**
	 * Map Easy Table of Contents (`ez-toc-settings`) option array into Gawao Smart TOC settings.
	 *
	 * @param array<string,mixed> $settings Current settings.
	 * @param array<string,mixed> $ez       `ez-toc-settings` array.
	 * @return array<string,mixed>
	 */
	private static function map_eztoc_to_settings( $settings, $ez ) {
		$valid_pts = get_post_types( array( 'public' => true ), 'names' );

		if ( ! empty( $ez['auto_insert_post_types'] ) && is_array( $ez['auto_insert_post_types'] ) ) {
			$pts = array();
			foreach ( $ez['auto_insert_post_types'] as $k => $v ) {
				$candidate = is_numeric( $k ) ? (string) $v : ( $v ? (string) $k : '' );
				$candidate = sanitize_key( $candidate );
				if ( '' !== $candidate && isset( $valid_pts[ $candidate ] ) ) {
					$pts[] = $candidate;
				}
			}
			if ( ! empty( $pts ) ) {
				$settings['enabled_post_types'] = array_values( array_unique( $pts ) );
			}
		}

		if ( isset( $ez['start'] ) ) {
			$settings['min_headings'] = max( 1, min( 20, absint( $ez['start'] ) ) );
		}

		if ( ! empty( $ez['heading_levels'] ) && is_array( $ez['heading_levels'] ) ) {
			$lvls = array();
			foreach ( $ez['heading_levels'] as $k => $v ) {
				$num = is_numeric( $k ) && (int) $k >= 1 && (int) $k <= 6 && $v ? (string) $k : (string) $v;
				if ( in_array( $num, array( '2', '3', '4' ), true ) ) {
					$lvls[] = 'h' . $num;
				}
			}
			if ( ! empty( $lvls ) ) {
				$settings['heading_levels'] = array_values( array_unique( $lvls ) );
			}
		}

		if ( ! empty( $ez['position'] ) ) {
			$pos_map = array(
				'before'    => 'before_first_heading',
				'after'     => 'after_first_heading',
				'afterpara' => 'after_first_paragraph',
				'top'       => 'top',
			);
			$ez_pos  = sanitize_key( (string) $ez['position'] );
			if ( isset( $pos_map[ $ez_pos ] ) ) {
				$settings['insert_position'] = $pos_map[ $ez_pos ];
			}
		}

		if ( isset( $ez['counter'] ) ) {
			$settings['hierarchical_num'] = ( 'none' === $ez['counter'] ) ? '0' : '1';
		}

		if ( isset( $ez['visibility'] ) ) {
			$settings['collapsible'] = ! empty( $ez['visibility'] ) ? '1' : '0';
		}
		if ( isset( $ez['visibility_hide_by_default'] ) ) {
			$settings['default_collapsed'] = ! empty( $ez['visibility_hide_by_default'] ) ? '1' : '0';
		}

		if ( ! empty( $ez['theme'] ) ) {
			$ez_theme = sanitize_key( (string) $ez['theme'] );
			if ( in_array( $ez_theme, array( 'light-blue', 'cyan', 'blue' ), true ) ) {
				$settings['theme_preset'] = 'tinted';
			} elseif ( 'transparent' === $ez_theme ) {
				$settings['theme_preset'] = 'minimal';
			} elseif ( 'white' === $ez_theme ) {
				$settings['theme_preset'] = 'bordered';
			} else {
				$settings['theme_preset'] = 'clean';
			}
		}

		if ( ! empty( $ez['custom_link_color'] ) ) {
			$hex = sanitize_hex_color( (string) $ez['custom_link_color'] );
			if ( $hex ) {
				$settings['accent_color'] = $hex;
			}
		}

		if ( ! empty( $ez['exclude'] ) && is_string( $ez['exclude'] ) ) {
			$rules = array_filter( array_map( 'trim', explode( '|', $ez['exclude'] ) ) );
			if ( ! empty( $rules ) ) {
				$settings['exclude_patterns'] = implode( "\n", $rules );
			}
		}

		return $settings;
	}

	/**
	 * Map LuckyWP Table of Contents (`lwptoc_*`) options into Gawao Smart TOC settings.
	 *
	 * @param array<string,mixed> $settings Current settings.
	 * @param mixed               $gen      `lwptoc_general`.
	 * @param mixed               $ins      `lwptoc_autoInsert`.
	 * @param mixed               $app      `lwptoc_appearance`.
	 * @param mixed               $msc      `lwptoc_misc`.
	 * @return array<string,mixed>
	 */
	private static function map_lwptoc_to_settings( $settings, $gen, $ins, $app, $msc ) {
		$valid_pts = get_post_types( array( 'public' => true ), 'names' );

		if ( is_array( $gen ) ) {
			if ( isset( $gen['min'] ) ) {
				$settings['min_headings'] = max( 1, min( 20, absint( $gen['min'] ) ) );
			}
			if ( isset( $gen['depth'] ) ) {
				$depth = absint( $gen['depth'] );
				if ( 1 === $depth ) {
					$settings['heading_levels'] = array( 'h2' );
				} elseif ( 2 === $depth ) {
					$settings['heading_levels'] = array( 'h2', 'h3' );
				} elseif ( $depth >= 3 ) {
					$settings['heading_levels'] = array( 'h2', 'h3', 'h4' );
				}
			}
			if ( isset( $gen['numeration'] ) ) {
				$settings['hierarchical_num'] = ( 'none' === $gen['numeration'] || empty( $gen['numeration'] ) ) ? '0' : '1';
			}
			if ( isset( $gen['toggle'] ) ) {
				$settings['collapsible'] = ! empty( $gen['toggle'] ) ? '1' : '0';
			}
			if ( isset( $gen['hideItems'] ) ) {
				$settings['default_collapsed'] = ! empty( $gen['hideItems'] ) ? '1' : '0';
			}
		}

		if ( is_array( $ins ) ) {
			if ( ! empty( $ins['postTypes'] ) && is_array( $ins['postTypes'] ) ) {
				$pts = array();
				foreach ( $ins['postTypes'] as $pt ) {
					$pt = sanitize_key( (string) $pt );
					if ( isset( $valid_pts[ $pt ] ) ) {
						$pts[] = $pt;
					}
				}
				if ( ! empty( $pts ) ) {
					$settings['enabled_post_types'] = array_values( array_unique( $pts ) );
				}
			}
			if ( isset( $ins['enable'] ) && ! $ins['enable'] ) {
				$settings['insert_position'] = 'manual';
			} elseif ( ! empty( $ins['position'] ) ) {
				$pos_map = array(
					'beforefirstheading' => 'before_first_heading',
					'afterfirstheading'  => 'after_first_heading',
					'afterfirstblock'    => 'after_first_paragraph',
					'top'                => 'top',
				);
				$lw_pos  = sanitize_key( (string) $ins['position'] );
				if ( isset( $pos_map[ $lw_pos ] ) ) {
					$settings['insert_position'] = $pos_map[ $lw_pos ];
				}
			}
		}

		if ( is_array( $app ) ) {
			if ( ! empty( $app['scheme'] ) ) {
				$scheme = sanitize_key( (string) $app['scheme'] );
				if ( false !== strpos( $scheme, 'transparent' ) ) {
					$settings['theme_preset'] = 'minimal';
				} elseif ( false !== strpos( $scheme, 'blue' ) || false !== strpos( $scheme, 'azure' ) ) {
					$settings['theme_preset'] = 'tinted';
				} elseif ( false !== strpos( $scheme, 'white' ) ) {
					$settings['theme_preset'] = 'bordered';
				} else {
					$settings['theme_preset'] = 'clean';
				}
			}
			if ( ! empty( $app['linkColor'] ) ) {
				$hex = sanitize_hex_color( (string) $app['linkColor'] );
				if ( $hex ) {
					$settings['accent_color'] = $hex;
				}
			}
		}

		if ( is_array( $msc ) && ! empty( $msc['skipHeadingText'] ) && is_string( $msc['skipHeadingText'] ) ) {
			$lines = preg_split( '/[\r\n|]+/', $msc['skipHeadingText'] );
			if ( is_array( $lines ) ) {
				$rules = array_filter( array_map( 'trim', $lines ) );
				if ( ! empty( $rules ) ) {
					$settings['exclude_patterns'] = implode( "\n", $rules );
				}
			}
		}

		return $settings;
	}
}
