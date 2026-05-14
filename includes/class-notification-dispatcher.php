<?php
/**
 * Notification Dispatcher class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Notification_Dispatcher
 *
 * Handles notification dispatching and queue management.
 */
class UNH_Notification_Dispatcher {

    /**
     * Dispatch a notification.
     *
     * @param array $notification Notification data.
     * @return array|WP_Error Result or error.
     */
    public function dispatch($notification) {
        // Resolve targets
        $tokens = $this->resolve_targets($notification['targets']);
        
        if (empty($tokens)) {
            return new WP_Error('no_valid_targets', __('No valid targets found', 'universal-notify-hub'));
        }

        // Create notification log
        $notification_id = unh_create_notification_log($notification);
        
        // Update target count
        global $wpdb;
        $wpdb->update(
            unh_get_notifications_table(),
            ['target_count' => count($tokens)],
            ['id' => $notification_id]
        );

        // Add to queue
        $queue_id = $this->add_to_queue($notification_id, $notification, $tokens);

        do_action('unh_notification_queued', $notification_id, $queue_id, count($tokens));

        return [
            'queue_id' => $queue_id,
            'notification_id' => $notification_id,
            'target_count' => count($tokens),
            'estimated_delivery' => date('Y-m-d H:i:s', time() + 300), // 5 minutes
        ];
    }

    /**
     * Resolve targets to tokens.
     */
    private function resolve_targets($targets) {
        $tokens = [];
        $token_manager = new UNH_Token_Manager();

        // Resolve by user IDs
        if (!empty($targets['user_ids'])) {
            foreach ($targets['user_ids'] as $user_id) {
                $user_tokens = $token_manager->get_user_tokens($user_id, ['status' => 'active']);
                $tokens = array_merge($tokens, $user_tokens);
            }
        }

        // Resolve by token IDs
        if (!empty($targets['token_ids'])) {
            foreach ($targets['token_ids'] as $token_id) {
                $token = $token_manager->get_token($token_id);
                if ($token && $token->status === 'active') {
                    $tokens[] = $token;
                }
            }
        }

        // Filter by platform
        if (!empty($targets['platforms'])) {
            $tokens = array_filter($tokens, function($token) use ($targets) {
                return in_array($token->platform, $targets['platforms']);
            });
        }

        // Filter by provider
        if (!empty($targets['providers'])) {
            $tokens = array_filter($tokens, function($token) use ($targets) {
                return in_array($token->provider, $targets['providers']);
            });
        }

        // Remove duplicates
        $unique_tokens = [];
        $seen_ids = [];
        foreach ($tokens as $token) {
            if (!in_array($token->id, $seen_ids)) {
                $unique_tokens[] = $token;
                $seen_ids[] = $token->id;
            }
        }

        return $unique_tokens;
    }

    /**
     * Add notification to queue.
     */
    private function add_to_queue($notification_id, $notification, $tokens) {
        global $wpdb;

        $settings = get_option('unh_settings', []);
        $batch_size = $settings['batch_size'] ?? 100;

        // Split into batches
        $batches = array_chunk($tokens, $batch_size);
        $queue_id = uniqid('queue_', true);

        foreach ($batches as $batch) {
            foreach ($batch as $token) {
                $wpdb->insert(
                    unh_get_queue_table(),
                    [
                        'queue_id' => $queue_id,
                        'notification_id' => $notification_id,
                        'token_id' => $token->id,
                        'provider' => $notification['provider'],
                        'status' => 'pending',
                        'priority' => unh_get_priority_value($notification['priority'] ?? 'normal'),
                        'payload' => json_encode($notification),
                        'created_at' => unh_current_time(),
                        'updated_at' => unh_current_time(),
                    ]
                );
            }
        }

        return $queue_id;
    }

    /**
     * Process queue items.
     */
    public function process_queue() {
        global $wpdb;

        $lock_key = 'unh_queue_lock';
        if (get_transient($lock_key)) {
            return; // Already processing
        }
        set_transient($lock_key, true, 300); // 5 minute lock

        try {
            do_action('unh_queue_processing_start', 50);

            // Fetch pending items
            $items = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM " . unh_get_queue_table() . "
                WHERE status = 'pending'
                AND next_attempt_at <= NOW()
                ORDER BY priority ASC, created_at ASC
                LIMIT %d",
                50
            ));

            $processed_count = 0;
            $success_count = 0;
            $failed_count = 0;

            foreach ($items as $item) {
                $result = $this->process_queue_item($item);
                $processed_count++;

                if ($result) {
                    $success_count++;
                } else {
                    $failed_count++;
                }
            }

            // Cleanup old items
            $this->cleanup_queue();

            do_action('unh_queue_processing_complete', $processed_count, $success_count, $failed_count);

        } finally {
            delete_transient($lock_key);
        }
    }

    /**
     * Process a single queue item.
     */
    private function process_queue_item($item) {
        global $wpdb;

        // Mark as processing
        $wpdb->update(
            unh_get_queue_table(),
            ['status' => 'processing', 'updated_at' => unh_current_time()],
            ['id' => $item->id]
        );

        // Get provider
        $provider = unh_get_provider($item->provider);
        if (is_wp_error($provider)) {
            $this->mark_item_failed($item->id, $provider->get_error_message());
            return false;
        }

        // Get token
        $token = unh_get_token($item->token_id);
        if (!$token) {
            $this->mark_item_failed($item->id, 'Token not found');
            return false;
        }

        // Get notification data
        $notification = json_decode($item->payload, true);

        // Dispatch
        $result = $provider->send([$token], $notification);

        if (is_wp_error($result)) {
            // Handle failure with retry
            $this->handle_failure($item, $result->get_error_message());
            return false;
        }

        if ($result['success']) {
            // Success
            $wpdb->update(
                unh_get_queue_table(),
                [
                    'status' => 'completed',
                    'response' => json_encode($result),
                    'updated_at' => unh_current_time(),
                    'completed_at' => unh_current_time(),
                ],
                ['id' => $item->id]
            );

            unh_increment_notification_success($item->notification_id);
            return true;
        } else {
            // Partial or complete failure
            $this->handle_failure($item, 'Provider returned failure');
            return false;
        }
    }

    /**
     * Handle queue item failure with retry logic.
     */
    private function handle_failure($item, $error_message) {
        global $wpdb;

        $settings = get_option('unh_settings', []);
        $max_attempts = $settings['retry_attempts'] ?? 3;

        if ($item->attempt_count < $max_attempts) {
            // Retry with backoff
            $backoff = $this->calculate_backoff($item->attempt_count);
            
            $wpdb->update(
                unh_get_queue_table(),
                [
                    'status' => 'pending',
                    'attempt_count' => $item->attempt_count + 1,
                    'next_attempt_at' => date('Y-m-d H:i:s', time() + $backoff),
                    'error_message' => $error_message,
                    'updated_at' => unh_current_time(),
                ],
                ['id' => $item->id]
            );
        } else {
            // Max attempts reached - dead letter
            $this->mark_item_failed($item->id, $error_message);
        }
    }

    /**
     * Mark queue item as failed.
     */
    private function mark_item_failed($item_id, $error_message) {
        global $wpdb;

        $item = $wpdb->get_row($wpdb->prepare(
            "SELECT notification_id FROM " . unh_get_queue_table() . " WHERE id = %d",
            $item_id
        ));

        $wpdb->update(
            unh_get_queue_table(),
            [
                'status' => 'dead_letter',
                'error_message' => $error_message,
                'updated_at' => unh_current_time(),
                'completed_at' => unh_current_time(),
            ],
            ['id' => $item_id]
        );

        if ($item) {
            unh_increment_notification_failed($item->notification_id);
        }
    }

    /**
     * Calculate retry backoff time.
     */
    private function calculate_backoff($attempt) {
        $backoffs = apply_filters('unh_retry_backoff_times', [300, 900, 3600]); // 5min, 15min, 1hr
        return $backoffs[min($attempt, count($backoffs) - 1)];
    }

    /**
     * Cleanup old queue items.
     */
    private function cleanup_queue() {
        global $wpdb;

        // Delete completed items older than 7 days
        $wpdb->query(
            "DELETE FROM " . unh_get_queue_table() . "
            WHERE status IN ('completed', 'failed', 'dead_letter')
            AND completed_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
    }

    /**
     * Get queue statistics.
     */
    public function get_queue_stats() {
        global $wpdb;

        $table = unh_get_queue_table();

        $stats = [
            'pending' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'pending'")),
            'processing' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'processing'")),
            'completed' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'completed'")),
            'failed' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'failed'")),
            'dead_letter' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'dead_letter'")),
        ];

        $stats['total'] = array_sum($stats);

        return $stats;
    }
}
