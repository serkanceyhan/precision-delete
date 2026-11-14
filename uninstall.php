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
delete_option('fsdm_redirect_map');
delete_option('fsdm_delete_history');
delete_option('fsdm_access_capability');
