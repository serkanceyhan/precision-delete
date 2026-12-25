<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin 301 Redirects Manager View.
 *
 * @var array  $fsdm_redirect_map          Map of source URL => target URL.
 * @var string $fsdm_active_handler        Active redirect sync handler slug.
 * @var array  $fsdm_handler_labels        Supported handler labels.
 * @var bool   $fsdm_hit_tracking_enabled  Whether frontend hit tracking is active.
 * @var array  $fsdm_redirect_stats        Map of source URL => ['hits' => int, 'last_hit' => string].
 * @var array  $fsdm_rule_issues           Map of source URL => ['type' => string, 'label' => string, 'message' => string].
 * @var string $fsdm_settings_url          URL to Precision Delete settings page.
 */
$fsdm_redirect_map         = isset($fsdm_redirect_map) && is_array($fsdm_redirect_map) ? $fsdm_redirect_map : [];
$fsdm_active_handler       = isset($fsdm_active_handler) ? (string) $fsdm_active_handler : 'internal';
$fsdm_handler_labels       = isset($fsdm_handler_labels) && is_array($fsdm_handler_labels) ? $fsdm_handler_labels : [];
$fsdm_handler_label        = isset($fsdm_handler_labels[$fsdm_active_handler]) ? $fsdm_handler_labels[$fsdm_active_handler] : $fsdm_active_handler;
$fsdm_hit_tracking_enabled = !empty($fsdm_hit_tracking_enabled);
$fsdm_redirect_stats       = isset($fsdm_redirect_stats) && is_array($fsdm_redirect_stats) ? $fsdm_redirect_stats : [];
$fsdm_rule_issues          = isset($fsdm_rule_issues) && is_array($fsdm_rule_issues) ? $fsdm_rule_issues : [];
$fsdm_settings_url         = isset($fsdm_settings_url) ? (string) $fsdm_settings_url : admin_url('admin.php?page=flux360-precision-delete-settings');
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
            <div id="fsdm-redirect-form-notice" class="fsdm-csv-status is-hidden" role="alert"></div>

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
                        <?php if (!$fsdm_hit_tracking_enabled): ?>
                            <span class="fsdm-muted-inline">
                                <?php esc_html_e('Hit tracking disabled', 'flux360-precision-delete'); ?>
                                (<a href="<?php echo esc_url($fsdm_settings_url); ?>"><?php esc_html_e('Settings', 'flux360-precision-delete'); ?></a>)
                            </span>
                        <?php endif; ?>
                        <input type="search" id="fsdm-redirect-filter" class="fsdm-filter-input" placeholder="<?php esc_attr_e('Filter redirects...', 'flux360-precision-delete'); ?>" />
                    </div>
                </div>

                <div class="fsdm-table-wrap">
                    <table class="wp-list-table widefat fixed striped" id="fsdm-redirects-table" data-hit-tracking="<?php echo $fsdm_hit_tracking_enabled ? '1' : '0'; ?>">
                        <thead>
                            <tr>
                                <th style="width:32px;"><input type="checkbox" id="fsdm-redirect-check-all"></th>
                                <th><?php esc_html_e('Source URL', 'flux360-precision-delete'); ?></th>
                                <th><?php esc_html_e('Target URL (301)', 'flux360-precision-delete'); ?></th>
                                <?php if ($fsdm_hit_tracking_enabled): ?>
                                    <th style="width:85px;"><?php esc_html_e('Hits', 'flux360-precision-delete'); ?></th>
                                    <th style="width:155px;"><?php esc_html_e('Last Hit', 'flux360-precision-delete'); ?></th>
                                <?php endif; ?>
                                <th style="width:170px;"><?php esc_html_e('Actions', 'flux360-precision-delete'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fsdm_redirect_map as $fsdm_source => $fsdm_target): ?>
                                <?php
                                $fsdm_row_stat  = isset($fsdm_redirect_stats[$fsdm_source]) && is_array($fsdm_redirect_stats[$fsdm_source]) ? $fsdm_redirect_stats[$fsdm_source] : [];
                                $fsdm_row_hits  = isset($fsdm_row_stat['hits']) ? intval($fsdm_row_stat['hits']) : 0;
                                $fsdm_row_last  = isset($fsdm_row_stat['last_hit']) ? (string) $fsdm_row_stat['last_hit'] : '';
                                $fsdm_row_issue = isset($fsdm_rule_issues[$fsdm_source]) && is_array($fsdm_rule_issues[$fsdm_source]) ? $fsdm_rule_issues[$fsdm_source] : null;
                                ?>
                                <tr class="fsdm-redirect-row" data-source="<?php echo esc_attr($fsdm_source); ?>" data-hits="<?php echo esc_attr((string) $fsdm_row_hits); ?>" data-last-hit="<?php echo esc_attr($fsdm_row_last); ?>">
                                    <td><input type="checkbox" class="fsdm-redirect-select" value="<?php echo esc_attr($fsdm_source); ?>"></td>
                                    <td class="fsdm-source-cell">
                                        <code><?php echo esc_html($fsdm_source); ?></code>
                                        <?php if ($fsdm_row_issue): ?>
                                            <div class="fsdm-conflict-wrap">
                                                <span class="fsdm-conflict-badge <?php echo ('error' === $fsdm_row_issue['type']) ? 'is-error' : 'is-warning'; ?>" title="<?php echo esc_attr($fsdm_row_issue['message']); ?>">
                                                    <?php echo esc_html($fsdm_row_issue['label']); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input type="url" class="fsdm-redirect-target-input fsdm-url-input" value="<?php echo esc_attr($fsdm_target); ?>" />
                                        <div class="fsdm-row-notice is-hidden" role="alert"></div>
                                    </td>
                                    <?php if ($fsdm_hit_tracking_enabled): ?>
                                        <td class="fsdm-hits-cell">
                                            <span class="fsdm-hit-badge <?php echo ($fsdm_row_hits > 0) ? 'has-hits' : ''; ?>">
                                                <?php echo esc_html(number_format_i18n($fsdm_row_hits)); ?>
                                            </span>
                                        </td>
                                        <td class="fsdm-last-hit-cell">
                                            <?php if ('' !== $fsdm_row_last): ?>
                                                <span class="fsdm-last-hit-date"><?php echo esc_html($fsdm_row_last); ?></span>
                                            <?php else: ?>
                                                <span class="fsdm-muted"><?php esc_html_e('Never', 'flux360-precision-delete'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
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
