/**
 * Adams PWA Toolkit - share button behavior.
 *
 * Reveals the share button only inside an installed app. In an ordinary
 * browser tab the address bar already provides sharing, so a second control
 * there is noise; the button ships hidden from PHP and this script is the only
 * thing that ever unhides it.
 *
 * Two share paths, in order of preference:
 *   1. navigator.share() - the real OS share sheet.
 *   2. Clipboard copy with a brief inline confirmation, for standalone
 *      contexts where navigator.share is missing (older iOS home-screen apps).
 *
 * When neither is available the button stays hidden. A visible control that
 * cannot do anything is worse than no control.
 *
 * The URL shared comes from the server-rendered data-share-url attribute (the
 * page's canonical URL), never location.href, so start_url parameters such as
 * ?source=pwa and any campaign tracking never leak into a shared link.
 */
( function () {
	'use strict';

	var CONFIRM_MS = 2000;

	/**
	 * Every share button currently in the document.
	 *
	 * @return {Element[]} Button elements.
	 */
	function buttons() {
		return Array.prototype.slice.call(
			document.querySelectorAll( '[data-adams-pwa-share]' )
		);
	}

	/**
	 * Whether the page is running as an installed app rather than a browser tab.
	 *
	 * minimal-ui is included because it is also chrome-reduced enough that the
	 * address bar cannot be relied on for sharing. navigator.standalone is the
	 * iOS Safari home-screen signal, which does not implement display-mode.
	 *
	 * @return {boolean} True when running as an installed app.
	 */
	function isStandalone() {
		var mm = window.matchMedia;

		return (
			( mm && mm( '(display-mode: standalone)' ).matches ) ||
			( mm && mm( '(display-mode: minimal-ui)' ).matches ) ||
			true === window.navigator.standalone
		);
	}

	/**
	 * Whether the browser can copy text to the clipboard without a fallback hack.
	 *
	 * @return {boolean} True when the async clipboard API is usable.
	 */
	function canCopy() {
		return !! ( window.navigator.clipboard && window.navigator.clipboard.writeText );
	}

	/**
	 * Whether any share path at all exists in this browser.
	 *
	 * @return {boolean} True when the button can do something useful.
	 */
	function canShare() {
		return !! window.navigator.share || canCopy();
	}

	/**
	 * Briefly confirm that the link was copied.
	 *
	 * The label text is swapped either way, which covers screen readers in
	 * both modes. In icon mode that label is visually hidden, so the only
	 * SEEN feedback is the is-copied class the consuming theme styles; the
	 * class is therefore not optional decoration, it is the confirmation.
	 *
	 * @param {Element} button The button element.
	 */
	function confirmCopy( button ) {
		var label = button.querySelector( '.adams-pwa-share-button__label' );
		var copied = button.getAttribute( 'data-copied-text' );

		button.classList.add( 'is-copied' );

		if ( label && copied ) {
			if ( ! button.hasAttribute( 'data-original-text' ) ) {
				button.setAttribute( 'data-original-text', label.textContent );
			}

			label.textContent = copied;
		}

		window.setTimeout( function () {
			if ( label && button.hasAttribute( 'data-original-text' ) ) {
				label.textContent = button.getAttribute( 'data-original-text' );
			}

			button.classList.remove( 'is-copied' );
		}, CONFIRM_MS );
	}

	/**
	 * Reveal every share button, if this context can actually share.
	 */
	function reveal() {
		if ( ! isStandalone() || ! canShare() ) {
			return;
		}

		buttons().forEach( function ( button ) {
			button.removeAttribute( 'hidden' );
		} );

		document.dispatchEvent( new CustomEvent( 'adams-pwa:share-available' ) );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-adams-pwa-share]' ) : null;

		if ( ! button ) {
			return;
		}

		event.preventDefault();

		var url = button.getAttribute( 'data-share-url' ) || '';
		var title = button.getAttribute( 'data-share-title' ) || document.title;

		if ( ! url ) {
			return;
		}

		if ( window.navigator.share ) {
			window.navigator.share( { title: title, url: url } ).catch( function ( error ) {
				// AbortError is the user closing the sheet, which is not a failure.
				if ( error && 'AbortError' !== error.name ) {
					window.console.error( error );
				}
			} );

			return;
		}

		if ( canCopy() ) {
			window.navigator.clipboard.writeText( url ).then( function () {
				confirmCopy( button );
			} ).catch( function ( error ) {
				window.console.error( error );
			} );
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', reveal );
	} else {
		reveal();
	}
} )();
