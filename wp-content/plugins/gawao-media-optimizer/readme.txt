=== Gawao Local WebP & Media Cleaner ===
Contributors: gawao
Tags: webp, avif, image-optimization, media-cleaner, exif
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

100% local Auto-WebP/AVIF converter, EXIF/GPS privacy stripper, bulk media optimizer, and smart unused media cleaner with 1-click restore quarantine.

== Description ==

**Gawao Local WebP & Media Cleaner** converts your WordPress images to crisp WebP (or AVIF) 100% locally on your own server using PHP Imagick or GD — with **zero external cloud APIs**, **zero monthly quotas**, **zero guest cookies**, and **0 KB added to your frontend pages**.

### Key Features

* **100% Local Auto-WebP & AVIF Upload Engine:** Automatically converts newly uploaded JPEGs and PNGs directly during `wp_handle_upload` so WordPress natively generates every intermediate thumbnail (`thumbnail`, `medium`, `large`, and custom theme sizes) in WebP/AVIF.
* **EXIF / GPS Privacy Stripper with Portrait Auto-Orient:** Normalizes smartphone EXIF orientation first so portrait photos never rotate sideways, then strips GPS coordinates, camera serial numbers, and shooting timestamps.
* **Max-Dimension Upload Resizer:** Proportionally downscales oversized camera uploads (default `2560px`) without upscaling smaller images, while preserving full 8-bit PNG alpha transparency and skipping animated PNGs safely.
* **Bulk Existing Media Converter + Safe URL Rewriter:** Converts existing JPEG & PNG library attachments in smooth AJAX batches, updates `_wp_attached_file` and `_wp_attachment_metadata`, optionally rewrites `.jpg`/`.png` URLs inside `post_content` and `post_excerpt`, and tracks exact MB saved.
* **Media Library Custom Column (`WebP / Saved`):** Displays `WebP · -64% (182 KB saved)` badges or a 1-Click **Convert to WebP** button directly inside `Media → Library` (`upload.php`).
* **Smart Deep Unused Media Scanner:** Checks Featured Images (`_thumbnail_id`), WooCommerce galleries (`_product_image_gallery`), Gutenberg blocks, Classic HTML, `[gallery]` shortcodes, Elementor, ACF, Rank Math / Yoast social images, Term/User meta, Gawao Suite plugins, Site Icon, Custom Logo, and Theme Mods before flagging an attachment.
* **Safe Quarantine Vault (`1-Click Restore`):** Moves unused media files into a locked `/uploads/gawao-media-quarantine/` vault (`.htaccess Deny from all` + `index.php`) with a complete path manifest so you can verify your live site and restore any item in 1 click before permanent deletion.
* **1-Click Settings Migration:** Detects and imports quality, max-dimension, and EXIF settings from *Converter for Media* and *EWWW Image Optimizer*.
* **Bilingual Admin UI (EN / TH):** Automatically adapts to English or Thai based on your WordPress user profile locale (`get_user_locale()`).

== Installation ==

1. Upload the `gawao-media-optimizer` folder to `/wp-content/plugins/`.
2. Activate **Gawao Local WebP & Media Cleaner** through the **Plugins** screen in WordPress.
3. Open **Gawao → Media Optimizer** (or **Settings → Media Optimizer**) to configure upload optimization, bulk-convert existing media, or scan for unused attachments.

== Frequently Asked Questions ==

= Does this plugin send my images to an external cloud server? =
No. Every conversion runs 100% locally on your own server via PHP Imagick or PHP GD. No API keys, accounts, or external requests are ever used.

= Does it add scripts, styles, or cookies on the frontend? =
Zero. All hooks run strictly during media upload or inside `wp-admin`. Your visitors receive clean native `.webp` / `.avif` images with `0 KB` of extra CSS/JS and zero cookies.

= What happens if I move a file to Quarantine by mistake? =
Open the **Unused Media Cleaner & Quarantine** tab and click **1-Click Restore**. Every main file and intermediate thumbnail is moved back to its exact original `/wp-content/uploads/YYYY/MM/` path immediately with zero broken links.

= What happens if I uninstall the plugin while files are still in Quarantine? =
During plugin uninstallation, any attachments remaining in Quarantine are automatically restored to their original upload paths first so your database never points to missing files.

== Screenshots ==

1. WebP & Upload Optimizer dashboard with KPI cards, live Bulk Conversion terminal log, and upload rules.
2. Smart Unused Media Deep Scanner and Safe Quarantine Vault with 1-Click Restore.
3. System Capabilities diagnostic matrix (Imagick / GD WebP & AVIF, EXIF stripper) and 1-Click Legacy Migration.
4. Media Library (`upload.php`) `WebP / Saved` column with per-row savings badges and 1-Click Convert button.

== Changelog ==

= 1.0.0 =
* Initial release of Gawao Local WebP & Media Cleaner.
* Local PHP Imagick & GD Auto-WebP / AVIF upload converter with EXIF auto-orient & GPS stripping.
* Bulk existing media converter with post content URL auto-updating and Media Library `WebP / Saved` column.
* Smart deep unused media reference scanner and `.htaccess`-secured Quarantine vault with 1-Click Restore.
* 1-Click settings import from Converter for Media and EWWW Image Optimizer.
