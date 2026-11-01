<?php
/**
 * Lightness adjustments that keep hue: surface ramps and contrast targeting.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Colour;

defined( 'ABSPATH' ) || exit;

/**
 * The surface ramp and the 7:1 bisection.
 */
final class Adjust {
	/** Luminance above which a page counts as light. */
	private const LIGHT_LUMINANCE = 0.18;

	/** OKLCH lightness steps per tier on a light page (negative = darker). */
	private const LIGHT_STEPS = array(
		'surface1' => -0.03,
		'surface2' => -0.06,
		'field'    => 0.0,
		'hover'    => -0.09,
	);

	/** Steps on a dark page (positive = lighter), visible even on pure black. */
	private const DARK_STEPS = array(
		'surface1' => 0.07,
		'surface2' => 0.12,
		'field'    => 0.10,
		'hover'    => 0.16,
	);

	/** Minimum OKLCH lightness per tier on a dark page, so near-black pages still get visible tiers. */
	private const DARK_FLOORS = array(
		'surface1' => 0.20,
		'surface2' => 0.28,
		'field'    => 0.24,
		'hover'    => 0.34,
	);

	/**
	 * Light or dark, from the page colour.
	 *
	 * @param string $page Normalised colour.
	 * @return string 'light' or 'dark'.
	 */
	public static function mode( string $page ): string {
		return Contrast::luminance( $page ) > self::LIGHT_LUMINANCE ? 'light' : 'dark';
	}

	/**
	 * Derive the surface ramp from a page colour, keeping hue.
	 *
	 * @param string $page Normalised colour.
	 * @return array<string, string> page, surface1, surface2, field, hover.
	 */
	public static function ramp( string $page ): array {
		list( $l, $c, $h ) = Oklch::from_hex( $page );

		$light = 'light' === self::mode( $page );
		$steps = $light ? self::LIGHT_STEPS : self::DARK_STEPS;
		$ramp  = array( 'page' => $page );
		foreach ( $steps as $tier => $step ) {
			$target = $l + $step;
			if ( ! $light ) {
				$target = max( $target, self::DARK_FLOORS[ $tier ] );
			}
			$ramp[ $tier ] = 0.0 === $step ? $page : Oklch::to_hex( array( $target, $c, $h ) );
		}
		return $ramp;
	}

	/**
	 * Smallest lightness change that lets a foreground reach a target on every ramp shade.
	 *
	 * @param string                $fg     Normalised colour.
	 * @param array<string, string> $ramp   From ramp().
	 * @param float                 $target Contrast ratio.
	 * @return string|null Adjusted colour, or null when no lightness of this hue reaches the target.
	 */
	public static function towards( string $fg, array $ramp, float $target ): ?string {
		if ( Contrast::worst( $fg, $ramp ) >= $target ) {
			return $fg;
		}
		list( $l, $c, $h ) = Oklch::from_hex( $fg );

		$darker = Contrast::luminance( $fg ) < Contrast::luminance( $ramp['page'] );
		$end    = $darker ? 0.0 : 1.0;
		if ( Contrast::worst( Oklch::to_hex( array( $end, $c, $h ) ), $ramp ) < $target ) {
			return null;
		}
		$lo = $l;
		$hi = $end;
		for ( $i = 0; $i < 30; $i++ ) {
			$mid = ( $lo + $hi ) / 2;
			if ( Contrast::worst( Oklch::to_hex( array( $mid, $c, $h ) ), $ramp ) >= $target ) {
				$hi = $mid;
			} else {
				$lo = $mid;
			}
		}
		return Oklch::to_hex( array( $hi, $c, $h ) );
	}
}
