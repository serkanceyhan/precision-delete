<?php
if (!defined('ABSPATH')) exit;

/**
 * Admin Main View - v1.3 Compatible
 * 
 * @var array $smart_delete_manager_languages Active languages passed from Page controller.
 */

$smart_delete_manager_current_lang = '';
if (defined('ICL_LANGUAGE_CODE')) {
    $smart_delete_manager_current_lang = ICL_LANGUAGE_CODE;
} elseif (function_exists('pll_current_language')) {
    $smart_delete_manager_current_lang = pll_current_language();
}
?>

<div class="wrap">
    <h1><?php esc_html_e('Smart Delete Manager', 'smart-delete-manager'); ?></h1>
    
    <div class="sdm-grid">
        <!-- LEFT COLUMN: Search & Settings -->
        <div class="sdm-main">
            <div class="postbox">
                <h2 class="hndle"><span style="color:#c0392b;">1. <?php esc_html_e('Arama ve Hassasiyet Ayarları', 'smart-delete-manager'); ?></span></h2>
                <div class="inside">
                    
                    <!-- Match Type - Radio Buttons -->
                    <div class="mode-section">
                        <strong><?php esc_html_e('Eşleşme Mantığı:', 'smart-delete-manager'); ?></strong><br>
                        <label><input type="radio" name="sdm_match_type" value="exact"> <?php esc_html_e('Tam Eşleşme', 'smart-delete-manager'); ?></label>
                        <label><input type="radio" name="sdm_match_type" value="contains" checked> <?php esc_html_e('İçerir (Kısmi)', 'smart-delete-manager'); ?></label>
                        <label><input type="radio" name="sdm_match_type" value="starts"> <?php esc_html_e('İle Başlar', 'smart-delete-manager'); ?></label>
                    </div>
                    
                    <!-- Search Mode - Radio Buttons -->
                    <div class="mode-section">
                        <strong><?php esc_html_e('Şurada Ara:', 'smart-delete-manager'); ?></strong><br>
                        <label><input type="radio" name="sdm_mode" value="auto" checked> <?php esc_html_e('Otomatik', 'smart-delete-manager'); ?></label>
                        <label><input type="radio" name="sdm_mode" value="sku"> <?php esc_html_e('Sadece SKU', 'smart-delete-manager'); ?></label>
                        <label><input type="radio" name="sdm_mode" value="name"> <?php esc_html_e('Sadece İsim', 'smart-delete-manager'); ?></label>
                    </div>
                    
                    <!-- Language Dropdown -->
                    <?php if (!empty($smart_delete_manager_languages) && count($smart_delete_manager_languages) > 1): ?>
                    <div class="mode-section">
                        <strong><?php esc_html_e('Dil:', 'smart-delete-manager'); ?></strong><br>
                        <select id="sdm-lang" style="min-width:150px;">
                            <option value=""><?php esc_html_e('Tümü', 'smart-delete-manager'); ?></option>
                            <?php foreach ($smart_delete_manager_languages as $smart_delete_manager_code => $smart_delete_manager_name): ?>
                                <?php 
                                if (is_array($smart_delete_manager_name)) {
                                     $smart_delete_manager_code = $smart_delete_manager_name['code'] ?? $smart_delete_manager_name['slug'] ?? $smart_delete_manager_code;
                                     $smart_delete_manager_name = $smart_delete_manager_name['name'] ?? $smart_delete_manager_name['slug'] ?? $smart_delete_manager_name;
                                }
                                $smart_delete_manager_selected = ($smart_delete_manager_code == $smart_delete_manager_current_lang) ? 'selected' : ''; 
                                ?>
                                <option value="<?php echo esc_attr($smart_delete_manager_code); ?>" <?php echo esc_attr($smart_delete_manager_selected); ?>>
                                    <?php echo esc_html($smart_delete_manager_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Media Checkbox -->
                    <div class="mode-section">
                        <label><input type="checkbox" id="sdm-media"> <?php esc_html_e('Ortam Dosyalarını Dahil Et', 'smart-delete-manager'); ?></label>
                    </div>
                    
                    <!-- Search Textarea -->
                    <?php 
                    $smart_delete_manager_example = 'COMO CORNER SOFA';
                    $smart_delete_manager_latest = get_posts(['numberposts' => 1, 'post_type' => 'product', 'post_status' => 'publish']);
                    if ($smart_delete_manager_latest) {
                        $smart_delete_manager_example = $smart_delete_manager_latest[0]->post_title;
                    }
                    ?>
                    <textarea id="sdm-input" rows="6" style="width:100%;" placeholder="<?php echo esc_attr__('Örnek:', 'smart-delete-manager') . ' ' . esc_attr($smart_delete_manager_example); ?>"></textarea>
                    
                    <p>
                        <button id="btn-match" class="button button-primary" style="background:#c0392b; border-color:#a93226;">
                            <?php esc_html_e('Akıllı Aramayı Başlat', 'smart-delete-manager'); ?>
                        </button>
                        <span class="spinner sdm-loader" style="float:none; margin-left:10px;"></span>
                    </p>
                </div>
            </div>
            
            <!-- Results Area -->
            <div id="res-wrap" class="postbox" style="display:none;">
                <h2 class="hndle"><span>2. <?php esc_html_e('Eşleşen Öğeler', 'smart-delete-manager'); ?></span></h2>
                <div class="inside">
                    <p>
                        <button id="btn-add-bulk" class="button"><?php esc_html_e('Tümünü Sepete Ekle', 'smart-delete-manager'); ?></button>
                    </p>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width:30px;"><input type="checkbox" id="check-all"></th>
                                <th><?php esc_html_e('Öğe', 'smart-delete-manager'); ?></th>
                                <th style="width:150px;"><?php esc_html_e('Yönlendirilecek Yer', 'smart-delete-manager'); ?></th>
                                <th style="width:60px;"><?php esc_html_e('301', 'smart-delete-manager'); ?></th>
                                <th style="width:80px;"><?php esc_html_e('Ekle', 'smart-delete-manager'); ?></th>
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
        <div class="sdm-sidebar">
            <h3 style="margin-top:0; color:#c0392b;"><?php esc_html_e('Sepet', 'smart-delete-manager'); ?> (<span id="q-count">0</span>)</h3>
            <ul id="q-list" style="max-height:300px; overflow-y:auto; padding:0; margin:0; list-style:none;"></ul>
            <hr>
            <button id="btn-del-all" class="button button-primary" style="width:100%; background:#c0392b; border-color:#a93226; margin-bottom:8px;">
                <?php esc_html_e('ÇÖPE AT & YÖNLENDİR', 'smart-delete-manager'); ?>
            </button>
            <p style="text-align:center;">
                <a href="#" id="btn-clear"><?php esc_html_e('Sepeti Temizle', 'smart-delete-manager'); ?></a>
            </p>
        </div>
    </div>
    
    <!-- History Table -->
    <div class="postbox" style="margin-top:20px;">
        <h2 class="hndle"><span><?php esc_html_e('Son Geçmiş', 'smart-delete-manager'); ?></span></h2>
        <div class="inside">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Tarih', 'smart-delete-manager'); ?></th>
                        <th><?php esc_html_e('Öğe', 'smart-delete-manager'); ?></th>
                        <th><?php esc_html_e('Tür', 'smart-delete-manager'); ?></th>
                        <th><?php esc_html_e('Yönlendirilen Yer', 'smart-delete-manager'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $smart_delete_manager_history = array_reverse(get_option('sdm_delete_history', []));
                    $smart_delete_manager_history = array_slice($smart_delete_manager_history, 0, 10);
                    if (empty($smart_delete_manager_history)): 
                    ?>
                        <tr><td colspan="4"><?php esc_html_e('Geçmiş bulunamadı.', 'smart-delete-manager'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($smart_delete_manager_history as $smart_delete_manager_h): ?>
                            <tr>
                                <td><?php echo esc_html($smart_delete_manager_h['date']); ?></td>
                                <td><?php echo esc_html($smart_delete_manager_h['title']); ?></td>
                                <td><?php echo esc_html($smart_delete_manager_h['type']); ?></td>
                                <td><a href="<?php echo esc_url($smart_delete_manager_h['to']); ?>" target="_blank"><?php echo esc_html($smart_delete_manager_h['to']); ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
