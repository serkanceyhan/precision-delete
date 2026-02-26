<?php
if (!defined('ABSPATH')) exit;

/**
 * Admin Trash View - Trash Manager
 * Shows all trashed posts/pages/products with Restore & Force Delete actions.
 */

global $wpdb;
// Direct SQL query to bypass ANY plugin or filter that hides 'trash' status (like WooCommerce sometimes does)
$fsdm_cache_key = 'fsdm_trash_list';
$fsdm_cache_group = 'fsdm_admin';
$fsdm_trash_items = wp_cache_get($fsdm_cache_key, $fsdm_cache_group);

if (false === $fsdm_trash_items) {
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
    $fsdm_trash_items = $wpdb->get_results(
        "SELECT ID, post_title, post_type, post_modified 
         FROM {$wpdb->posts} 
         WHERE post_status = 'trash' 
         AND post_type IN ('post', 'page', 'product') 
         ORDER BY post_modified DESC 
         LIMIT 200"
    );
    // phpcs:enable
    wp_cache_set($fsdm_cache_key, $fsdm_trash_items, $fsdm_cache_group, 30); // Cache for 30 seconds to ease DB load
}
?>

<div class="wrap">
    <h1><?php esc_html_e('Trash Manager', 'flux360-precision-delete'); ?></h1>
    <p class="description">
        <?php esc_html_e('Items listed here are currently in the WordPress trash. You can restore them to their original status or permanently delete them.', 'flux360-precision-delete'); ?>
    </p>

    <?php if (empty($fsdm_trash_items)): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e('Trash is empty. Nothing to show here!', 'flux360-precision-delete'); ?> 🎉</p>
        </div>
    <?php else: ?>
        <p>
            <button id="fsdm-restore-bulk" class="button button-secondary">
                <?php esc_html_e('Restore Selected', 'flux360-precision-delete'); ?>
            </button>
            <button id="fsdm-force-bulk" class="button button-primary" style="background:#c0392b; border-color:#a93226;">
                <?php esc_html_e('Force Delete Selected', 'flux360-precision-delete'); ?>
            </button>
        </p>

        <table class="wp-list-table widefat fixed striped" id="fsdm-trash-table">
            <thead>
                <tr>
                    <th style="width:30px;"><input type="checkbox" id="fsdm-trash-check-all"></th>
                    <th><?php esc_html_e('Title', 'flux360-precision-delete'); ?></th>
                    <th style="width:120px;"><?php esc_html_e('Type', 'flux360-precision-delete'); ?></th>
                    <th style="width:180px;"><?php esc_html_e('Trashed On', 'flux360-precision-delete'); ?></th>
                    <th style="width:220px;"><?php esc_html_e('Actions', 'flux360-precision-delete'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fsdm_trash_items as $fsdm_item): ?>
                    <?php $fsdm_edit_link = get_edit_post_link($fsdm_item->ID); ?>
                    <tr class="fsdm-trash-row" data-id="<?php echo esc_attr($fsdm_item->ID); ?>">
                        <td><input type="checkbox" class="fsdm-trash-select" value="<?php echo esc_attr($fsdm_item->ID); ?>"></td>
                        <td>
                            <strong><?php echo esc_html($fsdm_item->post_title ?: __('(no title)', 'flux360-precision-delete')); ?></strong>
                            <div style="font-size:11px; color:#666;">ID: <?php echo esc_html($fsdm_item->ID); ?></div>
                        </td>
                        <td>
                            <span style="background:#eee; padding:2px 6px; border-radius:3px; font-size:11px;">
                                <?php echo esc_html($fsdm_item->post_type); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo esc_html(
                                date_i18n('Y-m-d H:i', strtotime($fsdm_item->post_modified))
                            ); ?>
                        </td>
                        <td>
                            <button class="button fsdm-restore-btn" data-id="<?php echo esc_attr($fsdm_item->ID); ?>" style="margin-right:5px;">
                                ↩ <?php esc_html_e('Restore', 'flux360-precision-delete'); ?>
                            </button>
                            <button class="button fsdm-forcedel-btn" data-id="<?php echo esc_attr($fsdm_item->ID); ?>" style="color:#b32d2e; border-color:#b32d2e;">
                                ✕ <?php esc_html_e('Force Delete', 'flux360-precision-delete'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p style="color:#666; font-size:12px; margin-top:10px;">
            <?php
            printf(
                // translators: %d is the number of items in trash
                esc_html__('%d item(s) found in trash.', 'flux360-precision-delete'),
                count($fsdm_trash_items)
            );
            ?>
        </p>
    <?php endif; ?>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    const ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
    const nonce   = <?php echo wp_json_encode(wp_create_nonce('fsdm_nonce')); ?>;

    // Check all toggle
    $('#fsdm-trash-check-all').on('change', function() {
        $('.fsdm-trash-select').prop('checked', $(this).is(':checked'));
    });

    // Helper: perform AJAX action
    const doAction = (action, ids, callback) => {
        if (!ids.length) {
            alert(<?php echo wp_json_encode(__('No items selected.', 'flux360-precision-delete')); ?>);
            return;
        }
        $.post(ajaxurl, { action: action, ids: ids, security: nonce }, function(res) {
            if (res.success) {
                if (callback) callback(ids);
            } else {
                alert(res.data || <?php echo wp_json_encode(__('Action failed.', 'flux360-precision-delete')); ?>);
            }
        });
    };

    // Single Restore
    $(document).on('click', '.fsdm-restore-btn', function() {
        const id = $(this).data('id');
        const row = $(this).closest('tr');
        doAction('fsdm_restore_item', [id], function() {
            row.fadeOut(300, function() { row.remove(); });
        });
    });

    // Single Force Delete
    $(document).on('click', '.fsdm-forcedel-btn', function() {
        if (!confirm(<?php echo wp_json_encode(__('Permanently delete this item? This cannot be undone.', 'flux360-precision-delete')); ?>)) return;
        const id = $(this).data('id');
        const row = $(this).closest('tr');
        doAction('fsdm_force_delete_item', [id], function() {
            row.fadeOut(300, function() { row.remove(); });
        });
    });

    // Bulk Restore
    $('#fsdm-restore-bulk').on('click', function() {
        const ids = $('.fsdm-trash-select:checked').map(function() { return $(this).val(); }).get();
        doAction('fsdm_restore_item', ids, function(deletedIds) {
            deletedIds.forEach(function(id) {
                $('[data-id="' + id + '"]').fadeOut(300, function() { $(this).remove(); });
            });
        });
    });

    // Bulk Force Delete
    $('#fsdm-force-bulk').on('click', function() {
        const ids = $('.fsdm-trash-select:checked').map(function() { return $(this).val(); }).get();
        if (!ids.length) { alert(<?php echo wp_json_encode(__('No items selected.', 'flux360-precision-delete')); ?>); return; }
        if (!confirm(<?php echo wp_json_encode(__('Permanently delete all selected items? This cannot be undone.', 'flux360-precision-delete')); ?>)) return;
        doAction('fsdm_force_delete_item', ids, function(deletedIds) {
            deletedIds.forEach(function(id) {
                $('[data-id="' + id + '"]').fadeOut(300, function() { $(this).remove(); });
            });
        });
    });
});
</script>
