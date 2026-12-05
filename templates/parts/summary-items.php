<?php
/**
 * Cart line items. Also returned as an AJAX fragment.
 *
 * @package AsterdinoCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies WooCommerce core filters for compatibility.

defined( 'ABSPATH' ) || exit;
?>
<div class="adc-summary-items">
	<table class="adc-items">
		<tbody>
			<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>
			<?php
			foreach ( WC()->cart->get_cart() as $asterdino_checkout_cart_item_key => $asterdino_checkout_cart_item ) :
				$asterdino_checkout_product = apply_filters( 'woocommerce_cart_item_product', $asterdino_checkout_cart_item['data'], $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
				if ( ! $asterdino_checkout_product || ! $asterdino_checkout_product->exists() || $asterdino_checkout_cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ) {
					continue;
				}
				$asterdino_checkout_thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $asterdino_checkout_product->get_image( 'woocommerce_gallery_thumbnail' ), $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
				?>
				<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item adc-item', $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ); ?>">
					<td class="adc-item-thumb">
						<span class="adc-thumb">
							<?php echo wp_kses_post( $asterdino_checkout_thumbnail ); ?>
							<span class="adc-qty"><?php echo esc_html( $asterdino_checkout_cart_item['quantity'] ); ?></span>
						</span>
					</td>
					<td class="adc-item-name">
						<span class="adc-item-title"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $asterdino_checkout_product->get_name(), $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ); ?></span>
						<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $asterdino_checkout_cart_item ) ); ?>
					</td>
					<td class="adc-item-price">
						<?php $asterdino_checkout_sale = \AsterdinoCheckout\Cart_Drawer::sale_info( $asterdino_checkout_product ); ?>
						<?php if ( $asterdino_checkout_sale['saving'] > 0 ) : ?>
							<del class="adc-item-was"><?php echo wp_kses_post( wc_price( $asterdino_checkout_sale['regular'] * $asterdino_checkout_cart_item['quantity'] ) ); ?></del>
						<?php endif; ?>
						<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $asterdino_checkout_product, $asterdino_checkout_cart_item['quantity'] ), $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>
		</tbody>
	</table>
</div>
