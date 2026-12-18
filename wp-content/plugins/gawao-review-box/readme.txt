=== Gawao Review Box & Specs Table ===
Contributors: gawao
Tags: review, review box, specs table, comparison table, schema
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Zero-JS editorial review scorecards, Pros/Cons, Buy If / Skip If matrix, specs tables, 2–3 product comparison matrix, and Google Pros/Cons Schema.

== Description ==

**Gawao Review Box & Specs Table** is a fast, Cloudflare-cache-friendly (`CF-Cache-Status: HIT` safe), zero-jQuery, zero-frontend-JS editorial review and product comparison plugin built for modern publishers, tech/software reviewers, and multilingual sites.

### Key Features

* **0 KB Frontend JavaScript & < 7 KB Conditional CSS:** Zero jQuery, zero external CDN fonts, zero guest cookies, and zero global CSS bloat — stylesheet loads strictly on pages containing a review box or comparison table.
* **Dual Workflow (Reusable Review Cards OR Per-Article Reviews):**
  * Create reusable `gawao_review` cards and embed anywhere via `[gawao_review id="123"]` or the **Gawao Review Box & Specs** Gutenberg block.
  * Or toggle on the Per-Post Review Meta Box directly inside any standard blog post and render with `[gawao_review]` (or optional auto-append/prepend).
* **Multi-Axis Scorecard (`0.0 – 10.0`):** Custom evaluation criteria with auto-calculated overall average (or manual score override) and crisp pure-CSS progress bars.
* **Pros & Cons + Buy If / Skip If Decision Matrix:** Helps readers make high-confidence decisions at a glance.
* **Responsive Technical Specifications Table (`Key | Value`) & Side-by-Side Comparison Matrix:** Compare 2–4 products side-by-side with `[gawao_comparison ids="101,102,103"]` — automatically aligns all unique spec keys, scores, badges, prices, top pros, and CTA buttons.
* **Smart Google-Compliant `Review` JSON-LD Schema:** Outputs valid `Product` or `SoftwareApplication` with nested `Review`, `reviewRating` (`1–10`), `positiveNotes` (`ItemList`), and `negativeNotes` (`ItemList`) for Google Pros/Cons Rich Results. Includes an `EditorialOnly` category mode (skips schema for unsupported types such as crypto tokens) and an `Auto` duplicate guard for Rank Math, Yoast SEO, and WooCommerce.
* **Native Gawao Link Page Integration:** 1-click quick-pick dropdown inside every Affiliate / CTA Button row inserts tracked cookie-free `/go/<slug>/` links from **Gawao Link Page**.
* **9-Language Automatic Frontend Labels:** Native automatic translations for `TH`, `EN`, `VI`, `DE`, `FR`, `ZH`, `ES`, `JA`, and `KO` (compatible with Polylang, WPML, site locale, or `lang="ja"` shortcode attribute), plus Light & Dark Mode support (`prefers-color-scheme: dark`, `.dark`, `[data-theme="dark"]`).
* **1-Click WP Review Migration & Sample Demo:** Non-destructively import legacy `wp_review_*` scorecards (5-Star, 10-Point, 100%) in one click.

== Shortcodes ==

* `[gawao_review]` — Renders the review attached to the current post.
* `[gawao_review id="123" lang="th" schema="auto" accent="#1a73e8"]` — Renders reusable Review Box `#123`.
* `[gawao_comparison ids="101,102,103" lang="en"]` — Renders a responsive side-by-side comparison table.

== Installation ==

1. Upload the `gawao-review-box` folder to `/wp-content/plugins/`.
2. Activate **Gawao Review Box & Specs Table** through the **Plugins** menu in WordPress.
3. Open **Gawao Suite → Review Box** to configure defaults, insert the 1-Click Sample Deep Review Demo, or build shortcodes.

== Changelog ==

= 1.0.0 (2026-04-19) =
* Initial production release: Reusable `gawao_review` CPT + Per-Article Review Meta Box, Multi-Axis 0–10 Scorecard, Pros/Cons, Buy If / Skip If Decision Matrix, Responsive Specs Table, `[gawao_comparison]` 2–3 Product Comparison Matrix, Dynamic Gutenberg Block (`gawao/review-box`), 9-Language Frontend Labels, Light/Dark Mode `< 7 KB` Pure CSS (`0 KB` Frontend JS), Native Gawao Link Page `/go/<slug>` Quick-Picker, Smart Google Pros/Cons `Review` JSON-LD Schema with Auto Duplicate Guard, and 1-Click WP Review Migration.
