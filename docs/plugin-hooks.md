# Universal Notify Hub - Plugin Hooks Documentation

## Overview

Universal Notify Hub provides various WordPress hooks and filters to extend functionality and integrate with other plugins.

## Actions

### unh_send_notification

Trigger a notification programmatically.

**Parameters**
- `$notification` (array): Notification data
  - `title` (string): Notification title
  - `message` (string): Notification message
  - `provider` (string): Provider name (fcm, onesignal)
  - `targets` (array): Target specification
  - `payload` (array): Additional data

**Example**
```php
do_action('unh_send_notification', [
    'title' => 'New Order',
    'message' => 'You have a new order',
    'provider' => 'fcm',
    'targets' => ['user_ids' => [1, 2, 3]],
    'payload' => ['order_id' => 123]
]);
```

---

### unh_token_registered

Fired after a token is successfully registered.

**Parameters**
- `$token_id` (int): The ID of the registered token
- `$user_id` (int): The user ID who owns the token
- `$platform` (string): The platform (ios, android, web, desktop)

**Example**
```php
add_action('unh_token_registered', function($token_id, $user_id, $platform) {
    error_log("Token {$token_id} registered for user {$user_id} on {$platform}");
}, 10, 3);
```

---

### unh_token_revoked

Fired after a token is revoked.

**Parameters**
- `$token_id` (int): The ID of the revoked token
- `$user_id` (int): The user ID who owned the token

**Example**
```php
add_action('unh_token_revoked', function($token_id, $user_id) {
    // Sync with external system
    unh_sync_token_revocation($token_id);
}, 10, 2);
```

---

### unh_notification_sent

Fired after a notification is successfully sent.

**Parameters**
- `$notification_id` (int): The notification ID
- `$queue_id` (string): The queue ID
- `$target_count` (int): Number of targets
- `$success_count` (int): Number of successful deliveries

**Example**
```php
add_action('unh_notification_sent', function($notification_id, $queue_id, $target_count, $success_count) {
    // Track analytics
    unh_track_notification_sent($notification_id, $success_count);
}, 10, 4);
```

---

### unh_notification_failed

Fired when a notification fails to send.

**Parameters**
- `$notification_id` (int): The notification ID
- `$queue_id` (string): The queue ID
- `$error_message` (string): Error message

**Example**
```php
add_action('unh_notification_failed', function($notification_id, $queue_id, $error_message) {
    // Alert admin
    wp_mail(get_option('admin_email'), 'Notification Failed', $error_message);
}, 10, 3);
```

---

### unh_notification_queued

Fired when a notification is added to the queue.

**Parameters**
- `$notification_id` (int): The notification ID
- `$queue_id` (string): The queue ID
- `$target_count` (int): Number of targets

**Example**
```php
add_action('unh_notification_queued', function($notification_id, $queue_id, $target_count) {
    // Log queue addition
    unh_log_queue_addition($notification_id, $target_count);
}, 10, 3);
```

---

### unh_queue_processing_start

Fired when queue processing begins.

**Parameters**
- `$batch_size` (int): Number of items being processed

**Example**
```php
add_action('unh_queue_processing_start', function($batch_size) {
    error_log("Queue processing started with {$batch_size} items");
});
```

---

### unh_queue_processing_complete

Fired when queue processing completes.

**Parameters**
- `$processed_count` (int): Number of items processed
- `$success_count` (int): Number of successful deliveries
- `$failed_count` (int): Number of failed deliveries

**Example**
```php
add_action('unh_queue_processing_complete', function($processed_count, $success_count, $failed_count) {
    error_log("Queue processing complete: {$success_count}/{$processed_count} successful");
}, 10, 3);
```

---

### unh_provider_credentials_updated

Fired when provider credentials are updated.

**Parameters**
- `$provider` (string): Provider name
- `$user_id` (int): User ID who made the change

**Example**
```php
add_action('unh_provider_credentials_updated', function($provider, $user_id) {
    // Validate credentials
    unh_validate_provider_credentials($provider);
}, 10, 2);
```

---

## Filters

### unh_notification_targets

Filter the target tokens before sending a notification.

**Parameters**
- `$tokens` (array): Array of token objects
- `$notification` (array): Notification data

**Example**
```php
add_filter('unh_notification_targets', function($tokens, $notification) {
    // Filter out inactive tokens
    return array_filter($tokens, function($token) {
        return $token['status'] === 'active';
    });
}, 10, 2);
```

---

### unh_notification_payload

Filter the notification payload before sending.

**Parameters**
- `$payload` (array): Notification payload
- `$notification` (array): Notification data
- `$provider` (string): Provider name

**Example**
```php
add_filter('unh_notification_payload', function($payload, $notification, $provider) {
    // Add custom data
    $payload['custom_field'] = 'custom_value';
    $payload['timestamp'] = time();
    return $payload;
}, 10, 3);
```

---

### unh_provider_message_format

Filter the message format for a specific provider.

**Parameters**
- `$formatted_message` (array): Provider-specific message format
- `$notification` (array): Original notification data
- `$provider` (string): Provider name

**Example**
```php
add_filter('unh_provider_message_format', function($formatted_message, $notification, $provider) {
    if ($provider === 'fcm') {
        $formatted_message['notification']['icon'] = get_site_icon_url();
    }
    return $formatted_message;
}, 10, 3);
```

---

### unh_token_validation_rules

Filter the token validation rules.

**Parameters**
- `$rules` (array): Validation rules
- `$platform` (string): Platform being validated

**Example**
```php
add_filter('unh_token_validation_rules', function($rules, $platform) {
    if ($platform === 'ios') {
        $rules['min_length'] = 32;
        $rules['max_length'] = 256;
    }
    return $rules;
}, 10, 2);
```

---

### unh_queue_batch_size

Filter the queue processing batch size.

**Parameters**
- `$batch_size` (int): Default batch size (50)

**Example**
```php
add_filter('unh_queue_batch_size', function($batch_size) {
    return 100; // Process 100 items per batch
});
```

---

### unh_retry_backoff_times

Filter the retry backoff times.

**Parameters**
- `$backoffs` (array): Array of backoff times in seconds

**Example**
```php
add_filter('unh_retry_backoff_times', function($backoffs) {
    return [60, 300, 900]; // 1min, 5min, 15min
});
```

---

### unh_max_retry_attempts

Filter the maximum retry attempts.

**Parameters**
- `$max_attempts` (int): Default max attempts (3)

**Example**
```php
add_filter('unh_max_retry_attempts', function($max_attempts) {
    return 5; // Allow 5 retry attempts
});
```

---

### unh_notification_title

Filter the notification title before sending.

**Parameters**
- `$title` (string): Notification title
- `$notification` (array): Full notification data

**Example**
```php
add_filter('unh_notification_title', function($title, $notification) {
    return '[' . get_bloginfo('name') . '] ' . $title;
}, 10, 2);
```

---

### unh_notification_message

Filter the notification message before sending.

**Parameters**
- `$message` (string): Notification message
- `$notification` (array): Full notification data

**Example**
```php
add_filter('unh_notification_message', function($message, $notification) {
    // Append site URL
    return $message . "\n\n" . get_site_url();
}, 10, 2);
```

---

### unh_api_rate_limits

Filter the API rate limits.

**Parameters**
- `$limits` (array): Rate limit configuration
  - `authenticated` (int): Limit for authenticated users
  - `api_key` (int): Limit for API key auth
  - `unauthenticated` (int): Limit for unauthenticated requests

**Example**
```php
add_filter('unh_api_rate_limits', function($limits) {
    $limits['api_key'] = 10000; // Increase API key limit
    return $limits;
});
```

---

### unh_token_cleanup_days

Filter the number of days before inactive tokens are cleaned up.

**Parameters**
- `$days` (int): Default days (90)

**Example**
```php
add_filter('unh_token_cleanup_days', function($days) {
    return 180; // Clean up after 180 days
});
```

---

### unh_notification_log_retention_days

Filter the notification log retention period.

**Parameters**
- `$days` (int): Default days (365)

**Example**
```php
add_filter('unh_notification_log_retention_days', function($days) {
    return 730; // Keep logs for 2 years
});
```

---

## WordPress Hook Integrations

### Post Publish

```php
add_action('publish_post', 'unh_on_post_publish', 10, 2);

function unh_on_post_publish($ID, $post) {
    do_action('unh_send_notification', [
        'title' => 'New Post Published',
        'message' => $post->post_title,
        'provider' => 'fcm',
        'targets' => ['all' => false], // Configure targets
        'payload' => [
            'post_id' => $ID,
            'url' => get_permalink($ID),
        ]
    ]);
}
```

### User Registration

```php
add_action('user_register', 'unh_on_user_register');

function unh_on_user_register($user_id) {
    $user = get_userdata($user_id);
    
    do_action('unh_send_notification', [
        'title' => 'New User Registered',
        'message' => "Welcome {$user->user_login}!",
        'provider' => 'fcm',
        'targets' => ['user_ids' => [$user_id]],
    ]);
}
```

### Comment Post

```php
add_action('comment_post', 'unh_on_comment_post', 10, 2);

function unh_on_comment_post($comment_id, $comment_approved) {
    if ($comment_approved === '1') {
        $comment = get_comment($comment_id);
        $post = get_post($comment->comment_post_ID);
        
        do_action('unh_send_notification', [
            'title' => 'New Comment',
            'message' => substr($comment->comment_content, 0, 100),
            'provider' => 'fcm',
            'targets' => ['user_ids' => [$post->post_author]],
            'payload' => [
                'comment_id' => $comment_id,
                'post_id' => $comment->comment_post_ID,
            ]
        ]);
    }
}
```

### WooCommerce Order Completed

```php
add_action('woocommerce_order_status_completed', 'unh_on_woocommerce_order');

function unh_on_woocommerce_order($order_id) {
    $order = wc_get_order($order_id);
    $user_id = $order->get_user_id();
    
    do_action('unh_send_notification', [
        'title' => 'Order Completed',
        'message' => "Order #{$order_id} has been completed",
        'provider' => 'fcm',
        'targets' => ['user_ids' => [$user_id]],
        'payload' => [
            'order_id' => $order_id,
            'total' => $order->get_total(),
        ]
    ]);
}
```

### WooCommerce Order Status Changed

```php
add_action('woocommerce_order_status_changed', 'unh_on_order_status_changed', 10, 3);

function unh_on_order_status_changed($order_id, $from_status, $to_status) {
    $order = wc_get_order($order_id);
    $user_id = $order->get_user_id();
    
    do_action('unh_send_notification', [
        'title' => 'Order Status Updated',
        'message' => "Order #{$order_id} status: {$to_status}",
        'provider' => 'fcm',
        'targets' => ['user_ids' => [$user_id]],
        'payload' => [
            'order_id' => $order_id,
            'from_status' => $from_status,
            'to_status' => $to_status,
        ]
    ]);
}
```

## Custom Hook Examples

### Custom Notification Trigger

```php
// Trigger custom notification
function unh_send_custom_notification($event, $data) {
    do_action('unh_send_notification', [
        'title' => $data['title'],
        'message' => $data['message'],
        'provider' => $data['provider'] ?? 'fcm',
        'targets' => $data['targets'],
        'payload' => $data['payload'] ?? [],
    ]);
}

// Usage
unh_send_custom_notification('custom_event', [
    'title' => 'Custom Event',
    'message' => 'Something happened',
    'targets' => ['user_ids' => [1, 2, 3]],
]);
```

### Conditional Notification Sending

```php
add_filter('unh_notification_targets', function($tokens, $notification) {
    // Only send to users who have opted in
    $opted_in_users = get_option('unh_opted_in_users', []);
    
    return array_filter($tokens, function($token) use ($opted_in_users) {
        return in_array($token['user_id'], $opted_in_users);
    });
}, 10, 2);
```

### Provider-Specific Customization

```php
add_filter('unh_provider_message_format', function($formatted_message, $notification, $provider) {
    switch ($provider) {
        case 'fcm':
            $formatted_message['notification']['sound'] = 'default';
            $formatted_message['notification']['badge'] = '1';
            break;
            
        case 'onesignal':
            $formatted_message['include_player_ids'] = $formatted_message['tokens'];
            unset($formatted_message['tokens']);
            break;
    }
    
    return $formatted_message;
}, 10, 3);
```

## Hook Priority Guide

| Hook | Recommended Priority | Notes |
|------|---------------------|-------|
| `unh_send_notification` | 10 | Default |
| `unh_token_registered` | 10 | Default |
| `unh_notification_sent` | 10 | Default |
| `unh_notification_targets` | 10 | Default |
| `unh_notification_payload` | 10 | Default |
| `unh_provider_message_format` | 10 | Default |

Higher priority (lower number) runs earlier, lower priority (higher number) runs later.

## Best Practices

1. **Always check for plugin existence** before using hooks
2. **Use appropriate priority** to control execution order
3. **Accept all parameters** even if not used, for future compatibility
4. **Return values** for filters, don't echo
5. **Keep hook callbacks lightweight** to avoid performance issues
6. **Remove hooks** when no longer needed using `remove_action`/`remove_filter`
