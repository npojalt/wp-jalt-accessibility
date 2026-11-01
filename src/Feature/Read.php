<?php
/**
 * Read-aloud bar, using the browser's own voices.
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
 * Read-aloud bar, using the browser's own voices.
 */
final class Read extends Feature {
	/**
	 * Option icons.
	 *
	 * @var array<string, string>
	 */
	protected const ICONS = array(
		'off' => 'mute',
		'on'  => 'volume',
	);

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'read';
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
		return 'volume';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Read', 'jalt-accessibility' );
	}

	/**
	 * Labels of the values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'off' => __( 'Off', 'jalt-accessibility' ),
			'on'  => __( 'Read aloud bar shown', 'jalt-accessibility' ),
		);
	}
}
