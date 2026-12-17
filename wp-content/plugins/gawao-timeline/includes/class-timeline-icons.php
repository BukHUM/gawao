<?php
/**
 * Zero-CDN Built-in Inline SVG Icons & FontAwesome Mapper.
 *
 * @package Gawao_Timeline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Timeline_Icons {

	/**
	 * Return all built-in icon keys and human labels.
	 *
	 * @return array<string, string>
	 */
	public static function get_choices() {
		return array(
			'dot'      => Gawao_Timeline_I18n::t( 'Minimal Dot', array( 'th' => 'จุดวงกลมมินิมอล (Dot)' ) ),
			'rocket'   => Gawao_Timeline_I18n::t( 'Rocket / Launch', array( 'th' => 'จรวดเปิดตัว (Rocket)' ) ),
			'check'    => Gawao_Timeline_I18n::t( 'Check / Done', array( 'th' => 'เครื่องหมายถูก (Check)' ) ),
			'star'     => Gawao_Timeline_I18n::t( 'Star / Highlight', array( 'th' => 'ดาวเด่น (Star)' ) ),
			'code'     => Gawao_Timeline_I18n::t( 'Code / Release', array( 'th' => 'โค้ด / อัปเดตระบบ (Code)' ) ),
			'bolt'     => Gawao_Timeline_I18n::t( 'Bolt / Speed', array( 'th' => 'สายฟ้า / ประสิทธิภาพ (Bolt)' ) ),
			'flag'     => Gawao_Timeline_I18n::t( 'Flag / Milestone', array( 'th' => 'ธงเป้าหมาย (Flag)' ) ),
			'calendar' => Gawao_Timeline_I18n::t( 'Calendar / Event', array( 'th' => 'ปฏิทิน / อีเวนต์ (Calendar)' ) ),
			'award'    => Gawao_Timeline_I18n::t( 'Award / Achievement', array( 'th' => 'รางวัลความสำเร็จ (Award)' ) ),
			'shield'   => Gawao_Timeline_I18n::t( 'Shield / Security', array( 'th' => 'โล่ความปลอดภัย (Shield)' ) ),
		);
	}

	/**
	 * Sanitize an icon key against allowed keys.
	 *
	 * @param string $key Raw icon key.
	 * @return string
	 */
	public static function sanitize_key( $key ) {
		$key     = sanitize_key( (string) $key );
		$choices = self::get_choices();
		return isset( $choices[ $key ] ) ? $key : 'dot';
	}

	/**
	 * Render crisp inline SVG markup for a given icon key.
	 *
	 * @param string $key  Icon key.
	 * @param int    $size Pixel width/height.
	 * @return string Safe SVG HTML.
	 */
	public static function get_svg( $key, $size = 16 ) {
		$key  = self::sanitize_key( $key );
		$size = max( 12, min( 36, (int) $size ) );

		$paths = array(
			'dot'      => '<circle cx="12" cy="12" r="4.5" fill="currentColor" stroke="none"/>',
			'rocket'   => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
			'check'    => '<path d="M20 6 9 17l-5-5"/>',
			'star'     => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
			'code'     => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
			'bolt'     => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
			'flag'     => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/>',
			'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>',
			'award'    => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
			'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		);

		$inner = isset( $paths[ $key ] ) ? $paths[ $key ] : $paths['dot'];

		return sprintf(
			'<svg class="gtl-svg gtl-svg--%1$s" xmlns="http://www.w3.org/2000/svg" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $key ),
			$size,
			$inner
		);
	}

	/**
	 * Map a FontAwesome icon class string (e.g. "fas fa-rocket", "fa fa-check-circle")
	 * from Cool Timeline to the closest built-in zero-CDN SVG icon key.
	 *
	 * @param string $fa_class FontAwesome icon string.
	 * @return string Built-in icon key.
	 */
	public static function map_fontawesome_to_key( $fa_class ) {
		$fa = strtolower( trim( (string) $fa_class ) );
		if ( '' === $fa ) {
			return 'calendar';
		}

		$rules = array(
			'rocket'   => array( 'rocket', 'paper-plane', 'send', 'plane', 'space', 'shuttle', 'fire' ),
			'check'    => array( 'check', 'thumbs-up', 'ok', 'smile', 'heart', 'handshake' ),
			'star'     => array( 'star', 'sparkles', 'gem', 'diamond', 'magic', 'sun', 'crown' ),
			'code'     => array( 'code', 'terminal', 'laptop', 'desktop', 'cog', 'gear', 'wrench', 'bug', 'database', 'server', 'microchip', 'cube' ),
			'bolt'     => array( 'bolt', 'flash', 'tachometer', 'gauge', 'chart', 'line-chart', 'trend', 'signal' ),
			'flag'     => array( 'flag', 'map', 'pin', 'location', 'compass', 'bullseye', 'crosshairs', 'milestone', 'building', 'university', 'home' ),
			'award'    => array( 'trophy', 'award', 'medal', 'certificate', 'graduation', 'gift', 'ribbon' ),
			'shield'   => array( 'shield', 'lock', 'key', 'user-shield', 'security', 'safe', 'umbrella' ),
			'calendar' => array( 'calendar', 'clock', 'hourglass', 'history', 'bell', 'bullhorn', 'newspaper' ),
			'dot'      => array( 'circle', 'dot' ),
		);

		foreach ( $rules as $target_key => $keywords ) {
			foreach ( $keywords as $kw ) {
				if ( false !== strpos( $fa, $kw ) ) {
					return $target_key;
				}
			}
		}

		return 'calendar';
	}
}
