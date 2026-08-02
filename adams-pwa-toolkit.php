<?php
/**
 * Plugin Name: Adams PWA Toolkit
 * Plugin URI:  https://github.com/xxHiPowerxx
 * Description: Turn any WordPress site into an installable Progressive Web App. Serves a web app manifest dynamically (no generated files, nothing to drift), emits the install-related head tags, and ships an install-button shortcode. Zero dependencies, portable across sites.
 * Version:     1.1.0
 * Author:      Ricky Adams
 * Author URI:  https://rickyradams.com
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: adams-pwa-toolkit
 * Domain Path: /languages
 *
 * @package AdamsPWAToolkit
 */

namespace AdamsPWAToolkit;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) :
	die;
endif;

// Define plugin constants.
define( 'ADAMS_PWA_VERSION',  '1.1.0' );
define( 'ADAMS_PWA_PATH',     plugin_dir_path( __FILE__ ) );
define( 'ADAMS_PWA_URI',      plugin_dir_url( __FILE__ ) );
define( 'ADAMS_PWA_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load the plugin.
 */
require_once ADAMS_PWA_PATH . 'includes/class-adams-pwa-toolkit.php';

/**
 * Bootstrap the plugin on plugins_loaded.
 *
 * Nothing in this plugin depends on an activation hook firing. Sites deployed
 * by file sync (rather than by installing a zip through wp-admin) never fire
 * activation hooks reliably, so every moving part here is either request-time
 * or option-backed with defaults.
 *
 * @return void
 */
function init() {
	Adams_PWA_Toolkit::instance();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init' );
