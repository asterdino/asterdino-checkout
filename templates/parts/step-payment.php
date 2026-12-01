<?php
/**
 * Billing address choice and payment.
 *
 * @package NeatCheckout
 * @var array $args
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use NeatCheckout\Fields;

defined( 'ABSPATH' ) || exit;

$neatco_checkout = $args['checkout'];

if ( $args['ship_address'] ) :
	list( $neatco_mirror, $neatco_unique ) = Fields::billing_split();
	?>
	<section class="neat-section neat-billing">
		<h2><?php esc_html_e( 'Billing address', 'neat-checkout' ); ?></h2>
		<?php do_action( 'woocommerce_before_checkout_billing_form', $neatco_checkout ); ?>
		<div class="woocommerce-billing-fields">
			<div class="neat-choice" role="radiogroup" aria-label="<?php esc_attr_e( 'Billing address', 'neat-checkout' ); ?>">
				<label class="neat-choice-row">
					<input type="radio" name="neatco_billing_same" value="1" checked>
					<span><?php esc_html_e( 'Same as shipping address', 'neat-checkout' ); ?></span>
				</label>
				<label class="neat-choice-row">
					<input type="radio" name="neatco_billing_same" value="0">
					<span><?php esc_html_e( 'Use a different billing address', 'neat-checkout' ); ?></span>
				</label>
			</div>
			<?php if ( $neatco_mirror ) : ?>
				<div class="woocommerce-billing-fields__field-wrapper neat-fields neat-billing-fields" hidden>
					<?php Fields::render( $neatco_mirror ); ?>
				</div>
			<?php endif; ?>
			<?php if ( $neatco_unique ) : ?>
				<div class="woocommerce-billing-fields__field-wrapper neat-fields neat-billing-extra">
					<?php Fields::render( $neatco_unique ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php do_action( 'woocommerce_after_checkout_billing_form', $neatco_checkout ); ?>
		<?php do_action( 'woocommerce_checkout_billing' ); // Core form callback removed; extras from other plugins still show. ?>
	</section>
<?php endif; ?>

<?php if ( \NeatCheckout\Field_Editor::has_section( 'payment' ) ) : ?>
	<section class="neat-section">
		<?php \NeatCheckout\Field_Editor::render_section( 'payment' ); ?>
	</section>
<?php endif; ?>

<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

<section class="neat-section neat-payment">
	<h2><?php esc_html_e( 'Payment', 'neat-checkout' ); ?></h2>
	<?php if ( WC()->cart->needs_payment() ) : ?>
		<p class="neat-sub"><?php esc_html_e( 'All transactions are secure and encrypted.', 'neat-checkout' ); ?></p>
	<?php endif; ?>

	<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
	<div id="order_review" class="woocommerce-checkout-review-order">
		<?php do_action( 'woocommerce_checkout_order_review' ); ?>
		<?php
		// Some plugins (e.g. Germanized) move the payment box to another priority of
		// this hook; in that case it was printed above and must not be printed twice.
		if ( false === has_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment' ) ) {
			woocommerce_checkout_payment();
		}
		?>
	</div>
	<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
</section>

<?php
if ( $args['multi'] ) :
	$neatco_keys = array_keys( $args['steps'] );
	$neatco_prev = $neatco_keys[ count( $neatco_keys ) - 2 ] ?? 'information';
	?>
	<div class="neat-nav neat-nav-end">
		<button type="button" class="neat-back" data-neat-go="<?php echo esc_attr( $neatco_prev ); ?>">
			<?php echo 'shipping' === $neatco_prev ? esc_html__( 'Return to shipping', 'neat-checkout' ) : esc_html__( 'Return to information', 'neat-checkout' ); ?>
		</button>
	</div>
<?php endif; ?>
