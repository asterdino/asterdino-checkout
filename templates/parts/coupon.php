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
			<?php
			/**
			 * Coupon field label, e.g. "Discount code or gift card" when a gift card plugin accepts codes here.
			 *
			 * @param string $neatco_label Label.
			 */
			$neatco_label = (string) apply_filters( 'neatco_coupon_label', __( 'Discount code', 'neat-checkout' ) );
			?>
			<label for="neat_coupon_code"><?php echo esc_html( $neatco_label ); ?></label>
			<input type="text" class="input-text" id="neat_coupon_code" name="coupon_code" autocomplete="off">
		</p>
		<button type="submit" class="neat-btn-secondary" disabled><?php esc_html_e( 'Apply', 'neat-checkout' ); ?></button>
	</div>
	<div class="neat-coupon-notices" aria-live="polite"></div>
</form>
