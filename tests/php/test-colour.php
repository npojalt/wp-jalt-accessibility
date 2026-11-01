<?php
/**
 * The colour engine: WCAG contrast, OKLCH, the surface ramp and the 7:1 adjustment.
 *
 * Expected values from tests/fixtures/colour.json, which tests/js/colour.test.js checks against the browser engine
 * too, so the two implementations agree.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Colour\Adjust;
use JALT\Accessibility\Colour\Contrast;
use JALT\Accessibility\Colour\Oklch;
use JALT\Accessibility\Colour\Scheme;

/**
 * Colour tests.
 */
class Test_Colour extends A11y_TestCase {
	/**
	 * The shared fixtures.
	 *
	 * @return array<string, mixed>
	 */
	private static function fixtures(): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local fixture.
		return json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/colour.json' ), true );
	}

	/**
	 * Known WCAG pairs to two decimals, both ways round.
	 */
	public function test_ratio(): void {
		foreach ( self::fixtures()['ratios'] as list( $fg, $bg, $expected ) ) {
			$this->assertEqualsWithDelta( $expected, Contrast::ratio( $fg, $bg ), 0.01, "$fg on $bg" );
			$this->assertEqualsWithDelta( $expected, Contrast::ratio( $bg, $fg ), 0.01, "$bg on $fg" );
		}
	}

	/**
	 * Invalid input never reaches the maths, including a value with a trailing newline.
	 */
	public function test_normalise(): void {
		$this->assertSame( '#aabbcc', Contrast::normalise( '#ABC' ) );
		$this->assertSame( '#0b4f8a', Contrast::normalise( '#0B4F8A' ) );
		foreach ( array( 'red', '#12345', '#12345g', '#123456;color:red', "#123456\n", "#abc\n", '123456', '' ) as $bad ) {
			$this->assertNull( Contrast::normalise( $bad ), var_export( $bad, true ) );
		}
	}

	/**
	 * The worst ratio is the minimum over the backgrounds.
	 */
	public function test_worst(): void {
		$this->assertEqualsWithDelta( 3.92, Contrast::worst( '#0f6cbf', array( '#ffffff', '#000000' ) ), 0.01 );
	}

	/**
	 * OKLCH round-trips within one step per channel.
	 */
	public function test_oklch_roundtrip(): void {
		foreach ( array( '#3a6ea5', '#fbf3df', '#14202b', '#ffff00', '#000000', '#ffffff', '#ff0000', '#00ffff' ) as $hex ) {
			$back = Oklch::to_hex( Oklch::from_hex( $hex ) );
			foreach ( array( 1, 3, 5 ) as $i ) {
				$this->assertLessThanOrEqual( 1, abs( hexdec( substr( $hex, $i, 2 ) ) - hexdec( substr( $back, $i, 2 ) ) ), $hex );
			}
		}
	}

	/**
	 * Light pages step darker, dark pages step lighter; the mode follows luminance 0.18.
	 */
	public function test_ramp_direction(): void {
		$light = Adjust::ramp( '#fbf3df' );
		$this->assertLessThan( Contrast::luminance( '#fbf3df' ), Contrast::luminance( $light['surface2'] ) );
		$this->assertSame( '#fbf3df', $light['field'] );
		$dark = Adjust::ramp( '#14202b' );
		$this->assertGreaterThan( Contrast::luminance( '#14202b' ), Contrast::luminance( $dark['surface2'] ) );
		$this->assertSame( 'light', Adjust::mode( '#fbf3df' ) );
		$this->assertSame( 'dark', Adjust::mode( '#000000' ) );
		// #777777 has luminance 0.184, #757575 0.178: the boundary is 0.18.
		$this->assertSame( 'light', Adjust::mode( '#777777' ) );
		$this->assertSame( 'dark', Adjust::mode( '#757575' ) );
	}

	/**
	 * Every preset reaches 7:1 for text and links on every shade, and keeps its tiers distinct.
	 */
	public function test_presets_pass_on_every_shade(): void {
		foreach ( Scheme::presets() as $id => $s ) {
			$this->assertGreaterThanOrEqual( Contrast::AAA, $s->worst_text(), "$id text" );
			$this->assertGreaterThanOrEqual( Contrast::AAA, $s->worst_link(), "$id link" );
			$this->assertGreaterThanOrEqual( 4, count( array_unique( $s->ramp ) ), "$id ramp has distinct shades" );
			$this->assertCount( 3, array_unique( array( $s->ramp['page'], $s->ramp['surface1'], $s->ramp['surface2'] ) ), "$id tiers distinct" );
			$this->assertGreaterThanOrEqual( 1.15, Contrast::ratio( $s->ramp['page'], $s->ramp['surface2'] ), "$id page vs surface2" );
		}
	}

	/**
	 * Known inputs give the expected expanded schemes (fixtures shared with the JavaScript engine).
	 */
	public function test_schemes_match_fixtures(): void {
		foreach ( self::fixtures()['schemes'] as $case ) {
			$s = Scheme::custom( $case['bg'], $case['text'], $case['link'], $case['exact'] );
			$this->assertSame( $case['vars'], $s->vars(), wp_json_encode( $case ) );
		}
	}

	/**
	 * White text on a mid blue: the background darkens until 7:1 holds, keeping its hue.
	 */
	public function test_auto_adjust_moves_background(): void {
		$s = Scheme::custom( '#3a6ea5', '#ffffff', '#ffe08a', false );
		$this->assertGreaterThanOrEqual( Contrast::AAA, $s->worst_text() );
		$this->assertGreaterThanOrEqual( Contrast::AAA, $s->worst_link() );
		$this->assertLessThan( Contrast::luminance( '#3a6ea5' ), Contrast::luminance( $s->ramp['page'] ) );
		$this->assertEqualsWithDelta( Oklch::from_hex( '#3a6ea5' )[2], Oklch::from_hex( $s->ramp['page'] )[2], 6.0, 'hue kept' );
		$this->assertFalse( $s->exact );
	}

	/**
	 * Dark text on a mid blue: the background lightens.
	 */
	public function test_auto_adjust_dark_text(): void {
		$s = Scheme::custom( '#3a6ea5', '#1d2125', '#0b4f8a', false );
		$this->assertGreaterThanOrEqual( Contrast::AAA, $s->worst_text() );
		$this->assertGreaterThan( Contrast::luminance( '#3a6ea5' ), Contrast::luminance( $s->ramp['page'] ) );
	}

	/**
	 * Exact colours are kept as given, even under 7:1, and flagged as low contrast.
	 */
	public function test_exact_keeps_colours(): void {
		$s = Scheme::custom( '#3a6ea5', '#1d2125', '#ffe08a', true );
		$this->assertSame( '#3a6ea5', $s->ramp['page'] );
		$this->assertSame( '#1d2125', $s->text );
		$this->assertTrue( $s->exact );
		$this->assertLessThan( Contrast::AAA, $s->worst_text() );
		$this->assertTrue( $s->low_contrast() );
		$this->assertSame( 1, $s->vars()[8] );
	}

	/**
	 * Below 1.5:1 is refused even when exact; invalid hex is refused.
	 */
	public function test_refusals(): void {
		foreach ( array( array( '#ffffff', '#fafafa', '#0000c0', true ), array( '#fff;}', '#000000', '#0000c0', false ), array( '#ffffff', '#000000', 'blue', false ) ) as $args ) {
			try {
				Scheme::custom( ...$args );
				$this->fail( 'Refused: ' . wp_json_encode( $args ) );
			} catch ( InvalidArgumentException $e ) {
				$this->assertNotSame( '', $e->getMessage() );
			}
		}
	}

	/**
	 * Site schemes must reach 7:1 as given (they are not adjusted).
	 */
	public function test_site_scheme(): void {
		$this->assertSame( '#0b1d12', Scheme::site( 'site_0', '#0b1d12', '#f2f7f3', '#ffe9a0' )->ramp['page'] );
		$this->assertFalse( Scheme::site( 'site_0', '#0b1d12', '#f2f7f3', '#ffe9a0' )->low_contrast() );
		$this->expectException( InvalidArgumentException::class );
		// Text 9.5:1 but links under 7:1 on the hover shade.
		Scheme::site( 'site_1', '#0f2a1d', '#f2f7f3', '#ffd479' );
	}

	/**
	 * JSON round trip, and tampered JSON is rejected.
	 */
	public function test_json(): void {
		$s    = Scheme::custom( '#fbf3df', '#1f1f1f', '#0b4f8a', true );
		$back = Scheme::from_json( $s->to_json() );
		$this->assertSame( $s->ramp, $back->ramp );
		$this->assertNull( Scheme::from_json( '{"v":1,"bg":"#fff;x","text":"#000000","link":"#0000c0","exact":true}' ) );
		$this->assertNull( Scheme::from_json( 'not json' ) );
		$this->assertNull( Scheme::from_json( str_repeat( 'a', 5000 ) ) );
		$this->assertNull( Scheme::from_json( '{"v":1,"bg":["x"],"text":"#000000","link":"#0000c0","exact":true}' ) );
		$this->assertNull( Scheme::from_json( '{"v":2,"bg":"#ffffff","text":"#000000","link":"#0000c0","exact":true}' ) );
		// Only a real boolean true means exact.
		$loose = Scheme::from_json( '{"v":1,"bg":"#3a6ea5","text":"#1d2125","link":"#ffe08a","exact":"false"}' );
		$this->assertFalse( $loose->exact );
		$this->assertGreaterThanOrEqual( Contrast::AAA, $loose->worst_text() );
	}

	/**
	 * The expanded form holds only #rrggbb colours, the mode and a 0/1 flag.
	 */
	public function test_vars_safe(): void {
		foreach ( Scheme::presets() as $s ) {
			$v = $s->vars();
			$this->assertCount( 9, $v );
			foreach ( array_slice( $v, 0, 7 ) as $hex ) {
				$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/D', $hex );
			}
			$this->assertContains( $v[7], array( 'light', 'dark' ) );
			$this->assertSame( 0, $v[8] );
		}
	}
}
