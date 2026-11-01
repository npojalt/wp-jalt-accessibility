<?php
/**
 * Letter spacing: hundredths of an em; negative values squeeze letters together.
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
 * Letter spacing: hundredths of an em; negative values squeeze letters together.
 */
final class LetterSpacing extends NumericFeature {
	protected const DEFAULT         = 'default';
	protected const STEP            = 1;
	protected const MAX             = 500;
	protected const MIN_UNLIMITED   = -500;
	protected const MIN_NONNEGATIVE = 0;
	protected const START           = 0;
	protected const PROPERTY        = '--a11y-ls';
	protected const SCALE           = 100;
	protected const CSSUNIT         = 'em';

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'letterspacing';
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'text-width';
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
		return __( 'Letter spacing', 'jalt-accessibility' );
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
		return __( 'hundredths of an em (12 means 0.12 em; below zero squeezes letters together)', 'jalt-accessibility' );
	}
}
