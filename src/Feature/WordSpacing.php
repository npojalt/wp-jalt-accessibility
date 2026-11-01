<?php
/**
 * Word spacing: hundredths of an em; negative values squeeze words together.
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
 * Word spacing: hundredths of an em; negative values squeeze words together.
 */
final class WordSpacing extends NumericFeature {
	protected const DEFAULT         = 'default';
	protected const STEP            = 2;
	protected const MAX             = 1000;
	protected const MIN_UNLIMITED   = -1000;
	protected const MIN_NONNEGATIVE = 0;
	protected const START           = 0;
	protected const PROPERTY        = '--a11y-ws';
	protected const SCALE           = 100;
	protected const CSSUNIT         = 'em';

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'wordspacing';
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
		return __( 'Word spacing', 'jalt-accessibility' );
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
	 * The unit beside the stepper field.
	 *
	 * @return string
	 */
	public function unit(): string {
		return _x( 'em', 'CSS unit of letter and word spacing', 'jalt-accessibility' );
	}

	/**
	 * The admin's description of the stored units.
	 *
	 * @return string
	 */
	public function admin_unit(): string {
		return __( 'hundredths of an em (16 means 0.16 em; below zero squeezes words together)', 'jalt-accessibility' );
	}
}
