<?php
/**
 * Logger class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Logger
 *
 * Handles logging operations for the plugin.
 */
class UNH_Logger {

    /**
     * Log levels.
     */
    const DEBUG = 'debug';
    const INFO = 'info';
    const WARNING = 'warning';
    const ERROR = 'error';

    /**
     * Log a message.
     */
    public static function log($level, $message, $context = []) {
        if (!WP_DEBUG) {
            return;
        }

        $log_entry = [
            'timestamp' => unh_current_time(),
            'level' => $level,
            'message' => $message,
            'context' => $context,
        ];

        $log_line = json_encode($log_entry);

        error_log('[UNH ' . strtoupper($level) . '] ' . $log_line);

        // Also log to database if error
        if ($level === self::ERROR) {
            self::log_to_database($level, $message, $context);
        }
    }

    /**
     * Log debug message.
     */
    public static function debug($message, $context = []) {
        self::log(self::DEBUG, $message, $context);
    }

    /**
     * Log info message.
     */
    public static function info($message, $context = []) {
        self::log(self::INFO, $message, $context);
    }

    /**
     * Log warning message.
     */
    public static function warning($message, $context = []) {
        self::log(self::WARNING, $message, $context);
    }

    /**
     * Log error message.
     */
    public static function error($message, $context = []) {
        self::log(self::ERROR, $message, $context);
    }

    /**
     * Log to database.
     */
    private static function log_to_database($level, $message, $context = []) {
        global $wpdb;

        // Create log table if it doesn't exist
        $table_name = $wpdb->prefix . 'unh_logs';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            level VARCHAR(20) NOT NULL,
            message TEXT NOT NULL,
            context TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY level (level),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Insert log entry
        $wpdb->insert(
            $table_name,
            [
                'level' => $level,
                'message' => $message,
                'context' => !empty($context) ? json_encode($context) : null,
                'created_at' => unh_current_time(),
            ]
        );
    }

    /**
     * Get logs from database.
     */
    public static function get_logs($args = []) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'unh_logs';
        
        $where = ["1=1"];
        $params = [];

        if (!empty($args['level'])) {
            $where[] = "level = %s";
            $params[] = $args['level'];
        }

        if (!empty($args['from_date'])) {
            $where[] = "created_at >= %s";
            $params[] = $args['from_date'];
        }

        if (!empty($args['to_date'])) {
            $where[] = "created_at <= %s";
            $params[] = $args['to_date'];
        }

        $per_page = isset($args['per_page']) ? intval($args['per_page']) : 50;
        $page = isset($args['page']) ? intval($args['page']) : 1;
        $offset = ($page - 1) * $per_page;

        $sql = "SELECT * FROM {$table_name} WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;

        return $wpdb->get_results($wpdb->prepare($sql, ...$params));
    }

    /**
     * Clean up old logs.
     */
    public static function cleanup_logs($days = 30) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'unh_logs';
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
}
