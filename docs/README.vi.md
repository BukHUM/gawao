# Gawao — Bộ Theme & Plugin WordPress Miễn Phí

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**Ngôn ngữ:** [English](../README.md) | [ไทย](README.th.md) | **Tiếng Việt** | [Deutsch](README.de.md) | [Français](README.fr.md) | [繁體中文](README.zh.md)

Kho mã nguồn mở chính thức của **Gawao WordPress Suite** từ [gawao.com](https://gawao.com) — tập hợp các theme và plugin WordPress nhẹ, nhanh, không phụ thuộc CDN bên ngoài và hỗ trợ cập nhật trực tiếp ngay trong trang quản trị WordPress.

---

## Danh sách sản phẩm

| Sản phẩm | Loại | Phiên bản | Tính năng nổi bật | Tải xuống |
|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | Theme | `1.2.10` | Theme tin tức công nghệ & Learning Hub 6 ngôn ngữ: trang chủ Magazine 6 khu vực, hệ thống video hướng dẫn YouTube, Smart AdSense, Gawao Security Lite, Dark Mode & Polylang | [Tải ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.10/gawao-v1.2.10.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | Plugin | `1.2.1` | Theo dõi trạng thái index & lưu lượng 28 ngày từ Google Search Console theo từng bài viết, lọc bài chưa index, thao tác SEO 1 chạm và gợi ý tối ưu bằng Gemini AI | [Tải ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | Plugin | `1.0.1` | Kiểm tra toàn diện website: Cloudflare Cache/TTFB, PageSpeed Insights, dọn dẹp DB Autoload, tăng cường bảo mật, kiểm tra Core Checksums và cảnh báo qua Telegram/Email | [Tải ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **Lưu ý:** Luôn tải tệp `.zip` từ mục **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** (không dùng nút xanh `Code → Download ZIP`) để WordPress cài đặt đúng cấu trúc thư mục.

---

## Hướng dẫn cài đặt

### Theme WordPress (`Gawao`)
1. Tải `gawao.zip` từ [Releases](https://github.com/BukHUM/gawao/releases).
2. Trong quản trị WordPress, vào **Giao diện (Appearance) → Giao diện (Themes) → Thêm mới → Tải giao diện lên**.
3. Tải `gawao.zip` lên, nhấn **Cài đặt** và **Kích hoạt**.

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

## Giấy phép

Toàn bộ theme và plugin trong kho này được phát hành theo giấy phép **GNU General Public License v2.0 or later (GPLv2+)** — miễn phí cho cả website cá nhân và thương mại.

Phát triển bởi **[Gawao.com](https://gawao.com)**.
