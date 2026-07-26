/**
 * Adams PWA Toolkit - install button behavior.
 *
 * Phase 1 scope: capture the Chromium-only beforeinstallprompt event, reveal
 * any install buttons on the page, and hand the stashed event back to the
 * browser when one is clicked.
 *
 * Buttons stay hidden when the event never fires. Firefox and Safari (including
 * iOS) do not implement beforeinstallprompt at all, so showing a button there
 * would be a control that cannot do anything. The iOS Add to Home Screen
 * instruction fallback is a later phase.
 */
( function () {
	'use strict';

	var deferredPrompt = null;

	/**
	 * Every install button currently in the document.
	 *
	 * @return {Element[]} Button elements.
	 */
	function buttons() {
		return Array.prototype.slice.call(
			document.querySelectorAll( '[data-adams-pwa-install]' )
		);
	}

	/**
	 * Show or hide every install button.
	 *
	 * @param {boolean} visible Whether buttons should be visible.
	 */
	function setVisible( visible ) {
		buttons().forEach( function ( button ) {
			if ( visible ) {
				button.removeAttribute( 'hidden' );
			} else {
				button.setAttribute( 'hidden', '' );
			}
		} );
	}

	/**
	 * Whether the page is already running as an installed app.
	 *
	 * @return {boolean} True when running standalone.
	 */
	function isStandalone() {
		return (
			( window.matchMedia && window.matchMedia( '(display-mode: standalone)' ).matches ) ||
			true === window.navigator.standalone
		);
	}

	window.addEventListener( 'beforeinstallprompt', function ( event ) {
		// Suppress the browser's own mini-infobar so this button owns the flow.
		event.preventDefault();
		deferredPrompt = event;

		if ( isStandalone() ) {
			return;
		}

		setVisible( true );
		document.dispatchEvent( new CustomEvent( 'adams-pwa:install-available' ) );
	} );

	window.addEventListener( 'appinstalled', function () {
		deferredPrompt = null;
		setVisible( false );
		document.dispatchEvent( new CustomEvent( 'adams-pwa:installed' ) );
	} );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-adams-pwa-install]' ) : null;

		if ( ! button || ! deferredPrompt ) {
			return;
		}

		event.preventDefault();

		deferredPrompt.prompt();

		deferredPrompt.userChoice.then( function ( choice ) {
			if ( 'accepted' === choice.outcome ) {
				setVisible( false );
			}

			// The event is single use either way; a fresh one arrives if the
			// browser decides the site is installable again later.
			deferredPrompt = null;
		} );
	} );
} )();
