<?php
/**
 * Line width: limits the length of content lines, in characters; stepping down from full width starts at 95.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Feature;

defined( 'ABSPATH' ) || exit;

/**
 * Line width: limits the length of content lines, in characters; stepping down from full width starts at 95.
 */
final class Narrow extends NumericFeature {
	protected const DEFAULT         = 'off';
	protected const STEP            = 5;
	protected const MAX             = 300;
	protected const MIN_UNLIMITED   = 1;
	protected const MIN_NONNEGATIVE = 10;
	protected const START           = 95;
	protected const PROPERTY        = '--a11y-measure';
	protected const SCALE           = 1;
	protected const CSSUNIT         = 'ch';

	/** Full width is wider than any number of characters, so + does nothing there. */
	protected const DEFAULT_IS_MAX = true;

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'narrow';
	}

	/**
	 * A single stepper: it opens in a drawer under its tile, like every other one-row feature.
	 *
	 * @return string
	 */
	public function kind(): string {
		return 'drawer';
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'width';
	}

	/**
	 * Options preview their value.
	 *
	 * @return string
	 */
	public function preview(): string {
		return 'bar';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Line width', 'jalt-accessibility' );
	}

	/**
	 * Labels of the listed values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array( 'off' => __( 'Full width', 'jalt-accessibility' ) );
	}

	/**
	 * A number of characters.
	 *
	 * @param string $number The number.
	 * @return string
	 */
	protected function number_label( string $number ): string {
		/* translators: %s: a number of characters per line */
		return sprintf( __( '%s characters', 'jalt-accessibility' ), $number );
	}

	/**
	 * The unit beside the stepper field.
	 *
	 * @return string
	 */
	public function unit(): string {
		return __( 'characters', 'jalt-accessibility' );
	}

	/**
	 * The admin's description of the stored units.
	 *
	 * @return string
	 */
	public function admin_unit(): string {
		return __( 'characters per line', 'jalt-accessibility' );
	}
}
