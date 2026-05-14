<?php
/**
 * REST API class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_REST_API
 *
 * Handles REST API endpoints for the plugin.
 */
class UNH_REST_API {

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
     * Register REST API routes.
     */
    public function register_routes() {
        $namespace = 'unh/v1';

        // Register token
        register_rest_route($namespace, '/register-token', [
            'methods' => 'POST',
            'callback' => [$this, 'register_token'],
            'permission_callback' => [$this, 'check_auth'],
        ]);

        // Remove token
        register_rest_route($namespace, '/remove-token', [
            'methods' => 'POST',
            'callback' => [$this, 'remove_token'],
            'permission_callback' => [$this, 'check_auth'],
        ]);

        // Send notification
        register_rest_route($namespace, '/send', [
            'methods' => 'POST',
            'callback' => [$this, 'send_notification'],
            'permission_callback' => [$this, 'check_api_key_auth'],
        ]);

        // User notifications
        register_rest_route($namespace, '/user-notifications', [
            'methods' => 'GET',
            'callback' => [$this, 'get_user_notifications'],
            'permission_callback' => [$this, 'check_auth'],
        ]);

        // Get tokens
        register_rest_route($namespace, '/tokens', [
            'methods' => 'GET',
            'callback' => [$this, 'get_tokens'],
            'permission_callback' => [$this, 'check_auth'],
        ]);

        // Queue status
        register_rest_route($namespace, '/queue/(?P<queue_id>[a-zA-Z0-9_-]+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_queue_status'],
            'permission_callback' => [$this, 'check_api_key_auth'],
        ]);

        // Statistics (admin only)
        register_rest_route($namespace, '/statistics', [
            'methods' => 'GET',
            'callback' => [$this, 'get_statistics'],
            'permission_callback' => [$this, 'check_admin_auth'],
        ]);

        // Test notification (admin only)
        register_rest_route($namespace, '/test-notification', [
            'methods' => 'POST',
            'callback' => [$this, 'test_notification'],
            'permission_callback' => [$this, 'check_admin_auth'],
        ]);
    }

    /**
     * Check authentication (cookie or API key).
     */
    public function check_auth($request) {
        // Check API key first
        $api_key = $request->get_header('X-UNH-API-Key');
        if ($api_key) {
            return $this->validate_api_key($api_key);
        }

        // Fall back to cookie auth
        return is_user_logged_in();
    }

    /**
     * Check API key authentication.
     */
    public function check_api_key_auth($request) {
        $api_key = $request->get_header('X-UNH-API-Key');
        
        if (empty($api_key)) {
            return new WP_Error('no_api_key', __('API key required', 'universal-notify-hub'), ['status' => 401]);
        }

        return $this->validate_api_key($api_key);
    }

    /**
     * Check admin authentication.
     */
    public function check_admin_auth($request) {
        if (!current_user_can('manage_options')) {
            return new WP_Error('forbidden', __('Insufficient permissions', 'universal-notify-hub'), ['status' => 403]);
        }
        return true;
    }

    /**
     * Validate API key.
     */
    private function validate_api_key($api_key) {
        $stored_key = get_option('unh_api_key');
        
        if (!hash_equals($stored_key, $api_key)) {
            return new WP_Error('invalid_api_key', __('Invalid API key', 'universal-notify-hub'), ['status' => 401]);
        }

        $status = get_option('unh_api_key_status', 'active');
        if ($status !== 'active') {
            return new WP_Error('api_key_inactive', __('API key is inactive', 'universal-notify-hub'), ['status' => 401]);
        }

        // Check rate limit
        $user_id = get_option('unh_api_user_id', 1);
        $settings = get_option('unh_security', []);
        $limit = $settings['api_rate_limit_api_key'] ?? 5000;
        
        if (!unh_check_rate_limit('api_key_' . $user_id, $limit, 3600)) {
            return new WP_Error('rate_limit_exceeded', __('Rate limit exceeded', 'universal-notify-hub'), ['status' => 429]);
        }

        return true;
    }

    /**
     * Register token endpoint.
     */
    public function register_token($request) {
        $data = $request->get_json_params();

        $token_manager = new UNH_Token_Manager();
        $result = $token_manager->register_token($data);

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success' => true,
            'data' => [
                'token_id' => $result,
                'status' => 'active',
                'registered_at' => unh_current_time(),
            ],
        ]);
    }

    /**
     * Remove token endpoint.
     */
    public function remove_token($request) {
        $data = $request->get_json_params();
        $token_id = isset($data['token_id']) ? intval($data['token_id']) : 0;

        if (!$token_id) {
            return new WP_Error('missing_token_id', __('Token ID is required', 'universal-notify-hub'), ['status' => 400]);
        }

        $token_manager = new UNH_Token_Manager();
        $user_id = get_current_user_id();
        $result = $token_manager->revoke_token($token_id, $user_id);

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success' => true,
            'message' => __('Token removed successfully', 'universal-notify-hub'),
        ]);
    }

    /**
     * Send notification endpoint.
     */
    public function send_notification($request) {
        $data = $request->get_json_params();

        // Validate required fields
        if (empty($data['title'])) {
            return new WP_Error('missing_title', __('Title is required', 'universal-notify-hub'), ['status' => 400]);
        }

        if (empty($data['message'])) {
            return new WP_Error('missing_message', __('Message is required', 'universal-notify-hub'), ['status' => 400]);
        }

        if (empty($data['provider'])) {
            return new WP_Error('missing_provider', __('Provider is required', 'universal-notify-hub'), ['status' => 400]);
        }

        // Validate provider
        $provider = unh_sanitize_provider($data['provider']);
        if (is_wp_error($provider)) {
            return $provider;
        }

        // Validate targets
        if (empty($data['targets'])) {
            return new WP_Error('missing_targets', __('Targets are required', 'universal-notify-hub'), ['status' => 400]);
        }

        // Sanitize notification data
        $notification = [
            'title' => sanitize_text_field($data['title']),
            'message' => sanitize_textarea_field($data['message']),
            'provider' => $provider,
            'targets' => $data['targets'],
            'payload' => isset($data['payload']) ? $data['payload'] : [],
            'priority' => isset($data['priority']) ? $data['priority'] : 'normal',
        ];

        // Dispatch notification
        $dispatcher = new UNH_Notification_Dispatcher();
        $result = $dispatcher->dispatch($notification);

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success' => true,
            'data' => $result,
        ], 202);
    }

    /**
     * Get user notifications endpoint.
     */
    public function get_user_notifications($request) {
        $user_id = get_current_user_id();
        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 20;
        $status = $request->get_param('status') ?: 'all';

        global $wpdb;

        $table = unh_get_notifications_table();
        $where = ["created_by = %d"];
        $params = [$user_id];

        if ($status !== 'all') {
            $where[] = "status = %s";
            $params[] = $status;
        }

        $offset = ($page - 1) * $per_page;

        // Get total count
        $count_sql = "SELECT COUNT(*) FROM {$table} WHERE " . implode(' AND ', $where);
        $total = intval($wpdb->get_var($wpdb->prepare($count_sql, ...$params)));

        // Get notifications
        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;

        $notifications = $wpdb->get_results($wpdb->prepare($sql, ...$params));

        return rest_ensure_response([
            'success' => true,
            'data' => $notifications,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $per_page),
                'total_items' => $total,
                'per_page' => $per_page,
            ],
        ]);
    }

    /**
     * Get tokens endpoint.
     */
    public function get_tokens($request) {
        $user_id = $request->get_param('user_id');
        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 20;
        $status = $request->get_param('status') ?: '';
        $platform = $request->get_param('platform') ?: '';

        // Check permissions
        if ($user_id && !current_user_can('manage_options')) {
            // Non-admin can only view their own tokens
            $user_id = get_current_user_id();
        } elseif (!$user_id) {
            $user_id = get_current_user_id();
        }

        $token_manager = new UNH_Token_Manager();
        $tokens = $token_manager->get_tokens([
            'user_id' => $user_id,
            'status' => $status,
            'platform' => $platform,
            'page' => $page,
            'per_page' => $per_page,
        ]);

        // Get total count
        $total = $token_manager->get_token_count($status);

        return rest_ensure_response([
            'success' => true,
            'data' => $tokens,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $per_page),
                'total_items' => $total,
                'per_page' => $per_page,
            ],
        ]);
    }

    /**
     * Get queue status endpoint.
     */
    public function get_queue_status($request) {
        $queue_id = $request->get_param('queue_id');

        global $wpdb;

        $table = unh_get_queue_table();
        $queue_items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE queue_id = %s",
            $queue_id
        ));

        if (empty($queue_items)) {
            return new WP_Error('queue_not_found', __('Queue not found', 'universal-notify-hub'), ['status' => 404]);
        }

        $total = count($queue_items);
        $processed = 0;
        $failed = 0;
        $status = 'pending';

        foreach ($queue_items as $item) {
            if ($item->status === 'completed') {
                $processed++;
            } elseif ($item->status === 'failed' || $item->status === 'dead_letter') {
                $failed++;
            }
        }

        if ($processed === $total) {
            $status = 'completed';
        } elseif ($processed + $failed === $total) {
            $status = 'failed';
        } elseif ($processed > 0) {
            $status = 'processing';
        }

        return rest_ensure_response([
            'success' => true,
            'data' => [
                'queue_id' => $queue_id,
                'status' => $status,
                'total_targets' => $total,
                'processed' => $processed,
                'failed' => $failed,
                'created_at' => $queue_items[0]->created_at,
                'updated_at' => $queue_items[0]->updated_at,
            ],
        ]);
    }

    /**
     * Get statistics endpoint (admin only).
     */
    public function get_statistics($request) {
        $from_date = $request->get_param('from_date');
        $to_date = $request->get_param('to_date');
        $provider = $request->get_param('provider');

        global $wpdb;

        $table = unh_get_notifications_table();
        $where = ["1=1"];
        $params = [];

        if ($from_date) {
            $where[] = "created_at >= %s";
            $params[] = $from_date;
        }

        if ($to_date) {
            $where[] = "created_at <= %s";
            $params[] = $to_date;
        }

        if ($provider) {
            $where[] = "provider = %s";
            $params[] = $provider;
        }

        $sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
        FROM {$table} WHERE " . implode(' AND ', $where);

        $stats = $wpdb->get_row($wpdb->prepare($sql, ...$params));

        $token_manager = new UNH_Token_Manager();
        $token_stats = $token_manager->get_statistics();

        return rest_ensure_response([
            'success' => true,
            'data' => [
                'notifications' => [
                    'total' => intval($stats->total),
                    'sent' => intval($stats->sent),
                    'failed' => intval($stats->failed),
                    'success_rate' => $stats->total > 0 ? round(($stats->sent / $stats->total) * 100, 2) : 0,
                ],
                'tokens' => $token_stats,
            ],
        ]);
    }

    /**
     * Test notification endpoint (admin only).
     */
    public function test_notification($request) {
        $data = $request->get_json_params();
        $provider = isset($data['provider']) ? $data['provider'] : 'fcm';
        $token_id = isset($data['token_id']) ? intval($data['token_id']) : 0;

        if (!$token_id) {
            return new WP_Error('missing_token_id', __('Token ID is required', 'universal-notify-hub'), ['status' => 400]);
        }

        $token = unh_get_token($token_id);
        if (!$token) {
            return new WP_Error('token_not_found', __('Token not found', 'universal-notify-hub'), ['status' => 404]);
        }

        $notification = [
            'title' => 'Test Notification',
            'message' => 'This is a test notification from Universal Notify Hub',
            'provider' => $provider,
            'targets' => ['token_ids' => [$token_id]],
        ];

        $provider_instance = unh_get_provider($provider);
        if (is_wp_error($provider_instance)) {
            return $provider_instance;
        }

        $result = $provider_instance->send([$token], $notification);

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success' => true,
            'data' => [
                'message' => __('Test notification sent', 'universal-notify-hub'),
                'provider_response' => $result,
            ],
        ]);
    }
}
