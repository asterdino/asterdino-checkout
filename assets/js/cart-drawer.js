/**
 * Asterdino Checkout: slide cart.
 * Contents come from WooCommerce cart fragments, so the drawer stays in sync
 * with add-to-cart buttons, other tabs and the theme's own cart count.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var drawer = document.getElementById( 'adc-drawer' );
		if ( ! drawer ) {
			return;
		}

		var cfg = window.asterdinoDrawer || {};
		var $body = $( document.body );
		var panel = drawer.querySelector( '.adc-drawer-panel' );
		var lastFocus = null;
		var busy = false;

		// Theme style on classic themes: use the theme's body colors.
		if ( cfg.textFromBody ) {
			var bodyStyle = window.getComputedStyle( document.body );
			drawer.style.setProperty( '--adc-text', bodyStyle.color );
			if ( bodyStyle.backgroundColor && bodyStyle.backgroundColor !== 'transparent' && bodyStyle.backgroundColor !== 'rgba(0, 0, 0, 0)' ) {
				drawer.style.setProperty( '--adc-panel-bg', bodyStyle.backgroundColor );
			}
		}

		function isOpen() {
			return drawer.classList.contains( 'is-open' );
		}

		function open() {
			if ( isOpen() ) {
				return;
			}
			lastFocus = document.activeElement;
			drawer.removeAttribute( 'inert' );
			drawer.classList.add( 'is-open' );
			document.documentElement.classList.add( 'adc-drawer-lock' );
			window.setTimeout( function () {
				panel.focus();
			}, 50 );
			$body.trigger( 'asterdino_drawer_opened' );
		}

		function close() {
			if ( ! isOpen() ) {
				return;
			}
			drawer.classList.remove( 'is-open' );
			drawer.setAttribute( 'inert', '' );
			document.documentElement.classList.remove( 'adc-drawer-lock' );
			if ( lastFocus && lastFocus.focus ) {
				lastFocus.focus();
			}
			$body.trigger( 'asterdino_drawer_closed' );
		}

		window.AsterdinoDrawer = { open: open, close: close };

		function replaceFragments( fragments ) {
			$.each( fragments, function ( selector, html ) {
				$( selector ).replaceWith( html );
			} );
		}

		/* ---------- Opening and closing ---------- */

		$( drawer ).on( 'click', '[data-adc-close]', function ( e ) {
			e.preventDefault();
			close();
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( ! isOpen() ) {
				return;
			}
			if ( e.key === 'Escape' ) {
				close();
				return;
			}
			// Keep keyboard focus inside the drawer.
			if ( e.key === 'Tab' ) {
				var items = panel.querySelectorAll( 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])' );
				if ( ! items.length ) {
					return;
				}
				var first = items[ 0 ];
				var last = items[ items.length - 1 ];
				if ( e.shiftKey && ( document.activeElement === first || document.activeElement === panel ) ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			}
		} );

		// Cart icons and cart links open the drawer. Capture phase, so it runs
		// before theme or block handlers on the same element.
		document.addEventListener( 'click', function ( e ) {
			var target = e.target;
			if ( ! cfg.selector || ! target || ! target.closest || target.closest( '#adc-drawer' ) ) {
				return;
			}
			if ( e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 ) {
				return;
			}
			var trigger = null;
			try {
				trigger = target.closest( cfg.selector );
			} catch ( err ) {
				return; // Invalid selector in the settings.
			}
			if ( ! trigger ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			open();
		}, true );

		// AJAX add to cart (shop and archive pages).
		$body.on( 'added_to_cart', function ( e, fragments ) {
			if ( fragments ) {
				replaceFragments( fragments );
			}
			if ( cfg.openOnAdd ) {
				open();
			}
		} );

		// Add to cart from WooCommerce blocks (Store API).
		document.body.addEventListener( 'wc-blocks_added_to_cart', function ( e ) {
			if ( e.detail && e.detail.asterdino_checkout ) {
				return;
			}
			$body.trigger( 'wc_fragment_refresh' );
			if ( cfg.openOnAdd ) {
				open();
			}
		} );

		// Added with a normal form post (single product page): the server flags it.
		if ( drawer.hasAttribute( 'data-open-now' ) ) {
			open();
		}

		/* ---------- Quantity and remove ---------- */

		// Tell everything else on the page that the cart changed. Classic widgets
		// update through WooCommerce fragments; block themes' Mini-Cart reads the
		// Store API, so ask it to reload as well.
		function notifyCartChanged() {
			try {
				document.body.dispatchEvent( new CustomEvent( 'wc-blocks_removed_from_cart', {
					bubbles: true,
					cancelable: true,
					detail: { preserveCartData: false, asterdino_checkout: true }
				} ) );
			} catch ( err ) {}
			try {
				var store = window.wp && window.wp.data && window.wp.data.dispatch( 'wc/store/cart' );
				if ( store && typeof store.invalidateResolutionForStore === 'function' ) {
					store.invalidateResolutionForStore();
				}
			} catch ( err ) {}
			$body.trigger( 'asterdino_cart_updated' );
		}

		function update( key, quantity, retried ) {
			var content = drawer.querySelector( '.adc-drawer-content' );
			if ( busy || ! content || ! cfg.endpoint ) {
				return;
			}
			busy = true;
			content.classList.add( 'is-loading' );

			$.ajax( {
				type: 'POST',
				url: cfg.endpoint,
				data: {
					key: key,
					quantity: quantity,
					security: content.getAttribute( 'data-nonce' )
				},
				dataType: 'json'
			} ).done( function ( response ) {
				if ( response && response.fragments ) {
					replaceFragments( response.fragments );
					if ( quantity === 0 ) {
						$body.trigger( 'removed_from_cart', [ response.fragments, response.cart_hash ] );
					} else {
						// Let WooCommerce store the new fragments for the next page view.
						$body.trigger( 'wc_fragment_refresh' );
					}
					notifyCartChanged();
				}
			} ).fail( function ( xhr ) {
				// A cached page can carry an old nonce: refresh the fragments, then try once more.
				if ( xhr.status === 403 && ! retried ) {
					$body.one( 'wc_fragments_refreshed', function () {
						update( key, quantity, true );
					} );
					$body.trigger( 'wc_fragment_refresh' );
				}
			} ).always( function () {
				busy = false;
				var current = drawer.querySelector( '.adc-drawer-content' );
				if ( current ) {
					current.classList.remove( 'is-loading' );
				}
			} );
		}

		$( drawer ).on( 'click', '[data-adc-qty]', function ( e ) {
			e.preventDefault();
			var key = $( this ).closest( '[data-key]' ).attr( 'data-key' );
			var quantity = parseInt( this.getAttribute( 'data-adc-qty' ), 10 );
			if ( key && quantity >= 0 ) {
				update( key, quantity, false );
			}
		} );
	} );
}( jQuery ) );
