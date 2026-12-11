<?php
/**
 * Plugin Name:       Asterdino Checkout & Side Cart for WooCommerce
 * Plugin URI:        https://github.com/asterdino/asterdino-checkout
 * Description:       A clean, distraction-free WooCommerce checkout with one-page and multi-step layouts, plus a slide-out side cart.
 * Version:           1.0.3
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Asterdino
 * Author URI:        https://asterdino.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       asterdino-checkout
 * WC requires at least: 9.0
 * WC tested up to:   11.3
 *
 * @package AsterdinoCheckout
 */

defined( 'ABSPATH' ) || exit;

define( 'ASTERDINO_CHECKOUT_VERSION', '1.0.3' );
define( 'ASTERDINO_CHECKOUT_FILE', __FILE__ );
define( 'ASTERDINO_CHECKOUT_DIR', plugin_dir_path( __FILE__ ) );
define( 'ASTERDINO_CHECKOUT_URL', plugin_dir_url( __FILE__ ) );

require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-plugin.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ASTERDINO_CHECKOUT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ASTERDINO_CHECKOUT_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \AsterdinoCheckout\Plugin::class, 'init' ) );
