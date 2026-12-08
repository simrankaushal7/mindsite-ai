<?php
if (!defined('ABSPATH')) {
    exit;
}

class MindSite_AI_Settings {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu_bar'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    public function register_settings() {
        register_setting('mindsite_ai_options_group', 'mindsite_ai_groq_api_key');
    }

    public function add_admin_menu_bar() {
        add_options_page(
            'MindSite AI Assistant Settings',
            'MindSite AI Assistant',
            'manage_options',
            'mindsite-ai-settings',
            array($this, 'mindsite_settings_page_content')
        );
    }

    public function mindsite_settings_page_content() {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['mindsite_ai_api'])) {
            check_admin_referer('mindsite_ai_api_verify');
            
            if (isset($_POST['mindsite_ai_groq_api_key'])) {
                update_option('mindsite_ai_groq_api_key', sanitize_text_field($_POST['mindsite_ai_groq_api_key']));
                echo '<div class="notice notice-success is-dismissible"><p>Groq API Key saved successfully!</p></div>';
            }
        }

        // Fetch saved api key for view
        $saved_api_key = get_option('mindsite_ai_groq_api_key', '');

        $view_path = MINDSITE_PATH . 'templates/admin-settings-view.php';
        if (file_exists($view_path)) {
            include_once $view_path;
        } else {
            echo '<div class="notice notice-error"><p>Settings view template missing: ' . esc_html($view_path) . '</p></div>';
        }
    }
}

new MindSite_AI_Settings();