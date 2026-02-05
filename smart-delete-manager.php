<?php
/**
 * Plugin Name: Smart Delete Manager
 * Plugin URI: https://flux360.net/smart-delete-manager
 * Description: Bulk delete products and posts safely with auto-redirects and translation sync.
 * Version: 2.0.5
 * Author: flux360 - Serkan Ceyhan
 * Author URI: https://flux360.net/
 * Text Domain: smart-delete-manager
 * Domain Path: /languages
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package SmartDeleteManager
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('SMART_DELETE_MANAGER_VERSION', '2.0.5');
define('SMART_DELETE_MANAGER_PATH', plugin_dir_path(__FILE__));
define('SMART_DELETE_MANAGER_URL', plugin_dir_url(__FILE__));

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
 * The code that runs during plugin activation.
 */
/**
 * The code that runs during plugin activation.
 */
function smart_delete_manager_activate() {
    SmartDeleteManager\Core\Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function smart_delete_manager_deactivate() {
    SmartDeleteManager\Core\Deactivator::deactivate();
}

register_activation_hook(__FILE__, 'smart_delete_manager_activate');
register_deactivation_hook(__FILE__, 'smart_delete_manager_deactivate');

/**
 * Begins execution of the plugin.
 */
function smart_delete_manager_run() {
    $plugin = new SmartDeleteManager\Core\Plugin();
    $plugin->run();
}

smart_delete_manager_run();