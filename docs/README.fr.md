# Gawao — Suite de Thèmes et Extensions WordPress

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/fr/)

**Langues :** [English](../README.md) · [ไทย](README.th.md) · [Tiếng Việt](README.vi.md) · [Deutsch](README.de.md) · **Français** · [中文](README.zh.md)

Dépôt open-source officiel de la **Gawao WordPress Suite** par **[gawao.com](https://gawao.com/fr/)** — des thèmes et extensions WordPress rapides, légers, sans dépendance CDN externe et dotés de mises à jour natives en 1 clic directement depuis `wp-admin`.

> 🚀 **Démo Live en Production :** **[https://gawao.com/fr/](https://gawao.com/fr/)** (ainsi que **[https://gawao.com/](https://gawao.com/fr/)**) tourne en production avec le **Thème Gawao (`v1.2.11`)** de ce dépôt en 6 langues. Visitez le site pour tester en conditions réelles la vitesse, le cache Edge Cloudflare et le Mode Clair/Sombre.

---

## Produits inclus

| Produit | Type | Version | Points forts | Docs & Démo Live | Téléchargement |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Thème | `1.2.11` | Thème actualités tech & Learning Hub 6 langues : accueil Magazine 6 zones (`1440px`), lecteur tutoriels YouTube + schéma `VideoObject`, Smart AdSense, Gawao Security Lite, Mode Sombre & Polylang | [Démo Live](https://gawao.com/fr/) · [Guide du Thème](https://gawao.com/fr/theme-wordpress-gratuit-gawao/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Extension | `1.2.1` | Suivi de l'indexation Google Search Console et du trafic 28 jours par article, détection des articles Zombie / non indexés, actions SEO en 1 clic et recommandations Gemini IA | [Guide complet (EN)](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/) · [Outils Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Extension | `1.0.1` | Audit complet Inside-Out & Outside-In : sondes Cache Cloudflare & TTFB à froid/chaud, PageSpeed Insights, nettoyage DB Autoload, sécurité (`6/6` en-têtes), sommes de contrôle Core & alertes Telegram/E-mail | [Outils WordPress Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Conseil :** Téléchargez toujours l'archive `.zip` depuis **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** ou les liens ci-dessus (et non via le bouton vert `Code → Download ZIP`) afin que WordPress installe proprement le thème ou l'extension.

---

## Captures d'écran (Screenshots)

### 1. Thème WordPress Gawao — Accueil Magazine 6 zones (Mode Clair & Mode Sombre)
*Capture en production sur [gawao.com](https://gawao.com/fr/) illustrant la grille Bento `1440px` et le Mode Sombre sans scintillement ([Lire la présentation complète du thème](https://gawao.com/fr/theme-wordpress-gratuit-gawao/)).*

![Thème WordPress Gawao — Mode Clair et Mode Sombre](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Statut d'indexation Google, Articles Zombie & Trafic GSC 28 jours
*Repérez les URL non indexées, les articles sans trafic (Zombie) et les opportunités de CTR avec inspection GSC en 1 clic et conseils Gemini IA ([Consulter le guide de configuration](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/)).*

![Tableau de bord Gawao SEO Content Audit](screenshots/gawao-content-audit-fr.webp)

### 3. Gawao Site Auditor — Sondes TTFB Cloudflare, Durcissement Sécurité & Nettoyage Base de Données
*Score de santé 0–100 sur 4 piliers vérifiant le cache `CF=HIT`, les fuites de cookies, les 6 en-têtes de sécurité, l'Autoload SQL et les alertes Telegram ([Découvrir tous nos outils gratuits](https://gawao.com/fr/gratuit/)).*

![Vue d'ensemble et sécurité Gawao Site Auditor](screenshots/gawao-site-auditor-overview-fr.webp)

![Sondes TTFB Cloudflare et nettoyage DB Gawao Site Auditor](screenshots/gawao-site-auditor-ttfb-fr.webp)

---

## Clés API & Confidentialité des Données (100 % Auto-Hébergé & Zéro Télémétrie)

Tous les produits de la **Gawao Suite** respectent le principe **100 % Self-Hosted & Zéro Télémétrie** :

- **Aucun serveur intermédiaire :** Vos clés API, jetons OAuth et identifiants JSON Google Service Account sont stockés **uniquement dans votre propre base de données WordPress** (`wp_options`). Les requêtes partent **directement** de votre serveur vers les API officielles de Google, Cloudflare et Telegram — jamais via `gawao.com`.
- **Zéro surcharge en front-end :** Les deux extensions d'audit ne s'exécutent que dans `is_admin()`, `WP-Cron` ou `WP-CLI` (`0 octet` de CSS/JS ajouté pour vos visiteurs).

| Produit | Fonctionne immédiatement (Sans clé API) | Intégrations API gratuites optionnelles (BYOK) |
|---|---|---|
| **Gawao Theme** | ✅ Accueil Magazine 6 zones, Mode Sombre, lecteur YouTube léger, Sommaire auto, Smart AdSense, Avatar/Réseaux auteur & Gawao Security Lite (Anti-force brute + 2FA TOTP) | *Optionnel :* Clés Cloudflare Turnstile (anti-bot gratuit) & Jeton Bot Telegram (alertes connexion) |
| **Gawao Site Auditor** | ✅ Sondes TTFB & `CF-Cache-Status`, audit `6/6` en-têtes sécurité, intégrité Core WP, analyse statique du code, nettoyage Autoload/Révisions, suivi `error_log`, alertes E-mail & export Markdown IA | *Optionnel :* Clé API Google PageSpeed Insights (gratuite) & Jeton Bot Telegram |
| **Gawao SEO Content Audit** | ✅ Inventaire des articles, détection de contenu court & actions SEO en 1 clic (`Noindex`, `Brouillon`, raccourci GSC) | *Requis pour la synchro GSC :* JSON Google Cloud Service Account (gratuit) pour le trafic 28 j & Indexing API<br>*Optionnel :* Clé API Google Gemini (offre gratuite Google AI Studio) |

---

## Installation

### Thème WordPress (`Gawao`)
1. Téléchargez [`gawao-v1.2.11.zip`](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) depuis [Releases](https://github.com/BukHUM/gawao/releases).
2. Dans l'administration WordPress, ouvrez **Apparence → Thèmes → Ajouter → Téléverser un thème**.
3. Importez le `.zip`, cliquez sur **Installer maintenant**, puis sur **Activer**.

### Extensions WordPress (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Téléchargez le fichier `.zip` de l'extension depuis [Releases](https://github.com/BukHUM/gawao/releases).
2. Allez dans **Extensions → Ajouter → Téléverser une extension**, importez le `.zip` et activez-le.

---

## Mises à jour automatiques depuis GitHub

Chaque thème et extension intègre un module de mise à jour léger ([`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)) relié à [`catalog.json`](../catalog.json) permettant la mise à jour en 1 clic depuis **Tableau de bord → Mises à jour**.

---

<details>
<summary><strong>Structure du dépôt &amp; Flux de publication pour les mainteneurs (Cliquer pour développer)</strong></summary>

### Publication d'une nouvelle version (Mainteneurs uniquement)

1. Incrémentez l'en-tête `Version:` dans `style.css` ou le fichier principal de l'extension et mettez à jour `catalog.json`.
2. Générez l'archive `.zip` et publiez la version sur GitHub Releases :
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Notes de version"
   ```
3. Poussez `catalog.json` et le code sur la branche `main`.

</details>

---

## Licence

Distribué sous licence **GNU General Public License v2.0 ou ultérieure (GPLv2+)** — gratuit pour les sites personnels et commerciaux.

Conçu par **[Gawao.com](https://gawao.com/fr/)** · Retrouvez tous nos outils gratuits sur **[gawao.com/fr/gratuit/](https://gawao.com/fr/gratuit/)**.
