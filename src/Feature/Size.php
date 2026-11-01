<?php
/**
 * Text size: scales the root font size. Percent of the site's text size; 100 is the default.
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
 * Text size: scales the root font size. Percent of the site's text size; 100 is the default.
 */
final class Size extends NumericFeature {
	protected const DEFAULT         = '100';
	protected const STEP            = 10;
	protected const MAX             = 1000;
	protected const MIN_UNLIMITED   = 1;
	protected const MIN_NONNEGATIVE = 10;
	protected const START           = 100;
	protected const PROPERTY        = '--a11y-size';
	protected const SCALE           = 1;
	protected const CSSUNIT         = '';

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'size';
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'size';
	}

	/**
	 * Options preview their value.
	 *
	 * @return string
	 */
	public function preview(): string {
		return 'size';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Text size', 'jalt-accessibility' );
	}

	/**
	 * Labels of the listed values (the default is a number, labelled by number_label()).
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array();
	}

	/**
	 * A percentage.
	 *
	 * @param string $number The number.
	 * @return string
	 */
	protected function number_label( string $number ): string {
		/* translators: %s: a percentage of the normal text size, e.g. 150 */
		return sprintf( __( '%s%%', 'jalt-accessibility' ), $number );
	}

	/**
	 * The unit beside the stepper field.
	 *
	 * @return string
	 */
	public function unit(): string {
		return _x( '%', 'unit of the text size field', 'jalt-accessibility' );
	}

	/**
	 * The admin's description of the stored units.
	 *
	 * @return string
	 */
	public function admin_unit(): string {
		return __( 'percent of the normal text size (100 is normal)', 'jalt-accessibility' );
	}
}
