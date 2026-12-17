( function () {
	'use strict';

	/**
	 * Removes core's own Description row, which the editor replaces.
	 *
	 * The row is hidden by a stylesheet as soon as the page loads and removed
	 * here, so the form posts one description field rather than two.
	 */
	function removeCoreRow() {
		var rows = document.querySelectorAll( '.form-table tr.term-description-wrap:not(.wpck-term-editor-row)' );
		Array.prototype.forEach.call( rows, function ( row ) {
			if ( row.parentNode ) {
				row.parentNode.removeChild( row );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', removeCoreRow );
	} else {
		removeCoreRow();
	}
}() );
