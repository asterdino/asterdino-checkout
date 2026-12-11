<?php
/**
 * Standalone checkout page.
 *
 * @package AsterdinoCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use AsterdinoCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

wc_maybe_define_constant( 'WOOCOMMERCE_CHECKOUT', true );

do_action( 'woocommerce_before_checkout_form_cart_notices' );
do_action( 'woocommerce_check_cart_items' );
WC()->cart->calculate_totals();

$asterdino_checkout_args = Checkout::context();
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
<body <?php body_class( 'adc-body' ); ?>>
<?php wp_body_open(); ?>
<div class="asterdino-checkout woocommerce" data-layout="<?php echo esc_attr( $asterdino_checkout_args['layout'] ); ?>">
	<?php // Hidden style sample: Stripe copies its label and text style from the first ".form-row label" on the page. ?>
	<p class="form-row adc-gateway-style" aria-hidden="true"><label>&nbsp;</label></p>
	<?php Checkout::part( 'header', $asterdino_checkout_args ); ?>
	<div class="adc-grid">

		<button type="button" class="adc-toggle" aria-expanded="false" aria-controls="adc-aside"
			data-show="<?php esc_attr_e( 'Show order summary', 'asterdino-checkout' ); ?>"
			data-hide="<?php esc_attr_e( 'Hide order summary', 'asterdino-checkout' ); ?>">
			<span class="adc-toggle-label">
				<span class="adc-toggle-text"><?php esc_html_e( 'Show order summary', 'asterdino-checkout' ); ?></span>
				<svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
			</span>
			<span class="adc-toggle-total"><?php echo wp_kses_post( WC()->cart->get_total() ); ?></span>
		</button>

		<aside id="adc-aside" class="adc-aside" aria-label="<?php esc_attr_e( 'Order summary', 'asterdino-checkout' ); ?>">
			<div class="adc-aside-inner">
				<?php Checkout::part( 'summary', $asterdino_checkout_args ); ?>
			</div>
		</aside>

		<main class="adc-main">
			<?php Checkout::part( 'crumbs', $asterdino_checkout_args ); ?>
			<?php Checkout::part( 'main', $asterdino_checkout_args ); ?>
			<?php Checkout::part( 'footer', $asterdino_checkout_args ); ?>
		</main>
	</div>
	<?php Checkout::part( 'shipping-info', $asterdino_checkout_args ); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
