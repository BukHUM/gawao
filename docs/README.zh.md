# Gawao — WordPress 佈景主題與外掛套件

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/zh/)

**語言：** [English](../README.md) · [ไทย](README.th.md) · [Tiếng Việt](README.vi.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · **中文**

由 **[gawao.com](https://gawao.com/zh/)** 打造的 **Gawao WordPress Suite** 官方開源專案 — 專為內容出版者與部落格設計的輕量、高速、零外部 CDN 依賴 WordPress 佈景主題與外掛，內建整合式 **Gawao Suite Dashboard**（只需安裝任一外掛，即可於 WordPress 後台一鍵安裝與自動更新全套工具）。

> 🚀 **線上實機展示（Live Theme Demo）：** 主站 **[https://gawao.com/zh/](https://gawao.com/zh/)** 正是直接採用本專案的 **Gawao 佈景主題（`v1.2.11`）** 與套件正式運作，支援 6 種語系。歡迎直接點擊測試實際載入速度、Cloudflare 邊緣快取與深淺色模式體驗。

---

## 套件清單

| 產品名稱 | 類型 | 版本 | 核心特色 | 教學文件 & 線上展示 | 下載 |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | 佈景主題 | `1.3.2` | 支援 6 語系的科技新聞與學習中心佈景主題：6 區雜誌首頁（`1440px`）、YouTube 教學影片系統 + `VideoObject` 結構化資料、智慧浮動目錄、Smart AdSense、Gawao Security Lite、深色模式與 Polylang 支援 | [線上展示](https://gawao.com/zh/) · [主題完整教學](https://gawao.com/zh/gawao-wordpress-theme-free-download-zh/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.3.2/gawao-v1.3.2.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | 外掛 | `1.4.3` | 追蹤全站 **文章與頁面（`Posts & Pages`）** 的 Google Search Console 索引狀態與 28 天搜尋流量、自動提交 Google Indexing API、找出 Zombie 未索引內容並取得 Gemini AI 優化建議 | [完整設定指南 (EN)](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/) · [免費資源專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.4.3/gawao-content-audit-v1.4.3.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | 外掛 | `1.1.5` | 網站內外全面健檢：Cloudflare 快取與冷／熱 TTFB 實測、PageSpeed Insights、資料庫 Autoload 清理、安全性強化（`6/6` 標頭）、核心檔案校驗與 Telegram／Email 自動通知 | [免費 WordPress 工具專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.1.5/gawao-site-auditor-v1.1.5.zip) |
| **[Gawao Web Tools](../wp-content/plugins/gawao-web-tools/)** | 外掛 | `2.0.1` | 15 款 100% 本機瀏覽器運算線上工具（全球 20 國 DNS 與 SPF/DMARC 健檢、本機 PDF 工具箱、身分證防盜浮水印與簽名、AI VRAM／NAS 試算）+ 24/7 全球 `Critical CVE` 漏洞雷達 | [線上工具箱展示](https://gawao.com/zh/online-tools-tw/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-web-tools-v2.0.1/gawao-web-tools-v2.0.1.zip) |
| **[Gawao User Avatar](../wp-content/plugins/gawao-user-avatar/)** | 外掛 | `1.0.1` | 零 CDN 本機 WebP 使用者頭像、互動式 1:1 拖曳縮放裁切器、一鍵停用 Gravatar 符合 GDPR、智慧中英泰 SVG 縮寫頭像與 One User Avatar 匯入工具 | [免費 WordPress 工具專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-user-avatar-v1.0.1/gawao-user-avatar-v1.0.1.zip) |
| **[Gawao Link Page](../wp-content/plugins/gawao-link-page/)** | 外掛 | `1.0.3` | 三合一視覺化資源導覽目錄、Link-in-Bio 個人主頁（`[gawao_bio]`）與免 Cookie 短網址點擊追蹤（`/go/slug`），支援本機 WebP 截圖與 WP Links Page 匯入 | [免費 WordPress 工具專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-link-page-v1.0.3/gawao-link-page-v1.0.3.zip) |
| **[Gawao Timeline](../wp-content/plugins/gawao-timeline/)** | 外掛 | `1.0.2` | 極輕量垂直、精簡與水平路線圖時間軸，支援動態呼叫部落格文章（`source="posts"`）、Gutenberg 區塊、JSON-LD 結構化資料與 Cool Timeline 一鍵匯入 | [免費 WordPress 工具專區](https://gawao.com/zh/zh-free-tools/) | [下載 ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-timeline-v1.0.2/gawao-timeline-v1.0.2.zip) |

> **提示：** 請務必從 **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** 或上表連結下載 `.zip` 安裝檔（請勿點選綠色 `Code → Download ZIP`）。安裝任一外掛後，即可開啟後台 **Gawao Suite → Suite Dashboard** 一鍵安裝其餘工具。

---

## 實際畫面截圖（Screenshots）

### 1. Gawao WordPress 佈景主題 — 6 區雜誌首頁（淺色與深色模式對照）
*取自 [gawao.com/zh/](https://gawao.com/zh/) 正式環境的 `1440px` Bento 首頁與零閃爍深色模式（[閱讀佈景主題介紹與安裝教學](https://gawao.com/zh/gawao-wordpress-theme-free-download-zh/)）。*

![Gawao WordPress 佈景主題 — 淺色與深色模式](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Google 索引狀態、Zombie 網址與 28 天搜尋流量表（支援文章與頁面）
*一眼掌握未索引文章與頁面（Pages）、零點擊 Zombie 內容與低點閱率潛力頁面，支援自動提交 Google Indexing API 與 Gemini AI 診斷建議（[查看完整設定教學](https://gawao.com/en/free-gawao-seo-content-audit-wordpress-plugin-en/)）。*

![Gawao SEO Content Audit 後台儀表板](screenshots/gawao-content-audit-zh.webp)

### 3. Gawao Site Auditor — Cloudflare TTFB 實測、資安標頭強化與資料庫清理
*四大面向 0–100 健康度評分：自動檢測破壞 `CF=HIT` 快取的 Cookie、6 項核心資安標頭、Autoload 清理與每日 Telegram 推播通知（[瀏覽所有免費工具](https://gawao.com/zh/zh-free-tools/)）。*

![Gawao Site Auditor 總覽與資安強化檢測](screenshots/gawao-site-auditor-overview-zh.webp)

![Gawao Site Auditor Cloudflare TTFB 探測與資料庫清理](screenshots/gawao-site-auditor-ttfb-zh.webp)

### 4. Gawao Suite Dashboard — 統一管理中心與一鍵安裝系統
*只需安裝任一款 Gawao 外掛，即可於 WordPress 後台開啟統一的 `Gawao` 管理中心，一鍵安裝、啟用並自動更新整套工具。*

![4. Gawao Suite Dashboard — 統一管理中心與一鍵安裝系統](screenshots/gawao-suite-dashboard-zh.webp)

### 5. Gawao User Avatar — 本地 WebP 正方形頭像裁切、停用 Gravatar 與 SVG 文字頭像
*以本地 512×512 WebP 頭像取代外部 Gravatar 請求，內建純原生 JS 拖曳縮放裁切器與支援多語系的智慧 SVG 文字頭像。*

![5. Gawao User Avatar — 本地 WebP 正方形頭像裁切、停用 Gravatar 與 SVG 文字頭像](screenshots/gawao-user-avatar-zh.webp)

### 6. Gawao Link Page — 視覺化資源目錄、`[gawao_bio]` 個人連結頁與 `/go/` 點擊統計
*自動擷取本地 WebP 網站預覽圖並支援即時搜尋篩選，亦可在自有網域架設零 Cookie 追蹤的 Link-in-Bio 社群導流頁。*

![6. Gawao Link Page — 視覺化資源目錄、`[gawao_bio]` 個人連結頁與 `/go/` 點擊統計](screenshots/gawao-link-page-zh.webp)

### 7. Gawao Timeline — 零臃腫互動式時間軸與產品開發路線圖
*小於 15 KB（零 jQuery、零外部圖示 CDN）即可呈現垂直、精簡與水平時間軸，支援里程碑快速跳轉與 `ItemList` JSON-LD 結構化資料。*

![7. Gawao Timeline — 零臃腫互動式時間軸與產品開發路線圖](screenshots/gawao-timeline-zh.webp)

---

## API 需求與資料隱私承諾（100% 自架儲存 & 零遙測追蹤）

**Gawao Suite** 所有產品皆嚴格遵守 **100% Self-Hosted & Zero Telemetry** 原則：

- **絕不經過任何中繼伺服器：** 所有 API 金鑰、OAuth 權杖與 Google Service Account JSON 憑證皆**僅儲存於您自己的 WordPress 資料庫**（`wp_options`），並由您的主機**直接連線**至 Google、Cloudflare 與 Telegram 官方 API，絕不經過 `gawao.com`。
- **前台零負擔：** 兩款健檢外掛僅在 `is_admin()`、`WP-Cron` 或 `WP-CLI` 載入（前台訪客 `0 Bytes` 額外負擔），前台工具外掛則 100% 使用本機靜態資源且不寫入訪客 Cookie。

| 產品項目 | 安裝即用功能（免填 API 金鑰） | 選配免費額度 API 串接（BYOK 自帶金鑰） |
|---|---|---|
| **Gawao 佈景主題** | ✅ 6 區雜誌首頁、深色模式、輕量 YouTube 播放器、智慧浮動目錄、Smart AdSense、作者自訂頭像／社群連結與 Gawao Security Lite（防暴力破解 + TOTP 雙重驗證） | *選配：* Cloudflare Turnstile 金鑰與 Telegram Bot Token |
| **Gawao Site Auditor** | ✅ 冷／熱 TTFB 與 `CF-Cache-Status` 實測、`6/6` 資安標頭檢查、WP 核心檔案校驗、靜態程式碼掃描、資料庫 Autoload 清理、Email 通知與 AI Markdown 匯出 | *選配：* Google PageSpeed Insights API 金鑰（免費）與 Telegram Bot Token |
| **Gawao SEO Content Audit** | ✅ 全站 **文章與頁面（Posts & Pages）** 盤點、過短內容偵測與一鍵 SEO 操作（`Noindex`、`草稿`、GSC 檢查捷徑） | *同步 GSC 必備：* Google Cloud Service Account JSON（免費）用於同步 28 天流量與 Google Indexing API<br>*選配：* Google Gemini API 金鑰（Google AI Studio 免費額度） |
| **User Avatar / Link Page / Timeline** | ✅ 安裝後 100% 獨立運作 — 無須任何外部 API 金鑰 | — |

---

## 安裝與透過 Gawao Suite Dashboard 自動更新

1. 前往 **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** 下載任一 `.zip` 並於 WordPress 後台上傳啟用。
2. 開啟後台 **Gawao Suite → Suite Dashboard** 即可一鍵安裝或更新套件內所有其他外掛與佈景主題（自動連線至 [`catalog.json`](../catalog.json)）。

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

由 **[Gawao.com](https://gawao.com/zh/)** 開發維護 · 更多免費 WordPress 佈景主題與外掛請見 **[gawao.com/zh/zh-free-tools/](https://gawao.com/zh/zh-free-tools/)**。
