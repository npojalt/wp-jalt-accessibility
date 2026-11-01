<?php
/**
 * The settings screen's sanitiser and validators.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Admin;
use JALT\Accessibility\Settings;

/**
 * Admin tests.
 */
class Test_Admin extends A11y_TestCase {
	/**
	 * Errors reported by the sanitiser.
	 *
	 * @return string[]
	 */
	private function errors(): array {
		return array_column( get_settings_errors( Settings::OPTION ), 'code' );
	}

	/**
	 * Clear reported errors.
	 */
	public function set_up(): void {
		parent::set_up();
		global $wp_settings_errors;
		$wp_settings_errors = array();
	}

	/**
	 * The option is registered with its sanitiser.
	 */
	public function test_setting_registered(): void {
		Admin::register();
		$registered = get_registered_settings();
		$this->assertSame( array( Admin::class, 'sanitize' ), $registered[ Settings::OPTION ]['sanitize_callback'] );
	}

	/**
	 * The font form refuses users without manage_options (positive control: an admin passes the capability check
	 * and fails only on the nonce).
	 */
	public function test_font_handler_capability(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		try {
			Admin::handle_fonts();
			$this->fail( 'editor allowed' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'not allowed', $e->getMessage() );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		try {
			Admin::handle_fonts();
			$this->fail( 'no nonce allowed' );
		} catch ( WPDieException $e ) {
			$this->assertStringNotContainsString( 'not allowed', $e->getMessage() );
		}
	}

	/**
	 * A full form submission is normalised.
	 */
	public function test_sanitize_form(): void {
		$out = Admin::sanitize(
			array(
				'launcher' => 'adminbar',
				'shortcut' => '0',
				'limits'   => 'nonnegative',
				'order'    => array(
					'cursor' => '1',
					'size'   => '2',
				),
				'enabled'  => array(
					'guide' => '0',
					'read'  => '1',
				),
				'locks'    => array(
					'spacing' => '1',
					'size'    => '0',
					'bogus'   => '1',
				),
				'fonts'    => array(
					'present'  => '1',
					'dyslexic' => '1',
					'evil'     => '1',
				),
				'defaults' => array(
					'size'          => '150',
					'letterspacing' => '-5',
					'align'         => 'center',
					'colour'        => 'custom',
				),
				'schemes'  => '',
				'profiles' => '',
			)
		);
		$this->assertSame( 'adminbar', $out['launcher'] );
		$this->assertFalse( $out['shortcut'] );
		$this->assertSame( Settings::NONNEGATIVE, $out['limits'] );
		$this->assertSame( array( 'cursor', 'size' ), array_slice( $out['order'], 0, 2 ) );
		$this->assertSame( array( 'guide' ), $out['disabled'] );
		$this->assertSame( array( 'spacing' => true ), $out['locks'] );
		$this->assertSame( array( 'dyslexic' ), $out['fonts'] );
		$this->assertSame(
			array(
				'size'  => '150',
				'align' => 'center',
			),
			$out['defaults'],
			'-5 is refused under the new non-negative limits; custom is never a site default'
		);
		$this->assertContains( 'jalt_a11y_default_letterspacing', $this->errors() );
		$this->assertContains( 'jalt_a11y_default_colour', $this->errors() );
		$this->assertSame( '[]', $out['schemes'] );

		// add_option() sanitises twice: the saved form must survive a second pass unchanged.
		$this->assertSame( $out, Admin::sanitize( $out ) );
	}

	/**
	 * Site schemes are checked for 7:1 on every shade, and a refused value keeps the saved one.
	 */
	public function test_schemes_validation(): void {
		$good = '[{"name": "Forest", "bg": "#0b1d12", "text": "#f2f7f3", "link": "#ffe9a0"}]';
		$this->assertNull( Admin::scheme_error( $good ) );
		$this->assertNull( Admin::scheme_error( '[]' ) );
		$this->assertStringContainsString( 'below 7:1', (string) Admin::scheme_error( '[{"name": "Low", "bg": "#0f2a1d", "text": "#f2f7f3", "link": "#ffd479"}]' ) );
		foreach ( array( '{}', 'nope', '[{"name": "", "bg": "#000", "text": "#fff", "link": "#ff0"}]', '[{"name": "X", "bg": "black", "text": "#fff", "link": "#ff0"}]', '[1]' ) as $bad ) {
			$this->assertNotNull( Admin::scheme_error( $bad ), $bad );
		}
		$this->settings( array( 'schemes' => $good ) );
		$out = Admin::sanitize( array( 'schemes' => '[{"name": "Low", "bg": "#777777", "text": "#888888", "link": "#999999"}]' ) );
		$this->assertSame( $good, $out['schemes'] );
		$this->assertContains( 'jalt_a11y_schemes', $this->errors() );
	}

	/**
	 * Invalid profiles JSON keeps the saved value.
	 */
	public function test_profiles_validation(): void {
		$out = Admin::sanitize( array( 'profiles' => '[1, 2]' ) );
		$this->assertSame( '', $out['profiles'] );
		$this->assertContains( 'jalt_a11y_profiles', $this->errors() );
		$out = Admin::sanitize( array( 'profiles' => '{"a": {"name": "A", "values": {"size": "150"}}}' ) );
		$this->assertSame( '{"a": {"name": "A", "values": {"size": "150"}}}', $out['profiles'] );
	}
}
