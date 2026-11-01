<?php
/**
 * Conversion between sRGB hex and OKLCH, used to change lightness while keeping hue.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Colour;

defined( 'ABSPATH' ) || exit;

/**
 * OKLCH maths (Björn Ottosson's OKLab matrices).
 */
final class Oklch {
	/**
	 * Hex to [L, C, H].
	 *
	 * @param string $hex Normalised colour.
	 * @return float[] L 0..1, C >= 0, H degrees 0..360.
	 */
	public static function from_hex( string $hex ): array {
		$rgb = array();
		foreach ( array( 1, 3, 5 ) as $i ) {
			$c     = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$rgb[] = $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		}
		list( $r, $g, $b ) = $rgb;

		$l = self::cbrt( 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b );
		$m = self::cbrt( 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b );
		$s = self::cbrt( 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b );

		$ll = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
		$aa = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
		$bb = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
		$h  = rad2deg( atan2( $bb, $aa ) );
		return array( $ll, sqrt( $aa * $aa + $bb * $bb ), $h < 0 ? $h + 360 : $h );
	}

	/**
	 * [L, C, H] to hex, reducing chroma until the colour is inside sRGB.
	 *
	 * @param float[] $lch Lightness, chroma, hue.
	 * @return string Normalised colour.
	 */
	public static function to_hex( array $lch ): string {
		list( $ll, $c, $h ) = $lch;

		$ll  = max( 0.0, min( 1.0, (float) $ll ) );
		$c   = (float) $c;
		$rgb = array( 0.0, 0.0, 0.0 );
		for ( $i = 0; $i < 50; $i++ ) {
			$rgb = self::lch_to_linear( $ll, $c, (float) $h );
			if ( min( $rgb ) >= -0.0001 && max( $rgb ) <= 1.0001 ) {
				break;
			}
			$c *= 0.9;
		}
		$out = '#';
		foreach ( $rgb as $v ) {
			$v    = max( 0.0, min( 1.0, $v ) );
			$v    = $v <= 0.0031308 ? 12.92 * $v : 1.055 * ( $v ** ( 1 / 2.4 ) ) - 0.055;
			$out .= str_pad( dechex( (int) round( $v * 255 ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	/**
	 * OKLCH to linear sRGB.
	 *
	 * @param float $ll Lightness.
	 * @param float $c  Chroma.
	 * @param float $h  Hue in degrees.
	 * @return float[]
	 */
	private static function lch_to_linear( float $ll, float $c, float $h ): array {
		$aa = $c * cos( deg2rad( $h ) );
		$bb = $c * sin( deg2rad( $h ) );
		$l  = ( $ll + 0.3963377774 * $aa + 0.2158037573 * $bb ) ** 3;
		$m  = ( $ll - 0.1055613458 * $aa - 0.0638541728 * $bb ) ** 3;
		$s  = ( $ll - 0.0894841775 * $aa - 1.2914855480 * $bb ) ** 3;
		return array(
			4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
			-1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
			-0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
		);
	}

	/**
	 * Real cube root.
	 *
	 * @param float $x Any real number.
	 * @return float
	 */
	private static function cbrt( float $x ): float {
		return $x < 0 ? -( ( -$x ) ** ( 1 / 3 ) ) : $x ** ( 1 / 3 );
	}
}
