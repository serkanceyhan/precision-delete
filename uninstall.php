<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * @package    SmartDeleteManager
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Clean up options
delete_option('sdm_redirect_map');
delete_option('sdm_delete_history');
