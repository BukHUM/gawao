# Gawao — Bộ Theme & Plugin WordPress Miễn Phí

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/vi/)

**Ngôn ngữ:** [English](../README.md) · [ไทย](README.th.md) · **Tiếng Việt** · [Deutsch](README.de.md) · [Français](README.fr.md) · [中文](README.zh.md)

Kho mã nguồn mở chính thức của **Gawao WordPress Suite** từ **[gawao.com](https://gawao.com/vi/)** — tập hợp các theme và plugin WordPress nhẹ, nhanh, không phụ thuộc CDN bên ngoài và hỗ trợ cập nhật 1 chạm trực tiếp ngay trong trang quản trị WordPress.

> 🚀 **Live Theme Demo thực tế:** Trang chủ **[https://gawao.com/vi/](https://gawao.com/vi/)** (cùng bản gốc **[https://gawao.com/](https://gawao.com/vi/)**) đang vận hành trực tiếp bằng chính **Gawao Theme (`v1.2.11`)** trong kho này trên 6 ngôn ngữ. Bạn có thể truy cập ngay để kiểm chứng tốc độ tải trang, Cloudflare Edge Cache và chế độ Sáng/Tối (Light/Dark Mode).

---

## Danh sách sản phẩm

| Sản phẩm | Loại | Phiên bản | Tính năng nổi bật | Tài liệu & Demo | Tải xuống |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Theme | `1.2.11` | Theme tin tức công nghệ & Learning Hub 6 ngôn ngữ: trang chủ Magazine 6 khu vực (`1440px`), trình phát video hướng dẫn YouTube + `VideoObject` Schema, Smart AdSense, Gawao Security Lite, Dark Mode & Polylang | [Live Demo](https://gawao.com/vi/) · [Hướng dẫn Theme](https://gawao.com/vi/tai-mien-phi-gawao-wordpress-theme/) | [Tải ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.1` | Theo dõi trạng thái Google Index & lưu lượng 28 ngày từ Search Console cho từng bài viết, lọc bài Zombie / chưa index, thao tác SEO 1 chạm và gợi ý tối ưu CTR bằng Gemini AI | [Hướng dẫn chi tiết](https://gawao.com/vi/tai-mien-phi-gawao-seo-content-audit-wordpress-plugin/) | [Tải ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.1` | Kiểm tra toàn diện sức khỏe website: đo Cloudflare Cache & Cold/Warm TTFB, PageSpeed Insights, dọn dẹp DB Autoload, Security Hardening (`6/6`), kiểm tra Core Checksums và cảnh báo qua Telegram/Email | [Kho công cụ miễn phí](https://gawao.com/vi/mien-phi/) | [Tải ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Lưu ý:** Luôn tải tệp `.zip` từ mục **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** hoặc liên kết tải ở bảng trên (không dùng nút xanh `Code → Download ZIP`) để WordPress cài đặt đúng cấu trúc thư mục.

---

## Ảnh chụp giao diện thực tế (Screenshots)

### 1. Gawao WordPress Theme — Giao diện Magazine 6 khu vực (Chế độ Sáng & Tối)
*Ảnh chụp thực tế từ [gawao.com](https://gawao.com/vi/) với lưới Bento Hero `1440px` và Dark Mode mượt không nhấp nháy ([Xem bài giới thiệu & hướng dẫn Theme](https://gawao.com/vi/tai-mien-phi-gawao-wordpress-theme/)).*

![Gawao WordPress Theme — Light Mode & Dark Mode](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — Kiểm tra Google Index, Bài viết Zombie & Lưu lượng GSC 28 ngày
*Phát hiện nhanh bài chưa được lập chỉ mục, bài viết Zombie 0 lượt nhấp và cơ hội tăng CTR cùng gợi ý từ Gemini AI ([Đọc hướng dẫn cài đặt đầy đủ](https://gawao.com/vi/tai-mien-phi-gawao-seo-content-audit-wordpress-plugin/)).*

![Bảng điều khiển Gawao SEO Content Audit](screenshots/gawao-content-audit-vi.webp)

### 3. Gawao Site Auditor — Kiểm tra Cloudflare TTFB, Tăng cường bảo mật & Dọn dẹp DB
*Chấm điểm sức khỏe 0–100 trên 4 trụ cột, phát hiện rò rỉ cookie gây `CF=BYPASS`, kiểm tra 6 header bảo mật, dọn Autoload/Revisions an toàn và gửi cảnh báo Telegram hàng ngày ([Xem tất cả công cụ miễn phí](https://gawao.com/vi/mien-phi/)).*

![Tổng quan điểm sức khỏe & bảo mật của Gawao Site Auditor](screenshots/gawao-site-auditor-overview-vi.webp)

![Đo TTFB Cloudflare & dọn dẹp cơ sở dữ liệu trong Gawao Site Auditor](screenshots/gawao-site-auditor-ttfb-vi.webp)

---

## Yêu cầu API & Quyền riêng tư dữ liệu (100% Self-Hosted & Zero Telemetry)

Mọi theme và plugin trong **Gawao Suite** tuân thủ nguyên tắc **100% Self-Hosted & Không thu thập dữ liệu (Zero Telemetry)**:

- **Không qua máy chủ trung gian:** Toàn bộ API Key, OAuth Token và tệp JSON Google Service Account chỉ được lưu **trong cơ sở dữ liệu WordPress của riêng bạn** (`wp_options`) và kết nối **trực tiếp** từ máy chủ của bạn tới Google, Cloudflare và Telegram — hoàn toàn không đi qua `gawao.com` hay bất kỳ máy chủ trung gian nào.
- **Không làm chậm giao diện người đọc:** Cả hai plugin kiểm tra chỉ nạp mã trong `is_admin()`, `WP-Cron` hoặc `WP-CLI`, thêm **0 byte CSS/JS** vào trang công khai.

| Sản phẩm | Dùng ngay sau khi cài (Không cần API Key) | Tích hợp API miễn phí tùy chọn (BYOK) |
|---|---|---|
| **Gawao Theme** | ✅ Trang chủ Magazine 6 khu vực, Dark Mode, trình phát YouTube nhẹ, Mục lục tự động, Smart AdSense, Avatar/Social tác giả & Gawao Security Lite (Khóa đăng nhập sai + TOTP 2FA) | *Tùy chọn:* Cloudflare Turnstile Key (chống bot miễn phí) & Telegram Bot Token (cảnh báo đăng nhập) |
| **Gawao Site Auditor** | ✅ Đo Cold/Warm TTFB & `CF-Cache-Status`, kiểm tra `6/6` Security Headers, Core Checksums, quét mã nguồn theme/plugin, dọn DB Autoload/Revisions, theo dõi PHP Error Log, cảnh báo Email & xuất báo cáo `.md` | *Tùy chọn:* Google PageSpeed Insights API Key (miễn phí, tăng hạn mức PSI) & Telegram Bot Token |
| **Gawao SEO Content Audit** | ✅ Thống kê toàn bộ bài viết, phát hiện bài nội dung mỏng & thao tác SEO 1 chạm (`Noindex`, `Draft`, mở nhanh GSC Inspect) | *Cần khi đồng bộ GSC:* Google Cloud Service Account JSON (miễn phí) cho dữ liệu 28 ngày & Indexing API<br>*Tùy chọn:* Google Gemini API Key (gói miễn phí từ Google AI Studio) để nhận gợi ý AI |

---

## Hướng dẫn cài đặt

### Theme WordPress (`Gawao`)
1. Tải [`gawao-v1.2.11.zip`](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.11/gawao-v1.2.11.zip) từ [Releases](https://github.com/BukHUM/gawao/releases).
2. Trong quản trị WordPress, vào **Giao diện (Appearance) → Giao diện (Themes) → Thêm mới → Tải giao diện lên**.
3. Tải tệp `.zip` lên, nhấn **Cài đặt** và **Kích hoạt**.

### Plugin WordPress (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. Tải tệp `.zip` của plugin từ [Releases](https://github.com/BukHUM/gawao/releases).
2. Trong quản trị WordPress, vào **Plugin → Cài mới → Tải plugin lên**.
3. Tải tệp `.zip` lên, nhấn **Cài đặt** và **Kích hoạt**.

---

## Cập nhật tự động từ GitHub

Mọi theme và plugin trong bộ này đều tích hợp sẵn trình cập nhật gọn nhẹ ([`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)) đọc từ [`catalog.json`](../catalog.json):

1. WordPress tự động kiểm tra phiên bản mới từ `catalog.json` (lưu cache 12 giờ, hoặc kiểm tra ngay tại **Dashboard → Updates → Check Again**).
2. Khi có bản phát hành mới trên **GitHub Releases**, thông báo cập nhật sẽ hiển thị ngay trong **Updates**, **Themes** và **Plugins**.
3. Nhấn **Update Now** để cập nhật trực tiếp từ `wp-admin`.

---

<details>
<summary><strong>Cấu trúc thư mục &amp; Quy trình phát hành dành cho Maintainer (Nhấn để mở)</strong></summary>

### Quy trình đóng gói bản phát hành mới (Chỉ dành cho nhà phát triển)

1. Tăng số `Version:` trong `style.css` hoặc tệp `.php` chính của plugin và cập nhật lịch sử thay đổi trong `catalog.json`.
2. Chạy script PowerShell để đóng gói `.zip` và tạo GitHub Release:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Ghi chú phát hành"
   ```
3. Commit và push `catalog.json` lên nhánh `main` để các trang WordPress nhận thông báo cập nhật tự động.

</details>

---

## Giấy phép

Toàn bộ theme và plugin trong kho này được phát hành theo giấy phép **GNU General Public License v2.0 or later (GPLv2+)** — miễn phí cho cả website cá nhân và thương mại.

Phát triển bởi **[Gawao.com](https://gawao.com/vi/)** · Khám phá thêm công cụ WordPress miễn phí tại **[gawao.com/vi/mien-phi/](https://gawao.com/vi/mien-phi/)**.
