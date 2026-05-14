<?php
/**
 * Dashboard view
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

$token_manager = new UNH_Token_Manager();
$token_stats = $token_manager->get_statistics();

$dispatcher = new UNH_Notification_Dispatcher();
$queue_stats = $dispatcher->get_queue_stats();

global $wpdb;
$notification_stats = $wpdb->get_row(
    "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM " . unh_get_notifications_table() . "
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
);
?>

<div class="wrap unh-wrap">
    <h1><?php _e('Universal Notify Hub Dashboard', 'universal-notify-hub'); ?></h1>

    <div class="unh-stats-grid">
        <!-- Token Stats -->
        <div class="unh-stat-card">
            <h3><?php _e('Total Tokens', 'universal-notify-hub'); ?></h3>
            <div class="unh-stat-value"><?php echo number_format($token_stats['total']); ?></div>
            <div class="unh-stat-detail">
                <span class="unh-stat-active"><?php echo number_format($token_stats['active']); ?> <?php _e('Active', 'universal-notify-hub'); ?></span>
                <span class="unh-stat-inactive"><?php echo number_format($token_stats['inactive']); ?> <?php _e('Inactive', 'universal-notify-hub'); ?></span>
            </div>
        </div>

        <!-- Queue Stats -->
        <div class="unh-stat-card">
            <h3><?php _e('Queue Status', 'universal-notify-hub'); ?></h3>
            <div class="unh-stat-value"><?php echo number_format($queue_stats['pending']); ?></div>
            <div class="unh-stat-detail">
                <span class="unh-stat-processing"><?php echo number_format($queue_stats['processing']); ?> <?php _e('Processing', 'universal-notify-hub'); ?></span>
                <span class="unh-stat-completed"><?php echo number_format($queue_stats['completed']); ?> <?php _e('Completed', 'universal-notify-hub'); ?></span>
            </div>
        </div>

        <!-- Notification Stats -->
        <div class="unh-stat-card">
            <h3><?php _e('Notifications (30 Days)', 'universal-notify-hub'); ?></h3>
            <div class="unh-stat-value"><?php echo number_format($notification_stats->total); ?></div>
            <div class="unh-stat-detail">
                <span class="unh-stat-sent"><?php echo number_format($notification_stats->sent); ?> <?php _e('Sent', 'universal-notify-hub'); ?></span>
                <span class="unh-stat-failed"><?php echo number_format($notification_stats->failed); ?> <?php _e('Failed', 'universal-notify-hub'); ?></span>
            </div>
        </div>

        <!-- Success Rate -->
        <div class="unh-stat-card">
            <h3><?php _e('Success Rate', 'universal-notify-hub'); ?></h3>
            <div class="unh-stat-value">
                <?php 
                $rate = $notification_stats->total > 0 ? round(($notification_stats->sent / $notification_stats->total) * 100, 1) : 0;
                echo $rate . '%';
                ?>
            </div>
            <div class="unh-stat-detail">
                <span><?php _e('Last 30 days', 'universal-notify-hub'); ?></span>
            </div>
        </div>
    </div>

    <div class="unh-grid-2">
        <!-- Tokens by Platform -->
        <div class="unh-card">
            <h3><?php _e('Tokens by Platform', 'universal-notify-hub'); ?></h3>
            <div class="unh-chart">
                <?php foreach ($token_stats['by_platform'] as $platform => $count): ?>
                    <div class="unh-chart-bar">
                        <div class="unh-bar-label"><?php echo esc_html(ucfirst($platform)); ?></div>
                        <div class="unh-bar-fill" style="width: <?php echo ($count / $token_stats['total']) * 100; ?>%;"></div>
                        <div class="unh-bar-value"><?php echo number_format($count); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Tokens by Provider -->
        <div class="unh-card">
            <h3><?php _e('Tokens by Provider', 'universal-notify-hub'); ?></h3>
            <div class="unh-chart">
                <?php foreach ($token_stats['by_provider'] as $provider => $count): ?>
                    <div class="unh-chart-bar">
                        <div class="unh-bar-label"><?php echo esc_html(strtoupper($provider)); ?></div>
                        <div class="unh-bar-fill" style="width: <?php echo ($count / $token_stats['total']) * 100; ?>%;"></div>
                        <div class="unh-bar-value"><?php echo number_format($count); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="unh-card">
        <h3><?php _e('Quick Actions', 'universal-notify-hub'); ?></h3>
        <div class="unh-actions">
            <a href="<?php echo admin_url('admin.php?page=unh-tokens'); ?>" class="button button-primary">
                <?php _e('Manage Tokens', 'universal-notify-hub'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=unh-notifications'); ?>" class="button">
                <?php _e('Send Notification', 'universal-notify-hub'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=unh-settings'); ?>" class="button">
                <?php _e('Settings', 'universal-notify-hub'); ?>
            </a>
        </div>
    </div>
</div>
