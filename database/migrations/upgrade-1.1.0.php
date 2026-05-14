<?php
/**
 * Migration: Upgrade to version 1.1.0
 * Adds os_version field to tokens table
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Execute the migration.
 */
function unh_migrate_to_1_1_0() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    $prefix = $wpdb->prefix;
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    
    // Add os_version column to tokens table
    $table_tokens = $prefix . 'unh_tokens';
    $column_exists = $wpdb->get_var(
        "SHOW COLUMNS FROM {$table_tokens} LIKE 'os_version'"
    );
    
    if (!$column_exists) {
        $wpdb->query(
            "ALTER TABLE {$table_tokens} 
            ADD COLUMN os_version VARCHAR(50) DEFAULT NULL AFTER app_version"
        );
        
        $wpdb->query(
            "ALTER TABLE {$table_tokens} 
            ADD INDEX os_version (os_version)"
        );
    }
    
    // Update database version
    update_option('unh_db_version', '1.1.0');
}

// Execute migration
unh_migrate_to_1_1_0();
