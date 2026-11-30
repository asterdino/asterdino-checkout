<?php
/**
 * Cart line items. Also returned as an AJAX fragment.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies WooCommerce core filters for compatibility.

defined( 'ABSPATH' ) || exit;
?>
<div class="neat-summary-items">
	<table class="neat-items">
		<tbody>
			<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>
			<?php
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
				$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				if ( ! $product || ! $product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
					continue;
				}
				$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $product->get_image( 'woocommerce_gallery_thumbnail' ), $cart_item, $cart_item_key );
				?>
				<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item neat-item', $cart_item, $cart_item_key ) ); ?>">
					<td class="neat-item-thumb">
						<span class="neat-thumb">
							<?php echo wp_kses_post( $thumbnail ); ?>
							<span class="neat-qty"><?php echo esc_html( $cart_item['quantity'] ); ?></span>
						</span>
					</td>
					<td class="neat-item-name">
						<span class="neat-item-title"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $cart_item, $cart_item_key ) ); ?></span>
						<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $cart_item ) ); ?>
					</td>
					<td class="neat-item-price">
						<?php $sale = \NeatCheckout\Cart_Drawer::sale_info( $product ); ?>
						<?php if ( $sale['saving'] > 0 ) : ?>
							<del class="neat-item-was"><?php echo wp_kses_post( wc_price( $sale['regular'] * $cart_item['quantity'] ) ); ?></del>
						<?php endif; ?>
						<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $product, $cart_item['quantity'] ), $cart_item, $cart_item_key ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>
		</tbody>
	</table>
</div>
