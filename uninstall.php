<?php
/**
 * Remove plugin options on uninstall.
 *
 * @package NeatCheckout
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-options.php';

foreach ( array_keys( \NeatCheckout\Options::defaults() ) as $neatco_key ) {
	delete_option( \NeatCheckout\Options::PREFIX . $neatco_key );
}
