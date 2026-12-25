<?php

namespace SmartDeleteManager\Admin;

use SmartDeleteManager\Frontend\Redirects;
use SmartDeleteManager\Frontend\RedirectSync;

if (!defined('ABSPATH')) {
    exit;
}

class Settings {

    private $option_name = 'fsdm_access_capability';
    private $redirect_option_name = RedirectSync::OPTION_HANDLER;
    private $track_hits_option_name = Redirects::OPTION_TRACK_HITS;

    public function register_settings() {
        register_setting('fsdm_settings_group', $this->option_name, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitize_capabilities']
        ]);

        register_setting('fsdm_settings_group', $this->redirect_option_name, [
            'type' => 'string',
            'default' => 'internal',
            'sanitize_callback' => [$this, 'sanitize_redirect_handler'],
        ]);

        register_setting('fsdm_settings_group', $this->track_hits_option_name, [
            'type' => 'string',
            'default' => '1',
            'sanitize_callback' => [$this, 'sanitize_track_hits'],
        ]);

        add_settings_section(
            'fsdm_settings_section',
            __('Access Control', 'flux360-precision-delete'),
            [$this, 'settings_section_callback'],
            'fsdm_settings_page'
        );

        add_settings_field(
            $this->option_name,
            __('Allowed Roles', 'flux360-precision-delete'),
            [$this, 'capability_select_render'],
            'fsdm_settings_page',
            'fsdm_settings_section'
        );

        add_settings_section(
            'fsdm_redirect_sync_section',
            __('301 Redirect Integration', 'flux360-precision-delete'),
            [$this, 'redirect_sync_section_callback'],
            'fsdm_settings_page'
        );

        add_settings_field(
            $this->redirect_option_name,
            __('Redirect Storage & Sync Mode', 'flux360-precision-delete'),
            [$this, 'redirect_handler_render'],
            'fsdm_settings_page',
            'fsdm_redirect_sync_section'
        );

        add_settings_field(
            $this->track_hits_option_name,
            __('301 Hit Tracking', 'flux360-precision-delete'),
            [$this, 'track_hits_render'],
            'fsdm_settings_page',
            'fsdm_redirect_sync_section'
        );
    }

    public function redirect_sync_section_callback() {
        echo '<p>' . esc_html__('Choose whether Precision Delete manages 301 redirects internally or forwards new rules to an active SEO/redirect plugin.', 'flux360-precision-delete') . '</p>';
    }

    public function redirect_handler_render() {
        $current = RedirectSync::get_active_handler();
        $handlers = RedirectSync::get_supported_handlers();

        echo '<fieldset class="fsdm-role-list">';
        foreach ($handlers as $slug => $label) {
            $available = RedirectSync::is_handler_available($slug);
            $checked = ($current === $slug) ? 'checked="checked"' : '';
            $disabled = (!$available && $current !== $slug) ? 'disabled="disabled"' : '';

            echo '<label class="fsdm-role-item">';
            echo '<input type="radio" name="' . esc_attr($this->redirect_option_name) . '" value="' . esc_attr($slug) . '" ' . $checked . ' ' . $disabled . ' /> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<span>' . esc_html($label) . '</span> ';
            if ('internal' !== $slug) {
                if ($available) {
                    echo '<span class="stock-badge is-instock">' . esc_html__('Detected', 'flux360-precision-delete') . '</span>';
                } else {
                    echo '<span class="type-badge">' . esc_html__('Not Active', 'flux360-precision-delete') . '</span>';
                }
            }
            echo '</label>';
        }
        echo '</fieldset>';
        echo '<p class="description">' . esc_html__('When synced to Redirection, Rank Math SEO, or Yoast SEO Premium, new 301 redirects created during deletion are written directly to that plugin without duplicates, and restoring items from Trash Manager removes them safely.', 'flux360-precision-delete') . '</p>';
    }

    public function sanitize_redirect_handler($input) {
        $val = sanitize_key((string) $input);
        $supported = array_keys(RedirectSync::get_supported_handlers());
        if (!in_array($val, $supported, true) || !RedirectSync::is_handler_available($val)) {
            return 'internal';
        }
        return $val;
    }

    public function track_hits_render() {
        $enabled = Redirects::is_hit_tracking_enabled();
        $checked = $enabled ? 'checked="checked"' : '';

        echo '<input type="hidden" name="' . esc_attr($this->track_hits_option_name) . '" value="0" />';
        echo '<label class="fsdm-role-item">';
        echo '<input type="checkbox" name="' . esc_attr($this->track_hits_option_name) . '" value="1" ' . $checked . ' /> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<span>' . esc_html__('Track 301 redirect hit counts and last-hit timestamps', 'flux360-precision-delete') . '</span>';
        echo '</label>';
        echo '<p class="description">' . esc_html__('Displays Hits and Last Hit columns in the 301 Redirect Manager for built-in redirects. Disable on high-traffic stores if you prefer zero database writes during frontend redirects.', 'flux360-precision-delete') . '</p>';
    }

    public function sanitize_track_hits($input) {
        return (!empty($input) && '0' !== (string) $input) ? '1' : '0';
    }

    public function settings_section_callback() {
        echo '<p>' . esc_html__('Select the user roles that should have access to the Precision Delete tools.', 'flux360-precision-delete') . '</p>';
    }

    public function capability_select_render() {
        $options = get_option($this->option_name, ['manage_options']);
        if (!is_array($options)) {
            $options = [$options]; // Fallback for previous single string value
        }
        
        $roles = $this->get_dynamic_roles();
        
        echo '<fieldset class="fsdm-role-list">';
        foreach ($roles as $capability => $label) {
            $is_admin_cap = ($capability === 'manage_options');
            $checked = ($is_admin_cap || in_array($capability, $options, true)) ? 'checked="checked"' : '';
            $disabled = $is_admin_cap ? 'disabled="disabled"' : '';

            echo '<label class="fsdm-role-item">';
            if ($is_admin_cap) {
                echo '<input type="hidden" name="' . esc_attr($this->option_name) . '[]" value="manage_options" />';
            }
            echo '<input type="checkbox" name="' . esc_attr($this->option_name) . '[]" value="' . esc_attr($capability) . '" ' . $checked . ' ' . $disabled . ' /> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<span>' . esc_html($label) . '</span>';
            echo '</label>';
        }
        echo '</fieldset>';
        echo '<p class="description">' . esc_html__('Select one or more roles. Users having ANY of the selected roles will be able to use the plugin. Warning: Allowing lower roles to perform bulk deletions can be dangerous.', 'flux360-precision-delete') . '</p>';
    }

    private function get_dynamic_roles() {
        $wp_roles = wp_roles();
        $roles_list = [];
        
        if (isset($wp_roles->roles) && is_array($wp_roles->roles)) {
            foreach ($wp_roles->roles as $role_key => $role_details) {
                // Find a representative capability for this role (preferring unique or high-level ones)
                $capability = '';
                
                if ($role_key === 'administrator') $capability = 'manage_options';
                elseif ($role_key === 'editor') $capability = 'edit_pages';
                elseif ($role_key === 'author') $capability = 'publish_posts';
                elseif ($role_key === 'contributor') $capability = 'edit_posts';
                elseif ($role_key === 'subscriber') $capability = 'read';
                elseif ($role_key === 'shop_manager') $capability = 'manage_woocommerce';
                else {
                    // Extract the first unique capability that is true
                    // In a real complex environment plugins usually map role keys, but our system expects capabilities.
                    // We will use the role name itself as a capability if it maps to one, but standard practice is picking a strong cap.
                    // Let's grab the highest custom capability they have, or just map the role key if user_has_cap allows role keys (it doesn't by default).
                    // Actually, `current_user_can('editor')` DOES work in WordPress! The role slug is given as a capability when validating roles.
                    // To be safe and dynamic, we will just use the role slug, because WordPress dynamically treats roles as capabilities in current_user_can().
                    $capability = $role_key; 
                }
                
                $roles_list[$capability] = translate_user_role($role_details['name']);
            }
        }
        
        // Ensure standard mapping is solid just in case
        $roles_list['manage_options'] = translate_user_role('Administrator');
        
        return $roles_list;
    }

    public function sanitize_capabilities($input) {
        if (!is_array($input)) {
            return ['manage_options'];
        }
        
        $sanitized = [];
        $allowed_roles = array_keys($this->get_dynamic_roles());
        
        foreach ($input as $cap) {
            if (in_array($cap, $allowed_roles)) {
                $sanitized[] = sanitize_text_field($cap);
            }
        }
        
        // Enhance security: Always enforce that manage_options is selected so admins don't lock themselves out
        if (!in_array('manage_options', $sanitized)) {
            $sanitized[] = 'manage_options';
        }
        return $sanitized;
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        ?>
        <div class="wrap fsdm-wrap">
            <?php
            Menu::render_page_header(
                'flux360-precision-delete-settings',
                __('Precision Delete Settings', 'flux360-precision-delete'),
                __('Configure which WordPress user roles can access Precision Delete bulk tools and 301 Redirect management.', 'flux360-precision-delete')
            );
            ?>
            <div class="fsdm-card">
                <div class="fsdm-card-body">
                    <form action="options.php" method="post">
                        <?php
                        settings_fields('fsdm_settings_group');
                        do_settings_sections('fsdm_settings_page');
                        submit_button();
                        ?>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}
