<?php
/**
 * Multi-step breadcrumbs (Cart › Information › Shipping › Payment).
 *
 * @package NeatCheckout
 * @var array $args
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['multi'] ) ) {
	return;
}
?>
<nav class="neat-crumbs" aria-label="<?php esc_attr_e( 'Checkout steps', 'neat-checkout' ); ?>">
	<ol>
		<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'neat-checkout' ); ?></a></li>
		<?php foreach ( $args['steps'] as $neatco_step => $neatco_label ) : ?>
			<li data-neat-crumb="<?php echo esc_attr( $neatco_step ); ?>">
				<button type="button" data-neat-go="<?php echo esc_attr( $neatco_step ); ?>"><?php echo esc_html( $neatco_label ); ?></button>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
