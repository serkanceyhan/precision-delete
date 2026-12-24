<?php

namespace SmartDeleteManager\Frontend;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Coordinates 301 redirect storage and removal between Precision Delete
 * and third-party SEO/redirect plugins (Redirection, Rank Math SEO, Yoast SEO Premium).
 */
class RedirectSync {

    const OPTION_HANDLER = 'fsdm_redirect_handler';

    /**
     * Supported redirect handler options with display labels.
     *
     * @return array
     */
    public static function get_supported_handlers() {
        return [
            'internal'    => __('Precision Delete (Built-in 301 Handler)', 'flux360-precision-delete'),
            'redirection' => __('Redirection Plugin', 'flux360-precision-delete'),
            'rank_math'   => __('Rank Math SEO', 'flux360-precision-delete'),
            'yoast'       => __('Yoast SEO Premium', 'flux360-precision-delete'),
        ];
    }

    /**
     * Detect whether a specific third-party redirect manager is active and usable.
     *
     * @param string $handler Handler key.
     * @return bool
     */
    public static function is_handler_available($handler) {
        switch ($handler) {
            case 'internal':
                return true;
            case 'redirection':
                return class_exists('Red_Item');
            case 'rank_math':
                return class_exists('\RankMath\Redirections\Redirection') && class_exists('\RankMath\Redirections\DB');
            case 'yoast':
                return class_exists('WPSEO_Redirect_Manager') && class_exists('WPSEO_Redirect') && class_exists('WPSEO_Redirect_Option');
            default:
                return false;
        }
    }

    /**
     * Return all detected external handler slugs.
     *
     * @return array
     */
    public static function get_detected_external_handlers() {
        $detected = [];
        foreach (['redirection', 'rank_math', 'yoast'] as $slug) {
            if (self::is_handler_available($slug)) {
                $detected[] = $slug;
            }
        }
        return $detected;
    }

    /**
     * Return the configured handler, falling back to 'internal' if unavailable.
     *
     * @return string
     */
    public static function get_active_handler() {
        $configured = sanitize_key((string) get_option(self::OPTION_HANDLER, 'internal'));
        if (!array_key_exists($configured, self::get_supported_handlers())) {
            return 'internal';
        }
        if ('internal' !== $configured && !self::is_handler_available($configured)) {
            return 'internal';
        }
        return $configured;
    }

    /**
     * Normalize a full URL or path into a leading-slash relative path for external redirect managers.
     *
     * @param string $source_url Source URL or path.
     * @return string
     */
    public static function extract_relative_path($source_url) {
        $path = wp_parse_url((string) $source_url, PHP_URL_PATH);
        if (!is_string($path) || '' === trim($path)) {
            return '';
        }
        $normalized = '/' . ltrim(trim($path), '/');
        return ('/' === $normalized) ? '' : $normalized;
    }

    /**
     * Store or update a 301 redirect in the configured active target without creating duplicates.
     *
     * @param string $source_url Source URL.
     * @param string $target_url Target 301 URL.
     * @param array  $redirect_map Local fallback redirect map (passed by reference).
     * @return string Handler that stored the rule ('internal', 'redirection', 'rank_math', or 'yoast').
     */
    public static function save_rule($source_url, $target_url, &$redirect_map) {
        $handler = self::get_active_handler();
        $source_url = (string) $source_url;
        $target_url = (string) $target_url;

        if ('internal' !== $handler) {
            $synced = self::sync_to_external($handler, $source_url, $target_url);
            if ($synced) {
                return $handler;
            }
        }

        $redirect_map[$source_url] = $target_url;
        return 'internal';
    }

    /**
     * Remove a 301 redirect rule safely from local map and active external handlers (e.g., on Trash restore).
     *
     * @param string $source_url Source URL to remove.
     * @param array  $redirect_map Local redirect map (passed by reference).
     * @return bool True if removed from at least one store.
     */
    public static function remove_rule($source_url, &$redirect_map) {
        $removed = false;
        $norm_source = rtrim((string) $source_url, '/');

        if (is_array($redirect_map)) {
            if (isset($redirect_map[$source_url])) {
                unset($redirect_map[$source_url]);
                $removed = true;
            }
            $trailed = $norm_source . '/';
            if (isset($redirect_map[$trailed])) {
                unset($redirect_map[$trailed]);
                $removed = true;
            }
            if (isset($redirect_map[$norm_source])) {
                unset($redirect_map[$norm_source]);
                $removed = true;
            }
        }

        $relative_path = self::extract_relative_path($source_url);
        if ('' !== $relative_path) {
            foreach (self::get_detected_external_handlers() as $ext_handler) {
                if (self::remove_from_external($ext_handler, $relative_path)) {
                    $removed = true;
                }
            }
        }

        return $removed;
    }

    /**
     * Push or update a single 301 rule in the selected third-party redirect plugin.
     *
     * @param string $handler External handler slug.
     * @param string $source_url Source URL.
     * @param string $target_url Destination URL.
     * @return bool
     */
    private static function sync_to_external($handler, $source_url, $target_url) {
        $relative_path = self::extract_relative_path($source_url);
        if ('' === $relative_path || '' === $target_url) {
            return false;
        }

        if ('redirection' === $handler && self::is_handler_available('redirection')) {
            if (method_exists('Red_Item', 'get_for_url')) {
                $existing = \Red_Item::get_for_url($relative_path);
                if (is_array($existing)) {
                    foreach ($existing as $item) {
                        if (is_object($item) && method_exists($item, 'get_url') && rtrim((string) $item->get_url(), '/') === rtrim($relative_path, '/')) {
                            $group_id = method_exists($item, 'get_group_id') ? intval($item->get_group_id()) : 1;
                            if (method_exists($item, 'update')) {
                                $updated = $item->update([
                                    'url'         => $relative_path,
                                    'action_type' => 'url',
                                    'action_code' => 301,
                                    'action_data' => ['url' => $target_url],
                                    'match_type'  => 'url',
                                    'group_id'    => $group_id,
                                ]);
                                return !is_wp_error($updated);
                            }
                        }
                    }
                }
            }

            if (method_exists('Red_Item', 'create')) {
                $created = \Red_Item::create([
                    'url'         => $relative_path,
                    'action_type' => 'url',
                    'action_code' => 301,
                    'action_data' => ['url' => $target_url],
                    'match_type'  => 'url',
                    'title'       => 'Precision Delete',
                ]);
                return !is_wp_error($created) && false !== $created;
            }
            return false;
        }

        if ('rank_math' === $handler && self::is_handler_available('rank_math')) {
            $pattern = trim($relative_path, '/');
            if ('' === $pattern) {
                return false;
            }

            $payload = [
                'url_to'      => $target_url,
                'sources'     => [
                    [
                        'pattern'    => $pattern,
                        'comparison' => 'exact',
                        'ignore'     => '',
                    ],
                ],
                'header_code' => 301,
                'status'      => 'active',
            ];

            if (method_exists('\RankMath\Redirections\DB', 'match_redirections_source')) {
                $matches = \RankMath\Redirections\DB::match_redirections_source($pattern);
                if (is_array($matches)) {
                    foreach ($matches as $row) {
                        $row_id = isset($row['id']) ? intval($row['id']) : 0;
                        $sources = isset($row['sources']) ? maybe_unserialize($row['sources']) : [];
                        if ($row_id > 0 && self::rank_math_sources_match($sources, $pattern)) {
                            $payload['id'] = $row_id;
                            break;
                        }
                    }
                }
            }

            if (method_exists('\RankMath\Redirections\Redirection', 'from')) {
                $redirection = \RankMath\Redirections\Redirection::from($payload);
                if (is_object($redirection) && method_exists($redirection, 'save')) {
                    $saved_id = $redirection->save();
                    return !empty($saved_id);
                }
            }
            return false;
        }

        if ('yoast' === $handler && self::is_handler_available('yoast')) {
            $option = new \WPSEO_Redirect_Option();
            $redirect = new \WPSEO_Redirect($relative_path, $target_url, 301, 'plain');
            $existing = method_exists($option, 'get') ? $option->get($relative_path) : false;

            if ($existing && method_exists($option, 'delete')) {
                $option->delete([$existing]);
            }

            $added = method_exists($option, 'add') ? $option->add($redirect) : false;
            if (false !== $added && method_exists($option, 'save')) {
                $option->save();
                $manager = new \WPSEO_Redirect_Manager();
                if (method_exists($manager, 'export_redirects')) {
                    $manager->export_redirects();
                }
                return true;
            }
            return false;
        }

        return false;
    }

    /**
     * Remove a rule matching relative_path from an active external redirect manager.
     *
     * @param string $handler External handler slug.
     * @param string $relative_path Leading-slash relative path.
     * @return bool
     */
    private static function remove_from_external($handler, $relative_path) {
        $norm_path = rtrim($relative_path, '/');

        if ('redirection' === $handler && self::is_handler_available('redirection')) {
            if (!method_exists('Red_Item', 'get_for_url')) {
                return false;
            }
            $items = \Red_Item::get_for_url($relative_path);
            $deleted_any = false;
            if (is_array($items)) {
                foreach ($items as $item) {
                    if (
                        is_object($item) &&
                        method_exists($item, 'get_url') &&
                        method_exists($item, 'delete') &&
                        rtrim((string) $item->get_url(), '/') === $norm_path
                    ) {
                        $item->delete();
                        $deleted_any = true;
                    }
                }
            }
            return $deleted_any;
        }

        if ('rank_math' === $handler && self::is_handler_available('rank_math')) {
            $pattern = trim($relative_path, '/');
            if ('' === $pattern || !method_exists('\RankMath\Redirections\DB', 'match_redirections_source')) {
                return false;
            }
            $matches = \RankMath\Redirections\DB::match_redirections_source($pattern);
            $ids_to_delete = [];
            if (is_array($matches)) {
                foreach ($matches as $row) {
                    $row_id = isset($row['id']) ? intval($row['id']) : 0;
                    $sources = isset($row['sources']) ? maybe_unserialize($row['sources']) : [];
                    if ($row_id > 0 && self::rank_math_sources_match($sources, $pattern)) {
                        $ids_to_delete[] = $row_id;
                    }
                }
            }
            if (!empty($ids_to_delete) && method_exists('\RankMath\Redirections\DB', 'delete')) {
                return (bool) \RankMath\Redirections\DB::delete($ids_to_delete);
            }
            return false;
        }

        if ('yoast' === $handler && self::is_handler_available('yoast')) {
            $option = new \WPSEO_Redirect_Option();
            $to_delete = [];
            foreach (array_unique([$relative_path, $norm_path, $norm_path . '/']) as $cand) {
                $item = method_exists($option, 'get') ? $option->get($cand) : false;
                if ($item) {
                    $to_delete[] = $item;
                }
            }
            if (!empty($to_delete) && method_exists($option, 'delete') && method_exists($option, 'save')) {
                $option->delete($to_delete);
                $option->save();
                $manager = new \WPSEO_Redirect_Manager();
                if (method_exists($manager, 'export_redirects')) {
                    $manager->export_redirects();
                }
                return true;
            }
            return false;
        }

        return false;
    }

    /**
     * Check whether a Rank Math sources array contains an exact pattern match.
     *
     * @param mixed  $sources Rank Math serialized/array sources.
     * @param string $pattern Trimmed relative path pattern.
     * @return bool
     */
    private static function rank_math_sources_match($sources, $pattern) {
        if (!is_array($sources)) {
            return false;
        }
        foreach ($sources as $src) {
            if (
                is_array($src) &&
                isset($src['pattern']) &&
                trim((string) $src['pattern'], '/') === $pattern
            ) {
                return true;
            }
        }
        return false;
    }
}
