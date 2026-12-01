<?php
/**
 * Full-width top bar: logo (left or centered) and a cart link on the right.
 *
 * @package NeatCheckout
 * @var array $args
 */

use NeatCheckout\Cart_Icon;
use NeatCheckout\Checkout;
use NeatCheckout\Options;

defined( 'ABSPATH' ) || exit;

$neatco_position = 'left' === Options::get( 'logo_position' ) ? 'left' : 'center';
?>
<header class="neat-topbar neat-logo-<?php echo esc_attr( $neatco_position ); ?>">
	<div class="neat-topbar-in">
		<div class="neat-topbar-l">
			<a class="neat-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo wp_kses_post( Checkout::logo_html() ); ?>
			</a>
		</div>
		<div class="neat-topbar-r">
			<?php if ( 'yes' === Options::get( 'header_cart' ) ) : ?>
				<a class="neat-topbar-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Cart', 'neat-checkout' ); ?>">
					<?php echo wp_kses( Cart_Icon::svg( (string) Options::get( 'icon_style' ) ), Cart_Icon::kses() ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</header>
