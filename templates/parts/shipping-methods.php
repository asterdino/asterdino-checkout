<?php
/**
 * Shipping method choices. Also returned as an AJAX fragment.
 *
 * Inputs keep WooCommerce's names, ids and classes so checkout.js picks them up.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use NeatCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

$neatco_packages   = WC()->shipping()->get_packages();
$neatco_chosen_all = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
$neatco_calculated = WC()->customer && WC()->customer->has_calculated_shipping();
?>
<div class="neat-shipping-methods">
	<?php if ( empty( $neatco_packages ) ) : ?>
		<p class="neat-empty"><?php esc_html_e( 'Enter your shipping address to view available shipping methods.', 'neat-checkout' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $neatco_packages as $neatco_index => $neatco_package ) : ?>
		<?php
		$neatco_rates  = $neatco_package['rates'] ?? array();
		$neatco_chosen = $neatco_chosen_all[ $neatco_index ] ?? '';
		if ( $neatco_rates && ( ! $neatco_chosen || ! isset( $neatco_rates[ $neatco_chosen ] ) ) ) {
			$neatco_chosen = (string) array_key_first( $neatco_rates );
		}
		?>
		<?php if ( count( $neatco_packages ) > 1 ) : ?>
			<p class="neat-package-name">
				<?php
				/* translators: %d: shipment number. */
				echo esc_html( sprintf( __( 'Shipment %d', 'neat-checkout' ), $neatco_index + 1 ) );
				?>
			</p>
		<?php endif; ?>

		<?php if ( ! $neatco_rates ) : ?>
			<p class="neat-empty">
				<?php
				if ( ! $neatco_calculated ) {
					esc_html_e( 'Enter your shipping address to view available shipping methods.', 'neat-checkout' );
				} else {
					echo wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', __( 'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.', 'neat-checkout' ) ) );
				}
				?>
			</p>
		<?php else : ?>
			<ul class="neat-rates" id="shipping_method">
				<?php foreach ( $neatco_rates as $neatco_rate ) : ?>
					<?php $neatco_input_id = 'shipping_method_' . $neatco_index . '_' . sanitize_title( $neatco_rate->get_id() ); ?>
					<li class="neat-rate">
						<label for="<?php echo esc_attr( $neatco_input_id ); ?>">
							<input type="radio" name="shipping_method[<?php echo esc_attr( $neatco_index ); ?>]" data-index="<?php echo esc_attr( $neatco_index ); ?>" id="<?php echo esc_attr( $neatco_input_id ); ?>" value="<?php echo esc_attr( $neatco_rate->get_id() ); ?>" class="shipping_method" <?php checked( $neatco_rate->get_id(), $neatco_chosen ); ?>>
							<span class="neat-rate-name"><?php echo esc_html( $neatco_rate->get_label() ); ?></span>
							<span class="neat-rate-price"><?php echo wp_kses_post( Checkout::rate_price( $neatco_rate ) ); ?></span>
						</label>
						<?php do_action( 'woocommerce_after_shipping_rate', $neatco_rate, $neatco_index ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
