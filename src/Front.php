<?php
/**
 * Everything the plugin puts on front-end pages.
 *
 * @package   JALT\Accessibility
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2024 Bartlomiej Jencz <bartlomiej.jencz@p.lodz.pl>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

use JALT\Accessibility\Feature\Colour;
use JALT\Accessibility\Feature\Font;
use JALT\Accessibility\Feature\NumericFeature;
use JALT\Accessibility\Feature\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Head script, styles and scripts, launcher, admin bar entry, shortcode and block.
 *
 * Page caches serve one copy of a page to many visitors, so nothing here depends on the visitor's settings: the
 * head script reads them from the cookie in the browser, before the first paint. Logged-in pages also carry the
 * user's server-side settings, which the toolbar uses to re-sync the cookie (WordPress page caches do not serve
 * logged-in users from the cache).
 */
final class Front {
	/** Script and style handle prefix. */
	private const HANDLE = 'jalt-a11y';

	/** Element id of the dialog; menu links to #jalt-accessibility open it. */
	public const PANEL_ID = 'jalt-accessibility-panel';

	/** Text size quick picks in the size view. */
	private const QUICK_SIZES = array( '100', '125', '150', '200', '250', '300' );

	/** The launcher's icon: a person with open arms (drawn for this plugin). */
	private const LAUNCHER_ICON = '<svg class="ja11y-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.5a2 2 0 1 1 0 4a2 2 0 1 1 0-4z M4 8.5l8 1.5l8-1.5 M12 10v4.5 M12 14.5l-3.5 7 M12 14.5l3.5 7"/></svg>';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function hooks(): void {
		add_action( 'wp_head', array( self::class, 'head_script' ), 0 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_footer', array( self::class, 'footer' ) );
		add_action( 'admin_bar_menu', array( self::class, 'admin_bar' ), 100 );
		add_action( 'wp_login', array( Preferences::class, 'on_login' ), 10, 2 );
		add_action( 'wp_logout', array( Preferences::class, 'on_logout' ) );
	}

	/**
	 * Whether this request gets the toolbar: a front-end page with at least one enabled feature.
	 *
	 * @return bool
	 */
	public static function active(): bool {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		/**
		 * Whether the accessibility toolbar runs on this page.
		 *
		 * @param bool $active Default true on front-end pages.
		 */
		return (bool) apply_filters( 'jalt_a11y_active', array() !== Settings::enabled_ids() );
	}

	/**
	 * What the head script needs to validate and apply the visitor's settings: per enabled feature its built-in
	 * default (d), site default (s), lock (k), and either the allowed values (v) or the numeric range (r) with its
	 * CSS property, scale and unit (p); the font stacks (fs) and uploaded faces (ff); the expanded schemes (sc).
	 * Site-wide data only: it is the same for every visitor.
	 *
	 * @return array<string, mixed>
	 */
	public static function head_config(): array {
		$features = array();
		foreach ( Settings::enabled_ids() as $id ) {
			$f     = Registry::get( $id );
			$entry = array(
				'd' => $f->default(),
				's' => Settings::site_default( $id ),
				'k' => Settings::is_locked( $id ) ? 1 : 0,
			);
			if ( $f instanceof NumericFeature ) {
				$entry['r'] = array( $f->min(), $f->max() );
				$entry['p'] = $f->css_spec();
			} else {
				$entry['v'] = $f->values();
			}
			$features[ $id ] = $entry;
		}
		$stacks = array();
		$faces  = array();
		if ( isset( $features['font'] ) ) {
			foreach ( Registry::get( 'font' )->values() as $font ) {
				$stack = Font::stack( $font );
				if ( null !== $stack ) {
					$stacks[ $font ] = $stack;
				}
				if ( str_starts_with( $font, 'up_' ) ) {
					$faces[ $font ] = Fonts::face_css( $font );
				}
			}
		}
		$schemes = array();
		if ( isset( $features['colour'] ) ) {
			foreach ( Colour::schemes() as $id => $s ) {
				$schemes[ $id ] = $s->vars();
			}
		}
		return array(
			'c'  => Preferences::COOKIE,
			'm'  => Preferences::COOKIE_MAX,
			'f'  => $features,
			'fs' => $stacks,
			'ff' => $faces,
			'sc' => $schemes,
		);
	}

	/**
	 * Print the blocking head script that puts the visitor's settings on <html> before the first paint.
	 *
	 * @return void
	 */
	public static function head_script(): void {
		if ( ! self::active() ) {
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own script file, inlined.
		$js = (string) file_get_contents( Plugin::path( 'assets/js/head.js' ) );
		wp_print_inline_script_tag(
			'window.jaltA11yHead=' . self::json( self::head_config() ) . ";\n" . $js,
			array( 'id' => self::HANDLE . '-head' )
		);
	}

	/**
	 * Enqueue the stylesheet and scripts.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		if ( ! self::active() ) {
			return;
		}
		Stylesheet::enqueue( self::HANDLE );
		$deps = array( 'wp-i18n' );
		$args = array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);
		wp_register_script( self::HANDLE . '-colour', Plugin::url( 'assets/js/colour.js' ), array(), VERSION, $args );
		wp_register_script( self::HANDLE . '-effects', Plugin::url( 'assets/js/effects.js' ), $deps, VERSION, $args );
		wp_register_script(
			self::HANDLE . '-toolbar',
			Plugin::url( 'assets/js/toolbar.js' ),
			array_merge( $deps, array( self::HANDLE . '-colour', self::HANDLE . '-effects' ) ),
			VERSION,
			$args
		);
		wp_set_script_translations( self::HANDLE . '-effects', 'jalt-accessibility' );
		wp_set_script_translations( self::HANDLE . '-toolbar', 'jalt-accessibility' );
		wp_add_inline_script( self::HANDLE . '-effects', 'window.jaltA11yConfig=' . self::json( self::config() ) . ';', 'before' );
		wp_enqueue_script( self::HANDLE . '-toolbar' );
	}

	/**
	 * The panel's configuration: every enabled feature with its labels, options and lock; the tiles in order;
	 * the profiles; the content selectors; and, for a logged-in user, the REST details and their own settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function config(): array {
		$enabled  = Settings::enabled_ids();
		$features = array();
		foreach ( $enabled as $id ) {
			$features[ $id ] = self::feature_config( $id );
		}
		$tiles = array();
		foreach ( Registry::tiles( $enabled ) as $tile => $members ) {
			$first   = Registry::get( $members[0] );
			$tiles[] = array(
				'id'      => $tile,
				'label'   => Registry::tile_label( $tile ),
				'icon'    => 'spacing' === $tile ? 'spacing' : $first->icon(),
				'kind'    => $first->kind(),
				'members' => $members,
			);
		}
		$user = null;
		$rest = null;
		if ( is_user_logged_in() ) {
			$uid  = get_current_user_id();
			$user = array(
				'mirror'      => Preferences::mirror( $uid ),
				'initialised' => Preferences::initialised( $uid ),
			);
			$rest = array(
				'root'  => esc_url_raw( rest_url( Rest::NAMESPACE ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			);
		}
		$cookie = Preferences::cookie_options( 0 );
		global $wp_locale;
		return array(
			'cookie'    => array(
				'name'   => Preferences::COOKIE,
				'path'   => $cookie['path'],
				'domain' => $cookie['domain'],
				'secure' => $cookie['secure'],
				'maxAge' => Preferences::COOKIE_AGE,
			),
			'rest'      => $rest,
			'user'      => $user,
			'shortcut'  => Settings::shortcut(),
			'tiles'     => $tiles,
			'features'  => $features,
			'quick'     => self::QUICK_SIZES,
			'profiles'  => Profiles::for_panel(),
			'selectors' => Stylesheet::selectors(),
			'decsep'    => isset( $wp_locale->number_format['decimal_point'] ) ? (string) $wp_locale->number_format['decimal_point'] : '.',
		);
	}

	/**
	 * One feature's panel configuration.
	 *
	 * @param string $id Feature id.
	 * @return array<string, mixed>
	 */
	private static function feature_config( string $id ): array {
		$f       = Registry::get( $id );
		$options = array();
		if ( 'colour' === $id ) {
			$options[] = array(
				'value' => 'default',
				'label' => $f->value_label( 'default' ),
			);
			foreach ( Colour::schemes() as $sid => $s ) {
				$options[] = array(
					'value' => $sid,
					'label' => $f->value_label( $sid ),
					'vars'  => $s->vars(),
				);
			}
			$options[] = array(
				'value' => 'custom',
				'label' => $f->value_label( 'custom' ),
			);
		} else {
			foreach ( $f->options() as $o ) {
				$options[] = array_filter(
					$o,
					static fn( $v ): bool => null !== $v
				);
			}
		}
		$out = array(
			'label'   => $f->label(),
			'tile'    => $f->tile(),
			'kind'    => $f->kind(),
			'icon'    => $f->icon(),
			'default' => $f->default(),
			'site'    => Settings::site_default( $id ),
			'locked'  => Settings::is_locked( $id ),
			'options' => $options,
		);
		if ( $f instanceof NumericFeature ) {
			$out['stepper'] = $f->stepper();
		}
		return $out;
	}

	/**
	 * The launcher, the (empty) dialog the toolbar fills on first use, and nothing visitor-specific.
	 *
	 * @return void
	 */
	public static function footer(): void {
		if ( ! self::active() ) {
			return;
		}
		$mode     = Settings::launcher();
		$floating = 'adminbar' !== $mode || ! is_user_logged_in() || ! is_admin_bar_showing();
		if ( $floating ) {
			printf(
				'<button type="button" class="ja11y-launcher" aria-controls="%1$s" aria-expanded="false" aria-label="%2$s" title="%2$s" hidden>%3$s</button>',
				esc_attr( self::PANEL_ID ),
				esc_attr__( 'Accessibility settings', 'jalt-accessibility' ),
				wp_kses( self::LAUNCHER_ICON, self::svg_kses() )
			);
		}
		printf(
			'<div id="%s" class="ja11y-panel" role="dialog" aria-modal="true" aria-labelledby="ja11y-title" hidden></div>',
			esc_attr( self::PANEL_ID )
		);
	}

	/**
	 * Add the admin bar entry when the launcher mode includes it.
	 *
	 * @param \WP_Admin_Bar $bar The admin bar.
	 * @return void
	 */
	public static function admin_bar( \WP_Admin_Bar $bar ): void {
		if ( ! self::active() || 'floating' === Settings::launcher() ) {
			return;
		}
		$bar->add_node(
			array(
				'id'     => 'jalt-accessibility',
				'parent' => 'top-secondary',
				'title'  => '<span class="ab-icon ja11y-ab-icon" aria-hidden="true">' . self::LAUNCHER_ICON . '</span><span class="ab-label">' . esc_html__( 'Accessibility', 'jalt-accessibility' ) . '</span>',
				'href'   => '#jalt-accessibility',
				'meta'   => array(
					'class' => 'ja11y-adminbar',
					'title' => __( 'Accessibility settings', 'jalt-accessibility' ),
				),
			)
		);
	}

	/**
	 * Register the shortcode and the block that put a button opening the panel into content.
	 *
	 * @return void
	 */
	public static function register_block_and_shortcode(): void {
		add_shortcode( 'jalt_accessibility', array( self::class, 'shortcode' ) );
		register_block_type(
			Plugin::path( 'blocks/launcher' ),
			array( 'render_callback' => array( self::class, 'render_block' ) )
		);
	}

	/**
	 * The [jalt_accessibility label="..."] shortcode.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'label' => '' ), is_array( $atts ) ? $atts : array(), 'jalt_accessibility' );
		return self::trigger( (string) $atts['label'] );
	}

	/**
	 * Render the block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( array $attributes ): string {
		$label = isset( $attributes['label'] ) && is_string( $attributes['label'] ) ? $attributes['label'] : '';
		return '<div ' . get_block_wrapper_attributes() . '>' . self::trigger( $label ) . '</div>';
	}

	/**
	 * A button that opens the panel.
	 *
	 * @param string $label Button text; empty for "Accessibility settings".
	 * @return string
	 */
	public static function trigger( string $label ): string {
		$label = '' !== trim( $label ) ? $label : __( 'Accessibility settings', 'jalt-accessibility' );
		return sprintf(
			'<button type="button" class="ja11y-trigger wp-element-button" aria-controls="%s" aria-expanded="false">%s</button>',
			esc_attr( self::PANEL_ID ),
			esc_html( $label )
		);
	}

	/**
	 * The elements and attributes of the launcher icon, for wp_kses().
	 *
	 * @return array<string, array<string, bool>>
	 */
	private static function svg_kses(): array {
		return array(
			'svg'  => array(
				'class'       => true,
				'viewbox'     => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'path' => array( 'd' => true ),
		);
	}

	/**
	 * JSON for a script element: no "</script>" can appear in it.
	 *
	 * @param mixed $data Data.
	 * @return string
	 */
	private static function json( $data ): string {
		return (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
}
