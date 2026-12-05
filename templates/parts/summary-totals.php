<?php
/**
 * Subtotal, discounts, shipping, fees, taxes and total. Also returned as an AJAX fragment.
 *
 * @package AsterdinoCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_cart     = WC()->cart;
$asterdino_checkout_has_rate = false;

// Sale savings (compare-at prices). Coupon discounts have their own rows above.
$asterdino_checkout_savings = 0.0;
foreach ( $asterdino_checkout_cart->get_cart() as $asterdino_checkout_cart_item_key => $asterdino_checkout_cart_item ) {
	$asterdino_checkout_product = apply_filters( 'woocommerce_cart_item_product', $asterdino_checkout_cart_item['data'], $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
	if ( $asterdino_checkout_product && $asterdino_checkout_product->exists() && apply_filters( 'woocommerce_checkout_cart_item_visible', true, $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ) {
		$asterdino_checkout_savings += \AsterdinoCheckout\Cart_Drawer::sale_info( $asterdino_checkout_product )['saving'] * (int) $asterdino_checkout_cart_item['quantity'];
	}
}
foreach ( WC()->shipping()->get_packages() as $asterdino_checkout_package ) {
	if ( ! empty( $asterdino_checkout_package['rates'] ) ) {
		$asterdino_checkout_has_rate = true;
		break;
	}
}
?>
<div class="adc-summary-totals">
	<table class="adc-totals">
		<tbody>
			<tr class="cart-subtotal">
				<th scope="row"><?php esc_html_e( 'Subtotal', 'asterdino-checkout' ); ?></th>
				<td><?php wc_cart_totals_subtotal_html(); ?></td>
			</tr>

			<?php foreach ( $asterdino_checkout_cart->get_coupons() as $asterdino_checkout_code => $asterdino_checkout_coupon ) : ?>
				<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $asterdino_checkout_code ) ); ?>">
					<th scope="row"><?php wc_cart_totals_coupon_label( $asterdino_checkout_coupon ); ?></th>
					<td><?php wc_cart_totals_coupon_html( $asterdino_checkout_coupon ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( $asterdino_checkout_cart->needs_shipping() ) : ?>
				<?php do_action( 'woocommerce_review_order_before_shipping' ); ?>
				<tr class="adc-shipping-total">
					<th scope="row">
						<?php esc_html_e( 'Shipping', 'asterdino-checkout' ); ?>
						<?php if ( \AsterdinoCheckout\Checkout::shipping_info_page() ) : ?>
							<button type="button" class="adc-info" aria-haspopup="dialog" aria-controls="adc-shipping-info" aria-label="<?php esc_attr_e( 'Shipping information', 'asterdino-checkout' ); ?>">
								<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.6" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M6.3 6.3a1.8 1.8 0 1 1 2.4 1.7c-.5.2-.7.6-.7 1.1v.3" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/><circle cx="8" cy="11.4" r=".8" fill="currentColor"/></svg>
							</button>
						<?php endif; ?>
					</th>
					<td>
						<?php
						if ( $asterdino_checkout_has_rate ) {
							echo wp_kses_post( $asterdino_checkout_cart->get_cart_shipping_total() );
						} else {
							echo '<span class="adc-muted">' . esc_html__( 'Enter shipping address', 'asterdino-checkout' ) . '</span>';
						}
						?>
					</td>
				</tr>
				<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>
			<?php endif; ?>

			<?php foreach ( $asterdino_checkout_cart->get_fees() as $asterdino_checkout_fee ) : ?>
				<tr class="fee">
					<th scope="row"><?php echo esc_html( $asterdino_checkout_fee->name ); ?></th>
					<td><?php wc_cart_totals_fee_html( $asterdino_checkout_fee ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( wc_tax_enabled() && ! $asterdino_checkout_cart->display_prices_including_tax() ) : ?>
				<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
					<?php foreach ( $asterdino_checkout_cart->get_tax_totals() as $asterdino_checkout_code => $asterdino_checkout_tax ) : ?>
						<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $asterdino_checkout_code ) ); ?>">
							<th scope="row"><?php echo esc_html( $asterdino_checkout_tax->label ); ?></th>
							<td><?php echo wp_kses_post( $asterdino_checkout_tax->formatted_amount ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr class="tax-total">
						<th scope="row"><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></th>
						<td><?php wc_cart_totals_taxes_total_html(); ?></td>
					</tr>
				<?php endif; ?>
			<?php endif; ?>

			<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
			<tr class="order-total">
				<th scope="row"><?php esc_html_e( 'Total', 'asterdino-checkout' ); ?></th>
				<td>
					<span class="adc-currency"><?php echo esc_html( get_woocommerce_currency() ); ?></span>
					<?php wc_cart_totals_order_total_html(); ?>
				</td>
			</tr>
			<?php if ( $asterdino_checkout_savings > 0 ) : ?>
				<tr class="adc-savings">
					<td colspan="2">
						<span class="adc-savings-tag">
							<?php echo wp_kses( \AsterdinoCheckout\Cart_Drawer::tag_icon(), \AsterdinoCheckout\Cart_Icon::svg_kses() ); ?>
							<span class="adc-savings-label"><?php esc_html_e( 'Total savings', 'asterdino-checkout' ); ?></span>
							<strong class="adc-savings-amount"><?php echo wp_kses_post( wc_price( $asterdino_checkout_savings ) ); ?></strong>
						</span>
					</td>
				</tr>
			<?php endif; ?>
			<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
		</tbody>
	</table>
</div>
