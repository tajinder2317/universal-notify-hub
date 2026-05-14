<?php
/**
 * Admin Pages class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Admin_Pages
 *
 * Handles admin dashboard pages and settings.
 */
class UNH_Admin_Pages {

    /**
     * Plugin name.
     */
    private $plugin_name;

    /**
     * Plugin version.
     */
    private $version;

    /**
     * Constructor.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Add admin menu.
     */
    public function add_plugin_admin_menu() {
        add_menu_page(
            __('Notify Hub', 'universal-notify-hub'),
            __('Notify Hub', 'universal-notify-hub'),
            'manage_options',
            'universal-notify-hub',
            [$this, 'display_dashboard_page'],
            'dashicons-bell',
            30
        );

        add_submenu_page(
            'universal-notify-hub',
            __('Dashboard', 'universal-notify-hub'),
            __('Dashboard', 'universal-notify-hub'),
            'manage_options',
            'universal-notify-hub',
            [$this, 'display_dashboard_page']
        );

        add_submenu_page(
            'universal-notify-hub',
            __('Tokens', 'universal-notify-hub'),
            __('Tokens', 'universal-notify-hub'),
            'manage_options',
            'unh-tokens',
            [$this, 'display_tokens_page']
        );

        add_submenu_page(
            'universal-notify-hub',
            __('Notifications', 'universal-notify-hub'),
            __('Notifications', 'universal-notify-hub'),
            'manage_options',
            'unh-notifications',
            [$this, 'display_notifications_page']
        );

        add_submenu_page(
            'universal-notify-hub',
            __('Settings', 'universal-notify-hub'),
            __('Settings', 'universal-notify-hub'),
            'manage_options',
            'unh-settings',
            [$this, 'display_settings_page']
        );
    }

    /**
     * Register settings.
     */
    public function register_settings() {
        register_setting('unh_settings', 'unh_settings', [$this, 'sanitize_settings']);
        register_setting('unh_security', 'unh_security', [$this, 'sanitize_security']);
        register_setting('unh_notification_settings', 'unh_notification_settings', [$this, 'sanitize_notification_settings']);
        register_setting('unh_fcm_credentials', 'unh_fcm_credentials');
        register_setting('unh_onesignal_credentials', 'unh_onesignal_credentials');
    }

    /**
     * Sanitize settings.
     */
    public function sanitize_settings($input) {
        $sanitized = [];
        
        $sanitized['enable_queue'] = isset($input['enable_queue']) ? (bool) $input['enable_queue'] : false;
        $sanitized['batch_size'] = isset($input['batch_size']) ? intval($input['batch_size']) : 50;
        $sanitized['retry_attempts'] = isset($input['retry_attempts']) ? intval($input['retry_attempts']) : 3;
        $sanitized['cleanup_days'] = isset($input['cleanup_days']) ? intval($input['cleanup_days']) : 90;
        $sanitized['default_provider'] = isset($input['default_provider']) ? sanitize_text_field($input['default_provider']) : 'fcm';
        $sanitized['default_priority'] = isset($input['default_priority']) ? sanitize_text_field($input['default_priority']) : 'normal';
        $sanitized['clean_uninstall'] = isset($input['clean_uninstall']) ? (bool) $input['clean_uninstall'] : false;

        return $sanitized;
    }

    /**
     * Sanitize security settings.
     */
    public function sanitize_security($input) {
        $sanitized = [];
        
        $sanitized['api_rate_limit_authenticated'] = isset($input['api_rate_limit_authenticated']) ? intval($input['api_rate_limit_authenticated']) : 1000;
        $sanitized['api_rate_limit_api_key'] = isset($input['api_rate_limit_api_key']) ? intval($input['api_rate_limit_api_key']) : 5000;
        $sanitized['api_rate_limit_unauthenticated'] = isset($input['api_rate_limit_unauthenticated']) ? intval($input['api_rate_limit_unauthenticated']) : 100;

        return $sanitized;
    }

    /**
     * Sanitize notification settings.
     */
    public function sanitize_notification_settings($input) {
        $sanitized = [];
        
        $sanitized['enable_webhooks'] = isset($input['enable_webhooks']) ? (bool) $input['enable_webhooks'] : false;
        $sanitized['webhook_url'] = isset($input['webhook_url']) ? esc_url_raw($input['webhook_url']) : '';

        return $sanitized;
    }

    /**
     * Display dashboard page.
     */
    public function display_dashboard_page() {
        require_once UNH_ADMIN_DIR . 'views/dashboard.php';
    }

    /**
     * Display tokens page.
     */
    public function display_tokens_page() {
        require_once UNH_ADMIN_DIR . 'views/tokens.php';
    }

    /**
     * Display notifications page.
     */
    public function display_notifications_page() {
        require_once UNH_ADMIN_DIR . 'views/notifications.php';
    }

    /**
     * Display settings page.
     */
    public function display_settings_page() {
        require_once UNH_ADMIN_DIR . 'views/settings.php';
    }

    /**
     * Enqueue admin styles.
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            UNH_ADMIN_DIR . 'assets/css/universal-notify-hub-admin.css',
            [],
            $this->version,
            'all'
        );
    }

    /**
     * Enqueue admin scripts.
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name,
            UNH_ADMIN_DIR . 'assets/js/universal-notify-hub-admin.js',
            ['jquery'],
            $this->version,
            false
        );

        wp_localize_script($this->plugin_name, 'unhAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('unh_admin_nonce'),
            'strings' => [
                'confirmDelete' => __('Are you sure you want to delete this item?', 'universal-notify-hub'),
                'confirmRevoke' => __('Are you sure you want to revoke this token?', 'universal-notify-hub'),
            ],
        ]);
    }
}
