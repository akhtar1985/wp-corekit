( function ( $ ) {
	'use strict';

	var frame;

	$( document ).on( 'click', '.wpck-term-image-select', function ( event ) {
		event.preventDefault();
		var $wrap = $( this ).closest( '.wpck-term-image' );

		if ( ! frame ) {
			frame = wp.media( {
				title: window.wpckTermFields.title,
				button: { text: window.wpckTermFields.button },
				library: { type: 'image' },
				multiple: false
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				var $current = $( '.wpck-term-image-select' ).first().closest( '.wpck-term-image' );
				$current.find( 'input[name="wpck_term_image"]' ).val( attachment.id );
				$current.find( '.wpck-term-image-preview' ).empty().append( $( '<img>' ).attr( { src: url, alt: '' } ) );
				$current.find( '.wpck-term-image-remove' ).prop( 'hidden', false );
			} );
		}

		frame.open();
	} );

	$( document ).on( 'click', '.wpck-term-image-remove', function ( event ) {
		event.preventDefault();
		var $wrap = $( this ).closest( '.wpck-term-image' );
		$wrap.find( 'input[name="wpck_term_image"]' ).val( '0' );
		$wrap.find( '.wpck-term-image-preview' ).empty();
		$( this ).prop( 'hidden', true );
	} );

	$( document ).on( 'input change', '.wpck-term-colour-picker', function () {
		$( this ).closest( '.wpck-term-field' ).find( '.wpck-term-colour-text' ).val( this.value );
	} );

	$( document ).on( 'input', '.wpck-term-colour-text', function () {
		var value = String( this.value );
		if ( /^#[0-9a-fA-F]{6}$/.test( value ) ) {
			$( this ).closest( '.wpck-term-field' ).find( '.wpck-term-colour-picker' ).val( value );
		}
	} );
} )( jQuery );