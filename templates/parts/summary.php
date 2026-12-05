<?php
/**
 * Order summary column.
 *
 * @package AsterdinoCheckout
 */

use AsterdinoCheckout\Checkout;

defined( 'ABSPATH' ) || exit;
?>
<div class="adc-summary">
	<h2 class="screen-reader-text"><?php esc_html_e( 'Order summary', 'asterdino-checkout' ); ?></h2>
	<?php Checkout::part( 'checkout-fsb' ); ?>
	<?php Checkout::part( 'summary-items' ); ?>
	<?php Checkout::part( 'coupon' ); ?>
	<?php Checkout::part( 'summary-totals' ); ?>
</div>
