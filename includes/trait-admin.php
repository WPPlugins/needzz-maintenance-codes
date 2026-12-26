<?php
if (!defined('ABSPATH')) exit;

// The codes live in the plugin's own table ({prefix}bfcodes_codes); reads are live by design.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Trait containing admin/backend logic for BF Codes.
 */
trait BFCodes_Admin {

	/** @var string Hook suffix of the plugin page. */
	private $page_hook = '';

	/**
	 * Admin menu
	 */
	public function admin_menu() {
		// Ensure Needzz top-level menu exists only once
		global $admin_page_hooks;
		if (!isset($admin_page_hooks['needzz-main'])) {
			add_menu_page(
				__('NeedZZ','needzz-maintenance-codes'),
				__('NeedZZ','needzz-maintenance-codes'),
				'manage_options',
				'needzz-main',
				'needzz_main_page',
				'dashicons-star-filled',
				55
			);

			// Change first submenu to "Dashboard"
			add_submenu_page(
				'needzz-main',
				__('Dashboard','needzz-maintenance-codes'),
				__('Dashboard','needzz-maintenance-codes'),
				'manage_options',
				'needzz-main',
				'needzz_main_page'
			);
		}
		// Add this plugin as submenu
		$this->page_hook = (string) add_submenu_page(
			'needzz-main',
			__('Maintenance','needzz-maintenance-codes'),
			__('Maintenance','needzz-maintenance-codes'),
			'manage_options',
			BFCODES_PAGE,
			array($this, 'settings_page')
		);
	}
	public function settings_page() {
		BFCodes_Admin_Page::render();
	}

	/**
	 * Enqueue admin assets
	 */
	public function admin_assets($hook) {
		if ('' === $this->page_hook || $hook !== $this->page_hook) return;

		add_filter('wp_default_editor', static function () {
			return 'tinymce';
		});

		wp_enqueue_media();
		wp_enqueue_editor();

		wp_enqueue_style('bfcodes-admin', BFCODES_URL . 'assets/css/admin.css', [], BFCODES_VERSION);
		wp_enqueue_script('bfcodes-tabs', BFCODES_URL . 'assets/js/tabs.js', [], BFCODES_VERSION, true);
		wp_enqueue_script('bfcodes-admin', BFCODES_URL . 'assets/js/admin.js', ['jquery'], BFCODES_VERSION, true);

		wp_localize_script('bfcodes-admin', 'BFCodes', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('bfcodes_admin_nonce'),
			'is_pro' => bfcodes_is_pro() ? 1 : 0,
			'has_elementor' => bfcodes_elementor_active() ? 1 : 0,
			'elementor_install_url' => admin_url('plugin-install.php?s=elementor&tab=search&type=term'),
		]);

		// Lets the Pro add-on enqueue its own admin assets on this page.
		do_action('bfcodes_admin_enqueue_assets');
	}

	/**
	 * Handle POST actions
	 */
	public function handle_post() {
		if (!is_admin()) return;
		if (!current_user_can('manage_options')) return;
		if (!isset($_POST['bfcodes_action']) && !isset($_POST['bfcodes_toggle_maintenance']) && !isset($_POST['bfcodes_settings_save']) && !isset($_POST['bfcodes_maintenance_html']) && empty($_POST['bfcodes_manual_code']) && empty($_POST['bfcodes_generate_n']) && empty($_POST['bfcodes_export_csv']) && empty($_POST['bfcodes_delete_id']) && empty($_POST['bfcodes_toggle_used_id']) && empty($_POST['bfcodes_import_list']) && !isset($_POST['bfcodes_clear_cache'])) return;

		if (!check_admin_referer('bfcodes_admin_actions')) return;

		global $wpdb;
		$table = $this->get_table_name();

		// Clear all caches
		if (isset($_POST['bfcodes_clear_cache'])) {
			$this->clear_all_caches();
			return;
		}

		// Toggle maintenance
		if (isset($_POST['bfcodes_toggle_maintenance'])) {
			$mode = ($_POST['bfcodes_toggle_maintenance'] === 'on') ? 'on' : 'off';
			update_option('bfcodes_maintenance_mode', $mode);
			$this->add_admin_notice('Maintenance: ' . esc_html($mode), 'success');
		}

		// Save maintenance HTML
		if (isset($_POST['bfcodes_maintenance_html'])) {
			$content = wp_kses(wp_unslash($_POST['bfcodes_maintenance_html']), $this->allowed_page_html());
			update_option('bfcodes_maintenance_html', $content);
			$this->add_admin_notice(__('Maintenance content saved.','needzz-maintenance-codes'), 'success');
		}

		// Save settings
		if (isset($_POST['bfcodes_settings_save'])) {
			{
				$hours = isset($_POST['bfcodes_cookie_hours']) ? max(1, intval($_POST['bfcodes_cookie_hours'])) : 8;
				update_option('bfcodes_cookie_hours', $hours);

				$ips = isset($_POST['bfcodes_whitelist_ips']) ? trim(sanitize_textarea_field(wp_unslash($_POST['bfcodes_whitelist_ips']))) : '';
				update_option('bfcodes_whitelist_ips', $ips);

				$paths = isset($_POST['bfcodes_allowed_paths']) ? trim(sanitize_textarea_field(wp_unslash($_POST['bfcodes_allowed_paths']))) : '';
				update_option('bfcodes_allowed_paths', $paths);

				$this->add_admin_notice(__('Settings saved.','needzz-maintenance-codes'), 'success');
			}
		}

		// Add manual code
		if (!empty($_POST['bfcodes_manual_code'])) {
			$code = sanitize_text_field(wp_unslash($_POST['bfcodes_manual_code']));
			$max_uses = isset($_POST['bfcodes_max_uses']) ? intval($_POST['bfcodes_max_uses']) : 1;
			$expires = !empty($_POST['bfcodes_expires_at']) ? sanitize_text_field(wp_unslash($_POST['bfcodes_expires_at'])) : null;
			$hash = password_hash($code, PASSWORD_DEFAULT);
			$wpdb->insert($table, [
				'code' => $code,
				'code_hash' => $hash,
				'max_uses' => $max_uses,
				'expires_at' => $expires
			], ['%s','%s','%d','%s']);
			$this->add_admin_notice('Code added: ' . esc_html($code), 'success');
		}

		// Bulk generate
		if (!empty($_POST['bfcodes_generate_n'])) {
			$n = intval($_POST['bfcodes_generate_n']);
			if ($n < 1) $n = 1;
			if ($n > 1000) $n = 1000;
			$generated = [];
			for ($i=0;$i<$n;$i++){
				$code = 'BF-' . strtoupper(bin2hex(random_bytes(3))) . '-' . wp_rand(1000,20000);
				$hash = password_hash($code, PASSWORD_DEFAULT);
				$wpdb->insert($table, [
					'code' => $code,
					'code_hash' => $hash,
					'max_uses' => 1
				], ['%s','%s','%d']);
				if ($wpdb->insert_id) $generated[] = $code;
			}
			if (!empty($generated)){
				$csv = implode("\n", $generated);
				$this->add_admin_notice('Generated: ' . count($generated) . ' codes. <br><textarea cols="60" rows="8" readonly>' . esc_textarea($csv) . '</textarea>', 'success');
			}
		}

		// Bulk import
		if (!empty($_POST['bfcodes_import_list'])) {
			{
				$list = explode("\n", str_replace(["\r\n","\r"], "\n", sanitize_textarea_field(wp_unslash($_POST['bfcodes_import_list']))));
				$default_uses = isset($_POST['bfcodes_import_max_uses']) ? max(1, intval($_POST['bfcodes_import_max_uses'])) : 1;
				$default_expires = !empty($_POST['bfcodes_import_expires_at']) ? sanitize_text_field(wp_unslash($_POST['bfcodes_import_expires_at'])) : null;
				$ok = 0; $dup = 0;
				foreach ($list as $line) {
					$code = trim($line);
					if ($code === '') continue;
					$hash = password_hash($code, PASSWORD_DEFAULT);
					$res = $wpdb->insert($table, [
						'code' => $code,
						'code_hash' => $hash,
						'max_uses' => $default_uses,
						'expires_at' => $default_expires
					], ['%s','%s','%d','%s']);
					if ($res) $ok++; else $dup++;
				}
				$this->add_admin_notice('Import: ' . intval($ok) . ' added, ' . intval($dup) . ' duplicates/skipped.', 'success');
			}
		}

		// Delete code
		if (!empty($_POST['bfcodes_delete_id'])) {
			$id = intval($_POST['bfcodes_delete_id']);
			$wpdb->delete($table, ['id' => $id], ['%d']);
			$this->add_admin_notice('Code #' . $id . ' deleted.', 'success');
		}

		// Export CSV
		if (!empty($_POST['bfcodes_export_csv'])) {
			{
				$rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i ORDER BY created_at DESC', $table));
				$csv_lines = [];
				$csv_lines[] = 'id,code,used,max_uses,expires_at,created_at';
				foreach ($rows as $r) {
					$csv_lines[] = implode(',', [
						$r->id,
						'"' . str_replace('"','""',$r->code) . '"',
						$r->used,
						$r->max_uses,
						$r->expires_at ?: '',
						$r->created_at
					]);
				}
				$csv = implode("\n", $csv_lines);
				header('Content-Type: text/csv');
				header('Content-Disposition: attachment; filename="bfcodes_export_' . wp_date('Y-m-d') . '.csv"');
				echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a text/csv download, not HTML.
				exit;
			}
		}

		// Toggle used/unused
		if (!empty($_POST['bfcodes_toggle_used_id'])) {
			$id = intval($_POST['bfcodes_toggle_used_id']);
			$row = $wpdb->get_row($wpdb->prepare('SELECT used, max_uses FROM %i WHERE id = %d', $table, $id));
			if ($row) {
				$new = ($row->used > 0) ? 0 : 1;
				$wpdb->update($table, ['used' => $new], ['id' => $id], ['%d'], ['%d']);
				$this->add_admin_notice('Cod #' . $id . ' set used=' . $new . '.', 'success');
			}
		}

	}

	/**
	 * AJAX: Render maintenance preview (full frontend replica)
	 */
	public function ajax_maintenance_preview() {
		// Verify nonce
		if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'bfcodes_preview_nonce')) {
			wp_die('Invalid nonce');
		}

		// Check permissions
		if (!current_user_can('manage_options')) {
			wp_die('Insufficient permissions');
		}

		// Get maintenance HTML
		$html = get_option('bfcodes_maintenance_html', '<div style="text-align:center;padding:40px;font-family:Arial,sans-serif"><h1>Site under maintenance</h1><p>We will be back soon!</p></div>');

		$template_id = (int) get_option('bfcodes_elementor_template_id', 0);
		$html_template_id = bfcodes_parse_elementor_template_id($html);
		if (!$template_id) {
			$template_id = $html_template_id;
		}
		$has_elementor = bfcodes_elementor_active() && $template_id > 0 && (
			get_option('bfcodes_content_source', 'editor') === 'elementor' || $html_template_id === $template_id
		);

		if ($has_elementor) {
			\Elementor\Plugin::instance()->frontend->register_styles();
			\Elementor\Plugin::instance()->frontend->register_scripts();
			\Elementor\Plugin::instance()->frontend->enqueue_styles();
			\Elementor\Plugin::instance()->frontend->enqueue_scripts();
		}

		// Start output with proper HTML structure
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo('charset'); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<meta name="robots" content="noindex, nofollow">
			<title><?php echo esc_html(get_bloginfo('name')); ?> - <?php esc_html_e('Maintenance Preview', 'needzz-maintenance-codes'); ?></title>
			<?php
			wp_head();
			?>
		</head>
		<body <?php body_class('bf-maintenance-preview'); ?>>
			<?php
			// Same output as the public maintenance page
			if ($has_elementor) {
				echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($template_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built and escaped by Elementor.
			} else {
				echo wp_kses($this->page_content($html), $this->allowed_page_html());
			}
			wp_footer();
			?>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * AJAX: create/open Elementor template or switch back to WP editor
	 */
	public function ajax_elementor_editor() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions', 'needzz-maintenance-codes')]);
		}
		$op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : 'open';

		if ($op === 'disconnect') {
			$backup = get_option('bfcodes_maintenance_html_backup', '');
			if ($backup !== '') {
				update_option('bfcodes_maintenance_html', $backup);
			}
			update_option('bfcodes_content_source', 'editor');
			wp_send_json_success(['message' => __('Switched to WordPress editor.', 'needzz-maintenance-codes')]);
		}

		if (!bfcodes_elementor_active()) {
			wp_send_json_error([
				'message' => __('Install and activate Elementor (free) to design this page.', 'needzz-maintenance-codes'),
				'install_url' => admin_url('plugin-install.php?s=elementor&tab=search&type=term'),
			]);
		}

		$template_id = $this->ensure_elementor_template();
		if (!$template_id) {
			wp_send_json_error(['message' => __('Could not create the Elementor page.', 'needzz-maintenance-codes')]);
		}

		wp_send_json_success([
			'url' => admin_url('post.php?post=' . $template_id . '&action=elementor'),
		]);
	}

	/**
	 * Dedicated Elementor document for the maintenance page.
	 */
	private function ensure_elementor_template() {
		$html = (string) get_option('bfcodes_maintenance_html', '');
		$template_id = (int) get_option('bfcodes_elementor_template_id', 0);
		$html_id = bfcodes_parse_elementor_template_id($html);
		if (!$template_id && $html_id) {
			$template_id = $html_id;
		}

		if ($template_id && get_post_status($template_id)) {
			update_option('bfcodes_elementor_template_id', $template_id);
		} else {
			$post_type = post_type_exists('elementor_library') ? 'elementor_library' : 'page';
			$template_id = (int) wp_insert_post([
				'post_title'  => __('NeedZZ Maintenance Page', 'needzz-maintenance-codes'),
				'post_status' => 'publish',
				'post_type'   => $post_type,
				'post_content'=> '',
			]);
			if ($template_id < 1) {
				return 0;
			}
			update_post_meta($template_id, '_elementor_edit_mode', 'builder');
			update_post_meta($template_id, '_elementor_template_type', 'page');
			if ($post_type === 'page') {
				update_post_meta($template_id, '_wp_page_template', 'elementor_canvas');
			}
			update_option('bfcodes_elementor_template_id', $template_id);
		}

		$existing_data = get_post_meta($template_id, '_elementor_data', true);
		$seed_html = $html;
		if ($html_id) {
			$seed_html = '';
		}
		if ((empty($existing_data) || $existing_data === '[]') && $seed_html !== '') {
			$this->seed_elementor_html_widget($template_id, $seed_html);
		}

		if (!$html_id && $html !== '') {
			update_option('bfcodes_maintenance_html_backup', $html);
		}

		update_option('bfcodes_content_source', 'elementor');
		update_option('bfcodes_maintenance_html', '[elementor-template id="' . $template_id . '"]');

		return $template_id;
	}

	private function seed_elementor_html_widget($template_id, $html) {
		$sid = substr(md5('bf-sec-' . $template_id), 0, 7);
		$cid = substr(md5('bf-col-' . $template_id), 0, 7);
		$wid = substr(md5('bf-html-' . $template_id), 0, 7);
		$data = [[
			'id' => $sid,
			'elType' => 'section',
			'isInner' => false,
			'settings' => [],
			'elements' => [[
				'id' => $cid,
				'elType' => 'column',
				'isInner' => false,
				'settings' => ['_column_size' => 100],
				'elements' => [[
					'id' => $wid,
					'elType' => 'widget',
					'widgetType' => 'html',
					'settings' => ['html' => $html],
					'elements' => [],
				]],
			]],
		]];
		update_post_meta($template_id, '_elementor_data', wp_slash(wp_json_encode($data)));
	}

	/**
	 * Add admin notice
	 */
	private function add_admin_notice($message, $type = 'success') {
		set_transient('bfcodes_admin_notice', ['message' => $message, 'type' => $type], 30);
	}

	/**
	 * Clear all caches (codes cache, rate limiting, admin notices)
	 */
	private function clear_all_caches() {
		global $wpdb;

		// Clear plugin runtime cache
		BFCodes_Cache::invalidate();

		// Clear rate limiting and admin notice transients
		foreach (['_transient_bfcodes_rate_limit_', '_transient_timeout_bfcodes_rate_limit_', '_transient_bfcodes_admin_notice', '_transient_timeout_bfcodes_admin_notice'] as $transient_prefix) {
			$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like($transient_prefix) . '%'));
		}

		// Clear WordPress object cache if available
		if (function_exists('wp_cache_flush')) {
			wp_cache_flush();
		}

		$this->add_admin_notice(__('Cache cleared successfully! (Codes, Rate Limiting, Notices)','needzz-maintenance-codes'), 'success');
	}

	/**
	 * AJAX: Generate Codes
	 */
	public function ajax_generate_codes() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$count = isset($_POST['count']) ? intval($_POST['count']) : 10;
		$length = isset($_POST['length']) ? intval($_POST['length']) : 8;
		$max_uses = isset($_POST['max_uses']) ? intval($_POST['max_uses']) : 1;

		if ($count < 1) $count = 1;
		if ($count > 1000) $count = 1000;
		if ($length < 4) $length = 4;
		if ($length > 20) $length = 20;
		if ($max_uses < 1) $max_uses = 1;

		global $wpdb;
		$table = $this->get_table_name();
		$generated = [];

		// Characters without ambiguous ones (0,O,1,I,l)
		$chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

		for ($i = 0; $i < $count; $i++) {
			$code = '';
			for ($j = 0; $j < $length; $j++) {
				$code .= $chars[wp_rand(0, strlen($chars) - 1)];
			}

			$hash = password_hash($code, PASSWORD_DEFAULT);
			$result = $wpdb->insert($table, [
				'code' => $code,
				'code_hash' => $hash,
				'max_uses' => $max_uses,
				'used' => 0
			], ['%s', '%s', '%d', '%d']);

			if ($result) {
				$generated[] = $code;
			}
		}

		if (!empty($generated)) {
			// Get the newly created codes with full data
			$codes_data = [];
			foreach ($generated as $code) {
				$code_info = $wpdb->get_row($wpdb->prepare(
					'SELECT * FROM %i WHERE code = %s ORDER BY id DESC LIMIT 1',
					$table,
					$code
				), ARRAY_A);

				if ($code_info) {
					$codes_data[] = [
						'id' => $code_info['id'],
						'code' => $code_info['code'],
						'max_uses' => $code_info['max_uses'],
						'used' => $code_info['used'],
						'created' => $code_info['created_at']
					];
				}
			}

			wp_send_json_success([
				/* translators: %d: number of codes generated */
				'message' => sprintf(__('Generated %d codes successfully!', 'needzz-maintenance-codes'), count($generated)),
				'codes' => $generated,
				'codes_data' => $codes_data,
				'count' => count($generated)
			]);
		} else {
			wp_send_json_error(['message' => __('Failed to generate codes.', 'needzz-maintenance-codes')]);
		}
	}

	/**
	 * AJAX: Add Manual Code
	 */
	public function ajax_add_manual_code() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';
		$max_uses = isset($_POST['max_uses']) ? intval($_POST['max_uses']) : 1;

		if (empty($code)) {
			wp_send_json_error(['message' => __('Code cannot be empty.', 'needzz-maintenance-codes')]);
		}

		global $wpdb;
		$table = $this->get_table_name();
		$hash = password_hash($code, PASSWORD_DEFAULT);

		$result = $wpdb->insert($table, [
			'code' => $code,
			'code_hash' => $hash,
			'max_uses' => $max_uses,
			'used' => 0
		], ['%s', '%s', '%d', '%d']);

		if ($result) {
			$code_id = $wpdb->insert_id;
			$code_info = $wpdb->get_row($wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d',
				$table,
				$code_id
			), ARRAY_A);

			wp_send_json_success([
				/* translators: %s: the access code */
				'message' => sprintf(__('Code "%s" added successfully!', 'needzz-maintenance-codes'), $code),
				'code_data' => [
					'id' => $code_info['id'],
					'code' => $code_info['code'],
					'max_uses' => $code_info['max_uses'],
					'used' => $code_info['used'],
					'created' => $code_info['created_at']
				]
			]);
		} else {
			wp_send_json_error(['message' => __('Failed to add code. It may already exist.', 'needzz-maintenance-codes')]);
		}
	}

	/**
	 * AJAX: Delete Code
	 */
	public function ajax_delete_code() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

		if ($id <= 0) {
			wp_send_json_error(['message' => __('Invalid code ID.', 'needzz-maintenance-codes')]);
		}

		global $wpdb;
		$table = $this->get_table_name();
		$result = $wpdb->delete($table, ['id' => $id], ['%d']);

		if ($result) {
			/* translators: %d: code ID */
			wp_send_json_success(['message' => sprintf(__('Code #%d deleted successfully!', 'needzz-maintenance-codes'), $id)]);
		} else {
			wp_send_json_error(['message' => __('Failed to delete code.', 'needzz-maintenance-codes')]);
		}
	}

	/**
	 * AJAX: Toggle Code Used Status
	 */
	public function ajax_toggle_code() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

		if ($id <= 0) {
			wp_send_json_error(['message' => __('Invalid code ID.', 'needzz-maintenance-codes')]);
		}

		global $wpdb;
		$table = $this->get_table_name();
		$row = $wpdb->get_row($wpdb->prepare('SELECT used, max_uses FROM %i WHERE id = %d', $table, $id));

		if (!$row) {
			wp_send_json_error(['message' => __('Code not found.', 'needzz-maintenance-codes')]);
		}

		$new_used = ($row->used > 0) ? 0 : $row->max_uses;
		$result = $wpdb->update($table, ['used' => $new_used], ['id' => $id], ['%d'], ['%d']);

		if ($result !== false) {
			$status = ($new_used > 0) ? __('expired', 'needzz-maintenance-codes') : __('active', 'needzz-maintenance-codes');
			wp_send_json_success([
				/* translators: 1: code ID, 2: new status (active or expired) */
				'message' => sprintf(__('Code #%1$d is now %2$s!', 'needzz-maintenance-codes'), $id, $status),
				'new_status' => $new_used > 0 ? 'expired' : 'active'
			]);
		} else {
			wp_send_json_error(['message' => __('Failed to update code.', 'needzz-maintenance-codes')]);
		}
	}

	/**
	 * AJAX: Save Settings
	 */
	public function ajax_save_settings() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$cookie_hours = isset($_POST['cookie_hours']) ? max(1, intval($_POST['cookie_hours'])) : 8;
		$whitelist_ips = isset($_POST['whitelist_ips']) ? sanitize_textarea_field(wp_unslash($_POST['whitelist_ips'])) : '';
		$allowed_paths = isset($_POST['allowed_paths']) ? sanitize_textarea_field(wp_unslash($_POST['allowed_paths'])) : '';

		update_option('bfcodes_cookie_hours', $cookie_hours);
		update_option('bfcodes_whitelist_ips', $whitelist_ips);
		update_option('bfcodes_allowed_paths', $allowed_paths);

		wp_send_json_success(['message' => __('Settings saved successfully!', 'needzz-maintenance-codes')]);
	}

	/**
	 * AJAX: Save Maintenance Mode
	 */
	public function ajax_save_maintenance_mode() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$mode = isset($_POST['mode']) ? sanitize_text_field(wp_unslash($_POST['mode'])) : 'off';
		$mode = in_array($mode, ['on', 'off'], true) ? $mode : 'off';

		update_option('bfcodes_maintenance_mode', $mode);

		/* translators: %s: on or off */
		wp_send_json_success(['message' => sprintf(__('Maintenance mode: %s', 'needzz-maintenance-codes'), $mode)]);
	}

	/**
	 * AJAX: Save Maintenance HTML
	 */
	public function ajax_save_maintenance_html() {
		check_ajax_referer('bfcodes_admin_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('Insufficient permissions','needzz-maintenance-codes')]);
		}

		$content = isset($_POST['content']) ? wp_kses(wp_unslash($_POST['content']), $this->allowed_page_html()) : '';

		update_option('bfcodes_maintenance_html', $content);

		wp_send_json_success(['message' => __('Maintenance content saved successfully!', 'needzz-maintenance-codes')]);
	}
}

