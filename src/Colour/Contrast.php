<?php
/**
 * WCAG 2 relative luminance and contrast ratio.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Colour;

defined( 'ABSPATH' ) || exit;

/**
 * Contrast helpers. Colours are lowercase #rrggbb strings from normalise().
 */
final class Contrast {
	/** Enhanced contrast (WCAG 1.4.6, AAA). */
	public const AAA = 7.0;

	/** Below this a custom scheme is refused, even with exact colours. */
	public const FLOOR = 1.5;

	/**
	 * Normalise a hex colour to lowercase #rrggbb.
	 *
	 * @param string $hex Input such as '#ABC' or '#0b4f8a'.
	 * @return string|null Null when the input is not a 3- or 6-digit hex colour.
	 */
	public static function normalise( string $hex ): ?string {
		if ( preg_match( '/^#([0-9a-f]{3})\z/i', $hex, $m ) ) {
			$hex = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		}
		return preg_match( '/^#[0-9a-f]{6}\z/i', $hex ) ? strtolower( $hex ) : null;
	}

	/**
	 * Relative luminance as defined by WCAG 2.
	 *
	 * @param string $hex Normalised colour.
	 * @return float 0..1
	 */
	public static function luminance( string $hex ): float {
		$l = array();
		foreach ( array( 1, 3, 5 ) as $i ) {
			$c   = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$l[] = $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		}
		return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
	}

	/**
	 * Contrast ratio between two colours.
	 *
	 * @param string $a Normalised colour.
	 * @param string $b Normalised colour.
	 * @return float 1..21
	 */
	public static function ratio( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Lowest ratio of a foreground against several backgrounds.
	 *
	 * @param string   $fg          Normalised colour.
	 * @param string[] $backgrounds Normalised colours.
	 * @return float
	 */
	public static function worst( string $fg, array $backgrounds ): float {
		return min( array_map( static fn( string $bg ): float => self::ratio( $fg, $bg ), $backgrounds ) );
	}
}
