<?php
/**
 * WooCommerce › Settings › Checkout Style tab.
 *
 * @package NeatCheckout
 */

namespace NeatCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built on the WooCommerce Settings API, with three sections.
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'neat_checkout';
		$this->label = __( 'Checkout Style', 'neat-checkout' );
		parent::__construct();
	}

	/**
	 * Sections shown under the tab.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			''       => __( 'Checkout', 'neat-checkout' ),
			'fields' => __( 'Fields', 'neat-checkout' ),
			'cart'   => __( 'Slide cart & icon', 'neat-checkout' ),
		);
	}

	/**
	 * Checkout section.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$d = Options::defaults();
		$p = Options::PREFIX;

		$intro   = esc_html__( 'A clean, distraction-free checkout page.', 'neat-checkout' );
		$page_id = wc_get_page_id( 'checkout' );
		if ( $page_id > 0 && has_block( 'woocommerce/checkout', $page_id ) ) {
			$url    = wp_nonce_url( admin_url( 'admin-post.php?action=neatco_use_shortcode' ), 'neatco_use_shortcode' );
			$intro .= '<br><strong>' . esc_html__( 'Your checkout page uses the Checkout block. Some payment plugins only load their scripts when the page uses the [woocommerce_checkout] shortcode.', 'neat-checkout' ) . '</strong> '
				. '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Switch the checkout page to the shortcode', 'neat-checkout' ) . '</a> '
				. esc_html__( '(the current content is kept as a page revision)', 'neat-checkout' );
		}

		return array(
			array(
				'title' => __( 'Neat Checkout', 'neat-checkout' ),
				'type'  => 'title',
				'desc'  => $intro,
				'id'    => $p . 'general',
			),
			array(
				'title'   => __( 'Enable', 'neat-checkout' ),
				'desc'    => __( 'Replace the checkout page with Neat Checkout', 'neat-checkout' ),
				'id'      => $p . 'enabled',
				'type'    => 'checkbox',
				'default' => $d['enabled'],
			),
			array(
				'title'   => __( 'Layout', 'neat-checkout' ),
				'id'      => $p . 'layout',
				'type'    => 'radio',
				'default' => $d['layout'],
				'options' => array(
					'one_page'   => __( 'One page: contact, delivery, shipping and payment on a single page', 'neat-checkout' ),
					'multi_step' => __( 'Multi-step: Information › Shipping › Payment', 'neat-checkout' ),
				),
			),
			array(
				'title'   => __( 'Style', 'neat-checkout' ),
				'id'      => $p . 'style',
				'type'    => 'radio',
				'default' => $d['style'],
				'options' => array(
					'builtin' => __( 'Built-in: clean, light typography (theme styles are not loaded on checkout)', 'neat-checkout' ),
					'theme'   => __( 'Theme: use your theme’s fonts and colors', 'neat-checkout' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'general',
			),
			array(
				'title' => __( 'Branding', 'neat-checkout' ),
				'type'  => 'title',
				'id'    => $p . 'branding',
			),
			array(
				'title'       => __( 'Logo URL', 'neat-checkout' ),
				'desc'        => __( 'Leave empty to use the site logo from your theme, or the site name.', 'neat-checkout' ),
				'id'          => $p . 'logo_url',
				'type'        => 'url',
				'default'     => $d['logo_url'],
				'placeholder' => 'https://',
				'css'         => 'min-width:350px;',
			),
			array(
				'title'             => __( 'Logo max width (px)', 'neat-checkout' ),
				'id'                => $p . 'logo_width',
				'type'              => 'number',
				'default'           => $d['logo_width'],
				'custom_attributes' => array(
					'min'  => 40,
					'max'  => 400,
					'step' => 1,
				),
			),
			array(
				'title'   => __( 'Logo position', 'neat-checkout' ),
				'id'      => $p . 'logo_position',
				'type'    => 'radio',
				'default' => $d['logo_position'],
				'options' => array(
					'center' => __( 'Center', 'neat-checkout' ),
					'left'   => __( 'Left', 'neat-checkout' ),
				),
			),
			array(
				'title'   => __( 'Cart icon in header', 'neat-checkout' ),
				'desc'    => __( 'Show a cart icon on the right of the header that links back to the cart page', 'neat-checkout' ),
				'id'      => $p . 'header_cart',
				'type'    => 'checkbox',
				'default' => $d['header_cart'],
			),
			array(
				'title'    => __( 'Accent color', 'neat-checkout' ),
				'desc'     => __( 'Links, focus rings and selected options.', 'neat-checkout' ),
				'id'       => $p . 'accent',
				'type'     => 'color',
				'default'  => $d['accent'],
				'css'      => 'width:6em;',
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Button color', 'neat-checkout' ),
				'id'      => $p . 'button_color',
				'type'    => 'color',
				'default' => $d['button_color'],
				'css'     => 'width:6em;',
			),
			array(
				'title'       => __( 'Pay button text', 'neat-checkout' ),
				'desc'        => __( 'Leave empty for “Pay now”.', 'neat-checkout' ),
				'id'          => $p . 'button_label',
				'type'        => 'text',
				'default'     => $d['button_label'],
				'placeholder' => __( 'Pay now', 'neat-checkout' ),
			),
			array(
				'title'   => __( 'Terms checkbox', 'neat-checkout' ),
				'desc'    => __( 'Only applies when a Terms and conditions page is set in WooCommerce › Settings › Advanced. Check the rules where you sell: some regions require customers to tick the box themselves.', 'neat-checkout' ),
				'id'      => $p . 'terms_checkbox',
				'type'    => 'radio',
				'default' => $d['terms_checkbox'],
				'options' => array(
					'hide' => __( 'Hide it: placing the order counts as accepting the terms', 'neat-checkout' ),
					'show' => __( 'Show it: customers must tick “I have read and agree…”', 'neat-checkout' ),
				),
			),
			array(
				'title'    => __( 'Shipping info popup', 'neat-checkout' ),
				'desc'     => __( 'Page shown when the customer clicks the ? next to Shipping in the order summary.', 'neat-checkout' ),
				'id'       => $p . 'shipping_info',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => $d['shipping_info'],
				'options'  => self::page_options(),
				'desc_tip' => false,
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'branding',
			),
		);
	}

	/**
	 * Choices for the shipping info popup.
	 *
	 * @return array<string, string>
	 */
	private static function page_options(): array {
		$options = array(
			'auto' => __( 'Automatic: a page called “Shipping” or “Shipping policy”', 'neat-checkout' ),
			'none' => __( 'Don’t show the popup', 'neat-checkout' ),
		);
		$pages   = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'post_title',
			)
		);
		foreach ( (array) $pages as $page ) {
			$options[ (string) $page->ID ] = $page->post_title ? $page->post_title : '#' . $page->ID;
		}
		return $options;
	}

	/**
	 * Fields section.
	 *
	 * @return array
	 */
	protected function get_settings_for_fields_section() {
		$d = Options::defaults();
		$p = Options::PREFIX;

		return array(
			array(
				'title' => __( 'Standard fields', 'neat-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'Show, hide or relabel the standard address fields. These settings apply to both the delivery and billing address and take priority over Customize › WooCommerce › Checkout. Email, country, street address, city, state and postcode are always shown because shipping and taxes depend on them.', 'neat-checkout' ),
				'id'    => $p . 'fields_core',
			),
			array(
				'id'   => $p . 'field_rules',
				'type' => 'neatco_field_rules',
			),
			array(
				'title'   => __( 'Order notes', 'neat-checkout' ),
				'desc'    => __( 'Show the order notes field', 'neat-checkout' ),
				'id'      => $p . 'order_notes',
				'type'    => 'checkbox',
				'default' => $d['order_notes'],
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'fields_core',
			),
			array(
				'title' => __( 'Custom fields and notices', 'neat-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'Add your own fields or text to the checkout. Answers are saved on the order and shown in the order screen, emails and the customer’s order page. For a dropdown, put one option per line. A notice shows its text (simple HTML allowed) and collects nothing.', 'neat-checkout' ),
				'id'    => $p . 'fields_custom',
			),
			array(
				'id'   => $p . 'custom_fields',
				'type' => 'neatco_custom_fields',
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'fields_custom',
			),
		);
	}

	/**
	 * Slide cart & icon section.
	 *
	 * @return array
	 */
	protected function get_settings_for_cart_section() {
		$d = Options::defaults();
		$p = Options::PREFIX;

		$menus = array( '' => __( '— Choose a menu location —', 'neat-checkout' ) ) + get_registered_nav_menus();

		return array(
			array(
				'title' => __( 'Slide cart', 'neat-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'A cart that slides in from the side when a product is added or the cart icon is clicked.', 'neat-checkout' ),
				'id'    => $p . 'drawer',
			),
			array(
				'title'   => __( 'Enable', 'neat-checkout' ),
				'desc'    => __( 'Use the slide cart', 'neat-checkout' ),
				'id'      => $p . 'drawer_enabled',
				'type'    => 'checkbox',
				'default' => $d['drawer_enabled'],
			),
			array(
				'title'   => __( 'Open after adding to cart', 'neat-checkout' ),
				'desc'    => __( 'Slide the cart open when a product is added', 'neat-checkout' ),
				'id'      => $p . 'drawer_open_on_add',
				'type'    => 'checkbox',
				'default' => $d['drawer_open_on_add'],
			),
			array(
				'title'       => __( 'Opens from', 'neat-checkout' ),
				'desc'        => __( 'CSS selector for the links or buttons that open the slide cart. Leave empty to use the Neat cart icon, the theme cart icon and any link to the cart page.', 'neat-checkout' ),
				'id'          => $p . 'drawer_selector',
				'type'        => 'text',
				'default'     => $d['drawer_selector'],
				'placeholder' => '.site-header-cart .cart-contents',
				'css'         => 'min-width:350px;',
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'drawer',
			),
			array(
				'title' => __( 'Cart icon', 'neat-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'A cart icon with a live item count. Add it to a menu, show it as a floating button, or place it anywhere with the [neat_cart_icon] shortcode.', 'neat-checkout' ),
				'id'    => $p . 'icon',
			),
			array(
				'title'   => __( 'Show the icon', 'neat-checkout' ),
				'id'      => $p . 'icon_placement',
				'type'    => 'radio',
				'default' => $d['icon_placement'],
				'options' => array(
					'none'     => __( 'Only where I use the [neat_cart_icon] shortcode', 'neat-checkout' ),
					'menu'     => __( 'At the end of a menu (choose below)', 'neat-checkout' ),
					'floating' => __( 'As a floating button in the bottom corner', 'neat-checkout' ),
				),
			),
			array(
				'title'   => __( 'Menu location', 'neat-checkout' ),
				'id'      => $p . 'icon_menu',
				'type'    => 'select',
				'default' => $d['icon_menu'],
				'options' => $menus,
			),
			array(
				'title'   => __( 'Icon', 'neat-checkout' ),
				'id'      => $p . 'icon_style',
				'type'    => 'neatco_icon_picker',
				'default' => $d['icon_style'],
			),
			array(
				'title'   => __( 'Display', 'neat-checkout' ),
				'id'      => $p . 'icon_display',
				'type'    => 'radio',
				'default' => $d['icon_display'],
				'options' => array(
					'icon'        => __( 'Icon only', 'neat-checkout' ),
					'count'       => __( 'Icon with item count badge', 'neat-checkout' ),
					'count_total' => __( 'Icon with count badge and cart total', 'neat-checkout' ),
					'total'       => __( 'Icon with cart total', 'neat-checkout' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'icon',
			),
			array(
				'title' => __( 'Free shipping bar', 'neat-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'Shows how much more the customer needs to spend for free shipping, in the slide cart and the checkout summary.', 'neat-checkout' ),
				'id'    => $p . 'fs',
			),
			array(
				'title'   => __( 'Free shipping from', 'neat-checkout' ),
				'id'      => $p . 'fs_mode',
				'type'    => 'radio',
				'default' => $d['fs_mode'],
				'options' => array(
					'auto'   => __( 'Automatic: the minimum order amount of the Free shipping method in the customer’s shipping zone', 'neat-checkout' ),
					'custom' => __( 'Custom amount (set below)', 'neat-checkout' ),
					'off'    => __( 'Off: do not show the bar', 'neat-checkout' ),
				),
			),
			array(
				'title'   => __( 'Custom amount', 'neat-checkout' ),
				'id'      => $p . 'fs_amount',
				'type'    => 'text',
				'class'   => 'wc_input_price',
				'default' => $d['fs_amount'],
				'css'     => 'width:8em;',
			),
			array(
				'title'       => __( 'Message while below', 'neat-checkout' ),
				'desc'        => __( '{amount} is replaced by the amount still needed.', 'neat-checkout' ),
				'id'          => $p . 'fs_msg_progress',
				'type'        => 'text',
				'default'     => $d['fs_msg_progress'],
				'placeholder' => __( 'You’re {amount} away from free shipping', 'neat-checkout' ),
				'css'         => 'min-width:350px;',
			),
			array(
				'title'       => __( 'Message when reached', 'neat-checkout' ),
				'id'          => $p . 'fs_msg_done',
				'type'        => 'text',
				'default'     => $d['fs_msg_done'],
				'placeholder' => __( 'You’ve got free shipping!', 'neat-checkout' ),
				'css'         => 'min-width:350px;',
			),
			array(
				'title'   => __( 'Show on checkout', 'neat-checkout' ),
				'desc'    => __( 'Also show the bar in the checkout order summary', 'neat-checkout' ),
				'id'      => $p . 'fs_in_checkout',
				'type'    => 'checkbox',
				'default' => $d['fs_in_checkout'],
			),
			array(
				'title'   => __( 'Select free shipping', 'neat-checkout' ),
				'desc'    => __( 'Switch to the Free shipping method automatically when the cart qualifies', 'neat-checkout' ),
				'id'      => $p . 'fs_auto_select',
				'type'    => 'checkbox',
				'default' => $d['fs_auto_select'],
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'fs',
			),
		);
	}
}
