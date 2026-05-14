<?php
/**
 * Tokens view
 *
 * @package Universal_Notify_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

$token_manager = new UNH_Token_Manager();

// Handle actions
if (isset($_POST['unh_action']) && isset($_POST['unh_nonce'])) {
    if (wp_verify_nonce($_POST['unh_nonce'], 'unh_token_action')) {
        $action = sanitize_text_field($_POST['unh_action']);
        
        if ($action === 'revoke' && isset($_POST['token_id'])) {
            $token_id = intval($_POST['token_id']);
            $result = $token_manager->revoke_token($token_id);
            if (!is_wp_error($result)) {
                echo '<div class="notice notice-success"><p>' . __('Token revoked successfully', 'universal-notify-hub') . '</p></div>';
            }
        }
    }
}

// Get filters
$status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$platform = isset($_GET['platform']) ? sanitize_text_field($_GET['platform']) : '';
$page = isset($_GET['paged']) ? intval($_GET['paged']) : 1;

// Get tokens
$tokens = $token_manager->get_tokens([
    'status' => $status,
    'platform' => $platform,
    'page' => $page,
    'per_page' => 20,
]);

$total = $token_manager->get_token_count($status);
?>

<div class="wrap unh-wrap">
    <h1><?php _e('Manage Tokens', 'universal-notify-hub'); ?></h1>

    <div class="unh-filters">
        <form method="get">
            <input type="hidden" name="page" value="unh-tokens">
            
            <select name="status">
                <option value=""><?php _e('All Status', 'universal-notify-hub'); ?></option>
                <option value="active" <?php selected($status, 'active'); ?>><?php _e('Active', 'universal-notify-hub'); ?></option>
                <option value="inactive" <?php selected($status, 'inactive'); ?>><?php _e('Inactive', 'universal-notify-hub'); ?></option>
                <option value="revoked" <?php selected($status, 'revoked'); ?>><?php _e('Revoked', 'universal-notify-hub'); ?></option>
            </select>

            <select name="platform">
                <option value=""><?php _e('All Platforms', 'universal-notify-hub'); ?></option>
                <option value="ios" <?php selected($platform, 'ios'); ?>><?php _e('iOS', 'universal-notify-hub'); ?></option>
                <option value="android" <?php selected($platform, 'android'); ?>><?php _e('Android', 'universal-notify-hub'); ?></option>
                <option value="web" <?php selected($platform, 'web'); ?>><?php _e('Web', 'universal-notify-hub'); ?></option>
                <option value="desktop" <?php selected($platform, 'desktop'); ?>><?php _e('Desktop', 'universal-notify-hub'); ?></option>
            </select>

            <button type="submit" class="button"><?php _e('Filter', 'universal-notify-hub'); ?></button>
        </form>
    </div>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php _e('ID', 'universal-notify-hub'); ?></th>
                <th><?php _e('User', 'universal-notify-hub'); ?></th>
                <th><?php _e('Platform', 'universal-notify-hub'); ?></th>
                <th><?php _e('Provider', 'universal-notify-hub'); ?></th>
                <th><?php _e('Device', 'universal-notify-hub'); ?></th>
                <th><?php _e('Status', 'universal-notify-hub'); ?></th>
                <th><?php _e('Last Used', 'universal-notify-hub'); ?></th>
                <th><?php _e('Actions', 'universal-notify-hub'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tokens)): ?>
                <tr>
                    <td colspan="8"><?php _e('No tokens found', 'universal-notify-hub'); ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($tokens as $token): ?>
                    <tr>
                        <td><?php echo esc_html($token->id); ?></td>
                        <td>
                            <?php 
                            $user = get_userdata($token->user_id);
                            echo $user ? esc_html($user->user_login) : __('Guest', 'universal-notify-hub');
                            ?>
                        </td>
                        <td><?php echo esc_html(ucfirst($token->platform)); ?></td>
                        <td><?php echo esc_html(strtoupper($token->provider)); ?></td>
                        <td><?php echo esc_html($token->device_name ?? '-'); ?></td>
                        <td>
                            <span class="unh-status unh-status-<?php echo esc_attr($token->status); ?>">
                                <?php echo esc_html(ucfirst($token->status)); ?>
                            </span>
                        </td>
                        <td><?php echo $token->last_used_at ? esc_html($token->last_used_at) : '-'; ?></td>
                        <td>
                            <?php if ($token->status === 'active'): ?>
                                <form method="post" style="display: inline;">
                                    <?php wp_nonce_field('unh_token_action', 'unh_nonce'); ?>
                                    <input type="hidden" name="unh_action" value="revoke">
                                    <input type="hidden" name="token_id" value="<?php echo esc_attr($token->id); ?>">
                                    <button type="submit" class="button button-small" onclick="return confirm('<?php _e('Are you sure you want to revoke this token?', 'universal-notify-hub'); ?>');">
                                        <?php _e('Revoke', 'universal-notify-hub'); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php
    // Pagination
    $total_pages = ceil($total / 20);
    if ($total_pages > 1):
    ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                echo paginate_links([
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo;', 'universal-notify-hub'),
                    'next_text' => __('&raquo;', 'universal-notify-hub'),
                    'total' => $total_pages,
                    'current' => $page,
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>
