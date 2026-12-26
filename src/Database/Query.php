<?php

namespace SmartDeleteManager\Database;

if (!defined('ABSPATH')) {
    exit;
}

class Query {

    /**
     * Get current cache salt so search caches can be invalidated cleanly across object cache backends.
     *
     * @return string
     */
    private static function get_cache_salt() {
        $cache_group = 'smart_delete_manager';
        $salt = wp_cache_get('fsdm_search_salt', $cache_group);
        if (false === $salt) {
            $salt = (string) time();
            wp_cache_set('fsdm_search_salt', $salt, $cache_group, 3600);
        }
        return $salt;
    }

    /**
     * Invalidate all search and trash list caches after content mutations.
     *
     * @return void
     */
    public static function invalidate_cache() {
        $new_salt = (string) microtime(true);
        wp_cache_set('fsdm_search_salt', $new_salt, 'smart_delete_manager', 3600);
        wp_cache_delete('fsdm_trash_list', 'fsdm_admin');
    }

    /**
     * Return supported WooCommerce stock status options (key => localized label).
     *
     * @return array
     */
    public static function get_stock_status_options() {
        if (function_exists('wc_get_product_stock_status_options')) {
            $options = wc_get_product_stock_status_options();
            if (is_array($options) && !empty($options)) {
                return $options;
            }
        }

        return [
            'instock'     => __('In Stock', 'flux360-precision-delete'),
            'outofstock'  => __('Out of Stock', 'flux360-precision-delete'),
            'onbackorder' => __('On Backorder', 'flux360-precision-delete'),
        ];
    }

    /**
     * Sanitize search filter inputs consistently across term and filter-only queries.
     *
     * @param array $filters Raw filters.
     * @return array
     */
    private function normalize_filters($filters) {
        $allowed_stocks = array_keys(self::get_stock_status_options());
        $raw_stock = isset($filters['stock_status']) ? sanitize_key($filters['stock_status']) : '';

        return [
            'status'       => isset($filters['status']) ? sanitize_key($filters['status']) : '',
            'date_from'    => isset($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from']) ? $filters['date_from'] : '',
            'date_to'      => isset($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to']) ? $filters['date_to'] : '',
            'stock_status' => in_array($raw_stock, $allowed_stocks, true) ? $raw_stock : '',
        ];
    }

    /**
     * Build parameterized WHERE fragments and arguments for post type, status, date, and stock status.
     *
     * @param array $post_types Sanitized post type slugs.
     * @param array $filters Normalized filter array.
     * @return array ['where_sql' => string, 'args' => array]
     */
    private function build_filter_clauses($post_types, $filters) {
        global $wpdb;

        $type_placeholders = implode(',', array_fill(0, count($post_types), '%s'));
        $where_sql = "p.post_type IN ($type_placeholders)";
        $args = $post_types;

        if (!empty($filters['status']) && 'any' !== $filters['status']) {
            $where_sql .= ' AND p.post_status = %s';
            $args[] = $filters['status'];
        } else {
            $where_sql .= " AND p.post_status NOT IN ('trash', 'auto-draft')";
        }

        if (!empty($filters['date_from'])) {
            $where_sql .= ' AND p.post_date >= %s';
            $args[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where_sql .= ' AND p.post_date <= %s';
            $args[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['stock_status'])) {
            // EXISTS prevents duplicate rows if multiple _stock_status postmeta entries exist.
            $where_sql .= " AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_stock WHERE pm_stock.post_id = p.ID AND pm_stock.meta_key = '_stock_status' AND pm_stock.meta_value = %s)";
            $args[] = $filters['stock_status'];
        }

        return [
            'where_sql' => $where_sql,
            'args'      => $args,
        ];
    }

    /**
     * Resolve post IDs matching a full URL or root-relative path while honoring active filter clauses.
     *
     * @param string $term Full URL or '/path'.
     * @param array  $clauses Output of build_filter_clauses().
     * @param int    $limit Max IDs.
     * @return array
     */
    private function resolve_url_matches($term, $clauses, $limit) {
        global $wpdb;

        $full_url = (0 === strpos($term, '/')) ? home_url($term) : $term;
        $candidate_ids = [];

        $query_str = wp_parse_url($full_url, PHP_URL_QUERY);
        if (is_string($query_str) && '' !== $query_str) {
            $query_vars = [];
            parse_str($query_str, $query_vars);
            foreach (['p', 'page_id'] as $id_key) {
                if (!empty($query_vars[$id_key]) && is_numeric($query_vars[$id_key])) {
                    $candidate_ids[] = intval($query_vars[$id_key]);
                }
            }
        }

        if (empty($candidate_ids) && function_exists('url_to_postid')) {
            $resolved_id = intval(url_to_postid($full_url));
            if ($resolved_id > 0) {
                $candidate_ids[] = $resolved_id;
            }
        }

        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
        if (!empty($candidate_ids)) {
            $candidate_ids = array_values(array_unique(array_filter($candidate_ids)));
            $id_placeholders = implode(',', array_fill(0, count($candidate_ids), '%d'));
            $args = array_merge($candidate_ids, $clauses['args'], [$limit]);
            $sql = "SELECT p.ID
                    FROM {$wpdb->posts} p
                    WHERE p.ID IN ($id_placeholders)
                      AND {$clauses['where_sql']}
                    ORDER BY p.ID DESC
                    LIMIT %d";
            $verified = $wpdb->get_col($wpdb->prepare($sql, $args));
            if (!empty($verified)) {
                return array_values(array_unique(array_map('intval', $verified)));
            }
        }

        // Fallback for non-published statuses (draft/private) or custom permalinks: match post_name from final URL segment.
        $path = trim((string) wp_parse_url($full_url, PHP_URL_PATH), '/');
        if ('' !== $path) {
            $segments = explode('/', $path);
            $slug = sanitize_title(rawurldecode((string) end($segments)));
            if ('' !== $slug) {
                $args = array_merge([$slug], $clauses['args'], [$limit]);
                $sql = "SELECT p.ID
                        FROM {$wpdb->posts} p
                        WHERE p.post_name = %s
                          AND {$clauses['where_sql']}
                        ORDER BY p.ID DESC
                        LIMIT %d";
                $slug_matches = $wpdb->get_col($wpdb->prepare($sql, $args));
                if (!empty($slug_matches)) {
                    return array_values(array_unique(array_map('intval', $slug_matches)));
                }
            }
        }
        // phpcs:enable

        return [];
    }

    /**
     * Search for posts based on criteria.
     *
     * @param string $term Search term.
     * @param string $mode 'name', 'sku', or 'auto'.
     * @param string $match_type 'exact', 'starts', or 'contains'.
     * @param array  $post_types List of post types.
     * @param int    $limit Max results.
     * @param array  $filters Optional filters: ['status', 'date_from', 'date_to', 'stock_status'].
     * @return array List of matched Post IDs.
     */
    public function search($term, $mode, $match_type, $post_types, $limit = 500, $filters = []) {
        global $wpdb;

        $post_types = array_values(array_filter(array_map('sanitize_key', (array) $post_types)));
        if (empty($post_types) || '' === trim((string) $term)) {
            return [];
        }

        $limit = max(1, min(1000, intval($limit)));
        $normalized = $this->normalize_filters($filters);

        $matched_ids = [];

        // Cache Key Generation (with invalidation salt)
        $cache_salt = self::get_cache_salt();
        $cache_key = 'fsdm_search_' . md5(
            $cache_salt . '|' . $term . '|' . $mode . '|' . $match_type . '|' .
            wp_json_encode($post_types) . '|' . $limit . '|' .
            $normalized['status'] . '|' . $normalized['date_from'] . '|' .
            $normalized['date_to'] . '|' . $normalized['stock_status']
        );
        $cache_group = 'smart_delete_manager';
        $cached_results = wp_cache_get($cache_key, $cache_group);

        if (false !== $cached_results && is_array($cached_results)) {
            return $cached_results;
        }

        $clauses = $this->build_filter_clauses($post_types, $normalized);

        // URL / Root-relative path matching (e.g., from CSV exports or direct product/post URLs)
        $trimmed_term = trim((string) $term);
        if (
            0 === stripos($trimmed_term, 'http://') ||
            0 === stripos($trimmed_term, 'https://') ||
            (0 === strpos($trimmed_term, '/') && 0 !== strpos($trimmed_term, '//'))
        ) {
            $url_matches = $this->resolve_url_matches($trimmed_term, $clauses, $limit);
            wp_cache_set($cache_key, $url_matches, $cache_group, 300);
            return $url_matches;
        }

        // SKU Search (joined with wp_posts to exclude trashed/auto-draft items and respect selected post types)
        if ($mode === 'sku' || $mode === 'auto') {
            $sku_value = $term;
            $sku_operator = '=';
            if ($match_type === 'starts') {
                $sku_operator = 'LIKE';
                $sku_value = $wpdb->esc_like($term) . '%';
            } elseif ($match_type === 'contains') {
                $sku_operator = 'LIKE';
                $sku_value = '%' . $wpdb->esc_like($term) . '%';
            }

            $sku_args = array_merge([$sku_value], $clauses['args'], [$limit]);

            // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
            // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
            $sku_sql = "SELECT DISTINCT pm.post_id
                        FROM {$wpdb->postmeta} pm
                        INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                        WHERE pm.meta_key = '_sku'
                          AND pm.meta_value " . ($sku_operator === '=' ? '= %s' : 'LIKE %s') . "
                          AND {$clauses['where_sql']}
                        ORDER BY p.ID DESC
                        LIMIT %d";
            $sku_matches = $wpdb->get_col($wpdb->prepare($sku_sql, $sku_args));
            // phpcs:enable

            if (!empty($sku_matches)) {
                $matched_ids = array_merge($matched_ids, array_map('intval', $sku_matches));
            }
        }

        // Check if limit reached
        if (count($matched_ids) >= $limit) {
            $final_ids = array_slice(array_values(array_unique($matched_ids)), 0, $limit);
            wp_cache_set($cache_key, $final_ids, $cache_group, 300);
            return $final_ids;
        }

        // Name Search
        if ($mode === 'name' || $mode === 'auto') {
            $remaining_limit = $limit - count($matched_ids);

            $name_term = $match_type === 'exact'
                ? $term
                : ($match_type === 'starts' ? $wpdb->esc_like($term) . '%' : '%' . $wpdb->esc_like($term) . '%');

            $args = array_merge([$name_term], $clauses['args'], [$remaining_limit]);

            // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
            // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
            $name_sql = "SELECT p.ID
                         FROM {$wpdb->posts} p
                         WHERE p.post_title " . ($match_type === 'exact' ? '= %s' : 'LIKE %s') . "
                           AND {$clauses['where_sql']}
                         ORDER BY p.ID DESC
                         LIMIT %d";
            $name_matches = $wpdb->get_col($wpdb->prepare($name_sql, $args));
            // phpcs:enable

            if (!empty($name_matches)) {
                $matched_ids = array_merge($matched_ids, array_map('intval', $name_matches));
            }
        }

        $final_ids = array_values(array_unique($matched_ids));
        wp_cache_set($cache_key, $final_ids, $cache_group, 300); // Cache for 5 minutes

        return $final_ids;
    }

    /**
     * Search posts strictly by filters (status, date range, WooCommerce stock status) without requiring a search term.
     *
     * @param array $post_types List of post types.
     * @param array $filters Optional filters: ['status', 'date_from', 'date_to', 'stock_status'].
     * @param int   $limit Max candidate IDs to return (capped safely).
     * @param int   $before_id Only return posts with an ID below this cursor, when provided.
     * @return array List of matched Post IDs ordered newest first.
     */
    public function search_by_filters($post_types, $filters = [], $limit = 501, $before_id = 0) {
        global $wpdb;

        $post_types = array_values(array_filter(array_map('sanitize_key', (array) $post_types)));
        if (empty($post_types)) {
            return [];
        }

        $limit = max(1, min(2001, intval($limit)));
        $normalized = $this->normalize_filters($filters);

        $cache_salt = self::get_cache_salt();
        $cache_key = 'fsdm_filter_search_' . md5(
            $cache_salt . '|' . wp_json_encode($post_types) . '|' . $limit . '|' . $before_id . '|' .
            $normalized['status'] . '|' . $normalized['date_from'] . '|' .
            $normalized['date_to'] . '|' . $normalized['stock_status']
        );
        $cache_group = 'smart_delete_manager';
        $cached_results = wp_cache_get($cache_key, $cache_group);

        if (false !== $cached_results && is_array($cached_results)) {
            return $cached_results;
        }

        $clauses = $this->build_filter_clauses($post_types, $normalized);
        if ($before_id > 0) {
            $clauses['where_sql'] .= ' AND p.ID < %d';
            $clauses['args'][] = $before_id;
        }
        $args = array_merge($clauses['args'], [$limit]);

        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
        $sql = "SELECT p.ID
                FROM {$wpdb->posts} p
                WHERE {$clauses['where_sql']}
                ORDER BY p.ID DESC
                LIMIT %d";
        $matched_ids = $wpdb->get_col($wpdb->prepare($sql, $args));
        // phpcs:enable

        $final_ids = !empty($matched_ids) ? array_values(array_unique(array_map('intval', $matched_ids))) : [];
        wp_cache_set($cache_key, $final_ids, $cache_group, 300);

        return $final_ids;
    }

    /**
     * Find published products matching the given titles, independent of the admin's language.
     *
     * @param string[] $titles Product titles.
     * @return int[]
     */
    public function find_published_products_by_title($titles) {
        global $wpdb;

        if (!$titles) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($titles), '%s'));
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $sql = "SELECT ID FROM {$wpdb->posts}
                WHERE post_type = 'product' AND post_status = 'publish'
                  AND post_password = '' AND post_title IN ($placeholders)";
        $ids = $wpdb->get_col($wpdb->prepare($sql, $titles));
        // phpcs:enable

        return array_map('intval', $ids);
    }

    /**
     * Check whether an attachment is still referenced by any other non-trashed post.
     *
     * @param int   $attachment_id Attachment post ID.
     * @param array $exclude_ids Post IDs currently being deleted in the same batch.
     * @return bool
     */
    public function is_attachment_used_elsewhere($attachment_id, $exclude_ids = []) {
        global $wpdb;

        $attachment_id = intval($attachment_id);
        if (!$attachment_id) {
            return true;
        }

        $exclude_ids = array_values(array_filter(array_map('intval', (array) $exclude_ids)));
        $exclude_ids[] = $attachment_id;
        $exclude_ids = array_values(array_unique($exclude_ids));
        $excl_placeholders = implode(',', array_fill(0, count($exclude_ids), '%d'));

        // 1. Check featured image (_thumbnail_id)
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
        $thumb_used = $wpdb->get_var($wpdb->prepare(
            "SELECT pm.post_id
             FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = '_thumbnail_id'
               AND pm.meta_value = %s
               AND p.post_status != 'trash'
               AND p.ID NOT IN ($excl_placeholders)
             LIMIT 1",
            array_merge([(string) $attachment_id], $exclude_ids)
        ));
        if ($thumb_used) {
            return true;
        }

        // 2. Check WooCommerce product gallery (_product_image_gallery)
        $gallery_like = '%,' . $wpdb->esc_like((string) $attachment_id) . ',%';
        $gallery_used = $wpdb->get_var($wpdb->prepare(
            "SELECT pm.post_id
             FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = '_product_image_gallery'
               AND CONCAT(',', REPLACE(pm.meta_value, ' ', ''), ',') LIKE %s
               AND p.post_status != 'trash'
               AND p.ID NOT IN ($excl_placeholders)
             LIMIT 1",
            array_merge([$gallery_like], $exclude_ids)
        ));
        if ($gallery_used) {
            return true;
        }

        // 3. Check inline content references (wp-image-{ID} or attachment URL basename)
        $wp_image_marker = '%wp-image-' . $wpdb->esc_like((string) $attachment_id) . '%';
        $content_used = $wpdb->get_var($wpdb->prepare(
            "SELECT ID
             FROM {$wpdb->posts}
             WHERE post_content LIKE %s
               AND post_status NOT IN ('trash', 'auto-draft')
               AND post_type != 'revision'
               AND ID NOT IN ($excl_placeholders)
             LIMIT 1",
            array_merge([$wp_image_marker], $exclude_ids)
        ));
        // phpcs:enable

        return !empty($content_used);
    }
}
