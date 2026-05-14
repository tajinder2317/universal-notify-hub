<?php
/**
 * Settings view
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings = get_option('unh_settings', []);
$security = get_option('unh_security', []);
$notification_settings = get_option('unh_notification_settings', []);
$api_key = get_option('unh_api_key', '');

// Handle API key regeneration
if (isset($_POST['unh_regenerate_api_key']) && isset($_POST['unh_nonce'])) {
    if (wp_verify_nonce($_POST['unh_nonce'], 'unh_settings')) {
        $new_key = wp_generate_password(64, false, false);
        update_option('unh_api_key', $new_key);
        echo '<div class="notice notice-success"><p>' . __('API key regenerated successfully', 'universal-notify-hub') . '</p></div>';
        $api_key = $new_key;
    }
}
?>

<div class="wrap unh-wrap">
    <h1><?php _e('Universal Notify Hub Settings', 'universal-notify-hub'); ?></h1>

    <h2 class="nav-tab-wrapper">
        <a href="#general" class="nav-tab nav-tab-active"><?php _e('General', 'universal-notify-hub'); ?></a>
        <a href="#providers" class="nav-tab"><?php _e('Providers', 'universal-notify-hub'); ?></a>
        <a href="#security" class="nav-tab"><?php _e('Security', 'universal-notify-hub'); ?></a>
        <a href="#api" class="nav-tab"><?php _e('API', 'universal-notify-hub'); ?></a>
    </h2>

    <!-- General Settings -->
    <div id="general" class="unh-tab-content unh-tab-active">
        <form method="post" action="options.php">
            <?php settings_fields('unh_settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th><label for="enable_queue"><?php _e('Enable Queue', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="checkbox" name="unh_settings[enable_queue]" id="enable_queue" value="1" <?php checked($settings['enable_queue'] ?? false); ?>>
                        <p class="description"><?php _e('Enable asynchronous queue processing for notifications', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="batch_size"><?php _e('Batch Size', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="number" name="unh_settings[batch_size]" id="batch_size" value="<?php echo esc_attr($settings['batch_size'] ?? 50); ?>" min="1" max="1000">
                        <p class="description"><?php _e('Number of tokens to process per batch', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="retry_attempts"><?php _e('Retry Attempts', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="number" name="unh_settings[retry_attempts]" id="retry_attempts" value="<?php echo esc_attr($settings['retry_attempts'] ?? 3); ?>" min="0" max="10">
                        <p class="description"><?php _e('Number of retry attempts for failed notifications', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="cleanup_days"><?php _e('Token Cleanup Days', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="number" name="unh_settings[cleanup_days]" id="cleanup_days" value="<?php echo esc_attr($settings['cleanup_days'] ?? 90); ?>" min="1" max="365">
                        <p class="description"><?php _e('Days of inactivity before marking tokens as inactive', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="default_provider"><?php _e('Default Provider', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <select name="unh_settings[default_provider]" id="default_provider">
                            <option value="fcm" <?php selected($settings['default_provider'] ?? 'fcm', 'fcm'); ?>>FCM</option>
                            <option value="onesignal" <?php selected($settings['default_provider'] ?? 'fcm', 'onesignal'); ?>>OneSignal</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="clean_uninstall"><?php _e('Delete Data on Uninstall', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="checkbox" name="unh_settings[clean_uninstall]" id="clean_uninstall" value="1" <?php checked($settings['clean_uninstall'] ?? false); ?>>
                        <p class="description"><?php _e('Delete all plugin data when uninstalling', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>
    </div>

    <!-- Provider Settings -->
    <div id="providers" class="unh-tab-content">
        <h3><?php _e('Firebase Cloud Messaging (FCM)', 'universal-notify-hub'); ?></h3>
        <form method="post" action="options.php">
            <?php settings_fields('unh_fcm_credentials'); ?>
            
            <table class="form-table">
                <tr>
                    <th><label for="fcm_project_id"><?php _e('Project ID', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="text" name="unh_fcm_credentials[project_id]" id="fcm_project_id" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="fcm_client_email"><?php _e('Client Email', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="text" name="unh_fcm_credentials[client_email]" id="fcm_client_email" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="fcm_private_key"><?php _e('Private Key', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <textarea name="unh_fcm_credentials[private_key]" id="fcm_private_key" rows="10" class="large-text"></textarea>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save FCM Credentials', 'universal-notify-hub')); ?>
        </form>

        <hr>

        <h3><?php _e('OneSignal', 'universal-notify-hub'); ?></h3>
        <form method="post" action="options.php">
            <?php settings_fields('unh_onesignal_credentials'); ?>
            
            <table class="form-table">
                <tr>
                    <th><label for="onesignal_app_id"><?php _e('App ID', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="text" name="unh_onesignal_credentials[app_id]" id="onesignal_app_id" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="onesignal_api_key"><?php _e('API Key', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="text" name="unh_onesignal_credentials[api_key]" id="onesignal_api_key" class="regular-text">
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save OneSignal Credentials', 'universal-notify-hub')); ?>
        </form>
    </div>

    <!-- Security Settings -->
    <div id="security" class="unh-tab-content">
        <form method="post" action="options.php">
            <?php settings_fields('unh_security'); ?>
            
            <table class="form-table">
                <tr>
                    <th><label for="api_rate_limit_authenticated"><?php _e('Authenticated Rate Limit', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="number" name="unh_security[api_rate_limit_authenticated]" id="api_rate_limit_authenticated" value="<?php echo esc_attr($security['api_rate_limit_authenticated'] ?? 1000); ?>">
                        <p class="description"><?php _e('Requests per hour for authenticated users', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="api_rate_limit_api_key"><?php _e('API Key Rate Limit', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="number" name="unh_security[api_rate_limit_api_key]" id="api_rate_limit_api_key" value="<?php echo esc_attr($security['api_rate_limit_api_key'] ?? 5000); ?>">
                        <p class="description"><?php _e('Requests per hour for API key authentication', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="api_rate_limit_unauthenticated"><?php _e('Unauthenticated Rate Limit', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="number" name="unh_security[api_rate_limit_unauthenticated]" id="api_rate_limit_unauthenticated" value="<?php echo esc_attr($security['api_rate_limit_unauthenticated'] ?? 100); ?>">
                        <p class="description"><?php _e('Requests per hour for unauthenticated requests', 'universal-notify-hub'); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>
    </div>

    <!-- API Settings -->
    <div id="api" class="unh-tab-content">
        <form method="post">
            <?php wp_nonce_field('unh_settings', 'unh_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th><label for="api_key"><?php _e('API Key', 'universal-notify-hub'); ?></label></th>
                    <td>
                        <input type="text" id="api_key" value="<?php echo esc_html($api_key); ?>" class="regular-text" readonly>
                        <button type="button" class="button" onclick="navigator.clipboard.writeText('<?php echo esc_js($api_key); ?>');"><?php _e('Copy', 'universal-notify-hub'); ?></button>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" name="unh_regenerate_api_key" class="button" value="<?php _e('Regenerate API Key', 'universal-notify-hub'); ?>" onclick="return confirm('<?php _e('Are you sure? This will invalidate the current API key.', 'universal-notify-hub'); ?>');">
            </p>
        </form>

        <hr>

        <h3><?php _e('API Endpoints', 'universal-notify-hub'); ?></h3>
        <table class="widefat">
            <thead>
                <tr>
                    <th><?php _e('Endpoint', 'universal-notify-hub'); ?></th>
                    <th><?php _e('Method', 'universal-notify-hub'); ?></th>
                    <th><?php _e('Description', 'universal-notify-hub'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>/wp-json/unh/v1/register-token</code></td>
                    <td>POST</td>
                    <td><?php _e('Register a new device token', 'universal-notify-hub'); ?></td>
                </tr>
                <tr>
                    <td><code>/wp-json/unh/v1/remove-token</code></td>
                    <td>POST</td>
                    <td><?php _e('Remove a device token', 'universal-notify-hub'); ?></td>
                </tr>
                <tr>
                    <td><code>/wp-json/unh/v1/send</code></td>
                    <td>POST</td>
                    <td><?php _e('Send a notification', 'universal-notify-hub'); ?></td>
                </tr>
                <tr>
                    <td><code>/wp-json/unh/v1/user-notifications</code></td>
                    <td>GET</td>
                    <td><?php _e('Get user notifications', 'universal-notify-hub'); ?></td>
                </tr>
                <tr>
                    <td><code>/wp-json/unh/v1/tokens</code></td>
                    <td>GET</td>
                    <td><?php _e('Get tokens', 'universal-notify-hub'); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<style>
.unh-tab-content { display: none; }
.unh-tab-content.unh-tab-active { display: block; }
</style>

<script>
jQuery(document).ready(function($) {
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.unh-tab-content').removeClass('unh-tab-active');
        $($(this).attr('href')).addClass('unh-tab-active');
    });
});
</script>
