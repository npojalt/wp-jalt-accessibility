<?php
/**
 * Uninstall: delete the options, every user's settings and the uploaded font files.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/jalt-accessibility.php';

/**
 * Remove everything the plugin stored on this site.
 *
 * @return void
 */
function jalt_a11y_uninstall(): void {
	foreach ( \JALT\Accessibility\Preferences::meta_keys() as $key ) {
		delete_metadata( 'user', 0, $key, '', true );
	}
	$dir = \JALT\Accessibility\Fonts::dir();
	foreach ( \JALT\Accessibility\Fonts::files() as $file ) {
		wp_delete_file( $dir . '/' . $file );
	}
	// The directory only ever holds the listed fonts: remove it once empty, and leave anything else alone.
	if ( is_dir( $dir ) && array() === glob( $dir . '/*' ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- an empty directory the plugin created.
		rmdir( $dir );
	}
	delete_option( \JALT\Accessibility\Settings::OPTION );
	delete_option( \JALT\Accessibility\Fonts::OPTION );
}

jalt_a11y_uninstall();
