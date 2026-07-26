<?php
/**
 * Web app manifest: builder and dynamic endpoint.
 *
 * The manifest is served from a query-var endpoint at `/?adams_pwa=manifest`
 * and is never written to disk. Two consequences worth stating outright,
 * because they are the reason this plugin exists in this shape:
 *
 * 1. There is no generated file, so there is no change-detection logic that can
 *    be wrong, and no on-disk artifact that can drift from what the settings
 *    say. Both failure modes are prevented by construction rather than patched.
 * 2. A query var needs no rewrite rules, so the manifest cannot 404 because a
 *    permalink flush was missed. That is the single most common support burden
 *    for plugins that serve a pretty manifest URL.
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
 * Adams_PWA_Manifest class.
 */
class Adams_PWA_Manifest {

	/**
	 * Query var the endpoint answers to.
	 *
	 * @var string
	 */
	const QUERY_VAR = 'adams_pwa';

	/**
	 * Query var value that requests the manifest.
	 *
	 * @var string
	 */
	const ENDPOINT = 'manifest';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'query_vars', [ $this, 'add_query_var' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ], 0 );
	}

	/**
	 * Allow the endpoint's query var through WP_Query.
	 *
	 * @param  string[] $vars Registered public query vars.
	 * @return string[]
	 */
	public function add_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Serve the manifest when the endpoint is requested.
	 *
	 * @return void
	 */
	public function maybe_serve() {
		if ( self::ENDPOINT !== get_query_var( self::QUERY_VAR ) ) :
			return;
		endif;

		$this->serve();
	}

	/**
	 * Emit the manifest response and exit.
	 *
	 * @return void
	 */
	private function serve() {
		$manifest = self::build();
		$json     = wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$etag     = '"' . self::fingerprint() . '"';

		nocache_headers();
		header( 'Content-Type: application/manifest+json; charset=' . get_bloginfo( 'charset' ) );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'ETag: ' . $etag );
		header( 'X-Robots-Tag: noindex' );

		/**
		 * Fires immediately before the manifest body is emitted.
		 *
		 * @param array $manifest The manifest array being served.
		 */
		do_action( 'adams_pwa_manifest_served', $manifest );

		// Honor a conditional request so repeat fetches stay cheap.
		$client_etag = isset( $_SERVER['HTTP_IF_NONE_MATCH'] )
			? trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) )
			: '';

		if ( $client_etag && $client_etag === $etag ) :
			status_header( 304 );
			exit;
		endif;

		status_header( 200 );

		// Already JSON-encoded and header-typed; escaping would corrupt it.
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		exit;
	}

	/**
	 * The manifest URL, cache-busted by the settings fingerprint.
	 *
	 * The fingerprint in the URL means a settings save propagates immediately
	 * even through an aggressive page cache, without ever varying the endpoint
	 * the browser treats as the manifest's identity.
	 *
	 * @return string
	 */
	public static function url() {
		return add_query_arg(
			[
				self::QUERY_VAR => self::ENDPOINT,
				'v'             => self::fingerprint(),
			],
			home_url( '/' )
		);
	}

	/**
	 * A short hash of everything that can change the manifest body.
	 *
	 * @return string
	 */
	public static function fingerprint() {
		return substr( md5( wp_json_encode( Adams_PWA_Settings::all() ) . ADAMS_PWA_VERSION ), 0, 12 );
	}

	/**
	 * Build the manifest array from settings.
	 *
	 * @return array
	 */
	public static function build() {
		$settings = Adams_PWA_Settings::all();

		$start_url = $settings['start_url'];

		// An unset app ID mirrors start_url. Once a site has installs in the
		// wild this value is their identity anchor: changing it forks every
		// existing installation into a separate app, so it is stored on its own
		// rather than silently tracking later start_url edits.
		$app_id = '' !== $settings['app_id'] ? $settings['app_id'] : $start_url;

		$manifest = [
			'id'               => $app_id,
			'name'             => $settings['name'],
			'short_name'       => $settings['short_name'],
			'description'      => $settings['description'],
			'start_url'        => $start_url,
			'scope'            => '/',
			'display'          => $settings['display'],
			'orientation'      => $settings['orientation'],
			'theme_color'      => $settings['theme_color'],
			'background_color' => $settings['background_color'],
			'lang'             => get_bloginfo( 'language' ),
			'dir'              => is_rtl() ? 'rtl' : 'ltr',
			'icons'            => self::build_icons( $settings['icons'] ),
		];

		$screenshots = self::build_screenshots( $settings['screenshots'] );

		if ( $screenshots ) :
			$manifest['screenshots'] = $screenshots;
		endif;

		// Drop empty optional members rather than declaring them blank.
		foreach ( [ 'description', 'short_name' ] as $optional ) :
			if ( '' === $manifest[ $optional ] ) :
				unset( $manifest[ $optional ] );
			endif;
		endforeach;

		/**
		 * Filter the finished manifest array before it is encoded.
		 *
		 * The place to add members this plugin does not manage, such as
		 * `shortcuts`, `share_target` or `related_applications`.
		 *
		 * @param array $manifest Manifest array.
		 */
		return apply_filters( 'adams_pwa_manifest', $manifest );
	}

	/**
	 * Build the manifest `icons` member.
	 *
	 * @param  array[] $icons Stored icon rows.
	 * @return array[]
	 */
	private static function build_icons( $icons ) {
		$built = [];

		foreach ( $icons as $icon ) :
			$src = Adams_PWA_Schema::resolve_image_url( $icon );

			if ( '' === $src ) :
				continue;
			endif;

			$entry = [ 'src' => $src ];

			if ( '' !== $icon['sizes'] ) :
				$entry['sizes'] = $icon['sizes'];
			endif;

			if ( '' !== $icon['type'] ) :
				$entry['type'] = $icon['type'];
			endif;

			if ( 'any' !== $icon['purpose'] ) :
				$entry['purpose'] = $icon['purpose'];
			endif;

			$built[] = $entry;
		endforeach;

		return $built;
	}

	/**
	 * Build the manifest `screenshots` member.
	 *
	 * @param  array[] $screenshots Stored screenshot rows.
	 * @return array[]
	 */
	private static function build_screenshots( $screenshots ) {
		$built = [];

		foreach ( $screenshots as $screenshot ) :
			$src = Adams_PWA_Schema::resolve_image_url( $screenshot );

			if ( '' === $src ) :
				continue;
			endif;

			$entry = [ 'src' => $src ];

			if ( '' !== $screenshot['sizes'] ) :
				$entry['sizes'] = $screenshot['sizes'];
			endif;

			if ( '' !== $screenshot['type'] ) :
				$entry['type'] = $screenshot['type'];
			endif;

			$entry['form_factor'] = $screenshot['form_factor'];

			if ( '' !== $screenshot['label'] ) :
				$entry['label'] = $screenshot['label'];
			endif;

			$built[] = $entry;
		endforeach;

		return $built;
	}
}
