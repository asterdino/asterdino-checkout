<?php
/**
 * Subtotal, discounts, shipping, fees, taxes and total. Also returned as an AJAX fragment.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

defined( 'ABSPATH' ) || exit;

$cart     = WC()->cart;
$has_rate = false;

// Sale savings (compare-at prices). Coupon discounts have their own rows above.
$savings = 0.0;
foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
	$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
	if ( $product && $product->exists() && apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
		$savings += \NeatCheckout\Cart_Drawer::sale_info( $product )['saving'] * (int) $cart_item['quantity'];
	}
}
foreach ( WC()->shipping()->get_packages() as $package ) {
	if ( ! empty( $package['rates'] ) ) {
		$has_rate = true;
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

			<?php foreach ( $cart->get_coupons() as $code => $coupon ) : ?>
				<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
					<th scope="row"><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
					<td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( $cart->needs_shipping() ) : ?>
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
						if ( $has_rate ) {
							echo wp_kses_post( $cart->get_cart_shipping_total() );
						} else {
							echo '<span class="neat-muted">' . esc_html__( 'Enter shipping address', 'neat-checkout' ) . '</span>';
						}
						?>
					</td>
				</tr>
				<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>
			<?php endif; ?>

			<?php foreach ( $cart->get_fees() as $fee ) : ?>
				<tr class="fee">
					<th scope="row"><?php echo esc_html( $fee->name ); ?></th>
					<td><?php wc_cart_totals_fee_html( $fee ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) : ?>
				<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
					<?php foreach ( $cart->get_tax_totals() as $code => $tax ) : ?>
						<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
							<th scope="row"><?php echo esc_html( $tax->label ); ?></th>
							<td><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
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
			<?php if ( $savings > 0 ) : ?>
				<tr class="neat-savings">
					<td colspan="2">
						<span class="neat-savings-tag">
							<?php echo wp_kses( \NeatCheckout\Cart_Drawer::tag_icon(), \NeatCheckout\Cart_Icon::svg_kses() ); ?>
							<span class="neat-savings-label"><?php esc_html_e( 'Total savings', 'neat-checkout' ); ?></span>
							<strong class="neat-savings-amount"><?php echo wp_kses_post( wc_price( $savings ) ); ?></strong>
						</span>
					</td>
				</tr>
			<?php endif; ?>
			<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
		</tbody>
	</table>
</div>
