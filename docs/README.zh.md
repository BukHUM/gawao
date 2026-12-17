# Gawao — WordPress 佈景主題與外掛套件

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/)

**語言：** [English](../README.md) · [ไทย](README.th.md) · [Tiếng Việt](README.vi.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · **中文**

由 **[gawao.com](https://gawao.com/)** 打造的 **Gawao WordPress Suite** 官方開源專案 — 專為內容出版者與部落格設計的輕量、高速、零外部 CDN 依賴 WordPress 佈景主題與外掛，並支援於 WordPress 後台直接一鍵自動更新。

> 🚀 **線上實機展示（Live Theme Demo）：** 主站 **[https://gawao.com/zh/](https://gawao.com/zh/)**（以及 **[https://gawao.com/](https://gawao.com/)**) 正是直接採用本專案的 **Gawao 佈景主題（`v1.2.11`）** 正式運作，支援 6 種語系。歡迎直接點擊測試實際載入速度、Cloudflare 邊緣快取與深淺色模式體驗。

---

## 套件清單

| 產品名稱 | 類型 | 版本 | 核心特色 | 教學文件 & 線上展示 | 下載 |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | 佈景主題 | `1.2.11` | 支援 6 語系的科技新聞與學習中心佈景主題：6 區雜誌首頁（`1440px`）、YouTube 教學影片系統 + `VideoObject` 結構化資料、Smart AdSense、Gawao Security Lite、深色模式與 Polylang 支援 | [線上展示](https://gawao.com/zh/) · [主題完整教學](https://gawao.com/zh/gawao-wordpress-theme-free-download-zh/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | 外掛 | `1.2.1` | 追蹤每篇文章的 Google Search Console 索引狀態與 28 天搜尋流量、找出零流量 Zombie／未索引文章、一鍵執行 SEO 操作並取得 Gemini AI 標題與內容優化建議 | [完整設定指南 (EN)](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/) · [免費資源專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | 外掛 | `1.0.1` | 網站內外全面健檢：Cloudflare 快取與冷／熱 TTFB 實測、PageSpeed Insights、資料庫 Autoload 清理、安全性強化（`6/6` 標頭）、核心檔案校驗與 Telegram／Email 自動通知 | [免費 WordPress 工具專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **提示：** 請務必從 **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** 或上表連結下載 `.zip` 安裝檔（請勿點選綠色的 `Code → Download ZIP`），才能直接於 WordPress 後台順利安裝。

---

## 實際畫面截圖（Screenshots）

### 1. Gawao WordPress 佈景主題 — 6 區雜誌首頁（淺色與深色模式對照）
*取自 [gawao.com](https://gawao.com/zh/) 正式環境的 `1440px` Bento 首頁與零閃爍深色模式（[閱讀佈景主題介紹與安裝教學](https://gawao.com/zh/gawao-wordpress-theme-free-download-zh/)）。*

![Gawao WordPress 佈景主題 — 淺色與深色模式](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Google 索引狀態、Zombie 文章與 28 天搜尋流量表
*一眼掌握未索引網址、零點擊 Zombie 文章與低點閱率（Low-CTR）潛力文章，支援一鍵提交 GSC 與 Gemini AI 診斷建議（[查看完整設定教學](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/)）。*

![Gawao SEO Content Audit 後台儀表板](screenshots/gawao-content-audit-zh.webp)

### 3. Gawao Site Auditor — Cloudflare TTFB 實測、資安標頭強化與資料庫清理
*四大面向 0–100 健康度評分：自動檢測破壞 `CF=HIT` 快取的 Cookie、6 項核心資安標頭、Autoload 肥大選項清理與每日 Telegram 推播通知（[瀏覽所有免費工具](https://gawao.com/zh/zh-free-tools/)）。*

![Gawao Site Auditor 總覽與資安強化檢測](screenshots/gawao-site-auditor-overview-zh.webp)

![Gawao Site Auditor Cloudflare TTFB 探測與資料庫清理](screenshots/gawao-site-auditor-ttfb-zh.webp)

---

## API 需求與資料隱私承諾（100% 自架儲存 & 零遙測追蹤）

安裝非 WordPress.org 官方目錄的外掛時，資料安全至關重要。**Gawao Suite** 所有產品皆嚴格遵守 **100% Self-Hosted & Zero Telemetry** 原則：

- **絕不經過任何中繼伺服器：** 所有 API 金鑰、OAuth 權杖與 Google Service Account JSON 憑證皆**僅儲存於您自己的 WordPress 資料庫**（`wp_options`），並由您的主機**直接連線**至 Google、Cloudflare 與 Telegram 官方 API，絕不經過 `gawao.com` 或任何第三方伺服器，亦不蒐集任何使用數據。
- **前台零負擔：** 兩款後台健檢外掛僅在 `is_admin()`、`WP-Cron` 或 `WP-CLI` 環境載入，對前台訪客增加 **0 Bytes 的 CSS/JS**。

| 產品項目 | 安裝即用功能（免填 API 金鑰） | 選配免費額度 API 串接（BYOK 自帶金鑰） |
|---|---|---|
| **Gawao 佈景主題** | ✅ 6 區雜誌首頁、深色模式、輕量 YouTube 播放器、自動目錄、Smart AdSense、作者自訂頭像／社群連結與 Gawao Security Lite（防暴力破解 + TOTP 雙重驗證） | *選配：* Cloudflare Turnstile 金鑰（免費防機器人）與 Telegram Bot Token（登入安全通知） |
| **Gawao Site Auditor** | ✅ 冷／熱 TTFB 與 `CF-Cache-Status` 實測、`6/6` 資安標頭檢查、WP 核心檔案校驗、佈景主題／外掛靜態程式碼掃描、資料庫 Autoload／修訂版本一鍵清理、PHP 錯誤日誌監控、Email 通知與 AI Markdown 匯出 | *選配：* Google PageSpeed Insights API 金鑰（免費提高每日配額）與 Telegram Bot Token |
| **Gawao SEO Content Audit** | ✅ 全站文章盤點、過短內容（Thin Content）偵測與一鍵 SEO 操作（`Noindex`、`草稿`、GSC 檢查捷徑） | *同步 GSC 必備：* Google Cloud Service Account JSON（免費申請）用於同步 28 天流量與 Indexing API<br>*選配：* Google Gemini API 金鑰（Google AI Studio 免費額度）取得 AI 優化建議 |

---

## 安裝方式

### WordPress 佈景主題（`Gawao`）
1. 前往 [Releases](https://github.com/BukHUM/gawao/releases) 下載 [`gawao-v1.2.11.zip`](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip)。
2. 進入 WordPress 後台 → **外觀 → 佈景主題 → 新增佈景主題 → 上傳佈景主題**。
3. 上傳 `.zip`，點選 **立即安裝** 後 **啟用**。

### WordPress 外掛（`Gawao SEO Content Audit` / `Gawao Site Auditor`）
1. 前往 [Releases](https://github.com/BukHUM/gawao/releases) 下載對應外掛的 `.zip`。
2. 進入 WordPress 後台 → **外掛 → 安裝外掛 → 上傳外掛**，安裝後點擊 **啟用**。

---

## 透過 GitHub 自動更新

本套件的所有佈景主題與外掛皆內建輕量更新模組（[`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)），並讀取 [`catalog.json`](../catalog.json)；當 **GitHub Releases** 發布新版時，可直接於 WordPress 後台 **控制台 → 更新** 一鍵完成升級。

---

<details>
<summary><strong>專案目錄結構 &amp; 維護者發版流程（For Maintainers — 點擊展開）</strong></summary>

### 打包與發版指令（僅供維護開發者使用，一般使用者無須執行）

1. 更新 `style.css` 或外掛主檔的 `Version:` 版本號，並更新 `catalog.json` 更新日誌。
2. 執行 PowerShell 腳本自動打包 `.zip` 並發布至 GitHub Releases：
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "版本更新說明"
   ```
3. 將 `catalog.json` 與程式碼變更推送至 `main` 分支。

</details>

---

## 授權條款

本專案的所有佈景主題與外掛均採用 **GNU General Public License v2.0 或更新版本（GPLv2+）** 授權，個人與商業網站皆可免費使用。

由 **[Gawao.com](https://gawao.com/)** 開發維護 · 更多免費 WordPress 佈景主題與外掛請見 **[gawao.com/zh/zh-free-tools/](https://gawao.com/zh/zh-free-tools/)**。
