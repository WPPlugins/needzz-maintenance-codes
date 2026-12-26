<?php
namespace BFCodes;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Limits failed access-code attempts per IP.
 */
class RateLimiter {
	private $max_attempts = 8;
	private $lockout_duration = 300;

	public function is_blocked($ip) {
		if ('' === $ip) {
			return false;
		}
		$attempts = (int) get_transient($this->key($ip));
		return $attempts >= $this->max_attempts;
	}

	public function record_failure($ip) {
		if ('' === $ip) {
			return;
		}
		$key = $this->key($ip);
		$attempts = (int) get_transient($key);
		set_transient($key, $attempts + 1, $this->lockout_duration);
	}

	public function clear($ip) {
		if ('' === $ip) {
			return;
		}
		delete_transient($this->key($ip));
	}

	private function key($ip) {
		return 'bfcodes_rate_limit_' . md5($ip);
	}
}
