<?php
/**
 * The feature registry and every feature's validator, ranges and CSS output.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Feature\NumericFeature;
use JALT\Accessibility\Feature\Registry;
use JALT\Accessibility\Settings;

/**
 * Feature tests.
 */
class Test_Features extends A11y_TestCase {
	/**
	 * The registry holds the sixteen features in the panel's default order.
	 */
	public function test_registry_order(): void {
		$this->assertSame(
			array( 'size', 'font', 'lineheight', 'letterspacing', 'wordspacing', 'align', 'colour', 'narrow', 'links', 'images', 'guide', 'motion', 'read', 'saturation', 'focus', 'cursor' ),
			array_keys( Registry::all() )
		);
	}

	/**
	 * Spacing is one tile with three members; every other feature is its own tile.
	 */
	public function test_tiles(): void {
		$tiles = Registry::tiles( array_keys( Registry::all() ) );
		$this->assertSame( array( 'lineheight', 'letterspacing', 'wordspacing' ), $tiles['spacing'] );
		$this->assertCount( 14, $tiles );
		$this->assertSame( array_keys( $tiles )[2], 'spacing', 'the spacing tile takes its first member\'s place' );
	}

	/**
	 * Only features with more than one row of controls open a detail view; line width's single stepper, like every
	 * short list, opens in a drawer under its tile.
	 */
	public function test_kinds(): void {
		$detail = array( 'size', 'font', 'lineheight', 'letterspacing', 'wordspacing', 'colour' );
		foreach ( Registry::all() as $id => $f ) {
			$this->assertSame( in_array( $id, $detail, true ) ? 'detail' : 'drawer', $f->kind(), $id );
		}
	}

	/**
	 * The links option without an enhancement is "Standard", as for the cursor and the focus ring: "Off" read as
	 * turning links off, and it need not be the site default.
	 */
	public function test_standard_labels(): void {
		foreach ( array( 'links', 'cursor', 'focus' ) as $id ) {
			$this->assertSame( 'Standard', Registry::get( $id )->value_label( 'off' ), $id );
		}
	}

	/**
	 * Listed values per feature, the first being the default.
	 *
	 * @return array<string, array{0: string, 1: string[]}>
	 */
	public static function lists(): array {
		return array(
			'align'      => array( 'align', array( 'default', 'left', 'center', 'right', 'justify' ) ),
			'links'      => array( 'links', array( 'off', 'underline', 'outline', 'highlight' ) ),
			'images'     => array( 'images', array( 'off', 'hide', 'dim' ) ),
			'guide'      => array( 'guide', array( 'off', 'ruler', 'mask' ) ),
			'motion'     => array( 'motion', array( 'off', 'on' ) ),
			'read'       => array( 'read', array( 'off', 'on' ) ),
			'saturation' => array( 'saturation', array( 'off', 'low', 'grey', 'high' ) ),
			'focus'      => array( 'focus', array( 'off', 'ring', 'thick' ) ),
			'cursor'     => array( 'cursor', array( 'off', 'large', 'xlarge' ) ),
			'font'       => array( 'font', array( 'default', 'sans', 'serif', 'mono', 'readable', 'lexend', 'dyslexic', 'comic', 'jagothic', 'jamincho', 'jakyokasho' ) ),
			'colour'     => array( 'colour', array( 'default', 'highcontrast', 'yellowblack', 'blackwhite', 'cream', 'dark', 'custom' ) ),
		);
	}

	/**
	 * Every listed value validates, nothing else does, and each has a label.
	 *
	 * @dataProvider lists
	 * @param string   $id     Feature id.
	 * @param string[] $values Expected values.
	 */
	public function test_list_validators( string $id, array $values ): void {
		$f = Registry::get( $id );
		$this->assertSame( $values, $f->values() );
		$this->assertSame( $values[0], $f->default() );
		foreach ( $values as $v ) {
			$this->assertTrue( $f->validate( $v ), "$id accepts $v" );
			$this->assertNotSame( '', $f->value_label( $v ) );
		}
		foreach ( array( '', 'OFF', ' off', 'off ', 'x', '<script>', '1', 'default;color:red', "on\n" ) as $bad ) {
			$this->assertFalse( $f->validate( $bad ), "$id refuses " . var_export( $bad, true ) );
		}
		$this->assertSame( array(), $f->css_properties( 'nonsense' ) );
	}

	/**
	 * The labels the panel shows, as in the Moodle plugin.
	 */
	public function test_labels(): void {
		$this->assertSame( 'Hidden, alt text shown', Registry::get( 'images' )->value_label( 'hide' ) );
		$this->assertSame( 'OpenDyslexic Alta', Registry::get( 'font' )->value_label( 'dyslexic' ) );
		$this->assertSame( 'Stopped', Registry::get( 'motion' )->value_label( 'on' ) );
		$this->assertSame( '150%', Registry::get( 'size' )->value_label( '150' ) );
		$this->assertSame( '70 characters', Registry::get( 'narrow' )->value_label( '70' ) );
		$this->assertSame( 'Full width', Registry::get( 'narrow' )->value_label( 'off' ) );
		$this->assertSame( '1.5', Registry::get( 'lineheight' )->value_label( '150' ) );
		$this->assertSame( '-0.05', Registry::get( 'letterspacing' )->value_label( '-5' ) );
		$this->assertSame( 'Site default', Registry::get( 'wordspacing' )->value_label( 'default' ) );
	}

	/**
	 * NumericFeature ranges: [id, step, max, min unlimited, min non-negative, start, default].
	 *
	 * @return array<string, array{0: string, 1: int, 2: int, 3: int, 4: int, 5: int, 6: string}>
	 */
	public static function ranges(): array {
		return array(
			'size'          => array( 'size', 10, 1000, 1, 10, 100, '100' ),
			'lineheight'    => array( 'lineheight', 10, 1000, 0, 100, 150, 'default' ),
			'letterspacing' => array( 'letterspacing', 1, 500, -500, 0, 0, 'default' ),
			'wordspacing'   => array( 'wordspacing', 2, 1000, -1000, 0, 0, 'default' ),
			'narrow'        => array( 'narrow', 5, 300, 1, 10, 95, 'off' ),
		);
	}

	/**
	 * Steps, ranges and limits under both site settings.
	 *
	 * @dataProvider ranges
	 * @param string $id      Feature id.
	 * @param int    $step    Step.
	 * @param int    $max     Largest value.
	 * @param int    $min_u   Smallest value, unlimited.
	 * @param int    $min_n   Smallest value, non-negative.
	 * @param int    $start   Where stepping starts.
	 * @param string $initial Default value.
	 */
	public function test_numeric_ranges( string $id, int $step, int $max, int $min_u, int $min_n, int $start, string $initial ): void {
		$f = Registry::get( $id );
		$this->assertInstanceOf( NumericFeature::class, $f );
		$this->assertSame( $initial, $f->default() );
		$this->assertSame( $step, $f->stepper()['step'] );
		$this->assertSame( $start, $f->stepper()['start'] );
		$this->assertSame( 'narrow' === $id, $f->stepper()['defaultismax'] );

		// Unlimited (the default setting).
		$this->assertSame( $min_u, $f->min() );
		$this->assertSame( $max, $f->max() );
		$this->assertTrue( $f->validate( (string) $min_u ) );
		$this->assertTrue( $f->validate( (string) $max ) );
		$this->assertFalse( $f->validate( (string) ( $min_u - 1 ) ) );
		$this->assertFalse( $f->validate( (string) ( $max + 1 ) ) );
		$this->assertTrue( $f->validate( $initial ) );

		// Non-negative.
		$this->settings( array( 'limits' => Settings::NONNEGATIVE ) );
		$this->assertSame( $min_n, $f->min() );
		$this->assertTrue( $f->validate( (string) $min_n ) );
		$this->assertFalse( $f->validate( (string) ( $min_n - 1 ) ) );
		$this->assertTrue( $f->stepper()['nonnegative'] );
	}

	/**
	 * NumericFeature values must be canonical integer strings of at most four digits.
	 */
	public function test_numeric_format(): void {
		$f = Registry::get( 'letterspacing' );
		foreach ( array( '-0', '007', '+5', '1.5', '1e2', ' 12', '12 ', '12345', '', "12\n", '١٢' ) as $bad ) {
			$this->assertFalse( $f->validate( $bad ), var_export( $bad, true ) );
		}
		$this->assertTrue( $f->validate( '0' ) );
		$this->assertTrue( $f->validate( '-12' ) );
	}

	/**
	 * The WCAG 1.4.12 text spacing values are in range: line height 1.5, letter 0.12em, word 0.16em.
	 */
	public function test_wcag_spacing_values(): void {
		$this->assertSame( array( '--a11y-lh' => '1.5' ), Registry::get( 'lineheight' )->css_properties( '150' ) );
		$this->assertSame( array( '--a11y-ls' => '0.12em' ), Registry::get( 'letterspacing' )->css_properties( '12' ) );
		$this->assertSame( array( '--a11y-ws' => '0.16em' ), Registry::get( 'wordspacing' )->css_properties( '16' ) );
		$this->assertSame( array( '--a11y-size' => '150' ), Registry::get( 'size' )->css_properties( '150' ) );
		$this->assertSame( array( '--a11y-measure' => '70ch' ), Registry::get( 'narrow' )->css_properties( '70' ) );
		$this->assertSame( array(), Registry::get( 'narrow' )->css_properties( 'off' ) );
		$this->assertSame( array(), Registry::get( 'size' )->css_properties( '100' ) );
		$this->assertSame( array(), Registry::get( 'size' )->css_properties( '100000' ) );
	}

	/**
	 * Font stacks are constants, and only allowlisted fonts emit one.
	 */
	public function test_font_stacks(): void {
		$font = Registry::get( 'font' );
		$css  = $font->css_properties( 'dyslexic' );
		$this->assertSame( 'jalt_a11y_dyslexic, system-ui, sans-serif', $css['--a11y-font'] );
		$this->assertStringContainsString( 'BIZ UDPGothic', $font->css_properties( 'jagothic' )['--a11y-font'] );
		$this->assertSame( array(), $font->css_properties( 'default' ) );
		$this->assertSame( array(), $font->css_properties( 'up_missing' ) );
		foreach ( $font->values() as $v ) {
			foreach ( $font->css_properties( $v ) as $stack ) {
				$this->assertDoesNotMatchRegularExpression( '/[;{}<>]/', $stack );
			}
		}
	}

	/**
	 * The admin can restrict the built-in fonts; a removed font is no longer a valid value.
	 */
	public function test_fonts_available(): void {
		$this->settings( array( 'fonts' => array( 'dyslexic', 'mono' ) ) );
		$this->assertSame( array( 'default', 'mono', 'dyslexic' ), Registry::get( 'font' )->values() );
		$this->assertFalse( Registry::get( 'font' )->validate( 'lexend' ) );
	}

	/**
	 * Site colour schemes become values site_<n>, named by the admin; schemes under 7:1 are skipped.
	 */
	public function test_site_schemes(): void {
		$this->settings(
			array(
				'schemes' => wp_json_encode(
					array(
						array(
							'name' => 'Forest',
							'bg'   => '#0b1d12',
							'text' => '#f2f7f3',
							'link' => '#ffe9a0',
						),
						array(
							'name' => 'Grey',
							'bg'   => '#777777',
							'text' => '#888888',
							'link' => '#999999',
						),
					)
				),
			)
		);
		$colour = Registry::get( 'colour' );
		$this->assertTrue( $colour->validate( 'site_0' ) );
		$this->assertFalse( $colour->validate( 'site_1' ) );
		$this->assertSame( 'Forest', $colour->value_label( 'site_0' ) );
	}
}
