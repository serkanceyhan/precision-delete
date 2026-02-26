<?php
/**
 * Plugin Name:       flux360 Precision Delete
 * Plugin URI:        https://flux360.net/en/wordpress-precision-delete-by-flux360/
 * Description:       Bulk delete products, posts, and media with auto-redirects and multilingual sync.
 * Version:           3.0.2
 * Author:            flux360
 * Author URI:        https://flux360.net/
 * Text Domain:       flux360-precision-delete
 * Domain Path:       /languages
 * License:           GPLv2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// Define plugin constants (with safety checks)
if (!defined('FSDM_VERSION')) {
    define('FSDM_VERSION', '3.0.2');
}
if (!defined('FSDM_PATH')) {
    define('FSDM_PATH', plugin_dir_path(__FILE__));
}
if (!defined('FSDM_URL')) {
    define('FSDM_URL', plugin_dir_url(__FILE__));
}

/**
 * Custom Simple Autoloader (PSR-4 compliant)
 * Useful to avoid needing 'composer dump-autoload' for simple plugin structures without external libs.
 */
spl_autoload_register(function ($class) {
    // Project-specific namespace prefix
    $prefix = 'SmartDeleteManager\\';

    // Base directory for the namespace prefix
    $base_dir = plugin_dir_path(__FILE__) . 'src/';

    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // no, move to the next registered autoloader
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace the namespace prefix with the base directory, replace namespace
    // separators with directory separators in the relative class name, append
    // with .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});

/**
 * MANUAL REQUIRES (Debug Mode)
 * Force load core files to bypass potential autoloader path issues.
 */
$fsdm_base = plugin_dir_path(__FILE__);
require_once $fsdm_base . 'src/Core/Plugin.php';
require_once $fsdm_base . 'src/Core/Activator.php';
require_once $fsdm_base . 'src/Core/Deactivator.php';
require_once $fsdm_base . 'src/Admin/Menu.php';
require_once $fsdm_base . 'src/Admin/Page.php';
require_once $fsdm_base . 'src/Admin/Assets.php';
require_once $fsdm_base . 'src/Admin/Ajax.php';
require_once $fsdm_base . 'src/Admin/CartUI.php';
require_once $fsdm_base . 'src/Admin/Settings.php';
require_once $fsdm_base . 'src/Admin/TrashPage.php';
require_once $fsdm_base . 'src/Frontend/Integration.php';
require_once $fsdm_base . 'src/Frontend/Redirects.php';

/**
 * The code that runs during plugin activation.
 */
/**
 * The code that runs during plugin activation.
 */
function fsdm_activate() {
    SmartDeleteManager\Core\Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function fsdm_deactivate() {
    SmartDeleteManager\Core\Deactivator::deactivate();
}

register_activation_hook(__FILE__, 'fsdm_activate');
register_deactivation_hook(__FILE__, 'fsdm_deactivate');

/**
 * Begins execution of the plugin.
 */
function fsdm_run() {
    // Debug: Ensure Core/Plugin.php exists
    $plugin_file = plugin_dir_path(__FILE__) . 'src/Core/Plugin.php';
    if (!file_exists($plugin_file)) {
        // Fallback or error

        // Force require to trigger detailed error
        require_once $plugin_file;
    }
    
    $plugin = new SmartDeleteManager\Core\Plugin();
    $plugin->run();
}

fsdm_run();