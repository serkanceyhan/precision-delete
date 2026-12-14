<?php

namespace SmartDeleteManager\Admin;

use SmartDeleteManager\Database\Query;

if (!defined('ABSPATH')) {
    exit;
}

class Ajax {

    /**
     * Resolve WPML or Polylang language code for a post ID.
     *
     * @param int    $post_id Post ID.
     * @param string $post_type Post type.
     * @return string
     */
    private function get_item_language($post_id, $post_type) {
        if (defined('ICL_SITEPRESS_VERSION')) {
            $lang = apply_filters('wpml_element_language_code', null, ['element_id' => $post_id, 'element_type' => 'post_' . $post_type]); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            return $lang ? (string) $lang : '';
        }
        if (function_exists('pll_get_post_language')) {
            $lang = pll_get_post_language($post_id);
            return $lang ? (string) $lang : '';
        }
        return '';
    }

    /**
     * Validate language filter and translation group deduplication for a matched ID.
     *
     * @param int    $id Post ID.
     * @param string $post_type Post type slug.
     * @param string $filter_lang Optional language code filter.
     * @param array  $processed_trids Translation group tracking array (by ref).
     * @param array  $found_ids Seen post IDs array (by ref).
     * @return bool
     */
    private function is_item_eligible($id, $post_type, $filter_lang, &$processed_trids, &$found_ids) {
        if (!$id || in_array($id, $found_ids, true)) {
            return false;
        }

        if (!empty($filter_lang)) {
            $item_lang = $this->get_item_language($id, $post_type);
            if ($item_lang && $item_lang !== $filter_lang) {
                return false;
            }
        }

        $trid = $this->get_translation_group_id($id, $post_type);
        if (null !== $trid) {
            if (in_array($trid, $processed_trids, true)) {
                return false;
            }
            $processed_trids[] = $trid;
        }

        $found_ids[] = $id;
        return true;
    }

    /**
     * Format a matched post row for the admin search table response.
     *
     * @param int    $id Post ID.
     * @param string $input_label Matched input term (empty for filter-only results).
     * @param array  $stock_labels Stock status label lookup map.
     * @param array  $found_ids Seen post IDs array (by ref).
     * @return array|null
     */
    private function format_matched_item($id, $input_label, $stock_labels, &$found_ids) {
        $post_type = get_post_type($id);
        if (!$post_type) {
            return null;
        }

        $redirect_info = $this->resolve_default_redirect($id, $post_type);
        $translations  = $this->get_post_translations($id);
        foreach ($translations as $tr) {
            $found_ids[] = intval($tr['id']);
        }

        $thumb = ($post_type === 'attachment')
            ? wp_get_attachment_image_url($id, [40, 40])
            : get_the_post_thumbnail_url($id, [40, 40]);

        $post_status  = get_post_status($id);
        $status_obj   = $post_status ? get_post_status_object($post_status) : null;
        $status_label = ($status_obj && !empty($status_obj->label)) ? $status_obj->label : (string) $post_status;

        $stock_status = '';
        $stock_label  = '';
        if ('product' === $post_type) {
            $stock_status = (string) get_post_meta($id, '_stock_status', true);
            if ($stock_status && isset($stock_labels[$stock_status])) {
                $stock_label = $stock_labels[$stock_status];
            }
        }

        return [
            'id'           => $id,
            'input'        => $input_label,
            'title'        => get_the_title($id),
            'type'         => $post_type,
            'status'       => $post_status ? (string) $post_status : '',
            'status_label' => $status_label,
            'stock_status' => $stock_status,
            'stock_label'  => $stock_label,
            'permalink'    => get_permalink($id),
            'thumb'        => $thumb ? $thumb : '',
            'target_name'  => $redirect_info['name'],
            'target_url'   => $redirect_info['url'],
            'sku'          => get_post_meta($id, '_sku', true) ?: '-',
            'translations' => $translations,
        ];
    }

    /** Consume the browser's bounded text upload without storing a file. */
    private function csv_input() {
        if (!isset($_POST['csv']) || !is_string($_POST['csv'])) {
            throw new \InvalidArgumentException(__('Select a UTF-8 CSV file.', 'flux360-precision-delete'));
        }
        // Validate CSV structure, encoding, and individual values as a single input.
        return CsvRedirectImport::parse(wp_unslash($_POST['csv'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    }

    private function is_csv_url($identifier) {
        return 0 === strpos($identifier, '/') || false !== strpos($identifier, '://');
    }

    /** Resolve an exact, permission-checked CSV identifier. */
    private function find_csv_post($query, $record, $mode, $post_types, $filters = [], $language = '') {
        $identifier = $record['identifier'];
        if ($this->is_csv_url($identifier)) {
            $url = CsvRedirectImport::redirect_url($identifier);
            if ('' === $url || !CsvRedirectImport::same_site(wp_parse_url($url), wp_parse_url(home_url('/')))) {
                throw CsvRedirectImport::error($record['row'], __('Use an identifier URL from this site.', 'flux360-precision-delete'));
            }
            $id = (int) url_to_postid(CsvRedirectImport::source_url($url) ?: $url);
            $ids = $id && $query->matches_post_filters($id, $post_types, $filters) ? [$id] : [];
        } else {
            if ($identifier !== sanitize_text_field($identifier)) {
                throw CsvRedirectImport::error($record['row'], __('The SKU or title contains unsupported characters.', 'flux360-precision-delete'));
            }
            $ids = $query->search($identifier, $mode, 'exact', $post_types, 3, $filters);
            if (count($ids) > 2) {
                throw CsvRedirectImport::error($record['row'], __('This identifier matched multiple items. Use a unique SKU or URL.', 'flux360-precision-delete'));
            }
        }

        $matches = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if (!current_user_can('read_post', $id)) {
                continue;
            }
            $item_language = $language ? $this->get_item_language($id, get_post_type($id)) : '';
            if (!$item_language || $item_language === $language) {
                $matches[] = $id;
            }
        }
        if (count($matches) > 1) {
            throw CsvRedirectImport::error($record['row'], __('This identifier matched multiple items. Use a unique SKU or URL.', 'flux360-precision-delete'));
        }
        return $matches[0] ?? 0;
    }

    private function effective_csv_target($record, $id) {
        return $record['target'] ?: CsvRedirectImport::redirect_url($this->resolve_default_redirect($id)['url']);
    }

    private function existing_csv_redirects() {
        $existing = get_option('fsdm_redirect_map', []);
        return is_array($existing) ? $existing : [];
    }

    private function preview_csv_matches($csv, $query, $mode, $post_types, $filters, $language, $stock_labels) {
        $by_id = [];
        $unmatched = [];
        $duplicates = $csv['duplicates'];
        foreach ($csv['rows'] as $record) {
            $id = $this->find_csv_post($query, $record, $mode, $post_types, $filters, $language);
            if (!$id) {
                $unmatched[] = $record['row'];
                continue;
            }
            $record['effective_target'] = $this->effective_csv_target($record, $id);
            if (isset($by_id[$id])) {
                if ($by_id[$id]['effective_target'] !== $record['effective_target']) {
                    throw CsvRedirectImport::error($record['row'], __('Another identifier matched the same item with a different target.', 'flux360-precision-delete'));
                }
                ++$duplicates;
                continue;
            }
            $by_id[$id] = $record;
        }

        $results = [];
        $rules = [];
        $found_ids = [];
        $processed_trids = [];
        foreach ($by_id as $id => $record) {
            $post_type = get_post_type($id);
            if (!$post_type || !$this->is_item_eligible($id, $post_type, $language, $processed_trids, $found_ids)) {
                continue;
            }
            $item = $this->format_matched_item($id, $record['identifier'], $stock_labels, $found_ids);
            if (null === $item) {
                continue;
            }
            if ('' !== $record['target']) {
                $item['target_name'] = __('CSV redirect target', 'flux360-precision-delete');
            }
            $item['target_url'] = $record['effective_target'];
            $rules[] = [
                'source' => $item['permalink'],
                'target' => $item['target_url'],
                'row'    => $record['row'],
            ];
            foreach ($item['translations'] as &$translation) {
                $translated_id = $translation['id'];
                $translated_record = $by_id[$translated_id] ?? $record;
                if (!empty($by_id[$translated_id]['target'])) {
                    $translation['target_url'] = $translated_record['effective_target'];
                    $translation['target_name'] = __('CSV redirect target', 'flux360-precision-delete');
                }
                $rules[] = [
                    'source' => get_permalink($translated_id),
                    'target' => $translation['target_url'],
                    'row'    => $translated_record['row'],
                ];
            }
            unset($translation);
            $results[] = $item;
        }
        CsvRedirectImport::plan($this->existing_csv_redirects(), $rules);

        $notices = [];
        if ($duplicates) {
            $notices[] = sprintf(
                /* translators: %d: number of identical mappings skipped. */
                __('Identical CSV mappings skipped: %d.', 'flux360-precision-delete'),
                $duplicates
            );
        }
        if ($unmatched) {
            $notices[] = sprintf(
                /* translators: %s: comma-separated CSV row numbers. */
                __('Unmatched CSV rows: %s.', 'flux360-precision-delete'),
                implode(', ', $unmatched)
            );
        }
        return [
            'mode'        => 'term',
            'items'       => $results,
            'total'       => count($results),
            'total_pages' => 1,
            'csv_notice'  => implode(' ', $notices),
        ];
    }

    public function import_redirects() {
        check_ajax_referer('fsdm_nonce', 'security');
        if (!current_user_can('fsdm_use_plugin')) {
            wp_send_json_error(__('Unauthorized', 'flux360-precision-delete'));
        }

        try {
            $csv = $this->csv_input();
            $query = new Query();
            $post_types = array_keys(get_post_types(['public' => true]));
            $rules = [];
            foreach ($csv['rows'] as $record) {
                $source = '';
                if ($this->is_csv_url($record['identifier'])) {
                    $source = CsvRedirectImport::source_url($record['identifier']);
                    if ('' === $source) {
                        throw CsvRedirectImport::error($record['row'], __('A source URL must be a site path without a query or fragment.', 'flux360-precision-delete'));
                    }
                }

                $id = 0;
                if ('' === $source || '' === $record['target']) {
                    $id = $this->find_csv_post($query, $record, 'auto', $post_types);
                    if (!$id) {
                        throw CsvRedirectImport::error($record['row'], __('A matching item is required to resolve the source or its default target.', 'flux360-precision-delete'));
                    }
                }
                $rules[] = [
                    'source' => $source ?: get_permalink($id),
                    'target' => $this->effective_csv_target($record, $id),
                    'row'    => $record['row'],
                ];
            }

            $existing = $this->existing_csv_redirects();
            $plan = CsvRedirectImport::plan($existing, $rules);
            $preview = hash('sha256', wp_json_encode($plan['rules']));
            $apply = isset($_POST['apply']) && 'true' === sanitize_text_field(wp_unslash($_POST['apply']));
            if ($apply) {
                $provided = isset($_POST['preview']) ? sanitize_text_field(wp_unslash($_POST['preview'])) : '';
                if (!hash_equals($preview, $provided)) {
                    throw new \InvalidArgumentException(__('The proposed rules changed. Preview the CSV again before saving.', 'flux360-precision-delete'));
                }
                if ($plan['rules'] && !update_option('fsdm_redirect_map', array_replace($existing, $plan['rules']), false)) {
                    throw new \InvalidArgumentException(__('The redirect rules could not be saved.', 'flux360-precision-delete'));
                }
            }
        } catch (\InvalidArgumentException $error) {
            wp_send_json_error($error->getMessage());
        }

        wp_send_json_success([
            'rules'      => $plan['rules'],
            'duplicates' => $csv['duplicates'] + $plan['duplicates'],
            'preview'    => $preview,
            'saved'      => $apply,
        ]);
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

        // Keep the historical default for pasted input. CSV matching requires a selection.
        $is_csv = isset($_POST['csv']);
        $post_types = $is_csv ? [] : ['product', 'post', 'page'];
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

        $query = new Query();
        $results = [];
        $found_ids = [];
        $processed_trids = [];

        if ($is_csv) {
            try {
                if (!$post_types) {
                    throw new \InvalidArgumentException(__('Select at least one content type.', 'flux360-precision-delete'));
                }
                wp_send_json_success($this->preview_csv_matches(
                    $this->csv_input(), $query, $mode, $post_types, $filters, $filter_lang, $stock_labels
                ));
            } catch (\InvalidArgumentException $error) {
                wp_send_json_error($error->getMessage());
            }
            return;
        }

        if ($is_filter_only) {
            $has_multilingual = defined('ICL_SITEPRESS_VERSION') || function_exists('pll_languages_list');
            $raw_scan_limit = (!empty($filter_lang) || $has_multilingual) ? 1001 : ($preview_cap + 1);
            $raw_ids = $query->search_by_filters($post_types, $filters, $raw_scan_limit);
            $scan_capped = count($raw_ids) >= $raw_scan_limit;

            $eligible_ids = [];
            $cap_reached = false;

            foreach ($raw_ids as $id) {
                $id = intval($id);
                $post_type = get_post_type($id);
                if (!$post_type) {
                    continue;
                }
                if (!$this->is_item_eligible($id, $post_type, $filter_lang, $processed_trids, $found_ids)) {
                    continue;
                }
                $eligible_ids[] = $id;
                if (count($eligible_ids) > $preview_cap) {
                    $cap_reached = true;
                    break;
                }
            }

            $truncated = $scan_capped || $cap_reached;
            if (count($eligible_ids) > $preview_cap) {
                $eligible_ids = array_slice($eligible_ids, 0, $preview_cap);
            }

            $total = count($eligible_ids);
            $total_pages = $total > 0 ? (int) ceil($total / $per_page) : 1;
            $page = min($page, $total_pages);
            $page_ids = array_slice($eligible_ids, ($page - 1) * $per_page, $per_page);

            foreach ($page_ids as $id) {
                $formatted = $this->format_matched_item($id, '', $stock_labels, $found_ids);
                if (null !== $formatted) {
                    $results[] = $formatted;
                }
            }

            wp_send_json_success([
                'mode'        => 'filter',
                'items'       => $results,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $per_page,
                'total_pages' => $total_pages,
                'truncated'   => $truncated,
                'cap'         => $preview_cap,
            ]);
        }

        foreach ($lines as $line) {
            $item = trim($line);
            $item_len = function_exists('mb_strlen') ? mb_strlen($item, 'UTF-8') : strlen($item);
            if (empty($item) || $item_len < 3) {
                continue;
            }

            $matched_ids = $query->search($item, $mode, $match_type, $post_types, $preview_cap, $filters);

            foreach ($matched_ids as $id) {
                $id = intval($id);
                $post_type = get_post_type($id);
                if (!$post_type) {
                    continue;
                }
                if (!$this->is_item_eligible($id, $post_type, $filter_lang, $processed_trids, $found_ids)) {
                    continue;
                }

                $formatted = $this->format_matched_item($id, $item, $stock_labels, $found_ids);
                if (null !== $formatted) {
                    $results[] = $formatted;
                }
            }
        }

        wp_send_json_success([
            'mode'        => 'term',
            'items'       => $results,
            'total'       => count($results),
            'page'        => 1,
            'per_page'    => max(1, count($results)),
            'total_pages' => 1,
            'truncated'   => false,
            'cap'         => $preview_cap,
        ]);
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
                    $redirect_map[$permalink] = $candidate_url;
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
        $target_name = __('Homepage', 'flux360-precision-delete');
        $target_url  = esc_url_raw(home_url('/'));

        $taxonomies = ($post_type === 'product') ? ['product_cat', 'category'] : ['category'];

        foreach ($taxonomies as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = get_the_terms($post_id, $taxonomy);
            if ($terms && !is_wp_error($terms)) {
                $selected_term = $terms[0];
                foreach ($terms as $term) {
                    if ($term->slug !== 'uncategorized' && intval($term->term_id) !== 1) {
                        $selected_term = $term;
                        break;
                    }
                }
                $term_link = get_term_link($selected_term, $taxonomy);
                if (!is_wp_error($term_link)) {
                    $target_name = $selected_term->name;
                    $target_url  = $term_link;
                    break;
                }
            }
        }

        return [
            'name' => $target_name,
            'url'  => $target_url,
        ];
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

    private function get_post_translations($post_id) {
        $translations = [];
        $post_type = get_post_type($post_id);
        if (!$post_type) {
            return $translations;
        }

        if (defined('ICL_SITEPRESS_VERSION')) {
            $type = 'post_' . $post_type;
            $trid = apply_filters('wpml_element_trid', null, $post_id, $type); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            if ($trid) {
                $translations_raw = apply_filters('wpml_get_element_translations', null, $trid, $type); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
                if (is_array($translations_raw)) {
                    foreach ($translations_raw as $lang_code => $details) {
                        $tr_id = isset($details->element_id) ? intval($details->element_id) : 0;
                        if ($tr_id && $tr_id !== intval($post_id) && get_post_status($tr_id) !== 'trash') {
                            $redirect_info = $this->resolve_default_redirect($tr_id);
                            $translations[] = [
                                'id'         => $tr_id,
                                'title'      => get_the_title($tr_id),
                                'lang'       => strtoupper((string) $lang_code),
                                'target_url' => $redirect_info['url'],
                            ];
                        }
                    }
                }
            }
        } elseif (function_exists('pll_get_post_translations')) {
            $translations_raw = pll_get_post_translations($post_id);
            if (is_array($translations_raw)) {
                foreach ($translations_raw as $lang_code => $tr_id) {
                    $tr_id = intval($tr_id);
                    if ($tr_id && $tr_id !== intval($post_id) && get_post_status($tr_id) !== 'trash') {
                        $redirect_info = $this->resolve_default_redirect($tr_id);
                        $translations[] = [
                            'id'         => $tr_id,
                            'title'      => get_the_title($tr_id),
                            'lang'       => strtoupper((string) $lang_code),
                            'target_url' => $redirect_info['url'],
                        ];
                    }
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

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }
        $map_changed = false;

        foreach ($ids_raw as $id) {
            $id = intval($id);
            if (!$id || !current_user_can('delete_post', $id)) {
                continue;
            }

            $restored = wp_untrash_post($id);
            if ($restored) {
                $restored_permalink = get_permalink($id);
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
                    ]);
                    foreach ($keys_to_remove as $key) {
                        if (isset($redirect_map[$key])) {
                            unset($redirect_map[$key]);
                            $map_changed = true;
                        }
                    }
                }
            }
        }

        if ($map_changed) {
            update_option('fsdm_redirect_map', $redirect_map, false);
        }

        Query::invalidate_cache();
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

        $source = trim(sanitize_text_field($source_raw));
        $target = esc_url_raw(trim($target_raw));
        $original_source = trim(sanitize_text_field($orig_raw));

        if ('' === $source || '' === $target) {
            wp_send_json_error(__('Both Source URL and Target URL are required.', 'flux360-precision-delete'));
        }

        // Normalize relative source paths into full site URLs unless already an absolute URL
        if (0 === strpos($source, '/')) {
            $source = home_url($source);
        }
        $source = esc_url_raw($source);

        if (empty($source)) {
            wp_send_json_error(__('Invalid Source URL.', 'flux360-precision-delete'));
        }

        if (rtrim($source, '/') === rtrim($target, '/')) {
            wp_send_json_error(__('Source URL and Target URL cannot be identical.', 'flux360-precision-delete'));
        }

        $redirect_map = get_option('fsdm_redirect_map', []);
        if (!is_array($redirect_map)) {
            $redirect_map = [];
        }

        if ('' !== $original_source && $original_source !== $source && isset($redirect_map[$original_source])) {
            unset($redirect_map[$original_source]);
        }

        $redirect_map[$source] = $target;
        update_option('fsdm_redirect_map', $redirect_map, false);

        wp_send_json_success([
            'source' => $source,
            'target' => $target,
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
        foreach ($sources_raw as $src) {
            $key = trim((string) $src);
            if ('' !== $key && isset($redirect_map[$key])) {
                unset($redirect_map[$key]);
                $removed++;
            }
        }

        if ($removed > 0) {
            update_option('fsdm_redirect_map', $redirect_map, false);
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
}
