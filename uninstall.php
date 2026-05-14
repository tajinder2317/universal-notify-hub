<?php
/**
 * Uninstall script for Universal Notify Hub
 *
 * @package Universal_Notify_Hub
 */

// If uninstall is not called from WordPress, exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Check if clean uninstall is enabled.
 */
$clean_uninstall = get_option('unh_clean_uninstall', false);

if (!$clean_uninstall) {
    // Don't delete data, just deactivate
    return;
}

/**
 * Delete all plugin options.
 */
$options_to_delete = [
    'unh_version',
    'unh_db_version',
    'unh_fcm_credentials',
    'unh_onesignal_credentials',
    'unh_api_key',
    'unh_api_key_status',
    'unh_api_user_id',
    'unh_settings',
    'unh_security',
    'unh_queue_settings',
    'unh_notification_settings',
    'unh_delivery_webhook_url',
    'unh_clean_uninstall',
];

foreach ($options_to_delete as $option) {
    delete_option($option);
}

/**
 * Delete custom database tables.
 */
global $wpdb;

$tables = [
    $wpdb->prefix . 'unh_tokens',
    $wpdb->prefix . 'unh_notifications',
    $wpdb->prefix . 'unh_notification_queue',
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}

/**
 * Delete scheduled cron events.
 */
wp_clear_scheduled_hook('unh_process_queue');
wp_clear_scheduled_hook('unh_token_cleanup');
wp_clear_scheduled_hook('unh_notification_cleanup');

/**
 * Delete user meta (if any).
 */
$wpdb->query(
    "DELETE FROM {$wpdb->usermeta} 
    WHERE meta_key LIKE 'unh_%'"
);

/**
 * Delete post meta (if any).
 */
$wpdb->query(
    "DELETE FROM {$wpdb->postmeta} 
    WHERE meta_key LIKE 'unh_%'"
);

/**
 * Flush rewrite rules.
 */
flush_rewrite_rules();
