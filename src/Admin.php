<?php
/**
 * The settings screen: Settings > JALT Accessibility.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

use JALT\Accessibility\Colour\Adjust;
use JALT\Accessibility\Colour\Contrast;
use JALT\Accessibility\Feature\NumericFeature;
use JALT\Accessibility\Feature\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Settings API page for manage_options users, plus the font upload and delete actions.
 */
final class Admin {
	/** Settings page slug and option group. */
	public const PAGE = 'jalt-accessibility';

	/** The admin-post action that uploads and deletes fonts. */
	public const FONT_ACTION = 'jalt_a11y_fonts';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function hooks(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_action( 'admin_post_' . self::FONT_ACTION, array( self::class, 'handle_fonts' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Add the page under Settings.
	 *
	 * @return void
	 */
	public static function menu(): void {
		add_options_page(
			__( 'JALT Accessibility', 'jalt-accessibility' ),
			__( 'JALT Accessibility', 'jalt-accessibility' ),
			'manage_options',
			self::PAGE,
			array( self::class, 'render' )
		);
	}

	/**
	 * A Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'jalt-accessibility' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the setting and its sections.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_setting(
			self::PAGE,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
		add_settings_section( 'jalt_a11y_panel', __( 'Panel', 'jalt-accessibility' ), '__return_null', self::PAGE );
		add_settings_field( 'launcher', __( 'How users open the panel', 'jalt-accessibility' ), array( self::class, 'field_launcher' ), self::PAGE, 'jalt_a11y_panel', array( 'label_for' => 'jalt-a11y-launcher' ) );
		add_settings_field( 'shortcut', __( 'Keyboard shortcut Alt+A', 'jalt-accessibility' ), array( self::class, 'field_shortcut' ), self::PAGE, 'jalt_a11y_panel', array( 'label_for' => 'jalt-a11y-shortcut' ) );
		add_settings_field( 'limits', __( 'Limits of number settings', 'jalt-accessibility' ), array( self::class, 'field_limits' ), self::PAGE, 'jalt_a11y_panel', array( 'label_for' => 'jalt-a11y-limits' ) );

		add_settings_section( 'jalt_a11y_features', __( 'Features and site defaults', 'jalt-accessibility' ), array( self::class, 'section_features' ), self::PAGE );
		add_settings_field( 'features', __( 'Features', 'jalt-accessibility' ), array( self::class, 'field_features' ), self::PAGE, 'jalt_a11y_features' );

		add_settings_section( 'jalt_a11y_more', __( 'Fonts, colour schemes and profiles', 'jalt-accessibility' ), '__return_null', self::PAGE );
		add_settings_field( 'fonts', __( 'Fonts users may choose', 'jalt-accessibility' ), array( self::class, 'field_fonts' ), self::PAGE, 'jalt_a11y_more' );
		add_settings_field( 'schemes', __( 'Site colour schemes', 'jalt-accessibility' ), array( self::class, 'field_schemes' ), self::PAGE, 'jalt_a11y_more', array( 'label_for' => 'jalt-a11y-schemes' ) );
		add_settings_field( 'profiles', __( 'Profiles', 'jalt-accessibility' ), array( self::class, 'field_profiles' ), self::PAGE, 'jalt_a11y_more', array( 'label_for' => 'jalt-a11y-profiles' ) );
	}

	/**
	 * The input name of a setting.
	 *
	 * @param string ...$keys Setting key and sub-keys.
	 * @return string
	 */
	private static function name( string ...$keys ): string {
		return Settings::OPTION . '[' . implode( '][', $keys ) . ']';
	}

	/**
	 * Launcher field.
	 *
	 * @return void
	 */
	public static function field_launcher(): void {
		$choices = array(
			'both'     => __( 'Floating button and admin bar', 'jalt-accessibility' ),
			'floating' => __( 'Floating button only', 'jalt-accessibility' ),
			'adminbar' => __( 'Admin bar only (visitors who are not logged in still get the floating button)', 'jalt-accessibility' ),
		);
		echo '<select id="jalt-a11y-launcher" name="' . esc_attr( self::name( 'launcher' ) ) . '">';
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( Settings::launcher(), $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">';
		esc_html_e( 'The panel can also be opened from a menu: add a custom link to #jalt-accessibility. The "Accessibility button" block and the [jalt_accessibility] shortcode add a button anywhere.', 'jalt-accessibility' );
		echo '</p>';
	}

	/**
	 * Shortcut field.
	 *
	 * @return void
	 */
	public static function field_shortcut(): void {
		echo '<input type="hidden" name="' . esc_attr( self::name( 'shortcut' ) ) . '" value="0">';
		echo '<label><input type="checkbox" id="jalt-a11y-shortcut" name="' . esc_attr( self::name( 'shortcut' ) ) . '" value="1"' . checked( Settings::shortcut(), true, false ) . '> ';
		esc_html_e( 'Open and close the panel with Alt+A.', 'jalt-accessibility' );
		echo '</label>';
	}

	/**
	 * NumericFeature limits field.
	 *
	 * @return void
	 */
	public static function field_limits(): void {
		$choices = array(
			Settings::UNLIMITED   => __( 'Unlimited, including negative spacing', 'jalt-accessibility' ),
			Settings::NONNEGATIVE => __( 'Non-negative: no negative spacing, no line height under 1.0', 'jalt-accessibility' ),
		);
		echo '<select id="jalt-a11y-limits" name="' . esc_attr( self::name( 'limits' ) ) . '">';
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( Settings::nonnegative() ? Settings::NONNEGATIVE : Settings::UNLIMITED, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">';
		esc_html_e( 'Text size, line height, letter spacing, word spacing and line width have no fixed list of values: users step them up and down or type a number. Unlimited lets users choose any value down to the smallest the plugin supports, including negative letter and word spacing, which squeezes text together, and a line height under 1.0, which makes lines overlap. Non-negative stops spacing below zero, line height below 1.0, text size below 10% and line width below 10 characters. Changing this does not rewrite values users have already saved: a saved value outside the new limits is ignored, and the site default is used instead.', 'jalt-accessibility' );
		echo '</p>';
	}

	/**
	 * Features section description.
	 *
	 * @return void
	 */
	public static function section_features(): void {
		echo '<p>';
		esc_html_e( 'Turn features on or off and set their order in the panel (lower numbers first). The site default is the starting value for everyone; a locked tile always uses it. Line height, letter spacing and word spacing share the Spacing tile and its lock.', 'jalt-accessibility' );
		echo '</p>';
	}

	/**
	 * The features table: order, enabled, site default and lock.
	 *
	 * @return void
	 */
	public static function field_features(): void {
		$enabled  = Settings::enabled_ids();
		$defaults = (array) Settings::get( 'defaults' );
		$locks    = (array) Settings::get( 'locks' );
		$ordered  = Settings::ordered_ids();
		$tiles    = Registry::tiles( $ordered );
		echo '<table class="widefat striped jalt-a11y-features"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Order', 'jalt-accessibility' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Feature', 'jalt-accessibility' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Enabled', 'jalt-accessibility' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Site default', 'jalt-accessibility' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Lock', 'jalt-accessibility' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $ordered as $pos => $id ) {
			$f     = Registry::get( $id );
			$field = 'jalt-a11y-default-' . $id;
			echo '<tr data-feature="' . esc_attr( $id ) . '">';
			echo '<td><input type="number" class="small-text" min="1" max="99" name="' . esc_attr( self::name( 'order', $id ) ) . '" value="' . esc_attr( (string) ( $pos + 1 ) ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: feature name */ __( 'Order of %s', 'jalt-accessibility' ), $f->label() ) ) . '"></td>';
			echo '<th scope="row"><label for="' . esc_attr( $field ) . '">' . esc_html( $f->label() ) . '</label></th>';
			echo '<td><input type="hidden" name="' . esc_attr( self::name( 'enabled', $id ) ) . '" value="0"><input type="checkbox" name="' . esc_attr( self::name( 'enabled', $id ) ) . '" value="1"' . checked( in_array( $id, $enabled, true ), true, false ) . ' aria-label="' . esc_attr( sprintf( /* translators: %s: feature name */ __( 'Enable %s', 'jalt-accessibility' ), $f->label() ) ) . '"></td>';
			echo '<td>';
			$current = isset( $defaults[ $id ] ) ? (string) $defaults[ $id ] : '';
			if ( 'read' === $id ) {
				echo '&mdash;';
			} elseif ( $f instanceof NumericFeature ) {
				$shown = ( '' === $current || $current === $f->default() ) && ! preg_match( '/^-?\d+$/D', $current ) ? '' : $current;
				echo '<input type="text" class="small-text" id="' . esc_attr( $field ) . '" name="' . esc_attr( self::name( 'defaults', $id ) ) . '" value="' . esc_attr( $shown ) . '" inputmode="numeric">';
				echo '<p class="description">' . esc_html(
					sprintf(
						/* translators: 1: smallest value, 2: largest value, 3: what the number means */
						__( 'Leave empty for the normal value. Otherwise a whole number from %1$d to %2$d: %3$s.', 'jalt-accessibility' ),
						$f->min(),
						$f->max(),
						$f->admin_unit()
					)
				) . '</p>';
			} else {
				$selected = Settings::site_default( $id );
				echo '<select id="' . esc_attr( $field ) . '" name="' . esc_attr( self::name( 'defaults', $id ) ) . '">';
				foreach ( $f->values() as $v ) {
					if ( 'custom' === $v ) {
						continue;
					}
					echo '<option value="' . esc_attr( $v ) . '"' . selected( $selected, $v, false ) . '>' . esc_html( $f->value_label( $v ) ) . '</option>';
				}
				echo '</select>';
			}
			echo '</td><td>';
			$tile    = $f->tile();
			$members = $tiles[ $tile ] ?? array( $id );
			if ( $members[0] === $id ) {
				$label = sprintf( /* translators: %s: tile name */ __( 'Lock %s', 'jalt-accessibility' ), Registry::tile_label( $tile ) );
				echo '<input type="hidden" name="' . esc_attr( self::name( 'locks', $tile ) ) . '" value="0">';
				echo '<label><input type="checkbox" name="' . esc_attr( self::name( 'locks', $tile ) ) . '" value="1"' . checked( ! empty( $locks[ $tile ] ), true, false ) . '> ' . esc_html( $label ) . '</label>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Fonts users may choose.
	 *
	 * @return void
	 */
	public static function field_fonts(): void {
		$font      = Registry::get( 'font' );
		$available = Fonts::available();
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Fonts users may choose', 'jalt-accessibility' ) . '</legend>';
		echo '<input type="hidden" name="' . esc_attr( self::name( 'fonts', 'present' ) ) . '" value="1">';
		foreach ( Fonts::ORDER as $id ) {
			echo '<label style="display:block"><input type="checkbox" name="' . esc_attr( self::name( 'fonts', $id ) ) . '" value="1"' . checked( in_array( $id, $available, true ), true, false ) . '> ' . esc_html( $font->value_label( $id ) ) . '</label>';
		}
		echo '</fieldset><p class="description">';
		esc_html_e( 'The built-in fonts offered in the panel\'s Font view. The site font is always offered, and so is every uploaded font. A user who chose a font that is no longer offered gets the site default.', 'jalt-accessibility' );
		echo '</p>';
	}

	/**
	 * Site colour schemes (JSON).
	 *
	 * @return void
	 */
	public static function field_schemes(): void {
		echo '<textarea id="jalt-a11y-schemes" class="large-text code" rows="5" name="' . esc_attr( self::name( 'schemes' ) ) . '">' . esc_textarea( (string) Settings::get( 'schemes' ) ) . '</textarea>';
		echo '<p class="description">';
		esc_html_e( 'Extra schemes offered to users, as a JSON list such as [{"name": "Forest", "bg": "#0b1d12", "text": "#f2f7f3", "link": "#ffe9a0"}]. Each one must reach 7:1 for text and links on every surface shade.', 'jalt-accessibility' );
		echo '</p>';
	}

	/**
	 * Profiles (JSON).
	 *
	 * @return void
	 */
	public static function field_profiles(): void {
		echo '<textarea id="jalt-a11y-profiles" class="large-text code" rows="5" name="' . esc_attr( self::name( 'profiles' ) ) . '">' . esc_textarea( (string) Settings::get( 'profiles' ) ) . '</textarea>';
		echo '<p class="description">';
		esc_html_e( 'Profiles offered as one-click bundles, as a JSON object such as {"reading": {"name": "Easy reading", "values": {"size": "150", "font": "readable"}}}. Leave empty to use the shipped profiles (Dyslexia, Low vision, Focus, Seizure-safe). Invalid feature values are ignored, and locked features are skipped.', 'jalt-accessibility' );
		echo '</p>';
	}

	/**
	 * Validate and normalise the submitted settings. Invalid JSON keeps the saved value and reports an error.
	 *
	 * @param mixed $input Submitted value.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$old   = Settings::all();
		$input = is_array( $input ) ? $input : array();
		$out   = array();

		$launcher        = isset( $input['launcher'] ) ? sanitize_key( (string) $input['launcher'] ) : $old['launcher'];
		$out['launcher'] = in_array( $launcher, Settings::LAUNCHERS, true ) ? $launcher : 'both';
		$out['shortcut'] = isset( $input['shortcut'] ) ? '1' === (string) $input['shortcut'] : (bool) $old['shortcut'];
		$limits          = isset( $input['limits'] ) ? (string) $input['limits'] : (string) $old['limits'];
		$out['limits']   = Settings::NONNEGATIVE === $limits ? Settings::NONNEGATIVE : Settings::UNLIMITED;

		// Order: by the submitted numbers, ties in the current order. A list is the saved form (add_option sanitises
		// twice): it is kept, and features it lacks follow in the current order.
		$current = Settings::ordered_ids();
		if ( isset( $input['order'] ) && is_array( $input['order'] ) && Profiles::is_list( $input['order'] ) ) {
			$given   = array_values( array_intersect( array_unique( array_map( 'strval', $input['order'] ) ), $current ) );
			$current = array_merge( $given, array_values( array_diff( $current, $given ) ) );
		} elseif ( isset( $input['order'] ) && is_array( $input['order'] ) ) {
			$rank = array();
			foreach ( $current as $pos => $id ) {
				$rank[ $id ] = array( isset( $input['order'][ $id ] ) ? absint( $input['order'][ $id ] ) : 100, $pos );
			}
			usort( $current, static fn( string $a, string $b ): int => $rank[ $a ] <=> $rank[ $b ] );
		}
		$out['order'] = $current;

		$out['disabled'] = (array) $old['disabled'];
		if ( ! isset( $input['enabled'] ) && isset( $input['disabled'] ) && is_array( $input['disabled'] ) ) {
			// The saved form, on add_option's second pass.
			$out['disabled'] = array_values( array_intersect( array_keys( Registry::all() ), array_map( 'strval', $input['disabled'] ) ) );
		} elseif ( isset( $input['enabled'] ) && is_array( $input['enabled'] ) ) {
			$out['disabled'] = array();
			foreach ( array_keys( Registry::all() ) as $id ) {
				if ( isset( $input['enabled'][ $id ] ) && '1' !== (string) $input['enabled'][ $id ] ) {
					$out['disabled'][] = $id;
				}
			}
		}

		$out['locks'] = array();
		$locks_in     = isset( $input['locks'] ) && is_array( $input['locks'] ) ? $input['locks'] : (array) $old['locks'];
		foreach ( array_keys( Registry::tiles( array_keys( Registry::all() ) ) ) as $tile ) {
			if ( ! empty( $locks_in[ $tile ] ) ) {
				$out['locks'][ $tile ] = true;
			}
		}

		$out['fonts'] = $old['fonts'];
		if ( isset( $input['fonts'] ) && is_array( $input['fonts'] ) ) {
			// The form sends one checkbox per font; a second pass (add_option sanitises twice) gets the saved list.
			$chosen       = Profiles::is_list( $input['fonts'] ) ? array_map( 'strval', $input['fonts'] ) : array_keys( array_filter( $input['fonts'] ) );
			$out['fonts'] = array_values( array_intersect( Fonts::ORDER, $chosen ) );
		}

		$schemes = isset( $input['schemes'] ) ? trim( (string) wp_unslash( $input['schemes'] ) ) : (string) $old['schemes'];
		$error   = self::scheme_error( '' === $schemes ? '[]' : $schemes );
		if ( null !== $error ) {
			add_settings_error( Settings::OPTION, 'jalt_a11y_schemes', $error );
			$schemes = (string) $old['schemes'];
		}
		$out['schemes'] = '' === $schemes ? '[]' : $schemes;

		$profiles = isset( $input['profiles'] ) ? trim( (string) wp_unslash( $input['profiles'] ) ) : (string) $old['profiles'];
		if ( ! Profiles::valid_json( $profiles ) ) {
			add_settings_error( Settings::OPTION, 'jalt_a11y_profiles', __( 'Profiles: enter a JSON object of {"id": {"name": "...", "values": {"feature": "value"}}}, or leave it empty.', 'jalt-accessibility' ) );
			$profiles = (string) $old['profiles'];
		}
		$out['profiles'] = $profiles;

		// Site defaults are checked against the new limits, fonts and schemes.
		Settings::preview( $out );
		$out['defaults'] = array();
		$defaults_in     = isset( $input['defaults'] ) && is_array( $input['defaults'] ) ? $input['defaults'] : (array) $old['defaults'];
		foreach ( Registry::all() as $id => $f ) {
			if ( ! isset( $defaults_in[ $id ] ) || 'read' === $id ) {
				continue;
			}
			$v = trim( sanitize_text_field( (string) wp_unslash( $defaults_in[ $id ] ) ) );
			if ( '' === $v || $v === $f->default() ) {
				continue;
			}
			if ( 'custom' !== $v && $f->validate( $v ) ) {
				$out['defaults'][ $id ] = $v;
			} else {
				add_settings_error(
					Settings::OPTION,
					'jalt_a11y_default_' . $id,
					$f instanceof NumericFeature
						/* translators: 1: feature name, 2: smallest value, 3: largest value */
						? sprintf( __( '%1$s: enter a whole number from %2$d to %3$d, or leave it empty.', 'jalt-accessibility' ), $f->label(), $f->min(), $f->max() )
						/* translators: %s: feature name */
						: sprintf( __( '%s: that site default is not available.', 'jalt-accessibility' ), $f->label() )
				);
			}
		}
		Settings::flush();
		return $out;
	}

	/**
	 * Why a site schemes JSON string is refused, or null when it is valid: a JSON list of {name, bg, text, link},
	 * text and links at 7:1 on every shade of the background's ramp.
	 *
	 * @param string $json Input.
	 * @return string|null
	 */
	public static function scheme_error( string $json ): ?string {
		$bad  = __( 'Site colour schemes: enter a JSON list of {"name", "bg", "text", "link"} with #rrggbb colours.', 'jalt-accessibility' );
		$list = json_decode( $json, true );
		// '{}' decodes to an empty array, which is a list: only a JSON array is accepted.
		if ( ! str_starts_with( ltrim( $json ), '[' ) || ! is_array( $list ) || ! Profiles::is_list( $list ) ) {
			return $bad;
		}
		foreach ( $list as $p ) {
			if ( ! is_array( $p ) ) {
				return $bad;
			}
			$name = is_string( $p['name'] ?? null ) ? trim( sanitize_text_field( $p['name'] ) ) : '';
			$bg   = is_string( $p['bg'] ?? null ) ? Contrast::normalise( $p['bg'] ) : null;
			$text = is_string( $p['text'] ?? null ) ? Contrast::normalise( $p['text'] ) : null;
			$link = is_string( $p['link'] ?? null ) ? Contrast::normalise( $p['link'] ) : null;
			if ( '' === $name || null === $bg || null === $text || null === $link ) {
				return $bad;
			}
			foreach ( Adjust::ramp( $bg ) as $shade => $hex ) {
				foreach ( array(
					'text' => $text,
					'link' => $link,
				) as $what => $fg ) {
					$r = Contrast::ratio( $fg, $hex );
					if ( $r < Contrast::AAA ) {
						return sprintf(
							/* translators: 1: scheme name, 2: "text" or "link", 3: contrast ratio, 4: surface name */
							__( '%1$s: %2$s is %3$s:1 on the %4$s shade, which is below 7:1.', 'jalt-accessibility' ),
							$name,
							$what,
							number_format_i18n( $r, 2 ),
							$shade
						);
					}
				}
			}
		}
		return null;
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		self::notices();
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( self::PAGE );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';
		self::render_fonts();
		echo '</div>';
	}

	/**
	 * Messages from the font form.
	 *
	 * @return void
	 */
	private static function notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$msg = isset( $_GET['jalt-a11y-fonts'] ) ? sanitize_key( wp_unslash( $_GET['jalt-a11y-fonts'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$skipped = isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0;
		if ( 'saved' === $msg ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Fonts updated.', 'jalt-accessibility' ) . '</p></div>';
		}
		if ( $skipped > 0 ) {
			echo '<div class="notice notice-warning"><p>' . esc_html(
				sprintf(
					/* translators: %d: number of files */
					_n( '%d file was not accepted: only .woff2, .woff, .ttf and .otf font files named with letters, digits, spaces, dots, hyphens and underscores, up to 20 files.', '%d files were not accepted: only .woff2, .woff, .ttf and .otf font files named with letters, digits, spaces, dots, hyphens and underscores, up to 20 files.', $skipped, 'jalt-accessibility' ),
					$skipped
				)
			) . '</p></div>';
		}
	}

	/**
	 * The uploaded fonts form.
	 *
	 * @return void
	 */
	private static function render_fonts(): void {
		echo '<h2>' . esc_html__( 'Uploaded fonts', 'jalt-accessibility' ) . '</h2><p>';
		esc_html_e( 'Font files (.woff2, .woff, .ttf or .otf, up to 20) offered in the panel\'s Font view as extra fonts. The file name sets the family and face: the part before the first hyphen or underscore is the family name; a rest containing "Bold" makes a bold face, otherwise a regular one, and a rest containing "Italic" or "Oblique" makes it italic. For example, Family-Regular.woff2, Family-Italic.woff2, Family-Bold.woff2 and Family-BoldItalic.woff2 make one font, Family, with all four faces. Names may use only letters, digits, spaces, dots, hyphens and underscores; other files are refused. Check that each font\'s licence allows serving it on the web. Delete a file to stop offering it.', 'jalt-accessibility' );
		echo '</p><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::FONT_ACTION ) . '">';
		wp_nonce_field( self::FONT_ACTION );
		$files = Fonts::files();
		if ( $files ) {
			echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Delete fonts', 'jalt-accessibility' ) . '</legend><ul>';
			foreach ( $files as $file ) {
				echo '<li><label><input type="checkbox" name="delete[]" value="' . esc_attr( $file ) . '"> ';
				/* translators: %s: font file name */
				echo esc_html( sprintf( __( 'Delete %s', 'jalt-accessibility' ), $file ) ) . '</label></li>';
			}
			echo '</ul></fieldset>';
		} else {
			echo '<p>' . esc_html__( 'No fonts uploaded.', 'jalt-accessibility' ) . '</p>';
		}
		echo '<p><label for="jalt-a11y-font-files">' . esc_html__( 'Add font files', 'jalt-accessibility' ) . '</label><br>';
		echo '<input type="file" id="jalt-a11y-font-files" name="fonts[]" multiple accept=".woff2,.woff,.ttf,.otf"></p>';
		submit_button( __( 'Update fonts', 'jalt-accessibility' ), 'secondary' );
		echo '</form>';
	}

	/**
	 * Upload and delete fonts (admin-post handler).
	 *
	 * @return void
	 */
	public static function handle_fonts(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage fonts.', 'jalt-accessibility' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::FONT_ACTION );
		$files = Fonts::files();
		$dir   = Fonts::dir();

		$delete = isset( $_POST['delete'] ) && is_array( $_POST['delete'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['delete'] ) ) : array();
		foreach ( $delete as $name ) {
			if ( in_array( $name, $files, true ) ) {
				wp_delete_file( $dir . '/' . $name );
				$files = array_values( array_diff( $files, array( $name ) ) );
			}
		}

		$skipped = 0;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each upload is checked below and handed to wp_handle_upload().
		$uploads = isset( $_FILES['fonts']['name'] ) && is_array( $_FILES['fonts']['name'] ) ? $_FILES['fonts'] : null;
		if ( null !== $uploads ) {
			wp_mkdir_p( $dir );
			require_once ABSPATH . 'wp-admin/includes/file.php';
			foreach ( $uploads['name'] as $i => $raw_name ) {
				if ( '' === (string) $raw_name || UPLOAD_ERR_OK !== (int) $uploads['error'][ $i ] ) {
					$skipped += '' === (string) $raw_name ? 0 : 1;
					continue;
				}
				$name = (string) $raw_name;
				$tmp  = (string) $uploads['tmp_name'][ $i ];
				$size = (int) $uploads['size'][ $i ];
				$new  = ! in_array( $name, $files, true );
				if ( null === Fonts::parse_filename( $name ) || $size > Fonts::MAX_BYTES || ! is_uploaded_file( $tmp )
					|| ! Fonts::has_font_signature( $tmp, $name ) || ( $new && count( $files ) >= Fonts::MAX_FILES ) ) {
					++$skipped;
					continue;
				}
				if ( ! $new ) {
					wp_delete_file( $dir . '/' . $name ); // Replace, keeping the name.
				}
				$result = self::store_upload(
					array(
						'name'     => $name,
						'type'     => (string) Fonts::mimetype( $name ),
						'tmp_name' => $tmp,
						'error'    => 0,
						'size'     => $size,
					)
				);
				if ( null === $result || basename( $result ) !== $name ) {
					if ( null !== $result ) {
						wp_delete_file( $result );
					}
					++$skipped;
					continue;
				}
				if ( $new ) {
					$files[] = $name;
				}
			}
		}
		update_option( Fonts::OPTION, array_values( array_unique( $files ) ), false );
		Fonts::flush();
		$args = array(
			'page'            => self::PAGE,
			'jalt-a11y-fonts' => 'saved',
		);
		if ( $skipped ) {
			$args['skipped'] = $skipped;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php' ) ) );
		exit;
	}

	/**
	 * Move one checked upload into the fonts directory with wp_handle_upload(). Its type test is off because the
	 * file was checked by extension and by its font signature; the site's allowed upload types are not changed.
	 *
	 * @param array<string, mixed> $file One $_FILES entry.
	 * @return string|null Path of the stored file.
	 */
	private static function store_upload( array $file ): ?string {
		$to_fonts = static function ( array $dirs ): array {
			$dirs['path']   = Fonts::dir();
			$dirs['subdir'] = '';
			$dirs['url']    = $dirs['baseurl'] . '/jalt-accessibility-fonts';
			return $dirs;
		};
		add_filter( 'upload_dir', $to_fonts );
		$result = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'test_type' => false,
			)
		);
		remove_filter( 'upload_dir', $to_fonts );
		return isset( $result['file'] ) && is_string( $result['file'] ) ? $result['file'] : null;
	}
}
