<?php
/**
 * Link emphasis: underline, outline or highlight.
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
 * Link emphasis: underline, outline or highlight.
 */
final class Links extends Feature {
	/**
	 * Option icons.
	 *
	 * @var array<string, string>
	 */
	protected const ICONS = array(
		'off'       => 'ban',
		'underline' => 'underline',
		'outline'   => 'outline',
		'highlight' => 'highlighter',
	);

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'links';
	}

	/**
	 * Allowed values in display order; the first is the default.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array( 'off', 'underline', 'outline', 'highlight' );
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'link';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Links', 'jalt-accessibility' );
	}

	/**
	 * Labels of the values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'off'       => __( 'Standard', 'jalt-accessibility' ),
			'underline' => __( 'Underlined', 'jalt-accessibility' ),
			'outline'   => __( 'Underline and outline', 'jalt-accessibility' ),
			'highlight' => __( 'Highlighted', 'jalt-accessibility' ),
		);
	}
}
