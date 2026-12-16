<?php
/**
 * Lightweight bilingual i18n helper for Gawao Site Auditor (English default, Thai when admin locale is Thai).
 *
 * @package Gawao_Site_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Auditor_I18n {

	/**
	 * Cached Thai check.
	 *
	 * @var bool|null
	 */
	private static $is_th = null;

	/**
	 * Whether active admin user locale is Thai.
	 *
	 * @return bool
	 */
	public static function is_thai() {
		if ( null === self::$is_th ) {
			$locale      = function_exists( 'determine_locale' ) ? determine_locale() : get_user_locale();
			self::$is_th = ( 0 === strpos( (string) $locale, 'th' ) );
		}
		return self::$is_th;
	}

	/**
	 * Return localized string (English default, Thai if admin locale is Thai).
	 *
	 * @param string $en English label.
	 * @param string $th Thai label.
	 * @return string
	 */
	public static function t( $en, $th = '' ) {
		if ( '' !== $th && self::is_thai() ) {
			return $th;
		}
		return $en;
	}
}
