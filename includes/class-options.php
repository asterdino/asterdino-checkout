<?php
/**
 * Option access with in-code defaults.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Reads plugin options. A missing or empty option always falls back to its default.
 */
final class Options {

	public const PREFIX = 'asterdino_checkout_';

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'enabled'      => 'yes',
			'layout'       => 'one_page',
			'style'        => 'builtin',
			'logo_url'     => '',
			'logo_width'   => 140,
			'accent'       => '#1773b0',
			'button_color' => '#1773b0',
			'button_label' => '',
			'terms_checkbox' => 'hide', // hide: accepted automatically; show: WooCommerce default.
			'order_notes'  => 'no',
			// Header.
			'logo_position'      => 'center',
			'header_cart'        => 'yes',
			// Shipping info popup: "auto" finds a page called Shipping, "none" hides it, or a page ID.
			'shipping_info'      => 'auto',
			// Cart drawer.
			'drawer_enabled'     => 'no',
			'drawer_selector'    => '',
			'drawer_open_on_add' => 'yes',
			// Free shipping bar. Empty messages fall back to translated defaults at render time.
			'fs_mode'            => 'auto',
			'fs_amount'          => '',
			'fs_msg_progress'    => '',
			'fs_msg_done'        => '',
			'fs_in_checkout'     => 'yes',
			'fs_auto_select'     => 'yes',
			// Cart icon.
			'icon_placement'     => 'none',
			'icon_menu'          => '',
			'icon_style'         => 'bag',
			'icon_display'       => 'count',
			'icon_custom'        => array(), // Uploaded icon, managed by the icon picker.
			// Checkout fields.
			'field_rules'        => array(),
			'custom_fields'      => array(),
		);
	}

	/**
	 * Whether the slide cart drawer is enabled.
	 */
	public static function drawer_enabled(): bool {
		return 'yes' === self::get( 'drawer_enabled' );
	}

	/**
	 * Get an option value.
	 *
	 * @param string $key Option key without prefix.
	 * @return mixed
	 */
	public static function get( string $key ): mixed {
		$defaults = self::defaults();
		$default  = $defaults[ $key ] ?? '';
		$value    = get_option( self::PREFIX . $key, $default );

		if ( '' === $value || null === $value || false === $value ) {
			return $default;
		}
		return $value;
	}

	/**
	 * Whether the checkout page is enabled.
	 */
	public static function enabled(): bool {
		return 'yes' === self::get( 'enabled' );
	}

	/**
	 * Layout: one_page or multi_step.
	 */
	public static function layout(): string {
		$layout = (string) self::get( 'layout' );
		return in_array( $layout, array( 'one_page', 'multi_step' ), true ) ? $layout : 'one_page';
	}

	/**
	 * Style source: builtin or theme.
	 */
	public static function style(): string {
		$style = (string) self::get( 'style' );
		return in_array( $style, array( 'builtin', 'theme' ), true ) ? $style : 'builtin';
	}
}
