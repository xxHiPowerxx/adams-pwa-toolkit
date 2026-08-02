<?php
/**
 * Core plugin class.
 *
 * Singleton that loads the components and registers their hooks.
 *
 * @package AdamsPWAToolkit
 * @since   1.0.0
 */

namespace AdamsPWAToolkit;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) :
	exit;
endif;

require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-schema.php';
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-settings.php';
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-manifest.php';
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-head.php';
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-install-ui.php';
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-share-ui.php';
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-settings-page.php';

/**
 * Adams_PWA_Toolkit class.
 */
class Adams_PWA_Toolkit {

	/**
	 * Singleton instance.
	 *
	 * @var Adams_PWA_Toolkit|null
	 */
	private static $instance = null;

	/**
	 * Manifest builder and endpoint.
	 *
	 * @var Adams_PWA_Manifest
	 */
	private $manifest;

	/**
	 * Head tag output.
	 *
	 * @var Adams_PWA_Head
	 */
	private $head;

	/**
	 * Install UI.
	 *
	 * @var Adams_PWA_Install_UI
	 */
	private $install_ui;

	/**
	 * Share UI.
	 *
	 * @var Adams_PWA_Share_UI
	 */
	private $share_ui;

	/**
	 * Admin settings screen.
	 *
	 * @var Adams_PWA_Settings_Page
	 */
	private $settings_page;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return Adams_PWA_Toolkit
	 */
	public static function instance() {
		if ( null === self::$instance ) :
			self::$instance = new self();
		endif;

		return self::$instance;
	}

	/**
	 * Constructor. Wires up the components.
	 */
	private function __construct() {
		$this->manifest      = new Adams_PWA_Manifest();
		$this->head          = new Adams_PWA_Head();
		$this->install_ui    = new Adams_PWA_Install_UI();
		$this->share_ui      = new Adams_PWA_Share_UI();
		$this->settings_page = new Adams_PWA_Settings_Page();

		$this->manifest->register();
		$this->head->register();
		$this->install_ui->register();
		$this->share_ui->register();
		$this->settings_page->register();

		add_action( 'init', [ $this, 'load_textdomain' ] );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'adams-pwa-toolkit',
			false,
			dirname( ADAMS_PWA_BASENAME ) . '/languages'
		);
	}

	/**
	 * Build a cache-busting version string for an asset.
	 *
	 * Pairs the plugin version with the file's own modification time, so a file
	 * changed by a deploy that did not bump the version still busts caches.
	 *
	 * @param  string $file Absolute path to the asset.
	 * @return string Version string.
	 */
	public static function cache_bust_version( $file ) {
		return file_exists( $file )
			? ADAMS_PWA_VERSION . '.' . strval( filemtime( $file ) )
			: ADAMS_PWA_VERSION;
	}
}
