<?php
/**
 * Install UI.
 *
 * Phase 1 ships one surface: the `[adams_pwa_install_button]` shortcode, backed
 * by a minimal `beforeinstallprompt` capture so the button is real rather than
 * decorative. The button renders hidden and is only revealed once the browser
 * has told us an install is genuinely available, which is why nothing appears
 * on Firefox or Safari instead of a dead control.
 *
 * The fuller install experience (floating banner, dismiss cooldown, iOS
 * Add to Home Screen instruction sheet) is deliberately not here.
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
 * Adams_PWA_Install_UI class.
 */
class Adams_PWA_Install_UI {

	/**
	 * Shortcode tag.
	 *
	 * @var string
	 */
	const SHORTCODE = 'adams_pwa_install_button';

	/**
	 * Script and style handle.
	 *
	 * @var string
	 */
	const HANDLE = 'adams-pwa-install-ui';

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
	 * directly, without string-parsing its way through do_shortcode().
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
	 * Register (but do not enqueue) the install UI assets.
	 *
	 * They are enqueued on demand by the shortcode, so a page without an
	 * install button ships no install-button code.
	 *
	 * @return void
	 */
	public function register_assets() {
		$js  = ADAMS_PWA_PATH . 'assets/js/install-ui.js';
		$css = ADAMS_PWA_PATH . 'assets/css/install-ui.css';

		wp_register_script(
			self::HANDLE,
			ADAMS_PWA_URI . 'assets/js/install-ui.js',
			[],
			Adams_PWA_Toolkit::cache_bust_version( $js ),
			true
		);

		wp_register_style(
			self::HANDLE,
			ADAMS_PWA_URI . 'assets/css/install-ui.css',
			[],
			Adams_PWA_Toolkit::cache_bust_version( $css )
		);
	}

	/**
	 * Render the install button.
	 *
	 * Canonical entry point. Safe to call unconditionally from anywhere in a
	 * template: it returns an empty string when the button should not exist,
	 * and it enqueues its own assets when it should, so no caller ever needs
	 * to remember an enqueue.
	 *
	 * Echo is the caller's job.
	 *
	 * @param  array $args {
	 *     Optional. Rendering arguments.
	 *
	 *     @type string $text  Visible button label.
	 *     @type string $class Extra class names for the button.
	 * }
	 * @return string Button markup, or an empty string when suppressed.
	 */
	public static function render( array $args = [] ) {
		/**
		 * Filter whether install UI may render for this request.
		 *
		 * Lets a site suppress the button contextually, for example on checkout.
		 *
		 * @param bool $enabled Whether to render.
		 */
		if ( ! apply_filters( 'adams_pwa_install_ui_enabled', true ) ) :
			return '';
		endif;

		$args = wp_parse_args(
			$args,
			[
				'text'  => Adams_PWA_Settings::get( 'install_button_text' ),
				'class' => '',
			]
		);

		$text = trim( (string) $args['text'] );

		if ( '' === $text ) :
			$text = __( 'Install App', 'adams-pwa-toolkit' );
		endif;

		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		$classes = trim( 'adams-pwa-install-button ' . sanitize_text_field( (string) $args['class'] ) );

		return sprintf(
			'<button type="button" class="%1$s" data-adams-pwa-install hidden>%2$s</button>',
			esc_attr( $classes ),
			esc_html( $text )
		);
	}
}
