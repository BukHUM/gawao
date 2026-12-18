=== Gawao Interactive FAQ, Checklist & Quiz ===
Contributors: gawao
Tags: faq, checklist, quiz, faq-schema, gutenberg
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-cookie, edge-cache-safe (100% CF=HIT) 3-in-1 interactive content suite: Accessible FAQ Accordion + Live Filter + FAQPage Schema, Persistent localStorage Checklist, and Visual Product/Tool Finder Quiz.

== Description ==

Gawao Interactive FAQ, Checklist & Quiz brings three high-engagement editorial modules into one ultra-lightweight plugin (`< 9 KB` combined CSS + Vanilla JS, loaded **only** on pages where an interactive module actually renders):

* **1. Accessible FAQ Accordion + Live Search + `FAQPage` JSON-LD Schema:** Keyboard-accessible (`aria-expanded` / `aria-controls`) 1-column stack or 2-column grid accordions, instant client-side search filter for 6+ FAQs, and automatic aggregated `FAQPage` JSON-LD Schema in `wp_footer` (automatically skips duplicate output when Rank Math or Yoast SEO already emits `FAQPage`).
* **2. Persistent Interactive Checklist (`localStorage`):** Live animated completion progress bar (`3 / 5 (60%)`), strikethrough completed steps, per-page + checklist-ID `localStorage` persistence with zero cookies and zero database writes, and 1-click Reset Progress button.
* **3. Visual Product / Tool Finder Quiz Studio:** CPT-free visual quiz builder supporting 2–6 weighted multiple-choice questions mapped across 2–4 Result Outcomes (Badge, Title, Match %, Description, CTA button, and optional YMYL / Not Financial Advice disclaimer). Pre-seeded with a ready-to-test `"WordPress Caching & Hosting Finder"` quiz (`[gawao_ib_quiz id="sample-finder"]`).
* **100% Edge-Cache Safe (`CF-Cache-Status: HIT`):** Zero guest PHP sessions, zero `Set-Cookie` headers, zero jQuery on the frontend, and zero external CDN font requests.
* **9-Language Automatic Frontend UI + Bilingual EN/TH Admin:** Automatic frontend labels in `TH, EN, VI, DE, FR, ZH, ES, JA, KO` and native Gawao Suite coexistence guard alongside the Gawao theme.
* **Gutenberg Blocks & Shortcodes:** Includes `gawao/faq-accordion`, `gawao/checklist`, and `gawao/finder-quiz` dynamic blocks plus shortcodes `[gawao_faq]`, `[gawao_ib_faq]`, `[gawao_checklist]`, `[gawao_ib_checklist]`, `[gawao_quiz]`, and `[gawao_ib_quiz]`.

== Installation ==

1. Upload the `gawao-interactive-blocks` folder to `/wp-content/plugins/`.
2. Activate **Gawao Interactive FAQ, Checklist & Quiz** through the **Plugins** screen in WordPress.
3. Open **Gawao → FAQ & Quiz** to build FAQ & Checklist shortcodes visually, manage Finder Quizzes, or customize colors, dark mode, and `FAQPage` schema behavior.

== Frequently Asked Questions ==

= Does this plugin break Cloudflare Full-Page Edge Caching? =
Never. All checklist persistence and quiz scoring run 100% client-side in Vanilla JS (`localStorage`), emitting zero cookies and zero uncached AJAX calls for visitors.

= What happens if my theme already defines `[gawao_checklist]` or `[gawao_quiz]`? =
The built-in Theme Coexistence Guard detects existing shortcodes after your theme loads and preserves them untouched, while always providing `[gawao_ib_faq]`, `[gawao_ib_checklist]`, and `[gawao_ib_quiz]` (plus all 3 Gutenberg blocks) without conflict.

= Will it output duplicate `FAQPage` Schema if I use Rank Math or Yoast SEO? =
In the default `Auto` schema mode, the plugin inspects the current post for Rank Math / Yoast `FAQPage` blocks and schema metadata and automatically suppresses duplicate `FAQPage` JSON-LD when detected.

== Changelog ==

= 1.0.0 (2026-12-18) =
* Initial release of Gawao Interactive FAQ, Checklist & Quiz v1.0.0 integrated with Gawao Suite Core.
