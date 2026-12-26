<?php
/**
 * Partial: Admin Header
 * 
 * Variables:
 * @var bool $is_pro Whether PRO license is active
 */
if (!defined('ABSPATH')) exit;
?>
<div class="bf-header">
    <div class="bf-header-content">
        <div>
            <div class="bf-header-title">
                <span class="dashicons dashicons-admin-tools" style="font-size: 32px; margin-right: 10px;"></span>
                Maintenance Access Codes
                <?php if ($is_pro): ?>
                    <span class="bf-badge-header" style="background: rgb(16, 185, 129);">PRO</span>
                <?php endif; ?>
            </div>
            <p class="bf-header-subtitle">Put your site in maintenance mode and manage access codes</p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <!-- Clear Cache Button -->
            <form method="post" action="" style="margin:0;">
                <?php wp_nonce_field('bfcodes_admin_actions'); ?>
                <button type="submit" name="bfcodes_clear_cache" value="1" class="bf-btn-cache" title="Delete all cache (Codes, Rate Limiting, Notices)" data-confirm="Delete all caches? (Codes, Rate Limiting, Notices)">
                    <span class="dashicons dashicons-update"></span>
                    <span>Clear Cache</span>
                </button>
            </form>
            <a href="https://wordpress.needzz.ro/" target="_blank" class="bf-btn-outline" style="display:inline-flex;align-items:center;gap:8px;padding:8px 16px;color:white;border:1px solid rgba(255,255,255,0.5);backdrop-filter:blur(10px);background:rgba(255,255,255,0.1);text-decoration:none;border-radius:6px;font-weight:600;">
                <span class="dashicons dashicons-external"></span>
                View Product Page
            </a>
        </div>
    </div>
</div>
