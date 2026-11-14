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
            '<button type="button" class="button fsdm-quick-delete-btn" data-id="%d" data-title="%s" data-post-type="%s" data-context="backend" style="width:100%%; color:#b32d2e; border-color:#b32d2e;">%s</button>',
            esc_html__('Quickly trash or permanently delete this item using Precision Delete.', 'flux360-precision-delete'),
            esc_attr($post->ID),
            esc_attr($post->post_title),
            esc_attr($post->post_type),
            esc_html__('⚡ Precision Delete…', 'flux360-precision-delete')
        );
    }

    /** Inlines a small button on the single product page frontend */
    public function render_product_button() {
        global $post;
        if (!$post) return;

        printf(
            '<div class="fsdm-frontend-action" style="margin-bottom:10px;">' .
            '<button type="button" class="button fsdm-quick-delete-btn" data-id="%d" data-title="%s" data-post-type="%s" data-context="frontend" ' .
            'style="background:transparent; border:1px solid #c0392b; color:#c0392b; padding:6px 12px; cursor:pointer; border-radius:3px; font-size:12px;">%s</button>' .
            '</div>',
            esc_attr($post->ID),
            esc_attr($post->post_title),
            esc_attr($post->post_type),
            esc_html__('⚡ Precision Delete this product', 'flux360-precision-delete')
        );
    }

    /** Inlines a small modal and handling script */
    public function render_modal_script() {
        // Only run once
        if (defined('FSDM_INTEGRATION_SCRIPT_DONE')) return;
        define('FSDM_INTEGRATION_SCRIPT_DONE', true);

        $ajaxurl    = admin_url('admin-ajax.php');
        $admin_list = admin_url('edit.php');
        $nonce      = wp_create_nonce('fsdm_nonce');
        $home_url   = home_url('/');
        ?>
        <!-- FSDM Quick Delete Modal -->
        <div id="fsdm-quick-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.6); z-index:99999; align-items:center; justify-content:center;">
            <div style="background:#fff; border-radius:6px; padding:25px; max-width:420px; width:90%; box-shadow:0 10px 40px rgba(0,0,0,.3);">
                <h3 style="margin:0 0 5px;"><?php esc_html_e('Precision Delete', 'flux360-precision-delete'); ?></h3>
                <p id="fsdm-qm-title" style="margin:0 0 15px; font-style:italic; color:#666;"></p>
                <label style="display:block; margin-bottom:10px; font-size:13px;">
                    <input type="checkbox" id="fsdm-qm-apply-redirect" checked />
                    <?php esc_html_e('Apply 301 Redirect', 'flux360-precision-delete'); ?>
                </label>
                <label style="display:block; margin-bottom:8px; font-size:13px;">
                    <?php esc_html_e('Redirect URL (leave blank for homepage):', 'flux360-precision-delete'); ?>
                </label>
                <input type="url" id="fsdm-qm-redirect" style="width:100%; margin-bottom:15px; padding:6px; border:1px solid #ccc; border-radius:3px; box-sizing:border-box;" placeholder="<?php echo esc_attr($home_url); ?>" />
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
            var currentContext = 'frontend';
            var currentPostType = 'post';
            var isSubmitting = false;

            var btnCancel = document.getElementById('fsdm-qm-cancel');
            var btnTrash = document.getElementById('fsdm-qm-trash');
            var btnForce = document.getElementById('fsdm-qm-force');
            var applyRedirectCheck = document.getElementById('fsdm-qm-apply-redirect');
            var redirectInput = document.getElementById('fsdm-qm-redirect');

            function setLoading(loading) {
                isSubmitting = loading;
                btnCancel.disabled = loading;
                btnTrash.disabled = loading;
                btnForce.disabled = loading;
            }

            function showModal(id, title, context, postType) {
                currentId = id;
                currentContext = context || 'frontend';
                currentPostType = postType || 'post';
                document.getElementById('fsdm-qm-title').textContent = title || '';
                redirectInput.value = '';
                applyRedirectCheck.checked = true;
                redirectInput.disabled = false;
                setLoading(false);
                modal.style.display = 'flex';
            }

            function hideModal() {
                if (isSubmitting) return;
                modal.style.display = 'none';
            }

            applyRedirectCheck.addEventListener('change', function() {
                redirectInput.disabled = !this.checked;
            });

            // Open on any "quick delete" button click
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.fsdm-quick-delete-btn');
                if (!btn) return;
                e.preventDefault();
                showModal(btn.dataset.id, btn.dataset.title, btn.dataset.context, btn.dataset.postType);
            });

            btnCancel.addEventListener('click', hideModal);
            modal.addEventListener('click', function(e) { if (e.target === modal) hideModal(); });

            function doDelete(forceDelete) {
                if (isSubmitting || !currentId) return;

                if (forceDelete && !window.confirm(<?php echo wp_json_encode(__('Are you sure you want to PERMANENTLY delete this item? This cannot be undone.', 'flux360-precision-delete')); ?>)) {
                    return;
                }

                var applyRedirect = applyRedirectCheck.checked;
                var redirectUrl = redirectInput.value.trim() || <?php echo wp_json_encode($home_url); ?>;
                var data = new FormData();
                data.append('action', 'fsdm_process_delete');
                data.append('security', <?php echo wp_json_encode($nonce); ?>);
                data.append('force_delete', forceDelete ? 'true' : 'false');
                data.append('items[0][id]', currentId);
                data.append('items[0][redirect]', applyRedirect ? 'true' : 'false');
                data.append('items[0][target_url]', applyRedirect ? redirectUrl : '');

                setLoading(true);
                fetch(<?php echo wp_json_encode($ajaxurl); ?>, { method: 'POST', body: data })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (res && res.success) {
                            if (res.data && res.data.errors && res.data.errors.length && !res.data.processed) {
                                alert(res.data.errors.join('\n'));
                                setLoading(false);
                                return;
                            }
                            if (currentContext === 'backend') {
                                var listUrl = <?php echo wp_json_encode($admin_list); ?>;
                                if (currentPostType && currentPostType !== 'post') {
                                    listUrl += '?post_type=' + encodeURIComponent(currentPostType);
                                }
                                window.location.href = listUrl;
                            } else {
                                window.location.href = applyRedirect ? redirectUrl : <?php echo wp_json_encode($home_url); ?>;
                            }
                        } else {
                            var msg = (res && typeof res.data === 'string') ? res.data : <?php echo wp_json_encode(__('Action failed.', 'flux360-precision-delete')); ?>;
                            alert(msg);
                            setLoading(false);
                        }
                    })
                    .catch(function() {
                        alert(<?php echo wp_json_encode(__('Request failed. Please try again.', 'flux360-precision-delete')); ?>);
                        setLoading(false);
                    });
            }

            btnTrash.addEventListener('click', function() { doDelete(false); });
            btnForce.addEventListener('click', function() { doDelete(true); });
        })();
        </script>
        <?php
    }
}
