<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders the floating "Precision Delete Cart" widget on WP standard list tables
 * and adds Row/Bulk actions to send items to the cart.
 */
class CartUI {

    public function init() {
        if (!current_user_can('fsdm_use_plugin')) {
            return;
        }

        // Add Bulk Actions to Post, Page, Product
        $post_types = ['post', 'page', 'product'];
        foreach ($post_types as $pt) {
            add_filter("bulk_actions-edit-{$pt}", [$this, 'add_bulk_action']);
            add_filter("handle_bulk_actions-edit-{$pt}", [$this, 'handle_bulk_action'], 10, 3);
        }

        // Add Row Actions
        add_filter('post_row_actions', [$this, 'add_row_action'], 10, 2);
        add_filter('page_row_actions', [$this, 'add_row_action'], 10, 2);

        // Inject HTML markup to footer, only on edit.php
        add_action('admin_footer-edit.php', [$this, 'render_cart_markup']);
    }

    public function add_bulk_action($bulk_actions) {
        $bulk_actions['fsdm_add_cart'] = __('Precision Delete (Add to Cart)', 'flux360-precision-delete');
        return $bulk_actions;
    }

    public function handle_bulk_action($redirect_to, $doaction, $post_ids) {
        if ($doaction !== 'fsdm_add_cart') {
            return $redirect_to;
        }
        
        // Return a flag to tell admin.js to read the IDs and put them in local storage.
        // We'll use a query arg that JS intercepts.
        $ids = implode(',', $post_ids);
        return add_query_arg(['fsdm_cart_add' => $ids], $redirect_to);
    }

    public function add_row_action($actions, $post) {
        if (!in_array($post->post_type, ['post', 'page', 'product'])) {
            return $actions;
        }

        // We'll output a link that admin.js intercepts (prevent default) and stores the ID
        $link = sprintf(
            '<a href="#" class="fsdm-add-to-cart-row" data-id="%d" data-title="%s" style="color: #b32d2e;">%s</a>',
            $post->ID,
            esc_attr($post->post_title),
            __('Precision Delete (Cart)', 'flux360-precision-delete')
        );

        $actions['fsdm_cart'] = $link;
        return $actions;
    }

    public function render_cart_markup() {
        ?>
        <div id="fsdm-cart-widget" class="fsdm-cart-widget" style="display: none;">
            <div class="fsdm-cart-header" id="fsdm-cart-header">
                <span class="fsdm-cart-title"><?php esc_html_e('Delete Cart', 'flux360-precision-delete'); ?></span>
                <span class="fsdm-cart-badge" id="fsdm-cart-badge">0</span>
                <button type="button" class="fsdm-cart-toggle" id="fsdm-cart-toggle">▼</button>
            </div>
            <div class="fsdm-cart-body" id="fsdm-cart-body">
                <div id="fsdm-cart-items-container">
                    <!-- Javascript populates items here via fsdm_get_items_by_id -->
                    <div style="padding:15px; text-align:center; color:#666;"><?php esc_html_e('Loading...', 'flux360-precision-delete'); ?></div>
                </div>
                <div class="fsdm-cart-footer">
                    <button type="button" class="button" id="fsdm-cart-clear"><?php esc_html_e('Clear', 'flux360-precision-delete'); ?></button>
                    <button type="button" class="button button-secondary" id="fsdm-cart-trash"><?php esc_html_e('Trash', 'flux360-precision-delete'); ?></button>
                    <button type="button" class="button button-primary" id="fsdm-cart-force" style="background:#b32d2e; border-color:#8a2425;"><?php esc_html_e('Force Delete', 'flux360-precision-delete'); ?></button>
                </div>
            </div>
        </div>

        <script>
            (function() {
                const urlParams = new URLSearchParams(window.location.search);
                const addIds = urlParams.get('fsdm_cart_add');

                if (addIds) {
                    urlParams.delete('fsdm_cart_add');
                    const query = urlParams.toString();
                    const cleanUrl = window.location.pathname + (query ? '?' + query : '') + window.location.hash;
                    window.history.replaceState({}, document.title, cleanUrl);

                    let cart = [];
                    try {
                        cart = JSON.parse(localStorage.getItem('fsdm_cart') || '[]');
                        if (!Array.isArray(cart)) cart = [];
                    } catch (e) {
                        cart = [];
                    }

                    const newIds = addIds
                        .split(',')
                        .map(id => parseInt(id, 10))
                        .filter(id => Number.isInteger(id) && id > 0);

                    newIds.forEach(id => {
                        if (!cart.includes(id)) cart.push(id);
                    });

                    localStorage.setItem('fsdm_cart', JSON.stringify(cart));
                }
            })();
        </script>
        <?php
    }
}
