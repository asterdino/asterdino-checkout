<?php
/**
 * Multi-step review box (Contact / Ship to / Method). Values are filled in by checkout.js.
 *
 * @package NeatCheckout
 * @var array $args
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="neat-review" data-neat-step="shipping payment">
	<dl>
		<div class="neat-review-row" data-neat-review="contact">
			<dt><?php esc_html_e( 'Contact', 'neat-checkout' ); ?></dt>
			<dd data-neat-value></dd>
			<dd><button type="button" class="neat-link" data-neat-go="information"><?php esc_html_e( 'Change', 'neat-checkout' ); ?></button></dd>
		</div>
		<div class="neat-review-row" data-neat-review="address">
			<dt><?php echo $args['ship_address'] ? esc_html__( 'Ship to', 'neat-checkout' ) : esc_html__( 'Bill to', 'neat-checkout' ); ?></dt>
			<dd data-neat-value></dd>
			<dd><button type="button" class="neat-link" data-neat-go="information"><?php esc_html_e( 'Change', 'neat-checkout' ); ?></button></dd>
		</div>
		<?php if ( $args['ship_methods'] ) : ?>
			<div class="neat-review-row" data-neat-review="method" data-neat-only="payment">
				<dt><?php esc_html_e( 'Method', 'neat-checkout' ); ?></dt>
				<dd data-neat-value></dd>
				<dd><button type="button" class="neat-link" data-neat-go="shipping"><?php esc_html_e( 'Change', 'neat-checkout' ); ?></button></dd>
			</div>
		<?php endif; ?>
	</dl>
</div>
