<?php
/**
 * Reads and writes a logged-in user's feature values, and builds the cookie that mirrors them.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

use InvalidArgumentException;
use JALT\Accessibility\Colour\Scheme;
use JALT\Accessibility\Feature\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * User meta holds one key per feature (jalt_a11y_<id>), plus jalt_a11y_colourcustom and jalt_a11y_initialised.
 * A value equal to the site default is stored by deleting the key, so a later change of the site default reaches
 * the user. Guests keep their settings in the cookie only, which the browser writes (assets/js/toolbar.js).
 */
final class Preferences {
	/** User meta key prefix. */
	public const PREFIX = 'jalt_a11y_';

	/** Cookie read by the head script; it holds a guest's settings, or a mirror of a user's. */
	public const COOKIE = 'jalt_a11y';

	/** Largest cookie the head script accepts. */
	public const COOKIE_MAX = 2000;

	/** A year, the cookie's lifetime. */
	public const COOKIE_AGE = 31536000;

	/**
	 * Every user meta key the plugin writes.
	 *
	 * @return string[]
	 */
	public static function meta_keys(): array {
		$keys = array_map( static fn( string $id ): string => self::PREFIX . $id, array_keys( Registry::all() ) );
		return array_merge( $keys, array( self::PREFIX . 'colourcustom', self::PREFIX . 'initialised' ) );
	}

	/**
	 * The user's stored values that are valid now, keyed by feature id (absent = site default).
	 *
	 * @param int $user_id User id.
	 * @return array<string, string>
	 */
	public static function stored( int $user_id ): array {
		$out = array();
		foreach ( Registry::all() as $id => $f ) {
			$v = get_user_meta( $user_id, self::PREFIX . $id, true );
			if ( is_string( $v ) && '' !== $v && $f->validate( $v ) ) {
				$out[ $id ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Effective value of a feature for a user: the site default when locked or not stored.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Feature id.
	 * @return string
	 */
	public static function get( int $user_id, string $id ): string {
		if ( Settings::is_locked( $id ) ) {
			return Settings::site_default( $id );
		}
		return self::stored( $user_id )[ $id ] ?? Settings::site_default( $id );
	}

	/**
	 * Save a value for a user.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Feature id.
	 * @param string $value   New value.
	 * @return void
	 * @throws InvalidArgumentException Unknown or disabled feature, or a value it does not accept.
	 * @throws LockedException The admin locked the feature.
	 */
	public static function set( int $user_id, string $id, string $value ): void {
		$f = Registry::get( $id );
		if ( null === $f || ! Settings::is_enabled( $id ) ) {
			throw new InvalidArgumentException( 'Unknown feature' );
		}
		if ( ! $f->validate( $value ) || ( 'colour' === $id && 'custom' === $value && null === self::custom_scheme( $user_id ) ) ) {
			throw new InvalidArgumentException( 'Invalid value' );
		}
		if ( Settings::is_locked( $id ) ) {
			throw new LockedException( 'Locked' );
		}
		// Store nothing for the site default, so the user follows later changes to it. A value equal to the
		// feature's built-in default must still be stored when the admin's site default differs.
		if ( Settings::site_default( $id ) === $value ) {
			delete_user_meta( $user_id, self::PREFIX . $id );
		} else {
			update_user_meta( $user_id, self::PREFIX . $id, $value );
		}
		update_user_meta( $user_id, self::PREFIX . 'initialised', '1' );
	}

	/**
	 * The user's custom scheme, if valid.
	 *
	 * @param int $user_id User id.
	 * @return Scheme|null
	 */
	public static function custom_scheme( int $user_id ): ?Scheme {
		$json = get_user_meta( $user_id, self::PREFIX . 'colourcustom', true );
		return is_string( $json ) && '' !== $json ? Scheme::from_json( $json ) : null;
	}

	/**
	 * Save the custom scheme and select it.
	 *
	 * @param int    $user_id User id.
	 * @param Scheme $s       The scheme.
	 * @return void
	 * @throws LockedException The colour feature is locked.
	 * @throws InvalidArgumentException The colour feature is disabled.
	 */
	public static function set_custom_scheme( int $user_id, Scheme $s ): void {
		if ( ! Settings::is_enabled( 'colour' ) ) {
			throw new InvalidArgumentException( 'Unknown feature' );
		}
		if ( Settings::is_locked( 'colour' ) ) {
			throw new LockedException( 'Locked' );
		}
		update_user_meta( $user_id, self::PREFIX . 'colourcustom', $s->to_json() );
		self::set( $user_id, 'colour', 'custom' );
	}

	/**
	 * Clear all of a user's settings. The initialised marker is kept: device settings apply on the first visit
	 * only, and the "Undo" after them calls this, so clearing it would re-apply them in a loop.
	 *
	 * @param int $user_id User id.
	 * @return void
	 */
	public static function reset( int $user_id ): void {
		foreach ( array_keys( Registry::all() ) as $id ) {
			delete_user_meta( $user_id, self::PREFIX . $id );
		}
		delete_user_meta( $user_id, self::PREFIX . 'colourcustom' );
	}

	/**
	 * Whether the user has saved any setting yet.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function initialised( int $user_id ): bool {
		return '' !== (string) get_user_meta( $user_id, self::PREFIX . 'initialised', true );
	}

	/**
	 * The cookie that mirrors a user's settings, so the head script can apply them before the first paint:
	 * the stored values, the custom scheme's colours (cc) and its expanded form (cv), and u = 1.
	 *
	 * @param int $user_id User id.
	 * @return array<string, mixed>
	 */
	public static function mirror( int $user_id ): array {
		$out    = self::stored( $user_id );
		$custom = self::custom_scheme( $user_id );
		if ( null !== $custom ) {
			$out['cc'] = self::custom_inputs( $custom );
			$out['cv'] = $custom->vars();
		} elseif ( 'custom' === ( $out['colour'] ?? '' ) ) {
			unset( $out['colour'] );
		}
		$out['u'] = 1;
		return $out;
	}

	/**
	 * The colours of a custom scheme as the editor shows them.
	 *
	 * @param Scheme $s The scheme.
	 * @return array{bg: string, text: string, link: string, exact: bool}
	 */
	public static function custom_inputs( Scheme $s ): array {
		return array(
			'bg'    => $s->ramp['page'],
			'text'  => $s->text,
			'link'  => $s->link,
			'exact' => $s->exact,
		);
	}

	/**
	 * The cookie's value as the browser stores it.
	 *
	 * @param array<string, mixed> $data Cookie data.
	 * @return string
	 */
	public static function encode_cookie( array $data ): string {
		return rawurlencode( (string) wp_json_encode( $data ) );
	}

	/**
	 * Cookie attributes for setcookie().
	 *
	 * @param int $expires Expiry timestamp.
	 * @return array<string, mixed>
	 */
	public static function cookie_options( int $expires ): array {
		return array(
			'expires'  => $expires,
			'path'     => defined( 'COOKIEPATH' ) && constant( 'COOKIEPATH' ) ? constant( 'COOKIEPATH' ) : '/',
			'domain'   => defined( 'COOKIE_DOMAIN' ) && constant( 'COOKIE_DOMAIN' ) ? constant( 'COOKIE_DOMAIN' ) : '',
			'secure'   => is_ssl(),
			'httponly' => false, // The head script reads it.
			'samesite' => 'Lax',
		);
	}

	/**
	 * On login, replace the cookie with the user's own settings (the server copy is the source of truth).
	 *
	 * @param string   $login Login name (unused).
	 * @param \WP_User $user  The user.
	 * @return void
	 */
	public static function on_login( string $login, \WP_User $user ): void {
		unset( $login );
		if ( headers_sent() ) {
			return;
		}
		setrawcookie( self::COOKIE, self::encode_cookie( self::mirror( (int) $user->ID ) ), self::cookie_options( time() + self::COOKIE_AGE ) );
	}

	/**
	 * On logout, remove the mirror, so the next visitor of this browser does not get the user's settings.
	 *
	 * @return void
	 */
	public static function on_logout(): void {
		if ( headers_sent() ) {
			return;
		}
		setrawcookie( self::COOKIE, '', self::cookie_options( time() - YEAR_IN_SECONDS ) );
	}
}
