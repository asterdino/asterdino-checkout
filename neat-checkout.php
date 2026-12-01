<?php
/**
 * Plugin Name:       Neat Checkout
 * Plugin URI:        https://github.com/asterdino/neat-checkout
 * Description:       A clean, distraction-free checkout page for WooCommerce with one-page and multi-step layouts.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Asterdino
 * Author URI:        https://asterdino.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       neat-checkout
 * WC requires at least: 9.0
 * WC tested up to:   11.3
 *
 * @package NeatCheckout
 */

defined( 'ABSPATH' ) || exit;

define( 'NEATCO_VERSION', '1.0.0' );
define( 'NEATCO_FILE', __FILE__ );
define( 'NEATCO_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEATCO_URL', plugin_dir_url( __FILE__ ) );

require_once NEATCO_DIR . 'includes/class-plugin.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', NEATCO_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', NEATCO_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \NeatCheckout\Plugin::class, 'init' ) );
