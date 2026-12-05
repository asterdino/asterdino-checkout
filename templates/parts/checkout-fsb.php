<?php
/**
 * Free shipping bar in the checkout summary. Always prints the wrapper so the
 * AJAX fragment has something to replace.
 *
 * @package AsterdinoCheckout
 */

use AsterdinoCheckout\Free_Shipping;
use AsterdinoCheckout\Options;

defined( 'ABSPATH' ) || exit;
?>
<div class="adc-fsb-wrap">
	<?php
	if ( 'yes' === Options::get( 'fs_in_checkout' ) ) {
		echo wp_kses( Free_Shipping::render( 'checkout' ), Free_Shipping::kses() );
	}
	?>
</div>
