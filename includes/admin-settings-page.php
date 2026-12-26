<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Queries on the plugin's own codes table; reads are live by design.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
/**
 * Admin Settings Page Renderer - MVC Refactored v2.0
 * Last updated: 2025-11-04 12:30
 */
class BFCodes_Admin_Page {

    public static function render() {
        // Data preparation
        $is_pro = bfcodes_is_pro();
        $mode = get_option('bfcodes_maintenance_mode', 'off');
        $html = get_option('bfcodes_maintenance_html', '');
        $cookie_hours = get_option('bfcodes_cookie_hours', 24);
        $whitelist_ips = get_option('bfcodes_whitelist_ips', '');
        $allowed_paths = get_option('bfcodes_allowed_paths', '');

        global $wpdb;
        $table = $wpdb->prefix . 'bfcodes_codes';
        $codes = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i ORDER BY created_at DESC', $table));

        ?>
        <div class="wrap bf-codes-admin">
            <?php
            needzz_admin_notices_anchor(__('Maintenance Access Codes', 'needzz-maintenance-codes'));
            BFCodes_View_Renderer::partial('admin-notices', []);
            BFCodes_View_Renderer::partial('admin-header', ['is_pro' => $is_pro]);
            BFCodes_View_Renderer::partial('nav-tabs', [
                'is_pro' => $is_pro,
                'codes_count' => self::get_codes_count()
            ]);
            ?>

            <div class="bf-tab-content">
                <div id="tab-maintenance" class="bf-tab-panel active">
                    <?php BFCodes_View_Renderer::render('admin/maintenance', [
                        'mode' => $mode,
                        'html' => $html,
                        'is_pro' => $is_pro,
                        'has_elementor' => bfcodes_elementor_active(),
                        'content_source' => get_option('bfcodes_content_source', 'editor'),
                        'template_id' => (int) get_option('bfcodes_elementor_template_id', 0) ?: bfcodes_parse_elementor_template_id($html),
                    ]); ?>
                </div>

                <div id="tab-codes" class="bf-tab-panel">
                    <?php BFCodes_View_Renderer::render('admin/codes', [
                        'is_pro' => $is_pro,
                        'codes' => $codes
                    ]); ?>
                </div>

                <div id="tab-settings" class="bf-tab-panel">
                    <?php BFCodes_View_Renderer::render('admin/settings', [
                        'is_pro' => $is_pro,
                        'cookie_hours' => $cookie_hours,
                        'whitelist_ips' => $whitelist_ips,
                        'allowed_paths' => $allowed_paths
                    ]); ?>
                </div>

                <?php
                /**
                 * Lets the Pro add-on print its own tab panels (analytics, license).
                 * Each panel is a div#tab-{name}.bf-tab-panel with a matching link printed on bfcodes_admin_nav_tabs.
                 */
                do_action('bfcodes_admin_tab_panels');
                ?>
            </div>
        </div>

        <?php
        BFCodes_View_Renderer::partial('admin-footer', []);
    }

    private static function get_codes_count() {
        global $wpdb;
        $table = $wpdb->prefix . 'bfcodes_codes';
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', $table));
    }
}
