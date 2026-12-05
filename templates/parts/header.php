<?php
/**
 * Full-width top bar: logo (left or centered) and a cart link on the right.
 *
 * @package AsterdinoCheckout
 * @var array $args
 */

use AsterdinoCheckout\Cart_Icon;
use AsterdinoCheckout\Checkout;
use AsterdinoCheckout\Options;

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_position = 'left' === Options::get( 'logo_position' ) ? 'left' : 'center';
?>
<header class="adc-topbar adc-logo-<?php echo esc_attr( $asterdino_checkout_position ); ?>">
	<div class="adc-topbar-in">
		<div class="adc-topbar-l">
			<a class="adc-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo wp_kses_post( Checkout::logo_html() ); ?>
			</a>
		</div>
		<div class="adc-topbar-r">
			<?php if ( 'yes' === Options::get( 'header_cart' ) ) : ?>
				<a class="adc-topbar-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Cart', 'asterdino-checkout' ); ?>">
					<?php echo wp_kses( Cart_Icon::svg( (string) Options::get( 'icon_style' ) ), Cart_Icon::kses() ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</header>
