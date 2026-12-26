<?php
/**
 * Partial: Navigation Tabs
 * 
 * Variables:
 * @var bool $is_pro Whether the Pro add-on is active
 * @var int $codes_count Number of codes
 */
if (!defined('ABSPATH')) exit;
?>
<ul class="bf-nav-tabs" role="tablist">
    <li class="bf-nav-item">
        <a href="#maintenance" data-tab="maintenance" class="bf-nav-link active">
            <span class="dashicons dashicons-admin-tools"></span>
            Maintenance
        </a>
    </li>
    <li class="bf-nav-item">
        <a href="#codes" data-tab="codes" class="bf-nav-link">
            <span class="dashicons dashicons-tickets-alt"></span>
            Codes <span class="bf-tab-badge"><?php echo esc_html($codes_count); ?></span>
        </a>
    </li>
    <li class="bf-nav-item">
        <a href="#settings" data-tab="settings" class="bf-nav-link">
            <span class="dashicons dashicons-admin-generic"></span>
            Settings
        </a>
    </li>
    <?php do_action('bfcodes_admin_nav_tabs'); ?>
</ul>
