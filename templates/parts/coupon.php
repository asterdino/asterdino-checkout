<?php
/**
 * Discount code form (submitted over AJAX by checkout.js).
 *
 * @package NeatCheckout
 */

defined( 'ABSPATH' ) || exit;

if ( ! wc_coupons_enabled() ) {
	return;
}
?>
<form class="neat-coupon" method="post" novalidate>
	<div class="neat-coupon-row">
		<p class="form-row neat-float">
			<label for="neat_coupon_code"><?php esc_html_e( 'Discount code', 'neat-checkout' ); ?></label>
			<input type="text" class="input-text" id="neat_coupon_code" name="coupon_code" autocomplete="off">
		</p>
		<button type="submit" class="neat-btn-secondary" disabled><?php esc_html_e( 'Apply', 'neat-checkout' ); ?></button>
	</div>
	<div class="neat-coupon-notices" aria-live="polite"></div>
</form>
