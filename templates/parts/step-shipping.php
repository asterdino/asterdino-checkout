<?php
/**
 * Shipping method step.
 *
 * @package NeatCheckout
 * @var array $args
 */

use NeatCheckout\Checkout;

defined( 'ABSPATH' ) || exit;
?>
<section class="neat-section neat-shipping">
	<h2><?php esc_html_e( 'Shipping method', 'neat-checkout' ); ?></h2>
	<?php Checkout::part( 'shipping-methods' ); ?>
</section>

<?php if ( $args['multi'] ) : ?>
	<div class="neat-nav">
		<button type="button" class="neat-back" data-neat-go="information"><?php esc_html_e( 'Return to information', 'neat-checkout' ); ?></button>
		<button type="button" class="neat-btn" data-neat-go="payment"><?php esc_html_e( 'Continue to payment', 'neat-checkout' ); ?></button>
	</div>
<?php endif; ?>
