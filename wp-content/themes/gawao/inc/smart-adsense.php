<?php
/**
 * Gawao Smart AdSense — High-CTR, Zero-CLS, Policy-Safe Ad Placement Manager
 *
 * Replaces spammy Auto Ads with up to 4 curated, non-intrusive placements:
 * 1. Top In-Article (after paragraph N — highest CTR)
 * 2. Mid-Article (only on long posts with >= min paragraphs)
 * 3. After Article Content (end-of-post — #2 highest CTR)
 * 4. Sticky Sidebar (desktop only, hidden on mobile to keep mobile ultra-clean)
 *
 * Features:
 * - Auto-detects Publisher ID (ca-pub-...) from Google Site Kit if left blank
 * - Accepts either a 10-digit Slot ID OR a pasted full <ins class="adsbygoogle"> snippet
 * - DOM-safe paragraph splitter (never injects inside <table>, <pre>, <blockquote>, <figure>, <ul>/<ol>)
 * - Zero-CLS reserved min-height + collapses gracefully when Google marks data-ad-status="unfilled"
 * - IntersectionObserver lazy .push({}) to protect LCP/TBT and maximize Active Viewability
 * - Hide ads for logged-in admins (prevents accidental invalid self-clicks)
 * - Per-post opt-out metabox checkbox
 *
 * @package Gawao
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runtime counter for rendered ad slots on the current request.
 *
 * @return int
 */
function gawao_smart_ads_counter( $increment = false ) {
	static $count = 0;
	if ( $increment ) {
		$count++;
	}
	return $count;
}

/**
 * Resolve AdSense Publisher ID (explicit option first, fallback to Google Site Kit).
 *
 * @return string Publisher ID formatted as "ca-pub-XXXXXXXXXXXXXXXX", or empty string.
 */
function gawao_smart_ads_get_pub_id() {
	$pub = trim( (string) get_option( 'gawao_ads_pub_id', '' ) );

	// Fallback: auto-read from Google Site Kit AdSense settings if available
	if ( '' === $pub ) {
		$sk = get_option( 'googlesitekit_adsense_settings', array() );
		if ( is_array( $sk ) && ! empty( $sk['accountID'] ) ) {
			$pub = trim( (string) $sk['accountID'] );
		}
	}

	if ( '' === $pub ) {
		return '';
	}

	// Normalize "pub-123..." -> "ca-pub-123..."
	if ( preg_match( '/^(ca-)?(pub-\d{10,20})$/i', $pub, $m ) ) {
		return 'ca-' . strtolower( $m[2] );
	}

	// Extract if user accidentally pasted a full snippet into Publisher ID field
	if ( preg_match( '/ca-pub-\d{10,20}/i', $pub, $m ) ) {
		return strtolower( $m[0] );
	}

	return '';
}

/**
 * Sanitize an Ad Slot input — accepts either a bare numeric Slot ID
 * or a full pasted <ins class="adsbygoogle" ...> snippet from AdSense.
 *
 * @param string $raw Raw admin input.
 * @return string Numeric slot ID (digits only) or empty string.
 */
function gawao_smart_ads_extract_slot_id( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	// Single pasted <ins> snippet
	if ( strpos( $raw, '<ins' ) !== false && preg_match( '/data-ad-slot\s*=\s*["\']?(\d{6,20})["\']?/i', $raw, $m ) ) {
		return $m[1];
	}
	// Support comma-separated slot pool for random rotation, e.g. "1234567890, 9876543210:display"
	$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
	$clean = array();
	foreach ( $parts as $part ) {
		if ( preg_match( '/^(\d{6,20})(?::(display|in_article|in-article|sidebar))?$/i', $part, $m ) ) {
			$fmt = isset( $m[2] ) ? strtolower( str_replace( '-', '_', $m[2] ) ) : '';
			$clean[] = '' !== $fmt ? ( $m[1] . ':' . $fmt ) : $m[1];
		} elseif ( preg_match( '/data-ad-slot\s*=\s*["\']?(\d{6,20})["\']?/i', $part, $m ) ) {
			$clean[] = $m[1];
		}
	}
	return implode( ', ', array_unique( $clean ) );
}

/**
 * Parse a sanitized slot string into a list of {slot, fmt} entries for rotation.
 *
 * @param string $raw         Sanitized option string.
 * @param string $default_fmt Default format ('in_article', 'display', 'sidebar').
 * @return array
 */
function gawao_smart_ads_parse_slot_pool( $raw, $default_fmt ) {
	$sanitized = gawao_smart_ads_extract_slot_id( $raw );
	if ( '' === $sanitized ) {
		return array();
	}
	$pool = array();
	foreach ( explode( ',', $sanitized ) as $entry ) {
		$entry = trim( $entry );
		if ( '' === $entry ) {
			continue;
		}
		$bits = explode( ':', $entry, 2 );
		$pool[] = array(
			'slot' => $bits[0],
			'fmt'  => ! empty( $bits[1] ) ? $bits[1] : $default_fmt,
		);
	}
	return $pool;
}

/**
 * Check if Smart AdSense should render on the current page.
 *
 * @return bool
 */
function gawao_smart_ads_should_render() {
	if ( is_admin() || is_feed() || is_preview() || is_customize_preview() ) {
		return false;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}
	if ( '1' !== (string) get_option( 'gawao_ads_enabled', '0' ) ) {
		return false;
	}
	// Protect AdSense account from accidental admin self-clicks
	if ( '1' === (string) get_option( 'gawao_ads_hide_admins', '1' ) && current_user_can( 'manage_options' ) ) {
		return false;
	}
	if ( '' === gawao_smart_ads_get_pub_id() ) {
		return false;
	}
	// Only render on single posts (keeps homepage, archives, search, 404 ultra-clean)
	if ( ! is_singular( 'post' ) ) {
		return false;
	}
	// Per-post opt-out check
	$post_id = get_queried_object_id();
	if ( $post_id && '1' === (string) get_post_meta( $post_id, '_gawao_disable_ads', true ) ) {
		return false;
	}

	return true;
}

/**
 * Build the HTML markup for a single Smart AdSense slot.
 *
 * @param string $position Position key: 'in_article_1', 'in_article_2', 'after_content', 'sidebar'.
 * @return string HTML markup or empty string if not configured/disabled.
 */
function gawao_smart_ads_get_slot_html( $position ) {
	if ( ! gawao_smart_ads_should_render() ) {
		return '';
	}

	$pub_id = gawao_smart_ads_get_pub_id();
	$map    = array(
		'in_article_1'  => array(
			'option' => 'gawao_ads_slot_top',
			'format' => 'auto',
			'class'  => 'gawao-ad-slot gawao-ad-slot--in-article gawao-ad-slot--borderless',
		),
		'in_article_2'  => array(
			'option' => 'gawao_ads_slot_mid',
			'format' => 'auto',
			'class'  => 'gawao-ad-slot gawao-ad-slot--in-article gawao-ad-slot--borderless',
		),
		'after_content' => array(
			'option' => 'gawao_ads_slot_after',
			'format' => 'auto',
			'class'  => 'gawao-ad-slot gawao-ad-slot--after gawao-ad-slot--borderless',
		),
		'sidebar'       => array(
			'option' => 'gawao_ads_slot_sidebar',
			'format' => 'auto',
			'class'  => 'gawao-ad-slot gawao-ad-slot--sidebar gawao-ad-slot--borderless hidden lg:block',
		),
	);

	if ( ! isset( $map[ $position ] ) ) {
		return '';
	}

	$cfg  = $map[ $position ];
	$pool = gawao_smart_ads_parse_slot_pool( get_option( $cfg['option'], '' ), $cfg['format'] );
	if ( empty( $pool ) ) {
		return '';
	}

	gawao_smart_ads_counter( true );

	$label     = trim( (string) get_option( 'gawao_ads_label', 'Advertisement' ) );
	$first     = $pool[0];
	$slot_id   = $first['slot'];
	$fmt       = $first['fmt'];
	$pool_attr = count( $pool ) > 1 ? ' data-gawao-slot-pool="' . esc_attr( wp_json_encode( $pool ) ) . '"' : '';

	if ( 'in_article' === $fmt ) {
		$ins = sprintf(
			'<ins class="adsbygoogle" style="display:block; text-align:center;" data-ad-layout="in-article" data-ad-format="fluid" data-ad-client="%1$s" data-ad-slot="%2$s" data-gawao-lazy-ad="1"%3$s></ins>',
			esc_attr( $pub_id ),
			esc_attr( $slot_id ),
			$pool_attr
		);
	} else {
		// Pure standard Google Responsive Ad unit (borderless, no 'ADVERTISEMENT' label)
		$ins = sprintf(
			'<ins class="adsbygoogle" style="display:block;width:100%%;" data-ad-client="%1$s" data-ad-slot="%2$s" data-ad-format="auto" data-full-width-responsive="true" data-gawao-lazy-ad="1"%3$s></ins>',
			esc_attr( $pub_id ),
			esc_attr( $slot_id ),
			$pool_attr
		);
	}

	return '<div class="' . esc_attr( $cfg['class'] ) . ' not-prose" data-ad-pos="' . esc_attr( $position ) . '">'
		. '<div class="gawao-ad-inner">' . $ins . '</div>'
		. '</div>';
}

/**
 * Echo a Smart AdSense slot directly in template files (single.php, sidebar-single.php).
 *
 * @param string $position Position key.
 */
function gawao_smart_ads_render_slot( $position ) {
	$html = gawao_smart_ads_get_slot_html( $position );
	if ( '' !== $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Inject Top In-Article & Mid-Article ads into single post content safely.
 * Never injects inside <table>, <pre>, <blockquote>, <figure>, <ul>, <ol>, or <details>.
 *
 * @param string $content Post content HTML.
 * @return string
 */
function gawao_smart_ads_inject_in_content( $content ) {
	static $already_injected = false;
	if ( $already_injected || is_admin() || ! is_singular( 'post' ) || ! is_main_query() ) {
		return $content;
	}
	$queried_id = (int) get_queried_object_id();
	$current_id = (int) get_the_ID();
	if ( $queried_id <= 0 || ( $current_id > 0 && $current_id !== $queried_id ) ) {
		return $content;
	}
	$already_injected = true;
	if ( ! gawao_smart_ads_should_render() ) {
		return $content;
	}

	$has_top = '' !== gawao_smart_ads_extract_slot_id( get_option( 'gawao_ads_slot_top', '' ) );
	$has_mid = '' !== gawao_smart_ads_extract_slot_id( get_option( 'gawao_ads_slot_mid', '' ) );
	if ( ! $has_top && ! $has_mid ) {
		return $content;
	}

	// Scan tags to find top-level </p> offsets outside nested containers
	$pattern = '#<(/?)(table|blockquote|pre|figure|ul|ol|details|form|div)\b[^>]*>|</p>#i';
	if ( ! preg_match_all( $pattern, $content, $matches, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}

	$depth        = 0;
	$safe_offsets = array();
	$last_pos     = 0;

	foreach ( $matches[0] as $idx => $match ) {
		$tag_str = strtolower( $match[0] );
		$offset  = (int) $match[1];

		if ( '</p>' === $tag_str ) {
			if ( 0 === $depth ) {
				// Skip empty/spacer paragraphs
				$chunk = trim( wp_strip_all_tags( substr( $content, $last_pos, $offset - $last_pos ) ) );
				if ( mb_strlen( $chunk ) >= 20 ) {
					$safe_offsets[] = $offset + strlen( $match[0] );
				}
			}
			$last_pos = $offset + strlen( $match[0] );
			continue;
		}

		$is_closing = ( '/' === $matches[1][ $idx ][0] );
		if ( $is_closing ) {
			$depth = max( 0, $depth - 1 );
		} else {
			// Ignore self-closing tags
			if ( substr( rtrim( $tag_str ), -2 ) !== '/>' ) {
				$depth++;
			}
		}
	}

	$total = count( $safe_offsets );
	if ( $total < 3 ) {
		return $content;
	}

	$top_after = max( 1, min( 6, absint( get_option( 'gawao_ads_top_after_p', 2 ) ) ) );
	$mid_min_p = max( 5, min( 20, absint( get_option( 'gawao_ads_mid_min_p', 8 ) ) ) );

	$insertions = array();

	// Slot 1: After paragraph N (default 2)
	if ( $has_top && $total >= ( $top_after + 1 ) ) {
		$pos1 = $safe_offsets[ $top_after - 1 ];
		$ad1  = gawao_smart_ads_get_slot_html( 'in_article_1' );
		if ( '' !== $ad1 ) {
			$insertions[ $pos1 ] = $ad1;
		}
	}

	// Slot 2: Mid-Article (only on long posts >= mid_min_p, at least 4 paragraphs after Slot 1)
	if ( $has_mid && $total >= $mid_min_p ) {
		$mid_idx = max( $top_after + 4, (int) floor( $total * 0.58 ) );
		if ( $mid_idx <= ( $total - 2 ) ) {
			$pos2 = $safe_offsets[ $mid_idx - 1 ];
			if ( ! isset( $insertions[ $pos2 ] ) ) {
				$ad2 = gawao_smart_ads_get_slot_html( 'in_article_2' );
				if ( '' !== $ad2 ) {
					$insertions[ $pos2 ] = $ad2;
				}
			}
		}
	}

	if ( empty( $insertions ) ) {
		return $content;
	}

	// Insert from end to start so byte offsets remain exact
	krsort( $insertions );
	foreach ( $insertions as $byte_offset => $ad_html ) {
		$content = substr( $content, 0, $byte_offset ) . "\n" . $ad_html . "\n" . substr( $content, $byte_offset );
	}

	return $content;
}
add_filter( 'the_content', 'gawao_smart_ads_inject_in_content', 20 );

/**
 * Optionally load adsbygoogle.js when the site does NOT use Google Site Kit
 * (Leave OFF when Site Kit is active so adsbygoogle.js is never loaded twice).
 */
function gawao_smart_ads_maybe_load_script() {
	if ( ! gawao_smart_ads_should_render() && ! ( function_exists( 'gawao_smart_ads_should_render_home' ) && gawao_smart_ads_should_render_home() ) ) {
		return;
	}
	if ( '1' !== (string) get_option( 'gawao_ads_load_script', '0' ) ) {
		return;
	}
	$pub_id = gawao_smart_ads_get_pub_id();
	if ( '' === $pub_id ) {
		return;
	}
	echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . esc_attr( $pub_id ) . '" crossorigin="anonymous"></script>' . "\n";
}
add_action( 'wp_head', 'gawao_smart_ads_maybe_load_script', 8 );

/**
 * Output Zero-CLS styles & IntersectionObserver lazy initializer ONLY when at least 1 ad slot rendered.
 */
function gawao_smart_ads_footer_assets() {
	if ( gawao_smart_ads_counter( false ) < 1 ) {
		return;
	}
	?>
	<style id="gawao-smart-ads-css">
		.gawao-ad-slot {
			margin: 1.15rem auto;
			padding: 8px 10px;
			text-align: center;
			border-radius: 10px;
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			min-height: 116px;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			contain: layout style;
			overflow: hidden;
		}
		.gawao-ad-slot--after {
			margin: 1.4rem auto 1rem;
		}
		.gawao-ad-slot--sidebar {
			margin: 0;
			min-height: 250px;
			padding: 8px;
		}
		.gawao-ad-label {
			display: block;
			font-size: 9.5px;
			font-weight: 600;
			letter-spacing: 0.08em;
			text-transform: uppercase;
			color: #94a3b8;
			margin-bottom: 5px;
			line-height: 1;
			user-select: none;
		}
		.gawao-ad-inner {
			width: 100%;
			min-height: 96px;
		}
		.gawao-ad-slot--sidebar .gawao-ad-inner {
			min-height: 230px;
		}
		.gawao-ad-slot:has(ins.adsbygoogle[data-ad-status="unfilled"]) {
			display: none !important;
		}
		html.dark .gawao-ad-slot {
			background: #1e293b;
			border-color: #334155;
		}
		html.dark .gawao-ad-label {
			color: #64748b;
		}
	</style>
	<script id="gawao-smart-ads-js">
	(function() {
		var slots = document.querySelectorAll('ins.adsbygoogle[data-gawao-lazy-ad="1"]');
		if (!slots.length) return;
		function applyPoolPick(el) {
			var raw = el.getAttribute('data-gawao-slot-pool');
			if (!raw) return;
			try {
				var pool = JSON.parse(raw);
				if (!Array.isArray(pool) || pool.length < 2) return;
				var pick = pool[Math.floor(Math.random() * pool.length)];
				if (!pick || !pick.slot) return;
				el.setAttribute('data-ad-slot', pick.slot);
				if (pick.fmt === 'display') {
					el.removeAttribute('data-ad-layout');
					el.setAttribute('data-ad-format', 'horizontal,auto');
					el.setAttribute('data-full-width-responsive', 'true');
				} else if (pick.fmt === 'in_article') {
					el.setAttribute('data-ad-layout', 'in-article');
					el.setAttribute('data-ad-format', 'fluid');
					el.removeAttribute('data-full-width-responsive');
				}
			} catch (e) {}
		}
		function pushAd(el) {
			if (el.getAttribute('data-gawao-pushed') === '1') return;
			el.setAttribute('data-gawao-pushed', '1');
			applyPoolPick(el);
			try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {}
		}
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function(entries) {
				entries.forEach(function(entry) {
					if (entry.isIntersecting) {
						pushAd(entry.target);
						io.unobserve(entry.target);
					}
				});
			}, { rootMargin: '350px 0px' });
			slots.forEach(function(el) { io.observe(el); });
		} else {
			slots.forEach(pushAd);
		}
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'gawao_smart_ads_footer_assets', 95 );

/**
 * ============================================================================
 * PER-POST OPT-OUT METABOX ("Disable Smart AdSense on this post")
 * ============================================================================
 */
function gawao_smart_ads_add_metabox() {
	if ( '1' !== (string) get_option( 'gawao_ads_enabled', '0' ) ) {
		return;
	}
	add_meta_box(
		'gawao_smart_ads_optout',
		__( 'Gawao Smart AdSense', 'gawao' ),
		'gawao_smart_ads_render_metabox',
		'post',
		'side',
		'low'
	);
}
add_action( 'add_meta_boxes', 'gawao_smart_ads_add_metabox' );

function gawao_smart_ads_render_metabox( $post ) {
	wp_nonce_field( 'gawao_smart_ads_meta_save', 'gawao_smart_ads_meta_nonce' );
	$disabled = '1' === (string) get_post_meta( $post->ID, '_gawao_disable_ads', true );
	?>
	<label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
		<input type="checkbox" name="gawao_disable_ads" value="1" <?php checked( $disabled ); ?> style="margin-top:2px;" />
		<span><?php esc_html_e( 'Hide Smart AdSense slots on this article (e.g. sponsored or download page)', 'gawao' ); ?></span>
	</label>
	<?php
}

function gawao_smart_ads_save_metabox( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( empty( $_POST['gawao_smart_ads_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gawao_smart_ads_meta_nonce'] ) ), 'gawao_smart_ads_meta_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! empty( $_POST['gawao_disable_ads'] ) ) {
		update_post_meta( $post_id, '_gawao_disable_ads', '1' );
	} else {
		delete_post_meta( $post_id, '_gawao_disable_ads' );
	}
}
add_action( 'save_post_post', 'gawao_smart_ads_save_metabox' );

/**
 * ============================================================================
 * HOMEPAGE MANUAL ADSENSE SLOTS #1 - #4 (v1.1.6)
 * ============================================================================
 * Accepts either a bare numeric Slot ID (e.g. 1234567890), "SlotID:layout_key",
 * or a full pasted <ins class="adsbygoogle" ...> snippet (extracts both
 * data-ad-slot and data-ad-layout-key for In-Feed ads).
 */
function gawao_smart_ads_extract_home_slot( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	// Full <ins> or <script>+<ins> snippet pasted from Google AdSense
	if ( strpos( $raw, '<ins' ) !== false && preg_match( '/data-ad-slot\s*=\s*["\']?(\d{6,20})["\']?/i', $raw, $ms ) ) {
		$slot = $ms[1];
		if ( preg_match( '/data-ad-layout-key\s*=\s*["\']([^"\']+)["\']/i', $raw, $mk ) ) {
			$lkey = preg_replace( '/[^a-zA-Z0-9+\-_]/', '', $mk[1] );
			if ( '' !== $lkey ) {
				return $slot . ':' . $lkey;
			}
		}
		if ( preg_match( '/data-ad-layout\s*=\s*["\']in-article["\']/i', $raw ) ) {
			return $slot . ':in_article';
		}
		return $slot;
	}
	// Direct "1234567890" or "1234567890:-fb+5w+4e-db+86"
	if ( preg_match( '/^(\d{6,20})(?::([a-zA-Z0-9+\-_]{3,40}))?$/', $raw, $m ) ) {
		return ! empty( $m[2] ) ? ( $m[1] . ':' . $m[2] ) : $m[1];
	}
	if ( preg_match( '/(\d{8,20})/', $raw, $m2 ) ) {
		return $m2[1];
	}
	return '';
}

/**
 * Determine whether Manual Homepage AdSense slots should render on the current request.
 */
function gawao_smart_ads_should_render_home() {
	if ( is_admin() || is_feed() || is_preview() || is_customize_preview() ) {
		return false;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}
	if ( ! ( is_front_page() || is_home() ) ) {
		return false;
	}
	if ( '1' !== (string) get_option( 'gawao_ads_home_enabled', '1' ) ) {
		return false;
	}
	if ( '1' === (string) get_option( 'gawao_ads_hide_admins', '1' ) && current_user_can( 'manage_options' ) ) {
		return false;
	}
	if ( '' === gawao_smart_ads_get_pub_id() ) {
		return false;
	}
	return true;
}

/**
 * Build HTML for one of the 4 curated Homepage Manual AdSense placements:
 *  - 'home_1': Below Zone 2 Hub Strip (Horizontal Leaderboard 970x90 / 728x90 / 320x100)
 *  - 'home_2': Zone 3 News Grid Card #4 (Native In-Feed Ad or Display Card)
 *  - 'home_3': Zone 3 Right Sidebar Sticky (Desktop-only 300x600 / 300x250)
 *  - 'home_4': Between Zone 5 Guides & Zone 6 AI/Reviews (Horizontal / Responsive)
 */
function gawao_smart_ads_get_home_slot_html( $position ) {
	if ( ! gawao_smart_ads_should_render_home() ) {
		return '';
	}
	$pub_id = gawao_smart_ads_get_pub_id();
	$map    = array(
		'home_1' => array(
			'option' => 'gawao_ads_home_1',
			'mode'   => 'horizontal',
			'class'  => 'gawao-ad-slot gawao-ad-slot--home-banner',
		),
		'home_2' => array(
			'option' => 'gawao_ads_home_2',
			'mode'   => 'infeed',
			'class'  => 'gawao-ad-slot gawao-ad-slot--home-infeed',
		),
		'home_3' => array(
			'option' => 'gawao_ads_home_3',
			'mode'   => 'sidebar',
			'class'  => 'gawao-ad-slot gawao-ad-slot--sidebar gawao-ad-slot--home-sticky hidden lg:flex',
		),
		'home_4' => array(
			'option' => 'gawao_ads_home_4',
			'mode'   => 'horizontal',
			'class'  => 'gawao-ad-slot gawao-ad-slot--home-banner',
		),
	);
	if ( ! isset( $map[ $position ] ) ) {
		return '';
	}
	$cfg    = $map[ $position ];
	$parsed = gawao_smart_ads_extract_home_slot( get_option( $cfg['option'], '' ) );
	if ( '' === $parsed ) {
		return '';
	}

	$bits       = explode( ':', $parsed, 2 );
	$slot_id    = $bits[0];
	$layout_key = isset( $bits[1] ) ? $bits[1] : '';

	gawao_smart_ads_counter( true );

	$label = trim( (string) get_option( 'gawao_ads_label', 'Advertisement' ) );

	if ( 'in_article' === $layout_key ) {
		// Fluid In-Article unit: stretches 100% full container width (1376px edge-to-edge, no 1200px Display cap!)
		$ins = sprintf(
			'<ins class="adsbygoogle" style="display:block;width:100%%;text-align:center;" data-ad-layout="in-article" data-ad-format="fluid" data-ad-client="%1$s" data-ad-slot="%2$s" data-gawao-lazy-ad="1"></ins>',
			esc_attr( $pub_id ),
			esc_attr( $slot_id )
		);
	} elseif ( '' !== $layout_key ) {
		// Fluid In-Feed unit (works in both Card #4 AND full-width horizontal banners!)
		$ins = sprintf(
			'<ins class="adsbygoogle" style="display:block;width:100%%;" data-ad-format="fluid" data-ad-layout-key="%1$s" data-ad-client="%2$s" data-ad-slot="%3$s" data-gawao-lazy-ad="1"></ins>',
			esc_attr( $layout_key ),
			esc_attr( $pub_id ),
			esc_attr( $slot_id )
		);
	} elseif ( 'sidebar' === $cfg['mode'] ) {
		// Full-column responsive fixed dimensions via CSS media queries (436x436 on >=1280px, 336x336 on laptop)
		$ins = sprintf(
			'<ins class="adsbygoogle gawao-hm-ins-box" data-ad-client="%1$s" data-ad-slot="%2$s" data-gawao-lazy-ad="1"></ins>',
			esc_attr( $pub_id ),
			esc_attr( $slot_id )
		);
	} elseif ( 'infeed' === $cfg['mode'] ) {
		// Full-card responsive fixed dimensions matching sibling News Cards (436x420 on >=1280px, 336x280 on mobile/tablet)
		$ins = sprintf(
			'<ins class="adsbygoogle gawao-hm-ins-card" data-ad-client="%1$s" data-ad-slot="%2$s" data-gawao-lazy-ad="1"></ins>',
			esc_attr( $pub_id ),
			esc_attr( $slot_id )
		);
	} else {
		// Wide Billboard Display Ad (1200x220 on >=1280px — Google AdSense's maximum allowed 1200px Display width, unlocking 970x250/1200x220 ads instead of tiny 728x90)
		$ins = sprintf(
			'<ins class="adsbygoogle gawao-hm-ins-wide" data-ad-client="%1$s" data-ad-slot="%2$s" data-gawao-lazy-ad="1"></ins>',
			esc_attr( $pub_id ),
			esc_attr( $slot_id )
		);
	}

	return '<div class="' . esc_attr( $cfg['class'] ) . ' gawao-ad-slot--borderless not-prose" data-ad-pos="' . esc_attr( $position ) . '">'
		. '<div class="gawao-ad-inner">' . $ins . '</div>'
		. '</div>';
}

function gawao_smart_ads_render_home_slot( $position ) {
	$html = gawao_smart_ads_get_home_slot_html( $position );
	if ( '' !== $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
