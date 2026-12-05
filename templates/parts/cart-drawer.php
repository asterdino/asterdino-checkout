<?php
/**
 * Slide cart contents. Also returned as a cart fragment.
 *
 * @package AsterdinoCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies WooCommerce core filters for compatibility.

use AsterdinoCheckout\Free_Shipping;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_cart  = WC()->cart;
$asterdino_checkout_count = $asterdino_checkout_cart ? $asterdino_checkout_cart->get_cart_contents_count() : 0;
?>
<div class="adc-drawer-content" data-nonce="<?php echo esc_attr( wp_create_nonce( 'asterdino-checkout-cart' ) ); ?>">
	<div class="adc-drawer-head">
		<h2 id="adc-drawer-title">
			<?php esc_html_e( 'Your cart', 'asterdino-checkout' ); ?>
			<?php if ( $asterdino_checkout_count ) : ?>
				<span class="adc-drawer-count"><?php echo esc_html( (string) $asterdino_checkout_count ); ?></span>
			<?php endif; ?>
		</h2>
		<button type="button" class="adc-drawer-close" data-adc-close aria-label="<?php esc_attr_e( 'Close cart', 'asterdino-checkout' ); ?>">
			<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
		</button>
	</div>

	<?php if ( ! $asterdino_checkout_cart || $asterdino_checkout_cart->is_empty() ) : ?>
		<div class="adc-drawer-empty">
			<p><?php esc_html_e( 'Your cart is empty', 'asterdino-checkout' ); ?></p>
			<a class="adc-drawer-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Continue shopping', 'asterdino-checkout' ); ?></a>
		</div>
	<?php else : ?>
		<?php echo wp_kses( Free_Shipping::render( 'drawer' ), Free_Shipping::kses() ); ?>

		<div class="adc-drawer-scroll">
			<ul class="adc-drawer-items">
				<?php
				$asterdino_checkout_total_saving = 0.0;
				foreach ( $asterdino_checkout_cart->get_cart() as $asterdino_checkout_cart_item_key => $asterdino_checkout_cart_item ) :
					$asterdino_checkout_product = apply_filters( 'woocommerce_cart_item_product', $asterdino_checkout_cart_item['data'], $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
					if ( ! $asterdino_checkout_product || ! $asterdino_checkout_product->exists() || $asterdino_checkout_cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ) {
						continue;
					}
					$asterdino_checkout_qty       = (int) $asterdino_checkout_cart_item['quantity'];
					$asterdino_checkout_rules     = \AsterdinoCheckout\Cart_Drawer::qty_rules( $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
					$asterdino_checkout_minus     = $asterdino_checkout_qty - $asterdino_checkout_rules['step'];
					$asterdino_checkout_minus     = $asterdino_checkout_minus < max( 1, $asterdino_checkout_rules['min'] ) ? 0 : $asterdino_checkout_minus;
					$asterdino_checkout_permalink = apply_filters( 'woocommerce_cart_item_permalink', $asterdino_checkout_product->is_visible() ? $asterdino_checkout_product->get_permalink( $asterdino_checkout_cart_item ) : '', $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
					$asterdino_checkout_name      = apply_filters( 'woocommerce_cart_item_name', $asterdino_checkout_product->get_name(), $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
					// Sharper than the 100px gallery thumbnail on high-density screens.
					$asterdino_checkout_thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $asterdino_checkout_product->get_image( 'woocommerce_thumbnail' ), $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key );
					$asterdino_checkout_sale      = \AsterdinoCheckout\Cart_Drawer::sale_info( $asterdino_checkout_product );

					$asterdino_checkout_total_saving += $asterdino_checkout_sale['saving'] * $asterdino_checkout_qty;
					?>
					<li class="adc-drawer-item" data-key="<?php echo esc_attr( $asterdino_checkout_cart_item_key ); ?>">
						<span class="adc-drawer-thumb"><?php echo wp_kses_post( $asterdino_checkout_thumbnail ); ?></span>
						<div class="adc-drawer-info">
							<?php if ( $asterdino_checkout_permalink ) : ?>
								<a class="adc-drawer-name" href="<?php echo esc_url( $asterdino_checkout_permalink ); ?>"><?php echo wp_kses_post( $asterdino_checkout_name ); ?></a>
							<?php else : ?>
								<span class="adc-drawer-name"><?php echo wp_kses_post( $asterdino_checkout_name ); ?></span>
							<?php endif; ?>
							<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $asterdino_checkout_cart_item ) ); ?>
							<?php if ( $asterdino_checkout_sale['percent'] > 0 ) : ?>
								<span class="adc-drawer-off">
									<?php echo wp_kses( \AsterdinoCheckout\Cart_Drawer::tag_icon(), \AsterdinoCheckout\Cart_Icon::svg_kses() ); ?>
									<span>
										<?php
										/* translators: 1: discount percentage, 2: amount saved on this line. */
										echo wp_kses_post( sprintf( __( '%1$d%% OFF (-%2$s)', 'asterdino-checkout' ), $asterdino_checkout_sale['percent'], wc_price( $asterdino_checkout_sale['saving'] * $asterdino_checkout_qty ) ) );
										?>
									</span>
								</span>
							<?php endif; ?>
							<div class="adc-drawer-actions">
								<?php if ( $asterdino_checkout_rules['editable'] ) : ?>
									<div class="adc-drawer-qty">
										<button type="button" data-adc-qty="<?php echo esc_attr( (string) $asterdino_checkout_minus ); ?>" aria-label="<?php esc_attr_e( 'Decrease quantity', 'asterdino-checkout' ); ?>"<?php disabled( 0 === $asterdino_checkout_minus && ! $asterdino_checkout_rules['removable'] ); ?>>&minus;</button>
										<span class="adc-drawer-qty-val"><?php echo esc_html( (string) $asterdino_checkout_qty ); ?></span>
										<button type="button" data-adc-qty="<?php echo esc_attr( (string) ( $asterdino_checkout_qty + $asterdino_checkout_rules['step'] ) ); ?>" aria-label="<?php esc_attr_e( 'Increase quantity', 'asterdino-checkout' ); ?>"<?php disabled( $asterdino_checkout_rules['max'] > 0 && $asterdino_checkout_qty + $asterdino_checkout_rules['step'] > $asterdino_checkout_rules['max'] ); ?>>+</button>
									</div>
								<?php else : ?>
									<span class="adc-drawer-qty-fixed">
										<?php
										/* translators: %d: quantity. */
										echo esc_html( sprintf( __( 'Qty: %d', 'asterdino-checkout' ), $asterdino_checkout_qty ) );
										?>
									</span>
								<?php endif; ?>
								<?php if ( $asterdino_checkout_rules['removable'] ) : ?>
									<a class="adc-drawer-remove" href="<?php echo esc_url( wc_get_cart_remove_url( $asterdino_checkout_cart_item_key ) ); ?>" data-adc-qty="0"><?php esc_html_e( 'Remove', 'asterdino-checkout' ); ?></a>
								<?php endif; ?>
							</div>
						</div>
						<div class="adc-drawer-line">
							<span class="adc-drawer-prices">
								<?php if ( $asterdino_checkout_sale['saving'] > 0 ) : ?>
									<del class="adc-drawer-was"><?php echo wp_kses_post( wc_price( $asterdino_checkout_sale['regular'] * $asterdino_checkout_qty ) ); ?></del>
								<?php endif; ?>
								<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $asterdino_checkout_cart->get_product_subtotal( $asterdino_checkout_product, $asterdino_checkout_qty ), $asterdino_checkout_cart_item, $asterdino_checkout_cart_item_key ) ); ?>
							</span>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="adc-drawer-foot">
			<?php if ( $asterdino_checkout_total_saving > 0 ) : ?>
				<div class="adc-drawer-savings">
					<span><?php esc_html_e( 'You save', 'asterdino-checkout' ); ?></span>
					<span><?php echo wp_kses_post( wc_price( $asterdino_checkout_total_saving ) ); ?></span>
				</div>
			<?php endif; ?>
			<div class="adc-drawer-subtotal">
				<span><?php esc_html_e( 'Subtotal', 'asterdino-checkout' ); ?></span>
				<span><?php echo wp_kses_post( $asterdino_checkout_cart->get_cart_subtotal() ); ?></span>
			</div>
			<p class="adc-drawer-note"><?php esc_html_e( 'Taxes, discounts and shipping calculated at checkout.', 'asterdino-checkout' ); ?></p>
			<a class="adc-drawer-btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Check out', 'asterdino-checkout' ); ?></a>
			<a class="adc-drawer-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'asterdino-checkout' ); ?></a>
		</div>
	<?php endif; ?>
</div>
