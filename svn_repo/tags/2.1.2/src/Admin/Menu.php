<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Menu {

    public function add_admin_menu() {
        add_menu_page(
            __('flux360 Precision Delete', 'flux360-precision-delete'),
            __('Precision Delete', 'flux360-precision-delete'),
            'manage_options',
            'flux360-precision-delete',
            [$this, 'render_admin_page'],
            'dashicons-trash',
            80
        );
    }

    public function render_admin_page() {
        $page = new Page();
        $page->render();
    }
}
