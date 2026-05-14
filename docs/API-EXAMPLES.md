# Universal Notify Hub - API Examples

## REST API Examples

### Authentication Options

This plugin supports two common auth modes depending on the endpoint:

- **Cookie auth (browser / wp-admin session)**: send `X-WP-Nonce` and be logged in.
- **API key auth (server-to-server)**: send `X-UNH-API-Key` (configured in Notify Hub → Settings → API).

Notes:
- Admin-only endpoints (like statistics) require an admin user session (cookie auth), because they check `current_user_can('manage_options')`.

### Register Token

```bash
curl -X POST https://yoursite.com/wp-json/unh/v1/register-token \
  -H "Content-Type: application/json" \
  -H "X-UNH-API-Key: YOUR_API_KEY" \
  -d '{
    "token": "device_push_token_here",
    "platform": "web",
    "provider": "fcm",
    "device_name": "Chrome on Windows",
    "app_version": "1.0.0"
  }'
```

**Response:**
```json
{
  "success": true,
  "data": {
    "token_id": 123,
    "status": "active",
    "registered_at": "2024-01-15T10:30:00Z"
  }
}
```

### Remove Token

```bash
curl -X POST https://yoursite.com/wp-json/unh/v1/remove-token \
  -H "Content-Type: application/json" \
  -H "X-UNH-API-Key: YOUR_API_KEY" \
  -d '{
    "token_id": 123
  }'
```

**Response:**
```json
{
  "success": true,
  "message": "Token removed successfully"
}
```

### Send Notification

```bash
curl -X POST https://yoursite.com/wp-json/unh/v1/send \
  -H "Content-Type: application/json" \
  -H "X-UNH-API-Key: YOUR_API_KEY" \
  -d '{
    "title": "New Order Received",
    "message": "You have received a new order #12345",
    "provider": "fcm",
    "targets": {
      "user_ids": [1, 2, 3]
    },
    "payload": {
      "order_id": 12345,
      "action": "view_order"
    },
    "priority": "high"
  }'
```

**Response:**
```json
{
  "success": true,
  "data": {
    "queue_id": "queue_abc123",
    "notification_id": 456,
    "target_count": 3,
    "estimated_delivery": "2024-01-15T10:35:00Z"
  }
}
```

### Get User Notifications

```bash
curl -X GET "https://yoursite.com/wp-json/unh/v1/user-notifications?page=1&per_page=20" \
  -H "X-UNH-API-Key: YOUR_API_KEY"
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "New Order Received",
      "message": "You have received a new order #12345",
      "provider": "fcm",
      "status": "sent",
      "created_at": "2024-01-15T10:30:00Z",
      "sent_at": "2024-01-15T10:30:05Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "total_pages": 5,
    "total_items": 100,
    "per_page": 20
  }
}
```

### Get Tokens

```bash
curl -X GET "https://yoursite.com/wp-json/unh/v1/tokens?status=active&platform=web" \
  -H "X-UNH-API-Key: YOUR_API_KEY"
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 123,
      "platform": "web",
      "provider": "fcm",
      "device_name": "Chrome on Windows",
      "status": "active",
      "last_used_at": "2024-01-15T10:30:00Z",
      "created_at": "2024-01-01T10:00:00Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "total_pages": 1,
    "total_items": 1,
    "per_page": 20
  }
}
```

### Get Queue Status

```bash
curl -X GET https://yoursite.com/wp-json/unh/v1/queue/queue_abc123 \
  -H "X-UNH-API-Key: YOUR_API_KEY"
```

**Response:**
```json
{
  "success": true,
  "data": {
    "queue_id": "queue_abc123",
    "status": "completed",
    "total_targets": 100,
    "processed": 100,
    "failed": 0,
    "created_at": "2024-01-15T10:30:00Z",
    "updated_at": "2024-01-15T10:35:00Z"
  }
}
```

### Get Statistics

This endpoint is admin-only (requires an admin user session).

```bash
curl -X GET "https://yoursite.com/wp-json/unh/v1/statistics?from_date=2024-01-01&to_date=2024-01-31" \
  -H "X-WP-Nonce: YOUR_NONCE"
```

**Response:**
```json
{
  "success": true,
  "data": {
    "notifications": {
      "total": 1000,
      "sent": 950,
      "failed": 50,
      "success_rate": 95.0
    },
    "tokens": {
      "total": 500,
      "active": 450,
      "inactive": 30,
      "revoked": 20,
      "by_platform": {
        "ios": 200,
        "android": 200,
        "web": 100
      },
      "by_provider": {
        "fcm": 400,
        "onesignal": 100
      }
    }
  }
}
```

## PHP Examples

### Send Notification via PHP

```php
<?php
// Send notification using WordPress HTTP API
$response = wp_remote_post(
    rest_url('unh/v1/send'),
    [
        'headers' => [
            'Content-Type' => 'application/json',
            'X-UNH-API-Key' => get_option('unh_api_key')
        ],
        'body' => json_encode([
            'title' => 'Test Notification',
            'message' => 'Hello from PHP',
            'provider' => 'fcm',
            'targets' => ['user_ids' => [1, 2, 3]],
            'priority' => 'normal'
        ])
    ]
);

$body = wp_remote_retrieve_body($response);
$data = json_decode($body, true);

if ($data['success']) {
    echo 'Notification queued: ' . $data['data']['queue_id'];
} else {
    echo 'Error: ' . $data['message'];
}
```

### Register Token via PHP

```php
<?php
// Register token for a user
$response = wp_remote_post(
    rest_url('unh/v1/register-token'),
    [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'cookies' => wp_get_auth_cookie(), // Use user authentication
        'body' => json_encode([
            'token' => 'device_token_here',
            'platform' => 'ios',
            'provider' => 'fcm',
            'device_name' => 'iPhone 14 Pro'
        ])
    ]
);

$body = wp_remote_retrieve_body($response);
$data = json_decode($body, true);
```

### Trigger Notification via Hook

```php
<?php
// Trigger notification using custom hook
do_action('unh_send_notification', [
    'title' => 'Custom Event',
    'message' => 'Something happened',
    'provider' => 'fcm',
    'targets' => ['user_ids' => [1]],
    'payload' => [
        'event_id' => 123,
        'type' => 'custom'
    ]
]);
```

## JavaScript SDK Examples

### Initialize SDK

```javascript
UNH.init({
    apiUrl: '/wp-json/unh/v1',
    nonce: unhNonce, // WordPress nonce
    debug: true
});
```

### Register Token

```javascript
UNH.registerToken('device_token', 'web', 'fcm', {
    deviceName: navigator.userAgent,
    deviceId: 'web-' + Date.now(),
    appVersion: '1.0.0'
}).then(function(result) {
    console.log('Token registered:', result);
}).catch(function(error) {
    console.error('Error:', error);
});
```

### Remove Token

```javascript
UNH.removeToken(123).then(function(result) {
    console.log('Token removed:', result);
});
```

### Get Tokens

```javascript
UNH.getTokens().then(function(data) {
    console.log('Tokens:', data.data);
});
```

### Get Notifications

```javascript
UNH.getNotifications(1, 20).then(function(data) {
    console.log('Notifications:', data.data);
});
```

## iOS (Swift) Example

```swift
import FirebaseMessaging

func registerPushToken() {
    Messaging.messaging().token { token, error in
        if let error = error {
            print("Error fetching FCM token: \(error)")
            return
        }
        
        if let token = token {
            self.sendTokenToWordPress(token: token)
        }
    }
}

func sendTokenToWordPress(token: String) {
    let url = URL(string: "https://yoursite.com/wp-json/unh/v1/register-token")!
    var request = URLRequest(url: url)
    request.httpMethod = "POST"
    request.setValue("application/json", forHTTPHeaderField: "Content-Type")
    
    let body: [String: Any] = [
        "token": token,
        "platform": "ios",
        "provider": "fcm",
        "device_name": UIDevice.current.name
    ]
    
    request.httpBody = try? JSONSerialization.data(withJSONObject: body)
    
    URLSession.shared.dataTask(with: request) { data, response, error in
        if let error = error {
            print("Error: \(error)")
            return
        }
        
        print("Token registered successfully")
    }.resume()
}
```

## Android (Kotlin) Example

```kotlin
import com.google.firebase.messaging.FirebaseMessaging

fun registerPushToken() {
    FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
        if (!task.isSuccessful) {
            Log.w("UNH", "Fetching FCM registration token failed", task.exception)
            return@addOnCompleteListener
        }

        val token = task.result
        sendTokenToWordPress(token)
    }
}

fun sendTokenToWordPress(token: String) {
    val url = URL("https://yoursite.com/wp-json/unh/v1/register-token")
    
    val client = OkHttpClient()
    val json = JSONObject()
    json.put("token", token)
    json.put("platform", "android")
    json.put("provider", "fcm")
    
    val body = json.toString().toRequestBody("application/json".toMediaType())
    val request = Request.Builder()
        .url(url)
        .post(body)
        .build()

    client.newCall(request).enqueue(object : Callback {
        override fun onFailure(call: Call, e: IOException) {
            Log.e("UNH", "Error: ${e.message}")
        }

        override fun onResponse(call: Call, response: Response) {
            Log.d("UNH", "Token registered successfully")
        }
    })
}
```

## Testing with Postman

### Import Collection

```json
{
  "info": {
    "name": "Universal Notify Hub API",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Register Token",
      "request": {
        "method": "POST",
        "header": [
          {
            "key": "Content-Type",
            "value": "application/json"
          },
          {
            "key": "X-WP-Nonce",
            "value": "{{nonce}}"
          }
        ],
        "body": {
          "mode": "raw",
          "raw": "{\n  \"token\": \"test_token\",\n  \"platform\": \"web\",\n  \"provider\": \"fcm\"\n}"
        },
        "url": {
          "raw": "{{base_url}}/register-token",
          "host": ["{{base_url}}"],
          "path": ["register-token"]
        }
      }
    }
  ],
  "variable": [
    {
      "key": "base_url",
      "value": "https://yoursite.com/wp-json/unh/v1"
    },
    {
      "key": "nonce",
      "value": "YOUR_NONCE"
    }
  ]
}
```

## Error Handling

### Common Errors

| Error Code | Description | Solution |
|------------|-------------|----------|
| `invalid_token` | Token format is invalid | Check token format |
| `token_exists` | Token already registered | Token is already registered |
| `invalid_targets` | No valid targets specified | Check target parameters |
| `provider_error` | Provider API error | Check provider credentials |
| `rate_limit_exceeded` | Rate limit exceeded | Wait and retry |
| `unauthorized` | Authentication failed | Check API key/nonce |
| `forbidden` | Insufficient permissions | Check user capabilities |

### Error Response Format

```json
{
  "success": false,
  "error": "error_code",
  "message": "Human readable error message"
}
```
