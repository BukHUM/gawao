=== Chrysoberyl ===
Contributors: tonklait
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.2
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Chrysoberyl – A modern news and blog theme with responsive layout, custom menus, and translation support.

== Description ==

Chrysoberyl is a modern, clean, and fully responsive WordPress theme designed for news websites and blogs. It features:

* Responsive design that works on all devices
* Custom menu support with multiple locations
* Featured images support
* Post formats support
* Translation ready (Thai/English)
* Custom logo support
* Custom background and header support
* Widget areas in sidebar and footer
* Social sharing functionality
* Table of contents for long articles
* Search functionality with live suggestions
* Clean typography with Google Fonts

== Installation ==

1. In your admin panel, go to Appearance > Themes and click the Add New button.
2. Click Upload Theme and Choose File, then select the theme's .zip file. Click Install Now.
3. Click Activate to use your new theme right away.

== Frequently Asked Questions ==

= Does this theme support any plugins? =

Chrysoberyl includes support for WooCommerce, Jetpack, and other popular plugins.

= Where can I find theme options? =

Theme options can be found under Appearance > Customize in your WordPress admin panel.

= How do I add icons to the theme? =

The theme uses icon classes that work with Font Awesome. To display icons, you can install a Font Awesome plugin such as "Font Awesome" from the WordPress plugin repository. The theme will work without icons if no icon plugin is installed.

= How do I add code syntax highlighting? =

For code syntax highlighting in posts, you can install a plugin like "Prism Syntax Highlighter" or "Enlighter" from the WordPress plugin repository.

== Changelog ==

= 1.3.2 - 2026-12-18 (18 ธันวาคม 2569) =
* Fixed PHP 8.x Warning (`Undefined array key "url"` in Rank Math `includes/modules/schema/snippets/class-author.php` on line 41) on Author Archive pages via an update-safe `rank_math/json_ld` priority-5 guard in `inc/user-profile.php` that pre-populates `$jsonld->parts['url']` before `RankMath\Schema\Author::process()` executes.

= 1.3.1 - 2026-12-17 (17 ธันวาคม 2569) =
* Added full native Spanish (`es`), Japanese (`ja`), and Korean (`ko`) frontend localization (9 languages total) across Magazine Homepage (`template-parts/home-magazine.php`), UI strings & SEO metadata packs (`inc/i18n-translations.php`), E-E-A-T Author Box (`template-parts/author-box.php`), Video Tutorial player (`inc/video-tutorial.php`), Series Learning Path (`inc/learning-path.php`), Interactive Checklists (`inc/interactive-checklist.php`), and PWA manifest (`inc/pwa.php`).
* Hardened temporarily disabled Polylang languages (`gawao_pll_inactive_languages` in `inc/polylang.php`): automatically excludes staged/inactive languages from Rank Math XML Sitemaps (`rank_math/sitemap/entry`), `hreflang` head tags, Navbar/Geo language switchers, and HTML Sitemaps, exposes `gawao_pll_inactive_languages` in WP REST Settings, and auto-seeds `es`, `ja`, `ko` as inactive until public launch.

= 1.3.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Added Zero-DB Series Learning Path Progress Tracker (`inc/learning-path.php`) automatically upgrading `<!-- series-nav:start -->` blocks & `[gawao_learning_path]` across all 6 languages with `localStorage` completion bars, 85%-scroll auto-complete, next-lesson CTA, and full `html.dark` styling.
* Added Interactive Checklist shortcode (`[gawao_checklist]` in `inc/interactive-checklist.php`) with persistent `localStorage` tick state, live completion bar, and 6-language UI (0 KB on posts without shortcode).
* Added Cache-Safe Installable PWA module (`inc/pwa.php`: Polylang-aware Web App Manifest + strict Network-First offline fallback Service Worker, toggleable in Theme Settings -> General) and direct Online Web Tools Hub shortcut button in Homepage Zone 6B.

= 1.2.11 - 2026-12-16 =
* Changed Author Avatar display from circular crop to a sleek 1:1 rounded square (104x104px in Author Box / Author Archive, 40x40px in article header, and 92x92px in Users -> Profile) so full square artwork is clearly visible without corner clipping, plus GitHub Pages (*.github.io) icon auto-detection.

= 1.2.10 - 2026-12-16 =
* Fixed User Profile Avatar Uploader button by initializing wp.media on DOMContentLoaded / click time (after WP admin footer media scripts load) and added a direct "Upload File from Computer" option with instant circular preview.
* Updated User Profile & Theme Settings admin UI strings to strictly respect the logged-in user's configured WordPress Profile Language (English / Thai).

= 1.2.9 - 2026-12-16 =
* Added Custom User Avatar Uploader in Users -> Profile / Edit User (Media Library picker + direct URL option) overriding get_avatar() site-wide with zero Gravatar dependency.
* Added Multi-Link Author Social & Developer Profiles in Users -> Profile / Edit User: 12 preset platforms (GitHub, YouTube, X, Facebook, LinkedIn, Instagram, TikTok, Threads, LINE, Telegram, Discord, Website) plus an unlimited Custom Links repeater, rendered in the Author Box & Author Archive and injected into Rank Math JSON-LD Person `sameAs` for E-E-A-T SEO.

= 1.2.8 - 2026-12-16 =
* Upgraded Author Box UX/UI (template-parts/author-box.php & custom.css): added explicit 28px avatar-to-bio spacing, 84x84 ringed avatar, and separated pill action buttons for About & Editorial Standards and All Articles with full Dark Mode support.

= 1.2.7 - 2026-12-16 =
* Upgraded Floating Table of Contents UX/UI: automatically switches to a compact floating pill + upward popover drawer above Back-to-Top on 768px–2039px desktop viewports so it never overlaps the 1440px container or right sidebar (docks open in the right gutter on ultra-wide >=2040px screens), with auto-collapse on link click / Escape / outside click and full Dark Mode styling.
* Fixed multilingual TOC heading filter bug where substring matching ('comment', 'tag') stripped valid headings in French ("Comment..."), German ("Tag/Alltag"), and English ("outage/storage/stage").
* Updated WordPress compatibility header to Tested up to 7.2.

= 1.2.6 - 2026-12-16 =
* Unified desktop container max-width to 1440px across Single Posts (matching Home, Navbar, Footer, Category Archives, Static Pages, Video Hub, and Search Results 100%).
* Adjusted Floating Left Skyscraper Ad breakpoint (>=1760px) and horizontal offset relative to 1440px container so it never overlaps article text.

= 1.2.5 - 2026-12-16 =
* Fixed gawao_get_active_lang_slug() so zh, de, and fr return their exact Polylang language slug instead of falling back to 'en'.
* Fixed chrysoberyl_fix_url() prepending current Polylang subdirectory (/zh, /de, /fr) onto same-domain URLs (eliminating /zh/en/... broken links).
* Scoped Popular Posts query & transient cache strictly per Polylang language and added DE/FR/ZH UI translations.

= 1.2.4 - 2026-12-16 =
* Fixed AdSense iframe overlap inside .prose article content caused by .prose iframe 2em vertical margins.
* Removed border boxes and 'ADVERTISEMENT' labels from single-post and sidebar Smart AdSense slots and switched to full responsive auto format.

= 1.2.3 - 2026-12-16 =
* Added dated Changelog tab & version-date badge inside WP Admin -> Theme Settings and Theme Details.

= 1.2.2 - 2026-12-16 =
* Fixed Category/Archive/Search 1440px container centering so it aligns cleanly with the Navbar.
* Fixed Thai card excerpts being truncated to 12 characters in archive grids.

= 1.2.1 - 2026-12-16 =
* Switched Homepage Video Tutorials shelf thumbnails to direct YouTube covers (maxresdefault.jpg with hqdefault.jpg fallback).

= 1.1.6 - 1.2.0 - 2026-12-15 =
* Launched 6-Zone Multilingual Magazine + Learning Hub Homepage (1440px wide grid, 1+5 Bento Hero, 4 Quick Hub cards, Dark Cinema Video Shelf, 0-ms Guide sub-tabs, AI/Reviews + Free Tools spotlight) and 4 borderless Manual Homepage AdSense slots.

= 1.1.3 - 1.1.5 - 2026-12-15 =
* Added 6-language Rank Math Meta Description/OpenGraph/Twitter filters, Video Hub page template, clean public DOM (removed unused login modal), and 6-language E-E-A-T Author Box.

= 1.1.0 - 1.1.2 - 2026-12-12 to 2026-12-14 =
* Added Gawao Security Lite, Smart AdSense, Polylang-aware search, Free Tools navbar pill, and Lite YouTube tutorial player with VideoObject JSON-LD.

= 1.0.0 =
* Initial release

== Credits ==

* Based on Starter Theme by developer, (C) Year developer
* normalize.css https://necolas.github.io/normalize.css/, (C) 2012-2018 Nicolas Gallagher and Jonathan Neal, [MIT](https://opensource.org/licenses/MIT)
* Tailwind CSS https://tailwindcss.com/, (C) Tailwind Labs, [MIT](https://opensource.org/licenses/MIT)
* Google Fonts: Google Sans, Noto Sans Thai https://fonts.google.com/, (C) Google, [SIL Open Font License](https://scripts.sil.org/OFL)

== Copyright ==

Chrysoberyl WordPress Theme, (C) 2024 Tonkla IT
Chrysoberyl is distributed under the terms of the GNU GPL

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

== Resources ==

* Screenshot image: Self-created, CC0 Licensed
* All other images used in the theme are self-created or CC0 licensed
