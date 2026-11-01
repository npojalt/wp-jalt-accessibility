<?php
/**
 * REST routes that save the current user's settings: one value, the custom scheme, reset all.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

use InvalidArgumentException;
use JALT\Accessibility\Colour\Contrast;
use JALT\Accessibility\Colour\Scheme;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under jalt-accessibility/v1. Each writes only the current user's meta: no route accepts a user id.
 * Cookie-authenticated requests need the wp_rest nonce in X-WP-Nonce; without it WordPress treats the request
 * as logged out, and the permission check refuses it.
 */
final class Rest {
	/** Route namespace. */
	public const NAMESPACE = 'jalt-accessibility/v1';

	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/preference',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'save_preference' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => array(
					'feature' => array(
						'type'     => 'string',
						'required' => true,
					),
					'value'   => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/custom-scheme',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'save_custom_scheme' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => array(
					'bg'    => array(
						'type'     => 'string',
						'required' => true,
					),
					'text'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'link'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'exact' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/reset',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'reset' ),
				'permission_callback' => array( self::class, 'permission' ),
			)
		);
	}

	/**
	 * Only a logged-in user may save, and only for themselves.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		if ( is_user_logged_in() ) {
			return true;
		}
		return new WP_Error(
			'jalt_a11y_guest',
			__( 'Settings for visitors who are not logged in are kept in this browser only.', 'jalt-accessibility' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Save one feature value.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_preference( WP_REST_Request $request ) {
		$user    = get_current_user_id();
		$feature = (string) $request->get_param( 'feature' );
		$value   = (string) $request->get_param( 'value' );
		try {
			Preferences::set( $user, $feature, $value );
		} catch ( LockedException $e ) {
			return self::locked();
		} catch ( InvalidArgumentException $e ) {
			return self::invalid();
		}
		return new WP_REST_Response(
			array(
				'feature' => $feature,
				'value'   => Preferences::get( $user, $feature ),
				'mirror'  => Preferences::mirror( $user ),
			)
		);
	}

	/**
	 * Save the custom scheme (auto-adjusted unless exact) and select it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_custom_scheme( WP_REST_Request $request ) {
		$user  = get_current_user_id();
		$bg    = trim( (string) $request->get_param( 'bg' ) );
		$text  = trim( (string) $request->get_param( 'text' ) );
		$link  = trim( (string) $request->get_param( 'link' ) );
		$exact = (bool) $request->get_param( 'exact' );
		try {
			$s = Scheme::custom( $bg, $text, $link, $exact );
			Preferences::set_custom_scheme( $user, $s );
		} catch ( LockedException $e ) {
			return self::locked();
		} catch ( InvalidArgumentException $e ) {
			return self::invalid();
		}
		$input = array( Contrast::normalise( $bg ), Contrast::normalise( $text ), Contrast::normalise( $link ) );
		return new WP_REST_Response(
			Preferences::custom_inputs( $s ) + array(
				'textratio' => round( $s->worst_text(), 2 ),
				'linkratio' => round( $s->worst_link(), 2 ),
				'adjusted'  => ! $exact && array( $s->ramp['page'], $s->text, $s->link ) !== $input,
				'mirror'    => Preferences::mirror( $user ),
			)
		);
	}

	/**
	 * Clear every setting of the current user.
	 *
	 * @return WP_REST_Response
	 */
	public static function reset(): WP_REST_Response {
		$user = get_current_user_id();
		Preferences::reset( $user );
		return new WP_REST_Response( array( 'mirror' => Preferences::mirror( $user ) ) );
	}

	/**
	 * The error for a locked feature; the panel puts the value back and announces it.
	 *
	 * @return WP_Error
	 */
	private static function locked(): WP_Error {
		return new WP_Error( 'jalt_a11y_locked', __( 'This setting is set by your site administrator.', 'jalt-accessibility' ), array( 'status' => 403 ) );
	}

	/**
	 * The error for an unknown feature or a value it does not accept.
	 *
	 * @return WP_Error
	 */
	private static function invalid(): WP_Error {
		return new WP_Error( 'jalt_a11y_invalid', __( 'This value is not allowed.', 'jalt-accessibility' ), array( 'status' => 400 ) );
	}
}
