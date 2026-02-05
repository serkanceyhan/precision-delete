<?php

namespace SmartDeleteManager\Core;

if (!defined('ABSPATH')) {
    exit;
}

use SmartDeleteManager\Admin\Menu;
use SmartDeleteManager\Admin\Assets;
use SmartDeleteManager\Admin\Ajax;

class Plugin {

    protected $loader;
    protected $plugin_name;
    protected $version;

    public function __construct() {
        $this->plugin_name = 'smart-delete-manager';
        $this->version = '2.0.5';
        
        $this->load_dependencies();
        $this->define_admin_hooks();
    }

    private function load_dependencies() {
        // Here we would instantiate the loader if we were using a separate Loader class for strict separation
        // For simplicity in V2, we can call hooks directly or use a lightweight loader.
        // We will instantiate Admin classes directly here.
    }

    private function define_admin_hooks() {
        // Admin Menu
        $plugin_menu = new Menu();
        add_action('admin_menu', [$plugin_menu, 'add_admin_menu']);

        // Admin Assets
        $plugin_assets = new Assets($this->plugin_name, $this->version);
        add_action('admin_enqueue_scripts', [$plugin_assets, 'enqueue_styles']);
        add_action('admin_enqueue_scripts', [$plugin_assets, 'enqueue_scripts']);

        // AJAX
        $plugin_ajax = new Ajax();
        add_action('wp_ajax_sdm_handle_match', [$plugin_ajax, 'handle_match']);
        add_action('wp_ajax_sdm_process_delete', [$plugin_ajax, 'process_delete']);
    }

    public function run() {
        // Execution started
    }
}
