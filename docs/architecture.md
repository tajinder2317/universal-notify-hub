# Universal Notify Hub - Architecture Documentation

## Overview

Universal Notify Hub is a modular, API-first WordPress plugin designed to manage notification tokens and dispatch notifications across multiple platforms and providers.

## System Architecture

### Layered Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     Presentation Layer                       │
│  (Admin Dashboard, REST API, Public SDK)                     │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│                      Service Layer                           │
│  (Token Manager, Notification Dispatcher, Queue Manager)     │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│                    Provider Layer                            │
│  (FCM Provider, OneSignal Provider, Webhook Provider)       │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│                    Data Access Layer                         │
│  (Token Repository, Notification Repository, Queue)         │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│                    Infrastructure Layer                      │
│  (Database, Cache, Logger, Security, Cron)                   │
└─────────────────────────────────────────────────────────────┘
```

## Core Components

### 1. Plugin Bootstrap (`universal-notify-hub.php`)
- Plugin initialization
- Dependency loading
- WordPress hooks registration
- Constants definition

### 2. Class Loader (`class-loader.php`)
- Autoloading mechanism for all plugin classes
- Follows PSR-4 naming convention
- Loads classes on-demand

### 3. Activator/Deactivator
- **Activator**: Database table creation, default options setup
- **Deactivator**: Cleanup, cron removal, flush rewrite rules

### 4. Token Manager (`class-token-manager.php`)
- Token registration and validation
- Token storage and retrieval
- Token revocation
- User-token association
- Platform-specific handling

### 5. Notification Dispatcher (`class-notification-dispatcher.php`)
- Notification queue management
- Provider selection logic
- Batch processing
- Retry mechanism
- Delivery status tracking

### 6. Provider Abstraction Layer

#### Provider Interface
```php
interface Notification_Provider_Interface {
    public function send($tokens, $notification);
    public function validate_credentials();
    public function get_name();
}
```

#### Concrete Providers
- **FCM Provider** (`class-provider-fcm.php`): Firebase Cloud Messaging integration
- **OneSignal Provider** (`class-provider-onesignal.php`): OneSignal API integration
- **Webhook Provider**: Custom webhook delivery

### 7. REST API (`class-rest-api.php`)
- Token registration endpoint
- Token removal endpoint
- Send notification endpoint
- User notifications endpoint
- Authentication and authorization
- Rate limiting

### 8. Security (`class-security.php`)
- Nonce verification
- Capability checks
- Token hashing
- API authentication
- Request throttling
- XSS/CSRF protection

### 9. Logger (`class-logger.php`)
- Debug logging
- Error tracking
- Audit logs
- Notification delivery logs

### 10. Cron (`class-cron.php`)
- Scheduled notification processing
- Queue cleanup
- Token health checks
- Statistics aggregation

### 11. Admin Pages (`class-admin-pages.php`)
- Dashboard overview
- Token management interface
- Notification center
- Settings page
- Analytics view

## Database Schema

### wp_unh_tokens
Stores device tokens and their metadata.

### wp_unh_notifications
Stores notification logs and delivery status.

### wp_unh_notification_queue
Queue system for async notification processing.

## Notification Lifecycle

```
1. Token Registration
   ↓
2. Token Storage (hashed)
   ↓
3. Event Trigger (WordPress hook / API call)
   ↓
4. Notification Builder
   ↓
5. Queue Addition
   ↓
6. Queue Processing (Cron)
   ↓
7. Provider Selection
   ↓
8. Provider Dispatch
   ↓
9. Delivery Result
   ↓
10. Logging & Retry
```

## Service Architecture

### Dependency Injection
The plugin uses a simple service container pattern for dependency management:

```php
class Service_Container {
    private static $services = [];
    
    public static function get($service) {
        if (!isset(self::$services[$service])) {
            self::$services[$service] = self::create($service);
        }
        return self::$services[$service];
    }
}
```

### Repository Pattern
Data access is abstracted through repositories:

```php
interface Token_Repository_Interface {
    public function save($token);
    public function find_by_user($user_id);
    public function find_by_token($token);
    public function delete($token_id);
}
```

## Provider Abstraction

Providers implement a common interface, making them swappable:

```php
class Notification_Dispatcher {
    private $providers = [];
    
    public function register_provider(Notification_Provider_Interface $provider) {
        $this->providers[$provider->get_name()] = $provider;
    }
    
    public function dispatch($provider_name, $tokens, $notification) {
        $provider = $this->providers[$provider_name];
        return $provider->send($tokens, $notification);
    }
}
```

## Security Architecture

### Authentication Layers
1. **REST API**: Nonce + JWT + API Key
2. **Admin**: WordPress capabilities
3. **Webhooks**: Signature verification

### Token Security
- Tokens are hashed before storage
- SHA-256 with salt
- Original tokens never stored in plain text

### Request Validation
- Input sanitization
- Output escaping
- SQL injection prevention (prepared statements)
- XSS prevention

## Performance Architecture

### Caching Strategy
- Transient API for frequently accessed data
- Object caching for provider instances
- Query caching for token lookups

### Queue System
- Asynchronous processing via WP Cron
- Batch processing (100 tokens per batch)
- Priority queue support

### Database Optimization
- Indexed columns on frequently queried fields
- Composite indexes for complex queries
- Query optimization with $wpdb->prepare()

## Extensibility Points

### WordPress Hooks
- `unh_send_notification`: Trigger custom notifications
- `unh_token_registered`: After token registration
- `unh_notification_sent`: After successful delivery
- `unh_notification_failed`: After failed delivery

### Custom Providers
Developers can add custom providers by implementing the `Notification_Provider_Interface`.

### Custom Queue Processors
Queue processing can be extended with custom logic via filters.

## Multisite Compatibility

The plugin is designed to work with WordPress multisite:
- Site-specific token storage
- Network-wide settings option
- Per-site notification queues

## Error Handling

### Exception Hierarchy
```php
class UNH_Exception extends Exception {}
class Token_Exception extends UNH_Exception {}
class Provider_Exception extends UNH_Exception {}
class Queue_Exception extends UNH_Exception {}
```

### Error Recovery
- Automatic retry with exponential backoff
- Dead letter queue for failed notifications
- Graceful degradation on provider failures

## Testing Architecture

### Unit Tests
- Individual class testing
- Mocked dependencies
- PHPUnit based

### Integration Tests
- Database interactions
- API endpoint testing
- Provider integration

### API Tests
- REST endpoint validation
- Authentication testing
- Rate limiting verification
