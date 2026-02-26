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
        // Only run on 404 pages natively OR if we forcibly want to check every request.
        // It's safer to run on 404 to avoid checking options on every single valid page load.
        if (!is_404()) {
            return;
        }

        $redirect_map = get_option('fsdm_redirect_map', []);
        
        if (empty($redirect_map) || !is_array($redirect_map)) {
            return;
        }

        // Get the current URL requested by the visitor
        $current_url = home_url(add_query_arg([], $GLOBALS['wp']->request));
        
        // Also check with trailing slash and without trailing slash for robust matching
        $current_url_slashed = rtrim($current_url, '/') . '/';
        $current_url_unslashed = rtrim($current_url, '/');

        $target_url = null;

        if (isset($redirect_map[$current_url_slashed])) {
            $target_url = $redirect_map[$current_url_slashed];
        } elseif (isset($redirect_map[$current_url_unslashed])) {
            $target_url = $redirect_map[$current_url_unslashed];
        }

        if ($target_url) {
            wp_safe_redirect(esc_url_raw($target_url), 301);
            exit;
        }
    }
}
