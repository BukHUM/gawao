=== Gawao Instant Search (Ctrl+K) ===
Contributors: gawao
Tags: instant search, command palette, live search, ctrl k, polylang
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Zero-DB instant Command Palette search (Ctrl+K / Cmd+K) powered by static per-language JSON shards. 0 MySQL queries per search, < 9 KB CSS+JS, CF-Cache HIT safe.

== Description ==

**Gawao Instant Search (`Ctrl+K`)** replaces slow `admin-ajax.php` live-search plugins with a modern **Algolia / Stripe / Notion Docs–style Command Palette** backed by static JSON index files compiled in `wp-content/uploads/gawao-search/`.

Every visitor search executes **0 MySQL queries**, **0 `admin-ajax.php` requests**, and sets **0 guest cookies** — keeping full-page CDN caching (`CF-Cache-Status: HIT`) intact even during high-traffic spikes.

= Key Features =

* **0 MySQL Queries Per Search:** Pre-compiles published posts, pages, and selected public custom post types into compact static JSON files served directly by Nginx/Apache/Cloudflare edge cache.
* **Lazy On-Demand Loading (`0 KB` Initial JSON):** Visitors download `0 KB` of search JSON on initial page load. The active language JSON shard is fetched lazily only the first time a visitor presses `Ctrl+K` / `/` or hovers over a search button.
* **Polylang & WPML Per-Language Sharding:** Automatically splits indexes into `index-th.json`, `index-en.json`, `index-vi.json`, etc. so `/en/` visitors only fetch compact English entries.
* **9 Built-In Command Palette Languages:** Native UI translations for **Thai (`TH`), English (`EN`), Vietnamese (`VI`), German (`DE`), French (`FR`), Chinese (`ZH`), Spanish (`ES`), Japanese (`JA`), and Korean (`KO`)**.
* **Smart Diacritic-Insensitive Client Ranking (`< 5 ms`):** Weighted title, keyword, tag, category, heading, and excerpt scoring with Unicode `NFD` accent folding and Vietnamese `đ -> d` matching (typing `toi uu` matches `Tối ưu`), plus Thai/CJK/Japanese/Korean support and `<mark>` term highlighting.
* **Strict Privacy & SEO Hygiene:** Never indexes password-protected posts (`post_password != ''`), drafts, or private posts, and optionally skips Rank Math / Yoast SEO / SEOPress / The SEO Framework `noindex` posts.
* **Ultra-Light & WordPress.org Clean:** `< 9 KB` combined Vanilla CSS + JS, zero jQuery, zero external CDN fonts, automatic Light & Dark Mode (`prefers-color-scheme: dark`, `.dark`, `[data-theme="dark"]`), Pinned Quick Links, and `localStorage` recent searches.

= Triggers Included =

1. Keyboard shortcuts: `Ctrl+K` / `Cmd+K` and optional `/` quick-focus key.
2. Shortcode: `[gawao_search_button label="Search..." shortcut="Ctrl+K"]`
3. Dynamic Gutenberg Block: `gawao/instant-search-button`
4. WordPress Navigation Menu Custom Link: `#gawao-search`
5. Optional Theme Search Hijack: upgrades `.search-field`, `input[name="s"]`, `.wp-block-search__input`, and `[data-search-toggle]` into the instant modal.

== Installation ==

1. Upload the `gawao-instant-search` folder to `/wp-content/plugins/`.
2. Activate **Gawao Instant Search (Ctrl+K)** through the **Plugins** screen in WordPress.
3. Visit **Gawao → Instant Search** (or **Settings → Instant Search (Ctrl+K)**) to inspect your compiled JSON shards, configure Pinned Quick Links, or test the Command Palette live.

== Frequently Asked Questions ==

= Does this plugin slow down uncached pages or break Cloudflare Full Page Cache? =
No. It sets zero PHP sessions and zero guest cookies (`localStorage` is used strictly client-side for recent searches), and never hits `admin-ajax.php` on the frontend.

= Could private or password-protected posts leak into the static JSON file? =
Never. The compiler strictly queries `post_status = 'publish'` and `has_password = false` (plus explicit `'' === $post->post_password` verification), and optionally excludes SEO `noindex` posts.

= How does index updating work when I publish or edit a post? =
Sites with fewer than 500 published items rebuild the JSON shard automatically on request shutdown in milliseconds; larger sites debounce rebuilds via a 30-second background WP-Cron event. You can also click **Rebuild Static Index Now** anytime in wp-admin.

== Changelog ==

= 1.0.0 (2026-12-18) =
* Initial production release of Gawao Instant Search (`Ctrl+K`).
* Zero-DB static JSON index compiler with Polylang & WPML per-language sharding (`uploads/gawao-search/`).
* 9-language Command Palette UI (`TH, EN, VI, DE, FR, ZH, ES, JA, KO`) + bilingual EN/TH Gawao Suite admin dashboard.
* Diacritic-insensitive weighted client-side search engine (`< 5 ms`) with `< 9 KB` combined Vanilla CSS + JS, zero jQuery, and zero guest cookies.
