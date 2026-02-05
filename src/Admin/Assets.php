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
        $this->ajax_nonce_action = 'sdm_nonce';
        $this->ajax_nonce_name = 'security';
    }

    public function enqueue_styles($hook) {
        if ('toplevel_page_smart-delete-manager' !== $hook) {
            return;
        }

        wp_enqueue_style(
            $this->plugin_name . '-css', 
            SMART_DELETE_MANAGER_URL . 'assets/css/admin.css', 
            [], 
            $this->version, 
            'all'
        );
    }

    public function enqueue_scripts($hook) {
        if ('toplevel_page_smart-delete-manager' !== $hook) {
            return;
        }

        wp_enqueue_script(
            $this->plugin_name . '-js', 
            SMART_DELETE_MANAGER_URL . 'assets/js/admin.js', 
            ['jquery'], 
            $this->version, 
            true
        );

        $languages = []; 
        // Note: Duplication of logic with Page::get_active_languages. 
        // ideally kept in a helper or passed down. For now simpler to re-fetch or keep empty if JS doesn't strictly need it to load config.
        // Actually JS needs it for filters.
        if (defined('ICL_SITEPRESS_VERSION')) {
            $languages = apply_filters('wpml_active_languages', NULL, 'orderby=id&order=desc'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        } elseif (function_exists('pll_the_languages')) {
            $languages = pll_the_languages(['raw' => 1]);
        }

        wp_localize_script($this->plugin_name . '-js', 'sdm_vars', [
            'ajaxurl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce($this->ajax_nonce_action),
            'languages' => $languages,
            'current_lang' => $this->get_current_admin_lang(),
            'strings'  => [
                'translations'   => __('Çeviriler', 'smart-delete-manager'),
                'add'            => __('Ekle', 'smart-delete-manager'),
                'added'          => __('Eklendi', 'smart-delete-manager'),
                'selected_added' => __('Seçilenler sepete eklendi!', 'smart-delete-manager'),
                'trash_confirm'  => __('Sepetteki tüm öğeler çöpe atılacak ve yönlendirilecek. Devam etmek istiyor musunuz?', 'smart-delete-manager'),
                'confirm_delete' => __('Bu öğeleri silmek istediğinizden emin misiniz?', 'smart-delete-manager'),
                'deleting'       => __('Siliniyor...', 'smart-delete-manager'),
                'deleted'        => __('Silindi', 'smart-delete-manager'),
                'error'          => __('Hata', 'smart-delete-manager'),
                'no_results'     => __('Sonuç bulunamadı.', 'smart-delete-manager')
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
