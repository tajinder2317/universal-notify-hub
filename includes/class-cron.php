<?php
/**
 * Cron class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Cron
 *
 * Handles scheduled tasks via WP Cron.
 */
class UNH_Cron {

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
     * Process notification queue.
     */
    public function process_queue() {
        UNH_Logger::info('Queue processing started');

        $dispatcher = new UNH_Notification_Dispatcher();
        $dispatcher->process_queue();

        UNH_Logger::info('Queue processing completed');
    }

    /**
     * Clean up inactive tokens.
     */
    public function cleanup_tokens() {
        UNH_Logger::info('Token cleanup started');

        $settings = get_option('unh_settings', []);
        $days = $settings['cleanup_days'] ?? 90;

        $token_manager = new UNH_Token_Manager();
        $cleaned = $token_manager->cleanup_inactive_tokens($days);

        UNH_Logger::info("Token cleanup completed: {$cleaned} tokens marked inactive");
    }

    /**
     * Clean up old notifications.
     */
    public function cleanup_notifications() {
        UNH_Logger::info('Notification cleanup started');

        global $wpdb;

        // Delete notifications older than 1 year
        $deleted = $wpdb->query(
            "DELETE FROM " . unh_get_notifications_table() . "
            WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)"
        );

        UNH_Logger::info("Notification cleanup completed: {$deleted} notifications deleted");
    }

    /**
     * Schedule all cron jobs.
     */
    public static function schedule_cron_jobs() {
        // Add custom cron schedule for 5 minutes
        add_filter('cron_schedules', function($schedules) {
            $schedules['five_minutes'] = [
                'interval' => 300,
                'display' => __('Every 5 Minutes', 'universal-notify-hub'),
            ];
            return $schedules;
        });

        // Schedule queue processing
        if (!wp_next_scheduled('unh_process_queue')) {
            wp_schedule_event(time(), 'five_minutes', 'unh_process_queue');
        }

        // Schedule token cleanup
        if (!wp_next_scheduled('unh_token_cleanup')) {
            wp_schedule_event(time(), 'daily', 'unh_token_cleanup');
        }

        // Schedule notification cleanup
        if (!wp_next_scheduled('unh_notification_cleanup')) {
            wp_schedule_event(time(), 'weekly', 'unh_notification_cleanup');
        }
    }

    /**
     * Clear all cron jobs.
     */
    public static function clear_cron_jobs() {
        wp_clear_scheduled_hook('unh_process_queue');
        wp_clear_scheduled_hook('unh_token_cleanup');
        wp_clear_scheduled_hook('unh_notification_cleanup');
    }
}
