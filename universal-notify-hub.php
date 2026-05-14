<?php
/**
 * Plugin Name: Universal Notify Hub
 * Plugin URI: https://github.com/universal-notify-hub
 * Description: A native notification token system for WordPress supporting Web Push, Android Push, iOS Push, Desktop Notifications, WooCommerce events, and REST API integrations.
 * Version: 1.0.0
 * Author: Universal Notify Hub Team
 * Author URI: https://universalnotifyhub.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: universal-notify-hub
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Current plugin version.
 */
define('UNH_VERSION', '1.0.0');

/**
 * Plugin basename.
 */
define('UNH_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Plugin directory path.
 */
define('UNH_PLUGIN_DIR', plugin_dir_path(__FILE__));

/**
 * Plugin directory URL.
 */
define('UNH_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Plugin includes directory.
 */
define('UNH_INCLUDES_DIR', UNH_PLUGIN_DIR . 'includes/');

/**
 * Plugin admin directory.
 */
define('UNH_ADMIN_DIR', UNH_PLUGIN_DIR . 'admin/');

/**
 * Plugin public directory.
 */
define('UNH_PUBLIC_DIR', UNH_PLUGIN_DIR . 'public/');

/**
 * Database version.
 */
define('UNH_DB_VERSION', '1.0.0');

/**
 * Activate the plugin.
 */
function activate_universal_notify_hub() {
    require_once UNH_INCLUDES_DIR . 'class-activator.php';
    Universal_Notify_Hub_Activator::activate();
}

/**
 * Deactivate the plugin.
 */
function deactivate_universal_notify_hub() {
    require_once UNH_INCLUDES_DIR . 'class-deactivator.php';
    Universal_Notify_Hub_Deactivator::deactivate();
}

register_activation_hook(__FILE__, 'activate_universal_notify_hub');
register_deactivation_hook(__FILE__, 'deactivate_universal_notify_hub');

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require UNH_INCLUDES_DIR . 'class-loader.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_universal_notify_hub() {
    $plugin = new Universal_Notify_Hub_Loader();
    $plugin->run();
}

run_universal_notify_hub();

/**
 * Helper function to get plugin instance.
 *
 * @return Universal_Notify_Hub_Loader
 */
function unh() {
    static $plugin = null;
    
    if (null === $plugin) {
        $plugin = new Universal_Notify_Hub_Loader();
    }
    
    return $plugin;
}

/**
 * Helper function to log debug messages.
 *
 * @param mixed $message Message to log.
 * @param string $context Context for the log.
 */
function unh_log($message, $context = 'debug') {
    if (WP_DEBUG === true) {
        if (is_array($message) || is_object($message)) {
            error_log('[' . $context . '] ' . print_r($message, true));
        } else {
            error_log('[' . $context . '] ' . $message);
        }
    }
}

/**
 * Helper function to get database tables prefix.
 *
 * @return string
 */
function unh_get_table_prefix() {
    global $wpdb;
    return $wpdb->prefix . 'unh_';
}

/**
 * Helper function to get tokens table name.
 *
 * @return string
 */
function unh_get_tokens_table() {
    global $wpdb;
    return $wpdb->prefix . 'unh_tokens';
}

/**
 * Helper function to get notifications table name.
 *
 * @return string
 */
function unh_get_notifications_table() {
    global $wpdb;
    return $wpdb->prefix . 'unh_notifications';
}

/**
 * Helper function to get queue table name.
 *
 * @return string
 */
function unh_get_queue_table() {
    global $wpdb;
    return $wpdb->prefix . 'unh_notification_queue';
}
