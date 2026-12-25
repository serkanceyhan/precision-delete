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

    private function is_plugin_screen($hook) {
        if ('edit.php' === $hook) {
            return true;
        }
        return (is_string($hook) && false !== strpos($hook, 'flux360-precision-delete'));
    }

    public function enqueue_styles($hook) {
        if (!$this->is_plugin_screen($hook)) {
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
        if (!$this->is_plugin_screen($hook)) {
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
            'home_host' => strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST)),
            'languages' => $languages,
            'current_lang' => $this->get_current_admin_lang(),
            'strings'  => [
                'translations'         => __('Translations', 'flux360-precision-delete'),
                'trash'                => __('Trash', 'flux360-precision-delete'),
                'delete_perm'          => __('Force Delete', 'flux360-precision-delete'),
                'confirm_trash'        => __('Move selected items to trash?', 'flux360-precision-delete'),
                'confirm_force'        => __('Are you sure you want to PERMANENTLY delete these items? They cannot be restored.', 'flux360-precision-delete'),
                'confirm_force_single' => __('Permanently delete this item? This cannot be undone.', 'flux360-precision-delete'),
                'confirm_force_bulk'   => __('Permanently delete all selected items? This cannot be undone.', 'flux360-precision-delete'),
                'min_length'           => __('Please enter at least 3 characters per line, or leave empty to search using filters.', 'flux360-precision-delete'),
                'deleting'             => __('Processing...', 'flux360-precision-delete'),
                'processing_batch'     => __('Processing batch', 'flux360-precision-delete'),
                'completed'            => __('Completed.', 'flux360-precision-delete'),
                'error'                => __('Error', 'flux360-precision-delete'),
                'action_failed'        => __('Action failed.', 'flux360-precision-delete'),
                'request_failed'       => __('Request failed. Please check your connection and try again.', 'flux360-precision-delete'),
                'no_items_selected'    => __('No items selected.', 'flux360-precision-delete'),
                'no_results'           => __('No results found.', 'flux360-precision-delete'),
                'loading'              => __('Loading items...', 'flux360-precision-delete'),
                'redirect_target'      => __('Redirect Target URL:', 'flux360-precision-delete'),
                'apply_redirect'       => __('Apply Redirect?', 'flux360-precision-delete'),
                'currently'            => __('Currently:', 'flux360-precision-delete'),
                'found_items'          => __('item(s) matched.', 'flux360-precision-delete'),
                'showing_range'        => __('Showing', 'flux360-precision-delete'),
                'of'                   => __('of', 'flux360-precision-delete'),
                'page'                 => __('Page', 'flux360-precision-delete'),
                'prev'                 => __('Previous', 'flux360-precision-delete'),
                'next'                 => __('Next', 'flux360-precision-delete'),
                'preview_cap_notice'   => __('Preview is limited to the first %d matching items. Narrow your Status, Stock Status, Date Range, or Language filters — or process items below and re-run search for remaining results.', 'flux360-precision-delete'),
                'redirect_saved'       => __('301 Redirect saved.', 'flux360-precision-delete'),
                'confirm_del_redirect' => __('Delete selected 301 redirect(s)?', 'flux360-precision-delete'),
                'enter_urls'           => __('Please enter both Source URL and Target URL.', 'flux360-precision-delete'),
                'select_post_type'     => __('Please select at least one content type.', 'flux360-precision-delete'),
                'select_csv_file'      => __('Please choose a .csv file first.', 'flux360-precision-delete'),
                'invalid_csv_ext'      => __('Invalid file type. Please choose a .csv file.', 'flux360-precision-delete'),
                'csv_loaded_summary'   => __('CSV loaded: %1$d identifier(s), %2$d custom 301 target(s).', 'flux360-precision-delete'),
                'csv_truncated'        => __('Row limit (2,000) reached; only the first 2,000 rows were loaded.', 'flux360-precision-delete'),
                'csv_import_summary'   => __('Imported: %1$d, Updated: %2$d, Skipped: %3$d, Conflicts/Invalid: %4$d.', 'flux360-precision-delete'),
                'reload_table'         => __('Reload Table', 'flux360-precision-delete'),
                'self_redirect_error'  => __('Self-redirect blocked: Source URL and Target URL point to the same location.', 'flux360-precision-delete'),
                'direct_loop_error'    => __('Redirect loop detected: Target URL already redirects back to Source URL.', 'flux360-precision-delete'),
                'redirect_saved_warn'  => __('301 Redirect saved with warning:', 'flux360-precision-delete'),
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
