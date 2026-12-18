=== Gawao Login Shield & 2FA ===
Contributors: gawao
Tags: security, two-factor-authentication, 2fa, hide-login, limit-login-attempts
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

4-in-1 Zero-Bloat Login Defense: Custom Login URL, IP Brute-Force Lockout, Pure-PHP RFC 6238 TOTP 2FA & Cloudflare Turnstile (100% CF Cache HIT safe).

== Description ==

**Gawao Login Shield & 2FA** replaces 4 separate login-security plugins (*WPS Hide Login*, *Limit Login Attempts Reloaded*, *Two-Factor Authenticator*, and *Cloudflare Turnstile Login*) in a single ultra-lightweight, zero-bloat defense module engineered specifically for high-performance WordPress sites behind Cloudflare Edge Caching.

### Why Gawao Login Shield & 2FA?

* **100% `CF-Cache-Status: HIT` Safe:** Sets **zero guest cookies** and enqueues **0 bytes** of CSS or JavaScript on public frontend pages.
* **Custom Login Slug (`WPS Hide Login` Replacement):** Move `/wp-login.php` to your own `[a-z0-9-]+` portal slug while returning a clean `404 Not Found` (or homepage redirect) when unauthenticated bots probe `/wp-login.php` or `/wp-admin` directly. Seamlessly preserves `?action=logout`, `?action=lostpassword`, `?action=rp`, and `?action=postpass`.
* **IP Brute-Force Lockout & 30-Day Activity Log:** Blocks credential-stuffing bots before expensive bcrypt/Argon2 password hashing executes. Includes instant lockout trap for non-existent `admin` probes, IPv4/IPv6 + CIDR IP Allowlist, opt-in Cloudflare `CF-Connecting-IP` support, 1-click **Unlock IP**, and automatic 30-day database log pruning.
* **Pure-PHP RFC 6238 TOTP 2FA + 10 Hashed Backup Codes:** Zero external libraries and **zero external QR image APIs**! Generates scannable ISO/IEC 18004 inline `<svg>` QR codes 100% locally in PHP (your TOTP secret never leaves your server!), enforces time-slice replay-attack protection, stores 10 single-use 8-character recovery codes hashed via `wp_hash_password()`, and uses an ephemeral 2-step login challenge screen without persistent guest cookies.
* **Optional Cloudflare Turnstile & Instant Telegram Push Alerts:** Add friction-free Cloudflare Turnstile bot checks on Login & Lost Password screens (with fail-open protection on network timeouts), plus instant Telegram Bot & Email alerts on Administrator logins and IP lockouts.
* **1-Click Legacy Migration:** Non-destructively import settings from *WPS Hide Login* (`whl_page`) and *Limit Login Attempts Reloaded* (`limit_login_*`) in one click.
* **Bilingual EN / TH Admin & Login Interface:** Automatically adapts to English or Thai based on `get_user_locale()`.

== External services ==

By default, **Gawao Login Shield & 2FA makes zero outbound connections to third-party services** (even 2FA QR codes are generated 100% locally in pure PHP as inline SVG). The following two external services are **strictly opt-in** and are contacted ONLY if the site administrator explicitly enables them and enters their own API keys:

1. **Cloudflare Turnstile (Optional Bot Verification)**
   * **What it is used for:** Protects the WordPress Login (`wp-login.php`) and Lost Password forms against automated credential-stuffing bots without CAPTCHA puzzles.
   * **When & what data is sent:** Only when the administrator enables Cloudflare Turnstile and configures a Site Key and Secret Key. When a user views `wp-login.php`, their browser loads the Turnstile widget script from `https://challenges.cloudflare.com/turnstile/v0/api.js`. When the login or lost-password form is submitted, the server sends the single-use `cf-turnstile-response` verification token and your Secret Key to `https://challenges.cloudflare.com/turnstile/v0/siteverify`. Zero scripts are loaded on public frontend pages.
   * **Provider Policies:** [Cloudflare Terms of Use](https://www.cloudflare.com/website-terms/) | [Cloudflare Privacy Policy](https://www.cloudflare.com/privacypolicy/)

2. **Telegram Bot API (Optional Security Push Alerts)**
   * **What it is used for:** Sends real-time push notifications to the site administrator's own Telegram chat or group when an Administrator logs in or when an attacker IP is locked out.
   * **When & what data is sent:** Only when the administrator enables Telegram Alerts, enters their own `@BotFather` Bot Token and Chat ID (or clicks "Send Test Telegram Alert"). Sends the site hostname, event type, username, client IP address, truncated browser User-Agent, and timestamp via HTTPS POST to `https://api.telegram.org/bot<token>/sendMessage`.
   * **Provider Policies:** [Telegram Terms of Service](https://telegram.org/tos) | [Telegram Privacy Policy](https://telegram.org/privacy)

== Installation ==

1. Upload the `gawao-login-shield` folder to `/wp-content/plugins/`.
2. Activate **Gawao Login Shield & 2FA** through the **Plugins** menu in WordPress.
3. Open **Gawao → Login Shield** (or **Settings → Login Shield**) to configure your Custom Login URL, Brute-Force Lockout thresholds, Turnstile keys, or Telegram Alerts.
4. Go to **Users → Profile** to scan your local SVG QR code with Google Authenticator, Microsoft Authenticator, Apple Passwords, 1Password, or Bitwarden, and download your 10 single-use backup codes.

== Frequently Asked Questions ==

= What if I lose my phone and my 10 backup recovery codes? =

Add the emergency recovery constant to your `wp-config.php` via SFTP or your hosting File Manager:

`define( 'GAWAO_LOGIN_SHIELD_BYPASS', true );`

This immediately bypasses the Custom Login URL, IP Brute-Force Lockout, Cloudflare Turnstile, and 2FA challenge so you can sign in at `/wp-login.php`, reset your 2FA device in **Users → Profile**, and then remove the line from `wp-config.php`.

= Will this plugin break Cloudflare Full-Page Edge Caching (`CF-Cache-Status: HIT`)? =

Never. Gawao Login Shield & 2FA sets zero PHP sessions, zero guest cookies, and adds 0 bytes of CSS/JS to public frontend pages.

== Changelog ==

= 1.0.0 - 2026-12-18 =
* Initial release of Gawao Login Shield & 2FA:
  * Custom Login URL (`WPS Hide Login` replacement) with reserved-slug guard and full query-string preservation.
  * IP Brute-Force Lockout & 30-day auto-pruning `gawao_login_logs` security event log with IPv4/IPv6 CIDR allowlist and 1-Click Unlock IP.
  * Pure-PHP RFC 6238 TOTP Two-Factor Authentication with local ISO/IEC 18004 inline SVG QR generator, time-slice replay protection, 10 hashed single-use backup codes, and 2-step ephemeral login challenge.
  * Optional Cloudflare Turnstile integration (with fail-open timeout protection) and Instant Telegram Bot / Email alerts.
  * Non-destructive 1-Click Migration from WPS Hide Login and Limit Login Attempts Reloaded.
