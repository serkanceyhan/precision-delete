=== Smart Delete Manager ===
Contributors: flux360, serkanceyhan
Tags: bulk delete, redirect 301, woocommerce, seo, cleanup
Requires at least: 5.6
Tested up to: 6.9
Stable tag: 2.0.5
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Manage bulk deletions safely with auto-redirects and translation sync.

== Description ==

**Smart Delete Manager** is a "Precision Delete Tool" designed for SEO-conscious store managers. It allows you to search for specific products by **Name** or **SKU**, select matches across languages, and delete them in bulk—all while automatically creating **301 Redirects** to preserve your SEO juice.

### 🌟 Key Features
*   **Precision Search Engine:** Search by partial name, SKU, or exact match.
*   **Safe SQL Architecture:** Uses secure, prepared statements for all database queries.
*   **Translation Sync:** Automatically finds and groups translations (WPML & Polylang supported) for simultaneous deletion.
*   **SEO Safe Redirects:** Option to automatically redirect deleted items to their primary category.
*   **Undo Protection:** Items are moved to Trash first (safe delete), with redirects applied instantly.
*   **Modern Admin Interface:** Clean, AJAX-driven UI built with the latest WordPress standards.

### 🛡️ Security & Quality
*   **Security First:** Developed with strict capability checks, nonce verification, and recursive input sanitization.
*   **Static Analysis:** 100% compliant with WordPress Plugin Check and PHPCS standards.
*   **PSR-4 Architecture:** Built on a modern, class-based structure for stability and performance.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/smart-delete-manager` directory, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Use the 'Smart Delete' menu to access the deletion tool.

== Frequently Asked Questions ==

= Does it support WooCommerce? =
Yes, fully supports WooCommerce products and SKUs.

= Does it delete translations? =
Yes, it detects linked translations via WPML or Polylang and offers to delete them together.
(Note: You must select them in the UI; it groups them for convenience).

== Screenshots ==

1. **Search Interace** - Precision search by Name or SKU.
2. **Bulk Actions** - Review items and choose to redirect before deleting.

== Changelog ==

= 2.0.5 =
*   Fix: Resolved all remaining PHPCS warnings regarding non-prefixed hook names (WPML integrations).

= 2.0.4 =
*   Fix: Strict global and variable naming (`smart_delete_manager_` prefix) to pass automated reviews.

= 2.0.3 =
*   Fix: Renamed global functions and view variables to comply with strict naming conventions.
*   Security: Added direct file access protection (`ABSPATH` check) to all class files.

= 2.0.2 =
*   Fix: Implemented strict Input Sanitization (wp_unslash + isset) and Object Caching for DB queries.

= 2.0.1 =
*   Fix: Removed `load_plugin_textdomain` to comply with WordPress.org standards (auto-loaded translations).

= 2.0.0 =
*   **Major Refactor:** Rebuilt entire plugin using PSR-4 Autoloading and strictly typed Class-based architecture.
*   Feature: Implementing Workflow v2.0 standards.
*   Security: Enhanced Recursive Sanitization and Strict Capability Checks.

= 1.3.13 =
*   Fix: Resolved persistent PHPCS warnings regarding SQL preparation and input sanitization usage.

= 1.3.0 =
*   Feature: Added SKU search mode.
*   Tweak: UI improvements.
