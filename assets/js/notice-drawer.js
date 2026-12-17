( function () {
	'use strict';

	var node  = null;
	var panel = null;
	var list  = null;
	var count = null;
	var busy  = false;
	var timer = null;

	function uniqueNotices() {
		var scope = document.getElementById( 'wpbody-content' ) || document.body;
		var found = scope.querySelectorAll( '.notice, .updated, .error, .update-nag' );
		var out   = [];
		Array.prototype.forEach.call( found, function ( item ) {
			if ( ! item || ! item.parentNode ) {
				return;
			}
			if ( item.closest( '.wpck-notice-drawer-panel' ) || item.classList.contains( 'wpck-order-status' ) ) {
				return;
			}
			if ( out.indexOf( item ) === -1 ) {
				out.push( item );
			}
		} );
		return out;
	}

	function setOpen( open ) {
		if ( ! panel || ! node ) {
			return;
		}
		panel.hidden = ! open;
		var trigger = node.querySelector( 'a' );
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( open ) {
			var close = panel.querySelector( '.wpck-notice-drawer-close' );
			if ( close ) {
				close.focus();
			}
		}
	}

	function updateCount() {
		if ( ! list || ! count || ! node ) {
			return;
		}
		var total = list.querySelectorAll( '.notice, .updated, .error, .update-nag' ).length;
		count.textContent = String( total );
		node.classList.toggle( 'wpck-has-notices', total > 0 );
	}

	function refresh() {
		if ( busy || ! list || ! count ) {
			return;
		}
		busy = true;
		var notices = uniqueNotices();
		var empty   = list.querySelector( '.wpck-notice-empty' );

		if ( empty ) {
			empty.parentNode.removeChild( empty );
		}

		notices.forEach( function ( notice ) {
			list.appendChild( notice );
		} );

		if ( ! list.querySelector( '.notice, .updated, .error, .update-nag' ) ) {
			empty = document.createElement( 'p' );
			empty.className = 'wpck-notice-empty';
			empty.textContent = 'No notices right now.';
			list.appendChild( empty );
		}

		updateCount();
		busy = false;
	}

	function scheduleRefresh() {
		if ( timer ) {
			window.clearTimeout( timer );
		}
		timer = window.setTimeout( refresh, 50 );
	}

	function buildPanel() {
		panel = document.createElement( 'div' );
		panel.id = 'wpck-notice-drawer-panel';
		panel.className = 'wpck-notice-drawer-panel';
		panel.hidden = true;
		panel.setAttribute( 'role', 'dialog' );
		panel.setAttribute( 'aria-modal', 'false' );
		panel.setAttribute( 'aria-labelledby', 'wpck-notice-drawer-heading' );

		var head = document.createElement( 'div' );
		head.className = 'wpck-notice-drawer-head';
		var heading = document.createElement( 'h2' );
		heading.id = 'wpck-notice-drawer-heading';
		heading.textContent = 'Notices';
		var close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'wpck-notice-drawer-close';
		close.textContent = 'Close';
		close.addEventListener( 'click', function () {
			setOpen( false );
			node.focus();
		} );
		head.appendChild( heading );
		head.appendChild( close );

		list = document.createElement( 'div' );
		list.className = 'wpck-notice-list';
		list.setAttribute( 'aria-live', 'polite' );
		list.addEventListener( 'click', function ( event ) {
			if ( event.target.closest && event.target.closest( '.notice-dismiss' ) ) {
				window.setTimeout( updateCount, 250 );
			}
		} );

		panel.appendChild( head );
		panel.appendChild( list );
		document.body.appendChild( panel );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		node = document.getElementById( 'wp-admin-bar-wpck-notice-drawer' );
		if ( ! node ) {
			return;
		}
		var link = node.querySelector( 'a' );
		if ( ! link ) {
			return;
		}
		link.setAttribute( 'role', 'button' );
		link.setAttribute( 'aria-expanded', 'false' );
		link.setAttribute( 'aria-controls', 'wpck-notice-drawer-panel' );
		count = node.querySelector( '.wpck-notice-count' );
		buildPanel();

		link.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			setOpen( panel.hidden );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( panel.hidden ) {
				return;
			}
			if ( ! panel.contains( event.target ) && ! link.contains( event.target ) ) {
				setOpen( false );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! panel.hidden ) {
				setOpen( false );
				link.focus();
			}
		} );

		refresh();
		var scope = document.getElementById( 'wpbody-content' );
		if ( scope && window.MutationObserver ) {
			new MutationObserver( scheduleRefresh ).observe( scope, { childList: true, subtree: true } );
		}
	} );
}() );
