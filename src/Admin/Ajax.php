<?php

namespace SmartDeleteManager\Admin;

use SmartDeleteManager\Database\Query;
use SmartDeleteManager\Frontend\Redirects;
use SmartDeleteManager\Frontend\RedirectSync;

if (!defined('ABSPATH')) {
    exit;
}

class Ajax {

    private const TRASH_REDIRECT_SOURCE = '_fsdm_trash_redirect_source';

    /**
     * Resolve WPML or Polylang language code for a post ID.
     *
     * @param int    $post_id Post ID.
     * @param string $post_type Post type.
     * @return string
     */
    private function get_item_language($post_id, $post_type) {
        if (defined('ICL_SITEPRESS_VERSION')) {
            $lang = apply_filters('wpml_element_language_code', null, ['element_id' => $post_id, 'element_type' => $post_type]); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            return $lang ? (string) $lang : '';
        }
        if (function_exists('pll_get_post_language')) {
            $lang = pll_get_post_language($post_id);
            return $lang ? (string) $lang : '';
        }
        return '';
    }

    /**
     * Filter a search candidate by source language, translation status, and translation group.
     */
    private function get_search_candidate($id, $filter_lang, $translation_filter, &$processed_trids) {
        $post = get_post($id);
        if (!$post) {
            return null;
        }

        $item_lang = ($filter_lang || $translation_filter) ? $this->get_item_language($id, $post->post_type) : '';
        if ($filter_lang && $item_lang && $item_lang !== $filter_lang) {
            return null;
        }

        $translation_status = '';
        if ($translation_filter) {
            if (!$item_lang || $item_lang === $translation_filter['lang']) {
                return null;
            }
            $translations = $this->get_translation_ids($id, $post->post_type);
            $target_id = $translations[$translation_filter['lang']] ?? 0;
            $target_status = $target_id ? get_post_status($target_id) : false;
            $translation_status = $target_status ?: 'missing';
            if (!in_array($translation_status, $translation_filter['statuses'], true)) {
                return null;
            }
        }

        $trid = $this->get_translation_group_id($id, $post->post_type);
        if (null !== $trid) {
            if (isset($processed_trids[$trid])) {
                return null;
            }
            $processed_trids[$trid] = true;
        }

        return [
            'id' => $id,
            'title_key' => $this->title_key($post->post_title),
            'translation_status' => $translation_status,
        ];
    }

    /**
     * Format a matched post row for the admin search table response.
     *
     * @param int    $id Post ID.
     * @param string $input_label Matched input term (empty for filter-only results).
     * @param array  $stock_labels Stock status label lookup map.
     * @param array  $redirect_overrides Optional map of input term => custom 301 target URL.
     * @return array|null
     */
    private function format_matched_item($id, $input_label, $stock_labels, $redirect_overrides = []) {
        $post_type = get_post_type($id);
        if (!$post_type) {
            return null;
        }

        $override_url = '';
        if ('' !== $input_label && !empty($redirect_overrides)) {
            $override_url = $redirect_overrides[$input_label] ?? $redirect_overrides[strtolower($input_label)] ?? '';
        }
        $redirect_info = $override_url
            ? ['name' => __('Custom (CSV)', 'flux360-precision-delete'), 'url' => $override_url]
            : $this->resolve_default_redirect($id, $post_type);

        $thumb = ($post_type === 'attachment')
            ? wp_get_attachment_image_url($id, [40, 40])
            : get_the_post_thumbnail_url($id, [40, 40]);

        $stock_status = '';
        $stock_label  = '';
        if ('product' === $post_type) {
            $stock_status = (string) get_post_meta($id, '_stock_status', true);
            if ($stock_status && isset($stock_labels[$stock_status])) {
                $stock_label = $stock_labels[$stock_status];
            }
        }

        return $this->get_item_details($id, $post_type) + [
            'input'        => $input_label,
            'stock_status' => $stock_status,
            'stock_label'  => $stock_label,
            'thumb'        => $thumb ? $thumb : '',
            'target_name'  => $redirect_info['name'],
            'target_url'   => $redirect_info['url'],
            'custom_target' => '' !== $override_url,
            'sku'          => get_post_meta($id, '_sku', true) ?: '-',
            'translations' => $this->get_post_translations($id),
        ];
    }

    private function get_item_details($id, $post_type, $language = null) {
        $status = (string) get_post_status($id);
        $status_object = get_post_status_object($status);
        $type_object = get_post_type_object($post_type);
        $permalink = (string) get_permalink($id);
        $preview = 'publish' !== $status && current_user_can('edit_post', $id) ? get_preview_post_link($id) : '';

        return [
            'id'           => $id,
            'title'        => get_the_title($id),
            'type'         => $post_type,
            'type_label'   => $type_object->labels->singular_name ?? $post_type,
            'lang'         => strtoupper($language ?? $this->get_item_language($id, $post_type)),
            'status'       => $status,
            'status_label' => $status_object->label ?? $status,
            'permalink'    => esc_url_raw($permalink),
            'view_url'     => esc_url_raw($preview ?: $permalink),
        ];
    }

    private function title_key($title) {
        $title = trim((string) $title);
        return function_exists('mb_strtolower') ? mb_strtolower($title, 'UTF-8') : strtolower($title);
    }

    /**
     * Parse and sanitize optional CSV custom 301 redirect overrides submitted with Smart Search.
     *
     * @return array Map of trimmed identifier => normalized valid target URL.
     */
    private function parse_redirect_overrides() {
        $overrides = [];
        if (!isset($_POST['redirect_overrides'])) {
            return $overrides;
        }

        $raw = wp_unslash($_POST['redirect_overrides']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (is_string($raw) && '' !== trim($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($raw)) {
            return $overrides;
        }

        foreach ($raw as $key => $url) {
            $clean_key = trim(sanitize_text_field((string) $key));
            $clean_url = CsvHelper::normalize_redirect_url((string) $url);
            if ('' !== $clean_key && '' !== $clean_url) {
                $overrides[$clean_key] = $clean_url;
                $overrides[strtolower($clean_key)] = $clean_url;
            }
        }

        return $overrides;
    }

    public function handle_match() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        // Processing inputs with strict unslash and validation
        $list_raw = isset($_POST['list']) ? wp_unslash($_POST['list']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $list_string = sanitize_textarea_field($list_raw);
        $is_filter_only = ('' === trim($list_string));
        $lines = $is_filter_only ? [] : array_values(array_filter(array_map('trim', explode("\n", $list_string))));

        $mode_raw = isset($_POST['mode']) ? wp_unslash($_POST['mode']) : 'auto'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $mode = sanitize_text_field($mode_raw);
        if (!in_array($mode, ['auto', 'sku', 'name'], true)) {
            $mode = 'auto';
        }

        $match_type_raw = isset($_POST['match_type']) ? wp_unslash($_POST['match_type']) : 'contains'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $match_type = sanitize_text_field($match_type_raw);
        if (!in_array($match_type, ['exact', 'contains', 'starts'], true)) {
            $match_type = 'contains';
        }

        $lang_raw = isset($_POST['lang']) ? wp_unslash($_POST['lang']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $filter_lang = sanitize_text_field($lang_raw);

        // Post Types selection (supports CPTs, defaults to product/post/page for backward compatibility)
        $post_types = ['product', 'post', 'page'];
        if (isset($_POST['post_types']) && is_array($_POST['post_types'])) {
            $raw_pts = array_map('sanitize_key', wp_unslash($_POST['post_types'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $valid_public = array_keys(get_post_types(['public' => true]));
            $filtered_pts = array_values(array_intersect($raw_pts, $valid_public));
            if (!empty($filtered_pts)) {
                $post_types = $filtered_pts;
            }
        }

        // Media inclusion
        $include_media = isset($_POST['media']) && $_POST['media'] === 'true';
        if ($include_media && !in_array('attachment', $post_types, true)) {
            $post_types[] = 'attachment';
        }

        // Optional status, date range, and WooCommerce stock status filters
        $status_raw = isset($_POST['status']) ? wp_unslash($_POST['status']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $date_from_raw = isset($_POST['date_from']) ? wp_unslash($_POST['date_from']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $date_to_raw = isset($_POST['date_to']) ? wp_unslash($_POST['date_to']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $stock_status_raw = isset($_POST['stock_status']) ? wp_unslash($_POST['stock_status']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $stock_labels = Query::get_stock_status_options();
        $stock_status = sanitize_key($stock_status_raw);
        if (!array_key_exists($stock_status, $stock_labels)) {
            $stock_status = '';
        }

        $filters = [
            'status'       => sanitize_key($status_raw),
            'date_from'    => sanitize_text_field($date_from_raw),
            'date_to'      => sanitize_text_field($date_to_raw),
            'stock_status' => $stock_status,
        ];

        $page_raw = isset($_POST['page']) ? wp_unslash($_POST['page']) : '1'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $per_page_raw = isset($_POST['per_page']) ? wp_unslash($_POST['per_page']) : '50'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $page = max(1, intval($page_raw));
        $per_page = max(1, min(100, intval($per_page_raw)));
        $preview_cap = 500;

        $target_lang = isset($_POST['translation_lang']) ? sanitize_key(wp_unslash($_POST['translation_lang'])) : '';
        $translation_filter = [];
        if ('' !== $target_lang) {
            if (!isset(Page::get_active_languages()[$target_lang]) || $target_lang === $filter_lang) {
                wp_send_json_error(__('Choose an active target language that differs from the source language.', 'flux360-precision-delete'));
            }
            $status = isset($_POST['translation_status']) ? sanitize_key(wp_unslash($_POST['translation_status'])) : '';
            $statuses = ['missing', 'draft', 'trash'];
            $translation_filter = [
                'lang' => $target_lang,
                'statuses' => in_array($status, $statuses, true) ? [$status] : $statuses,
            ];
        }

        $query = new Query();
        $candidates = [];
        $input_counts = [];
        $truncated = false;

        if ($is_filter_only) {
            [$candidates, $truncated] = $this->find_filtered_candidates($query, $post_types, $filters, $filter_lang, $translation_filter, $preview_cap);
        } else {
            foreach (array_unique($lines) as $item) {
                $item_len = function_exists('mb_strlen') ? mb_strlen($item, 'UTF-8') : strlen($item);
                if ($item_len < 3) {
                    continue;
                }

                $matched_ids = $query->search($item, $mode, $match_type, $post_types, $preview_cap + 1, $filters);
                $truncated = $truncated || count($matched_ids) > $preview_cap;
                $matched_ids = array_slice($matched_ids, 0, $preview_cap);
                _prime_post_caches($matched_ids, false, false);

                $processed_trids = [];
                $input_counts[$item] = 0;
                foreach ($matched_ids as $id) {
                    $candidate = $this->get_search_candidate($id, $filter_lang, $translation_filter, $processed_trids);
                    if ($candidate) {
                        $candidates[] = $candidate + ['input' => $item];
                        $input_counts[$item]++;
                    }
                }
            }
        }

        $title_ids = [];
        $unique_ids = [];
        foreach ($candidates as $candidate) {
            $id = $candidate['id'];
            $unique_ids[$id] = true;
            if ('' !== $candidate['title_key']) {
                $title_ids[$candidate['title_key']][$id] = true;
            }
        }

        $total = count($candidates);
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page = min($page, $total_pages);
        $page_candidates = array_slice($candidates, ($page - 1) * $per_page, $per_page);
        $redirect_overrides = $is_filter_only ? [] : $this->parse_redirect_overrides();
        $results = [];

        foreach ($page_candidates as $candidate) {
            $input = $candidate['input'] ?? '';
            $formatted = $this->format_matched_item($candidate['id'], $input, $stock_labels, $redirect_overrides);
            if ($formatted) {
                $results[] = $formatted + [
                    'input_count' => $input_counts[$input] ?? 0,
                    'duplicate_title' => count($title_ids[$candidate['title_key']] ?? []) > 1,
                    'translation_status' => $candidate['translation_status'],
                    'translation_lang' => strtoupper($target_lang),
                ];
            }
        }

        wp_send_json_success([
            'mode'        => $is_filter_only ? 'filter' : 'term',
            'items'       => $results,
            'total'       => $total,
            'unique_total' => count($unique_ids),
            'input_count' => count($input_counts),
            'unmatched_inputs' => array_map('strval', array_keys(array_filter($input_counts, static function ($count) {
                return 0 === $count;
            }))),
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => $total_pages,
            'truncated'   => $truncated,
            'cap'         => $preview_cap,
        ]);
    }

    private function find_filtered_candidates($query, $post_types, $filters, $filter_lang, $translation_filter, $preview_cap) {
        $candidates = [];
        $processed_trids = [];
        $before_id = 0;
        $batch_size = 250;
        $has_languages = $filter_lang || defined('ICL_SITEPRESS_VERSION') || function_exists('pll_languages_list');
        // Translation status can be sparse. Scan past the first page of unfiltered IDs.
        $scan_limit = $translation_filter ? 5000 : ($has_languages ? 1001 : $preview_cap + 1);

        for ($scanned = 0; $scanned < $scan_limit; $scanned += $batch_size) {
            $limit = min($batch_size, $scan_limit - $scanned);
            $ids = $query->search_by_filters($post_types, $filters, $limit, $before_id);
            _prime_post_caches($ids, false, false);

            foreach ($ids as $id) {
                $candidate = $this->get_search_candidate($id, $filter_lang, $translation_filter, $processed_trids);
                if ($candidate) {
                    if (count($candidates) === $preview_cap) {
                        return [$candidates, true];
                    }
                    $candidates[] = $candidate;
                }
            }

            if (count($ids) < $limit) {
                return [$candidates, false];
            }
            $before_id = end($ids);
        }

        return [$candidates, true];
    }

    public function process_delete() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $raw_items = [];
        if (isset($_POST['items'])) {
            $raw_items = wp_unslash($_POST['items']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        }

        if (!is_array($raw_items)) {
            wp_send_json_error(__('Invalid items payload.', 'flux360-precision-delete'));
        }

        $items = $this->sanitize_array_recursive($raw_items);
        $force_delete = isset($_POST['force_delete']) && $_POST['force_delete'] === 'true';
        $delete_attached_media = isset($_POST['delete_attached_media']) && $_POST['delete_attached_media'] === 'true';

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }

        $history = get_option('fsdm_delete_history', []);
        if (!is_array($history)) {
            $history = [];
        }

        $query = new Query();
        $processed = 0;
        $skipped   = 0;
        $deleted_media = 0;
        $errors    = [];
        $redirect_to = '';
        $candidate_media_ids = [];
        $deleted_post_ids = [];

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }

            $post_id = intval($item['id']);
            $post = get_post($post_id);
            if (!$post) {
                $skipped++;
                continue;
            }

            // Per-post authorization check
            if (!current_user_can('delete_post', $post_id)) {
                $skipped++;
                $errors[] = sprintf(
                    /* translators: %s: post title */
                    __('Permission denied for: %s', 'flux360-precision-delete'),
                    get_the_title($post_id)
                );
                continue;
            }

            $post_type = $post->post_type;

            // WordPress permanently deletes attachments when wp_trash_post() is called without MEDIA_TRASH
            if ($post_type === 'attachment' && !$force_delete && (!defined('MEDIA_TRASH') || !MEDIA_TRASH)) {
                $skipped++;
                $errors[] = sprintf(
                    /* translators: %s: attachment title */
                    __('Media item "%s" cannot be moved to Trash because MEDIA_TRASH is disabled. Use Force Delete instead.', 'flux360-precision-delete'),
                    get_the_title($post_id)
                );
                continue;
            }

            // Collect attached media IDs before deletion (featured image + WC product gallery)
            if ($force_delete && $delete_attached_media && $post_type !== 'attachment') {
                $thumb_id = intval(get_post_meta($post_id, '_thumbnail_id', true));
                if ($thumb_id > 0) {
                    $candidate_media_ids[] = $thumb_id;
                }
                $gallery_raw = get_post_meta($post_id, '_product_image_gallery', true);
                if (!empty($gallery_raw) && is_string($gallery_raw)) {
                    foreach (explode(',', $gallery_raw) as $gid) {
                        $gid = intval(trim($gid));
                        if ($gid > 0) {
                            $candidate_media_ids[] = $gid;
                        }
                    }
                }
            }

            $permalink = get_permalink($post_id);
            $title = get_the_title($post_id);
            $apply_redirect = isset($item['redirect']) && $item['redirect'] === 'true' && !empty($item['target_url']);
            $candidate_url = $apply_redirect ? esc_url_raw($item['target_url']) : '';

            // Perform deletion first so we only record redirect/history if delete succeeded
            if ($force_delete) {
                $deleted = ($post_type === 'attachment')
                    ? wp_delete_attachment($post_id, true)
                    : wp_delete_post($post_id, true);
            } else {
                $deleted = wp_trash_post($post_id);
            }

            if (!$deleted) {
                $skipped++;
                $errors[] = sprintf(
                    /* translators: %s: post title */
                    __('Failed to delete: %s', 'flux360-precision-delete'),
                    $title
                );
                continue;
            }

            $processed++;
            $deleted_post_ids[] = $post_id;
            $recorded_target = 'None';

            // Loop protection: Do not allow redirecting to itself
            if ($apply_redirect && !empty($candidate_url) && $permalink) {
                if (rtrim($candidate_url, '/') !== rtrim($permalink, '/')) {
                    RedirectSync::save_rule($permalink, $candidate_url, $redirect_map);
                    if (!$force_delete && 'trash' === get_post_status($post_id)) {
                        update_post_meta($post_id, self::TRASH_REDIRECT_SOURCE, $permalink);
                    }
                    $recorded_target = $candidate_url;
                    if ('' === $redirect_to) {
                        $redirect_to = $candidate_url;
                    }
                }
            }

            $history[] = [
                'title' => $title,
                'type'  => $post_type,
                'to'    => $recorded_target,
                'date'  => current_time('mysql'),
            ];
        }

        // Safely clean up unused featured & gallery attachments after posts are deleted
        if ($force_delete && $delete_attached_media && !empty($candidate_media_ids)) {
            $candidate_media_ids = array_values(array_unique($candidate_media_ids));
            foreach ($candidate_media_ids as $media_id) {
                if (get_post_type($media_id) !== 'attachment') {
                    continue;
                }
                if (!current_user_can('delete_post', $media_id)) {
                    continue;
                }
                if (!$query->is_attachment_used_elsewhere($media_id, $deleted_post_ids)) {
                    if (wp_delete_attachment($media_id, true)) {
                        $deleted_media++;
                    }
                }
            }
        }

        update_option('fsdm_redirect_map', $redirect_map, false);
        update_option('fsdm_delete_history', array_slice($history, -100), false);
        Query::invalidate_cache();

        wp_send_json_success([
            'redirect_to'   => $redirect_to,
            'processed'     => $processed,
            'processed_ids' => $deleted_post_ids,
            'skipped'       => $skipped,
            'deleted_media' => $deleted_media,
            'errors'        => $errors,
        ]);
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

    /**
     * Resolve default category redirect target for a post.
     *
     * @param int         $post_id Post ID.
     * @param string|null $post_type Optional post type.
     * @return array{name: string, url: string}
     */
    private function resolve_default_redirect($post_id, $post_type = null) {
        $post_type = $post_type ?: get_post_type($post_id);
        $language = $post_type ? $this->get_item_language($post_id, $post_type) : '';
        $homepage_label = __('Homepage', 'flux360-precision-delete');
        $has_wpml = defined('ICL_SITEPRESS_VERSION');
        $previous_language = $has_wpml ? apply_filters('wpml_current_language', null) : null; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $switch_language = $has_wpml && $language && $language !== $previous_language;

        try {
            if ($switch_language) {
                do_action('wpml_switch_language', $language); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            }

            $category = $this->resolve_category_redirect($post_id, $post_type);
            if ($category) {
                return $category;
            }

            $language_home = !$has_wpml && $language && function_exists('pll_home_url') ? pll_home_url($language) : '';

            return [
                'name' => $homepage_label,
                'url'  => esc_url_raw($language_home ?: home_url('/')),
            ];
        } finally {
            if ($switch_language) {
                // WPML 4.x used a single language slot. Current versions close their scope with null.
                $restore_language = version_compare(ICL_SITEPRESS_VERSION, '5.0', '<') ? $previous_language : null;
                do_action('wpml_switch_language', $restore_language); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            }
        }
    }

    private function resolve_category_redirect($post_id, $post_type) {
        $taxonomies = ($post_type === 'product') ? ['product_cat', 'category'] : ['category'];

        foreach ($taxonomies as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = get_the_terms($post_id, $taxonomy);
            if (!$terms || is_wp_error($terms)) {
                continue;
            }

            foreach ($terms as $term) {
                if ('uncategorized' === $term->slug || 1 === (int) $term->term_id) {
                    continue;
                }
                $term_link = get_term_link($term, $taxonomy);
                if (!is_wp_error($term_link)) {
                    return [
                        'name' => $term->name,
                        'url'  => $term_link,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Get a stable translation group ID (TRID) for WPML or Polylang.
     *
     * @param int    $post_id Post ID.
     * @param string $post_type Post type.
     * @return string|null
     */
    private function get_translation_group_id($post_id, $post_type) {
        if (defined('ICL_SITEPRESS_VERSION')) {
            $trid = apply_filters('wpml_element_trid', null, $post_id, 'post_' . $post_type); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            return $trid ? 'wpml_' . $trid : null;
        }
        if (function_exists('pll_get_post_translations')) {
            $tr_ids = pll_get_post_translations($post_id);
            if (!empty($tr_ids) && is_array($tr_ids)) {
                $tr_ids = array_map('intval', $tr_ids);
                sort($tr_ids);
                return 'pll_' . implode('-', $tr_ids);
            }
        }
        return null;
    }

    /**
     * Return language-to-ID mappings, including translations in the trash.
     */
    private function get_translation_ids($post_id, $post_type) {
        if (defined('ICL_SITEPRESS_VERSION')) {
            $type = 'post_' . $post_type;
            $trid = apply_filters('wpml_element_trid', null, $post_id, $type); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            $raw = $trid ? apply_filters('wpml_get_element_translations', null, $trid, $type) : []; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            $ids = [];
            foreach ((array) $raw as $language => $details) {
                if (!empty($details->element_id)) {
                    $ids[$language] = (int) $details->element_id;
                }
            }
            return $ids;
        }

        if (function_exists('pll_get_post_translations')) {
            return array_map('intval', (array) pll_get_post_translations($post_id));
        }

        return [];
    }

    private function get_post_translations($post_id) {
        $translations = [];
        $post_type = get_post_type($post_id);
        if (!$post_type) {
            return $translations;
        }

        foreach ($this->get_translation_ids($post_id, $post_type) as $language => $id) {
            $status = get_post_status($id);
            if ($id === (int) $post_id || !$status || 'trash' === $status) {
                continue;
            }

            $redirect = $this->resolve_default_redirect($id, $post_type);
            $translations[] = $this->get_item_details($id, $post_type, (string) $language) + [
                'target_url'  => $redirect['url'],
                'target_name' => $redirect['name'],
            ];
        }

        return $translations;
    }

    public function get_redirect_suggestions() {
        check_ajax_referer('fsdm_nonce', 'security');
        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $ids = isset($_POST['ids']) ? wp_parse_id_list(sanitize_text_field(wp_unslash($_POST['ids']))) : [];
        $excluded = isset($_POST['excluded']) ? wp_parse_id_list(sanitize_text_field(wp_unslash($_POST['excluded']))) : [];
        $excluded = array_fill_keys(array_merge($excluded, $ids), true);
        $products = [];
        $titles = [];

        foreach (array_slice($ids, 0, 50) as $id) {
            $post = get_post($id);
            if (!$post || 'product' !== $post->post_type || 'trash' === $post->post_status || !current_user_can('delete_post', $id)) {
                continue;
            }
            $title_key = $this->title_key($post->post_title);
            if ('' !== $title_key) {
                $products[$id] = [$title_key, $this->get_item_language($id, 'product')];
                $titles[] = $post->post_title;
            }
        }

        $query = new Query();
        $candidate_ids = $query->find_published_products_by_title(array_values(array_unique($titles)));
        _prime_post_caches($candidate_ids, false, false);
        $candidates = [];

        foreach ($candidate_ids as $id) {
            if (isset($excluded[$id])) {
                continue;
            }
            $post = get_post($id);
            if (!$post || 'publish' !== $post->post_status || '' !== $post->post_password) {
                continue;
            }
            $title_key = $this->title_key($post->post_title);
            $language = $this->get_item_language($id, 'product');
            $candidates[$title_key][$language][] = $id;
        }

        $suggestions = [];
        foreach ($products as $id => [$title_key, $language]) {
            $matches = $candidates[$title_key][$language] ?? [];
            if (1 === count($matches)) {
                $target_id = $matches[0];
                $url = esc_url_raw((string) get_permalink($target_id));
                if ('' !== $url && $url !== get_permalink($id)) {
                    $suggestions[$id] = ['id' => $target_id, 'url' => $url];
                }
            }
        }

        wp_send_json_success($suggestions);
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

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }
        $map_changed = false;
        $removed_stat_keys = [];

        foreach ($ids_raw as $id) {
            $id = intval($id);
            if (!$id || !current_user_can('delete_post', $id)) {
                continue;
            }

            $source_url = $this->get_trash_redirect_source($id);
            $restored = wp_untrash_post($id);
            if ($restored) {
                delete_post_meta($id, self::TRASH_REDIRECT_SOURCE);
                $restored_permalink = $source_url ?: get_permalink($id);
                if ($restored_permalink) {
                    $slashed = rtrim($restored_permalink, '/') . '/';
                    $unslashed = rtrim($restored_permalink, '/');
                    $path = wp_parse_url($restored_permalink, PHP_URL_PATH);
                    $keys_to_remove = array_filter([
                        $restored_permalink,
                        $slashed,
                        $unslashed,
                        rawurldecode($slashed),
                        rawurldecode($unslashed),
                        $path ? '/' . trim($path, '/') . '/' : '',
                        $path ? '/' . trim($path, '/') : '',
                        $path ? rawurldecode('/' . trim($path, '/') . '/') : '',
                        $path ? rawurldecode('/' . trim($path, '/')) : '',
                    ]);
                    foreach ($keys_to_remove as $key) {
                        if (isset($redirect_map[$key])) {
                            unset($redirect_map[$key]);
                            $removed_stat_keys[] = $key;
                            $map_changed = true;
                        }
                    }
                    if (RedirectSync::remove_rule($restored_permalink, $redirect_map)) {
                        $map_changed = true;
                    }
                }
            }
        }

        if ($map_changed) {
            update_option('fsdm_redirect_map', $redirect_map, false);
        }
        if (!empty($removed_stat_keys)) {
            Redirects::remove_stats_keys($removed_stat_keys);
        }

        Query::invalidate_cache();
        wp_send_json_success();
    }

    private function get_trash_redirect_source($post_id) {
        $source_url = get_post_meta($post_id, self::TRASH_REDIRECT_SOURCE, true);
        if ($source_url) {
            return $source_url;
        }

        // Older trash entries have no saved source. Recover it before WordPress restores to draft.
        $post = get_post($post_id);
        $previous_status = get_post_meta($post_id, '_wp_trash_meta_status', true);
        if (!$post || 'trash' !== $post->post_status || !$previous_status) {
            return '';
        }

        $post->post_status = $previous_status;
        $post->post_name = get_post_meta($post_id, '_wp_desired_post_slug', true) ?: $post->post_name;

        return get_permalink($post);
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
            $id = intval($id);
            if (!$id || !current_user_can('delete_post', $id)) {
                continue;
            }
            if (get_post_type($id) === 'attachment') {
                wp_delete_attachment($id, true);
            } else {
                wp_delete_post($id, true);
            }
        }

        Query::invalidate_cache();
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
            if (!$id) {
                continue;
            }

            $post = get_post($id);
            if (!$post || $post->post_status === 'trash') {
                continue;
            }

            $redirect_info = $this->resolve_default_redirect($post->ID, $post->post_type);
            $translations  = $this->get_post_translations($post->ID);

            $results[] = [
                'id'           => $post->ID,
                'title'        => get_the_title($post->ID),
                'input'        => __('WP List', 'flux360-precision-delete'),
                'permalink'    => get_permalink($post),
                'target_url'   => $redirect_info['url'],
                'target_name'  => $redirect_info['name'],
                'translations' => $translations,
            ];
        }

        wp_send_json_success($results);
    }

    public function save_redirect() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $source_raw = isset($_POST['source_url']) ? wp_unslash($_POST['source_url']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $target_raw = isset($_POST['target_url']) ? wp_unslash($_POST['target_url']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $orig_raw   = isset($_POST['original_source']) ? wp_unslash($_POST['original_source']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $source = CsvHelper::normalize_redirect_url($source_raw);
        $target = CsvHelper::normalize_redirect_url($target_raw);
        $original_source = trim(sanitize_text_field($orig_raw));

        if ('' === $source || '' === $target) {
            wp_send_json_error(__('Both Source URL and Target URL must be valid URLs or root-relative paths.', 'flux360-precision-delete'));
        }

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }

        $validation = Redirects::validate_rule($source, $target, $redirect_map, $original_source, true);
        if (!$validation['valid']) {
            wp_send_json_error($validation['error']);
        }

        if ('' !== $original_source && $original_source !== $source && isset($redirect_map[$original_source])) {
            unset($redirect_map[$original_source]);
            Redirects::rename_stats_key($original_source, $source);
        }

        $redirect_map[$source] = $target;
        update_option('fsdm_redirect_map', $redirect_map, false);

        wp_send_json_success([
            'source'   => $source,
            'target'   => $target,
            'warnings' => $validation['warnings'],
            'conflict' => $validation['conflict'],
        ]);
    }

    public function delete_redirects() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $sources_raw = isset($_POST['sources']) ? wp_unslash($_POST['sources']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (!is_array($sources_raw)) {
            $sources_raw = [$sources_raw];
        }

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }

        $removed = 0;
        $removed_keys = [];
        foreach ($sources_raw as $src) {
            $key = trim((string) $src);
            if ('' !== $key && isset($redirect_map[$key])) {
                unset($redirect_map[$key]);
                $removed_keys[] = $key;
                $removed++;
            }
        }

        if ($removed > 0) {
            update_option('fsdm_redirect_map', $redirect_map, false);
            Redirects::remove_stats_keys($removed_keys);
        }

        wp_send_json_success(['removed' => $removed]);
    }

    public function handle_review_action() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $action_raw = isset($_POST['review_action']) ? wp_unslash($_POST['review_action']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $review_action = sanitize_key($action_raw);

        if ('dismiss' === $review_action) {
            update_user_meta($user_id, 'fsdm_review_notice_state', 'dismissed');
            delete_user_meta($user_id, 'fsdm_review_notice_until');
            wp_send_json_success(['state' => 'dismissed']);
        }

        if ('snooze' === $review_action) {
            $until = time() + (14 * DAY_IN_SECONDS);
            update_user_meta($user_id, 'fsdm_review_notice_until', $until);
            delete_user_meta($user_id, 'fsdm_review_notice_state');
            wp_send_json_success(['state' => 'snoozed', 'until' => $until]);
        }

        wp_send_json_error(__('Invalid review action.', 'flux360-precision-delete'));
    }

    /**
     * Parse an uploaded CSV file of SKUs, titles, or URLs (with optional 301 targets) for Smart Search.
     *
     * @return void
     */
    public function parse_search_csv() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $file = isset($_FILES['csv_file']) ? $_FILES['csv_file'] : null;
        $read = CsvHelper::read_uploaded_file($file);
        if (is_wp_error($read)) {
            wp_send_json_error($read->get_error_message());
        }

        $parsed = CsvHelper::parse_csv($read['content'], 'search');
        $identifiers = [];
        $seen = [];
        $redirect_overrides = [];
        $invalid_redirects = 0;

        foreach ($parsed['rows'] as $row) {
            $identifier = trim(sanitize_text_field($row['primary']));
            if ('' === $identifier) {
                continue;
            }

            $key = strtolower($identifier);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $identifiers[] = $identifier;

            if ('' !== $row['target']) {
                $normalized_target = CsvHelper::normalize_redirect_url($row['target']);
                if ('' !== $normalized_target) {
                    $redirect_overrides[$identifier] = $normalized_target;
                } else {
                    $invalid_redirects++;
                }
            }
        }

        if (empty($identifiers)) {
            wp_send_json_error(__('No valid identifiers found in the uploaded CSV.', 'flux360-precision-delete'));
        }

        wp_send_json_success([
            'identifiers'        => $identifiers,
            'redirect_overrides' => $redirect_overrides,
            'stats'              => [
                'total'             => count($identifiers),
                'with_redirect'     => count($redirect_overrides),
                'invalid_redirects' => $invalid_redirects,
                'truncated'         => !empty($parsed['truncated']),
            ],
        ]);
    }

    /**
     * Bulk import 301 redirect rules from an uploaded CSV file with duplicate/conflict handling.
     *
     * @return void
     */
    public function import_redirects_csv() {
        check_ajax_referer('fsdm_nonce', 'security');

        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        $mode_raw = isset($_POST['conflict_mode']) ? wp_unslash($_POST['conflict_mode']) : 'skip'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $conflict_mode = sanitize_key($mode_raw);
        if (!in_array($conflict_mode, ['skip', 'overwrite'], true)) {
            $conflict_mode = 'skip';
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $file = isset($_FILES['csv_file']) ? $_FILES['csv_file'] : null;
        $read = CsvHelper::read_uploaded_file($file);
        if (is_wp_error($read)) {
            wp_send_json_error($read->get_error_message());
        }

        $parsed = CsvHelper::parse_csv($read['content'], 'redirects');
        if (empty($parsed['rows'])) {
            wp_send_json_error(__('The uploaded CSV contains no redirect rows.', 'flux360-precision-delete'));
        }

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }

        $norm_index = [];
        foreach ($redirect_map as $existing_source => $existing_target) {
            $norm_index[Redirects::normalize_compare_key($existing_source)] = (string) $existing_source;
        }

        $imported  = 0;
        $updated   = 0;
        $skipped   = 0;
        $conflicts = 0;
        $invalid   = 0;
        $errors    = [];

        foreach ($parsed['rows'] as $row) {
            $row_num = intval($row['row']);
            $source  = CsvHelper::normalize_redirect_url($row['primary']);
            $target  = CsvHelper::normalize_redirect_url($row['target']);

            if ('' === $source || '' === $target) {
                $invalid++;
                if (count($errors) < 10) {
                    $errors[] = sprintf(
                        /* translators: %d: CSV row number */
                        __('Row %d: Invalid or missing Source URL / Target URL.', 'flux360-precision-delete'),
                        $row_num
                    );
                }
                continue;
            }

            $norm_source = Redirects::normalize_compare_key($source);
            $existing_key = isset($norm_index[$norm_source]) ? $norm_index[$norm_source] : '';

            if ('' !== $existing_key && 'overwrite' !== $conflict_mode) {
                $skipped++;
                continue;
            }

            $validation = Redirects::validate_rule($source, $target, $redirect_map, $existing_key, false);
            if (!$validation['valid']) {
                $conflicts++;
                if (count($errors) < 10) {
                    $errors[] = sprintf(
                        /* translators: 1: CSV row number, 2: validation error reason */
                        __('Row %1$d: %2$s', 'flux360-precision-delete'),
                        $row_num,
                        $validation['error']
                    );
                }
                continue;
            }

            if ('' !== $existing_key) {
                $redirect_map[$existing_key] = $target;
                $updated++;
                continue;
            }

            $redirect_map[$source] = $target;
            $norm_index[$norm_source] = $source;
            $imported++;
        }

        if ($imported > 0 || $updated > 0) {
            update_option('fsdm_redirect_map', $redirect_map, false);
        }

        wp_send_json_success([
            'imported'     => $imported,
            'updated'      => $updated,
            'skipped'      => $skipped,
            'conflicts'    => $conflicts,
            'invalid'      => $invalid,
            'truncated'    => !empty($parsed['truncated']),
            'errors'       => $errors,
            'total_active' => count($redirect_map),
        ]);
    }
}
