<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Page {

    public function render() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Logic to get active languages for the view
        $smart_delete_manager_languages = $this->get_active_languages();

        // Include the view file. 
        include SMART_DELETE_MANAGER_PATH . 'views/admin-main.php';
    }

    private function get_active_languages() {
        $languages = [];
        if (defined('ICL_SITEPRESS_VERSION')) {
            $languages = apply_filters('wpml_active_languages', NULL, 'orderby=id&order=desc'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        } elseif (function_exists('pll_the_languages')) {
            $languages = pll_the_languages(['raw' => 1]);
        }
        return $languages;
    }
}
