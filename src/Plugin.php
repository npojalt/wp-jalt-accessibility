<?php
/**
 * Wires the plugin's parts to WordPress.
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

/**
 * Entry point: registers every hook.
 */
final class Plugin {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		// Translations load just in time from translate.wordpress.org (WordPress 4.6+), so no load_plugin_textdomain().
		add_action( 'init', array( Front::class, 'register_block_and_shortcode' ) );
		add_action( 'init', array( Fonts::class, 'maybe_serve' ), 0 );
		add_action( 'rest_api_init', array( Rest::class, 'register_routes' ) );
		add_action( 'update_option_' . Settings::OPTION, array( Settings::class, 'flush' ) );
		add_action( 'add_option_' . Settings::OPTION, array( Settings::class, 'flush' ) );

		Front::hooks();
		Privacy::hooks();
		if ( is_admin() ) {
			Admin::hooks();
		}
	}

	/**
	 * URL of a file in the plugin.
	 *
	 * @param string $path Relative path, e.g. 'assets/css/toolbar.css'.
	 * @return string
	 */
	public static function url( string $path ): string {
		return plugins_url( $path, PLUGIN_FILE );
	}

	/**
	 * Absolute path of a file in the plugin.
	 *
	 * @param string $path Relative path.
	 * @return string
	 */
	public static function path( string $path ): string {
		return plugin_dir_path( PLUGIN_FILE ) . $path;
	}
}
