<?php
/**
 * Bootstrap.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Whether a posted checkbox or hidden flag is set to "1". The value is sanitized
	 * and only compared, never stored. Nonces are verified by the flow that posts it
	 * (WooCommerce checkout and settings).
	 *
	 * @param string $name Field name.
	 */
	public static function posted_flag( string $name ): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- See above.
		if ( ! isset( $_POST[ $name ] ) || ! is_string( $_POST[ $name ] ) ) {
			return false;
		}
		return '1' === sanitize_text_field( wp_unslash( $_POST[ $name ] ) );
		// phpcs:enable
	}

	/**
	 * Whether the current request is a form POST.
	 */
	public static function is_post_request(): bool {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		return 'POST' === strtoupper( $method );
	}

	/**
	 * Boot the plugin.
	 */
	public static function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-options.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-style.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-fields.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-checkout.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-free-shipping.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-cart-drawer.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-cart-icon.php';
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-field-editor.php';

		add_filter( 'woocommerce_get_settings_pages', array( __CLASS__, 'settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ASTERDINO_CHECKOUT_FILE ), array( __CLASS__, 'action_links' ) );

		if ( is_admin() ) {
			require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-admin.php';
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
		require_once ASTERDINO_CHECKOUT_DIR . 'includes/class-settings.php';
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
		$url = admin_url( 'admin.php?page=wc-settings&tab=asterdino_checkout' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'asterdino-checkout' ) . '</a>' );
		return $links;
	}
}
