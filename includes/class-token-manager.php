<?php
/**
 * Token Manager class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Token_Manager
 *
 * Manages device token registration, storage, and retrieval.
 */
class UNH_Token_Manager {

    /**
     * Register a new device token.
     *
     * @param array $data Token data.
     * @return int|WP_Error Token ID or error.
     */
    public function register_token($data) {
        global $wpdb;

        // Validate required fields
        if (empty($data['token'])) {
            return new WP_Error('missing_token', __('Token is required', 'universal-notify-hub'));
        }

        if (empty($data['platform'])) {
            return new WP_Error('missing_platform', __('Platform is required', 'universal-notify-hub'));
        }

        if (empty($data['provider'])) {
            return new WP_Error('missing_provider', __('Provider is required', 'universal-notify-hub'));
        }

        // Sanitize and validate
        $platform = unh_sanitize_platform($data['platform']);
        if (is_wp_error($platform)) {
            return $platform;
        }

        $provider = unh_sanitize_provider($data['provider']);
        if (is_wp_error($provider)) {
            return $provider;
        }

        // Validate token format
        $token = sanitize_text_field($data['token']);
        if (strlen($token) < 10 || strlen($token) > 500) {
            return new WP_Error('invalid_token_length', __('Token length invalid', 'universal-notify-hub'));
        }

        // Check if token already exists
        $token_hash = unh_hash_token($token);
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, user_id, status FROM " . unh_get_tokens_table() . " WHERE token_hash = %s",
            $token_hash
        ));

        if ($existing) {
            // Update existing token
            $user_id = isset($data['user_id']) ? intval($data['user_id']) : get_current_user_id();
            
            if ($existing->status === 'revoked') {
                // Reactivate revoked token
                $wpdb->update(
                    unh_get_tokens_table(),
                    [
                        'status' => 'active',
                        'last_used_at' => unh_current_time(),
                        'updated_at' => unh_current_time(),
                    ],
                    ['id' => $existing->id]
                );
            } else {
                // Just update last used
                $wpdb->update(
                    unh_get_tokens_table(),
                    [
                        'last_used_at' => unh_current_time(),
                        'updated_at' => unh_current_time(),
                    ],
                    ['id' => $existing->id]
                );
            }

            do_action('unh_token_registered', $existing->id, $user_id, $platform);
            return $existing->id;
        }

        // Get user ID
        $user_id = isset($data['user_id']) ? intval($data['user_id']) : get_current_user_id();
        if (!$user_id) {
            $user_id = 0; // Guest user
        }

        // Encrypt token
        $encrypted_token = unh_encrypt($token);

        // Insert new token
        $wpdb->insert(
            unh_get_tokens_table(),
            [
                'user_id' => $user_id,
                'platform' => $platform,
                'provider' => $provider,
                'device_name' => isset($data['device_name']) ? sanitize_text_field($data['device_name']) : null,
                'device_id' => isset($data['device_id']) ? sanitize_text_field($data['device_id']) : null,
                'token' => $encrypted_token,
                'token_hash' => $token_hash,
                'app_version' => isset($data['app_version']) ? sanitize_text_field($data['app_version']) : null,
                'os_version' => isset($data['os_version']) ? sanitize_text_field($data['os_version']) : null,
                'status' => 'active',
                'created_at' => unh_current_time(),
                'updated_at' => unh_current_time(),
            ]
        );

        $token_id = $wpdb->insert_id;

        if ($token_id) {
            do_action('unh_token_registered', $token_id, $user_id, $platform);
            return $token_id;
        }

        return new WP_Error('db_error', __('Failed to register token', 'universal-notify-hub'));
    }

    /**
     * Get token by ID.
     *
     * @param int $token_id Token ID.
     * @return object|null Token object or null.
     */
    public function get_token($token_id) {
        return unh_get_token($token_id);
    }

    /**
     * Get tokens for a user.
     *
     * @param int $user_id User ID.
     * @param array $args Optional arguments (status, platform, provider).
     * @return array Array of token objects.
     */
    public function get_user_tokens($user_id, $args = []) {
        global $wpdb;

        $table = unh_get_tokens_table();
        $where = ["user_id = %d"];
        $params = [$user_id];

        if (!empty($args['status'])) {
            $where[] = "status = %s";
            $params[] = $args['status'];
        }

        if (!empty($args['platform'])) {
            $where[] = "platform = %s";
            $params[] = $args['platform'];
        }

        if (!empty($args['provider'])) {
            $where[] = "provider = %s";
            $params[] = $args['provider'];
        }

        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY last_used_at DESC";

        return $wpdb->get_results($wpdb->prepare($sql, ...$params));
    }

    /**
     * Get all tokens with optional filters.
     *
     * @param array $args Arguments for filtering.
     * @return array Array of token objects.
     */
    public function get_tokens($args = []) {
        global $wpdb;

        $table = unh_get_tokens_table();
        $where = ["1=1"];
        $params = [];

        if (!empty($args['user_id'])) {
            $where[] = "user_id = %d";
            $params[] = intval($args['user_id']);
        }

        if (!empty($args['status'])) {
            $where[] = "status = %s";
            $params[] = $args['status'];
        }

        if (!empty($args['platform'])) {
            $where[] = "platform = %s";
            $params[] = $args['platform'];
        }

        if (!empty($args['provider'])) {
            $where[] = "provider = %s";
            $params[] = $args['provider'];
        }

        // Pagination
        $per_page = isset($args['per_page']) ? intval($args['per_page']) : 20;
        $page = isset($args['page']) ? intval($args['page']) : 1;
        $offset = ($page - 1) * $per_page;

        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;

        return $wpdb->get_results($wpdb->prepare($sql, ...$params));
    }

    /**
     * Revoke a token.
     *
     * @param int $token_id Token ID.
     * @param int $user_id User ID for permission check.
     * @return bool|WP_Error True on success, error on failure.
     */
    public function revoke_token($token_id, $user_id = null) {
        global $wpdb;

        $token = $this->get_token($token_id);
        if (!$token) {
            return new WP_Error('token_not_found', __('Token not found', 'universal-notify-hub'));
        }

        // Check ownership if user_id provided
        if ($user_id !== null && $token->user_id != $user_id) {
            return new WP_Error('permission_denied', __('You do not have permission to revoke this token', 'universal-notify-hub'));
        }

        $result = $wpdb->update(
            unh_get_tokens_table(),
            [
                'status' => 'revoked',
                'updated_at' => unh_current_time(),
            ],
            ['id' => $token_id]
        );

        if ($result !== false) {
            do_action('unh_token_revoked', $token_id, $token->user_id);
            return true;
        }

        return new WP_Error('db_error', __('Failed to revoke token', 'universal-notify-hub'));
    }

    /**
     * Delete a token permanently.
     *
     * @param int $token_id Token ID.
     * @return bool|WP_Error True on success, error on failure.
     */
    public function delete_token($token_id) {
        global $wpdb;

        $result = $wpdb->delete(
            unh_get_tokens_table(),
            ['id' => $token_id]
        );

        if ($result !== false) {
            return true;
        }

        return new WP_Error('db_error', __('Failed to delete token', 'universal-notify-hub'));
    }

    /**
     * Update token metadata.
     *
     * @param int $token_id Token ID.
     * @param array $data Data to update.
     * @return bool|WP_Error True on success, error on failure.
     */
    public function update_token($token_id, $data) {
        global $wpdb;

        $token = $this->get_token($token_id);
        if (!$token) {
            return new WP_Error('token_not_found', __('Token not found', 'universal-notify-hub'));
        }

        $update_data = ['updated_at' => unh_current_time()];

        if (isset($data['device_name'])) {
            $update_data['device_name'] = sanitize_text_field($data['device_name']);
        }

        if (isset($data['app_version'])) {
            $update_data['app_version'] = sanitize_text_field($data['app_version']);
        }

        if (isset($data['os_version'])) {
            $update_data['os_version'] = sanitize_text_field($data['os_version']);
        }

        if (isset($data['status'])) {
            $allowed = ['active', 'inactive', 'revoked'];
            if (in_array($data['status'], $allowed)) {
                $update_data['status'] = $data['status'];
            }
        }

        $result = $wpdb->update(
            unh_get_tokens_table(),
            $update_data,
            ['id' => $token_id]
        );

        if ($result !== false) {
            return true;
        }

        return new WP_Error('db_error', __('Failed to update token', 'universal-notify-hub'));
    }

    /**
     * Get token count by status.
     *
     * @param string $status Status filter.
     * @return int Token count.
     */
    public function get_token_count($status = '') {
        global $wpdb;

        $table = unh_get_tokens_table();
        $sql = "SELECT COUNT(*) FROM {$table}";

        if (!empty($status)) {
            $sql .= $wpdb->prepare(" WHERE status = %s", $status);
        }

        return intval($wpdb->get_var($sql));
    }

    /**
     * Get token statistics.
     *
     * @return array Statistics.
     */
    public function get_statistics() {
        global $wpdb;

        $table = unh_get_tokens_table();

        $stats = [
            'total' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table}")),
            'active' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'active'")),
            'inactive' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'inactive'")),
            'revoked' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'revoked'")),
            'by_platform' => [],
            'by_provider' => [],
        ];

        // By platform
        $platforms = $wpdb->get_results("SELECT platform, COUNT(*) as count FROM {$table} GROUP BY platform");
        foreach ($platforms as $platform) {
            $stats['by_platform'][$platform->platform] = intval($platform->count);
        }

        // By provider
        $providers = $wpdb->get_results("SELECT provider, COUNT(*) as count FROM {$table} GROUP BY provider");
        foreach ($providers as $provider) {
            $stats['by_provider'][$provider->provider] = intval($provider->count);
        }

        return $stats;
    }

    /**
     * Clean up inactive tokens.
     *
     * @param int $days Days of inactivity.
     * @return int Number of tokens cleaned up.
     */
    public function cleanup_inactive_tokens($days = 90) {
        global $wpdb;

        $result = $wpdb->query($wpdb->prepare(
            "UPDATE " . unh_get_tokens_table() . "
            SET status = 'inactive'
            WHERE status = 'active'
            AND (last_used_at IS NULL OR last_used_at < DATE_SUB(NOW(), INTERVAL %d DAY))",
            $days
        ));

        return $result;
    }
}
