/**
 * Asterdino Checkout admin: add and remove custom field rows.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '.asterdino-checkout-add' );
		if ( add ) {
			e.preventDefault();
			var cell = add.closest( 'td' );
			var template = cell.querySelector( 'template.asterdino-checkout-template' );
			var body = cell.querySelector( '.asterdino-checkout-repeater tbody' );
			var index = 'n' + Date.now();
			body.insertAdjacentHTML( 'beforeend', template.innerHTML.split( '__i__' ).join( index ) );
			var rows = body.querySelectorAll( '.asterdino-checkout-row' );
			var label = rows[ rows.length - 1 ].querySelector( 'input[type="text"]' );
			if ( label ) {
				label.focus();
			}
			return;
		}

		var remove = e.target.closest( '.asterdino-checkout-remove' );
		if ( remove ) {
			e.preventDefault();
			remove.closest( '.asterdino-checkout-row' ).remove();
		}
	} );
}() );
