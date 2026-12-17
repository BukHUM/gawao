# Gawao — WordPress Theme & Plugin Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/en/)

**Languages:** **English** · [ไทย](docs/README.th.md) · [Tiếng Việt](docs/README.vi.md) · [Deutsch](docs/README.de.md) · [Français](docs/README.fr.md) · [中文](docs/README.zh.md)

Official open-source repository for the **Gawao WordPress Suite** by **[gawao.com](https://gawao.com/en/)** — fast, lightweight, zero-bloat WordPress themes and plugins built for publishers, bloggers, and site owners, with native 1-click updates right inside `wp-admin`.

> 🚀 **Live Production Demo:** **[https://gawao.com/en/](https://gawao.com/en/)** runs on the exact **Gawao Theme (`v1.2.11`)** from this repository across 6 languages (`TH`, `EN`, `VI`, `DE`, `FR`, `ZH`). Visit the live site to test real-world page speed, Cloudflare Edge caching, and Light/Dark Mode UX firsthand.

---

## Products in This Suite

| Product | Type | Version | Highlights | Docs & Live Demo | Download |
|---|---|---|---|---|---|
| **[Gawao](wp-content/themes/gawao/)** | Theme | `1.2.11` | 6-language tech news & learning hub theme: 6-zone Magazine homepage (`1440px`), Lite YouTube tutorial player + `VideoObject` Schema, Smart AdSense, Gawao Security Lite, Dark Mode & Polylang support | [Live Demo](https://gawao.com/en/) · [Theme Guide](https://gawao.com/en/free-download-gawao-wordpress-theme-en/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.1` | Track Google Search Console index status & 28-day search traffic per post, pinpoint Zombie / unindexed posts, run 1-click SEO actions, and generate Gemini AI CTR & refresh suggestions | [Setup Guide & Docs](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.1` | Inside-Out & Outside-In site health audit: Cloudflare Cache & Cold/Warm TTFB probes, PageSpeed Insights, DB Autoload cleanup, Security Hardening (`6/6` headers), Core Checksums & Telegram/Email alerts | [Free Tools & Docs](https://gawao.com/en/free-tools/) | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Tip:** Always download the installable `.zip` package from **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** (or the **Download ZIP** links above) rather than GitHub's green `Code → Download ZIP` button, so WordPress installs the clean theme/plugin directory structure directly.

---

## Product Screenshots

### 1. Gawao WordPress Theme — 6-Zone Magazine Layout (Light & Dark Mode)
*Live production capture from [gawao.com/en/](https://gawao.com/en/) showcasing the `1440px` Bento Hero, Quick Hub strip, and zero-flicker Dark Mode.*

![Gawao WordPress Theme — Light Mode and Dark Mode](docs/screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Google Index Status, Zombie Posts & 28-Day GSC Traffic
*Spot unindexed URLs, 0-traffic Zombie posts, and low-CTR opportunities with 1-click GSC Inspection & Gemini AI recommendations ([Read Full Setup Guide](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/)).*

![Gawao SEO Content Audit Dashboard](docs/screenshots/gawao-content-audit-en.webp)

### 3. Gawao Site Auditor — Cloudflare TTFB Probes, Security Hardening & DB Cleanup
*4-pillar 0–100 health score verifying `CF=HIT` edge caching, guest cookie leaks, security headers, autoloaded options bloat, and automated daily Telegram alerts ([Browse All Free WordPress Tools](https://gawao.com/en/free-tools/)).*

![Gawao Site Auditor Overview & Security Hardening](docs/screenshots/gawao-site-auditor-overview-en.webp)

![Gawao Site Auditor Live Cloudflare TTFB Probes & DB Cleanup](docs/screenshots/gawao-site-auditor-ttfb-en.webp)

---

## API Requirements & Data Privacy (100% Self-Hosted & Zero Telemetry)

Installing plugins outside WordPress.org requires complete trust. Every theme and plugin in the **Gawao Suite** follows strict **100% Self-Hosted & Zero Telemetry** principles:

- **No Middleware / No Proxy Servers:** All API keys, OAuth tokens, and Google Service Account credentials are stored **exclusively inside your own WordPress database** (`wp_options`). Requests connect **directly** from your WordPress server to official Google, Cloudflare, and Telegram API endpoints — never routed through `gawao.com` or any third-party server.
- **Zero Tracking & Zero Frontend Bloat:** Both admin audit plugins load strictly inside `is_admin()`, `WP-Cron`, or `WP-CLI`, adding **0 bytes of CSS/JS** and **0 database queries** to public visitors.

| Product / Feature | Works Immediately (No API Key) | Optional Free-Tier API Key (Bring Your Own Key) |
|---|---|---|
| **Gawao Theme** | ✅ Full 6-zone Magazine homepage, Dark Mode, Lite YouTube player, TOC, Smart AdSense slots, Author Avatar/Socials & Gawao Security Lite (Lockout + TOTP 2FA) | *Optional:* Cloudflare Turnstile Site/Secret Key (free bot protection) & Telegram Bot Token (login/lockout alerts) |
| **Gawao Site Auditor** | ✅ Live Cold/Warm TTFB & `CF-Cache-Status` probes, `6/6` Security Headers audit, WP Core Checksums, Theme/Plugin static code scan, DB Autoload/Revision cleanup, PHP Error Log watcher, Email alerts & AI Markdown export | *Optional:* Google PageSpeed Insights API Key (free, raises daily PSI quota) & Telegram Bot Token (instant push alerts) |
| **Gawao SEO Content Audit** | ✅ Full post inventory, word-count / thin-content detection & 1-click SEO management (`Noindex`, `Draft`, `GSC Inspect` shortcut) | *Required for GSC sync:* Google Cloud Service Account JSON (free) for Search Console 28-day traffic & Indexing API<br>*Optional:* Google Gemini API Key (free tier via Google AI Studio) for AI CTR/content suggestions |

---

## Installation

### WordPress Theme (`Gawao`)
1. Download [`gawao-v1.2.11.zip`](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) from [Releases](https://github.com/BukHUM/gawao/releases).
2. In WordPress Admin, go to **Appearance → Themes → Add New → Upload Theme**.
3. Upload the `.zip`, click **Install Now**, and **Activate**. ([Full Theme Documentation](https://gawao.com/en/free-download-gawao-wordpress-theme-en/))

### WordPress Plugins (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Download the plugin `.zip` from [Releases](https://github.com/BukHUM/gawao/releases).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload the `.zip`, click **Install Now**, and **Activate**.

---

## Automatic Updates from GitHub

Every theme and plugin in this repository includes a lightweight, zero-dependency updater ([`core/gawao-updater/class-gawao-github-updater.php`](core/gawao-updater/class-gawao-github-updater.php)) powered by [`catalog.json`](catalog.json):

1. WordPress checks `https://raw.githubusercontent.com/BukHUM/gawao/main/catalog.json` (cached via WP Transient for 12 hours, or immediately via **Dashboard → Updates → Check Again**).
2. When a new release is published on **GitHub Releases**, WordPress displays the native update notice in **Dashboard → Updates**, **Appearance → Themes**, and **Plugins**.
3. Click **Update Now** to upgrade in 1 click directly inside `wp-admin`.

---

<details>
<summary><strong>Repository Structure &amp; Maintainer Release Workflow (Click to expand)</strong></summary>

### Repository Structure

```text
gawao/
├── README.md                                        # Suite overview (English)
├── _config.yml                                      # GitHub Pages configuration
├── catalog.json                                     # Central product catalog & auto-update feed
├── docs/
│   ├── README.{th,vi,de,fr,zh}.md                 # Localized documentation
│   └── screenshots/                                 # Product & dashboard screenshots (.webp)
├── core/
│   └── gawao-updater/
│       └── class-gawao-github-updater.php           # Reusable WP native updater (Themes & Plugins)
├── tools/
│   └── build-release.ps1                            # Builds clean WP ZIPs & publishes GitHub Releases
└── wp-content/
    ├── themes/
    │   └── gawao/                                   # Gawao WordPress Theme
    └── plugins/
        ├── gawao-content-audit/                     # Gawao SEO Content Audit Plugin
        └── gawao-site-auditor/                      # Gawao Site Auditor Plugin
```

### Release Workflow (For Maintainers)

1. Bump the `Version:` header in `style.css` (theme) or the main plugin `.php` file, and update the changelog in `catalog.json`.
2. Build the installable ZIP, update `catalog.json`, and publish to GitHub Releases:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Release notes here"
   ```
3. Commit and push `catalog.json` + source changes to `main`. Connected WordPress sites will automatically detect the update in `wp-admin`.

</details>

---

## License

All themes and plugins in this repository are licensed under the **GNU General Public License v2.0 or later (GPLv2+)** — free for personal and commercial WordPress sites.

Made with care by **[Gawao.com](https://gawao.com/en/)** · Browse more tutorials and free WordPress tools at **[gawao.com/en/free-tools/](https://gawao.com/en/free-tools/)**.
