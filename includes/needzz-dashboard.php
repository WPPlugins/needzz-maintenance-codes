<?php
if (!defined('ABSPATH')) {
	exit;
}

if (!function_exists('needzz_main_page')) {
	function needzz_main_page() {
		$plugins = array(
			array(
				'slug'      => 'needzz-sitewide-discounts',
				'name'      => 'NeedZZ Sitewide Discounts for WooCommerce',
				'desc'      => 'WooCommerce sale rules, badges, and cart prices.',
				'pro'       => function_exists('gfgd_is_pro') && gfgd_is_pro(),
				'installed' => function_exists('gfgd_is_pro'),
				'url'       => 'https://wordpress.needzz.ro/product/needzz-sitewide-discounts',
				'has_pro'   => true,
			),
			array(
				'slug'      => 'needzz-maintenance-codes',
				'name'      => 'NeedZZ Maintenance Codes',
				'desc'      => '503 maintenance mode with signed access codes.',
				'pro'       => function_exists('bfcodes_is_pro') && bfcodes_is_pro(),
				'installed' => function_exists('bfcodes_is_pro'),
				'url'       => 'https://wordpress.needzz.ro/product/needzz-maintenance-codes',
				'has_pro'   => true,
			),
			array(
				'slug'      => 'needzz-newsletter',
				'name'      => 'NeedZZ Newsletter',
				'desc'      => 'HTML newsletters with a send queue and unsubscribe links.',
				'pro'       => false,
				'installed' => defined('NEEDZZ_NEWSLETTER_VERSION'),
				'url'       => 'https://wordpress.needzz.ro/product/needzz-newsletter',
				'has_pro'   => false,
			),
		);

		echo '<div class="wrap"><h1>' . esc_html__('NeedZZ Dashboard', 'needzz-maintenance-codes') . '</h1>';
		echo '<p class="description">' . esc_html__('Manage NeedZZ plugins from one place.', 'needzz-maintenance-codes') . '</p>';
		echo '<div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:24px;">';

		foreach ($plugins as $plugin) {
			echo '<div style="background:#fff;border:1px solid #eee;padding:24px;width:320px;border-radius:12px;box-shadow:0 2px 8px #eee;">';
			echo '<h2 style="margin-top:0;">' . esc_html($plugin['name']) . '</h2>';
			echo '<p>' . esc_html($plugin['desc']) . '</p>';
			if ($plugin['pro']) {
				echo '<p><strong>' . esc_html__('Pro add-on active', 'needzz-maintenance-codes') . '</strong></p>';
			}
			if ($plugin['installed']) {
				echo '<a href="' . esc_url(admin_url('admin.php?page=' . $plugin['slug'])) . '" class="button button-primary">' . esc_html__('Open Settings', 'needzz-maintenance-codes') . '</a> ';
			}
			$link_text = ($plugin['has_pro'] && !$plugin['pro']) ? __('Pro add-on', 'needzz-maintenance-codes') : __('Product page', 'needzz-maintenance-codes');
			echo '<a href="' . esc_url($plugin['url']) . '" target="_blank" rel="noopener" class="button">' . esc_html($link_text) . '</a>';
			echo '</div>';
		}

		echo '</div></div>';
	}
}

if (!function_exists('needzz_admin_notices_anchor')) {
	/**
	 * WordPress admin JS moves .notice after the first .wrap h1/h2 (or .wp-header-end).
	 * Custom purple headers used an h1, so core notices landed inside the banner.
	 */
	function needzz_admin_notices_anchor($title) {
		echo '<h1 class="screen-reader-text">' . esc_html($title) . '</h1>';
		echo '<hr class="wp-header-end">';
	}
}

if (!function_exists('needzz_dashboard_page')) {
	function needzz_dashboard_page() {
		needzz_main_page();
	}
}
