<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin 301 Redirects Manager View.
 *
 * @var array  $fsdm_redirect_map    Map of source URL => target URL.
 * @var string $fsdm_active_handler  Active redirect sync handler slug.
 * @var array  $fsdm_handler_labels  Supported handler labels.
 */
$fsdm_redirect_map   = isset($fsdm_redirect_map) && is_array($fsdm_redirect_map) ? $fsdm_redirect_map : [];
$fsdm_active_handler = isset($fsdm_active_handler) ? (string) $fsdm_active_handler : 'internal';
$fsdm_handler_labels = isset($fsdm_handler_labels) && is_array($fsdm_handler_labels) ? $fsdm_handler_labels : [];
$fsdm_handler_label  = isset($fsdm_handler_labels[$fsdm_active_handler]) ? $fsdm_handler_labels[$fsdm_active_handler] : $fsdm_active_handler;
?>

<div class="wrap fsdm-wrap">
    <?php
    \SmartDeleteManager\Admin\Menu::render_page_header(
        'flux360-precision-delete-redirects',
        __('301 Redirect Manager', 'flux360-precision-delete'),
        __('Manage active 301 redirects created automatically on deletion or added manually. Redirects trigger when a visitor hits a deleted (404) URL.', 'flux360-precision-delete')
    );
    ?>

    <?php if ('internal' !== $fsdm_active_handler): ?>
        <div class="notice notice-info inline" style="margin:0 0 16px;">
            <p>
                <strong><?php esc_html_e('External 301 Sync Active:', 'flux360-precision-delete'); ?></strong>
                <?php
                printf(
                    /* translators: %s: third-party redirect plugin label */
                    esc_html__('New 301 redirects created during deletion are automatically forwarded to %s. Any local rules stored in Precision Delete are listed below and can be exported anytime.', 'flux360-precision-delete'),
                    esc_html($fsdm_handler_label)
                );
                ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="fsdm-card">
        <div class="fsdm-card-header">
            <h2><span><?php esc_html_e('Add / Update 301 Redirect', 'flux360-precision-delete'); ?></span></h2>
        </div>
        <div class="fsdm-card-body">
            <div class="fsdm-redirect-form">
                <div class="fsdm-redirect-field">
                    <label for="fsdm-new-source">
                        <?php esc_html_e('Source URL (Old 404 URL)', 'flux360-precision-delete'); ?>
                    </label>
                    <input type="text" id="fsdm-new-source" class="regular-text" placeholder="<?php echo esc_attr(home_url('/product/old-item/')); ?>" />
                </div>
                <div class="fsdm-redirect-field">
                    <label for="fsdm-new-target">
                        <?php esc_html_e('Target URL (301 Destination)', 'flux360-precision-delete'); ?>
                    </label>
                    <input type="url" id="fsdm-new-target" class="regular-text" placeholder="<?php echo esc_attr(home_url('/product-category/sofas/')); ?>" />
                </div>
                <div class="fsdm-toolbar-group">
                    <button type="button" id="fsdm-add-redirect-btn" class="button button-primary">
                        <?php esc_html_e('Save Redirect', 'flux360-precision-delete'); ?>
                    </button>
                    <span class="spinner fsdm-redirect-loader"></span>
                </div>
            </div>

            <hr class="fsdm-divider" />
            <div class="fsdm-csv-import-section">
                <span class="fsdm-section-title"><?php esc_html_e('Bulk Import 301 Rules (CSV)', 'flux360-precision-delete'); ?></span>
                <div class="fsdm-toolbar" style="margin:8px 0 6px;">
                    <div class="fsdm-toolbar-group">
                        <input type="file" id="fsdm-redirects-csv-file" accept=".csv,text/csv" />
                        <select id="fsdm-redirects-csv-mode">
                            <option value="skip"><?php esc_html_e('Skip Existing Duplicates', 'flux360-precision-delete'); ?></option>
                            <option value="overwrite"><?php esc_html_e('Overwrite Existing Rules', 'flux360-precision-delete'); ?></option>
                        </select>
                        <button type="button" id="fsdm-import-redirects-btn" class="button button-secondary">
                            <?php esc_html_e('Import CSV', 'flux360-precision-delete'); ?>
                        </button>
                        <span class="spinner fsdm-redirect-csv-loader"></span>
                    </div>
                </div>
                <p class="description fsdm-muted" style="margin:0;">
                    <?php esc_html_e('Columns: source_url, target_url (compatible with Precision Delete CSV exports; comma, semicolon, or tab delimiters; self-redirect loops are skipped).', 'flux360-precision-delete'); ?>
                </p>
                <div id="fsdm-redirects-csv-result" class="fsdm-csv-status is-hidden" style="margin-top:10px;"></div>
            </div>
        </div>
    </div>

    <div class="fsdm-card">
        <div class="fsdm-card-header">
            <h2><span><?php esc_html_e('Active Redirect Rules', 'flux360-precision-delete'); ?></span></h2>
            <?php if (!empty($fsdm_redirect_map)): ?>
                <span class="fsdm-result-summary" id="fsdm-redirect-count">
                    <?php
                    printf(
                        /* translators: %d: number of active redirects */
                        esc_html__('%d redirect rule(s) active.', 'flux360-precision-delete'),
                        count($fsdm_redirect_map)
                    );
                    ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="fsdm-card-body">
            <?php if (empty($fsdm_redirect_map)): ?>
                <div class="notice notice-info inline" style="margin:0;">
                    <p><?php esc_html_e('No 301 redirects configured yet.', 'flux360-precision-delete'); ?></p>
                </div>
            <?php else: ?>
                <div class="fsdm-toolbar" style="margin-top:0;">
                    <div class="fsdm-toolbar-group">
                        <button type="button" id="fsdm-delete-selected-redirects" class="button fsdm-btn-danger-outline">
                            <?php esc_html_e('Delete Selected', 'flux360-precision-delete'); ?>
                        </button>
                        <button type="button" id="fsdm-export-redirects-csv" class="button">
                            <?php esc_html_e('Export CSV', 'flux360-precision-delete'); ?>
                        </button>
                        <button type="button" id="fsdm-export-redirection-csv" class="button">
                            <?php esc_html_e('Export for Redirection', 'flux360-precision-delete'); ?>
                        </button>
                        <button type="button" id="fsdm-export-rankmath-csv" class="button">
                            <?php esc_html_e('Export for Rank Math', 'flux360-precision-delete'); ?>
                        </button>
                    </div>
                    <div class="fsdm-toolbar-group">
                        <input type="search" id="fsdm-redirect-filter" class="fsdm-filter-input" placeholder="<?php esc_attr_e('Filter redirects...', 'flux360-precision-delete'); ?>" />
                    </div>
                </div>

                <div class="fsdm-table-wrap">
                    <table class="wp-list-table widefat fixed striped" id="fsdm-redirects-table">
                        <thead>
                            <tr>
                                <th style="width:32px;"><input type="checkbox" id="fsdm-redirect-check-all"></th>
                                <th><?php esc_html_e('Source URL', 'flux360-precision-delete'); ?></th>
                                <th><?php esc_html_e('Target URL (301)', 'flux360-precision-delete'); ?></th>
                                <th style="width:170px;"><?php esc_html_e('Actions', 'flux360-precision-delete'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fsdm_redirect_map as $fsdm_source => $fsdm_target): ?>
                                <tr class="fsdm-redirect-row" data-source="<?php echo esc_attr($fsdm_source); ?>">
                                    <td><input type="checkbox" class="fsdm-redirect-select" value="<?php echo esc_attr($fsdm_source); ?>"></td>
                                    <td class="fsdm-source-cell">
                                        <code><?php echo esc_html($fsdm_source); ?></code>
                                    </td>
                                    <td>
                                        <input type="url" class="fsdm-redirect-target-input fsdm-url-input" value="<?php echo esc_attr($fsdm_target); ?>" />
                                    </td>
                                    <td>
                                        <div class="fsdm-row-actions-inline">
                                            <button type="button" class="button fsdm-update-redirect-btn">
                                                <?php esc_html_e('Update', 'flux360-precision-delete'); ?>
                                            </button>
                                            <button type="button" class="button fsdm-remove-redirect-btn fsdm-btn-danger-outline">
                                                <?php esc_html_e('Delete', 'flux360-precision-delete'); ?>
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
