<?php
/**
 * Shipping method step.
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

use AsterdinoCheckout\Checkout;

defined( 'ABSPATH' ) || exit;
?>
<section class="adc-section adc-shipping">
	<h2><?php esc_html_e( 'Shipping method', 'asterdino-checkout' ); ?></h2>
	<?php Checkout::part( 'shipping-methods' ); ?>
</section>

<?php if ( $args['multi'] ) : ?>
	<div class="adc-nav">
		<button type="button" class="adc-back" data-adc-go="information"><?php esc_html_e( 'Return to information', 'asterdino-checkout' ); ?></button>
		<button type="button" class="adc-btn" data-adc-go="payment"><?php esc_html_e( 'Continue to payment', 'asterdino-checkout' ); ?></button>
	</div>
<?php endif; ?>
