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
        $fsdm_languages      = $this->get_active_languages();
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
        } elseif (function_exists('pll_languages_list')) {
            $raw = pll_languages_list(['fields' => []]);
            if (is_array($raw)) {
                foreach ($raw as $lang) {
                    if (is_object($lang) && isset($lang->slug, $lang->name)) {
                        $languages[$lang->slug] = $lang->name;
                    } elseif (is_array($lang) && isset($lang['slug'], $lang['name'])) {
                        $languages[$lang['slug']] = $lang['name'];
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
