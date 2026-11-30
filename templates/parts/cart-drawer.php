<?php
/**
 * Slide cart contents. Also returned as a cart fragment.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies WooCommerce core filters for compatibility.

use NeatCheckout\Free_Shipping;

defined( 'ABSPATH' ) || exit;

$cart  = WC()->cart;
$count = $cart ? $cart->get_cart_contents_count() : 0;
?>
<div class="neat-drawer-content" data-nonce="<?php echo esc_attr( wp_create_nonce( 'neatco-cart' ) ); ?>">
	<div class="neat-drawer-head">
		<h2 id="neat-drawer-title">
			<?php esc_html_e( 'Your cart', 'neat-checkout' ); ?>
			<?php if ( $count ) : ?>
				<span class="neat-drawer-count"><?php echo esc_html( (string) $count ); ?></span>
			<?php endif; ?>
		</h2>
		<button type="button" class="neat-drawer-close" data-neat-close aria-label="<?php esc_attr_e( 'Close cart', 'neat-checkout' ); ?>">
			<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
		</button>
	</div>

	<?php if ( ! $cart || $cart->is_empty() ) : ?>
		<div class="neat-drawer-empty">
			<p><?php esc_html_e( 'Your cart is empty', 'neat-checkout' ); ?></p>
			<a class="neat-drawer-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Continue shopping', 'neat-checkout' ); ?></a>
		</div>
	<?php else : ?>
		<?php echo wp_kses( Free_Shipping::render( 'drawer' ), Free_Shipping::kses() ); ?>

		<div class="neat-drawer-scroll">
			<ul class="neat-drawer-items">
				<?php
				$total_saving = 0.0;
				foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) :
					$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
					if ( ! $product || ! $product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
						continue;
					}
					$qty       = (int) $cart_item['quantity'];
					$rules     = \NeatCheckout\Cart_Drawer::qty_rules( $cart_item, $cart_item_key );
					$minus     = $qty - $rules['step'];
					$minus     = $minus < max( 1, $rules['min'] ) ? 0 : $minus;
					$permalink = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
					$name      = apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $cart_item, $cart_item_key );
					// Sharper than the 100px gallery thumbnail on high-density screens.
					$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
					$sale      = \NeatCheckout\Cart_Drawer::sale_info( $product );

					$total_saving += $sale['saving'] * $qty;
					?>
					<li class="neat-drawer-item" data-key="<?php echo esc_attr( $cart_item_key ); ?>">
						<span class="neat-drawer-thumb"><?php echo wp_kses_post( $thumbnail ); ?></span>
						<div class="neat-drawer-info">
							<?php if ( $permalink ) : ?>
								<a class="neat-drawer-name" href="<?php echo esc_url( $permalink ); ?>"><?php echo wp_kses_post( $name ); ?></a>
							<?php else : ?>
								<span class="neat-drawer-name"><?php echo wp_kses_post( $name ); ?></span>
							<?php endif; ?>
							<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $cart_item ) ); ?>
							<?php if ( $sale['percent'] > 0 ) : ?>
								<span class="neat-drawer-off">
									<?php echo wp_kses( \NeatCheckout\Cart_Drawer::tag_icon(), \NeatCheckout\Cart_Icon::svg_kses() ); ?>
									<span>
										<?php
										/* translators: 1: discount percentage, 2: amount saved on this line. */
										echo wp_kses_post( sprintf( __( '%1$d%% OFF (-%2$s)', 'neat-checkout' ), $sale['percent'], wc_price( $sale['saving'] * $qty ) ) );
										?>
									</span>
								</span>
							<?php endif; ?>
							<div class="neat-drawer-actions">
								<?php if ( $rules['editable'] ) : ?>
									<div class="neat-drawer-qty">
										<button type="button" data-neat-qty="<?php echo esc_attr( (string) $minus ); ?>" aria-label="<?php esc_attr_e( 'Decrease quantity', 'neat-checkout' ); ?>"<?php disabled( 0 === $minus && ! $rules['removable'] ); ?>>&minus;</button>
										<span class="neat-drawer-qty-val"><?php echo esc_html( (string) $qty ); ?></span>
										<button type="button" data-neat-qty="<?php echo esc_attr( (string) ( $qty + $rules['step'] ) ); ?>" aria-label="<?php esc_attr_e( 'Increase quantity', 'neat-checkout' ); ?>"<?php disabled( $rules['max'] > 0 && $qty + $rules['step'] > $rules['max'] ); ?>>+</button>
									</div>
								<?php else : ?>
									<span class="neat-drawer-qty-fixed">
										<?php
										/* translators: %d: quantity. */
										echo esc_html( sprintf( __( 'Qty: %d', 'neat-checkout' ), $qty ) );
										?>
									</span>
								<?php endif; ?>
								<?php if ( $rules['removable'] ) : ?>
									<a class="neat-drawer-remove" href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>" data-neat-qty="0"><?php esc_html_e( 'Remove', 'neat-checkout' ); ?></a>
								<?php endif; ?>
							</div>
						</div>
						<div class="neat-drawer-line">
							<span class="neat-drawer-prices">
								<?php if ( $sale['saving'] > 0 ) : ?>
									<del class="neat-drawer-was"><?php echo wp_kses_post( wc_price( $sale['regular'] * $qty ) ); ?></del>
								<?php endif; ?>
								<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $cart->get_product_subtotal( $product, $qty ), $cart_item, $cart_item_key ) ); ?>
							</span>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="neat-drawer-foot">
			<?php if ( $total_saving > 0 ) : ?>
				<div class="neat-drawer-savings">
					<span><?php esc_html_e( 'You save', 'neat-checkout' ); ?></span>
					<span><?php echo wp_kses_post( wc_price( $total_saving ) ); ?></span>
				</div>
			<?php endif; ?>
			<div class="neat-drawer-subtotal">
				<span><?php esc_html_e( 'Subtotal', 'neat-checkout' ); ?></span>
				<span><?php echo wp_kses_post( $cart->get_cart_subtotal() ); ?></span>
			</div>
			<p class="neat-drawer-note"><?php esc_html_e( 'Taxes, discounts and shipping calculated at checkout.', 'neat-checkout' ); ?></p>
			<a class="neat-drawer-btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Check out', 'neat-checkout' ); ?></a>
			<a class="neat-drawer-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'neat-checkout' ); ?></a>
		</div>
	<?php endif; ?>
</div>
