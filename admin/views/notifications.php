<?php
/**
 * Notifications view
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Handle send notification
if (isset($_POST['unh_send_notification']) && isset($_POST['unh_nonce'])) {
    if (wp_verify_nonce($_POST['unh_nonce'], 'unh_send_notification')) {
        $notification = [
            'title' => sanitize_text_field($_POST['title']),
            'message' => sanitize_textarea_field($_POST['message']),
            'provider' => sanitize_text_field($_POST['provider']),
            'targets' => [
                'user_ids' => isset($_POST['user_ids']) ? array_map('intval', $_POST['user_ids']) : [],
            ],
            'priority' => sanitize_text_field($_POST['priority']),
        ];

        $dispatcher = new UNH_Notification_Dispatcher();
        $result = $dispatcher->dispatch($notification);

        if (is_wp_error($result)) {
            echo '<div class="notice notice-error"><p>' . $result->get_error_message() . '</p></div>';
        } else {
            echo '<div class="notice notice-success"><p>' . __('Notification queued successfully', 'universal-notify-hub') . '</p></div>';
        }
    }
}

// Get recent notifications
$notifications = $wpdb->get_results(
    "SELECT * FROM " . unh_get_notifications_table() . "
    ORDER BY created_at DESC
    LIMIT 20"
);
?>

<div class="wrap unh-wrap">
    <h1><?php _e('Notification Center', 'universal-notify-hub'); ?></h1>

    <div class="unh-grid-2">
        <!-- Send Notification Form -->
        <div class="unh-card">
            <h3><?php _e('Send Notification', 'universal-notify-hub'); ?></h3>
            <form method="post">
                <?php wp_nonce_field('unh_send_notification', 'unh_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th><label for="title"><?php _e('Title', 'universal-notify-hub'); ?></label></th>
                        <td>
                            <input type="text" name="title" id="title" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="message"><?php _e('Message', 'universal-notify-hub'); ?></label></th>
                        <td>
                            <textarea name="message" id="message" rows="5" class="large-text" required></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="provider"><?php _e('Provider', 'universal-notify-hub'); ?></label></th>
                        <td>
                            <select name="provider" id="provider">
                                <option value="fcm">FCM</option>
                                <option value="onesignal">OneSignal</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="priority"><?php _e('Priority', 'universal-notify-hub'); ?></label></th>
                        <td>
                            <select name="priority" id="priority">
                                <option value="normal"><?php _e('Normal', 'universal-notify-hub'); ?></option>
                                <option value="high"><?php _e('High', 'universal-notify-hub'); ?></option>
                                <option value="critical"><?php _e('Critical', 'universal-notify-hub'); ?></option>
                                <option value="low"><?php _e('Low', 'universal-notify-hub'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="user_ids"><?php _e('Target Users (comma-separated IDs)', 'universal-notify-hub'); ?></label></th>
                        <td>
                            <input type="text" name="user_ids" id="user_ids" class="regular-text" placeholder="1, 2, 3">
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <input type="submit" name="unh_send_notification" class="button button-primary" value="<?php _e('Send Notification', 'universal-notify-hub'); ?>">
                </p>
            </form>
        </div>

        <!-- Recent Notifications -->
        <div class="unh-card">
            <h3><?php _e('Recent Notifications', 'universal-notify-hub'); ?></h3>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Title', 'universal-notify-hub'); ?></th>
                        <th><?php _e('Status', 'universal-notify-hub'); ?></th>
                        <th><?php _e('Sent/Failed', 'universal-notify-hub'); ?></th>
                        <th><?php _e('Date', 'universal-notify-hub'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($notifications)): ?>
                        <tr>
                            <td colspan="4"><?php _e('No notifications found', 'universal-notify-hub'); ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif): ?>
                            <tr>
                                <td><?php echo esc_html($notif->title); ?></td>
                                <td>
                                    <span class="unh-status unh-status-<?php echo esc_attr($notif->status); ?>">
                                        <?php echo esc_html(ucfirst($notif->status)); ?>
                                    </span>
                                </td>
                                <td><?php echo intval($notif->success_count); ?> / <?php echo intval($notif->failed_count); ?></td>
                                <td><?php echo esc_html($notif->created_at); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
