<?php
/**
 * FCM Provider class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Provider_FCM
 *
 * Firebase Cloud Messaging provider implementation.
 */
class UNH_Provider_FCM {

    /**
     * Provider name.
     */
    private $name = 'fcm';

    /**
     * FCM credentials.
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
     * Get FCM credentials.
     */
    private function get_credentials() {
        $encrypted = get_option('unh_fcm_credentials');
        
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
            return new WP_Error('no_credentials', __('FCM credentials not configured', 'universal-notify-hub'));
        }

        if (empty($this->credentials['project_id'])) {
            return new WP_Error('invalid_credentials', __('Invalid FCM credentials: missing project_id', 'universal-notify-hub'));
        }

        if (empty($this->credentials['private_key'])) {
            return new WP_Error('invalid_credentials', __('Invalid FCM credentials: missing private_key', 'universal-notify-hub'));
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

        // Get access token
        $access_token = $this->get_access_token();
        if (is_wp_error($access_token)) {
            return $access_token;
        }

        // Prepare message
        $message = $this->format_message($notification);

        // Send to FCM
        $results = [];
        $success_count = 0;
        $failed_count = 0;

        // Process in batches of 500 (FCM limit)
        $batches = array_chunk($tokens, 500);

        foreach ($batches as $batch) {
            $registration_tokens = [];
            foreach ($batch as $token) {
                $decrypted_token = unh_decrypt($token->token);
                if ($decrypted_token) {
                    $registration_tokens[] = $decrypted_token;
                }
            }

            if (empty($registration_tokens)) {
                continue;
            }

            $message['message']['token'] = $registration_tokens[0]; // Send to first token for now
            
            $endpoint = "https://fcm.googleapis.com/v1/projects/{$this->credentials['project_id']}/messages:send";
            
            $response = wp_remote_post($endpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json',
                ],
                'body' => json_encode($message),
                'timeout' => 30,
            ]);

            if (is_wp_error($response)) {
                $results[] = [
                    'success' => false,
                    'error' => $response->get_error_message(),
                ];
                $failed_count += count($batch);
            } else {
                $body = wp_remote_retrieve_body($response);
                $data = json_decode($body, true);

                if (isset($data['error'])) {
                    $results[] = [
                        'success' => false,
                        'error' => $data['error']['message'] ?? 'Unknown error',
                    ];
                    $failed_count += count($batch);
                } else {
                    $results[] = [
                        'success' => true,
                        'message_id' => $data['name'] ?? null,
                    ];
                    $success_count += count($batch);
                }
            }
        }

        return [
            'success' => $success_count > 0,
            'success_count' => $success_count,
            'failed_count' => $failed_count,
            'results' => $results,
        ];
    }

    /**
     * Get OAuth 2.0 access token for FCM.
     */
    private function get_access_token() {
        $cache_key = 'unh_fcm_access_token';
        $cached = get_transient($cache_key);

        if ($cached) {
            return $cached;
        }

        // Get new access token
        $endpoint = 'https://oauth2.googleapis.com/token';
        
        $jwt = $this->create_jwt();
        if (is_wp_error($jwt)) {
            return $jwt;
        }

        $response = wp_remote_post($endpoint, [
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
            'body' => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]),
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['error'])) {
            return new WP_Error('oauth_error', $data['error_description'] ?? 'OAuth error');
        }

        $access_token = $data['access_token'];
        
        // Cache for 55 minutes (tokens last 1 hour)
        set_transient($cache_key, $access_token, 55 * MINUTE_IN_SECONDS);

        return $access_token;
    }

    /**
     * Create JWT for OAuth 2.0.
     */
    private function create_jwt() {
        if (empty($this->credentials['client_email']) || empty($this->credentials['private_key'])) {
            return new WP_Error('invalid_credentials', __('Missing required credentials for JWT', 'universal-notify-hub'));
        }

        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT',
        ];

        $now = time();
        $payload = [
            'iss' => $this->credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $header_encoded = $this->base64url_encode(json_encode($header));
        $payload_encoded = $this->base64url_encode(json_encode($payload));

        $signature = '';
        openssl_sign(
            $header_encoded . '.' . $payload_encoded,
            $signature,
            $this->credentials['private_key'],
            OPENSSL_ALGO_SHA256
        );

        $signature_encoded = $this->base64url_encode($signature);

        return $header_encoded . '.' . $payload_encoded . '.' . $signature_encoded;
    }

    /**
     * Base64 URL encode.
     */
    private function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Format message for FCM.
     */
    private function format_message($notification) {
        $message = [
            'message' => [
                'notification' => [
                    'title' => $notification['title'],
                    'body' => $notification['message'],
                ],
            ],
        ];

        // Add data payload
        if (!empty($notification['payload'])) {
            $message['message']['data'] = $notification['payload'];
        }

        // Add platform-specific options
        if (isset($notification['platform'])) {
            switch ($notification['platform']) {
                case 'ios':
                    $message['message']['apns'] = [
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                                'badge' => 1,
                            ],
                        ],
                    ];
                    break;
                case 'android':
                    $message['message']['android'] = [
                        'notification' => [
                            'sound' => 'default',
                            'notification_count' => 1,
                        ],
                    ];
                    break;
            }
        }

        return $message;
    }
}
