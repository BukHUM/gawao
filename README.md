# Gawao — WordPress Theme & Plugin Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**Languages:** **English** | [ไทย](docs/README.th.md) | [Tiếng Việt](docs/README.vi.md) | [Deutsch](docs/README.de.md) | [Français](docs/README.fr.md) | [繁體中文](docs/README.zh.md)

Official open-source repository for the **Gawao WordPress Suite** by [gawao.com](https://gawao.com) — fast, lightweight, zero-bloat WordPress themes and plugins built for publishers, bloggers, and site owners.

---

## Products in This Suite

| Product | Type | Version | Highlights | Download |
|---|---|---|---|---|
| **[Gawao](wp-content/themes/gawao/)** | Theme | `1.2.10` | Modern 6-language tech news & learning hub theme: 6-zone Magazine layout, YouTube tutorial system, Smart AdSense, Gawao Security Lite, Dark Mode, Polylang ready | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.10/gawao-v1.2.10.zip) |
| **[Gawao SEO Content Audit](wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.1` | Track Google Search Console index status & 28-day traffic per post, spot zombie/unindexed posts, run 1-click SEO actions, Gemini AI recommendations | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.1` | Inside-Out & Outside-In site audit: Cloudflare Cache/TTFB, PageSpeed Insights, DB Autoload cleanup, Security Hardening, Core Checksums, Telegram/Email alerts | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Tip:** Always download the `.zip` asset from **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** (not the green `Code → Download ZIP` button), so WordPress installs the theme or plugin folder cleanly.

---

## Installation

### WordPress Theme (`Gawao`)
1. Download `gawao.zip` from [Releases](https://github.com/BukHUM/gawao/releases).
2. In WordPress Admin, go to **Appearance → Themes → Add New → Upload Theme**.
3. Upload `gawao.zip`, click **Install Now**, and **Activate**.

### WordPress Plugins (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Download the plugin `.zip` from [Releases](https://github.com/BukHUM/gawao/releases).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload the `.zip`, click **Install Now**, and **Activate**.

---

## Automatic Updates from GitHub

Every theme and plugin in this repository includes a lightweight, zero-dependency updater ([`core/gawao-updater/class-gawao-github-updater.php`](core/gawao-updater/class-gawao-github-updater.php)) powered by [`catalog.json`](catalog.json):

1. WordPress checks `https://raw.githubusercontent.com/BukHUM/gawao/main/catalog.json` (cached via WP Transient for 12 hours, or immediately when clicking **Dashboard → Updates → Check Again**).
2. When a newer version is published on **GitHub Releases**, WordPress displays the native update notification in **Dashboard → Updates**, **Appearance → Themes**, and **Plugins**.
3. Click **Update Now** to install the latest release directly from `wp-admin`.

---

## Repository Structure

```text
gawao/
├── README.md                                        # Suite overview (English)
├── catalog.json                                     # Central product catalog & auto-update feed
├── docs/                                            # Localized READMEs (TH, VI, DE, FR, ZH)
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

---

## Release Workflow (For Maintainers)

1. Bump the `Version:` header in `style.css` (theme) or the main plugin `.php` file, and update the changelog in `catalog.json`.
2. Build the installable ZIP, update `catalog.json`, and publish to GitHub Releases:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Release notes here"
   ```
3. Commit and push `catalog.json` + source changes to `main`. Every WordPress site running the theme or plugin will automatically detect the update in `wp-admin`.

---

## License

All themes and plugins in this repository are licensed under the **GNU General Public License v2.0 or later (GPLv2+)** — free for personal and commercial WordPress sites.

Made with care by **[Gawao.com](https://gawao.com)**.
