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

$packages   = WC()->shipping()->get_packages();
$chosen_all = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
$calculated = WC()->customer && WC()->customer->has_calculated_shipping();
?>
<div class="neat-shipping-methods">
	<?php if ( empty( $packages ) ) : ?>
		<p class="neat-empty"><?php esc_html_e( 'Enter your shipping address to view available shipping methods.', 'neat-checkout' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $packages as $index => $package ) : ?>
		<?php
		$rates  = $package['rates'] ?? array();
		$chosen = $chosen_all[ $index ] ?? '';
		if ( $rates && ( ! $chosen || ! isset( $rates[ $chosen ] ) ) ) {
			$chosen = (string) array_key_first( $rates );
		}
		?>
		<?php if ( count( $packages ) > 1 ) : ?>
			<p class="neat-package-name">
				<?php
				/* translators: %d: shipment number. */
				echo esc_html( sprintf( __( 'Shipment %d', 'neat-checkout' ), $index + 1 ) );
				?>
			</p>
		<?php endif; ?>

		<?php if ( ! $rates ) : ?>
			<p class="neat-empty">
				<?php
				if ( ! $calculated ) {
					esc_html_e( 'Enter your shipping address to view available shipping methods.', 'neat-checkout' );
				} else {
					echo wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', __( 'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.', 'neat-checkout' ) ) );
				}
				?>
			</p>
		<?php else : ?>
			<ul class="neat-rates" id="shipping_method">
				<?php foreach ( $rates as $rate ) : ?>
					<?php $input_id = 'shipping_method_' . $index . '_' . sanitize_title( $rate->get_id() ); ?>
					<li class="neat-rate">
						<label for="<?php echo esc_attr( $input_id ); ?>">
							<input type="radio" name="shipping_method[<?php echo esc_attr( $index ); ?>]" data-index="<?php echo esc_attr( $index ); ?>" id="<?php echo esc_attr( $input_id ); ?>" value="<?php echo esc_attr( $rate->get_id() ); ?>" class="shipping_method" <?php checked( $rate->get_id(), $chosen ); ?>>
							<span class="neat-rate-name"><?php echo esc_html( $rate->get_label() ); ?></span>
							<span class="neat-rate-price"><?php echo wp_kses_post( Checkout::rate_price( $rate ) ); ?></span>
						</label>
						<?php do_action( 'woocommerce_after_shipping_rate', $rate, $index ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
