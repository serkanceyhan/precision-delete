<?php

namespace SmartDeleteManager\Core;

if (!defined('ABSPATH')) {
    exit;
}

class Activator {

    public static function activate() {
        // Migration: Copy old v1.x data (sdm_ prefix) to new v2.x (fsdm_ prefix)
        // Only if old data exists and new data is empty to prevent overwriting.
        
        $old_redirects = get_option('sdm_redirect_map');
        $new_redirects = get_option('fsdm_redirect_map');

        if ($old_redirects && empty($new_redirects)) {
            update_option('fsdm_redirect_map', $old_redirects);
        }

        $old_history = get_option('sdm_delete_history');
        $new_history = get_option('fsdm_delete_history');

        if ($old_history && empty($new_history)) {
            update_option('fsdm_delete_history', $old_history);
        }
    }
}
