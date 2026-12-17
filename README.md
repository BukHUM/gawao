# Gawao — WordPress Theme & Plugin Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**Languages:** **English** | [ไทย](docs/README.th.md) | [Tiếng Việt](docs/README.vi.md) | [Deutsch](docs/README.de.md) | [Français](docs/README.fr.md) | [繁體中文](docs/README.zh.md)

Official open-source repository for the **Gawao WordPress Suite** by [gawao.com](https://gawao.com) — fast, lightweight, zero-bloat WordPress themes and plugins with a unified **Gawao Suite Dashboard** (install any single plugin to discover, 1-click install, and auto-update the rest of the suite right inside `wp-admin`).

---

## Products in This Suite

| Product | Type | Version | Highlights | Download |
|---|---|---|---|---|
| **[Gawao](wp-content/themes/gawao/)** | Theme | `1.2.11` | Modern 6-language tech news & learning hub theme: 6-zone Magazine layout, YouTube tutorial system, Smart Floating TOC Drawer, Smart AdSense, Gawao Security Lite, Dark Mode, Polylang ready | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](wp-content/plugins/gawao-content-audit/)** | Plugin | `1.3.0` | Track Google Search Console index status & 28-day traffic per post, spot zombie/unindexed posts, run 1-click SEO actions, Gemini AI recommendations | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.3.0/gawao-content-audit-v1.3.0.zip) |
| **[Gawao Site Auditor](wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.1.0` | Inside-Out & Outside-In site audit: Cloudflare Cache/TTFB, PageSpeed Insights, DB Autoload cleanup, Security Hardening, Core Checksums, Telegram/Email alerts | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.1.0/gawao-site-auditor-v1.1.0.zip) |
| **[Gawao User Avatar](wp-content/plugins/gawao-user-avatar/)** | Plugin | `1.0.0` | Zero-CDN local WebP user avatars, interactive drag-and-zoom square cropper, 1-click Gravatar GDPR disabler, smart Thai/CJK/Latin SVG initials, One User Avatar importer | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-user-avatar-v1.0.0/gawao-user-avatar-v1.0.0.zip) |
| **[Gawao Link Page](wp-content/plugins/gawao-link-page/)** | Plugin | `1.0.0` | 3-in-1 Visual Resource Directory, Link-in-Bio Hub (`[gawao_bio]`), and Cookie-Free Click Tracker (`/go/slug`) with async URL auto-fetch, local WebP screenshots & WP Links Page importer | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-link-page-v1.0.0/gawao-link-page-v1.0.0.zip) |
| **[Gawao Timeline](wp-content/plugins/gawao-timeline/)** | Plugin | `1.0.0` | Zero-bloat Vertical, Compact & Horizontal Roadmap Timelines, unlimited timeline groups, dynamic blog post timeline (`source="posts"`), Gutenberg block, JSON-LD Schema & Cool Timeline importer | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-timeline-v1.0.0/gawao-timeline-v1.0.0.zip) |

> **Tip:** Install **any single Gawao plugin** from **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** and open **Gawao → Suite Dashboard** in `wp-admin` to install, activate, or update all other Gawao plugins and the Gawao theme in 1 click!

---

## Unified Gawao Suite Dashboard & Auto-Updates

Every Gawao plugin bundles the version-safe **Gawao Suite Core** ([`core/gawao-suite/`](core/gawao-suite/)) powered by [`catalog.json`](catalog.json):

1. **Unified `Gawao` Menu:** All active Gawao plugins group cleanly under a single `Gawao` sidebar menu instead of cluttering `wp-admin`.
2. **1-Click Suite Installer:** Browse every Gawao theme & plugin inside **Gawao → Suite Dashboard** and click **Install & Activate** directly from GitHub Releases.
3. **Native WordPress Auto-Updates:** Automatic update notifications, **Enable auto-updates** toggle, and **View version details** modal work natively in **Dashboard → Updates**, **Themes**, and **Plugins**.

---

## Repository Structure

```text
gawao/
├── README.md                                        # Suite overview (English)
├── catalog.json                                     # Central product catalog & auto-update feed
├── docs/                                            # Localized READMEs (TH, VI, DE, FR, ZH) & preview images
├── core/
│   ├── gawao-suite/                                 # Version-safe Suite Hub, Unified Menu & 1-Click Installer
│   └── gawao-updater/                               # Standalone WP native GitHub updater
├── tools/
│   └── build-release.ps1                            # Syncs Suite Core, builds POSIX ZIPs & publishes Releases
└── wp-content/
    ├── themes/
    │   └── gawao/                                   # Gawao WordPress Theme
    └── plugins/
        ├── gawao-content-audit/                     # Gawao SEO Content Audit
        ├── gawao-site-auditor/                      # Gawao Site Auditor
        ├── gawao-user-avatar/                       # Gawao User Avatar
        ├── gawao-link-page/                         # Gawao Link Page
        └── gawao-timeline/                          # Gawao Timeline
```

---

## License

All themes and plugins in this repository are licensed under the **GNU General Public License v2.0 or later (GPLv2+)** — free for personal and commercial WordPress sites.

Made with care by **[Gawao.com](https://gawao.com)**.
