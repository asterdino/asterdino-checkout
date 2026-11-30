<?php
/**
 * Design tokens (CSS custom properties).
 *
 * @package NeatCheckout
 */

namespace NeatCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the inline CSS variables for the built-in or theme style.
 */
final class Style {

	/**
	 * Inline CSS added after the plugin stylesheet.
	 *
	 * @param string $selector Element the tokens are set on.
	 */
	public static function inline_css( string $selector = '.neat-checkout' ): string {
		$accent = sanitize_hex_color( (string) Options::get( 'accent' ) );
		$accent = $accent ? $accent : '#1773b0';
		$button = sanitize_hex_color( (string) Options::get( 'button_color' ) );
		$button = $button ? $button : $accent;
		$width  = max( 40, min( 400, absint( Options::get( 'logo_width' ) ) ) );

		$vars = array(
			'--neat-accent'      => $accent,
			'--neat-button'      => $button,
			'--neat-button-text' => self::contrast( $button ),
			'--neat-logo-width'  => $width . 'px',
		);

		if ( 'theme' === Options::style() ) {
			$vars = array_merge( $vars, self::theme_vars() );
		}

		$css = '';
		foreach ( $vars as $name => $value ) {
			if ( '' !== $value ) {
				$css .= $name . ':' . $value . ';';
			}
		}
		return $selector . '{' . $css . '}';
	}

	/**
	 * Tokens derived from the active theme. Neutral colors are mixed from the text
	 * color so the page works on light and dark themes alike.
	 *
	 * @return array<string, string>
	 */
	private static function theme_vars(): array {
		$vars = array(
			'--neat-font'       => 'inherit',
			'--neat-size'       => 'inherit',
			'--neat-bg'         => 'transparent',
			'--neat-field-bg'   => 'transparent',
			'--neat-muted'      => 'color-mix(in srgb, currentColor 62%, transparent)',
			'--neat-border'     => 'color-mix(in srgb, currentColor 18%, transparent)',
			'--neat-summary-bg' => 'color-mix(in srgb, currentColor 4%, transparent)',
		);

		if ( ! function_exists( 'wp_theme_has_theme_json' ) || ! wp_theme_has_theme_json() ) {
			return $vars;
		}

		$font   = self::global_style( array( 'typography', 'fontFamily' ) );
		$text   = self::global_style( array( 'color', 'text' ) );
		$bg     = self::global_style( array( 'color', 'background' ) );
		$link   = self::global_style( array( 'elements', 'link', 'color', 'text' ) );
		$btn_bg = self::global_style( array( 'elements', 'button', 'color', 'background' ) );
		$btn_tx = self::global_style( array( 'elements', 'button', 'color', 'text' ) );

		if ( $font ) {
			$vars['--neat-font'] = $font;
		}
		if ( $text ) {
			$vars['--neat-text'] = $text;
		}
		if ( $bg ) {
			$vars['--neat-bg']       = $bg;
			$vars['--neat-field-bg'] = $bg;
			$vars['--neat-panel-bg'] = $bg;
		}
		if ( $link ) {
			$vars['--neat-accent'] = $link;
		}
		if ( $btn_bg ) {
			$vars['--neat-button']      = $btn_bg;
			$vars['--neat-button-text'] = $btn_tx ? $btn_tx : '#fff';
		}
		return $vars;
	}

	/**
	 * Whether the text color must be read from the theme's body at runtime
	 * (theme style without a theme.json text color, e.g. classic themes).
	 */
	public static function text_from_body(): bool {
		if ( 'theme' !== Options::style() ) {
			return false;
		}
		if ( function_exists( 'wp_theme_has_theme_json' ) && wp_theme_has_theme_json() ) {
			return '' === self::global_style( array( 'color', 'text' ) );
		}
		return true;
	}

	/**
	 * Read one resolved theme.json value and keep it only if it is safe CSS.
	 *
	 * @param string[] $path Path in the global styles tree.
	 */
	private static function global_style( array $path ): string {
		$value = wp_get_global_styles( $path, array( 'transforms' => array( 'resolve-variables' ) ) );
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}
		return preg_match( '/^[#a-zA-Z0-9 ,.%()\-_\'"]+$/', $value ) ? $value : '';
	}

	/**
	 * Black or white text for a background color.
	 *
	 * @param string $hex Hex color.
	 */
	private static function contrast( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '#fff';
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		$y = ( $r * 299 + $g * 587 + $b * 114 ) / 1000;
		return $y > 160 ? '#000' : '#fff';
	}
}
