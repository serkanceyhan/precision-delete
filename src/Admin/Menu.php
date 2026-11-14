<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

use SmartDeleteManager\Admin\TrashPage;
use SmartDeleteManager\Admin\RedirectsPage;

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
            __('301 Redirects', 'flux360-precision-delete'),
            __('301 Redirects', 'flux360-precision-delete'),
            'fsdm_use_plugin',
            'flux360-precision-delete-redirects',
            [new RedirectsPage(), 'render']
        );

        add_submenu_page(
            'flux360-precision-delete',
            __('Trash Manager', 'flux360-precision-delete'),
            __('Trash Manager', 'flux360-precision-delete'),
            'fsdm_use_plugin',
            'flux360-precision-delete-trash',
            [new TrashPage(), 'render']
        );

        add_submenu_page(
            'flux360-precision-delete',
            __('Settings', 'flux360-precision-delete'),
            __('Settings', 'flux360-precision-delete'),
            'manage_options', // Settings should ALWAYS be admin-only so only admins can give access
            'flux360-precision-delete-settings',
            [new Settings(), 'render_settings_page']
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

    /**
     * Render the shared admin header bar and navigation pills.
     *
     * @param string $active_slug Current page slug.
     * @param string $title       Page title.
     * @param string $subtitle    Optional subtitle.
     */
    public static function render_page_header($active_slug, $title, $subtitle = '') {
        $nav_items = [
            'flux360-precision-delete' => [
                'label' => __('Smart Search', 'flux360-precision-delete'),
                'icon'  => 'dashicons-search',
            ],
            'flux360-precision-delete-redirects' => [
                'label' => __('301 Redirects', 'flux360-precision-delete'),
                'icon'  => 'dashicons-randomize',
            ],
            'flux360-precision-delete-trash' => [
                'label' => __('Trash Manager', 'flux360-precision-delete'),
                'icon'  => 'dashicons-trash',
            ],
        ];

        if (current_user_can('manage_options')) {
            $nav_items['flux360-precision-delete-settings'] = [
                'label' => __('Settings', 'flux360-precision-delete'),
                'icon'  => 'dashicons-admin-generic',
            ];
        }
        ?>
        <div class="fsdm-header-bar">
            <div class="fsdm-header-title-group">
                <h1>
                    <span class="dashicons dashicons-trash" aria-hidden="true"></span>
                    <span><?php echo esc_html($title); ?></span>
                </h1>
                <?php if (!empty($subtitle)) : ?>
                    <p class="fsdm-header-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <nav class="fsdm-nav-pills" aria-label="<?php esc_attr_e('Precision Delete Navigation', 'flux360-precision-delete'); ?>">
                <?php foreach ($nav_items as $slug => $item) : ?>
                    <?php $is_active = ($active_slug === $slug) ? 'is-active' : ''; ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . $slug)); ?>" class="fsdm-nav-pill <?php echo esc_attr($is_active); ?>">
                        <span class="dashicons <?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></span>
                        <span><?php echo esc_html($item['label']); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php
    }
}
