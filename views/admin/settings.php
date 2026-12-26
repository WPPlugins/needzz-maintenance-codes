<?php
/**
 * View: Settings Tab
 * 
 * Variables:
 * @var int $cookie_hours Cookie duration hours
 * @var string $whitelist_ips Whitelisted IPs
 * @var string $allowed_paths Allowed paths
 */
if (!defined('ABSPATH')) exit;
?>
<div class="bf-card">
    <div class="bf-card-header">Advanced Settings</div>
    <div class="bf-card-body">
        <form method="post" action="" data-ajax="save-settings">
            <?php wp_nonce_field('bfcodes_admin_actions'); ?>

            <p>
                <label><strong>Cookie duration (hours):</strong></label><br>
                <input type="number" name="bfcodes_cookie_hours" value="<?php echo esc_attr($cookie_hours); ?>" min="1" max="720" style="width:100px;">
                <span class="description">How long the session remains valid after entering the code.</span>
            </p>

            <p>
                <label><strong>Whitelist IPs:</strong></label><br>
                <textarea name="bfcodes_whitelist_ips" rows="4" style="width:100%;max-width:500px;" placeholder="192.168.1.1&#10;10.0.0.1"><?php echo esc_textarea($whitelist_ips); ?></textarea>
                <span class="description">IPs that have access without code (one IP per line).</span>
            </p>

            <p>
                <label><strong>Allowed paths:</strong></label><br>
                <textarea name="bfcodes_allowed_paths" rows="4" style="width:100%;max-width:500px;" placeholder="/contact&#10;/about"><?php echo esc_textarea($allowed_paths); ?></textarea>
                <span class="description">URLs accessible without code (one path per line, ex: /contact).</span>
            </p>

            <p><button type="submit" class="button button-primary">Save Settings</button></p>
        </form>
    </div>
</div>
