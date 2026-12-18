# Gawao — Suite de Thèmes et Extensions WordPress

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/fr/)

**Langues :** [English](../README.md) · [ไทย](README.th.md) · [Tiếng Việt](README.vi.md) · [Deutsch](README.de.md) · **Français** · [中文](README.zh.md)

Dépôt open-source officiel de la **Gawao WordPress Suite** par **[gawao.com](https://gawao.com/fr/)** — des thèmes et extensions WordPress rapides, légers, sans dépendance CDN externe, avec le tableau de bord unifié **Gawao Suite Dashboard** permettant d'installer et de mettre à jour toute la suite en 1 clic depuis `wp-admin`.

> 🚀 **Démo Live en Production :** **[https://gawao.com/fr/](https://gawao.com/fr/)** tourne en production avec le **Thème Gawao (`v1.2.11`)** et les extensions de ce dépôt en 6 langues. Visitez le site pour tester en conditions réelles la vitesse, le cache Edge Cloudflare et le Mode Clair/Sombre.

---

## Produits inclus

| Produit | Type | Version | Points forts | Docs & Démo Live | Téléchargement |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Thème | `1.3.2` | Thème actualités tech & Learning Hub 6 langues : accueil Magazine 6 zones (`1440px`), lecteur tutoriels YouTube + schéma `VideoObject`, sommaire flottant intelligent, Smart AdSense, Gawao Security Lite, Mode Sombre & Polylang | [Démo Live](https://gawao.com/fr/) · [Guide du Thème](https://gawao.com/fr/theme-wordpress-gratuit-gawao/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.3.2/gawao-v1.3.2.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Extension | `1.4.3` | Suivi de l'indexation Google Search Console et du trafic 28 jours pour les **Articles & Pages (`Posts & Pages`)**, envoi auto vers Google Indexing API, détection Zombie et recommandations Gemini IA | [Guide complet (EN)](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/) · [Outils Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.4.3/gawao-content-audit-v1.4.3.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Extension | `1.1.5` | Audit complet Inside-Out & Outside-In : sondes Cache Cloudflare & TTFB à froid/chaud, PageSpeed Insights, nettoyage DB Autoload, sécurité (`6/6` en-têtes), sommes de contrôle Core & alertes Telegram/E-mail | [Outils WordPress Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.1.5/gawao-site-auditor-v1.1.5.zip) |
| **[Gawao Web Tools](../wp-content/plugins/gawao-web-tools/)** | Extension | `2.0.1` | 15 outils Web 100 % locaux sans envoi serveur (Propagation DNS mondiale & audit SPF/DMARC, Boîte à outils PDF, Filigrane CNI & Signature PDF, Calculateurs IA/NAS) + Radar `Critical CVE` 24/7 | [Outils Web Live](https://gawao.com/fr/outils/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-web-tools-v2.0.1/gawao-web-tools-v2.0.1.zip) |
| **[Gawao User Avatar](../wp-content/plugins/gawao-user-avatar/)** | Extension | `1.0.1` | Avatars locaux WebP sans CDN, recadrage carré interactif, désactivation Gravatar RGPD en 1 clic, initiales SVG intelligentes & importateur One User Avatar | [Outils WordPress Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-user-avatar-v1.0.1/gawao-user-avatar-v1.0.1.zip) |
| **[Gawao Link Page](../wp-content/plugins/gawao-link-page/)** | Extension | `1.0.3` | 3-en-1 : Annuaire visuel de ressources, page Link-in-Bio (`[gawao_bio]`) et suivi de clics sans cookie (`/go/slug`) avec captures WebP locales | [Outils WordPress Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-link-page-v1.0.3/gawao-link-page-v1.0.3.zip) |
| **[Gawao Timeline](../wp-content/plugins/gawao-timeline/)** | Extension | `1.0.2` | Frises chronologiques verticales, compactes et horizontales ultra-légères, source dynamique d'articles (`source="posts"`), bloc Gutenberg, schéma JSON-LD & importateur Cool Timeline | [Outils WordPress Gratuits](https://gawao.com/fr/gratuit/) | [Télécharger ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-timeline-v1.0.2/gawao-timeline-v1.0.2.zip) |

> **Conseil :** Téléchargez toujours l'archive `.zip` depuis **[GitHub Releases](https://github.com/BukHUM/gawao/releases)**. Une fois une extension activée, ouvrez **Gawao Suite → Suite Dashboard** pour installer le reste de la suite en 1 clic.

---

## Captures d'écran (Screenshots)

### 1. Thème WordPress Gawao — Accueil Magazine 6 zones (Mode Clair & Mode Sombre)
*Capture en production sur [gawao.com/fr/](https://gawao.com/fr/) illustrant la grille Bento `1440px` et le Mode Sombre sans scintillement ([Lire la présentation complète du thème](https://gawao.com/fr/theme-wordpress-gratuit-gawao/)).*

![Thème WordPress Gawao — Mode Clair et Mode Sombre](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Statut d'indexation Google, URL Zombie & Trafic GSC 28 jours (Articles & Pages)
*Repérez les articles et pages non indexés, soumettez-les en 1 clic à Google Indexing API et obtenez des recommandations Gemini IA ([Consulter le guide de configuration](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/)).*

![Tableau de bord Gawao SEO Content Audit](screenshots/gawao-content-audit-fr.webp)

### 3. Gawao Site Auditor — Sondes TTFB Cloudflare, Durcissement Sécurité & Nettoyage Base de Données
*Score de santé 0–100 sur 4 piliers vérifiant le cache `CF=HIT`, les fuites de cookies, les 6 en-têtes de sécurité et les alertes Telegram ([Découvrir tous nos outils gratuits](https://gawao.com/fr/gratuit/)).*

![Vue d'ensemble et sécurité Gawao Site Auditor](screenshots/gawao-site-auditor-overview-fr.webp)

![Sondes TTFB Cloudflare et nettoyage DB Gawao Site Auditor](screenshots/gawao-site-auditor-ttfb-fr.webp)

### 4. Gawao Suite Dashboard — Tableau de bord unifié & installation en 1 clic
*Installez n'importe quelle extension Gawao pour débloquer le menu `Gawao` unifié et installer ou mettre à jour toute la suite en 1 clic.*

![4. Gawao Suite Dashboard — Tableau de bord unifié & installation en 1 clic](screenshots/gawao-suite-dashboard-fr.webp)

### 5. Gawao User Avatar — Recadrage WebP local, blocage RGPD Gravatar & initiales SVG
*Remplacez les requêtes Gravatar externes par des avatars WebP 512×512 locaux, un recadrage carré interactif et des initiales SVG automatiques.*

![5. Gawao User Avatar — Recadrage WebP local, blocage RGPD Gravatar & initiales SVG](screenshots/gawao-user-avatar-fr.webp)

### 6. Gawao Link Page — Annuaire visuel WebP, page `[gawao_bio]` & statistiques `/go/`
*Présentez vos ressources avec captures WebP locales et filtre instantané, ou hébergez votre page Link-in-Bio sans cookie tiers.*

![6. Gawao Link Page — Annuaire visuel WebP, page `[gawao_bio]` & statistiques `/go/`](screenshots/gawao-link-page-fr.webp)

### 7. Gawao Timeline — Frises chronologiques & feuilles de route ultra-légères
*Frises verticales, compactes ou horizontales en moins de 15 Ko (zéro jQuery, zéro CDN FontAwesome) avec schéma JSON-LD `ItemList`.*

![7. Gawao Timeline — Frises chronologiques & feuilles de route ultra-légères](screenshots/gawao-timeline-fr.webp)

---

## Clés API & Confidentialité des Données (100 % Auto-Hébergé & Zéro Télémétrie)

Tous les produits de la **Gawao Suite** respectent le principe **100 % Self-Hosted & Zéro Télémétrie** :

- **Aucun serveur intermédiaire :** Vos clés API, jetons OAuth et identifiants JSON Google Service Account sont stockés **uniquement dans votre propre base de données WordPress** (`wp_options`) et se connectent **directement** aux API officielles de Google, Cloudflare et Telegram — jamais via `gawao.com`.
- **Zéro surcharge en front-end :** Les extensions d'audit ne s'exécutent que dans `is_admin()`, `WP-Cron` ou `WP-CLI` (`0 octet` ajouté aux pages publiques).

| Produit | Fonctionne immédiatement (Sans clé API) | Intégrations API gratuites optionnelles (BYOK) |
|---|---|---|
| **Gawao Theme** | ✅ Accueil Magazine 6 zones, Mode Sombre, lecteur YouTube léger, Sommaire flottant, Smart AdSense, Avatar/Réseaux auteur & Gawao Security Lite (Anti-force brute + 2FA TOTP) | *Optionnel :* Clés Cloudflare Turnstile & Jeton Bot Telegram |
| **Gawao Site Auditor** | ✅ Sondes TTFB & `CF-Cache-Status`, audit `6/6` en-têtes sécurité, intégrité Core WP, analyse statique du code, nettoyage Autoload/Révisions, alertes E-mail & export Markdown IA | *Optionnel :* Clé API Google PageSpeed Insights (gratuite) & Jeton Bot Telegram |
| **Gawao SEO Content Audit** | ✅ Inventaire complet **Articles & Pages**, détection de contenu court & actions SEO en 1 clic (`Noindex`, `Brouillon`, raccourci GSC) | *Requis pour la synchro GSC :* JSON Google Cloud Service Account (gratuit) pour le trafic 28 j & Google Indexing API<br>*Optionnel :* Clé API Google Gemini (Google AI Studio) |
| **User Avatar / Link Page / Timeline** | ✅ 100 % autonome dès l'installation — aucune clé API requise | — |

---

## Installation & Mises à jour automatiques (Gawao Suite Dashboard)

1. Téléchargez une archive `.zip` depuis **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** et installez-la dans l'administration WordPress.
2. Ouvrez **Gawao Suite → Suite Dashboard** pour installer ou mettre à jour tous les autres thèmes et extensions de la suite en 1 clic (alimenté par [`catalog.json`](../catalog.json)).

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
