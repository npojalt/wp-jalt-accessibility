<?php
/**
 * Text alignment in the main content.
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
 * Text alignment in the main content.
 */
final class Align extends Feature {
	/**
	 * Option icons.
	 *
	 * @var array<string, string>
	 */
	protected const ICONS = array(
		'default' => 'undo',
		'left'    => 'align-left',
		'center'  => 'align-center',
		'right'   => 'align-right',
		'justify' => 'align-justify',
	);

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'align';
	}

	/**
	 * Allowed values in display order; the first is the default.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array( 'default', 'left', 'center', 'right', 'justify' );
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'align-left';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Alignment', 'jalt-accessibility' );
	}

	/**
	 * Labels of the values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'default' => self::site_default_label(),
			'left'    => __( 'Left', 'jalt-accessibility' ),
			'center'  => __( 'Centre', 'jalt-accessibility' ),
			'right'   => __( 'Right', 'jalt-accessibility' ),
			'justify' => __( 'Justified', 'jalt-accessibility' ),
		);
	}
}
