/**
 * Neat Checkout admin: add and remove custom field rows.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '.neatco-add' );
		if ( add ) {
			e.preventDefault();
			var cell = add.closest( 'td' );
			var template = cell.querySelector( 'template.neatco-template' );
			var body = cell.querySelector( '.neatco-repeater tbody' );
			var index = 'n' + Date.now();
			body.insertAdjacentHTML( 'beforeend', template.innerHTML.split( '__i__' ).join( index ) );
			var rows = body.querySelectorAll( '.neatco-row' );
			var label = rows[ rows.length - 1 ].querySelector( 'input[type="text"]' );
			if ( label ) {
				label.focus();
			}
			return;
		}

		var remove = e.target.closest( '.neatco-remove' );
		if ( remove ) {
			e.preventDefault();
			remove.closest( '.neatco-row' ).remove();
		}
	} );
}() );
