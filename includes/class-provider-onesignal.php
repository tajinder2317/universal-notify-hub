<?php
/**
 * OneSignal Provider class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Provider_OneSignal
 *
 * OneSignal provider implementation.
 */
class UNH_Provider_OneSignal {

    /**
     * Provider name.
     */
    private $name = 'onesignal';

    /**
     * OneSignal credentials.
     */
    private $credentials;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->credentials = $this->get_credentials();
    }

    /**
     * Get provider name.
     */
    public function get_name() {
        return $this->name;
    }

    /**
     * Get OneSignal credentials.
     */
    private function get_credentials() {
        $encrypted = get_option('unh_onesignal_credentials');
        
        if (empty($encrypted)) {
            return null;
        }

        $decrypted = unh_decrypt($encrypted);
        return json_decode($decrypted, true);
    }

    /**
     * Validate credentials.
     */
    public function validate_credentials() {
        if (empty($this->credentials)) {
            return new WP_Error('no_credentials', __('OneSignal credentials not configured', 'universal-notify-hub'));
        }

        if (empty($this->credentials['app_id'])) {
            return new WP_Error('invalid_credentials', __('Invalid OneSignal credentials: missing app_id', 'universal-notify-hub'));
        }

        if (empty($this->credentials['api_key'])) {
            return new WP_Error('invalid_credentials', __('Invalid OneSignal credentials: missing api_key', 'universal-notify-hub'));
        }

        return true;
    }

    /**
     * Send notification to tokens.
     *
     * @param array $tokens Array of token objects.
     * @param array $notification Notification data.
     * @return array|WP_Error Result or error.
     */
    public function send($tokens, $notification) {
        $validation = $this->validate_credentials();
        if (is_wp_error($validation)) {
            return $validation;
        }

        if (empty($tokens)) {
            return new WP_Error('no_tokens', __('No tokens provided', 'universal-notify-hub'));
        }

        // Prepare message
        $message = $this->format_message($notification, $tokens);

        // Send to OneSignal
        $endpoint = 'https://onesignal.com/api/v1/notifications';
        
        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'Authorization' => 'Basic ' . $this->credentials['api_key'],
            ],
            'body' => json_encode($message),
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['errors'])) {
            return new WP_Error('onesignal_error', $data['errors'][0] ?? 'OneSignal API error');
        }

        $success_count = $data['recipients'] ?? 0;
        $failed_count = count($tokens) - $success_count;

        return [
            'success' => $success_count > 0,
            'success_count' => $success_count,
            'failed_count' => $failed_count,
            'results' => [
                'id' => $data['id'] ?? null,
                'recipients' => $success_count,
            ],
        ];
    }

    /**
     * Format message for OneSignal.
     */
    private function format_message($notification, $tokens) {
        $message = [
            'app_id' => $this->credentials['app_id'],
            'contents' => [
                'en' => $notification['message'],
            ],
            'headings' => [
                'en' => $notification['title'],
            ],
        ];

        // Add include_player_ids (tokens)
        $player_ids = [];
        foreach ($tokens as $token) {
            $decrypted_token = unh_decrypt($token->token);
            if ($decrypted_token) {
                $player_ids[] = $decrypted_token;
            }
        }

        if (!empty($player_ids)) {
            $message['include_player_ids'] = $player_ids;
        }

        // Add data payload
        if (!empty($notification['payload'])) {
            $message['data'] = $notification['payload'];
        }

        // Add platform-specific options
        if (isset($notification['platform'])) {
            if ($notification['platform'] === 'ios') {
                $message['ios_badgeType'] = 'Increase';
                $message['ios_badgeCount'] = 1;
                $message['ios_sound'] = 'default';
            } elseif ($notification['platform'] === 'android') {
                $message['android_sound'] = 'default';
                $message['android_led_color'] = 'FF0000FF';
            }
        }

        // Add priority
        if (isset($notification['priority'])) {
            switch ($notification['priority']) {
                case 'critical':
                case 'high':
                    $message['chrome_web_notification'] = ['priority' => 2];
                    break;
                case 'low':
                case 'bulk':
                    $message['chrome_web_notification'] = ['priority' => 0];
                    break;
            }
        }

        return $message;
    }
}
