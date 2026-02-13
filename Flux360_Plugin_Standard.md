# Flux360 WordPress Plugin Development Standards

Bu doküman, Flux360 bünyesinde geliştirilecek WordPress eklentileri için **altın standartları** ve **uygulama kurallarını** içerir. "Precision Delete" projesinde edinilen tecrübeler ve WordPress.org Review ekibinin katı kriterleri baz alınarak hazırlanmıştır.

## 1. Proje Yapısı (Directory Structure)

Tüm eklentiler modern, modüler ve PSR-4 uyumlu bir yapıya sahip olmalıdır.

```text
flux360-plugin-slug/
├── assets/                  # CSS ve JS dosyaları (Admin ve Frontend)
│   ├── css/
│   └── js/
├── languages/               # .pot ve .po/.mo dosyaları
├── src/                     # PHP Sınıfları (Namespace: Flux360\PluginName)
│   ├── Admin/               # Admin paneli ve özellikleri
│   ├── Core/                # Çekirdek (Activator, Deactivator, Plugin)
│   └── Database/            # Veritabanı işlemleri (Query, Migrations)
├── views/                   # HTML/PHP Görünüm dosyaları (Logic içermemeli)
│   └── admin-main.php
├── wp-org-assets/           # WP.org sayfa görselleri (Build'e DAHİL EDİLMEZ)
│   ├── banner-772x250.jpg
│   └── screenshot-1.png
├── build_plugin.ps1         # Otomatik Build Scripti
├── composer.json            # Paket bilgileri
├── index.php                # Silence is golden
├── readme.txt               # WP.org formatlı readme (Max 5 tag)
├── uninstall.php            # Silme işlemi temizliği
└── flux360-plugin-slug.php  # Ana eklenti dosyası (Header + Autoloader)
```

## 2. İsimlendirme ve Prefix Kuralları (KRİTİK)

WordPress.org global namespace kullandığı için çakışmaları önlemek adına **katı prefix** kuralları uygulanır.

*   **Plugin Slug:** `flux360-proje-adi` (Örn: `flux360-precision-delete`)
*   **Text Domain:** Slug ile aynı olmalıdır.
*   **Fonksiyon/Global Prefix:** `fpp_` (Flux360 Project Prefix - Projeye özel 3-4 harfli kısaltma).
    *   Örnek: `fsdm_` (Flux360 Smart Delete Manager).
    *   **ASLA** `smart_delete_` gibi proje adının uzun hali veya jenerik isimler kullanılmamalıdır.
    *   Global değişkenler, `define()` sabitleri, fonksiyon adları ve `option` adları bu prefix ile başlamalıdır.

## 3. Kodlama Standartları ve Güvenlik

Her dosyada ve işlemde aşağıdaki güvenlik önlemleri **ZORUNLUDUR**:

1.  **Doğrudan Erişimi Engelleme:**
    Tüm PHP dosyalarının ilk satırı:
    ```php
    if (!defined('ABSPATH')) { exit; }
    ```

2.  **Input Sanitization (Girdi Temizleme):**
    `$_POST` veya `$_GET` verileri asla doğrudan kullanılmaz.
    ```php
    // Yanlış
    $id = $_POST['id'];
    
    // Doğru
    $id = isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '';
    ```

3.  **Output Escaping (Çıktı Kaçışlama):**
    Ekrana basılan her veri escape edilmelidir.
    ```php
    // HTML içi
    <h1><?php esc_html_e('Başlık', 'text-domain'); ?></h1>
    
    // Attribute içi
    <input value="<?php echo esc_attr($value); ?>">
    
    // URL içi
    <a href="<?php echo esc_url($url); ?>">Link</a>
    ```

4.  **Admin/Ajax Güvenliği:**
    *   `check_ajax_referer('nonce_action', 'security')` kullanımı zorunludur.
    *   `current_user_can('manage_options')` yetki kontrolü zorunludur.

## 4. Ana Dosya (Main Plugin File)

Ana PHP dosyası (`flux360-slug.php`) sadece şunları içermelidir:
*   Plugin Header (Name, URI, Description, Version, Author, License, License URI, Requires at least, Requires PHP).
*   PSR-4 Autoloader (Composer gerektirmeyen basit yapı).
*   Activation/Deactivation Hook'ları.
*   `run()` fonksiyonu.

## 5. Readme.txt Kuralları

*   **Tags:** En fazla **5 adet** etiket kullanılmalıdır.
*   **License:** GPLv2 or later (Standart).
*   **Emojis:** Readme dosyasında Emoji kullanımı **yasaktır**.
*   **Marka:** "Flux360" marka adı eklenti isminde geçmeli, ancak başka markalar (WooCommerce vb.) "for WooCommerce" şeklinde kullanılmalıdır.

## 6. Build ve Dağıtım (Build Script)

Eklenti ZIP dosyası oluşturulurken `git`, `dev dosyaları` ve `wp-org-assets` klasörleri **hariç tutulmalıdır**.

Örnek `build_plugin.ps1`:
```powershell
$pluginSlug = "flux360-precision-delete"
$buildDir = "build/$pluginSlug"
# ... (Dosya kopyalama) ...
# Assets Temizliği:
if (Test-Path "$buildDir/assets") {
    Get-ChildItem -Path "$buildDir/assets" -Include *.png, *.jpg | Remove-Item -Force
}
Remove-Item -Path "$buildDir/wp-org-assets" -Recurse -Force

# Zip Creation (Flat Zip Method)
# ZIP dosyasının kök dizininde klasör DEĞİL, direkt dosyalar olmalı.
# WordPress zip adından klasör oluşturur.
Add-Type -AssemblyName System.IO.Compression.FileSystem
$sourceDir = Join-Path $PSScriptRoot "build/$pluginSlug"
$destZip = Join-Path $PSScriptRoot "../$pluginSlug.zip"
[System.IO.Compression.ZipFile]::CreateFromDirectory($sourceDir, $destZip)
```

## 7. Review Süreci Kontrol Listesi (Checklist)

Eklentiyi göndermeden önce mutlaka kontrol edin:
- [ ] Ana dosya header'ında `License` ve `License URI` var mı?
- [ ] admin view dosyalarındaki tüm değişkenler (`$prefix_variable`) prefixli mi?
- [ ] `readme.txt` içinde max 5 tag var mı?
- [ ] ZIP içinde ekran görüntüleri (screenshot) veya banner var mı? (Varsa silinmeli).
- [ ] Text Domain tüm `__()` ve `_e()` fonksiyonlarında doğru mu?
