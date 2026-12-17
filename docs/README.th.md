# Gawao — ชุดธีมและปลั๊กอิน WordPress แจกฟรี (Gawao Suite)

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/)

**ภาษา:** [English](../README.md) · **ไทย** · [Tiếng Việt](README.vi.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [繁體中文](README.zh.md)

คลังโอเพนซอร์สอย่างเป็นทางการของ **Gawao WordPress Suite** โดย **[gawao.com](https://gawao.com/)** — รวมธีมและปลั๊กอิน WordPress ที่เบา เร็ว โปร่งใส ไม่พึ่ง CDN ภายนอก มาพร้อมเมนูกลาง **Gawao → Suite Dashboard** ให้ติดตั้งและกดอัปเดตทุกตัวจากหลังบ้าน WordPress ได้ในคลิกเดียว

> 🚀 **เว็บตัวอย่างใช้งานจริง (Live Demo):** เว็บหลัก **[https://gawao.com/](https://gawao.com/)** รันด้วยธีม **Gawao (`v1.2.11`)** และชุดปลั๊กอินในคลังนี้ครบ 6 ภาษา สามารถกดเข้าไปทดสอบความเร็วหน้าเว็บจริง, Cloudflare Edge Cache และโหมดสว่าง/มืด (Light/Dark Mode) ได้ทันที

---

## ธีมและปลั๊กอินทั้งหมดในชุด

| ชื่อสินค้า | ประเภท | เวอร์ชัน | จุดเด่น | ดาวน์โหลด |
|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | ธีม (Theme) | `1.4.01` | ธีมข่าวไอทีและ Learning Hub รองรับ 6 ภาษา: หน้าแรก 6 โซน Magazine, วิดีโอสอนใช้งาน YouTube, สารบัญลอยอัจฉริยะ, Smart AdSense, Gawao Security Lite, Dark Mode และ Polylang | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.4.01/gawao-v1.4.01.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | ปลั๊กอิน (Plugin) | `1.4.0` | เช็กสถานะ Index และทราฟฟิก 28 วันจาก Google Search Console รายบทความ, หาบทความไม่ติด Index, สั่งจัดการ SEO ในคลิกเดียว พร้อมคำแนะนำจาก Gemini AI | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.4.0/gawao-content-audit-v1.4.0.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | ปลั๊กอิน (Plugin) | `1.1.0` | ตรวจสุขภาพเว็บครบทั้งภายในและภายนอก: Cloudflare Cache/TTFB, PageSpeed Insights, ล้าง DB Autoload, Security Hardening, Core Checksums และแจ้งเตือน Telegram/Email | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.1.0/gawao-site-auditor-v1.1.0.zip) |
| **[Gawao User Avatar](../wp-content/plugins/gawao-user-avatar/)** | ปลั๊กอิน (Plugin) | `1.0.0` | ระบบรูปโปรไฟล์ WebP ในเครื่อง (0 CDN), กรอบลากซูมครอปสี่เหลี่ยม, ปิด Gravatar 100%, สร้างอวาตาร์ตัวอักษรย่อ SVG อัตโนมัติ (รองรับสระหน้าภาษาไทย) และย้ายข้อมูลจาก One User Avatar ในคลิกเดียว | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-user-avatar-v1.0.0/gawao-user-avatar-v1.0.0.zip) |
| **[Gawao Link Page](../wp-content/plugins/gawao-link-page/)** | ปลั๊กอิน (Plugin) | `1.0.0` | รวม 3 เครื่องมือในตัวเดียว: ไดเรกทอรีรวมเว็บพร้อมแคปภาพหน้าจอ WebP อัตโนมัติ, หน้า Link-in-Bio (`[gawao_bio]`), และระบบนับยอดคลิก + ลิงก์สั้น `/go/slug` พร้อมดึงข้อมูลจาก WP Links Page | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-link-page-v1.0.0/gawao-link-page-v1.0.0.zip) |
| **[Gawao Timeline](../wp-content/plugins/gawao-timeline/)** | ปลั๊กอิน (Plugin) | `1.0.0` | สร้างไทม์ไลน์ Vertical, Compact และ Horizontal Roadmap แบบไม่จำกัดชุด, ดึงบทความบล็อกมาทำไทม์ไลน์อัตโนมัติ, รองรับ Gutenberg Block, Schema JSON-LD และดึงข้อมูลจาก Cool Timeline ในคลิกเดียว | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-timeline-v1.0.0/gawao-timeline-v1.0.0.zip) |

---

## ภาพตัวอย่างหน้าใช้งานจริง (Product Screenshots)

### 1. Gawao Suite Dashboard — ศูนย์รวมปลั๊กอินและระบบติดตั้งในคลิกเดียว

![1. Gawao Suite Dashboard — ศูนย์รวมปลั๊กอินและระบบติดตั้งในคลิกเดียว](screenshots/gawao-suite-dashboard-th.webp)

### 2. ธีม Gawao — หน้าแรก 6 โซนโหมดสว่างคู่โหมดมืด (Light & Dark Mode)

![2. ธีม Gawao — หน้าแรก 6 โซนโหมดสว่างคู่โหมดมืด (Light & Dark Mode)](screenshots/gawao-theme-light-dark.webp)

### 3. Gawao SEO Content Audit — เช็กสถานะ Google Index, บทความ Zombie & ทราฟฟิก 28 วัน

![3. Gawao SEO Content Audit — เช็กสถานะ Google Index, บทความ Zombie & ทราฟฟิก 28 วัน](screenshots/gawao-content-audit-th.webp)

### 4. Gawao Site Auditor — ตรวจ Cloudflare TTFB, Security Hardening & ล้าง DB Autoload

![4. Gawao Site Auditor — ตรวจ Cloudflare TTFB, Security Hardening & ล้าง DB Autoload](screenshots/gawao-site-auditor-overview-th.webp)

### 5. Gawao User Avatar — ครอปรูปโปรไฟล์ WebP ในเครื่อง, ปิด Gravatar & อวาตาร์ตัวอักษร SVG ภาษาไทย

![5. Gawao User Avatar — ครอปรูปโปรไฟล์ WebP ในเครื่อง, ปิด Gravatar & อวาตาร์ตัวอักษร SVG ภาษาไทย](screenshots/gawao-user-avatar-th.webp)

### 6. Gawao Link Page — ไดเรกทอรีรวมเว็บพร้อมภาพ WebP, หน้า `[gawao_bio]` & สถิติคลิก `/go/`

![6. Gawao Link Page — ไดเรกทอรีรวมเว็บพร้อมภาพ WebP, หน้า `[gawao_bio]` & สถิติคลิก `/go/`](screenshots/gawao-link-page-th.webp)

### 7. Gawao Timeline — ไทม์ไลน์และ Product Roadmap ความเร็วสูงแบบไม่พึ่ง jQuery/FontAwesome

![7. Gawao Timeline — ไทม์ไลน์และ Product Roadmap ความเร็วสูงแบบไม่พึ่ง jQuery/FontAwesome](screenshots/gawao-timeline-th.webp)

---

## License

GNU General Public License v2.0 or later (**GPLv2+**) · **[Gawao.com](https://gawao.com/)** · **[Free WordPress Tools](https://gawao.com/free-tools-th/)**
