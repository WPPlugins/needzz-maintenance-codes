<?php
/**
 * Partial: Admin Notices
 * 
 * Displays transient admin notices
 */
if (!defined('ABSPATH')) exit;

$notice = get_transient('bfcodes_admin_notice');
if ($notice) {
    echo '<div class="notice notice-' . esc_attr($notice['type']) . ' is-dismissible"><p>' . esc_html($notice['message']) . '</p></div>';
    delete_transient('bfcodes_admin_notice');
}
