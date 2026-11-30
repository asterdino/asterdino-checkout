<?php
/**
 * Bootstrap.
 *
 * @package NeatCheckout
 */

namespace NeatCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Boot the plugin.
	 */
	public static function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		require_once NEATCO_DIR . 'includes/class-options.php';
		require_once NEATCO_DIR . 'includes/class-style.php';
		require_once NEATCO_DIR . 'includes/class-fields.php';
		require_once NEATCO_DIR . 'includes/class-checkout.php';
		require_once NEATCO_DIR . 'includes/class-free-shipping.php';
		require_once NEATCO_DIR . 'includes/class-cart-drawer.php';
		require_once NEATCO_DIR . 'includes/class-cart-icon.php';
		require_once NEATCO_DIR . 'includes/class-field-editor.php';

		add_filter( 'woocommerce_get_settings_pages', array( __CLASS__, 'settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NEATCO_FILE ), array( __CLASS__, 'action_links' ) );

		if ( is_admin() ) {
			require_once NEATCO_DIR . 'includes/class-admin.php';
			Admin::init();
		}

		Field_Editor::init();
		Free_Shipping::init();
		Cart_Icon::init();

		if ( Options::enabled() ) {
			Checkout::init();
		}
		if ( Options::drawer_enabled() ) {
			Cart_Drawer::init();
		}
	}

	/**
	 * Register the settings tab.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public static function settings_page( $pages ) {
		require_once NEATCO_DIR . 'includes/class-settings.php';
		$pages[] = new Settings();
		return $pages;
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=neat_checkout' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'neat-checkout' ) . '</a>' );
		return $links;
	}
}
