<?php
/**
 * Contact, account, delivery address and additional fields.
 *
 * @package NeatCheckout
 * @var array $args
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires WooCommerce core hooks for compatibility.

use NeatCheckout\Fields;
use NeatCheckout\Field_Editor;

defined( 'ABSPATH' ) || exit;

$neatco_checkout   = $args['checkout'];
$neatco_show_login = ! is_user_logged_in() && 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' );
$neatco_billing    = Fields::group( 'billing' );

do_action( 'woocommerce_checkout_before_customer_details' );
?>
<section class="neat-section neat-contact">
	<div class="neat-section-head">
		<h2><?php esc_html_e( 'Contact', 'neat-checkout' ); ?></h2>
		<?php if ( $neatco_show_login ) : ?>
			<a href="#" class="showlogin"><?php esc_html_e( 'Log in', 'neat-checkout' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="woocommerce-billing-fields">
		<div class="woocommerce-billing-fields__field-wrapper neat-fields">
			<?php Fields::render( Fields::only( $neatco_billing, array( 'billing_email' ) ) ); ?>
		</div>
	</div>
	<?php Field_Editor::render_section( 'contact' ); ?>

	<?php if ( ! is_user_logged_in() && $neatco_checkout->is_registration_enabled() ) : ?>
		<div class="woocommerce-account-fields neat-account">
			<?php if ( ! $neatco_checkout->is_registration_required() ) : ?>
				<p class="form-row form-row-wide create-account neat-check">
					<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
						<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $neatco_checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?> type="checkbox" name="createaccount" value="1" />
						<span><?php esc_html_e( 'Create an account', 'neat-checkout' ); ?></span>
					</label>
				</p>
			<?php endif; ?>

			<?php do_action( 'woocommerce_before_checkout_registration_form', $neatco_checkout ); ?>

			<?php if ( $neatco_checkout->get_checkout_fields( 'account' ) ) : ?>
				<div class="create-account">
					<div class="neat-fields">
						<?php Fields::render( Fields::group( 'account' ) ); ?>
					</div>
				</div>
			<?php endif; ?>

			<?php do_action( 'woocommerce_after_checkout_registration_form', $neatco_checkout ); ?>
		</div>
	<?php endif; ?>
</section>

<section class="neat-section neat-delivery">
	<h2><?php echo $args['ship_methods'] ? esc_html__( 'Delivery', 'neat-checkout' ) : esc_html__( 'Billing address', 'neat-checkout' ); ?></h2>

	<?php if ( $args['ship_address'] ) : ?>
		<?php do_action( 'woocommerce_before_checkout_shipping_form', $neatco_checkout ); ?>
		<div class="woocommerce-shipping-fields">
			<div class="woocommerce-shipping-fields__field-wrapper neat-fields">
				<?php
				// Newer WooCommerce has its own shipping_phone; older versions only have billing_phone.
				$neatco_shipping_fields = Fields::group( 'shipping' );
				if ( ! isset( $neatco_shipping_fields['shipping_phone'] ) ) {
					$neatco_shipping_fields += Fields::only( $neatco_billing, array( 'billing_phone' ) );
				}
				Fields::render( $neatco_shipping_fields );
				?>
			</div>
		</div>
		<?php /* WooCommerce sends the shipping address only while this box is checked; billing is handled in the payment step. */ ?>
		<span id="ship-to-different-address" hidden>
			<input id="ship-to-different-address-checkbox" type="checkbox" name="ship_to_different_address" value="1" checked tabindex="-1" aria-hidden="true">
		</span>
		<?php do_action( 'woocommerce_after_checkout_shipping_form', $neatco_checkout ); ?>
		<?php do_action( 'woocommerce_checkout_shipping' ); // Core form callback removed; extras from other plugins still show. ?>
	<?php else : ?>
		<?php do_action( 'woocommerce_before_checkout_billing_form', $neatco_checkout ); ?>
		<div class="woocommerce-billing-fields">
			<div class="woocommerce-billing-fields__field-wrapper neat-fields">
				<?php Fields::render( Fields::except( $neatco_billing, array( 'billing_email' ) ) ); ?>
			</div>
		</div>
		<?php do_action( 'woocommerce_after_checkout_billing_form', $neatco_checkout ); ?>
		<?php do_action( 'woocommerce_checkout_billing' ); // Core form callback removed; extras from other plugins still show. ?>
		<?php do_action( 'woocommerce_checkout_shipping' ); ?>
	<?php endif; ?>
	<?php Field_Editor::render_section( 'delivery' ); ?>
</section>

<?php do_action( 'woocommerce_before_order_notes', $neatco_checkout ); ?>
<?php
// Our custom fields are in the "order" group but are placed by section, so leave them out here.
$neatco_order_fields = array_filter(
	Fields::group( 'order' ),
	static fn( $key ) => ! str_starts_with( (string) $key, 'neatco_cf_' ),
	ARRAY_FILTER_USE_KEY
);
?>
<?php if ( $neatco_order_fields || Field_Editor::has_section( 'additional' ) ) : ?>
	<section class="neat-section woocommerce-additional-fields">
		<h2><?php esc_html_e( 'Additional information', 'neat-checkout' ); ?></h2>
		<?php if ( $neatco_order_fields ) : ?>
			<div class="woocommerce-additional-fields__field-wrapper neat-fields">
				<?php Fields::render( $neatco_order_fields ); ?>
			</div>
		<?php endif; ?>
		<?php Field_Editor::render_section( 'additional' ); ?>
	</section>
<?php endif; ?>
<?php do_action( 'woocommerce_after_order_notes', $neatco_checkout ); ?>

<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

<?php
if ( $args['multi'] ) :
	$neatco_next = array_keys( $args['steps'] )[1] ?? 'payment';
	?>
	<div class="neat-nav">
		<a class="neat-back" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Return to cart', 'neat-checkout' ); ?></a>
		<button type="button" class="neat-btn" data-neat-go="<?php echo esc_attr( $neatco_next ); ?>">
			<?php echo 'shipping' === $neatco_next ? esc_html__( 'Continue to shipping', 'neat-checkout' ) : esc_html__( 'Continue to payment', 'neat-checkout' ); ?>
		</button>
	</div>
<?php endif; ?>
