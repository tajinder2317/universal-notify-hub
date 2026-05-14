# Universal Notify Hub - Workflow Documentation

## Development Workflow

### 1. Setup Development Environment

```bash
# Clone repository
git clone <repository-url>
cd universal-notify-hub

# Install WordPress locally (using WP-CLI)
wp core download
wp config create --dbname=unh_dev --dbuser=root --dbpass=password
wp db create
wp core install --url=http://localhost/unh --title="UNH Dev" --admin_user=admin --admin_password=admin --admin_email=admin@example.com

# Create symlink to plugins directory
ln -s $(pwd) /path/to/wordpress/wp-content/plugins/universal-notify-hub

# Activate plugin
wp plugin activate universal-notify-hub
```

### 2. Code Structure Workflow

```
1. Create/Modify Class
   ↓
2. Update Autoloader (if needed)
   ↓
3. Write Unit Tests
   ↓
4. Run Tests
   ↓
5. Update Documentation
   ↓
6. Commit Changes
```

### 3. Branching Strategy

```
main (production)
  ↑
develop (staging)
  ↑
feature/* (feature branches)
  ↑
bugfix/* (bug fixes)
```

### 4. Commit Convention

```
feat: add FCM provider integration
fix: resolve token hash collision
docs: update API reference
refactor: improve queue performance
test: add unit tests for token manager
chore: update dependencies
```

## Deployment Workflow

### 1. Pre-Deployment Checklist

- [ ] All tests passing
- [ ] Documentation updated
- [ ] Database migrations prepared
- [ ] Backward compatibility verified
- [ ] Security audit completed
- [ ] Performance benchmarks met

### 2. Deployment Steps

```bash
# Create release branch
git checkout -b release/v1.0.0

# Update version in plugin header
# Update readme.txt changelog

# Tag release
git tag -a v1.0.0 -m "Release version 1.0.0"
git push origin v1.0.0

# Deploy to staging
# Run smoke tests
# Deploy to production
```

### 3. Database Migration Workflow

```php
// Version check in activator
$current_version = get_option('unh_db_version', '1.0.0');
$new_version = '1.1.0';

if (version_compare($current_version, $new_version, '<')) {
    require_once UNH_PLUGIN_DIR . 'database/migrations/upgrade-1.1.0.php';
    update_option('unh_db_version', $new_version);
}
```

## Token Lifecycle

### Registration Flow

```
1. Client Application Request
   ↓
2. REST API: POST /wp-json/unh/v1/register-token
   ↓
3. Security Validation (Nonce, Auth)
   ↓
4. Input Sanitization
   ↓
5. Token Hash Generation
   ↓
6. Database Insert
   ↓
7. Success Response with Token ID
   ↓
8. Trigger: unh_token_registered
```

### Token Update Flow

```
1. Client Request with Existing Token
   ↓
2. Validate Token Exists
   ↓
3. Update Metadata (last_used_at, app_version)
   ↓
4. Update Database
   ↓
5. Return Updated Token Info
```

### Token Revocation Flow

```
1. Admin/User Request
   ↓
2. REST API: POST /wp-json/unh/v1/remove-token
   ↓
3. Verify Ownership/Permissions
   ↓
4. Soft Delete (status = 'revoked')
   ↓
5. Log Revocation
   ↓
6. Return Confirmation
```

### Token Cleanup Flow (Cron)

```
1. Cron Job: unh_token_cleanup (daily)
   ↓
2. Find Tokens Not Used > 90 Days
   ↓
3. Mark as Inactive
   ↓
4. Send Notification to User (optional)
   ↓
5. Log Cleanup Stats
```

## Notification Lifecycle

### Manual Notification Flow

```
1. Admin: Send Notification Form
   ↓
2. Build Notification Object
   ↓
3. Select Target Audience
   ↓
4. Add to Queue
   ↓
5. Queue Processing (immediate or scheduled)
   ↓
6. Provider Dispatch
   ↓
7. Log Result
   ↓
8. Display Status to Admin
```

### Automated Notification Flow (WordPress Hooks)

```
1. WordPress Event (e.g., publish_post)
   ↓
2. Hook Listener Triggers
   ↓
3. Build Notification from Event Data
   ↓
4. Determine Target Users
   ↓
5. Add to Queue
   ↓
6. Queue Processing
   ↓
7. Provider Dispatch
   ↓
8. Log Result
```

### WooCommerce Notification Flow

```
1. WooCommerce Event (e.g., order_status_completed)
   ↓
2. Hook: woocommerce_order_status_completed
   ↓
3. Extract Order Data
   ↓
4. Get Customer's Registered Tokens
   ↓
5. Build Order Notification
   ↓
6. Add to Queue
   ↓
7. Queue Processing
   ↓
8. Provider Dispatch
   ↓
9. Log Result
```

### API Notification Flow

```
1. External API Request
   ↓
2. REST API: POST /wp-json/unh/v1/send
   ↓
3. API Key Authentication
   ↓
4. Rate Limit Check
   ↓
5. Validate Payload
   ↓
6. Determine Targets
   ↓
7. Add to Queue
   ↓
8. Return Queue ID
   ↓
9. Queue Processing (async)
```

## Queue Processing Workflow

### Queue Addition

```
1. Notification Request
   ↓
2. Validate Notification Data
   ↓
3. Determine Provider
   ↓
4. Split into Batches (if > 100 tokens)
   ↓
5. Insert into wp_unh_notification_queue
   ↓
6. Return Queue ID
```

### Queue Processing (Cron)

```
1. Cron Job: unh_process_queue (every 5 minutes)
   ↓
2. Lock Queue (prevent duplicate processing)
   ↓
3. Fetch Pending Items (limit 50)
   ↓
4. For Each Item:
   a. Mark as Processing
   b. Dispatch to Provider
   c. Update Status (Success/Failed)
   d. Log Result
   e. Retry if Failed (with backoff)
   ↓
5. Unlock Queue
   ↓
6. Clean Completed Items (> 7 days old)
```

### Retry Logic

```
1. First Failure: Retry in 5 minutes
2. Second Failure: Retry in 15 minutes
3. Third Failure: Retry in 1 hour
4. Fourth Failure: Mark as Failed (Dead Letter)
```

## Provider Integration Workflow

### Adding a New Provider

```
1. Create Provider Class
   - Implement Notification_Provider_Interface
   - Extend abstract provider base
   ↓
2. Add Provider Configuration to Settings
   ↓
3. Register Provider in Dispatcher
   ↓
4. Add Provider-Specific Tests
   ↓
5. Update Documentation
   ↓
6. Add Admin UI for Provider Settings
```

### Provider Credential Validation

```
1. Admin Saves Provider Settings
   ↓
2. Validate Credentials via Provider API
   ↓
3. Store Validated Credentials (encrypted)
   ↓
4. Enable Provider for Use
```

## Security Workflow

### API Authentication Flow

```
1. Client Request with API Key
   ↓
2. Extract API Key from Header
   ↓
3. Validate API Key in Database
   ↓
4. Check Key Permissions/Scope
   ↓
5. Check Rate Limit
   ↓
6. Proceed with Request
```

### Nonce Verification Flow

```
1. Form/Request Submission
   ↓
2. Extract Nonce
   ↓
3. Verify Nonce with wp_verify_nonce()
   ↓
4. Check Nonce Age
   ↓
5. Proceed or Reject
```

## Testing Workflow

### Unit Testing

```bash
# Run unit tests
phpunit tests/unit/

# Run specific test
phpunit tests/unit/TokenManagerTest.php

# With coverage
phpunit --coverage-html coverage/
```

### Integration Testing

```bash
# Setup test database
wp db create --name=unh_test

# Run integration tests
phpunit tests/integration/

# Cleanup
wp db drop --name=unh_test --yes
```

### API Testing

```bash
# Run API tests
phpunit tests/api/

# Manual API testing
curl -X POST http://localhost/wp-json/unh/v1/register-token \
  -H "Content-Type: application/json" \
  -d '{"token":"test_token","platform":"ios"}'
```

## Monitoring Workflow

### Log Monitoring

```
1. Check Error Logs Daily
   ↓
2. Identify Failed Notifications
   ↓
3. Investigate Provider Issues
   ↓
4. Fix Issues / Update Configuration
   ↓
5. Monitor Resolution
```

### Performance Monitoring

```
1. Track Queue Processing Time
   ↓
2. Monitor Database Query Performance
   ↓
3. Check API Response Times
   ↓
4. Optimize if Thresholds Exceeded
```

### Health Checks

```
1. Cron Job Execution Check
2. Database Connection Check
3. Provider API Connectivity Check
4. Disk Space Check
5. PHP Version Compatibility Check
```

## Troubleshooting Workflow

### Common Issues

#### Tokens Not Registering
1. Check REST API endpoint accessibility
2. Verify authentication credentials
3. Check database connection
4. Review error logs

#### Notifications Not Sending
1. Verify provider credentials
2. Check queue processing status
3. Review provider API status
4. Check token validity

#### Queue Not Processing
1. Verify WP Cron is running
2. Check queue lock status
3. Review cron schedule
4. Check for PHP errors

## Backup and Recovery Workflow

### Database Backup

```bash
# Export tables
wp db export unh_backup.sql --tables=$(wp db tables --all-tables-with-prefix)

# Backup to cloud
aws s3 cp unh_backup.sql s3://backups/unh/
```

### Recovery

```bash
# Restore from backup
wp db import unh_backup.sql

# Verify data integrity
wp db check
```

## GDPR Compliance Workflow

### Data Export

```
1. User Requests Data Export
   ↓
2. Collect All User Data (tokens, notifications)
   ↓
3. Generate JSON/CSV Report
   ↓
4. Send to User
```

### Data Deletion

```
1. User Requests Data Deletion
   ↓
2. Verify User Identity
   ↓
3. Soft Delete Tokens
   ↓
4. Anonymize Notification Logs
   ↓
5. Confirm Deletion
```
