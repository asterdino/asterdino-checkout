<?php
/**
 * Subtotal, discounts, shipping, fees, taxes and total. Also returned as an AJAX fragment.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

defined( 'ABSPATH' ) || exit;

$neatco_cart     = WC()->cart;
$neatco_has_rate = false;

// Sale savings (compare-at prices). Coupon discounts have their own rows above.
$neatco_savings = 0.0;
foreach ( $neatco_cart->get_cart() as $neatco_cart_item_key => $neatco_cart_item ) {
	$neatco_product = apply_filters( 'woocommerce_cart_item_product', $neatco_cart_item['data'], $neatco_cart_item, $neatco_cart_item_key );
	if ( $neatco_product && $neatco_product->exists() && apply_filters( 'woocommerce_checkout_cart_item_visible', true, $neatco_cart_item, $neatco_cart_item_key ) ) {
		$neatco_savings += \NeatCheckout\Cart_Drawer::sale_info( $neatco_product )['saving'] * (int) $neatco_cart_item['quantity'];
	}
}
foreach ( WC()->shipping()->get_packages() as $neatco_package ) {
	if ( ! empty( $neatco_package['rates'] ) ) {
		$neatco_has_rate = true;
		break;
	}
}
?>
<div class="neat-summary-totals">
	<table class="neat-totals">
		<tbody>
			<tr class="cart-subtotal">
				<th scope="row"><?php esc_html_e( 'Subtotal', 'neat-checkout' ); ?></th>
				<td><?php wc_cart_totals_subtotal_html(); ?></td>
			</tr>

			<?php foreach ( $neatco_cart->get_coupons() as $neatco_code => $neatco_coupon ) : ?>
				<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $neatco_code ) ); ?>">
					<th scope="row"><?php wc_cart_totals_coupon_label( $neatco_coupon ); ?></th>
					<td><?php wc_cart_totals_coupon_html( $neatco_coupon ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( $neatco_cart->needs_shipping() ) : ?>
				<?php do_action( 'woocommerce_review_order_before_shipping' ); ?>
				<tr class="neat-shipping-total">
					<th scope="row">
						<?php esc_html_e( 'Shipping', 'neat-checkout' ); ?>
						<?php if ( \NeatCheckout\Checkout::shipping_info_page() ) : ?>
							<button type="button" class="neat-info" aria-haspopup="dialog" aria-controls="neat-shipping-info" aria-label="<?php esc_attr_e( 'Shipping information', 'neat-checkout' ); ?>">
								<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.6" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M6.3 6.3a1.8 1.8 0 1 1 2.4 1.7c-.5.2-.7.6-.7 1.1v.3" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/><circle cx="8" cy="11.4" r=".8" fill="currentColor"/></svg>
							</button>
						<?php endif; ?>
					</th>
					<td>
						<?php
						if ( $neatco_has_rate ) {
							echo wp_kses_post( $neatco_cart->get_cart_shipping_total() );
						} else {
							echo '<span class="neat-muted">' . esc_html__( 'Enter shipping address', 'neat-checkout' ) . '</span>';
						}
						?>
					</td>
				</tr>
				<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>
			<?php endif; ?>

			<?php foreach ( $neatco_cart->get_fees() as $neatco_fee ) : ?>
				<tr class="fee">
					<th scope="row"><?php echo esc_html( $neatco_fee->name ); ?></th>
					<td><?php wc_cart_totals_fee_html( $neatco_fee ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( wc_tax_enabled() && ! $neatco_cart->display_prices_including_tax() ) : ?>
				<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
					<?php foreach ( $neatco_cart->get_tax_totals() as $neatco_code => $neatco_tax ) : ?>
						<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $neatco_code ) ); ?>">
							<th scope="row"><?php echo esc_html( $neatco_tax->label ); ?></th>
							<td><?php echo wp_kses_post( $neatco_tax->formatted_amount ); ?></td>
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
				<th scope="row"><?php esc_html_e( 'Total', 'neat-checkout' ); ?></th>
				<td>
					<span class="neat-currency"><?php echo esc_html( get_woocommerce_currency() ); ?></span>
					<?php wc_cart_totals_order_total_html(); ?>
				</td>
			</tr>
			<?php if ( $neatco_savings > 0 ) : ?>
				<tr class="neat-savings">
					<td colspan="2">
						<span class="neat-savings-tag">
							<?php echo wp_kses( \NeatCheckout\Cart_Drawer::tag_icon(), \NeatCheckout\Cart_Icon::svg_kses() ); ?>
							<span class="neat-savings-label"><?php esc_html_e( 'Total savings', 'neat-checkout' ); ?></span>
							<strong class="neat-savings-amount"><?php echo wp_kses_post( wc_price( $neatco_savings ) ); ?></strong>
						</span>
					</td>
				</tr>
			<?php endif; ?>
			<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
		</tbody>
	</table>
</div>
