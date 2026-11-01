<?php
/**
 * One-click bundles of feature values.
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
 * Shipped and admin-defined profiles.
 */
final class Profiles {
	/** Shipped profiles. */
	public const DEFAULTS = array(
		'dyslexia'    => array(
			'font'          => 'dyslexic',
			'lineheight'    => 'default',
			'letterspacing' => 'default',
			'wordspacing'   => 'default',
			'colour'        => 'cream',
			'guide'         => 'ruler',
		),
		'lowvision'   => array(
			'size'   => '180',
			'colour' => 'highcontrast',
			'links'  => 'outline',
			'focus'  => 'ring',
		),
		'focus'       => array(
			'motion' => 'on',
			'narrow' => '70',
		),
		'seizuresafe' => array(
			'motion'     => 'on',
			'saturation' => 'low',
		),
	);

	/**
	 * Names of the shipped profiles.
	 *
	 * @return array<string, string>
	 */
	private static function default_names(): array {
		return array(
			'dyslexia'    => __( 'Dyslexia', 'jalt-accessibility' ),
			'lowvision'   => __( 'Low vision', 'jalt-accessibility' ),
			'focus'       => __( 'Focus', 'jalt-accessibility' ),
			'seizuresafe' => __( 'Seizure-safe', 'jalt-accessibility' ),
		);
	}

	/**
	 * Validated profiles: the admin's if set, else the shipped ones. Invalid values are dropped.
	 *
	 * @return array<string, array{name: string, values: array<string, string>}>
	 */
	public static function all(): array {
		$raw    = Settings::get( 'profiles' );
		$parsed = is_string( $raw ) && '' !== trim( $raw ) ? json_decode( $raw, true ) : null;
		$source = array();
		if ( is_array( $parsed ) && $parsed ) {
			$source = $parsed;
		} else {
			foreach ( self::DEFAULTS as $id => $values ) {
				$source[ $id ] = array(
					'name'   => self::default_names()[ $id ],
					'values' => $values,
				);
			}
		}
		$out = array();
		foreach ( $source as $id => $p ) {
			$id = sanitize_key( (string) $id );
			if ( '' === $id || ! is_array( $p ) || ! is_array( $p['values'] ?? null ) ) {
				continue;
			}
			$values = array();
			foreach ( $p['values'] as $fid => $v ) {
				$f = Registry::get( (string) $fid );
				if ( null !== $f && is_string( $v ) && 'custom' !== $v && $f->validate( $v ) ) {
					$values[ (string) $fid ] = $v;
				}
			}
			$name       = is_string( $p['name'] ?? null ) ? trim( sanitize_text_field( $p['name'] ) ) : '';
			$out[ $id ] = array(
				'name'   => '' !== $name ? $name : $id,
				'values' => $values,
			);
		}
		return $out;
	}

	/**
	 * Profiles reduced to the values a user can actually change (enabled, not locked); a profile left with
	 * nothing to apply is omitted.
	 *
	 * @return array<int, array{id: string, name: string, values: array<string, string>}>
	 */
	public static function for_panel(): array {
		$out = array();
		foreach ( self::all() as $id => $p ) {
			$values = array_filter(
				$p['values'],
				static fn( string $fid ): bool => Settings::is_enabled( $fid ) && ! Settings::is_locked( $fid ),
				ARRAY_FILTER_USE_KEY
			);
			if ( $values ) {
				$out[] = array(
					'id'     => $id,
					'name'   => $p['name'],
					'values' => $values,
				);
			}
		}
		return $out;
	}

	/**
	 * Whether an array is a list (keys 0..n-1 in order). array_is_list() is PHP 8.1's, but Plugin Check counts it
	 * as WordPress 6.5's polyfill, and the plugin supports WordPress 6.4.
	 *
	 * @param array<mixed> $items Array.
	 * @return bool
	 */
	public static function is_list( array $items ): bool {
		return array_keys( $items ) === range( 0, count( $items ) - 1 ) || array() === $items;
	}

	/**
	 * Validate a profiles JSON string as the admin enters it: empty, or a JSON object of {id: {name, values}}.
	 *
	 * @param string $json Input.
	 * @return bool
	 */
	public static function valid_json( string $json ): bool {
		if ( '' === trim( $json ) ) {
			return true;
		}
		$list = json_decode( $json, true );
		if ( ! is_array( $list ) || ! $list || self::is_list( $list ) ) {
			return false;
		}
		foreach ( $list as $p ) {
			if ( ! is_array( $p ) || ! is_string( $p['name'] ?? null ) || '' === trim( sanitize_text_field( $p['name'] ) ) ) {
				return false;
			}
			if ( ! is_array( $p['values'] ?? null ) || ( $p['values'] && self::is_list( $p['values'] ) ) ) {
				return false;
			}
		}
		return true;
	}
}
