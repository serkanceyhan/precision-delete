=== Precision Delete – Bulk Delete & 301 Redirects by flux360 ===
Contributors: flux360, serkanceyhan
Tags: bulk delete, woocommerce, 301 redirect, wpml, cleanup
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 3.4.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

SEO-safe bulk delete for WooCommerce products by SKU or stock status with 301 redirects, WPML/Polylang sync, and unused image cleanup.

== Description ==

**Precision Delete – Bulk Delete & 301 Redirects** helps WooCommerce stores, SEO specialists, and multilingual site managers retire discontinued products or old content safely without creating 404 errors or orphan images.

Deleting products manually on **WPML** or **Polylang** stores—while tracking down shared gallery photos and setting up **301 redirects**—wastes hours. Precision Delete lets you search by **SKU list**, **title**, or **WooCommerce Stock Status** (`Out of Stock`, `On Backorder`, `In Stock`), review linked translations side-by-side, clean up unused images, and apply 301 redirects in safe AJAX batches.

**100% Free & Open Source:** Bulk actions run in batches. Search shows a notice when results reach the preview limit.

### Key Features

* **Bulk Delete by SKU, Title, URL, or Stock Status:** Paste hundreds of SKUs, titles, or full URLs (one per line) using Exact, Contains, or Starts With logic—upload a CSV file with optional custom 301 targets—or leave the box blank to browse directly by Stock Status, Post Status, Date Range, and Language.
* **Guided Bulk Deletion:** Search, select items and translations, and review the exact list and redirect targets before applying an action. Results identify same-title matches by their ID, status, and page link.
* **CSV Bulk Import (Smart Search & 301 Redirects):** Upload `.csv` files (comma, semicolon, or tab delimited, with UTF-8 BOM support) to stage items by SKU, title, or URL with optional per-row 301 `redirect_url` overrides, or bulk-import `source_url, target_url` rules into the 301 Redirect Manager with duplicate skip/overwrite controls and self-redirect loop protection.
* **Rank Math, Yoast SEO Premium & Redirection Sync:** Choose whether newly created 301 redirects are managed by Precision Delete's built-in handler or synced natively to **Redirection**, **Rank Math SEO**, or **Yoast SEO Premium** (including automatic rule cleanup when restoring items from Trash), plus 1-click CSV export presets for Redirection and Rank Math.
* **Multilingual Sync (WPML & Polylang):** Select which translations to remove and filter items by missing, draft, or trashed translations in a target language.
* **Automatic 301 Redirects:** Review suggested targets such as the item's category, a published copy with the same title and language, or the homepage in the item's language. Each target can be edited before applying an action.
* **Built-in 301 Redirect Manager:** Search, add, edit, delete, bulk-import (CSV), and export (Standard, Redirection, or Rank Math CSV) all active 301 redirects from one dedicated screen.
* **Built-in Redirect Tracking & Validation:** View hit counts and last-hit times, block self-redirects and redirect loops, and identify source URLs that still serve published content.
* **Precision Filters & Custom Post Types:** Filter by Post Type (WooCommerce Products, Posts, Pages, public CPTs, Media Library), Post Status (Published, Draft, Private, Pending, Scheduled), WooCommerce Stock Status, and Date Range.
* **Safe Unused Media Cleanup:** Optionally delete featured images and WooCommerce gallery images during permanent deletion — only after verifying they are not used by any other post, product gallery, or post content.
* **Chunked AJAX Batching:** Processes large selections in sequential batches with a live progress bar to prevent `max_input_vars` truncation and 504 gateway timeouts.
* **Floating Delete Cart (WP List Integration):** Stage products or posts directly from standard WordPress/WooCommerce list tables via Row Actions or Bulk Actions, and process them with 301 redirects from anywhere in the list view.
* **Centralized Trash Manager:** Review trashed items, bulk restore them (automatically removing their temporary 301 redirects), or permanently force-delete them.
* **Quick Delete Button:** Authorized users can trash or permanently delete with a 301 redirect directly from the single product frontend or post edit sidebar.
* **Dynamic Role Access Control:** Grant plugin access to Shop Managers or custom roles while keeping Settings restricted to Administrators.

### Common Use Cases

* **Retiring Out-of-Stock Products:** Filter WooCommerce products by `Out of Stock`, verify primary category 301 redirect targets, and delete discontinued SKUs along with unused gallery images.
* **Agency Multilingual Cleanup (WPML & Polylang):** Paste a single SKU or title list and delete the source product alongside its translated language versions without leaving broken cross-language links.
* **Legacy Content & Draft Pruning:** Filter old drafts, pending posts, or custom post types by date range and apply 301 redirects in one pass.

### Why Precision Delete?

1. **SEO Continuity First:** Every deletion can automatically generate a 301 redirect to preserve backlinks and organic traffic.
2. **Built for WooCommerce & WPML Scale:** Filter by Stock Status or SKU, sync translations cleanly, prioritize `product_cat` redirects, and process large batches reliably.
3. **Zero Accidental Media Loss:** Unused attachment cleanup checks featured images, WooCommerce product galleries, and post content references before removing any file.

== Installation ==

1. Upload the `flux360-precision-delete` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **Precision Delete** from the WordPress admin sidebar to search, stage, delete, and manage 301 redirects or trashed items.

== Usage ==

**Step 1 — Search and filter**

1. Open **Precision Delete** in your admin menu.
2. Choose **Match Logic** (`Exact Match`, `Contains`, or `Starts With`) and **Search In** (`Auto`, `SKU Only`, or `Name Only`).
3. Choose any content type, status, stock, date, source language, or translation filters you need.
4. Paste one SKU, title, or URL per line, upload a CSV with optional `redirect_url` targets, or leave the list blank to search by filters. Click **Find candidates**.

**Step 2 — Select items and translations**

1. Check the ID, status, and page link for each match, especially when results have the same title.
2. Select the items and translations you intend to remove. Selections persist across result pages. Click **Review selection**.

**Step 3 — Review and apply**

1. Check the selected items and translations, edit or turn off individual 301 targets, and remove any rows you want to keep.
2. For permanent deletion, you can also enable cleanup of unused featured and gallery images.
3. Choose **Move to Trash** or **Permanently delete**. The buttons show how many items and translations are selected.

**Floating Delete Cart (optional)**

1. From standard **Products**, **Posts**, or **Pages** admin screens, click **Precision Delete (Cart)** on a row or select multiple items and choose **Precision Delete (Add to Cart)** from Bulk Actions.
2. Open the floating **Delete Cart** in the bottom-right corner, review/edit redirect URLs and translations, and click **Trash** or **Force Delete**.

**Manage 301 redirects and Trash**

* Open **Precision Delete -> 301 Redirects** to search, add, edit, delete, bulk-import from CSV, or export active 301 rules to Standard, Redirection, or Rank Math CSV formats.
* Open **Precision Delete -> Settings** to choose your preferred **301 Redirect Integration** handler (Built-in, Redirection, Rank Math SEO, or Yoast SEO Premium) and role access controls.
* Open **Precision Delete -> Trash Manager** to bulk restore trashed items (which automatically clears their 301 redirect) or permanently delete them.

== Frequently Asked Questions ==

= Is it safe for large WooCommerce catalogs? =
Yes. Search results use parameterized queries with caching, and bulk deletions run sequentially in small AJAX chunks with a progress bar to avoid server timeouts and PHP `max_input_vars` limits.

= Does it support Custom Post Types? =
Yes. All public Custom Post Types are automatically listed in the Content Types filter on the dashboard.

= Will deleting a product delete images shared by other products? =
No. When the unused media cleanup option is enabled during permanent deletion, the plugin checks whether each featured or gallery image is still referenced as a featured image, in another product's gallery, or inside post content before deleting it.

= What happens if I restore an item from the Trash Manager? =
When you restore an item via the Trash Manager, the plugin automatically removes its active 301 redirect from the redirect map so the restored page becomes accessible immediately.

= How do I bulk delete out-of-stock WooCommerce products with 301 redirects? =
Select **Products**, set **Stock Status** to `Out of Stock`, and click **Find candidates**. You can leave the search list blank or narrow the results with SKUs or dates. Select the products, review the 301 targets, and apply the action.

= Does it work with Rank Math, Yoast SEO Premium, or the Redirection plugin? =
Yes. Go to **Precision Delete -> Settings -> 301 Redirect Integration** to forward 301 redirects created during deletion directly into **Redirection**, **Rank Math SEO**, or **Yoast SEO Premium**. Restoring a trashed item also removes the synced rule automatically. You can also export local rules with 1-click Redirection or Rank Math CSV presets from the 301 Redirect Manager.

= Can I import a CSV file of SKUs, URLs, or 301 redirects? =
Yes. On the Smart Search dashboard, upload a `.csv` file containing SKUs, titles, or URLs (plus an optional `redirect_url` column to pre-fill custom 301 destinations). On the 301 Redirect Manager page, upload a `source_url, target_url` CSV file to bulk-import rules with duplicate skip or overwrite options.

= Does it work with both WPML and Polylang? =
Yes. Both WPML and Polylang are supported across Smart Search, filter-only search, translation group deduplication, and the Floating Delete Cart — letting you delete all or selected language versions cleanly together.

== Screenshots ==

1. Smart Search dashboard with SKU/title matching, language selector, content type, status, WooCommerce stock status, and date filters.
2. Matched products with thumbnails, SKU badges, Polylang/WPML translations, editable 301 targets, and Recent History log.
3. 301 Redirect Manager for searching, adding, editing, deleting, and exporting active redirect rules.
4. Centralized Trash Manager for filtering, bulk restoring, or permanently force-deleting trashed content.
5. Role-based Access Control settings for safely enabling Shop Managers or custom roles.
6. Floating Delete Cart widget directly inside WooCommerce Products and WordPress list tables.

== Changelog ==

= 3.4.0 =
* Added a search, select, and review flow for bulk deletion. Items and translations start unselected, selections persist across pages, and confirmations show both counts.
* Added a WPML and Polylang filter for missing, draft, and trashed translations. It works with an empty search list.
* Grouped matches by pasted search term and added same-title warnings, IDs, publication status, and page links.
* Added 301 suggestions for a single eligible published copy with the same title and language. Explicit CSV targets are preserved.
* Added built-in 301 hit counts, last-hit timestamps, loop validation, and active URL conflict warnings.
* Fixed built-in 301 redirects when a deleted URL resolves to an attachment and preserved published content at matching addresses.
* Fixed the language of suggested category and homepage targets, and restored redirect cleanup using the original address when WordPress restores an item as a draft.

= 3.3.0 =
* Feature: Added **CSV Bulk Import** to Smart Search (`identifier`/`sku`/`title`/`url` with optional `redirect_url` override) and **301 Redirect Manager** (`source_url`, `target_url` with skip/overwrite duplicate modes, delimiter & UTF-8 BOM detection, and self-redirect loop protection).
* Feature: Added URL lookup support in Smart Search so pasted or imported full product/post URLs resolve directly to their matching items.
* Feature: Added native **301 Redirect Sync** with **Redirection**, **Rank Math SEO**, and **Yoast SEO Premium** via **Settings -> 301 Redirect Integration**, including live plugin detection badges, duplicate-safe rule creation/updates, and automatic rule removal on Trash restore.
* Feature: Added 1-click **Redirection CSV** and **Rank Math CSV** export presets plus an active external-sync status notice in the **301 Redirect Manager**.
* Maintenance: Updated `uninstall.php` to clean up the new `fsdm_redirect_handler` option on plugin removal.

= 3.2.2 =
* Compatibility: Updated `Tested up to` header to WordPress `7.2` following WordPress 7.2 & PHP 8.6 readiness review.
* Maintenance: Replaced remaining deprecated jQuery `.click()` event handlers with `.on('click', ...)` for jQuery 4 readiness.

= 3.2.1 =
* Compatibility: Verified compatibility with WordPress 7.1 (tested on 7.1.4) and updated `Tested up to` header.

= 3.2.0 =
* Feature: Added WooCommerce **Stock Status** filter (`All`, `In Stock`, `Out of Stock`, `On Backorder`) to Smart Search when `Products` content type is selected.
* Feature: Enabled **Filter-Only Smart Search** when leaving the SKU/title box blank, with paginated results (50 per page), a 500-item preview cap notice, and WPML/Polylang translation deduplication.
* Enhancement: Added Post Status and WooCommerce Stock Status badges to matched rows and updated the search textarea placeholder with SKU and title examples.
* Enhancement: Added a non-intrusive, dismissible WordPress.org feedback notice on plugin screens after meaningful usage.

= 3.1.1 =
* Fix: Shortened readme.txt Short Description to fit WordPress.org's 150-character limit.
* Chore: Added automated GitHub Actions deployment configuration.

= 3.1.0 =
* Feature: Added dedicated **301 Redirect Manager** page with search, manual rule creation, inline target editing, bulk deletion, and CSV export.
* Feature: Implemented **Safe Unused Media Cleanup** during permanent deletion (checks featured images, WooCommerce product galleries, and post content before deleting attachments).
* Feature: Added **Content Type** (including public CPTs), **Post Status**, and **Date Range** filters plus functional **Media Library** search inclusion.
* Performance: Added sequential **AJAX chunking** with a live progress bar for bulk delete and Trash Manager actions to prevent `max_input_vars` truncation and 504 timeouts.
* Performance: Set redirect map and history options to `autoload = false` and added automatic cache invalidation across search and Trash Manager after mutations.
* Fix: Fixed 301 redirect matching when URLs contain query parameters (e.g., `utm_source`, `fbclid`) or URL-encoded characters, and added automatic redirect cleanup on item restore.
* Fix: Added WPML support and translation selection to the Floating Delete Cart, fixed translation group deduplication in search results, and preserved existing URL query parameters when adding bulk items to the cart.
* Fix: Fixed Quick Delete modal context handling in the backend post editor, loading states, and error handling.
* Security: Added HTML escaping in admin JavaScript to prevent DOM XSS, added per-post `delete_post` capability checks across all delete/restore actions, and fixed custom role capability resolution.
* UI: Fixed layout grid spacing and Recent History container markup on the main dashboard.

= 3.0.2 =
* Hotfix: Pushed missing files `CartUI.php`, `Settings.php`, and `TrashPage.php` to the WordPress repository that were previously missing from the SVN commit.

= 3.0.1 =
* Hotfix: Resolved a fatal error caused by explicitly missing manual class inclusions for environments with strict autoloader restrictions.

= 3.0.0 =
* Major Feature: Added floating Precision Delete Cart widget to standard WP post and product lists.
* Major Feature: Added centralized Trash Manager dashboard for bulk restore and force delete.
* Enhancement: Redesigned the UX to prevent backend dashboard redirects when deleting items.
* Enhancement: WooCommerce product category resolution now actively defaults to the primary `product_cat` instead of simple `category`.
* Enhancement: Added "Permanent Delete (Skip Trash)" options across the board.
* Security: Elevated codebase to stricter PHPCS standards, replacing standard redirects with safe redirects and adding caching wrappers to direct DB queries.

= 2.1.2 =
* Official stable release for WordPress.org.
* Improved AJAX processing for high-load servers.

= 2.1.0 =
* Rebrand: Renamed to "flux360 Precision Delete".
* Feature: Enhanced Auto-Redirect logic.
* Feature: Improved WPML/Polylang synchronization.

= 2.0.5 =
* Fix: Resolved PHPCS warnings and improved security headers.

== Upgrade Notice ==

= 3.4.0 =
Bulk deletion now has a selection review with item and translation counts. Adds translation status filters and 301 tracking, and improves redirect handling on multilingual sites.

= 3.3.0 =
Adds CSV Bulk Import for Smart Search and 301 Redirect Manager, URL matching, and native 301 redirect synchronization with Redirection, Rank Math SEO, and Yoast SEO Premium.
