<?php
/**
 * One adjustable display preference.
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
 * Base class of every feature: its values, default, labels, icons and the CSS custom properties it sets.
 */
abstract class Feature {
	/**
	 * Icon name of each value's option (assets/js/toolbar.js draws them); empty when options show a preview.
	 *
	 * @var array<string, string>
	 */
	protected const ICONS = array();

	/**
	 * Stable id, used in the html attribute, the stored value and the REST API.
	 *
	 * @return string
	 */
	abstract public function id(): string;

	/**
	 * Allowed values in display order. The first is the default unless default() says otherwise.
	 *
	 * @return string[]
	 */
	abstract public function values(): array;

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	abstract public function icon(): string;

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	abstract public function label(): string;

	/**
	 * Labels of the listed values.
	 *
	 * @return array<string, string>
	 */
	abstract protected function labels(): array;

	/**
	 * Default value (site default / off): the first value unless a feature overrides it.
	 *
	 * @return string
	 */
	public function default(): string {
		return $this->values()[0];
	}

	/**
	 * Id of the panel tile that shows this feature. Features sharing a tile share its lock.
	 *
	 * @return string
	 */
	public function tile(): string {
		return $this->id();
	}

	/**
	 * How the options are chosen: 'drawer' for one row of controls (a short list, or a single stepper) under the
	 * tile, 'detail' for a view that replaces the grid.
	 *
	 * @return string
	 */
	public function kind(): string {
		return 'drawer';
	}

	/**
	 * Icon of one value's option.
	 *
	 * @param string $value A value.
	 * @return string|null Null when the feature's options show a preview instead.
	 */
	public function option_icon( string $value ): ?string {
		return static::ICONS[ $value ] ?? null;
	}

	/**
	 * Kind of visual preview the options show instead of an icon: 'size', 'font', 'bar', 'swatch' or 'spacing'.
	 *
	 * @return string|null Null when the options show icons.
	 */
	public function preview(): ?string {
		return null;
	}

	/**
	 * Every option, in values() order, with what the panel shows for it.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function options(): array {
		return array_map( fn( string $value ): array => $this->option( $value ), $this->values() );
	}

	/**
	 * One option: what the panel shows for a value.
	 *
	 * @param string $value A value.
	 * @return array<string, mixed>
	 */
	public function option( string $value ): array {
		return array(
			'value'   => $value,
			'label'   => $this->value_label( $value ),
			'icon'    => $this->option_icon( $value ),
			'preview' => $this->preview(),
		);
	}

	/**
	 * CSS custom properties for the html element; none for the default value or an invalid one.
	 *
	 * @param string $value A value.
	 * @return array<string, string> Property name => value.
	 */
	public function css_properties( string $value ): array {
		unset( $value );
		return array();
	}

	/**
	 * A hundredths value as a short decimal: 150 => '1.5', 200 => '2', 5 => '0.05'. %F, not %f: the CSS
	 * decimal point must not follow the locale.
	 *
	 * @param int $hundredths Value in hundredths.
	 * @return string
	 */
	public static function hundredths( int $hundredths ): string {
		return rtrim( rtrim( sprintf( '%.2F', $hundredths / 100 ), '0' ), '.' );
	}

	/**
	 * Whether a value is allowed.
	 *
	 * @param string $value A value.
	 * @return bool
	 */
	public function validate( string $value ): bool {
		return in_array( $value, $this->values(), true );
	}

	/**
	 * Label of one value.
	 *
	 * @param string $value A value.
	 * @return string
	 */
	public function value_label( string $value ): string {
		return $this->labels()[ $value ] ?? $value;
	}

	/**
	 * The "Site default" label shared by several features.
	 *
	 * @return string
	 */
	protected static function site_default_label(): string {
		return __( 'Site default', 'jalt-accessibility' );
	}
}
