<?php

namespace SmartDeleteManager\Frontend;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles front-end redirects for items that were deleted or trashed via Precision Delete.
 */
class Redirects {

    public function init() {
        add_action('template_redirect', [$this, 'process_redirects']);
    }

    public function process_redirects() {
        // Only run on 404 pages natively to avoid checking options on valid requests.
        if (!is_404()) {
            return;
        }

        $redirect_map = get_option('fsdm_redirect_map', []);

        if (empty($redirect_map) || !is_array($redirect_map)) {
            return;
        }

        $request_path = isset($GLOBALS['wp']->request) ? (string) $GLOBALS['wp']->request : '';
        if ('' === $request_path && isset($_SERVER['REQUEST_URI'])) {
            $parsed_uri_path = wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH);
            $request_path = is_string($parsed_uri_path) ? $parsed_uri_path : '';
        }

        $request_path = ltrim($request_path, '/');
        $current_url = home_url('/' . $request_path);

        // Build candidate lookup keys (with/without trailing slash, decoded/raw, and path-only)
        $candidates = array_unique(array_filter([
            rtrim($current_url, '/') . '/',
            rtrim($current_url, '/'),
            rawurldecode(rtrim($current_url, '/') . '/'),
            rawurldecode(rtrim($current_url, '/')),
            '/' . trim($request_path, '/') . '/',
            '/' . trim($request_path, '/'),
        ]));

        $target_url = null;
        foreach ($candidates as $candidate) {
            if (isset($redirect_map[$candidate]) && !empty($redirect_map[$candidate])) {
                $target_url = $redirect_map[$candidate];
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
        $current_norm = rtrim(rawurldecode($current_url), '/');
        $target_norm  = rtrim(rawurldecode($target_url), '/');
        if ($current_norm === $target_norm) {
            return;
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
