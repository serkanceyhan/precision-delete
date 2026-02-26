<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Page {

    public function render() {
        if (!current_user_can('fsdm_use_plugin')) {
            return;
        }

        // Logic to get active languages for the view
        $fsdm_languages = $this->get_active_languages();

        // Include the view file. 
        include FSDM_PATH . 'views/admin-main.php';
    }

    private function get_active_languages() {
        $languages = [];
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
        return $languages;
    }
}
