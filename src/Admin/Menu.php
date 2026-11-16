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
        self::render_review_notice();
    }

    /**
     * Render a non-intrusive WordPress.org review request on plugin pages after meaningful usage.
     *
     * @return void
     */
    private static function render_review_notice() {
        $user_id = get_current_user_id();
        if (!$user_id || !current_user_can('fsdm_use_plugin')) {
            return;
        }

        if ('dismissed' === get_user_meta($user_id, 'fsdm_review_notice_state', true)) {
            return;
        }

        $snooze_until = intval(get_user_meta($user_id, 'fsdm_review_notice_until', true));
        if ($snooze_until > time()) {
            return;
        }

        $history   = get_option('fsdm_delete_history', []);
        $redirects = get_option('fsdm_redirect_map', []);
        $usage     = (is_array($history) ? count($history) : 0) + (is_array($redirects) ? count($redirects) : 0);
        if ($usage < 3) {
            return;
        }

        $review_url = 'https://wordpress.org/support/plugin/flux360-precision-delete/reviews/#new-post';
        ?>
        <div id="fsdm-review-notice" class="fsdm-review-notice" role="region" aria-label="<?php esc_attr_e('Plugin Feedback', 'flux360-precision-delete'); ?>">
            <div class="fsdm-review-notice-content">
                <span class="dashicons dashicons-star-filled fsdm-review-icon" aria-hidden="true"></span>
                <p>
                    <?php
                    printf(
                        /* translators: %s: plugin name */
                        esc_html__('Finding %s helpful for cleaning up content and protecting SEO with 301 redirects? Please consider leaving an honest review on WordPress.org — it helps others discover the plugin and keeps it 100%% free.', 'flux360-precision-delete'),
                        '<strong>' . esc_html__('Precision Delete', 'flux360-precision-delete') . '</strong>'
                    );
                    ?>
                </p>
            </div>
            <div class="fsdm-review-notice-actions">
                <a href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary fsdm-review-action" data-review-action="dismiss">
                    <?php esc_html_e('Leave a Review', 'flux360-precision-delete'); ?>
                </a>
                <button type="button" class="button button-secondary fsdm-review-action" data-review-action="snooze">
                    <?php esc_html_e('Remind Me Later', 'flux360-precision-delete'); ?>
                </button>
                <button type="button" class="button button-link fsdm-review-action" data-review-action="dismiss">
                    <?php esc_html_e('Already Reviewed', 'flux360-precision-delete'); ?>
                </button>
            </div>
        </div>
        <?php
    }
}
