<?php
/**
 * A feature whose value is any integer in a range, changed with − and + steppers.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Feature;

use JALT\Accessibility\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The stored value is the default value or an integer string in the feature's own encoding (hundredths, percent,
 * characters). The lower bound follows the site's numeric limits: unlimited (the default) allows negative spacing
 * and line heights under 1.0; non-negative does not. Values outside the bounds are invalid, so a stored one falls
 * back to the site default when read.
 */
abstract class NumericFeature extends Feature {
	/** The default (off) value. */
	protected const DEFAULT = 'default';

	/** Amount one − or + press changes the value by, in the encoding. */
	protected const STEP = 1;

	/** Largest value. */
	protected const MAX = 0;

	/** Smallest value while the site allows the full range. */
	protected const MIN_UNLIMITED = 0;

	/** Smallest value while the site keeps values non-negative. */
	protected const MIN_NONNEGATIVE = 0;

	/** The value stepping starts from when the feature is at its default. */
	protected const START = 0;

	/** CSS custom property set on the html element. */
	protected const PROPERTY = '';

	/** 100 when the value is hundredths of the CSS number, 1 when it is the number itself. */
	protected const SCALE = 1;

	/** CSS unit after the number. */
	protected const CSSUNIT = '';

	/** Whether the default is beyond the largest value (full width), so + is unavailable there. */
	protected const DEFAULT_IS_MAX = false;

	/**
	 * Default value.
	 *
	 * @return string
	 */
	public function default(): string {
		return static::DEFAULT;
	}

	/**
	 * The only listed value is the default: every other value is a number in the range.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array( $this->default() );
	}

	/**
	 * Options are chosen in a detail view.
	 *
	 * @return string
	 */
	public function kind(): string {
		return 'detail';
	}

	/**
	 * Smallest allowed value under the site's limits.
	 *
	 * @return int
	 */
	public function min(): int {
		return Settings::nonnegative() ? static::MIN_NONNEGATIVE : static::MIN_UNLIMITED;
	}

	/**
	 * Largest allowed value.
	 *
	 * @return int
	 */
	public function max(): int {
		return static::MAX;
	}

	/**
	 * Amount one − or + press changes the value by.
	 *
	 * @return int
	 */
	public function step(): int {
		return static::STEP;
	}

	/**
	 * Whether a value is allowed: the default, or an integer string (no leading zeros, no "-0", at most four
	 * digits) between min() and max().
	 *
	 * @param string $value A value.
	 * @return bool
	 */
	public function validate( string $value ): bool {
		if ( $value === $this->default() ) {
			return true;
		}
		if ( ! preg_match( '/^-?\d{1,4}$/D', $value ) || (string) (int) $value !== $value ) {
			return false;
		}
		return (int) $value >= $this->min() && (int) $value <= $this->max();
	}

	/**
	 * The CSS number of a value: hundredths as a short decimal, or the integer itself.
	 *
	 * @param int $value Integer in the encoding.
	 * @return string
	 */
	protected static function css_number( int $value ): string {
		return 100 === static::SCALE ? self::hundredths( $value ) : (string) $value;
	}

	/**
	 * The value's custom property, for a validated non-default value only. Built from an integer, so it is safe
	 * in a style attribute.
	 *
	 * @param string $value A value.
	 * @return array<string, string>
	 */
	public function css_properties( string $value ): array {
		if ( $value === $this->default() || ! $this->validate( $value ) ) {
			return array();
		}
		return array( static::PROPERTY => static::css_number( (int) $value ) . static::CSSUNIT );
	}

	/**
	 * A number in the user's units with the locale's decimal separator: "1.8", "0.12", "150".
	 *
	 * @param int $value Integer in the encoding.
	 * @return string
	 */
	public function user_number( int $value ): string {
		if ( 100 !== static::SCALE ) {
			return (string) $value;
		}
		global $wp_locale;
		$point = isset( $wp_locale->number_format['decimal_point'] ) ? (string) $wp_locale->number_format['decimal_point'] : '.';
		return str_replace( '.', $point, self::hundredths( $value ) );
	}

	/**
	 * Label of a number, e.g. "150%" or "60 characters"; the bare number by default.
	 *
	 * @param string $number The number in the user's units.
	 * @return string
	 */
	protected function number_label( string $number ): string {
		return $number;
	}

	/**
	 * Label of one value: the default's own label, else the number in the user's units.
	 *
	 * @param string $value A value.
	 * @return string
	 */
	public function value_label( string $value ): string {
		if ( ! preg_match( '/^-?\d+$/D', $value ) ) {
			return parent::value_label( $value );
		}
		return $this->number_label( $this->user_number( (int) $value ) );
	}

	/**
	 * The unit shown beside the stepper's field; empty for none.
	 *
	 * @return string
	 */
	public function unit(): string {
		return '';
	}

	/**
	 * What the panel needs to step, show and apply any value in the browser.
	 *
	 * @return array<string, mixed>
	 */
	public function stepper(): array {
		return array(
			'step'         => $this->step(),
			'min'          => $this->min(),
			'max'          => $this->max(),
			'start'        => static::START,
			'defaultismax' => static::DEFAULT_IS_MAX,
			'scale'        => static::SCALE,
			'property'     => static::PROPERTY,
			'cssunit'      => static::CSSUNIT,
			'unit'         => $this->unit(),
			'nonnegative'  => Settings::nonnegative(),
		);
	}

	/**
	 * What the head script needs to apply a value: the CSS property, the encoding scale and the CSS unit.
	 *
	 * @return array{0: string, 1: int, 2: string}
	 */
	public function css_spec(): array {
		return array( static::PROPERTY, static::SCALE, static::CSSUNIT );
	}

	/**
	 * The admin's description of the stored units.
	 *
	 * @return string
	 */
	abstract public function admin_unit(): string;
}
