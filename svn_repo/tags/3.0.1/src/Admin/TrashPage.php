<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class TrashPage {

    public function render() {
        if (!current_user_can('fsdm_use_plugin')) {
            return;
        }

        include FSDM_PATH . 'views/admin-trash.php';
    }
}
