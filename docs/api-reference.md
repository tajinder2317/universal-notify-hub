# Universal Notify Hub - API Reference

## Base URL

```
https://yoursite.com/wp-json/unh/v1
```

## Authentication

### Methods

1. **Cookie Authentication** (for logged-in users)
2. **API Key** (for external applications)
3. **JWT** (if JWT Auth plugin is installed)
4. **Nonce** (for form submissions)

### API Key Headers

```http
X-UNH-API-Key: your-api-key-here
```

### Rate Limiting

- **Authenticated requests**: 1000 requests/hour
- **API Key requests**: 5000 requests/hour
- **Unauthenticated**: 100 requests/hour

## Endpoints

### 1. Register Token

Register a new device token.

**Endpoint**
```
POST /register-token
```

**Headers**
Use one of:

```http
Content-Type: application/json
X-UNH-API-Key: your-api-key
```

or (if calling from a logged-in browser session):

```http
Content-Type: application/json
X-WP-Nonce: nonce_value
```

**Request Body**
```json
{
  "token": "device_push_token_string",
  "platform": "ios|android|web|desktop",
  "provider": "fcm|onesignal",
  "device_name": "iPhone 14 Pro",
  "device_id": "unique_device_identifier",
  "app_version": "1.0.0",
  "user_id": 123 (optional, auto-detected if logged in)
}
```

**Response (Success - 201)**
```json
{
  "success": true,
  "data": {
    "token_id": 456,
    "status": "active",
    "registered_at": "2024-01-15T10:30:00Z"
  }
}
```

**Response (Error - 400)**
```json
{
  "success": false,
  "error": "invalid_token",
  "message": "Invalid token format"
}
```

**Response (Error - 409)**
```json
{
  "success": false,
  "error": "token_exists",
  "message": "Token already registered",
  "data": {
    "token_id": 456
  }
}
```

---

### 2. Remove Token

Remove a registered device token.

**Endpoint**
```
POST /remove-token
```

**Headers**
```http
Content-Type: application/json
X-WP-Nonce: nonce_value (for logged-in users)
X-UNH-API-Key: your-api-key (for API auth)
```

**Request Body**
```json
{
  "token_id": 456
}
```

**Response (Success - 200)**
```json
{
  "success": true,
  "message": "Token removed successfully"
}
```

**Response (Error - 404)**
```json
{
  "success": false,
  "error": "token_not_found",
  "message": "Token not found or already removed"
}
```

---

### 3. Send Notification

Send a notification to one or more devices.

**Endpoint**
```
POST /send
```

**Headers**
```http
Content-Type: application/json
X-UNH-API-Key: your-api-key
```

**Request Body**
```json
{
  "title": "New Order Received",
  "message": "You have received a new order #12345",
  "provider": "fcm",
  "targets": {
    "user_ids": [1, 2, 3],
    "token_ids": [456, 789],
    "platforms": ["ios", "android"],
    "all": false
  },
  "payload": {
    "order_id": 12345,
    "action": "view_order"
  },
  "priority": "high|normal",
  "schedule_at": "2024-01-15T14:00:00Z" (optional)
}
```

**Response (Success - 202)**
```json
{
  "success": true,
  "data": {
    "queue_id": "queue_abc123",
    "estimated_delivery": "2024-01-15T14:00:05Z",
    "target_count": 5
  }
}
```

**Response (Error - 400)**
```json
{
  "success": false,
  "error": "invalid_targets",
  "message": "No valid targets specified"
}
```

---

### 4. User Notifications

Get notifications for a specific user.

**Endpoint**
```
GET /user-notifications
```

**Headers**

Use one of:

```http
X-UNH-API-Key: your_api_key
```

or (if calling from a logged-in browser session):

```http
X-WP-Nonce: nonce_value
```

**Query Parameters**
```
?page=1
&per_page=20
&status=all|sent|failed
&from_date=2024-01-01
&to_date=2024-01-31
```

**Response (Success - 200)**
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
      "delivered_at": "2024-01-15T10:30:05Z"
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

---

### 5. Get Tokens

Get tokens for a user or admin view.

**Endpoint**
```
GET /tokens
```

**Headers**

Use one of:

```http
X-UNH-API-Key: your_api_key
```

or (if calling from a logged-in browser session):

```http
X-WP-Nonce: nonce_value
```

**Query Parameters**
```
?user_id=123 (admin only)
&platform=ios
&status=active
&page=1
&per_page=20
```

**Response (Success - 200)**
```json
{
  "success": true,
  "data": [
    {
      "id": 456,
      "platform": "ios",
      "provider": "fcm",
      "device_name": "iPhone 14 Pro",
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

---

### 6. Get Queue Status

Check the status of a queued notification.

**Endpoint**
```
GET /queue/{queue_id}
```

**Headers**
```http
X-UNH-API-Key: your-api-key
```

**Response (Success - 200)**
```json
{
  "success": true,
  "data": {
    "queue_id": "queue_abc123",
    "status": "processing|completed|failed",
    "total_targets": 100,
    "processed": 75,
    "failed": 2,
    "created_at": "2024-01-15T10:30:00Z",
    "updated_at": "2024-01-15T10:35:00Z"
  }
}
```

---

### 7. Get Statistics

Get notification statistics (admin only).

**Endpoint**
```
GET /statistics
```

**Headers**
```http
X-WP-Nonce: nonce_value
```

Note: this endpoint is admin-only and requires an admin user session (it does not accept `X-UNH-API-Key`).

**Query Parameters**
```
?from_date=2024-01-01
&to_date=2024-01-31
&provider=fcm
```

**Response (Success - 200)**
```json
{
  "success": true,
  "data": {
    "total_notifications": 1000,
    "successful": 950,
    "failed": 50,
    "success_rate": 95.0,
    "by_platform": {
      "ios": 500,
      "android": 300,
      "web": 200
    },
    "by_provider": {
      "fcm": 800,
      "onesignal": 200
    }
  }
}
```

---

### 8. Test Notification

Send a test notification (admin only).

**Endpoint**
```
POST /test-notification
```

**Headers**
```http
Content-Type: application/json
X-WP-Nonce: nonce_value
```

**Request Body**
```json
{
  "provider": "fcm",
  "token_id": 456
}
```

**Response (Success - 200)**
```json
{
  "success": true,
  "data": {
    "message": "Test notification sent",
    "provider_response": {
      "success": true,
      "message_id": "msg_12345"
    }
  }
}
```

---

## Error Codes

| Code | Description |
|------|-------------|
| `invalid_token` | Token format is invalid |
| `token_exists` | Token already registered |
| `token_not_found` | Token does not exist |
| `invalid_targets` | No valid targets specified |
| `provider_error` | Provider API error |
| `rate_limit_exceeded` | Rate limit exceeded |
| `unauthorized` | Authentication failed |
| `forbidden` | Insufficient permissions |
| `invalid_request` | Invalid request parameters |
| `server_error` | Internal server error |

## Webhooks

### Notification Delivery Webhook

Configure a webhook URL to receive delivery status updates.

**Webhook Payload**
```json
{
  "event": "notification_delivered",
  "timestamp": "2024-01-15T10:30:05Z",
  "data": {
    "notification_id": 123,
    "queue_id": "queue_abc123",
    "token_id": 456,
    "status": "delivered",
    "provider": "fcm",
    "provider_message_id": "msg_12345"
  }
}
```

**Failed Delivery Webhook**
```json
{
  "event": "notification_failed",
  "timestamp": "2024-01-15T10:30:05Z",
  "data": {
    "notification_id": 123,
    "queue_id": "queue_abc123",
    "token_id": 456,
    "status": "failed",
    "provider": "fcm",
    "error": "InvalidRegistration",
    "retry_count": 3
  }
}
```

## SDK Examples

### JavaScript SDK

```javascript
// Register token
const response = await fetch('/wp-json/unh/v1/register-token', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-WP-Nonce': unhNonce
  },
  body: JSON.stringify({
    token: pushToken,
    platform: 'web',
    provider: 'fcm'
  })
});

const data = await response.json();
```

### PHP SDK

```php
// Send notification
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
      'targets' => ['user_ids' => [1, 2, 3]]
    ])
  ]
);
```

### cURL Example

```bash
curl -X POST https://yoursite.com/wp-json/unh/v1/register-token \
  -H "Content-Type: application/json" \
  -H "X-UNH-API-Key: your-api-key" \
  -d '{
    "token": "device_token_here",
    "platform": "ios",
    "provider": "fcm"
  }'
```

## Rate Limiting Headers

Responses include rate limit information:

```http
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1705300800
```

## Pagination

All list endpoints support pagination:

- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 20, max: 100)

## Filtering

Endpoints support filtering via query parameters:

- `status`: Filter by status
- `platform`: Filter by platform
- `provider`: Filter by provider
- `from_date`: Filter from date (ISO 8601)
- `to_date`: Filter to date (ISO 8601)

## Sorting

Add `sort` and `order` parameters:

```
?sort=created_at&order=desc
```

## Bulk Operations

### Bulk Register Tokens

**Endpoint**
```
POST /bulk-register-tokens
```

**Request Body**
```json
{
  "tokens": [
    {
      "token": "token1",
      "platform": "ios",
      "provider": "fcm"
    },
    {
      "token": "token2",
      "platform": "android",
      "provider": "fcm"
    }
  ]
}
```

### Bulk Remove Tokens

**Endpoint**
```
POST /bulk-remove-tokens
```

**Request Body**
```json
{
  "token_ids": [456, 789, 123]
}
```
