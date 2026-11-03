<?php
/**
 * The stylesheet: rule-level checks of what each feature may and may not touch.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Stylesheet;

/**
 * Stylesheet tests.
 */
class Test_Styles extends A11y_TestCase {
	/**
	 * The stylesheet without comments.
	 *
	 * @return string
	 */
	private static function css(): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own file.
		$css = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/toolbar.css' );
		return (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	}

	/**
	 * Every rule's selector whose text contains a needle, with its declarations.
	 *
	 * @param string $needle e.g. 'data-a11y-align'.
	 * @return array<int, array{0: string, 1: string}> [selector, body]
	 */
	private static function rules( string $needle ): array {
		preg_match_all( '/([^{}]+)\{([^{}]*)\}/', self::css(), $m, PREG_SET_ORDER );
		$out = array();
		foreach ( $m as $rule ) {
			if ( str_contains( $rule[1], $needle ) ) {
				$out[] = array( trim( $rule[1] ), $rule[2] );
			}
		}
		return $out;
	}

	/**
	 * Each feature attribute whose rules must never reach the panel, the launcher, the read bar or the guide.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function excluded(): array {
		return array(
			'align'  => array( 'data-a11y-align' ),
			'narrow' => array( 'data-a11y-narrow' ),
			'links'  => array( 'data-a11y-links' ),
			'images' => array( 'data-a11y-images' ),
		);
	}

	/**
	 * Alignment, line width, links and images exclude the plugin's UI and the admin bar, in every selector.
	 *
	 * @dataProvider excluded
	 * @param string $attr Attribute.
	 */
	public function test_ui_excluded( string $attr ): void {
		$rules = self::rules( $attr );
		$this->assertNotEmpty( $rules );
		foreach ( $rules as list( $selector ) ) {
			foreach ( preg_split( '/,\s*(?=html\[)/', $selector ) as $one ) {
				foreach ( array( '.ja11y-panel *', '.ja11y-launcher *', '.ja11y-readbar *', '.ja11y-guide *', '#wpadminbar *' ) as $ui ) {
					$this->assertStringContainsString( $ui, $one, "$attr: $one" );
				}
			}
		}
	}

	/**
	 * The guide overlay is never focusable or clickable and sits below the panel.
	 */
	public function test_guide(): void {
		$guide = self::rules( '.ja11y-guide {' === '' ? '' : '.ja11y-guide' );
		$base  = array_values( array_filter( $guide, static fn( array $r ): bool => '.ja11y-guide' === $r[0] ) );
		$this->assertCount( 1, $base );
		$this->assertStringContainsString( 'pointer-events: none', $base[0][1] );
		$this->assertStringContainsString( 'z-index: 99980', $base[0][1] );
		$panel = array_values( array_filter( self::rules( '.ja11y-panel' ), static fn( array $r ): bool => '.ja11y-panel' === $r[0] ) );
		$this->assertStringContainsString( 'z-index: 99990', $panel[0][1] );
	}

	/**
	 * The panel follows the user's font, spacing, colours, focus ring, cursor and motion: those rules do not
	 * exclude it (only the spacing previews and the launcher and guide).
	 */
	public function test_panel_follows(): void {
		foreach ( array( 'data-a11y-font', 'data-a11y-letterspacing', 'data-a11y-wordspacing', 'data-a11y-focus', 'data-a11y-cursor', 'data-a11y-motion' ) as $attr ) {
			foreach ( self::rules( $attr ) as list( $selector ) ) {
				$this->assertStringNotContainsString( '.ja11y-panel *', $selector, $attr );
			}
		}
		// Line height applies to the panel; the paragraph spacing it brings does not.
		$lh = self::rules( 'data-a11y-lineheight' );
		$this->assertStringNotContainsString( '.ja11y-panel *', $lh[0][0] );
		$this->assertStringContainsString( 'margin-block-end', $lh[1][1] );
		$this->assertStringContainsString( '.ja11y-panel *', $lh[1][0] );
	}

	/**
	 * Dim is not doubled on <picture> (opacity multiplies), and the background-image rules exist for both modes.
	 */
	public function test_images(): void {
		foreach ( self::rules( 'data-a11y-images="dim"' ) as list( $selector, $body ) ) {
			if ( str_contains( $body, 'opacity: 0.4' ) ) {
				$this->assertStringNotContainsString( 'picture', $selector );
			}
		}
		$hide = implode( "\n", array_column( self::rules( 'data-a11y-images="hide"' ), 0 ) );
		$this->assertStringContainsString( '[style*="background" i][style*="url(" i]', $hide );
		$dim = self::rules( '[style*="url(" i]):where(:not(:hover' );
		$this->assertCount( 1, $dim );
		$this->assertStringContainsString( 'box-shadow: inset 0 0 0 100vmax color-mix(in srgb, var(--a11y-page', $dim[0][1] );
		$this->assertStringContainsString( '60%', $dim[0][1] );
		// The alt text span shows only after a hidden image.
		$alt = self::rules( '+ .ja11y-alt' );
		$this->assertCount( 1, $alt );
		$this->assertStringContainsString( 'data-a11y-images="hide"', $alt[0][0] );
	}

	/**
	 * Every colour-scheme rule is inside @media (forced-colors: none), and authored inline colours lose.
	 */
	public function test_colours(): void {
		$css = self::css();
		$this->assertMatchesRegularExpression( '/@media \(forced-colors: none\) \{\s*html\[data-a11y-colour\]/', $css );
		$outside = (string) preg_replace( '/@media \(forced-colors: none\) \{(?:[^{}]*\{[^{}]*\})*\s*\}/', '', $css );
		$this->assertStringNotContainsString( 'html[data-a11y-colour] body', str_replace( 'html[data-a11y-colour][data-a11y-links="highlight"] body', '', $outside ) );
		$authored = self::rules( ':is([style*="color" i], [style*="background" i], font[color], [bgcolor])' );
		$this->assertCount( 1, $authored );
		$this->assertStringContainsString( 'color: var(--a11y-text) !important', $authored[0][1] );
		$this->assertStringContainsString( 'background-color: transparent !important', $authored[0][1] );
		$this->assertStringContainsString( '.entry-content', $authored[0][0] );
		// Media, maths and the panel's previews are never recoloured. The cover-block overlay rule is the exception:
		// it targets only the overlay, which no preview contains.
		foreach ( self::rules( 'html[data-a11y-colour] body :where(' ) as list( $selector ) ) {
			if ( str_contains( $selector, '.wp-block-cover__background' ) ) {
				continue;
			}
			$this->assertStringContainsString( '.ja11y-sample *', $selector );
		}
	}

	/**
	 * Saturation is on <html> only and inside forced-colors: none; focus and motion values as specified.
	 */
	public function test_minor_features(): void {
		foreach ( array(
			'low'  => 'saturate(0.5)',
			'grey' => 'grayscale(1)',
			'high' => 'saturate(1.8)',
		) as $v => $filter ) {
			$r = self::rules( 'html[data-a11y-saturation="' . $v . '"]' );
			$this->assertSame( 'html[data-a11y-saturation="' . $v . '"]', $r[0][0] );
			$this->assertStringContainsString( "filter: $filter", $r[0][1] );
		}
		$this->assertStringContainsString( 'outline: 3px solid #000 !important', self::rules( 'data-a11y-focus="ring"' )[0][1] );
		$this->assertStringContainsString( 'box-shadow: 0 0 0 9px #fff !important', self::rules( 'data-a11y-focus="thick"' )[0][1] );
		$this->assertStringContainsString( 'url(../images/cursor.svg) 4 4', self::rules( 'data-a11y-cursor="large"' )[0][1] );
		$this->assertStringContainsString( 'url(../images/cursor-xlarge.svg) 8 8', self::rules( 'data-a11y-cursor="xlarge"' )[0][1] );
		$this->assertStringContainsString( 'scroll-behavior: auto', self::rules( 'html[data-a11y-motion="on"]' )[0][1] );
		$this->assertStringContainsString( 'animation-duration: 0.001ms', self::rules( 'html[data-a11y-motion="on"] *' )[0][1] );
	}

	/**
	 * Every selector list the filters can replace appears in the file exactly as the constants say, and a filter
	 * swaps it (with relative URLs made absolute).
	 */
	public function test_filtered_selectors(): void {
		$raw = self::css();
		$this->assertStringContainsString( ':is(' . Stylesheet::MAIN . ',', $raw );
		$this->assertStringContainsString( ':is(' . Stylesheet::CONTENT . ')', $raw );
		$this->assertStringContainsString( Stylesheet::EXCLUDE, $raw );
		$this->assertSame( Stylesheet::MAIN, Stylesheet::selectors()['main'] );

		$filter = static fn(): array => array( '#content-area', 'bad{selector}' );
		add_filter( 'jalt_a11y_main_selectors', $filter );
		$sel    = Stylesheet::selectors();
		$this->assertSame( '#content-area', $sel['main'] );
		$css = Stylesheet::filtered_css( $sel );
		$this->assertStringNotContainsString( Stylesheet::MAIN, $css );
		$this->assertStringContainsString( ':is(#content-area,', $css );
		$this->assertStringNotContainsString( 'url(../', $css );
		remove_filter( 'jalt_a11y_main_selectors', $filter );
	}

	/**
	 * The theme token map is filterable and only emits valid property names mapped to scheme colours.
	 */
	public function test_tokens(): void {
		$css = Stylesheet::token_css();
		$this->assertStringContainsString( '@media (forced-colors: none){html[data-a11y-colour]{', $css );
		$this->assertStringContainsString( '--wp--preset--color--base:var(--a11y-page);', $css );
		$filter = static fn(): array => array(
			'--brand'    => 'link',
			'--x;}body{' => 'page',
			'--evil'     => 'red',
		);
		add_filter( 'jalt_a11y_colour_tokens', $filter );
		$this->assertStringStartsWith( '@media (forced-colors: none){html[data-a11y-colour]{--brand:var(--a11y-link);}}', Stylesheet::token_css() );
		$this->assertStringNotContainsString( 'body{', Stylesheet::token_css() );
		remove_filter( 'jalt_a11y_colour_tokens', $filter );
		$root = static fn(): float => 62.5;
		add_filter( 'jalt_a11y_root_font_size', $root );
		$this->assertStringContainsString( 'html[data-a11y-size]{--a11y-root:0.625%}', Stylesheet::token_css() );
		remove_filter( 'jalt_a11y_root_font_size', $root );
	}

	/**
	 * Font-size presets in absolute units, and every fluid one, scale with the text size; fixed rem presets (which
	 * follow the root already) do not.
	 */
	public function test_preset_sizes(): void {
		$presets = static function ( WP_Theme_JSON_Data $data ): WP_Theme_JSON_Data {
			return $data->update_with(
				array(
					'version'  => 2,
					'settings' => array(
						'typography' => array(
							'fluid'     => true,
							'fontSizes' => array(
								array(
									'slug'  => 'px-size',
									'size'  => '20px',
									'fluid' => false,
								),
								array(
									'slug'  => 'fluid-size',
									'size'  => '22px',
									'fluid' => array(
										'min' => '18px',
										'max' => '22px',
									),
								),
								array(
									'slug'  => 'rem-fluid',
									'size'  => '1.5rem',
									'fluid' => array(
										'min' => '1.125rem',
										'max' => '1.5rem',
									),
								),
								array(
									'slug'  => 'rem-size',
									'size'  => '1.25rem',
									'fluid' => false,
								),
							),
						),
					),
				)
			);
		};
		add_filter( 'wp_theme_json_data_theme', $presets );
		wp_clean_theme_json_cache();
		$css = Stylesheet::preset_size_css();
		remove_filter( 'wp_theme_json_data_theme', $presets );
		wp_clean_theme_json_cache();

		$this->assertStringStartsWith( 'html[data-a11y-size]{', $css );
		$this->assertStringContainsString( '--wp--preset--font-size--px-size:calc(20px * var(--a11y-size, 100) / 100);', $css );
		$this->assertMatchesRegularExpression( '/--wp--preset--font-size--fluid-size:calc\\(clamp\\(18px, \\([0-9.]+ \\* 16px\\) \\+ [^;]*, 22px\\) \\* var\\(--a11y-size, 100\\) \\/ 100\\);/', $css );
		$this->assertDoesNotMatchRegularExpression( '/\\d(\\.\\d+)?rem\\b/', $css, 'rem lengths become px, so the root does not scale them again' );
		// A fluid rem preset scales too (its vw part does not follow the root); a fixed rem one is left to the root.
		$this->assertMatchesRegularExpression( '/--wp--preset--font-size--rem-fluid:calc\\(clamp\\(\\(1\\.125 \\* 16px\\), [^;]*vw[^;]* \\* var\\(--a11y-size, 100\\) \\/ 100\\);/', $css );
		$this->assertStringNotContainsString( 'rem-size', $css );
	}

	/**
	 * Under a colour scheme, buttons take the scheme's link and page colours as a pair (a filled button's background
	 * follows the theme tokens, so its text must follow too); outline buttons keep a transparent background.
	 */
	public function test_button_colours(): void {
		$filled = self::rules( 'html[data-a11y-colour] body :where(.wp-element-button, .wp-block-button__link, .wp-block-search__button' );
		$this->assertCount( 1, $filled );
		$this->assertStringContainsString( 'background-color: var(--a11y-link) !important', $filled[0][1] );
		$this->assertStringContainsString( 'color: var(--a11y-page) !important', $filled[0][1] );
		$this->assertStringContainsString( '.ja11y-panel *', $filled[0][0] );
		$outline = self::rules( 'html[data-a11y-colour] body :where(.is-style-outline > .wp-block-button__link' );
		$this->assertCount( 1, $outline );
		$this->assertStringContainsString( 'background-color: transparent !important', $outline[0][1] );
		$this->assertStringContainsString( 'color: var(--a11y-link) !important', $outline[0][1] );
	}

	/**
	 * Max Mega Menu and idea-flow's table of contents take the scheme's surfaces, and the menu's sub-menu openers
	 * (links with role="button") stay links rather than filled buttons.
	 */
	public function test_menu_and_toc_surfaces(): void {
		$raised = self::rules( 'html[data-a11y-colour] body :where(.has-background, .card, .widget, aside, .sidebar, .widget-area, table,' );
		$this->assertCount( 1, $raised );
		foreach ( array( '.mega-sub-menu', '.mega-menu-toggle.mega-menu-open + .max-mega-menu', '#dynamic-toc' ) as $sel ) {
			$this->assertStringContainsString( $sel, $raised[0][0] );
		}
		$bars = self::rules( 'html[data-a11y-colour] body :where(.site-header' );
		$this->assertCount( 1, $bars );
		$this->assertStringContainsString( '.mega-menu-wrap', $bars[0][0] );
		$filled = self::rules( 'html[data-a11y-colour] body :where(.wp-element-button, .wp-block-button__link, .wp-block-search__button' );
		$this->assertStringContainsString( 'a[role="button"]:not(.mega-menu-link)', $filled[0][0] );
		$links = self::rules( 'html[data-a11y-colour] body :where(a.mega-menu-link)' );
		$this->assertCount( 1, $links );
		$this->assertStringContainsString( 'background-color: transparent !important', $links[0][1] );
		$this->assertStringContainsString( 'color: var(--a11y-link) !important', $links[0][1] );
		$open = self::rules( 'li.mega-toggle-on > a.mega-menu-link' );
		$this->assertCount( 1, $open );
		$this->assertStringContainsString( 'var(--a11y-hover)', $open[0][1] );
	}

	/**
	 * The Events Calendar's list-widget rows take the surface tiers, its colour variables follow the scheme, and a
	 * page container (article, .hentry) inside a raised surface does not paint a page-coloured box.
	 */
	public function test_events_calendar(): void {
		$raised = self::rules( 'html[data-a11y-colour] body :where(.has-background, .card, .widget, aside, .sidebar, .widget-area, table,' );
		$this->assertStringContainsString( '.tribe-events-widget-events-list__event-row', $raised[0][0] );
		$even = self::rules( '.tribe-events-widget-events-list__event-row:nth-child(even)' );
		$this->assertCount( 1, $even );
		$this->assertStringContainsString( 'var(--a11y-surface2)', $even[0][1] );
		$nested = self::rules( ':where(article, .hentry, .entry-content, .wp-block-post-content)' );
		$this->assertCount( 1, $nested );
		$this->assertStringContainsString( 'background-color: transparent !important', $nested[0][1] );
		$tokens = Stylesheet::default_tokens();
		$this->assertSame( 'page', $tokens['--tec-color-background'] );
		$this->assertSame( 'text', $tokens['--tec-color-text-primary'] );
		$this->assertSame( 'link', $tokens['--tec-color-accent-primary'] );
	}

	/**
	 * Line width reaches text outside <main> (front-page templates) but not the site header, footer or navigation.
	 */
	public function test_line_width_scope(): void {
		$rules = self::rules( 'html[data-a11y-narrow] body :where(p,' );
		$this->assertCount( 1, $rules );
		$this->assertStringNotContainsString( 'main', $rules[0][0] );
		foreach ( array( 'nav *', 'header.wp-block-template-part *', 'footer.wp-block-template-part *', '.site-header *' ) as $skip ) {
			$this->assertStringContainsString( $skip, $rules[0][0] );
		}
	}

	/**
	 * Under a scheme, hovered and focused menu items take the hover surface, The Events Calendar's filled buttons
	 * are filled buttons, and placeholders take the text colour; a highlighted link's icons and current-item
	 * underline follow its text; the large cursor applies over every control but text entry.
	 */
	public function test_usability_review(): void {
		$menu = self::rules( ':where(.menu-item > a, .page_item > a, .wp-block-navigation-item__content):where(:hover, :focus-visible)' );
		$this->assertCount( 1, $menu );
		$this->assertStringContainsString( 'background-color: var(--a11y-hover) !important', $menu[0][1] );
		$buttons = self::rules( 'html[data-a11y-colour] body :where(.wp-element-button, .wp-block-button__link, .wp-block-search__button,' );
		$this->assertStringContainsString( '.tribe-common-c-btn', $buttons[0][0] );
		$placeholder = self::rules( '::placeholder' );
		$this->assertCount( 1, $placeholder );
		$this->assertStringContainsString( 'color: var(--a11y-text) !important', $placeholder[0][1] );

		$icons = self::rules( 'html[data-a11y-links="highlight"] body :where(a:not(.wp-element-button, .wp-block-button__link, .button, .btn, [role="button"]) :is(i, svg' );
		$this->assertCount( 1, $icons );
		$this->assertStringContainsString( 'color: inherit !important', $icons[0][1] );
		$current = self::rules( '.current-menu-item > a' );
		$current = array_values( array_filter( $current, fn( $r ) => str_contains( $r[0], 'data-a11y-links="highlight"' ) ) );
		$this->assertCount( 1, $current );
		$this->assertStringContainsString( 'border-bottom-color: currentcolor !important', $current[0][1] );

		foreach ( array( 'large', 'xlarge' ) as $size ) {
			$rules = self::rules( 'data-a11y-cursor="' . $size . '"' );
			$this->assertCount( 1, $rules, $size );
			// Text entry keeps its cursor; selects, checkboxes, radios and buttons are no longer left out.
			$this->assertStringContainsString( 'textarea', $rules[0][0] );
			$this->assertStringContainsString( '[type="checkbox"]', $rules[0][0] );
			$this->assertStringNotContainsString( 'select', $rules[0][0] );
			$this->assertStringNotContainsString( '*:not(input,', $rules[0][0] );
		}
	}
}
