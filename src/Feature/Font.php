<?php
/**
 * Font face: the site font, a device stack, a bundled font or an admin-uploaded font.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility\Feature;

use JALT\Accessibility\Fonts;

defined( 'ABSPATH' ) || exit;

/**
 * Font feature.
 */
final class Font extends Feature {
	/** Family stacks; constants only, as they are written into a style attribute. */
	private const STACKS = array(
		'sans'       => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Liberation Sans", Arial, sans-serif',
		'serif'      => '"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, "Noto Serif", "Liberation Serif", "Times New Roman", serif',
		'mono'       => 'ui-monospace, "Cascadia Mono", Consolas, Menlo, "Liberation Mono", "Noto Sans Mono", monospace',
		'readable'   => 'jalt_a11y_readable, system-ui, sans-serif',
		'lexend'     => 'jalt_a11y_lexend, system-ui, sans-serif',
		'dyslexic'   => 'jalt_a11y_dyslexic, system-ui, sans-serif',
		'comic'      => 'jalt_a11y_comic, system-ui, sans-serif',
		'jagothic'   => '"BIZ UDPGothic", "BIZ UDGothic", "Hiragino Sans", "Hiragino Kaku Gothic ProN", "Noto Sans CJK JP", "Noto Sans JP", "Yu Gothic UI", "Meiryo", sans-serif',
		'jamincho'   => '"BIZ UDPMincho", "BIZ UDMincho", "Hiragino Mincho ProN", "Noto Serif CJK JP", "Noto Serif JP", "Yu Mincho", serif',
		'jakyokasho' => '"UD Digi Kyokasho NK-R", "UD Digi Kyokasho N-R", "UD デジタル 教科書体 NK-R", "UD デジタル 教科書体 N-R", "Klee", "Klee One", sans-serif',
	);

	/**
	 * Stable id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'font';
	}

	/**
	 * Allowed values: the site font, the built-in fonts the admin made available, then uploaded fonts.
	 *
	 * @return string[]
	 */
	public function values(): array {
		return array_merge( array( 'default' ), Fonts::available(), array_keys( Fonts::uploaded() ) );
	}

	/**
	 * Icon name of the tile.
	 *
	 * @return string
	 */
	public function icon(): string {
		return 'font';
	}

	/**
	 * Tile label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Font', 'jalt-accessibility' );
	}

	/**
	 * Labels of the built-in values.
	 *
	 * @return array<string, string>
	 */
	protected function labels(): array {
		return array(
			'default'    => self::site_default_label(),
			'sans'       => __( 'Sans-serif (device)', 'jalt-accessibility' ),
			'serif'      => __( 'Serif (device)', 'jalt-accessibility' ),
			'mono'       => __( 'Monospace (device)', 'jalt-accessibility' ),
			'readable'   => __( 'Atkinson Hyperlegible', 'jalt-accessibility' ),
			'lexend'     => __( 'Lexend', 'jalt-accessibility' ),
			'dyslexic'   => __( 'OpenDyslexic Alta', 'jalt-accessibility' ),
			'comic'      => __( 'Comic Neue', 'jalt-accessibility' ),
			'jagothic'   => __( 'Japanese UD Gothic', 'jalt-accessibility' ),
			'jamincho'   => __( 'Japanese UD Mincho', 'jalt-accessibility' ),
			'jakyokasho' => __( 'Japanese textbook', 'jalt-accessibility' ),
		);
	}

	/**
	 * Label of one value: an uploaded font's family name from its file name.
	 *
	 * @param string $value A value.
	 * @return string
	 */
	public function value_label( string $value ): string {
		if ( str_starts_with( $value, 'up_' ) ) {
			return Fonts::uploaded()[ $value ]['label'] ?? $value;
		}
		return parent::value_label( $value );
	}

	/**
	 * Every option with its family stack, and for an uploaded font its faces, so a preview can load it.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function options(): array {
		$uploaded = Fonts::uploaded();
		$out      = array();
		foreach ( parent::options() as $option ) {
			$option['stack'] = self::stack( $option['value'] );
			if ( isset( $uploaded[ $option['value'] ] ) ) {
				$option['faces'] = $uploaded[ $option['value'] ]['faces'];
			}
			$out[] = $option;
		}
		return $out;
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
	 * Options preview "Aa" in their own font.
	 *
	 * @return string
	 */
	public function preview(): string {
		return 'font';
	}

	/**
	 * The CSS font-family stack of a font id.
	 *
	 * @param string $id Font id.
	 * @return string|null Null for the site default or an unknown id.
	 */
	public static function stack( string $id ): ?string {
		if ( isset( self::STACKS[ $id ] ) ) {
			return self::STACKS[ $id ];
		}
		// An uploaded font's id is up_ plus a [a-z0-9_-] slug, so it is safe in the style attribute.
		return isset( Fonts::uploaded()[ $id ] ) ? '"jalt_a11y_' . $id . '", system-ui, sans-serif' : null;
	}

	/**
	 * The font family stack.
	 *
	 * @param string $value A value.
	 * @return array<string, string>
	 */
	public function css_properties( string $value ): array {
		$stack = $this->validate( $value ) ? self::stack( $value ) : null;
		return null === $stack ? array() : array( '--a11y-font' => $stack );
	}
}
