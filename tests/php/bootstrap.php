<?php
/**
 * PHPUnit bootstrap.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = '/srv/wp-tests/wordpress-tests-lib';
}

// The WP test suite needs the PHPUnit Polyfills; use the repo's own (composer) copy.
if ( file_exists( dirname( __DIR__, 2 ) . '/vendor/autoload.php' ) ) {
	require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
}

require_once $_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__, 2 ) . '/jalt-accessibility.php';
	}
);

require $_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/class-a11y-testcase.php';
