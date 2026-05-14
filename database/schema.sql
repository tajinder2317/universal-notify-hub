-- Universal Notify Hub Database Schema
-- Version: 1.0.0

-- Table: wp_unh_tokens
-- Stores device registration tokens and their metadata
CREATE TABLE IF NOT EXISTS {prefix}unh_tokens (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    platform VARCHAR(50) NOT NULL,
    provider VARCHAR(50) NOT NULL,
    device_name VARCHAR(255) DEFAULT NULL,
    device_id VARCHAR(255) DEFAULT NULL,
    token TEXT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    app_version VARCHAR(50) DEFAULT NULL,
    os_version VARCHAR(50) DEFAULT NULL,
    status ENUM('active', 'inactive', 'revoked') DEFAULT 'active',
    last_used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY token_hash (token_hash),
    KEY user_id (user_id),
    KEY platform (platform),
    KEY provider (provider),
    KEY status (status),
    KEY last_used_at (last_used_at),
    KEY user_status (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: wp_unh_notifications
-- Stores notification logs and delivery status
CREATE TABLE IF NOT EXISTS {prefix}unh_notifications (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    payload TEXT DEFAULT NULL,
    provider VARCHAR(50) NOT NULL,
    status ENUM('queued', 'processing', 'sent', 'failed', 'retrying') DEFAULT 'queued',
    target_count INT(11) DEFAULT 0,
    success_count INT(11) DEFAULT 0,
    failed_count INT(11) DEFAULT 0,
    response TEXT DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    created_by BIGINT(20) UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL,
    sent_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY provider (provider),
    KEY status (status),
    KEY created_at (created_at),
    KEY created_by (created_by),
    KEY provider_status (provider, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: wp_unh_notification_queue
-- Queue system for async notification processing
CREATE TABLE IF NOT EXISTS {prefix}unh_notification_queue (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    queue_id VARCHAR(100) NOT NULL,
    notification_id BIGINT(20) UNSIGNED NOT NULL,
    token_id BIGINT(20) UNSIGNED NOT NULL,
    provider VARCHAR(50) NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'failed', 'dead_letter') DEFAULT 'pending',
    priority TINYINT(1) DEFAULT 5,
    attempt_count TINYINT(3) DEFAULT 0,
    max_attempts TINYINT(3) DEFAULT 3,
    next_attempt_at DATETIME DEFAULT NULL,
    payload TEXT DEFAULT NULL,
    response TEXT DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    completed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY queue_id (queue_id),
    KEY notification_id (notification_id),
    KEY token_id (token_id),
    KEY status (status),
    KEY priority (priority),
    KEY next_attempt_at (next_attempt_at),
    KEY created_at (created_at),
    KEY status_priority (status, priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
