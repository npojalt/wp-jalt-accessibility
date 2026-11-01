<?php
/**
 * Base test case: fresh settings for every test.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Settings;

/**
 * Resets the plugin's options and memoised state around each test.
 */
abstract class A11y_TestCase extends WP_UnitTestCase {
	/**
	 * Start from the defaults.
	 */
	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
		delete_option( \JALT\Accessibility\Fonts::OPTION );
		Settings::flush();
	}

	/**
	 * Leave no memoised settings behind.
	 */
	public function tear_down(): void {
		Settings::flush();
		parent::tear_down();
	}

	/**
	 * Save settings over the defaults, as the admin screen would store them.
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	protected function settings( array $settings ): void {
		update_option( Settings::OPTION, $settings );
		Settings::flush();
	}
}
