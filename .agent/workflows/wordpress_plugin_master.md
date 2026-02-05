# WordPress Plugin Master Workflow v2.1 (Strict Compliance Edition)

## 1. Gelişmiş Dosya Yapısı (PSR-4 Autoloading)
**Neden Önemli:** Composer autoloading ile namespace kullanımı, Class-based architecture (OOP), Testable kod yapısı.

```text
my-plugin/
  |-- my-plugin.php              (Bootstrapper)
  |-- uninstall.php              (Temizlik işlemleri)
  |-- composer.json              (Autoloading)
  |-- /src
      |-- /Admin
          |-- Settings.php
          |-- Menu.php
      |-- /Frontend
          |-- Shortcodes.php
      |-- /Core
          |-- Activator.php
          |-- Deactivator.php
          |-- Plugin.php         (Ana orchestrator)
      |-- /Database
          |-- Migrations.php
          |-- Query.php
      |-- /API
          |-- RestController.php
  |-- /assets
      |-- /build                 (Compiled)
      |-- /src                   (Source)
  |-- /templates                 (View dosyaları)
  |-- /tests                     (PHPUnit testleri)
```

## 2. Eksik Güvenlik Katmanları

### A. Strict Input Sanitization (isset + unslash + sanitize)
`$_POST` verileri işlenirken sıra **HAYATİDİR**. `wp_unslash` olmadan sanitize ederseniz `InputNotSanitized` hatası alırsınız.
```php
// Yanlış:
$val = sanitize_text_field($_POST['foo']);

// DOĞRU:
$raw_val = isset($_POST['foo']) ? wp_unslash($_POST['foo']) : '';
$val = sanitize_text_field($raw_val);
```

### B. Capability Checks
Nonce yeterli değil, yetki kontrolü de şart.
```php
if (!current_user_can('manage_options')) {
    wp_die(__('Unauthorized', 'text-domain'));
}
```

### C. CSRF Token Rotation & Rate Limiting (AJAX)
```php
check_ajax_referer('my_nonce_action', 'security');

// Rate Limiting
$attempts = get_transient('plugin_ajax_' . get_current_user_id());
if ($attempts >= 10) wp_send_json_error('Too many requests');
set_transient('plugin_ajax_' . get_current_user_id(), ++$attempts, 60);
```

### D. File Access Security
**Her dosyanın** (Class, View, Helper) tepesinde mutlaka olmalı:
```php
if (!defined('ABSPATH')) {
    exit;
}
```

## 3. Strict Naming Conventions (Plugin Check Compliance)
Otomatik analizörlerden geçmek için aşağıdaki kurallar **ZORUNLUDUR**:

1.  **Global Fonksiyonlar:** Bootstrapper dosyasındaki fonksiyonlar `plugin_slug_` (tam ad) ile başlamalıdır.
    *   Yanlış: `sdm_activate()`
    *   Doğru: `smart_delete_manager_activate()`
2.  **View Değişkenleri:** View dosyalarına (`include 'views/main.php'`) gönderilen değişkenler generic olamaz.
    *   Yanlış: `$items`, `$languages`
    *   Doğru: `$smart_delete_manager_items`, `$smart_delete_manager_languages`
3.  **Hook İsimleri:** Custom hooklarınız prefixli olmalı. Eğer 3. parti hook (WPML vb.) kullanıyorsanız `phpcs:ignore` ekleyin.
    ```php
    apply_filters('wpml_element_trid', ...); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    ```

## 4. Database - Eksik Konular

### A. Object Caching (Direct Query Uyarısı İçin Şart)
`$wpdb` ile doğrudan sorgu atıyorsanız (get_results, get_col), sonucu mutlaka cachelemelisiniz. Yoksa "Direct database call without caching" hatası alırsınız.
```php
$cache_key = 'my_query_' . md5($sql);
$results = wp_cache_get($cache_key, 'my_group');

if (false === $results) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    $results = $wpdb->get_results($sql);
    wp_cache_set($cache_key, $results, 'my_group', 300);
}
```

### B. Tablo Oluşturma (dbDelta Kullanımı)
```php
require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
dbDelta($sql);
```

## 5. Performance & Optimization

### A. Lazy Loading & Minification
Sadece gerekli sayfalarda `wp_enqueue_script` çağırın. Webpack/Vite ile build alınmış `.min.js` dosyalarını sunun.

### B. Deferred Loading
```php
add_filter('script_loader_tag', function($tag, $handle) {
    if ('my-script' === $handle) return str_replace(' src', ' defer src', $tag);
    return $tag;
}, 10, 2);
```

## 6. Modern WordPress Features

### A. REST API Endpoint
`permission_callback` zorunludur. `__return_true` kullanmayın, gerçek yetki kontrolü yapın.

### B. WP-CLI
```php
if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('myplugin import', 'My_Plugin_CLI::import');
}
```

## 7. Internationalization (i18n)

**Önemli:** WP.org üzerinde barındırılan pluginler için `load_plugin_textdomain()` fonksiyonunu **KULLANMAYIN**.
*   Header'da `Text Domain: my-plugin` ve `Domain Path: /languages` tanımlayın.
*   `.pot` dosyasını `languages/my-plugin.pot` konumunda tutun.
*   WP.org otomatik olarak `glotpress` üzerinden çevirileri dağıtır.

## 8. Deployment & DevOps

### A. Environment Config
`wp-config.php` üzerinden `MY_PLUGIN_ENV` kontrolü yapın (development/production).

### B. Release Checklist (Genişletilmiş)
- [ ] **Naming:** Tüm global fonksiyonlar ve view değişkenleri `plugin_slug_` ile başlıyor mu?
- [ ] **Security:** Tüm dosyalarda `defined('ABSPATH')` kontrolü var mı?
- [ ] **Sanitization:** `$_POST` verileri `isset` -> `wp_unslash` -> `sanitize` zincirinden geçiyor mu?
- [ ] **DB:** Direkt sorgular için `wp_cache_get/set` var mı ve `phpcs:ignore` eklendi mi?
- [ ] **Readme:** `Stable tag` ile ana dosya versiyonu **BİREBİR** aynı mı? (Typo kontrolü!)
- [ ] **i18n:** `load_plugin_textdomain` kaldırıldı mı?
- [ ] **Clean Code:** 3. parti hooklar için ignore flagleri doğru satırda mı?
- [ ] **Zip:** Gereksiz dosyalar (tests, .git, node_modules) hariç tutuldu mu?

## 🚀 Modern Tech Stack Önerisi
`package.json`
```json
{
  "dependencies": {
    "react": "^18.0.0",
    "@wordpress/scripts": "^26.0.0"
  },
  "devDependencies": {
    "webpack": "^5.0.0",
    "sass": "^1.0.0",
    "eslint": "^8.0.0"
  }
}
```
