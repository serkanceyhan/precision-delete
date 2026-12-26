<?php

namespace SmartDeleteManager\Frontend;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles front-end redirects for items that were deleted or trashed via Precision Delete.
 */
class Redirects {

    const OPTION_MAP        = 'fsdm_redirect_map';
    const OPTION_STATS      = 'fsdm_redirect_stats';
    const OPTION_TRACK_HITS = 'fsdm_track_redirect_hits';

    public function init() {
        add_action('template_redirect', [$this, 'process_redirects'], 0);
    }

    /**
     * Check whether frontend 301 hit tracking is enabled.
     *
     * @return bool
     */
    public static function is_hit_tracking_enabled() {
        $val = get_option(self::OPTION_TRACK_HITS, '1');
        return ('1' === (string) $val || true === $val);
    }

    /**
     * Return stored per-rule redirect hit statistics.
     *
     * @return array<string, array{hits:int, last_hit:string}>
     */
    public static function get_stats() {
        $stats = get_option(self::OPTION_STATS, []);
        return is_array($stats) ? $stats : [];
    }

    /**
     * Increment hit count and update last_hit timestamp for a matched redirect rule.
     *
     * @param string $source_key Exact key inside fsdm_redirect_map.
     * @return void
     */
    public static function record_hit($source_key) {
        $source_key = (string) $source_key;
        if ('' === $source_key || !self::is_hit_tracking_enabled()) {
            return;
        }

        $stats = self::get_stats();
        $prev_hits = (isset($stats[$source_key]['hits'])) ? intval($stats[$source_key]['hits']) : 0;

        $stats[$source_key] = [
            'hits'     => $prev_hits + 1,
            'last_hit' => current_time('mysql'),
        ];

        update_option(self::OPTION_STATS, $stats, false);
    }

    /**
     * Remove statistics entries for deleted/restored redirect source keys.
     *
     * @param array $source_keys List of keys removed from fsdm_redirect_map.
     * @return void
     */
    public static function remove_stats_keys($source_keys) {
        if (!is_array($source_keys) || empty($source_keys)) {
            return;
        }

        $stats = self::get_stats();
        if (empty($stats)) {
            return;
        }

        $changed = false;
        foreach ($source_keys as $key) {
            $key = (string) $key;
            if ('' !== $key && isset($stats[$key])) {
                unset($stats[$key]);
                $changed = true;
            }
        }

        if ($changed) {
            update_option(self::OPTION_STATS, $stats, false);
        }
    }

    /**
     * Move a statistics entry when a redirect rule's source key changes.
     *
     * @param string $old_key Previous source key.
     * @param string $new_key New source key.
     * @return void
     */
    public static function rename_stats_key($old_key, $new_key) {
        $old_key = (string) $old_key;
        $new_key = (string) $new_key;
        if ('' === $old_key || '' === $new_key || $old_key === $new_key) {
            return;
        }

        $stats = self::get_stats();
        if (!isset($stats[$old_key])) {
            return;
        }

        if (!isset($stats[$new_key])) {
            $stats[$new_key] = $stats[$old_key];
        } else {
            $stats[$new_key]['hits'] = intval($stats[$new_key]['hits'] ?? 0) + intval($stats[$old_key]['hits'] ?? 0);
            if (!empty($stats[$old_key]['last_hit']) && (empty($stats[$new_key]['last_hit']) || $stats[$old_key]['last_hit'] > $stats[$new_key]['last_hit'])) {
                $stats[$new_key]['last_hit'] = $stats[$old_key]['last_hit'];
            }
        }
        unset($stats[$old_key]);
        update_option(self::OPTION_STATS, $stats, false);
    }

    /**
     * Normalize a URL or root-relative path into a canonical comparable string
     * so full local URLs and root-relative paths match reliably during validation.
     *
     * @param string $url Raw or normalized URL/path.
     * @return string
     */
    public static function normalize_compare_key($url) {
        $url = trim((string) $url);
        if ('' === $url) {
            return '';
        }

        $home_host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
        $parsed    = wp_parse_url($url);

        if (!is_array($parsed)) {
            return strtolower(rtrim(rawurldecode($url), '/'));
        }

        $host  = isset($parsed['host']) ? strtolower((string) $parsed['host']) : '';
        $path  = isset($parsed['path']) ? (string) $parsed['path'] : '/';
        $path  = '/' . ltrim(rawurldecode($path), '/');
        $path  = ('/' === $path) ? '/' : rtrim($path, '/');
        $query = isset($parsed['query']) && '' !== $parsed['query'] ? '?' . $parsed['query'] : '';

        if ('' === $host || ('' !== $home_host && $host === $home_host)) {
            return strtolower($path . $query);
        }

        $scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : 'https';
        return strtolower($scheme . '://' . $host . $path . $query);
    }

    /**
     * Check whether a local source URL currently resolves to an active published post/product/page.
     *
     * @param string $source_url Source URL or root-relative path.
     * @return array|null Conflict details array or null when no published item matches.
     */
    public static function find_published_post_conflict($source_url) {
        $source_url = trim((string) $source_url);
        if ('' === $source_url) {
            return null;
        }

        $full_url = $source_url;
        if (0 === strpos($source_url, '/')) {
            $full_url = home_url($source_url);
        } else {
            $home_host   = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
            $source_host = strtolower((string) wp_parse_url($source_url, PHP_URL_HOST));
            if ('' !== $home_host && '' !== $source_host && $home_host !== $source_host) {
                return null;
            }
        }

        $post_id = 0;
        if (function_exists('url_to_postid')) {
            $post_id = intval(url_to_postid($full_url));
        }

        if ($post_id <= 0) {
            return null;
        }

        $post = get_post($post_id);
        if (!$post || 'publish' !== $post->post_status) {
            return null;
        }

        $edit_url = function_exists('get_edit_post_link') ? (string) get_edit_post_link($post_id, 'raw') : '';

        return [
            'post_id'   => $post_id,
            'title'     => get_the_title($post_id),
            'post_type' => $post->post_type,
            'edit_url'  => $edit_url,
        ];
    }

    /**
     * Validate a candidate redirect rule against self-redirects, redirect loops,
     * and active published post permalink conflicts.
     *
     * @param string $source          Normalized source URL.
     * @param string $target          Normalized target URL.
     * @param array  $redirect_map    Existing redirect map.
     * @param string $original_source Optional existing source key being edited.
     * @param bool   $check_published Whether to check url_to_postid() for published conflicts.
     * @return array{valid:bool, error_code:string, error:string, warnings:array<int, string>, conflict:array|null}
     */
    public static function validate_rule($source, $target, $redirect_map = [], $original_source = '', $check_published = true) {
        $norm_source = self::normalize_compare_key($source);
        $norm_target = self::normalize_compare_key($target);

        if ('' === $norm_source || '' === $norm_target) {
            return [
                'valid'      => false,
                'error_code' => 'invalid_url',
                'error'      => __('Both Source URL and Target URL must be valid URLs or root-relative paths.', 'flux360-precision-delete'),
                'warnings'   => [],
                'conflict'   => null,
            ];
        }

        if ($norm_source === $norm_target) {
            return [
                'valid'      => false,
                'error_code' => 'self_redirect',
                'error'      => __('Self-redirect blocked: Source URL and Target URL point to the same location.', 'flux360-precision-delete'),
                'warnings'   => [],
                'conflict'   => null,
            ];
        }

        // Build normalized lookup of existing rules (excluding the edited source key)
        $edges = [];
        if (is_array($redirect_map)) {
            foreach ($redirect_map as $existing_src => $existing_tgt) {
                if ('' !== $original_source && (string) $existing_src === (string) $original_source) {
                    continue;
                }
                $k_src = self::normalize_compare_key($existing_src);
                $k_tgt = self::normalize_compare_key($existing_tgt);
                if ('' !== $k_src && '' !== $k_tgt) {
                    $edges[$k_src] = $k_tgt;
                }
            }
        }

        // Follow existing hops starting at the new target to detect direct (A->B->A) or multi-hop loops
        $visited = [$norm_source => true];
        $cursor  = $norm_target;
        $hops    = 0;
        $max_hops = 12;

        while (isset($edges[$cursor]) && $hops < $max_hops) {
            $next = $edges[$cursor];
            if ($next === $norm_source) {
                $msg = (0 === $hops)
                    ? sprintf(
                        /* translators: 1: target URL, 2: source URL */
                        __('Redirect loop detected: %1$s already redirects back to %2$s.', 'flux360-precision-delete'),
                        $target,
                        $source
                    )
                    : sprintf(
                        /* translators: 1: source URL, 2: target URL */
                        __('Redirect loop detected: adding %1$s -> %2$s creates a circular redirect chain.', 'flux360-precision-delete'),
                        $source,
                        $target
                    );

                return [
                    'valid'      => false,
                    'error_code' => 'redirect_loop',
                    'error'      => $msg,
                    'warnings'   => [],
                    'conflict'   => null,
                ];
            }

            if (isset($visited[$cursor])) {
                break;
            }
            $visited[$cursor] = true;
            $cursor = $next;
            $hops++;
        }

        $warnings = [];
        $conflict = null;

        if ($check_published) {
            $conflict = self::find_published_post_conflict($source);
            if ($conflict) {
                $warnings[] = sprintf(
                    /* translators: 1: published post title, 2: post ID */
                    __('Active URL conflict: Source URL currently matches the published item "%1$s" (ID #%2$d). The built-in 301 handler leaves published content available at its current URL.', 'flux360-precision-delete'),
                    $conflict['title'],
                    $conflict['post_id']
                );
            }
        }

        return [
            'valid'      => true,
            'error_code' => '',
            'error'      => '',
            'warnings'   => $warnings,
            'conflict'   => $conflict,
        ];
    }

    /**
     * Inspect an existing redirect map for legacy loops, self-redirects, or active published URL conflicts.
     *
     * @param array $redirect_map Existing redirect map.
     * @param int   $max_published_checks Maximum number of rules to inspect via url_to_postid().
     * @return array<string, array{type:string, label:string, message:string}>
     */
    public static function detect_map_issues($redirect_map, $max_published_checks = 100) {
        $issues = [];
        if (!is_array($redirect_map) || empty($redirect_map)) {
            return $issues;
        }

        $checked_published = 0;
        foreach ($redirect_map as $source => $target) {
            $check_pub = ($checked_published < $max_published_checks);
            if ($check_pub) {
                $checked_published++;
            }

            $res = self::validate_rule($source, $target, $redirect_map, (string) $source, $check_pub);
            if (!$res['valid']) {
                $issues[(string) $source] = [
                    'type'    => 'error',
                    'label'   => ('self_redirect' === $res['error_code'])
                        ? __('Self-Redirect', 'flux360-precision-delete')
                        : __('Redirect Loop', 'flux360-precision-delete'),
                    'message' => $res['error'],
                ];
            } elseif (!empty($res['warnings'])) {
                $issues[(string) $source] = [
                    'type'    => 'warning',
                    'label'   => __('Active URL Conflict', 'flux360-precision-delete'),
                    'message' => $res['warnings'][0],
                ];
            }
        }

        return $issues;
    }

    public function process_redirects() {
        // Run after the main query, before WordPress redirects attachment URLs or guesses a canonical URL.
        if (!is_404() && !is_attachment()) {
            return;
        }

        $redirect_map = get_option(self::OPTION_MAP, []);

        if (empty($redirect_map) || !is_array($redirect_map)) {
            return;
        }

        // The rewrite path can omit the language prefix or the site's subdirectory.
        $request_path = isset($_SERVER['REQUEST_URI'])
            ? wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Used only for an exact lookup of configured rule keys.
            : null;
        if (is_string($request_path) && '' !== $request_path) {
            $request_path = '/' . ltrim($request_path, '/');
            $current_url = \WP_Http::make_absolute_url($request_path, home_url('/'));
        } else {
            $rewrite_path = isset($GLOBALS['wp']->request) ? (string) $GLOBALS['wp']->request : '';
            $current_url = home_url('/' . ltrim($rewrite_path, '/'));
            $request_path = (string) wp_parse_url($current_url, PHP_URL_PATH);
        }

        // Build candidate lookup keys (with/without trailing slash, decoded/raw, and path-only)
        $source_path = '/' . trim($request_path, '/');
        $candidates = array_unique(array_filter([
            rtrim($current_url, '/') . '/',
            rtrim($current_url, '/'),
            rawurldecode(rtrim($current_url, '/') . '/'),
            rawurldecode(rtrim($current_url, '/')),
            trailingslashit($source_path),
            $source_path,
            rawurldecode(trailingslashit($source_path)),
            rawurldecode($source_path),
        ]));

        $matched_key = null;
        $target_url  = null;
        foreach ($candidates as $candidate) {
            if (isset($redirect_map[$candidate]) && !empty($redirect_map[$candidate])) {
                $matched_key = $candidate;
                $target_url  = $redirect_map[$candidate];
                break;
            }
        }

        if (!$target_url) {
            return;
        }

        $target_url = esc_url_raw($target_url);
        if (empty($target_url)) {
            return;
        }

        // Prevent self-redirect loops
        if (self::normalize_compare_key($current_url) === self::normalize_compare_key($target_url)) {
            return;
        }

        if (null !== $matched_key && self::is_hit_tracking_enabled()) {
            self::record_hit($matched_key);
        }

        // Allow explicitly configured target host during safe redirect
        $target_host = wp_parse_url($target_url, PHP_URL_HOST);
        $allow_host_filter = null;
        if ($target_host) {
            $allow_host_filter = static function ($hosts) use ($target_host) {
                $hosts[] = $target_host;
                return array_unique($hosts);
            };
            add_filter('allowed_redirect_hosts', $allow_host_filter);
        }

        wp_safe_redirect($target_url, 301);

        if ($allow_host_filter) {
            remove_filter('allowed_redirect_hosts', $allow_host_filter);
        }

        exit;
    }
}
