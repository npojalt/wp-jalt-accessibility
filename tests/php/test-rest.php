<?php
/**
 * The REST routes: permission, nonce, validation, locks, and only ever the current user.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Preferences;

/**
 * REST tests.
 */
class Test_Rest extends A11y_TestCase {
	/**
	 * A subscriber.
	 *
	 * @var int
	 */
	private int $user;

	/**
	 * Another user.
	 *
	 * @var int
	 */
	private int $other;

	/**
	 * Fresh REST server and users.
	 */
	public function set_up(): void {
		parent::set_up();
		global $wp_rest_server;
		// The spy server records headers instead of sending them (rest_cookie_check_errors() sends X-WP-Nonce).
		$wp_rest_server = new Spy_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
		$this->user  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->other = self::factory()->user->create( array( 'role' => 'administrator' ) );
	}

	/**
	 * Drop the server.
	 */
	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}

	/**
	 * Dispatch a POST.
	 *
	 * @param string               $route Route under the namespace.
	 * @param array<string, mixed> $body  JSON body.
	 * @return WP_REST_Response
	 */
	private function post( string $route, array $body = array() ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/jalt-accessibility/v1' . $route );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( (string) wp_json_encode( $body ) );
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * The three routes exist and take POST only.
	 */
	public function test_routes(): void {
		$routes = rest_get_server()->get_routes();
		foreach ( array( '/preference', '/custom-scheme', '/reset' ) as $r ) {
			$this->assertArrayHasKey( '/jalt-accessibility/v1' . $r, $routes );
			$this->assertSame( array( 'POST' => true ), $routes[ '/jalt-accessibility/v1' . $r ][0]['methods'] );
		}
	}

	/**
	 * Logged out: every route is refused with 401 and nothing is stored (positive control below).
	 */
	public function test_guest_refused(): void {
		wp_set_current_user( 0 );
		foreach ( array( '/preference', '/custom-scheme', '/reset' ) as $r ) {
			$response = $this->post(
				$r,
				array(
					'feature' => 'size',
					'value'   => '150',
					'bg'      => '#ffffff',
					'text'    => '#000000',
					'link'    => '#0000c0',
				)
			);
			$this->assertSame( 401, $response->get_status(), $r );
			$this->assertSame( 'jalt_a11y_guest', $response->get_data()['code'] );
		}
	}

	/**
	 * A cookie-authenticated request without the wp_rest nonce is treated as logged out by WordPress, so the
	 * permission check refuses it; with a valid nonce it passes. This exercises core's rest_cookie_check_errors(),
	 * the check the routes rely on.
	 */
	public function test_nonce_required_for_cookie_auth(): void {
		wp_set_current_user( $this->user );
		$GLOBALS['wp_rest_auth_cookie'] = true;
		unset( $_REQUEST['_wpnonce'], $_SERVER['HTTP_X_WP_NONCE'] );
		$result = rest_cookie_check_errors( null );
		$this->assertTrue( $result );
		$this->assertSame( 0, get_current_user_id(), 'no nonce: the request runs logged out' );
		$this->assertSame(
			401,
			$this->post(
				'/preference',
				array(
					'feature' => 'size',
					'value'   => '150',
				)
			)->get_status()
		);

		// Positive control: a valid nonce keeps the user.
		wp_set_current_user( $this->user );
		$_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce( 'wp_rest' );
		$this->assertTrue( rest_cookie_check_errors( null ) );
		$this->assertSame( $this->user, get_current_user_id() );
		$this->assertSame(
			200,
			$this->post(
				'/preference',
				array(
					'feature' => 'size',
					'value'   => '150',
				)
			)->get_status()
		);

		// A wrong nonce is an error.
		$_SERVER['HTTP_X_WP_NONCE'] = 'nonsense';
		$this->assertWPError( rest_cookie_check_errors( null ) );
		unset( $_SERVER['HTTP_X_WP_NONCE'], $GLOBALS['wp_rest_auth_cookie'] );
	}

	/**
	 * A valid value is saved for the current user, and the response carries the cookie mirror.
	 */
	public function test_save_preference(): void {
		wp_set_current_user( $this->user );
		$response = $this->post(
			'/preference',
			array(
				'feature' => 'size',
				'value'   => '150',
			)
		);
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '150', $response->get_data()['value'] );
		$this->assertSame( '150', $response->get_data()['mirror']['size'] );
		$this->assertSame( '150', get_user_meta( $this->user, 'jalt_a11y_size', true ) );
	}

	/**
	 * No route accepts a user id: a user_id parameter is ignored and only the current user is written.
	 */
	public function test_never_another_user(): void {
		wp_set_current_user( $this->user );
		$response = $this->post(
			'/preference',
			array(
				'feature' => 'align',
				'value'   => 'left',
				'user_id' => $this->other,
				'user'    => $this->other,
			)
		);
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'left', get_user_meta( $this->user, 'jalt_a11y_align', true ) );
		$this->assertSame( '', get_user_meta( $this->other, 'jalt_a11y_align', true ) );
	}

	/**
	 * Invalid values and unknown features: 400, nothing stored.
	 */
	public function test_invalid(): void {
		wp_set_current_user( $this->user );
		foreach ( array( array( 'size', '99999' ), array( 'size', '150;x' ), array( 'secret', 'on' ), array( 'colour', 'custom' ) ) as list( $feature, $value ) ) {
			$response = $this->post( '/preference', compact( 'feature', 'value' ) );
			$this->assertSame( 400, $response->get_status(), "$feature=$value" );
			$this->assertSame( 'jalt_a11y_invalid', $response->get_data()['code'] );
		}
		$this->assertSame( array( 'u' => 1 ), Preferences::mirror( $this->user ) );
	}

	/**
	 * A locked feature is refused on the server with 403 (the panel puts the value back and announces it).
	 */
	public function test_locked(): void {
		$this->settings( array( 'locks' => array( 'colour' => true ) ) );
		wp_set_current_user( $this->user );
		$response = $this->post(
			'/preference',
			array(
				'feature' => 'colour',
				'value'   => 'dark',
			)
		);
		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'jalt_a11y_locked', $response->get_data()['code'] );
		$response = $this->post(
			'/custom-scheme',
			array(
				'bg'   => '#ffffff',
				'text' => '#000000',
				'link' => '#0000c0',
			)
		);
		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( '', get_user_meta( $this->user, 'jalt_a11y_colourcustom', true ) );
	}

	/**
	 * The custom scheme route adjusts to 7:1 unless exact, refuses junk and the 1.5:1 floor.
	 */
	public function test_custom_scheme(): void {
		wp_set_current_user( $this->user );
		$response = $this->post(
			'/custom-scheme',
			array(
				'bg'   => '#3a6ea5',
				'text' => '#ffffff',
				'link' => '#ffe08a',
			)
		);
		$data     = $response->get_data();
		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $data['adjusted'] );
		$this->assertGreaterThanOrEqual( 7, $data['textratio'] );
		$this->assertSame( 'custom', $data['mirror']['colour'] );
		$this->assertCount( 9, $data['mirror']['cv'] );

		$exact = $this->post(
			'/custom-scheme',
			array(
				'bg'    => '#3a6ea5',
				'text'  => '#1d2125',
				'link'  => '#ffe08a',
				'exact' => true,
			)
		)->get_data();
		$this->assertFalse( $exact['adjusted'] );
		$this->assertSame( '#3a6ea5', $exact['bg'] );
		$this->assertSame( 1, $exact['mirror']['cv'][8] );

		foreach ( array( array( '#fff;}', '#000', '#00f', false ), array( '#ffffff', '#fafafa', '#0000c0', true ) ) as list( $bg, $text, $link, $is_exact ) ) {
			$this->assertSame(
				400,
				$this->post(
					'/custom-scheme',
					array(
						'bg'    => $bg,
						'text'  => $text,
						'link'  => $link,
						'exact' => $is_exact,
					)
				)->get_status()
			);
		}
	}

	/**
	 * Reset clears the user's values.
	 */
	public function test_reset(): void {
		wp_set_current_user( $this->user );
		Preferences::set( $this->user, 'focus', 'ring' );
		$response = $this->post( '/reset' );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( 'u' => 1 ), $response->get_data()['mirror'] );
		$this->assertSame( '', get_user_meta( $this->user, 'jalt_a11y_focus', true ) );
	}
}
