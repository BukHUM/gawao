=== Gawao Smart TOC & Reading Progress ===
Contributors: gawao
Tags: table of contents, toc, reading progress, reading time, scrollspy
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Zero-jQuery, edge-cache-safe Table of Contents, Floating ScrollSpy Drawer & GPU Reading Progress Bar (< 8 KB) with 9-language auto-title & 1-click migration.

== Description ==

**Gawao Smart TOC & Reading Progress** is a lightweight, privacy-first, and Cloudflare edge-cache-safe Table of Contents & Reading Progress Bar built for modern multilingual WordPress publications.

= Key Highlights =

* **Ultra-Fast & Edge-Cache Safe (`CF-Cache-Status: HIT`):** Zero jQuery on the frontend, zero guest cookies (`localStorage` only), zero external CDN font requests, and under **8 KB** combined frontend CSS + JS.
* **Automatic 9-Language TOC Title & Reading Time:** Auto-detects Polylang, WPML, or WordPress locale across **TH** (`สารบัญ`), **EN** (`Table of Contents`), **VI** (`Mục lục`), **DE** (`Inhaltsverzeichnis`), **FR** (`Sommaire`), **ZH** (`目錄`), **ES** (`Tabla de contenidos`), **JA** (`目次`), and **KO** (`목차`), plus accurate Thai/CJK character-aware reading time (`[gawao_reading_time]`).
* **Multilingual Clean Anchor Generator:** Preserves existing `id="..."` attributes without double-injection and generates clean, readable slugs across Latin, Vietnamese diacritics, Thai (preserving combining vowels & tone marks), Chinese, Japanese, and Korean with deterministic `-2`, `-3` deduplication.
* **Word-Boundary-Safe Exclude Filter:** Exclude headings using wildcard or exact rules (e.g. `Related Posts*`) without substring false positives on French `"Comment..."`, German `"Alltag"`, or English `"Storage"`.
* **3 Independently Toggleable Display Components:**
  1. **Inline Collapsible TOC Card:** Auto-insert before/after 1st heading, after 1st paragraph, top of content, or manual `[gawao_toc]` shortcode & `gawao/smart-toc` Gutenberg block.
  2. **Smart Floating TOC Pill + Upward Popover Drawer:** Compact `Contents · 42%` pill with live `IntersectionObserver` ScrollSpy active-section highlight and optional `>= 2080px` Ultra-Wide Auto-Dock — zero overlap with `1440px` layouts or sidebars.
  3. **GPU-Accelerated Reading Progress Bar:** Zero-reflow `transform: scaleX(...)` top or bottom reading progress indicator.
* **Full Light / Dark Mode Support:** Adapts automatically to `prefers-color-scheme: dark`, `.dark`, `[data-theme="dark"]`, and `body.dark-mode`.
* **1-Click Migration:** Seamlessly imports settings, per-post meta, and converts `[ez-toc]` & `[lwptoc]` shortcodes from **Easy Table of Contents** and **LuckyWP TOC** (plus registers zero-breakage fallback shortcode aliases).

== Installation ==

1. Upload the `gawao-smart-toc` folder to `/wp-content/plugins/`.
2. Activate **Gawao Smart TOC & Reading Progress** through the **Plugins** menu in WordPress.
3. Configure placement, live design preview, and 1-click migration under **Gawao -> Smart TOC** (or **Settings -> Smart TOC**).

== Frequently Asked Questions ==

= Does this plugin set any cookies or break Cloudflare / FastCGI full-page caching? =
No. Gawao Smart TOC sets **zero cookies**. Visitor collapse preferences are stored strictly client-side in `window.localStorage`, keeping guest HTML responses 100% cacheable (`CF-Cache-Status: HIT`).

= What happens to old `[ez-toc]` or `[lwptoc]` shortcodes when I deactivate my previous TOC plugin? =
Even before running the 1-Click Content Converter, Gawao Smart TOC automatically registers fallback `[ez-toc]`, `[toc]`, and `[lwptoc]` shortcode aliases whenever those plugins are inactive so old articles never display raw shortcode text.

== Changelog ==

= 1.0.0 - 2026-12-18 =
* Initial production release (`v1.0.0`).
* Added 9-language auto-translated TOC title and Thai/CJK-aware Estimated Reading Time pill (`[gawao_reading_time]`).
* Added Multilingual Clean Anchor Generator and Word-Boundary-Safe Exclude Filter.
* Added Inline Collapsible TOC Card, Smart Floating Pill + Upward ScrollSpy Drawer, and GPU `scaleX` Reading Progress Bar (`< 8 KB` combined CSS+JS).
* Added native `gawao/smart-toc` Gutenberg block, per-post editor meta box, Gawao theme conflict guard, and 1-Click Migration from Easy Table of Contents & LuckyWP TOC.
