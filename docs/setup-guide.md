# Universal Notify Hub - Setup Guide

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher (PHP 8+ recommended)
- MySQL 5.6 or higher
- Access to WordPress admin
- For FCM: Firebase project with FCM enabled
- For OneSignal: OneSignal account

## Local Development (Docker) with wp-env

If you want to run this plugin locally without installing WordPress manually, you can use `@wordpress/env` (wp-env).

```bash
cd /path/to/universal-notify-hub

cat > .wp-env.json <<'EOF'
{
  "plugins": [ "." ],
  "testsEnvironment": false
}
EOF

npx -y @wordpress/env start
```

- WordPress: http://localhost:8888
- Admin: http://localhost:8888/wp-admin (default credentials: `admin` / `password`)

Stop/destroy:

```bash
npx -y @wordpress/env stop
npx -y @wordpress/env destroy
```

## Installation

### Method 1: Manual Installation

1. Download the plugin zip file
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin"
4. Select the zip file and click "Install Now"
5. Activate the plugin

### Method 2: FTP Installation

1. Extract the plugin zip file
2. Upload the `universal-notify-hub` folder to `/wp-content/plugins/`
3. Go to WordPress Admin → Plugins
4. Find "Universal Notify Hub" and click "Activate"

### Method 3: WP-CLI Installation

```bash
wp plugin install universal-notify-hub.zip --activate
```

## Initial Setup

### Step 1: Database Creation

Upon activation, the plugin automatically creates the required database tables:
- `wp_unh_tokens`
- `wp_unh_notifications`
- `wp_unh_notification_queue`

Verify table creation:
```bash
wp db query "SHOW TABLES LIKE 'wp_unh_%'"
```

### Step 2: Configure Provider

#### Firebase Cloud Messaging (FCM)

1. Go to Firebase Console (https://console.firebase.google.com/)
2. Create a new project or select existing
3. Enable Cloud Messaging
4. Generate a service account key:
   - Project Settings → Service Accounts
   - Click "Generate New Private Key"
   - Download the JSON file
5. In WordPress Admin → Notify Hub → Settings → Providers (FCM), fill:
   - Project ID: `project_id` from the JSON
   - Client Email: `client_email` from the JSON
   - Private Key: `private_key` from the JSON (including the BEGIN/END lines)
6. Save settings.

#### OneSignal

1. Sign up at https://onesignal.com/
2. Create a new app
3. Select your platform (iOS, Android, Web)
4. Configure platform settings
5. Get your App ID and API Key
6. In WordPress Admin → Notify Hub → Settings → Providers (OneSignal):
   - Enter App ID
   - Enter REST API Key
7. Save settings.

#### Provider Field Mapping

| Provider | UI Field | Source |
|---------|----------|--------|
| FCM | Project ID | Firebase service account JSON: `project_id` |
| FCM | Client Email | Firebase service account JSON: `client_email` |
| FCM | Private Key | Firebase service account JSON: `private_key` |
| OneSignal | App ID | OneSignal app settings |
| OneSignal | REST API Key | OneSignal dashboard (“REST API Key”) |

### Step 3: Generate API Key

For external applications:

1. Go to WordPress Admin → Notify Hub → Settings → API
2. Click "Generate New API Key"
3. Copy the API key
4. Store it securely (you won't see it again)

### Step 4: Configure Cron

Ensure WordPress cron is running:

```bash
# Check if WP-Cron is disabled
grep "DISABLE_WP_CRON" wp-config.php

# If disabled, set up system cron
crontab -e

# Add this line (adjust path)
*/5 * * * * cd /path/to/wordpress && php wp-cron.php > /dev/null 2>&1
```

Verify cron jobs:
```bash
wp cron event list
```

You should see:
- `unh_process_queue`
- `unh_token_cleanup`
- `unh_notification_cleanup`

If you're running with `wp-env`, you can run WP-CLI commands like this:

```bash
npx -y @wordpress/env run cli wp cron event list
```

## Configuration Options

### General Settings

**Location**: Admin → Notify Hub → Settings → General

| Option | Description | Default |
|--------|-------------|---------|
| Enable Queue | Enable queue processing | Yes |
| Queue Batch Size | Items per cron run | 50 |
| Retry Attempts | Max retry attempts | 3 |
| Cleanup Days | Token cleanup interval | 90 days |

### Security Settings

**Location**: Admin → Notify Hub → Settings → Security

| Option | Description | Default |
|--------|-------------|---------|
| API Key | API key for external access | Auto-generated |
| Rate Limit Authenticated | Requests per hour | 1000 |
| Rate Limit API Key | Requests per hour | 5000 |
| Rate Limit Unauthenticated | Requests per hour | 100 |

### Notification Settings

**Location**: Admin → Notify Hub → Settings → Notifications

| Option | Description | Default |
|--------|-------------|---------|
| Default Provider | Default notification provider | fcm |
| Default Priority | Default notification priority | normal |
| Enable Webhooks | Enable delivery webhooks | No |
| Webhook URL | Webhook endpoint URL | empty |

## Client-Side Setup

### Web Push (FCM)

1. Add Firebase SDK to your site:
```html
<script src="https://www.gstatic.com/firebasejs/9.0.0/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.0.0/firebase-messaging.js"></script>
```

2. Initialize Firebase:
```javascript
const firebaseConfig = {
  apiKey: "YOUR_API_KEY",
  authDomain: "YOUR_PROJECT.firebaseapp.com",
  projectId: "YOUR_PROJECT_ID",
  messagingSenderId: "YOUR_SENDER_ID",
  appId: "YOUR_APP_ID"
};

firebase.initializeApp(firebaseConfig);
const messaging = firebase.messaging();
```

3. Request permission and register token:
```javascript
async function registerPushToken() {
  try {
    const permission = await Notification.requestPermission();
    
    if (permission === 'granted') {
      const token = await messaging.getToken();
      
      // Send to WordPress
      const response = await fetch('/wp-json/unh/v1/register-token', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          // Either:
          // - Use cookie auth + WP REST nonce in the browser, or
          // - Use X-UNH-API-Key for server-to-server requests
          'X-WP-Nonce': unhNonce
        },
        body: JSON.stringify({
          token: token,
          platform: 'web',
          provider: 'fcm'
        })
      });
      
      const data = await response.json();
      console.log('Token registered:', data);
    }
  } catch (error) {
    console.error('Error registering token:', error);
  }
}

registerPushToken();
```

### iOS (Swift)

```swift
import FirebaseMessaging

func registerForPushNotifications() {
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

### Android (Kotlin)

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

## Testing

### Test Token Registration

```bash
curl -X POST https://yoursite.com/wp-json/unh/v1/register-token \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: YOUR_NONCE" \
  -d '{
    "token": "test_token_12345",
    "platform": "web",
    "provider": "fcm"
  }'
```

### Test Notification Send

```bash
curl -X POST https://yoursite.com/wp-json/unh/v1/send \
  -H "Content-Type: application/json" \
  -H "X-UNH-API-Key: YOUR_API_KEY" \
  -d '{
    "title": "Test Notification",
    "message": "This is a test notification",
    "provider": "fcm",
    "targets": {
      "user_ids": [1]
    }
  }'
```

### Test via Admin Dashboard

1. Go to Admin → Notify Hub → Notification Center
2. Click "Send Test Notification"
3. Select a provider and token
4. Click "Send"

## Troubleshooting

### Tables Not Created

**Problem**: Database tables not created on activation.

**Solution**:
```bash
# Manually create tables
wp db query < database/schema.sql

# Or deactivate and reactivate
wp plugin deactivate universal-notify-hub
wp plugin activate universal-notify-hub
```

### Cron Not Running

**Problem**: Queue not processing.

**Solution**:
```bash
# Check if cron is disabled
grep DISABLE_WP_CRON wp-config.php

# If disabled, set up system cron
*/5 * * * * cd /path/to/wordpress && php wp-cron.php > /dev/null 2>&1

# Test cron manually
wp cron event run unh_process_queue
```

### FCM Credentials Invalid

**Problem**: FCM validation fails.

**Solution**:
1. Verify service account JSON is correct
2. Check Firebase project has FCM enabled
3. Ensure service account has "Cloud Messaging Admin" role
4. Regenerate service account key if needed

### API Key Not Working

**Problem**: API authentication fails.

**Solution**:
1. Verify API key is correct
2. Check API key status is "active"
3. Verify rate limit not exceeded
4. Regenerate API key if needed

### Tokens Not Registering

**Problem**: Token registration fails.

**Solution**:
1. Check REST API endpoint is accessible
2. Verify authentication (nonce or API key)
3. Check error logs for specific error
4. Validate token format

### Notifications Not Sending

**Problem**: Notifications queued but not sent.

**Solution**:
1. Verify cron is running
2. Check queue status in admin
3. Verify provider credentials
4. Check provider API status
5. Review error logs

## Multisite Setup

### Network Activation

1. Go to Network Admin → Plugins
2. Find "Universal Notify Hub"
3. Click "Network Activate"

### Per-Site Configuration

Each site can have its own:
- Provider credentials
- API keys
- Settings

### Shared Configuration (Optional)

To share configuration across sites:

```php
// In wp-config.php
define('UNH_SHARED_CREDENTIALS', true);
```

## Performance Optimization

### Database Indexing

Ensure indexes are created:
```bash
wp db query "SHOW INDEX FROM wp_unh_tokens"
wp db query "SHOW INDEX FROM wp_unh_notifications"
wp db query "SHOW INDEX FROM wp_unh_notification_queue"
```

### Caching

Enable object caching:
```php
// In wp-config.php
define('WP_CACHE', true);
```

### Queue Optimization

Adjust batch size based on server capacity:
- Small server: 25 items per batch
- Medium server: 50 items per batch
- Large server: 100 items per batch

## Security Hardening

### HTTPS Only

Force HTTPS in production:
```php
// In wp-config.php
define('FORCE_SSL_ADMIN', true);

// In .htaccess
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### Restrict API Access

Restrict API endpoints to specific IPs:
```php
add_filter('unh_api_allowed_ips', function($allowed_ips) {
    return ['192.168.1.100', '10.0.0.50'];
});
```

### Disable Unauthenticated Access

Remove unauthenticated rate limit:
```php
add_filter('unh_api_rate_limits', function($limits) {
    $limits['unauthenticated'] = 0;
    return $limits;
});
```

## Backup Strategy

### Database Backup

```bash
# Backup UNH tables
wp db export unh_backup.sql --tables=$(wp db tables --all-tables-with-prefix | grep unh)

# Backup to cloud
aws s3 cp unh_backup.sql s3://backups/unh/
```

### Settings Backup

Export plugin settings:
```bash
wp option get unh_fcm_credentials > fcm_credentials.json
wp option get unh_onesignal_credentials > onesignal_credentials.json
wp option get unh_settings > settings.json
```

## Update Procedure

1. Backup database and settings
2. Deactivate plugin
3. Upload new version
4. Activate plugin
5. Run database migrations (automatic)
6. Test functionality

## Uninstallation

### Clean Uninstall

To remove all data on uninstall:

1. Go to Admin → Notify Hub → Settings
2. Check "Delete all data on uninstall"
3. Deactivate plugin
4. Delete plugin

### Manual Cleanup

```bash
# Drop tables
wp db query "DROP TABLE IF EXISTS wp_unh_tokens, wp_unh_notifications, wp_unh_notification_queue"

# Remove options
wp option delete unh_version
wp option delete unh_db_version
wp option delete unh_fcm_credentials
wp option delete unh_onesignal_credentials
wp option delete unh_api_key
wp option delete unh_settings
```

## Support

For issues and questions:
- Documentation: https://docs.universalnotifyhub.com
- GitHub Issues: https://github.com/universal-notify-hub/issues
- Email: support@universalnotifyhub.com
