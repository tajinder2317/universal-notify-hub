<?php
/**
 * WordPress Hooks Integration class
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class UNH_Hooks
 *
 * Integrates with WordPress hooks for automatic notifications.
 */
class UNH_Hooks {

    /**
     * Initialize hooks.
     */
    public static function init() {
        // Post hooks
        add_action('publish_post', [__CLASS__, 'on_post_publish'], 10, 2);
        add_action('save_post', [__CLASS__, 'on_post_save'], 10, 3);

        // User hooks
        add_action('user_register', [__CLASS__, 'on_user_register']);
        add_action('profile_update', [__CLASS__, 'on_profile_update'], 10, 2);

        // Comment hooks
        add_action('comment_post', [__CLASS__, 'on_comment_post'], 10, 2);
        add_action('wp_set_comment_status', [__CLASS__, 'on_comment_status'], 10, 2);

        // WooCommerce hooks (if WooCommerce is active)
        if (class_exists('WooCommerce')) {
            add_action('woocommerce_order_status_completed', [__CLASS__, 'on_woocommerce_order_completed']);
            add_action('woocommerce_order_status_changed', [__CLASS__, 'on_woocommerce_order_status_changed'], 10, 3);
            add_action('woocommerce_new_order', [__CLASS__, 'on_woocommerce_new_order']);
        }
    }

    /**
     * Triggered when a post is published.
     */
    public static function on_post_publish($ID, $post) {
        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_publish']) || !$settings['notify_on_publish']) {
            return;
        }

        $notification = [
            'title' => __('New Post Published', 'universal-notify-hub'),
            'message' => $post->post_title,
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['all' => false], // Configure based on settings
            'payload' => [
                'post_id' => $ID,
                'url' => get_permalink($ID),
                'author' => get_the_author_meta('display_name', $post->post_author),
            ],
        ];

        do_action('unh_send_notification', $notification);
    }

    /**
     * Triggered when a post is saved.
     */
    public static function on_post_save($post_id, $post, $update) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (wp_is_post_revision($post_id)) {
            return;
        }

        // Custom logic for post save notifications
    }

    /**
     * Triggered when a user registers.
     */
    public static function on_user_register($user_id) {
        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_user_register']) || !$settings['notify_on_user_register']) {
            return;
        }

        $user = get_userdata($user_id);

        $notification = [
            'title' => __('New User Registered', 'universal-notify-hub'),
            'message' => sprintf(__('Welcome %s!', 'universal-notify-hub'), $user->user_login),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [$user_id]],
            'payload' => [
                'user_id' => $user_id,
                'username' => $user->user_login,
                'email' => $user->user_email,
            ],
        ];

        do_action('unh_send_notification', $notification);

        // Also notify admin
        $admin_notification = [
            'title' => __('New User Registration', 'universal-notify-hub'),
            'message' => sprintf(__('User %s has registered', 'universal-notify-hub'), $user->user_login),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [1]], // Notify admin
            'payload' => [
                'user_id' => $user_id,
                'username' => $user->user_login,
            ],
        ];

        do_action('unh_send_notification', $admin_notification);
    }

    /**
     * Triggered when a user profile is updated.
     */
    public static function on_profile_update($user_id, $old_user_data) {
        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_profile_update']) || !$settings['notify_on_profile_update']) {
            return;
        }

        $user = get_userdata($user_id);

        $notification = [
            'title' => __('Profile Updated', 'universal-notify-hub'),
            'message' => __('Your profile has been updated', 'universal-notify-hub'),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [$user_id]],
            'payload' => [
                'user_id' => $user_id,
            ],
        ];

        do_action('unh_send_notification', $notification);
    }

    /**
     * Triggered when a comment is posted.
     */
    public static function on_comment_post($comment_id, $comment_approved) {
        if ($comment_approved !== '1') {
            return;
        }

        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_comment']) || !$settings['notify_on_comment']) {
            return;
        }

        $comment = get_comment($comment_id);
        $post = get_post($comment->comment_post_ID);

        $notification = [
            'title' => __('New Comment', 'universal-notify-hub'),
            'message' => substr($comment->comment_content, 0, 100),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [$post->post_author]],
            'payload' => [
                'comment_id' => $comment_id,
                'post_id' => $comment->comment_post_ID,
                'post_title' => $post->post_title,
                'commenter' => $comment->comment_author,
            ],
        ];

        do_action('unh_send_notification', $notification);
    }

    /**
     * Triggered when comment status changes.
     */
    public static function on_comment_status($comment_id, $comment_status) {
        // Handle comment approval/rejection notifications
    }

    /**
     * Triggered when WooCommerce order is completed.
     */
    public static function on_woocommerce_order_completed($order_id) {
        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_order_completed']) || !$settings['notify_on_order_completed']) {
            return;
        }

        $order = wc_get_order($order_id);
        $user_id = $order->get_user_id();

        if (!$user_id) {
            return;
        }

        $notification = [
            'title' => __('Order Completed', 'universal-notify-hub'),
            'message' => sprintf(__('Order #%s has been completed', 'universal-notify-hub'), $order_id),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [$user_id]],
            'payload' => [
                'order_id' => $order_id,
                'total' => $order->get_total(),
                'currency' => $order->get_currency(),
            ],
        ];

        do_action('unh_send_notification', $notification);
    }

    /**
     * Triggered when WooCommerce order status changes.
     */
    public static function on_woocommerce_order_status_changed($order_id, $from_status, $to_status) {
        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_order_status_change']) || !$settings['notify_on_order_status_change']) {
            return;
        }

        $order = wc_get_order($order_id);
        $user_id = $order->get_user_id();

        if (!$user_id) {
            return;
        }

        $notification = [
            'title' => __('Order Status Updated', 'universal-notify-hub'),
            'message' => sprintf(__('Order #%s status: %s', 'universal-notify-hub'), $order_id, $to_status),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [$user_id]],
            'payload' => [
                'order_id' => $order_id,
                'from_status' => $from_status,
                'to_status' => $to_status,
            ],
        ];

        do_action('unh_send_notification', $notification);
    }

    /**
     * Triggered when a new WooCommerce order is created.
     */
    public static function on_woocommerce_new_order($order_id) {
        $settings = get_option('unh_settings', []);
        
        if (!isset($settings['notify_on_new_order']) || !$settings['notify_on_new_order']) {
            return;
        }

        $order = wc_get_order($order_id);

        // Notify admin about new order
        $notification = [
            'title' => __('New Order Received', 'universal-notify-hub'),
            'message' => sprintf(__('New order #%s received', 'universal-notify-hub'), $order_id),
            'provider' => $settings['default_provider'] ?? 'fcm',
            'targets' => ['user_ids' => [1]], // Notify admin
            'payload' => [
                'order_id' => $order_id,
                'total' => $order->get_total(),
                'customer_email' => $order->get_billing_email(),
            ],
        ];

        do_action('unh_send_notification', $notification);
    }
}

// Initialize hooks
UNH_Hooks::init();
