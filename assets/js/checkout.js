/**
 * Neat Checkout: layout behaviour on top of WooCommerce's checkout.js.
 * WooCommerce still owns validation, AJAX updates, order submission and gateways.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var root = document.querySelector( '.neat-checkout' );
		if ( ! root ) {
			return;
		}

		var cfg = window.neatCheckout || {};
		var $root = $( root );
		var $body = $( document.body );
		var steps = cfg.steps || [];
		var multi = root.getAttribute( 'data-layout' ) === 'multi_step' && steps.length > 1;
		var current = steps[ 0 ];

		root.classList.add( 'neat-js' );

		// Theme style on classic themes: use the theme's body text color.
		if ( cfg.textFromBody ) {
			root.style.setProperty( '--neat-text', window.getComputedStyle( document.body ).color );
		}

		/* ---------- Login form ---------- */

		// WooCommerce prints its own login markup; give it the same floating labels
		// and a tidy actions row without changing the markup it relies on.
		$root.find( 'form.login' ).each( function () {
			var $login = $( this );
			$login.find( '.form-row' ).has( 'input.input-text' ).addClass( 'neat-float' );
			$login.find( '.woocommerce-form-login__submit' ).closest( '.form-row' ).addClass( 'neat-login-actions' );
			if ( ! $login.find( '.neat-login-title' ).length && cfg.loginTitle ) {
				$( '<p class="neat-login-title"></p>' ).text( cfg.loginTitle ).prependTo( $login );
			}

			// Only the optional login box (opened from "Log in") can be closed; the
			// box shown when an account is required stays.
			if ( ! $login.is( ':visible' ) || $login.attr( 'style' ) ) {
				$( '<button type="button" class="neat-login-close"></button>' )
					.attr( 'aria-label', cfg.loginClose || 'Close' )
					.prependTo( $login );
				if ( cfg.guestAllowed ) {
					var $foot = $login.find( '.lost_password' ).addClass( 'neat-login-foot' );
					$( '<a href="#" class="neat-login-guest"></a>' ).text( cfg.loginGuest ).appendTo( $foot );
				}
			}
		} );

		function closeLogin( focusEmail ) {
			$root.find( 'form.login' ).slideUp( 200, function () {
				if ( focusEmail ) {
					$( '#billing_email' ).trigger( 'focus' );
				}
			} );
		}
		$root.on( 'click', '.neat-login-close', function ( e ) {
			e.preventDefault();
			closeLogin( false );
			$root.find( 'a.showlogin' ).first().trigger( 'focus' );
		} );
		$root.on( 'click', '.neat-login-guest', function ( e ) {
			e.preventDefault();
			closeLogin( true );
		} );

		/* ---------- Floating labels ---------- */

		function syncField( el ) {
			var row = el.closest ? el.closest( '.neat-float' ) : null;
			if ( row ) {
				// A dropdown counts as filled once a real option (not the empty "Select an option…") is chosen.
				row.classList.toggle( 'neat-filled', el.value !== '' && el.value !== null );
			}
		}
		function syncAll() {
			root.querySelectorAll( '.neat-float input, .neat-float select, .neat-float textarea' ).forEach( syncField );
		}
		$root.on( 'input change', '.neat-float :input', function ( e ) {
			var row = this.closest( '.neat-float' );
			var was = row && row.classList.contains( 'neat-filled' );
			syncField( this );
			// Animate the label only when typing starts in an empty field.
			if ( e.type === 'input' && row && ! was && row.classList.contains( 'neat-filled' ) ) {
				row.classList.add( 'neat-label-anim' );
				window.setTimeout( function () {
					row.classList.remove( 'neat-label-anim' );
				}, 300 );
			}
		} );
		document.addEventListener( 'animationstart', function ( e ) {
			if ( e.animationName === 'neat-autofill' ) {
				syncField( e.target );
			}
		}, true );
		$body.on( 'country_to_state_changed updated_checkout', syncAll );
		syncAll();

		/* ---------- Mobile summary toggle ---------- */

		$root.on( 'click', '.neat-toggle', function () {
			var open = root.classList.toggle( 'neat-summary-open' );
			var text = this.querySelector( '.neat-toggle-text' );
			this.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( text ) {
				text.textContent = this.getAttribute( open ? 'data-hide' : 'data-show' );
			}
		} );

		/* ---------- Notices ---------- */

		// WooCommerce shows checkout errors in the first notices wrapper on the page.
		// Themes and plugins can print one at the top of <body>, outside this layout,
		// so move its content into ours and drop it.
		var ownNotices = root.querySelector( '.neat-main .woocommerce-notices-wrapper' );
		if ( ownNotices ) {
			document.querySelectorAll( '.woocommerce-notices-wrapper' ).forEach( function ( wrapper ) {
				if ( ! root.contains( wrapper ) ) {
					while ( wrapper.firstChild ) {
						ownNotices.appendChild( wrapper.firstChild );
					}
					wrapper.remove();
				}
			} );
		}

		/* ---------- Shipping info popup ---------- */

		var infoDialog = document.getElementById( 'neat-shipping-info' );
		if ( infoDialog && typeof infoDialog.showModal === 'function' ) {
			// Delegated: the button sits in the totals, which WooCommerce re-renders.
			$root.on( 'click', '.neat-info', function ( e ) {
				e.preventDefault();
				infoDialog.showModal();
			} );
			infoDialog.addEventListener( 'click', function ( e ) {
				// Close on the close button or a click on the backdrop.
				if ( e.target === infoDialog || e.target.closest( '[data-neat-modal-close]' ) ) {
					infoDialog.close();
				}
			} );
		} else {
			$root.find( '.neat-info' ).remove();
		}

		/* ---------- Loading state ---------- */

		$body.on( 'update_checkout', function () {
			root.classList.add( 'neat-updating' );
		} );
		$body.on( 'updated_checkout checkout_error', function () {
			root.classList.remove( 'neat-updating' );
		} );

		/* ---------- Discount code ---------- */

		$root.on( 'input', '.neat-coupon input[name="coupon_code"]', function () {
			$( this ).closest( 'form' ).find( 'button' ).prop( 'disabled', ! $.trim( this.value ) );
		} );

		$root.on( 'submit', 'form.neat-coupon', function ( e ) {
			e.preventDefault();
			var params = window.wc_checkout_params;
			var $form = $( this );
			var $input = $form.find( 'input[name="coupon_code"]' );
			var $notices = $form.find( '.neat-coupon-notices' );
			var code = $.trim( $input.val() );
			if ( ! params || ! code ) {
				return;
			}

			$notices.empty();
			$form.addClass( 'is-loading' );

			$.ajax( {
				type: 'POST',
				url: params.wc_ajax_url.toString().replace( '%%endpoint%%', 'apply_coupon' ),
				data: {
					security: params.apply_coupon_nonce,
					coupon_code: code,
					billing_email: $( '#billing_email' ).val() || ''
				},
				dataType: 'html'
			} ).done( function ( html ) {
				$notices.html( html );
				if ( html.indexOf( 'woocommerce-error' ) === -1 && html.indexOf( 'is-error' ) === -1 ) {
					$input.val( '' ).trigger( 'input' );
				}
				$body.trigger( 'applied_coupon_in_checkout', [ code ] );
				$body.trigger( 'update_checkout', { update_shipping_method: false } );
			} ).always( function () {
				$form.removeClass( 'is-loading' );
			} );
		} );

		/* ---------- Inputs that extensions print in the order summary ---------- */

		// The summary column sits outside the checkout form. Extensions that add
		// inputs to the order review (e.g. Subscriptions' recurring shipping methods,
		// tip or donation fields) still need them to refresh totals and be submitted.
		$root.on( 'change', '.neat-aside :input[name]', function () {
			if ( ! $( this ).closest( 'form.neat-coupon' ).length ) {
				$body.trigger( 'update_checkout' );
			}
		} );

		var checkoutForm = root.querySelector( 'form.checkout' );
		if ( checkoutForm ) {
			// Capture phase: runs before WooCommerce serializes the form.
			checkoutForm.addEventListener( 'submit', function () {
				checkoutForm.querySelectorAll( '.neat-mirrored' ).forEach( function ( el ) {
					el.remove();
				} );
				root.querySelectorAll( '.neat-aside input[name], .neat-aside select[name], .neat-aside textarea[name]' ).forEach( function ( el ) {
					if ( el.closest( 'form.neat-coupon' ) || el.disabled ) {
						return;
					}
					if ( ( el.type === 'radio' || el.type === 'checkbox' ) && ! el.checked ) {
						return;
					}
					var hidden = document.createElement( 'input' );
					hidden.type = 'hidden';
					hidden.className = 'neat-mirrored';
					hidden.name = el.name;
					hidden.value = el.value;
					checkoutForm.appendChild( hidden );
				} );
			}, true );
		}

		/* ---------- Billing address: same as shipping ---------- */

		function billingSame() {
			var radio = root.querySelector( 'input[name="neatco_billing_same"]:checked' );
			return ! radio || radio.value !== '0';
		}

		// Keep billing inputs in step with shipping while "same" is chosen, so taxes
		// based on the billing address are right. The server copies them again on submit.
		function mirror() {
			if ( ! root.querySelector( 'input[name="neatco_billing_same"]' ) || ! billingSame() ) {
				return;
			}
			var values = {};
			$root.find( '.woocommerce-shipping-fields :input[name^="shipping_"]' ).each( function () {
				values[ this.name.slice( 9 ) ] = $( this ).val();
			} );

			var $country = $( '#billing_country' );
			if ( 'country' in values && $country.length && $country.val() !== values.country ) {
				$country.val( values.country ).trigger( 'change' );
			}
			Object.keys( values ).forEach( function ( key ) {
				if ( key === 'country' ) {
					return;
				}
				var $target = $( document.getElementById( 'billing_' + key ) );
				if ( $target.length && $target.val() !== values[ key ] ) {
					$target.val( values[ key ] );
				}
			} );
		}

		function billingMode() {
			var box = root.querySelector( '.neat-billing-fields' );
			if ( box ) {
				box.hidden = billingSame();
			}
			mirror();
			syncAll();
		}

		$root.on( 'change', 'input[name="neatco_billing_same"]', function () {
			billingMode();
			$body.trigger( 'update_checkout' );
		} );
		$root.on( 'change', '.woocommerce-shipping-fields :input', mirror );
		billingMode();

		/* ---------- Multi-step ---------- */

		if ( ! multi ) {
			return;
		}

		var stepEls = root.querySelectorAll( '[data-neat-step]' );

		function inStep( el, step ) {
			return ( el.getAttribute( 'data-neat-step' ) || '' ).split( ' ' ).indexOf( step ) !== -1;
		}

		function fieldText( id ) {
			var el = document.getElementById( id );
			if ( ! el || ! el.value ) {
				return '';
			}
			if ( el.tagName === 'SELECT' ) {
				var opt = el.options[ el.selectedIndex ];
				return opt ? $.trim( opt.text ) : '';
			}
			return $.trim( el.value );
		}

		function setReview( key, value ) {
			var row = root.querySelector( '[data-neat-review="' + key + '"]' );
			if ( ! row ) {
				return;
			}
			var only = row.getAttribute( 'data-neat-only' );
			row.querySelector( '[data-neat-value]' ).textContent = value;
			row.hidden = ! value || ( only && only !== current );
		}

		function review() {
			var prefix = cfg.shipAddress ? 'shipping_' : 'billing_';
			var address = [ 'address_1', 'address_2', 'city', 'state', 'postcode', 'country' ]
				.map( function ( key ) {
					return fieldText( prefix + key );
				} )
				.filter( Boolean )
				.join( ', ' );
			var $rate = $root.find( 'input[name^="shipping_method"]:checked' ).first().closest( '.neat-rate' );
			var method = $rate.length
				? $.trim( $rate.find( '.neat-rate-name' ).text() ) + ' · ' + $.trim( $rate.find( '.neat-rate-price' ).text() )
				: '';

			setReview( 'contact', fieldText( 'billing_email' ) );
			setReview( 'address', address );
			setReview( 'method', method );
		}

		function crumbs() {
			var at = steps.indexOf( current );
			root.querySelectorAll( '[data-neat-crumb]' ).forEach( function ( li ) {
				var step = li.getAttribute( 'data-neat-crumb' );
				var index = steps.indexOf( step );
				var button = li.querySelector( 'button' );
				li.classList.toggle( 'is-current', step === current );
				if ( button ) {
					button.disabled = index >= at;
					if ( step === current ) {
						button.setAttribute( 'aria-current', 'step' );
					} else {
						button.removeAttribute( 'aria-current' );
					}
				}
			} );
		}

		function show( step, push ) {
			if ( steps.indexOf( step ) === -1 ) {
				step = steps[ 0 ];
			}
			current = step;
			stepEls.forEach( function ( el ) {
				el.classList.toggle( 'is-current', inStep( el, step ) );
			} );
			crumbs();
			review();
			syncAll();

			if ( push ) {
				window.history.pushState( { neatStep: step }, '', '#' + step );
			}
			var top = root.getBoundingClientRect().top + window.pageYOffset;
			if ( window.pageYOffset > top ) {
				window.scrollTo( 0, top );
			}
			if ( step !== steps[ 0 ] ) {
				$body.trigger( 'update_checkout' );
			}
		}

		// Use WooCommerce's own field validation on the visible fields of a step.
		function validate( step ) {
			var $step = $root.find( '.neat-step[data-neat-step="' + step + '"]' );
			$step.find( '.input-text, select, input:checkbox' ).filter( ':visible' ).trigger( 'validate' );

			var $bad = $step.find( '.woocommerce-invalid' ).filter( ':visible' );
			if ( $bad.length ) {
				$bad.first().find( ':input' ).first().trigger( 'focus' );
				return false;
			}
			if ( step === 'shipping' && ! $step.find( 'input[name^="shipping_method"]' ).length ) {
				return false;
			}
			return true;
		}

		function go( step ) {
			if ( steps.indexOf( step ) > steps.indexOf( current ) && ! validate( current ) ) {
				return;
			}
			show( step, true );
		}

		$root.on( 'click', '[data-neat-go]', function ( e ) {
			e.preventDefault();
			go( this.getAttribute( 'data-neat-go' ) );
		} );

		// Enter in a field moves to the next step instead of placing the order early.
		$root.on( 'keydown', 'form.checkout :input', function ( e ) {
			var last = current === steps[ steps.length - 1 ];
			if ( e.key !== 'Enter' || last || this.tagName === 'TEXTAREA' || this.type === 'submit' || this.type === 'button' ) {
				return;
			}
			e.preventDefault();
			go( steps[ steps.indexOf( current ) + 1 ] );
		} );

		window.addEventListener( 'popstate', function () {
			var step = window.location.hash.replace( '#', '' );
			if ( steps.indexOf( step ) !== -1 ) {
				show( step, false );
			}
		} );

		$body.on( 'updated_checkout', review );

		// The step that holds a field. A hidden billing field ("Same as shipping")
		// is really the shipping field it was copied from.
		function stepOf( id ) {
			var el = document.getElementById( id );
			if ( el && id.indexOf( 'billing_' ) === 0 && ! $( el ).is( ':visible' ) && billingSame() ) {
				el = document.getElementById( 'shipping_' + id.slice( 8 ) ) || el;
			}
			var step = el ? $( el ).closest( '.neat-step' ).attr( 'data-neat-step' ) : '';
			return steps.indexOf( step ) === -1 ? '' : step;
		}

		// After a failed order, open the earliest step that has a field with an error.
		$body.on( 'checkout_error', function () {
			var target = '';
			$root.find( '.woocommerce-NoticeGroup-checkout [data-id], .woocommerce-notices-wrapper [data-id], .woocommerce-error [data-id]' ).each( function () {
				var step = stepOf( this.getAttribute( 'data-id' ) );
				if ( step && ( ! target || steps.indexOf( step ) < steps.indexOf( target ) ) ) {
					target = step;
				}
			} );
			if ( target && target !== current ) {
				show( target, true );
			}
		} );

		show( steps[ 0 ], false );
		window.history.replaceState( { neatStep: steps[ 0 ] }, '', '#' + steps[ 0 ] );
	} );
}( jQuery ) );
