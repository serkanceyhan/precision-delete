# Precision Delete – Bulk Delete & 301 Redirects by flux360

[![WordPress Plugin](https://img.shields.io/badge/WordPress.org-flux360--precision--delete-2271b1)](https://wordpress.org/plugins/flux360-precision-delete/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-blue.svg)](LICENSE)
[![Requires WordPress](https://img.shields.io/badge/WordPress-5.8%20%E2%80%93%207.2-21759b)](https://wordpress.org/plugins/flux360-precision-delete/)
[![Requires PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)](https://www.php.net/)

**100% free and open-source** WordPress & WooCommerce plugin for safely bulk-deleting discontinued products, posts, custom post types, and unused media **with automatic 301 redirects and WPML / Polylang translation synchronization**.

Built to solve a real operational bottleneck: retiring hundreds of WooCommerce products across multilingual stores without leaving behind 404 errors, orphaned images, or broken translation links.

---

## Why Precision Delete?

- **WPML & Polylang Native Sync:** Automatically detects linked translations (`TRID` / Polylang groups), deduplicates results cleanly, and lets you select which language versions to trash or force-delete together.
- **Automatic 301 SEO Redirects:** Pre-fills each deleted item's primary `product_cat` / `category` URL (with inline editing before deletion) to preserve backlinks and organic rankings.
- **Built for WooCommerce Catalogs:** Search by pasted **SKUs or Titles** (Exact / Contains / Starts With) or browse directly using **Stock Status** (`In Stock`, `Out of Stock`, `On Backorder`), **Post Status**, **Content Type**, **Date Range**, and **Language** filters.
- **Safe Unused Media Cleanup:** Optionally removes featured images and WooCommerce gallery attachments during permanent deletion — only after verifying they are not referenced by any other post, product gallery, or inline content.
- **Chunked AJAX Execution:** Processes bulk actions in sequential batches with a live progress bar to avoid PHP `max_input_vars` limits and 504 timeouts on shared hosting.
- **Dedicated 301 Redirect Manager:** Search, add, edit, bulk-remove, and export active 301 rules to CSV (`Precision Delete -> 301 Redirects`).
- **Centralized Trash Manager & Floating Delete Cart:** Bulk-restore trashed items (automatically clearing their temporary 301 rules), or stage products/posts directly from standard WordPress/WooCommerce list tables.
- **Role-Based Access Control:** Grant Shop Managers or custom roles plugin access while keeping Settings restricted to Administrators.

---

## Import Redirect Mappings

Select a UTF-8 CSV with `identifier` and optional `redirect_url` columns. Comma, semicolon, and tab delimiters are supported, including UTF-8 files exported with a BOM. The CSV can contain up to 200 mappings and must be no larger than 256 KB. Keep SKUs as text in the spreadsheet so leading zeroes are present in the export.

- In **Smart Search**, the file replaces the pasted list and uses exact SKU or title matching (based on **Search In**) or a URL from this site. The existing filters still apply. A blank target uses the existing category or homepage fallback. Previewing does not modify products or redirects.
- In **301 Redirect Manager**, preview the same mapping or use a previous `Source URL,Target URL,HTTP Status` export. Sources must be site paths without a query or fragment. A blank destination needs a matched item to supply its fallback. Confirm **Save Imported Rules** to add the previewed rules. Identical mappings are skipped and a conflicting rule rejects the whole import.

Valid targets are HTTP(S) URLs or site-relative paths. Imported sources must resolve to a site path. Both previews reject self-targets and chains that would lead to a redirect loop.

## Screenshots

| Smart Search & Filters | Matched Rows & WPML/Polylang Sync |
| :---: | :---: |
| ![Smart Search Dashboard](wp-org-assets/screenshot-1.png) | ![Matched Products & Translations](wp-org-assets/screenshot-2.png) |

| 301 Redirect Manager | Centralized Trash Manager |
| :---: | :---: |
| ![301 Redirect Manager](wp-org-assets/screenshot-3.png) | ![Trash Manager](wp-org-assets/screenshot-4.png) |

---

## Installation

### From WordPress.org (Recommended)
1. In your WordPress admin dashboard, go to **Plugins -> Add New**.
2. Search for **Precision Delete** (`flux360-precision-delete`).
3. Click **Install Now** and then **Activate**.

### Manual / From Source
1. Clone or download this repository into `wp-content/plugins/flux360-precision-delete` (or upload the release ZIP via **Plugins -> Add New -> Upload Plugin**).
2. Activate the plugin via the **Plugins** menu.
3. Open **Precision Delete** in the WordPress admin sidebar.

---

## Development & Verification

This repository uses PSR-4 autoloading (`SmartDeleteManager\` -> `src/`) and zero runtime Composer dependencies.

```bash
# PHP syntax verification
find flux360-precision-delete.php index.php uninstall.php src views -name '*.php' -print0 | xargs -0 -n1 php -l

# Admin JavaScript syntax check
node --check assets/js/admin.js
```

Releases pushed as `v*` tags trigger automated deployment to WordPress.org SVN via [GitHub Actions](.github/workflows/deploy.yml) using `.distignore` rules.

---

## Contributing

Contributions, bug reports, translation updates, and feature ideas are welcome!

1. Check the [open issues](https://github.com/serkanceyhan/precision-delete/issues) or open a new issue describing the bug/feature.
2. Fork the repository and create a feature branch (`git checkout -b feat/your-feature`).
3. Follow WordPress security and escaping conventions (nonces, capability checks, `wp_unslash()` + sanitization, `esc_*` escaping, `$wpdb->prepare()`).
4. Submit a Pull Request targeting `main`.

---

## License

Licensed under the **GNU General Public License v2.0 or later** (`GPL-2.0-or-later`). See the [LICENSE](LICENSE) file for the full license text.
