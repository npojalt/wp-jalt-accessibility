<?php
/**
 * Personal data: export and erase the user meta, and the privacy policy suggestion.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

defined( 'ABSPATH' ) || exit;

/**
 * Logged-in users' settings are user meta; guests keep a cookie in their own browser, and nothing is stored on
 * the server for them.
 */
final class Privacy {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function hooks(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'register_eraser' ) );
		add_action( 'admin_init', array( self::class, 'policy_content' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array<string, mixed> $exporters Exporters.
	 * @return array<string, mixed>
	 */
	public static function register_exporter( array $exporters ): array {
		$exporters['jalt-accessibility'] = array(
			'exporter_friendly_name' => __( 'Accessibility settings', 'jalt-accessibility' ),
			'callback'               => array( self::class, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array<string, mixed> $erasers Erasers.
	 * @return array<string, mixed>
	 */
	public static function register_eraser( array $erasers ): array {
		$erasers['jalt-accessibility'] = array(
			'eraser_friendly_name' => __( 'Accessibility settings', 'jalt-accessibility' ),
			'callback'             => array( self::class, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export a user's settings.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page (one is enough).
	 * @return array{data: array<int, mixed>, done: bool}
	 */
	public static function export( string $email, int $page = 1 ): array {
		unset( $page );
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}
		$data = array();
		foreach ( Preferences::meta_keys() as $key ) {
			$value = get_user_meta( $user->ID, $key, true );
			if ( '' !== $value && null !== $value ) {
				$data[] = array(
					'name'  => $key,
					'value' => is_scalar( $value ) ? (string) $value : (string) wp_json_encode( $value ),
				);
			}
		}
		if ( ! $data ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}
		return array(
			'data' => array(
				array(
					'group_id'          => 'jalt-accessibility',
					'group_label'       => __( 'Accessibility settings', 'jalt-accessibility' ),
					'group_description' => __( 'Your chosen values for the accessibility settings.', 'jalt-accessibility' ),
					'item_id'           => 'jalt-accessibility-' . $user->ID,
					'data'              => $data,
				),
			),
			'done' => true,
		);
	}

	/**
	 * Erase a user's settings.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page (one is enough).
	 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
	 */
	public static function erase( string $email, int $page = 1 ): array {
		unset( $page );
		$user    = get_user_by( 'email', $email );
		$removed = false;
		if ( $user ) {
			foreach ( Preferences::meta_keys() as $key ) {
				$removed = delete_user_meta( $user->ID, $key ) || $removed;
			}
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggest text for the site's privacy policy.
	 *
	 * @return void
	 */
	public static function policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . esc_html__( 'This site offers an accessibility toolbar. The settings you choose in it (such as text size, font, colours and motion) are kept in a first-party cookie named jalt_a11y in your browser for one year, so that pages can show your settings before they appear. Visitors who are not logged in keep their settings in this cookie only; nothing is stored on the server for them. If you are logged in, your settings are also stored with your user account, and the cookie holds a copy of them; it is removed when you log out.', 'jalt-accessibility' ) . '</p>';
		wp_add_privacy_policy_content( __( 'JALT Accessibility', 'jalt-accessibility' ), wp_kses_post( $text ) );
	}
}
