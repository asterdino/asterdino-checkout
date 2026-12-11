/**
 * Asterdino Checkout: layout behaviour on top of WooCommerce's checkout.js.
 * WooCommerce still owns validation, AJAX updates, order submission and gateways.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var root = document.querySelector( '.asterdino-checkout' );
		if ( ! root ) {
			return;
		}

		var cfg = window.asterdinoCheckout || {};
		var $root = $( root );
		var $body = $( document.body );
		var steps = cfg.steps || [];
		var multi = root.getAttribute( 'data-layout' ) === 'multi_step' && steps.length > 1;
		var current = steps[ 0 ];

		root.classList.add( 'adc-js' );
		if ( cfg.nativeSelects ) {
			root.classList.add( 'adc-native-selects' );
		}

		// Theme style on classic themes: use the theme's body text color.
		if ( cfg.textFromBody ) {
			root.style.setProperty( '--adc-text', window.getComputedStyle( document.body ).color );
		}
		solidColors();

		/**
		 * Theme style mixes its neutrals from the text color with color-mix(), so
		 * they compute to translucent color(srgb …) values. Payment gateways that
		 * copy the page's colors into an iframe (Stripe) can't parse those and
		 * read the faint tint as dark, then switch to a dark theme. Resolve them
		 * to plain rgb()/rgba(), blending backgrounds over the page so they are
		 * opaque.
		 */
		function solidColors() {
			var probe = document.createElement( 'span' );
			probe.style.display = 'none';
			root.appendChild( probe );
			var read = function ( value ) {
				probe.style.color = '';
				probe.style.color = value;
				var c = window.getComputedStyle( probe ).color;
				var m = c.match( /^color\(srgb\s+([\d.e-]+)\s+([\d.e-]+)\s+([\d.e-]+)(?:\s*\/\s*([\d.e-]+))?\)$/ );
				if ( m ) {
					return [ +m[ 1 ] * 255, +m[ 2 ] * 255, +m[ 3 ] * 255, m[ 4 ] === undefined ? 1 : +m[ 4 ] ];
				}
				m = c.match( /^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:\s*[,/]\s*([\d.]+%?))?\s*\)$/ );
				if ( ! m ) {
					return null;
				}
				var a = m[ 4 ] === undefined ? 1 : ( /%$/.test( m[ 4 ] ) ? parseFloat( m[ 4 ] ) / 100 : +m[ 4 ] );
				return [ +m[ 1 ], +m[ 2 ], +m[ 3 ], a ];
			};
			var css = function ( c, opaque ) {
				var rgb = c.slice( 0, 3 ).map( Math.round ).join( ',' );
				return opaque || c[ 3 ] >= 1 ? 'rgb(' + rgb + ')' : 'rgba(' + rgb + ',' + c[ 3 ] + ')';
			};
			// The page color behind the checkout.
			var page = [ 255, 255, 255, 1 ];
			for ( var el = root; el && el.nodeType === 1; el = el.parentElement ) {
				var bg = read( window.getComputedStyle( el ).backgroundColor );
				if ( bg && bg[ 3 ] >= 1 ) {
					page = bg;
					break;
				}
			}
			var style = window.getComputedStyle( root );
			[ '--adc-summary-bg', '--adc-panel-bg', '--adc-field-bg', '--adc-bg', '--adc-muted', '--adc-border' ].forEach( function ( name ) {
				var raw = style.getPropertyValue( name ).trim();
				if ( ! raw || raw.indexOf( 'color-mix' ) === -1 ) {
					return;
				}
				var c = read( 'var(' + name + ')' );
				if ( ! c ) {
					return;
				}
				var isBg = /bg$/.test( name );
				if ( isBg && c[ 3 ] > 0 && c[ 3 ] < 1 ) {
					c = [ 0, 1, 2 ].map( function ( i ) {
						return c[ i ] * c[ 3 ] + page[ i ] * ( 1 - c[ 3 ] );
					} ).concat( 1 );
				}
				root.style.setProperty( name, css( c, isBg && c[ 3 ] > 0 ) );
			} );
			root.removeChild( probe );
		}

		/* ---------- Login form ---------- */

		// WooCommerce prints its own login markup; give it the same floating labels
		// and a tidy actions row without changing the markup it relies on.
		$root.find( 'form.login' ).each( function () {
			var $login = $( this );
			$login.find( '.form-row' ).has( 'input.input-text' ).addClass( 'adc-float' );
			$login.find( '.woocommerce-form-login__submit' ).closest( '.form-row' ).addClass( 'adc-login-actions' );
			if ( ! $login.find( '.adc-login-title' ).length && cfg.loginTitle ) {
				$( '<p class="adc-login-title"></p>' ).text( cfg.loginTitle ).prependTo( $login );
			}

			// Only the optional login box (opened from "Log in") can be closed; the
			// box shown when an account is required stays.
			if ( ! $login.is( ':visible' ) || $login.attr( 'style' ) ) {
				$( '<button type="button" class="adc-login-close"></button>' )
					.attr( 'aria-label', cfg.loginClose || 'Close' )
					.prependTo( $login );
				if ( cfg.guestAllowed ) {
					var $foot = $login.find( '.lost_password' ).addClass( 'adc-login-foot' );
					$( '<a href="#" class="adc-login-guest"></a>' ).text( cfg.loginGuest ).appendTo( $foot );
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
		$root.on( 'click', '.adc-login-close', function ( e ) {
			e.preventDefault();
			closeLogin( false );
			$root.find( 'a.showlogin' ).first().trigger( 'focus' );
		} );
		$root.on( 'click', '.adc-login-guest', function ( e ) {
			e.preventDefault();
			closeLogin( true );
		} );

		/* ---------- Floating labels ---------- */

		function syncField( el ) {
			var row = el.closest ? el.closest( '.adc-float' ) : null;
			if ( row ) {
				// A dropdown counts as filled once a real option (not the empty "Select an option…") is chosen.
				row.classList.toggle( 'adc-filled', el.value !== '' && el.value !== null );
			}
		}
		function syncAll() {
			root.querySelectorAll( '.adc-float input, .adc-float select, .adc-float textarea' ).forEach( syncField );
		}
		$root.on( 'input change', '.adc-float :input', function ( e ) {
			var row = this.closest( '.adc-float' );
			var was = row && row.classList.contains( 'adc-filled' );
			syncField( this );
			// Animate the label only when typing starts in an empty field.
			if ( e.type === 'input' && row && ! was && row.classList.contains( 'adc-filled' ) ) {
				row.classList.add( 'adc-label-anim' );
				window.setTimeout( function () {
					row.classList.remove( 'adc-label-anim' );
				}, 300 );
			}
		} );
		document.addEventListener( 'animationstart', function ( e ) {
			if ( e.animationName === 'adc-autofill' ) {
				syncField( e.target );
			}
		}, true );
		/*
		 * Native selects: another plugin may load selectWoo as a dependency, and
		 * WooCommerce then turns country/state into select2 dropdowns. Undo it so
		 * the native select (with its floating label) is what shoppers see.
		 */
		function unSelect2() {
			if ( ! cfg.nativeSelects ) {
				return;
			}
			$root.find( 'select' ).each( function () {
				var $s = $( this );
				if ( ! $s.data( 'select2' ) ) {
					return;
				}
				try {
					if ( $.fn.selectWoo ) {
						$s.selectWoo( 'destroy' );
					} else if ( $.fn.select2 ) {
						$s.select2( 'destroy' );
					}
				} catch ( err ) {
					// Leave it; CSS still hides the leftover select2 markup.
				}
			} );
		}

		$body.on( 'country_to_state_changed updated_checkout', function () {
			// WooCommerce re-applies select2 in its own handler; run after it.
			window.setTimeout( function () {
				unSelect2();
				syncAll();
			}, 0 );
		} );
		unSelect2();
		syncAll();

		/* ---------- Mobile summary toggle ---------- */

		$root.on( 'click', '.adc-toggle', function () {
			var open = root.classList.toggle( 'adc-summary-open' );
			var text = this.querySelector( '.adc-toggle-text' );
			this.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( text ) {
				text.textContent = this.getAttribute( open ? 'data-hide' : 'data-show' );
			}
		} );

		/* ---------- Notices ---------- */

		// WooCommerce shows checkout errors in the first notices wrapper on the page.
		// Themes and plugins can print one at the top of <body>, outside this layout,
		// so move its content into ours and drop it.
		var ownNotices = root.querySelector( '.adc-main .woocommerce-notices-wrapper' );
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

		var infoDialog = document.getElementById( 'adc-shipping-info' );
		if ( infoDialog && typeof infoDialog.showModal === 'function' ) {
			// Delegated: the button sits in the totals, which WooCommerce re-renders.
			$root.on( 'click', '.adc-info', function ( e ) {
				e.preventDefault();
				infoDialog.showModal();
			} );
			infoDialog.addEventListener( 'click', function ( e ) {
				// Close on the close button or a click on the backdrop.
				if ( e.target === infoDialog || e.target.closest( '[data-adc-modal-close]' ) ) {
					infoDialog.close();
				}
			} );
		} else {
			$root.find( '.adc-info' ).remove();
		}

		/* ---------- Loading state ---------- */

		$body.on( 'update_checkout', function () {
			root.classList.add( 'adc-updating' );
		} );
		$body.on( 'updated_checkout checkout_error', function () {
			root.classList.remove( 'adc-updating' );
		} );

		/* ---------- Discount code ---------- */

		$root.on( 'input', '.adc-coupon input[name="coupon_code"]', function () {
			$( this ).closest( 'form' ).find( 'button' ).prop( 'disabled', ! $.trim( this.value ) );
		} );

		$root.on( 'submit', 'form.adc-coupon', function ( e ) {
			e.preventDefault();
			var params = window.wc_checkout_params;
			var $form = $( this );
			var $input = $form.find( 'input[name="coupon_code"]' );
			var $notices = $form.find( '.adc-coupon-notices' );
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
		$root.on( 'change', '.adc-aside :input[name]', function () {
			if ( ! $( this ).closest( 'form.adc-coupon' ).length ) {
				$body.trigger( 'update_checkout' );
			}
		} );

		var checkoutForm = root.querySelector( 'form.checkout' );
		if ( checkoutForm ) {
			// Capture phase: runs before WooCommerce serializes the form.
			checkoutForm.addEventListener( 'submit', function () {
				checkoutForm.querySelectorAll( '.adc-mirrored' ).forEach( function ( el ) {
					el.remove();
				} );
				root.querySelectorAll( '.adc-aside input[name], .adc-aside select[name], .adc-aside textarea[name]' ).forEach( function ( el ) {
					if ( el.closest( 'form.adc-coupon' ) || el.disabled ) {
						return;
					}
					if ( ( el.type === 'radio' || el.type === 'checkbox' ) && ! el.checked ) {
						return;
					}
					var hidden = document.createElement( 'input' );
					hidden.type = 'hidden';
					hidden.className = 'adc-mirrored';
					hidden.name = el.name;
					hidden.value = el.value;
					checkoutForm.appendChild( hidden );
				} );
			}, true );
		}

		/* ---------- Billing address: same as shipping ---------- */

		function billingSame() {
			var radio = root.querySelector( 'input[name="asterdino_checkout_billing_same"]:checked' );
			return ! radio || radio.value !== '0';
		}

		// Keep billing inputs in step with shipping while "same" is chosen, so taxes
		// based on the billing address are right. The server copies them again on submit.
		function mirror() {
			if ( ! root.querySelector( 'input[name="asterdino_checkout_billing_same"]' ) || ! billingSame() ) {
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
			var box = root.querySelector( '.adc-billing-fields' );
			if ( box ) {
				box.hidden = billingSame();
			}
			mirror();
			syncAll();
		}

		$root.on( 'change', 'input[name="asterdino_checkout_billing_same"]', function () {
			billingMode();
			$body.trigger( 'update_checkout' );
		} );
		$root.on( 'change', '.woocommerce-shipping-fields :input', mirror );
		billingMode();

		/* ---------- Multi-step ---------- */

		if ( ! multi ) {
			return;
		}

		var stepEls = root.querySelectorAll( '[data-adc-step]' );

		function inStep( el, step ) {
			return ( el.getAttribute( 'data-adc-step' ) || '' ).split( ' ' ).indexOf( step ) !== -1;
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
			var row = root.querySelector( '[data-adc-review="' + key + '"]' );
			if ( ! row ) {
				return;
			}
			var only = row.getAttribute( 'data-adc-only' );
			row.querySelector( '[data-adc-value]' ).textContent = value;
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
			var $rate = $root.find( 'input[name^="shipping_method"]:checked' ).first().closest( '.adc-rate' );
			var method = $rate.length
				? $.trim( $rate.find( '.adc-rate-name' ).text() ) + ' · ' + $.trim( $rate.find( '.adc-rate-price' ).text() )
				: '';

			setReview( 'contact', fieldText( 'billing_email' ) );
			setReview( 'address', address );
			setReview( 'method', method );
		}

		function crumbs() {
			var at = steps.indexOf( current );
			root.querySelectorAll( '[data-adc-crumb]' ).forEach( function ( li ) {
				var step = li.getAttribute( 'data-adc-crumb' );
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
				window.history.pushState( { adcStep: step }, '', '#' + step );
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
			var $step = $root.find( '.adc-step[data-adc-step="' + step + '"]' );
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

		$root.on( 'click', '[data-adc-go]', function ( e ) {
			e.preventDefault();
			go( this.getAttribute( 'data-adc-go' ) );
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
			var step = el ? $( el ).closest( '.adc-step' ).attr( 'data-adc-step' ) : '';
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
		window.history.replaceState( { adcStep: steps[ 0 ] }, '', '#' + steps[ 0 ] );
	} );
}( jQuery ) );
