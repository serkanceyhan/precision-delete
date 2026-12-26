<?php
if (!defined('ABSPATH')) exit;

/**
 * Admin Main View
 * 
 * @var array $fsdm_languages Active languages passed from Page controller.
 * @var array $fsdm_post_types Public post types passed from Page controller.
 * @var array $fsdm_stock_statuses WooCommerce stock status options passed from Page controller.
 */

$fsdm_current_lang = '';
if (defined('ICL_LANGUAGE_CODE')) {
    $fsdm_current_lang = ICL_LANGUAGE_CODE;
} elseif (function_exists('pll_current_language')) {
    $fsdm_current_lang = pll_current_language();
}
$fsdm_post_types = isset($fsdm_post_types) && is_array($fsdm_post_types)
    ? $fsdm_post_types
    : ['product' => __('Products', 'flux360-precision-delete'), 'post' => __('Posts', 'flux360-precision-delete'), 'page' => __('Pages', 'flux360-precision-delete')];
$fsdm_default_checked_types = ['product', 'post', 'page'];
?>

<div class="wrap fsdm-wrap">
    <?php
    \SmartDeleteManager\Admin\Menu::render_page_header(
        'flux360-precision-delete',
        __('Precision Delete', 'flux360-precision-delete'),
        __('Bulk delete products, posts, and media with SKU/title precision and automatic 301 SEO redirects.', 'flux360-precision-delete')
    );
    ?>

    <div id="fsdm-delete-wizard" class="fsdm-grid">
        <div class="fsdm-main">
            <ol class="fsdm-wizard-steps" aria-label="<?php esc_attr_e('Bulk deletion steps', 'flux360-precision-delete'); ?>">
                <li data-fsdm-step="search" aria-current="step"><?php esc_html_e('Search', 'flux360-precision-delete'); ?></li>
                <li data-fsdm-step="select"><?php esc_html_e('Select', 'flux360-precision-delete'); ?></li>
                <li data-fsdm-step="review"><?php esc_html_e('Review and apply', 'flux360-precision-delete'); ?></li>
            </ol>
            <section id="fsdm-search-step" class="fsdm-card" aria-labelledby="fsdm-search-heading">
                <div class="fsdm-card-header">
                    <h2 id="fsdm-search-heading" tabindex="-1"><?php esc_html_e('Search and filters', 'flux360-precision-delete'); ?></h2>
                </div>
                <div class="fsdm-card-body">
                    <div class="fsdm-settings-row">
                        <div class="mode-section">
                            <span class="fsdm-section-title"><?php esc_html_e('Match Logic', 'flux360-precision-delete'); ?></span>
                            <div class="fsdm-control-group">
                                <label><input type="radio" name="fsdm_match_type" value="exact" checked> <?php esc_html_e('Exact Match', 'flux360-precision-delete'); ?></label>
                                <label><input type="radio" name="fsdm_match_type" value="contains"> <?php esc_html_e('Contains (Partial)', 'flux360-precision-delete'); ?></label>
                                <label><input type="radio" name="fsdm_match_type" value="starts"> <?php esc_html_e('Starts With', 'flux360-precision-delete'); ?></label>
                            </div>
                        </div>

                        <div class="mode-section">
                            <span class="fsdm-section-title"><?php esc_html_e('Search In', 'flux360-precision-delete'); ?></span>
                            <div class="fsdm-control-group">
                                <label><input type="radio" name="fsdm_mode" value="auto" checked> <?php esc_html_e('Auto', 'flux360-precision-delete'); ?></label>
                                <label><input type="radio" name="fsdm_mode" value="sku"> <?php esc_html_e('SKU Only', 'flux360-precision-delete'); ?></label>
                                <label><input type="radio" name="fsdm_mode" value="name"> <?php esc_html_e('Name Only', 'flux360-precision-delete'); ?></label>
                            </div>
                        </div>

                        <?php if (!empty($fsdm_languages) && count($fsdm_languages) > 1): ?>
                        <div class="mode-section">
                            <label for="fsdm-lang" class="fsdm-section-title"><?php esc_html_e('Source language', 'flux360-precision-delete'); ?></label>
                            <div class="fsdm-control-group">
                                <select id="fsdm-lang" style="min-width:160px;">
                                    <option value=""><?php esc_html_e('All Languages', 'flux360-precision-delete'); ?></option>
                                    <?php foreach ($fsdm_languages as $fsdm_code => $fsdm_name): ?>
                                        <option value="<?php echo esc_attr($fsdm_code); ?>" <?php selected($fsdm_code, $fsdm_current_lang); ?>>
                                            <?php echo esc_html($fsdm_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mode-section">
                            <label for="fsdm-translation-lang" class="fsdm-section-title"><?php esc_html_e('Filter translations by target language', 'flux360-precision-delete'); ?></label>
                            <div class="fsdm-control-group">
                                <select id="fsdm-translation-lang">
                                    <option value=""><?php esc_html_e('Any translation status', 'flux360-precision-delete'); ?></option>
                                    <?php foreach ($fsdm_languages as $fsdm_code => $fsdm_name): ?>
                                        <option value="<?php echo esc_attr($fsdm_code); ?>"><?php echo esc_html($fsdm_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select id="fsdm-translation-status" aria-label="<?php esc_attr_e('Status in target language', 'flux360-precision-delete'); ?>" disabled>
                                    <option value="all"><?php esc_html_e('Missing, draft or trashed', 'flux360-precision-delete'); ?></option>
                                    <option value="missing"><?php esc_html_e('No translation', 'flux360-precision-delete'); ?></option>
                                    <option value="draft"><?php esc_html_e('Translation in draft', 'flux360-precision-delete'); ?></option>
                                    <option value="trash"><?php esc_html_e('Translation in Trash', 'flux360-precision-delete'); ?></option>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="fsdm-settings-row">
                        <div class="mode-section">
                            <span class="fsdm-section-title"><?php esc_html_e('Content Types', 'flux360-precision-delete'); ?></span>
                            <div class="fsdm-control-group">
                                <?php foreach ($fsdm_post_types as $fsdm_pt_slug => $fsdm_pt_label): ?>
                                    <label>
                                        <input type="checkbox" class="fsdm-post-type" value="<?php echo esc_attr($fsdm_pt_slug); ?>" <?php checked(in_array($fsdm_pt_slug, $fsdm_default_checked_types, true)); ?>>
                                        <?php echo esc_html($fsdm_pt_label); ?>
                                    </label>
                                <?php endforeach; ?>
                                <label>
                                    <input type="checkbox" id="fsdm-media"> <?php esc_html_e('Media Library', 'flux360-precision-delete'); ?>
                                </label>
                            </div>
                        </div>

                        <div class="mode-section">
                            <span class="fsdm-section-title"><?php esc_html_e('Status & Date Range', 'flux360-precision-delete'); ?></span>
                            <div class="fsdm-control-group">
                                <select id="fsdm-status">
                                    <option value="any"><?php esc_html_e('All Statuses (excl. Trash)', 'flux360-precision-delete'); ?></option>
                                    <option value="publish"><?php esc_html_e('Published', 'flux360-precision-delete'); ?></option>
                                    <option value="draft"><?php esc_html_e('Draft', 'flux360-precision-delete'); ?></option>
                                    <option value="private"><?php esc_html_e('Private', 'flux360-precision-delete'); ?></option>
                                    <option value="pending"><?php esc_html_e('Pending', 'flux360-precision-delete'); ?></option>
                                    <option value="future"><?php esc_html_e('Scheduled', 'flux360-precision-delete'); ?></option>
                                </select>
                                <input type="date" id="fsdm-date-from" title="<?php esc_attr_e('From Date', 'flux360-precision-delete'); ?>">
                                <span class="fsdm-muted">—</span>
                                <input type="date" id="fsdm-date-to" title="<?php esc_attr_e('To Date', 'flux360-precision-delete'); ?>">
                            </div>
                        </div>

                        <?php if (!empty($fsdm_stock_statuses)): ?>
                        <div class="mode-section" id="fsdm-stock-section">
                            <span class="fsdm-section-title"><?php esc_html_e('Stock Status', 'flux360-precision-delete'); ?></span>
                            <div class="fsdm-control-group">
                                <select id="fsdm-stock-status">
                                    <option value=""><?php esc_html_e('All Stock Statuses', 'flux360-precision-delete'); ?></option>
                                    <?php foreach ($fsdm_stock_statuses as $fsdm_stock_slug => $fsdm_stock_label): ?>
                                        <option value="<?php echo esc_attr($fsdm_stock_slug); ?>">
                                            <?php echo esc_html($fsdm_stock_label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php
                    $fsdm_has_wc_product  = array_key_exists('product', $fsdm_post_types);
                    $fsdm_example_title   = $fsdm_has_wc_product ? 'COMO CORNER SOFA' : __('Sample Post Title', 'flux360-precision-delete');
                    $fsdm_example_sku     = 'SKU-101';
                    $fsdm_sample_type     = $fsdm_has_wc_product ? 'product' : 'post';
                    $fsdm_latest          = get_posts(['numberposts' => 1, 'post_type' => $fsdm_sample_type, 'post_status' => 'publish']);
                    if ($fsdm_latest) {
                        $fsdm_example_title = $fsdm_latest[0]->post_title;
                        if ($fsdm_has_wc_product) {
                            $fsdm_meta_sku = get_post_meta($fsdm_latest[0]->ID, '_sku', true);
                            if (!empty($fsdm_meta_sku)) {
                                $fsdm_example_sku = $fsdm_meta_sku;
                            }
                        }
                    }

                    $fsdm_placeholder = $fsdm_has_wc_product
                        ? sprintf(
                            "%s\n%s\n%s",
                            __('Paste SKUs or product/post titles (one per line) — e.g.:', 'flux360-precision-delete'),
                            $fsdm_example_sku,
                            $fsdm_example_title
                        )
                        : sprintf(
                            "%s\n%s",
                            __('Paste titles (one per line) — e.g.:', 'flux360-precision-delete'),
                            $fsdm_example_title
                        );
                    ?>
                    <label for="fsdm-input" class="fsdm-section-title"><?php esc_html_e('Search list', 'flux360-precision-delete'); ?></label>
                    <textarea id="fsdm-input" class="fsdm-search-textarea" rows="5" aria-describedby="fsdm-search-help" placeholder="<?php echo esc_attr($fsdm_placeholder); ?>"></textarea>
                    <p id="fsdm-search-help" class="description fsdm-muted" style="margin-top:6px;">
                        <?php esc_html_e('Paste one title, SKU or URL per line. Leave the list empty to search by filters.', 'flux360-precision-delete'); ?>
                    </p>

                    <div class="fsdm-csv-box">
                        <div class="fsdm-toolbar-group">
                            <label for="fsdm-search-csv-file" class="fsdm-section-title" style="margin:0;">
                                <?php esc_html_e('Or Import CSV:', 'flux360-precision-delete'); ?>
                            </label>
                            <input type="file" id="fsdm-search-csv-file" accept=".csv,text/csv" />
                            <button type="button" id="fsdm-import-search-csv-btn" class="button button-secondary">
                                <?php esc_html_e('Load CSV & Search', 'flux360-precision-delete'); ?>
                            </button>
                            <button type="button" id="fsdm-clear-search-csv-btn" class="button button-link is-hidden">
                                <?php esc_html_e('Clear CSV', 'flux360-precision-delete'); ?>
                            </button>
                        </div>
                        <p class="description fsdm-muted" style="margin:6px 0 0;">
                            <?php esc_html_e('Supports comma, semicolon, or tab delimiters. Columns: identifier (SKU, title, or URL) and optional redirect_url.', 'flux360-precision-delete'); ?>
                        </p>
                        <div id="fsdm-search-csv-status" class="fsdm-csv-status is-hidden"></div>
                    </div>

                    <div class="fsdm-toolbar" style="margin-bottom:0;">
                        <div class="fsdm-toolbar-group">
                            <button type="button" id="btn-match" class="button button-primary"><?php esc_html_e('Find candidates', 'flux360-precision-delete'); ?></button>
                            <button type="button" id="fsdm-resume-selection" class="button button-secondary" hidden><?php esc_html_e('Back to last results', 'flux360-precision-delete'); ?></button>
                            <span class="spinner fsdm-loader"></span>
                        </div>
                    </div>
                </div>
            </section>

            <section id="res-wrap" class="fsdm-card" aria-labelledby="fsdm-select-heading" hidden>
                <div class="fsdm-card-header">
                    <h2 id="fsdm-select-heading" tabindex="-1"><?php esc_html_e('Select items and translations', 'flux360-precision-delete'); ?></h2>
                    <span id="fsdm-result-summary" class="fsdm-result-summary" aria-live="polite"></span>
                </div>
                <div class="fsdm-card-body">
                    <div id="fsdm-preview-notice" class="fsdm-inline-notice" hidden></div>
                    <details id="fsdm-unmatched" class="fsdm-unmatched" hidden>
                        <summary id="fsdm-unmatched-summary"></summary>
                        <ul id="fsdm-unmatched-inputs"></ul>
                    </details>
                    <div class="fsdm-wizard-toolbar fsdm-select-toolbar">
                        <button type="button" id="fsdm-back-to-search" class="button"><?php esc_html_e('Back to search', 'flux360-precision-delete'); ?></button>
                        <span id="fsdm-selection-count" class="fsdm-muted" aria-live="polite"></span>
                        <button type="button" id="fsdm-open-review" class="button button-primary" disabled><?php esc_html_e('Review selection', 'flux360-precision-delete'); ?></button>
                    </div>
                    <div class="fsdm-table-wrap">
                        <table class="wp-list-table widefat fixed fsdm-wizard-table">
                            <thead>
                                <tr>
                                    <th class="fsdm-selection-column"><input type="checkbox" id="check-all" aria-label="<?php esc_attr_e('Select main items on this page', 'flux360-precision-delete'); ?>"></th>
                                    <th><?php esc_html_e('Item', 'flux360-precision-delete'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="match-results"></tbody>
                        </table>
                    </div>
                    <div id="fsdm-search-pagination" class="fsdm-pagination" style="display:none;"></div>
                </div>
            </section>

            <section id="fsdm-review-step" class="fsdm-card" aria-labelledby="fsdm-review-heading" hidden>
                <div class="fsdm-card-header">
                    <h2 id="fsdm-review-heading" tabindex="-1"><?php esc_html_e('Review selected items', 'flux360-precision-delete'); ?></h2>
                    <span id="fsdm-review-count" class="fsdm-result-summary" aria-live="polite"></span>
                </div>
                <div class="fsdm-card-body">
                    <div id="fsdm-suggestion-notice" class="fsdm-inline-notice" role="status" hidden></div>
                    <div id="fsdm-progress-wrap" class="fsdm-progress-wrap" style="display:none;" role="status">
                        <div class="fsdm-progress-bar"><div class="fsdm-progress-fill" id="fsdm-progress-fill"></div></div>
                        <div class="fsdm-progress-text" id="fsdm-progress-text"></div>
                    </div>
                    <div class="fsdm-table-wrap">
                        <table class="wp-list-table widefat fixed striped fsdm-wizard-table fsdm-review-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Selected item', 'flux360-precision-delete'); ?></th>
                                    <th><?php esc_html_e('301 target', 'flux360-precision-delete'); ?></th>
                                    <th class="fsdm-review-remove-column"><span class="screen-reader-text"><?php esc_html_e('Remove from selection', 'flux360-precision-delete'); ?></span></th>
                                </tr>
                            </thead>
                            <tbody id="fsdm-review-items"></tbody>
                        </table>
                    </div>
                    <div class="mode-section is-cleanup">
                        <div class="fsdm-control-group">
                            <label>
                                <input type="checkbox" id="fsdm-delete-attached-media">
                                <strong><?php esc_html_e('Also permanently delete unused featured & gallery images', 'flux360-precision-delete'); ?></strong>
                                <span class="fsdm-muted">
                                    <?php esc_html_e('Applies to permanent deletion.', 'flux360-precision-delete'); ?>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="fsdm-wizard-toolbar">
                        <button type="button" id="fsdm-back-to-selection" class="button"><?php esc_html_e('Back to selection', 'flux360-precision-delete'); ?></button>
                        <div class="fsdm-toolbar-group">
                            <button type="button" id="btn-trash-bulk" class="button button-primary"><?php esc_html_e('Move Selected to Trash', 'flux360-precision-delete'); ?></button>
                            <button type="button" id="btn-del-bulk" class="button fsdm-btn-danger-outline"><?php esc_html_e('Permanently Delete Selected', 'flux360-precision-delete'); ?></button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <?php
    $fsdm_history = array_reverse(get_option('fsdm_delete_history', []));
    $fsdm_history = array_slice($fsdm_history, 0, 10);
    ?>
    <div class="fsdm-card">
        <div class="fsdm-card-header">
            <h2><span><?php esc_html_e('Recent History', 'flux360-precision-delete'); ?></span></h2>
            <?php if (!empty($fsdm_history)): ?>
                <span class="fsdm-muted">
                    <?php
                    printf(
                        /* translators: %d: number of recent deletion entries */
                        esc_html__('Showing last %d action(s)', 'flux360-precision-delete'),
                        count($fsdm_history)
                    );
                    ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="fsdm-card-body fsdm-table-wrap">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width:165px;"><?php esc_html_e('Date', 'flux360-precision-delete'); ?></th>
                        <th><?php esc_html_e('Item', 'flux360-precision-delete'); ?></th>
                        <th style="width:130px;"><?php esc_html_e('Type', 'flux360-precision-delete'); ?></th>
                        <th><?php esc_html_e('Redirected To', 'flux360-precision-delete'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fsdm_history)): ?>
                        <tr><td colspan="4" class="fsdm-muted"><?php esc_html_e('No history found.', 'flux360-precision-delete'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($fsdm_history as $fsdm_h): ?>
                            <tr>
                                <td><?php echo esc_html($fsdm_h['date']); ?></td>
                                <td><strong><?php echo esc_html($fsdm_h['title']); ?></strong></td>
                                <td><span class="type-badge"><?php echo esc_html($fsdm_h['type']); ?></span></td>
                                <td>
                                    <?php if (!empty($fsdm_h['to']) && 'None' !== $fsdm_h['to']): ?>
                                        <a href="<?php echo esc_url($fsdm_h['to']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($fsdm_h['to']); ?></a>
                                    <?php else: ?>
                                        <span class="fsdm-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
