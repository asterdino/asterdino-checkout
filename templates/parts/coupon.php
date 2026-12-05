<?php
/**
 * Discount code form (submitted over AJAX by checkout.js).
 *
 * @package AsterdinoCheckout
 */

defined( 'ABSPATH' ) || exit;

if ( ! wc_coupons_enabled() ) {
	return;
}
?>
<form class="adc-coupon" method="post" novalidate>
	<div class="adc-coupon-row">
		<p class="form-row adc-float">
			<?php
			/**
			 * Coupon field label, e.g. "Discount code or gift card" when a gift card plugin accepts codes here.
			 *
			 * @param string $asterdino_checkout_label Label.
			 */
			$asterdino_checkout_label = (string) apply_filters( 'asterdino_checkout_coupon_label', __( 'Discount code', 'asterdino-checkout' ) );
			?>
			<label for="adc_coupon_code"><?php echo esc_html( $asterdino_checkout_label ); ?></label>
			<input type="text" class="input-text" id="adc_coupon_code" name="coupon_code" autocomplete="off">
		</p>
		<button type="submit" class="adc-btn-secondary" disabled><?php esc_html_e( 'Apply', 'asterdino-checkout' ); ?></button>
	</div>
	<div class="adc-coupon-notices" aria-live="polite"></div>
</form>
