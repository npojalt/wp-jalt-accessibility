<?php
/**
 * A colour scheme: surface ramp, text and link colours.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Colour;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Built-in presets and custom schemes. Every colour it holds is a validated #rrggbb string.
 */
final class Scheme {
	/** Order of the custom properties a scheme sets (also the order of the compact form, see vars()). */
	public const PROPERTIES = array( 'page', 'surface1', 'surface2', 'field', 'hover', 'text', 'link' );

	/**
	 * Constructor; use custom() or presets().
	 *
	 * @param string                $id    Preset id, site scheme id or 'custom'.
	 * @param string                $mode  'light' or 'dark'.
	 * @param array<string, string> $ramp  page, surface1, surface2, field, hover.
	 * @param string                $text  Text colour.
	 * @param string                $link  Link colour.
	 * @param bool                  $exact True when exact colours were chosen over auto-adjust.
	 */
	private function __construct(
		public readonly string $id,
		public readonly string $mode,
		public readonly array $ramp,
		public readonly string $text,
		public readonly string $link,
		public readonly bool $exact,
	) {
	}

	/**
	 * Build a custom scheme, auto-adjusting text and links to 7:1 on every shade unless exact.
	 *
	 * @param string $bg    Background colour.
	 * @param string $text  Text colour.
	 * @param string $link  Link colour.
	 * @param bool   $exact Keep the colours as given (still refused under 1.5:1).
	 * @param string $id    Id of the scheme.
	 * @return self
	 * @throws InvalidArgumentException Invalid hex, or exact colours below the floor.
	 */
	public static function custom( string $bg, string $text, string $link, bool $exact, string $id = 'custom' ): self {
		$bg   = Contrast::normalise( $bg );
		$text = Contrast::normalise( $text );
		$link = Contrast::normalise( $link );
		if ( null === $bg || null === $text || null === $link ) {
			throw new InvalidArgumentException( 'Colours must be #rrggbb' );
		}
		$ramp = Adjust::ramp( $bg );
		if ( $exact ) {
			$s = new self( $id, Adjust::mode( $bg ), $ramp, $text, $link, true );
			if ( $s->worst_text() < Contrast::FLOOR || $s->worst_link() < Contrast::FLOOR ) {
				throw new InvalidArgumentException( 'Colours are below the 1.5:1 floor' );
			}
			return $s;
		}
		$newtext = Adjust::towards( $text, $ramp, Contrast::AAA );
		if ( null === $newtext ) {
			// Move the page away from the text until the text's hue can pass.
			list( $l, $c, $h ) = Oklch::from_hex( $bg );

			$step = Contrast::luminance( $text ) > Contrast::luminance( $bg ) ? -0.01 : 0.01;
			for ( $i = 1; $i <= 100 && null === $newtext; $i++ ) {
				$ramp    = Adjust::ramp( Oklch::to_hex( array( $l + $step * $i, $c, $h ) ) );
				$newtext = Adjust::towards( $text, $ramp, Contrast::AAA );
			}
			$newtext ??= self::best_bw( $ramp );
		}
		$newlink = Adjust::towards( $link, $ramp, Contrast::AAA ) ?? self::best_bw( $ramp );
		return new self( $id, Adjust::mode( $ramp['page'] ), $ramp, $newtext, $newlink, false );
	}

	/**
	 * Black or white, whichever contrasts more with the ramp.
	 *
	 * @param array<string, string> $ramp Surface ramp.
	 * @return string
	 */
	private static function best_bw( array $ramp ): string {
		return Contrast::worst( '#000000', $ramp ) >= Contrast::worst( '#ffffff', $ramp ) ? '#000000' : '#ffffff';
	}

	/**
	 * Built-in presets, built through auto-adjust so they always pass.
	 *
	 * @return array<string, self>
	 */
	public static function presets(): array {
		static $cache = null;
		$cache      ??= array(
			'highcontrast' => self::custom( '#000000', '#ffffff', '#ffff00', false, 'highcontrast' ),
			'yellowblack'  => self::custom( '#000000', '#ffff00', '#00ffff', false, 'yellowblack' ),
			'blackwhite'   => self::custom( '#ffffff', '#000000', '#0000c0', false, 'blackwhite' ),
			'cream'        => self::custom( '#fbf3df', '#1f1f1f', '#0b4f8a', false, 'cream' ),
			'dark'         => self::custom( '#14202b', '#e8eef3', '#8cc8ff', false, 'dark' ),
		);
		return $cache;
	}

	/**
	 * Build a site scheme as the admin defined it: exact colours that must reach 7:1 on every shade.
	 *
	 * @param string $id   Id (site_<n>).
	 * @param string $bg   Background.
	 * @param string $text Text.
	 * @param string $link Link.
	 * @return self
	 * @throws InvalidArgumentException Invalid hex, or under 7:1 on a shade.
	 */
	public static function site( string $id, string $bg, string $text, string $link ): self {
		$s = self::custom( $bg, $text, $link, true, $id );
		if ( $s->worst_text() < Contrast::AAA || $s->worst_link() < Contrast::AAA ) {
			throw new InvalidArgumentException( 'Site schemes must reach 7:1 on every shade' );
		}
		return $s;
	}

	/**
	 * Lowest text ratio over the ramp.
	 *
	 * @return float
	 */
	public function worst_text(): float {
		return Contrast::worst( $this->text, $this->ramp );
	}

	/**
	 * Lowest link ratio over the ramp.
	 *
	 * @return float
	 */
	public function worst_link(): float {
		return Contrast::worst( $this->link, $this->ramp );
	}

	/**
	 * Whether this is an exact scheme under 7:1 (the colour tile shows a warning).
	 *
	 * @return bool
	 */
	public function low_contrast(): bool {
		return $this->exact && ( $this->worst_text() < Contrast::AAA || $this->worst_link() < Contrast::AAA );
	}

	/**
	 * Stored form of a custom scheme.
	 *
	 * @return string
	 */
	public function to_json(): string {
		return (string) wp_json_encode(
			array(
				'v'     => 1,
				'bg'    => $this->ramp['page'],
				'text'  => $this->text,
				'link'  => $this->link,
				'exact' => $this->exact,
			)
		);
	}

	/**
	 * Parse a stored custom scheme; anything invalid gives null.
	 *
	 * @param string $json Stored form.
	 * @return self|null
	 */
	public static function from_json( string $json ): ?self {
		if ( strlen( $json ) > 500 ) {
			return null;
		}
		$d = json_decode( $json, true );
		if ( ! is_array( $d ) || 1 !== ( $d['v'] ?? 0 ) || ! isset( $d['bg'], $d['text'], $d['link'] ) ) {
			return null;
		}
		if ( ! is_string( $d['bg'] ) || ! is_string( $d['text'] ) || ! is_string( $d['link'] ) ) {
			return null;
		}
		$exact = $d['exact'] ?? false;
		try {
			return self::custom( $d['bg'], $d['text'], $d['link'], true === $exact );
		} catch ( InvalidArgumentException $e ) {
			return null;
		}
	}

	/**
	 * The compact form used by the head script and the cookie: the seven colours in PROPERTIES order, the mode,
	 * and 1 when exact and under 7:1. Only validated #rrggbb values, so it is safe in a style attribute.
	 *
	 * @return array<int, string|int>
	 */
	public function vars(): array {
		$props = $this->ramp + array(
			'text' => $this->text,
			'link' => $this->link,
		);
		$out   = array();
		foreach ( self::PROPERTIES as $name ) {
			$out[] = $props[ $name ];
		}
		$out[] = $this->mode;
		$out[] = $this->low_contrast() ? 1 : 0;
		return $out;
	}
}
