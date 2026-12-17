( function () {
	'use strict';

	function each( list, callback ) {
		Array.prototype.forEach.call( list, callback );
	}

	function getItems( root ) {
		var items = [];
		each( root.children, function ( child ) {
			if ( child && child.hasAttribute && child.hasAttribute( 'data-wpck-order-id' ) ) {
				items.push( child );
			}
		} );
		return items;
	}

	function getStatus( root ) {
		var section = root.closest( '.wpck-order-section' ) || root.closest( '.wrap' );
		var status  = section ? section.querySelector( '.wpck-order-status' ) : null;
		if ( status ) {
			return status;
		}
		status = document.createElement( 'p' );
		status.className = 'wpck-order-status';
		status.setAttribute( 'aria-live', 'polite' );
		if ( root.parentNode ) {
			root.parentNode.insertBefore( status, root );
		}
		return status;
	}

	function setup( root ) {
		var dragged = null;
		var busy    = false;
		var pending = false;
		var status  = getStatus( root );

		function announce( message, isError ) {
			status.textContent = message;
			status.classList.toggle( 'is-error', Boolean( isError ) );
		}

		function save() {
			if ( busy ) {
				pending = true;
				return;
			}

			var ids = getItems( root ).map( function ( item ) {
				return item.getAttribute( 'data-wpck-order-id' );
			} );
			var type = root.getAttribute( 'data-wpck-order-type' ) || '';
			var tax  = root.getAttribute( 'data-wpck-order-taxonomy' ) || '';
			var nonce = root.getAttribute( 'data-wpck-order-nonce' ) || '';

			if ( ! ids.length || ! type || ! nonce || ! window.fetch ) {
				return;
			}

			busy = true;
			root.classList.add( 'is-saving' );
			announce( window.wpckOrder && wpckOrder.saving ? wpckOrder.saving : 'Saving order…' );

			var data = new FormData();
			data.append( 'action', 'wpck_save_order' );
			data.append( 'nonce', nonce );
			data.append( 'order_type', type );
			if ( tax ) {
				data.append( 'taxonomy', tax );
			}
			ids.forEach( function ( id ) {
				data.append( 'ids[]', id );
			} );

			fetch( window.ajaxurl, {
				method: 'POST',
				credentials: 'same-origin',
				body: data
			} ).then( function ( response ) {
				return response.json();
			} ).then( function ( payload ) {
				if ( payload && payload.success ) {
					announce( payload.data && payload.data.message ? payload.data.message : 'Order saved.' );
				} else {
					announce( payload && payload.data && payload.data.message ? payload.data.message : 'The order could not be saved.', true );
				}
			} ).catch( function () {
				announce( 'The order could not be saved.', true );
			} ).finally( function () {
				busy = false;
				root.classList.remove( 'is-saving' );
				if ( pending ) {
						pending = false;
					save();
				}
			} );
		}

		root.addEventListener( 'dragstart', function ( event ) {
			var handle = event.target.closest ? event.target.closest( '.wpck-drag-handle' ) : null;
			if ( ! handle ) {
				return;
			}
			dragged = handle.closest( '[data-wpck-order-id]' );
			if ( ! dragged ) {
				return;
			}
			dragged.classList.add( 'is-dragging' );
			if ( event.dataTransfer ) {
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData( 'text/plain', dragged.getAttribute( 'data-wpck-order-id' ) );
			}
		} );

		root.addEventListener( 'dragover', function ( event ) {
			if ( ! dragged ) {
				return;
			}
			event.preventDefault();
			if ( event.dataTransfer ) {
				event.dataTransfer.dropEffect = 'move';
			}
			var target = event.target.closest ? event.target.closest( '[data-wpck-order-id]' ) : null;
			if ( ! target || target === dragged || target.parentNode !== root ) {
				return;
			}
			var rect = target.getBoundingClientRect();
			if ( event.clientY > rect.top + ( rect.height / 2 ) ) {
				root.insertBefore( dragged, target.nextSibling );
			} else {
				root.insertBefore( dragged, target );
			}
		} );

		root.addEventListener( 'dragend', function () {
			if ( ! dragged ) {
				return;
			}
			dragged.classList.remove( 'is-dragging' );
			dragged = null;
		} );

		root.addEventListener( 'drop', function ( event ) {
			if ( ! dragged ) {
				return;
			}
			event.preventDefault();
			dragged.classList.remove( 'is-dragging' );
			dragged = null;
			save();
		} );

		root.addEventListener( 'click', function ( event ) {
			var button = event.target.closest ? event.target.closest( '.wpck-order-move' ) : null;
			if ( ! button ) {
				return;
			}
			event.preventDefault();
			var item = button.closest( '[data-wpck-order-id]' );
			if ( ! item || ! item.parentNode ) {
				return;
			}
			if ( 'up' === button.getAttribute( 'data-direction' ) && item.previousElementSibling ) {
				root.insertBefore( item, item.previousElementSibling );
				save();
			} else if ( 'down' === button.getAttribute( 'data-direction' ) && item.nextElementSibling ) {
				var next = item.nextElementSibling;
				if ( next.nextElementSibling ) {
					root.insertBefore( item, next.nextElementSibling );
				} else {
					root.appendChild( item );
				}
				save();
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		each( document.querySelectorAll( '[data-wpck-order-type]' ), setup );
	} );
}() );
