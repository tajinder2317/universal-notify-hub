<?php
/**
 * Plugin deactivator class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Universal_Notify_Hub_Deactivator
 *
 * Handles plugin deactivation tasks.
 */
class Universal_Notify_Hub_Deactivator {

    /**
     * Deactivate the plugin.
     */
    public static function deactivate() {
        self::clear_cron_jobs();
        self::flush_rewrite_rules();
    }

    /**
     * Clear scheduled cron jobs.
     */
    private static function clear_cron_jobs() {
        wp_clear_scheduled_hook('unh_process_queue');
        wp_clear_scheduled_hook('unh_token_cleanup');
        wp_clear_scheduled_hook('unh_notification_cleanup');
    }

    /**
     * Flush rewrite rules.
     */
    private static function flush_rewrite_rules() {
        flush_rewrite_rules();
    }
}
