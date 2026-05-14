# Universal Notify Hub - Database Schema Documentation

## Overview

Universal Notify Hub uses three custom WordPress database tables to store tokens, notifications, and queue items.

## Table Prefix

All tables use the WordPress table prefix (typically `wp_`) followed by `unh_`:
- `wp_unh_tokens`
- `wp_unh_notifications`
- `wp_unh_notification_queue`

## Table: wp_unh_tokens

Stores device registration tokens and their metadata.

### Schema

```sql
CREATE TABLE {$wpdb->prefix}unh_tokens (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    platform VARCHAR(50) NOT NULL,
    provider VARCHAR(50) NOT NULL,
    device_name VARCHAR(255) DEFAULT NULL,
    device_id VARCHAR(255) DEFAULT NULL,
    token TEXT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    app_version VARCHAR(50) DEFAULT NULL,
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
    KEY last_used_at (last_used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Field Descriptions

| Field | Type | Description |
|-------|------|-------------|
| `id` | BIGINT(20) UNSIGNED | Primary key, auto-increment |
| `user_id` | BIGINT(20) UNSIGNED | WordPress user ID (0 for guest) |
| `platform` | VARCHAR(50) | Platform: ios, android, web, desktop |
| `provider` | VARCHAR(50) | Provider: fcm, onesignal, webhook |
| `device_name` | VARCHAR(255) | Human-readable device name |
| `device_id` | VARCHAR(255) | Unique device identifier |
| `token` | TEXT | Raw push token (encrypted) |
| `token_hash` | VARCHAR(64) | SHA-256 hash of token for uniqueness |
| `app_version` | VARCHAR(50) | App version that registered the token |
| `status` | ENUM | Token status: active, inactive, revoked |
| `last_used_at` | DATETIME | Last time token was used for notification |
| `created_at` | DATETIME | Token registration timestamp |
| `updated_at` | DATETIME | Last update timestamp |

### Indexes

- **Primary**: `id`
- **Unique**: `token_hash` (ensures no duplicate tokens)
- **user_id**: Fast lookup by user
- **platform**: Filter by platform
- **provider**: Filter by provider
- **status**: Filter by status
- **last_used_at**: Cleanup queries

### Relationships

- **Foreign Key**: `user_id` → `wp_users.ID` (logical, not enforced)

---

## Table: wp_unh_notifications

Stores notification logs and delivery status.

### Schema

```sql
CREATE TABLE {$wpdb->prefix}unh_notifications (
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
    KEY created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Field Descriptions

| Field | Type | Description |
|-------|------|-------------|
| `id` | BIGINT(20) UNSIGNED | Primary key, auto-increment |
| `title` | VARCHAR(255) | Notification title |
| `message` | TEXT | Notification message body |
| `payload` | TEXT | Additional data payload (JSON) |
| `provider` | VARCHAR(50) | Provider used: fcm, onesignal |
| `status` | ENUM | Status: queued, processing, sent, failed, retrying |
| `target_count` | INT(11) | Total target devices |
| `success_count` | INT(11) | Successful deliveries |
| `failed_count` | INT(11) | Failed deliveries |
| `response` | TEXT | Provider response (JSON) |
| `error_message` | TEXT | Error details if failed |
| `created_by` | BIGINT(20) UNSIGNED | WordPress user who triggered |
| `created_at` | DATETIME | Notification creation timestamp |
| `sent_at` | DATETIME | When notification was sent |

### Indexes

- **Primary**: `id`
- **provider**: Filter by provider
- **status**: Filter by status
- **created_at**: Date range queries
- **created_by**: Filter by creator

### Relationships

- **Foreign Key**: `created_by` → `wp_users.ID` (logical, not enforced)

---

## Table: wp_unh_notification_queue

Queue system for async notification processing.

### Schema

```sql
CREATE TABLE {$wpdb->prefix}unh_notification_queue (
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
    KEY created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Field Descriptions

| Field | Type | Description |
|-------|------|-------------|
| `id` | BIGINT(20) UNSIGNED | Primary key, auto-increment |
| `queue_id` | VARCHAR(100) | Unique queue item identifier |
| `notification_id` | BIGINT(20) UNSIGNED | Reference to wp_unh_notifications |
| `token_id` | BIGINT(20) UNSIGNED | Reference to wp_unh_tokens |
| `provider` | VARCHAR(50) | Provider to use |
| `status` | ENUM | Status: pending, processing, completed, failed, dead_letter |
| `priority` | TINYINT(1) | Priority: 1 (high) to 10 (low) |
| `attempt_count` | TINYINT(3) | Number of delivery attempts |
| `max_attempts` | TINYINT(3) | Maximum retry attempts |
| `next_attempt_at` | DATETIME | When to retry if failed |
| `payload` | TEXT | Notification payload (JSON) |
| `response` | TEXT | Provider response |
| `error_message` | TEXT | Error details |
| `created_at` | DATETIME | Queue item creation |
| `updated_at` | DATETIME | Last update |
| `completed_at` | DATETIME | Completion timestamp |

### Indexes

- **Primary**: `id`
- **Unique**: `queue_id` (ensures uniqueness)
- **notification_id**: Group by notification
- **token_id**: Find by token
- **status**: Filter by status
- **priority**: Priority-based processing
- **next_attempt_at**: Retry scheduling
- **created_at**: Cleanup queries

### Relationships

- **Foreign Key**: `notification_id` → `wp_unh_notifications.id` (logical)
- **Foreign Key**: `token_id` → `wp_unh_tokens.id` (logical)

---

## WordPress Options

The plugin stores configuration in WordPress options:

| Option Name | Type | Description |
|-------------|------|-------------|
| `unh_version` | VARCHAR | Current plugin version |
| `unh_db_version` | VARCHAR | Current database schema version |
| `unh_fcm_credentials` | ARRAY | Firebase FCM credentials (encrypted) |
| `unh_onesignal_credentials` | ARRAY | OneSignal credentials (encrypted) |
| `unh_api_key` | VARCHAR | API key for external access |
| `unh_settings` | ARRAY | General plugin settings |
| `unh_security` | ARRAY | Security configuration |
| `unh_queue_settings` | ARRAY | Queue processing settings |

---

## Database Migrations

### Version 1.0.0 (Initial)

```sql
-- Create all tables
-- See schemas above
```

### Version 1.1.0 (Example Migration)

```sql
-- Add new field to tokens table
ALTER TABLE {$wpdb->prefix}unh_tokens 
ADD COLUMN os_version VARCHAR(50) DEFAULT NULL AFTER app_version;

-- Add index
ALTER TABLE {$wpdb->prefix}unh_tokens 
ADD INDEX os_version (os_version);
```

### Migration Execution

```php
function unh_upgrade_database($from_version, $to_version) {
    global $wpdb;
    
    if (version_compare($from_version, '1.1.0', '<')) {
        require_once UNH_PLUGIN_DIR . 'database/migrations/upgrade-1.1.0.php';
    }
    
    update_option('unh_db_version', $to_version);
}
```

---

## Data Integrity

### Token Hashing

Tokens are hashed using SHA-256 before storage:

```php
$token_hash = hash('sha256', $token . wp_salt());
```

### Token Encryption

Raw tokens are encrypted using WordPress encryption:

```php
$encrypted = unh_encrypt_token($token);
```

### Foreign Key Constraints

Foreign keys are logical (not enforced by database) to allow for:
- User deletion without cascading
- Flexible data cleanup
- Better performance

---

## Query Examples

### Get Active Tokens for User

```sql
SELECT * FROM wp_unh_tokens 
WHERE user_id = 123 
AND status = 'active' 
ORDER BY last_used_at DESC;
```

### Get Notifications by Date Range

```sql
SELECT * FROM wp_unh_notifications 
WHERE created_at BETWEEN '2024-01-01' AND '2024-01-31'
ORDER BY created_at DESC;
```

### Get Pending Queue Items

```sql
SELECT * FROM wp_unh_notification_queue 
WHERE status = 'pending' 
AND next_attempt_at <= NOW()
ORDER BY priority ASC, created_at ASC
LIMIT 50;
```

### Get Statistics

```sql
SELECT 
    provider,
    status,
    COUNT(*) as count
FROM wp_unh_notifications
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY provider, status;
```

---

## Cleanup Strategies

### Old Token Cleanup

```sql
-- Mark tokens inactive if not used in 90 days
UPDATE wp_unh_tokens 
SET status = 'inactive' 
WHERE last_used_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
AND status = 'active';
```

### Notification Log Cleanup

```sql
-- Delete notifications older than 1 year
DELETE FROM wp_unh_notifications 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
```

### Queue Cleanup

```sql
-- Delete completed queue items older than 7 days
DELETE FROM wp_unh_notification_queue 
WHERE status IN ('completed', 'failed', 'dead_letter')
AND completed_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
```

---

## Backup Recommendations

### Regular Backups

```bash
# Backup UNH tables only
mysqldump -u user -p dbname wp_unh_tokens wp_unh_notifications wp_unh_notification_queue > unh_backup.sql
```

### Export with WordPress Options

```bash
# Export tables and options
mysqldump -u user -p dbname wp_unh_* wp_options --where="option_name LIKE 'unh_%'" > unh_full_backup.sql
```

---

## Performance Optimization

### Query Optimization Tips

1. **Use indexes**: All frequently queried fields are indexed
2. **Limit results**: Always use LIMIT for large datasets
3. **Batch operations**: Process in batches of 100-1000
4. **Avoid SELECT ***: Specify only needed columns
5. **Use EXPLAIN**: Analyze slow queries

### Caching Strategy

```php
// Cache token lookups
$cache_key = "unh_tokens_user_{$user_id}";
$tokens = wp_cache_get($cache_key);

if (false === $tokens) {
    $tokens = unh_get_user_tokens($user_id);
    wp_cache_set($cache_key, $tokens, '', 3600);
}
```

---

## GDPR Compliance

### Data Export

```sql
SELECT 
    t.*,
    n.title,
    n.message,
    n.created_at as notification_date
FROM wp_unh_tokens t
LEFT JOIN wp_unh_notification_queue q ON t.id = q.token_id
LEFT JOIN wp_unh_notifications n ON q.notification_id = n.id
WHERE t.user_id = 123;
```

### Data Deletion

```sql
-- Soft delete tokens
UPDATE wp_unh_tokens 
SET status = 'revoked' 
WHERE user_id = 123;

-- Anonymize notification logs
UPDATE wp_unh_notifications 
SET created_by = 0 
WHERE created_by = 123;
```
