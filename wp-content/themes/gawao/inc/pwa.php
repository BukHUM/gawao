<?php
/**
 * Gawao Lightweight PWA — Cache-Safe Web App Manifest & Network-First Service Worker
 *
 * Allows mobile (Android/iOS) and desktop (Chrome/Edge) readers to install Gawao
 * to their home screen in 1 tap without interfering with Cloudflare Super Page Cache.
 * Can be toggled via `gawao_pwa_enabled` in Theme Settings (default enabled).
 *
 * @package Gawao
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check if Gawao PWA support is enabled.
 *
 * @return bool
 */
function gawao_pwa_is_enabled() {
	return get_option( 'gawao_pwa_enabled', '1' ) === '1';
}

/**
 * Serve dynamic manifest JSON, SVG fallback icon, or Network-First Service Worker.
 */
function gawao_pwa_handle_virtual_endpoints() {
	if ( ! gawao_pwa_is_enabled() ) {
		return;
	}

	if ( isset( $_GET['gawao_pwa_icon'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$size = (int) $_GET['gawao_pwa_icon'] === 512 ? 512 : 192; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		header( 'Content-Type: image/svg+xml; charset=utf-8' );
		header( 'Cache-Control: public, max-age=604800' );
		$initial = esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1, 'UTF-8' ) );
		if ( '' === $initial ) {
			$initial = 'G';
		}
		echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 512 512">' .
			'<rect width="512" height="512" rx="112" fill="#1a73e8"/>' .
			'<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="272" font-weight="700">' . $initial . '</text>' .
			'</svg>';
		exit;
	}

	if ( isset( $_GET['gawao_pwa_manifest'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$supported = array( 'th', 'en', 'vi', 'de', 'fr', 'zh', 'es', 'ja', 'ko' );
		$lang      = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : 'th'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $lang, $supported, true ) ) {
			$lang = 'th';
		}

		$start_paths = array(
			'th' => '/',
			'en' => '/en/',
			'vi' => '/vi/',
			'de' => '/de/',
			'fr' => '/fr/',
			'zh' => '/zh/',
			'es' => '/es/',
			'ja' => '/ja/',
			'ko' => '/ko/',
		);
		$start_url = home_url( $start_paths[ $lang ] );

		$icon_192 = get_site_icon_url( 192 );
		$icon_512 = get_site_icon_url( 512 );
		$icons    = array();
		if ( $icon_192 ) {
			$icons[] = array(
				'src'     => $icon_192,
				'sizes'   => '192x192',
				'type'    => 'image/png',
				'purpose' => 'any maskable',
			);
		}
		if ( $icon_512 ) {
			$icons[] = array(
				'src'     => $icon_512,
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'any maskable',
			);
		}
		if ( empty( $icons ) ) {
			$icons[] = array(
				'src'     => add_query_arg( 'gawao_pwa_icon', '192', home_url( '/' ) ),
				'sizes'   => '192x192',
				'type'    => 'image/svg+xml',
				'purpose' => 'any',
			);
			$icons[] = array(
				'src'     => add_query_arg( 'gawao_pwa_icon', '512', home_url( '/' ) ),
				'sizes'   => '512x512',
				'type'    => 'image/svg+xml',
				'purpose' => 'any',
			);
		}

		$site_name = get_bloginfo( 'name' );
		$manifest  = array(
			'name'             => $site_name,
			'short_name'       => mb_substr( $site_name, 0, 16, 'UTF-8' ),
			'description'      => get_bloginfo( 'description' ),
			'start_url'        => $start_url,
			'scope'            => home_url( '/' ),
			'display'          => 'standalone',
			'background_color' => '#0f172a',
			'theme_color'      => '#1a73e8',
			'icons'            => $icons,
		);

		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=86400' );
		echo wp_json_encode( $manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	if ( isset( $_GET['gawao_pwa_sw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );
		header( 'Cache-Control: public, max-age=3600' );

		$site_title = esc_js( get_bloginfo( 'name' ) );
		?>
const CACHE_NAME = 'gawao-pwa-offline-v1';
const OFFLINE_HTML = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo $site_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> — Offline</title><style>body{font-family:system-ui,-apple-system,sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;text-align:center}.box{max-width:420px;background:#1e293b;border:1px solid #334155;border-radius:16px;padding:28px}h1{font-size:1.25rem;margin:0 0 10px}p{color:#cbd5e1;font-size:.92rem;line-height:1.6;margin:0 0 18px}button{background:#3b82f6;color:#fff;border:0;padding:10px 20px;border-radius:999px;font-weight:600;cursor:pointer}</style></head><body><div class="box"><h1>You are currently offline</h1><p>Please check your internet connection and reload to browse the latest articles and tools on <?php echo $site_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>.</p><button onclick="location.reload()">Retry Connection</button></div></body></html>';

self.addEventListener('install', function (event) {
	self.skipWaiting();
});

self.addEventListener('activate', function (event) {
	event.waitUntil(self.clients.claim());
});

// Strict Network-First for HTML navigations so Cloudflare / Super Page Cache stays 100% authoritative
self.addEventListener('fetch', function (event) {
	if (event.request.mode === 'navigate' && event.request.method === 'GET') {
		event.respondWith(
			fetch(event.request).catch(function () {
				return new Response(OFFLINE_HTML, {
					headers: { 'Content-Type': 'text/html; charset=utf-8' }
				});
			})
		);
	}
});
		<?php
		exit;
	}
}
add_action( 'template_redirect', 'gawao_pwa_handle_virtual_endpoints', 1 );

/**
 * Output Web App Manifest link and theme-color meta inside <head>.
 */
function gawao_pwa_output_head_tags() {
	if ( is_admin() || ! gawao_pwa_is_enabled() ) {
		return;
	}
	$lang = function_exists( 'gawao_get_active_lang_slug' )
		? gawao_get_active_lang_slug()
		: strtolower( substr( (string) get_locale(), 0, 2 ) );

	$manifest_url = add_query_arg(
		array(
			'gawao_pwa_manifest' => '1',
			'lang'               => $lang,
		),
		home_url( '/' )
	);
	echo '<link rel="manifest" href="' . esc_url( $manifest_url ) . '">' . "\n";
	echo '<meta name="theme-color" content="#1a73e8">' . "\n";
}
add_action( 'wp_head', 'gawao_pwa_output_head_tags', 12 );

/**
 * Register Service Worker silently after window load (zero render-blocking impact).
 */
function gawao_pwa_register_sw_footer() {
	if ( is_admin() || ! gawao_pwa_is_enabled() ) {
		return;
	}
	$sw_url = add_query_arg( 'gawao_pwa_sw', '1', home_url( '/' ) );
	?>
	<script id="gawao-pwa-reg">
	if ('serviceWorker' in navigator && window.isSecureContext) {
		window.addEventListener('load', function () {
			navigator.serviceWorker.register(<?php echo wp_json_encode( $sw_url ); ?>, { scope: '/' }).catch(function () {});
		});
	}
	</script>
	<?php
}
add_action( 'wp_footer', 'gawao_pwa_register_sw_footer', 99 );
