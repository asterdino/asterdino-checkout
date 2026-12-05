<?php
/**
 * Contact, account, delivery address and additional fields.
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use AsterdinoCheckout\Fields;
use AsterdinoCheckout\Field_Editor;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_checkout   = $args['checkout'];
$asterdino_checkout_show_login = ! is_user_logged_in() && 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' );
$asterdino_checkout_billing    = Fields::group( 'billing' );

do_action( 'woocommerce_checkout_before_customer_details' );
?>
<section class="adc-section adc-contact">
	<div class="adc-section-head">
		<h2><?php esc_html_e( 'Contact', 'asterdino-checkout' ); ?></h2>
		<?php if ( $asterdino_checkout_show_login ) : ?>
			<a href="#" class="showlogin"><?php esc_html_e( 'Log in', 'asterdino-checkout' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="woocommerce-billing-fields">
		<div class="woocommerce-billing-fields__field-wrapper adc-fields">
			<?php Fields::render( Fields::only( $asterdino_checkout_billing, array( 'billing_email' ) ) ); ?>
		</div>
	</div>
	<?php Field_Editor::render_section( 'contact' ); ?>

	<?php if ( ! is_user_logged_in() && $asterdino_checkout_checkout->is_registration_enabled() ) : ?>
		<div class="woocommerce-account-fields adc-account">
			<?php if ( ! $asterdino_checkout_checkout->is_registration_required() ) : ?>
				<p class="form-row form-row-wide create-account adc-check">
					<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
						<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $asterdino_checkout_checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?> type="checkbox" name="createaccount" value="1" />
						<span><?php esc_html_e( 'Create an account', 'asterdino-checkout' ); ?></span>
					</label>
				</p>
			<?php endif; ?>

			<?php do_action( 'woocommerce_before_checkout_registration_form', $asterdino_checkout_checkout ); ?>

			<?php if ( $asterdino_checkout_checkout->get_checkout_fields( 'account' ) ) : ?>
				<div class="create-account">
					<div class="adc-fields">
						<?php Fields::render( Fields::group( 'account' ) ); ?>
					</div>
				</div>
			<?php endif; ?>

			<?php do_action( 'woocommerce_after_checkout_registration_form', $asterdino_checkout_checkout ); ?>
		</div>
	<?php endif; ?>
</section>

<section class="adc-section adc-delivery">
	<h2><?php echo $args['ship_methods'] ? esc_html__( 'Delivery', 'asterdino-checkout' ) : esc_html__( 'Billing address', 'asterdino-checkout' ); ?></h2>

	<?php if ( $args['ship_address'] ) : ?>
		<?php do_action( 'woocommerce_before_checkout_shipping_form', $asterdino_checkout_checkout ); ?>
		<div class="woocommerce-shipping-fields">
			<div class="woocommerce-shipping-fields__field-wrapper adc-fields">
				<?php
				// Newer WooCommerce has its own shipping_phone; older versions only have billing_phone.
				$asterdino_checkout_shipping_fields = Fields::group( 'shipping' );
				if ( ! isset( $asterdino_checkout_shipping_fields['shipping_phone'] ) ) {
					$asterdino_checkout_shipping_fields += Fields::only( $asterdino_checkout_billing, array( 'billing_phone' ) );
				}
				Fields::render( $asterdino_checkout_shipping_fields );
				?>
			</div>
		</div>
		<?php /* WooCommerce sends the shipping address only while this box is checked; billing is handled in the payment step. */ ?>
		<span id="ship-to-different-address" hidden>
			<input id="ship-to-different-address-checkbox" type="checkbox" name="ship_to_different_address" value="1" checked tabindex="-1" aria-hidden="true">
		</span>
		<?php do_action( 'woocommerce_after_checkout_shipping_form', $asterdino_checkout_checkout ); ?>
		<?php do_action( 'woocommerce_checkout_shipping' ); // Core form callback removed; extras from other plugins still show. ?>
	<?php else : ?>
		<?php do_action( 'woocommerce_before_checkout_billing_form', $asterdino_checkout_checkout ); ?>
		<div class="woocommerce-billing-fields">
			<div class="woocommerce-billing-fields__field-wrapper adc-fields">
				<?php Fields::render( Fields::except( $asterdino_checkout_billing, array( 'billing_email' ) ) ); ?>
			</div>
		</div>
		<?php do_action( 'woocommerce_after_checkout_billing_form', $asterdino_checkout_checkout ); ?>
		<?php do_action( 'woocommerce_checkout_billing' ); // Core form callback removed; extras from other plugins still show. ?>
		<?php do_action( 'woocommerce_checkout_shipping' ); ?>
	<?php endif; ?>
	<?php Field_Editor::render_section( 'delivery' ); ?>
</section>

<?php do_action( 'woocommerce_before_order_notes', $asterdino_checkout_checkout ); ?>
<?php
// Our custom fields are in the "order" group but are placed by section, so leave them out here.
$asterdino_checkout_order_fields = array_filter(
	Fields::group( 'order' ),
	static fn( $key ) => ! str_starts_with( (string) $key, 'asterdino_checkout_cf_' ),
	ARRAY_FILTER_USE_KEY
);
?>
<?php if ( $asterdino_checkout_order_fields || Field_Editor::has_section( 'additional' ) ) : ?>
	<section class="adc-section woocommerce-additional-fields">
		<h2><?php esc_html_e( 'Additional information', 'asterdino-checkout' ); ?></h2>
		<?php if ( $asterdino_checkout_order_fields ) : ?>
			<div class="woocommerce-additional-fields__field-wrapper adc-fields">
				<?php Fields::render( $asterdino_checkout_order_fields ); ?>
			</div>
		<?php endif; ?>
		<?php Field_Editor::render_section( 'additional' ); ?>
	</section>
<?php endif; ?>
<?php do_action( 'woocommerce_after_order_notes', $asterdino_checkout_checkout ); ?>

<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

<?php
if ( $args['multi'] ) :
	$asterdino_checkout_next = array_keys( $args['steps'] )[1] ?? 'payment';
	?>
	<div class="adc-nav">
		<a class="adc-back" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Return to cart', 'asterdino-checkout' ); ?></a>
		<button type="button" class="adc-btn" data-adc-go="<?php echo esc_attr( $asterdino_checkout_next ); ?>">
			<?php echo 'shipping' === $asterdino_checkout_next ? esc_html__( 'Continue to shipping', 'asterdino-checkout' ) : esc_html__( 'Continue to payment', 'asterdino-checkout' ); ?>
		</button>
	</div>
<?php endif; ?>
