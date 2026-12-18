=== Gawao Code Snippets & Safe Header/Footer ===
Contributors: tonklait
Tags: code snippets, header and footer, insert headers and footers, php snippets, functions.php
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat PHP, JS, CSS & HTML snippets manager with Auto Panic Safe-Mode recovery, clean Header/Body/Footer scripts, 10 built-in WordPress tweaks, and 1-Click Code Snippets & WPCode migration.

== Description ==

**Gawao Code Snippets & Safe Header/Footer** lets you safely customize WordPress without editing your theme's `functions.php` or installing half a dozen micro-plugins — with zero telemetry, zero cloud account prompts, zero external CDN requests, and near-zero runtime overhead.

### Key Highlights

1. **Full PHP, JS, CSS & HTML Snippets Engine**
   * Run snippets Everywhere, Frontend Only, WP Admin Only, Site `<head>`, `wp_body_open`, Site Footer, Before/After Post Content, or via `[gawao_snippet id="123"]` shortcode.
   * Smart targeting conditions: filter by singular Post Types, URL path wildcard patterns (`/blog/*`, `/shop/*`), or skip logged-in Administrators.
   * Built-in dark monospace code editor with line numbers, `Tab` / `Shift+Tab` indentation, and `Ctrl+S` / `Cmd+S` quick-save.

2. **Unbreakable Auto Panic Safe-Mode Shield**
   * **Pre-Save Zend Syntax Linter**: Validates PHP syntax natively (`token_get_all` with `TOKEN_PARSE`) before activating or saving snippets.
   * **Runtime Fatal Trap**: Wraps PHP execution in both `try / catch ( Throwable )` and a `register_shutdown_function()` fatal monitor. If a snippet causes an `E_ERROR`, `E_PARSE`, or `E_COMPILE_ERROR`, it is **automatically paused (`is_active = 0`)** and its exact error line & message are displayed in `wp-admin` so the very next page reload works normally.
   * **Zero-Lockout Recovery URL & Constant**: Append `?gawao_safe_mode=1` to `wp-login.php` or any `wp-admin` URL (or define `GAWAO_SNIPPETS_SAFE_MODE` as `true` in `wp-config.php`) to bypass all custom PHP snippets immediately.

3. **Clean Global Header, Body & Footer Scripts**
   * Dedicated fields for `<head>` (GA4, Search Console, AdSense, Meta Pixel), `wp_body_open` (Google Tag Manager `<noscript>`), and `wp_footer`.
   * 1-Click **"Do not load tracking scripts for logged-in Administrators"** switch to keep admin traffic out of your analytics.

4. **10 Built-in 1-Click Zero-Bloat WordPress Tweaks**
   * Disable `xmlrpc.php` methods & pingback headers
   * Disable WordPress Emoji JS & CSS (`wp-emoji-release.min.js`)
   * Remove WP Version `<meta name="generator">` tag
   * Disable Self-Pingbacks
   * Disable Dashicons CSS on frontend for logged-out guests
   * Limit Post Revisions to 5
   * Disable RSS / Atom Feeds (for brochure sites)
   * Block REST API `/wp/v2/users` enumeration for unauthenticated guests
   * Enable safe WebP & XML-sanitized SVG uploads for Administrators
   * Dequeue Gutenberg Block Library CSS on non-block singular pages

5. **1-Click Migration & Portable JSON Backup**
   * Migrate from **Code Snippets** (`wp_snippets` table) and **WPCode / Insert Headers and Footers** (`wpcode` CPT + `ihaf_insert_*` options) in 1 click without duplicates.
   * Full JSON backup export & site-to-site JSON import.
   * Built-in bilingual **English (EN) & Thai (TH)** admin UI automatically matched to `get_user_locale()`.

== Installation ==

1. Upload the `gawao-code-snippets` folder to `/wp-content/plugins/`.
2. Activate **Gawao Code Snippets & Safe Header/Footer** through the **Plugins** screen in WordPress.
3. Open **Gawao -> Code Snippets** (or **Settings -> Code Snippets**) to manage snippets, header/footer scripts, and 1-click tweaks.

== Frequently Asked Questions ==

= What happens if I paste PHP code with a fatal error? =
First, the pre-save syntax linter catches parse errors before the snippet is ever activated. Second, if a runtime fatal error occurs (such as calling an undefined function or redeclaring a class), the Auto Panic Safe-Mode shutdown shield automatically sets `is_active = 0` on that snippet and records the exact line and error message in the admin dashboard — so your site recovers immediately on the next request.

= How do I enter Safe-Mode manually? =
Visit `/wp-admin/admin.php?page=gawao-code-snippets&gawao_safe_mode=1` (or `/wp-login.php?gawao_safe_mode=1`), or add `define( 'GAWAO_SNIPPETS_SAFE_MODE', true );` to `wp-config.php`.

= Does this plugin add extra database queries on every frontend page load? =
Active snippets are cached in WordPress object cache and a compact autoloaded option cache (with an automatic size guard), resulting in zero extra SQL queries on normal frontend requests.

== Changelog ==

= 1.0.0 - 2026-12-18 (18 ธันวาคม 2569) =
* Initial production release of Gawao Code Snippets & Safe Header/Footer:
  * Custom `{$wpdb->prefix}gawao_snippets` repository with zero-query active snippet cache and strict Multisite `unfiltered_html` / Super Admin security checks.
  * Dual-layer Auto Panic Safe-Mode Shield (Zend `TOKEN_PARSE` syntax checker, `Throwable` catch, `register_shutdown_function` auto-pause, and `?gawao_safe_mode=1` / `GAWAO_SNIPPETS_SAFE_MODE` recovery).
  * Global `<head>`, `wp_body_open`, and `wp_footer` script manager with 1-click Administrator exclusion.
  * 10 built-in Zero-Bloat WordPress performance, cleanup, media, and security switches (including DOM-sanitized SVG upload for Administrators).
  * 1-Click duplicate-free migration from Code Snippets and WPCode / Insert Headers and Footers, plus JSON backup export/import and bilingual EN/TH Gawao Suite UI.
