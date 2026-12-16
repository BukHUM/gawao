# Gawao — WordPress 佈景主題與外掛套件

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**語言：** [English](../README.md) | [ไทย](README.th.md) | [Tiếng Việt](README.vi.md) | [Deutsch](README.de.md) | [Français](README.fr.md) | **繁體中文**

由 [gawao.com](https://gawao.com) 打造的 **Gawao WordPress Suite** 官方開源專案 — 專為部落格與內容網站設計的輕量、高速、零外部 CDN 依賴 WordPress 佈景主題與外掛，並支援於 WordPress 後台直接一鍵更新。

---

## 套件清單

| 產品名稱 | 類型 | 版本 | 核心特色 | 下載 |
|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | 佈景主題 | `1.2.11` | 支援 6 語系的科技新聞與學習中心佈景主題：6 區雜誌首頁、YouTube 教學影片系統、Smart AdSense、Gawao Security Lite、深色模式與 Polylang 支援 | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | 外掛 | `1.2.1` | 追蹤每篇文章的 Google Search Console 索引狀態與 28 天搜尋流量、找出未索引文章、一鍵執行 SEO 操作並取得 Gemini AI 優化建議 | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | 外掛 | `1.0.1` | 網站內外全面檢測：Cloudflare 快取/TTFB、PageSpeed Insights、資料庫 Autoload 清理、安全性強化、核心檔案校驗與 Telegram/Email 通知 | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **提示：** 請務必從 **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** 下載 `.zip` 安裝檔（不要點選綠色 `Code → Download ZIP`），才能直接於 WordPress 後台順利安裝。

---

## 安裝方式

### WordPress 佈景主題（`Gawao`）
1. 前往 [Releases](https://github.com/BukHUM/gawao/releases) 下載 `gawao.zip`。
2. 進入 WordPress 後台 → **外觀 → 佈景主題 → 新增佈景主題 → 上傳佈景主題**。
3. 上傳 `gawao.zip`，點選 **立即安裝** 後 **啟用**。

### WordPress 外掛（`Gawao SEO Content Audit` / `Gawao Site Auditor`）
1. 前往 [Releases](https://github.com/BukHUM/gawao/releases) 下載對應外掛的 `.zip`。
2. 進入 WordPress 後台 → **外掛 → 安裝外掛 → 上傳外掛**。
3. 上傳 `.zip`，點選 **立即安裝** 後 **啟用**。

---

## 透過 GitHub 自動更新

本套件的所有佈景主題與外掛皆內建輕量更新模組（[`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)），並連線至 [`catalog.json`](../catalog.json)：

1. WordPress 會自動檢查 `catalog.json`（透過 Transient 快取 12 小時，亦可於 **控制台 → 更新 → 再次檢查** 立即刷新）。
2. 當 **GitHub Releases** 發布新版本時，後台的 **更新**、**佈景主題** 與 **外掛** 頁面會自動顯示原生更新提示。
3. 直接點擊 **立即更新** 即可完成升級。

---

## 授權條款

本專案的所有佈景主題與外掛均採用 **GNU General Public License v2.0 或更新版本（GPLv2+）** 授權，個人與商業網站皆可免費使用。

由 **[Gawao.com](https://gawao.com)** 開發維護。
