<?php

namespace SmartDeleteManager\Core;

if (!defined('ABSPATH')) {
    exit;
}

use SmartDeleteManager\Admin\Menu;
use SmartDeleteManager\Admin\Assets;
use SmartDeleteManager\Admin\Ajax;
use SmartDeleteManager\Admin\CartUI;
use SmartDeleteManager\Frontend\Integration;
use SmartDeleteManager\Frontend\Redirects;

class Plugin {

    protected $loader;
    protected $plugin_name;
    protected $version;

    public function __construct() {
        $this->plugin_name = 'flux360-precision-delete';
        $this->version = defined('FSDM_VERSION') ? FSDM_VERSION : '3.0.2';
        
        $this->load_dependencies();
        $this->define_admin_hooks();
    }

    private function load_dependencies() {
        // Here we would instantiate the loader if we were using a separate Loader class for strict separation
        // For simplicity in V2, we can call hooks directly or use a lightweight loader.
        // We will instantiate Admin classes directly here.
    }

    private function define_admin_hooks() {
        // Admin Menu & Settings
        $plugin_menu = new Menu();
        add_action('admin_menu', [$plugin_menu, 'add_admin_menu']);
        add_action('admin_init', [$plugin_menu, 'init_settings']);

        // Admin Assets
        $plugin_assets = new Assets($this->plugin_name, $this->version);
        add_action('admin_enqueue_scripts', [$plugin_assets, 'enqueue_styles']);
        add_action('admin_enqueue_scripts', [$plugin_assets, 'enqueue_scripts']);

        // AJAX - action names must match JS
        $plugin_ajax = new Ajax();
        add_action('wp_ajax_fsdm_match_items', [$plugin_ajax, 'handle_match']);
        add_action('wp_ajax_fsdm_process_delete', [$plugin_ajax, 'process_delete']);
        add_action('wp_ajax_fsdm_restore_item', [$plugin_ajax, 'restore_item']);
        add_action('wp_ajax_fsdm_force_delete_item', [$plugin_ajax, 'force_delete_item']);
        add_action('wp_ajax_fsdm_get_items_by_id', [$plugin_ajax, 'get_items_by_id']);
        add_action('wp_ajax_fsdm_get_redirect_suggestions', [$plugin_ajax, 'get_redirect_suggestions']);
        add_action('wp_ajax_fsdm_save_redirect', [$plugin_ajax, 'save_redirect']);
        add_action('wp_ajax_fsdm_delete_redirects', [$plugin_ajax, 'delete_redirects']);
        add_action('wp_ajax_fsdm_parse_search_csv', [$plugin_ajax, 'parse_search_csv']);
        add_action('wp_ajax_fsdm_import_redirects_csv', [$plugin_ajax, 'import_redirects_csv']);
        add_action('wp_ajax_fsdm_review_action', [$plugin_ajax, 'handle_review_action']);

        $cart_ui = new CartUI();
        add_action('admin_init', [$cart_ui, 'init']);

        // Frontend / single-product button integration
        $integration = new Integration();
        add_action('init', [$integration, 'init']);

        // Frontend 301 Redirects enforcement
        $redirects = new Redirects();
        add_action('init', [$redirects, 'init']);

        // Access Control Filter
        add_filter('user_has_cap', [$this, 'grant_custom_capability'], 10, 4);
    }

    public function grant_custom_capability($allcaps, $caps, $args, $user) {
        if (!isset($args[0]) || $args[0] !== 'fsdm_use_plugin') {
            return $allcaps;
        }

        // Administrators always retain access.
        if (!empty($allcaps['manage_options'])) {
            $allcaps['fsdm_use_plugin'] = true;
            return $allcaps;
        }

        $allowed_caps = get_option('fsdm_access_capability', ['manage_options']);
        if (!is_array($allowed_caps)) {
            $allowed_caps = [$allowed_caps];
        }

        $user_roles = ($user instanceof \WP_User && is_array($user->roles)) ? $user->roles : [];

        foreach ($allowed_caps as $cap) {
            if (!empty($allcaps[$cap]) || in_array($cap, $user_roles, true)) {
                $allcaps['fsdm_use_plugin'] = true;
                break;
            }
        }

        return $allcaps;
    }

    public function run() {
        // Execution started
    }
}
