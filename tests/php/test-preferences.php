<?php
/**
 * Saving a user's values: site defaults, locks, the custom scheme, reset and the cookie mirror.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Colour\Scheme;
use JALT\Accessibility\LockedException;
use JALT\Accessibility\Preferences;
use JALT\Accessibility\Settings;

/**
 * Preference tests.
 */
class Test_Preferences extends A11y_TestCase {
	/**
	 * A subscriber.
	 *
	 * @var int
	 */
	private int $user;

	/**
	 * Create the user.
	 */
	public function set_up(): void {
		parent::set_up();
		$this->user = self::factory()->user->create( array( 'role' => 'subscriber' ) );
	}

	/**
	 * A value is stored; the site default is stored by deleting it, so later site default changes reach the user.
	 */
	public function test_set_and_site_default(): void {
		Preferences::set( $this->user, 'size', '150' );
		$this->assertSame( '150', get_user_meta( $this->user, 'jalt_a11y_size', true ) );
		$this->assertSame( '150', Preferences::get( $this->user, 'size' ) );
		$this->assertTrue( Preferences::initialised( $this->user ) );

		Preferences::set( $this->user, 'size', '100' );
		$this->assertSame( '', get_user_meta( $this->user, 'jalt_a11y_size', true ) );
		$this->settings( array( 'defaults' => array( 'size' => '120' ) ) );
		$this->assertSame( '120', Preferences::get( $this->user, 'size' ) );
	}

	/**
	 * A value equal to the built-in default is still stored when the admin's site default differs.
	 */
	public function test_builtin_default_stored_when_site_default_differs(): void {
		$this->settings( array( 'defaults' => array( 'links' => 'underline' ) ) );
		Preferences::set( $this->user, 'links', 'off' );
		$this->assertSame( 'off', get_user_meta( $this->user, 'jalt_a11y_links', true ) );
		$this->assertSame( 'off', Preferences::get( $this->user, 'links' ) );
	}

	/**
	 * Invalid values, unknown and disabled features are refused.
	 */
	public function test_refusals(): void {
		foreach ( array( array( 'size', '5000' ), array( 'nope', 'on' ), array( 'align', 'middle' ), array( 'colour', 'custom' ) ) as list( $id, $value ) ) {
			try {
				Preferences::set( $this->user, $id, $value );
				$this->fail( "$id=$value accepted" );
			} catch ( InvalidArgumentException $e ) {
				$this->assertSame( '', (string) get_user_meta( $this->user, 'jalt_a11y_' . $id, true ) );
			}
		}
		$this->settings( array( 'disabled' => array( 'guide' ) ) );
		$this->expectException( InvalidArgumentException::class );
		Preferences::set( $this->user, 'guide', 'ruler' );
	}

	/**
	 * A locked feature always reads as the site default and cannot be saved; Spacing shares one lock.
	 */
	public function test_locks(): void {
		Preferences::set( $this->user, 'letterspacing', '12' );
		$this->settings(
			array(
				'locks'    => array( 'spacing' => true ),
				'defaults' => array( 'lineheight' => '180' ),
			)
		);
		$this->assertTrue( Settings::is_locked( 'lineheight' ) );
		$this->assertTrue( Settings::is_locked( 'wordspacing' ) );
		$this->assertFalse( Settings::is_locked( 'size' ) );
		$this->assertSame( 'default', Preferences::get( $this->user, 'letterspacing' ) );
		$this->assertSame( '180', Preferences::get( $this->user, 'lineheight' ) );
		foreach ( array( 'lineheight', 'letterspacing', 'wordspacing' ) as $id ) {
			try {
				Preferences::set( $this->user, $id, '20' );
				$this->fail( "$id saved while locked" );
			} catch ( LockedException $e ) {
				$this->assertSame( 'Locked', $e->getMessage() );
			}
		}
	}

	/**
	 * A saved value outside new limits is ignored (not rewritten): the site default is used.
	 */
	public function test_limits_change_ignores_saved_values(): void {
		Preferences::set( $this->user, 'letterspacing', '-5' );
		$this->settings( array( 'limits' => Settings::NONNEGATIVE ) );
		$this->assertSame( '-5', get_user_meta( $this->user, 'jalt_a11y_letterspacing', true ) );
		$this->assertSame( 'default', Preferences::get( $this->user, 'letterspacing' ) );
		$this->settings( array( 'limits' => Settings::UNLIMITED ) );
		$this->assertSame( '-5', Preferences::get( $this->user, 'letterspacing' ) );
	}

	/**
	 * The custom scheme is stored as JSON of the adjusted colours and selected; reset clears it but keeps the
	 * initialised marker.
	 */
	public function test_custom_scheme_and_reset(): void {
		$s = Scheme::custom( '#3a6ea5', '#ffffff', '#ffe08a', false );
		Preferences::set_custom_scheme( $this->user, $s );
		$this->assertSame( 'custom', Preferences::get( $this->user, 'colour' ) );
		$json = json_decode( (string) get_user_meta( $this->user, 'jalt_a11y_colourcustom', true ), true );
		$this->assertSame( 1, $json['v'] );
		$this->assertSame( $s->ramp['page'], $json['bg'] );
		$this->assertFalse( $json['exact'] );
		$this->assertLessThanOrEqual( 500, strlen( (string) get_user_meta( $this->user, 'jalt_a11y_colourcustom', true ) ) );

		$mirror = Preferences::mirror( $this->user );
		$this->assertSame( 'custom', $mirror['colour'] );
		$this->assertSame( $s->vars(), $mirror['cv'] );
		$this->assertSame( 1, $mirror['u'] );

		Preferences::reset( $this->user );
		$this->assertSame( 'default', Preferences::get( $this->user, 'colour' ) );
		$this->assertNull( Preferences::custom_scheme( $this->user ) );
		$this->assertTrue( Preferences::initialised( $this->user ) );
		$this->assertSame( array( 'u' => 1 ), Preferences::mirror( $this->user ) );
	}

	/**
	 * Stored junk (written past the API) never reaches the mirror.
	 */
	public function test_mirror_drops_invalid_meta(): void {
		update_user_meta( $this->user, 'jalt_a11y_size', '150;color:red' );
		update_user_meta( $this->user, 'jalt_a11y_colour', 'custom' );
		update_user_meta( $this->user, 'jalt_a11y_colourcustom', '{"v":1,"bg":"#fff;}","text":"#000","link":"#00f"}' );
		$this->assertSame( array( 'u' => 1 ), Preferences::mirror( $this->user ) );
		$this->assertLessThan( Preferences::COOKIE_MAX, strlen( Preferences::encode_cookie( Preferences::mirror( $this->user ) ) ) );
	}

	/**
	 * The cookie mirror of a user with every feature set stays far below the head script's size cap.
	 */
	public function test_mirror_size(): void {
		$values = array(
			'size'          => '1000',
			'font'          => 'jakyokasho',
			'lineheight'    => '1000',
			'letterspacing' => '-500',
			'wordspacing'   => '-1000',
			'align'         => 'justify',
			'narrow'        => '300',
			'links'         => 'highlight',
			'images'        => 'hide',
			'guide'         => 'ruler',
			'motion'        => 'on',
			'read'          => 'on',
			'saturation'    => 'grey',
			'focus'         => 'thick',
			'cursor'        => 'xlarge',
		);
		foreach ( $values as $id => $v ) {
			Preferences::set( $this->user, $id, $v );
		}
		Preferences::set_custom_scheme( $this->user, Scheme::custom( '#3a6ea5', '#1d2125', '#ffe08a', true ) );
		$this->assertLessThan( 1000, strlen( Preferences::encode_cookie( Preferences::mirror( $this->user ) ) ) );
	}
}
