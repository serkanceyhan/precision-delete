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

        // Logic to get active languages and public post types for the view
        $fsdm_languages      = self::get_active_languages();
        $fsdm_post_types     = $this->get_available_post_types();
        $fsdm_stock_statuses = array_key_exists('product', $fsdm_post_types) ? \SmartDeleteManager\Database\Query::get_stock_status_options() : [];

        // Include the view file. 
        include FSDM_PATH . 'views/admin-main.php';
    }

    private function get_available_post_types() {
        $objects = get_post_types(['public' => true], 'objects');
        $types   = [];
        if (is_array($objects)) {
            foreach ($objects as $slug => $obj) {
                if ('attachment' === $slug) {
                    continue;
                }
                $types[$slug] = $obj->labels->name ?? $slug;
            }
        }
        return $types;
    }

    public static function get_active_languages() {
        $languages = [];
        if (defined('ICL_SITEPRESS_VERSION')) {
            global $sitepress;

            // The frontend language switcher filter requires the main query.
            $raw = is_callable([$sitepress, 'get_active_languages']) ? $sitepress->get_active_languages() : [];
            foreach ((array) $raw as $key => $lang) {
                $code = $lang['language_code'] ?? $lang['code'] ?? $key;
                if (is_string($code) && '' !== $code) {
                    $languages[$code] = $lang['translated_name'] ?? $lang['display_name'] ?? $lang['native_name'] ?? $code;
                }
            }
        } elseif (function_exists('pll_languages_list')) {
            $codes = pll_languages_list(['fields' => 'slug']);
            $names = pll_languages_list(['fields' => 'name']);
            foreach ($codes as $index => $code) {
                $languages[$code] = $names[$index] ?? $code;
            }
        }
        return $languages;
    }
}
