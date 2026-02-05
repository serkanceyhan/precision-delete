<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Menu {

    public function add_admin_menu() {
        add_menu_page(
            __('Smart Delete Manager', 'smart-delete-manager'),
            __('Smart Delete', 'smart-delete-manager'),
            'manage_options',
            'smart-delete-manager',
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
