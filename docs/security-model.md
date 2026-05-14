# Universal Notify Hub - Security Model Documentation

## Overview

Universal Notify Hub implements a multi-layered security architecture to protect notification tokens, prevent unauthorized access, and ensure compliance with security best practices.

## Security Layers

```
┌─────────────────────────────────────────────────────────────────┐
│                   LAYER 1: AUTHENTICATION                        │
│  - WordPress Cookie Auth                                        │
│  - API Key Authentication                                        │
│  - JWT Authentication (optional)                                 │
│  - Nonce Verification                                           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   LAYER 2: AUTHORIZATION                         │
│  - Capability Checks                                            │
│  - Role-Based Access Control                                    │
│  - Resource Ownership Verification                               │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   LAYER 3: INPUT VALIDATION                      │
│  - Input Sanitization                                           │
│  - Type Validation                                              │
│  - Length Validation                                            │
│  - Format Validation                                             │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   LAYER 4: DATA PROTECTION                       │
│  - Token Hashing                                                │
│  - Token Encryption                                             │
│  - Credential Encryption                                        │
│  - Secure Storage                                                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   LAYER 5: RATE LIMITING                         │
│  - Request Throttling                                            │
│  - IP-Based Limits                                               │
│  - User-Based Limits                                             │
│  - API Key Limits                                                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   LAYER 6: AUDIT LOGGING                         │
│  - Access Logs                                                   │
│  - Action Logs                                                   │
│  - Error Logs                                                    │
│  - Security Events                                               │
└─────────────────────────────────────────────────────────────────┘
```

## Authentication

### 1. Cookie Authentication (WordPress Native)

Used for logged-in WordPress users accessing admin features.

```php
// Verify user is logged in
if (!is_user_logged_in()) {
    return new WP_Error('not_logged_in', 'Authentication required');
}

// Verify capabilities
if (!current_user_can('manage_options')) {
    return new WP_Error('forbidden', 'Insufficient permissions');
}
```

### 2. API Key Authentication

Used for external applications and REST API access.

```php
class API_Key_Auth {
    public function authenticate($request) {
        $api_key = $request->get_header('X-UNH-API-Key');
        
        if (empty($api_key)) {
            return null; // Fall back to other auth methods
        }
        
        $user_id = $this->validate_api_key($api_key);
        
        if (!$user_id) {
            return new WP_Error('invalid_api_key', 'Invalid API key', ['status' => 401]);
        }
        
        return $user_id;
    }
    
    private function validate_api_key($api_key) {
        global $wpdb;
        
        $stored_key = get_option('unh_api_key');
        
        if (!hash_equals($stored_key, $api_key)) {
            return false;
        }
        
        // Check if API key is active
        $api_key_status = get_option('unh_api_key_status', 'active');
        
        if ($api_key_status !== 'active') {
            return false;
        }
        
        // Return a dedicated API user or admin
        return get_option('unh_api_user_id', 1);
    }
}
```

### 3. JWT Authentication (Optional)

Compatible with JWT Authentication plugin.

```php
// If JWT Auth plugin is active, use it
if (class_exists('JWT_AUTH')) {
    // JWT authentication handled by plugin
}
```

### 4. Nonce Verification

Used for form submissions and AJAX requests.

```php
// Verify nonce
if (!isset($_POST['unh_nonce']) || !wp_verify_nonce($_POST['unh_nonce'], 'unh_action')) {
    wp_die('Security check failed');
}

// Create nonce
$nonce = wp_create_nonce('unh_action');
```

## Authorization

### Capability Checks

```php
class Security {
    public static function check_admin() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions'));
        }
    }
    
    public static function check_user_access($user_id) {
        $current_user_id = get_current_user_id();
        
        // Users can only access their own data
        if ($current_user_id !== $user_id && !current_user_can('manage_options')) {
            wp_die(__('Access denied'));
        }
    }
    
    public static function check_token_ownership($token_id) {
        global $wpdb;
        
        $token = $wpdb->get_row($wpdb->prepare(
            "SELECT user_id FROM {$wpdb->prefix}unh_tokens WHERE id = %d",
            $token_id
        ));
        
        if (!$token) {
            return false;
        }
        
        return self::check_user_access($token->user_id);
    }
}
```

### REST API Permission Callbacks

```php
// Register token - requires logged in or API key
'permission_callback' => function($request) {
    $user_id = unh_authenticate_request($request);
    return is_numeric($user_id);
}

// Admin endpoints - requires manage_options
'permission_callback' => function() {
    return current_user_can('manage_options');
}

// User-specific endpoints - requires ownership or admin
'permission_callback' => function($request) {
    $user_id = $request->get_param('user_id');
    $current_user_id = get_current_user_id();
    
    return $current_user_id == $user_id || current_user_can('manage_options');
}
```

## Input Validation

### Sanitization

```php
class Validator {
    public static function sanitize_token($token) {
        // Remove whitespace
        $token = trim($token);
        
        // Validate length
        if (strlen($token) < 10 || strlen($token) > 500) {
            return new WP_Error('invalid_token_length', 'Token length invalid');
        }
        
        // Validate format (alphanumeric and common special chars)
        if (!preg_match('/^[a-zA-Z0-9:_\-\.]+$/', $token)) {
            return new WP_Error('invalid_token_format', 'Token format invalid');
        }
        
        return $token;
    }
    
    public static function sanitize_platform($platform) {
        $allowed = ['ios', 'android', 'web', 'desktop'];
        
        if (!in_array($platform, $allowed)) {
            return new WP_Error('invalid_platform', 'Invalid platform');
        }
        
        return $platform;
    }
    
    public static function sanitize_provider($provider) {
        $allowed = ['fcm', 'onesignal', 'webhook'];
        
        if (!in_array($provider, $allowed)) {
            return new WP_Error('invalid_provider', 'Invalid provider');
        }
        
        return $provider;
    }
    
    public static function sanitize_notification_data($data) {
        return [
            'title' => sanitize_text_field($data['title']),
            'message' => sanitize_textarea_field($data['message']),
            'payload' => self::sanitize_json($data['payload'] ?? []),
        ];
    }
    
    private static function sanitize_json($data) {
        if (is_array($data)) {
            return array_map('sanitize_text_field', $data);
        }
        return sanitize_text_field($data);
    }
}
```

### Type Validation

```php
class Type_Validator {
    public static function validate_integer($value, $min = null, $max = null) {
        if (!is_numeric($value)) {
            return false;
        }
        
        $value = intval($value);
        
        if ($min !== null && $value < $min) {
            return false;
        }
        
        if ($max !== null && $value > $max) {
            return false;
        }
        
        return $value;
    }
    
    public static function validate_email($email) {
        return is_email($email);
    }
    
    public static function validate_url($url) {
        return filter_var($url, FILTER_VALIDATE_URL);
    }
}
```

## Data Protection

### Token Hashing

Tokens are hashed using SHA-256 before storage to prevent plain-text exposure.

```php
class Token_Security {
    public static function hash_token($token) {
        // Use WordPress salt for additional security
        $salt = wp_salt('auth');
        return hash('sha256', $token . $salt);
    }
    
    public static function verify_token_hash($token, $hash) {
        $computed_hash = self::hash_token($token);
        return hash_equals($hash, $computed_hash);
    }
}
```

### Token Encryption

Raw tokens are encrypted before storage in the database.

```php
class Encryption {
    private static $method = 'AES-256-CBC';
    private static $key = null;
    
    private static function get_key() {
        if (self::$key === null) {
            self::$key = hash('sha256', wp_salt('secure_auth'), true);
        }
        return self::$key;
    }
    
    public static function encrypt($data) {
        $key = self::get_key();
        $iv = openssl_random_pseudo_bytes(16);
        
        $encrypted = openssl_encrypt($data, self::$method, $key, 0, $iv);
        
        // Combine IV and encrypted data
        return base64_encode($iv . $encrypted);
    }
    
    public static function decrypt($encrypted) {
        $key = self::get_key();
        $data = base64_decode($encrypted);
        
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        
        return openssl_decrypt($encrypted, self::$method, $key, 0, $iv);
    }
}
```

### Credential Encryption

Provider credentials are encrypted before storage.

```php
function unh_save_provider_credentials($provider, $credentials) {
    $encrypted = Encryption::encrypt(json_encode($credentials));
    
    update_option("unh_{$provider}_credentials", $encrypted);
}

function unh_get_provider_credentials($provider) {
    $encrypted = get_option("unh_{$provider}_credentials");
    
    if (empty($encrypted)) {
        return null;
    }
    
    $decrypted = Encryption::decrypt($encrypted);
    return json_decode($decrypted, true);
}
```

## Rate Limiting

### Implementation

```php
class Rate_Limiter {
    public static function check($identifier, $limit, $period) {
        $transient_key = "unh_rate_limit_{$identifier}";
        $data = get_transient($transient_key);
        
        if ($data === false) {
            // First request in period
            set_transient($transient_key, [
                'count' => 1,
                'reset' => time() + $period,
            ], $period);
            return true;
        }
        
        if ($data['count'] >= $limit) {
            // Rate limit exceeded
            return false;
        }
        
        // Increment count
        $data['count']++;
        $remaining = $data['reset'] - time();
        set_transient($transient_key, $data, $remaining);
        
        return true;
    }
    
    public static function get_headers($identifier, $limit, $period) {
        $transient_key = "unh_rate_limit_{$identifier}";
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
}
```

### Rate Limit Rules

| Auth Type | Limit | Period |
|-----------|-------|--------|
| Cookie Auth | 1000 | 1 hour |
| API Key | 5000 | 1 hour |
| Unauthenticated | 100 | 1 hour |
| IP-based | 200 | 1 hour |

### Usage in REST API

```php
function unh_rest_rate_limit_check($request) {
    $user_id = get_current_user_id();
    $identifier = $user_id ? "user_{$user_id}" : "ip_{$_SERVER['REMOTE_ADDR']}";
    
    $limit = $user_id ? 1000 : 100;
    $period = 3600; // 1 hour
    
    if (!Rate_Limiter::check($identifier, $limit, $period)) {
        return new WP_Error(
            'rate_limit_exceeded',
            'Rate limit exceeded',
            ['status' => 429]
        );
    }
    
    return true;
}
```

## SQL Injection Prevention

All database queries use prepared statements.

```php
// BAD - vulnerable to SQL injection
$wpdb->query("SELECT * FROM {$wpdb->prefix}unh_tokens WHERE user_id = $user_id");

// GOOD - using prepared statement
$wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}unh_tokens WHERE user_id = %d",
    $user_id
));
```

## XSS Prevention

### Output Escaping

```php
// Always escape output
echo esc_html($token['device_name']);
echo esc_url($token['profile_url']);
echo esc_js($javascript_data);

// For JSON output
wp_send_json($data); // Automatically escapes
```

### Input Sanitization

```php
// Sanitize on input
$title = sanitize_text_field($_POST['title']);
$message = sanitize_textarea_field($_POST['message']);
```

## CSRF Protection

### Nonce Verification

```php
// Form submission
<form method="post">
    <?php wp_nonce_field('unh_save_settings', 'unh_nonce'); ?>
    <!-- form fields -->
</form>

// Verification
if (!isset($_POST['unh_nonce']) || !wp_verify_nonce($_POST['unh_nonce'], 'unh_save_settings')) {
    wp_die('Security check failed');
}
```

## Audit Logging

### Security Event Logging

```php
class Audit_Logger {
    public static function log($event, $user_id, $data = []) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'unh_audit_log',
            [
                'event' => $event,
                'user_id' => $user_id,
                'ip_address' => unh_get_client_ip(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'data' => json_encode($data),
                'created_at' => current_time('mysql'),
            ]
        );
    }
    
    public static function log_token_registered($token_id, $user_id) {
        self::log('token_registered', $user_id, ['token_id' => $token_id]);
    }
    
    public static function log_token_revoked($token_id, $user_id) {
        self::log('token_revoked', $user_id, ['token_id' => $token_id]);
    }
    
    public static function log_notification_sent($notification_id, $user_id) {
        self::log('notification_sent', $user_id, ['notification_id' => $notification_id]);
    }
    
    public static function log_failed_auth($identifier) {
        self::log('failed_auth', 0, ['identifier' => $identifier]);
    }
}
```

### IP Address Detection

```php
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
```

## GDPR Compliance

### Data Export

```php
function unh_export_user_data($user_id) {
    global $wpdb;
    
    $tokens = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}unh_tokens WHERE user_id = %d",
        $user_id
    ));
    
    $notifications = $wpdb->get_results($wpdb->prepare(
        "SELECT n.* FROM {$wpdb->prefix}unh_notifications n
        INNER JOIN {$wpdb->prefix}unh_notification_queue q ON n.id = q.notification_id
        INNER JOIN {$wpdb->prefix}unh_tokens t ON q.token_id = t.id
        WHERE t.user_id = %d",
        $user_id
    ));
    
    return [
        'tokens' => $tokens,
        'notifications' => $notifications,
    ];
}
```

### Data Deletion

```php
function unh_delete_user_data($user_id) {
    global $wpdb;
    
    // Revoke all tokens
    $wpdb->update(
        $wpdb->prefix . 'unh_tokens',
        ['status' => 'revoked'],
        ['user_id' => $user_id]
    );
    
    // Anonymize notification logs
    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->prefix}unh_notifications
        SET created_by = 0
        WHERE created_by = %d",
        $user_id
    ));
}
```

## Security Headers

### HTTP Security Headers

```php
add_action('send_headers', function() {
    if (!is_admin()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
});
```

## Webhook Security

### Signature Verification

```php
function unh_verify_webhook_signature($payload, $signature, $secret) {
    $expected_signature = hash_hmac('sha256', $payload, $secret);
    return hash_equals($expected_signature, $signature);
}
```

## Best Practices

### 1. Never Trust Client Input

Always validate and sanitize all input data.

### 2. Use Prepared Statements

Never concatenate SQL queries with user input.

### 3. Implement Least Privilege

Users should only have access to their own data unless they have admin capabilities.

### 4. Log Security Events

Maintain audit logs for all security-relevant events.

### 5. Regular Security Audits

Review and update security measures regularly.

### 6. Keep Dependencies Updated

Keep WordPress and all plugins updated to the latest versions.

### 7. Use HTTPS

Always use HTTPS in production to encrypt data in transit.

### 8. Implement Backup Strategy

Regular backups of database and configuration.

## Security Checklist

- [ ] All database queries use prepared statements
- [ ] All user input is sanitized
- [ ] All output is escaped
- [ ] Nonce verification on all forms
- [ ] Capability checks on all admin functions
- [ ] Rate limiting implemented
- [ ] Token hashing implemented
- [ ] Credential encryption implemented
- [ ] Audit logging enabled
- [ ] HTTPS enforced in production
- [ ] Security headers configured
- [ ] GDPR compliance implemented
- [ ] Regular security audits scheduled
