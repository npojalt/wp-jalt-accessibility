<?php
/**
 * Colour scheme. Values are preset ids, 'custom', or site scheme ids (site_<n>).
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Feature;

use InvalidArgumentException;
use JALT\Accessibility\Colour\Scheme;
use JALT\Accessibility\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Colour feature.
 */
final class Colour extends Feature {
	/**
	 * Parsed site schemes, memoised per setting value.
	 *
	 * @var array<string, array{schemes: array<string, Scheme>, names: array<string, string>}>
	 */
	private static array $memo = array();

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'colour';
	}

	/**
	 * Allowed values in display order: the default, the presets, the site's schemes and custom.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array_merge( array( 'default' ), array_keys( Scheme::presets() ), array_keys( self::site_schemes() ), array( 'custom' ) );
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'palette';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Colours', 'jalt-accessibility' );
	}

	/**
	 * Options are chosen in a detail view with named swatches and the custom editor.
	 *
	 * @return string
	 */
	public function kind(): string {
		return 'detail';
	}

	/**
	 * Options preview the scheme as a swatch.
	 *
	 * @return string
	 */
	public function preview(): string {
		return 'swatch';
	}

	/**
	 * Labels of the built-in values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'default'      => self::site_default_label(),
			'highcontrast' => __( 'High contrast', 'jalt-accessibility' ),
			'yellowblack'  => __( 'Yellow on black', 'jalt-accessibility' ),
			'blackwhite'   => __( 'Black on white', 'jalt-accessibility' ),
			'cream'        => __( 'Cream', 'jalt-accessibility' ),
			'dark'         => __( 'Dark', 'jalt-accessibility' ),
			'custom'       => __( 'Custom', 'jalt-accessibility' ),
		);
	}

	/**
	 * Label of one value: the admin's name for a site scheme, else the built-in label.
	 *
	 * @param string $value A value.
	 * @return string
	 */
	public function value_label( string $value ): string {
		if ( str_starts_with( $value, 'site_' ) ) {
			return self::site_scheme_names()[ $value ] ?? self::numbered_name( (int) substr( $value, 5 ) );
		}
		return parent::value_label( $value );
	}

	/**
	 * Admin-defined schemes, keyed site_<n>.
	 *
	 * @return array<string, Scheme>
	 */
	public static function site_schemes(): array {
		return self::parse()['schemes'];
	}

	/**
	 * Display names of the site schemes, keyed like site_schemes().
	 *
	 * @return array<string, string>
	 */
	public static function site_scheme_names(): array {
		return self::parse()['names'];
	}

	/**
	 * Every scheme a user can choose apart from custom: presets, then the site's.
	 *
	 * @return array<string, Scheme>
	 */
	public static function schemes(): array {
		return Scheme::presets() + self::site_schemes();
	}

	/**
	 * Drop the memo (between tests).
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$memo = array();
	}

	/**
	 * "Site scheme <n>", for a scheme the admin did not name.
	 *
	 * @param int $index Zero-based index.
	 * @return string
	 */
	private static function numbered_name( int $index ): string {
		/* translators: %d: number of the site colour scheme, from 1 */
		return sprintf( __( 'Site scheme %d', 'jalt-accessibility' ), $index + 1 );
	}

	/**
	 * Parse the schemes setting: valid schemes and their names, both keyed site_<n>. Invalid entries (the admin
	 * screen refuses them, but the option may have been written another way) are skipped.
	 *
	 * @return array{schemes: array<string, Scheme>, names: array<string, string>}
	 */
	private static function parse(): array {
		$raw = Settings::get( 'schemes' );
		$raw = is_string( $raw ) ? $raw : '[]';
		if ( isset( self::$memo[ $raw ] ) ) {
			return self::$memo[ $raw ];
		}
		$out  = array(
			'schemes' => array(),
			'names'   => array(),
		);
		$list = json_decode( $raw, true );
		if ( is_array( $list ) ) {
			foreach ( $list as $i => $p ) {
				if ( ! is_int( $i ) || ! is_array( $p ) ) {
					continue;
				}
				$bg   = $p['bg'] ?? null;
				$text = $p['text'] ?? null;
				$link = $p['link'] ?? null;
				if ( ! is_string( $bg ) || ! is_string( $text ) || ! is_string( $link ) ) {
					continue;
				}
				try {
					$out['schemes'][ 'site_' . $i ] = Scheme::site( 'site_' . $i, $bg, $text, $link );
				} catch ( InvalidArgumentException $e ) {
					continue;
				}
				$name                         = is_string( $p['name'] ?? null ) ? trim( sanitize_text_field( $p['name'] ) ) : '';
				$out['names'][ 'site_' . $i ] = '' !== $name ? $name : self::numbered_name( $i );
			}
		}
		self::$memo = array( $raw => $out );
		return $out;
	}
}
