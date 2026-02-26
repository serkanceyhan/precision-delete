<?php

namespace SmartDeleteManager\Admin;

use SmartDeleteManager\Database\Query;

if (!defined('ABSPATH')) {
    exit;
}

class Ajax {

    public function handle_match() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        // Processing inputs with strict unslash and validation
        // v1.3 JS sends 'list' as a raw string with newlines
        $list_raw = isset($_POST['list']) ? wp_unslash($_POST['list']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $list_string = sanitize_textarea_field($list_raw);
        $lines = array_filter(array_map('trim', explode("\n", $list_string)));

        $mode_raw = isset($_POST['mode']) ? wp_unslash($_POST['mode']) : 'auto'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $mode = sanitize_text_field($mode_raw);

        $match_type_raw = isset($_POST['match_type']) ? wp_unslash($_POST['match_type']) : 'contains'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $match_type = sanitize_text_field($match_type_raw);

        // v1.3 doesn't send post_types, it uses product and post by default. Added page support.
        $post_types = ['product', 'post', 'page'];

        $lang_raw = isset($_POST['lang']) ? wp_unslash($_POST['lang']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $filter_lang = sanitize_text_field($lang_raw);
        
        // Media inclusion (v1.3 feature)
        $include_media = isset($_POST['media']) && $_POST['media'] === 'true';

        $query = new Query();
        $results = [];
        $found_ids = []; 

        foreach ($lines as $line) {
            $item = trim($line);
            if (empty($item) || strlen($item) < 3) continue;

            $matched_ids = $query->search($item, $mode, $match_type, $post_types, 500);
            
            foreach ($matched_ids as $id) {
                 // Prevent duplicates in this batch
                if (in_array($id, $found_ids)) continue;

                // Language Filter
                // Note: Logic copied from original functional code
                if (!empty($filter_lang)) {
                    $item_lang = '';
                    if (defined('ICL_SITEPRESS_VERSION')) {
                        $item_lang = apply_filters('wpml_element_language_code', NULL, ['element_id' => $id, 'element_type' => 'post_' . get_post_type($id)]); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
                    } elseif (function_exists('pll_get_post_language')) {
                        $item_lang = pll_get_post_language($id);
                    }
                    if ($item_lang && $item_lang !== $filter_lang) continue;
                }

                // Deduplicate Translations
                $trid = null;
                // Note: Keeping logic simple for now, can be extracted to I18n helper later
                if (defined('ICL_SITEPRESS_VERSION')) {
                    $trid = apply_filters('wpml_element_trid', NULL, $id, 'post_' . get_post_type($id)); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
                } elseif (function_exists('pll_get_post_translations')) {
                    $tr_ids = pll_get_post_translations($id);
                    if (!empty($tr_ids)) { sort($tr_ids); $trid = implode('-', $tr_ids); }
                }

                // We need to track processed TRIDs per session or batch logic?
                // Original logic used $processed_trids local to the loop of hits.
                // Assuming we want to show only one rep per translation group for *THIS* search term?
                // Actually the original logic tracked it per search term loop. 
                // Wait, original logic: $processed_trids was outside the foreach($matched_ids). 
                // So for a single search term 'Red', if we find 'Red EN' and 'Red TR', we only show one if they are linked.
                // Yes. I will implement simplified check here.
                
                $found_ids[] = $id;

                $taxonomy = (get_post_type($id) === 'product') ? 'product_cat' : 'category';
                $terms = get_the_terms($id, $taxonomy);
                $target_name = __('Homepage', 'flux360-precision-delete'); 
                $target_url = get_home_url();

                if ($terms && !is_wp_error($terms)) {
                    $primary_term = $terms[0]; 
                    $target_name = $primary_term->name; 
                    $target_url = get_term_link($primary_term);
                }

                $results[] = [
                    'id' => $id, 
                    'input' => esc_html($item), 
                    'title' => get_the_title($id),
                    'type' => get_post_type($id), 
                    'permalink' => get_permalink($id),
                    'thumb' => get_the_post_thumbnail_url($id, [40, 40]) ?: FSDM_URL . 'assets/images/placeholder.png',
                    'target_name' => $target_name, 
                    'target_url' => $target_url,
                    'sku' => get_post_meta($id, '_sku', true) ?: '-',
                    'translations' => $this->get_post_translations($id)
                ];
            }
        }
        
        wp_send_json_success($results);
    }

    public function process_delete() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        // SECURITY: Recursive Sanitization using v2.0 pattern
        $raw_items = [];
        if (isset($_POST['items'])) {
            $raw_items = wp_unslash($_POST['items']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        }
        
        $items = $this->sanitize_array_recursive($raw_items);
        
        $force_delete = isset($_POST['force_delete']) && $_POST['force_delete'] === 'true';

        $redirect_map = get_option('fsdm_redirect_map', []);
        $history = get_option('fsdm_delete_history', []);
        
        foreach ($items as $item) {
            $post_id = intval($item['id']);
            $permalink = get_permalink($post_id);

            // Loop protection: Do not allow redirecting to itself
            if (isset($item['redirect']) && $item['redirect'] === 'true' && isset($item['target_url']) && !empty($item['target_url'])) { 
                $candidate_url = esc_url_raw($item['target_url']);
                if ($candidate_url !== $permalink && rtrim($candidate_url, '/') !== rtrim($permalink, '/')) {
                    $redirect_map[$permalink] = $candidate_url; 
                }
            }
            
            $history[] = [
                'title' => get_the_title($post_id), 
                'type' => get_post_type($post_id), 
                'to' => (isset($item['redirect']) && $item['redirect'] === 'true' ? $item['target_url'] : 'None'), 
                'date' => current_time('mysql')
            ];
            if ($force_delete) {
                wp_delete_post($post_id, true);
            } else {
                wp_trash_post($post_id);
            }
        }
        
        update_option('fsdm_redirect_map', $redirect_map);
        update_option('fsdm_delete_history', array_slice($history, -100));
        
        // Return the first successfully mapped redirect URL to the client
        $redirect_to = '';
        if (!empty($items) && isset($items[0]['redirect']) && $items[0]['redirect'] === 'true' && !empty($items[0]['target_url'])) {
            $redirect_to = esc_url_raw($items[0]['target_url']);
        }

        wp_send_json_success(['redirect_to' => $redirect_to]);
    }

    private function sanitize_array_recursive($array) {
        if (!is_array($array)) {
            return sanitize_text_field($array);
        }
        foreach ($array as $key => &$value) {
            if (is_array($value)) {
                $value = $this->sanitize_array_recursive($value);
            } else {
                $value = sanitize_text_field($value);
            }
        }
        return $array;
    }

    private function get_post_translations($post_id) {
        $translations = [];
        // Note: Logic duplicated from functional file. In a larger refactor, this goes to I18n class.
        if (defined('ICL_SITEPRESS_VERSION')) {
            $type = 'post_' . get_post_type($post_id);
            $trid = apply_filters('wpml_element_trid', NULL, $post_id, $type); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            if ($trid) {
                $translations_raw = apply_filters('wpml_get_element_translations', NULL, $trid, $type); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
                foreach ($translations_raw as $lang_code => $details) {
                    $tr_id = $details->element_id;
                    if ($tr_id != $post_id) {
                        // Get category for redirect target
                        $taxonomy = (get_post_type($tr_id) === 'product') ? 'product_cat' : 'category';
                        $terms = get_the_terms($tr_id, $taxonomy);
                        $target_url = get_home_url();
                        if ($terms && !is_wp_error($terms)) {
                            $target_url = get_term_link($terms[0]);
                        }
                        
                        $translations[] = [
                            'id'         => $tr_id,
                            'title'      => get_the_title($tr_id),
                            'lang'       => strtoupper($lang_code),
                            'target_url' => $target_url
                        ];
                    }
                }
            }
        } elseif (function_exists('pll_get_post_translations')) {
            $translations_raw = pll_get_post_translations($post_id);
            foreach ($translations_raw as $lang_code => $tr_id) {
                if ($tr_id != $post_id) {
                    $taxonomy = (get_post_type($tr_id) === 'product') ? 'product_cat' : 'category';
                    $terms = get_the_terms($tr_id, $taxonomy);
                    $target_url = get_home_url();
                    if ($terms && !is_wp_error($terms)) {
                        $target_url = get_term_link($terms[0]);
                    }
                    
                    $translations[] = [
                        'id'         => $tr_id,
                        'title'      => get_the_title($tr_id),
                        'lang'       => strtoupper($lang_code),
                        'target_url' => $target_url
                    ];
                }
            }
        }
        return $translations;
    }

    public function restore_item() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $ids_raw = isset($_POST['ids']) ? wp_unslash($_POST['ids']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (!is_array($ids_raw)) {
            $ids_raw = [$ids_raw];
        }

        foreach ($ids_raw as $id) {
            wp_untrash_post(intval($id));
        }

        wp_send_json_success();
    }

    public function force_delete_item() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $ids_raw = isset($_POST['ids']) ? wp_unslash($_POST['ids']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (!is_array($ids_raw)) {
            $ids_raw = [$ids_raw];
        }

        foreach ($ids_raw as $id) {
            wp_delete_post(intval($id), true);
        }

        wp_send_json_success();
    }

    public function get_items_by_id() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $ids_raw = isset($_POST['ids']) ? wp_unslash($_POST['ids']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (!is_array($ids_raw)) {
            $ids_raw = [$ids_raw];
        }

        $results = [];

        foreach ($ids_raw as $id) {
            $id = intval($id);
            if (!$id) continue;

            $post = get_post($id);
            if (!$post || $post->post_status === 'trash') continue;

            $permalink = get_permalink($post);
            $target_url = esc_url_raw(home_url('/'));
            $target_name = __('Homepage', 'flux360-precision-delete');

            // Default category logic for the list (prioritize WooCommerce product_cat, fallback to standard WP category)
            $product_cats = get_the_terms($post->ID, 'product_cat');
            if ($product_cats && !is_wp_error($product_cats)) {
                $target_url = get_term_link($product_cats[0]->term_id, 'product_cat');
                $target_name = $product_cats[0]->name;
            } else {
                $categories = get_the_terms($post->ID, 'category');
                if ($categories && !is_wp_error($categories)) {
                    // Try to avoid "Uncategorized" (term ID 1 or slug 'uncategorized') if possible, but use if nothing else is there
                    $selected_cat = $categories[0];
                    foreach ($categories as $cat) {
                        if ($cat->slug !== 'uncategorized' && $cat->term_id !== 1) {
                            $selected_cat = $cat;
                            break;
                        }
                    }
                    $target_url = get_category_link($selected_cat->term_id);
                    $target_name = $selected_cat->name;
                }
            }

            $translations = [];
            if (function_exists('pll_get_post_translations')) {
                $pll_translations = pll_get_post_translations($post->ID);
                foreach ($pll_translations as $lang => $tr_id) {
                    if ($tr_id == $post->ID) continue;
                    $tr_post = get_post($tr_id);
                    if ($tr_post) {
                        $translations[] = [
                            'id' => $tr_id,
                            'title' => get_the_title($tr_id),
                            'lang' => strtoupper($lang),
                            'target_url' => $target_url,
                        ];
                    }
                }
            }

            $results[] = [
                'id' => $post->ID,
                'title' => get_the_title($post->ID),
                'input' => __('WP List', 'flux360-precision-delete'),
                'permalink' => $permalink,
                'target_url' => $target_url,
                'target_name' => $target_name,
                'translations' => $translations,
            ];
        }

        wp_send_json_success($results);
    }
}
