<?php
/**
 * Document head output.
 *
 * Emits the manifest link plus the tags browsers actually read when deciding
 * whether a site is installable and what it looks like once installed. iOS
 * ignores the manifest for icon and title purposes, so the Apple-specific tags
 * are not redundant with it.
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
 * Adams_PWA_Head class.
 */
class Adams_PWA_Head {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_head', [ $this, 'render' ], 2 );
	}

	/**
	 * Print the head tags.
	 *
	 * @return void
	 */
	public function render() {
		$settings = Adams_PWA_Settings::all();
		$tags     = [];

		$tags[] = sprintf(
			'<link rel="manifest" href="%s">',
			esc_url( Adams_PWA_Manifest::url() )
		);

		$tags[] = sprintf(
			'<meta name="theme-color" content="%s">',
			esc_attr( $settings['theme_color'] )
		);

		$apple_icon = Adams_PWA_Schema::resolve_image_url( $settings['apple_touch_icon'] );

		if ( '' !== $apple_icon ) :
			$tags[] = sprintf(
				'<link rel="apple-touch-icon" href="%s">',
				esc_url( $apple_icon )
			);
		endif;

		// iOS only treats a site as standalone when it sees this tag; the
		// manifest's display member does not reach it.
		if ( 'browser' !== $settings['display'] ) :
			$tags[] = '<meta name="apple-mobile-web-app-capable" content="yes">';
			$tags[] = '<meta name="mobile-web-app-capable" content="yes">';
			$tags[] = sprintf(
				'<meta name="apple-mobile-web-app-status-bar-style" content="%s">',
				esc_attr( apply_filters( 'adams_pwa_ios_status_bar_style', 'default' ) )
			);
		endif;

		$app_title = '' !== $settings['short_name'] ? $settings['short_name'] : $settings['name'];

		if ( '' !== $app_title ) :
			$tags[] = sprintf(
				'<meta name="apple-mobile-web-app-title" content="%s">',
				esc_attr( $app_title )
			);
		endif;

		$output = "\n" . implode( "\n", $tags ) . "\n";

		/**
		 * Filter the head markup this plugin emits.
		 *
		 * @param string $output Fully escaped head markup.
		 * @param array  $tags   Individual tags, in order.
		 */
		$output = apply_filters( 'adams_pwa_head_output', $output, $tags );

		// Every component was escaped as it was assembled.
		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
