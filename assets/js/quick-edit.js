( function () {
	'use strict';

	function fill( id ) {
		var row  = document.getElementById( 'post-' + id );
		var edit = document.getElementById( 'edit-' + id );
		if ( ! row || ! edit ) {
			return false;
		}
		var source = row.querySelector( '.wpck-menu-order-value' );
		var input  = edit.querySelector( 'input[name="wpck_menu_order"]' );
		var flag   = edit.querySelector( 'input[name="wpck_order_edited"]' );
		if ( ! source || ! input ) {
			return false;
		}
		input.value = parseInt( source.textContent, 10 ) || 0;
		if ( flag ) {
			// Tells the server that the field now holds this row's order. Without it the
			// form still submits the initial 0 and a plain Quick Edit would reset the order.
			flag.value = '1';
		}
		return true;
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest ? event.target.closest( 'a.editinline, button.editinline' ) : null;
		if ( ! link ) {
			return;
		}
		var row = link.closest( 'tr' );
		var id  = link.getAttribute( 'data-id' ) || ( row && row.id ? row.id.replace( 'post-', '' ) : '' );
		if ( ! id ) {
			return;
		}
		var tries = 0;
		( function attempt() {
			if ( fill( id ) || tries >= 10 ) {
				return;
			}
			++tries;
			window.setTimeout( attempt, 20 );
		}() );
	} );
}() );
