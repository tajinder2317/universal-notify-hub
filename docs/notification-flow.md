# Universal Notify Hub - Notification Flow Documentation

## Overview

This document describes the complete notification flow from trigger to delivery, including retry logic, error handling, and queue management.

## Notification Flow Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                     TRIGGER SOURCE                              │
│  (WordPress Hook / REST API / Admin / WooCommerce)             │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   HOOK LISTENER                                 │
│  (unh_send_notification action or custom hook)                  │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                 NOTIFICATION BUILDER                            │
│  - Validate data                                                │
│  - Build notification object                                   │
│  - Determine targets                                           │
│  - Select provider                                             │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   TARGET RESOLUTION                             │
│  - Resolve user_ids to tokens                                  │
│  - Filter by platform/provider                                  │
│  - Validate token status                                        │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    QUEUE ADDITION                                │
│  - Split into batches (100 tokens per batch)                   │
│  - Assign priority                                              │
│  - Insert into wp_unh_notification_queue                       │
│  - Create notification log entry                                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   QUEUE PROCESSING                              │
│  (WP Cron: unh_process_queue - every 5 minutes)                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   BATCH RETRIEVAL                               │
│  - Acquire queue lock                                           │
│  - Fetch pending items (limit 50)                               │
│  - Mark as processing                                           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                  PROVIDER DISPATCH                              │
│  - Initialize provider                                          │
│  - Format notification for provider                            │
│  - Send to provider API                                         │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    ┌─────────┴─────────┐
                    ↓                   ↓
              SUCCESS              FAILURE
                    ↓                   ↓
┌───────────────────────┐   ┌───────────────────────┐
│   UPDATE STATUS       │   │   RETRY LOGIC         │
│   - Mark completed    │   │   - Increment attempt │
│   - Log response      │   │   - Calculate backoff │
│   - Update stats      │   │   - Schedule retry    │
└───────────────────────┘   └───────────────────────┘
                    ↓                   ↓
                    └─────────┬─────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   RELEASE QUEUE LOCK                            │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   WEBHOOK TRIGGER                               │
│  (If configured, send delivery status webhook)                 │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   CLEANUP                                       │
│  - Remove completed items > 7 days old                         │
└─────────────────────────────────────────────────────────────────┘
```

## Detailed Flow Steps

### Step 1: Trigger Sources

#### WordPress Hooks

```php
// Post published
add_action('publish_post', 'unh_on_post_publish', 10, 2);

// User registered
add_action('user_register', 'unh_on_user_register');

// Comment posted
add_action('comment_post', 'unh_on_comment_post');

// WooCommerce order completed
add_action('woocommerce_order_status_completed', 'unh_on_woocommerce_order');
```

#### REST API

```php
// POST /wp-json/unh/v1/send
register_rest_route('unh/v1', '/send', [
    'methods' => 'POST',
    'callback' => 'unh_rest_send_notification'
]);
```

#### Admin Dashboard

```php
// Manual notification send
unh_send_manual_notification($title, $message, $targets);
```

### Step 2: Notification Builder

```php
class Notification_Builder {
    public function build($data) {
        $notification = [
            'title' => sanitize_text_field($data['title']),
            'message' => sanitize_textarea_field($data['message']),
            'payload' => $data['payload'] ?? [],
            'provider' => $data['provider'] ?? 'fcm',
            'priority' => $data['priority'] ?? 'normal',
        ];
        
        return $notification;
    }
}
```

### Step 3: Target Resolution

```php
class Target_Resolver {
    public function resolve($targets) {
        $tokens = [];
        
        // Resolve user_ids to tokens
        if (!empty($targets['user_ids'])) {
            foreach ($targets['user_ids'] as $user_id) {
                $user_tokens = unh_get_user_tokens($user_id);
                $tokens = array_merge($tokens, $user_tokens);
            }
        }
        
        // Direct token_ids
        if (!empty($targets['token_ids'])) {
            foreach ($targets['token_ids'] as $token_id) {
                $token = unh_get_token($token_id);
                if ($token) {
                    $tokens[] = $token;
                }
            }
        }
        
        // Filter by platform
        if (!empty($targets['platforms'])) {
            $tokens = array_filter($tokens, function($token) use ($targets) {
                return in_array($token['platform'], $targets['platforms']);
            });
        }
        
        return $tokens;
    }
}
```

### Step 4: Queue Addition

```php
class Queue_Manager {
    public function add_to_queue($notification, $tokens) {
        global $wpdb;
        
        // Create notification log
        $notification_id = unh_create_notification_log($notification);
        
        // Split into batches of 100
        $batches = array_chunk($tokens, 100);
        
        foreach ($batches as $batch) {
            $queue_id = uniqid('queue_');
            
            foreach ($batch as $token) {
                $wpdb->insert(
                    $wpdb->prefix . 'unh_notification_queue',
                    [
                        'queue_id' => $queue_id,
                        'notification_id' => $notification_id,
                        'token_id' => $token['id'],
                        'provider' => $notification['provider'],
                        'status' => 'pending',
                        'priority' => $this->get_priority($notification['priority']),
                        'payload' => json_encode($notification),
                        'created_at' => current_time('mysql'),
                        'updated_at' => current_time('mysql'),
                    ]
                );
            }
        }
        
        return $queue_id;
    }
}
```

### Step 5: Queue Processing (Cron)

```php
add_action('unh_process_queue', 'unh_process_queue_job');

function unh_process_queue_job() {
    $queue_manager = new Queue_Manager();
    $queue_manager->process();
}

class Queue_Manager {
    public function process() {
        global $wpdb;
        
        // Acquire lock
        $lock_key = 'unh_queue_lock';
        if (get_transient($lock_key)) {
            return; // Already processing
        }
        set_transient($lock_key, true, 300); // 5 minute lock
        
        try {
            // Fetch pending items
            $items = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}unh_notification_queue
                WHERE status = 'pending'
                AND next_attempt_at <= NOW()
                ORDER BY priority ASC, created_at ASC
                LIMIT 50"
            ));
            
            foreach ($items as $item) {
                $this->process_item($item);
            }
            
            // Cleanup old items
            $this->cleanup();
            
        } finally {
            delete_transient($lock_key);
        }
    }
    
    private function process_item($item) {
        global $wpdb;
        
        // Mark as processing
        $wpdb->update(
            $wpdb->prefix . 'unh_notification_queue',
            ['status' => 'processing', 'updated_at' => current_time('mysql')],
            ['id' => $item->id]
        );
        
        // Get provider
        $provider = unh_get_provider($item->provider);
        
        // Get token
        $token = unh_get_token($item->token_id);
        
        // Dispatch
        $result = $provider->send([$token], json_decode($item->payload, true));
        
        if ($result['success']) {
            // Success
            $wpdb->update(
                $wpdb->prefix . 'unh_notification_queue',
                [
                    'status' => 'completed',
                    'response' => json_encode($result['response']),
                    'updated_at' => current_time('mysql'),
                    'completed_at' => current_time('mysql'),
                ],
                ['id' => $item->id]
            );
            
            // Update notification stats
            unh_increment_notification_success($item->notification_id);
            
        } else {
            // Failure - check retry
            if ($item->attempt_count < $item->max_attempts) {
                $backoff = $this->calculate_backoff($item->attempt_count);
                
                $wpdb->update(
                    $wpdb->prefix . 'unh_notification_queue',
                    [
                        'status' => 'pending',
                        'attempt_count' => $item->attempt_count + 1,
                        'next_attempt_at' => date('Y-m-d H:i:s', time() + $backoff),
                        'error_message' => $result['error'],
                        'updated_at' => current_time('mysql'),
                    ],
                    ['id' => $item->id]
                );
            } else {
                // Max attempts reached - dead letter
                $wpdb->update(
                    $wpdb->prefix . 'unh_notification_queue',
                    [
                        'status' => 'dead_letter',
                        'error_message' => $result['error'],
                        'updated_at' => current_time('mysql'),
                        'completed_at' => current_time('mysql'),
                    ],
                    ['id' => $item->id]
                );
                
                // Update notification stats
                unh_increment_notification_failed($item->notification_id);
            }
        }
        
        // Trigger webhook if configured
        unh_trigger_delivery_webhook($item, $result);
    }
    
    private function calculate_backoff($attempt) {
        // Exponential backoff: 5min, 15min, 1hr
        $backoffs = [300, 900, 3600];
        return $backoffs[min($attempt, count($backoffs) - 1)];
    }
    
    private function cleanup() {
        global $wpdb;
        
        // Delete completed items older than 7 days
        $wpdb->query(
            "DELETE FROM {$wpdb->prefix}unh_notification_queue
            WHERE status IN ('completed', 'failed', 'dead_letter')
            AND completed_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
    }
}
```

## Retry Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                   NOTIFICATION SEND                              │
│                   ATTEMPT #1                                    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    FAILURE DETECTED
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   CHECK ATTEMPT COUNT                            │
│                   Current: 1 / Max: 3                           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    CAN RETRY
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   CALCULATE BACKOFF                             │
│                   5 minutes                                     │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   SCHEDULE RETRY                                 │
│                   next_attempt_at = NOW() + 5min                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   NOTIFICATION SEND                              │
│                   ATTEMPT #2                                    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    FAILURE DETECTED
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   CHECK ATTEMPT COUNT                            │
│                   Current: 2 / Max: 3                           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    CAN RETRY
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   CALCULATE BACKOFF                             │
│                   15 minutes                                    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   SCHEDULE RETRY                                 │
│                   next_attempt_at = NOW() + 15min               │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   NOTIFICATION SEND                              │
│                   ATTEMPT #3                                    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    FAILURE DETECTED
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   CHECK ATTEMPT COUNT                            │
│                   Current: 3 / Max: 3                           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
                    MAX ATTEMPTS REACHED
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   MARK AS DEAD LETTER                            │
│                   status = 'dead_letter'                        │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   LOG FAILURE                                    │
│                   Notify admin (optional)                       │
└─────────────────────────────────────────────────────────────────┘
```

## Priority Queue

### Priority Levels

| Priority | Value | Description |
|----------|-------|-------------|
| Critical | 1 | System alerts, security notifications |
| High | 3 | Time-sensitive notifications |
| Normal | 5 | Standard notifications (default) |
| Low | 7 | Marketing, informational |
| Bulk | 10 | Mass notifications, newsletters |

### Priority Processing

```php
private function get_priority($priority_string) {
    $priorities = [
        'critical' => 1,
        'high' => 3,
        'normal' => 5,
        'low' => 7,
        'bulk' => 10,
    ];
    
    return $priorities[$priority_string] ?? 5;
}
```

## Webhook Flow

### Delivery Webhook

```php
function unh_trigger_delivery_webhook($queue_item, $result) {
    $webhook_url = get_option('unh_delivery_webhook_url');
    
    if (empty($webhook_url)) {
        return;
    }
    
    $payload = [
        'event' => $result['success'] ? 'notification_delivered' : 'notification_failed',
        'timestamp' => current_time('mysql'),
        'data' => [
            'queue_id' => $queue_item->queue_id,
            'notification_id' => $queue_item->notification_id,
            'token_id' => $queue_item->token_id,
            'status' => $result['success'] ? 'delivered' : 'failed',
            'provider' => $queue_item->provider,
            'attempt_count' => $queue_item->attempt_count,
        ]
    ];
    
    if ($result['success']) {
        $payload['data']['provider_message_id'] = $result['response']['message_id'] ?? null;
    } else {
        $payload['data']['error'] = $result['error'];
    }
    
    wp_remote_post($webhook_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body' => json_encode($payload),
        'timeout' => 5,
    ]);
}
```

## Error Handling

### Provider Errors

| Error Type | Action |
|------------|--------|
| Invalid Token | Mark token as revoked, don't retry |
| Rate Limit | Exponential backoff |
| Server Error | Retry with backoff |
| Authentication Error | Stop processing, notify admin |
| Timeout | Retry with backoff |

### Error Logging

```php
class Logger {
    public function log_error($context, $message, $data = []) {
        $log_entry = [
            'timestamp' => current_time('mysql'),
            'context' => $context,
            'message' => $message,
            'data' => $data,
        ];
        
        error_log(json_encode($log_entry));
        
        // Also store in database for admin view
        $this->store_error_log($log_entry);
    }
}
```

## Performance Considerations

### Batch Processing

- Process 50 queue items per cron run
- Split large token lists into batches of 100
- Use database transactions for batch operations

### Queue Locking

```php
// Prevent duplicate processing
$lock_key = 'unh_queue_lock';
if (get_transient($lock_key)) {
    return;
}
set_transient($lock_key, true, 300);
```

### Database Optimization

- Use indexed columns for WHERE clauses
- Avoid SELECT * queries
- Use prepared statements
- Implement query caching

## Monitoring

### Health Checks

```php
function unh_queue_health_check() {
    global $wpdb;
    
    $pending = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}unh_notification_queue
        WHERE status = 'pending'"
    );
    
    $processing = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}unh_notification_queue
        WHERE status = 'processing'"
    );
    
    $failed = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}unh_notification_queue
        WHERE status = 'dead_letter'"
    );
    
    return [
        'pending' => $pending,
        'processing' => $processing,
        'failed' => $failed,
        'healthy' => $processing < 100 && $failed < 50,
    ];
}
```

### Statistics

```php
function unh_get_notification_stats($days = 30) {
    global $wpdb;
    
    $stats = $wpdb->get_row($wpdb->prepare(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
            AVG(success_count) as avg_success_rate
        FROM {$wpdb->prefix}unh_notifications
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
        $days
    ));
    
    return $stats;
}
```
