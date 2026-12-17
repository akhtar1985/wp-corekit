/**
 * Saved list views: reads the columns the list shows, and applies saved ones.
 *
 * The columns are read from the list table itself and from the Screen Options
 * checkboxes, because those are what WordPress 7.2 actually renders. wp-admin
 * used to keep this state in a `window.hiddenColumns` object; that global is
 * gone from recent WordPress, and the `#the-list-region` wrapper is too, so a
 * script that leans on either silently stores an empty column list and shows
 * every column back. When both exist they are still kept in step, so the same
 * script works on an older install.
 *
 * Without JavaScript the form still saves and applies a view; only the column
 * part then keeps core's default columns.
 */
(function () {
	'use strict';

	function splitColumns(value) {
		if (!value) {
			return [];
		}
		return String(value).split(',').map(function (item) {
			return String(item).trim();
		}).filter(function (item) {
			return item.length > 0;
		});
	}

	/** The table that holds the list, not the thickbox or the media views. */
	function listTable() {
		var body = document.getElementById('the-list');
		var node = body;
		while (node && node.nodeName !== 'TABLE') {
			node = node.parentNode;
		}
		if (node) {
			return node;
		}
		return document.querySelector('table.wp-list-table');
	}

	/** The column a cell belongs to, or an empty string when it has none. */
	function columnOf(cell) {
		var names = String(cell.className || '').split(/\s+/);
		var i;
		for (i = 0; i < names.length; i += 1) {
			if (names[i].indexOf('column-') === 0) {
				return names[i].substring('column-'.length);
			}
		}
		// The checkbox column carries check-column and, on some screens, no name.
		return names.indexOf('check-column') !== -1 ? 'cb' : '';
	}

	/** Whether the browser is showing this cell right now. */
	function visible(cell) {
		if (!cell) {
			return false;
		}
		var style = window.getComputedStyle ? window.getComputedStyle(cell) : cell.currentStyle;
		if (style && (style.display === 'none' || style.visibility === 'hidden')) {
			return false;
		}
		return cell.offsetParent !== null || cell.offsetWidth > 0 || cell.offsetHeight > 0;
	}

	/** Every column the screen offers, in the order the header lists them. */
	function allColumns() {
		var out = [];
		var seen = [];
		var add = function (id) {
			id = String(id);
			if (id && seen.indexOf(id) === -1) {
				seen.push(id);
				out.push(id);
			}
		};
		var table = listTable();
		var cells = table ? table.querySelectorAll('thead th, thead td, tbody tr:first-child th, tbody tr:first-child td, tfoot th, tfoot td') : [];
		Array.prototype.forEach.call(cells, function (cell) {
			add(columnOf(cell));
		});
		// Columns core hides are not in the table at all; Screen Options still names them.
		Array.prototype.forEach.call(document.querySelectorAll('#screen-options-wrap input[name$="-hide"]'), function (box) {
			add(box.value);
		});
		if (window.hiddenColumns && typeof window.hiddenColumns === 'object') {
			(window.hiddenColumns.shown || []).forEach(add);
			(window.hiddenColumns.hidden || []).forEach(add);
		}
		return out;
	}

	/** The columns on screen now, in the order they read left to right. */
	function currentColumns() {
		var table = listTable();
		var heads = table ? table.querySelectorAll('thead th, thead td') : [];
		var out = [];
		var seen = [];
		Array.prototype.forEach.call(heads, function (cell) {
			var id = columnOf(cell);
			if (!id || seen.indexOf(id) !== -1) {
				return;
			}
			seen.push(id);
			if (visible(cell)) {
				out.push(id);
			}
		});
		if (out.length) {
			return out.join(',');
		}
		// Nothing rendered: fall back to the panel, then to the old global.
		var boxes = document.querySelectorAll('#screen-options-wrap input[name$="-hide"]');
		if (boxes.length) {
			var picked = [];
			Array.prototype.forEach.call(boxes, function (box) {
				if (box.checked) {
					picked.push(box.value);
				}
			});
			return picked.join(',');
		}
		if (window.hiddenColumns && typeof window.hiddenColumns === 'object') {
			return (window.hiddenColumns.shown || []).map(String).join(',');
		}
		return null;
	}

	/** Core's own starting set: the columns named in the page, plus no extras. */
	function naturalColumns(initial, core) {
		return splitColumns(initial).concat(splitColumns(core)).join(',');
	}

	/** Shows exactly the given columns, in place, without a reload. */
	function applyColumns(columns) {
		var wanted = splitColumns(columns);
		if (!wanted.length) {
			return;
		}
		var table = listTable();
		if (!table) {
			return;
		}
		var cells = table.querySelectorAll('th, td');
		Array.prototype.forEach.call(cells, function (cell) {
			var id = columnOf(cell);
			if (!id) {
				return;
			}
			var on = wanted.indexOf(id) !== -1;
			cell.style.display = on ? '' : 'none';
			cell.setAttribute('aria-hidden', on ? 'false' : 'true');
		});

		// Keep the panel and, when it exists, core's own state in step.
		Array.prototype.forEach.call(document.querySelectorAll('#screen-options-wrap input[name$="-hide"]'), function (box) {
			box.checked = wanted.indexOf(box.value) !== -1;
		});
		if (window.hiddenColumns && typeof window.hiddenColumns === 'object') {
			var every = allColumns();
			window.hiddenColumns.shown = every.filter(function (id) {
				return wanted.indexOf(id) !== -1;
			});
			window.hiddenColumns.hidden = every.filter(function (id) {
				return wanted.indexOf(id) === -1;
			});
		}
	}

	/** A field inside a form, written just before that form is submitted. */
	function fillOnSubmit(fieldId, value) {
		var field = document.getElementById(fieldId);
		if (field && value !== null) {
			field.value = value;
		}
	}

	// Saving a view: copy the live columns and the restore address.
	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!form || !form.id) {
			return;
		}
		if (form.id === 'wpck-presets-save') {
			fillOnSubmit('wpck-presets-columns', form.getAttribute('data-live-columns') === '1' ? currentColumns() : null);
		}
		if (form.id === 'wpck-presets-overwrite') {
			fillOnSubmit('wpck-presets-overwrite-columns', currentColumns());
		}
	}, true);

	// Applying a view's columns after the new list has loaded.
	if (window.wpListPresetsApply) {
		applyColumns(window.wpListPresetsApply);
	}

	window.wpckListPresets = {
		currentColumns: currentColumns,
		naturalColumns: naturalColumns,
		applyColumns: applyColumns,
		splitColumns: splitColumns,
		allColumns: allColumns
	};
}());
