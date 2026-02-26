<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Assets {

    private $plugin_name;
    private $version;
    private $ajax_nonce_action;
    private $ajax_nonce_name;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->ajax_nonce_action = 'fsdm_nonce';
        $this->ajax_nonce_name = 'security';
    }

    public function enqueue_styles($hook) {
        if (!in_array($hook, ['toplevel_page_flux360-precision-delete', 'edit.php'])) {
            return;
        }

        wp_enqueue_style(
            $this->plugin_name . '-css', 
            FSDM_URL . 'assets/css/admin.css', 
            [], 
            $this->version, 
            'all'
        );
    }

    public function enqueue_scripts($hook) {
        if (!in_array($hook, ['toplevel_page_flux360-precision-delete', 'edit.php'])) {
            return;
        }

        wp_enqueue_script(
            $this->plugin_name . '-js', 
            FSDM_URL . 'assets/js/admin.js', 
            ['jquery'], 
            $this->version, 
            true
        );

        $languages = []; 
        // Normalize language data to consistent key-value format (code => name)
        if (defined('ICL_SITEPRESS_VERSION')) {
            $raw = apply_filters('wpml_active_languages', NULL, 'orderby=id&order=desc'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            if (is_array($raw)) {
                foreach ($raw as $lang) {
                    if (isset($lang['language_code']) && isset($lang['translated_name'])) {
                        $languages[$lang['language_code']] = $lang['translated_name'];
                    }
                }
            }
        } elseif (function_exists('pll_the_languages')) {
            $raw = pll_the_languages(['raw' => 1]);
            if (is_array($raw)) {
                foreach ($raw as $lang) {
                    if (isset($lang['slug']) && isset($lang['name'])) {
                        $languages[$lang['slug']] = $lang['name'];
                    }
                }
            }
        }

        wp_localize_script($this->plugin_name . '-js', 'fsdm_vars', [
            'ajaxurl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce($this->ajax_nonce_action),
            'languages' => $languages,
            'current_lang' => $this->get_current_admin_lang(),
            'strings'  => [
                'translations'   => __('Translations', 'flux360-precision-delete'),
                'trash'          => __('Trash', 'flux360-precision-delete'),
                'delete_perm'    => __('Force Delete', 'flux360-precision-delete'),
                'confirm_trash'  => __('Move selected items to trash?', 'flux360-precision-delete'),
                'confirm_force'  => __('Are you sure you want to PERMANENTLY delete these items? They cannot be restored.', 'flux360-precision-delete'),
                'min_length'     => __('Please enter at least 3 characters.', 'flux360-precision-delete'),
                'deleting'       => __('Processing...', 'flux360-precision-delete'),
                'error'          => __('Error', 'flux360-precision-delete'),
                'no_results'     => __('No results found.', 'flux360-precision-delete'),
                'redirect_target' => __('Redirect Target URL:', 'flux360-precision-delete')
            ]
        ]);
    }

    private function get_current_admin_lang() {
        if (defined('ICL_LANGUAGE_CODE')) {
            return ICL_LANGUAGE_CODE;
        } elseif (function_exists('pll_current_language')) {
            return pll_current_language();
        }
        return '';
    }
}
