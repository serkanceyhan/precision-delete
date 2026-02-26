<?php

namespace SmartDeleteManager\Frontend;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Integration class for frontend product pages.
 * Adds a "Precision Delete" action button on WooCommerce single product pages
 * for users that have the fsdm_use_plugin capability.
 */
class Integration {

    public function init() {
        // Only show the button to authorized users
        if (!is_user_logged_in() || !current_user_can('fsdm_use_plugin')) {
            return;
        }

        // ─── Backend: Add a meta box on product / post edit screens ───
        add_action('add_meta_boxes', [$this, 'add_meta_box']);

        // ─── Frontend: WooCommerce single product page button ───
        // Priority 5 so it appears before price / add-to-cart
        add_action('woocommerce_single_product_summary', [$this, 'render_product_button'], 5);

        // Load a tiny inline script for the modal
        add_action('wp_footer', [$this, 'render_modal_script']);
        add_action('admin_footer', [$this, 'render_modal_script']);
    }

    /** Adds a meta box on post/product edit screens */
    public function add_meta_box() {
        add_meta_box(
            'fsdm_quick_delete',
            __('Precision Delete', 'flux360-precision-delete'),
            [$this, 'render_meta_box'],
            ['product', 'post', 'page'],
            'side',
            'low'
        );
    }

    /** Renders the "Delete this post" meta box in the editor sidebar */
    public function render_meta_box($post) {
        printf(
            '<p style="margin:0 0 8px;font-size:12px;color:#666;">%s</p>' .
            '<button type="button" class="button fsdm-quick-delete-btn" data-id="%d" data-title="%s" data-context="backend" style="width:100%%; color:#b32d2e; border-color:#b32d2e;">%s</button>',
            esc_html__('Quickly trash or permanently delete this item using Precision Delete.', 'flux360-precision-delete'),
            esc_attr($post->ID),
            esc_attr($post->post_title),
            esc_html__('⚡ Precision Delete…', 'flux360-precision-delete')
        );
    }

    /** Inlines a small button on the single product page frontend */
    public function render_product_button() {
        global $post;
        if (!$post) return;

        printf(
            '<div class="fsdm-frontend-action" style="margin-bottom:10px;">' .
            '<button type="button" class="button fsdm-quick-delete-btn" data-id="%d" data-title="%s" data-context="frontend" ' .
            'style="background:transparent; border:1px solid #c0392b; color:#c0392b; padding:6px 12px; cursor:pointer; border-radius:3px; font-size:12px;">%s</button>' .
            '</div>',
            esc_attr($post->ID),
            esc_attr($post->post_title),
            esc_html__('⚡ Precision Delete this product', 'flux360-precision-delete')
        );
    }

    /** Inlines a small modal and handling script */
    public function render_modal_script() {
        // Only run once
        if (defined('FSDM_INTEGRATION_SCRIPT_DONE')) return;
        define('FSDM_INTEGRATION_SCRIPT_DONE', true);

        $ajaxurl  = admin_url('admin-ajax.php');
        $nonce    = wp_create_nonce('fsdm_nonce');
        $home_url = home_url('/');
        ?>
        <!-- FSDM Quick Delete Modal -->
        <div id="fsdm-quick-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.6); z-index:99999; align-items:center; justify-content:center;">
            <div style="background:#fff; border-radius:6px; padding:25px; max-width:420px; width:90%; box-shadow:0 10px 40px rgba(0,0,0,.3);">
                <h3 style="margin:0 0 5px;"><?php esc_html_e('Precision Delete', 'flux360-precision-delete'); ?></h3>
                <p id="fsdm-qm-title" style="margin:0 0 15px; font-style:italic; color:#666;"></p>
                <label style="display:block; margin-bottom:8px; font-size:13px;">
                    <?php esc_html_e('Redirect URL (leave blank for homepage):', 'flux360-precision-delete'); ?>
                </label>
                <input type="url" id="fsdm-qm-redirect" style="width:100%; margin-bottom:15px; padding:6px; border:1px solid #ccc; border-radius:3px;" placeholder="<?php echo esc_attr($home_url); ?>" />
                <div style="display:flex; gap:8px; justify-content:flex-end;">
                    <button id="fsdm-qm-cancel" class="button" type="button"><?php esc_html_e('Cancel', 'flux360-precision-delete'); ?></button>
                    <button id="fsdm-qm-trash" class="button button-secondary" type="button" style="color:#555;"><?php esc_html_e('Move to Trash', 'flux360-precision-delete'); ?></button>
                    <button id="fsdm-qm-force" class="button button-primary" type="button" style="background:#c0392b; border-color:#a93226;"><?php esc_html_e('Force Delete', 'flux360-precision-delete'); ?></button>
                </div>
            </div>
        </div>

        <script>
        (function () {
            var modal = document.getElementById('fsdm-quick-modal');
            if (!modal) return;

            var currentId = null;

            function showModal(id, title) {
                currentId = id;
                document.getElementById('fsdm-qm-title').textContent = title;
                document.getElementById('fsdm-qm-redirect').value = '';
                modal.style.display = 'flex';
            }

            function hideModal() { modal.style.display = 'none'; }

            // Open on any "quick delete" button click
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.fsdm-quick-delete-btn');
                if (!btn) return;
                e.preventDefault();
                showModal(btn.dataset.id, btn.dataset.title);
            });

            document.getElementById('fsdm-qm-cancel').addEventListener('click', hideModal);
            modal.addEventListener('click', function(e) { if (e.target === modal) hideModal(); });

            function doDelete(forceDelete) {
                var redirectUrl = document.getElementById('fsdm-qm-redirect').value.trim() || <?php echo wp_json_encode($home_url); ?>;
                var data = new FormData();
                data.append('action', 'fsdm_process_delete');
                data.append('security', <?php echo wp_json_encode($nonce); ?>);
                data.append('force_delete', forceDelete ? 'true' : 'false');
                data.append('items[0][id]', currentId);
                data.append('items[0][redirect]', 'true');
                data.append('items[0][target_url]', redirectUrl);

                fetch(<?php echo wp_json_encode($ajaxurl); ?>, { method: 'POST', body: data })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (res.success) {
                            window.location.href = redirectUrl;
                        } else {
                            alert(res.data || 'Error');
                        }
                    });
            }

            document.getElementById('fsdm-qm-trash').addEventListener('click', function() { doDelete(false); });
            document.getElementById('fsdm-qm-force').addEventListener('click', function() { doDelete(true); });
        })();
        </script>
        <?php
    }
}
