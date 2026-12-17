# Gawao — WordPress Theme- & Plugin-Suite

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/de/)

**Sprachen:** [English](../README.md) · [ไทย](README.th.md) · [Tiếng Việt](README.vi.md) · **Deutsch** · [Français](README.fr.md) · [中文](README.zh.md)

Offizielles Open-Source-Repository der **Gawao WordPress Suite** von **[gawao.com](https://gawao.com/de/)** — schnelle, schlanke WordPress-Themes und -Plugins ohne unnötigen Ballast, ohne externe CDN-Abhängigkeiten und mit nativen 1-Klick-Updates direkt im WordPress-Dashboard.

> 🚀 **Live-Theme-Demo im Produktivbetrieb:** **[https://gawao.com/de/](https://gawao.com/de/)** (sowie die Hauptseite **[https://gawao.com/](https://gawao.com/de/)**) läuft produktiv mit dem **Gawao Theme (`v1.2.11`)** aus diesem Repository in 6 Sprachen. Testen Sie Ladezeit, Cloudflare-Edge-Caching und den Light/Dark-Modus direkt live.

---

## Enthaltene Produkte

| Produkt | Typ | Version | Highlights | Doku & Live-Demo | Download |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Theme | `1.2.11` | Modernes 6-sprachiges Tech-News- & Learning-Hub-Theme: 6-Zonen-Magazin-Startseite (`1440px`), Lite-YouTube-Tutorial-Player + `VideoObject`-Schema, Smart AdSense, Gawao Security Lite, Dark Mode & Polylang | [Live-Demo](https://gawao.com/de/) · [Theme-Anleitung](https://gawao.com/de/gawao-wordpress-theme-kostenlos-download/) | [ZIP herunterladen](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.1` | Überwacht Google-Search-Console-Indexstatus & 28-Tage-Traffic pro Beitrag, erkennt Zombie- & nicht indexierte Beiträge, 1-Klick-SEO-Aktionen & Gemini-KI-Empfehlungen | [Einrichtungs-Guide](https://gawao.com/de/free-gawao-seo-content-audit-wordpress-plugin-de/) | [ZIP herunterladen](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.1` | Umfassendes Inside-Out- & Outside-In-Audit: Cloudflare-Cache- & Cold/Warm-TTFB-Messung, PageSpeed Insights, DB-Autoload-Bereinigung, Security Hardening (`6/6`), Core-Checksums & Telegram-/E-Mail-Alerts | [Kostenlose WP-Tools](https://gawao.com/de/kostenlos/) | [ZIP herunterladen](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Hinweis:** Laden Sie die `.zip`-Datei immer über **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** oder die obigen Download-Links herunter (nicht über `Code → Download ZIP`), damit WordPress das Theme bzw. Plugin mit korrekter Ordnerstruktur installiert.

---

## Produkt-Screenshots

### 1. Gawao WordPress Theme — 6-Zonen-Magazin-Layout (Light & Dark Mode)
*Live-Aufnahme von [gawao.com](https://gawao.com/de/) mit `1440px` Bento-Hero und flackerfreiem Dark Mode ([Zur vollständigen Theme-Dokumentation](https://gawao.com/de/gawao-wordpress-theme-kostenlos-download/)).*

![Gawao WordPress Theme — Light Mode & Dark Mode](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Google-Indexstatus, Zombie-Posts & 28-Tage-GSC-Traffic
*Nicht indexierte URLs, Beiträge ohne Klicks (Zombie-Posts) und CTR-Chancen sofort erkennen — inklusive 1-Klick-GSC-Prüfung und Gemini-KI-Vorschlägen ([Vollständige Anleitung lesen](https://gawao.com/de/free-gawao-seo-content-audit-wordpress-plugin-de/)).*

![Gawao SEO Content Audit Dashboard](screenshots/gawao-content-audit-de.webp)

### 3. Gawao Site Auditor — Cloudflare-TTFB-Tests, Security Hardening & DB-Bereinigung
*0–100 Health-Score über 4 Säulen: prüft `CF=HIT`-Edge-Caching, Cookie-Leaks, alle 6 Sicherheits-Header, DB-Autoload-Ballast und tägliche Telegram-Warnungen ([Alle kostenlosen Tools ansehen](https://gawao.com/de/kostenlos/)).*

![Gawao Site Auditor Übersicht & Security Hardening](screenshots/gawao-site-auditor-overview-de.webp)

![Gawao Site Auditor Cloudflare TTFB & Datenbank-Bereinigung](screenshots/gawao-site-auditor-ttfb-de.webp)

---

## API-Anforderungen & Datenschutz (100 % Self-Hosted & Zero Telemetry)

Alle Komponenten der **Gawao Suite** folgen dem Prinzip **100 % Self-Hosted & Zero Telemetry**:

- **Keine Zwischenserver / Kein Tracking:** Sämtliche API-Schlüssel, OAuth-Tokens und Google-Service-Account-Zugangsdaten verbleiben **ausschließlich in Ihrer eigenen WordPress-Datenbank** (`wp_options`). Alle Anfragen erfolgen **direkt** von Ihrem Server an die offiziellen APIs von Google, Cloudflare und Telegram — niemals über `gawao.com` oder Drittserver.
- **Null Frontend-Overhead:** Beide Audit-Plugins werden ausschließlich im Admin-Bereich (`is_admin()`), bei `WP-Cron` oder `WP-CLI` geladen (`0 KB` CSS/JS für Besucher).

| Produkt | Sofort nutzbar (Ohne API-Key) | Optionale kostenlose API-Anbindung (BYOK) |
|---|---|---|
| **Gawao Theme** | ✅ 6-Zonen-Magazin-Startseite, Dark Mode, Lite-YouTube-Player, Inhaltsverzeichnis, Smart AdSense, Autoren-Avatar/Social-Links & Gawao Security Lite (Brute-Force-Schutz + TOTP 2FA) | *Optional:* Cloudflare Turnstile Keys (kostenloser Bot-Schutz) & Telegram Bot Token (Login-Warnungen) |
| **Gawao Site Auditor** | ✅ Live Cold/Warm-TTFB & `CF-Cache-Status`, `6/6` Security-Header-Prüfung, WP-Core-Checksums, statischer Code-Scan, DB-Autoload-/Revisions-Bereinigung, PHP-Error-Log-Monitor, E-Mail-Alerts & KI-Markdown-Export | *Optional:* Google PageSpeed Insights API-Key (kostenlos, höheres Kontingent) & Telegram Bot Token |
| **Gawao SEO Content Audit** | ✅ Beitragsinventar, Thin-Content-Erkennung & 1-Klick-SEO-Aktionen (`Noindex`, `Draft`, GSC-Direktlink) | *Für GSC-Sync:* Google Cloud Service Account JSON (kostenlos) für 28-Tage-Traffic & Indexing API<br>*Optional:* Google Gemini API-Key (Free Tier über Google AI Studio) für KI-Empfehlungen |

---

## Installation

### WordPress-Theme (`Gawao`)
1. Laden Sie [`gawao-v1.2.11.zip`](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) unter [Releases](https://github.com/BukHUM/gawao/releases) herunter.
2. Öffnen Sie im WordPress-Admin **Design → Themes → Neues Theme hinzufügen → Theme hochladen**.
3. Laden Sie die `.zip`-Datei hoch, klicken Sie auf **Jetzt installieren** und auf **Aktivieren**.

### WordPress-Plugins (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Laden Sie die gewünschte Plugin-`.zip` unter [Releases](https://github.com/BukHUM/gawao/releases) herunter.
2. Öffnen Sie im WordPress-Admin **Plugins → Neues Plugin hinzufügen → Plugin hochladen**.
3. Laden Sie die `.zip`-Datei hoch, klicken Sie auf **Jetzt installieren** und auf **Aktivieren**.

---

## Automatische Updates über GitHub

Jedes Theme und Plugin nutzt einen schlanken Updater ([`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)) auf Basis von [`catalog.json`](../catalog.json):

1. WordPress prüft regelmäßig `catalog.json` (12 Stunden Transient-Cache, oder sofort über **Dashboard → Aktualisierungen → Erneut prüfen**).
2. Sobald eine neue Version unter **GitHub Releases** erscheint, zeigt WordPress die native Update-Meldung unter **Aktualisierungen**, **Themes** und **Plugins** an.
3. Ein Klick auf **Jetzt aktualisieren** installiert das Update direkt im Backend.

---

<details>
<summary><strong>Repository-Struktur &amp; Release-Workflow für Maintainer (Ausklappen)</strong></summary>

### Release-Workflow (Nur für Entwickler / Maintainer)

1. `Version:`-Header in `style.css` bzw. der Plugin-Hauptdatei erhöhen und Changelog in `catalog.json` ergänzen.
2. Installierbares ZIP bauen und auf GitHub Releases veröffentlichen:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Release-Notizen"
   ```
3. `catalog.json` + Code-Änderungen auf `main` pushen.

</details>

---

## Lizenz

Alle Themes und Plugins in diesem Repository stehen unter der **GNU General Public License v2.0 oder neuer (GPLv2+)** — kostenlos für private und kommerzielle WordPress-Websites.

Entwickelt von **[Gawao.com](https://gawao.com/de/)** · Weitere kostenlose WordPress-Tools unter **[gawao.com/de/kostenlos/](https://gawao.com/de/kostenlos/)**.
