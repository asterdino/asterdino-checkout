<?php
/**
 * Slide cart contents. Also returned as a cart fragment.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies WooCommerce core filters for compatibility.

use NeatCheckout\Free_Shipping;

defined( 'ABSPATH' ) || exit;

$neatco_cart  = WC()->cart;
$neatco_count = $neatco_cart ? $neatco_cart->get_cart_contents_count() : 0;
?>
<div class="neat-drawer-content" data-nonce="<?php echo esc_attr( wp_create_nonce( 'neatco-cart' ) ); ?>">
	<div class="neat-drawer-head">
		<h2 id="neat-drawer-title">
			<?php esc_html_e( 'Your cart', 'neat-checkout' ); ?>
			<?php if ( $neatco_count ) : ?>
				<span class="neat-drawer-count"><?php echo esc_html( (string) $neatco_count ); ?></span>
			<?php endif; ?>
		</h2>
		<button type="button" class="neat-drawer-close" data-neat-close aria-label="<?php esc_attr_e( 'Close cart', 'neat-checkout' ); ?>">
			<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
		</button>
	</div>

	<?php if ( ! $neatco_cart || $neatco_cart->is_empty() ) : ?>
		<div class="neat-drawer-empty">
			<p><?php esc_html_e( 'Your cart is empty', 'neat-checkout' ); ?></p>
			<a class="neat-drawer-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Continue shopping', 'neat-checkout' ); ?></a>
		</div>
	<?php else : ?>
		<?php echo wp_kses( Free_Shipping::render( 'drawer' ), Free_Shipping::kses() ); ?>

		<div class="neat-drawer-scroll">
			<ul class="neat-drawer-items">
				<?php
				$neatco_total_saving = 0.0;
				foreach ( $neatco_cart->get_cart() as $neatco_cart_item_key => $neatco_cart_item ) :
					$neatco_product = apply_filters( 'woocommerce_cart_item_product', $neatco_cart_item['data'], $neatco_cart_item, $neatco_cart_item_key );
					if ( ! $neatco_product || ! $neatco_product->exists() || $neatco_cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $neatco_cart_item, $neatco_cart_item_key ) ) {
						continue;
					}
					$neatco_qty       = (int) $neatco_cart_item['quantity'];
					$neatco_rules     = \NeatCheckout\Cart_Drawer::qty_rules( $neatco_cart_item, $neatco_cart_item_key );
					$neatco_minus     = $neatco_qty - $neatco_rules['step'];
					$neatco_minus     = $neatco_minus < max( 1, $neatco_rules['min'] ) ? 0 : $neatco_minus;
					$neatco_permalink = apply_filters( 'woocommerce_cart_item_permalink', $neatco_product->is_visible() ? $neatco_product->get_permalink( $neatco_cart_item ) : '', $neatco_cart_item, $neatco_cart_item_key );
					$neatco_name      = apply_filters( 'woocommerce_cart_item_name', $neatco_product->get_name(), $neatco_cart_item, $neatco_cart_item_key );
					// Sharper than the 100px gallery thumbnail on high-density screens.
					$neatco_thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $neatco_product->get_image( 'woocommerce_thumbnail' ), $neatco_cart_item, $neatco_cart_item_key );
					$neatco_sale      = \NeatCheckout\Cart_Drawer::sale_info( $neatco_product );

					$neatco_total_saving += $neatco_sale['saving'] * $neatco_qty;
					?>
					<li class="neat-drawer-item" data-key="<?php echo esc_attr( $neatco_cart_item_key ); ?>">
						<span class="neat-drawer-thumb"><?php echo wp_kses_post( $neatco_thumbnail ); ?></span>
						<div class="neat-drawer-info">
							<?php if ( $neatco_permalink ) : ?>
								<a class="neat-drawer-name" href="<?php echo esc_url( $neatco_permalink ); ?>"><?php echo wp_kses_post( $neatco_name ); ?></a>
							<?php else : ?>
								<span class="neat-drawer-name"><?php echo wp_kses_post( $neatco_name ); ?></span>
							<?php endif; ?>
							<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $neatco_cart_item ) ); ?>
							<?php if ( $neatco_sale['percent'] > 0 ) : ?>
								<span class="neat-drawer-off">
									<?php echo wp_kses( \NeatCheckout\Cart_Drawer::tag_icon(), \NeatCheckout\Cart_Icon::svg_kses() ); ?>
									<span>
										<?php
										/* translators: 1: discount percentage, 2: amount saved on this line. */
										echo wp_kses_post( sprintf( __( '%1$d%% OFF (-%2$s)', 'neat-checkout' ), $neatco_sale['percent'], wc_price( $neatco_sale['saving'] * $neatco_qty ) ) );
										?>
									</span>
								</span>
							<?php endif; ?>
							<div class="neat-drawer-actions">
								<?php if ( $neatco_rules['editable'] ) : ?>
									<div class="neat-drawer-qty">
										<button type="button" data-neat-qty="<?php echo esc_attr( (string) $neatco_minus ); ?>" aria-label="<?php esc_attr_e( 'Decrease quantity', 'neat-checkout' ); ?>"<?php disabled( 0 === $neatco_minus && ! $neatco_rules['removable'] ); ?>>&minus;</button>
										<span class="neat-drawer-qty-val"><?php echo esc_html( (string) $neatco_qty ); ?></span>
										<button type="button" data-neat-qty="<?php echo esc_attr( (string) ( $neatco_qty + $neatco_rules['step'] ) ); ?>" aria-label="<?php esc_attr_e( 'Increase quantity', 'neat-checkout' ); ?>"<?php disabled( $neatco_rules['max'] > 0 && $neatco_qty + $neatco_rules['step'] > $neatco_rules['max'] ); ?>>+</button>
									</div>
								<?php else : ?>
									<span class="neat-drawer-qty-fixed">
										<?php
										/* translators: %d: quantity. */
										echo esc_html( sprintf( __( 'Qty: %d', 'neat-checkout' ), $neatco_qty ) );
										?>
									</span>
								<?php endif; ?>
								<?php if ( $neatco_rules['removable'] ) : ?>
									<a class="neat-drawer-remove" href="<?php echo esc_url( wc_get_cart_remove_url( $neatco_cart_item_key ) ); ?>" data-neat-qty="0"><?php esc_html_e( 'Remove', 'neat-checkout' ); ?></a>
								<?php endif; ?>
							</div>
						</div>
						<div class="neat-drawer-line">
							<span class="neat-drawer-prices">
								<?php if ( $neatco_sale['saving'] > 0 ) : ?>
									<del class="neat-drawer-was"><?php echo wp_kses_post( wc_price( $neatco_sale['regular'] * $neatco_qty ) ); ?></del>
								<?php endif; ?>
								<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $neatco_cart->get_product_subtotal( $neatco_product, $neatco_qty ), $neatco_cart_item, $neatco_cart_item_key ) ); ?>
							</span>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="neat-drawer-foot">
			<?php if ( $neatco_total_saving > 0 ) : ?>
				<div class="neat-drawer-savings">
					<span><?php esc_html_e( 'You save', 'neat-checkout' ); ?></span>
					<span><?php echo wp_kses_post( wc_price( $neatco_total_saving ) ); ?></span>
				</div>
			<?php endif; ?>
			<div class="neat-drawer-subtotal">
				<span><?php esc_html_e( 'Subtotal', 'neat-checkout' ); ?></span>
				<span><?php echo wp_kses_post( $neatco_cart->get_cart_subtotal() ); ?></span>
			</div>
			<p class="neat-drawer-note"><?php esc_html_e( 'Taxes, discounts and shipping calculated at checkout.', 'neat-checkout' ); ?></p>
			<a class="neat-drawer-btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Check out', 'neat-checkout' ); ?></a>
			<a class="neat-drawer-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'neat-checkout' ); ?></a>
		</div>
	<?php endif; ?>
</div>
