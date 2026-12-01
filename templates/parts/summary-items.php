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
			foreach ( WC()->cart->get_cart() as $neatco_cart_item_key => $neatco_cart_item ) :
				$neatco_product = apply_filters( 'woocommerce_cart_item_product', $neatco_cart_item['data'], $neatco_cart_item, $neatco_cart_item_key );
				if ( ! $neatco_product || ! $neatco_product->exists() || $neatco_cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $neatco_cart_item, $neatco_cart_item_key ) ) {
					continue;
				}
				$neatco_thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $neatco_product->get_image( 'woocommerce_gallery_thumbnail' ), $neatco_cart_item, $neatco_cart_item_key );
				?>
				<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item neat-item', $neatco_cart_item, $neatco_cart_item_key ) ); ?>">
					<td class="neat-item-thumb">
						<span class="neat-thumb">
							<?php echo wp_kses_post( $neatco_thumbnail ); ?>
							<span class="neat-qty"><?php echo esc_html( $neatco_cart_item['quantity'] ); ?></span>
						</span>
					</td>
					<td class="neat-item-name">
						<span class="neat-item-title"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $neatco_product->get_name(), $neatco_cart_item, $neatco_cart_item_key ) ); ?></span>
						<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $neatco_cart_item ) ); ?>
					</td>
					<td class="neat-item-price">
						<?php $neatco_sale = \NeatCheckout\Cart_Drawer::sale_info( $neatco_product ); ?>
						<?php if ( $neatco_sale['saving'] > 0 ) : ?>
							<del class="neat-item-was"><?php echo wp_kses_post( wc_price( $neatco_sale['regular'] * $neatco_cart_item['quantity'] ) ); ?></del>
						<?php endif; ?>
						<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $neatco_product, $neatco_cart_item['quantity'] ), $neatco_cart_item, $neatco_cart_item_key ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>
		</tbody>
	</table>
</div>
