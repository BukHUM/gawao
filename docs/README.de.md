# Gawao — WordPress Theme- & Plugin-Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**Sprachen:** [English](../README.md) | [ไทย](README.th.md) | [Tiếng Việt](README.vi.md) | **Deutsch** | [Français](README.fr.md) | [繁體中文](README.zh.md)

Offizielles Open-Source-Repository der **Gawao WordPress Suite** von [gawao.com](https://gawao.com) — schnelle, schlanke WordPress-Themes und -Plugins ohne unnötigen Ballast, ohne externe CDN-Abhängigkeiten und mit nativen Updates direkt im WordPress-Dashboard.

---

## Enthaltene Produkte

| Produkt | Typ | Version | Highlights | Download |
|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Theme | `1.2.11` | Modernes 6-sprachiges Tech-News- & Learning-Hub-Theme: 6-Zonen-Magazin-Startseite, YouTube-Tutorial-System, Smart AdSense, Gawao Security Lite, Dark Mode & Polylang | [ZIP herunterladen](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.1` | Überwacht Google-Search-Console-Indexstatus & 28-Tage-Traffic pro Beitrag, findet nicht indexierte Beiträge, 1-Klick-SEO-Aktionen & Gemini-KI-Empfehlungen | [ZIP herunterladen](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.1` | Umfassendes Site-Audit: Cloudflare Cache/TTFB, PageSpeed Insights, DB-Autoload-Bereinigung, Security Hardening, Core-Checksums & Telegram-/E-Mail-Benachrichtigungen | [ZIP herunterladen](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Hinweis:** Laden Sie die `.zip`-Datei immer direkt über **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** herunter (nicht über `Code → Download ZIP`), damit WordPress das Theme oder Plugin sauber installieren kann.

---

## Installation

### WordPress-Theme (`Gawao`)
1. Laden Sie `gawao.zip` unter [Releases](https://github.com/BukHUM/gawao/releases) herunter.
2. Öffnen Sie im WordPress-Admin **Design → Themes → Neues Theme hinzufügen → Theme hochladen**.
3. Laden Sie `gawao.zip` hoch, klicken Sie auf **Jetzt installieren** und anschließend auf **Aktivieren**.

### WordPress-Plugins (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Laden Sie die gewünschte Plugin-`.zip` unter [Releases](https://github.com/BukHUM/gawao/releases) herunter.
2. Öffnen Sie im WordPress-Admin **Plugins → Neues Plugin hinzufügen → Plugin hochladen**.
3. Laden Sie die `.zip`-Datei hoch, klicken Sie auf **Jetzt installieren** und auf **Aktivieren**.

---

## Automatische Updates über GitHub

Jedes Theme und Plugin in diesem Repository nutzt einen schlanken Updater ([`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)) auf Basis von [`catalog.json`](../catalog.json):

1. WordPress prüft regelmäßig `catalog.json` (12 Stunden Cache per Transient, oder sofort über **Dashboard → Aktualisierungen → Erneut prüfen**).
2. Sobald eine neue Version unter **GitHub Releases** erscheint, zeigt WordPress die gewohnte Update-Benachrichtigung unter **Aktualisierungen**, **Themes** und **Plugins** an.
3. Ein Klick auf **Jetzt aktualisieren** installiert die neueste Version direkt im Backend.

---

## Lizenz

Alle Themes und Plugins in diesem Repository stehen unter der **GNU General Public License v2.0 oder neuer (GPLv2+)** — kostenlos für private und kommerzielle WordPress-Websites.

Entwickelt von **[Gawao.com](https://gawao.com)**.
