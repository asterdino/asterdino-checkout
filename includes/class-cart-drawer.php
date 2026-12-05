<?php
/**
 * Slide cart drawer.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the drawer in the footer and keeps it fresh through WooCommerce cart fragments.
 */
final class Cart_Drawer {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 5 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
		add_action( 'wc_ajax_asterdino_checkout_cart_update', array( __CLASS__, 'ajax_update' ) );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'flag_open' ), 10, 0 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Whether the drawer is used on this page. Not on the cart or checkout pages.
	 */
	public static function is_active(): bool {
		if ( is_admin() || ! function_exists( 'is_cart' ) || is_cart() || is_checkout() ) {
			return false;
		}
		return (bool) apply_filters( 'asterdino_checkout_drawer_enabled_for_request', true );
	}

	/**
	 * Selector for the elements that open the drawer.
	 */
	public static function selector(): string {
		$custom = trim( (string) Options::get( 'drawer_selector' ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		return implode(
			', ',
			array(
				'[data-adc-cart]',
				'.site-header-cart .cart-contents',
				'a.cart-contents',
				'.wc-block-mini-cart__button',
				'a[href="' . esc_url( wc_get_cart_url() ) . '"]',
			)
		);
	}

	/**
	 * Enqueue assets.
	 */
	public static function assets(): void {
		if ( ! self::is_active() ) {
			return;
		}

		wp_enqueue_style( 'adc-drawer', ASTERDINO_CHECKOUT_URL . 'assets/css/cart-drawer.css', array(), Checkout::asset_version( 'assets/css/cart-drawer.css' ) );
		wp_add_inline_style( 'adc-drawer', Style::inline_css( '.adc-drawer' ) );

		// Keeps the drawer in sync with the cart across pages and tabs.
		if ( wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
			wp_enqueue_script( 'wc-cart-fragments' );
		}

		wp_enqueue_script( 'adc-drawer', ASTERDINO_CHECKOUT_URL . 'assets/js/cart-drawer.js', array( 'jquery' ), Checkout::asset_version( 'assets/js/cart-drawer.js' ), true );
		wp_localize_script(
			'adc-drawer',
			'asterdinoDrawer',
			array(
				'endpoint'     => \WC_AJAX::get_endpoint( 'asterdino_checkout_cart_update' ),
				'selector'     => self::selector(),
				'openOnAdd'    => 'yes' === Options::get( 'drawer_open_on_add' ),
				'textFromBody' => Style::text_from_body(),
			)
		);
	}

	/**
	 * Remember to open the drawer after a normal (non-AJAX) add to cart, such as
	 * the form on a single product page.
	 */
	public static function flag_open(): void {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! WC()->session ) {
			return;
		}
		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) || 'yes' !== Options::get( 'drawer_open_on_add' ) ) {
			return;
		}
		WC()->session->set( 'asterdino_checkout_open_drawer', 1 );
	}

	/**
	 * Print the drawer.
	 */
	public static function render(): void {
		$open = false;
		if ( WC()->session && WC()->session->get( 'asterdino_checkout_open_drawer' ) ) {
			$open = true;
			WC()->session->set( 'asterdino_checkout_open_drawer', null );
		}

		if ( ! self::is_active() ) {
			return;
		}
		?>
		<div id="adc-drawer" class="adc-drawer" inert<?php echo $open ? ' data-open-now' : ''; ?>>
			<div class="adc-drawer-overlay" data-adc-close></div>
			<div class="adc-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="adc-drawer-title" tabindex="-1">
				<?php Checkout::part( 'cart-drawer' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Drawer contents as a cart fragment.
	 *
	 * @param array $fragments Fragments keyed by CSS selector.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['.adc-drawer-content'] = Checkout::capture( 'cart-drawer' );
		return $fragments;
	}

	/**
	 * Change a line's quantity (0 removes it) and return refreshed fragments.
	 */
	public static function ajax_update(): void {
		if ( ! check_ajax_referer( 'asterdino-checkout-cart', 'security', false ) ) {
			wp_send_json_error( array( 'reason' => 'nonce' ), 403 );
		}

		$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : ''; // Cart item keys are lowercase hex.
		$qty  = isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 0;
		$qty  = (int) wc_stock_amount( $qty );
		$item = $key ? WC()->cart->get_cart_item( $key ) : array();

		if ( $item ) {
			$rules = self::qty_rules( $item, $key );
			if ( $qty <= 0 ) {
				if ( $rules['removable'] ) {
					WC()->cart->remove_cart_item( $key );
				}
			} elseif ( $rules['editable'] ) {
				if ( $rules['max'] > 0 ) {
					$qty = min( $qty, $rules['max'] );
				}
				if ( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $qty ) ) {
					WC()->cart->set_quantity( $key, $qty, true );
				}
			}
		}

		\WC_AJAX::get_refreshed_fragments();
	}

	/**
	 * Small price-tag icon used next to savings.
	 */
	public static function tag_icon(): string {
		return '<svg class="adc-tag-icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12.2V4.5A1.5 1.5 0 0 1 4.5 3h7.7l8.3 8.3a1.5 1.5 0 0 1 0 2.1l-7.1 7.1a1.5 1.5 0 0 1-2.1 0Z"/><circle cx="8" cy="8" r="1.4"/></svg>';
	}

	/**
	 * Regular and current unit price of a product as shown in the cart (tax
	 * display follows the cart setting). Saving is 0 when it is not on sale.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{regular: float, current: float, saving: float, percent: int}
	 */
	public static function sale_info( $product ): array {
		$current = (float) wc_get_price_to_display( $product, array( 'display_context' => 'cart' ) );
		$regular = $current;
		$raw     = $product->get_regular_price();
		if ( '' !== $raw && $product->is_on_sale() ) {
			$regular = (float) wc_get_price_to_display(
				$product,
				array(
					'price'           => $raw,
					'display_context' => 'cart',
				)
			);
		}
		$saving = $regular > $current ? $regular - $current : 0.0;
		return array(
			'regular' => $regular,
			'current' => $current,
			'saving'  => $saving,
			'percent' => $saving > 0 && $regular > 0 ? (int) round( $saving / $regular * 100 ) : 0,
		);
	}

	/**
	 * Quantity rules for a cart line, honouring other plugins (min/max quantities,
	 * steps, bundles and composite children).
	 *
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return array{editable: bool, removable: bool, min: int, max: int, step: int}
	 */
	public static function qty_rules( array $cart_item, string $cart_item_key ): array {
		$product = $cart_item['data'];

		$args = apply_filters(
			'woocommerce_quantity_input_args',
			array(
				'input_name'   => "cart[{$cart_item_key}][qty]",
				'input_value'  => $cart_item['quantity'],
				'max_value'    => $product->get_max_purchase_quantity(),
				'min_value'    => '0',
				'step'         => 1,
				'product_name' => $product->get_name(),
			),
			$product
		);

		// Plugins such as Product Bundles replace the cart quantity input with plain
		// text for child items. Detect that through the standard cart filter.
		$probe    = '<input class="qty asterdino-checkout-probe" />';
		$filtered = (string) apply_filters( 'woocommerce_cart_item_quantity', $probe, $cart_item_key, $cart_item );
		$editable = ! $product->is_sold_individually() && str_contains( $filtered, 'asterdino-checkout-probe' );

		$remove_html = (string) apply_filters( 'woocommerce_cart_item_remove_link', '<a href="#" class="remove asterdino-checkout-probe"></a>', $cart_item_key );

		$rules = array(
			'editable'  => $editable,
			'removable' => '' !== trim( $remove_html ),
			'min'       => max( 0, (int) ( $args['min_value'] ?? 0 ) ),
			'max'       => (int) ( $args['max_value'] ?? -1 ),
			'step'      => max( 1, (int) ( $args['step'] ?? 1 ) ),
		);

		/**
		 * Filter the slide cart quantity rules for a line.
		 *
		 * @param array  $rules         Rules.
		 * @param array  $cart_item     Cart item.
		 * @param string $cart_item_key Cart item key.
		 */
		return (array) apply_filters( 'asterdino_checkout_drawer_qty_rules', $rules, $cart_item, $cart_item_key );
	}

	/**
	 * Body class used to hide theme mini-cart dropdowns.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( self::is_active() ) {
			$classes[] = 'adc-drawer-on';
		}
		return $classes;
	}
}
