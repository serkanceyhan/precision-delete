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
        $this->version = '2.1.0';
        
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

        // AJAX - action names must match JS (sdm_match_items, sdm_process_delete)
        $plugin_ajax = new Ajax();
        add_action('wp_ajax_fsdm_match_items', [$plugin_ajax, 'handle_match']);
        add_action('wp_ajax_fsdm_process_delete', [$plugin_ajax, 'process_delete']);
        add_action('wp_ajax_fsdm_restore_item', [$plugin_ajax, 'restore_item']);
        add_action('wp_ajax_fsdm_force_delete_item', [$plugin_ajax, 'force_delete_item']);
        add_action('wp_ajax_fsdm_get_items_by_id', [$plugin_ajax, 'get_items_by_id']);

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

        $allowed_caps = get_option('fsdm_access_capability', ['manage_options']);
        if (!is_array($allowed_caps)) {
            $allowed_caps = [$allowed_caps];
        }

        foreach ($allowed_caps as $cap) {
            if (!empty($allcaps[$cap])) {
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
