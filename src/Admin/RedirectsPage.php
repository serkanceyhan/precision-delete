<?php

namespace SmartDeleteManager\Admin;

use SmartDeleteManager\Frontend\RedirectSync;

if (!defined('ABSPATH')) {
    exit;
}

class RedirectsPage {

    public function render() {
        if (!current_user_can('fsdm_use_plugin')) {
            return;
        }

        $fsdm_redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($fsdm_redirect_map)) {
            $fsdm_redirect_map = [];
        }

        // Reverse order so newest rules appear at the top
        $fsdm_redirect_map = array_reverse($fsdm_redirect_map, true);

        $fsdm_active_handler = RedirectSync::get_active_handler();
        $fsdm_handler_labels = RedirectSync::get_supported_handlers();

        include FSDM_PATH . 'views/admin-redirects.php';
    }
}
