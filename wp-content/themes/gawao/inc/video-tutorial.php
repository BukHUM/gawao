<?php
/**
 * Gawao Video Tutorial — Zero-Bloat Lite YouTube Card, Meta Jump Pill & VideoObject Schema
 *
 * Features:
 * - Post Editor Meta Box (YouTube URL/ID, Duration, Optional Title, Placement) + REST API meta support
 * - Zero YouTube JS on initial page load (privacy-enhanced youtube-nocookie.com iframe loads only on click)
 * - Automatic 6-language UI labels (th, en, vi, de, fr, zh)
 * - Compact header meta jump button ("▶ Watch Video (4:32)") next to reading time
 * - Collapsible Theater Card injected cleanly after the intro paragraph (or before first <h2>)
 * - [gawao_video url="..." duration="4:32" title="..."] shortcode for manual placement
 * - Automatic Google-compliant VideoObject JSON-LD schema
 *
 * @package Gawao
 * @since 1.1.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register REST-accessible post meta for YouTube video tutorials.
 */
function gawao_video_register_meta() {
	$fields = array(
		'_gawao_video_url'      => 'esc_url_raw',
		'_gawao_video_duration' => 'sanitize_text_field',
		'_gawao_video_title'    => 'sanitize_text_field',
		'_gawao_video_position' => 'sanitize_key',
	);
	foreach ( $fields as $meta_key => $sanitize_cb ) {
		register_post_meta(
			'post',
			$meta_key,
			array(
				'show_in_rest'      => true,
				'single'            => true,
				'type'              => 'string',
				'sanitize_callback' => $sanitize_cb,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'gawao_video_register_meta' );

/**
 * Extract 11-character YouTube Video ID from any YouTube URL or bare ID.
 *
 * @param string $input Raw URL or ID.
 * @return string 11-char video ID or empty string.
 */
function gawao_video_extract_youtube_id( $input ) {
	$input = trim( (string) $input );
	if ( '' === $input ) {
		return '';
	}
	if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $input ) ) {
		return $input;
	}
	$patterns = array(
		'/(?:youtube\.com\/watch\?(?:[^&]+&)*v=)([a-zA-Z0-9_-]{11})/i',
		'/(?:youtu\.be\/)([a-zA-Z0-9_-]{11})/i',
		'/(?:youtube(?:-nocookie)?\.com\/embed\/)([a-zA-Z0-9_-]{11})/i',
		'/(?:youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i',
		'/(?:youtube\.com\/live\/)([a-zA-Z0-9_-]{11})/i',
	);
	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $input, $m ) ) {
			return $m[1];
		}
	}
	return '';
}

/**
 * Convert human duration like "4:32" or "1:05:10" into ISO-8601 duration ("PT4M32S").
 *
 * @param string $duration Human duration string.
 * @return string ISO-8601 duration or empty string.
 */
function gawao_video_duration_to_iso( $duration ) {
	$duration = trim( (string) $duration );
	if ( '' === $duration ) {
		return '';
	}
	if ( preg_match( '/^PT(?:\d+H)?(?:\d+M)?(?:\d+S)?$/i', $duration ) ) {
		return strtoupper( $duration );
	}
	$parts = array_map( 'intval', explode( ':', $duration ) );
	if ( count( $parts ) === 2 ) {
		$m = max( 0, $parts[0] );
		$s = max( 0, min( 59, $parts[1] ) );
		return ( $m > 0 || $s > 0 ) ? sprintf( 'PT%dM%dS', $m, $s ) : '';
	}
	if ( count( $parts ) === 3 ) {
		$h = max( 0, $parts[0] );
		$m = max( 0, min( 59, $parts[1] ) );
		$s = max( 0, min( 59, $parts[2] ) );
		return ( $h > 0 || $m > 0 || $s > 0 ) ? sprintf( 'PT%dH%dM%dS', $h, $m, $s ) : '';
	}
	return '';
}

/**
 * Resolve localized UI labels for the active language (6 languages).
 *
 * @return array
 */
function gawao_video_get_labels() {
	$lang = 'en';
	if ( function_exists( 'pll_current_language' ) ) {
		$pll = (string) pll_current_language( 'slug' );
		if ( '' !== $pll ) {
			$lang = strtolower( $pll );
		}
	} elseif ( function_exists( 'get_locale' ) ) {
		$lang = strtolower( substr( (string) get_locale(), 0, 2 ) );
	}

	$dict = array(
		'th' => array(
			'watch_pill' => 'ดูวิดีโอ',
			'heading'    => 'วิดีโอสอนใช้งาน',
			'on_youtube' => 'ดูบน YouTube',
			'play_aria'  => 'เล่นวิดีโอสอนใช้งาน',
			'toggle'     => 'พับ/ขยายวิดีโอ',
			'hub_all'    => 'ทั้งหมด',
			'hub_count'  => 'วิดีโอ',
			'read_guide' => 'อ่านคู่มือเต็ม',
			'hub_empty'  => 'ยังไม่มีวิดีโอสอนใช้งานในภาษานี้',
		),
		'en' => array(
			'watch_pill' => 'Watch Video',
			'heading'    => 'Video Tutorial',
			'on_youtube' => 'Watch on YouTube',
			'play_aria'  => 'Play tutorial video',
			'toggle'     => 'Collapse or expand video',
			'hub_all'    => 'All',
			'hub_count'  => 'videos',
			'read_guide' => 'Read Full Guide',
			'hub_empty'  => 'No video tutorials available in this language yet.',
		),
		'vi' => array(
			'watch_pill' => 'Xem video',
			'heading'    => 'Video hướng dẫn',
			'on_youtube' => 'Xem trên YouTube',
			'play_aria'  => 'Phát video hướng dẫn',
			'toggle'     => 'Thu gọn / mở rộng video',
			'hub_all'    => 'Tất cả',
			'hub_count'  => 'video',
			'read_guide' => 'Đọc hướng dẫn đầy đủ',
			'hub_empty'  => 'Chưa có video hướng dẫn bằng ngôn ngữ này.',
		),
		'de' => array(
			'watch_pill' => 'Video ansehen',
			'heading'    => 'Video-Anleitung',
			'on_youtube' => 'Auf YouTube ansehen',
			'play_aria'  => 'Video-Anleitung abspielen',
			'toggle'     => 'Video ein-/ausblenden',
			'hub_all'    => 'Alle',
			'hub_count'  => 'Videos',
			'read_guide' => 'Komplette Anleitung',
			'hub_empty'  => 'Noch keine Video-Anleitungen in dieser Sprache.',
		),
		'fr' => array(
			'watch_pill' => 'Voir la vidéo',
			'heading'    => 'Tutoriel vidéo',
			'on_youtube' => 'Voir sur YouTube',
			'play_aria'  => 'Lancer le tutoriel vidéo',
			'toggle'     => 'Réduire ou afficher la vidéo',
			'hub_all'    => 'Tous',
			'hub_count'  => 'vidéos',
			'read_guide' => 'Lire le guide complet',
			'hub_empty'  => 'Aucun tutoriel vidéo disponible dans cette langue.',
		),
		'zh' => array(
			'watch_pill' => '觀看影片',
			'heading'    => '教學影片',
			'on_youtube' => '前往 YouTube 觀看',
			'play_aria'  => '播放教學影片',
			'toggle'     => '收合或展開影片',
			'hub_all'    => '全部',
			'hub_count'  => '部影片',
			'read_guide' => '閱讀完整教學',
			'hub_empty'  => '目前尚無此語言的教學影片。',
		),
		'es' => array(
			'watch_pill' => 'Ver vídeo',
			'heading'    => 'Videotutorial',
			'on_youtube' => 'Ver en YouTube',
			'play_aria'  => 'Reproducir videotutorial',
			'toggle'     => 'Contraer o expandir vídeo',
			'hub_all'    => 'Todos',
			'hub_count'  => 'vídeos',
			'read_guide' => 'Leer guía completa',
			'hub_empty'  => 'Aún no hay videotutoriales disponibles en este idioma.',
		),
		'ja' => array(
			'watch_pill' => '動画を見る',
			'heading'    => '解説動画',
			'on_youtube' => 'YouTubeで見る',
			'play_aria'  => '解説動画を再生',
			'toggle'     => '動画を折りたたむ／展開',
			'hub_all'    => 'すべて',
			'hub_count'  => '本の動画',
			'read_guide' => '解説記事を読む',
			'hub_empty'  => 'この言語の解説動画はまだありません。',
		),
		'ko' => array(
			'watch_pill' => '동영상 보기',
			'heading'    => '동영상 튜토리얼',
			'on_youtube' => 'YouTube에서 보기',
			'play_aria'  => '튜토리얼 동영상 재생',
			'toggle'     => '동영상 접기/펼치기',
			'hub_all'    => '전체',
			'hub_count'  => '개 동영상',
			'read_guide' => '전체 가이드 읽기',
			'hub_empty'  => '이 언어로 제공되는 동영상 튜토리얼이 아직 없습니다.',
		),
	);

	return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['en'];
}

/**
 * Fetch structured video data for a post.
 *
 * @param int $post_id Post ID.
 * @return array|null
 */
function gawao_get_post_video_data( $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return null;
	}
	$raw_url  = (string) get_post_meta( $post_id, '_gawao_video_url', true );
	$video_id = gawao_video_extract_youtube_id( $raw_url );
	if ( '' === $video_id ) {
		return null;
	}

	$duration     = trim( (string) get_post_meta( $post_id, '_gawao_video_duration', true ) );
	$custom_title = trim( (string) get_post_meta( $post_id, '_gawao_video_title', true ) );
	$position     = sanitize_key( (string) get_post_meta( $post_id, '_gawao_video_position', true ) );
	if ( ! in_array( $position, array( 'after_intro', 'top', 'shortcode' ), true ) ) {
		$position = 'after_intro';
	}

	return array(
		'id'           => $video_id,
		'watch_url'    => 'https://www.youtube.com/watch?v=' . $video_id,
		'embed_url'    => 'https://www.youtube-nocookie.com/embed/' . $video_id,
		'thumb_max'    => 'https://i.ytimg.com/vi/' . $video_id . '/maxresdefault.jpg',
		'thumb_hq'     => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
		'duration'     => $duration,
		'iso_duration' => gawao_video_duration_to_iso( $duration ),
		'title'        => '' !== $custom_title ? $custom_title : wp_strip_all_tags( get_the_title( $post_id ) ),
		'position'     => $position,
	);
}

/**
 * Render the compact meta jump pill in single.php header (next to reading time).
 *
 * @param int $post_id Post ID.
 * @return string HTML or empty string.
 */
function gawao_video_render_meta_pill( $post_id = 0 ) {
	$v = gawao_get_post_video_data( $post_id );
	if ( ! $v ) {
		return '';
	}
	$labels = gawao_video_get_labels();
	$text   = $labels['watch_pill'];
	if ( '' !== $v['duration'] ) {
		$text .= ' (' . $v['duration'] . ')';
	}
	return '<span aria-hidden="true">•</span>'
		. '<a href="#gawao-video-tutorial" class="gawao-video-meta-pill">'
		. '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>'
		. '<span>' . esc_html( $text ) . '</span>'
		. '</a>';
}

/**
 * Build the Lite YouTube Tutorial Card HTML.
 *
 * @param array  $v      Structured video data array.
 * @param string $dom_id Anchor ID attribute.
 * @return string HTML markup.
 */
function gawao_video_build_card_html( $v, $dom_id = 'gawao-video-tutorial' ) {
	if ( empty( $v['id'] ) ) {
		return '';
	}
	$labels   = gawao_video_get_labels();
	$vid      = esc_attr( $v['id'] );
	$title    = esc_html( $v['title'] );
	$duration = ! empty( $v['duration'] ) ? '<span class="gawao-video-duration">' . esc_html( $v['duration'] ) . '</span>' : '';

	$html  = '<section id="' . esc_attr( $dom_id ) . '" class="gawao-video-card not-prose" aria-label="' . esc_attr( $labels['heading'] ) . '">';
	$html .= '<div class="gawao-video-card-bar">';
	$html .= '<div class="gawao-video-card-title-group">';
	$html .= '<span class="gawao-video-yt-badge" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>';
	$html .= '<span class="gawao-video-card-heading">' . esc_html( $labels['heading'] ) . '</span>';
	$html .= $duration;
	$html .= '</div>';
	$html .= '<div class="gawao-video-card-actions">';
	$html .= '<a href="' . esc_url( $v['watch_url'] ) . '" target="_blank" rel="noopener noreferrer" class="gawao-video-ext-link">'
		. esc_html( $labels['on_youtube'] )
		. '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7"/><path d="M7 7h10v10"/></svg>'
		. '</a>';
	$html .= '<button type="button" class="gawao-video-collapse-btn" aria-expanded="true" aria-label="' . esc_attr( $labels['toggle'] ) . '" title="' . esc_attr( $labels['toggle'] ) . '">'
		. '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>'
		. '</button>';
	$html .= '</div>';
	$html .= '</div>';

	$html .= '<div class="gawao-video-stage-wrap">';
	$html .= '<div class="gawao-video-stage" data-yt-id="' . $vid . '" data-yt-title="' . esc_attr( $v['title'] ) . '">';
	$html .= '<img src="' . esc_url( $v['thumb_max'] ) . '" data-fallback="' . esc_url( $v['thumb_hq'] ) . '" alt="' . esc_attr( $v['title'] ) . '" class="gawao-video-poster" loading="lazy" decoding="async" />';
	$html .= '<div class="gawao-video-scrim" aria-hidden="true"></div>';
	$html .= '<button type="button" class="gawao-video-play-btn" aria-label="' . esc_attr( $labels['play_aria'] . ': ' . $v['title'] ) . '">';
	$html .= '<svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';
	$html .= '</button>';
	$html .= '<div class="gawao-video-caption">' . $title . '</div>';
	$html .= '</div>';
	$html .= '</div>';
	$html .= '</section>';

	return $html;
}

/**
 * Track whether any video card rendered on this page (so JS prints only when needed).
 */
function gawao_video_mark_rendered( $set = false ) {
	static $rendered = false;
	if ( $set ) {
		$rendered = true;
	}
	return $rendered;
}

/**
 * Automatically inject the Lite YouTube Tutorial Card into single post content.
 * Priority 18 runs before Smart AdSense (priority 20) so intro + video flow cleanly.
 *
 * @param string $content Post content HTML.
 * @return string
 */
function gawao_video_inject_in_content( $content ) {
	if ( is_admin() || ! is_singular( 'post' ) || ! is_main_query() ) {
		return $content;
	}
	$queried_id = (int) get_queried_object_id();
	$current_id = (int) get_the_ID();
	if ( $queried_id <= 0 || ( $current_id > 0 && $current_id !== $queried_id ) ) {
		return $content;
	}
	if ( gawao_video_mark_rendered() ) {
		return $content;
	}
	$v = gawao_get_post_video_data( $queried_id );
	if ( ! $v || 'shortcode' === $v['position'] ) {
		return $content;
	}
	// Avoid double injection if shortcode already placed manually
	if ( strpos( $content, 'gawao-video-card' ) !== false ) {
		return $content;
	}

	gawao_video_mark_rendered( true );
	$card = gawao_video_build_card_html( $v, 'gawao-video-tutorial' );

	if ( 'top' === $v['position'] ) {
		return $card . "\n" . $content;
	}

	// Default ('after_intro'): inject right before the first <h2>, or after the first </p>
	if ( preg_match( '/<h2\b[^>]*>/i', $content, $m, PREG_OFFSET_CAPTURE ) ) {
		$pos = (int) $m[0][1];
		if ( $pos > 0 ) {
			return substr( $content, 0, $pos ) . "\n" . $card . "\n" . substr( $content, $pos );
		}
	}
	$p_pos = stripos( $content, '</p>' );
	if ( false !== $p_pos ) {
		$insert_at = $p_pos + 4;
		return substr( $content, 0, $insert_at ) . "\n" . $card . "\n" . substr( $content, $insert_at );
	}

	return $card . "\n" . $content;
}
add_filter( 'the_content', 'gawao_video_inject_in_content', 18 );

/**
 * Shortcode [gawao_video url="..." duration="4:32" title="..."] for manual placement anywhere.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function gawao_video_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'      => '',
			'duration' => '',
			'title'    => '',
		),
		$atts,
		'gawao_video'
	);

	$vid = gawao_video_extract_youtube_id( $atts['url'] );
	if ( '' === $vid ) {
		$post_v = gawao_get_post_video_data( get_the_ID() );
		if ( ! $post_v ) {
			return '';
		}
		gawao_video_mark_rendered( true );
		return gawao_video_build_card_html( $post_v, 'gawao-video-tutorial' );
	}

	gawao_video_mark_rendered( true );
	$data = array(
		'id'           => $vid,
		'watch_url'    => 'https://www.youtube.com/watch?v=' . $vid,
		'embed_url'    => 'https://www.youtube-nocookie.com/embed/' . $vid,
		'thumb_max'    => 'https://i.ytimg.com/vi/' . $vid . '/maxresdefault.jpg',
		'thumb_hq'     => 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg',
		'duration'     => sanitize_text_field( $atts['duration'] ),
		'iso_duration' => gawao_video_duration_to_iso( $atts['duration'] ),
		'title'        => '' !== trim( $atts['title'] ) ? sanitize_text_field( $atts['title'] ) : wp_strip_all_tags( get_the_title() ),
		'position'     => 'shortcode',
	);

	return gawao_video_build_card_html( $data, 'gawao-video-tutorial-' . substr( $vid, 0, 6 ) );
}
add_shortcode( 'gawao_video', 'gawao_video_shortcode' );

/**
 * Dynamic Video Tutorials Hub shortcode: [gawao_video_hub per_page="24"]
 * Automatically lists every published post in the active language that has a YouTube tutorial,
 * with category filter pills, Lite YouTube thumbnails, instant Theater Lightbox playback, and direct guide links.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function gawao_video_hub_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'per_page' => 24,
		),
		$atts,
		'gawao_video_hub'
	);

	$labels     = gawao_video_get_labels();
	$query_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, min( 60, (int) $atts['per_page'] ) ),
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'meta_query'          => array(
			array(
				'key'     => '_gawao_video_url',
				'value'   => '',
				'compare' => '!=',
			),
		),
	);
	if ( function_exists( 'pll_current_language' ) ) {
		$cur_lang = (string) pll_current_language( 'slug' );
		if ( '' !== $cur_lang ) {
			$query_args['lang'] = $cur_lang;
		}
	}

	$q = new WP_Query( $query_args );
	if ( ! $q->have_posts() ) {
		return '<div class="gawao-vhub-empty not-prose">' . esc_html( $labels['hub_empty'] ) . '</div>';
	}

	gawao_video_mark_rendered( true );

	$items     = array();
	$cat_pills = array();

	while ( $q->have_posts() ) {
		$q->the_post();
		$pid = (int) get_the_ID();
		$v   = gawao_get_post_video_data( $pid );
		if ( ! $v ) {
			continue;
		}
		$cats     = get_the_category( $pid );
		$cat_slug = ! empty( $cats ) ? $cats[0]->slug : 'general';
		$cat_name = ! empty( $cats ) ? $cats[0]->name : '';
		if ( '' !== $cat_name && ! isset( $cat_pills[ $cat_slug ] ) ) {
			$cat_pills[ $cat_slug ] = $cat_name;
		}
		$items[] = array(
			'post_id'   => $pid,
			'permalink' => function_exists( 'chrysoberyl_fix_url' ) ? chrysoberyl_fix_url( get_permalink( $pid ) ) : get_permalink( $pid ),
			'date'      => get_the_date( '', $pid ),
			'cat_slug'  => $cat_slug,
			'cat_name'  => $cat_name,
			'video'     => $v,
		);
	}
	wp_reset_postdata();

	if ( empty( $items ) ) {
		return '<div class="gawao-vhub-empty not-prose">' . esc_html( $labels['hub_empty'] ) . '</div>';
	}

	ob_start();
	?>
	<div class="gawao-vhub not-prose">
		<div class="gawao-vhub-toolbar">
			<div class="gawao-vhub-filters" role="tablist" aria-label="<?php echo esc_attr( $labels['heading'] ); ?>">
				<button type="button" class="gawao-vhub-filter is-active" data-cat="all" aria-selected="true">
					<?php echo esc_html( $labels['hub_all'] ); ?>
					<span class="gawao-vhub-filter-count"><?php echo (int) count( $items ); ?></span>
				</button>
				<?php foreach ( $cat_pills as $slug => $cname ) : ?>
					<button type="button" class="gawao-vhub-filter" data-cat="<?php echo esc_attr( $slug ); ?>" aria-selected="false">
						<?php echo esc_html( $cname ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="gawao-vhub-summary">
				<span class="gawao-video-yt-badge" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
				<span><?php echo (int) count( $items ) . ' ' . esc_html( $labels['hub_count'] ); ?></span>
			</div>
		</div>

		<div class="gawao-vhub-grid">
			<?php foreach ( $items as $item ) :
				$v = $item['video'];
				?>
				<article class="gawao-vhub-card" data-cat="<?php echo esc_attr( $item['cat_slug'] ); ?>">
					<button type="button"
						class="gawao-vhub-thumb-btn"
						data-yt-id="<?php echo esc_attr( $v['id'] ); ?>"
						data-yt-title="<?php echo esc_attr( $v['title'] ); ?>"
						data-yt-watch="<?php echo esc_url( $v['watch_url'] ); ?>"
						data-guide-url="<?php echo esc_url( $item['permalink'] ); ?>"
						aria-label="<?php echo esc_attr( $labels['play_aria'] . ': ' . $v['title'] ); ?>">
						<img src="<?php echo esc_url( $v['thumb_max'] ); ?>"
							data-fallback="<?php echo esc_url( $v['thumb_hq'] ); ?>"
							alt="<?php echo esc_attr( $v['title'] ); ?>"
							class="gawao-video-poster"
							loading="lazy"
							decoding="async" />
						<span class="gawao-vhub-scrim" aria-hidden="true"></span>
						<span class="gawao-vhub-play" aria-hidden="true">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
						</span>
						<?php if ( '' !== $v['duration'] ) : ?>
							<span class="gawao-vhub-dur"><?php echo esc_html( $v['duration'] ); ?></span>
						<?php endif; ?>
					</button>

					<div class="gawao-vhub-body">
						<div class="gawao-vhub-meta">
							<?php if ( '' !== $item['cat_name'] ) : ?>
								<span class="gawao-vhub-cat"><?php echo esc_html( $item['cat_name'] ); ?></span>
							<?php endif; ?>
							<span class="gawao-vhub-date"><?php echo esc_html( $item['date'] ); ?></span>
						</div>
						<h3 class="gawao-vhub-title">
							<a href="<?php echo esc_url( $item['permalink'] ); ?>"><?php echo esc_html( $v['title'] ); ?></a>
						</h3>
						<div class="gawao-vhub-foot">
							<a href="<?php echo esc_url( $item['permalink'] ); ?>" class="gawao-vhub-guide-link">
								<?php echo esc_html( $labels['read_guide'] ); ?> &rarr;
							</a>
							<a href="<?php echo esc_url( $v['watch_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="gawao-vhub-yt-link" title="<?php echo esc_attr( $labels['on_youtube'] ); ?>">
								YouTube &#8599;
							</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<!-- Theater Lightbox Modal (zero YouTube JS until user clicks a video) -->
		<div id="gawao-vhub-modal" class="gawao-vhub-modal" hidden role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $labels['heading'] ); ?>">
			<div class="gawao-vhub-modal-backdrop"></div>
			<div class="gawao-vhub-modal-dialog">
				<div class="gawao-vhub-modal-head">
					<h4 id="gawao-vhub-modal-title" class="gawao-vhub-modal-title"></h4>
					<div class="gawao-vhub-modal-actions">
						<a id="gawao-vhub-modal-guide" href="#" class="gawao-vhub-modal-btn"><?php echo esc_html( $labels['read_guide'] ); ?> &rarr;</a>
						<a id="gawao-vhub-modal-yt" href="#" target="_blank" rel="noopener noreferrer" class="gawao-vhub-modal-btn gawao-vhub-modal-btn-ghost">YouTube &#8599;</a>
						<button type="button" class="gawao-vhub-modal-close" aria-label="Close">&times;</button>
					</div>
				</div>
				<div id="gawao-vhub-modal-stage" class="gawao-vhub-modal-stage"></div>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'gawao_video_hub', 'gawao_video_hub_shortcode' );

/**
 * Output Google-compliant VideoObject JSON-LD schema on posts with a YouTube tutorial.
 */
function gawao_video_output_schema() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	$v       = gawao_get_post_video_data( $post_id );
	if ( ! $v ) {
		return;
	}

	$desc = has_excerpt( $post_id )
		? wp_strip_all_tags( get_the_excerpt( $post_id ) )
		: wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ), 30, '...' );

	$schema = array(
		'@context'     => 'https://schema.org',
		'@type'        => 'VideoObject',
		'name'         => $v['title'],
		'description'  => $desc,
		'thumbnailUrl' => array( $v['thumb_max'], $v['thumb_hq'] ),
		'uploadDate'   => get_the_date( 'c', $post_id ),
		'contentUrl'   => $v['watch_url'],
		'embedUrl'     => $v['embed_url'],
	);
	if ( '' !== $v['iso_duration'] ) {
		$schema['duration'] = $v['iso_duration'];
	}

	echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}
add_action( 'wp_head', 'gawao_video_output_schema', 25 );

/**
 * Output lightweight click-to-load iframe & collapse script in footer ONLY when a video card rendered.
 */
function gawao_video_footer_script() {
	if ( ! gawao_video_mark_rendered() ) {
		return;
	}
	?>
	<script id="gawao-lite-video-js">
	(function() {
		document.querySelectorAll('.gawao-video-poster').forEach(function(img) {
			function checkThumb() {
				if (img.naturalWidth && img.naturalWidth <= 120 && img.dataset.fallback && img.src !== img.dataset.fallback) {
					img.src = img.dataset.fallback;
				}
			}
			if (img.complete) { checkThumb(); } else { img.addEventListener('load', checkThumb, { once: true }); }
			img.addEventListener('error', function() {
				if (img.dataset.fallback && img.src !== img.dataset.fallback) { img.src = img.dataset.fallback; }
			}, { once: true });
		});

		document.querySelectorAll('.gawao-video-stage').forEach(function(stage) {
			stage.addEventListener('click', function() {
				if (stage.classList.contains('is-playing')) return;
				var id = stage.getAttribute('data-yt-id');
				if (!id) return;
				stage.classList.add('is-playing');
				var iframe = document.createElement('iframe');
				iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0';
				iframe.title = stage.getAttribute('data-yt-title') || 'YouTube video';
				iframe.referrerPolicy = 'strict-origin-when-cross-origin';
				iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
				iframe.allowFullscreen = true;
				iframe.className = 'gawao-video-iframe';
				iframe.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;margin:0;border:0;display:block;';
				stage.innerHTML = '';
				stage.appendChild(iframe);
			});
		});

		document.querySelectorAll('.gawao-video-collapse-btn').forEach(function(btn) {
			btn.addEventListener('click', function() {
				var card = btn.closest('.gawao-video-card');
				if (!card) return;
				var collapsed = card.classList.toggle('is-collapsed');
				btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
			});
		});

		document.querySelectorAll('.gawao-video-meta-pill').forEach(function(pill) {
			pill.addEventListener('click', function(e) {
				var target = document.querySelector(pill.getAttribute('href'));
				if (!target) return;
				e.preventDefault();
				target.classList.remove('is-collapsed');
				var y = target.getBoundingClientRect().top + window.pageYOffset - 86;
				window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
			});
		});

		// Video Hub category filter pills + Theater Lightbox Modal
		document.querySelectorAll('.gawao-vhub').forEach(function(hub) {
			var filters = hub.querySelectorAll('.gawao-vhub-filter');
			var cards = hub.querySelectorAll('.gawao-vhub-card');
			filters.forEach(function(btn) {
				btn.addEventListener('click', function() {
					var cat = btn.getAttribute('data-cat');
					filters.forEach(function(b) {
						var act = (b === btn);
						b.classList.toggle('is-active', act);
						b.setAttribute('aria-selected', act ? 'true' : 'false');
					});
					cards.forEach(function(c) {
						c.style.display = (cat === 'all' || c.getAttribute('data-cat') === cat) ? '' : 'none';
					});
				});
			});

			var modal = hub.querySelector('#gawao-vhub-modal');
			var stage = hub.querySelector('#gawao-vhub-modal-stage');
			var mTitle = hub.querySelector('#gawao-vhub-modal-title');
			var mGuide = hub.querySelector('#gawao-vhub-modal-guide');
			var mYt = hub.querySelector('#gawao-vhub-modal-yt');
			if (!modal || !stage) return;

			function closeModal() {
				modal.hidden = true;
				stage.innerHTML = '';
				document.body.style.overflow = '';
			}

			hub.querySelectorAll('.gawao-vhub-thumb-btn').forEach(function(btn) {
				btn.addEventListener('click', function() {
					var id = btn.getAttribute('data-yt-id');
					if (!id) return;
					if (mTitle) mTitle.textContent = btn.getAttribute('data-yt-title') || '';
					if (mGuide) mGuide.href = btn.getAttribute('data-guide-url') || '#';
					if (mYt) mYt.href = btn.getAttribute('data-yt-watch') || '#';
					stage.innerHTML = '<iframe class="gawao-video-iframe" style="position:absolute;inset:0;width:100%;height:100%;margin:0;border:0;display:block;" referrerpolicy="strict-origin-when-cross-origin" src="https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
					modal.hidden = false;
					document.body.style.overflow = 'hidden';
				});
			});

			var backdrop = modal.querySelector('.gawao-vhub-modal-backdrop');
			var closeBtn = modal.querySelector('.gawao-vhub-modal-close');
			if (backdrop) backdrop.addEventListener('click', closeModal);
			if (closeBtn) closeBtn.addEventListener('click', closeModal);
			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape' && !modal.hidden) closeModal();
			});
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'gawao_video_footer_script', 94 );

/**
 * ============================================================================
 * POST EDITOR META BOX ("Gawao Video Tutorial")
 * ============================================================================
 */
function gawao_video_add_metabox() {
	add_meta_box(
		'gawao_video_tutorial_box',
		__( 'Gawao Video Tutorial (YouTube)', 'gawao' ),
		'gawao_video_render_metabox',
		'post',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'gawao_video_add_metabox' );

function gawao_video_render_metabox( $post ) {
	wp_nonce_field( 'gawao_video_meta_save', 'gawao_video_meta_nonce' );
	$url      = (string) get_post_meta( $post->ID, '_gawao_video_url', true );
	$duration = (string) get_post_meta( $post->ID, '_gawao_video_duration', true );
	$title    = (string) get_post_meta( $post->ID, '_gawao_video_title', true );
	$position = (string) get_post_meta( $post->ID, '_gawao_video_position', true );
	if ( '' === $position ) {
		$position = 'after_intro';
	}
	$is_th = strpos( (string) ( function_exists( 'determine_locale' ) ? determine_locale() : get_user_locale() ), 'th' ) === 0;
	?>
	<p style="margin:0 0 8px;">
		<label for="gawao_video_url" style="display:block;font-weight:600;margin-bottom:4px;">
			<?php echo $is_th ? 'ลิงก์ YouTube หรือ Video ID' : 'YouTube URL or Video ID'; ?>
		</label>
		<input type="text" id="gawao_video_url" name="gawao_video_url" value="<?php echo esc_attr( $url ); ?>" class="widefat" placeholder="https://youtu.be/dQw4w9WgXcQ" />
	</p>
	<p style="margin:0 0 8px;">
		<label for="gawao_video_duration" style="display:block;font-weight:600;margin-bottom:4px;">
			<?php echo $is_th ? 'ความยาวคลิป (เช่น 4:32)' : 'Duration (e.g. 4:32)'; ?>
		</label>
		<input type="text" id="gawao_video_duration" name="gawao_video_duration" value="<?php echo esc_attr( $duration ); ?>" class="widefat" placeholder="4:32" />
	</p>
	<p style="margin:0 0 8px;">
		<label for="gawao_video_title" style="display:block;font-weight:600;margin-bottom:4px;">
			<?php echo $is_th ? 'ชื่อคลิป (เว้นว่าง = ใช้ชื่อบทความ)' : 'Video Title (optional)'; ?>
		</label>
		<input type="text" id="gawao_video_title" name="gawao_video_title" value="<?php echo esc_attr( $title ); ?>" class="widefat" />
	</p>
	<p style="margin:0 0 6px;">
		<label for="gawao_video_position" style="display:block;font-weight:600;margin-bottom:4px;">
			<?php echo $is_th ? 'ตำแหน่งแสดงผล' : 'Placement'; ?>
		</label>
		<select id="gawao_video_position" name="gawao_video_position" class="widefat">
			<option value="after_intro" <?php selected( $position, 'after_intro' ); ?>><?php echo $is_th ? 'ใต้ย่อหน้าเกริ่นนำ (แนะนำ)' : 'After Intro (Recommended)'; ?></option>
			<option value="top" <?php selected( $position, 'top' ); ?>><?php echo $is_th ? 'บนสุดของเนื้อหา' : 'Top of Article'; ?></option>
			<option value="shortcode" <?php selected( $position, 'shortcode' ); ?>><?php echo $is_th ? 'วางเองด้วย [gawao_video]' : 'Manual [gawao_video] shortcode'; ?></option>
		</select>
	</p>
	<p class="description" style="margin:6px 0 0;font-size:11.5px;line-height:1.45;">
		<?php echo $is_th ? 'โหลดแบบ Lite Player (0 KB JS จนกว่าคนจะกด Play) พร้อมปุ่มลัดด้านบนและ VideoObject Schema อัตโนมัติ' : 'Zero-bloat Lite Player (loads iframe on click only) + header jump pill + automatic VideoObject Schema.'; ?>
	</p>
	<?php
}

function gawao_video_save_metabox( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( empty( $_POST['gawao_video_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gawao_video_meta_nonce'] ) ), 'gawao_video_meta_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$url = isset( $_POST['gawao_video_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gawao_video_url'] ) ) ) : '';
	if ( '' !== $url ) {
		update_post_meta( $post_id, '_gawao_video_url', $url );
	} else {
		delete_post_meta( $post_id, '_gawao_video_url' );
	}

	$duration = isset( $_POST['gawao_video_duration'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gawao_video_duration'] ) ) ) : '';
	if ( '' !== $duration ) {
		update_post_meta( $post_id, '_gawao_video_duration', $duration );
	} else {
		delete_post_meta( $post_id, '_gawao_video_duration' );
	}

	$title = isset( $_POST['gawao_video_title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gawao_video_title'] ) ) ) : '';
	if ( '' !== $title ) {
		update_post_meta( $post_id, '_gawao_video_title', $title );
	} else {
		delete_post_meta( $post_id, '_gawao_video_title' );
	}

	$pos = isset( $_POST['gawao_video_position'] ) ? sanitize_key( wp_unslash( $_POST['gawao_video_position'] ) ) : 'after_intro';
	if ( ! in_array( $pos, array( 'after_intro', 'top', 'shortcode' ), true ) ) {
		$pos = 'after_intro';
	}
	update_post_meta( $post_id, '_gawao_video_position', $pos );
}
add_action( 'save_post_post', 'gawao_video_save_metabox' );
