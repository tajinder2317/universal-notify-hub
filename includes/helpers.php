<?php
/**
 * Helper functions for Universal Notify Hub
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get a token by ID.
 *
 * @param int $token_id Token ID.
 * @return object|null Token object or null.
 */
function unh_get_token($token_id) {
    global $wpdb;
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM " . unh_get_tokens_table() . " WHERE id = %d",
        $token_id
    ));
}

/**
 * Get tokens for a user.
 *
 * @param int $user_id User ID.
 * @param string $status Optional status filter.
 * @return array Array of token objects.
 */
function unh_get_user_tokens($user_id, $status = '') {
    global $wpdb;
    
    $table = unh_get_tokens_table();
    $sql = "SELECT * FROM {$table} WHERE user_id = %d";
    $params = [$user_id];
    
    if (!empty($status)) {
        $sql .= " AND status = %s";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY last_used_at DESC";
    
    return $wpdb->get_results($wpdb->prepare($sql, ...$params));
}

/**
 * Hash a token for storage.
 *
 * @param string $token Raw token.
 * @return string Hashed token.
 */
function unh_hash_token($token) {
    return hash('sha256', $token . wp_salt('auth'));
}

/**
 * Encrypt data.
 *
 * @param string $data Data to encrypt.
 * @return string Encrypted data.
 */
function unh_encrypt($data) {
    $method = 'AES-256-CBC';
    $key = hash('sha256', wp_salt('secure_auth'), true);
    $iv = openssl_random_pseudo_bytes(16);
    
    $encrypted = openssl_encrypt($data, $method, $key, 0, $iv);
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt data.
 *
 * @param string $encrypted Encrypted data.
 * @return string|false Decrypted data or false on failure.
 */
function unh_decrypt($encrypted) {
    $method = 'AES-256-CBC';
    $key = hash('sha256', wp_salt('secure_auth'), true);
    $data = base64_decode($encrypted);
    
    $iv = substr($data, 0, 16);
    $encrypted_data = substr($data, 16);
    
    return openssl_decrypt($encrypted_data, $method, $key, 0, $iv);
}

/**
 * Get current timestamp in MySQL format.
 *
 * @return string Current timestamp.
 */
function unh_current_time() {
    return current_time('mysql');
}

/**
 * Sanitize platform value.
 *
 * @param string $platform Platform string.
 * @return string|WP_Error Sanitized platform or error.
 */
function unh_sanitize_platform($platform) {
    $allowed = ['ios', 'android', 'web', 'desktop'];
    
    if (!in_array($platform, $allowed)) {
        return new WP_Error('invalid_platform', __('Invalid platform', 'universal-notify-hub'));
    }
    
    return $platform;
}

/**
 * Sanitize provider value.
 *
 * @param string $provider Provider string.
 * @return string|WP_Error Sanitized provider or error.
 */
function unh_sanitize_provider($provider) {
    $allowed = ['fcm', 'onesignal', 'webhook'];
    
    if (!in_array($provider, $allowed)) {
        return new WP_Error('invalid_provider', __('Invalid provider', 'universal-notify-hub'));
    }
    
    return $provider;
}

/**
 * Get priority value from string.
 *
 * @param string $priority Priority string.
 * @return int Priority value.
 */
function unh_get_priority_value($priority) {
    $priorities = [
        'critical' => 1,
        'high' => 3,
        'normal' => 5,
        'low' => 7,
        'bulk' => 10,
    ];
    
    return $priorities[$priority] ?? 5;
}

/**
 * Create a notification log entry.
 *
 * @param array $notification Notification data.
 * @return int Notification ID.
 */
function unh_create_notification_log($notification) {
    global $wpdb;
    
    $wpdb->insert(
        unh_get_notifications_table(),
        [
            'title' => $notification['title'],
            'message' => $notification['message'],
            'payload' => isset($notification['payload']) ? json_encode($notification['payload']) : null,
            'provider' => $notification['provider'],
            'status' => 'queued',
            'target_count' => 0,
            'created_by' => get_current_user_id(),
            'created_at' => unh_current_time(),
        ]
    );
    
    return $wpdb->insert_id;
}

/**
 * Increment notification success count.
 *
 * @param int $notification_id Notification ID.
 */
function unh_increment_notification_success($notification_id) {
    global $wpdb;
    
    $wpdb->query($wpdb->prepare(
        "UPDATE " . unh_get_notifications_table() . "
        SET success_count = success_count + 1
        WHERE id = %d",
        $notification_id
    ));
}

/**
 * Increment notification failed count.
 *
 * @param int $notification_id Notification ID.
 */
function unh_increment_notification_failed($notification_id) {
    global $wpdb;
    
    $wpdb->query($wpdb->prepare(
        "UPDATE " . unh_get_notifications_table() . "
        SET failed_count = failed_count + 1
        WHERE id = %d",
        $notification_id
    ));
}

/**
 * Get provider instance.
 *
 * @param string $provider Provider name.
 * @return object|WP_Error Provider instance or error.
 */
function unh_get_provider($provider) {
    switch ($provider) {
        case 'fcm':
            return new UNH_Provider_FCM();
        case 'onesignal':
            return new UNH_Provider_OneSignal();
        default:
            return new WP_Error('invalid_provider', __('Provider not found', 'universal-notify-hub'));
    }
}

/**
 * Trigger a notification.
 *
 * @param array $notification Notification data.
 * @return array|WP_Error Result or error.
 */
function unh_send_notification($notification) {
    $dispatcher = new UNH_Notification_Dispatcher();
    return $dispatcher->dispatch($notification);
}

/**
 * Get client IP address.
 *
 * @return string IP address.
 */
function unh_get_client_ip() {
    $ip = '';
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    return sanitize_text_field($ip);
}

/**
 * Check rate limit.
 *
 * @param string $identifier Identifier (user ID or IP).
 * @param int $limit Request limit.
 * @param int $period Time period in seconds.
 * @return bool True if within limit, false otherwise.
 */
function unh_check_rate_limit($identifier, $limit, $period) {
    $transient_key = 'unh_rate_limit_' . $identifier;
    $data = get_transient($transient_key);
    
    if ($data === false) {
        set_transient($transient_key, [
            'count' => 1,
            'reset' => time() + $period,
        ], $period);
        return true;
    }
    
    if ($data['count'] >= $limit) {
        return false;
    }
    
    $data['count']++;
    $remaining = $data['reset'] - time();
    set_transient($transient_key, $data, $remaining);
    
    return true;
}

/**
 * Get rate limit headers.
 *
 * @param string $identifier Identifier.
 * @param int $limit Request limit.
 * @param int $period Time period in seconds.
 * @return array Headers.
 */
function unh_get_rate_limit_headers($identifier, $limit, $period) {
    $transient_key = 'unh_rate_limit_' . $identifier;
    $data = get_transient($transient_key);
    
    if ($data === false) {
        return [
            'X-RateLimit-Limit' => $limit,
            'X-RateLimit-Remaining' => $limit,
            'X-RateLimit-Reset' => time() + $period,
        ];
    }
    
    return [
        'X-RateLimit-Limit' => $limit,
        'X-RateLimit-Remaining' => max(0, $limit - $data['count']),
        'X-RateLimit-Reset' => $data['reset'],
    ];
}
