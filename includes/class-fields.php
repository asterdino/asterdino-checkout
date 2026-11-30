<?php
/**
 * Checkout field grouping and rendering.
 *
 * @package NeatCheckout
 */

namespace NeatCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Renders WooCommerce checkout fields with woocommerce_form_field(), so fields added
 * by other plugins through woocommerce_checkout_fields keep working.
 */
final class Fields {

	/**
	 * Field types that get a floating label.
	 */
	private const FLOAT_TYPES = array( 'text', 'email', 'tel', 'password', 'number', 'url', 'select', 'country', 'state', 'textarea', 'date' );

	/**
	 * Fields of one group (billing, shipping, account, order).
	 *
	 * @param string $group Group.
	 * @return array
	 */
	public static function group( string $group ): array {
		$fields = WC()->checkout()->get_checkout_fields( $group );
		return is_array( $fields ) ? $fields : array();
	}

	/**
	 * Keep only the given keys.
	 *
	 * @param array    $fields Fields.
	 * @param string[] $keys   Keys.
	 */
	public static function only( array $fields, array $keys ): array {
		return array_intersect_key( $fields, array_flip( $keys ) );
	}

	/**
	 * Remove the given keys.
	 *
	 * @param array    $fields Fields.
	 * @param string[] $keys   Keys.
	 */
	public static function except( array $fields, array $keys ): array {
		return array_diff_key( $fields, array_flip( $keys ) );
	}

	/**
	 * Split billing fields (without email, and without phone when it is shown in the
	 * delivery section) into the ones that have a shipping counterpart and the ones
	 * that do not.
	 *
	 * @return array{0: array, 1: array}
	 */
	public static function billing_split(): array {
		$shipping = self::group( 'shipping' );
		$skip     = isset( $shipping['shipping_phone'] ) ? array( 'billing_email' ) : array( 'billing_email', 'billing_phone' );
		$billing  = self::except( self::group( 'billing' ), $skip );
		$mirror   = array();
		$unique   = array();

		foreach ( $billing as $key => $field ) {
			if ( isset( $shipping[ 'shipping_' . substr( $key, 8 ) ] ) ) {
				$mirror[ $key ] = $field;
			} else {
				$unique[ $key ] = $field;
			}
		}
		return array( $mirror, $unique );
	}

	/**
	 * Output fields.
	 *
	 * @param array $fields Fields keyed by name.
	 */
	public static function render( array $fields ): void {
		$checkout = WC()->checkout();
		foreach ( $fields as $key => $field ) {
			woocommerce_form_field( $key, self::prepare( $key, (array) $field ), $checkout->get_value( $key ) );
		}
	}

	/**
	 * Add the floating label class and make sure every text field has a visible label.
	 *
	 * @param string $key   Field key.
	 * @param array  $field Field args.
	 */
	private static function prepare( string $key, array $field ): array {
		$type = $field['type'] ?? 'text';

		if ( ! in_array( $type, self::FLOAT_TYPES, true ) ) {
			return $field;
		}

		// A country "field" with a single allowed country is plain text, not an input.
		if ( 'country' === $type ) {
			$countries = 'shipping_country' === $key ? WC()->countries->get_shipping_countries() : WC()->countries->get_allowed_countries();
			if ( 1 === count( $countries ) ) {
				return $field;
			}
		}

		$field['class']       = array_merge( (array) ( $field['class'] ?? array() ), array( 'neat-float' ) );
		$field['label_class'] = array_values( array_diff( (array) ( $field['label_class'] ?? array() ), array( 'screen-reader-text' ) ) );

		if ( empty( $field['label'] ) && ! empty( $field['placeholder'] ) ) {
			$field['label'] = $field['placeholder'];
		}
		return $field;
	}
}
