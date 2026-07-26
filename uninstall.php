<?php
/**
 * Uninstall cleanup.
 *
 * The plugin stores exactly one option and creates no tables, no post types and
 * no scheduled events, so a complete cleanup is a single delete. Multisite is
 * handled by walking the network's sites, since options are per blog.
 *
 * Nothing here can unregister a service worker from a visitor's browser; there
 * is no service worker in this phase, and when there is, uninstalling from the
 * server cannot reach an already-installed client. See the README.
 *
 * @package AdamsPWAToolkit
 */

// Exit if not called by WordPress during uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) :
	exit;
endif;

$adams_pwa_option = 'adams_pwa_options';

if ( is_multisite() ) :
	$adams_pwa_sites = get_sites( [ 'fields' => 'ids', 'number' => 0 ] );

	foreach ( $adams_pwa_sites as $adams_pwa_site_id ) :
		switch_to_blog( $adams_pwa_site_id );
		delete_option( $adams_pwa_option );
		restore_current_blog();
	endforeach;
else :
	delete_option( $adams_pwa_option );
endif;
