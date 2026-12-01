<?php
/**
 * Shipping info popup (native <dialog>), opened from the ? next to Shipping.
 *
 * @package NeatCheckout
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applies the core the_content filter.

use NeatCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

$neatco_page = Checkout::shipping_info_page();
if ( ! $neatco_page ) {
	return;
}
?>
<dialog id="neat-shipping-info" class="neat-modal" aria-labelledby="neat-shipping-info-title">
	<div class="neat-modal-head">
		<h2 id="neat-shipping-info-title"><?php echo esc_html( get_the_title( $neatco_page ) ); ?></h2>
		<button type="button" class="neat-modal-close" data-neat-modal-close aria-label="<?php esc_attr_e( 'Close', 'neat-checkout' ); ?>">
			<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
		</button>
	</div>
	<div class="neat-modal-body">
		<?php echo wp_kses_post( apply_filters( 'the_content', $neatco_page->post_content ) ); ?>
	</div>
</dialog>
