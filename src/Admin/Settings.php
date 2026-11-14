<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Settings {

    private $option_name = 'fsdm_access_capability';

    public function register_settings() {
        register_setting('fsdm_settings_group', $this->option_name, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitize_capabilities']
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
