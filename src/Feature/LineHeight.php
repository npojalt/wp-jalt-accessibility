<?php
/**
 * Line height: hundredths of the font size (180 = 1.8); line heights under 1.0 overlap lines.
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
 * Line height: hundredths of the font size (180 = 1.8); line heights under 1.0 overlap lines.
 */
final class LineHeight extends NumericFeature {
	protected const DEFAULT         = 'default';
	protected const STEP            = 10;
	protected const MAX             = 1000;
	protected const MIN_UNLIMITED   = 0;
	protected const MIN_NONNEGATIVE = 100;
	protected const START           = 150;
	protected const PROPERTY        = '--a11y-lh';
	protected const SCALE           = 100;
	protected const CSSUNIT         = '';

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'lineheight';
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'spacing';
	}

	/**
	 * Shown on the Spacing tile with the other two spacing features.
	 *
	 * @return string
	 */
	public function tile(): string {
		return 'spacing';
	}

	/**
	 * Options preview their value.
	 *
	 * @return string
	 */
	public function preview(): string {
		return 'spacing';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Line height', 'jalt-accessibility' );
	}

	/**
	 * Labels of the listed values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array( 'default' => self::site_default_label() );
	}

	/**
	 * The admin's description of the stored units.
	 *
	 * @return string
	 */
	public function admin_unit(): string {
		return __( 'hundredths of the text size (180 means a line height of 1.8; under 100 overlaps lines)', 'jalt-accessibility' );
	}
}
