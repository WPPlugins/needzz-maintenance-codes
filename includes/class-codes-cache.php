<?php
if (!defined('ABSPATH')) exit;

// Queries on the plugin's own codes table; reads are live by design.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Caching system for BF Codes
 */
class BFCodes_Cache {
	
	private static $runtime_cache = null;
	const CACHE_KEY = 'bfcodes_codes_cache';
	const CACHE_DURATION = 3600; // 1 hour

	/**
	 * Get all active codes with caching
	 */
	public static function get_active_codes() {
		// Runtime cache
		if (self::$runtime_cache !== null) {
			return self::$runtime_cache;
		}

		// Transient cache
		$cached = get_transient(self::CACHE_KEY);
		if ($cached !== false) {
			self::$runtime_cache = $cached;
			return $cached;
		}

		// Fetch from database
		global $wpdb;
		$table = $wpdb->prefix . 'bfcodes_codes';
		$codes = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE (expires_at IS NULL OR expires_at > NOW()) AND used < max_uses ORDER BY created_at DESC', $table));

		self::$runtime_cache = $codes;
		set_transient(self::CACHE_KEY, $codes, self::CACHE_DURATION);

		return $codes;
	}

	/**
	 * Invalidate all caches
	 */
	public static function invalidate() {
		self::$runtime_cache = null;
		delete_transient(self::CACHE_KEY);
	}
}
