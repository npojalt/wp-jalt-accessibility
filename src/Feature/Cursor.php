<?php
/**
 * Mouse pointer size: standard, large (48px) or extra large (96px).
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
 * Mouse pointer size: standard, large (48px) or extra large (96px).
 */
final class Cursor extends Feature {
	/**
	 * Option icons.
	 *
	 * @var array<string, string>
	 */
	protected const ICONS = array(
		'off'    => 'pointer',
		'large'  => 'mouse',
		'xlarge' => 'crosshairs',
	);

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'cursor';
	}

	/**
	 * Allowed values in display order; the first is the default.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array( 'off', 'large', 'xlarge' );
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'pointer';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Cursor', 'jalt-accessibility' );
	}

	/**
	 * Labels of the values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'off'    => __( 'Standard', 'jalt-accessibility' ),
			'large'  => __( 'Large', 'jalt-accessibility' ),
			'xlarge' => __( 'Extra large', 'jalt-accessibility' ),
		);
	}
}
