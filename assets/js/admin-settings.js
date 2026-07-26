/**
 * Adams PWA Toolkit - settings screen behavior.
 *
 * Two jobs: the icon and screenshot repeaters (add, remove, reindex), and the
 * media library picker behind each image field.
 */
( function ( $ ) {
	'use strict';

	/**
	 * Renumber a repeater's field names so PHP receives a contiguous array.
	 *
	 * @param {jQuery} $repeater The repeater container.
	 */
	function reindex( $repeater ) {
		var key = $repeater.data( 'repeater' );

		$repeater.children( '.adams-pwa-repeater-row' ).each( function ( index ) {
			$( this )
				.find( 'input, select, textarea' )
				.each( function () {
					var name = $( this ).attr( 'name' );

					if ( ! name ) {
						return;
					}

					$( this ).attr(
						'name',
						name.replace(
							new RegExp( '^adams_pwa\\[' + key + '\\]\\[[^\\]]*\\]' ),
							'adams_pwa[' + key + '][' + index + ']'
						)
					);
				} );
		} );
	}

	$( document ).on( 'click', '[data-repeater-add]', function () {
		var key       = $( this ).data( 'repeater-add' );
		var $repeater = $( '[data-repeater="' + key + '"]' );
		var template  = $( '#tmpl-adams-pwa-' + ( 'icons' === key ? 'icon' : 'screenshot' ) + '-row' ).html();

		if ( ! template ) {
			return;
		}

		$repeater.append( template.replace( /__INDEX__/g, $repeater.children().length ) );
		reindex( $repeater );
	} );

	$( document ).on( 'click', '[data-repeater-remove]', function () {
		var $row      = $( this ).closest( '.adams-pwa-repeater-row' );
		var $repeater = $row.parent();

		$row.remove();
		reindex( $repeater );
	} );

	$( document ).on( 'click', '[data-image-choose]', function ( event ) {
		event.preventDefault();

		var $field = $( this ).closest( '.adams-pwa-image-field' );

		var frame = wp.media( {
			title: adamsPWAAdmin.chooseImage,
			button: { text: adamsPWAAdmin.useImage },
			library: { type: 'image' },
			multiple: false
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();

			$field.find( '[data-image-id]' ).val( attachment.id );
			$field.find( '[data-image-src]' ).val( '' );
			$field.find( '[data-image-preview]' ).attr( 'src', attachment.url ).show();

			// Prefill the declared size and type from the file itself. Both stay
			// editable: what a manifest declares and what a file actually is are
			// allowed to differ, and correcting that is the site owner's call.
			var $row = $field.closest( '.adams-pwa-repeater-row' );

			if ( $row.length ) {
				var $sizes = $row.find( 'input[name$="[sizes]"]' );
				var $type  = $row.find( 'input[name$="[type]"]' );

				if ( $sizes.length && ! $sizes.val() && attachment.width && attachment.height ) {
					$sizes.val( attachment.width + 'x' + attachment.height );
				}

				if ( $type.length && ! $type.val() && attachment.mime ) {
					$type.val( attachment.mime );
				}
			}
		} );

		frame.open();
	} );

	$( document ).on( 'click', '[data-image-clear]', function ( event ) {
		event.preventDefault();

		var $field = $( this ).closest( '.adams-pwa-image-field' );

		$field.find( '[data-image-id]' ).val( '0' );
		$field.find( '[data-image-src]' ).val( '' );
		$field.find( '[data-image-preview]' ).attr( 'src', '' ).hide();
	} );
} )( jQuery );
