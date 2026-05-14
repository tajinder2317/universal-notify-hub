<?php
/**
 * Security class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Security
 *
 * Handles security operations including nonce verification, sanitization, and access control.
 */
class UNH_Security {

    /**
     * Verify nonce.
     */
    public static function verify_nonce($nonce, $action) {
        if (!isset($nonce) || !wp_verify_nonce($nonce, $action)) {
            return new WP_Error('invalid_nonce', __('Security check failed', 'universal-notify-hub'));
        }
        return true;
    }

    /**
     * Check user capability.
     */
    public static function check_capability($capability) {
        if (!current_user_can($capability)) {
            return new WP_Error('insufficient_permissions', __('You do not have sufficient permissions', 'universal-notify-hub'));
        }
        return true;
    }

    /**
     * Check user ownership of resource.
     */
    public static function check_ownership($user_id) {
        $current_user_id = get_current_user_id();

        if ($current_user_id !== $user_id && !current_user_can('manage_options')) {
            return new WP_Error('access_denied', __('Access denied', 'universal-notify-hub'));
        }
        return true;
    }

    /**
     * Sanitize input data.
     */
    public static function sanitize_input($data, $rules = []) {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (isset($rules[$key])) {
                $sanitized[$key] = self::apply_rule($value, $rules[$key]);
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }

        return $sanitized;
    }

    /**
     * Apply sanitization rule.
     */
    private static function apply_rule($value, $rule) {
        switch ($rule) {
            case 'text':
                return sanitize_text_field($value);
            case 'textarea':
                return sanitize_textarea_field($value);
            case 'email':
                return sanitize_email($value);
            case 'url':
                return esc_url_raw($value);
            case 'integer':
                return intval($value);
            case 'boolean':
                return (bool) $value;
            case 'json':
                return json_decode(stripslashes($value), true);
            default:
                return sanitize_text_field($value);
        }
    }

    /**
     * Escape output.
     */
    public static function escape_output($value, $context = 'html') {
        switch ($context) {
            case 'html':
                return esc_html($value);
            case 'attr':
                return esc_attr($value);
            case 'url':
                return esc_url($value);
            case 'js':
                return esc_js($value);
            default:
                return esc_html($value);
        }
    }

    /**
     * Validate token format.
     */
    public static function validate_token($token) {
        if (empty($token)) {
            return new WP_Error('empty_token', __('Token cannot be empty', 'universal-notify-hub'));
        }

        $token = trim($token);

        if (strlen($token) < 10 || strlen($token) > 500) {
            return new WP_Error('invalid_token_length', __('Token length must be between 10 and 500 characters', 'universal-notify-hub'));
        }

        // Validate format (alphanumeric and common special chars)
        if (!preg_match('/^[a-zA-Z0-9:_\-\.]+$/', $token)) {
            return new WP_Error('invalid_token_format', __('Token contains invalid characters', 'universal-notify-hub'));
        }

        return $token;
    }

    /**
     * Generate API key.
     */
    public static function generate_api_key() {
        return wp_generate_password(64, false, false);
    }

    /**
     * Validate API key.
     */
    public static function validate_api_key($api_key) {
        $stored_key = get_option('unh_api_key');

        if (!hash_equals($stored_key, $api_key)) {
            return false;
        }

        $status = get_option('unh_api_key_status', 'active');
        return $status === 'active';
    }

    /**
     * Check rate limit.
     */
    public static function check_rate_limit($identifier, $limit, $period) {
        return unh_check_rate_limit($identifier, $limit, $period);
    }

    /**
     * Get rate limit headers.
     */
    public static function get_rate_limit_headers($identifier, $limit, $period) {
        return unh_get_rate_limit_headers($identifier, $limit, $period);
    }

    /**
     * Encrypt sensitive data.
     */
    public static function encrypt($data) {
        return unh_encrypt($data);
    }

    /**
     * Decrypt sensitive data.
     */
    public static function decrypt($encrypted) {
        return unh_decrypt($encrypted);
    }

    /**
     * Hash token.
     */
    public static function hash_token($token) {
        return unh_hash_token($token);
    }

    /**
     * Verify token hash.
     */
    public static function verify_token_hash($token, $hash) {
        $computed_hash = self::hash_token($token);
        return hash_equals($hash, $computed_hash);
    }

    /**
     * Sanitize platform.
     */
    public static function sanitize_platform($platform) {
        return unh_sanitize_platform($platform);
    }

    /**
     * Sanitize provider.
     */
    public static function sanitize_provider($provider) {
        return unh_sanitize_provider($provider);
    }

    /**
     * Get client IP.
     */
    public static function get_client_ip() {
        return unh_get_client_ip();
    }

    /**
     * Log security event.
     */
    public static function log_security_event($event, $data = []) {
        $log_entry = [
            'timestamp' => unh_current_time(),
            'event' => $event,
            'ip' => self::get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'user_id' => get_current_user_id(),
            'data' => $data,
        ];

        error_log(json_encode($log_entry));
    }
}
