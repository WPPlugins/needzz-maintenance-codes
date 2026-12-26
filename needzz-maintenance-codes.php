<?php
/**
 * Plugin Name: NeedZZ Maintenance Codes
 * Plugin URI: https://wordpress.needzz.ro/product/needzz-maintenance-codes
 * Description: Maintenance mode that chosen visitors can unlock with an access code: usage limits per code, shareable links, bulk import and CSV export.
 * Version: 2.3.0
 * Author: NeedZZ
 * Author URI: https://wordpress.needzz.ro
 * Text Domain: needzz-maintenance-codes
 * Requires PHP: 8.0
 * Requires at least: 6.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) exit;

// The renamed plugin shares constants and classes with the old wp-* plugin. It loads first alphabetically,
// so also check the active plugin lists, which are available before plugins load.
$needzz_maintenance_codes_legacy_plugin = 'wp-maintenance-codes/wp-maintenance-codes.php';
$needzz_maintenance_codes_legacy_sitewide = function_exists('get_site_option') ? (array) get_site_option('active_sitewide_plugins', array()) : array();
$needzz_maintenance_codes_legacy_active = defined('BFCODES_VERSION')
    || class_exists('Maintenance_Access_Codes', false)
    || (function_exists('get_option') && in_array($needzz_maintenance_codes_legacy_plugin, (array) get_option('active_plugins', array()), true))
    || (function_exists('is_multisite') && is_multisite() && isset($needzz_maintenance_codes_legacy_sitewide[$needzz_maintenance_codes_legacy_plugin]));
if ($needzz_maintenance_codes_legacy_active) {
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-error"><p>' . esc_html__('NeedZZ Maintenance Codes cannot run while the old wp-maintenance-codes plugin is active. Deactivate wp-maintenance-codes first.', 'needzz-maintenance-codes') . '</p></div>';
    } );
    unset($needzz_maintenance_codes_legacy_plugin, $needzz_maintenance_codes_legacy_sitewide, $needzz_maintenance_codes_legacy_active);
    return;
}
unset($needzz_maintenance_codes_legacy_plugin, $needzz_maintenance_codes_legacy_sitewide, $needzz_maintenance_codes_legacy_active);

// Define plugin constants
if (!defined('BFCODES_VERSION')) {
	define('BFCODES_VERSION', '2.3.0');
}
if (!defined('BFCODES_PATH')) {
	define('BFCODES_PATH', plugin_dir_path(__FILE__));
}
if (!defined('BFCODES_URL')) {
	define('BFCODES_URL', plugin_dir_url(__FILE__));
}
if (!defined('BFCODES_FILE')) {
	define('BFCODES_FILE', __FILE__);
}
if (!defined('BFCODES_BASENAME')) {
	define('BFCODES_BASENAME', plugin_basename(__FILE__));
}
if (!defined('BFCODES_DB_VERSION')) {
	define('BFCODES_DB_VERSION', '2.0');
}
if (!defined('BFCODES_PAGE')) {
	// Slug of the plugin's admin page
	define('BFCODES_PAGE', 'needzz-maintenance-codes');
}

// Includes
require_once BFCODES_PATH . 'includes/needzz-dashboard.php';
require_once BFCODES_PATH . 'includes/class-codes-cache.php';
require_once BFCODES_PATH . 'includes/trait-admin.php';
require_once BFCODES_PATH . 'includes/trait-frontend.php';
require_once BFCODES_PATH . 'includes/ViewRenderer.php';
require_once BFCODES_PATH . 'includes/admin-settings-page.php';

if (!function_exists('bfcodes_is_pro')) {
	/**
	 * Whether the separate NeedZZ Maintenance Codes Pro add-on is installed and running.
	 * Every feature of this plugin works without it; the add-on only adds its own features
	 * through the bfcodes_* hooks.
	 *
	 * @return bool
	 */
	function bfcodes_is_pro() {
		return (bool) apply_filters('bfcodes_pro_active', false);
	}
}

if (!function_exists('bfcodes_elementor_active')) {
	function bfcodes_elementor_active() {
		return class_exists('\Elementor\Plugin');
	}
}

if (!function_exists('bfcodes_parse_elementor_template_id')) {
	function bfcodes_parse_elementor_template_id($html) {
		if (preg_match('/\[elementor-template\s+id=["\']?(\d+)["\']?\]/i', (string) $html, $matches)) {
			return (int) $matches[1];
		}
		return 0;
	}
}

require_once BFCODES_PATH . 'src/RateLimiter.php';

// Main plugin class
class BFCodes_Plugin {
	const TABLE_NAME_SUFFIX = 'bfcodes_codes';

	private static $instance = null;

	public static function instance() {
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	// Use traits for admin and frontend logic
	use BFCodes_Admin;
	use BFCodes_Frontend;

	private function __construct() {
		register_activation_hook(BFCODES_FILE, array($this, 'activate'));
		register_deactivation_hook(BFCODES_FILE, array($this, 'deactivate'));

		// Admin hooks
		add_action('admin_menu', array($this, 'admin_menu'));
		add_action('admin_init', array($this, 'handle_post'));
		add_action('admin_enqueue_scripts', array($this, 'admin_assets'));

		// AJAX handlers
		add_action('wp_ajax_bfcodes_generate_codes', array($this, 'ajax_generate_codes'));
		add_action('wp_ajax_bfcodes_add_manual_code', array($this, 'ajax_add_manual_code'));
		add_action('wp_ajax_bfcodes_toggle_code', array($this, 'ajax_toggle_code'));
		add_action('wp_ajax_bfcodes_delete_code', array($this, 'ajax_delete_code'));
		add_action('wp_ajax_bfcodes_save_settings', array($this, 'ajax_save_settings'));
		add_action('wp_ajax_bfcodes_save_maintenance_mode', array($this, 'ajax_save_maintenance_mode'));
		add_action('wp_ajax_bfcodes_save_maintenance_html', array($this, 'ajax_save_maintenance_html'));
		add_action('wp_ajax_bfcodes_maintenance_preview', array($this, 'ajax_maintenance_preview'));
		add_action('wp_ajax_bfcodes_elementor_editor', array($this, 'ajax_elementor_editor'));

		add_shortcode('bfcodes_form', array($this, 'access_form_shortcode'));

		// Before frontend_enforcement(), so an updated site stays in maintenance mode.
		add_action('init', array($this, 'maybe_upgrade'), 0);
		add_action('init', array($this, 'frontend_enforcement'), 1);
	}

	public function activate() {
		$this->migrate_old_names();
		$this->install();
	}

	/**
	 * Runs once after an update that changes the stored data.
	 */
	public function maybe_upgrade() {
		if (BFCODES_DB_VERSION !== get_option('bfcodes_db_version')) {
			$this->activate();
		}
	}

	/**
	 * Releases before 2.3.0 used a two-letter "bf" prefix. Renames their options so no setting is lost.
	 */
	private function migrate_old_names() {
		$old = 'bf_';

		foreach (array('maintenance_mode', 'maintenance_html', 'maintenance_html_backup', 'cookie_hours', 'whitelist_ips', 'allowed_paths', 'content_source', 'elementor_template_id') as $name) {
			$value = get_option($old . $name, null);
			if (null === $value) {
				continue;
			}
			if (false !== strpos($name, 'maintenance_html')) {
				$value = str_replace('[' . $old . 'form]', '[bfcodes_form]', (string) $value);
			}
			add_option('bfcodes_' . $name, $value);
			delete_option($old . $name);
		}
		delete_option($old . 'db_version');
	}

	/**
	 * Copies the codes from the table used before 2.3.0, and drops that table only once every row is in the new one.
	 *
	 * @return bool False if the copy did not finish, so it is tried again.
	 */
	private function migrate_old_table() {
		global $wpdb;
		$old_table = $wpdb->prefix . 'bf_codes';
		$new_table = $this->get_table_name();
		if (!$this->table_exists($old_table)) {
			return true;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-time move of the plugin's own table.
		$wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (id, code, code_hash, used, max_uses, used_by, expires_at, created_at) SELECT id, code, code_hash, used, max_uses, used_by, expires_at, created_at FROM %i',
				$new_table,
				$old_table
			)
		);
		$missing = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i o LEFT JOIN %i n ON n.code = o.code WHERE n.id IS NULL', $old_table, $new_table));
		if (null === $missing || (int) $missing > 0) {
			return false;
		}
		$wpdb->query($wpdb->prepare('DROP TABLE %i', $old_table));
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		return true;
	}

	private function table_exists($table) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check.
		return $table === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
	}

	private function install() {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE_NAME_SUFFIX;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table (
		  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		  code varchar(140) NOT NULL,
		  code_hash varchar(255) NOT NULL,
		  used smallint(5) unsigned NOT NULL DEFAULT 0,
		  max_uses smallint(5) unsigned NOT NULL DEFAULT 1,
		  used_by text DEFAULT NULL,
		  expires_at datetime DEFAULT NULL,
		  created_at datetime DEFAULT CURRENT_TIMESTAMP,
		  PRIMARY KEY  (id),
		  UNIQUE KEY code (code)
		) $charset_collate;";

		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		dbDelta($sql);

		if ($this->migrate_old_table()) {
			update_option('bfcodes_db_version', BFCODES_DB_VERSION);
		}
		add_option('bfcodes_maintenance_mode', 'off');
		add_option('bfcodes_maintenance_html', '<div style="text-align:center;padding:40px;font-family:Arial,Helvetica,sans-serif"><h1>Site Under Maintenance</h1><p>We\'ll be back soon!</p></div>');
		add_option('bfcodes_cookie_hours', 8);

		// Older versions scheduled a license check here; licensing now lives in the Pro add-on.
		wp_clear_scheduled_hook('bf_cron_validate_license');
	}

	public function deactivate() {
		// Clear cron
		wp_clear_scheduled_hook('bf_cron_validate_license');
	}

	public function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME_SUFFIX;
	}
}

// Initialize plugin
BFCodes_Plugin::instance();

