<?php

namespace SmartDeleteManager\Database;

if (!defined('ABSPATH')) {
    exit;
}

class Query {

    /**
     * Search for posts based on criteria.
     *
     * @param string $term Search term
     * @param string $mode 'name', 'sku', or 'auto'
     * @param string $match_type 'exact' or 'starts' (or 'contains' implicit)
     * @param array $post_types List of post types
     * @return array List of matched Post IDs
     */
    public function search($term, $mode, $match_type, $post_types) {
        global $wpdb;

        $matched_ids = [];

        // Cache Key Generation
        $cache_key = 'fsdm_search_' . md5($term . $mode . $match_type . serialize($post_types));
        $cache_group = 'smart_delete_manager';
        $cached_results = wp_cache_get($cache_key, $cache_group);

        if (false !== $cached_results) {
            return $cached_results;
        }

        // SKU Search
        if ($mode === 'sku' || $mode === 'auto') {
            // phpcs:disable WordPress.DB.DirectDatabaseQuery
            $sku_matches = $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value = %s", $term));
            // phpcs:enable
            if (!empty($sku_matches)) {
                $matched_ids = array_merge($matched_ids, $sku_matches);
            }
        }

        // Name Search (if no SKU match or mode allows)
        if (($mode === 'name' || $mode === 'auto') && empty($matched_ids)) {
            // Safe Placeholders for IN clause
            $type_placeholders = implode(',', array_fill(0, count($post_types), '%s'));

            // COMBINE SEARCH TERM ARGS
            $args = array_merge([$match_type === 'exact' ? $term : ($match_type === 'starts' ? $wpdb->esc_like($term) . '%' : '%' . $wpdb->esc_like($term) . '%')], $post_types);

            // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
            if ($match_type === 'exact') {
                $name_matches = $wpdb->get_col($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_status != 'trash' AND post_type IN ($type_placeholders)", 
                    $args
                ));
            } else {
                $name_matches = $wpdb->get_col($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE %s AND post_status != 'trash' AND post_type IN ($type_placeholders)", 
                    $args
                ));
            }
            // phpcs:enable

            if (!empty($name_matches)) {
                $matched_ids = array_merge($matched_ids, $name_matches);
            }
        }

        $final_ids = array_unique($matched_ids);
        wp_cache_set($cache_key, $final_ids, $cache_group, 300); // Cache for 5 minutes

        return $final_ids;
    }
}
