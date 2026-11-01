<?php
/**
 * The site's settings: one option holding everything the admin chooses.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

use JALT\Accessibility\Feature\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Read access to the plugin option, with defaults. Writes go through the Settings API (Admin::sanitize()).
 */
final class Settings {
	/** The option holding every setting. */
	public const OPTION = 'jalt_a11y_settings';

	/** NumericFeature limits: the widest range (the default). */
	public const UNLIMITED = 'unlimited';

	/** NumericFeature limits: no negative spacing, no line height under 1.0, size and line width at least 10. */
	public const NONNEGATIVE = 'nonnegative';

	/** Launcher modes. */
	public const LAUNCHERS = array( 'both', 'floating', 'adminbar' );

	/**
	 * Memoised settings for this request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $cache = null;

	/**
	 * The defaults of every setting.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'launcher' => 'both',
			'shortcut' => true,
			'limits'   => self::UNLIMITED,
			// Site default per feature id; a missing or invalid one means the feature's own default.
			'defaults' => array(),
			// Lock per tile id ('spacing' locks line height, letter and word spacing together).
			'locks'    => array(),
			// Built-in fonts offered; null means every one.
			'fonts'    => null,
			// JSON list of {name, bg, text, link}.
			'schemes'  => '[]',
			// JSON object of {id: {name, values}}; empty means the shipped profiles.
			'profiles' => '',
			// Feature ids in panel order (missing ids follow in registry order) and the disabled ones.
			'order'    => array(),
			'disabled' => array(),
		);
	}

	/**
	 * Every setting, saved values over defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( string $key ) {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Use these settings for the rest of the request (the admin screen validates new values against the new
	 * limits before they are saved). flush() goes back to the saved option.
	 *
	 * @param array<string, mixed> $settings Settings over the defaults.
	 * @return void
	 */
	public static function preview( array $settings ): void {
		self::flush();
		self::$cache = array_merge( self::defaults(), $settings );
	}

	/**
	 * Drop the memoised settings (after the option changes, and between tests).
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$cache = null;
		Registry::flush();
		Fonts::flush();
	}

	/**
	 * Where users open the panel: both, floating or adminbar.
	 *
	 * @return string
	 */
	public static function launcher(): string {
		$mode = self::get( 'launcher' );
		return in_array( $mode, self::LAUNCHERS, true ) ? $mode : 'both';
	}

	/**
	 * Whether Alt+A opens the panel.
	 *
	 * @return bool
	 */
	public static function shortcut(): bool {
		return (bool) self::get( 'shortcut' );
	}

	/**
	 * Whether the site keeps numeric values non-negative.
	 *
	 * @return bool
	 */
	public static function nonnegative(): bool {
		return self::NONNEGATIVE === self::get( 'limits' );
	}

	/**
	 * Enabled feature ids in the admin's order.
	 *
	 * @return string[]
	 */
	public static function enabled_ids(): array {
		$known    = array_keys( Registry::all() );
		$order    = array_values( array_intersect( array_map( 'strval', (array) self::get( 'order' ) ), $known ) );
		$order    = array_merge( $order, array_diff( $known, $order ) );
		$disabled = array_map( 'strval', (array) self::get( 'disabled' ) );
		return array_values( array_diff( array_unique( $order ), $disabled ) );
	}

	/**
	 * Every feature id in the admin's order, enabled or not.
	 *
	 * @return string[]
	 */
	public static function ordered_ids(): array {
		$known = array_keys( Registry::all() );
		$order = array_values( array_intersect( array_map( 'strval', (array) self::get( 'order' ) ), $known ) );
		return array_values( array_unique( array_merge( $order, array_diff( $known, $order ) ) ) );
	}

	/**
	 * Whether a feature is enabled.
	 *
	 * @param string $id Feature id.
	 * @return bool
	 */
	public static function is_enabled( string $id ): bool {
		return in_array( $id, self::enabled_ids(), true );
	}

	/**
	 * Whether the admin locked a feature. Features that share a tile share its lock (spacing).
	 *
	 * @param string $id Feature id.
	 * @return bool
	 */
	public static function is_locked( string $id ): bool {
		$f     = Registry::get( $id );
		$locks = (array) self::get( 'locks' );
		return null !== $f && ! empty( $locks[ $f->tile() ] );
	}

	/**
	 * Site default for a feature, validated against the current settings.
	 *
	 * @param string $id Feature id.
	 * @return string
	 */
	public static function site_default( string $id ): string {
		$f = Registry::get( $id );
		if ( null === $f ) {
			return '';
		}
		$defaults = (array) self::get( 'defaults' );
		$v        = isset( $defaults[ $id ] ) && is_scalar( $defaults[ $id ] ) ? (string) $defaults[ $id ] : '';
		return ( '' !== $v && 'custom' !== $v && $f->validate( $v ) ) ? $v : $f->default();
	}
}
