<?php
/**
 * Theme options that vary by Polylang language (whitelist + storage helpers).
 *
 * @package Chrysoberyl
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logical key => base option name (without per-language suffix).
 *
 * @return array<string, string>
 */
function chrysoberyl_theme_ml_option_map() {
	return array(
		'logo'                     => 'chrysoberyl_logo',
		'search_placeholder'       => 'chrysoberyl_search_placeholder',
		'toc_title'                => 'chrysoberyl_toc_title',
		'footer_copyright_text'    => 'chrysoberyl_footer_copyright_text',
		'footer1_heading_text'     => 'chrysoberyl_footer1_heading_text',
		'footer2_heading_text'     => 'chrysoberyl_footer2_heading_text',
		'footer3_heading_text'     => 'chrysoberyl_footer3_heading_text',
		'footer4_heading_text'     => 'chrysoberyl_footer4_heading_text',
		'custom_share_text'        => 'chrysoberyl_custom_share_text',
	);
}

/**
 * Footer column custom heading (Theme Settings), current Polylang language.
 *
 * @param int $col Column 1–4.
 * @return string
 */
function chrysoberyl_get_footer_column_heading_text_ml( $col ) {
	$col = absint( $col );
	if ( $col < 1 || $col > 4 ) {
		return '';
	}
	$key = 'footer' . $col . '_heading_text';
	return function_exists( 'chrysoberyl_get_option_ml' )
		? (string) chrysoberyl_get_option_ml( $key, '' )
		: (string) get_option( 'chrysoberyl_footer' . $col . '_heading_text', '' );
}

/**
 * Text / textarea fields with per-language rows in Theme Settings.
 *
 * @return array<int, array<string, mixed>>
 */
function chrysoberyl_theme_ml_text_fields_config() {
	return array(
		array(
			'field_key'   => 'search_placeholder',
			'post_key'    => 'chrysoberyl_search_placeholder_ml',
			'base_option' => 'chrysoberyl_search_placeholder',
			'input_id'    => 'chrysoberyl_search_placeholder',
			'textarea'    => false,
		),
		array(
			'field_key'   => 'toc_title',
			'post_key'    => 'chrysoberyl_toc_title_ml',
			'base_option' => 'chrysoberyl_toc_title',
			'input_id'    => 'chrysoberyl_toc_title',
			'textarea'    => false,
		),
		array(
			'field_key'   => 'footer_copyright_text',
			'post_key'    => 'chrysoberyl_footer_copyright_text_ml',
			'base_option' => 'chrysoberyl_footer_copyright_text',
			'input_id'    => 'chrysoberyl_footer_copyright_text',
			'textarea'    => true,
		),
		array(
			'field_key'   => 'footer1_heading_text',
			'post_key'    => 'chrysoberyl_footer1_heading_text_ml',
			'base_option' => 'chrysoberyl_footer1_heading_text',
			'input_id'    => 'chrysoberyl_footer1_heading_text',
			'textarea'    => false,
		),
		array(
			'field_key'   => 'footer2_heading_text',
			'post_key'    => 'chrysoberyl_footer2_heading_text_ml',
			'base_option' => 'chrysoberyl_footer2_heading_text',
			'input_id'    => 'chrysoberyl_footer2_heading_text',
			'textarea'    => false,
		),
		array(
			'field_key'   => 'footer3_heading_text',
			'post_key'    => 'chrysoberyl_footer3_heading_text_ml',
			'base_option' => 'chrysoberyl_footer3_heading_text',
			'input_id'    => 'chrysoberyl_footer3_heading_text',
			'textarea'    => false,
		),
		array(
			'field_key'   => 'footer4_heading_text',
			'post_key'    => 'chrysoberyl_footer4_heading_text_ml',
			'base_option' => 'chrysoberyl_footer4_heading_text',
			'input_id'    => 'chrysoberyl_footer4_heading_text',
			'textarea'    => false,
		),
		array(
			'field_key'   => 'custom_share_text',
			'post_key'    => 'chrysoberyl_custom_share_text_ml',
			'base_option' => 'chrysoberyl_custom_share_text',
			'input_id'    => 'chrysoberyl_custom_share_text',
			'textarea'    => true,
		),
	);
}

/**
 * Payload for Theme Settings JS (Polylang text ML).
 *
 * @return array<int, array<string, mixed>>
 */
function chrysoberyl_theme_ml_text_fields_for_js() {
	$out = array();
	foreach ( chrysoberyl_theme_ml_text_fields_config() as $row ) {
		$out[] = array(
			'fieldKey' => $row['field_key'],
			'postKey'  => $row['post_key'],
			'inputId'  => $row['input_id'],
			'textarea' => ! empty( $row['textarea'] ),
			'state'    => chrysoberyl_theme_ml_text_state( $row['base_option'] ),
		);
	}
	return $out;
}

/**
 * Admin state for one text option: default + each PLL slug => string or 'inherit'.
 *
 * @param string $base_option Option name without language suffix.
 * @return array<string, string>
 */
function chrysoberyl_theme_ml_text_state( $base_option ) {
	$out = array(
		'default' => (string) get_option( $base_option, '' ),
	);

	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() ) {
		return $out;
	}

	if ( ! function_exists( 'pll_languages_list' ) ) {
		return $out;
	}

	$slugs = pll_languages_list( array( 'fields' => 'slug' ) );
	if ( ! is_array( $slugs ) ) {
		return $out;
	}

	foreach ( $slugs as $slug ) {
		$suff = chrysoberyl_theme_ml_lang_suffix( $slug );
		$raw  = get_option( $base_option . '_' . $suff, false );
		if ( $raw === false ) {
			$out[ $slug ] = 'inherit';
		} else {
			$out[ $slug ] = (string) $raw;
		}
	}

	return $out;
}

/**
 * Save Polylang text option rows from POST (Theme Settings).
 *
 * @return bool True if at least one ML array was saved.
 */
function chrysoberyl_theme_ml_save_text_options_from_post() {
	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() ) {
		return false;
	}

	$any = false;
	foreach ( chrysoberyl_theme_ml_text_fields_config() as $row ) {
		$pk = $row['post_key'];
		if ( empty( $_POST[ $pk ] ) || ! is_array( $_POST[ $pk ] ) ) {
			continue;
		}
		chrysoberyl_theme_ml_save_one_text_ml_array(
			$row['base_option'],
			wp_unslash( $_POST[ $pk ] ),
			! empty( $row['textarea'] )
		);
		$any = true;
	}

	return $any;
}

/**
 * @param string               $base_option Base option name.
 * @param array<string, mixed> $arr         POST[ post_key ].
 * @param bool                 $textarea    Sanitize as multiline.
 */
function chrysoberyl_theme_ml_save_one_text_ml_array( $base_option, $arr, $textarea = false ) {
	foreach ( $arr as $raw_target => $raw_val ) {
		$raw_target = is_string( $raw_target ) ? sanitize_text_field( $raw_target ) : '';
		if ( ! is_string( $raw_val ) ) {
			$raw_val = '';
		} else {
			$raw_val = $textarea ? sanitize_textarea_field( $raw_val ) : sanitize_text_field( $raw_val );
		}

		if ( $raw_target === 'default' ) {
			if ( $raw_val === 'inherit' ) {
				continue;
			}
			update_option( $base_option, $raw_val );
			continue;
		}

		if ( ! chrysoberyl_theme_ml_is_pll_language_slug( $raw_target ) ) {
			continue;
		}

		$suff = chrysoberyl_theme_ml_lang_suffix( $raw_target );
		$key  = $base_option . '_' . $suff;

		if ( $raw_val === 'inherit' ) {
			delete_option( $key );
		} else {
			update_option( $key, $raw_val );
		}
	}
}

/**
 * Language selector + inherit note for a translatable text field (Theme Settings).
 *
 * @param string $field_key Field key (search_placeholder, toc_title, footer_copyright_text).
 */
function chrysoberyl_theme_ml_render_text_lang_row( $field_key ) {
	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() || ! function_exists( 'pll_the_languages' ) ) {
		return;
	}
	$uid = preg_replace( '/[^a-z0-9_-]/', '_', $field_key );
	?>
	<p class="chrysoberyl-text-ml-lang" style="margin:0 0 8px;" data-ml-field="<?php echo esc_attr( $field_key ); ?>">
		<label for="chrysoberyl_text_ml_target_<?php echo esc_attr( $uid ); ?>" class="screen-reader-text"><?php esc_html_e( 'Language for this setting', 'gawao' ); ?></label>
		<select class="chrysoberyl-text-ml-target" id="chrysoberyl_text_ml_target_<?php echo esc_attr( $uid ); ?>" data-ml-field="<?php echo esc_attr( $field_key ); ?>">
			<option value="__default__"><?php esc_html_e( 'Default (fallback for all languages)', 'gawao' ); ?></option>
			<?php
			$pll_raw = pll_the_languages( array( 'raw' => 1 ) );
			if ( is_array( $pll_raw ) ) {
				foreach ( $pll_raw as $lg ) {
					if ( empty( $lg['slug'] ) ) {
						continue;
					}
					printf(
						'<option value="%1$s">%2$s</option>',
						esc_attr( $lg['slug'] ),
						esc_html( $lg['name'] )
					);
				}
			}
			?>
		</select>
		<button type="button" class="button chrysoberyl-text-ml-use-default" style="margin-left:8px;vertical-align:middle;display:none;" data-ml-field="<?php echo esc_attr( $field_key ); ?>">
			<?php esc_html_e( 'Use default (same as site default)', 'gawao' ); ?>
		</button>
	</p>
	<p class="description chrysoberyl-text-ml-inherit-note" data-ml-field="<?php echo esc_attr( $field_key ); ?>" style="display:none;margin-top:4px;">
		<?php esc_html_e( 'Using default:', 'gawao' ); ?>
		<code class="chrysoberyl-text-ml-default-preview" style="word-break:break-all;"></code>
	</p>
	<?php
}

/**
 * Whether a logical key supports per-language values.
 *
 * @param string $key Logical key (e.g. logo).
 * @return bool
 */
function chrysoberyl_theme_ml_supports_key( $key ) {
	return isset( chrysoberyl_theme_ml_option_map()[ $key ] );
}

/**
 * Sanitize Polylang slug for use in option names.
 *
 * @param string $slug Polylang language slug.
 * @return string
 */
function chrysoberyl_theme_ml_lang_suffix( $slug ) {
	return strtolower( preg_replace( '/[^a-z0-9_-]/', '_', (string) $slug ) );
}

/**
 * @param string $slug Candidate slug.
 * @return bool
 */
function chrysoberyl_theme_ml_is_pll_language_slug( $slug ) {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return false;
	}
	$slugs = pll_languages_list( array( 'fields' => 'slug' ) );
	return is_array( $slugs ) && in_array( $slug, $slugs, true );
}

/**
 * Read a whitelisted theme option for the current front-end language.
 * Per-language value is stored at "{base}_{lang_suffix}". Missing per-lang = use base option.
 *
 * @param string $key     Logical key (see chrysoberyl_theme_ml_option_map()).
 * @param mixed  $default Default when base option is empty.
 * @return mixed
 */
function chrysoberyl_get_option_ml( $key, $default = '' ) {
	$map = chrysoberyl_theme_ml_option_map();
	if ( ! isset( $map[ $key ] ) ) {
		return $default;
	}
	$base = $map[ $key ];

	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() ) {
		$v = get_option( $base, $default );
		return ( $v === false || $v === null ) ? $default : $v;
	}

	$lang = pll_current_language( 'slug' );
	if ( ! $lang ) {
		$v = get_option( $base, $default );
		return ( $v === false || $v === null ) ? $default : $v;
	}

	$suff   = chrysoberyl_theme_ml_lang_suffix( $lang );
	$per    = get_option( $base . '_' . $suff, false );
	if ( $per === false || $per === '' ) {
		$v = get_option( $base, $default );
		if ( $v === false || $v === null || $v === '' ) {
			return $default;
		}
		if ( $key === 'search_placeholder' && in_array( trim( (string) $v ), array( 'พิมพ์คำค้นหา...', 'Search...', 'ค้นหา...' ), true ) ) {
			return $default;
		}
		return $v;
	}

	return $per;
}

/**
 * Save logo options from Theme Settings POST (Polylang multi-row or single target).
 *
 * @return void
 */
function chrysoberyl_theme_ml_save_logo_from_post() {
	if ( ! isset( $_POST['chrysoberyl_logo'] ) ) {
		return;
	}

	$logo_val = sanitize_text_field( wp_unslash( $_POST['chrysoberyl_logo'] ) );

	if ( function_exists( 'chrysoberyl_polylang_active' ) && chrysoberyl_polylang_active()
		&& ! empty( $_POST['chrysoberyl_logo_ml'] ) && is_array( $_POST['chrysoberyl_logo_ml'] ) ) {

		foreach ( wp_unslash( $_POST['chrysoberyl_logo_ml'] ) as $raw_target => $raw_val ) {
			$raw_target = is_string( $raw_target ) ? sanitize_text_field( $raw_target ) : '';
			$raw_val    = is_string( $raw_val ) ? sanitize_text_field( $raw_val ) : '';

			if ( $raw_target === 'default' ) {
				if ( $raw_val === 'inherit' ) {
					continue;
				}
				update_option( 'chrysoberyl_logo', $raw_val );
				continue;
			}

			if ( ! chrysoberyl_theme_ml_is_pll_language_slug( $raw_target ) ) {
				continue;
			}

			$suff = chrysoberyl_theme_ml_lang_suffix( $raw_target );
			$key  = 'chrysoberyl_logo_' . $suff;

			if ( $raw_val === 'inherit' ) {
				delete_option( $key );
			} else {
				update_option( $key, $raw_val );
			}
		}
		return;
	}

	if ( function_exists( 'chrysoberyl_polylang_active' ) && chrysoberyl_polylang_active()
		&& isset( $_POST['chrysoberyl_logo_ml_target'] ) ) {

		$target = sanitize_text_field( wp_unslash( $_POST['chrysoberyl_logo_ml_target'] ) );

		if ( $target === '__default__' || $target === '' ) {
			update_option( 'chrysoberyl_logo', $logo_val );
			return;
		}

		if ( chrysoberyl_theme_ml_is_pll_language_slug( $target ) ) {
			$suff = chrysoberyl_theme_ml_lang_suffix( $target );
			$key  = 'chrysoberyl_logo_' . $suff;
			if ( $logo_val === '' ) {
				delete_option( $key );
			} else {
				update_option( $key, $logo_val );
			}
		}
		return;
	}

	update_option( 'chrysoberyl_logo', $logo_val );
}

/**
 * Build initial logo map for Theme Settings JS: default + each language => attachment id, 'inherit', or ''.
 *
 * @return array<string, string>
 */
function chrysoberyl_theme_ml_logo_admin_state() {
	$out = array(
		'default' => (string) get_option( 'chrysoberyl_logo', '' ),
	);

	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() ) {
		return $out;
	}

	if ( ! function_exists( 'pll_languages_list' ) ) {
		return $out;
	}

	$slugs = pll_languages_list( array( 'fields' => 'slug' ) );
	if ( ! is_array( $slugs ) ) {
		return $out;
	}

	foreach ( $slugs as $slug ) {
		$suff = chrysoberyl_theme_ml_lang_suffix( $slug );
		$raw  = get_option( 'chrysoberyl_logo_' . $suff, false );
		if ( $raw === false ) {
			$out[ $slug ] = 'inherit';
		} else {
			$out[ $slug ] = (string) $raw;
		}
	}

	return $out;
}

/**
 * Attachment IDs needed for logo previews in admin (unique, positive ints as strings).
 *
 * @param array<string, string> $state From chrysoberyl_theme_ml_logo_admin_state().
 * @return array<int, string> Map attachment_id => image URL.
 */
function chrysoberyl_theme_ml_logo_preview_urls( $state ) {
	$ids = array();
	foreach ( $state as $k => $v ) {
		if ( $v === 'inherit' || $v === '' ) {
			continue;
		}
		if ( ctype_digit( (string) $v ) ) {
			$ids[] = (int) $v;
		}
	}
	$default_id = isset( $state['default'] ) && ctype_digit( (string) $state['default'] ) ? (int) $state['default'] : 0;
	if ( $default_id ) {
		$ids[] = $default_id;
	}
	$ids = array_unique( array_filter( $ids ) );
	$map = array();
	foreach ( $ids as $id ) {
		$url = wp_get_attachment_image_url( $id, 'full' );
		if ( $url ) {
			$map[ $id ] = $url;
		}
	}
	return $map;
}

/**
 * Polylang language slug to use on wp-login.php (no main query / often no `pll_current_language()`).
 * Order: `pll_current_language()` if set, then valid `?lang=` query arg, then default language.
 *
 * @return string Empty if Polylang inactive or slug unknown.
 */
function chrysoberyl_login_language_slug_for_ml() {
	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() ) {
		return '';
	}
	if ( function_exists( 'pll_current_language' ) ) {
		$cur = pll_current_language( 'slug' );
		if ( is_string( $cur ) && $cur !== '' ) {
			return $cur;
		}
	}
	if ( ! empty( $_GET['lang'] ) && is_string( $_GET['lang'] ) ) {
		$c = sanitize_text_field( wp_unslash( $_GET['lang'] ) );
		if ( chrysoberyl_theme_ml_is_pll_language_slug( $c ) ) {
			return $c;
		}
	}
	if ( function_exists( 'pll_default_language' ) ) {
		$d = pll_default_language( 'slug' );
		return is_string( $d ) && $d !== '' ? $d : '';
	}
	return '';
}

/**
 * Theme logo attachment ID for the login screen (multilingual when Polylang is active).
 *
 * @return string Attachment ID or empty string.
 */
function chrysoberyl_get_login_logo_attachment_id() {
	$base = 'chrysoberyl_logo';
	if ( ! function_exists( 'chrysoberyl_polylang_active' ) || ! chrysoberyl_polylang_active() ) {
		return (string) get_option( $base, '' );
	}
	$lang = chrysoberyl_login_language_slug_for_ml();
	if ( $lang === '' ) {
		return (string) get_option( $base, '' );
	}
	$suff = chrysoberyl_theme_ml_lang_suffix( $lang );
	$per  = get_option( $base . '_' . $suff, false );
	if ( $per === false ) {
		return (string) get_option( $base, '' );
	}
	return (string) $per;
}
