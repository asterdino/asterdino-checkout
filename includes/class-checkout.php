<?php
/**
 * Takes over the checkout page and wires it to WooCommerce's classic checkout engine.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout page controller.
 *
 * Only public WooCommerce hooks and functions are used. No WooCommerce template is
 * copied or overridden, and WooCommerce's own checkout.js still handles validation,
 * AJAX updates, order submission and payment gateways.
 */
final class Checkout {

	/**
	 * Cached result of is_ours() for AJAX requests.
	 *
	 * @var bool|null
	 */
	private static ?bool $ajax_ours = null;

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_action( 'template_redirect', array( __CLASS__, 'adjust_core_hooks' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_assets' ), 9999 );
		add_action( 'wp_print_styles', array( __CLASS__, 'dequeue_assets' ), 1 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'dequeue_assets' ), 1 );

		add_filter( 'woocommerce_update_order_review_fragments', array( __CLASS__, 'fragments' ) );
		add_filter( 'woocommerce_checkout_posted_data', array( __CLASS__, 'posted_data' ) );
		add_filter( 'woocommerce_order_button_text', array( __CLASS__, 'button_text' ), 20 );
		add_filter( 'woocommerce_enable_order_notes_field', array( __CLASS__, 'order_notes' ) );
		add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', array( __CLASS__, 'terms_checkbox_text' ) );
		add_filter( 'woocommerce_default_address_fields', array( __CLASS__, 'country_first' ), 1100 );
		add_filter( 'wc_get_template', array( __CLASS__, 'block_core_address_forms' ), 1000, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Whether the current front-end request is the checkout page we render.
	 */
	public static function is_page(): bool {
		if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return false;
		}
		// Only the store's real checkout page: funnel builders (CartFlows, FunnelKit…)
		// mark their own pages as checkout pages and must keep their own design.
		$page_id = wc_get_page_id( 'checkout' );
		if ( $page_id <= 0 || ! is_page( $page_id ) ) {
			return false;
		}
		if ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return false;
		}
		return (bool) apply_filters( 'asterdino_checkout_enabled_for_request', true );
	}

	/**
	 * Whether the current request (page view or checkout AJAX) comes from our page.
	 */
	public static function is_ours(): bool {
		if ( ! wp_doing_ajax() ) {
			return self::is_page() || Plugin::posted_flag( 'asterdino_checkout' );
		}

		if ( null === self::$ajax_ours ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Read-only flag; WooCommerce verifies its own nonces.
			$ours = Plugin::posted_flag( 'asterdino_checkout' );
			if ( ! $ours && isset( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ) {
				// Only our hidden flag is read; sanitizing may drop encoded characters elsewhere, which is fine.
				parse_str( sanitize_text_field( wp_unslash( $_POST['post_data'] ) ), $posted );
				$ours = ! empty( $posted['asterdino_checkout'] ) && '1' === sanitize_text_field( (string) $posted['asterdino_checkout'] );
			}
			// phpcs:enable
			self::$ajax_ours = $ours;
		}
		return self::$ajax_ours;
	}

	/**
	 * Use our standalone template on the checkout page.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::is_page() || ! WC()->cart || WC()->cart->is_empty() ) {
			return $template;
		}
		return ASTERDINO_CHECKOUT_DIR . 'templates/checkout.php';
	}

	/**
	 * Remove core output we replace with our own markup.
	 */
	public static function adjust_core_hooks(): void {
		if ( ! self::is_page() ) {
			return;
		}
		// Login and coupon are shown in our own places.
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
		// The order summary lives in the side column and payment is rendered by us.
		remove_action( 'woocommerce_checkout_order_review', 'woocommerce_order_review', 10 );
		remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
		// We render the address forms ourselves, but still fire these hooks so
		// anything other plugins attach to them shows up.
		$checkout = WC()->checkout();
		remove_action( 'woocommerce_checkout_billing', array( $checkout, 'checkout_form_billing' ) );
		remove_action( 'woocommerce_checkout_shipping', array( $checkout, 'checkout_form_shipping' ) );
	}

	/**
	 * Data shared by the templates.
	 *
	 * @return array
	 */
	public static function context(): array {
		$cart         = WC()->cart;
		$ship_methods = $cart->needs_shipping();

		$steps = array( 'information' => __( 'Information', 'asterdino-checkout' ) );
		if ( $ship_methods ) {
			$steps['shipping'] = __( 'Shipping', 'asterdino-checkout' );
		}
		$steps['payment'] = __( 'Payment', 'asterdino-checkout' );

		return array(
			'checkout'     => WC()->checkout(),
			'layout'       => Options::layout(),
			'multi'        => 'multi_step' === Options::layout(),
			'ship_address' => $cart->needs_shipping_address(),
			'ship_methods' => $ship_methods,
			'steps'        => $steps,
		);
	}

	/**
	 * Enqueue our assets and the WooCommerce scripts the classic checkout needs.
	 */
	public static function assets(): void {
		if ( ! self::is_page() || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		wp_enqueue_style( 'asterdino-checkout', ASTERDINO_CHECKOUT_URL . 'assets/css/checkout.css', array(), self::asset_version( 'assets/css/checkout.css' ) );
		wp_add_inline_style( 'asterdino-checkout', Style::inline_css() );

		foreach ( array( 'wc-checkout', 'wc-country-select', 'wc-address-i18n' ) as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_enqueue_script( $handle );
			}
		}

		wp_enqueue_script( 'asterdino-checkout', ASTERDINO_CHECKOUT_URL . 'assets/js/checkout.js', array( 'jquery', 'wc-checkout' ), self::asset_version( 'assets/js/checkout.js' ), true );

		$ctx = self::context();
		wp_localize_script(
			'asterdino-checkout',
			'asterdinoCheckout',
			array(
				'steps'       => array_keys( $ctx['steps'] ),
				'shipAddress' => $ctx['ship_address'],
				'textFromBody' => Style::text_from_body(),
				'loginTitle'   => __( 'Log in to your account', 'asterdino-checkout' ),
				'loginClose'   => __( 'Close login', 'asterdino-checkout' ),
				'loginGuest'   => __( 'Continue as guest', 'asterdino-checkout' ),
				'guestAllowed' => ! WC()->checkout()->is_registration_required(),
				'nativeSelects' => (bool) apply_filters( 'asterdino_checkout_native_selects', true ),
			)
		);
	}

	/**
	 * Asset version: plugin version plus file time, so edited files are never served stale.
	 *
	 * @param string $path Path relative to the plugin folder.
	 */
	public static function asset_version( string $path ): string {
		$time = @filemtime( ASTERDINO_CHECKOUT_DIR . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Missing file just means no suffix.
		return $time ? ASTERDINO_CHECKOUT_VERSION . '.' . $time : ASTERDINO_CHECKOUT_VERSION;
	}

	/**
	 * Remove theme and WooCommerce front-end styles we replace. Runs several times
	 * so late-enqueued assets are caught too.
	 */
	public static function dequeue_assets(): void {
		if ( ! self::is_page() ) {
			return;
		}

		$builtin    = 'builtin' === Options::style();
		$theme_uris = array_unique( array( get_template_directory_uri(), get_stylesheet_directory_uri() ) );

		// Some themes (Porto, for one) write their compiled CSS to uploads/<theme>_styles/.
		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['baseurl'] ) ) {
			foreach ( array_unique( array( get_template(), get_stylesheet() ) ) as $slug ) {
				$theme_uris[] = trailingslashit( $uploads['baseurl'] ) . $slug . '_';
				$theme_uris[] = trailingslashit( $uploads['baseurl'] ) . $slug . '/';
			}
		}

		// Native selects (country/state) look cleaner and are lighter than select2.
		if ( apply_filters( 'asterdino_checkout_native_selects', true ) ) {
			wp_dequeue_script( 'selectWoo' );
			wp_dequeue_style( 'select2' );
		}

		$styles = wp_styles();
		foreach ( (array) $styles->queue as $handle ) {
			$src    = isset( $styles->registered[ $handle ] ) ? (string) $styles->registered[ $handle ]->src : '';
			$remove = in_array( $handle, array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-blocktheme' ), true );

			if ( ! $remove && $builtin ) {
				$remove = in_array( $handle, array( 'global-styles', 'classic-theme-styles', 'wp-block-library', 'wp-block-library-theme', 'core-block-supports' ), true )
					|| self::is_theme_src( $src, $theme_uris )
					|| str_contains( $src, 'fonts.googleapis.com' );
			}

			if ( apply_filters( 'asterdino_checkout_dequeue_asset', $remove, $handle, 'style' ) ) {
				wp_dequeue_style( $handle );
			}
		}

		// Theme scripts expect theme markup (menus, headers) that is not on this page.
		$scripts = wp_scripts();
		foreach ( (array) $scripts->queue as $handle ) {
			$src    = isset( $scripts->registered[ $handle ] ) ? (string) $scripts->registered[ $handle ]->src : '';
			$remove = self::is_theme_src( $src, $theme_uris );
			if ( apply_filters( 'asterdino_checkout_dequeue_asset', $remove, $handle, 'script' ) ) {
				wp_dequeue_script( $handle );
			}
		}

		if ( doing_action( 'wp_print_footer_scripts' ) ) {
			self::dequeue_unconfigured_elementor();
		}
	}

	/**
	 * Elementor's frontend.js needs a config that Elementor prints only when it
	 * renders Elementor content, which this page never does. When another plugin
	 * pulls the file in as a dependency, the script throws on load, so drop it and
	 * whatever depends on it. Runs at footer time, after Elementor would have
	 * added the config.
	 */
	private static function dequeue_unconfigured_elementor(): void {
		$scripts = wp_scripts();
		if ( ! isset( $scripts->registered['elementor-frontend'] ) || $scripts->get_data( 'elementor-frontend', 'before' ) ) {
			return;
		}
		foreach ( (array) $scripts->queue as $handle ) {
			$remove = 'elementor-frontend' === $handle || self::depends_on( $scripts, $handle, 'elementor-frontend' );
			if ( $remove && apply_filters( 'asterdino_checkout_dequeue_asset', true, $handle, 'script' ) ) {
				wp_dequeue_script( $handle );
			}
		}
	}

	/**
	 * Whether a registered script depends on another, directly or indirectly.
	 *
	 * @param \WP_Scripts $scripts Script registry.
	 * @param string      $handle  Script to check.
	 * @param string      $target  Dependency to look for.
	 * @param array       $seen    Handles already visited.
	 */
	private static function depends_on( \WP_Scripts $scripts, string $handle, string $target, array &$seen = array() ): bool {
		if ( isset( $seen[ $handle ] ) || ! isset( $scripts->registered[ $handle ] ) ) {
			return false;
		}
		$seen[ $handle ] = true;
		foreach ( (array) $scripts->registered[ $handle ]->deps as $dep ) {
			if ( $dep === $target || self::depends_on( $scripts, $dep, $target, $seen ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether an asset URL belongs to the active theme.
	 *
	 * @param string   $src  Asset URL.
	 * @param string[] $uris Theme URLs.
	 */
	private static function is_theme_src( string $src, array $uris ): bool {
		if ( '' === $src ) {
			return false;
		}
		foreach ( $uris as $uri ) {
			if ( '' !== $uri && str_starts_with( $src, $uri ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Add our fragments to the order review AJAX response.
	 *
	 * @param array $fragments Fragments keyed by CSS selector.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		if ( ! self::is_ours() ) {
			return $fragments;
		}
		$fragments['.adc-summary-items']    = self::capture( 'summary-items' );
		$fragments['.adc-summary-totals']   = self::capture( 'summary-totals' );
		$fragments['.adc-shipping-methods'] = self::capture( 'shipping-methods' );
		$fragments['.adc-toggle-total']     = '<span class="adc-toggle-total">' . wp_kses_post( WC()->cart->get_total() ) . '</span>';
		$fragments['.adc-fsb-wrap']         = self::capture( 'checkout-fsb' );
		return $fragments;
	}

	/**
	 * Copy the shipping address into billing when "Same as shipping address" is chosen.
	 * Runs before WooCommerce validates the posted data.
	 *
	 * @param array $data Posted checkout data.
	 * @return array
	 */
	public static function posted_data( $data ) {
		// Terms hidden: mark them accepted, so plugins reading $data['terms'] see a yes.
		if ( Plugin::posted_flag( 'asterdino_checkout' ) && self::hide_terms() && wc_terms_and_conditions_page_id() ) {
			$data['terms'] = 1;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce before this filter runs.
		if ( ! Plugin::posted_flag( 'asterdino_checkout' ) || ! WC()->cart || ! WC()->cart->needs_shipping_address() ) {
			return $data;
		}
		$same = ! isset( $_POST['asterdino_checkout_billing_same'] ) || '0' !== sanitize_text_field( wp_unslash( $_POST['asterdino_checkout_billing_same'] ) );
		// phpcs:enable
		if ( ! $same ) {
			return $data;
		}

		foreach ( $data as $key => $value ) {
			if ( str_starts_with( (string) $key, 'shipping_' ) ) {
				$billing_key = 'billing_' . substr( $key, 9 );
				if ( array_key_exists( $billing_key, $data ) ) {
					$data[ $billing_key ] = $value;
				}
			}
		}
		return $data;
	}

	/**
	 * Place order button text.
	 *
	 * @param string $text Button text.
	 * @return string
	 */
	public static function button_text( $text ) {
		if ( ! self::is_ours() ) {
			return $text;
		}
		$custom = trim( (string) Options::get( 'button_label' ) );
		if ( '' !== $custom ) {
			return sanitize_text_field( $custom );
		}
		return ( WC()->cart && WC()->cart->needs_payment() ) ? __( 'Pay now', 'asterdino-checkout' ) : __( 'Complete order', 'asterdino-checkout' );
	}

	/**
	 * Hide only the terms checkbox. With an empty checkbox text WooCommerce neither
	 * prints nor requires the checkbox, while the privacy text and the
	 * woocommerce_checkout_*_terms_and_conditions hooks other plugins use still run.
	 * posted_data() records the acceptance.
	 *
	 * @param string $text Checkbox text.
	 * @return string
	 */
	public static function terms_checkbox_text( $text ) {
		return self::hide_terms() ? '' : $text;
	}

	/**
	 * Whether the terms checkbox is hidden (and accepted automatically) here.
	 */
	private static function hide_terms(): bool {
		return 'show' !== Options::get( 'terms_checkbox' ) && self::is_ours();
	}

	/**
	 * Never print WooCommerce's classic billing/shipping form templates on our
	 * checkout, whichever hook or plugin tries to (some plugins move the shipping
	 * form onto woocommerce_checkout_billing). Asterdino Checkout renders these fields
	 * itself; a second copy would duplicate inputs such as shipping_city, and the
	 * hidden copy's values would win when the order is posted.
	 *
	 * Also uses WooCommerce's core payment, terms and login templates in place of
	 * theme overrides, since our CSS styles the core markup.
	 *
	 * @param string $template      Located template path.
	 * @param string $template_name Template name, e.g. checkout/form-shipping.php.
	 * @return string
	 */
	public static function block_core_address_forms( $template, $template_name ) {
		if ( in_array( $template_name, array( 'checkout/form-billing.php', 'checkout/form-shipping.php' ), true ) && self::is_page() ) {
			return ASTERDINO_CHECKOUT_DIR . 'templates/empty.php';
		}

		/*
		 * Our layout styles WooCommerce's own markup for these parts. Themes such as
		 * Porto override them with extra headings, utility classes and their own
		 * free-shipping bar, which breaks the layout, so use the core files here.
		 */
		$core_parts = (array) apply_filters(
			'asterdino_checkout_core_templates',
			array( 'checkout/payment.php', 'checkout/payment-method.php', 'checkout/terms.php', 'global/form-login.php' )
		);
		if ( in_array( $template_name, $core_parts, true ) && self::is_ours() ) {
			$core = WC()->plugin_path() . '/templates/' . $template_name;
			if ( is_readable( $core ) ) {
				return $core;
			}
		}
		return $template;
	}

	/**
	 * Put Country / Region first in our address forms, like hosted checkouts do.
	 * Done through the field priority, so the tab order and WooCommerce's address
	 * script (which sorts fields by priority) agree with what is shown.
	 *
	 * @param array $fields Default address fields.
	 * @return array
	 */
	public static function country_first( $fields ) {
		if ( isset( $fields['country'] ) && self::is_ours() ) {
			$fields['country']['priority'] = 5;
		}
		return $fields;
	}

	/**
	 * Show or hide the order notes field.
	 *
	 * @param bool $enabled Current state.
	 * @return bool
	 */
	public static function order_notes( $enabled ) {
		return 'yes' === Options::get( 'order_notes' ) ? (bool) $enabled : false;
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( self::is_page() ) {
			$classes[] = 'asterdino-checkout-page';
			$classes[] = 'adc-style-' . Options::style();
		}
		return $classes;
	}

	/**
	 * Price HTML for a shipping rate (tax display follows the store settings).
	 *
	 * @param \WC_Shipping_Rate $rate Rate.
	 */
	public static function rate_price( $rate ): string {
		$cost = (float) $rate->get_cost();
		$tax  = (float) $rate->get_shipping_tax();

		if ( $cost <= 0 ) {
			return '<span class="adc-free">' . esc_html__( 'Free', 'asterdino-checkout' ) . '</span>';
		}

		if ( WC()->cart->display_prices_including_tax() ) {
			$html = wc_price( $cost + $tax );
			if ( $tax > 0 && ! wc_prices_include_tax() ) {
				$html .= ' <small class="tax_label">' . esc_html( WC()->countries->inc_tax_or_vat() ) . '</small>';
			}
		} else {
			$html = wc_price( $cost );
			if ( $tax > 0 && wc_prices_include_tax() ) {
				$html .= ' <small class="tax_label">' . esc_html( WC()->countries->ex_tax_or_vat() ) . '</small>';
			}
		}
		return $html;
	}

	/**
	 * Page shown in the shipping info popup, or null when the popup is off or no
	 * matching page exists.
	 */
	public static function shipping_info_page(): ?\WP_Post {
		static $page = false;
		if ( false !== $page ) {
			return $page;
		}
		$page    = null;
		$setting = (string) Options::get( 'shipping_info' );

		if ( 'none' === $setting ) {
			return $page;
		}
		if ( ctype_digit( $setting ) ) {
			$post = get_post( (int) $setting );
		} else {
			$post = null;
			foreach ( array( 'shipping', 'shipping-policy', 'shipping-information', 'shipping-info', 'delivery', 'delivery-information', 'shipping-and-delivery' ) as $slug ) {
				$post = get_page_by_path( $slug );
				if ( $post ) {
					break;
				}
			}
		}
		if ( $post instanceof \WP_Post && 'page' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password ) {
			$page = $post;
		}
		return $page;
	}

	/**
	 * Logo markup.
	 */
	public static function logo_html(): string {
		$name = get_bloginfo( 'name' );
		$url  = trim( (string) Options::get( 'logo_url' ) );

		if ( '' !== $url ) {
			return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $name ) . '">';
		}

		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$img = wp_get_attachment_image( $logo_id, 'medium', false, array( 'alt' => $name ) );
			if ( $img ) {
				return $img;
			}
		}

		return '<span class="adc-logo-text">' . esc_html( $name ) . '</span>';
	}

	/**
	 * Include a template part. Variables in $args are available as $args inside the part.
	 *
	 * @param string $name Part name.
	 * @param array  $args Data.
	 */
	public static function part( string $name, array $args = array() ): void {
		$file = ASTERDINO_CHECKOUT_DIR . 'templates/parts/' . sanitize_file_name( $name ) . '.php';
		if ( is_readable( $file ) ) {
			include $file;
		}
	}

	/**
	 * Render a template part to a string.
	 *
	 * @param string $name Part name.
	 * @param array  $args Data.
	 */
	public static function capture( string $name, array $args = array() ): string {
		ob_start();
		self::part( $name, $args );
		return (string) ob_get_clean();
	}
}
