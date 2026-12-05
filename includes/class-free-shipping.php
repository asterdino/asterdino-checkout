<?php
/**
 * Free shipping progress bar.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Works out how far the cart is from free shipping and renders the bar.
 */
final class Free_Shipping {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_filter( 'woocommerce_shipping_chosen_method', array( __CLASS__, 'choose_free' ), 20, 3 );
	}

	/**
	 * Pick the Free shipping rate when it becomes available.
	 *
	 * WooCommerce only runs this filter when the set of available rates changes
	 * (for example when the cart crosses the free shipping amount), so a customer
	 * who later picks another method on purpose keeps their choice.
	 *
	 * @param string $default_method Method WooCommerce would choose.
	 * @param array  $rates          Available rates.
	 * @param string $chosen_method  Previously chosen method.
	 * @return string
	 */
	public static function choose_free( $default_method, $rates, $chosen_method = '' ) {
		if ( 'yes' !== Options::get( 'fs_auto_select' ) || ! is_array( $rates ) ) {
			return $default_method;
		}
		foreach ( $rates as $rate_id => $rate ) {
			if ( $rate instanceof \WC_Shipping_Rate && 'free_shipping' === $rate->get_method_id() ) {
				return (string) $rate_id;
			}
		}
		return $default_method;
	}

	/**
	 * The free shipping threshold for the current cart, or null when there is none.
	 *
	 * @return array{amount: float, ignore_discounts: bool}|null
	 */
	public static function threshold(): ?array {
		$mode = (string) Options::get( 'fs_mode' );

		$threshold = null;
		if ( 'custom' === $mode ) {
			$amount    = (float) wc_format_decimal( (string) Options::get( 'fs_amount' ) );
			$threshold = $amount > 0 ? array(
				'amount'           => $amount,
				'ignore_discounts' => false,
			) : null;
		} elseif ( 'auto' === $mode ) {
			$threshold = self::from_zone();
		}

		/**
		 * Filter the free shipping threshold, e.g. to convert a custom amount for a
		 * multi-currency plugin. Return null to hide the bar.
		 *
		 * @param array|null $threshold Array with "amount" and "ignore_discounts", or null.
		 * @param string     $mode      auto, custom or off.
		 */
		$threshold = apply_filters( 'asterdino_checkout_free_shipping_threshold', $threshold, $mode );
		return is_array( $threshold ) && isset( $threshold['amount'] ) && (float) $threshold['amount'] > 0 ? $threshold : null;
	}

	/**
	 * Read the minimum amount from the Free shipping method in the customer's zone.
	 *
	 * @return array{amount: float, ignore_discounts: bool}|null
	 */
	private static function from_zone(): ?array {
		$packages = WC()->cart->get_shipping_packages();
		$package  = $packages ? reset( $packages ) : null;
		if ( ! $package ) {
			return null;
		}

		$zone = \WC_Shipping_Zones::get_zone_matching_package( $package );
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' !== $method->id ) {
				continue;
			}
			$requires = (string) $method->get_option( 'requires' );
			$min      = (float) wc_format_decimal( (string) $method->get_option( 'min_amount' ) );

			// "Both" also needs a coupon, so a progress bar would promise too much.
			if ( $min > 0 && in_array( $requires, array( 'min_amount', 'either' ), true ) ) {
				return array(
					'amount'           => $min,
					'ignore_discounts' => 'yes' === $method->get_option( 'ignore_discounts' ),
				);
			}
		}
		return null;
	}

	/**
	 * Progress for the current cart, or null when the bar should not show.
	 *
	 * The total is counted the same way WooCommerce's Free shipping method does.
	 *
	 * @return array{threshold: float, remaining: float, percent: float, done: bool}|null
	 */
	public static function progress(): ?array {
		$cart = WC()->cart;
		if ( ! $cart || $cart->is_empty() || ! $cart->needs_shipping() ) {
			return null;
		}

		$threshold = self::threshold();
		if ( ! $threshold ) {
			return null;
		}

		$total = (float) $cart->get_displayed_subtotal();
		if ( $cart->display_prices_including_tax() ) {
			$total -= (float) $cart->get_discount_tax();
		}
		if ( ! $threshold['ignore_discounts'] ) {
			$total -= (float) $cart->get_discount_total();
		}
		$total     = round( $total, wc_get_price_decimals() );
		$remaining = max( 0, $threshold['amount'] - $total );

		return array(
			'threshold' => $threshold['amount'],
			'remaining' => $remaining,
			'percent'   => min( 100, max( 0, $total / $threshold['amount'] * 100 ) ),
			'done'      => $remaining <= 0,
		);
	}

	/**
	 * Bar markup, or an empty string.
	 *
	 * @param string $context "drawer" or "checkout".
	 */
	public static function render( string $context ): string {
		$progress = self::progress();
		if ( ! $progress ) {
			return '';
		}

		if ( $progress['done'] ) {
			$message = trim( (string) Options::get( 'fs_msg_done' ) );
			$text    = esc_html( '' !== $message ? $message : __( 'You’ve got free shipping!', 'asterdino-checkout' ) );
		} else {
			$message = trim( (string) Options::get( 'fs_msg_progress' ) );
			$message = '' !== $message ? $message : __( 'You’re {amount} away from free shipping', 'asterdino-checkout' );
			$text    = str_replace( '{amount}', '<strong>' . wc_price( $progress['remaining'] ) . '</strong>', esc_html( $message ) );
		}

		// Truck while on the way, check mark once free shipping is reached.
		$icon = $progress['done']
			? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12.5l4.2 4.2L19 7"/></svg>'
			: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.5 6.5h10.5v9.5H2.5z"/><path d="M13 9.5h4.2l3.3 3.4v3.1H13"/><circle cx="6.5" cy="17.5" r="1.7"/><circle cx="16.8" cy="17.5" r="1.7"/></svg>';

		return sprintf(
			'<div class="adc-fsb adc-fsb-%1$s%2$s" role="status"><p class="adc-fsb-text">%3$s</p><div class="adc-fsb-row"><div class="adc-fsb-track" aria-hidden="true"><span class="adc-fsb-fill" style="width:%4$s%%"></span></div><span class="adc-fsb-icon">%5$s</span></div></div>',
			esc_attr( $context ),
			$progress['done'] ? ' is-done' : '',
			wp_kses_post( $text ),
			esc_attr( (string) round( $progress['percent'], 2 ) ),
			$icon
		);
	}

	/**
	 * Allowed tags for printing the bar (post HTML plus its SVG icon).
	 *
	 * @return array
	 */
	public static function kses(): array {
		return array_merge( wp_kses_allowed_html( 'post' ), Cart_Icon::svg_kses() );
	}
}
