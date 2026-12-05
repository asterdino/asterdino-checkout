<?php
/**
 * Left column: notices, login form and the checkout form.
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use AsterdinoCheckout\Checkout;
use AsterdinoCheckout\Plugin;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_checkout = $args['checkout'];

// Cart errors (e.g. an item went out of stock) are shown instead of the form, like WooCommerce does.
if ( ! Plugin::is_post_request() && wc_notice_count( 'error' ) > 0 ) {
	wc_get_template( 'checkout/cart-errors.php', array( 'checkout' => $asterdino_checkout_checkout ) );
	wc_clear_notices();
	return;
}

if ( ! $asterdino_checkout_checkout->is_registration_enabled() && $asterdino_checkout_checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo '<div class="woocommerce-info">' . esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'asterdino-checkout' ) ) ) . '</div>';
	woocommerce_login_form( array( 'redirect' => wc_get_checkout_url() ) );
	return;
}

do_action( 'woocommerce_before_checkout_form', $asterdino_checkout_checkout );

if ( ! is_user_logged_in() && 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' ) ) {
	woocommerce_login_form(
		array(
			'message'  => '',
			'redirect' => wc_get_checkout_url(),
			'hidden'   => true,
		)
	);
}
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout adc-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'asterdino-checkout' ); ?>">
	<input type="hidden" name="asterdino_checkout" value="1">

	<?php
	if ( $args['multi'] ) {
		Checkout::part( 'review', $args );
	}
	?>

	<div class="adc-step" data-adc-step="information">
		<?php Checkout::part( 'step-information', $args ); ?>
	</div>

	<?php if ( $args['ship_methods'] ) : ?>
		<div class="adc-step" data-adc-step="shipping">
			<?php Checkout::part( 'step-shipping', $args ); ?>
		</div>
	<?php endif; ?>

	<div class="adc-step" data-adc-step="payment">
		<?php Checkout::part( 'step-payment', $args ); ?>
	</div>
</form>
<?php
do_action( 'woocommerce_after_checkout_form', $asterdino_checkout_checkout );
