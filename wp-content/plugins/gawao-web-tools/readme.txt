=== Gawao Web Tools ===
Contributors: tonklait
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat, 100% client-side interactive web tools (Global DNS Checker, Local PDF Toolkit, ID/PDF Watermark & E-Sign, Hardware/AI/NAS/CSV calculators), automatic 4-source 24/7 global CVE & Day-0 Exploit radar, and Gawao Suite-managed tools directory hub across 6 languages (TH, EN, VI, DE, FR, ZH).

== Changelog ==

= 2.0.1 - 2026-12-18 (18 ธันวาคม 2569) =
* Fixed cross-language post title leak, placeholder `Gawao Security Advisory` vendor label, and false `KEV / CVSS 9.8` badges on the Critical CVE & Patch Radar (`includes/class-gwt-cve-radar.php`):
  * Unmatched CVEs referenced in recent Gawao security articles (last 30 days, e.g. `CVE-2026-128988` scored under CVSS v4.0 `9.2` by `security@php.net`) are now verified directly against NIST NVD v2.0 (`?cveId=...`) to populate authentic vendor/product names (`PHP`), official English CVE summaries, real CVSS v3/v4 scores, real CISA KEV status, and official vendor advisory links instead of injecting raw Chinese/Thai post titles across other language editions.
  * Restricted `Read Gawao Guide` links and per-language guide counters strictly to articles in the reader's active language (preventing cross-language internal link leaks), improved NVD product extraction (`Node.js 26`, CPE/CNA resolution), and bumped cache `engine_ver` to `3` with instant read-time sanitization of legacy synthetic entries.

= 2.0.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Upgraded Global Automatic CVE Radar to a 4-Source Day-0 Exploit Detection Engine (`includes/class-gwt-cve-radar.php`, `includes/class-gwt-admin.php`, `assets/css/gwt-core.css`):
  * Added `Openwall oss-security` (`seclists.org/rss/oss-sec.rss`) enriched with `Red Hat Security Data API` CVSS v3 scores so high-impact Linux Kernel Local Privilege Escalation (LPE) / ROOT & Container Escape advisories (e.g. `CVE-2026-145930 "Dirty Wrap"`, CVSS 7.8) are detected on Day 0 even while NIST NVD is still `Received` / unscored.
  * Added `GitHub Reviewed Critical Security Advisories` (`api.github.com/advisories`, CVSS v3 & v4 + `first_patched_version` badges) for Day-0 Cloud, DevOps, Container, and Web Framework vulnerabilities.
  * Added dedicated `Day-0 / Public Exploit` filter tab, `High CVSS` & `Day-0 / Exploit` risk badges, patched version indicators, and automatic background cache upgrade from v1.x caches.

= 1.9.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Enhanced Critical CVE & Patch Radar UX/UI across all 6 languages (`includes/class-gwt-cve-radar.php`, `assets/js/gwt-core.js`, `assets/css/gwt-core.css`):
  * Added 4 interactive Executive KPI Stats Cards (`Tracked Critical Advisories + 7-Day New`, `Actively Exploited CISA KEV + % Share`, `Critical CVSS 9.0+ + Peak Score`, and `Most Targeted Platform + Ransomware Count`) that double as 1-click quick-filters.
  * Added 0-ms Client-Side Table Pagination (`10 / 15 / 25 / 50` rows per page, numbered page navigation, and empty-state reset) fully synchronized with category filter tabs, KPI cards, and instant search while preserving 100% HTML SEO crawlability.

= 1.8.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Added 3 High-Intent Client-Side Web Tools across all 6 Polylang languages (bringing total catalog to 15 tools & live radars):
  1. `Global DNS Propagation Checker & Email Security Audit` (`[gawao_tool id="dns-propagation-checker"]`): Queries 20 global cities via hybrid Globalping physical probes + Google/Cloudflare DoH + automatic WP REST fallback (`/wp-json/gawao-wt/v1/dns-check`), renders a live interactive SVG World Map, and provides a 1-click SPF, DMARC, MX, CAA, and DNSSEC diagnostic audit.
  2. `Local PDF Toolkit` (`[gawao_tool id="pdf-toolkit"]`): 100% client-side zero-upload PDF & image merger, visual thumbnail page splitter/rotator, 300-DPI PDF-to-image converter, scanned PDF compressor, and lossless metadata scrubber powered by locally bundled `pdf-lib` & `PDF.js` (0 KB loaded on non-PDF pages).
  3. `PDF & ID Card Watermark + E-Sign Studio` (`[gawao_tool id="pdf-watermark-sign"]`): Dual parallel anti-tamper crossed verification watermarks ("สำเนาถูกต้อง") with native HarfBuzz `<canvas>` shaping (zero floating Thai vowels), automatic date stamp, and interactive drag-and-drop e-signature pad for both PDFs and ID scans.

= 1.7.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Added Automatic 24/7 Global CVE & Patch Radar Engine (`includes/class-gwt-cve-radar.php`):
  * Automatically polls official US CISA Known Exploited Vulnerabilities (KEV) and NIST NVD REST API v2.0 (Critical CVSS 9.0–10.0) in the background via WP-Cron (configurable every 3, 6, 12, or 24 hours) with zero API keys required and zero frontend page-load latency.
  * Automatically scans published Gawao.com articles across all 6 languages for matching `CVE-YYYY-NNNN` IDs to create instant internal cross-links (`อ่านบทความวิธีแก้บน Gawao →`), classifies advisories by stack (`Windows`, `Linux & Cloud`, `Network & VPN`, `Browser & Apps`), and purges Super Page Cache whenever new CVEs arrive.
  * Added dedicated `CVE Auto-Radar` management tab & 1-click AJAX `Sync Global CVEs Now` button inside `Gawao Suite -> Web Tools`.

= 1.6.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Unified Backend Admin UX/UI with Gawao Suite (`Gawao Suite -> Web Tools`) and added `Critical CVE & Sysadmin Patch Radar` and `Live AI Pricing, Quotas & Privacy Matrix` to the 12-item catalog across 6 languages.

= 1.5.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Redesigned Individual Tool Page Guide & FAQ UX/UI into a 2-column Editorial Technical Overview + interactive hairline `<details>` FAQ Accordion with automatic `FAQPage` JSON-LD Schema.

= 1.4.0 - 2026-12-17 (17 ธันวาคม 2569) =
* Added WordPress Admin Settings Page and redesigned Frontend UX/UI into a clean Editorial Utility style.
