<?php
/**
 * Standalone checkout page.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use NeatCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

wc_maybe_define_constant( 'WOOCOMMERCE_CHECKOUT', true );

do_action( 'woocommerce_before_checkout_form_cart_notices' );
do_action( 'woocommerce_check_cart_items' );
WC()->cart->calculate_totals();

$neatco_args = Checkout::context();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
<title><?php echo esc_html( wp_get_document_title() ); ?></title>
<?php endif; ?>
<?php wp_head(); ?>
</head>
<body <?php body_class( 'neat-body' ); ?>>
<?php wp_body_open(); ?>
<div class="neat-checkout woocommerce" data-layout="<?php echo esc_attr( $neatco_args['layout'] ); ?>">
	<?php Checkout::part( 'header', $neatco_args ); ?>
	<div class="neat-grid">

		<button type="button" class="neat-toggle" aria-expanded="false" aria-controls="neat-aside"
			data-show="<?php esc_attr_e( 'Show order summary', 'neat-checkout' ); ?>"
			data-hide="<?php esc_attr_e( 'Hide order summary', 'neat-checkout' ); ?>">
			<span class="neat-toggle-label">
				<span class="neat-toggle-text"><?php esc_html_e( 'Show order summary', 'neat-checkout' ); ?></span>
				<svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
			</span>
			<span class="neat-toggle-total"><?php echo wp_kses_post( WC()->cart->get_total() ); ?></span>
		</button>

		<aside id="neat-aside" class="neat-aside" aria-label="<?php esc_attr_e( 'Order summary', 'neat-checkout' ); ?>">
			<div class="neat-aside-inner">
				<?php Checkout::part( 'summary', $neatco_args ); ?>
			</div>
		</aside>

		<main class="neat-main">
			<?php Checkout::part( 'crumbs', $neatco_args ); ?>
			<?php Checkout::part( 'main', $neatco_args ); ?>
			<?php Checkout::part( 'footer', $neatco_args ); ?>
		</main>
	</div>
	<?php Checkout::part( 'shipping-info', $neatco_args ); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
