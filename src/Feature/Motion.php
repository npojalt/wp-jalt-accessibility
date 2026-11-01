<?php
/**
 * Stop motion and animation (the value on means motion is stopped).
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
 * Stop motion and animation (the value on means motion is stopped).
 */
final class Motion extends Feature {
	/**
	 * Option icons.
	 *
	 * @var array<string, string>
	 */
	protected const ICONS = array(
		'off' => 'play',
		'on'  => 'pause',
	);

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'motion';
	}

	/**
	 * Allowed values in display order; the first is the default.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array( 'off', 'on' );
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'pause';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Motion', 'jalt-accessibility' );
	}

	/**
	 * Labels of the values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'off' => __( 'On', 'jalt-accessibility' ),
			'on'  => __( 'Stopped', 'jalt-accessibility' ),
		);
	}
}
