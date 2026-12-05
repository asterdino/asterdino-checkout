<?php
/**
 * Shipping method choices. Also returned as an AJAX fragment.
 *
 * Inputs keep WooCommerce's names, ids and classes so checkout.js picks them up.
 *
 * @package AsterdinoCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use AsterdinoCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_packages   = WC()->shipping()->get_packages();
$asterdino_checkout_chosen_all = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
$asterdino_checkout_calculated = WC()->customer && WC()->customer->has_calculated_shipping();
?>
<div class="adc-shipping-methods">
	<?php if ( empty( $asterdino_checkout_packages ) ) : ?>
		<p class="adc-empty"><?php esc_html_e( 'Enter your shipping address to view available shipping methods.', 'asterdino-checkout' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $asterdino_checkout_packages as $asterdino_checkout_index => $asterdino_checkout_package ) : ?>
		<?php
		$asterdino_checkout_rates  = $asterdino_checkout_package['rates'] ?? array();
		$asterdino_checkout_chosen = $asterdino_checkout_chosen_all[ $asterdino_checkout_index ] ?? '';
		if ( $asterdino_checkout_rates && ( ! $asterdino_checkout_chosen || ! isset( $asterdino_checkout_rates[ $asterdino_checkout_chosen ] ) ) ) {
			$asterdino_checkout_chosen = (string) array_key_first( $asterdino_checkout_rates );
		}
		?>
		<?php if ( count( $asterdino_checkout_packages ) > 1 ) : ?>
			<p class="adc-package-name">
				<?php
				/* translators: %d: shipment number. */
				echo esc_html( sprintf( __( 'Shipment %d', 'asterdino-checkout' ), $asterdino_checkout_index + 1 ) );
				?>
			</p>
		<?php endif; ?>

		<?php if ( ! $asterdino_checkout_rates ) : ?>
			<p class="adc-empty">
				<?php
				if ( ! $asterdino_checkout_calculated ) {
					esc_html_e( 'Enter your shipping address to view available shipping methods.', 'asterdino-checkout' );
				} else {
					echo wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', __( 'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.', 'asterdino-checkout' ) ) );
				}
				?>
			</p>
		<?php else : ?>
			<ul class="adc-rates" id="shipping_method">
				<?php foreach ( $asterdino_checkout_rates as $asterdino_checkout_rate ) : ?>
					<?php $asterdino_checkout_input_id = 'shipping_method_' . $asterdino_checkout_index . '_' . sanitize_title( $asterdino_checkout_rate->get_id() ); ?>
					<li class="adc-rate">
						<label for="<?php echo esc_attr( $asterdino_checkout_input_id ); ?>">
							<input type="radio" name="shipping_method[<?php echo esc_attr( $asterdino_checkout_index ); ?>]" data-index="<?php echo esc_attr( $asterdino_checkout_index ); ?>" id="<?php echo esc_attr( $asterdino_checkout_input_id ); ?>" value="<?php echo esc_attr( $asterdino_checkout_rate->get_id() ); ?>" class="shipping_method" <?php checked( $asterdino_checkout_rate->get_id(), $asterdino_checkout_chosen ); ?>>
							<span class="adc-rate-name"><?php echo esc_html( $asterdino_checkout_rate->get_label() ); ?></span>
							<span class="adc-rate-price"><?php echo wp_kses_post( Checkout::rate_price( $asterdino_checkout_rate ) ); ?></span>
						</label>
						<?php do_action( 'woocommerce_after_shipping_rate', $asterdino_checkout_rate, $asterdino_checkout_index ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
