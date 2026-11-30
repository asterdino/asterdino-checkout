<?php
/**
 * Order summary column.
 *
 * @package NeatCheckout
 */

use NeatCheckout\Checkout;

defined( 'ABSPATH' ) || exit;
?>
<div class="neat-summary">
	<h2 class="screen-reader-text"><?php esc_html_e( 'Order summary', 'neat-checkout' ); ?></h2>
	<?php Checkout::part( 'checkout-fsb' ); ?>
	<?php Checkout::part( 'summary-items' ); ?>
	<?php Checkout::part( 'coupon' ); ?>
	<?php Checkout::part( 'summary-totals' ); ?>
</div>
