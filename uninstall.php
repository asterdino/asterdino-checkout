<?php
/**
 * Remove plugin options on uninstall.
 *
 * @package AsterdinoCheckout
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-options.php';

foreach ( array_keys( \AsterdinoCheckout\Options::defaults() ) as $asterdino_checkout_key ) {
	delete_option( \AsterdinoCheckout\Options::PREFIX . $asterdino_checkout_key );
}
