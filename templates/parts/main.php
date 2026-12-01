<?php
/**
 * Left column: notices, login form and the checkout form.
 *
 * @package NeatCheckout
 * @var array $args
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use NeatCheckout\Checkout;

defined( 'ABSPATH' ) || exit;

$neatco_checkout = $args['checkout'];

// Cart errors (e.g. an item went out of stock) are shown instead of the form, like WooCommerce does.
if ( empty( $_POST ) && wc_notice_count( 'error' ) > 0 ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
	wc_get_template( 'checkout/cart-errors.php', array( 'checkout' => $neatco_checkout ) );
	wc_clear_notices();
	return;
}

if ( ! $neatco_checkout->is_registration_enabled() && $neatco_checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo '<div class="woocommerce-info">' . esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'neat-checkout' ) ) ) . '</div>';
	woocommerce_login_form( array( 'redirect' => wc_get_checkout_url() ) );
	return;
}

do_action( 'woocommerce_before_checkout_form', $neatco_checkout );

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
<form name="checkout" method="post" class="checkout woocommerce-checkout neat-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'neat-checkout' ); ?>">
	<input type="hidden" name="neatco" value="1">

	<?php
	if ( $args['multi'] ) {
		Checkout::part( 'review', $args );
	}
	?>

	<div class="neat-step" data-neat-step="information">
		<?php Checkout::part( 'step-information', $args ); ?>
	</div>

	<?php if ( $args['ship_methods'] ) : ?>
		<div class="neat-step" data-neat-step="shipping">
			<?php Checkout::part( 'step-shipping', $args ); ?>
		</div>
	<?php endif; ?>

	<div class="neat-step" data-neat-step="payment">
		<?php Checkout::part( 'step-payment', $args ); ?>
	</div>
</form>
<?php
do_action( 'woocommerce_after_checkout_form', $neatco_checkout );
