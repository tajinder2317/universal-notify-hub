<?php
/**
 * Core plugin class loader
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Universal_Notify_Hub_Loader
 *
 * Orchestrates the plugin's functionality by loading required classes
 * and initializing hooks.
 */
class Universal_Notify_Hub_Loader {

    /**
     * The unique identifier of this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     */
    protected $version;

    /**
     * Initialize the plugin.
     */
    public function __construct() {
        $this->plugin_name = 'universal-notify-hub';
        $this->version = UNH_VERSION;

        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_rest_api_hooks();
        $this->define_cron_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        // Core classes
        require_once UNH_INCLUDES_DIR . 'class-activator.php';
        require_once UNH_INCLUDES_DIR . 'class-deactivator.php';
        require_once UNH_INCLUDES_DIR . 'class-token-manager.php';
        require_once UNH_INCLUDES_DIR . 'class-notification-dispatcher.php';
        require_once UNH_INCLUDES_DIR . 'class-security.php';
        require_once UNH_INCLUDES_DIR . 'class-logger.php';
        require_once UNH_INCLUDES_DIR . 'class-cron.php';
        require_once UNH_INCLUDES_DIR . 'helpers.php';

        // Provider classes
        require_once UNH_INCLUDES_DIR . 'class-provider-fcm.php';
        require_once UNH_INCLUDES_DIR . 'class-provider-onesignal.php';

        // REST API
        require_once UNH_INCLUDES_DIR . 'class-rest-api.php';

        // Admin
        if (is_admin()) {
            require_once UNH_ADMIN_DIR . 'class-admin-pages.php';
        }
    }

    /**
     * Register all of the hooks related to the admin area functionality.
     */
    private function define_admin_hooks() {
        if (!is_admin()) {
            return;
        }

        $plugin_admin = new UNH_Admin_Pages($this->plugin_name, $this->version);

        // Admin menu
        add_action('admin_menu', [$plugin_admin, 'add_plugin_admin_menu']);
        add_action('admin_init', [$plugin_admin, 'register_settings']);

        // Admin assets
        add_action('admin_enqueue_scripts', [$plugin_admin, 'enqueue_styles']);
        add_action('admin_enqueue_scripts', [$plugin_admin, 'enqueue_scripts']);
    }

    /**
     * Register all of the hooks related to the public-facing functionality.
     */
    private function define_public_hooks() {
        // Public assets can be loaded here if needed
    }

    /**
     * Register REST API hooks.
     */
    private function define_rest_api_hooks() {
        $rest_api = new UNH_REST_API($this->plugin_name, $this->version);
        add_action('rest_api_init', [$rest_api, 'register_routes']);
    }

    /**
     * Register cron hooks.
     */
    private function define_cron_hooks() {
        $cron = new UNH_Cron($this->plugin_name, $this->version);
        
        add_action('unh_process_queue', [$cron, 'process_queue']);
        add_action('unh_token_cleanup', [$cron, 'cleanup_tokens']);
        add_action('unh_notification_cleanup', [$cron, 'cleanup_notifications']);
    }

    /**
     * Run the plugin.
     */
    public function run() {
        // Plugin is now initialized
        do_action('unh_loaded');
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * Retrieve the version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }
}
