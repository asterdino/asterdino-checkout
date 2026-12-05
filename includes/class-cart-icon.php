<?php
/**
 * Cart icon with live count / total.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the cart icon (shortcode, menu item or floating button). The count and
 * total are refreshed through WooCommerce cart fragments.
 */
final class Cart_Icon {

	/**
	 * Built-in icons. "stroke" icons are outlined, "fill" icons are solid; both use
	 * currentColor so they follow the link or accent color. Elements may override
	 * fill/stroke themselves (e.g. a solid bag with an outlined handle).
	 */
	private const ICONS = array(
		'bag'          => array(
			'viewbox' => '0 0 70 90.7',
			'mode'    => 'fill',
			'inner'   => '<path d="M35,0c-9.9,0-18,8.2-18,18.2v7.5H3c-1.7,0-3,1.3-3,3v47c0,8.3,6.7,15,15,15h40c8.3,0,15-6.7,15-15V28.7c0-1.7-1.3-3-3-3h-14v-7.5C53,8.2,44.9,0,35,0ZM23,18.2c0-6.7,5.4-12.2,12-12.2s12,5.5,12,12.2v7.5h-24v-7.5ZM64,31.8v44c0,5-4,9-9,9H15c-5,0-9-4-9-9V31.8h11v5.2c0,1.7,1.3,3,3,3s3-1.3,3-3v-5.2h24v5.2c0,1.7,1.3,3,3,3s3-1.3,3-3v-5.2h11Z"/>',
		),
		'bag-solid'    => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'fill',
			'inner'   => '<path d="M4.6 8.4A1.4 1.4 0 0 1 6 7h12a1.4 1.4 0 0 1 1.4 1.4l-.7 11.1A2.7 2.7 0 0 1 16 22H8a2.7 2.7 0 0 1-2.7-2.5L4.6 8.4Z"/><path d="M8.6 9.5V6.4a3.4 3.4 0 0 1 6.8 0v3.1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
		),
		'tote'         => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'stroke',
			'inner'   => '<path d="M4.5 9h15v11.5h-15Z"/><path d="M8.5 9V7a3.5 3.5 0 0 1 7 0v2"/>',
		),
		'tote-solid'   => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'fill',
			'inner'   => '<path d="M4 9.5A1.5 1.5 0 0 1 5.5 8h13A1.5 1.5 0 0 1 20 9.5v10a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 19.5Z"/><path d="M8.5 9.5V7a3.5 3.5 0 0 1 7 0v2.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
		),
		'cart'         => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'stroke',
			'inner'   => '<path d="M3 4h2.2l2.3 11h10.3L20 8H6.3"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="16.5" cy="19.5" r="1.4"/>',
		),
		'cart-solid'   => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'fill',
			'inner'   => '<path d="M6.2 6h14.5a.9.9 0 0 1 .9 1.1l-1.5 7.2a1.5 1.5 0 0 1-1.5 1.2H8.1Z"/><path d="M2.8 3.5h2.3l2.6 13h10.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9.5" cy="20" r="1.7"/><circle cx="17" cy="20" r="1.7"/>',
		),
		'basket'       => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'stroke',
			'inner'   => '<path d="M3 10h18l-2 10H5L3 10Z"/><path d="m8 10 4-6 4 6"/><path d="M9 14v3M15 14v3M12 14v3"/>',
		),
		'basket-solid' => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'fill',
			'inner'   => '<path d="M2.5 9.5h19l-2.1 10.3a2 2 0 0 1-2 1.7H6.6a2 2 0 0 1-2-1.7Z"/><path d="m7.5 9.5 4.5-6 4.5 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
		),
		'box'          => array(
			'viewbox' => '0 0 24 24',
			'mode'    => 'stroke',
			'inner'   => '<path d="m3.5 7.5 8.5-4 8.5 4-8.5 4-8.5-4Z"/><path d="M3.5 7.5v9l8.5 4 8.5-4v-9"/><path d="M12 11.5v9"/>',
		),
	);

	/**
	 * Option holding an uploaded icon: array{type: "svg"|"image", svg?: string, id?: int}.
	 */
	public const CUSTOM_OPTION = 'asterdino_checkout_icon_custom';

	/**
	 * Display modes.
	 */
	public const DISPLAYS = array( 'icon', 'count', 'count_total', 'total' );

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_shortcode( 'asterdino_cart_icon', array( __CLASS__, 'shortcode' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
		add_filter( 'wp_nav_menu_items', array( __CLASS__, 'menu_item' ), 20, 2 );
		add_action( 'wp_footer', array( __CLASS__, 'floating' ), 6 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 20 );
	}

	/**
	 * Icon names, for the settings picker.
	 *
	 * @return string[]
	 */
	public static function names(): array {
		$names = array_keys( self::ICONS );
		if ( self::custom() ) {
			$names[] = 'custom';
		}
		return $names;
	}

	/**
	 * Uploaded icon, or null.
	 *
	 * @return array|null
	 */
	public static function custom(): ?array {
		$custom = get_option( self::CUSTOM_OPTION );
		if ( ! is_array( $custom ) ) {
			return null;
		}
		if ( 'svg' === ( $custom['type'] ?? '' ) && ! empty( $custom['svg'] ) ) {
			return $custom;
		}
		if ( 'image' === ( $custom['type'] ?? '' ) && ! empty( $custom['id'] ) && wp_get_attachment_url( (int) $custom['id'] ) ) {
			return $custom;
		}
		return null;
	}

	/**
	 * Icon markup (SVG, or an image for an uploaded PNG/WebP).
	 *
	 * @param string $name Icon name.
	 */
	public static function svg( string $name ): string {
		if ( 'custom' === $name ) {
			$custom = self::custom();
			if ( $custom && 'svg' === $custom['type'] ) {
				// Stored already sanitized; filtered again at output.
				return wp_kses( (string) $custom['svg'], self::svg_kses() );
			}
			if ( $custom ) {
				return '<img class="adc-cart-svg adc-cart-img" src="' . esc_url( (string) wp_get_attachment_url( (int) $custom['id'] ) ) . '" alt="" width="24" height="24">';
			}
			$name = 'bag';
		}

		$icon = self::ICONS[ $name ] ?? self::ICONS['bag'];
		$look = 'fill' === $icon['mode']
			? 'fill="currentColor"'
			: 'fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"';

		return wp_kses(
			'<svg class="adc-cart-svg" width="24" height="24" viewBox="' . esc_attr( $icon['viewbox'] ) . '" ' . $look . ' aria-hidden="true" focusable="false">' . $icon['inner'] . '</svg>',
			self::svg_kses()
		);
	}

	/**
	 * Attributes allowed on SVG shapes, for output and for sanitizing uploads.
	 *
	 * @return array<string, bool>
	 */
	private static function shape_attrs(): array {
		$attrs = array();
		foreach ( array( 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'transform', 'opacity', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-opacity', 'stroke-miterlimit' ) as $attr ) {
			$attrs[ $attr ] = true;
		}
		return $attrs;
	}

	/**
	 * Allowed SVG elements (no scripts, styles, links or foreign content).
	 *
	 * @return array
	 */
	public static function svg_kses(): array {
		$shape = self::shape_attrs();
		return array(
			'svg'      => array(
				'class'           => true,
				'width'           => true,
				'height'          => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
			),
			'g'        => $shape,
			'path'     => $shape,
			'circle'   => $shape,
			'ellipse'  => $shape,
			'rect'     => $shape,
			'line'     => $shape,
			'polyline' => $shape,
			'polygon'  => $shape,
		);
	}

	/**
	 * Allowed tags for the icon link and its contents.
	 *
	 * @return array
	 */
	public static function kses(): array {
		return array_merge(
			self::svg_kses(),
			array(
				'a'    => array(
					'href'          => true,
					'class'         => true,
					'data-adc-cart' => true,
				),
				'span' => array( 'class' => true ),
				'img'  => array(
					'class'  => true,
					'src'    => true,
					'alt'    => true,
					'width'  => true,
					'height' => true,
				),
				'bdi'  => array(),
			)
		);
	}

	/**
	 * Clean an uploaded SVG: keep only basic shapes, drop scripts, styles, links,
	 * event handlers and embedded content, and recolor it to currentColor so it
	 * follows the theme like the built-in icons. Returns '' when it is not usable.
	 *
	 * @param string $raw SVG file contents.
	 */
	public static function sanitize_svg( string $raw ): string {
		if ( strlen( $raw ) > 100 * KB_IN_BYTES || ! preg_match( '/<svg[\s>]/i', $raw ) ) {
			return '';
		}

		// Drop XML prolog, doctype, comments and CDATA before filtering.
		$raw = preg_replace( '/<\?xml.*?\?>|<!DOCTYPE[^>]*>|<!--.*?-->|<!\[CDATA\[.*?\]\]>/is', '', $raw );
		// Remove whole blocks whose content must never be kept.
		$raw = preg_replace( '#<(script|style|foreignObject|title|desc|metadata|defs)\b.*?</\1>#is', '', (string) $raw );

		if ( ! preg_match( '/<svg\b([^>]*)>(.*)<\/svg>/is', (string) $raw, $parts ) ) {
			return '';
		}

		// Size: viewBox, or width/height as a fallback.
		$viewbox = '';
		if ( preg_match( '/viewBox\s*=\s*["\']\s*([-\d.\s,eE]+)\s*["\']/i', $parts[1], $m ) ) {
			$viewbox = trim( preg_replace( '/[\s,]+/', ' ', $m[1] ) );
		} elseif ( preg_match( '/\bwidth\s*=\s*["\']([\d.]+)/i', $parts[1], $w ) && preg_match( '/\bheight\s*=\s*["\']([\d.]+)/i', $parts[1], $h ) ) {
			$viewbox = '0 0 ' . $w[1] . ' ' . $h[1];
		}
		if ( 4 !== count( explode( ' ', $viewbox ) ) ) {
			return '';
		}

		$inner = wp_kses( $parts[2], self::svg_kses() );
		// Recolor: any explicit color becomes currentColor; "none" stays.
		$inner = preg_replace( '/\b(fill|stroke)="(?!none")[^"]*"/i', '$1="currentColor"', $inner );
		if ( '' === trim( wp_strip_all_tags( $inner, true ) ) && ! preg_match( '/<(path|circle|ellipse|rect|line|polyline|polygon)\b/i', $inner ) ) {
			return '';
		}

		$svg = '<svg class="adc-cart-svg" width="24" height="24" viewBox="' . esc_attr( $viewbox ) . '" fill="currentColor" aria-hidden="true" focusable="false">' . $inner . '</svg>';
		return wp_kses( $svg, self::svg_kses() );
	}

	/**
	 * Register styles; they are enqueued only where the icon is printed.
	 */
	public static function register_assets(): void {
		wp_register_style( 'adc-cart-icon', ASTERDINO_CHECKOUT_URL . 'assets/css/cart-icon.css', array(), Checkout::asset_version( 'assets/css/cart-icon.css' ) );
		wp_add_inline_style( 'adc-cart-icon', Style::inline_css( '.adc-cart-icon' ) );
		if ( 'none' !== Options::get( 'icon_placement' ) ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueue the icon style and the fragments script that keeps the count live.
	 */
	private static function enqueue(): void {
		static $done = false;
		wp_enqueue_style( 'adc-cart-icon' );
		if ( $done || ! wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
			return;
		}
		$done = true;
		wp_enqueue_script( 'wc-cart-fragments' );
		// Block themes add to cart through the Store API, which classic fragments do
		// not hear about. Refresh the count when the block events fire.
		wp_add_inline_script(
			'wc-cart-fragments',
			"(function(){var r=function(e){if(e&&e.detail&&e.detail.asterdino_checkout){return;}if(window.jQuery){jQuery(document.body).trigger('wc_fragment_refresh');}};document.body.addEventListener('wc-blocks_added_to_cart',r);document.body.addEventListener('wc-blocks_removed_from_cart',r);})();"
		);
	}

	/**
	 * Icon markup.
	 *
	 * @param string $icon    Icon name.
	 * @param string $display Display mode.
	 */
	public static function html( string $icon = '', string $display = '' ): string {
		$icon    = in_array( $icon, self::names(), true ) ? $icon : (string) Options::get( 'icon_style' );
		$display = in_array( $display, self::DISPLAYS, true ) ? $display : (string) Options::get( 'icon_display' );

		self::enqueue();

		return '<a href="' . esc_url( wc_get_cart_url() ) . '" class="adc-cart-icon adc-cart-icon--' . esc_attr( $display ) . '" data-adc-cart>'
			// The badge is positioned against the icon, so link padding from themes cannot move it.
			. '<span class="adc-cart-glyph">' . self::svg( $icon ) . self::count_html() . '</span>'
			. '<span class="adc-cart-sr">' . esc_html__( 'Cart', 'asterdino-checkout' ) . '</span>'
			. self::total_html()
			. '</a>';
	}

	/**
	 * Count badge.
	 */
	private static function count_html(): string {
		$count = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		return '<span class="adc-cart-count' . ( $count ? '' : ' is-empty' ) . '">' . esc_html( (string) $count ) . '</span>';
	}

	/**
	 * Cart total (subtotal, as shown in the cart).
	 */
	private static function total_html(): string {
		$total = WC()->cart ? WC()->cart->get_cart_subtotal() : '';
		return '<span class="adc-cart-total">' . wp_kses_post( $total ) . '</span>';
	}

	/**
	 * [asterdino_cart_icon icon="bag" display="count"]
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'icon'    => '',
				'display' => '',
			),
			$atts,
			'asterdino_cart_icon'
		);
		return wp_kses( self::html( sanitize_key( (string) $atts['icon'] ), sanitize_key( (string) $atts['display'] ) ), self::kses() );
	}

	/**
	 * Refresh count and total everywhere an icon is shown.
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['.adc-cart-count'] = self::count_html();
		$fragments['.adc-cart-total'] = self::total_html();
		return $fragments;
	}

	/**
	 * Append the icon to the chosen menu location.
	 *
	 * @param string    $items Menu HTML.
	 * @param \stdClass $args  Menu args.
	 * @return string
	 */
	public static function menu_item( $items, $args ) {
		$location = (string) Options::get( 'icon_menu' );
		if ( 'menu' !== Options::get( 'icon_placement' ) || '' === $location || empty( $args->theme_location ) || $args->theme_location !== $location ) {
			return $items;
		}
		return $items . '<li class="menu-item adc-cart-menu-item">' . wp_kses( self::html(), self::kses() ) . '</li>';
	}

	/**
	 * Floating button.
	 */
	public static function floating(): void {
		if ( 'floating' !== Options::get( 'icon_placement' ) || is_cart() || is_checkout() ) {
			return;
		}
		echo '<div class="adc-cart-float">' . wp_kses( self::html(), self::kses() ) . '</div>';
	}
}
