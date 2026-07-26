<?php
/**
 * Canonical settings schema.
 *
 * One place that knows the shape of `adams_pwa_options`: its defaults, its
 * allowed values, and how to coerce arbitrary input back into that shape.
 * Every read and every write passes through here, so consumers never handle
 * raw stored data.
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
 * Adams_PWA_Schema class.
 */
class Adams_PWA_Schema {

	/**
	 * Allowed manifest display modes.
	 *
	 * @var string[]
	 */
	const DISPLAY_MODES = [ 'standalone', 'minimal-ui', 'fullscreen', 'browser' ];

	/**
	 * Allowed manifest orientations.
	 *
	 * @var string[]
	 */
	const ORIENTATIONS = [ 'any', 'portrait', 'landscape' ];

	/**
	 * Allowed icon purposes.
	 *
	 * @var string[]
	 */
	const ICON_PURPOSES = [ 'any', 'maskable', 'monochrome', 'any maskable' ];

	/**
	 * Allowed screenshot form factors.
	 *
	 * @var string[]
	 */
	const FORM_FACTORS = [ 'narrow', 'wide' ];

	/**
	 * Default settings for a site that has never saved this plugin's screen.
	 *
	 * Identity fields fall back to the site's own WordPress settings so a fresh
	 * activation already serves a valid, if plain, manifest.
	 *
	 * @return array
	 */
	public static function defaults() {
		$site_name = get_bloginfo( 'name' );

		$defaults = [
			'name'                => $site_name,
			'short_name'          => self::truncate_short_name( $site_name ),
			'description'         => get_bloginfo( 'description' ),
			'theme_color'         => '#ffffff',
			'background_color'    => '#ffffff',
			'display'             => 'standalone',
			'orientation'         => 'any',
			'start_url'           => '/',
			'app_id'              => '',
			'icons'               => [],
			'apple_touch_icon'    => self::image_defaults(),
			'screenshots'         => [],
			'install_button_text' => __( 'Install App', 'adams-pwa-toolkit' ),
		];

		/**
		 * Filter the settings defaults.
		 *
		 * Lets a consuming plugin or theme pre-seed sensible values before the
		 * site owner ever opens the settings screen.
		 *
		 * @param array $defaults Default settings array.
		 */
		return apply_filters( 'adams_pwa_settings_defaults', $defaults );
	}

	/**
	 * Default shape of a single image reference.
	 *
	 * Images are stored as an attachment ID with a raw URL escape hatch. The ID
	 * wins when it resolves, which keeps a site portable across domain changes;
	 * the URL covers externally hosted or pre-existing assets that were never
	 * attachments.
	 *
	 * @return array
	 */
	public static function image_defaults() {
		return [
			'id'  => 0,
			'src' => '',
		];
	}

	/**
	 * Coerce arbitrary input into the canonical settings shape.
	 *
	 * @param  mixed $raw Stored option value or submitted form data.
	 * @return array Canonical settings array.
	 */
	public static function sanitize( $raw ) {
		$defaults = self::defaults();

		if ( ! is_array( $raw ) ) :
			return $defaults;
		endif;

		$clean = [];

		$clean['name']        = self::text( $raw, 'name', $defaults['name'] );
		$clean['short_name']  = self::text( $raw, 'short_name', $defaults['short_name'] );
		$clean['description'] = isset( $raw['description'] )
			? sanitize_textarea_field( $raw['description'] )
			: $defaults['description'];

		$clean['theme_color']      = self::color( $raw, 'theme_color', $defaults['theme_color'] );
		$clean['background_color'] = self::color( $raw, 'background_color', $defaults['background_color'] );

		$clean['display']     = self::enum( $raw, 'display', self::DISPLAY_MODES, $defaults['display'] );
		$clean['orientation'] = self::enum( $raw, 'orientation', self::ORIENTATIONS, $defaults['orientation'] );

		$clean['start_url'] = self::relative_url( $raw, 'start_url', $defaults['start_url'] );

		// An empty app ID means "mirror start_url", resolved at manifest build time.
		$clean['app_id'] = self::relative_url( $raw, 'app_id', '' );

		$clean['icons']            = self::sanitize_icons( isset( $raw['icons'] ) ? $raw['icons'] : [] );
		$clean['apple_touch_icon'] = self::sanitize_image( isset( $raw['apple_touch_icon'] ) ? $raw['apple_touch_icon'] : [] );
		$clean['screenshots']      = self::sanitize_screenshots( isset( $raw['screenshots'] ) ? $raw['screenshots'] : [] );

		$clean['install_button_text'] = self::text( $raw, 'install_button_text', $defaults['install_button_text'] );

		return $clean;
	}

	/**
	 * Sanitize the icons repeater.
	 *
	 * `sizes` and `type` are stored as authored rather than derived from the
	 * attachment. Deriving them would silently rewrite what a site is already
	 * serving to installed clients, which is a migration decision the site
	 * owner makes on the settings screen, not something this plugin does behind
	 * their back.
	 *
	 * @param  mixed $raw Submitted icon rows.
	 * @return array[] Sanitized icon rows.
	 */
	private static function sanitize_icons( $raw ) {
		if ( ! is_array( $raw ) ) :
			return [];
		endif;

		$icons = [];

		foreach ( $raw as $row ) :
			if ( ! is_array( $row ) ) :
				continue;
			endif;

			$image = self::sanitize_image( $row );

			// A row pointing at nothing is not an icon.
			if ( ! $image['id'] && '' === $image['src'] ) :
				continue;
			endif;

			$icons[] = [
				'id'      => $image['id'],
				'src'     => $image['src'],
				'sizes'   => self::sizes( $row ),
				'type'    => self::mime( $row ),
				'purpose' => self::enum( $row, 'purpose', self::ICON_PURPOSES, 'any' ),
			];
		endforeach;

		return $icons;
	}

	/**
	 * Sanitize the screenshots repeater.
	 *
	 * @param  mixed $raw Submitted screenshot rows.
	 * @return array[] Sanitized screenshot rows.
	 */
	private static function sanitize_screenshots( $raw ) {
		if ( ! is_array( $raw ) ) :
			return [];
		endif;

		$screenshots = [];

		foreach ( $raw as $row ) :
			if ( ! is_array( $row ) ) :
				continue;
			endif;

			$image = self::sanitize_image( $row );

			if ( ! $image['id'] && '' === $image['src'] ) :
				continue;
			endif;

			$screenshots[] = [
				'id'          => $image['id'],
				'src'         => $image['src'],
				'sizes'       => self::sizes( $row ),
				'type'        => self::mime( $row ),
				'form_factor' => self::enum( $row, 'form_factor', self::FORM_FACTORS, 'narrow' ),
				'label'       => self::text( $row, 'label', '' ),
			];
		endforeach;

		return $screenshots;
	}

	/**
	 * Sanitize a single image reference.
	 *
	 * @param  mixed $raw Submitted image row.
	 * @return array Sanitized image reference.
	 */
	public static function sanitize_image( $raw ) {
		$image = self::image_defaults();

		if ( ! is_array( $raw ) ) :
			return $image;
		endif;

		if ( isset( $raw['id'] ) ) :
			$image['id'] = absint( $raw['id'] );
		endif;

		if ( isset( $raw['src'] ) && '' !== trim( (string) $raw['src'] ) ) :
			$image['src'] = esc_url_raw( trim( (string) $raw['src'] ) );
		endif;

		return $image;
	}

	/**
	 * Resolve an image reference to a URL.
	 *
	 * @param  array $image Image reference.
	 * @return string URL, or an empty string when nothing resolves.
	 */
	public static function resolve_image_url( $image ) {
		if ( ! is_array( $image ) ) :
			return '';
		endif;

		if ( ! empty( $image['id'] ) ) :
			$url = wp_get_attachment_url( (int) $image['id'] );

			if ( $url ) :
				return $url;
			endif;
		endif;

		return isset( $image['src'] ) ? (string) $image['src'] : '';
	}

	/**
	 * Trim a site name down to a launcher-safe short name.
	 *
	 * @param  string $name Full site name.
	 * @return string Short name.
	 */
	public static function truncate_short_name( $name ) {
		$name = trim( (string) $name );

		if ( 12 >= strlen( $name ) ) :
			return $name;
		endif;

		return trim( substr( $name, 0, 12 ) );
	}

	/**
	 * Read a plain-text field.
	 *
	 * @param  array  $raw      Source array.
	 * @param  string $key      Key to read.
	 * @param  string $fallback Value when the key is absent.
	 * @return string
	 */
	private static function text( $raw, $key, $fallback ) {
		if ( ! isset( $raw[ $key ] ) ) :
			return $fallback;
		endif;

		return sanitize_text_field( $raw[ $key ] );
	}

	/**
	 * Read a value constrained to a whitelist.
	 *
	 * @param  array    $raw      Source array.
	 * @param  string   $key      Key to read.
	 * @param  string[] $allowed  Permitted values.
	 * @param  string   $fallback Value when the key is absent or invalid.
	 * @return string
	 */
	private static function enum( $raw, $key, $allowed, $fallback ) {
		if ( ! isset( $raw[ $key ] ) ) :
			return $fallback;
		endif;

		$value = sanitize_text_field( $raw[ $key ] );

		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Read a hex color field.
	 *
	 * @param  array  $raw      Source array.
	 * @param  string $key      Key to read.
	 * @param  string $fallback Value when the key is absent or invalid.
	 * @return string
	 */
	private static function color( $raw, $key, $fallback ) {
		if ( ! isset( $raw[ $key ] ) ) :
			return $fallback;
		endif;

		$color = sanitize_hex_color( trim( (string) $raw[ $key ] ) );

		return $color ? $color : $fallback;
	}

	/**
	 * Read a site-relative URL field.
	 *
	 * Manifest `start_url`, `scope` and `id` are resolved against the manifest's
	 * own URL, so they are kept relative and always leading-slashed.
	 *
	 * @param  array  $raw      Source array.
	 * @param  string $key      Key to read.
	 * @param  string $fallback Value when the key is absent or empty.
	 * @return string
	 */
	private static function relative_url( $raw, $key, $fallback ) {
		if ( ! isset( $raw[ $key ] ) ) :
			return $fallback;
		endif;

		$value = trim( (string) $raw[ $key ] );

		if ( '' === $value ) :
			return $fallback;
		endif;

		// Accept a pasted absolute URL on this site and reduce it to its path.
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		$host = wp_parse_url( $value, PHP_URL_HOST );

		if ( $host && $host === $home ) :
			$path  = (string) wp_parse_url( $value, PHP_URL_PATH );
			$query = (string) wp_parse_url( $value, PHP_URL_QUERY );
			$value = $path . ( '' !== $query ? '?' . $query : '' );
		endif;

		if ( 0 !== strpos( $value, '/' ) ) :
			$value = '/' . $value;
		endif;

		return esc_url_raw( $value, [ 'http', 'https' ] );
	}

	/**
	 * Read a `WIDTHxHEIGHT` size declaration.
	 *
	 * @param  array $raw Source array.
	 * @return string Sanitized size string, or an empty string.
	 */
	private static function sizes( $raw ) {
		if ( ! isset( $raw['sizes'] ) ) :
			return '';
		endif;

		$sizes = strtolower( trim( (string) $raw['sizes'] ) );

		return preg_match( '/^\d+x\d+$/', $sizes ) ? $sizes : '';
	}

	/**
	 * Read an image MIME type declaration.
	 *
	 * @param  array $raw Source array.
	 * @return string Sanitized MIME type, or an empty string.
	 */
	private static function mime( $raw ) {
		if ( ! isset( $raw['type'] ) ) :
			return '';
		endif;

		$type = strtolower( trim( (string) $raw['type'] ) );

		return preg_match( '#^image/[a-z0-9.+-]+$#', $type ) ? $type : '';
	}
}
