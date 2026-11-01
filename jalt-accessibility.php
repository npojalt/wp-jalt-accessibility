<?php
/**
 * Plugin Name:       JALT Accessibility
 * Description:       A front-end accessibility toolbar: every visitor can adjust text size, fonts, spacing, colours, motion and more, across the whole site.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Adam Jenkins
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       jalt-accessibility
 * Domain Path:       /languages
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2024 Bartlomiej Jencz <bartlomiej.jencz@p.lodz.pl>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

defined( 'ABSPATH' ) || exit;

const VERSION     = '0.1.0';
const PLUGIN_FILE = __FILE__;
const SLUG        = 'jalt-accessibility';

/**
 * Autoloader for the plugin's own classes: JALT\Accessibility\Colour\Scheme -> src/Colour/Scheme.php.
 *
 * @param string $class_name Fully qualified class name.
 * @return void
 */
function autoload( string $class_name ): void {
	$prefix = __NAMESPACE__ . '\\';
	if ( ! str_starts_with( $class_name, $prefix ) ) {
		return;
	}
	$relative = substr( $class_name, strlen( $prefix ) );
	if ( ! preg_match( '/^[A-Za-z0-9\\\\]+$/', $relative ) ) {
		return;
	}
	$file = __DIR__ . '/src/' . str_replace( '\\', '/', $relative ) . '.php';
	if ( is_readable( $file ) ) {
		require $file;
	}
}

spl_autoload_register( __NAMESPACE__ . '\\autoload' );

Plugin::init();
