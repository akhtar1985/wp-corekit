( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data ) {
		return;
	}

	var el = wp.element.createElement;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useState = wp.element.useState;
	var useSelect = wp.data.useSelect;
	var components = wp.components || {};
	var PanelComponent = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	if ( ! PanelComponent || 'function' !== typeof useSelect ) {
		return;
	}

	var data = window.wpckEditor || {};
	var checks = data.checks || {};
	var strings = data.strings || {};
	var fallback = {
		words: '%d words',
		lastSaved: 'Last saved %s',
		summary: '%1$d of %2$d checks complete',
		complete: 'Complete',
		incomplete: 'Incomplete',
		inactive: 'ACF is not active.',
		duplicate: 'Duplicate this item',
		title: 'Publishing checklist'
	};

	function string( key ) {
		return strings[ key ] || fallback[ key ];
	}

	// Translates '%1$d of %2$d' style placeholders with positional or plain order.
	function format( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var next = 0;
		return String( template ).replace( /%(?:(\d+)\$)?[sd]/g, function ( match, position ) {
			var value = position ? args[ Number( position ) - 1 ] : args[ next++ ];
			return 'undefined' === typeof value ? match : String( value );
		} );
	}

	function textOf( html ) {
		var node = document.createElement( 'div' );
		node.innerHTML = html || '';
		return node.textContent.trim();
	}

	function wordCount( html ) {
		var text = textOf( html );
		return text ? text.split( /\s+/ ).length : 0;
	}

	// Core checks, read from the editor store so they follow the typing.
	function coreStatus( key, values ) {
		switch ( key ) {
			case 'title':
				return '' !== textOf( values.title );
			case 'content':
				return '' !== textOf( values.content );
			case 'excerpt':
				return '' !== textOf( values.excerpt );
			case 'featured':
				return Number( values.featured ) > 0;
			case 'categories':
				return Array.isArray( values.categories ) && values.categories.length > 0;
			case 'tags':
				return Array.isArray( values.tags ) && values.tags.length > 0;
			default:
				return null;
		}
	}

	// ACF fields: read the values that are on the screen right now.
	function acfApi() {
		var api = window.acf;
		if ( ! api || 'function' !== typeof api.getFields ) {
			return null;
		}
		try {
			return api.getFields();
		} catch ( error ) {
			return null;
		}
	}

	/*
	 * Returns { value: <live value> } when the field is on this screen, or null
	 * when it is not. ACF answers null for a cleared select and for a field it
	 * does not know, so the presence test cannot be the value itself: a required
	 * field the user just emptied has to read as empty, not as "not here".
	 */
	function acfEntry( name ) {
		var fields = acfApi();
		if ( ! fields || ! fields.length ) {
			return null;
		}
		for ( var index = 0; index < fields.length; index++ ) {
			var field = fields[ index ];
			if ( ! field || ! field.data || field.data.name !== name || 'function' !== typeof field.val ) {
				continue;
			}
			var inDom = ( field.$el && field.$el.length ) || ( field.$input && field.$input.length );
			if ( ! inDom ) {
				return null;
			}
			return { value: field.val() };
		}
		return null;
	}

	// Same rule PHP uses: null, false, an empty string or an empty array are
	// blank, while a stored zero is a real answer.
	function isBlank( value ) {
		if ( null === value || 'undefined' === typeof value || false === value || '' === value ) {
			return true;
		}
		return Array.isArray( value ) && 0 === value.length;
	}

	/*
	 * ACF rows start from the state PHP rendered and follow the fields on the
	 * screen. A field that is not in the DOM keeps the PHP state, so a collapsed
	 * sidebar panel never reads as an empty field.
	 */
	function useAcfRows() {
		var fields = ( data.acf && data.acf.fields ) || [];
		var state = useState( function () {
			return fields.map( function ( field ) {
				return { name: field.name, label: field.label, done: !! field.done };
			} );
		} );
		var rows = state[ 0 ];
		var setRows = state[ 1 ];
		var current = useRef( rows );

		useEffect( function () {
			var timer = 0;

			function refresh() {
				timer = 0;
				if ( ! acfApi() ) {
					return;
				}
				var next = fields.map( function ( field ) {
					var entry = acfEntry( field.name );
					return {
						name: field.name,
						label: field.label,
						done: entry ? ! isBlank( entry.value ) : !! field.done
					};
				} );
				var changed = next.length !== current.current.length ||
					next.some( function ( row, index ) {
						return row.done !== current.current[ index ].done;
					} );
				if ( changed ) {
						current.current = next;
						setRows( next );
				}
			}

			function queue() {
				if ( timer ) {
					window.clearTimeout( timer );
				}
				timer = window.setTimeout( refresh, 150 );
			}

			refresh();
			document.addEventListener( 'input', queue, true );
			document.addEventListener( 'change', queue, true );
			return function () {
				document.removeEventListener( 'input', queue, true );
				document.removeEventListener( 'change', queue, true );
				if ( timer ) {
					window.clearTimeout( timer );
				}
			};
		}, [] );

		return rows;
	}

	function row( entry ) {
		return el(
			'li',
			{ key: entry.key },
			el( 'span', {
				className: entry.done ? 'wpck-check is-complete' : 'wpck-check is-incomplete',
				'aria-hidden': 'true'
			}, entry.done ? '\u2713' : '\u2013' ),
			el( 'span', { className: 'screen-reader-text' }, entry.done ? string( 'complete' ) : string( 'incomplete' ) ),
			' ',
			entry.label
		);
	}

	function Checklist() {
		var values = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			if ( ! editor ) {
				return {};
			}
			return {
				title: editor.getEditedPostAttribute( 'title' ) || '',
					content: editor.getEditedPostAttribute( 'content' ) || '',
					excerpt: editor.getEditedPostAttribute( 'excerpt' ) || '',
					featured: editor.getEditedPostAttribute( 'featured_media' ) || 0,
					categories: editor.getEditedPostAttribute( 'categories' ) || [],
					tags: editor.getEditedPostAttribute( 'tags' ) || []
			};
		}, [] );

		var acfRows = useAcfRows();
		var entries = Object.keys( checks ).map( function ( key ) {
			return { key: key, label: checks[ key ], done: !! coreStatus( key, values ) };
		} ).concat( acfRows.map( function ( item ) {
			return { key: 'acf:' + item.name, label: item.label, done: !! item.done };
		} ) );

		var done = entries.filter( function ( entry ) {
			return entry.done;
		} ).length;

		// The saved date arrives formatted, so it matches the classic editor.
		var meta = format( string( 'words' ), wordCount( values.content ) );
		if ( data.saved ) {
			meta += ' \u00b7 ' + format( string( 'lastSaved' ), data.saved );
		}

		return el(
			'div',
			null,
			el( 'p', { className: 'wpck-meta' }, meta ),
			el( 'p', { className: 'wpck-summary' }, format( string( 'summary' ), done, entries.length ) ),
			el( 'ul', { className: 'wpck-checklist' }, entries.map( row ) )
		);
	}

	function AcfNote() {
		if ( data.acf && data.acf.active ) {
			return null;
		}
		return el( 'p', { className: 'wpck-acf-status' }, string( 'inactive' ) );
	}

	function Panel() {
		return el(
			PanelComponent,
			{
				name: 'wpck-publishing-checklist',
				title: data.title || string( 'title' ),
				className: 'wpck-editor-panel'
			},
			el( Checklist ),
			el( AcfNote ),
			data.duplicateUrl && components.Button ? el(
					components.Button,
					{ variant: 'secondary', href: data.duplicateUrl },
					string( 'duplicate' )
				) : null
		);
	}

	wp.plugins.registerPlugin( 'wpck-editor-panel', {
		render: Panel
	} );
} )( window.wp );
