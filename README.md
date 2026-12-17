# Gawao — WordPress Theme & Plugin Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/en/)

**Languages:** **English** · [ไทย](docs/README.th.md) · [Tiếng Việt](docs/README.vi.md) · [Deutsch](docs/README.de.md) · [Français](docs/README.fr.md) · [繁體中文](docs/README.zh.md)

Official open-source repository for the **Gawao WordPress Suite** by **[gawao.com](https://gawao.com/en/)** — fast, lightweight, zero-bloat WordPress themes and plugins built for publishers, bloggers, and site owners, featuring a unified **Gawao Suite Dashboard** for 1-click installation and native updates right inside `wp-admin`.

> 🚀 **Live Production Demo:** **[https://gawao.com/en/](https://gawao.com/en/)** runs on the exact **Gawao Theme (`v1.2.11`)** from this repository across 6 languages (`TH`, `EN`, `VI`, `DE`, `FR`, `ZH`). Visit the live site to test real-world page speed, Cloudflare Edge caching, and Light/Dark Mode UX firsthand.

---

## Products in This Suite

| Product | Type | Version | Highlights | Docs & Live Demo | Download |
|---|---|---|---|---|---|
| **[Gawao](wp-content/themes/gawao/)** | Theme | `1.2.11` | 6-language tech news & learning hub theme: 6-zone Magazine homepage (`1440px`), Lite YouTube tutorial player + `VideoObject` Schema, Smart Floating TOC Drawer, Smart AdSense, Gawao Security Lite, Dark Mode & Polylang support | [Live Demo](https://gawao.com/en/) · [Theme Guide](https://gawao.com/en/free-download-gawao-wordpress-theme-en/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](wp-content/plugins/gawao-content-audit/)** | Plugin | `1.4.0` | Track Google Search Console index status & 28-day search traffic per post, pinpoint Zombie / unindexed posts, run 1-click SEO actions, and generate Gemini AI CTR & refresh suggestions | [Setup Guide & Docs](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.4.0/gawao-content-audit-v1.4.0.zip) |
| **[Gawao Site Auditor](wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.1.0` | Inside-Out & Outside-In site health audit: Cloudflare Cache & Cold/Warm TTFB probes, PageSpeed Insights, DB Autoload cleanup, Security Hardening (`6/6` headers), Core Checksums & Telegram/Email alerts | [Free Tools & Docs](https://gawao.com/en/free-tools/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.1.0/gawao-site-auditor-v1.1.0.zip) |
| **[Gawao User Avatar](wp-content/plugins/gawao-user-avatar/)** | Plugin | `1.0.0` | Zero-CDN local WebP user avatars, interactive drag-and-zoom square cropper, 1-click Gravatar GDPR/PDPA disabler, smart Thai/CJK/Latin SVG initials generator & One User Avatar importer | [Free Tools & Docs](https://gawao.com/en/free-tools/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-user-avatar-v1.0.0/gawao-user-avatar-v1.0.0.zip) |
| **[Gawao Link Page](wp-content/plugins/gawao-link-page/)** | Plugin | `1.0.0` | 3-in-1 Visual Resource Directory, Link-in-Bio Hub (`[gawao_bio]`), and Cookie-Free Click Tracker (`/go/slug`) with async URL auto-fetch, local WebP screenshots & WP Links Page importer | [Free Tools & Docs](https://gawao.com/en/free-tools/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-link-page-v1.0.0/gawao-link-page-v1.0.0.zip) |
| **[Gawao Timeline](wp-content/plugins/gawao-timeline/)** | Plugin | `1.0.0` | Zero-bloat Vertical, Compact & Horizontal Roadmap Timelines, unlimited timeline groups, dynamic blog post timeline (`source="posts"`), Gutenberg block, JSON-LD Schema & Cool Timeline importer | [Free Tools & Docs](https://gawao.com/en/free-tools/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-timeline-v1.0.0/gawao-timeline-v1.0.0.zip) |

> **Tip:** Install **any single Gawao plugin** from **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** and open **Gawao → Suite Dashboard** in `wp-admin` to install, activate, or update all other Gawao plugins and the Gawao theme in 1 click!

---

## Product Screenshots

### 1. Gawao Suite Dashboard — Unified Hub & 1-Click Product Installer
*Install any single Gawao plugin to unlock the unified `Gawao` menu in `wp-admin` — discover, 1-click install, activate, and update every theme and plugin in the suite from one clean hub.*

![Gawao Suite Dashboard](docs/screenshots/gawao-suite-dashboard-en.webp)

### 2. Gawao WordPress Theme — 6-Zone Magazine Layout (Light & Dark Mode)
*Live production capture from [gawao.com/en/](https://gawao.com/en/) showcasing the `1440px` Bento Hero, Quick Hub strip, and zero-flicker Dark Mode.*

![Gawao WordPress Theme — Light Mode and Dark Mode](docs/screenshots/gawao-theme-light-dark.webp)

### 3. Gawao SEO Content Audit — Google Index Status, Zombie Posts & 28-Day GSC Traffic
*Spot unindexed URLs, 0-traffic Zombie posts, and low-CTR opportunities with 1-click GSC Inspection & Gemini AI recommendations ([Read Full Setup Guide](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/)).*

![Gawao SEO Content Audit Dashboard](docs/screenshots/gawao-content-audit-en.webp)

### 4. Gawao Site Auditor — Cloudflare TTFB Probes, Security Hardening & DB Cleanup
*4-pillar 0–100 health score verifying `CF=HIT` edge caching, guest cookie leaks, security headers, autoloaded options bloat, and automated daily Telegram alerts.*

![Gawao Site Auditor Overview & Security Hardening](docs/screenshots/gawao-site-auditor-overview-en.webp)

### 5. Gawao User Avatar — Zero-CDN Local WebP Cropper & Smart SVG Initials
*Replace external Gravatar requests with local 512×512 WebP profile avatars, a pure Vanilla JS drag-and-zoom square cropper, and grapheme-aware Thai/Latin/CJK SVG initial avatars.*

![Gawao User Avatar Cropper & Privacy Settings](docs/screenshots/gawao-user-avatar-en.webp)

### 6. Gawao Link Page — Visual Resource Directory, `[gawao_bio]` & `/go/` Click Analytics
*Showcase curated tools with auto-fetched local WebP screenshots and instant search/filter pills, or host your own Linktree-style social bio page with cookie-free click tracking.*

![Gawao Link Page Directory & Link-in-Bio](docs/screenshots/gawao-link-page-en.webp)

### 7. Gawao Timeline — Zero-Bloat Roadmaps, Milestones & Dynamic Post Timelines
*Render vertical alternating, compact changelog, or horizontal scroll-snap roadmaps in `< 15 KB` (zero jQuery, zero FontAwesome CDN) with live filter pills, sticky milestone jump bars, and `ItemList` JSON-LD Schema.*

![Gawao Timeline Interactive Roadmap](docs/screenshots/gawao-timeline-en.webp)

---

## API Requirements & Data Privacy (100% Self-Hosted & Zero Telemetry)

Every theme and plugin in the **Gawao Suite** follows strict **100% Self-Hosted & Zero Telemetry** principles:

- **No Middleware / No Proxy Servers:** All settings, API keys, and credentials are stored **exclusively inside your own WordPress database** (`wp_options`). Requests connect **directly from your WordPress server to official Google / Cloudflare / Telegram endpoints** — zero data ever passes through `gawao.com`.
- **Zero Tracking & Zero Upsell Spam:** No external analytics beacons, no nag banners, and zero frontend bloat.

| Product | Works Out of the Box (No API Key Needed) | Optional External APIs (Bring Your Own Free Keys) |
|---|---|---|
| **Gawao Theme** | ✅ Full 6-zone Magazine homepage, Dark Mode, Lite YouTube player, Smart Floating TOC, Smart AdSense slots & Gawao Security Lite (Lockout + TOTP 2FA) | *Optional:* Cloudflare Turnstile Site/Secret Key (free bot protection) & Telegram Bot Token (login alerts) |
| **Gawao SEO Content Audit** | ✅ Full post inventory, word-count / thin-content detection & 1-click SEO management (`Noindex`, `Draft`, `GSC Inspect` shortcut) | *For GSC sync:* Google Cloud Service Account JSON (free) for Search Console 28-day traffic & Indexing API<br>*Optional:* Google Gemini API Key (free via Google AI Studio) |
| **Gawao Site Auditor** | ✅ Live Cold/Warm TTFB & `CF-Cache-Status` probes, `6/6` Security Headers audit, WP Core Checksums, static code scan, DB Autoload cleanup & AI Markdown export | *Optional:* Google PageSpeed Insights API Key (free) & Telegram Bot Token (scheduled push alerts) |
| **Gawao User Avatar** | ✅ 100% local — Interactive square cropper, Auto-WebP conversion, Gravatar disabler, Smart SVG Initials & One User Avatar migration | *None required (0 external calls)* |
| **Gawao Link Page** | ✅ Resource grid/list/cards, `[gawao_bio]` Link-in-Bio page, `/go/` pretty redirects, cookie-free click analytics, broken link checker & WP Links Page migration | *Optional:* Uses public WordPress.com `mShots` / target OpenGraph tags only when clicking *Auto-Fetch* in `wp-admin` (cached locally as WebP) |
| **Gawao Timeline** | ✅ 100% local — Vertical/Compact/Horizontal layouts, Dynamic Blog Post timelines, Gutenberg block, `ItemList` Schema & Cool Timeline migration | *None required (0 external calls)* |

---

## Installation & Unified Suite Updates

1. Download **any plugin `.zip`** (or [`gawao-v1.2.11.zip`](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) for the theme) from **[GitHub Releases](https://github.com/BukHUM/gawao/releases)**.
2. Upload & activate it in WordPress Admin (**Plugins → Add New → Upload Plugin**, or **Appearance → Themes → Add New → Upload Theme**).
3. Open **Gawao → Suite Dashboard** in `wp-admin` to install any sibling Gawao plugins in 1 click, and receive native automatic updates via [`catalog.json`](catalog.json) whenever a new release is published.

---

<details>
<summary><strong>Repository Structure &amp; Maintainer Release Workflow (Click to expand)</strong></summary>

### Repository Structure

```text
gawao/
├── README.md                                        # Suite overview (English)
├── catalog.json                                     # Central product catalog & auto-update feed
├── docs/
│   ├── README.{th,vi,de,fr,zh}.md                   # Localized documentation
│   ├── screenshots/                                 # Photorealistic product UI screenshots (.webp)
│   └── images/                                      # 460px modal preview thumbnails for wp-admin
├── core/
│   ├── gawao-suite/                                 # Version-safe Suite Hub, Unified Menu & 1-Click Installer
│   └── gawao-updater/                               # Standalone WP native GitHub updater
├── tools/
│   └── build-release.ps1                            # Syncs Suite Core, builds POSIX ZIPs & publishes Releases
└── wp-content/
    ├── themes/gawao/                                # Gawao WordPress Theme
    └── plugins/
        ├── gawao-content-audit/                     # Gawao SEO Content Audit
        ├── gawao-site-auditor/                      # Gawao Site Auditor
        ├── gawao-user-avatar/                       # Gawao User Avatar
        ├── gawao-link-page/                         # Gawao Link Page
        └── gawao-timeline/                          # Gawao Timeline
```

### Release Workflow (For Maintainers)

```powershell
.	oolsuild-release.ps1 -Product gawao-user-avatar -Publish -Notes "Release notes here"
```

</details>

---

## License

All themes and plugins in this repository are licensed under the **GNU General Public License v2.0 or later (GPLv2+)** — free for personal and commercial WordPress sites.

Made with care by **[Gawao.com](https://gawao.com/en/)** · Browse more tutorials and free WordPress tools at **[gawao.com/en/free-tools/](https://gawao.com/en/free-tools/)**.
