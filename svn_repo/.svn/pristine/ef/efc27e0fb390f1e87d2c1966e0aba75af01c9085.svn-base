<?php
if (!defined('ABSPATH')) exit;

/**
 * Admin Main View - v1.3 Compatible
 * 
 * @var array $fsdm_languages Active languages passed from Page controller.
 */

$fsdm_current_lang = '';
if (defined('ICL_LANGUAGE_CODE')) {
    $fsdm_current_lang = ICL_LANGUAGE_CODE;
} elseif (function_exists('pll_current_language')) {
    $fsdm_current_lang = pll_current_language();
}
?>

<div class="wrap">
    <h1><?php esc_html_e('flux360 Precision Delete', 'flux360-precision-delete'); ?></h1>
    
    <div class="fsdm-grid">
        <!-- LEFT COLUMN: Search & Settings -->
        <div class="fsdm-main">
            <div class="postbox">
                <h2 class="hndle"><span style="color:#c0392b;">1. <?php esc_html_e('Search & Precision Settings', 'flux360-precision-delete'); ?></span></h2>
                <div class="inside">
                    
                    <!-- Settings Row -->
                    <div class="fsdm-settings-row">
                        <!-- Match Type -->
                        <div class="mode-section">
                            <strong><?php esc_html_e('Match Logic:', 'flux360-precision-delete'); ?></strong><br>
                            <label><input type="radio" name="fsdm_match_type" value="exact"> <?php esc_html_e('Exact Match', 'flux360-precision-delete'); ?></label>
                            <label><input type="radio" name="fsdm_match_type" value="contains" checked> <?php esc_html_e('Contains (Partial)', 'flux360-precision-delete'); ?></label>
                            <label><input type="radio" name="fsdm_match_type" value="starts"> <?php esc_html_e('Starts With', 'flux360-precision-delete'); ?></label>
                        </div>
                        
                        <!-- Search Mode -->
                        <div class="mode-section">
                            <strong><?php esc_html_e('Search In:', 'flux360-precision-delete'); ?></strong><br>
                            <label><input type="radio" name="fsdm_mode" value="auto" checked> <?php esc_html_e('Auto', 'flux360-precision-delete'); ?></label>
                            <label><input type="radio" name="fsdm_mode" value="sku"> <?php esc_html_e('SKU Only', 'flux360-precision-delete'); ?></label>
                            <label><input type="radio" name="fsdm_mode" value="name"> <?php esc_html_e('Name Only', 'flux360-precision-delete'); ?></label>
                        </div>
                        
                        <!-- Language Dropdown -->
                        <?php if (!empty($fsdm_languages) && count($fsdm_languages) > 1): ?>
                        <div class="mode-section">
                            <strong><?php esc_html_e('Language:', 'flux360-precision-delete'); ?></strong><br>
                            <select id="fsdm-lang" style="min-width:150px;">
                                <option value=""><?php esc_html_e('All', 'flux360-precision-delete'); ?></option>
                                <?php foreach ($fsdm_languages as $fsdm_code => $fsdm_name): ?>
                                    <?php 
                                    if (is_array($fsdm_name)) {
                                         $fsdm_code = $fsdm_name['code'] ?? $fsdm_name['slug'] ?? $fsdm_code;
                                         $fsdm_name = $fsdm_name['name'] ?? $fsdm_name['slug'] ?? $fsdm_name;
                                    }
                                    $fsdm_selected = ($fsdm_code == $fsdm_current_lang) ? 'selected' : ''; 
                                    ?>
                                    <option value="<?php echo esc_attr($fsdm_code); ?>" <?php echo esc_attr($fsdm_selected); ?>>
                                        <?php echo esc_html($fsdm_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Media Checkbox -->
                    <div class="mode-section">
                        <label><input type="checkbox" id="fsdm-media"> <?php esc_html_e('Include Media', 'flux360-precision-delete'); ?></label>
                    </div>
                    
                    <!-- Search Textarea -->
                    <?php 
                    $fsdm_example = 'COMO CORNER SOFA';
                    $fsdm_latest = get_posts(['numberposts' => 1, 'post_type' => 'product', 'post_status' => 'publish']);
                    if ($fsdm_latest) {
                        $fsdm_example = $fsdm_latest[0]->post_title;
                    }
                    ?>
                    <textarea id="fsdm-input" rows="6" style="width:100%;" placeholder="<?php echo esc_attr__('Example:', 'flux360-precision-delete') . ' ' . esc_attr($fsdm_example); ?>"></textarea>
                    <p class="description" style="font-size:12px; color:#666; margin-top:5px;">
                        <?php esc_html_e('Enter multiple items one per line. (Do not use commas)', 'flux360-precision-delete'); ?>
                    </p>
                    
                    <p>
                        <button id="btn-match" class="button button-primary" style="background:#c0392b; border-color:#a93226;">
                            <?php esc_html_e('Start Smart Search', 'flux360-precision-delete'); ?>
                        </button>
                        <span class="spinner fsdm-loader" style="float:none; margin-left:10px;"></span>
                    </p>
                </div>
            </div>
            
            <!-- Results Area -->
            <div id="res-wrap" class="postbox" style="display:none;">
                <h2 class="hndle"><span>2. <?php esc_html_e('Matched Items', 'flux360-precision-delete'); ?></span></h2>
                <div class="inside">
                    <p>
                        <button id="btn-add-bulk" class="button"><?php esc_html_e('Add All to Cart', 'flux360-precision-delete'); ?></button>
                    </p>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width:30px;"><input type="checkbox" id="check-all"></th>
                                <th><?php esc_html_e('Item', 'flux360-precision-delete'); ?></th>
                                <th style="width:150px;"><?php esc_html_e('Redirect Target', 'flux360-precision-delete'); ?></th>
                                <th style="width:60px;"><?php esc_html_e('301', 'flux360-precision-delete'); ?></th>
                                <th style="width:80px;"><?php esc_html_e('Add', 'flux360-precision-delete'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="match-results">
                            <!-- AJAX results -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- RIGHT COLUMN: Cart/Sepet -->
        <div class="fsdm-sidebar">
            <h3 style="margin-top:0; color:#c0392b;"><?php esc_html_e('Cart', 'flux360-precision-delete'); ?> (<span id="q-count">0</span>)</h3>
            <ul id="q-list" style="max-height:300px; overflow-y:auto; padding:0; margin:0; list-style:none;"></ul>
            <hr>
            <button id="btn-del-all" class="button button-primary" style="width:100%; background:#c0392b; border-color:#a93226; margin-bottom:8px;">
                <?php esc_html_e('MOVE TO TRASH & REDIRECT', 'flux360-precision-delete'); ?>
            </button>
            <p style="text-align:center;">
                <a href="#" id="btn-clear"><?php esc_html_e('Clear Cart', 'flux360-precision-delete'); ?></a>
            </p>
        </div>
    </div>
    
    <!-- History Table -->
            <h2 class="hndle"><span><?php esc_html_e('Recent History', 'flux360-precision-delete'); ?></span></h2>
        <div class="inside">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date', 'flux360-precision-delete'); ?></th>
                        <th><?php esc_html_e('Item', 'flux360-precision-delete'); ?></th>
                        <th><?php esc_html_e('Type', 'flux360-precision-delete'); ?></th>
                        <th><?php esc_html_e('Redirected To', 'flux360-precision-delete'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $fsdm_history = array_reverse(get_option('fsdm_delete_history', []));
                    $fsdm_history = array_slice($fsdm_history, 0, 10);
                    if (empty($fsdm_history)): 
                    ?>
                        <tr><td colspan="4"><?php esc_html_e('No history found.', 'flux360-precision-delete'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($fsdm_history as $fsdm_h): ?>
                            <tr>
                                <td><?php echo esc_html($fsdm_h['date']); ?></td>
                                <td><?php echo esc_html($fsdm_h['title']); ?></td>
                                <td><?php echo esc_html($fsdm_h['type']); ?></td>
                                <td><a href="<?php echo esc_url($fsdm_h['to']); ?>" target="_blank"><?php echo esc_html($fsdm_h['to']); ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
