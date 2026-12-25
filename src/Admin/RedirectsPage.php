<?php

namespace SmartDeleteManager\Admin;

use SmartDeleteManager\Frontend\Redirects;
use SmartDeleteManager\Frontend\RedirectSync;

if (!defined('ABSPATH')) {
    exit;
}

class RedirectsPage {

    public function render() {
        if (!current_user_can('fsdm_use_plugin')) {
            return;
        }

        $fsdm_redirect_map = get_option(Redirects::OPTION_MAP, []);
        if (!is_array($fsdm_redirect_map)) {
            $fsdm_redirect_map = [];
        }

        // Reverse order so newest rules appear at the top
        $fsdm_redirect_map = array_reverse($fsdm_redirect_map, true);

        $fsdm_active_handler       = RedirectSync::get_active_handler();
        $fsdm_handler_labels       = RedirectSync::get_supported_handlers();
        $fsdm_hit_tracking_enabled = Redirects::is_hit_tracking_enabled();
        $fsdm_redirect_stats       = $fsdm_hit_tracking_enabled ? Redirects::get_stats() : [];
        $fsdm_rule_issues          = Redirects::detect_map_issues($fsdm_redirect_map, 100);
        $fsdm_settings_url         = admin_url('admin.php?page=flux360-precision-delete-settings');

        include FSDM_PATH . 'views/admin-redirects.php';
    }
}
