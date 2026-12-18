# Gawao — ชุดธีมและปลั๊กอิน WordPress แจกฟรี

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![Live Demo: gawao.com](https://img.shields.io/badge/Live_Demo-gawao.com-0f766e.svg)](https://gawao.com/)

**ภาษา:** [English](../README.md) · **ไทย** · [Tiếng Việt](README.vi.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [中文](README.zh.md)

คลังโอเพนซอร์สอย่างเป็นทางการของ **Gawao WordPress Suite** โดย **[gawao.com](https://gawao.com/)** — รวมธีมและปลั๊กอิน WordPress ที่เบา เร็ว โปร่งใส ไม่พึ่ง CDN ภายนอก มาพร้อม **Gawao Suite Dashboard** (ลงปลั๊กอินตัวเดียว สามารถกดติดตั้งและอัปเดตธีม/ปลั๊กอินตัวอื่นในชุดจากหลังบ้าน WordPress ได้ในคลิกเดียว)

> 🚀 **เว็บตัวอย่างใช้งานจริง (Live Theme Demo):** เว็บหลัก **[https://gawao.com/](https://gawao.com/)** รันด้วยธีม **Gawao (`v1.2.11`)** และชุดปลั๊กอินในคลังนี้แบบใช้งานจริงครบ 6 ภาษา สามารถกดเข้าไปทดสอบความเร็วหน้าเว็บจริง, Cloudflare Edge Cache และโหมดสว่าง/มืด (Light/Dark Mode) ได้ทันที

---

## ธีมและปลั๊กอินในชุดนี้

| ชื่อสินค้า | ประเภท | เวอร์ชัน | จุดเด่น | คู่มือ & เดโมจริง | ดาวน์โหลด |
|---|---|---|---|---|---|
| **[Gawao](../wp-content/themes/gawao/)** | ธีม (Theme) | `1.3.2` | ธีมข่าวไอทีและ Learning Hub รองรับ 6 ภาษา: หน้าแรก Magazine 6 โซน (`1440px`), วิดีโอสอนใช้งาน YouTube + `VideoObject` Schema, สารบัญลอยอัจฉริยะ, Smart AdSense, Gawao Security Lite, Dark Mode และ Polylang | [ดูเว็บจริง](https://gawao.com/) · [คู่มือติดตั้งธีม](https://gawao.com/free-download-gawao-wordpress-theme/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-v1.3.2/gawao-v1.3.2.zip) |
| **[Gawao SEO Content Audit](../wp-content/plugins/gawao-content-audit/)** | ปลั๊กอิน (Plugin) | `1.4.3` | เช็กสถานะ Google Index และทราฟฟิก 28 วันจาก Search Console ครบทั้ง **บทความ (`Posts`) และหน้าเพจ (`Pages`)**, ส่ง URL เข้า Google Indexing API อัตโนมัติ, คัดแยก Zombie Posts พร้อมคำแนะนำจาก Gemini AI | [อ่านคู่มือตั้งค่าฉบับเต็ม](https://gawao.com/free-gawao-seo-content-audit-wordpress-plugin/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-content-audit-v1.4.3/gawao-content-audit-v1.4.3.zip) |
| **[Gawao Site Auditor](../wp-content/plugins/gawao-site-auditor/)** | ปลั๊กอิน (Plugin) | `1.1.5` | ตรวจสุขภาพเว็บครบทั้งภายในและภายนอก: ยิงเช็ก Cloudflare Cache & TTFB จริง, PageSpeed Insights, ล้าง DB Autoload, Security Hardening (`6/6`), Core Checksums และแจ้งเตือนผ่าน Telegram/Email | [รวมธีม & ปลั๊กอินแจกฟรี](https://gawao.com/free-tools-th/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-site-auditor-v1.1.5/gawao-site-auditor-v1.1.5.zip) |
| **[Gawao Web Tools](../wp-content/plugins/gawao-web-tools/)** | ปลั๊กอิน (Plugin) | `2.0.1` | 15 เครื่องมือออนไลน์ทำในเบราว์เซอร์ 100% ไม่อัปโหลดไฟล์ (เช็ก DNS 20 ประเทศ, รวม/บีบอัด PDF, ประทับสำเนาถูกต้อง & เซ็น PDF, คำนวณ AI/NAS/สเปกจอ) + เรดาร์ช่องโหว่ `Critical CVE` อัตโนมัติ 24/7 | [ลองใช้เครื่องมือจริง](https://gawao.com/tools/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-web-tools-v2.0.1/gawao-web-tools-v2.0.1.zip) |
| **[Gawao User Avatar](../wp-content/plugins/gawao-user-avatar/)** | ปลั๊กอิน (Plugin) | `1.0.1` | ระบบรูปโปรไฟล์ WebP ในเว็บไม่ง้อ CDN, ตัวครอปจัตุรัสซูม-ลากได้, ปิด Gravatar ตาม GDPR ในคลิกเดียว, สร้างรูปตัวอักษรย่อ SVG ไทย/จีน/อังกฤษอัตโนมัติ และตัวนำเข้าจาก One User Avatar | [รวมของแจกฟรี](https://gawao.com/free-tools-th/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-user-avatar-v1.0.1/gawao-user-avatar-v1.0.1.zip) |
| **[Gawao Link Page](../wp-content/plugins/gawao-link-page/)** | ปลั๊กอิน (Plugin) | `1.0.3` | 3-in-1 สมุดรวมเว็บพร้อมภาพปก WebP, หน้า Link-in-Bio (`[gawao_bio]`) และตัวนับคลิกลิงก์สั้นไร้คุกกี้ (`/go/slug`) พร้อมตัวนำเข้าจาก WP Links Page | [รวมของแจกฟรี](https://gawao.com/free-tools-th/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-link-page-v1.0.3/gawao-link-page-v1.0.3.zip) |
| **[Gawao Timeline](../wp-content/plugins/gawao-timeline/)** | ปลั๊กอิน (Plugin) | `1.0.2` | ไทม์ไลน์แนวตั้ง กะทัดรัด และแนวนอน (Roadmap) โค้ดเบาพิเศษ, รองรับดึงโพสต์อัตโนมัติ (`source="posts"`), Gutenberg Block, JSON-LD Schema และตัวนำเข้าจาก Cool Timeline | [รวมของแจกฟรี](https://gawao.com/free-tools-th/) | [ดาวน์โหลด ZIP](https://github.com/BukHUM/gawao/releases/download/gawao-timeline-v1.0.2/gawao-timeline-v1.0.2.zip) |

> **คำแนะนำ:** ดาวน์โหลดไฟล์ `.zip` จากหน้า **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** หรือลิงก์ในตารางด้านบนเสมอ (อย่าใช้ปุ่มสีเขียว `Code → Download ZIP`) เมื่อลงปลั๊กอินตัวแรกแล้ว สามารถเปิดเมนู **Gawao Suite → Suite Dashboard** เพื่อกดติดตั้งตัวอื่นในชุดได้ในคลิกเดียว

---

## ภาพตัวอย่างหน้าใช้งานจริง (Screenshots)

### 1. ธีม Gawao — หน้าแรก 6 โซนโหมดสว่างคู่โหมดมืด (Light & Dark Mode)
*ภาพแคปหน้าบ้านจริงจาก [gawao.com](https://gawao.com/) แสดงเลย์เอาต์ Bento Hero `1440px` และโหมดมืดไร้อาการจอกระพริบ ([อ่านรายละเอียดธีมฉบับเต็ม](https://gawao.com/free-download-gawao-wordpress-theme/))*

![ธีม Gawao โหมดสว่างและโหมดมืด](screenshots/gawao-theme-light-dark.webp)

### 2. Gawao SEO Content Audit — ตารางเช็ก Google Index, Zombie URLs & ทราฟฟิก 28 วัน (รองรับทั้ง Posts & Pages)
*เห็นชัดในหน้าเดียวว่าบทความหรือหน้าเพจไหนยังไม่ติด Index ทราฟฟิกเป็นศูนย์ หรือ CTR ต่ำ พร้อมส่งเข้า Google Indexing API และขอคำแนะนำจาก Gemini AI ([อ่านคู่มือสอนผูก GSC & Gemini AI ทีละขั้น](https://gawao.com/free-gawao-seo-content-audit-wordpress-plugin/))*

![หน้าแดชบอร์ด Gawao SEO Content Audit](screenshots/gawao-content-audit-th.webp)

### 3. Gawao Site Auditor — ผลตรวจ Cloudflare TTFB, Security Hardening & ล้างขยะฐานข้อมูล
*ให้คะแนนสุขภาพเว็บ 0–100 ครบ 4 ด้าน ตรวจจับคุกกี้ที่ทำให้ `CF=BYPASS`, เช็ก Security Headers ครบ 6 ตัว, ล้าง Autoload/Revisions อย่างปลอดภัย และส่งรายงานเข้า Telegram รายวัน ([ดูเครื่องมือแจกฟรีทั้งหมด](https://gawao.com/free-tools-th/))*

![หน้าภาพรวมคะแนนสุขภาพเว็บและ Security Hardening ของ Gawao Site Auditor](screenshots/gawao-site-auditor-overview-th.webp)

![หน้าทดสอบ Cloudflare TTFB และล้างฐานข้อมูลของ Gawao Site Auditor](screenshots/gawao-site-auditor-ttfb-th.webp)

### 4. Gawao Suite Dashboard — ศูนย์รวมปลั๊กอินและระบบติดตั้งในคลิกเดียว
*ลงปลั๊กอินตัวใดก็ได้เพียง 1 ตัวเพื่อเปิดเมนูกลาง `Gawao` ใน `wp-admin` กดติดตั้ง เปิดใช้งาน และอัปเดตตัวอื่น ๆ ในชุดได้ในคลิกเดียว*

![4. Gawao Suite Dashboard — ศูนย์รวมปลั๊กอินและระบบติดตั้งในคลิกเดียว](screenshots/gawao-suite-dashboard-th.webp)

### 5. Gawao User Avatar — ครอปรูปโปรไฟล์ WebP ในเครื่อง, ปิด Gravatar & อวาตาร์ตัวอักษร SVG
*แทนที่การเรียก Gravatar ภายนอกด้วยรูปโปรไฟล์ WebP 512×512 ในเครื่อง กรอบลากซูมครอปสี่เหลี่ยม และอวาตาร์ตัวอักษรย่อ SVG ที่ตัดสระหน้าภาษาไทยถูกต้อง*

![5. Gawao User Avatar — ครอปรูปโปรไฟล์ WebP ในเครื่อง, ปิด Gravatar & อวาตาร์ตัวอักษร SVG](screenshots/gawao-user-avatar-th.webp)

### 6. Gawao Link Page — ไดเรกทอรีรวมเว็บพร้อมภาพ WebP, หน้า `[gawao_bio]` & สถิติคลิก `/go/`
*สร้างหน้ารวมเครื่องมือพร้อมแคปภาพหน้าจอ WebP อัตโนมัติและช่องค้นหากรองหมวดทันที หรือสร้างหน้า Link-in-Bio บนโดเมนตัวเองพร้อมระบบนับยอดคลิกไม่ใช้คุกกี้*

![6. Gawao Link Page — ไดเรกทอรีรวมเว็บพร้อมภาพ WebP, หน้า `[gawao_bio]` & สถิติคลิก `/go/`](screenshots/gawao-link-page-th.webp)

### 7. Gawao Timeline — ไทม์ไลน์และ Product Roadmap ความเร็วสูงแบบไม่พึ่ง jQuery/FontAwesome
*แสดงผลไทม์ไลน์ Vertical, Compact หรือ Horizontal Scroll-Snap ขนาดรวมไม่ถึง 15 KB พร้อมแถบข้ามปีด่วน ปุ่มกรองสถานะ และ `ItemList` JSON-LD Schema*

![7. Gawao Timeline — ไทม์ไลน์และ Product Roadmap ความเร็วสูงแบบไม่พึ่ง jQuery/FontAwesome](screenshots/gawao-timeline-th.webp)

---

## ความเป็นส่วนตัวของข้อมูล & การใช้ API (100% Self-Hosted & Zero Telemetry)

ทุกธีมและปลั๊กอินในชุด **Gawao Suite** ออกแบบตามหลัก **100% Self-Hosted & Zero Telemetry**:

- **ไม่ผ่านเซิร์ฟเวอร์ตัวกลาง 100%:** API Keys, OAuth Tokens และไฟล์ JSON ของ Google Service Account ทั้งหมดถูกเก็บไว้**ในฐานข้อมูล WordPress ของคุณเองเท่านั้น** (`wp_options`) และยิงเชื่อมต่อ**ตรงจากเซิร์ฟเวอร์ของคุณ**ไปยัง Google, Cloudflare และ Telegram API โดยตรง ไม่มีการส่งข้อมูลผ่าน `gawao.com` และไม่มีการเก็บสถิติการใช้งานใดๆ
- **ไม่หน่วงหน้าบ้าน (Zero Frontend Overhead):** ปลั๊กอินสายตรวจสอบ (`SEO Content Audit` & `Site Auditor`) โหลดเฉพาะหลังบ้าน (`0 Bytes` บนหน้าผู้ชม) ส่วนปลั๊กอินหน้าบ้าน (`User Avatar`, `Link Page`, `Timeline`) โหลดไฟล์จากเครื่องทั้งหมด ไม่ฝังคุกกี้ผู้ชม จึงไม่กระทบแคช `CF=HIT` ของ Cloudflare

| สินค้า / ฟีเจอร์ | ใช้งานฟรีได้ทันทีหลังติดตั้ง (ไม่ต้องใส่ API Key) | ฟีเจอร์เสริมที่นำ API Key ฟรีมาผูกเพิ่มเองได้ (BYOK) |
|---|---|---|
| **Gawao Theme** | ✅ หน้าแรก Magazine 6 โซน, Dark Mode, ตัวเล่นวิดีโอ Lite YouTube, สารบัญลอยอัจฉริยะ, Smart AdSense, รูป Avatar/Social ผู้เขียน และ Gawao Security Lite (กันเดารหัส + TOTP 2FA) | *ทางเลือกเสริม:* Cloudflare Turnstile Key (กันบอทฟรี) และ Telegram Bot Token (แจ้งเตือนล็อกอิน) |
| **Gawao Site Auditor** | ✅ ยิงทดสอบ Cold/Warm TTFB & `CF-Cache-Status`, ตรวจ Security Headers `6/6`, ตรวจ Core Checksums, สแกนโค้ดธีม/ปลั๊กอิน, ล้าง Autoload/Revisions คลิกเดียว, ดู PHP Error Log, แจ้งเตือนอีเมล และ Export รายงาน `.md` | *ทางเลือกเสริม:* Google PageSpeed Insights API Key (ฟรี เพิ่มโควตายิง PSI) และ Telegram Bot Token |
| **Gawao SEO Content Audit** | ✅ ตารางสำรวจ **Posts & Pages** ทั้งเว็บ, เช็กเนื้อหาสั้น (Thin Content) และจัดการ SEO คลิกเดียว (`Noindex`, `Draft`, ลัดเปิดตรวจใน GSC) | *ใช้เมื่อต้องการซิงก์ GSC:* Google Cloud Service Account JSON (สร้างฟรี) สำหรับดึงยอดคลิก 28 วันและส่ง URL เข้า Google Indexing API<br>*ทางเลือกเสริม:* Gemini API Key (Free Tier จาก Google AI Studio) |
| **User Avatar / Link Page / Timeline** | ✅ ใช้งานครบทุกฟีเจอร์ในตัวทันที ไม่ต้องใช้ API Key ใดๆ | — |

---

## วิธีติดตั้ง & ระบบอัปเดตอัตโนมัติ (Unified Suite Dashboard)

1. ดาวน์โหลดไฟล์ `.zip` จาก **[GitHub Releases](https://github.com/BukHUM/gawao/releases)** แล้วอัปโหลดที่ **รูปแบบเว็บ → ธีม → เพิ่มธีมใหม่** (สำหรับธีม) หรือ **ปลั๊กอิน → เพิ่มปลั๊กอินใหม่ → อัปโหลดปลั๊กอิน**
2. **เมนูรวม `Gawao → Suite Dashboard`:** เมื่อเปิดใช้งานปลั๊กอินตัวใดตัวหนึ่ง จะมีหน้ารวมให้กด **Install & Activate** ปลั๊กอินและธีมตัวอื่นในชุดได้ในคลิกเดียว
3. **อัปเดตอัตโนมัติผ่านหลังบ้าน WordPress:** เชื่อมกับ [`catalog.json`](../catalog.json) แจ้งเตือนและกด **Update Now** (หรือเปิด Auto-updates) ในหน้า **Dashboard → Updates** ได้ทันที

---

<details>
<summary><strong>โครงสร้างคลังโค้ด &amp; ขั้นตอนออกเวอร์ชันใหม่สำหรับผู้ดูแล (For Maintainers — คลิกเพื่อเปิดดู)</strong></summary>

### คำสั่งตัดเวอร์ชันใหม่ (สำหรับผู้พัฒนาเท่านั้น — ผู้ใช้ทั่วไปไม่ต้องรัน)

1. ปรับเลข `Version:` ใน `style.css` หรือไฟล์หลักของปลั๊กอิน และอัปเดตประวัติใน `catalog.json`
2. รันสคริปต์ PowerShell เพื่อซิงก์ Suite Core, แพ็กไฟล์ `.zip` และสร้าง GitHub Release:
   ```powershell
   .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "รายละเอียดการอัปเดต"
   ```
3. Commit และ Push `catalog.json` ขึ้นกิ่ง `main`

</details>

---

## สัญญาอนุญาต (License)

ธีมและปลั๊กอินทั้งหมดในคลังนี้เผยแพร่ภายใต้สัญญาอนุญาต **GNU General Public License v2.0 or later (GPLv2+)** ใช้งานได้ฟรีทั้งเว็บไซต์ส่วนตัวและเชิงพาณิชย์

พัฒนาโดย **[Gawao.com](https://gawao.com/)** · ดูรวมธีมและปลั๊กอินแจกฟรีทั้งหมดได้ที่ **[gawao.com/free-tools-th/](https://gawao.com/free-tools-th/)**
