<?php
/**
 * Profiles: shipped and admin-defined, validated, reduced to what users can change.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Profiles;

/**
 * Profile tests.
 */
class Test_Profiles extends A11y_TestCase {
	/**
	 * The shipped profiles, as in the Moodle plugin.
	 */
	public function test_defaults(): void {
		$p = Profiles::all();
		$this->assertSame( array( 'dyslexia', 'lowvision', 'focus', 'seizuresafe' ), array_keys( $p ) );
		$this->assertSame( 'Dyslexia', $p['dyslexia']['name'] );
		$this->assertSame(
			array(
				'size'   => '180',
				'colour' => 'highcontrast',
				'links'  => 'outline',
				'focus'  => 'ring',
			),
			$p['lowvision']['values']
		);
		$this->assertSame(
			array(
				'motion' => 'on',
				'narrow' => '70',
			),
			$p['focus']['values']
		);
		foreach ( Profiles::DEFAULTS as $id => $values ) {
			$this->assertSame( $values, $p[ $id ]['values'], "every shipped value of $id validates" );
		}
	}

	/**
	 * Admin profiles replace the shipped ones; invalid values are dropped one by one.
	 */
	public function test_admin_profiles(): void {
		$this->settings( array( 'profiles' => '{"easy": {"name": "Easy <b>reading</b>", "values": {"size": "150", "font": "nope", "colour": "custom", "secret": "1"}}}' ) );
		$p = Profiles::all();
		$this->assertSame( array( 'easy' ), array_keys( $p ) );
		$this->assertSame( 'Easy reading', $p['easy']['name'] );
		$this->assertSame( array( 'size' => '150' ), $p['easy']['values'] );
	}

	/**
	 * Locked and disabled features are left out of what the panel applies; empty profiles are omitted.
	 */
	public function test_for_panel(): void {
		$this->settings(
			array(
				'locks'    => array( 'spacing' => true ),
				'disabled' => array( 'guide', 'saturation' ),
			)
		);
		$t = array_column( Profiles::for_panel(), null, 'id' );
		$this->assertSame(
			array(
				'font'   => 'dyslexic',
				'colour' => 'cream',
			),
			$t['dyslexia']['values']
		);
		$this->assertSame( array( 'motion' => 'on' ), $t['seizuresafe']['values'] );
		$this->settings( array( 'disabled' => array( 'motion', 'narrow' ) ) );
		$this->assertArrayNotHasKey( 'focus', array_column( Profiles::for_panel(), null, 'id' ) );
	}

	/**
	 * The admin setting accepts only a JSON object of profiles, or empty.
	 */
	public function test_valid_json(): void {
		$this->assertTrue( Profiles::valid_json( '' ) );
		$this->assertTrue( Profiles::valid_json( '{"a": {"name": "A", "values": {"size": "150"}}}' ) );
		$this->assertTrue( Profiles::valid_json( '{"a": {"name": "A", "values": {}}}' ) );
		foreach ( array( '[]', '[{"name": "A", "values": {}}]', '{"a": {"values": {}}}', '{"a": {"name": "", "values": {}}}', '{"a": {"name": "A", "values": ["x"]}}', 'nope' ) as $bad ) {
			$this->assertFalse( Profiles::valid_json( $bad ), $bad );
		}
	}
}
