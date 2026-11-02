<?php
/**
 * The toolbar stylesheet and the selectors it is keyed on.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

defined( 'ABSPATH' ) || exit;

/**
 * Serves assets/css/toolbar.css. The file is written with the default selector lists below; when a filter changes
 * a list, the CSS is served inline with that list in place of the default one.
 */
final class Stylesheet {
	/** The main content area (alignment, line width, read aloud). Must match the file exactly. */
	public const MAIN = 'main, #main, .site-main, #primary, .wp-site-blocks main';

	/** Authored content (inline sizes, authored colours, line width of list items). Must match the file exactly. */
	public const CONTENT = '.entry-content, .wp-block-post-content, .comment-content, .widget, .wp-block-html';

	/** Always left alone, besides the plugin's own UI, [contenteditable] and iframes. Must match the file exactly. */
	public const EXCLUDE = '#wpadminbar, #wpadminbar *';

	/**
	 * The selector lists after filters.
	 *
	 * @return array{main: string, content: string, skip: string}
	 */
	public static function selectors(): array {
		/**
		 * Selectors of the main content area. Alignment and line width apply inside it, and read aloud reads it.
		 *
		 * @param string[] $selectors Default: main, #main, .site-main, #primary, .wp-site-blocks main.
		 */
		$main = apply_filters( 'jalt_a11y_main_selectors', array_map( 'trim', explode( ',', self::MAIN ) ) );
		/**
		 * Selectors of authored content (posts, pages, comments, widgets), where fixed inline sizes and colours
		 * are overridden most thoroughly.
		 *
		 * @param string[] $selectors Default: .entry-content, .wp-block-post-content, .comment-content, .widget, .wp-block-html.
		 */
		$content = apply_filters( 'jalt_a11y_content_selectors', array_map( 'trim', explode( ',', self::CONTENT ) ) );
		/**
		 * Elements no feature changes (each also excludes its descendants).
		 *
		 * @param string[] $selectors Default: #wpadminbar.
		 */
		$exclude = apply_filters( 'jalt_a11y_exclude_selectors', array( '#wpadminbar' ) );

		$exclude_list = array();
		foreach ( self::clean( $exclude ) as $s ) {
			$exclude_list[] = $s;
			$exclude_list[] = $s . ' *';
		}
		return array(
			'main'    => implode( ', ', self::clean( $main ) ),
			'content' => implode( ', ', self::clean( $content ) ),
			'skip'    => implode( ', ', $exclude_list ),
		);
	}

	/**
	 * Selector strings that cannot break out of a selector list.
	 *
	 * @param mixed $items Filter result.
	 * @return string[]
	 */
	private static function clean( $items ): array {
		$out = array();
		foreach ( (array) $items as $s ) {
			$s = trim( (string) $s );
			if ( '' !== $s && ! preg_match( '/[{};<>\\\\@]|\/\*/', $s ) ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/**
	 * Enqueue the stylesheet, plus the inline rules that depend on filters (theme tokens, root size).
	 *
	 * @param string $handle Style handle.
	 * @return void
	 */
	public static function enqueue( string $handle ): void {
		$sel = self::selectors();
		if ( self::MAIN === $sel['main'] && self::CONTENT === $sel['content'] && self::EXCLUDE === $sel['skip'] ) {
			wp_enqueue_style( $handle, Plugin::url( 'assets/css/toolbar.css' ), array(), VERSION );
		} else {
			wp_register_style( $handle, false, array(), VERSION );
			wp_enqueue_style( $handle );
			wp_add_inline_style( $handle, self::filtered_css( $sel ) );
		}
		wp_add_inline_style( $handle, self::token_css() );
	}

	/**
	 * The stylesheet with the filtered selector lists, and its relative URLs made absolute.
	 *
	 * @param array{main: string, content: string, skip: string} $sel Selectors.
	 * @return string
	 */
	public static function filtered_css( array $sel ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own stylesheet.
		$css = (string) file_get_contents( Plugin::path( 'assets/css/toolbar.css' ) );
		$css = str_replace(
			array( self::MAIN, self::CONTENT, self::EXCLUDE, 'url(../' ),
			array( $sel['main'], $sel['content'], $sel['skip'], 'url(' . Plugin::url( 'assets/' ) ),
			$css
		);
		return $css;
	}

	/**
	 * The theme colour tokens a colour scheme repoints, and the theme's root font size.
	 *
	 * @return string
	 */
	public static function token_css(): string {
		$surfaces = array( 'page', 'surface1', 'surface2', 'field', 'hover', 'text', 'link' );
		/**
		 * Theme colour tokens repointed to the scheme's colours while a scheme is chosen: custom property name =>
		 * one of page, surface1, surface2, field, hover, text, link.
		 *
		 * @param array<string, string> $map Default: the common theme.json presets, Twenty Twenty-One's and Astra's
		 *                                   variables, The Events Calendar's, and GeneratePress's.
		 */
		$map = apply_filters( 'jalt_a11y_colour_tokens', self::default_tokens() );
		$css = '';
		foreach ( (array) $map as $prop => $surface ) {
			if ( is_string( $prop ) && preg_match( '/^--[A-Za-z0-9_-]+$/D', $prop ) && in_array( $surface, $surfaces, true ) ) {
				$css .= $prop . ':var(--a11y-' . $surface . ');';
			}
		}
		$out = '' !== $css ? '@media (forced-colors: none){html[data-a11y-colour]{' . $css . '}}' : '';
		/**
		 * The theme's root font size as a percentage of the browser's, for themes that set one on <html> (for
		 * example 62.5%), so that text size scales it rather than replacing it.
		 *
		 * @param float $percent Default 100.
		 */
		$root = (float) apply_filters( 'jalt_a11y_root_font_size', 100.0 );
		if ( $root > 0 && 100.0 !== $root ) {
			$out .= 'html[data-a11y-size]{--a11y-root:' . rtrim( rtrim( sprintf( '%.4F', $root / 100 ), '0' ), '.' ) . '%}';
		}
		return $out . self::preset_size_css();
	}

	/**
	 * The theme's font-size presets scaled by the text size. Block themes size text through
	 * --wp--preset--font-size--* variables, often in px (fluid ones as a clamp() of px bounds and a rem + vw middle),
	 * which root scaling cannot move, nor the vw part of a fluid size. A preset with an absolute or viewport length
	 * becomes calc(<value> * var(--a11y-size) / 100), with its rem lengths first turned into px at 16px each (core's
	 * own conversion when it built the clamp()), so nothing is scaled twice by the root. A preset in rem or em only
	 * already follows the root and is left alone.
	 *
	 * @return string
	 */
	public static function preset_size_css(): string {
		if ( ! function_exists( 'wp_get_global_settings' ) || ! function_exists( 'wp_get_typography_font_size_value' ) ) {
			return '';
		}
		$by_slug = array();
		foreach ( (array) wp_get_global_settings( array( 'typography', 'fontSizes' ) ) as $presets ) {
			foreach ( (array) $presets as $preset ) {
				if ( is_array( $preset ) && isset( $preset['slug'], $preset['size'] ) && is_string( $preset['slug'] ) ) {
					// Later origins (default, theme, custom) override earlier ones, as in core.
					$by_slug[ _wp_to_kebab_case( $preset['slug'] ) ] = $preset;
				}
			}
		}
		$css = '';
		foreach ( $by_slug as $slug => $preset ) {
			$value = (string) wp_get_typography_font_size_value( $preset );
			if ( ! preg_match( '/^[a-z0-9-]+$/D', $slug ) || ! preg_match( '/^[0-9a-zA-Z.,()%+*\/\s-]+$/D', $value ) ) {
				continue;
			}
			if ( preg_match( '/(?<![\w.])\d*\.?\d+(px|pt|pc|in|cm|mm|q|vw|vh|vmin|vmax)\b/i', $value ) ) {
				$fixed = (string) preg_replace( '/(?<![\w.])(\d*\.?\d+)rem\b/', '($1 * 16px)', $value );
				$css  .= '--wp--preset--font-size--' . $slug . ':calc(' . $fixed . ' * var(--a11y-size, 100) / 100);';
			}
		}
		return '' !== $css ? 'html[data-a11y-size]{' . $css . '}' : '';
	}

	/**
	 * Default token map.
	 *
	 * @return array<string, string>
	 */
	public static function default_tokens(): array {
		return array(
			// Block themes (theme.json presets; names vary by theme).
			'--wp--preset--color--base'              => 'page',
			'--wp--preset--color--base-2'            => 'surface1',
			'--wp--preset--color--base-3'            => 'surface2',
			'--wp--preset--color--background'        => 'page',
			'--wp--preset--color--tertiary'          => 'surface1',
			'--wp--preset--color--contrast'          => 'text',
			'--wp--preset--color--contrast-2'        => 'text',
			'--wp--preset--color--contrast-3'        => 'text',
			'--wp--preset--color--foreground'        => 'text',
			'--wp--preset--color--primary'           => 'link',
			'--wp--preset--color--secondary'         => 'link',
			'--wp--preset--color--accent-1'          => 'surface2',
			'--wp--preset--color--accent-2'          => 'surface1',
			'--wp--preset--color--accent-3'          => 'link',
			'--wp--preset--color--accent-4'          => 'text',
			'--wp--preset--color--accent-5'          => 'surface1',
			'--wp--preset--color--accent-6'          => 'surface2',
			// Twenty Twenty-One.
			'--global--color-background'             => 'page',
			'--global--color-primary'                => 'text',
			'--global--color-secondary'              => 'text',
			'--button--color-text'                   => 'page',
			'--button--color-text-hover'             => 'text',
			'--button--color-background'             => 'text',
			'--button--color-background-hover'       => 'page',
			'--branding--color-link'                 => 'link',
			'--wp--style--color--link'               => 'link',
			// Astra.
			'--ast-global-color-0'                   => 'link',
			'--ast-global-color-1'                   => 'link',
			'--ast-global-color-2'                   => 'text',
			'--ast-global-color-3'                   => 'text',
			'--ast-global-color-4'                   => 'surface1',
			'--ast-global-color-5'                   => 'page',
			'--ast-global-color-6'                   => 'surface2',
			'--ast-global-color-7'                   => 'text',
			'--ast-global-color-8'                   => 'text',
			// The Events Calendar (its other colours derive from these).
			'--tec-color-background'                 => 'page',
			'--tec-color-background-secondary'       => 'surface1',
			'--tec-color-background-secondary-hover' => 'hover',
			'--tec-color-text-primary'               => 'text',
			'--tec-color-text-secondary'             => 'text',
			'--tec-color-accent-primary'             => 'link',
			'--tec-color-accent-secondary'           => 'text',
			'--tec-color-icon-primary'               => 'text',
			'--tec-color-icon-active'                => 'text',
			'--tec-color-event-icon'                 => 'text',
			// GeneratePress.
			'--contrast'                             => 'text',
			'--contrast-2'                           => 'text',
			'--contrast-3'                           => 'text',
			'--base'                                 => 'surface1',
			'--base-2'                               => 'surface2',
			'--base-3'                               => 'page',
			'--accent'                               => 'link',
		);
	}
}
