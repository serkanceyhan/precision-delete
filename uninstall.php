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
delete_option('fsdm_redirect_stats');
delete_option('fsdm_track_redirect_hits');
delete_option('fsdm_delete_history');
delete_option('fsdm_access_capability');
delete_option('fsdm_redirect_handler');

// Clean up per-user review notice metadata
delete_metadata('user', 0, 'fsdm_review_notice_state', '', true);
delete_metadata('user', 0, 'fsdm_review_notice_until', '', true);
