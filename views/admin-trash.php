<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Trash View - Trash Manager
 * Shows all trashed posts/pages/products with Restore & Force Delete actions.
 *
 * @var array $fsdm_trash_items Trashed post rows provided by TrashPage::render().
 */
$fsdm_trash_items = isset($fsdm_trash_items) && is_array($fsdm_trash_items) ? $fsdm_trash_items : [];
?>

<div class="wrap fsdm-wrap">
    <?php
    \SmartDeleteManager\Admin\Menu::render_page_header(
        'flux360-precision-delete-trash',
        __('Trash Manager', 'flux360-precision-delete'),
        __('Items listed here are currently in the WordPress trash. Restore them to their original status (clearing active 301 rules) or permanently delete them.', 'flux360-precision-delete')
    );
    ?>

    <div class="fsdm-card">
        <div class="fsdm-card-header">
            <h2><span><?php esc_html_e('Trashed Items', 'flux360-precision-delete'); ?></span></h2>
            <?php if (!empty($fsdm_trash_items)): ?>
                <span class="fsdm-result-summary" id="fsdm-trash-count">
                    <?php
                    printf(
                        // translators: %d is the number of items in trash
                        esc_html__('%d item(s) found in trash.', 'flux360-precision-delete'),
                        count($fsdm_trash_items)
                    );
                    ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="fsdm-card-body">
            <?php if (empty($fsdm_trash_items)): ?>
                <div class="notice notice-success inline" style="margin:0;">
                    <p><?php esc_html_e('Trash is empty. Nothing to show here!', 'flux360-precision-delete'); ?></p>
                </div>
            <?php else: ?>
                <div class="fsdm-toolbar" style="margin-top:0;">
                    <div class="fsdm-toolbar-group">
                        <button type="button" id="fsdm-restore-bulk" class="button button-secondary">
                            <?php esc_html_e('Restore Selected', 'flux360-precision-delete'); ?>
                        </button>
                        <button type="button" id="fsdm-force-bulk" class="button button-primary fsdm-btn-danger">
                            <?php esc_html_e('Force Delete Selected', 'flux360-precision-delete'); ?>
                        </button>
                        <span class="spinner fsdm-trash-loader"></span>
                    </div>
                    <div class="fsdm-toolbar-group">
                        <input type="search" id="fsdm-trash-filter" class="fsdm-filter-input" placeholder="<?php esc_attr_e('Filter trashed items...', 'flux360-precision-delete'); ?>" />
                    </div>
                </div>

                <div id="fsdm-trash-progress-wrap" class="fsdm-progress-wrap" style="display:none;">
                    <div class="fsdm-progress-bar"><div class="fsdm-progress-fill" id="fsdm-trash-progress-fill"></div></div>
                    <div class="fsdm-progress-text" id="fsdm-trash-progress-text"></div>
                </div>

                <div class="fsdm-table-wrap">
                    <table class="wp-list-table widefat fixed striped" id="fsdm-trash-table">
                        <thead>
                            <tr>
                                <th style="width:32px;"><input type="checkbox" id="fsdm-trash-check-all"></th>
                                <th><?php esc_html_e('Title', 'flux360-precision-delete'); ?></th>
                                <th style="width:120px;"><?php esc_html_e('Type', 'flux360-precision-delete'); ?></th>
                                <th style="width:165px;"><?php esc_html_e('Trashed On', 'flux360-precision-delete'); ?></th>
                                <th style="width:240px;"><?php esc_html_e('Actions', 'flux360-precision-delete'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fsdm_trash_items as $fsdm_item): ?>
                                <?php $fsdm_item_title = $fsdm_item->post_title ?: __('(no title)', 'flux360-precision-delete'); ?>
                                <tr class="fsdm-trash-row" data-id="<?php echo esc_attr($fsdm_item->ID); ?>" data-title="<?php echo esc_attr(strtolower($fsdm_item_title)); ?>" data-type="<?php echo esc_attr(strtolower($fsdm_item->post_type)); ?>">
                                    <td><input type="checkbox" class="fsdm-trash-select" value="<?php echo esc_attr($fsdm_item->ID); ?>"></td>
                                    <td>
                                        <strong><?php echo esc_html($fsdm_item_title); ?></strong>
                                        <div class="fsdm-muted">ID: <?php echo esc_html($fsdm_item->ID); ?></div>
                                    </td>
                                    <td>
                                        <span class="type-badge">
                                            <?php echo esc_html($fsdm_item->post_type); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo esc_html(
                                            date_i18n('Y-m-d H:i', strtotime($fsdm_item->post_modified))
                                        ); ?>
                                    </td>
                                    <td>
                                        <div class="fsdm-row-actions-inline">
                                            <button type="button" class="button fsdm-restore-btn" data-id="<?php echo esc_attr($fsdm_item->ID); ?>">
                                                ↩ <?php esc_html_e('Restore', 'flux360-precision-delete'); ?>
                                            </button>
                                            <button type="button" class="button fsdm-forcedel-btn fsdm-btn-danger-outline" data-id="<?php echo esc_attr($fsdm_item->ID); ?>">
                                                ✕ <?php esc_html_e('Force Delete', 'flux360-precision-delete'); ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
