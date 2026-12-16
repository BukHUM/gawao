# Gawao — ชุดธีมและปลั๊กอิน WordPress แจกฟรี

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

**ภาษา:** [English](../README.md) | **ไทย** | [Tiếng Việt](README.vi.md) | [Deutsch](README.de.md) | [Français](README.fr.md) | [繁體中文](README.zh.md)

คลังโอเพนซอร์สอย่างเป็นทางการของ **Gawao WordPress Suite** โดย [gawao.com](https://gawao.com) — รวมธีมและปลั๊กอิน WordPress ที่เบา เร็ว โปร่งใส ไม่พึ่ง CDN ภายนอก และรองรับการกดอัปเดตตรงจากหลังบ้าน WordPress

---

## ธีมและปลั๊กอินในชุดนี้

| ชื่อสินค้า | ประเภท | เวอร์ชัน | จุดเด่น | ดาวน์โหลด |
|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | ธีม (Theme) | `1.2.10` | ธีมข่าวไอทีและ Learning Hub รองรับ 6 ภาษา: หน้าแรก 6 โซน Magazine, ระบบวิดีโอสอนใช้งาน YouTube, Smart AdSense, Gawao Security Lite, Dark Mode และ Polylang | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.2.10/gawao-v1.2.10.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | ปลั๊กอิน (Plugin) | `1.2.1` | เช็กสถานะ Index และทราฟฟิก 28 วันจาก Google Search Console รายบทความ, หาบทความไม่ติด Index, สั่งจัดการ SEO ในคลิกเดียว พร้อมคำแนะนำจาก Gemini AI | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.2.1/gawao-content-audit-v1.2.1.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | ปลั๊กอิน (Plugin) | `1.0.1` | ตรวจสุขภาพเว็บครบทั้งภายในและภายนอก: Cloudflare Cache/TTFB, PageSpeed Insights, ล้าง DB Autoload, Security Hardening, ตรวจ Core Checksums และแจ้งเตือนผ่าน Telegram/Email | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.0.1/gawao-site-auditor-v1.0.1.zip) |

> **คำแนะนำ:** ดาวน์โหลดไฟล์ `.zip` จากหน้า **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** เสมอ (อย่าใช้ปุ่มสีเขียว `Code → Download ZIP`) เพื่อให้ WordPress ติดตั้งโฟลเดอร์ธีม/ปลั๊กอินได้ทันที

---

## วิธีติดตั้ง

### ธีม WordPress (`Gawao`)
1. ดาวน์โหลด `gawao.zip` จาก [Releases](https://github.com/BukHUM/gawao/releases)
2. ไปที่หลังบ้าน WordPress → **รูปแบบเว็บ (Appearance) → ธีม (Themes) → เพิ่มธีมใหม่ → อัปโหลดธีม**
3. เลือกไฟล์ `gawao.zip` กด **ติดตั้งตอนนี้** แล้วกด **ใช้งาน (Activate)**

### ปลั๊กอิน WordPress (`Gawao SEO Content Audit` / `Gawao Site Auditor`)
1. ดาวน์โหลดไฟล์ `.zip` ของปลั๊กอินที่ต้องการจาก [Releases](https://github.com/BukHUM/gawao/releases)
2. ไปที่หลังบ้าน WordPress → **ปลั๊กอิน (Plugins) → เพิ่มปลั๊กอินใหม่ → อัปโหลดปลั๊กอิน**
3. เลือกไฟล์ `.zip` กด **ติดตั้งตอนนี้** แล้วกด **ใช้งาน (Activate)**

---

## ระบบอัปเดตอัตโนมัติจากหลังบ้าน WordPress

ธีมและปลั๊กอินทุกตัวในคลังนี้ฝังตัวอัปเดตขนาดเล็ก ([`core/gawao-updater/class-gawao-github-updater.php`](../core/gawao-updater/class-gawao-github-updater.php)) ที่เชื่อมต่อกับ [`catalog.json`](../catalog.json):

1. WordPress จะตรวจสอบเวอร์ชันล่าสุดจาก `catalog.json` อัตโนมัติ (แคชทุก 12 ชั่วโมง หรือกดเช็กทันทีได้ที่ **Dashboard → Updates → Check Again**)
2. เมื่อมีเวอร์ชันใหม่บน **GitHub Releases** จะขึ้นแจ้งเตือนในหน้า **Updates**, **Themes**, และ **Plugins** ตามปกติ
3. กดปุ่ม **Update Now** จากหลังบ้าน WordPress ได้ทันทีโดยไม่ต้องโหลดไฟล์มาอัปโหลดทับเอง

---

## สัญญาอนุญาต (License)

ธีมและปลั๊กอินทั้งหมดในคลังนี้เผยแพร่ภายใต้สัญญาอนุญาต **GNU General Public License v2.0 or later (GPLv2+)** ใช้งานได้ฟรีทั้งเว็บไซต์ส่วนตัวและเชิงพาณิชย์

พัฒนาโดย **[Gawao.com](https://gawao.com)**
