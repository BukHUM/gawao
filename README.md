# Gawao — WordPress Theme & Plugin Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

Official open-source repository for the **Gawao WordPress Suite** by [gawao.com](https://gawao.com) — fast, lightweight, zero-bloat WordPress themes and plugins built for publishers, bloggers, and site owners.

> คลังรวม **ธีมและปลั๊กอิน WordPress แจกฟรี** จากทีม [Gawao.com](https://gawao.com) เน้นความเร็ว โปร่งใส ไม่ยัดสคริปต์ภายนอก และรองรับการแจ้งเตือนอัปเดตตรงจากหลังบ้าน WordPress

---

## Products in This Suite

| Product | Type | Version | Highlights | Download |
|---|---|---|---|---|
| **[Gawao](wp-content/themes/gawao/)** | Theme | `1.0.0` | Minimalist blog & news theme, built-in Dark Mode, automatic Table of Contents, reading progress bar, zero external CDN dependencies | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.0.0/gawao.zip) |
| **[Gawao SEO Content Audit](wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.0` | Track Google Search Console index status & 28-day traffic per post, find zombie/unindexed posts, 1-click SEO actions, Gemini AI recommendations | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.0/gawao-content-audit.zip) |
| **[Gawao Site Auditor](wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.0` | Inside-Out & Outside-In site audit: Cloudflare Cache/TTFB, PageSpeed Insights, DB Autoload cleanup, Security Hardening, Core Checksums, Telegram/Email alerts | [Download ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.0/gawao-site-auditor.zip) |

> **Tip:** Always download the `.zip` asset from **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** (not the green `Code → Download ZIP` button), so WordPress installs the theme/plugin folder cleanly.

---

## Installation (วิธีติดตั้ง)

### WordPress Theme (`Gawao`)
1. Download `gawao.zip` from [Releases](https://github.com/BukHUM/gawao/releases).
2. In WordPress Admin, go to **Appearance → Themes → Add New → Upload Theme**.
3. Upload `gawao.zip`, click **Install Now**, and **Activate**.

### WordPress Plugins (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Download the plugin `.zip` from [Releases](https://github.com/BukHUM/gawao/releases).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload the `.zip`, click **Install Now**, and **Activate**.

---

## Automatic Updates from GitHub (ระบบอัปเดตจากหลังบ้าน WordPress)

Gawao Suite uses a lightweight, zero-dependency updater ([`core/gawao-updater/class-gawao-github-updater.php`](core/gawao-updater/class-gawao-github-updater.php)) powered by [`catalog.json`](catalog.json):

1. WordPress checks `https://raw.githubusercontent.com/BukHUM/gawao/main/catalog.json` (cached via WP Transient for 12 hours, or immediately when clicking **Dashboard → Updates → Check Again**).
2. When a newer version is published on **GitHub Releases**, WordPress displays the native update notification right in **Dashboard → Updates**, **Appearance → Themes**, and **Plugins**.
3. Click **Update Now** to install the latest release directly from `wp-admin` — just like official WordPress.org plugins.

---

## Repository Structure (โครงสร้างโฟลเดอร์)

```text
gawao/
├── README.md                                        # Suite overview & download table
├── catalog.json                                     # Central product catalog & auto-update feed
├── core/
│   └── gawao-updater/
│       └── class-gawao-github-updater.php           # Reusable WP native updater (Themes & Plugins)
├── tools/
│   └── build-release.ps1                            # Builds clean WP ZIPs & updates catalog.json
└── wp-content/
    ├── themes/
    │   └── gawao/                                   # Gawao WordPress Theme
    └── plugins/
        ├── gawao-content-audit/                     # Gawao SEO Content Audit Plugin
        └── gawao-site-auditor/                      # Gawao Site Auditor Plugin
```

---

## Release Workflow (For Maintainers)

1. Bump the `Version:` header in `style.css` (theme) or the main plugin `.php` file, and update the changelog.
2. Package the installable ZIP and update `catalog.json`:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit
   ```
3. Commit and push `catalog.json` + source changes to `main`, then publish the ZIP to GitHub Releases:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Release notes here"
   ```
   Every WordPress site running the plugin/theme will automatically see the update in `wp-admin`.

---

## License

All themes and plugins in this repository are licensed under the **GNU General Public License v2.0 or later (GPLv2+)** — free for personal and commercial WordPress sites.

Made with care by **[Gawao.com](https://gawao.com)**.
