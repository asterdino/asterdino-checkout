<?php
/**
 * Billing address choice and payment.
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use AsterdinoCheckout\Fields;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_checkout = $args['checkout'];

if ( $args['ship_address'] ) :
	list( $asterdino_checkout_mirror, $asterdino_checkout_unique ) = Fields::billing_split();
	?>
	<section class="adc-section adc-billing">
		<h2><?php esc_html_e( 'Billing address', 'asterdino-checkout' ); ?></h2>
		<?php do_action( 'woocommerce_before_checkout_billing_form', $asterdino_checkout_checkout ); ?>
		<div class="woocommerce-billing-fields">
			<div class="adc-choice" role="radiogroup" aria-label="<?php esc_attr_e( 'Billing address', 'asterdino-checkout' ); ?>">
				<label class="adc-choice-row">
					<input type="radio" name="asterdino_checkout_billing_same" value="1" checked>
					<span><?php esc_html_e( 'Same as shipping address', 'asterdino-checkout' ); ?></span>
				</label>
				<label class="adc-choice-row">
					<input type="radio" name="asterdino_checkout_billing_same" value="0">
					<span><?php esc_html_e( 'Use a different billing address', 'asterdino-checkout' ); ?></span>
				</label>
			</div>
			<?php if ( $asterdino_checkout_mirror ) : ?>
				<div class="woocommerce-billing-fields__field-wrapper adc-fields adc-billing-fields" hidden>
					<?php Fields::render( $asterdino_checkout_mirror ); ?>
				</div>
			<?php endif; ?>
			<?php if ( $asterdino_checkout_unique ) : ?>
				<div class="woocommerce-billing-fields__field-wrapper adc-fields adc-billing-extra">
					<?php Fields::render( $asterdino_checkout_unique ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php do_action( 'woocommerce_after_checkout_billing_form', $asterdino_checkout_checkout ); ?>
		<?php do_action( 'woocommerce_checkout_billing' ); // Core form callback removed; extras from other plugins still show. ?>
	</section>
<?php endif; ?>

<?php if ( \AsterdinoCheckout\Field_Editor::has_section( 'payment' ) ) : ?>
	<section class="adc-section">
		<?php \AsterdinoCheckout\Field_Editor::render_section( 'payment' ); ?>
	</section>
<?php endif; ?>

<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

<section class="adc-section adc-payment">
	<h2><?php esc_html_e( 'Payment', 'asterdino-checkout' ); ?></h2>
	<?php if ( WC()->cart->needs_payment() ) : ?>
		<p class="adc-sub"><?php esc_html_e( 'All transactions are secure and encrypted.', 'asterdino-checkout' ); ?></p>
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
	$asterdino_checkout_keys = array_keys( $args['steps'] );
	$asterdino_checkout_prev = $asterdino_checkout_keys[ count( $asterdino_checkout_keys ) - 2 ] ?? 'information';
	?>
	<div class="adc-nav adc-nav-end">
		<button type="button" class="adc-back" data-adc-go="<?php echo esc_attr( $asterdino_checkout_prev ); ?>">
			<?php echo 'shipping' === $asterdino_checkout_prev ? esc_html__( 'Return to shipping', 'asterdino-checkout' ) : esc_html__( 'Return to information', 'asterdino-checkout' ); ?>
		</button>
	</div>
<?php endif; ?>
