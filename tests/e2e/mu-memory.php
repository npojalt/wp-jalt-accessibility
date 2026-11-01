<?php
/**
 * E2E only (mapped into mu-plugins by .wp-env.json, never shipped):
 * log the effective memory_limit and peak usage of every web request,
 * so CI can assert the 128M ceiling and report the heaviest screens.
 *
 * Line format: "<memory_limit> <peak_bytes> <request_uri>".
 *
 * @package JALT\Accessibility
 */

if ( 'cli' === PHP_SAPI ) {
	return;
}

add_action(
	'shutdown',
	static function () {
		$line = sprintf(
			"%s %d %s\n",
			ini_get( 'memory_limit' ),
			memory_get_peak_usage( true ),
			isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '-'
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test-only logger.
		file_put_contents( WP_CONTENT_DIR . '/e2e-memory.log', $line, FILE_APPEND );
	}
);
