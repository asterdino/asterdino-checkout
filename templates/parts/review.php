<?php
/**
 * Multi-step review box (Contact / Ship to / Method). Values are filled in by checkout.js.
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="adc-review" data-adc-step="shipping payment">
	<dl>
		<div class="adc-review-row" data-adc-review="contact">
			<dt><?php esc_html_e( 'Contact', 'asterdino-checkout' ); ?></dt>
			<dd data-adc-value></dd>
			<dd><button type="button" class="adc-link" data-adc-go="information"><?php esc_html_e( 'Change', 'asterdino-checkout' ); ?></button></dd>
		</div>
		<div class="adc-review-row" data-adc-review="address">
			<dt><?php echo $args['ship_address'] ? esc_html__( 'Ship to', 'asterdino-checkout' ) : esc_html__( 'Bill to', 'asterdino-checkout' ); ?></dt>
			<dd data-adc-value></dd>
			<dd><button type="button" class="adc-link" data-adc-go="information"><?php esc_html_e( 'Change', 'asterdino-checkout' ); ?></button></dd>
		</div>
		<?php if ( $args['ship_methods'] ) : ?>
			<div class="adc-review-row" data-adc-review="method" data-adc-only="payment">
				<dt><?php esc_html_e( 'Method', 'asterdino-checkout' ); ?></dt>
				<dd data-adc-value></dd>
				<dd><button type="button" class="adc-link" data-adc-go="shipping"><?php esc_html_e( 'Change', 'asterdino-checkout' ); ?></button></dd>
			</div>
		<?php endif; ?>
	</dl>
</div>
