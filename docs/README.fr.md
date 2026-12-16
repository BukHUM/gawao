# Gawao — Suite de Thèmes et Extensions WordPress

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**Langues :** [English](../README.md) | [ไทย](README.th.md) | [Tiếng Việt](README.vi.md) | [Deutsch](README.de.md) | **Français** | [繁體中文](README.zh.md)

Dépôt open-source officiel de la **Gawao WordPress Suite** par [gawao.com](https://gawao.com) — des thèmes et extensions WordPress rapides, légers, sans dépendance CDN externe et avec mises à jour natives directement depuis le tableau de bord WordPress.

---

## Produits inclus

| Produit | Type | Version | Points forts | Téléchargement |
|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Thème | `1.2.10` | Thème actualités tech & Learning Hub 6 langues : accueil Magazine 6 zones, système de tutoriels vidéo YouTube, Smart AdSense, Gawao Security Lite, Mode Sombre & Polylang | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.10/gawao-v1.2.10.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Extension | `1.2.1` | Suivi de l'indexation Google Search Console et du trafic 28 jours par article, détection des pages non indexées, actions SEO en 1 clic et recommandations Gemini IA | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Extension | `1.0.1` | Audit complet du site : Cache Cloudflare/TTFB, PageSpeed Insights, nettoyage DB Autoload, durcissement sécurité, intégrité des fichiers Core et alertes Telegram/E-mail | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Conseil :** Téléchargez toujours l'archive `.zip` depuis **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** (et non via `Code → Download ZIP`) afin que WordPress installe proprement le dossier du thème ou de l'extension.

---

## Installation

### Thème WordPress (`Gawao`)
1. Téléchargez `gawao.zip` depuis [Releases](https://github.com/BukHUM/gawao/releases).
2. Dans l'administration WordPress, allez dans **Apparence → Thèmes → Ajouter → Téléverser un thème**.
3. Importez `gawao.zip`, cliquez sur **Installer maintenant**, puis sur **Activer**.

### Extensions WordPress (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Téléchargez le fichier `.zip` de l'extension depuis [Releases](https://github.com/BukHUM/gawao/releases).
2. Dans l'administration WordPress, allez dans **Extensions → Ajouter → Téléverser une extension**.
3. Importez le `.zip`, cliquez sur **Installer maintenant**, puis sur **Activer**.

---

## Mises à jour automatiques depuis GitHub

Chaque thème et extension intègre un module de mise à jour léger sans dépendance ([`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)) relié à [`catalog.json`](../catalog.json) :

1. WordPress interroge `catalog.json` (mis en cache 12 h via Transient, ou immédiatement via **Tableau de bord → Mises à jour → Vérifier à nouveau**).
2. Dès qu'une nouvelle version est publiée dans **GitHub Releases**, la notification apparaît dans **Mises à jour**, **Thèmes** et **Extensions**.
3. Cliquez sur **Mettre à jour maintenant** directement depuis `wp-admin`.

---

## Licence

Tous les thèmes et extensions de ce dépôt sont distribués sous licence **GNU General Public License v2.0 ou ultérieure (GPLv2+)** — gratuits pour un usage personnel ou commercial.

Conçu par **[Gawao.com](https://gawao.com)**.
