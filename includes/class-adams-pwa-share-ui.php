<?php
/**
 * Share UI.
 *
 * An installed PWA has no address bar, so a visitor running the site as an app
 * has no browser-provided way to share the page they are looking at. This is
 * the affordance that fills that gap: a button that hands the current page to
 * the operating system's own share sheet via navigator.share().
 *
 * It is deliberately invisible in an ordinary browser tab. There the address
 * bar already does this job, and a second share control next to it is noise.
 * The standalone/minimal-ui check is a client-side fact PHP cannot know at
 * render time, so the button ships hidden and share-ui.js reveals it only once
 * both conditions hold: the app is running standalone AND the browser actually
 * implements a share path. When neither navigator.share nor a clipboard
 * fallback is available, nothing is ever revealed.
 *
 * The URL shared is the page's canonical URL, not location.href. An installed
 * PWA launches at start_url, which commonly carries a source/tracking
 * parameter (e-SwapMeet's is `/?source=pwa`), and in-app navigation can add
 * more. Sharing location.href would push those private-to-the-install
 * parameters out to whoever receives the link.
 *
 * @package AdamsPWAToolkit
 * @since   1.1.0
 */

namespace AdamsPWAToolkit;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) :
	exit;
endif;

/**
 * Adams_PWA_Share_UI class.
 */
class Adams_PWA_Share_UI {

	/**
	 * Shortcode tag.
	 *
	 * @var string
	 */
	const SHORTCODE = 'adams_pwa_share_button';

	/**
	 * Script and style handle.
	 *
	 * @var string
	 */
	const HANDLE = 'adams-pwa-share-ui';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', [ $this, 'add_shortcode' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
	}

	/**
	 * Register the shortcode.
	 *
	 * Thin wrapper over render(). The shortcode is a content-editor
	 * affordance; render() is the canonical entry point that a theme calls
	 * directly.
	 *
	 * @return void
	 */
	public function add_shortcode() {
		add_shortcode( self::SHORTCODE, [ __CLASS__, 'shortcode' ] );
	}

	/**
	 * Shortcode handler.
	 *
	 * @param  array $atts Shortcode attributes.
	 * @return string Button markup, or an empty string when suppressed.
	 */
	public static function shortcode( $atts ) {
		return self::render( is_array( $atts ) ? $atts : [] );
	}

	/**
	 * Register (but do not enqueue) the share UI assets.
	 *
	 * They are enqueued on demand by render(), so a page without a share
	 * button ships no share-button code.
	 *
	 * @return void
	 */
	public function register_assets() {
		$js  = ADAMS_PWA_PATH . 'assets/js/share-ui.js';
		$css = ADAMS_PWA_PATH . 'assets/css/share-ui.css';

		wp_register_script(
			self::HANDLE,
			ADAMS_PWA_URI . 'assets/js/share-ui.js',
			[],
			Adams_PWA_Toolkit::cache_bust_version( $js ),
			true
		);

		wp_register_style(
			self::HANDLE,
			ADAMS_PWA_URI . 'assets/css/share-ui.css',
			[],
			Adams_PWA_Toolkit::cache_bust_version( $css )
		);
	}

	/**
	 * Render the share button.
	 *
	 * Canonical entry point. Safe to call unconditionally from anywhere in a
	 * template: it returns an empty string when the button should not exist,
	 * and it enqueues its own assets when it should, so no caller ever needs
	 * to duplicate the feature detection or remember an enqueue.
	 *
	 * Echo is the caller's job.
	 *
	 * @param  array $args {
	 *     Optional. Rendering arguments.
	 *
	 *     @type string $text    Visible button label. Default "Share".
	 *     @type string $class   Extra class names for the button.
	 *     @type string $copied  Confirmation text shown after a clipboard copy.
	 *     @type bool   $icon    Render as an icon rather than a text button.
	 *                           The label is still emitted, visually hidden, so
	 *                           the accessible name is unchanged. Default false.
	 * }
	 * @return string Button markup, or an empty string when suppressed.
	 */
	public static function render( array $args = [] ) {
		/**
		 * Filter whether share UI may render for this request.
		 *
		 * Mirrors adams_pwa_install_ui_enabled — lets a site suppress the
		 * button contextually, for example on checkout.
		 *
		 * @since 1.1.0
		 *
		 * @param bool $enabled Whether to render.
		 */
		if ( ! apply_filters( 'adams_pwa_share_ui_enabled', true ) ) :
			return '';
		endif;

		$args = wp_parse_args(
			$args,
			[
				'text'   => __( 'Share', 'adams-pwa-toolkit' ),
				'class'  => '',
				'copied' => __( 'Link copied', 'adams-pwa-toolkit' ),
				'icon'   => false,
			]
		);

		$text = trim( (string) $args['text'] );

		if ( '' === $text ) :
			$text = __( 'Share', 'adams-pwa-toolkit' );
		endif;

		$share_url = self::canonical_url();

		if ( '' === $share_url ) :
			return '';
		endif;

		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		$icon = ! empty( $args['icon'] );

		$classes = 'adams-pwa-share-button';

		if ( $icon ) :
			$classes .= ' adams-pwa-share-button--icon';
		endif;

		$classes = trim( $classes . ' ' . sanitize_text_field( (string) $args['class'] ) );

		// In icon mode the label is still emitted, just visually hidden, so the
		// button keeps a real accessible name for screen readers rather than
		// becoming an unlabelled glyph. aria-label is added too, because the
		// label element doubles as the clipboard confirmation target and its
		// text content changes at runtime.
		$label = $icon
			? sprintf(
				'%1$s<span class="adams-pwa-share-button__label adams-pwa-share-button__label--sr">%2$s</span>',
				self::icon_svg(),
				esc_html( $text )
			)
			: sprintf(
				'<span class="adams-pwa-share-button__label">%1$s</span>',
				esc_html( $text )
			);

		return sprintf(
			'<button type="button" class="%1$s" data-adams-pwa-share data-share-url="%2$s" data-share-title="%3$s" data-copied-text="%4$s"%5$s hidden>%6$s</button>',
			esc_attr( $classes ),
			esc_url( $share_url ),
			esc_attr( self::share_title() ),
			esc_attr( (string) $args['copied'] ),
			$icon ? ' aria-label="' . esc_attr( $text ) . '"' : '',
			$label
		);
	}

	/**
	 * The share glyph, inline.
	 *
	 * Inline SVG rather than an icon-font class on purpose: this plugin is
	 * meant to drop onto any site, and a font-class dependency it cannot
	 * guarantee would render an empty box wherever that font is absent, which
	 * is the invisible-control failure the button already exists to avoid. A
	 * consuming theme that does have an icon font can still pass its own
	 * markup through the `text` argument in non-icon mode.
	 *
	 * `currentColor` so the glyph inherits whatever the theme colors the
	 * button, and aria-hidden because the accessible name lives on the
	 * visually-hidden label beside it.
	 *
	 * @return string SVG markup.
	 */
	protected static function icon_svg() {
		return '<svg class="adams-pwa-share-button__icon" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. '<circle cx="18" cy="5" r="3"></circle>'
			. '<circle cx="6" cy="12" r="3"></circle>'
			. '<circle cx="18" cy="19" r="3"></circle>'
			. '<line x1="8.6" y1="10.5" x2="15.4" y2="6.5"></line>'
			. '<line x1="8.6" y1="13.5" x2="15.4" y2="17.5"></line>'
			. '</svg>';
	}

	/**
	 * The canonical URL for the current request.
	 *
	 * Resolved server-side rather than read from location.href in JS, so the
	 * shared link never carries the install's own start_url parameters or any
	 * campaign/tracking query args picked up along the way.
	 *
	 * Prefers WordPress's own canonical resolution, which is the same value
	 * that lands in the page's rel=canonical tag, then falls back to a
	 * permalink for the queried object, then to the request URI.
	 *
	 * @return string Canonical URL, or an empty string when none can be resolved.
	 */
	protected static function canonical_url() {
		$url = '';

		if ( function_exists( 'wp_get_canonical_url' ) && is_singular() ) :
			$canonical = wp_get_canonical_url();

			if ( is_string( $canonical ) && '' !== $canonical ) :
				$url = $canonical;
			endif;
		endif;

		if ( '' === $url && is_singular() ) :
			$queried = get_queried_object_id();

			if ( $queried ) :
				$permalink = get_permalink( $queried );

				if ( is_string( $permalink ) && '' !== $permalink ) :
					$url = $permalink;
				endif;
			endif;
		endif;

		if ( '' === $url && is_front_page() ) :
			$url = home_url( '/' );
		endif;

		if ( '' === $url && isset( $_SERVER['REQUEST_URI'] ) ) :
			// Archives, taxonomy terms, search and the like. Strip the query
			// string so start_url and campaign parameters cannot ride along.
			$path = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );

			if ( is_string( $path ) && '' !== $path ) :
				$url = home_url( $path );
			endif;
		endif;

		/**
		 * Filter the URL the share button hands to the OS share sheet.
		 *
		 * @since 1.1.0
		 *
		 * @param string $url The resolved canonical URL.
		 */
		return (string) apply_filters( 'adams_pwa_share_url', $url );
	}

	/**
	 * The title handed to the share sheet alongside the URL.
	 *
	 * @return string
	 */
	protected static function share_title() {
		$title = wp_get_document_title();

		/**
		 * Filter the title the share button hands to the OS share sheet.
		 *
		 * @since 1.1.0
		 *
		 * @param string $title The resolved document title.
		 */
		return (string) apply_filters( 'adams_pwa_share_title', (string) $title );
	}
}
