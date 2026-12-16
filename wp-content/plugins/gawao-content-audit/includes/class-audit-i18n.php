<?php
/**
 * Multi-Language Localization Engine (Standard WP .mo/.pot + Lazy-Loaded Built-in
 * Dictionaries for TH, VI, ZH, DE, FR, JA, ES + EN default) and Crisp Inline SVG Flags.
 *
 * @package Gawao_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Audit_I18n {

	/**
	 * Cached dictionary for the current locale.
	 *
	 * @var array<string, array<string, string>>
	 */
	private static $loaded_dicts = array();

	/**
	 * Built-in language codes available under languages/dict/{code}.php.
	 *
	 * @var string[]
	 */
	private static $builtin_langs = array( 'th', 'vi', 'zh', 'de', 'fr', 'ja', 'es' );

	/**
	 * Resolve current WordPress admin user's 2-letter language code (e.g. 'th', 'vi', 'zh', 'de', 'fr', 'ja', 'es', 'en').
	 *
	 * @return string
	 */
	public static function current_lang() {
		$locale = function_exists( 'get_user_locale' ) ? (string) get_user_locale() : (string) get_locale();
		$code   = strtolower( substr( preg_replace( '/[^a-zA-Z]/', '', $locale ), 0, 2 ) );
		return '' !== $code ? $code : 'en';
	}

	/**
	 * Return list of built-in language codes.
	 *
	 * @return string[]
	 */
	public static function builtin_languages() {
		return self::$builtin_langs;
	}

	/**
	 * Lazy-load a built-in dictionary file for a 2-letter language code (zero overhead for unused languages).
	 *
	 * @param string $lang 2-letter language code.
	 * @return array<string, string>
	 */
	private static function load_dict( $lang ) {
		if ( isset( self::$loaded_dicts[ $lang ] ) ) {
			return self::$loaded_dicts[ $lang ];
		}
		if ( ! in_array( $lang, self::$builtin_langs, true ) ) {
			self::$loaded_dicts[ $lang ] = array();
			return array();
		}
		$file = GAWAO_AUDIT_DIR . 'languages/dict/' . $lang . '.php';
		if ( file_exists( $file ) ) {
			$data                        = include $file;
			self::$loaded_dicts[ $lang ] = is_array( $data ) ? $data : array();
		} else {
			self::$loaded_dicts[ $lang ] = array();
		}
		return self::$loaded_dicts[ $lang ];
	}

	/**
	 * Translate a plugin UI string for the user's selected WordPress admin language.
	 * Priority:
	 *  1. WordPress .mo file / Loco Translate override (supports any of 200+ WP locales)
	 *  2. Built-in lazy-loaded dictionary (TH, VI, ZH, DE, FR, JA, ES)
	 *  3. English default
	 *
	 * @param string $en English source string.
	 * @return string
	 */
	public static function t( $en ) {
		// 1. Honor any installed .mo translation or Loco Translate override first
		$wp_translated = translate( $en, 'gawao-audit' );
		if ( $wp_translated !== $en ) {
			return $wp_translated;
		}

		// 2. Built-in lazy-loaded dictionary matching user's WP admin locale
		$lang = self::current_lang();
		if ( 'en' !== $lang ) {
			$dict = self::load_dict( $lang );
			if ( isset( $dict[ $en ] ) && '' !== $dict[ $en ] ) {
				return $dict[ $en ];
			}
		}

		// 3. Default English
		return $en;
	}

	/**
	 * Return JS-localized UI strings for wp_localize_script().
	 *
	 * @return array<string, string>
	 */
	public static function js_strings() {
		$keys = array(
			'Testing...',
			'Testing & loading models...',
			'Checking wp-cron.php...',
			'Running auto-batch...',
			'Syncing 28d Traffic...',
			'Sync 28d Traffic (GSC)',
			'Inspecting 15 URLs...',
			'Inspect Next 15 URLs',
			'Submitting...',
			'Request failed.',
			'Network error while syncing GSC Analytics.',
			'Batch inspection failed.',
			'Request timed out or failed.',
			'Inspect failed.',
			'Inspect request failed.',
			'Submit failed.',
			'Submit request failed.',
			'Batch submit failed.',
			'Batch submit request failed.',
			'AI analysis failed.',
			'AI request failed.',
			'Action failed.',
			'Copied!',
			'Copy',
			'Copy All',
			'Copy Info',
			'Copy Full Report',
			'Edit Post',
			'View',
			'Post ID',
			'Language',
			'Category',
			'Uncategorized',
			'Analyzed:',
			'Gemini AI SEO Audit',
			'Diagnosis & Next Step',
			'Key Issues Found',
			'Suggested High-CTR Titles',
			'Content Improvements',
			'Internal Linking Tips',
			'Priority:',
			'Keep & Refresh',
			'Fix Title / CTR',
			'Boost Index',
			'Merge Post',
			'Noindex / Prune',
			'Move this post to Draft? It will no longer be publicly accessible.',
			'Submit %d selected post(s) to Google Indexing API? (Already indexed or noindex posts will be skipped.)',
			'Move %d selected post(s) to Draft? They will no longer be publicly accessible.',
			'Move %d selected post(s) to Trash? You can still restore them from WordPress Trash.',
			'PERMANENTLY DELETE %d selected post(s)? This cannot be undone!',
			'Applying...',
			'Apply',
			'Set to noindex (Rank Math)',
			'Restore to index (Rank Math)',
			'Checked:',
			'Submitted:',
			'No eligible unindexed posts to submit (check cooldown / noindex / daily cap).',
			'Submitted to Google Indexing API!',
			'Reloading...',
			'Loaded %d models from API. Select a model and click Save Settings.',
		);
		$out = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::t( $k );
		}
		return $out;
	}

	/**
	 * Crisp inline SVG flag for Polylang language codes (renders cleanly on Windows/macOS/Linux).
	 *
	 * @param string $slug Language slug (e.g. 'th', 'en', 'vi', 'zh', 'ja', 'ko', 'de', 'fr').
	 * @return string Safe SVG HTML.
	 */
	public static function render_flag_svg( $slug ) {
		$code = strtolower( substr( preg_replace( '/[^a-zA-Z]/', '', (string) $slug ), 0, 2 ) );
		switch ( $code ) {
			case 'th':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#A51931"/><rect y="2.67" width="24" height="10.66" fill="#FFFFFF"/><rect y="5.33" width="24" height="5.34" fill="#2D2A4A"/></svg>';
			case 'vi':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#DA251D"/><polygon points="12,3.4 13.15,6.9 16.85,6.9 13.85,9.05 15,12.55 12,10.4 9,12.55 10.15,9.05 7.15,6.9 10.85,6.9" fill="#FFCD00"/></svg>';
			case 'en':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#012169"/><path d="M0,0 L24,16 M24,0 L0,16" stroke="#FFFFFF" stroke-width="3"/><path d="M0,0 L24,16 M24,0 L0,16" stroke="#C8102E" stroke-width="1.5"/><path d="M12,0 V16 M0,8 H24" stroke="#FFFFFF" stroke-width="5"/><path d="M12,0 V16 M0,8 H24" stroke="#C8102E" stroke-width="3"/></svg>';
			case 'zh':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#DE2910"/><polygon points="5.5,3 6.2,5.1 8.4,5.1 6.6,6.4 7.3,8.5 5.5,7.2 3.7,8.5 4.4,6.4 2.6,5.1 4.8,5.1" fill="#FFDE00"/></svg>';
			case 'ja':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1"/><circle cx="12" cy="8" r="4.5" fill="#BC002D"/></svg>';
			case 'ko':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1"/><circle cx="12" cy="8" r="4.2" fill="#CD2E3A"/><path d="M7.8,8 A4.2,4.2 0 0,0 16.2,8 A2.1,2.1 0 0,1 12,8 A2.1,2.1 0 0,0 7.8,8 Z" fill="#0047A0"/></svg>';
			case 'de':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#FFCE00"/><rect width="24" height="10.67" fill="#DD0000"/><rect width="24" height="5.33" fill="#000000"/></svg>';
			case 'fr':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#FFFFFF"/><rect width="8" height="16" fill="#0055A4"/><rect x="16" width="8" height="16" fill="#EF4135"/></svg>';
			case 'es':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#AA151B"/><rect y="4" width="24" height="8" fill="#F1BF00"/></svg>';
			case 'id':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1"/><rect width="24" height="8" fill="#CE1126"/></svg>';
			case 'ms':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#CC0001"/><rect y="2.3" width="24" height="2.3" fill="#FFFFFF"/><rect y="6.9" width="24" height="2.3" fill="#FFFFFF"/><rect y="11.5" width="24" height="2.3" fill="#FFFFFF"/><rect width="12" height="8.5" fill="#010066"/><circle cx="5.5" cy="4.3" r="2.2" fill="#FFCC00"/><circle cx="6.4" cy="4.3" r="1.8" fill="#010066"/></svg>';
			case 'lo':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#CE1126"/><rect y="4" width="24" height="8" fill="#002868"/><circle cx="12" cy="8" r="2.8" fill="#FFFFFF"/></svg>';
			case 'km':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#032EA1"/><rect y="4" width="24" height="8" fill="#E00025"/><rect x="8.5" y="6.5" width="7" height="3.5" fill="#FFFFFF"/></svg>';
			case 'my':
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#EA2839"/><rect width="24" height="10.67" fill="#34B233"/><rect width="24" height="5.33" fill="#FECB00"/><polygon points="12,3.8 13.1,7.1 16.5,7.1 13.7,9.1 14.8,12.3 12,10.3 9.2,12.3 10.3,9.1 7.5,7.1 10.9,7.1" fill="#FFFFFF"/></svg>';
			default:
				return '<svg class="gawao-flag-svg" viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#E2E8F0"/><circle cx="12" cy="8" r="5" fill="none" stroke="#64748B" stroke-width="1.4"/><path d="M7,8 H17 M12,3 V13" stroke="#64748B" stroke-width="1.2"/></svg>';
		}
	}
}
