<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class TrashPage {

    public function render() {
        if (!current_user_can('fsdm_use_plugin')) {
            return;
        }

        global $wpdb;

        $fsdm_cache_key   = 'fsdm_trash_list';
        $fsdm_cache_group = 'fsdm_admin';
        $fsdm_trash_items = wp_cache_get($fsdm_cache_key, $fsdm_cache_group);

        if (false === $fsdm_trash_items) {
            // Direct SQL query to bypass filters that hide trashed items on some stores.
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
            $fsdm_trash_items = $wpdb->get_results(
                "SELECT ID, post_title, post_type, post_modified
                 FROM {$wpdb->posts}
                 WHERE post_status = 'trash'
                 AND post_type IN ('post', 'page', 'product', 'attachment')
                 ORDER BY post_modified DESC
                 LIMIT 200"
            );
            // phpcs:enable
            wp_cache_set($fsdm_cache_key, $fsdm_trash_items, $fsdm_cache_group, 30);
        }

        include FSDM_PATH . 'views/admin-trash.php';
    }
}
