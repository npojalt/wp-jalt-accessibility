<?php
/**
 * Uninstalling removes the options, every user's settings and the uploaded fonts.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Fonts;
use JALT\Accessibility\Preferences;
use JALT\Accessibility\Settings;

/**
 * Uninstall test.
 */
class Test_Uninstall extends A11y_TestCase {
	/**
	 * Everything the plugin stored is gone; other data stays.
	 */
	public function test_removes_everything() {
		$user = self::factory()->user->create();
		Preferences::set( $user, 'size', '150' );
		update_user_meta( $user, Preferences::PREFIX . 'colourcustom', '{"v":1}' );
		update_user_meta( $user, 'unrelated', 'kept' );
		update_option( Settings::OPTION, array( 'launcher' => 'floating' ) );
		wp_mkdir_p( Fonts::dir() );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
		file_put_contents( Fonts::dir() . '/Test-Regular.woff2', 'wOF2fake' );
		update_option( Fonts::OPTION, array( 'Test-Regular.woff2' ) );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'jalt-accessibility/jalt-accessibility.php' );
		}
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_option( Settings::OPTION ) );
		$this->assertFalse( get_option( Fonts::OPTION ) );
		$this->assertSame( '', get_user_meta( $user, 'jalt_a11y_size', true ) );
		$this->assertSame( '', get_user_meta( $user, 'jalt_a11y_initialised', true ) );
		$this->assertSame( '', get_user_meta( $user, 'jalt_a11y_colourcustom', true ) );
		$this->assertSame( 'kept', get_user_meta( $user, 'unrelated', true ) );
		$this->assertFileDoesNotExist( Fonts::dir() . '/Test-Regular.woff2' );
		$this->assertDirectoryDoesNotExist( Fonts::dir() );
	}
}
