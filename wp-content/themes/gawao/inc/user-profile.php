<?php
/**
 * Gawao Author Profile Enhancements:
 * 1. Custom User Avatar Uploader (Media Library modal + direct computer file upload + URL fallback, zero Gravatar dependency)
 * 2. Multi-Link Author Social & Developer Profiles (GitHub, YouTube, X, LinkedIn, Facebook,
 *    Instagram, TikTok, Threads, LINE, Telegram, Discord, Website + Unlimited Custom Links)
 * 3. Automatic Rank Math JSON-LD Person `sameAs` enrichment for E-E-A-T SEO
 * 4. Respects logged-in user's configured WordPress Profile Language (English / Thai)
 *
 * @package Gawao
 * @since 1.2.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Localize admin string according to the logged-in user's configured WordPress language.
 *
 * @param string $en English text.
 * @param string $th Thai text.
 * @return string
 */
function gawao_up_t( $en, $th = '' ) {
	if ( function_exists( 'gawao_admin_t' ) ) {
		return gawao_admin_t( $en, $th );
	}
	$loc = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
	return ( '' !== $th && 0 === strpos( strtolower( (string) $loc ), 'th' ) ) ? $th : $en;
}

/**
 * Registry of supported preset social & developer platforms with inline SVG icons.
 *
 * @return array<string, array<string, string>>
 */
function gawao_get_author_social_platforms() {
	return array(
		'github'    => array(
			'label'       => 'GitHub',
			'placeholder' => 'https://github.com/username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5a11.5 11.5 0 0 0-3.64 22.41c.58.11.79-.25.79-.56v-2.02c-3.2.7-3.88-1.37-3.88-1.37-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.56-.29-5.25-1.28-5.25-5.69 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.05 11.05 0 0 1 5.8 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.12 3.05.74.81 1.18 1.83 1.18 3.09 0 4.42-2.7 5.39-5.27 5.68.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0 0 12 .5Z"/></svg>',
		),
		'youtube'   => array(
			'label'       => 'YouTube',
			'placeholder' => 'https://www.youtube.com/@channel',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81ZM9.55 15.57V8.43L15.82 12l-6.27 3.57Z"/></svg>',
		),
		'x'         => array(
			'label'       => 'X (Twitter)',
			'placeholder' => 'https://x.com/username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.67l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23Zm-1.16 17.52h1.83L7.08 4.13H5.12l11.96 15.64Z"/></svg>',
		),
		'facebook'  => array(
			'label'       => 'Facebook',
			'placeholder' => 'https://www.facebook.com/username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22.68 12c0-5.9-4.78-10.68-10.68-10.68S1.32 6.1 1.32 12c0 5.33 3.9 9.75 9.01 10.55v-7.46H7.62V12h2.71V9.65c0-2.68 1.59-4.16 4.04-4.16 1.17 0 2.39.21 2.39.21v2.63h-1.35c-1.33 0-1.74.82-1.74 1.67V12h2.97l-.48 3.09h-2.49v7.46c5.11-.8 9.01-5.22 9.01-10.55Z"/></svg>',
		),
		'linkedin'  => array(
			'label'       => 'LinkedIn',
			'placeholder' => 'https://www.linkedin.com/in/username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3A2 2 0 0 1 21 5v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14Zm-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75ZM6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68Zm1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>',
		),
		'instagram' => array(
			'label'       => 'Instagram',
			'placeholder' => 'https://www.instagram.com/username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.43.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23a3.72 3.72 0 0 1-2.28 2.28c-.43.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.72 3.72 0 0 1-2.28-2.28c-.16-.43-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23a3.72 3.72 0 0 1 2.28-2.28c.43-.16 1.06-.36 2.23-.41 1.27-.06 1.65-.07 4.85-.07M12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63a5.88 5.88 0 0 0-3.51 3.51C.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91a5.88 5.88 0 0 0 3.51 3.51c.76.3 1.64.5 2.91.56 1.28.06 1.69.07 4.95.07s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56a5.88 5.88 0 0 0 3.51-3.51c.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91A5.88 5.88 0 0 0 19.86.63C19.1.33 18.22.13 16.95.07 15.67.01 15.26 0 12 0Zm0 5.84A6.16 6.16 0 1 0 18.16 12 6.16 6.16 0 0 0 12 5.84Zm0 10.16A4 4 0 1 1 16 12a4 4 0 0 1-4 4Zm6.41-11.85a1.44 1.44 0 1 0 1.44 1.44 1.44 1.44 0 0 0-1.44-1.44Z"/></svg>',
		),
		'tiktok'    => array(
			'label'       => 'TikTok',
			'placeholder' => 'https://www.tiktok.com/@username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.27 6.27 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.73a8.17 8.17 0 0 0 4.77 1.52V6.8a4.85 4.85 0 0 1-1-.11Z"/></svg>',
		),
		'threads'   => array(
			'label'       => 'Threads',
			'placeholder' => 'https://www.threads.net/@username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.19 2C6.8 2 3.19 5.85 3.19 12s3.61 10 9 10c3.64 0 6.45-1.45 7.91-4.08l-1.93-1.08C17.1 18.78 15 19.82 12.19 19.82c-4.12 0-6.75-2.96-6.75-7.82s2.63-7.82 6.75-7.82c3.89 0 6.36 2.53 6.55 6.69-.46-.22-.97-.39-1.53-.51-.22-2.75-1.95-4.46-4.78-4.46-2.72 0-4.64 1.62-4.88 4.08l2.14.23c.16-1.39 1.19-2.25 2.71-2.25 1.66 0 2.68.93 2.75 2.45a11.3 11.3 0 0 0-2.18-.2c-2.91 0-4.86 1.43-4.86 3.57 0 2.15 1.84 3.58 4.58 3.58 2.48 0 4.18-1.22 4.65-3.33.76.33 1.28.86 1.28 1.56 0 1.05-.96 1.78-2.34 1.78h-.33v2.05h.36c2.64 0 4.46-1.57 4.46-3.84 0-1.47-.83-2.66-2.24-3.32.02-.17.03-.35.03-.53C20.94 6.13 17.4 2 12.19 2Zm.52 13.38c-1.48 0-2.43-.64-2.43-1.63 0-.98.97-1.6 2.56-1.6.76 0 1.52.09 2.24.26-.33 1.88-1.15 2.97-2.37 2.97Z"/></svg>',
		),
		'line'      => array(
			'label'       => 'LINE',
			'placeholder' => 'https://line.me/R/ti/p/@account',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 10.68C22 6.17 17.51 2.5 12 2.5S2 6.17 2 10.68c0 4.04 3.56 7.43 8.37 8.07.33.07.77.22.88.5.1.26.07.66.03.92l-.14.86c-.04.26-.2 1.01.89.55 1.09-.46 5.88-3.46 8.02-5.93C21.37 14.17 22 12.51 22 10.68Z"/></svg>',
		),
		'telegram'  => array(
			'label'       => 'Telegram',
			'placeholder' => 'https://t.me/username',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M11.94 0A12 12 0 1 0 24 12 12 12 0 0 0 11.94 0Zm5.84 8.22-1.97 9.28c-.15.66-.54.82-1.09.51l-3-2.21-1.45 1.4c-.16.16-.3.3-.61.3l.22-3.06 5.56-5.02c.24-.22-.05-.33-.37-.12L8.19 13.62l-2.96-.93c-.64-.2-.66-.64.14-.95l11.57-4.46c.54-.2 1.01.13.84.94Z"/></svg>',
		),
		'discord'   => array(
			'label'       => 'Discord',
			'placeholder' => 'https://discord.gg/invite',
			'svg'         => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.32 4.37a19.8 19.8 0 0 0-4.89-1.52.07.07 0 0 0-.08.04c-.21.38-.44.87-.61 1.25a18.27 18.27 0 0 0-5.49 0 12.64 12.64 0 0 0-.62-1.25.08.08 0 0 0-.08-.04c-1.72.3-3.37.83-4.89 1.52a.07.07 0 0 0-.03.03C.53 9.05-.32 13.58.1 18.06a.08.08 0 0 0 .03.06 19.9 19.9 0 0 0 5.99 3.03.08.08 0 0 0 .08-.03c.46-.63.87-1.3 1.22-2a.08.08 0 0 0-.04-.11 13.1 13.1 0 0 1-1.87-.9.08.08 0 0 1-.01-.12c.13-.09.25-.19.37-.29a.07.07 0 0 1 .08-.01c3.93 1.79 8.18 1.79 12.06 0a.07.07 0 0 1 .08.01c.12.1.25.2.37.29a.08.08 0 0 1-.01.13c-.6.35-1.22.65-1.87.89a.08.08 0 0 0-.04.11c.36.7.77 1.37 1.22 2a.08.08 0 0 0 .08.03 19.83 19.83 0 0 0 6-3.03.08.08 0 0 0 .03-.06c.5-5.18-.84-9.68-3.55-13.66a.06.06 0 0 0-.03-.03ZM8.02 15.33c-1.18 0-2.16-1.08-2.16-2.42 0-1.33.96-2.42 2.16-2.42 1.21 0 2.18 1.1 2.16 2.42 0 1.34-.96 2.42-2.16 2.42Zm7.97 0c-1.18 0-2.16-1.08-2.16-2.42 0-1.33.96-2.42 2.16-2.42 1.21 0 2.18 1.1 2.16 2.42 0 1.34-.95 2.42-2.16 2.42Z"/></svg>',
		),
		'website'   => array(
			'label'       => 'Website',
			'placeholder' => 'https://example.com',
			'svg'         => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
		),
	);
}

/**
 * Resolve WP User ID from any $id_or_email value passed to get_avatar / pre_get_avatar_data.
 *
 * @param mixed $id_or_email User ID, WP_User, WP_Post, WP_Comment, or email string.
 * @return int User ID or 0 if guest/unknown.
 */
function gawao_resolve_avatar_user_id( $id_or_email ) {
	if ( is_numeric( $id_or_email ) ) {
		return absint( $id_or_email );
	}
	if ( $id_or_email instanceof WP_User ) {
		return absint( $id_or_email->ID );
	}
	if ( $id_or_email instanceof WP_Post ) {
		return absint( $id_or_email->post_author );
	}
	if ( $id_or_email instanceof WP_Comment ) {
		if ( ! empty( $id_or_email->user_id ) ) {
			return absint( $id_or_email->user_id );
		}
		if ( ! empty( $id_or_email->comment_author_email ) ) {
			$u = get_user_by( 'email', $id_or_email->comment_author_email );
			return $u ? absint( $u->ID ) : 0;
		}
		return 0;
	}
	if ( is_string( $id_or_email ) && false !== strpos( $id_or_email, '@' ) ) {
		$u = get_user_by( 'email', $id_or_email );
		return $u ? absint( $u->ID ) : 0;
	}
	return 0;
}

/**
 * Get custom uploaded avatar URL for a user (if configured).
 *
 * @param int $user_id WP user ID.
 * @param int $size    Requested pixel size.
 * @return string Avatar URL or empty string.
 */
function gawao_get_user_custom_avatar_url( $user_id, $size = 96 ) {
	$user_id = absint( $user_id );
	if ( $user_id <= 0 ) {
		return '';
	}

	$att_id = absint( get_user_meta( $user_id, '_gawao_avatar_id', true ) );
	if ( $att_id > 0 ) {
		$img_size = ( $size <= 96 ) ? 'thumbnail' : 'medium';
		$img_url  = wp_get_attachment_image_url( $att_id, $img_size );
		if ( ! $img_url ) {
			$img_url = wp_get_attachment_url( $att_id );
		}
		if ( ! empty( $img_url ) ) {
			return $img_url;
		}
	}

	$custom_url = trim( (string) get_user_meta( $user_id, '_gawao_avatar_url', true ) );
	if ( '' !== $custom_url ) {
		return $custom_url;
	}

	return '';
}

/**
 * Override WordPress avatar URL globally when a user has set a Custom Avatar in their profile.
 *
 * @param array $args        Avatar data args.
 * @param mixed $id_or_email Identifier passed to get_avatar().
 * @return array
 */
function gawao_filter_pre_get_avatar_data( $args, $id_or_email ) {
	$user_id = gawao_resolve_avatar_user_id( $id_or_email );
	if ( $user_id <= 0 ) {
		return $args;
	}

	$size       = isset( $args['size'] ) ? absint( $args['size'] ) : 96;
	$custom_url = gawao_get_user_custom_avatar_url( $user_id, $size );
	if ( '' !== $custom_url ) {
		$args['url']          = $custom_url;
		$args['found_avatar'] = true;
	}

	return $args;
}
add_filter( 'pre_get_avatar_data', 'gawao_filter_pre_get_avatar_data', 999, 2 );

/**
 * Detect matching platform icon SVG from any URL (for custom extra links).
 *
 * @param string $url Target URL.
 * @return string Inline SVG markup.
 */
function gawao_detect_link_icon_svg( $url ) {
	$platforms = gawao_get_author_social_platforms();
	$host      = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$map       = array(
		'github.com'    => 'github',
		'github.io'     => 'github',
		'youtube.com'   => 'youtube',
		'youtu.be'      => 'youtube',
		'x.com'         => 'x',
		'twitter.com'   => 'x',
		'facebook.com'  => 'facebook',
		'fb.com'        => 'facebook',
		'linkedin.com'  => 'linkedin',
		'instagram.com' => 'instagram',
		'tiktok.com'    => 'tiktok',
		'threads.net'   => 'threads',
		'line.me'       => 'line',
		't.me'          => 'telegram',
		'telegram.me'   => 'telegram',
		'discord.gg'    => 'discord',
		'discord.com'   => 'discord',
	);
	foreach ( $map as $domain => $key ) {
		if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
			return $platforms[ $key ]['svg'];
		}
	}
	return $platforms['website']['svg'];
}

/**
 * Retrieve all configured social & custom links for an author in display order.
 *
 * @param int $user_id WP User ID.
 * @return array<int, array{key:string,label:string,url:string,svg:string,is_custom:bool}>
 */
function gawao_get_author_profile_links( $user_id ) {
	$user_id = absint( $user_id );
	if ( $user_id <= 0 ) {
		return array();
	}

	$platforms = gawao_get_author_social_platforms();
	$saved_map = get_user_meta( $user_id, '_gawao_social_links', true );
	if ( ! is_array( $saved_map ) ) {
		$saved_map = array();
	}

	$items     = array();
	$seen_urls = array();

	foreach ( $platforms as $key => $meta ) {
		$raw_url = isset( $saved_map[ $key ] ) ? trim( (string) $saved_map[ $key ] ) : '';
		if ( '' === $raw_url && 'website' === $key ) {
			$wp_url = trim( (string) get_the_author_meta( 'url', $user_id ) );
			if ( '' !== $wp_url && false === strpos( $wp_url, 'gawao.com' ) ) {
				$raw_url = $wp_url;
			}
		}
		if ( '' !== $raw_url ) {
			$norm = strtolower( untrailingslashit( $raw_url ) );
			if ( ! isset( $seen_urls[ $norm ] ) ) {
				$seen_urls[ $norm ] = true;
				$items[]            = array(
					'key'       => $key,
					'label'     => $meta['label'],
					'url'       => $raw_url,
					'svg'       => $meta['svg'],
					'is_custom' => false,
				);
			}
		}
	}

	$custom_links = get_user_meta( $user_id, '_gawao_custom_links', true );
	if ( is_array( $custom_links ) ) {
		foreach ( $custom_links as $row ) {
			$c_url = isset( $row['url'] ) ? trim( (string) $row['url'] ) : '';
			if ( '' === $c_url ) {
				continue;
			}
			$norm = strtolower( untrailingslashit( $c_url ) );
			if ( isset( $seen_urls[ $norm ] ) ) {
				continue;
			}
			$seen_urls[ $norm ] = true;
			$c_label            = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';
			if ( '' === $c_label ) {
				$host    = (string) wp_parse_url( $c_url, PHP_URL_HOST );
				$c_label = '' !== $host ? preg_replace( '/^www\./i', '', $host ) : 'Link';
			}
			$items[] = array(
				'key'       => 'custom',
				'label'     => $c_label,
				'url'       => $c_url,
				'svg'       => gawao_detect_link_icon_svg( $c_url ),
				'is_custom' => true,
			);
		}
	}

	return $items;
}

/**
 * Fix Rank Math upstream PHP 8.x Warning ("Undefined array key 'url' in includes/modules/schema/snippets/class-author.php on line 41"):
 * Rank Math's JsonLD::json_ld() only calls get_parts() when is_singular() is true, leaving $jsonld->parts empty ([])
 * on author archive requests (is_author()) when titles.disable_author_archives is set, causing class-author.php:41 to warn.
 * Pre-populating $jsonld->parts['url'] at priority 5 (before Rank Math's add_context_data at priority 10) fixes it cleanly
 * and survives all future Rank Math plugin updates.
 *
 * @param array       $data   Rank Math JSON-LD graph array.
 * @param object|null $jsonld RankMath\Schema\JsonLD instance.
 * @return array
 */
function gawao_fix_rankmath_jsonld_parts_url( $data, $jsonld = null ) {
	if ( is_object( $jsonld ) && property_exists( $jsonld, 'parts' ) ) {
		if ( ! is_array( $jsonld->parts ) ) {
			$jsonld->parts = array();
		}
		if ( empty( $jsonld->parts['url'] ) ) {
			if ( is_author() ) {
				$aid                  = absint( get_queried_object_id() );
				$jsonld->parts['url'] = $aid > 0 ? (string) get_author_posts_url( $aid ) : home_url( '/' );
			} elseif ( is_singular() ) {
				$pid                  = absint( get_queried_object_id() );
				$jsonld->parts['url'] = $pid > 0 ? (string) get_permalink( $pid ) : home_url( '/' );
			} else {
				$jsonld->parts['url'] = home_url( '/' );
			}
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'gawao_fix_rankmath_jsonld_parts_url', 5, 2 );

/**
 * Enrich Rank Math JSON-LD Person entity `sameAs` array with the author's verified social/GitHub links.
 *
 * @param array $data Rank Math JSON-LD graph array.
 * @return array
 */
function gawao_enrich_rankmath_author_sameas( $data ) {
	if ( ! is_singular() && ! is_author() ) {
		return $data;
	}
	$author_id = is_author() ? absint( get_queried_object_id() ) : absint( get_post_field( 'post_author', get_queried_object_id() ) );
	if ( $author_id <= 0 ) {
		return $data;
	}
	$links = gawao_get_author_profile_links( $author_id );
	if ( empty( $links ) ) {
		return $data;
	}
	$urls = array();
	foreach ( $links as $item ) {
		$urls[] = esc_url_raw( $item['url'] );
	}
	foreach ( $data as $key => $entity ) {
		if ( is_array( $entity ) && isset( $entity['@type'] ) && 'Person' === $entity['@type'] ) {
			$existing               = isset( $entity['sameAs'] ) && is_array( $entity['sameAs'] ) ? $entity['sameAs'] : array();
			$data[ $key ]['sameAs'] = array_values( array_unique( array_merge( $existing, $urls ) ) );
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'gawao_enrich_rankmath_author_sameas', 25 );

/**
 * Enable multipart file upload on User Profile & Edit User form so direct computer file uploads work seamlessly.
 */
function gawao_user_edit_form_multipart_tag() {
	echo ' enctype="multipart/form-data"';
}
add_action( 'user_edit_form_tag', 'gawao_user_edit_form_multipart_tag' );

/**
 * Enqueue WP Media uploader on User Profile & Edit User admin screens.
 *
 * @param string $hook Current admin page hook.
 */
function gawao_enqueue_user_profile_admin_assets( $hook ) {
	global $pagenow;
	$targets = array( 'profile.php', 'user-edit.php' );
	if ( ! in_array( $hook, $targets, true ) && ! in_array( (string) $pagenow, $targets, true ) ) {
		return;
	}
	if ( current_user_can( 'upload_files' ) ) {
		wp_enqueue_media();
	}
}
add_action( 'admin_enqueue_scripts', 'gawao_enqueue_user_profile_admin_assets' );

/**
 * Render Custom Avatar Uploader & Multi-Link Social Profile UI on Users -> Profile / Edit User.
 *
 * @param WP_User $user User object being edited.
 */
function gawao_render_user_profile_fields( $user ) {
	if ( ! ( $user instanceof WP_User ) ) {
		return;
	}

	if ( current_user_can( 'upload_files' ) ) {
		wp_enqueue_media();
	}

	$att_id          = absint( get_user_meta( $user->ID, '_gawao_avatar_id', true ) );
	$avatar_url      = trim( (string) get_user_meta( $user->ID, '_gawao_avatar_url', true ) );
	$preview_url     = gawao_get_user_custom_avatar_url( $user->ID, 128 );
	$default_mystery = 'https://secure.gravatar.com/avatar/?s=128&d=mm&r=g';
	if ( '' === $preview_url ) {
		$preview_url = get_avatar_url( $user->ID, array( 'size' => 128 ) );
	}

	$custom_role  = (string) get_user_meta( $user->ID, '_gawao_author_role', true );
	$platforms    = gawao_get_author_social_platforms();
	$saved_social = get_user_meta( $user->ID, '_gawao_social_links', true );
	if ( ! is_array( $saved_social ) ) {
		$saved_social = array();
	}
	$custom_links = get_user_meta( $user->ID, '_gawao_custom_links', true );
	if ( ! is_array( $custom_links ) ) {
		$custom_links = array();
	}

	wp_nonce_field( 'gawao_save_user_profile_' . $user->ID, 'gawao_user_profile_nonce' );
	?>
	<style>
		.gawao-up-card { background:#fff; border:1px solid #dcdcde; border-radius:10px; padding:18px 22px; max-width:880px; margin:14px 0 24px; box-shadow:0 1px 3px rgba(0,0,0,.04); }
		.gawao-up-avatar-row { display:flex; align-items:center; gap:20px; flex-wrap:wrap; }
		.gawao-up-avatar-img { width:92px; height:92px; aspect-ratio:1/1; border-radius:14px; object-fit:cover; border:3px solid #f0f6fc; box-shadow:0 2px 8px rgba(0,0,0,.1); background:#f6f7f7; }
		.gawao-up-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(360px, 1fr)); gap:12px 18px; margin-top:10px; }
		.gawao-up-field label { display:flex; align-items:center; gap:7px; font-weight:600; font-size:13px; color:#1d2327; margin-bottom:5px; }
		.gawao-up-field label svg { width:16px; height:16px; color:#2271b1; flex-shrink:0; }
		.gawao-up-field input[type="url"], .gawao-up-field input[type="text"] { width:100%; }
		.gawao-up-repeater-row { display:flex; align-items:center; gap:10px; margin-bottom:8px; flex-wrap:wrap; }
		.gawao-up-repeater-row .gawao-up-lbl { width:200px; flex-shrink:0; }
		.gawao-up-repeater-row .gawao-up-url { flex:1; min-width:240px; }
		.gawao-up-file-badge { display:inline-block; font-size:12px; color:#15803d; background:#dcfce7; border:1px solid #bbf7d0; padding:2px 9px; border-radius:999px; font-weight:600; }
	</style>

	<h2 id="gawao-author-profile"><?php echo esc_html( gawao_up_t( 'Gawao Author Profile — Avatar & Social / Developer Links', 'โปรไฟล์ผู้เขียน Gawao — รูป Avatar & ลิงก์โซเชียล/นักพัฒนา' ) ); ?></h2>
	<div class="gawao-up-card">
		<h3 style="margin-top:0;margin-bottom:12px;"><?php echo esc_html( gawao_up_t( '1. Author Avatar (Custom Profile Picture)', '1. รูปโปรไฟล์ผู้เขียน (Custom Avatar)' ) ); ?></h3>
		<div class="gawao-up-avatar-row">
			<img id="gawao-avatar-preview" src="<?php echo esc_url( $preview_url ); ?>" data-default="<?php echo esc_url( $default_mystery ); ?>" alt="" class="gawao-up-avatar-img" />
			<div style="flex:1;min-width:260px;">
				<input type="hidden" name="gawao_avatar_id" id="gawao-avatar-id" value="<?php echo esc_attr( $att_id ? $att_id : '' ); ?>" />
				<input type="file" name="gawao_avatar_file" id="gawao-avatar-file" accept="image/webp,image/png,image/jpeg,image/gif" style="display:none;" />
				<p style="margin:0 0 8px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
					<?php if ( current_user_can( 'upload_files' ) ) : ?>
						<button type="button" class="button button-primary" id="gawao-avatar-upload-btn"><?php echo esc_html( gawao_up_t( 'Select / Upload Avatar', 'เลือกรูป / อัปโหลด Avatar' ) ); ?></button>
					<?php endif; ?>
					<button type="button" class="button <?php echo ! current_user_can( 'upload_files' ) ? 'button-primary' : ''; ?>" id="gawao-avatar-file-btn"><?php echo esc_html( gawao_up_t( 'Upload File from Computer', 'เลือกไฟล์จากเครื่อง' ) ); ?></button>
					<button type="button" class="button" id="gawao-avatar-remove-btn" <?php echo ( ! $att_id && '' === $avatar_url ) ? 'style="display:none;"' : ''; ?>><?php echo esc_html( gawao_up_t( 'Remove Avatar', 'ลบรูปโปรไฟล์' ) ); ?></button>
					<span id="gawao-avatar-file-status" class="gawao-up-file-badge" style="display:none;"></span>
				</p>
				<p class="description" style="margin:0 0 8px;">
					<?php echo esc_html( gawao_up_t( 'Recommended: square image >= 200x200px (WebP, PNG, or JPG). Replaces Gravatar everywhere across the site automatically (remember to click "Update Profile" at the bottom to save).', 'แนะนำรูปสี่เหลี่ยมจัตุรัสอย่างน้อย 200×200px (WebP, PNG หรือ JPG) แสดงผลแทน Gravatar ทุกจุดบนเว็บไซต์อัตโนมัติ (เมื่อเลือกแล้วอย่าลืมกดปุ่มบันทึกโปรไฟล์ด้านล่าง)' ) ); ?>
				</p>
				<input type="url" name="gawao_avatar_url" id="gawao-avatar-url" value="<?php echo esc_attr( $avatar_url ); ?>" class="regular-text" placeholder="<?php echo esc_attr( gawao_up_t( 'Or paste a direct image URL (https://...)', 'หรือวางลิงก์รูปภาพโดยตรง (https://...)' ) ); ?>" style="width:100%;max-width:460px;" />
			</div>
		</div>

		<hr style="margin:20px 0;border:0;border-top:1px solid #e2e8f0;" />

		<h3 style="margin:0 0 6px;"><?php echo esc_html( gawao_up_t( '2. Author Role Badge & Profile Links (GitHub, Social, Website, etc.)', '2. ตำแหน่ง/ป้ายกำกับผู้เขียน & ลิงก์โปรไฟล์ (GitHub, Social, Website ฯลฯ)' ) ); ?></h3>
		<p class="description" style="margin:0 0 14px;">
			<?php echo esc_html( gawao_up_t( 'Fill in only the platforms you want displayed in the Author Box below articles. Populated URLs are also added to Rank Math Person `sameAs` Schema for E-E-A-T SEO.', 'ใส่เฉพาะช่องที่ต้องการแสดงในกล่องผู้เขียน (Author Box) ท้ายบทความ และส่งเป็น Schema sameAs สำหรับ E-E-A-T SEO อัตโนมัติ' ) ); ?>
		</p>

		<div class="gawao-up-field" style="margin-bottom:16px;max-width:460px;">
			<label for="gawao_author_role"><?php echo esc_html( gawao_up_t( 'Role / Title Badge next to Author Name (leave blank for automatic multilingual editorial badge)', 'ตำแหน่ง / ป้ายกำกับข้างชื่อ (เว้นว่างเพื่อใช้ค่ามาตรฐานตามภาษาอัตโนมัติ)' ) ); ?></label>
			<input type="text" name="gawao_author_role" id="gawao_author_role" value="<?php echo esc_attr( $custom_role ); ?>" placeholder="<?php echo esc_attr( gawao_up_t( 'e.g. Editorial & Engineering Team · Est. 2016', 'เช่น กองบรรณาธิการ & ทีมพัฒนา · ก่อตั้งปี 2016' ) ); ?>" />
		</div>

		<div class="gawao-up-grid">
			<?php foreach ( $platforms as $key => $meta ) :
				$val = isset( $saved_social[ $key ] ) ? $saved_social[ $key ] : '';
				?>
				<div class="gawao-up-field">
					<label for="gawao_social_<?php echo esc_attr( $key ); ?>">
						<?php echo $meta['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $meta['label'] ); ?></span>
					</label>
					<input type="url" name="gawao_social[<?php echo esc_attr( $key ); ?>]" id="gawao_social_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $val ); ?>" placeholder="<?php echo esc_attr( $meta['placeholder'] ); ?>" />
				</div>
			<?php endforeach; ?>
		</div>

		<div style="margin-top:20px;">
			<label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
				<?php echo esc_html( gawao_up_t( 'Additional Custom Links (unlimited — e.g. GitLab, Hugging Face, Medium, Substack, Portfolio)', 'ลิงก์เพิ่มเติมอื่นๆ (เพิ่มได้ไม่จำกัด เช่น GitLab, Hugging Face, Medium, Substack, Portfolio ฯลฯ)' ) ); ?>
			</label>
			<div id="gawao-custom-links-list">
				<?php foreach ( $custom_links as $row ) :
					$c_lbl = isset( $row['label'] ) ? $row['label'] : '';
					$c_url = isset( $row['url'] ) ? $row['url'] : '';
					if ( '' === $c_lbl && '' === $c_url ) {
						continue;
					}
					?>
					<div class="gawao-up-repeater-row">
						<input type="text" name="gawao_custom_link_label[]" value="<?php echo esc_attr( $c_lbl ); ?>" class="gawao-up-lbl" placeholder="<?php echo esc_attr( gawao_up_t( 'Label (e.g. GitLab / Medium)', 'ชื่อปุ่ม เช่น GitLab / Medium' ) ); ?>" />
						<input type="url" name="gawao_custom_link_url[]" value="<?php echo esc_attr( $c_url ); ?>" class="gawao-up-url" placeholder="https://..." />
						<button type="button" class="button gawao-remove-link-row" aria-label="<?php echo esc_attr( gawao_up_t( 'Remove link', 'ลบลิงก์นี้' ) ); ?>">&times;</button>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="button" id="gawao-add-custom-link-btn" style="margin-top:4px;">
				+ <?php echo esc_html( gawao_up_t( 'Add Custom Link', 'เพิ่มลิงก์อื่นๆ' ) ); ?>
			</button>
		</div>
	</div>

	<script>
	document.addEventListener('DOMContentLoaded', function() {
		var frame;
		var uploadBtn  = document.getElementById('gawao-avatar-upload-btn');
		var fileBtn    = document.getElementById('gawao-avatar-file-btn');
		var fileInput  = document.getElementById('gawao-avatar-file');
		var fileStatus = document.getElementById('gawao-avatar-file-status');
		var removeBtn  = document.getElementById('gawao-avatar-remove-btn');
		var idInput    = document.getElementById('gawao-avatar-id');
		var urlInput   = document.getElementById('gawao-avatar-url');
		var preview    = document.getElementById('gawao-avatar-preview');

		// 1. Media Library Modal (wp.media loaded in admin_footer -> checked at click time!)
		if (uploadBtn) {
			uploadBtn.addEventListener('click', function(e) {
				e.preventDefault();
				if (typeof window.wp !== 'undefined' && window.wp.media) {
					if (frame) { frame.open(); return; }
					frame = window.wp.media({
						title: '<?php echo esc_js( gawao_up_t( 'Select or Upload Author Avatar', 'เลือกรูปโปรไฟล์ผู้เขียน (Avatar)' ) ); ?>',
						button: { text: '<?php echo esc_js( gawao_up_t( 'Use as Avatar', 'ใช้รูปนี้เป็น Avatar' ) ); ?>' },
						library: { type: 'image' },
						multiple: false
					});
					frame.on('select', function() {
						var att = frame.state().get('selection').first().toJSON();
						idInput.value = att.id || '';
						var thumb = (att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url) ? att.sizes.thumbnail.url : att.url;
						urlInput.value = att.url || '';
						if (fileInput) { fileInput.value = ''; }
						if (fileStatus) { fileStatus.style.display = 'none'; }
						if (preview && thumb) { preview.src = thumb; }
						if (removeBtn) { removeBtn.style.display = ''; }
					});
					frame.open();
				} else if (fileInput) {
					fileInput.click();
				}
			});
		}

		// 2. Direct Computer File Picker (instant FileReader preview + saved via media_handle_upload on Update Profile)
		if (fileBtn && fileInput) {
			fileBtn.addEventListener('click', function(e) {
				e.preventDefault();
				fileInput.click();
			});
			fileInput.addEventListener('change', function() {
				if (fileInput.files && fileInput.files[0]) {
					var f = fileInput.files[0];
					var reader = new FileReader();
					reader.onload = function(ev) {
						if (preview && ev.target && ev.target.result) {
							preview.src = ev.target.result;
						}
					};
					reader.readAsDataURL(f);
					if (fileStatus) {
						fileStatus.textContent = '<?php echo esc_js( gawao_up_t( 'Ready to upload on save: ', 'พร้อมอัปโหลดเมื่อกดบันทึก: ' ) ); ?>' + f.name;
						fileStatus.style.display = '';
					}
					if (removeBtn) { removeBtn.style.display = ''; }
				}
			});
		}

		// 3. Remove Avatar
		if (removeBtn) {
			removeBtn.addEventListener('click', function(e) {
				e.preventDefault();
				idInput.value = '';
				urlInput.value = '';
				if (fileInput) { fileInput.value = ''; }
				if (fileStatus) { fileStatus.style.display = 'none'; }
				if (preview && preview.dataset.default) { preview.src = preview.dataset.default; }
				removeBtn.style.display = 'none';
			});
		}

		// 4. Direct URL paste
		if (urlInput) {
			urlInput.addEventListener('change', function() {
				var v = urlInput.value.trim();
				if (v) {
					idInput.value = '';
					if (fileInput) { fileInput.value = ''; }
					if (fileStatus) { fileStatus.style.display = 'none'; }
					if (preview) { preview.src = v; }
					if (removeBtn) { removeBtn.style.display = ''; }
				}
			});
		}

		// 5. Unlimited Custom Links Repeater
		var listEl = document.getElementById('gawao-custom-links-list');
		var addBtn = document.getElementById('gawao-add-custom-link-btn');
		if (addBtn && listEl) {
			addBtn.addEventListener('click', function(e) {
				e.preventDefault();
				var row = document.createElement('div');
				row.className = 'gawao-up-repeater-row';
				row.innerHTML =
					'<input type="text" name="gawao_custom_link_label[]" value="" class="gawao-up-lbl" placeholder="<?php echo esc_js( gawao_up_t( 'Label (e.g. GitLab / Medium)', 'ชื่อปุ่ม เช่น GitLab / Medium' ) ); ?>" />' +
					'<input type="url" name="gawao_custom_link_url[]" value="" class="gawao-up-url" placeholder="https://..." />' +
					'<button type="button" class="button gawao-remove-link-row" aria-label="Remove">&times;</button>';
				listEl.appendChild(row);
			});
			listEl.addEventListener('click', function(e) {
				var btn = e.target.closest('.gawao-remove-link-row');
				if (btn) {
					e.preventDefault();
					var r = btn.closest('.gawao-up-repeater-row');
					if (r) { r.remove(); }
				}
			});
		}
	});
	</script>
	<?php
}
add_action( 'show_user_profile', 'gawao_render_user_profile_fields', 8 );
add_action( 'edit_user_profile', 'gawao_render_user_profile_fields', 8 );

/**
 * Save Custom Avatar & Multi-Link Author Social Profile fields.
 *
 * @param int $user_id ID of user being saved.
 */
function gawao_save_user_profile_fields( $user_id ) {
	if ( ! isset( $_POST['gawao_user_profile_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['gawao_user_profile_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'gawao_save_user_profile_' . $user_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}

	// 1. Custom Avatar (direct file upload takes precedence if a new file was chosen, else Media Library ID / URL)
	$att_id     = isset( $_POST['gawao_avatar_id'] ) ? absint( $_POST['gawao_avatar_id'] ) : 0;
	$avatar_url = isset( $_POST['gawao_avatar_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['gawao_avatar_url'] ) ) ) : '';

	if ( ! empty( $_FILES['gawao_avatar_file']['name'] ) && empty( $_FILES['gawao_avatar_file']['error'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$uploaded_id = media_handle_upload( 'gawao_avatar_file', 0 );
		if ( ! is_wp_error( $uploaded_id ) && $uploaded_id > 0 ) {
			$att_id     = absint( $uploaded_id );
			$avatar_url = (string) wp_get_attachment_url( $att_id );
		}
	}

	if ( $att_id > 0 && ! wp_attachment_is_image( $att_id ) ) {
		$att_id = 0;
	}
	if ( $att_id > 0 ) {
		update_user_meta( $user_id, '_gawao_avatar_id', $att_id );
	} else {
		delete_user_meta( $user_id, '_gawao_avatar_id' );
	}
	if ( '' !== $avatar_url ) {
		update_user_meta( $user_id, '_gawao_avatar_url', $avatar_url );
	} else {
		delete_user_meta( $user_id, '_gawao_avatar_url' );
	}

	// 2. Custom Author Role / Badge override
	$role_txt = isset( $_POST['gawao_author_role'] ) ? sanitize_text_field( trim( wp_unslash( $_POST['gawao_author_role'] ) ) ) : '';
	if ( '' !== $role_txt ) {
		update_user_meta( $user_id, '_gawao_author_role', $role_txt );
	} else {
		delete_user_meta( $user_id, '_gawao_author_role' );
	}

	// 3. Preset Social & Developer platform URLs
	$platforms  = gawao_get_author_social_platforms();
	$clean_map  = array();
	$posted_soc = ( isset( $_POST['gawao_social'] ) && is_array( $_POST['gawao_social'] ) ) ? wp_unslash( $_POST['gawao_social'] ) : array();
	foreach ( $platforms as $key => $meta ) {
		if ( ! empty( $posted_soc[ $key ] ) ) {
			$u = esc_url_raw( trim( (string) $posted_soc[ $key ] ) );
			if ( '' !== $u ) {
				$clean_map[ $key ] = $u;
			}
		}
	}
	if ( ! empty( $clean_map ) ) {
		update_user_meta( $user_id, '_gawao_social_links', $clean_map );
	} else {
		delete_user_meta( $user_id, '_gawao_social_links' );
	}

	// 4. Unlimited Custom Links repeater
	$labels      = ( isset( $_POST['gawao_custom_link_label'] ) && is_array( $_POST['gawao_custom_link_label'] ) ) ? wp_unslash( $_POST['gawao_custom_link_label'] ) : array();
	$urls        = ( isset( $_POST['gawao_custom_link_url'] ) && is_array( $_POST['gawao_custom_link_url'] ) ) ? wp_unslash( $_POST['gawao_custom_link_url'] ) : array();
	$clean_extra = array();
	$max_rows    = min( 30, count( $urls ) );
	for ( $i = 0; $i < $max_rows; $i++ ) {
		$u = isset( $urls[ $i ] ) ? esc_url_raw( trim( (string) $urls[ $i ] ) ) : '';
		if ( '' === $u ) {
			continue;
		}
		$l             = isset( $labels[ $i ] ) ? sanitize_text_field( trim( (string) $labels[ $i ] ) ) : '';
		$clean_extra[] = array(
			'label' => $l,
			'url'   => $u,
		);
	}
	if ( ! empty( $clean_extra ) ) {
		update_user_meta( $user_id, '_gawao_custom_links', $clean_extra );
	} else {
		delete_user_meta( $user_id, '_gawao_custom_links' );
	}
}
add_action( 'personal_options_update', 'gawao_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'gawao_save_user_profile_fields' );
