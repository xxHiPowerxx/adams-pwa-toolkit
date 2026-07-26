<?php
/**
 * Settings store.
 *
 * Thin wrapper over the single option that holds every plugin setting. Reads
 * are cached per request and always canonical; writes always pass through the
 * schema first.
 *
 * @package AdamsPWAToolkit
 * @since   1.0.0
 */

namespace AdamsPWAToolkit;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) :
	exit;
endif;

/**
 * Adams_PWA_Settings class.
 */
class Adams_PWA_Settings {

	/**
	 * Option name holding every setting.
	 *
	 * @var string
	 */
	const OPTION = 'adams_pwa_options';

	/**
	 * Per-request cache of the canonical settings array.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Get every setting, sanitized and merged over defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) :
			return self::$cache;
		endif;

		$stored = get_option( self::OPTION, [] );

		if ( ! is_array( $stored ) ) :
			$stored = [];
		endif;

		self::$cache = Adams_PWA_Schema::sanitize( wp_parse_args( $stored, Adams_PWA_Schema::defaults() ) );

		return self::$cache;
	}

	/**
	 * Get a single setting.
	 *
	 * @param  string $key     Setting key.
	 * @param  mixed  $default Value when the key is unknown.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Persist settings.
	 *
	 * @param  array $raw Submitted settings.
	 * @return array The canonical settings that were stored.
	 */
	public static function save( $raw ) {
		$clean = Adams_PWA_Schema::sanitize( $raw );

		update_option( self::OPTION, $clean );

		self::$cache = $clean;

		/**
		 * Fires after settings are saved.
		 *
		 * Useful for purging a page cache so the new manifest propagates.
		 *
		 * @param array $clean Canonical settings that were stored.
		 */
		do_action( 'adams_pwa_settings_saved', $clean );

		return $clean;
	}

	/**
	 * Drop the per-request cache.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = null;
	}
}
