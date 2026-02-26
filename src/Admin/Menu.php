<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

use SmartDeleteManager\Admin\TrashPage;

class Menu {

    public function add_admin_menu() {
        add_menu_page(
            __('flux360 Precision Delete', 'flux360-precision-delete'),
            __('Precision Delete', 'flux360-precision-delete'),
            'fsdm_use_plugin',
            'flux360-precision-delete',
            [$this, 'render_admin_page'],
            'dashicons-trash',
            80
        );

        add_submenu_page(
            'flux360-precision-delete',
            __('Settings', 'flux360-precision-delete'),
            __('Settings', 'flux360-precision-delete'),
            'manage_options', // Settings should ALWAYS be admin-only so only admins can give access
            'flux360-precision-delete-settings',
            [new Settings(), 'render_settings_page']
        );

        add_submenu_page(
            'flux360-precision-delete',
            __('Trash Manager', 'flux360-precision-delete'),
            __('Trash Manager', 'flux360-precision-delete'),
            'fsdm_use_plugin',
            'flux360-precision-delete-trash',
            [new TrashPage(), 'render']
        );
    }

    public function init_settings() {
        $settings = new Settings();
        $settings->register_settings();
    }

    public function render_admin_page() {
        $page = new Page();
        $page->render();
    }
}
