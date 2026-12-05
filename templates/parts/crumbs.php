<?php
/**
 * Multi-step breadcrumbs (Cart › Information › Shipping › Payment).
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['multi'] ) ) {
	return;
}
?>
<nav class="adc-crumbs" aria-label="<?php esc_attr_e( 'Checkout steps', 'asterdino-checkout' ); ?>">
	<ol>
		<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'asterdino-checkout' ); ?></a></li>
		<?php foreach ( $args['steps'] as $asterdino_checkout_step => $asterdino_checkout_label ) : ?>
			<li data-adc-crumb="<?php echo esc_attr( $asterdino_checkout_step ); ?>">
				<button type="button" data-adc-go="<?php echo esc_attr( $asterdino_checkout_step ); ?>"><?php echo esc_html( $asterdino_checkout_label ); ?></button>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
