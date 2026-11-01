<?php
/**
 * Personal data exporter and eraser, and the privacy policy suggestion.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Preferences;
use JALT\Accessibility\Privacy;

/**
 * Privacy tests.
 */
class Test_Privacy extends A11y_TestCase {
	/**
	 * The exporter and eraser are registered with WordPress's privacy tools.
	 */
	public function test_registered(): void {
		$this->assertArrayHasKey( 'jalt-accessibility', apply_filters( 'wp_privacy_personal_data_exporters', array() ) );
		$this->assertArrayHasKey( 'jalt-accessibility', apply_filters( 'wp_privacy_personal_data_erasers', array() ) );
	}

	/**
	 * Export lists the user's stored values; erase removes them and only them.
	 */
	public function test_export_and_erase(): void {
		$user  = self::factory()->user->create( array( 'user_email' => 'reader@example.com' ) );
		$other = self::factory()->user->create( array( 'user_email' => 'other@example.com' ) );
		Preferences::set( $user, 'size', '150' );
		Preferences::set( $other, 'size', '200' );
		update_user_meta( $user, 'unrelated', 'kept' );

		$export = Privacy::export( 'reader@example.com' );
		$this->assertTrue( $export['done'] );
		$items = array_column( $export['data'][0]['data'], 'value', 'name' );
		$this->assertSame( '150', $items['jalt_a11y_size'] );
		$this->assertSame( '1', $items['jalt_a11y_initialised'] );
		$this->assertArrayNotHasKey( 'unrelated', $items );

		$erase = Privacy::erase( 'reader@example.com' );
		$this->assertTrue( $erase['items_removed'] );
		$this->assertSame( '', get_user_meta( $user, 'jalt_a11y_size', true ) );
		$this->assertSame( '', get_user_meta( $user, 'jalt_a11y_initialised', true ) );
		$this->assertSame( 'kept', get_user_meta( $user, 'unrelated', true ) );
		$this->assertSame( '200', get_user_meta( $other, 'jalt_a11y_size', true ) );

		$this->assertSame( array(), Privacy::export( 'reader@example.com' )['data'] );
		$this->assertSame( array(), Privacy::export( 'nobody@example.com' )['data'] );
		$this->assertFalse( Privacy::erase( 'nobody@example.com' )['items_removed'] );
	}

	/**
	 * The policy suggestion mentions the cookie.
	 */
	public function test_policy_content(): void {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
		// Core accepts policy text only in the admin, during or after admin_init (where Privacy hooks it).
		set_current_screen( 'dashboard' );
		$GLOBALS['wp_actions']['admin_init'] = 1;
		Privacy::policy_content();
		$found = false;
		foreach ( WP_Privacy_Policy_Content::get_suggested_policy_text() as $item ) {
			if ( 'JALT Accessibility' === $item['plugin_name'] ) {
				$found = str_contains( $item['policy_text'], 'jalt_a11y' );
			}
		}
		$this->assertTrue( $found );
	}
}
