<?php
/**
 * Shipping info popup (native <dialog>), opened from the ? next to Shipping.
 *
 * @package AsterdinoCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies the core the_content filter.

use AsterdinoCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_page = Checkout::shipping_info_page();
if ( ! $asterdino_checkout_page ) {
	return;
}
?>
<dialog id="adc-shipping-info" class="adc-modal" aria-labelledby="adc-shipping-info-title">
	<div class="adc-modal-head">
		<h2 id="adc-shipping-info-title"><?php echo esc_html( get_the_title( $asterdino_checkout_page ) ); ?></h2>
		<button type="button" class="adc-modal-close" data-adc-modal-close aria-label="<?php esc_attr_e( 'Close', 'asterdino-checkout' ); ?>">
			<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
		</button>
	</div>
	<div class="adc-modal-body">
		<?php echo wp_kses_post( apply_filters( 'the_content', $asterdino_checkout_page->post_content ) ); ?>
	</div>
</dialog>
