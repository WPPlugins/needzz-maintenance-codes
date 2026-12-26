<?php
if (!defined('ABSPATH')) exit;

/**
 * Trait containing frontend enforcement logic for BF Codes.
 */
trait BFCodes_Frontend {

	/** @var bool Whether the code sent with this request was refused. */
	private $code_rejected = false;

	/**
	 * [bfcodes_form]: lets a visitor type an access code on the maintenance page.
	 *
	 * @return string
	 */
	public function access_form_shortcode() {
		$html = '<form class="bfcodes-form" method="get" action="' . esc_url(home_url('/')) . '">';
		if ($this->code_rejected) {
			$html .= '<p class="bfcodes-form-error" role="alert">' . esc_html__('This code is not valid or has expired.', 'needzz-maintenance-codes') . '</p>';
		}
		$html .= '<label for="bfcodes-access-code">' . esc_html__('Access code', 'needzz-maintenance-codes') . '</label> ';
		$html .= '<input type="text" id="bfcodes-access-code" name="access_code" required autocomplete="off"> ';
		$html .= '<button type="submit">' . esc_html__('Enter', 'needzz-maintenance-codes') . '</button>';
		return $html . '</form>';
	}

	/**
	 * Runs the saved page through the same filters as post content. Escape the result with allowed_page_html().
	 */
	private function page_content($html) {
		return (string) apply_filters('the_content', $html); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
	}

	/**
	 * HTML allowed on the maintenance page: everything a post allows, plus forms and embedded frames. No scripts.
	 *
	 * @return array
	 */
	private function allowed_page_html() {
		$common = array('class' => true, 'id' => true, 'style' => true, 'title' => true, 'role' => true, 'data-*' => true);
		return array_merge(
			wp_kses_allowed_html('post'),
			array(
				'form'     => $common + array('action' => true, 'method' => true, 'name' => true, 'target' => true, 'novalidate' => true),
				'input'    => $common + array('type' => true, 'name' => true, 'value' => true, 'placeholder' => true, 'required' => true, 'autocomplete' => true, 'checked' => true, 'maxlength' => true),
				'select'   => $common + array('name' => true, 'required' => true),
				'option'   => array('value' => true, 'selected' => true),
				'textarea' => $common + array('name' => true, 'rows' => true, 'cols' => true, 'placeholder' => true, 'required' => true),
				'iframe'   => $common + array('src' => true, 'width' => true, 'height' => true, 'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'loading' => true, 'referrerpolicy' => true),
			)
		);
	}

	/**
	 * Frontend maintenance enforcement with code validation
	 */
	public function frontend_enforcement() {
		if (is_admin()) {
			return;
		}
		if (defined('DOING_AJAX') && DOING_AJAX) {
			return;
		}
		if (defined('REST_REQUEST') && REST_REQUEST) {
			return;
		}
		if (defined('DOING_CRON') && DOING_CRON) {
			return;
		}
		if (defined('WP_CLI') && WP_CLI) {
			return;
		}

		$mode = get_option('bfcodes_maintenance_mode', 'off');
		if ('on' !== $mode) {
			return;
		}

		if (is_user_logged_in() && current_user_can('manage_options')) {
			return;
		}

		$uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
		// Match the request path only: a query string such as ?wp-login.php must not skip maintenance
		$request_file = basename((string) wp_parse_url($uri, PHP_URL_PATH));
		if ('wp-login.php' === $request_file || 'wp-cron.php' === $request_file) {
			return;
		}

		$remote_ip = $this->get_client_ip();

		{
			$whitelist_ips = array_filter(array_map('trim', explode("\n", (string) get_option('bfcodes_whitelist_ips', ''))));
			if ($remote_ip && in_array($remote_ip, $whitelist_ips, true)) {
				return;
			}

			$request_path = (string) wp_parse_url($uri, PHP_URL_PATH);
			if ('' === $request_path) {
				$request_path = '/';
			}
			$allowed_paths = array_filter(array_map('trim', explode("\n", (string) get_option('bfcodes_allowed_paths', ''))));
			foreach ($allowed_paths as $path) {
				$path = '/' . ltrim($path, '/');
				if ('/' !== $path && 0 === strpos($request_path, $path)) {
					return;
				}
			}
		}

		if ($this->has_valid_access_cookie()) {
			return;
		}

		// Access codes arrive from shared links, so there is no nonce; they are rate limited and checked against the database.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$code = '';
		if (!empty($_GET['bf'])) {
			$code = sanitize_text_field(wp_unslash($_GET['bf']));
		} elseif (!empty($_GET['access_code'])) {
			$code = sanitize_text_field(wp_unslash($_GET['access_code']));
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ('' !== $code) {
			$limiter = new \BFCodes\RateLimiter();
			if ($limiter && $limiter->is_blocked($remote_ip)) {
				status_header(429);
				wp_die(esc_html__('Too many attempts. Please try again later.', 'needzz-maintenance-codes'), '', array('response' => 429));
			}

			if ($this->validate_and_set_cookie($code)) {
				if ($limiter) {
					$limiter->clear($remote_ip);
				}
				return;
			}

			if ($limiter) {
				$limiter->record_failure($remote_ip);
			}
			$this->code_rejected = true;
		}

		$this->render_maintenance_page();
	}

	private function get_client_ip() {
		if (empty($_SERVER['REMOTE_ADDR'])) {
			return '';
		}
		$ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
		return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
	}

	private function access_cookie_secret() {
		return wp_salt('auth') . '|bfcodes_access';
	}

	private function has_valid_access_cookie() {
		if (empty($_COOKIE['bfcodes_access'])) {
			return false;
		}
		$raw = sanitize_text_field(wp_unslash($_COOKIE['bfcodes_access']));
		$parts = explode('.', $raw, 2);
		if (2 !== count($parts)) {
			return false;
		}
		list($payload, $sig) = $parts;
		$expected = hash_hmac('sha256', $payload, $this->access_cookie_secret());
		if (!hash_equals($expected, $sig)) {
			return false;
		}
		$bits = explode('|', $payload);
		if (2 !== count($bits)) {
			return false;
		}
		$expires = (int) $bits[1];
		return $expires > time();
	}

	private function set_access_cookie($code_id) {
		$hours   = max(1, (int) get_option('bfcodes_cookie_hours', 8));
		$expires = time() + (3600 * $hours);
		$payload = absint($code_id) . '|' . $expires;
		$sig     = hash_hmac('sha256', $payload, $this->access_cookie_secret());
		$value   = $payload . '.' . $sig;

		setcookie(
			'bfcodes_access',
			$value,
			array(
				'expires'  => $expires,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Validate code and set cookie
	 */
	private function validate_and_set_cookie($code) {
		global $wpdb;
		$table = $this->get_table_name();
		$remote_ip = $this->get_client_ip();
		$now = current_time('mysql');

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table; a code check must not be cached.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE code = %s AND (expires_at IS NULL OR expires_at > %s) AND used < max_uses LIMIT 1',
				$table,
				$code,
				$now
			)
		);

		if (!$row) {
			return false;
		}

		if (!empty($row->code_hash) && !password_verify($code, $row->code_hash)) {
			return false;
		}

		$used_by_ips = array();
		if (!empty($row->used_by)) {
			$decoded = json_decode($row->used_by, true);
			$used_by_ips = is_array($decoded) ? $decoded : array($row->used_by);
		}
		if ('' !== $remote_ip && !in_array($remote_ip, $used_by_ips, true)) {
			$used_by_ips[] = $remote_ip;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
		$wpdb->update(
			$table,
			array(
				'used'    => (int) $row->used + 1,
				'used_by' => wp_json_encode($used_by_ips),
			),
			array('id' => $row->id),
			array('%d', '%s'),
			array('%d')
		);

		do_action('bfcodes_code_validated', $row->id, $code, $remote_ip);

		$this->set_access_cookie($row->id);

		$clean = remove_query_arg(array('bf', 'access_code'));
		nocache_headers();
		wp_safe_redirect($clean);
		exit;
	}

	/**
	 * Render maintenance page
	 */
	private function render_maintenance_page() {
		// Allow wp-login.php, matching the request path only so a query string cannot skip the page
		$uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
		if ('wp-login.php' === basename((string) wp_parse_url($uri, PHP_URL_PATH))) return;

		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		header('Pragma: no-cache');
		header('Expires: 0');
		status_header(503);
		nocache_headers();

		$html = get_option('bfcodes_maintenance_html', '<div style="text-align:center;padding:40px;font-family:Arial,Helvetica,sans-serif"><h1>Site under maintenance</h1><p>We will be back soon!</p></div>');

		$template_id = (int) get_option('bfcodes_elementor_template_id', 0);
		$html_template_id = bfcodes_parse_elementor_template_id($html);
		if (!$template_id) {
			$template_id = $html_template_id;
		}
		$use_elementor = bfcodes_elementor_active() && $template_id > 0 && (
			get_option('bfcodes_content_source', 'editor') === 'elementor' || $html_template_id === $template_id
		);

		// Full HTML document so Elementor's head and footer assets load
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo('charset'); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<meta name="robots" content="noindex, nofollow">
			<title><?php echo esc_html(get_bloginfo('name')); ?> - <?php esc_html_e('Maintenance', 'needzz-maintenance-codes'); ?></title>
			<?php
			if ($use_elementor) {
				wp_head();
			}
			?>
		</head>
		<body>
			<?php
			if ($use_elementor) {
				echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($template_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built and escaped by Elementor.
			} else {
				echo wp_kses($this->page_content($html), $this->allowed_page_html());
			}
			if ($use_elementor) {
				wp_footer();
			}
			?>
		</body>
		</html>
		<?php
		exit;
	}
}
