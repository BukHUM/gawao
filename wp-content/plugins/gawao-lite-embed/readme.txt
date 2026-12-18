=== Gawao Lite Video & Embed Facade ===
Contributors: gawao
Tags: youtube, vimeo, lazy-load, performance, gdpr
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Ultra-fast <5 KB YouTube & Vimeo facade with GDPR local WebP thumbnail proxy cache, clickable chapter timestamps & GSC-smart VideoObject Schema.

== Description ==

**Gawao Lite Video & Embed Facade** replaces heavy YouTube (including vertical 9:16 YouTube Shorts) and Vimeo iframes (~820 KB+ of JavaScript per player) with an instant, accessible `< 5 KB` HTML poster facade.

### Key Features

* **Zero-Bloat `< 5 KB` Conditional Assets:** Pure Vanilla JS + CSS (`0` jQuery, `0` guest cookies — 100% `CF-Cache-Status: HIT` compatible). Frontend CSS and JS load **only** on pages that actually render a video facade (`0 bytes` everywhere else).
* **GDPR / PDPA Local WebP Thumbnail Proxy Cache:** Downloads remote YouTube (`maxresdefault.jpg` with automatic `hqdefault.jpg` fallback on HTTP 404) and Vimeo thumbnails once on your server, converts them to compressed `.webp` files in `wp-content/uploads/gawao-video-thumbs/`, and serves them from your own domain so **zero visitor IP addresses leak to Google or Vimeo** before the visitor clicks Play.
* **Automatic oEmbed, Gutenberg & Iframe Facade:** Hooks `embed_oembed_html`, `render_block` (`core/embed`, `core/html`), and `the_content` while safely skipping existing `.gawao-lite-video` or theme `.gawao-yt-lite` wrappers (never double-wraps). Automatically detects `/shorts/` URLs and vertical `9:16` dimensions.
* **Interactive Chapter Timestamps Bar (`[gawao_video]`):** Add clickable chapter pills underneath any video:
  `[gawao_video url="https://youtu.be/..." title="Setup Guide" chapters="00:00 Overview | 01:25 Configuration | 03:40 Verification"]`
  Clicking any timestamp immediately loads and seeks the player to that exact second, and adds `Clip` Key Moments structured data when Schema is active.
* **GSC-Smart `VideoObject` JSON-LD Schema Controller:** Designed around Google Search Console's December 2023+ *Dedicated Watch Page* policy (`watch_only` default mode prevents *"Video isn't on a watch page"* warnings on supplementary blog embeds, with `always` and `off` modes also available).
* **9-Language Accessibility (`aria-label`):** Built-in WCAG keyboard (`Enter` / `Space`) support and localized Play/Chapter `aria-label` strings for `TH, EN, VI, DE, FR, ZH, ES, JA, KO`.
* **1-Click Migration & `[lyte]` Compatibility:** Seamless `[lyte id="..."]` shortcode and `httpv://` link fallback for sites migrating from *WP YouTube Lyte* or *Lazy Load for Videos*.

== External services ==

This plugin connects to third-party video platforms **only** to cache poster thumbnails on your server or when a visitor explicitly clicks Play on an embedded video:

1. **YouTube / Google (`i.ytimg.com`, `www.youtube-nocookie.com`, `www.youtube.com`)**
   * **Server-side Thumbnail Cache:** When *Local WebP Thumbnail Proxy Cache* is enabled (default), your WordPress server requests the public video thumbnail image (`https://i.ytimg.com/vi/{VIDEO_ID}/maxresdefault.jpg` or `hqdefault.jpg`) once via `wp_safe_remote_get()` and stores a local `.webp` copy in `uploads/gawao-video-thumbs/`. Only your server's IP address and the video ID are transmitted during caching; visitor IP addresses are never sent to YouTube prior to clicking Play. If *Local WebP Thumbnail Proxy Cache* is disabled by the site administrator, visitor browsers load poster images directly from `i.ytimg.com`.
   * **On-Click Video Playback:** When a visitor clicks Play (or a chapter timestamp), an iframe pointing to `https://www.youtube-nocookie.com/embed/{VIDEO_ID}` (or `https://www.youtube.com/embed/{VIDEO_ID}` if Privacy-Enhanced mode is turned off) is injected into the page so the visitor can watch the video.
   * Terms of Service: https://www.youtube.com/t/terms
   * Google Privacy Policy: https://policies.google.com/privacy

2. **Vimeo (`vimeo.com/api/oembed.json`, `player.vimeo.com`)**
   * **Server-side Thumbnail Discovery & Cache:** When a Vimeo video is embedded, your WordPress server queries Vimeo's public oEmbed endpoint (`https://vimeo.com/api/oembed.json`) with the Vimeo video URL to retrieve its `thumbnail_url`, and (when *Local WebP Thumbnail Proxy Cache* is enabled) downloads and converts that image into a local `.webp` file in `uploads/gawao-video-thumbs/`.
   * **On-Click Video Playback:** When a visitor clicks Play (or a chapter timestamp), an iframe pointing to `https://player.vimeo.com/video/{VIDEO_ID}?dnt=1` is injected into the page.
   * Terms of Service: https://vimeo.com/terms
   * Vimeo Privacy Policy: https://vimeo.com/privacy

== Installation ==

1. Upload the `gawao-lite-embed` folder to `/wp-content/plugins/`.
2. Activate **Gawao Lite Video & Embed Facade** through the **Plugins** screen in WordPress.
3. Visit **Gawao -> Lite Video** (or **Settings -> Lite Video**) to configure GDPR Local WebP caching, button styles, interactive chapters, and GSC VideoObject Schema policy.

== Frequently Asked Questions ==

= Why does the default Schema mode only output VideoObject on Dedicated Watch Pages? =
Since December 2023, Google Search Console reports *"Video isn't on a watch page"* when `VideoObject` structured data appears on articles where the video is supplementary rather than the primary focal content. With `Watch Pages Only` (default), you simply check **Dedicated Video Watch Page** in the post editor sidebar (or add `schema="yes"` to `[gawao_video]`) on true video landing pages.

= Does this plugin break Cloudflare Full-Page Caching? =
No. It sets zero cookies and uses pure static HTML + `< 5 KB` Vanilla CSS/JS, preserving `CF-Cache-Status: HIT` across guest pages.

== Changelog ==

= 1.0.0 - 2026-12-18 =
* Initial release of Gawao Lite Video & Embed Facade.
* Automatic `< 5 KB` YouTube, YouTube Shorts (`9:16`), and Vimeo facade engine.
* GDPR/PDPA Local WebP Thumbnail Proxy Cache (`uploads/gawao-video-thumbs/`).
* `[gawao_video]` shortcode with interactive chapter timestamp pills and live admin preview builder.
* GSC-Smart `VideoObject` + `Clip` JSON-LD Schema controller (`watch_only`, `always`, `off`).
* 1-Click Migration and `[lyte]` / `httpv://` compatibility aliases for WP YouTube Lyte & Lazy Load for Videos.
