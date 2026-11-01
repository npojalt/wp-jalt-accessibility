<?php
/**
 * The list of built-in features, in display order.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Feature;

defined( 'ABSPATH' ) || exit;

/**
 * Feature registry.
 */
final class Registry {
	/** Default display order. */
	public const ORDER = array(
		'size'          => Size::class,
		'font'          => Font::class,
		'lineheight'    => LineHeight::class,
		'letterspacing' => LetterSpacing::class,
		'wordspacing'   => WordSpacing::class,
		'align'         => Align::class,
		'colour'        => Colour::class,
		'narrow'        => Narrow::class,
		'links'         => Links::class,
		'images'        => Images::class,
		'guide'         => Guide::class,
		'motion'        => Motion::class,
		'read'          => Read::class,
		'saturation'    => Saturation::class,
		'focus'         => Focus::class,
		'cursor'        => Cursor::class,
	);

	/**
	 * Feature instances, created once.
	 *
	 * @var array<string, Feature>|null
	 */
	private static ?array $all = null;

	/**
	 * All features.
	 *
	 * @return array<string, Feature>
	 */
	public static function all(): array {
		if ( null === self::$all ) {
			self::$all = array();
			foreach ( self::ORDER as $id => $class ) {
				self::$all[ $id ] = new $class();
			}
		}
		return self::$all;
	}

	/**
	 * One feature by id.
	 *
	 * @param string $id Feature id.
	 * @return Feature|null
	 */
	public static function get( string $id ): ?Feature {
		return self::all()[ $id ] ?? null;
	}

	/**
	 * Drop memoised data that depends on settings.
	 *
	 * @return void
	 */
	public static function flush(): void {
		Colour::flush();
	}

	/**
	 * Group feature ids into panel tiles. A tile takes the position of its first member in the given order and
	 * lists only the given members.
	 *
	 * @param string[] $ids Feature ids, e.g. the enabled ids in admin order; unknown ids are skipped.
	 * @return array<string, string[]> Tile id => member feature ids.
	 */
	public static function tiles( array $ids ): array {
		$tiles = array();
		foreach ( $ids as $id ) {
			$f = self::get( (string) $id );
			if ( null !== $f ) {
				$tiles[ $f->tile() ][] = $f->id();
			}
		}
		return $tiles;
	}

	/**
	 * Label of a tile: its feature's, or "Spacing" for the shared spacing tile.
	 *
	 * @param string $tile Tile id.
	 * @return string
	 */
	public static function tile_label( string $tile ): string {
		if ( 'spacing' === $tile ) {
			return __( 'Spacing', 'jalt-accessibility' );
		}
		$f = self::get( $tile );
		return null === $f ? $tile : $f->label();
	}
}
